<?php
require_once 'config/config.php';

$pdo = (new Database())->getPdo();
$stmt = $pdo->query('SELECT id, name, slug FROM categories');
$categories = $stmt->fetchAll();

echo "<h2>Categories in Database:</h2>";
echo "<table border='1'>";
echo "<tr><th>ID</th><th>Name</th><th>Slug</th></tr>";
foreach($categories as $cat) {
    echo "<tr>";
    echo "<td>{$cat['id']}</td>";
    echo "<td>{$cat['name']}</td>";
    echo "<td>{$cat['slug']}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>Current Folder Mapping:</h2>";
echo "<ul>";
echo "<li>tshirt → t-shirts</li>";
echo "<li>hoodie → hoodie</li>";
echo "<li>cap → caps</li>";
echo "<li>accessories → accessories</li>";
echo "</ul>";
?> 