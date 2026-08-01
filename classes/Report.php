<?php
require_once __DIR__ . '/Database.php';

class Report {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function getDutyChart($examId) {
        $sql = "SELECT ia.*, f.name as faculty_name, f.department, r.room_no, r.building,
                       e.exam_name, e.date, e.session
                FROM invigilation_allocation ia
                JOIN faculty f ON ia.faculty_id = f.faculty_id
                JOIN rooms r ON ia.room_id = r.room_id
                JOIN exams e ON ia.exam_id = e.exam_id
                WHERE ia.exam_id = ?
                ORDER BY r.room_no ASC";
        
        return $this->db->fetchAll($sql, [$examId]);
    }
    
    public function getFacultyDutyReport() {
        $sql = "SELECT f.faculty_id, f.name, f.department, f.designation, f.total_duties,
                       COUNT(ia.duty_id) as current_duties
                FROM faculty f
                LEFT JOIN invigilation_allocation ia ON f.faculty_id = ia.faculty_id
                GROUP BY f.faculty_id
                ORDER BY f.total_duties DESC, f.name ASC";
        
        return $this->db->fetchAll($sql);
    }
    
    public function getRoomUtilization($examId = null) {
        $sql = "SELECT r.room_id, r.room_no, r.building, r.capacity,
                       COUNT(sa.allocation_id) as allocated_seats,
                       (COUNT(sa.allocation_id) / r.capacity * 100) as utilization_percent
                FROM rooms r
                LEFT JOIN seating_allocation sa ON r.room_id = sa.room_id";
        
        $params = [];
        if ($examId) {
            $sql .= " AND sa.exam_id = ?";
            $params[] = $examId;
        }
        
        $sql .= " GROUP BY r.room_id ORDER BY r.room_no ASC";
        
        return $this->db->fetchAll($sql, $params);
    }
}
?>
