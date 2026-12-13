<?php
session_start();
if (!isset($_SESSION['partner_id'])) {
    header('Location: login.php');
    exit();
}

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' || isset($_GET['order_id'])) {
    $order_id = $_POST['order_id'] ?? $_GET['order_id'];
    $status = $_POST['status'] ?? $_GET['status'];
    $partner_id = $_SESSION['partner_id'];
    
    // Verify partner owns this order
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND delivery_partner_id = ?");
    $stmt->execute([$order_id, $partner_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        $_SESSION['error'] = "Order not found or not assigned to you";
        header('Location: orders_list.php');
        exit();
    }
    
    // Update order status
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$status, $order_id]);
    
    // Add tracking entry
    $messages = [
        'confirmed' => 'Order confirmed by delivery partner',
        'picked_up' => 'Item picked up from shop',
        'in_transit' => 'Order is in transit to customer',
        'delivered' => 'Order delivered successfully'
    ];
    
    $message = $messages[$status] ?? "Status updated to $status";
    
    $stmt = $pdo->prepare("INSERT INTO order_tracking (order_id, status, message, updated_by_type, updated_by_id) VALUES (?, ?, ?, 'delivery_partner', ?)");
    $stmt->execute([$order_id, $status, $message, $partner_id]);
    
    $_SESSION['success'] = "Order status updated to " . ucfirst(str_replace('_', ' ', $status));
    
    // Redirect based on status
    if ($status == 'delivered') {
        header('Location: orders_list.php');
    } else {
        header('Location: order_details.php?id=' . $order_id);
    }
    exit();
}

header('Location: orders_list.php');
exit();
?>