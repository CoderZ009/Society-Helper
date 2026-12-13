<?php
// Debug file to check what's causing the 500 error
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Starting debug...<br>";

session_start();
echo "Session started<br>";

if (!isset($_SESSION['shop_id'])) {
    echo "No shop_id in session. Redirecting to login.<br>";
    header('Location: login.php');
    exit;
}

echo "Shop ID: " . $_SESSION['shop_id'] . "<br>";

try {
    require_once '../config/database.php';
    echo "Database connection successful<br>";
} catch (Exception $e) {
    echo "Database error: " . $e->getMessage() . "<br>";
    exit;
}

$shop_id = $_SESSION['shop_id'];
echo "Using shop_id: " . $shop_id . "<br>";

// Test products table
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM products WHERE shop_id = ?");
    $stmt->execute([$shop_id]);
    $products_count = $stmt->fetch()['count'];
    echo "Products count: " . $products_count . "<br>";
} catch (Exception $e) {
    echo "Products table error: " . $e->getMessage() . "<br>";
}

// Test orders table
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE shop_id = ?");
    $stmt->execute([$shop_id]);
    $orders_count = $stmt->fetch()['count'];
    echo "Orders count: " . $orders_count . "<br>";
} catch (Exception $e) {
    echo "Orders table error: " . $e->getMessage() . "<br>";
}

echo "Debug complete. If you see this, the basic functionality works.";
?>