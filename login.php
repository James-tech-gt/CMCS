<?php
session_start();

// Redirect if already logged in
if(isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    if($role == 'admin') header("Location: admin_dashboard.php");
    elseif($role == 'treasurer') header("Location: treasurer_dashboard.php");
    elseif($role == 'leader') header("Location: leader_dashboard.php");
    else header("Location: member_dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — CMCS</title>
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

        .login-wrapper {
            width: 100%;
            max-width: 420px;
        }

        .login-logo {
            text-align: center;
            margin-bottom: 24px;
        }

        .login-logo h2 {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            color: #C9A84C;
            font-size: 28px;
            margin: 0;
            letter-spacing: 1px;
        }

        .login-logo p {
            color: rgba(255,255,255,0.6);
            font-size: 13px;
            margin: 4px 0 0;
        }

        .login-box {
            background: #ffffff;
            padding: 36px 40px;
            border-radius: 16px;
            border-top: 4px solid #C9A84C;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .login-box h3 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            color: #1B2A4A;
            font-size: 20px;
            margin-bottom: 6px;
        }

        .login-box .subtitle {
            color: #718096;
            font-size: 13px;
            margin-bottom: 24px;
        }

        .form-label {
            font-weight: 500;
            color: #2D3748;
            font-size: 14px;
        }

        .form-control {
            border: 1px solid #CBD5E0;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 14px;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-control:focus {
            border-color: #C9A84C;
            box-shadow: 0 0 0 3px rgba(201,168,76,0.15);
            outline: none;
        }

        .btn-login {
            background: linear-gradient(135deg, #1B2A4A, #243860);
            border: none;
            color: #ffffff;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 15px;
            padding: 11px;
            border-radius: 8px;
            width: 100%;
            transition: all 0.2s ease;
            margin-top: 4px;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #C9A84C, #B8962E);
            color: #1B2A4A;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(201,168,76,0.3);
        }

        .alert {
            border-radius: 8px;
            font-size: 13px;
            padding: 10px 14px;
            border: none;
        }

        .alert-danger {
            background: #FDECEA;
            color: #96281B;
            border-left: 3px solid #C0392B;
        }

        .alert-warning {
            background: #FEF9E7;
            color: #7D6608;
            border-left: 3px solid #C9A84C;
        }

        .form-check-input:checked {
            background-color: #1B2A4A;
            border-color: #1B2A4A;
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
            color: #718096;
        }

        .register-link a {
            color: #C9A84C;
            font-weight: 600;
            text-decoration: none;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        .footer-note {
            text-align: center;
            margin-top: 20px;
            color: rgba(255,255,255,0.35);
            font-size: 12px;
        }
    </style>
</head>
<body>

<div class="login-wrapper">

    <!-- Logo -->
    <div class="login-logo">
        <h2><i class="fa-solid fa-church me-1"></i>CMCS</h2>
        <p>Church Management & Communication System</p>
    </div>

    <!-- Login Box -->
    <div class="login-box">
        <h3>Welcome back</h3>
        <p class="subtitle">Sign in to your account to continue</p>

        <!-- Error Messages -->
        <?php if(isset($_GET['error'])): ?>
        <?php if($_GET['error'] == 'invalid_credentials'): ?>
        <div class="alert alert-danger mb-3">
            <i class="fa-solid fa-circle-xmark me-1"></i>Incorrect email or password. Please try again.
        </div>
        <?php elseif($_GET['error'] == 'too_many_attempts'): ?>
        <div class="alert alert-warning mb-3">
            ⚠️ Too many failed attempts. Please wait
            <?php echo isset($_GET['wait']) ? (int)$_GET['wait'] : 15; ?> minute(s)
            before trying again.
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <form action="check_login.php" method="POST">

            <div class="mb-3">
                <label class="form-label">Email address</label>
                <input type="email" name="email" class="form-control"
                       placeholder="Enter your email" required autofocus>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control"
                       placeholder="Enter your password" required>
            </div>

            <div class="mb-4 d-flex align-items-center justify-content-between">
                <div class="form-check">
                    <input type="checkbox" name="remember_me" id="remember_me"
                           class="form-check-input">
                    <label for="remember_me" class="form-check-label"
                           style="font-size:13px;color:#4A5568;">
                        Remember me for 30 days
                    </label>
                </div>
                <a href="forgot_password.php" style="font-size:13px;color:#C9A84C;text-decoration:none;">
                    Forgot password?
                </a>
            </div>

            <button type="submit" class="btn-login">Sign In</button>

        </form>

        <div class="register-link">
            Don't have an account? <a href="register.php">Register here</a>
        </div>
    </div>

    <div class="footer-note">
        &copy; <?php echo date('Y'); ?> CMCS — Church Management System
    </div>

</div>

</body>
</html>
