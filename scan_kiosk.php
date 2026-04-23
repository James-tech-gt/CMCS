<?php
include 'db.php';

$error   = '';
$success = '';
$success_member = '';
$registration_needed = false;
$not_found_token = '';

// Function to mark attendance from QR token
function markAttendanceFromKiosk($conn, $token, &$success, &$success_member, &$error, &$registration_needed, &$not_found_token){
    $token = trim($token);
    $not_found_token = $token;
    
    // Find the QR code
    $stmt = $conn->prepare("
        SELECT sq.*, s.service_name, s.id as sid
        FROM service_qr sq
        JOIN services s ON sq.service_id = s.id
        WHERE (sq.qr_token = ? OR UPPER(LEFT(sq.qr_token, 8)) = UPPER(?))
        AND sq.expires_at > NOW()
    ");
    $stmt->bind_param("ss", $token, $token);
    $stmt->execute();
    $qr = $stmt->get_result()->fetch_assoc();

    if(!$qr){
        $error = "This QR code has expired or is invalid.";
        return;
    }

    // Find the member associated with this QR token
    $member_stmt = $conn->prepare("
        SELECT m.id, m.full_name 
        FROM members m
        WHERE m.id = (
            SELECT DISTINCT member_id FROM service_qr 
            WHERE qr_token = ? OR UPPER(LEFT(qr_token, 8)) = UPPER(?)
            LIMIT 1
        )
    ");
    $member_stmt->bind_param("ss", $token, $token);
    $member_stmt->execute();
    $member_result = $member_stmt->get_result()->fetch_assoc();

    if(!$member_result){
        // QR found but no member linked - this is a non-registered member
        $registration_needed = true;
        $error = "⚠️ You are not yet registered in our system.";
        return;
    }

    $member_id = $member_result['id'];
    $member_name = $member_result['full_name'];

    // Check if already marked
    $check = $conn->prepare("SELECT id FROM attendance WHERE member_id = ? AND service_id = ?");
    $check->bind_param("ii", $member_id, $qr['sid']);
    $check->execute();

    if($check->get_result()->num_rows > 0){
        // Already marked, just update status
        $upd = $conn->prepare("UPDATE attendance SET status = 'present' WHERE member_id = ? AND service_id = ?");
        $upd->bind_param("ii", $member_id, $qr['sid']);
        $upd->execute();
    } else {
        // New attendance record
        $ins = $conn->prepare("INSERT INTO attendance (member_id, service_id, status) VALUES (?, ?, 'present')");
        $ins->bind_param("ii", $member_id, $qr['sid']);
        $ins->execute();
    }

    $success = $qr['service_name'];
    $success_member = $member_name;
}

// Auto scan from URL token
$url_token = isset($_GET['token']) ? trim($_GET['token']) : '';
if($url_token){
    markAttendanceFromKiosk($conn, $url_token, $success, $success_member, $error, $registration_needed, $not_found_token);
}

// Manual token submission (from camera scan)
if(isset($_POST['token']) && !empty($_POST['token'])){
    $token = trim($_POST['token']);
    markAttendanceFromKiosk($conn, $token, $success, $success_member, $error, $registration_needed, $not_found_token);
    // Clear token after processing
    $_POST['token'] = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance — Church Kiosk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: linear-gradient(135deg, #1B2A4A 0%, #243860 50%, #1a4d7a 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
            padding: 20px;
        }

        .kiosk-container {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(10px);
            border: 2px solid rgba(201,168,76,0.3);
            border-radius: 28px;
            padding: 40px;
            width: 100%;
            max-width: 500px;
            text-align: center;
            color: white;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
        }

        .kiosk-header {
            margin-bottom: 32px;
        }

        .kiosk-header h1 {
            font-size: 28px;
            font-weight: 700;
            color: #C9A84C;
            margin-bottom: 8px;
        }

        .kiosk-header p {
            font-size: 14px;
            color: rgba(255,255,255,0.7);
        }

        #qr-reader {
            margin: 20px 0;
            border-radius: 16px;
            overflow: hidden;
            border: 2px solid #C9A84C;
        }

        .success-message {
            background: rgba(46, 125, 94, 0.2);
            border-left: 4px solid #2E7D5E;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            animation: slideIn 0.6s ease;
        }

        .success-message h3 {
            color: #90EE90;
            font-size: 18px;
            margin-bottom: 4px;
        }

        .success-message p {
            color: rgba(255,255,255,0.8);
            font-size: 14px;
            margin: 0;
        }

        .error-message {
            background: rgba(192, 57, 43, 0.2);
            border-left: 4px solid #C0392B;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            animation: slideIn 0.6s ease;
        }

        .error-message p {
            color: #FF6B6B;
            font-size: 14px;
            margin: 0;
            line-height: 1.5;
        }

        .registration-prompt {
            background: rgba(201, 168, 76, 0.15);
            border: 2px solid #C9A84C;
            padding: 24px;
            border-radius: 12px;
            margin-bottom: 20px;
            animation: slideIn 0.6s ease;
        }

        .registration-prompt h3 {
            color: #C9A84C;
            font-size: 16px;
            margin-bottom: 12px;
        }

        .registration-prompt p {
            color: rgba(255,255,255,0.8);
            font-size: 13px;
            margin-bottom: 16px;
            line-height: 1.5;
        }

        .registration-prompt .btn-register {
            background: #C9A84C !important;
            color: #1B2A4A !important;
            font-weight: 600;
            padding: 12px 28px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            border: none;
            cursor: pointer;
            transition: background 0.3s ease;
            font-size: 14px;
        }

        .registration-prompt .btn-register:hover {
            background: #B8962E !important;
            color: #1B2A4A !important;
            text-decoration: none;
        }

        .scanner-info {
            background: rgba(201,168,76,0.1);
            border: 1px solid rgba(201,168,76,0.3);
            padding: 12px;
            border-radius: 8px;
            font-size: 13px;
            color: rgba(255,255,255,0.8);
            margin-top: 20px;
        }

        .input-group {
            margin-top: 20px;
            display: flex;
            gap: 8px;
        }

        .input-group input[type="text"],
        .input-group button {
            flex: 1;
        }

        input[type="text"] {
            background: rgba(255,255,255,0.1) !important;
            border: 1px solid rgba(201,168,76,0.5) !important;
            color: white !important;
            padding: 10px 12px !important;
            border-radius: 6px !important;
            font-size: 14px !important;
        }

        input[type="text"]::placeholder {
            color: rgba(255,255,255,0.5) !important;
        }

        input[type="text"]:focus {
            background: rgba(255,255,255,0.15) !important;
            border: 1px solid #C9A84C !important;
            box-shadow: 0 0 8px rgba(201,168,76,0.3) !important;
            outline: none !important;
        }

        .btn {
            background: #C9A84C !important;
            color: #1B2A4A !important;
            font-weight: 600;
            border: none !important;
            border-radius: 6px !important;
            padding: 10px 20px !important;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s ease;
        }

        .btn:hover {
            background: #B8962E !important;
        }

        .footer-text {
            font-size: 12px;
            color: rgba(255,255,255,0.6);
            margin-top: 24px;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Tablet and medium screens (768px and below) */
        @media (max-width: 768px) {
            .kiosk-container {
                padding: 32px 20px;
                border-radius: 20px;
                max-width: 100%;
            }

            .kiosk-header h1 {
                font-size: 24px;
            }

            .kiosk-header p {
                font-size: 13px;
            }

            #qr-reader {
                height: 280px !important;
            }

            .success-message h3,
            .registration-prompt h3 {
                font-size: 15px;
            }

            .success-message p,
            .error-message p,
            .registration-prompt p {
                font-size: 13px;
            }

            .input-group {
                gap: 6px;
            }

            input[type="text"],
            .btn {
                padding: 10px 12px !important;
                font-size: 13px !important;
            }
        }

        /* Phones (480px and below) */
        @media (max-width: 480px) {
            body {
                padding: 12px;
                justify-content: flex-start;
                padding-top: 20px;
            }

            .kiosk-container {
                padding: 20px 16px;
                border-radius: 16px;
                max-width: 100%;
            }

            .kiosk-header {
                margin-bottom: 20px;
            }

            .kiosk-header h1 {
                font-size: 20px;
                margin-bottom: 4px;
            }

            .kiosk-header p {
                font-size: 12px;
            }

            #qr-reader {
                height: 240px !important;
                margin: 16px 0 !important;
                border-radius: 12px;
            }

            .success-message {
                padding: 12px;
                margin-bottom: 16px;
            }

            .success-message h3 {
                font-size: 14px;
                margin-bottom: 6px;
            }

            .success-message p {
                font-size: 12px;
            }

            .error-message {
                padding: 12px;
                margin-bottom: 16px;
            }

            .error-message p {
                font-size: 12px;
            }

            .registration-prompt {
                padding: 16px;
                margin-bottom: 16px;
            }

            .registration-prompt h3 {
                font-size: 14px;
                margin-bottom: 10px;
            }

            .registration-prompt p {
                font-size: 12px;
                margin-bottom: 12px;
            }

            .registration-prompt .btn-register {
                padding: 10px 20px;
                font-size: 13px;
            }

            .input-group {
                flex-direction: column;
                gap: 8px;
                margin-top: 16px;
            }

            .input-group input[type="text"],
            .input-group button {
                width: 100%;
                flex: unset;
            }

            input[type="text"],
            .btn {
                padding: 10px 12px !important;
                font-size: 14px !important;
                min-height: 44px;
            }

            .scanner-info {
                padding: 10px;
                font-size: 12px;
                margin-top: 16px;
            }

            .footer-text {
                font-size: 11px;
                margin-top: 16px;
            }
        }

        /* Small phones (360px and below) */
        @media (max-width: 360px) {
            .kiosk-container {
                padding: 16px 12px;
            }

            .kiosk-header h1 {
                font-size: 18px;
            }

            .kiosk-header p {
                font-size: 11px;
            }

            #qr-reader {
                height: 200px !important;
            }

            .success-message h3,
            .registration-prompt h3 {
                font-size: 13px;
            }

            .success-message p,
            .error-message p,
            .registration-prompt p {
                font-size: 11px;
            }

            .registration-prompt {
                padding: 12px;
            }

            input[type="text"],
            .btn {
                padding: 8px 10px !important;
                font-size: 13px !important;
            }

            .registration-prompt .btn-register {
                padding: 8px 16px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>

<div class="kiosk-container">

    <div class="kiosk-header">
        <h1><i class="fa-solid fa-church me-1"></i>Mark Attendance</h1>
        <p>Scan your QR code to check in</p>
    </div>

    <?php if($success && $success_member): ?>
    <div class="success-message">
        <h3><i class="fa-solid fa-circle-check me-1"></i>Attendance Marked!</h3>
        <p>
            <strong><?php echo htmlspecialchars($success_member); ?></strong><br>
            For: <?php echo htmlspecialchars($success); ?>
        </p>
    </div>
    <script>
        setTimeout(() => {
            location.reload();
        }, 3000);
    </script>
    <?php elseif($registration_needed): ?>
    <div class="registration-prompt">
        <h3><i class="fa-solid fa-clipboard-list me-1"></i>Not Yet Registered?</h3>
        <p>
            Your QR code is valid, but we don't have your information in our system yet. 
            Please register to join our community and start marking your attendance.
        </p>
        <a href="register.php" class="btn-register">Register Now</a>
    </div>
    <?php elseif($error): ?>
    <div class="error-message">
        <p><?php echo $error; ?></p>
        <p style="margin-top: 8px; font-size: 12px; color: rgba(255,255,255,0.7);">
            Please see the administrator at the desk for assistance.
        </p>
    </div>
    <?php endif; ?>

    <!-- QR Scanner -->
    <div id="qr-reader" style="width: 100%; height: 300px;"></div>

    <!-- Or Manual Entry -->
    <form method="POST">
        <div class="input-group">
            <input type="text" name="token" class="form-control" 
                   placeholder="Or paste QR token here...">
            <button class="btn" type="submit">Submit</button>
        </div>
    </form>

    <div class="scanner-info">
        <i class="fa-solid fa-mobile-screen-button me-1"></i><strong>Position your QR code</strong> in front of the camera.<br>
        It will automatically scan when recognized.
    </div>

    <div class="footer-text">
        💬 Having trouble? See the administrator at the desk for help.
    </div>

</div>

<script>
const qrReader = new Html5QrcodeScanner("qr-reader", {
    fps: 10,
    qrbox: { width: 250, height: 250 }
}, /* verbose= */ false);

qrReader.render((decodedText) => {
    // Extract token from QR code text
    const token = decodedText.trim();
    console.log("Scanned:", token);
    
    // Submit the form programmatically
    const form = document.querySelector('form');
    const input = form.querySelector('input[name="token"]');
    input.value = token;
    form.submit();
});

// Stop scanner after 30 minutes of inactivity
setTimeout(() => {
    qrReader.clear();
}, 30 * 60 * 1000);
</script>

</body>
</html>
