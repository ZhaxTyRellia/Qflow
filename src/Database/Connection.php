<?php
declare(strict_types=1);

namespace Qflow\Database;

use PDO;

final class Connection
{
    private static ?PDO $instance = null;

    public static function get(string $dbPath): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $dir = dirname($dbPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA busy_timeout = 15000;');
        $pdo->exec('PRAGMA synchronous = NORMAL;');
        $pdo->exec('PRAGMA temp_store = MEMORY;');
        $pdo->exec('PRAGMA cache_size = -8000;');

        self::$instance = $pdo;
        return $pdo;
    }

    public static function runWriteTransaction(PDO $pdo, callable $callback, int $maxRetries = 5): mixed
    {
        for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
            $started = false;
            try {
                $pdo->exec('BEGIN IMMEDIATE');
                $started = true;
                $result = $callback($pdo);
                $pdo->exec('COMMIT');
                $started = false;
                return $result;
            } catch (\Throwable $e) {
                if ($started) {
                    try {
                        $pdo->exec('ROLLBACK');
                    } catch (\Throwable $ignored) {
                    }
                }
                if ($e instanceof \PDOException && $attempt < $maxRetries - 1) {
                    $msg = strtolower($e->getMessage());
                    if (str_contains($msg, 'locked') || str_contains($msg, 'busy')) {
                        usleep(random_int(40000, 120000));
                        continue;
                    }
                }
                throw $e;
            }
        }

        throw new \RuntimeException('Gagal memperoleh kunci penulisan basis data.');
    }

    public static function resetInstance(): void
    {
        self::$instance = null;
    }
}
