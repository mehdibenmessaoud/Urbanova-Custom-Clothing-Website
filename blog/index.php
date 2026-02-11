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

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;
$total_posts = $pdo->query('SELECT COUNT(*) FROM blog_articles')->fetchColumn();
$total_pages = ceil($total_posts / $per_page);

$posts = $pdo->prepare('SELECT * FROM blog_articles ORDER BY published_date DESC LIMIT ? OFFSET ?');
$posts->bindValue(1, $per_page, PDO::PARAM_INT);
$posts->bindValue(2, $offset, PDO::PARAM_INT);
$posts->execute();
$posts = $posts->fetchAll();

// Fetch categories for all posts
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

// Latest 5 posts for sidebar
$latest = $pdo->query('SELECT id, title, slug FROM blog_articles ORDER BY published_date DESC LIMIT 5')->fetchAll();
// Popular tags for sidebar
$tags = $pdo->query('SELECT tags FROM blog_articles')->fetchAll(PDO::FETCH_COLUMN);
$all_tags = [];
foreach ($tags as $taglist) {
    foreach (explode(',', $taglist) as $tag) {
        $tag = trim($tag);
        if ($tag) $all_tags[] = $tag;
    }
}
$tag_counts = array_count_values($all_tags);
arsort($tag_counts);
$popular_tags = array_slice(array_keys($tag_counts), 0, 10);

$page_title = 'Blog - ' . SITE_NAME;
$meta_description = 'Read the latest articles, tips, and news on our blog.';
$og_title = $page_title;
$canonical_url = base_url('blog/');
?>
<?php include '../includes/header.php'; ?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <meta name="description" content="<?= htmlspecialchars($meta_description) ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonical_url) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($og_title) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($og_description) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($og_image) ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonical_url) ?>">
    <meta name="twitter:card" content="<?= $twitter_card ?>">
    <meta name="twitter:title" content="<?= htmlspecialchars($twitter_title) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($twitter_description) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($twitter_image) ?>">
    <meta name="robots" content="index, follow">
    <?php if ($page > 1): ?>
      <link rel="prev" href="<?= base_url('blog?page=' . ($page - 1)) ?>">
    <?php else: ?>
      <link rel="next" href="<?= base_url('blog?page=2') ?>">
    <?php endif; ?>
    <link rel="alternate" type="application/rss+xml" title="RSS" href="<?= base_url('blog/rss.xml') ?>" />
    <!-- Blog Schema.org JSON-LD -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "Blog",
      "name": "<?= SITE_NAME ?> Blog",
      "url": "<?= base_url('blog') ?>",
      "description": "Read the latest articles, tips, and news on our blog.",
      "blogPost": [
        <?php foreach ($posts as $i => $post): ?>
        {
          "@type": "BlogPosting",
          "headline": "<?= htmlspecialchars($post['title']) ?>",
          "url": "<?= base_url('blog/' . $post['slug']) ?>",
          "datePublished": "<?= $post['published_date'] ?>",
          "image": "<?= htmlspecialchars($post['image_url'] ?? base_url('assets/images/placeholder.jpg')) ?>"
        }<?= $i < count($posts)-1 ? ',' : '' ?>
        <?php endforeach; ?>
      ]
    }
    </script>
</head>
<main class="container my-5">
    <div class="row">
        <div class="col-lg-8">
            <h1 class="mb-4">Blog</h1>
            <?php foreach ($posts as $post): ?>
                <article class="card mb-4">
                    <div class="card-body">
                        <h2 class="card-title h4"><a href="<?= base_url('blog/' . $post['slug']) ?>" class="text-decoration-none text-dark"><?= htmlspecialchars($post['title']) ?></a></h2>
                        <p class="card-text text-muted mb-2"><small><?= date('F j, Y', strtotime($post['published_date'])) ?></small></p>
                        <p class="card-text">
                            <?php
                            $words = explode(' ', strip_tags($post['content']));
                            echo htmlspecialchars(implode(' ', array_slice($words, 0, 36))) . (count($words) > 36 ? '...' : '');
                            ?>
                        </p>

                        <?php if (!empty($cat_map[$post['id']])): ?>
                            <div class="mb-2">
                                <?php foreach ($cat_map[$post['id']] as $cat): ?>
                                    <a href="<?= base_url('blog/category/' . urlencode($cat['slug'])) ?>" class="badge bg-info me-1 mb-1"><?= htmlspecialchars($cat['name']) ?></a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="tags mb-3">
                            <?php if (!empty($post['tags'])): foreach (explode(',', $post['tags']) as $tag): $tag = trim($tag); if ($tag): ?>
                                <a href="<?= base_url('blog/tag/' . urlencode($tag)) ?>" class="tag-link badge bg-secondary me-1 mb-1">#<?= htmlspecialchars($tag) ?></a>
                            <?php endif; endforeach; endif; ?>
                        </div>

                        <a href="<?= base_url('blog/' . $post['slug']) ?>" class="btn btn-outline-primary btn-sm">Read more</a>
                    </div>
                </article>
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
                                <a class="page-link" href="<?= base_url('blog?page=' . $i) ?>"><?= $i ?></a>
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
                    <?php foreach ($popular_tags as $tag): ?>
                        <a href="<?= base_url('blog/tag/' . urlencode($tag)) ?>" class="badge bg-secondary me-1 mb-1">#<?= htmlspecialchars($tag) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</main>
<?php include '../includes/footer.php'; ?> 
