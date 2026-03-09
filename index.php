<?php
session_start();
include 'includes/db.php';
include 'config/config.php';
include 'utils/helpers.php';

// Fetch data for display
$products = $pdo->query("SELECT * FROM products WHERE stock > 0 ORDER BY created_at DESC LIMIT 4")->fetchAll();
$workers = $pdo->query("SELECT * FROM workers WHERE verified = 1 ORDER BY created_at DESC LIMIT 4")->fetchAll();
$testimonials = $pdo->query("SELECT * FROM testimonials WHERE status = 1 ORDER BY created_at DESC LIMIT 3")->fetchAll();
$faq_items = $pdo->query("SELECT * FROM faq WHERE status = 1 ORDER BY sort_order ASC LIMIT 4")->fetchAll();

// Initialize message variables
$booking_error = '';
$contact_error = '';

// Handle booking form submission
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_submit'])) {
    $name = trim($_POST['booking_name'] ?? '');
    $phone = trim($_POST['booking_phone'] ?? '');
    $service = trim($_POST['booking_service'] ?? '');
    $details = trim($_POST['booking_details'] ?? '');
    
    if(empty($name) || empty($phone) || empty($service)) {
        $booking_error = "Please fill in all required fields";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO bookings (name, phone, service_type, details, status) VALUES (?, ?, ?, ?, 'Pending')");
            $stmt->execute([$name, $phone, $service, $details]);
            
            $booking_id = $pdo->lastInsertId();
            
            // Log activity
            logActivity($pdo, null, 'booking_created', "New booking from $name for $service");
            
            // Redirect to thank you page
            header("Location: thank-you.php?type=booking&ref=" . $booking_id);
            exit;
            
        } catch(PDOException $e) {
            $booking_error = "Failed to send booking. Please try again.";
        }
    }
}

// Handle contact form submission
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if(empty($name) || empty($email) || empty($message)) {
        $contact_error = "Please fill in all required fields";
    } elseif(!validateEmail($email)) {
        $contact_error = "Please enter a valid email address";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO messages (name, email, phone, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $phone, $message]);
            
            // Log activity
            logActivity($pdo, null, 'message_sent', "Contact message from $name");
            
            // Redirect to thank you page
            header("Location: thank-you.php?type=message");
            exit;
            
        } catch(PDOException $e) {
            $contact_error = "Failed to send message. Please try again.";
        }
    }
}

// Page metadata
$page_title = SITE_NAME . " - Technology Solutions & Services";
$page_description = "Your complete technology partner. From cutting-edge products to professional services, we provide comprehensive solutions for your business and home needs.";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">
    
    <!-- Open Graph / Social Media -->
    <meta property="og:title" content="<?php echo SITE_NAME; ?> - Technology Solutions & Services">
    <meta property="og:description" content="<?php echo $page_description; ?>">
    <meta property="og:image" content="<?php echo SITE_URL; ?>/images/og-image.jpg">
    <meta property="og:url" content="<?php echo SITE_URL; ?>">
    <meta name="twitter:card" content="summary_large_image">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="images/favicon.png">
    <link rel="apple-touch-icon" href="images/apple-touch-icon.png">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
    
    <style>
        /* Additional fixes */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        body {
            padding-top: 70px;
        }

        .nav-link {
            cursor: pointer;
        }

        .nav-link.active {
            color: #667eea;
            font-weight: 600;
        }

        .mobile-nav-link {
            display: block;
            padding: 15px 0;
            text-decoration: none;
            color: #333;
            font-weight: 500;
            border-bottom: 1px solid #e2e8f0;
        }

        .mobile-nav-link:last-child {
            border-bottom: none;
        }

        .btn-block {
            width: 100%;
            text-align: center;
            margin-top: 10px;
        }

        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }
            
            .menu-toggle {
                display: block;
            }
            
            .nav-buttons .btn-primary {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Preloader -->
    <div class="preloader">
        <div class="loader"></div>
    </div>

    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="nav-container">
                <a href="index.php" class="logo">
                    <span class="logo-text"><?php echo SITE_NAME; ?></span>
                </a>
                
                <ul class="nav-menu">
                    <li><a href="index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">Home</a></li>
                    <li><a href="services.php" class="nav-link">Services</a></li>
                    <li><a href="products.php" class="nav-link">Products</a></li>
                    <li><a href="workforce.php" class="nav-link">Workforce</a></li>
                    <li><a href="about.php" class="nav-link">About</a></li>
                    <li><a href="contact.php" class="nav-link">Contact</a></li>
                </ul>
                
                <div class="nav-buttons">
                    <a href="booking.php" class="btn btn-primary">Book Service</a>
                    <button class="menu-toggle" id="menuToggle" aria-label="Toggle menu">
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

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="container">
            <div class="hero-content" data-aos="fade-up">
                <span class="hero-subtitle">Welcome to <?php echo SITE_NAME; ?></span>
                <h1 class="hero-title">Everything Under <span class="text-gradient">One Roof</span></h1>
                <p class="hero-description">
                    Your complete technology partner. From cutting-edge products to professional services, 
                    we provide comprehensive solutions for your business and home needs.
                </p>
                <div class="hero-buttons">
                    <a href="services.php" class="btn btn-primary btn-large">
                        <i class="fas fa-rocket"></i>
                        Explore Services
                    </a>
                    <a href="contact.php" class="btn btn-outline btn-large">
                        <i class="fas fa-headset"></i>
                        Contact Us
                    </a>
                </div>
            </div>
            
            <div class="hero-stats" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-item">
                    <div class="stat-number" data-count="500">0</div>
                    <div class="stat-label">Happy Clients</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number" data-count="1000">0</div>
                    <div class="stat-label">Projects Done</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number" data-count="50">0</div>
                    <div class="stat-label">Expert Workers</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number" data-count="24">0</div>
                    <div class="stat-label">Support Hours</div>
                </div>
            </div>
        </div>
        
        <div class="hero-shape">
            <svg data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none">
                <path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V0H0V27.35A600.21,600.21,0,0,0,321.39,56.44Z" class="shape-fill"></path>
            </svg>
        </div>
    </section>

    <!-- Services Section -->
    <section class="services" id="services">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-subtitle">What We Offer</span>
                <h2 class="section-title">Our Premium <span class="text-gradient">Services</span></h2>
                <p class="section-description">
                    Comprehensive solutions tailored to meet all your technology and service needs
                </p>
            </div>
            
            <div class="services-grid">
                <!-- Service 1 -->
                <div class="service-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="service-icon">
                        <i class="fas fa-laptop"></i>
                    </div>
                    <h3>Technology Sales</h3>
                    <p>Laptops, desktops, servers & networking equipment. Latest tech at competitive prices.</p>
                    <ul class="service-features">
                        <li><i class="fas fa-check-circle"></i> Brand New & Refurbished</li>
                        <li><i class="fas fa-check-circle"></i> Business Solutions</li>
                        <li><i class="fas fa-check-circle"></i> Volume Discounts</li>
                    </ul>
                    <a href="services.php#technology-sales" class="service-link">Learn More <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <!-- Service 2 -->
                <div class="service-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="service-icon">
                        <i class="fas fa-tools"></i>
                    </div>
                    <h3>Repairs & Maintenance</h3>
                    <p>Professional diagnostics, data recovery & network setup. Fast, reliable service.</p>
                    <ul class="service-features">
                        <li><i class="fas fa-check-circle"></i> Hardware Repair</li>
                        <li><i class="fas fa-check-circle"></i> Virus Removal</li>
                        <li><i class="fas fa-check-circle"></i> Data Recovery</li>
                    </ul>
                    <a href="services.php#repairs" class="service-link">Learn More <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <!-- Service 3 -->
                <div class="service-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="service-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Security Systems</h3>
                    <p>CCTV installation, smart home automation & access control for peace of mind.</p>
                    <ul class="service-features">
                        <li><i class="fas fa-check-circle"></i> 24/7 Monitoring</li>
                        <li><i class="fas fa-check-circle"></i> Smart Integration</li>
                        <li><i class="fas fa-check-circle"></i> Cloud Storage</li>
                    </ul>
                    <a href="services.php#security" class="service-link">Learn More <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <!-- Service 4 -->
                <div class="service-card" data-aos="fade-up" data-aos-delay="400">
                    <div class="service-icon">
                        <i class="fas fa-hard-hat"></i>
                    </div>
                    <h3>Workforce Solutions</h3>
                    <p>Verified electricians, plumbers & skilled professionals for all your needs.</p>
                    <ul class="service-features">
                        <li><i class="fas fa-check-circle"></i> Fully Verified</li>
                        <li><i class="fas fa-check-circle"></i> Insured & Bonded</li>
                        <li><i class="fas fa-check-circle"></i> Emergency Service</li>
                    </ul>
                    <a href="services.php#workforce" class="service-link">Learn More <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
            
            <div class="text-center mt-4" data-aos="fade-up">
                <a href="services.php" class="btn btn-outline btn-large">
                    View All Services <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Products Section -->
    <section class="products" id="products">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-subtitle">Our Products</span>
                <h2 class="section-title">Featured <span class="text-gradient">Products</span></h2>
                <p class="section-description">
                    Discover our latest technology products at competitive prices
                </p>
            </div>
            
            <div class="products-grid">
                <?php if(empty($products)): ?>
                    <div class="no-products" data-aos="fade-up">
                        <i class="fas fa-box-open"></i>
                        <p>No products available at the moment</p>
                    </div>
                <?php else: ?>
                    <?php foreach($products as $index => $product): ?>
                    <div class="product-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                        <div class="product-image">
                            <?php if($product['image'] && file_exists('uploads/' . $product['image'])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     loading="lazy">
                            <?php else: ?>
                                <div class="product-image-placeholder">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php endif; ?>
                            <div class="product-overlay">
                                <a href="product-details.php?id=<?php echo $product['id']; ?>" class="btn btn-primary btn-sm">View Details</a>
                            </div>
                        </div>
                        <div class="product-info">
                            <span class="product-category"><?php echo htmlspecialchars($product['category']); ?></span>
                            <h3><a href="product-details.php?id=<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['name']); ?></a></h3>
                            <div class="product-price"><?php echo formatCurrency($product['price']); ?></div>
                            <div class="product-stock">
                                <?php if($product['stock'] > 10): ?>
                                    <span class="badge badge-success"><i class="fas fa-check-circle"></i> In Stock</span>
                                <?php elseif($product['stock'] > 0): ?>
                                    <span class="badge badge-warning"><i class="fas fa-exclamation-circle"></i> Low Stock</span>
                                <?php else: ?>
                                    <span class="badge badge-danger"><i class="fas fa-times-circle"></i> Out of Stock</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-4" data-aos="fade-up">
                <a href="products.php" class="btn btn-outline btn-large">
                    Browse All Products <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Workforce Section -->
    <section class="workforce" id="workforce">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-subtitle">Our Team</span>
                <h2 class="section-title">Verified <span class="text-gradient">Professionals</span></h2>
                <p class="section-description">
                    Meet our team of skilled and verified experts ready to serve you
                </p>
            </div>
            
            <div class="workforce-grid">
                <?php if(empty($workers)): ?>
                    <div class="no-workers" data-aos="fade-up">
                        <i class="fas fa-users"></i>
                        <p>No professionals listed at the moment</p>
                    </div>
                <?php else: ?>
                    <?php foreach($workers as $index => $worker): ?>
                    <div class="worker-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                        <div class="worker-avatar">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <h3><?php echo htmlspecialchars($worker['full_name']); ?></h3>
                        <p class="worker-profession"><?php echo htmlspecialchars($worker['profession']); ?></p>
                        <div class="worker-verified">
                            <i class="fas fa-check-circle"></i>
                            Verified Professional
                        </div>
                        <a href="workforce.php" class="btn btn-outline btn-sm">View Profile</a>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-4" data-aos="fade-up">
                <a href="workforce.php" class="btn btn-outline btn-large">
                    Meet All Professionals <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="about" id="about">
        <div class="container">
            <div class="about-grid">
                <div class="about-content" data-aos="fade-right">
                    <span class="section-subtitle">Why Choose Us</span>
                    <h2 class="section-title">Your Trusted <span class="text-gradient">Technology Partner</span></h2>
                    <p class="about-text">
                        With years of experience in the industry, <?php echo SITE_NAME; ?> has established itself as a reliable 
                        provider of technology solutions and professional services. We combine expertise with 
                        innovation to deliver exceptional results.
                    </p>
                    
                    <div class="features">
                        <div class="feature">
                            <i class="fas fa-medal"></i>
                            <div>
                                <h4>10+ Years Experience</h4>
                                <p>Serving clients with excellence and dedication</p>
                            </div>
                        </div>
                        <div class="feature">
                            <i class="fas fa-headset"></i>
                            <div>
                                <h4>24/7 Support</h4>
                                <p>Round-the-clock assistance for your peace of mind</p>
                            </div>
                        </div>
                        <div class="feature">
                            <i class="fas fa-shield-alt"></i>
                            <div>
                                <h4>100% Satisfaction</h4>
                                <p>Guaranteed quality service with warranty</p>
                            </div>
                        </div>
                    </div>
                    
                    <a href="about.php" class="btn btn-primary">
                        <i class="fas fa-info-circle"></i>
                        Learn More About Us
                    </a>
                </div>
                
                <div class="about-image" data-aos="fade-left">
                    <div class="image-wrapper">
                        <img src="images/about-us.jpg" alt="About <?php echo SITE_NAME; ?>" onerror="this.src='https://via.placeholder.com/600x400?text=About+Us'">
                        <div class="experience-badge">
                            <span class="years">10+</span>
                            <span>Years</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <?php if(!empty($testimonials)): ?>
    <section class="testimonials">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-subtitle">Testimonials</span>
                <h2 class="section-title">What Our <span class="text-gradient">Clients Say</span></h2>
                <p class="section-description">
                    Don't just take our word for it - hear from our satisfied customers
                </p>
            </div>
            
            <div class="testimonials-grid">
                <?php foreach($testimonials as $index => $testimonial): ?>
                <div class="testimonial-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                    <div class="testimonial-rating">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star <?php echo $i <= ($testimonial['rating'] ?? 5) ? 'filled' : ''; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <p class="testimonial-content">"<?php echo htmlspecialchars($testimonial['content']); ?>"</p>
                    <div class="testimonial-author">
                        <div class="author-avatar">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <div class="author-info">
                            <h4><?php echo htmlspecialchars($testimonial['client_name']); ?></h4>
                            <p><?php echo htmlspecialchars($testimonial['client_position'] ?? 'Customer'); ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- FAQ Preview Section -->
    <?php if(!empty($faq_items)): ?>
    <section class="faq-preview">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-subtitle">FAQ</span>
                <h2 class="section-title">Frequently Asked <span class="text-gradient">Questions</span></h2>
                <p class="section-description">
                    Quick answers to common questions about our services
                </p>
            </div>
            
            <div class="faq-preview-grid" data-aos="fade-up">
                <?php foreach($faq_items as $faq): ?>
                <div class="faq-preview-item">
                    <h3><i class="fas fa-question-circle"></i> <?php echo htmlspecialchars($faq['question']); ?></h3>
                    <p><?php echo htmlspecialchars(substr($faq['answer'], 0, 100)) . '...'; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-4" data-aos="fade-up">
                <a href="faq.php" class="btn btn-outline">
                    View All FAQs <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Booking Section -->
    <section class="booking" id="booking">
        <div class="container">
            <div class="booking-wrapper">
                <div class="booking-info" data-aos="fade-right">
                    <span class="section-subtitle">Book a Service</span>
                    <h2 class="section-title">Ready to Get <span class="text-gradient">Started?</span></h2>
                    <p>Fill out the form and our team will contact you within 24 hours to discuss your requirements.</p>
                    
                    <?php if($booking_error): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo $booking_error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="booking-benefits">
                        <div class="benefit-item">
                            <i class="fas fa-clock"></i>
                            <span>Fast Response</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Free Consultation</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-shield-alt"></i>
                            <span>Quality Guaranteed</span>
                        </div>
                    </div>
                    
                    <div class="contact-info">
                        <div class="contact-item">
                            <i class="fas fa-phone"></i>
                            <div>
                                <span>Call Us</span>
                                <a href="tel:<?php echo defined('SITE_PHONE') ? SITE_PHONE : '+1234567890'; ?>">
                                    <?php echo defined('SITE_PHONE') ? SITE_PHONE : '+1 (234) 567-890'; ?>
                                </a>
                            </div>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-envelope"></i>
                            <div>
                                <span>Email Us</span>
                                <a href="mailto:<?php echo defined('SITE_EMAIL') ? SITE_EMAIL : 'info@shiatech.com'; ?>">
                                    <?php echo defined('SITE_EMAIL') ? SITE_EMAIL : 'info@shiatech.com'; ?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="booking-form" data-aos="fade-left">
                    <form method="POST" id="bookingForm">
                        <div class="form-group">
                            <input type="text" name="booking_name" placeholder="Your Full Name *" required value="<?php echo htmlspecialchars($_POST['booking_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <input type="tel" name="booking_phone" placeholder="Phone Number *" required value="<?php echo htmlspecialchars($_POST['booking_phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <select name="booking_service" required>
                                <option value="">Select Service *</option>
                                <option value="Technology Sales" <?php echo (isset($_POST['booking_service']) && $_POST['booking_service'] == 'Technology Sales') ? 'selected' : ''; ?>>Technology Sales</option>
                                <option value="Repairs & Maintenance" <?php echo (isset($_POST['booking_service']) && $_POST['booking_service'] == 'Repairs & Maintenance') ? 'selected' : ''; ?>>Repairs & Maintenance</option>
                                <option value="Security Systems" <?php echo (isset($_POST['booking_service']) && $_POST['booking_service'] == 'Security Systems') ? 'selected' : ''; ?>>Security Systems</option>
                                <option value="Workforce Solutions" <?php echo (isset($_POST['booking_service']) && $_POST['booking_service'] == 'Workforce Solutions') ? 'selected' : ''; ?>>Workforce Solutions</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <textarea name="booking_details" placeholder="Tell us about your requirements..." rows="3"><?php echo htmlspecialchars($_POST['booking_details'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" name="booking_submit" class="btn btn-primary btn-block">
                            <i class="fas fa-calendar-check"></i>
                            Book Appointment
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact" id="contact">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-subtitle">Get In Touch</span>
                <h2 class="section-title">Contact <span class="text-gradient">Us</span></h2>
                <p class="section-description">
                    Have questions? We're here to help. Send us a message and we'll respond as soon as possible.
                </p>
            </div>
            
            <div class="contact-grid">
                <div class="contact-info-cards" data-aos="fade-right">
                    <div class="info-card">
                        <i class="fas fa-map-marker-alt"></i>
                        <h3>Visit Us</h3>
                        <p><?php echo defined('SITE_ADDRESS') ? SITE_ADDRESS : '123 Business Avenue, Tech Park, New York, NY 10001'; ?></p>
                        <a href="https://maps.google.com" target="_blank">Get Directions <i class="fas fa-external-link-alt"></i></a>
                    </div>
                    <div class="info-card">
                        <i class="fas fa-phone-alt"></i>
                        <h3>Call Us</h3>
                        <p>
                            <a href="tel:<?php echo defined('SITE_PHONE') ? SITE_PHONE : '+1234567890'; ?>">
                                <?php echo defined('SITE_PHONE') ? SITE_PHONE : '+1 (234) 567-890'; ?>
                            </a>
                        </p>
                        <p>Mon - Fri, 9:00 AM - 6:00 PM</p>
                    </div>
                    <div class="info-card">
                        <i class="fas fa-envelope"></i>
                        <h3>Email Us</h3>
                        <p>
                            <a href="mailto:<?php echo defined('SITE_EMAIL') ? SITE_EMAIL : 'info@shiatech.com'; ?>">
                                <?php echo defined('SITE_EMAIL') ? SITE_EMAIL : 'info@shiatech.com'; ?>
                            </a>
                        </p>
                        <p>We reply within 24 hours</p>
                    </div>
                </div>
                
                <div class="contact-form-container" data-aos="fade-left">
                    <?php if($contact_error): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo $contact_error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="contact-form" id="contactForm">
                        <div class="form-row">
                            <div class="form-group">
                                <input type="text" name="name" placeholder="Your Name *" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <input type="email" name="email" placeholder="Your Email *" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <input type="tel" name="phone" placeholder="Phone Number" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <textarea name="message" placeholder="Your Message *" rows="4" required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" name="contact_submit" class="btn btn-primary btn-block">
                            <i class="fas fa-paper-plane"></i>
                            Send Message
                        </button>
                    </form>
                </div>
            </div>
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
    <a href="#" class="back-to-top" id="backToTop" aria-label="Back to top">
        <i class="fas fa-arrow-up"></i>
    </a>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="js/main.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100,
            disable: window.innerWidth < 768
        });

        // Form validation
        document.getElementById('bookingForm')?.addEventListener('submit', function(e) {
            const name = this.querySelector('[name="booking_name"]').value.trim();
            const phone = this.querySelector('[name="booking_phone"]').value.trim();
            const service = this.querySelector('[name="booking_service"]').value;
            
            if(!name || !phone || !service) {
                e.preventDefault();
                alert('Please fill in all required fields');
            }
        });

        document.getElementById('contactForm')?.addEventListener('submit', function(e) {
            const name = this.querySelector('[name="name"]').value.trim();
            const email = this.querySelector('[name="email"]').value.trim();
            const message = this.querySelector('[name="message"]').value.trim();
            
            if(!name || !email || !message) {
                e.preventDefault();
                alert('Please fill in all required fields');
            } else if(!isValidEmail(email)) {
                e.preventDefault();
                alert('Please enter a valid email address');
            }
        });

        function isValidEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }

        // Preloader
        window.addEventListener('load', function() {
            const preloader = document.querySelector('.preloader');
            if(preloader) {
                preloader.classList.add('fade-out');
                setTimeout(() => {
                    preloader.style.display = 'none';
                }, 500);
            }
        });

        // Counter animation
        const statNumbers = document.querySelectorAll('.stat-number');
        
        function animateStats() {
            statNumbers.forEach(stat => {
                const target = parseInt(stat.getAttribute('data-count'));
                const current = parseInt(stat.innerText);
                const increment = target / 50;
                
                if(current < target) {
                    stat.innerText = Math.ceil(current + increment);
                    setTimeout(animateStats, 20);
                } else {
                    stat.innerText = target;
                }
            });
        }

        // Start animation when stats are in view
        const heroSection = document.querySelector('.hero');
        let animated = false;
        
        window.addEventListener('scroll', function() {
            if(!animated && isElementInViewport(heroSection)) {
                animateStats();
                animated = true;
            }
        });

        function isElementInViewport(el) {
            const rect = el.getBoundingClientRect();
            return (
                rect.top >= 0 &&
                rect.left >= 0 &&
                rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
                rect.right <= (window.innerWidth || document.documentElement.clientWidth)
            );
        }

        // Mobile menu toggle
        const menuToggle = document.getElementById('menuToggle');
        const mobileMenu = document.getElementById('mobileMenu');
        
        if(menuToggle) {
            menuToggle.addEventListener('click', function() {
                mobileMenu.classList.toggle('active');
                const icon = this.querySelector('i');
                if(mobileMenu.classList.contains('active')) {
                    icon.className = 'fas fa-times';
                } else {
                    icon.className = 'fas fa-bars';
                }
            });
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