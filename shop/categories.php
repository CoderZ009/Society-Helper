<?php
session_start();
if (!isset($_SESSION['shop_id'])) {
    header('Location: login.php');
    exit;
}
require_once '../config/database.php';

$shop_id = $_SESSION['shop_id'];

// Handle category actions
if (isset($_POST['action'])) {
    try {
        if ($_POST['action'] == 'add') {
            $stmt = $pdo->prepare("INSERT INTO shop_categories (name, description, shop_id) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['name'], $_POST['description'], $shop_id]);
            $success = "Category added successfully";
        } elseif ($_POST['action'] == 'edit') {
            $stmt = $pdo->prepare("UPDATE shop_categories SET name = ?, description = ? WHERE id = ? AND shop_id = ?");
            $stmt->execute([$_POST['name'], $_POST['description'], $_POST['category_id'], $shop_id]);
            $success = "Category updated successfully";
        } elseif ($_POST['action'] == 'delete') {
            $stmt = $pdo->prepare("DELETE FROM shop_categories WHERE id = ? AND shop_id = ?");
            $stmt->execute([$_POST['category_id'], $shop_id]);
            $success = "Category deleted successfully";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get categories for this shop only
try {
    $stmt = $pdo->prepare("SELECT * FROM shop_categories WHERE shop_id = ? ORDER BY name");
    $stmt->execute([$shop_id]);
    $categories = $stmt->fetchAll();
} catch (Exception $e) {
    $categories = [];
    $db_error = "Unable to load categories";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Categories</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <nav>
        <h1>Manage Categories</h1>
        <a href="dashboard.php">Dashboard</a>
        <a href="products.php">Products</a>
        <a href="logout.php">Logout</a>
    </nav>
    
    <div class="container">
        <h2 id="form-title">Add New Category</h2>
        <?php if (isset($success)): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST" id="category-form">
            <input type="hidden" name="action" value="add" id="form-action">
            <input type="hidden" name="category_id" id="category-id">
            <input type="text" name="name" placeholder="Category Name" required id="category-name">
            <textarea name="description" placeholder="Description" id="category-description"></textarea>
            <button type="submit" id="submit-btn">Add Category</button>
            <button type="button" onclick="cancelEdit()" id="cancel-btn" style="display: none; background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; margin-left: 10px;">Cancel</button>
        </form>
        
        <h2>Existing Categories</h2>
        <?php if (isset($db_error)): ?>
            <div class="error"><?= $db_error ?></div>
        <?php elseif (empty($categories)): ?>
            <div style="text-align: center; padding: 40px; color: #666;">
                <h3>📂 No Categories Found</h3>
                <p>You haven't added any categories yet. Add your first category above!</p>
            </div>
        <?php else: ?>
            <table>
                <tr>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($categories as $category): ?>
                <tr>
                    <td><?= htmlspecialchars($category['name']) ?></td>
                    <td><?= htmlspecialchars($category['description']) ?></td>
                    <td><?= date('M j, Y', strtotime($category['created_at'])) ?></td>
                    <td>
                        <button onclick="editCategory(<?= $category['id'] ?>, '<?= htmlspecialchars($category['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($category['description'], ENT_QUOTES) ?>')" style="background: #007bff; color: white; border: none; padding: 5px 10px; border-radius: 3px; margin: 2px; cursor: pointer;">✏️ Edit</button>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Are you sure you want to delete this category?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="category_id" value="<?= $category['id'] ?>">
                            <button type="submit" style="background: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 3px; margin: 2px; cursor: pointer;">🗑️ Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
    
    <script>
    function editCategory(id, name, description) {
        document.getElementById('form-title').textContent = 'Edit Category';
        document.getElementById('form-action').value = 'edit';
        document.getElementById('category-id').value = id;
        document.getElementById('category-name').value = name;
        document.getElementById('category-description').value = description;
        document.getElementById('submit-btn').textContent = 'Update Category';
        document.getElementById('cancel-btn').style.display = 'inline-block';
        document.getElementById('category-name').focus();
    }
    
    function cancelEdit() {
        document.getElementById('form-title').textContent = 'Add New Category';
        document.getElementById('form-action').value = 'add';
        document.getElementById('category-id').value = '';
        document.getElementById('category-name').value = '';
        document.getElementById('category-description').value = '';
        document.getElementById('submit-btn').textContent = 'Add Category';
        document.getElementById('cancel-btn').style.display = 'none';
    }
    </script>
</body>
</html>