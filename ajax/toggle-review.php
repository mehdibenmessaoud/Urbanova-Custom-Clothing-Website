<?php
require_once '../includes/auth.php';
require_once '../config/config.php';
require_once '../config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'You must be logged in to review designs']);
    exit();
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    // Get POST data
    $design_id = $_POST['design_id'] ?? null;
    $rating = $_POST['rating'] ?? null;
    $comment = $_POST['comment'] ?? '';
    $action = $_POST['action'] ?? 'add'; // 'add' or 'remove'
    
    if (!$design_id) {
        throw new Exception('Design ID is required');
    }
    
    $user_id = $_SESSION['user_id'];
    
    // Check if design exists and is public
    $stmt = $pdo->prepare("SELECT id, is_public, user_id FROM designs WHERE id = ?");
    $stmt->execute([$design_id]);
    $design = $stmt->fetch();
    
    if (!$design) {
        throw new Exception('Design not found');
    }
    
    // Check if user can review this design (must be public and not their own)
    if (!$design['is_public']) {
        throw new Exception('This design is not public');
    }
    
    if ($design['user_id'] == $user_id) {
        throw new Exception('You cannot review your own design');
    }
    
    if ($action === 'remove') {
        // Remove review
        $stmt = $pdo->prepare("DELETE FROM design_reviews WHERE user_id = ? AND design_id = ?");
        $stmt->execute([$user_id, $design_id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Review removed successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No review found to remove']);
        }
    } else {
        // Add/Update review
        if (!$rating || $rating < 1 || $rating > 5) {
            throw new Exception('Rating must be between 1 and 5');
        }
        
        // Check if user already reviewed this design
        $stmt = $pdo->prepare("SELECT id FROM design_reviews WHERE user_id = ? AND design_id = ?");
        $stmt->execute([$user_id, $design_id]);
        $existing_review = $stmt->fetch();
        
        if ($existing_review) {
            // Update existing review
            $stmt = $pdo->prepare("UPDATE design_reviews SET rating = ?, comment = ?, created_at = CURRENT_TIMESTAMP WHERE user_id = ? AND design_id = ?");
            $stmt->execute([$rating, $comment, $user_id, $design_id]);
            $message = 'Review updated successfully';
        } else {
            // Add new review
            $stmt = $pdo->prepare("INSERT INTO design_reviews (design_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
            $stmt->execute([$design_id, $user_id, $rating, $comment]);
            $message = 'Review added successfully';
        }
        
        echo json_encode(['success' => true, 'message' => $message]);
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?> 
