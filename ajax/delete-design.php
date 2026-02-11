<?php
require_once '../config/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

require_login();

// Set JSON content type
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

$design_id = $input['design_id'] ?? null;

if (!$design_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Design ID is required'
    ]);
    exit;
}

try {
    // Check if design exists and belongs to user
    $stmt = $pdo->prepare("SELECT * FROM designs WHERE id = ? AND user_id = ?");
    $stmt->execute([$design_id, $_SESSION['user_id']]);
    $design = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$design) {
        echo json_encode([
            'success' => false,
            'message' => 'Design not found or you do not have permission to delete it'
        ]);
        exit;
    }
    
    // Delete design files
    delete_design_files($design);
    
    // Delete design
    $stmt = $pdo->prepare("DELETE FROM designs WHERE id = ? AND user_id = ?");
    $success = $stmt->execute([$design_id, $_SESSION['user_id']]);
    
    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => 'Design deleted successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to delete design'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} 
