<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Room.php';
require_once '../../classes/RoomLayoutManager.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

// Type validation: room_id, rows, columns must be actual integers (Req 14.1)
foreach (['room_id', 'rows', 'columns'] as $field) {
    if (!isset($data[$field]) || !is_int($data[$field])) {
        error_log("configure-layout: invalid input - '$field' must be an integer, got: " . json_encode($data[$field] ?? null));
        echo json_encode(['success' => false, 'message' => "Invalid input: '$field' must be an integer"]);
        exit;
    }
}

$roomId  = $data['room_id'];
$rows    = $data['rows'];
$columns = $data['columns'];

// Range validation: positive integers (Req 11.1, 11.2, 14.1)
if ($roomId <= 0) {
    error_log("configure-layout: invalid input - room_id must be a positive integer, got: $roomId");
    echo json_encode(['success' => false, 'message' => 'Invalid input: room_id must be a positive integer']);
    exit;
}

// Range validation (Req 11.3, 11.4)
if ($rows < 1 || $rows > 50) {
    error_log("configure-layout: invalid input - rows out of range: $rows");
    echo json_encode(['success' => false, 'message' => 'Rows must be between 1 and 50']);
    exit;
}

if ($columns < 1 || $columns > 50) {
    error_log("configure-layout: invalid input - columns out of range: $columns");
    echo json_encode(['success' => false, 'message' => 'Columns must be between 1 and 50']);
    exit;
}

// Verify room exists (Req 11.5, 14.2)
$roomModel = new Room();
$room = $roomModel->getById($roomId);

if (!$room) {
    error_log("configure-layout: invalid input - room_id $roomId not found in database");
    echo json_encode(['success' => false, 'message' => 'Room not found']);
    exit;
}

// Validate rows × columns == capacity (Req 1.2, 1.3)
$capacity = intval($room['capacity']);
if ($rows * $columns !== $capacity) {
    // Req 16.2: Suggest valid dimension combinations for this capacity
    $validCombinations = [];
    for ($r = 1; $r <= min($capacity, 50); $r++) {
        if ($capacity % $r === 0) {
            $c = $capacity / $r;
            if ($c >= 1 && $c <= 50) {
                $validCombinations[] = $r . '×' . $c;
            }
        }
    }
    $suggestionMsg = !empty($validCombinations)
        ? ' Valid combinations for capacity ' . $capacity . ': ' . implode(', ', $validCombinations)
        : '';
    echo json_encode([
        'success'  => false,
        'message'  => 'Dimensions mismatch: ' . $rows . ' × ' . $columns . ' = ' . ($rows * $columns) . ', but room capacity is ' . $capacity . '.' . $suggestionMsg
    ]);
    exit;
}

// Configure layout
$layoutManager = new RoomLayoutManager();
$success = $layoutManager->configureLayout($roomId, $rows, $columns);

if ($success) {
    echo json_encode([
        'success' => true,
        'message' => 'Room layout configured successfully. ' . ($rows * $columns) . ' seat positions generated.'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to configure room layout. Please try again.']);
}
?>
