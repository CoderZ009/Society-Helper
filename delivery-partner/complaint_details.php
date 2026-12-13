<?php
session_start();
if (!isset($_SESSION['partner_id'])) header('Location: login.php');
require_once '../config/database.php';

$complaint_id = $_GET['id'];
$partner_id = $_SESSION['partner_id'];

if ($_POST['action'] == 'update_status') {
    $stmt = $pdo->prepare("UPDATE complaints SET status = ?, delivery_partner_id = ? WHERE id = ?");
    $stmt->execute([$_POST['status'], $partner_id, $complaint_id]);
    $success = "Status updated successfully";
}

$stmt = $pdo->prepare("
    SELECT c.*, cu.name as customer_name, cu.house_number, cu.phone, cu.house_lat, cu.house_lng, cu.email
    FROM complaints c 
    JOIN customers cu ON c.customer_id = cu.id 
    WHERE c.id = ?
");
$stmt->execute([$complaint_id]);
$complaint = $stmt->fetch();
?>
<!DOCTYPE html>
<html>
<head><title>Complaint Details</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>"></head>
<body>
<nav>
<h1>Complaint Details</h1>
<a href="complaints.php">Back</a>
<a href="dashboard.php">Dashboard</a>
</nav>
<div class="container">
<?php if (isset($success)): ?>
<div class="success"><?= $success ?></div>
<?php endif; ?>

<div class="complaint-details">
<h3><?= $complaint['subject'] ?></h3>
<p><strong>Customer:</strong> <?= $complaint['customer_name'] ?></p>
<p><strong>House No:</strong> <?= $complaint['house_number'] ?></p>
<p><strong>Phone:</strong> <?= $complaint['phone'] ?></p>
<p><strong>Email:</strong> <?= $complaint['email'] ?></p>
<p><strong>Status:</strong> <?= ucfirst($complaint['status']) ?></p>
<p><strong>Filed On:</strong> <?= date('M j, Y H:i', strtotime($complaint['created_at'])) ?></p>

<h4>Problem Description</h4>
<p><?= nl2br($complaint['description']) ?></p>

<?php if ($complaint['images']): ?>
<h4>Attached Media</h4>
<?php 
$media_files = explode(',', $complaint['images']);
foreach ($media_files as $file): 
    if (trim($file)): 
        $file_path = "../uploads/complaint/" . trim($file);
        $file_ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
            <img src="<?= $file_path ?>" style="max-width: 400px; margin: 10px; border: 1px solid #ddd; border-radius: 4px;">
        <?php elseif (in_array($file_ext, ['mp4', 'avi', 'mov', 'wmv'])): ?>
            <video controls style="max-width: 400px; margin: 10px; border: 1px solid #ddd; border-radius: 4px;">
                <source src="<?= $file_path ?>" type="video/<?= $file_ext ?>">
            </video>
        <?php endif;
    endif;
endforeach; ?>
<?php endif; ?>

<?php if ($complaint['house_lat'] && $complaint['house_lng']): ?>
<h4>Customer Location</h4>
<div id="map" style="height: 300px; margin: 10px 0; border: 1px solid #ddd; border-radius: 4px;"></div>
<p style="font-size: 12px; color: #666;">📍 Lat: <?= $complaint['house_lat'] ?>, Lng: <?= $complaint['house_lng'] ?></p>
<div style="margin: 10px 0;">
    <a href="https://www.google.com/maps/dir/?api=1&destination=<?= $complaint['house_lat'] ?>,<?= $complaint['house_lng'] ?>" 
       target="_blank" 
       style="background: #007bff; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin-right: 10px;">🧭 Navigate to Customer</a>
    <a href="tel:<?= $complaint['phone'] ?>" 
       style="background: #28a745; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px;">📞 Call Customer</a>
</div>
<?php else: ?>
<h4>Customer Location</h4>
<p style="color: #666;">📍 Location not available</p>
<?php endif; ?>

<h4>Update Status</h4>
<form method="POST">
<input type="hidden" name="action" value="update_status">
<select name="status" required>
<option value="open" <?= $complaint['status'] == 'open' ? 'selected' : '' ?>>Open</option>
<option value="in_progress" <?= $complaint['status'] == 'in_progress' ? 'selected' : '' ?>>In Progress</option>
<option value="resolved" <?= $complaint['status'] == 'resolved' ? 'selected' : '' ?>>Resolved</option>
<option value="closed" <?= $complaint['status'] == 'closed' ? 'selected' : '' ?>>Closed</option>
</select>
<button type="submit">Update Status</button>
</form>
</div>
</div>

<?php if ($complaint['house_lat'] && $complaint['house_lng']): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
window.addEventListener('load', function() {
    const location = [<?= $complaint['house_lat'] ?>, <?= $complaint['house_lng'] ?>];
    const map = L.map('map').setView(location, 16);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);
    
    const customerIcon = L.divIcon({
        html: '<div style="background:#e74c3c;width:25px;height:25px;border-radius:50%;border:3px solid white;box-shadow:0 2px 5px rgba(0,0,0,0.3);display:flex;align-items:center;justify-content:center;color:white;font-weight:bold;font-size:12px;">🏠</div>',
        iconSize: [25, 25],
        className: 'custom-marker'
    });
    
    L.marker(location, {icon: customerIcon})
        .addTo(map)
        .bindPopup('<b>🏠 Customer Location</b><br><?= htmlspecialchars($complaint['customer_name']) ?><br>House: <?= htmlspecialchars($complaint['house_number']) ?>');
});
</script>
<?php endif; ?>

</body>
</html>