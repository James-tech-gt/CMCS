<?php
require 'auth.php';
require_role('treasurer');
include 'db.php';

// Finance stats
$total_contributions  = $conn->query("SELECT COUNT(*) as count FROM fundraising_contributions")->fetch_assoc()['count'];
$total_contrib_amount = $conn->query("SELECT SUM(amount) as total FROM fundraising_contributions")->fetch_assoc()['total'] ?? 0;
$total_members         = $conn->query("SELECT COUNT(*) as count FROM members")->fetch_assoc()['count'];

// This month stats
$total_tithes_month = $conn->query("
    SELECT SUM(amount) as total FROM tithes
    WHERE MONTH(date_paid) = MONTH(CURDATE())
    AND YEAR(date_paid) = YEAR(CURDATE())
")->fetch_assoc()['total'] ?? 0;

$total_service_finance = $conn->query("
    SELECT SUM(total_tithe + total_offering + total_special) as total
    FROM service_finance
    WHERE MONTH(created_at) = MONTH(CURDATE())
    AND YEAR(created_at) = YEAR(CURDATE())
")->fetch_assoc()['total'] ?? 0;

$tithe_payers_month = $conn->query("
    SELECT COUNT(DISTINCT member_id) as count FROM tithes
    WHERE MONTH(date_paid) = MONTH(CURDATE())
    AND YEAR(date_paid) = YEAR(CURDATE())
")->fetch_assoc()['count'];

// Total tithes all time
$total_tithes_all = $conn->query("SELECT SUM(amount) as total FROM tithes")->fetch_assoc()['total'] ?? 0;

// Recent tithes
$recent_tithes = $conn->query("
    SELECT t.*, m.full_name
    FROM tithes t
    JOIN members m ON t.member_id = m.id
    ORDER BY t.date_paid DESC
    LIMIT 5
");

// Recent contributions
$recent_contribs = $conn->query("
    SELECT f.*, m.full_name
    FROM fundraising_contributions f
    JOIN members m ON f.member_id = m.id
    ORDER BY f.contribution_date DESC
    LIMIT 5
");

// Upcoming services
$upcoming = $conn->query("
    SELECT * FROM services
    WHERE service_date >= CURDATE()
    ORDER BY service_date ASC
    LIMIT 3
");

// Greeting
$hour = date('H');
if($hour < 12) $greeting = "Good morning";
elseif($hour < 17) $greeting = "Good afternoon";
else $greeting = "Good evening";

include 'header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm">
            <h1 class="display-5 mb-1">
                <?php echo $greeting; ?>, <?php echo htmlspecialchars($_SESSION['username'] ?? 'user'); ?>
            </h1>
            <p class="lead mb-0">Here is the church financial overview.</p>
        </div>
    </div>
</div>

<h5 class="mb-3 icon-label" style="color:#1B2A4A;"><?php echo cmcs_icon('calendar'); ?><span><?php echo date('F Y'); ?> Overview</span></h5>
<div class="row g-3 mb-4">

    <div class="col-md-3">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;"><?php echo cmcs_icon('bank'); ?></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Tithes This Month</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:24px;margin:0;">GHS <?php echo number_format($total_tithes_month, 2); ?></h3>
            <small style="color:rgba(255,255,255,0.65);"><?php echo $tithe_payers_month; ?> members paid</small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;"><?php echo cmcs_icon('money'); ?></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Contributions This Month</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:28px;margin:0;"><?php echo $total_contributions; ?></h3>
            <small style="color:rgba(255,255,255,0.65);">total entries</small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;"><?php echo cmcs_icon('church'); ?></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Service Finance This Month</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:24px;margin:0;">GHS <?php echo number_format($total_service_finance, 2); ?></h3>
            <small style="color:rgba(255,255,255,0.65);">tithe + offering + special</small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;"><?php echo cmcs_icon('users'); ?></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Total Members</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:28px;margin:0;"><?php echo $total_members; ?></h3>
            <small style="color:rgba(255,255,255,0.65);">registered members</small>
        </div>
    </div>

</div>

<h5 class="mb-3 icon-label" style="color:#1B2A4A;"><?php echo cmcs_icon('chart'); ?><span>All Time Overview</span></h5>
<div class="row g-3 mb-4">

    <div class="col-md-6">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;"><?php echo cmcs_icon('bank'); ?></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Total Tithes Collected</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:28px;margin:0;">GHS <?php echo number_format($total_tithes_all, 2); ?></h3>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;"><?php echo cmcs_icon('money'); ?></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Total Fundraising Collected</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:28px;margin:0;">GHS <?php echo number_format($total_contrib_amount, 2); ?></h3>
        </div>
    </div>

</div>

<div class="row g-4 mb-4">

    <div class="col-md-6">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 icon-label" style="color:#1B2A4A;"><?php echo cmcs_icon('bank'); ?><span>Recent Tithes</span></h5>
                    <a href="tithes.php" class="btn btn-outline-warning btn-sm">View All →</a>
                </div>
                <?php if($recent_tithes->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Amount</th>
                                <th>Month</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($t = $recent_tithes->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($t['full_name']); ?></td>
                                <td>GHS <?php echo number_format($t['amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($t['month_covered']); ?></td>
                                <td><?php echo date('M d', strtotime($t['date_paid'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted">No tithe records yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 icon-label" style="color:#1B2A4A;"><?php echo cmcs_icon('money'); ?><span>Recent Contributions</span></h5>
                    <a href="fundraising.php" class="btn btn-outline-warning btn-sm">View All →</a>
                </div>
                <?php if($recent_contribs->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Project</th>
                                <th>Amount</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($c = $recent_contribs->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($c['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($c['project_name']); ?></td>
                                <td>GHS <?php echo number_format($c['amount'], 2); ?></td>
                                <td><?php echo date('M d', strtotime($c['contribution_date'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted">No contributions yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-4">
        <h5 class="mb-3 icon-label" style="color:#1B2A4A;"><?php echo cmcs_icon('zap'); ?><span>Quick Actions</span></h5>
        <div class="row g-3">
            <div class="col-md-3">
                <a href="tithes.php" class="btn btn-outline-warning w-100"><?php echo cmcs_icon('bank'); ?> Record Tithe</a>
            </div>
            <div class="col-md-3">
                <a href="fundraising.php" class="btn btn-outline-warning w-100"><?php echo cmcs_icon('money'); ?> Record Contribution</a>
            </div>
            <div class="col-md-3">
                <a href="service_finance.php" class="btn btn-outline-warning w-100"><?php echo cmcs_icon('church'); ?> Service Finance</a>
            </div>
            <div class="col-md-3">
                <a href="tithe_report.php" class="btn btn-outline-warning w-100"><?php echo cmcs_icon('chart'); ?> Tithe Report</a>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0 icon-label" style="color:#1B2A4A;"><?php echo cmcs_icon('church'); ?><span>Upcoming Services</span></h5>
            <a href="view_services.php" class="btn btn-outline-warning btn-sm">View All →</a>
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
                        <div style="font-size:24px;font-weight:700;color:#C9A84C;line-height:1;">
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
                            <?php echo cmcs_icon('map-pin'); ?> <?php echo htmlspecialchars($s['location']); ?>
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

<?php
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
                <div class="fw-bold" style="color:#1B2A4A;">
                    <?php echo htmlspecialchars($ann['title']); ?>
                </div>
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
