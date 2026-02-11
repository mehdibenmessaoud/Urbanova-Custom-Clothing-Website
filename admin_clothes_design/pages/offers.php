<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';
$pdo = (new Database())->getPdo();

// Handle add/edit/delete offer
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = [
        'name' => trim($_POST['name'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'type' => $_POST['type'] ?? 'auto',
        'code' => trim($_POST['code'] ?? ''),
        'offer_rule' => $_POST['offer_rule'] ?? 'percent_off',
        'value' => $_POST['value'] !== '' ? floatval($_POST['value']) : null,
        'min_quantity' => $_POST['min_quantity'] !== '' ? intval($_POST['min_quantity']) : null,
        'min_spend' => $_POST['min_spend'] !== '' ? floatval($_POST['min_spend']) : null,
        'applies_to_product_id' => $_POST['applies_to_product_id'] !== '' ? intval($_POST['applies_to_product_id']) : null,
        'applies_to_category_id' => $_POST['applies_to_category_id'] !== '' ? intval($_POST['applies_to_category_id']) : null,
        'free_shipping' => isset($_POST['free_shipping']) ? 1 : 0,
        'start_date' => $_POST['start_date'] ?? null,
        'end_date' => $_POST['end_date'] ?? null,
        'usage_limit' => $_POST['usage_limit'] !== '' ? intval($_POST['usage_limit']) : null,
        'usage_limit_per_user' => $_POST['usage_limit_per_user'] !== '' ? intval($_POST['usage_limit_per_user']) : null,
        'active' => isset($_POST['active']) ? 1 : 0,
        'stackable' => isset($_POST['stackable']) ? 1 : 0,
        'exclusive' => isset($_POST['exclusive']) ? 1 : 0,
        'auto_apply' => isset($_POST['auto_apply']) ? 1 : 0,
    ];
    // Enforce server-side consistency between type and auto_apply/code
    if ($fields['type'] === 'coupon') {
        // Coupon codes must not be auto-applied
        $fields['auto_apply'] = 0;
        $fields['code'] = strtoupper(trim($fields['code']));
    } else {
        // Auto offers should not keep a code
        $fields['code'] = '';
    }
    if (!empty($_POST['delete_id'])) {
        $stmt = $pdo->prepare('DELETE FROM offers WHERE id=?');
        $stmt->execute([intval($_POST['delete_id'])]);
    } elseif (!empty($_POST['edit_id'])) {
        $set = '';
        foreach ($fields as $k => $v) $set .= "$k=?, ";
        $set = rtrim($set, ', ');
        $stmt = $pdo->prepare("UPDATE offers SET $set WHERE id=?");
        $stmt->execute(array_values($fields) + [intval($_POST['edit_id'])]);
        header('Location: offers.php');
        exit;
    } elseif ($fields['name'] && $fields['offer_rule']) {
        $cols = implode(',', array_keys($fields));
        $qs = implode(',', array_fill(0, count($fields), '?'));
        $stmt = $pdo->prepare("INSERT INTO offers ($cols) VALUES ($qs)");
        $stmt->execute(array_values($fields));
    }
}
// Fetch all offers
$offers = $pdo->query('SELECT * FROM offers ORDER BY id DESC')->fetchAll();
$products = $pdo->query('SELECT id, name FROM products ORDER BY name')->fetchAll();
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$edit_id = isset($_GET['edit_id']) ? intval($_GET['edit_id']) : null;
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <h1 class="mb-4">Offers & Promotions</h1>
        
        <!-- Help Section -->
        <div class="alert alert-info mb-4">
            <h5><i class="fas fa-info-circle"></i> How to Create Offers</h5>
            <div class="row">
                <div class="col-md-6">
                    <h6>Offer Types:</h6>
                    <ul class="mb-0">
                        <li><strong>% Off:</strong> Percentage discount (e.g., 10 = 10% off)</li>
                        <li><strong>Amount Off:</strong> Fixed amount discount in TND (e.g., 20 = 20 TND off)</li>
                        <li><strong>Buy X Get Y% Off:</strong> Buy X items, get Y% off those items</li>
                        <li><strong>Buy X Get Y Free:</strong> Buy X items, get Y items free</li>
                        <li><strong>Free Shipping:</strong> Makes shipping free if conditions met</li>
                        <li><strong>Product Discount:</strong> Percentage off specific product</li>
                        <li><strong>Category Discount:</strong> Percentage off all products in category</li>
                        <li><strong>First Order:</strong> Discount for customer's first purchase</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6>Key Settings:</h6>
                    <ul class="mb-0">
                        <li><strong>Auto:</strong> Applied automatically if eligible</li>
                        <li><strong>Coupon:</strong> Customer must enter code</li>
                        <li><strong>Stackable:</strong> Can combine with other stackable offers</li>
                        <li><strong>Exclusive:</strong> Cannot combine with any other offer</li>
                        <li><strong>Min Spend:</strong> Minimum order value required</li>
                        <li><strong>Min Quantity:</strong> Minimum items required (for buy X get Y)</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Add New Offer Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-plus"></i> Add New Offer</h5>
            </div>
            <div class="card-body">
                <form method="post" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Offer Name *</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g., Summer Sale 20%" required>
                        <small class="text-muted">Internal name for admin reference</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" class="form-control" placeholder="e.g., 20% off all t-shirts">
                        <small class="text-muted">Customer-facing description</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-select">
                            <option value="auto">Auto Apply</option>
                            <option value="coupon">Coupon Code</option>
                        </select>
                        <small class="text-muted">Auto = automatic, Coupon = requires code</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Coupon Code</label>
                        <input type="text" name="code" class="form-control" placeholder="e.g., SUMMER20">
                        <small class="text-muted">Required if type is Coupon</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Offer Rule *</label>
                        <select name="offer_rule" class="form-select" id="offer_rule">
                            <option value="percent_off">% Off</option>
                            <option value="amount_off">Amount Off (TND)</option>
                            <option value="buy_x_get_y_percent">Buy X Get Y% Off</option>
                            <option value="buy_x_get_y_free">Buy X Get Y Free</option>
                            <option value="free_shipping">Free Shipping</option>
                            <option value="product_discount">Product Discount</option>
                            <option value="category_discount">Category Discount</option>
                            <option value="first_order">First Order</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Value</label>
                        <input type="number" step="0.01" name="value" class="form-control" placeholder="e.g., 10">
                        <small class="text-muted" id="value_help">Percentage or amount</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Min Quantity</label>
                        <input type="number" name="min_quantity" class="form-control" placeholder="e.g., 2">
                        <small class="text-muted">For buy X get Y offers</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Min Spend (TND)</label>
                        <input type="number" step="0.01" name="min_spend" class="form-control" placeholder="e.g., 100">
                        <small class="text-muted">Minimum order value</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Applies to Product</label>
                        <select name="applies_to_product_id" class="form-select">
                            <option value="">All Products</option>
                            <?php foreach ($products as $prod): ?>
                                <option value="<?= $prod['id'] ?>"><?= htmlspecialchars($prod['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Leave empty for all products</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Applies to Category</label>
                        <select name="applies_to_category_id" class="form-select">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Leave empty for all categories</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Free Shipping</label>
                        <div class="form-check">
                            <input type="checkbox" name="free_shipping" class="form-check-input" id="free_shipping">
                            <label class="form-check-label" for="free_shipping">Grant free shipping</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control">
                        <small class="text-muted">Leave empty for immediate start</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">End Date</label>
                        <input type="date" name="end_date" class="form-control">
                        <small class="text-muted">Leave empty for no end date</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Max Uses</label>
                        <input type="number" name="usage_limit" class="form-control" placeholder="e.g., 100">
                        <small class="text-muted">Total times offer can be used</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Per User Limit</label>
                        <input type="number" name="usage_limit_per_user" class="form-control" placeholder="e.g., 1">
                        <small class="text-muted">Times per customer</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <div class="form-check">
                            <input type="checkbox" name="active" class="form-check-input" id="active" checked>
                            <label class="form-check-label" for="active">Active</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Stackable</label>
                        <div class="form-check">
                            <input type="checkbox" name="stackable" class="form-check-input" id="stackable" checked>
                            <label class="form-check-label" for="stackable">Can combine with others</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Exclusive</label>
                        <div class="form-check">
                            <input type="checkbox" name="exclusive" class="form-check-input" id="exclusive">
                            <label class="form-check-label" for="exclusive">Cannot combine with others</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Auto Apply</label>
                        <div class="form-check">
                            <input type="checkbox" name="auto_apply" class="form-check-input" id="auto_apply" checked>
                            <label class="form-check-label" for="auto_apply">Apply automatically</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-success"><i class="fas fa-plus"></i> Add Offer</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Existing Offers Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list"></i> Existing Offers</h5>
            </div>
            <div class="card-body">
                <?php if (empty($offers)): ?>
                    <div class="alert alert-info text-center">No offers found. Create your first offer using the form above.</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Type</th>
                                <th>Code</th>
                                <th>Rule</th>
                                <th>Value</th>
                                <th>Min Qty</th>
                                <th>Min Spend</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Free Ship</th>
                                <th>Start</th>
                                <th>End</th>
                                <th>Max Uses</th>
                                <th>Per User</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($offers as $o): ?>
                            <tr>
                                <?php if ($edit_id === (int)$o['id']): ?>
                                <form method="post" class="align-middle">
                                    <input type="hidden" name="edit_id" value="<?= $o['id'] ?>">
                                    <td><input type="text" name="name" class="form-control" value="<?= htmlspecialchars($o['name']) ?>" required></td>
                                    <td><input type="text" name="description" class="form-control" value="<?= htmlspecialchars($o['description']) ?>"></td>
                                    <td>
                                        <select name="type" class="form-select">
                                            <option value="auto" <?= $o['type']==='auto'?'selected':'' ?>>Auto</option>
                                            <option value="coupon" <?= $o['type']==='coupon'?'selected':'' ?>>Coupon</option>
                                        </select>
                                    </td>
                                    <td><input type="text" name="code" class="form-control" value="<?= htmlspecialchars($o['code']) ?>"></td>
                                    <td>
                                        <select name="offer_rule" class="form-select">
                                            <option value="percent_off" <?= $o['offer_rule']==='percent_off'?'selected':'' ?>>% Off</option>
                                            <option value="amount_off" <?= $o['offer_rule']==='amount_off'?'selected':'' ?>>Amount Off</option>
                                            <option value="buy_x_get_y_percent" <?= $o['offer_rule']==='buy_x_get_y_percent'?'selected':'' ?>>Buy X Get Y% Off</option>
                                            <option value="buy_x_get_y_free" <?= $o['offer_rule']==='buy_x_get_y_free'?'selected':'' ?>>Buy X Get Y Free</option>
                                            <option value="free_shipping" <?= $o['offer_rule']==='free_shipping'?'selected':'' ?>>Free Shipping</option>
                                            <option value="product_discount" <?= $o['offer_rule']==='product_discount'?'selected':'' ?>>Product Discount</option>
                                            <option value="category_discount" <?= $o['offer_rule']==='category_discount'?'selected':'' ?>>Category Discount</option>
                                            <option value="first_order" <?= $o['offer_rule']==='first_order'?'selected':'' ?>>First Order</option>
                                        </select>
                                    </td>
                                    <td><input type="number" step="0.01" name="value" class="form-control" value="<?= htmlspecialchars($o['value']) ?>"></td>
                                    <td><input type="number" name="min_quantity" class="form-control" value="<?= htmlspecialchars($o['min_quantity']) ?>"></td>
                                    <td><input type="number" step="0.01" name="min_spend" class="form-control" value="<?= htmlspecialchars($o['min_spend']) ?>"></td>
                                    <td>
                                        <select name="applies_to_product_id" class="form-select">
                                            <option value="">All Products</option>
                                            <?php foreach ($products as $prod): ?>
                                                <option value="<?= $prod['id'] ?>" <?= $o['applies_to_product_id']==$prod['id']?'selected':'' ?>><?= htmlspecialchars($prod['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="applies_to_category_id" class="form-select">
                                            <option value="">All Categories</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?= $cat['id'] ?>" <?= $o['applies_to_category_id']==$cat['id']?'selected':'' ?>><?= htmlspecialchars($cat['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="hidden" name="free_shipping" value="0">
                                        <input type="checkbox" name="free_shipping" value="1" <?= $o['free_shipping'] ? 'checked' : '' ?>>
                                    </td>
                                    <td><input type="date" name="start_date" class="form-control" value="<?= $o['start_date'] ? date('Y-m-d', strtotime($o['start_date'])) : '' ?>"></td>
                                    <td><input type="date" name="end_date" class="form-control" value="<?= $o['end_date'] ? date('Y-m-d', strtotime($o['end_date'])) : '' ?>"></td>
                                    <td><input type="number" name="usage_limit" class="form-control" value="<?= htmlspecialchars($o['usage_limit']) ?>"></td>
                                    <td><input type="number" name="usage_limit_per_user" class="form-control" value="<?= htmlspecialchars($o['usage_limit_per_user']) ?>"></td>
                                    <td>
                                        <input type="hidden" name="active" value="0">
                                        <input type="checkbox" name="active" value="1" <?= $o['active'] ? 'checked' : '' ?>>
                                    </td>
                                    <td class="d-flex gap-1">
                                        <button class="btn btn-success btn-sm">Save</button>
                                        <a href="offers.php" class="btn btn-secondary btn-sm">Cancel</a>
                                    </td>
                                </form>
                                <?php else: ?>
                                <td><?= htmlspecialchars($o['name']) ?></td>
                                <td><?= htmlspecialchars($o['description']) ?></td>
                                <td><span class="badge bg-<?= $o['type']==='auto'?'success':'warning' ?>"><?= ucfirst($o['type']) ?></span></td>
                                <td><?= htmlspecialchars($o['code']) ?: '-' ?></td>
                                <td><?= ucwords(str_replace('_', ' ', $o['offer_rule'])) ?></td>
                                <td><?= $o['value'] ? $o['value'] . ($o['offer_rule']==='percent_off'?'%':' TND') : '-' ?></td>
                                <td><?= $o['min_quantity'] ?: '-' ?></td>
                                <td><?= $o['min_spend'] ? $o['min_spend'] . ' TND' : '-' ?></td>
                                <td>
                                    <?php 
                                    if ($o['applies_to_product_id']) {
                                        foreach ($products as $prod) {
                                            if ($prod['id'] == $o['applies_to_product_id']) {
                                                echo htmlspecialchars($prod['name']);
                                                break;
                                            }
                                        }
                                    } else {
                                        echo 'All Products';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php 
                                    if ($o['applies_to_category_id']) {
                                        foreach ($categories as $cat) {
                                            if ($cat['id'] == $o['applies_to_category_id']) {
                                                echo htmlspecialchars($cat['name']);
                                                break;
                                            }
                                        }
                                    } else {
                                        echo 'All Categories';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php if ($o['free_shipping']): ?>
                                        <span class="badge bg-success">Yes</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">No</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $o['start_date'] ? date('Y-m-d', strtotime($o['start_date'])) : '-' ?></td>
                                <td><?= $o['end_date'] ? date('Y-m-d', strtotime($o['end_date'])) : '-' ?></td>
                                <td><?= $o['usage_limit'] ?: '∞' ?></td>
                                <td><?= $o['usage_limit_per_user'] ?: '∞' ?></td>
                                <td>
                                    <?php if ($o['active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="d-flex gap-1">
                                    <a href="offers_edit.php?id=<?= $o['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                                    <form method="post" onsubmit="return confirm('Delete this offer?')" style="display:inline;">
                                        <input type="hidden" name="delete_id" value="<?= $o['id'] ?>">
                                        <button class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Examples Section -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-lightbulb"></i> Common Offer Examples</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Percentage Discounts:</h6>
                        <ul>
                            <li><strong>10% off all orders:</strong> Rule: % Off, Value: 10</li>
                            <li><strong>20% off t-shirts:</strong> Rule: % Off, Value: 20, Category: T-shirts</li>
                            <li><strong>15% off first order:</strong> Rule: First Order, Value: 15</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>Buy X Get Y Offers:</h6>
                        <ul>
                            <li><strong>Buy 2 get 10% off:</strong> Rule: Buy X Get Y% Off, Min Qty: 2, Value: 10</li>
                            <li><strong>Buy 3 get 1 free:</strong> Rule: Buy X Get Y Free, Min Qty: 3, Value: 1</li>
                        </ul>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-md-6">
                        <h6>Fixed Amount Discounts:</h6>
                        <ul>
                            <li><strong>20 TND off orders over 100 TND:</strong> Rule: Amount Off, Value: 20, Min Spend: 100</li>
                            <li><strong>5 TND off all caps:</strong> Rule: Amount Off, Value: 5, Product: Cap</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>Shipping & Special Offers:</h6>
                        <ul>
                            <li><strong>Free shipping over 50 TND:</strong> Rule: Free Shipping, Min Spend: 50, Free Ship: ✓</li>
                            <li><strong>SUMMER20 coupon:</strong> Type: Coupon, Code: SUMMER20, Rule: % Off, Value: 20</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
// Dynamic help text based on selected offer rule
document.getElementById('offer_rule').addEventListener('change', function() {
    const valueHelp = document.getElementById('value_help');
    const rule = this.value;
    
    const helpTexts = {
        'percent_off': 'Percentage discount (e.g., 10 = 10% off)',
        'amount_off': 'Fixed amount in TND (e.g., 20 = 20 TND off)',
        'buy_x_get_y_percent': 'Percentage off when buying X items (e.g., 15 = 15% off)',
        'buy_x_get_y_free': 'Number of free items (e.g., 1 = 1 free item)',
        'free_shipping': 'Not used for free shipping rule',
        'product_discount': 'Percentage off specific product (e.g., 25 = 25% off)',
        'category_discount': 'Percentage off category (e.g., 20 = 20% off)',
        'first_order': 'Percentage off first order (e.g., 10 = 10% off)'
    };
    
    valueHelp.textContent = helpTexts[rule] || 'Percentage or amount';
});
</script>
<script>
// Toggle code / auto-apply UI based on selected type
function syncOfferTypeUI() {
    var typeSel = document.querySelector('select[name="type"]');
    var codeInput = document.querySelector('input[name="code"]');
    var autoApply = document.querySelector('input[name="auto_apply"]');
    if (!typeSel || !codeInput || !autoApply) return;
    if (typeSel.value === 'coupon') {
        // require/enable code, disable auto apply
        codeInput.removeAttribute('disabled');
        autoApply.checked = false;
        autoApply.setAttribute('disabled', 'disabled');
    } else {
        // auto type: allow auto_apply, clear and disable code field
        codeInput.value = '';
        codeInput.setAttribute('disabled', 'disabled');
        autoApply.removeAttribute('disabled');
    }
}
document.addEventListener('DOMContentLoaded', function() {
    var typeSel = document.querySelector('select[name="type"]');
    if (typeSel) {
        typeSel.addEventListener('change', syncOfferTypeUI);
        syncOfferTypeUI();
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?> 