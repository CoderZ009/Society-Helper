<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['customer_id']) || !isset($_GET['id'])) {
    header('Location: login.php');
    exit();
}

$order_id = $_GET['id'];
$customer_id = $_SESSION['customer_id'];

// Get order details with partner info
$stmt = $pdo->prepare("
    SELECT o.*, dp.name as partner_name, dp.phone as partner_phone, 
           dp.current_lat, dp.current_lng, dp.vehicle_type
    FROM orders o 
    LEFT JOIN delivery_partners dp ON o.delivery_partner_id = dp.id 
    WHERE o.id = ? AND o.customer_id = ?
");
$stmt->execute([$order_id, $customer_id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Track Order #<?php echo $order['id']; ?> - QuickDelivery</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <style>
        .tracking-container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .status-bar { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .map-container { height: 400px; border-radius: 8px; overflow: hidden; margin: 20px 0; }
        .order-info { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .partner-info { background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 15px 0; }
        .status-active { color: #27ae60; font-weight: bold; }
        .refresh-btn { background: #3498db; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
    </style>
</head>
<body>
    <header>
        <nav>
            <h1><a href="../index.php">QuickDelivery</a></h1>
            <div>
                <a href="dashboard.php">Dashboard</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <main class="tracking-container">
        <h2>🚚 Track Order #<?php echo $order['id']; ?></h2>
        
        <div class="status-bar">
            <h3>Order Status: <span class="status-active"><?php echo ucfirst($order['status']); ?></span></h3>
            <p>📦 Item: <?php echo htmlspecialchars($order['item_description']); ?></p>
            <p>💰 Delivery Fee: ₹<?php echo $order['delivery_fee']; ?></p>
            
            <?php if ($order['payment_method'] == 'online' && $order['status'] == 'picked_up' && $order['payment_status'] != 'paid'): ?>
                <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 8px; margin: 15px 0;">
                    <h4 style="color: #856404; margin: 0 0 10px 0;">💳 Payment Required</h4>
                    <p style="margin: 0 0 15px 0;">Your order has been picked up. Please complete payment to proceed with delivery.</p>
                    <p><strong>Total Amount:</strong> ₹<?php echo $order['order_amount'] + $order['delivery_fee']; ?> (Order: ₹<?php echo $order['order_amount']; ?> + Delivery: ₹<?php echo $order['delivery_fee']; ?>)</p>
                    <a href="payment.php?order_id=<?php echo $order['id']; ?>" style="background: #27ae60; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;">💳 Pay Now</a>
                </div>
            <?php elseif ($order['payment_method'] == 'online' && $order['payment_status'] == 'paid'): ?>
                <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 8px; margin: 15px 0;">
                    <p style="color: #155724; margin: 0;">✅ Payment completed. Your order is ready for delivery!</p>
                </div>
            <?php elseif ($order['payment_method'] == 'cod'): ?>
                <div style="background: #e2e3e5; border: 1px solid #d6d8db; padding: 15px; border-radius: 8px; margin: 15px 0;">
                    <p style="color: #383d41; margin: 0;">💵 Cash on Delivery - Pay ₹<?php echo $order['order_amount'] + $order['delivery_fee']; ?> to delivery partner</p>
                </div>
            <?php endif; ?>
            
            <button class="refresh-btn" onclick="refreshTracking()">🔄 Refresh Location</button>
        </div>

        <?php if ($order['delivery_partner_id']): ?>
        <div class="partner-info">
            <h4>🏍️ Your Delivery Partner</h4>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($order['partner_name']); ?></p>
            <p><strong>Vehicle:</strong> <?php echo htmlspecialchars($order['vehicle_type']); ?></p>
            <p><strong>Phone:</strong> <a href="tel:<?php echo $order['partner_phone']; ?>"><?php echo $order['partner_phone']; ?></a></p>
        </div>
        <?php endif; ?>

        <div id="map" class="map-container"></div>

        <div class="order-info">
            <h4>📍 Delivery Details</h4>
            <p><strong>Pickup:</strong> <?php echo htmlspecialchars($order['pickup_location']); ?></p>
            <p><strong>Delivery:</strong> <?php echo htmlspecialchars($order['delivery_location']); ?></p>
            <p><strong>Order Time:</strong> <?php echo $order['created_at']; ?></p>
        </div>
    </main>

    <script>
        let map, partnerMarker, pickupMarker, deliveryMarker;
        const orderId = <?php echo $order['id']; ?>;
        
        function initMap() {
            // Initialize map centered on pickup location
            map = new google.maps.Map(document.getElementById('map'), {
                zoom: 13,
                center: { lat: <?php echo $order['pickup_lat']; ?>, lng: <?php echo $order['pickup_lng']; ?> }
            });

            // Add pickup marker
            pickupMarker = new google.maps.Marker({
                position: { lat: <?php echo $order['pickup_lat']; ?>, lng: <?php echo $order['pickup_lng']; ?> },
                map: map,
                title: 'Pickup Location',
                icon: 'http://maps.google.com/mapfiles/ms/icons/green-dot.png'
            });

            // Add delivery marker
            deliveryMarker = new google.maps.Marker({
                position: { lat: <?php echo $order['delivery_lat']; ?>, lng: <?php echo $order['delivery_lng']; ?> },
                map: map,
                title: 'Delivery Location',
                icon: 'http://maps.google.com/mapfiles/ms/icons/red-dot.png'
            });

            <?php if ($order['current_lat'] && $order['current_lng']): ?>
            // Add partner location marker
            partnerMarker = new google.maps.Marker({
                position: { lat: <?php echo $order['current_lat']; ?>, lng: <?php echo $order['current_lng']; ?> },
                map: map,
                title: 'Delivery Partner Location',
                icon: 'http://maps.google.com/mapfiles/ms/icons/blue-dot.png'
            });
            <?php endif; ?>

            // Auto-refresh partner location every 30 seconds
            setInterval(refreshTracking, 30000);
        }

        function refreshTracking() {
            fetch(`get_partner_location.php?order_id=${orderId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.lat && data.lng) {
                        const newPosition = { lat: parseFloat(data.lat), lng: parseFloat(data.lng) };
                        
                        if (partnerMarker) {
                            partnerMarker.setPosition(newPosition);
                        } else {
                            partnerMarker = new google.maps.Marker({
                                position: newPosition,
                                map: map,
                                title: 'Delivery Partner Location',
                                icon: 'http://maps.google.com/mapfiles/ms/icons/blue-dot.png'
                            });
                        }
                        
                        // Update ETA if provided
                        if (data.eta) {
                            document.querySelector('.status-bar h3').innerHTML = 
                                `Order Status: <span class="status-active"><?php echo ucfirst($order['status']); ?></span> | ETA: ${data.eta} mins`;
                        }
                    }
                })
                .catch(error => console.log('Tracking update failed:', error));
        }
    </script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="../maps/replace-google-maps.js"></script>
</body>
</html>