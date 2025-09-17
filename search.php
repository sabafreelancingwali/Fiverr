<?php
require_once 'db.php';

// Get search parameters
$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$delivery_time = isset($_GET['delivery_time']) ? (int)$_GET['delivery_time'] : 0;
$rating = isset($_GET['rating']) ? (float)$_GET['rating'] : 0;
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'relevance';

// Build search query
$searchConditions = ["g.is_active = 1"];
$searchParams = [];

if (!empty($query)) {
    $searchConditions[] = "(g.title LIKE ? OR g.description LIKE ? OR g.short_description LIKE ?)";
    $searchTerm = "%$query%";
    $searchParams[] = $searchTerm;
    $searchParams[] = $searchTerm;
    $searchParams[] = $searchTerm;
}

if ($category_id > 0) {
    $searchConditions[] = "g.category_id = ?";
    $searchParams[] = $category_id;
}

if ($min_price > 0) {
    $searchConditions[] = "g.price >= ?";
    $searchParams[] = $min_price;
}

if ($max_price > 0) {
    $searchConditions[] = "g.price <= ?";
    $searchParams[] = $max_price;
}

if ($delivery_time > 0) {
    $searchConditions[] = "g.delivery_time <= ?";
    $searchParams[] = $delivery_time;
}

if ($rating > 0) {
    $searchConditions[] = "g.rating >= ?";
    $searchParams[] = $rating;
}

// Build ORDER BY clause
$orderBy = "g.created_at DESC";
switch ($sort_by) {
    case 'price_low':
        $orderBy = "g.price ASC";
        break;
    case 'price_high':
        $orderBy = "g.price DESC";
        break;
    case 'rating':
        $orderBy = "g.rating DESC, g.total_reviews DESC";
        break;
    case 'delivery':
        $orderBy = "g.delivery_time ASC";
        break;
    case 'popular':
        $orderBy = "g.total_orders DESC, g.views DESC";
        break;
}

// Execute search
$searchQuery = "
    SELECT g.*, u.username, u.profile_image, u.rating as seller_rating,
           c.name as category_name, c.icon as category_icon
    FROM gigs g 
    JOIN users u ON g.seller_id = u.id 
    JOIN categories c ON g.category_id = c.id 
    WHERE " . implode(' AND ', $searchConditions) . "
    ORDER BY $orderBy
    LIMIT 50
";

$searchResults = $database->getMultiple($searchQuery, $searchParams);

// Get categories for filter
$categoriesQuery = "SELECT * FROM categories ORDER BY name";
$categories = $database->getMultiple($categoriesQuery);

// Get search statistics
$totalResults = count($searchResults);

$currentUser = getCurrentUser();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo !empty($query) ? "Search: " . htmlspecialchars($query) : "Browse Services"; ?> - Fiverr Clone</title>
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

        .search-header {
            flex: 1;
            max-width: 500px;
            margin: 0 30px;
        }

        .search-form {
            display: flex;
            background: white;
            border: 2px solid #e1e5e9;
            border-radius: 25px;
            overflow: hidden;
        }

        .search-input {
            flex: 1;
            padding: 12px 20px;
            border: none;
            font-size: 1rem;
            outline: none;
        }

        .search-btn {
            padding: 12px 20px;
            background: #1dbf73;
            color: white;
            border: none;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .search-btn:hover {
            background: #00b22d;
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

        .search-layout {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 30px;
        }

        .filters-sidebar {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .filter-section {
            margin-bottom: 30px;
        }

        .filter-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: #333;
            padding-bottom: 8px;
            border-bottom: 2px solid #1dbf73;
        }

        .filter-group {
            margin-bottom: 15px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }

        .filter-input {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: border-color 0.3s ease;
        }

        .filter-input:focus {
            outline: none;
            border-color: #1dbf73;
        }

        .price-range {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .price-range input {
            flex: 1;
        }

        .rating-filter {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .rating-option {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            padding: 5px;
            border-radius: 5px;
            transition: background 0.3s ease;
        }

        .rating-option:hover {
            background: #f8f9fa;
        }

        .rating-option input {
            margin: 0;
        }

        .stars {
            color: #ffc107;
        }

        .apply-filters {
            width: 100%;
            background: linear-gradient(135deg, #1dbf73, #00b22d);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .apply-filters:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(29, 191, 115, 0.3);
        }

        .clear-filters {
            width: 100%;
            background: transparent;
            color: #666;
            border: 2px solid #e1e5e9;
            padding: 10px;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            margin-top: 10px;
            transition: all 0.3s ease;
        }

        .clear-filters:hover {
            border-color: #1dbf73;
            color: #1dbf73;
        }

        .results-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .results-info h2 {
            color: #333;
            margin-bottom: 5px;
        }

        .results-count {
            color: #666;
            font-size: 0.9rem;
        }

        .sort-options {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sort-select {
            padding: 8px 12px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            background: white;
            cursor: pointer;
        }

        .results-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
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

        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .no-results i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }

        .no-results h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
        }

        .active-filters {
            margin-bottom: 20px;
        }

        .filter-tag {
            display: inline-block;
            background: #1dbf73;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            margin: 2px;
            cursor: pointer;
        }

        .filter-tag:hover {
            background: #00b22d;
        }

        @media (max-width: 768px) {
            .search-layout {
                grid-template-columns: 1fr;
            }
            
            .filters-sidebar {
                position: static;
                margin-bottom: 20px;
            }
            
            .results-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .results-grid {
                grid-template-columns: 1fr;
            }
            
            .search-header {
                display: none;
            }
        }

        .mobile-search {
            display: none;
            padding: 20px;
            background: white;
            margin-bottom: 20px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        @media (max-width: 768px) {
            .mobile-search {
                display: block;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="index.php" class="logo">Fiverr</a>
            
            <div class="search-header">
                <form class="search-form" method="GET" action="search.php">
                    <input type="text" name="q" class="search-input" 
                           placeholder="What service are you looking for?" 
                           value="<?php echo htmlspecialchars($query); ?>">
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
            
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
        <!-- Mobile Search -->
        <div class="mobile-search">
            <form class="search-form" method="GET" action="search.php">
                <input type="text" name="q" class="search-input" 
                       placeholder="What service are you looking for?" 
                       value="<?php echo htmlspecialchars($query); ?>">
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </div>

        <div class="search-layout">
            <!-- Filters Sidebar -->
            <div class="filters-sidebar">
                <form method="GET" action="search.php" id="filtersForm">
                    <input type="hidden" name="q" value="<?php echo htmlspecialchars($query); ?>">
                    
                    <!-- Category Filter -->
                    <div class="filter-section">
                        <h3 class="filter-title">Category</h3>
                        <div class="filter-group">
                            <select name="category" class="filter-input">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Price Range Filter -->
                    <div class="filter-section">
                        <h3 class="filter-title">Price Range</h3>
                        <div class="filter-group">
                            <div class="price-range">
                                <input type="number" name="min_price" class="filter-input" 
                                       placeholder="Min" min="0" step="5" 
                                       value="<?php echo $min_price > 0 ? $min_price : ''; ?>">
                                <span>-</span>
                                <input type="number" name="max_price" class="filter-input" 
                                       placeholder="Max" min="0" step="5"
                                       value="<?php echo $max_price > 0 ? $max_price : ''; ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Delivery Time Filter -->
                    <div class="filter-section">
                        <h3 class="filter-title">Delivery Time</h3>
                        <div class="filter-group">
                            <select name="delivery_time" class="filter-input">
                                <option value="">Any Time</option>
                                <option value="1" <?php echo $delivery_time == 1 ? 'selected' : ''; ?>>1 Day</option>
                                <option value="3" <?php echo $delivery_time == 3 ? 'selected' : ''; ?>>Up to 3 Days</option>
                                <option value="7" <?php echo $delivery_time == 7 ? 'selected' : ''; ?>>Up to 1 Week</option>
                                <option value="14" <?php echo $delivery_time == 14 ? 'selected' : ''; ?>>Up to 2 Weeks</option>
                            </select>
                        </div>
                    </div>

                    <!-- Rating Filter -->
                    <div class="filter-section">
                        <h3 class="filter-title">Seller Rating</h3>
                        <div class="rating-filter">
                            <label class="rating-option">
                                <input type="radio" name="rating" value="" <?php echo $rating == 0 ? 'checked' : ''; ?>>
                                <span>Any Rating</span>
                            </label>
                            <label class="rating-option">
                                <input type="radio" name="rating" value="4" <?php echo $rating == 4 ? 'checked' : ''; ?>>
                                <span class="stars">★★★★☆</span>
                                <span>4+ Stars</span>
                            </label>
                            <label class="rating-option">
                                <input type="radio" name="rating" value="4.5" <?php echo $rating == 4.5 ? 'checked' : ''; ?>>
                                <span class="stars">★★★★★</span>
                                <span>4.5+ Stars</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="apply-filters">Apply Filters</button>
                    <button type="button" class="clear-filters" onclick="clearFilters()">Clear All</button>
                </form>
            </div>

            <!-- Results Section -->
            <div class="results-section">
                <div class="results-header">
                    <div class="results-info">
                        <h2>
                            <?php if (!empty($query)): ?>
                                Search Results for "<?php echo htmlspecialchars($query); ?>"
                            <?php else: ?>
                                Browse All Services
                            <?php endif; ?>
                        </h2>
                        <div class="results-count"><?php echo $totalResults; ?> services found</div>
                    </div>
                    
                    <div class="sort-options">
                        <label>Sort by:</label>
                        <select class="sort-select" onchange="sortResults(this.value)">
                            <option value="relevance" <?php echo $sort_by == 'relevance' ? 'selected' : ''; ?>>Relevance</option>
                            <option value="popular" <?php echo $sort_by == 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                            <option value="rating" <?php echo $sort_by == 'rating' ? 'selected' : ''; ?>>Best Rating</option>
                            <option value="price_low" <?php echo $sort_by == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo $sort_by == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                            <option value="delivery" <?php echo $sort_by == 'delivery' ? 'selected' : ''; ?>>Fastest Delivery</option>
                        </select>
                    </div>
                </div>

                <!-- Active Filters -->
                <?php if (!empty($query) || $category_id || $min_price || $max_price || $delivery_time || $rating): ?>
                <div class="active-filters">
                    <?php if (!empty($query)): ?>
                        <span class="filter-tag" onclick="removeFilter('q')">
                            "<?php echo htmlspecialchars($query); ?>" ×
                        </span>
                    <?php endif; ?>
                    <?php if ($category_id): ?>
                        <span class="filter-tag" onclick="removeFilter('category')">
                            Category Filter ×
                        </span>
                    <?php endif; ?>
                    <?php if ($min_price || $max_price): ?>
                        <span class="filter-tag" onclick="removeFilter('price')">
                            Price Range ×
                        </span>
                    <?php endif; ?>
                    <?php if ($delivery_time): ?>
                        <span class="filter-tag" onclick="removeFilter('delivery_time')">
                            Delivery Time ×
                        </span>
                    <?php endif; ?>
                    <?php if ($rating): ?>
                        <span class="filter-tag" onclick="removeFilter('rating')">
                            Rating Filter ×
                        </span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Results Grid -->
                <?php if (empty($searchResults)): ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <h3>No services found</h3>
                    <p>Try adjusting your search criteria or browse our categories</p>
                </div>
                <?php else: ?>
                <div class="results-grid">
                    <?php foreach ($searchResults as $gig): ?>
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
    </div>

    <script>
        function sortResults(sortBy) {
            const url = new URL(window.location);
            url.searchParams.set('sort', sortBy);
            window.location.href = url.toString();
        }

        function clearFilters() {
            const url = new URL(window.location);
            const query = url.searchParams.get('q');
            
            // Clear all parameters except query
            url.search = '';
            if (query) {
                url.searchParams.set('q', query);
            }
            
            window.location.href = url.toString();
        }

        function removeFilter(filterType) {
            const url = new URL(window.location);
            
            switch(filterType) {
                case 'q':
                    url.searchParams.delete('q');
                    break;
                case 'category':
                    url.searchParams.delete('category');
                    break;
                case 'price':
                    url.searchParams.delete('min_price');
                    url.searchParams.delete('max_price');
                    break;
                case 'delivery_time':
                    url.searchParams.delete('delivery_time');
                    break;
                case 'rating':
                    url.searchParams.delete('rating');
                    break;
            }
            
            window.location.href = url.toString();
        }

        // Auto-submit form when filters change
        document.querySelectorAll('.filter-input, input[name="rating"]').forEach(element => {
            element.addEventListener('change', function() {
                // Add small delay to allow for multiple quick changes
                clearTimeout(window.filterTimeout);
                window.filterTimeout = setTimeout(() => {
                    document.getElementById('filtersForm').submit();
                }, 500);
            });
        });

        // Highlight search terms in results
        const searchQuery = '<?php echo addslashes($query); ?>';
        if (searchQuery) {
            document.querySelectorAll('.gig-title').forEach(title => {
                const regex = new RegExp(`(${searchQuery})`, 'gi');
                title.innerHTML = title.innerHTML.replace(regex, '<mark style="background: #fff3cd; padding: 2px;">$1</mark>');
            });
        }
    </script>
</body>
</html>
