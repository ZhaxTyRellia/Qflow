<?php
declare(strict_types=1);

namespace Qflow\Security;

final class DeviceIdService
{
    private string $storageDir;

    public function __construct(string $storageDir)
    {
        $this->storageDir = $storageDir;
    }

    public function getDeviceId(): string
    {
        $raw = $this->readMachineIdentifier();
        if ($raw === '') {
            $raw = $this->getOrCreateFallbackId();
        }

        $hash = strtoupper(substr(hash('sha256', 'QFLOW::' . $raw), 0, 16));
        $formatted = sprintf(
            'QFLOW-%s-%s-%s-%s',
            substr($hash, 0, 4),
            substr($hash, 4, 4),
            substr($hash, 8, 4),
            substr($hash, 12, 4)
        );

        return strtoupper(trim($formatted));
    }

    private function readMachineIdentifier(): string
    {

        if (PHP_OS_FAMILY === 'Windows') {
            $out = @shell_exec('reg query "HKLM\SOFTWARE\Microsoft\Cryptography" /v MachineGuid 2>NUL');
            if (is_string($out) && preg_match('/MachineGuid\s+REG_SZ\s+([A-Za-z0-9\-]+)/i', $out, $m)) {
                return trim($m[1]);
            }
            $computerName = getenv('COMPUTERNAME') ?: php_uname('n');
            $vol = @shell_exec('vol C: 2>NUL');
            if (is_string($vol) && preg_match('/([0-9A-F]{4}-[0-9A-F]{4})/i', $vol, $m)) {
                return $computerName . '|' . trim($m[1]);
            }
        }

        foreach (['/etc/machine-id', '/var/lib/dbus/machine-id'] as $path) {
            if (is_readable($path)) {
                $id = trim((string) @file_get_contents($path));
                if ($id !== '') {
                    return $id;
                }
            }
        }

        return '';
    }

    private function getOrCreateFallbackId(): string
    {
        $file = $this->storageDir . DIRECTORY_SEPARATOR . '.device_seed';
        if (is_file($file)) {
            $existing = trim((string) @file_get_contents($file));
            if ($existing !== '') {
                return $existing;
            }
        }

        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0775, true);
        }
        $seed = bin2hex(random_bytes(16)) . '|' . php_uname('n');
        @file_put_contents($file, $seed);
        return $seed;
    }
}
