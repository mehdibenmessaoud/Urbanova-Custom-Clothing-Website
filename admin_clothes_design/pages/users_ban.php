<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$id = (int)($_GET['id'] ?? 0);
$action = $_GET['action'] ?? '';
if (!$id || !in_array($action, ['ban', 'unban'])) {
    header('Location: users.php');
    exit;
}
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) {
    header('Location: users.php');
    exit;
}
$new_status = $action === 'ban' ? 1 : 0;
$stmt = $pdo->prepare('UPDATE users SET banned = ? WHERE id = ?');
$stmt->execute([$new_status, $id]);
require_once __DIR__ . '/../includes/log.php';
log_admin_action($_SESSION['admin_id'], $action, 'user', $id, ucfirst($action) . 'ned user: ' . $user['username']);
$_SESSION['flash_message'] = 'User ' . ($action === 'ban' ? 'banned' : 'unbanned') . ' successfully!';
$_SESSION['flash_type'] = 'success';
header('Location: users.php');
exit; 
