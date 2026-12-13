<?php
session_start();
require_once '../config/database.php';

// Clear token from database if exists
if (isset($_COOKIE['auth_society_admin'])) {
    $token = $_COOKIE['auth_society_admin'];
    $stmt = $pdo->prepare("DELETE FROM login_tokens WHERE token = ?");
    $stmt->execute([$token]);
    setcookie('auth_society_admin', '', time() - 3600, '/');
}

session_destroy();
header('Location: login.php');
?>