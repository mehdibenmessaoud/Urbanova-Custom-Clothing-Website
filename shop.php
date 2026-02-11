<?php
require_once 'config/config.php';
require_once 'config/db.php';
require_once 'includes/helpers.php';
require_once 'includes/products.php';
require_once 'includes/cart.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Initialize handlers
$products = new Products($pdo);
$cart = new Cart($pdo);
$auth = new Auth($pdo);

// Get categories
$categories = $products->get_categories();

// Get filter parameters
$category_id = isset($_GET['category']) && $_GET['category'] !== '' ? (int)$_GET['category'] : null;
$search = trim($_GET['search'] ?? '');
$min_price = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$max_price = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : null;
$sort = in_array($_GET['sort'] ?? '', ['most_sold', 'newest', 'price_low', 'price_high']) ? $_GET['sort'] : 'most_sold';
$page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1);
$per_page = 12;
$offset = ($page - 1) * $per_page;

// If this is an AJAX partial request, we'll render only the content block later
$is_partial = isset($_GET['partial']) && $_GET['partial'] == '1';

// Initialize order_sql
$order_sql = '';
// Sorting logic
if ($sort === 'most_sold') {
    $order_sql = 'ORDER BY COALESCE((SELECT SUM(oi.quantity) FROM order_items oi WHERE oi.design_id = d.id), 0) DESC, d.created_at DESC';
} elseif ($sort === 'newest') {
    $order_sql = 'ORDER BY d.created_at DESC';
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
if ($search !== '') {
    $where[]     = '(
        d.name  LIKE ? OR 
        d.slug  LIKE ? OR 
        d.tags  LIKE ?
    )';
    $p = "%{$search}%";
    $params[] = $p;
    $params[] = $p;
    $params[] = $p;
}


// Category filtering by category_id
if ($category_id) {
    $where[] = 'd.category_id = ?';
    $params[] = $category_id;
}


// ---- Price filter ----
if ($min_price !== null && $min_price >= 0 && ($max_price === null || $max_price == 0)) {
    // Only min is provided → filter from min upward
    $where[] = 'd.price >= ?';
    $params[] = $min_price;
} elseif ($max_price !== null && $max_price > 0 && ($min_price === null || $min_price == 0)) {
    // Only max is provided → filter up to max
    $where[] = 'd.price <= ?';
    $params[] = $max_price;
} elseif ($min_price !== null && $max_price !== null && $min_price >= 0 && $max_price > 0) {
    // Both are provided → filter between them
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

// After fetching $designs_list, fetch the top 10 most sold design IDs:
$top_sold_stmt = $pdo->query("SELECT d.id FROM designs d LEFT JOIN order_items oi ON oi.design_id = d.id GROUP BY d.id ORDER BY SUM(oi.quantity) DESC LIMIT 10");
$top_sold_ids = $top_sold_stmt->fetchAll(PDO::FETCH_COLUMN);

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_design_to_cart'])) {
    try {
        $design_id = (int)($_POST['design_id'] ?? 0);
        $quantity = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;
        if ($design_id) {
            // Use a special key for designs
            $cart_key = 'design-' . $design_id;
            // Set the quantity directly (don't add to existing)
            $_SESSION['cart'][$cart_key] = $quantity;
            set_flash_message('success', 'Design added to cart successfully!');
        } else {
            set_flash_message('error', 'Invalid design.');
        }
    } catch (Exception $e) {
        set_flash_message('error', $e->getMessage());
    }
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}

$view = isset($_GET['view']) && $_GET['view'] === 'back' ? 'back' : 'front';

// Helper function to build URLs with current parameters
function build_shop_url($new_params = []) {
    global $category_id, $search, $min_price, $max_price, $sort, $view;
    
    $params = [];
    
    // Preserve current parameters
    if ($category_id) $params['category'] = $category_id;
    if ($search) $params['search'] = $search;
    if ($min_price !== null) $params['min_price'] = $min_price;
    if ($max_price !== null) $params['max_price'] = $max_price;
    if ($sort !== 'most_sold') $params['sort'] = $sort;
    if ($view !== 'front') $params['view'] = $view;
    
    // Override with new parameters
    $params = array_merge($params, $new_params);
    
    // Build query string
    $query = http_build_query($params);
    return base_url('shop') . ($query ? '?' . $query : '');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"> 
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop - <?php echo SITE_NAME; ?></title>
    <!-- Updated to modern fonts and styling -->
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@300;400;500;600;700&family=Open+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #ea580c;
            --primary-hover: #dc2626;
            --text-dark: #1f2937;
            --text-muted: #6b7280;
            --border-light: #e5e7eb;
            --bg-light: #f9fafb;
        }
        
        body {
            font-family: 'Open Sans', sans-serif;
            background-color: #ffffff;
            color: var(--text-dark);
        }
        
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, #f97316 100%);
            color: white;
            padding: 4rem 0 3rem;
            margin-bottom: 2rem;
        }
        
        .hero-section h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .filter-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .product-card {
            background: #fff !important;
            color: #1f2937 !important;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
        }
        
        .btn-primary:hover {
            background: var(--primary-hover);
            border-color: var(--primary-hover);
        }
        
        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
        }
        
        .btn-outline-primary:hover {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid var(--border-light);
            padding: 0.75rem 1rem;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(234, 88, 12, 0.25);
        }
        
        .badge {
            font-weight: 500;
            padding: 0.5rem 0.75rem;
            border-radius: 6px;
        }
        
        .like-btn {
            background: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .like-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .pagination .page-link {
            color: var(--text-dark);
            border: 1px solid var(--border-light);
            border-radius: 8px;
            margin: 0 2px;
            padding: 0.75rem 1rem;
        }
        
        .pagination .page-link:hover {
            background: var(--bg-light);
            border-color: var(--primary-color);
        }
        
        .pagination .page-item.active .page-link {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Updated hero section with modern styling -->
    <div class="hero-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h1>Discover Amazing Designs</h1>
                    <p class="lead mb-0">Explore our collection of custom apparel and unique designs created by talented artists</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <!-- Updated sidebar filters with modern styling -->
            <aside class="col-lg-3 mb-4">
                <div class="filter-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filters</h5>
                        <?php if ($category_id || $min_price !== null || $max_price !== null || $search): ?>
                            <a href="<?= base_url('shop') ?>" class="btn btn-sm btn-outline-secondary">Clear All</a>
                        <?php endif; ?>
                    </div>

                    <form id="shop-filters-form" action="" method="GET">
                        <!-- Search -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Search Products</label>
                            <div class="position-relative">
                                <input type="text" name="search" id="search-input" placeholder="Search by name..." 
                                       value="<?php echo htmlspecialchars($search); ?>" 
                                       class="form-control">
                                <i class="fas fa-search position-absolute top-50 end-0 translate-middle-y me-3 text-muted"></i>
                            </div>
                        </div>

                        <!-- Sort -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Sort By</label>
                            <select name="sort" onchange="this.form.submit()" class="form-select">
                                <option value="most_sold" <?php echo $sort === 'most_sold' ? 'selected' : ''; ?>>Most Sold</option>
                                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                                <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                                <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                            </select>
                        </div>

                        <!-- Categories -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Categories</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="category" value="" <?php echo empty($category_id) ? 'checked' : ''; ?>>
                                <label class="form-check-label">All Categories</label>
                            </div>
                            <?php foreach ($categories as $category): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="category" value="<?php echo $category['id']; ?>" 
                                           <?php echo $category_id == $category['id'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label"><?php echo htmlspecialchars($category['name']); ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Price Range -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Price Range</label>
                            <div class="row g-2">
                                <div class="col">
                                    <input type="number" name="min_price" placeholder="Min" 
                                           value="<?php echo $min_price !== null ? htmlspecialchars($min_price) : ''; ?>" 
                                           class="form-control" min="0" step="5">
                                </div>
                                <div class="col">
                                    <input type="number" name="max_price" placeholder="Max" 
                                           value="<?php echo $max_price !== null ? htmlspecialchars($max_price) : ''; ?>" 
                                           class="form-control" min="0" step="5">
                                </div>
                            </div>
                        </div>

                        <!-- View Options -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold">View</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="view" value="front" <?php echo $view === 'front' ? 'checked' : ''; ?>>
                                <label class="form-check-label">Front View</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="view" value="back" <?php echo $view === 'back' ? 'checked' : ''; ?>>
                                <label class="form-check-label">Back View</label>
                            </div>
                        </div>
                    </form>
                </div>
            </aside>
            
            <!-- Updated main content area -->
            <main class="col-lg-9">
                <div id="shop-content">
                <!-- Results Info -->
                <div class="d-flex justify-content-between align-items-center mb-4 p-3 bg-light rounded">
                    <div class="text-muted">
                        <?php
                            $start = $total_designs > 0 ? ($offset + 1) : 0;
                            $end = min($offset + $per_page, $total_designs);
                        ?>
                        Showing <?= $start ?>-<?= $end ?> of <?= $total_designs ?> products
                    </div>
                </div>

                <!-- Products Grid -->
                <?php if (empty($designs_list)): ?>
                    <div class="text-center py-5">
                        <div class="text-muted mb-4" style="font-size: 4rem;">
                            <i class="fas fa-search"></i>
                        </div>
                        <h3 class="mb-3">No designs found</h3>
                        <p class="text-muted mb-4">Try adjusting your search or filter criteria</p>
                        <a href="<?= base_url('shop') ?>" class="btn btn-primary">Browse All Products</a>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($designs_list as $design): ?>
                            <?php
                                // Fetch color swatches for this design's product
                                    $color_swatches = [];
                                    if (!empty($design['product_id'])) {
                                        require_once 'includes/color_helper.php';
                                        $color_swatches = getProductColors($pdo, $design['product_id']);
                                    }
                                    // Fetch average rating and review count for this design
                                    $stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as review_count FROM design_reviews WHERE design_id = ?");
                                    $stmt->execute([$design['id']]);
                                    $review_stats = $stmt->fetch(PDO::FETCH_ASSOC);
                                    $avg_rating = $review_stats['avg_rating'] ? round($review_stats['avg_rating'], 1) : '0.0';
                                    $review_count = $review_stats['review_count'] ?? 0;
                                    // Price breakdown
                                    $stmt = $pdo->prepare('SELECT * FROM designs WHERE id = ?');
                                    $stmt->execute([$design['id']]);
                                    $full_design = $stmt->fetch(PDO::FETCH_ASSOC);
                                    $breakdown = $full_design ? calculate_design_price_breakdown($full_design, $pdo) : ['final_price' => $design['price']];
                                    // --- Discount logic from offers table ---
                                    $discounted_price = null;
$product_id = $design['product_id'] ?? 0;
$final_price = $breakdown['final_price'] ?? 0;

// Fetch product details (especially category)
$stmt = $pdo->prepare("SELECT id, category_id FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if ($product) {
    // Get coupon code from request (shop supports coupon code via GET/POST)
    $coupon_code = isset($_GET['coupon_code']) ? trim($_GET['coupon_code']) : (isset($_POST['coupon_code']) ? trim($_POST['coupon_code']) : '');

    // Load all currently active offers
    $offers = $pdo->query("SELECT * FROM offers WHERE active = 1 AND (start_date IS NULL OR start_date <= NOW()) AND (end_date IS NULL OR end_date >= NOW()) ORDER BY exclusive DESC, stackable DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);

    $eligible_offer = null;

    foreach ($offers as $offer) {
        $applies = false;

        // Control coupon vs auto-apply: coupons require matching code, auto offers must have auto_apply flag
        if ($offer['type'] === 'coupon') {
            if (!$coupon_code || strcasecmp($offer['code'], $coupon_code) !== 0) continue;
        } else {
            if (empty($offer['auto_apply'])) continue;
        }

        // Check if offer applies to this product or category
        if (!empty($offer['applies_to_product_id']) && $offer['applies_to_product_id'] == $product['id']) {
            $applies = true;
        } elseif (!empty($offer['applies_to_category_id']) && $offer['applies_to_category_id'] == $product['category_id']) {
            $applies = true;
        } elseif (empty($offer['applies_to_product_id']) && empty($offer['applies_to_category_id'])) {
            $applies = true;
        }

        if (!$applies) continue;

        // Check rule-specific conditions
        $min_spend = floatval($offer['min_spend'] ?? 0);
        $min_quantity = intval($offer['min_quantity'] ?? 0);
        $value = floatval($offer['value'] ?? 0);
        $qty = 1; // assume quantity 1 for a design preview

        $eligible = false;
        $calculated_discount = 0;

        switch ($offer['offer_rule']) {
            case 'percent_off':
            case 'product_discount':
            case 'category_discount':
                if ($final_price >= $min_spend) {
                    $calculated_discount = $final_price * ($value / 100.0);
                    $eligible = true;
                }
                break;
            case 'amount_off':
                if ($final_price >= $min_spend) {
                    $calculated_discount = $value;
                    $eligible = true;
                }
                break;
            case 'buy_x_get_y_percent':
                if ($qty >= $min_quantity) {
                    $calculated_discount = $final_price * ($value / 100.0);
                    $eligible = true;
                }
                break;
            case 'buy_x_get_y_free':
                if ($qty >= $min_quantity) {
                    $free_qty = floor($qty / $min_quantity);
                    $calculated_discount = $free_qty * $final_price;
                    $eligible = true;
                }
                break;
            case 'first_order':
                if ($user_id ?? null) {
                    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
                    $count_stmt->execute([$user_id]);
                    if ($count_stmt->fetchColumn() == 0) {
                        $calculated_discount = $final_price * ($value / 100.0);
                        $eligible = true;
                    }
                }
                break;
        }

        if ($eligible) {
            $discounted_price = max(0, $final_price - $calculated_discount);
            break; // Stop at first eligible offer (respecting exclusivity order)
        }
    }
}

                            ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="product-card h-100 position-relative" style="cursor: pointer;" onclick="window.open('<?= design_preview_url($design) ?>', '_blank')">
                                    <!-- Bestseller Badge -->
                                    <?php if (in_array($design['id'], $top_sold_ids)): ?>
                                        <span class="position-absolute top-0 start-0 m-3 badge bg-dark">Bestseller</span>
                                    <?php endif; ?>
                                    
                                    <!-- Heart Icon -->
                                    <button class="like-btn position-absolute top-0 end-0 m-3 <?= in_array($design['id'], $user_favorites) ? 'liked' : '' ?>"
                                            onclick="event.stopPropagation(); toggleLike(<?= $design['id'] ?>)"
                                            style="z-index: 10;">
                                        <i class="fas fa-heart" id="heart-<?= $design['id'] ?>" 
                                           style="color: <?= in_array($design['id'], $user_favorites) ? '#ef4444' : '#d1d5db' ?>;"></i>
                                    </button>

                                    <!-- Product Image with per-card front/back toggles -->
                                    <div class="bg-light d-flex align-items-center justify-content-center position-relative" style="height: 250px;">
                                        <?php
                                            $frontSrc = BASE_URL . '/' . ltrim(htmlspecialchars($design['front_preview'] ?? ''), '/\\');
                                            $backSrc  = BASE_URL . '/' . ltrim(htmlspecialchars($design['back_preview'] ?? ''), '/\\');
                                            $initialView = ($view === 'back') ? 'back' : 'front';
                                            $initialSrc = $initialView === 'back' ? $backSrc : $frontSrc;
                                        ?>
                                        <button type="button" class="btn btn-sm btn-light position-absolute start-0 ms-2" style="top:50%; transform:translateY(-50%); z-index:11;" aria-label="Previous view" data-design-id="<?= $design['id'] ?>" data-action="prev" onclick="event.stopPropagation(); toggleCardView(event);">
                                            <i class="fas fa-chevron-left"></i>
                                        </button>

                                        <img id="design-img-<?= $design['id'] ?>" data-front="<?= $frontSrc ?>" data-back="<?= $backSrc ?>" data-view="<?= $initialView ?>" src="<?= $initialSrc ?>" 
                                             alt="<?= htmlspecialchars($design['name']) ?>" 
                                             class="img-fluid p-3" style="max-height: 100%; object-fit: contain;">

                                        <button type="button" class="btn btn-sm btn-light position-absolute end-0 me-2" style="top:50%; transform:translateY(-50%); z-index:11;" aria-label="Next view" data-design-id="<?= $design['id'] ?>" data-action="next" onclick="event.stopPropagation(); toggleCardView(event);">
                                            <i class="fas fa-chevron-right"></i>
                                        </button>
                                    </div>

                                    <!-- Product Info -->
                                    <div class="p-3">
                                        <div class="text-uppercase text-muted small fw-semibold mb-2">
                                            <?= strtoupper($design['product_type']) ?>
                                        </div>
                                        
                                        <h5 class="fw-semibold mb-2"><?= htmlspecialchars($design['name']) ?></h5>
                                        
                                        <p class="text-muted small mb-2">by <?= htmlspecialchars($design['username'] ?? 'Unknown') ?></p>
                                        
                                        <!-- Rating -->
                                        <div class="d-flex align-items-center mb-3">
                                            <i class="fas fa-star text-warning me-1"></i>
                                            <span class="fw-semibold me-1"><?= $avg_rating ?></span>
                                            <span class="text-muted small">(<?= $review_count ?>)</span>
                                        </div>

                                        <!-- Price -->
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <?php if ($discounted_price !== null && $discounted_price < $breakdown['final_price']): ?>
                                                    <span class="h5 fw-bold text-primary mb-0">
                                                        <?= number_format($discounted_price, 2) ?> TND
                                                    </span>
                                                    <span class="text-muted text-decoration-line-through ms-2">
                                                        <?= number_format($breakdown['final_price'], 2) ?> TND
                                                    </span>
                                                <?php else: ?>
                                                    <span class="h5 fw-bold text-primary mb-0">
                                                        <?= number_format($breakdown['final_price'], 2) ?> TND
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <?php if ($design['editable_by_others']): ?>
                                                <a href="<?= base_url('design-studio?edit=' . $design['id']) ?>" 
                                                   class="btn btn-sm btn-outline-primary" onclick="event.stopPropagation();">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Updated pagination with modern styling -->
                    <?php if ($total_pages > 1): ?>
                        <nav class="mt-5">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= build_shop_url(['page' => $page - 1]) ?>">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>

                                <?php 
                                $start = max(1, $page - 2);
                                $end = min($total_pages, $page + 2);
                                
                                for ($i = $start; $i <= $end; $i++): ?>
                                    <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                        <a class="page-link" href="<?= build_shop_url(['page' => $i]) ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= build_shop_url(['page' => $page + 1]) ?>">
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
                </div><!-- /#shop-content -->
            </main>

    <?php if ($is_partial) { 
        // When requested as partial via AJAX, return the content block only and exit
        // The #shop-content was already printed above; nothing else to do.
        exit;
    } ?>

        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Updated JavaScript for modern functionality -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleLike(designId) {
            const heartIcon = document.getElementById('heart-' + designId);
            const likeBtn = heartIcon.parentElement;
            
            // Toggle visual state
            if (likeBtn.classList.contains('liked')) {
                likeBtn.classList.remove('liked');
                heartIcon.style.color = '#ccc';
            } else {
                likeBtn.classList.add('liked');
                heartIcon.style.color = '#ff6b6b';
            }
            
            // Send AJAX request to add/remove from favorites
            fetch('ajax/toggle-favorite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'design_id=' + designId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success message
                    const message = likeBtn.classList.contains('liked') ? 'Added to favorites!' : 'Removed from favorites!';
                    showNotification(message, 'success');
                } else {
                    // Revert visual state if failed
                    if (likeBtn.classList.contains('liked')) {
                        likeBtn.classList.remove('liked');
                        heartIcon.style.color = '#ccc';
                    } else {
                        likeBtn.classList.add('liked');
                        heartIcon.style.color = '#ff6b6b';
                    }
                    showNotification(data.message || 'Error updating favorites', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error updating favorites', 'error');
            });
        }
        
        function showNotification(message, type) {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show position-fixed`;
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notification.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(notification);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 3000);
        }

        // Auto-submit form with debouncing
        (function () {
            const form = document.getElementById('shop-filters-form');
            if (!form) return;

            let debounceTimer;

            function debounceSubmit() {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => form.submit(), 500);
            }

            // Search input
            const searchInput = document.getElementById('search-input');
            if (searchInput) {
                searchInput.addEventListener('input', debounceSubmit);
            }

            // Price inputs
            form.querySelectorAll('input[type="number"]').forEach(input => {
                input.addEventListener('input', debounceSubmit);
            });

            // Radio buttons
            form.querySelectorAll('input[type="radio"]').forEach(input => {
                input.addEventListener('change', () => form.submit());
            });
        })();
    </script>
    <script>
        // Toggle front/back image for a specific card
        function toggleCardView(e) {
            try {
                var btn = e.currentTarget || e.target;
                var designId = btn.getAttribute('data-design-id');
                var action = btn.getAttribute('data-action');
                var img = document.getElementById('design-img-' + designId);
                if (!img) return;
                var current = img.getAttribute('data-view') || 'front';
                var next = current === 'front' ? 'back' : 'front';
                // if action is prev, toggle backwards (same logic here since only two states)
                if (action === 'prev') next = current === 'front' ? 'back' : 'front';
                var src = img.getAttribute('data-' + next);
                if (!src || src.trim() === '' || src.endsWith('/')) {
                    // fallback: if back not available, stay on front and flash
                    img.classList.add('border', 'border-danger');
                    setTimeout(() => img.classList.remove('border', 'border-danger'), 700);
                    return;
                }
                img.src = src;
                img.setAttribute('data-view', next);
            } catch (err) { console.error(err); }
        }
    </script>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php
// Helper function to build query string while preserving existing parameters
function build_query_string($new_params = []) {
    $params = $_GET;
    foreach ($new_params as $key => $value) {
        $params[$key] = $value;
    }
    return http_build_query($params);
}
?>
