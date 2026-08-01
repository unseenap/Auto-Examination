<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Faculty.php';
require_once __DIR__ . '/Room.php';

class InvigilationAllocator {
    private $db;
    private $facultyModel;
    private $roomModel;
    
    public function __construct() {
        $this->db = new Database();
        $this->facultyModel = new Faculty();
        $this->roomModel = new Room();
    }
    
    public function allocateInvigilators($examId) {
        // Get rooms that have students allocated
        $sql = "SELECT DISTINCT r.* FROM rooms r
                JOIN seating_allocation sa ON r.room_id = sa.room_id
                WHERE sa.exam_id = ?
                ORDER BY r.room_no ASC";
        $rooms = $this->db->fetchAll($sql, [$examId]);
        
        if (empty($rooms)) {
            return ['success' => false, 'message' => 'No rooms with students allocated'];
        }
        
        // Get available faculty sorted by total duties
        $faculty = $this->facultyModel->getByDutyCount(true);
        
        if (empty($faculty)) {
            return ['success' => false, 'message' => 'No faculty available'];
        }
        
        if (count($faculty) < count($rooms)) {
            return ['success' => false, 'message' => 'Insufficient faculty. Rooms: ' . count($rooms) . ', Faculty: ' . count($faculty)];
        }
        
        // Clear existing allocation
        $this->clearAllocation($examId);
        
        // Allocate faculty to rooms (fair distribution)
        $facultyIndex = 0;
        $allocations = [];
        
        foreach ($rooms as $room) {
            $allocation = [
                'exam_id' => $examId,
                'faculty_id' => $faculty[$facultyIndex]['faculty_id'],
                'room_id' => $room['room_id'],
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $this->db->insert('invigilation_allocation', $allocation);
            $this->facultyModel->incrementDuty($faculty[$facultyIndex]['faculty_id']);
            
            $allocations[] = $allocation;
            $facultyIndex = ($facultyIndex + 1) % count($faculty);
        }
        
        return [
            'success' => true,
            'message' => 'Successfully allocated invigilators to ' . count($rooms) . ' rooms',
            'allocated' => count($rooms)
        ];
    }
    
    public function getAllocation($examId) {
        $sql = "SELECT ia.*, f.name as faculty_name, f.department, f.designation,
                       r.room_no, r.building, r.capacity
                FROM invigilation_allocation ia
                JOIN faculty f ON ia.faculty_id = f.faculty_id
                JOIN rooms r ON ia.room_id = r.room_id
                WHERE ia.exam_id = ?
                ORDER BY r.room_no ASC";
        
        return $this->db->fetchAll($sql, [$examId]);
    }
    
    public function getFacultyDuties($facultyId) {
        $sql = "SELECT ia.*, e.exam_name, e.date, e.session, r.room_no, r.building
                FROM invigilation_allocation ia
                JOIN exams e ON ia.exam_id = e.exam_id
                JOIN rooms r ON ia.room_id = r.room_id
                WHERE ia.faculty_id = ?
                ORDER BY e.date DESC, e.session ASC";
        
        return $this->db->fetchAll($sql, [$facultyId]);
    }
    
    public function clearAllocation($examId) {
        // Get current allocations to decrement duties
        $allocations = $this->db->fetchAll("SELECT faculty_id FROM invigilation_allocation WHERE exam_id = ?", [$examId]);
        
        foreach ($allocations as $allocation) {
            $this->facultyModel->decrementDuty($allocation['faculty_id']);
        }
        
        return $this->db->delete('invigilation_allocation', 'exam_id = ?', [$examId]);
    }
    
    public function allocationExists($examId) {
        $result = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM invigilation_allocation WHERE exam_id = ?", 
            [$examId]
        );
        return ($result['count'] ?? 0) > 0;
    }
}
?>
