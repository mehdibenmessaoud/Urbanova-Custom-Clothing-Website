<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../../includes/email_helper.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: reports.php'); exit; }
$stmt = $pdo->prepare('SELECT dr.*, d.*, dr.id as report_id, dr.status as report_status, dr.admin_notes as report_admin_notes, dr.created_at as report_created_at, dr.updated_at as report_updated_at, d.id as design_id, d.user_id as owner_id, u.username as reporter_name, owner.username as owner_name, owner.banned as owner_banned FROM design_reports dr JOIN designs d ON dr.design_id = d.id JOIN users u ON dr.reporter_id = u.id JOIN users owner ON d.user_id = owner.id WHERE dr.id = ?');
$stmt->execute([$id]);
$report = $stmt->fetch();
if (!$report) { header('Location: reports.php'); exit; }
$error = '';
$success = '';
// Handle status/admin notes/answer/ban actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['ban_owner'])) {
        $new_status = $report['owner_banned'] ? 0 : 1;
        $stmt = $pdo->prepare('UPDATE users SET banned = ? WHERE id = ?');
        $stmt->execute([$new_status, $report['owner_id']]);
        $_SESSION['flash_message'] = $new_status ? 'Owner banned.' : 'Owner unbanned.';
        $_SESSION['flash_type'] = 'success';
        header('Location: reports_view.php?id=' . $id);
        exit;
    } elseif (isset($_POST['answer_reporter'])) {
        $admin_notes = trim($_POST['admin_notes'] ?? '');
        $stmt = $pdo->prepare('UPDATE design_reports SET admin_notes=? WHERE id=?');
        $stmt->execute([$admin_notes, $id]);
        // Send email to reporter
        $reporter_stmt = $pdo->prepare('SELECT email, username FROM users WHERE id = ?');
        $reporter_stmt->execute([$report['reporter_id']]);
        $reporter = $reporter_stmt->fetch();
        if ($reporter && $reporter['email']) {
            $emailHelper = new EmailHelper();
            $subject = 'Response to your report on design #' . $report['design_id'];
            $body = '<p>Hello ' . htmlspecialchars($reporter['username']) . ',</p>' .
                '<p>Your report on the design <b>' . htmlspecialchars($report['name']) . '</b> has received a response from the admin:</p>' .
                '<blockquote style="background:#f8f9fa;padding:1em;border-left:4px solid #6366f1;">' . nl2br(htmlspecialchars($admin_notes)) . '</blockquote>' .
                '<p>Thank you for helping us keep the community safe and high quality.</p>' .
                '<p>Best regards,<br>' . SITE_NAME . ' Team</p>';
            $emailHelper->sendEmail($reporter['email'], $subject, $body, true);
        }
        $_SESSION['flash_message'] = 'Response sent to reporter (saved in admin notes and emailed).';
        $_SESSION['flash_type'] = 'success';
        header('Location: reports_view.php?id=' . $id);
        exit;
    } else {
        $status = $_POST['status'] ?? $report['report_status'];
        $admin_notes = trim($_POST['admin_notes'] ?? $report['report_admin_notes']);
        if (!in_array($status, ['pending', 'reviewed', 'resolved', 'dismissed'])) {
            $error = 'Invalid status.';
        } else {
            $stmt = $pdo->prepare('UPDATE design_reports SET status=?, admin_notes=? WHERE id=?');
            $stmt->execute([$status, $admin_notes, $id]);
            $_SESSION['flash_message'] = 'Report updated successfully!';
            $_SESSION['flash_type'] = 'success';
            header('Location: reports_view.php?id=' . $id);
            exit;
        }
    }
}
include __DIR__ . '/../includes/header.php';
?>
<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <h1 class="mb-4">View Report #<?= $report['report_id'] ?></h1>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if (!empty($_SESSION['flash_message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($_SESSION['flash_type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['flash_message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
        <?php endif; ?>
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-2xl transition-all duration-200 border border-gray-200 flex flex-col h-full product-card relative cursor-pointer mb-3" onclick="window.open('/design-preview.php?id=<?= $report['design_id'] ?>', '_blank')">
                    <div class="p-4 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="text-lg font-semibold text-gray-800 mb-0 truncate" style="margin-bottom: 0;" title="<?= htmlspecialchars($report['name']) ?>">
                                    <?php
                                        $words = explode(' ', htmlspecialchars($report['name']));
                                        if (count($words) > 3) {
                                            echo implode(' ', array_slice($words, 0, 3)) . '...';
                                        } else {
                                            echo htmlspecialchars($report['name']);
                                        }
                                    ?>
                                </h3>
                            </div>
                            <div class="text-sm text-gray-500 mb-3" style="margin-top: 0.5rem;">by <?= htmlspecialchars($report['owner_name']) ?></div>
                            <div class="mb-2 flex gap-2 flex-wrap">
                                <span class="badge bg-primary product-badge">
                                    <i class="fas fa-tshirt"></i> <?= ucfirst($report['product_type']) ?>
                                </span>
                                <span class="badge bg-secondary product-badge">
                                    <?= ucfirst($report['color']) ?> - <?= strtoupper($report['size']) ?>
                                </span>
                            </div>
                            <div class="mb-3 flex justify-center">
                                <img src="/Urbanova/<?= ltrim($report['front_preview'] ?? '', '/') ?>" alt="Design Preview" class="rounded shadow-sm border border-gray-100" style="max-width:180px;max-height:180px;background:#f8f9fa;object-fit:contain;">
                            </div>
                            <div class="mb-2 text-center">
                                <span class="text-indigo-600 font-bold text-xl">$<?= number_format($report['price'], 2) ?></span>
                            </div>
                            <div class="mb-2 text-center">
                                <span class="badge bg-<?= $report['editable_by_others'] ? 'success' : 'secondary' ?>">
                                    <?= $report['editable_by_others'] ? 'Editable by Others' : 'Not Editable' ?>
                                </span>
                            </div>
                        </div>
                        <div class="flex gap-2 mt-2 justify-center" onclick="event.stopPropagation();">
                            <a href="designs_edit.php?id=<?= $report['design_id'] ?>" class="btn btn-outline-primary btn-sm flex-1">Edit</a>
                            <form method="post" class="d-inline">
                                <button type="submit" name="ban_owner" class="btn btn-outline-warning btn-sm flex-1" onclick="return confirm('Are you sure you want to <?= $report['owner_banned'] ? 'unban' : 'ban' ?> this user?');">
                                    <?= $report['owner_banned'] ? 'Unban Owner' : 'Ban Owner' ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-header">Report Details</div>
                    <div class="card-body">
                        <p><b>Reporter:</b> <?= htmlspecialchars($report['reporter_name']) ?></p>
                        <p><b>Reason:</b> <?= htmlspecialchars($report['reason']) ?></p>
                        <p><b>Details:</b> <?= nl2br(htmlspecialchars($report['details'])) ?></p>
                        <p><b>Status:</b> <span class="badge bg-<?= $report['report_status']==='pending'?'warning':($report['report_status']==='resolved'?'success':($report['report_status']==='dismissed'?'danger':'info')) ?>"><?= htmlspecialchars(ucfirst($report['report_status'])) ?></span></p>
                        <p><b>Created:</b> <?= htmlspecialchars($report['report_created_at']) ?></p>
                        <p><b>Updated:</b> <?= htmlspecialchars($report['report_updated_at']) ?></p>
                    </div>
                </div>
                <form method="post" class="mb-3">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="pending" <?= $report['report_status']==='pending'?'selected':'' ?>>Pending</option>
                            <option value="reviewed" <?= $report['report_status']==='reviewed'?'selected':'' ?>>Reviewed</option>
                            <option value="resolved" <?= $report['report_status']==='resolved'?'selected':'' ?>>Resolved</option>
                            <option value="dismissed" <?= $report['report_status']==='dismissed'?'selected':'' ?>>Dismissed</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Admin Notes / Answer to Reporter</label>
                        <textarea name="admin_notes" class="form-control" rows="4"><?= htmlspecialchars($report['report_admin_notes']) ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Update Report</button>
                    <button type="submit" name="answer_reporter" class="btn btn-info ms-2">Send Answer to Reporter</button>
                    <a href="reports.php" class="btn btn-secondary ms-2">Back</a>
                </form>
            </div>
        </div>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
