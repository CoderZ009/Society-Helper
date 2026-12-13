<?php
session_start();
if (!isset($_SESSION['society_id'])) {
    header('Location: login.php');
    exit;
}
require_once '../config/database.php';

$society_id = $_SESSION['society_id'];

if ($_POST['action'] == 'add') {
    $stmt = $pdo->prepare("INSERT INTO delivery_partners (name, email, phone, password, society_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['name'], $_POST['email'], $_POST['phone'], 
        password_hash($_POST['password'], PASSWORD_DEFAULT),
        $society_id
    ]);
    $success = "Helper added successfully";
}

$stmt = $pdo->prepare("
    SELECT dp.*, 
           COALESCE(AVG(dr.rating), 0) as avg_rating,
           COUNT(dr.id) as total_ratings
    FROM delivery_partners dp 
    LEFT JOIN delivery_ratings dr ON dp.id = dr.delivery_partner_id 
    WHERE dp.society_id = ? 
    GROUP BY dp.id 
    ORDER BY dp.created_at DESC
");
$stmt->execute([$society_id]);
$partners = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Helpers</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <nav>
        <h1>Manage Helpers</h1>
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
    
    <div class="container">
        <h2>Add New Helper</h2>
        <?php if (isset($success)): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <input type="text" name="name" placeholder="Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="text" name="phone" placeholder="Phone" required>
            <input type="password" name="password" placeholder="Password" required>

            <button type="submit">Add Helper</button>
        </form>
        
        <h2>Existing Helpers</h2>
        <table>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>

                <th>Rating</th>
                <th>Total Orders</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($partners as $partner): ?>
            <tr>
                <td><?= $partner['name'] ?></td>
                <td><?= $partner['email'] ?></td>
                <td><?= $partner['phone'] ?></td>

                <td><?= number_format($partner['avg_rating'], 1) ?> (<?= $partner['total_ratings'] ?> reviews)</td>
                <td><?= $partner['total_orders'] ?></td>
                <td>
                    <a href="edit_partner.php?id=<?= $partner['id'] ?>" style="background: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; margin-right: 5px;">Edit</a>
                    <a href="partner_ratings.php?id=<?= $partner['id'] ?>" style="background: #28a745; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px;">Ratings</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>
</html>