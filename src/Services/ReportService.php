<?php
declare(strict_types=1);

namespace Qflow\Services;

use DateTimeImmutable;
use PDO;
use RuntimeException;

final class ReportService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function resolveRange(
        string $period,
        string $date = '',
        string $month = '',
        string $start = '',
        string $end = ''
    ): array {
        $period = strtolower(trim($period));
        if (!in_array($period, ['daily', 'weekly', 'monthly', 'custom'], true)) {
            $period = 'daily';
        }

        if ($period === 'daily') {
            $d = $this->validDate($date) ?? date('Y-m-d');
            return [
                'period'       => 'daily',
                'period_label' => 'Laporan Harian',
                'start'        => $d,
                'end'          => $d,
                'days'         => 1,
            ];
        }

        if ($period === 'weekly') {
            $e = $this->validDate($date) ?? date('Y-m-d');
            $dtEnd = new DateTimeImmutable($e);
            $dtStart = $dtEnd->modify('-6 days');
            return [
                'period'       => 'weekly',
                'period_label' => 'Laporan Mingguan (7 Hari)',
                'start'        => $dtStart->format('Y-m-d'),
                'end'          => $dtEnd->format('Y-m-d'),
                'days'         => 7,
            ];
        }

        if ($period === 'monthly') {
            $m = preg_match('/^\d{4}-\d{2}$/', trim($month)) ? trim($month) : date('Y-m');
            $first = DateTimeImmutable::createFromFormat('Y-m-d', $m . '-01');
            if ($first === false) {
                throw new RuntimeException('Format bulan laporan tidak sesuai.');
            }
            $last = $first->modify('last day of this month');
            return [
                'period'       => 'monthly',
                'period_label' => 'Laporan Bulanan',
                'start'        => $first->format('Y-m-d'),
                'end'          => $last->format('Y-m-d'),
                'days'         => (int) $last->format('d'),
            ];
        }

        $s = $this->validDate($start);
        $e = $this->validDate($end);
        if ($s === null || $e === null) {
            throw new RuntimeException('Tanggal mulai dan tanggal selesai wajib diisi dengan benar.');
        }

        $dtStart = new DateTimeImmutable($s);
        $dtEnd = new DateTimeImmutable($e);
        if ($dtEnd < $dtStart) {
            throw new RuntimeException('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
        }

        $days = (int) $dtStart->diff($dtEnd)->days + 1;
        if ($days < 1 || $days > 31) {
            throw new RuntimeException('Rentang laporan minimal 1 hari (24 jam) dan maksimal 1 bulan (31 hari).');
        }

        return [
            'period'       => 'custom',
            'period_label' => 'Laporan Rentang Khusus',
            'start'        => $s,
            'end'          => $e,
            'days'         => $days,
        ];
    }

    public function buildReport(array $params): array
    {
        $range = $this->resolveRange(
            (string) ($params['period'] ?? 'daily'),
            (string) ($params['date'] ?? ''),
            (string) ($params['month'] ?? ''),
            (string) ($params['start'] ?? ''),
            (string) ($params['end'] ?? '')
        );

        $serviceId = max(0, (int) ($params['service_id'] ?? 0));
        $serviceNameFilter = 'Semua Layanan';
        if ($serviceId > 0) {
            $stmtSvc = $this->pdo->prepare('SELECT name FROM services WHERE id = ?');
            $stmtSvc->execute([$serviceId]);
            $foundName = $stmtSvc->fetchColumn();
            if ($foundName !== false) {
                $serviceNameFilter = (string) $foundName;
            } else {
                $serviceId = 0;
            }
        }

        $whereSvc = $serviceId > 0 ? ' AND t.service_id = :sid ' : '';
        $bind = [':s' => $range['start'], ':e' => $range['end']];
        if ($serviceId > 0) {
            $bind[':sid'] = $serviceId;
        }

        $stmtSum = $this->pdo->prepare(
            "SELECT
                COUNT(*) AS total_tickets,
                COALESCE(SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END), 0) AS completed,
                COALESCE(SUM(CASE WHEN t.status = 'serving' THEN 1 ELSE 0 END), 0) AS serving,
                COALESCE(SUM(CASE WHEN t.status = 'waiting' THEN 1 ELSE 0 END), 0) AS waiting,
                ROUND(AVG(CASE WHEN COALESCE(t.first_called_at, t.called_at) IS NOT NULL THEN (julianday(COALESCE(t.first_called_at, t.called_at)) - julianday(t.created_at)) * 1440.0 END), 1) AS avg_wait_minutes
             FROM tickets t
             WHERE t.queue_date BETWEEN :s AND :e {$whereSvc}"
        );
        $stmtSum->execute($bind);
        $sumRow = $stmtSum->fetch() ?: [];

        $trWhere = $serviceId > 0 ? ' AND (tr.from_service_id = :sid OR tr.to_service_id = :sid2) ' : '';
        $trBind = [':s' => $range['start'], ':e' => $range['end']];
        if ($serviceId > 0) {
            $trBind[':sid'] = $serviceId;
            $trBind[':sid2'] = $serviceId;
        }

        $stmtTrCount = $this->pdo->prepare(
            "SELECT COUNT(*) FROM ticket_transfers tr WHERE date(tr.created_at) BETWEEN :s AND :e {$trWhere}"
        );
        $stmtTrCount->execute($trBind);
        $transferCount = (int) $stmtTrCount->fetchColumn();

        $svcFilterClause = $serviceId > 0 ? ' WHERE s.id = :sid ' : '';
        $svcBind = [':s' => $range['start'], ':e' => $range['end']];
        if ($serviceId > 0) {
            $svcBind[':sid'] = $serviceId;
        }

        $stmtPerSvc = $this->pdo->prepare(
            "SELECT s.id, s.code, s.name, s.color,
                    COUNT(t.id) AS total,
                    COALESCE(SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END), 0) AS completed,
                    COALESCE(SUM(CASE WHEN t.status = 'serving' THEN 1 ELSE 0 END), 0) AS serving,
                    COALESCE(SUM(CASE WHEN t.status = 'waiting' THEN 1 ELSE 0 END), 0) AS waiting,
                    ROUND(AVG(CASE WHEN COALESCE(t.first_called_at, t.called_at) IS NOT NULL THEN (julianday(COALESCE(t.first_called_at, t.called_at)) - julianday(t.created_at)) * 1440.0 END), 1) AS avg_wait_minutes
             FROM services s
             LEFT JOIN tickets t ON t.service_id = s.id AND t.queue_date BETWEEN :s AND :e
             {$svcFilterClause}
             GROUP BY s.id
             ORDER BY s.sort_order ASC, s.id ASC"
        );
        $stmtPerSvc->execute($svcBind);

        $stmtDaily = $this->pdo->prepare(
            "SELECT t.queue_date,
                    COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END), 0) AS completed,
                    COALESCE(SUM(CASE WHEN t.status = 'waiting' THEN 1 ELSE 0 END), 0) AS waiting,
                    COALESCE(SUM(CASE WHEN t.is_transferred = 1 THEN 1 ELSE 0 END), 0) AS transferred
             FROM tickets t
             WHERE t.queue_date BETWEEN :s AND :e {$whereSvc}
             GROUP BY t.queue_date
             ORDER BY t.queue_date ASC"
        );
        $stmtDaily->execute($bind);

        $stmtTickets = $this->pdo->prepare(
            "SELECT t.id, t.queue_date, t.ticket_code, t.status, t.is_transferred,
                    t.counter_label, t.call_count, t.created_at,
                    COALESCE(t.first_called_at, t.called_at) AS called_at,
                    t.completed_at,
                    so.name AS origin_service_name,
                    sc.name AS service_name,
                    sf.name AS transferred_from_name,
                    u.full_name AS staff_name
             FROM tickets t
             JOIN services so ON so.id = t.origin_service_id
             JOIN services sc ON sc.id = t.service_id
             LEFT JOIN services sf ON sf.id = t.transferred_from_service_id
             LEFT JOIN users u ON u.id = t.served_by_user_id
             WHERE t.queue_date BETWEEN :s AND :e {$whereSvc}
             ORDER BY t.queue_date ASC, t.id ASC
             LIMIT 5000"
        );
        $stmtTickets->execute($bind);

        $stmtTransfers = $this->pdo->prepare(
            "SELECT tr.id, tr.ticket_code, tr.note, tr.created_at,
                    sf.name AS from_service, st.name AS to_service, u.full_name AS staff_name
             FROM ticket_transfers tr
             JOIN services sf ON sf.id = tr.from_service_id
             JOIN services st ON st.id = tr.to_service_id
             LEFT JOIN users u ON u.id = tr.transferred_by_user_id
             WHERE date(tr.created_at) BETWEEN :s AND :e {$trWhere}
             ORDER BY tr.id ASC
             LIMIT 1000"
        );
        $stmtTransfers->execute($trBind);

        return [
            'meta' => [
                'period'         => $range['period'],
                'period_label'   => $range['period_label'],
                'start'          => $range['start'],
                'end'            => $range['end'],
                'days'           => $range['days'],
                'service_id'     => $serviceId,
                'service_filter' => $serviceNameFilter,
                'generated_at'   => date('Y-m-d H:i:s'),
            ],
            'summary' => [
                'total_tickets'    => (int) ($sumRow['total_tickets'] ?? 0),
                'completed'        => (int) ($sumRow['completed'] ?? 0),
                'serving'          => (int) ($sumRow['serving'] ?? 0),
                'waiting'          => (int) ($sumRow['waiting'] ?? 0),
                'transfers'        => $transferCount,
                'avg_wait_minutes' => $sumRow['avg_wait_minutes'] !== null ? (float) $sumRow['avg_wait_minutes'] : 0.0,
            ],
            'per_service'     => $stmtPerSvc->fetchAll(),
            'daily_breakdown' => $stmtDaily->fetchAll(),
            'tickets'         => $stmtTickets->fetchAll(),
            'transfers'       => $stmtTransfers->fetchAll(),
        ];
    }

    private function validDate(string $value): ?string
    {
        $v = trim($value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return null;
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $v);
        if ($dt === false || $dt->format('Y-m-d') !== $v) {
            return null;
        }
        return $v;
    }
}
