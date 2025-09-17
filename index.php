<?php
require_once 'db.php';

// Get featured gigs (top rated and most ordered)
$featuredGigsQuery = "
    SELECT g.*, u.username, u.profile_image, u.rating as seller_rating,
           c.name as category_name, c.icon as category_icon
    FROM gigs g 
    JOIN users u ON g.seller_id = u.id 
    JOIN categories c ON g.category_id = c.id 
    WHERE g.is_active = 1 
    ORDER BY g.rating DESC, g.total_orders DESC 
    LIMIT 8
";
$featuredGigs = $database->getMultiple($featuredGigsQuery);

// Get all categories
$categoriesQuery = "SELECT * FROM categories ORDER BY name";
$categories = $database->getMultiple($categoriesQuery);

// Get recent gigs
$recentGigsQuery = "
    SELECT g.*, u.username, u.profile_image, c.name as category_name
    FROM gigs g 
    JOIN users u ON g.seller_id = u.id 
    JOIN categories c ON g.category_id = c.id 
    WHERE g.is_active = 1 
    ORDER BY g.created_at DESC 
    LIMIT 6
";
$recentGigs = $database->getMultiple($recentGigsQuery);

$currentUser = getCurrentUser();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fiverr Clone - Find the Perfect Freelance Services</title>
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
        }

        /* Header Styles */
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

        .nav-menu {
            display: flex;
            list-style: none;
            gap: 30px;
            align-items: center;
        }

        .nav-menu a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .nav-menu a:hover {
            color: #1dbf73;
        }

        .nav-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-outline {
            border: 2px solid #1dbf73;
            color: #1dbf73;
            background: transparent;
        }

        .btn-outline:hover {
            background: #1dbf73;
            color: white;
        }

        .btn-primary {
            background: #1dbf73;
            color: white;
        }

        .btn-primary:hover {
            background: #00b22d;
            transform: translateY(-2px);
        }

        .user-menu {
            position: relative;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            border: 2px solid #1dbf73;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 80px 0;
            text-align: center;
        }

        .hero-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .hero h1 {
            font-size: 3.5rem;
            margin-bottom: 20px;
            font-weight: 700;
        }

        .hero p {
            font-size: 1.3rem;
            margin-bottom: 40px;
            opacity: 0.9;
        }

        .search-container {
            max-width: 600px;
            margin: 0 auto;
            position: relative;
        }

        .search-form {
            display: flex;
            background: white;
            border-radius: 50px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .search-input {
            flex: 1;
            padding: 20px 25px;
            border: none;
            font-size: 1.1rem;
            outline: none;
        }

        .search-btn {
            padding: 20px 30px;
            background: #1dbf73;
            color: white;
            border: none;
            cursor: pointer;
            font-size: 1.1rem;
            transition: background 0.3s ease;
        }

        .search-btn:hover {
            background: #00b22d;
        }

        /* Categories Section */
        .categories {
            padding: 80px 0;
            background: #f8f9fa;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .section-title {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 50px;
            color: #333;
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .category-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
        }

        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }

        .category-icon {
            font-size: 3rem;
            color: #1dbf73;
            margin-bottom: 20px;
        }

        .category-card h3 {
            font-size: 1.3rem;
            margin-bottom: 10px;
        }

        .category-card p {
            color: #666;
            font-size: 0.9rem;
        }

        /* Featured Gigs Section */
        .featured-gigs {
            padding: 80px 0;
        }

        .gigs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }

        .gig-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .gig-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }

        .gig-image {
            width: 100%;
            height: 200px;
            background: linear-gradient(45deg, #1dbf73, #00b22d);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .gig-content {
            padding: 20px;
        }

        .gig-seller {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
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
        }

        .seller-info h4 {
            font-size: 0.9rem;
            color: #333;
        }

        .seller-rating {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.8rem;
            color: #666;
        }

        .gig-title {
            font-size: 1.1rem;
            margin-bottom: 15px;
            color: #333;
            line-height: 1.4;
        }

        .gig-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .gig-price {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1dbf73;
        }

        .gig-rating {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9rem;
            color: #666;
        }

        /* Footer */
        .footer {
            background: #333;
            color: white;
            padding: 50px 0 20px;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 30px;
        }

        .footer-section h3 {
            margin-bottom: 20px;
            color: #1dbf73;
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 10px;
        }

        .footer-section ul li a {
            color: #ccc;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-section ul li a:hover {
            color: #1dbf73;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #555;
            color: #ccc;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }
            
            .hero h1 {
                font-size: 2.5rem;
            }
            
            .search-form {
                flex-direction: column;
                border-radius: 15px;
            }
            
            .search-btn {
                border-radius: 0 0 15px 15px;
            }
            
            .categories-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
            }
            
            .gigs-grid {
                grid-template-columns: 1fr;
            }
        }

        .mobile-menu {
            display: none;
            font-size: 1.5rem;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .mobile-menu {
                display: block;
            }
        }

        .stats-section {
            background: #1dbf73;
            color: white;
            padding: 60px 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 40px;
            text-align: center;
        }

        .stat-item h3 {
            font-size: 3rem;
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
            
            <nav class="nav-menu">
                <li><a href="browse.php">Browse</a></li>
                <li><a href="categories.php">Categories</a></li>
                <li><a href="how-it-works.php">How it Works</a></li>
            </nav>
            
            <div class="nav-actions">
                <?php if ($currentUser): ?>
                    <a href="dashboard.php" class="btn btn-outline">Dashboard</a>
                    <?php if ($currentUser['is_seller']): ?>
                        <a href="create-gig.php" class="btn btn-primary">Create Gig</a>
                    <?php endif; ?>
                    <div class="user-menu">
                        <img src="uploads/<?php echo $currentUser['profile_image']; ?>" 
                             alt="Profile" class="user-avatar" 
                             onclick="window.location.href='profile.php'">
                    </div>
                    <a href="logout.php" class="btn btn-outline">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline">Sign In</a>
                    <a href="signup.php" class="btn btn-primary">Join</a>
                <?php endif; ?>
            </div>
            
            <div class="mobile-menu">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-container">
            <h1>Find the perfect freelance services for your business</h1>
            <p>Millions of people use Fiverr to turn their ideas into reality</p>
            
            <div class="search-container">
                <form class="search-form" action="search.php" method="GET">
                    <input type="text" name="q" class="search-input" 
                           placeholder="Try 'building mobile app'" required>
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <h3>2M+</h3>
                    <p>Active Buyers</p>
                </div>
                <div class="stat-item">
                    <h3>500K+</h3>
                    <p>Active Sellers</p>
                </div>
                <div class="stat-item">
                    <h3>100M+</h3>
                    <p>Orders Completed</p>
                </div>
                <div class="stat-item">
                    <h3>5★</h3>
                    <p>Average Rating</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="categories">
        <div class="container">
            <h2 class="section-title">Popular Categories</h2>
            <div class="categories-grid">
                <?php foreach ($categories as $category): ?>
                <a href="category.php?id=<?php echo $category['id']; ?>" class="category-card">
                    <div class="category-icon">
                        <i class="<?php echo $category['icon']; ?>"></i>
                    </div>
                    <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                    <p><?php echo htmlspecialchars($category['description']); ?></p>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Featured Gigs Section -->
    <section class="featured-gigs">
        <div class="container">
            <h2 class="section-title">Featured Services</h2>
            <div class="gigs-grid">
                <?php if (empty($featuredGigs)): ?>
                    <!-- Sample gigs for demonstration -->
                    <div class="gig-card" onclick="window.location.href='gig-details.php?id=1'">
                        <div class="gig-image">
                            <i class="fas fa-palette" style="font-size: 2rem;"></i>
                        </div>
                        <div class="gig-content">
                            <div class="gig-seller">
                                <div class="seller-avatar">JD</div>
                                <div class="seller-info">
                                    <h4>johndoe</h4>
                                    <div class="seller-rating">
                                        <i class="fas fa-star" style="color: #ffc107;"></i>
                                        <span>4.9 (127)</span>
                                    </div>
                                </div>
                            </div>
                            <h3 class="gig-title">I will design a professional logo for your business</h3>
                            <div class="gig-footer">
                                <div class="gig-rating">
                                    <i class="fas fa-star" style="color: #ffc107;"></i>
                                    <span>4.9 (89)</span>
                                </div>
                                <div class="gig-price">From $25</div>
                            </div>
                        </div>
                    </div>

                    <div class="gig-card" onclick="window.location.href='gig-details.php?id=2'">
                        <div class="gig-image">
                            <i class="fas fa-code" style="font-size: 2rem;"></i>
                        </div>
                        <div class="gig-content">
                            <div class="gig-seller">
                                <div class="seller-avatar">AS</div>
                                <div class="seller-info">
                                    <h4>alexsmith</h4>
                                    <div class="seller-rating">
                                        <i class="fas fa-star" style="color: #ffc107;"></i>
                                        <span>5.0 (203)</span>
                                    </div>
                                </div>
                            </div>
                            <h3 class="gig-title">I will develop a responsive website using modern technologies</h3>
                            <div class="gig-footer">
                                <div class="gig-rating">
                                    <i class="fas fa-star" style="color: #ffc107;"></i>
                                    <span>5.0 (156)</span>
                                </div>
                                <div class="gig-price">From $150</div>
                            </div>
                        </div>
                    </div>

                    <div class="gig-card" onclick="window.location.href='gig-details.php?id=3'">
                        <div class="gig-image">
                            <i class="fas fa-pen" style="font-size: 2rem;"></i>
                        </div>
                        <div class="gig-content">
                            <div class="gig-seller">
                                <div class="seller-avatar">MJ</div>
                                <div class="seller-info">
                                    <h4>maryjane</h4>
                                    <div class="seller-rating">
                                        <i class="fas fa-star" style="color: #ffc107;"></i>
                                        <span>4.8 (95)</span>
                                    </div>
                                </div>
                            </div>
                            <h3 class="gig-title">I will write engaging content for your website or blog</h3>
                            <div class="gig-footer">
                                <div class="gig-rating">
                                    <i class="fas fa-star" style="color: #ffc107;"></i>
                                    <span>4.8 (73)</span>
                                </div>
                                <div class="gig-price">From $35</div>
                            </div>
                        </div>
                    </div>

                    <div class="gig-card" onclick="window.location.href='gig-details.php?id=4'">
                        <div class="gig-image">
                            <i class="fas fa-video" style="font-size: 2rem;"></i>
                        </div>
                        <div class="gig-content">
                            <div class="gig-seller">
                                <div class="seller-avatar">RB</div>
                                <div class="seller-info">
                                    <h4>robertbrown</h4>
                                    <div class="seller-rating">
                                        <i class="fas fa-star" style="color: #ffc107;"></i>
                                        <span>4.9 (178)</span>
                                    </div>
                                </div>
                            </div>
                            <h3 class="gig-title">I will create professional video animations for your brand</h3>
                            <div class="gig-footer">
                                <div class="gig-rating">
                                    <i class="fas fa-star" style="color: #ffc107;"></i>
                                    <span>4.9 (134)</span>
                                </div>
                                <div class="gig-price">From $75</div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($featuredGigs as $gig): ?>
                    <div class="gig-card" onclick="window.location.href='gig-details.php?id=<?php echo $gig['id']; ?>'">
                        <div class="gig-image">
                            <?php if ($gig['image1']): ?>
                                <img src="uploads/gigs/<?php echo $gig['image1']; ?>" alt="Gig Image" style="width: 100%; height: 100%; object-fit: cover;">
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
                                        <span><?php echo number_format($gig['seller_rating'], 1); ?> (<?php echo $gig['total_reviews']; ?>)</span>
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
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Categories</h3>
                    <ul>
                        <li><a href="#">Graphics & Design</a></li>
                        <li><a href="#">Digital Marketing</a></li>
                        <li><a href="#">Writing & Translation</a></li>
                        <li><a href="#">Video & Animation</a></li>
                        <li><a href="#">Programming & Tech</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>About</h3>
                    <ul>
                        <li><a href="#">Careers</a></li>
                        <li><a href="#">Press & News</a></li>
                        <li><a href="#">Partnerships</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Terms of Service</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Support</h3>
                    <ul>
                        <li><a href="#">Help & Support</a></li>
                        <li><a href="#">Trust & Safety</a></li>
                        <li><a href="#">Selling on Fiverr</a></li>
                        <li><a href="#">Buying on Fiverr</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Community</h3>
                    <ul>
                        <li><a href="#">Events</a></li>
                        <li><a href="#">Blog</a></li>
                        <li><a href="#">Forum</a></li>
                        <li><a href="#">Community Standards</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 Fiverr Clone. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Mobile menu toggle
        document.querySelector('.mobile-menu').addEventListener('click', function() {
            const navMenu = document.querySelector('.nav-menu');
            navMenu.style.display = navMenu.style.display === 'flex' ? 'none' : 'flex';
        });

        // Search form enhancement
        document.querySelector('.search-form').addEventListener('submit', function(e) {
            const searchInput = document.querySelector('.search-input');
            if (searchInput.value.trim() === '') {
                e.preventDefault();
                searchInput.focus();
                searchInput.style.borderColor = '#dc3545';
                setTimeout(() => {
                    searchInput.style.borderColor = '';
                }, 2000);
            }
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Add loading animation to gig cards
        document.querySelectorAll('.gig-card').forEach(card => {
            card.addEventListener('click', function() {
                this.style.opacity = '0.7';
                this.style.transform = 'scale(0.98)';
            });
        });
    </script>
</body>
</html>
