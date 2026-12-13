<?php
session_start();
if (!isset($_SESSION['partner_id'])) {
    header('Location: login.php');
    exit;
}

require_once '../config/database.php';

$partner_id = $_SESSION['partner_id'];
$order_id = $_GET['id'];

try {
    // Get order details first
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND delivery_partner_id = ?");
    $stmt->execute([$order_id, $partner_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        throw new Exception("Order not found");
    }
    
    // Calculate final price
    $final_price = calculateFinalPrice($pdo, $order);
    
    // Update order status to delivered and store final price
    $stmt = $pdo->prepare("UPDATE orders SET status = 'delivered', final_price = ? WHERE id = ? AND delivery_partner_id = ?");
    $stmt->execute([$final_price, $order_id, $partner_id]);
    
    // Free up the delivery partner
    $stmt = $pdo->prepare("UPDATE delivery_partners SET has_active_order = 0 WHERE id = ?");
    $stmt->execute([$partner_id]);
    
    // Add tracking entry
    $stmt = $pdo->prepare("INSERT INTO order_tracking (order_id, status, message, updated_by_type, updated_by_id) VALUES (?, 'delivered', 'Order delivered successfully', 'delivery_partner', ?)");
    $stmt->execute([$order_id, $partner_id]);
    
    $_SESSION['success'] = "Order marked as delivered!";
} catch (Exception $e) {
    $_SESSION['error'] = "Failed to update order: " . $e->getMessage();
}

header('Location: orders_list.php');
exit;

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
        return $order['total_amount'];
    }
}
?>