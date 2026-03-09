<?php
// config/config.php
// Main configuration file

// Site settings
if (!defined('SITE_NAME')) define('SITE_NAME', 'Shiatech');
if (!defined('SITE_URL')) define('SITE_URL', 'http://localhost/shiatech');
if (!defined('SITE_EMAIL')) define('SITE_EMAIL', 'info@shiatech.com');
if (!defined('SITE_PHONE')) define('SITE_PHONE', '+254701906007');
if (!defined('SITE_WHATSAPP')) define('SITE_WHATSAPP', '254701906007'); // Without + for WhatsApp API
if (!defined('SITE_ADDRESS')) define('SITE_ADDRESS', '123 Business Avenue, Tech Park, New York, NY 10001');

// Upload settings
define('UPLOAD_PATH', dirname(__DIR__) . '/uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// Pagination
define('ITEMS_PER_PAGE', 12);
define('ADMIN_ITEMS_PER_PAGE', 20);

// Security
define('SALT', 'your-random-salt-here-change-this');
define('TOKEN_EXPIRY', 3600); // 1 hour

// Session
define('SESSION_NAME', 'shiatech_session');
define('SESSION_LIFETIME', 7200); // 2 hours

// Date & Time
define('DATE_FORMAT', 'M d, Y');
define('DATETIME_FORMAT', 'M d, Y h:i A');
define('TIMEZONE', 'America/New_York');

// Currency
define('CURRENCY', '$');
define('CURRENCY_CODE', 'USD');

// Email Settings
if (!defined('SMTP_HOST')) define('SMTP_HOST', 'smtp.gmail.com');
if (!defined('SMTP_PORT')) define('SMTP_PORT', 587);
if (!defined('SMTP_USER')) define('SMTP_USER', 'your-email@gmail.com');
if (!defined('SMTP_PASS')) define('SMTP_PASS', 'your-password');
if (!defined('SMTP_ENCRYPTION')) define('SMTP_ENCRYPTION', 'tls');

// Social Media Links
if (!defined('FACEBOOK_URL')) define('FACEBOOK_URL', 'https://web.facebook.com/profile.php?id=61587633745706');
if (!defined('FACEBOOK_PAGE')) define('FACEBOOK_PAGE', 'shiatechventures');
if (!defined('TWITTER_URL')) define('TWITTER_URL', 'https://twitter.com/shiatech');
if (!defined('INSTAGRAM_URL')) define('INSTAGRAM_URL', 'https://instagram.com/shiatech');
if (!defined('LINKEDIN_URL')) define('LINKEDIN_URL', 'https://linkedin.com/company/shiatech');
if (!defined('YOUTUBE_URL')) define('YOUTUBE_URL', 'https://youtube.com/@shiatech');

// WhatsApp Settings
if (!defined('WHATSAPP_API')) define('WHATSAPP_API', 'https://wa.me/' . SITE_WHATSAPP);
if (!defined('WHATSAPP_MESSAGE')) define('WHATSAPP_MESSAGE', 'Hello%20Shiatech%2C%20I%20need%20assistance%20with...');
// Cache
define('CACHE_ENABLED', false);
define('CACHE_PATH', dirname(__DIR__) . '/cache/');

// Debug mode (set to false in production)
define('DEBUG_MODE', true);

// Error reporting
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set timezone
date_default_timezone_set(TIMEZONE);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}
// API Settings
if (!defined('API_KEY')) define('API_KEY', 'shi@tech_2026_secure_key_!@#$'); // Change this in production
if (!defined('API_RATE_LIMIT')) define('API_RATE_LIMIT', 100); // Requests per hour
?>