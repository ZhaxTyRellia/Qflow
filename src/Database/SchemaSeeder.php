<?php
declare(strict_types=1);

namespace Qflow\Database;

use PDO;

final class SchemaSeeder
{
    private const SCHEMA_VERSION = 2;

    private PDO $pdo;
    private array $config;

    public function __construct(PDO $pdo, array $config)
    {
        $this->pdo = $pdo;
        $this->config = $config;
    }

    public function ensureSchemaAndSeed(): void
    {
        $currentVersion = (int) $this->pdo->query('PRAGMA user_version')->fetchColumn();
        if ($currentVersion >= self::SCHEMA_VERSION) {
            return;
        }

        $this->createTables();
        $this->migrateTicketsTableIfNeeded();
        $this->seedDefaults();
        $this->pdo->exec('PRAGMA user_version = ' . self::SCHEMA_VERSION . ';');
    }

    private function createTables(): void
    {
        $this->pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS license_activation (
                id INTEGER PRIMARY KEY CHECK (id = 1),
                device_id TEXT NOT NULL,
                activate_key TEXT NOT NULL,
                activated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS settings (
                key TEXT PRIMARY KEY,
                value TEXT NOT NULL DEFAULT '',
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS services (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code TEXT NOT NULL UNIQUE,
                name TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                audio_counter TEXT NOT NULL DEFAULT 'Loket',
                color TEXT NOT NULL DEFAULT '#6366f1',
                is_active INTEGER NOT NULL DEFAULT 1,
                sort_order INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                full_name TEXT NOT NULL,
                role TEXT NOT NULL CHECK (role IN ('admin', 'staff')),
                service_id INTEGER NULL REFERENCES services(id) ON DELETE SET NULL,
                counter_number INTEGER NULL,
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS tickets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                queue_date TEXT NOT NULL,
                service_id INTEGER NOT NULL REFERENCES services(id) ON DELETE CASCADE,
                origin_service_id INTEGER NOT NULL REFERENCES services(id) ON DELETE CASCADE,
                prefix TEXT NOT NULL,
                number INTEGER NOT NULL,
                ticket_code TEXT NOT NULL,
                status TEXT NOT NULL CHECK (status IN ('waiting', 'serving', 'completed')) DEFAULT 'waiting',
                priority INTEGER NOT NULL DEFAULT 0,
                is_transferred INTEGER NOT NULL DEFAULT 0,
                transferred_from_service_id INTEGER NULL REFERENCES services(id) ON DELETE SET NULL,
                served_by_user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
                counter_label TEXT NULL,
                counter_audio TEXT NULL,
                counter_number INTEGER NULL,
                call_count INTEGER NOT NULL DEFAULT 0,
                first_called_at TEXT NULL,
                called_at TEXT NULL,
                completed_at TEXT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            );

            CREATE INDEX IF NOT EXISTS idx_tickets_queue
                ON tickets (queue_date, service_id, status, priority DESC, id ASC);

            CREATE INDEX IF NOT EXISTS idx_tickets_serving
                ON tickets (queue_date, status, called_at DESC);

            CREATE TABLE IF NOT EXISTS ticket_transfers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
                ticket_code TEXT NOT NULL,
                from_service_id INTEGER NOT NULL REFERENCES services(id) ON DELETE CASCADE,
                to_service_id INTEGER NOT NULL REFERENCES services(id) ON DELETE CASCADE,
                transferred_by_user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
                note TEXT NOT NULL DEFAULT '',
                created_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS call_events (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                queue_date TEXT NOT NULL,
                ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
                ticket_code TEXT NOT NULL,
                prefix TEXT NOT NULL,
                number INTEGER NOT NULL,
                service_id INTEGER NOT NULL REFERENCES services(id) ON DELETE CASCADE,
                service_name TEXT NOT NULL,
                counter_label TEXT NOT NULL,
                counter_audio TEXT NOT NULL,
                counter_number INTEGER NULL,
                event_type TEXT NOT NULL CHECK (event_type IN ('call', 'recall')),
                called_by_user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
                created_at TEXT NOT NULL
            );

            CREATE INDEX IF NOT EXISTS idx_call_events_date
                ON call_events (queue_date, id DESC);

            CREATE TABLE IF NOT EXISTS ad_videos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                filename TEXT NOT NULL,
                mime_type TEXT NOT NULL DEFAULT 'video/mp4',
                file_size INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                sort_order INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS user_sessions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                token_hash TEXT NOT NULL UNIQUE,
                device_label TEXT NOT NULL DEFAULT '',
                ip_address TEXT NOT NULL DEFAULT '',
                created_at TEXT NOT NULL,
                last_seen_at TEXT NOT NULL,
                expires_at TEXT NOT NULL
            );

            CREATE INDEX IF NOT EXISTS idx_user_sessions_user
                ON user_sessions (user_id, expires_at);
        SQL);
    }

    private function migrateTicketsTableIfNeeded(): void
    {
        $ddl = (string) $this->pdo->query("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'tickets'")->fetchColumn();
        if ($ddl === '') {
            return;
        }

        $cols = $this->pdo->query('PRAGMA table_info(tickets)')->fetchAll();
        $hasFirstCalledAt = false;
        foreach ($cols as $c) {
            if (($c['name'] ?? '') === 'first_called_at') {
                $hasFirstCalledAt = true;
                break;
            }
        }

        $hasSkippedConstraint = stripos($ddl, "'skipped'") !== false;
        if (!$hasSkippedConstraint && $hasFirstCalledAt) {
            return;
        }

        $firstCalledExpr = $hasFirstCalledAt ? 'COALESCE(first_called_at, called_at)' : 'called_at';

        $this->pdo->exec('PRAGMA foreign_keys = OFF;');
        try {
            $started = false;
            $this->pdo->exec('BEGIN IMMEDIATE');
            $started = true;
            try {
                $this->pdo->exec(<<<'SQL'
                    CREATE TABLE tickets_new (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        queue_date TEXT NOT NULL,
                        service_id INTEGER NOT NULL REFERENCES services(id) ON DELETE CASCADE,
                        origin_service_id INTEGER NOT NULL REFERENCES services(id) ON DELETE CASCADE,
                        prefix TEXT NOT NULL,
                        number INTEGER NOT NULL,
                        ticket_code TEXT NOT NULL,
                        status TEXT NOT NULL CHECK (status IN ('waiting', 'serving', 'completed')) DEFAULT 'waiting',
                        priority INTEGER NOT NULL DEFAULT 0,
                        is_transferred INTEGER NOT NULL DEFAULT 0,
                        transferred_from_service_id INTEGER NULL REFERENCES services(id) ON DELETE SET NULL,
                        served_by_user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
                        counter_label TEXT NULL,
                        counter_audio TEXT NULL,
                        counter_number INTEGER NULL,
                        call_count INTEGER NOT NULL DEFAULT 0,
                        first_called_at TEXT NULL,
                        called_at TEXT NULL,
                        completed_at TEXT NULL,
                        created_at TEXT NOT NULL,
                        updated_at TEXT NOT NULL
                    );
                SQL);

                $this->pdo->exec(<<<SQL
                    INSERT INTO tickets_new (
                        id, queue_date, service_id, origin_service_id, prefix, number, ticket_code,
                        status, priority, is_transferred, transferred_from_service_id, served_by_user_id,
                        counter_label, counter_audio, counter_number, call_count,
                        first_called_at, called_at, completed_at, created_at, updated_at
                    )
                    SELECT
                        id, queue_date, service_id, origin_service_id, prefix, number, ticket_code,
                        CASE WHEN status = 'skipped' THEN 'completed' ELSE status END,
                        priority, is_transferred, transferred_from_service_id, served_by_user_id,
                        counter_label, counter_audio, counter_number, call_count,
                        {$firstCalledExpr}, called_at, completed_at, created_at, updated_at
                    FROM tickets;
                SQL);

                $this->pdo->exec('DROP TABLE tickets;');
                $this->pdo->exec('ALTER TABLE tickets_new RENAME TO tickets;');
                $this->pdo->exec(<<<'SQL'
                    CREATE INDEX IF NOT EXISTS idx_tickets_queue
                        ON tickets (queue_date, service_id, status, priority DESC, id ASC);
                    CREATE INDEX IF NOT EXISTS idx_tickets_serving
                        ON tickets (queue_date, status, called_at DESC);
                SQL);
                $this->pdo->exec('COMMIT');
                $started = false;
            } catch (\Throwable $e) {
                if ($started) {
                    try {
                        $this->pdo->exec('ROLLBACK');
                    } catch (\Throwable $ignored) {
                    }
                }
                throw $e;
            }
        } finally {
            $this->pdo->exec('PRAGMA foreign_keys = ON;');
        }
    }

    private function seedDefaults(): void
    {
        $now = date('Y-m-d H:i:s');

        $defaultSettings = [
            'org_name'        => 'Nama Instansi Anda',
            'org_subtitle'    => 'Antrian Digital untuk Instansi Layanan Publik',
            'org_address'     => 'Jl. Pelayanan Terpadu No. 1, Indonesia',
            'org_logo'        => '',
            'running_text'    => 'Selamat datang. Silakan ambil nomor antrian pada anjungan tiket dan tunggu panggilan Anda pada layar antrian. Terima kasih.',
            'ticket_footer'   => 'Harap menunggu hingga nomor antrian Anda dipanggil.',
            'audio_volume'    => '1.0',
            'ad_volume'       => '0.65',
            'ad_duck_volume'  => '0.08',
            'auto_print'      => '0',
        ];

        $stmtSetting = $this->pdo->prepare(
            'INSERT OR IGNORE INTO settings (key, value, updated_at) VALUES (:k, :v, :t)'
        );
        foreach ($defaultSettings as $k => $v) {
            $stmtSetting->execute([':k' => $k, ':v' => $v, ':t' => $now]);
        }

        $userCount = (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($userCount === 0) {
            $adminHash = password_hash('admin123', PASSWORD_BCRYPT);
            $stmtUser = $this->pdo->prepare(
                'INSERT INTO users (username, password_hash, full_name, role, service_id, counter_number, is_active, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, 1, ?)'
            );
            $stmtUser->execute(['admin', $adminHash, 'Administrator', 'admin', null, null, $now]);
        }
    }

    public function resetFactory(bool $keepLicense = true): void
    {

        foreach ([$this->config['ads_dir'] ?? '', $this->config['corporate_dir'] ?? ''] as $dir) {
            if ($dir && is_dir($dir)) {
                foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                    if (is_file($file) && basename($file) !== '.gitkeep') {
                        @unlink($file);
                    }
                }
            }
        }

        $this->pdo->exec('PRAGMA foreign_keys = OFF;');
        $tables = ['user_sessions', 'call_events', 'ticket_transfers', 'tickets', 'ad_videos', 'users', 'services', 'settings'];
        if (!$keepLicense) {
            $tables[] = 'license_activation';
        }
        foreach ($tables as $t) {
            $this->pdo->exec("DROP TABLE IF EXISTS {$t};");
        }
        $this->pdo->exec('PRAGMA foreign_keys = ON;');
        $this->pdo->exec('PRAGMA user_version = 0;');

        $this->ensureSchemaAndSeed();
    }
}
