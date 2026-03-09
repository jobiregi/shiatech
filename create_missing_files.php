<?php
// create_missing_files.php - Create any missing critical files

echo "<h1>📁 Missing Files Creator</h1>";

$files_to_create = [
    '404.php' => '<?php
// 404.php
http_response_code(404);
?>
<!DOCTYPE html>
<html>
<head>
    <title>404 - Page Not Found</title>
    <style>
        body { font-family: Arial; text-align: center; padding: 50px; }
        h1 { color: #667eea; }
    </style>
</head>
<body>
    <h1>404 - Page Not Found</h1>
    <p>The page you are looking for does not exist.</p>
    <a href="index.php">Go to Homepage</a>
</body>
</html>',
    
    '500.php' => '<?php
// 500.php
http_response_code(500);
?>
<!DOCTYPE html>
<html>
<head>
    <title>500 - Internal Server Error</title>
    <style>
        body { font-family: Arial; text-align: center; padding: 50px; }
        h1 { color: #dc3545; }
    </style>
</head>
<body>
    <h1>500 - Internal Server Error</h1>
    <p>Something went wrong on our servers. Please try again later.</p>
    <a href="index.php">Go to Homepage</a>
</body>
</html>',
    
    'admin/includes/auth.php' => '<?php
// admin/includes/auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isSessionValid() {
    return isset($_SESSION["admin"]);
}

function requireAuth() {
    if (!isset($_SESSION["admin"])) {
        header("Location: login.php");
        exit;
    }
}
?>'
];

foreach($files_to_create as $file => $content) {
    $dir = dirname($file);
    if($dir != '.' && !file_exists($dir)) {
        mkdir($dir, 0755, true);
        echo "✅ Created directory: $dir<br>";
    }
    
    if(!file_exists($file)) {
        file_put_contents($file, $content);
        echo "✅ Created file: $file<br>";
    } else {
        echo "ℹ️ File already exists: $file<br>";
    }
}

echo "<h2>✅ All missing files created!</h2>";
echo "<a href='error_check.php'>Run Error Check Again</a>";
?>