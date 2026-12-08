<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

/**
 * Suppression logique (colonne deleted_at), corbeille et restauration.
 * Aucune ligne n'est jamais effacée : les anciennes commandes gardent leur historique.
 */
final class TrashRepository
{
    /** Types gérés : clé d'URL => table et expressions SQL d'affichage. */
    public const TYPES = [
        'clients' => [
            'table' => 'customers', 'label' => 'Clients', 'singular' => 'Client',
            'name'  => "TRIM(COALESCE(prenom, '') || ' ' || nom)",
            'info'  => "COALESCE(telephone, '')",
        ],
        'produits' => [
            'table' => 'products', 'label' => 'Produits', 'singular' => 'Produit',
            'name'  => 'nom',
            'info'  => '(SELECT nom FROM categories c WHERE c.id = products.category_id)',
        ],
        'categories' => [
            'table' => 'categories', 'label' => 'Catégories', 'singular' => 'Catégorie',
            'name'  => 'nom',
            'info'  => "COALESCE(description, '')",
        ],
        'commandes' => [
            'table' => 'orders', 'label' => 'Commandes', 'singular' => 'Commande',
            'name'  => "'Commande n° ' || id",
            'info'  => "'Annulée · ' || total || ' Ar'",
        ],
    ];

    /** Statuts d'une commande encore « en cours » (ni terminée ni annulée). */
    private const OPEN = "('en_attente','en_preparation','prete')";

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public static function isType(string $type): bool
    {
        return isset(self::TYPES[$type]);
    }

    /** Ligne (supprimée ou non) avec son libellé, ou null si elle n'existe pas. */
    public function find(string $type, int $id): ?array
    {
        $t  = self::TYPES[$type];
        $st = $this->db->prepare("SELECT *, {$t['name']} AS label FROM {$t['table']} WHERE id = :id");
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    /** @return array<int,array> éléments supprimés, les plus récents d'abord */
    public function deleted(string $type, int $limit = 200): array
    {
        $t  = self::TYPES[$type];
        $st = $this->db->query(
            "SELECT id, {$t['name']} AS label, {$t['info']} AS info, deleted_at
             FROM {$t['table']} WHERE deleted_at IS NOT NULL
             ORDER BY deleted_at DESC, id DESC LIMIT " . (int) $limit
        );
        return $st->fetchAll();
    }

    /** @return array<string,int> nombre d'éléments en corbeille par type */
    public function counts(): array
    {
        $out = [];
        foreach (self::TYPES as $key => $t) {
            $out[$key] = (int) $this->db->query("SELECT COUNT(*) FROM {$t['table']} WHERE deleted_at IS NOT NULL")->fetchColumn();
        }
        return $out;
    }

    // --- Contrôles métier ---------------------------------------------------

    public function openOrdersOfCustomer(int $id): int
    {
        return $this->count(
            'SELECT COUNT(*) FROM orders WHERE customer_id = :id AND deleted_at IS NULL AND statut IN ' . self::OPEN, ['id' => $id]
        );
    }

    public function activeProductsOfCategory(int $id): int
    {
        return $this->count('SELECT COUNT(*) FROM products WHERE category_id = :id AND deleted_at IS NULL', ['id' => $id]);
    }

    public function openOrdersWithProduct(int $id): int
    {
        return $this->count(
            'SELECT COUNT(DISTINCT o.id) FROM order_lines l JOIN orders o ON o.id = l.order_id
             WHERE l.product_id = :id AND o.deleted_at IS NULL AND o.statut IN ' . self::OPEN, ['id' => $id]
        );
    }

    public function phoneTaken(?string $phone, int $exceptId): bool
    {
        return $phone !== null && $phone !== '' && $this->count(
            'SELECT COUNT(*) FROM customers WHERE telephone = :t AND deleted_at IS NULL AND id <> :id', ['t' => $phone, 'id' => $exceptId]
        ) > 0;
    }

    public function categoryNameTaken(string $nom, int $exceptId): bool
    {
        return $this->count(
            'SELECT COUNT(*) FROM categories WHERE nom = :n COLLATE NOCASE AND deleted_at IS NULL AND id <> :id', ['n' => $nom, 'id' => $exceptId]
        ) > 0;
    }

    public function productNameTaken(string $nom, int $categoryId, int $exceptId): bool
    {
        return $this->count(
            'SELECT COUNT(*) FROM products WHERE nom = :n COLLATE NOCASE AND category_id = :c AND deleted_at IS NULL AND id <> :id',
            ['n' => $nom, 'c' => $categoryId, 'id' => $exceptId]
        ) > 0;
    }

    /** Nom de la catégorie si elle est dans la corbeille, sinon null. */
    public function deletedCategoryName(int $categoryId): ?string
    {
        $st = $this->db->prepare('SELECT nom FROM categories WHERE id = :id AND deleted_at IS NOT NULL');
        $st->execute(['id' => $categoryId]);
        $v = $st->fetchColumn();
        return $v === false ? null : (string) $v;
    }

    // --- Écritures ----------------------------------------------------------

    public function softDelete(string $type, int $id): bool
    {
        return $this->mark($type, $id, "datetime('now')", 'IS NULL');
    }

    public function restore(string $type, int $id): bool
    {
        return $this->mark($type, $id, 'NULL', 'IS NOT NULL');
    }

    /** Vérifications et écriture dans une seule transaction (verrou d'écriture immédiat). */
    public function atomic(callable $work): mixed
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $result = $work();
            $this->db->exec('COMMIT');
            return $result;
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    private function mark(string $type, int $id, string $value, string $currentState): bool
    {
        $table = self::TYPES[$type]['table'];
        $st = $this->db->prepare(
            "UPDATE $table SET deleted_at = $value, updated_at = datetime('now')
             WHERE id = :id AND deleted_at $currentState"
        );
        $st->execute(['id' => $id]);
        return $st->rowCount() === 1;
    }

    private function count(string $sql, array $params): int
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return (int) $st->fetchColumn();
    }
}
