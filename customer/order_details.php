<?php
session_start();
if (!isset($_SESSION['customer_id'])) header('Location: login.php');
require_once '../config/database.php';

$customer_id = $_SESSION['customer_id'];
$order_id = $_GET['id'];

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, s.name as shop_name, dp.name as partner_name 
    FROM orders o 
    LEFT JOIN shops s ON o.shop_id = s.id 
    LEFT JOIN delivery_partners dp ON o.delivery_partner_id = dp.id 
    WHERE o.id = ? AND o.customer_id = ?
");
$stmt->execute([$order_id, $customer_id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Get order items
$stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate final prices for items
for ($i = 0; $i < count($order_items); $i++) {
    $order_items[$i]['final_price'] = calculateItemFinalPrice($pdo, $order, $order_items[$i]);
}

// Calculate total final amount
$order['final_amount'] = calculateOrderFinalPrice($pdo, $order, $order_items);

// Function to calculate final price for individual items
function calculateItemFinalPrice($pdo, $order, $item) {
    // Only calculate for non-urgent orders with time slots
    if ($order['is_urgent'] || !$order['time_slot']) {
        return $item['total_price'];
    }
    
    try {
        // Get all confirmed bulk orders for this product in the same time slot
        $stmt = $pdo->prepare("
            SELECT SUM(oi.quantity) as total_quantity
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE oi.product_id = ? 
            AND o.time_slot = ? 
            AND o.status = 'confirmed'
            AND DATE(o.created_at) = DATE(?)
        ");
        $stmt->execute([$item['product_id'], $order['time_slot'], $order['created_at']]);
        $bulk_data = $stmt->fetch();
        $total_quantity = $bulk_data['total_quantity'] ?? $item['quantity'];
        
        // Round to nearest multiple of 5
        $rounded_quantity = round($total_quantity / 5) * 5;
        
        // Find bulk price for this rounded quantity
        $stmt = $pdo->prepare("
            SELECT price FROM product_bulk_pricing 
            WHERE product_id = ? AND quantity_multiplier = ?
        ");
        $stmt->execute([$item['product_id'], $rounded_quantity]);
        $bulk_price = $stmt->fetch();
        
        if ($bulk_price && $rounded_quantity >= 5) {
            // Use bulk price multiplied by this order's quantity
            return $bulk_price['price'] * $item['quantity'];
        }
        
        return $item['total_price'];
        
    } catch (Exception $e) {
        // Fallback to 15% discount if there's an error
        return $item['total_price'] * 0.85;
    }
}

// Function to calculate final price for entire order
function calculateOrderFinalPrice($pdo, $order, $order_items) {
    // Only calculate for non-urgent orders with time slots
    if ($order['is_urgent'] || !$order['time_slot']) {
        return $order['total_amount'];
    }
    
    $final_total = 0;
    foreach ($order_items as $item) {
        $final_total += $item['final_price'];
    }
    
    return $final_total > 0 ? $final_total : $order['total_amount'];
}
?>
<!DOCTYPE html>
<html>
<head><title>Order Details</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>"></head>
<body>
<nav>
<h1>Order #<?= $order['id'] ?> Details</h1>
<a href="orders.php">← Back to Orders</a>
<a href="logout.php">Logout</a>
</nav>
<div class="container">

<div style="background: grey; padding: 2rem; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin: 1rem 0;">
<h3 style="color:#333;">📋 Order Information</h3>
<p><strong>Order Date:</strong> <?= date('M j, Y H:i', strtotime($order['created_at'])) ?></p>
<p><strong>Status:</strong> <?= ucfirst($order['status']) ?></p>
<p><strong>Shop:</strong> <?= $order['shop_name'] ?: 'N/A' ?></p>
<p><strong>Delivery Partner:</strong> <?= $order['partner_name'] ?: 'Not assigned' ?></p>
<p><strong>Delivery Type:</strong> 
<?php if ($order['is_urgent']): ?>
<span style="background: #dc3545; color: white; padding: 2px 6px; border-radius: 3px;">🚨 URGENT</span>
<?php elseif ($order['time_slot']): ?>
<span style="background: #17a2b8; color: white; padding: 2px 6px; border-radius: 3px;"><?= strtoupper(str_replace('-', ' - ', $order['time_slot'])) ?></span>
<?php else: ?>
Regular
<?php endif; ?>
</p>
</div>

<?php if (!empty($order_items)): ?>
<div style="background: white; padding: 2rem; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin: 1rem 0;">
<h3 style="color:#333;">📦 Order Items</h3>
<table>
<tr><th>Product</th><th>Price</th><th>Quantity</th><th>Total</th><th>Final Price</th></tr>
<?php foreach ($order_items as $item): ?>
<tr>
<td><?= $item['product_name'] ?></td>
<td>₹<?= $item['product_price'] ?></td>
<td><?= $item['quantity'] ?></td>
<td>₹<?= $item['total_price'] ?></td>
<td>
<?php if ($item['final_price'] != $item['total_price']): ?>
    <span style="color: #28a745; font-weight: bold;">₹<?= number_format($item['final_price'], 2) ?></span>
    <small style="color: #28a745; display: block;">💰 Bulk Discount!</small>
<?php else: ?>
    <span style="color: #666;">₹<?= number_format($item['final_price'], 2) ?></span>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</table>
</div>
<?php endif; ?>

<div style="background: grey; padding: 2rem; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin: 1rem 0;">
<h3 style="color:#333;">💰 Payment Summary</h3>
<p><strong>Order Amount:</strong> ₹<?= number_format($order['order_amount'], 2) ?></p>
<p><strong>Delivery Fee:</strong> ₹<?= number_format($order['delivery_fee'], 2) ?></p>
<p><strong>Total Amount:</strong> ₹<?= number_format($order['total_amount'], 2) ?></p>
<?php if ($order['final_amount'] != $order['total_amount']): ?>
<p><strong>Final Amount:</strong> 
    <span style="color: #28a745; font-weight: bold;">₹<?= number_format($order['final_amount'], 2) ?></span>
    <small style="color: #28a745;"> (💰 Bulk Discount Applied!)</small>
</p>
<?php endif; ?>
<p><strong>Payment Method:</strong> <?= strtoupper($order['payment_method'] ?? 'COD') ?></p>
</div>

<div style="text-align: center; margin: 2rem 0;">
<?php if ($order['status'] == 'delivered'): ?>
<a href="rate_order.php?order_id=<?= $order['id'] ?>" style="background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;">⭐ Rate Order</a>
<?php endif; ?>
<a href="orders.php" style="background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;">← Back to Orders</a>
</div>

</div>
</body>
</html>