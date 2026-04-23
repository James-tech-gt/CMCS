<?php
require 'auth.php';
if($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'leader'){
    header("Location: member_dashboard.php");
    exit();
}
include 'db.php';
require_once 'db.php';

$members = $conn->query("SELECT * FROM members ORDER BY full_name ASC");

include 'header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <h1 class="display-5 mb-0"><i class="fa-solid fa-users me-2"></i>Members</h1>
                    <p class="lead mb-0">All registered church members.</p>
                </div>
                <div class="export-button-group">
                    <a href="pdf_export.php?action=members" class="btn btn-export" target="_blank">
                        <span class="btn-export-icon"><i class="fa-solid fa-file-pdf"></i></span> Export PDF
                    </a>
                    <?php if($_SESSION['role'] == 'admin'): ?>
                    <a href="add_member.php" class="btn btn-warning" style="font-weight:600;">
                        <i class="fa-solid fa-user-plus me-1"></i>Add Member
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if(isset($_SESSION['flash'])): ?>
<div class="alert alert-success alert-dismissible mb-4" id="flashMsg">
    <i class="fa-solid fa-circle-check me-1"></i><?php echo htmlspecialchars($_SESSION['flash']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<?php if(isset($_SESSION['flash_error'])): ?>
<div class="alert alert-danger alert-dismissible mb-4">
    <i class="fa-solid fa-circle-xmark me-1"></i><?php echo htmlspecialchars($_SESSION['flash_error']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<div class="mb-3">
    <input type="text" id="memberSearch" class="form-control"
           placeholder="Search members by name, department, phone...">
</div>

<div id="notFoundMsg" class="alert alert-warning" style="display:none;">
    No member found matching your search.
    <?php if($_SESSION['role'] == 'admin'): ?>
    <a href="add_member.php" class="alert-link">Add them here <i class="fa-solid fa-arrow-right ms-1"></i></a>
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
                                <i class="fa-solid fa-eye me-1"></i>View
                            </a>

                            <?php if($_SESSION['role'] == 'admin'): ?>
                            <a href="edit_member.php?id=<?php echo $member['id']; ?>"
                               class="btn btn-sm btn-warning"
                               style="font-size:12px;">
                                <i class="fa-solid fa-pen-to-square me-1"></i>Edit
                            </a>

                            <button class="btn btn-sm btn-info text-white"
                                    style="font-size:12px;"
                                    onclick="openReset('<?php echo htmlspecialchars($member['email'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($member['full_name'] ?? '', ENT_QUOTES); ?>')">
                                <i class="fa-solid fa-key me-1"></i>Reset
                            </button>

                            <form method="POST" action="delete_member.php"
                                  onsubmit="return confirm('Delete <?php echo htmlspecialchars($member['full_name'] ?? '', ENT_QUOTES); ?>? This cannot be undone.')">
                                <input type="hidden" name="id" value="<?php echo $member['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger" style="font-size:12px;">
                                    <i class="fa-solid fa-trash me-1"></i>Delete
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

document.getElementById("memberSearch").addEventListener("keyup", function() {
    let filter   = this.value.toLowerCase();
    let rows     = document.querySelectorAll("#membersTable tbody tr");
    let anyVisible = false;

    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        if(text.includes(filter)){
            row.style.display = "";
            anyVisible = true;
        } else {
            row.style.display = "none";
        }
    });

    document.getElementById('notFoundMsg').style.display =
        (!anyVisible && filter.length > 0) ? "block" : "none";
});
</script>

<?php include 'footer.php'; ?>
