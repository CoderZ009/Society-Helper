<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php');
    exit();
}

$customer_id = $_SESSION['customer_id'];

// Get all orders for this customer
$stmt = $pdo->prepare("
    SELECT o.*, dp.name as partner_name, dp.phone as partner_phone, dp.vehicle_type,
           wt.amount as partner_earning
    FROM orders o 
    LEFT JOIN delivery_partners dp ON o.delivery_partner_id = dp.id 
    LEFT JOIN wallet_transactions wt ON o.id = wt.order_id AND wt.transaction_type = 'credit'
    WHERE o.customer_id = ? 
    ORDER BY o.created_at DESC
");
$stmt->execute([$customer_id]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Order History - QuickDelivery</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <style>
        .history-container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        .order-card { background: white; border: 1px solid #ddd; border-radius: 10px; padding: 20px; margin: 15px 0; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .order-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px; }
        .order-status { padding: 5px 15px; border-radius: 20px; color: white; font-size: 12px; font-weight: bold; }
        .status-delivered { background: #27ae60; }
        .status-cancelled { background: #e74c3c; }
        .status-pending { background: #f39c12; }
        .status-picked_up { background: #3498db; }
        .order-details { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .detail-section { background: #f8f9fa; padding: 15px; border-radius: 8px; }
        .amount-section { background: #e8f5e8; padding: 15px; border-radius: 8px; margin-top: 15px; }
        .location-btn { background: #3498db; color: white; padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; }
        .no-orders { text-align: center; padding: 50px; color: #7f8c8d; }
    </style>
</head>
<body>
    <header>
        <nav>
            <h1><a href="../index.php">QuickDelivery</a></h1>
            <div>
                <a href="dashboard.php">Dashboard</a>
                <a href="order.php">New Order</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <main class="history-container">
        <h2>📋 My Order History</h2>
        
        <?php if (empty($orders)): ?>
            <div class="no-orders">
                <h3>No orders yet</h3>
                <p>You haven't placed any orders yet.</p>
                <a href="order.php" class="btn-primary">Place Your First Order</a>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <h3>Order #<?php echo $order['id']; ?></h3>
                            <p style="color: #7f8c8d; margin: 0;"><?php echo date('M d, Y - h:i A', strtotime($order['created_at'])); ?></p>
                        </div>
                        <span class="order-status status-<?php echo $order['status']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                        </span>
                    </div>

                    <div class="order-details">
                        <div class="detail-section">
                            <h4>📦 Order Details</h4>
                            <p><strong>Item:</strong> <?php echo htmlspecialchars($order['item_description']); ?></p>
                            <p><strong>Distance:</strong> <?php echo $order['distance']; ?> km</p>
                            <p><strong>Estimated Time:</strong> <?php echo $order['estimated_delivery_time']; ?> minutes</p>
                        </div>

                        <div class="detail-section">
                            <h4>🚚 Delivery Partner</h4>
                            <?php if ($order['partner_name']): ?>
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($order['partner_name']); ?></p>
                                <p><strong>Vehicle:</strong> <?php echo ucfirst($order['vehicle_type']); ?></p>
                                <p><strong>Phone:</strong> <?php echo $order['partner_phone']; ?></p>
                            <?php else: ?>
                                <p style="color: #7f8c8d;">Not assigned yet</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="detail-section" style="margin-top: 15px;">
                        <h4>📍 Locations</h4>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div style="flex: 1;">
                                <p><strong>Pickup:</strong> <?php echo htmlspecialchars($order['pickup_location']); ?></p>
                                <p><strong>Delivery:</strong> <?php echo htmlspecialchars($order['delivery_location']); ?></p>
                            </div>
                            <div>
                                <button class="location-btn" onclick="openLocation(<?php echo $order['pickup_lat']; ?>, <?php echo $order['pickup_lng']; ?>)">📍 Pickup</button>
                                <button class="location-btn" onclick="openLocation(<?php echo $order['delivery_lat']; ?>, <?php echo $order['delivery_lng']; ?>)">🏠 Delivery</button>
                            </div>
                        </div>
                    </div>

                    <div class="amount-section">
                        <h4>💰 Payment Details</h4>
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                            <div>
                                <p><strong>Order Amount:</strong> ₹<?php echo number_format($order['order_amount'], 2); ?></p>
                                <p><strong>Delivery Fee:</strong> ₹<?php echo number_format($order['delivery_fee'], 2); ?></p>
                            </div>
                            <div>
                                <p><strong>Total Paid:</strong> ₹<?php echo number_format($order['order_amount'] + $order['delivery_fee'], 2); ?></p>
                                <p><strong>Payment Mode:</strong> <?php echo ucfirst($order['payment_method']); ?></p>
                            </div>
                            <div>
                                <p><strong>Payment Status:</strong> 
                                    <span style="color: <?php echo $order['payment_status'] == 'paid' ? '#27ae60' : '#e74c3c'; ?>">
                                        <?php echo ucfirst($order['payment_status']); ?>
                                    </span>
                                </p>
                                <?php if ($order['payment_id']): ?>
                                    <p><strong>Payment ID:</strong> <?php echo $order['payment_id']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($order['status'] == 'delivered' || $order['status'] == 'picked_up'): ?>
                        <div style="margin-top: 15px; text-align: right;">
                            <a href="track_order.php?id=<?php echo $order['id']; ?>" class="btn-primary">View Details</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <script>
        function openLocation(lat, lng) {
            const url = `https://www.google.com/maps?q=${lat},${lng}&z=15`;
            window.open(url, '_blank');
        }
    </script>
</body>
</html>