<?php
require_once 'config/config.php';
require_once 'config/db.php';
require_once 'includes/auth.php';

// Get confirmation token and action
$token = $_GET['token'] ?? '';
$action = $_GET['action'] ?? '';

if (empty($token) || empty($action)) {
    die('Invalid confirmation link');
}

try {
    // Find the order by confirmation token
    $stmt = $pdo->prepare("
        SELECT o.*, u.username, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.confirmation_token = ? AND o.status = 'pending'
    ");
    $stmt->execute([$token]);
    $order = $stmt->fetch();
    
    if (!$order) {
        die('Order not found or already processed');
    }
    
    // Check if token is expired (24 hours)
    $token_created = strtotime($order['confirmation_token_created']);
    if (time() - $token_created > 86400) { // 24 hours
        // Update order status to cancelled
        $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$order['id']]);
        die('Order confirmation link has expired. Order has been cancelled.');
    }
    
    if ($action === 'confirm') {
        // Confirm the order
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET status = 'preparing', 
                confirmation_token = NULL, 
                confirmation_token_created = NULL,
                updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$order['id']]);
        
        // Send confirmation email to customer
        sendOrderConfirmedEmail($order);
        
        $message = 'Order confirmed successfully! Your order is now being prepared.';
        $message_type = 'success';
        
    } elseif ($action === 'decline') {
        // Decline the order
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET status = 'cancelled', 
                confirmation_token = NULL, 
                confirmation_token_created = NULL,
                updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$order['id']]);
        
        // Send cancellation email to customer
        sendOrderCancelledEmail($order);
        
        $message = 'Order has been cancelled.';
        $message_type = 'info';
        
    } else {
        die('Invalid action');
    }
    
} catch (Exception $e) {
    die('Error processing order: ' . $e->getMessage());
}

function sendOrderConfirmedEmail($order) {
    require_once 'includes/mailer.php';
    
    $subject = "Order #{$order['order_number']} Confirmed";
    $message = "
    <h2>Order Confirmed!</h2>
    <p>Dear {$order['shipping_name']},</p>
    <p>Your order #{$order['order_number']} has been confirmed and is now being prepared.</p>
    <p>We will notify you when your order ships.</p>
    <p>Thank you for your purchase!</p>
    ";
    
    send_email($order['shipping_email'], $subject, $message);
}

function sendOrderCancelledEmail($order) {
    require_once 'includes/mailer.php';
    
    $subject = "Order #{$order['order_number']} Cancelled";
    $message = "
    <h2>Order Cancelled</h2>
    <p>Dear {$order['shipping_name']},</p>
    <p>Your order #{$order['order_number']} has been cancelled as requested.</p>
    <p>If you have any questions, please contact us.</p>
    ";
    
    send_email($order['shipping_email'], $subject, $message);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .confirmation-card {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            max-width: 500px;
            width: 90%;
        }
        .icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        .success .icon {
            color: #28a745;
        }
        .info .icon {
            color: #17a2b8;
        }
    </style>
</head>
<body>
    <div class="confirmation-card <?= $message_type ?>">
        <div class="icon">
            <?php if ($message_type === 'success'): ?>
                <i class="fas fa-check-circle"></i>
            <?php else: ?>
                <i class="fas fa-info-circle"></i>
            <?php endif; ?>
        </div>
        <h2 class="mb-3">Order Processed</h2>
        <p class="mb-4"><?= $message ?></p>
        <a href="<?= base_url('orders') ?>" class="btn btn-primary">View My Orders</a>
        <a href="<?= base_url() ?>" class="btn btn-outline-secondary ms-2">Back to Home</a>
    </div>
</body>
</html> 
