<?php
include '../includes/db.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Fixer</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .success { color: green; padding: 10px; background: #e8f5e9; border-radius: 5px; margin: 10px 0; }
        .error { color: red; padding: 10px; background: #ffebee; border-radius: 5px; margin: 10px 0; }
        .btn { display: inline-block; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin-right: 10px; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔧 Database Fixer Tool</h1>";

try {
    echo "<h2>Checking and Fixing Database Structure...</h2>";
    
    // Fix bookings table
    echo "<h3>📊 Bookings Table:</h3>";
    $stmt = $pdo->query("SHOW COLUMNS FROM bookings LIKE 'status'");
    if(!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE bookings ADD COLUMN status ENUM('Pending','Confirmed','Completed','Cancelled') DEFAULT 'Pending' AFTER details");
        echo "<div class='success'>✅ Added 'status' column to bookings table</div>";
    } else {
        echo "<div class='success'>✅ 'status' column already exists</div>";
    }
    
    // Fix messages table
    echo "<h3>📧 Messages Table:</h3>";
    $stmt = $pdo->query("SHOW COLUMNS FROM messages LIKE 'is_read'");
    if(!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE messages ADD COLUMN is_read TINYINT(1) DEFAULT 0 AFTER message");
        echo "<div class='success'>✅ Added 'is_read' column to messages table</div>";
    } else {
        echo "<div class='success'>✅ 'is_read' column already exists</div>";
    }
    
    // Update existing records
    $pdo->exec("UPDATE bookings SET status = 'Pending' WHERE status IS NULL");
    $pdo->exec("UPDATE messages SET is_read = 0 WHERE is_read IS NULL");
    echo "<div class='success'>✅ Updated existing records with default values</div>";
    
    // Show current structure
    echo "<h3>📋 Current Table Structures:</h3>";
    
    echo "<h4>Bookings Table:</h4>";
    $columns = $pdo->query("SHOW COLUMNS FROM bookings")->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>";
    foreach($columns as $col) {
        echo $col['Field'] . " - " . $col['Type'] . " - Default: " . ($col['Default'] ?? 'NULL') . "\n";
    }
    echo "</pre>";
    
    echo "<h4>Messages Table:</h4>";
    $columns = $pdo->query("SHOW COLUMNS FROM messages")->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>";
    foreach($columns as $col) {
        echo $col['Field'] . " - " . $col['Type'] . " - Default: " . ($col['Default'] ?? 'NULL') . "\n";
    }
    echo "</pre>";
    
    echo "<div class='success'><strong>✅ Database fix completed successfully!</strong></div>";
    
} catch(PDOException $e) {
    echo "<div class='error'><strong>❌ Error:</strong> " . $e->getMessage() . "</div>";
}

echo "<br>
<a href='bookings.php' class='btn'>Go to Bookings</a>
<a href='messages.php' class='btn'>Go to Messages</a>
<a href='dashboard.php' class='btn'>Go to Dashboard</a>
</div>
</body>
</html>";
?>