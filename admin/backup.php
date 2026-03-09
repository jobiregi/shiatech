<?php
session_start();
require_once __DIR__ . '/includes/auth.php';
requireAuth();

// Only super_admin can backup
if ($_SESSION['admin_role'] !== 'super_admin') {
    header("Location: dashboard.php");
    exit;
}

$message = '';
$error = '';

if (isset($_POST['create_backup'])) {
    $backup_dir = __DIR__ . '/../backups/';
    
    // Create backup directory if it doesn't exist
    if (!file_exists($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    $filepath = $backup_dir . $filename;
    
    // Database configuration
    $host = 'localhost';
    $user = 'root';
    $pass = '';
    $db = 'shiatech_db';
    
    // Create backup using mysqldump (requires exec() enabled)
    $command = "mysqldump --host=$host --user=$user --password=$pass $db > $filepath 2>&1";
    $output = [];
    $return_var = 0;
    exec($command, $output, $return_var);
    
    if ($return_var === 0) {
        $message = "Backup created successfully: $filename";
        
        // Log activity
        require_once __DIR__ . '/../utils/helpers.php';
        logActivity($pdo, $_SESSION['admin_id'], 'backup_created', "Database backup created");
    } else {
        $error = "Backup failed: " . implode("\n", $output);
    }
}

// List existing backups
$backup_dir = __DIR__ . '/../backups/';
$backups = [];
if (file_exists($backup_dir)) {
    $files = scandir($backup_dir);
    foreach ($files as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
            $backups[] = [
                'name' => $file,
                'size' => filesize($backup_dir . $file),
                'date' => filemtime($backup_dir . $file)
            ];
        }
    }
    // Sort by date descending
    usort($backups, function($a, $b) {
        return $b['date'] - $a['date'];
    });
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Backup - Shiatech</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Add your styles */
        .backup-list {
            margin-top: 20px;
        }
        .backup-item {
            display: flex;
            justify-content: space-between;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
    </style>
</head>
<body>
    <h1>Database Backup</h1>
    
    <?php if($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <button type="submit" name="create_backup" class="btn btn-primary">
            <i class="fas fa-database"></i> Create New Backup
        </button>
    </form>
    
    <h2>Existing Backups</h2>
    <div class="backup-list">
        <?php foreach($backups as $backup): ?>
            <div class="backup-item">
                <span>
                    <i class="fas fa-file-archive"></i> 
                    <?php echo $backup['name']; ?> 
                    (<?php echo round($backup['size'] / 1024, 2); ?> KB)
                </span>
                <span>
                    <?php echo date('Y-m-d H:i:s', $backup['date']); ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>