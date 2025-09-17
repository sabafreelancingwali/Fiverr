<?php
require_once 'db.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirectTo('login.php');
}

$currentUser = getCurrentUser();
$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'buying';

// Get buying orders
$buyingOrdersQuery = "
    SELECT o.*, g.title as gig_title, g.image1, u.username as seller_username,
           u.first_name as seller_first_name, u.last_name as seller_last_name
    FROM orders o
    JOIN gigs g ON o.gig_id = g.id
    JOIN users u ON o.seller_id = u.id
    WHERE o.buyer_id = ?
    ORDER BY o.created_at DESC
";
$buyingOrders = $database->getMultiple($buyingOrdersQuery, [$currentUser['id']]);

// Get selling orders (if user is a seller)
$sellingOrders = [];
if ($currentUser['is_seller']) {
    $sellingOrdersQuery = "
        SELECT o.*, g.title as gig_title, g.image1, u.username as buyer_username,
               u.first_name as buyer_first_name, u.last_name as buyer_last_name
        FROM orders o
        JOIN gigs g ON o.gig_id = g.id
        JOIN users u ON o.buyer_id = u.id
        WHERE o.seller_id = ?
        ORDER BY o.created_at DESC
    ";
    $sellingOrders = $database->getMultiple($sellingOrdersQuery, [$currentUser['id']]);
}

// Handle order status updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $orderId = (int)$_POST['order_id'];
    $action = $_POST['action'];
    
    // Verify order belongs to current user
    $orderCheckQuery = "SELECT * FROM orders WHERE id = ? AND (buyer_id = ? OR seller_id = ?)";
    $order = $database->getSingle($orderCheckQuery, [$orderId, $currentUser['id'], $currentUser['id']]);
    
    if ($order) {
        switch ($action) {
            case 'accept':
                if ($order['seller_id'] == $currentUser['id'] && $order['status'] == 'pending') {
                    $updateQuery = "UPDATE orders SET status = 'in_progress' WHERE id = ?";
                    $database->update($updateQuery, [$orderId]);
                    showAlert('Order accepted successfully!', 'success');
                }
                break;
                
            case 'deliver':
                if ($order['seller_id'] == $currentUser['id'] && $order['status'] == 'in_progress') {
                    $updateQuery = "UPDATE orders SET status = 'delivered', delivery_date = NOW() WHERE id = ?";
                    $database->update($updateQuery, [$orderId]);
                    showAlert('Order marked as delivered!', 'success');
                }
                break;
                
            case 'complete':
                if ($order['buyer_id'] == $currentUser['id'] && $order['status'] == 'delivered') {
                    $updateQuery = "UPDATE orders SET status = 'completed', completed_at = NOW() WHERE id = ?";
                    $database->update($updateQuery, [$orderId]);
                    showAlert('Order completed successfully!', 'success');
                }
                break;
                
            case 'cancel':
                if ($order['status'] == 'pending') {
                    $updateQuery = "UPDATE orders SET status = 'cancelled' WHERE id = ?";
                    $database->update($updateQuery, [$orderId]);
                    showAlert('Order cancelled successfully!', 'success');
                }
                break;
        }
        
        // Refresh page to show updated status
        echo "<script>window.location.href = 'orders.php?tab=$activeTab';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Fiverr Clone</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            line-height: 1.6;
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .page-header h1 {
            font-size: 2.5rem;
            color: #333;
            margin-bottom: 10px;
        }

        .page-header p {
            color: #666;
            font-size: 1.1rem;
        }

        .tabs-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .tabs-nav {
            display: flex;
            gap: 0;
            margin-bottom: 30px;
            border-bottom: 2px solid #f0f0f0;
        }

        .tab-btn {
            padding: 15px 30px;
            background: transparent;
            border: none;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            color: #666;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }

        .tab-btn.active {
            color: #1dbf73;
            border-bottom-color: #1dbf73;
        }

        .tab-btn:hover {
            color: #1dbf73;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .orders-grid {
            display: grid;
            gap: 20px;
        }

        .order-card {
            background: white;
            border: 1px solid #e1e5e9;
            border-radius: 15px;
            padding: 25px;
            transition: all 0.3s ease;
        }

        .order-card:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
        }

        .order-info h3 {
            color: #333;
            margin-bottom: 8px;
            font-size: 1.2rem;
        }

        .order-meta {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .order-number {
            color: #1dbf73;
            font-weight: 600;
        }

        .status-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-in-progress {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-delivered {
            background: #d4edda;
            color: #155724;
        }

        .status-completed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .order-body {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }

        .order-image {
            width: 80px;
            height: 80px;
            background: linear-gradient(45deg, #1dbf73, #00b22d);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .order-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 10px;
        }

        .order-details {
            flex: 1;
        }

        .order-title {
            font-size: 1.1rem;
            color: #333;
            margin-bottom: 10px;
            line-height: 1.4;
        }

        .order-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1dbf73;
            margin-bottom: 10px;
        }

        .order-dates {
            display: flex;
            gap: 20px;
            font-size: 0.9rem;
            color: #666;
        }

        .order-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            border: none;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: #1dbf73;
            color: white;
        }

        .btn-primary:hover {
            background: #00b22d;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-outline {
            background: transparent;
            color: #1dbf73;
            border: 2px solid #1dbf73;
        }

        .btn-outline:hover {
            background: #1dbf73;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-state i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
        }

        .empty-state p {
            margin-bottom: 20px;
        }

        .empty-state a {
            display: inline-block;
            background: linear-gradient(135deg, #1dbf73, #00b22d);
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .empty-state a:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(29, 191, 115, 0.3);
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
            .tabs-nav {
                flex-direction: column;
            }
            
            .tab-btn {
                text-align: left;
                border-bottom: 1px solid #f0f0f0;
                border-left: 3px solid transparent;
            }
            
            .tab-btn.active {
                border-left-color: #1dbf73;
                border-bottom-color: #f0f0f0;
            }
            
            .order-header {
                flex-direction: column;
                gap: 15px;
            }
            
            .order-body {
                flex-direction: column;
            }
            
            .order-dates {
                flex-direction: column;
                gap: 5px;
            }
        }

        .requirements-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .requirements-section h4 {
            color: #333;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .requirements-text {
            color: #666;
            font-size: 0.9rem;
            line-height: 1.5;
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
                <a href="messages.php">Messages</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="page-header">
            <h1>My Orders</h1>
            <p>Manage your purchases and sales</p>
        </div>

        <?php displayAlert(); ?>

        <div class="tabs-container">
            <div class="tabs-nav">
                <button class="tab-btn <?php echo $activeTab == 'buying' ? 'active' : ''; ?>" 
                        onclick="switchTab('buying')">
                    <i class="fas fa-shopping-cart"></i> Buying (<?php echo count($buyingOrders); ?>)
                </button>
                <?php if ($currentUser['is_seller']): ?>
                <button class="tab-btn <?php echo $activeTab == 'selling' ? 'active' : ''; ?>" 
                        onclick="switchTab('selling')">
                    <i class="fas fa-briefcase"></i> Selling (<?php echo count($sellingOrders); ?>)
                </button>
                <?php endif; ?>
            </div>

            <!-- Buying Orders Tab -->
            <div class="tab-content <?php echo $activeTab == 'buying' ? 'active' : ''; ?>" id="buying">
                <?php if (empty($buyingOrders)): ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>No orders yet</h3>
                    <p>Start exploring services and place your first order</p>
                    <a href="browse.php">Browse Services</a>
                </div>
                <?php else: ?>
                <div class="orders-grid">
                    <?php foreach ($buyingOrders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div class="order-info">
                                <h3>Order #<?php echo $order['order_number']; ?></h3>
                                <div class="order-meta">
                                    Seller: <?php echo htmlspecialchars($order['seller_first_name'] . ' ' . $order['seller_last_name']); ?>
                                </div>
                                <div class="order-meta">
                                    Ordered: <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                                </div>
                            </div>
                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                            </span>
                        </div>

                        <div class="order-body">
                            <div class="order-image">
                                <?php if ($order['image1']): ?>
                                    <img src="uploads/gigs/<?php echo $order['image1']; ?>" alt="Gig Image">
                                <?php else: ?>
                                    <i class="fas fa-briefcase"></i>
                                <?php endif; ?>
                            </div>
                            <div class="order-details">
                                <div class="order-title"><?php echo htmlspecialchars($order['gig_title']); ?></div>
                                <div class="order-price"><?php echo formatPrice($order['price']); ?></div>
                                <div class="order-dates">
                                    <span><i class="fas fa-clock"></i> Delivery: <?php echo $order['delivery_time']; ?> days</span>
                                    <?php if ($order['delivery_date']): ?>
                                        <span><i class="fas fa-check"></i> Delivered: <?php echo date('M j, Y', strtotime($order['delivery_date'])); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <?php if ($order['requirements']): ?>
                        <div class="requirements-section">
                            <h4>Requirements:</h4>
                            <div class="requirements-text"><?php echo nl2br(htmlspecialchars($order['requirements'])); ?></div>
                        </div>
                        <?php endif; ?>

                        <div class="order-actions">
                            <a href="messages.php?user_id=<?php echo $order['seller_id']; ?>" class="btn btn-outline">
                                <i class="fas fa-comments"></i> Message Seller
                            </a>
                            
                            <?php if ($order['status'] == 'delivered'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <input type="hidden" name="action" value="complete">
                                    <button type="submit" class="btn btn-success" onclick="return confirm('Mark this order as completed?')">
                                        <i class="fas fa-check"></i> Accept & Complete
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if ($order['status'] == 'pending'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <button type="submit" class="btn btn-danger" onclick="return confirm('Cancel this order?')">
                                        <i class="fas fa-times"></i> Cancel
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Selling Orders Tab -->
            <?php if ($currentUser['is_seller']): ?>
            <div class="tab-content <?php echo $activeTab == 'selling' ? 'active' : ''; ?>" id="selling">
                <?php if (empty($sellingOrders)): ?>
                <div class="empty-state">
                    <i class="fas fa-briefcase"></i>
                    <h3>No orders received yet</h3>
                    <p>Create gigs to start receiving orders</p>
                    <a href="create-gig.php">Create New Gig</a>
                </div>
                <?php else: ?>
                <div class="orders-grid">
                    <?php foreach ($sellingOrders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div class="order-info">
                                <h3>Order #<?php echo $order['order_number']; ?></h3>
                                <div class="order-meta">
                                    Buyer: <?php echo htmlspecialchars($order['buyer_first_name'] . ' ' . $order['buyer_last_name']); ?>
                                </div>
                                <div class="order-meta">
                                    Ordered: <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                                </div>
                            </div>
                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                            </span>
                        </div>

                        <div class="order-body">
                            <div class="order-image">
                                <?php if ($order['image1']): ?>
                                    <img src="uploads/gigs/<?php echo $order['image1']; ?>" alt="Gig Image">
                                <?php else: ?>
                                    <i class="fas fa-briefcase"></i>
                                <?php endif; ?>
                            </div>
                            <div class="order-details">
                                <div class="order-title"><?php echo htmlspecialchars($order['gig_title']); ?></div>
                                <div class="order-price"><?php echo formatPrice($order['price']); ?></div>
                                <div class="order-dates">
                                    <span><i class="fas fa-clock"></i> Delivery: <?php echo $order['delivery_time']; ?> days</span>
                                    <?php if ($order['delivery_date']): ?>
                                        <span><i class="fas fa-check"></i> Delivered: <?php echo date('M j, Y', strtotime($order['delivery_date'])); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <?php if ($order['requirements']): ?>
                        <div class="requirements-section">
                            <h4>Buyer Requirements:</h4>
                            <div class="requirements-text"><?php echo nl2br(htmlspecialchars($order['requirements'])); ?></div>
                        </div>
                        <?php endif; ?>

                        <div class="order-actions">
                            <a href="messages.php?user_id=<?php echo $order['buyer_id']; ?>" class="btn btn-outline">
                                <i class="fas fa-comments"></i> Message Buyer
                            </a>
                            
                            <?php if ($order['status'] == 'pending'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <input type="hidden" name="action" value="accept">
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-check"></i> Accept Order
                                    </button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <button type="submit" class="btn btn-danger" onclick="return confirm('Decline this order?')">
                                        <i class="fas fa-times"></i> Decline
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if ($order['status'] == 'in_progress'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <input type="hidden" name="action" value="deliver">
                                    <button type="submit" class="btn btn-primary" onclick="return confirm('Mark this order as delivered?')">
                                        <i class="fas fa-paper-plane"></i> Deliver Order
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Update URL
            const url = new URL(window.location);
            url.searchParams.set('tab', tabName);
            window.history.pushState({}, '', url);
            
            // Update active tab
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            
            document.querySelector(`[onclick="switchTab('${tabName}')"]`).classList.add('active');
            document.getElementById(tabName).classList.add('active');
        }

        // Auto-refresh orders every 30 seconds
        setInterval(() => {
            // Only refresh if user is on the page
            if (!document.hidden) {
                location.reload();
            }
        }, 30000);

        // Add smooth animations
        document.querySelectorAll('.order-card').forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                card.style.transition = 'all 0.6s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });
    </script>
</body>
</html>
