<?php
require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

// Handle design actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Debug: Log that we received a POST request
    error_log("POST request received with action: " . ($_POST['action'] ?? 'none'));
    
    $action = $_POST['action'] ?? '';
    $design_id = $_POST['design_id'] ?? '';
    
    switch ($action) {
        case 'delete':
            if ($design_id) {
                $stmt = $pdo->prepare("SELECT * FROM designs WHERE id = ? AND user_id = ?");
                $stmt->execute([$design_id, $_SESSION['user_id']]);
                $design = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($design) {
                    require_once 'includes/functions.php';
                    delete_design_files($design);
                $stmt = $pdo->prepare("DELETE FROM designs WHERE id = ? AND user_id = ?");
                $stmt->execute([$design_id, $_SESSION['user_id']]);
                $_SESSION['success_message'] = 'Design deleted successfully.';
                }
            }
            break;
            
        case 'duplicate':
            if ($design_id) {
                $stmt = $pdo->prepare("SELECT * FROM designs WHERE id = ? AND user_id = ?");
                $stmt->execute([$design_id, $_SESSION['user_id']]);
                $design = $stmt->fetch();
                
                if ($design) {
                    $stmt = $pdo->prepare("
                        INSERT INTO designs (user_id, name, product_type, color, size, front_json, back_json, front_preview, back_preview, is_public, editable_by_others, price, product_id, price_per_design, price_per_element)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $_SESSION['user_id'],
                        $design['name'] . ' (Copy)',
                        $design['product_type'],
                        $design['color'],
                        $design['size'],
                        $design['front_json'],
                        $design['back_json'],
                        $design['front_preview'],
                        $design['back_preview'],
                        $design['is_public'],
                        $design['editable_by_others'],
                        $design['price'],
                        $design['product_id'],
                        $design['price_per_design'] ?? null,
                        $design['price_per_element'] ?? null
                    ]);
                    $new_design_id = $pdo->lastInsertId();
                    // Generate and save unique slug for the new design
                    require_once 'includes/url_helpers.php';
                    $new_name = $design['name'] . ' (Copy)';
                    $slug = generate_slug($new_name);
                    $slug = ensure_unique_slug('designs', $slug);
                    $pdo->prepare("UPDATE designs SET slug = ? WHERE id = ?")->execute([$slug, $new_design_id]);
                    $_SESSION['success_message'] = 'Design duplicated successfully.';
                }
            }
            break;
        case 'update_visibility':
            if ($design_id) {
                // Debug: Log all POST data
                error_log("POST data received: " . print_r($_POST, true));
                
                // Handle checkbox values properly - checkboxes only send values when checked
                $is_public = isset($_POST['is_public']) && $_POST['is_public'] == '1' ? 1 : 0;
                $editable_by_others = isset($_POST['editable_by_others']) && $_POST['editable_by_others'] == '1' ? 1 : 0;
                
                // Debug logging
                error_log("Updating design visibility - ID: $design_id, is_public: $is_public, editable_by_others: $editable_by_others, user_id: " . $_SESSION['user_id']);
                
                // First, let's check if the design exists and belongs to the user
                $check_stmt = $pdo->prepare("SELECT id, is_public, editable_by_others FROM designs WHERE id = ? AND user_id = ?");
                $check_stmt->execute([$design_id, $_SESSION['user_id']]);
                $existing_design = $check_stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$existing_design) {
                    $_SESSION['error_message'] = 'Design not found or you do not have permission to modify it.';
                    error_log("Design not found or permission denied - ID: $design_id, user_id: " . $_SESSION['user_id']);
                    header('Location: ' . base_url('designs'));
                    exit;
                }
                
                error_log("Current design values - is_public: " . $existing_design['is_public'] . ", editable_by_others: " . $existing_design['editable_by_others']);
                
                // Only update is_public and editable_by_others, don't touch status
                $stmt = $pdo->prepare("UPDATE designs SET is_public = ?, editable_by_others = ? WHERE id = ? AND user_id = ?");
                $result = $stmt->execute([$is_public, $editable_by_others, $design_id, $_SESSION['user_id']]);
                
                if ($result && $stmt->rowCount() > 0) {
                    $_SESSION['success_message'] = $is_public ? 'Design visibility updated to public.' : 'Design visibility updated to private.';
                    error_log("Successfully updated design visibility for design ID: $design_id");
                } else {
                    $_SESSION['error_message'] = 'Failed to update design visibility. Please try again.';
                    error_log("Failed to update design visibility for design ID: $design_id - Row count: " . $stmt->rowCount());
                }
                
                // Debug: Log the redirect URL
                $redirect_url = base_url('designs');
                error_log("Redirecting to: " . $redirect_url);
                
                header('Location: ' . $redirect_url);
                exit;
            }
            break;
    }
    
    header('Location: ' . base_url('designs'));
    exit;
}

include 'includes/header.php';
// Get user's designs
$stmt = $pdo->prepare("
    SELECT * FROM designs 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$designs = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Designs - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .design-card {
            transition: transform 0.2s, box-shadow 0.2s;
            border: none;
            border-radius: 15px;
            overflow: hidden;
        }
        .design-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .design-preview {
            height: 200px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        .design-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        .design-preview .no-preview {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .design-info {
            padding: 1rem;
        }
        .design-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        .btn-action {
            flex: 1;
            font-size: 0.85rem;
            padding: 0.5rem;
        }
        .product-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }
        .price-tag {
            font-weight: bold;
            color: #28a745;
        }
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-palette"></i> My Designs</h1>
            <a href="<?= base_url('design-studio') ?>" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create New Design
            </a>
        </div>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['success_message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['error_message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <?php if (empty($designs)): ?>
            <div class="empty-state">
                <i class="fas fa-palette"></i>
                <h3>No designs yet</h3>
                <p>Start creating your first custom design!</p>
                <a href="<?= base_url('design-studio') ?>" class="btn btn-primary btn-lg">
                    <i class="fas fa-plus"></i> Create Your First Design
                </a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($designs as $design): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card design-card">
                            <div class="design-preview">
                                <?php if ($design['front_preview'] && !empty(trim($design['front_preview']))): ?>
                                    <img src="<?= BASE_URL . '/' . ltrim(htmlspecialchars($design['front_preview']), '/\\') ?>"
                                         alt="Design Preview" 
                                         onerror="this.parentElement.innerHTML='<div class=\'no-preview\'><i class=\'fas fa-image\'></i><br>Preview Error</div>'">
                                <?php else: ?>
                                    <div class="no-preview">
                                        <i class="fas fa-image"></i><br>
                                        No Preview
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="design-info">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title mb-0"><?= htmlspecialchars($design['name']) ?></h5>
                                    <?php
                                    $stmt = $pdo->prepare('SELECT * FROM designs WHERE id = ?');
                                    $stmt->execute([$design['id']]);
                                    $full_design = $stmt->fetch(PDO::FETCH_ASSOC);
                                    $breakdown = $full_design ? calculate_design_price_breakdown($full_design, $pdo) : ['final_price' => $design['price']];
                                    // Apply auto-offers (no coupon code) for display
                                    $discounted_price = $full_design ? get_discounted_price_for_design($full_design, $pdo, null, $_SESSION['user_id'] ?? null) : null;
                                    ?>
                                    <span class="price-tag">
                                        <?php if ($discounted_price !== null && $discounted_price < $breakdown['final_price']): ?>
                                            <span style="text-decoration:line-through;color:#777;font-weight:600;display:block;"><?= number_format($breakdown['final_price'], 2) ?> TND</span>
                                            <span style="color:#28a745;display:block;font-weight:700;"><?= number_format($discounted_price, 2) ?> TND</span>
                                        <?php else: ?>
                                            <?= number_format($breakdown['final_price'], 2) ?> TND
                                        <?php endif; ?>
                                    </span>
                                </div>
                                
                                <div class="mb-2">
                                    <span class="badge bg-primary product-badge">
                                        <i class="fas fa-tshirt"></i> <?= ucfirst($design['product_type']) ?>
                                    </span>
                                    <span class="badge bg-secondary product-badge">
                                        <?= ucfirst($design['color']) ?> - <?= strtoupper($design['size']) ?>
                                    </span>
                                </div>
                                
                                <div class="mb-2 text-center">
                                    <span class="badge bg-info">Status: <?= htmlspecialchars($design['status']) ?></span>
                                </div>
                                
                                <small class="text-muted">
                                    Created: <?= date('M j, Y', strtotime($design['created_at'])) ?>
                                </small>
                                
                                <form method="POST" class="mt-2" onsubmit="console.log('Form submitting...'); return true;">
                                    <input type="hidden" name="action" value="update_visibility">
                                    <input type="hidden" name="design_id" value="<?= $design['id'] ?>">
                                    <div class="form-check form-switch mb-1">
                                        <input class="form-check-input" type="checkbox" id="publicSwitch<?= $design['id'] ?>" name="is_public" value="1" <?= $design['is_public'] ? 'checked' : '' ?> onchange="toggleEditableSwitch(<?= $design['id'] ?>)">
                                        <label class="form-check-label" for="publicSwitch<?= $design['id'] ?>">
                                            <?= $design['is_public'] ? 'Public (Visible in Shop)' : 'Private' ?>
                                        </label>
                                    </div>
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" id="editableSwitch<?= $design['id'] ?>" name="editable_by_others" value="1" <?= $design['editable_by_others'] ? 'checked' : '' ?> <?= !$design['is_public'] ? 'disabled' : '' ?>>
                                        <label class="form-check-label" for="editableSwitch<?= $design['id'] ?>">
                                            Editable by Others
                                        </label>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                        <i class="fas fa-save"></i> Save Visibility
                                    </button>
                                </form>
                                
                                <div class="design-actions">
                                    <!-- Edit Button -->
                                    <a href="<?= base_url('design-studio') ?>?edit=<?= $design['id'] ?>" class="btn btn-outline-primary btn-action" title="Edit Design">
                                        <i class="fas fa-pen"></i>
                                    </a>

                                    <!-- Preview Button -->
                                    <a href="<?= design_preview_url($design) ?>" class="btn btn-outline-info btn-action" title="Preview Design" target="_blank">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    <!-- Add to Cart Button -->
                                    <button type="button"
                                            class="btn btn-outline-success btn-action"
                                            title="Add to Cart"
                                            onclick="addToCartFromList(<?= $design['id'] ?>, '<?= strtoupper($design['size']) ?>', this)">
                                        <i class="fas fa-shopping-cart"></i>
                                    </button>

                                    <!-- Delete Button -->
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this design? This action cannot be undone.')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="design_id" value="<?= $design['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-action" title="Delete Design">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>

                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html> 
<script>
    function addToCartFromList(designId, size, btn) {
    const originalHTML = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    btn.disabled = true;

    fetch('<?= rtrim(BASE_URL, "/") ?>/ajax/add-to-cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            design_id: designId,
            size: size,
            quantity: 1
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            btn.innerHTML = '<i class="fas fa-check"></i>';
            btn.classList.remove('btn-outline-success');
            btn.classList.add('btn-success');
            if (typeof data.cart_count !== 'undefined') {
                const badge = document.querySelector('.cart-badge-number');
                if (badge) badge.textContent = data.cart_count;
            }
            showNotification('Design added to cart!', 'success');
        } else {
            showNotification(data.message || 'Failed to add to cart.', 'error');
            btn.innerHTML = originalHTML;
            btn.disabled = false;
        }
    })
    .catch(err => {
        console.error(err);
        showNotification('An error occurred while adding to cart.', 'error');
        btn.innerHTML = originalHTML;
        btn.disabled = false;
    });
}

function toggleEditableSwitch(designId) {
    const publicSwitch = document.getElementById('publicSwitch' + designId);
    const editableSwitch = document.getElementById('editableSwitch' + designId);
    
    if (publicSwitch.checked) {
        editableSwitch.disabled = false;
    } else {
        editableSwitch.disabled = true;
        editableSwitch.checked = false;
    }
}


</script>
