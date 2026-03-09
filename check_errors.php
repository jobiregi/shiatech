<?php
// check_errors.php - Direct error log viewer
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>📋 PHP Error Log Viewer</h1>";

// Try to find the error log
$possible_logs = [
    ini_get('error_log'),
    'C:/xampp/php/logs/php_error_log',
    'C:/xampp/apache/logs/error.log',
    __DIR__ . '/error.log',
    __DIR__ . '/logs/error.log'
];

$found_log = false;
foreach($possible_logs as $log) {
    if($log && file_exists($log)) {
        echo "<h2>Found log: $log</h2>";
        $size = filesize($log);
        echo "Size: " . round($size / 1024, 2) . " KB<br>";
        echo "Modified: " . date("Y-m-d H:i:s", filemtime($log)) . "<br>";
        
        // Read last 50 lines
        $lines = file($log);
        $last_lines = array_slice($lines, -50);
        
        echo "<h3>Last 50 lines:</h3>";
        echo "<pre style='background:#f4f4f4; padding:10px; max-height:400px; overflow:auto;'>";
        foreach($last_lines as $line) {
            // Color code errors
            if(stripos($line, 'error') !== false || stripos($line, 'fatal') !== false) {
                echo "<span style='color:red'>" . htmlspecialchars($line) . "</span>";
            } elseif(stripos($line, 'warning') !== false) {
                echo "<span style='color:orange'>" . htmlspecialchars($line) . "</span>";
            } else {
                echo htmlspecialchars($line);
            }
        }
        echo "</pre>";
        $found_log = true;
        break;
    }
}

if(!$found_log) {
    echo "<p style='color:red'>❌ No error log found</p>";
    
    // Create a simple error log
    $log_file = __DIR__ . '/error.log';
    ini_set('error_log', $log_file);
    error_log("Test error log created");
    
    if(file_exists($log_file)) {
        echo "✅ Created error log at: $log_file<br>";
        echo "<a href='?view=" . urlencode($log_file) . "'>View log</a>";
    }
}

// If specific log requested
if(isset($_GET['view']) && file_exists($_GET['view'])) {
    echo "<h2>Viewing: " . htmlspecialchars($_GET['view']) . "</h2>";
    echo "<pre style='background:#f4f4f4; padding:10px; max-height:500px; overflow:auto;'>";
    echo htmlspecialchars(file_get_contents($_GET['view']));
    echo "</pre>";
}
?>