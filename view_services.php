<?php
require 'auth.php';
include 'db.php';

// All roles can view services
$services = $conn->query("
    SELECT * FROM services
    ORDER BY service_date DESC
");

include 'header.php';
?>

<!-- Page Title -->
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 bg-light rounded shadow-sm">
            <h1 class="display-5 text-primary mb-0 icon-label"><?php echo cmcs_icon('church'); ?><span>Church Services</span></h1>
            <p class="lead mb-0">All scheduled church services.</p>
        </div>
    </div>
</div>

<!-- Upcoming Services -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <h5 class="mb-3 icon-label"><?php echo cmcs_icon('calendar'); ?><span>Upcoming Services</span></h5>
        <?php
        $upcoming = $conn->query("
            SELECT * FROM services
            WHERE service_date >= CURDATE()
            ORDER BY service_date ASC
        ");
        if($upcoming->num_rows > 0):
        ?>
        <div class="row g-3">
            <?php while($s = $upcoming->fetch_assoc()): ?>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <div class="text-center" style="min-width:45px;">
                                <div style="font-size:11px;color:#6c757d;">
                                    <?php echo date('M', strtotime($s['service_date'])); ?>
                                </div>
                                <div style="font-size:24px;font-weight:700;
                                            color:#0d6efd;line-height:1;">
                                    <?php echo date('d', strtotime($s['service_date'])); ?>
                                </div>
                            </div>
                            <div>
                                <div style="font-size:15px;font-weight:500;">
                                    <?php echo htmlspecialchars($s['service_name']); ?>
                                </div>
                                <?php
                                if($s['service_type'] == 'Sunday')
                                    echo '<span class="badge bg-success">' . cmcs_icon('sunrise') . ' Sunday</span>';
                                elseif($s['service_type'] == 'Midweek')
                                    echo '<span class="badge bg-warning text-dark">' . cmcs_icon('book-open') . ' Midweek</span>';
                                elseif($s['service_type'] == 'Special')
                                    echo '<span class="badge bg-danger">' . cmcs_icon('sparkles') . ' Special</span>';
                                ?>
                            </div>
                        </div>
                        <div style="font-size:13px;color:#6c757d;">
                            <?php if(!empty($s['service_time'])): ?>
                            <?php echo cmcs_icon('clock'); ?> <?php echo date('h:i A', strtotime($s['service_time'])); ?><br>
                            <?php endif; ?>
                            <?php if(!empty($s['location'])): ?>
                            <?php echo cmcs_icon('map-pin'); ?> <?php echo htmlspecialchars($s['location']); ?><br>
                            <?php endif; ?>
                            <?php if(!empty($s['description'])): ?>
                            <?php echo cmcs_icon('file-text'); ?> <?php echo htmlspecialchars($s['description']); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <p class="text-muted">No upcoming services scheduled.</p>
        <?php endif; ?>
    </div>
</div>

<!-- All Past Services -->
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <h5 class="mb-3 icon-label"><?php echo cmcs_icon('attendance'); ?><span>Past Services</span></h5>
        <?php
        $past = $conn->query("
            SELECT * FROM services
            WHERE service_date < CURDATE()
            ORDER BY service_date DESC
            LIMIT 10
        ");
        if($past->num_rows > 0):
        ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Service</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Location</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($p = $past->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['service_name']); ?></td>
                        <td>
                            <?php
                            if($p['service_type'] == 'Sunday')
                                echo '<span class="badge bg-success">Sunday</span>';
                            elseif($p['service_type'] == 'Midweek')
                                echo '<span class="badge bg-warning text-dark">Midweek</span>';
                            else
                                echo '<span class="badge bg-danger">Special</span>';
                            ?>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($p['service_date'])); ?></td>
                        <td>
                            <?php echo !empty($p['service_time'])
                                ? date('h:i A', strtotime($p['service_time'])) : '—'; ?>
                        </td>
                        <td><?php echo htmlspecialchars($p['location'] ?? '—'); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-muted">No past services yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>
