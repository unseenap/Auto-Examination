<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$examId = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;

if ($examId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Valid exam_id is required']);
    exit;
}

$db = new Database();

// Verify exam exists
$exam = $db->fetchOne("SELECT exam_id FROM exams WHERE exam_id = ?", [$examId]);
if (!$exam) {
    echo json_encode(['success' => false, 'message' => 'Exam not found']);
    exit;
}

// Get per-room breakdown: allocated count and room capacity
$roomRows = $db->fetchAll(
    "SELECT r.room_id, r.room_no, r.building, r.capacity,
            COUNT(sa.allocation_id) AS allocated
     FROM rooms r
     LEFT JOIN seating_allocation sa ON sa.room_id = r.room_id AND sa.exam_id = ?
     WHERE r.layout_configured = 1
     GROUP BY r.room_id, r.room_no, r.building, r.capacity
     ORDER BY r.room_no ASC",
    [$examId]
);

$totalCapacity = 0;
$totalStudents = 0;
$rooms = [];

foreach ($roomRows as $row) {
    $allocated = (int)$row['allocated'];
    $capacity  = (int)$row['capacity'];
    $vacant    = $capacity - $allocated;

    $totalCapacity += $capacity;
    $totalStudents += $allocated;

    $rooms[] = [
        'room_id'  => (int)$row['room_id'],
        'room_no'  => $row['room_no'],
        'building' => $row['building'],
        'capacity' => $capacity,
        'allocated' => $allocated,
        'vacant'   => $vacant,
    ];
}

$utilizationPct = $totalCapacity > 0
    ? round(($totalStudents / $totalCapacity) * 100, 1)
    : 0.0;

echo json_encode([
    'success'         => true,
    'total_students'  => $totalStudents,
    'total_capacity'  => $totalCapacity,
    'utilization_pct' => $utilizationPct,
    'rooms'           => $rooms,
]);
