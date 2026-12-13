<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/database.php';
require_once '../config/token_auth.php';

// Check if already logged in via token
if ($user_id = checkTokenAuth('shop')) {
    $_SESSION['shop_id'] = $user_id;
    header('Location: dashboard.php');
    exit;
}

if ($_POST) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM shops WHERE email = ?");
    $stmt->execute([$email]);
    $shop = $stmt->fetch();
    
    if ($shop && password_verify($password, $shop['password'])) {
        $_SESSION['shop_id'] = $shop['id'];
        $_SESSION['shop_name'] = $shop['name'];
        
        // Create and set token
        $token = createLoginToken('shop', $shop['id']);
        setTokenCookie($token, 'shop');
        
        header('Location: dashboard.php');
        exit;
    }
    $error = "Invalid credentials";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Vendor Login</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2>🏪 Vendor Login</h2>
            <?php if (isset($error)): ?>
                <div class="notification error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>
                <button type="submit" class="btn-primary">🚀 Login</button>
            </form>
            
            <div class="auth-links">
                <p><a href="../index.php">← Back to Home</a></p>
            </div>
        </div>
    </div>
</body>
</html>