<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['design_id'], $_POST['action'])) {
    $design_id = (int)$_POST['design_id'];
    $action = $_POST['action'];
    if ($action === 'approve') {
        $status = 'approved';
    } elseif ($action === 'reject') {
        $status = 'rejected';
    } else {
        header('Location: designs.php');
        exit;
    }
    $stmt = $pdo->prepare('UPDATE designs SET status = ? WHERE id = ?');
    $stmt->execute([$status, $design_id]);
    $_SESSION['flash_message'] = 'Design status updated.';
    $_SESSION['flash_type'] = 'success';
}
header('Location: designs.php');
exit; 
