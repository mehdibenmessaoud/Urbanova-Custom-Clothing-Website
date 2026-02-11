<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();

$search = trim($_GET['search'] ?? '');
$user_id = $_GET['user_id'] ?? '';
$status = $_GET['status'] ?? '';

$where = '1';
$params = [];
if ($search) {
    $where .= ' AND (order_number LIKE ? OR shipping_name LIKE ? OR shipping_email LIKE ? OR shipping_phone LIKE ?)';
    $params = array_merge($params, array_fill(0, 4, "%$search%"));
}
if ($user_id) {
    $where .= ' AND user_id = ?';
    $params[] = $user_id;
}
if ($status) {
    $where .= ' AND status = ?';
    $params[] = $status;
}
$stmt = $pdo->prepare("SELECT orders.*, users.username FROM orders LEFT JOIN users ON orders.user_id = users.id WHERE $where ORDER BY orders.created_at DESC");
$stmt->execute($params);
$orders = $stmt->fetchAll();

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="orders_export_' . date('Ymd_His') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, [
    'ID', 'Order #', 'User', 'Total', 'Status', 'Payment', 'Created', 'Shipping Name', 'Shipping Email', 'Shipping Phone', 'Shipping Address', 'Notes'
]);
foreach ($orders as $o) {
    fputcsv($out, [
        $o['id'],
        $o['order_number'],
        $o['username'],
        $o['total_amount'],
        $o['status'],
        $o['payment_status'],
        $o['created_at'],
        $o['shipping_name'],
        $o['shipping_email'],
        $o['shipping_phone'],
        $o['shipping_address'],
        $o['notes']
    ]);
}
fclose($out);
exit; 
