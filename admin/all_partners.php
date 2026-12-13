<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Get all delivery partners with society information and performance statistics
$stmt = $pdo->prepare("
    SELECT dp.*, s.name as society_name,
           COUNT(DISTINCT o.id) as total_orders,
           COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.id END) as completed_orders,
           AVG(dr.rating) as avg_rating,
           COUNT(DISTINCT dr.id) as total_ratings
    FROM delivery_partners dp
    LEFT JOIN societies s ON dp.society_id = s.id
    LEFT JOIN orders o ON dp.id = o.delivery_partner_id
    LEFT JOIN delivery_ratings dr ON dp.id = dr.delivery_partner_id
    GROUP BY dp.id
    ORDER BY dp.created_at DESC
");
$stmt->execute();
$partners = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>All Delivery Partners - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= time() ?>">
</head>
<body>
<nav>
    <h1><a href="dashboard.php">🏢 Project Admin</a></h1>
    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="societies.php">Societies</a>
        <a href="all_customers.php">Customers</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>🏍️ All Delivery Partners Management</h2>
        <p>Manage all delivery partners across all societies</p>
    </div>

    <div class="partners-grid">
        <?php foreach ($partners as $partner): ?>
        <div class="partner-card">
            <div class="partner-header">
                <h4><?= htmlspecialchars($partner['name']) ?></h4>
                <div class="partner-badges">
                    <?php if ($partner['avg_rating']): ?>
                        <span class="rating-badge">⭐ <?= number_format($partner['avg_rating'], 1) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="partner-info">
                <p><strong>📧 Email:</strong> <?= htmlspecialchars($partner['email']) ?></p>
                <p><strong>📞 Phone:</strong> <?= htmlspecialchars($partner['phone']) ?></p>
                <p><strong>🏢 Society:</strong> <?= htmlspecialchars($partner['society_name']) ?></p>
                <p><strong>📅 Joined:</strong> <?= date('M d, Y', strtotime($partner['created_at'])) ?></p>
            </div>

            <div class="partner-stats">
                <div class="stat">
                    <span class="stat-value"><?= $partner['total_orders'] ?></span>
                    <span class="stat-label">📦 Total Orders</span>
                </div>
                <div class="stat">
                    <span class="stat-value"><?= $partner['completed_orders'] ?></span>
                    <span class="stat-label">✅ Completed</span>
                </div>
                <div class="stat">
                    <span class="stat-value"><?= $partner['total_ratings'] ?></span>
                    <span class="stat-label">⭐ Ratings</span>
                </div>
                <div class="stat">
                    <span class="stat-value"><?= $partner['avg_rating'] ? number_format($partner['avg_rating'], 1) : 'N/A' ?></span>
                    <span class="stat-label">📊 Avg Rating</span>
                </div>
            </div>

            <div class="partner-actions">
                <a href="partner_orders.php?partner_id=<?= $partner['id'] ?>" class="btn-small">View Orders</a>
                <a href="partner_details.php?id=<?= $partner['id'] ?>" class="btn-small">View Details</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
.partners-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 1.5rem;
}

.partner-card {
    background: white;
    border-radius: 10px;
    padding: 1.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-left: 4px solid #4facfe;
}

.partner-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    border-bottom: 1px solid #eee;
    padding-bottom: 0.5rem;
}

.partner-badges {
    display: flex;
    gap: 0.5rem;
}

.rating-badge {
    background: #ffd700;
    color: #333;
    padding: 0.25rem 0.5rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: bold;
}

.partner-info p {
    margin: 0.5rem 0;
    font-size: 0.9rem;
}

.partner-stats {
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
    color: #4facfe;
}

.stat-label {
    font-size: 0.8rem;
    color: #666;
}

.partner-actions {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}
</style>
</body>
</html>