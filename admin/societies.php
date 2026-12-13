<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Get all societies with detailed statistics
$stmt = $pdo->prepare("
    SELECT s.*, 
           COUNT(DISTINCT c.id) as customer_count,
           COUNT(DISTINCT dp.id) as partner_count,
           COUNT(DISTINCT sh.id) as shop_count,
           COUNT(DISTINCT o.id) as order_count,
           COUNT(DISTINCT comp.id) as complaint_count,
           COALESCE(SUM(o.total_amount), 0) as total_revenue
    FROM societies s
    LEFT JOIN customers c ON s.id = c.society_id
    LEFT JOIN delivery_partners dp ON s.id = dp.society_id
    LEFT JOIN shops sh ON s.id = sh.society_id
    LEFT JOIN orders o ON c.id = o.customer_id AND o.status = 'delivered'
    LEFT JOIN complaints comp ON s.id = comp.society_id
    GROUP BY s.id
    ORDER BY s.created_at DESC
");
$stmt->execute();
$societies = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>All Societies - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= time() ?>">
</head>
<body>
<nav>
    <h1><a href="dashboard.php">🏢 Project Admin</a></h1>
    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>🏢 All Societies Management</h2>
        <p>Manage all registered societies and their details</p>
    </div>

    <div class="societies-table">
        <?php foreach ($societies as $society): ?>
        <div class="society-detail-card">
            <div class="society-header">
                <h3><?= htmlspecialchars($society['name']) ?></h3>
                <span class="status-badge <?= $society['is_active'] ? 'status-delivered' : 'status-cancelled' ?>">
                    <?= $society['is_active'] ? 'Active' : 'Inactive' ?>
                </span>
            </div>
            
            <div class="society-info">
                <div class="info-row">
                    <strong>📍 Address:</strong> <?= htmlspecialchars($society['address']) ?>
                </div>
                <div class="info-row">
                    <strong>🏙️ City:</strong> <?= htmlspecialchars($society['city']) ?>, <?= htmlspecialchars($society['state']) ?>
                </div>
                <div class="info-row">
                    <strong>📮 Pincode:</strong> <?= htmlspecialchars($society['pincode']) ?>
                </div>
                <div class="info-row">
                    <strong>👤 Contact Person:</strong> <?= htmlspecialchars($society['contact_person']) ?>
                </div>
                <div class="info-row">
                    <strong>📞 Phone:</strong> <?= htmlspecialchars($society['contact_phone']) ?>
                </div>
                <div class="info-row">
                    <strong>✉️ Email:</strong> <?= htmlspecialchars($society['contact_email']) ?>
                </div>
                <div class="info-row">
                    <strong>🏠 Total Houses:</strong> <?= $society['total_houses'] ?>
                </div>
                <div class="info-row">
                    <strong>📅 Created:</strong> <?= date('M d, Y', strtotime($society['created_at'])) ?>
                </div>
            </div>

            <div class="society-metrics">
                <div class="metric">
                    <span class="metric-value"><?= $society['customer_count'] ?></span>
                    <span class="metric-label">👥 Customers</span>
                </div>
                <div class="metric">
                    <span class="metric-value"><?= $society['partner_count'] ?></span>
                    <span class="metric-label">🏍️ Partners</span>
                </div>
                <div class="metric">
                    <span class="metric-value"><?= $society['shop_count'] ?></span>
                    <span class="metric-label">🏪 Shops</span>
                </div>
                <div class="metric">
                    <span class="metric-value"><?= $society['order_count'] ?></span>
                    <span class="metric-label">📦 Orders</span>
                </div>
                <div class="metric">
                    <span class="metric-value"><?= $society['complaint_count'] ?></span>
                    <span class="metric-label">📞 Complaints</span>
                </div>
                <div class="metric">
                    <span class="metric-value">₹<?= number_format($society['total_revenue'], 2) ?></span>
                    <span class="metric-label">💰 Revenue</span>
                </div>
            </div>

            <div class="society-actions">
                <a href="society_details.php?id=<?= $society['id'] ?>" class="btn-primary">View Details</a>
                <a href="society_customers.php?society_id=<?= $society['id'] ?>" class="btn-secondary">View Customers</a>
                <a href="society_partners.php?society_id=<?= $society['id'] ?>" class="btn-secondary">View Partners</a>
                <a href="society_shops.php?society_id=<?= $society['id'] ?>" class="btn-secondary">View Shops</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
.society-detail-card {
    background: white;
    border-radius: 10px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-left: 4px solid #667eea;
}

.society-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    border-bottom: 1px solid #eee;
    padding-bottom: 1rem;
}

.society-info {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 0.5rem;
    margin-bottom: 1.5rem;
}

.info-row {
    padding: 0.5rem 0;
}

.society-metrics {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.metric {
    text-align: center;
}

.metric-value {
    display: block;
    font-size: 1.5rem;
    font-weight: bold;
    color: #667eea;
}

.metric-label {
    font-size: 0.85rem;
    color: #666;
}

.society-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.btn-secondary {
    padding: 0.75rem 1.5rem;
    background: #6c757d;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-size: 0.9rem;
}

.btn-secondary:hover {
    background: #5a6268;
    color: white;
}
</style>
</body>
</html>