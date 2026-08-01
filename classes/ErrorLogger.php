<?php
/**
 * ErrorLogger Utility Class
 * Centralizes error logging for database errors, validation failures,
 * and access control violations. All methods use error_log() internally.
 *
 * Requirements: 14.5, 16.6
 */
class ErrorLogger {

    /**
     * Log a database error with technical details.
     *
     * @param string      $context      Caller context (e.g. 'SeatAllocationEngine::executeWithRetry')
     * @param string      $errorMessage The exception or DB error message
     * @param string|null $query        Optional SQL query that caused the error
     */
    public static function logDatabaseError(string $context, string $errorMessage, ?string $query = null): void {
        $timestamp = date('Y-m-d H:i:s');
        $entry = "[{$timestamp}] [DB_ERROR] [{$context}] {$errorMessage}";
        if ($query !== null) {
            $entry .= " | Query: {$query}";
        }
        error_log($entry);
    }

    /**
     * Log a validation failure.
     *
     * @param string $context Caller context (e.g. 'api/seating/allocate')
     * @param string $field   The field that failed validation
     * @param mixed  $value   The value that was rejected
     * @param string $reason  Human-readable reason for the failure
     */
    public static function logValidationFailure(string $context, string $field, $value, string $reason): void {
        $timestamp = date('Y-m-d H:i:s');
        $encoded   = json_encode($value);
        error_log("[{$timestamp}] [VALIDATION_FAILURE] [{$context}] field={$field} value={$encoded} reason={$reason}");
    }

    /**
     * Log an access control violation.
     *
     * @param string $context      Caller context (e.g. 'api/seating/move-seat')
     * @param mixed  $userId       The user ID that attempted the action (may be null)
     * @param string $role         The role the user currently holds
     * @param string $requiredRole The role required to perform the action
     */
    public static function logAccessViolation(string $context, $userId, string $role, string $requiredRole): void {
        $timestamp = date('Y-m-d H:i:s');
        $uid       = $userId !== null ? (string) $userId : 'unauthenticated';
        error_log("[{$timestamp}] [ACCESS_VIOLATION] [{$context}] user_id={$uid} role={$role} required={$requiredRole}");
    }
}
?>
