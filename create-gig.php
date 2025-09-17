<?php
require_once 'db.php';

// Check if user is logged in and is a seller
if (!isLoggedIn()) {
    redirectTo('login.php');
}

$currentUser = getCurrentUser();
if (!$currentUser['is_seller']) {
    showAlert('You need to be a seller to create gigs', 'error');
    redirectTo('index.php');
}

// Get categories and subcategories
$categoriesQuery = "SELECT * FROM categories ORDER BY name";
$categories = $database->getMultiple($categoriesQuery);

$subcategoriesQuery = "SELECT * FROM subcategories ORDER BY category_id, name";
$subcategories = $database->getMultiple($subcategoriesQuery);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $database->sanitize($_POST['title']);
    $description = $database->sanitize($_POST['description']);
    $short_description = $database->sanitize($_POST['short_description']);
    $category_id = (int)$_POST['category_id'];
    $subcategory_id = !empty($_POST['subcategory_id']) ? (int)$_POST['subcategory_id'] : null;
    $price = (float)$_POST['price'];
    $delivery_time = (int)$_POST['delivery_time'];
    $revisions = (int)$_POST['revisions'];
    $requirements = $database->sanitize($_POST['requirements']);
    
    // Validation
    $errors = [];
    
    if (empty($title) || empty($description) || empty($short_description)) {
        $errors[] = 'Please fill in all required fields';
    }
    
    if ($price <= 0) {
        $errors[] = 'Price must be greater than 0';
    }
    
    if ($delivery_time <= 0) {
        $errors[] = 'Delivery time must be greater than 0';
    }
    
    // Handle file uploads
    $image1 = $image2 = $image3 = null;
    
    if (!empty($_FILES['image1']['name'])) {
        $image1 = $database->uploadFile($_FILES['image1'], 'uploads/gigs/');
    }
    if (!empty($_FILES['image2']['name'])) {
        $image2 = $database->uploadFile($_FILES['image2'], 'uploads/gigs/');
    }
    if (!empty($_FILES['image3']['name'])) {
        $image3 = $database->uploadFile($_FILES['image3'], 'uploads/gigs/');
    }
    
    if (empty($errors)) {
        $insertQuery = "INSERT INTO gigs (seller_id, category_id, subcategory_id, title, description, short_description, price, delivery_time, revisions, requirements, image1, image2, image3) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $gigId = $database->insert($insertQuery, [
            $currentUser['id'], $category_id, $subcategory_id, $title, $description, 
            $short_description, $price, $delivery_time, $revisions, $requirements,
            $image1, $image2, $image3
        ]);
        
        if ($gigId) {
            showAlert('Gig created successfully!', 'success');
            echo "<script>setTimeout(() => window.location.href = 'gig-details.php?id=$gigId', 1500);</script>";
        } else {
            showAlert('Error creating gig. Please try again.', 'error');
        }
    } else {
        foreach ($errors as $error) {
            showAlert($error, 'error');
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Gig - Fiverr Clone</title>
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
            max-width: 800px;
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

        .form-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .form-section {
            margin-bottom: 40px;
        }

        .section-title {
            font-size: 1.3rem;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #1dbf73;
            display: inline-block;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-row {
            display: flex;
            gap: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #fff;
        }

        .form-control:focus {
            outline: none;
            border-color: #1dbf73;
            box-shadow: 0 0 0 3px rgba(29, 191, 115, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }

        select.form-control {
            cursor: pointer;
        }

        .file-upload {
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .file-upload input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .file-upload-label {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            border: 2px dashed #1dbf73;
            border-radius: 12px;
            background: #f8fff9;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }

        .file-upload-label:hover {
            background: #f0fff0;
            border-color: #00b22d;
        }

        .file-upload-label i {
            font-size: 2rem;
            color: #1dbf73;
            margin-bottom: 10px;
        }

        .file-upload-text {
            color: #666;
            font-size: 0.9rem;
        }

        .images-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #1dbf73, #00b22d);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(29, 191, 115, 0.3);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            margin-right: 15px;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-1px);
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

        .pricing-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid #1dbf73;
        }

        .pricing-info h4 {
            color: #1dbf73;
            margin-bottom: 10px;
        }

        .pricing-info p {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .form-container {
                padding: 25px;
                margin: 10px;
            }
            
            .images-grid {
                grid-template-columns: 1fr;
            }
        }

        .char-counter {
            font-size: 0.8rem;
            color: #666;
            text-align: right;
            margin-top: 5px;
        }

        .progress-bar {
            width: 100%;
            height: 6px;
            background: #e1e5e9;
            border-radius: 3px;
            margin-bottom: 30px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #1dbf73, #00b22d);
            width: 33%;
            transition: width 0.3s ease;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="index.php" class="logo">Fiverr</a>
            <div class="nav-actions">
                <a href="dashboard.php">Dashboard</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="page-header">
            <h1>Create a New Gig</h1>
            <p>Share your skills with millions of customers</p>
        </div>

        <div class="progress-bar">
            <div class="progress-fill"></div>
        </div>

        <?php displayAlert(); ?>

        <div class="form-container">
            <form method="POST" action="" enctype="multipart/form-data" id="gigForm">
                <!-- Basic Information -->
                <div class="form-section">
                    <h3 class="section-title">Basic Information</h3>
                    
                    <div class="form-group">
                        <label for="title">Gig Title *</label>
                        <input type="text" id="title" name="title" class="form-control" 
                               placeholder="I will..." maxlength="80" required>
                        <div class="char-counter">
                            <span id="titleCounter">0</span>/80 characters
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="category_id">Category *</label>
                            <select id="category_id" name="category_id" class="form-control" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="subcategory_id">Subcategory</label>
                            <select id="subcategory_id" name="subcategory_id" class="form-control">
                                <option value="">Select Subcategory</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="short_description">Short Description *</label>
                        <textarea id="short_description" name="short_description" class="form-control" 
                                  placeholder="Briefly describe your service" maxlength="120" required></textarea>
                        <div class="char-counter">
                            <span id="shortDescCounter">0</span>/120 characters
                        </div>
                    </div>
                </div>

                <!-- Detailed Description -->
                <div class="form-section">
                    <h3 class="section-title">Service Description</h3>
                    
                    <div class="form-group">
                        <label for="description">Detailed Description *</label>
                        <textarea id="description" name="description" class="form-control" 
                                  placeholder="Describe your service in detail..." rows="8" required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="requirements">Requirements from Buyer</label>
                        <textarea id="requirements" name="requirements" class="form-control" 
                                  placeholder="What do you need from the buyer to get started?" rows="4"></textarea>
                    </div>
                </div>

                <!-- Pricing & Delivery -->
                <div class="form-section">
                    <h3 class="section-title">Pricing & Delivery</h3>
                    
                    <div class="pricing-info">
                        <h4>Pricing Guidelines</h4>
                        <p>• Set competitive prices based on your experience and market rates</p>
                        <p>• Consider the complexity and time required for your service</p>
                        <p>• You can always create package deals later</p>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="price">Starting Price ($) *</label>
                            <input type="number" id="price" name="price" class="form-control" 
                                   min="5" step="0.01" placeholder="25.00" required>
                        </div>
                        <div class="form-group">
                            <label for="delivery_time">Delivery Time (Days) *</label>
                            <select id="delivery_time" name="delivery_time" class="form-control" required>
                                <option value="">Select Delivery Time</option>
                                <option value="1">1 Day</option>
                                <option value="2">2 Days</option>
                                <option value="3">3 Days</option>
                                <option value="5">5 Days</option>
                                <option value="7">1 Week</option>
                                <option value="14">2 Weeks</option>
                                <option value="21">3 Weeks</option>
                                <option value="30">1 Month</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="revisions">Number of Revisions</label>
                            <select id="revisions" name="revisions" class="form-control">
                                <option value="0">No Revisions</option>
                                <option value="1">1 Revision</option>
                                <option value="2">2 Revisions</option>
                                <option value="3">3 Revisions</option>
                                <option value="5">5 Revisions</option>
                                <option value="999">Unlimited</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Gallery -->
                <div class="form-section">
                    <h3 class="section-title">Gig Gallery</h3>
                    <p style="color: #666; margin-bottom: 20px;">Upload images that showcase your work (JPG, PNG, max 5MB each)</p>
                    
                    <div class="images-grid">
                        <div class="form-group">
                            <label>Main Image</label>
                            <div class="file-upload">
                                <input type="file" name="image1" accept="image/*">
                                <div class="file-upload-label">
                                    <div>
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <div class="file-upload-text">
                                            <strong>Click to upload</strong><br>
                                            or drag and drop
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Additional Image 1</label>
                            <div class="file-upload">
                                <input type="file" name="image2" accept="image/*">
                                <div class="file-upload-label">
                                    <div>
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <div class="file-upload-text">
                                            <strong>Click to upload</strong><br>
                                            or drag and drop
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Additional Image 2</label>
                            <div class="file-upload">
                                <input type="file" name="image3" accept="image/*">
                                <div class="file-upload-label">
                                    <div>
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <div class="file-upload-text">
                                            <strong>Click to upload</strong><br>
                                            or drag and drop
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="form-section">
                    <a href="dashboard.php" class="btn-secondary">Cancel</a>
                    <button type="submit" class="btn-primary">Create Gig</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Character counters
        document.getElementById('title').addEventListener('input', function() {
            document.getElementById('titleCounter').textContent = this.value.length;
        });

        document.getElementById('short_description').addEventListener('input', function() {
            document.getElementById('shortDescCounter').textContent = this.value.length;
        });

        // Subcategory filtering
        const subcategoriesData = <?php echo json_encode($subcategories); ?>;
        
        document.getElementById('category_id').addEventListener('change', function() {
            const categoryId = this.value;
            const subcategorySelect = document.getElementById('subcategory_id');
            
            // Clear existing options
            subcategorySelect.innerHTML = '<option value="">Select Subcategory</option>';
            
            if (categoryId) {
                const filteredSubcategories = subcategoriesData.filter(sub => sub.category_id == categoryId);
                filteredSubcategories.forEach(sub => {
                    const option = document.createElement('option');
                    option.value = sub.id;
                    option.textContent = sub.name;
                    subcategorySelect.appendChild(option);
                });
            }
        });

        // File upload preview
        document.querySelectorAll('input[type="file"]').forEach(input => {
            input.addEventListener('change', function() {
                const label = this.nextElementSibling;
                if (this.files && this.files[0]) {
                    const fileName = this.files[0].name;
                    label.innerHTML = `
                        <div>
                            <i class="fas fa-check-circle" style="color: #1dbf73;"></i>
                            <div class="file-upload-text">
                                <strong>${fileName}</strong><br>
                                Click to change
                            </div>
                        </div>
                    `;
                }
            });
        });

        // Form validation
        document.getElementById('gigForm').addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const price = parseFloat(document.getElementById('price').value);
            
            if (title.length < 10) {
                e.preventDefault();
                alert('Title must be at least 10 characters long');
                return;
            }
            
            if (price < 5) {
                e.preventDefault();
                alert('Minimum price is $5');
                return;
            }
        });

        // Progress bar animation
        window.addEventListener('scroll', function() {
            const scrolled = window.pageYOffset;
            const rate = scrolled / (document.body.offsetHeight - window.innerHeight);
            const progress = Math.min(rate * 100, 100);
            document.querySelector('.progress-fill').style.width = progress + '%';
        });
    </script>
</body>
</html>
