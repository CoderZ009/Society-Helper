<?php
session_start();
if (!isset($_SESSION['partner_id'])) header('Location: login.php');
require_once '../config/database.php';

$partner_id = $_SESSION['partner_id'];
$order_id = $_GET['id'];

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, 
           c.name as customer_name, c.house_number, c.house_lat, c.house_lng, c.phone,
           s.name as shop_name, s.shop_address, s.shop_lat, s.shop_lng, s.phone as shop_phone
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    LEFT JOIN shops s ON o.shop_id = s.id
    WHERE o.id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: orders_list.php');
    exit;
}

// Get order items
$stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate final prices for items
$total_final_price = 0;
for ($i = 0; $i < count($order_items); $i++) {
    $order_items[$i]['final_price'] = calculateItemFinalPrice($pdo, $order, $order_items[$i]);
    $total_final_price += $order_items[$i]['final_price'];
}

// Function to calculate final price for individual items
function calculateItemFinalPrice($pdo, $order, $item) {
    // Only calculate for non-urgent orders with time slots
    if ($order['is_urgent'] || !$order['time_slot']) {
        return $item['total_price'];
    }
    
    try {
        // Get all confirmed bulk orders for this product in the same time slot
        $stmt = $pdo->prepare("
            SELECT SUM(oi.quantity) as total_quantity
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE oi.product_id = ? 
            AND o.time_slot = ? 
            AND o.status = 'confirmed'
            AND DATE(o.created_at) = DATE(?)
        ");
        $stmt->execute([$item['product_id'], $order['time_slot'], $order['created_at']]);
        $bulk_data = $stmt->fetch();
        $total_quantity = $bulk_data['total_quantity'] ?? $item['quantity'];
        
        // Round to nearest multiple of 5 (special case for 1-2)
        if ($total_quantity <= 2) {
            $rounded_quantity = 1;
        } else {
            $rounded_quantity = round($total_quantity / 5) * 5;
        }
        
        // Find bulk price for this rounded quantity
        $stmt = $pdo->prepare("
            SELECT price FROM product_bulk_pricing 
            WHERE product_id = ? AND quantity_multiplier = ?
        ");
        $stmt->execute([$item['product_id'], $rounded_quantity]);
        $bulk_price = $stmt->fetch();
        
        if ($bulk_price && $rounded_quantity >= 5) {
            // Use bulk price multiplied by this order's quantity
            return $bulk_price['price'] * $item['quantity'];
        }
        
        return $item['total_price'];
        
    } catch (Exception $e) {
        return $item['total_price'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Order Details - Delivery Partner</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        .order-details { max-width: 800px; margin: 0 auto; padding: 20px; }
        .detail-card { background: white; padding: 20px; margin: 15px 0; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .map-container { height: 400px; border-radius: 8px; overflow: hidden; }
        .status-badge { padding: 5px 15px; border-radius: 20px; font-weight: bold; display: inline-block; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d4edda; color: #155724; }
        .status-picked-up { background: #cce5ff; color: #004085; }
        .action-btn { padding: 12px 24px; margin: 10px 5px; border: none; border-radius: 5px; font-weight: bold; text-decoration: none; display: inline-block; }
        .btn-pick { background: #28a745; color: white; }
        .btn-deliver { background: #007bff; color: white; }
        .contact-info { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    </style>
</head>
<body>
<nav>
    <h1>Order #<?= $order['id'] ?> Details</h1>
    <a href="orders_list.php">← Back to Orders</a>
    <a href="logout.php">Logout</a>
</nav>

<div class="order-details">
    <!-- Order Status -->
    <div class="detail-card" style="color:#333 !important;">
        <h2>📋 Order Status</h2>
        <span class="status-badge status-<?= str_replace('_', '-', $order['status']) ?>">
            <?= ucfirst(str_replace('_', ' ', $order['status'])) ?>
        </span>
        <p><strong>Order Date:</strong> <?= date('M j, Y H:i', strtotime($order['created_at'])) ?></p>
        <p><strong>Total Amount:</strong> ₹<?= number_format($order['total_amount'], 2) ?></p>
    </div>

    <!-- Contact Information -->
    <div class="detail-card" style="color:#333 !important;">
        <h2>📞 Contact Information</h2>
        <div class="contact-info">
            <div>
                <h3>🏪 Shop Details</h3>
                <p><strong>Name:</strong> <?= htmlspecialchars($order['shop_name']) ?></p>
                <p><strong>Address:</strong> <?= htmlspecialchars($order['shop_address']) ?></p>
                <?php if ($order['shop_phone']): ?>
                    <p><strong>Phone:</strong> <a href="tel:<?= $order['shop_phone'] ?>"><?= $order['shop_phone'] ?></a></p>
                <?php endif; ?>
            </div>
            <div>
                <h3>🏠 Customer Details</h3>
                <p><strong>Name:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
                <p><strong>House:</strong> <?= htmlspecialchars($order['house_number']) ?></p>
                <p><strong>Phone:</strong> <a href="tel:<?= $order['phone'] ?>"><?= $order['phone'] ?></a></p>
            </div>
        </div>
    </div>

    <!-- Order Items -->
    <div class="detail-card" style="color:#333 !important;">
        <h2>📦 Order Items</h2>
        <?php if (!empty($order_items)): ?>
            <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th style="padding: 10px; text-align: left; border-bottom: 2px solid #dee2e6;">Product</th>
                        <th style="padding: 10px; text-align: left; border-bottom: 2px solid #dee2e6;">Rate</th>
                        <th style="padding: 10px; text-align: left; border-bottom: 2px solid #dee2e6;">Quantity</th>
                        <th style="padding: 10px; text-align: left; border-bottom: 2px solid #dee2e6;">Total</th>
                        <th style="padding: 10px; text-align: left; border-bottom: 2px solid #dee2e6;">Final Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order_items as $item): ?>
                    <tr>
                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;"><?= htmlspecialchars($item['product_name']) ?></td>
                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;">₹<?= number_format($item['product_price'], 2) ?></td>
                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;"><?= $item['quantity'] ?></td>
                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;">₹<?= number_format($item['total_price'], 2) ?></td>
                        <td style="padding: 10px; border-bottom: 1px solid #dee2e6;">
                            <?php if ($item['final_price'] != $item['total_price']): ?>
                                <span style="color: #28a745; font-weight: bold;">₹<?= number_format($item['final_price'], 2) ?></span>
                                <small style="color: #28a745; display: block;">💰 Bulk Discount!</small>
                            <?php else: ?>
                                <span style="color: #666;">₹<?= number_format($item['final_price'], 2) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background: #f8f9fa; font-weight: bold;">
                        <td colspan="4" style="padding: 10px; border-top: 2px solid #dee2e6; text-align: right;">Total Final Price:</td>
                        <td style="padding: 10px; border-top: 2px solid #dee2e6;">
                            <?php if ($total_final_price != $order['total_amount']): ?>
                                <span style="color: #28a745; font-weight: bold;">₹<?= number_format($total_final_price, 2) ?></span>
                                <small style="color: #28a745; display: block;">💰 Total Savings: ₹<?= number_format($order['total_amount'] - $total_final_price, 2) ?></small>
                            <?php else: ?>
                                <span>₹<?= number_format($total_final_price, 2) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tfoot>
                </tbody>
            </table>
        <?php else: ?>
            <p style="background: #f8f9fa; padding: 15px; border-radius: 5px;">
                <?= htmlspecialchars($order['item_description']) ?>
            </p>
        <?php endif; ?>
        <p style="margin-top: 15px;"><strong>Delivery Location:</strong> <?= htmlspecialchars($order['delivery_location']) ?></p>
    </div>

    <!-- Navigation Map -->
    <div class="detail-card" style="color:#333 !important;">
        <h2>🗺️ Navigation Map</h2>
        <div id="statusText" style="background: #e3f2fd; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
            📍 Loading map...
        </div>
        <div id="map" class="map-container"></div>
    </div>

    <!-- Action Buttons -->
    <div class="detail-card" style="text-align: center;">
        <?php if ($order['status'] == 'pending' || $order['status'] == 'confirmed'): ?>
            <a href="mark_picked.php?id=<?= $order['id'] ?>" class="action-btn btn-pick">
                ✅ Mark as Picked Up
            </a>
        <?php elseif ($order['status'] == 'picked_up'): ?>
            <a href="mark_delivered.php?id=<?= $order['id'] ?>" class="action-btn btn-deliver">
                🏠 Mark as Delivered
            </a>
        <?php endif; ?>
        <a href="orders_list.php" class="action-btn" style="background: #6c757d; color: white;">
            ← Back to Orders
        </a>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    let map, riderMarker, destinationMarker;
    const order = <?= json_encode($order) ?>;
    
    // Initialize map
    function initMap() {
        map = L.map('map');
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
        getCurrentLocation();
    }
    
    function updateMap(riderLat, riderLng) {
        // Set map view to rider's actual location first
        map.setView([riderLat, riderLng], 15);
        
        // Add rider marker
        if (riderMarker) map.removeLayer(riderMarker);
        riderMarker = L.marker([riderLat, riderLng], {
            icon: L.divIcon({
                html: '🚚',
                iconSize: [30, 30],
                className: 'rider-marker'
            })
        }).addTo(map).bindPopup('Your Current Location');
        
        let destLat, destLng, destName, statusText, destIcon;
        
        if (order.status === 'pending' || order.status === 'confirmed') {
            // Navigate to shop
            destLat = order.shop_lat || 28.4595;
            destLng = order.shop_lng || 77.0266;
            destName = order.shop_name;
            statusText = `🏪 Navigate to ${destName} for pickup`;
            destIcon = '🏪';
        } else if (order.status === 'picked_up') {
            // Navigate to customer
            destLat = order.house_lat || 28.4595;
            destLng = order.house_lng || 77.0266;
            destName = `House ${order.house_number}`;
            statusText = `🏠 Deliver to ${order.customer_name} at ${destName}`;
            destIcon = '🏠';
        }
        
        // Add destination marker
        if (destinationMarker) map.removeLayer(destinationMarker);
        destinationMarker = L.marker([destLat, destLng], {
            icon: L.divIcon({
                html: destIcon,
                iconSize: [30, 30],
                className: 'dest-marker'
            })
        }).addTo(map).bindPopup(destName);
        
        // Draw route line
        L.polyline([[riderLat, riderLng], [destLat, destLng]], {
            color: '#007bff',
            weight: 3,
            dashArray: '5, 10'
        }).addTo(map);
        
        // Update status text
        document.getElementById('statusText').innerHTML = statusText;
        
        // Fit map to show both markers
        map.fitBounds([[riderLat, riderLng], [destLat, destLng]], {padding: [20, 20]});
    }
    
    function getCurrentLocation() {
        if (navigator.geolocation) {
            document.getElementById('statusText').innerHTML = '📍 Getting your current location...';
            navigator.geolocation.getCurrentPosition(
                position => {
                    updateMap(position.coords.latitude, position.coords.longitude);
                    // Update location in database
                    fetch('update_location.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: `lat=${position.coords.latitude}&lng=${position.coords.longitude}`
                    });
                },
                error => {
                    console.error('Location error:', error);
                    let errorMsg = '⚠️ Location access denied. Please allow location access.';
                    document.getElementById('statusText').innerHTML = errorMsg + 
                        '<br><button onclick="getCurrentLocation()" style="margin-top:10px; padding:5px 10px; background:#007bff; color:white; border:none; border-radius:3px;">Try Again</button>';
                    // Don't show map if location fails
                    document.getElementById('map').innerHTML = '<div style="display:flex; align-items:center; justify-content:center; height:400px; background:#f8f9fa; color:#666;">📍 Location required for navigation</div>';
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 }
            );
        } else {
            document.getElementById('statusText').innerHTML = '⚠️ GPS not supported by browser';
            updateMap(28.4595, 77.0266);
        }
    }
    
    // Initialize when page loads
    document.addEventListener('DOMContentLoaded', function() {
        initMap();
        getCurrentLocation();
        
        // Update location every 10 seconds for real-time tracking
        setInterval(getCurrentLocation, 10000);
    });
</script>
</body>
</html>