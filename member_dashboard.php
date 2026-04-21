<?php
require 'auth.php';
require_role('member');
include 'db.php';

// FIX: Disable strict mode for this session to prevent the 'only_full_group_by' error
$conn->query("SET SESSION sql_mode=(SELECT REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY',''))");

$user_id = $_SESSION['user_id'];

// Fetch member info from members table
$stmt = $conn->prepare("SELECT * FROM members WHERE email = (SELECT email FROM users WHERE id = ?)");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();
$member_id = $member['id'] ?? $user_id;

// My attendance count
$my_attendance = $conn->prepare("SELECT COUNT(*) as count FROM attendance WHERE member_id = ?");
$my_attendance->bind_param("i", $member_id);
$my_attendance->execute();
$my_attendance_count = $my_attendance->get_result()->fetch_assoc()['count'];

// Last 5 attendance records
$recent_attendance = $conn->prepare("
    SELECT a.*, s.service_name, s.service_date
    FROM attendance a
    JOIN services s ON a.service_id = s.id
    WHERE a.member_id = ?
    ORDER BY s.service_date DESC
    LIMIT 5
");
$recent_attendance->bind_param("i", $member_id);
$recent_attendance->execute();
$recent_attendance_result = $recent_attendance->get_result();

// Upcoming services — next 3
$upcoming_services = $conn->query("
    SELECT * FROM services
    WHERE service_date >= CURDATE()
    ORDER BY service_date ASC
    LIMIT 3
");


// Greeting based on time
$hour = date('H');
if($hour < 12) $greeting = "Good morning";
elseif($hour < 17) $greeting = "Good afternoon";
else $greeting = "Good evening";

include 'header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm d-flex justify-content-between align-items-center">
            <div>
                <h1 class="display-5 text-primary mb-1">
                    <?php echo $greeting; ?>, <?php echo htmlspecialchars($_SESSION['username'] ?? $_SESSION['name']); ?>
                </h1>
                <p class="lead mb-0">
                    <?php if($member): ?>
                        Member since <?php echo date('M Y', strtotime($member['date_joined'] ?? $member['created_at'])); ?>
                        <?php if(!empty($member['department'])): ?>
                        &nbsp;|&nbsp; <?php echo cmcs_icon('dashboard'); ?> <?php echo htmlspecialchars($member['department']); ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </p>
            </div>
        </div> </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;"><?php echo cmcs_icon('attendance'); ?></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">My Attendance</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:28px;margin:0;"><?php echo $my_attendance_count; ?></h3>
            <small style="color:rgba(255,255,255,0.65);">services attended</small>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">

    <div class="col-md-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <h5 class="mb-3 icon-label"><?php echo cmcs_icon('church'); ?><span>Upcoming Services</span></h5>
                <?php if($upcoming_services && $upcoming_services->num_rows > 0): ?>
                <?php while($s = $upcoming_services->fetch_assoc()): ?>
                <div class="d-flex align-items-center gap-3 mb-3 p-2 bg-light rounded">
                    <div class="text-center" style="min-width:45px;">
                        <div style="font-size:11px;color:#6c757d;">
                            <?php echo date('M', strtotime($s['service_date'])); ?>
                        </div>
                        <div style="font-size:22px;font-weight:700;color:#0d6efd;line-height:1;">
                            <?php echo date('d', strtotime($s['service_date'])); ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size:14px;font-weight:500;">
                            <?php echo htmlspecialchars($s['service_name']); ?>
                        </div>
                        <div style="font-size:12px;color:#6c757d;">
                            <?php echo date('l', strtotime($s['service_date'])); ?>
                            <?php if(!empty($s['service_time'])): ?>
                            · <?php echo date('h:i A', strtotime($s['service_time'])); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
                <?php else: ?>
                <div class="text-center py-3">
                    <div style="font-size:36px; opacity:0.3;"><?php echo cmcs_icon('church'); ?></div>
                    <p class="text-muted mt-2" style="font-size:13px;">No upcoming services.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <h5 class="mb-3 icon-label"><?php echo cmcs_icon('attendance'); ?><span>My Recent Attendance</span></h5>
        <?php if($recent_attendance_result->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Service</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($ra = $recent_attendance_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ra['service_name']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($ra['service_date'])); ?></td>
                        <td>
                            <?php if($ra['status'] == 'present'): ?>
                            <span class="badge bg-success"><?php echo cmcs_icon('check-circle'); ?> Present</span>
                            <?php else: ?>
                            <span class="badge bg-danger"><?php echo cmcs_icon('x-circle'); ?> Absent</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-4">
            <div style="font-size:40px; opacity:0.3;"><?php echo cmcs_icon('attendance'); ?></div>
            <p class="text-muted mt-2">No attendance records yet.</p>
            <a href="scan.php" class="btn btn-sm btn-outline-warning mt-1">
                <?php echo cmcs_icon('camera'); ?> Scan QR to mark attendance →
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <h5 class="mb-3 icon-label"><?php echo cmcs_icon('zap'); ?><span>Quick Actions</span></h5>
        <div class="row g-3">
            <div class="col-md-6">
                <a href="scan.php" class="btn btn-outline-warning w-100">
                    <?php echo cmcs_icon('camera'); ?> Scan QR Attendance
                </a>
            </div>
            <div class="col-md-6">
                <a href="profile.php" class="btn btn-outline-warning w-100">
                    <?php echo cmcs_icon('user'); ?> My Profile
                </a>
            </div>
        </div>
    </div>
</div>

<?php
// FIX: Changed u.name to u.username
$latest_ann = $conn->query("
    SELECT a.*, u.username as full_name
    FROM announcements a
    JOIN users u ON a.posted_by = u.id
    ORDER BY a.created_at DESC
    LIMIT 3
");
?>
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0 icon-label"><?php echo cmcs_icon('announcement'); ?><span>Latest Announcements</span></h5>
            <a href="announcements.php" class="btn btn-outline-warning btn-sm">View All →</a>
        </div>
        <?php if($latest_ann && $latest_ann->num_rows > 0): ?>
            <?php while($ann = $latest_ann->fetch_assoc()): ?>
            <div class="border-bottom pb-3 mb-3">
                <div class="fw-bold"><?php echo htmlspecialchars($ann['title']); ?></div>
                <div class="text-muted" style="font-size:12px;">
                    <?php echo cmcs_icon('calendar'); ?> <?php echo date('F d, Y', strtotime($ann['created_at'])); ?>
                    · <?php echo cmcs_icon('user'); ?> <?php echo htmlspecialchars($ann['full_name']); ?>
                </div>
                <div style="font-size:14px;margin-top:4px;">
                    <?php echo nl2br(htmlspecialchars(substr($ann['body'], 0, 120))); ?>
                    <?php if(strlen($ann['body']) > 120): ?>
                    <a href="announcements.php" style="font-size:12px;">...read more</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
        <p class="text-muted mb-0">No announcements yet.</p>
        <?php endif; ?>
    </div>
</div>
<?php include 'footer.php'; ?>
