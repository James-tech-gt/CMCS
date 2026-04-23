<?php
require 'auth.php';
if($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'treasurer' && $_SESSION['role'] != 'leader'){
    header("Location: member_dashboard.php");
    exit();
}
include 'db.php';

// Sanitize month — must be YYYY-MM format
$filter_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
if(!preg_match('/^\d{4}-\d{2}$/', $filter_month)) {
    $filter_month = date('Y-m');
}

$year = (int)substr($filter_month, 0, 4);
if($year < 2000 || $year > 2100) {
    $year = (int)date('Y');
    $filter_month = date('Y-m');
}

// Stats for selected month
$stmt = $conn->prepare("SELECT SUM(amount) as total FROM tithes WHERE DATE_FORMAT(date_paid, '%Y-%m') = ?");
$stmt->bind_param("s", $filter_month);
$stmt->execute();
$month_total = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

$stmt2 = $conn->prepare("SELECT COUNT(DISTINCT member_id) as count FROM tithes WHERE DATE_FORMAT(date_paid, '%Y-%m') = ?");
$stmt2->bind_param("s", $filter_month);
$stmt2->execute();
$month_payers = $stmt2->get_result()->fetch_assoc()['count'] ?? 0;

$total_members = $conn->query("SELECT COUNT(*) as count FROM members")->fetch_assoc()['count'];
$not_paid = $total_members - $month_payers;

// Yearly total
$stmt3 = $conn->prepare("SELECT SUM(amount) as total FROM tithes WHERE YEAR(date_paid) = ?");
$stmt3->bind_param("i", $year);
$stmt3->execute();
$year_total = $stmt3->get_result()->fetch_assoc()['total'] ?? 0;

// Members who PAID this month
$stmt4 = $conn->prepare("
    SELECT m.full_name, m.department,
           SUM(t.amount) as total_paid,
           t.payment_method, t.date_paid
    FROM tithes t
    JOIN members m ON t.member_id = m.id
    WHERE DATE_FORMAT(t.date_paid, '%Y-%m') = ?
    -- Added the extra columns to the GROUP BY below
    GROUP BY t.member_id, t.payment_method, t.date_paid
    ORDER BY m.full_name ASC
");
$stmt4->bind_param("s", $filter_month);
$stmt4->execute();
$paid_members = $stmt4->get_result();

// Members who have NOT paid this month
$stmt5 = $conn->prepare("
    SELECT m.full_name, m.department, m.phone
    FROM members m
    WHERE m.id NOT IN (
        SELECT DISTINCT member_id
        FROM tithes
        WHERE DATE_FORMAT(date_paid, '%Y-%m') = ?
    )
    ORDER BY m.full_name ASC
");
$stmt5->bind_param("s", $filter_month);
$stmt5->execute();
$not_paid_members = $stmt5->get_result();

// Monthly breakdown for the year
$stmt6 = $conn->prepare("
    SELECT DATE_FORMAT(date_paid, '%M %Y') as month_label,
           DATE_FORMAT(date_paid, '%Y-%m') as month_key,
           SUM(amount) as total,
           COUNT(DISTINCT member_id) as payers
    FROM tithes
    WHERE YEAR(date_paid) = ?
    -- Added month_label to the GROUP BY here
    GROUP BY month_key, month_label
    ORDER BY month_key ASC
");
$stmt6->bind_param("i", $year);
$stmt6->execute();
$monthly_breakdown = $stmt6->get_result();

include 'header.php';
?>

<!-- Page Title -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <h1 class="display-5 mb-0">Tithe Report</h1>
                    <p class="lead mb-0">Monthly tithe summary and member payment status.</p>
                </div>
                <div class="export-button-group">
                    <a href="pdf_export.php?action=tithe&month=<?php echo urlencode($filter_month); ?>" class="btn btn-export" target="_blank">
                        <span class="btn-export-icon"><i class="fa-solid fa-file-pdf"></i></span> Export PDF
                    </a>
                    <a href="tithes.php" class="btn btn-outline-warning"><i class="fa-solid fa-arrow-left me-1"></i>Back to Tithes</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Month Filter -->
<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-3">
        <form method="GET" class="d-flex align-items-center gap-3">
            <label class="form-label mb-0">Filter by Month:</label>
            <input type="month" name="month" class="form-control" style="width:200px;"
                   value="<?php echo htmlspecialchars($filter_month); ?>">
            <button type="submit" class="btn btn-warning" style="font-weight:600;">Apply</button>
            <a href="tithe_report.php" class="btn btn-outline-secondary">Reset</a>
        </form>
    </div>
</div>

<!-- Stats Row -->
<div class="stat-row mb-4">
    <div class="stat-card navy">
        <div class="stat-icon"><i class="fa-solid fa-building-columns"></i></div>
        <h6 class="stat-label">Total This Month</h6>
        <h3 class="stat-value">GHS <?php echo number_format($month_total, 2); ?></h3>
    </div>

    <div class="stat-card navy">
        <div class="stat-icon"><i class="fa-regular fa-calendar"></i></div>
        <h6 class="stat-label">Total This Year</h6>
        <h3 class="stat-value">GHS <?php echo number_format($year_total, 2); ?></h3>
    </div>

    <div class="stat-card navy">
        <div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div>
        <h6 class="stat-label">Members Paid</h6>
        <h3 class="stat-value"><?php echo $month_payers; ?></h3>
    </div>

    <div class="stat-card navy">
        <div class="stat-icon"><i class="fa-solid fa-circle-xmark"></i></div>
        <h6 class="stat-label">Not Paid Yet</h6>
        <h3 class="stat-value"><?php echo $not_paid; ?></h3>
    </div>
</div>

<div class="row g-4 mb-4">

    <!-- Paid Members -->
    <div class="col-md-6">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="mb-3" style="color:#1B2A4A;"><i class="fa-solid fa-circle-check me-1"></i>Members Who Paid</h5>
                <?php if($paid_members->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Amount</th>
                                <th><i class="fa-solid fa-wallet me-1"></i>Method</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($p = $paid_members->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($p['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($p['department'] ?? '—'); ?></td>
                                <td>GHS <?php echo number_format($p['total_paid'], 2); ?></td>
                                <td>
                                    <?php if($p['payment_method'] === 'cash'): ?>
                                        <i class="fa-solid fa-money-bill me-1"></i>Cash
                                    <?php elseif($p['payment_method'] === 'mobile_money'): ?>
                                        <i class="fa-solid fa-mobile-screen me-1"></i>Momo
                                    <?php elseif($p['payment_method'] === 'cheque'): ?>
                                        <i class="fa-solid fa-money-check-dollar me-1"></i>Cheque
                                    <?php else: ?>
                                        <i class="fa-solid fa-wallet me-1"></i><?php echo htmlspecialchars($p['payment_method']); ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted">No payments recorded for this month.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Not Paid Members -->
    <div class="col-md-6">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="mb-3" style="color:#1B2A4A;"><i class="fa-solid fa-circle-xmark me-1"></i>Members Who Have Not Paid</h5>
                <?php if($not_paid_members->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Phone</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($np = $not_paid_members->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($np['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($np['department'] ?? '—'); ?></td>
                                <td><?php echo htmlspecialchars($np['phone'] ?? '—'); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-success"><i class="fa-solid fa-party-horn me-1"></i>All members have paid this month!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<!-- Monthly Breakdown -->
<div class="card shadow-sm border-0" style="border-radius:14px;">
    <div class="card-body p-4">
        <h5 class="mb-3" style="color:#1B2A4A;"> Monthly Breakdown — <?php echo $year; ?></h5>
        <?php if($monthly_breakdown->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Members Paid</th>
                        <th>Total Collected</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($mb = $monthly_breakdown->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($mb['month_label']); ?></td>
                        <td><?php echo $mb['payers']; ?></td>
                        <td>GHS <?php echo number_format($mb['total'], 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-muted">No tithe records for <?php echo $year; ?> yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>
