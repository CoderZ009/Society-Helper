<?php
session_start();
if (!isset($_SESSION['customer_id'])) header('Location: login.php');
require_once '../config/database.php';

$customer_id = $_SESSION['customer_id'];
$stmt = $pdo->prepare("SELECT c.society_id FROM customers c WHERE c.id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

$stmt = $pdo->prepare("SELECT s.*, sc.name as category_name FROM shops s LEFT JOIN shop_categories sc ON s.category_id = sc.id WHERE s.society_id = ? AND s.is_active = 1 ORDER BY s.name");
$stmt->execute([$customer['society_id']]);
$shops = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><title>Browse Vendors</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>"></head>
<body>
<nav>
<h1>Browse Vendors</h1>
<a href="dashboard.php">Dashboard</a>
<a href="logout.php">Logout</a>
</nav>
<div class="container">
<h2>Available Vendors in Your Society</h2>
<div class="shops-grid">
<?php foreach ($shops as $shop): ?>
<div class="shop-card">
<h4><?= $shop['name'] ?></h4>
<p><strong>Owner:</strong> <?= $shop['owner_name'] ?></p>
<p><strong>Category:</strong> <?= $shop['category_name'] ?: 'General' ?></p>
<p><strong>Phone:</strong> <?= $shop['phone'] ?></p>
<p><?= isset($shop['description']) ? $shop['description'] : 'No description available' ?></p>
<a href="shop_products.php?shop_id=<?= $shop['id'] ?>" class="btn">View Products</a>
</div>
<?php endforeach; ?>
</div>
</div>
</body>
</html>