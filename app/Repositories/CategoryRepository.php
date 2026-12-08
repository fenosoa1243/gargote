<?php

namespace App\Repositories;

use App\Core\Database;
use App\Core\Listing;
use PDO;

final class CategoryRepository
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
            $where[] = Listing::search(['c.nom', 'c.description'], $q, $params, 's', 'c.id');
        }

        return Listing::run($this->db, [
            'select'       => 'c.id, c.nom, c.description, c.created_at,
                (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.deleted_at IS NULL) AS nb_produits',
            'from'         => 'categories c',
            'where'        => $where,
            'params'       => $params,
            'sorts'        => [
                'id'       => 'c.id',
                'nom'      => 'c.nom COLLATE NOCASE',
                'produits' => 'nb_produits',
                'date'     => 'c.created_at',
            ],
            'default_sort' => 'nom',
            'default_dir'  => 'asc',
            'tiebreak'     => 'c.id',
            'filtered'     => count($where) > count($base),
        ], $get);
    }

    /** Pour les listes déroulantes (id => nom). */
    public function options(): array
    {
        return $this->db->query(
            'SELECT id, nom FROM categories WHERE deleted_at IS NULL ORDER BY nom COLLATE NOCASE'
        )->fetchAll();
    }

        public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id, c.nom, c.description, c.created_at, c.updated_at,
                    (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.deleted_at IS NULL) AS nb_produits
             FROM categories c WHERE c.id = :id AND c.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function products(int $id, int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));
        $stmt = $this->db->prepare(
            "SELECT id, nom, type, prix, disponible FROM products
             WHERE category_id = :id AND deleted_at IS NULL
             ORDER BY nom COLLATE NOCASE, id LIMIT $limit"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetchAll();
    }

        public function exists(int $id): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM categories WHERE id = :id AND deleted_at IS NULL');
        $st->execute(['id' => $id]);
        return (bool) $st->fetchColumn();
    }

    public function existsByName(string $nom, ?int $exceptId = null): bool
    {
        $st = $this->db->prepare(
            'SELECT 1 FROM categories WHERE nom = :n COLLATE NOCASE AND deleted_at IS NULL AND id <> :id LIMIT 1'
        );
        $st->execute(['n' => $nom, 'id' => $exceptId ?? 0]);
        return (bool) $st->fetchColumn();
    }

    public function create(array $d): int
    {
        $this->db->prepare('INSERT INTO categories (nom, description) VALUES (:nom, :d)')
            ->execute(['nom' => $d['nom'], 'd' => $d['description']]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->db->prepare(
            "UPDATE categories SET nom = :nom, description = :d, updated_at = datetime('now')
             WHERE id = :id AND deleted_at IS NULL"
        )->execute(['nom' => $d['nom'], 'd' => $d['description'], 'id' => $id]);
    }
}