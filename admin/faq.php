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

// Handle Add FAQ
if(isset($_POST['add_faq'])) {
    $question = trim($_POST['question'] ?? '');
    $answer = trim($_POST['answer'] ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $status = isset($_POST['status']) ? 1 : 0;
    
    if(empty($question) || empty($answer)) {
        $error = "Question and answer are required";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO faq (question, answer, category, sort_order, status) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$question, $answer, $category, $sort_order, $status]);
            $message = "FAQ added successfully!";
            logActivity($pdo, $_SESSION['admin_id'], 'faq_added', "Added FAQ: " . substr($question, 0, 50));
        } catch(PDOException $e) {
            $error = "Failed to add FAQ: " . $e->getMessage();
        }
    }
}

// Handle Edit FAQ
if(isset($_POST['edit_faq'])) {
    $id = (int)$_POST['id'];
    $question = trim($_POST['question'] ?? '');
    $answer = trim($_POST['answer'] ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $status = isset($_POST['status']) ? 1 : 0;
    
    if(empty($question) || empty($answer)) {
        $error = "Question and answer are required";
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE faq 
                SET question = ?, answer = ?, category = ?, sort_order = ?, status = ?
                WHERE id = ?
            ");
            $stmt->execute([$question, $answer, $category, $sort_order, $status, $id]);
            $message = "FAQ updated successfully!";
            logActivity($pdo, $_SESSION['admin_id'], 'faq_updated', "Updated FAQ ID: $id");
        } catch(PDOException $e) {
            $error = "Failed to update FAQ: " . $e->getMessage();
        }
    }
}

// Handle Delete FAQ
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM faq WHERE id = ?");
        $stmt->execute([$id]);
        $message = "FAQ deleted successfully!";
        logActivity($pdo, $_SESSION['admin_id'], 'faq_deleted', "Deleted FAQ ID: $id");
    } catch(PDOException $e) {
        $error = "Failed to delete FAQ: " . $e->getMessage();
    }
}

// Handle Toggle Status
if(isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    try {
        $stmt = $pdo->prepare("UPDATE faq SET status = NOT status WHERE id = ?");
        $stmt->execute([$id]);
        $message = "FAQ status toggled!";
        logActivity($pdo, $_SESSION['admin_id'], 'faq_toggled', "Toggled FAQ ID: $id");
    } catch(PDOException $e) {
        $error = "Failed to toggle FAQ: " . $e->getMessage();
    }
}

// Fetch FAQs
$faqs = $pdo->query("SELECT * FROM faq ORDER BY sort_order ASC, created_at DESC")->fetchAll();

// Get FAQ for editing
$edit_faq = null;
if(isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM faq WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_faq = $stmt->fetch();
}

// Get unique categories
$categories = $pdo->query("SELECT DISTINCT category FROM faq ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

// Statistics
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM faq")->fetchColumn(),
    'active' => $pdo->query("SELECT COUNT(*) FROM faq WHERE status = 1")->fetchColumn(),
    'inactive' => $pdo->query("SELECT COUNT(*) FROM faq WHERE status = 0")->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ Management - Shiatech Admin</title>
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
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .faq-table {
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

        .faq-question {
            font-weight: 600;
            color: #333;
            max-width: 300px;
        }

        .faq-answer {
            color: #64748b;
            max-width: 400px;
        }

        .category-badge {
            background: #e2e8f0;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.8rem;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.9rem;
        }

        .btn-edit {
            background: #cce5ff;
            color: #004085;
        }

        .btn-toggle {
            background: #e2e8f0;
            color: #4a5568;
        }

        .btn-delete {
            background: #f8d7da;
            color: #721c24;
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
            min-height: 150px;
            resize: vertical;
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

        .sort-order {
            width: 60px;
            text-align: center;
        }

        @media (max-width: 768px) {
            table {
                font-size: 0.9rem;
            }
            
            td {
                padding: 10px;
            }
            
            .faq-question {
                max-width: 150px;
            }
            
            .faq-answer {
                max-width: 200px;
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
            <a href="faq.php" class="menu-item active"><i class="fas fa-question-circle"></i> FAQ</a>
            <a href="messages.php" class="menu-item"><i class="fas fa-envelope"></i> Messages</a>
            <a href="activity-log.php" class="menu-item"><i class="fas fa-history"></i> Activity Log</a>
        </div>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-question-circle"></i> FAQ Management</h1>
            <button class="btn btn-primary" onclick="openModal('addModal')">
                <i class="fas fa-plus"></i> Add FAQ
            </button>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div>Total FAQs</div>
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

        <div class="faq-table">
            <table>
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Question</th>
                        <th>Answer</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($faqs as $faq): ?>
                    <tr>
                        <td class="sort-order"><?php echo $faq['sort_order']; ?></td>
                        <td class="faq-question"><?php echo htmlspecialchars($faq['question']); ?></td>
                        <td class="faq-answer"><?php echo htmlspecialchars(substr($faq['answer'], 0, 100)) . '...'; ?></td>
                        <td><span class="category-badge"><?php echo htmlspecialchars($faq['category']); ?></span></td>
                        <td>
                            <span class="status-badge <?php echo $faq['status'] ? 'status-active' : 'status-inactive'; ?>">
                                <?php echo $faq['status'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td class="action-buttons">
                            <a href="?edit=<?php echo $faq['id']; ?>" class="btn btn-edit btn-sm">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="?toggle=<?php echo $faq['id']; ?>" class="btn btn-toggle btn-sm">
                                <i class="fas fa-sync-alt"></i>
                            </a>
                            <a href="?delete=<?php echo $faq['id']; ?>" class="btn btn-delete btn-sm" 
                               onclick="return confirm('Delete this FAQ?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Add Modal -->
    <div class="modal" id="addModal">
        <div class="modal-content">
            <h2>Add FAQ</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Question *</label>
                    <input type="text" name="question" required>
                </div>
                
                <div class="form-group">
                    <label>Answer *</label>
                    <textarea name="answer" required></textarea>
                </div>
                
                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Category</label>
                        <input type="text" name="category" list="categories" value="General">
                        <datalist id="categories">
                            <?php foreach($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>">
                            <?php endforeach; ?>
                            <option value="General">
                            <option value="Products">
                            <option value="Services">
                            <option value="Booking">
                            <option value="Payment">
                            <option value="Shipping">
                            <option value="Returns">
                        </datalist>
                    </div>
                    
                    <div class="form-group">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" value="0" min="0">
                    </div>
                </div>
                
                <div class="form-group checkbox-group">
                    <input type="checkbox" name="status" id="status" checked>
                    <label for="status">Active (visible on website)</label>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('addModal')">Cancel</button>
                    <button type="submit" name="add_faq" class="btn btn-primary">Add FAQ</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <?php if($edit_faq): ?>
    <div class="modal active" id="editModal">
        <div class="modal-content">
            <h2>Edit FAQ</h2>
            <form method="POST">
                <input type="hidden" name="id" value="<?php echo $edit_faq['id']; ?>">
                
                <div class="form-group">
                    <label>Question *</label>
                    <input type="text" name="question" value="<?php echo htmlspecialchars($edit_faq['question']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Answer *</label>
                    <textarea name="answer" required><?php echo htmlspecialchars($edit_faq['answer']); ?></textarea>
                </div>
                
                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Category</label>
                        <input type="text" name="category" value="<?php echo htmlspecialchars($edit_faq['category']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" value="<?php echo $edit_faq['sort_order']; ?>" min="0">
                    </div>
                </div>
                
                <div class="form-group checkbox-group">
                    <input type="checkbox" name="status" id="edit_status" <?php echo $edit_faq['status'] ? 'checked' : ''; ?>>
                    <label for="edit_status">Active (visible on website)</label>
                </div>
                
                <div class="modal-footer">
                    <a href="faq.php" class="btn">Cancel</a>
                    <button type="submit" name="edit_faq" class="btn btn-primary">Update FAQ</button>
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