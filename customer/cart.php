<?php
session_start();
if (!isset($_SESSION['customer_id'])) header('Location: login.php');
require_once '../config/database.php';

$customer_id = $_SESSION['customer_id'];

// Get cart items
try {
    $stmt = $pdo->prepare("
        SELECT c.*, p.name, p.price, p.unit, s.name as shop_name 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        JOIN shops s ON p.shop_id = s.id 
        WHERE c.customer_id = ?
    ");
    $stmt->execute([$customer_id]);
    $cart_items = $stmt->fetchAll();
} catch (Exception $e) {
    $cart_items = [];
    $error = "Unable to load cart: " . $e->getMessage();
}

$total = 0;
if (!empty($cart_items)) {
    foreach ($cart_items as $item) {
        $total += $item['price'] * $item['quantity'];
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Shopping Cart</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>"></head>
<body>
<nav>
<h1>Shopping Cart</h1>
<a href="dashboard.php">Dashboard</a>
<a href="browse_shops.php">Continue Shopping</a>
<a href="logout.php">Logout</a>
</nav>
<div class="container">
    <h2>Your Cart</h2>
    
    <?php if (isset($error)): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin: 10px 0;">
            <?= $error ?>
        </div>
    <?php endif; ?>
    
    <?php if (empty($cart_items)): ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <h3>🛒 Your Cart is Empty</h3>
            <p>Add some products to your cart to get started!</p>
            <a href="dashboard.php" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;">Continue Shopping</a>
        </div>
    <?php else: ?>
        <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
            <tr style="background: #f8f9fa;">
                <th style="padding: 10px; border: 1px solid #ddd;">Product</th>
                <th style="padding: 10px; border: 1px solid #ddd;">Shop</th>
                <th style="padding: 10px; border: 1px solid #ddd;">Price</th>
                <th style="padding: 10px; border: 1px solid #ddd;">Quantity</th>
                <th style="padding: 10px; border: 1px solid #ddd;">Total</th>
                <th style="padding: 10px; border: 1px solid #ddd;">Action</th>
            </tr>
            <?php foreach ($cart_items as $item): ?>
            <tr>
                <td style="padding: 10px; border: 1px solid #ddd;"><?= htmlspecialchars($item['name']) ?></td>
                <td style="padding: 10px; border: 1px solid #ddd;"><?= htmlspecialchars($item['shop_name']) ?></td>
                <td style="padding: 10px; border: 1px solid #ddd;">₹<?= number_format($item['price'], 2) ?><?= isset($item['unit']) && $item['unit'] ? ' per ' . htmlspecialchars($item['unit']) : '' ?></td>
                <td style="padding: 10px; border: 1px solid #ddd;">
                    <input type="number" value="<?= $item['quantity'] ?>" min="1" onchange="updateQuantity(<?= $item['product_id'] ?>, this.value)" style="width: 60px; padding: 5px; border: 1px solid #ccc; border-radius: 3px;">
                </td>
                <td style="padding: 10px; border: 1px solid #ddd;">₹<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                <td style="padding: 10px; border: 1px solid #ddd;">
                    <button onclick="removeItem(<?= $item['product_id'] ?>)" style="background: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;">🗑️ Remove</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>

        <div style="text-align: right; margin: 2rem 0; padding: 20px; background: #f8f9fa; border-radius: 8px;">
            <h3 style="margin: 0 0 15px 0; color: #28a745;">Total: ₹<?= number_format($total, 2) ?></h3>
            <a href="checkout.php" style="background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; font-weight: bold;">💳 Proceed to Checkout</a>
        </div>
<?php endif; ?>
</div>

<script>
function updateQuantity(productId, quantity) {
    fetch('update_cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `product_id=${productId}&quantity=${quantity}`
    }).then(() => location.reload());
}

function removeItem(productId) {
    fetch('remove_from_cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `product_id=${productId}`
    }).then(() => location.reload());
}
</script>
</body>
</html>