<?php
require_once '../../config/config.php';
require_once '../../utils/helpers.php';
require_once '../../includes/session.php';
require_once '../../classes/Exam.php';
require_once '../../classes/SeatingAllocator.php';
require_once '../../classes/SeatAllocationEngine.php';
require_once '../../classes/Database.php';

// Admin or Exam_Cell only
checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

$examModel = new Exam();
$seatingAllocator = new SeatingAllocator();
$seatAllocationEngine = new SeatAllocationEngine();
$db = new Database();

// Get all exams
$exams = $examModel->getAll();

// Get allocation status and capacity summary for each exam
$examStatus  = [];
$examSummary = [];
foreach ($exams as $exam) {
    $eid = $exam['exam_id'];
    $allocation = $seatingAllocator->getAllocation($eid);
    $examStatus[$eid] = count($allocation);

    // Capacity summary: total capacity of configured rooms vs allocated
    $summary = $db->fetchOne(
        "SELECT COALESCE(SUM(r.capacity), 0) AS total_capacity,
                COUNT(DISTINCT sa.allocation_id) AS total_allocated
         FROM rooms r
         LEFT JOIN seating_allocation sa ON sa.room_id = r.room_id AND sa.exam_id = ?
         WHERE r.layout_configured = 1",
        [$eid]
    );
    $examSummary[$eid] = [
        'capacity'  => (int)($summary['total_capacity'] ?? 0),
        'allocated' => (int)($summary['total_allocated'] ?? 0),
    ];

    // Detect legacy allocations (NULL seat_position_id)
    $examSummary[$eid]['has_legacy']    = $seatAllocationEngine->hasLegacyAllocations($eid);
    $examSummary[$eid]['legacy_rooms']  = $examSummary[$eid]['has_legacy']
        ? $seatAllocationEngine->getLegacyAllocationRooms($eid)
        : [];
}

$pageTitle = 'Seating Allocation';
include '../../includes/header.php';
include '../../includes/navbar.php';
?>

<div class="dashboard-layout">
<?php include '../../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1>Seating Allocation Dashboard</h1>
            <div class="breadcrumb">
                <a href="../../admin/index.php">Dashboard</a> / 
                <span>Seating Allocation</span>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                echo $_SESSION['success']; 
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php 
                echo $_SESSION['error']; 
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3>Exam Seating Management</h3>
            </div>
            <div class="card-body">
                <?php if (empty($exams)): ?>
                    <div class="alert alert-info">
                        No exams found. Please create an exam first.
                    </div>
                    <a href="../exams/add-exam.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Create Exam
                    </a>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Exam ID</th>
                                    <th>Exam Name</th>
                                    <th>Date</th>
                                    <th>Session</th>
                                    <th>Branch</th>
                                    <th>Semester</th>
                                    <th>Status</th>
                                    <th>Capacity</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($exams as $exam): ?>
                                    <?php
                                        $eid       = $exam['exam_id'];
                                        $allocated = $examStatus[$eid];
                                        $capacity  = $examSummary[$eid]['capacity'];
                                        $pct       = $capacity > 0 ? round(($allocated / $capacity) * 100) : 0;
                                        $barClass  = $pct >= 90 ? 'bg-danger' : ($pct >= 70 ? 'bg-warning' : 'bg-success');
                                        $hasLegacy = $examSummary[$eid]['has_legacy'];
                                        $legacyRooms = $examSummary[$eid]['legacy_rooms'];
                                    ?>
                                    <tr>
                                        <td>#<?php echo $eid; ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($exam['exam_name']); ?>
                                            <?php if ($hasLegacy): ?>
                                                <br>
                                                <div class="alert alert-warning" style="margin:6px 0 0;padding:8px 12px;font-size:0.85rem;">
                                                    <strong><i class="fas fa-exclamation-triangle"></i> Room-level only allocations detected.</strong>
                                                    Some students have room-level only allocations. Configure room layouts to enable seat-level allocation.
                                                    <ul style="margin:6px 0 0;padding-left:18px;">
                                                        <?php foreach ($legacyRooms as $lr): ?>
                                                            <li>
                                                                Room <?php echo htmlspecialchars($lr['room_no']); ?>
                                                                <?php if (!empty($lr['building'])): ?>
                                                                    (<?php echo htmlspecialchars($lr['building']); ?>)
                                                                <?php endif; ?>
                                                                <?php if (empty($lr['layout_configured'])): ?>
                                                                    &mdash;
                                                                    <a href="configure-layout.php?room_id=<?php echo (int)$lr['room_id']; ?>">
                                                                        Configure layout
                                                                    </a>
                                                                <?php else: ?>
                                                                    <span class="badge badge-info">Layout configured</span>
                                                                <?php endif; ?>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo formatDate($exam['date']); ?></td>
                                        <td><?php echo $exam['session']; ?></td>
                                        <td><?php echo $exam['branch']; ?></td>
                                        <td><?php echo $exam['semester']; ?></td>
                                        <td>
                                            <?php if ($allocated > 0): ?>
                                                <span class="badge badge-success">
                                                    Allocated (<?php echo $allocated; ?> students)
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Not Allocated</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="min-width:140px;">
                                            <?php if ($capacity > 0): ?>
                                                <div style="font-size:0.8rem;margin-bottom:3px;">
                                                    <?php echo $allocated; ?> / <?php echo $capacity; ?>
                                                    <span style="color:#888;">(<?php echo $pct; ?>%)</span>
                                                </div>
                                                <div style="background:#e9ecef;border-radius:4px;height:8px;overflow:hidden;">
                                                    <div class="<?php echo $barClass; ?>"
                                                         style="width:<?php echo $pct; ?>%;height:100%;transition:width .3s;"></div>
                                                </div>
                                            <?php else: ?>
                                                <span style="color:#aaa;font-size:0.8rem;">No rooms configured</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($allocated > 0): ?>
                                                <a href="view-seating.php?exam_id=<?php echo $eid; ?>" 
                                                   class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                                <a href="edit-seating.php?exam_id=<?php echo $eid; ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <a href="print-seating.php?exam_id=<?php echo $eid; ?>" 
                                                   class="btn btn-sm btn-secondary" target="_blank">
                                                    <i class="fas fa-print"></i> Print
                                                </a>
                                            <?php else: ?>
                                                <a href="generate-seating.php?exam_id=<?php echo $eid; ?>" 
                                                   class="btn btn-sm btn-success">
                                                    <i class="fas fa-cogs"></i> Generate
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div><!-- /.main-content -->
</div><!-- /.dashboard-layout -->

<?php include '../../includes/footer.php'; ?>
