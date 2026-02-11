<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();

$posts = $pdo->query('SELECT * FROM blog_articles ORDER BY published_date DESC')->fetchAll();
$active = 'blog_list';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<div class="container my-5">
    <h1>Blog Posts</h1>
    <a href="blog_create.php" class="btn btn-success mb-3">➕ New Blog Post</a>
    <a href="blog_comments.php" class="btn btn-info mb-3">🗨️ Moderate Comments</a>
    <table class="table table-bordered table-hover">
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Slug</th>
                <th>Author</th>
                <th>Published</th>
                <th>Tags</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($posts as $post): ?>
            <tr>
                <td><?= $post['id'] ?></td>
                <td><?= htmlspecialchars($post['title']) ?></td>
                <td><?= htmlspecialchars($post['slug']) ?></td>
                <td><?= htmlspecialchars($post['author']) ?></td>
                <td><?= htmlspecialchars($post['published_date']) ?></td>
                <td><?= htmlspecialchars($post['tags']) ?></td>
                <td>
                    <a href="blog_edit.php?id=<?= $post['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                    <a href="blog_delete.php?id=<?= $post['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this post?')">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include '../includes/footer.php'; ?> 
