<?php
session_start();
if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php');
    exit;
}
require_once '../config/database.php';

$customer_id = $_SESSION['customer_id'];
$complaint_id = $_GET['complaint_id'] ?? null;

if (!$complaint_id) {
    header('Location: complaints.php');
    exit;
}

// Handle rating submission
if (isset($_POST['action']) && $_POST['action'] == 'submit_rating') {
    try {
        // Check if already rated
        $stmt = $pdo->prepare("SELECT customer_satisfaction_rating FROM complaints WHERE id = ? AND customer_id = ?");
        $stmt->execute([$complaint_id, $customer_id]);
        $complaint = $stmt->fetch();
        
        if (!$complaint) {
            throw new Exception("Complaint not found");
        }
        
        if ($complaint['customer_satisfaction_rating']) {
            throw new Exception("You have already rated this complaint");
        }
        
        // Update complaint with rating
        $stmt = $pdo->prepare("UPDATE complaints SET customer_satisfaction_rating = ?, resolution_notes = ? WHERE id = ? AND customer_id = ?");
        $stmt->execute([$_POST['rating'], $_POST['review'], $complaint_id, $customer_id]);
        
        $success = "Thank you for rating our service!";
    } catch (Exception $e) {
        $error = "Error submitting rating: " . $e->getMessage();
    }
}

// Get complaint details
try {
    $stmt = $pdo->prepare("
        SELECT c.*, dp.name as partner_name 
        FROM complaints c 
        LEFT JOIN delivery_partners dp ON c.delivery_partner_id = dp.id 
        WHERE c.id = ? AND c.customer_id = ?
    ");
    $stmt->execute([$complaint_id, $customer_id]);
    $complaint = $stmt->fetch();
    
    if (!$complaint) {
        header('Location: complaints.php');
        exit;
    }
} catch (Exception $e) {
    $error = "Error loading complaint: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Rate Complaint Service</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <style>
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .success { background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .complaint-info { background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 15px 0; }
        .rating-stars { font-size: 24px; margin: 10px 0; }
        .rating-stars input { display: none; }
        .rating-stars label { color: #ddd; cursor: pointer; margin: 0 2px; }
        .rating-stars input:checked ~ label, .rating-stars label:hover { color: #ffc107; }
        form input, form textarea, form button { width: 100%; padding: 8px; margin: 5px 0; border: 1px solid #ccc; border-radius: 4px; }
        form button { background: #007bff; color: white; cursor: pointer; }
        .already-rated { background: #d4edda; padding: 15px; border-radius: 8px; text-align: center; }
    </style>
</head>
<body>
    <nav>
        <h1>Rate Complaint Service</h1>
        <a href="complaints.php">← Back to Complaints</a>
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
    
    <div class="container" style="color:#333 !important;">
        <?php if (isset($success)): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>
        
        <div class="complaint-info">
            <h3>📋 Complaint #<?= htmlspecialchars($complaint['complaint_number']) ?></h3>
            <p><strong>Subject:</strong> <?= htmlspecialchars($complaint['subject']) ?></p>
            <p><strong>Status:</strong> <?= ucfirst($complaint['status']) ?></p>
            <p><strong>Filed On:</strong> <?= date('M j, Y', strtotime($complaint['created_at'])) ?></p>
            <?php if ($complaint['partner_name']): ?>
                <p><strong>Handled By:</strong> <?= htmlspecialchars($complaint['partner_name']) ?></p>
            <?php endif; ?>
        </div>
        
        <?php if ($complaint['customer_satisfaction_rating']): ?>
            <div class="already-rated">
                <h3>✅ Thank You!</h3>
                <p>You have already rated this complaint service.</p>
                <p><strong>Your Rating:</strong> <?= $complaint['customer_satisfaction_rating'] ?>/5 stars</p>
                <?php if ($complaint['resolution_notes']): ?>
                    <p><strong>Your Review:</strong> "<?= htmlspecialchars($complaint['resolution_notes']) ?>"</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <h2>Rate Our Complaint Resolution Service</h2>
            <p>How satisfied are you with how we handled your complaint?</p>
            
            <form method="POST">
                <input type="hidden" name="action" value="submit_rating">
                
                <label>Service Rating:</label>
                <div class="rating-stars">
                    <input type="radio" name="rating" value="5" id="star5" required>
                    <label for="star5">⭐</label>
                    <input type="radio" name="rating" value="4" id="star4">
                    <label for="star4">⭐</label>
                    <input type="radio" name="rating" value="3" id="star3">
                    <label for="star3">⭐</label>
                    <input type="radio" name="rating" value="2" id="star2">
                    <label for="star2">⭐</label>
                    <input type="radio" name="rating" value="1" id="star1">
                    <label for="star1">⭐</label>
                </div>
                
                <textarea name="review" placeholder="Please describe your experience with our complaint resolution service..." rows="4"></textarea>
                
                <button type="submit">Submit Rating</button>
            </form>
        <?php endif; ?>
        
        <div style="text-align: center; margin: 30px 0;">
            <a href="complaints.php" style="background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;">← Back to Complaints</a>
        </div>
    </div>
</body>
</html>