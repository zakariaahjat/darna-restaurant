<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/config/bootstrap.php';


header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

json_response(['ok' => true, 'csrf_token' => Csrf::issue()]);
