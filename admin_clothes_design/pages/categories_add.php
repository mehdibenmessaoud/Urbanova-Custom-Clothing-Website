<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
require_once __DIR__ . '/../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if (!$name || !$slug) {
        $error = 'Name and slug are required.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM categories WHERE slug = ?');
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            $error = 'Slug already exists.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO categories (name, slug, description, created_at) VALUES (?, ?, ?, NOW())');
            if ($stmt->execute([$name, $slug, $description])) {
                require_once __DIR__ . '/../includes/log.php';
                log_admin_action($_SESSION['admin_id'], 'create', 'category', $pdo->lastInsertId(), 'Created category: ' . $name);
                $_SESSION['flash_message'] = 'Category added successfully!';
                $_SESSION['flash_type'] = 'success';
                header('Location: categories.php?success=1');
                exit;
            }
        }
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <h1 class="mb-4">Add Category</h1>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post" class="row g-3" autocomplete="off">
            <div class="col-md-6">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Slug</label>
                <input type="text" name="slug" class="form-control" required>
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control"></textarea>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Add Category</button>
                <a href="categories.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
