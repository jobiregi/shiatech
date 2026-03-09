<?php
// admin/includes/auth.php
// Enhanced authentication with strict user control

// Check if session is already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../utils/helpers.php';

// Define allowed admins (ONLY these two can access)
define('ALLOWED_ADMINS', serialize([
    'superadmin',  // First allowed user
    'manager'      // Second allowed user
]));

// Login attempt tracking for brute force protection
define('MAX_LOGIN_ATTEMPTS', 3);
define('LOCKOUT_TIME', 900); // 15 minutes in seconds

/**
 * Check if user is allowed to login (restricted to exactly two users)
 */
function isAllowedUser($username) {
    $allowed = unserialize(ALLOWED_ADMINS);
    return in_array($username, $allowed);
}

/**
 * Track failed login attempts
 */
function trackLoginAttempt($username, $ip) {
    global $pdo;
    
    try {
        // Create login_attempts table if not exists
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS login_attempts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(100),
                ip_address VARCHAR(45),
                attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // Log the attempt
        $stmt = $pdo->prepare("INSERT INTO login_attempts (username, ip_address) VALUES (?, ?)");
        $stmt->execute([$username, $ip]);
        
        // Clean old attempts
        $pdo->exec("DELETE FROM login_attempts WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 1 HOUR)");
        
    } catch(PDOException $e) {
        // Silently fail - don't break login
    }
}

/**
 * Check if IP is locked out
 */
function isIpLocked($ip) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM login_attempts 
            WHERE ip_address = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL ? SECOND)
        ");
        $stmt->execute([$ip, LOCKOUT_TIME]);
        $attempts = $stmt->fetchColumn();
        
        return $attempts >= MAX_LOGIN_ATTEMPTS;
    } catch(PDOException $e) {
        return false; // If table doesn't exist, don't lock
    }
}

/**
 * Check if current session is valid
 */
function isSessionValid() {
    if (!isset($_SESSION['admin']) || !isset($_SESSION['login_time']) || !isset($_SESSION['ip_address'])) {
        return false;
    }
    
    // Check session timeout (30 minutes)
    if (time() - $_SESSION['login_time'] > 1800) {
        session_destroy();
        return false;
    }
    
    // Check if IP changed (prevents session hijacking)
    if ($_SESSION['ip_address'] !== ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0')) {
        session_destroy();
        return false;
    }
    
    // Check if user agent changed (additional security)
    if ($_SESSION['user_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
        session_destroy();
        return false;
    }
    
    return true;
}

/**
 * Enhanced login function with strict user control
 */
function authenticateUser($username, $password) {
    global $pdo;
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    
    // Check if IP is locked out
    if (isIpLocked($ip)) {
        return [
            'success' => false,
            'message' => 'Too many failed attempts. Please try again after 15 minutes.'
        ];
    }
    
    // First, check if this is an allowed user (only two people)
    if (!isAllowedUser($username)) {
        trackLoginAttempt($username, $ip);
        return [
            'success' => false,
            'message' => 'Access denied. You are not authorized to access this system.'
        ];
    }
    
    // Fetch user from database
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? AND status = 'active'");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        // Successful login - clear attempts for this IP
        try {
            $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?")->execute([$ip]);
        } catch(Exception $e) {}
        
        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);
        
        // Set session with proper timeout
        $_SESSION['admin'] = $user['username'];
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['admin_role'] = $user['role'];
        $_SESSION['login_time'] = time();
        $_SESSION['ip_address'] = $ip;
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Log the login
        logActivity($pdo, $user['id'], 'admin_login', "Successful login from IP: $ip");
        
        return [
            'success' => true,
            'user' => $user
        ];
    } else {
        // Failed login - track it
        trackLoginAttempt($username, $ip);
        
        logActivity($pdo, null, 'failed_login', "Failed login attempt for user: $username from IP: $ip");
        
        return [
            'success' => false,
            'message' => 'Invalid username or password'
        ];
    }
}

/**
 * Require authentication with strict user check
 */
function requireAuth() {
    if (!isSessionValid()) {
        header("Location: login.php?timeout=1");
        exit;
    }
    
    // Double-check this is still an allowed user
    if (!isAllowedUser($_SESSION['admin'])) {
        session_destroy();
        header("Location: login.php?unauthorized=1");
        exit;
    }
}

/**
 * Get remaining login attempts for an IP
 */
function getRemainingAttempts($ip) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM login_attempts 
            WHERE ip_address = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
        ");
        $stmt->execute([$ip]);
        $attempts = $stmt->fetchColumn();
        return max(0, MAX_LOGIN_ATTEMPTS - $attempts);
    } catch(Exception $e) {
        return MAX_LOGIN_ATTEMPTS;
    }
}
?>