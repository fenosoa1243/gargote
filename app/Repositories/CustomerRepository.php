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

        public function exists(int $id): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM customers WHERE id = :id AND deleted_at IS NULL');
        $st->execute(['id' => $id]);
        return (bool) $st->fetchColumn();
    }

    public function create(array $d): int
    {
        $this->db->prepare(
            'INSERT INTO customers (nom, prenom, telephone, adresse) VALUES (:nom, :prenom, :tel, :adr)'
        )->execute(['nom' => $d['nom'], 'prenom' => $d['prenom'], 'tel' => $d['telephone'], 'adr' => $d['adresse']]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->db->prepare(
            "UPDATE customers SET nom = :nom, prenom = :prenom, telephone = :tel, adresse = :adr,
                    updated_at = datetime('now')
             WHERE id = :id AND deleted_at IS NULL"
        )->execute(['nom' => $d['nom'], 'prenom' => $d['prenom'], 'tel' => $d['telephone'], 'adr' => $d['adresse'], 'id' => $id]);
    }

    /** Client portant déjà ce numéro (comparé sans espaces ni séparateurs). */
    public function findByPhone(string $phone, ?int $exceptId = null): ?array
    {
        $st = $this->db->prepare(
            "SELECT id, nom, prenom FROM customers
             WHERE deleted_at IS NULL AND id <> :except
               AND REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(telephone, ' ', ''), '-', ''), '.', ''), '(', ''), ')', '') = :p
             LIMIT 1"
        );
        $st->execute(['p' => $phone, 'except' => $exceptId ?? 0]);
        return $st->fetch() ?: null;
    }

    /** Clients pour une liste déroulante. Le client déjà choisi y figure toujours. */
    public function options(?int $includeId = null, int $limit = 500): array
    {
        $limit = max(1, min(1000, $limit));
        $rows  = $this->db->query(
            "SELECT id, nom, prenom, telephone, deleted_at FROM customers
             WHERE deleted_at IS NULL ORDER BY nom COLLATE NOCASE, prenom COLLATE NOCASE, id LIMIT $limit"
        )->fetchAll();

        if ($includeId !== null && !in_array($includeId, array_map('intval', array_column($rows, 'id')), true)) {
            $st = $this->db->prepare('SELECT id, nom, prenom, telephone, deleted_at FROM customers WHERE id = :id');
            $st->execute(['id' => $includeId]);
            if ($one = $st->fetch()) {
                array_unshift($rows, $one);
            }
        }
        return $rows;
    }
}