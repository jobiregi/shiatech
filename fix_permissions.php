<?php
// fix_permissions.php - Fix file permissions for Windows/XAMPP

echo "<h1>🔧 File Permissions Fixer</h1>";

function fixPermissions($path) {
    if(is_dir($path)) {
        chmod($path, 0755);
        echo "📁 Fixed permissions for directory: $path<br>";
        
        $files = scandir($path);
        foreach($files as $file) {
            if($file != '.' && $file != '..') {
                fixPermissions($path . '/' . $file);
            }
        }
    } else {
        chmod($path, 0644);
        echo "📄 Fixed permissions for file: $path<br>";
    }
}

// Fix root directory
echo "<h2>Fixing root directory...</h2>";
fixPermissions(__DIR__);

// Fix uploads directory specifically (needs write permission)
if(!file_exists('uploads')) {
    mkdir('uploads', 0777, true);
    echo "✅ Created uploads directory<br>";
} else {
    chmod('uploads', 0777);
    echo "✅ Fixed uploads permissions<br>";
}

echo "<h2>✅ All permissions fixed!</h2>";
echo "<a href='index.php'>Go to Homepage</a>";
?>