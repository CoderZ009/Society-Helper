<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_GET['order_id'])) {
    echo json_encode(['success' => false, 'error' => 'Order ID required']);
    exit();
}

$order_id = $_GET['order_id'];

// Get current partner location for the order
$stmt = $pdo->prepare("
    SELECT dp.current_lat, dp.current_lng, o.status,
           dp.name as partner_name
    FROM orders o 
    JOIN delivery_partners dp ON o.delivery_partner_id = dp.id 
    WHERE o.id = ?
");
$stmt->execute([$order_id]);
$result = $stmt->fetch();

if ($result) {
    // Calculate ETA based on distance and average speed
    $stmt2 = $pdo->prepare("SELECT delivery_lat, delivery_lng FROM orders WHERE id = ?");
    $stmt2->execute([$order_id]);
    $order = $stmt2->fetch();
    
    if ($order && $result['current_lat'] && $result['current_lng']) {
        // Calculate distance to delivery location
        $distance = calculateDistance(
            $result['current_lat'], $result['current_lng'],
            $order['delivery_lat'], $order['delivery_lng']
        );
        
        // Estimate time (25 km/h average speed)
        $eta = max(5, round(($distance / 25) * 60));
        
        echo json_encode([
            'success' => true,
            'lat' => $result['current_lat'],
            'lng' => $result['current_lng'],
            'status' => $result['status'],
            'partner_name' => $result['partner_name'],
            'eta' => $eta
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'lat' => $result['current_lat'],
            'lng' => $result['current_lng'],
            'status' => $result['status'],
            'partner_name' => $result['partner_name']
        ]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Order not found']);
}

function calculateDistance($lat1, $lng1, $lat2, $lng2) {
    $earth_radius = 6371;
    
    $lat1_rad = deg2rad($lat1);
    $lng1_rad = deg2rad($lng1);
    $lat2_rad = deg2rad($lat2);
    $lng2_rad = deg2rad($lng2);
    
    $delta_lat = $lat2_rad - $lat1_rad;
    $delta_lng = $lng2_rad - $lng1_rad;
    
    $a = sin($delta_lat/2) * sin($delta_lat/2) + cos($lat1_rad) * cos($lat2_rad) * sin($delta_lng/2) * sin($delta_lng/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earth_radius * $c;
}
?>