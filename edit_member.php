<?php
require 'auth.php';
require_role('admin');
include 'db.php';

$error   = '';
$success = '';

// 1. Validate member ID
if(!isset($_GET['id']) || !is_numeric($_GET['id'])){
    $_SESSION['flash_error'] = "Invalid member ID.";
    header("Location: members.php");
    exit;
}

$member_id = (int)$_GET['id'];

// 2. Fetch existing member
$stmt = $conn->prepare("SELECT * FROM members WHERE id = ?");
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    $_SESSION['flash_error'] = "Member not found.";
    header("Location: members.php");
    exit;
}

$member = $result->fetch_assoc();

// 3. Handle form submission
if(isset($_POST['submit'])){

    $full_name   = trim(substr($_POST['full_name']   ?? '', 0, 100));
    $phone       = trim(substr($_POST['phone']       ?? '', 0, 20));
    $email       = trim(substr($_POST['email']       ?? '', 0, 150));
    $department  = trim(substr($_POST['department']  ?? '', 0, 100));
    $address     = trim(substr($_POST['address']     ?? '', 0, 255));
    $date_joined = $_POST['date_joined'] ?? '';

    // Validate
    if(empty($full_name)){
        $error = "Full name is required.";
    } elseif(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)){
        $error = "Please enter a valid email address.";
    } elseif(!empty($date_joined) && !strtotime($date_joined)){
        $error = "Please enter a valid date joined.";
    } else {

        // Check if new email is taken by a DIFFERENT member
        $check = $conn->prepare("SELECT id FROM members WHERE email = ? AND id != ?");
        $check->bind_param("si", $email, $member_id);
        $check->execute();
        $check->store_result();

        if($check->num_rows > 0){
            $error = "That email is already used by another member.";
        } else {

            // Update members table
            $update = $conn->prepare("
                UPDATE members
                SET full_name=?, phone=?, email=?, department=?, address=?, date_joined=?
                WHERE id=?
            ");
            $update->bind_param("ssssssi",
                $full_name, $phone, $email,
                $department, $address, $date_joined,
                $member_id
            );

            // Also update users table to keep them in sync
            $old_email = $member['email'];
            $update_user = $conn->prepare("
                UPDATE users SET username=?, email=?
                WHERE email=?
            ");
            $update_user->bind_param("sss", $full_name, $email, $old_email);

            if($update->execute() && $update_user->execute()){
                $_SESSION['flash'] = "Member '$full_name' updated successfully.";
                header("Location: members.php");
                exit;
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }

    // Refresh $member with what the user typed so form doesn't reset
    $member['full_name']   = $full_name;
    $member['phone']       = $phone;
    $member['email']       = $email;
    $member['department']  = $department;
    $member['address']     = $address;
    $member['date_joined'] = $date_joined;
}

include 'header.php';
?>

<!-- Page Banner -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm d-flex justify-content-between align-items-center">
            <div>
                <h1 class="display-5 mb-0"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Member</h1>
                <p class="lead mb-0">Update member details and keep the system in sync.</p>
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
                Member Details
            </h6>

            <div class="row">

                <div class="col-md-6 mb-3">
                    <label class="form-label">Full Name <span style="color:#C0392B;">*</span></label>
                    <input type="text" name="full_name" class="form-control"
                           maxlength="100" required
                           value="<?php echo htmlspecialchars($member['full_name']); ?>">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control"
                           maxlength="20"
                           value="<?php echo htmlspecialchars($member['phone']); ?>">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Email <span style="color:#C0392B;">*</span></label>
                    <input type="email" name="email" class="form-control"
                           maxlength="150" required
                           value="<?php echo htmlspecialchars($member['email']); ?>">
                    <div class="form-text">
                        Changing email also updates their login account.
                    </div>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Department
                        <span style="color:#718096;font-weight:400;">(optional)</span>
                    </label>
                    <input type="text" name="department" class="form-control"
                           maxlength="100"
                           placeholder="e.g. Choir, Ushers, Youth"
                           value="<?php echo htmlspecialchars($member['department']); ?>">
                </div>

                <div class="col-md-12 mb-3">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-control"
                              rows="2" maxlength="255"><?php echo htmlspecialchars($member['address']); ?></textarea>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Date Joined</label>
                    <input type="date" name="date_joined" class="form-control"
                           value="<?php echo htmlspecialchars($member['date_joined']); ?>">
                </div>

            </div>

            <div class="d-flex gap-2 mt-2">
                <button type="submit" name="submit"
                        class="btn btn-warning px-5" style="font-weight:600;">
                    <i class="fa-solid fa-floppy-disk me-1"></i>Save Changes
                </button>
                <a href="members.php" class="btn btn-outline-secondary">Cancel</a>
            </div>

        </form>
    </div>
</div>

<?php include 'footer.php'; ?>
