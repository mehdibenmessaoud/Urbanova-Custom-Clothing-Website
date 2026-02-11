<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/auth.php';

class OrderProcessor {
    private $pdo;
    private $cart;
    private $auth;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->cart = new Cart($pdo);
        $this->auth = new Auth($pdo);
    }
    
    /**
     * Validate order data
     */
    public function validateOrderData($data) {
        $errors = [];
        
        // Required fields validation
        $required_fields = [
            'shipping_name', 'shipping_email', 'shipping_phone', 
            'shipping_address', 'shipping_city', 'shipping_state', 
            'shipping_zip', 'payment_method'
        ];
        
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . " is required.";
            }
        }
        
        // Email validation
        if (!empty($data['shipping_email']) && !filter_var($data['shipping_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }
        
        // Phone validation
        if (!empty($data['shipping_phone']) && !preg_match('/^[\+]?[1-9][\d]{0,15}$/', $data['shipping_phone'])) {
            $errors[] = "Please enter a valid phone number.";
        }
        
        // Cart validation
        $cart_items = $this->cart->get_items();
        if (empty($cart_items)) {
            $errors[] = "Your cart is empty.";
        }
        
        // Stock validation
        foreach ($cart_items as $product_key => $quantity) {
            if (!$this->validateStock($product_key, $quantity)) {
                $errors[] = "Some items in your cart are out of stock or have insufficient quantity.";
                break;
            }
        }
        
        return $errors;
    }
    
    /**
     * Validate stock availability
     */
    private function validateStock($product_key, $quantity) {
        if (strpos($product_key, 'design-') === 0) {
            // Designs don't have stock limitations
            return true;
        }
        
        $parts = explode('-', $product_key);
        $product_id = $parts[0];
        $variant_id = isset($parts[1]) ? $parts[1] : 0;
        
        if ($variant_id > 0) {
            $stmt = $this->pdo->prepare("
                SELECT stock FROM product_variants 
                WHERE product_id = ? AND id = ?
            ");
            $stmt->execute([$product_id, $variant_id]);
            $stock = $stmt->fetchColumn();
        } else {
            $stmt = $this->pdo->prepare("
                SELECT stock FROM products WHERE id = ?
            ");
            $stmt->execute([$product_id]);
            $stock = $stmt->fetchColumn();
        }
        
        return $stock >= $quantity;
    }
    
    /**
     * Process payment
     */
    public function processPayment($payment_method, $amount, $order_data) {
        // This is a simplified payment processing
        // In a real application, you would integrate with payment gateways like Stripe, PayPal, etc.
        
        try {
            switch ($payment_method) {
                case 'credit_card':
                    // Simulate credit card processing
                    $transaction_id = 'CC_' . time() . '_' . rand(1000, 9999);
                    $success = $this->simulateCreditCardPayment($amount, $order_data);
                    break;
                    
                case 'paypal':
                    // Simulate PayPal processing
                    $transaction_id = 'PP_' . time() . '_' . rand(1000, 9999);
                    $success = $this->simulatePayPalPayment($amount, $order_data);
                    break;
                    
                case 'apple_pay':
                    // Simulate Apple Pay processing
                    $transaction_id = 'AP_' . time() . '_' . rand(1000, 9999);
                    $success = $this->simulateApplePayPayment($amount, $order_data);
                    break;
                    
                default:
                    throw new Exception("Invalid payment method.");
            }
            
            if ($success) {
                return [
                    'success' => true,
                    'transaction_id' => $transaction_id,
                    'payment_status' => 'paid'
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'Payment processing failed.'
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Simulate payment processing methods
     */
    private function simulateCreditCardPayment($amount, $order_data) {
        // Simulate 95% success rate
        return rand(1, 100) <= 95;
    }
    
    private function simulatePayPalPayment($amount, $order_data) {
        // Simulate 98% success rate
        return rand(1, 100) <= 98;
    }
    
    private function simulateApplePayPayment($amount, $order_data) {
        // Simulate 99% success rate
        return rand(1, 100) <= 99;
    }
    
    /**
     * Create order
     */
    public function createOrder($user_id, $order_data) {
        try {
            $this->pdo->beginTransaction();
            
            // Calculate totals
            $subtotal = $this->cart->get_total_price();
            $tax_rate = 0.10; // 10% tax
            $tax_amount = $subtotal * $tax_rate;
            $shipping_amount = 0; // Free shipping
            $total_amount = $subtotal + $tax_amount + $shipping_amount;
            
            // Generate unique order number
            $order_number = $this->generateOrderNumber();
            
            // Process payment
            $payment_result = $this->processPayment(
                $order_data['payment_method'], 
                $total_amount, 
                $order_data
            );
            
            if (!$payment_result['success']) {
                throw new Exception($payment_result['error']);
            }
            
            // Create order
            $stmt = $this->pdo->prepare("
                INSERT INTO orders (
                    order_number, user_id, total_amount, subtotal, tax_amount, 
                    shipping_amount, status, payment_status, payment_method, 
                    payment_transaction_id, shipping_address, billing_address,
                    shipping_name, shipping_email, shipping_phone, estimated_delivery
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $shipping_address = json_encode([
                'name' => $order_data['shipping_name'],
                'email' => $order_data['shipping_email'],
                'phone' => $order_data['shipping_phone'],
                'address' => $order_data['shipping_address'],
                'city' => $order_data['shipping_city'],
                'state' => $order_data['shipping_state'],
                'zip' => $order_data['shipping_zip'],
                'country' => $order_data['shipping_country'] ?? 'US'
            ]);
            
            $billing_address = json_encode([
                'name' => $order_data['billing_name'] ?? $order_data['shipping_name'],
                'email' => $order_data['billing_email'] ?? $order_data['shipping_email'],
                'phone' => $order_data['billing_phone'] ?? $order_data['shipping_phone'],
                'address' => $order_data['billing_address'] ?? $order_data['shipping_address'],
                'city' => $order_data['billing_city'] ?? $order_data['shipping_city'],
                'state' => $order_data['billing_state'] ?? $order_data['shipping_state'],
                'zip' => $order_data['billing_zip'] ?? $order_data['shipping_zip'],
                'country' => $order_data['billing_country'] ?? $order_data['shipping_country'] ?? 'US'
            ]);
            
            // Calculate estimated delivery (7-14 days)
            $estimated_delivery = date('Y-m-d', strtotime('+7 to +14 days'));
            
            $stmt->execute([
                $order_number,
                $user_id,
                $total_amount,
                $subtotal,
                $tax_amount,
                $shipping_amount,
                'processing',
                $payment_result['payment_status'],
                $order_data['payment_method'],
                $payment_result['transaction_id'],
                $shipping_address,
                $billing_address,
                $order_data['shipping_name'],
                $order_data['shipping_email'],
                $order_data['shipping_phone'],
                $estimated_delivery
            ]);
            
            $order_id = $this->pdo->lastInsertId();
            
            // Add order items
            $this->addOrderItems($order_id);
            
            // Update stock
            $this->updateStock();
            
            // Clear cart
            $this->cart->clear();
            
            $this->pdo->commit();
            
            // Send confirmation email
            $this->sendOrderConfirmation($order_id);
            
            return $order_id;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw new Exception("Failed to create order: " . $e->getMessage());
        }
    }
    
    /**
     * Generate unique order number
     */
    private function generateOrderNumber() {
        do {
            $order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 8));
            $stmt = $this->pdo->prepare("SELECT id FROM orders WHERE order_number = ?");
            $stmt->execute([$order_number]);
        } while ($stmt->fetch());
        
        return $order_number;
    }
    
    /**
     * Add order items
     */
    private function addOrderItems($order_id) {
        $cart_items = $this->cart->get_items();
        
        $stmt = $this->pdo->prepare("
            INSERT INTO order_items (
                order_id, product_id, design_id, variant_id, item_type,
                quantity, price, size, color, product_type
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($cart_items as $product_key => $quantity) {
            if (strpos($product_key, 'design-') === 0) {
                // Design item
                $design_id = (int)str_replace('design-', '', $product_key);
                $design_stmt = $this->pdo->prepare("SELECT * FROM designs WHERE id = ?");
                $design_stmt->execute([$design_id]);
                $design = $design_stmt->fetch();
                
                if ($design) {
                    $stmt->execute([
                        $order_id,
                        null,
                        $design_id,
                        null,
                        'design',
                        $quantity,
                        $design['price'],
                        $design['size'],
                        $design['color'],
                        $design['product_type']
                    ]);
                }
            } else {
                // Product item
                $parts = explode('-', $product_key);
                $product_id = $parts[0];
                $variant_id = isset($parts[1]) ? $parts[1] : null;
                
                $product_details = $this->cart->get_product_details($product_key);
                if ($product_details) {
                    $price = $product_details['sale_price'] ?? $product_details['price'];
                    $size = null;
                    $color = null;
                    
                    if (isset($product_details['variant'])) {
                        $size = $product_details['variant']['size'];
                        $color = $product_details['variant']['color'];
                    }
                    
                    $stmt->execute([
                        $order_id,
                        $product_id,
                        null,
                        $variant_id,
                        'product',
                        $quantity,
                        $price,
                        $size,
                        $color,
                        null
                    ]);
                }
            }
        }
    }
    
    /**
     * Update stock
     */
    private function updateStock() {
        $cart_items = $this->cart->get_items();
        
        foreach ($cart_items as $product_key => $quantity) {
            if (strpos($product_key, 'design-') === 0) {
                continue; // Designs don't have stock
            }
            
            $parts = explode('-', $product_key);
            $product_id = $parts[0];
            $variant_id = isset($parts[1]) ? $parts[1] : null;
            
            if ($variant_id) {
                $stmt = $this->pdo->prepare("
                    UPDATE product_variants 
                    SET stock = stock - ? 
                    WHERE product_id = ? AND id = ?
                ");
                $stmt->execute([$quantity, $product_id, $variant_id]);
            } else {
                $stmt = $this->pdo->prepare("
                    UPDATE products 
                    SET stock = stock - ? 
                    WHERE id = ?
                ");
                $stmt->execute([$quantity, $product_id]);
            }
        }
    }
    
    /**
     * Send order confirmation email
     */
    private function sendOrderConfirmation($order_id) {
        $order = $this->getOrder($order_id);
        if (!$order) return;
        
        $user = $this->auth->get_user($order['user_id']);
        if (!$user) return;
        
        $subject = "Order Confirmation - " . $order['order_number'];
        $message = $this->generateOrderEmail($order, $user);
        
        // In a real application, you would use a proper email library like PHPMailer
        // For now, we'll just log the email
        error_log("Order confirmation email would be sent to: " . $user['email']);
        error_log("Subject: " . $subject);
        error_log("Message: " . $message);
    }
    
    /**
     * Generate order confirmation email
     */
    private function generateOrderEmail($order, $user) {
        $shipping_address = json_decode($order['shipping_address'], true);
        
        $message = "
        Dear {$shipping_address['name']},
        
        Thank you for your order! Your order has been successfully placed and is being processed.
        
        Order Details:
        - Order Number: {$order['order_number']}
        - Order Date: " . date('F j, Y', strtotime($order['created_at'])) . "
        - Total Amount: $" . number_format($order['total_amount'], 2) . "
        - Payment Method: " . ucfirst(str_replace('_', ' ', $order['payment_method'])) . "
        - Payment Status: " . ucfirst($order['payment_status']) . "
        
        Estimated Delivery: " . date('F j, Y', strtotime($order['estimated_delivery'])) . "
        
        Shipping Address:
        {$shipping_address['name']}
        {$shipping_address['address']}
        {$shipping_address['city']}, {$shipping_address['state']} {$shipping_address['zip']}
        {$shipping_address['country']}
        
        You can track your order at: " . SITE_URL . "/order-tracking.php?order_number=" . $order['order_number'] . "
        
        If you have any questions, please contact our support team.
        
        Best regards,
        " . SITE_NAME . " Team
        ";
        
        return $message;
    }
    
    /**
     * Get order details
     */
    public function getOrder($order_id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT o.*, u.username, u.email
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.id
                WHERE o.id = ?
            ");
            
            $stmt->execute([$order_id]);
            $order = $stmt->fetch();
            
            if ($order) {
                $order['items'] = $this->getOrderItems($order_id);
                $order['shipping_address'] = json_decode($order['shipping_address'], true);
                $order['billing_address'] = json_decode($order['billing_address'], true);
            }
            
            return $order;
            
        } catch (Exception $e) {
            throw new Exception("Failed to get order: " . $e->getMessage());
        }
    }
    
    /**
     * Get order by order number
     */
    public function getOrderByNumber($order_number) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT o.*, u.username, u.email
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.id
                WHERE o.order_number = ?
            ");
            
            $stmt->execute([$order_number]);
            $order = $stmt->fetch();
            
            if ($order) {
                $order['items'] = $this->getOrderItems($order['id']);
                $order['shipping_address'] = json_decode($order['shipping_address'], true);
                $order['billing_address'] = json_decode($order['billing_address'], true);
            }
            
            return $order;
            
        } catch (Exception $e) {
            throw new Exception("Failed to get order: " . $e->getMessage());
        }
    }
    
    /**
     * Get order items
     */
    private function getOrderItems($order_id) {
        $stmt = $this->pdo->prepare("
            SELECT oi.*, 
                   p.name as product_name, p.image as product_image,
                   d.name as design_name, d.front_preview as design_image
            FROM order_items oi
            LEFT JOIN products p ON oi.product_id = p.id
            LEFT JOIN designs d ON oi.design_id = d.id
            WHERE oi.order_id = ?
        ");
        
        $stmt->execute([$order_id]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get user orders
     */
    public function getUserOrders($user_id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT o.*, 
                       COUNT(oi.id) as item_count
                FROM orders o
                LEFT JOIN order_items oi ON o.id = oi.order_id
                WHERE o.user_id = ?
                GROUP BY o.id
                ORDER BY o.created_at DESC
            ");
            
            $stmt->execute([$user_id]);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            throw new Exception("Failed to get user orders: " . $e->getMessage());
        }
    }
    
    /**
     * Update order status
     */
    public function updateOrderStatus($order_id, $status, $tracking_number = null) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE orders
                SET status = ?, tracking_number = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            
            $stmt->execute([$status, $tracking_number, $order_id]);
            return true;
            
        } catch (Exception $e) {
            throw new Exception("Failed to update order status: " . $e->getMessage());
        }
    }
    
    /**
     * Cancel order
     */
    public function cancelOrder($order_id, $user_id) {
        try {
            $this->pdo->beginTransaction();
            
            // Check if order belongs to user and can be cancelled
            $stmt = $this->pdo->prepare("
                SELECT status FROM orders 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$order_id, $user_id]);
            $order = $stmt->fetch();
            
            if (!$order) {
                throw new Exception("Order not found or access denied.");
            }
            
            if (!in_array($order['status'], ['pending', 'processing'])) {
                throw new Exception("Order cannot be cancelled at this stage.");
            }
            
            // Update order status
            $this->updateOrderStatus($order_id, 'cancelled');
            
            // Restore stock
            $this->restoreStock($order_id);
            
            $this->pdo->commit();
            return true;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw new Exception("Failed to cancel order: " . $e->getMessage());
        }
    }
    
    /**
     * Restore stock when order is cancelled
     */
    private function restoreStock($order_id) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM order_items WHERE order_id = ?
        ");
        $stmt->execute([$order_id]);
        $items = $stmt->fetchAll();
        
        foreach ($items as $item) {
            if ($item['item_type'] === 'product') {
                if ($item['variant_id']) {
                    $stmt = $this->pdo->prepare("
                        UPDATE product_variants 
                        SET stock = stock + ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([$item['quantity'], $item['variant_id']]);
                } else {
                    $stmt = $this->pdo->prepare("
                        UPDATE products 
                        SET stock = stock + ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([$item['quantity'], $item['product_id']]);
                }
            }
        }
    }
}
?> 
