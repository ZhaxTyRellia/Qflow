<?php
declare(strict_types=1);

namespace Qflow\Security;

use OpenSSLAsymmetricKey;
use PDO;

final class LicenseService
{
    private const PINNED_KEY_HASH = 'cd7e0e60107526b289f2c51bc19f1c9ae0d0e81868125630d450706204b0c58b';

    private PDO $pdo;
    private DeviceIdService $deviceIdService;
    private string $publicKeyPath;

    public function __construct(PDO $pdo, DeviceIdService $deviceIdService, string $publicKeyPath)
    {
        $this->pdo = $pdo;
        $this->deviceIdService = $deviceIdService;
        $this->publicKeyPath = $publicKeyPath;
    }

    public function getDeviceId(): string
    {
        return $this->deviceIdService->getDeviceId();
    }

    public function isPublicKeyIntact(): bool
    {
        return $this->loadVerifiedPublicKey() !== null;
    }

    private function loadVerifiedPublicKey(): ?OpenSSLAsymmetricKey
    {
        if (!is_file($this->publicKeyPath)) {
            return null;
        }

        $pem = @file_get_contents($this->publicKeyPath);
        if ($pem === false) {
            return null;
        }

        $pubKey = @openssl_pkey_get_public($pem);
        if ($pubKey === false) {
            return null;
        }

        $details = @openssl_pkey_get_details($pubKey);
        if (!is_array($details) || empty($details['key'])) {
            return null;
        }

        $b64 = preg_replace('/-----[^-]+-----|\s+/', '', (string) $details['key']);
        if ($b64 === null || $b64 === '') {
            return null;
        }

        $der = base64_decode($b64, true);
        if ($der === false || $der === '') {
            return null;
        }

        if (!hash_equals(self::PINNED_KEY_HASH, hash('sha256', $der))) {
            return null;
        }

        return $pubKey;
    }

    public function verifySignature(string $deviceId, string $activateKey): bool
    {
        $normalizedId = strtoupper(trim($deviceId));
        $cleanKey = preg_replace('/\s+/', '', trim($activateKey)) ?? '';

        if ($normalizedId === '' || $cleanKey === '') {
            return false;
        }

        $pubKey = $this->loadVerifiedPublicKey();
        if ($pubKey === null) {
            return false;
        }

        $derSig = self::base64UrlDecode($cleanKey);
        if ($derSig === null || strlen($derSig) < 60) {
            return false;
        }

        $result = openssl_verify($normalizedId, $derSig, $pubKey, OPENSSL_ALGO_SHA256);
        return $result === 1;
    }

    public function isActivated(): bool
    {
        if (!$this->isPublicKeyIntact()) {
            return false;
        }

        $record = $this->getStoredLicense();
        if ($record === null) {
            return false;
        }

        $currentDeviceId = $this->getDeviceId();
        if (strtoupper(trim($record['device_id'])) !== $currentDeviceId) {
            return false;
        }

        return $this->verifySignature($currentDeviceId, $record['activate_key']);
    }

    public function getStoredLicense(): ?array
    {
        $stmt = $this->pdo->query('SELECT device_id, activate_key, activated_at FROM license_activation WHERE id = 1');
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function activate(string $activateKey): array
    {
        if (!$this->isPublicKeyIntact()) {
            return ['ok' => false, 'message' => 'Akses aplikasi diblokir karena keaslian lisensi tidak terpenuhi. Hubungi penyedia resmi Qflow.'];
        }

        $deviceId = $this->getDeviceId();
        $cleanKey = preg_replace('/\s+/', '', trim($activateKey)) ?? '';

        if ($cleanKey === '') {
            return ['ok' => false, 'message' => 'Kode aktivasi tidak boleh kosong.'];
        }

        if (!$this->verifySignature($deviceId, $cleanKey)) {
            return ['ok' => false, 'message' => 'Kode aktivasi tidak sesuai untuk perangkat ini.'];
        }

        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'INSERT INTO license_activation (id, device_id, activate_key, activated_at)
             VALUES (1, :did, :key, :at)
             ON CONFLICT(id) DO UPDATE SET device_id = excluded.device_id, activate_key = excluded.activate_key, activated_at = excluded.activated_at'
        );
        $stmt->execute([
            ':did' => $deviceId,
            ':key' => $cleanKey,
            ':at'  => $now,
        ]);

        return [
            'ok'           => true,
            'message'      => 'Aktivasi berhasil. Qflow kini aktif pada perangkat ini.',
            'device_id'    => $deviceId,
            'activated_at' => $now,
        ];
    }

    private static function base64UrlDecode(string $input): ?string
    {
        if (!preg_match('/^[A-Za-z0-9\-_]+=*$/', $input)) {
            return null;
        }
        $b64 = strtr($input, '-_', '+/');
        $pad = strlen($b64) % 4;
        if ($pad > 0) {
            $b64 .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode($b64, true);
        return $decoded === false ? null : $decoded;
    }
}
