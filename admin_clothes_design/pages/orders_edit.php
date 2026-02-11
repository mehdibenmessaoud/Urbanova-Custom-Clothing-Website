<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: orders.php'); exit; }
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) { header('Location: orders.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'] ?? '';
    $payment_status = $_POST['payment_status'] ?? '';
    if (!$status || !$payment_status) {
        $error = 'Status and payment status are required.';
    } else {
        $stmt = $pdo->prepare('UPDATE orders SET status=?, payment_status=? WHERE id=?');
        $stmt->execute([$status, $payment_status, $id]);
        $_SESSION['flash_message'] = 'Order updated successfully!';
        $_SESSION['flash_type'] = 'success';
        header('Location: orders.php');
        exit;
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <h1 class="mb-4">Edit Order</h1>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post" class="row g-3" autocomplete="off">
            <div class="col-md-6">
                <label class="form-label">Status</label>
                <select name="status" class="form-select" required>
                    <option value="pending" <?= $order['status']==='pending'?'selected':'' ?>>Pending</option>
                    <option value="processing" <?= $order['status']==='processing'?'selected':'' ?>>Processing</option>
                    <option value="shipped" <?= $order['status']==='shipped'?'selected':'' ?>>Shipped</option>
                    <option value="delivered" <?= $order['status']==='delivered'?'selected':'' ?>>Delivered</option>
                    <option value="cancelled" <?= $order['status']==='cancelled'?'selected':'' ?>>Cancelled</option>
                    <option value="refunded" <?= $order['status']==='refunded'?'selected':'' ?>>Refunded</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Payment Status</label>
                <select name="payment_status" class="form-select" required>
                    <option value="pending" <?= $order['payment_status']==='pending'?'selected':'' ?>>Pending</option>
                    <option value="paid" <?= $order['payment_status']==='paid'?'selected':'' ?>>Paid</option>
                    <option value="failed" <?= $order['payment_status']==='failed'?'selected':'' ?>>Failed</option>
                    <option value="refunded" <?= $order['payment_status']==='refunded'?'selected':'' ?>>Refunded</option>
                </select>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Update Order</button>
                <a href="orders.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
