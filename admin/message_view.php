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

// Get message ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($id === 0) {
    header("Location: messages.php");
    exit;
}

// Fetch message details
$stmt = $pdo->prepare("SELECT * FROM messages WHERE id = ?");
$stmt->execute([$id]);
$message = $stmt->fetch();

if(!$message) {
    header("Location: messages.php");
    exit;
}

// Mark as read
if(!$message['is_read']) {
    $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
    $stmt->execute([$id]);
    $message['is_read'] = 1;
}

// Handle reply
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reply'])) {
    $reply_message = trim($_POST['reply_message'] ?? '');
    
    if(!empty($reply_message)) {
        // In a real application, you would send an email here
        // For now, we'll just log it
        logActivity($pdo, $_SESSION['admin_id'], 'message_replied', "Replied to message #$id");
        
        $reply_sent = true;
    }
}

// Handle delete
if(isset($_POST['delete_message'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
        $stmt->execute([$id]);
        
        logActivity($pdo, $_SESSION['admin_id'], 'message_deleted', "Deleted message #$id");
        
        header("Location: messages.php?msg=Message+deleted+successfully");
        exit;
        
    } catch(PDOException $e) {
        $error = "Failed to delete message: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Message - Shiatech Admin</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .page-header h1 {
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-back {
            background: #e2e8f0;
            color: #4a5568;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
        }

        .message-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .message-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }

        .card-header h2 {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-body {
            padding: 30px;
        }

        .message-meta {
            display: flex;
            gap: 30px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #64748b;
        }

        .meta-item i {
            color: #667eea;
            width: 20px;
        }

        .message-content {
            background: #f8fafc;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            line-height: 1.8;
            color: #1e293b;
            font-size: 1.1rem;
            border: 1px solid #e2e8f0;
        }

        .reply-section {
            margin-top: 30px;
        }

        .reply-section h3 {
            margin-bottom: 20px;
            color: #333;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            min-height: 150px;
        }

        .form-group textarea:focus {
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

        .btn-danger {
            background: #f56565;
            color: white;
        }

        .btn-danger:hover {
            background: #e53e3e;
        }

        .contact-info {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .contact-info p {
            margin: 10px 0;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #4a5568;
        }

        .contact-info i {
            color: #667eea;
            width: 20px;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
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

        @media (max-width: 768px) {
            .message-container {
                grid-template-columns: 1fr;
            }

            .message-meta {
                flex-direction: column;
                gap: 10px;
            }

            .action-buttons {
                flex-direction: column;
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
        <div class="page-header">
            <h1>
                <i class="fas fa-envelope"></i>
                Message Details
            </h1>
            <a href="messages.php" class="btn-back">
                <i class="fas fa-arrow-left"></i>
                Back to Messages
            </a>
        </div>

        <?php if(isset($reply_sent)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                Reply sent successfully!
            </div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="message-container">
            <!-- Message Content -->
            <div class="message-card">
                <div class="card-header">
                    <h2>
                        <i class="fas fa-user"></i>
                        From: <?php echo htmlspecialchars($message['name']); ?>
                    </h2>
                </div>
                <div class="card-body">
                    <div class="message-meta">
                        <div class="meta-item">
                            <i class="fas fa-envelope"></i>
                            <?php echo htmlspecialchars($message['email']); ?>
                        </div>
                        <?php if(!empty($message['phone'])): ?>
                        <div class="meta-item">
                            <i class="fas fa-phone"></i>
                            <?php echo htmlspecialchars($message['phone']); ?>
                        </div>
                        <?php endif; ?>
                        <div class="meta-item">
                            <i class="fas fa-calendar"></i>
                            <?php echo date('F d, Y h:i A', strtotime($message['created_at'])); ?>
                        </div>
                    </div>

                    <div class="message-content">
                        <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                    </div>

                    <div class="reply-section">
                        <h3>Send Reply</h3>
                        <form method="POST">
                            <div class="form-group">
                                <textarea name="reply_message" placeholder="Type your reply here..."></textarea>
                            </div>
                            <button type="submit" name="send_reply" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i>
                                Send Reply
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Contact Info & Actions -->
            <div>
                <div class="message-card">
                    <div class="card-header">
                        <h2><i class="fas fa-address-card"></i> Contact Information</h2>
                    </div>
                    <div class="card-body">
                        <div class="contact-info">
                            <p><i class="fas fa-user"></i> <strong>Name:</strong> <?php echo htmlspecialchars($message['name']); ?></p>
                            <p><i class="fas fa-envelope"></i> <strong>Email:</strong> <?php echo htmlspecialchars($message['email']); ?></p>
                            <?php if(!empty($message['phone'])): ?>
                            <p><i class="fas fa-phone"></i> <strong>Phone:</strong> <?php echo htmlspecialchars($message['phone']); ?></p>
                            <?php endif; ?>
                            <p><i class="fas fa-clock"></i> <strong>Received:</strong> <?php echo timeAgo($message['created_at']); ?></p>
                        </div>

                        <div class="action-buttons">
                            <a href="mailto:<?php echo htmlspecialchars($message['email']); ?>" class="btn btn-primary" style="flex: 1;">
                                <i class="fas fa-envelope"></i>
                                Open in Mail
                            </a>
                            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this message?');" style="flex: 1;">
                                <button type="submit" name="delete_message" class="btn btn-danger" style="width: 100%;">
                                    <i class="fas fa-trash"></i>
                                    Delete
                                </button>
                            </form>
                        </div>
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