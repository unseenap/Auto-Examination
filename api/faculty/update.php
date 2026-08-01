<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Faculty.php';
require_once '../../classes/Validator.php';

$facultyModel = new Faculty();

if ($_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id = $data['id'] ?? null;
    $name = $data['name'] ?? '';
    $department = $data['department'] ?? '';
    $designation = $data['designation'] ?? '';
    $email = $data['email'] ?? null;
    $phone = $data['phone'] ?? null;
    $available = $data['available'] ?? 1;
    
    if (!$id || empty($name) || empty($department) || empty($designation)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    if ($facultyModel->update(
        $id,
        Validator::sanitizeString($name),
        Validator::sanitizeString($department),
        Validator::sanitizeString($designation),
        $email ? Validator::sanitizeEmail($email) : null,
        $phone ? Validator::sanitizeString($phone) : null,
        $available
    )) {
        echo json_encode(['success' => true, 'message' => 'Faculty updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update faculty']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
