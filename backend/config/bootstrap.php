<?php
declare(strict_types=1);

require_once __DIR__ . '/Env.php';

Env::load();
date_default_timezone_set(Env::get('APP_TIMEZONE', 'Africa/Casablanca') ?: 'Africa/Casablanca');

require_once __DIR__ . '/database.php';
require_once dirname(__DIR__) . '/services/Validation.php';
require_once dirname(__DIR__) . '/services/Csrf.php';
require_once dirname(__DIR__) . '/services/RateLimiter.php';
require_once dirname(__DIR__) . '/services/ReservationService.php';
require_once dirname(__DIR__) . '/services/NotificationService.php';

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function request_payload(): array
{
    $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    if (str_contains($contentType, 'application/json')) {
        $raw = file_get_contents('php://input') ?: '';
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    return $_POST;
}
