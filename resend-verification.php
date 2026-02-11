<?php
require_once 'config/config.php';
require_once 'includes/auth.php';

header('Content-Type: application/json');

$auth = new Auth($pdo);
$response = ['success' => false];

// Check if user is logged in
if (!$auth->is_logged_in()) {
    $response['error'] = 'Not logged in';
    echo json_encode($response);
    exit;
}

$user = $auth->get_user($_SESSION['user_id']);

// If email is already verified, no need to resend
if ($user['email_verified']) {
    $response['error'] = 'Email already verified';
    echo json_encode($response);
    exit;
}

try {
    if ($auth->send_verification_email($_SESSION['user_id'], $user['email'])) {
        $response['success'] = true;
    } else {
        $response['error'] = $auth->get_last_error() ?: 'Failed to send verification email';
    }
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response); 
