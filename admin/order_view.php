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

// Get order ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($id === 0) {
    header("Location: orders.php");
    exit;
}

// Fetch order details
$stmt = $pdo->prepare("
    SELECT o.*, 
           COUNT(oi.id) as item_count,
           GROUP_CONCAT(p.name SEPARATOR '||') as product_names,
           GROUP_CONCAT(oi.price SEPARATOR '||') as product_prices,
           GROUP_CONCAT(p.id SEPARATOR '||') as product_ids
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE o.id = ?
    GROUP BY o.id
");
$stmt->execute([$id]);
$order = $stmt->fetch();

if(!$order) {
    header("Location: orders.php");
    exit;
}

// Process product data
$product_names = !empty($order['product_names']) ? explode('||', $order['product_names']) : [];
$product_prices = !empty($order['product_prices']) ? explode('||', $order['product_prices']) : [];
$product_ids = !empty($order['product_ids']) ? explode('||', $order['product_ids']) : [];

$items = [];
for($i = 0; $i < count($product_names); $i++) {
    $items[] = [
        'name' => $product_names[$i] ?? 'Unknown',
        'price' => $product_prices[$i] ?? 0,
        'id' => $product_ids[$i] ?? 0
    ];
}

// Handle status update
if(isset($_POST['update_status'])) {
    try {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$_POST['status'], $id]);
        
        // Log activity
        logActivity($pdo, $_SESSION['admin_id'], 'order_updated', "Order #$id status updated to {$_POST['status']}");
        
        $success = "Order status updated successfully!";
        
        // Refresh order data
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        
    } catch(PDOException $e) {
        $error = "Failed to update order: " . $e->getMessage();
    }
}

// Handle delete
if(isset($_POST['delete_order'])) {
    try {
        // Delete order items first
        $stmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
        $stmt->execute([$id]);
        
        // Delete order
        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
        $stmt->execute([$id]);
        
        logActivity($pdo, $_SESSION['admin_id'], 'order_deleted', "Order #$id deleted");
        
        header("Location: orders.php?msg=Order+deleted+successfully");
        exit;
        
    } catch(PDOException $e) {
        $error = "Failed to delete order: " . $e->getMessage();
    }
}

// Status colors
$status_colors = [
    'Pending' => ['bg' => '#fff3cd', 'text' => '#856404', 'icon' => 'fa-clock'],
    'Processing' => ['bg' => '#cce5ff', 'text' => '#004085', 'icon' => 'fa-sync-alt'],
    'Completed' => ['bg' => '#d4edda', 'text' => '#155724', 'icon' => 'fa-check-circle'],
    'Cancelled' => ['bg' => '#f8d7da', 'text' => '#721c24', 'icon' => 'fa-times-circle'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo str_pad($id, 5, '0', STR_PAD_LEFT); ?> - Shiatech Admin</title>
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

        /* Sidebar */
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

        /* Main Content */
        .main-content {
            margin-left: 260px;
            margin-top: 70px;
            padding: 30px;
            min-height: calc(100vh - 70px);
        }

        /* Page Header */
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
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-back:hover {
            background: #cbd5e0;
        }

        /* Alerts */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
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

        /* Order Details */
        .order-details {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .detail-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
        }

        .card-header h2 {
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-body {
            padding: 20px;
        }

        .info-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            width: 150px;
            color: #64748b;
            font-weight: 500;
        }

        .info-value {
            flex: 1;
            color: #1e293b;
            font-weight: 500;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        /* Items Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
        }

        .items-table th {
            text-align: left;
            padding: 12px;
            background: #f8fafc;
            color: #475569;
            font-weight: 600;
        }

        .items-table td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
        }

        .items-table tr:last-child td {
            border-bottom: none;
        }

        .total-row {
            background: #f8fafc;
            font-weight: 700;
        }

        .total-row td {
            border-top: 2px solid #e2e8f0;
        }

        /* Status Update Form */
        .status-form {
            margin-top: 20px;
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

        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
        }

        .form-group select:focus {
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

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        @media (max-width: 768px) {
            .order-details {
                grid-template-columns: 1fr;
            }

            .info-row {
                flex-direction: column;
                gap: 5px;
            }

            .info-label {
                width: 100%;
            }

            .items-table {
                font-size: 0.9rem;
            }

            .items-table th, 
            .items-table td {
                padding: 8px;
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
        <div class="page-header">
            <h1>
                <i class="fas fa-shopping-cart"></i>
                Order #<?php echo str_pad($id, 5, '0', STR_PAD_LEFT); ?>
            </h1>
            <a href="orders.php" class="btn-back">
                <i class="fas fa-arrow-left"></i>
                Back to Orders
            </a>
        </div>

        <?php if(isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="order-details">
            <!-- Left Column - Order Info -->
            <div>
                <!-- Customer Information -->
                <div class="detail-card" style="margin-bottom: 30px;">
                    <div class="card-header">
                        <h2><i class="fas fa-user"></i> Customer Information</h2>
                    </div>
                    <div class="card-body">
                        <div class="info-row">
                            <span class="info-label">Name:</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Phone:</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['phone']); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="detail-card">
                    <div class="card-header">
                        <h2><i class="fas fa-box"></i> Order Items</h2>
                    </div>
                    <div class="card-body">
                        <table class="items-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($items as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                                    <td>$<?php echo number_format($item['price'], 2); ?></td>
                                    <td>$<?php echo number_format($item['price'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="total-row">
                                    <td colspan="2"><strong>Total Amount:</strong></td>
                                    <td><strong>$<?php echo number_format($order['total'], 2); ?></strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Column - Order Status -->
            <div>
                <div class="detail-card">
                    <div class="card-header">
                        <h2><i class="fas fa-info-circle"></i> Order Details</h2>
                    </div>
                    <div class="card-body">
                        <div class="info-row">
                            <span class="info-label">Order ID:</span>
                            <span class="info-value">#<?php echo str_pad($id, 5, '0', STR_PAD_LEFT); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Date:</span>
                            <span class="info-value"><?php echo date('F d, Y h:i A', strtotime($order['created_at'])); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Status:</span>
                            <span class="info-value">
                                <?php 
                                $status = $status_colors[$order['status']] ?? $status_colors['Pending'];
                                ?>
                                <span class="status-badge" style="background: <?php echo $status['bg']; ?>; color: <?php echo $status['text']; ?>;">
                                    <i class="fas <?php echo $status['icon']; ?>"></i>
                                    <?php echo $order['status']; ?>
                                </span>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Total Items:</span>
                            <span class="info-value"><?php echo count($items); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Update Status Form -->
                <div class="detail-card" style="margin-top: 30px;">
                    <div class="card-header">
                        <h2><i class="fas fa-edit"></i> Update Status</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="status-form">
                            <div class="form-group">
                                <label>Order Status</label>
                                <select name="status">
                                    <option value="Pending" <?php echo $order['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Processing" <?php echo $order['status'] == 'Processing' ? 'selected' : ''; ?>>Processing</option>
                                    <option value="Completed" <?php echo $order['status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="Cancelled" <?php echo $order['status'] == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <button type="submit" name="update_status" class="btn btn-primary">
                                <i class="fas fa-sync-alt"></i>
                                Update Status
                            </button>
                        </form>

                        <div class="action-buttons">
                            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this order? This action cannot be undone.');">
                                <button type="submit" name="delete_order" class="btn btn-danger">
                                    <i class="fas fa-trash"></i>
                                    Delete Order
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