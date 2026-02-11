<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/log.php';
$pdo = (new Database())->getPdo();
$success = $error = '';
$token = $_GET['token'] ?? '';
if (!$token) { $error = 'Invalid or expired reset link.'; }
else {
    $stmt = $pdo->prepare('SELECT * FROM password_resets WHERE token=? AND expires_at > NOW() AND used=0');
    $stmt->execute([$token]);
    $reset = $stmt->fetch();
    if (!$reset) { $error = 'Invalid or expired reset link.'; }
    else {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $new = $_POST['new_password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';
            if (!$new || !$confirm) $error = 'All fields required.';
            elseif ($new !== $confirm) $error = 'Passwords do not match.';
            elseif (strlen($new) < 6) $error = 'Password must be at least 6 characters.';
            else {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([$hash, $reset['user_id']]);
                $pdo->prepare('UPDATE password_resets SET used=1 WHERE id=?')->execute([$reset['id']]);
                log_admin_action($reset['user_id'], 'update', 'profile', $reset['user_id'], 'Reset password via email link');
                $success = 'Password reset! You may now <a href="pages/login.php">login</a>.';
            }
        }
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="container py-5" style="max-width:400px;">
    <h1 class="mb-4">Set New Password</h1>
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if (!$success && !$error): ?>
    <form method="post">
        <div class="mb-3">
            <label class="form-label">New Password</label>
            <input type="password" name="new_password" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Reset Password</button>
    </form>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
