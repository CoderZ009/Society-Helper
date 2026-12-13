<?php
session_start();
if (!isset($_SESSION['partner_id'])) header('Location: login.php');
require_once '../config/database.php';

$partner_id = $_SESSION['partner_id'];
$order_id = $_GET['id'];
$status = $_GET['status'];

// Update order status
$stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ? AND delivery_partner_id = ?");
$stmt->execute([$status, $order_id, $partner_id]);

// If order is delivered, free up the delivery partner
if ($status == 'delivered') {
    $stmt = $pdo->prepare("UPDATE delivery_partners SET has_active_order = 0 WHERE id = ?");
    $stmt->execute([$partner_id]);
    
    // Add tracking entry
    $stmt = $pdo->prepare("INSERT INTO order_tracking (order_id, status, message, updated_by_type, updated_by_id) VALUES (?, 'delivered', 'Order delivered successfully', 'delivery_partner', ?)");
    $stmt->execute([$order_id, $partner_id]);
}

header('Location: my_orders.php?updated=1');
exit;
?>