<?php
require 'auth.php';
if($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'treasurer'){
    header("Location: member_dashboard.php");
    exit();
}
include 'db.php';

$filter_project = isset($_GET['project']) ? trim($_GET['project']) : '';

$projects = $conn->query("
    SELECT DISTINCT project_name FROM fundraising_contributions ORDER BY project_name ASC
");

$overall = $conn->query("
    SELECT
        COUNT(*) as total_contributions,
        SUM(amount) as total_amount,
        COUNT(DISTINCT member_id) as total_contributors,
        COUNT(DISTINCT project_name) as total_projects
    FROM fundraising_contributions
")->fetch_assoc();

if($filter_project != ''){
    $ps = $conn->prepare("
        SELECT COUNT(*) as count, SUM(amount) as total, COUNT(DISTINCT member_id) as contributors
        FROM fundraising_contributions WHERE project_name = ?
    ");
    $ps->bind_param("s", $filter_project);
    $ps->execute();
    $proj_stats = $ps->get_result()->fetch_assoc();
} else {
    $proj_stats = null;
}

if($filter_project != ''){
    $stmt = $conn->prepare("
        SELECT f.project_name, f.amount, f.contribution_date, 
               COALESCE(m.full_name, 'Anonymous Collection') as full_name
        FROM fundraising_contributions f
        LEFT JOIN members m ON f.member_id = m.id
        WHERE f.project_name = ?
        ORDER BY f.contribution_date DESC
    ");
    $stmt->bind_param("s", $filter_project);
    $stmt->execute();
    $contributions = $stmt->get_result();
} else {
    $contributions = $conn->query("
        SELECT f.project_name, f.amount, f.contribution_date, 
               COALESCE(m.full_name, 'Anonymous Collection') as full_name
        FROM fundraising_contributions f
        LEFT JOIN members m ON f.member_id = m.id
        ORDER BY f.contribution_date DESC
    ");
}

$project_breakdown = $conn->query("
    SELECT project_name, COUNT(*) as contributions,
           SUM(amount) as total, COUNT(DISTINCT member_id) as contributors
    FROM fundraising_contributions
    GROUP BY project_name ORDER BY total DESC
");

$top_contributors = $conn->query("
    SELECT m.full_name, m.department, COUNT(*) as times, SUM(f.amount) as total
    FROM fundraising_contributions f
    JOIN members m ON f.member_id = m.id
    GROUP BY f.member_id ORDER BY total DESC LIMIT 5
");

include 'header.php';
?>

<!-- Page Title -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <h1 class="display-5 mb-0">Fundraising Report</h1>
                    <p class="lead mb-0">Summary of all fundraising contributions.</p>
                </div>
                <div class="export-button-group">
                    <a href="pdf_export.php?action=fundraising<?php echo $filter_project !== '' ? '&project=' . urlencode($filter_project) : ''; ?>" class="btn btn-export" target="_blank">
                        <span class="btn-export-icon"><i class="fa-solid fa-file-pdf"></i></span> Export PDF
                    </a>
                    <a href="fundraising.php" class="btn btn-outline-warning"><i class="fa-solid fa-arrow-left me-1"></i>Back to Fundraising</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Overall Stats -->
<div class="stat-row mb-4">
    <div class="stat-card navy">
        <div class="stat-icon"><i class="fa-solid fa-sack-dollar"></i></div>
        <h6 class="stat-label">Total Raised</h6>
        <h3 class="stat-value">GHS <?php echo number_format($overall['total_amount'] ?? 0, 2); ?></h3>
    </div>

    <div class="stat-card navy">
        <div class="stat-icon"><i class="fa-solid fa-clipboard-list"></i></div>
        <h6 class="stat-label">Contributions</h6>
        <h3 class="stat-value"><?php echo $overall['total_contributions']; ?></h3>
    </div>

    <div class="stat-card navy">
        <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
        <h6 class="stat-label">Contributors</h6>
        <h3 class="stat-value"><?php echo $overall['total_contributors']; ?></h3>
    </div>

    <div class="stat-card navy">
        <div class="stat-icon"><i class="fa-solid fa-diagram-project"></i></div>
        <h6 class="stat-label">Projects</h6>
        <h3 class="stat-value"><?php echo $overall['total_projects']; ?></h3>
    </div>
</div>

<!-- Project Filter -->
<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-3">
        <form method="GET" class="d-flex align-items-center gap-3">
            <label class="form-label mb-0">Filter by Project:</label>
            <select name="project" class="form-select" style="max-width:300px;">
                <option value="">-- All Projects --</option>
                <?php
                $projects->data_seek(0);
                while($p = $projects->fetch_assoc()):
                ?>
                <option value="<?php echo htmlspecialchars($p['project_name']); ?>"
                    <?php echo $filter_project == $p['project_name'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($p['project_name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
            <button type="submit" class="btn btn-warning" style="font-weight:600;">Apply</button>
            <a href="fundraising_report.php" class="btn btn-outline-secondary">Reset</a>
        </form>
    </div>
</div>

<?php if($filter_project != '' && $proj_stats): ?>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;"><i class="fa-solid fa-sack-dollar"></i></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;"><?php echo htmlspecialchars($filter_project); ?> — Total</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:22px;margin:0;">GHS <?php echo number_format($proj_stats['total'], 2); ?></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;"><i class="fa-solid fa-clipboard-list"></i></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Contributions</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:28px;margin:0;"><?php echo $proj_stats['count']; ?></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 text-center p-3"
             style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div style="font-size:2rem;"><i class="fa-solid fa-users"></i></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Contributors</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:28px;margin:0;"><?php echo $proj_stats['contributors']; ?></h3>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="mb-3" style="color:#1B2A4A;"><i class="fa-solid fa-diagram-project me-1"></i>Project Breakdown</h5>
                <?php if($project_breakdown->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Project</th>
                                <th>Contributors</th>
                                <th>Count</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($pb = $project_breakdown->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($pb['project_name']); ?></td>
                                <td><?php echo $pb['contributors']; ?></td>
                                <td><?php echo $pb['contributions']; ?></td>
                                <td><strong>GHS <?php echo number_format($pb['total'], 2); ?></strong></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted">No projects yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="mb-3" style="color:#1B2A4A;"><i class="fa-solid fa-trophy me-1"></i>Top Contributors</h5>
                <?php if($top_contributors->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Times</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $rank = 1;
                            while($tc = $top_contributors->fetch_assoc()):
                            $medal = match($rank){ 1=>'🥇', 2=>'🥈', 3=>'🥉', default=>$rank };
                            ?>
                            <tr>
                                <td><?php echo $medal; ?></td>
                                <td><?php echo htmlspecialchars($tc['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($tc['department'] ?? '—'); ?></td>
                                <td><?php echo $tc['times']; ?></td>
                                <td><strong>GHS <?php echo number_format($tc['total'], 2); ?></strong></td>
                            </tr>
                            <?php $rank++; endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted">No contributors yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- All Contributions -->
<div class="card shadow-sm border-0" style="border-radius:14px;">
    <div class="card-body p-4">
        <h5 class="mb-3" style="color:#1B2A4A;">
            <i class="fa-solid fa-clipboard-list me-1"></i><?php echo $filter_project ? htmlspecialchars($filter_project) : 'All'; ?> Contributions
        </h5>
        <div class="mb-3">
            <input type="text" id="contribSearch" class="form-control"
                   placeholder="Search by member name or project...">
        </div>
        <div id="notFoundMsg" class="alert alert-warning" style="display:none;">
            <i class="fa-solid fa-circle-exclamation me-1"></i>No contributions found matching your search.
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover" id="contribTable">
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Project</th>
                        <th>Amount</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($contributions->num_rows > 0): ?>
                        <?php while($c = $contributions->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($c['full_name'] ?? 'Anonymous'); ?></td>
                            <td><?php echo htmlspecialchars($c['project_name']); ?></td>
                            <td>GHS <?php echo number_format($c['amount'], 2); ?></td>
                            <td><?php echo date('M d, Y', strtotime($c['contribution_date'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center">No contributions found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.getElementById('contribSearch').addEventListener('keyup', function(){
    let filter = this.value.toLowerCase();
    let rows   = document.querySelectorAll('#contribTable tbody tr');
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
