<?php
session_start();
if (!isset($_SESSION['society_id'])) {
    header('Location: login.php');
    exit;
}
require_once '../config/database.php';

$society_id = $_SESSION['society_id'];

// Get society location
$stmt = $pdo->prepare("SELECT lat, lng, name FROM societies WHERE id = ?");
$stmt->execute([$society_id]);
$society = $stmt->fetch();

if (isset($_POST['action']) && $_POST['action'] == 'add') {
    $stmt = $pdo->prepare("INSERT INTO customers (name, email, phone, password, society_id, house_number, house_lat, house_lng) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['name'], $_POST['email'], $_POST['phone'], 
        password_hash($_POST['password'], PASSWORD_DEFAULT),
        $society_id, $_POST['house_number'], $_POST['house_lat'], $_POST['house_lng']
    ]);
    $success = "Resident added successfully";
}

$stmt = $pdo->prepare("SELECT * FROM customers WHERE society_id = ? ORDER BY created_at DESC");
$stmt->execute([$society_id]);
$customers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Residents</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <nav>
        <h1>Manage Residents</h1>
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
    
    <div class="container">
        <h2>Add New Resident</h2>
        <?php if (isset($success)): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <input type="text" name="name" placeholder="Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="text" name="phone" placeholder="Phone" required>
            <input type="password" name="password" placeholder="Password" required>
            <input type="text" name="house_number" placeholder="House Number" required>
            
            <h4>House Location</h4>
            <div id="map" style="height: 300px; margin: 10px 0;"></div>
            <input type="number" step="any" name="house_lat" id="lat" placeholder="House Latitude">
            <input type="number" step="any" name="house_lng" id="lng" placeholder="House Longitude">
            <button type="button" onclick="getCurrentLocation()">Use Current Location</button>
            
            <button type="submit">Add Resident</button>
        </form>
        
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
        let map, marker;
        
        function initMap() {
            map = L.map('map').setView([<?= $society['lat'] ?>, <?= $society['lng'] ?>], 15);
            
            // Add society marker
            L.marker([<?= $society['lat'] ?>, <?= $society['lng'] ?>])
                .addTo(map)
                .bindPopup('<?= htmlspecialchars($society['name']) ?> (Society Location)')
                .openPopup();
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);
            
            map.on('click', function(e) {
                placeMarker(e.latlng);
            });
        }
        
        function placeMarker(location) {
            if (marker) {
                map.removeLayer(marker);
            }
            marker = L.marker([location.lat, location.lng]).addTo(map);
            document.getElementById('lat').value = location.lat.toFixed(6);
            document.getElementById('lng').value = location.lng.toFixed(6);
        }
        
        function getCurrentLocation() {
            console.log('getCurrentLocation called');
            
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by this browser.');
                return;
            }
            
            // Show loading message
            alert('Getting your location... Please allow location access.');
            
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    console.log('Location found:', position.coords);
                    const pos = {
                        lat: position.coords.latitude,
                        lng: position.coords.longitude
                    };
                    map.setView([pos.lat, pos.lng], 16);
                    placeMarker(pos);
                    alert('Location set successfully!');
                },
                function(error) {
                    console.error('Geolocation error:', error);
                    let errorMsg = 'Unable to get your location. ';
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorMsg += 'Please allow location access and try again.';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMsg += 'Location information is unavailable.';
                            break;
                        case error.TIMEOUT:
                            errorMsg += 'Location request timed out.';
                            break;
                        default:
                            errorMsg += 'An unknown error occurred.';
                            break;
                    }
                    alert(errorMsg);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 60000
                }
            );
        }
        
        // Initialize map when page loads
        window.addEventListener('load', function() {
            initMap();
        });
        </script>
        
        <h2>Existing Residents</h2>
        <table>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>House No</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($customers as $customer): ?>
            <tr>
                <td><?= $customer['name'] ?></td>
                <td><?= $customer['email'] ?></td>
                <td><?= $customer['phone'] ?></td>
                <td><?= $customer['house_number'] ?></td>
                <td><?= $customer['is_active'] ? 'Active' : 'Inactive' ?></td>
                <td><a href="edit_customer.php?id=<?= $customer['id'] ?>" style="background: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px;">Edit</a></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>
</html>