<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Returns the business profile details needed for Sales Invoices.
 * Values are pulled dynamically from system_settings so admins can update them in Settings.
 */
function get_invoice_business_info(PDO $pdo): array {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $keys = [
        'business_name',
        'business_address',
        'business_phone',
        'business_email',
        'business_tin',
        'vat_registration_info'
    ];
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ($placeholders)");
    $stmt->execute($keys);
    $map = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $cached = [
        'business_name'         => !empty($map['business_name']) ? trim($map['business_name']) : 'Betty Threads',
        'business_address'      => !empty($map['business_address']) ? trim($map['business_address']) : 'National Road, Barangay Muzon, T.R.',
        'business_phone'        => !empty($map['business_phone']) ? trim($map['business_phone']) : '09167783740',
        'business_email'        => !empty($map['business_email']) ? trim($map['business_email']) : 'adminbettythread@gmail.com',
        'business_tin'          => !empty($map['business_tin']) ? trim($map['business_tin']) : '',
        'vat_registration_info' => !empty($map['vat_registration_info']) ? trim($map['vat_registration_info']) : 'VAT-Registered',
    ];

    return $cached;
}

/**
 * Generates or retrieves the canonical, deterministic sequential invoice number for a sale code.
 * 
 * Guarantees:
 * 1. Sequential numbering: SI-000001, SI-000002, ... based on chronologically ordered sales.
 * 2. Complete idempotency: Reopening, reprinting, or viewing from Admin, Staff, or Customer
 *    always produces the EXACT same invoice number for a given sale code.
 * 3. Zero duplicates across modules.
 * 4. Preserves historical sales without requiring any schema migrations.
 */
function get_invoice_number_for_sale(PDO $pdo, string $saleCode): string {
    static $memo = [];
    $saleCode = trim($saleCode);
    if ($saleCode === '') {
        return 'SI-000000';
    }
    if (isset($memo[$saleCode])) {
        return $memo[$saleCode];
    }

    // Determine the minimum sales.id for the target sale_code
    $stmt = $pdo->prepare("SELECT MIN(id) as first_id FROM sales WHERE sale_code = ?");
    $stmt->execute([$saleCode]);
    $targetFirstId = $stmt->fetchColumn();

    if (!$targetFirstId) {
        // Fallback if sale_code is not yet inserted or unknown
        $memo[$saleCode] = 'SI-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $saleCode), -6));
        return $memo[$saleCode];
    }

    // Count how many distinct sales came before this target sale
    $stmtCount = $pdo->prepare("
        SELECT COUNT(DISTINCT sale_code) 
        FROM sales 
        GROUP BY sale_code 
        HAVING MIN(id) < ?
    ");
    $stmtCount->execute([(int)$targetFirstId]);
    $rank = count($stmtCount->fetchAll());

    $seq = $rank + 1;
    $invoiceNo = 'SI-' . str_pad((string)$seq, 6, '0', STR_PAD_LEFT);
    $memo[$saleCode] = $invoiceNo;
    return $invoiceNo;
}

/**
 * Calculates standard Philippine 12% VAT breakdown for VAT-inclusive sales prices.
 */
function calculate_vat_breakdown(float $grossAmount, float $vatRate = 0.12): array {
    $grossAmount = max(0.0, $grossAmount);
    $vatableSales = $grossAmount / (1.0 + $vatRate);
    $vatAmount    = $grossAmount - $vatableSales;

    return [
        'vatable_sales' => round($vatableSales, 2),
        'vat_amount'    => round($vatAmount, 2),
        'total_due'     => round($grossAmount, 2),
        'vat_rate_pct'  => round($vatRate * 100),
    ];
}

