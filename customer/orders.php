<?php
session_start();
if (!isset($_SESSION['customer_id'])) header('Location: login.php');
require_once '../config/database.php';

$customer_id = $_SESSION['customer_id'];

// Handle order cancellation
if (isset($_POST['cancel_order'])) {
    $order_id = $_POST['order_id'];
    $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ? AND customer_id = ? AND status NOT IN ('delivered', 'picked_up')");
    if ($stmt->execute([$order_id, $customer_id])) {
        $_SESSION['order_message'] = 'Order cancelled successfully';
    } else {
        $_SESSION['order_error'] = 'Failed to cancel order';
    }
    header('Location: orders.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT o.*, s.name as shop_name, dp.name as partner_name 
    FROM orders o 
    LEFT JOIN shops s ON o.shop_id = s.id 
    LEFT JOIN delivery_partners dp ON o.delivery_partner_id = dp.id 
    WHERE o.customer_id = ? 
    ORDER BY o.id DESC
");
$stmt->execute([$customer_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate final prices based on bulk orders
for ($i = 0; $i < count($orders); $i++) {
    // Use stored final_price if order is delivered, otherwise calculate
    if ($orders[$i]['status'] == 'delivered' && isset($orders[$i]['final_price']) && $orders[$i]['final_price'] > 0) {
        $orders[$i]['final_amount'] = $orders[$i]['final_price'];
    } else {
        $orders[$i]['final_amount'] = calculateFinalPrice($pdo, $orders[$i]);
    }
}

// Function to calculate final price based on bulk orders
function calculateFinalPrice($pdo, $order) {
    // Only calculate for non-urgent orders with time slots
    if ($order['is_urgent'] || !$order['time_slot']) {
        return $order['total_amount'];
    }
    
    try {
        // Get order items
        $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmt->execute([$order['id']]);
        $order_items = $stmt->fetchAll();
        
        if (empty($order_items)) {
            return $order['total_amount'];
        }
        
        $final_total = 0;
        
        foreach ($order_items as $item) {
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
                $final_total += $bulk_price['price'] * $item['quantity'];
            } else {
                // Use original price
                $final_total += $item['total_price'];
            }
        }
        
        return $final_total > 0 ? $final_total : $order['total_amount'];
        
    } catch (Exception $e) {
        // Fallback to 15% discount if there's an error
        return $order['total_amount'] * 0.85;
    }
}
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
<?php if (isset($_SESSION['order_success'])): ?>
<div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 8px; margin: 1rem 0;">
    <?= htmlspecialchars($_SESSION['order_success']) ?>
</div>
<?php unset($_SESSION['order_success']); endif; ?>

<?php if (isset($_SESSION['order_message'])): ?>
<div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 8px; margin: 1rem 0;">
    <?= htmlspecialchars($_SESSION['order_message']) ?>
</div>
<?php unset($_SESSION['order_message']); endif; ?>

<?php if (isset($_SESSION['order_error'])): ?>
<div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin: 1rem 0;">
    <?= htmlspecialchars($_SESSION['order_error']) ?>
</div>
<?php unset($_SESSION['order_error']); endif; ?>

<h2>Order History</h2>
<?php if (empty($orders)): ?>
<p>No orders found. <a href="browse_shops.php">Start shopping!</a></p>
<?php else: ?>
<table>
<tr><th>Order #</th><th>Shop</th><th>Amount</th><th>Final Price</th><th>Delivery</th><th>Status</th><th>Date</th><th>Action</th></tr>
<?php foreach ($orders as $order): ?>
<tr>
<td>#<?= $order['id'] ?></td>
<td><?= $order['shop_name'] ?: 'Shop' ?></td>
<td>₹<?= number_format($order['total_amount'], 2) ?></td>
<td>
<?php if ($order['final_amount'] !== null && $order['final_amount'] != $order['total_amount']): ?>
    <span style="color: #28a745; font-weight: bold;">₹<?= number_format($order['final_amount'], 2) ?></span>
    <?php if ($order['final_amount'] < $order['total_amount']): ?>
        <small style="color: #28a745; display: block;">💰 Bulk Discount!</small>
    <?php endif; ?>
<?php elseif ($order['final_amount'] !== null): ?>
    <span style="color: #666;">₹<?= number_format($order['final_amount'], 2) ?></span>
<?php elseif (!$order['is_urgent'] && $order['time_slot']): ?>
    <span style="color: #ffc107; font-size: 12px;">⏳ Pending</span>
<?php else: ?>
    <span style="color: #666;">-</span>
<?php endif; ?>
</td>
<td>
<?php if ($order['is_urgent']): ?>
<span style="background: #dc3545; color: white; padding: 2px 6px; border-radius: 3px; font-size: 0.8em;">🚨 URGENT</span>
<?php elseif ($order['time_slot']): ?>
<span style="background: #17a2b8; color: white; padding: 2px 6px; border-radius: 3px; font-size: 0.8em;"><?= strtoupper(str_replace('-', ' - ', $order['time_slot'])) ?></span>
<?php else: ?>
<span style="color: #666;">Regular</span>
<?php endif; ?>
</td>
<td><?= ucfirst($order['status']) ?></td>
<td><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
<td>
<a href="order_details.php?id=<?= $order['id'] ?>" style="background: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px; margin: 2px;">📋 View</a>
<?php if ($order['status'] == 'delivered'): ?>
<a href="rate_order.php?order_id=<?= $order['id'] ?>" style="background: #28a745; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px; margin: 2px;">⭐ Rate</a>
<?php elseif ($order['status'] == 'in_transit'): ?>
<a href="track_order.php?id=<?= $order['id'] ?>" style="background: #ffc107; color: black; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px; margin: 2px;">📍 Track</a>
<?php endif; ?>
<?php if (!in_array($order['status'], ['delivered', 'picked_up', 'cancelled'])): ?>
<form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to cancel this order?')">
<input type="hidden" name="order_id" value="<?= $order['id'] ?>">
<button type="submit" name="cancel_order" style="background: #dc3545; color: white; padding: 5px 10px; border: none; border-radius: 3px; font-size: 12px; margin: 2px; cursor: pointer;">❌ Cancel</button>
</form>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
</div>
</body>
</html>