<?php
require_once '../includes/auth.php';
require_once '../config/config.php';

header('Content-Type: application/json');

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid input data'
    ]);
    exit;
}

$design_id = isset($input['design_id']) ? (int)$input['design_id'] : 0;
$quantity = isset($input['quantity']) ? max(1, (int)$input['quantity']) : 1;
$size = isset($input['size']) ? strtoupper($input['size']) : 'M'; // Default to M if not set

if (!$design_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid design.'
    ]);
    exit;
}

try {
    // Use a special key for designs with size
    $cart_key = 'design-' . $design_id . '-size-' . $size;
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    if (!isset($_SESSION['cart'][$cart_key])) {
        $_SESSION['cart'][$cart_key] = 0;
    }
    $_SESSION['cart'][$cart_key] += $quantity;

    // Calculate total cart count
    $cart_count = array_sum($_SESSION['cart']);

    echo json_encode([
        'success' => true,
        'message' => 'Design added to cart successfully!',
        'quantity' => $_SESSION['cart'][$cart_key],
        'cart_count' => $cart_count
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 
