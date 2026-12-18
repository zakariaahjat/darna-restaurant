<?php
declare(strict_types=1);

require_once __DIR__ . '/Env.php';

function darna_mail_config(): array
{
    return [
        'host'       => Env::get('SMTP_HOST', ''),
        'port'       => Env::int('SMTP_PORT', 587),
        'username'   => Env::get('SMTP_USERNAME', ''),
        'password'   => Env::get('SMTP_PASSWORD', ''),
        'encryption' => strtolower(Env::get('SMTP_ENCRYPTION', 'tls')),
        'timeout'    => Env::int('SMTP_TIMEOUT', 15),
        'from'       => Env::get('MAIL_FROM', ''),
        'from_name'  => Env::get('MAIL_FROM_NAME', 'DARNA Restaurant'),
        'admin'      => Env::get('ADMIN_EMAIL', ''),
        'phone'      => Env::get('RESTAURANT_PHONE', '+212 6 51 36 03 73'),
        'address'    => Env::get('RESTAURANT_ADDRESS', 'Marrakech, Morocco'),
    ];
}
