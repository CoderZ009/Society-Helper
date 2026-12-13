<?php
session_start();
if (!isset($_SESSION['partner_id'])) exit;

require_once '../config/database.php';

if ($_POST && isset($_POST['lat']) && isset($_POST['lng'])) {
    $partner_id = $_SESSION['partner_id'];
    $lat = $_POST['lat'];
    $lng = $_POST['lng'];
    
    try {
        $stmt = $pdo->prepare("UPDATE delivery_partners SET current_lat = ?, current_lng = ?, last_location_update = NOW() WHERE id = ?");
        $stmt->execute([$lat, $lng, $partner_id]);
        echo "OK";
    } catch (Exception $e) {
        echo "Error";
    }
}
?>