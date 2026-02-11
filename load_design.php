<?php
require_once 'config.php';
require_once 'includes/auth.php';

require_login();

session_start();

$design_id = $_POST['design_id'];
$action = $_POST['action'];

if ($action === 'load') {
    $stmt = $pdo->prepare("SELECT * FROM designs WHERE id = ? AND user_id = ?");
    $stmt->execute([$design_id, $_SESSION['user_id']]);
    $design = $stmt->fetch();

    $_SESSION['loaded_design'] = $design; // Pass to design page
    header("Location: " . BASE_URL . "design.php?load=1");
    exit;

} elseif ($action === 'delete') {
    $pdo->prepare("DELETE FROM designs WHERE id = ? AND user_id = ?")->execute([$design_id, $_SESSION['user_id']]);
    header("Location: " . BASE_URL . "my_designs.php");

} elseif ($action === 'cart') {
    $stmt = $pdo->prepare("SELECT * FROM designs WHERE id = ? AND user_id = ?");
    $stmt->execute([$design_id, $_SESSION['user_id']]);
    $design = $stmt->fetch();

    $price = $design['price'] ?? 20.00; // Default price if not set
    $stmt = $pdo->prepare("INSERT INTO cart (user_id, design_id, quantity, price) VALUES (?, ?, 1, ?)");
    $stmt->execute([$_SESSION['user_id'], $design_id, $price]);

    header("Location: " . BASE_URL . "cart.php");
}
