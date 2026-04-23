<?php
require 'auth.php';
require_role('admin');
include 'db.php';
require_once __DIR__ . '/phpqrcode/qrlib.php';

$error   = '';
$success = '';

if(isset($_POST['submit'])){

    $full_name   = trim(substr($_POST['full_name'] ?? '', 0, 100));
    $phone       = trim(substr($_POST['phone'] ?? '', 0, 20));
    $email       = trim(substr($_POST['email'] ?? '', 0, 150));
    $department  = trim(substr($_POST['department'] ?? '', 0, 100));
    $address     = trim(substr($_POST['address'] ?? '', 0, 255));
    $date_joined = $_POST['date_joined'] ?? '';
    $password    = $_POST['password'] ?? '';
    $role        = $_POST['role'] ?? '';

    // Whitelist allowed roles — never trust user input for roles
    $allowed_roles = ['member', 'leader', 'treasurer', 'admin'];

    // Validate
    if(empty($full_name)){
        $error = "Full name is required.";
    } elseif(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)){
        $error = "Please enter a valid email address.";
    } elseif(strlen($password) < 8){
        $error = "Password must be at least 8 characters.";
    } elseif(!in_array($role, $allowed_roles)){
        $error = "Invalid role selected.";
    } elseif(!empty($date_joined) && !strtotime($date_joined)){
        $error = "Please enter a valid date joined.";
    } else {

        // Check if email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if($check->num_rows > 0){
            $error = "A user with that email already exists.";
        } else {

            $hashed = password_hash($password, PASSWORD_DEFAULT);

            // Insert into members table
            $stmt1 = $conn->prepare("
                INSERT INTO members (full_name, phone, email, department, address, date_joined)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt1->bind_param("ssssss", $full_name, $phone, $email, $department, $address, $date_joined);

            // Insert into users table
            $stmt2 = $conn->prepare("
                INSERT INTO users (name, email, password, role)
                VALUES (?, ?, ?, ?)
            ");
            $stmt2->bind_param("ssss", $full_name, $email, $hashed, $role);

            if($stmt1->execute() && $stmt2->execute()){

                // Generate QR code
                $member_id = $stmt1->insert_id;
                $filePath  = "qr_codes/member_{$member_id}.png";
                if(!file_exists('qr_codes')){
                    mkdir('qr_codes', 0777, true);
                }
                \QRcode::png("ATTENDANCE:$member_id", $filePath, 'M', 10, 4);

                // Flash success — do NOT include password in message
                $_SESSION['flash'] = "Member '$full_name' added successfully! Login email: $email";
                header("Location: members.php?msg=added");
                exit();

            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

include 'header.php';
?>

<!-- Page Banner -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm d-flex justify-content-between align-items-center">
            <div>
                <h1 class="display-5 mb-0"><i class="fa-solid fa-user-plus me-2"></i>Add Member</h1>
                <p class="lead mb-0">Add a new church member and create their login account.</p>
            </div>
            <a href="members.php" class="btn btn-outline-warning"><i class="fa-solid fa-arrow-left me-1"></i>Back to Members</a>
        </div>
    </div>
</div>

<!-- Error -->
<?php if($error): ?>
<div class="alert alert-danger mb-4">
    <i class="fa-solid fa-circle-xmark me-1"></i><?php echo htmlspecialchars($error); ?>
</div>
<?php endif; ?>

<!-- Form -->
<div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
    <div class="card-body p-4">
        <form method="POST">

            <!-- Church Details -->
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;
                       letter-spacing:0.8px;border-bottom:1px solid #E2E8F0;
                       padding-bottom:8px;margin-bottom:20px;">
                Church Details
            </h6>
            <div class="row">

                <div class="col-md-6 mb-3">
                    <label class="form-label">Full Name <span style="color:#C0392B;">*</span></label>
                    <input type="text" name="full_name" class="form-control"
                           maxlength="100" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" maxlength="20">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Email <span style="color:#C0392B;">*</span></label>
                    <input type="email" name="email" class="form-control"
                           maxlength="150" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Department
                        <span style="color:#718096;font-weight:400;">(optional)</span>
                    </label>
                    <input type="text" name="department" class="form-control"
                           maxlength="100" placeholder="e.g. Choir, Ushers, Youth">
                </div>

                <div class="col-md-12 mb-3">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-control"
                              rows="2" maxlength="255"></textarea>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Date Joined</label>
                    <input type="date" name="date_joined" class="form-control">
                </div>

            </div>

            <hr style="border-color:#E2E8F0;margin:24px 0;">

            <!-- Login Account -->
            <h6 style="color:#C9A84C;font-size:13px;text-transform:uppercase;
                       letter-spacing:0.8px;border-bottom:1px solid #E2E8F0;
                       padding-bottom:8px;margin-bottom:20px;">
                Login Account
            </h6>
            <div class="row">

                <div class="col-md-6 mb-3">
                    <label class="form-label">Password <span style="color:#C0392B;">*</span></label>
                    <input type="text" name="password" class="form-control"
                           required minlength="8"
                           placeholder="e.g. their phone number">
                    <div class="form-text">
                        Minimum 8 characters. Share this with the member privately after saving.
                    </div>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Role <span style="color:#C0392B;">*</span></label>
                    <select name="role" class="form-select" required>
                        <option value="member" selected>Member</option>
                        <option value="leader">Leader</option>
                        <option value="treasurer">Treasurer</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

            </div>

            <!-- Security notice -->
            <div class="p-3 mb-4 rounded" style="background:#FEF9E7;border-left:3px solid #C9A84C;font-size:13px;color:#7D6608;">
                ⚠️ <strong>Note:</strong> After saving, share the member's login email and password
                with them privately — in person or via a secure message. Do not send passwords
                over public channels.
            </div>

            <button type="submit" name="submit"
                    class="btn btn-warning px-5" style="font-weight:600;">
                <i class="fa-solid fa-user-plus me-1"></i>Add Member
            </button>
            <a href="members.php" class="btn btn-outline-secondary ms-2">Cancel</a>

        </form>
    </div>
</div>

<?php include 'footer.php'; ?>
