<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: users.php'); exit; }
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) { header('Location: users.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $role = $_POST['role'] ?? 'user';
    if (!$username || !$email) {
        $error = 'Username and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } else {
        $stmt = $pdo->prepare('UPDATE users SET username=?, email=?, first_name=?, last_name=?, role=? WHERE id=?');
        if ($stmt->execute([$username, $email, $first_name, $last_name, $role, $id])) {
            require_once __DIR__ . '/../includes/log.php';
            log_admin_action($_SESSION['admin_id'], 'update', 'user', $id, 'Updated user: ' . $username);
            $_SESSION['flash_message'] = 'User updated successfully!';
            $_SESSION['flash_type'] = 'success';
            header('Location: users.php?success=1');
            exit;
        }
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <h1 class="mb-4">Edit User</h1>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post" class="row g-3" autocomplete="off">
            <div class="col-md-6">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">First Name</label>
                <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($user['first_name']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Last Name</label>
                <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($user['last_name']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option value="user" <?= $user['role']==='user'?'selected':'' ?>>User</option>
                    <option value="admin" <?= $user['role']==='admin'?'selected':'' ?>>Admin</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label><br>
                <?php if ($user['banned'] ?? 0): ?>
                    <span class="badge bg-danger">Banned</span>
                    <a href="users_ban.php?id=<?= $user['id'] ?>&action=unban" class="btn btn-sm btn-outline-success ms-2" onclick="return confirm('Unban this user?');">Unban</a>
                <?php else: ?>
                    <span class="badge bg-success">Active</span>
                    <a href="users_ban.php?id=<?= $user['id'] ?>&action=ban" class="btn btn-sm btn-outline-warning ms-2" onclick="return confirm('Ban this user?');">Ban</a>
                <?php endif; ?>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Update User</button>
                <a href="users.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
