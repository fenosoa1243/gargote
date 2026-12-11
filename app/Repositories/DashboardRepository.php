<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Agrégats du tableau de bord. Règles de calcul :
 *  - seules les commandes non supprimées comptent (deleted_at IS NULL) ;
 *  - le chiffre d'affaires = commandes « terminée » (vente réalisée) ;
 *  - une commande annulée n'est jamais une vente ;
 *  - les montants viennent des lignes de commande (prix historiques), pas du catalogue.
 * Les bornes de période sont des dates UTC (created_at est stocké en UTC), fin exclue.
 */
final class DashboardRepository
{
    private const OPEN = "('en_attente','en_preparation','prete')";

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** @return array<string,int> */
    public function kpis(?string $from, ?string $to): array
    {
        [$cond, $p] = $this->period($from, $to);
        $st = $this->db->prepare(
            "SELECT COUNT(*) AS nb,
                    COALESCE(SUM(o.statut = 'terminee'), 0) AS nb_done,
                    COALESCE(SUM(CASE WHEN o.statut = 'terminee' THEN o.total END), 0) AS ca,
                    COALESCE(SUM(o.statut IN " . self::OPEN . "), 0) AS nb_open,
                    COALESCE(SUM(CASE WHEN o.statut IN " . self::OPEN . " THEN o.total END), 0) AS open_amount,
                    COALESCE(SUM(o.statut = 'annulee'), 0) AS nb_canceled,
                    COALESCE(SUM(CASE WHEN o.statut = 'annulee' THEN o.total END), 0) AS canceled_amount
             FROM orders o WHERE o.deleted_at IS NULL $cond"
        );
        $st->execute($p);
        return array_map('intval', $st->fetch());
    }

    public function newCustomers(?string $from, ?string $to): int
    {
        [$cond, $p] = $this->period($from, $to, 'c.created_at');
        $st = $this->db->prepare("SELECT COUNT(*) FROM customers c WHERE c.deleted_at IS NULL $cond");
        $st->execute($p);
        return (int) $st->fetchColumn();
    }

    /** @return array<string,int> nombre de commandes par statut */
    public function byStatus(?string $from, ?string $to): array
    {
        [$cond, $p] = $this->period($from, $to);
        $st = $this->db->prepare("SELECT o.statut, COUNT(*) AS n FROM orders o WHERE o.deleted_at IS NULL $cond GROUP BY o.statut");
        $st->execute($p);
        return array_map('intval', $st->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /**
     * Ventes (commandes terminées) regroupées par heure, jour ou mois LOCAL.
     * @param  string $granularity hour|day|month
     * @return array<string,array{ca:int,nb:int}> clé locale => totaux
     */
    public function salesSeries(?string $from, ?string $to, string $granularity, int $offsetSeconds): array
    {
        $fmt = ['hour' => '%Y-%m-%d %H', 'day' => '%Y-%m-%d', 'month' => '%Y-%m'][$granularity] ?? '%Y-%m-%d';
        [$cond, $p] = $this->period($from, $to);
        $off = (int) $offsetSeconds;   // entier calculé côté serveur, jamais saisi
        $st = $this->db->prepare(
            "SELECT strftime('$fmt', datetime(o.created_at, '$off seconds')) AS bucket,
                    SUM(o.total) AS ca, COUNT(*) AS nb
             FROM orders o WHERE o.deleted_at IS NULL AND o.statut = 'terminee' $cond
             GROUP BY bucket"
        );
        $st->execute($p);
        $out = [];
        foreach ($st->fetchAll() as $r) {
            $out[$r['bucket']] = ['ca' => (int) $r['ca'], 'nb' => (int) $r['nb']];
        }
        return $out;
    }

    public function firstOrderDate(): ?string
    {
        $v = $this->db->query('SELECT MIN(created_at) FROM orders WHERE deleted_at IS NULL')->fetchColumn();
        return $v === false || $v === null ? null : (string) $v;
    }

    public function topProducts(?string $from, ?string $to, int $limit = 5): array
    {
        [$cond, $p] = $this->period($from, $to);
        $st = $this->db->prepare(
            "SELECT p.id, p.nom, p.deleted_at, SUM(l.quantite) AS qty, SUM(l.quantite * l.prix_unitaire) AS revenue
             FROM order_lines l
             JOIN orders o   ON o.id = l.order_id
             JOIN products p ON p.id = l.product_id
             WHERE o.deleted_at IS NULL AND o.statut = 'terminee' $cond
             GROUP BY p.id ORDER BY revenue DESC, p.id LIMIT " . (int) $limit
        );
        $st->execute($p);
        return $st->fetchAll();
    }

    public function topCustomers(?string $from, ?string $to, int $limit = 5): array
    {
        [$cond, $p] = $this->period($from, $to);
        $st = $this->db->prepare(
            "SELECT c.id, c.prenom, c.nom, c.deleted_at, COUNT(*) AS nb, SUM(o.total) AS revenue
             FROM orders o JOIN customers c ON c.id = o.customer_id
             WHERE o.deleted_at IS NULL AND o.statut = 'terminee' $cond
             GROUP BY c.id ORDER BY revenue DESC, c.id LIMIT " . (int) $limit
        );
        $st->execute($p);
        return $st->fetchAll();
    }

    public function salesByCategory(?string $from, ?string $to): array
    {
        [$cond, $p] = $this->period($from, $to);
        $st = $this->db->prepare(
            "SELECT cat.id, cat.nom, SUM(l.quantite * l.prix_unitaire) AS revenue
             FROM order_lines l
             JOIN orders o     ON o.id = l.order_id
             JOIN products p   ON p.id = l.product_id
             JOIN categories cat ON cat.id = p.category_id
             WHERE o.deleted_at IS NULL AND o.statut = 'terminee' $cond
             GROUP BY cat.id ORDER BY revenue DESC, cat.id"
        );
        $st->execute($p);
        return $st->fetchAll();
    }

    /** Dernières commandes enregistrées (indépendamment de la période). */
    public function recentOrders(int $limit = 6): array
    {
        $st = $this->db->query(
            'SELECT o.id, o.statut, o.total, o.created_at, cu.prenom AS client_prenom, cu.nom AS client_nom
             FROM orders o LEFT JOIN customers cu ON cu.id = o.customer_id
             WHERE o.deleted_at IS NULL ORDER BY o.created_at DESC, o.id DESC LIMIT ' . (int) $limit
        );
        return $st->fetchAll();
    }

    /**
     * Éléments à traiter (indépendants de la période).
     * @param string $lateBeforeUtc une commande ouverte créée avant cet instant est « en retard »
     */
    public function alerts(string $lateBeforeUtc, int $limit = 5): array
    {
        $one = function (string $sql, array $p = []): int {
            $st = $this->db->prepare($sql);
            $st->execute($p);
            return (int) $st->fetchColumn();
        };
        $rows = function (string $sql, array $p = []): array {
            $st = $this->db->prepare($sql);
            $st->execute($p);
            return $st->fetchAll();
        };

        $lateWhere = 'o.deleted_at IS NULL AND o.statut IN ' . self::OPEN . ' AND o.created_at < :t';
        $lowWhere  = 'p.deleted_at IS NULL AND p.stock IS NOT NULL AND p.stock <= p.seuil_alerte';

        return [
            'late' => [
                'count' => $one("SELECT COUNT(*) FROM orders o WHERE $lateWhere", ['t' => $lateBeforeUtc]),
                // les plus anciennes d'abord : ce sont les plus urgentes
                'rows'  => $rows(
                    "SELECT o.id, o.statut, o.total, o.created_at, cu.prenom AS client_prenom, cu.nom AS client_nom
                     FROM orders o LEFT JOIN customers cu ON cu.id = o.customer_id
                     WHERE $lateWhere ORDER BY o.created_at ASC, o.id ASC LIMIT " . (int) $limit,
                    ['t' => $lateBeforeUtc]
                ),
            ],
            'low_stock' => [
                'count' => $one("SELECT COUNT(*) FROM products p WHERE $lowWhere"),
                'rows'  => $rows(
                    "SELECT p.id, p.nom, p.stock, p.seuil_alerte FROM products p
                     WHERE $lowWhere ORDER BY p.stock ASC, p.nom COLLATE NOCASE LIMIT " . (int) $limit
                ),
            ],
            'unavailable'      => $one('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND disponible = 0'),
            'empty_categories' => $one('SELECT COUNT(*) FROM categories c WHERE c.deleted_at IS NULL
                                        AND NOT EXISTS (SELECT 1 FROM products p WHERE p.category_id = c.id AND p.deleted_at IS NULL)'),
        ];
    }

    /** @return array{customers:int,products:int,categories:int} éléments actifs */
    public function totals(): array
    {
        $n = fn (string $t) => (int) $this->db->query("SELECT COUNT(*) FROM $t WHERE deleted_at IS NULL")->fetchColumn();
        return ['customers' => $n('customers'), 'products' => $n('products'), 'categories' => $n('categories')];
    }

    /** @return array{0:string,1:array} condition SQL (commence par AND) et paramètres */
    private function period(?string $from, ?string $to, string $column = 'o.created_at'): array
    {
        $cond = '';
        $p    = [];
        if ($from !== null) {
            $cond .= " AND $column >= :from";
            $p['from'] = $from;
        }
        if ($to !== null) {
            $cond .= " AND $column < :to";
            $p['to'] = $to;
        }
        return [$cond, $p];
    }
}
