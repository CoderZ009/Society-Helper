<?php
function generateAuthData($user_type, $user_id) {
    return json_encode([
        'user_type' => $user_type,
        'user_id' => $user_id,
        'expires' => time() + (7 * 24 * 60 * 60) // 7 days
    ]);
}

function createLoginToken($user_type, $user_id) {
    global $pdo;
    
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', time() + (7 * 24 * 60 * 60)); // 7 days
    
    // Create login_tokens table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        token VARCHAR(64) UNIQUE,
        user_type VARCHAR(20),
        user_id INT,
        expires DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $stmt = $pdo->prepare("INSERT INTO login_tokens (token, user_type, user_id, expires) VALUES (?, ?, ?, ?)");
    $stmt->execute([$token, $user_type, $user_id, $expires]);
    
    return $token;
}

function setTokenCookie($token, $user_type) {
    $cookie_name = 'auth_' . $user_type;
    setcookie($cookie_name, $token, time() + (7 * 24 * 60 * 60), '/', '', false, true);
}

function checkTokenAuth($user_type) {
    global $pdo;
    
    $cookie_name = 'auth_' . $user_type;
    if (!isset($_COOKIE[$cookie_name])) {
        return false;
    }
    
    $token = $_COOKIE[$cookie_name];
    
    try {
        $stmt = $pdo->prepare("SELECT user_id FROM login_tokens WHERE token = ? AND user_type = ? AND expires > NOW()");
        $stmt->execute([$token, $user_type]);
        $result = $stmt->fetch();
        
        if ($result) {
            return $result['user_id'];
        }
    } catch (Exception $e) {
        // Table might not exist yet, return false
        return false;
    }
    
    return false;
}
?>