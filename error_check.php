<?php
// error_check.php - Run this to see what's causing the 500 error
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔍 Error Diagnostic Tool</h1>";

// Check PHP version
echo "<h2>PHP Information</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Server Software: " . $_SERVER['SERVER_SOFTWARE'] . "<br>";
echo "<br>";

// Check critical files
$critical_files = [
    'index.php',
    'includes/db.php',
    'config/config.php',
    'utils/helpers.php',
    'admin/login.php',
    'admin/includes/auth.php'
];

echo "<h2>📁 Critical Files Check</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>File</th><th>Status</th><th>Size</th><th>Last Modified</th></tr>";

foreach($critical_files as $file) {
    if(file_exists($file)) {
        $size = filesize($file);
        $modified = date("Y-m-d H:i:s", filemtime($file));
        echo "<tr style='background-color: #d4edda'>";
        echo "<td>$file</td>";
        echo "<td>✅ EXISTS</td>";
        echo "<td>$size bytes</td>";
        echo "<td>$modified</td>";
    } else {
        echo "<tr style='background-color: #f8d7da'>";
        echo "<td>$file</td>";
        echo "<td>❌ MISSING</td>";
        echo "<td>-</td>";
        echo "<td>-</td>";
    }
    echo "</tr>";
}
echo "</table><br>";

// Check for syntax errors in recent files
echo "<h2>🔧 Syntax Check</h2>";

function checkSyntax($file) {
    $output = shell_exec("php -l " . escapeshellarg($file) . " 2>&1");
    return strpos($output, 'No syntax errors') !== false;
}

$recent_files = glob("*.php");
$recent_files = array_merge($recent_files, glob("admin/*.php"));
$recent_files = array_merge($recent_files, glob("includes/*.php"));
$recent_files = array_merge($recent_files, glob("config/*.php"));
$recent_files = array_merge($recent_files, glob("utils/*.php"));

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>File</th><th>Syntax</th></tr>";

foreach($recent_files as $file) {
    if(file_exists($file)) {
        if(checkSyntax($file)) {
            echo "<tr style='background-color: #d4edda'>";
            echo "<td>$file</td><td>✅ OK</td>";
        } else {
            echo "<tr style='background-color: #f8d7da'>";
            echo "<td>$file</td><td>❌ ERROR</td>";
        }
        echo "</tr>";
    }
}
echo "</table><br>";

// Check .htaccess file
echo "<h2>🔒 .htaccess Check</h2>";
if(file_exists('.htaccess')) {
    echo "✅ .htaccess exists<br>";
    echo "Content:<br>";
    echo "<pre style='background: #f4f4f4; padding: 10px;'>";
    echo htmlspecialchars(file_get_contents('.htaccess'));
    echo "</pre>";
} else {
    echo "❌ .htaccess missing<br>";
}

// Check PHP error log
echo "<h2>📋 Recent PHP Errors</h2>";
$log_file = ini_get('error_log');
if($log_file && file_exists($log_file)) {
    $lines = file($log_file);
    $last_lines = array_slice($lines, -20);
    echo "<pre style='background: #f4f4f4; padding: 10px; max-height: 300px; overflow: auto;'>";
    foreach($last_lines as $line) {
        echo htmlspecialchars($line);
    }
    echo "</pre>";
} else {
    echo "No error log found or error logging disabled.<br>";
}

// Check Apache error log (XAMPP specific)
$apache_log = 'C:/xampp/apache/logs/error.log';
if(file_exists($apache_log)) {
    echo "<h2>📋 Apache Error Log (last 20 lines)</h2>";
    $lines = file($apache_log);
    $last_lines = array_slice($lines, -20);
    echo "<pre style='background: #f4f4f4; padding: 10px; max-height: 300px; overflow: auto;'>";
    foreach($last_lines as $line) {
        echo htmlspecialchars($line);
    }
    echo "</pre>";
}

echo "<hr>";
echo "<h3>🛠️ Quick Fixes:</h3>";
echo "<ul>";
echo "<li><a href='fix_permissions.php'>Fix File Permissions</a></li>";
echo "<li><a href='create_missing_files.php'>Create Missing Files</a></li>";
echo "<li><a href='disable_htaccess.php'>Disable .htaccess (Temporary)</a></li>";
echo "</ul>";
?>