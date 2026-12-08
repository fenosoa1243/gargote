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
}