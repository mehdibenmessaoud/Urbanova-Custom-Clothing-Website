<?php
require_once __DIR__ . '/../config/config.php';

class Cart {
    private $pdo;
    private $items = [];
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->load_items();
    }
    
    private function load_items() {
        if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
            $this->items = $_SESSION['cart'];
        }
    }
    
    public function get_user_orders($user_id) {
        // First, get all orders for the user
        $stmt = $this->pdo->prepare("
            SELECT o.*
            FROM orders o
            WHERE o.user_id = ?
            ORDER BY o.created_at DESC
        ");
        $stmt->execute([$user_id]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($orders as $order) {
            // Get order items for this order
            $stmt = $this->pdo->prepare("
                SELECT oi.*, 
                       CASE 
                           WHEN oi.item_type = 'product' THEN p.name
                           WHEN oi.item_type = 'design' THEN d.name
                       END AS item_name,
                       CASE 
                           WHEN oi.item_type = 'product' THEN p.image
                           WHEN oi.item_type = 'design' THEN oi.design_preview
                       END AS item_image,
                       CASE 
                           WHEN oi.item_type = 'product' THEN v.size
                           WHEN oi.item_type = 'design' THEN oi.size
                       END AS item_size,
                       CASE 
                           WHEN oi.item_type = 'product' THEN v.color
                           WHEN oi.item_type = 'design' THEN oi.color
                       END AS item_color,
                       u.username AS designer_name
                FROM order_items oi
                LEFT JOIN products p ON oi.product_id = p.id AND oi.item_type = 'product'
                LEFT JOIN product_variants v ON oi.variant_id = v.id AND oi.item_type = 'product'
                LEFT JOIN designs d ON oi.design_id = d.id AND oi.item_type = 'design'
                LEFT JOIN users u ON d.user_id = u.id AND oi.item_type = 'design'
                WHERE oi.order_id = ?
            ");
            $stmt->execute([$order['id']]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $order_data = [
                'id' => $order['id'],
                'order_number' => $order['order_number'],
                'created_at' => $order['created_at'],
                'status' => $order['status'],
                'total_amount' => $order['total_amount'],
                'items' => []
            ];

            foreach ($items as $item) {
                $order_data['items'][] = [
                    'product' => [
                        'name' => $item['item_name'],
                        'image' => $item['item_image']
                    ],
                    'variant' => [
                        'size' => $item['item_size'],
                        'color' => $item['item_color']
                    ],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'item_type' => $item['item_type'],
                    'designer' => $item['designer_name'] ?? null
                ];
            }

            $result[] = $order_data;
        }

        return $result;
    }




    
  public function get_items() {
    return $_SESSION['cart'] ?? [];
}
    
    public function add_item($product_id, $variant_id, $quantity = 1) {
        // If this is a design, product_id will be like 'design-123'
        if (strpos($product_id, 'design-') === 0) {
            $key = $product_id;
            if (isset($_SESSION['cart'][$key])) {
                $_SESSION['cart'][$key] += $quantity;
            } else {
                $_SESSION['cart'][$key] = $quantity;
            }
            return;
        }
        // If variant_id is null or invalid, set it to 0
        $variant_id = (int)($variant_id ?? 0);
        
        $key = $product_id . '-' . $variant_id;

        if (isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key] += $quantity;
        } else {
            $_SESSION['cart'][$key] = $quantity;
        }
    }

    
    public function update_quantity($product_id, $variant_id, $quantity) {
        if (strpos($product_id, 'design-') === 0) {
            // For designs, the product_id already contains the full key (design-id-size-size)
            $key = $product_id;
        } else {
            $key = $product_id . '-' . $variant_id;
        }
        if (isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key] = max(1, (int)$quantity);
        }
    }
    
    public function remove_item($product_id, $variant_id) {
        if (strpos($product_id, 'design-') === 0) {
            // For designs, the product_id already contains the full key (design-id-size-size)
            $key = $product_id;
        } else {
            $key = $product_id . '-' . $variant_id;
        }
        unset($_SESSION['cart'][$key]);
    }
    
    public function clear() {
        $this->items = [];
        $this->save_items();
    }
    
    private function save_items() {
        $_SESSION['cart'] = $this->items;
    }
    
    public function get_total_items() {
        return array_sum($this->items);
    }
    
 public function get_total_price() {
    $total = 0;

    if (!empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $key => $quantity) {
            if (strpos($key, 'design-') === 0) {
                // Parse design ID from key: design-123-size-M
                $matches = [];
                if (preg_match('/design-(\d+)(?:-size-([A-Z]+))?/i', $key, $matches)) {
                    $design_id = isset($matches[1]) ? (int)$matches[1] : null;
                    if ($design_id) {
                        $stmt = $this->pdo->prepare("SELECT * FROM designs WHERE id = ?");
                        $stmt->execute([$design_id]);
                        $design = $stmt->fetch();
                        if ($design) {
                            require_once __DIR__ . '/functions.php';
                            $breakdown = calculate_design_price_breakdown($design, $this->pdo);
                            $total += (float)$breakdown['final_price'] * $quantity;
                        }
                    }
                }
            } else {
                [$product_id, $variant_id] = explode('-', $key);
                $product_id = (int)$product_id;
                $variant_id = (int)$variant_id;
                $quantity = (int)$quantity;

                if ($variant_id > 0) {
                    // Product has variant
                    $stmt = $this->pdo->prepare("
                        SELECT COALESCE(p.sale_price, p.price) AS final_price
                        FROM product_variants pv
                        JOIN products p ON pv.product_id = p.id
                        WHERE pv.product_id = ? AND pv.id = ?
                        LIMIT 1
                    ");
                    $stmt->execute([$product_id, $variant_id]);
                } else {
                    // Product has no variant
                    $stmt = $this->pdo->prepare("
                        SELECT COALESCE(sale_price, price) AS final_price
                        FROM products
                        WHERE id = ?
                        LIMIT 1
                    ");
                    $stmt->execute([$product_id]);
                }

                $row = $stmt->fetch();

                if ($row) {
                    $total += (float)$row['final_price'] * $quantity;
                }
            }
        }
    }

    return $total;
}




    
    public function get_product_details($product_key) {
        if (strpos($product_key, 'design-') === 0) {
            // Parse design ID from key: design-123-size-M
            $matches = [];
            if (preg_match('/design-(\d+)(?:-size-([A-Z]+))?/i', $product_key, $matches)) {
                $design_id = isset($matches[1]) ? (int)$matches[1] : null;
                if ($design_id) {
                    $stmt = $this->pdo->prepare("SELECT * FROM designs WHERE id = ?");
                    $stmt->execute([$design_id]);
                    $design = $stmt->fetch();
                    if ($design) {
                        return [
                            'type' => 'design',
                            'id' => $design['id'],
                            'name' => $design['name'],
                            'image' => $design['front_preview'],
                            'price' => $design['price'],
                            'product_type' => $design['product_type'],
                            'color' => $design['color'],
                            'size' => $design['size'],
                            'designer' => $design['user_id'],
                        ];
                    }
                }
            }
            return null;
        }
        try {
            // Split safely
            $parts = explode('-', $product_key);
            $product_id = $parts[0];
            $variant_id = isset($parts[1]) ? $parts[1] : null;

            // Load product
            $stmt = $this->pdo->prepare("
                SELECT p.*, c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.id = ?
            ");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();

            if (!$product) return null;

            // If no variant provided → automatically load default variant
            if (!$variant_id) {
                $stmt = $this->pdo->prepare("
                    SELECT * FROM product_variants
                    WHERE product_id = ?
                    LIMIT 1
                ");
                $stmt->execute([$product_id]);
                $variant = $stmt->fetch();

                if ($variant) {
                    $variant_id = $variant['id']; // store id for later use
                } else {
                    // no variants exist for this product
                    return $product;
                }
            }

            // Now load actual variant (either from user or default one)
            $stmt = $this->pdo->prepare("
                SELECT * FROM product_variants
                WHERE product_id = ? AND id = ?
            ");
            $stmt->execute([$product_id, $variant_id]);
            $variant = $stmt->fetch();

            if ($variant) {
                $product['variant'] = $variant;
                $product['variant_id'] = $variant['id'];
            }

            return $product;
        } catch (Exception $e) {
            error_log("Failed to get product details: " . $e->getMessage());
            return null;
        }
    }



    
    public function create_order($user_id, $shipping_address, $billing_address, $payment_method) {
        try {
            $this->pdo->beginTransaction();
            
            // Create order
            $stmt = $this->pdo->prepare("
                INSERT INTO orders (
                    user_id, total_amount, shipping_address,
                    billing_address, payment_method, status
                ) VALUES (?, ?, ?, ?, ?, 'pending')
            ");
            
            $stmt->execute([
                $user_id,
                $this->get_total_price(),
                $shipping_address,
                $billing_address,
                $payment_method
            ]);
            
            $order_id = $this->pdo->lastInsertId();
            
            // Add order items
            $stmt = $this->pdo->prepare("
                INSERT INTO order_items (
                    order_id, product_id, quantity, price
                ) VALUES (?, ?, ?, ?)
            ");
            
            foreach ($this->items as $product_id => $quantity) {
                $stmt->execute([
                    $order_id,
                    $product_id,
                    $quantity,
                    $this->pdo->prepare("SELECT price FROM products WHERE id = ?")->execute([$product_id])->fetchColumn()
                ]);
                
                // Update stock
                $update_stock = $this->pdo->prepare("
                    UPDATE product_variants 
                    SET stock = stock - ? 
                    WHERE product_id = ? AND id = ?
                ");
                
                $update_stock->execute([
                    $quantity,
                    $product_id,
                    $this->pdo->prepare("SELECT id FROM product_variants WHERE product_id = ? AND stock > 0")->execute([$product_id])->fetchColumn()
                ]);
            }
            
            $this->pdo->commit();
            $this->clear();
            
            return $order_id;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw new Exception("Failed to create order: " . $e->getMessage());
        }
    }
    
    public function create_order_with_confirmation($user_id, $total_amount, $status, $shipping_info, $billing_info, $payment_method, $confirmation_token) {
        try {
            $this->pdo->beginTransaction();
            
            // Generate order number
            $order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 8));
            
            // Create order with confirmation token
            $stmt = $this->pdo->prepare("
                INSERT INTO orders (
                    order_number, user_id, total_amount, subtotal, tax_amount, shipping_amount,
                    status, payment_status, shipping_address, billing_address,
                    shipping_name, shipping_email, shipping_phone,
                    payment_method, confirmation_token, confirmation_token_created
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $subtotal = $this->get_total_price();
            $tax_amount = $total_amount - $subtotal;
            $shipping_amount = 0; // Free shipping for now
            
            $shipping_address = implode("\n", [
                $shipping_info['name'],
                $shipping_info['address'],
                $shipping_info['city'] . ', ' . $shipping_info['state'] . ' ' . $shipping_info['zip'],
                $shipping_info['country']
            ]);
            
            $billing_address = implode("\n", [
                $billing_info['name'],
                $billing_info['address'],
                $billing_info['city'] . ', ' . $billing_info['state'] . ' ' . $billing_info['zip'],
                $billing_info['country']
            ]);
            
            $stmt->execute([
                $order_number,
                $user_id,
                $total_amount,
                $subtotal,
                $tax_amount,
                $shipping_amount,
                $status,
                $shipping_address,
                $billing_address,
                $shipping_info['name'],
                $shipping_info['email'],
                $shipping_info['phone'],
                $payment_method,
                $confirmation_token
            ]);
            
            $order_id = $this->pdo->lastInsertId();
            
            // Add order items
            foreach ($this->items as $product_key => $quantity) {
                if (strpos($product_key, 'design-') === 0) {
                    // Handle design items
                    $design_id = (int)str_replace('design-', '', $product_key);
                    $stmt = $this->pdo->prepare("SELECT * FROM designs WHERE id = ?");
                    $stmt->execute([$design_id]);
                    $design = $stmt->fetch();
                    
                    if ($design) {
                        $stmt = $this->pdo->prepare("
                            INSERT INTO order_items (
                                order_id, design_id, design_data, design_preview,
                                item_type, quantity, price, size, color, product_type
                            ) VALUES (?, ?, ?, ?, 'design', ?, ?, ?, ?, ?)
                        ");
                        
                        $stmt->execute([
                            $order_id,
                            $design_id,
                            json_encode($design),
                            $design['front_preview'],
                            $quantity,
                            $design['price'],
                            $design['size'],
                            $design['color'],
                            $design['product_type']
                        ]);
                    }
                } else {
                    // Handle product items
                    $parts = explode('-', $product_key);
                    $product_id = (int)$parts[0];
                    $variant_id = isset($parts[1]) ? (int)$parts[1] : null;
                    
                    $stmt = $this->pdo->prepare("SELECT * FROM products WHERE id = ?");
                    $stmt->execute([$product_id]);
                    $product = $stmt->fetch();
                    
                    if ($product) {
                        $price = $product['sale_price'] ?? $product['price'];
                        
                        $stmt = $this->pdo->prepare("
                            INSERT INTO order_items (
                                order_id, product_id, variant_id, item_type,
                                quantity, price
                            ) VALUES (?, ?, ?, 'product', ?, ?)
                        ");
                        
                        $stmt->execute([
                            $order_id,
                            $product_id,
                            $variant_id,
                            $quantity,
                            $price
                        ]);
                        
                        // Update stock if variant exists
                        if ($variant_id) {
                            $stmt = $this->pdo->prepare("
                                UPDATE product_variants 
                                SET stock = stock - ? 
                                WHERE id = ? AND stock >= ?
                            ");
                            $stmt->execute([$quantity, $variant_id, $quantity]);
                        }
                    }
                }
            }
            
            $this->pdo->commit();
            return $order_id;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw new Exception("Failed to create order: " . $e->getMessage());
        }
    }
    
    public function get_order($order_id) {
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
                // Get order items for both products and designs
                $stmt = $this->pdo->prepare("
                    SELECT oi.*, 
                           CASE 
                               WHEN oi.item_type = 'product' THEN p.name
                               WHEN oi.item_type = 'design' THEN d.name
                           END AS item_name,
                           CASE 
                               WHEN oi.item_type = 'product' THEN p.image
                               WHEN oi.item_type = 'design' THEN oi.design_preview
                           END AS item_image,
                           CASE 
                               WHEN oi.item_type = 'product' THEN v.size
                               WHEN oi.item_type = 'design' THEN oi.size
                           END AS item_size,
                           CASE 
                               WHEN oi.item_type = 'product' THEN v.color
                               WHEN oi.item_type = 'design' THEN oi.color
                           END AS item_color,
                           u.username AS designer_name
                    FROM order_items oi
                    LEFT JOIN products p ON oi.product_id = p.id AND oi.item_type = 'product'
                    LEFT JOIN product_variants v ON oi.variant_id = v.id AND oi.item_type = 'product'
                    LEFT JOIN designs d ON oi.design_id = d.id AND oi.item_type = 'design'
                    LEFT JOIN users u ON d.user_id = u.id AND oi.item_type = 'design'
                    WHERE oi.order_id = ?
                ");
                
                $stmt->execute([$order_id]);
                $order['items'] = $stmt->fetchAll();
            }
            
            return $order;
            
        } catch (Exception $e) {
            throw new Exception("Failed to get order: " . $e->getMessage());
        }
    }
    
    public function update_order_status($order_id, $status) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE orders
                SET status = ?
                WHERE id = ?
            ");
            
            $stmt->execute([$status, $order_id]);
            return true;
            
        } catch (Exception $e) {
            throw new Exception("Failed to update order status: " . $e->getMessage());
        }
    }
    // In Products class
public function get_variant($variant_id) {
    $stmt = $this->pdo->prepare("SELECT * FROM product_variants WHERE id = ?");
    $stmt->execute([$variant_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
} 
