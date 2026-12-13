<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Get all customers with society information and order statistics
$stmt = $pdo->prepare("
    SELECT c.*, s.name as society_name,
           COUNT(DISTINCT o.id) as total_orders,
           COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.id END) as completed_orders,
           COALESCE(SUM(CASE WHEN o.status = 'delivered' THEN o.total_amount END), 0) as total_spent
    FROM customers c
    LEFT JOIN societies s ON c.society_id = s.id
    LEFT JOIN orders o ON c.id = o.customer_id
    GROUP BY c.id
    ORDER BY c.created_at DESC
");
$stmt->execute();
$customers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>All Customers - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= time() ?>">
</head>
<body>
<nav>
    <h1><a href="dashboard.php">🏢 Project Admin</a></h1>
    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="societies.php">Societies</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>👥 All Customers Management</h2>
        <p>Manage all customers across all societies</p>
    </div>

    <div class="customers-grid">
        <?php foreach ($customers as $customer): ?>
        <div class="customer-card">
            <div class="customer-header">
                <h4><?= htmlspecialchars($customer['name']) ?></h4>
                <span class="status-badge <?= $customer['is_active'] ? 'status-delivered' : 'status-cancelled' ?>">
                    <?= $customer['is_active'] ? 'Active' : 'Inactive' ?>
                </span>
            </div>
            
            <div class="customer-info">
                <p><strong>📧 Email:</strong> <?= htmlspecialchars($customer['email']) ?></p>
                <p><strong>📞 Phone:</strong> <?= htmlspecialchars($customer['phone']) ?></p>
                <p><strong>🏢 Society:</strong> <?= htmlspecialchars($customer['society_name']) ?></p>
                <p><strong>🏠 House:</strong> <?= htmlspecialchars($customer['house_number']) ?></p>
                <p><strong>📅 Joined:</strong> <?= date('M d, Y', strtotime($customer['created_at'])) ?></p>
            </div>

            <div class="customer-stats">
                <div class="stat">
                    <span class="stat-value"><?= $customer['total_orders'] ?></span>
                    <span class="stat-label">📦 Total Orders</span>
                </div>
                <div class="stat">
                    <span class="stat-value"><?= $customer['completed_orders'] ?></span>
                    <span class="stat-label">✅ Completed</span>
                </div>
                <div class="stat">
                    <span class="stat-value">₹<?= number_format($customer['total_spent'], 2) ?></span>
                    <span class="stat-label">💰 Total Spent</span>
                </div>
            </div>

            <div class="customer-actions">
                <a href="customer_orders.php?customer_id=<?= $customer['id'] ?>" class="btn-small">View Orders</a>
                <a href="customer_details.php?id=<?= $customer['id'] ?>" class="btn-small">View Details</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
.customers-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 1.5rem;
}

.customer-card {
    background: white;
    border-radius: 10px;
    padding: 1.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-left: 4px solid #f093fb;
}

.customer-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    border-bottom: 1px solid #eee;
    padding-bottom: 0.5rem;
}

.customer-info p {
    margin: 0.5rem 0;
    font-size: 0.9rem;
}

.customer-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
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
    color: #f093fb;
}

.stat-label {
    font-size: 0.8rem;
    color: #666;
}

.customer-actions {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}
</style>
</body>
</html>