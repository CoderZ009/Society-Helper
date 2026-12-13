<?php
session_start();
require_once '../config/database.php';

// Clear token from database if exists
if (isset($_COOKIE['auth_customer'])) {
    $token = $_COOKIE['auth_customer'];
    $stmt = $pdo->prepare("DELETE FROM login_tokens WHERE token = ?");
    $stmt->execute([$token]);
    setcookie('auth_customer', '', time() - 3600, '/');
}

if (isset($_SESSION['customer_id'])) {
    unset($_SESSION['customer_id']);
    unset($_SESSION['customer_name']);
}
header('Location: login.php');
exit();
?>