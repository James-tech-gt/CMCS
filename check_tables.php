<?php
include 'db.php';

echo "<h4>ANNOUNCEMENTS table:</h4>";
$r = $conn->query("DESCRIBE announcements");
while($row = $r->fetch_assoc()) echo $row['Field'] . " — " . $row['Type'] . "<br>";

echo "<h4>USERS table (if exists):</h4>";
$r2 = $conn->query("DESCRIBE users");
if($r2) { while($row = $r2->fetch_assoc()) echo $row['Field'] . " — " . $row['Type'] . "<br>"; }
else echo "No users table found.<br>";

echo "<h4>Latest announcements rows:</h4>";
$r3 = $conn->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 5");
while($row = $r3->fetch_assoc()) print_r($row);
?>