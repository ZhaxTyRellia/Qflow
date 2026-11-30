<?php
declare(strict_types=1);

namespace Qflow\Support;

final class AudioMapper
{
    private string $audioDir;

    public function __construct(string $audioDir)
    {
        $this->audioDir = $audioDir;
    }

    public function listCounterVoices(): array
    {
        $dir = $this->audioDir . DIRECTORY_SEPARATOR . 'counters';
        if (!is_dir($dir)) {
            return ['Loket'];
        }

        $files = glob($dir . DIRECTORY_SEPARATOR . '*.wav') ?: [];
        $names = [];
        foreach ($files as $f) {
            $names[] = pathinfo($f, PATHINFO_FILENAME);
        }
        sort($names, SORT_NATURAL | SORT_FLAG_CASE);
        return $names;
    }

    public static function numberToFiles(int $num): array
    {
        if ($num <= 0 || $num > 9999) {
            return [];
        }

        $parts = [];

        if ($num >= 1000) {
            $thousands = intdiv($num, 1000) * 1000;
            $parts[] = "assets/audio/numbers/{$thousands}.wav";
            $num %= 1000;
        }

        if ($num >= 100) {
            $hundreds = intdiv($num, 100) * 100;
            $parts[] = "assets/audio/numbers/{$hundreds}.wav";
            $num %= 100;
        }

        if ($num >= 20) {
            $tens = intdiv($num, 10) * 10;
            $parts[] = "assets/audio/numbers/{$tens}.wav";
            $num %= 10;
        }

        if ($num >= 1) {
            $parts[] = "assets/audio/numbers/{$num}.wav";
        }

        return $parts;
    }

    public function buildPlaylist(string $prefix, int $number, string $counterAudio, ?int $counterNumber = null): array
    {
        $playlist = ['assets/audio/no_antrian.wav'];

        $letter = strtoupper(substr(trim($prefix), 0, 1));
        if ($letter >= 'A' && $letter <= 'Z') {
            $playlist[] = "assets/audio/prefix/{$letter}.wav";
        }

        foreach (self::numberToFiles($number) as $nf) {
            $playlist[] = $nf;
        }

        $safeCounter = basename(trim($counterAudio));
        if ($safeCounter === '') {
            $safeCounter = 'Loket';
        }
        $counterFile = $this->audioDir . DIRECTORY_SEPARATOR . 'counters' . DIRECTORY_SEPARATOR . $safeCounter . '.wav';
        if (is_file($counterFile)) {
            $playlist[] = 'assets/audio/counters/' . rawurlencode($safeCounter . '.wav');
        } else {
            $playlist[] = 'assets/audio/counters/Loket.wav';
        }

        if ($counterNumber !== null && $counterNumber > 0) {
            foreach (self::numberToFiles($counterNumber) as $cf) {
                $playlist[] = $cf;
            }
        }

        return $playlist;
    }
}
