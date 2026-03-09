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

$message = '';
$error = '';

// Handle Delete Subscriber
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM newsletter_subscribers WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Subscriber deleted successfully!";
        logActivity($pdo, $_SESSION['admin_id'], 'newsletter_deleted', "Deleted subscriber ID: $id");
    } catch(PDOException $e) {
        $error = "Failed to delete subscriber: " . $e->getMessage();
    }
}

// Handle Toggle Status
if(isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    try {
        $stmt = $pdo->prepare("UPDATE newsletter_subscribers SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Subscriber status updated!";
        logActivity($pdo, $_SESSION['admin_id'], 'newsletter_toggled', "Toggled subscriber ID: $id");
    } catch(PDOException $e) {
        $error = "Failed to update subscriber: " . $e->getMessage();
    }
}

// Handle Send Newsletter
if(isset($_POST['send_newsletter'])) {
    $subject = trim($_POST['subject'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $recipients = $_POST['recipients'] ?? 'all';
    
    if(empty($subject) || empty($content)) {
        $error = "Subject and content are required";
    } else {
        // Get subscribers based on selection
        if($recipients == 'active') {
            $subscribers = $pdo->query("SELECT email, name FROM newsletter_subscribers WHERE status = 'active'")->fetchAll();
        } elseif($recipients == 'inactive') {
            $subscribers = $pdo->query("SELECT email, name FROM newsletter_subscribers WHERE status = 'inactive'")->fetchAll();
        } else {
            $subscribers = $pdo->query("SELECT email, name FROM newsletter_subscribers")->fetchAll();
        }
        
        // In a real application, you would queue these emails
        // For now, we'll just log the count
        $message = "Newsletter would be sent to " . count($subscribers) . " subscribers. (Email sending disabled for demo)";
        logActivity($pdo, $_SESSION['admin_id'], 'newsletter_sent', "Sent newsletter to " . count($subscribers) . " subscribers");
    }
}

// Handle Import CSV
if(isset($_POST['import_csv']) && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    if($file['error'] == UPLOAD_ERR_OK) {
        $handle = fopen($file['tmp_name'], 'r');
        $imported = 0;
        $skipped = 0;
        
        // Skip header row
        fgetcsv($handle);
        
        while(($data = fgetcsv($handle)) !== FALSE) {
            $email = trim($data[0] ?? '');
            $name = trim($data[1] ?? '');
            
            if(!empty($email) && validateEmail($email)) {
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO newsletter_subscribers (email, name, status) 
                        VALUES (?, ?, 'active')
                        ON DUPLICATE KEY UPDATE name = VALUES(name), status = 'active'
                    ");
                    $stmt->execute([$email, $name]);
                    $imported++;
                } catch(Exception $e) {
                    $skipped++;
                }
            } else {
                $skipped++;
            }
        }
        
        fclose($handle);
        $message = "Import completed: $imported added, $skipped skipped";
        logActivity($pdo, $_SESSION['admin_id'], 'newsletter_import', "Imported $imported subscribers");
    } else {
        $error = "Failed to upload file";
    }
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Filters
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Build query
$sql = "SELECT * FROM newsletter_subscribers WHERE 1=1";
$count_sql = "SELECT COUNT(*) FROM newsletter_subscribers WHERE 1=1";
$params = [];

if(!empty($status)) {
    $sql .= " AND status = ?";
    $count_sql .= " AND status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY created_at DESC LIMIT " . intval($limit) . " OFFSET " . intval($offset);

// Get total count
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_subscribers = $stmt->fetchColumn();

// Get subscribers
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$subscribers = $stmt->fetchAll();

$total_pages = ceil($total_subscribers / $limit);

// Statistics
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers")->fetchColumn(),
    'active' => $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'active'")->fetchColumn(),
    'inactive' => $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'inactive'")->fetchColumn(),
    'verified' => $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE verified = 1")->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Newsletter - Shiatech Admin</title>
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
            flex-wrap: wrap;
            gap: 15px;
        }

        .header-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #667eea;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-success {
            background: #48bb78;
            color: white;
        }

        .btn-info {
            background: #4299e1;
            color: white;
        }

        .btn-warning {
            background: #ed8936;
            color: white;
        }

        .filter-bar {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 5px;
        }

        .subscriber-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8fafc;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .verified-badge {
            color: #48bb78;
        }

        .unverified-badge {
            color: #a0aec0;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.9rem;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
        }

        .page-link {
            padding: 8px 12px;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
        }

        .page-link.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 10px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 5px;
        }

        .form-group textarea {
            min-height: 200px;
        }

        .radio-group {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .radio-group label {
            display: flex;
            align-items: center;
            gap: 5px;
            font-weight: normal;
        }

        .modal-footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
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
            .page-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .header-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            table {
                font-size: 0.9rem;
            }
            
            td {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">
            <h1>Shiatech Admin</h1>
        </div>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin']); ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </header>

    <aside class="sidebar">
        <div class="sidebar-menu">
            <a href="dashboard.php" class="menu-item"><i class="fas fa-home"></i> Dashboard</a>
            <a href="products.php" class="menu-item"><i class="fas fa-box"></i> Products</a>
            <a href="categories.php" class="menu-item"><i class="fas fa-tags"></i> Categories</a>
            <a href="orders.php" class="menu-item"><i class="fas fa-shopping-cart"></i> Orders</a>
            <a href="workers.php" class="menu-item"><i class="fas fa-users"></i> Workers</a>
            <a href="reviews.php" class="menu-item"><i class="fas fa-star"></i> Reviews</a>
            <a href="testimonials.php" class="menu-item"><i class="fas fa-quote-right"></i> Testimonials</a>
            <a href="faq.php" class="menu-item"><i class="fas fa-question-circle"></i> FAQ</a>
            <a href="newsletter.php" class="menu-item active"><i class="fas fa-newspaper"></i> Newsletter</a>
            <a href="messages.php" class="menu-item"><i class="fas fa-envelope"></i> Messages</a>
            <a href="activity-log.php" class="menu-item"><i class="fas fa-history"></i> Activity Log</a>
        </div>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-newspaper"></i> Newsletter Management</h1>
            <div class="header-actions">
                <button class="btn btn-primary" onclick="openModal('sendModal')">
                    <i class="fas fa-paper-plane"></i> Send Newsletter
                </button>
                <button class="btn btn-success" onclick="openModal('importModal')">
                    <i class="fas fa-file-import"></i> Import CSV
                </button>
                <a href="export.php?type=newsletter" class="btn btn-info">
                    <i class="fas fa-download"></i> Export
                </a>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div>Total Subscribers</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['active']; ?></div>
                <div>Active</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['inactive']; ?></div>
                <div>Inactive</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['verified']; ?></div>
                <div>Verified</div>
            </div>
        </div>

        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Filter Bar -->
        <form method="GET" class="filter-bar">
            <div class="filter-group">
                <select name="status" onchange="this.form.submit()">
                    <option value="">All Subscribers</option>
                    <option value="active" <?php echo $status == 'active' ? 'selected' : ''; ?>>Active Only</option>
                    <option value="inactive" <?php echo $status == 'inactive' ? 'selected' : ''; ?>>Inactive Only</option>
                </select>
            </div>
            <div class="filter-group">
                <a href="newsletter.php" class="btn">Clear Filter</a>
            </div>
        </form>

        <!-- Subscribers Table -->
        <div class="subscriber-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Email</th>
                        <th>Name</th>
                        <th>Status</th>
                        <th>Verified</th>
                        <th>Subscribed</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($subscribers as $sub): ?>
                    <tr>
                        <td>#<?php echo $sub['id']; ?></td>
                        <td><?php echo htmlspecialchars($sub['email']); ?></td>
                        <td><?php echo htmlspecialchars($sub['name'] ?: '-'); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $sub['status']; ?>">
                                <?php echo ucfirst($sub['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if($sub['verified']): ?>
                                <span class="verified-badge"><i class="fas fa-check-circle"></i> Verified</span>
                            <?php else: ?>
                                <span class="unverified-badge"><i class="fas fa-times-circle"></i> Unverified</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($sub['created_at'])); ?></td>
                        <td class="action-buttons">
                            <a href="?toggle=<?php echo $sub['id']; ?>" class="btn btn-warning btn-sm" 
                               title="Toggle Status">
                                <i class="fas fa-sync-alt"></i>
                            </a>
                            <a href="?delete=<?php echo $sub['id']; ?>" class="btn btn-danger btn-sm" 
                               onclick="return confirm('Delete this subscriber?')" title="Delete">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if($total_pages > 1): ?>
        <div class="pagination">
            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status); ?>" 
                   class="page-link <?php echo $page == $i ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </main>

    <!-- Send Newsletter Modal -->
    <div class="modal" id="sendModal">
        <div class="modal-content">
            <h2>Send Newsletter</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Subject *</label>
                    <input type="text" name="subject" required>
                </div>
                
                <div class="form-group">
                    <label>Recipients</label>
                    <div class="radio-group">
                        <label>
                            <input type="radio" name="recipients" value="all" checked> All Subscribers
                        </label>
                        <label>
                            <input type="radio" name="recipients" value="active"> Active Only
                        </label>
                        <label>
                            <input type="radio" name="recipients" value="inactive"> Inactive Only
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Content *</label>
                    <textarea name="content" required placeholder="Write your newsletter content here..."></textarea>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('sendModal')">Cancel</button>
                    <button type="submit" name="send_newsletter" class="btn btn-primary">Send Newsletter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Import CSV Modal -->
    <div class="modal" id="importModal">
        <div class="modal-content">
            <h2>Import Subscribers</h2>
            <p>Upload a CSV file with columns: email, name (optional)</p>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>CSV File *</label>
                    <input type="file" name="csv_file" accept=".csv" required>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('importModal')">Cancel</button>
                    <button type="submit" name="import_csv" class="btn btn-success">Import</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) {
            document.getElementById(id).classList.add('active');
        }

        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }

        window.onclick = function(event) {
            if(event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }

        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
    </script>
</body>
</html>