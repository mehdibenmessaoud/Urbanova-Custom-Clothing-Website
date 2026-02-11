<?php
require_once __DIR__ . '/../includes/db.php';

$pdo = (new Database())->getPdo();

echo "<h2>Running Product Colors Migration</h2>";

// Check if table already exists
$table_check = $pdo->query("SHOW TABLES LIKE 'product_colors'");
$table_exists = $table_check->rowCount() > 0;

if ($table_exists) {
    echo "<p style='color: green;'>✓ Product colors table already exists.</p>";
} else {
    echo "<p>Creating product_colors table...</p>";
    
    try {
        // Create the table
        $sql = "
        CREATE TABLE IF NOT EXISTS `product_colors` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `product_id` int(11) NOT NULL,
          `color_name` varchar(50) NOT NULL,
          `color_code` varchar(7) DEFAULT NULL,
          `front_image` varchar(255) DEFAULT NULL,
          `back_image` varchar(255) DEFAULT NULL,
          `is_active` tinyint(1) DEFAULT 1,
          `sort_order` int(11) DEFAULT 0,
          `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
          `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
          PRIMARY KEY (`id`),
          KEY `product_id` (`product_id`),
          KEY `color_name` (`color_name`),
          KEY `is_active` (`is_active`),
          CONSTRAINT `fk_product_colors_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
        ";
        
        $pdo->exec($sql);
        echo "<p style='color: green;'>✓ Product colors table created successfully.</p>";
        
        // Add some sample colors for product ID 1 if it exists
        $product_check = $pdo->prepare("SELECT id FROM products WHERE id = 1");
        $product_check->execute();
        if ($product_check->fetch()) {
            $sample_colors = [
                ['Black', '#000000', 1],
                ['White', '#FFFFFF', 2],
                ['Gray', '#808080', 3],
                ['Navy', '#000080', 4],
                ['Red', '#FF0000', 5]
            ];
            
            $insert_stmt = $pdo->prepare("INSERT INTO product_colors (product_id, color_name, color_code, sort_order) VALUES (?, ?, ?, ?)");
            foreach ($sample_colors as $color) {
                $insert_stmt->execute([1, $color[0], $color[1], $color[2]]);
            }
            echo "<p style='color: green;'>✓ Added sample colors for product ID 1.</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Error creating table: " . $e->getMessage() . "</p>";
    }
}

// Check table structure
echo "<h3>Table Structure:</h3>";
try {
    $columns = $pdo->query("DESCRIBE product_colors");
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($column = $columns->fetch()) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "<p style='color: red;'>Error checking table structure: " . $e->getMessage() . "</p>";
}

echo "<p><a href='products.php'>Back to Products</a></p>";
?> 