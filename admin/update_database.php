<?php
include '../includes/db.php';

echo "<h2>Updating Database Structure</h2>";
echo "<pre>";

try {
    // Check if status column exists in bookings table
    $stmt = $pdo->query("SHOW COLUMNS FROM bookings LIKE 'status'");
    $statusExists = $stmt->fetch();
    
    if(!$statusExists) {
        $pdo->exec("ALTER TABLE bookings ADD COLUMN status ENUM('Pending','Confirmed','Completed','Cancelled') DEFAULT 'Pending' AFTER details");
        echo "✓ Added 'status' column to bookings table<br>";
    } else {
        echo "✓ 'status' column already exists in bookings table<br>";
    }
    
    // Check if is_read column exists in messages table
    $stmt = $pdo->query("SHOW COLUMNS FROM messages LIKE 'is_read'");
    $isReadExists = $stmt->fetch();
    
    if(!$isReadExists) {
        $pdo->exec("ALTER TABLE messages ADD COLUMN is_read TINYINT(1) DEFAULT 0 AFTER message");
        echo "✓ Added 'is_read' column to messages table<br>";
    } else {
        echo "✓ 'is_read' column already exists in messages table<br>";
    }
    
    // Update existing records
    $pdo->exec("UPDATE bookings SET status = 'Pending' WHERE status IS NULL");
    $pdo->exec("UPDATE messages SET is_read = 0 WHERE is_read IS NULL");
    echo "✓ Updated existing records with default values<br>";
    
    echo "<br><strong style='color: green;'>Database update completed successfully!</strong><br>";
    echo "<a href='bookings.php'>Go to Bookings</a> | <a href='messages.php'>Go to Messages</a>";
    
} catch(PDOException $e) {
    echo "<strong style='color: red;'>Error: " . $e->getMessage() . "</strong>";
}

echo "</pre>";
?>