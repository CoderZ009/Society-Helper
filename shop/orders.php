<?php
session_start();
if (!isset($_SESSION['shop_id'])) header('Location: login.php');
require_once '../config/database.php';

$shop_id = $_SESSION['shop_id'];

// Get orders
try {
    $stmt = $pdo->prepare("
        SELECT o.*, c.name as customer_name, c.house_number, dp.name as partner_name 
        FROM orders o 
        JOIN customers c ON o.customer_id = c.id 
        LEFT JOIN delivery_partners dp ON o.delivery_partner_id = dp.id 
        WHERE o.shop_id = ? 
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$shop_id]);
    $orders = $stmt->fetchAll();
} catch (Exception $e) {
    $orders = [];
    $db_error = "Unable to load orders: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head><title>Shop Orders</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
<style>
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
</style></head>
<body>
<nav>
<h1>Shop Orders</h1>
<a href="dashboard.php">Dashboard</a>
<a href="logout.php">Logout</a>
</nav>
<div class="container">
    <h2>Order Management</h2>
    
    <div class="tabs">
        <div class="tab active" onclick="switchTab('urgent')">🚨 Urgent Orders</div>
        <div class="tab" onclick="switchTab('bulk')">📦 Bulk Orders</div>
        <div class="tab" onclick="switchTab('history')">📋 History</div>
    </div>

    <div id="bulk-filters" class="time-filter" style="display: none;">
        <h4 style="color: #333; margin-bottom: 10px;">Filter by Time Slot:</h4>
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
    
    <?php if (isset($db_error)): ?>
        <div class="error"><?= $db_error ?></div>
    <?php elseif (empty($orders)): ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <h3>📋 No Orders Found</h3>
            <p>You haven't received any orders yet. Orders will appear here when customers place them!</p>
        </div>
    <?php else: ?>
        <table>
            <tr><th>Order #</th><th>Customer</th><th>House</th><th>Amount</th><th>Delivery</th><th>Status</th><th>Date</th><th>Partner</th><th>Actions</th></tr>
            <?php foreach ($orders as $order): ?>
            <tr class="order-row" 
                data-urgent="<?= $order['is_urgent'] ? '1' : '0' ?>" 
                data-timeslot="<?= $order['time_slot'] ?: 'none' ?>"
                data-status="<?= $order['status'] ?>">
                <td>#<?= $order['id'] ?></td>
                <td><?= htmlspecialchars($order['customer_name']) ?></td>
                <td><?= htmlspecialchars($order['house_number']) ?></td>
                <td>₹<?= number_format($order['total_amount'], 2) ?></td>
                <td>
                <?php if ($order['is_urgent']): ?>
                <span class="urgent-badge">🚨 URGENT</span>
                <?php elseif ($order['time_slot']): ?>
                <span class="time-badge"><?= strtoupper(str_replace('-', '-', $order['time_slot'])) ?></span>
                <?php else: ?>
                <span style="color: #666;">Regular</span>
                <?php endif; ?>
                </td>
                <td><?= ucfirst($order['status']) ?></td>
                <td><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
                <td><?= $order['partner_name'] ? htmlspecialchars($order['partner_name']) : 'Not assigned' ?></td>
                <td>
                    <a href="view_order_items.php?order_id=<?= $order['id'] ?>" 
                       style="background: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px;">
                       📦 View Items
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<script>
let currentTab = 'urgent';
let currentTimeSlot = 'all';

function switchTab(tab) {
    currentTab = tab;
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    event.target.classList.add('active');
    
    const bulkFilters = document.getElementById('bulk-filters');
    if (tab === 'bulk') {
        bulkFilters.style.display = 'block';
    } else {
        bulkFilters.style.display = 'none';
    }
    
    filterOrders();
}

function filterTimeSlot(slot) {
    currentTimeSlot = slot;
    document.querySelectorAll('.time-slot-btn').forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    filterOrders();
}

function filterOrders() {
    const orders = document.querySelectorAll('.order-row');
    
    orders.forEach(order => {
        const isUrgent = order.dataset.urgent === '1';
        const timeSlot = order.dataset.timeslot;
        const status = order.dataset.status;
        
        let show = false;
        
        if (currentTab === 'urgent') {
            show = isUrgent && status !== 'delivered';
        } else if (currentTab === 'bulk') {
            show = !isUrgent && status !== 'delivered';
            if (show && currentTimeSlot !== 'all') {
                show = timeSlot === currentTimeSlot;
            }
        } else if (currentTab === 'history') {
            show = status === 'delivered';
        }
        
        order.style.display = show ? 'table-row' : 'none';
    });
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    filterOrders();
});
</script>
</body>
</html>