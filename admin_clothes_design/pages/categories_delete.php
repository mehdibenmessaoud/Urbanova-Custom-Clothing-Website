<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
    if ($stmt->execute([$id])) {
        require_once __DIR__ . '/../includes/log.php';
        log_admin_action($_SESSION['admin_id'], 'delete', 'category', $id, 'Deleted category ID: ' . $id);
        $_SESSION['flash_message'] = 'Category deleted successfully!';
        $_SESSION['flash_type'] = 'success';
        header('Location: categories.php?success=1');
        exit;
    }
}
header('Location: categories.php');
exit; 
