<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class LoginAttemptRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function record(string $email, string $ip): void
    {
        $this->db->prepare(
            'INSERT INTO login_attempts (email, ip_address, attempted_at) VALUES (:email, :ip, :at)'
        )->execute(['email' => $email, 'ip' => $ip, 'at' => gmdate('Y-m-d H:i:s')]);

        // Nettoyage des anciennes tentatives
        $this->db->prepare('DELETE FROM login_attempts WHERE attempted_at < :limit')
            ->execute(['limit' => gmdate('Y-m-d H:i:s', time() - 86400)]);
    }

    public function countByEmailAndIp(string $email, string $ip, int $minutes): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE email = :email AND ip_address = :ip AND attempted_at > :since'
        );
        $stmt->execute(['email' => $email, 'ip' => $ip, 'since' => $this->since($minutes)]);
        return (int) $stmt->fetchColumn();
    }

    public function countByIp(string $ip, int $minutes): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE ip_address = :ip AND attempted_at > :since'
        );
        $stmt->execute(['ip' => $ip, 'since' => $this->since($minutes)]);
        return (int) $stmt->fetchColumn();
    }

    public function clear(string $email, string $ip): void
    {
        $this->db->prepare('DELETE FROM login_attempts WHERE email = :email AND ip_address = :ip')
            ->execute(['email' => $email, 'ip' => $ip]);
    }

    public function clearEmail(string $email): void
    {
        $this->db->prepare('DELETE FROM login_attempts WHERE email = :email')->execute(['email' => $email]);
    }

    private function since(int $minutes): string
    {
        return gmdate('Y-m-d H:i:s', time() - $minutes * 60);
    }
}