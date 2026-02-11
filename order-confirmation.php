<?php
require_once 'config/config.php';
require_once 'includes/cart.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Initialize handlers
$cart = new Cart($pdo);
$auth = new Auth($pdo);

// Check if user is logged in
if (!$auth->is_logged_in()) {
    header('Location: login.php');
    exit();
}

// Get order ID from URL
$order_id = $_GET['id'] ?? null;

if (!$order_id) {
    header('Location: shop.php');
    exit();
}

// Get order details
try {
    $order = $cart->get_order($order_id);
    if (!$order || $order['user_id'] != $_SESSION['user_id']) {
        header('Location: shop.php');
        exit();
    }
} catch (Exception $e) {
    set_flash_message('error', $e->getMessage());
    header('Location: shop.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - Bladi Crew</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6366f1;
            --primary-dark: #4f46e5;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --danger-color: #dc3545;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --light-color: #f8fafc;
            --dark-color: #1e293b;
            --border-color: #e2e8f0;
            --text-color: #334155;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        }
        .confirmation-container {
            padding: 2rem 0;
        }
        
        .confirmation-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .confirmation-header i {
            font-size: 4rem;
            color: var(--success-color);
            margin-bottom: 1rem;
        }
        
        .confirmation-header h1 {
            color: #000 !important;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .confirmation-header p {
            color: #000 !important;
        }
        
        .confirmation-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }
        
        .order-details {
            background: white;
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 2rem;
        }
        
        .section-header {
            color: #000 !important;
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .order-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .info-group {
            margin-bottom: 1rem;
        }
        
        .info-label {
            color: #000 !important;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }
        
        .info-value {
            color: #000 !important;
            font-weight: 500;
        }
        
        .order-items {
            margin-bottom: 2rem;
        }
        
        .order-item {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .order-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .item-image {
            width: 80px;
            height: 80px;
            border-radius: 5px;
            overflow: hidden;
        }
        
        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .item-details {
            flex: 1;
        }
        
        .item-title {
            color: #000 !important;
            font-size: 1rem;
            margin-bottom: 0.25rem;
        }
        
        .item-variant {
            color: #000 !important;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }
        
        .item-price {
            color: var(--primary-color);
            font-weight: 600;
        }
        
        .address-section {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .address-card {
            background: var(--background);
            padding: 1.5rem;
            border-radius: 5px;
        }
        
        .address-card h3 {
            color: #000 !important;
            font-size: 1.1rem;
            margin-bottom: 1rem;
        }
        
        .address-details {
            color: #000 !important;
            line-height: 1.6;
        }
        
        .order-summary {
            background: white;
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 1.5rem;
            height: fit-content;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            color: #000 !important;
        }
        
        .summary-row.total {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .action-btn {
            flex: 1;
            padding: 1rem;
            text-align: center;
            border-radius: 5px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .primary-btn {
            background: var(--primary-gradient);
            color: white;
            border: none;
        }
        
        .secondary-btn {
            background: white;
            color: var(--text-color);
            border: 1px solid var(--border-color);
        }
        
        .danger-btn {
            background: #dc3545 !important;
            color: white !important;
            border: 2px solid #dc3545 !important;
            opacity: 1 !important;
            visibility: visible !important;
            display: inline-block !important;
            text-decoration: none !important;
            font-weight: 600 !important;
            box-shadow: 0 2px 4px rgba(220, 53, 69, 0.3) !important;
        }
        
        .danger-btn:hover {
            background: #c82333 !important;
            border-color: #c82333 !important;
            color: white !important;
            opacity: 1 !important;
            visibility: visible !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 4px 8px rgba(220, 53, 69, 0.4) !important;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .cancel-confirmation {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .cancel-modal {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            max-width: 400px;
            width: 90%;
            text-align: center;
        }
        
        .cancel-modal h3 {
            color: #000 !important;
            margin-bottom: 1rem;
        }
        
        .cancel-modal p {
            color: #000 !important;
            margin-bottom: 1.5rem;
        }
        
        .cancel-modal-buttons {
            display: flex;
            gap: 1rem;
        }
        
        .cancel-modal-buttons button {
            flex: 1;
            padding: 0.75rem;
            border-radius: 5px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .cancel-confirm-btn {
            background: #dc3545 !important;
            color: white !important;
            border: 2px solid #dc3545 !important;
            font-weight: 600 !important;
            box-shadow: 0 2px 4px rgba(220, 53, 69, 0.3) !important;
        }
        
        .cancel-confirm-btn:hover {
            background: #c82333 !important;
            border-color: #c82333 !important;
            color: white !important;
            transform: translateY(-1px) !important;
            box-shadow: 0 4px 8px rgba(220, 53, 69, 0.4) !important;
        }
        
        .cancel-cancel-btn {
            background: #6c757d !important;
            color: white !important;
            border: 2px solid #6c757d !important;
            font-weight: 600 !important;
            box-shadow: 0 2px 4px rgba(108, 117, 125, 0.3) !important;
        }
        
        .cancel-cancel-btn:hover {
            background: #5a6268 !important;
            border-color: #5a6268 !important;
            color: white !important;
            transform: translateY(-1px) !important;
            box-shadow: 0 4px 8px rgba(108, 117, 125, 0.4) !important;
        }
        
        @media (max-width: 768px) {
            .confirmation-grid {
                grid-template-columns: 1fr;
            }
            
            .order-info {
                grid-template-columns: 1fr;
            }
            
            .address-section {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <div class="confirmation-container">
            <div class="confirmation-header">
                <i class="fas fa-check-circle"></i>
                <h1>Order Confirmed!</h1>
                <p>Thank you for your purchase. Your order has been received.</p>
            </div>
            
            <div class="confirmation-grid">
                <div class="order-details">
                    <h2 style="color: black;"class="section-header">Order Details</h2>
                    
                    <div class="order-info">
                        <div class="info-group">
                            <div class="info-label">Order Number</div>
                            <div style="color: black;"class="info-value">#<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?></div>
                        </div>
                        <div class="info-group">
                            <div class="info-label">Date</div>
                            <div style="color: black;"class="info-value"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></div>
                        </div>
                        <div class="info-group">
                            <div class="info-label">Status</div>
                            <div style="color: black;"class="info-value">
                                <span class="status-badge <?php echo $order['status']; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </div>
                        </div>
                        <div class="info-group">
                            <div class="info-label">Payment Method</div>
                            <div style="color: black;"class="info-value"><?php echo ucfirst($order['payment_method']); ?></div>
                        </div>
                    </div>
                    
                    <div class="order-items">
                        <h3 style="color: black;"class="section-header">Items</h3>
                        <?php if (!empty($order['items'])): ?>
                            <?php foreach ($order['items'] as $item): ?>
                            <div class="order-item">
                                <div class="item-image">
                                    <?php if ($item['item_type'] === 'design'): ?>
                                        <img src="<?php echo $item['item_image'] ? $item['item_image'] : 'assets/images/placeholder.jpg'; ?>"
                                            alt="<?php echo $item['item_name']; ?>">
                                    <?php else: ?>
                                        <img src="<?php echo $item['item_image'] ? 'uploads/products/' . $item['item_image'] : 'assets/images/placeholder.jpg'; ?>"
                                            alt="<?php echo $item['item_name']; ?>">
                                    <?php endif; ?>
                                </div>
                                <div class="item-details">
                                    <h4 style="color: black;"class="item-title"><?php echo $item['item_name']; ?></h4>
                                    <?php if ($item['item_type'] === 'design' && $item['designer_name']): ?>
                                        <p class="item-variant">
                                            Designer: <?php echo htmlspecialchars($item['designer_name']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($item['item_size'] && $item['item_color']): ?>
                                    <p class="item-variant">
                                        Size: <?php echo $item['item_size']; ?> |
                                        Color: <?php echo $item['item_color']; ?>
                                    </p>
                                    <?php endif; ?>
                                    <p class="item-price">
                                        <?php echo format_price($item['price']); ?> x <?php echo $item['quantity']; ?>
                                    </p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>No items found for this order.</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="address-section">
                        <div class="address-card">
                            <h3>Shipping Address</h3>
                            <div class="address-details">
                                <?php echo nl2br($order['shipping_address']); ?>
                                <?php if ($order['shipping_phone']): ?>
                                    <br>Phone: <?php echo $order['shipping_phone']; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="address-card">
                            <h3>Billing Address</h3>
                            <div class="address-details">
                                <?php echo nl2br($order['billing_address']); ?>
                                <?php if ($order['shipping_phone']): ?>
                                    <br>Phone: <?php echo $order['shipping_phone']; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="order-summary">
                    <h2 style="color: black;"class="section-header">Order Summary</h2>
                    
                    <div style="color: black;"class="summary-row">
                        <span>Subtotal</span>
                        <span><?php echo format_price($order['total_amount'] / 1.1); ?></span>
                    </div>
                    <div style="color: black;"class="summary-row">
                        <span>Shipping</span>
                        <span>Free</span>
                    </div>
                    <div style="color: black;"class="summary-row">
                        <span>Tax</span>
                        <span><?php echo format_price($order['total_amount'] - ($order['total_amount'] / 1.1)); ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span><?php echo format_price($order['total_amount']); ?></span>
                    </div>
                    
                    <div class="action-buttons">
                        <a style="color: black;"href="<?= base_url('shop') ?>" class="action-btn secondary-btn">
                            Continue Shopping
                        </a>
                        <?php if ($order['status'] === 'pending' || $order['status'] === 'preparing'): ?>
                        <button class="action-btn danger-btn" onclick="showCancelConfirmation()">
                            Cancel Order
                        </button>
                        <?php else: ?>
                        <a href="<?= BASE_URL ?>/orders" class="action-btn primary-btn">
                            View My Orders
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cancel Confirmation Modal -->
    <div class="cancel-confirmation" id="cancelModal">
        <div class="cancel-modal">
            <h3>Cancel Order</h3>
            <p>Are you sure you want to cancel this order? This action cannot be undone.</p>
            <div class="cancel-modal-buttons">
                <button class="cancel-cancel-btn" onclick="hideCancelConfirmation()">No, Keep Order</button>
                <button class="cancel-confirm-btn" onclick="cancelOrder(<?php echo $order['id']; ?>)">Yes, Cancel Order</button>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="assets/js/main.js"></script>
    <script>
        function showCancelConfirmation() {
            document.getElementById('cancelModal').style.display = 'flex';
        }
        
        function hideCancelConfirmation() {
            document.getElementById('cancelModal').style.display = 'none';
        }
        
        function cancelOrder(orderId) {
            // Show loading state
            const confirmBtn = document.querySelector('.cancel-confirm-btn');
            const originalText = confirmBtn.textContent;
            confirmBtn.textContent = 'Cancelling...';
            confirmBtn.disabled = true;
            
            fetch('api/cancel-order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    order_id: orderId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success message and redirect
                    alert('Order cancelled successfully!');
                    window.location.href = '<?= BASE_URL ?>/orders';
                } else {
                    alert(data.message || 'Failed to cancel order');
                    // Reset button
                    confirmBtn.textContent = originalText;
                    confirmBtn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while cancelling the order');
                // Reset button
                confirmBtn.textContent = originalText;
                confirmBtn.disabled = false;
            });
        }
        
        // Close modal when clicking outside
        document.getElementById('cancelModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideCancelConfirmation();
            }
        });
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideCancelConfirmation();
            }
        });
    </script>
</body>
</html> 
