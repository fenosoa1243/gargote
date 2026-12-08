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
}