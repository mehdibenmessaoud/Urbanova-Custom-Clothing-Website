<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: custom_designs.php'); exit; }
$stmt = $pdo->prepare('SELECT * FROM custom_designs WHERE id = ?');
$stmt->execute([$id]);
$cd = $stmt->fetch();
if (!$cd) { header('Location: custom_designs.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    if (!$name) {
        $error = 'Name is required.';
    } else {
        $stmt = $pdo->prepare('UPDATE custom_designs SET name=? WHERE id=?');
        $stmt->execute([$name, $id]);
        $_SESSION['flash_message'] = 'Custom design updated successfully!';
        $_SESSION['flash_type'] = 'success';
        header('Location: custom_designs.php');
        exit;
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <h1 class="mb-4">Edit Custom Design</h1>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post" class="row g-3" autocomplete="off">
            <div class="col-md-6">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($cd['name']) ?>" required>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Update Custom Design</button>
                <a href="custom_designs.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
