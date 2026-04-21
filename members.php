<?php
require 'auth.php';
if($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'leader'){
    header("Location: member_dashboard.php");
    exit();
}
include 'db.php';

// Handle password reset (POST only)
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])){
    $email        = trim($_POST['reset_email'] ?? '');
    $new_password = trim($_POST['new_password'] ?? '');

    if(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)){
        $_SESSION['flash_error'] = "Invalid email for password reset.";
        header("Location: members.php");
        exit();
    }

    if(strlen($new_password) < 8){
        $_SESSION['flash_error'] = "Password must be at least 8 characters.";
        header("Location: members.php");
        exit();
    }

    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt   = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmt->bind_param("ss", $hashed, $email);

    if($stmt->execute()){
        $_SESSION['flash'] = "Password reset successfully for: " . htmlspecialchars($email);
        header("Location: members.php");
        exit();
    } else {
        $_SESSION['flash_error'] = "Password reset failed. Please try again.";
        header("Location: members.php");
        exit();
    }
}

// Pagination and Search logic
$limit = 25;
$page  = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where_clause = "";
$params = [];
$types = "";

if ($search !== '') {
    $where_clause = " WHERE full_name LIKE ? OR phone LIKE ? OR email LIKE ? OR department LIKE ?";
    $search_param = "%$search%";
    $params = [$search_param, $search_param, $search_param, $search_param];
    $types = "ssss";
}

// Get total for pagination
$count_query = "SELECT COUNT(*) as count FROM members" . $where_clause;
$count_stmt = $conn->prepare($count_query);
if ($search !== '') {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_members_count = $count_stmt->get_result()->fetch_assoc()['count'];
$total_pages = ceil($total_members_count / $limit);

// Fetch members for current page
$query = "SELECT * FROM members" . $where_clause . " ORDER BY full_name ASC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);
$limit_offset_types = $types . "ii";
$limit_offset_params = array_merge($params, [$limit, $offset]);
$stmt->bind_param($limit_offset_types, ...$limit_offset_params);
$stmt->execute();
$members = $stmt->get_result();

include 'header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <h1 class="display-5 mb-0 icon-label"><?php echo cmcs_icon('users'); ?><span>Members</span></h1>
                    <p class="lead mb-0">All registered church members.</p>
                </div>
                <div class="export-button-group">
                    <a href="pdf_export.php?action=members" class="btn btn-export" target="_blank">
                        <?php echo cmcs_icon('file-text'); ?> Export PDF
                    </a>
                    <?php if($_SESSION['role'] == 'admin'): ?>
                    <a href="add_member.php" class="btn btn-warning" style="font-weight:600;">
                        <?php echo cmcs_icon('plus-circle'); ?> Add Member
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if(isset($_SESSION['flash'])): ?>
<div class="alert alert-success alert-dismissible mb-4" id="flashMsg">
    <?php echo cmcs_icon('check-circle'); ?> <?php echo htmlspecialchars($_SESSION['flash']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<?php if(isset($_SESSION['flash_error'])): ?>
<div class="alert alert-danger alert-dismissible mb-4">
    <?php echo cmcs_icon('x-circle'); ?> <?php echo htmlspecialchars($_SESSION['flash_error']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<form method="GET" class="mb-4">
    <div class="input-group">
        <input type="text" name="search" class="form-control" 
               placeholder="Search members by name, department, phone..."
               value="<?php echo htmlspecialchars($search); ?>">
        <button class="btn btn-warning" style="font-weight:600;" type="submit">Search</button>
    </div>
</form>

<div id="notFoundMsg" class="alert alert-warning" style="display:none;">
    No member found matching your search.
    <?php if($_SESSION['role'] == 'admin'): ?>
    <a href="add_member.php" class="alert-link">Add them here →</a>
    <?php endif; ?>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-hover" id="membersTable">
        <thead style="background:#1B2A4A;color:#C9A84C;">
            <tr>
                <th>Full Name</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Department</th>
                <th>Date Joined</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if($members && $members->num_rows > 0): ?>
                <?php while($member = $members->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($member['full_name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($member['phone'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($member['email'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($member['department'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($member['date_joined'] ?? 'N/A'); ?></td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            <a href="member_detail.php?id=<?php echo $member['id']; ?>"
                               class="btn btn-sm"
                               style="background:#1B2A4A;color:#fff;font-size:12px;">
                                <?php echo cmcs_icon('eye'); ?> View
                            </a>

                            <?php if($_SESSION['role'] == 'admin'): ?>
                            <a href="edit_member.php?id=<?php echo $member['id']; ?>"
                               class="btn btn-sm btn-warning"
                               style="font-size:12px;">
                                <?php echo cmcs_icon('edit'); ?> Edit
                            </a>

                            <button class="btn btn-sm btn-info text-white"
                                    style="font-size:12px;"
                                    onclick="openReset('<?php echo htmlspecialchars($member['email'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($member['full_name'] ?? '', ENT_QUOTES); ?>')">
                                <?php echo cmcs_icon('key'); ?> Reset
                            </button>

                            <form method="POST" action="delete_member.php"
                                  onsubmit="return confirm('Delete <?php echo htmlspecialchars($member['full_name'] ?? '', ENT_QUOTES); ?>? This cannot be undone.')">
                                <input type="hidden" name="id" value="<?php echo $member['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger" style="font-size:12px;">
                                    <?php echo cmcs_icon('delete'); ?> Delete
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                        No members found.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if($total_pages > 1): ?>
<nav aria-label="Page navigation" class="mt-4">
    <ul class="pagination justify-content-center">
        <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
            <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
        </li>
        <?php for($i = 1; $i <= $total_pages; $i++): ?>
        <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
        </li>
        <?php endfor; ?>
        <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
            <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
        </li>
    </ul>
</nav>
<?php endif; ?>

<div class="modal fade" id="resetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Reset Password for <span id="resetName" class="text-warning"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="reset_email" id="resetEmail">
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" id="newPassword" class="form-control" required minlength="8">
                        <small class="text-muted">Minimum 8 characters.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="reset_password" class="btn btn-warning">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openReset(email, name){
    document.getElementById('resetEmail').value = email;
    document.getElementById('resetName').textContent = name;
    document.getElementById('newPassword').value = '';
    
    // Safety check to ensure bootstrap is loaded
    if(typeof bootstrap !== 'undefined'){
        var myModal = new bootstrap.Modal(document.getElementById('resetModal'));
        myModal.show();
    } else {
        alert("Bootstrap JS not loaded. Check your footer.php");
    }
}
</script>

<?php include 'footer.php'; ?>
