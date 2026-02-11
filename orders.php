<?php
require_once 'config/config.php';
require_once 'includes/cart.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

require_login();

// Initialize handlers
$cart = new Cart($pdo);
$auth = new Auth($pdo);

// Get user's orders
try {
    $orders = $cart->get_user_orders($_SESSION['user_id']);
} catch (Exception $e) {
    set_flash_message('error', $e->getMessage());
    $orders = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - <?php echo SITE_NAME; ?></title>
    <!-- Updated to modern fonts and styling -->
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@300;400;500;600;700&family=Open+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #ea580c;
            --primary-hover: #dc2626;
            --text-dark: #1f2937;
            --text-muted: #6b7280;
            --border-light: #e5e7eb;
            --bg-light: #f9fafb;
        }
        
        body {
            font-family: 'Open Sans', sans-serif;
            background-color: #ffffff;
            color: var(--text-dark);
        }
        
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, #f97316 100%);
            color: white;
            padding: 4rem 0 3rem;
            margin-bottom: 3rem;
            text-align: center;
        }
        
        .hero-section h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .order-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        
        .order-header {
            padding: 2rem;
            border-bottom: 1px solid var(--border-light);
            background: var(--bg-light);
        }
        
        .order-info {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .info-group {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .info-label {
            color: var(--text-muted);
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .info-value {
            color: var(--text-dark);
            font-weight: 600;
            font-size: 1rem;
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-badge.pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-badge.processing {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .status-badge.shipped {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-badge.delivered {
            background: #dcfce7;
            color: #166534;
        }
        
        .status-badge.cancelled {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .order-items {
            padding: 2rem;
        }
        
        .order-item {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-light);
        }
        
        .order-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .item-image {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            overflow: hidden;
            background: var(--bg-light);
            flex-shrink: 0;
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
            color: var(--text-dark);
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .item-variant {
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }
        
        .item-price {
            color: var(--primary-color);
            font-weight: 600;
            font-size: 1rem;
        }
        
        .order-footer {
            padding: 2rem;
            background: var(--bg-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .order-total {
            color: var(--text-dark);
            font-size: 1.25rem;
            font-weight: 700;
        }
        
        .order-actions {
            display: flex;
            gap: 1rem;
        }
        
        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
        }
        
        .btn-primary:hover {
            background: var(--primary-hover);
            border-color: var(--primary-hover);
        }
        
        .btn-outline-secondary {
            color: var(--text-dark);
            border-color: var(--border-light);
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
        }
        
        .btn-outline-secondary:hover {
            background: var(--bg-light);
            border-color: var(--text-muted);
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--text-muted);
            margin-bottom: 1.5rem;
            opacity: 0.5;
        }
        
        @media (max-width: 768px) {
            .hero-section {
                padding: 3rem 0 2rem;
            }
            
            .hero-section h1 {
                font-size: 2rem;
            }
            
            .order-header {
                padding: 1.5rem;
            }
            
            .order-info {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
            
            .order-items {
                padding: 1.5rem;
            }
            
            .order-footer {
                padding: 1.5rem;
                flex-direction: column;
                align-items: stretch;
            }
            
            .order-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Updated hero section with modern styling -->
    <div class="hero-section">
        <div class="container">
            <h1><i class="fas fa-shopping-bag me-3"></i>My Orders</h1>
            <p class="lead mb-0">Track and manage your orders</p>
        </div>
    </div>

    <div class="container">
        <?php if (empty($orders)): ?>
            <!-- Updated empty state with modern styling -->
            <div class="empty-state">
                <i class="fas fa-shopping-bag"></i>
                <h2 class="mb-3">No Orders Yet</h2>
                <p class="text-muted mb-4">You haven't placed any orders yet. Start shopping to see your orders here!</p>
                <a href="<?= base_url('shop') ?>" class="btn btn-primary">
                    <i class="fas fa-search me-2"></i>Start Shopping
                </a>
            </div>
        <?php else: ?>
            <!-- Updated orders list with modern styling -->
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                            <div class="order-info">
                                <div class="info-group">
                                    <span class="info-label">Order Number</span>
                                    <span class="info-value">#<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?></span>
                                </div>
                                <div class="info-group">
                                    <span class="info-label">Date</span>
                                    <span class="info-value"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></span>
                                </div>
                                <div class="info-group">
                                    <span class="info-label">Total</span>
                                    <span class="info-value"><?php echo format_price($order['total_amount']); ?></span>
                                </div>
                            </div>
                            <span class="status-badge <?php echo $order['status']; ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="order-items">
                        <?php foreach ($order['items'] as $item): ?>
                            <div class="order-item">
                                <div class="item-image">
                                    <?php if ($item['item_type'] === 'design'): ?>
                                        <img src="<?php echo $item['product']['image'] ? $item['product']['image'] : 'assets/images/placeholder.jpg'; ?>"
                                            alt="<?php echo $item['product']['name']; ?>">
                                    <?php else: ?>
                                        <img src="<?php echo $item['product']['image'] ? 'uploads/products/' . $item['product']['image'] : 'assets/images/placeholder.jpg'; ?>"
                                            alt="<?php echo $item['product']['name']; ?>">
                                    <?php endif; ?>
                                </div>
                                <div class="item-details">
                                    <h5 class="item-title"><?php echo $item['product']['name']; ?></h5>
                                    <?php if ($item['item_type'] === 'design' && $item['designer']): ?>
                                        <p class="item-variant">
                                            Designer: <?php echo htmlspecialchars($item['designer']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <p class="item-variant">
                                        Size: <?php echo $item['variant']['size']; ?> |
                                        Color: <?php echo $item['variant']['color']; ?>
                                    </p>
                                    <p class="item-price">
                                        <?php echo format_price($item['price']); ?> x <?php echo $item['quantity']; ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="order-footer">
                        <div class="order-total">
                            Total: <?php echo format_price($order['total_amount']); ?>
                        </div>
                        <div class="order-actions">
                            <a href="<?= base_url('order-confirmation?id=' . $order['id']) ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-eye me-2"></i>View Details
                            </a>
                            <?php if ($order['status'] === 'pending'): ?>
                                <button class="btn btn-primary" onclick="showCancelConfirmation(<?php echo $order['id']; ?>)">
                                    <i class="fas fa-times me-2"></i>Cancel Order
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>

    <!-- Cancel Confirmation Modal -->
    <div class="cancel-confirmation" id="cancelModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
        <div class="cancel-modal" style="background:white; border-radius:10px; padding:2rem; max-width:400px; width:90%; text-align:center; margin:auto;">
            <h3>Cancel Order</h3>
            <p>Are you sure you want to cancel this order? This action cannot be undone.</p>
            <div class="cancel-modal-buttons" style="display:flex; gap:1rem;">
                <button class="cancel-cancel-btn btn btn-secondary" onclick="hideCancelConfirmation()">No, Keep Order</button>
                <button class="cancel-confirm-btn btn btn-danger" onclick="cancelOrderConfirmed()">Yes, Cancel Order</button>
            </div>
        </div>
    </div>
    <script>
        let cancelOrderId = null;
        function showCancelConfirmation(orderId) {
            cancelOrderId = orderId;
            document.getElementById('cancelModal').style.display = 'flex';
        }
        function hideCancelConfirmation() {
            document.getElementById('cancelModal').style.display = 'none';
            cancelOrderId = null;
        }
        function cancelOrderConfirmed() {
            const confirmBtn = document.querySelector('.cancel-confirm-btn');
            const originalText = confirmBtn.textContent;
            confirmBtn.textContent = 'Cancelling...';
            confirmBtn.disabled = true;
                fetch('<?php echo rtrim(BASE_URL, '/'); ?>/api/cancel-order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    order_id: cancelOrderId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Order cancelled successfully!');
                    window.location.href = '<?php echo rtrim(BASE_URL, '/'); ?>/orders.php';
                } else {
                    alert(data.message || 'Failed to cancel order');
                    confirmBtn.textContent = originalText;
                    confirmBtn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while cancelling the order');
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
            if (e.key === 'Escape' && document.getElementById('cancelModal').style.display === 'flex') {
                hideCancelConfirmation();
            }
        });
    </script>
</body>
</html>
