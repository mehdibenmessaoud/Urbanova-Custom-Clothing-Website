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

// Support both /blog/tag.php?tag=foo and /blog/tag/foo
$tag = '';
if (isset($_GET['tag'])) {
    $tag = trim($_GET['tag']);
} elseif (isset($_SERVER['PATH_INFO'])) {
    $tag = trim(ltrim($_SERVER['PATH_INFO'], '/'));
} elseif (preg_match('~/tag/([^/?]+)~', $_SERVER['REQUEST_URI'], $m)) {
    $tag = urldecode($m[1]);
}
if (!$tag) {
    echo '<h1>No tag specified.</h1>';
    exit();
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get posts with this tag
$stmt = $pdo->prepare("SELECT * FROM blog_articles WHERE FIND_IN_SET(?, tags) ORDER BY published_date DESC LIMIT ? OFFSET ?");
$stmt->execute([$tag, $per_page, $offset]);
$posts = $stmt->fetchAll();

// Count total
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM blog_articles WHERE FIND_IN_SET(?, tags)");
$count_stmt->execute([$tag]);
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

$page_title = 'Tag: ' . htmlspecialchars($tag) . ' - Blog - ' . SITE_NAME;
$meta_description = 'Articles tagged with ' . htmlspecialchars($tag) . ' on our blog.';
$og_title = $page_title;
$canonical_url = base_url('blog/tag/' . urlencode($tag));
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
    <meta property="og:image" content="<?= htmlspecialchars(isset($posts[0]['image_url']) && $posts[0]['image_url'] ? $posts[0]['image_url'] : base_url('assets/images/placeholder.jpg')) ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonical_url) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($page_title) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($meta_description) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars(isset($posts[0]['image_url']) && $posts[0]['image_url'] ? $posts[0]['image_url'] : base_url('assets/images/placeholder.jpg')) ?>">
    <meta name="robots" content="index, follow">
    <?php if ($page > 1): ?>
      <link rel="prev" href="<?= base_url('blog/tag?tag=' . urlencode($tag) . '&page=' . ($page - 1)) ?>">
    <?php else: ?>
      <link rel="next" href="<?= base_url('blog/tag?tag=' . urlencode($tag) . '&page=2') ?>">
    <?php endif; ?>
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "CollectionPage",
      "name": "Tag: <?= htmlspecialchars($tag) ?>",
      "description": "Articles tagged with <?= htmlspecialchars($tag) ?> on our blog.",
      "url": "<?= $canonical_url ?>"
    }
    </script>
</head>
<body>
<?php include '../includes/header.php'; ?>
<main class="container my-5">
    <div class="row">
        <div class="col-lg-8">
            <h1 class="mb-4">Tag: <?= htmlspecialchars($tag) ?></h1>
            <?php if (empty($posts)): ?>
                <p>No articles found for this tag.</p>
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
                                <a class="page-link" href="<?= base_url('blog/tag?tag=' . urlencode($tag) . '&page=' . $i) ?>"><?= $i ?></a>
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
