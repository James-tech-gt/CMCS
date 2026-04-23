<?php
require 'auth.php';
if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'leader') {
    header("Location: member_dashboard.php");
    exit();
}
include 'db.php';
require_once __DIR__ . '/phpqrcode/qrlib.php';

$error        = '';
$qr_generated = false;
$qr_data      = null;

// Ensure qr_codes directory exists
$qr_dir = __DIR__ . '/qr_codes';
if (!file_exists($qr_dir)) {
    mkdir($qr_dir, 0777, true);
}

// Handle QR delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id   = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM service_qr WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $_SESSION['flash'] = "QR code deleted. Members can no longer scan it.";
    header("Location: generate_qr.php");
    exit();
}

// Handle QR generation
if (isset($_POST['generate'])) {
    $service_id   = (int)$_POST['service_id'];
    $expiry_hours = (int)$_POST['expiry_hours'];

    if (empty($service_id)) {
        $error = "Please select a service.";
    } else {
        $token      = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime("+$expiry_hours hours"));
        $created_by = $_SESSION['user_id'];

        // Delete old QR for this service
        $del = $conn->prepare("DELETE FROM service_qr WHERE service_id = ?");
        $del->bind_param("i", $service_id);
        $del->execute();

        // Insert new QR record
        $stmt = $conn->prepare("INSERT INTO service_qr (service_id, qr_token, expires_at, created_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issi", $service_id, $token, $expires_at, $created_by);

        if ($stmt->execute()) {
            $scan_url     = "http://smartcms.infinityfreeapp.com/cmcs/scan.php?token=" . $token;
            $qr_file_save = $qr_dir . "/service_{$service_id}.png";
            $qr_file_show = "qr_codes/service_{$service_id}.png";

            // Generate QR code safely
            try {
                ob_start();
                QRcode::png($scan_url, $qr_file_save, 'H', 10, 4);
                ob_end_clean();
            } catch (Exception $e) {
                ob_end_clean();
                $error = "QR generation failed: " . $e->getMessage();
            }

            if (!$error) {
                // Fetch service details
                $ss = $conn->prepare("SELECT * FROM services WHERE id = ?");
                $ss->bind_param("i", $service_id);
                $ss->execute();
                $service = $ss->get_result()->fetch_assoc();

                $qr_generated = true;
                $qr_data = [
                    'token'       => $token,
                    'short_token' => strtoupper(substr($token, 0, 8)),
                    'service'     => $service,
                    'expires_at'  => $expires_at,
                    'qr_file'     => $qr_file_show,
                    'scan_url'    => $scan_url
                ];
            }
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}

// Fetch services
$services = $conn->query("SELECT * FROM services ORDER BY service_date DESC");

// Fetch active QR codes
$active_qrs = $conn->query("
    SELECT q.*, s.service_name, s.service_date, u.username as created_by_name
    FROM service_qr q
    JOIN services s ON q.service_id = s.id
    JOIN users u ON q.created_by = u.id
    WHERE q.expires_at > NOW()
    ORDER BY q.created_at DESC
");

include 'header.php';
?>

<!-- Page Title -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm">
            <h1 class="display-5 text-primary mb-0">Generate Service QR Code</h1>
            <p class="lead mb-0">Generate a QR code for members to scan and mark attendance.</p>
        </div>
    </div>
</div>

<!-- Flash Message -->
<?php if (isset($_SESSION['flash'])): ?>
<div class="alert alert-success alert-dismissible">
    <i class="fa-solid fa-circle-check me-1"></i><?php echo $_SESSION['flash']; unset($_SESSION['flash']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Error -->
<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible">
    <i class="fa-solid fa-circle-xmark me-1"></i><?php echo htmlspecialchars($error); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Generated QR Code Display -->
<?php if ($qr_generated && $qr_data): ?>
<div class="card shadow-sm border-0 mb-4" style="border-left: 4px solid #198754 !important;">
    <div class="card-body p-4">
        <h4 class="text-success mb-4"><i class="fa-solid fa-circle-check me-1"></i>QR Code Generated!</h4>
        <div class="row g-4 align-items-start">

            <!-- QR Image -->
            <div class="col-md-3 text-center">
                <?php
                $img_path = $qr_dir . "/service_{$qr_data['service']['id']}.png";
                if (file_exists($img_path)): ?>
                    <img src="<?php echo $qr_data['qr_file']; ?>?v=<?php echo time(); ?>"
                         alt="Service QR Code"
                         style="width:180px; height:180px; border:4px solid #198754; border-radius:12px;">
                <?php else: ?>
                    <div class="alert alert-warning" style="font-size:13px;">
                        ⚠️ QR image not found. Check if GD is enabled in php.ini.
                    </div>
                <?php endif; ?>
                <div style="font-size:12px; color:#6c757d; margin-top:8px;">
                    Display on projector/screen
                </div>
            </div>

            <!-- Service Info -->
            <div class="col-md-4">
                <h6 class="text-muted mb-2">Service Details</h6>
                <table class="table table-borderless mb-0" style="font-size:14px;">
                    <tr>
                        <td class="text-muted ps-0">Service</td>
                        <td><strong><?php echo htmlspecialchars($qr_data['service']['service_name']); ?></strong></td>
                    </tr>
                    <tr>
                        <td class="text-muted ps-0">Date</td>
                        <td><?php echo date('M d, Y', strtotime($qr_data['service']['service_date'])); ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted ps-0">Type</td>
                        <td><?php echo htmlspecialchars($qr_data['service']['service_type'] ?? '—'); ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted ps-0">Expires</td>
                        <td>
                            <span class="badge bg-warning text-dark">
                                <?php echo date('h:i A', strtotime($qr_data['expires_at'])); ?>
                            </span>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- Token -->
            <div class="col-md-5">
                <h6 class="text-muted mb-2">Manual Attendance Token</h6>
                <div class="p-3 rounded text-center"
                     style="background:#f0fdf4; border: 2px dashed #198754;">
                    <p class="text-muted mb-1" style="font-size:12px;">
                        Read this out to members who can't scan:
                    </p>
                    <div style="font-size:36px; font-weight:700; letter-spacing:6px;
                                color:#0d6efd; font-family:monospace;">
                        <?php echo $qr_data['short_token']; ?>
                    </div>
                    <p class="text-muted mt-1 mb-0" style="font-size:11px;">
                        Members type this on the scan page
                    </p>
                </div>
                <div class="alert alert-info p-2 mt-3 mb-0" style="font-size:12px;">
                    <i class="fa-solid fa-mobile-screen-button me-1"></i>Members go to <strong>yoursite.com/scan.php</strong><br>
                    Scan QR code OR enter the token above.
                </div>
            </div>

        </div>
    </div>
</div>
<?php endif; ?>

<div class="row g-4">

    <!-- LEFT: Generate Form -->
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h5 class="mb-3">Generate QR Code</h5>
                <form method="POST" autocomplete="off">

                    <div class="mb-3">
                        <label class="form-label">Select Service <span class="text-danger">*</span></label>
                        <select name="service_id" class="form-select" required>
                            <option value="">-- Select Service --</option>
                            <?php
                            $services->data_seek(0);
                            while ($s = $services->fetch_assoc()): ?>
                            <option value="<?php echo $s['id']; ?>">
                                <?php echo htmlspecialchars($s['service_name']); ?>
                                — <?php echo date('M d, Y', strtotime($s['service_date'])); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">QR Code Valid For</label>
                        <select name="expiry_hours" class="form-select">
                            <option value="1">1 hour</option>
                            <option value="2" selected>2 hours</option>
                            <option value="3">3 hours</option>
                            <option value="4">4 hours</option>
                            <option value="6">6 hours</option>
                            <option value="12">12 hours</option>
                            <option value="24">24 hours</option>
                        </select>
                        <div class="form-text">QR expires after this time to prevent cheating.</div>
                    </div>

                    <div class="alert alert-warning p-2 mb-3" style="font-size:13px;">
                        ⚠️ Generating a new QR for a service will invalidate the old one.
                    </div>

                    <button type="submit" name="generate"
                            class="btn btn-primary w-100"><i class="fa-solid fa-qrcode me-1"></i>Generate QR Code</button>
                </form>
            </div>
        </div>
    </div>

    <!-- RIGHT: Active QR Codes -->
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h5 class="mb-3">⏳ Active QR Codes</h5>
                <?php if ($active_qrs->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Service</th>
                                <th>Date</th>
                                <th>Token</th>
                                <th>Expires</th>
                                <th>Created By</th>
                                <th>QR</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($aq = $active_qrs->fetch_assoc()): ?>
                            <?php
                                $thumb      = $qr_dir . "/service_{$aq['service_id']}.png";
                                $thumb_show = "qr_codes/service_{$aq['service_id']}.png?v=" . time();
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($aq['service_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($aq['service_date'])); ?></td>
                                <td>
                                    <span style="font-family:monospace; font-weight:700;
                                                 font-size:15px; color:#0d6efd; letter-spacing:2px;">
                                        <?php echo strtoupper(substr($aq['qr_token'], 0, 8)); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-warning text-dark">
                                        <?php echo date('h:i A', strtotime($aq['expires_at'])); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($aq['created_by_name']); ?></td>
                                <td>
                                    <?php if (file_exists($thumb)): ?>
                                        <img src="<?php echo $thumb_show; ?>"
                                             style="width:50px; height:50px; border-radius:6px;"
                                             alt="QR">
                                    <?php else: ?>
                                        <span class="text-muted" style="font-size:12px;">No image</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="generate_qr.php?delete=<?php echo $aq['id']; ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Delete this QR code? Members will no longer be able to scan it.');">
                                       <i class="fa-solid fa-trash me-1"></i>Delete
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <div style="font-size:40px; opacity:0.3;"><i class="fa-solid fa-qrcode"></i></div>
                    <p class="text-muted mt-2">No active QR codes right now.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<?php include 'footer.php'; ?>
