<?php
declare(strict_types=1);

final class Validation
{
    public static function text(mixed $value, int $max = 120): string
    {
        $value = is_scalar($value) ? (string) $value : '';
        $value = trim(strip_tags($value));
        $value = preg_replace('/[\r\n]+/', ' ', $value) ?? '';
        return mb_substr($value, 0, $max);
    }

    public static function email(mixed $value): string
    {
        $value = self::text($value, 190);
        return filter_var($value, FILTER_VALIDATE_EMAIL) ? $value : '';
    }

    public static function phone(mixed $value): string
    {
        $value = self::text($value, 40);
        // Allow international +, digits, spaces, parentheses, dashes, dots.
        return preg_match('/^\+?[0-9 ().\-]{6,40}$/', $value) ? $value : '';
    }

    public static function date(mixed $value): string
    {
        $value = self::text($value, 20);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return '';
        }
        return $date->format('Y-m-d');
    }

    public static function time(mixed $value): string
    {
        $value = self::text($value, 10);
        $time = DateTimeImmutable::createFromFormat('!H:i', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$time || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return '';
        }
        return $time->format('H:i');
    }

    public static function language(mixed $value): string
    {
        $value = strtolower(self::text($value, 5));
        return in_array($value, ['en', 'fr'], true) ? $value : 'en';
    }

    public static function reference(): string
    {
        try {
            $random = strtoupper(bin2hex(random_bytes(3)));
        } catch (Throwable) {
            $random = strtoupper(substr((string) mt_rand(), 0, 6));
        }
        return 'DRN-' . date('Ymd') . '-' . substr($random, 0, 6);
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
