<?php
declare(strict_types=1);

namespace Qflow\Support;

use PDO;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Auth
{
    public const COOKIE_NAME = 'QFLOW_TOKEN';
    private const SESSION_TTL_SECONDS = 86400;
    private const TOUCH_INTERVAL_SECONDS = 60;

    public static function extractToken(?Request $request = null): ?string
    {

        if ($request !== null) {
            $authHeader = $request->getHeaderLine('Authorization');
            if (preg_match('/^\s*Bearer\s+([A-Za-z0-9\-_.]{32,128})\s*$/i', $authHeader, $m)) {
                return $m[1];
            }
            $cookies = $request->getCookieParams();
            if (!empty($cookies[self::COOKIE_NAME]) && is_string($cookies[self::COOKIE_NAME])) {
                return trim($cookies[self::COOKIE_NAME]);
            }
        }

        if (!empty($_COOKIE[self::COOKIE_NAME]) && is_string($_COOKIE[self::COOKIE_NAME])) {
            return trim($_COOKIE[self::COOKIE_NAME]);
        }

        return null;
    }

    public static function user(PDO $pdo, ?Request $request = null): ?array
    {
        $token = self::extractToken($request);
        if ($token === null || $token === '') {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $hash = hash('sha256', $token);

        $stmt = $pdo->prepare(
            'SELECT s.id AS session_id, s.last_seen_at, s.expires_at,
                    u.id, u.username, u.full_name, u.role, u.service_id, u.counter_number, u.is_active,
                    sv.code AS service_code, sv.name AS service_name, sv.audio_counter AS service_audio_counter, sv.color AS service_color
             FROM user_sessions s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN services sv ON sv.id = u.service_id
             WHERE s.token_hash = ? AND s.expires_at > ? AND u.is_active = 1
             LIMIT 1'
        );
        $stmt->execute([$hash, $now]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $lastSeenTs = !empty($row['last_seen_at']) ? (int) strtotime((string) $row['last_seen_at']) : 0;
        if ($lastSeenTs <= (time() - self::TOUCH_INTERVAL_SECONDS)) {
            $newExpiry = date('Y-m-d H:i:s', time() + self::SESSION_TTL_SECONDS);
            try {
                $upd = $pdo->prepare('UPDATE user_sessions SET last_seen_at = ?, expires_at = ? WHERE id = ?');
                $upd->execute([$now, $newExpiry, (int) $row['session_id']]);
            } catch (\PDOException $e) {
            }
        }

        unset($row['expires_at'], $row['last_seen_at']);
        return $row;
    }

    public static function loginWithToken(
        PDO $pdo,
        string $username,
        string $password,
        bool $forceTakeover = false,
        string $userAgent = '',
        string $ipAddress = ''
    ): array {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? AND is_active = 1');
        $stmt->execute([trim($username)]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['status' => 'invalid'];
        }

        $now = date('Y-m-d H:i:s');

        $pdo->prepare('DELETE FROM user_sessions WHERE user_id = ? AND expires_at <= ?')
            ->execute([(int) $user['id'], $now]);

        if ($user['role'] === 'staff') {
            $stmtActive = $pdo->prepare(
                'SELECT id, device_label, ip_address, last_seen_at
                 FROM user_sessions
                 WHERE user_id = ? AND expires_at > ?
                 ORDER BY last_seen_at DESC LIMIT 1'
            );
            $stmtActive->execute([(int) $user['id'], $now]);
            $activeSession = $stmtActive->fetch();

            if ($activeSession && !$forceTakeover) {
                return [
                    'status'         => 'conflict',
                    'active_session' => [
                        'device_label' => $activeSession['device_label'] ?: 'Perangkat lain',
                        'ip_address'   => $activeSession['ip_address'] ?: '-',
                        'last_seen_at' => $activeSession['last_seen_at'],
                    ],
                ];
            }

            $pdo->prepare('DELETE FROM user_sessions WHERE user_id = ?')
                ->execute([(int) $user['id']]);
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', time() + self::SESSION_TTL_SECONDS);
        $deviceLabel = self::describeDevice($userAgent);

        $ins = $pdo->prepare(
            'INSERT INTO user_sessions (user_id, token_hash, device_label, ip_address, created_at, last_seen_at, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            (int) $user['id'],
            $tokenHash,
            $deviceLabel,
            trim($ipAddress),
            $now,
            $now,
            $expiresAt,
        ]);

        self::setTokenCookie($rawToken);

        return [
            'status' => 'ok',
            'token'  => $rawToken,
            'user'   => [
                'id'        => (int) $user['id'],
                'username'  => $user['username'],
                'full_name' => $user['full_name'],
                'role'      => $user['role'],
            ],
        ];
    }

    public static function logout(PDO $pdo, ?Request $request = null): void
    {
        $token = self::extractToken($request);
        if ($token !== null && $token !== '') {
            $pdo->prepare('DELETE FROM user_sessions WHERE token_hash = ?')
                ->execute([hash('sha256', $token)]);
        }
        self::clearTokenCookie();
    }

    public static function setTokenCookie(string $rawToken): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }
        setcookie(self::COOKIE_NAME, $rawToken, [
            'expires'  => time() + self::SESSION_TTL_SECONDS,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function clearTokenCookie(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }
        setcookie(self::COOKIE_NAME, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function describeDevice(string $ua): string
    {
        if ($ua === '') {
            return 'Perangkat Lain';
        }
        if (stripos($ua, 'Windows') !== false) {
            return 'Komputer Windows';
        }
        if (stripos($ua, 'Android') !== false) {
            return 'Perangkat Android';
        }
        if (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) {
            return 'Perangkat Seluler';
        }
        if (stripos($ua, 'Mac OS') !== false) {
            return 'Komputer Mac';
        }
        if (stripos($ua, 'Linux') !== false) {
            return 'Komputer Linux';
        }

        return 'Perangkat Lain';
    }
}
