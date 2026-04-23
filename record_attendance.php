<?php
include 'db.php';

if(isset($_GET['member_id'])) {
    $member_id = (int)$_GET['member_id'];

    if($member_id <= 0) {
        echo "Invalid member.";
        exit;
    }

    // Get latest service
    $service = $conn->query("SELECT id FROM services ORDER BY service_date DESC LIMIT 1");
    $row = $service->fetch_assoc();

    if(!$row) {
        echo "No services found.";
        exit;
    }

    $service_id = (int)$row['id'];

    // Check if already recorded
    $check = $conn->prepare("SELECT id FROM attendance WHERE member_id = ? AND service_id = ?");
    $check->bind_param("ii", $member_id, $service_id);
    $check->execute();

    if($check->get_result()->num_rows > 0) {
        echo "Attendance already recorded.";
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO attendance (member_id, service_id, status) VALUES (?, ?, 'present')");
    $stmt->bind_param("ii", $member_id, $service_id);
    $stmt->execute();

    echo "Attendance Recorded!";
}
?>
// Get member ID
Get latest service
Check if already marked
If not → mark present
Show succes