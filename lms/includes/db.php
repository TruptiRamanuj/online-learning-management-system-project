<?php
/**
 * Database Connection - MySQLi with prepared statements
 * Modify DB_HOST, DB_USER, DB_PASS, DB_NAME for your environment
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lms_db');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    error_log("DB Connection failed: " . $conn->connect_error);
    die(json_encode(['error' => 'Database connection failed. Please try again later.']));
}

// Set charset
$conn->set_charset('utf8mb4');

/**
 * Helper: run a prepared statement and return mysqli_stmt
 * Usage: $stmt = db_query($conn, "SELECT * FROM users WHERE id=?", "i", [$id]);
 */
function db_query(mysqli $conn, string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error . " | SQL: $sql");
        die("Database error. Please try again.");
    }
    if ($types && $params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

/**
 * Fetch all rows as associative array
 */
function db_fetch_all(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $stmt = db_query($conn, $sql, $types, $params);
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

/**
 * Fetch single row
 */
function db_fetch_one(mysqli $conn, string $sql, string $types = '', array $params = []): ?array
{
    $stmt = db_query($conn, $sql, $types, $params);
    $result = $stmt->get_result();
    return $result->fetch_assoc() ?: null;
}

/**
 * Insert and return last insert ID
 */
function db_insert(mysqli $conn, string $sql, string $types = '', array $params = []): int
{
    db_query($conn, $sql, $types, $params);
    return (int) $conn->insert_id;
}
