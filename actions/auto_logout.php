<?php
/**
 * auto_logout.php
 * Called silently via navigator.sendBeacon() when the user closes the tab/browser.
 * Destroys the current session so the account is immediately logged out.
 */

require_once __DIR__ . '/../includes/functions.php';

// Only process if actually logged in – ignore stray requests
if (!is_logged_in()) {
    http_response_code(204);
    exit;
}

// Destroy the session cleanly
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path']    ?: '/',
        $params['domain']  ?: '',
        $params['secure']  ?? false,
        $params['httponly'] ?? true
    );
}
session_destroy();

http_response_code(204); // No Content – sendBeacon ignores the response body anyway
exit;
