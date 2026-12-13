<?php
session_start();
if (!isset($_SESSION['society_id'])) {
    header('Location: login.php');
    exit;
}
require_once '../config/database.php';

$society_id = $_SESSION['society_id'];
$message = '';

if ($_POST) {
    $stmt = $pdo->prepare("UPDATE societies SET name = ?, address = ?, lat = ?, lng = ?, pincode = ?, city = ?, state = ?, total_houses = ?, contact_person = ?, contact_phone = ?, contact_email = ? WHERE id = ?");
    $stmt->execute([
        $_POST['name'], $_POST['address'], $_POST['lat'], $_POST['lng'], 
        $_POST['pincode'], $_POST['city'], $_POST['state'], $_POST['total_houses'],
        $_POST['contact_person'], $_POST['contact_phone'], $_POST['contact_email'], $society_id
    ]);
    $message = 'Society details updated successfully!';
}

$stmt = $pdo->prepare("SELECT * FROM societies WHERE id = ?");
$stmt->execute([$society_id]);
$society = $stmt->fetch();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Society Profile</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body>
<nav>
    <h1>Society Profile</h1>
    <a href="dashboard.php">Dashboard</a>
    <a href="logout.php">Logout</a>
</nav>
<div class="container">
    <h2>Edit Society Details</h2>
    <?php if ($message): ?>
        <div style="padding: 10px; margin: 10px 0; background: #d4edda; color: #155724; border-radius: 5px;"><?= $message ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <input type="text" name="name" placeholder="Society Name" value="<?= htmlspecialchars($society['name']) ?>" required style="width: 100%; padding: 10px; margin: 5px 0; border: 1px solid #ddd; border-radius: 5px;">
        <textarea name="address" placeholder="Address" required style="width: 100%; padding: 10px; margin: 5px 0; border: 1px solid #ddd; border-radius: 5px; height: 80px;"><?= htmlspecialchars($society['address']) ?></textarea>
        
        <h4>Society Location</h4>
        <div id="map" style="height: 300px; margin: 10px 0;"></div>
        <input type="number" step="any" name="lat" id="lat" placeholder="Latitude" value="<?= $society['lat'] ?>" required style="width: 48%; padding: 10px; margin: 5px 1%; border: 1px solid #ddd; border-radius: 5px;">
        <input type="number" step="any" name="lng" id="lng" placeholder="Longitude" value="<?= $society['lng'] ?>" required style="width: 48%; padding: 10px; margin: 5px 1%; border: 1px solid #ddd; border-radius: 5px;">
        
        <input type="text" name="pincode" placeholder="Pincode" value="<?= htmlspecialchars($society['pincode']) ?>" required style="width: 32%; padding: 10px; margin: 5px 1%; border: 1px solid #ddd; border-radius: 5px;">
        <input type="text" name="city" placeholder="City" value="<?= htmlspecialchars($society['city']) ?>" required style="width: 32%; padding: 10px; margin: 5px 1%; border: 1px solid #ddd; border-radius: 5px;">
        <input type="text" name="state" placeholder="State" value="<?= htmlspecialchars($society['state']) ?>" required style="width: 32%; padding: 10px; margin: 5px 1%; border: 1px solid #ddd; border-radius: 5px;">
        
        <input type="number" name="total_houses" placeholder="Total Houses" value="<?= $society['total_houses'] ?>" required style="width: 100%; padding: 10px; margin: 5px 0; border: 1px solid #ddd; border-radius: 5px;">
        
        <h4>Contact Information</h4>
        <input type="text" name="contact_person" placeholder="Contact Person" value="<?= htmlspecialchars($society['contact_person']) ?>" required style="width: 100%; padding: 10px; margin: 5px 0; border: 1px solid #ddd; border-radius: 5px;">
        <input type="text" name="contact_phone" placeholder="Contact Phone" value="<?= htmlspecialchars($society['contact_phone']) ?>" required style="width: 48%; padding: 10px; margin: 5px 1%; border: 1px solid #ddd; border-radius: 5px;">
        <input type="email" name="contact_email" placeholder="Contact Email" value="<?= htmlspecialchars($society['contact_email']) ?>" required style="width: 48%; padding: 10px; margin: 5px 1%; border: 1px solid #ddd; border-radius: 5px;">
        
        <button type="submit" style="width: 100%; padding: 15px; background: #007bff; color: white; border: none; border-radius: 5px; font-size: 16px; margin-top: 10px;">Update Society Details</button>
    </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map = L.map('map').setView([<?= $society['lat'] ?>, <?= $society['lng'] ?>], 15);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors'
}).addTo(map);

let marker = L.marker([<?= $society['lat'] ?>, <?= $society['lng'] ?>]).addTo(map);

map.on('click', function(e) {
    if (marker) map.removeLayer(marker);
    marker = L.marker([e.latlng.lat, e.latlng.lng]).addTo(map);
    document.getElementById('lat').value = e.latlng.lat.toFixed(6);
    document.getElementById('lng').value = e.latlng.lng.toFixed(6);
});
</script>
</body>
</html>