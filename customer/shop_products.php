<?php
session_start();
if (!isset($_SESSION['customer_id'])) header('Location: login.php');
require_once '../config/database.php';

$shop_id = $_GET['shop_id'];
$customer_id = $_SESSION['customer_id'];

// Get shop details
try {
    $stmt = $pdo->prepare("SELECT * FROM shops WHERE id = ?");
    $stmt->execute([$shop_id]);
    $shop = $stmt->fetch();
    
    if (!$shop) {
        header('Location: dashboard.php');
        exit;
    }
} catch (Exception $e) {
    $error = "Shop not found";
    $shop = ['name' => 'Shop'];
}

// Get categories (use shop_categories table)
try {
    $stmt = $pdo->prepare("SELECT * FROM shop_categories ORDER BY name");
    $stmt->execute();
    $categories = $stmt->fetchAll();
} catch (Exception $e) {
    $categories = [];
}

// Get products with cart status
try {
    $stmt = $pdo->prepare("
        SELECT p.*, sc.name as category_name, c.quantity as cart_quantity
        FROM products p 
        LEFT JOIN shop_categories sc ON p.category_id = sc.id 
        LEFT JOIN cart c ON p.id = c.product_id AND c.customer_id = ?
        WHERE p.shop_id = ? AND p.is_in_stock = 1 
        ORDER BY sc.name, p.name
    ");
    $stmt->execute([$customer_id, $shop_id]);
    $products = $stmt->fetchAll();
} catch (Exception $e) {
    $products = [];
    $db_error = "Unable to load products";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?= htmlspecialchars($shop['name']) ?> - Products</title>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <style>
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; margin: 20px 0; }
        .product-card { background: white; border: 1px solid #ddd; border-radius: 8px; padding: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .price { font-size: 18px; font-weight: bold; color: #28a745; margin: 10px 0; }
        h3 { color: #ffffffff; border-bottom: 2px solid #007bff; padding-bottom: 5px; margin: 30px 0 15px 0; }
    </style>
</head>
<body>
<nav>
<h1><?= htmlspecialchars($shop['name']) ?></h1>
<a href="dashboard.php">Back</a>
<a href="cart.php">Cart</a>
<a href="logout.php">Logout</a>
</nav>
<div class="container">
    <h2>Products</h2>
    
    <?php if (isset($error)): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>
    
    <?php if (isset($db_error)): ?>
        <div class="error"><?= $db_error ?></div>
    <?php elseif (empty($products)): ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <h3>📦 No Products Available</h3>
            <p>This shop hasn't added any products yet. Please check back later!</p>
        </div>
    <?php else: ?>
        <?php 
        $current_category = '';
        foreach ($products as $product): 
            if ($product['category_name'] != $current_category):
                if ($current_category != '') echo '</div>';
                $current_category = $product['category_name'];
                echo '<h3>' . ($current_category ?: 'Uncategorized') . '</h3><div class="products-grid">';
            endif;
        ?>
        <div class="product-card">
            <h4><?= htmlspecialchars($product['name']) ?></h4>
            <?php if ($product['description']): ?>
                <p><?= htmlspecialchars($product['description']) ?></p>
            <?php endif; ?>
            <p class="price">₹<?= number_format($product['price'], 2) ?> per <?= htmlspecialchars($product['unit'] ?? '1 pcs') ?></p>
            <!-- Debug: Unit value = '<?= $product['unit'] ?? 'NULL' ?>' -->
            <div id="cart_section_<?= $product['id'] ?>" style="display: flex; gap: 0.5rem; align-items: center; margin-top: 10px;">
                <?php if ($product['cart_quantity']): ?>
                    <input type="number" id="qty_<?= $product['id'] ?>" value="<?= $product['cart_quantity'] ?>" min="1" max="10" onchange="updateCart(<?= $product['id'] ?>)" style="width: 60px; padding: 5px; border: 1px solid #ccc; border-radius: 3px;">
                    <button onclick="removeFromCart(<?= $product['id'] ?>)" style="background: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 3px; cursor: pointer;">❌ Remove</button>
                <?php else: ?>
                    <input type="number" id="qty_<?= $product['id'] ?>" value="1" min="1" max="10" style="width: 60px; padding: 5px; border: 1px solid #ccc; border-radius: 3px;">
                    <button onclick="addToCart(<?= $product['id'] ?>)" style="background: #28a745; color: white; border: none; padding: 8px 12px; border-radius: 3px; cursor: pointer;">🛒 Add to Cart</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if ($current_category != ''): ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
</div>

<script>
function addToCart(productId) {
    const quantity = document.getElementById('qty_' + productId).value;
    
    fetch('add_to_cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Switch to remove state with quantity changer
            document.getElementById('cart_section_' + productId).innerHTML = `
                <input type="number" id="qty_${productId}" value="${quantity}" min="1" max="10" onchange="updateCart(${productId})" style="width: 60px; padding: 5px; border: 1px solid #ccc; border-radius: 3px;">
                <button onclick="removeFromCart(${productId})" style="background: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 3px; cursor: pointer;">❌ Remove</button>
            `;
        }
    });
}

function updateCart(productId) {
    const quantity = document.getElementById('qty_' + productId).value;
    
    fetch('update_cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `product_id=${productId}&quantity=${quantity}`
    });
}

function removeFromCart(productId) {
    fetch('remove_from_cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `product_id=${productId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Switch to add state
            document.getElementById('cart_section_' + productId).innerHTML = `
                <input type="number" id="qty_${productId}" value="1" min="1" max="10" style="width: 60px; padding: 5px; border: 1px solid #ccc; border-radius: 3px;">
                <button onclick="addToCart(${productId})" style="background: #28a745; color: white; border: none; padding: 8px 12px; border-radius: 3px; cursor: pointer;">🛒 Add to Cart</button>
            `;
        }
    });
}
</script>
</body>
</html>