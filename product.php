<?php
require_once 'config/config.php';
require_once 'includes/products.php';
require_once 'includes/cart.php';
require_once 'includes/functions.php';
require_once 'includes/geo_helpers.php';

// Initialize handlers
$products = new Products($pdo);
$cart = new Cart($pdo);

// Get product slug or ID from URL
$product_slug = $_GET['slug'] ?? null;
$product_id = $_GET['id'] ?? null;

if ($product_slug) {
    $product = $products->get_product_by_slug($product_slug);
    if ($product) {
        $product_id = $product['id'];
    }
}

if (!$product_id) {
    header('Location: shop.php');
    exit();
}

// Get product details
try {
    if (!isset($product)) {
        $product = $products->get_product($product_id);
    }
    if (!$product) {
        header('Location: shop.php');
        exit();
    }
    
    // Get product variants
    $variants = $products->get_variants($product_id);
    
    // Get product reviews
    $reviews = $products->get_reviews($product_id);
} catch (Exception $e) {
    set_flash_message('error', $e->getMessage());
    header('Location: shop.php');
    exit();
}

// Handle add to cart
// products.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    try {
        $cart->add_item(
            $product_id,
            (int)$_POST['variant_id'], // Ensure variant_id is cast to int
            (int)$_POST['quantity']    // Ensure quantity is cast to int
        );
        set_flash_message('success', 'Product added to cart successfully!');
    } catch (Exception $e) {
        set_flash_message('error', $e->getMessage());
    }
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}

// Set SEO variables
$page_title = htmlspecialchars($product['name']) . ' | ' . SITE_NAME;
$meta_description = htmlspecialchars($product['meta_description'] ?? $product['description'] ?? '');
$og_title = htmlspecialchars($product['name']);

// Generate E-E-A-T signals for product
$eat_signals = add_eat_signals('product', $product);

// Add Speakable schema and FAQPage JSON-LD if product has FAQs
$speakable = [
  '@context' => 'https://schema.org',
  '@type' => 'WebPage',
  'speakable' => [
    '@type' => 'SpeakableSpecification',
    'xpath' => [
      '/html/head/title',
      '/html/body//h1',
      '/html/body//section[contains(@class, "product-description")]'
    ]
  ],
  'name' => $product['name'],
  'url' => (BASE_URL === '/' ? 'http://localhost' : 'http://localhost' . BASE_URL) . '/products/' . $product['slug']
];
$page_structured_data = "<script type=\"application/ld+json\">" . json_encode($speakable, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . "</script>\n";
// If product has FAQs, add FAQPage JSON-LD
if (!empty($product['faqs'])) {
  $faq_schema = [
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(function($faq) {
      return [
        '@type' => 'Question',
        'name' => $faq['question'],
        'acceptedAnswer' => [
          '@type' => 'Answer',
          'text' => $faq['answer']
        ]
      ];
    }, $product['faqs'])
  ];
  $page_structured_data .= "<script type=\"application/ld+json\">" . json_encode($faq_schema, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . "</script>\n";
}

include 'includes/header.php';
?>

<!-- Product Schema.org JSON-LD with reviews and ratings -->
<script type="application/ld+json">
<?= generate_product_schema($product, $reviews, $variants) ?>
</script>

<!-- Breadcrumb Schema.org JSON-LD -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    {"@type": "ListItem", "position": 1, "name": "Home", "item": "<?php echo (BASE_URL === '/' ? 'http://localhost' : 'http://localhost' . BASE_URL); ?>/"},
    {"@type": "ListItem", "position": 2, "name": "Products", "item": "<?php echo (BASE_URL === '/' ? 'http://localhost' : 'http://localhost' . BASE_URL); ?>/products/"},
    {"@type": "ListItem", "position": 3, "name": "<?= htmlspecialchars($product['name']); ?>", "item": "<?php echo (BASE_URL === '/' ? 'http://localhost' : 'http://localhost' . BASE_URL) . '/products/' . $product['slug']; ?>"}
  ]
}
</script>

<!-- Open Graph and Twitter Card Meta Tags -->
<meta property="og:description" content="<?= htmlspecialchars($product['description']) ?>">
<meta property="og:image" content="<?= $product['image_url'] ?>">
<meta property="og:type" content="product">
<meta property="og:url" content="<?php echo (BASE_URL === '/' ? 'http://localhost' : 'http://localhost' . BASE_URL) . '/products/' . $product['slug']; ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= htmlspecialchars($product['name']) ?>">
<meta name="twitter:description" content="<?= htmlspecialchars($product['description']) ?>">
<meta name="twitter:image" content="<?= $product['image_url'] ?>">

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .product-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            padding: 2rem 0;
        }
        
        .product-gallery {
            position: relative;
        }
        
        .main-image {
            width: 100%;
            aspect-ratio: 1;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 1rem;
        }
        
        .main-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .thumbnail-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
        }
        
        .thumbnail {
            aspect-ratio: 1;
            border-radius: 5px;
            overflow: hidden;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }
        
        .thumbnail.active {
            border-color: var(--primary-color);
        }
        
        .thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .product-info {
            padding: 1rem 0;
        }
        
        .product-title {
            font-size: 2rem;
            color: var(--text-color);
            margin-bottom: 1rem;
        }
        
        .product-price {
            font-size: 1.5rem;
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1.5rem;
        }
        
        .product-price .sale-price {
            color: var(--text-color);
            text-decoration: line-through;
            font-size: 1.2rem;
            margin-right: 0.5rem;
        }
        
        .product-description {
            color: var(--text-color);
            line-height: 1.6;
            margin-bottom: 2rem;
        }
        
        .product-meta {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .meta-item {
            text-align: center;
            padding: 1rem;
            background: var(--background);
            border-radius: 10px;
        }
        
        .meta-item i {
            font-size: 1.5rem;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        
        .meta-item h4 {
            color: var(--text-color);
            margin-bottom: 0.25rem;
        }
        
        .meta-item p {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .product-options {
            margin-bottom: 2rem;
        }
        
        .option-group {
            margin-bottom: 1.5rem;
        }
        
        .option-group h3 {
            color: var(--text-color);
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }
        
        .size-options {
            display: flex;
            gap: 0.5rem;
        }
        
        .size-option {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .size-option:hover {
            border-color: var(--primary-color);
        }
        
        .size-option.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .color-options {
            display: flex;
            gap: 0.5rem;
        }
        
        .color-option {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }
        
        .color-option:hover {
            transform: scale(1.1);
        }
        
        .color-option.active {
            border-color: var(--primary-color);
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .quantity-btn {
            width: 30px;
            height: 30px;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .quantity-btn:hover {
            background: var(--background);
        }
        
        .quantity-input {
            width: 50px;
            text-align: center;
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: 5px;
        }
        
        .add-to-cart {
            width: 100%;
            padding: 1rem;
            background: var(--primary-gradient);
            color: white;
            border: none;
            border-radius: 5px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .add-to-cart:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .reviews-section {
            margin-top: 3rem;
            padding-top: 3rem;
            border-top: 1px solid var(--border-color);
        }
        
        .reviews-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .reviews-header h2 {
            color: var(--text-color);
        }
        
        .review-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            box-shadow: var(--shadow);
        }
        
        .review-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
        }
        
        .reviewer-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .reviewer-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            overflow: hidden;
        }
        
        .reviewer-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .reviewer-name {
            color: var(--text-color);
            font-weight: 500;
        }
        
        .review-date {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .review-rating {
            color: #ffc107;
        }
        
        .review-content {
            color: var(--text-color);
            line-height: 1.6;
        }
        
        @media (max-width: 768px) {
            .product-container {
                grid-template-columns: 1fr;
            }
            
            .product-meta {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <div class="product-container">
            <div class="product-gallery">
                <div class="main-image">
                    <img src="<?php echo $product['image'] ? 'uploads/products/' . $product['image'] : 'assets/images/placeholder.jpg'; ?>"
                        alt="<?= generate_alt_text('product', $product['name']) ?>" id="main-image" loading="lazy">
                </div>
                <div class="thumbnail-grid">
                    <?php if ($product['image']): ?>
                    <div class="thumbnail active">
                        <img src="uploads/products/<?php echo $product['image']; ?>"
                            alt="<?php echo htmlspecialchars($product['name']); ?>"
                            onclick="changeImage(this.src)" loading="lazy">
                    </div>
                    <?php endif; ?>
                    <!-- Add more thumbnails if available -->
                </div>
            </div>
            
            <div class="product-info">
                <h1 class="product-title" style="color: black;"><?php echo $product['name']; ?></h1>
                
                <!-- E-E-A-T signals for product -->
                <div class="product-credentials" style="background: #f8f9fa; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;">
                    <div class="row">
                        <div class="col-md-4">
                            <strong>Brand:</strong> <?= SITE_NAME ?>
                        </div>
                        <div class="col-md-4">
                            <strong>Quality:</strong> Premium Materials
                        </div>
                        <div class="col-md-4">
                            <strong>Printing:</strong> Professional Grade
                        </div>
                    </div>
                </div>
                <div class="product-price">
                    <?php if ($product['sale_price']): ?>
                    <span class="sale-price"><?php echo format_price($product['price'], '$'); ?></span>
                    <?php echo format_price($product['price'], '$'); ?>
                    <?php else: ?>
                    <?php echo format_price($product['price'], '$'); ?>
                    <?php endif; ?>
                </div>
                
                <div class="product-description" style="color: black;">
                    <?php echo nl2br($product['description']); ?>
                </div>
                
                <div class="product-meta">
                    <div class="meta-item">
                        <i class="fas fa-truck"></i>
                        <h4>Free Shipping</h4>
                        <p>On orders over $50</p>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-undo"></i>
                        <h4>Easy Returns</h4>
                        <p>30 day return policy</p>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-shield-alt"></i>
                        <h4>Warranty</h4>
                        <p>2 year warranty</p>
                    </div>
                </div>
                
                <form action="" method="POST" class="product-options">
                    <?php if (!empty($variants)): ?>
                    <div class="option-group">
                        <h3 style="color: black;">Size</h3>
                        <div class="size-options">
                            <?php foreach ($variants as $variant): ?>
                            <div class="size-option" data-variant-id="<?php echo $variant['id']; ?>"
                                onclick="selectSize(this)" style="color: black;">
                                <?php echo $variant['size']; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="option-group">
                        <h3 style="color: black;">Color</h3>
                        <div class="color-options">
                            <?php foreach ($variants as $variant): ?>
                            <div class="color-option" style="background-color: <?php echo $variant['color']; ?>"
                                data-variant-id="<?php echo $variant['id']; ?>"
                                onclick="selectColor(this)">
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="quantity-selector">
                        <button type="button" class="quantity-btn" onclick="decreaseQuantity()">-</button>
                        <input type="number" name="quantity" id="quantity" value="1" min="1" class="quantity-input"
                            onchange="validateQuantity(this)">
                        <button type="button" class="quantity-btn" onclick="increaseQuantity()">+</button>
                    </div>
                    
                    <input type="hidden" name="variant_id" id="variant_id" value="<?php echo $variants[0]['id'] ?? ''; ?>">
                    <button type="submit" name="add_to_cart" class="add-to-cart">
                        Add to Cart
                    </button>
                </form>
            </div>
        </div>
        
        <div class="reviews-section">
            <div class="reviews-header">
                <h2  style="color: black;">Customer Reviews</h2>
                <button class="btn" onclick="showReviewForm()">Write a Review</button>
            </div>
            
            <?php if (!empty($reviews)): ?>
            <?php foreach ($reviews as $review): ?>
            <div class="review-card">
                <div class="review-header">
                    <div class="reviewer-info">
                        <div class="reviewer-avatar">
                            <img src="<?php echo $review['user']['avatar'] ?? 'assets/images/default-avatar.jpg'; ?>"
                                alt="<?php echo $review['user']['username']; ?>">
                        </div>
                        <div>
                            <div class="reviewer-name"><?php echo $review['user']['username']; ?></div>
                            <div class="review-date"><?php echo date('F j, Y', strtotime($review['created_at'])); ?></div>
                        </div>
                    </div>
                    <div class="review-rating">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star<?php echo $i <= $review['rating'] ? '' : '-o'; ?>"></i>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="review-content">
                    <?php echo nl2br($review['comment']); ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <p>No reviews yet. Be the first to review this product!</p>
            <?php endif; ?>
        </div>

        <?php
        // Related products for internal linking
        $related_products = $products->get_related_products($product['category_id'], $product['id']);
        ?>

        <div class="related-products-section" style="margin-top:3rem;">
            <h2 style="color: black;">Related Products</h2>
            <div class="related-products-list" style="display:flex;gap:2rem;flex-wrap:wrap;">
                <?php foreach ($related_products as $rel): ?>
                <div class="related-product-card" style="width:200px;">
                    <a href="<?= base_url('products/' . $rel['slug']) ?>" style="text-decoration:none;color:inherit;">
                        <img src="<?php echo $rel['image'] ? 'uploads/products/' . $rel['image'] : 'assets/images/placeholder.jpg'; ?>" alt="<?php echo htmlspecialchars($rel['name']); ?>" style="width:100%;height:auto;border-radius:8px;" loading="lazy">
                        <div style="font-weight:600;margin-top:0.5rem;">
                            <?php echo htmlspecialchars($rel['name']); ?>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="assets/js/main.js"></script>
    <script>
        // Image gallery
        function changeImage(src) {
            document.getElementById('main-image').src = src;
            document.querySelectorAll('.thumbnail').forEach(thumb => {
                thumb.classList.remove('active');
                if (thumb.querySelector('img').src === src) {
                    thumb.classList.add('active');
                }
            });
        }
        
        // Size selection
        function selectSize(element) {
            document.querySelectorAll('.size-option').forEach(option => {
                option.classList.remove('active');
            });
            element.classList.add('active');
            document.getElementById('variant_id').value = element.dataset.variantId;
        }
        
        // Color selection
        function selectColor(element) {
            document.querySelectorAll('.color-option').forEach(option => {
                option.classList.remove('active');
            });
            element.classList.add('active');
            document.getElementById('variant_id').value = element.dataset.variantId;
        }
        
        // Quantity controls
        function decreaseQuantity() {
            const input = document.getElementById('quantity');
            if (input.value > 1) {
                input.value = parseInt(input.value) - 1;
            }
        }
        
        function increaseQuantity() {
            const input = document.getElementById('quantity');
            input.value = parseInt(input.value) + 1;
        }
        
        function validateQuantity(input) {
            if (input.value < 1) {
                input.value = 1;
            }
        }
        
        // Review form
        function showReviewForm() {
            // Implement review form modal
            alert('Review form coming soon!');
        }
    </script>
</body>
</html> 
