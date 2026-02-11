<?php
// seo_test.php - Comprehensive SEO Checker for your Blog system

function fetch_url($url) {
    $options = [
        "http" => [
            "method" => "GET",
            "header" => "User-Agent: SEO-Test-Bot\r\n"
        ]
    ];
    $context = stream_context_create($options);
    return @file_get_contents($url, false, $context);
}

function check_tag($html, $tag, $attr = null, $value = null) {
    if (!$html) return false;
    $dom = new DOMDocument();
    @$dom->loadHTML($html);
    $tags = $dom->getElementsByTagName($tag);
    foreach ($tags as $element) {
        if ($attr === null) return true;
        if ($element->hasAttribute($attr) && ($value === null || $element->getAttribute($attr) == $value)) {
            return true;
        }
    }
    return false;
}

function normalize_url($url) {
    // Remove protocol and domain, keep path only
    $parts = parse_url($url);
    return isset($parts['path']) ? $parts['path'] : $url;
}

function check_seo($url) {
    echo "Testing $url\n";
    $html = fetch_url($url);
    if (!$html) {
        echo "ERROR: Unable to fetch URL\n\n";
        return;
    }
    $checks = [
        "Title tag" => check_tag($html, "title"),
        "Meta description" => check_tag($html, "meta", "name", "description"),
        "Canonical tag" => check_tag($html, "link", "rel", "canonical"),
        "Meta robots" => check_tag($html, "meta", "name", "robots"),
        "OG:title" => check_tag($html, "meta", "property", "og:title"),
        "OG:description" => check_tag($html, "meta", "property", "og:description"),
        "OG:image" => check_tag($html, "meta", "property", "og:image"),
        "Twitter Cards" => check_tag($html, "meta", "name", "twitter:card"),
        "H1 tag" => check_tag($html, "h1"),
        "JSON-LD structured data" => preg_match('/<script type="application\/ld\+json">.*<\/script>/s', $html) ? true : false,
        "All images have alt" => (function($html) {
            $dom = new DOMDocument();
            @$dom->loadHTML($html);
            $images = $dom->getElementsByTagName('img');
            foreach ($images as $img) {
                if (!$img->hasAttribute('alt') || trim($img->getAttribute('alt')) === '') {
                    return false;
                }
            }
            return true;
        })($html),
        // Pagination: pass if either rel="next" or rel="prev" is present
        "Pagination" => preg_match('/rel="next"/', $html) || preg_match('/rel="prev"/', $html),
        // Tags in content: match any tag link containing /blog/tag/ (even with subfolders)
        "Tags in content" => preg_match('/<a[^>]+href=["\'].*blog\/tag\//i', $html),
        // Related articles block: pass if 'related articles' or 'related posts' (case-insensitive) is present
        "Related articles block" => preg_match('/related (articles|posts)/i', $html),
        // Sitemap entry: normalize URLs to match project subfolder and check for presence in sitemap.xml
        "Sitemap entry" => (function($url) {
            $sitemap = fetch_url('http://localhost/sitemap.xml');
            if (!$sitemap) return false;
            $needle = normalize_url($url);
            return strpos($sitemap, $needle) !== false;
        })($url)
    ];

    foreach ($checks as $item => $result) {
        echo $item . ": " . ($result ? "OK ✅" : "MISSING ❌") . "\n";
    }
    echo "\n";
}

// Example URLs to test
$blog_base = "http://urbanova.tn/blog";

$urls_to_test = [
    "$blog_base/",
    "$blog_base/sample-blog-post",
    "$blog_base/tag/seo",
    "$blog_base/category/news"
];

foreach ($urls_to_test as $url) {
    check_seo($url);
}
