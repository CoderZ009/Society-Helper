<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Handle actions
if ($_POST) {
    if (isset($_POST['action']) && isset($_POST['partner_id'])) {
        $partner_id = $_POST['partner_id'];
        
        if ($_POST['action'] == 'verify') {
            $stmt = $pdo->prepare("UPDATE delivery_partners SET is_verified = 1 WHERE id = ?");
            $stmt->execute([$partner_id]);
            $message = "Partner verified successfully";
        } elseif ($_POST['action'] == 'unverify') {
            $stmt = $pdo->prepare("UPDATE delivery_partners SET is_verified = 0 WHERE id = ?");
            $stmt->execute([$partner_id]);
            $message = "Partner unverified";
        } elseif ($_POST['action'] == 'delete') {
            $stmt = $pdo->prepare("DELETE FROM delivery_partners WHERE id = ?");
            $stmt->execute([$partner_id]);
            $message = "Partner deleted successfully";
        }
    }
}

// Get all partners with statistics
$stmt = $pdo->prepare("
    SELECT dp.*, 
           COUNT(o.id) as total_orders,
           COALESCE(SUM(CASE WHEN o.status = 'delivered' THEN 1 ELSE 0 END), 0) as completed_orders,
           COALESCE(AVG(r.rating), 0) as avg_rating
    FROM delivery_partners dp 
    LEFT JOIN orders o ON dp.id = o.delivery_partner_id 
    LEFT JOIN ratings r ON dp.id = r.partner_id
    GROUP BY dp.id 
    ORDER BY dp.created_at DESC
");
$stmt->execute();
$partners = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Partners - Admin</title>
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
                <h2>🏍️ Partner Management</h2>
                <p>Manage all delivery partners</p>
            </div>

            <?php if (isset($message)): ?>
                <div class="notification success"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h3>All Partners (<?php echo count($partners); ?>)</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                                    <th style="padding: 1rem; text-align: left;">Partner</th>
                                    <th style="padding: 1rem; text-align: left;">Contact</th>
                                    <th style="padding: 1rem; text-align: center;">Vehicle</th>
                                    <th style="padding: 1rem; text-align: center;">Wallet</th>
                                    <th style="padding: 1rem; text-align: center;">Orders</th>
                                    <th style="padding: 1rem; text-align: center;">Rating</th>
                                    <th style="padding: 1rem; text-align: center;">Status</th>
                                    <th style="padding: 1rem; text-align: center;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($partners as $partner): ?>
                                <tr style="border-bottom: 1px solid #dee2e6;">
                                    <td style="padding: 1rem;">
                                        <strong><?php echo htmlspecialchars($partner['name']); ?></strong>
                                        <br>
                                        <small>ID: #<?php echo $partner['id']; ?></small>
                                        <br>
                                        <small>License: <?php echo htmlspecialchars($partner['license_number']); ?></small>
                                    </td>
                                    <td style="padding: 1rem;">
                                        <?php echo htmlspecialchars($partner['email']); ?>
                                        <br>
                                        <small><?php echo htmlspecialchars($partner['phone']); ?></small>
                                        <br>
                                        <small><?php echo htmlspecialchars($partner['delivery_area']); ?></small>
                                    </td>
                                    <td style="padding: 1rem; text-align: center;">
                                        <span class="badge"><?php echo ucfirst($partner['vehicle_type']); ?></span>
                                    </td>
                                    <td style="padding: 1rem; text-align: center;">
                                        <strong>₹<?php echo number_format($partner['wallet_balance'], 2); ?></strong>
                                    </td>
                                    <td style="padding: 1rem; text-align: center;">
                                        <?php echo $partner['completed_orders']; ?>/<?php echo $partner['total_orders']; ?>
                                    </td>
                                    <td style="padding: 1rem; text-align: center;">
                                        ⭐ <?php echo number_format($partner['avg_rating'], 1); ?>
                                    </td>
                                    <td style="padding: 1rem; text-align: center;">
                                        <span class="status-badge <?php echo $partner['is_verified'] ? 'status-delivered' : 'status-pending'; ?>">
                                            <?php echo $partner['is_verified'] ? 'Verified' : 'Pending'; ?>
                                        </span>
                                        <br>
                                        <small><?php echo $partner['is_available'] ? '🟢 Online' : '🔴 Offline'; ?></small>
                                    </td>
                                    <td style="padding: 1rem; text-align: center;">
                                        <?php if (!$partner['is_verified']): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="partner_id" value="<?php echo $partner['id']; ?>">
                                                <input type="hidden" name="action" value="verify">
                                                <button type="submit" class="btn-success" style="padding: 0.3rem 0.8rem; font-size: 0.8rem; margin: 0.2rem;">Verify</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="partner_id" value="<?php echo $partner['id']; ?>">
                                                <input type="hidden" name="action" value="unverify">
                                                <button type="submit" class="btn-warning" style="padding: 0.3rem 0.8rem; font-size: 0.8rem; margin: 0.2rem;">Unverify</button>
                                            </form>
                                        <?php endif; ?>
                                        <br>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this partner?')">
                                            <input type="hidden" name="partner_id" value="<?php echo $partner['id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn-danger" style="padding: 0.3rem 0.8rem; font-size: 0.8rem; margin: 0.2rem;">Delete</button>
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
            table { font-size: 0.8rem; }
            th, td { padding: 0.5rem !important; }
        }
    </style>
</body>
</html>