<?php
require_once __DIR__ . '/Database.php';

class Room {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function create($data) {
        $data['created_at'] = date('Y-m-d H:i:s');
        return $this->db->insert('rooms', $data);
    }
    
    public function getAll($filters = []) {
        $sql = "SELECT * FROM rooms WHERE 1=1";
        $params = [];
        
        if (!empty($filters['building'])) {
            $sql .= " AND building = ?";
            $params[] = $filters['building'];
        }
        
        $sql .= " ORDER BY room_no ASC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getById($id) {
        return $this->db->fetchOne("SELECT * FROM rooms WHERE room_id = ?", [$id]);
    }
    
    public function update($id, $data) {
        return $this->db->update('rooms', $data, 'room_id = ?', [$id]);
    }
    
    public function delete($id) {
        return $this->db->delete('rooms', 'room_id = ?', [$id]);
    }
    
    public function getTotalCapacity() {
        $result = $this->db->fetchOne("SELECT SUM(capacity) as total FROM rooms");
        return $result['total'] ?? 0;
    }
    
    public function getCount() {
        $result = $this->db->fetchOne("SELECT COUNT(*) as count FROM rooms");
        return $result['count'] ?? 0;
    }
    
    public function getAvailableRooms($examId) {
        $sql = "SELECT r.* FROM rooms r 
                WHERE r.room_id NOT IN (
                    SELECT DISTINCT room_id FROM seating_allocation WHERE exam_id = ?
                )
                ORDER BY r.room_no ASC";
        return $this->db->fetchAll($sql, [$examId]);
    }
}
?>
