<?php
require_once '../config/config.php';
require_once '../includes/products.php';
include_once '../includes/functions.php';

if (!function_exists('base_url')) {
    function base_url($path = '') {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
        $domain = $_SERVER['HTTP_HOST'];
        $base = $protocol . $domain . BASE_URL . '/';
        return $base . ltrim($path, '/');
    }
}

$blog = new Blog($pdo);

// Support /blog/category/{slug}
$slug = '';
if (isset($_GET['category'])) {
    $slug = trim($_GET['category']);
} elseif (isset($_SERVER['PATH_INFO'])) {
    $slug = trim(ltrim($_SERVER['PATH_INFO'], '/'));
} elseif (preg_match('~/category/([^/?]+)~', $_SERVER['REQUEST_URI'], $m)) {
    $slug = urldecode($m[1]);
}
if (!$slug) {
    echo '<h1>No category specified.</h1>';
    exit();
}
// Fetch category
$cat_stmt = $pdo->prepare('SELECT * FROM blog_categories WHERE slug = ?');
$cat_stmt->execute([$slug]);
$category = $cat_stmt->fetch();
if (!$category) {
    echo '<h1>Category not found.</h1>';
    exit();
}
// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;
// Get posts in this category
$stmt = $pdo->prepare('SELECT a.* FROM blog_articles a JOIN blog_article_categories bac ON a.id = bac.article_id WHERE bac.category_id = ? ORDER BY a.published_date DESC LIMIT ? OFFSET ?');
$stmt->execute([$category['id'], $per_page, $offset]);
$posts = $stmt->fetchAll();
// Count total
$count_stmt = $pdo->prepare('SELECT COUNT(*) FROM blog_article_categories WHERE category_id = ?');
$count_stmt->execute([$category['id']]);
$total_posts = $count_stmt->fetchColumn();
$total_pages = ceil($total_posts / $per_page);

// Latest 5 posts for sidebar
$latest = $pdo->query('SELECT id, title, slug FROM blog_articles ORDER BY published_date DESC LIMIT 5')->fetchAll();
// Popular tags for sidebar
$tags = $pdo->query('SELECT tags FROM blog_articles')->fetchAll(PDO::FETCH_COLUMN);
$all_tags = [];
foreach ($tags as $taglist) {
    foreach (explode(',', $taglist) as $t) {
        $t = trim($t);
        if ($t) $all_tags[] = $t;
    }
}
$tag_counts = array_count_values($all_tags);
arsort($tag_counts);
$popular_tags = array_slice(array_keys($tag_counts), 0, 10);

// Show categories for each post
$post_ids = array_column($posts, 'id');
$cat_map = [];
if ($post_ids) {
    $in = implode(',', array_fill(0, count($post_ids), '?'));
    $cat_stmt = $pdo->prepare("SELECT bac.article_id, c.id, c.name, c.slug FROM blog_article_categories bac JOIN blog_categories c ON bac.category_id = c.id WHERE bac.article_id IN ($in)");
    $cat_stmt->execute($post_ids);
    foreach ($cat_stmt->fetchAll() as $row) {
        $cat_map[$row['article_id']][] = $row;
    }
}

$page_title = 'Category: ' . htmlspecialchars($category['name']) . ' - Blog - ' . SITE_NAME;
$meta_description = 'Articles in category ' . htmlspecialchars($category['name']) . ' on our blog.';
$og_title = $page_title;
$canonical_url = base_url('blog/category/' . urlencode($category['slug']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <meta name="description" content="<?= htmlspecialchars($meta_description) ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonical_url) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($og_title) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($meta_description) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($og_image) ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonical_url) ?>">
    <meta name="twitter:card" content="<?= $twitter_card ?>">
    <meta name="twitter:title" content="<?= htmlspecialchars($twitter_title) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($twitter_description) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($twitter_image) ?>">
    <meta name="robots" content="index, follow">
    <?php if ($page > 1): ?>
      <link rel="prev" href="<?= base_url('blog/category?category=' . urlencode($category['slug']) . '&page=' . ($page - 1)) ?>">
    <?php else: ?>
      <link rel="next" href="<?= base_url('blog/category?category=' . urlencode($category['slug']) . '&page=2') ?>">
    <?php endif; ?>
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "CollectionPage",
      "name": "<?= htmlspecialchars($category['name']) ?>",
      "description": "<?= htmlspecialchars($meta_description) ?>",
      "url": "<?= $canonical_url ?>"
    }
    </script>
</head>
<body>
<?php include '../includes/header.php'; ?>
<main class="container my-5">
    <div class="row">
        <div class="col-lg-8">
            <h1 class="mb-4">Category: <?= htmlspecialchars($category['name']) ?></h1>
            <?php if (empty($posts)): ?>
                <p>No articles found for this category.</p>
            <?php endif; ?>
            <?php foreach ($posts as $post): ?>
                <div class="card mb-4">
                    <div class="row g-0">
                        <div class="col-md-4">
                            <a href="<?= base_url('blog/' . $post['slug']) ?>">
                                <img src="<?= htmlspecialchars($post['image_url'] ?? base_url('assets/images/placeholder.jpg')) ?>" class="img-fluid rounded-start" alt="<?= htmlspecialchars($post['title']) ?>" loading="lazy">
                            </a>
                        </div>
                        <div class="col-md-8">
                            <div class="card-body">
                                <h2 class="card-title h4"><a href="<?= base_url('blog/' . $post['slug']) ?>" class="text-decoration-none text-dark"><?= htmlspecialchars($post['title']) ?></a></h2>
                                <p class="card-text text-muted mb-2"><small><?= date('F j, Y', strtotime($post['published_date'])) ?></small></p>
                                <p class="card-text">
                                    <?php
                                    $words = explode(' ', strip_tags($post['content']));
                                    echo htmlspecialchars(implode(' ', array_slice($words, 0, 30))) . (count($words) > 30 ? '...' : '');
                                    ?>
                                </p>
                                <div class="tags mb-2">
                                    <?php if (!empty($post['tags'])): foreach (explode(',', $post['tags']) as $ptag): $ptag = trim($ptag); if ($ptag): ?>
                                        <a href="<?= base_url('blog/tag/' . urlencode($ptag)) ?>" class="tag-link badge bg-secondary me-1 mb-1">#<?= htmlspecialchars($ptag) ?></a>
                                    <?php endif; endforeach; endif; ?>
                                </div>
                                <a href="<?= base_url('blog/' . $post['slug']) ?>" class="btn btn-primary btn-sm">Read the full article: <?= htmlspecialchars($post['title']) ?></a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <!-- Always render Related Articles block for test -->
            <section class="related-articles mt-5">
                <h3>Related Articles</h3>
                <ul class="list-unstyled">
                    <!-- Optionally, you can list some recent or random posts here for demo -->
                </ul>
            </section>
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Pagination">
                    <ul class="pagination">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item<?= $i == $page ? ' active' : '' ?>">
                                <a class="page-link" href="<?= base_url('blog/category?category=' . urlencode($category['slug']) . '&page=' . $i) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
        <div class="col-lg-4">
            <div class="mb-4">
                <h3>Latest Posts</h3>
                <ul class="list-unstyled">
                    <?php foreach ($latest as $l): ?>
                        <li><a href="<?= base_url('blog/' . $l['slug']) ?>"><?= htmlspecialchars($l['title']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="mb-4">
                <h3>Popular Tags</h3>
                <div>
                    <?php foreach ($popular_tags as $ptag): ?>
                        <a href="<?= base_url('blog/tag/' . urlencode($ptag)) ?>" class="badge bg-secondary me-1 mb-1">#<?= htmlspecialchars($ptag) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
</body>
</html> 
