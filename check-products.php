<?php
require_once 'config/config.php';

$pdo = (new Database())->getPdo();
$stmt = $pdo->query('SELECT p.id, p.name, p.slug, c.name as category_name, c.slug as category_slug FROM products p LEFT JOIN categories c ON p.category_id = c.id');
$products = $stmt->fetchAll();

echo "<h2>Products and Their Categories:</h2>";
echo "<table border='1'>";
echo "<tr><th>ID</th><th>Product Name</th><th>Product Slug</th><th>Category Name</th><th>Category Slug</th></tr>";
foreach($products as $prod) {
    echo "<tr>";
    echo "<td>{$prod['id']}</td>";
    echo "<td>{$prod['name']}</td>";
    echo "<td>{$prod['slug']}</td>";
    echo "<td>{$prod['category_name']}</td>";
    echo "<td>{$prod['category_slug']}</td>";
    echo "</tr>";
}
echo "</table>";
?> 