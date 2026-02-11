<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';
$pdo = (new Database())->getPdo();
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) { header('Location: offers.php'); exit; }

// Fetch offer
$stmt = $pdo->prepare('SELECT * FROM offers WHERE id = ?');
$stmt->execute([$id]);
$offer = $stmt->fetch();
if (!$offer) { header('Location: offers.php'); exit; }

$products = $pdo->query('SELECT id, name FROM products ORDER BY name')->fetchAll();
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = [
        'name' => trim($_POST['name'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'type' => $_POST['type'] ?? 'auto',
        'code' => trim($_POST['code'] ?? ''),
        'offer_rule' => $_POST['offer_rule'] ?? 'percent_off',
        'value' => $_POST['value'] !== '' ? floatval($_POST['value']) : 0,
        'min_quantity' => $_POST['min_quantity'] !== '' ? intval($_POST['min_quantity']) : 0,
        'min_spend' => $_POST['min_spend'] !== '' ? floatval($_POST['min_spend']) : 0,
        'applies_to_product_id' => $_POST['applies_to_product_id'] !== '' ? intval($_POST['applies_to_product_id']) : 0,
        'applies_to_category_id' => $_POST['applies_to_category_id'] !== '' ? intval($_POST['applies_to_category_id']) : 0,
        'free_shipping' => ($_POST['free_shipping'] ?? '0') == '1' ? 1 : 0,
        'start_date' => $_POST['start_date'] ?? '',
        'end_date' => $_POST['end_date'] ?? '',
        'usage_limit' => $_POST['usage_limit'] !== '' ? intval($_POST['usage_limit']) : 0,
        'usage_limit_per_user' => $_POST['usage_limit_per_user'] !== '' ? intval($_POST['usage_limit_per_user']) : 0,
        'active' => ($_POST['active'] ?? '0') == '1' ? 1 : 0,
        'stackable' => ($_POST['stackable'] ?? '0') == '1' ? 1 : 0,
        'exclusive' => ($_POST['exclusive'] ?? '0') == '1' ? 1 : 0,
        'auto_apply' => ($_POST['auto_apply'] ?? '0') == '1' ? 1 : 0,
    ];
    $set = '';
    foreach ($fields as $k => $v) $set .= "$k=?, ";
    $set = rtrim($set, ', ');
    $stmt = $pdo->prepare("UPDATE offers SET $set WHERE id=?");
    $stmt->execute(array_merge(array_values($fields), [$id]));
    header('Location: offers.php');
    exit;
}
?>
<div class="container my-5">
    <h1 class="mb-4">Edit Offer</h1>
    <form method="post" class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Offer Name *</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($offer['name']) ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Description</label>
            <input type="text" name="description" class="form-control" value="<?= htmlspecialchars($offer['description']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Type</label>
            <select name="type" class="form-select">
                <option value="auto" <?= $offer['type']==='auto'?'selected':'' ?>>Auto Apply</option>
                <option value="coupon" <?= $offer['type']==='coupon'?'selected':'' ?>>Coupon Code</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Coupon Code</label>
            <input type="text" name="code" class="form-control" value="<?= htmlspecialchars($offer['code']) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Offer Rule *</label>
            <select name="offer_rule" class="form-select">
                <option value="percent_off" <?= $offer['offer_rule']==='percent_off'?'selected':'' ?>>% Off</option>
                <option value="amount_off" <?= $offer['offer_rule']==='amount_off'?'selected':'' ?>>Amount Off (TND)</option>
                <option value="buy_x_get_y_percent" <?= $offer['offer_rule']==='buy_x_get_y_percent'?'selected':'' ?>>Buy X Get Y% Off</option>
                <option value="buy_x_get_y_free" <?= $offer['offer_rule']==='buy_x_get_y_free'?'selected':'' ?>>Buy X Get Y Free</option>
                <option value="free_shipping" <?= $offer['offer_rule']==='free_shipping'?'selected':'' ?>>Free Shipping</option>
                <option value="product_discount" <?= $offer['offer_rule']==='product_discount'?'selected':'' ?>>Product Discount</option>
                <option value="category_discount" <?= $offer['offer_rule']==='category_discount'?'selected':'' ?>>Category Discount</option>
                <option value="first_order" <?= $offer['offer_rule']==='first_order'?'selected':'' ?>>First Order</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Value</label>
            <input type="number" step="0.01" name="value" class="form-control" value="<?= htmlspecialchars($offer['value']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Min Quantity</label>
            <input type="number" name="min_quantity" class="form-control" value="<?= htmlspecialchars($offer['min_quantity']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Min Spend (TND)</label>
            <input type="number" step="0.01" name="min_spend" class="form-control" value="<?= htmlspecialchars($offer['min_spend']) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Applies to Product</label>
            <select name="applies_to_product_id" class="form-select">
                <option value="">All Products</option>
                <?php foreach ($products as $prod): ?>
                    <option value="<?= $prod['id'] ?>" <?= $offer['applies_to_product_id']==$prod['id']?'selected':'' ?>><?= htmlspecialchars($prod['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Applies to Category</label>
            <select name="applies_to_category_id" class="form-select">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $offer['applies_to_category_id']==$cat['id']?'selected':'' ?>><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Free Shipping</label><br>
            <input type="hidden" name="free_shipping" value="0">
            <input type="checkbox" name="free_shipping" value="1" <?= $offer['free_shipping'] ? 'checked' : '' ?>>
        </div>
        <div class="col-md-2">
            <label class="form-label">Start Date</label>
            <input type="date" name="start_date" class="form-control" value="<?= $offer['start_date'] ? date('Y-m-d', strtotime($offer['start_date'])) : '' ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">End Date</label>
            <input type="date" name="end_date" class="form-control" value="<?= $offer['end_date'] ? date('Y-m-d', strtotime($offer['end_date'])) : '' ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Max Uses</label>
            <input type="number" name="usage_limit" class="form-control" value="<?= htmlspecialchars($offer['usage_limit']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Per User Limit</label>
            <input type="number" name="usage_limit_per_user" class="form-control" value="<?= htmlspecialchars($offer['usage_limit_per_user']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label><br>
            <input type="hidden" name="active" value="0">
            <input type="checkbox" name="active" value="1" <?= $offer['active'] ? 'checked' : '' ?>> Active
        </div>
        <div class="col-md-2">
            <label class="form-label">Stackable</label><br>
            <input type="hidden" name="stackable" value="0">
            <input type="checkbox" name="stackable" value="1" <?= $offer['stackable'] ? 'checked' : '' ?>> Stackable
        </div>
        <div class="col-md-2">
            <label class="form-label">Exclusive</label><br>
            <input type="hidden" name="exclusive" value="0">
            <input type="checkbox" name="exclusive" value="1" <?= $offer['exclusive'] ? 'checked' : '' ?>> Exclusive
        </div>
        <div class="col-md-2">
            <label class="form-label">Auto Apply</label><br>
            <input type="hidden" name="auto_apply" value="0">
            <input type="checkbox" name="auto_apply" value="1" <?= $offer['auto_apply'] ? 'checked' : '' ?>> Auto Apply
        </div>
        <div class="col-12 mt-3">
            <button class="btn btn-success">Save Changes</button>
            <a href="offers.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 