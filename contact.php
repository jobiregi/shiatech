<?php
session_start();
include 'includes/db.php';
include 'config/config.php';
include 'utils/helpers.php';

$success = '';
$error = '';

// Handle contact form submission
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if(empty($name) || empty($email) || empty($message)) {
        $error = "Please fill in all required fields";
    } elseif(!validateEmail($email)) {
        $error = "Please enter a valid email address";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $phone, $subject, $message]);
            
            // Send auto-reply email
            $to = $email;
            $subject = "Thank you for contacting Shiatech";
            $body = "Dear $name,\n\nThank you for contacting Shiatech. We have received your message and will get back to you within 24 hours.\n\nBest regards,\nShiatech Team";
            // mail($to, $subject, $body); // Uncomment in production
            
            $success = "Thank you for contacting us! We'll respond within 24 hours.";
            
            // Clear form
            $_POST = [];
            
        } catch(PDOException $e) {
            $error = "Failed to send message. Please try again.";
        }
    }
}

// Page metadata
$page_title = "Contact Us - Shiatech";
$page_description = "Get in touch with Shiatech for all your technology needs. We're here to help!";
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
        /* Contact Page Specific Styles */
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

        /* Contact Section */
        .contact-section {
            padding: 80px 0;
            background: white;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 50px;
        }

        /* Info Cards */
        .info-cards {
            display: grid;
            gap: 30px;
        }

        .info-card {
            background: #f8fafc;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            transition: transform 0.3s;
            border: 1px solid #e2e8f0;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .info-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .info-icon i {
            font-size: 2rem;
            color: #667eea;
        }

        .info-card h3 {
            font-size: 1.3rem;
            margin-bottom: 15px;
        }

        .info-card p {
            color: #64748b;
            line-height: 1.6;
        }

        .info-card a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }

        .info-card a:hover {
            text-decoration: underline;
        }

        /* Business Hours */
        .hours-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
        }

        .hours-card h3 {
            font-size: 1.3rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .hours-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .hours-item:last-child {
            border-bottom: none;
        }

        .hours-item .day {
            font-weight: 500;
        }

        .hours-item .time {
            opacity: 0.9;
        }

        /* Contact Form */
        .contact-form-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            border: 1px solid #e2e8f0;
        }

        .contact-form-container h2 {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .form-subtitle {
            color: #64748b;
            margin-bottom: 30px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            min-height: 150px;
            resize: vertical;
        }

        .required:after {
            content: " *";
            color: #f56565;
        }

        .btn-submit {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        /* Map Section */
        .map-section {
            padding: 0 0 80px;
            background: white;
        }

        .map-container {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border: 1px solid #e2e8f0;
        }

        .map-container iframe {
            width: 100%;
            height: 450px;
            border: 0;
            display: block;
        }

        /* Alerts */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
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

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2.2rem;
            }

            .contact-grid {
                grid-template-columns: 1fr;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .contact-form-container {
                padding: 30px 20px;
            }

            .map-container iframe {
                height: 300px;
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
                    <li><a href="contact.php" class="nav-link active">Contact</a></li>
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
            <h1 data-aos="fade-up">Contact Us</h1>
            <p data-aos="fade-up" data-aos-delay="100">We'd love to hear from you. Get in touch with our team today.</p>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact-section">
        <div class="container">
            <?php if($success): ?>
                <div class="alert alert-success" data-aos="fade-down">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if($error): ?>
                <div class="alert alert-error" data-aos="fade-down">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="contact-grid">
                <!-- Contact Information -->
                <div class="info-cards" data-aos="fade-right">
                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <h3>Visit Us</h3>
                        <p><?php echo defined('SITE_ADDRESS') ? SITE_ADDRESS : '123 Business Avenue, Tech Park, New York, NY 10001'; ?></p>
                        <a href="https://maps.google.com" target="_blank">Get Directions <i class="fas fa-external-link-alt"></i></a>
                    </div>

                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <h3>Call Us</h3>
                        <p>
                            <a href="tel:<?php echo defined('SITE_PHONE') ? SITE_PHONE : '+1234567890'; ?>">
                                <?php echo defined('SITE_PHONE') ? SITE_PHONE : '+1 (234) 567-890'; ?>
                            </a>
                        </p>
                        <p>Mon - Fri, 9:00 AM - 6:00 PM</p>
                    </div>

                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <h3>Email Us</h3>
                        <p>
                            <a href="mailto:<?php echo defined('SITE_EMAIL') ? SITE_EMAIL : 'info@shiatech.com'; ?>">
                                <?php echo defined('SITE_EMAIL') ? SITE_EMAIL : 'info@shiatech.com'; ?>
                            </a>
                        </p>
                        <p>We reply within 24 hours</p>
                    </div>

                    <!-- Business Hours -->
                    <div class="hours-card">
                        <h3><i class="fas fa-clock"></i> Business Hours</h3>
                        <div class="hours-item">
                            <span class="day">Monday - Friday</span>
                            <span class="time">9:00 AM - 6:00 PM</span>
                        </div>
                        <div class="hours-item">
                            <span class="day">Saturday</span>
                            <span class="time">10:00 AM - 4:00 PM</span>
                        </div>
                        <div class="hours-item">
                            <span class="day">Sunday</span>
                            <span class="time">Closed</span>
                        </div>
                        <div class="hours-item">
                            <span class="day">Emergency</span>
                            <span class="time">24/7 Support</span>
                        </div>
                    </div>
                </div>

                <!-- Contact Form -->
                <div class="contact-form-container" data-aos="fade-left">
                    <h2>Send us a Message</h2>
                    <p class="form-subtitle">Have a question? We're here to help!</p>

                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="required">Full Name</label>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="required">Email Address</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="tel" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Subject</label>
                                <input type="text" name="subject" value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="required">Message</label>
                            <textarea name="message" required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                        </div>

                        <button type="submit" name="contact_submit" class="btn-submit">
                            <i class="fas fa-paper-plane"></i>
                            Send Message
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Map Section -->
    <section class="map-section">
        <div class="container">
            <div class="map-container" data-aos="zoom-in">
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3024.2219901290355!2d-74.00369368400567!3d40.71312937933035!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89c25a3166a9c3e7%3A0xf67c6b7b9b9b9b9b!2sTech%20Park%2C%20New%20York%2C%20NY!5e0!3m2!1sen!2sus!4v1620000000000!5m2!1sen!2sus"
                    allowfullscreen=""
                    loading="lazy">
                </iframe>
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