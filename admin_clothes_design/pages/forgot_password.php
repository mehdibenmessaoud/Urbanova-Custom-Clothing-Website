<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/email.php';
// requireAdmin();
$pdo = (new Database())->getPdo();
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!$email) {
        $error = 'Please enter your email.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND role = "admin"');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        if ($admin) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', time() + 3600);
            $pdo->prepare('INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)')->execute([$admin['id'], $token, $expires]);
            $reset_link = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/reset_password.php?token=' . $token;
            send_admin_reset_email($email, $reset_link);
            $success = 'If your email is found, a reset link will be sent.';
        } else {
            $success = 'If your email is found, a reset link will be sent.';
        }
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="container py-5" style="max-width:400px;">
    <h1 class="mb-4">Admin Password Reset</h1>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Send Reset Link</button>
    </form>
    <div class="mt-3 text-center">
        <a href="pages/login.php">Back to Login</a>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
