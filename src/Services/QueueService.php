<?php
declare(strict_types=1);

namespace Qflow\Services;

use PDO;
use Qflow\Database\Connection;
use Qflow\Support\AudioMapper;
use RuntimeException;

final class QueueService
{
    public const MAX_RECALL_COUNT = 3;
    private const WAITING_LIST_LIMIT = 200;

    private PDO $pdo;
    private AudioMapper $audioMapper;

    public function __construct(PDO $pdo, AudioMapper $audioMapper)
    {
        $this->pdo = $pdo;
        $this->audioMapper = $audioMapper;
    }

    public function today(): string
    {
        return date('Y-m-d');
    }

    public function getSettings(): array
    {
        $rows = $this->pdo->query('SELECT key, value FROM settings')->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $out[$r['key']] = $r['value'];
        }
        return $out;
    }

    public function getActiveServicesWithCounts(): array
    {
        $today = $this->today();
        $stmt = $this->pdo->prepare(
            "SELECT s.*,
                    (SELECT COUNT(*) FROM tickets t WHERE t.queue_date = :d1 AND t.service_id = s.id AND t.status = 'waiting') AS waiting_count,
                    (SELECT COUNT(*) FROM tickets t WHERE t.queue_date = :d2 AND t.origin_service_id = s.id) AS total_today
             FROM services s
             WHERE s.is_active = 1
             ORDER BY s.sort_order ASC, s.id ASC"
        );
        $stmt->execute([':d1' => $today, ':d2' => $today]);
        return $stmt->fetchAll();
    }

    public function takeTicket(int $serviceId): array
    {
        $today = $this->today();
        $now = date('Y-m-d H:i:s');

        return Connection::runWriteTransaction($this->pdo, function () use ($serviceId, $today, $now): array {
            $stmtSvc = $this->pdo->prepare('SELECT * FROM services WHERE id = ? AND is_active = 1');
            $stmtSvc->execute([$serviceId]);
            $service = $stmtSvc->fetch();

            if (!$service) {
                throw new RuntimeException('Layanan tidak ditemukan atau sedang nonaktif.');
            }

            $stmtMax = $this->pdo->prepare(
                'SELECT COALESCE(MAX(number), 0) FROM tickets WHERE queue_date = ? AND origin_service_id = ?'
            );
            $stmtMax->execute([$today, $serviceId]);
            $nextNumber = ((int) $stmtMax->fetchColumn()) + 1;

            $prefix = strtoupper((string) $service['code']);
            $ticketCode = $prefix . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);

            $stmtIns = $this->pdo->prepare(
                'INSERT INTO tickets (queue_date, service_id, origin_service_id, prefix, number, ticket_code, status, priority, is_transferred, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, \'waiting\', 0, 0, ?, ?)'
            );
            $stmtIns->execute([$today, $serviceId, $serviceId, $prefix, $nextNumber, $ticketCode, $now, $now]);
            $ticketId = (int) $this->pdo->lastInsertId();

            $stmtWait = $this->pdo->prepare(
                "SELECT COUNT(*) FROM tickets WHERE queue_date = ? AND service_id = ? AND status = 'waiting' AND id < ?"
            );
            $stmtWait->execute([$today, $serviceId, $ticketId]);
            $aheadCount = (int) $stmtWait->fetchColumn();

            return [
                'id'           => $ticketId,
                'ticket_code'  => $ticketCode,
                'prefix'       => $prefix,
                'number'       => $nextNumber,
                'service_id'   => (int) $service['id'],
                'service_name' => $service['name'],
                'service_color'=> $service['color'],
                'ahead_count'  => $aheadCount,
                'created_at'   => $now,
            ];
        });
    }

    public function getStaffState(array $staffUser): array
    {
        $today = $this->today();
        $serviceId = (int) ($staffUser['service_id'] ?? 0);

        $stmtCur = $this->pdo->prepare(
            "SELECT t.*, s.name AS service_name, sf.name AS transferred_from_name
             FROM tickets t
             JOIN services s ON s.id = t.service_id
             LEFT JOIN services sf ON sf.id = t.transferred_from_service_id
             WHERE t.queue_date = ? AND t.served_by_user_id = ? AND t.status = 'serving'
             ORDER BY t.called_at DESC LIMIT 1"
        );
        $stmtCur->execute([$today, (int) $staffUser['id']]);
        $current = $this->enrichCurrentTicket($stmtCur->fetch() ?: null);

        $waiting = [];
        $waitingCount = 0;
        if ($serviceId > 0) {
            $stmtWaitCount = $this->pdo->prepare(
                "SELECT COUNT(*) FROM tickets WHERE queue_date = ? AND service_id = ? AND status = 'waiting'"
            );
            $stmtWaitCount->execute([$today, $serviceId]);
            $waitingCount = (int) $stmtWaitCount->fetchColumn();

            $stmtWait = $this->pdo->prepare(
                "SELECT t.id, t.ticket_code, t.is_transferred, t.priority, t.created_at,
                        sf.name AS transferred_from_name
                 FROM tickets t
                 LEFT JOIN services sf ON sf.id = t.transferred_from_service_id
                 WHERE t.queue_date = ? AND t.service_id = ? AND t.status = 'waiting'
                 ORDER BY t.priority DESC, t.id ASC
                 LIMIT " . self::WAITING_LIST_LIMIT
            );
            $stmtWait->execute([$today, $serviceId]);
            $waiting = $stmtWait->fetchAll();
        }

        $stmtTargets = $this->pdo->prepare(
            'SELECT id, code, name, audio_counter, color FROM services WHERE is_active = 1 AND id != ? ORDER BY sort_order ASC, id ASC'
        );
        $stmtTargets->execute([$serviceId]);
        $transferTargets = $stmtTargets->fetchAll();

        $stmtServed = $this->pdo->prepare(
            "SELECT COUNT(*) FROM tickets WHERE queue_date = ? AND served_by_user_id = ? AND status IN ('completed','serving')"
        );
        $stmtServed->execute([$today, (int) $staffUser['id']]);
        $servedToday = (int) $stmtServed->fetchColumn();

        $stmtTrans = $this->pdo->prepare(
            'SELECT COUNT(*) FROM ticket_transfers WHERE transferred_by_user_id = ? AND date(created_at) = ?'
        );
        $stmtTrans->execute([(int) $staffUser['id'], $today]);
        $transferredToday = (int) $stmtTrans->fetchColumn();

        return [
            'current_ticket'     => $current,
            'waiting_list'       => $waiting,
            'waiting_count'      => $waitingCount,
            'waiting_list_limit' => self::WAITING_LIST_LIMIT,
            'max_recall'         => self::MAX_RECALL_COUNT,
            'transfer_targets'   => $transferTargets,
            'served_today'       => $servedToday,
            'transferred_today'  => $transferredToday,
        ];
    }

    public function callNext(array $staffUser): array
    {
        $serviceId = (int) ($staffUser['service_id'] ?? 0);
        if ($serviceId <= 0) {
            throw new RuntimeException('Akun Anda belum ditugaskan ke layanan manapun. Hubungi Administrator.');
        }

        $today = $this->today();
        $now = date('Y-m-d H:i:s');

        return Connection::runWriteTransaction($this->pdo, function () use ($staffUser, $serviceId, $today, $now): array {
            $stmtSvc = $this->pdo->prepare('SELECT * FROM services WHERE id = ? AND is_active = 1');
            $stmtSvc->execute([$serviceId]);
            $service = $stmtSvc->fetch();
            if (!$service) {
                throw new RuntimeException('Layanan yang ditugaskan sedang tidak aktif.');
            }

            $stmtClose = $this->pdo->prepare(
                "UPDATE tickets
                 SET status = 'completed', completed_at = ?, updated_at = ?
                 WHERE queue_date = ? AND served_by_user_id = ? AND status = 'serving'"
            );
            $stmtClose->execute([$now, $now, $today, (int) $staffUser['id']]);

            $stmtNext = $this->pdo->prepare(
                "SELECT * FROM tickets
                 WHERE queue_date = ? AND service_id = ? AND status = 'waiting'
                 ORDER BY priority DESC, id ASC
                 LIMIT 1"
            );
            $stmtNext->execute([$today, $serviceId]);
            $ticket = $stmtNext->fetch();

            if (!$ticket) {
                return [
                    'ticket'  => null,
                    'message' => 'Antrian menunggu saat ini kosong.',
                ];
            }

            $counterAudio = (string) $service['audio_counter'];
            $counterNumber = $staffUser['counter_number'] !== null ? (int) $staffUser['counter_number'] : null;
            $counterLabel = $this->formatCounterLabel($service['name'], $counterAudio, $counterNumber);

            $stmtUpd = $this->pdo->prepare(
                "UPDATE tickets
                 SET status = 'serving',
                     served_by_user_id = ?,
                     counter_label = ?,
                     counter_audio = ?,
                     counter_number = ?,
                     call_count = call_count + 1,
                     first_called_at = COALESCE(first_called_at, ?),
                     called_at = ?,
                     updated_at = ?
                 WHERE id = ?"
            );
            $stmtUpd->execute([
                (int) $staffUser['id'],
                $counterLabel,
                $counterAudio,
                $counterNumber,
                $now,
                $now,
                $now,
                (int) $ticket['id'],
            ]);

            $eventId = $this->insertCallEvent(
                $today,
                (int) $ticket['id'],
                $ticket['ticket_code'],
                $ticket['prefix'],
                (int) $ticket['number'],
                (int) $service['id'],
                $service['name'],
                $counterLabel,
                $counterAudio,
                $counterNumber,
                'call',
                (int) $staffUser['id'],
                $now
            );

            $ticket['status'] = 'serving';
            $ticket['counter_label'] = $counterLabel;
            $ticket['counter_audio'] = $counterAudio;
            $ticket['counter_number'] = $counterNumber;
            $ticket['call_count'] = ((int) $ticket['call_count']) + 1;
            if (empty($ticket['first_called_at'])) {
                $ticket['first_called_at'] = $now;
            }
            $ticket['called_at'] = $now;

            return [
                'ticket'   => $this->enrichCurrentTicket($ticket),
                'event_id' => $eventId,
                'playlist' => $this->audioMapper->buildPlaylist($ticket['prefix'], (int) $ticket['number'], $counterAudio, $counterNumber),
                'message'  => "Memanggil nomor antrian {$ticket['ticket_code']} ke {$counterLabel}.",
            ];
        });
    }

    public function recallCurrent(array $staffUser): array
    {
        $today = $this->today();
        $now = date('Y-m-d H:i:s');

        return Connection::runWriteTransaction($this->pdo, function () use ($staffUser, $today, $now): array {
            $stmtCur = $this->pdo->prepare(
                "SELECT t.*, s.name AS service_name, s.audio_counter AS service_audio_counter
                 FROM tickets t
                 JOIN services s ON s.id = t.service_id
                 WHERE t.queue_date = ? AND t.served_by_user_id = ? AND t.status = 'serving'
                 ORDER BY t.called_at DESC LIMIT 1"
            );
            $stmtCur->execute([$today, (int) $staffUser['id']]);
            $ticket = $stmtCur->fetch();

            if (!$ticket) {
                throw new RuntimeException('Belum ada nomor antrian yang sedang dilayani untuk dipanggil ulang.');
            }

            $recallCount = max(0, ((int) $ticket['call_count']) - 1);
            if ($recallCount >= self::MAX_RECALL_COUNT) {
                throw new RuntimeException('Batas toleransi panggil ulang (3x) telah tercapai. Silakan tekan Panggil Berikutnya untuk melanjutkan antrian.');
            }

            $counterAudio = (string) ($ticket['counter_audio'] ?: $ticket['service_audio_counter']);
            $counterNumber = $ticket['counter_number'] !== null ? (int) $ticket['counter_number'] : null;
            $counterLabel = (string) ($ticket['counter_label'] ?: $this->formatCounterLabel($ticket['service_name'], $counterAudio, $counterNumber));

            $stmtUpd = $this->pdo->prepare(
                'UPDATE tickets SET call_count = call_count + 1, called_at = ?, updated_at = ? WHERE id = ?'
            );
            $stmtUpd->execute([$now, $now, (int) $ticket['id']]);

            $eventId = $this->insertCallEvent(
                $today,
                (int) $ticket['id'],
                $ticket['ticket_code'],
                $ticket['prefix'],
                (int) $ticket['number'],
                (int) $ticket['service_id'],
                $ticket['service_name'],
                $counterLabel,
                $counterAudio,
                $counterNumber,
                'recall',
                (int) $staffUser['id'],
                $now
            );

            $ticket['call_count'] = ((int) $ticket['call_count']) + 1;
            $ticket['called_at'] = $now;

            return [
                'ticket'   => $this->enrichCurrentTicket($ticket),
                'event_id' => $eventId,
                'playlist' => $this->audioMapper->buildPlaylist($ticket['prefix'], (int) $ticket['number'], $counterAudio, $counterNumber),
                'message'  => "Memanggil ulang nomor antrian {$ticket['ticket_code']} ke {$counterLabel}.",
            ];
        });
    }

    public function transferCurrent(array $staffUser, int $targetServiceId, string $note = ''): array
    {
        $fromServiceId = (int) ($staffUser['service_id'] ?? 0);
        if ($fromServiceId <= 0) {
            throw new RuntimeException('Akun Anda belum terhubung ke layanan manapun.');
        }
        if ($targetServiceId <= 0 || $targetServiceId === $fromServiceId) {
            throw new RuntimeException('Pilih layanan tujuan yang berbeda dari layanan Anda saat ini.');
        }

        $today = $this->today();
        $now = date('Y-m-d H:i:s');

        return Connection::runWriteTransaction($this->pdo, function () use ($staffUser, $fromServiceId, $targetServiceId, $note, $today, $now): array {
            $stmtTarget = $this->pdo->prepare('SELECT * FROM services WHERE id = ? AND is_active = 1');
            $stmtTarget->execute([$targetServiceId]);
            $targetSvc = $stmtTarget->fetch();
            if (!$targetSvc) {
                throw new RuntimeException('Layanan tujuan tidak ditemukan atau nonaktif.');
            }

            $stmtCur = $this->pdo->prepare(
                "SELECT * FROM tickets
                 WHERE queue_date = ? AND served_by_user_id = ? AND status = 'serving'
                 ORDER BY called_at DESC LIMIT 1"
            );
            $stmtCur->execute([$today, (int) $staffUser['id']]);
            $ticket = $stmtCur->fetch();

            if (!$ticket) {
                throw new RuntimeException('Tidak ada nomor antrian aktif yang dapat dialihkan.');
            }

            $recallCount = max(0, ((int) $ticket['call_count']) - 1);
            if ($recallCount >= self::MAX_RECALL_COUNT) {
                throw new RuntimeException('Antrian ini telah mencapai batas maksimal panggil ulang (3x) sehingga tidak dapat dialihkan. Silakan tekan Panggil Berikutnya.');
            }

            $stmtLog = $this->pdo->prepare(
                'INSERT INTO ticket_transfers (ticket_id, ticket_code, from_service_id, to_service_id, transferred_by_user_id, note, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtLog->execute([
                (int) $ticket['id'],
                $ticket['ticket_code'],
                $fromServiceId,
                $targetServiceId,
                (int) $staffUser['id'],
                trim($note),
                $now,
            ]);

            $stmtUpd = $this->pdo->prepare(
                "UPDATE tickets
                 SET service_id = ?,
                     status = 'waiting',
                     priority = 1,
                     is_transferred = 1,
                     transferred_from_service_id = ?,
                     served_by_user_id = NULL,
                     counter_label = NULL,
                     counter_audio = NULL,
                     counter_number = NULL,
                     call_count = 0,
                     updated_at = ?
                 WHERE id = ?"
            );
            $stmtUpd->execute([$targetServiceId, $fromServiceId, $now, (int) $ticket['id']]);

            return [
                'ticket_code'    => $ticket['ticket_code'],
                'target_service' => $targetSvc['name'],
                'message'        => "Nomor antrian {$ticket['ticket_code']} berhasil dialihkan ke {$targetSvc['name']}.",
            ];
        });
    }

    public function getAdminCallerState(array $adminUser, int $selectedServiceId = 0): array
    {
        $today = $this->today();
        $services = $this->getActiveServicesWithCounts();

        $stmtCur = $this->pdo->prepare(
            "SELECT t.*, s.name AS service_name, sf.name AS transferred_from_name
             FROM tickets t
             JOIN services s ON s.id = t.service_id
             LEFT JOIN services sf ON sf.id = t.transferred_from_service_id
             WHERE t.queue_date = ? AND t.served_by_user_id = ? AND t.status = 'serving'
             ORDER BY t.called_at DESC LIMIT 1"
        );
        $stmtCur->execute([$today, (int) $adminUser['id']]);
        $current = $this->enrichCurrentTicket($stmtCur->fetch() ?: null);

        if ($selectedServiceId <= 0 && !empty($services)) {
            $selectedServiceId = (int) $services[0]['id'];
            foreach ($services as $s) {
                if ((int) $s['waiting_count'] > 0) {
                    $selectedServiceId = (int) $s['id'];
                    break;
                }
            }
        }

        $waiting = [];
        $waitingCount = 0;
        if ($selectedServiceId > 0) {
            $stmtWaitCount = $this->pdo->prepare(
                "SELECT COUNT(*) FROM tickets WHERE queue_date = ? AND service_id = ? AND status = 'waiting'"
            );
            $stmtWaitCount->execute([$today, $selectedServiceId]);
            $waitingCount = (int) $stmtWaitCount->fetchColumn();

            $stmtWait = $this->pdo->prepare(
                "SELECT t.id, t.ticket_code, t.is_transferred, t.priority, t.created_at,
                        sf.name AS transferred_from_name
                 FROM tickets t
                 LEFT JOIN services sf ON sf.id = t.transferred_from_service_id
                 WHERE t.queue_date = ? AND t.service_id = ? AND t.status = 'waiting'
                 ORDER BY t.priority DESC, t.id ASC
                 LIMIT " . self::WAITING_LIST_LIMIT
            );
            $stmtWait->execute([$today, $selectedServiceId]);
            $waiting = $stmtWait->fetchAll();
        }

        $currentServiceId = $current ? (int) $current['service_id'] : 0;
        $transferTargets = array_values(array_filter(
            $services,
            static fn(array $s): bool => (int) $s['id'] !== $currentServiceId
        ));

        return [
            'current_ticket'      => $current,
            'selected_service_id' => $selectedServiceId,
            'services'            => $services,
            'waiting_list'        => $waiting,
            'waiting_count'       => $waitingCount,
            'waiting_list_limit'  => self::WAITING_LIST_LIMIT,
            'max_recall'          => self::MAX_RECALL_COUNT,
            'transfer_targets'    => $transferTargets,
        ];
    }

    public function adminCallNext(
        array $adminUser,
        int $serviceId,
        string $counterAudio = '',
        ?int $counterNumber = null
    ): array {
        if ($serviceId <= 0) {
            throw new RuntimeException('Silakan pilih layanan antrian terlebih dahulu.');
        }

        $today = $this->today();
        $now = date('Y-m-d H:i:s');

        return Connection::runWriteTransaction($this->pdo, function () use ($adminUser, $serviceId, $counterAudio, $counterNumber, $today, $now): array {
            $stmtSvc = $this->pdo->prepare('SELECT * FROM services WHERE id = ? AND is_active = 1');
            $stmtSvc->execute([$serviceId]);
            $service = $stmtSvc->fetch();
            if (!$service) {
                throw new RuntimeException('Layanan tidak ditemukan atau sedang nonaktif.');
            }

            $stmtClose = $this->pdo->prepare(
                "UPDATE tickets
                 SET status = 'completed', completed_at = ?, updated_at = ?
                 WHERE queue_date = ? AND served_by_user_id = ? AND status = 'serving'"
            );
            $stmtClose->execute([$now, $now, $today, (int) $adminUser['id']]);

            $stmtNext = $this->pdo->prepare(
                "SELECT * FROM tickets
                 WHERE queue_date = ? AND service_id = ? AND status = 'waiting'
                 ORDER BY priority DESC, id ASC
                 LIMIT 1"
            );
            $stmtNext->execute([$today, $serviceId]);
            $ticket = $stmtNext->fetch();

            if (!$ticket) {
                return [
                    'ticket'  => null,
                    'message' => "Antrian menunggu untuk {$service['name']} saat ini kosong.",
                ];
            }

            $finalAudio = trim($counterAudio) !== '' ? trim($counterAudio) : (string) $service['audio_counter'];
            $finalNumber = ($counterNumber !== null && $counterNumber > 0) ? min(999, $counterNumber) : null;
            $counterLabel = $finalNumber !== null ? "{$finalAudio} {$finalNumber}" : $finalAudio;

            $stmtUpd = $this->pdo->prepare(
                "UPDATE tickets
                 SET status = 'serving',
                     served_by_user_id = ?,
                     counter_label = ?,
                     counter_audio = ?,
                     counter_number = ?,
                     call_count = call_count + 1,
                     first_called_at = COALESCE(first_called_at, ?),
                     called_at = ?,
                     updated_at = ?
                 WHERE id = ?"
            );
            $stmtUpd->execute([
                (int) $adminUser['id'],
                $counterLabel,
                $finalAudio,
                $finalNumber,
                $now,
                $now,
                $now,
                (int) $ticket['id'],
            ]);

            $eventId = $this->insertCallEvent(
                $today,
                (int) $ticket['id'],
                $ticket['ticket_code'],
                $ticket['prefix'],
                (int) $ticket['number'],
                (int) $service['id'],
                $service['name'],
                $counterLabel,
                $finalAudio,
                $finalNumber,
                'call',
                (int) $adminUser['id'],
                $now
            );

            $ticket['status'] = 'serving';
            $ticket['counter_label'] = $counterLabel;
            $ticket['counter_audio'] = $finalAudio;
            $ticket['counter_number'] = $finalNumber;
            $ticket['call_count'] = ((int) $ticket['call_count']) + 1;
            if (empty($ticket['first_called_at'])) {
                $ticket['first_called_at'] = $now;
            }
            $ticket['called_at'] = $now;

            return [
                'ticket'   => $this->enrichCurrentTicket($ticket),
                'event_id' => $eventId,
                'playlist' => $this->audioMapper->buildPlaylist($ticket['prefix'], (int) $ticket['number'], $finalAudio, $finalNumber),
                'message'  => "Memanggil nomor antrian {$ticket['ticket_code']} menuju {$counterLabel}.",
            ];
        });
    }

    public function adminRecallCurrent(
        array $adminUser,
        string $counterAudio = '',
        ?int $counterNumber = null
    ): array {
        $today = $this->today();
        $now = date('Y-m-d H:i:s');

        return Connection::runWriteTransaction($this->pdo, function () use ($adminUser, $counterAudio, $counterNumber, $today, $now): array {
            $stmtCur = $this->pdo->prepare(
                "SELECT t.*, s.name AS service_name, s.audio_counter AS service_audio_counter
                 FROM tickets t
                 JOIN services s ON s.id = t.service_id
                 WHERE t.queue_date = ? AND t.served_by_user_id = ? AND t.status = 'serving'
                 ORDER BY t.called_at DESC LIMIT 1"
            );
            $stmtCur->execute([$today, (int) $adminUser['id']]);
            $ticket = $stmtCur->fetch();

            if (!$ticket) {
                throw new RuntimeException('Belum ada nomor antrian yang sedang dipanggil.');
            }

            $recallCount = max(0, ((int) $ticket['call_count']) - 1);
            if ($recallCount >= self::MAX_RECALL_COUNT) {
                throw new RuntimeException('Batas toleransi panggil ulang (3x) telah tercapai. Silakan tekan Panggil Berikutnya untuk melanjutkan antrian.');
            }

            $finalAudio = trim($counterAudio) !== ''
                ? trim($counterAudio)
                : (string) ($ticket['counter_audio'] ?: $ticket['service_audio_counter']);
            $finalNumber = $counterNumber !== null
                ? ($counterNumber > 0 ? min(999, $counterNumber) : null)
                : ($ticket['counter_number'] !== null ? (int) $ticket['counter_number'] : null);
            $counterLabel = $finalNumber !== null ? "{$finalAudio} {$finalNumber}" : $finalAudio;

            $stmtUpd = $this->pdo->prepare(
                'UPDATE tickets SET counter_label = ?, counter_audio = ?, counter_number = ?, call_count = call_count + 1, called_at = ?, updated_at = ? WHERE id = ?'
            );
            $stmtUpd->execute([$counterLabel, $finalAudio, $finalNumber, $now, $now, (int) $ticket['id']]);

            $eventId = $this->insertCallEvent(
                $today,
                (int) $ticket['id'],
                $ticket['ticket_code'],
                $ticket['prefix'],
                (int) $ticket['number'],
                (int) $ticket['service_id'],
                $ticket['service_name'],
                $counterLabel,
                $finalAudio,
                $finalNumber,
                'recall',
                (int) $adminUser['id'],
                $now
            );

            $ticket['counter_label'] = $counterLabel;
            $ticket['counter_audio'] = $finalAudio;
            $ticket['counter_number'] = $finalNumber;
            $ticket['call_count'] = ((int) $ticket['call_count']) + 1;
            $ticket['called_at'] = $now;

            return [
                'ticket'   => $this->enrichCurrentTicket($ticket),
                'event_id' => $eventId,
                'playlist' => $this->audioMapper->buildPlaylist($ticket['prefix'], (int) $ticket['number'], $finalAudio, $finalNumber),
                'message'  => "Memanggil ulang nomor antrian {$ticket['ticket_code']} menuju {$counterLabel}.",
            ];
        });
    }

    public function adminTransferCurrent(array $adminUser, int $targetServiceId, string $note = ''): array
    {
        if ($targetServiceId <= 0) {
            throw new RuntimeException('Silakan pilih layanan tujuan pengalihan.');
        }

        $today = $this->today();
        $now = date('Y-m-d H:i:s');

        return Connection::runWriteTransaction($this->pdo, function () use ($adminUser, $targetServiceId, $note, $today, $now): array {
            $stmtCur = $this->pdo->prepare(
                "SELECT * FROM tickets
                 WHERE queue_date = ? AND served_by_user_id = ? AND status = 'serving'
                 ORDER BY called_at DESC LIMIT 1"
            );
            $stmtCur->execute([$today, (int) $adminUser['id']]);
            $ticket = $stmtCur->fetch();

            if (!$ticket) {
                throw new RuntimeException('Tidak ada nomor antrian aktif yang dapat dialihkan.');
            }

            $recallCount = max(0, ((int) $ticket['call_count']) - 1);
            if ($recallCount >= self::MAX_RECALL_COUNT) {
                throw new RuntimeException('Antrian ini telah mencapai batas maksimal panggil ulang (3x) sehingga tidak dapat dialihkan. Silakan tekan Panggil Berikutnya.');
            }

            $fromServiceId = (int) $ticket['service_id'];
            if ($targetServiceId === $fromServiceId) {
                throw new RuntimeException('Pilih layanan tujuan yang berbeda dari layanan antrian saat ini.');
            }

            $stmtTarget = $this->pdo->prepare('SELECT * FROM services WHERE id = ? AND is_active = 1');
            $stmtTarget->execute([$targetServiceId]);
            $targetSvc = $stmtTarget->fetch();
            if (!$targetSvc) {
                throw new RuntimeException('Layanan tujuan tidak ditemukan atau sedang nonaktif.');
            }

            $stmtLog = $this->pdo->prepare(
                'INSERT INTO ticket_transfers (ticket_id, ticket_code, from_service_id, to_service_id, transferred_by_user_id, note, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtLog->execute([
                (int) $ticket['id'],
                $ticket['ticket_code'],
                $fromServiceId,
                $targetServiceId,
                (int) $adminUser['id'],
                trim($note),
                $now,
            ]);

            $stmtUpd = $this->pdo->prepare(
                "UPDATE tickets
                 SET service_id = ?,
                     status = 'waiting',
                     priority = 1,
                     is_transferred = 1,
                     transferred_from_service_id = ?,
                     served_by_user_id = NULL,
                     counter_label = NULL,
                     counter_audio = NULL,
                     counter_number = NULL,
                     call_count = 0,
                     updated_at = ?
                 WHERE id = ?"
            );
            $stmtUpd->execute([$targetServiceId, $fromServiceId, $now, (int) $ticket['id']]);

            return [
                'ticket_code'    => $ticket['ticket_code'],
                'target_service' => $targetSvc['name'],
                'message'        => "Nomor antrian {$ticket['ticket_code']} berhasil dialihkan ke {$targetSvc['name']}.",
            ];
        });
    }

    public function getDisplayState(?int $afterEventId = null, string $clientQueueDate = ''): array
    {
        $today = $this->today();
        $settings = $this->getSettings();

        $stmtActive = $this->pdo->prepare(
            "SELECT t.id, t.ticket_code, t.prefix, t.number, t.service_id, t.counter_label,
                    t.counter_audio, t.counter_number, t.call_count, t.called_at, t.is_transferred,
                    s.name AS service_name, s.color AS service_color
             FROM tickets t
             JOIN services s ON s.id = t.service_id
             WHERE t.queue_date = ? AND t.status = 'serving'
             ORDER BY t.called_at DESC"
        );
        $stmtActive->execute([$today]);
        $activeServing = $stmtActive->fetchAll();

        $stmtLatest = $this->pdo->prepare('SELECT COALESCE(MAX(id), 0) FROM call_events WHERE queue_date = ?');
        $stmtLatest->execute([$today]);
        $latestEventId = (int) $stmtLatest->fetchColumn();

        $stmtHist = $this->pdo->prepare(
            'SELECT ce.id, ce.ticket_id, ce.ticket_code, ce.service_id, ce.service_name,
                    ce.counter_label, ce.event_type, ce.created_at,
                    s.color AS service_color,
                    agg.attempt_count,
                    t.status AS ticket_status
             FROM call_events ce
             JOIN (
                 SELECT ticket_id, service_id, MAX(id) AS max_id, COUNT(*) AS attempt_count
                 FROM call_events
                 WHERE queue_date = :d1
                 GROUP BY ticket_id, service_id
             ) agg ON agg.max_id = ce.id
             LEFT JOIN services s ON s.id = ce.service_id
             LEFT JOIN tickets t ON t.id = ce.ticket_id
             WHERE ce.queue_date = :d2
             ORDER BY ce.id DESC
             LIMIT 10'
        );
        $stmtHist->execute([':d1' => $today, ':d2' => $today]);
        $recentCalls = $stmtHist->fetchAll();

        $newEvents = [];
        if ($afterEventId !== null) {
            $effectiveAfterId = $afterEventId;
            if ($clientQueueDate !== '' && $clientQueueDate !== $today) {
                $effectiveAfterId = 0;
            } elseif ($afterEventId > $latestEventId) {
                $effectiveAfterId = 0;
            }

            $stmtNew = $this->pdo->prepare(
                'SELECT * FROM call_events
                 WHERE queue_date = ? AND id > ?
                 ORDER BY id ASC
                 LIMIT 20'
            );
            $stmtNew->execute([$today, $effectiveAfterId]);
            foreach ($stmtNew->fetchAll() as $ev) {
                $ev['playlist'] = $this->audioMapper->buildPlaylist(
                    $ev['prefix'],
                    (int) $ev['number'],
                    $ev['counter_audio'],
                    $ev['counter_number'] !== null ? (int) $ev['counter_number'] : null
                );
                $newEvents[] = $ev;
            }
        }

        $videos = $this->pdo->query(
            'SELECT id, title, filename, mime_type, file_size FROM ad_videos WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
        )->fetchAll();

        $services = $this->getActiveServicesWithCounts();

        return [
            'server_time'     => date('Y-m-d H:i:s'),
            'queue_date'      => $today,
            'latest_event_id' => $latestEventId,
            'current_call'    => $activeServing[0] ?? null,
            'active_serving'  => $activeServing,
            'recent_calls'    => $recentCalls,
            'new_events'      => $newEvents,
            'ad_videos'       => $videos,
            'services'        => $services,
            'settings'        => [
                'org_name'       => $settings['org_name'] ?? 'Instansi',
                'org_subtitle'   => $settings['org_subtitle'] ?? '',
                'org_logo'       => $settings['org_logo'] ?? '',
                'running_text'   => $settings['running_text'] ?? '',
                'audio_volume'   => (float) ($settings['audio_volume'] ?? 1.0),
                'ad_volume'      => (float) ($settings['ad_volume'] ?? 0.65),
                'ad_duck_volume' => (float) ($settings['ad_duck_volume'] ?? 0.08),
            ],
        ];
    }

    private function enrichCurrentTicket(?array $ticket): ?array
    {
        if ($ticket === null) {
            return null;
        }
        $callCount = max(0, (int) ($ticket['call_count'] ?? 0));
        $recallCount = max(0, $callCount - 1);
        $ticket['recall_count'] = $recallCount;
        $ticket['max_recall'] = self::MAX_RECALL_COUNT;
        $ticket['recall_limit_reached'] = $recallCount >= self::MAX_RECALL_COUNT;
        return $ticket;
    }

    private function formatCounterLabel(string $serviceName, string $audioCounter, ?int $counterNumber): string
    {
        if ($counterNumber !== null && $counterNumber > 0) {
            return "{$audioCounter} {$counterNumber}";
        }
        return $serviceName;
    }

    private function insertCallEvent(
        string $queueDate,
        int $ticketId,
        string $ticketCode,
        string $prefix,
        int $number,
        int $serviceId,
        string $serviceName,
        string $counterLabel,
        string $counterAudio,
        ?int $counterNumber,
        string $eventType,
        int $calledByUserId,
        string $createdAt
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO call_events (queue_date, ticket_id, ticket_code, prefix, number, service_id, service_name, counter_label, counter_audio, counter_number, event_type, called_by_user_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $queueDate,
            $ticketId,
            $ticketCode,
            $prefix,
            $number,
            $serviceId,
            $serviceName,
            $counterLabel,
            $counterAudio,
            $counterNumber,
            $eventType,
            $calledByUserId,
            $createdAt,
        ]);
        return (int) $this->pdo->lastInsertId();
    }
}
