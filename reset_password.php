<?php
session_start();
require_once 'db.php';

if(isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$token = trim($_GET['token'] ?? '');
$error = '';
$success = false;
$valid = false;
$user  = null;

if(empty($token)) {
    $error = "Invalid or missing reset link.";
} else {
    $stmt = $conn->prepare("
        SELECT pr.*, u.username, u.email
        FROM password_resets pr
        JOIN users u ON pr.user_id = u.id
        WHERE pr.token = ?
        AND pr.expires_at > NOW()
        AND pr.used = 0
    ");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows === 1) {
        $valid = true;
        $user  = $result->fetch_assoc();
    } else {
        $error = "This link has expired or already been used. Please request a new one.";
    }
}

if($valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_pass     = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    if(strlen($new_pass) < 8) {
        $error = "Password must be at least 8 characters.";
    } elseif($new_pass !== $confirm_pass) {
        $error = "Passwords do not match.";
    } else {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);

        $upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $upd->bind_param("si", $hashed, $user['user_id']);
        $upd->execute();

        $mark = $conn->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
        $mark->bind_param("s", $token);
        $mark->execute();

        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — CMCS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            background: linear-gradient(135deg, #1B2A4A 0%, #243860 100%);
            font-family: 'Inter', sans-serif; min-height: 100vh;
            display: flex; align-items: center;
            justify-content: center; padding: 20px;
        }
        .wrapper { width: 100%; max-width: 420px; }
        .logo { text-align:center; margin-bottom:24px; }
        .logo h2 { font-family:'Poppins',sans-serif; font-weight:700; color:#C9A84C; font-size:28px; margin:0; letter-spacing:1px; }
        .logo p { color:rgba(255,255,255,0.6); font-size:13px; margin:4px 0 0; }
        .card-box { background:#fff; padding:36px 40px; border-radius:16px; border-top:4px solid #C9A84C; box-shadow:0 20px 60px rgba(0,0,0,0.3); }
        .card-box h3 { font-family:'Poppins',sans-serif; font-weight:600; color:#1B2A4A; font-size:20px; margin-bottom:6px; }
        .subtitle { color:#718096; font-size:13px; margin-bottom:24px; }
        .form-label { font-weight:500; color:#2D3748; font-size:14px; }
        .form-control { border:1px solid #CBD5E0; border-radius:8px; padding:10px 14px; font-size:14px; }
        .form-control:focus { border-color:#C9A84C; box-shadow:0 0 0 3px rgba(201,168,76,0.15); outline:none; }
        .btn-submit { background:linear-gradient(135deg,#1B2A4A,#243860); border:none; color:#fff; font-family:'Poppins',sans-serif; font-weight:600; font-size:15px; padding:11px; border-radius:8px; width:100%; transition:all 0.2s; margin-top:4px; cursor:pointer; }
        .btn-submit:hover { background:linear-gradient(135deg,#C9A84C,#B8962E); color:#1B2A4A; }
        .alert { border-radius:8px; font-size:13px; padding:10px 14px; border:none; }
        .alert-danger  { background:#FDECEA; color:#96281B; border-left:3px solid #C0392B; }
        .back-link { text-align:center; margin-top:20px; font-size:13px; color:#718096; }
        .back-link a { color:#C9A84C; font-weight:600; text-decoration:none; }
        .footer-note { text-align:center; margin-top:20px; color:rgba(255,255,255,0.35); font-size:12px; }
    </style>
</head>
<body>
<div class="wrapper">

    <div class="logo">
        <h2><i class="fa-solid fa-church me-1"></i>CMCS</h2>
        <p>Church Management & Communication System</p>
    </div>

    <div class="card-box">

        <?php if($success): ?>
        <div style="text-align:center;">
            <div style="font-size:56px;"><i class="fa-solid fa-circle-check"></i></div>
            <h3 style="margin-top:16px;">Password Reset!</h3>
            <p class="subtitle">Your password has been updated successfully.</p>
            <a href="login.php" class="btn-submit"
               style="display:block;text-decoration:none;text-align:center;">
                Go to Login <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>

        <?php elseif(!$valid): ?>
        <div style="text-align:center;">
            <div style="font-size:56px;">⚠️</div>
            <h3 style="margin-top:16px;">Link Expired</h3>
            <p class="subtitle"><?php echo htmlspecialchars($error); ?></p>
            <a href="forgot_password.php" class="btn-submit"
               style="display:block;text-decoration:none;text-align:center;">
                Request New Link <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>

        <?php else: ?>
        <h3>Set New Password</h3>
        <p class="subtitle">
            Resetting password for
            <strong style="color:#1B2A4A;">
                <?php echo htmlspecialchars($user['username']); ?>
            </strong>
        </p>

        <?php if($error): ?>
        <div class="alert alert-danger mb-3">
            <i class="fa-solid fa-circle-xmark me-1"></i><?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="token"
                   value="<?php echo htmlspecialchars($token); ?>">
            <div class="mb-3">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password"
                       class="form-control" required minlength="8" autofocus>
                <div style="font-size:12px;color:#718096;margin-top:4px;">
                    Minimum 8 characters.
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="confirm_password"
                       class="form-control" required minlength="8">
            </div>
            <button type="submit" class="btn-submit">
                <i class="fa-solid fa-key me-1"></i>Reset Password
            </button>
        </form>

        <div class="back-link">
            <a href="login.php"><i class="fa-solid fa-arrow-left me-1"></i>Back to Login</a>
        </div>

        <?php endif; ?>
    </div>

    <div class="footer-note">&copy; <?php echo date('Y'); ?> CMCS</div>
</div>
</body>
</html>
