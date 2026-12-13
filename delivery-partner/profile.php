<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['partner_id'])) {
    header('Location: login.php');
    exit();
}

$partner_id = $_SESSION['partner_id'];
$message = '';
$error = '';

// Handle form submission
if ($_POST) {


    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    try {
        // Get current user data
        $stmt = $pdo->prepare("SELECT * FROM delivery_partners WHERE id = ?");
        $stmt->execute([$partner_id]);
        $user = $stmt->fetch();
        
        // Validate current password if new password is provided
        if (!empty($new_password)) {
            if (empty($current_password) || !password_verify($current_password, $user['password'])) {
                $error = 'Current password is incorrect';
            } elseif ($new_password !== $confirm_password) {
                $error = 'New passwords do not match';
            } elseif (strlen($new_password) < 6) {
                $error = 'New password must be at least 6 characters';
            }
        }
        

        
        if (empty($error) && !empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE delivery_partners SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $partner_id]);
            $message = 'Password updated successfully!';
        }
    } catch (Exception $e) {
        $error = 'Failed to update profile';
    }
}

// Get current user data
$stmt = $pdo->prepare("SELECT * FROM delivery_partners WHERE id = ?");
$stmt->execute([$partner_id]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Profile - Partner Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <style>
        .profile-container { max-width: 700px; margin: 50px auto; padding: 30px; background: white; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; }
        .form-group textarea { height: 80px; resize: vertical; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .password-section { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .readonly-section { background: #e9ecef; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .btn-update { width: 100%; padding: 15px; background: #27ae60; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; }
        .btn-update:hover { background: #219a52; }
        .message { padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .readonly { background: #f8f9fa; color: #6c757d; }
        .status-badge { padding: 5px 15px; border-radius: 20px; color: white; font-size: 12px; font-weight: bold; }
        .verified { background: #27ae60; }
        .pending { background: #f39c12; }
    </style>
</head>
<body>
    <header>
        <nav>
            <h1><a href="../index.php">Helper Profile</a></h1>
            <div>
                <a href="dashboard.php">Dashboard</a>
                <a href="order_history.php">Order History</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <main class="profile-container">
        <h2 style="color:#333 !important;">👤 Manage Profile</h2>
        
        <?php if ($message): ?>
            <div class="message success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>

        <h3 style="color:#333 !important;">Helper Details</h3>
        <p style="color:#333 !important;"><strong>Name:</strong> <?= htmlspecialchars($user['name']) ?></p>
        <p style="color:#333 !important;"><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
        <p style="color:#333 !important;"><strong>Phone:</strong> <?= htmlspecialchars($user['phone']) ?></p>
        
        <form method="POST">



            <div class="password-section">
                <h3 style="color:#333 !important;">🔒 Change Password (Optional)</h3>
                <p style="color: #6c757d; margin-bottom: 15px;">Leave blank to keep current password</p>
                
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" placeholder="Enter current password">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Enter new password (min 6 characters)">
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-update">💾 Update Password</button>
        </form>


    </main>
</body>
</html>