<?php
session_start();
if (!isset($_SESSION['shop_id'])) header('Location: login.php');
require_once '../config/database.php';

$shop_id = $_SESSION['shop_id'];

// Handle product addition
if (isset($_POST['action']) && $_POST['action'] == 'add') {
    try {
        $unit = $_POST['unit_quantity'] . ' ' . $_POST['unit_type'];
        $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
        $stmt = $pdo->prepare("INSERT INTO products (shop_id, name, description, price, unit, category_id, is_in_stock) VALUES (?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([$shop_id, $_POST['name'], $_POST['description'], $_POST['price'], $unit, $category_id]);
        $product_id = $pdo->lastInsertId();
        
        // Handle bulk pricing
        if (isset($_POST['bulk_quantities']) && isset($_POST['bulk_prices'])) {
            for ($i = 0; $i < count($_POST['bulk_quantities']); $i++) {
                if (!empty($_POST['bulk_quantities'][$i]) && !empty($_POST['bulk_prices'][$i])) {
                    $stmt = $pdo->prepare("INSERT INTO product_bulk_pricing (product_id, quantity_multiplier, price) VALUES (?, ?, ?)");
                    $stmt->execute([$product_id, $_POST['bulk_quantities'][$i], $_POST['bulk_prices'][$i]]);
                }
            }
        }
        
        $success = "Product added successfully";
    } catch (Exception $e) {
        $error = "Error adding product: " . $e->getMessage();
    }
}

// Handle stock toggle
if (isset($_POST['action']) && $_POST['action'] == 'toggle_stock') {
    try {
        $stmt = $pdo->prepare("UPDATE products SET is_in_stock = !is_in_stock WHERE id = ? AND shop_id = ?");
        $stmt->execute([$_POST['product_id'], $shop_id]);
        $success = "Stock status updated";
    } catch (Exception $e) {
        $error = "Error updating stock: " . $e->getMessage();
    }
}

// Handle product edit
if (isset($_POST['action']) && $_POST['action'] == 'edit') {
    try {
        $unit = $_POST['unit_quantity'] . ' ' . $_POST['unit_type'];
        $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
        $stmt = $pdo->prepare("UPDATE products SET name = ?, description = ?, price = ?, unit = ?, category_id = ? WHERE id = ? AND shop_id = ?");
        $stmt->execute([$_POST['name'], $_POST['description'], $_POST['price'], $unit, $category_id, $_POST['product_id'], $shop_id]);
        
        // Update bulk pricing
        $stmt = $pdo->prepare("DELETE FROM product_bulk_pricing WHERE product_id = ?");
        $stmt->execute([$_POST['product_id']]);
        
        if (isset($_POST['bulk_quantities']) && isset($_POST['bulk_prices'])) {
            for ($i = 0; $i < count($_POST['bulk_quantities']); $i++) {
                if (!empty($_POST['bulk_quantities'][$i]) && !empty($_POST['bulk_prices'][$i])) {
                    $stmt = $pdo->prepare("INSERT INTO product_bulk_pricing (product_id, quantity_multiplier, price) VALUES (?, ?, ?)");
                    $stmt->execute([$_POST['product_id'], $_POST['bulk_quantities'][$i], $_POST['bulk_prices'][$i]]);
                }
            }
        }
        
        $success = "Product updated successfully";
    } catch (Exception $e) {
        $error = "Error updating product: " . $e->getMessage();
    }
}

// Handle product delete
if (isset($_POST['action']) && $_POST['action'] == 'delete') {
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND shop_id = ?");
        $stmt->execute([$_POST['product_id'], $shop_id]);
        $success = "Product deleted successfully";
    } catch (Exception $e) {
        $error = "Error deleting product: " . $e->getMessage();
    }
}

// Get categories for this shop only
try {
    $stmt = $pdo->prepare("SELECT * FROM shop_categories WHERE shop_id = ? ORDER BY name");
    $stmt->execute([$shop_id]);
    $categories = $stmt->fetchAll();
} catch (Exception $e) {
    $categories = [];
}

// Get products with category names
try {
    $stmt = $pdo->prepare("
        SELECT p.*, sc.name as category_name 
        FROM products p 
        LEFT JOIN shop_categories sc ON p.category_id = sc.id 
        WHERE p.shop_id = ? 
        ORDER BY p.name
    ");
    $stmt->execute([$shop_id]);
    $products = $stmt->fetchAll();
} catch (Exception $e) {
    $products = [];
    $db_error = "Unable to load products";
}
?>
<!DOCTYPE html>
<html>
<head><title>Products</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>"></head>
<body>
<nav><h1>Products</h1><a href="dashboard.php">Dashboard</a><a href="logout.php">Logout</a></nav>
<div class="container">
    <h2>Add New Product</h2>
    <?php if (isset($success)): ?>
        <div class="success"><?= $success ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <input type="text" name="name" placeholder="Product Name" required>
        <textarea name="description" placeholder="Description"></textarea>
        
        <select name="category_id" style="width: 100%; padding: 8px; margin: 10px 0; border: 1px solid #ccc; border-radius: 4px;">
            <option value="">Select Category (Optional)</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= $category['id'] ?>"><?= htmlspecialchars($category['name']) ?></option>
            <?php endforeach; ?>
        </select>
        
        <div style="display: flex; gap: 10px; align-items: center; margin: 10px 0;">
            <span>₹</span>
            <input type="number" step="0.01" name="price" placeholder="40" required style="flex: 1;">
            <span>per</span>
            <input type="number" step="0.01" name="unit_quantity" placeholder="6" required style="width: 80px;">
            <select name="unit_type" id="unit_type" required style="flex: 1;" onchange="toggleBulkPricing()">
                <option value="">Select Unit</option>
                <option value="kg">kg</option>
                <option value="gm">gm</option>
                <option value="ltr">ltr</option>
                <option value="ml">ml</option>
                <option value="pcs">pcs</option>
                <option value="dozen">dozen</option>
                <option value="pack">pack</option>
                <option value="box">box</option>
                <option value="bottle">bottle</option>
            </select>
        </div>
        
        <div id="bulk_pricing_section" style="display: none; margin: 15px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; background: #333; color: white;">
            <h4 style="margin: 0 0 10px 0;">Bulk Quantity Pricing</h4>
            <div id="bulk_pricing_container"></div>
            <button type="button" onclick="addBulkPricing()" style="background: #28a745; color: white; border: none; padding: 5px 10px; border-radius: 3px; margin-top: 10px;">+ Add More Bulk Quantity</button>
        </div>
        
        <button type="submit" onclick="return validateAddForm()">Add Product</button>
    </form>

    <h2>Your Products</h2>
    <?php if (isset($db_error)): ?>
        <div class="error"><?= $db_error ?></div>
    <?php elseif (empty($products)): ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <h3>📦 No Products Found</h3>
            <p>You haven't added any products yet. Add your first product above!</p>
        </div>
    <?php else: ?>
        <table>
            <tr><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr>
            <?php foreach ($products as $product): ?>
            <tr>
                <td><?= htmlspecialchars($product['name']) ?></td>
                <td><?= $product['category_name'] ? htmlspecialchars($product['category_name']) : 'Uncategorized' ?></td>
                <td>₹<?= number_format($product['price'], 2) ?><?= $product['unit'] ? ' per ' . htmlspecialchars($product['unit']) : '' ?></td>
                <td><?= $product['is_in_stock'] ? 'In Stock' : 'Out of Stock' ?></td>
                <td>
                    <button onclick="editProduct(<?= $product['id'] ?>)" style="background: #007bff; color: white; border: none; padding: 5px 10px; border-radius: 3px; margin: 2px; cursor: pointer;">✏️ Edit</button>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Are you sure you want to delete this product?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <button type="submit" style="background: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 3px; margin: 2px; cursor: pointer;">🗑️ Delete</button>
                    </form>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="toggle_stock">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <button type="submit" style="background: #28a745; color: white; border: none; padding: 5px 10px; border-radius: 3px; margin: 2px; cursor: pointer;"><?= $product['is_in_stock'] ? 'Mark Out' : 'Mark In' ?></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        
        <script>
        function toggleBulkPricing() {
            const unitType = document.getElementById('unit_type').value;
            const bulkSection = document.getElementById('bulk_pricing_section');
            
            if (unitType) {
                bulkSection.style.display = 'block';
                generateInitialBulkPricing();
            } else {
                bulkSection.style.display = 'none';
            }
        }
        
        function generateInitialBulkPricing() {
            const container = document.getElementById('bulk_pricing_container');
            const unitQuantityInput = document.querySelector('input[name="unit_quantity"]');
            const unitQuantity = parseFloat(unitQuantityInput.value) || 1;
            const unitType = document.getElementById('unit_type').value;
            
            container.innerHTML = '';
            
            for (let multiplier = 5; multiplier <= 20; multiplier += 5) {
                addBulkPricingRow(multiplier, unitQuantity, unitType);
            }
        }
        
        // Update bulk pricing when unit quantity changes
        document.addEventListener('DOMContentLoaded', function() {
            const unitQuantityInput = document.querySelector('input[name="unit_quantity"]');
            if (unitQuantityInput) {
                unitQuantityInput.addEventListener('input', function() {
                    const bulkSection = document.getElementById('bulk_pricing_section');
                    if (bulkSection.style.display === 'block') {
                        generateInitialBulkPricing();
                    }
                });
            }
        });
        
        function addBulkPricing() {
            const unitQuantity = parseFloat(document.querySelector('input[name="unit_quantity"]').value) || 1;
            const unitType = document.getElementById('unit_type').value;
            const rows = document.querySelectorAll('#bulk_pricing_container > div');
            const lastMultiplier = rows.length > 0 ? 20 + (rows.length - 4) * 5 : 20;
            
            addBulkPricingRow(lastMultiplier + 5, unitQuantity, unitType);
        }
        
        function addBulkPricingRow(multiplier, unitQuantity, unitType) {
            const container = document.getElementById('bulk_pricing_container');
            const totalQuantity = multiplier * unitQuantity;
            const isRemovable = multiplier > 20;
            
            const row = document.createElement('div');
            row.style.cssText = 'display: flex; gap: 10px; align-items: center; margin: 5px 0;';
            row.innerHTML = '<span>₹</span>' +
                '<input type="number" step="0.01" name="bulk_prices[]" placeholder="Price" ' + (multiplier <= 20 ? 'required' : '') + ' style="flex: 1;">' +
                '<span>for ' + multiplier + ' x ' + unitQuantity + ' ' + unitType + ' (' + totalQuantity + ' ' + unitType + ')</span>' +
                '<input type="hidden" name="bulk_quantities[]" value="' + multiplier + '">' +
                (isRemovable ? '<button type="button" onclick="this.parentElement.remove()" style="background: #dc3545; color: white; border: none; padding: 3px 8px; border-radius: 3px;">×</button>' : '<span style="width: 24px;"></span>');
            
            container.appendChild(row);
        }
        
        function validateAddForm() {
            const unitType = document.getElementById('unit_type').value;
            
            if (!unitType) {
                alert('Please select a unit type.');
                return false;
            }
            
            const bulkSection = document.getElementById('bulk_pricing_section');
            if (bulkSection.style.display === 'block') {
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
            }
            
            return true;
        }
        
        function editProduct(productId) {
            window.location.href = 'edit_product.php?id=' + productId;
        }
        </script>
    <?php endif; ?>
</div>
</body>
</html>