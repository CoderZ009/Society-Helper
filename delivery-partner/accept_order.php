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
    // Check if order is still available
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND delivery_partner_id IS NULL AND status = 'pending'");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    if ($order) {
        // Assign order to this partner
        $stmt = $pdo->prepare("UPDATE orders SET delivery_partner_id = ?, status = 'confirmed' WHERE id = ?");
        $stmt->execute([$partner_id, $order_id]);
        
        // Add tracking entry
        $stmt = $pdo->prepare("INSERT INTO order_tracking (order_id, status, message, updated_by_type, updated_by_id) VALUES (?, 'confirmed', 'Order accepted by delivery partner', 'delivery_partner', ?)");
        $stmt->execute([$order_id, $partner_id]);
        
        $_SESSION['success'] = "Order accepted successfully!";
    } else {
        $_SESSION['error'] = "Order is no longer available.";
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Failed to accept order: " . $e->getMessage();
}

header('Location: orders_list.php');
exit;
?>