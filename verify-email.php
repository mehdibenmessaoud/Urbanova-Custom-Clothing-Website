<?php
require_once 'config/config.php';
require_once 'includes/auth.php';

$auth = new Auth($pdo);
$error = '';
$success = '';

// Check if user is logged in
if (!$auth->is_logged_in()) {
    header('Location: login.php');
    exit;
}

$user = $auth->get_user($_SESSION['user_id']);

// If email is already verified, redirect to profile
if ($user['email_verified']) {
    header('Location: profile.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['code'] ?? '';
    
    try {
        if ($auth->verify_email_code($_SESSION['user_id'], $code)) {
            $success = 'Email verified successfully!';
            // Refresh user data
            $user = $auth->get_user($_SESSION['user_id']);
        } else {
            $error = 'Invalid or expired verification code';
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
    <title>Verify Email - <?php echo SITE_NAME; ?></title>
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
                        <h2 class="card-title text-center mb-4">Verify Your Email</h2>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <?php echo htmlspecialchars($success); ?>
                                <div class="mt-3">
                                    <a href="<?= base_url('profile') ?>" class="btn btn-primary">Go to Profile</a>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="text-center mb-4">
                                We've sent a verification code to <?php echo htmlspecialchars($user['email']); ?><br>
                                Please enter the code below to verify your email address.
                            </p>
                            
                            <form method="POST" action="<?= base_url('verify-email') ?>" class="needs-validation" novalidate>
                                <div class="mb-3">
                                    <label for="code" class="form-label">Verification Code</label>
                                    <input type="text" class="form-control" id="code" name="code" required 
                                           pattern="[0-9]{6}" maxlength="6" placeholder="Enter 6-digit code">
                                    <div class="invalid-feedback">Please enter the 6-digit verification code.</div>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">Verify Email</button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="resendCode()">
                                        Resend Code
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function resendCode() {
        fetch('resend-verification.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('A new verification code has been sent to your email.');
            } else {
                alert('Failed to send verification code. Please try again.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
        });
    }
    </script>
</body>
</html> 
