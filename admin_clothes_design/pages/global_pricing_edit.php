<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';
$pdo = (new Database())->getPdo();

// Fetch current global pricing (assume only one row)
$pricing = $pdo->query('SELECT id, base_design_price, per_image_price, per_side_price FROM global_design_pricing LIMIT 1')->fetch(PDO::FETCH_ASSOC);

$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $base = isset($_POST['base_design_price']) ? floatval($_POST['base_design_price']) : 0;
    $per_image = isset($_POST['per_image_price']) ? floatval($_POST['per_image_price']) : 0;
    $per_side = isset($_POST['per_side_price']) ? floatval($_POST['per_side_price']) : 0;
    if ($base >= 0 && $per_image >= 0 && $per_side >= 0) {
        $stmt = $pdo->prepare('UPDATE global_design_pricing SET base_design_price = ?, per_image_price = ?, per_side_price = ? WHERE id = ?');
        $stmt->execute([$base, $per_image, $per_side, $pricing['id']]);
        $success = true;
        // Refresh values
        $pricing = $pdo->query('SELECT id, base_design_price, per_image_price, per_side_price FROM global_design_pricing LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    } else {
        $error = 'All values must be non-negative.';
    }
}
?>
<div class="container py-4">
    <h1 class="mb-4">Edit Global Design Pricing</h1>
    <a href="pricing.php" class="btn btn-secondary mb-3">&larr; Back to Pricing Management</a>
    <?php if ($success): ?>
        <div class="alert alert-success">Pricing updated successfully.</div>
    <?php elseif ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post" class="card p-4" style="max-width: 500px;">
        <div class="mb-3">
            <label for="base_design_price" class="form-label">Base Design Price (TND)</label>
            <input type="number" step="0.01" min="0" class="form-control" id="base_design_price" name="base_design_price" value="<?= htmlspecialchars($pricing['base_design_price']) ?>" required>
        </div>
        <div class="mb-3">
            <label for="per_image_price" class="form-label">Per Image Price (TND)</label>
            <input type="number" step="0.01" min="0" class="form-control" id="per_image_price" name="per_image_price" value="<?= htmlspecialchars($pricing['per_image_price']) ?>" required>
        </div>
        <div class="mb-3">
            <label for="per_side_price" class="form-label">Per Side Price (TND)</label>
            <input type="number" step="0.01" min="0" class="form-control" id="per_side_price" name="per_side_price" value="<?= htmlspecialchars($pricing['per_side_price']) ?>" required>
        </div>
        <button type="submit" class="btn btn-primary">Update Pricing</button>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?> 