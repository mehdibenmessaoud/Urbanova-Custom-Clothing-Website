<?php
require_once 'config/config.php';
require_once 'includes/auth.php';

$auth = new Auth($pdo);
$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$valid_token = false;

if (empty($token)) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

try {
    $valid_token = $auth->verify_reset_token($token);
} catch (Exception $e) {
    $error = $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    try {
        if ($password !== $confirm_password) {
            $error = 'Passwords do not match';
        } else {
            if ($auth->reset_password($token, $password)) {
                $success = 'Password has been reset successfully. You can now login with your new password.';
            } else {
                $error = 'Failed to reset password. Please try again.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="card-title text-center mb-4">Reset Password</h2>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <?php echo htmlspecialchars($success); ?>
                                <div class="mt-3">
                                    <a href="<?= base_url('login') ?>" class="btn btn-primary">Go to Login</a>
                                </div>
                            </div>
                        <?php elseif ($valid_token): ?>
                            <form method="POST" action="<?= base_url('reset-password?token=' . htmlspecialchars($token)) ?>" class="needs-validation" novalidate>
                                <div class="mb-3">
                                    <label for="password" class="form-label">New Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <div class="invalid-feedback">Please enter a new password.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    <div class="invalid-feedback">Please confirm your new password.</div>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">Reset Password</button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-danger">
                                Invalid or expired reset token. Please request a new password reset link.
                                <div class="mt-3">
                                    <a href="<?= base_url('forgot-password') ?>" class="btn btn-primary">Request New Link</a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
