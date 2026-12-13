<?php
session_start();
if (!isset($_SESSION['society_id'])) {
    header('Location: login.php');
    exit;
}
require_once '../config/database.php';

$society_id = $_SESSION['society_id'];
$shop_id = $_GET['id'];
$message = '';

if ($_POST) {
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $stmt = $pdo->prepare("UPDATE shops SET name = ?, email = ?, owner_name = ?, phone = ?, shop_address = ?, shop_lat = ?, shop_lng = ?, category = ?, is_active = ? WHERE id = ? AND society_id = ?");
    $stmt->execute([
        $_POST['name'], $_POST['email'], $_POST['owner_name'], $_POST['phone'],
        $_POST['shop_address'], $_POST['shop_lat'], $_POST['shop_lng'], $_POST['category'], $is_active,
        $shop_id, $society_id
    ]);
    $message = 'Vendor updated successfully!';
}

$stmt = $pdo->prepare("SELECT * FROM shops WHERE id = ? AND society_id = ?");
$stmt->execute([$shop_id, $society_id]);
$shop = $stmt->fetch();

// Create shop_types table if it doesn't exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS shop_types (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Insert default shop types if table is empty
    $stmt = $pdo->query("SELECT COUNT(*) FROM shop_types");
    if ($stmt->fetchColumn() == 0) {
        $shop_types = [
            ['name' => 'Grocery Store', 'description' => 'General grocery and daily essentials'],
            ['name' => 'Vegetable Shop', 'description' => 'Fresh vegetables and fruits'],
            ['name' => 'Medical Store', 'description' => 'Medicines and healthcare products'],
            ['name' => 'Bakery', 'description' => 'Bread, cakes and baked goods'],
            ['name' => 'General Store', 'description' => 'Mixed goods and services']
        ];
        $stmt = $pdo->prepare("INSERT INTO shop_types (name, description) VALUES (?, ?)");
        foreach ($shop_types as $type) {
            $stmt->execute([$type['name'], $type['description']]);
        }
    }
} catch (Exception $e) {
    // Handle error silently
}

// Get shop types
$stmt = $pdo->prepare("SELECT * FROM shop_types WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();

if (!$shop) {
    header('Location: manage_shops.php');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Vendor</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body>
<nav>
    <h1>Edit Vendor</h1>
    <a href="manage_shops.php">Back to Vendors</a>
    <a href="logout.php">Logout</a>
</nav>
<div class="container">
    <?php if ($message): ?>
        <div class="success"><?= $message ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <input type="text" name="name" placeholder="Vendor Name" value="<?= htmlspecialchars($shop['name']) ?>" required>
        <input type="email" name="email" placeholder="Email" value="<?= htmlspecialchars($shop['email']) ?>" required>
        <input type="text" name="owner_name" placeholder="Owner Name" value="<?= htmlspecialchars($shop['owner_name']) ?>" required>
        <input type="text" name="phone" placeholder="Phone" value="<?= htmlspecialchars($shop['phone']) ?>" required>
        <textarea name="shop_address" placeholder="Address" required><?= htmlspecialchars($shop['shop_address']) ?></textarea>
        
        <h4>Vendor Location</h4>
        <div id="map" style="height: 300px; margin: 10px 0;"></div>
        <input type="number" step="any" name="shop_lat" id="lat" placeholder="Latitude" value="<?= $shop['shop_lat'] ?>">
        <input type="number" step="any" name="shop_lng" id="lng" placeholder="Longitude" value="<?= $shop['shop_lng'] ?>">
        
        <select name="category" required>
            <option value="">Select Shop Type</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= htmlspecialchars($category['name']) ?>" <?= $shop['category'] == $category['name'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($category['name']) ?> - <?= htmlspecialchars($category['description']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        
        <div style="margin: 15px 0;">
            <label>
                <input type="checkbox" name="is_active" value="1" <?= $shop['is_active'] ? 'checked' : '' ?>>
                Shop is Active
            </label>
        </div>
        <button type="submit">Update Vendor</button>
    </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const lat = <?= $shop['shop_lat'] ?: 28.4595 ?>;
const lng = <?= $shop['shop_lng'] ?: 77.0266 ?>;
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