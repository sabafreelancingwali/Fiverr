<?php
require_once 'db.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirectTo('login.php');
}

$currentUser = getCurrentUser();

// Get user's gigs if they're a seller
$userGigs = [];
if ($currentUser['is_seller']) {
    $gigsQuery = "
        SELECT g.*, c.name as category_name 
        FROM gigs g 
        JOIN categories c ON g.category_id = c.id 
        WHERE g.seller_id = ? 
        ORDER BY g.created_at DESC
    ";
    $userGigs = $database->getMultiple($gigsQuery, [$currentUser['id']]);
}

// Get user's orders (as buyer)
$buyerOrdersQuery = "
    SELECT o.*, g.title as gig_title, u.username as seller_username
    FROM orders o
    JOIN gigs g ON o.gig_id = g.id
    JOIN users u ON o.seller_id = u.id
    WHERE o.buyer_id = ?
    ORDER BY o.created_at DESC
    LIMIT 5
";
$buyerOrders = $database->getMultiple($buyerOrdersQuery, [$currentUser['id']]);

// Get user's orders (as seller)
$sellerOrders = [];
if ($currentUser['is_seller']) {
    $sellerOrdersQuery = "
        SELECT o.*, g.title as gig_title, u.username as buyer_username
        FROM orders o
        JOIN gigs g ON o.gig_id = g.id
        JOIN users u ON o.buyer_id = u.id
        WHERE o.seller_id = ?
        ORDER BY o.created_at DESC
        LIMIT 5
    ";
    $sellerOrders = $database->getMultiple($sellerOrdersQuery, [$currentUser['id']]);
}

// Get statistics
$stats = [
    'total_gigs' => 0,
    'active_orders' => 0,
    'total_earnings' => 0,
    'avg_rating' => 0
];

if ($currentUser['is_seller']) {
    $statsQuery = "SELECT COUNT(*) as total_gigs FROM gigs WHERE seller_id = ? AND is_active = 1";
    $result = $database->getSingle($statsQuery, [$currentUser['id']]);
    $stats['total_gigs'] = $result['total_gigs'];
    
    $earningsQuery = "SELECT SUM(price) as total_earnings FROM orders WHERE seller_id = ? AND status = 'completed'";
    $result = $database->getSingle($earningsQuery, [$currentUser['id']]);
    $stats['total_earnings'] = $result['total_earnings'] ?? 0;
    
    $stats['avg_rating'] = $currentUser['rating'];
}

$activeOrdersQuery = "SELECT COUNT(*) as active_orders FROM orders WHERE (buyer_id = ? OR seller_id = ?) AND status IN ('pending', 'in_progress')";
$result = $database->getSingle($activeOrdersQuery, [$currentUser['id'], $currentUser['id']]);
$stats['active_orders'] = $result['active_orders'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Fiverr Clone</title>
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

        .dashboard-header {
            background: linear-gradient(135deg, #1dbf73, #00b22d);
            color: white;
            padding: 40px;
            border-radius: 20px;
            margin-bottom: 30px;
        }

        .welcome-text h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .welcome-text p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 3rem;
            color: #1dbf73;
            margin-bottom: 15px;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 1rem;
        }

        .dashboard-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .section-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .section-title {
            font-size: 1.5rem;
            margin-bottom: 25px;
            color: #333;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .btn-primary {
            background: linear-gradient(135deg, #1dbf73, #00b22d);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(29, 191, 115, 0.3);
        }

        .gig-item, .order-item {
            padding: 20px;
            border: 1px solid #eee;
            border-radius: 12px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }

        .gig-item:hover, .order-item:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .gig-header, .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }

        .gig-title, .order-title {
            font-size: 1.1rem;
            color: #333;
            margin-bottom: 5px;
        }

        .gig-meta, .order-meta {
            color: #666;
            font-size: 0.9rem;
        }

        .gig-actions, .order-actions {
            display: flex;
            gap: 10px;
        }

        .btn-small {
            padding: 5px 12px;
            font-size: 0.8rem;
            border-radius: 6px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-edit {
            background: #17a2b8;
            color: white;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-view {
            background: #6c757d;
            color: white;
        }

        .status-badge {
            padding: 4px 12px;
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

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .empty-state i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 15px;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .action-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .action-icon {
            font-size: 2.5rem;
            color: #1dbf73;
            margin-bottom: 15px;
        }

        .action-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .action-desc {
            color: #666;
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            .dashboard-content {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
            
            .gig-header, .order-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .gig-actions, .order-actions {
                margin-top: 10px;
            }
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
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </header>

    <div class="container">
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div class="welcome-text">
                <h1>Welcome back, <?php echo htmlspecialchars($currentUser['first_name']); ?>!</h1>
                <p>Manage your gigs, orders, and grow your business</p>
            </div>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <?php if ($currentUser['is_seller']): ?>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-briefcase"></i>
                </div>
                <div class="stat-value"><?php echo $stats['total_gigs']; ?></div>
                <div class="stat-label">Active Gigs</div>
            </div>
            <?php endif; ?>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-value"><?php echo $stats['active_orders']; ?></div>
                <div class="stat-label">Active Orders</div>
            </div>
            
            <?php if ($currentUser['is_seller']): ?>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-value"><?php echo formatPrice($stats['total_earnings']); ?></div>
                <div class="stat-label">Total Earnings</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['avg_rating'], 1); ?></div>
                <div class="stat-label">Average Rating</div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <?php if ($currentUser['is_seller']): ?>
            <a href="create-gig.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <div class="action-title">Create New Gig</div>
                <div class="action-desc">Add a new service to your portfolio</div>
            </a>
            <?php endif; ?>
            
            <a href="browse.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-search"></i>
                </div>
                <div class="action-title">Browse Services</div>
                <div class="action-desc">Find services you need</div>
            </a>
            
            <a href="messages.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="action-title">Messages</div>
                <div class="action-desc">Chat with buyers and sellers</div>
            </a>
            
            <a href="profile.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-user-edit"></i>
                </div>
                <div class="action-title">Edit Profile</div>
                <div class="action-desc">Update your information</div>
            </a>
        </div>

        <!-- Main Content -->
        <div class="dashboard-content">
            <!-- My Gigs (for sellers) -->
            <?php if ($currentUser['is_seller']): ?>
            <div class="section-card">
                <div class="section-title">
                    <span>My Gigs</span>
                    <a href="create-gig.php" class="btn-primary">Create New</a>
                </div>
                
                <?php if (empty($userGigs)): ?>
                <div class="empty-state">
                    <i class="fas fa-briefcase"></i>
                    <h3>No gigs yet</h3>
                    <p>Create your first gig to start selling</p>
                </div>
                <?php else: ?>
                    <?php foreach ($userGigs as $gig): ?>
                    <div class="gig-item">
                        <div class="gig-header">
                            <div>
                                <div class="gig-title"><?php echo htmlspecialchars($gig['title']); ?></div>
                                <div class="gig-meta">
                                    <?php echo htmlspecialchars($gig['category_name']); ?> • 
                                    <?php echo formatPrice($gig['price']); ?> • 
                                    <?php echo $gig['views']; ?> views
                                </div>
                            </div>
                            <div class="gig-actions">
                                <a href="gig-details.php?id=<?php echo $gig['id']; ?>" class="btn-small btn-view">View</a>
                                <a href="edit-gig.php?id=<?php echo $gig['id']; ?>" class="btn-small btn-edit">Edit</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Recent Orders -->
            <div class="section-card">
                <div class="section-title">
                    <span>Recent Orders</span>
                    <a href="orders.php" class="btn-primary">View All</a>
                </div>
                
                <?php 
                $allOrders = array_merge($buyerOrders, $sellerOrders);
                usort($allOrders, function($a, $b) {
                    return strtotime($b['created_at']) - strtotime($a['created_at']);
                });
                $allOrders = array_slice($allOrders, 0, 5);
                ?>
                
                <?php if (empty($allOrders)): ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>No orders yet</h3>
                    <p>Your orders will appear here</p>
                </div>
                <?php else: ?>
                    <?php foreach ($allOrders as $order): ?>
                    <div class="order-item">
                        <div class="order-header">
                            <div>
                                <div class="order-title"><?php echo htmlspecialchars($order['gig_title']); ?></div>
                                <div class="order-meta">
                                    <?php if (isset($order['seller_username'])): ?>
                                        Seller: <?php echo htmlspecialchars($order['seller_username']); ?>
                                    <?php else: ?>
                                        Buyer: <?php echo htmlspecialchars($order['buyer_username']); ?>
                                    <?php endif; ?>
                                    • <?php echo formatPrice($order['price']); ?>
                                </div>
                            </div>
                            <div class="order-actions">
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Add some interactivity
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Animate numbers on load
        document.querySelectorAll('.stat-value').forEach(element => {
            const finalValue = parseInt(element.textContent) || 0;
            let currentValue = 0;
            const increment = finalValue / 50;
            
            const timer = setInterval(() => {
                currentValue += increment;
                if (currentValue >= finalValue) {
                    element.textContent = finalValue;
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(currentValue);
                }
            }, 20);
        });
    </script>
</body>
</html>
