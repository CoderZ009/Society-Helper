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
    $pdo->beginTransaction();
    
    // Mark order as delivered
    $stmt = $pdo->prepare("UPDATE orders SET status = 'delivered' WHERE id = ? AND delivery_partner_id = ? AND status = 'picked_up'");
    $stmt->execute([$order_id, $partner_id]);
    
    if ($stmt->rowCount() > 0) {
        // Add tracking entry
        $stmt = $pdo->prepare("INSERT INTO order_tracking (order_id, status, message, updated_by_type, updated_by_id) VALUES (?, 'delivered', 'Order delivered to customer', 'delivery_partner', ?)");
        $stmt->execute([$order_id, $partner_id]);
        
        $pdo->commit();
        $_SESSION['success'] = "Order delivered successfully!";
    } else {
        $pdo->rollback();
        $_SESSION['error'] = "Unable to mark order as delivered.";
    }
} catch (Exception $e) {
    $pdo->rollback();
    $_SESSION['error'] = "Failed to update order: " . $e->getMessage();
}

header('Location: orders_list.php');
exit;
?>