<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Env.php';

final class RateLimiter
{
    public static function allow(PDO $pdo, int $max = 5, int $windowMinutes = 10): bool
    {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $ip = trim(explode(',', $ip)[0]);
        $hash = hash('sha256', $ip . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? ''));

        $cutoff = date('Y-m-d H:i:s', time() - max(1, $windowMinutes) * 60);

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM rate_limit_hits WHERE ip_hash = :hash AND created_at >= :cutoff');
        $stmt->execute([':hash' => $hash, ':cutoff' => $cutoff]);
        $count = (int) $stmt->fetchColumn();

        if ($count >= max(1, $max)) {
            return false;
        }

        $insert = $pdo->prepare('INSERT INTO rate_limit_hits (ip_hash) VALUES (:hash)');
        $insert->execute([':hash' => $hash]);

        // Lightweight cleanup (1 in 20 requests) to keep the table small.
        if (random_int(1, 20) === 1) {
            $pdo->prepare('DELETE FROM rate_limit_hits WHERE created_at < :cutoff')
                ->execute([':cutoff' => date('Y-m-d H:i:s', time() - 86400)]);
        }

        return true;
    }
}
