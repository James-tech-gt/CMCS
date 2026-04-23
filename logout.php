<?php
session_start();
require_once 'db.php';

// Clear remember me token from database
if(isset($_SESSION['user_id'])){
    $stmt = $conn->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
}

// Clear cookies
setcookie('remember_token', '', time() - 3600, '/');
setcookie('remember_user', '', time() - 3600, '/');

// Destroy session
session_destroy();

header("Location: login.php");
exit();
?>

// Remove remember-me token from database
Delete cookies from browser
Destroy session (log user out)
Redirect to login page