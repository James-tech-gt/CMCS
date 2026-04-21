<?php
require 'auth.php';
if($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'treasurer'){
    header("Location: member_dashboard.php");
    exit();
}
include 'db.php';

$error = '';

// Handle add tithe
if(isset($_POST['add_tithe'])){

    $member_id      = (int)($_POST['member_id'] ?? 0);
    $amount         = trim($_POST['amount'] ?? '');
    $date_paid      = trim($_POST['date_paid'] ?? '');
    $month_covered  = trim(substr($_POST['month_covered'] ?? '', 0, 20));
    $notes          = trim(substr($_POST['notes'] ?? '', 0, 255));
    $recorded_by    = $_SESSION['user_id'];

    $allowed_methods = ['cash', 'mobile_money', 'cheque'];
    $payment_method  = in_array($_POST['payment_method'] ?? '', $allowed_methods)
                       ? $_POST['payment_method'] : 'cash';

    if($member_id <= 0){
        $error = "Please select a member.";
    } elseif(!is_numeric($amount) || (float)$amount <= 0){
        $error = "Please enter a valid amount greater than zero.";
    } elseif(empty($date_paid) || !strtotime($date_paid)){
        $error = "Please enter a valid date.";
    } elseif(empty($month_covered)){
        $error = "Please select a month covered.";
    } else {
        $check = $conn->prepare("SELECT id FROM members WHERE id = ?");
        $check->bind_param("i", $member_id);
        $check->execute();
        $check->store_result();

        if($check->num_rows == 0){
            $error = "Selected member not found.";
        } else {
            $amount_clean = number_format((float)$amount, 2, '.', '');
            $stmt = $conn->prepare("
                INSERT INTO tithes
                    (member_id, amount, date_paid, month_covered, payment_method, recorded_by, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("issssss",
                $member_id, $amount_clean, $date_paid,
                $month_covered, $payment_method, $recorded_by, $notes
            );

            if($stmt->execute()){
                $_SESSION['flash'] = "Tithe recorded successfully.";
                header("Location: tithes.php");
                exit();
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

// Handle delete — POST only
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_tithe'])){
    $id = (int)($_POST['tithe_id'] ?? 0);
    if($id > 0){
        $stmt = $conn->prepare("DELETE FROM tithes WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $_SESSION['flash'] = "Tithe record deleted.";
    }
    header("Location: tithes.php");
    exit();
}

// Fetch members for autocomplete
$members_result = $conn->query("SELECT id, full_name FROM members ORDER BY full_name ASC");
$members_array  = [];
while($m = $members_result->fetch_assoc()){
    $members_array[] = ['id' => $m['id'], 'name' => $m['full_name']];
}

// Fetch all tithes
$tithes = $conn->query("
    SELECT t.*, m.full_name, u.username as recorded_by_name
    FROM tithes t
    JOIN members m ON t.member_id = m.id
    JOIN users u ON t.recorded_by = u.id
    ORDER BY t.date_paid DESC
");

// Stats
$total_amount     = $conn->query("SELECT SUM(amount) as total FROM tithes")
                         ->fetch_assoc()['total'] ?? 0;
$total_this_month = $conn->query("
    SELECT SUM(amount) as total FROM tithes
    WHERE MONTH(date_paid) = MONTH(CURDATE())
    AND YEAR(date_paid) = YEAR(CURDATE())
")->fetch_assoc()['total'] ?? 0;
$total_payers = $conn->query("
    SELECT COUNT(DISTINCT member_id) as count FROM tithes
    WHERE MONTH(date_paid) = MONTH(CURDATE())
    AND YEAR(date_paid) = YEAR(CURDATE())
")->fetch_assoc()['count'] ?? 0;

include 'header.php';
?>

<!-- Page Banner -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm d-flex justify-content-between align-items-center">
            <div>
                <h1 class="display-5 mb-0 icon-label"><?php echo cmcs_icon('bank'); ?><span>Tithes</span></h1>
                <p class="lead mb-0">Record and manage member tithe payments.</p>
            </div>
            <a href="tithe_report.php" class="btn btn-outline-warning"><?php echo cmcs_icon('chart'); ?> View Report</a>
        </div>
    </div>
</div>

<!-- Flash -->
<?php if(isset($_SESSION['flash'])): ?>
<div class="alert alert-success alert-dismissible mb-4">
    <?php echo cmcs_icon('check-circle'); ?> <?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if($error): ?>
<div class="alert alert-danger alert-dismissible mb-4">
    <?php echo cmcs_icon('x-circle'); ?> <?php echo htmlspecialchars($error); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="row g-3 mb-4">

    <div class="col-md-4">
        <div class="card shadow-sm border-0 text-center p-3"
             style="border-radius:14px;
                    background:linear-gradient(135deg,#1B2A4A,#243860);">
            <div class="fs-2" style="color:#ffffff;"><?php echo cmcs_icon('bank'); ?></div>
            <h6 style="color:#ffffff !important;font-weight:600;margin-bottom:4px;">
                Total Collected
            </h6>
            <h2 style="color:#ffffff !important;font-weight:700;">
                GHS <?php echo number_format($total_amount, 2); ?>
            </h2>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm border-0 text-center p-3"
             style="border-radius:14px;
                    background:linear-gradient(135deg,#C9A84C,#B8962E);">
            <div class="fs-2" style="color:#ffffff;"><?php echo cmcs_icon('calendar'); ?></div>
            <h6 style="color:#ffffff !important;font-weight:600;margin-bottom:4px;">
                This Month
            </h6>
            <h2 style="color:#ffffff !important;font-weight:700;">
                GHS <?php echo number_format($total_this_month, 2); ?>
            </h2>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm border-0 text-center p-3"
             style="border-radius:14px;
                    background:linear-gradient(135deg,#1B2A4A,#243860);">
            <div class="fs-2" style="color:#ffffff;"><?php echo cmcs_icon('users'); ?></div>
            <h6 style="color:#ffffff !important;font-weight:600;margin-bottom:4px;">
                Members Paid This Month
            </h6>
            <h2 style="color:#ffffff !important;font-weight:700;">
                <?php echo $total_payers; ?>
            </h2>
        </div>
    </div>

</div>

<div class="row g-4">

    <!-- LEFT: Record Tithe Form -->
    <div class="col-md-4">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">

                <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;
                           letter-spacing:0.8px;border-bottom:1px solid #E2E8F0;
                           padding-bottom:8px;margin-bottom:20px;">
                    Record Tithe
                </h6>

                <form method="POST" autocomplete="off">

                    <div class="mb-3" style="position:relative;">
                        <label class="form-label">
                            Member <span style="color:#C0392B;">*</span>
                        </label>
                        <input type="text" id="memberSearchInput" class="form-control"
                               placeholder="Type member name...">
                        <input type="hidden" name="member_id" id="member_id_input">
                        <div id="memberDropdown" class="list-group mt-1"
                             style="display:none;position:absolute;z-index:1000;
                                    width:100%;max-height:200px;overflow-y:auto;
                                    box-shadow:0 4px 12px rgba(0,0,0,0.15);">
                        </div>
                        <div id="memberSelected" style="display:none;font-size:13px;" class="mt-1">
                            <?php echo cmcs_icon('check-circle'); ?> <span id="memberSelectedName"></span>
                            <a href="#" onclick="clearMember(event)"
                               class="ms-2 text-danger" style="font-size:12px;">Change</a>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Amount (GHS) <span style="color:#C0392B;">*</span>
                        </label>
                        <input type="number" name="amount" class="form-control"
                               step="0.01" min="0.01" required placeholder="0.00">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Date Paid <span style="color:#C0392B;">*</span>
                        </label>
                        <input type="date" name="date_paid" class="form-control"
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Month Covered <span style="color:#C0392B;">*</span>
                        </label>
                        <select name="month_covered" class="form-select" required>
                            <option value="">-- Select Month --</option>
                            <?php
                            $months = ['January','February','March','April','May',
                                       'June','July','August','September','October',
                                       'November','December'];
                            $current_year = date('Y');
                            foreach($months as $month):
                            ?>
                            <option value="<?php echo $month.' '.$current_year; ?>">
                                <?php echo $month.' '.$current_year; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Payment Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="cash">Cash</option>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Notes <span style="color:#718096;font-weight:400;">(optional)</span>
                        </label>
                        <textarea name="notes" class="form-control" rows="2"
                                  maxlength="255"
                                  placeholder="Any additional notes..."></textarea>
                    </div>

                    <button type="submit" name="add_tithe"
                            class="btn btn-warning w-100" style="font-weight:600;">
                        <?php echo cmcs_icon('plus-circle'); ?> Record Tithe
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- RIGHT: Tithes Table -->
    <div class="col-md-8">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">

                <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;
                           letter-spacing:0.8px;border-bottom:1px solid #E2E8F0;
                           padding-bottom:8px;margin-bottom:16px;">
                    Tithe Records
                </h6>

                <div class="mb-3">
                    <input type="text" id="titheSearch" class="form-control"
                           placeholder="Search by member name, month...">
                </div>

                <div id="titheNotFound" class="alert alert-warning" style="display:none;">
                    No tithe records found matching your search.
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="titheTable">
                        <thead style="background:#1B2A4A;">
                            <tr>
                                <th style="color:#C9A84C;">Member</th>
                                <th style="color:#C9A84C;">Amount</th>
                                <th style="color:#C9A84C;">Month</th>
                                <th style="color:#C9A84C;">Date Paid</th>
                                <th style="color:#C9A84C;">Method</th>
                                <th style="color:#C9A84C;">Recorded By</th>
                                <?php if($_SESSION['role'] == 'admin'): ?>
                                <th style="color:#C9A84C;">Action</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($tithes && $tithes->num_rows > 0): ?>
                                <?php while($tithe = $tithes->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($tithe['full_name']); ?></td>
                                    <td>GHS <?php echo number_format($tithe['amount'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($tithe['month_covered']); ?></td>
                                    <td><?php echo htmlspecialchars($tithe['date_paid']); ?></td>
                                    <td>
                                        <?php
                                        $icons = [
                                            'cash'         => cmcs_icon('money') . ' Cash',
                                            'mobile_money' => cmcs_icon('scan') . ' Mobile Money',
                                            'cheque'       => cmcs_icon('bank') . ' Cheque',
                                        ];
                                        echo $icons[$tithe['payment_method']]
                                             ?? htmlspecialchars($tithe['payment_method']);
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($tithe['recorded_by_name']); ?></td>
                                    <?php if($_SESSION['role'] == 'admin'): ?>
                                    <td>
                                        <form method="POST"
                                              onsubmit="return confirm('Delete this tithe record?')">
                                            <input type="hidden" name="tithe_id"
                                                   value="<?php echo $tithe['id']; ?>">
                                            <button type="submit" name="delete_tithe"
                                                    class="btn btn-danger btn-sm">
                                                <?php echo cmcs_icon('delete'); ?> Delete
                                            </button>
                                        </form>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        No tithe records yet.
                                    </td>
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

    if(query.length < 1){
        dropdown.style.display = 'none';
        return;
    }

    const filtered = members.filter(m => m.name.toLowerCase().includes(query));

    if(filtered.length == 0){
        dropdown.innerHTML =
            '<div class="list-group-item text-muted" style="font-size:13px;">No member found</div>';
        dropdown.style.display = 'block';
        return;
    }

    filtered.forEach(m => {
        const item = document.createElement('button');
        item.type           = 'button';
        item.className      = 'list-group-item list-group-item-action';
        item.style.fontSize = '13px';
        item.textContent    = m.name;
        item.addEventListener('click', () => selectMember(m.id, m.name));
        dropdown.appendChild(item);
    });

    dropdown.style.display = 'block';
});

function selectMember(id, name){
    memberIdInput.value            = id;
    searchInput.style.display      = 'none';
    dropdown.style.display         = 'none';
    memberSelectedName.textContent = name;
    memberSelected.style.display   = 'block';
}

function clearMember(e){
    e.preventDefault();
    memberIdInput.value          = '';
    searchInput.value            = '';
    searchInput.style.display    = 'block';
    memberSelected.style.display = 'none';
    searchInput.focus();
}

document.addEventListener('click', function(e){
    if(!searchInput.contains(e.target) && !dropdown.contains(e.target)){
        dropdown.style.display = 'none';
    }
});

document.getElementById("titheSearch").addEventListener("keyup", function(){
    let filter     = this.value.toLowerCase();
    let rows       = document.querySelectorAll("#titheTable tbody tr");
    let anyVisible = false;

    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        if(text.includes(filter)){
            row.style.display = "";
            anyVisible = true;
        } else {
            row.style.display = "none";
        }
    });

    document.getElementById('titheNotFound').style.display =
        (!anyVisible && filter.length > 0) ? "block" : "none";
});
</script>

<?php include 'footer.php'; ?>
