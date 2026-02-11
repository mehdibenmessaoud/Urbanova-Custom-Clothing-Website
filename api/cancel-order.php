<?php
require_once '../config/config.php';
require_once '../includes/cart.php';
require_once '../includes/auth.php';

// Initialize auth
$auth = new Auth($pdo);

// Check if user is logged in
if (!$auth->is_logged_in()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Please log in to cancel orders'
    ]);
    exit();
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit();
}

// Get request body
$data = json_decode(file_get_contents('php://input'), true);

// Validate order ID
if (!isset($data['order_id']) || !is_numeric($data['order_id'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid order ID'
    ]);
    exit();
}

// Initialize cart handler
$cart = new Cart($pdo);

try {
    // Get order details
    $order = $cart->get_order($data['order_id']);
    
    // Check if order exists and belongs to user
    if (!$order || $order['user_id'] != $_SESSION['user_id']) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Order not found'
        ]);
        exit();
    }
    
    // Check if order can be cancelled (pending or preparing status)
    if (!in_array($order['status'], ['pending', 'preparing'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Only pending or preparing orders can be cancelled'
        ]);
        exit();
    }
    
    // Cancel order
    $cart->update_order_status($data['order_id'], 'cancelled');
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Order cancelled successfully'
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 
