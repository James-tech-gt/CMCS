<?php
require 'auth.php';
require_role('leader');
include 'db.php';

// Stats
$total_services   = $conn->query("SELECT COUNT(*) as count FROM services")->fetch_assoc()['count'];
$total_members    = $conn->query("SELECT COUNT(*) as count FROM members")->fetch_assoc()['count'];
$total_attendance = $conn->query("SELECT COUNT(*) as count FROM attendance")->fetch_assoc()['count'];

// This month attendance
$attendance_month = $conn->query("
    SELECT COUNT(*) as count FROM attendance
    WHERE MONTH(created_at) = MONTH(CURDATE())
    AND YEAR(created_at) = YEAR(CURDATE())
")->fetch_assoc()['count'];

// Unique members who attended this month
$members_attended_month = $conn->query("
    SELECT COUNT(DISTINCT member_id) as count FROM attendance
    WHERE MONTH(created_at) = MONTH(CURDATE())
    AND YEAR(created_at) = YEAR(CURDATE())
")->fetch_assoc()['count'];

// Services this month
$services_month = $conn->query("
    SELECT COUNT(*) as count FROM services
    WHERE MONTH(service_date) = MONTH(CURDATE())
    AND YEAR(service_date) = YEAR(CURDATE())
")->fetch_assoc()['count'];

// Upcoming services
$upcoming = $conn->query("
    SELECT * FROM services
    WHERE service_date >= CURDATE()
    ORDER BY service_date ASC
    LIMIT 3
");

// Recent attendance
$recent_attendance = $conn->query("
    SELECT a.*, m.full_name, s.service_name
    FROM attendance a
    JOIN members m ON a.member_id = m.id
    JOIN services s ON a.service_id = s.id
    ORDER BY a.created_at DESC
    LIMIT 5
");

// Recent members
$recent_members = $conn->query("
    SELECT * FROM members
    ORDER BY created_at DESC
    LIMIT 5
");

// Latest announcements
$latest_ann = $conn->query("
    SELECT a.*, u.username as posted_by_name
    FROM announcements a
    JOIN users u ON a.posted_by = u.id
    ORDER BY a.created_at DESC
    LIMIT 3
");

// Greeting
$hour = date('H');
if($hour < 12) $greeting = "Good morning";
elseif($hour < 17) $greeting = "Good afternoon";
else $greeting = "Good evening";

include 'header.php';
?>

<!-- Welcome Banner -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm">
            <h1 class="display-5 mb-1">
                <?php echo $greeting; ?>, <?php echo htmlspecialchars($_SESSION['username'] ?? $_SESSION['name'] ?? 'Leader'); ?>
            </h1>
            <p class="lead mb-0">Here is your ministry overview.</p>
        </div>
    </div>
</div>

<!-- This Month Stats -->
<h5 class="mb-3" style="color:#1B2A4A;"><i class="fa-regular fa-calendar me-1"></i><?php echo date('F Y'); ?> Overview</h5>
<div class="row g-3 mb-4">

    <div class="col-md-3">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);
                    border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;color:#ffffff;"><i class="fa-solid fa-clipboard-check"></i></div>
            <h6 style="color:#ffffff;font-size:13px;text-transform:uppercase;
                       letter-spacing:0.5px;margin:6px 0 4px;">Attendance This Month</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;
                       font-weight:700;font-size:28px;margin:0;">
                <?php echo $attendance_month; ?>
            </h3>
            <small style="color:rgba(255,255,255,0.65);">
                <?php echo $members_attended_month; ?> unique members
            </small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);
                    border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;color:#ffffff;"><i class="fa-solid fa-church"></i></div>
            <h6 style="color:#ffffff;font-size:13px;text-transform:uppercase;
                       letter-spacing:0.5px;margin:6px 0 4px;">Services This Month</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;
                       font-weight:700;font-size:28px;margin:0;">
                <?php echo $services_month; ?>
            </h3>
            <small style="color:rgba(255,255,255,0.65);">services held</small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);
                    border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;color:#ffffff;"><i class="fa-solid fa-users"></i></div>
            <h6 style="color:#ffffff;font-size:13px;text-transform:uppercase;
                       letter-spacing:0.5px;margin:6px 0 4px;">Total Members</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;
                       font-weight:700;font-size:28px;margin:0;">
                <?php echo $total_members; ?>
            </h3>
            <small style="color:rgba(255,255,255,0.65);">registered members</small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);
                    border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;color:#ffffff;"><i class="fa-solid fa-chart-column"></i></div>
            <h6 style="color:#ffffff;font-size:13px;text-transform:uppercase;
                       letter-spacing:0.5px;margin:6px 0 4px;">All Time Attendance</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;
                       font-weight:700;font-size:28px;margin:0;">
                <?php echo $total_attendance; ?>
            </h3>
            <small style="color:rgba(255,255,255,0.65);">total records</small>
        </div>
    </div>

</div>

<!-- Recent Attendance + Recent Members -->
<div class="row g-4 mb-4">

    <div class="col-md-6">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0" style="color:#1B2A4A;"><i class="fa-solid fa-clipboard-list me-1"></i>Recent Attendance</h5>
                    <a href="attendance_report.php"
                       class="btn btn-outline-warning btn-sm">View All <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </div>
                <?php if($recent_attendance->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Service</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($a = $recent_attendance->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($a['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($a['service_name']); ?></td>
                                <td><?php echo date('M d', strtotime($a['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted">No attendance records yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0" style="color:#1B2A4A;">👥 Recently Joined Members</h5>
                    <a href="members.php"
                       class="btn btn-outline-warning btn-sm">View All <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </div>
                <?php if($recent_members->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($m = $recent_members->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($m['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($m['phone'] ?? '—'); ?></td>
                                <td><?php echo date('M d', strtotime($m['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted">No members yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<!-- Upcoming Services -->
<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0" style="color:#1B2A4A;"><i class="fa-solid fa-church me-1"></i>Upcoming Services</h5>
            <a href="services.php" class="btn btn-outline-warning btn-sm">View All <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
        <?php if($upcoming->num_rows > 0): ?>
        <div class="row g-3">
            <?php while($s = $upcoming->fetch_assoc()): ?>
            <div class="col-md-4">
                <div class="d-flex align-items-center gap-3 p-3 rounded"
                     style="background:#F5F7FA;border:1px solid #E2E8F0;">
                    <div class="text-center" style="min-width:45px;">
                        <div style="font-size:11px;color:#718096;">
                            <?php echo date('M', strtotime($s['service_date'])); ?>
                        </div>
                        <div style="font-size:24px;font-weight:700;
                                    color:#C9A84C;line-height:1;">
                            <?php echo date('d', strtotime($s['service_date'])); ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size:14px;font-weight:600;color:#1B2A4A;">
                            <?php echo htmlspecialchars($s['service_name']); ?>
                        </div>
                        <div style="font-size:12px;color:#718096;">
                            <?php echo date('l', strtotime($s['service_date'])); ?>
                            <?php if(!empty($s['service_time'])): ?>
                            · <?php echo date('h:i A', strtotime($s['service_time'])); ?>
                            <?php endif; ?>
                        </div>
                        <?php if(!empty($s['location'])): ?>
                        <div style="font-size:12px;color:#718096;">
                            <i class="fa-solid fa-location-dot me-1"></i><?php echo htmlspecialchars($s['location']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <p class="text-muted mb-0">No upcoming services scheduled.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Actions -->
<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-4">
        <h5 class="mb-3" style="color:#1B2A4A;"><i class="fa-solid fa-bolt me-1"></i>Quick Actions</h5>
        <div class="row g-3">
            <div class="col-md-3">
                <a href="services.php"
                   class="btn btn-outline-warning w-100"><i class="fa-solid fa-church me-1"></i>View Services</a>
            </div>
            <div class="col-md-3">
                <a href="attendance.php"
                   class="btn btn-outline-warning w-100"><i class="fa-solid fa-clipboard-check me-1"></i>Mark Attendance</a>
            </div>
            <div class="col-md-3">
                <a href="generate_qr.php"
                   class="btn btn-outline-warning w-100"><i class="fa-solid fa-qrcode me-1"></i>Generate QR</a>
            </div>
            <div class="col-md-3">
                <a href="members.php"
                   class="btn btn-outline-warning w-100"><i class="fa-solid fa-users me-1"></i>View Members</a>
            </div>
        </div>
    </div>
</div>

<!-- Latest Announcements -->
<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0" style="color:#1B2A4A;"><i class="fa-solid fa-bullhorn me-1"></i>Latest Announcements</h5>
            <a href="announcements.php"
               class="btn btn-outline-warning btn-sm">View All <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
        <?php if($latest_ann->num_rows > 0): ?>
            <?php while($ann = $latest_ann->fetch_assoc()): ?>
            <div class="border-bottom pb-3 mb-3">
                <div class="fw-bold" style="color:#1B2A4A;">
                    <?php echo htmlspecialchars($ann['title']); ?>
                </div>
                <div class="text-muted" style="font-size:12px;">
                    <i class="fa-regular fa-calendar me-1"></i><?php echo date('F d, Y', strtotime($ann['created_at'])); ?>
                    · <i class="fa-solid fa-user me-1"></i><?php echo htmlspecialchars($ann['posted_by_name']); ?>
                </div>
                <div style="font-size:14px;margin-top:4px;color:#4A5568;">
                    <?php 
// 1. Get the message, or an empty string if it's missing/null
$msg = $ann['message'] ?? ''; 

// 2. Show the first 120 characters safely
echo nl2br(htmlspecialchars(substr($msg, 0, 120))); 
?>

<?php 
// 3. Check length safely using the variable we just created
if(strlen($msg) > 120): 
?>
                    <a href="announcements.php"
                       style="font-size:12px;color:#C9A84C;">...read more</a>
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
