<?php
require_once 'config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms & Conditions - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container py-5">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <h1 class="text-center mb-4">Terms & Conditions</h1>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">1. Introduction</h2>
                        <p>Welcome to <?php echo SITE_NAME; ?>. By accessing our website and using our services, you agree to these terms and conditions. Please read them carefully before proceeding.</p>
                    </div>
                </div>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">2. Definitions</h2>
                        <ul>
                            <li>"Website" refers to <?php echo SITE_NAME; ?> and all its pages</li>
                            <li>"User," "you," and "your" refer to the individual accessing the website</li>
                            <li>"We," "us," and "our" refer to <?php echo SITE_NAME; ?></li>
                            <li>"Products" refer to all items available for purchase on our website</li>
                            <li>"Services" refer to all services provided by our website</li>
                        </ul>
                    </div>
                </div>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">3. Use of Website</h2>
                        <p>By using our website, you agree to:</p>
                        <ul>
                            <li>Provide accurate and complete information</li>
                            <li>Maintain the security of your account</li>
                            <li>Not use the website for any illegal purposes</li>
                            <li>Not attempt to gain unauthorized access</li>
                            <li>Not interfere with the website's functionality</li>
                        </ul>
                    </div>
                </div>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">4. Products and Services</h2>
                        <p>We reserve the right to:</p>
                        <ul>
                            <li>Modify or discontinue any product or service</li>
                            <li>Change prices without notice</li>
                            <li>Limit quantities of products</li>
                            <li>Refuse service to anyone</li>
                        </ul>
                    </div>
                </div>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">5. Orders and Payment</h2>
                        <p>By placing an order, you:</p>
                        <ul>
                            <li>Confirm that all information provided is accurate</li>
                            <li>Agree to pay the full amount specified</li>
                            <li>Understand that prices may change</li>
                            <li>Accept our shipping and delivery terms</li>
                        </ul>
                    </div>
                </div>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">6. Returns and Refunds</h2>
                        <p>Our return policy:</p>
                        <ul>
                            <li>Items must be returned within 30 days</li>
                            <li>Products must be unused and in original packaging</li>
                            <li>Custom items may not be eligible for return</li>
                            <li>Refunds will be processed within 14 days</li>
                        </ul>
                    </div>
                </div>
                
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="h4 mb-3">7. Contact Information</h2>
                        <p>If you have any questions about these terms, please contact us:</p>
                        <ul>
                            <li>Email: info@example.com</li>
                            <li>Phone: +1 234 567 890</li>
                            <li>Address: 123 Street, City, Country</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html> 
