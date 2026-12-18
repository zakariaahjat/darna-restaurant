<?php
declare(strict_types=1);

/**
 * CLI test helper. Usage:
 *   php api/test-notifications.php <reservation_id> [--whatsapp]
 *
 * --whatsapp opts into the customer WhatsApp confirmation template.
 */
require_once dirname(__DIR__) . '/backend/config/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    json_response(['ok' => false, 'error' => 'CLI only'], 403);
}

$id = (int) ($argv[1] ?? 0);
$consent = in_array('--whatsapp', $argv, true);

if ($id <= 0) {
    fwrite(STDERR, "Usage: php api/test-notifications.php <reservation_id> [--whatsapp]\n");
    exit(1);
}

try {
    $pdo = Database::connect();
    $service = new ReservationService($pdo);
    $reservation = $service->findById($id);

    if (empty($reservation['id'])) {
        fwrite(STDERR, "Reservation #{$id} not found.\n");
        exit(1);
    }

    $notifier = new NotificationService($pdo);
    $results = $notifier->notify($reservation, $consent);

    echo json_encode([
        'ok' => true,
        'reservation_id' => $id,
        'reference' => $reservation['reference'],
        'notifications' => $results,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, "Test failed: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
