<?php
session_start();
if (!isset($_SESSION['partner_id'])) header('Location: login.php');
require_once '../config/database.php';

$partner_id = $_SESSION['partner_id'];

$stmt = $pdo->prepare("
    SELECT c.*, cu.name as customer_name, cu.house_number, cu.phone, cu.house_lat, cu.house_lng
    FROM complaints c 
    JOIN customers cu ON c.customer_id = cu.id 
    JOIN delivery_partners dp ON dp.society_id = c.society_id 
    WHERE dp.id = ? 
    ORDER BY c.created_at DESC
");
$stmt->execute([$partner_id]);
$complaints = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><title>Society Complaints</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>"></head>
<body>
<nav>
<h1>Society Complaints</h1>
<a href="dashboard.php">Dashboard</a>
<a href="logout.php">Logout</a>
</nav>
<div class="container">
<h2>Complaints to Handle</h2>
<table>
<tr><th>Customer</th><th>House No</th><th>Subject</th><th>Status</th><th>Rating</th><th>Date</th><th>Action</th></tr>
<?php foreach ($complaints as $complaint): ?>
<tr>
<td><?= $complaint['customer_name'] ?></td>
<td><?= $complaint['house_number'] ?></td>
<td><?= $complaint['subject'] ?></td>
<td><?= ucfirst($complaint['status']) ?></td>
<td>
    <?php if ($complaint['customer_satisfaction_rating']): ?>
        <?= str_repeat('⭐', $complaint['customer_satisfaction_rating']) ?> (<?= $complaint['customer_satisfaction_rating'] ?>/5)
    <?php else: ?>
        <span style="color: #999;">No rating</span>
    <?php endif; ?>
</td>
<td><?= date('M j, Y', strtotime($complaint['created_at'])) ?></td>
<td><a href="complaint_details.php?id=<?= $complaint['id'] ?>">View Details</a></td>
</tr>
<?php endforeach; ?>
</table>
</div>
</body>
</html>