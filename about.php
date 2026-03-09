<?php
session_start();
include 'includes/db.php';
include 'config/config.php';
include 'utils/helpers.php';

// Fetch testimonials for display
$testimonials = $pdo->query("SELECT * FROM testimonials WHERE status = 1 ORDER BY created_at DESC LIMIT 6")->fetchAll();

// Fetch team members (workers) for display
$team_members = $pdo->query("SELECT * FROM workers WHERE verified = 1 ORDER BY created_at DESC LIMIT 4")->fetchAll();

// Page metadata
$page_title = "About Us - Shiatech";
$page_description = "Learn about Shiatech, your trusted technology partner with years of experience in providing innovative solutions.";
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
        /* About Page Specific Styles */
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

        /* Story Section */
        .story-section {
            padding: 80px 0;
            background: white;
        }

        .story-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            align-items: center;
        }

        .story-content h2 {
            font-size: 2.5rem;
            margin-bottom: 20px;
        }

        .story-content p {
            color: #64748b;
            margin-bottom: 20px;
            line-height: 1.8;
        }

        .story-image {
            position: relative;
        }

        .story-image img {
            width: 100%;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        .experience-badge {
            position: absolute;
            bottom: -20px;
            right: -20px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 30px;
            border-radius: 50%;
            width: 150px;
            height: 150px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .experience-badge .years {
            font-size: 2.5rem;
            font-weight: 800;
            line-height: 1;
        }

        .experience-badge .text {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* Mission Vision */
        .mission-vision {
            padding: 60px 0;
            background: #f8fafc;
        }

        .mv-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
        }

        .mv-card {
            background: white;
            padding: 40px 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            text-align: center;
            transition: transform 0.3s;
        }

        .mv-card:hover {
            transform: translateY(-10px);
        }

        .mv-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
        }

        .mv-icon i {
            font-size: 2.5rem;
            color: #667eea;
        }

        .mv-card h3 {
            font-size: 1.5rem;
            margin-bottom: 15px;
        }

        .mv-card p {
            color: #64748b;
            line-height: 1.8;
        }

        /* Team Section */
        .team-section {
            padding: 80px 0;
            background: white;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }

        .team-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            text-align: center;
            border: 1px solid #e2e8f0;
        }

        .team-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        .team-image {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            margin: 30px auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .team-image i {
            font-size: 4rem;
            color: white;
        }

        .team-card h3 {
            font-size: 1.3rem;
            margin-bottom: 5px;
        }

        .team-card .position {
            color: #667eea;
            font-weight: 500;
            margin-bottom: 15px;
        }

        .team-card .bio {
            color: #64748b;
            font-size: 0.9rem;
            padding: 0 20px 20px;
        }

        /* Testimonials */
        .testimonials-section {
            padding: 80px 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }

        .testimonial-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 15px;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .testimonial-card .rating {
            color: #ffd700;
            margin-bottom: 15px;
        }

        .testimonial-card .content {
            font-size: 1rem;
            line-height: 1.8;
            margin-bottom: 20px;
            font-style: italic;
        }

        .testimonial-card .client {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .client-icon {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .client-icon i {
            font-size: 1.5rem;
        }

        .client-info h4 {
            font-size: 1.1rem;
            margin-bottom: 5px;
        }

        .client-info p {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        /* Stats Section */
        .stats-section {
            padding: 60px 0;
            background: white;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            text-align: center;
        }

        .stat-item .number {
            font-size: 3rem;
            font-weight: 800;
            color: #667eea;
            line-height: 1;
            margin-bottom: 10px;
        }

        .stat-item .label {
            color: #64748b;
            font-size: 1.1rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2.2rem;
            }

            .story-grid,
            .mv-grid {
                grid-template-columns: 1fr;
            }

            .experience-badge {
                width: 100px;
                height: 100px;
                padding: 20px;
            }

            .experience-badge .years {
                font-size: 1.8rem;
            }

            .team-grid {
                grid-template-columns: 1fr;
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
                    <li><a href="about.php" class="nav-link active">About</a></li>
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
            <h1 data-aos="fade-up">About Shiatech</h1>
            <p data-aos="fade-up" data-aos-delay="100">Your trusted technology partner since 2015</p>
        </div>
    </section>

    <!-- Story Section -->
    <section class="story-section">
        <div class="container">
            <div class="story-grid">
                <div class="story-content" data-aos="fade-right">
                    <span class="section-subtitle">Our Story</span>
                    <h2 class="section-title">Innovation Meets <span class="text-gradient">Excellence</span></h2>
                    <p>Founded in 2015, Shiatech has grown from a small tech startup to a comprehensive technology solutions provider. Our journey has been driven by a passion for innovation and a commitment to excellence.</p>
                    <p>What started as a small repair shop has evolved into a full-service technology company offering everything from cutting-edge products to professional workforce solutions. We've helped thousands of businesses and individuals achieve their technology goals.</p>
                    <p>Today, we're proud to be one of the most trusted names in the industry, known for our reliability, expertise, and customer-first approach.</p>
                </div>
                <div class="story-image" data-aos="fade-left">
                    <img src="images/about-story.jpg" alt="Our Story" onerror="this.src='https://via.placeholder.com/600x400?text=Our+Story'">
                    <div class="experience-badge">
                        <span class="years">10+</span>
                        <span class="text">Years of Excellence</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Mission Vision -->
    <section class="mission-vision">
        <div class="container">
            <div class="mv-grid">
                <div class="mv-card" data-aos="fade-up">
                    <div class="mv-icon">
                        <i class="fas fa-bullseye"></i>
                    </div>
                    <h3>Our Mission</h3>
                    <p>To provide innovative technology solutions that empower businesses and individuals to achieve more, while maintaining the highest standards of quality and service.</p>
                </div>
                <div class="mv-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="mv-icon">
                        <i class="fas fa-eye"></i>
                    </div>
                    <h3>Our Vision</h3>
                    <p>To be the leading technology partner in the region, recognized for excellence, innovation, and unwavering commitment to customer satisfaction.</p>
                </div>
                <div class="mv-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="mv-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h3>Our Values</h3>
                    <p>Integrity, innovation, customer-centricity, and excellence guide everything we do. We believe in building lasting relationships through trust and quality.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item" data-aos="zoom-in">
                    <div class="number">10+</div>
                    <div class="label">Years Experience</div>
                </div>
                <div class="stat-item" data-aos="zoom-in" data-aos-delay="100">
                    <div class="number">5000+</div>
                    <div class="label">Happy Clients</div>
                </div>
                <div class="stat-item" data-aos="zoom-in" data-aos-delay="200">
                    <div class="number">50+</div>
                    <div class="label">Expert Workers</div>
                </div>
                <div class="stat-item" data-aos="zoom-in" data-aos-delay="300">
                    <div class="number">10000+</div>
                    <div class="label">Projects Completed</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Team Section -->
    <?php if(!empty($team_members)): ?>
    <section class="team-section">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-subtitle">Our Team</span>
                <h2 class="section-title">Meet Our <span class="text-gradient">Experts</span></h2>
                <p class="section-description">The talented professionals behind our success</p>
            </div>

            <div class="team-grid">
                <?php foreach($team_members as $member): ?>
                <div class="team-card" data-aos="fade-up">
                    <div class="team-image">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <h3><?php echo htmlspecialchars($member['full_name']); ?></h3>
                    <div class="position"><?php echo htmlspecialchars($member['profession']); ?></div>
                    <?php if(!empty($member['bio'])): ?>
                    <p class="bio"><?php echo htmlspecialchars(substr($member['bio'], 0, 100)) . '...'; ?></p>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Testimonials Section -->
    <?php if(!empty($testimonials)): ?>
    <section class="testimonials-section">
        <div class="container">
            <div class="section-header" data-aos="fade-up" style="color: white;">
                <span class="section-subtitle" style="color: rgba(255,255,255,0.8);">Testimonials</span>
                <h2 class="section-title" style="color: white;">What Our <span style="color: white;">Clients Say</span></h2>
                <p class="section-description" style="color: rgba(255,255,255,0.8);">Don't just take our word for it</p>
            </div>

            <div class="testimonials-grid">
                <?php foreach($testimonials as $testimonial): ?>
                <div class="testimonial-card" data-aos="fade-up">
                    <div class="rating">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star <?php echo $i <= $testimonial['rating'] ? 'filled' : ''; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <p class="content">"<?php echo htmlspecialchars($testimonial['content']); ?>"</p>
                    <div class="client">
                        <div class="client-icon">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <div class="client-info">
                            <h4><?php echo htmlspecialchars($testimonial['client_name']); ?></h4>
                            <p><?php echo htmlspecialchars($testimonial['client_position'] ?? ''); ?> <?php echo !empty($testimonial['company']) ? 'at ' . htmlspecialchars($testimonial['company']) : ''; ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- CTA Section -->
    <section class="cta-section" style="padding: 80px 0; background: white; text-align: center;">
        <div class="container">
            <h2 style="font-size: 2.5rem; margin-bottom: 20px;">Ready to Work With Us?</h2>
            <p style="color: #64748b; font-size: 1.2rem; margin-bottom: 30px; max-width: 600px; margin-left: auto; margin-right: auto;">
                Let's discuss how we can help you achieve your technology goals.
            </p>
            <a href="contact.php" class="btn btn-primary btn-large">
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