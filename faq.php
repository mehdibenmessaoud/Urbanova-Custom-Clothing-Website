<?php
require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/geo_helpers.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - <?= SITE_NAME ?></title>
    
    <!-- FAQ Schema.org JSON-LD -->
    <script type="application/ld+json">
    <?php
    $faqs = [
        ['question' => 'How long does shipping take?', 'answer' => 'Standard shipping typically takes 3-5 business days within the United States. International shipping may take 7-14 business days depending on the destination. Express shipping options are available for faster delivery.'],
        ['question' => 'Do you ship internationally?', 'answer' => 'Yes, we ship to most countries worldwide. International shipping rates and delivery times vary by location. You can view shipping options and rates during checkout. Customs and import duties may apply and are the responsibility of the recipient.'],
        ['question' => 'How can I track my order?', 'answer' => 'Once your order ships, you\'ll receive a tracking number via email. You can also track your order by logging into your account and visiting the order details page. Tracking updates can take up to 24 hours to appear after shipment.'],
        ['question' => 'How do I use the Design Studio?', 'answer' => 'Our Design Studio is an intuitive tool that allows you to create custom designs. Select a product, choose colors, add text or upload images, and preview your design before ordering. Use the grid and zoom tools to align elements precisely.'],
        ['question' => 'What file formats can I upload?', 'answer' => 'We accept JPG, PNG, GIF, SVG, and PDF. For raster images use 300 DPI when possible. Vector formats (SVG or PDF) are preferred for logos and artwork that need to scale without loss of quality.'],
        ['question' => 'What payment methods do you accept?', 'answer' => 'We accept major credit and debit cards (Visa, Mastercard, American Express) and selected online payment methods. All payments are processed securely.'],
        ['question' => 'Can I change or cancel my order?', 'answer' => 'Orders can be changed or cancelled within 1 hour of placement while they are still in the processing queue. After production starts, cancellations are not possible. Contact support immediately to request changes.'],
        ['question' => 'What if I receive a damaged or incorrect item?', 'answer' => 'If your item arrives damaged or incorrect, contact support within 7 days with photos. We will review the issue and offer a replacement, repair, or refund depending on the case.'],
        ['question' => 'How do I get a size exchange?', 'answer' => 'We offer free size exchanges within 14 days for unworn, unwashed items. Start an exchange from your order details page or visit our Returns & Exchanges page for instructions.'],
        ['question' => 'How do I protect my account?', 'answer' => 'Use a unique, strong password and enable two-factor authentication if available. Never share your password or login link. If you suspect unauthorized access, reset your password immediately and contact support.'],
        ['question' => 'How are custom print colors matched?', 'answer' => 'We aim to match colors closely, but exact matches cannot be guaranteed across different materials and screens. For critical color-matching, request a sample or contact our support team for guidance.']
    ];
    echo generate_faq_schema($faqs);
    ?>
    </script>
    <!-- Add Speakable schema for FAQ page -->
    <?php
    $speakable = [
      '@context' => 'https://schema.org',
      '@type' => 'WebPage',
      'speakable' => [
        '@type' => 'SpeakableSpecification',
        'xpath' => [
          '/html/head/title',
          '/html/body//h1',
          '/html/body//section[contains(@class, "faq-section")]'
        ]
      ],
      'name' => 'FAQ',
      'url' => (BASE_URL === '/' ? 'http://localhost' : 'http://localhost' . BASE_URL) . '/faq.php'
    ];
    $page_structured_data = "<script type=\"application/ld+json\">" . json_encode($speakable, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . "</script>\n";
    ?>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .faq-hero {
            background: var(--primary-gradient);
            color: white;
            padding: 6rem 0 4rem;
            text-align: center;
        }

        .faq-hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .faq-hero p {
            font-size: 1.2rem;
            max-width: 600px;
            margin: 0 auto;
            opacity: 0.9;
        }

        .faq-section {
            padding: 4rem 0;
            background: var(--background);
        }

        .faq-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .faq-category {
            margin-bottom: 3rem;
        }

        .faq-category h2 {
            color: #000 !important;
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
        }

        .faq-item {
            background: white;
            border-radius: 10px;
            margin-bottom: 1rem;
            box-shadow: var(--shadow);
        }

        .faq-question {
            padding: 1.5rem;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .faq-question h3 {
            color: #000 !important;
            font-size: 1.1rem;
            margin: 0;
        }

        .faq-question i {
            color: var(--primary-color);
            transition: transform 0.3s ease;
        }

        .faq-item.active .faq-question i {
            transform: rotate(180deg);
        }

        .faq-answer {
            padding: 0 1.5rem;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease, padding 0.3s ease;
        }

        .faq-item.active .faq-answer {
            padding: 0 1.5rem 1.5rem;
            max-height: 1000px;
        }

        .faq-answer p {
            color: #000 !important;
            opacity: 1 !important;
            margin: 0;
        }

        .contact-section {
            padding: 4rem 0;
            background: var(--gray-bg);
            text-align: center;
        }

        .contact-section h2 {
            color: #fff !important;
            margin-bottom: 1rem;
        }

        .contact-section p {
            color: #fff !important;
            opacity: 1 !important;
            margin-bottom: 2rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .contact-button {
            display: inline-block;
            background: var(--primary-gradient);
            color: white;
            padding: 1rem 2rem;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .contact-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <?php include 'includes/header.php'; ?>

    <div class="faq-hero">
        <div class="container">
            <h1>Frequently Asked Questions</h1>
            <p>Find answers to common questions about our products, services, and policies.</p>
        </div>
    </div>

    <section class="faq-section">
        <div class="container">
            <div class="faq-container">
                <div class="faq-category">
                    <h2>Ordering & Shipping</h2>
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>How long does shipping take?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Standard shipping typically takes 3-5 business days within the United States. International shipping may take 7-14 business days depending on the destination. Express shipping options are available for faster delivery.</p>
                        </div>
                    </div>
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>Do you ship internationally?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Yes, we ship to most countries worldwide. International shipping rates and delivery times vary by location. You can view shipping options and rates during checkout.</p>
                        </div>
                    </div>
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>How can I track my order?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Once your order ships, you'll receive a tracking number via email. You can also track your order by logging into your account and visiting the order details page.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-category">
                    <h2>Design Studio</h2>
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>How do I use the Design Studio?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Our Design Studio is an intuitive tool that allows you to create custom designs. Simply select a product, choose your colors, add text or upload images, and customize to your liking. You can preview your design in real-time before placing your order.</p>
                        </div>
                    </div>
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>What file formats can I upload?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>We accept JPG, PNG, and GIF files. For best results, we recommend using high-resolution images (300 DPI or higher) with transparent backgrounds (PNG format).</p>
                        </div>
                    </div>
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>Can I save my designs?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Yes, you can save your designs to your account for future use. Simply create an account or log in to save your designs and access them later.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-category">
                    <h2>Returns & Exchanges</h2>
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>What is your return policy?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>We offer a 30-day return policy for all products. Items must be unworn, unwashed, and in their original packaging. Custom designs are not eligible for returns unless there is a manufacturing defect.</p>
                        </div>
                    </div>
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>How do I return an item?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>To initiate a return, log into your account and go to the order details page. Click on "Return Item" and follow the instructions. You'll receive a return shipping label via email.</p>
                        </div>
                    </div>
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>When will I receive my refund?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Refunds are processed within 5-7 business days after we receive your returned item. The refund will be issued to your original payment method.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="contact-section">
        <div class="container">
            <h2>Still Have Questions?</h2>
            <p>Can't find the answer you're looking for? Our team is here to help.</p>
            <a href="<?= BASE_URL ?>/contact" class="contact-button">Contact Us</a>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="assets/js/main.js"></script>
    <script>
        // FAQ Accordion
        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', () => {
                const faqItem = question.parentElement;
                faqItem.classList.toggle('active');
            });
        });
    </script>
</body>
</html> 
