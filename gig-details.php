<?php
require_once 'db.php';

// Get gig ID from URL
$gigId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$gigId) {
    redirectTo('index.php');
}

// Get gig details with seller info
$gigQuery = "
    SELECT g.*, u.username, u.first_name, u.last_name, u.profile_image, 
           u.rating as seller_rating, u.total_reviews as seller_reviews,
           u.bio, u.location, u.created_at as member_since,
           c.name as category_name, c.icon as category_icon,
           sc.name as subcategory_name
    FROM gigs g 
    JOIN users u ON g.seller_id = u.id 
    JOIN categories c ON g.category_id = c.id 
    LEFT JOIN subcategories sc ON g.subcategory_id = sc.id
    WHERE g.id = ? AND g.is_active = 1
";

$gig = $database->getSingle($gigQuery, [$gigId]);

if (!$gig) {
    showAlert('Gig not found', 'error');
    redirectTo('index.php');
}

// Get gig reviews
$reviewsQuery = "
    SELECT r.*, u.username, u.first_name, u.last_name, u.profile_image
    FROM reviews r
    JOIN users u ON r.reviewer_id = u.id
    WHERE r.gig_id = ?
    ORDER BY r.created_at DESC
    LIMIT 10
";
$reviews = $database->getMultiple($reviewsQuery, [$gigId]);

// Get related gigs
$relatedGigsQuery = "
    SELECT g.*, u.username 
    FROM gigs g 
    JOIN users u ON g.seller_id = u.id 
    WHERE g.category_id = ? AND g.id != ? AND g.is_active = 1 
    ORDER BY g.rating DESC 
    LIMIT 4
";
$relatedGigs = $database->getMultiple($relatedGigsQuery, [$gig['category_id'], $gigId]);

$currentUser = getCurrentUser();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($gig['title']); ?> - Fiverr Clone</title>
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
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 70px;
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
            padding: 30px 20px;
        }

        .gig-layout {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 40px;
        }

        .gig-main {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .gig-gallery {
            position: relative;
            height: 400px;
            background: linear-gradient(45deg, #1dbf73, #00b22d);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .gig-gallery img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .gig-content {
            padding: 30px;
        }

        .breadcrumb {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .breadcrumb a {
            color: #1dbf73;
            text-decoration: none;
        }

        .gig-title {
            font-size: 2rem;
            margin-bottom: 20px;
            color: #333;
            line-height: 1.3;
        }

        .gig-meta {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }

        .seller-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .seller-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #1dbf73;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .seller-details h4 {
            color: #333;
            margin-bottom: 2px;
        }

        .seller-rating {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9rem;
            color: #666;
        }

        .gig-rating {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .gig-description {
            font-size: 1.1rem;
            line-height: 1.7;
            color: #555;
            margin-bottom: 30px;
        }

        .gig-sidebar {
            position: sticky;
            top: 100px;
            height: fit-content;
        }

        .pricing-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .package-header {
            text-align: center;
            margin-bottom: 20px;
        }

        .package-price {
            font-size: 2.5rem;
            font-weight: 700;
            color: #1dbf73;
            margin-bottom: 5px;
        }

        .package-title {
            font-size: 1.2rem;
            color: #333;
            margin-bottom: 15px;
        }

        .package-features {
            list-style: none;
            margin-bottom: 25px;
        }

        .package-features li {
            padding: 8px 0;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #555;
        }

        .package-features i {
            color: #1dbf73;
            width: 16px;
        }

        .btn-order {
            width: 100%;
            background: linear-gradient(135deg, #1dbf73, #00b22d);
            color: white;
            border: none;
            padding: 15px;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 15px;
        }

        .btn-order:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(29, 191, 115, 0.3);
        }

        .btn-contact {
            width: 100%;
            background: transparent;
            color: #1dbf73;
            border: 2px solid #1dbf73;
            padding: 12px;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-contact:hover {
            background: #1dbf73;
            color: white;
        }

        .seller-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .seller-profile {
            text-align: center;
            margin-bottom: 20px;
        }

        .seller-avatar-large {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #1dbf73;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0 auto 15px;
        }

        .seller-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-item {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .stat-value {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1dbf73;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9rem;
            color: #666;
        }

        .reviews-section {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid #eee;
        }

        .section-title {
            font-size: 1.5rem;
            margin-bottom: 25px;
            color: #333;
        }

        .review-item {
            padding: 20px;
            border: 1px solid #eee;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .review-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .reviewer-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #1dbf73;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .review-rating {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #ffc107;
        }

        .related-gigs {
            margin-top: 50px;
        }

        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .related-gig {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .related-gig:hover {
            transform: translateY(-5px);
        }

        .related-gig-image {
            height: 150px;
            background: linear-gradient(45deg, #1dbf73, #00b22d);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .related-gig-content {
            padding: 15px;
        }

        .related-gig-title {
            font-size: 0.9rem;
            margin-bottom: 10px;
            color: #333;
        }

        .related-gig-price {
            font-weight: 700;
            color: #1dbf73;
        }

        @media (max-width: 768px) {
            .gig-layout {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .gig-sidebar {
                position: static;
            }
            
            .seller-stats {
                grid-template-columns: 1fr;
            }
            
            .related-grid {
                grid-template-columns: 1fr;
            }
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
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="index.php" class="logo">Fiverr</a>
            <div class="nav-actions">
                <a href="index.php">Home</a>
                <?php if ($currentUser): ?>
                    <a href="dashboard.php">Dashboard</a>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="login.php">Sign In</a>
                    <a href="signup.php">Join</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <div class="container">
        <?php displayAlert(); ?>
        
        <div class="gig-layout">
            <!-- Main Content -->
            <div class="gig-main">
                <div class="gig-gallery">
                    <?php if ($gig['image1']): ?>
                        <img src="uploads/gigs/<?php echo $gig['image1']; ?>" alt="Gig Image">
                    <?php else: ?>
                        <i class="<?php echo $gig['category_icon']; ?>" style="font-size: 3rem;"></i>
                    <?php endif; ?>
                </div>
                
                <div class="gig-content">
                    <div class="breadcrumb">
                        <a href="index.php">Home</a> > 
                        <a href="category.php?id=<?php echo $gig['category_id']; ?>"><?php echo htmlspecialchars($gig['category_name']); ?></a>
                        <?php if ($gig['subcategory_name']): ?>
                            > <?php echo htmlspecialchars($gig['subcategory_name']); ?>
                        <?php endif; ?>
                    </div>
                    
                    <h1 class="gig-title"><?php echo htmlspecialchars($gig['title']); ?></h1>
                    
                    <div class="gig-meta">
                        <div class="seller-info">
                            <div class="seller-avatar">
                                <?php echo strtoupper(substr($gig['username'], 0, 2)); ?>
                            </div>
                            <div class="seller-details">
                                <h4><?php echo htmlspecialchars($gig['first_name'] . ' ' . $gig['last_name']); ?></h4>
                                <div class="seller-rating">
                                    <i class="fas fa-star" style="color: #ffc107;"></i>
                                    <span><?php echo number_format($gig['seller_rating'], 1); ?> (<?php echo $gig['seller_reviews']; ?> reviews)</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="gig-rating">
                            <i class="fas fa-star" style="color: #ffc107;"></i>
                            <span><?php echo number_format($gig['rating'], 1); ?> (<?php echo $gig['total_reviews']; ?> reviews)</span>
                        </div>
                    </div>
                    
                    <div class="gig-description">
                        <?php echo nl2br(htmlspecialchars($gig['description'])); ?>
                    </div>
                    
                    <?php if ($gig['requirements']): ?>
                    <div class="requirements-section">
                        <h3>Requirements</h3>
                        <p><?php echo nl2br(htmlspecialchars($gig['requirements'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Reviews Section -->
                <?php if (!empty($reviews)): ?>
                <div class="reviews-section">
                    <h3 class="section-title">Reviews (<?php echo count($reviews); ?>)</h3>
                    <?php foreach ($reviews as $review): ?>
                    <div class="review-item">
                        <div class="review-header">
                            <div class="reviewer-avatar">
                                <?php echo strtoupper(substr($review['username'], 0, 2)); ?>
                            </div>
                            <div>
                                <h4><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></h4>
                                <div class="review-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star" style="color: <?php echo $i <= $review['rating'] ? '#ffc107' : '#ddd'; ?>;"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                        <p><?php echo htmlspecialchars($review['review_text']); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar -->
            <div class="gig-sidebar">
                <!-- Pricing Card -->
                <div class="pricing-card">
                    <div class="package-header">
                        <div class="package-price"><?php echo formatPrice($gig['price']); ?></div>
                        <div class="package-title">Basic Package</div>
                    </div>
                    
                    <ul class="package-features">
                        <li><i class="fas fa-check"></i> <?php echo htmlspecialchars($gig['short_description']); ?></li>
                        <li><i class="fas fa-clock"></i> <?php echo $gig['delivery_time']; ?> day<?php echo $gig['delivery_time'] > 1 ? 's' : ''; ?> delivery</li>
                        <?php if ($gig['revisions'] > 0): ?>
                        <li><i class="fas fa-redo"></i> <?php echo $gig['revisions'] == 999 ? 'Unlimited' : $gig['revisions']; ?> revision<?php echo $gig['revisions'] > 1 ? 's' : ''; ?></li>
                        <?php endif; ?>
                    </ul>
                    
                    <?php if ($currentUser && $currentUser['id'] != $gig['seller_id']): ?>
                        <button class="btn-order" onclick="orderGig(<?php echo $gig['id']; ?>)">
                            Continue (<?php echo formatPrice($gig['price']); ?>)
                        </button>
                        <button class="btn-contact" onclick="contactSeller(<?php echo $gig['seller_id']; ?>)">
                            Contact Seller
                        </button>
                    <?php elseif (!$currentUser): ?>
                        <button class="btn-order" onclick="window.location.href='login.php'">
                            Sign In to Order
                        </button>
                    <?php else: ?>
                        <button class="btn-order" onclick="window.location.href='edit-gig.php?id=<?php echo $gig['id']; ?>'">
                            Edit This Gig
                        </button>
                    <?php endif; ?>
                </div>
                
                <!-- Seller Card -->
                <div class="seller-card">
                    <div class="seller-profile">
                        <div class="seller-avatar-large">
                            <?php echo strtoupper(substr($gig['username'], 0, 2)); ?>
                        </div>
                        <h3><?php echo htmlspecialchars($gig['first_name'] . ' ' . $gig['last_name']); ?></h3>
                        <p>@<?php echo htmlspecialchars($gig['username']); ?></p>
                    </div>
                    
                    <div class="seller-stats">
                        <div class="stat-item">
                            <div class="stat-value"><?php echo number_format($gig['seller_rating'], 1); ?></div>
                            <div class="stat-label">Rating</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?php echo $gig['seller_reviews']; ?></div>
                            <div class="stat-label">Reviews</div>
                        </div>
                    </div>
                    
                    <?php if ($gig['bio']): ?>
                    <p style="color: #666; font-size: 0.9rem; margin-bottom: 15px;">
                        <?php echo htmlspecialchars($gig['bio']); ?>
                    </p>
                    <?php endif; ?>
                    
                    <p style="color: #999; font-size: 0.8rem;">
                        Member since <?php echo date('M Y', strtotime($gig['member_since'])); ?>
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Related Gigs -->
        <?php if (!empty($relatedGigs)): ?>
        <div class="related-gigs">
            <h3 class="section-title">More services in <?php echo htmlspecialchars($gig['category_name']); ?></h3>
            <div class="related-grid">
                <?php foreach ($relatedGigs as $relatedGig): ?>
                <div class="related-gig" onclick="window.location.href='gig-details.php?id=<?php echo $relatedGig['id']; ?>'">
                    <div class="related-gig-image">
                        <i class="<?php echo $gig['category_icon']; ?>"></i>
                    </div>
                    <div class="related-gig-content">
                        <div class="related-gig-title"><?php echo htmlspecialchars($relatedGig['title']); ?></div>
                        <div class="related-gig-price">From <?php echo formatPrice($relatedGig['price']); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function orderGig(gigId) {
            if (confirm('Are you sure you want to order this gig?')) {
                window.location.href = 'order.php?gig_id=' + gigId;
            }
        }

        function contactSeller(sellerId) {
            window.location.href = 'messages.php?user_id=' + sellerId;
        }

        // Image gallery functionality
        document.querySelectorAll('.gig-gallery img').forEach(img => {
            img.addEventListener('click', function() {
                // Add lightbox functionality here
                console.log('Image clicked');
            });
        });
    </script>
</body>
</html>
