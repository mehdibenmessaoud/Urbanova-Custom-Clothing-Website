<?php
session_name('ecommerce_session');
session_start();
require_once 'config/config.php';
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/url_helpers.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shipping Information - Custom Clothing Platform</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@300;400;500;600;700&family=Open+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --bg: #ffffff;
            --card: #ffffff;
            --muted: #6b7280;
            --accent-1: #ea580c;
            --accent-1-dark: #dc2626;
            --accent-2: #f97316;
            --accent-2-light: #fb923c;
            --success: #10b981;
            --success-dark: #0e9f6e;
            --success-light: #34d399;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            --radius: 12px;
            --text-dark: #1f2937;
            --text-muted: #6b7280;
            --border-light: #e5e7eb;
            --bg-light: #f9fafb;
        }

        body {
            background: var(--bg);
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

        .hero-section {
            background: linear-gradient(135deg, var(--accent-1) 0%, var(--accent-2) 100%);
            color: white;
            padding: 4rem 0;
            text-align: center;
        }

        .hero-section h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .hero-section p {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }

        .content-section {
            padding: 4rem 0;
        }

        .info-card {
            background: var(--card);
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
            margin-bottom: 2rem;
        }

        .shipping-option {
            background: var(--card);
            border-radius: 12px;
            padding: 1.5rem;
            border: 2px solid var(--border-light);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .shipping-option:hover {
            border-color: var(--accent-1);
            box-shadow: 0 4px 20px rgba(234, 88, 12, 0.1);
        }

        .shipping-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--accent-1), var(--accent-2));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            margin-right: 1rem;
            flex-shrink: 0;
        }

        .shipping-details h4 {
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .shipping-price {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--accent-1);
        }

        .shipping-time {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .zone-table {
            background: var(--card);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
        }

        .zone-table table {
            margin: 0;
        }

        .zone-table th {
            background: var(--bg-light);
            color: var(--text-dark);
            font-weight: 600;
            border: none;
            padding: 1rem;
        }

        .zone-table td {
            padding: 1rem;
            border-color: var(--border-light);
        }

        .zone-table tbody tr:hover {
            background: var(--bg-light);
        }

        .highlight-box {
            background: linear-gradient(135deg, var(--success) 0%, var(--success-light) 100%);
            color: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            margin: 2rem 0;
        }

        .highlight-box h3 {
            margin-bottom: 0.5rem;
        }

        .highlight-box p {
            margin: 0;
            opacity: 0.9;
        }

        .tracking-steps {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 2rem 0;
            position: relative;
        }

        .tracking-steps::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--border-light);
            z-index: 1;
        }

        .tracking-step {
            background: var(--card);
            border: 2px solid var(--border-light);
            border-radius: 50%;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 2;
            color: var(--text-muted);
        }

        .tracking-step.active {
            background: var(--accent-1);
            border-color: var(--accent-1);
            color: white;
        }

        .tracking-step.completed {
            background: var(--success);
            border-color: var(--success);
            color: white;
        }

        .step-label {
            position: absolute;
            top: 70px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.8rem;
            font-weight: 500;
            text-align: center;
            white-space: nowrap;
        }

        .faq-item {
            background: var(--card);
            border-radius: 12px;
            border: 1px solid var(--border-light);
            margin-bottom: 1rem;
            overflow: hidden;
        }

        .faq-question {
            padding: 1.5rem;
            background: var(--bg-light);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            transition: background 0.3s ease;
        }

        .faq-question:hover {
            background: #f3f4f6;
        }

        .faq-answer {
            padding: 1.5rem;
            display: none;
            border-top: 1px solid var(--border-light);
            color: var(--text-muted);
            line-height: 1.6;
        }

        .faq-answer.show {
            display: block;
        }

        .faq-icon {
            transition: transform 0.3s ease;
        }

        .faq-icon.rotated {
            transform: rotate(180deg);
        }

        @media (max-width: 768px) {
            .hero-section h1 {
                font-size: 2rem;
            }
            
            .hero-section {
                padding: 3rem 0;
            }
            
            .content-section {
                padding: 3rem 0;
            }
            
            .tracking-steps {
                flex-direction: column;
                gap: 2rem;
            }
            
            .tracking-steps::before {
                display: none;
            }
            
            .shipping-option {
                flex-direction: column;
                text-align: center;
            }
            
            .shipping-icon {
                margin: 0 auto 1rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <h1><i class="fas fa-shipping-fast me-3"></i>Shipping Information</h1>
            <p>Fast, reliable shipping to get your custom designs delivered safely to your door.</p>
        </div>
    </section>

    <!-- Shipping Options -->
    <section class="content-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <div class="info-card">
                        <h2 class="mb-4">Shipping Options</h2>
                        
                        <div class="shipping-option d-flex align-items-center">
                            <div class="shipping-icon">
                                <i class="fas fa-truck"></i>
                            </div>
                            <div class="shipping-details flex-grow-1">
                                <h4>Standard Shipping</h4>
                                <p class="mb-1">Perfect for regular orders with no rush</p>
                                <div class="shipping-time">5-7 business days</div>
                            </div>
                            <div class="shipping-price">Free</div>
                        </div>

                        <div class="shipping-option d-flex align-items-center">
                            <div class="shipping-icon">
                                <i class="fas fa-shipping-fast"></i>
                            </div>
                            <div class="shipping-details flex-grow-1">
                                <h4>Express Shipping</h4>
                                <p class="mb-1">Faster delivery for when you need it sooner</p>
                                <div class="shipping-time">2-3 business days</div>
                            </div>
                            <div class="shipping-price">15.00 TND</div>
                        </div>

                        <div class="shipping-option d-flex align-items-center">
                            <div class="shipping-icon">
                                <i class="fas fa-bolt"></i>
                            </div>
                            <div class="shipping-details flex-grow-1">
                                <h4>Overnight Shipping</h4>
                                <p class="mb-1">Next business day delivery</p>
                                <div class="shipping-time">1 business day</div>
                            </div>
                            <div class="shipping-price">35.00 TND</div>
                        </div>
                    </div>

                    <!-- Shipping Zones -->
                    <div class="info-card">
                        <h2 class="mb-4">Shipping Zones & Rates</h2>
                        <div class="zone-table">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Zone</th>
                                        <th>Regions</th>
                                        <th>Standard</th>
                                        <th>Express</th>
                                        <th>Overnight</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><strong>Zone 1</strong></td>
                                        <td>Tunis, Ariana, Ben Arous</td>
                                        <td>Free</td>
                                        <td>10.00 TND</td>
                                        <td>25.00 TND</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Zone 2</strong></td>
                                        <td>Sfax, Sousse, Monastir, Mahdia</td>
                                        <td>Free</td>
                                        <td>15.00 TND</td>
                                        <td>35.00 TND</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Zone 3</strong></td>
                                        <td>Kairouan, Bizerte, Nabeul</td>
                                        <td>5.00 TND</td>
                                        <td>20.00 TND</td>
                                        <td>40.00 TND</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Zone 4</strong></td>
                                        <td>Gafsa, Kasserine, Sidi Bouzid</td>
                                        <td>8.00 TND</td>
                                        <td>25.00 TND</td>
                                        <td>45.00 TND</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Zone 5</strong></td>
                                        <td>Tozeur, Kebili, Tataouine</td>
                                        <td>12.00 TND</td>
                                        <td>30.00 TND</td>
                                        <td>50.00 TND</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Order Processing -->
                    <div class="info-card">
                        <h2 class="mb-4">Order Processing Timeline</h2>
                        <p class="mb-4">Here's what happens after you place your order:</p>
                        
                        <div class="tracking-steps">
                            <div class="tracking-step completed">
                                <i class="fas fa-check"></i>
                                <div class="step-label">Order Placed</div>
                            </div>
                            <div class="tracking-step completed">
                                <i class="fas fa-palette"></i>
                                <div class="step-label">Design Review</div>
                            </div>
                            <div class="tracking-step active">
                                <i class="fas fa-tshirt"></i>
                                <div class="step-label">Production</div>
                            </div>
                            <div class="tracking-step">
                                <i class="fas fa-box"></i>
                                <div class="step-label">Packaging</div>
                            </div>
                            <div class="tracking-step">
                                <i class="fas fa-shipping-fast"></i>
                                <div class="step-label">Shipped</div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-md-6">
                                <h5>Production Time</h5>
                                <p class="text-muted">Custom items typically take 2-3 business days to produce after design approval.</p>
                            </div>
                            <div class="col-md-6">
                                <h5>Quality Check</h5>
                                <p class="text-muted">Every item goes through our quality control process before packaging.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4">
                    <div class="highlight-box">
                        <h3><i class="fas fa-gift me-2"></i>Free Shipping</h3>
                        <p>On orders over 100 TND within Tunisia</p>
                    </div>

                    <div class="info-card">
                        <h4 class="mb-3">Track Your Order</h4>
                        <p class="text-muted mb-3">Enter your order number to track your shipment:</p>
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" placeholder="Order #12345" id="trackingNumber">
                            <button class="btn btn-primary" type="button" onclick="trackOrder()">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                        <small class="text-muted">You can find your order number in your confirmation email.</small>
                    </div>

                    <div class="info-card">
                        <h4 class="mb-3">Need Help?</h4>
                        <p class="text-muted mb-3">Have questions about shipping?</p>
                        <div class="d-grid gap-2">
                            <a href="contact.php" class="btn btn-outline-primary">
                                <i class="fas fa-envelope me-2"></i>Contact Support
                            </a>
                            <a href="help.php" class="btn btn-outline-primary">
                                <i class="fas fa-question-circle me-2"></i>Help Center
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="content-section" style="background: var(--bg-light);">
        <div class="container">
            <h2 class="text-center mb-5">Shipping FAQ</h2>
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFaq(this)">
                            <span>How long does production take?</span>
                            <i class="fas fa-chevron-down faq-icon"></i>
                        </div>
                        <div class="faq-answer">
                            Custom items typically take 2-3 business days to produce after your design is approved. This includes printing, quality checking, and preparing for shipment.
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFaq(this)">
                            <span>Do you ship internationally?</span>
                            <i class="fas fa-chevron-down faq-icon"></i>
                        </div>
                        <div class="faq-answer">
                            Currently, we only ship within Tunisia. We're working on expanding our shipping to other countries in North Africa and Europe. Stay tuned for updates!
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFaq(this)">
                            <span>What if my package is damaged?</span>
                            <i class="fas fa-chevron-down faq-icon"></i>
                        </div>
                        <div class="faq-answer">
                            We package all items carefully, but if your package arrives damaged, please contact us within 48 hours with photos. We'll arrange a replacement or full refund immediately.
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFaq(this)">
                            <span>Can I change my shipping address?</span>
                            <i class="fas fa-chevron-down faq-icon"></i>
                        </div>
                        <div class="faq-answer">
                            You can change your shipping address within 2 hours of placing your order. After that, the order enters production and the address cannot be changed. Contact support immediately if you need to make changes.
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFaq(this)">
                            <span>What happens if I'm not home for delivery?</span>
                            <i class="fas fa-chevron-down faq-icon"></i>
                        </div>
                        <div class="faq-answer">
                            Our delivery partners will attempt delivery 2-3 times. If unsuccessful, the package will be held at the local distribution center for 7 days. You'll receive SMS notifications with pickup instructions.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function toggleFaq(element) {
            const answer = element.nextElementSibling;
            const icon = element.querySelector('.faq-icon');
            
            // Close all other FAQ items
            document.querySelectorAll('.faq-answer').forEach(item => {
                if (item !== answer) {
                    item.classList.remove('show');
                }
            });
            
            document.querySelectorAll('.faq-icon').forEach(item => {
                if (item !== icon) {
                    item.classList.remove('rotated');
                }
            });
            
            // Toggle current item
            answer.classList.toggle('show');
            icon.classList.toggle('rotated');
        }

        function trackOrder() {
            const trackingNumber = document.getElementById('trackingNumber').value.trim();
            if (trackingNumber) {
                // In a real implementation, this would redirect to a tracking page
                alert('Tracking order: ' + trackingNumber + '\n\nThis would redirect to a tracking page in a real implementation.');
            } else {
                alert('Please enter a valid order number.');
            }
        }

        // Allow Enter key to trigger tracking
        document.getElementById('trackingNumber').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                trackOrder();
            }
        });
    </script>
</body>
</html>
