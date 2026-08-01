<?php
require_once __DIR__ . '/Database.php';

class Attendance {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function markAttendance($allocationId, $status) {
        $data = [
            'allocation_id' => $allocationId,
            'status' => $status,
            'marked_at' => date('Y-m-d H:i:s')
        ];
        
        // Check if already marked
        $existing = $this->db->fetchOne("SELECT * FROM attendance WHERE allocation_id = ?", [$allocationId]);
        
        if ($existing) {
            return $this->db->update('attendance', ['status' => $status], 'allocation_id = ?', [$allocationId]);
        } else {
            return $this->db->insert('attendance', $data);
        }
    }
    
    public function getAttendance($examId) {
        $sql = "SELECT a.*, sa.*, s.roll_no, s.name as student_name, r.room_no
                FROM attendance a
                JOIN seating_allocation sa ON a.allocation_id = sa.allocation_id
                JOIN students s ON sa.student_id = s.student_id
                JOIN rooms r ON sa.room_id = r.room_id
                WHERE sa.exam_id = ?
                ORDER BY r.room_no ASC, s.roll_no ASC";
        
        return $this->db->fetchAll($sql, [$examId]);
    }
    
    public function getRoomWiseAttendance($examId, $roomId) {
        $sql = "SELECT a.*, sa.*, s.roll_no, s.name as student_name, s.branch,
                       r.room_no, sp.seat_identifier
                FROM seating_allocation sa
                LEFT JOIN attendance a ON sa.allocation_id = a.allocation_id
                JOIN students s ON sa.student_id = s.student_id
                JOIN rooms r ON sa.room_id = r.room_id
                LEFT JOIN seat_positions sp ON sa.seat_position_id = sp.seat_position_id
                WHERE sa.exam_id = ? AND sa.room_id = ?
                ORDER BY s.roll_no ASC";
        
        return $this->db->fetchAll($sql, [$examId, $roomId]);
    }
    
    public function getAttendanceSummary($examId) {
        $sql = "SELECT 
                    COUNT(DISTINCT sa.allocation_id) as total_students,
                    COUNT(DISTINCT CASE WHEN a.status = 'Present' THEN a.attendance_id END) as present,
                    COUNT(DISTINCT CASE WHEN a.status = 'Absent' THEN a.attendance_id END) as absent
                FROM seating_allocation sa
                LEFT JOIN attendance a ON sa.allocation_id = a.allocation_id
                WHERE sa.exam_id = ?";
        
        return $this->db->fetchOne($sql, [$examId]);
    }
    
    public function isMarked($examId) {
        $result = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM attendance a 
             JOIN seating_allocation sa ON a.allocation_id = sa.allocation_id 
             WHERE sa.exam_id = ?", 
            [$examId]
        );
        return ($result['count'] ?? 0) > 0;
    }
    
    public function getSummary($examId) {
        return $this->getAttendanceSummary($examId);
    }
    
    public function getAttendanceByRoom($examId, $roomNo) {
        $sql = "SELECT a.*, sa.*, s.roll_no, s.name as student_name, s.name, s.branch, s.semester,
                       r.room_no, sp.seat_identifier
                FROM seating_allocation sa
                LEFT JOIN attendance a ON sa.allocation_id = a.allocation_id
                JOIN students s ON sa.student_id = s.student_id
                JOIN rooms r ON sa.room_id = r.room_id
                LEFT JOIN seat_positions sp ON sa.seat_position_id = sp.seat_position_id
                WHERE sa.exam_id = ? AND r.room_no = ?
                ORDER BY s.roll_no ASC";
        
        return $this->db->fetchAll($sql, [$examId, $roomNo]);
    }
    
    public function getSummaryByRoom($examId, $roomId) {
        $sql = "SELECT 
                    COUNT(DISTINCT sa.allocation_id) as total_students,
                    COUNT(DISTINCT CASE WHEN a.status = 'Present' THEN a.attendance_id END) as present,
                    COUNT(DISTINCT CASE WHEN a.status = 'Absent' THEN a.attendance_id END) as absent
                FROM seating_allocation sa
                LEFT JOIN attendance a ON sa.allocation_id = a.allocation_id
                WHERE sa.exam_id = ? AND sa.room_id = ?";
        
        return $this->db->fetchOne($sql, [$examId, $roomId]);
    }
    
    public function getAllRoomsSummary($examId) {
        $sql = "SELECT 
                    r.room_id, r.room_no, r.building,
                    COUNT(DISTINCT sa.allocation_id) as total_students,
                    COUNT(DISTINCT CASE WHEN a.status = 'Present' THEN a.attendance_id END) as present,
                    COUNT(DISTINCT CASE WHEN a.status = 'Absent' THEN a.attendance_id END) as absent
                FROM rooms r
                JOIN seating_allocation sa ON r.room_id = sa.room_id
                LEFT JOIN attendance a ON sa.allocation_id = a.allocation_id
                WHERE sa.exam_id = ?
                GROUP BY r.room_id
                ORDER BY r.room_no ASC";
        
        return $this->db->fetchAll($sql, [$examId]);
    }
    
    public function getAttendanceByExam($examId) {
        $sql = "SELECT a.*, sa.*, s.roll_no, s.name as student_name, s.branch, s.semester, r.room_no
                FROM attendance a
                JOIN seating_allocation sa ON a.allocation_id = sa.allocation_id
                JOIN students s ON sa.student_id = s.student_id
                JOIN rooms r ON sa.room_id = r.room_id
                WHERE sa.exam_id = ?
                ORDER BY r.room_no ASC, s.roll_no ASC";
        
        return $this->db->fetchAll($sql, [$examId]);
    }
    
    public function generateAttendanceSheet($examId) {
        // Check if seating allocation exists
        $seatingCount = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM seating_allocation WHERE exam_id = ?", 
            [$examId]
        );
        
        if (($seatingCount['count'] ?? 0) == 0) {
            return ['success' => false, 'message' => 'No seating allocation found for this exam'];
        }
        
        // Attendance sheet is generated from seating allocation
        // No need to insert records, they will be created when marking attendance
        return ['success' => true, 'message' => 'Attendance sheet ready'];
    }

    /**
     * Get attendance record for a student in an exam, along with the full
     * audit trail of any seat changes that affected their allocation.
     *
     * Since attendance is linked via allocation_id (not seat_position_id),
     * attendance automatically follows the student when their allocation is
     * updated. This method surfaces the seat change history so that the
     * attendance context shows which seat the student was originally assigned
     * to and every subsequent seat they were moved to.
     *
     * Req 18.4 – When a student's seat is changed, attendance records must
     * reflect the new seat assignment. The audit trail here provides the
     * complete history of those changes.
     *
     * @param int $studentId
     * @param int $examId
     * @return array{
     *   attendance: array|null,
     *   seat_history: array
     * }
     */
    public function getAttendanceWithSeatHistory(int $studentId, int $examId): array {
        // Current attendance + current seat info for this student
        $attendance = $this->db->fetchOne(
            "SELECT a.attendance_id, a.allocation_id, a.status, a.marked_at,
                    sa.seat_identifier, sa.room_id, sa.allocation_type,
                    r.room_no, r.building,
                    s.roll_no, s.name AS student_name
             FROM seating_allocation sa
             LEFT JOIN attendance a ON sa.allocation_id = a.allocation_id
             JOIN students s ON sa.student_id = s.student_id
             JOIN rooms r ON sa.room_id = r.room_id
             WHERE sa.exam_id = ? AND sa.student_id = ?",
            [$examId, $studentId]
        );

        // Full seat change history for this student in this exam, ordered
        // chronologically so callers can reconstruct the sequence of moves.
        $seatHistory = $this->db->fetchAll(
            "SELECT sal.log_id, sal.allocation_id, sal.adjustment_type,
                    sal.old_seat_position, sal.new_seat_position,
                    sal.old_room_id, sal.new_room_id,
                    sal.adjusted_by, sal.reason, sal.created_at,
                    u.username AS adjusted_by_name
             FROM seat_adjustment_log sal
             LEFT JOIN users u ON sal.adjusted_by = u.id
             WHERE sal.exam_id = ? AND sal.student_id = ?
             ORDER BY sal.created_at ASC",
            [$examId, $studentId]
        );

        return [
            'attendance'   => $attendance ?: null,
            'seat_history' => $seatHistory,
        ];
    }

    /**
     * Get all seat changes for an exam with the current attendance status of
     * each affected student. Intended for reporting and audit purposes.
     *
     * Returns one row per seat_adjustment_log entry, enriched with:
     *   - student details (roll_no, name)
     *   - current attendance status (NULL if not yet marked)
     *   - current seat identifier (the seat the student is in right now)
     *
     * Req 18.4 – Maintains audit trail of seat changes in attendance context.
     *
     * @param int $examId
     * @return array
     */
    public function getSeatChangeAuditForExam(int $examId): array {
        return $this->db->fetchAll(
            "SELECT sal.log_id, sal.allocation_id, sal.student_id,
                    sal.adjustment_type,
                    sal.old_seat_position, sal.new_seat_position,
                    sal.old_room_id, sal.new_room_id,
                    sal.adjusted_by, sal.reason, sal.created_at,
                    s.roll_no, s.name AS student_name,
                    a.status AS attendance_status, a.marked_at,
                    sa.seat_identifier AS current_seat_identifier,
                    r.room_no AS current_room_no,
                    u.username AS adjusted_by_name
             FROM seat_adjustment_log sal
             JOIN students s ON sal.student_id = s.student_id
             JOIN seating_allocation sa ON sal.allocation_id = sa.allocation_id
             JOIN rooms r ON sa.room_id = r.room_id
             LEFT JOIN attendance a ON sal.allocation_id = a.allocation_id
             LEFT JOIN users u ON sal.adjusted_by = u.id
             WHERE sal.exam_id = ?
             ORDER BY sal.created_at DESC, s.roll_no ASC",
            [$examId]
        );
    }
}
?>

