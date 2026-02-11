<?php
require_once '../config/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/url_helpers.php';

require_login();

// Start output buffering
ob_start();

// Set JSON content type
header('Content-Type: application/json');

// Disable error display
ini_set('display_errors', 0);
error_reporting(E_ALL);

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }

    // Extract and validate data
    $name = trim($input['name'] ?? '');
    $description = trim($input['description'] ?? '');
    $tags = trim($input['tags'] ?? '');
    $product_type = $input['product_type'] ?? '';
    $category_id = $input['category_id'] ?? null;
    $color = $input['color'] ?? '';
    $size = $input['size'] ?? '';
    $front_json = $input['front_json'] ?? '';
    $back_json = $input['back_json'] ?? '';
    $front_preview = $input['front_preview'] ?? '';
    $back_preview = $input['back_preview'] ?? '';
    $is_public = isset($input['is_public']) ? (bool)$input['is_public'] : false;
    $editable_by_others = isset($input['editable_by_others']) ? (bool)$input['editable_by_others'] : false;
    $design_id = $input['design_id'] ?? null; // For updates
    $product_id = $input['product_id'] ?? null;
    $front_zone = $input['front_zone'] ?? '';
    $back_zone = $input['back_zone'] ?? '';

    // Validation
    $errors = [];
    if (empty($name)) $errors[] = 'Design name is required';
    if (empty($product_type)) $errors[] = 'Product type is required';
    // Validate product_type as a product name in products table
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE name = ?");
    $stmt->execute([$product_type]);
    if ($stmt->fetchColumn() == 0) $errors[] = 'Invalid product type';
    if (empty($color)) $errors[] = 'Color is required';
    if (empty($size)) $errors[] = 'Size is required';
    
    if (!empty($errors)) {
        throw new Exception('Validation failed: ' . implode(', ', $errors));
    }

    // Validate JSON data
    $front_data = json_decode($front_json, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid front design JSON: ' . json_last_error_msg());
    }
    
    $back_data = json_decode($back_json, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid back design JSON: ' . json_last_error_msg());
    }

    // Check if design has content (only for new designs)
    $front_objects = $front_data['objects'] ?? [];
    $back_objects = $back_data['objects'] ?? [];
    
    // Only validate for new designs (when design_id is null)
    if (!$design_id && empty($front_objects) && empty($back_objects)) {
        throw new Exception('Design is empty. Please add some content before saving.');
    }

    // Get product price from products table
    $stmt = $pdo->prepare("SELECT id, price FROM products WHERE name = ? LIMIT 1");
    $stmt->execute([$product_type]);
    $product_row = $stmt->fetch(PDO::FETCH_ASSOC);
    $product_id = $product_row['id'] ?? null;
    $product_price = $product_row && isset($product_row['price']) ? floatval($product_row['price']) : 10.00;

        //
    // ── NEW: breakdown logic from design snippet ────────────────────────────
    //

    // Fetch the design’s product (and pricing rules) only if we have $product_id
    $pricing = null;
    $product = null;
    if ($product_id) {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        // Fetch global design pricing
        $pricing = $pdo->query('SELECT base_design_price, per_image_price, per_side_price FROM global_design_pricing LIMIT 1')
                       ->fetch(PDO::FETCH_ASSOC);
    }

    // Base numbers
    $product_price      = $product['price']            ?? 0;
    $base_design_price  = $pricing['base_design_price'] ?? 10.00;
    $per_image_price    = $pricing['per_image_price']   ?? 2.00;
    $per_side_price     = $pricing['per_side_price']    ?? 5.00;

    // Decode JSON bodies (they’re already decoded into $front_data/$back_data above)
    $front_objects = $front_data['objects'] ?? [];
    $back_objects  = $back_data['objects']  ?? [];

    // Only count user‐added images (exclude mockups where isProductImage == true)
    $user_images_front = array_filter(
        $front_objects,
        fn($o) => $o['type'] === 'image' && empty($o['isProductImage'])
    );
    $user_images_back = array_filter(
        $back_objects,
        fn($o) => $o['type'] === 'image' && empty($o['isProductImage'])
    );

    // Subtract 2 for the two default mockups
    $total_images = max(0, count($user_images_front) + count($user_images_back) - 2);

    // Only count a side if it has more than just the mockup
    $front_used = count($front_objects) > 1;
    $back_used  = count($back_objects)  > 1;
    $num_sides  = ($front_used ? 1 : 0) + ($back_used ? 1 : 0);

    // Compute design price
    $design_price = $base_design_price
                  + ($per_image_price * $total_images)
                  + ($num_sides > 1 ? $per_side_price : 0);
    
    // The “raw” final price before discounts
    $price = $product_price + $design_price;
    //
    // ─────────────────────────────────────────────────────────────────────────
    //

    // Apply discount/coupon if provided
    $discount = 0.0;
    if (!empty($_POST['coupon'])) {
        $coupon = strtoupper(trim($_POST['coupon']));
        $now = date('Y-m-d H:i:s');
        $discount_stmt = $pdo->prepare("SELECT * FROM discounts WHERE code = ? AND active = 1 AND (start_date IS NULL OR start_date <= ?) AND (end_date IS NULL OR end_date >= ?) AND (product_id IS NULL OR product_id = ?)");
        $discount_stmt->execute([$coupon, $now, $now, $product_id]);
        $discount_row = $discount_stmt->fetch(PDO::FETCH_ASSOC);
        if ($discount_row) {
            $subtotal = $product_price + $design_price;
            if ($subtotal >= floatval($discount_row['min_spend'])) {
                if ($discount_row['discount_type'] === 'percent') {
                    $discount = ($discount_row['value'] / 100.0) * $subtotal;
                } else {
                    $discount = floatval($discount_row['value']);
                }
            }
        }
    }

    $price = max(0, $price - $discount);

    $user_id = $_SESSION['user_id'];

    // Function to save preview image
    function savePreviewImage($dataUrl, $designId, $view) {
        if (empty($dataUrl) || !str_starts_with($dataUrl, 'data:image/')) {
            return null;
        }
        
        // Create uploads directory if it doesn't exist
        $uploadDir = __DIR__ . '/../uploads/designs/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Generate filename
        $filename = "design_{$designId}_{$view}_" . time() . ".png";
        $filepath = $uploadDir . $filename;
        
        // Extract base64 data
        $base64Data = substr($dataUrl, strpos($dataUrl, ',') + 1);
        $imageData = base64_decode($base64Data);
        
        if ($imageData === false) {
            return null;
        }
        
        // Save file
        if (file_put_contents($filepath, $imageData)) {
            return "uploads/designs/" . $filename;
        }
        
        return null;
    }

    // Determine status
    $is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    if ($is_public) {
        $status = $is_admin ? 'approved' : 'pending';
    } else {
        $status = 'pending';
    }

    if ($design_id) {
        // Update existing design
        $updateData = [
            'name' => $name,
            'description' => $description,
            'tags' => $tags,
            'product_type' => $product_type,
            'category_id' => $category_id,
            'color' => $color,
            'size' => $size,
            'front_json' => $front_json,
            'back_json' => $back_json,
            'is_public' => $is_public ? 1 : 0,
            'editable_by_others' => $editable_by_others ? 1 : 0,
            'price_per_design' => $base_design_price,
            'price_per_element' => $per_image_price,
            'price' => $price,
            'status' => $status
        ];
        if ($product_id) {
            $updateData['product_id'] = $product_id;
        }
        if (!empty($front_preview)) {
            $front_preview_path = savePreviewImage($front_preview, $design_id, 'front');
            if ($front_preview_path) $updateData['front_preview'] = $front_preview_path;
        }
        if (!empty($back_preview)) {
            $back_preview_path = savePreviewImage($back_preview, $design_id, 'back');
            if ($back_preview_path) $updateData['back_preview'] = $back_preview_path;
        }
        if (!empty($front_zone)) {
            $front_zone_path = savePreviewImage($front_zone, $design_id, 'front_zone');
            if ($front_zone_path) $updateData['front_zone'] = $front_zone_path;
        }
        if (!empty($back_zone)) {
            $back_zone_path = savePreviewImage($back_zone, $design_id, 'back_zone');
            if ($back_zone_path) $updateData['back_zone'] = $back_zone_path;
        }
        $success = updateDesign($design_id, $updateData);
        if (!$success) {
            throw new Exception('Failed to update design');
        }
        $message = 'Design updated successfully';
        $design_id = $design_id;
    } else {
        // Create new design
        $slug = generate_slug($name);
        $slug = ensure_unique_slug('designs', $slug);
        $fields = [
            'user_id', 'name', 'slug', 'description', 'tags',
            'product_type', 'category_id', 'color', 'size',
            'front_json', 'back_json', 'front_preview', 'back_preview',
            'is_public', 'editable_by_others', 'price_per_design', 'price_per_element', 'price', 'status'
        ];
        $placeholders = [
            '?', '?', '?', '?', '?', '?', '?', '?', '?', '?', '?', '?', '?', '?', '?', '?', '?', '?', '?'
        ];
        $values = [
            $user_id, $name, $slug, $description, $tags,
            $product_type, $category_id, $color, $size,
            $front_json, $back_json, '', '',
            $is_public ? 1 : 0, $editable_by_others ? 1 : 0, $base_design_price, $per_image_price, $price, $status
        ];
        if ($product_id) {
            $fields[] = 'product_id';
            $placeholders[] = '?';
            $values[] = $product_id;
        }
        $stmt = $pdo->prepare("
            INSERT INTO designs 
            (" . implode(', ', $fields) . ")
            VALUES (" . implode(', ', $placeholders) . ")
        ");
        
        $success = $stmt->execute($values);
        
        if (!$success) {
            throw new Exception('Failed to save design');
        }
        
        $design_id = $pdo->lastInsertId();
        
        // Now save preview images with the actual design ID
        $front_preview_path = null;
        $back_preview_path = null;
        $front_zone_path = null;
        $back_zone_path = null;
        
        if (!empty($front_preview)) {
            $front_preview_path = savePreviewImage($front_preview, $design_id, 'front');
        }
        
        if (!empty($back_preview)) {
            $back_preview_path = savePreviewImage($back_preview, $design_id, 'back');
        }
        if (!empty($front_zone)) {
            $front_zone_path = savePreviewImage($front_zone, $design_id, 'front_zone');
        }
        if (!empty($back_zone)) {
            $back_zone_path = savePreviewImage($back_zone, $design_id, 'back_zone');
        }
        
        // Update with preview and zone paths if they were saved
        if ($front_preview_path || $back_preview_path || $front_zone_path || $back_zone_path) {
            $updateFields = [];
            $updateValues = [];
            
            if ($front_preview_path) {
                $updateFields[] = 'front_preview = ?';
                $updateValues[] = $front_preview_path;
            }
            
            if ($back_preview_path) {
                $updateFields[] = 'back_preview = ?';
                $updateValues[] = $back_preview_path;
            }
            if ($front_zone_path) {
                $updateFields[] = 'front_zone = ?';
                $updateValues[] = $front_zone_path;
            }
            if ($back_zone_path) {
                $updateFields[] = 'back_zone = ?';
                $updateValues[] = $back_zone_path;
            }
            
            $updateValues[] = $design_id;
            
            $stmt = $pdo->prepare("
                UPDATE designs SET " . implode(', ', $updateFields) . "
                WHERE id = ?
            ");
            $stmt->execute($updateValues);
        }
        
        $message = 'Design saved successfully';
    }

    // Clear any output buffer
    ob_clean();
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'design_id' => $design_id,
        'price' => $price,
        'total_elements' => $total_images
    ]);

} catch (Exception $e) {
    // Clear any output buffer
    ob_clean();
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error_details' => DEBUG_MODE ? [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ] : null
    ]);
}

// End output buffering
ob_end_flush(); 
