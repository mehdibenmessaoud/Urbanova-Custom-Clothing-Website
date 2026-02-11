<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/log.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$active = 'export';
$pdo = (new Database())->getPdo();
$admin_id = $_SESSION['admin_id'];

function export_csv($filename, $header, $rows) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $header);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

// Export users
if (isset($_GET['export']) && $_GET['export'] === 'users') {
    $stmt = $pdo->query('SELECT id, username, email, first_name, last_name, role, created_at, updated_at FROM users');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    log_admin_action($admin_id, 'export', 'user', null, 'Exported users CSV');
    export_csv('users.csv', array_keys($rows[0] ?? []), $rows);
}
// Export orders
if (isset($_GET['export']) && $_GET['export'] === 'orders') {
    $stmt = $pdo->query('SELECT id, order_number, user_id, total_amount, status, payment_status, created_at, updated_at FROM orders');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    log_admin_action($admin_id, 'export', 'order', null, 'Exported orders CSV');
    export_csv('orders.csv', array_keys($rows[0] ?? []), $rows);
}

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4" style="max-width:600px;">
        <h1 class="mb-4">Export Data</h1>
        <div class="mb-4">
            <a href="?export=users" class="btn btn-success me-2">Export Users (CSV)</a>
            <a href="?export=orders" class="btn btn-success">Export Orders (CSV)</a>
        </div>
        <div class="alert alert-info">More export options (Excel, filtered export) can be added as needed.</div>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
