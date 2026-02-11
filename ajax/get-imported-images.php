<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

// Ensure user is logged in
require_login();

header('Content-Type: application/json');

try {
    $userId = $_SESSION['user_id'];
    $images = [];
    
    // Get images that belong to the current user from database
    $stmt = $pdo->prepare("SELECT filename, original_name, uploaded_at FROM user_images WHERE user_id = ? ORDER BY uploaded_at DESC");
    $stmt->execute([$userId]);
    $userImages = $stmt->fetchAll();
    
    foreach ($userImages as $image) {
        $filePath = '../designs/' . $image['filename'];
        if (file_exists($filePath)) {
            $extension = strtolower(pathinfo($image['filename'], PATHINFO_EXTENSION));
            $images[] = [
                'url' => 'designs/' . $image['filename'],
                'name' => $image['original_name'] ?: pathinfo($image['filename'], PATHINFO_FILENAME),
                'extension' => $extension,
                'size' => filesize($filePath),
                'uploaded_at' => $image['uploaded_at']
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'images' => $images
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error loading imported images: ' . $e->getMessage()
    ]);
}
?> 
