<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Replacement.php';

$replacementModel = new Replacement();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $replacementId = $data['replacement_id'] ?? '';
    $action = $data['action'] ?? '';
    $replacementFacultyId = $data['replacement_faculty_id'] ?? '';
    $rejectionReason = $data['rejection_reason'] ?? '';
    
    if (empty($replacementId) || empty($action)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    if ($action === 'approve') {
        if (empty($replacementFacultyId)) {
            echo json_encode(['success' => false, 'message' => 'Replacement faculty ID is required']);
            exit;
        }
        
        $result = $replacementModel->approveRequest($replacementId, $replacementFacultyId);
        echo json_encode($result);
        
    } elseif ($action === 'reject') {
        if ($replacementModel->rejectRequest($replacementId, $rejectionReason)) {
            echo json_encode(['success' => true, 'message' => 'Replacement request rejected']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to reject replacement request']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
