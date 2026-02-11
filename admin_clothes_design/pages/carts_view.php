<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$user_id = (int)($_GET['user_id'] ?? 0);
if (!$user_id) { header('Location: carts.php'); exit; }
$user_stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch();
if (!$user) { header('Location: carts.php'); exit; }
$stmt = $pdo->prepare('SELECT * FROM cart WHERE user_id = ?');
$stmt->execute([$user_id]);
$items = $stmt->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <h1 class="mb-4">Cart for <?= htmlspecialchars($user['username']) ?></h1>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product ID</th>
                        <th>Quantity</th>
                        <th>Added</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= $item['id'] ?></td>
                        <td><?= $item['product_id'] ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td><?= $item['created_at'] ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$items): ?>
                    <tr><td colspan="4" class="text-center">No items in cart.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="carts.php" class="btn btn-secondary">Back to Carts</a>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
