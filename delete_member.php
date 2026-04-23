<?php
require 'auth.php';
require_role('admin');
include 'db.php';

// Must be a POST request — never delete on GET
if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    header("Location: members.php");
    exit;
}

// Validate ID
if(!isset($_POST['id']) || !is_numeric($_POST['id'])){
    $_SESSION['flash_error'] = "Invalid member ID.";
    header("Location: members.php");
    exit;
}

$id = (int)$_POST['id'];

// Fetch member first so we have their email to delete from users too
$stmt = $conn->prepare("SELECT full_name, email FROM members WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    $_SESSION['flash_error'] = "Member not found.";
    header("Location: members.php");
    exit;
}

$member = $result->fetch_assoc();

// Delete from members table
$del_member = $conn->prepare("DELETE FROM members WHERE id = ?");
$del_member->bind_param("i", $id);

// Delete from users table using their email
$del_user = $conn->prepare("DELETE FROM users WHERE email = ?");
$del_user->bind_param("s", $member['email']);

if($del_member->execute() && $del_user->execute()){
    $_SESSION['flash'] = "Member '{$member['full_name']}' has been deleted.";
    header("Location: members.php");
    exit;
} else {
    $_SESSION['flash_error'] = "Something went wrong. Please try again.";
    header("Location: members.php");
    exit;
}
?>

//Checks if user is admin
Ensures request is safe (POST)
Validates member ID
Gets member info
Deletes member from:
members table
users table
Shows success or error message
Redirects back