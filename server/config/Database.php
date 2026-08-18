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

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $host = (string) Env::get('DB_HOST', '127.0.0.1');
            $port = (string) Env::get('DB_PORT', '3306');
            $dbName = (string) Env::get('DB_DATABASE', 'islamic_lms');
            $username = (string) Env::get('DB_USERNAME', 'root');
            $password = (string) Env::get('DB_PASSWORD', '');
            $charset = (string) Env::get('DB_CHARSET', 'utf8mb4');

            $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset={$charset}";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset} COLLATE " . (string) Env::get('DB_COLLATION', 'utf8mb4_unicode_ci')
            ];

            try {
                self::$connection = new PDO($dsn, $username, $password, $options);
            } catch (PDOException $e) {
                throw new RuntimeException("Database connection failed: " . $e->getMessage(), (int) $e->getCode(), $e);
            }
        }

        return self::$connection;
    }

    /**
     * Test connection without requiring the specific database to exist yet (tests MySQL server availability).
     * Tries TCP first, then falls back to Windows named pipe (XAMPP default on Windows).
     */
    public static function testServerConnection(): array
    {
        $host = (string) Env::get('DB_HOST', '127.0.0.1');
        $port = (string) Env::get('DB_PORT', '3306');
        $username = (string) Env::get('DB_USERNAME', 'root');
        $password = (string) Env::get('DB_PASSWORD', '');
        $charset = (string) Env::get('DB_CHARSET', 'utf8mb4');

        // 1. Try TCP/IP first
        $dsnTcp = "mysql:host={$host};port={$port};charset={$charset}";
        try {
            $pdo = new PDO($dsnTcp, $username, $password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT            => 3,
            ]);
            $version = $pdo->query('SELECT VERSION()')->fetchColumn();
            return [
                'connected' => true,
                'version'   => $version ?: 'Unknown MySQL Version',
                'message'   => 'MySQL server reachable via TCP/IP PDO',
            ];
        } catch (PDOException) {
            // Fall through to named pipe attempt
        }

        // 2. Fallback: Windows Named Pipe (XAMPP default — mysqld bound to \\.\pipe\MySQL)
        $dsnPipe = "mysql:unix_socket=\\\\.\\pipe\\MySQL;charset={$charset}";
        try {
            $pdo = new PDO($dsnPipe, $username, $password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $version = $pdo->query('SELECT VERSION()')->fetchColumn();
            return [
                'connected' => true,
                'version'   => $version ?: 'Unknown MySQL Version',
                'message'   => 'MySQL server reachable via Windows Named Pipe (XAMPP)',
            ];
        } catch (PDOException $e2) {
            return [
                'connected' => false,
                'version'   => null,
                'message'   => $e2->getMessage(),
            ];
        }
    }
}
