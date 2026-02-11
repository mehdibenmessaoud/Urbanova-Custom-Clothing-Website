<?php
require_once 'config/config.php';
require_once 'includes/header.php';
$pdo = $pdo ?? (new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME, DB_USER, DB_PASS));
// Fetch global design pricing values
$pricing = $pdo->query('SELECT base_design_price, per_image_price, per_side_price FROM global_design_pricing LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$base_design_price = $pricing['base_design_price'];
$per_image_price = $pricing['per_image_price'];
$per_side_price = $pricing['per_side_price'];
$products = $pdo->query('SELECT id, name, price FROM products ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pricing - <?php echo SITE_NAME; ?></title>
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
            margin-bottom: 3rem;
            text-align: center;
        }
        
        .hero-section h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .pricing-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
            transition: all 0.3s ease;
            overflow: hidden;
            height: 100%;
        }
        
        .pricing-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.15);
        }
        
        .pricing-card .card-body {
            padding: 2rem;
            text-align: center;
        }
        
        .pricing-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
        }
        
        .pricing-icon.base {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white;
        }
        
        .pricing-icon.image {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }
        
        .pricing-icon.side {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
        }
        
        .price-amount {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        
        .formula-box {
            background: var(--bg-light);
            border: 2px solid var(--primary-color);
            border-radius: 12px;
            padding: 2rem;
            margin: 3rem 0;
            text-align: center;
        }
        
        .formula-box .formula-text {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 3rem;
        }
        
        .product-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .product-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.75rem;
        }
        
        .product-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .section-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-dark);
            text-align: center;
            margin-bottom: 2rem;
        }
        
        @media (max-width: 768px) {
            .hero-section {
                padding: 3rem 0 2rem;
            }
            
            .hero-section h1 {
                font-size: 2rem;
            }
            
            .pricing-card .card-body {
                padding: 1.5rem;
            }
            
            .price-amount {
                font-size: 2rem;
            }
            
            .formula-box {
                padding: 1.5rem;
            }
            
            .formula-box .formula-text {
                font-size: 1rem;
            }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
    <!-- Updated hero section with modern styling -->
    <div class="hero-section">
        <div class="container">
            <h1>Transparent Pricing</h1>
            <p class="lead mb-0">Simple, fair, and easy to understand. See exactly how your final price is calculated.</p>
        </div>
    </div>

    <div class="container">
        <!-- Updated pricing cards with modern design -->
        <div class="row justify-content-center mb-5">
            <div class="col-md-4 mb-4">
                <div class="pricing-card">
                    <div class="card-body">
                        <div class="pricing-icon base">
                            <i class="fas fa-paint-brush"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Base Design Price</h4>
                        <div class="price-amount"><?= number_format($base_design_price, 2) ?> TND</div>
                        <p class="text-muted">Starting price for any custom design</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-4">
                <div class="pricing-card">
                    <div class="card-body">
                        <div class="pricing-icon image">
                            <i class="fas fa-image"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Per Image Price</h4>
                        <div class="price-amount"><?= number_format($per_image_price, 2) ?> TND</div>
                        <p class="text-muted">Additional cost for each image added</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-4">
                <div class="pricing-card">
                    <div class="card-body">
                        <div class="pricing-icon side">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Per Side Price</h4>
                        <div class="price-amount"><?= number_format($per_side_price, 2) ?> TND</div>
                        <p class="text-muted">Extra charge for back or sleeve designs</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Updated formula box with modern styling -->
        <div class="formula-box">
            <div class="formula-text">
                <strong>Final Price = Product Price + Base Design Price + (Per Image Price × #images) + (Per Side Price × #sides) - Discounts/Coupons</strong>
            </div>
        </div>

        <!-- Updated product section with modern styling -->
        <h2 class="section-title">Product Prices</h2>
        <div class="product-grid">
            <?php foreach ($products as $prod): ?>
                <div class="product-card">
                    <div class="product-name"><?= htmlspecialchars($prod['name']) ?></div>
                    <div class="product-price"><?= number_format($prod['price'], 2) ?> TND</div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-5 text-muted">
            <p><i class="fas fa-info-circle me-2"></i>For discounts and coupons, see the latest offers at checkout!</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php require_once 'includes/footer.php'; ?>
