<?php
require_once 'config/config.php';
require_once 'includes/auth.php';

$auth = new Auth($pdo);

$email = $_SESSION['pending_user_email'] ?? null;

if ($email) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $auth->send_verification_email($user['id'], $email);
        $_SESSION['resend_success'] = "A new verification code was sent to your email.";
    }
}

header('Location: verify.php');
exit;
