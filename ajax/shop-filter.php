<?php
require_once '../config/config.php';
require_once '../config/db.php';
require_once '../includes/helpers.php';
require_once '../includes/products.php';
require_once '../includes/cart.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$products = new Products($pdo);
$auth = new Auth($pdo);

// Get filter parameters
$category_id = isset($_GET['category']) && $_GET['category'] !== '' ? (int)$_GET['category'] : null;
$search = trim($_GET['search'] ?? '');
$min_price = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$max_price = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : null;
$sort = in_array($_GET['sort'] ?? '', ['most_sold', 'newest', 'price_low', 'price_high']) ? $_GET['sort'] : 'most_sold';
$page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1);
$per_page = 12;
$offset = ($page - 1) * $per_page;
$view = isset($_GET['view']) && $_GET['view'] === 'back' ? 'back' : 'front';

// If sort is most_sold, override sorting and fetch by most sold
if ($sort === 'most_sold') {
    // Use COALESCE to handle null values instead of NULLS LAST
    $order_sql = 'ORDER BY COALESCE((SELECT SUM(oi.quantity) FROM order_items oi WHERE oi.design_id = d.id), 0) DESC, d.created_at DESC';
} elseif ($sort === 'price_low') {
    $order_sql = 'ORDER BY d.price ASC';
} elseif ($sort === 'price_high') {
    $order_sql = 'ORDER BY d.price DESC';
} else {
    $order_sql = 'ORDER BY d.created_at DESC';
}


// Build WHERE clause for designs
$where = ['d.is_public = 1', "d.status = 'approved'"];
$params = [];
if ($search) {
    $where[] = '(d.name LIKE ? OR u.username LIKE ? OR d.product_type LIKE ? OR d.color LIKE ? OR d.description LIKE ? OR d.tags LIKE ?)';
    $params = array_merge($params, array_fill(0, 6, "%$search%"));
}
if ($category_id) {
    $where[] = 'd.category_id = ?';
    $params[] = $category_id;
}


if ($min_price !== null && $max_price === null) {
    $where[] = 'd.price >= ?';
    $params[] = $min_price;
} elseif ($max_price !== null && $min_price === null) {
    $where[] = 'd.price <= ?';
    $params[] = $max_price;
} elseif ($min_price !== null && $max_price !== null) {
    $where[] = 'd.price BETWEEN ? AND ?';
    $params[] = $min_price;
    $params[] = $max_price;
}



$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get total count for pagination
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM designs d JOIN users u ON d.user_id = u.id $where_sql");
$count_stmt->execute($params);
$total_designs = $count_stmt->fetchColumn();
$total_pages = ceil($total_designs / $per_page);

// Fetch filtered designs
$sql = "SELECT d.*, u.username FROM designs d JOIN users u ON d.user_id = u.id $where_sql $order_sql LIMIT $per_page OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$designs_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user's favorite design IDs if logged in
$user_favorites = [];
if ($auth->is_logged_in()) {
    $favorites_stmt = $pdo->prepare("SELECT design_id FROM favorites WHERE user_id = ?");
    $favorites_stmt->execute([$_SESSION['user_id']]);
    $user_favorites = $favorites_stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Get top 10 most sold design IDs
$top_sold_stmt = $pdo->query("SELECT d.id FROM designs d LEFT JOIN order_items oi ON oi.design_id = d.id GROUP BY d.id ORDER BY SUM(oi.quantity) DESC LIMIT 10");
$top_sold_ids = $top_sold_stmt->fetchAll(PDO::FETCH_COLUMN);

// Prepare response data
$designs = [];
foreach ($designs_list as $design) {
    // Get price breakdown
    $stmt = $pdo->prepare('SELECT * FROM designs WHERE id = ?');
    $stmt->execute([$design['id']]);
    $full_design = $stmt->fetch(PDO::FETCH_ASSOC);
    $breakdown = $full_design ? calculate_design_price_breakdown($full_design, $pdo) : ['final_price' => $design['price']];

    $designs[] = [
        'id' => $design['id'],
        'name' => $design['name'],
        'username' => $design['username'],
        'product_type' => $design['product_type'],
        'color' => $design['color'],
        'size' => $design['size'],
        'front_preview' => $design['front_preview'],
        'back_preview' => $design['back_preview'],
        'editable_by_others' => (bool)$design['editable_by_others'],
        'is_favorite' => in_array($design['id'], $user_favorites),
        'is_best_seller' => in_array($design['id'], $top_sold_ids),
        'final_price' => $breakdown['final_price'],
        'view' => $view,
        'description' => $design['description'],
        'tags' => $design['tags'],
        'created_at' => $design['created_at'],
    ];
}

// Return JSON
$response = [
    'success' => true,
    'designs' => $designs,
    'pagination' => [
        'total' => (int)$total_designs,
        'page' => (int)$page,
        'per_page' => (int)$per_page,
        'total_pages' => (int)$total_pages
    ]
];
echo json_encode($response); 