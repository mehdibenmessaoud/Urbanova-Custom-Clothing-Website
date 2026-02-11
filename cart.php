<?php
require_once 'config/config.php';
require_once 'config/db.php';
require_once 'includes/helpers.php';
require_once 'includes/cart.php';
require_once 'includes/products.php';
require_once 'includes/functions.php';

$cart = new Cart($pdo);
$products = new Products($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart'])) {
        try {
            $product_id = $_POST['product_id'];
            $variant_id = $_POST['variant_id'] ?? '';
            $quantity = (int)$_POST['quantity'];
            // Set the quantity directly (no doubling)
            $cart->update_quantity($product_id, $variant_id, $quantity);
            set_flash_message('success', 'Cart updated successfully!');
        } catch (Exception $e) {
            set_flash_message('error', $e->getMessage());
        }
    } elseif (isset($_POST['remove_item'])) {
        try {
            $product_id = $_POST['product_id'];
            $variant_id = $_POST['variant_id'] ?? '';
            $cart->remove_item($product_id, $variant_id);
            set_flash_message('success', 'Item removed from cart!');
        } catch (Exception $e) {
            set_flash_message('error', $e->getMessage());
        }
    } elseif (isset($_POST['clear_cart'])) {
        try {
            $cart->clear();
            set_flash_message('success', 'Cart cleared successfully!');
        } catch (Exception $e) {
            set_flash_message('error', $e->getMessage());
        }
    }
    header('Location: ' . get_current_url());
    exit();
}

$items = $cart->get_items();
$offer_breakdown = apply_offers_to_cart($items, $pdo, $_SESSION['user_id'] ?? null, $_POST['coupon_code'] ?? null);
$total = $offer_breakdown['final_total'];

$detailed_items = [];
foreach ($items as $product_key => $quantity) {
    $parts = explode('-', $product_key);
    if (strpos($product_key, 'design-') === 0) {
        // Parse design id and size from key: design-123-size-M
        $matches = [];
        $design_id = null;
        $selected_size = null;
        if (preg_match('/design-(\d+)(?:-size-([A-Z]+))?/i', $product_key, $matches)) {
            $design_id = isset($matches[1]) ? (int)$matches[1] : null;
            $selected_size = isset($matches[2]) ? strtoupper($matches[2]) : null;
        }
        $stmt = $pdo->prepare("SELECT d.*, u.username FROM designs d JOIN users u ON d.user_id = u.id WHERE d.id = ?");
        $stmt->execute([$design_id]);
        $design = $stmt->fetch();
        if ($design) {
            $detailed_items[] = [
                'type' => 'design',
                'design_id' => $design['id'],
                'quantity' => $quantity,
                'details' => $design,
                'designer' => $design['username'],
                'selected_size' => $selected_size ?? strtoupper($design['size']),
            ];
        }
        continue;
    }
    $product_id = $parts[0];
    $variant_id = isset($parts[1]) ? $parts[1] : null;
    $product_details = $cart->get_product_details($product_key);
    if ($product_details) {
        $variants_stmt = $pdo->prepare("SELECT id, size, color FROM product_variants WHERE product_id = ?");
        $variants_stmt->execute([$product_id]);
        $variants = $variants_stmt->fetchAll(PDO::FETCH_ASSOC);
        $current_variant = null;
        foreach ($variants as $variant) {
            if ($variant['id'] == $variant_id) {
                $current_variant = $variant;
                break;
            }
        }
        $image_stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
        $image_stmt->execute([$product_id]);
        $image = $image_stmt->fetchColumn();
        $detailed_items[] = [
            'type' => 'product',
            'product_id' => $product_id,
            'variant_id' => $variant_id,
            'quantity' => $quantity,
            'details' => array_merge($product_details, ['image' => $image]),
            'variants' => $variants,
            'current_variant' => $current_variant
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6366f1;
            --primary-dark: #4f46e5;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --danger-color: #ef4444;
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

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f8fafc;
            color: var(--text-color);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .cart-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 1rem 1rem;
        }

        .cart-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .cart-header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .cart-empty {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 1rem;
            box-shadow: var(--shadow);
            margin: 2rem 0;
        }

        .cart-empty i {
            font-size: 4rem;
            color: var(--text-muted);
            margin-bottom: 1.5rem;
        }

        .cart-empty h2 {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 1rem;
        }

        .cart-empty p {
            color: var(--text-muted);
            margin-bottom: 2rem;
            font-size: 1.1rem;
        }

        .cart-layout {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .cart-items {
            background: white;
            border-radius: 1rem;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .cart-items-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            background: var(--light-color);
        }

        .cart-items-header h2 {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--text-color);
            margin: 0;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 120px 1fr auto auto;
            gap: 1.5rem;
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            align-items: center;
            transition: background-color 0.2s ease;
        }

        .cart-item:hover {
            background-color: var(--light-color);
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .item-image {
            width: 120px;
            height: 120px;
            border-radius: 0.75rem;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            background: white;
        }

        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .item-details {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .item-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-color);
            line-height: 1.3;
        }

        .item-designer {
            color: var(--primary-color);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .item-variant {
            color: var(--text-muted);
            font-size: 0.9rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .item-variant span {
            background: var(--light-color);
            padding: 0.25rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.8rem;
        }

        .item-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary-color);
            text-align: center;
        }

        .item-actions {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            align-items: center;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--light-color);
            padding: 0.5rem;
            border-radius: 0.5rem;
        }

        .quantity-btn {
            width: 44px;
            height: 44px;
            border: 2px solid var(--primary-color);
            border-radius: 50%;
            background: #fff7ed;
            color: var(--primary-color);
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(234,88,12,0.08);
        }

        .quantity-btn:hover {
            background: var(--primary-color);
            color: #fff7ed;
            border-color: var(--primary-hover);
            box-shadow: 0 4px 12px rgba(234,88,12,0.18);
        }

        .quantity-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .quantity-input {
            width: 60px;
            text-align: center;
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            font-weight: 500;
            background: white;
        }

        .update-btn {
            background: var(--success-color);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .update-btn:hover {
            background: #0d9488;
            transform: translateY(-1px);
        }

        .remove-btn {
            background: none;
            border: none;
            color: var(--danger-color);
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 0.5rem;
            transition: all 0.2s ease;
            font-size: 1rem;
        }

        .remove-btn:hover {
            background: var(--danger-color);
            color: white;
        }

        .cart-summary {
            background: white;
            border-radius: 1rem;
            box-shadow: var(--shadow);
            padding: 1.5rem;
            height: fit-content;
            position: sticky;
            top: 2rem;
        }

        .summary-header {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            color: var(--text-color);
            font-size: 1rem;
        }

        .summary-row.total {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 2px solid var(--border-color);
        }

        .checkout-btn {
            width: 100%;
            padding: 1rem 1.5rem;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 0.75rem;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1.5rem;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .checkout-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            color: white;
        }

        .cart-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 2rem;
            padding: 1.5rem;
            background: white;
            border-radius: 1rem;
            box-shadow: var(--shadow);
        }

        .continue-shopping {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border: 2px solid var(--primary-color);
            border-radius: 0.75rem;
            transition: all 0.3s ease;
        }

        .continue-shopping:hover {
            background: var(--primary-color);
            color: white;
            text-decoration: none;
        }

        .clear-cart {
            background: none;
            border: 2px solid var(--danger-color);
            color: var(--danger-color);
            padding: 0.75rem 1.5rem;
            border-radius: 0.75rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .clear-cart:hover {
            background: var(--danger-color);
            color: white;
        }

        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .badge-primary {
            background: var(--primary-color);
            color: white;
        }

        .badge-secondary {
            background: var(--secondary-color);
            color: white;
        }

        .loading {
            opacity: 0.6;
            pointer-events: none;
        }

        @media (max-width: 1024px) {
            .cart-layout {
                grid-template-columns: 1fr;
            }
            
            .cart-summary {
                position: static;
            }
        }

        @media (max-width: 768px) {
            .cart-header h1 {
                font-size: 2rem;
            }
            
            .cart-item {
                grid-template-columns: 100px 1fr;
                gap: 1rem;
            }
            
            .item-price {
                grid-column: 1 / -1;
                text-align: left;
                margin-top: 0.5rem;
            }
            
            .item-actions {
                grid-column: 1 / -1;
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
                margin-top: 1rem;
            }
            
            .cart-actions {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .cart-item {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .item-image {
                width: 100px;
                height: 100px;
                margin: 0 auto;
            }
            
            .quantity-controls {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="cart-header">
        <div class="container">
            <h1><i class="fas fa-shopping-cart"></i> Shopping Cart</h1>
            <p>Review your items and proceed to checkout</p>
        </div>
    </div>

    <div class="container">
        <?php if (empty($detailed_items)): ?>
            <div class="cart-empty">
                <i class="fas fa-shopping-cart"></i>
                <h2>Your cart is empty</h2>
                <p>Looks like you haven't added any items to your cart yet.</p>
                <a href="<?= base_url('shop') ?>" class="checkout-btn">
                    <i class="fas fa-arrow-left"></i> Start Shopping
                </a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="cart-items">
                    <div class="cart-items-header">
                        <h2 style="color: black;"><i class="fas fa-box"></i> Cart Items (<?= count($detailed_items) ?>)</h2>
                    </div>
                    
                    <?php foreach ($detailed_items as $item): ?>
                        <div class="cart-item" data-item-id="<?= $item['type'] === 'design' ? 'design-' . $item['details']['id'] . '-size-' . $item['selected_size'] : $item['product_id'] . '-' . $item['variant_id'] ?>">
                            <div class="item-image">
                                <?php if ($item['type'] === 'design'): ?>
                                    <a href="<?= design_preview_url($item['details']) ?>">
                                        <img src="<?= htmlspecialchars($item['details']['front_preview']) ?>" alt="Design Preview">
                                    </a>
                                <?php else: ?>
                                    <img src="<?= $item['details']['image'] ? 'uploads/products/' . htmlspecialchars($item['details']['image']) : 'assets/images/placeholder.jpg'; ?>" alt="Product Image">
                                <?php endif; ?>
                            </div>
                            
                            <div class="item-details">
                                <div class="item-title">
                                    <?php if ($item['type'] === 'design'): ?>
                                        <a style="color: black;"href="<?= design_preview_url($item['details']) ?>" style="text-decoration:none;color:inherit;">
                                            <?= htmlspecialchars($item['details']['name']) ?>
                                        </a>
                                    <?php else: ?>
                                        <?= htmlspecialchars($item['details']['name']) ?>
                                    <?php endif; ?>
                                </div>
                                <?php if ($item['type'] === 'design'): ?>
                                    <div class="item-designer">By <?= htmlspecialchars($item['designer']) ?></div>
                                    <div class="item-variant">
                                        <span class="badge badge-primary" style="color: #fff; background: #6366f1;"><?= ucfirst($item['details']['product_type']) ?></span>
                                        <span class="badge badge-secondary" style="color: #222; background: #e9ecef;">
                                            <?= ucfirst($item['details']['color']) ?>
                                        </span>
                                        <span class="badge badge-secondary" style="color: #222; background: #e9ecef;">Size <?= htmlspecialchars($item['selected_size']) ?></span>
                                    </div>
                                <?php else: ?>
                                    <?php if ($item['current_variant']): ?>
                                        <div class="item-variant">
                                            <span class="badge badge-secondary">Size <?= htmlspecialchars($item['current_variant']['size']) ?></span>
                                            <span class="badge badge-secondary"><?= htmlspecialchars($item['current_variant']['color']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            
                            <div class="item-price">
                                <?php
                                if ($item['type'] === 'design') {
                                    $stmt = $pdo->prepare('SELECT * FROM designs WHERE id = ?');
                                    $stmt->execute([$item['details']['id']]);
                                    $full_design = $stmt->fetch(PDO::FETCH_ASSOC);
                                    $breakdown = $full_design ? calculate_design_price_breakdown($full_design, $pdo) : ['final_price' => $item['details']['price']];
                                    // Use $breakdown['final_price'] for display
                                } else {
                                    echo '$'.number_format($item['details']['price'], 2);
                                }
                                ?>
                            </div>
                            
                            <div class="item-actions">
                                <div class="quantity-controls">
                                    <button type="button" class="quantity-btn" onclick="changeQuantity(this, -1)" <?= $item['quantity'] <= 1 ? 'disabled' : '' ?>>
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <input type="number" class="quantity-input" value="<?= $item['quantity'] ?>" min="1" max="99" 
                                           data-product-id="<?= $item['type'] === 'design' ? 'design-' . $item['details']['id'] . '-size-' . $item['selected_size'] : $item['product_id'] ?>"
                                           data-variant-id="<?= $item['type'] === 'design' ? '' : $item['variant_id'] ?>"
                                           onchange="updateQuantity(this)">
                                    <button type="button" class="quantity-btn" onclick="changeQuantity(this, 1)" <?= $item['quantity'] >= 99 ? 'disabled' : '' ?>>
                                        <i class="fas fa-plus"></i>
                                    </button>
                                    <button type="button" class="update-btn" onclick="updateCartItem(this)" title="Update quantity">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </div>
                                
                                <button type="button" class="remove-btn" onclick="removeCartItem(this)" title="Remove item">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="cart-summary">
                    <div style="color: black;"class="summary-header">
                        <i class="fas fa-receipt"></i> Order Summary
                    </div>
                    <div style="color: black;" class="summary-row">
                        <span>Subtotal (<?= count($detailed_items) ?> items)</span>
                        <span><?= number_format($offer_breakdown['subtotal'], 2) ?> TND</span>
                    </div>
                    <?php if ($offer_breakdown['discount_total'] > 0): ?>
                    <div class="summary-row text-success">
                        <span>Discounts</span>
                        <span>- <?= number_format($offer_breakdown['discount_total'], 2) ?> TND</span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($offer_breakdown['applied_offers'])): ?>
                    <div class="summary-row">
                        <span>Applied Offers:</span>
                        <span></span>
                    </div>
                    <ul class="list-unstyled mb-2">
                        <?php foreach ($offer_breakdown['applied_offers'] as $offer): ?>
                        <li><b><?= htmlspecialchars($offer['name']) ?></b>: <?= htmlspecialchars($offer['description']) ?><?php if ($offer['discount'] > 0): ?> (<?= number_format($offer['discount'], 2) ?> TND)<?php endif; ?><?php if ($offer['free_shipping']): ?> (Free Shipping)<?php endif; ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                    <div style="color: black;" class="summary-row">
                        <span>Shipping</span>
                        <span><?= $offer_breakdown['free_shipping'] ? 'Free' : 'Calculated at checkout' ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span><?= number_format($offer_breakdown['final_total'], 2) ?> TND</span>
                    </div>
                    <a href="<?= base_url('checkout') ?>" class="checkout-btn">
                        <i class="fas fa-lock"></i> Proceed to Checkout
                    </a>
                    <div style="text-align: center; margin-top: 1rem;">
                        <small class="text-muted">
                            <i class="fas fa-shield-alt"></i> Secure checkout powered by Stripe
                        </small>
                    </div>
                </div>
            </div>
            
            <div class="cart-actions">
                <a href="<?= base_url('shop') ?>" class="continue-shopping">
                    <i class="fas fa-arrow-left"></i> Continue Shopping
                </a>
                
                <button type="button" class="clear-cart" onclick="clearCart()">
                    <i class="fas fa-trash"></i> Clear Cart
                </button>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Function to change quantity with +/- buttons
        function changeQuantity(button, change) {
            const input = button.parentElement.querySelector('.quantity-input');
            const newValue = Math.max(1, Math.min(99, parseInt(input.value) + change));
            input.value = newValue;
            
            // Update button states
            const minusBtn = button.parentElement.querySelector('.quantity-btn:first-child');
            const plusBtn = button.parentElement.querySelector('.quantity-btn:nth-child(3)');
            
            minusBtn.disabled = newValue <= 1;
            plusBtn.disabled = newValue >= 99;
            
            // Auto-update cart after a short delay
            clearTimeout(input.updateTimeout);
            input.updateTimeout = setTimeout(() => {
                updateCartItem(button.parentElement.querySelector('.update-btn'));
            }, 1000);
        }
        
        // Function to update quantity when input changes
        function updateQuantity(input) {
            const value = parseInt(input.value);
            if (isNaN(value) || value < 1) {
                input.value = 1;
            } else if (value > 99) {
                input.value = 99;
            }
            
            // Update button states
            const minusBtn = input.parentElement.querySelector('.quantity-btn:first-child');
            const plusBtn = input.parentElement.querySelector('.quantity-btn:nth-child(3)');
            
            minusBtn.disabled = value <= 1;
            plusBtn.disabled = value >= 99;
        }
        
        // Function to update cart item
        function updateCartItem(button) {
            const cartItem = button.closest('.cart-item');
            const input = cartItem.querySelector('.quantity-input');
            const productId = input.dataset.productId;
            const variantId = input.dataset.variantId;
            const quantity = parseInt(input.value);
            
            if (isNaN(quantity) || quantity < 1) {
                alert('Please enter a valid quantity (1-99)');
                return;
            }
            
            // Show loading state
            cartItem.classList.add('loading');
            button.disabled = true;
            
            // Create form data
            const formData = new FormData();
            formData.append('update_cart', '1');
            formData.append('product_id', productId);
            formData.append('variant_id', variantId);
            formData.append('quantity', quantity);
            
            // Send request
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    window.location.reload();
                } else {
                    throw new Error('Network response was not ok');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to update cart. Please try again.');
                cartItem.classList.remove('loading');
                button.disabled = false;
            });
        }
        
        // Function to remove cart item
        function removeCartItem(button) {
            if (!confirm('Are you sure you want to remove this item from your cart?')) {
                return;
            }
            
            const cartItem = button.closest('.cart-item');
            const input = cartItem.querySelector('.quantity-input');
            const productId = input.dataset.productId;
            const variantId = input.dataset.variantId;
            
            // Show loading state
            cartItem.classList.add('loading');
            button.disabled = true;
            
            // Create form data
            const formData = new FormData();
            formData.append('remove_item', '1');
            formData.append('product_id', productId);
            formData.append('variant_id', variantId);
            
            // Send request
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    window.location.reload();
                } else {
                    throw new Error('Network response was not ok');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to remove item. Please try again.');
                cartItem.classList.remove('loading');
                button.disabled = false;
            });
        }
        
        // Function to clear cart
        function clearCart() {
            if (!confirm('Are you sure you want to clear your entire cart? This action cannot be undone.')) {
                return;
            }
            
            // Show loading state
            document.body.classList.add('loading');
            
            // Create form data
            const formData = new FormData();
            formData.append('clear_cart', '1');
            
            // Send request
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    window.location.reload();
                } else {
                    throw new Error('Network response was not ok');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to clear cart. Please try again.');
                document.body.classList.remove('loading');
            });
        }
        
        // Add keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && e.target.classList.contains('quantity-input')) {
                e.preventDefault();
                const updateBtn = e.target.parentElement.querySelector('.update-btn');
                if (updateBtn) {
                    updateCartItem(updateBtn);
                }
            }
        });
    </script>
</body>
</html>
