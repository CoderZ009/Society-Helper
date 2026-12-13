<?php
session_start();
if (!isset($_SESSION['customer_id'])) header('Location: login.php');
require_once '../config/database.php';

$customer_id = $_SESSION['customer_id'];

// Get cart items grouped by shop
$stmt = $pdo->prepare("
    SELECT c.*, p.name, p.price, p.unit, s.id as shop_id, s.name as shop_name 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    JOIN shops s ON p.shop_id = s.id 
    WHERE c.customer_id = ? 
    ORDER BY s.name
");
$stmt->execute([$customer_id]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    header('Location: cart.php');
    exit;
}

// Group by shop
$shops = [];
$grand_total = 0;
foreach ($cart_items as $item) {
    $shop_id = $item['shop_id'];
    if (!isset($shops[$shop_id])) {
        $shops[$shop_id] = [
            'name' => $item['shop_name'],
            'items' => [],
            'total' => 0
        ];
    }
    $item_total = $item['price'] * $item['quantity'];
    $shops[$shop_id]['items'][] = $item;
    $shops[$shop_id]['total'] += $item_total;
    $grand_total += $item_total;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Get delivery preferences
        $is_urgent = isset($_POST['is_urgent']) ? 1 : 0;
        $time_slot = $is_urgent ? null : ($_POST['time_slot'] ?? null);
        
        // Validate time slot for non-urgent orders
        if (!$is_urgent && empty($time_slot)) {
            throw new Exception("Please select a delivery time slot");
        }
        
        // Get society_id from customer
        $stmt = $pdo->prepare("SELECT society_id, house_number FROM customers WHERE id = ?");
        $stmt->execute([$customer_id]);
        $customer_data = $stmt->fetch();
        
        if (!$customer_data) {
            throw new Exception("Customer not found");
        }
        
        // Process checkout for each shop
        foreach ($shops as $shop_id => $shop_data) {
            // Find available delivery partner
            $stmt = $pdo->prepare("SELECT id FROM delivery_partners WHERE society_id = ? LIMIT 1");
            $stmt->execute([$customer_data['society_id']]);
            $available_partner = $stmt->fetch();
            
            // Create order with auto-assigned delivery partner
            $delivery_location = "House " . $customer_data['house_number'];
            $item_description = "Order from " . $shop_data['name'] . " - " . count($shop_data['items']) . " items";
            
            $stmt = $pdo->prepare("
                INSERT INTO orders (
                    customer_id, shop_id, delivery_partner_id, item_description, 
                    order_amount, delivery_fee, total_amount, 
                    delivery_location, status, is_urgent, time_slot
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', ?, ?)
            ");
            $stmt->execute([
                $customer_id, $shop_id, $available_partner['id'] ?? null, $item_description,
                $shop_data['total'], 0.00, $shop_data['total'], 
                $delivery_location, $is_urgent, $time_slot
            ]);
            $order_id = $pdo->lastInsertId();
            

            
            // Add order items
            try {
                foreach ($shop_data['items'] as $item) {
                    $stmt = $pdo->prepare("
                        INSERT INTO order_items (
                            order_id, product_id, product_name, product_price, 
                            quantity, unit_price, total_price
                        ) VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $order_id, $item['product_id'], $item['name'], $item['price'], 
                        $item['quantity'], $item['price'], $item['price'] * $item['quantity']
                    ]);
                }
            } catch (Exception $e) {
                // order_items table doesn't exist, skip this step
            }
        }
        
        // Clear cart
        $stmt = $pdo->prepare("DELETE FROM cart WHERE customer_id = ?");
        $stmt->execute([$customer_id]);
        
        // Add order tracking
        $stmt = $pdo->prepare("INSERT INTO order_tracking (order_id, status, message, updated_by_type, updated_by_id) VALUES (?, 'pending', 'Order placed successfully', 'customer', ?)");
        $stmt->execute([$order_id, $customer_id]);
        
        $pdo->commit();
        $_SESSION['order_success'] = "Order placed successfully!";
        header('Location: orders.php');
        exit;
    } catch (Exception $e) {
        $pdo->rollback();
        $error = "Order placement failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Checkout</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>"></head>
<body>
<nav>
<h1>Checkout</h1>
<a href="cart.php">Back to Cart</a>
<a href="logout.php">Logout</a>
</nav>
<div class="container">
<h2>Order Summary</h2>

<?php foreach ($shops as $shop_id => $shop_data): ?>
<div class="shop-order" style="background: white; padding: 1.5rem; margin: 1rem 0; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
<h3 style="color:#333 !important;"><?= $shop_data['name'] ?></h3>
<table>
<tr><th>Product</th><th>Price</th><th>Quantity</th><th>Total</th></tr>
<?php foreach ($shop_data['items'] as $item): ?>
<tr>
<td><?= $item['name'] ?></td>
<td>₹<?= $item['price'] ?><?= $item['unit'] ? ' per ' . $item['unit'] : '' ?></td>
<td><?= $item['quantity'] ?></td>
<td>₹<?= $item['price'] * $item['quantity'] ?></td>
</tr>
<?php endforeach; ?>
</table>
<div style="text-align: right; margin-top: 1rem;">
<strong style="color:#333 !important;">Shop Total: ₹<?= $shop_data['total'] ?></strong>
</div>
</div>
<?php endforeach; ?>

<?php if (isset($error)): ?>
<div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin: 1rem 0;">
    <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<div style="background: white; padding: 2rem; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
<h3 style="color:#333 !important; text-align: right;">Grand Total: ₹<?= number_format($grand_total, 2) ?></h3>

<form method="POST" onsubmit="return confirmOrder()">
<div style="margin: 1.5rem 0; padding: 1rem; border: 1px solid #ddd; border-radius: 8px;">
<label style="display: flex; align-items: center; font-weight: bold; color: #333;">
<input type="checkbox" id="is_urgent" name="is_urgent" onchange="toggleTimeSlot()" style="margin-right: 10px; transform: scale(1.2);">
Need urgent delivery?
</label>
</div>

<div id="time_slot_section" style="margin: 1.5rem 0; padding: 1rem; border: 1px solid #ddd; border-radius: 8px;">
<div id="bulk_pricing_notice" style="background: #e8f4fd; border: 1px solid #bee5eb; color: #0c5460; padding: 12px; border-radius: 6px; margin-bottom: 1rem; font-size: 14px;">
    <strong>💡 Note:</strong> The total amount may change according to other bulk orders. You will get the final price in your selected time slot in the my orders page.
</div>
<h4 style="color: #333; margin-bottom: 1rem;">Select Delivery Time Slot:</h4>
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;" id="time_slots">
<?php
date_default_timezone_set('Asia/Kolkata');
$current_hour = (int)date('H');
$time_slots = [
    ['8am-10am', '8 AM - 10 AM', 8],
    ['10am-12pm', '10 AM - 12 PM', 10],
    ['12pm-2pm', '12 PM - 2 PM', 12],
    ['2pm-4pm', '2 PM - 4 PM', 14],
    ['4pm-6pm', '4 PM - 6 PM', 16],
    ['6pm-8pm', '6 PM - 8 PM', 18],
    ['8pm-10pm', '8 PM - 10 PM', 20]
];
foreach ($time_slots as $slot):
    $is_past = $current_hour >= $slot[2] + 2;
    $disabled = $is_past ? 'disabled' : '';
    $style = $is_past ? 
        'display: flex; align-items: center; padding: 12px; border: 2px solid #ccc; border-radius: 8px; cursor: not-allowed; background: #f5f5f5; color: #999; font-weight: 500; opacity: 0.5;' :
        'display: flex; align-items: center; padding: 12px; border: 2px solid #007bff; border-radius: 8px; cursor: pointer; background: #f8f9fa; transition: all 0.3s; color: #007bff; font-weight: 500;';
    $onclick = $is_past ? '' : 'onclick="selectTimeSlot(this)"';
    $hover = $is_past ? '' : 'onmouseover="this.style.background=\'#e3f2fd\'" onmouseout="this.style.background=\'#f8f9fa\'";';
?>
<label style="<?= $style ?>" <?= $onclick ?> <?= $hover ?>>
<input type="radio" name="time_slot" value="<?= $slot[0] ?>" style="margin-right: 8px;" <?= $disabled ?>> <?= $slot[1] ?>
</label>
<?php endforeach; ?>
</div>
</div>

<div style="text-align: right;">
<button type="submit" class="btn btn-primary" style="font-size: 1.2rem; padding: 1rem 2rem;">🛒 Place Order</button>
</div>
</form>
</div>

<script>
function toggleTimeSlot() {
    const isUrgent = document.getElementById('is_urgent').checked;
    const timeSlotSection = document.getElementById('time_slot_section');
    const bulkNotice = document.getElementById('bulk_pricing_notice');
    
    if (isUrgent) {
        timeSlotSection.style.display = 'none';
        // Clear time slot selection
        document.querySelectorAll('input[name="time_slot"]').forEach(radio => {
            radio.checked = false;
            radio.parentElement.style.backgroundColor = '';
        });
    } else {
        timeSlotSection.style.display = 'block';
    }
}

function selectTimeSlot(label) {
    // Remove selection from all labels
    document.querySelectorAll('input[name="time_slot"]').forEach(radio => {
        radio.parentElement.style.backgroundColor = '#f8f9fa';
        radio.parentElement.style.borderColor = '#007bff';
        radio.parentElement.style.color = '#007bff';
    });
    // Highlight selected label
    label.style.backgroundColor = '#007bff';
    label.style.color = 'white';
    label.style.borderColor = '#0056b3';
}

function confirmOrder() {
    const isUrgent = document.getElementById('is_urgent').checked;
    const timeSlot = document.querySelector('input[name="time_slot"]:checked');
    
    if (!isUrgent && !timeSlot) {
        alert('Please select a delivery time slot or check urgent delivery.');
        return false;
    }
    
    let message = 'Are you sure you want to place this order for ₹<?= $grand_total ?>?';
    if (isUrgent) {
        message += '\n\nThis will be marked as URGENT delivery.';
    } else {
        message += '\n\nDelivery time slot: ' + timeSlot.value.replace('-', ' - ').toUpperCase();
    }
    
    return confirm(message);
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleTimeSlot();
});
</script>
</div>
</body>
</html>