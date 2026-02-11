<?php
// Product related functions
function getProducts($limit = 12, $offset = 0, $category = null) {
    global $pdo;
    
    $sql = "SELECT * FROM products WHERE 1=1";
    $params = [];
    
    if ($category) {
        $sql .= " AND category = ?";
        $params[] = $category;
    }
    
    $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getProduct($id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// User related functions
function registerUser($name, $email, $password) {
    global $pdo;
    
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
    return $stmt->execute([$name, $email, $hashedPassword]);
}

function loginUser($email, $password) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        return true;
    }
    
    return false;
}

// Cart related functions
function addToCart($productId, $quantity = 1) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId] += $quantity;
    } else {
        $_SESSION['cart'][$productId] = $quantity;
    }
}

function removeFromCart($productId) {
    if (isset($_SESSION['cart'][$productId])) {
        unset($_SESSION['cart'][$productId]);
    }
}

function getCartItems() {
    global $pdo;
    
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        return [];
    }
    
    $productIds = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($productIds) - 1) . '?';
    
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($productIds);
    $products = $stmt->fetchAll();
    
    $cartItems = [];
    foreach ($products as $product) {
        $cartItems[] = [
            'product' => $product,
            'quantity' => $_SESSION['cart'][$product['id']]
        ];
    }
    
    return $cartItems;

}

// Design related functions
require_once __DIR__ . '/url_helpers.php';

function saveDesign($userId, $designData) {
    global $pdo;
    // Assume $designData['name'] exists
    $name = $designData['name'] ?? 'untitled-design';
    $slug = generate_slug($name);
    $slug = ensure_unique_slug('designs', $slug);
    $stmt = $pdo->prepare("INSERT INTO designs (user_id, name, slug, design_data) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$userId, $name, $slug, json_encode($designData)]);
}

function getUserDesigns($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM designs WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function updateDesign($designId, $updateData) {
    global $pdo;
    require_once __DIR__ . '/url_helpers.php';
    $fields = [];
    $params = [];
    $slugUpdated = false;
    if (isset($updateData['name'])) {
        $fields[] = 'name = ?';
        $params[] = $updateData['name'];
        // Regenerate slug
        $slug = generate_slug($updateData['name']);
        $slug = ensure_unique_slug('designs', $slug, $designId);
        $fields[] = 'slug = ?';
        $params[] = $slug;
        $slugUpdated = true;
    }
    // Add other fields
    foreach ($updateData as $key => $value) {
        if ($key !== 'name') {
            $fields[] = "$key = ?";
            $params[] = $value;
        }
    }
    if (empty($fields)) return false;
    $params[] = $designId;
    $sql = "UPDATE designs SET " . implode(", ", $fields) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($params);
}

// File upload functions
function uploadFile($file, $allowedTypes = ALLOWED_IMAGE_TYPES) {
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('Invalid parameters.');
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed.');
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        throw new RuntimeException('File size exceeds limit.');
    }
    
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    
    if (!in_array($mimeType, $allowedTypes)) {
        throw new RuntimeException('Invalid file type.');
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '.' . $extension;
    $uploadPath = UPLOAD_DIR . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        throw new RuntimeException('Failed to move uploaded file.');
    }
    
    return $filename;
}

// Validation functions
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePassword($password) {
    return strlen($password) >= 8 &&
           preg_match('/[A-Z]/', $password) &&
           preg_match('/[a-z]/', $password) &&
           preg_match('/[0-9]/', $password) &&
           preg_match('/[!@#$%^&*]/', $password);
}

// Formatting functions
function formatPrice($price) {
    return '$' . number_format($price, 2);
}

function formatDate($date) {
    return date('F j, Y', strtotime($date));
}

// Security functions
function generatePasswordResetToken() {
    return bin2hex(random_bytes(32));
}

function sendPasswordResetEmail($email, $token) {
    $resetLink = SITE_URL . '/reset-password.php?token=' . $token;
    $subject = 'Password Reset Request - ' . SITE_NAME;
    $message = "Hello,\n\n";
    $message .= "You have requested to reset your password. Click the link below to proceed:\n\n";
    $message .= $resetLink . "\n\n";
    $message .= "If you did not request this, please ignore this email.\n\n";
    $message .= "Best regards,\n" . SITE_NAME;
    
    $headers = 'From: ' . ADMIN_EMAIL . "\r\n" .
               'Reply-To: ' . ADMIN_EMAIL . "\r\n" .
               'X-Mailer: PHP/' . phpversion();
    
    return mail($email, $subject, $message, $headers);
} 

if (!function_exists('set_flash_message')) {
function set_flash_message($type, $message) {
    if (!session_id()) {
        session_start();
    }
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message,
    ];
}
}

if (!function_exists('get_flash_message')) {
function get_flash_message() {
    if (!session_id()) {
        session_start();
    }
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}
}

if (!function_exists('format_price')) {
function format_price($price, $currency = ' TND') {
    return  number_format($price, 2) . $currency ;
}
}

/**
 * Delete all preview and canvas-uploaded images for a design.
 * @param array $design The design row as associative array (must include front_preview, back_preview, front_json, back_json)
 */
function delete_design_files($design) {
    // 1. Delete preview images
    foreach (['front_preview', 'back_preview'] as $imgCol) {
        if (!empty($design[$imgCol])) {
            $relativePath = ltrim($design[$imgCol], '/\\');
            $relativePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
            $filePath = __DIR__ . '/../' . $relativePath;
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }
    }
    // 2. Parse canvas JSON and delete all referenced image files in uploads/designs/
    foreach (['front_json', 'back_json'] as $jsonCol) {
        if (!empty($design[$jsonCol])) {
            $json = json_decode($design[$jsonCol], true);
            if (isset($json['objects']) && is_array($json['objects'])) {
                foreach ($json['objects'] as $obj) {
                    if (isset($obj['type']) && $obj['type'] === 'image' && !empty($obj['src'])) {
                        if (strpos($obj['src'], '/uploads/designs/') !== false) {
                            $parts = parse_url($obj['src']);
                            $relPath = isset($parts['path']) ? ltrim($parts['path'], '/\\') : '';
                            $relPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relPath);
                            if (stripos($relPath, 'Urbanova' . DIRECTORY_SEPARATOR) === 0) {
                                $relPath = substr($relPath, strlen('Urbanova' . DIRECTORY_SEPARATOR));
                            }
                            $imgFile = __DIR__ . '/../' . $relPath;
                            if (file_exists($imgFile)) {
                                unlink($imgFile);
                            }
                        }
                    }
                }
            }
        }
    }
} 

/**
 * Upload a design image and return its URL or false on failure.
 * @param array $file The $_FILES['image'] array
 * @return string|false The URL to the uploaded image or false on failure
 */
function upload_design_image($file) {
    if (!isset($file['tmp_name']) || !isset($file['name'])) {
        return false;
    }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'design_' . time() . '_' . rand(1000,9999) . '.' . $ext;
    $targetDir = __DIR__ . '/../designs/';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    $target = $targetDir . $filename;
    if (move_uploaded_file($file['tmp_name'], $target)) {
        // Save image information to database for user tracking
        global $pdo;
        $userId = $_SESSION['user_id'] ?? null;
        if ($userId) {
            try {
                $stmt = $pdo->prepare("INSERT INTO user_images (user_id, filename, original_name, uploaded_at) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$userId, $filename, $file['name']]);
            } catch (Exception $e) {
                // Log error but don't fail the upload
                error_log("Failed to save image info to database: " . $e->getMessage());
            }
        }
        return 'designs/' . $filename;
    }
    return false;
} 

/**
 * Calculate the price breakdown for a design (product + design + images + sides).
 * Returns an array with all breakdown details.
 */
function calculate_design_price_breakdown($design, $pdo = null) {
    if (!$pdo) {
        global $pdo;
    }
    $product_id = $design['product_id'] ?? null;
    $product = null;
    if ($product_id) {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    // Fetch global design pricing
    $pricing = $pdo->query('SELECT base_design_price, per_image_price, per_side_price FROM global_design_pricing LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    $product_price = $product['price'] ?? 0;
    $base_design_price = $pricing['base_design_price'] ?? 10.00;
    $per_image_price = $pricing['per_image_price'] ?? 2.00;
    $per_side_price = $pricing['per_side_price'] ?? 5.00;
    $front_objects = json_decode($design['front_json'] ?? '[]', true)['objects'] ?? [];
    $back_objects = json_decode($design['back_json'] ?? '[]', true)['objects'] ?? [];
    $user_images_front = array_filter($front_objects, function($o) { return $o['type'] === 'image' && (empty($o['isProductImage']) || $o['isProductImage'] === false); });
    $user_images_back = array_filter($back_objects, function($o) { return $o['type'] === 'image' && (empty($o['isProductImage']) || $o['isProductImage'] === false); });
    $total_images = max(0, count($user_images_front) + count($user_images_back) - 2); // Subtract 2 for product mockups
    $front_used = count($front_objects) > 1;
    $back_used = count($back_objects) > 1;
    $num_sides = ($front_used ? 1 : 0) + ($back_used ? 1 : 0);
    $design_price = $base_design_price + ($per_image_price * $total_images) + ($num_sides > 1 ? $per_side_price : 0);
    $final_price = $product_price + $design_price;
    return [
        'product_price' => $product_price,
        'base_design_price' => $base_design_price,
        'per_image_price' => $per_image_price,
        'per_side_price' => $per_side_price,
        'total_images' => $total_images,
        'front_used' => $front_used,
        'back_used' => $back_used,
        'num_sides' => $num_sides,
        'design_price' => $design_price,
        'final_price' => $final_price
    ];
} 


/**
 * Apply all eligible offers to the cart and return a detailed breakdown.
 * @param array $cart_items (product_key => quantity)
 * @param PDO $pdo
 * @param int|null $user_id
 * @param string|null $coupon_code
 * @return array breakdown: subtotal, discounts, free_shipping, applied_offers, final_total
 */
function apply_offers_to_cart($cart_items, $pdo, $user_id = null, $coupon_code = null) {
    require_once __DIR__ . '/cart.php';
    $cart = new Cart($pdo);
    $detailed_items = [];
    $subtotal = 0;

    // active offers within date range; ordering preserved (exclusive first)
    $offers = $pdo->query("
        SELECT * FROM offers
        WHERE active = 1
          AND (start_date IS NULL OR start_date <= NOW())
          AND (end_date IS NULL OR end_date >= NOW())
        ORDER BY exclusive DESC, stackable DESC, id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $applied_offers = [];
    $discount_total = 0;
    $free_shipping = false;
    $message = '';
    // helper to check usage limits; returns null when ok or a string reason when blocked
    $check_usage_limits = function($offer) use ($pdo, $user_id) {
        // global usage
        if (!empty($offer['usage_limit'])) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM offer_usages WHERE offer_id = ?");
            $stmt->execute([$offer['id']]);
            $used = (int)$stmt->fetchColumn();
            if ($used >= (int)$offer['usage_limit']) {
                return 'This offer has reached its maximum number of uses.';
            }
        }
        // per-user usage
        if (!empty($offer['usage_limit_per_user']) && $user_id) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM offer_usages WHERE offer_id = ? AND user_id = ?");
            $stmt->execute([$offer['id'], $user_id]);
            $used_by_user = (int)$stmt->fetchColumn();
            if ($used_by_user >= (int)$offer['usage_limit_per_user']) {
                return 'You have reached the usage limit for this offer.';
            }
        }
        return null;
    };

    // Build detailed items and subtotal
    foreach ($cart_items as $product_key => $quantity) {
        $details = $cart->get_product_details($product_key);
        if (!$details) continue;
        // ensure unit price exists on details as 'price'; keep item_price = unit * qty
        $unit_price = isset($details['price']) ? floatval($details['price']) : 0;
        $item_price = $unit_price * $quantity;
        $detailed_items[] = array_merge($details, [
            'product_key' => $product_key,
            'quantity' => $quantity,
            'unit_price' => $unit_price,
            'item_price' => $item_price
        ]);
        $subtotal += $item_price;
    }

    // Helper: check if offer applies to item
    $item_matches_offer = function($item, $offer) {
        if (!empty($offer['applies_to_product_id']) && $item['id'] != $offer['applies_to_product_id']) return false;
        if (!empty($offer['applies_to_category_id']) && isset($item['category_id']) && $item['category_id'] != $offer['applies_to_category_id']) return false;
        return true;
    };

    // Helper: extract unit prices array for offer items (units repeated by quantity)
    $flatten_unit_prices = function($offer_items) {
        $unit_prices = [];
        foreach ($offer_items as $it) {
            $unit = isset($it['unit_price']) ? floatval($it['unit_price']) : (
                (isset($it['item_price']) && isset($it['quantity']) && $it['quantity'] > 0)
                    ? floatval($it['item_price']) / floatval($it['quantity'])
                    : 0
            );
            for ($i = 0; $i < intval($it['quantity']); $i++) {
                $unit_prices[] = $unit;
            }
        }
        return $unit_prices;
    };

    // Count of applied exclusive or non-stackable to control stacking behavior
    $applied_nonstackable = false;

    // 1. Apply exclusive offers first (only one exclusive may apply)
    foreach ($offers as $offer) {
        if (empty($offer['exclusive'])) continue; // only exclusive here

        // If coupon type, require coupon_code to match
        if ($offer['type'] === 'coupon') {
            if (!$coupon_code || strtolower($offer['code']) !== strtolower($coupon_code)) continue;
        } else {
            // type == 'auto' -> require auto_apply flag to be true to auto apply
            if (empty($offer['auto_apply'])) continue;
        }

        // Check usage limits (global + per user)
        $usage_block_reason = $check_usage_limits($offer);
        if ($usage_block_reason) {
            // If this was a coupon attempt, provide feedback to the caller
            if (!empty($coupon_code) && $offer['type'] === 'coupon') {
                $message = $usage_block_reason;
            }
            continue;
        }

        // Prepare per-offer variables
        $offer_free_shipping = false;
        $offer_discount = 0;
        $eligible = false;

        // Collect matching items
        $offer_items = [];
        foreach ($detailed_items as $item) {
            if ($item_matches_offer($item, $offer)) $offer_items[] = $item;
        }

        $total_qty = array_sum(array_column($offer_items, 'quantity'));
        $total_value = array_sum(array_column($offer_items, 'item_price'));

        switch ($offer['offer_rule']) {
            case 'percent_off':
                if ($total_value >= floatval($offer['min_spend'] ?? 0)) {
                    $offer_discount = $total_value * (floatval($offer['value']) / 100.0);
                    $eligible = true;
                }
                break;
            case 'amount_off':
                if ($total_value >= floatval($offer['min_spend'] ?? 0)) {
                    $offer_discount = floatval($offer['value']);
                    $eligible = true;
                }
                break;
            case 'buy_x_get_y_percent':
                if ($total_qty >= intval($offer['min_quantity'] ?? 0) && !empty($offer_items)) {
                    // apply percent off to the eligible items' total (could be refined to only Y items)
                    $offer_discount = $total_value * (floatval($offer['value']) / 100.0);
                    $eligible = true;
                }
                break;
            case 'buy_x_get_y_free':
                if ($total_qty >= intval($offer['min_quantity'] ?? 0) && !empty($offer_items)) {
                    $min_q = max(1, intval($offer['min_quantity']));
                    $groups = floor($total_qty / $min_q);
                    // value is number of free items per group (admin examples show value=1)
                    $free_per_group = max(1, intval($offer['value'] ?? 1));
                    $total_free_items = $groups * $free_per_group;
                    // Determine cheapest unit prices among matched items to mark free
                    $unit_prices = $flatten_unit_prices($offer_items);
                    sort($unit_prices, SORT_NUMERIC); // ascending => cheapest first
                    $free_items_prices = array_slice($unit_prices, 0, $total_free_items);
                    $offer_discount = array_sum($free_items_prices);
                    $eligible = $offer_discount > 0;
                }
                break;
            case 'free_shipping':
                if ($total_value >= floatval($offer['min_spend'] ?? 0)) {
                    $offer_free_shipping = true;
                    $eligible = true;
                }
                break;
            case 'product_discount':
            case 'category_discount':
                if ($total_value >= floatval($offer['min_spend'] ?? 0)) {
                    $offer_discount = $total_value * (floatval($offer['value']) / 100.0);
                    $eligible = true;
                }
                break;
            case 'first_order':
                if ($user_id) {
                    // check if user has any prior orders
                    $order_count = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
                    $order_count->execute([$user_id]);
                    if ($order_count->fetchColumn() == 0) {
                        // apply on matching items (or on subtotal if intended)
                        $offer_discount = $total_value > 0 ? $total_value * (floatval($offer['value']) / 100.0) : $subtotal * (floatval($offer['value']) / 100.0);
                        $eligible = true;
                    }
                }
                break;
        }

        if ($eligible) {
            // usage limits already enforced above; we'll record usages at order creation time
            $applied_offers[] = [
                'id' => $offer['id'],
                'name' => $offer['name'],
                'description' => $offer['description'],
                'discount' => round($offer_discount, 2),
                'free_shipping' => (bool)$offer_free_shipping,
                'rule' => $offer['offer_rule'],
                'code' => $offer['code']
            ];
            $discount_total += $offer_discount;
            if ($offer_free_shipping) $free_shipping = true;
            // Exclusive => stop checking other offers
            $applied_nonstackable = true;
            break;
        }
    }

    // 2. If no exclusive applied, apply other offers
    if (empty($applied_offers)) {
        foreach ($offers as $offer) {
            if (!empty($offer['exclusive'])) continue; // exclusives already processed

            // Control coupon vs auto apply
            if ($offer['type'] === 'coupon') {
                if (!$coupon_code || strtolower($offer['code']) !== strtolower($coupon_code)) continue;
            } else {
                // auto type must have auto_apply enabled to be automatically applied
                if (empty($offer['auto_apply'])) continue;
            }

            // Check usage limits before evaluating eligibility
            $usage_block_reason = $check_usage_limits($offer);
            if ($usage_block_reason) {
                if (!empty($coupon_code) && $offer['type'] === 'coupon') {
                    $message = $usage_block_reason;
                }
                continue;
            }

            // If a non-stackable offer has already been applied, skip others
            if ($applied_nonstackable) break;

            $offer_free_shipping = false;
            $offer_discount = 0;
            $eligible = false;

            // collect matching items
            $offer_items = [];
            foreach ($detailed_items as $item) {
                if ($item_matches_offer($item, $offer)) $offer_items[] = $item;
            }
            $total_qty = array_sum(array_column($offer_items, 'quantity'));
            $total_value = array_sum(array_column($offer_items, 'item_price'));

            switch ($offer['offer_rule']) {
                case 'percent_off':
                    if ($total_value >= floatval($offer['min_spend'] ?? 0)) {
                        $offer_discount = $total_value * (floatval($offer['value']) / 100.0);
                        $eligible = true;
                    }
                    break;
                case 'amount_off':
                    if ($total_value >= floatval($offer['min_spend'] ?? 0)) {
                        $offer_discount = floatval($offer['value']);
                        $eligible = true;
                    }
                    break;
                case 'buy_x_get_y_percent':
                    if ($total_qty >= intval($offer['min_quantity'] ?? 0) && !empty($offer_items)) {
                        $offer_discount = $total_value * (floatval($offer['value']) / 100.0);
                        $eligible = true;
                    }
                    break;
                case 'buy_x_get_y_free':
                    if ($total_qty >= intval($offer['min_quantity'] ?? 0) && !empty($offer_items)) {
                        $min_q = max(1, intval($offer['min_quantity']));
                        $groups = floor($total_qty / $min_q);
                        $free_per_group = max(1, intval($offer['value'] ?? 1));
                        $total_free_items = $groups * $free_per_group;
                        $unit_prices = $flatten_unit_prices($offer_items);
                        sort($unit_prices, SORT_NUMERIC);
                        $free_items_prices = array_slice($unit_prices, 0, $total_free_items);
                        $offer_discount = array_sum($free_items_prices);
                        $eligible = $offer_discount > 0;
                    }
                    break;
                case 'free_shipping':
                    if ($total_value >= floatval($offer['min_spend'] ?? 0)) {
                        $offer_free_shipping = true;
                        $eligible = true;
                    }
                    break;
                case 'product_discount':
                case 'category_discount':
                    if ($total_value >= floatval($offer['min_spend'] ?? 0)) {
                        $offer_discount = $total_value * (floatval($offer['value']) / 100.0);
                        $eligible = true;
                    }
                    break;
                case 'first_order':
                    if ($user_id) {
                        $order_count = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
                        $order_count->execute([$user_id]);
                        if ($order_count->fetchColumn() == 0) {
                            $offer_discount = $total_value > 0 ? $total_value * (floatval($offer['value']) / 100.0) : $subtotal * (floatval($offer['value']) / 100.0);
                            $eligible = true;
                        }
                    }
                    break;
            }

            if ($eligible) {
                // If offer is not stackable and there are already applied offers, skip (we handled above)
                if (empty($offer['stackable']) && !empty($applied_offers)) {
                    // if it's non-stackable and no applied offers yet, apply and then block others
                    // but here applied_offers isn't empty (we only reach here when no exclusive applied),
                    // so we skip (this blocks non-stackable from combining)
                    continue;
                }

                $applied_offers[] = [
                    'id' => $offer['id'],
                    'name' => $offer['name'],
                    'description' => $offer['description'],
                    'discount' => round($offer_discount, 2),
                    'free_shipping' => (bool)$offer_free_shipping,
                    'rule' => $offer['offer_rule'],
                    'code' => $offer['code']
                ];
                $discount_total += $offer_discount;
                if ($offer_free_shipping) $free_shipping = true;

                // If this offer is non-stackable, block any further offers
                if (empty($offer['stackable'])) {
                    $applied_nonstackable = true;
                    break;
                }
            }
        }
    }

    $final_total = max(0, $subtotal - $discount_total);
    return [
        'subtotal' => round($subtotal, 2),
        'discount_total' => round($discount_total, 2),
        'free_shipping' => $free_shipping,
        'applied_offers' => $applied_offers,
        'message' => $message,
        'final_total' => round($final_total, 2),
        'items' => $detailed_items
    ];
}

/**
 * Get a discounted price for a single design/product based on active offers.
 * Only evaluates offers that are applicable (auto_apply for auto type, matching code for coupon type when provided).
 * @param array $design Full design row (should include product_id)
 * @param PDO $pdo
 * @param string|null $coupon_code
 * @param int|null $user_id
 * @return float|null Returns discounted price or null if no discount
 */
function get_discounted_price_for_design($design, $pdo, $coupon_code = null, $user_id = null) {
    $product_id = $design['product_id'] ?? 0;
    // compute final price using existing helper
    $breakdown = calculate_design_price_breakdown($design, $pdo);
    $final_price = $breakdown['final_price'] ?? 0;
    if (!$product_id) return null;

    $stmt = $pdo->prepare("SELECT id, category_id FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$product) return null;

    $offers = $pdo->query("SELECT * FROM offers WHERE active = 1 AND (start_date IS NULL OR start_date <= NOW()) AND (end_date IS NULL OR end_date >= NOW()) ORDER BY exclusive DESC, stackable DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($offers as $offer) {
        // enforce coupon vs auto
        if ($offer['type'] === 'coupon') {
            if (!$coupon_code || strcasecmp($offer['code'], $coupon_code) !== 0) continue;
        } else {
            if (empty($offer['auto_apply'])) continue;
        }

        // scope check
        $applies = false;
        if (!empty($offer['applies_to_product_id']) && $offer['applies_to_product_id'] == $product['id']) {
            $applies = true;
        } elseif (!empty($offer['applies_to_category_id']) && $offer['applies_to_category_id'] == $product['category_id']) {
            $applies = true;
        } elseif (empty($offer['applies_to_product_id']) && empty($offer['applies_to_category_id'])) {
            $applies = true;
        }
        if (!$applies) continue;

        // evaluate simple offer rules (same subset used on listing)
        $min_spend = floatval($offer['min_spend'] ?? 0);
        $value = floatval($offer['value'] ?? 0);
        $eligible = false;
        $discount = 0;
        switch ($offer['offer_rule']) {
            case 'percent_off':
            case 'product_discount':
            case 'category_discount':
                if ($final_price >= $min_spend) {
                    $discount = $final_price * ($value / 100.0);
                    $eligible = true;
                }
                break;
            case 'amount_off':
                if ($final_price >= $min_spend) {
                    $discount = $value;
                    $eligible = true;
                }
                break;
            case 'first_order':
                if ($user_id) {
                    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
                    $count_stmt->execute([$user_id]);
                    if ($count_stmt->fetchColumn() == 0) {
                        $discount = $final_price * ($value / 100.0);
                        $eligible = true;
                    }
                }
                break;
        }
        if ($eligible) {
            return max(0, $final_price - $discount);
        }
    }
    return null;
}



