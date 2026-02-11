<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cart.php';

if (!function_exists('base_url')) {
    function base_url($path = '') {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
        $domain = $_SERVER['HTTP_HOST'];
        $base = $protocol . $domain . BASE_URL . '/';
        return $base . ltrim($path, '/');
    }
}

$auth = new Auth($pdo);
$is_logged_in = $auth->is_logged_in();
$is_admin = $auth->is_admin();

// Force logout if user is banned
if ($is_logged_in) {
    $user = $auth->get_user(); // This will auto-logout and redirect if banned
}

// Instantiate Cart and get cart count
$cart = new Cart($pdo);
$cart_count = $cart->get_total_items();

// Determine the current page for nav highlighting
$current_page = basename($_SERVER['PHP_SELF']);

// If no per-page override is provided, prefer a site-wide brand image when present.
// Place the logo at: assets/images/urbanova-logo.png
$default_logo_file = __DIR__ . '/../assets/images/urbanova-logo.png';
if (empty($custom_brand_image) && file_exists($default_logo_file)) {
    // Use BASE_URL so links resolve correctly in templates
    $custom_brand_image = BASE_URL . '/assets/images/urbanova-logo.png';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : SITE_NAME; ?></title>
    <?php if (isset($meta_description)): ?>
    <meta name="description" content="<?php echo htmlspecialchars($meta_description); ?>">
    <?php endif; ?>
    <?php if (isset($canonical_url)): ?>
    <link rel="canonical" href="<?php echo htmlspecialchars($canonical_url); ?>">
    <?php else: ?>
    <link rel="canonical" href="<?php echo (BASE_URL === '/' ? 'http://localhost' : 'http://localhost' . BASE_URL) . ($_SERVER['REQUEST_URI'] ?? '/'); ?>">
    <?php endif; ?>
    <?php if (isset($og_title)): ?>
    <meta property="og:title" content="<?php echo htmlspecialchars($og_title); ?>">
    <?php else: ?>
    <meta property="og:title" content="<?php echo isset($page_title) ? htmlspecialchars($page_title) : SITE_NAME; ?>">
    <?php endif; ?>
    <meta name="robots" content="index, follow">
    <!-- Fallback OG/Twitter tags for all pages -->
    <meta property="og:site_name" content="<?php echo SITE_NAME; ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo (BASE_URL === '/' ? 'http://localhost' : 'http://localhost' . BASE_URL) . ($_SERVER['REQUEST_URI'] ?? '/'); ?>">
    <meta property="og:description" content="<?php echo isset($meta_description) ? htmlspecialchars($meta_description) : 'Discover custom t-shirts, hoodies, and accessories. Design your own apparel online!'; ?>">
    <meta property="og:image" content="<?php echo base_url('assets/images/placeholder.jpg'); ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo isset($page_title) ? htmlspecialchars($page_title) : SITE_NAME; ?>">
    <meta name="twitter:description" content="<?php echo isset($meta_description) ? htmlspecialchars($meta_description) : 'Discover custom t-shirts, hoodies, and accessories. Design your own apparel online!'; ?>">
    <meta name="twitter:image" content="<?php echo base_url('assets/images/placeholder.jpg'); ?>">
    <!-- Placeholder for page-specific JSON-LD (FAQ, Speakable, Product, Article, etc.) -->
    <?php if (isset($page_structured_data)) echo $page_structured_data; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@400;500;600;700&family=Open+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
/* Modern Clean Design System */
:root {
    --primary: #ea580c;
    --primary-hover: #dc2626;
    --secondary: #f97316;
    --accent: #fbbf24;
    --background: #ffffff;
    --surface: #fffbeb;
    --text-primary: #4b5563;
    --text-secondary: #6b7280;
    --text-muted: #9ca3af;
    --border: #e5e7eb;
    --border-light: #f3f4f6;
    --success: #10b981;
    --danger: #ef4444;
    --warning: #f59e0b;
    --radius: 0.375rem;
    --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
    --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
    --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
}

/* Base Styles */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Open Sans', sans-serif;
    line-height: 1.6;
    color: var(--text-primary);
    background-color: var(--background);
}

/* Modern Header */
.modern-header {
    background: var(--background);
    border-bottom: 1px solid var(--border);
    position: sticky;
    top: 0;
    z-index: 1000;
    backdrop-filter: blur(10px);
    background-color: rgba(255, 255, 255, 0.95);
    transition: all 0.3s ease;
}

.modern-header.scrolled {
    box-shadow: var(--shadow-md);
}

.modern-header .container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 1.5rem;
    height: 70px;
}

.modern-header .logo {
    display: flex;
    align-items: center;
    font-family: 'Work Sans', sans-serif;
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--text-primary);
    text-decoration: none;
    gap: 0.5rem;
    transition: color 0.3s ease;
}

.modern-header .logo:hover {
    color: var(--primary);
}

.modern-header .logo .brand-mark {
    width: 44px;
    height: 44px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, rgba(234,88,12,0.06), rgba(249,115,22,0.04));
    border-radius: 10px;
    box-shadow: var(--shadow-sm);
    transition: transform 0.25s ease, box-shadow 0.25s ease;
    overflow: visible; /* allow visual zoom overflow without changing header layout */
}

.modern-header .logo .brand-mark svg {
    width: 26px;
    height: 26px;
    display: block;
    color: var(--primary);
    transform-origin: center center;
    transform: scale(3); /* visual zoom without increasing container height */
    transition: transform 0.25s ease;
}

.modern-header .logo .brand-text {
    display: inline-block;
    vertical-align: middle;
    margin-left: 1rem;
    font-family: 'Work Sans', sans-serif;
    font-weight: 700;
    letter-spacing: -0.02em;
    color: var(--text-primary);
}

.modern-header .logo .brand-image {
    height: 44px;
    width: auto;
    display: block;
    transform-origin: center left;
    transform: scale(3.5);
    overflow: visible;
}

.modern-header .logo:hover .brand-mark {
    transform: translateY(-3px) scale(1.03);
    box-shadow: var(--shadow-md);
}

.modern-header .nav {
    display: flex;
    align-items: center;
    gap: 2rem;
    margin-left: 3rem;
}

.modern-header .nav-link,
.modern-mobile-menu .nav-link {
    color: var(--text-primary);
    font-size: 0.95rem;
    font-weight: 500;
    text-decoration: none;
    padding: 0.5rem 0;
    position: relative;
    transition: color 0.3s ease;
    border: none;
    background: none;
}

.modern-header .nav-link.active,
.modern-header .nav-link:hover,
.modern-mobile-menu .nav-link.active,
.modern-mobile-menu .nav-link:hover {
    color: var(--primary);
}

.modern-header .nav-link::after,
.modern-mobile-menu .nav-link::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 0;
    height: 2px;
    background: var(--primary);
    transition: width 0.3s ease;
}

.modern-header .nav-link.active::after,
.modern-header .nav-link:hover::after,
.modern-mobile-menu .nav-link.active::after,
.modern-mobile-menu .nav-link:hover::after {
    width: 100%;
}

.modern-header .nav-link.text-danger,
.modern-mobile-menu .nav-link.text-danger {
    color: var(--danger) !important;
}

.modern-header .nav-link.text-danger:hover,
.modern-mobile-menu .nav-link.text-danger:hover {
    color: #dc2626 !important;
}

.modern-header .nav-link.text-danger::after,
.modern-mobile-menu .nav-link.text-danger::after {
    background: var(--danger);
}

.modern-header .actions {
    display: flex;
    align-items: center;
    gap: 1.5rem;
}

.modern-header .cart-icon-wrapper {
    position: relative;
    display: flex;
    align-items: center;
    font-size: 1.25rem;
    color: var(--text-primary);
    transition: color 0.3s ease;
    text-decoration: none;
}

.modern-header .cart-icon-wrapper:hover {
    color: var(--primary);
}

.modern-header .cart-badge {
    background: var(--primary);
    color: white;
    width: 1.25rem;
    height: 1.25rem;
    font-size: 0.75rem;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    position: absolute;
    top: -0.5rem;
    right: -0.5rem;
    font-weight: 600;
    border: 2px solid var(--background);
}

.modern-header .btn-modern,
.modern-mobile-menu .btn-modern {
    background: var(--primary);
    color: white;
    font-weight: 600;
    border: none;
    border-radius: var(--radius);
    padding: 0.625rem 1.25rem;
    font-size: 0.875rem;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
    cursor: pointer;
}

.modern-header .btn-modern:hover,
.modern-mobile-menu .btn-modern:hover {
    background: var(--primary-hover);
    color: white;
    transform: translateY(-1px);
    box-shadow: var(--shadow-md);
}

.modern-header .account-link,
.modern-mobile-menu .account-link {
    background: none;
    border: none;
    color: var(--text-primary);
    font-weight: 500;
    font-size: 0.875rem;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    border-radius: var(--radius);
    transition: all 0.3s ease;
}

.modern-header .account-link:hover,
.modern-mobile-menu .account-link:hover {
    color: var(--primary);
    background: var(--surface);
}

.modern-header .account-link i,
.modern-mobile-menu .account-link i {
    font-size: 1.125rem;
}

/* Dropdown menu styling */
.modern-header .dropdown-menu {
    background: var(--background);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-lg);
    padding: 0.5rem 0;
    margin-top: 0.5rem;
}

.modern-header .dropdown-item {
    color: var(--text-primary);
    padding: 0.625rem 1rem;
    font-size: 0.875rem;
    transition: all 0.2s ease;
    border: none;
    background: none;
    width: 100%;
    text-align: left;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.modern-header .dropdown-item:hover {
    background: var(--surface);
    color: var(--primary);
}

.modern-header .dropdown-item i {
    color: var(--text-secondary);
    width: 1rem;
}

.modern-header .dropdown-item:hover i {
    color: var(--primary);
}

.modern-header .dropdown-divider {
    border-color: var(--border);
    margin: 0.5rem 0;
}

/* Mobile menu toggle button */
.modern-menu-toggle {
    display: none;
    flex-direction: column;
    justify-content: space-around;
    width: 24px;
    height: 20px;
    background: transparent;
    border: none;
    cursor: pointer;
    padding: 0;
    z-index: 1002;
}

.modern-menu-toggle span {
    width: 24px;
    height: 2px;
    background: var(--text-primary);
    border-radius: 2px;
    transition: all 0.3s ease;
    transform-origin: center;
}

.modern-menu-toggle.active span:nth-child(1) {
    transform: rotate(45deg) translate(5px, 5px);
}

.modern-menu-toggle.active span:nth-child(2) {
    opacity: 0;
}

.modern-menu-toggle.active span:nth-child(3) {
    transform: rotate(-45deg) translate(7px, -6px);
}

/* Mobile menu overlay */
.modern-mobile-menu {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100vh;
    background: var(--background);
    z-index: 1200;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-start;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
    padding-top: 5rem;
    overflow-y: auto;
}

.modern-mobile-menu.active {
    opacity: 1;
    visibility: visible;
}

.modern-mobile-menu .mobile-close-btn {
    position: absolute;
    top: 1.5rem;
    right: 1.5rem;
    width: 2.5rem;
    height: 2.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--surface);
    color: var(--text-primary);
    border: none;
    border-radius: 50%;
    font-size: 1.25rem;
    cursor: pointer;
    transition: all 0.3s ease;
}

.modern-mobile-menu .mobile-close-btn:hover {
    background: var(--primary);
    color: white;
}

.modern-mobile-menu .nav {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1.5rem;
    margin: 0;
    width: 100%;
    padding: 0 2rem;
}

.modern-mobile-menu .nav-link {
    font-size: 1.125rem;
    padding: 1rem 0;
    width: 100%;
    text-align: center;
    border-bottom: 1px solid var(--border-light);
}

.modern-mobile-menu .nav-link:last-child {
    border-bottom: none;
}

.modern-mobile-menu .actions {
    flex-direction: column;
    gap: 1rem;
    margin-top: 2rem;
    width: 100%;
    padding: 0 2rem;
}

.modern-mobile-menu .btn-modern {
    width: 100%;
    justify-content: center;
    padding: 0.875rem 1.5rem;
}

.modern-mobile-menu .account-link {
    width: 100%;
    justify-content: center;
    padding: 0.875rem 0;
}

.modern-mobile-menu .cart-summary {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1rem;
    padding: 1rem;
    background: var(--surface);
    border-radius: var(--radius);
    margin-bottom: 1rem;
    width: 100%;
    text-decoration: none;
    color: var(--text-primary);
    transition: all 0.2s ease;
    cursor: pointer;
}

.modern-mobile-menu .cart-summary:hover {
    background: #ffffff;
    box-shadow: var(--shadow-sm);
}

.modern-mobile-menu .cart-summary-icon {
    font-size: 1.5rem;
    color: var(--primary);
    position: relative;
}

.modern-mobile-menu .cart-summary-badge {
    background: var(--primary);
    color: white;
    width: 1.25rem;
    height: 1.25rem;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    position: absolute;
    top: -0.25rem;
    right: -0.5rem;
    font-weight: 600;
    font-size: 0.75rem;
}

.modern-mobile-menu .cart-summary-text {
    color: var(--text-primary);
    font-size: 0.875rem;
}

.modern-mobile-menu .cart-summary-text strong {
    color: var(--primary);
}

/* Mobile responsiveness */
@media (max-width: 1024px) {
    .modern-header .nav {
        gap: 1.5rem;
        margin-left: 2rem;
    }
}

@media (max-width: 768px) {
    .modern-menu-toggle {
        display: flex;
    }
    
    .modern-header .nav,
    .modern-header .actions {
        display: none;
    }
    
    .modern-header .container {
        padding: 0 1rem;
    }
}

/* Alert styling to match modern theme */
.alert {
    border-radius: var(--radius);
    border: 1px solid;
    font-size: 0.875rem;
    margin-bottom: 0;
}

.alert-info {
    background-color: #eff6ff;
    color: #1e40af;
    border-color: #bfdbfe;
}

.alert-success {
    background-color: #f0fdf4;
    color: #166534;
    border-color: #bbf7d0;
}

.alert-danger {
    background-color: #fef2f2;
    color: #dc2626;
    border-color: #fecaca;
}

.alert-warning {
    background-color: #fffbeb;
    color: #d97706;
    border-color: #fed7aa;
}

.btn-close {
    opacity: 0.5;
}

.btn-close:hover {
    opacity: 1;
}
</style>
</head>
<body>
<nav class="modern-header">
  <div class="container">
        <?php if (!empty($custom_brand_image)): ?>
            <a class="logo" href="<?= base_url() ?>">
                <img src="<?= htmlspecialchars($custom_brand_image) ?>" alt="<?= htmlspecialchars(SITE_NAME) ?>" class="brand-image">
            </a>
        <?php else: ?>
            <a class="logo" href="<?= base_url() ?>">
                <span class="brand-mark" aria-hidden="true">
                    <!-- Clothing-themed SVG: simple t-shirt / hanger mark -->
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M7 3C7 2.44772 7.44772 2 8 2H16C16.5523 2 17 2.44772 17 3" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M4 7L7 5L9 8L12 6L15 8L17 5L20 7V20C20 20.5523 19.5523 21 19 21H5C4.44772 21 4 20.5523 4 20V7Z" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M9 12H15" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span class="brand-text"><?= SITE_NAME; ?></span>
            </a>
        <?php endif; ?>
    
    <button class="modern-menu-toggle" id="mobileMenuToggle">
      <span></span>
      <span></span>
      <span></span>
    </button>
    
    <div class="nav">
      <a class="nav-link<?php if ($current_page === 'shop.php') echo ' active'; ?>" href="<?= base_url('shop') ?>">Shop</a>
      <a class="nav-link<?php if ($current_page === 'pricing.php') echo ' active'; ?>" href="<?= base_url('pricing') ?>">Pricing</a>
      <?php if ($is_logged_in): ?>
        <a class="nav-link<?php if ($current_page === 'design-studio.php') echo ' active'; ?>" href="<?= base_url('design-studio') ?>">Design Studio</a>
      <?php endif; ?>
      <a class="nav-link<?php if ($current_page === 'contact.php') echo ' active'; ?>" href="<?= base_url('contact') ?>">Contact</a>
      <?php if ($is_admin): ?>
        <a class="nav-link text-danger" href="<?= base_url('admin_clothes_design/pages/dashboard.php') ?>"><i class="bi bi-shield-lock"></i> Admin</a>
      <?php endif; ?>
    </div>
    
    <div class="actions">
      <a class="cart-icon-wrapper" href="<?= base_url('cart') ?>">
        <i class="bi bi-bag"></i>
        <?php if ($cart_count > 0): ?>
          <span class="cart-badge"><?php echo $cart_count; ?></span>
        <?php endif; ?>
      </a>
      <?php if ($is_logged_in): ?>
        <div class="dropdown">
          <a class="account-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-person-circle"></i> <?= htmlspecialchars($auth->get_username()) ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
            <li><a class="dropdown-item" href="<?= base_url('profile') ?>"><i class="bi bi-person"></i> Profile</a></li>
            <li><a class="dropdown-item" href="<?= base_url('favorites') ?>"><i class="bi bi-heart"></i> Favorites</a></li>
            <li><a class="dropdown-item" href="<?= base_url('orders') ?>"><i class="bi bi-bag"></i> Orders</a></li>
            <li><a class="dropdown-item" href="<?= base_url('designs') ?>"><i class="bi bi-brush"></i> My Designs</a></li>
            <li><a class="dropdown-item" href="<?= base_url('reviews') ?>"><i class="bi bi-star"></i> My Reviews</a></li>
            <li><a class="dropdown-item" href="<?= base_url('my-reports') ?>"><i class="bi bi-flag"></i> My Reports</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= base_url('logout') ?>"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
          </ul>
        </div>
      <?php else: ?>
        <a class="btn-modern" href="<?= base_url('register') ?>">
          <i class="bi bi-person-plus"></i>
          <span>Join Now</span>
        </a>
        <a class="account-link" href="<?= base_url('login') ?>">
          <i class="bi bi-box-arrow-in-right"></i> 
          <span>Sign In</span>
        </a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- Mobile Menu Overlay -->
<div class="modern-mobile-menu" id="mobileMenu">
  <button class="mobile-close-btn" id="mobileMenuClose">
    <i class="bi bi-x-lg"></i>
  </button>
  
  <a class="cart-summary" href="<?= base_url('cart') ?>">
    <div class="cart-summary-icon">
      <i class="bi bi-bag"></i>
      <?php if ($cart_count > 0): ?>
        <span class="cart-summary-badge"><?php echo $cart_count; ?></span>
      <?php endif; ?>
    </div>
    <div class="cart-summary-text">
      <?php if ($cart_count > 0): ?>
        <strong><?php echo $cart_count; ?> item<?php echo $cart_count > 1 ? 's' : ''; ?></strong> in your cart
      <?php else: ?>
        Your cart is empty
      <?php endif; ?>
    </div>
  </a>
  
  <div class="nav">
    <a class="nav-link<?php if ($current_page === 'shop.php') echo ' active'; ?>" href="<?= base_url('shop') ?>">Shop</a>
    <a class="nav-link" href="<?= base_url('pricing') ?>">Pricing</a>
    <?php if ($is_logged_in): ?>
            <a class="nav-link<?php if ($current_page === 'design-studio.php') echo ' active'; ?>" href="<?= base_url('design-studio') ?>">Design Studio</a>
            <a class="nav-link<?php if ($current_page === 'designs.php') echo ' active'; ?>" href="<?= base_url('designs') ?>">My Designs</a>
    <?php endif; ?>
    <a class="nav-link<?php if ($current_page === 'contact.php') echo ' active'; ?>" href="<?= base_url('contact') ?>">Contact</a>
    <?php if ($is_admin): ?>
      <a class="nav-link text-danger" href="<?= base_url('admin_clothes_design/pages/dashboard.php') ?>"><i class="bi bi-shield-lock"></i> Admin</a>
    <?php endif; ?>
  </div>
  
  <div class="actions">
    <?php if ($is_logged_in): ?>
      <a class="account-link" href="<?= base_url('profile') ?>">
        <i class="bi bi-person-circle"></i> 
        <span>My Profile</span>
      </a>
      <a class="btn-modern" href="<?= base_url('logout') ?>">
        <i class="bi bi-box-arrow-right"></i>
        <span>Logout</span>
      </a>
    <?php else: ?>
      <a class="btn-modern" href="<?= base_url('register') ?>">
        <i class="bi bi-person-plus"></i>
        <span>Join Now</span>
      </a>
      <a class="account-link" href="<?= base_url('login') ?>">
        <i class="bi bi-box-arrow-in-right"></i> 
        <span>Sign In</span>
      </a>
    <?php endif; ?>
  </div>
</div>

<?php if (!empty($_SESSION['flash_message'])): ?>
    <div class="alert alert-<?php echo htmlspecialchars($_SESSION['flash_type'] ?? 'info'); ?> alert-dismissible fade show" role="alert">
        <?php
        // Handle if flash message is an array
        if (is_array($_SESSION['flash_message'])) {
            echo htmlspecialchars(implode(' ', $_SESSION['flash_message']));
        } else {
            echo htmlspecialchars($_SESSION['flash_message']);
        }
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<script>
// Header scroll effect
window.addEventListener('scroll', function() {
    const header = document.querySelector('.modern-header');
    if (window.scrollY > 50) {
        header.classList.add('scrolled');
    } else {
        header.classList.remove('scrolled');
    }
});

// Mobile menu functionality
const mobileMenuToggle = document.getElementById('mobileMenuToggle');
const mobileMenuClose = document.getElementById('mobileMenuClose');
const mobileMenu = document.getElementById('mobileMenu');

function toggleMobileMenu() {
    mobileMenuToggle.classList.toggle('active');
    mobileMenu.classList.toggle('active');
    document.body.style.overflow = mobileMenu.classList.contains('active') ? 'hidden' : '';
}

if (mobileMenuToggle && mobileMenu) {
    mobileMenuToggle.addEventListener('click', toggleMobileMenu);
    
    if (mobileMenuClose) {
        mobileMenuClose.addEventListener('click', function() {
            mobileMenuToggle.classList.remove('active');
            mobileMenu.classList.remove('active');
            document.body.style.overflow = '';
        });
    }
    
    // Close menu when clicking on links
    const mobileLinks = mobileMenu.querySelectorAll('a');
    mobileLinks.forEach(link => {
        link.addEventListener('click', function() {
            mobileMenuToggle.classList.remove('active');
            mobileMenu.classList.remove('active');
            document.body.style.overflow = '';
        });
    });
    
    // Close menu when pressing Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && mobileMenu.classList.contains('active')) {
            mobileMenuToggle.classList.remove('active');
            mobileMenu.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
}
</script>
