<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/Validation.php';

function darna_email_layout(string $title, string $preheader, string $bodyHtml): string
{
    $title = Validation::e($title);
    $preheader = Validation::e($preheader);

    return <<<HTML
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{$title}</title>
</head>
<body style="margin:0;padding:0;background:#0A0A09;font-family:Georgia,'Times New Roman',serif;color:#F4ECDF;">
  <div style="display:none;font-size:1px;color:#0A0A09;max-height:0;max-width:0;opacity:0;overflow:hidden;">{$preheader}</div>
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#0A0A09;padding:28px 12px;">
    <tr><td align="center">
      <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background:#141310;border:1px solid rgba(197,164,109,.35);">
        <tr><td style="padding:28px 32px 18px;text-align:center;border-bottom:1px solid rgba(197,164,109,.28);">
          <div style="font-size:28px;letter-spacing:6px;color:#F4ECDF;">DARNA</div>
          <div style="font-size:12px;letter-spacing:3px;color:#C5A46D;text-transform:uppercase;margin-top:6px;">Moroccan family restaurant</div>
        </td></tr>
        <tr><td style="padding:30px 32px;">{$bodyHtml}</td></tr>
        <tr><td style="padding:22px 32px;background:#100F0E;border-top:1px solid rgba(197,164,109,.25);text-align:center;font-size:12px;line-height:1.7;color:rgba(244,236,223,.65);">
          DARNA — “Our home” &nbsp;•&nbsp; Marrakech, Morocco<br>
          <span style="color:#C5A46D;">A family restaurant, a family table.</span>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;
}
