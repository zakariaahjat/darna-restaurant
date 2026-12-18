<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Env.php';

final class Csrf
{
    private const WINDOW_SECONDS = 7200;

    public static function issue(): string
    {
        $issued = time();
        $payload = (string) $issued;
        $signature = self::sign($payload);
        return base64_encode($payload . '|' . $signature);
    }

    public static function valid(?string $token): bool
    {
        if (!$token) {
            return false;
        }

        $decoded = base64_decode($token, true);
        if ($decoded === false || !str_contains($decoded, '|')) {
            return false;
        }

        [$issued, $signature] = explode('|', $decoded, 2);
        if (!ctype_digit($issued)) {
            return false;
        }

        $age = abs(time() - (int) $issued);
        return $age <= self::WINDOW_SECONDS && hash_equals(self::sign($issued), $signature);
    }

    private static function sign(string $payload): string
    {
        $secret = Env::get('CSRF_SECRET', '');
        if ($secret === '') {
            // Local/dev default only. Production must set CSRF_SECRET in .env.
            $secret = 'darna-dev-csrf-secret-change-me';
        }
        return hash_hmac('sha256', $payload, $secret);
    }
}
