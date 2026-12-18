<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/config/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$data = request_payload();

// Honeypot: bots fill hidden fields, real users from the website never do.
if (!empty($data['botcheck'])) {
    json_response(['ok' => true, 'skipped' => true]);
}

// CSRF protection for same-site form submissions.
if (!Csrf::valid($data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null))) {
    json_response(['ok' => false, 'error' => 'Invalid or expired security token. Please refresh the page and try again.'], 403);
}

// Normalize input.
$name = Validation::text($data['name'] ?? $data['full_name'] ?? '', 120);
$email = Validation::email($data['email'] ?? '');
$phone = Validation::phone($data['phone'] ?? '');
$date = Validation::date($data['date'] ?? $data['reservation_date'] ?? '');
$time = Validation::time($data['time'] ?? $data['reservation_time'] ?? '');
$guestsRaw = $data['guests'] ?? $data['g'] ?? '';
$guests = filter_var($guestsRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]);
$message = Validation::text($data['message'] ?? '', 1000);
$language = Validation::language($data['language'] ?? 'en');
$consent = !empty($data['whatsapp_consent']) && $data['whatsapp_consent'] !== 'false';

$errors = [];
if ($name === '') $errors[] = 'Please enter your full name.';
if ($email === '') $errors[] = 'Please enter a valid email address.';
if ($phone === '') $errors[] = 'Please enter a valid phone number.';
if ($date === '') $errors[] = 'Please select a valid reservation date.';
if ($time === '') $errors[] = 'Please select a valid reservation time.';
if ($guests === false) $errors[] = 'Please select a valid number of guests.';

if ($date !== '') {
    $today = new DateTimeImmutable('today');
    $chosen = new DateTimeImmutable($date);
    $max = $today->modify('+1 year');
    if ($chosen < $today || $chosen > $max) {
        $errors[] = 'Please choose a date between today and one year from now.';
    }
}

if ($errors) {
    json_response(['ok' => false, 'error' => 'Please check the reservation details.', 'errors' => $errors], 422);
}

try {
    $pdo = Database::connect();
} catch (Throwable $e) {
    error_log('DARNA database connection failed: ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'The reservation service is temporarily unavailable. Please try again later.'], 503);
}

$limitMax = Env::int('RATE_LIMIT_MAX', 5);
$limitWindow = Env::int('RATE_LIMIT_WINDOW_MINUTES', 10);
if (!RateLimiter::allow($pdo, $limitMax, $limitWindow)) {
    json_response(['ok' => false, 'error' => 'Too many reservation attempts. Please wait a few minutes or call us directly.'], 429);
}

$service = new ReservationService($pdo);
$data = [
    'reference' => Validation::reference(),
    'full_name' => $name,
    'email' => $email,
    'phone' => $phone,
    'reservation_date' => $date,
    'reservation_time' => $time,
    'guests' => (int) $guests,
    'message' => $message,
    'language' => $language,
];

if ($service->isDuplicate($data)) {
    json_response([
        'ok' => false,
        'error' => 'This reservation appears to have already been submitted. Please call us if you need to change it.',
    ], 409);
}

try {
    $reservation = $service->create($data);
} catch (Throwable $e) {
    error_log('DARNA reservation insert failed: ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'We could not save your reservation. Please try again or call us directly.'], 500);
}

if (empty($reservation['id'])) {
    json_response(['ok' => false, 'error' => 'We could not retrieve your reservation. Please call us.'], 500);
}

// Notifications are best-effort and must never affect the saved reservation.
$notificationStatus = ['admin_email' => 'failed', 'customer_email' => 'failed', 'admin_whatsapp' => 'failed'];
try {
    $notifier = new NotificationService($pdo);
    $notificationStatus = $notifier->notify($reservation, $consent);
} catch (Throwable $e) {
    error_log('DARNA notification pipeline failed: ' . $e->getMessage());
}

json_response([
    'ok' => true,
    'message' => 'Reservation saved successfully.',
    'reservation' => [
        'id' => (int) $reservation['id'],
        'reference' => $reservation['reference'],
        'full_name' => $reservation['full_name'],
        'name' => $reservation['full_name'],
        'email' => $reservation['email'],
        'phone' => $reservation['phone'],
        'date' => $reservation['reservation_date'],
        'time' => $reservation['reservation_time'],
        'guests' => (int) $reservation['guests'],
        'status' => $reservation['status'],
        'language' => $reservation['language'],
    ],
    'notifications' => $notificationStatus,
], 201);
