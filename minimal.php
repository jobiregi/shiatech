<?php
// minimal.php - Absolute minimal page to test
?>
<!DOCTYPE html>
<html>
<head>
    <title>Minimal Test</title>
</head>
<body>
    <h1>✅ Minimal PHP Page Working</h1>
    <p>If you see this, PHP is working.</p>
    
    <?php
    echo "<p>PHP Version: " . phpversion() . "</p>";
    
    // Test database
    try {
        require_once 'includes/db.php';
        echo "<p style='color:green'>✅ Database connection successful</p>";
    } catch(Exception $e) {
        echo "<p style='color:red'>❌ Database error: " . $e->getMessage() . "</p>";
    }
    ?>
    
    <p><a href="index.php">Try main index</a></p>
</body>
</html>