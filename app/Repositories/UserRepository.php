<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;
use App\Core\Listing;

final class UserRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        return $stmt->fetch() ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (nom, prenom, email, password, role, statut)
             VALUES (:nom, :prenom, :email, :password, :role, :statut)'
        );
        $stmt->execute([
            'nom'      => $data['nom'],
            'prenom'   => $data['prenom'],
            'email'    => strtolower($data['email']),
            'password' => $data['password'],
            'role'     => $data['role'] ?? 'utilisateur',
            'statut'   => $data['statut'] ?? 'actif',
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updatePassword(int $id, string $hash): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET password = :password, updated_at = datetime('now') WHERE id = :id"
        );
        $stmt->execute(['password' => $hash, 'id' => $id]);
    }

        public function updateProfile(int $id, string $nom, string $prenom, string $email): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET nom = :nom, prenom = :prenom, email = :email, updated_at = datetime('now') WHERE id = :id"
        );
        $stmt->execute(['nom' => $nom, 'prenom' => $prenom, 'email' => strtolower($email), 'id' => $id]);
    }

    public function updatePreferences(int $id, ?int $perPage, ?string $periode, ?string $langue, int $notifCommandes, int $notifStock): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET pref_per_page = :pp, pref_periode = :pe, pref_langue = :lg,
                    notif_commandes = :nc, notif_stock = :ns, updated_at = datetime('now')
             WHERE id = :id"
        );
        $stmt->execute(['pp' => $perPage, 'pe' => $periode, 'lg' => $langue, 'nc' => $notifCommandes, 'ns' => $notifStock, 'id' => $id]);
    }

    /** Activité d'un employé : commandes saisies (hors corbeille) et ventes terminées. */
    public function orderStats(int $id): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS nb, MAX(created_at) AS derniere,
                    COALESCE(SUM(CASE WHEN statut = 'terminee' THEN total END), 0) AS ventes
             FROM orders WHERE user_id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /** Liste des comptes, sans le mot de passe. */
    public function all(): array
    {
        return $this->db->query(
            'SELECT id, nom, prenom, email, role, statut, created_at
             FROM users ORDER BY nom COLLATE NOCASE, prenom COLLATE NOCASE'
        )->fetchAll();
    }

    public function updateRole(int $id, string $role): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET role = :role, updated_at = datetime('now') WHERE id = :id"
        );
        $stmt->execute(['role' => $role, 'id' => $id]);
    }

        public function paginate(array $get): array
    {
        $where  = [];
        $params = [];

        $q = Listing::text($get, 'q');
        if ($q !== '') {
            $where[] = Listing::search([
                'u.nom', 'u.prenom', "(u.prenom || ' ' || u.nom)", 'u.email',
            ], $q, $params, 's', 'u.id');
        }

        $role = Listing::choice($get, 'role', ['admin', 'gestionnaire', 'utilisateur']);
        if ($role !== '') {
            $where[] = 'u.role = :role';
            $params['role'] = $role;
        }

        $statut = Listing::choice($get, 'statut', ['actif', 'inactif', 'suspendu']);
        if ($statut !== '') {
            $where[] = 'u.statut = :statut';
            $params['statut'] = $statut;
        }

        return Listing::run($this->db, [
            'select'       => 'u.id, u.nom, u.prenom, u.email, u.role, u.statut, u.created_at',
            'from'         => 'users u',
            'where'        => $where,
            'params'       => $params,
            'sorts'        => [
                'id'     => 'u.id',
                'nom'    => 'u.nom COLLATE NOCASE',
                'email'  => 'u.email',
                'role'   => 'u.role',
                'statut' => 'u.statut',
                'date'   => 'u.created_at',
            ],
            'default_sort' => 'nom',
            'default_dir'  => 'asc',
            'tiebreak'     => 'u.id',
            'filtered'     => $where !== [],
        ], $get);
    }
}