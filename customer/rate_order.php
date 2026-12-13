<?php
session_start();
if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php');
    exit;
}
require_once '../config/database.php';

$customer_id = $_SESSION['customer_id'];
$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    header('Location: dashboard.php');
    exit;
}

// Handle rating submission
if (isset($_POST['action'])) {
    try {

        
        // Get order details
        $stmt = $pdo->prepare("SELECT shop_id, delivery_partner_id FROM orders WHERE id = ? AND customer_id = ?");
        $stmt->execute([$order_id, $customer_id]);
        $order = $stmt->fetch();
        
        if (!$order) {
            throw new Exception("Order not found");
        }
        
        if ($_POST['action'] == 'rate_shop') {
            // Rate Shop
            $stmt = $pdo->prepare("INSERT INTO shop_ratings (order_id, customer_id, shop_id, rating, review) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$order_id, $customer_id, $order['shop_id'], $_POST['rating'], $_POST['review']]);
            $success = "Shop rating submitted successfully!";
        } 
        elseif ($_POST['action'] == 'rate_delivery') {
            // Rate Delivery Partner
            if (!$order['delivery_partner_id']) {
                throw new Exception("No delivery partner assigned to this order");
            }
            $stmt = $pdo->prepare("INSERT INTO delivery_ratings (order_id, customer_id, delivery_partner_id, rating, review) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$order_id, $customer_id, $order['delivery_partner_id'], $_POST['rating'], $_POST['review']]);
            $success = "Delivery rating submitted successfully!";
        }
        
    } catch (Exception $e) {
        $error = "Error submitting rating: " . $e->getMessage();
    }
}

// Get order details with ratings
try {
    $stmt = $pdo->prepare("
        SELECT o.*, s.name as shop_name, dp.name as partner_name,
               sr.rating as shop_rating, dr.rating as delivery_rating
        FROM orders o 
        LEFT JOIN shops s ON o.shop_id = s.id
        LEFT JOIN delivery_partners dp ON o.delivery_partner_id = dp.id 
        LEFT JOIN shop_ratings sr ON o.id = sr.order_id AND sr.customer_id = ?
        LEFT JOIN delivery_ratings dr ON o.id = dr.order_id AND dr.customer_id = ?
        WHERE o.id = ? AND o.customer_id = ?
    ");
    $stmt->execute([$customer_id, $customer_id, $order_id, $customer_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        header('Location: dashboard.php');
        exit;
    }
} catch (Exception $e) {
    $error = "Error loading order: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Rate Order #<?= $order['id'] ?></title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <style>
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .success { background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .rating-card { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #007bff; }
        .rating-card.completed { border-left-color: #28a745; background: #d4edda; }
        .rating-stars { font-size: 24px; margin: 10px 0; }
        .rating-stars input { display: none; }
        .rating-stars label { color: #ddd; cursor: pointer; margin: 0 2px; }
        .rating-stars input:checked ~ label, .rating-stars label:hover { color: #ffc107; }
        form input, form textarea, form button { width: 100%; padding: 8px; margin: 5px 0; border: 1px solid #ccc; border-radius: 4px; }
        form button { background: #007bff; color: white; cursor: pointer; }
        .order-info { background: #e9ecef; padding: 15px; border-radius: 8px; margin: 15px 0; }
        .already-rated { color: #28a745; font-weight: bold; }
    </style>
</head>
<body>
    <nav>
        <h1>Rate Your Order</h1>
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
    
    <div class="container">
        <?php if (isset($success)): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>
        
        <div class="order-info"  style="color:#333 !important;">
            <h3>📦 Order #<?= $order['id'] ?></h3>
            <p><strong>Shop:</strong> <?= htmlspecialchars($order['shop_name']) ?></p>
            <p><strong>Delivery Partner:</strong> <?= htmlspecialchars($order['partner_name'] ?? 'Not assigned') ?></p>
            <p><strong>Total Amount:</strong> ₹<?= number_format($order['total_amount'], 2) ?></p>
            <p><strong>Status:</strong> <?= ucfirst($order['status']) ?></p>
        </div>
        
        <!-- Shop Rating -->
        <div class="rating-card <?= $order['shop_rating'] ? 'completed' : '' ?>">
            <h3 style="color:#333 !important;">🏪 Rate Shop: <?= htmlspecialchars($order['shop_name']) ?></h3>
            
            <?php if ($order['shop_rating']): ?>
                <div class="already-rated">
                    ✅ Already rated: <?= $order['shop_rating'] ?>/5 stars
                </div>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="action" value="rate_shop">
                    
                    <label style="color:#333 !important;">Shop Rating:</label>
                    <div class="rating-stars">
                        <input type="radio" name="rating" value="5" id="shop_star5" required>
                        <label for="shop_star5">⭐</label>
                        <input type="radio" name="rating" value="4" id="shop_star4">
                        <label for="shop_star4">⭐</label>
                        <input type="radio" name="rating" value="3" id="shop_star3">
                        <label for="shop_star3">⭐</label>
                        <input type="radio" name="rating" value="2" id="shop_star2">
                        <label for="shop_star2">⭐</label>
                        <input type="radio" name="rating" value="1" id="shop_star1">
                        <label for="shop_star1">⭐</label>
                    </div>
                    
                    <textarea name="review" placeholder="How was the shop service, product quality, etc.?" rows="3"></textarea>
                    
                    <button type="submit">Submit Shop Rating</button>
                </form>
            <?php endif; ?>
        </div>
        
        <!-- Delivery Rating -->
        <?php if ($order['partner_name']): ?>
        <div class="rating-card <?= $order['delivery_rating'] ? 'completed' : '' ?>">
            <h3 style="color:#333 !important;">🚚 Rate Delivery: <?= htmlspecialchars($order['partner_name']) ?></h3>
            
            <?php if ($order['delivery_rating']): ?>
                <div class="already-rated">
                    ✅ Already rated: <?= $order['delivery_rating'] ?>/5 stars
                </div>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="action" value="rate_delivery">
                    
                    <label>Delivery Rating:</label>
                    <div class="rating-stars">
                        <input type="radio" name="rating" value="5" id="delivery_star5" required>
                        <label for="delivery_star5">⭐</label>
                        <input type="radio" name="rating" value="4" id="delivery_star4">
                        <label for="delivery_star4">⭐</label>
                        <input type="radio" name="rating" value="3" id="delivery_star3">
                        <label for="delivery_star3">⭐</label>
                        <input type="radio" name="rating" value="2" id="delivery_star2">
                        <label for="delivery_star2">⭐</label>
                        <input type="radio" name="rating" value="1" id="delivery_star1">
                        <label for="delivery_star1">⭐</label>
                    </div>
                    
                    <textarea name="review" placeholder="How was the delivery service, punctuality, behavior, etc.?" rows="3"></textarea>
                    
                    <button type="submit">Submit Delivery Rating</button>
                </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <div style="text-align: center; margin: 30px 0;">
            <a href="dashboard.php" style="background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>