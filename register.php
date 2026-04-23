<?php
session_start();
require 'db.php';

// Redirect if already logged in
if(isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$success = '';
$error   = '';
$old     = []; // Keep form values on error

if($_SERVER['REQUEST_METHOD'] == 'POST') {

    $name        = trim($_POST['name'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $password    = $_POST['password'] ?? '';
    $confirm     = $_POST['confirm_password'] ?? '';
    $phone       = trim($_POST['phone'] ?? '');
    $department  = trim($_POST['department'] ?? '');
    $address     = trim($_POST['address'] ?? '');
    $date_joined = $_POST['date_joined'] ?? '';

    // Keep old values to refill form on error
    $old = compact('name','email','phone','department','address','date_joined');

    // Validate
    if(empty($name)) {
        $error = "Full name is required.";
    } elseif(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif(strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } elseif($password !== $confirm) {
        $error = "Passwords do not match.";
    } elseif(!empty($date_joined) && !strtotime($date_joined)) {
        $error = "Please enter a valid date joined.";
    } else {

        // Check if email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if($check->num_rows > 0) {
            $error = "An account with that email already exists.";
        } else {

            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $role   = 'member';

            // Insert into users table
            $stmt1 = $conn->prepare("
                INSERT INTO users (username, email, password, role)
                VALUES (?, ?, ?, ?)
            ");
            $stmt1->bind_param("ssss", $name, $email, $hashed, $role);

            // Insert into members table
            $stmt2 = $conn->prepare("
                INSERT INTO members (full_name, email, phone, department, address, date_joined)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt2->bind_param("ssssss", $name, $email, $phone, $department, $address, $date_joined);

            if($stmt1->execute() && $stmt2->execute()) {
                $success = true;
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — CMCS</title>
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
            padding: 30px 20px;
        }

        .register-wrapper {
            width: 100%;
            max-width: 480px;
        }

        .register-logo {
            text-align: center;
            margin-bottom: 24px;
        }

        .register-logo h2 {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            color: #C9A84C;
            font-size: 28px;
            margin: 0;
            letter-spacing: 1px;
        }

        .register-logo p {
            color: rgba(255,255,255,0.6);
            font-size: 13px;
            margin: 4px 0 0;
        }

        .register-box {
            background: #ffffff;
            padding: 36px 40px;
            border-radius: 16px;
            border-top: 4px solid #C9A84C;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .register-box h3 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            color: #1B2A4A;
            font-size: 20px;
            margin-bottom: 4px;
        }

        .subtitle {
            color: #718096;
            font-size: 13px;
            margin-bottom: 24px;
        }

        .form-label {
            font-weight: 500;
            color: #2D3748;
            font-size: 14px;
        }

        .form-control, textarea.form-control {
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

        .section-divider {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #C9A84C;
            border-bottom: 1px solid #E2E8F0;
            padding-bottom: 6px;
            margin: 20px 0 16px;
        }

        .btn-register {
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

        .btn-register:hover {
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

        .alert-success {
            background: #D4EDDA;
            color: #1F5C44;
            border-left: 3px solid #2E7D5E;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
            color: #718096;
        }

        .login-link a {
            color: #C9A84C;
            font-weight: 600;
            text-decoration: none;
        }

        .login-link a:hover { text-decoration: underline; }

        .footer-note {
            text-align: center;
            margin-top: 20px;
            color: rgba(255,255,255,0.35);
            font-size: 12px;
        }

        .required { color: #C0392B; }
        .form-text { font-size: 12px; color: #718096; }
    </style>
</head>
<body>

<div class="register-wrapper">

    <!-- Logo -->
    <div class="register-logo">
        <h2><i class="fa-solid fa-church me-1"></i>CMCS</h2>
        <p>Church Management & Communication System</p>
    </div>

    <div class="register-box">
        <h3>Create your account</h3>
        <p class="subtitle">Fill in your details to register</p>

        <?php if($success): ?>
        <div class="alert alert-success mb-3">
            <i class="fa-solid fa-circle-check me-1"></i>Account created successfully!
            <a href="login.php" style="color:#1F5C44;font-weight:600;">Click here to log in <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
        <?php else: ?>

        <?php if($error): ?>
        <div class="alert alert-danger mb-3">
            <i class="fa-solid fa-circle-xmark me-1"></i><?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form method="POST" novalidate>

            <div class="section-divider">Account Info</div>

            <div class="mb-3">
                <label class="form-label">Full Name <span class="required">*</span></label>
                <input type="text" name="name" class="form-control" required
                       value="<?php echo htmlspecialchars($old['name'] ?? ''); ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Email Address <span class="required">*</span></label>
                <input type="email" name="email" class="form-control" required
                       value="<?php echo htmlspecialchars($old['email'] ?? ''); ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Password <span class="required">*</span></label>
                <input type="password" name="password" class="form-control" required minlength="8">
                <div class="form-text">Minimum 8 characters.</div>
            </div>

            <div class="mb-3">
                <label class="form-label">Confirm Password <span class="required">*</span></label>
                <input type="password" name="confirm_password" class="form-control" required minlength="8">
            </div>

            <div class="section-divider">Personal Info</div>

            <div class="mb-3">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="form-control"
                       value="<?php echo htmlspecialchars($old['phone'] ?? ''); ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Department <span style="color:#718096;font-weight:400;">(optional)</span></label>
                <input type="text" name="department" class="form-control"
                       placeholder="e.g. Choir, Ushers, Youth"
                       value="<?php echo htmlspecialchars($old['department'] ?? ''); ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Address</label>
                <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($old['address'] ?? ''); ?></textarea>
            </div>

            <div class="mb-4">
                <label class="form-label">Date Joined</label>
                <input type="date" name="date_joined" class="form-control"
                       value="<?php echo htmlspecialchars($old['date_joined'] ?? ''); ?>">
            </div>

            <button type="submit" class="btn-register">Create Account</button>

        </form>

        <?php endif; ?>

        <div class="login-link">
            Already have an account? <a href="login.php">Log in here</a>
        </div>
    </div>

    <div class="footer-note">
        &copy; <?php echo date('Y'); ?> CMCS — Church Management System
    </div>

</div>

</body>
</html>
