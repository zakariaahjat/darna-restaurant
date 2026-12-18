<?php
declare(strict_types=1);

final class ReservationService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function isDuplicate(array $data): bool
    {
        $cutoff = date('Y-m-d H:i:s', time() - 300);
        $stmt = $this->pdo->prepare(<<<SQL
SELECT 1 FROM reservations
WHERE email = :email AND phone = :phone AND reservation_date = :date AND reservation_time = :time
  AND created_at >= :cutoff
LIMIT 1
SQL);
        $stmt->execute([
            ':email' => $data['email'],
            ':phone' => $data['phone'],
            ':date' => $data['reservation_date'],
            ':time' => $data['reservation_time'],
            ':cutoff' => $cutoff,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    public function create(array $data): array
    {
        $stmt = $this->pdo->prepare(<<<SQL
INSERT INTO reservations
  (reference, full_name, email, phone, reservation_date, reservation_time, guests, message, language, status)
VALUES
  (:reference, :full_name, :email, :phone, :reservation_date, :reservation_time, :guests, :message, :language, 'Pending')
SQL);

        $stmt->execute([
            ':reference' => $data['reference'],
            ':full_name' => $data['full_name'],
            ':email' => $data['email'],
            ':phone' => $data['phone'],
            ':reservation_date' => $data['reservation_date'],
            ':reservation_time' => $data['reservation_time'],
            ':guests' => $data['guests'],
            ':message' => $data['message'],
            ':language' => $data['language'],
        ]);

        return $this->findById((int) $this->pdo->lastInsertId());
    }

    public function findById(int $id): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM reservations WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: [];
    }
}
