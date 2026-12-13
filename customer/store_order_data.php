<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $_SESSION['order_data'] = [
        'pickup_address' => $_POST['pickup_address'],
        'pickup_lat' => $_POST['pickup_lat'],
        'pickup_lng' => $_POST['pickup_lng'],
        'delivery_address' => $_POST['delivery_address'],
        'delivery_lat' => $_POST['delivery_lat'],
        'delivery_lng' => $_POST['delivery_lng'],
        'item_description' => $_POST['item_description']
    ];
    
    echo json_encode(['status' => 'success']);
}
?>