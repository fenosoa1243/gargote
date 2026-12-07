<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class PasswordResetRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** Un seul jeton actif par utilisateur. */
    public function create(int $userId, string $tokenHash, string $expiresAt): void
    {
        $this->deleteForUser($userId);
        $stmt = $this->db->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, :expires_at)'
        );
        $stmt->execute(['user_id' => $userId, 'token_hash' => $tokenHash, 'expires_at' => $expiresAt]);
    }

    public function findValid(string $tokenHash): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT pr.*, u.email, u.statut
             FROM password_resets pr
             JOIN users u ON u.id = pr.user_id
             WHERE pr.token_hash = :hash AND pr.expires_at > :now
             LIMIT 1'
        );
        $stmt->execute(['hash' => $tokenHash, 'now' => gmdate('Y-m-d H:i:s')]);
        return $stmt->fetch() ?: null;
    }

    public function deleteForUser(int $userId): void
    {
        $this->db->prepare('DELETE FROM password_resets WHERE user_id = :id')->execute(['id' => $userId]);
    }
}