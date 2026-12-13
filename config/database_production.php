<?php
// Production database configuration for InfinityFree
$host = 'sql200.epizy.com'; // Replace with your InfinityFree MySQL hostname
$dbname = 'epiz_XXXXXXXX_society'; // Replace with your database name from InfinityFree
$username = 'epiz_XXXXXXXX'; // Replace with your database username from InfinityFree
$password = 'your_db_password'; // Replace with your database password from InfinityFree

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>