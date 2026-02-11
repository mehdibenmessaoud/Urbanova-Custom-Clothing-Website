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

$stmt = $pdo->prepare('SELECT * FROM blog_articles WHERE id = ?');
$stmt->execute([$id]);
$post = $stmt->fetch();
if (!$post) {
    header('Location: blog_list.php');
    exit();
}

$error = $success = '';
$categories = $pdo->query('SELECT * FROM blog_categories ORDER BY name ASC')->fetchAll();
// Get assigned categories
$assigned = $pdo->prepare('SELECT category_id FROM blog_article_categories WHERE article_id = ?');
$assigned->execute([$id]);
$assigned_ids = array_column($assigned->fetchAll(), 'category_id');

$products = $pdo->query('SELECT id, name FROM products ORDER BY name ASC')->fetchAll();
$related_ids = array_filter(explode(',', $post['related_products'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $image_url = trim($_POST['image_url'] ?? '');
    $meta_description = trim($_POST['meta_description'] ?? '');
    $tags = trim($_POST['tags'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $published_date = $_POST['published_date'] ?? date('Y-m-d');
    $category_ids = $_POST['categories'] ?? [];
    $related_products = $_POST['related_products'] ?? [];
    if (!$title || !$slug || !$content || !$author) {
        $error = 'Title, slug, content, and author are required.';
    } else {
        $stmt = $pdo->prepare('UPDATE blog_articles SET title=?, slug=?, content=?, image_url=?, meta_description=?, tags=?, author=?, published_date=?, related_products=?, updated_at=NOW() WHERE id=?');
        if ($stmt->execute([$title, $slug, $content, $image_url, $meta_description, $tags, $author, $published_date, implode(',', $related_products), $id])) {
            // Update blog_article_categories
            $pdo->prepare('DELETE FROM blog_article_categories WHERE article_id = ?')->execute([$id]);
            if (!empty($category_ids)) {
                $cat_stmt = $pdo->prepare('INSERT INTO blog_article_categories (article_id, category_id) VALUES (?, ?)');
                foreach ($category_ids as $cat_id) {
                    $cat_stmt->execute([$id, $cat_id]);
                }
            }
            $success = 'Blog post updated successfully!';
        } else {
            $error = 'Failed to update blog post.';
        }
    }
}
include '../includes/header.php';
?>
<div class="container my-5">
    <h1>Edit Blog Post</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <form method="post" class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($post['title']) ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Slug</label>
            <input type="text" name="slug" class="form-control" value="<?= htmlspecialchars($post['slug']) ?>" required>
        </div>
        <div class="col-12">
            <label class="form-label">Content</label>
            <textarea name="content" class="form-control" rows="8" required><?= htmlspecialchars($post['content']) ?></textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label">Image URL</label>
            <input type="text" name="image_url" class="form-control" value="<?= htmlspecialchars($post['image_url']) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Meta Description</label>
            <input type="text" name="meta_description" class="form-control" value="<?= htmlspecialchars($post['meta_description']) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Tags (comma-separated)</label>
            <input type="text" name="tags" class="form-control" value="<?= htmlspecialchars($post['tags']) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Author</label>
            <input type="text" name="author" class="form-control" value="<?= htmlspecialchars($post['author']) ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Publish Date</label>
            <input type="date" name="published_date" class="form-control" value="<?= htmlspecialchars($post['published_date']) ?>">
        </div>
        <div class="col-12">
            <label class="form-label">Categories</label>
            <select name="categories[]" class="form-select" multiple>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>"<?= in_array($cat['id'], $assigned_ids) ? ' selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="text-muted">Hold Ctrl (Windows) or Cmd (Mac) to select multiple.</small>
        </div>
        <div class="col-12">
            <label class="form-label">Related Products</label>
            <select name="related_products[]" class="form-select" multiple>
                <?php foreach ($products as $prod): ?>
                    <option value="<?= $prod['id'] ?>"<?= in_array($prod['id'], $related_ids) ? ' selected' : '' ?>><?= htmlspecialchars($prod['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="text-muted">Hold Ctrl (Windows) or Cmd (Mac) to select multiple.</small>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary">Update Post</button>
            <button type="button" class="btn btn-secondary" onclick="showPreview()">Preview</button>
        </div>
    </form>
<!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-labelledby="previewModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="previewModalLabel">Blog Post Preview</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="previewContent"></div>
    </div>
  </div>
</div>
</div>
<?php include '../includes/footer.php'; ?>
<script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
tinymce.init({
    selector: 'textarea[name=content]',
    height: 400,
    menubar: false,
    plugins: 'link image lists code',
    toolbar: 'undo redo | styles | bold italic underline | alignleft aligncenter alignright alignjustify | bullist numlist | link image | code',
    branding: false
});

function showPreview() {
    var content = tinymce.get('content').getContent();
    document.getElementById('previewContent').innerHTML = content;
    var modal = new bootstrap.Modal(document.getElementById('previewModal'));
    modal.show();
}
</script> 
