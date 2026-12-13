<?php
session_start();
if (!isset($_SESSION['customer_id'])) exit;

require_once '../config/database.php';

if ($_POST) {
    $customer_id = $_SESSION['customer_id'];
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    
    if ($quantity > 0) {
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE customer_id = ? AND product_id = ?");
        $stmt->execute([$quantity, $customer_id, $product_id]);
    } else {
        $stmt = $pdo->prepare("DELETE FROM cart WHERE customer_id = ? AND product_id = ?");
        $stmt->execute([$customer_id, $product_id]);
    }
}
?>