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

if ($_POST['action'] == 'add') {
    $stmt = $pdo->prepare("INSERT INTO shops (name, email, password, society_id, owner_name, phone, shop_address, shop_lat, shop_lng, category) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['name'], $_POST['email'], 
        password_hash($_POST['password'], PASSWORD_DEFAULT),
        $society_id, $_POST['owner_name'], $_POST['phone'], 
        $_POST['shop_address'], $_POST['shop_lat'], $_POST['shop_lng'], $_POST['category']
    ]);
    $success = "Vendor added successfully";
}

// Create shop type categories if they don't exist
$shop_types = [
    ['name' => 'Grocery Store', 'description' => 'General grocery and daily essentials'],
    ['name' => 'Vegetable Shop', 'description' => 'Fresh vegetables and fruits'],
    ['name' => 'Medical Store', 'description' => 'Medicines and healthcare products'],
    ['name' => 'Bakery', 'description' => 'Bread, cakes and baked goods'],
    ['name' => 'Dairy Shop', 'description' => 'Milk, yogurt and dairy products'],
    ['name' => 'Meat Shop', 'description' => 'Fresh meat and poultry'],
    ['name' => 'Electronics', 'description' => 'Electronic goods and accessories'],
    ['name' => 'Stationery', 'description' => 'Books, pens and office supplies'],
    ['name' => 'Hardware Store', 'description' => 'Tools and hardware items'],
    ['name' => 'General Store', 'description' => 'Mixed goods and services']
];

// Check if shop_types table exists, if not create it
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
        $stmt = $pdo->prepare("INSERT INTO shop_types (name, description) VALUES (?, ?)");
        foreach ($shop_types as $type) {
            $stmt->execute([$type['name'], $type['description']]);
        }
    }
} catch (Exception $e) {
    // Handle error silently
}

$stmt = $pdo->prepare("SELECT * FROM shop_types WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT s.*, s.category as shop_type_name 
    FROM shops s 
    WHERE s.society_id = ? 
    ORDER BY s.created_at DESC
");
$stmt->execute([$society_id]);
$shops = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Vendors</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <nav>
        <h1>Manage Vendors</h1>
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
    
    <div class="container">
        <h2>Add New Vendor</h2>
        <?php if (isset($success)): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <input type="text" name="name" placeholder="Vendor Name" required>
            <input type="email" name="email" placeholder="Vendor Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <input type="text" name="owner_name" placeholder="Owner Name" required>
            <input type="text" name="phone" placeholder="Phone" required>
            <textarea name="shop_address" placeholder="Vendor Address" required></textarea>
            
            <h4>Vendor Location</h4>
            <div id="shopMap" style="height: 300px; margin: 10px 0;"></div>
            <input type="number" step="any" name="shop_lat" id="shopLat" placeholder="Vendor Latitude">
            <input type="number" step="any" name="shop_lng" id="shopLng" placeholder="Vendor Longitude">
            <button type="button" onclick="getShopLocation()">Use Current Location</button>
            
            <select name="category" required>
                <option value="">Select Shop Type</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= htmlspecialchars($category['name']) ?>"><?= htmlspecialchars($category['name']) ?> - <?= htmlspecialchars($category['description']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Add Vendor</button>
        </form>
        
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
        let shopMap, shopMarker;
        
        function initShopMap() {
            shopMap = L.map('shopMap').setView([<?= $society['lat'] ?>, <?= $society['lng'] ?>], 15);
            
            // Add society marker
            L.marker([<?= $society['lat'] ?>, <?= $society['lng'] ?>])
                .addTo(shopMap)
                .bindPopup('<?= htmlspecialchars($society['name']) ?> (Society Location)')
                .openPopup();
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(shopMap);
            
            shopMap.on('click', function(e) {
                placeShopMarker(e.latlng);
            });
        }
        
        function placeShopMarker(location) {
            if (shopMarker) {
                shopMap.removeLayer(shopMarker);
            }
            shopMarker = L.marker([location.lat, location.lng]).addTo(shopMap);
            document.getElementById('shopLat').value = location.lat.toFixed(6);
            document.getElementById('shopLng').value = location.lng.toFixed(6);
        }
        
        function getShopLocation() {
            console.log('getShopLocation called');
            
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
                    shopMap.setView([pos.lat, pos.lng], 16);
                    placeShopMarker(pos);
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
            initShopMap();
        });
        </script>
        
        <h2>Existing Vendors</h2>
        <table>
            <tr>
                <th>Vendor Name</th>
                <th>Owner</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Shop Type</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($shops as $shop): ?>
            <tr>
                <td><?= $shop['name'] ?></td>
                <td><?= $shop['owner_name'] ?></td>
                <td><?= $shop['email'] ?></td>
                <td><?= $shop['phone'] ?></td>
                <td><?= $shop['shop_type_name'] ?: 'Uncategorized' ?></td>
                <td><?= $shop['is_active'] ? 'Active' : 'Inactive' ?></td>
                <td><a href="edit_shop.php?id=<?= $shop['id'] ?>" style="background: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px;">Edit</a></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>
</html>