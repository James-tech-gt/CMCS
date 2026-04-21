<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php';

// Redirect to login if no session exists
if (!isset($_SESSION['user_id'])) {
    // Attempt to restore via Cookie
    if (isset($_COOKIE['remember_token']) && isset($_COOKIE['remember_user'])) {
        $token   = $_COOKIE['remember_token'];
        $user_id = (int)$_COOKIE['remember_user'];
        $stmt = $conn->prepare("SELECT id, username, role FROM users WHERE id = ? AND remember_token = ?");
        $stmt->bind_param("is", $user_id, $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['role']     = $user['role'];
            $_SESSION['username'] = $user['username'];
            // Initialize announcement timestamp so badge doesn't show old announcements
            $_SESSION['ann_last_viewed'] = time();
        } else {
            header("Location: login.php");
            exit();
        }
    } else {
        if (basename($_SERVER['PHP_SELF']) !== 'login.php') {
            header("Location: login.php");
            exit();
        }
    }
}

function require_role($role) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
        header("Location: login.php?error=unauthorized");
        exit();
    }
}
?>