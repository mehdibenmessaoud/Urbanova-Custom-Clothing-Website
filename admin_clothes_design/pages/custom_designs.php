<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$active = 'custom_designs';
include __DIR__ . '/../includes/header.php';

$pdo = (new Database())->getPdo();
$search = trim($_GET['search'] ?? '');
$user_id = $_GET['user_id'] ?? '';
$user_search = trim($_GET['user_search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Remove: $user_stmt = $pdo->query('SELECT id, username FROM users ORDER BY username');
// Remove: $users = $user_stmt->fetchAll();

$where = '1';
$params = [];
if ($search) {
    $where .= ' AND (custom_designs.name LIKE ? OR custom_designs.design_data LIKE ? OR users.username LIKE ? OR users.email LIKE ?)';
    $params = array_merge($params, array_fill(0, 4, "%$search%"));
}
if ($user_id) {
    $where .= ' AND custom_designs.user_id = ?';
    $params[] = $user_id;
}
$total = $pdo->prepare("SELECT COUNT(*) FROM custom_designs LEFT JOIN users ON custom_designs.user_id = users.id WHERE $where");
$total->execute($params);
$total_custom = $total->fetchColumn();

$stmt = $pdo->prepare("SELECT custom_designs.*, users.username FROM custom_designs LEFT JOIN users ON custom_designs.user_id = users.id WHERE $where ORDER BY custom_designs.created_at DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$custom_designs = $stmt->fetchAll();
$total_pages = ceil($total_custom / $per_page);
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">Custom Designs Management</h1>
            <a href="#" class="btn btn-primary disabled">Add Custom Design</a>
        </div>
        <form class="row g-3 mb-3" method="get" id="filterForm">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" placeholder="Search custom designs..." value="<?= htmlspecialchars($search) ?>">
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
                        <th>User</th>
                        <th>Name</th>
                        <th>Preview</th>
                        <th>Created</th>
                        <th>Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($custom_designs as $cd): ?>
                    <tr>
                        <td><?= $cd['id'] ?></td>
                        <td><?= htmlspecialchars($cd['username']) ?></td>
                        <td><?= htmlspecialchars($cd['name']) ?></td>
                        <td><?php if ($cd['preview_image']): ?><img src="/uploads/designs/<?= htmlspecialchars($cd['preview_image']) ?>" alt="Preview" style="max-width:60px;max-height:60px;"/><?php else: ?>-<?php endif; ?></td>
                        <td><?= date('Y-m-d', strtotime($cd['created_at'])) ?></td>
                        <td><?= date('Y-m-d', strtotime($cd['updated_at'])) ?></td>
                        <td>
                            <a href="custom_designs_edit.php?id=<?= $cd['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <a href="custom_designs_delete.php?id=<?= $cd['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this custom design?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$custom_designs): ?>
                    <tr><td colspan="7" class="text-center">No custom designs found.</td></tr>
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
