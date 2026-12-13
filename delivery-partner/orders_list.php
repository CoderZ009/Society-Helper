<?php
session_start();
if (!isset($_SESSION['partner_id'])) {
    header('Location: login.php');
    exit();
}
require_once '../config/database.php';

$partner_id = $_SESSION['partner_id'];

// Get all orders for this partner (pending + assigned)
$stmt = $pdo->prepare("
    SELECT o.*, 
           c.name as customer_name, c.house_number, c.house_lat, c.house_lng, c.phone,
           s.name as shop_name, s.shop_address, s.shop_lat, s.shop_lng
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    LEFT JOIN shops s ON o.shop_id = s.id
    WHERE (o.delivery_partner_id = ? OR (o.status = 'pending' AND o.delivery_partner_id IS NULL))
    AND o.status IN ('pending', 'confirmed', 'picked_up')
    ORDER BY 
        CASE WHEN o.delivery_partner_id = ? THEN 0 ELSE 1 END,
        o.created_at DESC
");
$stmt->execute([$partner_id, $partner_id]);
$orders = $stmt->fetchAll();

// Get cancelled orders
$stmt = $pdo->prepare("
    SELECT o.*, 
           c.name as customer_name, c.house_number, c.house_lat, c.house_lng, c.phone,
           s.name as shop_name, s.shop_address, s.shop_lat, s.shop_lng
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    LEFT JOIN shops s ON o.shop_id = s.id
    WHERE o.status = 'cancelled'
    ORDER BY o.created_at DESC
");
$stmt->execute();
$cancelled_orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Available Orders - Delivery Partner</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <style>
        .orders-container { max-width: 900px; margin: 0 auto; padding: 15px;     }
        .order-card { background: white; border-radius: 8px; padding: 20px; margin: 15px 0; box-shadow: 0 2px 8px rgba(0,0,0,0.1); border-left: 4px solid #3498db; }
        .order-card.assigned { border-left-color: #27ae60; }
        .order-card.urgent { border-left-color: #e74c3c; }
        .order-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .order-status { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d4edda; color: #155724; }
        .status-picked-up { background: #cce5ff; color: #004085; }
        .status-in-transit { background: #e2e3e5; color: #383d41; }
        .route-info { display: grid; grid-template-columns: 1fr auto 1fr; gap: 15px; align-items: center; margin: 15px 0; }
        .location-box { padding: 10px; border-radius: 6px; text-align: center; }
        .pickup-box { background: #e3f2fd; border: 1px solid #2196f3; }
        .delivery-box { background: #ffebee; border: 1px solid #f44336; }
        .route-arrow { font-size: 20px; color: #666; }
        .action-buttons { display: flex; gap: 10px; margin-top: 15px; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; text-decoration: none; display: inline-block; font-weight: bold; }
        .btn-accept { background: #27ae60; color: white; }
        .btn-details { background: #3498db; color: white; }
        .btn-navigate { background: #f39c12; color: white; }
        .distance-badge { background: #e8f5e8; padding: 4px 8px; border-radius: 12px; font-size: 12px; }
        .earnings { background: #d4edda; padding: 8px; border-radius: 4px; margin: 10px 0; }
        .tabs { display: flex; background: #f8f9fa; border-radius: 8px; margin-bottom: 20px; }
        .tab { flex: 1; padding: 15px; text-align: center; cursor: pointer; border-radius: 8px; font-weight: bold; transition: all 0.3s; }
        .tab.active { background: #007bff; color: white; }
        .tab:not(.active) { color: #666; }
        .tab:not(.active):hover { background: #e9ecef; }
        .time-filter { background: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .time-slots { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
        .time-slot-btn { padding: 8px 12px; border: 2px solid #007bff; border-radius: 6px; background: #f8f9fa; color: #007bff; cursor: pointer; font-size: 12px; }
        .time-slot-btn.active { background: #007bff; color: white; }
        .urgent-badge { background: #dc3545; color: white; padding: 2px 6px; border-radius: 3px; font-size: 0.8em; }
        .time-badge { background: #17a2b8; color: white; padding: 2px 6px; border-radius: 3px; font-size: 0.8em; }
    </style>
</head>
<body>
    <header>
        <nav>
            <h1>📋 Available Orders</h1>
            <div>
                <a href="dashboard.php">Dashboard</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <main class="orders-container">
        <?php if (isset($_SESSION['success'])): ?>
            <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <?= htmlspecialchars($_SESSION['success']) ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <?= htmlspecialchars($_SESSION['error']) ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <h3 style="color:#333 !important;">🚚 Available Orders</h3>
            <p style="color:#333 !important;">View order details and manage your deliveries!</p>
        </div>

        <div class="tabs">
            <div class="tab active" onclick="switchTab('urgent')">🚨 Urgent Orders</div>
            <div class="tab" onclick="switchTab('bulk')">📦 Bulk Orders</div>
            <div class="tab" onclick="switchTab('cancelled')">❌ Cancelled Orders</div>
        </div>

        <div id="bulk-filters" class="time-filter" style="display: none;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <h4 style="color: #333; margin: 0;">Filter by Time Slot:</h4>
                <a href="bulk_orders_list.php" class="btn btn-details" style="font-size: 12px; padding: 6px 12px;">📋 View List</a>
            </div>
            <div class="time-slots">
                <div class="time-slot-btn active" onclick="filterTimeSlot('all')">All</div>
                <div class="time-slot-btn" onclick="filterTimeSlot('8am-10am')">8AM-10AM</div>
                <div class="time-slot-btn" onclick="filterTimeSlot('10am-12pm')">10AM-12PM</div>
                <div class="time-slot-btn" onclick="filterTimeSlot('12pm-2pm')">12PM-2PM</div>
                <div class="time-slot-btn" onclick="filterTimeSlot('2pm-4pm')">2PM-4PM</div>
                <div class="time-slot-btn" onclick="filterTimeSlot('4pm-6pm')">4PM-6PM</div>
                <div class="time-slot-btn" onclick="filterTimeSlot('6pm-8pm')">6PM-8PM</div>
                <div class="time-slot-btn" onclick="filterTimeSlot('8pm-10pm')">8PM-10PM</div>
            </div>
        </div>


        <div id="cancelled-orders" style="display: none;">
            <?php if (empty($cancelled_orders)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <h3>📭 No Cancelled Orders</h3>
                    <p>No orders have been cancelled recently.</p>
                </div>
            <?php else: ?>
                <?php foreach ($cancelled_orders as $order): ?>
                    <div class="order-card" style="border-left-color: #dc3545; opacity: 0.8;">
                        <div class="order-header">
                            <h3 style="color:#333 !important;">
                                Order #<?= $order['id'] ?>
                                <?php if ($order['is_urgent']): ?>
                                    <span class="urgent-badge">🚨 URGENT</span>
                                <?php elseif ($order['time_slot']): ?>
                                    <span class="time-badge"><?= strtoupper(str_replace('-', '-', $order['time_slot'])) ?></span>
                                <?php endif; ?>
                            </h3>
                            <span class="order-status" style="background: #f8d7da; color: #721c24;">❌ Cancelled</span>
                        </div>

                        <div class="route-info">
                            <div class="location-box pickup-box">
                                <div style="font-weight: bold; color: #1976d2;">🏪 PICKUP</div>
                                <div style="color:#333 !important;"><?= htmlspecialchars($order['shop_name']) ?></div>
                                <div style="font-size: 12px; color: #666;"><?= htmlspecialchars(substr($order['shop_address'], 0, 30)) ?>...</div>
                            </div>
                            
                            <div class="route-arrow">➡️</div>
                            
                            <div class="location-box delivery-box">
                                <div style="font-weight: bold; color: #d32f2f;">🏠 DELIVER</div>
                                <div><?= htmlspecialchars($order['customer_name']) ?></div>
                                <div style="font-size: 12px; color: #666;">House <?= htmlspecialchars($order['house_number']) ?></div>
                            </div>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; margin: 15px 0;">
                            <div style="color:#333 !important;">
                                <strong>📦 Item:</strong> <?= htmlspecialchars(substr($order['item_description'], 0, 40)) ?>...
                            </div>
                        </div>

                        <div class="earnings" style="color:#333 !important; background: #f8d7da;">
                            💰 <strong>Amount: ₹<?= $order['order_amount'] ?></strong> (Cancelled)
                        </div>

                        <div style="font-size: 12px; color: #666; margin-top: 10px;">
                            📅 Order placed: <?= date('M j, Y H:i', strtotime($order['created_at'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if (empty($orders)): ?>
            <div id="active-orders" style="text-align: center; padding: 40px; color: #666;">
                <h3>📭 No Orders Available</h3>
                <p>Check back later for new delivery opportunities!</p>
                <a href="dashboard.php" class="btn btn-details">Go to Dashboard</a>
            </div>
        <?php else: ?>
            <div id="active-orders">
                <?php foreach ($orders as $order): ?>
                    <div class="order-card <?= $order['delivery_partner_id'] == $partner_id ? 'assigned' : '' ?>" 
                         data-urgent="<?= $order['is_urgent'] ? '1' : '0' ?>" 
                         data-timeslot="<?= $order['time_slot'] ?: 'none' ?>">
                        <div class="order-header">
                            <h3 style="color:#333 !important;">
                                Order #<?= $order['id'] ?>
                                <?php if ($order['is_urgent']): ?>
                                    <span class="urgent-badge">🚨 URGENT</span>
                                <?php elseif ($order['time_slot']): ?>
                                    <span class="time-badge"><?= strtoupper(str_replace('-', '-', $order['time_slot'])) ?></span>
                                <?php endif; ?>
                            </h3>
                            <span class="order-status status-<?= str_replace('_', '-', $order['status']) ?>">
                                <?= ucfirst(str_replace('_', ' ', $order['status'])) ?>
                            </span>
                        </div>

                        <div class="route-info">
                            <div class="location-box pickup-box">
                                <div style="font-weight: bold; color: #1976d2;">🏪 PICKUP</div>
                                <div style="color:#333 !important;"><?= htmlspecialchars($order['shop_name']) ?></div>
                                <div style="font-size: 12px; color: #666;"><?= htmlspecialchars(substr($order['shop_address'], 0, 30)) ?>...</div>
                            </div>
                            
                            <div class="route-arrow">➡️</div>
                            
                            <div class="location-box delivery-box">
                                <div style="font-weight: bold; color: #d32f2f;">🏠 DELIVER</div>
                                <div><?= htmlspecialchars($order['customer_name']) ?></div>
                                <div style="font-size: 12px; color: #666;">House <?= htmlspecialchars($order['house_number']) ?></div>
                            </div>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; margin: 15px 0;">
                            <div  style="color:#333 !important;">
                                <strong>📦 Item:</strong> <?= htmlspecialchars(substr($order['item_description'], 0, 40)) ?>...
                            </div>
                            <?php if ($order['distance_km']): ?>
                                <span class="distance-badge">📍 <?= number_format($order['distance_km'], 1) ?> km away</span>
                            <?php endif; ?>
                        </div>

                        <div class="earnings"  style="color:#333 !important;">
                            💰 <strong>Amount: ₹<?= $order['order_amount'] ?></strong>
                        </div>

                        <div class="action-buttons">
                            <a href="order_details.php?id=<?= $order['id'] ?>" class="btn btn-details">📋 View Details</a>
                            <?php if ($order['status'] == 'pending' || $order['status'] == 'confirmed'): ?>
                                <a href="mark_picked.php?id=<?= $order['id'] ?>" class="btn btn-accept">✅ Mark Picked</a>
                            <?php elseif ($order['status'] == 'picked_up'): ?>
                                <a href="mark_delivered.php?id=<?= $order['id'] ?>" class="btn btn-navigate">🏠 Mark Delivered</a>
                            <?php endif; ?>
                        </div>

                        <div style="font-size: 12px; color: #666; margin-top: 10px;">
                            📅 Order placed: <?= date('M j, Y H:i', strtotime($order['created_at'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>


    </main>

    <script>
        let currentTab = 'urgent';
        let currentTimeSlot = 'all';

        function switchTab(tab) {
            currentTab = tab;
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            event.target.classList.add('active');
            
            const bulkFilters = document.getElementById('bulk-filters');
            const activeOrders = document.getElementById('active-orders');
            const cancelledOrders = document.getElementById('cancelled-orders');
            
            if (tab === 'bulk') {
                bulkFilters.style.display = 'block';
                activeOrders.style.display = 'block';
                cancelledOrders.style.display = 'none';
            } else if (tab === 'cancelled') {
                bulkFilters.style.display = 'none';
                activeOrders.style.display = 'none';
                cancelledOrders.style.display = 'block';
            } else {
                bulkFilters.style.display = 'none';
                activeOrders.style.display = 'block';
                cancelledOrders.style.display = 'none';
            }
            
            if (tab !== 'cancelled') {
                filterOrders();
            }
        }

        function filterTimeSlot(slot) {
            currentTimeSlot = slot;
            document.querySelectorAll('.time-slot-btn').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            filterOrders();
        }

        function filterOrders() {
            const orders = document.querySelectorAll('.order-card');
            
            orders.forEach(order => {
                const isUrgent = order.dataset.urgent === '1';
                const timeSlot = order.dataset.timeslot;
                
                let show = false;
                
                if (currentTab === 'urgent') {
                    show = isUrgent;
                } else if (currentTab === 'bulk') {
                    show = !isUrgent;
                    if (show && currentTimeSlot !== 'all') {
                        show = timeSlot === currentTimeSlot;
                    }
                }
                
                order.style.display = show ? 'block' : 'none';
            });
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            filterOrders();
        });

        // Auto-refresh page every 2 minutes for new orders
        setTimeout(() => window.location.reload(), 120000);
    </script>
</body>
</html>