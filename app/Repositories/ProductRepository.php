<?php

namespace App\Repositories;

use App\Core\Database;
use App\Core\Listing;
use PDO;

final class ProductRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function paginate(array $get): array
    {
        $base   = ['p.deleted_at IS NULL'];
        $where  = $base;
        $params = [];

        $q = Listing::text($get, 'q');
        if ($q !== '') {
            $where[] = Listing::search(['p.nom', 'c.nom'], $q, $params, 's', 'p.id');
        }

        $cat = (int) Listing::text($get, 'categorie', 10);
        if ($cat > 0) {
            $where[] = 'p.category_id = :cat';
            $params['cat'] = $cat;
        }

        $type = Listing::choice($get, 'type', ['plat', 'boisson']);
        if ($type !== '') {
            $where[] = 'p.type = :type';
            $params['type'] = $type;
        }

        $stock = Listing::choice($get, 'stock', ['bas', 'rupture', 'suivi']);
        if ($stock === 'bas') {
            $where[] = 'p.stock IS NOT NULL AND p.stock <= p.seuil_alerte';
        } elseif ($stock === 'rupture') {
            $where[] = 'p.stock = 0';
        } elseif ($stock === 'suivi') {
            $where[] = 'p.stock IS NOT NULL';
        }

        $dispo = Listing::choice($get, 'dispo', ['oui', 'non']);
        if ($dispo !== '') {
            $where[] = 'p.disponible = :dispo';
            $params['dispo'] = $dispo === 'oui' ? 1 : 0;
        }

        return Listing::run($this->db, [
            'select'       => 'p.id, p.nom, p.type, p.prix, p.disponible, p.category_id, p.stock, p.seuil_alerte, c.nom AS categorie',
            'from'         => 'products p LEFT JOIN categories c ON c.id = p.category_id',
            'where'        => $where,
            'params'       => $params,
            'sorts'        => [
                'id'        => 'p.id',
                'nom'       => 'p.nom COLLATE NOCASE',
                'categorie' => 'c.nom COLLATE NOCASE',
                'type'      => 'p.type',
                'prix'      => 'p.prix',
                'dispo'     => 'p.disponible',
                'stock'     => 'COALESCE(p.stock, 999999999)',   // les produits sans suivi en dernier
            ],
            'default_sort' => 'nom',
            'default_dir'  => 'asc',
            'tiebreak'     => 'p.id',
            'filtered'     => count($where) > count($base),
        ], $get);
    }

        public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id, p.nom, p.description, p.type, p.prix, p.disponible, p.category_id, p.stock, p.seuil_alerte,
                    p.created_at, p.updated_at,
                    c.nom AS categorie, c.deleted_at AS categorie_supprimee
             FROM products p LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id AND p.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Ventes du produit (commandes annulées ou supprimées exclues). */
    public function stats(int $id): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT o.id) AS nb_commandes,
                    COALESCE(SUM(l.quantite), 0) AS quantite,
                    COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS chiffre_affaires,
                    MAX(o.created_at) AS derniere
             FROM order_lines l JOIN orders o ON o.id = l.order_id
             WHERE l.product_id = :id AND o.deleted_at IS NULL AND o.statut <> 'annulee'"
        );
        $stmt->execute(['id' => $id]);
        $r = $stmt->fetch();

        return [
            'nb_commandes'     => (int) $r['nb_commandes'],
            'quantite'         => (int) $r['quantite'],
            'chiffre_affaires' => (int) $r['chiffre_affaires'],
            'derniere'         => $r['derniere'],
        ];
    }

        public function existsByName(string $nom, int $categoryId, ?int $exceptId = null): bool
    {
        $st = $this->db->prepare(
            'SELECT 1 FROM products
             WHERE nom = :n COLLATE NOCASE AND category_id = :c AND deleted_at IS NULL AND id <> :id LIMIT 1'
        );
        $st->execute(['n' => $nom, 'c' => $categoryId, 'id' => $exceptId ?? 0]);
        return (bool) $st->fetchColumn();
    }

    public function create(array $d): int
    {
        $this->db->prepare(
            'INSERT INTO products (nom, description, category_id, type, prix, disponible, stock, seuil_alerte)
             VALUES (:nom, :d, :c, :t, :p, :dispo, :stock, :seuil)'
        )->execute([
            'nom' => $d['nom'], 'd' => $d['description'], 'c' => $d['category_id'],
            't' => $d['type'], 'p' => $d['prix'], 'dispo' => $d['disponible'],
            'stock' => $d['stock'] ?? null, 'seuil' => $d['seuil_alerte'] ?? 5,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->db->prepare(
            "UPDATE products SET nom = :nom, description = :d, category_id = :c, type = :t,
                    prix = :p, disponible = :dispo, stock = :stock, seuil_alerte = :seuil, updated_at = datetime('now')
             WHERE id = :id AND deleted_at IS NULL"
        )->execute([
            'nom' => $d['nom'], 'd' => $d['description'], 'c' => $d['category_id'],
            't' => $d['type'], 'p' => $d['prix'], 'dispo' => $d['disponible'],
            'stock' => $d['stock'] ?? null, 'seuil' => $d['seuil_alerte'] ?? 5, 'id' => $id,
        ]);
    }

    /** Plusieurs produits en une requête (évite le N+1). Retourne id => ligne. */
    public function findManyByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $st = $this->db->prepare("SELECT id, nom, prix, disponible, deleted_at, stock FROM products WHERE id IN ($ph)");
        $st->execute($ids);

        $map = [];
        foreach ($st->fetchAll() as $r) {
            $map[(int) $r['id']] = $r;
        }
        return $map;
    }

    /** Catalogue pour le formulaire de commande. */
    public function catalogue(): array
    {
        return $this->db->query(
            'SELECT p.id, p.nom, p.prix, p.disponible, p.stock, p.seuil_alerte, c.nom AS categorie
             FROM products p LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL
             ORDER BY c.nom COLLATE NOCASE, p.nom COLLATE NOCASE'
        )->fetchAll();
    }
    
}