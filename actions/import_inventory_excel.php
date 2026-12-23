<?php
/**
 * Import Inventory from Excel (.xls, .xlsx) or CSV (.csv) file and apply updates or additions to the products table.
 * Automatically matches products by ID, Product Code (product_id_code), Item Code, or SKU.
 * Updates fields edited in the spreadsheet (Stock, Price, Cost Price, Name, Category, Color, Size, Max Stock, etc.).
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

function respond_import($success, $message, $details = [], $isAjax = false) {
    $GLOBALS['_import_responded'] = true;
    // Discard any stray PHP output/warnings before sending JSON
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
    redirect_with_message('inventory.php', $message, $type);
}

// Global exception handler
set_exception_handler(function(Throwable $e) use ($isAjax) {
    if (!$GLOBALS['_import_responded']) {
        respond_import(false, 'Server error: ' . $e->getMessage(), [], $isAjax);
    }
});

register_shutdown_function(function() use ($isAjax) {
    if ($GLOBALS['_import_responded']) {
        return; // Already sent a response, don't double-fire
    }
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        respond_import(false, 'Fatal server error: ' . $err['message'] . ' on line ' . $err['line'], [], $isAjax);
    }
});

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/SimpleXLSReader.php';

// Authentication check for AJAX or normal POST
if (!is_logged_in()) {
    respond_import(false, 'Please log in to continue.', [], $isAjax);
}

$userType = strtolower((string)($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? ''));
if (!in_array($userType, ['admin', 'staff'], true)) {
    respond_import(false, 'Unauthorized. Admin or Staff permission required.', [], $isAjax);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_import(false, 'Invalid request method.', [], $isAjax);
}

if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
    $errCode = $_FILES['excel_file']['error'] ?? 'no file';
    respond_import(false, 'Please select a valid CSV or Excel file to upload (Error code: ' . $errCode . ').', [], $isAjax);
}

$tmpPath = $_FILES['excel_file']['tmp_name'];
$origName = $_FILES['excel_file']['name'];
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

if (!in_array($ext, ['csv', 'txt', 'xls', 'xlsx'], true)) {
    respond_import(false, 'Unsupported file format. Please upload a .xls, .xlsx, or .csv file.', [], $isAjax);
}

$parsedRows = [];

// Helper to convert column letter (A, B, C... AA...) to zero-based column index
function col_letter_to_index(string $letter): int {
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
                                $targetCol = col_letter_to_index($m[1]);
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

// 3. Try SimpleXLSReader for .xls or if still empty
if (empty($parsedRows)) {
    try {
        $xlsRows = SimpleXLSReader::parse($tmpPath);
        if (!empty($xlsRows)) {
            $parsedRows = $xlsRows;
        }
    } catch (Throwable $e) {}
}

// 3. Fallback: Parse as CSV if parsedRows is still empty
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
    respond_import(false, 'The uploaded file is empty or could not be parsed. If using Excel, please save as CSV (.csv) or Excel 97-2003 (.xls).', [], $isAjax);
}

// First row is the header
$headerRow = array_shift($parsedRows);
if (empty($headerRow)) {
    respond_import(false, 'Could not find a valid header row in the file.', [], $isAjax);
}

// Normalize headers to lowercase alphanumeric
$headerMap = [];
foreach ($headerRow as $idx => $h) {
    $cleaned = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$h));
    $headerMap[$cleaned] = $idx;
}

// Helper to get row value by multiple header aliases
function get_col_val($row, $headerMap, $aliases, $default = null) {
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

$updatedCount = 0;
$insertedCount = 0;
$skippedCount = 0;

$pdo->beginTransaction();

try {
    $stmtFindById = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1 FOR UPDATE");
    $stmtFindByCode = $pdo->prepare("SELECT * FROM products WHERE (product_id_code = ? OR item_code = ?) AND is_archived = 0 LIMIT 1 FOR UPDATE");
    $stmtFindBySku = $pdo->prepare("SELECT * FROM products WHERE sku = ? AND sku != '' LIMIT 1 FOR UPDATE");
    $stmtByNameComb = $pdo->prepare("SELECT * FROM products WHERE LOWER(name) = LOWER(?) AND LOWER(color) = LOWER(?) AND LOWER(size) = LOWER(?) AND is_archived = 0 LIMIT 1 FOR UPDATE");

    foreach ($parsedRows as $row) {
        // Skip completely empty lines (ignore cells with whitespace only, but keep '0')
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

        // Extract identifier columns
        $idVal = get_col_val($row, $headerMap, ['id', 'productid', 'prodid']);
        $codeVal = get_col_val($row, $headerMap, ['productcode', 'productidcode', 'code', 'productid']);
        $itemCodeVal = get_col_val($row, $headerMap, ['itemcode', 'itemid', 'item']);
        $skuVal = get_col_val($row, $headerMap, ['sku']);

        // Field values from the spreadsheet
        $nameVal = get_col_val($row, $headerMap, ['productname', 'itemname', 'name', 'title']);
        $catVal = get_col_val($row, $headerMap, ['category', 'cat']);
        $colorVal = get_col_val($row, $headerMap, ['color', 'colour', 'colorvariation']);
        $sizeVal = get_col_val($row, $headerMap, ['size', 'variation']);
        $detailsVal = get_col_val($row, $headerMap, ['details', 'description', 'desc']);
        $costVal = get_col_val($row, $headerMap, ['costprice', 'cost']);
        $priceVal = get_col_val($row, $headerMap, ['sellingprice', 'price', 'unitprice']);
        $stockVal = get_col_val($row, $headerMap, ['stockquantity', 'stock', 'stocks', 'qty', 'quantity', 'availableqty']);
        $maxStockVal = get_col_val($row, $headerMap, ['maxstock', 'maxstockreorder', 'reorderlevel', 'threshold']);
        $archivedVal = get_col_val($row, $headerMap, ['archived', 'isarchived']);

        // Clean up common placeholders like '—', '-', 'N/A', 'undecided'
        if ($colorVal !== null && in_array(strtolower($colorVal), ['—', '-', 'n/a', 'undecided'], true)) {
            $colorVal = '—';
        }
        if ($sizeVal !== null && in_array(strtolower($sizeVal), ['—', '-', 'n/a'], true)) {
            $sizeVal = '—';
        }

        // Locate existing record
        $existing = null;
        if (!empty($idVal) && is_numeric($idVal)) {
            $stmtFindById->execute([(int)$idVal]);
            $existing = $stmtFindById->fetch(PDO::FETCH_ASSOC);
        }

        if (!$existing && !empty($codeVal)) {
            $stmtFindByCode->execute([$codeVal, $codeVal]);
            $existing = $stmtFindByCode->fetch(PDO::FETCH_ASSOC);
        }

        if (!$existing && !empty($itemCodeVal)) {
            $stmtFindByCode->execute([$itemCodeVal, $itemCodeVal]);
            $existing = $stmtFindByCode->fetch(PDO::FETCH_ASSOC);
        }

        if (!$existing && !empty($skuVal)) {
            $stmtFindBySku->execute([$skuVal]);
            $existing = $stmtFindBySku->fetch(PDO::FETCH_ASSOC);
        }

        if (!$existing && !empty($nameVal)) {
            // First try with color + size
            $stmtByNameComb->execute([$nameVal, (string)$colorVal, (string)$sizeVal]);
            $existing = $stmtByNameComb->fetch(PDO::FETCH_ASSOC);

            // If not found, try matching by name alone if only one exists with that name
            if (!$existing) {
                $stmtByNameSingle = $pdo->prepare("SELECT * FROM products WHERE LOWER(name) = LOWER(?) AND is_archived = 0");
                $stmtByNameSingle->execute([$nameVal]);
                $matchedByName = $stmtByNameSingle->fetchAll(PDO::FETCH_ASSOC);
                if (count($matchedByName) === 1) {
                    $existing = $matchedByName[0];
                }
            }
        }

        if ($existing) {
            // ================= UPDATE EXISTING PRODUCT =================
            $prodId = (int)$existing['id'];

            $newName = ($nameVal !== null && $nameVal !== '') ? ucwords(strtolower($nameVal)) : $existing['name'];
            $newCat = ($catVal !== null && $catVal !== '') ? normalize_category($catVal) : $existing['category'];
            $newColor = ($colorVal !== null) ? ucwords(strtolower($colorVal)) : $existing['color'];
            $newSize = ($sizeVal !== null) ? $sizeVal : $existing['size'];
            $newDetails = ($detailsVal !== null) ? $detailsVal : $existing['details'];
            $newCost = ($costVal !== null && $costVal !== '') ? max(0, (float)preg_replace('/[^0-9.]/', '', $costVal)) : (float)$existing['cost_price'];
            $newPrice = ($priceVal !== null && $priceVal !== '') ? max(0, (float)preg_replace('/[^0-9.]/', '', $priceVal)) : (float)$existing['price'];
            $newStock = ($stockVal !== null && trim($stockVal) !== '') ? (int)preg_replace('/[^0-9]/', '', $stockVal) : (int)$existing['stock_quantity'];
            $newMaxStock = ($maxStockVal !== null && trim($maxStockVal) !== '') ? max(1, (int)preg_replace('/[^0-9]/', '', $maxStockVal)) : max(1, (int)($existing['max_stock'] ?? 100));

            $newArchived = $existing['is_archived'];
            if ($archivedVal !== null && $archivedVal !== '') {
                $lowerArch = strtolower(trim($archivedVal));
                $newArchived = in_array($lowerArch, ['1', 'yes', 'true', 'y', 'archived']) ? 1 : 0;
            }

            // Safely update with or without updated_at column
            try {
                $updateStmt = $pdo->prepare("
                    UPDATE products SET
                        name = ?,
                        category = ?,
                        color = ?,
                        size = ?,
                        details = ?,
                        cost_price = ?,
                        price = ?,
                        stock_quantity = ?,
                        max_stock = ?,
                        is_archived = ?,
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $updateStmt->execute([
                    $newName,
                    $newCat,
                    $newColor,
                    $newSize,
                    $newDetails,
                    $newCost,
                    $newPrice,
                    $newStock,
                    $newMaxStock,
                    $newArchived,
                    $prodId
                ]);
            } catch (Throwable $updErr) {
                // If updated_at column does not exist in schema, update without it
                $updateStmt = $pdo->prepare("
                    UPDATE products SET
                        name = ?,
                        category = ?,
                        color = ?,
                        size = ?,
                        details = ?,
                        cost_price = ?,
                        price = ?,
                        stock_quantity = ?,
                        max_stock = ?,
                        is_archived = ?
                    WHERE id = ?
                ");
                $updateStmt->execute([
                    $newName,
                    $newCat,
                    $newColor,
                    $newSize,
                    $newDetails,
                    $newCost,
                    $newPrice,
                    $newStock,
                    $newMaxStock,
                    $newArchived,
                    $prodId
                ]);
            }

            // Trigger stock alert email/notification if stock dropped to critical or out of stock
            if (function_exists('check_and_notify_stock_alerts')) {
                try {
                    check_and_notify_stock_alerts($pdo, $prodId);
                } catch (Throwable $e) {}
            }

            $updatedCount++;
        } else {
            // ================= INSERT NEW PRODUCT IF SUFFICIENT DATA =================
            if (!empty($nameVal)) {
                $newName = ucwords(strtolower($nameVal));
                $newCat = !empty($catVal) ? normalize_category($catVal) : 'Threads';
                $newColor = !empty($colorVal) ? ucwords(strtolower($colorVal)) : '—';
                $newSize = !empty($sizeVal) ? $sizeVal : '—';
                $newDetails = !empty($detailsVal) ? $detailsVal : '—';
                $newCost = !empty($costVal) ? max(0, (float)preg_replace('/[^0-9.]/', '', $costVal)) : 0.00;
                $newPrice = !empty($priceVal) ? max(0, (float)preg_replace('/[^0-9.]/', '', $priceVal)) : 0.00;
                $newStock = !empty($stockVal) ? max(0, (int)preg_replace('/[^0-9]/', '', $stockVal)) : 0;
                $newMaxStock = !empty($maxStockVal) ? max(1, (int)preg_replace('/[^0-9]/', '', $maxStockVal)) : 100;

                $finalItemCode = !empty($itemCodeVal) ? $itemCodeVal : generate_item_code($pdo, $newCat);
                $finalProdCode = !empty($codeVal) ? $codeVal : ('PROD-' . $finalItemCode);
                $finalSku = !empty($skuVal) ? $skuVal : generate_sku($newCat, $newName);

                $insertStmt = $pdo->prepare("
                    INSERT INTO products (
                        product_id_code,
                        item_code,
                        sku,
                        name,
                        category,
                        color,
                        size,
                        details,
                        cost_price,
                        price,
                        stock_quantity,
                        max_stock,
                        is_archived,
                        created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, NOW())
                ");
                $insertStmt->execute([
                    $finalProdCode,
                    $finalItemCode,
                    $finalSku,
                    $newName,
                    $newCat,
                    $newColor,
                    $newSize,
                    $newDetails,
                    $newCost,
                    $newPrice,
                    $newStock,
                    $newMaxStock
                ]);

                $newProdId = (int)$pdo->lastInsertId();
                if (function_exists('check_and_notify_stock_alerts')) {
                    try {
                        check_and_notify_stock_alerts($pdo, $newProdId);
                    } catch (Throwable $e) {}
                }

                $insertedCount++;
            } else {
                $skippedCount++;
            }
        }
    }

    $pdo->commit();

    $userName = $_SESSION['user']['full_name'] ?? $_SESSION['user']['username'] ?? 'User';
    log_activity($pdo, 'Inventory Imported', "{$userName} imported spreadsheet ({$origName}): {$updatedCount} updated, {$insertedCount} added.", 'inventory');

    $msg = "Import completed successfully! Updated {$updatedCount} product(s)" . ($insertedCount > 0 ? " and added {$insertedCount} new product(s)." : ".");
    if ($skippedCount > 0) {
        $msg .= " ({$skippedCount} empty row(s) skipped).";
    }

    $firstDebug = [];
    if (!empty($parsedRows)) {
        $firstDebug['total_parsed_rows'] = count($parsedRows);
        $firstDebug['sample_row_0'] = $parsedRows[0] ?? [];
    }

    respond_import(true, $msg, [
        'updated' => $updatedCount,
        'inserted' => $insertedCount,
        'skipped' => $skippedCount,
        'header_map' => $headerMap,
        'parsed_count' => count($parsedRows),
        'debug' => $firstDebug
    ], $isAjax);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    respond_import(false, 'Import failed: ' . $e->getMessage(), [], $isAjax);
}
