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

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Filters
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Build query
$sql = "SELECT l.*, a.username as admin_name 
        FROM activity_log l 
        LEFT JOIN admins a ON l.user_id = a.id 
        WHERE 1=1";
$count_sql = "SELECT COUNT(*) FROM activity_log WHERE 1=1";
$params = [];

if($user_id > 0) {
    $sql .= " AND l.user_id = ?";
    $count_sql .= " AND user_id = ?";
    $params[] = $user_id;
}

if(!empty($action)) {
    $sql .= " AND l.action LIKE ?";
    $count_sql .= " AND action LIKE ?";
    $params[] = "%$action%";
}

// Get total count
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_logs = $stmt->fetchColumn();

// Get logs
$sql .= " ORDER BY l.created_at DESC LIMIT " . intval($limit) . " OFFSET " . intval($offset);
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$total_pages = ceil($total_logs / $limit);

// Get unique actions for filter
$actions = $pdo->query("SELECT DISTINCT action FROM activity_log ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);

// Get admins for filter
$admins = $pdo->query("SELECT id, username FROM admins ORDER BY username")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Log - Shiatech Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Add your admin styles */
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
            margin-bottom: 30px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 5px;
        }

        .btn-filter {
            padding: 10px 20px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .log-table {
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

        .log-time {
            white-space: nowrap;
            color: #64748b;
            font-size: 0.9rem;
        }

        .log-action {
            background: #e2e8f0;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .ip-address {
            font-family: monospace;
            color: #64748b;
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

        .clear-btn {
            padding: 10px 20px;
            background: #e2e8f0;
            color: #333;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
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
            <a href="messages.php" class="menu-item"><i class="fas fa-envelope"></i> Messages</a>
            <a href="activity-log.php" class="menu-item active"><i class="fas fa-history"></i> Activity Log</a>
        </div>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-history"></i> Activity Log</h1>
        </div>

        <form method="GET" class="filter-section">
            <div class="filter-group">
                <select name="user_id">
                    <option value="">All Users</option>
                    <?php foreach($admins as $admin): ?>
                        <option value="<?php echo $admin['id']; ?>" <?php echo $user_id == $admin['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($admin['username']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <select name="action">
                    <option value="">All Actions</option>
                    <?php foreach($actions as $act): ?>
                        <option value="<?php echo htmlspecialchars($act); ?>" <?php echo $action == $act ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($act); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <button type="submit" class="btn-filter">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>
            </div>
            
            <div class="filter-group">
                <a href="activity-log.php" class="clear-btn">
                    <i class="fas fa-times"></i> Clear
                </a>
            </div>
        </form>

        <div class="log-table">
            <table>
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($logs as $log): ?>
                    <tr>
                        <td class="log-time">
                            <?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($log['admin_name'] ?: 'System'); ?>
                        </td>
                        <td>
                            <span class="log-action"><?php echo htmlspecialchars($log['action']); ?></span>
                        </td>
                        <td><?php echo htmlspecialchars($log['description']); ?></td>
                        <td class="ip-address"><?php echo htmlspecialchars($log['ip_address'] ?: 'N/A'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if($total_pages > 1): ?>
        <div class="pagination">
            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>&user_id=<?php echo $user_id; ?>&action=<?php echo urlencode($action); ?>" 
                   class="page-link <?php echo $page == $i ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </main>
</body>
</html>