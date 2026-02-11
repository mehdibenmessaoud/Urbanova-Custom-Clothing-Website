<?php
require_once 'config/config.php';
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/geo_helpers.php';
require_once 'includes/url_helpers.php';

// Set SEO variables
$page_title = 'Home - Custom Clothing Design Platform';
$meta_description = 'Create custom apparel that speaks your language. From trendy t-shirts to stylish hoodies, bring your vision to life with our easy-to-use design studio.';
$og_title = 'Design Your Style - Custom Clothing Platform';

// Override the header brand on the homepage to use the provided Urbanova image.
// Place the logo file at: assets/images/urbanova-logo.png (path: /Urbanova/assets/images/urbanova-logo.png)
$custom_brand_image = BASE_URL . '/assets/images/urbanova-logo.png';

include 'includes/header.php';

// Initialize auth
$auth = new Auth($pdo);

// Get trending designs (most popular designs)
$trending_designs_stmt = $pdo->prepare("
    SELECT d.*, u.username, COUNT(f.design_id) as favorite_count
    FROM designs d 
    JOIN users u ON d.user_id = u.id 
    LEFT JOIN favorites f ON d.id = f.design_id
    WHERE d.is_public = 1 
    GROUP BY d.id
    ORDER BY favorite_count DESC, d.created_at DESC 
    LIMIT 8
");
$trending_designs_stmt->execute();
$trending_designs = $trending_designs_stmt->fetchAll();

// Get latest designs
$latest_designs_stmt = $pdo->prepare("
    SELECT d.*, u.username 
    FROM designs d 
    JOIN users u ON d.user_id = u.id 
    WHERE d.is_public = 1 
    ORDER BY d.created_at DESC 
    LIMIT 6
");
$latest_designs_stmt->execute();
$latest_designs = $latest_designs_stmt->fetchAll();

// Get user favorites if logged in
$user_favorites = [];
if ($auth->is_logged_in()) {
    $favorites_stmt = $pdo->prepare("SELECT design_id FROM favorites WHERE user_id = ?");
    $favorites_stmt->execute([$_SESSION['user_id']]);
    $user_favorites = $favorites_stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Get all hero-design images in the folder (support .jpg and .png)
// Try a brace pattern first (faster/cleaner). If that fails (some builds of PHP on Windows may not support GLOB_BRACE), fall back to merging separate globs.
$hero_images = @glob(__DIR__ . '/assets/images/hero-design*.{jpg,png}', GLOB_BRACE);
if ($hero_images === false) {
    $hero_images = array_merge(
        glob(__DIR__ . '/assets/images/hero-design*.jpg') ?: [],
        glob(__DIR__ . '/assets/images/hero-design*.png') ?: []
    );
}

// Normalize/unique and sort for deterministic order
if (!empty($hero_images)) {
    $hero_images = array_values(array_unique($hero_images));
    natsort($hero_images);
    $hero_images = array_values($hero_images);
}

$hero_images_urls = array_map(function($path) {
    return base_url('assets/images/' . basename($path));
}, $hero_images ?: []);
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="hero-container">
        <div class="hero-content">
            <div class="hero-text">
                <h1 class="hero-title">
                    Design Your <span class="text-gradient">Perfect</span> Style
                </h1>
                <p class="hero-subtitle">
                    Create custom apparel that speaks your language. From trendy t-shirts to stylish hoodies, 
                    bring your vision to life with our intuitive design studio.
                </p>
                <div class="hero-buttons">
                    <a href="<?= base_url('shop') ?>" class="btn-primary">
                        <i class="bi bi-shop"></i>
                        Explore Shop
                    </a>
                    <a href="<?= base_url('design-studio') ?>" class="btn-secondary">
                        <i class="bi bi-palette"></i>
                        Start Designing
                    </a>
                </div>
                <?php
                require_once 'includes/statistics_helper.php';
                $stats = new StatisticsHelper($pdo);
                $statistics = $stats->getStatistics();
                ?>
                <div class="hero-stats">
                    <div class="stat">
                        <span class="stat-number"><?php echo $statistics['customers']; ?></span>
                        <span class="stat-label">Happy Customers</span>
                    </div>
                    <div class="stat">
                        <span class="stat-number"><?php echo $statistics['designs']; ?></span>
                        <span class="stat-label">Designs Created</span>
                    </div>
                    <div class="stat">
                        <span class="stat-number"><?php echo $statistics['support']; ?></span>
                        <span class="stat-label">Support</span>
                    </div>
                </div>
            </div>
            <div class="hero-visual">
                <div class="hero-card">
                    <img id="heroImage" src="<?= !empty($hero_images_urls) ? $hero_images_urls[0] : base_url('assets/images/placeholder.jpg') ?>" 
                         alt="Custom T-shirt Design" 
                         class="hero-image"
                         onerror="this.src='<?= base_url('assets/images/placeholder.jpg') ?>'">
                    <div class="hero-card-overlay">
                        <div class="design-tools">
                            <?php $tool_link = $auth->is_logged_in() ? base_url('design-studio') : base_url('register'); ?>
                            <a href="<?= $tool_link ?>" class="tool-item" style="text-decoration:none;">
                                <i class="bi bi-palette"></i>
                                <span>Colors</span>
                            </a>
                            <a href="<?= $tool_link ?>" class="tool-item" style="text-decoration:none;">
                                <i class="bi bi-fonts"></i>
                                <span>Fonts</span>
                            </a>
                            <a href="<?= $tool_link ?>" class="tool-item" style="text-decoration:none;">
                                <i class="bi bi-image"></i>
                                <span>Graphics</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="features-section">
    <div class="container">
        <div class="section-header">
            <h2>Why Choose <?= SITE_NAME ?>?</h2>
            <p>Everything you need to create amazing custom apparel</p>
        </div>
        
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="bi bi-palette"></i>
                </div>
                <h3>Easy Design Studio</h3>
                <p>Intuitive drag-and-drop interface makes designing your custom apparel simple and fun.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="bi bi-award"></i>
                </div>
                <h3>Premium Quality</h3>
                <p>High-quality fabrics and professional printing ensure your designs look amazing and last long.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="bi bi-lightning"></i>
                </div>
                <h3>Fast Production</h3>
                <p>Quick turnaround times mean you'll have your custom apparel in your hands sooner.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="bi bi-truck"></i>
                </div>
                <h3>Free Shipping</h3>
                <p>Enjoy free shipping on orders over $50. Fast, reliable delivery worldwide.</p>
            </div>
        </div>
    </div>
</section>

<!-- Trending Designs Section -->
<?php if (!empty($trending_designs)): ?>
<section class="designs-section">
    <div class="container">
        <div class="section-header">
            <h2>Trending Designs</h2>
            <p>Discover the most popular designs from our creative community</p>
        </div>
        
        <div class="designs-grid">
            <?php foreach ($trending_designs as $design): ?>
            <div class="design-card">
                <div class="design-image">
                    <?php if ($design['front_preview']): ?>
                        <img src="<?= BASE_URL . '/' . ltrim(htmlspecialchars($design['front_preview']), '/\\\\') ?>" 
                             alt="<?= htmlspecialchars($design['name']) ?>" 
                             class="design-img">
                    <?php else: ?>
                        <div class="design-placeholder">
                            <i class="bi bi-image"></i>
                        </div>
                    <?php endif; ?>
                    <div class="design-overlay">
                        <a href="<?= design_preview_url($design) ?>" class="btn-view">
                            <i class="bi bi-eye"></i>
                            View Design
                        </a>
                    </div>
                </div>
                <div class="design-info">
                    <h4><?= htmlspecialchars($design['name']) ?></h4>
                    <p class="designer">by <?= htmlspecialchars($design['username']) ?></p>
                    <div class="design-meta">
                        <span class="product-type"><?= ucfirst(htmlspecialchars($design['product_type'])) ?></span>
                        <span class="separator">•</span>
                        <span class="color"><?= ucfirst(htmlspecialchars($design['color'])) ?></span>
                    </div>
                    <div class="design-footer">
                        <?php
                        $stmt = $pdo->prepare('SELECT * FROM designs WHERE id = ?');
                        $stmt->execute([$design['id']]);
                        $full_design = $stmt->fetch(PDO::FETCH_ASSOC);
                        $breakdown = $full_design ? calculate_design_price_breakdown($full_design, $pdo) : ['final_price' => $design['price']];
                        // Apply auto offers for listing (no coupon code on homepage)
                        $discounted_price = null;
                        if ($full_design) {
                            $discounted_price = get_discounted_price_for_design($full_design, $pdo, null, $_SESSION['user_id'] ?? null);
                        }
                        ?>
                        <?php if ($discounted_price !== null && $discounted_price < $breakdown['final_price']): ?>
                            <span class="price"><?= number_format($discounted_price, 2) ?> TND</span>
                            <div class="text-muted"><del><?= number_format($breakdown['final_price'], 2) ?> TND</del></div>
                        <?php else: ?>
                            <span class="price"><?= number_format($breakdown['final_price'], 2) ?> TND</span>
                        <?php endif; ?>
                        <div class="design-actions">
                            <button class="btn-favorite <?= in_array($design['id'], $user_favorites) ? 'active' : '' ?>" 
                                    data-design-id="<?= $design['id'] ?>">
                                <i class="bi bi-heart<?= in_array($design['id'], $user_favorites) ? '-fill' : '' ?>"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="section-footer">
            <a href="<?= base_url('shop') ?>" class="btn-primary">
                View All Designs
                <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- How It Works Section -->
<section class="how-it-works-section">
    <div class="container">
        <div class="section-header">
            <h2>How It Works</h2>
            <p>Create your custom apparel in just a few simple steps</p>
        </div>
        
        <div class="steps-grid">
            <div class="step-card">
                <div class="step-number">1</div>
                <div class="step-content">
                    <h3>Choose Your Product</h3>
                    <p>Select from our range of high-quality t-shirts, hoodies, and accessories.</p>
                </div>
            </div>
            
            <div class="step-card">
                <div class="step-number">2</div>
                <div class="step-content">
                    <h3>Design & Customize</h3>
                    <p>Use our design studio to add text, images, and graphics to create your perfect design.</p>
                </div>
            </div>
            
            <div class="step-card">
                <div class="step-number">3</div>
                <div class="step-content">
                    <h3>Order & Enjoy</h3>
                    <p>Place your order and we'll print and ship your custom apparel directly to you.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
    <div class="container">
        <div class="cta-content">
            <h2>Ready to Create Something Amazing?</h2>
            <p>Join thousands of creators who are already designing their own custom apparel</p>
            <div class="cta-buttons">
                <?php if ($auth->is_logged_in()): ?>
                    <a href="<?= base_url('design-studio') ?>" class="btn-primary">
                        <i class="bi bi-palette"></i>
                        Start Designing Now
                    </a>
                <?php else: ?>
                    <a href="<?= base_url('register') ?>" class="btn-primary">
                        <i class="bi bi-person-plus"></i>
                        Join Now - It's Free
                    </a>
                <?php endif; ?>
                <a href="<?= base_url('shop') ?>" class="btn-secondary">
                    <i class="bi bi-shop"></i>
                    Browse Shop
                </a>
            </div>
        </div>
    </div>
</section>

<style>
/* Hero Section - FIXED VERSION */
.hero-section {
    background: linear-gradient(135deg, var(--surface) 0%, var(--background) 100%);
    padding: 6rem 0;
    overflow: hidden;
    position: relative;
}

.hero-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 2rem;
}

.hero-content {
    display: grid;
    grid-template-columns: 1fr 1.2fr;
    gap: 6rem;
    align-items: center;
    min-height: 600px;
}

.hero-text {
    display: flex;
    flex-direction: column;
    gap: 2rem;
    z-index: 2;
}

.hero-title {
    font-family: 'Work Sans', sans-serif;
    font-size: 3.5rem;
    font-weight: 700;
    line-height: 1.1;
    color: var(--text-primary);
    margin: 0;
}

.text-gradient {
    background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.hero-subtitle {
    font-size: 1.25rem;
    color: var(--text-secondary);
    line-height: 1.6;
    margin: 0;
    max-width: 500px;
}

.hero-buttons {
    display: flex;
    gap: 1.5rem;
    flex-wrap: wrap;
}

.btn-primary, .btn-secondary {
    display: inline-flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1rem 2rem;
    border-radius: var(--radius);
    text-decoration: none;
    font-weight: 600;
    font-size: 1rem;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.btn-primary {
    background: var(--primary);
    color: white;
}

.btn-primary:hover {
    background: var(--primary-hover);
    color: white;
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
}

.btn-secondary {
    background: transparent;
    color: var(--primary);
    border-color: var(--primary);
}

.btn-secondary:hover {
    background: var(--primary);
    color: white;
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
}

.hero-stats {
    display: flex;
    gap: 3rem;
    margin-top: 2rem;
}

.stat {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.stat-number {
    font-family: 'Work Sans', sans-serif;
    font-size: 2rem;
    font-weight: 700;
    color: var(--primary);
}

.stat-label {
    font-size: 0.875rem;
    color: var(--text-secondary);
    margin-top: 0.25rem;
}

.hero-visual {
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
    height: 100%;
}

/* FIXED: Much larger and better positioned hero card */
.hero-card {
    position: relative;
    background: white;
    border-radius: 2rem;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    overflow: hidden;
    width: 100%;
    max-width: 600px;
    transform: rotate(-3deg);
    transition: all 0.4s ease;
    z-index: 1;
}

.hero-card:hover {
    transform: rotate(-1deg) scale(1.05);
    box-shadow: 0 35px 60px -12px rgba(0, 0, 0, 0.35);
}

/* FIXED: Proper image sizing + smooth transition for swaps */
.hero-image {
    width: 100%;
    height: 600px;
    object-fit: cover;
    display: block;
    transition: opacity 0.8s cubic-bezier(.2,.8,.2,1), transform 0.8s cubic-bezier(.2,.8,.2,1);
    will-change: opacity, transform;
    opacity: 1;
}
.hero-image.fade {
    opacity: 0;
    transform: scale(0.985) rotate(-1deg);
}

/* FIXED: Better overlay positioning and styling */
.hero-card-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(180deg, transparent 0%, rgba(0,0,0,0.8) 50%, rgba(0,0,0,0.95) 100%);
    padding: 4rem 2.5rem 2.5rem;
}

.design-tools {
    display: flex;
    gap: 2rem;
    justify-content: center;
    align-items: center;
}

.tool-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.75rem;
    color: white;
    font-size: 0.875rem;
    font-weight: 500;
    transition: transform 0.3s ease;
}

.tool-item:hover {
    transform: translateY(-5px);
}

.tool-item i {
    font-size: 1.75rem;
    color: var(--accent);
    background: rgba(255, 255, 255, 0.15);
    padding: 1rem;
    border-radius: 1rem;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
}

.tool-item:hover i {
    background: rgba(255, 255, 255, 0.25);
    color: white;
}

/* Floating design elements */
.hero-visual::before {
    content: '';
    position: absolute;
    top: 10%;
    right: -5%;
    width: 100px;
    height: 100px;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    border-radius: 50%;
    opacity: 0.1;
    z-index: 0;
}

.hero-visual::after {
    content: '';
    position: absolute;
    bottom: 15%;
    left: -10%;
    width: 150px;
    height: 150px;
    background: linear-gradient(135deg, var(--accent), var(--primary));
    border-radius: 2rem;
    opacity: 0.1;
    z-index: 0;
    transform: rotate(45deg);
}

/* Sections */
.features-section, .designs-section, .how-it-works-section {
    padding: 4rem 0;
}

.features-section {
    background: var(--background);
}

.designs-section {
    background: var(--surface);
}

.how-it-works-section {
    background: var(--background);
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 1.5rem;
}

.section-header {
    text-align: center;
    margin-bottom: 3rem;
}

.section-header h2 {
    font-family: 'Work Sans', sans-serif;
    font-size: 2.25rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 0.75rem;
}

.section-header p {
    font-size: 1.125rem;
    color: var(--text-secondary);
    max-width: 600px;
    margin: 0 auto;
}

/* Features Grid */
.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
}

.feature-card {
    background: white;
    padding: 2rem;
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    text-align: center;
    transition: all 0.3s ease;
    border: 1px solid var(--border);
}

.feature-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-lg);
}

.feature-icon {
    width: 4rem;
    height: 4rem;
    background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
    color: white;
    font-size: 1.5rem;
}

.feature-card h3 {
    font-family: 'Work Sans', sans-serif;
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.75rem;
}

.feature-card p {
    color: var(--text-secondary);
    line-height: 1.6;
}

/* Designs Grid */
.designs-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 3rem;
}

.design-card {
    background: white;
    border-radius: var(--radius);
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    transition: all 0.3s ease;
    border: 1px solid var(--border);
}

.design-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-lg);
}

.design-image {
    position: relative;
    height: 200px;
    overflow: hidden;
}

.design-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.design-card:hover .design-img {
    transform: scale(1.05);
}

.design-placeholder {
    width: 100%;
    height: 100%;
    background: var(--surface);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text-muted);
    font-size: 2rem;
}

.design-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.design-card:hover .design-overlay {
    opacity: 1;
}

.btn-view {
    background: white;
    color: var(--text-primary);
    padding: 0.5rem 1rem;
    border-radius: var(--radius);
    text-decoration: none;
    font-weight: 600;
    font-size: 0.875rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
}

.btn-view:hover {
    background: var(--primary);
    color: white;
}

.design-info {
    padding: 1.25rem;
}

.design-info h4 {
    font-family: 'Work Sans', sans-serif;
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
}

.designer {
    color: var(--text-secondary);
    font-size: 0.875rem;
    margin-bottom: 0.5rem;
}

.design-meta {
    font-size: 0.875rem;
    color: var(--text-muted);
    margin-bottom: 1rem;
}

.separator {
    margin: 0 0.5rem;
}

.design-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.price {
    font-family: 'Work Sans', sans-serif;
    font-size: 1.125rem;
    font-weight: 700;
    color: var(--primary);
}

.design-actions {
    display: flex;
    gap: 0.5rem;
}

.btn-favorite {
    width: 2rem;
    height: 2rem;
    border-radius: 50%;
    background: var(--surface);
    border: 1px solid var(--border);
    color: var(--text-secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-favorite:hover,
.btn-favorite.active {
    background: var(--danger);
    color: white;
    border-color: var(--danger);
}

/* Steps Grid */
.steps-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
}

.step-card {
    display: flex;
    align-items: flex-start;
    gap: 1.5rem;
    padding: 1.5rem;
    background: white;
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--border);
}

.step-number {
    width: 3rem;
    height: 3rem;
    background: var(--primary);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Work Sans', sans-serif;
    font-size: 1.25rem;
    font-weight: 700;
    flex-shrink: 0;
}

.step-content h3 {
    font-family: 'Work Sans', sans-serif;
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.step-content p {
    color: var(--text-secondary);
    line-height: 1.6;
}

/* CTA Section */
.cta-section {
    background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
    padding: 4rem 0;
    color: white;
}

.cta-content {
    text-align: center;
    max-width: 600px;
    margin: 0 auto;
}

.cta-content h2 {
    font-family: 'Work Sans', sans-serif;
    font-size: 2.25rem;
    font-weight: 700;
    margin-bottom: 1rem;
}

.cta-content p {
    font-size: 1.125rem;
    margin-bottom: 2rem;
    opacity: 0.9;
}

.cta-buttons {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
}

.cta-section .btn-primary {
    background: white;
    color: var(--primary);
}

.cta-section .btn-primary:hover {
    background: var(--surface);
    color: var(--primary);
}

.cta-section .btn-secondary {
    background: transparent;
    color: white;
    border-color: white;
}

.cta-section .btn-secondary:hover {
    background: white;
    color: var(--primary);
}

.section-footer {
    text-align: center;
}

/* Responsive Design */
@media (max-width: 1200px) {
    .hero-content {
        gap: 4rem;
    }
    
    .hero-card {
        max-width: 500px;
    }
    
    .hero-image {
        height: 400px;
    }
}

@media (max-width: 768px) {
    .hero-section {
        padding: 4rem 0;
    }
    
    .hero-content {
        grid-template-columns: 1fr;
        gap: 3rem;
        text-align: center;
    }
    
    .hero-title {
        font-size: 2.5rem;
    }
    
    .hero-subtitle {
        font-size: 1.125rem;
        max-width: none;
    }
    
    .hero-stats {
        justify-content: center;
        gap: 2rem;
    }
    
    .hero-card {
        max-width: 400px;
        transform: rotate(0deg);
    }
    
    .hero-image {
        height: 350px;
    }
    
    .design-tools {
        gap: 1.5rem;
    }
    
    .hero-buttons {
        justify-content: center;
    }
    
    .features-grid,
    .designs-grid {
        grid-template-columns: 1fr;
    }
    
    .steps-grid {
        grid-template-columns: 1fr;
    }
    
    .step-card {
        flex-direction: column;
        text-align: center;
    }
    
    .cta-content h2 {
        font-size: 1.875rem;
    }
    
    .cta-buttons {
        flex-direction: column;
        align-items: center;
    }
    
    .btn-primary,
    .btn-secondary {
        width: 100%;
        max-width: 300px;
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .hero-container {
        padding: 0 1rem;
    }
    
    .hero-title {
        font-size: 2rem;
    }
    
    .hero-buttons {
        flex-direction: column;
        width: 100%;
    }
    
    .btn-primary,
    .btn-secondary {
        width: 100%;
        justify-content: center;
        max-width: 300px;
    }
    
    .hero-card {
        max-width: 320px;
    }
    
    .hero-image {
        height: 280px;
    }
    
    .hero-stats {
        gap: 1.5rem;
    }
    
    .stat-number {
        font-size: 1.5rem;
    }
    
    .section-header h2 {
        font-size: 1.875rem;
    }
}
</style>

<script>
// Hero image transition logic using PHP-generated array (crossfade + preload)
const heroImages = <?php echo json_encode($hero_images_urls); ?> || [];
let currentHero = 0;
const heroImgEl = document.getElementById('heroImage');

// Create a second image element for crossfading
let altHeroImgEl = null;
if (heroImgEl) {
    altHeroImgEl = heroImgEl.cloneNode(true);
    altHeroImgEl.id = 'heroImageAlt';
    altHeroImgEl.style.position = 'absolute';
    altHeroImgEl.style.top = '0';
    altHeroImgEl.style.left = '0';
    altHeroImgEl.style.width = '100%';
    altHeroImgEl.style.height = '100%';
    altHeroImgEl.style.objectFit = 'cover';
    altHeroImgEl.style.pointerEvents = 'none';
    altHeroImgEl.style.opacity = '0';
    altHeroImgEl.classList.remove('fade');
    heroImgEl.parentElement.style.position = 'relative';
    heroImgEl.parentElement.appendChild(altHeroImgEl);
}

function preloadImage(src) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => resolve(src);
        img.onerror = reject;
        img.src = src;
    });
}

async function crossfadeTo(index) {
    if (!heroImgEl) return;
    const nextSrc = heroImages[index];
    if (!nextSrc) return;

    try {
        await preloadImage(nextSrc);
    } catch (e) {
        // If preload fails, skip switching
        return;
    }

    // alt image becomes visible, then swap
    if (altHeroImgEl) {
        altHeroImgEl.src = nextSrc;
        // trigger transition
        requestAnimationFrame(() => {
            altHeroImgEl.classList.remove('fade');
            altHeroImgEl.style.opacity = '1';
            heroImgEl.classList.add('fade');
        });

        // after transition, reset
        setTimeout(() => {
            heroImgEl.src = nextSrc;
            heroImgEl.classList.remove('fade');
            altHeroImgEl.style.opacity = '0';
        }, 800); // match CSS transition duration
    } else {
        // fallback: simple swap with fade class
        heroImgEl.classList.add('fade');
        setTimeout(() => {
            heroImgEl.src = nextSrc;
            heroImgEl.classList.remove('fade');
        }, 400);
    }
}

if (heroImages.length > 1 && heroImgEl) {
    // Ensure current src is a known hero image; otherwise set to first
    if (!heroImages.includes(heroImgEl.src)) {
        heroImgEl.src = heroImages[0];
        currentHero = 0;
    } else {
        currentHero = heroImages.indexOf(heroImgEl.src);
    }

    setInterval(() => {
        currentHero = (currentHero + 1) % heroImages.length;
        crossfadeTo(currentHero);
    }, 3500);
}

// Smooth scrolling for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Add to favorites functionality - using unique function name to avoid conflicts
document.querySelectorAll('.btn-favorite').forEach(button => {
    button.addEventListener('click', function() {
        const designId = this.dataset.designId;
        const isActive = this.classList.contains('active');
        const icon = this.querySelector('i');
        
        console.log('Favorite button clicked for design ID:', designId, 'isActive:', isActive);
        
        // Send form-encoded POST to the correct endpoint and include credentials so PHP session is available
        // Add cache-busting parameter to prevent browser cache issues
        const timestamp = Date.now();
        const version = '1.0.0'; // Version to help with cache busting
        fetch(`ajax/toggle-favorite.php?t=${timestamp}&v=${version}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            credentials: 'same-origin',
            body: new URLSearchParams({
                design_id: designId,
                action: isActive ? 'remove' : 'add'
            }).toString()
        })
        .then(async response => {
            // If server returns non-2xx, try to extract useful text for debugging
            const contentType = response.headers.get('content-type') || '';
            const text = await response.text();
            
            console.log('Response status:', response.status);
            console.log('Response content-type:', contentType);
            console.log('Response URL:', response.url);
            
            if (!response.ok) {
                console.error('Favorites request failed', response.status, text);
                if (response.status === 404) {
                    alert('Error: The favorites endpoint was not found. Please refresh the page and try again.');
                } else {
                    alert('Error updating favorites (server error).');
                }
                throw new Error('Server error');
            }

            // If response is JSON, parse it; otherwise log the body for debugging
            if (contentType.includes('application/json')) {
                return JSON.parse(text);
            } else {
                console.warn('Expected JSON response but got:', contentType, text);
                // If we get HTML instead of JSON, it might be a redirect to index.php
                if (text.includes('<!DOCTYPE') || text.includes('<html')) {
                    alert('Error: Received HTML instead of JSON. This might be a server configuration issue. Please refresh the page and try again.');
                    console.error('Received HTML response instead of JSON:', text.substring(0, 200) + '...');
                } else {
                    // Try to parse anyway but guard against HTML
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        alert('Unexpected server response when updating favorites. Check console for details.');
                        console.error('Non-JSON response body:', text);
                        throw e;
                    }
                }
            }
        })
        .then(data => {
            if (data && data.success) {
                this.classList.toggle('active');
                if (this.classList.contains('active')) {
                    icon.className = 'bi bi-heart-fill';
                } else {
                    icon.className = 'bi bi-heart';
                }
            } else {
                alert('Error: ' + (data && data.message ? data.message : 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error updating favorites:', error);
        });
    });
});

// Intersection Observer for animations
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

// Observe cards for animation
document.querySelectorAll('.feature-card, .design-card, .step-card').forEach(card => {
    card.style.opacity = '0';
    card.style.transform = 'translateY(20px)';
    card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    observer.observe(card);
});

// Enhanced hero image fallback handling
document.addEventListener('DOMContentLoaded', function() {
    const heroImage = document.querySelector('.hero-image');
    if (heroImage) {
        heroImage.addEventListener('error', function() {
            // If the primary image fails, try a fallback
            this.src = 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80';
            
            // If that also fails, show a gradient background
            this.addEventListener('error', function() {
                this.style.display = 'none';
                this.parentElement.style.background = 'linear-gradient(45deg, #2d3748 0%, #1a202c 100%)';
                this.parentElement.style.display = 'flex';
                this.parentElement.style.alignItems = 'center';
                this.parentElement.style.justifyContent = 'center';
                this.parentElement.innerHTML = '<i class="bi bi-image" style="font-size: 4rem; color: rgba(255,255,255,0.5);"></i>' + this.parentElement.innerHTML;
            });
        });
    }
});

// Add loading animation for design cards
document.querySelectorAll('.design-img').forEach(img => {
    img.addEventListener('load', function() {
        this.style.opacity = '1';
    });
    
    img.addEventListener('error', function() {
        const placeholder = this.parentElement.querySelector('.design-placeholder') || 
                          document.createElement('div');
        placeholder.className = 'design-placeholder';
        placeholder.innerHTML = '<i class="bi bi-image"></i>';
        this.parentElement.appendChild(placeholder);
        this.style.display = 'none';
    });
});

// Lazy loading for images
if ('IntersectionObserver' in window) {
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                if (img.dataset.src) {
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    imageObserver.unobserve(img);
                }
            }
        });
    });

    document.querySelectorAll('img[data-src]').forEach(img => {
        imageObserver.observe(img);
    });
}

// Add smooth hover effects for cards
document.querySelectorAll('.feature-card, .design-card, .step-card').forEach(card => {
    card.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-8px)';
    });
    
    card.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0)';
    });
});

// Performance optimization: Debounce scroll events
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Add parallax effect to hero section
window.addEventListener('scroll', debounce(function() {
    const scrolled = window.pageYOffset;
    const heroCard = document.querySelector('.hero-card');
    if (heroCard && scrolled < window.innerHeight) {
        heroCard.style.transform = `rotate(-3deg) translateY(${scrolled * 0.1}px)`;
    }
}, 10));

// Add click tracking for analytics (optional)
document.querySelectorAll('.btn-primary, .btn-secondary, .btn-view').forEach(button => {
    button.addEventListener('click', function() {
        // Track button clicks for analytics
        if (typeof gtag !== 'undefined') {
            gtag('event', 'click', {
                'event_category': 'button',
                'event_label': this.textContent.trim()
            });
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>