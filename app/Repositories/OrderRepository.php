<?php

namespace App\Repositories;

use App\Core\Database;
use App\Core\Listing;
use App\Models\Order;
use App\Services\StockException;
use PDO;
use RuntimeException;
use Throwable;

final class OrderRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function paginate(array $get): array
    {
        $base   = ['o.deleted_at IS NULL'];
        $where  = $base;
        $params = [];

        // Recherche : numéro, nom du client ou de l'employé
        $q = Listing::text($get, 'q');
        if ($q !== '') {
            $where[] = Listing::search([
                "(cu.prenom || ' ' || cu.nom)", "(cu.nom || ' ' || cu.prenom)",
                "(u.prenom || ' ' || u.nom)",
            ], $q, $params, 's', 'o.id');
        }

        // Filtre statut
        $statut = Listing::choice($get, 'statut', array_keys(Order::STATUTS));
        if ($statut !== '') {
            $where[] = 'o.statut = :statut';
            $params['statut'] = $statut;
        }

        // Filtre client (nom, prénom ou téléphone)
        $client = Listing::text($get, 'client');
        if ($client !== '') {
            $where[] = Listing::search([
                "(cu.prenom || ' ' || cu.nom)", "(cu.nom || ' ' || cu.prenom)", 'cu.telephone',
            ], $client, $params, 'c');
        }

        // Filtre par identifiant de client (lien depuis la fiche client)
        $cid = (int) Listing::text($get, 'client_id', 12);
        if ($cid > 0) {
            $where[] = 'o.customer_id = :cid';
            $params['cid'] = $cid;
        }

        // Filtre période (jours inclus, heure locale)
        $du = Listing::date($get, 'du');
        $au = Listing::date($get, 'au');
        if ($du !== null && $au !== null && $du > $au) {
            [$du, $au] = [$au, $du];
        }
        if ($du !== null) {
            $where[] = 'o.created_at >= :du';
            $params['du'] = Listing::utcBounds($du, false);
        }
        if ($au !== null) {
            $where[] = 'o.created_at < :au';
            $params['au'] = Listing::utcBounds($au, true);
        }

        return Listing::run($this->db, [
            'select'       => 'o.id, o.created_at, o.total, o.statut, o.customer_id,
                cu.prenom AS client_prenom, cu.nom AS client_nom,
                u.prenom AS emp_prenom, u.nom AS emp_nom',
            'from'         => 'orders o
                LEFT JOIN customers cu ON cu.id = o.customer_id
                LEFT JOIN users u ON u.id = o.user_id',
            'where'        => $where,
            'params'       => $params,
            'sorts'        => [
                'id'      => 'o.id',
                'client'  => 'cu.nom COLLATE NOCASE',
                'date'    => 'o.created_at',
                'total'   => 'o.total',
                'statut'  => 'o.statut',
                'employe' => 'u.nom COLLATE NOCASE',
            ],
            'default_sort' => 'date',
            'default_dir'  => 'desc',
            'tiebreak'     => 'o.id',
            'filtered'     => count($where) > count($base),
        ], $get);
    }

        /** Commande + client + employé en une requête. Aucun email ni mot de passe n'est sélectionné. */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.id, o.statut, o.total, o.created_at, o.updated_at, o.customer_id, o.user_id,
                    cu.prenom AS client_prenom, cu.nom AS client_nom,
                    cu.telephone AS client_telephone, cu.deleted_at AS client_supprime,
                    u.prenom AS emp_prenom, u.nom AS emp_nom
             FROM orders o
             LEFT JOIN customers cu ON cu.id = o.customer_id
             LEFT JOIN users u ON u.id = o.user_id
             WHERE o.id = :id AND o.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Toutes les lignes avec produit et catégorie, en une seule requête. */
    public function lines(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT l.id, l.product_id, l.quantite, l.prix_unitaire, l.stock_applied,
                    l.quantite * l.prix_unitaire AS sous_total,
                    p.nom AS produit, p.deleted_at AS produit_supprime, c.nom AS categorie
             FROM order_lines l
             LEFT JOIN products p ON p.id = l.product_id
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE l.order_id = :id
             ORDER BY l.id'
        );
        $stmt->execute(['id' => $orderId]);
        return $stmt->fetchAll();
    }

        /** Commande et toutes ses lignes en une transaction : tout ou rien. */
    public function create(array $d, int $userId): int
    {
        return $this->atomic(function () use ($d, $userId): int {
            $this->db->prepare(
                'INSERT INTO orders (customer_id, user_id, statut, total) VALUES (:c, :u, :s, 0)'
            )->execute(['c' => $d['customer_id'], 'u' => $userId, 's' => $d['statut']]);
            $id = (int) $this->db->lastInsertId();

            $this->insertLines($id, $d['lines']);
            $this->consumeStock($id);
            $this->refreshTotal($id);
            return $id;
        });
    }

    /** Remplace les lignes et recalcule le total, dans une transaction. */
    public function update(int $id, array $d, string $expectedStatut = 'en_attente'): bool
    {
        return $this->atomic(function () use ($id, $d, $expectedStatut): bool {
            // Le statut attendu est revérifié dans la transaction : une commande modifiée
            // ou verrouillée entre-temps n'est jamais écrasée.
            $st = $this->db->prepare(
                "UPDATE orders SET customer_id = :c, statut = :s, updated_at = datetime('now')
                 WHERE id = :id AND deleted_at IS NULL AND statut = :old"
            );
            $st->execute(['c' => $d['customer_id'], 's' => $d['statut'], 'id' => $id, 'old' => $expectedStatut]);
            if ($st->rowCount() === 0) {
                return false;
            }

            $this->restoreStock($id);   // on rend d'abord le stock des anciennes lignes
            $this->db->prepare('DELETE FROM order_lines WHERE order_id = :id')->execute(['id' => $id]);
            $this->insertLines($id, $d['lines']);
            if ($d['statut'] !== 'annulee') {   // une commande annulée ne réserve plus rien
                $this->consumeStock($id);
            }
            $this->refreshTotal($id);
            return true;
        });
    }

    /** Changement de statut seul (lignes et prix intacts). Faux si le statut a changé entre-temps. */
    public function updateStatus(int $id, string $from, string $to): bool
    {
        return $this->atomic(function () use ($id, $from, $to): bool {
            $st = $this->db->prepare(
                "UPDATE orders SET statut = :to, updated_at = datetime('now')
                 WHERE id = :id AND deleted_at IS NULL AND statut = :from"
            );
            $st->execute(['to' => $to, 'id' => $id, 'from' => $from]);
            if ($st->rowCount() !== 1) {
                return false;
            }
            if ($to === 'annulee') {   // annulation : le stock réservé revient en rayon
                $this->restoreStock($id);
            }
            return true;
        });
    }

    /**
     * Décompte le stock des produits suivis pour les lignes de la commande (dans la transaction en cours).
     * Chaque ligne décomptée est marquée stock_applied = 1 : seules ces lignes seront rendues à l'annulation.
     * @throws StockException si le stock est insuffisant (la transaction est alors annulée)
     */
    private function consumeStock(int $orderId): void
    {
        $lines = $this->db->prepare('SELECT id, product_id, quantite FROM order_lines WHERE order_id = :o');
        $lines->execute(['o' => $orderId]);
        $take = $this->db->prepare(
            "UPDATE products SET stock = stock - :q, updated_at = datetime('now')
             WHERE id = :p AND stock IS NOT NULL AND stock >= :q"
        );
        $mark = $this->db->prepare('UPDATE order_lines SET stock_applied = 1 WHERE id = :id');
        $info = $this->db->prepare('SELECT nom, stock FROM products WHERE id = :p');

        foreach ($lines->fetchAll() as $l) {
            $take->execute(['q' => (int) $l['quantite'], 'p' => (int) $l['product_id']]);
            if ($take->rowCount() === 1) {
                $mark->execute(['id' => $l['id']]);
                continue;
            }
            $info->execute(['p' => (int) $l['product_id']]);
            $p = $info->fetch();
            if ($p && $p['stock'] !== null) {   // suivi mais insuffisant (un produit non suivi passe sans décompte)
                throw new StockException((string) $p['nom'], (int) $p['stock']);
            }
        }
    }

    /** Remet en stock les lignes qui avaient été décomptées (stock_applied = 1). */
    private function restoreStock(int $orderId): void
    {
        $this->db->prepare(
            "UPDATE products SET stock = stock + COALESCE(
                 (SELECT SUM(l.quantite) FROM order_lines l
                  WHERE l.order_id = :o AND l.product_id = products.id AND l.stock_applied = 1), 0),
                 updated_at = datetime('now')
             WHERE stock IS NOT NULL
               AND id IN (SELECT product_id FROM order_lines WHERE order_id = :o2 AND stock_applied = 1)"
        )->execute(['o' => $orderId, 'o2' => $orderId]);
    }

    private function insertLines(int $orderId, array $lines): void
    {
        $st = $this->db->prepare(
            'INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire) VALUES (:o, :p, :q, :pu)'
        );
        foreach ($lines as $l) {
            $st->execute([
                'o' => $orderId, 'p' => (int) $l['product_id'],
                'q' => (int) $l['quantite'], 'pu' => (int) $l['prix_unitaire'],
            ]);
        }
    }

    /** Le total est toujours recalculé par SQL à partir des lignes enregistrées. */
    private function refreshTotal(int $orderId): void
    {
        $this->db->prepare(
            'UPDATE orders SET total = (SELECT COALESCE(SUM(quantite * prix_unitaire), 0) FROM order_lines WHERE order_id = :o)
             WHERE id = :id'
        )->execute(['o' => $orderId, 'id' => $orderId]);
    }

    private function atomic(callable $work): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $work();
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}