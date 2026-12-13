<?php
session_start();
require_once '../config/database.php';

if ($_POST) {
    // Extract city from address (simple extraction)
    $address_parts = explode(',', $_POST['society_address']);
    $city = trim(end($address_parts));
    $pincode = '000000'; // Default pincode
    
    // Create society with admin password
    $stmt = $pdo->prepare("INSERT INTO societies (name, address, lat, lng, pincode, city, state, total_houses, contact_person, contact_email, contact_phone, admin_password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['society_name'], $_POST['society_address'], 
        $_POST['society_lat'], $_POST['society_lng'],
        $pincode, $city, 'India', 100,
        $_POST['admin_name'], $_POST['admin_email'], $_POST['admin_phone'],
        password_hash($_POST['password'], PASSWORD_DEFAULT)
    ]);
    
    $success = "Society and admin registered successfully! You can now login.";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register New Society</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="login-container">
        <h2>Register New Society</h2>
        <?php if (isset($success)): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <h3>Society Information</h3>
            <input type="text" name="society_name" placeholder="Society Name" required>
            <textarea name="society_address" placeholder="Complete Society Address" required></textarea>
            
            <h4>Pin Society Location on Map</h4>
            <div id="map" style="height: 400px; margin: 10px 0; border: 2px solid #ddd;"></div>
            <input type="number" step="any" name="society_lat" id="lat" placeholder="Latitude" required readonly>
            <input type="number" step="any" name="society_lng" id="lng" placeholder="Longitude" required readonly>
            <button type="button" onclick="getCurrentLocation()">Use My Current Location</button>
            
            <h3>Admin Account</h3>
            <input type="text" name="admin_name" placeholder="Admin Name" required>
            <input type="email" name="admin_email" placeholder="Admin Email" required>
            <input type="text" name="admin_phone" placeholder="Admin Phone" required>
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            
            <button type="submit">Register Society</button>
        </form>
        
        <p><a href="login.php">Already have an account? Login here</a></p>
        
        <p style="color: #666; font-size: 14px;">📍 Click on the map to pin your society's exact location</p>
        
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
        let map, marker;
        
        function initMap() {
            map = L.map('map').setView([28.4595, 77.0266], 12);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);
            
            const customIcon = L.divIcon({
                html: '<div style="background:#e74c3c;width:25px;height:25px;border-radius:50%;border:3px solid white;box-shadow:0 2px 5px rgba(0,0,0,0.3);"></div>',
                iconSize: [25, 25],
                className: 'custom-marker'
            });
            
            map.on('click', function(e) {
                placeMarker(e.latlng);
            });
        }
        
        function placeMarker(location) {
            if (marker) {
                map.removeLayer(marker);
            }
            marker = L.marker([location.lat, location.lng], {
                icon: L.divIcon({
                    html: '<div style="background:#e74c3c;width:25px;height:25px;border-radius:50%;border:3px solid white;box-shadow:0 2px 5px rgba(0,0,0,0.3);"></div>',
                    iconSize: [25, 25],
                    className: 'custom-marker'
                })
            }).addTo(map);
            
            document.getElementById('lat').value = location.lat.toFixed(6);
            document.getElementById('lng').value = location.lng.toFixed(6);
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
                }, function() {
                    alert('Unable to get your location');
                });
            } else {
                alert('Geolocation not supported');
            }
        }
        
        window.onload = function() {
            initMap();
        }
        </script>
    </div>
</body>
</html>