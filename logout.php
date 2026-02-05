<?php
// logout.php
session_start();

if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
    // Show confirmation message
    echo '
    <div style="padding: 20px; text-align: center;">
        <h3>Confirm Logout</h3>
        <p>Are you sure you want to log out?</p>
        <a href="logout.php?confirm=yes" style="background: red; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;">Yes, Log Out</a>
        <a href="javascript:history.back()" style="background: gray; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin-left: 10px;">Cancel</a>
    </div>';
    exit();
}

// If confirmed, proceed with logout
$_SESSION = array();
session_destroy();

if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

header('Location: login.php');
exit();
?>