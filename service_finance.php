<?php
require 'auth.php';
if($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'treasurer'){
    header("Location: member_dashboard.php");
    exit();
}
include 'db.php';

$error = '';

// Handle submission
if(isset($_POST['submit'])){

    $service_id     = (int)($_POST['service_id'] ?? 0);
    $total_tithe    = trim($_POST['total_tithe']    ?? '0');
    $total_offering = trim($_POST['total_offering'] ?? '0');
    $total_special  = trim($_POST['total_special']  ?? '0');
    $notes          = trim(substr($_POST['notes']   ?? '', 0, 255));

    // Cast to float for validation
    $tithe_f    = (float)$total_tithe;
    $offering_f = (float)$total_offering;
    $special_f  = (float)$total_special;

    // Clean to 2 decimal places for DB
    $tithe_clean    = number_format($tithe_f,    2, '.', '');
    $offering_clean = number_format($offering_f, 2, '.', '');
    $special_clean  = number_format($special_f,  2, '.', '');

    if($service_id <= 0){
        $error = "Please select a service.";
    } elseif($tithe_f < 0 || $offering_f < 0 || $special_f < 0){
        $error = "Amounts cannot be negative.";
    } elseif(($tithe_f + $offering_f + $special_f) <= 0){
        $error = "Please enter at least one amount greater than zero.";
    } else {

        // Verify service exists
        $check_svc = $conn->prepare("SELECT id FROM services WHERE id = ?");
        $check_svc->bind_param("i", $service_id);
        $check_svc->execute();
        $check_svc->store_result();

        if($check_svc->num_rows == 0){
            $error = "Selected service not found.";
        } else {

            // Check if record already exists for this service
            $check = $conn->prepare("SELECT id FROM service_finance WHERE service_id = ?");
            $check->bind_param("i", $service_id);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;

            if($exists){
                $stmt = $conn->prepare("
                    UPDATE service_finance
                    SET total_tithe=?, total_offering=?, total_special=?, notes=?
                    WHERE service_id=?
                ");
                $stmt->bind_param("ssssi",
                    $tithe_clean, $offering_clean, $special_clean,
                    $notes, $service_id
                );
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO service_finance
                        (service_id, total_tithe, total_offering, total_special, notes)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->bind_param("issss",
                    $service_id, $tithe_clean, $offering_clean,
                    $special_clean, $notes
                );
            }

            if($stmt->execute()){
                $_SESSION['flash'] = $exists
                    ? "Finance record updated successfully."
                    : "Finance record saved successfully.";
                header("Location: service_finance.php");
                exit();
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

// Fetch services
$services = $conn->query("SELECT * FROM services ORDER BY service_date DESC");

// Stats
$total_all_tithe    = $conn->query("SELECT SUM(total_tithe) as total FROM service_finance")
                           ->fetch_assoc()['total'] ?? 0;
$total_all_offering = $conn->query("SELECT SUM(total_offering) as total FROM service_finance")
                           ->fetch_assoc()['total'] ?? 0;
$total_all_special  = $conn->query("SELECT SUM(total_special) as total FROM service_finance")
                           ->fetch_assoc()['total'] ?? 0;
$grand_total        = $total_all_tithe + $total_all_offering + $total_all_special;

// Recent records
$recent = $conn->query("
    SELECT s.service_name, s.service_date, s.service_type,
           f.total_tithe, f.total_offering, f.total_special, f.notes,
           (f.total_tithe + f.total_offering + f.total_special) as total
    FROM service_finance f
    JOIN services s ON f.service_id = s.id
    ORDER BY s.service_date DESC
    LIMIT 5
");

include 'header.php';
?>

<!-- Page Banner -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm d-flex justify-content-between align-items-center">
            <div>
                <h1 class="display-5 mb-0 icon-label"><?php echo cmcs_icon('church'); ?><span>Service Finance</span></h1>
                <p class="lead mb-0">Record financial collections for each service.</p>
            </div>
            <a href="service_finance_report.php" class="btn btn-outline-warning">
                <?php echo cmcs_icon('chart'); ?> View Full Report
            </a>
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

    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3"
             style="border-radius:14px;background:linear-gradient(135deg,#1B2A4A,#243860);">
            <div class="fs-2" style="color:#fff;"><?php echo cmcs_icon('money'); ?></div>
            <h6 style="color:#fff !important;font-weight:600;margin-bottom:4px;">
                Grand Total
            </h6>
            <h3 style="color:#fff !important;font-weight:700;">
                GHS <?php echo number_format($grand_total, 2); ?>
            </h3>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3"
             style="border-radius:14px;background:linear-gradient(135deg,#C9A84C,#B8962E);">
            <div class="fs-2" style="color:#fff;"><?php echo cmcs_icon('bank'); ?></div>
            <h6 style="color:#fff !important;font-weight:600;margin-bottom:4px;">
                Total Tithe
            </h6>
            <h3 style="color:#fff !important;font-weight:700;">
                GHS <?php echo number_format($total_all_tithe, 2); ?>
            </h3>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3"
             style="border-radius:14px;background:linear-gradient(135deg,#1B2A4A,#243860);">
            <div class="fs-2" style="color:#fff;"><?php echo cmcs_icon('gift'); ?></div>
            <h6 style="color:#fff !important;font-weight:600;margin-bottom:4px;">
                Total Offering
            </h6>
            <h3 style="color:#fff !important;font-weight:700;">
                GHS <?php echo number_format($total_all_offering, 2); ?>
            </h3>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3"
             style="border-radius:14px;background:linear-gradient(135deg,#C9A84C,#B8962E);">
            <div class="fs-2" style="color:#fff;"><?php echo cmcs_icon('sparkles'); ?></div>
            <h6 style="color:#fff !important;font-weight:600;margin-bottom:4px;">
                Total Special Seed
            </h6>
            <h3 style="color:#fff !important;font-weight:700;">
                GHS <?php echo number_format($total_all_special, 2); ?>
            </h3>
        </div>
    </div>

</div>

<div class="row g-4">

    <!-- LEFT: Record Finance Form -->
    <div class="col-md-4">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">

                <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;
                           letter-spacing:0.8px;border-bottom:1px solid #E2E8F0;
                           padding-bottom:8px;margin-bottom:20px;">
                    Record Finance
                </h6>

                <form method="POST" autocomplete="off">

                    <div class="mb-3">
                        <label class="form-label">
                            Select Service <span style="color:#C0392B;">*</span>
                        </label>
                        <select class="form-select" name="service_id" required>
                            <option value="">-- Select Service --</option>
                            <?php
                            $services->data_seek(0);
                            while($s = $services->fetch_assoc()):
                            ?>
                            <option value="<?php echo $s['id']; ?>">
                                <?php echo htmlspecialchars($s['service_name']); ?>
                                — <?php echo date('M d, Y', strtotime($s['service_date'])); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                        <div class="form-text">
                            If a record already exists for this service, it will be updated.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Total Tithe (GHS)</label>
                        <input type="number" name="total_tithe" class="form-control"
                               step="0.01" min="0" placeholder="0.00" value="0">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Total Offering (GHS)</label>
                        <input type="number" name="total_offering" class="form-control"
                               step="0.01" min="0" placeholder="0.00" value="0">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Total Special Seed (GHS)</label>
                        <input type="number" name="total_special" class="form-control"
                               step="0.01" min="0" placeholder="0.00" value="0">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Notes <span style="color:#718096;font-weight:400;">(optional)</span>
                        </label>
                        <textarea name="notes" class="form-control" rows="2"
                                  maxlength="255"
                                  placeholder="Any additional notes..."></textarea>
                    </div>

                    <!-- Live Total -->
                    <div class="p-3 mb-3 rounded"
                         style="background:#F0F4FF;border-left:3px solid #1B2A4A;font-size:14px;">
                        <?php echo cmcs_icon('money'); ?> Session Total: GHS
                        <strong id="liveTotal">0.00</strong>
                    </div>

                    <button type="submit" name="submit"
                            class="btn btn-warning w-100" style="font-weight:600;">
                        <?php echo cmcs_icon('check-circle'); ?> Save Finance
                    </button>

                </form>
            </div>
        </div>
    </div>

    <!-- RIGHT: Recent Records -->
    <div class="col-md-8">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">

                <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;
                           letter-spacing:0.8px;border-bottom:1px solid #E2E8F0;
                           padding-bottom:8px;margin-bottom:16px;">
                    Recent Records
                </h6>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead style="background:#1B2A4A;">
                            <tr>
                                <th style="color:#C9A84C;">Service</th>
                                <th style="color:#C9A84C;">Date</th>
                                <th style="color:#C9A84C;">Tithe</th>
                                <th style="color:#C9A84C;">Offering</th>
                                <th style="color:#C9A84C;">Special</th>
                                <th style="color:#C9A84C;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($recent && $recent->num_rows > 0): ?>
                                <?php while($r = $recent->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?php echo htmlspecialchars($r['service_name']); ?>
                                        <?php if(!empty($r['service_type'])): ?>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($r['service_type']); ?>
                                        </small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($r['service_date'])); ?></td>
                                    <td>GHS <?php echo number_format($r['total_tithe'],    2); ?></td>
                                    <td>GHS <?php echo number_format($r['total_offering'], 2); ?></td>
                                    <td>GHS <?php echo number_format($r['total_special'],  2); ?></td>
                                    <td>
                                        <strong>
                                            GHS <?php echo number_format($r['total'], 2); ?>
                                        </strong>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        No records yet.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="text-end mt-2">
                    <a href="service_finance_report.php"
                       class="btn btn-outline-warning btn-sm">
                        View Full Report →
                    </a>
                </div>

            </div>
        </div>
    </div>

</div>

<script>
function calcTotal(){
    let tithe    = parseFloat(document.querySelector('[name="total_tithe"]').value)    || 0;
    let offering = parseFloat(document.querySelector('[name="total_offering"]').value) || 0;
    let special  = parseFloat(document.querySelector('[name="total_special"]').value)  || 0;
    document.getElementById('liveTotal').textContent = (tithe + offering + special).toFixed(2);
}

document.querySelector('[name="total_tithe"]').addEventListener('input',    calcTotal);
document.querySelector('[name="total_offering"]').addEventListener('input', calcTotal);
document.querySelector('[name="total_special"]').addEventListener('input',  calcTotal);
</script>

<?php include 'footer.php'; ?>
