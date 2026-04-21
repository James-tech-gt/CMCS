<?php
require 'auth.php';
if($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'leader'){
    header("Location: member_dashboard.php");
    exit();
}
include 'db.php';

$error   = '';
$selected_service_id = isset($_POST['service_id']) ? (int)$_POST['service_id'] : 
                       (isset($_GET['service_id']) ? (int)$_GET['service_id'] : 0);

// Handle attendance submission
if(isset($_POST['submit'])){
    $service_id = (int)$_POST['service_id'];

    if(empty($service_id)){
        $error = "Please select a service.";
    } else {
        if(isset($_POST['status'])){
            foreach($_POST['status'] as $member_id => $status){
                $member_id = (int)$member_id;
                $status    = in_array($status, ['present','absent']) ? $status : 'absent';

                // Check if record already exists
                $check = $conn->prepare("SELECT id FROM attendance WHERE member_id = ? AND service_id = ?");
                $check->bind_param("ii", $member_id, $service_id);
                $check->execute();

                if($check->get_result()->num_rows > 0){
                    // Update existing
                    $upd = $conn->prepare("UPDATE attendance SET status = ? WHERE member_id = ? AND service_id = ?");
                    $upd->bind_param("sii", $status, $member_id, $service_id);
                    $upd->execute();
                } else {
                    // Insert new
                    $ins = $conn->prepare("INSERT INTO attendance (member_id, service_id, status) VALUES (?, ?, ?)");
                    $ins->bind_param("iis", $member_id, $service_id, $status);
                    $ins->execute();
                }
            }
        }

        $_SESSION['flash'] = "Attendance saved successfully.";
        header("Location: attendance.php?service_id=$service_id");
        exit();
    }
}

// Fetch services
$services = $conn->query("SELECT * FROM services ORDER BY service_date DESC");

// Fetch members
$members = $conn->query("SELECT * FROM members ORDER BY full_name ASC");

// Fetch already scanned members for selected service
$scanned_members = [];
if($selected_service_id > 0){
    $sc = $conn->prepare("
        SELECT member_id, status FROM attendance
        WHERE service_id = ?
    ");
    $sc->bind_param("i", $selected_service_id);
    $sc->execute();
    $sc_result = $sc->get_result();
    while($row = $sc_result->fetch_assoc()){
        $scanned_members[$row['member_id']] = $row['status'];
    }
}

// Count scanned via QR
$qr_scanned_count = count(array_filter($scanned_members, fn($s) => $s == 'present'));

include 'header.php';
?>

<!-- Page Title -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm d-flex justify-content-between align-items-center">
            <div>
                <h1 class="display-5 text-primary mb-0">Attendance</h1>
                <p class="lead mb-0">Mark attendance for a service.</p>
            </div>
            <a href="attendance_report.php" class="btn btn-outline-primary"><?php echo cmcs_icon('chart'); ?> View Report</a>
        </div>
    </div>
</div>

<!-- Flash Message -->
<?php if(isset($_SESSION['flash'])): ?>
<div class="alert alert-success alert-dismissible">
    <?php echo cmcs_icon('check-circle'); ?> <?php echo $_SESSION['flash']; unset($_SESSION['flash']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if($error): ?>
<div class="alert alert-danger alert-dismissible">
    <?php echo cmcs_icon('x-circle'); ?> <?php echo $error; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Mark Attendance Form -->
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <h5 class="mb-3">Mark Attendance</h5>
        <form method="POST" autocomplete="off">

            <!-- Service Select -->
            <div class="mb-4">
                <label class="form-label">Select Service <span class="text-danger">*</span></label>
                <select class="form-select" name="service_id" required
                        onchange="this.form.submit()">
                    <option value="">-- Select Service --</option>
                    <?php
                    $services->data_seek(0);
                    while($s = $services->fetch_assoc()):
                    ?>
                    <option value="<?php echo $s['id']; ?>"
                        <?php echo $selected_service_id == $s['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($s['service_name']); ?>
                        — <?php echo date('M d, Y', strtotime($s['service_date'])); ?>
                        <?php echo !empty($s['service_type']) ? "({$s['service_type']})" : ''; ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <?php if($selected_service_id > 0 && !empty($scanned_members)): ?>
            <!-- QR Scan Summary -->
            <div class="alert alert-info p-3 mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div style="font-size:24px;"><?php echo cmcs_icon('scan'); ?></div>
                    <div>
                        <strong><?php echo $qr_scanned_count; ?> member(s)</strong> already marked present via QR scan.
                        <br><small class="text-muted">Their status is locked — you can still update others below.</small>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if($members->num_rows > 0): ?>

            <!-- Quick Actions -->
            <div class="d-flex gap-2 mb-3">
                <button type="button" class="btn btn-sm btn-outline-success"
                        onclick="markAll('present')"><?php echo cmcs_icon('check-circle'); ?> Mark All Present</button>
                <button type="button" class="btn btn-sm btn-outline-danger"
                        onclick="markAll('absent')"><?php echo cmcs_icon('x-circle'); ?> Mark All Absent</button>
            </div>

            <!-- Search -->
            <div class="mb-3">
                <input type="text" id="memberFilter" class="form-control"
                       placeholder="Filter members...">
            </div>

            <!-- Members Table -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="attendanceTable">
                    <thead class="table-dark">
                        <tr>
                            <th>Member Name</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Source</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $members->data_seek(0);
                        while($member = $members->fetch_assoc()):
                            $mid = $member['id'];
                            $already_scanned = isset($scanned_members[$mid]);
                            $current_status  = $scanned_members[$mid] ?? null;
                            $is_qr_present   = $already_scanned && $current_status == 'present';
                        ?>
                        <tr class="<?php echo $is_qr_present ? 'table-success' : ''; ?>">
                            <td><?php echo htmlspecialchars($member['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($member['department'] ?? '—'); ?></td>
                            <td>
                                <?php if($is_qr_present): ?>
                                <!-- Already scanned via QR — locked -->
                                <input type="hidden"
                                       name="status[<?php echo $mid; ?>]"
                                       value="present">
                                <span class="badge bg-success"><?php echo cmcs_icon('check-circle'); ?> Present (QR)</span>
                                <?php else: ?>
                                <!-- Not scanned — admin marks manually -->
                                <div class="d-flex gap-2">
                                    <div class="form-check">
                                        <input class="form-check-input status-radio"
                                               type="radio"
                                               name="status[<?php echo $mid; ?>]"
                                               value="present"
                                               <?php echo ($current_status == 'present') ? 'checked' : ''; ?>>
                                        <label class="form-check-label text-success">Present</label>
                                    </div>
                                    <div class="form-check ms-3">
                                        <input class="form-check-input status-radio"
                                               type="radio"
                                               name="status[<?php echo $mid; ?>]"
                                               value="absent"
                                               <?php echo ($current_status == 'absent' || !$current_status) ? 'checked' : ''; ?>>
                                        <label class="form-check-label text-danger">Absent</label>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($is_qr_present): ?>
                                <span class="badge bg-info text-dark"><?php echo cmcs_icon('scan'); ?> QR Scan</span>
                                <?php elseif($already_scanned): ?>
                                <span class="badge bg-secondary"><?php echo cmcs_icon('edit'); ?> Manual</span>
                                <?php else: ?>
                                <span class="badge bg-light text-muted">Not marked</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <button type="submit" name="submit"
                    class="btn btn-primary w-100 mt-3"><?php echo cmcs_icon('check-circle'); ?> Save Attendance</button>

            <?php else: ?>
            <p class="text-muted">No members found. Please add members first.</p>
            <?php endif; ?>

        </form>
    </div>
</div>

<script>
function markAll(status){
    // Only mark members who are NOT already scanned via QR
    document.querySelectorAll('.status-radio').forEach(radio => {
        if(radio.value === status) radio.checked = true;
    });
}

document.getElementById('memberFilter').addEventListener('keyup', function(){
    let filter = this.value.toLowerCase();
    document.querySelectorAll('#attendanceTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(filter) ? '' : 'none';
    });
});
</script>

<?php include 'footer.php'; ?>
