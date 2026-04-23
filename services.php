<?php
require 'auth.php';
if($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'leader'){
    header("Location: member_dashboard.php");
    exit();
}
include 'db.php';

$error = '';

// Handle add service
if(isset($_POST['add_service'])){
    $service_name = trim(substr($_POST['service_name'] ?? '', 0, 150));
    $service_date = $_POST['service_date'] ?? '';
    $service_time = $_POST['service_time'] ?? '';
    $location     = trim(substr($_POST['location'] ?? '', 0, 150));
    $description  = trim(substr($_POST['description'] ?? '', 0, 500));

    $allowed_types = ['Sunday', 'Midweek', 'Special'];
    $service_type  = in_array($_POST['service_type'] ?? '', $allowed_types)
                     ? $_POST['service_type'] : 'Sunday';

    if(empty($service_name)){
        $error = "Service name is required.";
    } elseif(empty($service_date) || !strtotime($service_date)){
        $error = "Please enter a valid date.";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO services (service_name, service_date, service_time, service_type, location, description)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("ssssss", $service_name, $service_date, $service_time, $service_type, $location, $description);

        if($stmt->execute()){
            $_SESSION['flash'] = "Service added successfully.";
            header("Location: services.php");
            exit();
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}

// Handle delete — POST only for safety
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_service'])){
    $id = (int)($_POST['service_id'] ?? 0);
    if($id > 0){
        $stmt = $conn->prepare("DELETE FROM services WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $_SESSION['flash'] = "Service deleted.";
    }
    header("Location: services.php");
    exit();
}

// Fetch all services
$services = $conn->query("SELECT * FROM services ORDER BY service_date DESC");

// Stats
$total_services = $conn->query("SELECT COUNT(*) as count FROM services")->fetch_assoc()['count'];
$total_sunday   = $conn->query("SELECT COUNT(*) as count FROM services WHERE service_type='Sunday'")->fetch_assoc()['count'];
$total_midweek  = $conn->query("SELECT COUNT(*) as count FROM services WHERE service_type='Midweek'")->fetch_assoc()['count'];
$total_special  = $conn->query("SELECT COUNT(*) as count FROM services WHERE service_type='Special'")->fetch_assoc()['count'];

include 'header.php';
?>

<!-- Page Title -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm d-flex justify-content-between align-items-center">
            <div>
                <h1 class="display-5 mb-0"><i class="fa-solid fa-church me-2"></i>Services</h1>
                <p class="lead mb-0">Manage church services and schedules.</p>
            </div>
        </div>
    </div>
</div>

<!-- Flash -->
<?php if(isset($_SESSION['flash'])): ?>
<div class="alert alert-success alert-dismissible mb-4">
    <i class="fa-solid fa-circle-check me-1"></i><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if($error): ?>
<div class="alert alert-danger mb-4">
    <i class="fa-solid fa-circle-xmark me-1"></i><?php echo htmlspecialchars($error); ?>
</div>
<?php endif; ?>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3" style="border-radius:14px;background:linear-gradient(135deg,#1B2A4A,#243860);">
            <div class="fs-2" style="color:#ffffff;"><i class="fa-solid fa-church"></i></div>
            <h6 style="color:#C9A84C !important;font-weight:600;margin-bottom:4px;text-transform:uppercase;font-size:12px;">Total Services</h6>
            <h3 style="color:#ffffff !important;font-weight:700;margin-bottom:0;"><?php echo $total_services; ?></h3>
            <small style="color:rgba(255,255,255,0.65);">recorded services</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3" style="border-radius:14px;background:linear-gradient(135deg,#1B2A4A,#243860);">
            <div class="fs-2" style="color:#ffffff;"><i class="fa-solid fa-sun"></i></div>
            <h6 style="color:#C9A84C !important;font-weight:600;margin-bottom:4px;text-transform:uppercase;font-size:12px;">Sunday Services</h6>
            <h3 style="color:#ffffff !important;font-weight:700;margin-bottom:0;"><?php echo $total_sunday; ?></h3>
            <small style="color:rgba(255,255,255,0.65);">this month</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3" style="border-radius:14px;background:linear-gradient(135deg,#1B2A4A,#243860);">
            <div class="fs-2" style="color:#ffffff;"><i class="fa-solid fa-book-bible"></i></div>
            <h6 style="color:#C9A84C !important;font-weight:600;margin-bottom:4px;text-transform:uppercase;font-size:12px;">Midweek Services</h6>
            <h3 style="color:#ffffff !important;font-weight:700;margin-bottom:0;"><?php echo $total_midweek; ?></h3>
            <small style="color:rgba(255,255,255,0.65);">weekly meetings</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3" style="border-radius:14px;background:linear-gradient(135deg,#1B2A4A,#243860);">
            <div class="fs-2" style="color:#ffffff;"><i class="fa-solid fa-sparkles"></i></div>
            <h6 style="color:#C9A84C !important;font-weight:600;margin-bottom:4px;text-transform:uppercase;font-size:12px;">Special Services</h6>
            <h3 style="color:#ffffff !important;font-weight:700;margin-bottom:0;"><?php echo $total_special; ?></h3>
            <small style="color:rgba(255,255,255,0.65);">special events</small>
        </div>
    </div>
</div>

<div class="row g-4">

    <!-- LEFT: Add Service Form -->
    <div class="col-md-4">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;
                           letter-spacing:0.8px;border-bottom:1px solid #E2E8F0;
                           padding-bottom:8px;margin-bottom:20px;">
                    Add Service
                </h6>
                <form method="POST" autocomplete="off">
                    <div class="mb-3">
                        <label class="form-label">Service Name <span style="color:#C0392B;">*</span></label>
                        <input type="text" name="service_name" class="form-control"
                               maxlength="150" required placeholder="e.g. Sunday Worship">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Service Type <span style="color:#C0392B;">*</span></label>
                        <select name="service_type" class="form-select" required>
                            <option value="Sunday">Sunday</option>
                            <option value="Midweek">Midweek</option>
                            <option value="Special">Special</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date <span style="color:#C0392B;">*</span></label>
                        <input type="date" name="service_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Time</label>
                        <input type="time" name="service_time" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Location</label>
                        <input type="text" name="location" class="form-control"
                               maxlength="150" placeholder="e.g. Main Auditorium">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description <span style="color:#718096;font-weight:400;">(optional)</span></label>
                        <textarea name="description" class="form-control" rows="2"
                                  maxlength="500" placeholder="Any notes about this service..."></textarea>
                    </div>
                    <button type="submit" name="add_service"
                            class="btn btn-warning w-100" style="font-weight:600;">
                        <i class="fa-solid fa-plus me-1"></i>Add Service
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- RIGHT: Services Table -->
    <div class="col-md-8">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;
                           letter-spacing:0.8px;border-bottom:1px solid #E2E8F0;
                           padding-bottom:8px;margin-bottom:16px;">
                    All Services
                </h6>
                <div class="mb-3">
                    <input type="text" id="serviceSearch" class="form-control"
                           placeholder="Search by name, type, location...">
                </div>
                <div id="notFoundMsg" class="alert alert-warning" style="display:none;">
                    <i class="fa-solid fa-circle-exclamation me-1"></i>No services found matching your search.
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-hover" id="serviceTable">
                        <thead>
                            <tr>
                                <th>Service Name</th>
                                <th>Type</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Location</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($services->num_rows > 0): ?>
                                <?php while($s = $services->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?php echo htmlspecialchars($s['service_name']); ?>
                                        <?php if(!empty($s['description'])): ?>
                                        <br><small class="text-muted">
                                            <?php echo htmlspecialchars($s['description']); ?>
                                        </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $type = $s['service_type'];
                                        if($type == 'Sunday')
                                            echo '<span class="badge" style="background:#2E7D5E;color:#fff;"><i class="fa-solid fa-sun me-1"></i>Sunday</span>';
                                        elseif($type == 'Midweek')
                                            echo '<span class="badge" style="background:#C9A84C;color:#1B2A4A;"><i class="fa-solid fa-book-bible me-1"></i>Midweek</span>';
                                        else
                                            echo '<span class="badge" style="background:#1B2A4A;color:#C9A84C;"><i class="fa-solid fa-sparkles me-1"></i>Special</span>';
                                        ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($s['service_date'])); ?></td>
                                    <td>
                                        <?php echo !empty($s['service_time'])
                                            ? date('h:i A', strtotime($s['service_time']))
                                            : '—'; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($s['location'] ?? '—'); ?></td>
                                    <td>
                                        <!-- POST delete for safety -->
                                        <form method="POST"
                                              onsubmit="return confirm('Delete this service?');">
                                            <input type="hidden" name="service_id"
                                                   value="<?php echo $s['id']; ?>">
                                            <button type="submit" name="delete_service"
                                                    class="btn btn-danger btn-sm">
                                                <i class="fa-solid fa-trash me-1"></i>Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">No services found</td>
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
document.getElementById("serviceSearch").addEventListener("keyup", function(){
    let filter = this.value.toLowerCase();
    let rows   = document.querySelectorAll("#serviceTable tbody tr");
    let anyVisible = false;
    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        if(text.includes(filter)){ row.style.display = ""; anyVisible = true; }
        else row.style.display = "none";
    });
    document.getElementById('notFoundMsg').style.display =
        (!anyVisible && filter.length > 0) ? "block" : "none";
});
</script>

<?php include 'footer.php'; ?>
