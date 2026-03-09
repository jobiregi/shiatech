<?php
// enable_htaccess.php - Re-enable .htaccess files

if(file_exists('.htaccess.bak')) {
    rename('.htaccess.bak', '.htaccess');
    echo "✅ .htaccess has been restored<br>";
}

if(file_exists('admin/.htaccess.bak')) {
    rename('admin/.htaccess.bak', 'admin/.htaccess');
    echo "✅ admin/.htaccess has been restored<br>";
}

if(file_exists('api/.htaccess.bak')) {
    rename('api/.htaccess.bak', 'api/.htaccess');
    echo "✅ api/.htaccess has been restored<br>";
}

echo "<h2>✅ All .htaccess files restored</h2>";
echo "<a href='index.php'>Test Homepage</a>";
?>