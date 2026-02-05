<?php
// Generate a new hashed password for 'password123'
$new_hash = password_hash('password123', PASSWORD_BCRYPT);

// Update the database
try {
    $pdo = new PDO("mysql:host=localhost;dbname=andalusia_db", 'root', '');
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'aisyah'");
    $stmt->execute([$new_hash]);
    
    echo "Password updated!<br>";
    echo "Username: aisyah<br>";
    echo "Password: password123<br>";
    echo "New hash: " . $new_hash;
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>