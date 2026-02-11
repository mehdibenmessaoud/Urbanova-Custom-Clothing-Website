<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../../includes/url_helpers.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: designs.php'); exit; }
$stmt = $pdo->prepare('SELECT * FROM designs WHERE id = ?');
$stmt->execute([$id]);
$design = $stmt->fetch();
if (!$design) { header('Location: designs.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $product_type = $_POST['product_type'] ?? '';
    $color = trim($_POST['color'] ?? '');
    $size = trim($_POST['size'] ?? '');
    $price = $_POST['price'] ?? 0.00;
    $is_public = isset($_POST['is_public']) ? 1 : 0;
    if (!$name || !$product_type || !$color || !$size) {
        $error = 'Name, product type, color, and size are required.';
    } else {
        $slug = generate_slug($name);
        $slug = ensure_unique_slug('designs', $slug, $id);
        $stmt = $pdo->prepare('UPDATE designs SET name=?, slug=?, product_type=?, color=?, size=?, price=?, is_public=? WHERE id=?');
        $stmt->execute([$name, $slug, $product_type, $color, $size, $price, $is_public, $id]);
        $_SESSION['flash_message'] = 'Design updated successfully!';
        $_SESSION['flash_type'] = 'success';
        header('Location: designs.php');
        exit;
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <h1 class="mb-4">Edit Design</h1>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post" class="row g-3" autocomplete="off">
            <div class="col-md-6">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($design['name']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Product Type</label>
                <select name="product_type" class="form-select" required>
                    <option value="tshirt" <?= $design['product_type']==='tshirt'?'selected':'' ?>>T-Shirt</option>
                    <option value="hoodie" <?= $design['product_type']==='hoodie'?'selected':'' ?>>Hoodie</option>
                    <option value="cap" <?= $design['product_type']==='cap'?'selected':'' ?>>Cap</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Color</label>
                <input type="text" name="color" class="form-control" value="<?= htmlspecialchars($design['color']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Size</label>
                <input type="text" name="size" class="form-control" value="<?= htmlspecialchars($design['size']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Price</label>
                <input type="number" step="0.01" name="price" class="form-control" value="<?= htmlspecialchars($design['price']) ?>">
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_public" id="is_public" <?= $design['is_public'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_public">Public</label>
                </div>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Update Design</button>
                <a href="designs.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
