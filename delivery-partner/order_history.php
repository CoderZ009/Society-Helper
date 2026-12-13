<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['partner_id'])) {
    header('Location: login.php');
    exit();
}

$partner_id = $_SESSION['partner_id'];

// Get all orders for this delivery partner with ratings
$stmt = $pdo->prepare("
    SELECT o.*, c.name as customer_name, c.phone as customer_phone,
           dr.rating as delivery_rating, dr.review as delivery_review
    FROM orders o 
    JOIN customers c ON o.customer_id = c.id 
    LEFT JOIN delivery_ratings dr ON o.id = dr.order_id
    WHERE o.delivery_partner_id = ? 
    ORDER BY o.created_at DESC
");
$stmt->execute([$partner_id]);
$orders = $stmt->fetchAll();

$wallet_balance = 0; // Default wallet balance
?>
<!DOCTYPE html>
<html>
<head>
    <title>Order History - Partner Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <style>
        .history-container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .wallet-info { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; text-align: center; }
        .order-card { background: white; border: 1px solid #ddd; border-radius: 10px; padding: 20px; margin: 15px 0; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .order-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px; }
        .order-status { padding: 5px 15px; border-radius: 20px; color: white; font-size: 12px; font-weight: bold; }
        .status-delivered { background: #27ae60; }
        .status-cancelled { background: #e74c3c; }
        .status-pending { background: #f39c12; }
        .status-picked_up { background: #3498db; }
        .order-details { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .detail-section { background: #f8f9fa; padding: 15px; border-radius: 8px; }
        .earning-section { background: #e8f5e8; padding: 15px; border-radius: 8px; margin-top: 15px; }
        .debit-section { background: #ffeaa7; padding: 15px; border-radius: 8px; margin-top: 15px; }
        .location-btn { background: #3498db; color: white; padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; }
        .no-orders { text-align: center; padding: 50px; color: #7f8c8d; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .stat-card { background: white; padding: 15px; border-radius: 8px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <header>
        <nav>
            <h1><a href="../index.php">QuickDelivery</a></h1>
            <div>
                <a href="dashboard.php">Dashboard</a>
                <a href="recharge.php">Recharge Wallet</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <main class="history-container">


        <?php
        // Calculate statistics
        $total_orders = count($orders);
        $completed_orders = count(array_filter($orders, function($o) { return $o['status'] == 'delivered'; }));
        $total_earnings = 0;
        $total_deductions = 0;
        ?>

        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_orders; ?></h3>
                <p>Total Orders</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $completed_orders; ?></h3>
                <p>Completed Orders</p>
            </div>
            <div class="stat-card">
                <h3>₹<?php echo number_format($total_earnings, 2); ?></h3>
                <p>Total Earnings</p>
            </div>
            <div class="stat-card">
                <h3>₹<?php echo number_format($total_deductions, 2); ?></h3>
                <p>Total Deductions</p>
            </div>
        </div>

        <h2>📋 Order History</h2>
        
        <?php if (empty($orders)): ?>
            <div class="no-orders">
                <h3>No orders yet</h3>
                <p>You haven't completed any orders yet.</p>
                <a href="dashboard.php" class="btn-primary">Go to Dashboard</a>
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
                            <p><strong>Order Amount:</strong> ₹<?php echo number_format($order['total_amount'], 2); ?></p>
                            <p><strong>Payment Method:</strong> <?php echo ucfirst($order['payment_method']); ?></p>
                        </div>

                        <div class="detail-section">
                            <h4>👤 Customer Details</h4>
                            <p><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                            <p><strong>Phone:</strong> <?php echo $order['customer_phone']; ?></p>

                            <p><strong>Payment Status:</strong> 
                                <span style="color: <?php echo $order['payment_status'] == 'paid' ? '#27ae60' : '#e74c3c'; ?>">
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </span>
                            </p>
                        </div>
                    </div>

                    <?php if ($order['delivery_address']): ?>
                    <div class="detail-section" style="margin-top: 15px;">
                        <h4>📍 Delivery Address</h4>
                        <p><?php echo htmlspecialchars($order['delivery_address']); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($order['delivery_rating']): ?>
                    <div class="detail-section" style="margin-top: 15px; background: #e8f5e8;">
                        <h4>⭐ Customer Rating</h4>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <span style="font-size: 1.2rem; color: #f39c12;"><?= str_repeat('★', $order['delivery_rating']) ?></span>
                                <span style="color: #666;">(<?= $order['delivery_rating'] ?>/5)</span>
                            </div>
                        </div>
                        <?php if ($order['delivery_review']): ?>
                            <p style="margin-top: 10px; font-style: italic;">"<?= htmlspecialchars($order['delivery_review']) ?>"</p>
                        <?php endif; ?>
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