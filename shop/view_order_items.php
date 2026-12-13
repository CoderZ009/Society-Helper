<?php
session_start();
if (!isset($_SESSION['shop_id'])) header('Location: login.php');
require_once '../config/database.php';

$shop_id = $_SESSION['shop_id'];
$order_id = $_GET['order_id'];

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, c.name as customer_name, c.house_number, c.phone
    FROM orders o 
    JOIN customers c ON o.customer_id = c.id 
    WHERE o.id = ? AND o.shop_id = ?
");
$stmt->execute([$order_id, $shop_id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Get order items
try {
    $stmt = $pdo->prepare("
        SELECT oi.*, p.unit 
        FROM order_items oi 
        LEFT JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll();
} catch (Exception $e) {
    // If order_items table doesn't exist, show order description
    $items = [];
}
?>
<!DOCTYPE html>
<html>
<head><title>Order Items - Shop</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>"></head>
<body>
<nav>
<h1>Order #<?= $order['id'] ?> Items</h1>
<a href="orders.php">Back to Orders</a>
<a href="logout.php">Logout</a>
</nav>
<div class="container">
    <div style="background: black; padding: 2rem; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin: 1rem 0;">
        <h2  style="color:#333 !important;">📋 Order Details</h2>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin: 1rem 0;">
            <div>
                <h3>👤 Customer Information</h3>
                <p><strong>Name:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
                <p><strong>House:</strong> <?= htmlspecialchars($order['house_number']) ?></p>
                <p><strong>Phone:</strong> <?= htmlspecialchars($order['phone']) ?></p>
                <p><strong>Delivery:</strong> <?= htmlspecialchars($order['delivery_location']) ?></p>
            </div>
            <div>
                <h3 style="color:#333 !important;">📦 Order Information</h3>
                <p><strong>Order Date:</strong> <?= date('M j, Y H:i', strtotime($order['created_at'])) ?></p>
                <p><strong>Status:</strong> <span style="color: #28a745;"><?= ucfirst($order['status']) ?></span></p>
                <p><strong>Payment:</strong> <?= strtoupper($order['payment_method']) ?></p>
                <p><strong>Total Amount:</strong> <span style="color: #e74c3c; font-weight: bold;">₹<?= number_format($order['total_amount'], 2) ?></span></p>
            </div>
        </div>
    </div>

    <?php if (!empty($items)): ?>
        <div style="background: white; padding: 2rem; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
            <h3>🛍️ Ordered Items</h3>
            <table style="width: 100%; margin-top: 1rem;">
                <tr style="background: #f8f9fa;">
                    <th style="padding: 10px; text-align: left;">Product</th>
                    <th style="padding: 10px; text-align: center;">Unit Price</th>
                    <th style="padding: 10px; text-align: center;">Quantity</th>
                    <th style="padding: 10px; text-align: right;">Total</th>
                </tr>
                <?php foreach ($items as $item): ?>
                <tr style="border-bottom: 1px solid #dee2e6;">
                    <td style="padding: 10px;">
                        <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                        <?php if ($item['unit']): ?>
                            <br><small style="color: #666;">per <?= htmlspecialchars($item['unit']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td style="padding: 10px; text-align: center;">₹<?= number_format($item['unit_price'], 2) ?></td>
                    <td style="padding: 10px; text-align: center;"><?= $item['quantity'] ?></td>
                    <td style="padding: 10px; text-align: right; font-weight: bold;">₹<?= number_format($item['total_price'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr style="background: #f8f9fa; font-weight: bold;">
                    <td colspan="3" style="padding: 10px; text-align: right;">Grand Total:</td>
                    <td style="padding: 10px; text-align: right; color: #28a745;">₹<?= number_format($order['total_amount'], 2) ?></td>
                </tr>
            </table>
        </div>
    <?php else: ?>
        <div style="background: white; padding: 2rem; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
            <h3>📝 Order Description</h3>
            <p style="background: #f8f9fa; padding: 1rem; border-radius: 5px; margin: 1rem 0;">
                <?= htmlspecialchars($order['item_description']) ?>
            </p>
            <p><strong>Order Amount:</strong> ₹<?= number_format($order['order_amount'], 2) ?></p>
            <p><strong>Delivery Fee:</strong> ₹<?= number_format($order['delivery_fee'], 2) ?></p>
            <p><strong>Total:</strong> <span style="color: #28a745; font-weight: bold;">₹<?= number_format($order['total_amount'], 2) ?></span></p>
        </div>
    <?php endif; ?>

    <div style="text-align: center; margin: 2rem 0;">
        <a href="orders.php" style="background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">← Back to Orders</a>
    </div>
</div>
</body>
</html>