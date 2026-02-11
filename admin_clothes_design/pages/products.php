<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$active = 'products';
include __DIR__ . '/../includes/header.php';

$pdo = (new Database())->getPdo();

// Handle design zone form submissions
$message = '';
$error = '';

if ($_POST) {
    if ($_POST['action'] === 'save_zone') {
        $product_id = (int)$_POST['product_id'];
        $zone_x = (int)$_POST['zone_x'];
        $zone_y = (int)$_POST['zone_y'];
        $zone_width = (int)$_POST['zone_width'];
        $zone_height = (int)$_POST['zone_height'];
        $zone_scale = (float)$_POST['zone_scale'];
        
        try {
            // Check if zone already exists for this product
            $stmt = $pdo->prepare("SELECT id FROM product_design_zones WHERE product_id = ?");
            $stmt->execute([$product_id]);
            $existing_zone = $stmt->fetch();
            
            if ($existing_zone) {
                // Update existing zone
                $stmt = $pdo->prepare("UPDATE product_design_zones SET zone_x = ?, zone_y = ?, zone_width = ?, zone_height = ?, zone_scale = ? WHERE product_id = ?");
                $stmt->execute([$zone_x, $zone_y, $zone_width, $zone_height, $zone_scale, $product_id]);
                $message = "Design zone updated successfully!";
            } else {
                // Create new zone
                $stmt = $pdo->prepare("INSERT INTO product_design_zones (product_id, zone_x, zone_y, zone_width, zone_height, zone_scale) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$product_id, $zone_x, $zone_y, $zone_width, $zone_height, $zone_scale]);
                $message = "Design zone created successfully!";
            }
        } catch (Exception $e) {
            $error = "Error saving design zone: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'delete_zone') {
        $zone_id = (int)$_POST['zone_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM product_design_zones WHERE id = ?");
            $stmt->execute([$zone_id]);
            $message = "Design zone deleted successfully!";
        } catch (Exception $e) {
            $error = "Error deleting design zone: " . $e->getMessage();
        }
    }
}

$search = trim($_GET['search'] ?? '');
$category_id = $_GET['category_id'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Fetch categories for filter
$cat_stmt = $pdo->query('SELECT id, name FROM categories ORDER BY name');
$categories = $cat_stmt->fetchAll();

$where = '1';
$params = [];
if ($search) {
    $where .= ' AND (products.name LIKE ? OR products.slug LIKE ? OR products.description LIKE ?)';
    $params = array_merge($params, array_fill(0, 3, "%$search%"));
}
if ($category_id) {
    $where .= ' AND products.category_id = ?';
    $params[] = $category_id;
}
$total = $pdo->prepare("SELECT COUNT(*) FROM products WHERE $where");
$total->execute($params);
$total_products = $total->fetchColumn();

// Updated query to include color count and design zone info
$stmt = $pdo->prepare("
    SELECT products.*, categories.name AS category_name,
           (SELECT COUNT(*) FROM product_colors WHERE product_id = products.id AND is_active = 1) as color_count,
           dz.id as zone_id, dz.zone_x, dz.zone_y, dz.zone_width, dz.zone_height, dz.zone_scale
    FROM products 
    LEFT JOIN categories ON products.category_id = categories.id 
    LEFT JOIN product_design_zones dz ON products.id = dz.product_id 
    WHERE $where 
    ORDER BY products.created_at DESC 
    LIMIT $per_page OFFSET $offset
");
$stmt->execute($params);
$products = $stmt->fetchAll();
$total_pages = ceil($total_products / $per_page);
?>
<!-- Bootstrap 5 requires Popper -->
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js"></script>

<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">Products Management</h1>
            <a href="products_add.php" class="btn btn-primary">Add Product</a>
        </div>
        <form class="row g-3 mb-3" method="get">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" placeholder="Search products..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="category_id">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $category_id==$cat['id']?'selected':'' ?>><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-secondary w-100" type="submit">Filter</button>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Slug</th>
                        <th>Colors</th>
                        <th>Design Zone</th>
                        <th>Price</th>
                        <th>Sale Price</th>
                        <th>Stock</th>
                        <th>Featured</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $prod): ?>
                    <tr>
                        <td><?= $prod['id'] ?></td>
                        <td><?= htmlspecialchars($prod['name']) ?></td>
                        <td><?= htmlspecialchars($prod['category_name']) ?></td>
                        <td><?= htmlspecialchars($prod['slug']) ?></td>
                        <td>
                            <?php if ($prod['color_count'] > 0): ?>
                                <span class="badge bg-primary"><?= $prod['color_count'] ?> color<?= $prod['color_count'] > 1 ? 's' : '' ?></span>
                            <?php else: ?>
                                <span class="text-muted">No colors</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($prod['zone_id']): ?>
                                <span class="badge bg-success">Active</span>
                                <br><small class="text-muted"><?= $prod['zone_width'] ?>×<?= $prod['zone_height'] ?></small>
                            <?php else: ?>
                                <span class="badge bg-secondary">None</span>
                            <?php endif; ?>
                        </td>
                        <td><?= number_format($prod['price'], 2) ?></td>
                        <td><?= $prod['sale_price'] !== null ? number_format($prod['sale_price'], 2) : '-' ?></td>
                        <td><?= $prod['stock'] ?></td>
                        <td><?= $prod['is_featured'] ? '<span class="text-success">Yes</span>' : '<span class="text-muted">No</span>' ?></td>
                        <td><?= date('Y-m-d', strtotime($prod['created_at'])) ?></td>
                        <td>
                            <div class="btn-group" role="group">
                            <a href="products_edit.php?id=<?= $prod['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                <a href="product_colors.php?product_id=<?= $prod['id'] ?>" class="btn btn-sm btn-outline-primary">Colors</a>
                                <button type="button" class="btn btn-sm btn-outline-info" onclick="openDesignZoneModal(<?= $prod['id'] ?>, '<?= htmlspecialchars($prod['name']) ?>', '<?= htmlspecialchars($prod['slug']) ?>', '<?= htmlspecialchars($prod['category_name']) ?>', <?= $prod['zone_id'] ? 'true' : 'false' ?>, <?= $prod['zone_x'] ?? 0 ?>, <?= $prod['zone_y'] ?? 0 ?>, <?= $prod['zone_width'] ?? 300 ?>, <?= $prod['zone_height'] ?? 400 ?>, <?= $prod['zone_scale'] ?? 1 ?>)">Design Zone</button>
                            <a href="products_delete.php?id=<?= $prod['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this product?');">Delete</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$products): ?>
                    <tr><td colspan="11" class="text-center">No products found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <nav>
            <ul class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= $i==$page?'active':'' ?>">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page'=>$i])) ?>"> <?= $i ?> </a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </main>
</div>

<!-- Design Zone Modal -->
<div class="modal fade" id="designZoneModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Design Zone Management</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="zoneForm">
                <input type="hidden" name="action" value="save_zone">
                <input type="hidden" name="product_id" id="zoneProductId">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Product: <span id="zoneProductName"></span></h6>
                            <div class="mb-3">
                                <label for="zone_x" class="form-label">Zone X Position</label>
                                <input type="number" class="form-control" id="zone_x" name="zone_x" min="0" required>
                            </div>
                            <div class="mb-3">
                                <label for="zone_y" class="form-label">Zone Y Position</label>
                                <input type="number" class="form-control" id="zone_y" name="zone_y" min="0" required>
                            </div>
                            <div class="mb-3">
                                <label for="zone_width" class="form-label">Zone Width</label>
                                <input type="number" class="form-control" id="zone_width" name="zone_width" min="1" required>
                            </div>
                            <div class="mb-3">
                                <label for="zone_height" class="form-label">Zone Height</label>
                                <input type="number" class="form-control" id="zone_height" name="zone_height" min="1" required>
                            </div>
                            <div class="mb-3">
                                <label for="zone_scale" class="form-label">Zone Scale</label>
                                <input type="number" class="form-control" id="zone_scale" name="zone_scale" min="0.1" max="3" step="0.1" required>
                            </div>
                            <div class="mb-3">
                                                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="resetZone()">Reset to Default</button>
                                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearZone()">Clear Zone</button>
                                    <button type="button" class="btn btn-outline-info btn-sm" onclick="testZoneCreation()">Test Zone</button>
                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteZone()">Delete Zone</button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6>Product Preview with Zone</h6>
                            <div class="border rounded p-3" style="background: #f8f9fa;">
                                <div id="productPreview" style="position: relative; width: 550px; height: 688px; background: #fff; border: 2px solid #dee2e6; margin: 0 auto; max-width: 100%; cursor: crosshair;">
                                    <img id="productImage" src="" alt="Product Preview" style="width: 100%; height: 100%; object-fit: contain;">
                                    <div id="zoneBox" style="position: absolute; border: 2px dashed #007bff; background: rgba(0, 123, 255, 0.1); display: none; cursor: move; z-index: 10;">
                                        <div class="resize-handle resize-handle-nw" style="position: absolute; top: -5px; left: -5px; width: 10px; height: 10px; background: #007bff; border: 1px solid #fff; cursor: nw-resize;"></div>
                                        <div class="resize-handle resize-handle-ne" style="position: absolute; top: -5px; right: -5px; width: 10px; height: 10px; background: #007bff; border: 1px solid #fff; cursor: ne-resize;"></div>
                                        <div class="resize-handle resize-handle-sw" style="position: absolute; bottom: -5px; left: -5px; width: 10px; height: 10px; background: #007bff; border: 1px solid #fff; cursor: sw-resize;"></div>
                                        <div class="resize-handle resize-handle-se" style="position: absolute; bottom: -5px; right: -5px; width: 10px; height: 10px; background: #007bff; border: 1px solid #fff; cursor: se-resize;"></div>
                                    </div>
                                </div>
                                <div class="mt-2 text-center">
                                    <small class="text-muted">The blue dashed area represents the design zone where users can place designs.</small>
                                    <br><small class="text-muted">Canvas dimensions: 550×688 pixels (4:5 aspect ratio, matches design studio)</small>
                                    <br><small class="text-muted">Zone coordinates: <span id="zoneCoordinates">X: 0, Y: 0, W: 300, H: 400</span></small>
                                    <br><small class="text-info">💡 <strong>Interactive:</strong> Click anywhere to create a zone, drag to move, drag corners to resize</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Zone</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Zone Confirmation Modal -->
<div class="modal fade" id="deleteZoneModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the design zone for <strong id="deleteZoneProductName"></strong>?</p>
                <p class="text-muted">This will allow users to place designs anywhere on the product.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete_zone">
                    <input type="hidden" name="zone_id" id="deleteZoneId">
                    <button type="submit" class="btn btn-danger">Delete Zone</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Global variables for zone management
let currentZoneId = null;
let currentProductSlug = '';
let currentCategorySlug = '';

// Function to open design zone modal
function openDesignZoneModal(productId, productName, productSlug, categoryName, hasZone, zoneX, zoneY, zoneWidth, zoneHeight, zoneScale) {
    currentZoneId = hasZone ? productId : null;
    currentProductSlug = productSlug;
    currentCategorySlug = categoryName.toLowerCase();
    
    // Set form values
    document.getElementById('zoneProductId').value = productId;
    document.getElementById('zoneProductName').textContent = productName;
    document.getElementById('zone_x').value = zoneX;
    document.getElementById('zone_y').value = zoneY;
    document.getElementById('zone_width').value = zoneWidth;
    document.getElementById('zone_height').value = zoneHeight;
    document.getElementById('zone_scale').value = zoneScale;
    
    // Load product image
    loadProductImage(productSlug, categoryName);
    
    // Update zone preview
    updateZonePreview();
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('designZoneModal'));
    modal.show();
    
    // Initialize interactive editing after modal is shown
    setTimeout(() => {
        initializeInteractiveZoneEditing();
    }, 100);
}

// Function to load product image
function loadProductImage(productSlug, categoryName) {
    const categoryMapping = {
        't-shirt': 't-shirts',
        't-shirts': 't-shirts',
        'tshirt': 't-shirts',
        'hoodie': 'hoodie',
        'hoodies': 'hoodie',
        'cap': 'caps',
        'caps': 'caps',
        'hat': 'caps',
        'hats': 'caps',
        'accessories': 'accessories',
        'accessory': 'accessories'
    };
    
    const folderName = categoryMapping[categoryName.toLowerCase()] || 't-shirts';
    const imagePath = `../../assets/images/${folderName}/${productSlug}_black_front.png`;
    
    const productImage = document.getElementById('productImage');
    productImage.src = imagePath;
    productImage.onload = function() {
        // Update zone preview after image loads
        setTimeout(updateZonePreview, 100);
    };
    productImage.onerror = function() {
        // Fallback to a placeholder if image not found
        this.src = '../../assets/images/placeholder.jpg';
        setTimeout(updateZonePreview, 100);
    };
}

// Function to update zone preview
function updateZonePreview() {
    const x = parseInt(document.getElementById('zone_x').value) || 0;
    const y = parseInt(document.getElementById('zone_y').value) || 0;
    const width = parseInt(document.getElementById('zone_width').value) || 300;
    const height = parseInt(document.getElementById('zone_height').value) || 400;
    
    // Get the actual preview container dimensions
    const previewContainer = document.getElementById('productPreview');
    const containerWidth = previewContainer.offsetWidth;
    const containerHeight = previewContainer.offsetHeight;
    
    // Calculate scale factor (canvas is 550x733, but preview might be different size)
    const scaleX = containerWidth / 550;
    const scaleY = containerHeight / 733;
    
    const zoneBox = document.getElementById('zoneBox');
    zoneBox.style.left = (x * scaleX) + 'px';
    zoneBox.style.top = (y * scaleY) + 'px';
    zoneBox.style.width = (width * scaleX) + 'px';
    zoneBox.style.height = (height * scaleY) + 'px';
    zoneBox.style.display = 'block';
    
    // Update coordinates display
    const coordinatesDisplay = document.getElementById('zoneCoordinates');
    if (coordinatesDisplay) {
        coordinatesDisplay.textContent = `X: ${x}, Y: ${y}, W: ${width}, H: ${height}`;
    }
    
    console.log('Zone preview updated:', { x, y, width, height, scaleX, scaleY });
}

// Initialize interactive zone editing
function initializeInteractiveZoneEditing() {
    const zoneBox = document.getElementById('zoneBox');
    const previewContainer = document.getElementById('productPreview');
    
    if (!zoneBox || !previewContainer) {
        console.log('Zone box or preview container not found');
        return;
    }
    
    // Check if already initialized
    if (zoneBox.dataset.initialized === 'true') {
        console.log('Interactive editing already initialized');
        return;
    }
    
    console.log('Initializing interactive zone editing...');
    
    // Mark as initialized
    zoneBox.dataset.initialized = 'true';
    
    // Mouse down on zone box (for dragging)
    zoneBox.addEventListener('mousedown', function(e) {
        console.log('Zone box mousedown', e.target);
        
        // Don't start dragging if clicking on resize handles
        if (e.target.classList.contains('resize-handle')) {
            console.log('Clicked on resize handle, not dragging');
            return;
        }
        
        e.preventDefault();
        e.stopPropagation();
        
        isDragging = true;
        startX = e.clientX;
        startY = e.clientY;
        startLeft = parseInt(zoneBox.style.left) || 0;
        startTop = parseInt(zoneBox.style.top) || 0;
        
        console.log('Started dragging:', { startX, startY, startLeft, startTop });
        
        document.addEventListener('mousemove', handleMouseMove);
        document.addEventListener('mouseup', handleMouseUp);
    });
    
    // Click on preview to create new zone
    previewContainer.addEventListener('click', function(e) {
        console.log('Preview container clicked', e.target);
        
        // Only create zone if clicking on the container or image, not on the zone box
        if (e.target === previewContainer || e.target === document.getElementById('productImage')) {
            const rect = previewContainer.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            console.log('Creating new zone at:', { x, y });
            
            // Calculate scale factors
            const scaleX = previewContainer.offsetWidth / 550;
            const scaleY = previewContainer.offsetHeight / 688;
            
            // Create a default size zone (200x200) centered on click
            const zoneWidth = 200 * scaleX;
            const zoneHeight = 200 * scaleY;
            const zoneX = Math.max(0, Math.min(x - zoneWidth/2, previewContainer.offsetWidth - zoneWidth));
            const zoneY = Math.max(0, Math.min(y - zoneHeight/2, previewContainer.offsetHeight - zoneHeight));
            
            // Update zone box
            zoneBox.style.left = zoneX + 'px';
            zoneBox.style.top = zoneY + 'px';
            zoneBox.style.width = zoneWidth + 'px';
            zoneBox.style.height = zoneHeight + 'px';
            zoneBox.style.display = 'block';
            
            // Update input fields
            document.getElementById('zone_x').value = Math.round(zoneX / scaleX);
            document.getElementById('zone_y').value = Math.round(zoneY / scaleY);
            document.getElementById('zone_width').value = Math.round(zoneWidth / scaleX);
            document.getElementById('zone_height').value = Math.round(zoneHeight / scaleY);
            
            updateZonePreview();
        }
    });
    
    // Mouse down on resize handles
    const resizeHandles = zoneBox.querySelectorAll('.resize-handle');
    console.log('Found resize handles:', resizeHandles.length);
    
    resizeHandles.forEach(handle => {
        handle.addEventListener('mousedown', function(e) {
            console.log('Resize handle mousedown:', this.classList[1]);
            
            e.preventDefault();
            e.stopPropagation();
            
            isResizing = true;
            resizeHandle = this.classList[1]; // Get handle type (nw, ne, sw, se)
            startX = e.clientX;
            startY = e.clientY;
            startLeft = parseInt(zoneBox.style.left) || 0;
            startTop = parseInt(zoneBox.style.top) || 0;
            startWidth = parseInt(zoneBox.style.width) || 300;
            startHeight = parseInt(zoneBox.style.height) || 400;
            
            console.log('Started resizing:', { resizeHandle, startX, startY, startLeft, startTop, startWidth, startHeight });
            
            document.addEventListener('mousemove', handleMouseMove);
            document.addEventListener('mouseup', handleMouseUp);
        });
    });
}

// Handle mouse movement for dragging and resizing
function handleMouseMove(e) {
    if (!isDragging && !isResizing) return;
    
    console.log('Mouse move:', { isDragging, isResizing, clientX: e.clientX, clientY: e.clientY });
    
    const zoneBox = document.getElementById('zoneBox');
    const previewContainer = document.getElementById('productPreview');
    const containerRect = previewContainer.getBoundingClientRect();
    
    // Calculate scale factors
    const scaleX = previewContainer.offsetWidth / 550;
    const scaleY = previewContainer.offsetHeight / 688;
    
    if (isDragging) {
        // Handle dragging
        const deltaX = e.clientX - startX;
        const deltaY = e.clientY - startY;
        
        let newLeft = startLeft + deltaX;
        let newTop = startTop + deltaY;
        
        // Constrain to container bounds
        const maxLeft = previewContainer.offsetWidth - parseInt(zoneBox.style.width);
        const maxTop = previewContainer.offsetHeight - parseInt(zoneBox.style.height);
        
        newLeft = Math.max(0, Math.min(newLeft, maxLeft));
        newTop = Math.max(0, Math.min(newTop, maxTop));
        
        zoneBox.style.left = newLeft + 'px';
        zoneBox.style.top = newTop + 'px';
        
        // Update input fields with canvas coordinates
        document.getElementById('zone_x').value = Math.round(newLeft / scaleX);
        document.getElementById('zone_y').value = Math.round(newTop / scaleY);
        
    } else if (isResizing) {
        // Handle resizing
        const deltaX = e.clientX - startX;
        const deltaY = e.clientY - startY;
        
        let newLeft = startLeft;
        let newTop = startTop;
        let newWidth = startWidth;
        let newHeight = startHeight;
        
        switch (resizeHandle) {
            case 'resize-handle-nw':
                newLeft = startLeft + deltaX;
                newTop = startTop + deltaY;
                newWidth = startWidth - deltaX;
                newHeight = startHeight - deltaY;
                break;
            case 'resize-handle-ne':
                newTop = startTop + deltaY;
                newWidth = startWidth + deltaX;
                newHeight = startHeight - deltaY;
                break;
            case 'resize-handle-sw':
                newLeft = startLeft + deltaX;
                newWidth = startWidth - deltaX;
                newHeight = startHeight + deltaY;
                break;
            case 'resize-handle-se':
                newWidth = startWidth + deltaX;
                newHeight = startHeight + deltaY;
                break;
        }
        
        // Constrain minimum size and bounds
        const minSize = 20;
        newWidth = Math.max(minSize, newWidth);
        newHeight = Math.max(minSize, newHeight);
        
        const maxLeft = previewContainer.offsetWidth - newWidth;
        const maxTop = previewContainer.offsetHeight - newHeight;
        
        newLeft = Math.max(0, Math.min(newLeft, maxLeft));
        newTop = Math.max(0, Math.min(newTop, maxTop));
        
        zoneBox.style.left = newLeft + 'px';
        zoneBox.style.top = newTop + 'px';
        zoneBox.style.width = newWidth + 'px';
        zoneBox.style.height = newHeight + 'px';
        
        // Update input fields with canvas coordinates
        document.getElementById('zone_x').value = Math.round(newLeft / scaleX);
        document.getElementById('zone_y').value = Math.round(newTop / scaleY);
        document.getElementById('zone_width').value = Math.round(newWidth / scaleX);
        document.getElementById('zone_height').value = Math.round(newHeight / scaleY);
    }
    
    // Update coordinates display
    updateZonePreview();
}

// Handle mouse up to stop dragging/resizing
function handleMouseUp() {
    console.log('Mouse up - stopping drag/resize');
    
    isDragging = false;
    isResizing = false;
    resizeHandle = null;
    
    document.removeEventListener('mousemove', handleMouseMove);
    document.removeEventListener('mouseup', handleMouseUp);
}

// Function to reset zone to default values
function resetZone() {
    document.getElementById('zone_x').value = 0;
    document.getElementById('zone_y').value = 0;
    document.getElementById('zone_width').value = 300;
    document.getElementById('zone_height').value = 400;
    document.getElementById('zone_scale').value = 1;
    updateZonePreview();
}

// Function to clear zone (hide it)
function clearZone() {
    document.getElementById('zoneBox').style.display = 'none';
    document.getElementById('zone_x').value = '';
    document.getElementById('zone_y').value = '';
    document.getElementById('zone_width').value = '';
    document.getElementById('zone_height').value = '';
    document.getElementById('zone_scale').value = '';
    
    const coordinatesDisplay = document.getElementById('zoneCoordinates');
    if (coordinatesDisplay) {
        coordinatesDisplay.textContent = 'Zone cleared';
    }
}

// Function to test zone creation
function testZoneCreation() {
    console.log('Testing zone creation...');
    
    const zoneBox = document.getElementById('zoneBox');
    const previewContainer = document.getElementById('productPreview');
    
    if (!zoneBox || !previewContainer) {
        console.log('Elements not found');
        return;
    }
    
    // Create a test zone in the center
    const scaleX = previewContainer.offsetWidth / 550;
    const scaleY = previewContainer.offsetHeight / 688;
    
    const zoneWidth = 200 * scaleX;
    const zoneHeight = 200 * scaleY;
    const zoneX = (previewContainer.offsetWidth - zoneWidth) / 2;
    const zoneY = (previewContainer.offsetHeight - zoneHeight) / 2;
    
    zoneBox.style.left = zoneX + 'px';
    zoneBox.style.top = zoneY + 'px';
    zoneBox.style.width = zoneWidth + 'px';
    zoneBox.style.height = zoneHeight + 'px';
    zoneBox.style.display = 'block';
    
    // Update input fields
    document.getElementById('zone_x').value = Math.round(zoneX / scaleX);
    document.getElementById('zone_y').value = Math.round(zoneY / scaleY);
    document.getElementById('zone_width').value = Math.round(zoneWidth / scaleX);
    document.getElementById('zone_height').value = Math.round(zoneHeight / scaleY);
    
    updateZonePreview();
    console.log('Test zone created');
}

// Function to delete zone
function deleteZone() {
    if (currentZoneId) {
        document.getElementById('deleteZoneProductName').textContent = document.getElementById('zoneProductName').textContent;
        document.getElementById('deleteZoneId').value = currentZoneId;
        new bootstrap.Modal(document.getElementById('deleteZoneModal')).show();
    } else {
        alert('No zone to delete for this product.');
    }
}

// Interactive zone editing variables
let isDragging = false;
let isResizing = false;
let resizeHandle = null;
let startX, startY, startLeft, startTop, startWidth, startHeight;

// Add event listeners for real-time preview updates
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('zone_x').addEventListener('input', updateZonePreview);
    document.getElementById('zone_y').addEventListener('input', updateZonePreview);
    document.getElementById('zone_width').addEventListener('input', updateZonePreview);
    document.getElementById('zone_height').addEventListener('input', updateZonePreview);
    
    // Update preview when window resizes
    window.addEventListener('resize', function() {
        if (document.getElementById('designZoneModal').classList.contains('show')) {
            updateZonePreview();
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?> 
