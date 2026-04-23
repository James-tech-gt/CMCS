<?php
require 'auth.php';
if($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'leader'){
    header("Location: member_dashboard.php");
    exit();
}
include 'db.php';

if(!isset($_GET['id']) || !is_numeric($_GET['id'])){
    header("Location: members.php");
    exit;
}

$member_id = (int)$_GET['id'];
$error     = '';

// Handle member update
if(isset($_POST['update_member'])){

    $full_name   = trim(substr($_POST['full_name']  ?? '', 0, 100));
    $phone       = trim(substr($_POST['phone']      ?? '', 0, 20));
    $email       = trim(substr($_POST['email']      ?? '', 0, 150));
    $department  = trim(substr($_POST['department'] ?? '', 0, 100));
    $address     = trim(substr($_POST['address']    ?? '', 0, 255));
    $date_joined = $_POST['date_joined'] ?? '';

    if(empty($full_name)){
        $error = "Full name is required.";
    } elseif(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)){
        $error = "Please enter a valid email address.";
    } elseif(!empty($date_joined) && !strtotime($date_joined)){
        $error = "Please enter a valid date joined.";
    } else {

        // Check email not taken by a different member
        $check = $conn->prepare("SELECT id FROM members WHERE email = ? AND id != ?");
        $check->bind_param("si", $email, $member_id);
        $check->execute();
        $check->store_result();

        if($check->num_rows > 0){
            $error = "That email is already used by another member.";
        } else {

            $stmt = $conn->prepare("
                UPDATE members
                SET full_name=?, phone=?, email=?, department=?, address=?, date_joined=?
                WHERE id=?
            ");
            $stmt->bind_param("ssssssi",
                $full_name, $phone, $email,
                $department, $address, $date_joined,
                $member_id
            );

            // Keep users table in sync
            $old_email = $conn->prepare("SELECT email FROM members WHERE id = ?");
            $old_email->bind_param("i", $member_id);
            $old_email->execute();
            $old = $old_email->get_result()->fetch_assoc()['email'];

            $stmt2 = $conn->prepare("UPDATE users SET name=?, email=? WHERE email=?");
            $stmt2->bind_param("sss", $full_name, $email, $old);

            if($stmt->execute() && $stmt2->execute()){
                $_SESSION['flash'] = "Member updated successfully.";
                header("Location: member_detail.php?id=" . $member_id);
                exit;
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

// Handle role change — admin only
if(isset($_POST['change_role']) && $_SESSION['role'] == 'admin'){
    $new_role    = $_POST['new_role'] ?? '';
    $valid_roles = ['admin', 'treasurer', 'leader', 'member'];

    if(in_array($new_role, $valid_roles)){
        $em = $conn->prepare("SELECT email FROM members WHERE id = ?");
        $em->bind_param("i", $member_id);
        $em->execute();
        $member_email = $em->get_result()->fetch_assoc()['email'];

        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE email = ?");
        $stmt->bind_param("ss", $new_role, $member_email);

        if($stmt->execute()){
            $_SESSION['flash'] = "Role changed to '$new_role' successfully.";
        } else {
            $_SESSION['flash_error'] = "Something went wrong. Please try again.";
        }
        header("Location: member_detail.php?id=" . $member_id);
        exit;
    }
}

// Handle password reset — admin only
if(isset($_POST['reset_password']) && $_SESSION['role'] == 'admin'){
    $new_password = trim($_POST['new_password'] ?? '');

    if(strlen($new_password) < 8){
        $error = "New password must be at least 8 characters.";
    } else {
        $em = $conn->prepare("SELECT email FROM members WHERE id = ?");
        $em->bind_param("i", $member_id);
        $em->execute();
        $member_email = $em->get_result()->fetch_assoc()['email'];

        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt   = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $hashed, $member_email);

        if($stmt->execute()){
            // Store only email — never store plain text password in session
            $_SESSION['flash'] = "Password reset successfully for: " . htmlspecialchars($member_email);
            header("Location: member_detail.php?id=" . $member_id);
            exit;
        } else {
            $error = "Password reset failed. Please try again.";
        }
    }
}

// Fetch member info
$stmt = $conn->prepare("SELECT * FROM members WHERE id = ?");
$stmt->bind_param("i", $member_id);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();

if(!$member){
    header("Location: members.php");
    exit;
}

// Fetch attendance count
$att = $conn->prepare("SELECT COUNT(*) as count FROM attendance WHERE member_id = ?");
$att->bind_param("i", $member_id);
$att->execute();
$attendance_count = $att->get_result()->fetch_assoc()['count'];

// Fetch contributions count + total
$con = $conn->prepare("
    SELECT COUNT(*) as count, SUM(amount) as total
    FROM fundraising_contributions
    WHERE member_id = ?
");
$con->bind_param("i", $member_id);
$con->execute();
$con_result    = $con->get_result()->fetch_assoc();
$contrib_count = $con_result['count'];
$contrib_total = $con_result['total'] ?? 0;

// Fetch current role — admin only
if($_SESSION['role'] == 'admin'){
    $role_stmt = $conn->prepare("SELECT role FROM users WHERE email = ?");
    $role_stmt->bind_param("s", $member['email']);
    $role_stmt->execute();
    $role_result  = $role_stmt->get_result()->fetch_assoc();
    $current_role = $role_result['role'] ?? 'member';
}

include 'header.php';
?>

<!-- Page Banner -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm d-flex justify-content-between align-items-center">
            <div>
                <h1 class="display-5 mb-0">
                    <?php echo htmlspecialchars($member['full_name']); ?>
                </h1>
                <p class="lead mb-0 text-muted">
                    <?php echo htmlspecialchars($member['email']); ?>
                </p>
            </div>
            <a href="members.php" class="btn btn-outline-warning"><i class="fa-solid fa-arrow-left me-1"></i>Back to Members</a>
        </div>
    </div>
</div>

<!-- Flash Success -->
<?php if(isset($_SESSION['flash'])): ?>
<div class="alert alert-success alert-dismissible mb-4">
    <i class="fa-solid fa-circle-check me-1"></i><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Flash Error -->
<?php if(isset($_SESSION['flash_error'])): ?>
<div class="alert alert-danger alert-dismissible mb-4">
    <i class="fa-solid fa-circle-xmark me-1"></i><?php echo htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Inline Error -->
<?php if($error): ?>
<div class="alert alert-danger mb-4">
    <i class="fa-solid fa-circle-xmark me-1"></i><?php echo htmlspecialchars($error); ?>
</div>
<?php endif; ?>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm border-0 text-center p-3"
             style="border-radius:14px;background:linear-gradient(135deg,#1B2A4A,#243860);color:#fff;">
            <div class="fs-2"><i class="fa-solid fa-clipboard-check"></i></div>
            <h6 style="color:#C9A84C;">Attendance</h6>
            <h2 class="fw-bold"><?php echo $attendance_count; ?></h2>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0 text-center p-3"
             style="border-radius:14px;background:linear-gradient(135deg,#C9A84C,#B8962E);color:#1B2A4A;">
            <div class="fs-2"><i class="fa-solid fa-hand-holding-dollar"></i></div>
            <h6>Contributions</h6>
            <h2 class="fw-bold"><?php echo $contrib_count; ?></h2>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0 text-center p-3"
             style="border-radius:14px;background:linear-gradient(135deg,#1B2A4A,#243860);color:#fff;">
            <div class="fs-2"><i class="fa-solid fa-building-columns"></i></div>
            <h6 style="color:#C9A84C;">Total Contributed</h6>
            <h2 class="fw-bold">GHS <?php echo number_format($contrib_total, 2); ?></h2>
        </div>
    </div>
</div>

<div class="row g-4">

    <!-- LEFT: Member Info + Edit Form -->
    <div class="col-md-6">

        <!-- Current Info -->
        <div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="mb-3" style="color:#1B2A4A;">Member Info</h5>
                <table class="table table-borderless mb-0" style="font-size:14px;">
                    <tr>
                        <td class="text-muted" style="width:35%;">Full Name</td>
                        <td><?php echo htmlspecialchars($member['full_name']); ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Email</td>
                        <td><?php echo htmlspecialchars($member['email']); ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Phone</td>
                        <td><?php echo htmlspecialchars($member['phone'] ?? 'Not set'); ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Department</td>
                        <td><?php echo htmlspecialchars($member['department'] ?? 'Not set'); ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Address</td>
                        <td><?php echo htmlspecialchars($member['address'] ?? 'Not set'); ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Date Joined</td>
                        <td><?php echo htmlspecialchars($member['date_joined'] ?? 'Not set'); ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Edit Form -->
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="mb-3" style="color:#1B2A4A;"><i class="fa-solid fa-pen-to-square me-1"></i>Edit Info</h5>
                <form method="POST" autocomplete="off">
                    <div class="mb-3">
                        <label class="form-label">Full Name <span style="color:#C0392B;">*</span></label>
                        <input type="text" name="full_name" class="form-control"
                               maxlength="100" required
                               value="<?php echo htmlspecialchars($member['full_name']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email <span style="color:#C0392B;">*</span></label>
                        <input type="email" name="email" class="form-control"
                               maxlength="150" required
                               value="<?php echo htmlspecialchars($member['email']); ?>">
                        <div class="form-text">Changing email also updates their login account.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control"
                               maxlength="20"
                               value="<?php echo htmlspecialchars($member['phone'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Department</label>
                        <input type="text" name="department" class="form-control"
                               maxlength="100"
                               placeholder="e.g. Choir, Ushers, Youth"
                               value="<?php echo htmlspecialchars($member['department'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control"
                                  rows="2" maxlength="255"><?php echo htmlspecialchars($member['address'] ?? ''); ?></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Date Joined</label>
                        <input type="date" name="date_joined" class="form-control"
                               value="<?php echo htmlspecialchars($member['date_joined'] ?? ''); ?>">
                    </div>
                    <button type="submit" name="update_member"
                            class="btn btn-warning w-100" style="font-weight:600;">
                        <i class="fa-solid fa-floppy-disk me-1"></i>Save Changes
                    </button>
                </form>
            </div>
        </div>

    </div>

    <!-- RIGHT: Admin only actions -->
    <div class="col-md-6">
        <?php if($_SESSION['role'] == 'admin'): ?>

        <!-- Reset Password -->
        <div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="mb-1" style="color:#1B2A4A;"><i class="fa-solid fa-key me-1"></i>Reset Password</h5>
                <p class="text-muted mb-3" style="font-size:13px;">
                    Set a new login password for this member.
                </p>
                <form method="POST" autocomplete="off">
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="text" name="new_password" class="form-control"
                               required minlength="8"
                               placeholder="e.g. their phone number">
                        <div class="form-text">
                            Minimum 8 characters. Share with member privately after saving.
                        </div>
                    </div>
                    <button type="submit" name="reset_password"
                            class="btn btn-warning w-100" style="font-weight:600;">
                        <i class="fa-solid fa-key me-1"></i>Reset Password
                    </button>
                </form>
            </div>
        </div>

        <!-- Change Role -->
        <div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="mb-1" style="color:#1B2A4A;"><i class="fa-solid fa-user-gear me-1"></i>Change Role</h5>
                <p class="text-muted mb-3" style="font-size:13px;">
                    Current role:
                    <?php
                    $badge_styles = [
                        'admin'     => 'background:#1B2A4A;color:#C9A84C;',
                        'treasurer' => 'background:#C9A84C;color:#1B2A4A;',
                        'leader'    => 'background:#243860;color:#fff;',
                        'member'    => 'background:#E2E8F0;color:#2D3748;',
                    ];
                    $style = $badge_styles[$current_role] ?? $badge_styles['member'];
                    echo '<span style="' . $style . 'padding:3px 10px;border-radius:20px;
                               font-size:12px;font-weight:600;">'
                         . ucfirst(htmlspecialchars($current_role)) . '</span>';
                    ?>
                </p>
                <form method="POST" autocomplete="off">
                    <div class="mb-3">
                        <label class="form-label">New Role</label>
                        <select name="new_role" class="form-select" required>
                            <option value="">-- Select Role --</option>
                            <option value="admin"
                                <?php echo $current_role=='admin'?'selected':''; ?>>
                                Admin
                            </option>
                            <option value="treasurer"
                                <?php echo $current_role=='treasurer'?'selected':''; ?>>
                                Treasurer
                            </option>
                            <option value="leader"
                                <?php echo $current_role=='leader'?'selected':''; ?>>
                                Leader
                            </option>
                            <option value="member"
                                <?php echo $current_role=='member'?'selected':''; ?>>
                                Member
                            </option>
                        </select>
                    </div>
                    <button type="submit" name="change_role"
                            class="btn btn-warning w-100" style="font-weight:600;">
                        <i class="fa-solid fa-user-gear me-1"></i>Change Role
                    </button>
                </form>
            </div>
        </div>

        <!-- Danger Zone -->
        <div class="card border-danger" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="text-danger mb-2">⚠️ Danger Zone</h5>
                <p class="text-muted mb-3" style="font-size:13px;">
                    Deleting this member is permanent and cannot be undone.
                    Their attendance and contribution records will also be affected.
                </p>
                <!-- POST form — matches delete_member.php which requires POST -->
                <form method="POST" action="delete_member.php"
                      onsubmit="return confirm('Delete <?php echo htmlspecialchars($member['full_name'], ENT_QUOTES); ?>? This cannot be undone.')">
                    <input type="hidden" name="id" value="<?php echo $member_id; ?>">
                    <button type="submit" class="btn btn-danger w-100" style="font-weight:600;">
                        <i class="fa-solid fa-trash me-1"></i>Delete Member
                    </button>
                </form>
            </div>
        </div>

        <?php endif; ?>
    </div>

</div>

<?php include 'footer.php'; ?>
