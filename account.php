<?php
require_once 'config/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth($pdo);

// Redirect if not logged in
if (!$auth->is_logged_in()) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$user = $auth->get_user();
$user_id = $user['id'];

$info_msg = '';
$pass_msg = '';

// Handle account info update
if (isset($_POST['update_info'])) {
    $new_username = trim($_POST['username']);
    $new_email = trim($_POST['email']);

    $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
    if ($stmt->execute([$new_username, $new_email, $user_id])) {
        $info_msg = "Account information updated.";
        $user = $auth->get_user(true); // Refresh user data
    } else {
        $info_msg = "Failed to update account info.";
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        $pass_msg = "New passwords do not match.";
    } elseif (!$auth->verify_password($user['id'], $current_password)) {
        $pass_msg = "Current password is incorrect.";
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($stmt->execute([$hashed, $user_id])) {
            $pass_msg = "Password changed successfully.";
        } else {
            $pass_msg = "Failed to change password.";
        }
    }
}

// Fetch transaction history
$history = [];
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$history = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Account - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include 'includes/header.php'; ?>
<div class="container py-5">
    <h2 class="mb-4">My Account</h2>

    <!-- Update Info Section -->
    <div class="card mb-4">
        <div class="card-header">Update Info</div>
        <div class="card-body">
            <?php if ($info_msg): ?>
                <div class="alert alert-info"><?php echo htmlspecialchars($info_msg); ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="update_info" value="1">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" name="username" id="username" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Update Info</button>
            </form>
        </div>
    </div>

    <!-- Change Password Section -->
    <div class="card mb-4">
        <div class="card-header">Change Password</div>
        <div class="card-body">
            <?php if ($pass_msg): ?>
                <div class="alert alert-warning"><?php echo htmlspecialchars($pass_msg); ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="change_password" value="1">
                <div class="mb-3">
                    <label for="current_password" class="form-label">Current Password</label>
                    <input type="password" name="current_password" id="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label">New Password</label>
                    <input type="password" name="new_password" id="new_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-warning">Change Password</button>
            </form>
        </div>
    </div>

    <!-- Transaction History -->
    <div class="card">
        <div class="card-header">Transaction History</div>
        <div class="card-body">
            <?php if (empty($history)): ?>
                <p>No transactions yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Payment Method</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $txn): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($txn['created_at']); ?></td>
                                    <td><?php echo htmlspecialchars($txn['amount']); ?> DH</td>
                                    <td><?php echo htmlspecialchars($txn['payment_method']); ?></td>
                                    <td><?php echo htmlspecialchars($txn['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
</body>
</html>
