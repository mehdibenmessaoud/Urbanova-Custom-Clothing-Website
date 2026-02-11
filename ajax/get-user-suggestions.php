<?php
require_once __DIR__ . '/../admin_clothes_design/includes/auth.php';
require_once __DIR__ . '/../admin_clothes_design/includes/db.php';
header('Content-Type: application/json');

$auth = new AdminAuth();
if (!$auth->isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$q = trim($_GET['q'] ?? '');
if ($q === '') {
    echo json_encode([]);
    exit;
}

$pdo = (new Database())->getPdo();
$stmt = $pdo->prepare('SELECT id, username, email FROM users WHERE username LIKE ? OR email LIKE ? ORDER BY username LIMIT 10');
$stmt->execute(["%$q%", "%$q%"]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($users); 