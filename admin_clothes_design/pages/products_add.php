<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../../includes/image_helper.php';

$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$cat_stmt = $pdo->query('SELECT id, name, slug FROM categories ORDER BY name');
$categories = $cat_stmt->fetchAll();
$error = '';
$success_message = '';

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
        $stmt = $pdo->prepare('SELECT id FROM products WHERE slug = ?');
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            $error = 'Slug already exists.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (category_id, name, slug, description, price, sale_price, stock, is_featured, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
            if ($stmt->execute([$category_id, $name, $slug, $description, $price, $sale_price, $stock, $is_featured])) {
                require_once __DIR__ . '/../includes/log.php';
                log_admin_action($_SESSION['admin_id'], 'create', 'product', $pdo->lastInsertId(), 'Created product: ' . $name);
                $_SESSION['flash_message'] = 'Product added successfully!';
                $_SESSION['flash_type'] = 'success';
                header('Location: products.php?success=1');
                exit;
            } else {
                $error = 'Failed to add product.';
            }
        }
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <h1 class="mb-4">Add Product</h1>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post" class="row g-3" enctype="multipart/form-data" autocomplete="off">
            <div class="col-md-6">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Slug</label>
                <input type="text" name="slug" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Price</label>
                <input type="number" step="0.01" name="price" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Sale Price</label>
                <input type="number" step="0.01" name="sale_price" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label">Stock</label>
                <input type="number" name="stock" class="form-control" required>
            </div>
            
            <!-- Color Management Section -->
            <div class="col-12">
                <div class="alert alert-info">
                    <h5 class="alert-heading">Color Management</h5>
                    <p class="mb-0">After creating this product, you can add colors and their associated images through the color management system.</p>
                    <hr>
                    <small class="text-muted">Images will be named using the format: <code>product-slug_color_side.ext</code> (e.g., <code>classic-t-shirt_black_front.png</code>)</small>
                </div>
            </div>
            
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control"></textarea>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured">
                    <label class="form-check-label" for="is_featured">Featured</label>
                </div>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Add Product</button>
                <a href="products.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
