<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\Order;
use App\Repositories\CategoryRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

$tmp   = sys_get_temp_dir() . DIRECTORY_SEPARATOR;
$files = [$tmp . 'gargote_details_test.sqlite', $tmp . 'gargote_migration_test.sqlite'];
foreach ($files as $f) {
    foreach (['', '-wal', '-shm'] as $suffix) {
        @unlink($f . $suffix);
    }
}
$_ENV['DB_PATH']      = $files[0];
$_ENV['APP_TIMEZONE'] = 'Indian/Antananarivo';

$total = $failed = 0;
function check(string $label, bool $ok): void
{
    global $total, $failed;
    $total++;
    if (!$ok) {
        $failed++;
        echo "ÉCHEC  $label" . PHP_EOL;
    }
}

// ============================================================================
// 1. Migration d'une base de l'étape 4 (anciens statuts)
// ============================================================================
$old = new PDO('sqlite:' . $files[1], null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$old->exec('PRAGMA foreign_keys = ON');
$old->exec("
    CREATE TABLE users (id INTEGER PRIMARY KEY);
    CREATE TABLE customers (id INTEGER PRIMARY KEY);
    CREATE TABLE categories (id INTEGER PRIMARY KEY);
    CREATE TABLE products (id INTEGER PRIMARY KEY, nom TEXT, category_id INTEGER REFERENCES categories(id));
    CREATE TABLE orders (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_id INTEGER REFERENCES customers(id) ON DELETE SET NULL,
        user_id INTEGER NOT NULL REFERENCES users(id),
        statut TEXT NOT NULL DEFAULT 'en_attente'
            CHECK (statut IN ('en_attente', 'en_preparation', 'servie', 'payee', 'annulee')),
        total INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT (datetime('now')),
        updated_at TEXT NOT NULL DEFAULT (datetime('now')),
        deleted_at TEXT
    );
    CREATE TABLE order_lines (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
        product_id INTEGER NOT NULL REFERENCES products(id),
        quantite INTEGER NOT NULL CHECK (quantite > 0),
        prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0)
    );
    CREATE INDEX idx_orders_statut ON orders (statut);
    INSERT INTO users VALUES (1);
    INSERT INTO categories VALUES (1);
    INSERT INTO products (id, nom, category_id) VALUES (1, 'P', 1);
");
foreach (['en_attente', 'en_preparation', 'servie', 'payee', 'annulee'] as $s) {
    $old->prepare('INSERT INTO orders (user_id, statut, total) VALUES (1, :s, 3000)')->execute(['s' => $s]);
    $oid = (int) $old->lastInsertId();
    $old->exec("INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire) VALUES ($oid, 1, 1, 1000), ($oid, 1, 1, 2000)");
}

$migrations = array_map(fn (string $f) => require $f, glob(BASE_PATH . '/database/migrations/*.php'));
foreach ($migrations as $m) { $m($old); }
foreach ($migrations as $m) { $m($old); }   // doit être sans effet la deuxième fois

check('migration : statuts convertis',
    $old->query('SELECT statut FROM orders ORDER BY id')->fetchAll(PDO::FETCH_COLUMN)
        === ['en_attente', 'en_preparation', 'prete', 'terminee', 'annulee']);
check('migration : lignes conservées (10)', (int) $old->query('SELECT COUNT(*) FROM order_lines')->fetchColumn() === 10);
check('migration : aucune clé étrangère cassée', $old->query('PRAGMA foreign_key_check')->fetchAll() === []);
check('migration : clés étrangères réactivées', (int) $old->query('PRAGMA foreign_keys')->fetchColumn() === 1);
check('migration : order_lines référence toujours « orders »',
    in_array('orders', array_column($old->query('PRAGMA foreign_key_list(order_lines)')->fetchAll(), 'table'), true));
check('migration : index recréés (4)',
    (int) $old->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'index' AND name LIKE 'idx_orders_%'")->fetchColumn() === 4);
check('migration : colonne description ajoutée',
    in_array('description', array_column($old->query('PRAGMA table_info(products)')->fetchAll(), 'name'), true));
$old->exec("INSERT INTO orders (user_id, statut) VALUES (1, 'prete')");
check('migration : nouveau statut accepté', true);
try {
    $old->exec("INSERT INTO orders (user_id, statut) VALUES (1, 'payee')");
    check('migration : ancien statut refusé', false);
} catch (PDOException) {
    check('migration : ancien statut refusé', true);
}
$old->exec('DELETE FROM orders WHERE id = 1');
check('migration : suppression en cascade toujours active',
    (int) $old->query('SELECT COUNT(*) FROM order_lines WHERE order_id = 1')->fetchColumn() === 0);

// ============================================================================
// 2. Fiches sur une base neuve
// ============================================================================
check('statuts : liste attendue',
    array_keys(Order::STATUTS) === ['en_attente', 'en_preparation', 'prete', 'terminee', 'annulee']);

$db = Database::connection();
$db->exec(file_get_contents(BASE_PATH . '/database/schema.sql'));

function addOrder(PDO $db, ?int $cid, int $uid, string $statut, string $date, array $lines, ?string $deleted = null): int
{
    $total = array_sum(array_map(fn ($l) => $l[1] * $l[2], $lines));
    $db->prepare('INSERT INTO orders (customer_id, user_id, statut, total, created_at, deleted_at) VALUES (?, ?, ?, ?, ?, ?)')
       ->execute([$cid, $uid, $statut, $total, $date, $deleted]);
    $id = (int) $db->lastInsertId();
    $st = $db->prepare('INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire) VALUES (?, ?, ?, ?)');
    foreach ($lines as [$pid, $q, $pu]) {
        $st->execute([$id, $pid, $q, $pu]);
    }
    return $id;
}

$db->exec("
    INSERT INTO users (nom, prenom, email, password, role) VALUES ('Dupont', 'Jean', 'jean@test.local', 'secret-hash', 'utilisateur');
    INSERT INTO users (nom, prenom, email, password, role) VALUES ('Martin', 'Léa', 'lea@test.local', 'secret-hash', 'gestionnaire');
    INSERT INTO categories (nom, description) VALUES ('Plats', 'Les plats'), ('Boissons', NULL), ('Vide', NULL);
    INSERT INTO products (nom, description, category_id, type, prix) VALUES ('Romazava', 'Plat national', 1, 'plat', 7000);
    INSERT INTO products (nom, category_id, type, prix) VALUES ('Café', 2, 'boisson', 1500);
    INSERT INTO products (nom, category_id, type, prix) VALUES ('Jamais commandé', 1, 'plat', 4000);
    INSERT INTO products (nom, category_id, type, prix, deleted_at) VALUES ('Retiré', 1, 'plat', 1000, '2026-01-01 00:00:00');
    INSERT INTO customers (nom, prenom, telephone, adresse) VALUES ('Rakoto', 'Hery', '034 00 000 01', 'Lot 1');
    INSERT INTO customers (nom, prenom) VALUES ('Rasoa', 'Voahangy');
    INSERT INTO customers (nom, prenom, deleted_at) VALUES ('Supprimé', 'Client', '2026-01-01 00:00:00');
");
// Produits : 1 Romazava, 2 Café, 3 Jamais commandé, 4 Retiré. Clients : 1 Rakoto, 2 Rasoa, 3 supprimé.
$o1 = addOrder($db, 1, 1, 'terminee', '2026-03-01 10:00:00', [[1, 2, 7000], [2, 1, 1500]]);   // 15 500
$o2 = addOrder($db, 1, 1, 'annulee', '2026-03-02 10:00:00', [[1, 1, 7000]]);                   // 7 000 (annulée)
$o3 = addOrder($db, 1, 2, 'en_attente', '2026-03-03 10:00:00', [[2, 3, 1500]]);                // 4 500
$o4 = addOrder($db, null, 2, 'terminee', '2026-03-04 10:00:00', [[1, 1, 7000], [4, 1, 1000]]); // 8 000, client de passage
$o5 = addOrder($db, 1, 1, 'terminee', '2026-03-05 10:00:00', [[1, 5, 7000]], '2026-03-06 00:00:00'); // supprimée

$customers = new CustomerRepository();
$products  = new ProductRepository();
$cats      = new CategoryRepository();
$orders    = new OrderRepository();

// --- Clients ---
$c = $customers->find(1);
check('client : fiche existante', $c !== null && $c['nom'] === 'Rakoto' && $c['telephone'] === '034 00 000 01');
$s = $customers->stats(1);
check('client : 3 commandes (la supprimée est ignorée)', $s['nb'] === 3);
check('client : montant hors annulées = 20 000', $s['montant'] === 20000);
check('client : 1 commande annulée', $s['nb_annulees'] === 1);
check('client : dernière commande', $s['derniere'] === '2026-03-03 10:00:00');
$recent = $customers->recentOrders(1, 10);
check('client : historique trié du plus récent au plus ancien', array_map('intval', array_column($recent, 'id')) === [$o3, $o2, $o1]);
check('client : limite respectée', count($customers->recentOrders(1, 2)) === 2);
$s = $customers->stats(2);
check('client sans commande : zéros', $s['nb'] === 0 && $s['montant'] === 0 && $s['derniere'] === null && $customers->recentOrders(2) === []);
check('client supprimé => introuvable', $customers->find(3) === null);
check('client inexistant / 0 / énorme => introuvable',
    $customers->find(999999) === null && $customers->find(0) === null && $customers->find(PHP_INT_MAX) === null);

// --- Produits ---
$p = $products->find(1);
check('produit : fiche avec catégorie et description', $p !== null && $p['categorie'] === 'Plats' && $p['description'] === 'Plat national' && (int) $p['prix'] === 7000);
$s = $products->stats(1);
check('produit : 2 commandes, 3 vendus, 21 000 Ar (annulée et supprimée exclues)',
    $s['nb_commandes'] === 2 && $s['quantite'] === 3 && $s['chiffre_affaires'] === 21000);
$s = $products->stats(2);
check('produit « Café » : 2 commandes, 4 vendus, 6 000 Ar', $s['nb_commandes'] === 2 && $s['quantite'] === 4 && $s['chiffre_affaires'] === 6000);
$s = $products->stats(3);
check('produit jamais commandé : zéros', $s['nb_commandes'] === 0 && $s['quantite'] === 0 && $s['derniere'] === null);
check('produit supprimé / inexistant => introuvable', $products->find(4) === null && $products->find(999999) === null);

// --- Catégories ---
$cat = $cats->find(1);
check('catégorie : 2 produits (le supprimé est ignoré)', $cat !== null && (int) $cat['nb_produits'] === 2);
check('catégorie : produits triés par nom', array_column($cats->products(1), 'nom') === ['Jamais commandé', 'Romazava']);
check('catégorie vide', (int) $cats->find(3)['nb_produits'] === 0 && $cats->products(3) === []);
check('catégorie inexistante => introuvable', $cats->find(999999) === null);

// --- Commandes ---
$o = $orders->find($o1);
check('commande : client et employé', $o !== null && $o['client_nom'] === 'Rakoto' && $o['emp_nom'] === 'Dupont' && $o['statut'] === 'terminee');
check('commande : aucune donnée sensible', array_intersect(['email', 'password'], array_keys($o)) === []);
$lines = $orders->lines($o1);
check('commande : 2 lignes dans l\'ordre', count($lines) === 2 && $lines[0]['produit'] === 'Romazava' && $lines[1]['produit'] === 'Café');
check('commande : catégorie de la ligne', $lines[0]['categorie'] === 'Plats' && $lines[1]['categorie'] === 'Boissons');
check('commande : sous-totaux', array_map('intval', array_column($lines, 'sous_total')) === [14000, 1500]);
check('commande : total enregistré = somme des lignes',
    (int) $o['total'] === array_sum(array_map('intval', array_column($lines, 'sous_total'))));
$o = $orders->find($o4);
check('commande de passage : pas de client', $o['customer_id'] === null && $o['client_nom'] === null);
$lines = $orders->lines($o4);
check('commande : produit retiré du catalogue signalé', $lines[1]['produit'] === 'Retiré' && $lines[1]['produit_supprime'] !== null);
check('commande supprimée / inexistante => introuvable',
    $orders->find($o5) === null && $orders->find(999999) === null && $orders->find(0) === null);
check('cohérence : tous les totaux = somme des lignes',
    (int) $db->query('SELECT COUNT(*) FROM orders o WHERE o.total <> COALESCE((SELECT SUM(quantite * prix_unitaire) FROM order_lines WHERE order_id = o.id), 0)')->fetchColumn() === 0);
check('cohérence : aucune clé étrangère cassée', $db->query('PRAGMA foreign_key_check')->fetchAll() === []);

echo PHP_EOL . ($total - $failed) . "/$total vérifications réussies." . PHP_EOL;
foreach ($files as $f) {
    @unlink($f);
}
exit($failed === 0 ? 0 : 1);