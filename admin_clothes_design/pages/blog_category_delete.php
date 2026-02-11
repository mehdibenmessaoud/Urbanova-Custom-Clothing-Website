<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: blog_category_list.php');
    exit();
}

$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('DELETE FROM blog_categories WHERE id = ?');
    if ($stmt->execute([$id])) {
        $success = 'Category deleted successfully!';
        header('Location: blog_category_list.php?deleted=1');
        exit();
    } else {
        $error = 'Failed to delete category.';
    }
}
$stmt = $pdo->prepare('SELECT * FROM blog_categories WHERE id = ?');
$stmt->execute([$id]);
$cat = $stmt->fetch();
if (!$cat) {
    header('Location: blog_category_list.php');
    exit();
}
$active = 'blog_categories';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<div class="container my-5">
    <h1>Delete Blog Category</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <div class="alert alert-warning">Are you sure you want to delete the category: <strong><?= htmlspecialchars($cat['name']) ?></strong>?</div>
    <form method="post">
        <button type="submit" class="btn btn-danger">Delete</button>
        <a href="blog_category_edit.php?id=<?= $id ?>" class="btn btn-secondary">Cancel</a>
    </form>
</div>
<?php include '../includes/footer.php'; ?> 
