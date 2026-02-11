<?php
// Clear sitemap cache and regenerate
$cacheFile = 'cache/sitemap.xml';

if (file_exists($cacheFile)) {
    unlink($cacheFile);
    echo "Sitemap cache cleared successfully.\n";
} else {
    echo "No sitemap cache found.\n";
}

echo "You can now access sitemap.php to regenerate the sitemap.\n";
echo "Or visit: http://urbanova.tn/sitemap.php\n"; 