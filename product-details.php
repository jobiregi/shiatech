<?php
session_start();
include 'includes/db.php';
include 'config/config.php';
include 'utils/helpers.php';

// Get product ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id === 0) {
    header("Location: index.php");
    exit;
}

// Fetch product details
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: 404.php");
    exit;
}

// Fetch related products
$stmt = $pdo->prepare("SELECT * FROM products WHERE category = ? AND id != ? AND stock > 0 LIMIT 4");
$stmt->execute([$product['category'], $id]);
$related_products = $stmt->fetchAll();

// Page title
$page_title = $product['name'] . ' - Shiatech';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars(substr($product['description'], 0, 160)); ?>">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
    
    <style>
        /* Product Details Page Specific Styles */
        .product-details {
            padding: 100px 0 60px;
            background: #f8fafc;
        }
        
        .product-details-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .product-gallery {
            position: relative;
        }
        
        .main-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 15px;
            background: #f1f5f9;
        }
        
        .product-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 8px 16px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .badge-new {
            background: #10b981;
            color: white;
        }
        
        .badge-sale {
            background: #ef4444;
            color: white;
        }
        
        .product-title {
            font-size: 2.5rem;
            margin-bottom: 20px;
            color: #1e293b;
        }
        
        .product-meta {
            display: flex;
            gap: 30px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .product-category {
            color: #4361ee;
            font-weight: 600;
        }
        
        .product-sku {
            color: #64748b;
        }
        
        .product-price {
            margin-bottom: 20px;
        }
        
        .current-price {
            font-size: 2.5rem;
            font-weight: 700;
            color: #4361ee;
        }
        
        .product-stock {
            margin-bottom: 30px;
        }
        
        .stock-status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 50px;
            font-weight: 500;
        }
        
        .stock-in {
            background: #d4edda;
            color: #155724;
        }
        
        .stock-low {
            background: #fff3cd;
            color: #856404;
        }
        
        .stock-out {
            background: #f8d7da;
            color: #721c24;
        }
        
        .product-description {
            margin-bottom: 30px;
        }
        
        .product-description h3 {
            font-size: 1.3rem;
            margin-bottom: 15px;
            color: #1e293b;
        }
        
        .product-description p {
            color: #64748b;
            line-height: 1.8;
        }
        
        .product-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .quantity-btn {
            width: 40px;
            height: 50px;
            background: #f8fafc;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .quantity-btn:hover {
            background: #e2e8f0;
        }
        
        .quantity-input {
            width: 60px;
            height: 50px;
            border: none;
            text-align: center;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .related-products {
            margin-top: 60px;
        }
        
        .related-products h2 {
            text-align: center;
            margin-bottom: 40px;
            font-size: 2rem;
        }
        
        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
        }
        
        @media (max-width: 768px) {
            .product-details-container {
                grid-template-columns: 1fr;
            }
            
            .product-title {
                font-size: 2rem;
            }
            
            .product-actions {
                flex-direction: column;
            }
            
            .quantity-selector {
                width: 100%;
            }
            
            .quantity-btn {
                flex: 1;
            }
            
            .quantity-input {
                flex: 2;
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

    <!-- Product Details -->
    <section class="product-details">
        <div class="container">
            <div class="product-details-container">
                <!-- Product Image -->
                <div class="product-gallery">
                    <?php if($product['image'] && file_exists('uploads/' . $product['image'])): ?>
                        <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                             class="main-image">
                    <?php else: ?>
                        <div class="main-image" style="display: flex; align-items: center; justify-content: center; background: #f1f5f9;">
                            <i class="fas fa-image" style="font-size: 5rem; color: #cbd5e1;"></i>
                        </div>
                    <?php endif; ?>
                    
                    <?php if($product['stock'] <= 5 && $product['stock'] > 0): ?>
                        <span class="product-badge badge-sale">Limited Stock</span>
                    <?php elseif($product['stock'] == 0): ?>
                        <span class="product-badge badge-sale">Out of Stock</span>
                    <?php endif; ?>
                </div>
                
                <!-- Product Info -->
                <div class="product-info">
                    <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                    
                    <div class="product-meta">
                        <span class="product-category"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($product['category']); ?></span>
                        <span class="product-sku"><i class="fas fa-barcode"></i> SKU: PRD-<?php echo str_pad($product['id'], 5, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    
                    <div class="product-price">
                        <span class="current-price"><?php echo formatCurrency($product['price']); ?></span>
                    </div>
                    
                    <div class="product-stock">
                        <?php if($product['stock'] > 10): ?>
                            <span class="stock-status stock-in">
                                <i class="fas fa-check-circle"></i> In Stock (<?php echo $product['stock']; ?> units)
                            </span>
                        <?php elseif($product['stock'] > 0): ?>
                            <span class="stock-status stock-low">
                                <i class="fas fa-exclamation-circle"></i> Only <?php echo $product['stock']; ?> left in stock
                            </span>
                        <?php else: ?>
                            <span class="stock-status stock-out">
                                <i class="fas fa-times-circle"></i> Out of Stock
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-description">
                        <h3>Product Description</h3>
                        <p><?php echo nl2br(htmlspecialchars($product['description'] ?: 'No description available.')); ?></p>
                    </div>
                    
                    <?php if($product['stock'] > 0): ?>
                    <div class="product-actions">
                        <div class="quantity-selector">
                            <button class="quantity-btn" onclick="decreaseQuantity()">-</button>
                            <input type="number" class="quantity-input" id="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>">
                            <button class="quantity-btn" onclick="increaseQuantity()">+</button>
                        </div>
                        <a href="#contact" class="btn btn-primary btn-large">
                            <i class="fas fa-shopping-cart"></i>
                            Inquire Now
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Related Products -->
            <?php if(!empty($related_products)): ?>
            <div class="related-products">
                <h2>Related <span class="text-gradient">Products</span></h2>
                
                <div class="related-grid">
                    <?php foreach($related_products as $related): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <?php if($related['image'] && file_exists('uploads/' . $related['image'])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($related['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($related['name']); ?>">
                            <?php else: ?>
                                <div class="product-image-placeholder">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <span class="product-category"><?php echo htmlspecialchars($related['category']); ?></span>
                            <h3><?php echo htmlspecialchars($related['name']); ?></h3>
                            <div class="product-price"><?php echo formatCurrency($related['price']); ?></div>
                            <a href="product-details.php?id=<?php echo $related['id']; ?>" class="btn btn-outline btn-sm">View Details</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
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
        function increaseQuantity() {
            const input = document.getElementById('quantity');
            const max = parseInt(input.max);
            const current = parseInt(input.value);
            if (current < max) {
                input.value = current + 1;
            }
        }
        
        function decreaseQuantity() {
            const input = document.getElementById('quantity');
            const current = parseInt(input.value);
            if (current > 1) {
                input.value = current - 1;
            }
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