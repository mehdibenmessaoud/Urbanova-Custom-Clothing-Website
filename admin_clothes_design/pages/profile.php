<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/log.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$active = 'profile';
$pdo = (new Database())->getPdo();
$admin_id = $_SESSION['admin_id'];

// Fetch admin info
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? AND role = "admin"');
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();
if (!$admin) { header('Location: login.php'); exit; }

$success = $error = '';

// Update profile info
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    if (!$username || !$email) {
        $error = 'Username and email are required.';
    } else {
        $stmt = $pdo->prepare('UPDATE users SET username=?, email=?, first_name=?, last_name=? WHERE id=?');
        if ($stmt->execute([$username, $email, $first_name, $last_name, $admin_id])) {
            log_admin_action($admin_id, 'update', 'profile', $admin_id, 'Updated profile info');
            $success = 'Profile updated successfully!';
        } else {
            $error = 'Failed to update profile.';
        }
    }
}

// Change password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!$current || !$new || !$confirm) {
        $error = 'All password fields are required.';
    } elseif (!password_verify($current, $admin['password'])) {
        $error = 'Current password is incorrect.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } elseif (strlen($new) < 6) {
        $error = 'New password must be at least 6 characters.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET password=? WHERE id=?');
        if ($stmt->execute([$hash, $admin_id])) {
            log_admin_action($admin_id, 'update', 'profile', $admin_id, 'Changed password');
            $success = 'Password changed successfully!';
        } else {
            $error = 'Failed to change password.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4" style="max-width:600px;">
        <h1 class="mb-4">My Profile</h1>
        <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post" class="mb-4">
            <input type="hidden" name="update_profile" value="1">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($admin['username']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($admin['email']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">First Name</label>
                <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($admin['first_name']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Last Name</label>
                <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($admin['last_name']) ?>">
            </div>
            <button type="submit" class="btn btn-primary">Update Profile</button>
        </form>
        <h2 class="mb-3">Change Password</h2>
        <form method="post">
            <input type="hidden" name="change_password" value="1">
            <div class="mb-3">
                <label class="form-label">Current Password</label>
                <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-secondary">Change Password</button>
        </form>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
