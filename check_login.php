<?php
session_start();
require 'db.php';

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember_me']);

if(empty($email) || empty($password)) {
    header("Location: login.php?error=invalid_credentials");
    exit();
}

if(!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_time']     = time();
}

if(time() - $_SESSION['login_time'] > 900) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_time']     = time();
}

if($_SESSION['login_attempts'] >= 5) {
    $wait = round((900 - (time() - $_SESSION['login_time'])) / 60);
    header("Location: login.php?error=too_many_attempts&wait=" . $wait);
    exit();
}

$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 1) {
    $user = $result->fetch_assoc();

    if(password_verify($password, $user['password'])) {
        $_SESSION['login_attempts'] = 0;
        session_regenerate_id(true);

        $_SESSION['user_id']  = $user['id'];
        $_SESSION['role']     = $user['role'];
        
        // Use 'username' consistently to match your database column
        $_SESSION['username'] = $user['username'];
        
        // Initialize announcement timestamp so badge doesn't show old announcements
        $_SESSION['ann_last_viewed'] = time();

        if($remember) {
            $token   = bin2hex(random_bytes(32));
            $expires = time() + (30 * 24 * 60 * 60);
            $stmt2 = $conn->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
            $stmt2->bind_param("si", $token, $user['id']);
            $stmt2->execute();
            setcookie('remember_token', $token, $expires, '/', '', false, true);
            setcookie('remember_user', $user['id'], $expires, '/', '', false, true);
        }

        // Redirect by role
        $role = $user['role'];
        if($role == 'admin') header("Location: admin_dashboard.php");
        elseif($role == 'treasurer') header("Location: treasurer_dashboard.php");
        elseif($role == 'leader') header("Location: leader_dashboard.php");
        else header("Location: member_dashboard.php");
        exit();

    } else {
        $_SESSION['login_attempts']++;
        header("Location: login.php?error=invalid_credentials");
        exit();
    }
} else {
    $_SESSION['login_attempts']++;
    header("Location: login.php?error=invalid_credentials");
    exit();
}
?>

// Gets login details
Checks if user exists
Verifies password
Limits login attempts (security)
Logs user in using session
Optionally remembers user with cookies
Redirects based on role