<?php
// reset_all_members.php - Reset ALL member passwords
$users_passwords = [
    'member2' => 'member2pass',
    'member3' => 'member3pass', 
    'member4' => 'member4pass',
    'member5' => 'member5pass'
];

try {
    $pdo = new PDO("mysql:host=localhost;dbname=andalusia_db", 'root', '');
    
    echo "<h3>Resetting All Member Passwords</h3>";
    
    foreach ($users_passwords as $username => $password) {
        $new_hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
        $stmt->execute([$new_hash, $username]);
        
        echo "✅ $username → $password<br>";
    }
    
    echo "<br><strong>All passwords reset successfully!</strong><br>";
    echo "You can now login with:<br><br>";
    
    foreach ($users_passwords as $username => $password) {
        echo "Username: <strong>$username</strong> | Password: <strong>$password</strong><br>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>