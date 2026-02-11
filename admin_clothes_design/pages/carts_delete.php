<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
require_once __DIR__ . '/../includes/db.php';
$pdo = (new Database())->getPdo();
$user_id = (int)($_GET['user_id'] ?? 0);
if ($user_id) {
    $stmt = $pdo->prepare('DELETE FROM cart WHERE user_id = ?');
    $stmt->execute([$user_id]);
    $_SESSION['flash_message'] = 'Cart cleared successfully!';
    $_SESSION['flash_type'] = 'success';
}
header('Location: carts.php');
exit; 
