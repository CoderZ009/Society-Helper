<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['partner_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['is_available'])) {
    echo json_encode(['success' => false, 'error' => 'Availability status required']);
    exit();
}

$partner_id = $_SESSION['partner_id'];
$is_available = $input['is_available'] ? 1 : 0;

try {
    $stmt = $pdo->prepare("UPDATE delivery_partners SET is_available = ? WHERE id = ?");
    $stmt->execute([$is_available, $partner_id]);
    
    $status = $is_available ? 'online' : 'offline';
    echo json_encode([
        'success' => true, 
        'message' => "Status updated to {$status}",
        'is_available' => $is_available
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
?>