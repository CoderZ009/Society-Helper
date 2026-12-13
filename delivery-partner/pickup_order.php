<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['partner_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['order_id']) || !isset($input['order_amount'])) {
    echo json_encode(['success' => false, 'error' => 'Order ID and amount required']);
    exit();
}

$partner_id = $_SESSION['partner_id'];
$order_id = $input['order_id'];
$order_amount = $input['order_amount'];

try {
    // Verify this partner owns this order
    $stmt = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND delivery_partner_id = ? AND status = 'accepted'");
    $stmt->execute([$order_id, $partner_id]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Order not found or not in correct status']);
        exit();
    }
    
    // Update order with amount and status
    $stmt = $pdo->prepare("UPDATE orders SET order_amount = ?, status = 'picked_up', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$order_amount, $order_id]);
    
    // Add tracking entry
    $stmt = $pdo->prepare("INSERT INTO order_tracking (order_id, status, message, created_at) VALUES (?, 'picked_up', 'Order picked up - Amount: ₹{$order_amount}', NOW())");
    $stmt->execute([$order_id]);
    
    echo json_encode(['success' => true, 'message' => 'Order picked up successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
?>