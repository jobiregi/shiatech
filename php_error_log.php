<?php
// php_error_log.php - Enable detailed error logging

// Set error reporting to maximum
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set error log file
$log_file = __DIR__ . '/error.log';
ini_set('error_log', $log_file);

// Test error logging
error_log("[" . date('Y-m-d H:i:s') . "] Error logging initialized");

echo "<h1>📝 PHP Error Logging Configured</h1>";
echo "Error log file: $log_file<br>";
echo "File is " . (is_writable(dirname($log_file)) ? "writable" : "NOT writable") . "<br>";

if(file_exists($log_file)) {
    echo "Log file size: " . filesize($log_file) . " bytes<br>";
    echo "Last modified: " . date("Y-m-d H:i:s", filemtime($log_file)) . "<br>";
    
    echo "<h2>Recent Errors:</h2>";
    echo "<pre style='background: #f4f4f4; padding: 10px; max-height: 300px; overflow: auto;'>";
    $lines = file($log_file);
    $last_lines = array_slice($lines, -20);
    foreach($last_lines as $line) {
        echo htmlspecialchars($line);
    }
    echo "</pre>";
}

echo "<p><a href='test_error.php'>Test error logging</a></p>";
?>