<?php
session_start();
include '../includes/db.php';

// Check if logged in and has super_admin role
if(!isset($_SESSION['admin']) || $_SESSION['admin_role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";

// Handle user actions
if(isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // Prevent deleting yourself
    if($id == $_SESSION['admin_id']) {
        $error = "You cannot delete your own account!";
    } else {
        if($_GET['action'] === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
            if($stmt->execute([$id])) {
                $message = "Admin deleted successfully.";
            } else {
                $error = "Failed to delete admin.";
            }
        } elseif($_GET['action'] === 'toggle_status') {
            $stmt = $pdo->prepare("UPDATE admins SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id = ?");
            if($stmt->execute([$id])) {
                $message = "Admin status updated successfully.";
            } else {
                $error = "Failed to update admin status.";
            }
        }
    }
}

// Fetch all admins
$admins = $pdo->query("SELECT * FROM admins ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Admins - Shiatech</title>
    <link rel="stylesheet" href="css/admin.css">
    <style>
        .container {
            padding: 20px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .btn {
            padding: 10px 20px;
            background: #007bff;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
        }
        .btn:hover {
            background: #0056b3;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f8f9fa;
            font-weight: 600;
        }
        tr:hover {
            background: #f5f5f5;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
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
        .role-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            background: #e2e3e5;
            color: #383d41;
        }
        .role-super_admin {
            background: #cce5ff;
            color: #004085;
        }
        .actions a {
            margin-right: 10px;
            text-decoration: none;
            color: #007bff;
        }
        .actions a.delete {
            color: #dc3545;
        }
        .message {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .success {
            background: #d4edda;
            color: #155724;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="header">
            <h1>Manage Administrators</h1>
            <a href="register.php" class="btn">Add New Admin</a>
        </div>
        
        <?php if($message): ?>
            <div class="message success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="message error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($admins as $admin): ?>
                <tr>
                    <td><?= $admin['id'] ?></td>
                    <td><?= htmlspecialchars($admin['username']) ?></td>
                    <td><?= htmlspecialchars($admin['full_name'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($admin['email']) ?></td>
                    <td>
                        <span class="role-badge <?= $admin['role'] === 'super_admin' ? 'role-super_admin' : '' ?>">
                            <?= ucfirst(str_replace('_', ' ', $admin['role'])) ?>
                        </span>
                    </td>
                    <td>
                        <span class="status-badge status-<?= $admin['status'] ?>">
                            <?= ucfirst($admin['status']) ?>
                        </span>
                    </td>
                    <td><?= $admin['last_login'] ? date('Y-m-d H:i', strtotime($admin['last_login'])) : 'Never' ?></td>
                    <td><?= date('Y-m-d', strtotime($admin['created_at'])) ?></td>
                    <td class="actions">
                        <?php if($admin['id'] != $_SESSION['admin_id']): ?>
                            <a href="?action=toggle_status&id=<?= $admin['id'] ?>" 
                               onclick="return confirm('Toggle status for this admin?')">
                                <?= $admin['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                            </a>
                            <a href="?action=delete&id=<?= $admin['id'] ?>" 
                               class="delete" 
                               onclick="return confirm('Are you sure you want to delete this admin?')">Delete</a>
                        <?php else: ?>
                            <span style="color: #999;">Current User</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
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