<?php
// Debug log for troubleshooting
file_put_contents(__DIR__.'/debug_save_design.log',
    '---\n'.date('c')."\nSESSION: ".print_r($_SESSION ?? [], true)."\nINPUT: ".file_get_contents('php://input')."\n",
    FILE_APPEND
);

// Start output buffering to prevent accidental output
ob_start();

// Disable error display to prevent HTML in JSON response
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Set JSON content type immediately
header('Content-Type: application/json');

try {
    require_once 'config/config.php';
    session_start();

    // Read raw JSON input
    $input = json_decode(file_get_contents('php://input'), true);

    // Create debug response array
    $debug_info = [
        'timestamp' => date('Y-m-d H:i:s'),
        'session_user_id' => $_SESSION['user_id'] ?? 'NOT SET',
        'input_received' => $input ? 'YES' : 'NO',
        'input_data' => $input,
        'php_errors' => [],
        'database_errors' => [],
        'success' => false,
        'message' => ''
    ];

    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        $debug_info['message'] = 'User not logged in';
        $debug_info['php_errors'][] = 'Session user_id is not set';
        ob_clean();
        echo json_encode($debug_info);
        ob_end_flush();
        exit;
    }

    // Check if input is valid
    if (!$input) {
        $debug_info['message'] = 'No valid JSON input received';
        $debug_info['php_errors'][] = 'json_decode returned null or false';
        ob_clean();
        echo json_encode($debug_info);
        ob_end_flush();
        exit;
    }

    // Extract values with validation
    $name = trim($input['name'] ?? '');
    $product_type = $input['product'] ?? '';
    $color = $input['color'] ?? '';
    $size = $input['size'] ?? '';
    $front_json = $input['front_json'] ?? '';
    $back_json = $input['back_json'] ?? '';
    $front_preview = $input['front_preview'] ?? '';
    $back_preview = $input['back_preview'] ?? '';
    $is_public = $input['is_public'] ? 1 : 0;
    $editable_by_others = $input['editable_by_others'] ? 1 : 0;
    $user_id = $_SESSION['user_id'];

    // Validate required fields with specific messages
    $validation_errors = [];
    if (empty($name)) $validation_errors[] = 'Design name is required';
    if (empty($product_type)) $validation_errors[] = 'Product type is required';
    elseif (!in_array($product_type, ['tshirt', 'hoodie', 'cap'])) $validation_errors[] = 'Invalid product type. Must be tshirt, hoodie, or cap';
    if (empty($color)) $validation_errors[] = 'Color is required';
    if (empty($size)) $validation_errors[] = 'Size is required';
    if (empty($front_json)) $validation_errors[] = 'Front design data is required';
    if (empty($back_json)) $validation_errors[] = 'Back design data is required';
    if (!empty($validation_errors)) {
        $debug_info['message'] = 'Validation failed';
        $debug_info['php_errors'] = $validation_errors;
        ob_clean();
        echo json_encode($debug_info);
        ob_end_flush();
        exit;
    }

    // Validate JSON data
    $front_objects = json_decode($front_json, true);
    $front_json_error = json_last_error() !== JSON_ERROR_NONE ? json_last_error_msg() : null;
    $back_objects = json_decode($back_json, true);
    $back_json_error = json_last_error() !== JSON_ERROR_NONE ? json_last_error_msg() : null;
    if ($front_json_error) {
        $debug_info['message'] = 'Invalid JSON data';
        $debug_info['php_errors'][] = 'Front JSON decode error: ' . $front_json_error;
        ob_clean();
        echo json_encode($debug_info);
        ob_end_flush();
        exit;
    }
    if ($back_json_error) {
        $debug_info['message'] = 'Invalid JSON data';
        $debug_info['php_errors'][] = 'Back JSON decode error: ' . $back_json_error;
        ob_clean();
        echo json_encode($debug_info);
        ob_end_flush();
        exit;
    }

    // Check if design has any content
    $front_object_count = count($front_objects['objects'] ?? []);
    $back_object_count = count($back_objects['objects'] ?? []);
    if ($front_object_count === 0 && $back_object_count === 0) {
        $debug_info['message'] = 'Design is empty';
        $debug_info['php_errors'][] = 'Both front and back designs are empty. Please add some content before saving.';
        ob_clean();
        echo json_encode($debug_info);
        ob_end_flush();
        exit;
    }

    // Remove pricing.json loading and use new pricing logic
    $base_price = 10.00; // Placeholder, will be admin-editable
    $element_price = 2.00; // Placeholder, will be admin-editable
    $per_side_price = 5.00; // Placeholder, will be admin-editable
    $total_elements = $front_object_count + $back_object_count;
    $has_back = $back_object_count > 0;
    $price = $base_price + ($element_price * $total_elements) + ($has_back ? $per_side_price : 0);
    // Placeholder for discounts/coupons (to be replaced by admin logic)
    $discount = 0.0;
    if (!empty($_POST['coupon']) && $_POST['coupon'] === 'SUMMER10') {
        $discount = 0.10 * $price;
    }
    $price = $price - $discount;

    // Try to save to database
    try {
        if (isset($pdo)) {
            $stmt = $pdo->prepare("
                INSERT INTO designs 
                (user_id, name, product_type, color, size, front_json, back_json, front_preview, back_preview, is_public, editable_by_others, price) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $success = $stmt->execute([
                $user_id,
                $name,
                $product_type,
                $color,
                $size,
                $front_json,
                $back_json,
                $front_preview,
                $back_preview,
                $is_public,
                $editable_by_others,
                $price
            ]);
            if ($success) {
                $debug_info['success'] = true;
                $debug_info['message'] = 'Design saved successfully.';
                $debug_info['inserted_id'] = $pdo->lastInsertId();
            } else {
                $error_info = $stmt->errorInfo();
                $debug_info['database_errors'][] = 'Insert failed: ' . print_r($error_info, true);
            }
        } else {
            $debug_info['database_errors'][] = 'PDO connection not available';
        }
    } catch (Exception $e) {
        $debug_info['database_errors'][] = 'Database operation error: ' . $e->getMessage();
    }

    // Set final message
    if ($debug_info['success']) {
        $debug_info['message'] = 'Design saved successfully. Price: $' . $price;
    } else if (!$debug_info['message']) {
        $debug_info['message'] = 'Failed to save design. Check errors below.';
    }

} catch (Exception $e) {
    $debug_info = [
        'timestamp' => date('Y-m-d H:i:s'),
        'success' => false,
        'message' => 'Unexpected error occurred',
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ];
}

// Always output JSON, never HTML
ob_clean();
echo json_encode($debug_info, JSON_PRETTY_PRINT);
ob_end_flush();

