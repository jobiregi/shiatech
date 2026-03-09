<?php
// debug.php - Single file to test each component
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔍 System Debugger</h1>";

// Test 1: Basic PHP
echo "<h2>Test 1: Basic PHP</h2>";
echo "✅ PHP is working<br>";

// Test 2: Database connection
echo "<h2>Test 2: Database Connection</h2>";
try {
    require_once 'includes/db.php';
    echo "✅ Database connection successful<br>";
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test 3: Config file
echo "<h2>Test 3: Config File</h2>";
try {
    require_once 'config/config.php';
    echo "✅ Config loaded<br>";
    echo "Site Name: " . SITE_NAME . "<br>";
} catch (Exception $e) {
    echo "❌ Config error: " . $e->getMessage() . "<br>";
}

// Test 4: Helpers file
echo "<h2>Test 4: Helpers File</h2>";
try {
    require_once 'utils/helpers.php';
    echo "✅ Helpers loaded<br>";
    echo "Test email validation: " . (validateEmail('test@test.com') ? '✅' : '❌') . "<br>";
} catch (Exception $e) {
    echo "❌ Helpers error: " . $e->getMessage() . "<br>";
}

// Test 5: Session start
echo "<h2>Test 5: Session</h2>";
session_start();
$_SESSION['test'] = 'working';
echo "✅ Session started<br>";
echo "Session test value: " . ($_SESSION['test'] ?? 'not set') . "<br>";

// Test 6: Check critical files
echo "<h2>Test 6: Critical Files</h2>";
$files = [
    'index.php',
    'admin/login.php',
    'admin/includes/auth.php',
    'admin/dashboard.php'
];

foreach($files as $file) {
    if(file_exists($file)) {
        echo "✅ $file exists<br>";
    } else {
        echo "❌ $file MISSING<br>";
    }
}

// Test 7: PHP Extensions
echo "<h2>Test 7: PHP Extensions</h2>";
$required_extensions = ['pdo_mysql', 'session', 'json', 'gd'];
foreach($required_extensions as $ext) {
    if(extension_loaded($ext)) {
        echo "✅ $ext loaded<br>";
    } else {
        echo "❌ $ext NOT loaded<br>";
    }
}

// Test 8: Memory limit
echo "<h2>Test 8: PHP Settings</h2>";
echo "Memory limit: " . ini_get('memory_limit') . "<br>";
echo "Max execution time: " . ini_get('max_execution_time') . "s<br>";
echo "Upload max size: " . ini_get('upload_max_filesize') . "<br>";

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ul>";
echo "<li><a href='test_page.php'>Test individual page</a></li>";
echo "<li><a href='admin/test_login.php'>Test admin login page alone</a></li>";
echo "<li><a href='check_errors.php'>Check PHP error log</a></li>";
echo "</ul>";
?>