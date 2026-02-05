<?php
// reset_password.php - One-click reset for Aisyah

echo "<h3>Resetting Aisyah's Password to 'password123'</h3>";

// Connect to database
try {
    $pdo = new PDO("mysql:host=localhost;dbname=andalusia_db", 'root', '');
    
    // Generate NEW hash for 'password123'
    $new_password = 'password123';
    $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
    
    echo "Old hash: " . substr('$2y$10$DWyXEW1vShm0KbDLZ2VKROZ...', 0, 30) . "...<br>";
    echo "New hash: " . $new_hash . "<br><br>";
    
    // Update the database
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'aisyah'");
    if ($stmt->execute([$new_hash])) {
        echo "<div style='background:#d4edda; padding:15px; border-radius:5px;'>";
        echo "✅ <strong>SUCCESS! Password Updated!</strong><br><br>";
        echo "Username: <strong>aisyah</strong><br>";
        echo "New Password: <strong>password123</strong><br><br>";
        echo "You can now login with these credentials.";
        echo "</div>";
    } else {
        echo "❌ Update failed";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>