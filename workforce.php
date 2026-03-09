<?php
session_start();
include 'includes/db.php';
include 'config/config.php';
include 'utils/helpers.php';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 8;
$offset = ($page - 1) * $limit;

// Filters
$profession = isset($_GET['profession']) ? $_GET['profession'] : '';
$verified = isset($_GET['verified']) ? $_GET['verified'] : '';

// Build query
$sql = "SELECT * FROM workers WHERE 1=1";
$count_sql = "SELECT COUNT(*) FROM workers WHERE 1=1";
$params = [];

if(!empty($profession)) {
    $sql .= " AND profession LIKE ?";
    $count_sql .= " AND profession LIKE ?";
    $params[] = "%$profession%";
}

if($verified === 'verified') {
    $sql .= " AND verified = 1";
    $count_sql .= " AND verified = 1";
} elseif($verified === 'unverified') {
    $sql .= " AND verified = 0";
    $count_sql .= " AND verified = 0";
}

$sql .= " ORDER BY verified DESC, created_at DESC";

// Get total count
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_workers = $stmt->fetchColumn();

// Get workers for current page - FIXED: Use intval for LIMIT and OFFSET
$sql .= " LIMIT " . intval($limit) . " OFFSET " . intval($offset);

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$workers = $stmt->fetchAll();

$total_pages = ceil($total_workers / $limit);

// Get unique professions for filter
$professions = $pdo->query("SELECT DISTINCT profession FROM workers WHERE profession IS NOT NULL ORDER BY profession")->fetchAll(PDO::FETCH_COLUMN);

// Page metadata
$page_title = "Workforce - " . SITE_NAME;
$page_description = "Meet our team of verified professionals including electricians, plumbers, technicians, and skilled workers ready to serve you.";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
    
    <style>
        /* Workforce Page Specific Styles */
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 80px 0 40px;
            text-align: center;
        }

        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .page-header p {
            font-size: 1.1rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Filter Section */
        .filter-section {
            background: white;
            padding: 30px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .filter-container {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
        }

        .filter-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-select {
            padding: 10px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.95rem;
            min-width: 200px;
            background: white;
        }

        .filter-select:focus {
            outline: none;
            border-color: #667eea;
        }

        .filter-btn {
            padding: 10px 25px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .filter-btn:hover {
            background: #5a67d8;
        }

        .clear-btn {
            padding: 10px 25px;
            background: #e2e8f0;
            color: #64748b;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: all 0.3s;
        }

        .clear-btn:hover {
            background: #cbd5e0;
            color: #475569;
        }

        /* Workforce Section */
        .workforce-section {
            padding: 60px 0;
            background: #f8fafc;
            min-height: 500px;
        }

        .workforce-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .results-count {
            color: #64748b;
        }

        .results-count strong {
            color: #333;
        }

        .workforce-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .worker-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            text-align: center;
            position: relative;
        }

        .worker-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .worker-verified-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #10b981;
            color: white;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .worker-verified-badge i {
            font-size: 0.8rem;
        }

        .worker-avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 30px auto 15px;
        }

        .worker-avatar i {
            font-size: 4rem;
            color: white;
        }

        .worker-card h3 {
            font-size: 1.3rem;
            margin-bottom: 5px;
            color: #333;
            padding: 0 20px;
        }

        .worker-profession {
            color: #667eea;
            font-weight: 600;
            margin-bottom: 15px;
            font-size: 1rem;
        }

        .worker-details {
            padding: 0 20px 20px;
        }

        .worker-phone {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: #64748b;
            margin-bottom: 15px;
            font-size: 0.95rem;
        }

        .worker-phone i {
            color: #667eea;
        }

        .worker-bio {
            color: #64748b;
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 20px;
            max-height: 80px;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            line-clamp: 3;
            -webkit-box-orient: vertical;
        }

        .worker-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .btn-book {
            padding: 8px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .btn-book:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-contact {
            padding: 8px 20px;
            background: #f1f5f9;
            color: #64748b;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .btn-contact:hover {
            background: #e2e8f0;
            color: #475569;
        }

        /* No Results */
        .no-results {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 12px;
        }

        .no-results i {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 20px;
        }

        .no-results h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: #333;
        }

        .no-results p {
            color: #64748b;
            margin-bottom: 20px;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 40px;
            flex-wrap: wrap;
        }

        .page-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 40px;
            height: 40px;
            padding: 0 10px;
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }

        .page-link:hover,
        .page-link.active {
            background: #667eea;
            border-color: #667eea;
            color: white;
        }

        .page-link.disabled {
            opacity: 0.5;
            pointer-events: none;
            background: #f1f5f9;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2rem;
            }

            .filter-container {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-group {
                flex-direction: column;
            }

            .filter-select {
                width: 100%;
            }

            .filter-btn, .clear-btn {
                width: 100%;
                text-align: center;
            }

            .workforce-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .workforce-grid {
                grid-template-columns: 1fr;
            }

            .worker-actions {
                flex-direction: column;
            }

            .btn-book, .btn-contact {
                width: 100%;
                justify-content: center;
            }

            .pagination {
                gap: 3px;
            }

            .page-link {
                min-width: 35px;
                height: 35px;
                font-size: 0.9rem;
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
                    <span class="logo-text"><?php echo SITE_NAME; ?></span>
                </a>
                
                <ul class="nav-menu">
                    <li><a href="index.php" class="nav-link">Home</a></li>
                    <li><a href="services.php" class="nav-link">Services</a></li>
                    <li><a href="products.php" class="nav-link">Products</a></li>
                    <li><a href="workforce.php" class="nav-link active">Workforce</a></li>
                    <li><a href="about.php" class="nav-link">About</a></li>
                    <li><a href="contact.php" class="nav-link">Contact</a></li>
                </ul>
                
                <div class="nav-buttons">
                    <a href="booking.php" class="btn btn-primary">Book Service</a>
                    <button class="menu-toggle" id="menuToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile Menu -->
    <div class="mobile-menu" id="mobileMenu">
        <div class="container">
            <ul class="mobile-nav-menu">
                <li><a href="index.php" class="mobile-nav-link">Home</a></li>
                <li><a href="services.php" class="mobile-nav-link">Services</a></li>
                <li><a href="products.php" class="mobile-nav-link">Products</a></li>
                <li><a href="workforce.php" class="mobile-nav-link">Workforce</a></li>
                <li><a href="about.php" class="mobile-nav-link">About</a></li>
                <li><a href="contact.php" class="mobile-nav-link">Contact</a></li>
                <li><a href="faq.php" class="mobile-nav-link">FAQ</a></li>
                <li><a href="booking.php" class="btn btn-primary btn-block">Book Service</a></li>
            </ul>
        </div>
    </div>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1 data-aos="fade-up">Our Workforce</h1>
            <p data-aos="fade-up" data-aos-delay="100">Meet our team of verified professionals ready to serve you</p>
        </div>
    </section>

    <!-- Filter Section -->
    <section class="filter-section">
        <div class="container">
            <form method="GET" class="filter-container">
                <div class="filter-group">
                    <select name="profession" class="filter-select">
                        <option value="">All Professions</option>
                        <?php foreach($professions as $prof): ?>
                            <option value="<?php echo htmlspecialchars($prof); ?>" <?php echo $profession == $prof ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($prof); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="verified" class="filter-select">
                        <option value="">All Status</option>
                        <option value="verified" <?php echo $verified == 'verified' ? 'selected' : ''; ?>>Verified Only</option>
                        <option value="unverified" <?php echo $verified == 'unverified' ? 'selected' : ''; ?>>Unverified</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <a href="workforce.php" class="clear-btn">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </section>

    <!-- Workforce Section -->
    <section class="workforce-section">
        <div class="container">
            <div class="workforce-header">
                <div class="results-count">
                    Showing <strong><?php echo count($workers); ?></strong> of <strong><?php echo $total_workers; ?></strong> professionals
                </div>
            </div>

            <?php if(empty($workers)): ?>
                <div class="no-results" data-aos="fade-up">
                    <i class="fas fa-users"></i>
                    <h3>No Professionals Found</h3>
                    <p>We couldn't find any professionals matching your criteria. Try adjusting your filters.</p>
                    <a href="workforce.php" class="btn btn-primary">Clear Filters</a>
                </div>
            <?php else: ?>
                <div class="workforce-grid">
                    <?php foreach($workers as $worker): ?>
                    <div class="worker-card" data-aos="fade-up">
                        <?php if($worker['verified']): ?>
                            <div class="worker-verified-badge">
                                <i class="fas fa-check-circle"></i> Verified
                            </div>
                        <?php endif; ?>
                        
                        <div class="worker-avatar">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        
                        <h3><?php echo htmlspecialchars($worker['full_name']); ?></h3>
                        <p class="worker-profession"><?php echo htmlspecialchars($worker['profession']); ?></p>
                        
                        <div class="worker-details">
                            <div class="worker-phone">
                                <i class="fas fa-phone"></i>
                                <a href="tel:<?php echo htmlspecialchars($worker['phone']); ?>">
                                    <?php echo htmlspecialchars($worker['phone']); ?>
                                </a>
                            </div>
                            
                            <?php if(!empty($worker['bio'])): ?>
                                <div class="worker-bio">
                                    <?php echo htmlspecialchars($worker['bio']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="worker-actions">
                                <a href="booking.php?worker=<?php echo $worker['id']; ?>" class="btn-book">
                                    <i class="fas fa-calendar-check"></i> Book Now
                                </a>
                                <a href="tel:<?php echo htmlspecialchars($worker['phone']); ?>" class="btn-contact">
                                    <i class="fas fa-phone"></i> Contact
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php
                    // Build query string for pagination links
                    $query_params = $_GET;
                    unset($query_params['page']);
                    $query_string = http_build_query($query_params);
                    $base_url = '?' . ($query_string ? $query_string . '&' : '');
                    ?>
                    
                    <a href="<?php echo $base_url; ?>page=<?php echo $page - 1; ?>" 
                       class="page-link <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    
                    <?php 
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    
                    for($i = $start; $i <= $end; $i++): 
                    ?>
                        <a href="<?php echo $base_url; ?>page=<?php echo $i; ?>" 
                           class="page-link <?php echo $page == $i ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <a href="<?php echo $base_url; ?>page=<?php echo $page + 1; ?>" 
                       class="page-link <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section" style="padding: 60px 0; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-align: center;">
        <div class="container">
            <h2 style="font-size: 2rem; margin-bottom: 20px;">Need a Professional?</h2>
            <p style="font-size: 1.1rem; margin-bottom: 30px; max-width: 600px; margin-left: auto; margin-right: auto; opacity: 0.9;">
                Book our verified professionals for your next project. Fast, reliable, and quality guaranteed.
            </p>
            <a href="booking.php" class="btn btn-primary btn-large" style="background: white; color: #667eea;">
                <i class="fas fa-calendar-check"></i>
                Book a Professional
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-about">
                    <h3><?php echo SITE_NAME; ?></h3>
                    <p>Your complete technology partner providing innovative solutions since 2015.</p>
                    <div class="social-links">
                        <a href="<?php echo defined('FACEBOOK_URL') ? FACEBOOK_URL : '#'; ?>" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="<?php echo defined('TWITTER_URL') ? TWITTER_URL : '#'; ?>" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="<?php echo defined('LINKEDIN_URL') ? LINKEDIN_URL : '#'; ?>" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                        <a href="<?php echo defined('INSTAGRAM_URL') ? INSTAGRAM_URL : '#'; ?>" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
                
                <div class="footer-links">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="services.php">Services</a></li>
                        <li><a href="products.php">Products</a></li>
                        <li><a href="workforce.php">Workforce</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-links">
                    <h4>Our Services</h4>
                    <ul>
                        <li><a href="services.php#technology-sales">Technology Sales</a></li>
                        <li><a href="services.php#repairs">Repairs & Maintenance</a></li>
                        <li><a href="services.php#security">Security Systems</a></li>
                        <li><a href="services.php#workforce">Workforce Solutions</a></li>
                    </ul>
                </div>
                
                <div class="footer-links">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="faq.php">FAQ</a></li>
                        <li><a href="privacy-policy.php">Privacy Policy</a></li>
                        <li><a href="terms.php">Terms & Conditions</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved. | <a href="sitemap.xml">Sitemap</a></p>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <a href="#" class="back-to-top" id="backToTop">
        <i class="fas fa-arrow-up"></i>
    </a>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="js/main.js"></script>
    
    <script>
        AOS.init({
            duration: 1000,
            once: true
        });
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