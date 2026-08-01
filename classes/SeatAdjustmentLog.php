<?php
require_once __DIR__ . '/Database.php';

/**
 * SeatAdjustmentLog — immutable model for the seat_adjustment_log table.
 *
 * Supports INSERT and SELECT only (Req 10.1).
 * No update() or delete() methods are provided.
 */
class SeatAdjustmentLog {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Insert a new adjustment log entry and return the generated log_id.
     *
     * Required fields: allocation_id, exam_id, student_id, adjusted_by, adjustment_type
     * Optional fields: old_room_id, new_room_id, old_seat_position, new_seat_position, reason
     *
     * Req 10.1 – immutable: only INSERT is supported.
     * Req 10.2 – records adjusted_by (user ID).
     * Req 10.3 – records old/new seat positions.
     * Req 10.4 – records old/new room IDs.
     * Req 10.5 – records adjustment_type ('move', 'swap', 'reassign').
     * Req 10.6 – created_at timestamp is set automatically by the database.
     * Req 10.7 – reason is optional.
     *
     * @param array $data Log entry data.
     * @return int Inserted log_id.
     * @throws InvalidArgumentException When a required field is missing.
     */
    public function log(array $data): int {
        $required = ['allocation_id', 'exam_id', 'student_id', 'adjusted_by', 'adjustment_type'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                throw new InvalidArgumentException("Missing required field: $field");
            }
        }

        $row = [
            'allocation_id'     => (int) $data['allocation_id'],
            'exam_id'           => (int) $data['exam_id'],
            'student_id'        => (int) $data['student_id'],
            'old_room_id'       => isset($data['old_room_id'])       ? (int) $data['old_room_id']       : null,
            'new_room_id'       => isset($data['new_room_id'])       ? (int) $data['new_room_id']       : null,
            'old_seat_position' => $data['old_seat_position'] ?? null,
            'new_seat_position' => $data['new_seat_position'] ?? null,
            'adjusted_by'       => (int) $data['adjusted_by'],
            'reason'            => $data['reason'] ?? null,
            'adjustment_type'   => $data['adjustment_type'],
        ];

        return (int) $this->db->insert('seat_adjustment_log', $row);
    }

    /**
     * Get all log entries for an exam, ordered by created_at DESC.
     *
     * @param int $examId
     * @return array
     */
    public function getByExam(int $examId): array {
        return $this->db->fetchAll(
            "SELECT * FROM seat_adjustment_log
             WHERE exam_id = ?
             ORDER BY created_at DESC",
            [$examId]
        );
    }

    /**
     * Get log entries for a specific student within an exam, ordered by created_at DESC.
     *
     * @param int $studentId
     * @param int $examId
     * @return array
     */
    public function getByStudent(int $studentId, int $examId): array {
        return $this->db->fetchAll(
            "SELECT * FROM seat_adjustment_log
             WHERE student_id = ? AND exam_id = ?
             ORDER BY created_at DESC",
            [$studentId, $examId]
        );
    }

    /**
     * Get all log entries for a specific allocation, ordered by created_at DESC.
     *
     * @param int $allocationId
     * @return array
     */
    public function getByAllocation(int $allocationId): array {
        return $this->db->fetchAll(
            "SELECT * FROM seat_adjustment_log
             WHERE allocation_id = ?
             ORDER BY created_at DESC",
            [$allocationId]
        );
    }
}
?>
