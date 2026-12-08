<?php

namespace App\Repositories;

use App\Core\Database;
use App\Core\Listing;
use App\Models\Order;
use PDO;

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
            'SELECT l.id, l.product_id, l.quantite, l.prix_unitaire,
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
}