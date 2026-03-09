<?php
session_start();
include '../includes/db.php';
include '../config/config.php';
include '../utils/helpers.php';

// Check if logged in
if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// Get admin details
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

$error = '';
$success = '';

// Update profile
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if(empty($full_name) || empty($email)) {
        $error = "All fields are required";
    } elseif(!validateEmail($email)) {
        $error = "Invalid email format";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE admins SET full_name = ?, email = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $_SESSION['admin_id']]);
            
            $_SESSION['admin_name'] = $full_name;
            $success = "Profile updated successfully!";
            
            // Refresh admin data
            $stmt->execute([$_SESSION['admin_id']]);
            $admin = $stmt->fetch();
            
            logActivity($pdo, $_SESSION['admin_id'], 'profile_updated', 'Updated profile information');
            
        } catch(PDOException $e) {
            $error = "Failed to update profile: " . $e->getMessage();
        }
    }
}

// Change password
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if(empty($current) || empty($new) || empty($confirm)) {
        $error = "All password fields are required";
    } elseif($new !== $confirm) {
        $error = "New passwords do not match";
    } elseif(strlen($new) < 6) {
        $error = "Password must be at least 6 characters";
    } elseif(!password_verify($current, $admin['password'])) {
        $error = "Current password is incorrect";
    } else {
        try {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $_SESSION['admin_id']]);
            
            $success = "Password changed successfully!";
            logActivity($pdo, $_SESSION['admin_id'], 'password_changed', 'Changed password');
            
        } catch(PDOException $e) {
            $error = "Failed to change password: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Shiatech Admin</title>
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

        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 30px;
            flex-wrap: wrap;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
        }

        .profile-info h2 {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .profile-info p {
            opacity: 0.9;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .profile-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }

        .card-header h3 {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-body {
            padding: 30px;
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

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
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

        .info-row {
            display: flex;
            padding: 15px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .info-label {
            width: 120px;
            color: #64748b;
        }

        .info-value {
            flex: 1;
            color: #1e293b;
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }

            .profile-header {
                flex-direction: column;
                text-align: center;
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
            <a href="profile.php" class="menu-item active">
                <i class="fas fa-user-circle"></i>
                <span>My Profile</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div class="profile-header">
            <div class="profile-avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="profile-info">
                <h2><?php echo htmlspecialchars($admin['full_name'] ?? $admin['username']); ?></h2>
                <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($admin['email'] ?? 'No email'); ?></p>
                <p><i class="fas fa-user-tag"></i> Role: <?php echo ucfirst($admin['role']); ?></p>
            </div>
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

        <div class="profile-grid">
            <!-- Edit Profile Form -->
            <div class="profile-card">
                <div class="card-header">
                    <h3><i class="fas fa-user-edit"></i> Edit Profile</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" value="<?php echo htmlspecialchars($admin['username']); ?>" disabled>
                            <small style="color: #666;">Username cannot be changed</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($admin['full_name'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($admin['email'] ?? ''); ?>" required>
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Update Profile
                        </button>
                    </form>
                </div>
            </div>

            <!-- Change Password Form -->
            <div class="profile-card">
                <div class="card-header">
                    <h3><i class="fas fa-key"></i> Change Password</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-group">
                            <label>Current Password</label>
                            <input type="password" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" required>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn btn-primary">
                            <i class="fas fa-key"></i>
                            Change Password
                        </button>
                    </form>
                </div>
            </div>

            <!-- Account Information -->
            <div class="profile-card" style="grid-column: 1/-1;">
                <div class="card-header">
                    <h3><i class="fas fa-info-circle"></i> Account Information</h3>
                </div>
                <div class="card-body">
                    <div class="info-row">
                        <span class="info-label">Account ID:</span>
                        <span class="info-value">#<?php echo str_pad($admin['id'], 5, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Username:</span>
                        <span class="info-value"><?php echo htmlspecialchars($admin['username']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Role:</span>
                        <span class="info-value"><?php echo ucfirst($admin['role']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Member Since:</span>
                        <span class="info-value"><?php echo date('F d, Y', strtotime($admin['created_at'])); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Last Login:</span>
                        <span class="info-value"><?php echo $admin['last_login'] ? date('F d, Y h:i A', strtotime($admin['last_login'])) : 'Never'; ?></span>
                    </div>
                </div>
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