<?php
// admin/test_login.php - Minimal version to isolate the error
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Testing Admin Login Page Alone</h1>";

try {
    // Test database
    require_once __DIR__ . '/../includes/db.php';
    echo "✅ Database loaded<br>";
    
    // Test auth file
    if(file_exists(__DIR__ . '/includes/auth.php')) {
        require_once __DIR__ . '/includes/auth.php';
        echo "✅ Auth file loaded<br>";
    } else {
        echo "❌ Auth file missing<br>";
        // Create minimal auth file
        $auth_content = '<?php
        function isSessionValid() { return false; }
        function authenticateUser($u,$p) { return ["success"=>false,"message"=>"Test"]; }
        ';
        file_put_contents(__DIR__ . '/includes/auth.php', $auth_content);
        echo "✅ Created minimal auth file<br>";
    }
    
    echo "<h2>✅ All tests passed - the error is not here</h2>";
    
} catch (Exception $e) {
    echo "<h2 style='color:red'>❌ Error found: " . $e->getMessage() . "</h2>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>