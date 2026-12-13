<?php
function calculateDeliveryFee($distance, $time_of_day = null, $weather = 'normal') {
    $per_km = 40; // 40 rupees per km as requested
    $distance_fee = $distance * $per_km;
    return max(40, round($distance_fee)); // Minimum 40 rupees
}

function calculateEstimatedDeliveryTime($distance, $partner_speed = 25) {
    // Average delivery partner speed: 25 km/h
    // Add 5 minutes for pickup time
    $travel_time_hours = $distance / $partner_speed;
    $travel_time_minutes = $travel_time_hours * 60;
    $total_time = $travel_time_minutes + 5; // 5 minutes pickup time
    
    return max(10, round($total_time)); // Minimum 10 minutes
}

function calculateDistance($lat1, $lng1, $lat2, $lng2) {
    $earth_radius = 6371; // Earth's radius in kilometers
    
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