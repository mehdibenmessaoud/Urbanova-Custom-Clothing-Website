<?php
require_once 'config/config.php';
require_once 'includes/statistics_helper.php';

// Initialize statistics helper
$stats = new StatisticsHelper($pdo);
$customerCount = $stats->formatNumber($stats->getCustomerCount());
$designsCount = $stats->formatNumber($stats->getDesignsCount());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .stats-container {
            background: var(--surface);
            padding: 2rem 0;
            margin: 2rem 0;
            border-radius: 0.5rem;
        }
        .stat-item {
            text-align: center;
            padding: 1rem;
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }
        .stat-label {
            font-size: 1.1rem;
            color: var(--text-secondary);
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container py-5">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <h1 class="text-center mb-4">About Us</h1>
                
                <!-- Stats Section -->
                <div class="stats-container shadow-sm mb-4">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="stat-item">
                                <div class="stat-number"><?php echo $customerCount; ?></div>
                                <div class="stat-label">Happy Customers</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-item">
                                <div class="stat-number"><?php echo $designsCount; ?></div>
                                <div class="stat-label">Designs Created</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-item">
                                <div class="stat-number">24/7</div>
                                <div class="stat-label">Support Available</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">Our Story</h2>
                        <p>Welcome to <?php echo SITE_NAME; ?>, your premier destination for custom t-shirts and accessories. We started with a simple mission: to provide high-quality, customizable products that allow our customers to express their unique style.</p>
                        <p>Founded in 2024, we've grown from a small local shop to a trusted online retailer, serving customers worldwide with our commitment to quality, creativity, and customer satisfaction.</p>
                    </div>
                </div>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">Our Mission</h2>
                        <p>We strive to provide our customers with:</p>
                        <ul>
                            <li>High-quality, durable products</li>
                            <li>Unique and customizable designs</li>
                            <li>Excellent customer service</li>
                            <li>Fast and reliable shipping</li>
                            <li>Competitive prices</li>
                        </ul>
                    </div>
                </div>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">Why Choose Us?</h2>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Premium Quality Materials</span>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Custom Design Options</span>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Fast Shipping</span>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Secure Shopping</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="h4 mb-3">Contact Us</h2>
                        <p>Have questions or need assistance? We're here to help!</p>
                        <div class="row">
                            <div class="col-md-6">
                                <p><i class="bi bi-envelope me-2"></i> support@urbanova.tn</p>
                                <p><i class="bi bi-telephone me-2"></i> +216 53515766</p>
                            </div>
                            <div class="col-md-6">
                                <p><i class="bi bi-geo-alt me-2"></i> bizerte</p>
                                <p><i class="bi bi-clock me-2"></i> 24/24h</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html> 
