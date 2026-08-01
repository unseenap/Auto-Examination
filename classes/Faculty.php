<?php
require_once __DIR__ . '/Database.php';

/**
 * Faculty Class
 * Handles faculty management operations
 */
class Faculty {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Create a new faculty member
     */
    public function create($name, $department, $designation, $email = null, $phone = null) {
        $data = [
            'name' => $name,
            'department' => $department,
            'designation' => $designation,
            'email' => $email,
            'phone' => $phone,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->db->insert('faculty', $data);
    }

    /**
     * Get faculty by ID
     */
    public function getById($id) {
        return $this->db->fetchOne("SELECT * FROM faculty WHERE faculty_id = ?", [$id]);
    }

    /**
     * Get all faculty with optional filters
     */
    public function getAll($department = null, $available = null) {
        $sql = "SELECT * FROM faculty WHERE 1=1";
        $params = [];
        
        if ($department) {
            $sql .= " AND department = ?";
            $params[] = $department;
        }
        
        if ($available !== null) {
            $sql .= " AND available = ?";
            $params[] = $available;
        }
        
        $sql .= " ORDER BY name";
        
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Update faculty
     */
    public function update($id, $name, $department, $designation, $email = null, $phone = null, $available = true) {
        $data = [
            'name' => $name,
            'department' => $department,
            'designation' => $designation,
            'email' => $email,
            'phone' => $phone,
            'available' => $available
        ];
        
        return $this->db->update('faculty', $data, 'faculty_id = ?', [$id]);
    }

    /**
     * Delete faculty
     */
    public function delete($id) {
        return $this->db->delete('faculty', 'faculty_id = ?', [$id]);
    }

    /**
     * Update availability status
     */
    public function updateAvailability($id, $available) {
        return $this->db->update('faculty', ['available' => $available], 'faculty_id = ?', [$id]);
    }

    /**
     * Increment total duties
     */
    public function incrementDuty($id) {
        $sql = "UPDATE faculty SET total_duties = total_duties + 1 WHERE faculty_id = ?";
        return $this->db->query($sql, [$id]);
    }

    /**
     * Decrement total duties
     */
    public function decrementDuty($id) {
        $sql = "UPDATE faculty SET total_duties = total_duties - 1 WHERE faculty_id = ? AND total_duties > 0";
        return $this->db->query($sql, [$id]);
    }

    /**
     * Get faculty sorted by total duties (for fair allocation)
     */
    public function getByDutyCount($available = true) {
        $sql = "SELECT * FROM faculty WHERE available = ? ORDER BY total_duties ASC, name ASC";
        return $this->db->fetchAll($sql, [$available]);
    }

    /**
     * Get faculty count
     */
    public function getCount($available = null) {
        if ($available !== null) {
            $result = $this->db->fetchOne("SELECT COUNT(*) as count FROM faculty WHERE available = ?", [$available]);
        } else {
            $result = $this->db->fetchOne("SELECT COUNT(*) as count FROM faculty");
        }
        
        return $result['count'] ?? 0;
    }

    /**
     * Bulk insert faculty
     */
    public function bulkInsert($facultyList) {
        $success = 0;
        $failed = 0;
        
        foreach ($facultyList as $faculty) {
            if ($this->create($faculty['name'], $faculty['department'], $faculty['designation'], $faculty['email'] ?? null, $faculty['phone'] ?? null)) {
                $success++;
            } else {
                $failed++;
            }
        }
        
        return ['success' => $success, 'failed' => $failed];
    }
}
?>
