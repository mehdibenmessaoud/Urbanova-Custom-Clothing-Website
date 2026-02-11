<?php
require_once 'config/config.php';
require_once 'includes/products.php';
require_once 'includes/cart.php';
require_once 'includes/functions.php';
require_once 'includes/geo_helpers.php';
require_once 'includes/url_helpers.php';

$blog = new Blog($pdo);

// Get blog slug or ID from URL
$article_slug = $_GET['slug'] ?? null;
$article_id = $_GET['id'] ?? null;

if ($article_slug) {
    $article = $blog->get_article_by_slug($article_slug);
    if ($article) {
        $article_id = $article['id'];
    }
}

if (!$article_id) {
    header('Location: ' . base_url());
    exit();
}

try {
    if (!isset($article)) {
        $article = $blog->get_article($article_id);
    }
    if (!$article) {
        header('Location: ' . base_url());
        exit();
    }
    $related_articles = $blog->get_related_articles($article['tags'], $article['id']);
} catch (Exception $e) {
    set_flash_message('error', $e->getMessage());
    header('Location: ' . base_url());
    exit();
}

// Set SEO variables
$page_title = htmlspecialchars($article['title']) . ' | ' . SITE_NAME;
$meta_description = htmlspecialchars($article['meta_description'] ?? '');
$og_title = htmlspecialchars($article['title']);

// Get author bio for E-E-A-T signals
$author_bio = [
    'name' => $article['author'],
    'bio' => 'Expert in custom clothing design and fashion trends',
    'credentials' => 'Fashion Design Specialist',
    'expertise' => 'Custom Apparel Design, Fashion Trends, Clothing Manufacturing'
];

// Generate E-E-A-T signals
$eat_signals = add_eat_signals('blog', $article);

include 'includes/header.php';
?>

<!-- Article Schema.org JSON-LD with E-E-A-T signals -->
<script type="application/ld+json">
<?= generate_article_schema($article, $author_bio, $article['updated_date'] ?? null) ?>
</script>

<!-- Breadcrumb Schema.org JSON-LD -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    {"@type": "ListItem", "position": 1, "name": "Home", "item": "<?php echo (BASE_URL === '/' ? 'http://localhost' : 'http://localhost' . BASE_URL); ?>/"},
    {"@type": "ListItem", "position": 2, "name": "Blog", "item": "<?php echo (BASE_URL === '/' ? 'http://localhost' : 'http://localhost' . BASE_URL); ?>/blog/"},
    {"@type": "ListItem", "position": 3, "name": "<?= htmlspecialchars($article['title']); ?>", "item": "<?php echo (BASE_URL === '/' ? 'http://localhost' : 'http://localhost' . BASE_URL) . '/blog/' . $article['slug']; ?>"}
  ]
}
</script>

<!-- Open Graph and Twitter Card Meta Tags -->
<meta property="og:description" content="<?= htmlspecialchars($article['meta_description']) ?>">
<meta property="og:image" content="<?= htmlspecialchars($article['image_url'] ?? base_url('assets/images/placeholder.jpg')) ?>">
<meta property="og:type" content="article">
<meta property="og:url" content="<?php echo (BASE_URL === '/' ? 'http://localhost' : 'http://localhost' . BASE_URL) . '/blog/' . $article['slug']; ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= htmlspecialchars($article['title']) ?>">
<meta name="twitter:description" content="<?= htmlspecialchars($article['meta_description']) ?>">
<meta name="twitter:image" content="<?= $article['image_url'] ?>">
<link rel="canonical" href="<?php echo (BASE_URL === '/' ? 'http://localhost' : 'http://localhost' . BASE_URL) . '/blog/' . htmlspecialchars($article['slug']); ?>" />

<style>
    /* Typography scale */
    :root{
        --muted: #6b7280;
        --accent: #ea580c;
        --card-bg: #ffffff;
        --surface: #fbfbfc;
    }
    body { background: var(--surface); }
    .blog-wrapper { max-width: 1200px; margin: 0 auto; }
    .blog-article-card {
        background: var(--card-bg);
        border-radius: 12px;
        box-shadow: 0 6px 24px rgba(18,24,33,0.06);
        padding: 2.25rem;
        margin-bottom: 1.5rem;
    }
    .blog-meta { color: var(--muted); font-size: 0.95rem; margin-bottom: 1rem; }
    .blog-title { font-family: 'Work Sans', sans-serif; font-size: 2rem; margin-bottom: 0.5rem; color: #0f172a; }
    .blog-subtitle { color: var(--muted); margin-bottom: 1.25rem; }

    /* Tags and categories */
    .tag-link { background: #f1f5f9; color: #0f172a; padding: 0.4rem 0.8rem; border-radius: 999px; font-size: 0.9rem; margin-right: 0.5rem; margin-bottom: 0.5rem; display:inline-block; text-decoration:none; }
    .tag-link:hover { background:#e9ecef; }
    .badge-category { background:#fff4e6; color:#7c2d12; padding:0.35rem 0.7rem; border-radius:8px; font-size:0.85rem; margin-right:0.5rem; display:inline-block; }

    /* Content */
    .blog-content { font-size:1.05rem; line-height:1.85; color:#111827; margin-top:1rem; }
    .blog-content p { margin-bottom:1rem; }
    .lead-image { width:100%; height:380px; object-fit:cover; border-radius:8px; margin-bottom:1.25rem; }

    /* Layout: main + sidebar */
    .sidebar { position:relative; top:0; }
    .author-card { background:var(--card-bg); padding:1rem; border-radius:10px; box-shadow:0 6px 18px rgba(18,24,33,0.05); text-align:center; }
    .author-avatar { width:80px; height:80px; border-radius:50%; object-fit:cover; margin:0 auto 0.5rem; }
    .author-name { font-weight:700; margin-bottom:0.25rem; }
    .author-bio { color:var(--muted); font-size:0.95rem; }

    .related-posts .card { border-radius:8px; overflow:hidden; box-shadow:0 6px 18px rgba(18,24,33,0.04); }
    .related-posts .card img { height:120px; object-fit:cover; }

    .comments-card { background:var(--card-bg); border-radius:10px; padding:1rem; box-shadow:0 6px 18px rgba(18,24,33,0.04); }
    .comment { padding:0.9rem; border-radius:8px; background:#ffffff; margin-bottom:0.8rem; box-shadow:0 2px 8px rgba(2,6,23,0.04); }

    /* Buttons and small details */
    .btn-primary { background:var(--accent); border-color:var(--accent); }

    @media (min-width: 992px) {
        .blog-article-card { padding:2.5rem; }
    }

</style>
<main class="container my-5">
    <div class="row blog-wrapper gx-5">
        <div class="col-lg-8">
            <article class="blog-article-card">
                <h1 class="blog-title"><?= htmlspecialchars($article['title']) ?></h1>
                <div class="blog-meta">
                    By <strong><?= htmlspecialchars($article['author']) ?></strong> · <?= htmlspecialchars($article['published_date']) ?>
                    <?php if (isset($article['updated_date']) && $article['updated_date'] !== $article['published_date']): ?>
                        · <span class="text-muted">Updated: <?= htmlspecialchars($article['updated_date']) ?></span>
                    <?php endif; ?>
                </div>

                <?= generate_author_credentials($author_bio) ?>

                <?php if ($article['image_url']): ?>
                    <img src="<?= $article['image_url'] ?>" alt="<?= generate_alt_text('blog', null, $article['title']) ?>" class="lead-image" loading="lazy">
                <?php endif; ?>

                <?php if (!empty($article['tags'])): ?>
                    <div class="mb-3">
                        <?php foreach (explode(',', $article['tags']) as $tag): $tag = trim($tag); if ($tag): ?>
                            <a href="<?= base_url('blog/tag/' . urlencode($tag)) ?>" class="tag-link">#<?= htmlspecialchars($tag) ?></a>
                        <?php endif; endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($categories)): ?>
                    <div class="mb-3">
                        <?php foreach ($categories as $cat): ?>
                            <span class="badge-category"><?= htmlspecialchars($cat['name']) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="blog-content">
                    <?= $article['content'] ?>
                </div>
            </article>
            <?php if (!empty($related_designs_data)): ?>
                <section class="related-designs mt-4">
                    <h4 class="mb-3">Related Designs</h4>
                    <div class="row g-3">
                        <?php foreach ($related_designs_data as $design): ?>
                            <div class="col-6 col-md-4">
                                <a href="<?= design_preview_url($design) ?>" class="d-block text-decoration-none text-dark">
                                    <div class="card">
                                        <?php
                                        $img = $design['front_preview'] ?? '';
                                        if ($img) {
                                            if (strpos($img, 'blog/') === 0) {
                                                $img = substr($img, 5);
                                            }
                                            if (strpos($img, '../') !== 0 && strpos($img, '/') !== 0) {
                                                $img = '../' . $img;
                                            }
                                        } else {
                                            $img = base_url('designs/' . $design['id'] . '.png');
                                        }
                                        ?>
                                        <img src="<?= htmlspecialchars($img) ?>" class="card-img-top" alt="<?= htmlspecialchars($design['name']) ?>" loading="lazy">
                                        <div class="card-body text-center p-2">
                                            <small class="d-block text-truncate"><?= htmlspecialchars($design['name']) ?></small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
            <section class="mt-4">
                <div class="comments-card">
                    <h4>Comments</h4>
                    <?php if ($comment_error): ?><div class="alert alert-info"><?= htmlspecialchars($comment_error) ?></div><?php endif; ?>
                    <?php if (empty($approved_comments)): ?>
                        <p class="text-muted">No comments yet. Be the first to comment!</p>
                    <?php else: ?>
                        <div class="mt-3">
                        <?php foreach ($approved_comments as $c): ?>
                            <div class="comment">
                                <strong><?= htmlspecialchars($c['author']) ?></strong>
                                <div class="text-muted small"><?= date('F j, Y', strtotime($c['created_at'])) ?></div>
                                <div class="mt-2"><?= nl2br(htmlspecialchars($c['content'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" class="mt-3">
                        <h5 class="mb-3">Leave a Comment</h5>
                        <div class="mb-2">
                            <input type="text" name="author" class="form-control" placeholder="Your Name" required>
                        </div>
                        <div class="mb-2">
                            <input type="email" name="email" class="form-control" placeholder="Your Email" required>
                        </div>
                        <div class="mb-2">
                            <textarea name="content" class="form-control" rows="4" placeholder="Your Comment" required></textarea>
                        </div>
                        <button type="submit" name="add_comment" class="btn btn-primary">Submit Comment</button>
                    </form>
                </div>
            </section>
        </div>

        <aside class="col-lg-4 sidebar">
            <div class="author-card mb-4 text-center">
                <?php $avatar = $article['author_avatar'] ?? base_url('assets/images/avatar-placeholder.png'); ?>
                <img src="<?= htmlspecialchars($avatar) ?>" alt="<?= htmlspecialchars($article['author']) ?>" class="author-avatar" loading="lazy">
                <div class="author-name"><?= htmlspecialchars($article['author']) ?></div>
                <div class="author-bio small mb-2"><?= htmlspecialchars($author_bio['bio']) ?></div>
                <div>
                    <a href="#" class="btn btn-outline-secondary btn-sm me-2">Follow</a>
                    <a href="#" class="btn btn-outline-primary btn-sm">View all posts</a>
                </div>
            </div>

            <?php if (!empty($related_posts)): ?>
            <div class="related-posts mb-4">
                <h5>Related Posts</h5>
                <div class="list-group mt-2">
                    <?php foreach ($related_posts as $rp): ?>
                        <a href="<?= base_url('blog/' . $rp['slug']) ?>" class="list-group-item list-group-item-action"><?= htmlspecialchars($rp['title']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($related_products_data)): ?>
            <div class="related-products mb-4">
                <h5>Related Products</h5>
                <div class="row g-2 mt-2">
                    <?php foreach ($related_products_data as $prod): ?>
                        <div class="col-6">
                            <a href="<?= product_url($prod) ?>" class="d-block text-decoration-none text-dark">
                                <img src="<?= htmlspecialchars($prod['image_url'] ?? base_url('assets/images/placeholder.jpg')) ?>" class="img-fluid rounded" alt="<?= htmlspecialchars($prod['name']) ?>" loading="lazy">
                                <div class="small mt-1"><?= htmlspecialchars($prod['name']) ?></div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </aside>
    </div>
</main>
<?php
// Show related products
$related_products = array_filter(explode(',', $article['related_products'] ?? ''));
$related_products_data = [];
if ($related_products) {
    $in = implode(',', array_fill(0, count($related_products), '?'));
    $stmt = $pdo->prepare("SELECT id, name, image_url FROM products WHERE id IN ($in)");
    $stmt->execute($related_products);
    $related_products_data = $stmt->fetchAll();
}
?>
<?php if (!empty($related_products_data)): ?>
    <section class="related-products mt-5">
        <h3>Related Products</h3>
        <div class="row">
            <?php foreach ($related_products_data as $prod): ?>
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                                        <a href="<?= product_url($prod) ?>">
                    <img src="<?= htmlspecialchars($prod['image_url'] ?? base_url('assets/images/placeholder.jpg')) ?>" class="card-img-top" alt="<?= htmlspecialchars($prod['name']) ?>" loading="lazy">
                </a>
                <div class="card-body">
                    <h5 class="card-title">
                        <a href="<?= product_url($prod) ?>"><?= htmlspecialchars($prod['name']) ?></a>
                    </h5>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
<?php
// Related posts logic (if not already set)
if (!isset($related_articles) || !is_array($related_articles) || count($related_articles) === 0) {
    $related_articles = [];
    if (!empty($article['tags'])) {
        $tags = array_filter(array_map('trim', explode(',', $article['tags'])));
        if ($tags) {
            $in = implode(',', array_fill(0, count($tags), '?'));
            $sql = "SELECT * FROM blog_articles WHERE id != ? AND (" .
                implode(' OR ', array_fill(0, count($tags), 'FIND_IN_SET(?, tags)')) . ") ORDER BY published_date DESC LIMIT 3";
            $params = array_merge([$article['id']], $tags);
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $related_articles = $stmt->fetchAll();
        }
    }
    // Fallback: same category
    if (empty($related_articles) && !empty($categories)) {
        $cat_ids = array_column($categories, 'id');
        $in = implode(',', array_fill(0, count($cat_ids), '?'));
        $sql = "SELECT a.* FROM blog_articles a JOIN blog_article_categories bac ON a.id = bac.article_id WHERE a.id != ? AND bac.category_id IN ($in) ORDER BY a.published_date DESC LIMIT 3";
        $params = array_merge([$article['id']], $cat_ids);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $related_articles = $stmt->fetchAll();
    }
}
?>
<?php if (!empty($related_articles)): ?>
    <section class="related-posts mt-5">
        <h3>Related Posts</h3>
        <ul class="row list-unstyled">
            <?php foreach ($related_articles as $rel): ?>
                <li class="col-md-4 mb-3">
                    <a href="<?= base_url('blog/' . $rel['slug']) ?>" class="d-block card h-100 text-decoration-none text-dark">
                        <?php if (!empty($rel['image_url'])): ?>
                            <img src="<?= htmlspecialchars($rel['image_url']) ?>" alt="<?= htmlspecialchars($rel['title']) ?>" class="card-img-top" style="height:120px;object-fit:cover;" loading="lazy">
                        <?php endif; ?>
                        <div class="card-body">
                            <h5 class="card-title mb-2"><?= htmlspecialchars($rel['title']) ?></h5>
                            <p class="card-text small text-muted">
                                <?php $words = explode(' ', strip_tags($rel['content'])); echo htmlspecialchars(implode(' ', array_slice($words, 0, 15))) . (count($words) > 15 ? '...' : ''); ?>
                            </p>
                        </div>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <script type="application/ld+json">
        {
          "@context": "https://schema.org",
          "@type": "ItemList",
          "itemListElement": [
            <?php foreach ($related_articles as $i => $rel): ?>
            {
              "@type": "ListItem",
              "position": <?= $i+1 ?>,
              "url": "<?= base_url('blog/' . $rel['slug']) ?>",
              "name": "<?= htmlspecialchars($rel['title']) ?>"
            }<?= $i < count($related_articles)-1 ? ',' : '' ?>
            <?php endforeach; ?>
          ]
        }
        </script>
    </section>
<?php endif; ?>
<?php
// Add Speakable schema for blog article
$speakable = [
  '@context' => 'https://schema.org',
  '@type' => 'WebPage',
  'speakable' => [
    '@type' => 'SpeakableSpecification',
    'xpath' => [
      '/html/head/title',
      '/html/body//h1',
      '/html/body//section[contains(@class, "blog-content")]'
    ]
  ],
  'name' => $article['title'],
  'url' => (BASE_URL === '/' ? 'http://localhost' : 'http://localhost' . BASE_URL) . '/blog/' . $article['slug']
];
$page_structured_data = "<script type=\"application/ld+json\">" . json_encode($speakable, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . "</script>\n";
?>
<?php include 'includes/footer.php'; ?>
</body>
</html> 