<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px 10px 0 0;
        }
        .content {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 0 0 10px 10px;
        }
        .order-details {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .product-item {
            border-bottom: 1px solid #eee;
            padding: 15px 0;
        }
        .product-item:last-child {
            border-bottom: none;
        }
        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
        }
        .product-info {
            display: flex;
            align-items: center;
        }
        .product-details {
            flex: 1;
        }
        .price {
            font-weight: bold;
            color: #28a745;
        }
        .total {
            font-size: 1.2em;
            font-weight: bold;
            text-align: right;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #eee;
        }
        .action-buttons {
            text-align: center;
            margin: 30px 0;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            margin: 0 10px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            font-size: 16px;
        }
        .btn-confirm {
            background: #28a745;
            color: white;
        }
        .btn-decline {
            background: #dc3545;
            color: white;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            color: #666;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Order Confirmation</h1>
        <p>Order #<?= $order_number ?></p>
    </div>
    
    <div class="content">
        <p>Dear <?= htmlspecialchars($customer_name) ?>,</p>
        
        <p>Thank you for your order! Please review the details below and confirm or decline your purchase.</p>
        
        <div class="order-details">
            <h3>Order Details</h3>
            <p><strong>Order Date:</strong> <?= date('F j, Y, g:i a', strtotime($order_date)) ?></p>
            <p><strong>Shipping Address:</strong><br>
            <?= nl2br(htmlspecialchars($shipping_address)) ?></p>
            
            <h4>Items Ordered:</h4>
            <?php foreach ($order_items as $item): ?>
            <div class="product-item">
                <div class="product-info">
                    <?php if ($item['type'] === 'design' && !empty($item['preview_image'])): ?>
                        <img src="<?= htmlspecialchars($item['preview_image']) ?>" alt="Design Preview" class="product-image">
                    <?php elseif ($item['type'] === 'product' && !empty($item['image'])): ?>
                        <img src="<?= htmlspecialchars($item['image']) ?>" alt="Product" class="product-image">
                    <?php endif; ?>
                    <div class="product-details">
                        <h5><?= htmlspecialchars($item['name']) ?></h5>
                        <?php if ($item['type'] === 'design'): ?>
                            <p><strong>Designer:</strong> <?= htmlspecialchars($item['designer']) ?></p>
                            <p><strong>Product Type:</strong> <?= ucfirst($item['product_type']) ?></p>
                            <p><strong>Color:</strong> <?= ucfirst($item['color']) ?></p>
                            <p><strong>Size:</strong> <?= strtoupper($item['size']) ?></p>
                        <?php else: ?>
                            <?php if (!empty($item['variant'])): ?>
                                <p><strong>Variant:</strong> <?= htmlspecialchars($item['variant']) ?></p>
                            <?php endif; ?>
                        <?php endif; ?>
                        <p><strong>Quantity:</strong> <?= $item['quantity'] ?></p>
                        <p class="price">$<?= number_format($item['price'], 2) ?></p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <div class="total">
                <p><strong>Subtotal:</strong> $<?= number_format($subtotal, 2) ?></p>
                <p><strong>Tax:</strong> $<?= number_format($tax_amount, 2) ?></p>
                <p><strong>Total:</strong> $<?= number_format($total_amount, 2) ?></p>
            </div>
        </div>
        
        <div class="action-buttons">
            <a href="<?= $confirmation_link ?>" class="btn btn-confirm">
                Confirm Order
            </a>
            <a href="<?= $decline_link ?>" class="btn btn-decline">
                Decline Order
            </a>
        </div>
        
        <p><strong>Important:</strong> Please confirm or decline your order within 24 hours. If no action is taken, the order will be automatically cancelled.</p>
    </div>
    
    <div class="footer">
        <p>If you have any questions, please contact us at <?= ADMIN_EMAIL ?></p>
        <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
    </div>
</body>
</html> 
