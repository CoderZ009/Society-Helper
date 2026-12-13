<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Get all complaints with related information
$stmt = $pdo->prepare("
    SELECT c.*, s.name as society_name, cu.name as customer_name, 
           dp.name as partner_name, sh.name as shop_name
    FROM complaints c
    LEFT JOIN societies s ON c.society_id = s.id
    LEFT JOIN customers cu ON c.customer_id = cu.id
    LEFT JOIN delivery_partners dp ON c.delivery_partner_id = dp.id
    LEFT JOIN shops sh ON c.shop_id = sh.id
    ORDER BY c.created_at DESC
");
$stmt->execute();
$complaints = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>All Complaints - Admin</title>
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
        <a href="all_shops.php">Shops</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>📞 All Complaints Management</h2>
        <p>Manage all complaints across all societies</p>
    </div>

    <div class="complaints-list">
        <?php foreach ($complaints as $complaint): ?>
        <div class="complaint-card">
            <div class="complaint-header">
                <div>
                    <h4><?= htmlspecialchars($complaint['subject']) ?></h4>
                    <span class="complaint-number">#<?= htmlspecialchars($complaint['complaint_number']) ?></span>
                </div>
                <span class="status-badge status-<?= $complaint['status'] ?>">
                    <?= ucfirst($complaint['status']) ?>
                </span>
            </div>
            
            <div class="complaint-info">
                <div class="info-grid">
                    <div>
                        <p><strong>🏢 Society:</strong> <?= htmlspecialchars($complaint['society_name']) ?></p>
                        <p><strong>👤 Customer:</strong> <?= htmlspecialchars($complaint['customer_name']) ?></p>
                        <p><strong>🏷️ Type:</strong> <?= ucfirst($complaint['complaint_type']) ?></p>
                    </div>
                    <div>
                        <?php if ($complaint['partner_name']): ?>
                            <p><strong>🏍️ Partner:</strong> <?= htmlspecialchars($complaint['partner_name']) ?></p>
                        <?php endif; ?>
                        <?php if ($complaint['shop_name']): ?>
                            <p><strong>🏪 Shop:</strong> <?= htmlspecialchars($complaint['shop_name']) ?></p>
                        <?php endif; ?>
                        <p><strong>📅 Created:</strong> <?= date('M d, Y H:i', strtotime($complaint['created_at'])) ?></p>
                    </div>
                </div>
                
                <div class="complaint-description">
                    <strong>📝 Description:</strong>
                    <p><?= htmlspecialchars($complaint['description']) ?></p>
                </div>

                <?php if ($complaint['resolution_notes']): ?>
                <div class="resolution-notes">
                    <strong>✅ Resolution Notes:</strong>
                    <p><?= htmlspecialchars($complaint['resolution_notes']) ?></p>
                </div>
                <?php endif; ?>

                <?php if ($complaint['customer_satisfaction_rating']): ?>
                <div class="satisfaction-rating">
                    <strong>⭐ Customer Rating:</strong> 
                    <span class="rating"><?= $complaint['customer_satisfaction_rating'] ?>/5</span>
                </div>
                <?php endif; ?>
            </div>

            <div class="complaint-actions">
                <a href="complaint_details.php?id=<?= $complaint['id'] ?>" class="btn-small">View Details</a>
                <?php if ($complaint['status'] !== 'closed'): ?>
                    <a href="update_complaint.php?id=<?= $complaint['id'] ?>" class="btn-small btn-warning">Update Status</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
.complaints-list {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.complaint-card {
    background: white;
    border-radius: 10px;
    padding: 1.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-left: 4px solid #fa709a;
}

.complaint-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
    border-bottom: 1px solid #eee;
    padding-bottom: 0.5rem;
}

.complaint-number {
    font-size: 0.8rem;
    color: #666;
    background: #f8f9fa;
    padding: 0.25rem 0.5rem;
    border-radius: 15px;
    margin-left: 1rem;
}

.info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    margin-bottom: 1rem;
}

.info-grid p {
    margin: 0.5rem 0;
    font-size: 0.9rem;
}

.complaint-description {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 8px;
    margin: 1rem 0;
}

.complaint-description p {
    margin: 0.5rem 0 0 0;
    line-height: 1.5;
}

.resolution-notes {
    background: #d4edda;
    padding: 1rem;
    border-radius: 8px;
    margin: 1rem 0;
    border-left: 4px solid #28a745;
}

.resolution-notes p {
    margin: 0.5rem 0 0 0;
    line-height: 1.5;
}

.satisfaction-rating {
    margin: 1rem 0;
}

.rating {
    background: #ffd700;
    color: #333;
    padding: 0.25rem 0.5rem;
    border-radius: 15px;
    font-weight: bold;
}

.complaint-actions {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.btn-warning {
    background: #ffc107;
    color: #333;
}

.btn-warning:hover {
    background: #e0a800;
    color: #333;
}

.status-open { background: #dc3545; color: white; }
.status-assigned { background: #fd7e14; color: white; }
.status-in_progress { background: #ffc107; color: #333; }
.status-resolved { background: #20c997; color: white; }
.status-closed { background: #28a745; color: white; }
</style>
</body>
</html>