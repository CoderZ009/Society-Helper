<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

require_once '../config/database.php';

if ($_POST) {
    $customer_id = $_SESSION['customer_id'];
    $product_id = $_POST['product_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM cart WHERE customer_id = ? AND product_id = ?");
        $stmt->execute([$customer_id, $product_id]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>