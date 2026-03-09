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

// Handle Add Testimonial
if(isset($_POST['add_testimonial'])) {
    $client_name = trim($_POST['client_name'] ?? '');
    $client_position = trim($_POST['client_position'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $rating = (int)($_POST['rating'] ?? 5);
    $status = isset($_POST['status']) ? 1 : 0;
    
    if(empty($client_name) || empty($content)) {
        $error = "Client name and content are required";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO testimonials (client_name, client_position, company, content, rating, status) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$client_name, $client_position, $company, $content, $rating, $status]);
            $message = "Testimonial added successfully!";
            logActivity($pdo, $_SESSION['admin_id'], 'testimonial_added', "Added testimonial from $client_name");
        } catch(PDOException $e) {
            $error = "Failed to add testimonial: " . $e->getMessage();
        }
    }
}

// Handle Edit Testimonial
if(isset($_POST['edit_testimonial'])) {
    $id = (int)$_POST['id'];
    $client_name = trim($_POST['client_name'] ?? '');
    $client_position = trim($_POST['client_position'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $rating = (int)($_POST['rating'] ?? 5);
    $status = isset($_POST['status']) ? 1 : 0;
    
    if(empty($client_name) || empty($content)) {
        $error = "Client name and content are required";
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE testimonials 
                SET client_name = ?, client_position = ?, company = ?, content = ?, rating = ?, status = ?
                WHERE id = ?
            ");
            $stmt->execute([$client_name, $client_position, $company, $content, $rating, $status, $id]);
            $message = "Testimonial updated successfully!";
            logActivity($pdo, $_SESSION['admin_id'], 'testimonial_updated', "Updated testimonial ID: $id");
        } catch(PDOException $e) {
            $error = "Failed to update testimonial: " . $e->getMessage();
        }
    }
}

// Handle Delete Testimonial
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Testimonial deleted successfully!";
        logActivity($pdo, $_SESSION['admin_id'], 'testimonial_deleted', "Deleted testimonial ID: $id");
    } catch(PDOException $e) {
        $error = "Failed to delete testimonial: " . $e->getMessage();
    }
}

// Handle Toggle Status
if(isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    try {
        $stmt = $pdo->prepare("UPDATE testimonials SET status = NOT status WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Testimonial status toggled!";
        logActivity($pdo, $_SESSION['admin_id'], 'testimonial_toggled', "Toggled testimonial ID: $id");
    } catch(PDOException $e) {
        $error = "Failed to toggle testimonial: " . $e->getMessage();
    }
}

// Fetch testimonials
$testimonials = $pdo->query("SELECT * FROM testimonials ORDER BY created_at DESC")->fetchAll();

// Get testimonial for editing
$edit_testimonial = null;
if(isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM testimonials WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_testimonial = $stmt->fetch();
}

// Statistics
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM testimonials")->fetchColumn(),
    'active' => $pdo->query("SELECT COUNT(*) FROM testimonials WHERE status = 1")->fetchColumn(),
    'inactive' => $pdo->query("SELECT COUNT(*) FROM testimonials WHERE status = 0")->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testimonials - Shiatech Admin</title>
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
            overflow-y: auto;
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
            transition: all 0.3s;
        }

        .menu-item i {
            width: 20px;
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

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.3);
        }

        .btn-edit {
            background: #cce5ff;
            color: #004085;
        }

        .btn-delete {
            background: #f8d7da;
            color: #721c24;
        }

        .btn-toggle {
            background: #e2e8f0;
            color: #4a5568;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }

        .testimonial-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            position: relative;
        }

        .testimonial-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .testimonial-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }

        .client-info h3 {
            font-size: 1.2rem;
            margin-bottom: 5px;
        }

        .client-info p {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .testimonial-body {
            padding: 20px;
        }

        .rating {
            color: #ffc107;
            margin-bottom: 15px;
        }

        .rating i {
            margin-right: 2px;
        }

        .testimonial-content {
            color: #4a5568;
            line-height: 1.6;
            font-style: italic;
            margin-bottom: 15px;
        }

        .testimonial-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.9rem;
            color: #718096;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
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

        .testimonial-actions {
            display: flex;
            gap: 10px;
            padding: 15px 20px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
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
            color: #4a5568;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 5px;
            font-size: 1rem;
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input {
            width: auto;
        }

        .modal-footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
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
            .testimonials-grid {
                grid-template-columns: 1fr;
            }

            .modal-content {
                padding: 20px;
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
            <a href="dashboard.php" class="menu-item"><i class="fas fa-home"></i> Dashboard</a>
            <a href="products.php" class="menu-item"><i class="fas fa-box"></i> Products</a>
            <a href="categories.php" class="menu-item"><i class="fas fa-tags"></i> Categories</a>
            <a href="orders.php" class="menu-item"><i class="fas fa-shopping-cart"></i> Orders</a>
            <a href="workers.php" class="menu-item"><i class="fas fa-users"></i> Workers</a>
            <a href="reviews.php" class="menu-item"><i class="fas fa-star"></i> Reviews</a>
            <a href="testimonials.php" class="menu-item active"><i class="fas fa-quote-right"></i> Testimonials</a>
            <a href="messages.php" class="menu-item"><i class="fas fa-envelope"></i> Messages</a>
            <a href="activity-log.php" class="menu-item"><i class="fas fa-history"></i> Activity Log</a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-quote-right"></i> Testimonials Management</h1>
            <button class="btn btn-primary" onclick="openModal('addModal')">
                <i class="fas fa-plus"></i> Add Testimonial
            </button>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div>Total Testimonials</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['active']; ?></div>
                <div>Active</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['inactive']; ?></div>
                <div>Inactive</div>
            </div>
        </div>

        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Testimonials Grid -->
        <div class="testimonials-grid">
            <?php foreach($testimonials as $testimonial): ?>
            <div class="testimonial-card">
                <div class="testimonial-header">
                    <div class="client-info">
                        <h3><?php echo htmlspecialchars($testimonial['client_name']); ?></h3>
                        <?php if(!empty($testimonial['client_position']) || !empty($testimonial['company'])): ?>
                            <p>
                                <?php 
                                $position = [];
                                if(!empty($testimonial['client_position'])) $position[] = $testimonial['client_position'];
                                if(!empty($testimonial['company'])) $position[] = 'at ' . $testimonial['company'];
                                echo htmlspecialchars(implode(' ', $position));
                                ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="testimonial-body">
                    <div class="rating">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star <?php echo $i <= $testimonial['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    
                    <div class="testimonial-content">
                        "<?php echo htmlspecialchars($testimonial['content']); ?>"
                    </div>
                    
                    <div class="testimonial-meta">
                        <span>
                            <i class="fas fa-calendar"></i> 
                            <?php echo date('M d, Y', strtotime($testimonial['created_at'])); ?>
                        </span>
                        <span class="status-badge <?php echo $testimonial['status'] ? 'status-active' : 'status-inactive'; ?>">
                            <?php echo $testimonial['status'] ? 'Active' : 'Inactive'; ?>
                        </span>
                    </div>
                </div>
                
                <div class="testimonial-actions">
                    <a href="?edit=<?php echo $testimonial['id']; ?>" class="btn btn-edit btn-sm">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <a href="?toggle=<?php echo $testimonial['id']; ?>" class="btn btn-toggle btn-sm">
                        <i class="fas fa-sync-alt"></i> Toggle
                    </a>
                    <a href="?delete=<?php echo $testimonial['id']; ?>" class="btn btn-delete btn-sm" 
                       onclick="return confirm('Delete this testimonial?')">
                        <i class="fas fa-trash"></i> Delete
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </main>

    <!-- Add Modal -->
    <div class="modal" id="addModal">
        <div class="modal-content">
            <h2>Add Testimonial</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Client Name *</label>
                    <input type="text" name="client_name" required>
                </div>
                
                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Position</label>
                        <input type="text" name="client_position" placeholder="e.g., CEO">
                    </div>
                    
                    <div class="form-group">
                        <label>Company</label>
                        <input type="text" name="company" placeholder="Company name">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Rating</label>
                    <select name="rating">
                        <option value="5">5 Stars</option>
                        <option value="4">4 Stars</option>
                        <option value="3">3 Stars</option>
                        <option value="2">2 Stars</option>
                        <option value="1">1 Star</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Testimonial Content *</label>
                    <textarea name="content" required placeholder="What did the client say?"></textarea>
                </div>
                
                <div class="form-group checkbox-group">
                    <input type="checkbox" name="status" id="status" checked>
                    <label for="status">Active (visible on website)</label>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('addModal')">Cancel</button>
                    <button type="submit" name="add_testimonial" class="btn btn-primary">Add Testimonial</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <?php if($edit_testimonial): ?>
    <div class="modal active" id="editModal">
        <div class="modal-content">
            <h2>Edit Testimonial</h2>
            <form method="POST">
                <input type="hidden" name="id" value="<?php echo $edit_testimonial['id']; ?>">
                
                <div class="form-group">
                    <label>Client Name *</label>
                    <input type="text" name="client_name" value="<?php echo htmlspecialchars($edit_testimonial['client_name']); ?>" required>
                </div>
                
                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Position</label>
                        <input type="text" name="client_position" value="<?php echo htmlspecialchars($edit_testimonial['client_position']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Company</label>
                        <input type="text" name="company" value="<?php echo htmlspecialchars($edit_testimonial['company']); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Rating</label>
                    <select name="rating">
                        <?php for($i = 5; $i >= 1; $i--): ?>
                            <option value="<?php echo $i; ?>" <?php echo $edit_testimonial['rating'] == $i ? 'selected' : ''; ?>>
                                <?php echo $i; ?> Stars
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Testimonial Content *</label>
                    <textarea name="content" required><?php echo htmlspecialchars($edit_testimonial['content']); ?></textarea>
                </div>
                
                <div class="form-group checkbox-group">
                    <input type="checkbox" name="status" id="edit_status" <?php echo $edit_testimonial['status'] ? 'checked' : ''; ?>>
                    <label for="edit_status">Active (visible on website)</label>
                </div>
                
                <div class="modal-footer">
                    <a href="testimonials.php" class="btn">Cancel</a>
                    <button type="submit" name="edit_testimonial" class="btn btn-primary">Update Testimonial</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function openModal(id) {
            document.getElementById(id).classList.add('active');
        }

        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if(event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }

        // Auto-hide alerts
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
    </script>
</body>
</html>