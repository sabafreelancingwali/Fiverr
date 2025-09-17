<?php
require_once 'db.php';

// Get category ID from URL
$categoryId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$categoryId) {
    redirectTo('index.php');
}

// Get category details
$categoryQuery = "SELECT * FROM categories WHERE id = ?";
$category = $database->getSingle($categoryQuery, [$categoryId]);

if (!$category) {
    showAlert('Category not found', 'error');
    redirectTo('index.php');
}

// Get subcategories
$subcategoriesQuery = "SELECT * FROM subcategories WHERE category_id = ? ORDER BY name";
$subcategories = $database->getMultiple($subcategoriesQuery, [$categoryId]);

// Get gigs in this category
$gigsQuery = "
    SELECT g.*, u.username, u.profile_image, u.rating as seller_rating,
           c.name as category_name, c.icon as category_icon
    FROM gigs g 
    JOIN users u ON g.seller_id = u.id 
    JOIN categories c ON g.category_id = c.id 
    WHERE g.category_id = ? AND g.is_active = 1 
    ORDER BY g.rating DESC, g.total_orders DESC
    LIMIT 20
";
$categoryGigs = $database->getMultiple($gigsQuery, [$categoryId]);

$currentUser = getCurrentUser();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($category['name']); ?> - Fiverr Clone</title>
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

        .category-hero {
            background: linear-gradient(135deg, #1dbf73, #00b22d);
            color: white;
            padding: 60px 40px;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 40px;
        }

        .category-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }

        .category-hero h1 {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .category-hero p {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }

        .breadcrumb {
            margin-bottom: 30px;
            color: #666;
        }

        .breadcrumb a {
            color: #1dbf73;
            text-decoration: none;
        }

        .subcategories-section {
            margin-bottom: 50px;
        }

        .section-title {
            font-size: 2rem;
            margin-bottom: 30px;
            color: #333;
        }

        .subcategories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .subcategory-card {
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

        .subcategory-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }

        .subcategory-card h3 {
            color: #333;
            margin-bottom: 10px;
        }

        .subcategory-card p {
            color: #666;
            font-size: 0.9rem;
        }

        .gigs-section {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .view-all-btn {
            background: linear-gradient(135deg, #1dbf73, #00b22d);
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .view-all-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(29, 191, 115, 0.3);
        }

        .gigs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
        }

        .gig-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            border: 1px solid #f0f0f0;
        }

        .gig-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .gig-image {
            width: 100%;
            height: 180px;
            background: linear-gradient(45deg, #1dbf73, #00b22d);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .gig-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .gig-content {
            padding: 20px;
        }

        .gig-seller {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }

        .seller-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #1dbf73;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .seller-info h4 {
            font-size: 0.9rem;
            color: #333;
            margin-bottom: 2px;
        }

        .seller-rating {
            display: flex;
            align-items: center;
            gap: 3px;
            font-size: 0.8rem;
            color: #666;
        }

        .gig-title {
            font-size: 1rem;
            margin-bottom: 12px;
            color: #333;
            line-height: 1.4;
            height: 2.8em;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .gig-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 12px;
            border-top: 1px solid #f0f0f0;
        }

        .gig-rating {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.85rem;
            color: #666;
        }

        .gig-price {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1dbf73;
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

        @media (max-width: 768px) {
            .category-hero {
                padding: 40px 20px;
            }
            
            .category-hero h1 {
                font-size: 2rem;
            }
            
            .subcategories-grid {
                grid-template-columns: 1fr;
            }
            
            .gigs-grid {
                grid-template-columns: 1fr;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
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
                <a href="search.php">Browse</a>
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
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="index.php">Home</a> > <?php echo htmlspecialchars($category['name']); ?>
        </div>

        <!-- Category Hero -->
        <div class="category-hero">
            <div class="category-icon">
                <i class="<?php echo $category['icon']; ?>"></i>
            </div>
            <h1><?php echo htmlspecialchars($category['name']); ?></h1>
            <p><?php echo htmlspecialchars($category['description']); ?></p>
        </div>

        <!-- Subcategories -->
        <?php if (!empty($subcategories)): ?>
        <div class="subcategories-section">
            <h2 class="section-title">Explore Subcategories</h2>
            <div class="subcategories-grid">
                <?php foreach ($subcategories as $subcategory): ?>
                <a href="search.php?category=<?php echo $categoryId; ?>&subcategory=<?php echo $subcategory['id']; ?>" class="subcategory-card">
                    <h3><?php echo htmlspecialchars($subcategory['name']); ?></h3>
                    <p><?php echo htmlspecialchars($subcategory['description']); ?></p>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Featured Gigs -->
        <div class="gigs-section">
            <div class="section-header">
                <h2 class="section-title">Popular in <?php echo htmlspecialchars($category['name']); ?></h2>
                <a href="search.php?category=<?php echo $categoryId; ?>" class="view-all-btn">View All Services</a>
            </div>

            <?php if (empty($categoryGigs)): ?>
            <div class="empty-state">
                <i class="fas fa-search"></i>
                <h3>No services found</h3>
                <p>Be the first to offer services in this category!</p>
            </div>
            <?php else: ?>
            <div class="gigs-grid">
                <?php foreach ($categoryGigs as $gig): ?>
                <div class="gig-card" onclick="window.location.href='gig-details.php?id=<?php echo $gig['id']; ?>'">
                    <div class="gig-image">
                        <?php if ($gig['image1']): ?>
                            <img src="uploads/gigs/<?php echo $gig['image1']; ?>" alt="Gig Image">
                        <?php else: ?>
                            <i class="<?php echo $gig['category_icon']; ?>" style="font-size: 2rem;"></i>
                        <?php endif; ?>
                    </div>
                    <div class="gig-content">
                        <div class="gig-seller">
                            <div class="seller-avatar">
                                <?php echo strtoupper(substr($gig['username'], 0, 2)); ?>
                            </div>
                            <div class="seller-info">
                                <h4><?php echo htmlspecialchars($gig['username']); ?></h4>
                                <div class="seller-rating">
                                    <i class="fas fa-star" style="color: #ffc107;"></i>
                                    <span><?php echo number_format($gig['seller_rating'], 1); ?></span>
                                </div>
                            </div>
                        </div>
                        <h3 class="gig-title"><?php echo htmlspecialchars($gig['title']); ?></h3>
                        <div class="gig-footer">
                            <div class="gig-rating">
                                <i class="fas fa-star" style="color: #ffc107;"></i>
                                <span><?php echo number_format($gig['rating'], 1); ?> (<?php echo $gig['total_reviews']; ?>)</span>
                            </div>
                            <div class="gig-price">From <?php echo formatPrice($gig['price']); ?></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Add smooth animations
        document.querySelectorAll('.gig-card, .subcategory-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Animate category hero on load
        window.addEventListener('load', function() {
            const hero = document.querySelector('.category-hero');
            hero.style.opacity = '0';
            hero.style.transform = 'translateY(30px)';
            
            setTimeout(() => {
                hero.style.transition = 'all 0.8s ease';
                hero.style.opacity = '1';
                hero.style.transform = 'translateY(0)';
            }, 100);
        });
    </script>
</body>
</html>
