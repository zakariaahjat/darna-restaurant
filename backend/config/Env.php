<?php
declare(strict_types=1);

/**
 * Lightweight .env reader (no extra Composer dependency).
 * Real environment variables always take precedence over .env values.
 */
final class Env
{
    private static ?array $values = null;

    public static function load(?string $path = null): void
    {
        if (self::$values !== null) {
            return;
        }

        self::$values = [];
        $path ??= dirname(__DIR__, 2) . '/.env';

        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (!str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            if ($value !== '' && in_array($value[0], ['"', "'"], true)) {
                $quote = $value[0];
                $value = substr($value, 1);
                if (str_ends_with($value, $quote)) {
                    $value = substr($value, 0, -1);
                }
            }

            self::$values[$key] = $value;
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        self::load();

        $value = getenv($key);
        if ($value !== false && $value !== '') {
            return $value;
        }

        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string) $_ENV[$key];
        }

        return self::$values[$key] ?? $default;
    }

    public static function int(string $key, int $default): int
    {
        $value = self::get($key);
        return $value === null || $value === '' ? $default : (int) $value;
    }
}
