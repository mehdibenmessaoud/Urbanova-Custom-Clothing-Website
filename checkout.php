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
    set_flash_message('error', 'Please log in to complete your order.');
    header('Location: ' . BASE_URL . '/login.php?redirect=checkout.php');
    exit();
}

// Add coupon code logic at the top
$coupon_code = isset($_POST['coupon_code']) ? trim($_POST['coupon_code']) : '';

$cart_items = $cart->get_items();
$offer_breakdown = apply_offers_to_cart($cart_items, $pdo, $_SESSION['user_id'] ?? null, $coupon_code);
$cart_total = $offer_breakdown['final_total'];

$discount_message = $offer_breakdown['message']        ?? '';
$applied_discount = $offer_breakdown['discount_total'] ?? '';

// Get detailed cart items for display
$detailed_items = [];
if (!empty($cart_items)) {
    foreach ($cart_items as $product_key => $quantity) {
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
}



// ─── AJAX handler ───
if (isset($_GET['ajax'])) {
    ob_start(); ?>
    <div class="order-summary">
      <div class="summary-header">
        <i class="fas fa-receipt"></i> Order Summary
      </div>

      <!-- coupon UI -->
      <div id="coupon-section" class="mb-3">
        <div class="input-group">
          <input
            id="coupon-input"
            type="text"
            name="coupon_code"
            class="form-control"
            placeholder="Enter coupon code"
            value="<?= htmlspecialchars($coupon_code) ?>"
          >
          <button id="apply-coupon" type="button" class="btn btn-primary">
            Apply
          </button>
        </div>
        <div id="coupon-message">
          <?php if ($discount_message !== ''): ?>
                        <div class="mt-2 text-<?= $applied_discount > 0 ? 'success' : 'danger' ?>">
                            <?= str_replace('$', '', htmlspecialchars($discount_message)) ?><?= $applied_discount > 0 ? ' TND' : '' ?>
                        </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- items list -->
      <div class="order-items mb-3">
        <?php if (!empty($detailed_items)): ?>
          <?php foreach ($detailed_items as $item): ?>
            <!-- your item markup here -->
          <?php endforeach; ?>
        <?php else: ?>
          <div class="text-muted">No items in cart.</div>
        <?php endif; ?>
      </div>

      <!-- subtotal & discounts -->
      <div class="summary-row">
        <span>Subtotal (<?= count($detailed_items) ?> items)</span>
    <span><?= number_format($offer_breakdown['subtotal'], 2) ?> TND</span>
      </div>
      <?php if ($applied_discount > 0): ?>
      <div class="summary-row text-success">
        <span>Discounts</span>
    <span>- <?= number_format($applied_discount, 2) ?> TND</span>
      </div>
      <?php endif; ?>

      <!-- applied offers -->
      <?php if (!empty($offer_breakdown['applied_offers'])): ?>
      <div class="summary-row"><span>Applied Offers:</span><span></span></div>
      <ul class="list-unstyled mb-2">
        <?php foreach ($offer_breakdown['applied_offers'] as $offer): ?>
        <li>
          <b><?= htmlspecialchars($offer['name']) ?></b>:
          <?= htmlspecialchars($offer['description']) ?>
          <?php if ($offer['discount'] > 0): ?>
            (-<?= number_format($offer['discount'], 2) ?> TND)
          <?php endif; ?>
          <?php if ($offer['free_shipping']): ?> (Free Shipping)<?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>

      <!-- shipping, tax, total -->
      <div class="summary-row">
        <span>Shipping</span>
        <span><?= $offer_breakdown['free_shipping'] ? 'Free' : 'Calculated at checkout' ?></span>
      </div>
      <div class="summary-row">
        <span>Tax (10%)</span>
    <span><?= number_format($offer_breakdown['final_total'] * 0.1, 2) ?> TND</span>
      </div>
      <div class="summary-row total">
        <span>Total</span>
    <span><?= number_format($offer_breakdown['final_total'] * 1.1, 2) ?> TND</span>
      </div>

      <!-- place order button & badge -->
      <button type="submit" name="place_order" class="place-order-btn">
        <i class="fas fa-lock"></i> Place Order Securely
      </button>
      <div class="security-badge">
        <small><i class="fas fa-shield-alt"></i> Secure checkout powered by Stripe</small>
      </div>
    </div>
    <?php
    $html = ob_get_clean();
    header('Content-Type: application/json');
    echo json_encode([
      'html'    => $html,
      'success' => $applied_discount > 0,
      'message' => $discount_message,
    ]);
    exit;
}
// ──────────────────────────────────────────────────────────────────────────────


// Debug: Check if cart is empty
if (empty($cart_items)) {
    set_flash_message('error', 'Your cart is empty. Please add items before checkout.');
    header('Location: ' . BASE_URL . '/cart');
    exit();
}



// Handle order submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    try {
        // Validate required fields
        $required_fields = ['shipping_name', 'shipping_email', 'shipping_phone', 'shipping_address', 'shipping_city', 'shipping_state', 'shipping_zip', 'payment_method'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields.");
            }
        }
        
        // Generate confirmation token
        $confirmation_token = bin2hex(random_bytes(32));
        
        // Create order with confirmation token
        $order_id = $cart->create_order_with_confirmation(
            $_SESSION['user_id'],
            $cart_total * 1.1, // Total with tax
            'pending',
            [
                'name' => $_POST['shipping_name'],
                'email' => $_POST['shipping_email'],
                'phone' => $_POST['shipping_phone'],
                'address' => $_POST['shipping_address'],
                'city' => $_POST['shipping_city'],
                'state' => $_POST['shipping_state'],
                'zip' => $_POST['shipping_zip'],
                'country' => $_POST['shipping_country'] ?? 'US'
            ],
            [
                'name' => $_POST['billing_name'] ?? $_POST['shipping_name'],
                'email' => $_POST['billing_email'] ?? $_POST['shipping_email'],
                'phone' => $_POST['billing_phone'] ?? $_POST['shipping_phone'],
                'address' => $_POST['billing_address'] ?? $_POST['shipping_address'],
                'city' => $_POST['billing_city'] ?? $_POST['shipping_city'],
                'state' => $_POST['billing_state'] ?? $_POST['shipping_state'],
                'zip' => $_POST['billing_zip'] ?? $_POST['shipping_zip'],
                'country' => $_POST['billing_country'] ?? $_POST['shipping_country'] ?? 'US'
            ],
            $_POST['payment_method'],
            $confirmation_token
        );
        // Record applied offers usages (so usage limits are enforced for future uses)
        if (!empty($offer_breakdown['applied_offers'])) {
            foreach ($offer_breakdown['applied_offers'] as $offer) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO offer_usages (offer_id, user_id, order_id, used_at) VALUES (?, ?, ?, NOW())");
                    $stmt->execute([ $offer['id'], $_SESSION['user_id'] ?? null, $order_id ]);
                } catch (Exception $e) {
                    // Don't block order success on usage recording, but log for debugging
                    error_log('Failed to record offer usage: ' . $e->getMessage());
                }
            }
        }
        
        // Send confirmation email
        if (!empty($detailed_items)) {
            sendOrderConfirmationEmail($order_id, $confirmation_token, $detailed_items, $cart_total);
        }
        
        // Clear cart
        $cart->clear();
        
        // Redirect to order confirmation
        set_flash_message('success', 'Order placed successfully! Please check your email to confirm your order.');
        header("Location: " . BASE_URL . "/order-confirmation.php?id=" . $order_id);
        exit();
    } catch (Exception $e) {
        set_flash_message('error', $e->getMessage());
    }
}

// Get user details
$user = $auth->get_user($_SESSION['user_id']);

// Function to send order confirmation email
function sendOrderConfirmationEmail($order_id, $confirmation_token, $detailed_items, $cart_total) {
    global $pdo;
    
    // Get order details
    $stmt = $pdo->prepare("
        SELECT o.*, u.username 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    if (!$order) return;
    
    // Prepare email data
    $order_number = $order['order_number'];
    $customer_name = $order['shipping_name'];
    $order_date = $order['created_at'];
    $shipping_address = $order['shipping_address'];
    $subtotal = $cart_total;
    $tax_amount = $cart_total * 0.1; // 10% tax
    $total_amount = $order['total_amount'];
    
    // Prepare order items for email
    $order_items = [];
    if (!empty($detailed_items)) {
        foreach ($detailed_items as $item) {
            if ($item['type'] === 'design') {
                $order_items[] = [
                    'type' => 'design',
                    'name' => $item['details']['name'],
                    'designer' => $item['designer'],
                    'product_type' => $item['details']['product_type'],
                    'color' => $item['details']['color'],
                    'size' => $item['details']['size'],
                    'quantity' => $item['quantity'],
                    'price' => $item['details']['price'],
                    'preview_image' => $item['details']['front_preview'] ?? null
                ];
            } else {
                $order_items[] = [
                    'type' => 'product',
                    'name' => $item['details']['name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['details']['price'],
                    'image' => $item['details']['image'] ?? null,
                    'variant' => $item['current_variant'] ? 
                        $item['current_variant']['size'] . ' - ' . $item['current_variant']['color'] : null
                ];
            }
        }
    }
    
    // Generate confirmation link
    $confirmation_link = SITE_URL . "/confirm-order.php?token=" . urlencode($confirmation_token) . "&action=confirm";
    $decline_link = SITE_URL . "/confirm-order.php?token=" . urlencode($confirmation_token) . "&action=decline";
    
    // Load email template
    ob_start();
    include 'templates/order-confirmation-email.php';
    $email_content = ob_get_clean();
    
    // Send email
    require_once 'includes/mailer.php';
    $subject = "Order Confirmation - Order #$order_number";
    send_email($order['shipping_email'], $subject, $email_content);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Updated to modern fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@300;400;500;600;700&family=Open+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            /* Updated color scheme to match modern design */
            --primary-color: #ea580c;
            --primary-dark: #dc2626;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --light-color: #f9fafb;
            --dark-color: #1f2937;
            --border-color: #e5e7eb;
            --text-color: #1f2937;
            --text-muted: #6b7280;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow: 0 2px 8px 0 rgb(0 0 0 / 0.08);
            --shadow-lg: 0 8px 25px 0 rgb(0 0 0 / 0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            /* Updated font family to match modern design */
            font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #ffffff;
            color: var(--text-color);
            line-height: 1.6;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .checkout-header {
            /* Updated gradient to match modern orange theme */
            background: linear-gradient(135deg, var(--primary-color), #f97316);
            color: white;
            padding: 4rem 0 3rem;
            margin-bottom: 3rem;
            text-align: center;
        }

        .checkout-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .checkout-header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .checkout-empty {
            text-align: center;
            padding: 4rem 2rem;
            background: #fff !important;
            color: #1f2937 !important;
            border-radius: 16px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
            margin: 2rem 0;
        }

        .checkout-empty i {
            font-size: 4rem;
            color: var(--text-muted);
            margin-bottom: 1.5rem;
            opacity: 0.5;
        }

        .checkout-empty h2 {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 1rem;
        }

        .checkout-empty p {
            color: var(--text-muted);
            margin-bottom: 2rem;
            font-size: 1.1rem;
        }

        .checkout-layout {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .checkout-form {
            background: #fff !important;
            color: #1f2937 !important;
            border-radius: 16px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .form-section {
            padding: 2rem;
            border-bottom: 1px solid var(--border-color);
        }

        .form-section:last-child {
            border-bottom: none;
        }

        .form-section h2 {
            font-size: 1.3rem;
            font-weight: 600;
            color: #000 !important;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .form-section h2 i {
            color: var(--primary-color);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            color: #000 !important;
            font-weight: 500;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.2s ease;
            background: white;
            color: #000 !important;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(234, 88, 12, 0.25);
        }

        .form-group input::placeholder {
            color: var(--text-muted);
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: var(--light-color);
            border-radius: 8px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary-color);
        }

        .checkbox-group label {
            margin: 0;
            font-weight: 500;
            color: #000 !important;
        }

        .payment-methods {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }

        .payment-method {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1.5rem 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .payment-method:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .payment-method.active {
            border-color: var(--primary-color);
            background: var(--primary-color);
            color: white;
        }

        .payment-method i {
            font-size: 2rem;
            margin-bottom: 0.75rem;
            display: block;
        }

        .payment-method.active i {
            color: white;
        }

        .payment-method span {
            display: block;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .order-summary {
            background: white;
            border-radius: 16px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
            padding: 1.5rem;
            height: fit-content;
            position: sticky;
            top: 2rem;
        }

        .summary-header {
            font-size: 1.3rem;
            font-weight: 600;
            color: #000 !important;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .summary-header i {
            color: var(--primary-color);
        }

        .order-items {
            margin-bottom: 1.5rem;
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
            width: 60px;
            height: 60px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            background: var(--light-color);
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
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 0.25rem;
            line-height: 1.3;
        }

        .item-designer {
            color: var(--primary-color);
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 0.25rem;
        }

        .item-variant {
            color: #000 !important;
            font-size: 0.8rem;
            margin-bottom: 0.25rem;
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .item-variant span {
            background: var(--light-color);
            padding: 0.125rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
        }

        .item-price {
            color: var(--primary-color);
            font-weight: 600;
            font-size: 0.9rem;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            color: #000 !important;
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

        .place-order-btn {
            width: 100%;
            padding: 1rem 1.5rem;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .place-order-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .place-order-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .security-badge {
            text-align: center;
            margin-top: 1rem;
            padding: 1rem;
            background: var(--light-color);
            border-radius: 8px;
        }

        .security-badge small {
            color: var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .security-badge i {
            color: var(--success-color);
        }

        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        @media (max-width: 1024px) {
            .checkout-layout {
                grid-template-columns: 1fr;
            }
            
            .order-summary {
                position: static;
            }
        }

        @media (max-width: 768px) {
            .checkout-header {
                padding: 3rem 0 2rem;
            }
            
            .checkout-header h1 {
                font-size: 2rem;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .payment-methods {
                grid-template-columns: 1fr;
            }
            
            .form-section {
                padding: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .checkout-header {
                padding: 1.5rem 0;
            }
            
            .checkout-header h1 {
                font-size: 1.8rem;
            }
            
            .form-section {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="checkout-header">
        <div class="container">
            <h1><i class="fas fa-credit-card me-3"></i>Secure Checkout</h1>
            <p>Complete your order safely and securely</p>
        </div>
    </div>

    <div class="container">
        <?php if (empty($detailed_items)): ?>
            <div class="checkout-empty">
                <i class="fas fa-shopping-cart"></i>
                <h2>Your cart is empty</h2>
                <p>Looks like you haven't added any items to your cart yet.</p>
                <a href="<?= base_url('shop') ?>" class="place-order-btn">
                    <i class="fas fa-arrow-left me-2"></i>Start Shopping
                </a>
            </div>
        <?php else: ?>
            <form action="" method="POST" class="checkout-layout">
                <div class="checkout-form">
                    <div class="form-section">
                        <h2><i class="fas fa-shipping-fast"></i> Shipping Information</h2>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="shipping_name">Full Name *</label>
                                <input type="text" id="shipping_name" name="shipping_name" required
                                    value="<?php echo $user['first_name'] . ' ' . ($user['last_name'] ?? ''); ?>"
                                    placeholder="Enter your full name">
                            </div>
                            <div class="form-group">
                                <label for="shipping_email">Email Address *</label>
                                <input type="email" id="shipping_email" name="shipping_email" required
                                    value="<?php echo $user['email']; ?>"
                                    placeholder="Enter your email">
                            </div>
                            <div class="form-group">
                                <label for="shipping_phone">Phone Number *</label>
                                <input type="tel" id="shipping_phone" name="shipping_phone" required
                                    placeholder="Enter your phone number">
                            </div>
                            <div class="form-group full-width">
                                <label for="shipping_address">Street Address *</label>
                                <input type="text" id="shipping_address" name="shipping_address" required
                                    placeholder="Enter your street address">
                            </div>
                            <div class="form-group">
                                <label for="shipping_city">City *</label>
                                <input type="text" id="shipping_city" name="shipping_city" required
                                    placeholder="Enter your city">
                            </div>
                            <div class="form-group">
                                <label for="shipping_state">State/Province *</label>
                                <input type="text" id="shipping_state" name="shipping_state" required
                                    placeholder="Enter your state">
                            </div>
                            <div class="form-group">
                                <label for="shipping_zip">ZIP/Postal Code *</label>
                                <input type="text" id="shipping_zip" name="shipping_zip" required
                                    placeholder="Enter your ZIP code">
                            </div>
                            <div class="form-group">
                                <label for="shipping_country">Country</label>
                                <select id="shipping_country" name="shipping_country">
                                    <option value="TN">Tunisia</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h2><i class="fas fa-file-invoice"></i> Billing Information</h2>
                        <div class="checkbox-group">
                            <input type="checkbox" id="same_as_shipping" checked
                                onchange="toggleBillingForm(this)">
                            <label for="same_as_shipping">Same as shipping information</label>
                        </div>
                        
                        <div id="billing-form" style="display: none;">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="billing_name">Full Name</label>
                                    <input type="text" id="billing_name" name="billing_name"
                                        placeholder="Enter billing name">
                                </div>
                                <div class="form-group">
                                    <label for="billing_email">Email Address</label>
                                    <input type="email" id="billing_email" name="billing_email"
                                        placeholder="Enter billing email">
                                </div>
                                <div class="form-group">
                                    <label for="billing_phone">Phone Number</label>
                                    <input type="tel" id="billing_phone" name="billing_phone"
                                        placeholder="Enter billing phone">
                                </div>
                                <div class="form-group full-width">
                                    <label for="billing_address">Street Address</label>
                                    <input type="text" id="billing_address" name="billing_address"
                                        placeholder="Enter billing address">
                                </div>
                                <div class="form-group">
                                    <label for="billing_city">City</label>
                                    <input type="text" id="billing_city" name="billing_city"
                                        placeholder="Enter billing city">
                                </div>
                                <div class="form-group">
                                    <label for="billing_state">State/Province</label>
                                    <input type="text" id="billing_state" name="billing_state"
                                        placeholder="Enter billing state">
                                </div>
                                <div class="form-group">
                                    <label for="billing_zip">ZIP/Postal Code</label>
                                    <input type="text" id="billing_zip" name="billing_zip"
                                        placeholder="Enter billing ZIP code">
                                </div>
                                <div class="form-group">
                                    <label for="billing_country">Country</label>
                                    <select id="billing_country" name="billing_country">
                                        <option value="TN">Tunisia</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h2><i class="fas fa-credit-card"></i> Payment Method</h2>
                        <div class="payment-methods">
                            <div class="payment-method active" onclick="selectPaymentMethod(this, 'hand_to_hand')">
                                <i class="fas fa-handshake"></i>
                                <span>Hand to Hand Payment</span>
                            </div>
                        </div>
                        <input type="hidden" name="payment_method" id="payment_method" value="hand_to_hand">
                    </div>
                </div>
                
                <div class="order-summary">
                    <div class="summary-header">
                        <i class="fas fa-receipt"></i> Order Summary
                    </div>
                    <!-- coupon section -->
                        <div id="coupon-section" class="mb-3">
                        <div class="input-group">
                            <input
                            id="coupon-input"
                            type="text"
                            name="coupon_code"
                            class="form-control"
                            placeholder="Enter coupon code"
                            value="<?= htmlspecialchars($coupon_code ?? '') ?>"
                            >
                            <button id="apply-coupon" type="button" class="btn btn-primary">
                            Apply
                            </button>
                        </div>
                        <div id="coupon-message">
                        <?php if (!empty($discount_message)): ?>
                            <div class="mt-2 text-<?= $applied_discount > 0 ? 'success' : 'danger' ?>">
                                <?= htmlspecialchars($discount_message) ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <!-- end coupon section -->



                    <div class="order-items mb-3">
                        <?php if (!empty($detailed_items)): ?>
                            <?php foreach ($detailed_items as $item): ?>
                                <div class="order-item d-flex align-items-center mb-2">
                                    <div class="item-image me-2" style="width: 50px; height: 50px; overflow: hidden; border-radius: 5px; background: #f8f8f8;">
                                        <?php if (!empty($item['details']['front_preview'])): ?>
                                            <img src="<?= htmlspecialchars($item['details']['front_preview']) ?>" alt="<?= htmlspecialchars($item['details']['name'] ?? 'Item') ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                        <?php elseif (!empty($item['details']['image'])): ?>
                                            <img src="<?= htmlspecialchars($item['details']['image']) ?>" alt="<?= htmlspecialchars($item['details']['name'] ?? 'Item') ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                        <?php else: ?>
                                            <img src="assets/images/placeholder.jpg" alt="Item" style="width: 100%; height: 100%; object-fit: cover;">
                                        <?php endif; ?>
                                    </div>
                                    <div class="item-details flex-grow-1">
                                        <div class="item-title fw-bold"><?= htmlspecialchars($item['details']['name'] ?? 'Item') ?></div>
                                        <?php if (!empty($item['selected_size'])): ?>
                                            <div class="item-variant small text-muted">Size: <?= htmlspecialchars($item['selected_size']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($item['details']['color'])): ?>
                                            <div class="item-variant small text-muted">Color: <?= htmlspecialchars($item['details']['color']) ?></div>
                                        <?php endif; ?>
                                        <div class="item-qty-price">
                                            <span class="me-2">Qty: <?= (int)$item['quantity'] ?></span>
                                            <span class="item-price"><?= number_format($item['details']['price'] * $item['quantity'], 2) ?> TND</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-muted">No items in cart.</div>
                        <?php endif; ?>
                    </div>
                    <div class="summary-row">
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
                        <li><b><?= htmlspecialchars($offer['name']) ?></b>: <?= htmlspecialchars($offer['description']) ?><?php if ($offer['discount'] > 0): ?> (-$<?= number_format($offer['discount'], 2) ?>)<?php endif; ?><?php if ($offer['free_shipping']): ?> (Free Shipping)<?php endif; ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span><?= $offer_breakdown['free_shipping'] ? 'Free' : 'Calculated at checkout' ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Tax (10%)</span>
                        <span><?= number_format($offer_breakdown['final_total'] * 0.1, 2) ?> TND</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span><?= number_format($offer_breakdown['final_total'] * 1.1, 2) ?> TND</span>
                    </div>
                    
                    <button type="submit" name="place_order" class="place-order-btn">
                        <i class="fas fa-lock me-2"></i>Place Order Securely
                    </button>
                    
                    <div class="security-badge">
                        <small>
                            <i class="fas fa-shield-alt"></i> Secure checkout with SSL encryption
                        </small>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleBillingForm(checkbox) {
            const billingForm = document.getElementById('billing-form');
            const billingInputs = billingForm.querySelectorAll('input, select');
            
            if (checkbox.checked) {
                billingForm.style.display = 'none';
                billingInputs.forEach(input => {
                    input.removeAttribute('required');
                });
            } else {
                billingForm.style.display = 'block';
                billingInputs.forEach(input => {
                    input.setAttribute('required', '');
                });
            }
        }
        
        function selectPaymentMethod(element, method) {
            document.querySelectorAll('.payment-method').forEach(el => {
                el.classList.remove('active');
            });
            element.classList.add('active');
            document.getElementById('payment_method').value = method;
        }

        document.getElementById('apply-coupon').addEventListener('click', function() {
            const code = document.getElementById('coupon-input').value;
            fetch(window.location.pathname + '?ajax=1', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({ coupon_code: code }).toString()
            })
            .then(r => r.json())
            .then(resp => {
            if (!resp.html) throw new Error('No HTML returned');
            // replace full summary block
            document.querySelector('.order-summary').outerHTML = resp.html;
            })
            .catch(err => console.error('Coupon AJAX error:', err));
        });
    </script>
</body>
</html>
