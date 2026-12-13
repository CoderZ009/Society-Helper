<?php
session_start();
require_once '../config/database.php';
require_once '../config/token_auth.php';

// Check token auth first
if (!isset($_SESSION['shop_id'])) {
    if ($user_id = checkTokenAuth('shop')) {
        $_SESSION['shop_id'] = $user_id;
    } else {
        header('Location: login.php');
        exit;
    }
}

$shop_id = $_SESSION['shop_id'];

// Get products count
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM products WHERE shop_id = ?");
    $stmt->execute([$shop_id]);
    $products_count = $stmt->fetch()['count'];
} catch (Exception $e) {
    $products_count = 0;
}

// Get categories count
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM shop_categories");
    $stmt->execute();
    $categories_count = $stmt->fetch()['count'];
} catch (Exception $e) {
    $categories_count = 0;
}

// Get orders count
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE shop_id = ?");
    $stmt->execute([$shop_id]);
    $orders_count = $stmt->fetch()['count'];
} catch (Exception $e) {
    $orders_count = 0;
}

// Get pending orders count
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE shop_id = ? AND status = 'pending'");
    $stmt->execute([$shop_id]);
    $pending_orders = $stmt->fetch()['count'];
} catch (Exception $e) {
    $pending_orders = 0;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Vendor Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <nav>
        <h1><?= $_SESSION['shop_name'] ?? 'Vendor Dashboard' ?></h1>
        <a href="categories.php">Categories</a>
        <a href="products.php">Products</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </nav>
    
    <div class="dashboard">
        <div class="stats">
            <div class="stat-card">
                <h3>Total Products</h3>
                <p><?= $products_count ?></p>
            </div>
            <div class="stat-card">
                <h3>Categories Available</h3>
                <p><?= $categories_count ?></p>
            </div>
            <div class="stat-card">
                <h3>Pending Orders</h3>
                <p><?= $pending_orders ?></p>
            </div>
        </div>
        
        <div style="margin: 20px 0; padding: 15px; background: #1c1d1eff; border-radius: 8px;">
            <h3>🏪 Vendor Management</h3>
            <p>Welcome to your vendor dashboard! Manage your products, view orders, and track your business.</p>
            <div style="margin-top: 15px;">
                <a href="products.php" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin-right: 10px;">📦 Manage Products</a>
                <a href="categories.php" style="background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;">🏷️ Categories</a>
            </div>
        </div>
    </div>
</body>
</html>