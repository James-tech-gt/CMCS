<?php
session_start();
require_once 'db.php';

// Check if already logged in via session
if(isset($_SESSION['user_id'])){
    if($_SESSION['role'] == 'admin')
        header("Location: admin_dashboard.php");
    elseif($_SESSION['role'] == 'treasurer')
        header("Location: treasurer_dashboard.php");
    elseif($_SESSION['role'] == 'leader')
        header("Location: leader_dashboard.php");
    else
        header("Location: member_dashboard.php");
    exit();
}

// Check remember me cookie
if(isset($_COOKIE['remember_token']) && isset($_COOKIE['remember_user'])){
    $token   = $_COOKIE['remember_token'];
    $user_id = (int)$_COOKIE['remember_user'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND remember_token = ?");
    $stmt->bind_param("is", $user_id, $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows == 1){
        $user = $result->fetch_assoc();

        // Restore session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['name']    = $user['name'];

        // Redirect to correct dashboard
        if($user['role'] == 'admin')
            header("Location: admin_dashboard.php");
        elseif($user['role'] == 'treasurer')
            header("Location: treasurer_dashboard.php");
        elseif($user['role'] == 'leader')
            header("Location: leader_dashboard.php");
        else
            header("Location: member_dashboard.php");
        exit();
    }
}

// Not logged in — go to login
header("Location: login.php");
exit();
?>