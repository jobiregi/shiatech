<?php
// disable_htaccess.php - Temporarily disable .htaccess to test

if(file_exists('.htaccess')) {
    rename('.htaccess', '.htaccess.bak');
    echo "✅ .htaccess has been renamed to .htaccess.bak (disabled)<br>";
} else {
    echo "ℹ️ No .htaccess file found<br>";
}

if(file_exists('admin/.htaccess')) {
    rename('admin/.htaccess', 'admin/.htaccess.bak');
    echo "✅ admin/.htaccess has been disabled<br>";
}

if(file_exists('api/.htaccess')) {
    rename('api/.htaccess', 'api/.htaccess.bak');
    echo "✅ api/.htaccess has been disabled<br>";
}

echo "<h2>✅ All .htaccess files disabled</h2>";
echo "<p>Try accessing your site now. If it works, there's an error in your .htaccess files.</p>";
echo "<a href='index.php'>Test Homepage</a> | ";
echo "<a href='enable_htaccess.php'>Re-enable .htaccess</a>";
?>