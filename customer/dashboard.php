<?php
session_start();
require_once '../config/database.php';
require_once '../config/token_auth.php';

// Check if logged in via session or token
if (!isset($_SESSION['customer_id'])) {
    if ($user_id = checkTokenAuth('customer')) {
        $_SESSION['customer_id'] = $user_id;
    } else {
        header('Location: login.php');
        exit;
    }
}

$customer_id = $_SESSION['customer_id'];
$stmt = $pdo->prepare("SELECT c.*, s.name as society_name FROM customers c JOIN societies s ON c.society_id = s.id WHERE c.id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM shops WHERE society_id = ? AND is_active = 1");
$stmt->execute([$customer['society_id']]);
$shops = $stmt->fetchAll();

// Get recent orders
$stmt = $pdo->prepare("
    SELECT o.*, s.name as shop_name 
    FROM orders o 
    LEFT JOIN shops s ON o.shop_id = s.id 
    WHERE o.customer_id = ? 
    ORDER BY o.created_at DESC 
    LIMIT 3
");
$stmt->execute([$customer_id]);
$recent_orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><title>Resident Dashboard</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>"></head>
<body>
<nav>
<h1>Welcome <?= $customer['name'] ?></h1>
<a href="browse_shops.php">Browse Vendors</a>
<a href="cart.php">Cart</a>
<a href="orders.php">My Orders</a>
<a href="complaints.php">My Complaints</a>
<a href="profile.php">Profile</a>
<a href="logout.php">Logout</a>
</nav>
<div class="container">
<h2>Society: <?= $customer['society_name'] ?></h2>

<!-- Recent Orders -->
<?php if (!empty($recent_orders)): ?>
<h3>Recent Orders</h3>
<div style="background: #171818ff; padding: 15px; border-radius: 8px; margin: 15px 0;">
    <?php foreach ($recent_orders as $order): ?>
    <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px; border-bottom: 1px solid #dee2e6;">
        <div>
            <strong>Order #<?= $order['id'] ?></strong> - <?= htmlspecialchars($order['shop_name']) ?><br>
            <small>₹<?= number_format($order['total_amount'], 2) ?> | <?= ucfirst($order['status']) ?></small>
        </div>
        <div>
            <?php if ($order['status'] == 'delivered'): ?>
                <a href="rate_order.php?order_id=<?= $order['id'] ?>" style="background: #28a745; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px;">⭐ Rate</a>
            <?php elseif ($order['status'] == 'in_transit'): ?>
                <a href="track_order.php?id=<?= $order['id'] ?>" style="background: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px;">📍 Track</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <div style="text-align: center; margin-top: 10px;">
        <a href="orders.php" style="color: #007bff;">View All Orders →</a>
    </div>
</div>
<?php endif; ?>

<h3>Available Vendors</h3>
<div class="shops-grid">
<?php foreach ($shops as $shop): ?>
<div class="shop-card">
<h4><?= $shop['name'] ?></h4>
<p>Owner: <?= $shop['owner_name'] ?></p>
<a href="shop_products.php?shop_id=<?= $shop['id'] ?>">View Products</a>
</div>
<?php endforeach; ?>
</div>
</div>
</body>
</html>