<?php
require_once __DIR__ . '/Database.php';

class Replacement {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function createRequest($data) {
        $data['status'] = REPLACEMENT_PENDING;
        $data['requested_at'] = date('Y-m-d H:i:s');
        return $this->db->insert('replacement_log', $data);
    }
    
    public function approveRequest($replacementId, $replacementFacultyId) {
        $replacement = $this->getById($replacementId);
        
        if (!$replacement) {
            return ['success' => false, 'message' => 'Replacement request not found'];
        }
        
        // Update invigilation allocation
        $this->db->update(
            'invigilation_allocation',
            ['faculty_id' => $replacementFacultyId],
            'duty_id = ?',
            [$replacement['duty_id']]
        );
        
        // Update replacement log
        $this->db->update(
            'replacement_log',
            [
                'replacement_faculty_id' => $replacementFacultyId,
                'status' => REPLACEMENT_APPROVED,
                'approved_at' => date('Y-m-d H:i:s')
            ],
            'replacement_id = ?',
            [$replacementId]
        );
        
        // Update faculty duties
        require_once __DIR__ . '/Faculty.php';
        $facultyModel = new Faculty();
        $facultyModel->decrementDuty($replacement['original_faculty_id']);
        $facultyModel->incrementDuty($replacementFacultyId);
        
        return ['success' => true, 'message' => 'Replacement approved successfully'];
    }
    
    public function rejectRequest($replacementId, $reason = '') {
        return $this->db->update(
            'replacement_log',
            [
                'status' => REPLACEMENT_REJECTED,
                'rejection_reason' => $reason,
                'approved_at' => date('Y-m-d H:i:s')
            ],
            'replacement_id = ?',
            [$replacementId]
        );
    }
    
    public function getAll($filters = []) {
        $sql = "SELECT rl.*, 
                       f1.name as original_faculty_name,
                       f2.name as replacement_faculty_name,
                       e.exam_name, e.date, e.session,
                       r.room_no
                FROM replacement_log rl
                JOIN invigilation_allocation ia ON rl.duty_id = ia.duty_id
                JOIN faculty f1 ON rl.original_faculty_id = f1.faculty_id
                LEFT JOIN faculty f2 ON rl.replacement_faculty_id = f2.faculty_id
                JOIN exams e ON ia.exam_id = e.exam_id
                JOIN rooms r ON ia.room_id = r.room_id
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND rl.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['faculty_id'])) {
            $sql .= " AND rl.original_faculty_id = ?";
            $params[] = $filters['faculty_id'];
        }
        
        $sql .= " ORDER BY rl.requested_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getById($id) {
        $sql = "SELECT rl.*, ia.duty_id, ia.exam_id
                FROM replacement_log rl
                JOIN invigilation_allocation ia ON rl.duty_id = ia.duty_id
                WHERE rl.replacement_id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }
    
    public function getPendingRequests() {
        return $this->getAll(['status' => REPLACEMENT_PENDING]);
    }
}
?>
