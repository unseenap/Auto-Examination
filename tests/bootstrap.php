<?php
/**
 * PHPUnit bootstrap for Visual Seat Allocation tests.
 *
 * Defines a Database stub BEFORE RoomLayoutManager is loaded, so that
 * RoomLayoutManager's `require_once 'Database.php'` is a no-op (the class
 * already exists) and no real DB connection is attempted.
 */

// Stub the Database class so RoomLayoutManager can be instantiated without
// a real database connection.
class Database
{
    public function __construct() {}
    public function getConnection() { return null; }
    public function fetchOne(string $sql, array $params = []) { return null; }
    public function fetchAll(string $sql, array $params = []) { return []; }
    public function insert(string $table, array $data) { return 0; }
    public function update(string $table, array $data, string $where, array $whereParams = []) { return 0; }
    public function delete(string $table, string $where, array $whereParams = []) { return 0; }
    public function query(string $sql, array $params = []) { return null; }
}
