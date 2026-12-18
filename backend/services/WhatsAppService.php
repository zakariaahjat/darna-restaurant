<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/whatsapp.php';

final class WhatsAppService
{
    private array $config;
    private ?string $lastError = null;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? darna_whatsapp_config();
    }

    /**
     * Business-initiated admin alert via an approved template.
     */
    public function sendAdmin(array $reservation): array
    {
        $template = (string) $this->config['admin_template'];
        $language = (string) $this->config['admin_lang'];

        if ($template === '') {
            return $this->fail('WHATSAPP_ADMIN_TEMPLATE_NAME is not configured');
        }

        $params = [
            $reservation['reference'],
            $reservation['full_name'],
            $reservation['reservation_date'],
            $reservation['reservation_time'],
            (string) $reservation['guests'],
            $reservation['phone'],
            $reservation['email'],
            $reservation['status'],
        ];

        return $this->sendTemplate(
            $this->config['business'] ?? '',
            $template,
            $language,
            $params
        );
    }

    /**
     * Customer confirmation via approved template, only with explicit opt-in.
     */
    public function sendCustomer(array $reservation, bool $consent): array
    {
        if (!$consent) {
            return ['ok' => false, 'skipped' => true, 'error' => 'Customer WhatsApp consent not provided'];
        }

        $lang = ($reservation['language'] ?? 'en') === 'fr' ? 'fr' : 'en';
        $template = (string) ($lang === 'fr' ? $this->config['customer_fr'] : $this->config['customer_en']);
        if ($template === '') {
            return $this->fail('Customer WhatsApp template is not configured for ' . strtoupper($lang));
        }

        $params = [
            explode(' ', trim($reservation['full_name']))[0],
            $reservation['reference'],
            $reservation['reservation_date'],
            $reservation['reservation_time'],
            (string) $reservation['guests'],
        ];

        return $this->sendTemplate(
            $reservation['phone'] ?? '',
            $template,
            $lang,
            $params
        );
    }

    private function sendTemplate(string $to, string $template, string $language, array $params): array
    {
        if (!$this->configured()) {
            return $this->fail('WhatsApp Cloud API is not configured');
        }

        $to = $this->normalizePhone($to);
        if ($to === '') {
            return $this->fail('WhatsApp recipient phone number is invalid');
        }

        $components = [[
            'type' => 'body',
            'parameters' => array_map(
                static fn($value) => ['type' => 'text', 'text' => mb_substr((string) $value, 0, 200)],
                $params
            ),
        ]];

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $template,
                'language' => ['code' => $language],
                'components' => $components,
            ],
        ];

        $version = rawurlencode((string) $this->config['version']);
        $phoneId = rawurlencode((string) $this->config['phone_id']);
        $url = "https://graph.facebook.com/{$version}/{$phoneId}/messages";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->config['access_token'],
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => (int) $this->config['timeout'],
            CURLOPT_TIMEOUT => (int) $this->config['timeout'],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return $this->fail('WhatsApp API cURL error: ' . mb_substr($curlError, 0, 180));
        }

        $json = json_decode($raw, true);
        if ($status < 200 || $status >= 300 || !is_array($json)) {
            $apiMessage = is_array($json) && isset($json['error']['message'])
                ? (string) $json['error']['message']
                : mb_substr((string) $raw, 0, 180);
            return $this->fail('WhatsApp API error (' . $status . '): ' . $apiMessage);
        }

        return ['ok' => true, 'error' => null, 'message_id' => $json['messages'][0]['id'] ?? null];
    }

    private function configured(): bool
    {
        return !empty($this->config['access_token'])
            && !empty($this->config['phone_id'])
            && !empty($this->config['business']);
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone) ?? '';
        return $phone !== '' ? $phone : '';
    }

    private function fail(string $message): array
    {
        $this->lastError = $message;
        return ['ok' => false, 'error' => $message];
    }

    public function lastError(): ?string
    {
        return $this->lastError;
    }
}
