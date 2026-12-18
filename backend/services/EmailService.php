<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/config/mail.php';
require_once dirname(__DIR__) . '/templates/admin-reservation.php';
require_once dirname(__DIR__) . '/templates/customer-confirmation.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

final class EmailService
{
    private array $config;
    private array $lastError = [];

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? darna_mail_config();
    }

    public function sendAdmin(array $reservation, string $lang): array
    {
        $recipient = $this->config['admin'] ?? '';
        if ($recipient === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return $this->fail('ADMIN_EMAIL is not configured or invalid');
        }

        $template = darna_admin_reservation_email($reservation, $lang);
        return $this->send($recipient, $template['subject'], $template['html'], $template['text']);
    }

    public function sendCustomer(array $reservation, string $lang): array
    {
        $recipient = $reservation['email'] ?? '';
        if (!$recipient || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return $this->fail('Customer email is missing or invalid');
        }

        $template = darna_customer_confirmation_email($reservation, $lang);
        return $this->send($recipient, $template['subject'], $template['html'], $template['text']);
    }

    private function send(string $to, string $subject, string $html, string $text): array
    {
        if (!$this->smtpConfigured()) {
            return $this->fail('SMTP is not configured');
        }

        $mail = new PHPMailer(true);
        try {
            $mail->CharSet = 'UTF-8';
            $mail->isSMTP();
            $mail->Host = $this->config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $this->config['username'];
            $mail->Password = $this->config['password'];
            $mail->Port = (int) $this->config['port'];
            $mail->Timeout = (int) $this->config['timeout'];

            $encryption = strtolower((string) $this->config['encryption']);
            if (in_array($encryption, ['tls', 'starttls'], true)) {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($encryption === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            }

            $from = $this->config['from'] ?: $this->config['username'];
            $mail->setFrom($from, $this->config['from_name']);
            $mail->addAddress($to);
            $mail->addReplyTo($from, $this->config['from_name']);

            $mail->isHTML(true);
            $mail->Subject = $subject; // Subject contains no user input.
            $mail->Body = $html;
            $mail->AltBody = $text;

            $mail->send();
            return ['ok' => true, 'error' => null];
        } catch (PHPMailerException | Throwable $e) {
            // Do not expose SMTP credentials; only a short sanitized error message.
            return $this->fail('SMTP send failed: ' . mb_substr($e->getMessage(), 0, 220));
        }
    }

    private function smtpConfigured(): bool
    {
        foreach (['host', 'username', 'password', 'from'] as $key) {
            if (empty($this->config[$key])) {
                return false;
            }
        }
        return true;
    }

    private function fail(string $message): array
    {
        $this->lastError['message'] = $message;
        return ['ok' => false, 'error' => $message];
    }

    public function lastError(): ?string
    {
        return $this->lastError['message'] ?? null;
    }
}
