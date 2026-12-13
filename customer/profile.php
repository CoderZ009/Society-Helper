<?php
session_start();
if (!isset($_SESSION['customer_id'])) header('Location: login.php');
require_once '../config/database.php';

$customer_id = $_SESSION['customer_id'];
$message = '';

$stmt = $pdo->prepare("SELECT c.*, s.name as society_name, s.lat as society_lat, s.lng as society_lng FROM customers c JOIN societies s ON c.society_id = s.id WHERE c.id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

if ($_POST) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    
    if (password_verify($current_password, $customer['password'])) {
        $stmt = $pdo->prepare("UPDATE customers SET password = ? WHERE id = ?");
        $stmt->execute([password_hash($new_password, PASSWORD_DEFAULT), $customer_id]);
        $message = 'Password updated successfully!';
    } else {
        $message = 'Current password is incorrect!';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Resident Profile</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body>
<nav><h1>Resident Profile</h1><a href="dashboard.php">Dashboard</a><a href="logout.php">Logout</a></nav>
<div class="container">
<h2>Resident Details</h2>
<p><strong>Name:</strong> <?= $customer['name'] ?></p>
<p><strong>Email:</strong> <?= $customer['email'] ?></p>
<p><strong>Phone:</strong> <?= $customer['phone'] ?></p>
<p><strong>Society:</strong> <?= $customer['society_name'] ?></p>
<p><strong>House Number:</strong> <?= $customer['house_number'] ?></p>

<?php if ($customer['house_lat'] && $customer['house_lng']): ?>
<h3>House Location</h3>
<div id="map" style="height: 300px; margin: 10px 0;"></div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map = L.map('map').setView([<?= $customer['house_lat'] ?>, <?= $customer['house_lng'] ?>], 16);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors'
}).addTo(map);

L.marker([<?= $customer['society_lat'] ?>, <?= $customer['society_lng'] ?>])
    .addTo(map)
    .bindPopup('<?= htmlspecialchars($customer['society_name']) ?> (Society)');

L.marker([<?= $customer['house_lat'] ?>, <?= $customer['house_lng'] ?>])
    .addTo(map)
    .bindPopup('House <?= htmlspecialchars($customer['house_number']) ?>')
    .openPopup();
</script>
<?php else: ?>
<p><em>House location not set by admin</em></p>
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