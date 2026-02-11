<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$active = 'users';
include __DIR__ . '/../includes/header.php';

// Pagination and search
$pdo = (new Database())->getPdo();
$search = trim($_GET['search'] ?? '');
$role = $_GET['role'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

$where = '1';
$params = [];
if ($search) {
    $where .= ' AND (username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)';
    $params = array_merge($params, array_fill(0, 4, "%$search%"));
}
if ($role && in_array($role, ['admin', 'user'])) {
    $where .= ' AND role = ?';
    $params[] = $role;
}
$total = $pdo->prepare("SELECT COUNT(*) FROM users WHERE $where");
$total->execute($params);
$total_users = $total->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM users WHERE $where ORDER BY created_at DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$users = $stmt->fetchAll();
$total_pages = ceil($total_users / $per_page);
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">Users Management</h1>
            <a href="users_add.php" class="btn btn-primary">Add User</a>
        </div>
        <form class="row g-3 mb-3" method="get">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" placeholder="Search users..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="role">
                    <option value="">All Roles</option>
                    <option value="admin" <?= $role==='admin'?'selected':'' ?>>Admin</option>
                    <option value="user" <?= $role==='user'?'selected':'' ?>>User</option>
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
                        <th>Username</th>
                        <th>Email</th>
                        <th>Name</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= $user['id'] ?></td>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><?= htmlspecialchars(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?></td>
                        <td><span class="badge bg-<?= $user['role']==='admin'?'primary':'secondary' ?>"><?= htmlspecialchars($user['role']) ?></span></td>
                        <td>
                            <?php if ($user['banned'] ?? 0): ?>
                                <span class="badge bg-danger">Banned</span>
                            <?php else: ?>
                                <span class="badge bg-success">Active</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date('Y-m-d', strtotime($user['created_at'])) ?></td>
                        <td>
                            <a href="users_edit.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <a href="users_delete.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this user?');">Delete</a>
                            <?php if (($user['banned'] ?? 0) == 0): ?>
                                <a href="users_ban.php?id=<?= $user['id'] ?>&action=ban" class="btn btn-sm btn-outline-warning" onclick="return confirm('Are you sure you want to ban this user?');">Ban</a>
                            <?php else: ?>
                                <a href="users_ban.php?id=<?= $user['id'] ?>&action=unban" class="btn btn-sm btn-outline-success" onclick="return confirm('Are you sure you want to unban this user?');">Unban</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$users): ?>
                    <tr><td colspan="7" class="text-center">No users found.</td></tr>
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
