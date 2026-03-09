<?php
$upload_dir = '../uploads/';

if (!file_exists($upload_dir)) {
    if (mkdir($upload_dir, 0777, true)) {
        echo "✅ Uploads directory created successfully!<br>";
    } else {
        echo "❌ Failed to create uploads directory<br>";
    }
} else {
    echo "✅ Uploads directory already exists<br>";
}

// Check if directory is writable
if (is_writable($upload_dir)) {
    echo "✅ Uploads directory is writable<br>";
} else {
    echo "❌ Uploads directory is not writable. Please set permissions to 777.<br>";
}

echo "<br><a href='product_add.php'>Go to Add Product Page</a>";
?>