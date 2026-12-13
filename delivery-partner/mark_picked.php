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
    
    // Assign order to partner and mark as picked up
    $stmt = $pdo->prepare("UPDATE orders SET delivery_partner_id = ?, status = 'picked_up' WHERE id = ? AND status IN ('pending', 'confirmed')");
    $stmt->execute([$partner_id, $order_id]);
    
    if ($stmt->rowCount() > 0) {
        // Add tracking entry
        $stmt = $pdo->prepare("INSERT INTO order_tracking (order_id, status, message, updated_by_type, updated_by_id) VALUES (?, 'picked_up', 'Order picked up from shop', 'delivery_partner', ?)");
        $stmt->execute([$order_id, $partner_id]);
        
        $pdo->commit();
        $_SESSION['success'] = "Order marked as picked up!";
    } else {
        $pdo->rollback();
        $_SESSION['error'] = "Order is no longer available.";
    }
} catch (Exception $e) {
    $pdo->rollback();
    $_SESSION['error'] = "Failed to update order: " . $e->getMessage();
}

header('Location: orders_list.php');
exit;
?>