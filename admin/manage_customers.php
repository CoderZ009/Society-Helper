<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Handle actions
if ($_POST) {
    if (isset($_POST['action']) && isset($_POST['customer_id'])) {
        $customer_id = $_POST['customer_id'];
        
        if ($_POST['action'] == 'delete') {
            $stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
            $stmt->execute([$customer_id]);
            $message = "Customer deleted successfully";
        }
    }
}

// Get all customers with order statistics
$stmt = $pdo->prepare("
    SELECT c.*, 
           COUNT(o.id) as total_orders,
           COALESCE(SUM(CASE WHEN o.status = 'delivered' THEN o.delivery_fee ELSE 0 END), 0) as total_spent
    FROM customers c 
    LEFT JOIN orders o ON c.id = o.customer_id 
    GROUP BY c.id 
    ORDER BY c.created_at DESC
");
$stmt->execute();
$customers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Customers - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <header>
        <nav>
            <h1><a href="../index.php">QuickDelivery Admin</a></h1>
            <div>
                <a href="dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <main class="dashboard-main">
        <div class="dashboard-container">
            <div class="dashboard-header">
                <h2>👥 Customer Management</h2>
                <p>Manage all registered customers</p>
            </div>

            <?php if (isset($message)): ?>
                <div class="notification success"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h3>All Customers (<?php echo count($customers); ?>)</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                                    <th style="padding: 1rem; text-align: left;">Customer</th>
                                    <th style="padding: 1rem; text-align: left;">Contact</th>
                                    <th style="padding: 1rem; text-align: center;">Orders</th>
                                    <th style="padding: 1rem; text-align: center;">Total Spent</th>
                                    <th style="padding: 1rem; text-align: center;">Joined</th>
                                    <th style="padding: 1rem; text-align: center;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($customers as $customer): ?>
                                <tr style="border-bottom: 1px solid #dee2e6;">
                                    <td style="padding: 1rem;">
                                        <strong><?php echo htmlspecialchars($customer['name']); ?></strong>
                                        <br>
                                        <small>ID: #<?php echo $customer['id']; ?></small>
                                    </td>
                                    <td style="padding: 1rem;">
                                        <?php echo htmlspecialchars($customer['email']); ?>
                                        <br>
                                        <small><?php echo htmlspecialchars($customer['phone']); ?></small>
                                    </td>
                                    <td style="padding: 1rem; text-align: center;">
                                        <span class="badge"><?php echo $customer['total_orders']; ?></span>
                                    </td>
                                    <td style="padding: 1rem; text-align: center;">
                                        <strong>₹<?php echo number_format($customer['total_spent'], 2); ?></strong>
                                    </td>
                                    <td style="padding: 1rem; text-align: center;">
                                        <?php echo date('M d, Y', strtotime($customer['created_at'])); ?>
                                    </td>
                                    <td style="padding: 1rem; text-align: center;">
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this customer?')">
                                            <input type="hidden" name="customer_id" value="<?php echo $customer['id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn-danger" style="padding: 0.5rem 1rem; font-size: 0.8rem;">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <style>
        .table-responsive { overflow-x: auto; }
        .badge { background: #007bff; color: white; padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.8rem; }
        @media (max-width: 768px) {
            table { font-size: 0.9rem; }
            th, td { padding: 0.5rem !important; }
        }
    </style>
</body>
</html>