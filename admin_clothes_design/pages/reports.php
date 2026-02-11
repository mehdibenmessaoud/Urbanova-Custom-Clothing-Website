<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$status = $_GET['status'] ?? '';
$where = '1';
$params = [];
if ($status && in_array($status, ['pending', 'reviewed', 'resolved', 'dismissed'])) {
    $where .= ' AND dr.status = ?';
    $params[] = $status;
}
$stmt = $pdo->prepare("SELECT dr.*, d.name as design_name, u.username as reporter_name FROM design_reports dr JOIN designs d ON dr.design_id = d.id JOIN users u ON dr.reporter_id = u.id WHERE $where ORDER BY dr.created_at DESC");
$stmt->execute($params);
$reports = $stmt->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">Design Reports</h1>
        </div>
        <form class="row g-3 mb-3" method="get">
            <div class="col-md-3">
                <select class="form-select" name="status">
                    <option value="">All Statuses</option>
                    <option value="pending" <?= $status==='pending'?'selected':'' ?>>Pending</option>
                    <option value="reviewed" <?= $status==='reviewed'?'selected':'' ?>>Reviewed</option>
                    <option value="resolved" <?= $status==='resolved'?'selected':'' ?>>Resolved</option>
                    <option value="dismissed" <?= $status==='dismissed'?'selected':'' ?>>Dismissed</option>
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
                        <th>Design</th>
                        <th>Reporter</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($reports as $report): ?>
                    <tr>
                        <td><?= $report['id'] ?></td>
                        <td><?= htmlspecialchars($report['design_name']) ?></td>
                        <td><?= htmlspecialchars($report['reporter_name']) ?></td>
                        <td><?= htmlspecialchars($report['reason']) ?></td>
                        <td><span class="badge bg-<?= $report['status']==='pending'?'warning':($report['status']==='resolved'?'success':($report['status']==='dismissed'?'danger':'info')) ?>"><?= htmlspecialchars(ucfirst($report['status'])) ?></span></td>
                        <td><?= date('Y-m-d', strtotime($report['created_at'])) ?></td>
                        <td>
                            <a href="reports_view.php?id=<?= $report['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$reports): ?>
                    <tr><td colspan="7" class="text-center">No reports found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
