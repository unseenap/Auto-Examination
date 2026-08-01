<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Database.php';
require_once '../../classes/Faculty.php';

$db = new Database();
$facultyModel = new Faculty();

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $dutyId = $data['duty_id'] ?? '';
    $newFacultyId = $data['faculty_id'] ?? '';
    
    if (empty($dutyId) || empty($newFacultyId)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    // Get old faculty ID
    $oldAllocation = $db->fetchOne("SELECT faculty_id FROM invigilation_allocation WHERE duty_id = ?", [$dutyId]);
    
    if (!$oldAllocation) {
        echo json_encode(['success' => false, 'message' => 'Allocation not found']);
        exit;
    }
    
    $oldFacultyId = $oldAllocation['faculty_id'];
    
    // Update allocation
    if ($db->update('invigilation_allocation', ['faculty_id' => $newFacultyId], 'duty_id = ?', [$dutyId])) {
        // Update duty counts
        $facultyModel->decrementDuty($oldFacultyId);
        $facultyModel->incrementDuty($newFacultyId);
        
        echo json_encode(['success' => true, 'message' => 'Allocation updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update allocation']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
