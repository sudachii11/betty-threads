<?php
/**
 * Automated & Manual Backup Handler for Betty Threads
 * Backs up Sales, Transactions, and Inventory into separate CSV files.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Backup Directory Path
define('BACKUP_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'backups');

/**
 * Ensure the backups table and backup directory exist.
 */
function init_backup_system(PDO $pdo): void {
    if (!is_dir(BACKUP_DIR)) {
        mkdir(BACKUP_DIR, 0755, true);
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS backups (
            id INT AUTO_INCREMENT PRIMARY KEY,
            backup_type ENUM('sales', 'transactions', 'inventory') NOT NULL,
            file_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            file_size INT DEFAULT 0,
            record_count INT DEFAULT 0,
            status ENUM('Completed', 'Failed') NOT NULL DEFAULT 'Completed',
            error_message TEXT NULL,
            triggered_by VARCHAR(50) NOT NULL DEFAULT 'System Cron',
            backup_date DATETIME NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_backup_date (backup_date),
            INDEX idx_type (backup_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS backup_schedule_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            last_run_date DATE NOT NULL,
            status VARCHAR(50) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_last_run (last_run_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
}

/**
 * Clean & format a value for CSV output.
 */
function clean_csv_val($val): string {
    if ($val === null) return '';
    $val = (string)$val;
    // Replace carriage returns
    return str_replace(["\r\n", "\r", "\n"], " ", $val);
}

/**
 * Generate CSV for a specific category: 'sales', 'transactions', or 'inventory'
 */
function generate_backup_csv(PDO $pdo, string $category, string $timestampStr, string $triggeredBy = 'System Cron'): array {
    init_backup_system($pdo);

    $dateSlug = date('Y-m-d_His', strtotime($timestampStr));
    $fileName = "backup_{$category}_{$dateSlug}.csv";
    $filePath = BACKUP_DIR . DIRECTORY_SEPARATOR . $fileName;

    try {
        $fp = fopen($filePath, 'w');
        if (!$fp) {
            throw new Exception("Unable to write file to: {$filePath}");
        }

        // Add UTF-8 BOM so Excel opens accents and symbols properly
        fprintf($fp, chr(0xEF) . chr(0xBB) . chr(0xBF));

        $count = 0;

        if ($category === 'sales') {
            $headers = [
                'Sale ID', 'Sale Code', 'Customer ID', 'Customer Name', 'Product ID', 'Product Name',
                'Color', 'Size', 'Category', 'Quantity', 'Unit Price', 'Total Amount',
                'Payment Method', 'Status', 'Sale Date'
            ];
            fputcsv($fp, $headers);

            $stmt = $pdo->query("
                SELECT 
                    s.*,
                    p.name as product_name,
                    p.color as product_color,
                    p.size as product_size,
                    p.category as product_category
                FROM sales s
                LEFT JOIN products p ON s.product_id = p.id
                ORDER BY s.id ASC
            ");

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $count++;
                fputcsv($fp, [
                    $row['id'] ?? '',
                    $row['sale_code'] ?? '',
                    $row['customer_id'] ?? 'N/A',
                    $row['customer_name'] ?? 'Walk-in',
                    $row['product_id'] ?? '',
                    $row['product_name'] ?? 'N/A',
                    $row['color'] ?? ($row['product_color'] ?? ''),
                    $row['size'] ?? ($row['product_size'] ?? ''),
                    $row['category'] ?? ($row['product_category'] ?? ''),
                    $row['quantity'] ?? 0,
                    $row['unit_price'] ?? 0.00,
                    $row['total_amount'] ?? 0.00,
                    $row['payment_method'] ?? 'Cash',
                    $row['status'] ?? 'Completed',
                    $row['sale_date'] ?? ''
                ]);
            }

        } elseif ($category === 'transactions') {
            $headers = [
                'Transaction ID', 'Sale ID', 'Sale Code', 'Customer ID',
                'Customer Name', 'Reference No', 'Amount', 'Payment Method',
                'Status', 'Customer Phone', 'Delivery / Customer Address', 'Transaction Date'
            ];
            fputcsv($fp, $headers);

            $stmt = $pdo->query("
                SELECT 
                    t.*,
                    s.sale_code,
                    s.payment_method as sale_payment_method,
                    u.phone as user_phone,
                    u.address as user_address
                FROM transactions t
                LEFT JOIN sales s ON t.sale_id = s.id
                LEFT JOIN users u ON t.customer_id = u.id
                ORDER BY t.id ASC
            ");

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $count++;
                $phone = $row['customer_phone'] ?? ($row['phone'] ?? ($row['user_phone'] ?? ''));
                $address = $row['delivery_address'] ?? ($row['address'] ?? ($row['user_address'] ?? ''));
                $pm = $row['sale_payment_method'] ?? ($row['payment_method'] ?? 'Cash');
                $saleCode = $row['sale_code'] ?? ('#BT-' . str_pad((string)$row['id'], 4, '0', STR_PAD_LEFT));

                fputcsv($fp, [
                    $row['id'] ?? '',
                    $row['sale_id'] ?? '',
                    $saleCode,
                    $row['customer_id'] ?? '',
                    $row['customer_name'] ?? '',
                    $row['reference_no'] ?? '',
                    $row['amount'] ?? ($row['total_amount'] ?? 0.00),
                    $pm,
                    $row['status'] ?? 'Pending',
                    $phone,
                    clean_csv_val($address),
                    $row['transaction_date'] ?? ($row['created_at'] ?? '')
                ]);
            }

        } elseif ($category === 'inventory') {
            $headers = [
                'Product ID', 'Product Code', 'Item Code', 'SKU', 'Item Name', 'Category', 'Color',
                'Size', 'Cost Price', 'Selling Price', 'Stock Quantity', 'Max Stock / Reorder',
                'Stock Status', 'Archived', 'Created At'
            ];
            fputcsv($fp, $headers);

            $stmt = $pdo->query("
                SELECT p.*
                FROM products p
                ORDER BY p.id ASC
            ");

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $count++;
                $stockQty = (int)($row['stock_quantity'] ?? 0);
                $threshold = (int)($row['max_stock'] ?? ($row['reorder_level'] ?? 10));
                
                $stockStat = 'In Stock';
                if ($stockQty <= 0) {
                    $stockStat = 'Out of Stock';
                } elseif ($threshold > 0 && ($stockQty / $threshold) <= 0.2) {
                    $stockStat = 'Critical';
                } elseif ($threshold > 0 && ($stockQty / $threshold) <= 0.5) {
                    $stockStat = 'Low Stock';
                }

                fputcsv($fp, [
                    $row['id'] ?? '',
                    $row['product_id_code'] ?? '',
                    $row['item_code'] ?? '',
                    $row['sku'] ?? '',
                    $row['name'] ?? '',
                    $row['category'] ?? '',
                    $row['color'] ?? '',
                    $row['size'] ?? '',
                    $row['cost_price'] ?? 0.00,
                    $row['price'] ?? 0.00,
                    $stockQty,
                    $threshold,
                    $stockStat,
                    !empty($row['is_archived']) ? 'Yes' : 'No',
                    $row['created_at'] ?? ''
                ]);
            }
        }

        fclose($fp);
        $fileSize = file_exists($filePath) ? filesize($filePath) : 0;

        // Record successful backup in database
        $ins = $pdo->prepare("
            INSERT INTO backups (backup_type, file_name, file_path, file_size, record_count, status, triggered_by, backup_date)
            VALUES (?, ?, ?, ?, ?, 'Completed', ?, ?)
        ");
        $ins->execute([
            $category,
            $fileName,
            $filePath,
            $fileSize,
            $count,
            $triggeredBy,
            $timestampStr
        ]);

        return [
            'success' => true,
            'category' => $category,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'record_count' => $count,
            'status' => 'Completed'
        ];

    } catch (Throwable $e) {
        if (isset($fp) && is_resource($fp)) {
            fclose($fp);
        }
        if (file_exists($filePath) && filesize($filePath) === 0) {
            @unlink($filePath);
        }

        // Record failed backup
        try {
            $ins = $pdo->prepare("
                INSERT INTO backups (backup_type, file_name, file_path, file_size, record_count, status, error_message, triggered_by, backup_date)
                VALUES (?, ?, ?, 0, 0, 'Failed', ?, ?, ?)
            ");
            $ins->execute([
                $category,
                $fileName,
                $filePath,
                $e->getMessage(),
                $triggeredBy,
                $timestampStr
            ]);
        } catch (Throwable $inner) {}

        return [
            'success' => false,
            'category' => $category,
            'file_name' => $fileName,
            'status' => 'Failed',
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Send backup completion email with all generated CSV files attached.
 */
function send_backup_email_notification(PDO $pdo, array $backupResults, string $timestampStr, string $triggeredBy): array {
    $adminEmail = 'adminbettythread@gmail.com';
    try {
        $biz = get_business_profile($pdo);
        if (!empty($biz['business_email']) && filter_var($biz['business_email'], FILTER_VALIDATE_EMAIL)) {
            $adminEmail = $biz['business_email'];
        }
    } catch (Throwable $e) {}

    require_once __DIR__ . '/PHPMailer/Exception.php';
    require_once __DIR__ . '/PHPMailer/SMTP.php';
    require_once __DIR__ . '/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/../config/mail.php';

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->AuthType   = 'LOGIN';
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ];

        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($adminEmail);

        $attachedCount = 0;
        $rowsHtml = '';
        foreach ($backupResults as $cat => $res) {
            $catUpper = strtoupper($cat);
            $fileName = $res['file_name'] ?? 'N/A';
            $filePath = BACKUP_DIR . DIRECTORY_SEPARATOR . $fileName;
            $status   = $res['status'] ?? 'Failed';
            $records  = number_format((int)($res['record_count'] ?? 0));
            $sizeKb   = isset($res['file_size']) ? round($res['file_size'] / 1024, 1) . ' KB' : '0 KB';

            if ($status === 'Completed' && file_exists($filePath)) {
                $mail->addAttachment($filePath, $fileName);
                $attachedCount++;
                $statusBadge = '<span style="color:#059669; font-weight:bold;">Completed</span>';
            } else {
                $statusBadge = '<span style="color:#dc2626; font-weight:bold;">Failed</span>';
            }

            $rowsHtml .= "
                <tr>
                    <td style='padding:10px 12px; border-bottom:1px solid #e2e8f0; font-weight:bold;'>{$catUpper}</td>
                    <td style='padding:10px 12px; border-bottom:1px solid #e2e8f0; font-family:monospace; font-size:12px;'>{$fileName}</td>
                    <td style='padding:10px 12px; border-bottom:1px solid #e2e8f0;'>{$records} rows</td>
                    <td style='padding:10px 12px; border-bottom:1px solid #e2e8f0;'>{$sizeKb}</td>
                    <td style='padding:10px 12px; border-bottom:1px solid #e2e8f0;'>{$statusBadge}</td>
                </tr>
            ";
        }

        $formattedDate = date('F d, Y - h:i A', strtotime($timestampStr));
        $mail->isHTML(true);
        $mail->Subject = "Betty Threads Weekly Data Backup ({$formattedDate} PHT)";

        $content = "
            <p style='margin-top:0;'>Hello Betty Threads Administrator,</p>
            <p>Your weekly automated data backup has been generated successfully on <strong>{$formattedDate} (Philippine Time)</strong>.</p>
            <p style='margin-bottom:6px;'><strong>Triggered By:</strong> {$triggeredBy}</p>
            
            <table style='width:100%; border-collapse:collapse; margin:20px 0; font-size:13px; text-align:left; background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; overflow:hidden;'>
                <thead>
                    <tr style='background:#f8fafc; border-bottom:2px solid #e2e8f0; color:#475569; font-size:11px; text-transform:uppercase; letter-spacing:0.5px;'>
                        <th style='padding:10px 12px;'>Category</th>
                        <th style='padding:10px 12px;'>File Name</th>
                        <th style='padding:10px 12px;'>Records</th>
                        <th style='padding:10px 12px;'>Size</th>
                        <th style='padding:10px 12px;'>Status</th>
                    </tr>
                </thead>
                <tbody>
                    {$rowsHtml}
                </tbody>
            </table>

            <div style='background:#fdf2f8; border:1px solid #fbcfe8; border-radius:8px; padding:14px; margin-top:20px;'>
                <strong style='color:#be185d;'>Attached CSV Files ({$attachedCount}):</strong>
                <p style='margin:6px 0 0; font-size:12px; color:#6b7280; line-height:1.5;'>
                    All CSV backups are attached directly to this email. You can:
                    <ul style='margin:4px 0 0; padding-left:20px; font-size:12px; color:#4b5563;'>
                        <li>Click <strong>'Add to Drive'</strong> next to each attachment to store it directly into Google Drive.</li>
                        <li>Click any attachment to preview it immediately in <strong>Google Sheets</strong>.</li>
                        <li>Download them offline to open in Microsoft Excel.</li>
                    </ul>
                </p>
            </div>
        ";

        $mail->Body = get_email_template('Automated Weekly Data Backup', $content);
        $mail->send();

        return ['success' => true, 'recipient' => $adminEmail, 'attached' => $attachedCount];
    } catch (\Throwable $e) {
        $logDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        @file_put_contents(
            $logDir . DIRECTORY_SEPARATOR . 'backup_email_log.txt',
            date('Y-m-d H:i:s') . ' | Email dispatch failed: ' . $e->getMessage() . PHP_EOL,
            FILE_APPEND
        );
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Run a full automated backup (Sales, Transactions, Inventory).
 */
function run_full_backup(PDO $pdo, string $triggeredBy = 'System Cron', bool $sendEmail = true): array {
    $now = date('Y-m-d H:i:s');
    $results = [];
    $categories = ['sales', 'transactions', 'inventory'];

    foreach ($categories as $cat) {
        $results[$cat] = generate_backup_csv($pdo, $cat, $now, $triggeredBy);
    }

    $emailStatus = null;
    if ($sendEmail) {
        $emailStatus = send_backup_email_notification($pdo, $results, $now, $triggeredBy);
    }

    return [
        'timestamp' => $now,
        'results' => $results,
        'email_status' => $emailStatus
    ];
}

/**
 * Webhook or Automatic Trigger Check:
 * Checks if current day is Saturday and if the weekly backup for this Saturday has been executed yet.
 * If not, executes the full backup and records it.
 */
function check_and_run_weekly_schedule(PDO $pdo): bool {
    init_backup_system($pdo);

    // Saturday in date('w') is 6
    $currentDayOfWeek = (int)date('w');
    if ($currentDayOfWeek !== 6) {
        return false;
    }

    $todayDate = date('Y-m-d');

    // Check if this Saturday already ran
    $stmt = $pdo->prepare("SELECT id FROM backup_schedule_logs WHERE last_run_date = ? LIMIT 1");
    $stmt->execute([$todayDate]);
    if ($stmt->fetch()) {
        return false; // Already ran today
    }

    // Execute backup (with automated email dispatch)
    $res = run_full_backup($pdo, 'Automated Weekly Schedule', true);

    // Log that this Saturday has been processed
    $logStmt = $pdo->prepare("INSERT INTO backup_schedule_logs (last_run_date, status) VALUES (?, 'Completed')");
    $logStmt->execute([$todayDate]);

    return true;
}

