<?php
require 'auth.php';
require_role('admin');
include 'header.php';
include 'db.php';

// Fetch stats
$total_members     = $conn->query("SELECT COUNT(*) as count FROM members")->fetch_assoc()['count'];
$total_services    = $conn->query("SELECT COUNT(*) as count FROM services")->fetch_assoc()['count'];
$total_attendance  = $conn->query("SELECT COUNT(*) as count FROM attendance")->fetch_assoc()['count'];
$total_fundraising = $conn->query("SELECT COUNT(*) as count FROM fundraising_contributions")->fetch_assoc()['count'];

// Greeting logic
$hour = date('H');
if ($hour < 12) $greeting = "Good morning";
elseif ($hour < 17) $greeting = "Good afternoon";
else $greeting = "Good evening";

// FIX: Ensure $user is populated if header.php doesn't do it globally
if (!isset($user)) {
    $user_id = $_SESSION['user_id'];
    $user = $conn->query("SELECT username, role FROM users WHERE id = '$user_id'")->fetch_assoc();
}
?>

<div class="container-fluid">

<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm">
            <h1 class="display-5 mb-1">
                <?php echo $greeting; ?>, <?php echo htmlspecialchars($user['username'] ?? 'Admin') ?>
            </h1>
            <p class="lead mb-0">You have full access to the system.</p>
        </div>
    </div>
</div>

<h5 class="mb-3" style="color:#1B2A4A;">System Overview</h5>
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3" style="border-radius:14px;background:linear-gradient(135deg,#1B2A4A,#243860);">
            <div class="fs-2" style="color:#ffffff;"><i class="fa-solid fa-users"></i></div>
            <h6 style="color:#ffffff !important;font-weight:600;margin-bottom:4px;text-transform:uppercase;font-size:12px;">Total Members</h6>
            <h3 style="color:#ffffff !important;font-weight:700;margin-bottom:0;"><?php echo $total_members; ?></h3>
            <small style="color:rgba(255,255,255,0.65);">registered members</small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3" style="border-radius:14px;background:linear-gradient(135deg,#1B2A4A,#243860);">
            <div class="fs-2" style="color:#ffffff;"><i class="fa-solid fa-church"></i></div>
            <h6 style="color:#ffffff !important;font-weight:600;margin-bottom:4px;text-transform:uppercase;font-size:12px;">Total Services</h6>
            <h3 style="color:#ffffff !important;font-weight:700;margin-bottom:0;"><?php echo $total_services; ?></h3>
            <small style="color:rgba(255,255,255,0.65);">services held</small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3" style="border-radius:14px;background:linear-gradient(135deg,#1B2A4A,#243860);">
            <div class="fs-2" style="color:#ffffff;"><i class="fa-solid fa-clipboard-check"></i></div>
            <h6 style="color:#ffffff !important;font-weight:600;margin-bottom:4px;text-transform:uppercase;font-size:12px;">Total Attendance</h6>
            <h3 style="color:#ffffff !important;font-weight:700;margin-bottom:0;"><?php echo $total_attendance; ?></h3>
            <small style="color:rgba(255,255,255,0.65);">total records</small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3" style="border-radius:14px;background:linear-gradient(135deg,#1B2A4A,#243860);">
            <div class="fs-2" style="color:#ffffff;"><i class="fa-solid fa-hand-holding-dollar"></i></div>
            <h6 style="color:#ffffff !important;font-weight:600;margin-bottom:4px;text-transform:uppercase;font-size:12px;">Fundraising</h6>
            <h3 style="color:#ffffff !important;font-weight:700;margin-bottom:0;"><?php echo $total_fundraising; ?></h3>
            <small style="color:rgba(255,255,255,0.65);">contributions</small>
        </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
    
            <h5 class="mb-0" style="color:#1B2A4A;">Upcoming Services</h5>
            <a href="services.php" class="btn btn-outline-warning btn-sm">View All <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
        <?php
        $upcoming = $conn->query("
            SELECT * FROM services
            WHERE service_date >= CURDATE()
            ORDER BY service_date ASC
            LIMIT 3
        ");
        if($upcoming->num_rows > 0): ?>
        <div class="row g-3">
            <?php while($s = $upcoming->fetch_assoc()): ?>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100" style="background:#F5F7FA; border:1px solid #E2E8F0 !important;">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="text-center" style="min-width:45px;">
                                <div style="font-size:11px;color:#718096;"><?php echo date('M', strtotime($s['service_date'])); ?></div>
                                <div style="font-size:24px;font-weight:700;color:#C9A84C;line-height:1;"><?php echo date('d', strtotime($s['service_date'])); ?></div>
                            </div>
                            <div>
                                <div style="font-size:14px;font-weight:600;color:#1B2A4A;"><?php echo htmlspecialchars($s['service_name']); ?></div>
                                <div style="font-size:12px;color:#718096;">
                                    <?php echo date('l', strtotime($s['service_date'])); ?>
                                    <?php if(!empty($s['service_time'])): ?> · <?php echo date('h:i A', strtotime($s['service_time'])); ?><?php endif; ?>
                                </div>
                                <?php if(!empty($s['location'])): ?>
                                <div style="font-size:12px;color:#718096;"><i class="fa-solid fa-location-dot me-1"></i><?php echo htmlspecialchars($s['location']); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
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

<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-4">
        <h5 class="mb-3" style="color:#1B2A4A;"><i class="fa-solid fa-bolt me-1"></i>Quick Actions</h5>
        <div class="row g-3">
            <div class="col-md-3"><a href="add_member.php" class="btn btn-outline-primary w-100"><i class="fa-solid fa-user-plus me-1"></i>Add Member</a></div>
            <div class="col-md-3"><a href="services.php" class="btn btn-outline-warning w-100"><i class="fa-solid fa-calendar-plus me-1"></i>Add Service</a></div>
            <div class="col-md-3"><a href="attendance.php" class="btn btn-outline-success w-100"><i class="fa-solid fa-clipboard-check me-1"></i>Mark Attendance</a></div>
            <div class="col-md-3"><a href="fundraising.php" class="btn btn-outline-secondary w-100"><i class="fa-solid fa-hand-holding-dollar me-1"></i>Add Contribution</a></div>
        </div>
    </div>
</div>

<?php
// FIX: Changed u.name to u.username in the query below
$latest_ann = $conn->query("
    SELECT a.*, u.username as full_name
    FROM announcements a
    JOIN users u ON a.posted_by = u.id
    ORDER BY a.created_at DESC
    LIMIT 3
");
?>
<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0" style="color:#1B2A4A;"><i class="fa-solid fa-bullhorn me-1"></i>Latest Announcements</h5>
            <a href="announcements.php" class="btn btn-outline-warning btn-sm">View All <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
        <?php if($latest_ann->num_rows > 0): ?>
            <?php while($ann = $latest_ann->fetch_assoc()): ?>
            <div class="border-bottom pb-3 mb-3">
                <div class="fw-bold" style="color:#1B2A4A;"><?php echo htmlspecialchars($ann['title']); ?></div>
                <div class="text-muted" style="font-size:12px;">
                    <i class="fa-regular fa-calendar me-1"></i><?php echo date('F d, Y', strtotime($ann['created_at'])); ?>
                    · <i class="fa-solid fa-user me-1"></i><?php echo htmlspecialchars($ann['full_name']); ?>
                </div>
                <div style="font-size:14px;margin-top:4px;color:#4A5568;">
                    <?php echo nl2br(htmlspecialchars(substr($ann['body'], 0, 120))); ?>
                    <?php if(strlen($ann['body']) > 120): ?>
                    <a href="announcements.php" style="font-size:12px;color:#C9A84C;">...read more</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
        <p class="text-muted mb-0">No announcements yet.</p>
        <?php endif; ?>
    </div>
</div>

</div><!-- closes container-fluid -->

<?php include 'footer.php'; ?>
