<?php
session_name('ecommerce_session');
session_start();
require_once 'config/config.php';
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/products.php';
require_once 'includes/url_helpers.php'; // for base_url()
require_once 'includes/functions.php';

// --- Load design (same logic as before, kept intact but minimalized) ---
$design_id = $_GET['id'] ?? null;
$design_slug = $_GET['slug'] ?? null;
$design = null;

if ($design_slug) {
    $stmt = $pdo->prepare("SELECT * FROM designs WHERE slug = ?");
    $stmt->execute([$design_slug]);
    $design = $stmt->fetch();
    if ($design) $design_id = $design['id'];
} elseif ($design_id) {
    $stmt = $pdo->prepare("SELECT * FROM designs WHERE id = ?");
    $stmt->execute([$design_id]);
    $design = $stmt->fetch();
    if ($design && !empty($design['slug'])) {
        $canonical_url = base_url('design-preview/' . $design['slug']);
        header("Location: $canonical_url", true, 301);
        exit();
    }
}

if (!$design_id || !$design) die('Design not found');

// permissions
// allow owners, public+approved designs, and admin users to view the preview
if ($design['user_id'] != ($_SESSION['user_id'] ?? 0)) {
    $is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    if (!$is_admin && (!$design['is_public'] || $design['status'] !== 'approved')) die('You do not have permission to view this design');
}

// favorites check
$is_favorite = false;
if (isset($_SESSION['user_id'])) {
    $favorites_stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND design_id = ?");
    $favorites_stmt->execute([$_SESSION['user_id'], $design_id]);
    $is_favorite = $favorites_stmt->fetch() ? true : false;
}

// products / categories
$product_name = null;
$category_name = null;
$productsObj = new Products($pdo);
$categories = $productsObj->get_categories();
foreach ($categories as $cat) {
    if ($cat['slug'] === $design['product_type']) {
        $category_name = $cat['name'];
        $products = $productsObj->get_products($cat['id'], 100, 0, '');
        foreach ($products as $prod) {
            $hasColor = false; $hasSize = false;
            if (!empty($prod['variants'])) {
                foreach ($prod['variants'] as $variant) {
                    if (strtolower($variant['color']) == strtolower($design['color'])) $hasColor = true;
                    if (strtoupper($variant['size']) == strtoupper($design['size'])) $hasSize = true;
                }
            }
            if ($hasColor && $hasSize) { $product_name = $prod['name']; break; }
        }
        if (!$product_name && !empty($products)) $product_name = $products[0]['name'];
        break;
    }
}

// pricing and breakdown (kept same)
$product_id = $design['product_id'] ?? null;
$pricing = null; $product = null;
if ($product_id) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    $pricing = $pdo->query('SELECT base_design_price, per_image_price, per_side_price FROM global_design_pricing LIMIT 1')->fetch(PDO::FETCH_ASSOC);
}
$product_price = $product['price'] ?? 0;
$base_design_price = $pricing['base_design_price'] ?? 10.00;
$per_image_price = $pricing['per_image_price'] ?? 2.00;
$per_side_price = $pricing['per_side_price'] ?? 5.00;
$front_objects = json_decode($design['front_json'] ?? '[]', true)['objects'] ?? [];
$back_objects = json_decode($design['back_json'] ?? '[]', true)['objects'] ?? [];
$user_images_front = array_filter($front_objects, fn($o) => $o['type'] === 'image' && (empty($o['isProductImage']) || $o['isProductImage'] === false));
$user_images_back = array_filter($back_objects, fn($o) => $o['type'] === 'image' && (empty($o['isProductImage']) || $o['isProductImage'] === false));
$total_images = max(0, count($user_images_front) + count($user_images_back) - 2);
$front_used = count($front_objects) > 1;
$back_used = count($back_objects) > 1;
$num_sides = ($front_used ? 1 : 0) + ($back_used ? 1 : 0);
$design_price = $base_design_price + ($per_image_price * $total_images) + ($num_sides > 1 ? $per_side_price : 0);
$final_price = $product_price + $design_price;

// Check for a discounted price (auto offers or coupon if provided via GET)
$coupon_code = $_GET['coupon_code'] ?? null;
$discounted_price = get_discounted_price_for_design($design, $pdo, $coupon_code, $_SESSION['user_id'] ?? null);

// helpers for images
function safe_img_src($path) {
    if (empty($path)) return '';
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/\\');
}

?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($design['name']) ?> — Preview</title>

    <!-- Bootstrap + FontAwesome (kept CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Updated to modern fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@300;400;500;600;700&family=Open+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            /* Updated color scheme to match modern orange theme */
            --bg: #ffffff;
            --card: #ffffff;
            --muted: #6b7280;

            /* Updated brand palette to match modern design */
            --accent-1: #ea580c;         /* primary orange */
            --accent-1-dark: #dc2626;
            --accent-2: #f97316;         /* lighter orange */
            --accent-2-light: #fb923c;

            /* CTA green */
            --success: #10b981;
            --success-dark: #0e9f6e;
            --success-light: #34d399;

            /* alerts expansion */
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;

            --radius: 12px;
            --text-dark: #1f2937;
            --text-muted: #6b7280;
            --border-light: #e5e7eb;
            --bg-light: #f9fafb;
        }

        /* base */
        html,body { height:100% }
        body {
            background: var(--bg);
            /* Updated font family to match modern design */
            font-family: 'Open Sans', system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            color: var(--text-dark);
            margin: 0;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
        }

        .preview-wrap {
            max-width: 1100px;
            margin: 2.5rem auto;
            padding: 1rem;
        }

        /* ============================
        HEADER HERO (polished)
        ============================ */
        .header-hero {
            /* Updated gradient to match modern orange theme */
            background: linear-gradient(135deg, var(--accent-1) 0%, var(--accent-2) 100%);
            color: #ffffff;
            border-radius: var(--radius);
            padding: 2rem 2rem;
            display: flex;
            align-items: center;
            gap: 1.25rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            min-height: 120px;
            transition: background .3s ease;
        }
        .header-hero:hover {
            background: linear-gradient(135deg, var(--accent-1-dark), var(--accent-2-light));
        }

        /* left content wrapper */
        .header-hero .hero-left { max-width: calc(100% - 220px); }

        .header-hero h1 {
            margin: 0;
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            display: flex;
            align-items: center;
            gap: .8rem;
        }
        .header-hero h1 i {
            background: rgba(255,255,255,0.15);
            padding: 0.5rem;
            border-radius: 10px;
        }

        .header-hero .meta {
            opacity: 0.95;
            color: rgba(255,255,255,0.95);
            margin-top: 0.5rem;
            font-weight: 600;
            font-size: 1.1rem;
        }
        .header-hero .meta small { display:block; font-weight:400; opacity:0.9; }

        .info-row {
            display:flex;
            gap:.8rem;
            flex-wrap:wrap;
            margin-top:1rem;
            align-items:center;
        }
        .info-chip {
            background: rgba(255,255,255,0.2);
            color: #fff;
            padding: .6rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: .95rem;
            backdrop-filter: blur(4px);
            box-shadow: inset 0 -1px 0 rgba(255,255,255,0.05);
            white-space:nowrap;
            transition: background .2s ease;
        }
        .info-chip:hover {
            background: rgba(255,255,255,0.3);
        }

        /* right side small area (favorite, id) */
        .header-hero .hero-right {
            margin-left:auto;
            display:flex;
            flex-direction:column;
            align-items:flex-end;
            gap:.6rem;
        }
        .header-hero .hero-right .actions {
            display:flex;
            gap:.5rem;
            align-items:center;
        }

        .btn-ghost {
            background: rgba(255,255,255,0.15);
            border: none;
            color: rgba(255,255,255,0.95);
            padding: .6rem .8rem;
            border-radius: 10px;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            min-width:44px;
            height:44px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: background .2s ease;
        }
        .btn-ghost:hover { background: rgba(255,255,255,0.25); }

        .btn-cta {
            background: var(--success);
            border: none;
            color: #fff;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(16,185,129,0.15);
            transition: all .2s ease-in-out;
        }
        .btn-cta:hover {
            background: var(--success-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(16,185,129,0.25);
        }

        .small-muted {
            color: rgba(255,255,255,0.86);
            font-size: .95rem;
            font-weight:600;
        }

        /* ============================
        MAIN LAYOUT + CARDS
        ============================ */
        .main-grid {display:grid;grid-template-columns: 1fr 360px;gap:1.5rem;margin-top:1.5rem}
        @media (max-width:992px){.main-grid{grid-template-columns:1fr}}

        .card-clean {
            background: var(--card);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
        }

        .preview-carousel img {
            width:100%;
            height:auto;
            border-radius:12px;
            display:block;
        }

        .sticky-side { position:sticky; top:90px }

        .price-big {
            font-size:2.5rem;
            font-weight:800;
            color: var(--accent-1);
        }

        .muted { color: var(--muted) }
        .size-select .form-select { 
            font-weight:600;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            padding: 0.75rem 1rem;
        }
        .size-select .form-select:focus {
            border-color: var(--accent-1);
            box-shadow: 0 0 0 0.2rem rgba(234, 88, 12, 0.25);
        }

        .btn-ghost[aria-pressed="true"]{ background: rgba(255,255,255,0.25); }

        .info-chip + .info-chip{ margin-left: 0; }

        .review-card {
            border-radius:12px;
            padding:1.5rem;
            background: white;
            box-shadow:0 2px 8px rgba(0,0,0,0.06);
            border: 1px solid var(--border-light);
        }
        .small-muted { font-size:.9rem;color:var(--muted) }

        .btn-primary {
            background: var(--accent-1);
            border-color: var(--accent-1);
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
        }

        .btn-primary:hover {
            background: var(--accent-1-dark);
            border-color: var(--accent-1-dark);
        }

        .btn-outline-secondary {
            color: var(--text-dark);
            border-color: var(--border-light);
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
        }

        .btn-outline-secondary:hover {
            background: var(--bg-light);
            border-color: var(--text-muted);
        }

        .btn-light {
            background: var(--bg-light);
            border-color: var(--border-light);
            color: var(--text-dark);
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
        }

        .btn-light:hover {
            background: #f3f4f6;
            border-color: var(--text-muted);
        }

        .form-control {
            border: 1px solid var(--border-light);
            border-radius: 8px;
            padding: 0.75rem 1rem;
        }

        .form-control:focus {
            border-color: var(--accent-1);
            box-shadow: 0 0 0 0.2rem rgba(234, 88, 12, 0.25);
        }

        @media (max-width:768px){
            .header-hero{ flex-direction:column; align-items:flex-start; padding:1.5rem; gap:.8rem; min-height:unset; }
            .header-hero .hero-right{ width:100%; flex-direction:row; justify-content:space-between; align-items:center; }
            .header-hero .hero-left { width:100%; }
            .header-hero h1{ font-size:1.5rem; }
            .info-row{ margin-top:.8rem; }
        }

        @media (prefers-contrast: high) {
            .info-chip{ background: rgba(255,255,255,0.3); }
        }

        @media (max-width:576px){.modal-dialog{margin:.5rem}}

        /* ============================
        Carousel clickable left/right overlay + chevrons
        ============================ */
        .preview-carousel{ position: relative; overflow: visible; }

        /* overlay container that covers the carousel */
        .carousel-nav-overlay{
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 30;
        }

        /* hit zones (full halves) */
        .nav-hit{
            position: absolute;
            top: 0;
            bottom: 0;
            width: 50%;
            display: flex;
            align-items: center;
            pointer-events: auto;
            -webkit-tap-highlight-color: transparent;
            user-select: none;
            outline: none;
            background: transparent;
            transition: background .12s ease;
        }

        /* left/right placement & edge alignment */
        .nav-hit.left{ left: 0; justify-content: flex-start; padding-left: 6px; }
        .nav-hit.right{ right: 0; justify-content: flex-end; padding-right: 6px; }

        /* chevron circle pinned near the edge */
        .nav-hit .chev{
            position: relative;
            width: 48px;
            height: 48px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(0,0,0,0.48);
            color: #fff;
            font-size: 18px;
            box-shadow: 0 6px 18px rgba(2,6,23,0.28);
            opacity: 0;
            transform: translateX(0);
            transition: opacity .16s ease, transform .16s ease;
            margin: 4px;
        }
        .nav-hit.left .chev{ margin-left: 2px; transform: translateX(-2px); }
        .nav-hit.right .chev{ margin-right: 2px; transform: translateX(2px); }

        /* reveal chevrons on hover or keyboard focus */
        .preview-carousel:hover .nav-hit .chev,
        .nav-hit:focus-visible .chev,
        .nav-hit:active .chev {
            opacity: 1;
        }

        /* remove any active/focus bg that causes rectangle flash */
        .nav-hit:active,
        .nav-hit:focus,
        .nav-hit:focus-visible {
            background: transparent !important;
            outline: none !important;
            box-shadow: none !important;
        }

        /* make default bootstrap control backgrounds transparent (if present) */
        .carousel-control-prev,
        .carousel-control-next {
            background: transparent;
            border: none;
            width: 44px; height: 44px;
            z-index: 40;
        }

        /* selection/tap highlight prevention */
        .preview-carousel, .preview-carousel img, .nav-hit, .nav-hit .chev {
            -webkit-user-select: none;
            -ms-user-select: none;
            user-select: none;
            -webkit-tap-highlight-color: transparent;
        }

        /* painting hints to reduce flicker */
        .preview-carousel img {
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
            will-change: transform, opacity;
            display:block;
            background: transparent;
        }

        .carousel-inner, .carousel-item { background: transparent; }
    </style>

</head>
<body>

<?php include 'includes/header.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<div class="preview-wrap">
    <!-- Updated header hero with modern styling -->
    <div class="header-hero">
        <div class="hero-left">
            <h1><i class="fas fa-eye"></i> Design Preview</h1>
            <div class="meta"><?= htmlspecialchars($design['name']) ?>
                <?php if ($product_name): ?><small>• <strong><?= htmlspecialchars($product_name) ?></strong></small><?php endif; ?>
            </div>
            
            <div class="info-row">
                <?php if ($category_name): ?><div class="info-chip">Category: <?= htmlspecialchars($category_name) ?></div><?php endif; ?>
                <div class="info-chip">Color: <?= ucfirst($design['color']) ?></div>
                <div class="info-chip">Size: <?= strtoupper($design['size']) ?></div>
                <div class="info-chip">Created: <?= date('M j, Y', strtotime($design['created_at'])) ?></div>
            </div>
        </div>

        <div class="hero-right">
            <div class="actions">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <button class="btn btn-sm btn-ghost" onclick="toggleLike(<?= (int)$design['id'] ?>)" aria-label="Toggle favorite" aria-pressed="<?= $is_favorite ? 'true' : 'false' ?>">
                        <i class="fa-solid fa-heart" id="heart-<?= (int)$design['id'] ?>" style="color: <?= $is_favorite ? '#ff6b6b' : 'rgba(255,255,255,0.95)' ?>;"></i>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="main-grid">
        <!-- LEFT: Images + price breakdown + reviews -->
        <div>
            <div class="card-clean mb-3">
                <!-- Carousel for front/back, falls back to single image or placeholders -->
                <div id="designCarousel" class="carousel slide preview-carousel" data-bs-ride="carousel" data-bs-touch="true">
                    <div class="carousel-inner">
                        <?php $slides = [];
                        if (!empty(trim($design['front_preview'] ?? ''))) $slides[] = ['src' => safe_img_src($design['front_preview']), 'label' => 'Front View'];
                        if (!empty(trim($design['back_preview'] ?? ''))) $slides[] = ['src' => safe_img_src($design['back_preview']), 'label' => 'Back View'];
                        if (empty($slides)) $slides[] = ['src' => '', 'label' => 'No preview available'];

                        foreach ($slides as $i => $s): ?>
                            <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                                <?php if ($s['src']): ?>
                                    <img src="<?= htmlspecialchars($s['src']) ?>" class="d-block w-100" alt="<?= htmlspecialchars($s['label']) ?>">
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center" style="height:360px;background:#f8f9fb;border-radius:8px;">
                                        <div class="text-center small-muted">
                                            <i class="fas fa-image fa-2x mb-2"></i>
                                            <div>No preview available</div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="carousel-caption d-none d-md-block text-start">
                                    <h5><?= htmlspecialchars($s['label']) ?></h5>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- clickable left/right halves overlay (shows chevrons) -->
                    <?php if (count($slides) > 1): ?>
                    <div class="carousel-nav-overlay" aria-hidden="false">
                        <div class="nav-hit left" role="button" tabindex="0" aria-label="Previous image" data-action="prev">
                            <span class="chev"><i class="fas fa-chevron-left"></i></span>
                        </div>
                        <div class="nav-hit right" role="button" tabindex="0" aria-label="Next image" data-action="next">
                            <span class="chev"><i class="fas fa-chevron-right"></i></span>
                        </div>
                    </div>

                    <!-- keep original controls too (optional) -->
                    <button class="carousel-control-prev" type="button" data-bs-target="#designCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#designCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Next</span>
                    </button>
                    <?php endif; ?>
                </div>

            </div>

            <div class="card-clean mb-3">
                <h5 class="mb-2">Price Breakdown</h5>
                <div class="small-muted mb-2">A clear breakdown so customers know what they're paying for</div>
                <dl class="row mb-0">
                    <dt class="col-7">Product Price</dt>
                    <dd class="col-5 text-end"><?= number_format($product_price, 2) ?> TND</dd>

                    <dt class="col-7">Base Design</dt>
                    <dd class="col-5 text-end"><?= number_format($base_design_price, 2) ?> TND</dd>

                    <dt class="col-7">Images Added (x<?= $total_images ?>)</dt>
                    <dd class="col-5 text-end"><?= number_format($per_image_price * $total_images, 2) ?> TND</dd>

                    <dt class="col-7">Sides Used</dt>
                    <dd class="col-5 text-end"><?= $num_sides ?> <?= $num_sides>1 ? '(includes extra side fee)' : '' ?></dd>

                    <?php if ($num_sides > 1): ?>
                        <dt class="col-7">Extra side fee</dt>
                        <dd class="col-5 text-end"><?= number_format($per_side_price, 2) ?> TND</dd>
                    <?php endif; ?>

                    <dt class="col-7 fw-bold">Total</dt>
                    <dd class="col-5 text-end fw-bold">
                        <?php if ($discounted_price !== null && $discounted_price < $final_price): ?>
                            <span style="text-decoration:line-through;color:#888;"><?= number_format($final_price, 2) ?> TND</span>
                            <br>
                            <span class="fw-bold" style="color:#0b6623;"><?= number_format($discounted_price, 2) ?> TND</span>
                        <?php else: ?>
                            <?= number_format($final_price, 2) ?> TND
                        <?php endif; ?>
                    </dd>
                </dl>
                <div class="small-muted mt-2">Discounts/coupons are applied at checkout.</div>
            </div>

            <div class="card-clean mb-3">
                <h5 class="mb-2">Reviews</h5>
                <div id="reviewsContainer">Loading reviews…</div>

                <?php
                $can_review = false; $user_review = null;
                if (isset($_SESSION['user_id'])) {
                    if ($design['user_id'] != $_SESSION['user_id'] && $design['is_public']) {
                        $can_review = true;
                        $stmt = $pdo->prepare("SELECT * FROM design_reviews WHERE user_id = ? AND design_id = ?");
                        $stmt->execute([$_SESSION['user_id'], $design['id']]);
                        $user_review = $stmt->fetch();
                    }
                }
                ?>

                <?php if (isset($_SESSION['user_id']) && $can_review): ?>
                    <form id="reviewForm" class="mt-3">
                        <div class="mb-2">
                            <label class="form-label">Your Rating</label>
                            <div id="starRating" class="d-flex gap-1 align-items-center">
                                <?php $current_rating = $user_review['rating'] ?? 0;
                                for ($i=1;$i<=5;$i++): ?>
                                    <i class="fa-regular fa-star star-icon" data-value="<?= $i ?>" style="font-size:1.4rem;cursor:pointer;color:<?= ($current_rating >= $i)?'#ffc107':'#ddd' ?>"></i>
                                <?php endfor; ?>
                                <input type="hidden" id="ratingValue" name="rating" value="<?= $current_rating ?>">
                            </div>
                        </div>
                        <div class="mb-2">
                            <textarea id="reviewComment" class="form-control" rows="3" placeholder="Share your thoughts..."><?= htmlspecialchars($user_review['comment'] ?? '') ?></textarea>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" onclick="submitReview()" class="btn btn-primary"><?= $user_review ? 'Update Review' : 'Submit Review' ?></button>
                            <?php if ($user_review): ?>
                                <button type="button" onclick="removeReview()" class="btn btn-outline-danger">Remove</button>
                            <?php endif; ?>
                        </div>
                    </form>
                <?php elseif (!isset($_SESSION['user_id'])): ?>
                    <div class="small-muted mt-3">Please <a href="<?= base_url('login') ?>">log in</a> to write a review.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT: sticky purchase sidebar -->
        <aside class="sticky-side">
            <div class="card-clean mb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small-muted">Price</div>
                        <div class="price-big">
                            <?php if ($discounted_price !== null && $discounted_price < $final_price): ?>
                                <div style="font-size:1rem;color:#888;text-decoration:line-through"><?= number_format($final_price, 2) ?> TND</div>
                                <div style="font-size:2rem;color:#0b6623;font-weight:800;"><?= number_format($discounted_price, 2) ?> TND</div>
                            <?php else: ?>
                                <?= number_format($final_price, 2) ?> TND
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="mt-3 size-select">
                        <label class="form-label">Size</label>
                        <select id="sizeSelect" class="form-select">
                            <option value="S" <?= strtoupper($design['size'])=='S'?'selected':'' ?>>S</option>
                            <option value="M" <?= strtoupper($design['size'])=='M'?'selected':'' ?>>M</option>
                            <option value="L" <?= strtoupper($design['size'])=='L'?'selected':'' ?>>L</option>
                            <option value="XL" <?= strtoupper($design['size'])=='XL'?'selected':'' ?>>XL</option>
                        </select>
                    </div>

                    <!-- Size guide button (opens in a new tab) -->
                    <div class="mt-3">
                        <a href="<?= base_url('size-guide') ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary w-100"><i class="fas fa-ruler me-1"></i> Size guide</a>
                    </div>

                    <div class="d-grid gap-2 mt-3">
                        <button onclick="addToCart(event)" class="btn btn-cta"> <i class="fas fa-shopping-cart me-2"></i> Buy Now</button>
                        <button onclick="downloadImages()" class="btn btn-outline-secondary"> <i class="fas fa-download me-1"></i> Download Previews</button>
                        <button class="btn btn-ghost" data-bs-toggle="modal" data-bs-target="#reportModal"> <i class="fas fa-flag me-1 text-danger"></i> Report</button>
                    </div>

                    <div class="trust-badges text-center mt-3">
                        <span class="small-muted">Fast shipping • Quality guaranteed • Easy returns</span>
                    </div>
                <?php else: ?>
                    <div class="mt-3">
                        <a href="<?= base_url('login') ?>" class="btn btn-primary w-100">Sign in to purchase</a>
                    </div>
                <?php endif; ?>

                <div class="mt-3 small-muted">Have questions? <a href="<?= base_url('contact') ?>">Contact support</a></div>
            </div>

            <!-- small actions -->
            <div class="card-clean">
                <div class="d-flex gap-2">
                    <a href="<?= base_url('designs') ?>" class="btn btn-light w-100"><i class="fas fa-arrow-left me-1"></i> Back</a>
                    <?php if ((isset($_SESSION['user_id']) && $design['user_id'] == $_SESSION['user_id']) || $design['editable_by_others']): ?>
                        <a href="<?= base_url('design-studio?edit=' . $design['id']) ?>" class="btn btn-light w-100"> <i class="fas fa-edit me-1"></i> Edit</a>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </div>
</div>

<!-- Report modal using Bootstrap's modal component -->
<div class="modal fade" id="reportModal" tabindex="-1" aria-labelledby="reportModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="reportModalLabel"><i class="fas fa-flag text-danger"></i> Report Design</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="small-muted">Select a reason to help our moderation team review this design.</p>
        <div class="list-group" id="reportReasons">
            <label class="list-group-item">
                <input class="form-check-input me-2" type="radio" name="reportReason" value="inappropriate_content">
                Inappropriate content
            </label>
            <label class="list-group-item">
                <input class="form-check-input me-2" type="radio" name="reportReason" value="copyright_violation">
                Copyright violation
            </label>
            <label class="list-group-item">
                <input class="form-check-input me-2" type="radio" name="reportReason" value="spam">
                Spam / misleading
            </label>
            <label class="list-group-item">
                <input class="form-check-input me-2" type="radio" name="reportReason" value="offensive">
                Offensive / hate speech
            </label>
            <label class="list-group-item">
                <input class="form-check-input me-2" type="radio" name="reportReason" value="other">
                Other
            </label>
        </div>
        <div class="mt-3">
            <textarea id="reportDetails" class="form-control" rows="4" placeholder="More details (optional)"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" id="submitReportBtn" class="btn btn-danger" disabled>Submit Report</button>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- Scripts: Bootstrap bundle for modal + minor JS improvements -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function(){
  const carouselEl = document.getElementById('designCarousel');
  if (!carouselEl) return;

  const carousel = bootstrap.Carousel.getOrCreateInstance(carouselEl);

  // PRELOAD images to avoid blank/white paint during navigation
  carouselEl.querySelectorAll('.carousel-item img').forEach(img => {
    try {
      const src = img.getAttribute('src');
      if (src) {
        const p = new Image();
        p.src = src;
        // encourage eager decode where supported
        if (p.decode) p.decode().catch(()=>{});
      }
    } catch(e){}
  });

  // wire nav-hit behavior + blur/clear selection after click
  carouselEl.querySelectorAll('.nav-hit').forEach(hit => {
    // avoid focusing on pointer/mouse down (but keep keyboard focus)
    const preventFocus = (e) => {
      if (e.pointerType === undefined || e.pointerType === 'mouse' || e.pointerType === 'touch' || e.type === 'mousedown') {
        // Prevent focusing element (prevents visible selection rectangles on some browsers)
        e.preventDefault();
      }
    };
    hit.addEventListener('pointerdown', preventFocus, {passive:false});
    hit.addEventListener('mousedown', preventFocus, {passive:false});

    hit.addEventListener('click', (e) => {
      const action = hit.getAttribute('data-action');
      if (action === 'prev') carousel.prev();
      else if (action === 'next') carousel.next();

      // clear selection and blur so no sticky focus rectangle remains
      try { if (window.getSelection) window.getSelection().removeAllRanges(); } catch(e){}
      try { hit.blur(); } catch(e){}
    });

    hit.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        hit.click();
      } else if (e.key === 'ArrowLeft') {
        e.preventDefault();
        carousel.prev();
        try { hit.blur(); } catch(e){}
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        carousel.next();
        try { hit.blur(); } catch(e){}
      }
    });

    // safety: clear selection on pointerup
    hit.addEventListener('pointerup', () => {
      try { if (window.getSelection) window.getSelection().removeAllRanges(); } catch(e){}
      try { hit.blur(); } catch(e){}
    });
  });

  // small visual hint once so users notice the chevrons (optional)
  const chevs = carouselEl.querySelectorAll('.nav-hit .chev');
  if (chevs.length) {
    chevs.forEach(c => { c.style.transition = 'opacity .25s, transform .25s'; c.style.opacity = '1'; });
    setTimeout(() => { chevs.forEach(c => c.style.opacity = ''); }, 700);
  }
});
</script>

<script>
    // simple toggle visual for heart (server call omitted)
    function toggleLike(id){
        const el = document.getElementById('heart-' + id);
        if(!el) return;
        const pressed = el.closest('button')?.getAttribute('aria-pressed') === 'true';
        el.closest('button')?.setAttribute('aria-pressed', pressed ? 'false' : 'true');
        // flip color for local UX
        if(pressed){
            el.style.color = 'rgba(255,255,255,0.95)';
            el.classList.remove('liked');
        } else {
            el.style.color = '#ff6b6b';
            el.classList.add('liked');
        }
        // TODO: call API to persist favorite
    }

    // placeholder functions referenced in markup
    function addToCart(e){ e.preventDefault(); alert('Add to cart (stub)'); }
    function downloadImages(){ alert('Download previews (stub)'); }
    function submitReview(){ alert('Submit review (stub)'); }
    function removeReview(){ alert('Remove review (stub)'); }
</script>
<script>
document.addEventListener('DOMContentLoaded', function(){
  const carouselEl = document.getElementById('designCarousel');
  if (!carouselEl) return;

  const carousel = bootstrap.Carousel.getOrCreateInstance(carouselEl);

  function clearSelectionAndBlur(el){
    // remove any selection highlight
    try { if (window.getSelection) window.getSelection().removeAllRanges(); }
    catch(e){/* ignore */ }

    // remove focus from the hit element so it doesn't remain 'selected'
    try { el.blur(); } catch(e){/* ignore */ }
  }

  carouselEl.querySelectorAll('.nav-hit').forEach(hit => {
    // Prevent focus from mouse/touch (but keep keyboard focus)
    // pointerdown covers touch/mouse/pen; fallback to mousedown for some browsers
    const preventFocus = (e) => {
      // only prevent default for pointer events caused by mouse/touch (not keyboard)
      if (e.pointerType === undefined || e.pointerType === 'mouse' || e.pointerType === 'touch' || e.type === 'mousedown') {
        e.preventDefault();
      }
    };
    hit.addEventListener('pointerdown', preventFocus, {passive:false});
    hit.addEventListener('mousedown', preventFocus, {passive:false});

    // click activates the carousel
    hit.addEventListener('click', (e) => {
      const action = hit.getAttribute('data-action');
      if (action === 'prev') carousel.prev();
      else if (action === 'next') carousel.next();

      // blur and clear any selection immediately after navigation
      clearSelectionAndBlur(hit);
    });

    // keyboard support: Enter/Space triggers, arrows navigate
    hit.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        hit.click();
      } else if (e.key === 'ArrowLeft') {
        e.preventDefault();
        carousel.prev();
        clearSelectionAndBlur(hit);
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        carousel.next();
        clearSelectionAndBlur(hit);
      }
    });

    // also clear selection on pointer up (tiny extra safety)
    hit.addEventListener('pointerup', () => clearSelectionAndBlur(hit));
  });

  // Optional: small hint flash on load so users notice chevrons (you can remove)
  const chevs = carouselEl.querySelectorAll('.nav-hit .chev');
  if (chevs.length) {
    chevs.forEach(c => { c.style.transition = 'opacity .25s, transform .25s'; c.style.opacity = '1'; });
    setTimeout(() => { chevs.forEach(c => c.style.opacity = ''); }, 900);
  }
});
</script>


<script>
const DESIGN_ID = <?= (int)$design_id ?>;

// Toggle favorite — accepts id, fixes older mismatch between onclick param and function signature
function toggleLike(id){
    const heart = document.getElementById('heart-' + id);
    if (!heart) return;
    const isLiked = heart.style.color === 'rgb(255, 107, 107)' || heart.style.color === '#ff6b6b';
    heart.style.color = isLiked ? '#adb5bd' : '#ff6b6b';

    // send request
    fetch('<?= rtrim(BASE_URL, "/") ?>/ajax/toggle-favorite.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'design_id=' + encodeURIComponent(id)
    }).then(r=>r.json()).then(data=>{
        if (!data.success) {
            // revert on error
            heart.style.color = isLiked ? '#ff6b6b' : '#adb5bd';
            alert(data.message || 'Could not update favorites');
        }
    }).catch(err=>{
        console.error(err);
        heart.style.color = isLiked ? '#ff6b6b' : '#adb5bd';
        alert('Network error');
    });
}

function addToCart(e){
    e = e || window.event;
    const btn = e.currentTarget || e.target;
    const size = document.getElementById('sizeSelect') ? document.getElementById('sizeSelect').value : '';
    btn.disabled = true; const orig = btn.innerHTML; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
    fetch('<?= rtrim(BASE_URL, "/") ?>/ajax/add-to-cart.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ design_id: DESIGN_ID, quantity:1, size: size })
    }).then(r=>r.json()).then(data=>{
        if (data.success) {
            btn.innerHTML = '<i class="fas fa-check"></i> Added';
            setTimeout(()=>{ btn.innerHTML = orig; btn.disabled = false; }, 1500);
            // update cart badge if present
            const badge = document.querySelector('.cart-badge-number'); if (badge && typeof data.cart_count !== 'undefined') badge.textContent = data.cart_count;
            location.reload();
        } else {
            alert(data.message || 'Error adding to cart'); btn.innerHTML = orig; btn.disabled = false;
        }
    }).catch(err=>{ console.error(err); alert('Network error'); btn.innerHTML = orig; btn.disabled = false; });
}

function downloadImages(){
    const carouselImgs = document.querySelectorAll('#designCarousel .carousel-item img');
    if (!carouselImgs || carouselImgs.length === 0) return alert('No previews available');
    carouselImgs.forEach((img, idx)=>{
        if (!img || !img.src) return;
        const a = document.createElement('a');
        a.href = img.src;
        a.download = '<?= preg_replace('/[^A-Za-z0-9\-]/', '-', $design['name']) ?>-' + (idx+1) + '.png';
        document.body.appendChild(a); a.click(); a.remove();
    });
}

// Reviews: load + submit + remove
function loadReviews(){
    fetch('<?= rtrim(BASE_URL, "/") ?>/ajax/load-reviews.php?design_id=' + DESIGN_ID)
    .then(r=>r.json()).then(data=>{
        const c = document.getElementById('reviewsContainer');
        if (!data.success) { c.innerHTML = '<div class="small-muted">Error loading reviews</div>'; return; }
        if (!data.reviews || data.reviews.length === 0) { c.innerHTML = '<div class="small-muted">No reviews yet. Be the first!</div>'; return; }
        c.innerHTML = data.reviews.map(r => `
            <div class="review-card mb-2">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="d-flex gap-2 align-items-center">
                        <div style="width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--accent-1),var(--accent-2));color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700">${r.username.charAt(0).toUpperCase()}</div>
                        <div>
                            <div><strong>${r.username}</strong></div>
                            <div class="small-muted">${new Date(r.created_at).toLocaleDateString()}</div>
                        </div>
                    </div>
                    <div class="text-warning">${'★'.repeat(r.rating)}${'☆'.repeat(5 - r.rating)}</div>
                </div>
                <div class="mt-2">${(r.comment||'').replace(/\n/g,'<br>')}</div>
            </div>
        `).join('');
    }).catch(err=>{ console.error(err); document.getElementById('reviewsContainer').innerHTML = '<div class="small-muted">Error loading reviews</div>'; });
}

function submitReview(){
    const rating = document.getElementById('ratingValue').value || '';
    const comment = document.getElementById('reviewComment').value || '';
    if (!rating) return alert('Please pick a rating');
    if (!comment.trim()) return alert('Please enter a comment');
    const fd = new FormData(); fd.append('design_id', DESIGN_ID); fd.append('rating', rating); fd.append('comment', comment); fd.append('action','add');
    fetch('<?= rtrim(BASE_URL, "/") ?>/ajax/toggle-review.php', {method:'POST',body:fd}).then(r=>r.json()).then(data=>{ if (data.success) { loadReviews(); alert(data.message || 'Review saved'); } else alert(data.message || 'Error'); }).catch(err=>{ console.error(err); alert('Network error'); });
}
function removeReview(){ if (!confirm('Remove your review?')) return; const fd = new FormData(); fd.append('design_id', DESIGN_ID); fd.append('action','remove'); fetch('<?= rtrim(BASE_URL, "/") ?>/ajax/toggle-review.php',{method:'POST',body:fd}).then(r=>r.json()).then(data=>{ if (data.success){ loadReviews(); alert(data.message || 'Removed'); } else alert(data.message || 'Error'); }).catch(err=>{console.error(err);alert('Network error');}); }

// Star rating interactions
document.addEventListener('click', function(e){
    if (e.target.matches('.star-icon')){
        const v = e.target.getAttribute('data-value');
        document.getElementById('ratingValue').value = v;
        document.querySelectorAll('.star-icon').forEach(s=>{ s.classList.remove('fa-solid'); s.classList.add('fa-regular'); s.style.color = '#ddd';});
        document.querySelectorAll('.star-icon').forEach((s,idx)=>{ if (idx < v) { s.classList.remove('fa-regular'); s.classList.add('fa-solid'); s.style.color = '#ffc107'; } });
    }
});

// Report modal: enable submit when reason selected
document.addEventListener('change', function(e){
    if (e.target && e.target.name === 'reportReason') {
        document.getElementById('submitReportBtn').disabled = false;
    }
});

// Submit report
document.getElementById('submitReportBtn').addEventListener('click', function(){
    const reason = document.querySelector('input[name="reportReason"]:checked');
    const details = document.getElementById('reportDetails').value || '';
    if (!reason) return alert('Please pick a reason');
    const btn = this; btn.disabled = true; btn.innerHTML = 'Submitting...';
    const fd = new FormData(); fd.append('design_id', DESIGN_ID); fd.append('reason', reason.value); fd.append('details', details);
    fetch('<?= rtrim(BASE_URL, "/") ?>/ajax/submit-report.php',{method:'POST',body:fd}).then(r=>r.json()).then(data=>{
        if (data.success) { const bsModal = bootstrap.Modal.getInstance(document.getElementById('reportModal')); bsModal.hide(); alert(data.message || 'Report submitted'); }
        else alert(data.message || 'Error');
    }).catch(err=>{ console.error(err); alert('Network error'); }).finally(()=>{ btn.disabled = false; btn.innerHTML = 'Submit Report'; });
});

// init
loadReviews();
</script>
</body>
</html>