<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
$active = 'carts';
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

// If no carts table, show cart items per user (use 'cart' table)
$where = '1';
$params = [];
if ($search) {
    $where .= ' AND (users.username LIKE ? OR users.email LIKE ?)';
    $params = array_merge($params, array_fill(0, 2, "%$search%"));
}
if ($user_id) {
    $where .= ' AND users.id = ?';
    $params[] = $user_id;
}
// Count unique users with cart items
$total = $pdo->prepare("SELECT COUNT(DISTINCT user_id) FROM cart LEFT JOIN users ON cart.user_id = users.id WHERE $where");
$total->execute($params);
$total_carts = $total->fetchColumn();

// Fetch cart users and item count
$stmt = $pdo->prepare("SELECT users.id, users.username, users.email, COUNT(cart.id) AS item_count, MAX(cart.created_at) AS last_updated FROM cart LEFT JOIN users ON cart.user_id = users.id WHERE $where GROUP BY users.id, users.username, users.email ORDER BY last_updated DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$carts = $stmt->fetchAll();
$total_pages = ceil($total_carts / $per_page);
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">Carts Management</h1>
        </div>
        <form class="row g-3 mb-3" method="get" id="filterForm">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" placeholder="Search users..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-secondary w-100" type="submit">Filter</button>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>User ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Items in Cart</th>
                        <th>Last Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($carts as $cart): ?>
                    <tr>
                        <td><?= $cart['id'] ?></td>
                        <td><?= htmlspecialchars($cart['username']) ?></td>
                        <td><?= htmlspecialchars($cart['email']) ?></td>
                        <td><?= $cart['item_count'] ?></td>
                        <td><?= $cart['last_updated'] ? date('Y-m-d H:i', strtotime($cart['last_updated'])) : '-' ?></td>
                        <td>
                            <a href="carts_view.php?user_id=<?= $cart['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
                            <a href="carts_delete.php?user_id=<?= $cart['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to clear this user\'s cart?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$carts): ?>
                    <tr><td colspan="6" class="text-center">No carts found.</td></tr>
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
