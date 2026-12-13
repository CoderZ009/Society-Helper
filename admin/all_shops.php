<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Get all shops with society information and business statistics
$stmt = $pdo->prepare("
    SELECT sh.*, s.name as society_name, sc.name as category_name,
           COUNT(DISTINCT p.id) as total_products,
           COUNT(DISTINCT o.id) as total_orders,
           COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.id END) as completed_orders,
           COALESCE(SUM(CASE WHEN o.status = 'delivered' THEN o.order_amount END), 0) as total_revenue
    FROM shops sh
    LEFT JOIN societies s ON sh.society_id = s.id
    LEFT JOIN shop_categories sc ON sh.category_id = sc.id
    LEFT JOIN products p ON sh.id = p.shop_id AND p.is_active = 1
    LEFT JOIN orders o ON sh.id = o.shop_id
    GROUP BY sh.id
    ORDER BY sh.created_at DESC
");
$stmt->execute();
$shops = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>All Shops - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= time() ?>">
</head>
<body>
<nav>
    <h1><a href="dashboard.php">🏢 Project Admin</a></h1>
    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="societies.php">Societies</a>
        <a href="all_customers.php">Customers</a>
        <a href="all_partners.php">Partners</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>🏪 All Shops Management</h2>
        <p>Manage all shops/vendors across all societies</p>
    </div>

    <div class="shops-grid">
        <?php foreach ($shops as $shop): ?>
        <div class="shop-card">
            <div class="shop-header">
                <h4><?= htmlspecialchars($shop['name']) ?></h4>
                <span class="status-badge <?= $shop['is_active'] ? 'status-delivered' : 'status-cancelled' ?>">
                    <?= $shop['is_active'] ? 'Active' : 'Inactive' ?>
                </span>
            </div>
            
            <div class="shop-info">
                <p><strong>👤 Owner:</strong> <?= htmlspecialchars($shop['owner_name']) ?></p>
                <p><strong>📧 Email:</strong> <?= htmlspecialchars($shop['email']) ?></p>
                <p><strong>📞 Phone:</strong> <?= htmlspecialchars($shop['phone']) ?></p>
                <p><strong>🏢 Society:</strong> <?= htmlspecialchars($shop['society_name']) ?></p>
                <p><strong>🏷️ Category:</strong> <?= htmlspecialchars($shop['category_name'] ?: 'Not Set') ?></p>
                <p><strong>📍 Address:</strong> <?= htmlspecialchars($shop['shop_address']) ?></p>
                <p><strong>📅 Joined:</strong> <?= date('M d, Y', strtotime($shop['created_at'])) ?></p>
            </div>

            <div class="shop-stats">
                <div class="stat">
                    <span class="stat-value"><?= $shop['total_products'] ?></span>
                    <span class="stat-label">📦 Products</span>
                </div>
                <div class="stat">
                    <span class="stat-value"><?= $shop['total_orders'] ?></span>
                    <span class="stat-label">📋 Total Orders</span>
                </div>
                <div class="stat">
                    <span class="stat-value"><?= $shop['completed_orders'] ?></span>
                    <span class="stat-label">✅ Completed</span>
                </div>
                <div class="stat">
                    <span class="stat-value">₹<?= number_format($shop['total_revenue'], 2) ?></span>
                    <span class="stat-label">💰 Revenue</span>
                </div>
            </div>

            <div class="shop-actions">
                <a href="shop_products.php?shop_id=<?= $shop['id'] ?>" class="btn-small">View Products</a>
                <a href="shop_orders.php?shop_id=<?= $shop['id'] ?>" class="btn-small">View Orders</a>
                <a href="shop_details.php?id=<?= $shop['id'] ?>" class="btn-small">View Details</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
.shops-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 1.5rem;
}

.shop-card {
    background: white;
    border-radius: 10px;
    padding: 1.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-left: 4px solid #43e97b;
}

.shop-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    border-bottom: 1px solid #eee;
    padding-bottom: 0.5rem;
}

.shop-info p {
    margin: 0.5rem 0;
    font-size: 0.9rem;
}

.shop-stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
    margin: 1rem 0;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.stat {
    text-align: center;
}

.stat-value {
    display: block;
    font-size: 1.2rem;
    font-weight: bold;
    color: #43e97b;
}

.stat-label {
    font-size: 0.8rem;
    color: #666;
}

.shop-actions {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}
</style>
</body>
</html>