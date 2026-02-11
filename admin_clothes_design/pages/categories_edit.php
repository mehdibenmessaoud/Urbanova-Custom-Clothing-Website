<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: categories.php'); exit; }
$stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
$stmt->execute([$id]);
$cat = $stmt->fetch();
if (!$cat) { header('Location: categories.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if (!$name || !$slug) {
        $error = 'Name and slug are required.';
    } else {
        $stmt = $pdo->prepare('UPDATE categories SET name=?, slug=?, description=? WHERE id=?');
        if ($stmt->execute([$name, $slug, $description, $id])) {
            require_once __DIR__ . '/../includes/log.php';
            log_admin_action($_SESSION['admin_id'], 'update', 'category', $id, 'Updated category: ' . $name);
            $_SESSION['flash_message'] = 'Category updated successfully!';
            $_SESSION['flash_type'] = 'success';
            header('Location: categories.php?success=1');
            exit;
        }
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <h1 class="mb-4">Edit Category</h1>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post" class="row g-3" autocomplete="off">
            <div class="col-md-6">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($cat['name']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Slug</label>
                <input type="text" name="slug" class="form-control" value="<?= htmlspecialchars($cat['slug']) ?>" required>
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control"><?= htmlspecialchars($cat['description']) ?></textarea>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Update Category</button>
                <a href="categories.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
