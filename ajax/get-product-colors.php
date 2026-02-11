<?php
require_once '../config/config.php';
require_once '../includes/color_helper.php';

header('Content-Type: application/json');

// Disable error display to prevent HTML output
error_reporting(0);
ini_set('display_errors', 0);

// Check if user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit;
}

$product_id = (int)($_GET['product_id'] ?? 0);

if (!$product_id) {
    echo json_encode(['success' => false, 'message' => 'Product ID is required']);
    exit;
}

try {
    // Use the existing PDO connection from config
    global $pdo;
    
    // Check if product_colors table exists
    $table_check = $pdo->query("SHOW TABLES LIKE 'product_colors'");
    $table_exists = $table_check->rowCount() > 0;
    
    if (!$table_exists) {
        echo json_encode([
            'success' => false, 
            'message' => 'Product colors table does not exist. Please run the migration first.',
            'debug' => 'Table check failed'
        ]);
        exit;
    }
    
    // Get colors for the product
    $colors = getProductColors($pdo, $product_id);
    
    // Format colors for frontend
    $formatted_colors = [];
    foreach ($colors as $color) {
        $formatted_colors[] = [
            'id' => $color['id'],
            'color_name' => $color['color_name'],
            'color_code' => $color['color_code'] ?: '#000000',
            'front_image' => $color['front_image'],
            'back_image' => $color['back_image'],
            'sort_order' => $color['sort_order']
        ];
    }
    
    $response = [
        'success' => true,
        'colors' => $formatted_colors,
        'count' => count($formatted_colors),
        'debug' => [
            'product_id' => $product_id,
            'table_exists' => $table_exists,
            'raw_colors_count' => count($colors)
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load colors: ' . $e->getMessage(),
        'debug' => [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]
    ]);
}
?> 