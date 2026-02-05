<?php
// test_connection.php
$host = 'localhost';
$dbname = 'andalusia_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    echo "✅ Connected to database!<br>";
    
    // Check tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll();
    echo "Tables found: ";
    foreach ($tables as $table) {
        echo $table[0] . ", ";
    }
    
    echo "<br><br>Checking users table:<br>";
    $users = $pdo->query("SELECT * FROM users")->fetchAll();
    foreach ($users as $u) {
        echo "User: " . $u['username'] . " | Password: " . substr($u['password'], 0, 30) . "...<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>