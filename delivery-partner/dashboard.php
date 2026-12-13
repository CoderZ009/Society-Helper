<?php
session_start();
require_once '../config/database.php';
require_once '../config/token_auth.php';

// Check token auth first
if (!isset($_SESSION['partner_id'])) {
    if ($user_id = checkTokenAuth('delivery_partner')) {
        $_SESSION['partner_id'] = $user_id;
    } else {
        header('Location: login.php');
        exit;
    }
}

$partner_id = $_SESSION['partner_id'];

// Get pending orders (assigned orders)
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE delivery_partner_id = ? AND status = 'pending'");
$stmt->execute([$partner_id]);
$assigned_orders = $stmt->fetch()['count'];

// Get all orders with status ending (delivered, cancelled, returned)
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE delivery_partner_id = ? AND status IN ('delivered', 'cancelled', 'returned')");
$stmt->execute([$partner_id]);
$completed_orders = $stmt->fetch()['count'];

// Get delivery ratings
$stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(id) as total_ratings FROM delivery_ratings WHERE delivery_partner_id = ?");
$stmt->execute([$partner_id]);
$delivery_rating_data = $stmt->fetch();
$delivery_avg = $delivery_rating_data['avg_rating'] ?: 0;
$delivery_count = $delivery_rating_data['total_ratings'] ?: 0;

// Get complaint ratings
$stmt = $pdo->prepare("SELECT AVG(customer_satisfaction_rating) as avg_rating, COUNT(CASE WHEN customer_satisfaction_rating IS NOT NULL THEN 1 END) as total_ratings FROM complaints WHERE delivery_partner_id = ?");
$stmt->execute([$partner_id]);
$complaint_rating_data = $stmt->fetch();
$complaint_avg = $complaint_rating_data['avg_rating'] ?: 0;
$complaint_count = $complaint_rating_data['total_ratings'] ?: 0;

// Calculate combined rating
$total_ratings = $delivery_count + $complaint_count;
$combined_rating = 0;
if ($total_ratings > 0) {
    $combined_rating = (($delivery_avg * $delivery_count) + ($complaint_avg * $complaint_count)) / $total_ratings;
}
?>
<!DOCTYPE html>
<html>
<head><title>Helper Dashboard</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>"></head>
<body>
<nav>
<h1>Welcome <?= $_SESSION['partner_name'] ?></h1>
<a href="orders_list.php">📋 Available Orders</a>
<a href="my_orders.php">🚚 My Orders</a>
<a href="complaints.php">Society Complaints</a>
<a href="profile.php">Profile</a>
<a href="logout.php">Logout</a>
</nav>
<div class="dashboard">
<div class="stats">
<div class="stat-card">
<h3>Pending Orders</h3>
<p><?= $assigned_orders ?></p>
</div>
<div class="stat-card">
<h3>Completed Orders</h3>
<p><?= $completed_orders ?></p>
</div>
<div class="stat-card">
<h3>Rating</h3>
<p><?= number_format($combined_rating, 1) ?>/5</p>
<small style="color:#333 !important;"><?= $total_ratings ?> total ratings</small>
</div>
</div>
</div>
</body>
</html>