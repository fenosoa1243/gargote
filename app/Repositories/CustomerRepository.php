<?php

namespace App\Repositories;

use App\Core\Database;
use App\Core\Listing;
use PDO;

final class CustomerRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function paginate(array $get): array
    {
        $base   = ['c.deleted_at IS NULL'];
        $where  = $base;
        $params = [];

        $q = Listing::text($get, 'q');
        if ($q !== '') {
            $where[] = Listing::search([
                'c.nom', 'c.prenom',
                "(c.prenom || ' ' || c.nom)", "(c.nom || ' ' || c.prenom)",
                'c.telephone', 'c.adresse',
            ], $q, $params, 's', 'c.id');
        }

        return Listing::run($this->db, [
            'select'       => 'c.id, c.nom, c.prenom, c.telephone, c.adresse, c.created_at',
            'from'         => 'customers c',
            'where'        => $where,
            'params'       => $params,
            'sorts'        => [
                'id'        => 'c.id',
                'nom'       => 'c.nom COLLATE NOCASE',
                'prenom'    => 'c.prenom COLLATE NOCASE',
                'telephone' => 'c.telephone',
                'adresse'   => 'c.adresse COLLATE NOCASE',
                'date'      => 'c.created_at',
            ],
            'default_sort' => 'nom',
            'default_dir'  => 'asc',
            'tiebreak'     => 'c.id',
            'filtered'     => count($where) > count($base),
        ], $get);
    }

        public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nom, prenom, telephone, adresse, created_at, updated_at
             FROM customers WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Une seule requête : nombre, montant (hors annulées), annulées, dernière commande. */
    public function stats(int $id): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS nb,
                    COALESCE(SUM(CASE WHEN statut <> 'annulee' THEN total ELSE 0 END), 0) AS montant,
                    COALESCE(SUM(CASE WHEN statut = 'annulee' THEN 1 ELSE 0 END), 0) AS nb_annulees,
                    MAX(created_at) AS derniere
             FROM orders WHERE customer_id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['id' => $id]);
        $r = $stmt->fetch();

        return [
            'nb'          => (int) $r['nb'],
            'montant'     => (int) $r['montant'],
            'nb_annulees' => (int) $r['nb_annulees'],
            'derniere'    => $r['derniere'],
        ];
    }

    public function recentOrders(int $id, int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = $this->db->prepare(
            "SELECT id, created_at, total, statut FROM orders
             WHERE customer_id = :id AND deleted_at IS NULL
             ORDER BY created_at DESC, id DESC LIMIT $limit"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetchAll();
    }
    
}