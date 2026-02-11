<?php
require_once '../config/config.php';

// Set JSON content type
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'User not logged in'
    ]);
    exit;
}

// Get design ID
$design_id = $_GET['id'] ?? null;

if (!$design_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Design ID is required'
    ]);
    exit;
}

try {
    // Get design details
    $stmt = $pdo->prepare("SELECT * FROM designs WHERE id = ? AND user_id = ?");
    $stmt->execute([$design_id, $_SESSION['user_id']]);
    $design = $stmt->fetch();
    
    if (!$design) {
        echo json_encode([
            'success' => false,
            'message' => 'Design not found or you do not have permission to access it'
        ]);
        exit;
    }
    
    // Return design data
    echo json_encode([
        'success' => true,
        'design' => [
            'id' => $design['id'],
            'name' => $design['name'],
            'product_type' => $design['product_type'],
            'color' => $design['color'],
            'size' => $design['size'],
            'front_json' => $design['front_json'],
            'back_json' => $design['back_json'],
            'front_preview' => $design['front_preview'],
            'back_preview' => $design['back_preview'],
            'is_public' => (bool)$design['is_public'],
            'editable_by_others' => (bool)$design['editable_by_others'],
            'price' => $design['price'],
            'created_at' => $design['created_at']
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} 
