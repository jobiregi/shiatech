<?php
session_start();
include 'includes/db.php';
include 'config/config.php';
include 'utils/helpers.php';

// Get search query
$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * ITEMS_PER_PAGE;

$results = [];
$total_results = 0;
$categories = [];

// Fetch all categories for filter
try {
    $stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL ORDER BY category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch(PDOException $e) {
    // Silently fail
}

// Perform search if query exists
if (!empty($query)) {
    try {
        $search_query = "%$query%";
        $sql = "SELECT * FROM products WHERE (name LIKE ? OR description LIKE ? OR category LIKE ?)";
        $params = [$search_query, $search_query, $search_query];
        
        if (!empty($category)) {
            $sql .= " AND category = ?";
            $params[] = $category;
        }
        
        // Get total count
        $count_sql = str_replace("SELECT *", "SELECT COUNT(*)", $sql);
        $stmt = $pdo->prepare($count_sql);
        $stmt->execute($params);
        $total_results = $stmt->fetchColumn();
        
        // Get paginated results
        $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = ITEMS_PER_PAGE;
        $params[] = $offset;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
        
    } catch(PDOException $e) {
        $error = "Search failed: " . $e->getMessage();
    }
}

$total_pages = ceil($total_results / ITEMS_PER_PAGE);
$page_title = empty($query) ? 'Search Products' : "Search results for \"$query\"";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Shiatech</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
    
    <style>
        .search-section {
            padding: 100px 0 60px;
            background: #f8fafc;
            min-height: 60vh;
        }
        
        .search-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .search-header h1 {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
        
        .search-box {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .search-form {
            display: flex;
            gap: 10px;
        }
        
        .search-input {
            flex: 1;
            padding: 15px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1.1rem;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #4361ee;
        }
        
        .search-button {
            padding: 15px 30px;
            background: linear-gradient(135deg, #4361ee, #7209b7);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .search-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
        }
        
        .search-filters {
            display: flex;
            gap: 20px;
            margin: 30px 0;
            flex-wrap: wrap;
        }
        
        .filter-select {
            padding: 10px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            min-width: 200px;
        }
        
        .results-info {
            margin-bottom: 30px;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .no-results {
            text-align: center;
            padding: 50px;
            background: white;
            border-radius: 10px;
        }
        
        .no-results i {
            font-size: 5rem;
            color: #cbd5e1;
            margin-bottom: 20px;
        }
        
        .no-results h3 {
            font-size: 1.8rem;
            margin-bottom: 10px;
            color: #1e293b;
        }
        
        .no-results p {
            color: #64748b;
            margin-bottom: 30px;
        }
        
        .pagination {
            margin-top: 40px;
        }
        
        @media (max-width: 768px) {
            .search-header h1 {
                font-size: 2rem;
            }
            
            .search-form {
                flex-direction: column;
            }
            
            .search-filters {
                flex-direction: column;
            }
            
            .filter-select {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="nav-container">
                <a href="index.php" class="logo">
                    <span class="logo-text">Shiatech</span>
                </a>
                
                <ul class="nav-menu">
                    <li><a href="index.php#home" class="nav-link">Home</a></li>
                    <li><a href="index.php#services" class="nav-link">Services</a></li>
                    <li><a href="index.php#products" class="nav-link active">Products</a></li>
                    <li><a href="index.php#workforce" class="nav-link">Workforce</a></li>
                    <li><a href="index.php#about" class="nav-link">About</a></li>
                    <li><a href="index.php#contact" class="nav-link">Contact</a></li>
                </ul>
                
                <div class="nav-buttons">
                    <a href="index.php#booking" class="btn btn-primary">Book Service</a>
                    <button class="menu-toggle" id="menuToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Search Section -->
    <section class="search-section">
        <div class="container">
            <div class="search-header">
                <h1>Search <span class="text-gradient">Products</span></h1>
                <p>Find the technology products you need</p>
            </div>
            
            <div class="search-box">
                <form class="search-form" method="GET" action="search.php">
                    <input type="text" 
                           name="q" 
                           class="search-input" 
                           placeholder="Search products..." 
                           value="<?php echo htmlspecialchars($query); ?>"
                           autofocus>
                    <button type="submit" class="search-button">
                        <i class="fas fa-search"></i>
                        Search
                    </button>
                </form>
            </div>
            
            <?php if(!empty($query)): ?>
                <div class="search-filters">
                    <select class="filter-select" onchange="filterCategory(this.value)">
                        <option value="">All Categories</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>" 
                                    <?php echo $category == $cat ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="results-info">
                    <strong><?php echo $total_results; ?></strong> results found for "<?php echo htmlspecialchars($query); ?>"
                    <?php if(!empty($category)): ?>
                        in category "<?php echo htmlspecialchars($category); ?>"
                    <?php endif; ?>
                </div>
                
                <?php if(empty($results)): ?>
                    <div class="no-results">
                        <i class="fas fa-search"></i>
                        <h3>No products found</h3>
                        <p>Try different keywords or browse our categories</p>
                        <a href="index.php#products" class="btn btn-primary">Browse All Products</a>
                    </div>
                <?php else: ?>
                    <div class="products-grid">
                        <?php foreach($results as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php if($product['image'] && file_exists('uploads/' . $product['image'])): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <?php else: ?>
                                    <div class="product-image-placeholder">
                                        <i class="fas fa-image"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="product-info">
                                <span class="product-category"><?php echo htmlspecialchars($product['category']); ?></span>
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                <div class="product-price"><?php echo formatCurrency($product['price']); ?></div>
                                <div class="product-stock">
                                    <?php if($product['stock'] > 10): ?>
                                        <span class="badge badge-success">In Stock</span>
                                    <?php elseif($product['stock'] > 0): ?>
                                        <span class="badge badge-warning">Low Stock</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Out of Stock</span>
                                    <?php endif; ?>
                                </div>
                                <a href="product-details.php?id=<?php echo $product['id']; ?>" 
                                   class="btn btn-outline btn-sm">View Details</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php echo getPaginationLinks($page, $total_pages, "search.php?q=" . urlencode($query) . (!empty($category) ? "&category=" . urlencode($category) : "")); ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-about">
                    <h3>Shiatech</h3>
                    <p>Your complete technology partner providing innovative solutions since 2015.</p>
                    <div class="social-links">
                        <a href="<?php echo FACEBOOK_URL; ?>"><i class="fab fa-facebook-f"></i></a>
                        <a href="<?php echo TWITTER_URL; ?>"><i class="fab fa-twitter"></i></a>
                        <a href="<?php echo LINKEDIN_URL; ?>"><i class="fab fa-linkedin-in"></i></a>
                        <a href="<?php echo INSTAGRAM_URL; ?>"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
                
                <div class="footer-links">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php#home">Home</a></li>
                        <li><a href="index.php#services">Services</a></li>
                        <li><a href="index.php#products">Products</a></li>
                        <li><a href="index.php#workforce">Workforce</a></li>
                        <li><a href="index.php#about">About Us</a></li>
                        <li><a href="index.php#contact">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-links">
                    <h4>Contact Info</h4>
                    <ul>
                        <li><i class="fas fa-phone"></i> <?php echo SITE_PHONE; ?></li>
                        <li><i class="fas fa-envelope"></i> <?php echo SITE_EMAIL; ?></li>
                        <li><i class="fas fa-map-marker-alt"></i> <?php echo SITE_ADDRESS; ?></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Shiatech. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="js/main.js"></script>
    
    <script>
        function filterCategory(category) {
            const url = new URL(window.location.href);
            url.searchParams.set('category', category);
            url.searchParams.set('page', 1);
            window.location.href = url.toString();
        }
    </script>
    <!-- WhatsApp Floating Button -->
<a href="https://wa.me/<?php echo SITE_WHATSAPP; ?>?text=Hello%20Shiatech%2C%20I%20need%20assistance%20with..." 
   class="whatsapp-float" 
   target="_blank"
   title="Chat with us on WhatsApp">
    <i class="fab fa-whatsapp"></i>
</a>

<!-- Social Share Buttons (add where needed) -->
<div class="social-share-buttons">
    <a href="#" onclick="shareOnFacebook('<?php echo SITE_URL; ?>', '<?php echo SITE_NAME; ?>')" 
       class="social-share-btn facebook" title="Share on Facebook">
        <i class="fab fa-facebook-f"></i>
    </a>
    <a href="#" onclick="shareOnTwitter('<?php echo SITE_URL; ?>', 'Check out <?php echo SITE_NAME; ?>')" 
       class="social-share-btn twitter" title="Share on Twitter">
        <i class="fab fa-twitter"></i>
    </a>
    <a href="#" onclick="shareOnLinkedIn('<?php echo SITE_URL; ?>', '<?php echo SITE_NAME; ?>')" 
       class="social-share-btn linkedin" title="Share on LinkedIn">
        <i class="fab fa-linkedin-in"></i>
    </a>
    <a href="#" onclick="shareOnWhatsApp('Check out <?php echo SITE_NAME; ?>', '<?php echo SITE_URL; ?>')" 
       class="social-share-btn whatsapp" title="Share on WhatsApp">
        <i class="fab fa-whatsapp"></i>
    </a>
</div>
</body>
</html>