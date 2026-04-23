<?php
require 'auth.php';
if($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'treasurer'){
    header("Location: member_dashboard.php");
    exit();
}
include 'db.php';

// FIX 1: Disable strict mode for this session
$conn->query("SET SESSION sql_mode=(SELECT REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY',''))");

// Sanitize year — must be a 4-digit integer
$filter_year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
if($filter_year < 2000 || $filter_year > 2100) {
    $filter_year = (int)date('Y');
}

// Overall totals
$stmt = $conn->prepare("
    SELECT
        SUM(f.total_tithe)    as tithe,
        SUM(f.total_offering) as offering,
        SUM(f.total_special)  as special,
        (SUM(f.total_tithe) + SUM(f.total_offering) + SUM(f.total_special)) as grand
    FROM service_finance f
    JOIN services s ON f.service_id = s.id
    WHERE YEAR(s.service_date) = ?
");
$stmt->bind_param("i", $filter_year);
$stmt->execute();
$totals = $stmt->get_result()->fetch_assoc();

$total_tithe    = $totals['tithe']    ?? 0;
$total_offering = $totals['offering'] ?? 0;
$total_special  = $totals['special']  ?? 0;
$grand_total    = $totals['grand']    ?? 0;

// All records for selected year
$stmt2 = $conn->prepare("
    SELECT s.service_name, s.service_date, s.service_type,
           f.total_tithe, f.total_offering, f.total_special, f.notes,
           (f.total_tithe + f.total_offering + f.total_special) as total
    FROM service_finance f
    JOIN services s ON f.service_id = s.id
    WHERE YEAR(s.service_date) = ?
    ORDER BY s.service_date DESC
");
$stmt2->bind_param("i", $filter_year);
$stmt2->execute();
$records = $stmt2->get_result();

// Monthly breakdown
$stmt3 = $conn->prepare("
    SELECT DATE_FORMAT(s.service_date, '%M') as month_name,
           DATE_FORMAT(s.service_date, '%m') as month_num,
           SUM(f.total_tithe)    as tithe,
           SUM(f.total_offering) as offering,
           SUM(f.total_special)  as special,
           (SUM(f.total_tithe) + SUM(f.total_offering) + SUM(f.total_special)) as total,
           COUNT(*) as services
    FROM service_finance f
    JOIN services s ON f.service_id = s.id
    WHERE YEAR(s.service_date) = ?
    GROUP BY month_num, month_name 
    ORDER BY month_num ASC
");
$stmt3->bind_param("i", $filter_year);
$stmt3->execute();
$monthly = $stmt3->get_result();

// Available years for filter
$years = $conn->query("
    SELECT DISTINCT YEAR(s.service_date) as year
    FROM service_finance f
    JOIN services s ON f.service_id = s.id
    ORDER BY year DESC
");

include 'header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <h1 class="display-5 mb-0">Finance Report</h1>
                    <p class="lead mb-0">Service finance summary for <?php echo $filter_year; ?>.</p>
                </div>
                <div class="export-button-group">
                    <a href="pdf_export.php?action=finance&year=<?php echo $filter_year; ?>" class="btn btn-export" target="_blank">
                        <span class="btn-export-icon"><i class="fa-solid fa-file-pdf"></i></span> Export PDF
                    </a>
                    <a href="service_finance.php" class="btn btn-outline-warning"><i class="fa-solid fa-arrow-left me-1"></i>Record Finance</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-3">
        <form method="GET" class="d-flex align-items-center gap-3">
            <label class="form-label mb-0">Filter by Year:</label>
            <select name="year" class="form-select" style="width:150px;">
                <?php
                if($years->num_rows > 0){
                    while($y = $years->fetch_assoc()):
                    ?>
                    <option value="<?php echo $y['year']; ?>"
                        <?php echo $filter_year == $y['year'] ? 'selected' : ''; ?>>
                        <?php echo $y['year']; ?>
                    </option>
                    <?php endwhile;
                } else { ?>
                    <option value="<?php echo date('Y'); ?>"><?php echo date('Y'); ?></option>
                <?php } ?>
            </select>
            <button type="submit" class="btn btn-warning" style="font-weight:600;">Apply</button>
            <a href="service_finance_report.php" class="btn btn-outline-secondary">Reset</a>
        </form>
    </div>
</div>

<div class="stat-row mb-4">
    <div class="stat-card navy">
        <div class="stat-icon"><i class="fa-solid fa-sack-dollar"></i></div>
        <h6 class="stat-label">Grand Total</h6>
        <h3 class="stat-value">GHS <?php echo number_format($grand_total, 2); ?></h3>
    </div>

    <div class="stat-card navy">
        <div class="stat-icon"><i class="fa-solid fa-hand-holding-dollar"></i></div>
        <h6 class="stat-label">Total Tithe</h6>
        <h3 class="stat-value">GHS <?php echo number_format($total_tithe, 2); ?></h3>
    </div>

    <div class="stat-card navy">
        <div class="stat-icon"><i class="fa-solid fa-gift"></i></div>
        <h6 class="stat-label">Total Offering</h6>
        <h3 class="stat-value">GHS <?php echo number_format($total_offering, 2); ?></h3>
    </div>

    <div class="stat-card navy">
        <div class="stat-icon"><i class="fa-solid fa-star"></i></div>
        <h6 class="stat-label">Total Special Seed</h6>
        <h3 class="stat-value">GHS <?php echo number_format($total_special, 2); ?></h3>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-4">
        <h5 class="mb-3" style="color:#1B2A4A;"><i class="fa-regular fa-calendar me-1"></i>Monthly Breakdown — <?php echo $filter_year; ?></h5>
        <?php if($monthly->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Services</th>
                        <th>Tithe</th>
                        <th>Offering</th>
                        <th>Special Seed</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($m = $monthly->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $m['month_name']; ?></td>
                        <td><?php echo $m['services']; ?></td>
                        <td>GHS <?php echo number_format($m['tithe'], 2); ?></td>
                        <td>GHS <?php echo number_format($m['offering'], 2); ?></td>
                        <td>GHS <?php echo number_format($m['special'], 2); ?></td>
                        <td><strong>GHS <?php echo number_format($m['total'], 2); ?></strong></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot class="table-secondary">
                    <tr>
                        <td colspan="2"><strong>Grand Total</strong></td>
                        <td><strong>GHS <?php echo number_format($total_tithe, 2); ?></strong></td>
                        <td><strong>GHS <?php echo number_format($total_offering, 2); ?></strong></td>
                        <td><strong>GHS <?php echo number_format($total_special, 2); ?></strong></td>
                        <td><strong>GHS <?php echo number_format($grand_total, 2); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php else: ?>
        <p class="text-muted">No finance records for <?php echo $filter_year; ?>.</p>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm border-0" style="border-radius:14px;">
    <div class="card-body p-4">
        <h5 class="mb-3" style="color:#1B2A4A;"><i class="fa-solid fa-clipboard-list me-1"></i>All Service Records — <?php echo $filter_year; ?></h5>
        <div class="mb-3">
            <input type="text" id="financeSearch" class="form-control"
                   placeholder="Search by service name...">
        </div>
        <div id="notFoundMsg" class="alert alert-warning" style="display:none;">
            <i class="fa-solid fa-circle-exclamation me-1"></i>No records found matching your search.
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover" id="financeTable">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Tithe</th>
                        <th>Offering</th>
                        <th>Special</th>
                        <th>Total</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($records->num_rows > 0): ?>
                        <?php while($r = $records->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['service_name']); ?></td>
                            <td>
                                <?php
                                $type = $r['service_type'];
                                if($type == 'Sunday')
                                    echo '<span class="badge" style="background:#2E7D5E;color:#fff;">Sunday</span>';
                                elseif($type == 'Midweek')
                                    echo '<span class="badge" style="background:#C9A84C;color:#1B2A4A;">Midweek</span>';
                                else
                                    echo '<span class="badge" style="background:#1B2A4A;color:#C9A84C;">Special</span>';
                                ?>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($r['service_date'])); ?></td>
                            <td>GHS <?php echo number_format($r['total_tithe'], 2); ?></td>
                            <td>GHS <?php echo number_format($r['total_offering'], 2); ?></td>
                            <td>GHS <?php echo number_format($r['total_special'], 2); ?></td>
                            <td><strong>GHS <?php echo number_format($r['total'], 2); ?></strong></td>
                            <td><?php echo htmlspecialchars($r['notes'] ?? '—'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.getElementById('financeSearch').addEventListener('keyup', function(){
    let filter = this.value.toLowerCase();
    let rows   = document.querySelectorAll('#financeTable tbody tr');
    let anyVisible = false;
    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        if(text.includes(filter)){ row.style.display = ''; anyVisible = true; }
        else row.style.display = 'none';
    });
    document.getElementById('notFoundMsg').style.display =
        (!anyVisible && filter.length > 0) ? 'block' : 'none';
});
</script>

<?php include 'footer.php'; ?>
