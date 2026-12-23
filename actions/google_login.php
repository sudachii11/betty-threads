<?php
session_start();
require_once '../config/google_oauth.php';

$authorizationUrl = 'https://accounts.google.com/o/oauth2/v2/auth';

$params = [
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'email profile',
    'access_type' => 'online',
    'prompt' => 'select_account'
];

$url = $authorizationUrl . '?' . http_build_query($params);

header('Location: ' . $url);
exit;
