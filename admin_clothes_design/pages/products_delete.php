<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../../includes/image_helper.php';

$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$id = (int)($_GET['id'] ?? 0);

if ($id) {
    // Get product info before deletion for image cleanup
    $stmt = $pdo->prepare('SELECT p.*, c.slug as category_slug FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    
    if ($product) {
        // Delete the product from database
    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
    if ($stmt->execute([$id])) {
            // Delete associated images
            if ($product['front_image'] || $product['back_image']) {
                deleteProductImages($product['front_image'], $product['back_image'], $product['category_slug']);
            }
            
        require_once __DIR__ . '/../includes/log.php';
            log_admin_action($_SESSION['admin_id'], 'delete', 'product', $id, 'Deleted product: ' . $product['name']);
        $_SESSION['flash_message'] = 'Product deleted successfully!';
        $_SESSION['flash_type'] = 'success';
        header('Location: products.php?success=1');
        exit;
        }
    }
}
header('Location: products.php');
exit; 
