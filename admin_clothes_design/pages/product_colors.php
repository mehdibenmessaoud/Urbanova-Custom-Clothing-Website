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

$error = '';
$success_message = '';

// Check if product_colors table exists
try {
    $table_check = $pdo->query("SHOW TABLES LIKE 'product_colors'");
    $table_exists = $table_check->rowCount() > 0;
} catch (Exception $e) {
    $table_exists = false;
}

if (!$table_exists) {
    $error = 'The product_colors table does not exist. Please run the database migration first. <a href="run_migration.php" class="btn btn-sm btn-primary">Run Migration</a>';
} else {
    // Handle color operations
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add_color':
                    $color_name = trim($_POST['color_name'] ?? '');
                    $color_code = trim($_POST['color_code'] ?? '');
                    
                    if (!$color_name) {
                        $error = 'Color name is required.';
                    } else {
                        try {
                            addProductColor($pdo, $product_id, $color_name, $color_code, $_FILES, $product['slug'], $product['category_slug']);
                            $success_message = 'Color added successfully!';
                        } catch (Exception $e) {
                            $error = 'Failed to add color: ' . $e->getMessage();
                        }
                    }
                    break;
                    
                case 'update_color':
                    $color_id = (int)($_POST['color_id'] ?? 0);
                    $color_name = trim($_POST['color_name'] ?? '');
                    $color_code = trim($_POST['color_code'] ?? '');
                    
                    if (!$color_name || !$color_id) {
                        $error = 'Color name and ID are required.';
                    } else {
                        try {
                            if (updateProductColor($pdo, $color_id, $color_name, $color_code, $_FILES, $product['slug'], $product['category_slug'])) {
                                $success_message = 'Color updated successfully!';
                            } else {
                                $error = 'Failed to update color.';
                            }
                        } catch (Exception $e) {
                            $error = 'Failed to update color: ' . $e->getMessage();
                        }
                    }
                    break;
                    
                case 'delete_color':
                    $color_id = (int)($_POST['color_id'] ?? 0);
                    if ($color_id) {
                        try {
                            if (deleteProductColor($pdo, $color_id)) {
                                $success_message = 'Color deleted successfully!';
                            } else {
                                $error = 'Failed to delete color.';
                            }
                        } catch (Exception $e) {
                            $error = 'Failed to delete color: ' . $e->getMessage();
                        }
                    }
                    break;
            }
        }
    }
}

// Get product colors
$colors = [];
if ($table_exists) {
    try {
        $colors = getProductColors($pdo, $product_id);
    } catch (Exception $e) {
        $error = 'Failed to load colors: ' . $e->getMessage();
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
                <h1 class="mb-0">Product Colors</h1>
                <p class="text-muted mb-0">Managing colors for: <strong><?= htmlspecialchars($product['name']) ?></strong></p>
            </div>
            <div>
                <?php if ($table_exists): ?>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addColorModal">
                        <i class="fas fa-plus"></i> Add Color
                    </button>
                <?php endif; ?>
                <a href="products.php" class="btn btn-secondary">Back to Products</a>
            </div>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>
        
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
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item" href="#" onclick="editColor(<?= $color['id'] ?>, '<?= htmlspecialchars(addslashes($color['color_name'])) ?>', '<?= htmlspecialchars($color['color_code']) ?>')">Edit</a></li>
                                            <li><a class="dropdown-item text-danger" href="#" onclick="deleteColor(<?= $color['id'] ?>, '<?= htmlspecialchars(addslashes($color['color_name'])) ?>')">Delete</a></li>
                                        </ul>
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
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php elseif ($table_exists): ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        No colors have been added to this product yet. Click "Add Color" to get started.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php if ($table_exists): ?>
<!-- Add Color Modal -->
<div class="modal fade" id="addColorModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_color">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Color</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Color Name</label>
                            <input type="text" name="color_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Color Code (Hex)</label>
                            <input type="color" name="color_code" class="form-control form-control-color" value="#000000">
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <label class="form-label">Predefined Colors</label>
                        <div class="row">
                            <?php foreach ($predefined_colors as $pre_color): ?>
                                <div class="col-md-3 mb-2">
                                    <button type="button" class="btn btn-outline-secondary btn-sm w-100" 
                                            onclick="selectPredefinedColor('<?= $pre_color['name'] ?>', '<?= $pre_color['code'] ?>')">
                                        <div class="d-flex align-items-center">
                                            <div class="color-preview me-2" style="width: 16px; height: 16px; background-color: <?= $pre_color['code'] ?>; border: 1px solid #ddd; border-radius: 2px;"></div>
                                            <?= $pre_color['name'] ?>
                                        </div>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <label class="form-label">Front Image</label>
                            <input type="file" name="front_image" class="form-control" accept="image/*">
                            <small class="form-text text-muted">Upload front view for this color</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Back Image</label>
                            <input type="file" name="back_image" class="form-control" accept="image/*">
                            <small class="form-text text-muted">Upload back view for this color</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Color</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Color Modal -->
<div class="modal fade" id="editColorModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_color">
                <input type="hidden" name="color_id" id="edit_color_id">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Color</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Color Name</label>
                            <input type="text" name="color_name" id="edit_color_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Color Code (Hex)</label>
                            <input type="color" name="color_code" id="edit_color_code" class="form-control form-control-color">
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <label class="form-label">New Front Image</label>
                            <input type="file" name="front_image" class="form-control" accept="image/*">
                            <small class="form-text text-muted">Upload new front image (optional)</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">New Back Image</label>
                            <input type="file" name="back_image" class="form-control" accept="image/*">
                            <small class="form-text text-muted">Upload new back image (optional)</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Color</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Color Form -->
<form id="deleteColorForm" method="post" style="display: none;">
    <input type="hidden" name="action" value="delete_color">
    <input type="hidden" name="color_id" id="delete_color_id">
</form>

<script>
function selectPredefinedColor(name, code) {
    document.querySelector('input[name="color_name"]').value = name;
    document.querySelector('input[name="color_code"]').value = code;
}

function editColor(colorId, colorName, colorCode) {
    document.getElementById('edit_color_id').value = colorId;
    document.getElementById('edit_color_name').value = colorName;
    document.getElementById('edit_color_code').value = colorCode;
    
    new bootstrap.Modal(document.getElementById('editColorModal')).show();
}

function deleteColor(colorId, colorName) {
    if (confirm('Are you sure you want to delete the color "' + colorName + '"? This will also delete all associated images.')) {
        document.getElementById('delete_color_id').value = colorId;
        document.getElementById('deleteColorForm').submit();
    }
}
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?> 