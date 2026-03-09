<?php
include 'includes/db.php';

echo "<h2>Updating Database for Frontend</h2>";

try {
    // Add timestamp columns if they don't exist
    $tables = ['products', 'workers', 'messages', 'bookings'];
    
    foreach($tables as $table) {
        $stmt = $pdo->query("SHOW COLUMNS FROM $table LIKE 'created_at'");
        if(!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE $table ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            echo "✓ Added created_at to $table table<br>";
        }
    }
    
    echo "<br><strong style='color:green;'>Database updated successfully!</strong><br>";
    echo "<a href='index.php'>Go to Homepage</a>";
    
} catch(PDOException $e) {
    echo "<p style='color:red;'>Error: " . $e->getMessage() . "</p>";
}
?>