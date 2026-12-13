<?php
session_start();
require_once '../config/database.php';

if ($_POST) {
    $stmt = $pdo->prepare("INSERT INTO customers (name, email, phone, password, society_id, house_number, house_lat, house_lng) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['name'], $_POST['email'], $_POST['phone'],
        password_hash($_POST['password'], PASSWORD_DEFAULT),
        $_POST['society_id'], $_POST['house_number'], 
        $_POST['house_lat'], $_POST['house_lng']
    ]);
    $success = "Registration successful! You can now login.";
}

$stmt = $pdo->prepare("SELECT id, name FROM societies ORDER BY name");
$stmt->execute();
$societies = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Customer Registration</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2>👤 Customer Registration</h2>
            <?php if (isset($success)): ?>
                <div class="notification success"><?= $success ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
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
                    <label>House Number</label>
                    <input type="text" name="house_number" required>
                </div>
                
                <h4>📍 Pin Your House Location</h4>
                <div id="map" style="height: 300px; margin: 10px 0; border: 2px solid #ddd;"></div>
                <input type="hidden" name="house_lat" id="lat" required>
                <input type="hidden" name="house_lng" id="lng" required>
                <button type="button" onclick="getCurrentLocation()">Use Current Location</button>
                
                <button type="submit">Register</button>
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