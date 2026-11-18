<?php

namespace App\Services;

class RateLimiterService
{
    private static function getStorePath(): string
    {
        $dir = storage_path('framework/cache');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir . DIRECTORY_SEPARATOR . 'rate_limits.json';
    }

    /**
     * Ejecuta una operación atómica sobre el almacén de límites con bloqueo exclusivo.
     */
    private static function withStore(callable $callback, bool $write = false): mixed
    {
        $path = self::getStorePath();
        $mode = is_file($path) ? 'c+' : 'w+';
        $fp = @fopen($path, $mode);
        if ($fp === false) {
            $empty = [];
            return $callback($empty);
        }

        try {
            @flock($fp, LOCK_EX);
            rewind($fp);
            $raw = stream_get_contents($fp);
            if (is_string($raw) && str_starts_with($raw, "\xEF\xBB\xBF")) {
                $raw = substr($raw, 3);
            }
            $store = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
            if (!is_array($store)) {
                $store = [];
            }

            $now = time();
            $changed = false;
            foreach ($store as $k => $entry) {
                if (!is_array($entry) || ($entry['expires_at'] ?? 0) <= $now) {
                    unset($store[$k]);
                    $changed = true;
                }
            }

            $result = $callback($store);

            if ($write || $changed) {
                $encoded = json_encode($store, JSON_UNESCAPED_SLASHES) ?: '{}';
                rewind($fp);
                ftruncate($fp, 0);
                fwrite($fp, $encoded);
                fflush($fp);
            }

            return $result;
        } finally {
            @flock($fp, LOCK_UN);
            @fclose($fp);
        }
    }

    public static function tooManyAttempts(string $key, int $maxAttempts = 8, int $decaySeconds = 300): bool
    {
        $hashed = hash('sha256', $key);
        return (bool) self::withStore(function (array $store) use ($hashed, $maxAttempts): bool {
            if (!isset($store[$hashed])) {
                return false;
            }
            $entry = $store[$hashed];
            if (($entry['expires_at'] ?? 0) <= time()) {
                return false;
            }
            return (int) ($entry['attempts'] ?? 0) >= $maxAttempts;
        }, false);
    }

    public static function hit(string $key, int $decaySeconds = 300): int
    {
        $hashed = hash('sha256', $key);
        return (int) self::withStore(function (array &$store) use ($hashed, $decaySeconds): int {
            $now = time();
            if (!isset($store[$hashed]) || ($store[$hashed]['expires_at'] ?? 0) <= $now) {
                $store[$hashed] = [
                    'attempts' => 1,
                    'expires_at' => $now + $decaySeconds,
                ];
            } else {
                $store[$hashed]['attempts'] = (int) ($store[$hashed]['attempts'] ?? 0) + 1;
            }
            return (int) $store[$hashed]['attempts'];
        }, true);
    }

    public static function clear(string $key): void
    {
        $hashed = hash('sha256', $key);
        self::withStore(function (array &$store) use ($hashed): void {
            unset($store[$hashed]);
        }, true);
    }

    public static function availableIn(string $key): int
    {
        $hashed = hash('sha256', $key);
        return (int) self::withStore(function (array $store) use ($hashed): int {
            if (!isset($store[$hashed])) {
                return 0;
            }
            return max(0, (int) ($store[$hashed]['expires_at'] ?? 0) - time());
        }, false);
    }
}
