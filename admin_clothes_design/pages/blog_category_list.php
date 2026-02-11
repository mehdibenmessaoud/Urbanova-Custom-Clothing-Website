<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();

$categories = $pdo->query('SELECT * FROM blog_categories ORDER BY name ASC')->fetchAll();
$active = 'blog_categories';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<div class="container my-5">
    <h1>Blog Categories</h1>
    <a href="blog_category_create.php" class="btn btn-success mb-3">➕ New Category</a>
    <table class="table table-bordered table-hover">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Slug</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $cat): ?>
            <tr>
                <td><?= $cat['id'] ?></td>
                <td><?= htmlspecialchars($cat['name']) ?></td>
                <td><?= htmlspecialchars($cat['slug']) ?></td>
                <td><?= htmlspecialchars($cat['description']) ?></td>
                <td>
                    <a href="blog_category_edit.php?id=<?= $cat['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                    <a href="blog_category_delete.php?id=<?= $cat['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this category?')">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include '../includes/footer.php'; ?> 
