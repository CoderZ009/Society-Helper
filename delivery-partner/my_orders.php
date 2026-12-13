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
    WHERE o.delivery_partner_id = ? 
    ORDER BY o.created_at DESC
");
$stmt->execute([$partner_id]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><title>My Orders</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>"></head>
<body>
<nav>
<h1>My Orders</h1>
<a href="dashboard.php">Dashboard</a>
<a href="logout.php">Logout</a>
</nav>
<div class="container">
<h2>Orders Assigned to Me</h2>
<?php if (empty($orders)): ?>
<p>No orders assigned yet.</p>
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
<?php if ($order['status'] == 'picked_up'): ?>
<a href="update_status.php?id=<?= $order['id'] ?>&status=delivered" class="btn">Mark Delivered</a>
<?php elseif ($order['status'] == 'ready'): ?>
<a href="update_status.php?id=<?= $order['id'] ?>&status=picked_up" class="btn">Mark Picked Up</a>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
</div>
</body>
</html>