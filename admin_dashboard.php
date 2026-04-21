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

<h5 class="mb-3 icon-label" style="color:#1B2A4A;"><?php echo cmcs_icon('chart'); ?><span>System Overview</span></h5>
<div class="stat-row mb-4">
    <div class="stat-card navy">
        <div class="stat-icon"><?php echo cmcs_icon('users'); ?></div>
        <h6 class="stat-label">Total Members</h6>
        <h3 class="stat-value"><?php echo $total_members; ?></h3>
        <small class="stat-subtext">registered members</small>
    </div>

    <div class="stat-card navy">
        <div class="stat-icon"><?php echo cmcs_icon('church'); ?></div>
        <h6 class="stat-label">Total Services</h6>
        <h3 class="stat-value"><?php echo $total_services; ?></h3>
        <small class="stat-subtext">services held</small>
    </div>

    <div class="stat-card navy">
        <div class="stat-icon"><?php echo cmcs_icon('attendance'); ?></div>
        <h6 class="stat-label">Total Attendance</h6>
        <h3 class="stat-value"><?php echo $total_attendance; ?></h3>
        <small class="stat-subtext">total records</small>
    </div>

    <div class="stat-card navy">
        <div class="stat-icon"><?php echo cmcs_icon('money'); ?></div>
        <h6 class="stat-label">Fundraising</h6>
        <h3 class="stat-value"><?php echo $total_fundraising; ?></h3>
        <small class="stat-subtext">contributions</small>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0 icon-label" style="color:#1B2A4A;"><?php echo cmcs_icon('church'); ?><span>Upcoming Services</span></h5>
            <a href="services.php" class="btn btn-outline-warning btn-sm">View All →</a>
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
                <div class="d-flex align-items-center gap-3 p-3 rounded" style="background:#F5F7FA;border:1px solid #E2E8F0;">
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
                        <div style="font-size:12px;color:#718096;"><?php echo cmcs_icon('map-pin'); ?> <?php echo htmlspecialchars($s['location']); ?></div>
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

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <h5 class="mb-3 icon-label" style="color:#1B2A4A;"><?php echo cmcs_icon('zap'); ?><span>Quick Actions</span></h5>
        <div class="row g-3">
            <div class="col-md-3"><a href="add_member.php" class="btn btn-outline-primary w-100"><?php echo cmcs_icon('users'); ?> Add Member</a></div>
            <div class="col-md-3"><a href="services.php" class="btn btn-outline-warning w-100"><?php echo cmcs_icon('plus-circle'); ?> Add Service</a></div>
            <div class="col-md-3"><a href="attendance.php" class="btn btn-outline-success w-100"><?php echo cmcs_icon('attendance'); ?> Mark Attendance</a></div>
            <div class="col-md-3"><a href="fundraising.php" class="btn btn-outline-secondary w-100"><?php echo cmcs_icon('money'); ?> Add Contribution</a></div>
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
            <h5 class="mb-0 icon-label" style="color:#1B2A4A;"><?php echo cmcs_icon('announcement'); ?><span>Latest Announcements</span></h5>
            <a href="announcements.php" class="btn btn-outline-warning btn-sm">View All →</a>
        </div>
        <?php if($latest_ann->num_rows > 0): ?>
            <?php while($ann = $latest_ann->fetch_assoc()): ?>
            <div class="border-bottom pb-3 mb-3">
                <div class="fw-bold" style="color:#1B2A4A;"><?php echo htmlspecialchars($ann['title']); ?></div>
                <div class="text-muted" style="font-size:12px;">
                    <?php echo cmcs_icon('calendar'); ?> <?php echo date('F d, Y', strtotime($ann['created_at'])); ?>
                    · <?php echo cmcs_icon('user'); ?> <?php echo htmlspecialchars($ann['full_name']); ?>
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

<?php include 'footer.php'; ?>
