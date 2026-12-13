<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['partner_id'])) {
    exit();
}

// Get partner info
$partner_stmt = $pdo->prepare("SELECT wallet_balance, delivery_area, current_lat, current_lng FROM delivery_partners WHERE id = ?");
$partner_stmt->execute([$_SESSION['partner_id']]);
$partner_info = $partner_stmt->fetch();

// Only show orders if wallet balance >= 200
if ($partner_info['wallet_balance'] >= 200) {
    $stmt = $pdo->prepare("SELECT *, 
        (6371 * acos(cos(radians(?)) * cos(radians(pickup_lat)) * cos(radians(pickup_lng) - radians(?)) + sin(radians(?)) * sin(radians(pickup_lat)))) AS distance 
        FROM orders 
        WHERE status = 'pending' AND payment_status = 'paid' 
        AND (pickup_location LIKE ? OR delivery_location LIKE ?)
        HAVING distance <= 10 
        ORDER BY distance ASC");
    
    $current_lat = $partner_info['current_lat'] ?? 28.6139;
    $current_lng = $partner_info['current_lng'] ?? 77.2090;
    $area_pattern = '%' . $partner_info['delivery_area'] . '%';
    
    $stmt->execute([$current_lat, $current_lng, $current_lat, $area_pattern, $area_pattern]);
    $orders = $stmt->fetchAll();
    
    echo json_encode(['orders' => $orders, 'wallet_balance' => $partner_info['wallet_balance']]);
} else {
    echo json_encode(['orders' => [], 'wallet_balance' => $partner_info['wallet_balance'], 'message' => 'Insufficient wallet balance']);
}
?>