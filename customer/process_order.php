<?php
session_start();
require_once '../config/database.php';
require_once '../config/pricing.php';

header('Content-Type: application/json');

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['status' => 'login_required']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$required_fields = ['pickup_address', 'pickup_lat', 'pickup_lng', 'delivery_address', 'delivery_lat', 'delivery_lng', 'item_description', 'payment_method'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty($input[$field])) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required field: ' . $field]);
        exit();
    }
}

try {
    $customer_id = $_SESSION['customer_id'];
    
    // Calculate distance and pricing
    $distance = calculateDistance(
        $input['pickup_lat'], $input['pickup_lng'],
        $input['delivery_lat'], $input['delivery_lng']
    );
    
    $delivery_fee = calculateDeliveryFee($distance);
    $estimated_time = calculateEstimatedDeliveryTime($distance);
    
    // Insert order
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            customer_id, pickup_location, pickup_lat, pickup_lng,
            delivery_location, delivery_lat, delivery_lng, item_description,
            delivery_fee, estimated_delivery_time, distance, payment_method, status, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    $stmt->execute([
        $customer_id,
        $input['pickup_address'], $input['pickup_lat'], $input['pickup_lng'],
        $input['delivery_address'], $input['delivery_lat'], $input['delivery_lng'],
        $input['item_description'],
        $delivery_fee,
        $estimated_time,
        $distance,
        $input['payment_method']
    ]);
    
    $order_id = $pdo->lastInsertId();
    
    // Add initial tracking entry
    $stmt = $pdo->prepare("INSERT INTO order_tracking (order_id, status, message, created_at) VALUES (?, 'pending', 'Order placed successfully', NOW())");
    $stmt->execute([$order_id]);
    
    echo json_encode([
        'status' => 'success',
        'order_id' => $order_id,
        'delivery_fee' => $delivery_fee,
        'estimated_time' => $estimated_time,
        'distance' => round($distance, 2)
    ]);
    
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to create order']);
}
?>