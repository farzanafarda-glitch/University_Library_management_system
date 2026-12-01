<?php
require_once __DIR__ . '/config.php';

// Use classic error handling so callers can inspect $conn->error / $stmt->error.
mysqli_report(MYSQLI_REPORT_OFF);

/**
 * Simple mysqli database helper with prepared-statement support.
 */
class Database
{
    private static ?mysqli $connection = null;
    public static string $lastError = '';

    /** Connect (or reuse) to the application database. */
    public static function connect(): mysqli
    {
        if (self::$connection instanceof mysqli) {
            return self::$connection;
        }

        self::$lastError = '';
        $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

        if ($conn->connect_errno) {
            self::$lastError = $conn->connect_error;
            throw new RuntimeException('Database connection failed: ' . self::$lastError);
        }
        $conn->set_charset('utf8mb4');

        self::$connection = $conn;
        return $conn;
    }

    /** Connect to the MySQL server without selecting a database (used by setup.php). */
    public static function connectServer(): mysqli
    {
        self::$lastError = '';
        $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
        if ($conn->connect_errno) {
            self::$lastError = $conn->connect_error;
            throw new RuntimeException('MySQL server connection failed: ' . self::$lastError);
        }
        $conn->set_charset('utf8mb4');
        return $conn;
    }

    /** Check whether the application database exists and is reachable. */
    public static function isReady(): bool
    {
        try {
            $conn = self::connect();
            $result = $conn->query("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = '" . $conn->real_escape_string(DB_NAME) . "'");
            if ($result && (int)$result->fetch_assoc()['c'] > 0) {
                return true;
            }
            return false;
        } catch (Throwable $e) {
            self::$lastError = $e->getMessage();
            return false;
        }
    }

    private static function types(array $params): string
    {
        $types = '';
        foreach ($params as $value) {
            if (is_int($value)) {
                $types .= 'i';
            } elseif (is_float($value)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }
        return $types;
    }

    /** Run a prepared statement (SELECT). Returns array of associative rows. */
    public static function fetchAll(string $sql, array $params = []): array
    {
        $conn = self::connect();
        self::$lastError = '';
        if (empty($params)) {
            $result = $conn->query($sql);
            if (!$result) {
                self::$lastError = $conn->error;
                return [];
            }
            $rows = $result->fetch_all(MYSQLI_ASSOC);
            $result->free();
            return $rows ?: [];
        }

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            self::$lastError = $conn->error;
            return [];
        }
        $stmt->bind_param(self::types($params), ...$params);
        if (!$stmt->execute()) {
            self::$lastError = $stmt->error;
            $stmt->close();
            return [];
        }
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows ?: [];
    }

    /** Run a prepared statement (SELECT). Returns one associative row or null. */
    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $rows = self::fetchAll($sql, $params);
        return $rows[0] ?? null;
    }

    /** Run a prepared statement (SELECT). Returns a single scalar value. */
    public static function scalar(string $sql, array $params = [])
    {
        $row = self::fetchOne($sql, $params);
        return $row ? array_values($row)[0] : null;
    }

    /** Run a prepared statement (INSERT/UPDATE/DELETE). Returns true on success. */
    public static function execute(string $sql, array $params = []): bool
    {
        $conn = self::connect();
        self::$lastError = '';
        if (empty($params)) {
            if (!$conn->query($sql)) {
                self::$lastError = $conn->error;
                return false;
            }
            return true;
        }
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            self::$lastError = $conn->error;
            return false;
        }
        $stmt->bind_param(self::types($params), ...$params);
        $ok = $stmt->execute();
        if (!$ok) {
            self::$lastError = $stmt->error;
        }
        $stmt->close();
        return $ok;
    }

    public static function insertId(): int
    {
        return self::connect()->insert_id;
    }

    public static function affectedRows(): int
    {
        return self::connect()->affected_rows > 0 ? self::connect()->affected_rows : 0;
    }

    /** Escape a value for use inside a raw SQL string. */
    public static function escape($value): string
    {
        $v = $value === null ? '' : (string)$value;
        return self::connect()->real_escape_string($v);
    }
}
