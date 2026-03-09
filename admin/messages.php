<?php
session_start();
include '../includes/db.php';

if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$message = '';
$error = '';

// Check if is_read column exists
$isReadColumnExists = false;
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM messages LIKE 'is_read'");
    if($stmt->fetch()) {
        $isReadColumnExists = true;
    } else {
        // Add the column if it doesn't exist
        $pdo->exec("ALTER TABLE messages ADD COLUMN is_read TINYINT(1) DEFAULT 0 AFTER message");
        $isReadColumnExists = true;
        $message = "Database updated: Added is_read column";
    }
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Mark as read
if(isset($_GET['mark_read']) && $isReadColumnExists) {
    try {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
        $stmt->execute([$_GET['mark_read']]);
        $message = "Message marked as read";
    } catch(PDOException $e) {
        $error = "Failed to update message: " . $e->getMessage();
    }
}

// Mark all as read
if(isset($_GET['mark_all_read']) && $isReadColumnExists) {
    try {
        $pdo->exec("UPDATE messages SET is_read = 1 WHERE is_read = 0 OR is_read IS NULL");
        $message = "All messages marked as read";
    } catch(PDOException $e) {
        $error = "Failed to update messages: " . $e->getMessage();
    }
}

// Delete message
if(isset($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $message = "Message deleted successfully";
    } catch(PDOException $e) {
        $error = "Failed to delete message: " . $e->getMessage();
    }
}

// Delete all read messages
if(isset($_GET['delete_read']) && $isReadColumnExists) {
    try {
        $pdo->exec("DELETE FROM messages WHERE is_read = 1");
        $message = "All read messages deleted";
    } catch(PDOException $e) {
        $error = "Failed to delete messages: " . $e->getMessage();
    }
}

// Fetch messages with filters
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

$query = "SELECT * FROM messages WHERE 1=1";
$params = [];

if($isReadColumnExists) {
    if($filter === 'unread') {
        $query .= " AND (is_read = 0 OR is_read IS NULL)";
    } elseif($filter === 'read') {
        $query .= " AND is_read = 1";
    }
}

if(!empty($search)) {
    $query .= " AND (name LIKE ? OR email LIKE ? OR phone LIKE ? OR message LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$messages = $stmt->fetchAll();

// Get counts with error handling
$total_messages = 0;
$unread_count = 0;

try {
    $total_messages = $pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
    
    if($isReadColumnExists) {
        $unread_count = $pdo->query("SELECT COUNT(*) FROM messages WHERE is_read = 0 OR is_read IS NULL")->fetchColumn() ?: 0;
    }
} catch(PDOException $e) {
    $error = "Error getting counts: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Shiatech Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #f8fafc;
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
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .logo h1 {
            font-size: 1.8rem;
            font-weight: 700;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .user-name {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255,255,255,0.1);
            padding: 0.5rem 1rem;
            border-radius: 50px;
        }

        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        .sidebar {
            width: 280px;
            background: white;
            height: calc(100vh - 70px);
            position: fixed;
            top: 70px;
            left: 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            overflow-y: auto;
            transition: all 0.3s;
        }

        .sidebar-menu {
            padding: 1.5rem 0;
        }

        .menu-item {
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            color: #64748b;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }

        .menu-item i {
            width: 24px;
            font-size: 1.2rem;
        }

        .menu-item:hover, .menu-item.active {
            background: #f1f5f9;
            color: #667eea;
            border-left-color: #667eea;
        }

        .main-content {
            margin-left: 280px;
            margin-top: 70px;
            padding: 2rem;
            min-height: calc(100vh - 70px);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .page-header h1 {
            font-size: 2rem;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-outline {
            background: white;
            border: 1px solid #e2e8f0;
            color: #64748b;
        }

        .btn-outline:hover {
            border-color: #667eea;
            color: #667eea;
        }

        .btn-danger {
            background: #f56565;
            color: white;
        }

        .btn-danger:hover {
            background: #e53e3e;
            transform: translateY(-2px);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            border: 1px solid #f1f5f9;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: #64748b;
            font-size: 0.9rem;
        }

        .filter-bar {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            border: 1px solid #f1f5f9;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: flex-end;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #64748b;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .messages-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 1.5rem;
        }

        .message-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #f1f5f9;
            overflow: hidden;
            transition: all 0.3s;
        }

        .message-card.unread {
            border-left: 4px solid #667eea;
            background: #f0f4ff;
        }

        .message-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.05);
        }

        .message-header {
            padding: 1.5rem;
            background: #f8fafc;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .sender-info h3 {
            color: #0f172a;
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .sender-info .email {
            color: #64748b;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .message-date {
            color: #94a3b8;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .unread-badge {
            background: #667eea;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .message-body {
            padding: 1.5rem;
        }

        .contact-info {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px dashed #f1f5f9;
            flex-wrap: wrap;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #64748b;
            font-size: 0.9rem;
        }

        .contact-item i {
            color: #667eea;
            width: 16px;
        }

        .message-content {
            color: #334155;
            line-height: 1.6;
            max-height: 150px;
            overflow-y: auto;
            padding-right: 0.5rem;
        }

        .message-content::-webkit-scrollbar {
            width: 4px;
        }

        .message-content::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        .message-footer {
            padding: 1rem 1.5rem;
            background: #f8fafc;
            border-top: 1px solid #f1f5f9;
            display: flex;
            justify-content: flex-end;
            gap: 0.5rem;
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: slideIn 0.3s;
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

        .db-warning {
            background: #fff3cd;
            color: #856404;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid #ffeeba;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .db-warning a {
            color: #856404;
            font-weight: 600;
            margin-left: auto;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .menu-toggle {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            display: none;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1001;
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 1rem;
            }

            .messages-grid {
                grid-template-columns: 1fr;
            }

            .filter-bar {
                flex-direction: column;
            }

            .filter-group {
                width: 100%;
            }

            .page-header {
                flex-direction: column;
                align-items: stretch;
            }

            .header-actions {
                flex-direction: column;
            }

            .header-actions .btn {
                width: 100%;
                justify-content: center;
            }

            .menu-toggle {
                display: block;
            }

            .user-name span {
                display: none;
            }

            .logo h1 {
                font-size: 1.2rem;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .message-header {
                flex-direction: column;
                gap: 0.5rem;
            }

            .message-footer {
                flex-direction: column;
            }

            .message-footer .btn {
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
        <button class="menu-toggle" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <div class="user-info">
            <div class="user-name">
                <i class="fas fa-user-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['admin']); ?></span>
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
            <a href="messages.php" class="menu-item active">
                <i class="fas fa-envelope"></i>
                <span>Messages</span>
            </a>
            <a href="bookings.php" class="menu-item">
                <i class="fas fa-calendar-check"></i>
                <span>Bookings</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="fas fa-envelope"></i>
                Messages
                <?php if($isReadColumnExists && $unread_count > 0): ?>
                    <span style="background: #f56565; color: white; padding: 0.25rem 1rem; border-radius: 50px; font-size: 1rem;">
                        <?php echo $unread_count; ?> unread
                    </span>
                <?php endif; ?>
            </h1>
            <div class="header-actions" style="display: flex; gap: 1rem;">
                <?php if($isReadColumnExists && $unread_count > 0): ?>
                    <a href="?mark_all_read=1" class="btn btn-primary" onclick="return confirm('Mark all messages as read?')">
                        <i class="fas fa-check-double"></i>
                        Mark All Read
                    </a>
                <?php endif; ?>
                <?php if($isReadColumnExists): ?>
                <a href="?delete_read=1" class="btn btn-danger" onclick="return confirm('Delete all read messages?')">
                    <i class="fas fa-trash"></i>
                    Clear Read
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Database Warning (if column missing) -->
        <?php if(!$isReadColumnExists): ?>
        <div class="db-warning">
            <i class="fas fa-info-circle"></i>
            <span>The database is missing the 'is_read' column. Some features are limited.</span>
            <a href="#" onclick="fixDatabase(); return false;" style="color: #856404; font-weight: 600;">Click here to fix automatically</a>
        </div>
        <?php endif; ?>

        <!-- Alerts -->
        <?php if($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_messages; ?></div>
                <div class="stat-label">Total Messages</div>
            </div>
            <?php if($isReadColumnExists): ?>
            <div class="stat-card">
                <div class="stat-number"><?php echo $unread_count; ?></div>
                <div class="stat-label">Unread</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_messages - $unread_count; ?></div>
                <div class="stat-label">Read</div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Filter Bar -->
        <form method="GET" class="filter-bar">
            <div class="filter-group">
                <label>Search</label>
                <input type="text" name="search" placeholder="Name, email, phone, message..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <?php if($isReadColumnExists): ?>
            <div class="filter-group">
                <label>Filter</label>
                <select name="filter">
                    <option value="all" <?php echo $filter == 'all' ? 'selected' : ''; ?>>All Messages</option>
                    <option value="unread" <?php echo $filter == 'unread' ? 'selected' : ''; ?>>Unread Only</option>
                    <option value="read" <?php echo $filter == 'read' ? 'selected' : ''; ?>>Read Only</option>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="filter-actions" style="display: flex; gap: 0.5rem;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                    Search
                </button>
                <a href="messages.php" class="btn btn-outline">
                    <i class="fas fa-times"></i>
                    Clear
                </a>
            </div>
        </form>

        <!-- Messages Grid -->
        <div class="messages-grid">
            <?php foreach($messages as $msg): ?>
            <div class="message-card <?php echo ($isReadColumnExists && isset($msg['is_read']) && !$msg['is_read']) ? 'unread' : ''; ?>">
                <div class="message-header">
                    <div class="sender-info">
                        <h3>
                            <?php echo htmlspecialchars($msg['name']); ?>
                            <?php if($isReadColumnExists && isset($msg['is_read']) && !$msg['is_read']): ?>
                                <span class="unread-badge">New</span>
                            <?php endif; ?>
                        </h3>
                        <div class="email">
                            <i class="fas fa-envelope"></i>
                            <?php echo htmlspecialchars($msg['email']); ?>
                        </div>
                    </div>
                    <div class="message-date">
                        <i class="fas fa-clock"></i>
                        <?php echo date('M d, Y', strtotime($msg['created_at'])); ?>
                    </div>
                </div>
                
                <div class="message-body">
                    <div class="contact-info">
                        <?php if(!empty($msg['phone'])): ?>
                        <div class="contact-item">
                            <i class="fas fa-phone"></i>
                            <?php echo htmlspecialchars($msg['phone']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="message-content">
                        <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                    </div>
                </div>
                
                <div class="message-footer">
                    <?php if($isReadColumnExists && isset($msg['is_read']) && !$msg['is_read']): ?>
                    <a href="?mark_read=<?php echo $msg['id']; ?>" class="btn btn-primary">
                        <i class="fas fa-check"></i>
                        Mark Read
                    </a>
                    <?php endif; ?>
                    
                    <a href="?delete=<?php echo $msg['id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this message?')">
                        <i class="fas fa-trash"></i>
                        Delete
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if(empty($messages)): ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 3rem; background: white; border-radius: 16px;">
                <i class="fas fa-envelope-open" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                <p style="color: #64748b;">No messages found</p>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }

        function fixDatabase() {
            if(confirm('This will add the missing is_read column to your database. Continue?')) {
                fetch('update_database.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'fix=messages'
                })
                .then(response => response.text())
                .then(data => {
                    alert('Database fixed! Refreshing page...');
                    window.location.reload();
                })
                .catch(error => {
                    alert('Error fixing database. Please run the SQL manually.');
                });
            }
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.3s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);

        // Check screen size for responsive menu
        function checkScreenSize() {
            const menuToggle = document.querySelector('.menu-toggle');
            if(window.innerWidth <= 768) {
                menuToggle.style.display = 'block';
            } else {
                menuToggle.style.display = 'none';
                document.getElementById('sidebar').classList.remove('active');
            }
        }

        window.addEventListener('load', checkScreenSize);
        window.addEventListener('resize', checkScreenSize);

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const menuToggle = document.querySelector('.menu-toggle');
            
            if(window.innerWidth <= 768) {
                if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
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