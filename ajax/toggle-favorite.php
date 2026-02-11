<?php
require_once '../config/config.php';
require_once '../config/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$auth = new Auth($pdo);

// Check if user is logged in
if (!$auth->is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Please log in to add favorites']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$design_id = (int)($_POST['design_id'] ?? 0);
$user_id = $_SESSION['user_id'];

if (!$design_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid design ID']);
    exit;
}

try {
    // Check if design exists and is public
    $stmt = $pdo->prepare("SELECT id FROM designs WHERE id = ? AND is_public = 1");
    $stmt->execute([$design_id]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Design not found or not available']);
        exit;
    }
    
    // Check if already in favorites
    $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND design_id = ?");
    $stmt->execute([$user_id, $design_id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Remove from favorites
        $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND design_id = ?");
        $stmt->execute([$user_id, $design_id]);
        echo json_encode(['success' => true, 'message' => 'Removed from favorites', 'action' => 'removed']);
    } else {
        // Add to favorites
        $stmt = $pdo->prepare("INSERT INTO favorites (user_id, design_id, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$user_id, $design_id]);
        echo json_encode(['success' => true, 'message' => 'Added to favorites', 'action' => 'added']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?> 
