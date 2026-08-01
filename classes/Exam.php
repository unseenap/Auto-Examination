<?php
require_once __DIR__ . '/Database.php';

/**
 * Exam Class
 * Handles exam management operations
 */
class Exam {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Create a new exam
     */
    public function create($examName, $date, $session, $branch = null, $semester = null) {
        $data = [
            'exam_name' => $examName,
            'date' => $date,
            'session' => $session,
            'branch' => $branch,
            'semester' => $semester,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->db->insert('exams', $data);
    }

    /**
     * Get exam by ID
     */
    public function getById($id) {
        return $this->db->fetchOne("SELECT * FROM exams WHERE exam_id = ?", [$id]);
    }

    /**
     * Get all exams with optional filters
     */
    public function getAll($date = null, $branch = null, $semester = null) {
        $sql = "SELECT * FROM exams WHERE 1=1";
        $params = [];
        
        if ($date) {
            $sql .= " AND date = ?";
            $params[] = $date;
        }
        
        if ($branch) {
            $sql .= " AND branch = ?";
            $params[] = $branch;
        }
        
        if ($semester) {
            $sql .= " AND semester = ?";
            $params[] = $semester;
        }
        
        $sql .= " ORDER BY date DESC, session";
        
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Update exam
     */
    public function update($id, $examName, $date, $session, $branch = null, $semester = null) {
        $data = [
            'exam_name' => $examName,
            'date' => $date,
            'session' => $session,
            'branch' => $branch,
            'semester' => $semester
        ];
        
        return $this->db->update('exams', $data, 'exam_id = ?', [$id]);
    }

    /**
     * Delete exam
     */
    public function delete($id) {
        return $this->db->delete('exams', 'exam_id = ?', [$id]);
    }

    /**
     * Get upcoming exams
     */
    public function getUpcoming($limit = 10) {
        $sql = "SELECT * FROM exams WHERE date >= CURDATE() ORDER BY date ASC, session LIMIT ?";
        return $this->db->fetchAll($sql, [$limit]);
    }

    /**
     * Get exams by date range
     */
    public function getByDateRange($startDate, $endDate) {
        $sql = "SELECT * FROM exams WHERE date BETWEEN ? AND ? ORDER BY date, session";
        return $this->db->fetchAll($sql, [$startDate, $endDate]);
    }

    /**
     * Check for conflicting exams (same date, session, branch, semester)
     */
    public function hasConflict($date, $session, $branch, $semester, $excludeId = null) {
        if ($excludeId) {
            $sql = "SELECT exam_id FROM exams WHERE date = ? AND session = ? AND branch = ? AND semester = ? AND exam_id != ?";
            $result = $this->db->fetchOne($sql, [$date, $session, $branch, $semester, $excludeId]);
        } else {
            $sql = "SELECT exam_id FROM exams WHERE date = ? AND session = ? AND branch = ? AND semester = ?";
            $result = $this->db->fetchOne($sql, [$date, $session, $branch, $semester]);
        }
        
        return !empty($result);
    }

    /**
     * Get exam count
     */
    public function getCount() {
        $result = $this->db->fetchOne("SELECT COUNT(*) as count FROM exams");
        return $result['count'] ?? 0;
    }
}
?>
