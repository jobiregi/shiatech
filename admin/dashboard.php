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

// Get counts for dashboard
$stats = [
    'products' => $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn(),
    'orders' => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'workers' => $pdo->query("SELECT COUNT(*) FROM workers")->fetchColumn(),
    'messages' => $pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn(),
    'bookings' => $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn(),
    'unread_messages' => $pdo->query("SELECT COUNT(*) FROM messages WHERE is_read = 0 OR is_read IS NULL")->fetchColumn(),
    'pending_bookings' => $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Pending'")->fetchColumn(),
    'categories' => $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
    'reviews' => $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn(),
    'subscribers' => $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers")->fetchColumn(),
    'faq' => $pdo->query("SELECT COUNT(*) FROM faq")->fetchColumn(),
    'testimonials' => $pdo->query("SELECT COUNT(*) FROM testimonials")->fetchColumn(),
];

// Get recent items
$recent_orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5")->fetchAll();
$recent_messages = $pdo->query("SELECT * FROM messages ORDER BY created_at DESC LIMIT 5")->fetchAll();
$recent_bookings = $pdo->query("SELECT * FROM bookings ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Shiatech Admin</title>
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

        /* Header */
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
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .logo h1 {
            font-size: 1.8rem;
            font-weight: 700;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-name {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.1);
            padding: 8px 16px;
            border-radius: 50px;
        }

        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 16px;
            border-radius: 50px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: white;
            height: calc(100vh - 70px);
            position: fixed;
            top: 70px;
            left: 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
            transition: all 0.3s;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-section {
            margin-bottom: 20px;
        }

        .menu-section-title {
            padding: 10px 25px;
            color: #999;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        .menu-item {
            padding: 12px 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #555;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .menu-item i {
            width: 20px;
            font-size: 1.1rem;
        }

        .menu-item:hover {
            background: #f0f2f5;
            color: #667eea;
        }

        .menu-item.active {
            background: #f0f2f5;
            color: #667eea;
            border-left-color: #667eea;
        }

        .badge {
            margin-left: auto;
            background: #f56565;
            color: white;
            padding: 2px 8px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            margin-top: 70px;
            padding: 30px;
            min-height: calc(100vh - 70px);
        }

        /* Welcome Card */
        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .welcome-card h2 {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .welcome-card p {
            opacity: 0.9;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .stat-info h3 {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-info .number {
            color: #333;
            font-size: 2.2rem;
            font-weight: 700;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon i {
            font-size: 2rem;
            color: #667eea;
        }

        /* Recent Sections Grid */
        .recent-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .recent-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h3 {
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .view-all {
            color: white;
            text-decoration: none;
            font-size: 0.9rem;
            opacity: 0.9;
            transition: opacity 0.3s;
        }

        .view-all:hover {
            opacity: 1;
        }

        .recent-list {
            padding: 15px;
        }

        .recent-item {
            padding: 12px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .recent-item:last-child {
            border-bottom: none;
        }

        .item-info h4 {
            color: #333;
            font-size: 1rem;
            margin-bottom: 4px;
        }

        .item-info p {
            color: #666;
            font-size: 0.85rem;
        }

        .item-date {
            color: #999;
            font-size: 0.8rem;
        }

        .badge-status {
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-info {
            background: #cce5ff;
            color: #004085;
        }

        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-top: 30px;
        }

        .quick-actions h3 {
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }

        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: #f8fafc;
            border-radius: 10px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
            border: 1px solid #e2e8f0;
        }

        .action-btn:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transform: translateY(-5px);
        }

        .action-btn i {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 999;
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .recent-grid {
                grid-template-columns: 1fr;
            }

            .welcome-card h2 {
                font-size: 1.5rem;
            }

            .quick-actions {
                padding: 20px;
            }

            .actions-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .actions-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Menu Toggle for Mobile */
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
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
        <button class="menu-toggle" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <div class="user-info">
            <div class="user-name">
                <i class="fas fa-user-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['admin_name'] ?? $_SESSION['admin']); ?></span>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </header>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-menu">
            <!-- Main -->
            <div class="menu-section">
                <div class="menu-section-title">Main</div>
                <a href="dashboard.php" class="menu-item active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="profile.php" class="menu-item">
                    <i class="fas fa-user-circle"></i>
                    <span>My Profile</span>
                </a>
            </div>

            <!-- Shop Management -->
            <div class="menu-section">
                <div class="menu-section-title">Shop Management</div>
                <a href="products.php" class="menu-item">
                    <i class="fas fa-box"></i>
                    <span>Products</span>
                    <?php if($stats['products'] > 0): ?>
                        <span class="badge"><?php echo $stats['products']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="categories.php" class="menu-item">
                    <i class="fas fa-tags"></i>
                    <span>Categories</span>
                    <?php if($stats['categories'] > 0): ?>
                        <span class="badge"><?php echo $stats['categories']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="orders.php" class="menu-item">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Orders</span>
                    <?php if($stats['orders'] > 0): ?>
                        <span class="badge"><?php echo $stats['orders']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="reviews.php" class="menu-item">
                    <i class="fas fa-star"></i>
                    <span>Reviews</span>
                    <?php if($stats['reviews'] > 0): ?>
                        <span class="badge"><?php echo $stats['reviews']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="coupons.php" class="menu-item">
                    <i class="fas fa-ticket-alt"></i>
                    <span>Coupons</span>
                </a>
            </div>

            <!-- Services -->
            <div class="menu-section">
                <div class="menu-section-title">Services</div>
                <a href="workers.php" class="menu-item">
                    <i class="fas fa-users"></i>
                    <span>Workers</span>
                    <?php if($stats['workers'] > 0): ?>
                        <span class="badge"><?php echo $stats['workers']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="bookings.php" class="menu-item">
                    <i class="fas fa-calendar-check"></i>
                    <span>Bookings</span>
                    <?php if($stats['pending_bookings'] > 0): ?>
                        <span class="badge" style="background: #f59e0b;"><?php echo $stats['pending_bookings']; ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <!-- Content Management -->
            <div class="menu-section">
                <div class="menu-section-title">Content</div>
                <a href="messages.php" class="menu-item">
                    <i class="fas fa-envelope"></i>
                    <span>Messages</span>
                    <?php if($stats['unread_messages'] > 0): ?>
                        <span class="badge"><?php echo $stats['unread_messages']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="testimonials.php" class="menu-item">
                    <i class="fas fa-quote-right"></i>
                    <span>Testimonials</span>
                    <?php if($stats['testimonials'] > 0): ?>
                        <span class="badge"><?php echo $stats['testimonials']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="faq.php" class="menu-item">
                    <i class="fas fa-question-circle"></i>
                    <span>FAQ</span>
                    <?php if($stats['faq'] > 0): ?>
                        <span class="badge"><?php echo $stats['faq']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="gallery.php" class="menu-item">
                    <i class="fas fa-images"></i>
                    <span>Gallery</span>
                </a>
            </div>

            <!-- Marketing -->
            <div class="menu-section">
                <div class="menu-section-title">Marketing</div>
                <a href="newsletter.php" class="menu-item">
                    <i class="fas fa-newspaper"></i>
                    <span>Newsletter</span>
                    <?php if($stats['subscribers'] > 0): ?>
                        <span class="badge"><?php echo $stats['subscribers']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="activity-log.php" class="menu-item">
                    <i class="fas fa-history"></i>
                    <span>Activity Log</span>
                </a>
                <a href="reports.php" class="menu-item">
                    <i class="fas fa-chart-bar"></i>
                    <span>Reports</span>
                </a>
            </div>

            <!-- System -->
            <div class="menu-section">
                <div class="menu-section-title">System</div>
                <a href="settings.php" class="menu-item">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
                <a href="backup.php" class="menu-item">
                    <i class="fas fa-database"></i>
                    <span>Backup</span>
                </a>
                <a href="import.php" class="menu-item">
                    <i class="fas fa-file-import"></i>
                    <span>Import</span>
                </a>
                <a href="export.php" class="menu-item">
                    <i class="fas fa-file-export"></i>
                    <span>Export</span>
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Welcome Card -->
        <div class="welcome-card">
            <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['admin_name'] ?? $_SESSION['admin']); ?>!</h2>
            <p>Here's what's happening with your business today. Last login: <?php echo isset($_SESSION['last_login']) ? date('F d, Y h:i A', strtotime($_SESSION['last_login'])) : 'First time'; ?></p>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Products</h3>
                    <div class="number"><?php echo $stats['products']; ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-box"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Orders</h3>
                    <div class="number"><?php echo $stats['orders']; ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h3>Workers</h3>
                    <div class="number"><?php echo $stats['workers']; ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h3>Messages</h3>
                    <div class="number"><?php echo $stats['messages']; ?></div>
                    <?php if($stats['unread_messages'] > 0): ?>
                        <span style="color: #f56565; font-size: 0.8rem;"><?php echo $stats['unread_messages']; ?> unread</span>
                    <?php endif; ?>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-envelope"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h3>Bookings</h3>
                    <div class="number"><?php echo $stats['bookings']; ?></div>
                    <?php if($stats['pending_bookings'] > 0): ?>
                        <span style="color: #f59e0b; font-size: 0.8rem;"><?php echo $stats['pending_bookings']; ?> pending</span>
                    <?php endif; ?>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h3>Newsletter</h3>
                    <div class="number"><?php echo $stats['subscribers']; ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-newspaper"></i>
                </div>
            </div>
        </div>

        <!-- Recent Sections -->
        <div class="recent-grid">
            <!-- Recent Orders -->
            <div class="recent-card">
                <div class="card-header">
                    <h3><i class="fas fa-shopping-cart"></i> Recent Orders</h3>
                    <a href="orders.php" class="view-all">View All →</a>
                </div>
                <div class="recent-list">
                    <?php if(empty($recent_orders)): ?>
                        <p style="text-align: center; color: #999; padding: 20px;">No recent orders</p>
                    <?php else: ?>
                        <?php foreach($recent_orders as $order): ?>
                        <div class="recent-item">
                            <div class="item-info">
                                <h4><?php echo htmlspecialchars($order['customer_name']); ?></h4>
                                <p>Total: $<?php echo number_format($order['total'], 2); ?></p>
                            </div>
                            <div>
                                <span class="badge-status badge-<?php echo strtolower($order['status']); ?>">
                                    <?php echo $order['status']; ?>
                                </span>
                                <div class="item-date"><?php echo date('M d', strtotime($order['created_at'])); ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Messages -->
            <div class="recent-card">
                <div class="card-header">
                    <h3><i class="fas fa-envelope"></i> Recent Messages</h3>
                    <a href="messages.php" class="view-all">View All →</a>
                </div>
                <div class="recent-list">
                    <?php if(empty($recent_messages)): ?>
                        <p style="text-align: center; color: #999; padding: 20px;">No recent messages</p>
                    <?php else: ?>
                        <?php foreach($recent_messages as $msg): ?>
                        <div class="recent-item">
                            <div class="item-info">
                                <h4><?php echo htmlspecialchars($msg['name']); ?></h4>
                                <p><?php echo substr(htmlspecialchars($msg['message']), 0, 50); ?>...</p>
                            </div>
                            <div class="item-date"><?php echo date('M d', strtotime($msg['created_at'])); ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Bookings -->
            <div class="recent-card">
                <div class="card-header">
                    <h3><i class="fas fa-calendar-check"></i> Recent Bookings</h3>
                    <a href="bookings.php" class="view-all">View All →</a>
                </div>
                <div class="recent-list">
                    <?php if(empty($recent_bookings)): ?>
                        <p style="text-align: center; color: #999; padding: 20px;">No recent bookings</p>
                    <?php else: ?>
                        <?php foreach($recent_bookings as $booking): ?>
                        <div class="recent-item">
                            <div class="item-info">
                                <h4><?php echo htmlspecialchars($booking['name']); ?></h4>
                                <p><?php echo htmlspecialchars($booking['service_type']); ?></p>
                            </div>
                            <div>
                                <span class="badge-status badge-<?php echo strtolower($booking['status'] ?? 'pending'); ?>">
                                    <?php echo $booking['status'] ?? 'Pending'; ?>
                                </span>
                                <div class="item-date"><?php echo date('M d', strtotime($booking['created_at'])); ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
            <div class="actions-grid">
                <a href="product_add.php" class="action-btn">
                    <i class="fas fa-plus-circle"></i>
                    <span>Add Product</span>
                </a>
                <a href="worker_add.php" class="action-btn">
                    <i class="fas fa-user-plus"></i>
                    <span>Add Worker</span>
                </a>
                <a href="categories.php" class="action-btn">
                    <i class="fas fa-tags"></i>
                    <span>Categories</span>
                </a>
                <a href="export.php" class="action-btn">
                    <i class="fas fa-download"></i>
                    <span>Export Data</span>
                </a>
                <a href="import.php" class="action-btn">
                    <i class="fas fa-upload"></i>
                    <span>Import Data</span>
                </a>
                <a href="backup.php" class="action-btn">
                    <i class="fas fa-database"></i>
                    <span>Backup</span>
                </a>
            </div>
        </div>
    </main>

    <script>
        // Toggle sidebar on mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggle = document.querySelector('.menu-toggle');
            
            if(window.innerWidth <= 768) {
                if(!sidebar.contains(event.target) && !toggle.contains(event.target)) {
                    sidebar.classList.remove('active');
                }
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