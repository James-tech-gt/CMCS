<?php
require 'auth.php';
include 'db.php';

$success = '';
$error   = '';

// Flash message after redirect
if(isset($_SESSION['flash_profile'])){
    $success = $_SESSION['flash_profile'];
    unset($_SESSION['flash_profile']);
}

// Fetch user info - CHANGED: Ensures we pull the correct columns
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch member info
$stmt2 = $conn->prepare("SELECT * FROM members WHERE email = ?");
$stmt2->bind_param("s", $user['email']);
$stmt2->execute();
$member = $stmt2->get_result()->fetch_assoc();

// Handle profile update
if(isset($_POST['update_profile'])){
    $full_name  = trim(substr($_POST['full_name'] ?? '', 0, 100));
    $phone      = trim(substr($_POST['phone'] ?? '', 0, 20));
    $department = trim(substr($_POST['department'] ?? '', 0, 100));
    $address    = trim(substr($_POST['address'] ?? '', 0, 255));

    if(empty($full_name)){
        $error = "Full name cannot be empty.";
    } else {
        // Update the members table
        $stmt3 = $conn->prepare("
            UPDATE members
            SET full_name=?, phone=?, department=?, address=?
            WHERE email=?
        ");
        $stmt3->bind_param("sssss", $full_name, $phone, $department, $address, $user['email']);
        $stmt3->execute();

        // FIX: Update 'username' instead of 'name' in the users table
        $stmt5 = $conn->prepare("UPDATE users SET username=? WHERE id=?");
        $stmt5->bind_param("si", $full_name, $_SESSION['user_id']);

        if($stmt5->execute()){
            $_SESSION['username']      = $full_name; // Sync session
            $_SESSION['flash_profile'] = "Profile updated successfully.";
            header("Location: profile.php");
            exit();
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}

// Handle password change
if(isset($_POST['change_password'])){
    $current_password = $_POST['current_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if(!password_verify($current_password, $user['password'])){
        $error = "Your current password is incorrect.";
    } elseif($new_password !== $confirm_password){
        $error = "New passwords do not match.";
    } elseif(strlen($new_password) < 8){
        $error = "New password must be at least 8 characters.";
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt4  = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt4->bind_param("si", $hashed, $_SESSION['user_id']);

        if($stmt4->execute()){
            $_SESSION['flash_profile'] = "Password changed successfully.";
            header("Location: profile.php");
            exit();
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}

include 'header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm d-flex justify-content-between align-items-center">
            <div>
                <h1 class="display-5 mb-1 icon-label"><?php echo cmcs_icon('user'); ?><span>My Profile</span></h1>
                <p class="lead mb-0">View and update your personal information.</p>
            </div>
        </div>
    </div>
</div>

<?php if($success): ?>
<div class="alert alert-success alert-dismissible mb-4">
    <?php echo cmcs_icon('check-circle'); ?> <?php echo htmlspecialchars($success); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if($error): ?>
<div class="alert alert-danger alert-dismissible mb-4">
    <?php echo cmcs_icon('x-circle'); ?> <?php echo htmlspecialchars($error); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4">

    <div class="col-md-6">

        <div class="card shadow-sm border-0 mb-4" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="mb-3" style="color:#1B2A4A;">Account Info</h5>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div style="width:60px;height:60px;border-radius:50%;
                                background:linear-gradient(135deg,#1B2A4A,#243860);
                                border:2px solid #C9A84C;
                                display:flex;align-items:center;justify-content:center;
                                font-size:22px;color:#C9A84C;font-weight:700;">
                        <?php 
                            // FIX: Use 'username' and handle NULL/Empty values
                            $displayName = $user['username'] ?? 'User';
                            echo strtoupper(substr($displayName, 0, 1)); 
                        ?>
                    </div>
                    <div>
                        <h5 class="mb-0" style="color:#1B2A4A;">
                            <?php echo htmlspecialchars($user['username'] ?? 'User'); ?>
                        </h5>
                        <span class="text-muted" style="font-size:13px;">
                            <?php echo htmlspecialchars($user['email'] ?? 'No email set'); ?>
                        </span><br>
                        <?php
                        $role_labels = [
                            'admin'     => ['Admin',     '#1B2A4A', '#C9A84C'],
                            'treasurer' => ['Treasurer', '#1B2A4A', '#C9A84C'],
                            'leader'    => ['Leader',    '#1B2A4A', '#C9A84C'],
                            'member'    => ['Member',    '#1B2A4A', '#C9A84C'],
                        ];
                        $rl = $role_labels[$user['role']] ?? ['User', '#1B2A4A', '#C9A84C'];
                        ?>
                        <span style="font-size:11px;padding:3px 10px;border-radius:20px;
                                     font-weight:600;background:<?php echo $rl[2]; ?>;
                                     color:<?php echo $rl[1]; ?>;">
                            <?php echo $rl[0]; ?>
                        </span>
                    </div>
                </div>
                <hr style="border-color:#E2E8F0;">
                <table class="table table-borderless mb-0" style="font-size:14px;">
                    <tr>
                        <td class="text-muted" style="width:35%;">Phone</td>
                        <td style="color:#2D3748;">
                            <?php echo htmlspecialchars($member['phone'] ?? 'Not set'); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Department</td>
                        <td style="color:#2D3748;">
                            <?php echo htmlspecialchars($member['department'] ?? 'Not set'); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Address</td>
                        <td style="color:#2D3748;">
                            <?php echo htmlspecialchars($member['address'] ?? 'Not set'); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Date Joined</td>
                        <td style="color:#2D3748;">
                            <?php echo htmlspecialchars($member['date_joined'] ?? 'Not set'); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Member Since</td>
                        <td style="color:#2D3748;">
                            <?php echo isset($user['created_at']) ? date('M d, Y', strtotime($user['created_at'])) : 'Unknown'; ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="mb-3" style="color:#1B2A4A;">Update Profile</h5>
                <form method="POST" autocomplete="off">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control"
                               maxlength="100" required
                               value="<?php echo htmlspecialchars($member['full_name'] ?? ($user['username'] ?? '')); ?>">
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
                    <button type="submit" name="update_profile"
                            class="btn btn-warning w-100" style="font-weight:600;">
                        <?php echo cmcs_icon('check-circle'); ?> Save Changes
                    </button>
                </form>
            </div>
        </div>

    </div>

    <div class="col-md-6">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="mb-3 icon-label" style="color:#1B2A4A;"><?php echo cmcs_icon('lock'); ?><span>Change Password</span></h5>
                <form method="POST" autocomplete="off">
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password"
                               class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password"
                               class="form-control" required minlength="8">
                        <div class="form-text">Minimum 8 characters.</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password"
                               class="form-control" required minlength="8">
                    </div>
                    <button type="submit" name="change_password"
                            class="btn btn-warning w-100" style="font-weight:600;">
                        <?php echo cmcs_icon('key'); ?> Change Password
                    </button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm border-0 mt-4" style="border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="mb-3 icon-label" style="color:#1B2A4A;"><?php echo cmcs_icon('shield-check'); ?><span>Security Tips</span></h5>
                <ul style="font-size:13px;color:#4A5568;padding-left:18px;margin:0;">
                    <li class="mb-2">Use at least 8 characters in your password</li>
                    <li class="mb-2">Mix uppercase, lowercase, numbers and symbols</li>
                    <li class="mb-2">Never share your password with anyone</li>
                    <li class="mb-2">Log out when using a shared device</li>
                    <li>Change your password regularly</li>
                </ul>
            </div>
        </div>
    </div>

</div>

<?php include 'footer.php'; ?>
