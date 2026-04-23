<?php
session_start();
require_once 'db.php';

if(isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$success = false;
$error   = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if($user) {
            $token      = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', time() + 3600);

            // Remove any old tokens for this user
            $del = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
            $del->bind_param("i", $user['id']);
            $del->execute();

            // Save new token
            $ins = $conn->prepare("
                INSERT INTO password_resets (user_id, token, expires_at)
                VALUES (?, ?, ?)
            ");
            $ins->bind_param("iss", $user['id'], $token, $expires_at);
            $ins->execute();

            // Store for display (since no email system yet)
            $_SESSION['reset_link'] = "reset_password.php?token=" . $token;
            $_SESSION['reset_name'] = $user['username'];
        }

        // Always show success — prevents attackers from
        // knowing which emails exist in your system
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — CMCS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            background: linear-gradient(135deg, #1B2A4A 0%, #243860 100%);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .wrapper { width: 100%; max-width: 420px; }
        .logo { text-align: center; margin-bottom: 24px; }
        .logo h2 {
            font-family: 'Poppins', sans-serif;
            font-weight: 700; color: #C9A84C;
            font-size: 28px; margin: 0; letter-spacing: 1px;
        }
        .logo p { color: rgba(255,255,255,0.6); font-size: 13px; margin: 4px 0 0; }
        .card-box {
            background: #fff; padding: 36px 40px;
            border-radius: 16px; border-top: 4px solid #C9A84C;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .card-box h3 {
            font-family: 'Poppins', sans-serif; font-weight: 600;
            color: #1B2A4A; font-size: 20px; margin-bottom: 6px;
        }
        .subtitle { color: #718096; font-size: 13px; margin-bottom: 24px; }
        .form-label { font-weight: 500; color: #2D3748; font-size: 14px; }
        .form-control {
            border: 1px solid #CBD5E0; border-radius: 8px;
            padding: 10px 14px; font-size: 14px; transition: all 0.2s;
        }
        .form-control:focus {
            border-color: #C9A84C;
            box-shadow: 0 0 0 3px rgba(201,168,76,0.15);
            outline: none;
        }
        .btn-submit {
            background: linear-gradient(135deg, #1B2A4A, #243860);
            border: none; color: #fff;
            font-family: 'Poppins', sans-serif; font-weight: 600;
            font-size: 15px; padding: 11px; border-radius: 8px;
            width: 100%; transition: all 0.2s; margin-top: 4px; cursor: pointer;
        }
        .btn-submit:hover {
            background: linear-gradient(135deg, #C9A84C, #B8962E);
            color: #1B2A4A;
        }
        .alert {
            border-radius: 8px; font-size: 13px;
            padding: 10px 14px; border: none;
        }
        .alert-danger  { background:#FDECEA; color:#96281B; border-left:3px solid #C0392B; }
        .alert-success { background:#D4EDDA; color:#1F5C44; border-left:3px solid #2E7D5E; }
        .alert-info    { background:#EBF5FB; color:#1A5276; border-left:3px solid #2471A3; }
        .reset-link-box {
            background: #F5F7FA; border: 1px dashed #C9A84C;
            border-radius: 8px; padding: 12px; font-size: 12px;
            word-break: break-all; margin-top: 10px; color: #1B2A4A;
        }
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

            <div style="text-align:center; margin-bottom:20px;">
                <div style="font-size:48px;"><i class="fa-solid fa-circle-check"></i></div>
                <h3 style="margin-top:12px;">Check your details</h3>
                <p class="subtitle">
                    If that email exists, a reset link has been generated.
                </p>
            </div>

            <?php if(isset($_SESSION['reset_link'])): ?>
            <div class="alert alert-info mb-3">
                <strong><i class="fa-solid fa-clipboard-list me-1"></i>Admin note:</strong> Since email sending is not set up yet,
                manually send this link to
                <strong><?php echo htmlspecialchars($_SESSION['reset_name']); ?></strong>
                via WhatsApp or SMS:
            </div>
            <div class="reset-link-box">
                <strong>Reset Link:</strong><br><br>
                <?php
                $host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $full_link = 'http://' . $host . '/CMCS/' . $_SESSION['reset_link'];
                echo htmlspecialchars($full_link);
                unset($_SESSION['reset_link'], $_SESSION['reset_name']);
                ?>
            </div>
            <p style="font-size:12px;color:#718096;margin-top:8px;">
                <i class="fa-regular fa-clock me-1"></i>This link expires in 1 hour.
            </p>
            <?php endif; ?>

            <div class="back-link" style="margin-top:16px;">
                <a href="login.php"><i class="fa-solid fa-arrow-left me-1"></i>Back to Login</a>
            </div>

        <?php else: ?>

            <h3>Forgot Password</h3>
            <p class="subtitle">Enter your email and we'll generate a reset link for you.</p>

            <?php if($error): ?>
            <div class="alert alert-danger mb-3">
                <i class="fa-solid fa-circle-xmark me-1"></i><?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-4">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control"
                           placeholder="Enter your registered email"
                           required autofocus>
                </div>
                <button type="submit" class="btn-submit">
                    <i class="fa-solid fa-key me-1"></i>Generate Reset Link
                </button>
            </form>

            <div class="back-link">
                Remembered it? <a href="login.php">Log in here</a>
            </div>

        <?php endif; ?>
    </div>

    <div class="footer-note">&copy; <?php echo date('Y'); ?> CMCS</div>
</div>
</body>
</html>
