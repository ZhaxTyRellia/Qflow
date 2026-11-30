<?php
declare(strict_types=1);

namespace Qflow\Controllers;

use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\UploadedFileInterface;
use Qflow\Database\Connection;
use Qflow\Database\SchemaSeeder;
use Qflow\Services\QueueService;
use Qflow\Services\ReportService;
use Qflow\Support\AudioMapper;

final class AdminApiController
{
    private PDO $pdo;
    private QueueService $queueService;
    private SchemaSeeder $seeder;
    private AudioMapper $audioMapper;
    private array $config;
    private ?ReportService $reportService;

    public function __construct(
        PDO $pdo,
        QueueService $queueService,
        SchemaSeeder $seeder,
        AudioMapper $audioMapper,
        array $config,
        ?ReportService $reportService = null
    ) {
        $this->pdo = $pdo;
        $this->queueService = $queueService;
        $this->seeder = $seeder;
        $this->audioMapper = $audioMapper;
        $this->config = $config;
        $this->reportService = $reportService;
    }

    public function overview(Request $request, Response $response): Response
    {
        $today = $this->queueService->today();

        $totals = $this->pdo->prepare(
            "SELECT
                COUNT(*) AS total_tickets,
                SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END) AS waiting,
                SUM(CASE WHEN status = 'serving' THEN 1 ELSE 0 END) AS serving,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed
             FROM tickets WHERE queue_date = ?"
        );
        $totals->execute([$today]);
        $stats = $totals->fetch() ?: ['total_tickets' => 0, 'waiting' => 0, 'serving' => 0, 'completed' => 0];

        $stmtTransfers = $this->pdo->prepare(
            'SELECT COUNT(*) FROM ticket_transfers WHERE date(created_at) = ?'
        );
        $stmtTransfers->execute([$today]);
        $transfersToday = (int) $stmtTransfers->fetchColumn();

        $perService = $this->pdo->prepare(
            "SELECT s.id, s.code, s.name, s.audio_counter, s.color, s.is_active,
                    (SELECT COUNT(*) FROM tickets t WHERE t.queue_date = :d1 AND t.service_id = s.id AND t.status = 'waiting') AS waiting,
                    (SELECT COUNT(*) FROM tickets t WHERE t.queue_date = :d2 AND t.service_id = s.id AND t.status = 'serving') AS serving,
                    (SELECT COUNT(*) FROM tickets t WHERE t.queue_date = :d3 AND t.service_id = s.id AND t.status = 'completed') AS completed,
                    (SELECT COUNT(*) FROM tickets t WHERE t.queue_date = :d4 AND t.origin_service_id = s.id) AS issued
             FROM services s
             ORDER BY s.sort_order ASC, s.id ASC"
        );
        $perService->execute([':d1' => $today, ':d2' => $today, ':d3' => $today, ':d4' => $today]);

        $recentTransfers = $this->pdo->prepare(
            'SELECT tr.id, tr.ticket_code, tr.note, tr.created_at,
                    sf.name AS from_service, st.name AS to_service, u.full_name AS staff_name
             FROM ticket_transfers tr
             JOIN services sf ON sf.id = tr.from_service_id
             JOIN services st ON st.id = tr.to_service_id
             LEFT JOIN users u ON u.id = tr.transferred_by_user_id
             WHERE date(tr.created_at) = ?
             ORDER BY tr.id DESC LIMIT 15'
        );
        $recentTransfers->execute([$today]);

        return $this->json($response, [
            'ok' => true,
            'data' => [
                'date'             => $today,
                'stats'            => [
                    'total_tickets' => (int) ($stats['total_tickets'] ?? 0),
                    'waiting'       => (int) ($stats['waiting'] ?? 0),
                    'serving'       => (int) ($stats['serving'] ?? 0),
                    'completed'     => (int) ($stats['completed'] ?? 0),
                    'transfers'     => $transfersToday,
                ],
                'per_service'      => $perService->fetchAll(),
                'recent_transfers' => $recentTransfers->fetchAll(),
            ],
        ]);
    }

    public function listServices(Request $request, Response $response): Response
    {
        $rows = $this->pdo->query('SELECT * FROM services ORDER BY sort_order ASC, id ASC')->fetchAll();
        return $this->json($response, [
            'ok'             => true,
            'services'       => $rows,
            'counter_voices' => $this->audioMapper->listCounterVoices(),
        ]);
    }

    public function saveService(Request $request, Response $response): Response
    {
        $b = (array) ($request->getParsedBody() ?? []);
        $id = (int) ($b['id'] ?? 0);
        $code = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string) ($b['code'] ?? '')), 0, 1));
        $name = trim((string) ($b['name'] ?? ''));
        $description = trim((string) ($b['description'] ?? ''));
        $audioCounter = trim((string) ($b['audio_counter'] ?? 'Loket'));
        $color = trim((string) ($b['color'] ?? '#6366f1'));
        $isActive = isset($b['is_active']) ? ((int) $b['is_active'] ? 1 : 0) : 1;
        $sortOrder = (int) ($b['sort_order'] ?? 0);

        if ($code === '' || $name === '') {
            return $this->json($response, ['ok' => false, 'message' => 'Kode huruf (A-Z) dan Nama Layanan wajib diisi.'], 422);
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $color = '#6366f1';
        }

        try {
            if ($id > 0) {
                $stmt = $this->pdo->prepare(
                    'UPDATE services SET code = ?, name = ?, description = ?, audio_counter = ?, color = ?, is_active = ?, sort_order = ? WHERE id = ?'
                );
                $stmt->execute([$code, $name, $description, $audioCounter, $color, $isActive, $sortOrder, $id]);
                return $this->json($response, ['ok' => true, 'message' => 'Layanan berhasil diperbarui.']);
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO services (code, name, description, audio_counter, color, is_active, sort_order, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$code, $name, $description, $audioCounter, $color, $isActive, $sortOrder, date('Y-m-d H:i:s')]);
            return $this->json($response, ['ok' => true, 'message' => 'Layanan baru berhasil ditambahkan.'], 201);
        } catch (\PDOException $e) {
            return $this->json($response, ['ok' => false, 'message' => 'Kode huruf layanan sudah digunakan. Pilih huruf A-Z lain.'], 409);
        }
    }

    public function deleteService(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $stmt = $this->pdo->prepare('DELETE FROM services WHERE id = ?');
        $stmt->execute([$id]);
        return $this->json($response, ['ok' => true, 'message' => 'Layanan berhasil dihapus.']);
    }

    public function listUsers(Request $request, Response $response): Response
    {
        $rows = $this->pdo->query(
            'SELECT u.id, u.username, u.full_name, u.role, u.service_id, u.counter_number, u.is_active, u.created_at,
                    s.code AS service_code, s.name AS service_name, s.audio_counter
             FROM users u
             LEFT JOIN services s ON s.id = u.service_id
             ORDER BY u.role ASC, u.id ASC'
        )->fetchAll();
        return $this->json($response, ['ok' => true, 'users' => $rows]);
    }

    public function saveUser(Request $request, Response $response): Response
    {
        $b = (array) ($request->getParsedBody() ?? []);
        $id = (int) ($b['id'] ?? 0);
        $username = trim((string) ($b['username'] ?? ''));
        $fullName = trim((string) ($b['full_name'] ?? ''));
        $password = (string) ($b['password'] ?? '');
        $role = (($b['role'] ?? 'staff') === 'admin') ? 'admin' : 'staff';
        $serviceId = ($role === 'staff' && !empty($b['service_id'])) ? (int) $b['service_id'] : null;
        $counterNumber = ($role === 'staff' && isset($b['counter_number']) && $b['counter_number'] !== '' && $b['counter_number'] !== null)
            ? max(1, min(999, (int) $b['counter_number']))
            : null;
        $isActive = isset($b['is_active']) ? ((int) $b['is_active'] ? 1 : 0) : 1;

        if ($username === '' || $fullName === '') {
            return $this->json($response, ['ok' => false, 'message' => 'Nama pengguna dan nama lengkap wajib diisi.'], 422);
        }
        if ($role === 'staff' && $serviceId === null) {
            return $this->json($response, ['ok' => false, 'message' => 'Petugas wajib ditugaskan ke salah satu layanan.'], 422);
        }

        try {
            if ($id > 0) {
                if ($password !== '') {
                    $stmt = $this->pdo->prepare(
                        'UPDATE users SET username = ?, password_hash = ?, full_name = ?, role = ?, service_id = ?, counter_number = ?, is_active = ? WHERE id = ?'
                    );
                    $stmt->execute([$username, password_hash($password, PASSWORD_BCRYPT), $fullName, $role, $serviceId, $counterNumber, $isActive, $id]);
                } else {
                    $stmt = $this->pdo->prepare(
                        'UPDATE users SET username = ?, full_name = ?, role = ?, service_id = ?, counter_number = ?, is_active = ? WHERE id = ?'
                    );
                    $stmt->execute([$username, $fullName, $role, $serviceId, $counterNumber, $isActive, $id]);
                }
                return $this->json($response, ['ok' => true, 'message' => 'Data pengguna berhasil diperbarui.']);
            }

            if (strlen($password) < 4) {
                return $this->json($response, ['ok' => false, 'message' => 'Kata sandi minimal terdiri atas 4 karakter.'], 422);
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO users (username, password_hash, full_name, role, service_id, counter_number, is_active, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$username, password_hash($password, PASSWORD_BCRYPT), $fullName, $role, $serviceId, $counterNumber, $isActive, date('Y-m-d H:i:s')]);
            return $this->json($response, ['ok' => true, 'message' => 'Pengguna baru berhasil ditambahkan.'], 201);
        } catch (\PDOException $e) {
            return $this->json($response, ['ok' => false, 'message' => 'Nama pengguna sudah terdaftar.'], 409);
        }
    }

    public function deleteUser(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $me = $request->getAttribute('auth_user');
        if ($id === (int) $me['id']) {
            return $this->json($response, ['ok' => false, 'message' => 'Tidak dapat menghapus akun Anda sendiri.'], 400);
        }

        $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $this->json($response, ['ok' => true, 'message' => 'Pengguna berhasil dihapus.']);
    }

    public function getSettings(Request $request, Response $response): Response
    {
        return $this->json($response, ['ok' => true, 'settings' => $this->queueService->getSettings()]);
    }

    public function saveSettings(Request $request, Response $response): Response
    {
        $b = (array) ($request->getParsedBody() ?? []);
        $allowed = ['org_name', 'org_subtitle', 'org_address', 'running_text', 'ticket_footer', 'audio_volume', 'ad_volume', 'ad_duck_volume', 'auto_print'];
        $now = date('Y-m-d H:i:s');

        $stmt = $this->pdo->prepare(
            'INSERT INTO settings (key, value, updated_at) VALUES (:k, :v, :t)
             ON CONFLICT(key) DO UPDATE SET value = excluded.value, updated_at = excluded.updated_at'
        );
        foreach ($allowed as $k) {
            if (array_key_exists($k, $b)) {
                $stmt->execute([':k' => $k, ':v' => trim((string) $b[$k]), ':t' => $now]);
            }
        }

        return $this->json($response, ['ok' => true, 'message' => 'Pengaturan instansi berhasil disimpan.']);
    }

    public function uploadCorporateLogo(Request $request, Response $response): Response
    {
        $files = $request->getUploadedFiles();

        $file = $files['logo'] ?? null;

        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            return $this->json($response, ['ok' => false, 'message' => 'Berkas logo tidak sesuai atau gagal diunggah.'], 422);
        }

        $ext = strtolower(pathinfo((string) $file->getClientFilename(), PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'svg'], true)) {
            return $this->json($response, ['ok' => false, 'message' => 'Format gambar logo tidak didukung.'], 422);
        }

        $dir = $this->config['corporate_dir'];
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $old) {
            if (is_file($old)) {
                @unlink($old);
            }
        }

        $filename = 'corporate_' . time() . '.' . $ext;
        $file->moveTo($dir . DIRECTORY_SEPARATOR . $filename);
        $relPath = 'assets/uploads/corporate/' . $filename;

        $stmt = $this->pdo->prepare(
            'INSERT INTO settings (key, value, updated_at) VALUES (\'org_logo\', :v, :t)
             ON CONFLICT(key) DO UPDATE SET value = excluded.value, updated_at = excluded.updated_at'
        );
        $stmt->execute([':v' => $relPath, ':t' => date('Y-m-d H:i:s')]);

        return $this->json($response, [
            'ok'      => true,
            'message' => 'Logo instansi berhasil diunggah.',
            'logo'    => $relPath,
        ]);
    }

    public function deleteCorporateLogo(Request $request, Response $response): Response
    {
        $dir = $this->config['corporate_dir'];
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $old) {
            if (is_file($old)) {
                @unlink($old);
            }
        }
        $stmt = $this->pdo->prepare("UPDATE settings SET value = '', updated_at = ? WHERE key = 'org_logo'");
        $stmt->execute([date('Y-m-d H:i:s')]);

        return $this->json($response, ['ok' => true, 'message' => 'Logo instansi dihapus.']);
    }

    public function listAds(Request $request, Response $response): Response
    {
        $rows = $this->pdo->query('SELECT * FROM ad_videos ORDER BY sort_order ASC, id DESC')->fetchAll();
        return $this->json($response, ['ok' => true, 'videos' => $rows]);
    }

    public function uploadAd(Request $request, Response $response): Response
    {
        $files = $request->getUploadedFiles();
        $body = (array) ($request->getParsedBody() ?? []);

        $file = $files['video'] ?? null;

        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            return $this->json($response, ['ok' => false, 'message' => 'Video gagal diunggah. Pastikan ukuran berkas tidak melebihi batas unggahan.'], 422);
        }

        $origName = (string) $file->getClientFilename();
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedExt = ['mp4', 'webm', 'ogg', 'mov', 'm4v'];
        if (!in_array($ext, $allowedExt, true)) {
            return $this->json($response, ['ok' => false, 'message' => 'Format berkas video tidak didukung.'], 422);
        }

        $dir = $this->config['ads_dir'];
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $safeName = 'ad_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $target = $dir . DIRECTORY_SEPARATOR . $safeName;
        $file->moveTo($target);

        $title = trim((string) ($body['title'] ?? ''));
        if ($title === '') {
            $title = pathinfo($origName, PATHINFO_FILENAME);
        }

        $mimeMap = ['mp4' => 'video/mp4', 'webm' => 'video/webm', 'ogg' => 'video/ogg', 'mov' => 'video/mp4', 'm4v' => 'video/mp4'];
        $mime = $mimeMap[$ext] ?? 'video/mp4';
        $size = is_file($target) ? (int) filesize($target) : (int) $file->getSize();

        $stmt = $this->pdo->prepare(
            'INSERT INTO ad_videos (title, filename, mime_type, file_size, is_active, sort_order, created_at)
             VALUES (?, ?, ?, ?, 1, 0, ?)'
        );
        $stmt->execute([$title, $safeName, $mime, $size, date('Y-m-d H:i:s')]);

        return $this->json($response, ['ok' => true, 'message' => 'Video iklan berhasil diunggah.'], 201);
    }

    public function deleteAd(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $stmt = $this->pdo->prepare('SELECT filename FROM ad_videos WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row) {
            $file = $this->config['ads_dir'] . DIRECTORY_SEPARATOR . basename($row['filename']);
            if (is_file($file)) {
                @unlink($file);
            }
            $del = $this->pdo->prepare('DELETE FROM ad_videos WHERE id = ?');
            $del->execute([$id]);
        }

        return $this->json($response, ['ok' => true, 'message' => 'Video iklan berhasil dihapus.']);
    }

    public function callerState(Request $request, Response $response): Response
    {
        $user = $request->getAttribute('auth_user');
        $params = $request->getQueryParams();
        $serviceId = max(0, (int) ($params['service_id'] ?? 0));

        return $this->json($response, [
            'ok'   => true,
            'data' => $this->queueService->getAdminCallerState($user, $serviceId),
        ]);
    }

    public function callerCall(Request $request, Response $response): Response
    {
        $user = $request->getAttribute('auth_user');
        $b = (array) ($request->getParsedBody() ?? []);
        $serviceId = (int) ($b['service_id'] ?? 0);
        $counterAudio = trim((string) ($b['counter_audio'] ?? ''));
        $counterNumber = (isset($b['counter_number']) && $b['counter_number'] !== '' && $b['counter_number'] !== null)
            ? (int) $b['counter_number']
            : null;

        try {
            $result = $this->queueService->adminCallNext($user, $serviceId, $counterAudio, $counterNumber);
            return $this->json($response, array_merge(['ok' => true], $result));
        } catch (\Throwable $e) {
            return $this->json($response, ['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function callerRecall(Request $request, Response $response): Response
    {
        $user = $request->getAttribute('auth_user');
        $b = (array) ($request->getParsedBody() ?? []);
        $counterAudio = trim((string) ($b['counter_audio'] ?? ''));
        $counterNumber = (isset($b['counter_number']) && $b['counter_number'] !== '' && $b['counter_number'] !== null)
            ? (int) $b['counter_number']
            : null;

        try {
            $result = $this->queueService->adminRecallCurrent($user, $counterAudio, $counterNumber);
            return $this->json($response, array_merge(['ok' => true], $result));
        } catch (\Throwable $e) {
            return $this->json($response, ['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function callerTransfer(Request $request, Response $response): Response
    {
        $user = $request->getAttribute('auth_user');
        $b = (array) ($request->getParsedBody() ?? []);
        $targetServiceId = (int) ($b['target_service_id'] ?? 0);
        $note = (string) ($b['note'] ?? '');

        try {
            $result = $this->queueService->adminTransferCurrent($user, $targetServiceId, $note);
            return $this->json($response, array_merge(['ok' => true], $result));
        } catch (\Throwable $e) {
            return $this->json($response, ['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function reportPreview(Request $request, Response $response): Response
    {
        if ($this->reportService === null) {
            return $this->json($response, ['ok' => false, 'message' => 'Layanan laporan belum tersedia.'], 500);
        }

        try {
            $data = $this->reportService->buildReport($request->getQueryParams());
            return $this->json($response, ['ok' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->json($response, ['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function queueStorageInfo(Request $request, Response $response): Response
    {
        $tickets = (int) $this->pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn();
        $calls = (int) $this->pdo->query('SELECT COUNT(*) FROM call_events')->fetchColumn();
        $transfers = (int) $this->pdo->query('SELECT COUNT(*) FROM ticket_transfers')->fetchColumn();
        $dates = $this->pdo->query('SELECT MIN(queue_date) AS first_date, MAX(queue_date) AS last_date FROM tickets')->fetch() ?: [];

        return $this->json($response, [
            'ok'   => true,
            'data' => [
                'total_tickets'   => $tickets,
                'total_calls'     => $calls,
                'total_transfers' => $transfers,
                'first_date'      => $dates['first_date'] ?? null,
                'last_date'       => $dates['last_date'] ?? null,
                'storage_bytes'   => $this->computeStorageBytes(),
            ],
        ]);
    }

    public function purgeAllQueueHistory(Request $request, Response $response): Response
    {
        $deletedTickets = 0;

        try {
            $deletedTickets = (int) Connection::runWriteTransaction($this->pdo, function (PDO $pdo): int {
                $count = (int) $pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn();
                $pdo->exec('DELETE FROM call_events');
                $pdo->exec('DELETE FROM ticket_transfers');
                $pdo->exec('DELETE FROM tickets');

                $hasSeq = (int) $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='sqlite_sequence'")->fetchColumn();
                if ($hasSeq > 0) {
                    $pdo->exec("DELETE FROM sqlite_sequence WHERE name IN ('tickets', 'ticket_transfers', 'call_events')");
                }
                return $count;
            });
        } catch (\Throwable $e) {
            return $this->json($response, ['ok' => false, 'message' => 'Gagal membersihkan riwayat antrian.'], 500);
        }

        try {
            $this->pdo->exec('VACUUM');
            $this->pdo->exec('PRAGMA wal_checkpoint(TRUNCATE)');
        } catch (\Throwable $e) {
        }

        return $this->json($response, [
            'ok'              => true,
            'deleted_tickets' => $deletedTickets,
            'storage_bytes'   => $this->computeStorageBytes(),
            'message'         => 'Seluruh riwayat antrian berhasil dibersihkan dari nol dan ruang penyimpanan telah dipadatkan.',
        ]);
    }

    private function computeStorageBytes(): int
    {
        $dbPath = (string) ($this->config['db_path'] ?? '');
        if ($dbPath === '') {
            return 0;
        }
        $bytes = 0;
        foreach ([$dbPath, $dbPath . '-wal', $dbPath . '-shm'] as $f) {
            if (is_file($f)) {
                $bytes += (int) filesize($f);
            }
        }
        return $bytes;
    }

    public function resetTodayQueue(Request $request, Response $response): Response
    {
        $today = $this->queueService->today();
        Connection::runWriteTransaction($this->pdo, function (PDO $pdo) use ($today): void {
            $pdo->prepare('DELETE FROM call_events WHERE queue_date = ?')->execute([$today]);
            $pdo->prepare('DELETE FROM ticket_transfers WHERE date(created_at) = ?')->execute([$today]);
            $pdo->prepare('DELETE FROM tickets WHERE queue_date = ?')->execute([$today]);
        });

        return $this->json($response, ['ok' => true, 'message' => 'Nomor antrian hari ini berhasil diatur ulang ke nol.']);
    }

    public function resetFactory(Request $request, Response $response): Response
    {
        $b = (array) ($request->getParsedBody() ?? []);
        $confirm = strtoupper(trim((string) ($b['confirm'] ?? '')));
        if ($confirm !== 'RESET') {
            return $this->json($response, ['ok' => false, 'message' => 'Ketik RESET untuk mengonfirmasi pengaturan ulang pabrik.'], 422);
        }

        $keepLicense = !isset($b['wipe_license']) || !((bool) $b['wipe_license']);
        $this->seeder->resetFactory($keepLicense);

        return $this->json($response, [
            'ok'           => true,
            'keep_license' => $keepLicense,
            'message'      => 'Pengaturan ulang pabrik berhasil. Seluruh data dan pengaturan telah dikembalikan ke kondisi awal.',
        ]);
    }

    private function json(Response $response, array $payload, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withStatus($status)->withHeader('Content-Type', 'application/json');
    }
}
