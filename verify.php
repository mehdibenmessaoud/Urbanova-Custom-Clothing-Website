<?php
require_once 'config/config.php';
require_once 'includes/auth.php';

$auth = new Auth($pdo);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';
$success = '';
$show_form = true;

// Get pending user ID
$user_id = $_SESSION['pending_user_id'] ?? null;
if (!$user_id) {
    header('Location: login.php');
    exit;
}

// Handle form submission for verification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['code'])) {
        $code = trim($_POST['code']);
        if ($auth->verify_email_code($user_id, $code)) {
            unset($_SESSION['pending_user_id']);
            $_SESSION['success_message'] = "Your account has been verified. You can now login.";
            header('Location: login.php');
            exit;
        } else {
            $error = 'Invalid or expired verification code.';
        }
    }

    // Handle resend code
    if (isset($_POST['resend_code'])) {
        if ($auth->send_verification_email($user_id, $auth->get_user($user_id)['email'])) {
            $success = 'A new verification code has been sent to your email.';
        } else {
            $error = $auth->get_last_error() ?: 'Failed to resend verification code.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Email Verification - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .countdown {
            font-weight: bold;
        }
    </style>
</head>
<body>
<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-4 text-center">Verify Your Email</h1>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <?php if ($show_form): ?>
                        <form method="POST" action="<?= base_url('verify') ?>" class="needs-validation" novalidate>
                            <div class="mb-3">
                                <label for="code" class="form-label">Verification Code</label>
                                <input type="text" class="form-control" id="code" name="code" required>
                                <div class="invalid-feedback">Please enter the verification code sent to your email.</div>
                            </div>

                            <div class="mb-3 text-center countdown-box">
                                Code expires in <span id="countdown">60:00</span> minutes.
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success">Verify</button>
                            </div>
                        </form>

                        <form method="POST" action="<?= base_url('verify') ?>" class="text-center mt-3">
                            <input type="hidden" name="resend_code" value="1">
                            <button type="submit" class="btn btn-link">Resend Code</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
    // Countdown timer (60 minutes)
    let timeLeft = 3600;
    const countdownElem = document.getElementById("countdown");

    function updateCountdown() {
        let minutes = Math.floor(timeLeft / 60).toString().padStart(2, '0');
        let seconds = (timeLeft % 60).toString().padStart(2, '0');
        countdownElem.textContent = `${minutes}:${seconds}`;
        if (timeLeft > 0) {
            timeLeft--;
        }
    }

    setInterval(updateCountdown, 1000);
</script>
</body>
</html>
