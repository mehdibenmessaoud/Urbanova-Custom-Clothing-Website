<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
$auth = new AdminAuth();
$auth->requireAdmin();
$pdo = (new Database())->getPdo();

// Approve or delete comment
if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    $pdo->prepare('UPDATE blog_comments SET status="approved" WHERE id=?')->execute([$id]);
    header('Location: blog_comments.php');
    exit();
}
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare('DELETE FROM blog_comments WHERE id=?')->execute([$id]);
    header('Location: blog_comments.php');
    exit();
}

// Ban user by email
if (isset($_GET['ban'])) {
    $email = $_GET['ban'];
    // Find user by email
    $user_stmt = $pdo->prepare('SELECT id, banned FROM users WHERE email = ?');
    $user_stmt->execute([$email]);
    $user = $user_stmt->fetch();
    if ($user && !$user['banned']) {
        $pdo->prepare('UPDATE users SET banned = 1 WHERE id = ?')->execute([$user['id']]);
    }
    header('Location: blog_comments.php');
    exit();
}

$comments = $pdo->query('SELECT c.*, a.title as article_title FROM blog_comments c LEFT JOIN blog_articles a ON c.blog_id=a.id ORDER BY c.created_at DESC')->fetchAll();
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<div class="container my-5">
    <h1>Blog Comments Moderation</h1>
    <table class="table table-bordered table-hover">
        <thead>
            <tr>
                <th>ID</th>
                <th>Article</th>
                <th>Author</th>
                <th>Email</th>
                <th>Comment</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($comments as $c): ?>
            <tr>
                <td><?= $c['id'] ?></td>
                <td><?= htmlspecialchars($c['article_title']) ?></td>
                <td><?= htmlspecialchars($c['author']) ?></td>
                <td><?= htmlspecialchars($c['email']) ?></td>
                <td><?= nl2br(htmlspecialchars($c['content'])) ?></td>
                <td><?= htmlspecialchars($c['created_at']) ?></td>
                <td><?= htmlspecialchars($c['status']) ?></td>
                <td>
                    <?php if ($c['status'] !== 'approved'): ?>
                        <a href="blog_comments.php?approve=<?= $c['id'] ?>" class="btn btn-success btn-sm">Approve</a>
                    <?php endif; ?>
                    <a href="blog_comments.php?delete=<?= $c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this comment?')">Delete</a>
                    <?php
                    // Ban button if user exists and not banned
                    $user_stmt = $pdo->prepare('SELECT id, banned FROM users WHERE email = ?');
                    $user_stmt->execute([$c['email']]);
                    $user = $user_stmt->fetch();
                    if ($user && !$user['banned']): ?>
                        <a href="blog_comments.php?ban=<?= urlencode($c['email']) ?>" class="btn btn-warning btn-sm" onclick="return confirm('Ban this user?')">Ban User</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include '../includes/footer.php'; ?> 
