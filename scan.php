<?php
require 'auth.php';
include 'db.php';
require_once 'icons.php';

$error   = '';
$success = '';

// Get member_id from members table
$em = $conn->prepare("SELECT id FROM members WHERE email = (SELECT email FROM users WHERE id = ?)");
$em->bind_param("i", $_SESSION['user_id']);
$em->execute();
$em_result = $em->get_result()->fetch_assoc();
$member_id = $em_result['id'] ?? null;

if(!$member_id){
    $error = "Your account is not linked to a member profile. Please contact admin.";
}

// Function to mark attendance
function markAttendance($conn, $member_id, $token, &$success, &$error){
    // Support both full token and short 8-char token
    $token = trim($token);
    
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

    $check = $conn->prepare("SELECT id FROM attendance WHERE member_id = ? AND service_id = ?");
    $check->bind_param("ii", $member_id, $qr['sid']);
    $check->execute();

    if($check->get_result()->num_rows > 0){
        $upd = $conn->prepare("UPDATE attendance SET status = 'present' WHERE member_id = ? AND service_id = ?");
        $upd->bind_param("ii", $member_id, $qr['sid']);
        $upd->execute();
    } else {
        $ins = $conn->prepare("INSERT INTO attendance (member_id, service_id, status) VALUES (?, ?, 'present')");
        $ins->bind_param("ii", $member_id, $qr['sid']);
        $ins->execute();
    }
    $success = $qr['service_name'];
}
// Auto scan from URL token
$url_token = isset($_GET['token']) ? trim($_GET['token']) : '';
if($url_token && $member_id){
    markAttendance($conn, $member_id, $url_token, $success, $error);
}

// Manual token submission
if(isset($_POST['scan']) && $member_id){
    $token = trim($_POST['token']);
    markAttendance($conn, $member_id, $token, $success, $error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance — CMCS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- QR Scanner Library -->
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
            padding: 20px;
        }

        .scan-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 24px;
            padding: 32px;
            width: 100%;
            max-width: 420px;
            text-align: center;
            color: white;
        }

        .church-icon {
            font-size: 48px;
            margin-bottom: 8px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .scan-card h1 {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .subtitle {
            font-size: 13px;
            color: rgba(255,255,255,0.6);
            margin-bottom: 20px;
        }

        .user-info {
            font-size: 12px;
            color: rgba(255,255,255,0.4);
            margin-bottom: 20px;
        }

        /* QR Scanner */
        #qr-reader {
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 16px;
            border: 2px solid rgba(255,255,255,0.2);
        }

        #qr-reader video {
            border-radius: 14px;
        }

        /* Override html5-qrcode styles */
        #qr-reader__scan_region {
            border-radius: 14px;
            overflow: hidden;
        }

        #qr-reader__dashboard {
            display: none !important;
        }

        .divider {
            border: none;
            border-top: 1px solid rgba(255,255,255,0.1);
            margin: 16px 0;
            position: relative;
        }

        .divider span {
            position: absolute;
            top: -10px;
            left: 50%;
            transform: translateX(-50%);
            background: transparent;
            padding: 0 10px;
            font-size: 12px;
            color: rgba(255,255,255,0.4);
        }

        .token-input {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 12px;
            color: white;
            font-size: 15px;
            text-align: center;
            padding: 12px;
            width: 100%;
            letter-spacing: 1px;
            margin-bottom: 12px;
            outline: none;
            transition: border-color 0.2s;
        }

        .token-input::placeholder {
            color: rgba(255,255,255,0.3);
            letter-spacing: 0;
            font-size: 13px;
        }

        .token-input:focus {
            border-color: rgba(255,255,255,0.5);
            background: rgba(255,255,255,0.15);
        }

        .btn-scan {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            border-radius: 12px;
            color: white;
            font-size: 15px;
            font-weight: 600;
            padding: 12px;
            width: 100%;
            cursor: pointer;
            transition: transform 0.15s, opacity 0.15s;
            margin-bottom: 12px;
        }

        .btn-scan:hover { transform: translateY(-2px); opacity: 0.95; }
        .btn-scan:active { transform: scale(0.98); }

        .success-icon { font-size: 72px; animation: bounceIn 0.6s ease; }

        @keyframes bounceIn {
            0% { transform: scale(0); opacity: 0; }
            60% { transform: scale(1.1); }
            100% { transform: scale(1); opacity: 1; }
        }

        .success-title { font-size: 26px; font-weight: 700; margin: 16px 0 8px; color: #4ade80; }
        .success-service { font-size: 15px; color: rgba(255,255,255,0.7); margin-bottom: 24px; }
        .error-icon { font-size: 72px; }
        .error-title { font-size: 20px; font-weight: 600; color: #f87171; margin: 16px 0 8px; }
        .error-msg { font-size: 13px; color: rgba(255,255,255,0.6); margin-bottom: 24px; }

        .btn-back {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 12px;
            color: white;
            font-size: 14px;
            padding: 10px 24px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background 0.15s;
        }

        .btn-back:hover { background: rgba(255,255,255,0.2); color: white; }

        .footer-links {
            margin-top: 20px;
            font-size: 12px;
            color: rgba(255,255,255,0.3);
        }

        .footer-links a { color: rgba(255,255,255,0.5); text-decoration: none; }
        .footer-links a:hover { color: white; }

        .scanning-indicator {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 13px;
            color: rgba(255,255,255,0.6);
            margin-bottom: 12px;
        }

        .scanning-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #4ade80;
            animation: blink 1s infinite;
        }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.2; }
        }
    </style>
</head>
<body>

<?php if($success): ?>
<!-- Success State -->
<div class="scan-card">
    <div class="success-icon"><?php echo cmcs_icon('check-circle'); ?></div>
    <div class="success-title">You're In!</div>
    <div class="success-service">
        Marked present for<br>
        <strong><?php echo htmlspecialchars($success); ?></strong>
    </div>
    <p style="font-size:13px; color:rgba(255,255,255,0.5); margin-bottom:24px;">
        <?php echo date('l, M d Y · h:i A'); ?>
    </p>
    <a href="member_dashboard.php" class="btn-back">Go to Dashboard →</a>
</div>

<?php elseif($error): ?>
<!-- Error State -->
<div class="scan-card">
    <div class="error-icon"><?php echo cmcs_icon('x-circle'); ?></div>
    <div class="error-title">Could not mark attendance</div>
    <div class="error-msg"><?php echo $error; ?></div>
    <a href="scan.php" class="btn-back">Try Again</a>
</div>

<?php else: ?>
<!-- Scan Form -->
<div class="scan-card">
    <div class="church-icon"><?php echo cmcs_icon('church'); ?></div>
    <h1>Mark Attendance</h1>
    <p class="subtitle">Point your camera at the QR code</p>
    <div class="user-info"><?php echo cmcs_icon('user'); ?> <?php echo htmlspecialchars($_SESSION['name']); ?></div>

    <!-- Camera Scanner -->
    <div class="scanning-indicator">
        <div class="scanning-dot"></div>
        Camera scanning...
    </div>
    <div id="qr-reader"></div>

    <!-- Divider -->
    <div class="divider"><span>or enter manually</span></div>

    <!-- Manual Token Input -->
    <form method="POST" autocomplete="off">
        <input type="text" name="token" class="token-input"
               placeholder="Enter attendance token manually"
               required>
        <button type="submit" name="scan" class="btn-scan">
            <?php echo cmcs_icon('check-circle'); ?> Mark Me Present
        </button>
    </form>

    <div class="footer-links">
        <a href="member_dashboard.php">← Back to Dashboard</a>
        &nbsp;·&nbsp;
        <a href="logout.php">Logout</a>
    </div>
</div>

<script>
function onScanSuccess(decodedText, decodedResult){
    // Extract token from URL if full URL scanned
    let token = decodedText;
    if(decodedText.includes('token=')){
        const urlParams = new URLSearchParams(decodedText.split('?')[1]);
        token = urlParams.get('token');
    }

    // Redirect to scan page with token
    if(token){
        window.location.href = 'scan.php?token=' + encodeURIComponent(token);
    }
}

function onScanFailure(error){
    // Silently ignore scan failures
}

// Start camera scanner
const html5QrCode = new Html5Qrcode("qr-reader");

// Responsive QR box sizing
const qrSize = window.innerWidth > 480 ? 250 : 180;

const config = {
    fps: 10,
    qrbox: { width: qrSize, height: qrSize },
    aspectRatio: 1.0
};

html5QrCode.start(
    { facingMode: "environment" }, // Use back camera
    config,
    onScanSuccess,
    onScanFailure
).catch(err => {
    // Camera not available — hide scanner, show manual only
    document.getElementById('qr-reader').style.display = 'none';
    document.querySelector('.scanning-indicator').innerHTML =
        '<?php echo addslashes(cmcs_icon('scan')); ?> Camera not available - please enter token manually';
});
</script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
