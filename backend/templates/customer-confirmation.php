<?php
declare(strict_types=1);

require_once __DIR__ . '/layout.php';

/**
 * @param array $r reservation row
 * @return array{html:string,text:string,subject:string}
 */
function darna_customer_confirmation_email(array $r, string $lang): array
{
    $fr = $lang === 'fr';
    $e = fn($v) => Validation::e((string) $v);

    $subject = $fr ? 'Votre réservation chez DARNA — Demande reçue' : 'Your Reservation at DARNA — Request Received';
    $heading = $fr ? 'Merci, ' . $e($r['full_name']) . ' !' : 'Thank you, ' . $e($r['full_name']) . '!';
    $intro = $fr
        ? 'Nous avons bien reçu votre demande de réservation. Notre équipe vous confirmera votre table par téléphone ou WhatsApp dans les plus brefs délais.'
        : 'We have received your reservation request. Our team will confirm your table by phone or WhatsApp as soon as possible.';
    $pending = $fr
        ? 'Votre réservation est actuellement en attente de confirmation. Elle n’est pas encore confirmée.'
        : 'Your reservation is currently pending confirmation. It is not confirmed yet.';

    $labels = $fr ? [
        'ref' => 'Référence de réservation', 'date' => 'Date', 'time' => 'Heure',
        'guests' => 'Nombre de personnes', 'status' => 'Statut', 'contact' => 'Nous contacter',
    ] : [
        'ref' => 'Booking reference', 'date' => 'Date', 'time' => 'Time',
        'guests' => 'Guests', 'status' => 'Status', 'contact' => 'Contact us',
    ];

    $rows = [
        [$labels['ref'], '#' . $e($r['reference'])],
        [$labels['date'], $e($r['reservation_date'])],
        [$labels['time'], $e($r['reservation_time'])],
        [$labels['guests'], $e($r['guests'])],
        [$labels['status'], $e($r['status']) . ($fr ? ' (en attente)' : ' (pending)')],
    ];

    $rowHtml = '';
    foreach ($rows as [$label, $value]) {
        $rowHtml .= "<tr><td style=\"padding:10px 0;border-bottom:1px solid rgba(197,164,109,.16);font-size:12px;letter-spacing:1px;text-transform:uppercase;color:#C5A46D;\">{$label}</td>"
            . "<td style=\"padding:10px 0;border-bottom:1px solid rgba(197,164,109,.16);font-size:15px;color:#F4ECDF;\">{$value}</td></tr>";
    }

    $phone = Validation::e(Env::get('RESTAURANT_PHONE', '+212 6 51 36 03 73') ?? '');
    $address = Validation::e(Env::get('RESTAURANT_ADDRESS', 'Marrakech, Morocco') ?? '');
    $body = '<h1 style="margin:0 0 10px;font-size:26px;font-weight:400;color:#F4ECDF;">' . $heading . '</h1>'
        . '<p style="margin:0 0 18px;font-size:15px;line-height:1.7;color:rgba(244,236,223,.82);">' . $e($intro) . '</p>'
        . '<p style="margin:0 0 24px;padding:14px 16px;border-left:2px solid #C5A46D;background:rgba(197,164,109,.08);font-size:14px;line-height:1.6;color:#F4ECDF;">' . $e($pending) . '</p>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0">' . $rowHtml . '</table>'
        . '<p style="margin:26px 0 6px;font-size:14px;line-height:1.7;color:rgba(244,236,223,.78);">' . $labels['contact'] . '<br>' . $phone . '<br>' . $address . '</p>'
        . '<p style="margin:18px 0 0;font-size:13px;color:#C5A46D;">DARNA — ' . ($fr ? 'notre maison' : 'our home') . '.</p>';

    $textLines = [
        strip_tags($heading), strip_tags($intro), strip_tags($pending), '',
    ];
    foreach ($rows as [$label, $value]) {
        $textLines[] = $label . ': ' . html_entity_decode($value, ENT_QUOTES, 'UTF-8');
    }
    $textLines[] = '';
    $textLines[] = $labels['contact'] . ':';
    $textLines[] = html_entity_decode($phone, ENT_QUOTES, 'UTF-8');
    $textLines[] = html_entity_decode($address, ENT_QUOTES, 'UTF-8');

    return [
        'subject' => $subject,
        'html' => darna_email_layout($subject, $subject, $body),
        'text' => implode("\n", $textLines),
    ];
}
