<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/database.php';
require_once '../config/token_auth.php';

// Check if already logged in via token
if ($user_id = checkTokenAuth('society_admin')) {
    $_SESSION['society_id'] = $user_id;
    header('Location: dashboard.php');
    exit;
}

if ($_POST) {
    $society_name = $_POST['society_name'];
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM societies WHERE name = ?");
    $stmt->execute([$society_name]);
    $society = $stmt->fetch();
    
    if ($society && password_verify($password, $society['admin_password'])) {
        $_SESSION['society_id'] = $society['id'];
        $_SESSION['society_name'] = $society['name'];
        
        // Create and set token
        $token = createLoginToken('society_admin', $society['id']);
        setTokenCookie($token, 'society_admin');
        
        header('Location: dashboard.php');
        exit;
    }
    $error = "Invalid credentials";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Society Admin Login</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2>🏢 Society Admin Login</h2>
            <?php if (isset($error)): ?>
                <div class="notification error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="society_name">Society Name</label>
                    <input type="text" id="society_name" name="society_name" placeholder="Enter society name" required>
                </div>
                <div class="form-group">
                    <label for="password">Society Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter society password" required>
                </div>
                <button type="submit" class="btn-primary">🚀 Login</button>
            </form>
            
            <div class="auth-links">
                <p style="color:#333 !important;">Don't have a society account? <a href="register.php">Register New Society</a></p>
                <p><a href="../index.php">← Back to Home</a></p>
            </div>
        </div>
    </div>
</body>
</html>