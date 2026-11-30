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
        $pdo->exec('PRAGMA busy_timeout = 5000;');
        $pdo->exec('PRAGMA synchronous = NORMAL;');

        self::$instance = $pdo;
        return $pdo;
    }

    public static function resetInstance(): void
    {
        self::$instance = null;
    }
}
