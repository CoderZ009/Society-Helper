<?php
session_start();
if (!isset($_SESSION['society_id'])) {
    header('Location: login.php');
    exit;
}
require_once '../config/database.php';

$society_id = $_SESSION['society_id'];
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM customers WHERE society_id = ?");
$stmt->execute([$society_id]);
$customers_count = $stmt->fetch()['count'];

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM delivery_partners WHERE society_id = ?");
$stmt->execute([$society_id]);
$partners_count = $stmt->fetch()['count'];

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM shops WHERE society_id = ?");
$stmt->execute([$society_id]);
$shops_count = $stmt->fetch()['count'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Society Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <nav>
        <h1><?= $_SESSION['society_name'] ?> Admin</h1>
        <a href="manage_customers.php">Residents</a>
        <a href="manage_delivery_partners.php">Helpers</a>
        <a href="manage_shops.php">Vendors</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </nav>
    <div class="dashboard">
        <div class="stats">
            <div class="stat-card">
                <h3>Residents</h3>
                <p><?= $customers_count ?></p>
            </div>
            <div class="stat-card">
                <h3>Helpers</h3>
                <p><?= $partners_count ?></p>
            </div>
            <div class="stat-card">
                <h3>Vendors</h3>
                <p><?= $shops_count ?></p>
            </div>
        </div>
    </div>
</body>
</html>