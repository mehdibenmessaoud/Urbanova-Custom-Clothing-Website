<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
// $auth->requireAdmin();
$active = 'categories';
include __DIR__ . '/../includes/header.php';

$pdo = (new Database())->getPdo();
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

$where = '1';
$params = [];
if ($search) {
    $where .= ' AND (name LIKE ? OR slug LIKE ? OR description LIKE ?)';
    $params = array_merge($params, array_fill(0, 3, "%$search%"));
}
$total = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE $where");
$total->execute($params);
$total_categories = $total->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM categories WHERE $where ORDER BY created_at DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$categories = $stmt->fetchAll();
$total_pages = ceil($total_categories / $per_page);
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">Categories Management</h1>
            <a href="categories_add.php" class="btn btn-primary">Add Category</a>
        </div>
        <form class="row g-3 mb-3" method="get">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" placeholder="Search categories..." value="<?= htmlspecialchars($search) ?>">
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
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Description</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><?= $cat['id'] ?></td>
                        <td><?= htmlspecialchars($cat['name']) ?></td>
                        <td><?= htmlspecialchars($cat['slug']) ?></td>
                        <td><?= htmlspecialchars($cat['description']) ?></td>
                        <td><?= date('Y-m-d', strtotime($cat['created_at'])) ?></td>
                        <td>
                            <a href="categories_edit.php?id=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <a href="categories_delete.php?id=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this category?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$categories): ?>
                    <tr><td colspan="6" class="text-center">No categories found.</td></tr>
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
