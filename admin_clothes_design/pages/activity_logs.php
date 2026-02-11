<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/log.php';
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$active = 'logs';
$pdo = (new Database())->getPdo();
include __DIR__ . '/../includes/header.php';

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Search/filter
$search = trim($_GET['search'] ?? '');
$where = '1';
$params = [];
if ($search) {
    $where .= ' AND (action LIKE ? OR entity LIKE ? OR description LIKE ? OR ip_address LIKE ? OR user_agent LIKE ?)';
    for ($i = 0; $i < 5; $i++) $params[] = "%$search%";
}

// Count total logs
$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM admin_logs WHERE $where");
$total_stmt->execute($params);
$total = $total_stmt->fetchColumn();

// Fetch logs
$stmt = $pdo->prepare("SELECT l.*, u.username AS admin_username FROM admin_logs l LEFT JOIN users u ON l.admin_id = u.id WHERE $where ORDER BY l.created_at DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$logs = $stmt->fetchAll();
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <h1 class="mb-4">Activity Logs</h1>
        <form class="mb-3" method="get">
            <div class="input-group">
                <input type="text" name="search" class="form-control" placeholder="Search logs..." value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-primary" type="submit">Search</button>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Admin</th>
                        <th>Action</th>
                        <th>Entity</th>
                        <th>Entity ID</th>
                        <th>Description</th>
                        <th>IP</th>
                        <th>User Agent</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= $log['id'] ?></td>
                        <td><?= htmlspecialchars($log['admin_username'] ?? $log['admin_id']) ?></td>
                        <td><?= htmlspecialchars($log['action']) ?></td>
                        <td><?= htmlspecialchars($log['entity']) ?></td>
                        <td><?= htmlspecialchars($log['entity_id']) ?></td>
                        <td><?= htmlspecialchars($log['description']) ?></td>
                        <td><?= htmlspecialchars($log['ip_address']) ?></td>
                        <td><?= htmlspecialchars($log['user_agent']) ?></td>
                        <td><?= htmlspecialchars($log['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        $total_pages = ceil($total / $per_page);
        if ($total_pages > 1): ?>
        <nav>
            <ul class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item<?= $i == $page ? ' active' : '' ?>">
                        <a class="page-link" href="?search=<?= urlencode($search) ?>&page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
