<?php
session_start();
if (!isset($_SESSION['partner_id'])) {
    header('Location: login.php');
    exit();
}
require_once '../config/database.php';

$partner_id = $_SESSION['partner_id'];

// Get current time slot based on current time
date_default_timezone_set('Asia/Kolkata');
$current_hour = (int)date('H');

// Determine current time slot
$current_time_slot = '';
if ($current_hour >= 8 && $current_hour < 10) {
    $current_time_slot = '8am-10am';
} elseif ($current_hour >= 10 && $current_hour < 12) {
    $current_time_slot = '10am-12pm';
} elseif ($current_hour >= 12 && $current_hour < 14) {
    $current_time_slot = '12pm-2pm';
} elseif ($current_hour >= 14 && $current_hour < 16) {
    $current_time_slot = '2pm-4pm';
} elseif ($current_hour >= 16 && $current_hour < 18) {
    $current_time_slot = '4pm-6pm';
} elseif ($current_hour >= 18 && $current_hour < 20) {
    $current_time_slot = '6pm-8pm';
} elseif ($current_hour >= 20 && $current_hour < 22) {
    $current_time_slot = '8pm-10pm';
}

// Only show orders for current time slot
$time_condition = 'AND o.time_slot = ?';
$params = [$current_time_slot];

// Get bulk orders with items grouped by shop
$stmt = $pdo->prepare("
    SELECT 
        s.id as shop_id,
        s.name as shop_name,
        s.shop_address,
        oi.product_id,
        oi.product_name,
        p.price as base_unit_price,
        SUM(oi.quantity) as total_quantity,
        COUNT(DISTINCT o.id) as order_count
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN shops s ON o.shop_id = s.id
    JOIN products p ON oi.product_id = p.id
    WHERE o.is_urgent = 0 
    AND o.status = 'confirmed'
    $time_condition
    GROUP BY s.id, oi.product_id, oi.product_name, p.price
    ORDER BY s.name, oi.product_name
");
$stmt->execute($params);
$bulk_items = $stmt->fetchAll();

// Group items by shop and calculate bulk pricing
$shops = [];
for ($i = 0; $i < count($bulk_items); $i++) {
    $item = $bulk_items[$i];
    $shop_id = $item['shop_id'];
    if (!isset($shops[$shop_id])) {
        $shops[$shop_id] = [
            'name' => $item['shop_name'],
            'address' => $item['shop_address'],
            'items' => [],
            'total_orders' => 0,
            'total_amount' => 0
        ];
    }
    
    // Round quantity to nearest multiple of 5 (special case for 1-2)
    $total_quantity = $item['total_quantity'];
    if ($total_quantity <= 2) {
        $rounded_quantity = 1;
    } else {
        $rounded_quantity = round($total_quantity / 5) * 5;
    }
    
    // Get bulk pricing for this rounded quantity
    $stmt_bulk = $pdo->prepare("SELECT price FROM product_bulk_pricing WHERE product_id = ? AND quantity_multiplier = ?");
    $stmt_bulk->execute([$item['product_id'], $rounded_quantity]);
    $bulk_price = $stmt_bulk->fetchColumn();
    
    // Get price for 1 quantity multiplier (unit price)
    $stmt_unit = $pdo->prepare("SELECT price FROM product_bulk_pricing WHERE product_id = ? AND quantity_multiplier = 1");
    $stmt_unit->execute([$item['product_id']]);
    $unit_price_1 = $stmt_unit->fetchColumn();
    
    // Calculate prices
    $unit_price = $unit_price_1 ?: $item['base_unit_price']; // Price for 1 quantity
    $total_amount = $unit_price * $total_quantity; // quantity * unit price
    $final_price = $bulk_price ? ($bulk_price * $total_quantity) : $total_amount;
    
    $shops[$shop_id]['items'][] = [
        'product_name' => $item['product_name'],
        'unit_price' => $unit_price,
        'total_quantity' => $total_quantity,
        'rounded_quantity' => $rounded_quantity,
        'total_amount' => $total_amount,
        'final_price' => $final_price,
        'order_count' => $item['order_count']
    ];
    
    $shops[$shop_id]['total_amount'] += $total_amount;
}

// Remove duplicates in total_orders (since same order can have multiple items)
$shop_ids = array_keys($shops);
for ($j = 0; $j < count($shop_ids); $j++) {
    $shop_id = $shop_ids[$j];
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT o.id) as actual_order_count
        FROM orders o
        WHERE o.shop_id = ? 
        AND o.is_urgent = 0 
        AND o.status = 'confirmed'
        $time_condition
    ");
    $stmt->execute(array_merge([$shop_id], $params));
    $result = $stmt->fetch();
    $shops[$shop_id]['total_orders'] = $result['actual_order_count'];
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Bulk Orders List - Delivery Partner</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <style>
        .container { max-width: 1000px; margin: 0 auto; padding: 15px; }
        .shop-card { background: white; border-radius: 8px; padding: 20px; margin: 15px 0; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .shop-header { display: flex; justify-content: between; align-items: center; margin-bottom: 15px; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .items-table th, .items-table td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; }
        .items-table th { background: #f8f9fa; font-weight: bold; }
        .summary-box { background: #e3f2fd; padding: 10px; border-radius: 6px; margin-top: 15px; }
        .time-filter { background: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .time-slots { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
        .time-slot-btn { padding: 8px 12px; border: 2px solid #007bff; border-radius: 6px; background: #f8f9fa; color: #007bff; text-decoration: none; font-size: 12px; }
        .time-slot-btn.active { background: #007bff; color: white; }
    </style>
</head>
<body>
    <header>
        <nav>
            <h1>📦 Bulk Orders List</h1>
            <div>
                <a href="orders_list.php">← Back to Orders</a>
                <a href="dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <main class="container">
        <?php if ($current_time_slot): ?>
            <div class="time-filter">
                <h4 style="color: #333; margin-bottom: 10px;">📅 Current Time Slot: <span style="color: #007bff;"><?= strtoupper(str_replace('-', ' - ', $current_time_slot)) ?></span></h4>
                <p style="color: #666; margin: 0;">Showing confirmed bulk orders for delivery in current time slot only.</p>
            </div>
        <?php endif; ?>

        <?php if (empty($shops)): ?>
            <div style="text-align: center; padding: 40px; color: #666;">
                <h3>📭 No Bulk Orders</h3>
                <?php if ($current_time_slot): ?>
                    <p>No confirmed bulk orders found for current time slot: <strong><?= strtoupper(str_replace('-', ' - ', $current_time_slot)) ?></strong></p>
                <?php else: ?>
                    <p>No delivery time slot is currently active.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($shops as $shop): ?>
                <div class="shop-card" style="color: #333 !important;">
                    <div class="shop-header">
                        <div>
                            <h3 style="color: #333; margin: 0;">🏪 <?= htmlspecialchars($shop['name']) ?></h3>
                            <p style="color: #666; margin: 5px 0 0 0; font-size: 14px;"><?= htmlspecialchars($shop['address']) ?></p>
                        </div>
                    </div>

                    <table class="items-table">
                        <thead>
                            <tr>
                                <th style="color: #333 !important;">Product Name</th>
                                <th style="color: #333 !important;">Unit Price</th>
                                <th style="color: #333 !important;">Total Quantity</th>
                                <th style="color: #333 !important;">Total Amount</th>
                                <th style="color: #333 !important;">Final Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($shop['items'] as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['product_name']) ?></td>
                                    <td>₹<?= number_format($item['unit_price'], 2) ?></td>
                                    <td><?= $item['total_quantity'] ?> (rounded: <?= $item['rounded_quantity'] ?>)</td>
                                    <td>₹<?= number_format($item['total_amount'], 2) ?></td>
                                    <td>
                                        <?php if ($item['final_price'] != $item['total_amount']): ?>
                                            <span style="color: #28a745; font-weight: bold;">₹<?= number_format($item['final_price'], 2) ?></span>
                                            <small style="color: #28a745; display: block;">💰 Bulk Discount!</small>
                                        <?php else: ?>
                                            <span style="color: #666;">₹<?= number_format($item['final_price'], 2) ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div class="summary-box">
                        <strong>📊 Summary:</strong> 
                        <?= $shop['total_orders'] ?> orders • 
                        Total: ₹<?= number_format($shop['total_amount'], 2) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>