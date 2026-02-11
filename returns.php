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
    <title>Returns & Exchanges - Custom Clothing Platform</title>
    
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

        .policy-item {
            background: var(--card);
            border-radius: 12px;
            padding: 1.5rem;
            border: 1px solid var(--border-light);
            margin-bottom: 1rem;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }

        .policy-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--accent-1), var(--accent-2));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .policy-content h4 {
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .policy-content p {
            color: var(--text-muted);
            margin: 0;
            line-height: 1.6;
        }

        .return-steps {
            background: var(--bg-light);
            border-radius: 12px;
            padding: 2rem;
            margin: 2rem 0;
        }

        .step-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .step-item:last-child {
            margin-bottom: 0;
        }

        .step-number {
            width: 40px;
            height: 40px;
            background: var(--accent-1);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            flex-shrink: 0;
        }

        .step-content h5 {
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .step-content p {
            color: var(--text-muted);
            margin: 0;
            line-height: 1.6;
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

        .warning-box {
            background: linear-gradient(135deg, var(--warning) 0%, #fbbf24 100%);
            color: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin: 2rem 0;
        }

        .warning-box h4 {
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .warning-box p {
            margin: 0;
            opacity: 0.9;
        }

        .return-form {
            background: var(--card);
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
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

        .btn-outline-primary {
            color: var(--accent-1);
            border-color: var(--accent-1);
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
        }

        .btn-outline-primary:hover {
            background: var(--accent-1);
            border-color: var(--accent-1);
        }

        .timeline {
            position: relative;
            padding-left: 2rem;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: var(--border-light);
        }

        .timeline-item {
            position: relative;
            margin-bottom: 2rem;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -23px;
            top: 5px;
            width: 16px;
            height: 16px;
            background: var(--accent-1);
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 0 0 2px var(--accent-1);
        }

        .timeline-content {
            background: var(--card);
            border-radius: 8px;
            padding: 1rem;
            border: 1px solid var(--border-light);
        }

        .timeline-date {
            font-size: 0.8rem;
            color: var(--text-muted);
            font-weight: 500;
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
            
            .policy-item {
                flex-direction: column;
                text-align: center;
            }
            
            .policy-icon {
                margin: 0 auto;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <h1><i class="fas fa-undo me-3"></i>Returns & Exchanges</h1>
            <p>We want you to love your custom designs. If you're not completely satisfied, we're here to help.</p>
        </div>
    </section>

    <!-- Return Policy -->
    <section class="content-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <div class="info-card">
                        <h2 class="mb-4">Our Return Policy</h2>
                        
                        <div class="policy-item">
                            <div class="policy-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div class="policy-content">
                                <h4>30-Day Return Window</h4>
                                <p>You have 30 days from the delivery date to initiate a return. Items must be in original condition with tags attached.</p>
                            </div>
                        </div>

                        <div class="policy-item">
                            <div class="policy-icon">
                                <i class="fas fa-shield-alt"></i>
                            </div>
                            <div class="policy-content">
                                <h4>Quality Guarantee</h4>
                                <p>If there's a defect in printing, material, or construction, we'll replace or refund your item at no cost to you.</p>
                            </div>
                        </div>

                        <div class="policy-item">
                            <div class="policy-icon">
                                <i class="fas fa-exchange-alt"></i>
                            </div>
                            <div class="policy-content">
                                <h4>Size Exchanges</h4>
                                <p>Wrong size? We offer free size exchanges within 14 days. Just pay return shipping (5 TND).</p>
                            </div>
                        </div>

                        <div class="policy-item">
                            <div class="policy-icon">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="policy-content">
                                <h4>Full Refunds</h4>
                                <p>Refunds are processed within 5-7 business days after we receive your returned item.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Return Process -->
                    <div class="info-card">
                        <h2 class="mb-4">How to Return an Item</h2>
                        
                        <div class="return-steps">
                            <div class="step-item">
                                <div class="step-number">1</div>
                                <div class="step-content">
                                    <h5>Start Your Return</h5>
                                    <p>Fill out the return form below or contact our support team with your order number.</p>
                                </div>
                            </div>

                            <div class="step-item">
                                <div class="step-number">2</div>
                                <div class="step-content">
                                    <h5>Get Return Label</h5>
                                    <p>We'll email you a prepaid return shipping label within 24 hours.</p>
                                </div>
                            </div>

                            <div class="step-item">
                                <div class="step-number">3</div>
                                <div class="step-content">
                                    <h5>Package Your Item</h5>
                                    <p>Pack the item securely in its original packaging with all tags attached.</p>
                                </div>
                            </div>

                            <div class="step-item">
                                <div class="step-number">4</div>
                                <div class="step-content">
                                    <h5>Ship It Back</h5>
                                    <p>Drop off the package at any post office or schedule a pickup.</p>
                                </div>
                            </div>

                            <div class="step-item">
                                <div class="step-number">5</div>
                                <div class="step-content">
                                    <h5>Get Your Refund</h5>
                                    <p>Once we receive and inspect your return, we'll process your refund.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- What Can't Be Returned -->
                    <div class="warning-box">
                        <h4><i class="fas fa-exclamation-triangle me-2"></i>Items That Can't Be Returned</h4>
                        <ul class="mb-0 mt-2">
                            <li>Custom designs with personalized text or images</li>
                            <li>Items worn, washed, or damaged by customer</li>
                            <li>Items without original tags or packaging</li>
                            <li>Items returned after 30 days</li>
                        </ul>
                    </div>

                    <!-- Return Form -->
                    <div class="return-form">
                        <h3 class="mb-4">Start a Return</h3>
                        <form id="returnForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="orderNumber" class="form-label">Order Number *</label>
                                    <input type="text" class="form-control" id="orderNumber" placeholder="#12345" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" id="email" placeholder="your@email.com" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="returnReason" class="form-label">Reason for Return *</label>
                                <select class="form-control" id="returnReason" required>
                                    <option value="">Select a reason</option>
                                    <option value="wrong_size">Wrong size</option>
                                    <option value="defective">Defective item</option>
                                    <option value="not_as_described">Not as described</option>
                                    <option value="changed_mind">Changed my mind</option>
                                    <option value="damaged_shipping">Damaged in shipping</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="itemsToReturn" class="form-label">Items to Return</label>
                                <textarea class="form-control" id="itemsToReturn" rows="3" placeholder="Please list the items you want to return..."></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="additionalComments" class="form-label">Additional Comments</label>
                                <textarea class="form-control" id="additionalComments" rows="3" placeholder="Any additional details about your return..."></textarea>
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="confirmPolicy" required>
                                    <label class="form-check-label" for="confirmPolicy">
                                        I confirm that I have read and agree to the return policy
                                    </label>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>Submit Return Request
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4">
                    <div class="highlight-box">
                        <h3><i class="fas fa-heart me-2"></i>Satisfaction Guaranteed</h3>
                        <p>We stand behind every product we make</p>
                    </div>

                    <div class="info-card">
                        <h4 class="mb-3">Return Timeline</h4>
                        <div class="timeline">
                            <div class="timeline-item">
                                <div class="timeline-content">
                                    <div class="timeline-date">Day 1</div>
                                    <strong>Submit Return Request</strong>
                                    <p class="mb-0 mt-1 small text-muted">Fill out the return form</p>
                                </div>
                            </div>
                            <div class="timeline-item">
                                <div class="timeline-content">
                                    <div class="timeline-date">Day 2</div>
                                    <strong>Receive Return Label</strong>
                                    <p class="mb-0 mt-1 small text-muted">We email you the shipping label</p>
                                </div>
                            </div>
                            <div class="timeline-item">
                                <div class="timeline-content">
                                    <div class="timeline-date">Day 3-5</div>
                                    <strong>Ship Item Back</strong>
                                    <p class="mb-0 mt-1 small text-muted">Package and send the item</p>
                                </div>
                            </div>
                            <div class="timeline-item">
                                <div class="timeline-content">
                                    <div class="timeline-date">Day 7-10</div>
                                    <strong>Refund Processed</strong>
                                    <p class="mb-0 mt-1 small text-muted">Money back in your account</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="info-card">
                        <h4 class="mb-3">Need Help?</h4>
                        <p class="text-muted mb-3">Have questions about returns?</p>
                        <div class="d-grid gap-2">
                            <a href="contact.php" class="btn btn-outline-primary">
                                <i class="fas fa-envelope me-2"></i>Contact Support
                            </a>
                            <a href="help.php" class="btn btn-outline-primary">
                                <i class="fas fa-question-circle me-2"></i>Help Center
                            </a>
                        </div>
                    </div>

                    <div class="info-card">
                        <h4 class="mb-3">Quick Stats</h4>
                        <div class="row text-center">
                            <div class="col-6">
                                <div class="h3 text-primary mb-1">98%</div>
                                <small class="text-muted">Customer Satisfaction</small>
                            </div>
                            <div class="col-6">
                                <div class="h3 text-primary mb-1">24h</div>
                                <small class="text-muted">Average Response Time</small>
                            </div>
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
        document.getElementById('returnForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const orderNumber = document.getElementById('orderNumber').value.trim();
            const email = document.getElementById('email').value.trim();
            const returnReason = document.getElementById('returnReason').value;
            const confirmPolicy = document.getElementById('confirmPolicy').checked;
            
            if (!orderNumber || !email || !returnReason || !confirmPolicy) {
                alert('Please fill in all required fields and confirm the policy agreement.');
                return;
            }
            
            // In a real implementation, this would submit to a server
            alert('Return request submitted successfully!\n\nWe will email you a return label within 24 hours.\n\nOrder: ' + orderNumber);
            
            // Reset form
            this.reset();
        });

        // Auto-format order number
        document.getElementById('orderNumber').addEventListener('input', function(e) {
            let value = e.target.value.replace(/[^0-9]/g, '');
            if (value && !value.startsWith('#')) {
                value = '#' + value;
            }
            e.target.value = value;
        });
    </script>
</body>
</html>
