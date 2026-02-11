<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();

$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if (!$name || !$slug) {
        $error = 'Name and slug are required.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO blog_categories (name, slug, description, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())');
        if ($stmt->execute([$name, $slug, $description])) {
            $success = 'Category created successfully!';
        } else {
            $error = 'Failed to create category.';
        }
    }
}
$active = 'blog_categories';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<div class="container my-5">
    <h1>Create Blog Category</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <form method="post" class="row g-3">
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
            <textarea name="description" class="form-control" rows="3"></textarea>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary">Create Category</button>
        </div>
    </form>
</div>
<?php include '../includes/footer.php'; ?> 
