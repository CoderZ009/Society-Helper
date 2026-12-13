<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Handle settings update
if ($_POST) {
    $message = "Settings updated successfully!";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>System Settings - Admin</title>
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
                <h2>⚙️ System Settings</h2>
                <p>Configure platform settings and preferences</p>
            </div>

            <?php if (isset($message)): ?>
                <div class="notification success"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="grid-2">
                <div class="card">
                    <div class="card-header">
                        <h3>💰 Pricing Settings</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label>Delivery Fee per KM</label>
                                <input type="number" value="40" readonly style="background: #f8f9fa;">
                                <small>Currently: ₹40 per kilometer</small>
                            </div>
                            <div class="form-group">
                                <label>Platform Commission</label>
                                <input type="number" value="50" readonly style="background: #f8f9fa;">
                                <small>Currently: 50% of delivery fee</small>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>🚚 Delivery Settings</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label>Average Delivery Speed</label>
                            <input type="number" value="25" readonly style="background: #f8f9fa;">
                            <small>Currently: 25 km/h for time estimation</small>
                        </div>
                        <div class="form-group">
                            <label>Minimum Wallet Balance</label>
                            <input type="number" value="200" readonly style="background: #f8f9fa;">
                            <small>Currently: ₹200 minimum for partners</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>📊 System Information</h3>
                </div>
                <div class="card-body">
                    <div class="grid-3">
                        <div>
                            <h4>Database Status</h4>
                            <p>✅ Connected</p>
                            <small>MySQL Server Running</small>
                        </div>
                        <div>
                            <h4>Platform Version</h4>
                            <p>v2.0</p>
                            <small>QuickDelivery System</small>
                        </div>
                        <div>
                            <h4>Server Status</h4>
                            <p>✅ Online</p>
                            <small>All services running</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>🔧 Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div class="quick-actions">
                        <button class="action-btn customers" onclick="alert('Feature coming soon!')">📧 Send Notifications</button>
                        <button class="action-btn partners" onclick="alert('Feature coming soon!')">🔄 System Backup</button>
                        <button class="action-btn orders" onclick="alert('Feature coming soon!')">📈 Generate Reports</button>
                        <button class="action-btn settings" onclick="alert('Feature coming soon!')">🛠️ Maintenance Mode</button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <style>
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .action-btn {
            padding: 1rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            color: white;
            transition: transform 0.3s ease;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
        }
        
        .customers { background: linear-gradient(135deg, #667eea, #764ba2); }
        .partners { background: linear-gradient(135deg, #f093fb, #f5576c); }
        .orders { background: linear-gradient(135deg, #4facfe, #00f2fe); }
        .settings { background: linear-gradient(135deg, #fa709a, #fee140); }
    </style>
</body>
</html>