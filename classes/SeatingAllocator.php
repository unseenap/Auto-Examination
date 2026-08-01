<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Student.php';
require_once __DIR__ . '/Room.php';

class SeatingAllocator {
    private $db;
    private $studentModel;
    private $roomModel;
    
    public function __construct() {
        $this->db = new Database();
        $this->studentModel = new Student();
        $this->roomModel = new Room();
    }
    
    public function allocateSeating($examId, $studentFilters = []) {
        // Get students sorted by roll number
        $students = $this->studentModel->getAll($studentFilters);
        
        if (empty($students)) {
            return ['success' => false, 'message' => 'No students found'];
        }
        
        // Get available rooms
        $rooms = $this->roomModel->getAll();
        
        if (empty($rooms)) {
            return ['success' => false, 'message' => 'No rooms available'];
        }
        
        // Check total capacity
        $totalCapacity = array_sum(array_column($rooms, 'capacity'));
        $totalStudents = count($students);
        
        if ($totalStudents > $totalCapacity) {
            return ['success' => false, 'message' => "Insufficient capacity. Students: $totalStudents, Capacity: $totalCapacity"];
        }
        
        // Clear existing allocation for this exam
        $this->clearAllocation($examId);
        
        // Allocate students to rooms
        $studentIndex = 0;
        $allocations = [];
        
        foreach ($rooms as $room) {
            $roomCapacity = $room['capacity'];
            
            for ($i = 0; $i < $roomCapacity && $studentIndex < $totalStudents; $i++) {
                $allocation = [
                    'exam_id' => $examId,
                    'student_id' => $students[$studentIndex]['student_id'],
                    'room_id' => $room['room_id'],
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                $this->db->insert('seating_allocation', $allocation);
                $allocations[] = $allocation;
                $studentIndex++;
            }
            
            if ($studentIndex >= $totalStudents) {
                break;
            }
        }
        
        return [
            'success' => true,
            'message' => "Successfully allocated $studentIndex students",
            'allocated' => $studentIndex,
            'total' => $totalStudents
        ];
    }
    
    public function getAllocation($examId) {
        $sql = "SELECT sa.*, s.roll_no, s.name as student_name, s.branch, s.semester, 
                       r.room_no, r.building, r.capacity,
                       sp.seat_identifier
                FROM seating_allocation sa
                JOIN students s ON sa.student_id = s.student_id
                JOIN rooms r ON sa.room_id = r.room_id
                LEFT JOIN seat_positions sp ON sa.seat_position_id = sp.seat_position_id
                WHERE sa.exam_id = ?
                ORDER BY r.room_no ASC, s.roll_no ASC";
        
        return $this->db->fetchAll($sql, [$examId]);
    }
    
    public function getRoomWiseAllocation($examId) {
        $allocations = $this->getAllocation($examId);
        $roomWise = [];
        
        foreach ($allocations as $allocation) {
            $roomNo = $allocation['room_no'];
            if (!isset($roomWise[$roomNo])) {
                $roomWise[$roomNo] = [
                    'room_id' => $allocation['room_id'],
                    'room_no' => $roomNo,
                    'building' => $allocation['building'],
                    'capacity' => $allocation['capacity'],
                    'students' => []
                ];
            }
            $roomWise[$roomNo]['students'][] = $allocation;
        }
        
        return $roomWise;
    }
    
    public function clearAllocation($examId) {
        return $this->db->delete('seating_allocation', 'exam_id = ?', [$examId]);
    }
    
    public function allocationExists($examId) {
        $result = $this->db->fetchOne("SELECT COUNT(*) as count FROM seating_allocation WHERE exam_id = ?", [$examId]);
        return ($result['count'] ?? 0) > 0;
    }
}
?>
