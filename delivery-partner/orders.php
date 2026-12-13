<?php
session_start();
if (!isset($_SESSION['partner_id'])) header('Location: login.php');
require_once '../config/database.php';

$partner_id = $_SESSION['partner_id'];

$stmt = $pdo->prepare("
    SELECT o.*, c.name as customer_name, c.house_number, s.name as shop_name 
    FROM orders o 
    JOIN customers c ON o.customer_id = c.id 
    JOIN shops s ON o.shop_id = s.id 
    JOIN delivery_partners dp ON dp.society_id = o.society_id 
    WHERE dp.id = ? AND o.status IN ('pending', 'confirmed', 'ready') 
    ORDER BY o.created_at DESC
");
$stmt->execute([$partner_id]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><title>Available Orders</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>"></head>
<body>
<nav>
<h1>Available Orders</h1>
<a href="dashboard.php">Dashboard</a>
<a href="logout.php">Logout</a>
</nav>
<div class="container">
<h2>Orders Available for Pickup</h2>
<?php if (empty($orders)): ?>
<p>No orders available at the moment.</p>
<?php else: ?>
<table>
<tr><th>Order #</th><th>Customer</th><th>House</th><th>Shop</th><th>Amount</th><th>Status</th><th>Action</th></tr>
<?php foreach ($orders as $order): ?>
<tr>
<td><?= $order['order_number'] ?: '#' . $order['id'] ?></td>
<td><?= $order['customer_name'] ?></td>
<td><?= $order['house_number'] ?></td>
<td><?= $order['shop_name'] ?></td>
<td>₹<?= $order['total_amount'] ?></td>
<td><?= ucfirst($order['status']) ?></td>
<td>
<?php if ($order['delivery_partner_id'] == null): ?>
<a href="accept_order.php?id=<?= $order['id'] ?>" class="btn">Accept Order</a>
<?php else: ?>
Assigned
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
</div>
</body>
</html>