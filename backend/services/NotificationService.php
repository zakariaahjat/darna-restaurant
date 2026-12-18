<?php
declare(strict_types=1);

require_once __DIR__ . '/EmailService.php';
require_once __DIR__ . '/WhatsAppService.php';

final class NotificationService
{
    private PDO $pdo;
    private EmailService $email;
    private WhatsAppService $whatsapp;

    public function __construct(PDO $pdo, ?EmailService $email = null, ?WhatsAppService $whatsapp = null)
    {
        $this->pdo = $pdo;
        $this->email = $email ?? new EmailService();
        $this->whatsapp = $whatsapp ?? new WhatsAppService();
    }

    /**
     * Send all notifications independently. Never throws an exception back to the reservation flow.
     *
     * @return array<string,array{status:string,error:string|null}>
     */
    public function notify(array $reservation, bool $customerWhatsappConsent = false): array
    {
        $results = [];

        $results['admin_email'] = $this->run(
            $reservation,
            'email',
            'admin_confirmation',
            $reservation['email'] ?? '',
            fn() => $this->email->sendAdmin($reservation, $reservation['language'] ?? 'en')
        );

        $results['customer_email'] = $this->run(
            $reservation,
            'email',
            'customer_confirmation',
            $reservation['email'] ?? '',
            fn() => $this->email->sendCustomer($reservation, $reservation['language'] ?? 'en')
        );

        $results['admin_whatsapp'] = $this->run(
            $reservation,
            'whatsapp',
            'admin_alert',
            (string) (darna_whatsapp_config()['business'] ?? ''),
            fn() => $this->whatsapp->sendAdmin($reservation)
        );

        if ($customerWhatsappConsent) {
            $results['customer_whatsapp'] = $this->run(
                $reservation,
                'whatsapp',
                'customer_confirmation',
                $reservation['phone'] ?? '',
                fn() => $this->whatsapp->sendCustomer($reservation, true)
            );
        }

        return $results;
    }

    private function run(
        array $reservation,
        string $channel,
        string $type,
        string $recipient,
        callable $sender
    ): array {
        $ref = (string) $reservation['reference'];
        $dedupeKey = $ref . '|' . $channel . '|' . $type;

        if ($this->alreadySucceeded($dedupeKey)) {
            return ['status' => 'skipped_duplicate', 'error' => null];
        }

        $this->log($reservation, $channel, $recipient, $type, 'pending', null, $dedupeKey);

        try {
            $result = $sender();
        } catch (Throwable $e) {
            $result = ['ok' => false, 'error' => 'Notification exception: ' . mb_substr($e->getMessage(), 0, 180)];
        }

        if (!empty($result['skipped'])) {
            $this->deleteLog($dedupeKey);
            return ['status' => 'skipped', 'error' => $result['error'] ?? null];
        }

        $ok = !empty($result['ok']);
        $error = $ok ? null : (string) ($result['error'] ?? 'Unknown notification error');
        $this->log($reservation, $channel, $recipient, $type, $ok ? 'success' : 'failed', $error, $dedupeKey);

        return ['status' => $ok ? 'success' : 'failed', 'error' => $error];
    }

    private function alreadySucceeded(string $dedupeKey): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT 1 FROM notification_logs WHERE dedupe_key = :key AND status = 'success' LIMIT 1"
        );
        $stmt->execute([':key' => $dedupeKey]);
        return (bool) $stmt->fetchColumn();
    }

    private function log(
        array $reservation,
        string $channel,
        string $recipient,
        string $type,
        string $status,
        ?string $error,
        string $dedupeKey
    ): void {
        $sql = <<<SQL
INSERT INTO notification_logs (reservation_id, channel, recipient, notification_type, status, error_message, dedupe_key)
VALUES (:rid, :channel, :recipient, :type, :status, :error, :dedupe)
ON DUPLICATE KEY UPDATE
  status = VALUES(status),
  recipient = VALUES(recipient),
  error_message = VALUES(error_message),
  created_at = CURRENT_TIMESTAMP
SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':rid' => (int) $reservation['id'],
            ':channel' => $channel,
            ':recipient' => mb_substr($recipient, 0, 190),
            ':type' => $type,
            ':status' => $status,
            ':error' => $error === null ? null : mb_substr($error, 0, 500),
            ':dedupe' => mb_substr($dedupeKey, 0, 120),
        ]);
    }

    private function deleteLog(string $dedupeKey): void
    {
        $this->pdo->prepare('DELETE FROM notification_logs WHERE dedupe_key = :key')
            ->execute([':key' => $dedupeKey]);
    }
}
