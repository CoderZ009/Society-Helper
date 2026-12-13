<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/database.php';
require_once '../config/token_auth.php';

// Check if already logged in via token
if ($user_id = checkTokenAuth('delivery_partner')) {
    $_SESSION['partner_id'] = $user_id;
    header('Location: dashboard.php');
    exit;
}

if ($_POST) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM delivery_partners WHERE email = ?");
    $stmt->execute([$email]);
    $partner = $stmt->fetch();
    
    if ($partner && password_verify($password, $partner['password'])) {
        $_SESSION['partner_id'] = $partner['id'];
        $_SESSION['partner_name'] = $partner['name'];
        
        // Create and set token
        $token = createLoginToken('delivery_partner', $partner['id']);
        setTokenCookie($token, 'delivery_partner');
        
        header('Location: dashboard.php');
        exit;
    }
    $error = "Invalid credentials";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Helper Login</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2>🚚 Helper Login</h2>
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
                <p style="color:#333 !important;"><em>Account registered by society admin only</em></p>
                <p><a href="../index.php">← Back to Home</a></p>
            </div>
        </div>
    </div>
</body>
</html>