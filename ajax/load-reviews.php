<?php
require_once '../includes/auth.php';
require_once '../config/config.php';
require_once '../config/db.php';

// Check if request method is GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    // Get design ID from URL
    $design_id = $_GET['design_id'] ?? null;
    
    if (!$design_id) {
        throw new Exception('Design ID is required');
    }
    
    // Check if design exists and is public
    $stmt = $pdo->prepare("SELECT id, is_public FROM designs WHERE id = ?");
    $stmt->execute([$design_id]);
    $design = $stmt->fetch();
    
    if (!$design) {
        throw new Exception('Design not found');
    }
    
    if (!$design['is_public']) {
        throw new Exception('This design is not public');
    }
    
    // Get reviews for this design
    $stmt = $pdo->prepare("
        SELECT dr.*, u.username, u.first_name, u.last_name
        FROM design_reviews dr
        JOIN users u ON dr.user_id = u.id
        WHERE dr.design_id = ?
        ORDER BY dr.created_at DESC
    ");
    $stmt->execute([$design_id]);
    $reviews = $stmt->fetchAll();
    
    // Format reviews for JSON response
    $formatted_reviews = [];
    foreach ($reviews as $review) {
        $formatted_reviews[] = [
            'id' => $review['id'],
            'rating' => $review['rating'],
            'comment' => $review['comment'],
            'created_at' => $review['created_at'],
            'username' => $review['username'] ?: ($review['first_name'] . ' ' . $review['last_name'])
        ];
    }
    
    echo json_encode([
        'success' => true,
        'reviews' => $formatted_reviews
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?> 
