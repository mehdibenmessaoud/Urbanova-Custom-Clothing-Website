<?php
require_once 'config/config.php';
require_once 'includes/products.php';
include_once 'includes/functions.php';

// Configuration
$baseUrl = 'https://urbanova.tn';
$sitemapCacheFile = 'cache/sitemap.xml';
$cacheExpiry = 3600; // 1 hour

// Check if cached sitemap is still valid
if (file_exists($sitemapCacheFile) && (time() - filemtime($sitemapCacheFile)) < $cacheExpiry) {
    header('Content-Type: application/xml; charset=utf-8');
    echo file_get_contents($sitemapCacheFile);
    exit;
}

$products = new Products($pdo);
$blog = class_exists('Blog') ? new Blog($pdo) : null;

// Use array to prevent duplicates
$urls = [];

// Helper function to add URL with priority and changefreq
function addUrl(&$urls, $loc, $lastmod, $priority = '0.5', $changefreq = 'weekly') {
    $urls[$loc] = [
        'loc' => $loc,
        'lastmod' => $lastmod,
        'priority' => $priority,
        'changefreq' => $changefreq
    ];
}

// Homepage (highest priority)
addUrl($urls, $baseUrl . '/', date('Y-m-d'), '1.0', 'daily');

// Products
foreach ($products->get_products(null, 10000, 0) as $product) {
    addUrl($urls, 
        $baseUrl . '/products/' . $product['slug'], 
        date('Y-m-d', strtotime($product['updated_at'] ?? $product['created_at'])), 
        '0.8', 
        'weekly'
    );
}

// Blog articles
$articles = $pdo->query('SELECT slug, tags, created_at FROM blog_articles')->fetchAll(PDO::FETCH_ASSOC);
$all_tags = [];

foreach ($articles as $article) {
    addUrl($urls, 
        $baseUrl . '/blog/' . $article['slug'], 
        date('Y-m-d', strtotime($article['created_at'])), 
        '0.9', 
        'weekly'
    );
    
    // Collect tags
    if (!empty($article['tags'])) {
        foreach (explode(',', $article['tags']) as $tag) {
            $tag = trim($tag);
            if ($tag) $all_tags[$tag] = true;
        }
    }
}

// Add tag pages (clean URLs only)
foreach (array_keys($all_tags) as $tag) {
    addUrl($urls, 
        $baseUrl . '/blog/tag/' . urlencode($tag), 
        date('Y-m-d'), 
        '0.6', 
        'weekly'
    );
}

// Add category pages
$categories = $pdo->query('SELECT slug, updated_at, created_at FROM blog_categories')->fetchAll(PDO::FETCH_ASSOC);
foreach ($categories as $cat) {
    addUrl($urls, 
        $baseUrl . '/blog/category/' . $cat['slug'], 
        date('Y-m-d', strtotime($cat['updated_at'] ?? $cat['created_at'])), 
        '0.7', 
        'weekly'
    );
}

// Add blog index page (ONLY the canonical version, no duplicates)
addUrl($urls, $baseUrl . '/blog/', date('Y-m-d'), '0.8', 'daily');

// Add paginated blog index pages (ONLY page 2 and beyond, no page=1)
$total_posts = $pdo->query('SELECT COUNT(*) FROM blog_articles')->fetchColumn();
$per_page = 10;
$total_pages = ceil($total_posts / $per_page);
for ($i = 2; $i <= $total_pages; $i++) {
    addUrl($urls, 
        $baseUrl . '/blog/index.php?page=' . $i, 
        date('Y-m-d'), 
        '0.5', 
        'weekly'
    );
}

// Add paginated tag pages (ONLY page 2 and beyond, no page=1)
$tags = $pdo->query('SELECT tags FROM blog_articles')->fetchAll(PDO::FETCH_COLUMN);
$all_tags = [];
foreach ($tags as $taglist) {
    foreach (explode(',', $taglist) as $tag) {
        $tag = trim($tag);
        if ($tag) $all_tags[$tag] = true;
    }
}

foreach (array_keys($all_tags) as $tag) {
    $count_stmt = $pdo->prepare('SELECT COUNT(*) FROM blog_articles WHERE FIND_IN_SET(?, tags)');
    $count_stmt->execute([$tag]);
    $total_tag_posts = $count_stmt->fetchColumn();
    $total_tag_pages = ceil($total_tag_posts / $per_page);
    
    // Only add pages 2 and beyond (page 1 is the canonical /blog/tag/tagname)
    for ($i = 2; $i <= $total_tag_pages; $i++) {
        addUrl($urls, 
            $baseUrl . '/blog/tag/' . urlencode($tag) . '?page=' . $i, 
            date('Y-m-d'), 
            '0.5', 
            'weekly'
        );
    }
}

// Add paginated category pages (ONLY page 2 and beyond, no page=1)
$categories = $pdo->query('SELECT slug FROM blog_categories')->fetchAll(PDO::FETCH_COLUMN);
foreach ($categories as $cat_slug) {
    $count_stmt = $pdo->prepare('SELECT COUNT(*) FROM blog_article_categories bac JOIN blog_categories c ON bac.category_id = c.id WHERE c.slug = ?');
    $count_stmt->execute([$cat_slug]);
    $total_cat_posts = $count_stmt->fetchColumn();
    $total_cat_pages = ceil($total_cat_posts / $per_page);
    
    // Only add pages 2 and beyond (page 1 is the canonical /blog/category/catname)
    for ($i = 2; $i <= $total_cat_pages; $i++) {
        addUrl($urls, 
            $baseUrl . '/blog/category/' . urlencode($cat_slug) . '?page=' . $i, 
            date('Y-m-d'), 
            '0.5', 
            'weekly'
        );
    }
}

// Add public designs
$designs = $pdo->query('SELECT id, created_at FROM designs WHERE is_public = 1')->fetchAll(PDO::FETCH_ASSOC);
foreach ($designs as $design) {
    addUrl($urls, 
        $baseUrl . '/design-preview?id=' . $design['id'], 
        date('Y-m-d', strtotime($design['created_at'])), 
        '0.7', 
        'weekly'
    );
}

// Add design studio main page (load from config or use constant)
$designStudioSlug = defined('DESIGN_STUDIO_SLUG') ? DESIGN_STUDIO_SLUG : 'design-studio';
addUrl($urls, 
    $baseUrl . '/' . $designStudioSlug, 
    date('Y-m-d'), 
    '0.8', 
    'weekly'
);

// Remove test URLs that were causing duplicates - these should be generated dynamically
// Only keep essential test URLs if they're actually needed for development

// Create XML sitemap
header('Content-Type: application/xml; charset=utf-8');
$xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>');

foreach ($urls as $url) {
    $urlTag = $xml->addChild('url');
    $urlTag->addChild('loc', htmlspecialchars($url['loc']));
    $urlTag->addChild('lastmod', $url['lastmod']);
    $urlTag->addChild('changefreq', $url['changefreq']);
    $urlTag->addChild('priority', $url['priority']);
}

$sitemapContent = $xml->asXML();

// Create cache directory if it doesn't exist
if (!is_dir('cache')) {
    mkdir('cache', 0755, true);
}

// Save to both cache file and main sitemap.xml
file_put_contents($sitemapCacheFile, $sitemapContent);
file_put_contents('sitemap.xml', $sitemapContent);

// Ping search engines
function pingSearchEngines($sitemapUrl) {
    $searchEngines = [
        'https://www.google.com/ping?sitemap=' . urlencode($sitemapUrl),
        'https://www.bing.com/ping?sitemap=' . urlencode($sitemapUrl)
    ];
    
    foreach ($searchEngines as $url) {
        try {
            $context = stream_context_create([
                'http' => [
                    'timeout' => 5,
                    'user_agent' => 'SitemapPinger/1.0'
                ]
            ]);
            file_get_contents($url, false, $context);
        } catch (Exception $e) {
            // Silently fail - don't break sitemap generation
        }
    }
}

// Ping search engines (only if not in development)
if (!strpos($baseUrl, 'localhost')) {
    pingSearchEngines($baseUrl . '/sitemap.xml');
}

echo $sitemapContent; 
