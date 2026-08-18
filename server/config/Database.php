<?php
declare(strict_types=1);

namespace App\Config;

use App\Helpers\Env;
use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $connection = null;

    /**
     * Get the shared PDO connection.
     * Tries TCP/IP first; falls back to Windows Named Pipe (XAMPP default).
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $host     = (string) Env::get('DB_HOST', '127.0.0.1');
            $port     = (string) Env::get('DB_PORT', '3306');
            $dbName   = (string) Env::get('DB_DATABASE', 'islamic_learning_platform');
            $username = (string) Env::get('DB_USERNAME', 'root');
            $password = (string) Env::get('DB_PASSWORD', '');
            $charset  = (string) Env::get('DB_CHARSET', 'utf8mb4');
            $collation = (string) Env::get('DB_COLLATION', 'utf8mb4_unicode_ci');

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset} COLLATE {$collation}",
            ];

            // 1. Try TCP/IP first (production, Docker, Linux, etc.)
            try {
                $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset={$charset}";
                self::$connection = new PDO($dsn, $username, $password, $options);
                return self::$connection;
            } catch (PDOException) {
                // Fall through to named pipe (XAMPP Windows default)
            }

            // 2. Fallback: Windows Named Pipe (XAMPP/MariaDB default on Windows)
            try {
                $dsnPipe = "mysql:unix_socket=\\\\.\\pipe\\MySQL;dbname={$dbName};charset={$charset}";
                self::$connection = new PDO($dsnPipe, $username, $password, $options);
                return self::$connection;
            } catch (PDOException $e) {
                throw new RuntimeException(
                    "Database connection failed (tried TCP and Named Pipe): " . $e->getMessage(),
                    (int) $e->getCode(),
                    $e
                );
            }
        }

        return self::$connection;
    }

    /**
     * Reset the singleton (useful for testing).
     */
    public static function reset(): void
    {
        self::$connection = null;
    }

    /**
     * Test server connectivity without requiring the target database to exist.
     * Tries TCP/IP first, then Windows Named Pipe (XAMPP default).
     */
    public static function testServerConnection(): array
    {
        $host     = (string) Env::get('DB_HOST', '127.0.0.1');
        $port     = (string) Env::get('DB_PORT', '3306');
        $username = (string) Env::get('DB_USERNAME', 'root');
        $password = (string) Env::get('DB_PASSWORD', '');
        $charset  = (string) Env::get('DB_CHARSET', 'utf8mb4');

        $baseOptions = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        // 1. TCP/IP
        try {
            $pdo     = new PDO("mysql:host={$host};port={$port};charset={$charset}", $username, $password, $baseOptions);
            $version = $pdo->query('SELECT VERSION()')->fetchColumn();
            return ['connected' => true, 'version' => $version ?: 'Unknown', 'message' => 'MySQL reachable via TCP/IP'];
        } catch (PDOException) {
            // continue
        }

        // 2. Windows Named Pipe
        try {
            $pdo     = new PDO("mysql:unix_socket=\\\\.\\pipe\\MySQL;charset={$charset}", $username, $password, $baseOptions);
            $version = $pdo->query('SELECT VERSION()')->fetchColumn();
            return ['connected' => true, 'version' => $version ?: 'Unknown', 'message' => 'MySQL reachable via Windows Named Pipe (XAMPP)'];
        } catch (PDOException $e) {
            return ['connected' => false, 'version' => null, 'message' => $e->getMessage()];
        }
    }
}
