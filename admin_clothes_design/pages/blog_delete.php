<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: blog_list.php');
    exit();
}

$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('DELETE FROM blog_articles WHERE id = ?');
    if ($stmt->execute([$id])) {
        $success = 'Blog post deleted successfully!';
        header('Location: blog_create.php?deleted=1');
        exit();
    } else {
        $error = 'Failed to delete blog post.';
    }
}
$stmt = $pdo->prepare('SELECT * FROM blog_articles WHERE id = ?');
$stmt->execute([$id]);
$post = $stmt->fetch();
if (!$post) {
    header('Location: blog_create.php');
    exit();
}
include '../includes/header.php';
?>
<div class="container my-5">
    <h1>Delete Blog Post</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <div class="alert alert-warning">Are you sure you want to delete the post: <strong><?= htmlspecialchars($post['title']) ?></strong>?</div>
    <form method="post">
        <button type="submit" class="btn btn-danger">Delete</button>
        <a href="blog_edit.php?id=<?= $id ?>" class="btn btn-secondary">Cancel</a>
    </form>
</div>
<?php include '../includes/footer.php'; ?> 
