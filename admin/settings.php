<?php
session_start();
include '../includes/db.php';
include '../config/config.php';
include '../utils/helpers.php';

// Check if logged in and has super_admin role
if(!isset($_SESSION['admin']) || $_SESSION['admin_role'] !== 'super_admin') {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success = '';

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    if(isset($_POST['save_settings'])) {
        $settings = [
            'site_name' => $_POST['site_name'] ?? SITE_NAME,
            'site_email' => $_POST['site_email'] ?? SITE_EMAIL,
            'site_phone' => $_POST['site_phone'] ?? SITE_PHONE,
            'site_address' => $_POST['site_address'] ?? SITE_ADDRESS,
            'currency' => $_POST['currency'] ?? '$',
            'currency_code' => $_POST['currency_code'] ?? 'USD',
            'facebook_url' => $_POST['facebook_url'] ?? '',
            'twitter_url' => $_POST['twitter_url'] ?? '',
            'instagram_url' => $_POST['instagram_url'] ?? '',
            'linkedin_url' => $_POST['linkedin_url'] ?? '',
            'items_per_page' => $_POST['items_per_page'] ?? '12',
            'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0',
            'registration_enabled' => isset($_POST['registration_enabled']) ? '1' : '0',
        ];
        
        try {
            foreach($settings as $key => $value) {
                $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = ?");
                $stmt->execute([$key, $value, $value]);
            }
            
            logActivity($pdo, $_SESSION['admin_id'], 'settings_updated', 'Updated site settings');
            $success = "Settings saved successfully!";
            
        } catch(PDOException $e) {
            $error = "Failed to save settings: " . $e->getMessage();
        }
    }
}

// Fetch current settings
$settings = [];
$stmt = $pdo->query("SELECT * FROM settings");
while($row = $stmt->fetch()) {
    $settings[$row['key']] = $row['value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Shiatech Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #f4f6f9;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .logo h1 {
            font-size: 1.8rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 16px;
            border-radius: 5px;
            text-decoration: none;
        }

        .sidebar {
            width: 260px;
            background: white;
            height: calc(100vh - 70px);
            position: fixed;
            top: 70px;
            left: 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-item {
            padding: 12px 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #555;
            text-decoration: none;
            border-left: 3px solid transparent;
        }

        .menu-item:hover, .menu-item.active {
            background: #f0f2f5;
            color: #667eea;
            border-left-color: #667eea;
        }

        .main-content {
            margin-left: 260px;
            margin-top: 70px;
            padding: 30px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .settings-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .settings-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
        }

        .settings-header h2 {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .settings-body {
            padding: 30px;
        }

        .settings-section {
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 1px solid #e2e8f0;
        }

        .settings-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .section-title {
            font-size: 1.3rem;
            color: #333;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: #667eea;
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
            color: #4a5568;
            font-weight: 500;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input {
            width: auto;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 1rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .form-actions {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #e2e8f0;
            text-align: right;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }

        .info-box {
            background: #e6f7ff;
            border: 1px solid #91d5ff;
            color: #0050b3;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .form-actions {
                text-align: center;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">
            <h1>Shiatech Admin</h1>
        </div>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin']); ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </header>

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-menu">
            <a href="dashboard.php" class="menu-item">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="products.php" class="menu-item">
                <i class="fas fa-box"></i>
                <span>Products</span>
            </a>
            <a href="orders.php" class="menu-item">
                <i class="fas fa-shopping-cart"></i>
                <span>Orders</span>
            </a>
            <a href="workers.php" class="menu-item">
                <i class="fas fa-users"></i>
                <span>Workers</span>
            </a>
            <a href="messages.php" class="menu-item">
                <i class="fas fa-envelope"></i>
                <span>Messages</span>
            </a>
            <a href="bookings.php" class="menu-item">
                <i class="fas fa-calendar-check"></i>
                <span>Bookings</span>
            </a>
            <a href="profile.php" class="menu-item">
                <i class="fas fa-user-circle"></i>
                <span>My Profile</span>
            </a>
            <a href="settings.php" class="menu-item active">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1>
                <i class="fas fa-cog"></i>
                Site Settings
            </h1>
        </div>

        <div class="info-box">
            <i class="fas fa-info-circle"></i>
            These settings affect the entire website. Changes will take effect immediately.
        </div>

        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="settings-container">
            <div class="settings-header">
                <h2><i class="fas fa-sliders-h"></i> Configure Website Settings</h2>
            </div>
            <div class="settings-body">
                <form method="POST">
                    <!-- General Settings -->
                    <div class="settings-section">
                        <h3 class="section-title">
                            <i class="fas fa-globe"></i>
                            General Settings
                        </h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Site Name</label>
                                <input type="text" name="site_name" value="<?php echo htmlspecialchars($settings['site_name'] ?? SITE_NAME); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Site Email</label>
                                <input type="email" name="site_email" value="<?php echo htmlspecialchars($settings['site_email'] ?? SITE_EMAIL); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="text" name="site_phone" value="<?php echo htmlspecialchars($settings['site_phone'] ?? SITE_PHONE); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Items Per Page</label>
                                <input type="number" name="items_per_page" value="<?php echo htmlspecialchars($settings['items_per_page'] ?? '12'); ?>" min="5" max="100">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Site Address</label>
                            <textarea name="site_address"><?php echo htmlspecialchars($settings['site_address'] ?? SITE_ADDRESS); ?></textarea>
                        </div>
                    </div>

                    <!-- Currency Settings -->
                    <div class="settings-section">
                        <h3 class="section-title">
                            <i class="fas fa-dollar-sign"></i>
                            Currency Settings
                        </h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Currency Symbol</label>
                                <input type="text" name="currency" value="<?php echo htmlspecialchars($settings['currency'] ?? '$'); ?>" maxlength="5" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Currency Code</label>
                                <input type="text" name="currency_code" value="<?php echo htmlspecialchars($settings['currency_code'] ?? 'USD'); ?>" maxlength="3" required>
                            </div>
                        </div>
                    </div>

                    <!-- Social Media Links -->
                    <div class="settings-section">
                        <h3 class="section-title">
                            <i class="fas fa-share-alt"></i>
                            Social Media Links
                        </h3>
                        
                        <div class="form-group">
                            <label>Facebook URL</label>
                            <input type="url" name="facebook_url" value="<?php echo htmlspecialchars($settings['facebook_url'] ?? ''); ?>" placeholder="https://facebook.com/...">
                        </div>
                        
                        <div class="form-group">
                            <label>Twitter URL</label>
                            <input type="url" name="twitter_url" value="<?php echo htmlspecialchars($settings['twitter_url'] ?? ''); ?>" placeholder="https://twitter.com/...">
                        </div>
                        
                        <div class="form-group">
                            <label>Instagram URL</label>
                            <input type="url" name="instagram_url" value="<?php echo htmlspecialchars($settings['instagram_url'] ?? ''); ?>" placeholder="https://instagram.com/...">
                        </div>
                        
                        <div class="form-group">
                            <label>LinkedIn URL</label>
                            <input type="url" name="linkedin_url" value="<?php echo htmlspecialchars($settings['linkedin_url'] ?? ''); ?>" placeholder="https://linkedin.com/company/...">
                        </div>
                    </div>

                    <!-- Site Status -->
                    <div class="settings-section">
                        <h3 class="section-title">
                            <i class="fas fa-power-off"></i>
                            Site Status
                        </h3>
                        
                        <div class="form-group checkbox-group">
                            <input type="checkbox" name="maintenance_mode" id="maintenance_mode" <?php echo ($settings['maintenance_mode'] ?? '0') == '1' ? 'checked' : ''; ?>>
                            <label for="maintenance_mode">Enable Maintenance Mode</label>
                        </div>
                        
                        <div class="form-group checkbox-group">
                            <input type="checkbox" name="registration_enabled" id="registration_enabled" <?php echo ($settings['registration_enabled'] ?? '1') == '1' ? 'checked' : ''; ?>>
                            <label for="registration_enabled">Allow New Registrations</label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="save_settings" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Save All Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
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