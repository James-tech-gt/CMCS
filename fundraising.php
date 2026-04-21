<?php
require 'auth.php';
include 'db.php';

$error = '';

// Handle submission — admin/treasurer only
if(isset($_POST['submit']) && $_SESSION['role'] != 'member' && $_SESSION['role'] != 'leader'){
    $is_anonymous      = isset($_POST['is_anonymous']) ? 1 : 0;
    $member_id         = $is_anonymous ? null : (int)$_POST['member_id'];
    $project_name      = trim($_POST['project_name']);
    $amount            = trim($_POST['amount']);
    $contribution_date = $_POST['contribution_date'];

    $stmt = $conn->prepare("INSERT INTO fundraising_contributions (member_id, project_name, amount, contribution_date, is_anonymous) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("isdsi", $member_id, $project_name, $amount, $contribution_date, $is_anonymous);

    if($stmt->execute()){
        $_SESSION['flash'] = "Contribution recorded successfully!";
        header("Location: fundraising.php");
        exit();
    } else {
        $error = "Something went wrong. Please try again.";
    }
}

// Get member_id for member role
if($_SESSION['role'] == 'member'){
    $em = $conn->prepare("SELECT id FROM members WHERE email = (SELECT email FROM users WHERE id = ?)");
    $em->bind_param("i", $_SESSION['user_id']);
    $em->execute();
    $em_result    = $em->get_result()->fetch_assoc();
    $my_member_id = $em_result['id'] ?? null;
}

// Fetch members for admin/treasurer dropdown
if($_SESSION['role'] != 'member' && $_SESSION['role'] != 'leader'){
    $members       = $conn->query("SELECT id, full_name FROM members ORDER BY full_name ASC");
    $members_array = [];
    while($m = $members->fetch_assoc()){
        $members_array[] = ['id' => $m['id'], 'name' => $m['full_name']];
    }
}

// Fetch contributions based on role
if($_SESSION['role'] == 'member'){
    // Member sees only their own
    $contributions = $conn->prepare("
        SELECT f.*, m.full_name
        FROM fundraising_contributions f
        LEFT JOIN members m ON f.member_id = m.id
        WHERE f.member_id = ? AND f.is_anonymous = 0
        ORDER BY f.contribution_date DESC
    ");
    $contributions->bind_param("i", $my_member_id);
    $contributions->execute();
    $contributions = $contributions->get_result();

    // Member tithes
    $tithes = $conn->prepare("SELECT * FROM tithes WHERE member_id = ? ORDER BY date_paid DESC");
    $tithes->bind_param("i", $my_member_id);
    $tithes->execute();
    $tithes_result = $tithes->get_result();

    // Member totals (only named contributions, not anonymous)
    $tc = $conn->prepare("SELECT SUM(amount) as total FROM fundraising_contributions WHERE member_id = ? AND is_anonymous = 0");
    $tc->bind_param("i", $my_member_id);
    $tc->execute();
    $total_contrib_amount = $tc->get_result()->fetch_assoc()['total'] ?? 0;

    $tt = $conn->prepare("SELECT SUM(amount) as total FROM tithes WHERE member_id = ?");
    $tt->bind_param("i", $my_member_id);
    $tt->execute();
    $total_tithe_amount = $tt->get_result()->fetch_assoc()['total'] ?? 0;

} elseif($_SESSION['role'] == 'leader'){
    // Leader sees all — read only (both named and anonymous)
    $contributions = $conn->query("
        SELECT f.*, COALESCE(m.full_name, 'Anonymous Collection') as full_name
        FROM fundraising_contributions f
        LEFT JOIN members m ON f.member_id = m.id AND f.is_anonymous = 0
        ORDER BY f.contribution_date DESC
    ");

    $tithes_result = $conn->query("
        SELECT t.*, m.full_name
        FROM tithes t
        JOIN members m ON t.member_id = m.id
        ORDER BY t.date_paid DESC
    ");

    // Church totals (both named and anonymous)
    $total_contrib_amount = $conn->query("SELECT SUM(amount) as total FROM fundraising_contributions")->fetch_assoc()['total'] ?? 0;
    $total_tithe_amount   = $conn->query("SELECT SUM(amount) as total FROM tithes")->fetch_assoc()['total'] ?? 0;

} else {
    // Admin/Treasurer sees all + can record (both named and anonymous)
    $contributions = $conn->query("
        SELECT f.*, COALESCE(m.full_name, 'Anonymous Collection') as full_name
        FROM fundraising_contributions f
        LEFT JOIN members m ON f.member_id = m.id AND f.is_anonymous = 0
        ORDER BY f.contribution_date DESC
    ");
}

include 'header.php';
?>

<!-- Page Title -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm">
            <h1 class="display-5 text-primary mb-0">
                <?php
                if($_SESSION['role'] == 'member') echo 'My Giving Records';
                elseif($_SESSION['role'] == 'leader') echo 'Church Giving Overview';
                else echo 'Fundraising Contributions';
                ?>
            </h1>
            <p class="lead mb-0">
                <?php
                if($_SESSION['role'] == 'member')
                    echo 'Your contribution and tithe records as recorded by the treasurer.';
                elseif($_SESSION['role'] == 'leader')
                    echo 'Overview of all member contributions and tithes.';
                else
                    echo 'Record and manage fundraising contributions.';
                ?>
            </p>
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

<?php if($_SESSION['role'] == 'member' || $_SESSION['role'] == 'leader'): ?>
<!-- MEMBER / LEADER VIEW — Read Only -->

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 text-center p-3" style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div class="fs-2"><?php echo cmcs_icon('money'); ?></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;"><?php echo $_SESSION['role'] == 'member' ? 'My Contributions' : 'Total Church Contributions'; ?></h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:24px;margin:0;">GHS <?php echo number_format($total_contrib_amount, 2); ?></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 text-center p-3" style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div class="fs-2"><?php echo cmcs_icon('bank'); ?></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;"><?php echo $_SESSION['role'] == 'member' ? 'My Tithes Paid' : 'Total Church Tithes'; ?></h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:24px;margin:0;">GHS <?php echo number_format($total_tithe_amount, 2); ?></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 text-center p-3" style="background:linear-gradient(135deg,#1B2A4A,#243860);border:2px solid #C9A84C !important;border-radius:14px;">
            <div class="fs-2"><?php echo cmcs_icon('bank'); ?></div>
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;margin:6px 0 4px;">Total Given</h6>
            <h3 style="color:#ffffff;font-family:'Poppins',sans-serif;font-weight:700;font-size:24px;margin:0;">GHS <?php echo number_format($total_contrib_amount + $total_tithe_amount, 2); ?></h3>
        </div>
    </div>
</div>

<div class="row g-4">

    <!-- Contributions -->
    <div class="col-md-6">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h5 class="mb-3">
                    <?php echo cmcs_icon('money'); ?> <?php echo $_SESSION['role'] == 'member' ? 'My Contributions' : 'All Contributions'; ?>
                </h5>
                <?php if($contributions->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <?php if($_SESSION['role'] == 'leader'): ?>
                                <th>Member</th>
                                <?php endif; ?>
                                <th>Project</th>
                                <th>Amount</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($c = $contributions->fetch_assoc()): ?>
                            <tr>
                                <?php if($_SESSION['role'] == 'leader'): ?>
                                <td><?php echo htmlspecialchars($c['full_name']); ?></td>
                                <?php endif; ?>
                                <td><?php echo htmlspecialchars($c['project_name']); ?></td>
                                <td>GHS <?php echo number_format($c['amount'], 2); ?></td>
                                <td><?php echo date('M d, Y', strtotime($c['contribution_date'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <div style="font-size:36px; opacity:0.3;"><?php echo cmcs_icon('money'); ?></div>
                    <p class="text-muted mt-2">No contribution records yet.</p>
                    <?php if($_SESSION['role'] == 'member'): ?>
                    <small class="text-muted">Your contributions will appear here once recorded by the treasurer.</small>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Tithes -->
    <div class="col-md-6">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h5 class="mb-3">
                    <?php echo cmcs_icon('bank'); ?> <?php echo $_SESSION['role'] == 'member' ? 'My Tithes' : 'All Tithes'; ?>
                </h5>
                <?php if($tithes_result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <?php if($_SESSION['role'] == 'leader'): ?>
                                <th>Member</th>
                                <?php endif; ?>
                                <th>Month</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($t = $tithes_result->fetch_assoc()): ?>
                            <tr>
                                <?php if($_SESSION['role'] == 'leader'): ?>
                                <td><?php echo htmlspecialchars($t['full_name']); ?></td>
                                <?php endif; ?>
                                <td><?php echo htmlspecialchars($t['month_covered']); ?></td>
                                <td>GHS <?php echo number_format($t['amount'], 2); ?></td>
                                <td>
                                    <?php
                                    if($t['payment_method'] == 'cash') echo cmcs_icon('money') . ' Cash';
                                    elseif($t['payment_method'] == 'mobile_money') echo cmcs_icon('scan') . ' Momo';
                                    else echo cmcs_icon('bank') . ' Cheque';
                                    ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($t['date_paid'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <div style="font-size:36px; opacity:0.3;"><?php echo cmcs_icon('bank'); ?></div>
                    <p class="text-muted mt-2">No tithe records yet.</p>
                    <?php if($_SESSION['role'] == 'member'): ?>
                    <small class="text-muted">Your tithes will appear here once recorded by the treasurer.</small>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<?php else: ?>
<!-- ADMIN / TREASURER VIEW — Can record -->

<div class="row g-4">

    <!-- LEFT: Record Form -->
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h5 class="mb-3">Record Contribution</h5>
                <form method="POST" autocomplete="off">

                    <div class="mb-3">
                        <label class="form-label">Contribution Type <span class="text-danger">*</span></label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="contrib_type" id="contrib_named" 
                                   value="named" checked onchange="toggleMemberField()">
                            <label class="btn btn-outline-primary" for="contrib_named">
                                <?php echo cmcs_icon('user'); ?> Named Contributor
                            </label>
                            <input type="radio" class="btn-check" name="contrib_type" id="contrib_anon" 
                                   value="anonymous" onchange="toggleMemberField()">
                            <label class="btn btn-outline-primary" for="contrib_anon">
                                <?php echo cmcs_icon('lock'); ?> Anonymous Collection
                            </label>
                        </div>
                        <input type="hidden" name="is_anonymous" id="is_anonymous" value="0">
                    </div>

                    <div id="memberFieldWrapper" class="mb-3" style="position:relative;">
                        <label class="form-label">Member <span class="text-danger">*</span></label>
                        <input type="text" id="memberSearchInput" class="form-control"
                               placeholder="Type member name...">
                        <input type="hidden" name="member_id" id="member_id_input">
                        <div id="memberDropdown" class="list-group mt-1"
                             style="display:none; position:absolute; z-index:1000;
                                    width:100%; max-height:200px; overflow-y:auto;
                                    box-shadow:0 4px 12px rgba(0,0,0,0.15);">
                        </div>
                        <div id="memberSelected" style="display:none; font-size:13px;"
                             class="text-success mt-1">
                            <?php echo cmcs_icon('check-circle'); ?> <span id="memberSelectedName"></span>
                            <a href="#" onclick="clearMember(event)"
                               class="ms-2 text-danger" style="font-size:12px;">Change</a>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Project Name <span class="text-danger">*</span></label>
                        <input type="text" name="project_name" class="form-control"
                               required placeholder="e.g. Church Building Fund">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Amount (GHS) <span class="text-danger">*</span></label>
                        <input type="number" name="amount" class="form-control"
                               step="0.01" min="0" required placeholder="0.00">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" name="contribution_date" class="form-control"
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <button type="submit" name="submit"
                            class="btn btn-primary w-100">Record Contribution</button>
                </form>
            </div>
        </div>
    </div>

    <!-- RIGHT: All Contributions -->
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">All Contributions</h5>
                    <a href="fundraising_report.php" class="btn btn-outline-primary btn-sm">
                        <?php echo cmcs_icon('chart'); ?> View Report →
                    </a>
                </div>

                <div class="mb-3">
                    <input type="text" id="contribSearch" class="form-control"
                           placeholder="Search contributions...">
                </div>

                <div id="notFoundMsg" class="alert alert-warning" style="display:none;">
                    No contributions found.
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-hover"
                           id="contribTable">
                        <thead class="table-dark">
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
                                    <td><?php echo htmlspecialchars($c['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($c['project_name']); ?></td>
                                    <td>GHS <?php echo number_format($c['amount'], 2); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($c['contribution_date'])); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">No contributions yet</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
const members     = <?php echo json_encode($members_array); ?>;
const searchInput = document.getElementById('memberSearchInput');
const dropdown    = document.getElementById('memberDropdown');
const memberIdInput      = document.getElementById('member_id_input');
const memberSelected     = document.getElementById('memberSelected');
const memberSelectedName = document.getElementById('memberSelectedName');

searchInput.addEventListener('input', function(){
    const query = this.value.toLowerCase().trim();
    dropdown.innerHTML = '';
    if(query.length < 1){ dropdown.style.display = 'none'; return; }
    const filtered = members.filter(m => m.name.toLowerCase().includes(query));
    if(filtered.length == 0){
        dropdown.innerHTML = '<div class="list-group-item text-muted" style="font-size:13px;">No member found</div>';
        dropdown.style.display = 'block';
        return;
    }
    filtered.forEach(m => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'list-group-item list-group-item-action';
        item.style.fontSize = '13px';
        item.textContent = m.name;
        item.addEventListener('click', function(){ selectMember(m.id, m.name); });
        dropdown.appendChild(item);
    });
    dropdown.style.display = 'block';
});

function selectMember(id, name){
    memberIdInput.value = id;
    searchInput.style.display = 'none';
    dropdown.style.display = 'none';
    memberSelectedName.textContent = name;
    memberSelected.style.display = 'block';
}

function clearMember(e){
    e.preventDefault();
    memberIdInput.value = '';
    searchInput.value = '';
    searchInput.style.display = 'block';
    memberSelected.style.display = 'none';
    searchInput.focus();
}

document.addEventListener('click', function(e){
    if(!searchInput.contains(e.target) && !dropdown.contains(e.target)){
        dropdown.style.display = 'none';
    }
});

document.getElementById('contribSearch').addEventListener('keyup', function(){
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('#contribTable tbody tr');
    let anyVisible = false;
    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        if(text.includes(filter)){ row.style.display = ''; anyVisible = true; }
        else row.style.display = 'none';
    });
    document.getElementById('notFoundMsg').style.display =
        (!anyVisible && filter.length > 0) ? 'block' : 'none';
});

// Toggle between named and anonymous contributions
function toggleMemberField(){
    const isAnonymous = document.getElementById('contrib_anon').checked;
    const memberFieldWrapper = document.getElementById('memberFieldWrapper');
    const isAnonymousInput = document.getElementById('is_anonymous');
    const searchInput = document.getElementById('memberSearchInput');
    
    if(isAnonymous){
        // Hide and disable member field
        memberFieldWrapper.style.display = 'none';
        searchInput.disabled = true;
        document.getElementById('member_id_input').required = false;
        isAnonymousInput.value = '1';
    } else {
        // Show and enable member field
        memberFieldWrapper.style.display = 'block';
        searchInput.disabled = false;
        document.getElementById('member_id_input').required = true;
        isAnonymousInput.value = '0';
    }
}
</script>

<?php endif; ?>

<?php include 'footer.php'; ?>
