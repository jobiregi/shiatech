<?php
// troubleshoot.php - Interactive troubleshooter
error_reporting(E_ALL);
ini_set('display_errors', 1);

$step = $_GET['step'] ?? 1;

echo "<h1>🔧 Interactive Troubleshooter</h1>";

switch($step) {
    case 1:
        echo "<h2>Step 1: Basic PHP Test</h2>";
        echo "✅ PHP is running<br>";
        echo "<a href='?step=2'>Next: Test Includes</a>";
        break;
        
    case 2:
        echo "<h2>Step 2: Testing Includes</h2>";
        
        $files_to_test = [
            'includes/db.php',
            'config/config.php',
            'utils/helpers.php'
        ];
        
        $all_ok = true;
        foreach($files_to_test as $file) {
            if(file_exists($file)) {
                echo "✅ Found $file<br>";
                try {
                    include_once $file;
                    echo "  └─ Loaded successfully<br>";
                } catch(Exception $e) {
                    echo "  └─ ❌ Error: " . $e->getMessage() . "<br>";
                    $all_ok = false;
                }
            } else {
                echo "❌ Missing $file<br>";
                $all_ok = false;
            }
        }
        
        if($all_ok) {
            echo "<p style='color:green'>✅ All includes working</p>";
            echo "<a href='?step=3'>Next: Test Database</a>";
        } else {
            echo "<p style='color:red'>❌ Fix missing files first</p>";
            echo "<a href='create_missing_files.php'>Create missing files</a>";
        }
        break;
        
    case 3:
        echo "<h2>Step 3: Database Test</h2>";
        try {
            require_once 'includes/db.php';
            echo "✅ Connected to database<br>";
            
            // Test query
            $result = $pdo->query("SELECT 1");
            echo "✅ Can execute queries<br>";
            
            // Check tables
            $tables = ['admins', 'products', 'settings'];
            foreach($tables as $table) {
                try {
                    $pdo->query("SELECT 1 FROM $table LIMIT 1");
                    echo "✅ Table '$table' exists<br>";
                } catch(Exception $e) {
                    echo "❌ Table '$table' missing<br>";
                }
            }
            
            echo "<a href='?step=4'>Next: Test Session</a>";
            
        } catch(Exception $e) {
            echo "❌ Database error: " . $e->getMessage() . "<br>";
        }
        break;
        
    case 4:
        echo "<h2>Step 4: Session Test</h2>";
        session_start();
        $_SESSION['test'] = time();
        echo "✅ Session started<br>";
        echo "Session ID: " . session_id() . "<br>";
        echo "Test value: " . ($_SESSION['test'] ?? 'not set') . "<br>";
        
        echo "<a href='?step=5'>Next: Test Admin</a>";
        break;
        
    case 5:
        echo "<h2>Step 5: Admin Access Test</h2>";
        
        if(file_exists('admin/login.php')) {
            echo "✅ Admin login page exists<br>";
            echo "<a href='admin/login.php' target='_blank'>Try admin login</a><br>";
        } else {
            echo "❌ Admin login page missing<br>";
        }
        
        if(file_exists('admin/includes/auth.php')) {
            echo "✅ Auth file exists<br>";
            include_once 'admin/includes/auth.php';
            
            if(function_exists('isSessionValid')) {
                echo "  └─ isSessionValid() function exists<br>";
            } else {
                echo "  └─ ❌ isSessionValid() missing<br>";
            }
        } else {
            echo "❌ Auth file missing<br>";
        }
        
        echo "<hr>";
        echo "<h3>Final Test:</h3>";
        echo "<a href='index.php'>Try main index.php</a><br>";
        echo "<a href='admin/login.php'>Try admin login.php</a><br>";
        break;
}
?>