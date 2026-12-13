<?php
function autoAssignOrder($order_id) {
    global $pdo;
    
    // Get order details
    $order = $pdo->prepare("SELECT * FROM orders WHERE id = ?")->execute([$order_id]);
    $order = $pdo->fetch();
    
    // Find best delivery partners using delivery circle
    $partners = $pdo->prepare("
        SELECT dp.*, 
        (6371 * acos(cos(radians(?)) * cos(radians(dp.center_lat)) * cos(radians(dp.center_lng) - radians(?)) + sin(radians(?)) * sin(radians(dp.center_lat)))) AS distance_to_center,
        (6371 * acos(cos(radians(?)) * cos(radians(dp.current_lat)) * cos(radians(dp.current_lng) - radians(?)) + sin(radians(?)) * sin(radians(dp.current_lat)))) AS current_distance,
        COALESCE(AVG(r.rating), 5) as avg_rating,
        COUNT(active_orders.id) as current_load
        FROM delivery_partners dp
        LEFT JOIN ratings r ON dp.id = r.partner_id
        LEFT JOIN orders active_orders ON dp.id = active_orders.delivery_partner_id AND active_orders.status IN ('accepted', 'picked_up')
        WHERE dp.wallet_balance >= 200 
        AND dp.is_available = 1 
        AND dp.is_verified = 1
        AND dp.center_lat IS NOT NULL
        AND dp.center_lng IS NOT NULL
        GROUP BY dp.id
        HAVING distance_to_center <= dp.delivery_radius
        ORDER BY (COALESCE(current_distance, distance_to_center) * 0.4 + (5 - avg_rating) * 0.3 + current_load * 0.3) ASC
        LIMIT 3
    ");
    
    $partners->execute([
        $order['pickup_lat'], $order['pickup_lng'], $order['pickup_lat'],
        $order['pickup_lat'], $order['pickup_lng'], $order['pickup_lat']
    ]);
    
    $available_partners = $partners->fetchAll();
    
    if (!empty($available_partners)) {
        // Auto-assign to best partner
        $best_partner = $available_partners[0];
        $pdo->prepare("UPDATE orders SET delivery_partner_id = ?, status = 'auto_assigned' WHERE id = ?")
            ->execute([$best_partner['id'], $order_id]);
        
        // Send notification (implement push notification)
        return $best_partner['id'];
    }
    
    return false;
}
?>