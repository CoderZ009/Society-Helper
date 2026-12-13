<?php
session_start();
if (!isset($_SESSION['customer_id'])) header('Location: login.php');
require_once '../config/database.php';

$customer_id = $_SESSION['customer_id'];

// Handle complaint submission
if (isset($_POST['action']) && $_POST['action'] == 'add') {
    try {
        // Get customer's society_id
        $stmt = $pdo->prepare("SELECT society_id FROM customers WHERE id = ?");
        $stmt->execute([$customer_id]);
        $customer = $stmt->fetch();
        
        if (!$customer) {
            throw new Exception("Customer not found");
        }
        
        $media_files = '';
        if (isset($_FILES['media']) && !empty($_FILES['media']['name'][0])) {
            $target_dir = "../uploads/complaint/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $uploaded_files = [];
            for ($i = 0; $i < count($_FILES['media']['name']); $i++) {
                if ($_FILES['media']['name'][$i]) {
                    $file_name = time() . '_' . $i . '_' . $_FILES['media']['name'][$i];
                    $file_path = $target_dir . $file_name;
                    if (move_uploaded_file($_FILES['media']['tmp_name'][$i], $file_path)) {
                        $uploaded_files[] = $file_name;
                    }
                }
            }
            $media_files = implode(',', $uploaded_files);
        }
        
        // Generate complaint number
        $complaint_number = 'CMP' . time();
        
        $stmt = $pdo->prepare("INSERT INTO complaints (complaint_number, customer_id, society_id, complaint_type, subject, description, images) VALUES (?, ?, ?, 'general', ?, ?, ?)");
        $stmt->execute([$complaint_number, $customer_id, $customer['society_id'], $_POST['subject'], $_POST['description'], $media_files]);
        $success = "Complaint filed successfully";
    } catch (Exception $e) {
        $error = "Error filing complaint: " . $e->getMessage();
    }
}

// Get complaints
try {
    $stmt = $pdo->prepare("SELECT * FROM complaints WHERE customer_id = ? ORDER BY created_at DESC");
    $stmt->execute([$customer_id]);
    $complaints = $stmt->fetchAll();
} catch (Exception $e) {
    $complaints = [];
    $db_error = "Unable to load complaints: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Complaints</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <style>
        .success { background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background: #f8f9fa; }
        form input, form textarea, form button { width: 100%; padding: 8px; margin: 5px 0; border: 1px solid #ccc; border-radius: 4px; }
        form button { background: #007bff; color: white; cursor: pointer; }
        form button:hover { background: #0056b3; }
    </style>
</head>
<body>
<nav>
<h1>My Complaints</h1>
<a href="dashboard.php">Dashboard</a>
<a href="logout.php">Logout</a>
</nav>
<div class="container">
<h2>File New Complaint</h2>
<?php if (isset($success)): ?>
    <div class="success"><?= $success ?></div>
<?php endif; ?>
<?php if (isset($error)): ?>
    <div class="error"><?= $error ?></div>
<?php endif; ?>
<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="action" value="add">
<input type="text" name="subject" placeholder="Subject" required>
<textarea name="description" placeholder="Describe your problem" required></textarea>
<label>Upload Images/Videos (Optional):</label>
<input type="file" name="media[]" multiple accept="image/*,video/*">
<button type="submit">File Complaint</button>
</form>

<h2>My Complaints</h2>
<?php if (isset($db_error)): ?>
    <div class="error"><?= $db_error ?></div>
<?php elseif (empty($complaints)): ?>
    <div style="text-align: center; padding: 40px; color: #666;">
        <h3>📝 No Complaints Found</h3>
        <p>You haven't filed any complaints yet. Use the form above to file your first complaint.</p>
    </div>
<?php else: ?>
    <table>
        <tr><th style="color:#333 !important;">Complaint #</th><th style="color:#333 !important;">Subject</th><th style="color:#333 !important;">Status</th><th style="color:#333 !important;">Filed On</th><th style="color:#333 !important;">Action</th></tr>
        <?php foreach ($complaints as $complaint): ?>
        <tr>
            <td><?= htmlspecialchars($complaint['complaint_number'] ?? '#' . $complaint['id']) ?></td>
            <td><?= htmlspecialchars($complaint['subject']) ?></td>
            <td><?= ucfirst($complaint['status']) ?></td>
            <td><?= date('M j, Y', strtotime($complaint['created_at'])) ?></td>
            <td>
                <?php if ($complaint['status'] == 'closed'): ?>
                    <a href="rate_complaint.php?complaint_id=<?= $complaint['id'] ?>" style="background: #28a745; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px;">⭐ Rate Service</a>
                <?php else: ?>
                    <span style="color: #666;">Pending</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
</div>
</body>
</html>