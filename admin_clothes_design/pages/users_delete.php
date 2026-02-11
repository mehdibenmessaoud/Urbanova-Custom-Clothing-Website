<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    if ($stmt->execute([$id])) {
        require_once __DIR__ . '/../includes/log.php';
        log_admin_action($_SESSION['admin_id'], 'delete', 'user', $id, 'Deleted user ID: ' . $id);
        $_SESSION['flash_message'] = 'User deleted successfully!';
        $_SESSION['flash_type'] = 'success';
        header('Location: users.php?success=1');
        exit;
    }
}
header('Location: users.php');
exit; 
