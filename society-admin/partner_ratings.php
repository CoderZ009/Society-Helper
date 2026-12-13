<?php
session_start();
if (!isset($_SESSION['society_id'])) {
    header('Location: login.php');
    exit;
}
require_once '../config/database.php';

$partner_id = $_GET['id'];
$society_id = $_SESSION['society_id'];

// Get partner details
$stmt = $pdo->prepare("SELECT name FROM delivery_partners WHERE id = ? AND society_id = ?");
$stmt->execute([$partner_id, $society_id]);
$partner_name = $stmt->fetch()['name'];

// Get overall rating average from delivery ratings
$stmt = $pdo->prepare("
    SELECT 
        AVG(dr.rating) as avg_delivery_rating,
        COUNT(dr.id) as total_delivery_ratings
    FROM delivery_partners dp
    LEFT JOIN delivery_ratings dr ON dp.id = dr.delivery_partner_id
    WHERE dp.id = ? AND dp.society_id = ?
");
$stmt->execute([$partner_id, $society_id]);
$overall_stats = $stmt->fetch();

// Get complaint ratings average
$stmt = $pdo->prepare("
    SELECT 
        AVG(c.customer_satisfaction_rating) as avg_complaint_rating,
        COUNT(CASE WHEN c.customer_satisfaction_rating IS NOT NULL THEN 1 END) as total_complaint_ratings
    FROM delivery_partners dp
    LEFT JOIN complaints c ON dp.id = c.delivery_partner_id
    WHERE dp.id = ? AND dp.society_id = ?
");
$stmt->execute([$partner_id, $society_id]);
$complaint_stats = $stmt->fetch();
$overall_stats['avg_complaint_rating'] = $complaint_stats['avg_complaint_rating'] ?: 0;
$overall_stats['total_complaint_ratings'] = $complaint_stats['total_complaint_ratings'] ?: 0;

// Get delivery ratings
$stmt = $pdo->prepare("
    SELECT dr.*, c.name as customer_name, o.id as order_id
    FROM delivery_ratings dr
    JOIN customers c ON dr.customer_id = c.id
    JOIN orders o ON dr.order_id = o.id
    WHERE dr.delivery_partner_id = ?
    ORDER BY dr.created_at DESC
");
$stmt->execute([$partner_id]);
$delivery_ratings = $stmt->fetchAll();

// Get complaint ratings
$stmt = $pdo->prepare("
    SELECT c.customer_satisfaction_rating as rating, c.resolution_notes as review, 
           c.created_at, c.complaint_number, c.subject, cu.name as customer_name
    FROM complaints c
    JOIN customers cu ON c.customer_id = cu.id
    WHERE c.delivery_partner_id = ? AND c.customer_satisfaction_rating IS NOT NULL
    ORDER BY c.created_at DESC
");
$stmt->execute([$partner_id]);
$complaint_ratings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Partner Ratings - <?= $partner_name ?></title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <nav>
        <h1>Ratings for <?= $partner_name ?></h1>
        <a href="manage_delivery_partners.php">Back</a>
        <a href="dashboard.php">Dashboard</a>
    </nav>
    
    <div class="container">
        <!-- Overall Rating Section -->
        <div class="stat-card" style="margin-bottom: 2rem; text-align: center; color: #333; !important;">
            <h2>Overall Rating Summary</h2>
            <?php 
            $total_ratings = $overall_stats['total_delivery_ratings'] + $overall_stats['total_complaint_ratings'];
            $combined_avg = 0;
            if ($total_ratings > 0) {
                $delivery_weight = $overall_stats['total_delivery_ratings'] / $total_ratings;
                $complaint_weight = $overall_stats['total_complaint_ratings'] / $total_ratings;
                $combined_avg = ($overall_stats['avg_delivery_rating'] * $delivery_weight) + ($overall_stats['avg_complaint_rating'] * $complaint_weight);
            }
            ?>
            <div style="font-size: 3rem; color: #667eea; margin: 1rem 0;">
                <?= number_format($combined_avg, 1) ?>/5.0
            </div>
            <p>Based on <?= $total_ratings ?> total ratings</p>
            <div style="display: flex; justify-content: space-around; margin-top: 1rem;">
                <div>
                    <strong>Delivery Ratings:</strong> <?= number_format($overall_stats['avg_delivery_rating'], 1) ?>/5.0 (<?= $overall_stats['total_delivery_ratings'] ?>)
                </div>
                <div>
                    <strong>Complaint Ratings:</strong> <?= number_format($overall_stats['avg_complaint_rating'], 1) ?>/5.0 (<?= $overall_stats['total_complaint_ratings'] ?>)
                </div>
            </div>
        </div>

        <!-- Delivery Ratings Section -->
        <div style="margin-bottom: 2rem;">
            <h2>Delivery Ratings</h2>
            <?php if (empty($delivery_ratings)): ?>
                <p>No delivery ratings yet.</p>
            <?php else: ?>
                <table>
                    <tr>
                        <th>Customer</th>
                        <th>Order ID</th>
                        <th>Rating</th>
                        <th>Review</th>
                        <th>Date</th>
                    </tr>
                    <?php foreach ($delivery_ratings as $rating): ?>
                    <tr>
                        <td><?= $rating['customer_name'] ?></td>
                        <td>#<?= $rating['order_id'] ?></td>
                        <td><?= str_repeat('★', $rating['rating']) ?></td>
                        <td><?= $rating['review'] ?: 'No review' ?></td>
                        <td><?= date('M j, Y', strtotime($rating['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>

        <!-- Complaint Ratings Section -->
        <div>
            <h2>Complaint Resolution Ratings</h2>
            <?php if (empty($complaint_ratings)): ?>
                <p>No complaint ratings yet.</p>
            <?php else: ?>
                <table>
                    <tr>
                        <th>Customer</th>
                        <th>Complaint</th>
                        <th>Rating</th>
                        <th>Review</th>
                        <th>Date</th>
                    </tr>
                    <?php foreach ($complaint_ratings as $rating): ?>
                    <tr>
                        <td><?= $rating['customer_name'] ?></td>
                        <td><?= $rating['complaint_number'] ?> - <?= htmlspecialchars($rating['subject']) ?></td>
                        <td><?= str_repeat('★', $rating['rating']) ?></td>
                        <td><?= $rating['review'] ?: 'No review' ?></td>
                        <td><?= date('M j, Y', strtotime($rating['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>