<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
require_once __DIR__ . '/../includes/db.php';
$pdo = (new Database())->getPdo();
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $stmt = $pdo->prepare('DELETE FROM custom_designs WHERE id = ?');
    $stmt->execute([$id]);
    $_SESSION['flash_message'] = 'Custom design deleted successfully!';
    $_SESSION['flash_type'] = 'success';
}
header('Location: custom_designs.php');
exit; 
