<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_FACULTY]);

require_once '../../classes/Replacement.php';
require_once '../../classes/Validator.php';

$replacementModel = new Replacement();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $dutyId = $data['duty_id'] ?? '';
    $reason = $data['reason'] ?? '';
    
    if (empty($dutyId) || empty($reason)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    $requestData = [
        'duty_id' => $dutyId,
        'original_faculty_id' => $_SESSION['user_id'],
        'reason' => Validator::sanitizeString($reason)
    ];
    
    if ($replacementModel->createRequest($requestData)) {
        echo json_encode(['success' => true, 'message' => 'Replacement request submitted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to submit replacement request']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
