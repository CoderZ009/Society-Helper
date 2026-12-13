<?php
session_start();
if (!isset($_SESSION['partner_id'])) {
    header('Location: login.php');
    exit();
}
require_once '../config/database.php';

$order_id = $_GET['order_id'];
$destination = $_GET['destination']; // 'pickup' or 'delivery'
$partner_id = $_SESSION['partner_id'];

// Get order and location details
$stmt = $pdo->prepare("
    SELECT o.*, 
           c.name as customer_name, c.phone as customer_phone, c.house_lat as delivery_lat, c.house_lng as delivery_lng,
           s.name as shop_name, s.phone as shop_phone, s.shop_address,
           s.shop_lat as pickup_lat, s.shop_lng as pickup_lng
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    LEFT JOIN shops s ON o.shop_id = s.id
    WHERE o.id = ? AND o.delivery_partner_id = ?
");
$stmt->execute([$order_id, $partner_id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: dashboard.php');
    exit();
}

$target_lat = $destination == 'pickup' ? $order['pickup_lat'] : $order['delivery_lat'];
$target_lng = $destination == 'pickup' ? $order['pickup_lng'] : $order['delivery_lng'];
$target_name = $destination == 'pickup' ? $order['shop_name'] : $order['customer_name'];
$target_address = $destination == 'pickup' ? $order['shop_address'] : $order['delivery_location'];
$target_phone = $destination == 'pickup' ? $order['shop_phone'] : $order['customer_phone'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Navigate to <?= ucfirst($destination) ?> - Order #<?= $order['id'] ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <style>
        .nav-container { max-width: 800px; margin: 0 auto; padding: 15px; }
        .destination-info { background: white; border-radius: 8px; padding: 20px; margin: 15px 0; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .pickup-info { border-left: 4px solid #3498db; }
        .delivery-info { border-left: 4px solid #e74c3c; }
        .map-container { height: 500px; border-radius: 8px; overflow: hidden; margin: 20px 0; }
        .navigation-controls { background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 15px 0; }
        .quick-actions { display: flex; gap: 10px; flex-wrap: wrap; margin: 15px 0; }
        .action-btn { padding: 10px 20px; border: none; border-radius: 6px; text-decoration: none; display: inline-block; font-weight: bold; }
        .btn-call { background: #27ae60; color: white; }
        .btn-maps { background: #3498db; color: white; }
        .btn-arrived { background: #f39c12; color: white; }
        .distance-info { background: #e8f5e8; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .current-location { background: #fff3cd; padding: 10px; border-radius: 4px; margin: 10px 0; }
    </style>
</head>
<body>
    <header>
        <nav>
            <h1>🧭 Navigate to <?= ucfirst($destination) ?></h1>
            <div>
                <a href="order_details.php?id=<?= $order['id'] ?>">← Back to Order</a>
                <a href="dashboard.php">Dashboard</a>
            </div>
        </nav>
    </header>

    <main class="nav-container">
        <!-- Destination Info -->
        <div class="destination-info <?= $destination ?>-info">
            <h3><?= $destination == 'pickup' ? '🏪 PICKUP LOCATION' : '🏠 DELIVERY LOCATION' ?></h3>
            <h4><?= htmlspecialchars($target_name) ?></h4>
            <p><strong>Address:</strong> <?= htmlspecialchars($target_address) ?></p>
            <p><strong>Phone:</strong> <a href="tel:<?= $target_phone ?>"><?= $target_phone ?></a></p>
            
            <div class="distance-info" id="distance-info">
                📍 Calculating distance from your location...
            </div>
            
            <div class="current-location" id="current-location">
                📍 Getting your current location...
            </div>
        </div>

        <!-- Navigation Map -->
        <div id="map" class="map-container"></div>

        <!-- Navigation Controls -->
        <div class="navigation-controls">
            <h4>🎯 Navigation Options</h4>
            <div class="quick-actions">
                <a href="tel:<?= $target_phone ?>" class="action-btn btn-call">📞 Call <?= $destination == 'pickup' ? 'Shop' : 'Customer' ?></a>
                <a href="https://www.google.com/maps/dir/?api=1&destination=<?= $target_lat ?>,<?= $target_lng ?>" 
                   class="action-btn btn-maps" target="_blank">🗺️ Open in Google Maps</a>
                <button onclick="markArrived()" class="action-btn btn-arrived">✅ Mark as Arrived</button>
            </div>
            
            <div style="margin-top: 15px;">
                <button onclick="updateMyLocation()" style="padding: 8px 16px; background: #6c757d; color: white; border: none; border-radius: 4px;">
                    🔄 Update My Location
                </button>
                <button onclick="centerOnDestination()" style="padding: 8px 16px; background: #17a2b8; color: white; border: none; border-radius: 4px; margin-left: 10px;">
                    🎯 Center on Destination
                </button>
            </div>
        </div>

        <!-- Order Status Update -->
        <?php if ($destination == 'pickup' && $order['status'] == 'confirmed'): ?>
            <div style="background: #d4edda; padding: 15px; border-radius: 8px; margin: 15px 0;">
                <p>📦 <strong>Ready to pickup?</strong> Update status when you collect the item.</p>
                <a href="update_order_status.php?order_id=<?= $order['id'] ?>&status=picked_up" 
                   style="background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;">
                   ✅ Mark as Picked Up
                </a>
            </div>
        <?php elseif ($destination == 'delivery' && $order['status'] == 'in_transit'): ?>
            <div style="background: #d4edda; padding: 15px; border-radius: 8px; margin: 15px 0;">
                <p>🏠 <strong>Ready to deliver?</strong> Update status when you complete delivery.</p>
                <a href="update_order_status.php?order_id=<?= $order['id'] ?>&status=delivered" 
                   style="background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;">
                   ✅ Mark as Delivered
                </a>
            </div>
        <?php endif; ?>
    </main>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        let map, currentLocationMarker, destinationMarker, routeLine;
        const destinationLocation = [<?= $target_lat ?>, <?= $target_lng ?>];
        let currentLocation = null;
        
        function initMap() {
            map = L.map('map').setView(destinationLocation, 15);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
            
            // Destination marker
            const destinationIcon = L.divIcon({
                html: '<div style="background:<?= $destination == "pickup" ? "#3498db" : "#e74c3c" ?>;width:30px;height:30px;border-radius:50%;border:3px solid white;box-shadow:0 2px 5px rgba(0,0,0,0.3);display:flex;align-items:center;justify-content:center;color:white;font-weight:bold;"><?= $destination == "pickup" ? "P" : "D" ?></div>',
                iconSize: [30, 30],
                className: 'custom-marker'
            });
            
            destinationMarker = L.marker(destinationLocation, {icon: destinationIcon})
                .addTo(map)
                .bindPopup('<b><?= $destination == "pickup" ? "🏪 Pickup" : "🏠 Delivery" ?></b><br><?= htmlspecialchars($target_name) ?>');
            
            // Get current location
            updateMyLocation();
            
            // Auto-update location every 30 seconds
            setInterval(updateMyLocation, 30000);
        }
        
        function updateMyLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    currentLocation = [position.coords.latitude, position.coords.longitude];
                    
                    // Update current location marker
                    if (currentLocationMarker) {
                        map.removeLayer(currentLocationMarker);
                    }
                    
                    const currentIcon = L.divIcon({
                        html: '<div style="background:#27ae60;width:20px;height:20px;border-radius:50%;border:2px solid white;box-shadow:0 2px 5px rgba(0,0,0,0.3);"></div>',
                        iconSize: [20, 20],
                        className: 'custom-marker'
                    });
                    
                    currentLocationMarker = L.marker(currentLocation, {icon: currentIcon})
                        .addTo(map)
                        .bindPopup('<b>📍 Your Location</b>');
                    
                    // Draw route line
                    if (routeLine) {
                        map.removeLayer(routeLine);
                    }
                    
                    routeLine = L.polyline([currentLocation, destinationLocation], {
                        color: '#f39c12',
                        weight: 4,
                        opacity: 0.7,
                        dashArray: '10, 10'
                    }).addTo(map);
                    
                    // Calculate and display distance
                    const distance = calculateDistance(currentLocation, destinationLocation);
                    const eta = Math.round(distance * 3); // Rough ETA calculation
                    
                    document.getElementById('distance-info').innerHTML = 
                        `📍 Distance: ${distance.toFixed(1)} km | ETA: ${eta} minutes`;
                    
                    document.getElementById('current-location').innerHTML = 
                        `📍 Your location updated: ${new Date().toLocaleTimeString()}`;
                    
                    // Fit map to show both locations
                    const group = new L.featureGroup([currentLocationMarker, destinationMarker]);
                    map.fitBounds(group.getBounds().pad(0.1));
                    
                    // Update location in database
                    fetch('update_location.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: `lat=${currentLocation[0]}&lng=${currentLocation[1]}`
                    });
                    
                }, function(error) {
                    document.getElementById('current-location').innerHTML = 
                        '❌ Unable to get your location. Please enable GPS.';
                });
            }
        }
        
        function calculateDistance(pos1, pos2) {
            const R = 6371; // Earth's radius in km
            const dLat = (pos2[0] - pos1[0]) * Math.PI / 180;
            const dLon = (pos2[1] - pos1[1]) * Math.PI / 180;
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                      Math.cos(pos1[0] * Math.PI / 180) * Math.cos(pos2[0] * Math.PI / 180) *
                      Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            return R * c;
        }
        
        function centerOnDestination() {
            map.setView(destinationLocation, 16);
        }
        
        function markArrived() {
            if (confirm('Mark as arrived at <?= $destination ?> location?')) {
                // You can add arrival tracking logic here
                alert('✅ Marked as arrived! Don\'t forget to update order status.');
            }
        }
        
        window.onload = initMap;
    </script>
</body>
</html>