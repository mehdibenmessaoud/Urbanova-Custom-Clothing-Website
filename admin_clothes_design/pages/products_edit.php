<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../../includes/image_helper.php';

$auth = new AdminAuth();
$pdo = (new Database())->getPdo();
$cat_stmt = $pdo->query('SELECT id, name, slug FROM categories ORDER BY name');
$categories = $cat_stmt->fetchAll();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: products.php'); exit; }
$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { header('Location: products.php'); exit; }

// Get category slug for image display
$category_slug = getCategorySlug($pdo, $product['category_id']);
$folder_name = getCategoryFolder($category_slug);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = $_POST['category_id'] ?? null;
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? '';
    $sale_price = $_POST['sale_price'] ?? null;
    $stock = $_POST['stock'] ?? 0;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    if (!$category_id || !$name || !$slug || $price === '') {
        $error = 'Category, name, slug, and price are required.';
    } else {
        // Check if slug exists for other products
        $stmt = $pdo->prepare('SELECT id FROM products WHERE slug = ? AND id != ?');
        $stmt->execute([$slug, $id]);
        if ($stmt->fetch()) {
            $error = 'Slug already exists.';
    } else {
        $stmt = $pdo->prepare('UPDATE products SET category_id=?, name=?, slug=?, description=?, price=?, sale_price=?, stock=?, is_featured=? WHERE id=?');
        if ($stmt->execute([$category_id, $name, $slug, $description, $price, $sale_price, $stock, $is_featured, $id])) {
            require_once __DIR__ . '/../includes/log.php';
            log_admin_action($_SESSION['admin_id'], 'update', 'product', $id, 'Updated product: ' . $name);
            $_SESSION['flash_message'] = 'Product updated successfully!';
            $_SESSION['flash_type'] = 'success';
            header('Location: products.php?success=1');
            exit;
            } else {
                $error = 'Failed to update product.';
            }
        }
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <h1 class="mb-4">Edit Product</h1>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post" class="row g-3" enctype="multipart/form-data" autocomplete="off">
            <div class="col-md-6">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $product['category_id']==$cat['id']?'selected':'' ?>><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($product['name']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Slug</label>
                <input type="text" name="slug" class="form-control" value="<?= htmlspecialchars($product['slug']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Price</label>
                <input type="number" step="0.01" name="price" class="form-control" value="<?= htmlspecialchars($product['price']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Sale Price</label>
                <input type="number" step="0.01" name="sale_price" class="form-control" value="<?= htmlspecialchars($product['sale_price']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Stock</label>
                <input type="number" name="stock" class="form-control" value="<?= htmlspecialchars($product['stock']) ?>" required>
            </div>
            
            <!-- Color Management Section -->
            <div class="col-12">
                <div class="alert alert-info">
                    <h5 class="alert-heading">Color Management</h5>
                    <p class="mb-0">Product images are now managed through the color system. Each color can have its own front and back images.</p>
                    <hr>
                    <a href="product_colors.php?product_id=<?= $id ?>" class="btn btn-primary">
                        <i class="fas fa-palette"></i> Manage Colors
                    </a>
                </div>
            </div>
            
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control"><?= htmlspecialchars($product['description']) ?></textarea>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" <?= $product['is_featured'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_featured">Featured</label>
                </div>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Update Product</button>
                <a href="products.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
