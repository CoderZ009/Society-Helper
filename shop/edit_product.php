<?php
session_start();
if (!isset($_SESSION['shop_id'])) header('Location: login.php');
require_once '../config/database.php';

$shop_id = $_SESSION['shop_id'];
$product_id = $_GET['id'] ?? 0;

// Handle product update
if (isset($_POST['action']) && $_POST['action'] == 'update') {
    try {
        $unit = $_POST['unit_quantity'] . ' ' . $_POST['unit_type'];
        $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
        $stmt = $pdo->prepare("UPDATE products SET name = ?, description = ?, price = ?, unit = ?, category_id = ? WHERE id = ? AND shop_id = ?");
        $stmt->execute([$_POST['name'], $_POST['description'], $_POST['price'], $unit, $category_id, $product_id, $shop_id]);
        
        // Update bulk pricing
        $stmt = $pdo->prepare("DELETE FROM product_bulk_pricing WHERE product_id = ?");
        $stmt->execute([$product_id]);
        
        if (isset($_POST['bulk_quantities']) && isset($_POST['bulk_prices'])) {
            for ($i = 0; $i < count($_POST['bulk_quantities']); $i++) {
                if (!empty($_POST['bulk_quantities'][$i]) && !empty($_POST['bulk_prices'][$i])) {
                    $stmt = $pdo->prepare("INSERT INTO product_bulk_pricing (product_id, quantity_multiplier, price) VALUES (?, ?, ?)");
                    $stmt->execute([$product_id, $_POST['bulk_quantities'][$i], $_POST['bulk_prices'][$i]]);
                }
            }
        }
        
        header('Location: products.php');
        exit;
    } catch (Exception $e) {
        $error = "Error updating product: " . $e->getMessage();
    }
}

// Get product details
try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND shop_id = ?");
    $stmt->execute([$product_id, $shop_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        header('Location: products.php');
        exit;
    }
    
    // Get bulk pricing
    $stmt = $pdo->prepare("SELECT * FROM product_bulk_pricing WHERE product_id = ? ORDER BY quantity_multiplier");
    $stmt->execute([$product_id]);
    $bulk_pricing = $stmt->fetchAll();
} catch (Exception $e) {
    header('Location: products.php');
    exit;
}

// Get categories
try {
    $stmt = $pdo->prepare("SELECT * FROM shop_categories WHERE shop_id = ? ORDER BY name");
    $stmt->execute([$shop_id]);
    $categories = $stmt->fetchAll();
} catch (Exception $e) {
    $categories = [];
}

// Parse unit
$unit_parts = explode(' ', $product['unit']);
$unit_quantity = $unit_parts[0] ?? '1';
$unit_type = $unit_parts[1] ?? 'pcs';
?>
<!DOCTYPE html>
<html>
<head><title>Edit Product</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>"></head>
<body>
<nav><h1>Edit Product</h1><a href="products.php">← Back to Products</a><a href="logout.php">Logout</a></nav>
<div class="container">
    <?php if (isset($error)): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <input type="hidden" name="action" value="update">
        <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" placeholder="Product Name" required>
        <textarea name="description" placeholder="Description"><?= htmlspecialchars($product['description']) ?></textarea>
        
        <select name="category_id" style="width: 100%; padding: 8px; margin: 10px 0; border: 1px solid #ccc; border-radius: 4px;">
            <option value="">Select Category (Optional)</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= $category['id'] ?>" <?= $product['category_id'] == $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name']) ?></option>
            <?php endforeach; ?>
        </select>
        
        <div style="display: flex; gap: 10px; align-items: center; margin: 10px 0;">
            <span>₹</span>
            <input type="number" step="0.01" name="price" value="<?= $product['price'] ?>" required style="flex: 1;">
            <span>per</span>
            <input type="number" step="0.01" name="unit_quantity" value="<?= $unit_quantity ?>" required style="width: 80px;">
            <select name="unit_type" id="unit_type" required style="flex: 1;" onchange="toggleBulkPricing()">
                <option value="kg" <?= $unit_type == 'kg' ? 'selected' : '' ?>>kg</option>
                <option value="gm" <?= $unit_type == 'gm' ? 'selected' : '' ?>>gm</option>
                <option value="ltr" <?= $unit_type == 'ltr' ? 'selected' : '' ?>>ltr</option>
                <option value="ml" <?= $unit_type == 'ml' ? 'selected' : '' ?>>ml</option>
                <option value="pcs" <?= $unit_type == 'pcs' ? 'selected' : '' ?>>pcs</option>
                <option value="dozen" <?= $unit_type == 'dozen' ? 'selected' : '' ?>>dozen</option>
                <option value="pack" <?= $unit_type == 'pack' ? 'selected' : '' ?>>pack</option>
                <option value="box" <?= $unit_type == 'box' ? 'selected' : '' ?>>box</option>
                <option value="bottle" <?= $unit_type == 'bottle' ? 'selected' : '' ?>>bottle</option>
            </select>
        </div>
        
        <div id="bulk_pricing_section" style="margin: 15px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; background: #333; color: white;">
            <h4 style="margin: 0 0 10px 0;">Bulk Quantity Pricing</h4>
            <div id="bulk_pricing_container"></div>
            <button type="button" onclick="addBulkPricing()" style="background: #28a745; color: white; border: none; padding: 5px 10px; border-radius: 3px; margin-top: 10px;">+ Add More Bulk Quantity</button>
        </div>
        
        <button type="submit" onclick="return validateForm()">Update Product</button>
    </form>
</div>

<script>
const existingBulkPricing = <?= json_encode($bulk_pricing) ?>;

function toggleBulkPricing() {
    generateBulkPricing();
}

function generateBulkPricing() {
    const container = document.getElementById('bulk_pricing_container');
    const unitQuantity = parseFloat(document.querySelector('input[name="unit_quantity"]').value) || 1;
    const unitType = document.getElementById('unit_type').value;
    
    container.innerHTML = '';
    
    // Add existing bulk pricing
    const existingMultipliers = new Set();
    existingBulkPricing.forEach(bulk => {
        existingMultipliers.add(parseInt(bulk.quantity_multiplier));
        addBulkPricingRow(bulk.quantity_multiplier, unitQuantity, unitType, bulk.price);
    });
    
    // Add default multipliers if they don't exist
    for (let multiplier = 5; multiplier <= 20; multiplier += 5) {
        if (!existingMultipliers.has(multiplier)) {
            addBulkPricingRow(multiplier, unitQuantity, unitType);
        }
    }
}

function addBulkPricing() {
    const unitQuantity = parseFloat(document.querySelector('input[name="unit_quantity"]').value) || 1;
    const unitType = document.getElementById('unit_type').value;
    const rows = document.querySelectorAll('#bulk_pricing_container > div');
    const lastMultiplier = rows.length > 0 ? 20 + (rows.length - 4) * 5 : 20;
    
    addBulkPricingRow(lastMultiplier + 5, unitQuantity, unitType);
}

function addBulkPricingRow(multiplier, unitQuantity, unitType, price = '') {
    const container = document.getElementById('bulk_pricing_container');
    const totalQuantity = multiplier * unitQuantity;
    const isRemovable = multiplier > 20;
    
    const row = document.createElement('div');
    row.style.cssText = 'display: flex; gap: 10px; align-items: center; margin: 5px 0;';
    row.innerHTML = '<span>₹</span>' +
        '<input type="number" step="0.01" name="bulk_prices[]" value="' + price + '" placeholder="Price" ' + (multiplier <= 20 ? 'required' : '') + ' style="flex: 1;">' +
        '<span>for ' + multiplier + ' x ' + unitQuantity + ' ' + unitType + ' (' + totalQuantity + ' ' + unitType + ')</span>' +
        '<input type="hidden" name="bulk_quantities[]" value="' + multiplier + '">' +
        (isRemovable ? '<button type="button" onclick="this.parentElement.remove()" style="background: #dc3545; color: white; border: none; padding: 3px 8px; border-radius: 3px;">×</button>' : '<span style="width: 24px;"></span>');
    
    container.appendChild(row);
}

function validateForm() {
    const bulkPrices = document.querySelectorAll('#bulk_pricing_container input[name="bulk_prices[]"]');
    const bulkQuantities = document.querySelectorAll('#bulk_pricing_container input[name="bulk_quantities[]"]');
    
    const mandatoryMultipliers = [5, 10, 15, 20];
    const existingMultipliers = [];
    
    for (let i = 0; i < bulkQuantities.length; i++) {
        const multiplier = parseInt(bulkQuantities[i].value);
        const price = bulkPrices[i].value;
        
        existingMultipliers.push(multiplier);
        
        if (mandatoryMultipliers.includes(multiplier) && (!price || price <= 0)) {
            alert('Please enter a valid price for ' + multiplier + 'x bulk quantity.');
            bulkPrices[i].focus();
            return false;
        }
    }
    
    for (let multiplier of mandatoryMultipliers) {
        if (!existingMultipliers.includes(multiplier)) {
            alert('Missing bulk pricing for ' + multiplier + 'x multiplier.');
            return false;
        }
    }
    
    return true;
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    generateBulkPricing();
    
    // Update bulk pricing when unit quantity changes
    const unitQuantityInput = document.querySelector('input[name="unit_quantity"]');
    if (unitQuantityInput) {
        unitQuantityInput.addEventListener('input', function() {
            generateBulkPricing();
        });
    }
});
</script>
</body>
</html>