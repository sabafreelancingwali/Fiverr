<?php
require_once 'db.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirectTo('login.php');
}

$currentUser = getCurrentUser();
$gigId = isset($_GET['gig_id']) ? (int)$_GET['gig_id'] : 0;

if (!$gigId) {
    redirectTo('index.php');
}

// Get gig details
$gigQuery = "
    SELECT g.*, u.username, u.first_name, u.last_name, u.profile_image,
           c.name as category_name
    FROM gigs g 
    JOIN users u ON g.seller_id = u.id 
    JOIN categories c ON g.category_id = c.id 
    WHERE g.id = ? AND g.is_active = 1
";

$gig = $database->getSingle($gigQuery, [$gigId]);

if (!$gig) {
    showAlert('Gig not found', 'error');
    redirectTo('index.php');
}

// Check if user is trying to order their own gig
if ($gig['seller_id'] == $currentUser['id']) {
    showAlert('You cannot order your own gig', 'error');
    redirectTo('gig-details.php?id=' . $gigId);
}

// Handle order submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $requirements = $database->sanitize($_POST['requirements']);
    
    // Generate unique order number
    $orderNumber = $database->generateOrderNumber();
    
    // Create order
    $insertQuery = "INSERT INTO orders (buyer_id, seller_id, gig_id, order_number, title, description, price, delivery_time, requirements, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
    
    $orderId = $database->insert($insertQuery, [
        $currentUser['id'],
        $gig['seller_id'],
        $gig['id'],
        $orderNumber,
        $gig['title'],
        $gig['short_description'],
        $gig['price'],
        $gig['delivery_time'],
        $requirements
    ]);
    
    if ($orderId) {
        // Send notification to seller
        $notificationQuery = "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'order')";
        $database->insert($notificationQuery, [
            $gig['seller_id'],
            'New Order Received',
            "You have received a new order for: " . $gig['title']
        ]);
        
        showAlert('Order placed successfully!', 'success');
        echo "<script>setTimeout(() => window.location.href = 'orders.php', 1500);</script>";
    } else {
        showAlert('Error placing order. Please try again.', 'error');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order: <?php echo htmlspecialchars($gig['title']); ?> - Fiverr Clone</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f8f9fa;
        }

        .header {
            background: #fff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 0;
            margin-bottom: 30px;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo {
            font-size: 2rem;
            font-weight: 700;
            color: #1dbf73;
            text-decoration: none;
        }

        .nav-actions a {
            color: #666;
            text-decoration: none;
            margin-left: 20px;
            font-weight: 500;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .order-layout {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 30px;
        }

        .order-form {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .page-title {
            font-size: 2rem;
            margin-bottom: 20px;
            color: #333;
        }

        .gig-preview {
            display: flex;
            gap: 15px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .gig-image {
            width: 80px;
            height: 80px;
            background: linear-gradient(45deg, #1dbf73, #00b22d);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .gig-info h3 {
            color: #333;
            margin-bottom: 5px;
            font-size: 1.1rem;
        }

        .gig-meta {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .gig-price {
            color: #1dbf73;
            font-weight: 700;
            font-size: 1.2rem;
        }

        .form-section {
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 1.3rem;
            margin-bottom: 15px;
            color: #333;
            padding-bottom: 8px;
            border-bottom: 2px solid #1dbf73;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }

        .form-control {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            resize: vertical;
            min-height: 120px;
        }

        .form-control:focus {
            outline: none;
            border-color: #1dbf73;
            box-shadow: 0 0 0 3px rgba(29, 191, 115, 0.1);
        }

        .btn-order {
            width: 100%;
            background: linear-gradient(135deg, #1dbf73, #00b22d);
            color: white;
            border: none;
            padding: 18px;
            border-radius: 12px;
            font-size: 1.2rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 15px;
        }

        .btn-order:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(29, 191, 115, 0.3);
        }

        .btn-cancel {
            width: 100%;
            background: transparent;
            color: #666;
            border: 2px solid #e1e5e9;
            padding: 15px;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .btn-cancel:hover {
            border-color: #1dbf73;
            color: #1dbf73;
        }

        .order-summary {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .summary-title {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: #333;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .summary-item:last-child {
            border-bottom: none;
            font-weight: 700;
            font-size: 1.1rem;
            color: #1dbf73;
            padding-top: 15px;
            border-top: 2px solid #f0f0f0;
        }

        .delivery-info {
            background: #f8fff9;
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid #1dbf73;
            margin-bottom: 20px;
        }

        .delivery-info h4 {
            color: #1dbf73;
            margin-bottom: 8px;
        }

        .delivery-info p {
            color: #666;
            font-size: 0.9rem;
        }

        .seller-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .seller-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #1dbf73;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.2rem;
        }

        .seller-details h4 {
            color: #333;
            margin-bottom: 3px;
        }

        .seller-details p {
            color: #666;
            font-size: 0.9rem;
        }

        .security-info {
            background: #fff3cd;
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid #ffc107;
            margin-top: 20px;
        }

        .security-info h4 {
            color: #856404;
            margin-bottom: 8px;
        }

        .security-info p {
            color: #856404;
            font-size: 0.9rem;
        }

        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        @media (max-width: 768px) {
            .order-layout {
                grid-template-columns: 1fr;
            }
            
            .order-summary {
                position: static;
                order: -1;
            }
            
            .gig-preview {
                flex-direction: column;
                text-align: center;
            }
        }

        .requirements-help {
            background: #e7f3ff;
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid #007bff;
            margin-bottom: 15px;
        }

        .requirements-help h4 {
            color: #004085;
            margin-bottom: 8px;
        }

        .requirements-help ul {
            color: #004085;
            font-size: 0.9rem;
            margin-left: 20px;
        }

        .requirements-help li {
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="index.php" class="logo">Fiverr</a>
            <div class="nav-actions">
                <a href="index.php">Home</a>
                <a href="dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </header>

    <div class="container">
        <?php displayAlert(); ?>
        
        <div class="order-layout">
            <!-- Order Form -->
            <div class="order-form">
                <h1 class="page-title">Place Your Order</h1>
                
                <!-- Gig Preview -->
                <div class="gig-preview">
                    <div class="gig-image">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <div class="gig-info">
                        <h3><?php echo htmlspecialchars($gig['title']); ?></h3>
                        <div class="gig-meta">
                            Category: <?php echo htmlspecialchars($gig['category_name']); ?>
                        </div>
                        <div class="gig-meta">
                            Seller: <?php echo htmlspecialchars($gig['first_name'] . ' ' . $gig['last_name']); ?>
                        </div>
                        <div class="gig-price"><?php echo formatPrice($gig['price']); ?></div>
                    </div>
                </div>

                <form method="POST" action="">
                    <div class="form-section">
                        <h3 class="section-title">Project Requirements</h3>
                        
                        <div class="requirements-help">
                            <h4>Help the seller deliver exactly what you need:</h4>
                            <ul>
                                <li>Be specific about your requirements</li>
                                <li>Provide any necessary files, links, or references</li>
                                <li>Mention your preferred style, colors, or format</li>
                                <li>Include deadlines or special instructions</li>
                            </ul>
                        </div>
                        
                        <div class="form-group">
                            <label for="requirements">Describe your requirements *</label>
                            <textarea id="requirements" name="requirements" class="form-control" 
                                      placeholder="Please provide detailed information about what you need..." required></textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn-order">
                        <i class="fas fa-shopping-cart"></i> Place Order - <?php echo formatPrice($gig['price']); ?>
                    </button>
                    
                    <a href="gig-details.php?id=<?php echo $gig['id']; ?>" class="btn-cancel">
                        Cancel
                    </a>
                </form>
            </div>

            <!-- Order Summary -->
            <div class="order-summary">
                <h3 class="summary-title">Order Summary</h3>
                
                <div class="seller-info">
                    <div class="seller-avatar">
                        <?php echo strtoupper(substr($gig['username'], 0, 2)); ?>
                    </div>
                    <div class="seller-details">
                        <h4><?php echo htmlspecialchars($gig['first_name'] . ' ' . $gig['last_name']); ?></h4>
                        <p>@<?php echo htmlspecialchars($gig['username']); ?></p>
                    </div>
                </div>

                <div class="delivery-info">
                    <h4><i class="fas fa-clock"></i> Delivery Time</h4>
                    <p><?php echo $gig['delivery_time']; ?> day<?php echo $gig['delivery_time'] > 1 ? 's' : ''; ?></p>
                </div>

                <div class="summary-item">
                    <span>Service Price</span>
                    <span><?php echo formatPrice($gig['price']); ?></span>
                </div>
                
                <div class="summary-item">
                    <span>Service Fee</span>
                    <span><?php echo formatPrice($gig['price'] * 0.05); ?></span>
                </div>
                
                <div class="summary-item">
                    <span>Total</span>
                    <span><?php echo formatPrice($gig['price'] * 1.05); ?></span>
                </div>

                <div class="security-info">
                    <h4><i class="fas fa-shield-alt"></i> Secure Payment</h4>
                    <p>Your payment is protected. Money is only released when you approve the delivery.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Character counter for requirements
        const requirementsTextarea = document.getElementById('requirements');
        const charCounter = document.createElement('div');
        charCounter.style.textAlign = 'right';
        charCounter.style.fontSize = '0.8rem';
        charCounter.style.color = '#666';
        charCounter.style.marginTop = '5px';
        requirementsTextarea.parentNode.appendChild(charCounter);

        requirementsTextarea.addEventListener('input', function() {
            const length = this.value.length;
            charCounter.textContent = `${length} characters`;
            
            if (length < 50) {
                charCounter.style.color = '#dc3545';
                charCounter.textContent += ' (minimum 50 characters recommended)';
            } else {
                charCounter.style.color = '#28a745';
            }
        });

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const requirements = requirementsTextarea.value.trim();
            
            if (requirements.length < 20) {
                e.preventDefault();
                alert('Please provide more detailed requirements (at least 20 characters)');
                requirementsTextarea.focus();
                return;
            }
            
            if (!confirm('Are you sure you want to place this order?')) {
                e.preventDefault();
            }
        });

        // Auto-resize textarea
        requirementsTextarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
    </script>
</body>
</html>
