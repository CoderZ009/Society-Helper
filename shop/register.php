<?php
session_start();
require_once '../config/database.php';

if ($_POST) {
    $stmt = $pdo->prepare("INSERT INTO shops (name, email, password, society_id, owner_name, phone, shop_address, shop_lat, shop_lng, category_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['name'], $_POST['email'],
        password_hash($_POST['password'], PASSWORD_DEFAULT),
        $_POST['society_id'], $_POST['owner_name'], $_POST['phone'],
        $_POST['shop_address'], $_POST['shop_lat'], $_POST['shop_lng'], $_POST['category_id']
    ]);
    $success = "Shop registration successful! You can now login.";
}

$stmt = $pdo->prepare("SELECT id, name FROM societies ORDER BY name");
$stmt->execute();
$societies = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name FROM shop_categories ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Shop Registration</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2>🏪 Shop Registration</h2>
            <?php if (isset($success)): ?>
                <div class="notification success"><?= $success ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Shop Name</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Owner Name</label>
                    <input type="text" name="owner_name" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" required>
                </div>
                <div class="form-group">
                    <label>Society</label>
                    <select name="society_id" required>
                        <option value="">Select Society</option>
                        <?php foreach ($societies as $society): ?>
                            <option value="<?= $society['id'] ?>"><?= $society['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>"><?= $category['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Shop Address</label>
                    <textarea name="shop_address" required></textarea>
                </div>
                
                <h4>📍 Pin Your Shop Location</h4>
                <div id="map" style="height: 300px; margin: 10px 0; border: 2px solid #ddd;"></div>
                <input type="hidden" name="shop_lat" id="lat" required>
                <input type="hidden" name="shop_lng" id="lng" required>
                <button type="button" onclick="getCurrentLocation()">Use Current Location</button>
                
                <button type="submit">Register Shop</button>
            </form>
            
            <div class="auth-links">
                <p><a href="login.php">Already have an account? Login</a></p>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        let map, marker;
        
        function initMap() {
            map = L.map('map').setView([28.4595, 77.0266], 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
            
            map.on('click', function(e) {
                placeMarker(e.latlng);
            });
        }
        
        function placeMarker(location) {
            if (marker) map.removeLayer(marker);
            marker = L.marker([location.lat, location.lng]).addTo(map);
            document.getElementById('lat').value = location.lat;
            document.getElementById('lng').value = location.lng;
        }
        
        function getCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    const pos = {
                        lat: position.coords.latitude,
                        lng: position.coords.longitude
                    };
                    map.setView([pos.lat, pos.lng], 16);
                    placeMarker(pos);
                });
            }
        }
        
        window.onload = initMap;
    </script>
</body>
</html>