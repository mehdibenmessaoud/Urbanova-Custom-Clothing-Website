<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

// Ensure user is logged in
require_login();

header('Content-Type: application/json');

$product_id = (int)($_GET['product_id'] ?? 0);

if (!$product_id) {
    echo json_encode(['success' => false, 'message' => 'Product ID is required']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT zone_x, zone_y, zone_width, zone_height, zone_scale FROM product_design_zones WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $zone = $stmt->fetch();
    
    if ($zone) {
        echo json_encode([
            'success' => true,
            'zone' => [
                'x' => (int)$zone['zone_x'],
                'y' => (int)$zone['zone_y'],
                'width' => (int)$zone['zone_width'],
                'height' => (int)$zone['zone_height'],
                'scale' => (float)$zone['zone_scale']
            ]
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'zone' => null
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error loading design zone: ' . $e->getMessage()
    ]);
}
?> 