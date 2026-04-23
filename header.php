<?php
require_once 'db.php';

$upcoming_count  = 0;
$upcoming_notif  = null;
$ann_count       = 0;
$show_ann_badge  = false;
$ann_preview     = null;

if(isset($_SESSION['user_id'])){
    $upcoming_count = $conn->query("
        SELECT COUNT(*) as count FROM services
        WHERE service_date >= CURDATE()
        AND service_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ")->fetch_assoc()['count'];

    $upcoming_notif = $conn->query("
        SELECT * FROM services
        WHERE service_date >= CURDATE()
        AND service_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        ORDER BY service_date ASC
        LIMIT 3
    ");

    $ann_count = $conn->query("
        SELECT COUNT(*) as count FROM announcements
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        AND created_at > FROM_UNIXTIME(" . (isset($_SESSION['ann_last_viewed']) ? $_SESSION['ann_last_viewed'] : "0") . ")
    ")->fetch_assoc()['count'];

    $ann_preview = $conn->query("
        SELECT a.*, u.username as full_name
        FROM announcements a
        JOIN users u ON a.posted_by = u.id
        WHERE a.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        AND a.created_at > FROM_UNIXTIME(" . (isset($_SESSION['ann_last_viewed']) ? $_SESSION['ann_last_viewed'] : "0") . ")
        ORDER BY a.created_at DESC
        LIMIT 2 
    ");

    $current_page = basename($_SERVER['PHP_SELF']);
    if($current_page === 'announcements.php'){
        $_SESSION['ann_seen'] = true;
    }

    $show_ann_badge = $ann_count > 0 && !isset($_SESSION['ann_seen']);
}

$total_badge = $upcoming_count + ($show_ann_badge ? $ann_count : 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Church Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
    /* ── TOP BAR ── */
    .top-bar {
        position: fixed;
        top: 0; left: 0; right: 0;
        height: 56px;
        background: linear-gradient(135deg, #1B2A4A 0%, #243860 100%);
        border-bottom: 3px solid #C9A84C;
        color: white;
        z-index: 1040;
        display: flex;
        align-items: center;
        padding: 0 1rem;
        gap: 10px;
    }

    /* Hamburger Menu Button */
    .hamburger-btn {
        display: none;
        background: none;
        border: none;
        color: #C9A84C;
        font-size: 24px;
        cursor: pointer;
        padding: 8px 12px;
        min-width: 44px;
        min-height: 44px;
        border-radius: 6px;
        transition: background-color 0.2s ease;
    }

    .hamburger-btn:hover {
        background-color: rgba(201, 168, 76, 0.15);
    }

    .top-bar h5 {
        color: #C9A84C;
        font-weight: 700;
        letter-spacing: 0.5px;
        margin: 0;
        white-space: nowrap;
    }

    /* ── SIDEBAR ── */
    .sidebar {
        width: 220px;
        background: linear-gradient(180deg, #1B2A4A 0%, #243860 100%);
        color: white;
        height: 100vh;
        position: fixed;
        top: 56px;
        left: 0;
        overflow-y: auto;
        overflow-x: hidden;
        z-index: 1030;
        transition: transform 0.3s ease;
        border-right: 1px solid rgba(201,168,76,0.2);
    }
    .sidebar .nav-link {
        color: rgba(255,255,255,.75);
        padding: 0.75rem 1rem;
        white-space: nowrap;
        font-size: 14px;
        min-height: 44px;
        display: flex;
        align-items: center;
    }
    .sidebar .nav-link:hover {
        color: #C9A84C;
        background-color: rgba(255,255,255,.08);
    }
    .sidebar .nav-link.active {
        color: #C9A84C !important;
        background-color: rgba(201,168,76,0.12);
        border-left: 3px solid #C9A84C;
        padding-left: calc(1rem - 3px);
        font-weight: 600;
    }
    .sidebar h4 {
        color: #C9A84C;
        font-weight: 700;
        letter-spacing: 1px;
    }
    .sidebar::-webkit-scrollbar { width: 4px; }
    .sidebar::-webkit-scrollbar-track { background: #1B2A4A; }
    .sidebar::-webkit-scrollbar-thumb { background: #C9A84C; border-radius: 4px; }

    /* ── MAIN CONTENT ── */
    .main-content {
        flex-grow: 1;
        padding: 20px;
        background: #F5F7FA;
        min-height: 100vh;
        margin-left: 220px;
        margin-top: 56px;
        transition: margin-left 0.3s ease;
    }

    /* ── OVERLAY (mobile only) ── */
    .sidebar-overlay {
        display: none;
        position: fixed;
        inset: 0;
        top: 56px;
        background: rgba(0,0,0,0.55);
        z-index: 1025;
        cursor: pointer;
    }
    .sidebar-overlay.active { display: block; }

    /* ── NOTIFICATION DROPDOWN ── */
    .notif-dropdown {
        min-width: 300px;
        border-radius: 12px;
        overflow: hidden;
        border: none;
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    }

    /* ================================================================
       DESKTOP: sidebar visible by default
    ================================================================ */
    @media (min-width: 769px) {
        .hamburger-btn { display: inline-flex !important; }
        .sidebar-overlay { display: none !important; }
        
        /* Desktop: hide sidebar off-screen */
        .sidebar.sidebar-hidden {
            transform: translateX(-100%);
        }
        
        /* Desktop: adjust main content when sidebar is hidden */
        .main-content.sidebar-hidden {
            margin-left: 0;
        }
    }

    /* ================================================================
       MOBILE: sidebar hidden by default, slides in on demand
    ================================================================ */
    @media (max-width: 768px) {
        .hamburger-btn { display: inline-flex !important; }

        /* Hide sidebar off-screen by default */
        .sidebar {
            transform: translateX(-100%);
            width: 260px;
            top: 56px;
            height: calc(100vh - 56px);
            box-shadow: 4px 0 24px rgba(0,0,0,0.35);
        }

        /* Slide in when active */
        .sidebar.mobile-open {
            transform: translateX(0);
        }

        /* Main content always full width on mobile */
        .main-content {
            margin-left: 0 !important;
            padding: 10px;
        }

        /* Hide username text — too cramped */
        .top-bar .user-label { display: none; }

        /* Compact top-bar buttons */
        .top-bar .btn-outline-light {
            padding: 4px 8px;
            font-size: 11px;
        }

        /* Stack ALL multi-column rows on mobile */
        .row > [class*="col-md-"],
        .row > [class*="col-lg-"],
        .row > [class*="col-sm-"] {
            flex: 0 0 100% !important;
            max-width: 100% !important;
            margin-bottom: 8px !important;
        }

        /* Reduce grid gaps on mobile */
        .g-3 { gap: 0.75rem !important; }
        .g-4 { gap: 0.75rem !important; }
        .gap-2 { gap: 0.5rem !important; }
        .gap-3 { gap: 0.5rem !important; }

        /* Responsive card padding */
        .card { margin-bottom: 8px; }
        .card-body { padding: 12px !important; }
        .p-4 { padding: 1rem !important; }
        .p-3 { padding: 0.75rem !important; }

        /* Shrink dashboard heading */
        .display-5 { font-size: 1.25rem !important; line-height: 1.3; }
        h1.display-5 { margin-bottom: 0.5rem !important; }

        /* Shrink stat card fonts */
        .card h3 { font-size: 20px !important; }
        .card h6 { font-size: 11px !important; }
        .card h5 { font-size: 13px !important; }

        /* Reduce icon size */
        .card > div[style*="font-size: 2rem"] { font-size: 1.5rem !important; }

        /* Notification dropdown fits screen */
        .notif-dropdown {
            min-width: calc(100vw - 40px) !important;
            max-width: calc(100vw - 40px) !important;
            left: 20px !important;
            right: 20px !important;
        }

        /* Tables scroll horizontally instead of overflowing */
        .table-responsive { overflow-x: auto; }
        .table { font-size: 12px; }
        .table th, .table td { padding: 8px 6px !important; }

        /* Cards don't hover-lift on touch (prevents sticky state) */
        .card:hover {
            transform: none !important;
            box-shadow: 0 2px 8px rgba(27,42,74,0.08) !important;
        }

        /* Page banners stack content */
        .p-4.bg-light.rounded.shadow-sm {
            flex-direction: column !important;
            gap: 12px;
            padding: 1rem !important;
        }
        .p-4.bg-light.rounded.shadow-sm .btn {
            width: 100%;
        }

        /* Better button sizing on mobile */

        /* Responsive heading padding/margin */
        h1, h2, h3, h4, h5, h6 {
            margin-bottom: 0.5rem !important;
        }

        /* Make small text readable */
        small { font-size: 11px !important; }
        .form-text { font-size: 11px !important; }

        /* Responsive list/spacing */
        .mb-3 { margin-bottom: 0.75rem !important; }
        .mb-4 { margin-bottom: 1rem !important; }
        .ms-auto { margin-right: 0.5rem !important; }
    }

    @media (max-width: 480px) {
        .top-bar h5 { 
            font-size: 12px !important; 
        }
        
        .top-bar {
            padding: 0 0.5rem;
        }

        .main-content { 
            padding: 6px !important; 
        }

        .card-body { 
            padding: 10px !important; 
        }

        .card h3 { 
            font-size: 18px !important; 
        }

        .display-5 { 
            font-size: 1rem !important;
            font-weight: 600 !important;
        }

        .table { 
            font-size: 11px; 
            margin-bottom: 0 !important;
        }

        .table th, .table td { 
            padding: 6px 4px !important; 
        }

        .badge { 
            font-size: 10px !important; 
            padding: 2px 6px !important;
        }

        p, .lead { 
            font-size: 13px !important; 
        }

        h5 { 
            font-size: 13px !important; 
        }

        /* Stack dropdown inline on very small screens */
        .dropdown {
            display: inline-flex;
            align-items: center;
            flex: 1;
        }

        /* Better form sizing */
        .form-control, .form-select {
            font-size: 14px !important;
            padding: 8px 10px !important;
        }

        /* Responsive d-flex items */
        .d-flex {
            flex-wrap: wrap;
        }

        .gap-2 { gap: 0.35rem !important; }
    }

    @media (max-width: 360px) {
        .top-bar h5 { 
            font-size: 11px !important; 
        }

        .main-content { 
            padding: 4px !important; 
        }

        .card { 
            margin-bottom: 6px; 
            border-radius: 8px !important;
        }

        .display-5 { 
            font-size: 0.9rem !important; 
        }

        small { 
            font-size: 10px !important; 
        }
    }
    </style>
</head>
<body>

<!-- Dark overlay behind sidebar on mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Top Bar -->
<div class="top-bar">
    <button class="hamburger-btn"
            aria-label="Toggle navigation menu"
            type="button"
            id="sidebarToggleBtn"
            onclick="toggleSidebar()"><i class="fa-solid fa-bars"></i></button>
    <h5 class="mb-0"><i class="fa-solid fa-church me-1"></i>CMCS</h5>

    <?php if(isset($_SESSION['user_id'])): ?>
    <div class="ms-auto d-flex align-items-center gap-2" style="min-width:0;">
        <span class="user-label" style="color:rgba(255,255,255,0.7);font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:140px;">
            <i class="fa-solid fa-user me-1"></i><?php echo htmlspecialchars($_SESSION['username'] ?? $_SESSION['name'] ?? 'Member'); ?>
        </span>

        <!-- Bell -->
        <div class="dropdown flex-shrink-0">
            <button class="btn btn-sm btn-outline-light position-relative"
                    aria-label="View notifications"
                    id="notificationBell"
                    data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-solid fa-bell"></i>
                <?php if($total_badge > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notifBadge" style="font-size:10px;">
                    <?php echo $total_badge; ?>
                </span>
                <?php endif; ?>
            </button>
            <div class="dropdown-menu dropdown-menu-end notif-dropdown">
                <div class="p-3" style="background:#1B2A4A;color:#C9A84C;">
                    <strong style="font-size:13px;"><i class="fa-solid fa-church me-1"></i>Upcoming Services</strong>
                </div>
                <?php if($upcoming_notif && $upcoming_notif->num_rows > 0): ?>
                    <?php while($un = $upcoming_notif->fetch_assoc()): ?>
                    <div class="p-3 border-bottom" style="font-size:13px;">
                        <div class="fw-bold"><?php echo htmlspecialchars($un['service_name']); ?></div>
                        <div class="text-muted" style="font-size:12px;">
                            <i class="fa-regular fa-calendar me-1"></i><?php echo date('D, M d Y', strtotime($un['service_date'])); ?>
                            <?php if(!empty($un['service_time'])): ?> · <i class="fa-regular fa-clock me-1"></i><?php echo date('h:i A', strtotime($un['service_time'])); ?><?php endif; ?>
                            <?php if(!empty($un['location'])): ?><br><i class="fa-solid fa-location-dot me-1"></i><?php echo htmlspecialchars($un['location']); ?><?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                <div class="p-3 text-muted" style="font-size:13px;">No upcoming services in the next 7 days.</div>
                <?php endif; ?>
                <div class="p-2 text-center" style="background:#f8f9fa;">
                    <a href="view_services.php" style="font-size:12px;color:#1B2A4A;">View all services <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </div>

                <?php if($show_ann_badge && $ann_preview && $ann_preview->num_rows > 0): ?>
                <div class="p-3" style="background:#1B2A4A;color:#C9A84C;">
                    <strong style="font-size:13px;"><i class="fa-solid fa-bullhorn me-1"></i>New Announcements</strong>
                </div>
                <?php while($ap = $ann_preview->fetch_assoc()): ?>
                <div class="p-3 border-bottom" style="font-size:13px;">
                    <div class="fw-bold"><?php echo htmlspecialchars($ap['title']); ?></div>
                    <div class="text-muted" style="font-size:12px;">
                        <i class="fa-regular fa-calendar me-1"></i><?php echo date('D, M d Y', strtotime($ap['created_at'])); ?>
                    </div>
                </div>
                <?php endwhile; ?>
                <div class="p-2 text-center" style="background:#f8f9fa;">
                    <a href="announcements.php" style="font-size:12px;color:#1B2A4A;">View all announcements <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <a href="profile.php" class="btn btn-sm btn-outline-light flex-shrink-0"><i class="fa-solid fa-user me-1"></i><span class="d-none d-sm-inline">Profile</span></a>
        <a href="logout.php" class="btn btn-sm btn-outline-light flex-shrink-0">
            <span class="d-none d-sm-inline">Logout</span>
            <span class="d-sm-none"><i class="fa-solid fa-right-from-bracket"></i></span>
        </a>
    </div>
    <?php endif; ?>
</div>

<div class="d-flex">

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="p-3">
        <h4 class="text-center mb-3">CMCS</h4>
        <ul class="nav flex-column">

        <?php
        $current = basename($_SERVER['PHP_SELF']);
        $role    = $_SESSION['role'] ?? '';

        $dashboard_page = 'member_dashboard.php';
        if($role == 'admin')         $dashboard_page = 'admin_dashboard.php';
        elseif($role == 'treasurer') $dashboard_page = 'treasurer_dashboard.php';
        elseif($role == 'leader')    $dashboard_page = 'leader_dashboard.php';

        $all_dashboards = ['admin_dashboard.php','treasurer_dashboard.php','leader_dashboard.php','member_dashboard.php'];
        ?>

        <li class="nav-item">
            <a class="nav-link <?php echo in_array($current,$all_dashboards)?'active':''; ?>"
               href="<?php echo $dashboard_page; ?>"> Dashboard</a>
        </li>

        <?php if($role == 'admin'): ?>
        <li class="nav-item"><a class="nav-link <?php echo $current=='members.php'?'active':''; ?>" href="members.php"> Members</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='services.php'?'active':''; ?>" href="services.php"> Services</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='scan.php'?'active':''; ?>" href="scan.php"> Scan Attendance</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='attendance.php'?'active':''; ?>" href="attendance.php"> Attendance</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='attendance_report.php'?'active':''; ?>" href="attendance_report.php"> Attendance Report</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='generate_qr.php'?'active':''; ?>" href="generate_qr.php">Generate QR</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='tithes.php'?'active':''; ?>" href="tithes.php">Tithes</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='tithe_report.php'?'active':''; ?>" href="tithe_report.php"> Tithe Report</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='service_finance.php'?'active':''; ?>" href="service_finance.php"> Service Finance</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='service_finance_report.php'?'active':''; ?>" href="service_finance_report.php"> Finance Report</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='fundraising.php'?'active':''; ?>" href="fundraising.php"> Fundraising</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='fundraising_report.php'?'active':''; ?>" href="fundraising_report.php"> Fundraising Report</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='announcements.php'?'active':''; ?>" href="announcements.php">Announcements</a></li>
        <?php endif; ?>

        <?php if($role == 'treasurer'): ?>
        <li class="nav-item"><a class="nav-link <?php echo $current=='scan.php'?'active':''; ?>" href="scan.php">Scan Attendance</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='service_finance.php'?'active':''; ?>" href="service_finance.php">Service Finance</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='service_finance_report.php'?'active':''; ?>" href="service_finance_report.php">Finance Report</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='fundraising.php'?'active':''; ?>" href="fundraising.php"> Fundraising</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='fundraising_report.php'?'active':''; ?>" href="fundraising_report.php">Fundraising Report</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='tithes.php'?'active':''; ?>" href="tithes.php">Tithes</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='tithe_report.php'?'active':''; ?>" href="tithe_report.php">Tithe Report</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='view_services.php'?'active':''; ?>" href="view_services.php">Services</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='announcements.php'?'active':''; ?>" href="announcements.php"> Announcements</a></li>
        <?php endif; ?>

        <?php if($role == 'leader'): ?>
        <li class="nav-item"><a class="nav-link <?php echo $current=='scan.php'?'active':''; ?>" href="scan.php">Scan Attendance</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='members.php'?'active':''; ?>" href="members.php">Members</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='services.php'?'active':''; ?>" href="services.php">Services</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='attendance.php'?'active':''; ?>" href="attendance.php">Attendance</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='attendance_report.php'?'active':''; ?>" href="attendance_report.php">Attendance Report</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='generate_qr.php'?'active':''; ?>" href="generate_qr.php">Generate QR</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='tithe_report.php'?'active':''; ?>" href="tithe_report.php">Tithe Report</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='fundraising.php'?'active':''; ?>" href="fundraising.php"> Church Giving</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='announcements.php'?'active':''; ?>" href="announcements.php">Announcements</a></li>
        <?php endif; ?>

        <?php if($role == 'member'): ?>
        <li class="nav-item"><a class="nav-link <?php echo $current=='scan.php'?'active':''; ?>" href="scan.php"> Scan Attendance</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='view_services.php'?'active':''; ?>" href="view_services.php"> Services</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $current=='announcements.php'?'active':''; ?>" href="announcements.php">Announcements</a></li>
        <?php endif; ?>

        </ul>
    </div>
</div>

<!-- Main content -->
<div class="main-content" id="mainContent">

<script>
// ── Bootstrap JS (must load before dropdown works) ──
document.addEventListener('DOMContentLoaded', function() {
    // Bootstrap bundle loads after this — safe to init dropdowns

    // ── Close sidebar when overlay is tapped ──
    const overlay = document.getElementById('sidebarOverlay');
    if (overlay) {
        overlay.addEventListener('click', function() {
            document.getElementById('sidebar').classList.remove('mobile-open');
            this.classList.remove('active');
        });
    }

    // ── Close sidebar when a nav link is tapped on mobile ──
    document.querySelectorAll('.sidebar .nav-link').forEach(function(link) {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                document.getElementById('sidebar').classList.remove('mobile-open');
                document.getElementById('sidebarOverlay').classList.remove('active');
            }
        });
    });
});

// ── Sidebar toggle ──
function toggleSidebar() {
    const sidebar  = document.getElementById('sidebar');
    const main     = document.getElementById('mainContent');
    const overlay  = document.getElementById('sidebarOverlay');
    const isMobile = window.innerWidth <= 768;

    if (isMobile) {
        // Mobile: slide in/out as overlay
        const isOpen = sidebar.classList.contains('mobile-open');
        if (isOpen) {
            sidebar.classList.remove('mobile-open');
            overlay.classList.remove('active');
        } else {
            sidebar.classList.add('mobile-open');
            overlay.classList.add('active');
        }
    } else {
        // Desktop: push content left/right
        sidebar.classList.toggle('sidebar-hidden');
        main.classList.toggle('sidebar-hidden');
    }
}

// ── On resize: clean up classes so desktop/mobile don't conflict ──
window.addEventListener('resize', function() {
    const sidebar = document.getElementById('sidebar');
    const main    = document.getElementById('mainContent');
    const overlay = document.getElementById('sidebarOverlay');
    if (window.innerWidth > 768) {
        sidebar.classList.remove('mobile-open');
        overlay.classList.remove('active');
    } else {
        sidebar.classList.remove('sidebar-hidden');
        main.classList.remove('sidebar-hidden');
    }
});

// ── Notification bell: Mark announcements as seen when dropdown opens ──
const notificationBell = document.getElementById('notificationBell');
if (notificationBell) {
    notificationBell.addEventListener('show.bs.dropdown', function() {
        // Call mark_ann_seen.php to mark announcements as seen
        fetch('mark_ann_seen.php', {
            method: 'GET',
            credentials: 'same-origin'
        })
        .then(response => response.text())
        .then(data => {
            // Hide the badge number after marking as seen
            const badge = document.getElementById('notifBadge');
            if (badge) {
                badge.style.display = 'none';
            }
        })
        .catch(error => console.log('Notification update:', error));
    });
}
</script>
