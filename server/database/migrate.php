<?php
/**
 * ============================================================
 * Islamic Online Learning Platform
 * Database Migration Runner (CLI)
 * ============================================================
 * Usage:
 *   php server/database/migrate.php          — run all pending migrations
 *   php server/database/migrate.php --seed   — also run seeds
 *   php server/database/migrate.php --status — show migration status
 *
 * Run from the project ROOT directory.
 * ============================================================
 */
declare(strict_types=1);

define('PROJECT_ROOT', dirname(__DIR__, 2));

// Load helpers
require_once PROJECT_ROOT . '/server/helpers/Env.php';

use App\Helpers\Env;

Env::load(PROJECT_ROOT . '/server/.env');

// ---------- Configuration ----------
$host      = Env::get('DB_HOST',      '127.0.0.1');
$port      = Env::get('DB_PORT',      '3306');
$username  = Env::get('DB_USERNAME',  'root');
$password  = Env::get('DB_PASSWORD',  '');
$charset   = Env::get('DB_CHARSET',   'utf8mb4');

$migrationsDir = __DIR__ . '/migrations';
$seedsDir      = __DIR__ . '/seeds';
$runSeeds      = in_array('--seed',   $argv ?? [], true);
$statusOnly    = in_array('--status', $argv ?? [], true);

// ---------- Connect (TCP then Named Pipe) ----------
$pdo = connectMysql($host, $port, $username, $password, $charset);

// ---------- Bootstrap database ----------
$pdo->exec("CREATE DATABASE IF NOT EXISTS `islamic_learning_platform`
            CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `islamic_learning_platform`");

// ---------- Bootstrap migrations table ----------
$pdo->exec("CREATE TABLE IF NOT EXISTS `migrations` (
    `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `filename`    VARCHAR(200)      NOT NULL,
    `batch`       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `executed_at` DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_migrations_filename` (`filename`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// ---------- Status mode ----------
if ($statusOnly) {
    printStatus($pdo, $migrationsDir, $seedsDir);
    exit(0);
}

// ---------- Run migrations ----------
$batch = nextBatch($pdo);
runDirectory($pdo, $migrationsDir, $batch, 'MIGRATION');

// ---------- Run seeds ----------
if ($runSeeds) {
    runDirectory($pdo, $seedsDir, $batch, 'SEED');
}

out("\n✅ Done.\n", 'green');

// ====================================================================
// FUNCTIONS
// ====================================================================

function connectMysql(string $host, string $port, string $user, string $pass, string $charset): PDO
{
    $opts = [
        PDO::ATTR_ERRMODE                  => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE       => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
    ];

    // Try TCP
    try {
        return new PDO("mysql:host={$host};port={$port};charset={$charset}", $user, $pass, $opts);
    } catch (PDOException) {}

    // Try Windows Named Pipe (XAMPP)
    try {
        return new PDO("mysql:unix_socket=\\\\.\\pipe\\MySQL;charset={$charset}", $user, $pass, $opts);
    } catch (PDOException $e) {
        die(out("❌ Cannot connect to MySQL: " . $e->getMessage() . "\n", 'red'));
    }
}

function runDirectory(PDO $pdo, string $dir, int $batch, string $type): void
{
    if (!is_dir($dir)) {
        out("  [SKIP] Directory not found: {$dir}\n", 'yellow');
        return;
    }

    $files = glob($dir . '/*.sql');
    sort($files);

    if (empty($files)) {
        out("  [SKIP] No SQL files found in {$dir}\n", 'yellow');
        return;
    }

    out("\n📂 Running {$type}S from: " . basename($dir) . "\n");

    foreach ($files as $filePath) {
        $filename = basename($filePath);

        // Check if already run
        $stmt = $pdo->prepare("SELECT id FROM `migrations` WHERE `filename` = ?");
        $stmt->execute([$filename]);
        $already = $stmt->fetch();
        $stmt->closeCursor();
        if ($already) {
            out("  [SKIP]  {$filename} (already executed)\n", 'yellow');
            continue;
        }

        out("  [RUN]   {$filename} ... ");

        try {
            $sql = file_get_contents($filePath);
            // Strip full-line comments before splitting
            $sql = removeLineComments($sql);
            $statements = splitSql($sql);

            foreach ($statements as $statement) {
                $s = trim($statement);
                if ($s !== '') {
                    $pdo->exec($s);
                }
            }

            // Record as executed
            $ins = $pdo->prepare("INSERT IGNORE INTO `migrations` (`filename`, `batch`) VALUES (?, ?)");
            $ins->execute([$filename, $batch]);

            out("✅ OK\n", 'green');
        } catch (PDOException $e) {
            out("❌ FAILED\n", 'red');
            out("     Error: " . $e->getMessage() . "\n", 'red');
        }
    }
}

function nextBatch(PDO $pdo): int
{
    $result = $pdo->query("SELECT MAX(batch) as max_batch FROM `migrations`")->fetch();
    return ($result['max_batch'] ?? 0) + 1;
}

function printStatus(PDO $pdo, string $migrationsDir, string $seedsDir): void
{
    out("\n📋 MIGRATION STATUS\n");
    out(str_repeat('─', 60) . "\n");

    $executed = $pdo->query("SELECT filename, batch, executed_at FROM `migrations` ORDER BY id")
                    ->fetchAll();
    $executedNames = array_column($executed, 'filename');

    $allFiles = array_merge(
        glob($migrationsDir . '/*.sql') ?: [],
        glob($seedsDir . '/*.sql') ?: []
    );
    sort($allFiles);

    foreach ($allFiles as $file) {
        $name = basename($file);
        if (in_array($name, $executedNames, true)) {
            $row = array_values(array_filter($executed, fn($r) => $r['filename'] === $name))[0];
            out("  ✅ {$name} (batch {$row['batch']}, {$row['executed_at']})\n", 'green');
        } else {
            out("  ⏳ {$name} (pending)\n", 'yellow');
        }
    }
}

/**
 * Remove full-line SQL comments (-- ...) to prevent apostrophe-in-comment splitting bugs.
 * Preserves blank lines and inline code.
 */
function removeLineComments(string $sql): string
{
    $lines  = explode("\n", $sql);
    $result = [];
    foreach ($lines as $line) {
        $trimmed = ltrim($line);
        // Skip full-line comments and blank lines
        if (str_starts_with($trimmed, '--')) {
            continue;
        }
        $result[] = $line;
    }
    return implode("\n", $result);
}

/**
 * Split SQL on semicolons, respecting single-quoted strings.
 */
function splitSql(string $sql): array
{
    $statements = [];
    $current    = '';
    $inString   = false;
    $strChar    = '';
    $len        = strlen($sql);

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];

        if ($inString) {
            $current .= $ch;
            if ($ch === $strChar && ($i === 0 || $sql[$i - 1] !== '\\')) {
                $inString = false;
            }
        } elseif ($ch === "'" || $ch === '"' || $ch === '`') {
            $inString = true;
            $strChar  = $ch;
            $current .= $ch;
        } elseif ($ch === ';') {
            $statements[] = trim($current);
            $current = '';
        } else {
            $current .= $ch;
        }
    }
    if (trim($current) !== '') {
        $statements[] = trim($current);
    }
    return $statements;
}

function out(string $msg, string $color = 'default'): string
{
    $colors = [
        'green'  => "\033[32m",
        'yellow' => "\033[33m",
        'red'    => "\033[31m",
        'cyan'   => "\033[36m",
        'default'=> "\033[0m",
    ];
    $reset = "\033[0m";
    $prefix = $colors[$color] ?? '';
    echo $prefix . $msg . $reset;
    return $msg;
}
