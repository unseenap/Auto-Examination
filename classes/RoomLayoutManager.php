<?php
require_once __DIR__ . '/Database.php';

interface RoomLayoutManagerInterface {
    public function configureLayout(int $roomId, int $rows, int $columns): bool;
    public function getLayout(int $roomId): array;
    public function generateSeatPositions(int $roomId): array;
    public function validateLayout(int $rows, int $columns, int $capacity): bool;
}

class RoomLayoutManager implements RoomLayoutManagerInterface {
    private $db;

    /** @var array<int, array> In-memory cache for getLayout() results within a single request */
    private static array $layoutCache = [];

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Configure the grid layout for a room.
     *
     * Preconditions:
     *   - $roomId exists in rooms table
     *   - $rows is a positive integer between 1 and 50
     *   - $columns is a positive integer between 1 and 50
     *   - $rows × $columns equals room capacity
     *
     * Postconditions:
     *   - Returns true if configuration successful
     *   - seat_positions table contains $rows × $columns entries for $roomId
     *   - rooms.layout_configured = true for $roomId
     *   - All seat identifiers follow pattern [A-Z]{1,2}[0-9]+
     *   - No duplicate seat identifiers within room
     */
    public function configureLayout(int $roomId, int $rows, int $columns): bool {
        // Step 1: Fetch room and validate it exists
        $room = $this->db->fetchOne(
            "SELECT room_id, capacity FROM rooms WHERE room_id = ?",
            [$roomId]
        );

        if (!$room) {
            return false;
        }

        // Step 2: Validate dimensions
        if (!$this->validateLayout($rows, $columns, (int) $room['capacity'])) {
            return false;
        }

        // Step 3: Clear existing seat positions for this room
        $this->db->delete('seat_positions', 'room_id = ?', [$roomId]);

        // Step 4: Generate and insert seat positions using batch inserts (100 rows per INSERT)
        $conn = $this->db->getConnection();
        $batchSize = 100;
        $batch = [];

        for ($rowIndex = 1; $rowIndex <= $rows; $rowIndex++) {
            $rowLabel = $this->convertToRowLabel($rowIndex);

            for ($colIndex = 1; $colIndex <= $columns; $colIndex++) {
                $seatIdentifier = $rowLabel . $colIndex;
                $batch[] = [$roomId, $seatIdentifier, $rowLabel, $colIndex];

                if (count($batch) === $batchSize) {
                    if (!$this->insertSeatBatch($conn, $batch)) {
                        return false;
                    }
                    $batch = [];
                }
            }
        }

        // Flush remaining seats
        if (!empty($batch)) {
            if (!$this->insertSeatBatch($conn, $batch)) {
                return false;
            }
        }

        // Step 5: Update room configuration
        $affected = $this->db->update(
            'rooms',
            ['room_rows' => $rows, 'room_columns' => $columns, 'layout_configured' => 1],
            'room_id = ?',
            [$roomId]
        );

        // Invalidate cached layout so the next getLayout() call reflects the new configuration
        $this->invalidateLayoutCache($roomId);

        return $affected !== false;
    }

    /**
     * Retrieve the layout configuration for a room.
     *
     * Results are cached in-memory for the duration of the request so that
     * repeated calls for the same room_id do not hit the database again.
     *
     * Returns an array with room details including rows, columns, layout_configured,
     * and a 'seat_positions' key containing all generated seat positions.
     * Returns an empty array if the room does not exist.
     */
    public function getLayout(int $roomId): array {
        if (isset(self::$layoutCache[$roomId])) {
            return self::$layoutCache[$roomId];
        }

        $room = $this->db->fetchOne(
            "SELECT room_id, room_no, building, capacity, room_rows, room_columns, layout_configured
             FROM rooms WHERE room_id = ?",
            [$roomId]
        );

        if (!$room) {
            return [];
        }

        $room['rows']    = $room['room_rows'];
        $room['columns'] = $room['room_columns'];

        $room['seat_positions'] = $this->generateSeatPositions($roomId);

        self::$layoutCache[$roomId] = $room;

        return $room;
    }

    /**
     * Invalidate the in-memory cache for a specific room (call after reconfiguring a layout).
     */
    public function invalidateLayoutCache(int $roomId): void {
        unset(self::$layoutCache[$roomId]);
    }

    /**
     * Validate that the given dimensions are acceptable for the specified capacity.
     *
     * Rules:
     *   - rows must be between 1 and 50 inclusive
     *   - columns must be between 1 and 50 inclusive
     *   - rows × columns must equal capacity
     */
    public function validateLayout(int $rows, int $columns, int $capacity): bool {
        if ($rows < 1 || $rows > 50) {
            return false;
        }

        if ($columns < 1 || $columns > 50) {
            return false;
        }

        if ($rows * $columns !== $capacity) {
            return false;
        }

        return true;
    }

    /**
     * Retrieve all seat positions for a room from the database,
     * ordered by row_label ASC, column_number ASC.
     *
     * Returns an empty array if the room has no configured seat positions.
     */
    public function generateSeatPositions(int $roomId): array {
        return $this->db->fetchAll(
            "SELECT seat_position_id, room_id, seat_identifier, row_label, column_number, is_active
             FROM seat_positions
             WHERE room_id = ?
             ORDER BY row_label ASC, column_number ASC",
            [$roomId]
        );
    }

    /**
     * Insert a batch of seat rows in a single INSERT statement.
     *
     * @param mysqli $conn  Active database connection
     * @param array  $batch Array of [roomId, seatIdentifier, rowLabel, colIndex] tuples
     * @return bool
     */
    private function insertSeatBatch($conn, array $batch): bool {
        $placeholders = implode(',', array_fill(0, count($batch), '(?,?,?,?,1)'));
        $sql = "INSERT INTO seat_positions (room_id, seat_identifier, row_label, column_number, is_active)
                VALUES $placeholders";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $types = str_repeat('issi', count($batch));
        $values = [];
        foreach ($batch as $row) {
            foreach ($row as $val) {
                $values[] = $val;
            }
        }

        $stmt->bind_param($types, ...$values);
        $result = $stmt->execute();
        $stmt->close();

        return $result;
    }

    /**
     * Convert a 1-based row index to a row label string.
     *
     * Rows 1-26  → single letter  A-Z
     * Rows 27+   → double letters AA, AB, ..., AZ, BA, ...
     *
     * Algorithm from design doc:
     *   rowIndex 1-26  → CHAR(64 + rowIndex)
     *   rowIndex 27+   → firstLetter = CHAR(64 + ((rowIndex-1) DIV 26))
     *                    secondLetter = CHAR(64 + ((rowIndex-1) MOD 26) + 1)
     */
    public function convertToRowLabel(int $rowIndex): string {
        if ($rowIndex <= 26) {
            return chr(64 + $rowIndex);
        }

        $firstLetter  = chr(64 + (int) (($rowIndex - 1) / 26));
        $secondLetter = chr(64 + (($rowIndex - 1) % 26) + 1);

        return $firstLetter . $secondLetter;
    }
}
?>
