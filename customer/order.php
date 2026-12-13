<?php
session_start();
require_once '../config/database.php';

// Get user's society info if logged in
$user_society = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("
        SELECT u.*, s.name as society_name, s.lat as society_lat, s.lng as society_lng, s.address as society_address
        FROM users u 
        JOIN societies s ON u.society_id = s.id 
        WHERE u.id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user_society = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Place Order - QuickDeliver</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="container">
        <h1>Place Your Order</h1>
        
        <?php if ($user_society): ?>
            <div class="user-info">
                <h3>📍 Your Location</h3>
                <p><strong>Society:</strong> <?php echo $user_society['society_name']; ?></p>
                <p><strong>House:</strong> <?php echo $user_society['house_number']; ?>
                <?php if ($user_society['tower_block']): ?>, <?php echo $user_society['tower_block']; ?><?php endif; ?>
                <?php if ($user_society['floor_number']): ?>, Floor <?php echo $user_society['floor_number']; ?><?php endif; ?>
                </p>
                <p><strong>Address:</strong> <?php echo $user_society['society_address']; ?></p>
            </div>
        <?php endif; ?>
        
        <div class="order-form">
            <div class="pickup-section">
                <h3>🏪 Pickup Location</h3>
                <div id="map" style="height: 300px; margin: 10px 0;"></div>
                <input type="text" id="pickupAddress" placeholder="Click on map to select pickup location" readonly>
                <input type="hidden" id="pickupLat">
                <input type="hidden" id="pickupLng">
                <button id="detectLocation" class="btn-secondary">Use My Current Location</button>
            </div>

            <div class="item-section">
                <h3>📦 What do you need?</h3>
                <textarea id="itemDescription" placeholder="Describe what you need to be picked up and delivered to your society..." rows="4" required></textarea>
                <input type="number" id="estimatedCost" placeholder="Estimated item cost (₹)" min="0" step="0.01">
            </div>

            <div class="order-summary" id="orderSummary" style="display: none;">
                <h3>Order Summary</h3>
                <p><strong>Distance:</strong> <span id="distance"></span> km</p>
                <p><strong>Delivery Fee:</strong> ₹<span id="deliveryFee"></span></p>
                <p><strong>Item Cost:</strong> ₹<span id="itemCost"></span></p>
                <p><strong>Total:</strong> ₹<span id="totalCost"></span></p>
            </div>

            <?php if (!$user_society): ?>
                <div class="login-prompt">
                    <p>Please <a href="login.php">login</a> or <a href="register.php">register</a> to place an order</p>
                </div>
            <?php else: ?>
                <button id="placeOrder" class="btn-primary" disabled>Place Order</button>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const userSociety = <?php echo $user_society ? json_encode($user_society) : 'null'; ?>;
    </script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="../maps/replace-google-maps.js"></script>
    <script src="../assets/js/society-order.js"></script>
</body>
</html>