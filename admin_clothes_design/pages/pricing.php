<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';
$pdo = (new Database())->getPdo();
// Fetch global design pricing values
$pricing = $pdo->query('SELECT base_design_price, per_image_price, per_side_price FROM global_design_pricing LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$base_design_price = $pricing['base_design_price'];
$per_image_price = $pricing['per_image_price'];
$per_side_price = $pricing['per_side_price'];
$products = $pdo->query('SELECT id, name, price FROM products ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="container py-4">
<?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <h1 class="mb-4">Pricing Management</h1>
    <a href="global_pricing_edit.php" class="btn btn-warning mb-3">Edit Global Design Pricing</a>
    <div class="row justify-content-center mb-4">
        <div class="col-md-8">
            <div class="card shadow-sm mb-3">
                <div class="card-body text-center">
                    <h5 class="card-title mb-3">Design Pricing (applies to all products)</h5>
                    <div class="row mb-2">
                        <div class="col">
                            <div class="fw-bold">Base Design Price</div>
                            <div><?= number_format($base_design_price, 2) ?> TND</div>
                        </div>
                        <div class="col">
                            <div class="fw-bold">Per Image Price</div>
                            <div><?= number_format($per_image_price, 2) ?> TND</div>
                        </div>
                        <div class="col">
                            <div class="fw-bold">Per Side Price</div>
                            <div><?= number_format($per_side_price, 2) ?> TND</div>
                        </div>
                    </div>
                    <div class="alert alert-info mt-3 mb-0">
                        <b>Final Price = Product Price + Base Design Price + (Per Image Price × #images) + (Per Side Price × #sides) - Discounts/Coupons</b>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-3">Product Prices</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th>Product Price (TND)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $prod): ?>
                                <tr>
                                    <td><?= htmlspecialchars($prod['name']) ?></td>
                                    <td><?= number_format($prod['price'], 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="text-center mt-4 text-muted">To manage discounts and coupons, visit the <a href="discounts.php">Discounts & Coupons</a> page.</div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
