<?php
session_start();
require_once '../config/database.php';
require_once '../config/google_oauth.php';
require_once '../includes/functions.php';

if (isset($_GET['code'])) {
    $code = $_GET['code'];

    $tokenUrl = 'https://oauth2.googleapis.com/token';
    $postData = [
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code',
        'code' => $code
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $tokenUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $tokenData = json_decode($response, true);
        
        if (isset($tokenData['access_token'])) {
            $accessToken = $tokenData['access_token'];
            
            // Get user info
            $userInfoUrl = 'https://www.googleapis.com/oauth2/v2/userinfo';
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $userInfoUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken
            ]);
            
            $userInfoResponse = curl_exec($ch);
            curl_close($ch);
            
            $userInfo = json_decode($userInfoResponse, true);
            
            if (isset($userInfo['email'])) {
                $email = $userInfo['email'];
                $fullName = $userInfo['name'] ?? 'Google User';
                
                // Check if user exists
                $user = fetch_one($pdo, "SELECT * FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1", [$email]);
                
                if ($user) {
                    if (!empty($user['session_token'])) {
                        $_SESSION['pending_login_user'] = $user;
                        $_SESSION['pending_login_remember'] = false;
                        header('Location: ../login.php?already_logged_in=1');
                        exit;
                    }
                    // Log in existing user
                    login_user($user);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_type'] = strtolower($user['user_type']);
                    $_SESSION['google_auth'] = true;
                    
                    $newToken = bin2hex(random_bytes(32));
                    try {
                        $pdo->prepare("UPDATE users SET session_token = ? WHERE id = ?")->execute([$newToken, $user['id']]);
                        $_SESSION['session_token'] = $newToken;
                        log_audit($pdo, $user['id'], 'LOGIN', 'User logged in successfully', 'Google OAuth');
                    } catch (\Throwable $e) {}
                } else {
                    // Create new user
                    // Generate a username based on email prefix
                    $usernameBase = strtolower(explode('@', $email)[0]);
                    $username = $usernameBase;
                    $counter = 1;
                    
                    while (fetch_one($pdo, "SELECT id FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1", [$username])) {
                        $username = $usernameBase . $counter;
                        $counter++;
                    }
                    
                    $randomPasswordHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO users (full_name, username, email, password_hash, user_type, role, avatar_url)
                        VALUES (?, ?, ?, ?, 'customer', 'Customer', NULL)
                    ");
                    $stmt->execute([$fullName, $username, $email, $randomPasswordHash]);
                    
                    $newUserId = $pdo->lastInsertId();
                    
                    // Fetch the new user record
                    $newUser = fetch_one($pdo, "SELECT * FROM users WHERE id = ?", [$newUserId]);
                    
                    // Log them in
                    login_user($newUser);
                    $_SESSION['user_id'] = $newUser['id'];
                    $_SESSION['user_type'] = strtolower($newUser['user_type']);
                    $_SESSION['google_auth'] = true;
                    
                    $newToken = bin2hex(random_bytes(32));
                    try {
                        $pdo->prepare("UPDATE users SET session_token = ? WHERE id = ?")->execute([$newToken, $newUser['id']]);
                        $_SESSION['session_token'] = $newToken;
                        log_audit($pdo, $newUser['id'], 'LOGIN', 'User logged in successfully', 'Google OAuth (New Account)');
                    } catch (\Throwable $e) {}
                }
                
                // Redirect based on user type
                $userType = strtolower($_SESSION['user_type'] ?? '');
                switch ($userType) {
                    case 'admin':
                        header('Location: ../dashboard.php');
                        exit;
                    case 'staff':
                        header('Location: ../staff_dashboard.php');
                        exit;
                    case 'customer':
                        header('Location: ../customer_dashboard.php');
                        exit;
                    default:
                        header('Location: ../dashboard.php');
                        exit;
                }
            } else {
                header('Location: ../signup.php?message=' . urlencode('Could not retrieve email from Google.') . '&type=error');
                exit;
            }
        } else {
            header('Location: ../signup.php?message=' . urlencode('Failed to obtain access token.') . '&type=error');
            exit;
        }
    } else {
        header('Location: ../signup.php?message=' . urlencode('Google authentication failed.') . '&type=error');
        exit;
    }
} else {
    header('Location: ../signup.php?message=' . urlencode('No authorization code received.') . '&type=error');
    exit;
}
