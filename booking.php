<?php
session_start();
include 'includes/db.php';
include 'config/config.php';
include 'utils/helpers.php';

// Initialize variables
$success = '';
$error = '';
$worker_id = isset($_GET['worker']) ? (int)$_GET['worker'] : 0;
$selected_service = isset($_GET['service']) ? $_GET['service'] : '';

// If worker ID is provided, fetch worker details
$selected_worker = null;
if($worker_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM workers WHERE id = ? AND verified = 1");
    $stmt->execute([$worker_id]);
    $selected_worker = $stmt->fetch();
}

// Handle booking form submission
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_submit'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $service = trim($_POST['service'] ?? '');
    $worker_id = isset($_POST['worker_id']) ? (int)$_POST['worker_id'] : 0;
    $date = trim($_POST['date'] ?? '');
    $time = trim($_POST['time'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $details = trim($_POST['details'] ?? '');
    
    // Validation
    $errors = [];
    if(empty($name)) $errors[] = "Full name is required";
    if(empty($phone)) $errors[] = "Phone number is required";
    if(empty($service)) $errors[] = "Service type is required";
    if(empty($date)) $errors[] = "Preferred date is required";
    if(empty($time)) $errors[] = "Preferred time is required";
    if(!empty($email) && !validateEmail($email)) $errors[] = "Invalid email format";
    
    if(empty($errors)) {
        try {
            // Insert booking
            $stmt = $pdo->prepare("
                INSERT INTO bookings (
                    name, email, phone, service_type, worker_id, 
                    preferred_date, preferred_time, address, details, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
            ");
            
            $stmt->execute([
                $name, $email, $phone, $service, 
                $worker_id ?: null, $date, $time, $address, $details
            ]);
            
            $booking_id = $pdo->lastInsertId();
            
            // Send confirmation email if email provided
            if(!empty($email)) {
                $subject = "Booking Confirmation - " . SITE_NAME;
                $message = "Dear $name,\n\n";
                $message .= "Thank you for booking with " . SITE_NAME . ". Your booking reference is #" . str_pad($booking_id, 5, '0', STR_PAD_LEFT) . ".\n\n";
                $message .= "Service: $service\n";
                $message .= "Date: " . date('F d, Y', strtotime($date)) . "\n";
                $message .= "Time: $time\n";
                $message .= "Status: Pending\n\n";
                $message .= "We will contact you shortly to confirm your booking.\n\n";
                $message .= "Best regards,\n" . SITE_NAME . " Team";
                
                // Uncomment in production
                // mail($email, $subject, $message);
            }
            
            // Redirect to thank you page
            header("Location: thank-you.php?type=booking&ref=" . $booking_id);
            exit;
            
        } catch(PDOException $e) {
            $error = "Failed to process booking. Please try again.";
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// Get available time slots
$time_slots = [
    '09:00' => '9:00 AM',
    '10:00' => '10:00 AM',
    '11:00' => '11:00 AM',
    '12:00' => '12:00 PM',
    '13:00' => '1:00 PM',
    '14:00' => '2:00 PM',
    '15:00' => '3:00 PM',
    '16:00' => '4:00 PM',
    '17:00' => '5:00 PM'
];

// Page metadata
$page_title = "Book a Service - " . SITE_NAME;
$page_description = "Schedule a service appointment with our professionals. Fast, reliable, and quality guaranteed.";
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
        /* Booking Page Specific Styles */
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

        /* Booking Section */
        .booking-section {
            padding: 60px 0;
            background: #f8fafc;
        }

        .booking-container {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Info Sidebar */
        .info-sidebar {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            height: fit-content;
        }

        .info-sidebar h2 {
            font-size: 1.5rem;
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-sidebar h2 i {
            color: #667eea;
        }

        .info-item {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            padding-bottom: 25px;
            border-bottom: 1px solid #e2e8f0;
        }

        .info-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .info-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .info-icon i {
            font-size: 1.5rem;
            color: #667eea;
        }

        .info-content h3 {
            font-size: 1.1rem;
            margin-bottom: 5px;
            color: #333;
        }

        .info-content p {
            color: #64748b;
            font-size: 0.95rem;
            line-height: 1.6;
        }

        /* Worker Card (if selected) */
        .worker-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .worker-card h3 {
            font-size: 1.3rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .worker-card p {
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .worker-card i {
            margin-right: 8px;
        }

        /* Booking Form */
        .booking-form-container {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .booking-form-container h2 {
            font-size: 1.8rem;
            margin-bottom: 10px;
            color: #333;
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

        .form-group label .required {
            color: #ef4444;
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

        .form-group input.error,
        .form-group select.error {
            border-color: #ef4444;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .datetime-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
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
            margin-top: 20px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .booking-container {
                grid-template-columns: 1fr;
            }

            .info-sidebar {
                order: 2;
            }

            .booking-form-container {
                order: 1;
            }
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .datetime-group {
                grid-template-columns: 1fr;
            }

            .booking-form-container {
                padding: 30px 20px;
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
                    <li><a href="workforce.php" class="nav-link">Workforce</a></li>
                    <li><a href="about.php" class="nav-link">About</a></li>
                    <li><a href="contact.php" class="nav-link">Contact</a></li>
                </ul>
                
                <div class="nav-buttons">
                    <a href="booking.php" class="btn btn-primary active">Book Service</a>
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
            <h1 data-aos="fade-up">Book a Service</h1>
            <p data-aos="fade-up" data-aos-delay="100">Schedule an appointment with our professionals</p>
        </div>
    </section>

    <!-- Booking Section -->
    <section class="booking-section">
        <div class="container">
            <?php if($error): ?>
                <div class="alert alert-error" data-aos="fade-down">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="booking-container">
                <!-- Info Sidebar -->
                <div class="info-sidebar" data-aos="fade-right">
                    <h2><i class="fas fa-info-circle"></i> Booking Information</h2>
                    
                    <?php if($selected_worker): ?>
                    <div class="worker-card">
                        <h3><i class="fas fa-user-tie"></i> Selected Professional</h3>
                        <p><strong><?php echo htmlspecialchars($selected_worker['full_name']); ?></strong></p>
                        <p><i class="fas fa-briefcase"></i> <?php echo htmlspecialchars($selected_worker['profession']); ?></p>
                        <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($selected_worker['phone']); ?></p>
                        <?php if($selected_worker['verified']): ?>
                            <p><i class="fas fa-check-circle"></i> Verified Professional</p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="info-content">
                            <h3>Fast Response</h3>
                            <p>We'll contact you within 24 hours to confirm your booking and discuss details.</p>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="info-content">
                            <h3>Free Consultation</h3>
                            <p>Initial consultation and quote are completely free with no obligation.</p>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="info-content">
                            <h3>Quality Guaranteed</h3>
                            <p>All our work is backed by our satisfaction guarantee and warranty.</p>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div class="info-content">
                            <h3>Need Help?</h3>
                            <p>Call us at <a href="tel:<?php echo SITE_PHONE; ?>"><?php echo SITE_PHONE; ?></a><br>Email: <a href="mailto:<?php echo SITE_EMAIL; ?>"><?php echo SITE_EMAIL; ?></a></p>
                        </div>
                    </div>
                </div>

                <!-- Booking Form -->
                <div class="booking-form-container" data-aos="fade-left">
                    <h2>Schedule Your Service</h2>
                    <p class="form-subtitle">Fill out the form below and we'll get back to you shortly.</p>

                    <form method="POST" id="bookingForm">
                        <?php if($selected_worker): ?>
                            <input type="hidden" name="worker_id" value="<?php echo $selected_worker['id']; ?>">
                        <?php endif; ?>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Full Name <span class="required">*</span></label>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                            </div>

                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Phone Number <span class="required">*</span></label>
                                <input type="tel" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                            </div>

                            <div class="form-group">
                                <label>Service Type <span class="required">*</span></label>
                                <select name="service" required>
                                    <option value="">Select a service</option>
                                    <option value="Technology Sales" <?php echo ($selected_service == 'Technology Sales' || (isset($_POST['service']) && $_POST['service'] == 'Technology Sales')) ? 'selected' : ''; ?>>Technology Sales</option>
                                    <option value="Repairs & Maintenance" <?php echo ($selected_service == 'Repairs & Maintenance' || (isset($_POST['service']) && $_POST['service'] == 'Repairs & Maintenance')) ? 'selected' : ''; ?>>Repairs & Maintenance</option>
                                    <option value="Security Systems" <?php echo ($selected_service == 'Security Systems' || (isset($_POST['service']) && $_POST['service'] == 'Security Systems')) ? 'selected' : ''; ?>>Security Systems</option>
                                    <option value="Workforce Solutions" <?php echo ($selected_service == 'Workforce Solutions' || (isset($_POST['service']) && $_POST['service'] == 'Workforce Solutions')) ? 'selected' : ''; ?>>Workforce Solutions</option>
                                </select>
                            </div>
                        </div>

                        <div class="datetime-group">
                            <div class="form-group">
                                <label>Preferred Date <span class="required">*</span></label>
                                <input type="date" name="date" value="<?php echo htmlspecialchars($_POST['date'] ?? date('Y-m-d', strtotime('+1 day'))); ?>" min="<?php echo date('Y-m-d'); ?>" required>
                            </div>

                            <div class="form-group">
                                <label>Preferred Time <span class="required">*</span></label>
                                <select name="time" required>
                                    <option value="">Select time</option>
                                    <?php foreach($time_slots as $value => $label): ?>
                                        <option value="<?php echo $value; ?>" <?php echo (isset($_POST['time']) && $_POST['time'] == $value) ? 'selected' : ''; ?>>
                                            <?php echo $label; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Service Address</label>
                            <input type="text" name="address" value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>" placeholder="Street address, city, zip code">
                        </div>

                        <div class="form-group">
                            <label>Additional Details</label>
                            <textarea name="details" placeholder="Tell us more about your requirements..."><?php echo htmlspecialchars($_POST['details'] ?? ''); ?></textarea>
                        </div>

                        <button type="submit" name="booking_submit" class="btn-submit">
                            <i class="fas fa-calendar-check"></i>
                            Confirm Booking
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

        // Set minimum date to today
        const dateInput = document.querySelector('input[type="date"]');
        if(dateInput) {
            const today = new Date().toISOString().split('T')[0];
            dateInput.setAttribute('min', today);
        }

        // Form validation
        document.getElementById('bookingForm')?.addEventListener('submit', function(e) {
            const name = this.querySelector('[name="name"]').value.trim();
            const phone = this.querySelector('[name="phone"]').value.trim();
            const service = this.querySelector('[name="service"]').value;
            const date = this.querySelector('[name="date"]').value;
            const time = this.querySelector('[name="time"]').value;
            
            if(!name || !phone || !service || !date || !time) {
                e.preventDefault();
                alert('Please fill in all required fields marked with *');
            }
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