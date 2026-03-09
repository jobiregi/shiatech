<?php
session_start();
include '../includes/db.php';

if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// Get product ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($id === 0) {
    header("Location: products.php");
    exit;
}

// Fetch product data
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if(!$product) {
    header("Location: products.php");
    exit;
}

$message = "";
$error = "";

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validate inputs
    $name = trim($_POST['name']);
    $category = trim($_POST['category']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    
    $errors = [];
    
    if(empty($name)) $errors[] = "Product name is required";
    if(empty($category)) $errors[] = "Category is required";
    if($price <= 0) $errors[] = "Price must be greater than 0";
    if($stock < 0) $errors[] = "Stock cannot be negative";
    
    // Handle image upload
    $image_name = $product['image']; // Keep existing image by default
    
    if(isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if(!in_array($_FILES['image']['type'], $allowed_types)) {
            $errors[] = "Invalid image type. Only JPG, PNG, GIF, and WEBP are allowed";
        }
        
        if($_FILES['image']['size'] > $max_size) {
            $errors[] = "Image size must be less than 5MB";
        }
        
        if(empty($errors)) {
            // Delete old image if exists
            if($product['image'] && file_exists('../uploads/' . $product['image'])) {
                unlink('../uploads/' . $product['image']);
            }
            
            // Generate unique filename
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image_name = uniqid() . '_' . time() . '.' . $ext;
            $upload_path = '../uploads/' . $image_name;
            
            // Create uploads directory if it doesn't exist
            if(!file_exists('../uploads')) {
                mkdir('../uploads', 0777, true);
            }
            
            if(!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $errors[] = "Failed to upload image";
                $image_name = $product['image']; // Revert to old image
            }
        }
    }
    
    // Handle image delete
    if(isset($_POST['delete_image']) && $_POST['delete_image'] == '1' && $product['image']) {
        if(file_exists('../uploads/' . $product['image'])) {
            unlink('../uploads/' . $product['image']);
        }
        $image_name = null;
    }
    
    if(empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE products SET name=?, category=?, description=?, price=?, stock=?, image=? WHERE id=?");
            $stmt->execute([$name, $category, $description, $price, $stock, $image_name, $id]);
            
            $_SESSION['success_message'] = "Product updated successfully!";
            header("Location: products.php");
            exit;
            
        } catch(PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - Shiatech Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Same styles as product_add.php */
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
            width: 250px;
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
            margin-left: 250px;
            margin-top: 70px;
            padding: 30px;
        }

        .form-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 30px;
            max-width: 800px;
            margin: 0 auto;
        }

        .form-container h2 {
            color: #333;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-container h2 i {
            color: #667eea;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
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

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .image-upload-area {
            border: 2px dashed #e2e8f0;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #f8fafc;
        }

        .image-upload-area:hover {
            border-color: #667eea;
            background: #f0f4ff;
        }

        .image-upload-area i {
            font-size: 3rem;
            color: #a0aec0;
            margin-bottom: 10px;
        }

        .image-upload-area p {
            color: #64748b;
            margin-bottom: 5px;
        }

        .image-upload-area small {
            color: #94a3b8;
            font-size: 0.85rem;
        }

        .current-image {
            margin: 20px 0;
            padding: 20px;
            background: #f8fafc;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .current-image img {
            max-width: 100px;
            max-height: 100px;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
        }

        .current-image-info {
            flex: 1;
        }

        .current-image-info p {
            color: #64748b;
            margin-bottom: 10px;
        }

        .btn-delete-image {
            background: #f8d7da;
            color: #721c24;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-delete-image:hover {
            background: #f5c6cb;
        }

        .image-preview {
            max-width: 200px;
            max-height: 200px;
            margin: 20px auto;
            border-radius: 8px;
            display: none;
            border: 2px solid #e2e8f0;
        }

        .image-preview.active {
            display: block;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #4a5568;
        }

        .btn-secondary:hover {
            background: #cbd5e0;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }

            .form-actions .btn {
                width: 100%;
                justify-content: center;
            }

            .current-image {
                flex-direction: column;
                text-align: center;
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
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>
    </header>

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-menu">
            <a href="dashboard.php" class="menu-item">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="products.php" class="menu-item active">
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
        <div class="form-container">
            <h2>
                <i class="fas fa-edit"></i>
                Edit Product
            </h2>

            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" id="productForm">
                <div class="form-group">
                    <label for="name">Product Name *</label>
                    <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($product['name']); ?>">
                </div>

                <div class="form-group">
                    <label for="category">Category *</label>
                    <select id="category" name="category" required>
                        <option value="">Select Category</option>
                        <option value="Laptops" <?php echo $product['category'] == 'Laptops' ? 'selected' : ''; ?>>Laptops</option>
                        <option value="Desktops" <?php echo $product['category'] == 'Desktops' ? 'selected' : ''; ?>>Desktops</option>
                        <option value="Servers" <?php echo $product['category'] == 'Servers' ? 'selected' : ''; ?>>Servers</option>
                        <option value="Networking" <?php echo $product['category'] == 'Networking' ? 'selected' : ''; ?>>Networking</option>
                        <option value="Security" <?php echo $product['category'] == 'Security' ? 'selected' : ''; ?>>Security Systems</option>
                        <option value="Accessories" <?php echo $product['category'] == 'Accessories' ? 'selected' : ''; ?>>Accessories</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Price ($) *</label>
                        <input type="number" id="price" name="price" step="0.01" min="0" required value="<?php echo $product['price']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="stock">Stock Quantity *</label>
                        <input type="number" id="stock" name="stock" min="0" required value="<?php echo $product['stock']; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"><?php echo htmlspecialchars($product['description']); ?></textarea>
                </div>

                <?php if($product['image']): ?>
                <div class="current-image">
                    <img src="../uploads/<?php echo htmlspecialchars($product['image']); ?>" alt="Current product image">
                    <div class="current-image-info">
                        <p><strong>Current Image:</strong> <?php echo htmlspecialchars($product['image']); ?></p>
                        <button type="button" class="btn-delete-image" onclick="deleteImage()">
                            <i class="fas fa-trash"></i>
                            Remove Image
                        </button>
                        <input type="hidden" name="delete_image" id="delete_image" value="0">
                    </div>
                </div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Update Image (leave empty to keep current)</label>
                    <div class="image-upload-area" onclick="document.getElementById('image').click()">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to upload new image</p>
                        <small>PNG, JPG, GIF, WEBP (Max 5MB)</small>
                    </div>
                    <input type="file" id="image" name="image" accept="image/*" style="display: none;" onchange="previewImage(this)">
                    <img id="imagePreview" class="image-preview" src="#" alt="Preview">
                </div>

                <div class="form-actions">
                    <a href="products.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Update Product
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.classList.add('active');
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        function deleteImage() {
            if(confirm('Are you sure you want to remove this image?')) {
                document.getElementById('delete_image').value = '1';
                // Hide the current image section
                document.querySelector('.current-image').style.display = 'none';
            }
        }

        // Validate form before submit
        document.getElementById('productForm').addEventListener('submit', function(e) {
            const price = document.getElementById('price').value;
            const stock = document.getElementById('stock').value;
            
            if(price <= 0) {
                e.preventDefault();
                alert('Price must be greater than 0');
            }
            
            if(stock < 0) {
                e.preventDefault();
                alert('Stock cannot be negative');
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