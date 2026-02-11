<?php
require_once 'config/config.php';
require_once 'includes/color_helper.php';

echo "<h1>Fix Hoodie Files</h1>";

$pdo = (new Database())->getPdo();

// Get hoodie product details
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.name LIKE '%hoodie%' OR p.slug LIKE '%hoodie%'
");
$stmt->execute();
$hoodie_products = $stmt->fetchAll();

if (count($hoodie_products) === 0) {
    echo "<p>No hoodie products found in database.</p>";
    exit;
}

$hoodie_product = $hoodie_products[0];
echo "<h2>Hoodie Product: {$hoodie_product['name']}</h2>";
echo "<p><strong>Slug:</strong> {$hoodie_product['slug']}</p>";
echo "<p><strong>Category:</strong> {$hoodie_product['category_name']} ({$hoodie_product['category_slug']})</p>";

// Check what files exist in hoodie folder
$hoodie_dir = __DIR__ . '/assets/images/hoodie/';
if (!is_dir($hoodie_dir)) {
    echo "<p>Hoodie directory does not exist!</p>";
    exit;
}

$files = scandir($hoodie_dir);
$hoodie_files = array_filter($files, function($file) {
    return $file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'png';
});

echo "<h3>Current files in hoodie/ folder:</h3>";
echo "<ul>";
foreach($hoodie_files as $file) {
    echo "<li>{$file}</li>";
}
echo "</ul>";

// Check if files need to be renamed
$product_slug = $hoodie_product['slug'];
$needs_rename = false;

foreach($hoodie_files as $file) {
    if (strpos($file, 'hooh_') === 0) {
        $needs_rename = true;
        break;
    }
}

if ($needs_rename) {
    echo "<h3>Fixing file names...</h3>";
    
    foreach($hoodie_files as $file) {
        if (strpos($file, 'hooh_') === 0) {
            $new_name = str_replace('hooh_', $product_slug . '_', $file);
            $old_path = $hoodie_dir . $file;
            $new_path = $hoodie_dir . $new_name;
            
            if (rename($old_path, $new_path)) {
                echo "<p>✓ Renamed: {$file} → {$new_name}</p>";
            } else {
                echo "<p>✗ Failed to rename: {$file}</p>";
            }
        }
    }
    
    echo "<h3>Files after renaming:</h3>";
    $files_after = scandir($hoodie_dir);
    $hoodie_files_after = array_filter($files_after, function($file) {
        return $file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'png';
    });
    
    echo "<ul>";
    foreach($hoodie_files_after as $file) {
        echo "<li>{$file}</li>";
    }
    echo "</ul>";
} else {
    echo "<p>✓ File names look correct.</p>";
}

// Test the expected paths
echo "<h3>Testing expected image paths:</h3>";
$colors = getProductColors($pdo, $hoodie_product['id']);

if (count($colors) > 0) {
    foreach($colors as $color) {
        $color_name_lower = strtolower($color['color_name']);
        $front_path = "assets/images/hoodie/{$product_slug}_{$color_name_lower}_front.png";
        $back_path = "assets/images/hoodie/{$product_slug}_{$color_name_lower}_back.png";
        
        $front_exists = file_exists($front_path);
        $back_exists = file_exists($back_path);
        
        echo "<p><strong>{$color['color_name']}:</strong></p>";
        echo "<p>Front: {$front_path} - " . ($front_exists ? '✓ Exists' : '✗ Missing') . "</p>";
        echo "<p>Back: {$back_path} - " . ($back_exists ? '✓ Exists' : '✗ Missing') . "</p>";
        
        if ($front_exists) {
            echo "<img src='{$front_path}' style='width: 150px; height: 150px; object-fit: contain; border: 1px solid #ccc; margin: 5px;'>";
        }
        if ($back_exists) {
            echo "<img src='{$back_path}' style='width: 150px; height: 150px; object-fit: contain; border: 1px solid #ccc; margin: 5px;'>";
        }
    }
} else {
    echo "<p>No colors found for hoodie product.</p>";
}

echo "<h3>Test Complete</h3>";
echo "<p><a href='debug-hoodie-issue.php'>View Debug Info</a></p>";
?> 