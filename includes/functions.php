<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'path' => '/'
    ]);
    session_start();
}

function redirect_with_message(string $page, string $message, string $type = 'success'): void {
    // Clean up $page in case it contains a full URL
    if (str_starts_with($page, 'http://') || str_starts_with($page, 'https://')) {
        $parsed = parse_url($page);
        $page = ltrim($parsed['path'] ?? '', '/');
        $pathParts = explode('/', $page);
        $page = end($pathParts);
        if (!empty($parsed['query'])) {
            $page .= '?' . $parsed['query'];
        }
    }

    // Strip leading ../ and ./ and /
    while (str_starts_with($page, '../') || str_starts_with($page, './') || str_starts_with($page, '/')) {
        if (str_starts_with($page, '../')) {
            $page = substr($page, 3);
        } elseif (str_starts_with($page, './')) {
            $page = substr($page, 2);
        } else {
            $page = ltrim($page, '/');
        }
    }

    // Determine prefix based on the currently executing script location
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $prefix = str_contains($script, '/actions/') ? '../' : '';

    $separator = str_contains($page, '?') ? '&' : '?';
    header('Location: ' . $prefix . $page . $separator . 'message=' . urlencode($message) . '&type=' . urlencode($type));
    exit;
}

function validate_password(string $password): true|string {
    if (strlen($password) < 8) return 'Password must be at least 8 characters long.';
    if (!preg_match('/[A-Z]/', $password)) return 'Password must contain at least 1 uppercase letter.';
    if (!preg_match('/[a-z]/', $password)) return 'Password must contain at least 1 lowercase letter.';
    if (!preg_match('/[0-9]/', $password)) return 'Password must contain at least 1 number.';
    if (!preg_match('/[^a-zA-Z0-9]/', $password)) return 'Password must contain at least 1 special character.';
    return true;
}

/**
 * Ensures password history table exists and validates that a new password
 * has not been used as the current password or in the user's last 5 previously used passwords.
 */
function ensure_password_history_table(PDO $pdo): void {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS password_history (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_created (user_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    } catch (\Throwable $e) {}
}

function check_password_history(PDO $pdo, int $userId, string $newPassword): true|string {
    ensure_password_history_table($pdo);

    // 1. Check against current password in users table
    $currentUser = fetch_one($pdo, "SELECT password_hash FROM users WHERE id = ? LIMIT 1", [$userId]);
    if ($currentUser && !empty($currentUser['password_hash'])) {
        if (password_verify($newPassword, $currentUser['password_hash'])) {
            return 'You cannot reuse your current password. Please choose a different password.';
        }
    }

    // 2. Check against last 5 recorded passwords in password_history
    try {
        $stmt = $pdo->prepare("SELECT password_hash FROM password_history WHERE user_id = ? ORDER BY id DESC LIMIT 5");
        $stmt->execute([$userId]);
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($history as $row) {
            if (!empty($row['password_hash']) && password_verify($newPassword, $row['password_hash'])) {
                return 'You cannot reuse any of your last 5 previously used passwords.';
            }
        }
    } catch (\Throwable $e) {}

    return true;
}

function record_password_history(PDO $pdo, int $userId, string $passwordHash): void {
    ensure_password_history_table($pdo);
    try {
        $stmt = $pdo->prepare("INSERT INTO password_history (user_id, password_hash, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$userId, $passwordHash]);
    } catch (\Throwable $e) {}
}

function add_notification(PDO $pdo, int $customerId, string $title, string $message, string $type = 'system', ?string $saleCode = null): bool {
    try {
        $userStmt = $pdo->prepare("SELECT email, order_notifications FROM users WHERE id = ?");
        $userStmt->execute([$customerId]);
        $userData = $userStmt->fetch();

        $isOrderRelated = in_array($type, ['order', 'payment']);
        $wantsOrderNotifs = $userData && (int)$userData['order_notifications'] === 1;

        // If it's an order notification and the user turned it off, don't notify them
        if ($isOrderRelated && !$wantsOrderNotifs) {
            return true; 
        }

        $stmt = $pdo->prepare("INSERT INTO customer_notifications (customer_id, title, message, type, sale_code) VALUES (?, ?, ?, ?, ?)");
        $success = $stmt->execute([$customerId, $title, $message, $type, $saleCode]);
        
        if ($success && $userData && !empty($userData['email'])) {
            send_customer_email($userData['email'], "Betty Threads: " . $title, $message);
        }
        
        return $success;
    } catch (PDOException $e) {
        return false;
    }
}

function add_system_notification(PDO $pdo, string $targetRole, string $title, string $message, string $type = 'system', ?string $relatedId = null): bool {
    try {
        if ($targetRole === 'all') {
            $stmt = $pdo->prepare("INSERT INTO system_notifications (target_role, title, message, type, related_id) VALUES (?, ?, ?, ?, ?)");
            $s1 = $stmt->execute(['admin', $title, $message, $type, $relatedId]);
            $s2 = $stmt->execute(['staff', $title, $message, $type, $relatedId]);
            return $s1 && $s2;
        } else {
            $stmt = $pdo->prepare("INSERT INTO system_notifications (target_role, title, message, type, related_id) VALUES (?, ?, ?, ?, ?)");
            return $stmt->execute([$targetRole, $title, $message, $type, $relatedId]);
        }
    } catch (PDOException $e) {
        return false;
    }
}

function page_redirect_with_message(string $page, string $message, string $type = 'success', ?string $title = null): void {
    $url = $page . '?message=' . urlencode($message) . '&type=' . urlencode($type);
    if ($title !== null && $title !== '') {
        $url .= '&title=' . urlencode($title);
    }
    header('Location: ' . $url);
    exit;
}

function e(?string $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money($amount): string {
    return '₱' . number_format((float)$amount, 2);
}

function fetch_all(PDO $pdo, string $sql, array $params = []): array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function fetch_one(PDO $pdo, string $sql, array $params = []): array|false {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch();
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return isset($_SESSION['user']) && is_array($_SESSION['user']);
}

function log_audit(PDO $pdo, ?int $userId, string $eventType, string $action, ?string $reason = null): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, event_type, action, reason, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $eventType, $action, $reason, $ip, $userAgent]);
    } catch (\Throwable $e) {}
}

function get_session_timeout_minutes(?PDO $pdo = null): int {
    if ($pdo === null) {
        global $pdo;
    }
    $defaultMinutes = 30;
    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'session_timeout_minutes' LIMIT 1");
            $stmt->execute();
            $val = $stmt->fetchColumn();
            if ($val !== false && $val !== null && trim((string)$val) !== '') {
                $mins = (int)$val;
                if ($mins >= 1 && $mins <= 1440) {
                    return $mins;
                }
            }
        } catch (\Throwable $e) {}
    }
    return $defaultMinutes;
}

function check_session_timeout(string $loginRedirectPath): void {
    global $pdo;
    $timeoutMinutes = get_session_timeout_minutes($pdo ?? null);
    $timeoutSeconds = $timeoutMinutes * 60;
    
    if (isset($_SESSION['last_activity'])) {
        $inactiveTime = time() - $_SESSION['last_activity'];
        if ($inactiveTime >= $timeoutSeconds) {
            if (isset($pdo) && isset($_SESSION['user']['id'])) {
                log_audit($pdo, $_SESSION['user']['id'], 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for ' . $inactiveTime . ' seconds (limit ' . $timeoutMinutes . ' mins)');
                
                // Clear session token in db to force full logout
                try {
                    $pdo->prepare("UPDATE users SET session_token = NULL WHERE id = ?")->execute([$_SESSION['user']['id']]);
                } catch (\Throwable $e) {}
            }
            session_unset();
            session_destroy();
            header('Location: ' . $loginRedirectPath . '?message=' . urlencode('Your session has expired due to inactivity. Please log in again.') . '&type=error');
            exit;
        }
    }
    $_SESSION['last_activity'] = time();
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php?message=' . urlencode('Please log in to access the system.') . '&type=error');
        exit;
    }
    
    check_session_timeout('login.php');
    
    global $pdo;
    if (isset($pdo) && isset($_SESSION['user']['id'])) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user']['id']]);
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($userData) {
                if (isset($userData['is_active']) && (int)$userData['is_active'] === 0) {
                    session_destroy();
                    header('Location: login.php?message=' . urlencode('Your account has been archived. Please contact the administrator.') . '&type=error');
                    exit;
                }
                
                // Single session enforcement for ALL users
                if (($userData['session_token'] ?? '') !== ($_SESSION['session_token'] ?? '')) {
                    log_audit($pdo, $_SESSION['user']['id'], 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device');
                    session_destroy();
                    header('Location: login.php?message=' . urlencode('Your session was terminated because this account logged in from another device.') . '&type=error');
                    exit;
                }
            }
        } catch (\Throwable $e) {}
    }
}

function require_action_login(): void {
    if (!is_logged_in()) {
        header('Location: ../login.php?message=' . urlencode('Please log in to continue.') . '&type=error');
        exit;
    }
    
    check_session_timeout('../login.php');
    
    global $pdo;
    if (isset($pdo) && isset($_SESSION['user']['id'])) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user']['id']]);
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($userData) {
                if (isset($userData['is_active']) && (int)$userData['is_active'] === 0) {
                    session_destroy();
                    header('Location: ../login.php?message=' . urlencode('Your account has been archived. Please contact the administrator.') . '&type=error');
                    exit;
                }
                
                // Single session enforcement for ALL users
                if (($userData['session_token'] ?? '') !== ($_SESSION['session_token'] ?? '')) {
                    log_audit($pdo, $_SESSION['user']['id'], 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device');
                    session_destroy();
                    header('Location: ../login.php?message=' . urlencode('Your session was terminated because this account logged in from another device.') . '&type=error');
                    exit;
                }
            }
        } catch (\Throwable $e) {}
    }
}

function login_user(array $user): void {
    $_SESSION['user'] = [
        'id' => (int) ($user['id'] ?? 0),
        'full_name' => $user['full_name'] ?? 'User',
        'email' => $user['email'] ?? '',
        'role' => $user['role'] ?? 'Staff',
        'user_type' => strtolower((string) ($user['user_type'] ?? 'staff')),
        'avatar_url' => $user['avatar_url'] ?? null,
    ];
}

function active_page(string $page, string $current): string {
    return $page === $current
        ? 'flex items-center gap-3 bg-[#10b981] text-[#00422b] rounded-xl px-4 py-3 mx-2 font-bold transition-all duration-200'
        : 'flex items-center gap-3 text-slate-300 px-4 py-3 mx-2 hover:text-white hover:bg-white/5 transition-all duration-200 rounded-xl';
}

function status_badge(string $status): string {
    $status = strtolower(trim($status));

    return match ($status) {
        // green
        'verified', 'efficient', 'sufficient', 'completed', 'fulfilled', 'restored', 'active', 'paid'
            => 'bg-[#6ee7b7] text-[#047857]',

        // bright yellow — pending / processing
        'pending', 'processing'
            => 'bg-[#fef08a] text-[#713f12]',

        // amber — low stock / refund requested
        'low', 'low stock', 'refund requested'
            => 'bg-[#fde68a] text-[#a16207]',

        // red — rejected
        'critical', 'out of stock', 'archived', 'discontinued', 'failed', 'rejected', 'defective batch', 'end of season'
            => 'bg-[#fecaca] text-[#b91c1c]',

        // orange — refunded
        'refunded'
            => 'bg-[#fed7aa] text-[#c2410c]',

        // blue — exchanged/replaced
        'exchanged'
            => 'bg-[#bfdbfe] text-[#1d4ed8]',

        default
            => 'bg-secondary-container text-on-secondary-container',
    };
}

function stock_status(array $product): string {
    $stock = (int)($product['stock_quantity'] ?? 0);
    $maxStock = (int)($product['max_stock'] ?? 100);
    if ($maxStock <= 0) $maxStock = 100;
    $percentage = ($stock / $maxStock) * 100;

    if ($percentage <= 0) return 'Out of Stock';
    if ($percentage <= 20) return 'Critical';
    if ($percentage <= 50) return 'Low';
    return 'Efficient';
}



if (!function_exists('product_image')) {
    function product_image($path)
    {
        $fallback = 'assets/images/placeholder.png';

        if (!isset($path) || trim((string)$path) === '') {
            return $fallback;
        }

        $path = trim((string)$path);

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');

        $baseDir = realpath(__DIR__ . '/..');
        if ($baseDir === false) {
            return $fallback;
        }

        $fullPath = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);

        if (file_exists($fullPath) && is_file($fullPath)) {
            return $path;
        }

        $filenameOnly = basename($path);

        $tryPaths = [
            'assets/img/' . $filenameOnly,
            'uploads/products/' . $filenameOnly,
            'uploads/' . $filenameOnly,
        ];

        foreach ($tryPaths as $tryPath) {
            $tryFullPath = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $tryPath);
            if (file_exists($tryFullPath) && is_file($tryFullPath)) {
                return $tryPath;
            }
        }

        return $fallback;
    }
}

function initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $letters = '';
    foreach ($parts as $part) {
        if ($part !== '') $letters .= strtoupper(substr($part, 0, 1));
    }
    return substr($letters, 0, 2) ?: 'BT';
}

function customer_default_avatar(string $name = 'Customer'): string {
    return 'assets/images/default_facebook_avatar.svg';
}

function current_avatar(): string {
    $user = current_user();
    if (!empty($user['avatar_url'])) {
        return $user['avatar_url'];
    }

    $name = $user['full_name'] ?? 'User';
    $userType = strtolower((string)($user['user_type'] ?? ''));

    // Betty Threads customer branding: pink theme (#EC1760)
    if ($userType === 'customer') {
        return customer_default_avatar($name);
    }

    return 'https://ui-avatars.com/api/?name=' . urlencode(initials($name)) . '&background=0f766e&color=ffffff&size=120';
}

function is_lead_admin(?array $user = null): bool {
    global $pdo;
    if ($user === null) {
        $user = current_user();
    }
    if (!$user || strtolower((string)($user['user_type'] ?? '')) !== 'admin') {
        return false;
    }

    $userId = (int)($user['id'] ?? 0);
    $role = strtolower(trim((string)($user['role'] ?? '')));
    $username = strtolower(trim((string)($user['username'] ?? '')));

    // If role already indicates Lead Curator
    if ($role === 'lead curator' || str_contains($role, 'lead curator') || $role === 'lead admin' || str_contains($role, 'lead admin')) {
        return true;
    }

    // Always ensure primary admin account ID 1 or username 'admin' is recognized
    if ($userId === 1 || $username === 'admin') {
        return true;
    }

    // Query fresh from DB if PDO is available
    if (isset($pdo) && $userId > 0) {
        try {
            $row = fetch_one($pdo, "SELECT id, username, user_type, role FROM users WHERE id = ? LIMIT 1", [$userId]);
            if ($row) {
                $dbRole = strtolower(trim((string)($row['role'] ?? '')));
                $dbUsername = strtolower(trim((string)($row['username'] ?? '')));
                if ($dbRole === 'lead curator' || str_contains($dbRole, 'lead curator') || $dbRole === 'lead admin' || str_contains($dbRole, 'lead admin') || (int)$row['id'] === 1 || $dbUsername === 'admin') {
                    return true;
                }
            }
        } catch (\Throwable $e) {}
    }

    return false;
}

function user_type_label(?string $type): string {
    return strtolower((string) $type) === 'admin' ? 'System Admin' : 'Staff Access';
}

function cart_items(PDO $pdo): array {
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) return [];
    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $products = fetch_all($pdo, "SELECT * FROM products WHERE id IN ($placeholders) AND is_archived = 0", $ids);
    $items = [];
    foreach ($products as $product) {
        $qty = (int)($cart[$product['id']] ?? 0);
        if ($qty > 0) {
            $product['cart_qty'] = $qty;
            $items[] = $product;
        }
    }
    return $items;
}

function cart_totals(PDO $pdo): array {
    $subtotal = 0.0;
    foreach (cart_items($pdo) as $item) {
        $subtotal += (float)$item['price'] * (int)$item['cart_qty'];
    }
    $tax = $subtotal * 0.08;
    return ['subtotal' => $subtotal, 'tax' => $tax, 'total' => $subtotal + $tax];
}

function format_relative_time(string $datetime): string {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    if ($diff < 60) return $diff . ' seconds ago';
    if ($diff < 3600) return floor($diff / 60) . ' mins ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    return floor($diff / 86400) . ' days ago';
}

function log_activity(PDO $pdo, string $title, string $details, string $icon = 'history'): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $userId = $_SESSION['user']['id'] ?? null;
    $userType = $_SESSION['user']['user_type'] ?? 'admin';
    
    $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, user_type, icon, title, details, created_at) VALUES (?,?,?,?,?,NOW())');
    $stmt->execute([$userId, $userType, $icon, $title, $details]);
}

function normalize_category(string $category): string {
    $category = trim($category);
    return match (strtolower($category)) {
        'thread', 'threads', 'textiles' => 'Threads',
        'accessory', 'accessories' => 'Accessories',
        'supply', 'supplies', 'tools' => 'Supplies',
        default => ucwords(strtolower($category))
    };
}

function ensure_product_defaults(array $product): array {
    return array_merge([
        'id' => '',
        'product_id_code' => '',
        'item_code' => '',
        'sku' => '',
        'name' => '',
        'category' => 'Threads',
        'color' => '',
        'size' => '',
        'details' => '',
        'image_url' => '',
        'price' => '0.00',
        'stock_quantity' => 0,
        'max_stock' => 100,
        'reorder_level' => 10,
    ], $product);
}

function generateOrderID(PDO $pdo, ?string $targetDate = null): string {
    // If no target date provided, use today's date in local system timezone
    if (empty($targetDate)) {
        $targetDate = date('Y-m-d');
    }

    $timestamp = strtotime($targetDate);
    if ($timestamp === false) {
        $timestamp = time();
    }

    $prefixShort = date('m-d-y', $timestamp); // e.g. 10-14-26
    $prefixLong  = date('m-d-Y', $timestamp); // e.g. 10-14-2026

    // Search for all existing codes matching this date's prefix to find the true max sequence
    $stmt = $pdo->prepare("
        SELECT sale_code 
        FROM sales 
        WHERE sale_code LIKE ? OR sale_code LIKE ?
    ");
    $stmt->execute([$prefixShort . '-%', $prefixLong . '-%']);
    $existingCodes = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $maxSeq = 0;
    foreach ($existingCodes as $code) {
        $parts = explode('-', (string)$code);
        $lastPart = end($parts);
        if (is_numeric($lastPart)) {
            $num = (int)$lastPart;
            if ($num > $maxSeq) {
                $maxSeq = $num;
            }
        }
    }

    $nextSeq = $maxSeq + 1;
    return $prefixShort . '-' . str_pad((string)$nextSeq, 3, '0', STR_PAD_LEFT);
}



function send_otp_email(string $email, string $otp, string $name = 'Customer'): bool {
    // Load PHPMailer
    require_once __DIR__ . '/PHPMailer/Exception.php';
    require_once __DIR__ . '/PHPMailer/SMTP.php';
    require_once __DIR__ . '/PHPMailer/PHPMailer.php';

    // Load SMTP credentials
    require_once __DIR__ . '/../config/mail.php';

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->AuthType   = 'LOGIN';
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        // Sender & recipient
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($email);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Verify Your Account';
        
        $bodyHtml = "<p style='margin-top:0;'>Hello {$name},</p>";
        $bodyHtml .= "<p>We received a request to verify your account. Please use the verification code below to proceed.</p>";
        $bodyHtml .= "<div class='otp-card'>";
        $bodyHtml .= "<div class='otp-code'>" . htmlspecialchars($otp) . "</div>";
        $bodyHtml .= "<p class='otp-expiry'>This code expires in 10 minutes.</p>";
        $bodyHtml .= "</div>";
        $bodyHtml .= "<div class='security-notice'>Never share this code with anyone.</div>";
        // Assuming there's a link to verify if needed, or just a dummy CTA if it's meant to be just code
        $bodyHtml .= "<div style='text-align: center; margin: 24px 0;'><a href='#' class='btn'>Verify Account</a></div>";
        $bodyHtml .= "<p class='sub-text'>If you did not request this verification, please ignore this email or contact support.</p>";

        $mail->Body = get_email_template('Verify Your Account', $bodyHtml);

        $mail->send();
        return true;
    } catch (\PHPMailer\PHPMailer\Exception $e) {
        // Fallback: log OTP locally so you can still test during development
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        $logFile  = $logDir . '/otp_log.txt';
        $logEntry = date('Y-m-d H:i:s') . " | $email | OTP: $otp | SMTP Error: " . $e->getMessage() . PHP_EOL;
        @file_put_contents($logFile, $logEntry, FILE_APPEND);
        // Still return true so the flow continues (user can check log during dev)
        return true;
    }
}

function get_site_base_url(): string {
    // If running in production or configured domain, default to production domain
    if (isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] === 'betty-threads.com') {
        return 'https://betty-threads.com';
    }
    // For email generation and external access, always prefer the live production domain
    return 'https://betty-threads.com';
}

function get_admin_email_template(string $title, string $summary, array $details, string $statusBadge, string $actionLabel, ?string $actionUrl): string {
    $year = date('Y');
    $profile = get_business_profile();
    $businessEmail = htmlspecialchars($profile['business_email'] ?? 'support@bettythreads.com');
    $businessPhone = htmlspecialchars($profile['business_phone'] ?? '+63 900 000 0000');
    $businessName = htmlspecialchars($profile['business_name'] ?? 'Betty Threads');
    
    // Always use the live production domain for external emails so links open correctly for recipients
    $baseUrl = 'https://betty-threads.com';
    $logoUrl = $baseUrl . '/' . ltrim($profile['business_logo'] ?? 'assets/images/bettylogo.png', '/');
    if (!$actionUrl) {
        $actionUrl = $baseUrl . '/admin_login.php';
    } else if (!str_starts_with($actionUrl, 'http')) {
        // Resolve relative URL
        $actionUrl = $baseUrl . '/' . ltrim($actionUrl, '/');
    }

    $badgeColor = match (strtolower($statusBadge)) {
        'normal', 'success', 'verified', 'completed' => '#10B981',
        'warning', 'pending', 'low stock' => '#F59E0B',
        'critical', 'error', 'failed', 'refunded' => '#EF4444',
        default => '#6B7280'
    };
    
    $badgeBg = match (strtolower($statusBadge)) {
        'normal', 'success', 'verified', 'completed' => '#D1FAE5',
        'warning', 'pending', 'low stock' => '#FEF3C7',
        'critical', 'error', 'failed', 'refunded' => '#FEE2E2',
        default => '#F3F4F6'
    };

    $badgeHtml = '';
    if (!empty($statusBadge) && strtolower($statusBadge) !== 'normal') {
        $badgeHtml = "<div class=\"badge\">{$statusBadge}</div>";
    }

    $detailsHtml = '';
    if (!empty($details)) {
        $detailsHtml .= '<table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 16px; margin-bottom: 24px; border-collapse: collapse; border: 1px solid #E5E7EB; border-radius: 8px; overflow: hidden; font-size: 14px;">';
        $i = 0;
        foreach ($details as $key => $value) {
            $bg = ($i % 2 === 0) ? '#F9FAFB' : '#ffffff';
            $detailsHtml .= "<tr>
                <td style='padding: 12px 16px; background-color: {$bg}; border-bottom: 1px solid #E5E7EB; width: 35%; color: #6B7280; font-weight: 500; vertical-align: top;'>".htmlspecialchars((string)$key)."</td>
                <td style='padding: 12px 16px; background-color: {$bg}; border-bottom: 1px solid #E5E7EB; color: #111827; font-weight: 500; line-height: 1.5; white-space: pre-wrap;'>".htmlspecialchars((string)$value)."</td>
            </tr>";
            $i++;
        }
        $detailsHtml .= '</table>';
    }

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { margin: 0; padding: 0; font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #F3F4F6; color: #1F2937; -webkit-font-smoothing: antialiased; }
        table { border-spacing: 0; border-collapse: collapse; }
        .wrapper { width: 100%; table-layout: fixed; background-color: #F3F4F6; padding: 24px 12px; box-sizing: border-box; }
        .main { background-color: #ffffff; margin: 0 auto; width: 100%; max-width: 600px; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); border: 1px solid #E5E7EB; }
        .header { padding: 16px 24px; border-bottom: 1px solid #F3F4F6; background-color: #ffffff; display: table; width: 100%; box-sizing: border-box; }
        .header-logo { display: table-cell; vertical-align: middle; }
        .header-logo img { max-height: 40px; display: block; max-width: 150px; }
        .header-title { display: table-cell; vertical-align: middle; text-align: right; color: #6B7280; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .content { padding: 24px; line-height: 1.6; font-size: 15px; color: #374151; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 9999px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 16px; background-color: {$badgeBg}; color: {$badgeColor}; }
        .content h2 { color: #111827; font-size: 20px; margin-top: 0; margin-bottom: 8px; font-weight: 700; }
        .summary { color: #4B5563; font-size: 15px; margin-top: 0; margin-bottom: 24px; }
        .footer { background-color: #F9FAFB; padding: 16px 24px; text-align: center; font-size: 13px; color: #6B7280; border-top: 1px solid #E5E7EB; line-height: 1.5; }
        @media only screen and (max-width: 600px) {
            .content { padding: 20px; }
            .header { padding: 16px; }
            .footer { padding: 16px; }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <table class="main" align="center">
            <tr>
                <td class="header">
                    <div class="header-logo"><img src="{$logoUrl}" alt="{$businessName}"></div>
                    <div class="header-title">System Alert</div>
                </td>
            </tr>
            <tr>
                <td class="content">
                    {$badgeHtml}
                    <h2>{$title}</h2>
                    <p class="summary">{$summary}</p>
                    
                    {$detailsHtml}

                    <div style="text-align: center; margin: 28px 0 12px 0;">
                        <a href="{$actionUrl}" style="display: inline-block; background-color: #EC1760; color: #ffffff !important; text-decoration: none; font-weight: 700; font-size: 14px; padding: 12px 28px; border-radius: 10px; box-shadow: 0 4px 12px rgba(236,23,96,0.25);">{$actionLabel}</a>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="footer">
                    <strong>{$businessName}</strong> &bull; System Notification<br>
                    <a href="mailto:{$businessEmail}" style="color: #10B981; text-decoration: none;">{$businessEmail}</a> &bull; {$businessPhone}<br><br>
                    &copy; {$year} {$businessName}. All rights reserved.
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
HTML;
}

function is_system_setting_enabled(PDO $pdo, string $key, bool $default = true): bool {
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        if ($val === false || $val === null || $val === '') {
            return $default;
        }
        return (string)$val === '1' || strtolower((string)$val) === 'true';
    } catch (Throwable $e) {
        return $default;
    }
}

function send_admin_notification_email(
    string $subject,
    string $summary,
    array $details = [],
    string $statusBadge = 'Normal',
    string $actionLabel = 'View Dashboard',
    ?string $actionUrl = null
): bool {
    global $pdo;

    // Enforce email_alerts preference from system settings
    if (isset($pdo) && !is_system_setting_enabled($pdo, 'email_alerts', true)) {
        return true; // Email notifications are disabled by preferences
    }

    // Load PHPMailer
    require_once __DIR__ . '/PHPMailer/Exception.php';
    require_once __DIR__ . '/PHPMailer/SMTP.php';
    require_once __DIR__ . '/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/../config/mail.php';

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->AuthType   = 'LOGIN';
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        // Sender & recipient
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        
        // Fetch all active admin emails and store contact email dynamically
        $adminEmails = [];
        if (isset($pdo)) {
            try {
                $stmt = $pdo->query("SELECT DISTINCT email FROM users WHERE user_type = 'admin' AND is_active = 1 AND email IS NOT NULL AND email != ''");
                $emails = $stmt->fetchAll(PDO::FETCH_COLUMN);
                if (!empty($emails)) {
                    $adminEmails = array_merge($adminEmails, $emails);
                }
            } catch (Throwable $e) {}
        }

        try {
            $profile = get_business_profile($pdo ?? null);
            if (!empty($profile['business_email']) && filter_var($profile['business_email'], FILTER_VALIDATE_EMAIL)) {
                $adminEmails[] = $profile['business_email'];
            }
        } catch (Throwable $e) {}

        // Guarantee store recipient
        $adminEmails[] = 'adminbettythread@gmail.com';

        $adminEmails = array_values(array_unique(array_filter($adminEmails, fn($m) => !empty($m) && filter_var($m, FILTER_VALIDATE_EMAIL))));

        if (empty($adminEmails)) {
            $adminEmails = ['adminbettythread@gmail.com'];
        }

        foreach ($adminEmails as $targetMail) {
            $mail->addAddress($targetMail);
        }

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = get_admin_email_template($subject, $summary, $details, $statusBadge, $actionLabel, $actionUrl);

        $mail->send();
        return true;
    } catch (\PHPMailer\PHPMailer\Exception $e) {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        $logFile  = $logDir . '/admin_email_log.txt';
        $logEntry = date('Y-m-d H:i:s') . " | To: " . implode(',', $adminEmails ?? ['admin']) . " | Subj: $subject | SMTP Error: " . $e->getMessage() . PHP_EOL;
        @file_put_contents($logFile, $logEntry, FILE_APPEND);
        return false;
    }
}

/**
 * Checks inventory for Out of Stock and Critical products, logs them to system_notifications,
 * and sends immediate email alerts to admin specifying each affected product and its variants.
 */
function check_and_notify_stock_alerts(PDO $pdo, ?int $productId = null): array {
    if (!is_system_setting_enabled($pdo, 'stock_alerts', true)) {
        return [];
    }

    try {
        if ($productId !== null && $productId > 0) {
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND is_archived = 0");
            $stmt->execute([$productId]);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stmt = $pdo->query("SELECT * FROM products WHERE is_archived = 0 ORDER BY stock_quantity ASC, id ASC");
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        if (empty($products)) {
            return [];
        }

        $triggeredAlerts = [];

        foreach ($products as $prod) {
            $status = stock_status($prod);
            if ($status !== 'Out of Stock' && $status !== 'Critical' && $status !== 'Low') {
                continue;
            }

            $prodId = (int)$prod['id'];
            $name = trim($prod['name'] ?? 'Product');
            $cat = trim($prod['category'] ?? 'General');
            $color = trim($prod['color'] ?? '');
            $size = trim($prod['size'] ?? '');
            $code = trim($prod['item_code'] ?? ($prod['product_id_code'] ?? ''));
            $stock = (int)($prod['stock_quantity'] ?? 0);
            $maxStock = max(1, (int)($prod['max_stock'] ?? 100));
            $pct = ($stock / $maxStock) * 100;

            // Build detailed product descriptor string
            $specParts = [];
            if ($cat !== '') $specParts[] = $cat;
            if ($color !== '' && $color !== '—' && strtolower($color) !== 'n/a') $specParts[] = 'Color: ' . $color;
            if ($size !== '' && $size !== '—' && strtolower($size) !== 'n/a') $specParts[] = 'Size: ' . $size;
            if ($code !== '' && $code !== '—') $specParts[] = 'Item Code: ' . $code;
            $specString = $name . (!empty($specParts) ? ' (' . implode(' • ', $specParts) . ')' : '');

            $isOutOfStock = ($status === 'Out of Stock');
            $isCritical = ($status === 'Critical');
            $isLow = ($status === 'Low');

            if ($isOutOfStock) {
                $alertTypeTitle = 'Out of Stock Alert';
                $message = "{$specString} is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.";
            } elseif ($isCritical) {
                $alertTypeTitle = 'Critical Stock Alert';
                $message = "{$specString} has reached CRITICAL STOCK level ({$stock} of {$maxStock} units left • " . number_format($pct, 1) . "%). Please reorder soon.";
            } else {
                $alertTypeTitle = 'Low Stock Alert';
                $message = "{$specString} has reached LOW STOCK level ({$stock} of {$maxStock} units left • " . number_format($pct, 1) . "%). Consider restocking soon.";
            }
            $title = "{$alertTypeTitle}: {$name}";

            // Cooldown check in system_notifications to prevent sending duplicate email spam within 12 hours
            $prevAlert = fetch_one($pdo, "
                SELECT id, title, created_at 
                FROM system_notifications 
                WHERE type = 'stock_alert' 
                  AND related_id = ? 
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 12 HOUR)
                ORDER BY id DESC LIMIT 1
            ", [(string)$prodId]);

            $alreadyAlertedSameStatus = false;
            if ($prevAlert) {
                $prevTitle = $prevAlert['title'] ?? '';
                if ($isOutOfStock && stripos($prevTitle, 'Out of Stock') !== false) {
                    $alreadyAlertedSameStatus = true;
                } elseif ($isCritical && stripos($prevTitle, 'Critical Stock') !== false) {
                    $alreadyAlertedSameStatus = true;
                } elseif ($isLow && stripos($prevTitle, 'Low Stock') !== false) {
                    $alreadyAlertedSameStatus = true;
                }
            }

            if (!$alreadyAlertedSameStatus) {
                // 1. Insert into system_notifications table so it appears in both Admin and Staff bell, dropdown & history
                add_system_notification($pdo, 'all', $title, $message, 'stock_alert', (string)$prodId);

                // 2. Dispatch email notification to admin with complete product details
                if ($isOutOfStock) {
                    $subject = "[URGENT] Out of Stock Alert: {$name}" . ($cat ? " ({$cat})" : "") . " - Betty Threads";
                    $summary = "A product has completely run out of stock in your store inventory and cannot be ordered until replenished.";
                    $statusBadge = 'Critical';
                } elseif ($isCritical) {
                    $subject = "[WARNING] Critical Stock Alert: {$name}" . ($cat ? " ({$cat})" : "") . " - Betty Threads";
                    $summary = "A product inventory level has dropped into the critical threshold (20% or less remaining) and requires immediate replenishment.";
                    $statusBadge = 'Critical';
                } else {
                    $subject = "[NOTICE] Low Stock Alert: {$name}" . ($cat ? " ({$cat})" : "") . " - Betty Threads";
                    $summary = "A product inventory level has dropped into the low stock threshold (50% or less remaining) and should be restocked soon.";
                    $statusBadge = 'Warning';
                }

                $details = [
                    'Product Name'     => $name,
                    'Category'         => $cat ?: 'General',
                    'Color / Variant'  => ($color && $color !== '—' && strtolower($color) !== 'n/a') ? $color : 'Standard / N/A',
                    'Size / Length'    => ($size && $size !== '—' && strtolower($size) !== 'n/a') ? $size : 'Standard / N/A',
                    'Item Code'        => $code ?: 'N/A',
                    'Current Stock'    => $isOutOfStock ? '0 units (OUT OF STOCK)' : "{$stock} units remaining",
                    'Total Capacity'   => "{$maxStock} units max",
                    'Stock Percentage' => number_format($pct, 1) . '% (' . $status . ')',
                    'Unit Price'       => money($prod['price'] ?? 0),
                    'Alert Timestamp'  => date('F j, Y - g:i A') . ' (PHT)',
                ];

                $statusBadge = $isOutOfStock ? 'Critical' : 'Warning';
                $actionLabel = 'Restock Product';
                $actionUrl   = 'view_inventory_item.php?id=' . $prodId;

                send_admin_notification_email($subject, $summary, $details, $statusBadge, $actionLabel, $actionUrl);

                $triggeredAlerts[] = [
                    'id' => $prodId,
                    'name' => $name,
                    'status' => $status,
                    'spec' => $specString
                ];
            }
        }

        return $triggeredAlerts;
    } catch (Throwable $e) {
        return [];
    }
}

function send_customer_email(string $email, string $subject, string $body): bool {
    // Load PHPMailer
    require_once __DIR__ . '/PHPMailer/Exception.php';
    require_once __DIR__ . '/PHPMailer/SMTP.php';
    require_once __DIR__ . '/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/../config/mail.php';

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->AuthType   = 'LOGIN';
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        // Sender & recipient
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($email);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = get_email_template($subject, "<p>" . nl2br(htmlspecialchars($body)) . "</p>");

        $mail->send();
        return true;
    } catch (\PHPMailer\PHPMailer\Exception $e) {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        $logFile  = $logDir . '/customer_email_log.txt';
        $logEntry = date('Y-m-d H:i:s') . " | To: $email | Subj: $subject | SMTP Error: " . $e->getMessage() . PHP_EOL;
        @file_put_contents($logFile, $logEntry, FILE_APPEND);
        return false;
    }
}

function get_email_template(string $title, string $content): string {
    $year = date('Y');
    $profile = get_business_profile();
    $businessEmail = htmlspecialchars($profile['business_email'] ?? 'support@bettythreads.com');
    $businessPhone = htmlspecialchars($profile['business_phone'] ?? '+63 900 000 0000');
    $businessName = htmlspecialchars($profile['business_name'] ?? 'Betty Threads');
    
    $baseUrl = 'https://betty-threads.com';
    $logoUrl = $baseUrl . '/' . ltrim($profile['business_logo'] ?? 'assets/images/bettylogo.png', '/');

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { margin: 0; padding: 0; font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #F3F4F6; color: #1F2937; -webkit-font-smoothing: antialiased; }
        table { border-spacing: 0; border-collapse: collapse; }
        .wrapper { width: 100%; table-layout: fixed; background-color: #F3F4F6; padding: 24px 12px; box-sizing: border-box; }
        .main { background-color: #ffffff; margin: 0 auto; width: 100%; max-width: 600px; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); border: 1px solid #E5E7EB; }
        .header { padding: 20px; text-align: center; border-bottom: 1px solid #F3F4F6; background-color: #ffffff; }
        .header img { max-height: 60px; display: block; margin: 0 auto; }
        .content { padding: 24px 32px; line-height: 1.6; font-size: 15px; color: #374151; }
        .content h2 { color: #111827; font-size: 20px; margin-top: 0; margin-bottom: 16px; font-weight: 700; text-align: center; }
        .content p { margin: 0 0 16px; }
        .footer { background-color: #F9FAFB; padding: 20px 32px; text-align: center; font-size: 13px; color: #6B7280; border-top: 1px solid #E5E7EB; line-height: 1.5; }
        .footer a { color: #10B981; text-decoration: none; font-weight: 500; }
        .otp-card { background-color: #F9FAFB; border: 1px solid #E5E7EB; border-radius: 8px; padding: 20px; text-align: center; margin: 20px 0; box-shadow: inset 0 2px 4px 0 rgba(0, 0, 0, 0.02); }
        .otp-code { font-size: 32px; font-weight: 700; color: #111827; letter-spacing: 8px; margin-bottom: 8px; font-family: monospace; }
        .otp-expiry { margin: 0; font-size: 13px; color: #6B7280; }
        .btn { display: inline-block; background-color: #10B981; color: #ffffff !important; text-decoration: none; font-weight: 600; font-size: 15px; padding: 12px 28px; border-radius: 6px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: background-color 0.2s; }
        .security-notice { color: #EF4444; font-size: 13px; font-weight: 600; text-align: center; margin: 16px 0; }
        .sub-text { margin: 0; font-size: 13px; color: #6B7280; text-align: center; }
        .highlight { font-weight: bold; color: #006c49; }
        .code-box { background-color: #F9FAFB; padding: 15px; border-radius: 8px; font-size: 24px; font-weight: 800; text-align: center; letter-spacing: 5px; color: #006c49; margin: 20px 0; border: 1px dashed #cbd5e1; display: inline-block; min-width: 200px; }
        @media only screen and (max-width: 600px) {
            .content { padding: 20px; }
            .header { padding: 16px; }
            .footer { padding: 16px; }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <table class="main" align="center">
            <tr>
                <td class="header">
                    <img src="{$logoUrl}" alt="{$businessName} Logo">
                </td>
            </tr>
            <tr>
                <td class="content">
                    <h2>{$title}</h2>
                    {$content}
                </td>
            </tr>
            <tr>
                <td class="footer">
                    <strong>{$businessName}</strong><br>
                    <a href="mailto:{$businessEmail}">{$businessEmail}</a> &bull; {$businessPhone}<br><br>
                    &copy; {$year} {$businessName}. All rights reserved.<br>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
HTML;
}

/**
 * Fetches recommended products based on customer affinity (sales & cart categories),
 * falling back to overall best sellers, and finally newest products.
 */
function get_recommended_products(PDO $pdo, int $userId, int $limit = 4): array {
    $recommended = [];
    $excludeIds = [];

    // 1. Personalized Category Affinity
    if ($userId > 0) {
        try {
            $sqlPersonalized = "
                SELECT p.* 
                FROM products p
                WHERE p.is_archived = 0 
                  AND p.stock_quantity > 0
                  AND p.category IN (
                      SELECT category FROM (
                          SELECT p2.category, COUNT(*) as cnt
                          FROM sales s
                          JOIN products p2 ON s.product_id = p2.id
                          WHERE s.customer_id = ?
                          GROUP BY p2.category
                          UNION ALL
                          SELECT p3.category, COUNT(*) as cnt
                          FROM cart_items ci
                          JOIN products p3 ON ci.product_id = p3.id
                          WHERE ci.customer_id = ?
                          GROUP BY p3.category
                      ) AS user_history
                      GROUP BY category
                      ORDER BY SUM(cnt) DESC
                  )
                ORDER BY RAND()
                LIMIT ?
            ";
            
            $stmt = $pdo->prepare($sqlPersonalized);
            $stmt->bindValue(1, $userId, PDO::PARAM_INT);
            $stmt->bindValue(2, $userId, PDO::PARAM_INT);
            $stmt->bindValue(3, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $recommended = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($recommended as $item) {
                $excludeIds[] = (int)$item['id'];
            }
        } catch (Throwable $e) {
            // fallback if query fails
        }
    }

    // 2. Fill remaining with Overall Best Sellers
    $needed = $limit - count($recommended);
    if ($needed > 0) {
        try {
            $inClause = !empty($excludeIds) ? 'AND p.id NOT IN (' . implode(',', array_map('intval', $excludeIds)) . ')' : '';
            $sqlBestSellers = "
                SELECT p.*, COALESCE(SUM(s.quantity), 0) AS total_sold
                FROM products p
                LEFT JOIN sales s ON p.id = s.product_id
                WHERE p.is_archived = 0 
                  AND p.stock_quantity > 0
                  $inClause
                GROUP BY p.id
                ORDER BY total_sold DESC, p.id DESC
                LIMIT $needed
            ";
            $bestSellers = fetch_all($pdo, $sqlBestSellers);
            foreach ($bestSellers as $item) {
                $recommended[] = $item;
                $excludeIds[] = (int)$item['id'];
            }
        } catch (Throwable $e) {
            // fallback if query fails
        }
    }

    // 3. Fill remaining with Newest Active Products
    $needed = $limit - count($recommended);
    if ($needed > 0) {
        try {
            $inClause = !empty($excludeIds) ? 'AND id NOT IN (' . implode(',', array_map('intval', $excludeIds)) . ')' : '';
            $sqlNewest = "
                SELECT * FROM products 
                WHERE is_archived = 0 AND stock_quantity > 0 $inClause 
                ORDER BY id DESC 
                LIMIT $needed
            ";
            $newest = fetch_all($pdo, $sqlNewest);
            $recommended = array_merge($recommended, $newest);
        } catch (Throwable $e) {
            // fallback
        }
    }

    return $recommended;
}

function get_business_profile(?PDO $pdo = null): array {
    $defaults = [
        'business_name' => 'Betty Threads',
        'business_logo' => 'assets/images/bettylogo.png',
        'business_address' => 'Philippines',
        'business_email' => 'support@bettythreads.com',
        'business_phone' => '+63 900 000 0000',
        'business_tin' => '',
        'vat_registration_info' => 'VAT-Registered',
        'business_description' => 'Welcome to Betty Threads! We are your premier source for high-quality fabrics, sewing threads, and accessories. We pride ourselves on providing the best materials for all your tailoring and fashion design needs.',
    ];

    if (!$pdo) {
        global $pdo;
    }

    if ($pdo) {
        try {
            $rows = fetch_all($pdo, "SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'business_%' OR setting_key = 'vat_registration_info'");
            foreach ($rows as $row) {
                if (array_key_exists($row['setting_key'], $defaults) && $row['setting_value'] !== null && trim((string)$row['setting_value']) !== '') {
                    $defaults[$row['setting_key']] = $row['setting_value'];
                }
            }
        } catch (Throwable $e) {
            // fallback to defaults
        }
    }

    return $defaults;
}

function get_inventory_options(?PDO $pdo = null): array {
    if (!$pdo) {
        global $pdo;
    }

    $defaultTypes = [
        ['value' => 'Cotton', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Polyester', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Nylon', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Denim/Jeans', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Shoe Thread', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Zipper', 'category' => 'Accessories', 'item_type' => 'Zipper'],
        ['value' => 'Needle', 'category' => 'Accessories', 'item_type' => 'Needle'],
        ['value' => 'Nipper', 'category' => 'Accessories', 'item_type' => 'Nipper'],
        ['value' => 'Juki Oil', 'category' => 'Supplies', 'item_type' => 'Juki Oil'],
    ];

    $defaultColors = [
        ['value' => 'Local', 'category' => 'Accessories', 'item_type' => 'Needle'],
        ['value' => 'Original', 'category' => 'Accessories', 'item_type' => 'Needle'],
        ['value' => 'Black', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'White', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Red', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Pink', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Yellow', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Blue', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Green', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Orange', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Maroon', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Rainbow', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Colored', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Light', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Silver', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'N/A', 'category' => 'All Categories', 'item_type' => 'All'],
    ];

    $defaultSizes = [
        ['value' => '2500m', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => '3500m', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => '5000m', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Jumbo', 'category' => 'Threads', 'item_type' => 'Cotton'],
        ['value' => 'Jumbo', 'category' => 'Threads', 'item_type' => 'Polyester'],
        ['value' => 'Ticket-120', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Ticket-50', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Ticket-30', 'category' => 'Threads', 'item_type' => 'Threads'],
        ['value' => 'Small', 'category' => 'Accessories', 'item_type' => 'Nipper'],
        ['value' => 'Medium', 'category' => 'Accessories', 'item_type' => 'Nipper'],
        ['value' => 'Big', 'category' => 'Accessories', 'item_type' => 'Nipper'],
        ['value' => 'Pack', 'category' => 'Accessories', 'item_type' => 'Needle'],
        ['value' => '1 Kilo', 'category' => 'Accessories', 'item_type' => 'Zipper'],
        ['value' => 'Kilo', 'category' => 'Accessories', 'item_type' => 'Zipper'],
        ['value' => '1 Gallon', 'category' => 'Supplies', 'item_type' => 'Juki Oil'],
        ['value' => '1/2 Gallon', 'category' => 'Supplies', 'item_type' => 'Juki Oil'],
        ['value' => '1 Liter', 'category' => 'Supplies', 'item_type' => 'Juki Oil'],
        ['value' => '1/2 Liter', 'category' => 'Supplies', 'item_type' => 'Juki Oil'],
        ['value' => 'N/A', 'category' => 'All Categories', 'item_type' => 'All'],
    ];

    $fallbackTypes = array_column($defaultTypes, 'value');
    $fallbackColors = array_column($defaultColors, 'value');
    $fallbackSizes = array_column($defaultSizes, 'value');

    $result = [
        'types' => $fallbackTypes,
        'colors' => $fallbackColors,
        'sizes' => $fallbackSizes,
        'raw' => [
            'types' => [],
            'colors' => [],
            'sizes' => [],
        ],
    ];

    if (!$pdo) {
        return $result;
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS inventory_options (
            id INT AUTO_INCREMENT PRIMARY KEY,
            option_type VARCHAR(50) NOT NULL,
            option_value VARCHAR(100) NOT NULL,
            category_name VARCHAR(100) DEFAULT 'All Categories',
            item_type VARCHAR(100) DEFAULT 'All',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Check if category_name column exists
        try {
            $cols = fetch_all($pdo, "SHOW COLUMNS FROM inventory_options LIKE 'category_name'");
            if (empty($cols)) {
                $pdo->exec("ALTER TABLE inventory_options ADD COLUMN category_name VARCHAR(100) DEFAULT 'All Categories'");
            }
        } catch (Throwable $e) {}

        // Check if item_type column exists
        try {
            $cols = fetch_all($pdo, "SHOW COLUMNS FROM inventory_options LIKE 'item_type'");
            if (empty($cols)) {
                $pdo->exec("ALTER TABLE inventory_options ADD COLUMN item_type VARCHAR(100) DEFAULT 'All'");
            }
        } catch (Throwable $e) {}

        $existing = fetch_all($pdo, "SELECT * FROM inventory_options ORDER BY category_name ASC, item_type ASC, option_value ASC");

        if (empty($existing)) {
            $stmt = $pdo->prepare("INSERT INTO inventory_options (option_type, option_value, category_name, item_type) VALUES (?, ?, ?, ?)");
            foreach ($defaultTypes as $item) {
                $stmt->execute(['type', $item['value'], $item['category'], $item['item_type']]);
            }
            foreach ($defaultColors as $item) {
                $stmt->execute(['color', $item['value'], $item['category'], $item['item_type']]);
            }
            foreach ($defaultSizes as $item) {
                $stmt->execute(['size', $item['value'], $item['category'], $item['item_type']]);
            }
            $existing = fetch_all($pdo, "SELECT * FROM inventory_options ORDER BY option_value ASC");
        }

        $types = [];
        $colors = [];
        $sizes = [];

        foreach ($existing as $row) {
            if (empty($row['category_name'])) {
                $row['category_name'] = 'All Categories';
            }
            if (empty($row['item_type'])) {
                $row['item_type'] = 'All';
            }
            $t = strtolower($row['option_type']);
            if ($t === 'type') {
                $types[] = $row;
            } elseif ($t === 'color') {
                $colors[] = $row;
            } elseif ($t === 'size') {
                $sizes[] = $row;
            }
        }

        // Merge distinct values from existing active products in products table
        try {
            $pTypes = fetch_all($pdo, "SELECT DISTINCT product_type, category FROM products WHERE is_archived = 0 AND product_type IS NOT NULL AND product_type != ''");
            foreach ($pTypes as $pt) {
                $val = trim($pt['product_type']);
                $cat = !empty($pt['category']) ? $pt['category'] : 'All Categories';
                $exists = false;
                foreach ($types as $tObj) {
                    if (strcasecmp($tObj['option_value'], $val) === 0) { $exists = true; break; }
                }
                if (!$exists) {
                    $types[] = ['option_type' => 'type', 'option_value' => $val, 'category_name' => $cat, 'item_type' => 'All'];
                }
            }

            $pColors = fetch_all($pdo, "SELECT DISTINCT color, category FROM products WHERE is_archived = 0 AND color IS NOT NULL AND color != '' AND LOWER(color) != 'n/a'");
            foreach ($pColors as $pc) {
                $val = trim($pc['color']);
                $cat = !empty($pc['category']) ? $pc['category'] : 'All Categories';
                $exists = false;
                foreach ($colors as $cObj) {
                    if (strcasecmp($cObj['option_value'], $val) === 0) { $exists = true; break; }
                }
                if (!$exists) {
                    $colors[] = ['option_type' => 'color', 'option_value' => $val, 'category_name' => $cat, 'item_type' => 'All'];
                }
            }

            $pSizes = fetch_all($pdo, "SELECT DISTINCT size, category FROM products WHERE is_archived = 0 AND size IS NOT NULL AND size != '' AND LOWER(size) != 'n/a'");
            foreach ($pSizes as $ps) {
                $val = trim($ps['size']);
                $cat = !empty($ps['category']) ? $ps['category'] : 'All Categories';
                $exists = false;
                foreach ($sizes as $sObj) {
                    if (strcasecmp($sObj['option_value'], $val) === 0) { $exists = true; break; }
                }
                if (!$exists) {
                    $sizes[] = ['option_type' => 'size', 'option_value' => $val, 'category_name' => $cat, 'item_type' => 'All'];
                }
            }
        } catch (Throwable $e) {}

        $result['types'] = !empty($types) ? array_values(array_unique(array_column($types, 'option_value'))) : $fallbackTypes;
        $result['colors'] = !empty($colors) ? array_values(array_unique(array_column($colors, 'option_value'))) : $fallbackColors;
        $result['sizes'] = !empty($sizes) ? array_values(array_unique(array_column($sizes, 'option_value'))) : $fallbackSizes;
        $result['raw'] = [
            'types' => $types,
            'colors' => $colors,
            'sizes' => $sizes,
        ];
    } catch (Throwable $e) {
        // fallback
    }

    return $result;
}

/**
 * Execute inventory exchange for an approved/completed online exchange request.
 * Adds returned variant quantity back to products stock, deducts replacement variant quantity,
 * updates original sale record, inserts replacement sale record, and prevents duplicate executions.
 *
 * @param PDO $pdo
 * @param array $req The customer_requests row (must include product_id, requested_color, requested_size, etc.)
 * @param int $txnId Transaction ID
 * @param string $saleCode Order sale code
 * @param int $performedBy User ID performing the action
 * @return array ['success' => bool, 'message' => string]
 * @throws Exception
 */
function execute_online_exchange_inventory(PDO $pdo, array $req, int $txnId, string $saleCode, int $performedBy = 0): array {
    if (($req['request_type'] ?? '') !== 'exchange') {
        return ['success' => true, 'message' => 'Not an exchange request.'];
    }

    $origProductId = (int)($req['product_id'] ?? 0);
    $reqColor = trim($req['requested_color'] ?? '');
    $reqSize = trim($req['requested_size'] ?? '');

    // Get sale quantity
    $qty = 1;
    if (!empty($req['sale_item_id'])) {
        $saleItem = fetch_one($pdo, "SELECT * FROM sales WHERE id = ?", [(int)$req['sale_item_id']]);
        if ($saleItem && (int)$saleItem['quantity'] > 0) {
            $qty = (int)$saleItem['quantity'];
        }
    } else {
        $saleItem = fetch_one($pdo, "SELECT * FROM sales WHERE sale_code = ? AND product_id = ? AND status != 'Exchanged' LIMIT 1", [$saleCode, $origProductId]);
        if (!$saleItem) {
            $saleItem = fetch_one($pdo, "SELECT * FROM sales WHERE sale_code = ? AND product_id = ? LIMIT 1", [$saleCode, $origProductId]);
        }
        if ($saleItem && (int)$saleItem['quantity'] > 0) {
            $qty = (int)$saleItem['quantity'];
        }
    }

    // Idempotency: Prevent duplicate inventory deduction if already marked completed
    if (($req['status'] ?? '') === 'Replacement Completed') {
        return ['success' => true, 'message' => 'Exchange inventory already processed for this request.'];
    }

    // Fetch original product details
    $oldProd = fetch_one($pdo, "SELECT id, name, category, color, size, price FROM products WHERE id = ?", [$origProductId]);
    if (!$oldProd) {
        throw new Exception("Original product (ID: {$origProductId}) not found.");
    }

    // Find replacement variant by replacement_product_id or product name and requested color/size
    $newProd = null;
    if (!empty($req['replacement_product_id'])) {
        $newProd = fetch_one($pdo, "SELECT id, name, category, color, size, price, stock_quantity FROM products WHERE id = ?", [(int)$req['replacement_product_id']]);
    }

    if (!$newProd) {
        $whereParts = ["name = ?", "is_archived = 0"];
        $params = [$oldProd['name']];

        if ($reqColor !== '') {
            $whereParts[] = "color = ?";
            $params[] = $reqColor;
        }
        if ($reqSize !== '') {
            $whereParts[] = "size = ?";
            $params[] = $reqSize;
        }

        $newProd = fetch_one(
            $pdo,
            "SELECT id, name, category, color, size, price, stock_quantity FROM products WHERE " . implode(' AND ', $whereParts) . " LIMIT 1",
            $params
        );
    }

    if (!$newProd) {
        throw new Exception("Replacement variant for {$oldProd['name']} ({$reqColor} {$reqSize}) was not found in active inventory.");
    }

    // Enforce shop policy: Reject lower-priced replacements
    $origUnitPrice = (float)($req['original_price'] > 0 ? $req['original_price'] : ($saleItem['unit_price'] ?? $oldProd['price']));
    $replUnitPrice = (float)$newProd['price'];
    $unitDiff = $replUnitPrice - $origUnitPrice;

    if ($unitDiff < -0.001) {
        throw new Exception("Shop policy rejects lower-priced replacements. Replacement variant (₱" . number_format($replUnitPrice, 2) . ") is lower-priced than the original purchased item (₱" . number_format($origUnitPrice, 2) . ").");
    }

    $totalPriceDiff = max(0, $unitDiff * $qty);

    // Save accurate pricing on customer_requests
    if (!empty($req['id'])) {
        $pdo->prepare("
            UPDATE customer_requests
            SET replacement_product_id = ?,
                original_price = ?,
                replacement_price = ?,
                price_difference = ?
            WHERE id = ?
        ")->execute([$newProd['id'], $origUnitPrice, $replUnitPrice, $totalPriceDiff, (int)$req['id']]);
    }

    // Validate sufficient stock for the replacement item
    if ((int)$newProd['stock_quantity'] < $qty) {
        $newDesc = "{$newProd['name']} ({$newProd['color']} {$newProd['size']})";
        throw new Exception("Not enough stock for replacement variant {$newDesc}. Available: {$newProd['stock_quantity']}, Required: {$qty}");
    }

    // Restock returned variant
    $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?")
        ->execute([$qty, $origProductId]);

    // Deduct replacement variant
    $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?")
        ->execute([$qty, $newProd['id']]);

    // Replacement is handled as an inventory adjustment.
    // The original sale record remains intact as completed sales history.

    // Unit label (KG for Threads, PCS for Supplies/Accessories)
    $unitLabel = (strcasecmp($oldProd['category'] ?? '', 'Threads') === 0) ? 'KG' : 'PCS';
    $oldDesc = "{$oldProd['name']}" . ($oldProd['color'] ? " ({$oldProd['color']})" : "") . ($oldProd['size'] ? " [{$oldProd['size']}]" : "");
    $newDesc = "{$newProd['name']}" . ($newProd['color'] ? " ({$newProd['color']})" : "") . ($newProd['size'] ? " [{$newProd['size']}]" : "");

    log_activity(
        $pdo,
        'Product Exchange',
        "Online exchange: Restocked {$qty} {$unitLabel} of {$oldDesc} and deducted {$qty} {$unitLabel} of {$newDesc} for Order #{$saleCode}.",
        'info'
    );

    return [
        'success' => true,
        'message' => "Restocked {$qty} {$unitLabel} of {$oldDesc} and deducted {$qty} {$unitLabel} of {$newDesc}."
    ];
}

/**
 * Execute damage replacement for an approved/completed online damage report.
 * - Deducts replacement item's quantity from the correct product variant (with stock validation)
 * - Records the returned damaged item into damaged_items table (Damaged Items Management)
 * - Prevents double deduction of the returned item
 * - Updates or creates replacement sale record
 * - Prevents duplicate executions (idempotency check)
 *
 * @param PDO $pdo
 * @param array $req The customer_requests row
 * @param int $txnId Transaction ID
 * @param string $saleCode Order sale code
 * @param int $performedBy User ID performing the review
 * @return array ['success' => bool, 'message' => string]
 * @throws Exception
 */
function execute_online_damage_replacement(PDO $pdo, array $req, int $txnId, string $saleCode, int $performedBy = 0): array {
    if (($req['request_type'] ?? '') !== 'damage') {
        return ['success' => true, 'message' => 'Not a damage request.'];
    }

    $requestId = (int)($req['id'] ?? 0);
    $origProductId = (int)($req['product_id'] ?? 0);

    // Idempotency: Check if a damaged_items record has already been created for this damage request/order
    // We record the request id or source transaction to ensure no duplicates
    $alreadyRecorded = fetch_one(
        $pdo,
        "SELECT id FROM damaged_items WHERE source_transaction = ? AND product_id = ? AND reason_damaged = ? LIMIT 1",
        [$saleCode, $origProductId, $req['damage_description'] ?? 'Returned damaged from order']
    );
    if ($alreadyRecorded) {
        return ['success' => true, 'message' => 'Damage replacement already recorded for this item.'];
    }

    // Determine replacement quantity (use approved damaged_quantity if available, otherwise sale item quantity)
    $qty = 1;
    if (!empty($req['damaged_quantity']) && (int)$req['damaged_quantity'] > 0) {
        $qty = (int)$req['damaged_quantity'];
    } elseif (!empty($req['sale_item_id'])) {
        $saleItem = fetch_one($pdo, "SELECT * FROM sales WHERE id = ?", [(int)$req['sale_item_id']]);
        if ($saleItem && (int)$saleItem['quantity'] > 0) {
            $qty = (int)$saleItem['quantity'];
        }
    } else {
        $saleItem = fetch_one($pdo, "SELECT * FROM sales WHERE sale_code = ? AND product_id = ? AND status != 'Exchanged' LIMIT 1", [$saleCode, $origProductId]);
        if (!$saleItem) {
            $saleItem = fetch_one($pdo, "SELECT * FROM sales WHERE sale_code = ? AND product_id = ? LIMIT 1", [$saleCode, $origProductId]);
        }
        if ($saleItem && (int)$saleItem['quantity'] > 0) {
            $qty = (int)$saleItem['quantity'];
        }
    }

    // Fetch product details for the damaged item (and replacement variant)
    $product = fetch_one($pdo, "SELECT id, name, category, color, size, price, image_url, stock_quantity FROM products WHERE id = ?", [$origProductId]);
    if (!$product) {
        throw new Exception("Original product (ID: {$origProductId}) not found.");
    }

    // 1. Stock validation for the replacement item
    if ((int)$product['stock_quantity'] < $qty) {
        $desc = "{$product['name']}" . ($product['color'] ? " ({$product['color']})" : "") . ($product['size'] ? " [{$product['size']}]" : "");
        throw new Exception("Not enough stock to issue a replacement for {$desc}. Available: {$product['stock_quantity']}, Required: {$qty}");
    }

    // 2. Deduct replacement item's quantity from inventory
    $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?")
        ->execute([$qty, $origProductId]);

    // 3. Record the returned damaged item in damaged_items (Damaged Items Management)
    // The returned damaged item is NOT restocked into sellable inventory.
    $variationStr = trim(($product['color'] ? $product['color'] . ' ' : '') . ($product['size'] ? $product['size'] : ''));
    $reason = !empty($req['damage_description']) ? trim($req['damage_description']) : 'Returned damaged from customer order';
    
    // Check if proof images exist from customer request
    $damageImage = $product['image_url'];
    if (!empty($req['proof_images'])) {
        $imgList = explode(',', $req['proof_images']);
        if (!empty($imgList[0])) {
            $damageImage = trim($imgList[0]);
        }
    }

    $stmtDamaged = $pdo->prepare("
        INSERT INTO damaged_items (
            product_id, 
            item_name, 
            original_price, 
            sale_price, 
            stock, 
            reason_damaged, 
            item_condition, 
            image_url, 
            status, 
            source_transaction,
            inventory_status,
            category,
            variation,
            delivery_source,
            created_at
        ) VALUES (?, ?, ?, 0.00, ?, ?, 'Returned Damaged', ?, 'Available', ?, 'In Inventory', ?, ?, 'Online Customer Order', NOW())
    ");
    $stmtDamaged->execute([
        $origProductId, 
        $product['name'], 
        $product['price'], 
        $qty, 
        $reason, 
        $damageImage,
        $saleCode,
        $product['category'] ?? null,
        $variationStr ?: null
    ]);

    // Replacement is handled as an inventory and damage record adjustment.
    // The original sale record remains intact as completed sales history.

    // Unit label (KG for Threads, PCS for Supplies/Accessories)
    $unitLabel = (strcasecmp($product['category'] ?? '', 'Threads') === 0) ? 'KG' : 'PCS';
    $desc = "{$product['name']}" . ($product['color'] ? " ({$product['color']})" : "") . ($product['size'] ? " [{$product['size']}]" : "");

    log_activity(
        $pdo,
        'Item Returned Damaged',
        "Online replacement: Logged {$qty} {$unitLabel} of damaged {$desc} from Order #{$saleCode} into Damaged Inventory and deducted {$qty} {$unitLabel} replacement stock.",
        'warning'
    );

    return [
        'success' => true,
        'message' => "Recorded {$qty} {$unitLabel} of {$desc} in Damaged Inventory and deducted replacement stock."
    ];
}

// get_site_base_url is defined earlier in functions.php

function send_backup_email_verification_otp(string $email, string $otp, string $name = 'Administrator'): bool {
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
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Verify Your Admin Backup Email - Betty Threads';
        
        $bodyHtml = "<p style='margin-top:0;'>Hello " . htmlspecialchars($name) . ",</p>";
        $bodyHtml .= "<p>You recently added or updated this email as the <strong>Backup / Recovery Email</strong> for your Betty Threads Administrator account.</p>";
        $bodyHtml .= "<p>Please use the 6-digit verification code below to confirm this email address:</p>";
        $bodyHtml .= "<div class='otp-card'>";
        $bodyHtml .= "<div class='otp-code'>" . htmlspecialchars($otp) . "</div>";
        $bodyHtml .= "<p class='otp-expiry'>This verification code expires in 15 minutes.</p>";
        $bodyHtml .= "</div>";
        $bodyHtml .= "<div class='security-notice'>If you did not request to link this backup email, please contact system administration immediately.</div>";
        $bodyHtml .= "<p class='sub-text'>Once verified, this backup email can be used to recover your administrator account if you ever lose access to your primary email.</p>";

        $mail->Body = get_email_template('Verify Admin Backup Email', $bodyHtml);

        $mail->send();
        return true;
    } catch (\PHPMailer\PHPMailer\Exception $e) {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        $logFile  = $logDir . '/backup_email_log.txt';
        $logEntry = date('Y-m-d H:i:s') . " | $email | Backup OTP: $otp | SMTP Error: " . $e->getMessage() . PHP_EOL;
        @file_put_contents($logFile, $logEntry, FILE_APPEND);
        return true;
    }
}

function send_admin_account_recovery_email(string $backupEmail, string $otp, string $recoveryToken, string $name = 'Administrator'): bool {
    require_once __DIR__ . '/PHPMailer/Exception.php';
    require_once __DIR__ . '/PHPMailer/SMTP.php';
    require_once __DIR__ . '/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/../config/mail.php';

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    $baseUrl = get_site_base_url();
    $recoveryLink = $baseUrl . '/recover_admin.php?token=' . urlencode($recoveryToken);

    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->AuthType   = 'LOGIN';
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($backupEmail);

        $mail->isHTML(true);
        $mail->Subject = 'Urgent: Admin Account Recovery Request - Betty Threads';
        
        $bodyHtml = "<p style='margin-top:0;'>Hello " . htmlspecialchars($name) . ",</p>";
        $bodyHtml .= "<p>We received an official request to recover your Betty Threads <strong>Administrator Account</strong> via this verified backup email.</p>";
        $bodyHtml .= "<p>To securely recover your account and update your primary email address, click the recovery link below or use the one-time security code:</p>";
        $bodyHtml .= "<div class='otp-card'>";
        $bodyHtml .= "<div class='otp-code'>" . htmlspecialchars($otp) . "</div>";
        $bodyHtml .= "<p class='otp-expiry'>This recovery code and link will expire in 15 minutes.</p>";
        $bodyHtml .= "</div>";
        $bodyHtml .= "<div style='text-align: center; margin: 28px 0;'>";
        $bodyHtml .= "<a href='" . htmlspecialchars($recoveryLink) . "' class='btn' style='background-color: #EC1760; padding: 14px 32px; border-radius: 12px; font-weight: 700; color: #fff;'>Complete Account Recovery</a>";
        $bodyHtml .= "</div>";
        $bodyHtml .= "<p style='font-size: 13px; color: #64748B; word-break: break-all;'>Or open this link directly: <a href='" . htmlspecialchars($recoveryLink) . "'>" . htmlspecialchars($recoveryLink) . "</a></p>";
        $bodyHtml .= "<div class='security-notice'>If you did not initiate this recovery request, your account credentials might be compromised. Please sign in and verify your security settings immediately.</div>";

        $mail->Body = get_email_template('Admin Account Recovery', $bodyHtml);

        $mail->send();
        return true;
    } catch (\PHPMailer\PHPMailer\Exception $e) {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        $logFile  = $logDir . '/recovery_email_log.txt';
        $logEntry = date('Y-m-d H:i:s') . " | $backupEmail | Recovery Token: $recoveryToken | OTP: $otp | SMTP Error: " . $e->getMessage() . PHP_EOL;
        @file_put_contents($logFile, $logEntry, FILE_APPEND);
        return true;
    }
}
?>