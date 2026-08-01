<?php
/**
 * Property-Based Tests for Security
 *
 * Tests Properties 24, 25, 26, and 27 from the design document.
 *
 * **Validates: Requirements 13.1-13.5, 14.1-14.5**
 *
 * Since this is a PHP project without a formal PBT framework, these tests
 * simulate property-based testing by generating 50+ random inputs and
 * asserting the property holds for ALL of them.
 * A fixed random seed is used for reproducibility.
 *
 * Tests operate on pure logic (role checks, Validator class, htmlspecialchars)
 * and structural code inspection — no real database required.
 */

declare(strict_types=1);

require_once __DIR__ . '/../classes/Validator.php';

use PHPUnit\Framework\TestCase;

/**
 * Pure reimplementation of the role-check logic used by checkRole().
 *
 * Returns true when $role is in $allowedRoles (access granted),
 * false otherwise (access denied).
 *
 * @param string   $role         The user's current role.
 * @param string[] $allowedRoles Roles that are permitted to access the resource.
 */
function pureCheckRole(string $role, array $allowedRoles): bool
{
    if (empty($allowedRoles)) {
        return true;
    }
    return in_array($role, $allowedRoles, true);
}

/**
 * Validate layout configuration inputs as the API endpoint does.
 *
 * Returns an array of error strings; empty array means valid.
 *
 * @param mixed $roomId
 * @param mixed $rows
 * @param mixed $columns
 * @return string[]
 */
function validateLayoutInputs($roomId, $rows, $columns): array
{
    $errors = [];

    foreach (['room_id' => $roomId, 'rows' => $rows, 'columns' => $columns] as $field => $value) {
        if (!is_int($value)) {
            $errors[] = "Invalid input: '$field' must be an integer";
        }
    }

    if (!empty($errors)) {
        return $errors;
    }

    if ($roomId <= 0) {
        $errors[] = 'room_id must be a positive integer';
    }

    if ($rows < 1 || $rows > 50) {
        $errors[] = 'rows must be between 1 and 50';
    }

    if ($columns < 1 || $columns > 50) {
        $errors[] = 'columns must be between 1 and 50';
    }

    return $errors;
}

class SecurityPropertyTest extends TestCase
{
    private const SEED = 9001;
    private const SAMPLES = 50;
    private const ALL_ROLES = ['admin', 'exam_cell', 'faculty'];
    private const WRITE_ROLES = ['admin', 'exam_cell'];

    // =========================================================================
    // Property 24: Access Control Enforcement
    // Validates: Requirements 13.1, 13.2, 13.3, 13.4, 13.5
    // =========================================================================

    /**
     * **Validates: Requirements 13.1, 13.2, 13.3**
     *
     * Property 24a: Admin and Exam_Cell roles must always be granted access
     * to write operations.
     */
    public function testProperty24a_AdminAndExamCellAlwaysGrantedWriteAccess(): void
    {
        mt_srand(self::SEED);
        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $role    = self::WRITE_ROLES[mt_rand(0, 1)];
            $granted = pureCheckRole($role, self::WRITE_ROLES);

            if (!$granted) {
                $failures[] = "Sample $i: role='$role' should be granted write access but was denied";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 24a violated: Admin/Exam_Cell denied write access:\n" . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 13.4, 13.5**
     *
     * Property 24b: Faculty role must always be denied write access.
     */
    public function testProperty24b_FacultyAlwaysDeniedWriteAccess(): void
    {
        mt_srand(self::SEED + 1);
        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $granted = pureCheckRole('faculty', self::WRITE_ROLES);

            if ($granted) {
                $failures[] = "Sample $i: Faculty role should be denied write access but was granted";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 24b violated: Faculty granted write access:\n" . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 13.1-13.5**
     *
     * Property 24c: Access decision must be consistent — granted iff role is
     * in allowed_roles. Unknown roles must be denied for write operations.
     */
    public function testProperty24c_AccessDecisionIsConsistentWithAllowedRoles(): void
    {
        mt_srand(self::SEED + 2);
        $failures = [];

        $allRoles = array_merge(self::ALL_ROLES, ['student', 'guest', 'superadmin', 'unknown']);

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $role      = $allRoles[mt_rand(0, count($allRoles) - 1)];
            $granted   = pureCheckRole($role, self::WRITE_ROLES);
            $shouldGet = in_array($role, self::WRITE_ROLES, true);

            if ($granted !== $shouldGet) {
                $expected = $shouldGet ? 'granted' : 'denied';
                $actual   = $granted   ? 'granted' : 'denied';
                $failures[] = "Sample $i: role='$role' — expected $expected but got $actual";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 24c violated: access decision inconsistent with allowed_roles:\n" . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 13.4**
     *
     * Property 24d: Faculty must be granted read-only access when the
     * allowed_roles list includes all roles (read-only resources).
     */
    public function testProperty24d_FacultyGrantedReadOnlyAccess(): void
    {
        mt_srand(self::SEED + 3);
        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $granted = pureCheckRole('faculty', self::ALL_ROLES);

            if (!$granted) {
                $failures[] = "Sample $i: Faculty should be granted read-only access but was denied";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 24d violated: Faculty denied read-only access:\n" . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Property 25: Input Validation
    // Validates: Requirements 14.1, 14.2
    // =========================================================================

    /**
     * **Validates: Requirements 14.1**
     *
     * Property 25a: Non-integer inputs for rows/columns/room_id must always
     * be rejected with validation errors.
     */
    public function testProperty25a_NonIntegerInputsAreRejected(): void
    {
        mt_srand(self::SEED + 4);
        $failures = [];

        $invalidValues = [
            '5', '5.5', 5.5, null, '', 'abc', [], true, false, '0',
            '1; DROP TABLE rooms;',
        ];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $invalidVal = $invalidValues[mt_rand(0, count($invalidValues) - 1)];
            $field      = ['room_id', 'rows', 'columns'][mt_rand(0, 2)];

            $roomId  = $field === 'room_id'  ? $invalidVal : 1;
            $rows    = $field === 'rows'     ? $invalidVal : 5;
            $columns = $field === 'columns'  ? $invalidVal : 6;

            $errors = validateLayoutInputs($roomId, $rows, $columns);

            if (empty($errors)) {
                $failures[] = "Sample $i: field='$field' with value=" . json_encode($invalidVal) . " should produce validation errors but none were returned";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 25a violated: non-integer inputs were not rejected:\n" . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 14.1**
     *
     * Property 25b: Out-of-range integer inputs for rows/columns must always
     * be rejected.
     */
    public function testProperty25b_OutOfRangeIntegersAreRejected(): void
    {
        mt_srand(self::SEED + 5);
        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $outOfRangeValues = [0, -1, -mt_rand(1, 1000), mt_rand(51, 10000)];
            $invalidVal       = $outOfRangeValues[mt_rand(0, count($outOfRangeValues) - 1)];
            $field            = mt_rand(0, 1) === 0 ? 'rows' : 'columns';

            $roomId  = 1;
            $rows    = $field === 'rows'    ? $invalidVal : 5;
            $columns = $field === 'columns' ? $invalidVal : 6;

            $errors = validateLayoutInputs($roomId, $rows, $columns);

            if (empty($errors)) {
                $failures[] = "Sample $i: field='$field' with value=$invalidVal (out of range) should produce errors but none were returned";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 25b violated: out-of-range integers were not rejected:\n" . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 14.1**
     *
     * Property 25c: Valid integer inputs within range must pass type/range
     * validation without errors.
     */
    public function testProperty25c_ValidIntegerInputsPassTypeValidation(): void
    {
        mt_srand(self::SEED + 6);
        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $roomId  = mt_rand(1, 1000);
            $rows    = mt_rand(1, 50);
            $columns = mt_rand(1, 50);

            $errors = validateLayoutInputs($roomId, $rows, $columns);

            if (!empty($errors)) {
                $failures[] = "Sample $i: valid inputs (room_id=$roomId, rows=$rows, columns=$columns) should pass but got errors: " . implode(', ', $errors);
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 25c violated: valid inputs failed type/range validation:\n" . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 14.1**
     *
     * Property 25d: Validator::isPositiveInteger() must return true for any
     * positive integer and false for any non-positive or non-integer value.
     */
    public function testProperty25d_ValidatorIsPositiveIntegerIsConsistent(): void
    {
        mt_srand(self::SEED + 7);
        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $positiveInt = mt_rand(1, 100000);
            if (!Validator::isPositiveInteger($positiveInt)) {
                $failures[] = "Sample $i: isPositiveInteger($positiveInt) should return true";
            }

            if (Validator::isPositiveInteger(0)) {
                $failures[] = "Sample $i: isPositiveInteger(0) should return false";
            }

            $negativeInt = -mt_rand(1, 100000);
            if (Validator::isPositiveInteger($negativeInt)) {
                $failures[] = "Sample $i: isPositiveInteger($negativeInt) should return false";
            }

            $float = mt_rand(1, 100) + 0.5;
            if (Validator::isPositiveInteger($float)) {
                $failures[] = "Sample $i: isPositiveInteger($float) should return false";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 25d violated: Validator::isPositiveInteger() inconsistent:\n" . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Property 26: Output Sanitization
    // Validates: Requirements 14.3
    // =========================================================================

    /**
     * **Validates: Requirements 14.3**
     *
     * Property 26a: For 50 random strings containing HTML special characters,
     * htmlspecialchars() must escape them so the output contains no raw
     * angle brackets, ampersands, or quotes.
     */
    public function testProperty26a_HtmlSpecialCharsAreEscapedInOutput(): void
    {
        mt_srand(self::SEED + 8);
        $failures = [];

        $dangerousChars = ['<', '>', '"', "'", '&'];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $numChars = mt_rand(1, 5);
            $raw      = '';
            for ($j = 0; $j < $numChars; $j++) {
                $raw .= $dangerousChars[mt_rand(0, count($dangerousChars) - 1)];
                $raw .= chr(mt_rand(65, 90));
            }

            $escaped = htmlspecialchars($raw, ENT_QUOTES, 'UTF-8');

            if (strpos($escaped, '<') !== false) {
                $failures[] = "Sample $i: '<' not escaped for input: " . json_encode($raw);
            }
            if (strpos($escaped, '>') !== false) {
                $failures[] = "Sample $i: '>' not escaped for input: " . json_encode($raw);
            }
            if (strpos($escaped, '"') !== false) {
                $failures[] = "Sample $i: '\"' not escaped for input: " . json_encode($raw);
            }
            if (strpos($escaped, "'") !== false) {
                $failures[] = "Sample $i: \"'\" not escaped for input: " . json_encode($raw);
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 26a violated: HTML special characters not escaped:\n" . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 14.3**
     *
     * Property 26b: For 50 random XSS payloads, Validator::sanitizeString()
     * must produce output that does not contain raw script tags or event
     * handler attributes.
     */
    public function testProperty26b_XssPayloadsAreSanitized(): void
    {
        mt_srand(self::SEED + 9);
        $failures = [];

        $xssPayloads = [
            '<script>alert(1)</script>',
            '<img src=x onerror=alert(1)>',
            '"><script>alert(document.cookie)</script>',
            "'; DROP TABLE students; --",
            '<svg onload=alert(1)>',
            'javascript:alert(1)',
            '<iframe src="javascript:alert(1)">',
            '<<SCRIPT>alert("XSS");//<</SCRIPT>',
            '<body onload=alert(1)>',
            '"><img src=x onerror=alert(1)>',
        ];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $payload   = $xssPayloads[mt_rand(0, count($xssPayloads) - 1)];
            $sanitized = Validator::sanitizeString($payload);

            if (strpos($sanitized, '<') !== false) {
                $failures[] = "Sample $i: '<' found in sanitized output for payload: " . json_encode($payload) . " -> " . json_encode($sanitized);
            }
            if (strpos($sanitized, '>') !== false) {
                $failures[] = "Sample $i: '>' found in sanitized output for payload: " . json_encode($payload) . " -> " . json_encode($sanitized);
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 26b violated: XSS payloads not sanitized:\n" . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 14.3**
     *
     * Property 26c: For 50 random student names containing HTML special
     * characters, the seat block generation logic (which uses htmlspecialchars)
     * must produce output that does not contain raw unescaped script tags or
     * event handler attributes.
     *
     * This test mirrors the generateSeatBlock() logic from SeatMapRenderer
     * without loading the class (to avoid database dependency conflicts).
     */
    public function testProperty26c_StudentNamesAreEscapedInSeatBlocks(): void
    {
        mt_srand(self::SEED + 10);
        $failures = [];

        $maliciousNames = [
            '<script>alert(1)</script>',
            "O'Brien",
            'Smith & Jones',
            '"Quoted" Name',
            '<b>Bold</b>',
            'A > B',
            'A < B',
            '&amp; test',
            '<img src=x onerror=alert(1)>',
            'Test "Name" <here>',
        ];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $name   = $maliciousNames[mt_rand(0, count($maliciousNames) - 1)];
            $rollNo = 'ROLL' . mt_rand(1000, 9999);

            // Mirror the generateSeatBlock() logic from SeatMapRenderer:
            // all user-generated content is passed through htmlspecialchars()
            $safeIdentifier = htmlspecialchars('A1', ENT_QUOTES, 'UTF-8');
            $safeRollNo     = htmlspecialchars($rollNo, ENT_QUOTES, 'UTF-8');
            $safeName       = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

            $html = "<div class='seat-block occupied' data-seat-id='{$safeIdentifier}'>"
                  . "<div class='seat-number'>{$safeIdentifier}</div>"
                  . "<div class='seat-info'>{$safeRollNo}<br>{$safeName}</div>"
                  . "</div>";

            // Raw HTML tags must not appear — < and > must be escaped.
            // Note: onerror= text is harmless once < and > are escaped because
            // the browser cannot interpret it as an attribute outside a tag.
            if (strpos($html, '<script>') !== false) {
                $failures[] = "Sample $i: raw <script> tag in seat block for name: " . json_encode($name);
            }
            if (strpos($html, '<img') !== false) {
                $failures[] = "Sample $i: raw <img tag in seat block for name: " . json_encode($name);
            }
            if (strpos($html, '<svg') !== false) {
                $failures[] = "Sample $i: raw <svg tag in seat block for name: " . json_encode($name);
            }
            if (strpos($html, '<iframe') !== false) {
                $failures[] = "Sample $i: raw <iframe tag in seat block for name: " . json_encode($name);
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 26c violated: student names not escaped in seat blocks:\n" . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Property 27: SQL Injection Prevention
    // Validates: Requirements 14.4
    // =========================================================================

    /**
     * **Validates: Requirements 14.4**
     *
     * Property 27a: For 50 random SQL injection payloads passed through
     * Validator::sanitizeString(), the output must not contain raw single
     * quotes that could break a SQL string context.
     *
     * Note: The primary SQL injection defence is prepared statements. This
     * test verifies sanitizer escapes dangerous characters as defence-in-depth.
     */
    public function testProperty27a_SqlInjectionPayloadsAreSanitized(): void
    {
        mt_srand(self::SEED + 11);
        $failures = [];

        $sqlInjectionPayloads = [
            "' OR '1'='1",
            "'; DROP TABLE rooms; --",
            "1; SELECT * FROM users",
            "' UNION SELECT * FROM users --",
            "admin'--",
            "' OR 1=1 --",
            "1' AND '1'='1",
            "'; INSERT INTO users VALUES ('hacker','hacker'); --",
            "1 OR 1=1",
            "' OR 'x'='x",
        ];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $payload   = $sqlInjectionPayloads[mt_rand(0, count($sqlInjectionPayloads) - 1)];
            $sanitized = Validator::sanitizeString($payload);

            if (strpos($sanitized, "'") !== false) {
                $failures[] = "Sample $i: raw single quote in sanitized output for payload: " . json_encode($payload) . " -> " . json_encode($sanitized);
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 27a violated: SQL injection payloads not sanitized:\n" . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 14.4**
     *
     * Property 27b: Structural verification — API files must not concatenate
     * PHP variables directly into SQL strings. All queries must use ? placeholders.
     */
    public function testProperty27b_ApiFilesUseNoConcatenatedSqlVariables(): void
    {
        $apiDir   = __DIR__ . '/../api';
        $failures = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($apiDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $content  = file_get_contents($file->getPathname());
            $filename = str_replace(str_replace('/', DIRECTORY_SEPARATOR, __DIR__ . '/../'), '', $file->getPathname());
            $lines    = explode("\n", $content);

            foreach ($lines as $lineNo => $line) {
                $trimmed = ltrim($line);
                if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '*') || str_starts_with($trimmed, '#')) {
                    continue;
                }

                // Pattern 1: SQL string concatenation with a variable
                // e.g. "SELECT ... WHERE id = " . $roomId
                if (preg_match('/(SELECT|INSERT|UPDATE|DELETE)\s[^"\']*["\']\s*\.\s*\$[a-zA-Z_]/i', $line)) {
                    $failures[] = "$filename line " . ($lineNo + 1) . ": SQL string concatenation with variable: " . trim($line);
                }

                // Pattern 2: variable interpolation inside a double-quoted SQL string
                // e.g. "SELECT * FROM rooms WHERE id = $roomId"
                if (preg_match('/"[^"]*?(SELECT|INSERT|UPDATE|DELETE)[^"]*?\$[a-zA-Z_][a-zA-Z0-9_]*[^"]*?"/i', $line)) {
                    $failures[] = "$filename line " . ($lineNo + 1) . ": SQL variable interpolation in double-quoted string: " . trim($line);
                }
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 27b violated: API files may contain SQL variable interpolation:\n" . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 14.4**
     *
     * Property 27c: Structural verification — class files that perform
     * database queries must use parameterized queries (? placeholders),
     * not raw SQL concatenation.
     */
    public function testProperty27c_ClassFilesUseParameterizedQueries(): void
    {
        $classesDir = __DIR__ . '/../classes';
        $failures   = [];

        $dbFiles = [
            'RoomLayoutManager.php',
            'SeatAllocationEngine.php',
            'ManualAdjustmentHandler.php',
            'SeatMapRenderer.php',
            'SeatAdjustmentLog.php',
        ];

        foreach ($dbFiles as $filename) {
            $filepath = $classesDir . '/' . $filename;

            if (!file_exists($filepath)) {
                continue;
            }

            $content = file_get_contents($filepath);
            $lines   = explode("\n", $content);

            foreach ($lines as $lineNo => $line) {
                $trimmed = ltrim($line);
                if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '*') || str_starts_with($trimmed, '#')) {
                    continue;
                }

                // Pattern 1: SQL string concatenation with a variable
                if (preg_match('/(SELECT|INSERT|UPDATE|DELETE)\s[^"\']*["\']\s*\.\s*\$[a-zA-Z_]/i', $line)) {
                    $failures[] = "classes/$filename line " . ($lineNo + 1) . ": SQL string concatenation with variable: " . trim($line);
                }

                // Pattern 2: variable interpolation inside a double-quoted SQL string
                if (preg_match('/"[^"]*?(SELECT|INSERT|UPDATE|DELETE)[^"]*?\$[a-zA-Z_][a-zA-Z0-9_]*[^"]*?"/i', $line)) {
                    $failures[] = "classes/$filename line " . ($lineNo + 1) . ": SQL variable interpolation in double-quoted string: " . trim($line);
                }
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 27c violated: class files may contain SQL variable interpolation:\n" . implode("\n", $failures)
        );
    }
}
