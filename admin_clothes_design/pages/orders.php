<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$active = 'orders';
include __DIR__ . '/../includes/header.php';

$pdo = (new Database())->getPdo();
$search = trim($_GET['search'] ?? '');
$user_id = $_GET['user_id'] ?? '';
$user_search = trim($_GET['user_search'] ?? '');
$status = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Remove: $user_stmt = $pdo->query('SELECT id, username FROM users ORDER BY username');
// Remove: $users = $user_stmt->fetchAll();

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
$total = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE $where");
$total->execute($params);
$total_orders = $total->fetchColumn();

$stmt = $pdo->prepare("SELECT orders.*, users.username FROM orders LEFT JOIN users ON orders.user_id = users.id WHERE $where ORDER BY orders.created_at DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$orders = $stmt->fetchAll();
$total_pages = ceil($total_orders / $per_page);
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">Orders Management</h1>
            <a href="orders_export.php?<?= http_build_query(['search'=>$search,'user_id'=>$user_id,'status'=>$status]) ?>" class="btn btn-success">Export Orders</a>
        </div>
        <form class="row g-3 mb-3" method="get" id="filterForm">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" placeholder="Search orders..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status">
                    <option value="">All Statuses</option>
                    <option value="pending" <?= $status==='pending'?'selected':'' ?>>Pending</option>
                    <option value="processing" <?= $status==='processing'?'selected':'' ?>>Processing</option>
                    <option value="shipped" <?= $status==='shipped'?'selected':'' ?>>Shipped</option>
                    <option value="delivered" <?= $status==='delivered'?'selected':'' ?>>Delivered</option>
                    <option value="cancelled" <?= $status==='cancelled'?'selected':'' ?>>Cancelled</option>
                    <option value="refunded" <?= $status==='refunded'?'selected':'' ?>>Refunded</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-secondary w-100" type="submit">Filter</button>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Order #</th>
                        <th>User</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><?= $o['id'] ?></td>
                        <td><?= htmlspecialchars($o['order_number']) ?></td>
                        <td><?= htmlspecialchars($o['username']) ?></td>
                        <td><?= number_format($o['total_amount'], 2) ?></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($o['status']) ?></span></td>
                        <td><?= htmlspecialchars($o['payment_status']) ?></td>
                        <td><?= date('Y-m-d', strtotime($o['created_at'])) ?></td>
                        <td>
                            <a href="orders_view.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
                            <a href="orders_edit.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <a href="orders_delete.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this order?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$orders): ?>
                    <tr><td colspan="8" class="text-center">No orders found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <nav>
            <ul class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= $i==$page?'active':'' ?>">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page'=>$i])) ?>"> <?= $i ?> </a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
