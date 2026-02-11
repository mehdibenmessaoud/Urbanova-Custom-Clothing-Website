<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../../includes/color_helper.php';

$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();

$product_id = (int)($_GET['product_id'] ?? 0);
if (!$product_id) { 
    header('Location: products.php'); 
    exit; 
}

// Get product info
$stmt = $pdo->prepare('SELECT p.*, c.slug as category_slug FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?');
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) { 
    header('Location: products.php'); 
    exit; 
}

// Debug: Check if product_colors table exists
try {
    $table_check = $pdo->query("SHOW TABLES LIKE 'product_colors'");
    $table_exists = $table_check->rowCount() > 0;
} catch (Exception $e) {
    $table_exists = false;
}

// Debug: Get product colors directly
$colors = [];
if ($table_exists) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM product_colors WHERE product_id = ? AND is_active = 1 ORDER BY sort_order, color_name');
        $stmt->execute([$product_id]);
        $colors = $stmt->fetchAll();
    } catch (Exception $e) {
        $colors = [];
    }
}

$predefined_colors = getPredefinedColors();

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="mb-0">Product Colors (Debug)</h1>
                <p class="text-muted mb-0">Managing colors for: <strong><?= htmlspecialchars($product['name']) ?></strong></p>
            </div>
            <div>
                <a href="products.php" class="btn btn-secondary">Back to Products</a>
            </div>
        </div>
        
        <!-- Debug Information -->
        <div class="alert alert-info">
            <h5>Debug Information</h5>
            <p><strong>Product ID:</strong> <?= $product_id ?></p>
            <p><strong>Product Name:</strong> <?= htmlspecialchars($product['name']) ?></p>
            <p><strong>Category Slug:</strong> <?= htmlspecialchars($product['category_slug']) ?></p>
            <p><strong>Product Colors Table Exists:</strong> <?= $table_exists ? 'Yes' : 'No' ?></p>
            <p><strong>Number of Colors Found:</strong> <?= count($colors) ?></p>
        </div>
        
        <!-- Colors List -->
        <div class="row">
            <?php if ($table_exists && !empty($colors)): ?>
                <?php foreach ($colors as $color): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5 class="card-title mb-1"><?= htmlspecialchars($color['color_name']) ?></h5>
                                        <?php if ($color['color_code']): ?>
                                            <div class="d-flex align-items-center">
                                                <div class="color-preview me-2" style="width: 20px; height: 20px; background-color: <?= htmlspecialchars($color['color_code']) ?>; border: 1px solid #ddd; border-radius: 3px;"></div>
                                                <small class="text-muted"><?= htmlspecialchars($color['color_code']) ?></small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Color Images -->
                                <div class="row">
                                    <?php if ($color['front_image']): ?>
                                        <div class="col-6">
                                            <label class="form-label small">Front Image</label>
                                            <img src="../../assets/images/<?= getCategoryFolder($product['category_slug']) ?>/<?= htmlspecialchars($color['front_image']) ?>" 
                                                 class="img-thumbnail" style="max-width: 100px; max-height: 100px;" 
                                                 alt="Front Image"
                                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                            <div class="alert alert-warning small" style="display: none;">Image not found</div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($color['back_image']): ?>
                                        <div class="col-6">
                                            <label class="form-label small">Back Image</label>
                                            <img src="../../assets/images/<?= getCategoryFolder($product['category_slug']) ?>/<?= htmlspecialchars($color['back_image']) ?>" 
                                                 class="img-thumbnail" style="max-width: 100px; max-height: 100px;" 
                                                 alt="Back Image"
                                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                            <div class="alert alert-warning small" style="display: none;">Image not found</div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if (!$color['front_image'] && !$color['back_image']): ?>
                                    <div class="alert alert-info small mt-2">No images uploaded for this color</div>
                                <?php endif; ?>
                                
                                <!-- Debug: Show raw color data -->
                                <div class="mt-2">
                                    <small class="text-muted">
                                        <strong>Color ID:</strong> <?= $color['id'] ?><br>
                                        <strong>Front Image:</strong> <?= $color['front_image'] ?: 'None' ?><br>
                                        <strong>Back Image:</strong> <?= $color['back_image'] ?: 'None' ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-warning">
                        <?php if (!$table_exists): ?>
                            <strong>Database Issue:</strong> The product_colors table does not exist. Please run the database migration first.
                        <?php else: ?>
                            No colors have been added to this product yet.
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?> 