<?php
declare(strict_types=1);

require_once __DIR__ . '/layout.php';

/**
 * @param array $r reservation row
 * @return array{html:string,text:string,subject:string}
 */
function darna_admin_reservation_email(array $r, string $lang): array
{
    $fr = $lang === 'fr';
    $e = fn($v) => Validation::e((string) $v);

    $subject = $fr ? 'Nouvelle réservation — DARNA Restaurant' : 'New Reservation — DARNA Restaurant';
    $heading = $fr ? 'Nouvelle réservation reçue' : 'New reservation received';
    $intro = $fr
        ? 'Une nouvelle demande de réservation a été envoyée depuis le site web.'
        : 'A new reservation request was submitted from the website.';

    $labels = $fr ? [
        'ref' => 'Référence', 'name' => 'Nom complet', 'email' => 'E-mail', 'phone' => 'Téléphone',
        'date' => 'Date', 'time' => 'Heure', 'guests' => 'Personnes', 'message' => 'Message',
        'submitted' => 'Reçue le', 'status' => 'Statut', 'dashboard' => 'Voir dans le tableau de bord',
    ] : [
        'ref' => 'Reservation reference', 'name' => 'Full name', 'email' => 'Email', 'phone' => 'Phone',
        'date' => 'Date', 'time' => 'Time', 'guests' => 'Guests', 'message' => 'Message',
        'submitted' => 'Submitted at', 'status' => 'Status', 'dashboard' => 'View in admin dashboard',
    ];

    $rows = [
        [$labels['ref'], '#' . $e($r['reference'])],
        [$labels['name'], $e($r['full_name'])],
        [$labels['email'], $e($r['email'])],
        [$labels['phone'], $e($r['phone'])],
        [$labels['date'], $e($r['reservation_date'])],
        [$labels['time'], $e($r['reservation_time'])],
        [$labels['guests'], $e($r['guests'])],
        [$labels['message'], $e($r['message'] ?? '') ?: '—'],
        [$labels['submitted'], $e($r['created_at'])],
        [$labels['status'], $e($r['status'])],
    ];

    $rowHtml = '';
    foreach ($rows as [$label, $value]) {
        $rowHtml .= "<tr><td style=\"padding:10px 0;border-bottom:1px solid rgba(197,164,109,.16);font-size:12px;letter-spacing:1px;text-transform:uppercase;color:#C5A46D;\">{$label}</td>"
            . "<td style=\"padding:10px 0;border-bottom:1px solid rgba(197,164,109,.16);font-size:15px;color:#F4ECDF;\">{$value}</td></tr>";
    }

    $dashboard = trim((string) (Env::get('ADMIN_DASHBOARD_URL', '') ?? ''));
    $dashHtml = $dashboard !== ''
        ? '<p style="margin:24px 0 0;"><a href="' . $e($dashboard) . '" style="background:#C5A46D;color:#0A0A09;padding:12px 18px;text-decoration:none;letter-spacing:1px;font-size:13px;">' . $labels['dashboard'] . '</a></p>'
        : '';

    $body = '<h1 style="margin:0 0 10px;font-size:26px;font-weight:400;color:#F4ECDF;">' . $e($heading) . '</h1>'
        . '<p style="margin:0 0 24px;font-size:15px;line-height:1.7;color:rgba(244,236,223,.78);">' . $e($intro) . '</p>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0">' . $rowHtml . '</table>' . $dashHtml;

    $textLines = ["{$heading}", "{$intro}", ''];
    foreach ($rows as [$label, $value]) {
        $textLines[] = $label . ': ' . html_entity_decode($value, ENT_QUOTES, 'UTF-8');
    }
    if ($dashboard !== '') {
        $textLines[] = $labels['dashboard'] . ': ' . $dashboard;
    }

    return [
        'subject' => $subject,
        'html' => darna_email_layout($subject, $heading, $body),
        'text' => implode("\n", $textLines),
    ];
}
