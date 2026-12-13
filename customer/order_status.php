<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['customer_id']) || !isset($_GET['id'])) {
    header('Location: login.php');
    exit();
}

$order_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT o.*, dp.name as partner_name, dp.phone as partner_phone, dp.current_lat, dp.current_lng FROM orders o LEFT JOIN delivery_partners dp ON o.delivery_partner_id = dp.id WHERE o.id = ? AND o.customer_id = ?");
$stmt->execute([$order_id, $_SESSION['customer_id']]);
$order = $stmt->fetch();

// Get tracking history
$track_stmt = $pdo->prepare("SELECT * FROM order_tracking WHERE order_id = ? ORDER BY created_at DESC");
$track_stmt->execute([$order_id]);
$tracking = $track_stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Order Status - QuickDelivery</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <meta http-equiv="refresh" content="30">
</head>
<body>
    <header>
        <nav>
            <h1><a href="../index.php">QuickDelivery</a></h1>
            <div><a href="dashboard.php">Dashboard</a></div>
        </nav>
    </header>

    <main style="padding: 2rem; max-width: 800px; margin: 0 auto;">
        <h2>Order #<?php echo $order['id']; ?></h2>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin: 2rem 0;">
            <div style="border: 1px solid #ddd; padding: 1rem; border-radius: 8px;">
                <h3>Order Details</h3>
                <p><strong>Status:</strong> <span style="color: #3498db;"><?php echo ucfirst($order['status']); ?></span></p>
                <p><strong>Payment:</strong> <span style="color: <?php echo $order['payment_status'] == 'paid' ? '#27ae60' : '#e74c3c'; ?>"><?php echo ucfirst($order['payment_status']); ?></span></p>
                <p><strong>Fee:</strong> ₹<?php echo $order['delivery_fee']; ?></p>
                <p><strong>Item:</strong> <?php echo htmlspecialchars($order['item_description']); ?></p>
            </div>
            
            <div style="border: 1px solid #ddd; padding: 1rem; border-radius: 8px;">
                <h3>Delivery Partner</h3>
                <?php if ($order['partner_name']): ?>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($order['partner_name']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['partner_phone']); ?></p>
                    <button onclick="callPartner('<?php echo $order['partner_phone']; ?>')" class="btn-primary">Call Partner</button>
                <?php else: ?>
                    <p>Waiting for partner assignment...</p>
                <?php endif; ?>
            </div>
        </div>

        <div style="border: 1px solid #ddd; padding: 1rem; border-radius: 8px;">
            <h3>Live Tracking</h3>
            <div id="map" style="height: 300px; margin: 1rem 0;"></div>
        </div>

        <div style="border: 1px solid #ddd; padding: 1rem; border-radius: 8px; margin-top: 2rem;">
            <h3>Order History</h3>
            <?php foreach ($tracking as $track): ?>
                <div style="border-left: 3px solid #3498db; padding-left: 1rem; margin: 1rem 0;">
                    <p><strong><?php echo ucfirst(str_replace('_', ' ', $track['status'])); ?></strong></p>
                    <p><?php echo htmlspecialchars($track['message']); ?></p>
                    <small><?php echo $track['created_at']; ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="../maps/replace-google-maps.js"></script>
    <script>
        function initMap() {
            const map = new google.maps.Map(document.getElementById('map'), {
                zoom: 13,
                center: {lat: <?php echo $order['pickup_lat']; ?>, lng: <?php echo $order['pickup_lng']; ?>}
            });
            
            new google.maps.Marker({
                position: {lat: <?php echo $order['pickup_lat']; ?>, lng: <?php echo $order['pickup_lng']; ?>},
                map: map,
                title: 'Pickup Location',
                icon: 'http://maps.google.com/mapfiles/ms/icons/green-dot.png'
            });
            
            new google.maps.Marker({
                position: {lat: <?php echo $order['delivery_lat']; ?>, lng: <?php echo $order['delivery_lng']; ?>},
                map: map,
                title: 'Delivery Location',
                icon: 'http://maps.google.com/mapfiles/ms/icons/red-dot.png'
            });
            
            <?php if ($order['current_lat'] && $order['current_lng']): ?>
            // Delivery partner location
            new google.maps.Marker({
                position: {lat: <?php echo $order['current_lat']; ?>, lng: <?php echo $order['current_lng']; ?>},
                map: map,
                title: 'Delivery Partner Location',
                icon: 'http://maps.google.com/mapfiles/ms/icons/blue-dot.png'
            });
            <?php endif; ?>
        }
        
        function callPartner(phone) {
            window.open('tel:' + phone);
        }
        
        window.onload = initMap;
    </script>
</body>
</html>