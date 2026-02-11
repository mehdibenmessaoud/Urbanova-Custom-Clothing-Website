<?php
require_once 'config/config.php';
require_once 'includes/auth.php';

require_login();

function redirect_with_error($location, $message) {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = 'danger';
    header("Location: $location");
    exit;
}

$user_id = $_SESSION['user_id'];
$design_id = $_POST['design_id'] ?? null;
$action = $_POST['action'] ?? null;

if (!$design_id || !$action) {
    redirect_with_error('my-designs.php', 'Invalid request.');
}

$stmt = $pdo->prepare("SELECT * FROM designs WHERE id = ? AND user_id = ?");
$stmt->execute([$design_id, $user_id]);
$design = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$design) {
    redirect_with_error('my-designs.php', 'Design not found or you do not have permission to access it.');
}

switch ($action) {
    case 'load':
        $_SESSION['loaded_design'] = $design;
        header("Location: design-studio.php?load=1&design_id=" . $design_id);
        exit;

    case 'delete':
        require_once 'includes/functions.php';
        delete_design_files($design);
        $pdo->prepare("DELETE FROM designs WHERE id = ? AND user_id = ?")->execute([$design_id, $user_id]);
        $_SESSION['flash_message'] = 'Design deleted successfully.';
        $_SESSION['flash_type'] = 'success';
        header("Location: my-designs.php");
        exit;

    case 'cart':
        $price = $design['price'] ?? 20.00; // Default price if not set
        $pdo->prepare("INSERT INTO cart (user_id, design_id, quantity, price) VALUES (?, ?, 1, ?)")
            ->execute([$user_id, $design_id, $price]);
        $_SESSION['flash_message'] = 'Design added to cart.';
        $_SESSION['flash_type'] = 'success';
        header("Location: cart.php");
        exit;
}

redirect_with_error('my-designs.php', 'Unknown action.');
