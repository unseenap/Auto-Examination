<?php
require_once __DIR__ . '/Database.php';

class Student {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function create($data) {
        $data['created_at'] = date('Y-m-d H:i:s');
        return $this->db->insert('students', $data);
    }
    
    public function getAll($filters = []) {
        $sql = "SELECT * FROM students WHERE 1=1";
        $params = [];
        
        if (!empty($filters['branch'])) {
            $sql .= " AND branch = ?";
            $params[] = $filters['branch'];
        }
        
        if (!empty($filters['semester'])) {
            $sql .= " AND semester = ?";
            $params[] = $filters['semester'];
        }
        
        if (!empty($filters['section'])) {
            $sql .= " AND section = ?";
            $params[] = $filters['section'];
        }
        
        $sql .= " ORDER BY roll_no ASC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getById($id) {
        return $this->db->fetchOne("SELECT * FROM students WHERE student_id = ?", [$id]);
    }
    
    public function update($id, $data) {
        return $this->db->update('students', $data, 'student_id = ?', [$id]);
    }
    
    public function delete($id) {
        return $this->db->delete('students', 'student_id = ?', [$id]);
    }
    
    public function bulkInsert($students) {
        $success = 0;
        $errors = [];
        
        foreach ($students as $student) {
            try {
                $this->create($student);
                $success++;
            } catch (Exception $e) {
                $errors[] = "Roll No {$student['roll_no']}: " . $e->getMessage();
            }
        }
        
        return ['success' => $success, 'errors' => $errors];
    }
    
    public function getCount($filters = []) {
        $sql = "SELECT COUNT(*) as count FROM students WHERE 1=1";
        $params = [];
        
        if (!empty($filters['branch'])) {
            $sql .= " AND branch = ?";
            $params[] = $filters['branch'];
        }
        
        if (!empty($filters['semester'])) {
            $sql .= " AND semester = ?";
            $params[] = $filters['semester'];
        }
        
        $result = $this->db->fetchOne($sql, $params);
        return $result['count'];
    }
}
?>
