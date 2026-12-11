<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class NotificationRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function create(int $userId, string $type, array $data, ?string $url, ?string $ref = null): int
    {
        $this->db->prepare(
            'INSERT INTO notifications (user_id, type, data, url, ref) VALUES (:u, :t, :d, :url, :ref)'
        )->execute([
            'u' => $userId, 't' => $type, 'd' => json_encode($data, JSON_UNESCAPED_UNICODE), 'url' => $url, 'ref' => $ref,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Évite les doublons : une notification non lue existe-t-elle déjà pour cet objet ? */
    public function existsUnread(int $userId, string $ref): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM notifications WHERE user_id = :u AND ref = :r AND read_at IS NULL LIMIT 1');
        $st->execute(['u' => $userId, 'r' => $ref]);
        return (bool) $st->fetchColumn();
    }

    /** @return array<int,array> les plus récentes d'abord */
    public function listFor(int $userId, int $limit = 50): array
    {
        $st = $this->db->prepare(
            'SELECT id, type, data, url, created_at, read_at FROM notifications
             WHERE user_id = :u ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit
        );
        $st->execute(['u' => $userId]);
        return $st->fetchAll();
    }

    public function unreadCount(int $userId): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :u AND read_at IS NULL');
        $st->execute(['u' => $userId]);
        return (int) $st->fetchColumn();
    }

    /** Une notification n'est jamais lisible ni modifiable par un autre utilisateur que son destinataire. */
    public function find(int $id, int $userId): ?array
    {
        $st = $this->db->prepare('SELECT * FROM notifications WHERE id = :id AND user_id = :u');
        $st->execute(['id' => $id, 'u' => $userId]);
        return $st->fetch() ?: null;
    }

    public function markRead(int $id, int $userId): void
    {
        $this->db->prepare("UPDATE notifications SET read_at = datetime('now') WHERE id = :id AND user_id = :u AND read_at IS NULL")
            ->execute(['id' => $id, 'u' => $userId]);
    }

    public function markAllRead(int $userId): int
    {
        $st = $this->db->prepare("UPDATE notifications SET read_at = datetime('now') WHERE user_id = :u AND read_at IS NULL");
        $st->execute(['u' => $userId]);
        return $st->rowCount();
    }

    /** Destinataires des alertes de stock : gestionnaires et administrateurs actifs qui les ont activées. */
    public function stockRecipients(): array
    {
        return array_map('intval', $this->db->query(
            "SELECT id FROM users WHERE role IN ('gestionnaire', 'admin') AND statut = 'actif' AND notif_stock = 1"
        )->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Créateur d'une commande, s'il est actif et souhaite être prévenu des changements de statut. */
    public function orderCreatorToNotify(int $orderId): ?int
    {
        $st = $this->db->prepare(
            "SELECT u.id FROM orders o JOIN users u ON u.id = o.user_id
             WHERE o.id = :id AND u.statut = 'actif' AND u.notif_commandes = 1"
        );
        $st->execute(['id' => $orderId]);
        $v = $st->fetchColumn();
        return $v === false ? null : (int) $v;
    }

    /** @return array<int,array> produits à stock suivi qui ont atteint leur seuil */
    public function lowStock(array $productIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        if (!$ids) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $st = $this->db->prepare(
            "SELECT id, nom, stock, seuil_alerte FROM products
             WHERE id IN ($ph) AND deleted_at IS NULL AND stock IS NOT NULL AND stock <= seuil_alerte"
        );
        $st->execute($ids);
        return $st->fetchAll();
    }
}
