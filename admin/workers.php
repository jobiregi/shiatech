<?php
session_start();
include '../includes/db.php';

if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// Handle actions
$message = '';
$error = '';

// Add worker
if(isset($_POST['add_worker'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO workers (full_name, profession, phone, verified) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $_POST['full_name'],
            $_POST['profession'],
            $_POST['phone'],
            isset($_POST['verified']) ? 1 : 0
        ]);
        $message = "Worker added successfully!";
    } catch(PDOException $e) {
        $error = "Failed to add worker: " . $e->getMessage();
    }
}

// Update worker
if(isset($_POST['update_worker'])) {
    try {
        $stmt = $pdo->prepare("UPDATE workers SET full_name=?, profession=?, phone=?, verified=? WHERE id=?");
        $stmt->execute([
            $_POST['full_name'],
            $_POST['profession'],
            $_POST['phone'],
            isset($_POST['verified']) ? 1 : 0,
            $_POST['worker_id']
        ]);
        $message = "Worker updated successfully!";
    } catch(PDOException $e) {
        $error = "Failed to update worker: " . $e->getMessage();
    }
}

// Delete worker
if(isset($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM workers WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $message = "Worker deleted successfully!";
    } catch(PDOException $e) {
        $error = "Failed to delete worker: " . $e->getMessage();
    }
}

// Toggle verification
if(isset($_GET['toggle_verify'])) {
    try {
        $stmt = $pdo->prepare("UPDATE workers SET verified = NOT verified WHERE id = ?");
        $stmt->execute([$_GET['toggle_verify']]);
        $message = "Worker verification status updated!";
    } catch(PDOException $e) {
        $error = "Failed to update verification: " . $e->getMessage();
    }
}

// Fetch workers with filters
$profession_filter = $_GET['profession'] ?? '';
$verified_filter = $_GET['verified'] ?? '';
$search = $_GET['search'] ?? '';

$query = "SELECT * FROM workers WHERE 1=1";
$params = [];

if(!empty($profession_filter)) {
    $query .= " AND profession = ?";
    $params[] = $profession_filter;
}

if($verified_filter !== '') {
    $query .= " AND verified = ?";
    $params[] = $verified_filter;
}

if(!empty($search)) {
    $query .= " AND (full_name LIKE ? OR profession LIKE ? OR phone LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$workers = $stmt->fetchAll();

// Get unique professions for filter
$professions = $pdo->query("SELECT DISTINCT profession FROM workers ORDER BY profession")->fetchAll(PDO::FETCH_COLUMN);

// Statistics
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM workers")->fetchColumn(),
    'verified' => $pdo->query("SELECT COUNT(*) FROM workers WHERE verified = 1")->fetchColumn(),
    'unverified' => $pdo->query("SELECT COUNT(*) FROM workers WHERE verified = 0")->fetchColumn(),
];

// Get worker by ID for editing
$edit_worker = null;
if(isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM workers WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_worker = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workers Management - Shiatech Admin</title>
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

        /* Header Styles */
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

        /* Sidebar */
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

        /* Main Content */
        .main-content {
            margin-left: 280px;
            margin-top: 70px;
            padding: 2rem;
            min-height: calc(100vh - 70px);
        }

        /* Page Header */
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

        .page-header h1 i {
            color: #667eea;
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
            transition: all 0.3s;
            text-decoration: none;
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

        .btn-success {
            background: #48bb78;
            color: white;
        }

        .btn-warning {
            background: #ed8936;
            color: white;
        }

        .btn-danger {
            background: #f56565;
            color: white;
        }

        /* Stats Grid */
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
            box-shadow: 0 4px 20px rgba(0,0,0,0.02);
            border: 1px solid #f1f5f9;
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .stat-header h3 {
            color: #64748b;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #0f172a;
        }

        /* Filter Bar */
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
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        /* Workers Grid */
        .workers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
        }

        .worker-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #f1f5f9;
            overflow: hidden;
            transition: all 0.3s;
        }

        .worker-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.05);
        }

        .worker-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .worker-avatar {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: 600;
        }

        .worker-header-info h3 {
            font-size: 1.2rem;
            margin-bottom: 0.25rem;
        }

        .worker-header-info p {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .worker-body {
            padding: 1.5rem;
        }

        .worker-info-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .worker-info-item:last-child {
            border-bottom: none;
        }

        .info-icon {
            width: 36px;
            height: 36px;
            background: #f1f5f9;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #667eea;
        }

        .info-content {
            flex: 1;
        }

        .info-label {
            font-size: 0.8rem;
            color: #64748b;
            margin-bottom: 0.25rem;
        }

        .info-value {
            font-weight: 600;
            color: #0f172a;
        }

        .verification-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .verified {
            background: #d4edda;
            color: #155724;
        }

        .unverified {
            background: #f8d7da;
            color: #721c24;
        }

        .worker-footer {
            padding: 1rem 1.5rem;
            background: #f8fafc;
            border-top: 1px solid #f1f5f9;
            display: flex;
            justify-content: flex-end;
            gap: 0.5rem;
        }

        /* Modal */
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
            border-radius: 16px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 16px 16px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 1.5rem;
        }

        .close {
            font-size: 2rem;
            cursor: pointer;
            opacity: 0.8;
            transition: opacity 0.3s;
        }

        .close:hover {
            opacity: 1;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #0f172a;
            font-weight: 600;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem 1rem;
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

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .checkbox-group input[type="checkbox"] {
            width: auto;
        }

        .modal-footer {
            padding: 1.5rem;
            background: #f8fafc;
            border-top: 1px solid #f1f5f9;
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }

        /* Alerts */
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

        /* Responsive */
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

            .workers-grid {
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

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">
            <h1>Shiatech</h1>
        </div>
        <button class="menu-toggle" onclick="toggleSidebar()" style="background: none; border: none; color: white; font-size: 1.5rem; display: none;">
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
            <a href="workers.php" class="menu-item active">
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
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="fas fa-users"></i>
                Workers Management
            </h1>
            <button class="btn btn-primary" onclick="openModal('addModal')">
                <i class="fas fa-plus"></i>
                Add New Worker
            </button>
        </div>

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
                <div class="stat-header">
                    <h3>Total Workers</h3>
                    <div class="stat-icon" style="background: #eef2ff; color: #667eea;">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo $stats['total']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <h3>Verified</h3>
                    <div class="stat-icon" style="background: #d4edda; color: #155724;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo $stats['verified']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <h3>Unverified</h3>
                    <div class="stat-icon" style="background: #f8d7da; color: #721c24;">
                        <i class="fas fa-times-circle"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo $stats['unverified']; ?></div>
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" class="filter-bar">
            <div class="filter-group">
                <label>Search</label>
                <input type="text" name="search" placeholder="Name, profession, phone..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="filter-group">
                <label>Profession</label>
                <select name="profession">
                    <option value="">All Professions</option>
                    <?php foreach($professions as $prof): ?>
                        <option value="<?php echo htmlspecialchars($prof); ?>" <?php echo $profession_filter == $prof ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($prof); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <label>Verification</label>
                <select name="verified">
                    <option value="">All</option>
                    <option value="1" <?php echo $verified_filter === '1' ? 'selected' : ''; ?>>Verified</option>
                    <option value="0" <?php echo $verified_filter === '0' ? 'selected' : ''; ?>>Unverified</option>
                </select>
            </div>
            
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i>
                    Apply
                </button>
                <a href="workers.php" class="btn btn-outline">
                    <i class="fas fa-times"></i>
                    Clear
                </a>
            </div>
        </form>

        <!-- Workers Grid -->
        <div class="workers-grid">
            <?php foreach($workers as $worker): ?>
            <div class="worker-card">
                <div class="worker-header">
                    <div class="worker-avatar">
                        <?php echo strtoupper(substr($worker['full_name'], 0, 1)); ?>
                    </div>
                    <div class="worker-header-info">
                        <h3><?php echo htmlspecialchars($worker['full_name']); ?></h3>
                        <p><?php echo htmlspecialchars($worker['profession']); ?></p>
                    </div>
                </div>
                
                <div class="worker-body">
                    <div class="worker-info-item">
                        <div class="info-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="info-content">
                            <div class="info-label">Phone</div>
                            <div class="info-value"><?php echo htmlspecialchars($worker['phone']); ?></div>
                        </div>
                    </div>
                    
                    <div class="worker-info-item">
                        <div class="info-icon">
                            <i class="fas fa-calendar"></i>
                        </div>
                        <div class="info-content">
                            <div class="info-label">Joined</div>
                            <div class="info-value"><?php echo date('M d, Y', strtotime($worker['created_at'])); ?></div>
                        </div>
                    </div>
                    
                    <div class="worker-info-item">
                        <div class="info-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="info-content">
                            <div class="info-label">Status</div>
                            <div class="info-value">
                                <span class="verification-badge <?php echo $worker['verified'] ? 'verified' : 'unverified'; ?>">
                                    <i class="fas <?php echo $worker['verified'] ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                                    <?php echo $worker['verified'] ? 'Verified' : 'Unverified'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="worker-footer">
                    <a href="?edit=<?php echo $worker['id']; ?>" class="btn btn-outline" onclick="openEditModal(<?php echo $worker['id']; ?>); return false;">
                        <i class="fas fa-edit"></i>
                    </a>
                    <a href="?toggle_verify=<?php echo $worker['id']; ?>" class="btn btn-warning" onclick="return confirm('Toggle verification status?')">
                        <i class="fas fa-sync-alt"></i>
                    </a>
                    <a href="?delete=<?php echo $worker['id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this worker?')">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if(empty($workers)): ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 3rem; background: white; border-radius: 16px;">
                <i class="fas fa-users" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                <p style="color: #64748b;">No workers found</p>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Add Worker Modal -->
    <div class="modal" id="addModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus"></i> Add New Worker</h2>
                <span class="close" onclick="closeModal('addModal')">&times;</span>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" required placeholder="Enter full name">
                    </div>
                    
                    <div class="form-group">
                        <label>Profession</label>
                        <input type="text" name="profession" required placeholder="e.g., Electrician, Plumber">
                    </div>
                    
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" required placeholder="Enter phone number">
                    </div>
                    
                    <div class="form-group checkbox-group">
                        <input type="checkbox" name="verified" id="verified" checked>
                        <label for="verified">Mark as verified</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Cancel</button>
                    <button type="submit" name="add_worker" class="btn btn-primary">Add Worker</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Worker Modal -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Worker</h2>
                <span class="close" onclick="closeModal('editModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="worker_id" id="edit_worker_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" id="edit_full_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Profession</label>
                        <input type="text" name="profession" id="edit_profession" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" id="edit_phone" required>
                    </div>
                    
                    <div class="form-group checkbox-group">
                        <input type="checkbox" name="verified" id="edit_verified">
                        <label for="edit_verified">Verified</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" name="update_worker" class="btn btn-primary">Update Worker</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Toggle sidebar
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }

        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        // Edit modal with data
        function openEditModal(workerId) {
            <?php
            // Pass PHP worker data to JavaScript
            $js_workers = [];
            foreach($workers as $w) {
                $js_workers[$w['id']] = [
                    'full_name' => $w['full_name'],
                    'profession' => $w['profession'],
                    'phone' => $w['phone'],
                    'verified' => $w['verified']
                ];
            }
            ?>
            
            const workers = <?php echo json_encode($js_workers); ?>;
            const worker = workers[workerId];
            
            if(worker) {
                document.getElementById('edit_worker_id').value = workerId;
                document.getElementById('edit_full_name').value = worker.full_name;
                document.getElementById('edit_profession').value = worker.profession;
                document.getElementById('edit_phone').value = worker.phone;
                document.getElementById('edit_verified').checked = worker.verified == 1;
                
                openModal('editModal');
            }
        }

        // Check if URL has edit parameter
        <?php if(isset($_GET['edit'])): ?>
        window.onload = function() {
            openEditModal(<?php echo $_GET['edit']; ?>);
        };
        <?php endif; ?>

        // Close modal when clicking outside
        window.onclick = function(event) {
            if(event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        };

        // Auto-hide alerts
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);

        // Responsive menu toggle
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