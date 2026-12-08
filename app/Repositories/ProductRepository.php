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

        $dispo = Listing::choice($get, 'dispo', ['oui', 'non']);
        if ($dispo !== '') {
            $where[] = 'p.disponible = :dispo';
            $params['dispo'] = $dispo === 'oui' ? 1 : 0;
        }

        return Listing::run($this->db, [
            'select'       => 'p.id, p.nom, p.type, p.prix, p.disponible, p.category_id, c.nom AS categorie',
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
            'SELECT p.id, p.nom, p.description, p.type, p.prix, p.disponible, p.category_id,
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
    
}