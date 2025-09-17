<?php
require_once 'db.php';

// Get all categories with gig counts
$categoriesQuery = "
    SELECT c.*, COUNT(g.id) as gig_count 
    FROM categories c 
    LEFT JOIN gigs g ON c.id = g.category_id AND g.is_active = 1
    GROUP BY c.id 
    ORDER BY c.name
";
$categories = $database->getMultiple($categoriesQuery);

// Get featured gigs from each category
$featuredGigs = [];
foreach ($categories as $category) {
    $gigsQuery = "
        SELECT g.*, u.username, u.rating as seller_rating
        FROM gigs g 
        JOIN users u ON g.seller_id = u.id 
        WHERE g.category_id = ? AND g.is_active = 1 
        ORDER BY g.rating DESC, g.total_orders DESC 
        LIMIT 3
    ";
    $featuredGigs[$category['id']] = $database->getMultiple($gigsQuery, [$category['id']]);
}

$currentUser = getCurrentUser();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse All Services - Fiverr Clone</title>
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

        .page-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .page-header h1 {
            font-size: 3rem;
            color: #333;
            margin-bottom: 15px;
        }

        .page-header p {
            font-size: 1.2rem;
            color: #666;
        }

        .search-section {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 50px;
        }

        .search-form {
            display: flex;
            max-width: 600px;
            margin: 0 auto;
            background: #f8f9fa;
            border-radius: 50px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .search-input {
            flex: 1;
            padding: 20px 25px;
            border: none;
            font-size: 1.1rem;
            outline: none;
            background: transparent;
        }

        .search-btn {
            padding: 20px 30px;
            background: linear-gradient(135deg, #1dbf73, #00b22d);
            color: white;
            border: none;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .search-btn:hover {
            background: linear-gradient(135deg, #00b22d, #1dbf73);
        }

        .categories-section {
            margin-bottom: 50px;
        }

        .section-title {
            font-size: 2.5rem;
            text-align: center;
            margin-bottom: 40px;
            color: #333;
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .category-section {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .category-section:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }

        .category-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .category-icon {
            font-size: 2.5rem;
            color: #1dbf73;
        }

        .category-info h3 {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 5px;
        }

        .category-count {
            color: #666;
            font-size: 0.9rem;
        }

        .category-gigs {
            margin-bottom: 20px;
        }

        .gig-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            border-radius: 8px;
            transition: background 0.3s ease;
            cursor: pointer;
            margin-bottom: 8px;
        }

        .gig-item:hover {
            background: #f8f9fa;
        }

        .gig-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #1dbf73;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .gig-info {
            flex: 1;
        }

        .gig-title {
            font-size: 0.9rem;
            color: #333;
            margin-bottom: 2px;
            line-height: 1.3;
        }

        .gig-meta {
            font-size: 0.8rem;
            color: #666;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .view-all-btn {
            width: 100%;
            background: linear-gradient(135deg, #1dbf73, #00b22d);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .view-all-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(29, 191, 115, 0.3);
        }

        .empty-category {
            text-align: center;
            color: #999;
            font-style: italic;
            padding: 20px;
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2rem;
            }
            
            .categories-grid {
                grid-template-columns: 1fr;
            }
            
            .search-form {
                flex-direction: column;
                border-radius: 15px;
            }
            
            .search-btn {
                border-radius: 0 0 15px 15px;
            }
        }

        .stats-section {
            background: linear-gradient(135deg, #1dbf73, #00b22d);
            color: white;
            padding: 50px 30px;
            border-radius: 20px;
            margin-bottom: 50px;
            text-align: center;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            max-width: 800px;
            margin: 0 auto;
        }

        .stat-item h3 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .stat-item p {
            font-size: 1.1rem;
            opacity: 0.9;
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
        <!-- Page Header -->
        <div class="page-header">
            <h1>Browse All Services</h1>
            <p>Discover amazing services from talented freelancers</p>
        </div>

        <!-- Search Section -->
        <div class="search-section">
            <form class="search-form" method="GET" action="search.php">
                <input type="text" name="q" class="search-input" 
                       placeholder="What service are you looking for today?">
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i> Search
                </button>
            </form>
        </div>

        <!-- Stats Section -->
        <div class="stats-section">
            <div class="stats-grid">
                <div class="stat-item">
                    <h3><?php echo count($categories); ?></h3>
                    <p>Categories</p>
                </div>
                <div class="stat-item">
                    <h3><?php echo array_sum(array_column($categories, 'gig_count')); ?>+</h3>
                    <p>Active Services</p>
                </div>
                <div class="stat-item">
                    <h3>24/7</h3>
                    <p>Support</p>
                </div>
                <div class="stat-item">
                    <h3>100%</h3>
                    <p>Satisfaction</p>
                </div>
            </div>
        </div>

        <!-- Categories Section -->
        <div class="categories-section">
            <h2 class="section-title">Explore by Category</h2>
            <div class="categories-grid">
                <?php foreach ($categories as $category): ?>
                <div class="category-section">
                    <div class="category-header">
                        <div class="category-icon">
                            <i class="<?php echo $category['icon']; ?>"></i>
                        </div>
                        <div class="category-info">
                            <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                            <div class="category-count">
                                <?php echo $category['gig_count']; ?> service<?php echo $category['gig_count'] != 1 ? 's' : ''; ?> available
                            </div>
                        </div>
                    </div>

                    <div class="category-gigs">
                        <?php if (empty($featuredGigs[$category['id']])): ?>
                            <div class="empty-category">
                                No services available yet
                            </div>
                        <?php else: ?>
                            <?php foreach ($featuredGigs[$category['id']] as $gig): ?>
                            <div class="gig-item" onclick="window.location.href='gig-details.php?id=<?php echo $gig['id']; ?>'">
                                <div class="gig-avatar">
                                    <?php echo strtoupper(substr($gig['username'], 0, 2)); ?>
                                </div>
                                <div class="gig-info">
                                    <div class="gig-title"><?php echo htmlspecialchars($gig['title']); ?></div>
                                    <div class="gig-meta">
                                        <span>by <?php echo htmlspecialchars($gig['username']); ?></span>
                                        <span>•</span>
                                        <span>
                                            <i class="fas fa-star" style="color: #ffc107;"></i>
                                            <?php echo number_format($gig['rating'], 1); ?>
                                        </span>
                                        <span>•</span>
                                        <span><?php echo formatPrice($gig['price']); ?></span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <a href="category.php?id=<?php echo $category['id']; ?>" class="view-all-btn">
                        View All in <?php echo htmlspecialchars($category['name']); ?>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        // Add smooth animations
        document.querySelectorAll('.category-section').forEach((section, index) => {
            section.style.opacity = '0';
            section.style.transform = 'translateY(30px)';
            
            setTimeout(() => {
                section.style.transition = 'all 0.6s ease';
                section.style.opacity = '1';
                section.style.transform = 'translateY(0)';
            }, index * 100);
        });

        // Animate stats on scroll
        const statsSection = document.querySelector('.stats-section');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    document.querySelectorAll('.stat-item h3').forEach(stat => {
                        const finalValue = parseInt(stat.textContent) || 0;
                        let currentValue = 0;
                        const increment = finalValue / 50;
                        
                        const timer = setInterval(() => {
                            currentValue += increment;
                            if (currentValue >= finalValue) {
                                stat.textContent = finalValue + (stat.textContent.includes('+') ? '+' : '') + (stat.textContent.includes('%') ? '%' : '');
                                clearInterval(timer);
                            } else {
                                stat.textContent = Math.floor(currentValue);
                            }
                        }, 30);
                    });
                }
            });
        });

        observer.observe(statsSection);
    </script>
</body>
</html>
