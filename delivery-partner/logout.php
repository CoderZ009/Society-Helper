<?php
session_start();
require_once '../config/database.php';

// Clear token from database if exists
if (isset($_COOKIE['auth_delivery_partner'])) {
    $token = $_COOKIE['auth_delivery_partner'];
    $stmt = $pdo->prepare("DELETE FROM login_tokens WHERE token = ?");
    $stmt->execute([$token]);
    setcookie('auth_delivery_partner', '', time() - 3600, '/');
}

if (isset($_SESSION['partner_id'])) {
    unset($_SESSION['partner_id']);
    unset($_SESSION['partner_name']);
}
header('Location: login.php');
exit();
?>