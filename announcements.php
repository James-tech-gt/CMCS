<?php
require 'auth.php';
include 'db.php';

$role       = $_SESSION['role'];
$user_id    = $_SESSION['user_id'];
$can_manage = in_array($role, ['admin', 'leader']);

// Mark announcements as seen
$_SESSION['ann_seen'] = true;
$_SESSION['ann_last_viewed'] = time();

// Handle Create
if($can_manage && isset($_POST['action']) && $_POST['action'] === 'create') {
    $title = trim(substr($_POST['title'] ?? '', 0, 255));
    $body  = trim($_POST['body'] ?? '');
    if($title && $body) {
        $stmt = $conn->prepare("INSERT INTO announcements (title, body, posted_by) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $title, $body, $user_id);
        $stmt->execute();
    }
    header("Location: announcements.php");
    exit();
}

// Handle Edit
if($can_manage && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id    = (int)($_POST['id'] ?? 0);
    $title = trim(substr($_POST['title'] ?? '', 0, 255));
    $body  = trim($_POST['body'] ?? '');
    if($id && $title && $body) {
        $stmt = $conn->prepare("UPDATE announcements SET title=?, body=? WHERE id=?");
        $stmt->bind_param("ssi", $title, $body, $id);
        $stmt->execute();
    }
    header("Location: announcements.php");
    exit();
}

// Handle Delete
if($can_manage && isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if($id > 0) {
        $stmt = $conn->prepare("DELETE FROM announcements WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
    header("Location: announcements.php");
    exit();
}

// Fetch all announcements
$announcements = $conn->query("
    SELECT a.*, u.username as full_name
    FROM announcements a
    JOIN users u ON a.posted_by = u.id
    ORDER BY a.created_at DESC
");

// Fetch single for edit
$edit_item = null;
if($can_manage && isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM announcements WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_item = $stmt->get_result()->fetch_assoc();
}

include 'header.php';
?>

<!-- Page Header -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm d-flex justify-content-between align-items-center">
            <div>
                <h1 class="display-5 mb-1 icon-label"><?php echo cmcs_icon('announcement'); ?><span>Announcements</span></h1>
                <p class="lead mb-0">Church-wide notices and updates.</p>
            </div>
            <?php if($can_manage): ?>
            <button class="btn btn-warning" style="font-weight:600;"
                    data-bs-toggle="modal" data-bs-target="#createModal">
                <?php echo cmcs_icon('plus-circle'); ?> New Announcement
            </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Announcements List -->
<?php if($announcements->num_rows > 0): ?>
    <?php while($ann = $announcements->fetch_assoc()): ?>
    <div class="card shadow-sm border-0 mb-3" style="border-radius:14px;">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h5 class="fw-bold mb-1" style="color:#1B2A4A;">
                        <?php echo htmlspecialchars($ann['title']); ?>
                    </h5>
                    <p class="text-muted mb-2" style="font-size:13px;">
                        <?php echo cmcs_icon('calendar'); ?> <?php echo date('F d, Y · h:i A', strtotime($ann['created_at'])); ?>
                        &nbsp;·&nbsp;
                        <?php echo cmcs_icon('user'); ?> <?php echo htmlspecialchars($ann['full_name']); ?>
                    </p>
                    <p class="mb-0" style="color:#4A5568;">
                        <?php echo nl2br(htmlspecialchars($ann['body'])); ?>
                    </p>
                </div>
                <?php if($can_manage): ?>
                <div class="d-flex gap-2 ms-3">
                    <a href="announcements.php?edit=<?php echo $ann['id']; ?>"
                       class="btn btn-outline-secondary btn-sm"><?php echo cmcs_icon('edit'); ?> Edit</a>
                    <a href="announcements.php?delete=<?php echo $ann['id']; ?>"
                       class="btn btn-outline-danger btn-sm"
                       onclick="return confirm('Delete this announcement?')"><?php echo cmcs_icon('delete'); ?> Delete</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
<?php else: ?>
<div class="card shadow-sm border-0" style="border-radius:14px;">
    <div class="card-body p-4 text-center text-muted">
        No announcements yet.
    </div>
</div>
<?php endif; ?>

<!-- Create Modal -->
<?php if($can_manage): ?>
<div class="modal fade" id="createModal" tabindex="-1">
    <div class="modal-dialog">
            <div class="modal-content" style="border-radius:14px;border-top:4px solid #C9A84C;">
            <div class="modal-header" style="background:#1B2A4A;">
                <h5 class="modal-title icon-label" style="color:#C9A84C;"><?php echo cmcs_icon('announcement'); ?><span>New Announcement</span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="announcements.php">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Title</label>
                        <input type="text" name="title" class="form-control"
                               maxlength="255" required
                               placeholder="e.g. Sunday Service Reminder">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Message</label>
                        <textarea name="body" class="form-control" rows="4"
                                  required placeholder="Write your announcement here..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning"
                            style="font-weight:600;">Post Announcement</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<?php if($edit_item): ?>
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
            <div class="modal-content" style="border-radius:14px;border-top:4px solid #C9A84C;">
            <div class="modal-header" style="background:#1B2A4A;">
                <h5 class="modal-title icon-label" style="color:#C9A84C;"><?php echo cmcs_icon('edit'); ?><span>Edit Announcement</span></h5>
                <button type="button" class="btn-close btn-close-white"
                        data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="announcements.php">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Title</label>
                        <input type="text" name="title" class="form-control"
                               maxlength="255" required
                               value="<?php echo htmlspecialchars($edit_item['title']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Message</label>
                        <textarea name="body" class="form-control"
                                  rows="4" required><?php echo htmlspecialchars($edit_item['body']); ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="announcements.php" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-warning"
                            style="font-weight:600;">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    new bootstrap.Modal(document.getElementById('editModal')).show();
});
</script>
<?php endif; ?>
<?php endif; ?>

<?php include 'footer.php'; ?>
