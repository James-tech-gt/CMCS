<?php
require 'auth.php';
if($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'leader'){
    header("Location: member_dashboard.php");
    exit();
}
include 'db.php';

$services = $conn->query("SELECT * FROM services ORDER BY service_date DESC");
$selected_service_id = isset($_GET['service_id']) ? (int)$_GET['service_id'] : 0;
$selected_service    = null;
$present_members     = [];
$absent_members      = [];

if($selected_service_id > 0){
    $ss = $conn->prepare("SELECT * FROM services WHERE id = ?");
    $ss->bind_param("i", $selected_service_id);
    $ss->execute();
    $selected_service = $ss->get_result()->fetch_assoc();

    $stmt = $conn->prepare("
        SELECT m.full_name, m.department, m.phone
        FROM attendance a
        JOIN members m ON a.member_id = m.id
        WHERE a.service_id = ? AND a.status = 'present'
        ORDER BY m.full_name ASC
    ");
    $stmt->bind_param("i", $selected_service_id);
    $stmt->execute();
    $present_result = $stmt->get_result();
    while($row = $present_result->fetch_assoc()){
        $present_members[] = $row;
    }

    $stmt2 = $conn->prepare("
        SELECT m.full_name, m.department, m.phone
        FROM members m
        WHERE m.id NOT IN (
            SELECT member_id FROM attendance
            WHERE service_id = ? AND status = 'present'
        )
        ORDER BY m.full_name ASC
    ");
    $stmt2->bind_param("i", $selected_service_id);
    $stmt2->execute();
    $absent_result = $stmt2->get_result();
    while($row = $absent_result->fetch_assoc()){
        $absent_members[] = $row;
    }
}

$present_count = count($present_members);
$absent_count  = count($absent_members);
$total_count   = $present_count + $absent_count;
$rate          = $total_count > 0 ? round(($present_count / $total_count) * 100) : 0;

$total_services_recorded = $conn->query("
    SELECT COUNT(DISTINCT service_id) as count FROM attendance
")->fetch_assoc()['count'];

$best_attended = $conn->query("
    SELECT s.service_name, s.service_date, COUNT(*) as count
    FROM attendance a
    JOIN services s ON a.service_id = s.id
    WHERE a.status = 'present'
    GROUP BY a.service_id
    ORDER BY count DESC
    LIMIT 1
")->fetch_assoc();

$total_members = $conn->query("SELECT COUNT(*) as count FROM members")->fetch_assoc()['count'];

include 'header.php';
?>

<!-- Page Title -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <h1 class="display-5 mb-0">Attendance Report</h1>
                    <p class="lead mb-0">View attendance records per service.</p>
                </div>
                <div class="export-button-group">
                    <a href="pdf_export.php?action=attendance<?php echo $selected_service_id > 0 ? '&service_id=' . $selected_service_id : ''; ?>" class="btn btn-export" target="_blank">
                        <span class="btn-export-icon"><i class="fa-solid fa-file-pdf"></i></span> Export PDF
                    </a>
                    <a href="attendance.php" class="btn btn-outline-warning"><i class="fa-solid fa-arrow-left me-1"></i>Mark Attendance</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Overall Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;color:#ffffff;"><i class="fa-solid fa-church"></i></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Services Recorded</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:28px;margin:0;"><?php echo $total_services_recorded; ?></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;color:#ffffff;"><i class="fa-solid fa-circle-check"></i></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Best Attended</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:28px;margin:0;"><?php echo $best_attended ? $best_attended['count'] : 0; ?></h3>
            <small style="color:rgba(255,255,255,0.65);"><?php echo $best_attended ? htmlspecialchars($best_attended['service_name']) : '—'; ?></small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;color:#ffffff;"><i class="fa-solid fa-users"></i></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Total Members</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:28px;margin:0;"><?php echo $total_members; ?></h3>
        </div>
    </div>
</div>

<!-- Service Filter -->
<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-3">
        <form method="GET" class="d-flex align-items-center gap-3">
            <label class="form-label mb-0">Select Service:</label>
            <select name="service_id" class="form-select" style="max-width:350px;" required>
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
            <button type="submit" class="btn btn-warning" style="font-weight:600;">View Report</button>
            <a href="attendance_report.php" class="btn btn-outline-secondary">Reset</a>
        </form>
    </div>
</div>

<?php if($selected_service_id > 0): ?>

<!-- Service Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;color:#ffffff;"><i class="fa-solid fa-circle-check"></i></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Present</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:28px;margin:0;"><?php echo $present_count; ?></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;color:#ffffff;"><i class="fa-solid fa-circle-xmark"></i></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Absent</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:28px;margin:0;"><?php echo $absent_count; ?></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;color:#ffffff;"><i class="fa-solid fa-chart-column"></i></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Attendance Rate</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:28px;margin:0;"><?php echo $rate; ?>%</h3>
        </div>
    </div>
</div>

<!-- Progress Bar -->
<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between mb-2">
            <h5 class="mb-0" style="color:#1B2A4A;">
                <?php echo htmlspecialchars($selected_service['service_name']); ?>
                — <?php echo date('M d, Y', strtotime($selected_service['service_date'])); ?>
                <?php if(!empty($selected_service['service_type'])): ?>
                <span class="badge ms-2"
                      style="background:#1B2A4A;color:#C9A84C;font-size:11px;">
                    <?php echo $selected_service['service_type']; ?>
                </span>
                <?php endif; ?>
            </h5>
            <span class="text-muted" style="font-size:14px;">
                <?php echo $total_count; ?> total members
            </span>
        </div>
        <div class="progress" style="height:20px; border-radius:10px;">
            <?php if($present_count > 0): ?>
            <div class="progress-bar bg-success" style="width:<?php echo $rate; ?>%;">
                <?php echo $rate; ?>% Present
            </div>
            <?php endif; ?>
            <?php if($absent_count > 0): ?>
            <div class="progress-bar bg-danger" style="width:<?php echo 100 - $rate; ?>%;">
                <?php echo 100 - $rate; ?>% Absent
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Present and Absent Side by Side -->
<div class="row g-4">

    <div class="col-md-6">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="mb-3" style="color:#2E7D5E;">
                    <i class="fa-solid fa-circle-check me-1"></i>Present Members
                    <span class="badge ms-2"
                          style="background:#2E7D5E;color:#fff;"><?php echo $present_count; ?></span>
                </h5>
                <div class="mb-3">
                    <input type="text" id="presentSearch" class="form-control"
                           placeholder="Search...">
                </div>
                <?php if(!empty($present_members)): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0" id="presentTable">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Phone</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($present_members as $p): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($p['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($p['department'] ?? '—'); ?></td>
                                <td><?php echo htmlspecialchars($p['phone'] ?? '—'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-3">
                    <div style="font-size:32px; opacity:0.3;"><i class="fa-solid fa-circle-check"></i></div>
                    <p class="text-muted mt-2" style="font-size:13px;">No members marked present yet.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="mb-3" style="color:#C0392B;">
                    <i class="fa-solid fa-circle-xmark me-1"></i>Absent Members
                    <span class="badge ms-2"
                          style="background:#C0392B;color:#fff;"><?php echo $absent_count; ?></span>
                </h5>
                <div class="mb-3">
                    <input type="text" id="absentSearch" class="form-control"
                           placeholder="Search...">
                </div>
                <?php if(!empty($absent_members)): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0" id="absentTable">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Phone</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($absent_members as $a): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($a['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($a['department'] ?? '—'); ?></td>
                                <td><?php echo htmlspecialchars($a['phone'] ?? '—'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-3">
                    <div style="font-size:32px;"><i class="fa-solid fa-party-horn"></i></div>
                    <p class="text-success mt-2" style="font-size:13px;">All members are present!</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<?php else: ?>
<div class="alert alert-info">
    Select a service above to view the attendance report.
</div>
<?php endif; ?>

<script>
document.getElementById('presentSearch').addEventListener('keyup', function(){
    let filter = this.value.toLowerCase();
    document.querySelectorAll('#presentTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(filter) ? '' : 'none';
    });
});

document.getElementById('absentSearch').addEventListener('keyup', function(){
    let filter = this.value.toLowerCase();
    document.querySelectorAll('#absentTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(filter) ? '' : 'none';
    });
});
</script>

<?php include 'footer.php'; ?>
