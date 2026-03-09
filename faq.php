<?php
session_start();
include 'includes/db.php';
include 'config/config.php';
include 'utils/helpers.php';

// Fetch FAQs from database
$faqs = $pdo->query("SELECT * FROM faq WHERE status = 1 ORDER BY sort_order ASC, created_at DESC")->fetchAll();

// Group FAQs by category
$faq_categories = [];
foreach($faqs as $faq) {
    $category = $faq['category'] ?? 'General';
    if(!isset($faq_categories[$category])) {
        $faq_categories[$category] = [];
    }
    $faq_categories[$category][] = $faq;
}

// Page metadata
$page_title = "Frequently Asked Questions - Shiatech";
$page_description = "Find answers to commonly asked questions about our products, services, and policies.";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <meta name="description" content="<?php echo $page_description; ?>">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
    
    <style>
        /* FAQ Page Specific Styles */
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 100px 0 60px;
            text-align: center;
        }

        .page-header h1 {
            font-size: 3rem;
            margin-bottom: 20px;
        }

        .page-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 700px;
            margin: 0 auto;
        }

        /* Search Section */
        .search-section {
            padding: 40px 0;
            background: white;
            border-bottom: 1px solid #e2e8f0;
        }

        .search-container {
            max-width: 600px;
            margin: 0 auto;
            position: relative;
        }

        .search-container input {
            width: 100%;
            padding: 15px 20px 15px 50px;
            border: 2px solid #e2e8f0;
            border-radius: 50px;
            font-size: 1.1rem;
            transition: all 0.3s;
        }

        .search-container input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .search-container i {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            font-size: 1.2rem;
        }

        /* Category Tabs */
        .category-tabs {
            padding: 30px 0 0;
            background: white;
        }

        .tabs-container {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .tab-btn {
            padding: 10px 25px;
            border: 2px solid #e2e8f0;
            border-radius: 50px;
            background: white;
            color: #64748b;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }

        .tab-btn:hover {
            border-color: #667eea;
            color: #667eea;
        }

        .tab-btn.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: transparent;
        }

        /* FAQ Section */
        .faq-section {
            padding: 60px 0 80px;
            background: #f8fafc;
        }

        .faq-category {
            margin-bottom: 50px;
            display: none;
        }

        .faq-category.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .category-title {
            font-size: 2rem;
            margin-bottom: 30px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .category-title i {
            color: #667eea;
        }

        /* FAQ Items */
        .faq-list {
            max-width: 900px;
            margin: 0 auto;
        }

        .faq-item {
            background: white;
            border-radius: 10px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .faq-question {
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            transition: background 0.3s;
        }

        .faq-question:hover {
            background: #f8fafc;
        }

        .question-text {
            font-size: 1.1rem;
            font-weight: 600;
            color: #333;
            flex: 1;
            padding-right: 20px;
        }

        .question-icon {
            color: #667eea;
            transition: transform 0.3s;
        }

        .faq-item.active .question-icon {
            transform: rotate(180deg);
        }

        .faq-answer {
            padding: 0 25px;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s ease;
            background: #f8fafc;
            color: #64748b;
            line-height: 1.8;
        }

        .faq-item.active .faq-answer {
            padding: 20px 25px;
            max-height: 500px;
            border-top: 1px solid #e2e8f0;
        }

        /* No Results */
        .no-results {
            text-align: center;
            padding: 50px;
            background: white;
            border-radius: 10px;
            display: none;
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

        /* Still Have Questions */
        .contact-section {
            padding: 60px 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
        }

        .contact-section h2 {
            font-size: 2.2rem;
            margin-bottom: 20px;
        }

        .contact-section p {
            font-size: 1.1rem;
            margin-bottom: 30px;
            opacity: 0.9;
        }

        .contact-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .contact-buttons .btn {
            min-width: 200px;
        }

        .btn-white {
            background: white;
            color: #667eea;
        }

        .btn-white:hover {
            background: #f8fafc;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2.2rem;
            }

            .category-title {
                font-size: 1.8rem;
            }

            .faq-question {
                padding: 15px 20px;
            }

            .question-text {
                font-size: 1rem;
            }

            .contact-buttons {
                flex-direction: column;
                align-items: center;
            }

            .contact-buttons .btn {
                width: 100%;
                max-width: 300px;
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
                    <li><a href="index.php" class="nav-link">Home</a></li>
                    <li><a href="services.php" class="nav-link">Services</a></li>
                    <li><a href="index.php#products" class="nav-link">Products</a></li>
                    <li><a href="index.php#workforce" class="nav-link">Workforce</a></li>
                    <li><a href="about.php" class="nav-link">About</a></li>
                    <li><a href="contact.php" class="nav-link">Contact</a></li>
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

    <!-- Mobile Menu -->
    <div class="mobile-menu" id="mobileMenu">
        <div class="container">
            <ul class="mobile-nav-menu">
                <li><a href="index.php" class="mobile-nav-link">Home</a></li>
                <li><a href="services.php" class="mobile-nav-link">Services</a></li>
                <li><a href="index.php#products" class="mobile-nav-link">Products</a></li>
                <li><a href="index.php#workforce" class="mobile-nav-link">Workforce</a></li>
                <li><a href="about.php" class="mobile-nav-link">About</a></li>
                <li><a href="contact.php" class="mobile-nav-link">Contact</a></li>
                <li><a href="index.php#booking" class="btn btn-primary btn-block">Book Service</a></li>
            </ul>
        </div>
    </div>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1 data-aos="fade-up">Frequently Asked Questions</h1>
            <p data-aos="fade-up" data-aos-delay="100">Find answers to common questions about our services</p>
        </div>
    </section>

    <!-- Search Section -->
    <section class="search-section">
        <div class="container">
            <div class="search-container" data-aos="fade-up">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search FAQs..." autocomplete="off">
            </div>
        </div>
    </section>

    <?php if(!empty($faq_categories)): ?>
    <!-- Category Tabs -->
    <section class="category-tabs">
        <div class="container">
            <div class="tabs-container" data-aos="fade-up">
                <button class="tab-btn active" onclick="filterCategory('all')">All</button>
                <?php foreach(array_keys($faq_categories) as $category): ?>
                    <button class="tab-btn" onclick="filterCategory('<?php echo slugify($category); ?>')">
                        <?php echo htmlspecialchars($category); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq-section">
        <div class="container">
            <?php foreach($faq_categories as $category => $category_faqs): ?>
            <div class="faq-category" id="category-<?php echo slugify($category); ?>" data-category="<?php echo slugify($category); ?>">
                <h2 class="category-title" data-aos="fade-right">
                    <i class="fas fa-folder"></i>
                    <?php echo htmlspecialchars($category); ?>
                </h2>
                
                <div class="faq-list">
                    <?php foreach($category_faqs as $index => $faq): ?>
                    <div class="faq-item" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            <span class="question-text"><?php echo htmlspecialchars($faq['question']); ?></span>
                            <i class="fas fa-chevron-down question-icon"></i>
                        </div>
                        <div class="faq-answer">
                            <?php echo nl2br(htmlspecialchars($faq['answer'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- No Results Message -->
            <div class="no-results" id="noResults">
                <i class="fas fa-search"></i>
                <h3>No FAQs Found</h3>
                <p>No results match your search. Try different keywords.</p>
                <button class="btn btn-primary" onclick="clearSearch()">Clear Search</button>
            </div>
        </div>
    </section>
    <?php else: ?>
    <section class="faq-section">
        <div class="container">
            <div class="no-results" style="display: block;">
                <i class="fas fa-question-circle"></i>
                <h3>No FAQs Available</h3>
                <p>We're currently updating our FAQ section. Please check back later.</p>
                <a href="contact.php" class="btn btn-primary">Contact Us</a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Still Have Questions -->
    <section class="contact-section">
        <div class="container">
            <h2 data-aos="fade-up">Still Have Questions?</h2>
            <p data-aos="fade-up" data-aos-delay="100">Can't find the answer you're looking for? We're here to help!</p>
            
            <div class="contact-buttons" data-aos="fade-up" data-aos-delay="200">
                <a href="contact.php" class="btn btn-white">
                    <i class="fas fa-envelope"></i>
                    Contact Us
                </a>
                <a href="tel:<?php echo defined('SITE_PHONE') ? SITE_PHONE : '+1234567890'; ?>" class="btn btn-outline" style="border-color: white; color: white;">
                    <i class="fas fa-phone"></i>
                    Call Us
                </a>
                <a href="index.php#booking" class="btn btn-outline" style="border-color: white; color: white;">
                    <i class="fas fa-calendar-check"></i>
                    Book Service
                </a>
            </div>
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
                        <a href="<?php echo defined('FACEBOOK_URL') ? FACEBOOK_URL : '#'; ?>"><i class="fab fa-facebook-f"></i></a>
                        <a href="<?php echo defined('TWITTER_URL') ? TWITTER_URL : '#'; ?>"><i class="fab fa-twitter"></i></a>
                        <a href="<?php echo defined('LINKEDIN_URL') ? LINKEDIN_URL : '#'; ?>"><i class="fab fa-linkedin-in"></i></a>
                        <a href="<?php echo defined('INSTAGRAM_URL') ? INSTAGRAM_URL : '#'; ?>"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
                
                <div class="footer-links">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="services.php">Services</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="faq.php">FAQ</a></li>
                    </ul>
                </div>
                
                <div class="footer-links">
                    <h4>Legal</h4>
                    <ul>
                        <li><a href="privacy-policy.php">Privacy Policy</a></li>
                        <li><a href="terms.php">Terms & Conditions</a></li>
                    </ul>
                </div>
                
                <div class="footer-newsletter">
                    <h4>Newsletter</h4>
                    <p>Subscribe to get updates on new products and offers.</p>
                    <form class="newsletter-form" method="POST" action="subscribe.php">
                        <input type="email" name="email" placeholder="Your Email" required>
                        <button type="submit"><i class="fas fa-paper-plane"></i></button>
                    </form>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Shiatech. All rights reserved. | <a href="sitemap.xml">Sitemap</a></p>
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

        // Toggle FAQ
        function toggleFAQ(element) {
            const faqItem = element.closest('.faq-item');
            faqItem.classList.toggle('active');
        }

        // Filter by category
        function filterCategory(category) {
            // Update active tab
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
                if(btn.textContent.trim().toLowerCase().replace(/\s+/g, '-') === category || 
                   (category === 'all' && btn.textContent.trim() === 'All')) {
                    btn.classList.add('active');
                }
            });

            // Show/hide categories
            document.querySelectorAll('.faq-category').forEach(cat => {
                if(category === 'all' || cat.dataset.category === category) {
                    cat.classList.add('active');
                } else {
                    cat.classList.remove('active');
                }
            });

            // Clear search
            document.getElementById('searchInput').value = '';
            searchFAQs();
        }

        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            searchFAQs();
        });

        function searchFAQs() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            let hasResults = false;

            document.querySelectorAll('.faq-item').forEach(item => {
                const question = item.querySelector('.question-text').textContent.toLowerCase();
                const answer = item.querySelector('.faq-answer').textContent.toLowerCase();
                
                if(question.includes(searchTerm) || answer.includes(searchTerm)) {
                    item.style.display = 'block';
                    hasResults = true;
                } else {
                    item.style.display = 'none';
                }
            });

            // Show/hide categories based on visible items
            document.querySelectorAll('.faq-category').forEach(category => {
                const visibleItems = category.querySelectorAll('.faq-item[style="display: block"]').length;
                if(visibleItems > 0) {
                    category.style.display = 'block';
                } else {
                    category.style.display = 'none';
                }
            });

            // Show no results message
            document.getElementById('noResults').style.display = hasResults ? 'none' : 'block';
        }

        function clearSearch() {
            document.getElementById('searchInput').value = '';
            searchFAQs();
            filterCategory('all');
        }

        // Open first FAQ by default (optional)
        document.querySelectorAll('.faq-category.active .faq-item:first-child').forEach(item => {
            // Uncomment to open first FAQ by default
            // item.classList.add('active');
        });
    </script>
</body>
</html>