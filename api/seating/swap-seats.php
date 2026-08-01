<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/ManualAdjustmentHandler.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

// Type validation: both allocation IDs must be actual integers (Req 14.1)
foreach (['allocation_id_1', 'allocation_id_2'] as $field) {
    if (!isset($data[$field]) || !is_int($data[$field])) {
        error_log("seating/swap-seats: invalid input - '$field' must be an integer, got: " . json_encode($data[$field] ?? null));
        echo json_encode(['success' => false, 'message' => "Invalid input: '$field' must be an integer"]);
        exit;
    }
}

$allocationId1 = $data['allocation_id_1'];
$allocationId2 = $data['allocation_id_2'];

// Range validation: positive integers (Req 14.1)
if ($allocationId1 <= 0 || $allocationId2 <= 0) {
    error_log("seating/swap-seats: invalid input - allocation IDs must be positive integers, got: $allocationId1, $allocationId2");
    echo json_encode(['success' => false, 'message' => 'Invalid input: allocation IDs must be positive integers']);
    exit;
}

if (!$allocationId1 || !$allocationId2) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields: allocation_id_1, allocation_id_2']);
    exit;
}

if ($allocationId1 === $allocationId2) {
    error_log("seating/swap-seats: invalid input - cannot swap allocation with itself, id: $allocationId1");
    echo json_encode(['success' => false, 'message' => 'Cannot swap a seat with itself']);
    exit;
}

$handler = new ManualAdjustmentHandler();
$result = $handler->swapStudents($allocationId1, $allocationId2);

if ($result['success']) {
    echo json_encode(['success' => true, 'message' => 'Seats swapped successfully']);
} else {
    echo json_encode(['success' => false, 'message' => $result['message']]);
}
?>
