<?php
declare(strict_types=1);

require_once __DIR__ . '/Env.php';

function darna_whatsapp_config(): array
{
    return [
        'access_token' => Env::get('WHATSAPP_ACCESS_TOKEN', ''),
        'phone_id'     => Env::get('WHATSAPP_PHONE_NUMBER_ID', ''),
        'business'     => Env::get('WHATSAPP_BUSINESS_NUMBER', ''),
        'version'      => Env::get('WHATSAPP_API_VERSION', 'v22.0'),
        'timeout'      => Env::int('WHATSAPP_TIMEOUT', 15),
        'admin_template' => Env::get('WHATSAPP_ADMIN_TEMPLATE_NAME', ''),
        'admin_lang'     => Env::get('WHATSAPP_ADMIN_TEMPLATE_LANG', 'en'),
        'customer_en'    => Env::get('WHATSAPP_CUSTOMER_TEMPLATE_NAME_EN', ''),
        'customer_fr'    => Env::get('WHATSAPP_CUSTOMER_TEMPLATE_NAME_FR', ''),
    ];
}
