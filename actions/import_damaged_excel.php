<?php
/**
 * Import Damaged Items from Excel (.xls, .xlsx) or CSV (.csv) file.
 * Matches products by Product ID, Product Code (product_id_code), or Item Code.
 * Validates damaged quantities, damage conditions, descriptions, and stock availability.
 * Automatically deducts damaged quantities from the corresponding inventory stocks for "In Inventory" items.
 */
ini_set('display_errors', '0');
error_reporting(E_ALL);
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || isset($_POST['ajax']);

$GLOBALS['_import_responded'] = false;

function respond_damaged_import($success, $message, $details = [], $isAjax = false) {
    $GLOBALS['_import_responded'] = true;
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    if ($isAjax) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'details' => $details
        ]);
        exit;
    }
    $type = $success ? 'success' : 'error';
    redirect_with_message('damaged_inventory.php', $message, $type);
}

// Global exception handler
set_exception_handler(function(Throwable $e) use ($isAjax) {
    if (!$GLOBALS['_import_responded']) {
        respond_damaged_import(false, 'Server error: ' . $e->getMessage(), [], $isAjax);
    }
});

register_shutdown_function(function() use ($isAjax) {
    if ($GLOBALS['_import_responded']) {
        return;
    }
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        respond_damaged_import(false, 'Fatal server error: ' . $err['message'] . ' on line ' . $err['line'], [], $isAjax);
    }
});

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/SimpleXLSReader.php';

if (!is_logged_in()) {
    respond_damaged_import(false, 'Please log in to continue.', [], $isAjax);
}

$userType = strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? ''));
if (!in_array($userType, ['admin', 'staff'], true)) {
    respond_damaged_import(false, 'Unauthorized. Admin or Staff permission required.', [], $isAjax);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_damaged_import(false, 'Invalid request method.', [], $isAjax);
}

if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
    $errCode = $_FILES['excel_file']['error'] ?? 'no file';
    respond_damaged_import(false, 'Please select a valid CSV or Excel file to upload (Error code: ' . $errCode . ').', [], $isAjax);
}

$tmpPath = $_FILES['excel_file']['tmp_name'];
$origName = $_FILES['excel_file']['name'];
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

if (!in_array($ext, ['csv', 'txt', 'xls', 'xlsx'], true)) {
    respond_damaged_import(false, 'Unsupported file format. Please upload a .xls, .xlsx, or .csv file.', [], $isAjax);
}

$parsedRows = [];

function col_letter_to_index_damaged(string $letter): int {
    $letter = strtoupper($letter);
    $len = strlen($letter);
    $idx = 0;
    for ($i = 0; $i < $len; $i++) {
        $idx = $idx * 26 + (ord($letter[$i]) - 64);
    }
    return max(0, $idx - 1);
}

// 1. Try XLSX parser FIRST if ext is xlsx
if ($ext === 'xlsx' && class_exists('ZipArchive')) {
    try {
        $zip = new ZipArchive();
        if ($zip->open($tmpPath) === true) {
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            $zip->close();

            if ($sheetXml) {
                $sst = [];
                if ($sharedXml) {
                    $sxmlSst = simplexml_load_string($sharedXml);
                    if ($sxmlSst) {
                        foreach ($sxmlSst->si as $si) {
                            if (isset($si->t)) {
                                $sst[] = (string)$si->t;
                            } elseif (isset($si->r)) {
                                $tConcat = '';
                                foreach ($si->r as $rPart) {
                                    $tConcat .= (string)($rPart->t ?? '');
                                }
                                $sst[] = $tConcat;
                            } else {
                                $sst[] = '';
                            }
                        }
                    }
                }

                $sxmlSheet = simplexml_load_string($sheetXml);
                if ($sxmlSheet && isset($sxmlSheet->sheetData->row)) {
                    foreach ($sxmlSheet->sheetData->row as $r) {
                        $rowArr = [];
                        $currCol = 0;
                        foreach ($r->c as $c) {
                            $ref = (string)$c['r'];
                            if (preg_match('/^([A-Z]+)(\d+)$/', $ref, $m)) {
                                $targetCol = col_letter_to_index_damaged($m[1]);
                                while ($currCol < $targetCol) {
                                    $rowArr[$currCol++] = '';
                                }
                            }

                            $type = (string)$c['t'];
                            $val = (string)($c->v ?? '');
                            if ($type === 's' && isset($sst[(int)$val])) {
                                $val = $sst[(int)$val];
                            } elseif ($type === 'inlineStr' && isset($c->is->t)) {
                                $val = (string)$c->is->t;
                            }
                            $rowArr[$currCol++] = trim($val);
                        }
                        $hasContent = false;
                        foreach ($rowArr as $cVal) {
                            if ($cVal !== '' && $cVal !== null) {
                                $hasContent = true;
                                break;
                            }
                        }
                        if ($hasContent) {
                            $parsedRows[] = $rowArr;
                        }
                    }
                }
            }
        }
    } catch (Throwable $e) {}
}

// 2. Try CSV parser if ext is csv or txt
if (empty($parsedRows) && in_array($ext, ['csv', 'txt'], true)) {
    $handle = fopen($tmpPath, 'r');
    if ($handle) {
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $firstLine = fgets($handle);
        if ($firstLine !== false) {
            $delimiters = [',', ';', "\t"];
            $chosenDelimiter = ',';
            $maxCount = 0;
            foreach ($delimiters as $delim) {
                $c = substr_count($firstLine, $delim);
                if ($c > $maxCount) {
                    $maxCount = $c;
                    $chosenDelimiter = $delim;
                }
            }

            $headerRow = str_getcsv(trim($firstLine), $chosenDelimiter);
            if (!empty($headerRow)) {
                $parsedRows[] = $headerRow;
                while (($dataRow = fgetcsv($handle, 0, $chosenDelimiter)) !== false) {
                    $parsedRows[] = $dataRow;
                }
            }
        }
        fclose($handle);
    }
}

// 3. Try SimpleXLSReader for .xls or fallback
if (empty($parsedRows)) {
    try {
        $xlsRows = SimpleXLSReader::parse($tmpPath);
        if (!empty($xlsRows)) {
            $parsedRows = $xlsRows;
        }
    } catch (Throwable $e) {}
}

// 4. Final CSV fallback
if (empty($parsedRows)) {
    $handle = fopen($tmpPath, 'r');
    if ($handle) {
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $firstLine = fgets($handle);
        if ($firstLine !== false) {
            $delimiters = [',', ';', "\t"];
            $chosenDelimiter = ',';
            $maxCount = 0;
            foreach ($delimiters as $delim) {
                $c = substr_count($firstLine, $delim);
                if ($c > $maxCount) {
                    $maxCount = $c;
                    $chosenDelimiter = $delim;
                }
            }

            $headerRow = str_getcsv(trim($firstLine), $chosenDelimiter);
            if (!empty($headerRow)) {
                $parsedRows[] = $headerRow;
                while (($dataRow = fgetcsv($handle, 0, $chosenDelimiter)) !== false) {
                    $parsedRows[] = $dataRow;
                }
            }
        }
        fclose($handle);
    }
}

if (empty($parsedRows)) {
    respond_damaged_import(false, 'The uploaded file is empty or could not be parsed. Please verify the spreadsheet format.', [], $isAjax);
}

// First row is the header
$headerRow = array_shift($parsedRows);
if (empty($headerRow)) {
    respond_damaged_import(false, 'Could not find a valid header row in the spreadsheet.', [], $isAjax);
}

// Normalize headers to lowercase alphanumeric
$headerMap = [];
foreach ($headerRow as $idx => $h) {
    $cleaned = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$h));
    $headerMap[$cleaned] = $idx;
}

function get_col_val_damaged($row, $headerMap, $aliases, $default = null) {
    foreach ($aliases as $alias) {
        $aliasClean = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $alias));
        if (isset($headerMap[$aliasClean])) {
            $idx = $headerMap[$aliasClean];
            if (isset($row[$idx])) {
                return trim((string)$row[$idx]);
            }
        }
    }
    return $default;
}

// Standard valid condition options
$validConditions = [
    'Torn / Cut',
    'Slight Stain',
    'Loose Thread',
    'Minor Scratches',
    'Defective Zipper',
    'Crushed Packaging',
    'Defective / Broken',
    'Other'
];

$itemsToProcess = [];
$productDemand = []; // [product_id => total_demanded_stock]
$rowNum = 1; // start after header

// Step 1: Parse and validate rows
foreach ($parsedRows as $row) {
    $rowNum++;

    // Skip empty lines
    $hasAnyValue = false;
    foreach ($row as $cellVal) {
        if ($cellVal !== '' && $cellVal !== null) {
            $hasAnyValue = true;
            break;
        }
    }
    if (!$hasAnyValue) {
        continue;
    }

    $idVal          = get_col_val_damaged($row, $headerMap, ['productid', 'id', 'prodid']);
    $codeVal        = get_col_val_damaged($row, $headerMap, ['productcode', 'productidcode', 'code', 'itemcode', 'sku']);
    $nameVal        = get_col_val_damaged($row, $headerMap, ['productname', 'itemname', 'name', 'title']);
    $catVal         = get_col_val_damaged($row, $headerMap, ['category', 'cat']);
    $variationVal   = get_col_val_damaged($row, $headerMap, ['variationcolor', 'variation', 'color', 'colour', 'colorvariation']);
    $sizeVal        = get_col_val_damaged($row, $headerMap, ['size']);
    $damagedQtyVal  = get_col_val_damaged($row, $headerMap, ['damagedquantity', 'damagedqty', 'damagequantity', 'damageqty', 'qty', 'quantity', 'stock']);
    $conditionVal   = get_col_val_damaged($row, $headerMap, ['damagecondition', 'condition', 'itemcondition', 'defect']);
    $reasonVal      = get_col_val_damaged($row, $headerMap, ['damagedescriptionreason', 'damagedescription', 'damagereason', 'reason', 'description', 'details', 'notes']);
    $invStatusVal   = get_col_val_damaged($row, $headerMap, ['inventorystatus', 'invstatus', 'source']);
    $deliverySource = get_col_val_damaged($row, $headerMap, ['deliverysource', 'supplier', 'carrier', 'delivery']);

    // If damaged quantity is empty, skip this row (as it might just be an untouched template line)
    if ($damagedQtyVal === null || $damagedQtyVal === '') {
        continue;
    }

    $damagedQty = (int)$damagedQtyVal;
    if ($damagedQty <= 0) {
        respond_damaged_import(false, "Row {$rowNum}: Damaged quantity must be a positive number greater than 0.", [], $isAjax);
    }

    // Determine inventory status: 'In Inventory' or 'Not Yet in Inventory'
    $inventoryStatus = 'In Inventory';
    if ($invStatusVal !== null) {
        $invLower = strtolower($invStatusVal);
        if (str_contains($invLower, 'not') || str_contains($invLower, 'pre') || str_contains($invLower, 'delivery') || str_contains($invLower, 'supplier')) {
            $inventoryStatus = 'Not Yet in Inventory';
        }
    }

    // Normalize condition
    $condition = 'Other';
    if (!empty($conditionVal)) {
        foreach ($validConditions as $vc) {
            if (strcasecmp($vc, $conditionVal) === 0) {
                $condition = $vc;
                break;
            }
        }
        if ($condition === 'Other' && !empty($conditionVal)) {
            // Check if matches partial keywords
            $cLower = strtolower($conditionVal);
            if (str_contains($cLower, 'torn') || str_contains($cLower, 'cut')) $condition = 'Torn / Cut';
            elseif (str_contains($cLower, 'stain')) $condition = 'Slight Stain';
            elseif (str_contains($cLower, 'loose') || str_contains($cLower, 'thread')) $condition = 'Loose Thread';
            elseif (str_contains($cLower, 'scratch')) $condition = 'Minor Scratches';
            elseif (str_contains($cLower, 'zipper')) $condition = 'Defective Zipper';
            elseif (str_contains($cLower, 'package') || str_contains($cLower, 'box') || str_contains($cLower, 'crushed')) $condition = 'Crushed Packaging';
            elseif (str_contains($cLower, 'broken') || str_contains($cLower, 'defect')) $condition = 'Defective / Broken';
            else $condition = $conditionVal;
        }
    }

    $reason = trim((string)$reasonVal);
    if ($reason === '') {
        $reason = $condition ?: 'Damaged items imported via Excel';
    }

    $itemsToProcess[] = [
        'row_num'          => $rowNum,
        'product_id'       => (!empty($idVal) && is_numeric($idVal)) ? (int)$idVal : null,
        'code'             => $codeVal ?: '',
        'name'             => $nameVal ?: '',
        'category'         => $catVal ?: '',
        'variation'        => $variationVal ?: '',
        'size'             => $sizeVal ?: '',
        'quantity'         => $damagedQty,
        'condition'        => $condition,
        'reason'           => $reason,
        'inventory_status' => $inventoryStatus,
        'delivery_source'  => $deliverySource ?: ''
    ];
}

if (empty($itemsToProcess)) {
    respond_damaged_import(false, 'No damaged items found to import. Please ensure the "Damaged Quantity" column is filled in with quantities greater than 0.', [], $isAjax);
}

// Step 2: Begin Transaction, Match Products & Validate Stock Limits
$pdo->beginTransaction();

try {
    $stmtFindById = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1 FOR UPDATE");
    $stmtFindByCode = $pdo->prepare("SELECT * FROM products WHERE (product_id_code = ? OR item_code = ? OR sku = ?) AND is_archived = 0 LIMIT 1 FOR UPDATE");
    $stmtFindByName = $pdo->prepare("SELECT * FROM products WHERE LOWER(name) = LOWER(?) AND is_archived = 0 ORDER BY id ASC LIMIT 1 FOR UPDATE");

    $insertStmt = $pdo->prepare("
        INSERT INTO damaged_items (
            product_id, item_name, original_price, sale_price, stock, 
            item_condition, reason_damaged, image_url, inventory_status, 
            category, variation, delivery_source, status
        ) VALUES (?, ?, ?, 0.00, ?, ?, ?, ?, ?, ?, ?, ?, 'Available')
    ");

    $updateStockStmt = $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");

    // Cache products to track running stock deduction during the batch
    $productsCache = [];
    $importedRecordsCount = 0;
    $totalDamagedQuantity = 0;

    foreach ($itemsToProcess as $item) {
        $rowNum = $item['row_num'];
        $qty = $item['quantity'];
        $invStatus = $item['inventory_status'];
        $matchedProd = null;

        // Try matching product
        if (!empty($item['product_id'])) {
            $pId = (int)$item['product_id'];
            if (!isset($productsCache[$pId])) {
                $stmtFindById->execute([$pId]);
                $found = $stmtFindById->fetch(PDO::FETCH_ASSOC);
                if ($found) {
                    $productsCache[$pId] = $found;
                }
            }
            $matchedProd = $productsCache[$pId] ?? null;
        }

        if (!$matchedProd && !empty($item['code'])) {
            $stmtFindByCode->execute([$item['code'], $item['code'], $item['code']]);
            $found = $stmtFindByCode->fetch(PDO::FETCH_ASSOC);
            if ($found) {
                $pId = (int)$found['id'];
                if (!isset($productsCache[$pId])) {
                    $productsCache[$pId] = $found;
                }
                $matchedProd = $productsCache[$pId];
            }
        }

        if (!$matchedProd && !empty($item['name']) && $invStatus === 'In Inventory') {
            $stmtFindByName->execute([$item['name']]);
            $found = $stmtFindByName->fetch(PDO::FETCH_ASSOC);
            if ($found) {
                $pId = (int)$found['id'];
                if (!isset($productsCache[$pId])) {
                    $productsCache[$pId] = $found;
                }
                $matchedProd = $productsCache[$pId];
            }
        }

        if ($invStatus === 'In Inventory') {
            if (!$matchedProd) {
                throw new Exception("Row {$rowNum}: Could not find product with ID \"{$item['product_id']}\" / Code \"{$item['code']}\" in active inventory.");
            }

            $pId = (int)$matchedProd['id'];
            $currentAvailable = (int)$productsCache[$pId]['stock_quantity'];

            if ($currentAvailable < $qty) {
                throw new Exception("Row {$rowNum}: Insufficient inventory stock for \"{$matchedProd['name']}\" (ID #{$pId}). Requested damaged: {$qty}, but only {$currentAvailable} available.");
            }

            // Deduct stock from active inventory
            $newStock = max(0, $currentAvailable - $qty);
            $productsCache[$pId]['stock_quantity'] = $newStock;
            $updateStockStmt->execute([$newStock, $pId]);

            // Format variation from matched product if not provided in Excel
            $variation = $item['variation'];
            if (empty($variation)) {
                $hasColor = !empty($matchedProd['color']) && $matchedProd['color'] !== 'N/A' && $matchedProd['color'] !== '—';
                $hasSize = !empty($matchedProd['size']) && $matchedProd['size'] !== 'N/A' && $matchedProd['size'] !== '—';
                $catLower = strtolower((string)$matchedProd['category']);

                if ($catLower === 'supplies') {
                    $variation = $hasSize ? $matchedProd['size'] : ($hasColor ? $matchedProd['color'] : '');
                } elseif ($hasColor && $hasSize) {
                    $variation = $matchedProd['color'] . ' / ' . $matchedProd['size'];
                } elseif ($hasColor) {
                    $variation = $matchedProd['color'];
                } elseif ($hasSize) {
                    $variation = $matchedProd['size'];
                } else {
                    $variation = '';
                }
            }

            $category = $matchedProd['category'] ?: ($item['category'] ?: 'General');
            $originalPrice = (float)$matchedProd['price'];
            $imageUrl = $matchedProd['image_url'] ?: 'assets/img/cotton.png';
            $itemName = $matchedProd['name'];

            $insertStmt->execute([
                $pId,
                $itemName,
                $originalPrice,
                $qty,
                $item['condition'],
                $item['reason'],
                $imageUrl,
                'In Inventory',
                $category,
                $variation,
                $item['delivery_source']
            ]);

            log_activity(
                $pdo,
                'Stock Deducted (Damaged Excel Import)',
                "Imported {$qty}x damaged \"{$itemName}\" (ID: #{$pId}) via Excel. Stock reduced from {$currentAvailable} to {$newStock}.",
                'assignment_late'
            );

        } else {
            // Not Yet in Inventory (pre-inventory damaged shipment)
            $itemName = $item['name'];
            if (empty($itemName)) {
                if ($matchedProd) {
                    $itemName = $matchedProd['name'];
                } else {
                    throw new Exception("Row {$rowNum}: Product Name is required for newly delivered damaged items.");
                }
            }

            $category = $item['category'] ?: ($matchedProd['category'] ?? 'General');
            $variation = $item['variation'] ?: '';
            if (empty($variation) && !empty($item['size'])) {
                $variation = $item['size'];
            }
            $originalPrice = $matchedProd ? (float)$matchedProd['price'] : 0.00;
            $imageUrl = $matchedProd['image_url'] ?? 'assets/img/cotton.png';

            $insertStmt->execute([
                $matchedProd ? (int)$matchedProd['id'] : null,
                $itemName,
                $originalPrice,
                $qty,
                $item['condition'],
                $item['reason'],
                $imageUrl,
                'Not Yet in Inventory',
                $category,
                $variation,
                $item['delivery_source']
            ]);

            log_activity(
                $pdo,
                'Damaged Item Imported (Pre-Inventory)',
                "Imported {$qty}x pre-inventory damaged item \"{$itemName}\" via Excel ({$item['condition']}).",
                'assignment_late'
            );
        }

        $importedRecordsCount++;
        $totalDamagedQuantity += $qty;
    }

    $pdo->commit();

    send_admin_notification_email(
        'Damaged Items Imported via Excel',
        "A batch of {$importedRecordsCount} damaged item records ({$totalDamagedQuantity} total units) has been imported successfully via Excel.",
        [
            'Total Records'    => $importedRecordsCount,
            'Total Units'      => $totalDamagedQuantity,
            'Imported By'      => $_SESSION['user']['username'] ?? 'Staff/Admin'
        ],
        'Normal',
        'View Damaged Inventory',
        '../damaged_inventory.php'
    );

    respond_damaged_import(
        true,
        "Successfully imported {$importedRecordsCount} damaged item record(s) ({$totalDamagedQuantity} total units). Inventory stocks updated accordingly.",
        [
            'records_imported' => $importedRecordsCount,
            'total_quantity'   => $totalDamagedQuantity
        ],
        $isAjax
    );

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    respond_damaged_import(false, $e->getMessage(), [], $isAjax);
}

