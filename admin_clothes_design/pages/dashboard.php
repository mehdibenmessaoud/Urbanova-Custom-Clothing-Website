<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$active = 'dashboard';
$pdo = (new Database())->getPdo();

// Stats
$total_users = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$verified_users = $pdo->query('SELECT COUNT(*) FROM users WHERE email_verified=1')->fetchColumn();
$total_products = $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$total_orders = $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$total_revenue = $pdo->query('SELECT SUM(total_amount) FROM orders WHERE payment_status="paid"')->fetchColumn() ?: 0;
$pending_orders = $pdo->query('SELECT COUNT(*) FROM orders WHERE status="pending"')->fetchColumn();
$low_stock = $pdo->query('SELECT COUNT(*) FROM products WHERE stock < 10')->fetchColumn();
$total_designs = $pdo->query('SELECT COUNT(*) FROM designs')->fetchColumn();

// Best sellers
$best_sellers = $pdo->query('SELECT name, SUM(quantity) as sold FROM order_items LEFT JOIN products ON order_items.product_id=products.id GROUP BY product_id, name ORDER BY sold DESC LIMIT 5')->fetchAll();

// Orders over last 6 months
$orders_chart = $pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count FROM orders GROUP BY month ORDER BY month DESC LIMIT 6")->fetchAll();
$orders_chart = array_reverse($orders_chart);
$chart_labels = array_column($orders_chart, 'month');
$chart_data = array_column($orders_chart, 'count');

// Recent activity
$recent_activity = $pdo->query('SELECT l.*, u.username FROM admin_logs l LEFT JOIN users u ON l.admin_id=u.id ORDER BY l.created_at DESC LIMIT 8')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <h1 class="mb-4">Dashboard</h1>
        <div class="row g-4 mb-4">
            <div class="col-md-2">
                <div class="card text-center">
                    <div class="card-body">
                        <h6 class="card-title">Users</h6>
                        <p class="display-6"><?= $total_users ?></p>
                        <div class="small text-success">Verified: <?= $verified_users ?></div>
                        <a href="users.php" class="btn btn-link btn-sm">Manage</a>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card text-center">
                    <div class="card-body">
                        <h6 class="card-title">Products</h6>
                        <p class="display-6"><?= $total_products ?></p>
                        <div class="small text-danger">Low stock: <?= $low_stock ?></div>
                        <a href="products.php" class="btn btn-link btn-sm">Manage</a>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card text-center">
                    <div class="card-body">
                        <h6 class="card-title">Orders</h6>
                        <p class="display-6"><?= $total_orders ?></p>
                        <div class="small text-warning">Pending: <?= $pending_orders ?></div>
                        <a href="orders.php" class="btn btn-link btn-sm">Manage</a>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card text-center">
                    <div class="card-body">
                        <h6 class="card-title">Designs</h6>
                        <p class="display-6"><?= $total_designs ?></p>
                        <a href="designs.php" class="btn btn-link btn-sm">Manage</a>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card text-center">
                    <div class="card-body">
                        <h6 class="card-title">Revenue</h6>
                        <p class="display-6">$<?= number_format($total_revenue,2) ?></p>
                        <a href="orders.php" class="btn btn-link btn-sm">View Orders</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="row g-4 mb-4">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Orders Over Time</h5>
                        <canvas id="ordersChart" height="100"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Best Sellers</h5>
                        <ul class="list-group">
                            <?php foreach ($best_sellers as $row): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?= htmlspecialchars($row['name'] ?? '') ?>
                                    <span class="badge bg-primary rounded-pill"><?= $row['sold'] ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Recent Activity</h5>
                <ul class="list-group list-group-flush">
                    <?php foreach ($recent_activity as $log): ?>
                        <li class="list-group-item">
                            <span class="fw-bold"><?= htmlspecialchars($log['username'] ?? $log['admin_id']) ?></span>
                            <?= htmlspecialchars($log['action']) ?>
                            <?= htmlspecialchars($log['entity']) ?>
                            <?php if ($log['entity_id']): ?>#<?= $log['entity_id'] ?><?php endif; ?>
                            <span class="text-muted small ms-2"><?= htmlspecialchars($log['created_at']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('ordersChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode($chart_labels) ?>,
        datasets: [{
            label: 'Orders',
            data: <?= json_encode($chart_data) ?>,
            borderColor: '#0d6efd',
            backgroundColor: 'rgba(13,110,253,0.1)',
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } }
    }
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
