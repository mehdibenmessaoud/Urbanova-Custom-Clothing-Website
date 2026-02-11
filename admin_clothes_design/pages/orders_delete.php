<?php
require_once __DIR__ . '/../includes/auth.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $stmt = $pdo->prepare('DELETE FROM orders WHERE id = ?');
    $stmt->execute([$id]);
    $_SESSION['flash_message'] = 'Order deleted successfully!';
    $_SESSION['flash_type'] = 'success';
}
header('Location: orders.php');
exit; 
