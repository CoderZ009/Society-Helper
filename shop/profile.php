<?php
session_start();
if (!isset($_SESSION['shop_id'])) header('Location: login.php');
require_once '../config/database.php';

$shop_id = $_SESSION['shop_id'];
$message = '';

$stmt = $pdo->prepare("SELECT s.*, sc.name as category_name, so.name as society_name FROM shops s LEFT JOIN shop_categories sc ON s.category_id = sc.id JOIN societies so ON s.society_id = so.id WHERE s.id = ?");
$stmt->execute([$shop_id]);
$shop = $stmt->fetch();

if ($_POST) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    
    if (password_verify($current_password, $shop['password'])) {
        $stmt = $pdo->prepare("UPDATE shops SET password = ? WHERE id = ?");
        $stmt->execute([password_hash($new_password, PASSWORD_DEFAULT), $shop_id]);
        $message = 'Password updated successfully!';
    } else {
        $message = 'Current password is incorrect!';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Vendor Profile</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body>
<nav>
    <h1>Vendor Profile</h1>
    <a href="dashboard.php">Dashboard</a>
    <a href="logout.php">Logout</a>
</nav>
<div class="container">
    <h2>Vendor Details</h2>
    <p><strong>Name:</strong> <?= $shop['name'] ?></p>
    <p><strong>Owner:</strong> <?= $shop['owner_name'] ?></p>
    <p><strong>Email:</strong> <?= $shop['email'] ?></p>
    <p><strong>Phone:</strong> <?= $shop['phone'] ?></p>
    <p><strong>Society:</strong> <?= $shop['society_name'] ?></p>
    <p><strong>Category:</strong> <?= $shop['category_name'] ?: 'General' ?></p>
    <p><strong>Address:</strong> <?= $shop['shop_address'] ?></p>

    <?php if ($shop['shop_lat'] && $shop['shop_lng']): ?>
    <h3>Vendor Location</h3>
    <div id="map" style="height: 300px; margin: 10px 0;"></div>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    const map = L.map('map').setView([<?= $shop['shop_lat'] ?>, <?= $shop['shop_lng'] ?>], 16);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    L.marker([<?= $shop['shop_lat'] ?>, <?= $shop['shop_lng'] ?>])
        .addTo(map)
        .bindPopup('<?= htmlspecialchars($shop['name']) ?>')
        .openPopup();
    </script>
    <?php else: ?>
    <p><em>Vendor location not set by admin</em></p>
    <?php endif; ?>
    
    <h3>Change Password</h3>
    <?php if ($message): ?>
        <div style="padding: 10px; margin: 10px 0; background: #d4edda; color: #155724; border-radius: 5px;"><?= $message ?></div>
    <?php endif; ?>
    <form method="POST">
        <input type="password" name="current_password" placeholder="Current Password" required style="width: 100%; padding: 10px; margin: 5px 0; border: 1px solid #ddd; border-radius: 5px;">
        <input type="password" name="new_password" placeholder="New Password" required style="width: 100%; padding: 10px; margin: 5px 0; border: 1px solid #ddd; border-radius: 5px;">
        <button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px;">Update Password</button>
    </form>
</div>
</body>
</html>