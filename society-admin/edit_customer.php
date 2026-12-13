<?php
session_start();
if (!isset($_SESSION['society_id'])) {
    header('Location: login.php');
    exit;
}
require_once '../config/database.php';

$society_id = $_SESSION['society_id'];
$customer_id = $_GET['id'];
$message = '';

if ($_POST) {
    $stmt = $pdo->prepare("UPDATE customers SET name = ?, email = ?, phone = ?, house_number = ?, house_lat = ?, house_lng = ? WHERE id = ? AND society_id = ?");
    $stmt->execute([
        $_POST['name'], $_POST['email'], $_POST['phone'], $_POST['house_number'],
        $_POST['house_lat'], $_POST['house_lng'], $customer_id, $society_id
    ]);
    $message = 'Resident updated successfully!';
}

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ? AND society_id = ?");
$stmt->execute([$customer_id, $society_id]);
$customer = $stmt->fetch();

if (!$customer) {
    header('Location: manage_customers.php');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Resident</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body>
<nav>
    <h1>Edit Resident</h1>
    <a href="manage_customers.php">Back to Residents</a>
    <a href="logout.php">Logout</a>
</nav>
<div class="container">
    <?php if ($message): ?>
        <div class="success"><?= $message ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <input type="text" name="name" placeholder="Name" value="<?= htmlspecialchars($customer['name']) ?>" required>
        <input type="email" name="email" placeholder="Email" value="<?= htmlspecialchars($customer['email']) ?>" required>
        <input type="text" name="phone" placeholder="Phone" value="<?= htmlspecialchars($customer['phone']) ?>" required>
        <input type="text" name="house_number" placeholder="House Number" value="<?= htmlspecialchars($customer['house_number']) ?>" required>
        
        <h4>House Location</h4>
        <div id="map" style="height: 300px; margin: 10px 0;"></div>
        <input type="number" step="any" name="house_lat" id="lat" placeholder="Latitude" value="<?= $customer['house_lat'] ?>">
        <input type="number" step="any" name="house_lng" id="lng" placeholder="Longitude" value="<?= $customer['house_lng'] ?>">
        
        <button type="submit">Update Resident</button>
    </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const lat = <?= $customer['house_lat'] ?: 28.4595 ?>;
const lng = <?= $customer['house_lng'] ?: 77.0266 ?>;
const map = L.map('map').setView([lat, lng], 15);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors'
}).addTo(map);

let marker = L.marker([lat, lng]).addTo(map);

map.on('click', function(e) {
    if (marker) map.removeLayer(marker);
    marker = L.marker([e.latlng.lat, e.latlng.lng]).addTo(map);
    document.getElementById('lat').value = e.latlng.lat.toFixed(6);
    document.getElementById('lng').value = e.latlng.lng.toFixed(6);
});
</script>
</body>
</html>