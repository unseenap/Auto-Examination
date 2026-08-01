<?php
require_once __DIR__ . '/Database.php';

interface SeatMapRendererInterface {
    public function renderRoomMap(int $roomId, int $examId): string;
    public function renderPrintableMap(int $examId): string;
    public function generateSeatBlock(string $seatIdentifier, ?array $student, string $status): string;
    public function getSeatStatusClass(string $status): string;
}

class SeatMapRenderer implements SeatMapRendererInterface {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Render an HTML seat grid for a specific room and exam.
     *
     * Preconditions:
     *   - $roomId exists in rooms table
     *   - $examId exists in exams table
     *
     * Postconditions:
     *   - Returns valid HTML string containing seat grid
     *   - Grid contains exactly (rows × columns) seat blocks
     *   - Occupied seats display student roll number and name
     *   - Vacant seats display "Vacant" text
     *   - HTML uses CSS Grid layout with correct column count
     *   - Returns error div if room layout is not configured
     *
     * Validates: Requirements 4.1, 4.2, 4.3, 4.4, 4.7, 4.8
     */
    public function renderRoomMap(int $roomId, int $examId): string {
        // Step 1: Fetch room layout
        $room = $this->db->fetchOne(
            "SELECT room_id, room_no, building, capacity, room_rows, room_columns, layout_configured
             FROM rooms WHERE room_id = ?",
            [$roomId]
        );

        if (!$room || !$room['layout_configured']) {
            return "<div class='error'>Room layout not configured</div>";
        }

        // Step 2: Fetch all seat positions for this room ordered by row_label ASC, column_number ASC
        $seatPositions = $this->db->fetchAll(
            "SELECT seat_position_id, seat_identifier, row_label, column_number
             FROM seat_positions
             WHERE room_id = ?
             ORDER BY row_label ASC, column_number ASC",
            [$roomId]
        );

        // Step 3: Fetch allocations for this room and exam, build lookup map
        $allocations = $this->db->fetchAll(
            "SELECT sa.allocation_id, sa.student_id, sa.seat_position_id, sa.seat_identifier,
                    s.roll_no, s.name AS student_name
             FROM seating_allocation sa
             JOIN students s ON sa.student_id = s.student_id
             WHERE sa.exam_id = ? AND sa.room_id = ?",
            [$examId, $roomId]
        );

        // Build lookup map: seat_position_id → student info
        $allocationMap = [];
        foreach ($allocations as $allocation) {
            $allocationMap[$allocation['seat_position_id']] = $allocation;
        }

        // Step 4: Build HTML grid
        $columns = (int) $room['room_columns'];
        $html = "<div class='seat-grid' style='grid-template-columns: repeat({$columns}, 1fr);'>";

        foreach ($seatPositions as $seatPosition) {
            $seatId = $seatPosition['seat_position_id'];
            $seatIdentifier = $seatPosition['seat_identifier'];

            if (isset($allocationMap[$seatId])) {
                $student = $allocationMap[$seatId];
                $status = 'occupied';
            } else {
                $student = null;
                $status = 'vacant';
            }

            $html .= $this->generateSeatBlock($seatIdentifier, $student, $status);
        }

        $html .= "</div>";

        return $html;
    }

    /**
     * Render a printable seat map for all rooms in an exam.
     *
     * Preconditions:
     *   - $examId exists in exams table
     *
     * Postconditions:
     *   - Returns valid HTML string with all rooms for the exam
     *   - Each room section is formatted for A4 paper (class 'printable-room')
     *   - Includes room number and building info
     *   - Displays seat identifiers and student info for occupied seats
     *
     * Validates: Requirements 9.1, 9.2, 9.3, 9.4, 9.5
     */
    public function renderPrintableMap(int $examId): string {
        // Fetch all distinct rooms for this exam via seating_allocation
        $rooms = $this->db->fetchAll(
            "SELECT DISTINCT r.room_id, r.room_no, r.building, r.room_rows, r.room_columns, r.layout_configured
             FROM rooms r
             JOIN seating_allocation sa ON r.room_id = sa.room_id
             WHERE sa.exam_id = ?
             ORDER BY r.room_no ASC",
            [$examId]
        );

        if (empty($rooms)) {
            return "<div class='error'>No rooms found for this exam</div>";
        }

        $html = '';

        foreach ($rooms as $room) {
            $roomNo   = htmlspecialchars($room['room_no']);
            $building = htmlspecialchars($room['building'] ?? '');

            $html .= "<div class='printable-room'>";
            $html .= "<div class='room-header'>";
            $html .= "<h2>Room: {$roomNo}</h2>";
            if ($building !== '') {
                $html .= "<p class='room-building'>Building: {$building}</p>";
            }
            $html .= "</div>";

            $html .= $this->renderRoomMap((int) $room['room_id'], $examId);

            $html .= "</div>";
        }

        return $html;
    }

    /**
     * Generate an HTML block for a single seat.
     *
     * Parameters:
     *   - $seatIdentifier: alphanumeric seat code (e.g., "A1")
     *   - $student: array with 'roll_no' and 'student_name', or null for vacant
     *   - $status: 'occupied' or 'vacant'
     *
     * Postconditions:
     *   - Occupied seats display seat identifier + student roll_no + student name
     *   - Vacant seats display seat identifier + "Vacant"
     *   - CSS class reflects status (occupied/vacant)
     *   - Includes data-seat-id attribute for JavaScript interaction
     *
     * Validates: Requirements 4.2, 4.3, 4.4, 4.5, 4.6
     */
    public function generateSeatBlock(string $seatIdentifier, ?array $student, string $status): string {
        $cssClass = $this->getSeatStatusClass($status);
        $safeIdentifier = htmlspecialchars($seatIdentifier);

        if ($student !== null) {
            $rollNo       = htmlspecialchars($student['roll_no'] ?? '');
            $studentName  = htmlspecialchars($student['student_name'] ?? '');
            $allocationId = htmlspecialchars((string) ($student['allocation_id'] ?? ''));
            $studentId    = htmlspecialchars((string) ($student['student_id'] ?? ''));
            $seatInfo     = "{$rollNo}<br>{$studentName}";
            $extraAttrs   = " data-allocation-id='{$allocationId}' data-student-id='{$studentId}'";
        } else {
            $seatInfo   = 'Vacant';
            $extraAttrs = '';
        }

        return "<div class='{$cssClass}' data-seat-id='{$safeIdentifier}'{$extraAttrs}>"
             . "<div class='seat-number'>{$safeIdentifier}</div>"
             . "<div class='seat-info'>{$seatInfo}</div>"
             . "</div>";
    }

    /**
     * Return the CSS class string for a given seat status.
     *
     * 'occupied' → 'seat-block occupied'
     * 'vacant'   → 'seat-block vacant'
     * default    → 'seat-block'
     *
     * Validates: Requirements 4.5, 4.6
     */
    public function getSeatStatusClass(string $status): string {
        switch ($status) {
            case 'occupied':
                return 'seat-block occupied';
            case 'vacant':
                return 'seat-block vacant';
            default:
                return 'seat-block';
        }
    }

    /**
     * Return a paginated subset of seat positions for a room/exam combination.
     *
     * Useful for large rooms where rendering all seats at once would be slow.
     * Seat positions are ordered by row_label ASC, column_number ASC before slicing.
     *
     * Postconditions:
     *   - Returns array with keys: seats (array), total (int), page (int),
     *     per_page (int), total_pages (int)
     *   - 'seats' contains at most $perPage entries with allocation info merged in
     *   - Page numbers are 1-based; requesting a page beyond the last returns empty seats
     *
     * Validates: Requirements 15.1, 15.2
     *
     * @param int $roomId
     * @param int $examId
     * @param int $page    1-based page number
     * @param int $perPage Number of seats per page (default 50)
     * @return array{seats: array, total: int, page: int, per_page: int, total_pages: int}
     */
    public function getPaginatedSeatMap(int $roomId, int $examId, int $page = 1, int $perPage = 50): array {
        $page    = max(1, $page);
        $perPage = max(1, $perPage);
        $offset  = ($page - 1) * $perPage;

        // Total count for pagination metadata
        $countRow = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt FROM seat_positions WHERE room_id = ?",
            [$roomId]
        );
        $total      = (int) ($countRow['cnt'] ?? 0);
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;

        // Fetch the page of seat positions
        $seatPositions = $this->db->fetchAll(
            "SELECT seat_position_id, seat_identifier, row_label, column_number
             FROM seat_positions
             WHERE room_id = ?
             ORDER BY row_label ASC, column_number ASC
             LIMIT ? OFFSET ?",
            [$roomId, $perPage, $offset]
        );

        if (empty($seatPositions)) {
            return [
                'seats'       => [],
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => $totalPages,
            ];
        }

        // Collect seat_position_ids for this page to fetch allocations in one query
        $seatIds      = array_column($seatPositions, 'seat_position_id');
        $placeholders = implode(',', array_fill(0, count($seatIds), '?'));

        $allocations = $this->db->fetchAll(
            "SELECT sa.allocation_id, sa.student_id, sa.seat_position_id,
                    s.roll_no, s.name AS student_name
             FROM seating_allocation sa
             JOIN students s ON sa.student_id = s.student_id
             WHERE sa.exam_id = ? AND sa.seat_position_id IN ($placeholders)",
            array_merge([$examId], $seatIds)
        );

        $allocationMap = [];
        foreach ($allocations as $alloc) {
            $allocationMap[$alloc['seat_position_id']] = $alloc;
        }

        // Merge allocation data into seat positions
        $seats = [];
        foreach ($seatPositions as $sp) {
            $seatId = $sp['seat_position_id'];
            $sp['allocation'] = $allocationMap[$seatId] ?? null;
            $sp['status']     = isset($allocationMap[$seatId]) ? 'occupied' : 'vacant';
            $seats[]          = $sp;
        }

        return [
            'seats'       => $seats,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }
}
?>
