<?php
require_once 'config/config.php';
require_once 'config/db.php';
require_once 'includes/auth.php';
include 'includes/header.php';

$auth = new Auth($pdo);

// Check if user is logged in
if (!$auth->is_logged_in()) {
    $_SESSION['redirect_after_login'] = 'profile.php';
    header('Location: login.php');
    exit;
}

$user = $auth->get_user($_SESSION['user_id']);
$error = '';
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $data = [
            'username' => $_POST['username'] ?? '',
            'email' => $_POST['email'] ?? ''
        ];
        
        try {
            if ($auth->update_user($_SESSION['user_id'], $data)) {
                $success = 'Profile updated successfully';
                $user = $auth->get_user($_SESSION['user_id']); // Refresh user data
            } else {
                $error = 'No changes were made';
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
    
    // Handle password change
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        try {
            if ($new_password !== $confirm_password) {
                $error = 'New passwords do not match';
            } else {
                if ($auth->change_password($_SESSION['user_id'], $current_password, $new_password)) {
                    $success = 'Password changed successfully';
                } else {
                    $error = 'Failed to change password';
                }
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}
?>

<div class="container py-5">
    <div class="row">
        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="card-title">Account Information</h5>
                    <p class="card-text">
                        <strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?><br>
                        <strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?><br>
                        <strong>Member since:</strong> <?php echo date('F j, Y', strtotime($user['created_at'])); ?>
                    </p>
                </div>
            </div>
            
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Quick Links</h5>
                    <ul class="list-unstyled mb-0">
                        <li><a href="<?= BASE_URL ?>/orders" class="text-decoration-none"><i class="bi bi-bag me-2"></i>My Orders</a></li>
                        <li><a href="<?= BASE_URL ?>/favorites" class="text-decoration-none"><i class="bi bi-heart me-2"></i>My Favorites</a></li>
                        <li><a href="<?= BASE_URL ?>/reviews" class="text-decoration-none"><i class="bi bi-star me-2"></i>My Reviews</a></li>
                        <li><a href="<?= BASE_URL ?>/my-reports" class="text-decoration-none"><i class="bi bi-flag me-2"></i>My Reports</a></li>
                    </ul>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="card-title">Update Profile</h5>
                    <form method="POST" action="<?= base_url('profile') ?>" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                            <div class="invalid-feedback">Please choose a username</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            <div class="invalid-feedback">Please enter a valid email address</div>
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                    </form>
                </div>
            </div>
            
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Change Password</h5>
                    <form method="POST" action="<?= base_url('profile') ?>" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                            <div class="invalid-feedback">Please enter your current password</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                            <div class="invalid-feedback">Please enter a new password</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            <div class="invalid-feedback">Please confirm your new password</div>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
    // Form validation
    (function() {
        'use strict';
        var forms = document.querySelectorAll('.needs-validation');
        Array.prototype.slice.call(forms).forEach(function(form) {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    })();
</script> 
