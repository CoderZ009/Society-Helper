<?php
session_start();
if (!isset($_SESSION['society_id'])) {
    header('Location: login.php');
    exit;
}
require_once '../config/database.php';

$society_id = $_SESSION['society_id'];
$partner_id = $_GET['id'];
$message = '';

if ($_POST) {
    $stmt = $pdo->prepare("UPDATE delivery_partners SET name = ?, email = ?, phone = ? WHERE id = ? AND society_id = ?");
    $stmt->execute([
        $_POST['name'], $_POST['email'], $_POST['phone'], $partner_id, $society_id
    ]);
    $message = 'Helper updated successfully!';
}

$stmt = $pdo->prepare("SELECT * FROM delivery_partners WHERE id = ? AND society_id = ?");
$stmt->execute([$partner_id, $society_id]);
$partner = $stmt->fetch();

if (!$partner) {
    header('Location: manage_delivery_partners.php');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Helper</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<nav>
    <h1>Edit Helper</h1>
    <a href="manage_delivery_partners.php">Back to Helpers</a>
    <a href="logout.php">Logout</a>
</nav>
<div class="container">
    <?php if ($message): ?>
        <div class="success"><?= $message ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <input type="text" name="name" placeholder="Name" value="<?= htmlspecialchars($partner['name']) ?>" required>
        <input type="email" name="email" placeholder="Email" value="<?= htmlspecialchars($partner['email']) ?>" required>
        <input type="text" name="phone" placeholder="Phone" value="<?= htmlspecialchars($partner['phone']) ?>" required>
        <button type="submit">Update Helper</button>
    </form>
</div>
</body>
</html>