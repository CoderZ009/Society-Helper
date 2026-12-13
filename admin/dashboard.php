<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Get comprehensive statistics across all societies
$stats = [];

// Society statistics
$stmt = $pdo->query("SELECT COUNT(*) FROM societies WHERE is_active = 1");
$stats['total_societies'] = $stmt->fetchColumn();

// Basic counts across all societies
$stmt = $pdo->query("SELECT COUNT(*) FROM orders");
$stats['total_orders'] = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM customers");
$stats['total_customers'] = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM delivery_partners");
$stats['total_partners'] = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM shops WHERE is_active = 1");
$stats['total_shops'] = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM complaints");
$stats['total_complaints'] = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'delivered'");
$stats['completed_orders'] = $stmt->fetchColumn();

// Financial statistics
$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'delivered'");
$stats['total_revenue'] = $stmt->fetchColumn();

// Get all societies with their statistics
$stmt = $pdo->prepare("
    SELECT s.*, 
           COUNT(DISTINCT c.id) as customer_count,
           COUNT(DISTINCT dp.id) as partner_count,
           COUNT(DISTINCT sh.id) as shop_count,
           COUNT(DISTINCT o.id) as order_count
    FROM societies s
    LEFT JOIN customers c ON s.id = c.society_id
    LEFT JOIN delivery_partners dp ON s.id = dp.society_id
    LEFT JOIN shops sh ON s.id = sh.society_id
    LEFT JOIN orders o ON c.id = o.customer_id
    WHERE s.is_active = 1
    GROUP BY s.id
    ORDER BY s.created_at DESC
");
$stmt->execute();
$societies = $stmt->fetchAll();

// Recent activities across all societies
$stmt = $pdo->prepare("
    SELECT o.*, c.name as customer_name, s.name as society_name
    FROM orders o 
    LEFT JOIN customers c ON o.customer_id = c.id 
    LEFT JOIN societies s ON c.society_id = s.id
    ORDER BY o.created_at DESC 
    LIMIT 10
");
$stmt->execute();
$recent_orders = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT c.*, s.name as society_name
    FROM complaints c
    LEFT JOIN societies s ON c.society_id = s.id
    ORDER BY c.created_at DESC 
    LIMIT 5
");
$stmt->execute();
$recent_complaints = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - QuickDelivery</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= time() ?>">
</head>
<body>
    <header>
        <nav>
            <h1><a href="../index.php">🏢 Project Admin Dashboard</a></h1>
            <div>
                <span>Welcome, <?= $_SESSION['admin_username'] ?></span>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <main class="dashboard-main">
        <div class="dashboard-container">
            <div class="dashboard-welcome">
                <h2>🏢 Project Admin Dashboard</h2>
                <p>Manage all societies, customers, vendors, and delivery partners</p>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions" style="margin-bottom: 2rem;">
                <a href="societies.php" class="action-btn societies">🏢 All Societies</a>
                <a href="all_customers.php" class="action-btn customers">👥 All Customers</a>
                <a href="all_partners.php" class="action-btn partners">🏍️ All Partners</a>
                <a href="all_shops.php" class="action-btn shops">🏪 All Shops</a>
                <a href="all_complaints.php" class="action-btn complaints">📞 All Complaints</a>
            </div>

            <!-- Key Metrics -->
            <h3>📊 Platform Overview</h3>
            <div class="dashboard-stats">
                <div class="stat-card societies">
                    <h3><?php echo $stats['total_societies']; ?></h3>
                    <p>🏢 Active Societies</p>
                </div>
                <div class="stat-card customers">
                    <h3><?php echo $stats['total_customers']; ?></h3>
                    <p>👥 Total Customers</p>
                </div>
                <div class="stat-card partners">
                    <h3><?php echo $stats['total_partners']; ?></h3>
                    <p>🏍️ Delivery Partners</p>
                </div>
                <div class="stat-card shops">
                    <h3><?php echo $stats['total_shops']; ?></h3>
                    <p>🏪 Active Shops</p>
                </div>
            </div>

            <!-- Operational Stats -->
            <h3>🔄 Business Metrics</h3>
            <div class="dashboard-stats">
                <div class="stat-card orders">
                    <h3><?php echo $stats['total_orders']; ?></h3>
                    <p>📦 Total Orders</p>
                </div>
                <div class="stat-card completed">
                    <h3><?php echo $stats['completed_orders']; ?></h3>
                    <p>✅ Completed Orders</p>
                </div>
                <div class="stat-card complaints">
                    <h3><?php echo $stats['total_complaints']; ?></h3>
                    <p>📞 Total Complaints</p>
                </div>
                <div class="stat-card revenue">
                    <h3>₹<?php echo number_format($stats['total_revenue'], 2); ?></h3>
                    <p>💰 Total Revenue</p>
                </div>
            </div>

            <!-- Societies Overview -->
            <h3>🏢 Societies Overview</h3>
            <div class="societies-grid">
                <?php foreach ($societies as $society): ?>
                <div class="society-card">
                    <h4><?php echo htmlspecialchars($society['name']); ?></h4>
                    <p><strong>Location:</strong> <?php echo htmlspecialchars($society['city'] . ', ' . $society['state']); ?></p>
                    <div class="society-stats">
                        <span>👥 <?php echo $society['customer_count']; ?> Customers</span>
                        <span>🏍️ <?php echo $society['partner_count']; ?> Partners</span>
                        <span>🏪 <?php echo $society['shop_count']; ?> Shops</span>
                        <span>📦 <?php echo $society['order_count']; ?> Orders</span>
                    </div>
                    <div class="society-actions">
                        <a href="society_details.php?id=<?php echo $society['id']; ?>" class="btn-small">View Details</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Recent Activities -->
            <div class="grid-2">
                <div class="card">
                    <div class="card-header">
                        <h3>📋 Recent Orders</h3>
                        <a href="all_orders.php" class="btn-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_orders)): ?>
                            <p>No orders yet</p>
                        <?php else: ?>
                            <?php foreach ($recent_orders as $order): ?>
                                <div style="padding: 0.5rem 0; border-bottom: 1px solid #eee;">
                                    <strong>Order #<?php echo $order['id']; ?></strong>
                                    <span class="status-badge status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span>
                                    <br>
                                    <small><?php echo htmlspecialchars($order['customer_name']); ?> | <?php echo htmlspecialchars($order['society_name']); ?></small>
                                    <br>
                                    <small>₹<?php echo $order['total_amount']; ?> | <?php echo date('M d, Y', strtotime($order['created_at'])); ?></small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>📞 Recent Complaints</h3>
                        <a href="all_complaints.php" class="btn-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_complaints)): ?>
                            <p>No complaints yet</p>
                        <?php else: ?>
                            <?php foreach ($recent_complaints as $complaint): ?>
                                <div style="padding: 0.5rem 0; border-bottom: 1px solid #eee;">
                                    <strong><?php echo htmlspecialchars($complaint['subject']); ?></strong>
                                    <span class="status-badge status-<?php echo $complaint['status']; ?>"><?php echo ucfirst($complaint['status']); ?></span>
                                    <br>
                                    <small><?php echo htmlspecialchars($complaint['society_name']); ?></small>
                                    <br>
                                    <small><?php echo date('M d, Y', strtotime($complaint['created_at'])); ?></small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </main>


</body>
</html>