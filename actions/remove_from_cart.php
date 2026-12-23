<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_action_login();

$cartKey = trim($_POST['cart_key'] ?? '');

if ($cartKey === '') {
    redirect_with_message('products.php', 'Cart item not found.', 'error');
}

if (isset($_SESSION['cart'][$cartKey])) {
    unset($_SESSION['cart'][$cartKey]);
}

header('Location: ../products.php');
exit;