<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$society_id = $_GET['id'] ?? 0;

// Get society details with comprehensive statistics
$stmt = $pdo->prepare("
    SELECT s.*, 
           COUNT(DISTINCT c.id) as customer_count,
           COUNT(DISTINCT dp.id) as partner_count,
           COUNT(DISTINCT sh.id) as shop_count,
           COUNT(DISTINCT o.id) as order_count,
           COUNT(DISTINCT comp.id) as complaint_count,
           COALESCE(SUM(CASE WHEN o.status = 'delivered' THEN o.total_amount END), 0) as total_revenue
    FROM societies s
    LEFT JOIN customers c ON s.id = c.society_id
    LEFT JOIN delivery_partners dp ON s.id = dp.society_id
    LEFT JOIN shops sh ON s.id = sh.society_id
    LEFT JOIN orders o ON c.id = o.customer_id
    LEFT JOIN complaints comp ON s.id = comp.society_id
    WHERE s.id = ?
    GROUP BY s.id
");
$stmt->execute([$society_id]);
$society = $stmt->fetch();

if (!$society) {
    header('Location: societies.php');
    exit();
}

// Get recent customers
$stmt = $pdo->prepare("SELECT * FROM customers WHERE society_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$society_id]);
$recent_customers = $stmt->fetchAll();

// Get recent partners
$stmt = $pdo->prepare("SELECT * FROM delivery_partners WHERE society_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$society_id]);
$recent_partners = $stmt->fetchAll();

// Get recent shops
$stmt = $pdo->prepare("SELECT * FROM shops WHERE society_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$society_id]);
$recent_shops = $stmt->fetchAll();

// Get recent orders
$stmt = $pdo->prepare("
    SELECT o.*, c.name as customer_name 
    FROM orders o 
    LEFT JOIN customers c ON o.customer_id = c.id 
    WHERE c.society_id = ? 
    ORDER BY o.created_at DESC 
    LIMIT 10
");
$stmt->execute([$society_id]);
$recent_orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title><?= htmlspecialchars($society['name']) ?> - Society Details</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= time() ?>">
</head>
<body>
<nav>
    <h1><a href="dashboard.php">🏢 Project Admin</a></h1>
    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="societies.php">All Societies</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>🏢 <?= htmlspecialchars($society['name']) ?></h2>
        <p>Detailed view of society information and statistics</p>
    </div>

    <!-- Society Information -->
    <div class="society-overview">
        <div class="society-basic-info">
            <h3>📋 Basic Information</h3>
            <div class="info-grid">
                <div><strong>📍 Address:</strong> <?= htmlspecialchars($society['address']) ?></div>
                <div><strong>🏙️ City:</strong> <?= htmlspecialchars($society['city']) ?></div>
                <div><strong>🗺️ State:</strong> <?= htmlspecialchars($society['state']) ?></div>
                <div><strong>📮 Pincode:</strong> <?= htmlspecialchars($society['pincode']) ?></div>
                <div><strong>👤 Contact Person:</strong> <?= htmlspecialchars($society['contact_person']) ?></div>
                <div><strong>📞 Phone:</strong> <?= htmlspecialchars($society['contact_phone']) ?></div>
                <div><strong>✉️ Email:</strong> <?= htmlspecialchars($society['contact_email']) ?></div>
                <div><strong>🏠 Total Houses:</strong> <?= $society['total_houses'] ?></div>
                <div><strong>📅 Created:</strong> <?= date('M d, Y', strtotime($society['created_at'])) ?></div>
                <div><strong>📊 Status:</strong> 
                    <span class="status-badge <?= $society['is_active'] ? 'status-delivered' : 'status-cancelled' ?>">
                        <?= $society['is_active'] ? 'Active' : 'Inactive' ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="society-stats-overview">
            <h3>📊 Statistics Overview</h3>
            <div class="stats-grid">
                <div class="stat-card customers">
                    <h4><?= $society['customer_count'] ?></h4>
                    <p>👥 Customers</p>
                </div>
                <div class="stat-card partners">
                    <h4><?= $society['partner_count'] ?></h4>
                    <p>🏍️ Partners</p>
                </div>
                <div class="stat-card shops">
                    <h4><?= $society['shop_count'] ?></h4>
                    <p>🏪 Shops</p>
                </div>
                <div class="stat-card orders">
                    <h4><?= $society['order_count'] ?></h4>
                    <p>📦 Orders</p>
                </div>
                <div class="stat-card complaints">
                    <h4><?= $society['complaint_count'] ?></h4>
                    <p>📞 Complaints</p>
                </div>
                <div class="stat-card revenue">
                    <h4>₹<?= number_format($society['total_revenue'], 2) ?></h4>
                    <p>💰 Revenue</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="recent-activities">
        <div class="activity-section">
            <h3>👥 Recent Customers</h3>
            <div class="activity-list">
                <?php foreach ($recent_customers as $customer): ?>
                <div class="activity-item">
                    <strong><?= htmlspecialchars($customer['name']) ?></strong>
                    <span><?= htmlspecialchars($customer['email']) ?></span>
                    <small>House: <?= htmlspecialchars($customer['house_number']) ?></small>
                </div>
                <?php endforeach; ?>
            </div>
            <a href="society_customers.php?society_id=<?= $society_id ?>" class="btn-primary">View All Customers</a>
        </div>

        <div class="activity-section">
            <h3>🏍️ Recent Partners</h3>
            <div class="activity-list">
                <?php foreach ($recent_partners as $partner): ?>
                <div class="activity-item">
                    <strong><?= htmlspecialchars($partner['name']) ?></strong>
                    <span><?= htmlspecialchars($partner['phone']) ?></span>
                    <small>Rating: <?= $partner['rating'] ?>/5</small>
                </div>
                <?php endforeach; ?>
            </div>
            <a href="society_partners.php?society_id=<?= $society_id ?>" class="btn-primary">View All Partners</a>
        </div>

        <div class="activity-section">
            <h3>🏪 Recent Shops</h3>
            <div class="activity-list">
                <?php foreach ($recent_shops as $shop): ?>
                <div class="activity-item">
                    <strong><?= htmlspecialchars($shop['name']) ?></strong>
                    <span><?= htmlspecialchars($shop['owner_name']) ?></span>
                    <small><?= htmlspecialchars($shop['phone']) ?></small>
                </div>
                <?php endforeach; ?>
            </div>
            <a href="society_shops.php?society_id=<?= $society_id ?>" class="btn-primary">View All Shops</a>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="recent-orders">
        <h3>📦 Recent Orders</h3>
        <div class="orders-table">
            <?php foreach ($recent_orders as $order): ?>
            <div class="order-row">
                <div>
                    <strong>Order #<?= $order['id'] ?></strong>
                    <span class="status-badge status-<?= $order['status'] ?>"><?= ucfirst($order['status']) ?></span>
                </div>
                <div>
                    <span><?= htmlspecialchars($order['customer_name']) ?></span>
                    <small>₹<?= $order['total_amount'] ?> | <?= date('M d, Y', strtotime($order['created_at'])) ?></small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
.society-overview {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 2rem;
    margin-bottom: 2rem;
}

.society-basic-info, .society-stats-overview {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}

.info-grid div {
    padding: 0.5rem 0;
    border-bottom: 1px solid #eee;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
    margin-top: 1rem;
}

.recent-activities {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 2rem;
    margin-bottom: 2rem;
}

.activity-section {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.activity-list {
    margin: 1rem 0;
}

.activity-item {
    padding: 0.75rem 0;
    border-bottom: 1px solid #eee;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.activity-item strong {
    color: #333;
}

.activity-item span {
    color: #666;
    font-size: 0.9rem;
}

.activity-item small {
    color: #999;
    font-size: 0.8rem;
}

.recent-orders {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.orders-table {
    margin-top: 1rem;
}

.order-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 0;
    border-bottom: 1px solid #eee;
}

.order-row div {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}
</style>
</body>
</html>