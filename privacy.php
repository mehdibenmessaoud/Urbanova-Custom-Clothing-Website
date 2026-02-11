<?php
require_once 'config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container py-5">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <h1 class="text-center mb-4">Privacy Policy</h1>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">1. Introduction</h2>
                        <p>Welcome to <?php echo SITE_NAME; ?>. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you visit our website and use our services.</p>
                    </div>
                </div>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">2. Information We Collect</h2>
                        <ul>
                            <li>Personal identification information (Name, email address, phone number, etc.)</li>
                            <li>Order and payment information</li>
                            <li>Usage data and cookies</li>
                        </ul>
                    </div>
                </div>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">3. How We Use Your Information</h2>
                        <ul>
                            <li>To provide and maintain our services</li>
                            <li>To process your orders and manage your account</li>
                            <li>To improve our website and services</li>
                            <li>To communicate with you about updates, offers, and support</li>
                        </ul>
                    </div>
                </div>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">4. Sharing Your Information</h2>
                        <ul>
                            <li>We do not sell your personal information</li>
                            <li>We may share information with trusted third parties to provide our services</li>
                            <li>We may disclose information if required by law</li>
                        </ul>
                    </div>
                </div>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">5. Cookies and Tracking Technologies</h2>
                        <p>We use cookies and similar tracking technologies to enhance your experience, analyze usage, and deliver personalized content. You can control cookies through your browser settings.</p>
                    </div>
                </div>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-3">6. Data Security</h2>
                        <p>We implement security measures to protect your information. However, no method of transmission over the Internet or electronic storage is 100% secure.</p>
                    </div>
                </div>
                
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="h4 mb-3">7. Contact Information</h2>
                        <p>If you have any questions about this Privacy Policy, please contact us:</p>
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