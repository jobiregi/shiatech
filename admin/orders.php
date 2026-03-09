<?php
session_start();
include '../includes/db.php';

// Check authentication
if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// Initialize variables
$message = '';
$error = '';
$filter_status = $_GET['status'] ?? 'all';
$search_term = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Handle order status update
if(isset($_POST['update_status'])) {
    try {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$_POST['status'], $_POST['order_id']]);
        $message = "Order #" . str_pad($_POST['order_id'], 5, '0', STR_PAD_LEFT) . " status updated to " . $_POST['status'];
    } catch(PDOException $e) {
        $error = "Failed to update order status: " . $e->getMessage();
    }
}

// Handle bulk status update
if(isset($_POST['bulk_update']) && isset($_POST['selected_orders'])) {
    $selected = $_POST['selected_orders'];
    $new_status = $_POST['bulk_status'];
    $placeholders = implode(',', array_fill(0, count($selected), '?'));
    
    try {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id IN ($placeholders)");
        $stmt->execute(array_merge([$new_status], $selected));
        $message = count($selected) . " orders updated to " . $new_status;
    } catch(PDOException $e) {
        $error = "Failed to update orders: " . $e->getMessage();
    }
}

// Handle delete order
if(isset($_GET['delete'])) {
    try {
        // First delete order items
        $stmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
        $stmt->execute([$_GET['delete']]);
        
        // Then delete order
        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        
        $message = "Order deleted successfully";
    } catch(PDOException $e) {
        $error = "Failed to delete order: " . $e->getMessage();
    }
}

// Build query with filters
$query = "
    SELECT o.*, 
           COUNT(oi.id) as item_count,
           GROUP_CONCAT(p.name SEPARATOR '||') as product_names,
           GROUP_CONCAT(oi.price SEPARATOR '||') as product_prices
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE 1=1
";

$params = [];

if($filter_status !== 'all') {
    $query .= " AND o.status = ?";
    $params[] = $filter_status;
}

if(!empty($search_term)) {
    $query .= " AND (o.customer_name LIKE ? OR o.phone LIKE ? OR o.id LIKE ?)";
    $search_param = "%$search_term%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if(!empty($date_from)) {
    $query .= " AND DATE(o.created_at) >= ?";
    $params[] = $date_from;
}

if(!empty($date_to)) {
    $query .= " AND DATE(o.created_at) <= ?";
    $params[] = $date_to;
}

$query .= " GROUP BY o.id ORDER BY o.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Get statistics
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'pending' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn(),
    'processing' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Processing'")->fetchColumn(),
    'completed' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Completed'")->fetchColumn(),
    'cancelled' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Cancelled'")->fetchColumn(),
    'revenue' => $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'Completed'")->fetchColumn(),
];

// Get monthly data for chart
$monthly_data = $pdo->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as order_count,
        SUM(total) as revenue
    FROM orders 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
")->fetchAll();

// Status colors and icons
$status_config = [
    'Pending' => ['color' => 'warning', 'icon' => 'fa-clock', 'bg' => '#fff3cd', 'text' => '#856404'],
    'Processing' => ['color' => 'info', 'icon' => 'fa-sync-alt', 'bg' => '#cce5ff', 'text' => '#004085'],
    'Completed' => ['color' => 'success', 'icon' => 'fa-check-circle', 'bg' => '#d4edda', 'text' => '#155724'],
    'Cancelled' => ['color' => 'danger', 'icon' => 'fa-times-circle', 'bg' => '#f8d7da', 'text' => '#721c24'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Management - Shiatech Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin.css">
    <style>
        /* Custom styles for orders page */
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --danger: #f72585;
            --warning: #f8961e;
            --info: #4895ef;
            --light: #f8f9fa;
            --dark: #212529;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
        }

        /* Header Styles */
        .header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .logo h1 {
            font-size: 1.8rem;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .logo span {
            font-size: 0.85rem;
            opacity: 0.9;
            display: block;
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
            transform: translateY(-2px);
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: white;
            height: calc(100vh - 70px);
            position: fixed;
            top: 70px;
            left: 0;
            box-shadow: 2px 0 20px rgba(0,0,0,0.05);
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
            margin: 0.25rem 0;
        }

        .menu-item i {
            width: 24px;
            font-size: 1.2rem;
        }

        .menu-item:hover {
            background: #f1f5f9;
            color: var(--primary);
            border-left-color: var(--primary);
        }

        .menu-item.active {
            background: #eef2ff;
            color: var(--primary);
            border-left-color: var(--primary);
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
            color: var(--primary);
        }

        .header-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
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
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }

        .btn-outline {
            background: white;
            border: 1px solid #e2e8f0;
            color: #64748b;
        }

        .btn-outline:hover {
            border-color: var(--primary);
            color: var(--primary);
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
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.05);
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
            letter-spacing: 0.5px;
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
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: #94a3b8;
            font-size: 0.85rem;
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
            letter-spacing: 0.5px;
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
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .filter-actions {
            display: flex;
            gap: 0.5rem;
            align-items: flex-end;
        }

        /* Orders Grid/Table */
        .orders-container {
            background: white;
            border-radius: 16px;
            border: 1px solid #f1f5f9;
            overflow: hidden;
        }

        .bulk-actions {
            padding: 1rem 1.5rem;
            background: #f8fafc;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .bulk-actions select {
            padding: 0.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            min-width: 150px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8fafc;
            padding: 1rem 1.5rem;
            text-align: left;
            color: #475569;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #f1f5f9;
        }

        td {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
        }

        tr:hover {
            background: #f8fafc;
        }

        /* Order Card (Mobile) */
        .order-card {
            display: none;
            background: white;
            border-radius: 12px;
            border: 1px solid #f1f5f9;
            margin-bottom: 1rem;
            overflow: hidden;
        }

        .order-card-header {
            padding: 1rem;
            background: #f8fafc;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #f1f5f9;
        }

        .order-id-badge {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 0.25rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .order-card-body {
            padding: 1rem;
        }

        .order-card-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px dashed #f1f5f9;
        }

        .order-card-label {
            color: #64748b;
            font-weight: 500;
        }

        .order-card-value {
            color: #0f172a;
            font-weight: 600;
        }

        .order-card-footer {
            padding: 1rem;
            background: #f8fafc;
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
        }

        /* Status Badge */
        .status-badge {
            padding: 0.35rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            white-space: nowrap;
        }

        /* Product List */
        .product-list {
            max-width: 300px;
        }

        .product-item {
            font-size: 0.85rem;
            padding: 0.25rem 0;
            border-bottom: 1px dashed #f1f5f9;
            display: flex;
            justify-content: space-between;
        }

        .product-item:last-child {
            border-bottom: none;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .btn-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-icon:hover {
            transform: translateY(-2px);
        }

        .btn-view { background: var(--info); }
        .btn-edit { background: var(--warning); }
        .btn-delete { background: var(--danger); }

        /* Status Update Form */
        .status-form {
            display: flex;
            gap: 0.5rem;
        }

        .status-select {
            padding: 0.35rem;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            font-size: 0.85rem;
        }

        .btn-update {
            padding: 0.35rem 0.75rem;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        /* Chart Section */
        .chart-section {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            margin-top: 2rem;
            border: 1px solid #f1f5f9;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-bars {
            display: flex;
            align-items: flex-end;
            justify-content: space-around;
            height: 200px;
            gap: 1rem;
        }

        .chart-bar-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }

        .chart-bar {
            width: 100%;
            background: linear-gradient(180deg, var(--primary), var(--secondary));
            border-radius: 8px 8px 0 0;
            transition: height 0.3s;
            min-height: 4px;
        }

        .chart-label {
            font-size: 0.8rem;
            color: #64748b;
            font-weight: 600;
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

        /* Checkbox */
        .checkbox {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }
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

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }

            .stat-card {
                padding: 1rem;
            }

            .stat-number {
                font-size: 1.5rem;
            }

            .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
            }

            .filter-bar {
                flex-direction: column;
                padding: 1rem;
            }

            .filter-group {
                width: 100%;
            }

            .filter-actions {
                width: 100%;
            }

            .filter-actions button {
                flex: 1;
            }

            /* Hide table on mobile, show cards */
            .orders-table {
                display: none;
            }

            .order-card {
                display: block;
            }

            .bulk-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .bulk-actions select,
            .bulk-actions button {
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
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .chart-bars {
                height: 150px;
            }

            .user-name span {
                display: none;
            }

            .logo h1 {
                font-size: 1.2rem;
            }

            .logo span {
                display: none;
            }
        }

        /* Loading Spinner */
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid var(--primary);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Print Styles */
        @media print {
            .sidebar,
            .header,
            .filter-bar,
            .bulk-actions,
            .action-buttons,
            .status-form,
            .btn {
                display: none !important;
            }

            .main-content {
                margin: 0;
                padding: 0;
            }

            table {
                border: 1px solid #000;
            }

            th {
                background: #f0f0f0 !important;
                color: #000 !important;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">
            <h1>Shiatech</h1>
            <span>Admin Dashboard</span>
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
            <a href="orders.php" class="menu-item active">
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
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="fas fa-shopping-cart"></i>
                Orders Management
            </h1>
            <div class="header-actions">
                <a href="orders_export.php" class="btn btn-outline">
                    <i class="fas fa-download"></i>
                    Export
                </a>
                <a href="orders_report.php" class="btn btn-primary">
                    <i class="fas fa-chart-bar"></i>
                    View Report
                </a>
            </div>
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

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <h3>Total Orders</h3>
                    <div class="stat-icon" style="background: #eef2ff; color: var(--primary);">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div class="stat-label">All time orders</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <h3>Pending</h3>
                    <div class="stat-icon" style="background: #fff3cd; color: #856404;">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo $stats['pending']; ?></div>
                <div class="stat-label">Awaiting processing</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <h3>Processing</h3>
                    <div class="stat-icon" style="background: #cce5ff; color: #004085;">
                        <i class="fas fa-sync-alt"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo $stats['processing']; ?></div>
                <div class="stat-label">In progress</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <h3>Completed</h3>
                    <div class="stat-icon" style="background: #d4edda; color: #155724;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo $stats['completed']; ?></div>
                <div class="stat-label">Delivered</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <h3>Revenue</h3>
                    <div class="stat-icon" style="background: #cce5ff; color: #004085;">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
                <div class="stat-number">$<?php echo number_format($stats['revenue'], 2); ?></div>
                <div class="stat-label">Total earnings</div>
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" class="filter-bar">
            <div class="filter-group">
                <label>Search</label>
                <input type="text" name="search" placeholder="Order ID, Customer, Phone..." value="<?php echo htmlspecialchars($search_term); ?>">
            </div>
            
            <div class="filter-group">
                <label>Status</label>
                <select name="status">
                    <option value="all" <?php echo $filter_status == 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="Pending" <?php echo $filter_status == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="Processing" <?php echo $filter_status == 'Processing' ? 'selected' : ''; ?>>Processing</option>
                    <option value="Completed" <?php echo $filter_status == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="Cancelled" <?php echo $filter_status == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label>From Date</label>
                <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            
            <div class="filter-group">
                <label>To Date</label>
                <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i>
                    Apply Filters
                </button>
                <a href="orders.php" class="btn btn-outline">
                    <i class="fas fa-times"></i>
                    Clear
                </a>
            </div>
        </form>

        <!-- Orders Container -->
        <div class="orders-container">
            <!-- Bulk Actions -->
            <form method="POST" id="bulkForm">
                <div class="bulk-actions">
                    <div style="display: flex; gap: 0.5rem; align-items: center; flex: 1;">
                        <input type="checkbox" id="selectAll" class="checkbox">
                        <label for="selectAll">Select All</label>
                    </div>
                    
                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                        <select name="bulk_status" required>
                            <option value="">Change Status To...</option>
                            <option value="Pending">Pending</option>
                            <option value="Processing">Processing</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                        <button type="submit" name="bulk_update" class="btn btn-primary" onclick="return confirm('Update selected orders?')">
                            Apply to Selected
                        </button>
                    </div>
                </div>

                <!-- Desktop Table View -->
                <div class="table-responsive orders-table">
                    <table>
                        <thead>
                            <tr>
                                <th width="40">
                                    <input type="checkbox" class="checkbox" id="selectAllTable" onclick="toggleSelectAll()">
                                </th>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Products</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($orders as $order): 
                                $products = explode('||', $order['product_names'] ?? '');
                                $prices = explode('||', $order['product_prices'] ?? '');
                                $status = $status_config[$order['status']] ?? $status_config['Pending'];
                            ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="selected_orders[]" value="<?php echo $order['id']; ?>" class="checkbox order-checkbox">
                                </td>
                                <td>
                                    <strong>#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></strong>
                                </td>
                                <td>
                                    <div><strong><?php echo htmlspecialchars($order['customer_name']); ?></strong></div>
                                    <div style="font-size: 0.8rem; color: #64748b;">
                                        <i class="fas fa-phone"></i> <?php echo htmlspecialchars($order['phone']); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="product-list">
                                        <?php foreach(array_slice($products, 0, 2) as $index => $product): ?>
                                            <?php if(!empty($product)): ?>
                                                <div class="product-item">
                                                    <span><?php echo htmlspecialchars(substr($product, 0, 20)) . (strlen($product) > 20 ? '...' : ''); ?></span>
                                                    <span>$<?php echo number_format($prices[$index] ?? 0, 2); ?></span>
                                                </div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                        <?php if($order['item_count'] > 2): ?>
                                            <div style="color: #64748b; font-size: 0.75rem;">
                                                +<?php echo $order['item_count'] - 2; ?> more items
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <strong style="color: var(--primary); font-size: 1.1rem;">
                                        $<?php echo number_format($order['total'], 2); ?>
                                    </strong>
                                </td>
                                <td>
                                    <span class="status-badge" style="background: <?php echo $status['bg']; ?>; color: <?php echo $status['text']; ?>;">
                                        <i class="fas <?php echo $status['icon']; ?>"></i>
                                        <?php echo $order['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div><?php echo date('M d, Y', strtotime($order['created_at'])); ?></div>
                                    <div style="font-size: 0.75rem; color: #64748b;">
                                        <?php echo date('h:i A', strtotime($order['created_at'])); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="order_view.php?id=<?php echo $order['id']; ?>" class="btn-icon btn-view" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        
                                        <form method="POST" style="display: inline;" class="status-form">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <select name="status" class="status-select" onchange="this.form.submit()">
                                                <option value="Pending" <?php echo $order['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="Processing" <?php echo $order['status'] == 'Processing' ? 'selected' : ''; ?>>Processing</option>
                                                <option value="Completed" <?php echo $order['status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                                <option value="Cancelled" <?php echo $order['status'] == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                        
                                        <a href="?delete=<?php echo $order['id']; ?>" class="btn-icon btn-delete" onclick="return confirm('Delete this order?')" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if(empty($orders)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 3rem;">
                                    <i class="fas fa-shopping-cart" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                                    <p style="color: #64748b;">No orders found</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div class="mobile-orders">
                    <?php foreach($orders as $order): 
                        $status = $status_config[$order['status']] ?? $status_config['Pending'];
                    ?>
                    <div class="order-card">
                        <div class="order-card-header">
                            <span class="order-id-badge">#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></span>
                            <input type="checkbox" name="selected_orders[]" value="<?php echo $order['id']; ?>" class="checkbox order-checkbox">
                        </div>
                        
                        <div class="order-card-body">
                            <div class="order-card-row">
                                <span class="order-card-label">Customer:</span>
                                <span class="order-card-value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                            </div>
                            
                            <div class="order-card-row">
                                <span class="order-card-label">Phone:</span>
                                <span class="order-card-value"><?php echo htmlspecialchars($order['phone']); ?></span>
                            </div>
                            
                            <div class="order-card-row">
                                <span class="order-card-label">Total:</span>
                                <span class="order-card-value" style="color: var(--primary);">$<?php echo number_format($order['total'], 2); ?></span>
                            </div>
                            
                            <div class="order-card-row">
                                <span class="order-card-label">Status:</span>
                                <span class="status-badge" style="background: <?php echo $status['bg']; ?>; color: <?php echo $status['text']; ?>;">
                                    <i class="fas <?php echo $status['icon']; ?>"></i>
                                    <?php echo $order['status']; ?>
                                </span>
                            </div>
                            
                            <div class="order-card-row">
                                <span class="order-card-label">Date:</span>
                                <span class="order-card-value"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></span>
                            </div>
                            
                            <div class="order-card-row">
                                <span class="order-card-label">Items:</span>
                                <span class="order-card-value"><?php echo $order['item_count']; ?> products</span>
                            </div>
                        </div>
                        
                        <div class="order-card-footer">
                            <a href="order_view.php?id=<?php echo $order['id']; ?>" class="btn btn-outline" style="padding: 0.5rem;">
                                <i class="fas fa-eye"></i> View
                            </a>
                            
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <select name="status" onchange="this.form.submit()" style="padding: 0.5rem; border: 1px solid #e2e8f0; border-radius: 4px;">
                                    <option value="Pending" <?php echo $order['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Processing" <?php echo $order['status'] == 'Processing' ? 'selected' : ''; ?>>Processing</option>
                                    <option value="Completed" <?php echo $order['status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="Cancelled" <?php echo $order['status'] == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                                <input type="hidden" name="update_status" value="1">
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if(empty($orders)): ?>
                    <div style="text-align: center; padding: 3rem; background: white; border-radius: 8px;">
                        <i class="fas fa-shopping-cart" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                        <p style="color: #64748b;">No orders found</p>
                    </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Chart Section -->
        <div class="chart-section">
            <div class="chart-header">
                <h3 style="color: #0f172a;">Monthly Overview</h3>
                <div style="color: #64748b; font-size: 0.9rem;">Last 6 months</div>
            </div>
            
            <div class="chart-bars">
                <?php 
                $max_count = 0;
                foreach($monthly_data as $data) {
                    $max_count = max($max_count, $data['order_count']);
                }
                $max_count = $max_count ?: 1;
                
                foreach(array_reverse($monthly_data) as $data): 
                    $height = ($data['order_count'] / $max_count) * 180;
                ?>
                <div class="chart-bar-container">
                    <div class="chart-bar" style="height: <?php echo $height; ?>px;"></div>
                    <div class="chart-label"><?php echo date('M', strtotime($data['month'] . '-01')); ?></div>
                    <div style="font-size: 0.75rem; color: #94a3b8;"><?php echo $data['order_count']; ?> orders</div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <script>
        // Toggle sidebar on mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }

        // Show/hide menu toggle button based on screen size
        function checkScreenSize() {
            const menuToggle = document.querySelector('.menu-toggle');
            if(window.innerWidth <= 768) {
                menuToggle.style.display = 'block';
            } else {
                menuToggle.style.display = 'none';
                document.getElementById('sidebar').classList.remove('active');
            }
        }

        // Select all checkboxes
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.order-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
        });

        document.getElementById('selectAllTable')?.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.order-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
        });

        // Update select all when individual checkboxes change
        document.querySelectorAll('.order-checkbox').forEach(cb => {
            cb.addEventListener('change', function() {
                const allChecked = document.querySelectorAll('.order-checkbox:checked').length === document.querySelectorAll('.order-checkbox').length;
                document.getElementById('selectAll').checked = allChecked;
                if(document.getElementById('selectAllTable')) {
                    document.getElementById('selectAllTable').checked = allChecked;
                }
            });
        });

        // Confirm bulk action
        document.getElementById('bulkForm').addEventListener('submit', function(e) {
            if(e.submitter.name === 'bulk_update') {
                const selected = document.querySelectorAll('.order-checkbox:checked').length;
                if(selected === 0) {
                    e.preventDefault();
                    alert('Please select at least one order');
                }
            }
        });

        // Initialize
        window.addEventListener('load', checkScreenSize);
        window.addEventListener('resize', checkScreenSize);

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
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