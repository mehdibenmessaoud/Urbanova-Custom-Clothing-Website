<?php
require_once __DIR__ . '/../includes/auth.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: orders.php'); exit; }
$stmt = $pdo->prepare('SELECT orders.*, users.username FROM orders LEFT JOIN users ON orders.user_id = users.id WHERE orders.id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) { header('Location: orders.php'); exit; }
// Fetch order items
$item_stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$item_stmt->execute([$id]);
$items = $item_stmt->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <h1 class="mb-4">Order #<?= htmlspecialchars($order['order_number']) ?></h1>
        <div class="mb-3">
            <strong>User:</strong> <?= htmlspecialchars($order['username']) ?><br>
            <strong>Status:</strong> <?= htmlspecialchars($order['status']) ?><br>
            <strong>Payment:</strong> <?= htmlspecialchars($order['payment_status']) ?><br>
            <strong>Total:</strong> <?= number_format($order['total_amount'], 2) ?><br>
            <strong>Created:</strong> <?= htmlspecialchars($order['created_at']) ?><br>
        </div>
        <h4>Shipping Info</h4>
        <div class="mb-3">
            <strong>Name:</strong> <?= htmlspecialchars($order['shipping_name']) ?><br>
            <strong>Email:</strong> <?= htmlspecialchars($order['shipping_email']) ?><br>
            <strong>Phone:</strong> <?= htmlspecialchars($order['shipping_phone']) ?><br>
            <strong>Address:</strong> <?= nl2br(htmlspecialchars($order['shipping_address'])) ?><br>
        </div>
        <h4>Order Items</h4>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Product/Design</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Size</th>
                        <th>Color</th>
                        <th>Download Images</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= $item['id'] ?></td>
                        <td><?= htmlspecialchars($item['item_type']) ?></td>
                        <td><?= $item['product_id'] ? 'Product #'.$item['product_id'] : ($item['design_id'] ? 'Design #'.$item['design_id'] : '-') ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td><?= number_format($item['price'], 2) ?></td>
                        <td><?= htmlspecialchars($item['size']) ?></td>
                        <td><?= htmlspecialchars($item['color']) ?></td>
                        <td>
                        <?php if ($item['item_type'] === 'design' && $item['design_id']): ?>
                            <a href="download_design_images.php?design_id=<?= $item['design_id'] ?>" class="btn btn-sm btn-primary" target="_blank">
                                <i class="fas fa-download"></i> Download Images
                            </a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <a href="orders.php" class="btn btn-secondary">Back to Orders</a>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
