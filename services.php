<?php
session_start();
include 'includes/db.php';
include 'config/config.php';
include 'utils/helpers.php';

// Fetch services/workers by profession for display
$services = [
    'Technology Sales' => $pdo->query("SELECT * FROM products WHERE category IN ('Laptops', 'Desktops', 'Servers', 'Networking') LIMIT 4")->fetchAll(),
    'Repairs & Maintenance' => $pdo->query("SELECT * FROM workers WHERE profession LIKE '%repair%' OR profession LIKE '%technician%' LIMIT 4")->fetchAll(),
    'Security Systems' => $pdo->query("SELECT * FROM products WHERE category = 'Security Systems' LIMIT 4")->fetchAll(),
    'Workforce Solutions' => $pdo->query("SELECT * FROM workers WHERE verified = 1 LIMIT 4")->fetchAll(),
];

// Fetch all workers for workforce section
$all_workers = $pdo->query("SELECT * FROM workers WHERE verified = 1 ORDER BY created_at DESC")->fetchAll();

// Page metadata
$page_title = "Our Services - Shiatech";
$page_description = "Explore our comprehensive range of technology services including sales, repairs, security systems, and workforce solutions.";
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
        /* Services Page Specific Styles */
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

        /* Services Overview */
        .services-overview {
            padding: 80px 0;
            background: white;
        }

        .service-block {
            margin-bottom: 80px;
            padding: 40px;
            background: #f8fafc;
            border-radius: 20px;
            transition: all 0.3s;
        }

        .service-block:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        .service-block:last-child {
            margin-bottom: 0;
        }

        .service-block-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
        }

        .service-block-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .service-block-icon i {
            font-size: 2.5rem;
            color: white;
        }

        .service-block-header h2 {
            font-size: 2rem;
            color: #333;
        }

        .service-description {
            color: #64748b;
            line-height: 1.8;
            margin-bottom: 30px;
            max-width: 800px;
        }

        .service-features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .feature-item i {
            color: #10b981;
            font-size: 1.2rem;
        }

        .service-cta {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        /* Service Items Grid */
        .service-items {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .service-item-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }

        .service-item-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .service-item-image {
            height: 180px;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .service-item-image i {
            font-size: 4rem;
            color: #667eea;
            opacity: 0.5;
        }

        .service-item-content {
            padding: 20px;
        }

        .service-item-content h3 {
            font-size: 1.2rem;
            margin-bottom: 10px;
        }

        .service-item-content p {
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .service-item-price {
            font-weight: 700;
            color: #667eea;
            font-size: 1.3rem;
        }

        /* Process Section */
        .process-section {
            padding: 80px 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .process-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }

        .process-step {
            text-align: center;
            padding: 30px;
            background: rgba(255,255,255,0.1);
            border-radius: 15px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            position: relative;
        }

        .step-number {
            width: 50px;
            height: 50px;
            background: white;
            color: #667eea;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0 auto 20px;
        }

        .process-step h3 {
            font-size: 1.3rem;
            margin-bottom: 15px;
        }

        .process-step p {
            opacity: 0.9;
            line-height: 1.6;
        }

        /* Why Choose Us */
        .why-choose-us {
            padding: 80px 0;
            background: white;
        }

        .benefits-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }

        .benefit-card {
            text-align: center;
            padding: 40px 30px;
            background: #f8fafc;
            border-radius: 15px;
            transition: all 0.3s;
        }

        .benefit-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .benefit-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
        }

        .benefit-icon i {
            font-size: 2.5rem;
            color: #667eea;
        }

        .benefit-card h3 {
            font-size: 1.3rem;
            margin-bottom: 15px;
        }

        .benefit-card p {
            color: #64748b;
            line-height: 1.6;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2.2rem;
            }

            .service-block {
                padding: 30px 20px;
            }

            .service-block-header {
                flex-direction: column;
                text-align: center;
            }

            .service-block-header h2 {
                font-size: 1.8rem;
            }

            .service-cta {
                flex-direction: column;
            }

            .service-cta .btn {
                width: 100%;
                justify-content: center;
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
                    <li><a href="services.php" class="nav-link active">Services</a></li>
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
            <h1 data-aos="fade-up">Our Services</h1>
            <p data-aos="fade-up" data-aos-delay="100">Comprehensive technology solutions tailored to your needs</p>
        </div>
    </section>

    <!-- Services Overview -->
    <section class="services-overview">
        <div class="container">
            <!-- Service 1: Technology Sales -->
            <div class="service-block" data-aos="fade-up">
                <div class="service-block-header">
                    <div class="service-block-icon">
                        <i class="fas fa-laptop"></i>
                    </div>
                    <h2>Technology Sales</h2>
                </div>
                <p class="service-description">
                    We offer a wide range of technology products from leading brands. Whether you need a powerful workstation, a reliable server, or networking equipment, we have you covered at competitive prices.
                </p>
                <div class="service-features">
                    <div class="feature-item"><i class="fas fa-check-circle"></i> Latest Models</div>
                    <div class="feature-item"><i class="fas fa-check-circle"></i> Warranty Included</div>
                    <div class="feature-item"><i class="fas fa-check-circle"></i> Volume Discounts</div>
                    <div class="feature-item"><i class="fas fa-check-circle"></i> Business Leasing</div>
                </div>

                <?php if(!empty($services['Technology Sales'])): ?>
                <div class="service-items">
                    <?php foreach($services['Technology Sales'] as $product): ?>
                    <div class="service-item-card">
                        <div class="service-item-image">
                            <?php if($product['image'] && file_exists('uploads/' . $product['image'])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <i class="fas fa-laptop"></i>
                            <?php endif; ?>
                        </div>
                        <div class="service-item-content">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p><?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 60)) . '...'; ?></p>
                            <div class="service-item-price"><?php echo formatCurrency($product['price']); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="service-cta">
                    <a href="index.php#products" class="btn btn-primary">View All Products</a>
                    <a href="contact.php" class="btn btn-outline">Request Quote</a>
                </div>
            </div>

            <!-- Service 2: Repairs & Maintenance -->
            <div class="service-block" data-aos="fade-up">
                <div class="service-block-header">
                    <div class="service-block-icon">
                        <i class="fas fa-tools"></i>
                    </div>
                    <h2>Repairs & Maintenance</h2>
                </div>
                <p class="service-description">
                    Our expert technicians provide fast and reliable repair services for all types of devices. From hardware repairs to virus removal and data recovery, we ensure your equipment is back in top condition.
                </p>
                <div class="service-features">
                    <div class="feature-item"><i class="fas fa-check-circle"></i> Same-Day Service</div>
                    <div class="feature-item"><i class="fas fa-check-circle"></i> Certified Technicians</div>
                    <div class="feature-item"><i class="fas fa-check-circle"></i> Data Recovery</div>
                    <div class="feature-item"><i class="fas fa-check-circle"></i> Network Setup</div>
                </div>

                <?php if(!empty($services['Repairs & Maintenance'])): ?>
                <div class="service-items">
                    <?php foreach($services['Repairs & Maintenance'] as $worker): ?>
                    <div class="service-item-card">
                        <div class="service-item-image">
                            <i class="fas fa-user-cog"></i>
                        </div>
                        <div class="service-item-content">
                            <h3><?php echo htmlspecialchars($worker['full_name']); ?></h3>
                            <p><?php echo htmlspecialchars($worker['profession']); ?></p>
                            <div class="service-item-price">
                                <i class="fas fa-phone"></i> <?php echo htmlspecialchars($worker['phone']); ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="service-cta">
                    <a href="index.php#booking" class="btn btn-primary">Book Repair</a>
                    <a href="#pricing" class="btn btn-outline">View Pricing</a>
                </div>
            </div>

            <!-- Service 3: Security Systems -->
            <div class="service-block" data-aos="fade-up">
                <div class="service-block-header">
                    <div class="service-block-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h2>Security Systems</h2>
                </div>
                <p class="service-description">
                    Protect your home or business with our advanced security solutions. We offer CCTV installation, smart home automation, and access control systems with 24/7 monitoring options.
                </p>
                <div class="service-features">
                    <div class="feature-item"><i class="fas fa-check-circle"></i> HD CCTV Cameras</div>
                    <div class="feature-item"><i class="fas fa-check-circle"></i> Smart Home Integration</div>
                    <div class="feature-item"><i class="fas fa-check-circle"></i> Access Control</div>
                    <div class="feature-item"><i class="fas fa-check-circle"></i> 24/7 Monitoring</div>
                </div>

                <?php if(!empty($services['Security Systems'])): ?>
                <div class="service-items">
                    <?php foreach($services['Security Systems'] as $product): ?>
                    <div class="service-item-card">
                        <div class="service-item-image">
                            <?php if($product['image'] && file_exists('uploads/' . $product['image'])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <i class="fas fa-shield-alt"></i>
                            <?php endif; ?>
                        </div>
                        <div class="service-item-content">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p><?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 60)) . '...'; ?></p>
                            <div class="service-item-price"><?php echo formatCurrency($product['price']); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="service-cta">
                    <a href="index.php#booking" class="btn btn-primary">Get Free Quote</a>
                    <a href="#consultation" class="btn btn-outline">Schedule Consultation</a>
                </div>
            </div>

            <!-- Service 4: Workforce Solutions -->
            <div class="service-block" data-aos="fade-up">
                <div class="service-block-header">
                    <div class="service-block-icon">
                        <i class="fas fa-hard-hat"></i>
                    </div>
                    <h2>Workforce Solutions</h2>
                </div>
                <p class="service-description">
                    Need skilled professionals? Our verified workforce includes electricians, plumbers, and various technicians ready to handle your projects with expertise and professionalism.
                </p>
                <div class="service-features">
                    <div class="feature-item"><i class="fas fa-check-circle"></i> Fully Verified</div>
                    <div class="feature-item"><i class="fas fa-check-circle"></i> Insured & Bonded</div>
                    <div class="feature-item"><i class="fas fa-check-circle"></i> Background Checked</div>
                    <div class="feature-item"><i class="fas fa-check-circle"></i> Emergency Service</div>
                </div>

                <?php if(!empty($all_workers)): ?>
                <div class="service-items">
                    <?php foreach(array_slice($all_workers, 0, 4) as $worker): ?>
                    <div class="service-item-card">
                        <div class="service-item-image">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div class="service-item-content">
                            <h3><?php echo htmlspecialchars($worker['full_name']); ?></h3>
                            <p><?php echo htmlspecialchars($worker['profession']); ?></p>
                            <div class="service-item-price">
                                <span class="badge badge-success">Verified</span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="service-cta">
                    <a href="index.php#workforce" class="btn btn-primary">Find Professionals</a>
                    <a href="index.php#booking" class="btn btn-outline">Hire Now</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Process Section -->
    <section class="process-section">
        <div class="container">
            <div class="section-header" data-aos="fade-up" style="color: white;">
                <span class="section-subtitle" style="color: rgba(255,255,255,0.8);">Our Process</span>
                <h2 class="section-title" style="color: white;">How It <span style="color: white;">Works</span></h2>
                <p class="section-description" style="color: rgba(255,255,255,0.8);">Simple, transparent, and efficient</p>
            </div>

            <div class="process-grid">
                <div class="process-step" data-aos="fade-up">
                    <div class="step-number">1</div>
                    <h3>Contact Us</h3>
                    <p>Reach out via phone, email, or our contact form to discuss your needs.</p>
                </div>
                <div class="process-step" data-aos="fade-up" data-aos-delay="100">
                    <div class="step-number">2</div>
                    <h3>Free Consultation</h3>
                    <p>We'll assess your requirements and provide expert advice and quote.</p>
                </div>
                <div class="process-step" data-aos="fade-up" data-aos-delay="200">
                    <div class="step-number">3</div>
                    <h3>Service Delivery</h3>
                    <p>Our team delivers the solution with professionalism and attention to detail.</p>
                </div>
                <div class="process-step" data-aos="fade-up" data-aos-delay="300">
                    <div class="step-number">4</div>
                    <h3>Follow-up Support</h3>
                    <p>We ensure your satisfaction with ongoing support and maintenance.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Why Choose Us -->
    <section class="why-choose-us">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-subtitle">Why Choose Us</span>
                <h2 class="section-title">The <span class="text-gradient">Shiatech</span> Advantage</h2>
                <p class="section-description">What sets us apart from the competition</p>
            </div>

            <div class="benefits-grid">
                <div class="benefit-card" data-aos="fade-up">
                    <div class="benefit-icon">
                        <i class="fas fa-medal"></i>
                    </div>
                    <h3>10+ Years Experience</h3>
                    <p>Decade of excellence in technology solutions with proven track record.</p>
                </div>
                <div class="benefit-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="benefit-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h3>24/7 Support</h3>
                    <p>Round-the-clock assistance for emergencies and urgent needs.</p>
                </div>
                <div class="benefit-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="benefit-icon">
                        <i class="fas fa-check-double"></i>
                    </div>
                    <h3>100% Satisfaction</h3>
                    <p>We guarantee quality workmanship and stand behind our services.</p>
                </div>
                <div class="benefit-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="benefit-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>Fast Turnaround</h3>
                    <p>Quick response times and efficient service delivery.</p>
                </div>
                <div class="benefit-card" data-aos="fade-up" data-aos-delay="400">
                    <div class="benefit-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Licensed & Insured</h3>
                    <p>Fully licensed, bonded, and insured for your peace of mind.</p>
                </div>
                <div class="benefit-card" data-aos="fade-up" data-aos-delay="500">
                    <div class="benefit-icon">
                        <i class="fas fa-tag"></i>
                    </div>
                    <h3>Competitive Pricing</h3>
                    <p>Quality services at fair and transparent prices.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section" style="padding: 80px 0; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-align: center;">
        <div class="container">
            <h2 style="font-size: 2.5rem; margin-bottom: 20px;">Ready to Get Started?</h2>
            <p style="font-size: 1.2rem; margin-bottom: 30px; max-width: 600px; margin-left: auto; margin-right: auto; opacity: 0.9;">
                Contact us today for a free consultation and quote.
            </p>
            <a href="contact.php" class="btn btn-primary btn-large" style="background: white; color: #667eea;">
                <i class="fas fa-paper-plane"></i>
                Get in Touch
            </a>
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