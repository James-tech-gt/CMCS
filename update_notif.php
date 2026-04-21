<?php
require_once 'db.php';
session_start();
if(isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    // This updates the time so the header knows you've "seen" everything
    $conn->query("UPDATE users SET last_notification_check = NOW() WHERE id = $uid");
}
?>