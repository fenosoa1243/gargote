<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\Order;
use App\Repositories\CategoryRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\UserRepository;

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

// Base jetable : la vraie base n'est jamais touchée
$dbFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gargote_lists_test.sqlite';
foreach ([$dbFile, "$dbFile-wal", "$dbFile-shm"] as $f) {
    @unlink($f);
}
$_ENV['DB_PATH']      = $dbFile;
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

$db = Database::connection();
$db->exec(file_get_contents(BASE_PATH . '/database/schema.sql'));

$customersRepo  = new CustomerRepository();
$categoriesRepo = new CategoryRepository();
$productsRepo   = new ProductRepository();
$ordersRepo     = new OrderRepository();
$usersRepo      = new UserRepository();

// --- 1. Listes sans données --------------------------------------------------
$empties = [
    'clients'      => $customersRepo->paginate([]),
    'catégories'   => $categoriesRepo->paginate([]),
    'produits'     => $productsRepo->paginate([]),
    'commandes'    => $ordersRepo->paginate([]),
    'utilisateurs' => $usersRepo->paginate([]),
];
foreach ($empties as $name => $l) {
    check("liste vide ($name)", $l['total'] === 0 && $l['rows'] === [] && $l['page'] === 1
        && $l['pages'] === 1 && $l['from'] === 0 && $l['to'] === 0 && $l['filtered'] === false);
}
$l = $customersRepo->paginate(['q' => 'zzz']);
check('recherche sans résultat : total 0 et filtre actif', $l['total'] === 0 && $l['filtered'] === true);

// --- Données connues ---------------------------------------------------------
foreach (['admin', 'gestionnaire', 'utilisateur', 'utilisateur'] as $i => $role) {
    $usersRepo->create(['nom' => "Nom$i", 'prenom' => "Prenom$i", 'email' => "u$i@test.local", 'password' => 'x', 'role' => $role]);
}

$ins = $db->prepare('INSERT INTO categories (nom) VALUES (:n)');
foreach (['Plats', 'Boissons', 'Desserts'] as $c) {
    $ins->execute(['n' => $c]);
}

$products = [];
$ins = $db->prepare('INSERT INTO products (nom, category_id, type, prix, disponible) VALUES (:nom, :category_id, :type, :prix, :disponible)');
for ($i = 1; $i <= 12; $i++) {
    $cat = ($i % 3) + 1;
    $p = [
        'nom' => sprintf('Produit %02d', $i), 'category_id' => $cat,
        'type' => $cat === 2 ? 'boisson' : 'plat', 'prix' => 1000 + $i * 700,
        'disponible' => $i % 3 === 0 ? 0 : 1,
    ];
    $ins->execute($p);
    $products[] = $p;
}

$noms = ['Rakoto', 'Rasoa', 'Randria', 'Andrianina', 'Razafy'];
$customers = [];
$ins = $db->prepare('INSERT INTO customers (nom, prenom, telephone, adresse, created_at) VALUES (:nom, :prenom, :telephone, :adresse, :created_at)');
for ($i = 0; $i < 25; $i++) {
    $c = [
        'nom' => $noms[$i % 5], 'prenom' => sprintf('Prenom%02d', $i),
        'telephone' => sprintf('034 00 000 %02d', $i), 'adresse' => "Lot $i Analakely",
        'created_at' => gmdate('Y-m-d H:i:s', 1760000000 + $i * 3600),
    ];
    $ins->execute($c);
    $c['id'] = (int) $db->lastInsertId();
    $customers[] = $c;
}
$custNom = array_column($customers, 'nom', 'id');

$statuts = array_keys(Order::STATUTS);
$base    = strtotime('2026-01-01 08:00:00 UTC');
$orders  = [];
$ins = $db->prepare('INSERT INTO orders (customer_id, user_id, statut, total, created_at) VALUES (:c, :u, :s, :t, :d)');
for ($i = 0; $i < 60; $i++) {
    $o = [
        'c' => $i % 7 === 0 ? null : ($i % 25) + 1, 'u' => ($i % 4) + 1,
        's' => $statuts[$i % 5], 't' => (($i % 9) + 1) * 1500,
        'd' => gmdate('Y-m-d H:i:s', $base + $i * 43200),
    ];
    $ins->execute($o);
    $orders[] = ['id' => (int) $db->lastInsertId(), 'customer_id' => $o['c'], 'statut' => $o['s'], 'total' => $o['t'], 'created_at' => $o['d']];
}

$noms_of = fn (array $l) => array_column($l['rows'], 'nom');

// --- 2. Pagination -----------------------------------------------------------
$l = $customersRepo->paginate(['per_page' => '10']);
check('clients : 25 résultats, 3 pages, 10 lignes', $l['total'] === 25 && $l['pages'] === 3 && count($l['rows']) === 10 && $l['from'] === 1 && $l['to'] === 10);
$l = $customersRepo->paginate(['page' => '3']);
check('page 3 : 5 lignes (21 à 25)', count($l['rows']) === 5 && $l['from'] === 21 && $l['to'] === 25);
check('page hors limites ramenée à la dernière', $customersRepo->paginate(['page' => '99'])['page'] === 3);
check('page négative ramenée à 1', $customersRepo->paginate(['page' => '-4'])['page'] === 1);
check('page non numérique ramenée à 1', $customersRepo->paginate(['page' => 'abc'])['page'] === 1);
check('per_page non autorisé => 10', count($customersRepo->paginate(['per_page' => '9999'])['rows']) === 10);
check('per_page non numérique => 10', $customersRepo->paginate(['per_page' => 'abc'])['per_page'] === 10);
check('per_page 25 => une seule page', $customersRepo->paginate(['per_page' => '25'])['pages'] === 1);

$ids = [];
for ($p = 1; $p <= 3; $p++) {
    $ids = array_merge($ids, array_column($customersRepo->paginate(['page' => (string) $p])['rows'], 'id'));
}
check('pagination : aucun doublon, aucun oubli (25 clients)', count($ids) === 25 && count(array_unique($ids)) === 25);

// --- 3. Tri sur l'ensemble des résultats -------------------------------------
$allNoms = array_column($customers, 'nom');
usort($allNoms, 'strcasecmp');
check('tri nom asc, page 1', $noms_of($customersRepo->paginate(['sort' => 'nom', 'dir' => 'asc'])) === array_slice($allNoms, 0, 10));
check('tri nom asc, page 2', $noms_of($customersRepo->paginate(['sort' => 'nom', 'dir' => 'asc', 'page' => '2'])) === array_slice($allNoms, 10, 10));
check('tri nom desc, page 1 = fin de la liste complète', $noms_of($customersRepo->paginate(['sort' => 'nom', 'dir' => 'desc'])) === array_slice(array_reverse($allNoms), 0, 10));
check('tri date desc : première ligne = date la plus récente',
    $customersRepo->paginate(['sort' => 'date', 'dir' => 'desc'])['rows'][0]['created_at'] === max(array_column($customers, 'created_at')));
$l = $customersRepo->paginate(['sort' => 'password; DROP TABLE users', 'dir' => 'sideways']);
check('tri invalide => tri par défaut, sans erreur', $l['sort'] === 'nom' && $l['dir'] === 'asc');

$prix = array_column($products, 'prix');
rsort($prix);
check('produits : tri prix desc page 1', array_column($productsRepo->paginate(['sort' => 'prix', 'dir' => 'desc'])['rows'], 'prix') === array_slice($prix, 0, 10));
check('produits : tri prix desc page 2', array_column($productsRepo->paginate(['sort' => 'prix', 'dir' => 'desc', 'page' => '2'])['rows'], 'prix') === array_slice($prix, 10, 10));

$tot = array_column($orders, 'total');
rsort($tot);
foreach ([1 => [0, 25], 2 => [25, 25], 3 => [50, 10]] as $page => [$off, $len]) {
    check("commandes : tri montant desc page $page",
        array_column($ordersRepo->paginate(['sort' => 'total', 'dir' => 'desc', 'per_page' => '25', 'page' => (string) $page])['rows'], 'total') === array_slice($tot, $off, $len));
}
$ids = [];
for ($p = 1; $p <= 3; $p++) {
    $ids = array_merge($ids, array_column($ordersRepo->paginate(['per_page' => '25', 'page' => (string) $p, 'sort' => 'statut'])['rows'], 'id'));
}
check('commandes : tri par statut, aucun doublon ni oubli (60)', count($ids) === 60 && count(array_unique($ids)) === 60);
$l = $ordersRepo->paginate([]);
check('commandes : tri par défaut = date décroissante', $l['sort'] === 'date' && $l['dir'] === 'desc' && $l['rows'][0]['created_at'] === max(array_column($orders, 'created_at')));

// --- 4. Recherche ------------------------------------------------------------
$l = $customersRepo->paginate(['q' => 'rakoto', 'per_page' => '100']);
check('recherche « rakoto » : 5 clients', $l['total'] === 5 && $noms_of($l) === array_fill(0, 5, 'Rakoto'));
check('recherche insensible à la casse', $customersRepo->paginate(['q' => 'RAKOTO'])['total'] === 5);
check('recherche « % » échappée => 0', $customersRepo->paginate(['q' => '%'])['total'] === 0);
check('recherche « _ » échappée => 0', $customersRepo->paginate(['q' => '_'])['total'] === 0);
check("injection SQL => 0 résultat", $customersRepo->paginate(['q' => "x' OR '1'='1"])['total'] === 0
    && (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn() === 4);
$c = $customers[2];
$l = $customersRepo->paginate(['q' => $c['prenom'] . ' ' . $c['nom']]);
check('recherche « prénom nom »', $l['total'] === 1 && $l['rows'][0]['id'] === $c['id']);
$l = $customersRepo->paginate(['q' => '000 07']);
check('recherche par téléphone', $l['total'] === 1 && $l['rows'][0]['telephone'] === '034 00 000 07');
check('recherche par numéro', in_array($customers[4]['id'], array_column($customersRepo->paginate(['q' => (string) $customers[4]['id']])['rows'], 'id'), true));
check('recherche en tableau ignorée', $customersRepo->paginate(['q' => ['a']])['total'] === 25);

$l = $categoriesRepo->paginate(['q' => 'boiss']);
check('catégories : recherche + nombre de produits', $l['total'] === 1 && (int) $l['rows'][0]['nb_produits'] === 4);
$l = $categoriesRepo->paginate(['sort' => 'produits', 'dir' => 'desc']);
check('catégories : tri par nombre de produits', $l['total'] === 3 && (int) $l['rows'][0]['nb_produits'] === 4);

// --- 5. Filtres produits -----------------------------------------------------
$pc = fn (callable $f) => count(array_filter($products, $f));
check('produits : catégorie 2', $productsRepo->paginate(['categorie' => '2'])['total'] === $pc(fn ($p) => $p['category_id'] === 2));
check('produits : type boisson', $productsRepo->paginate(['type' => 'boisson'])['total'] === $pc(fn ($p) => $p['type'] === 'boisson'));
check('produits : indisponibles', $productsRepo->paginate(['dispo' => 'non'])['total'] === $pc(fn ($p) => $p['disponible'] === 0));
$l = $productsRepo->paginate(['categorie' => '1', 'dispo' => 'oui']);
check('produits : combinaison sans résultat', $l['total'] === 0 && $l['filtered'] === true);
check('produits : combinaison catégorie + type', $productsRepo->paginate(['categorie' => '2', 'type' => 'plat'])['total'] === 0);
$l = $productsRepo->paginate(['type' => 'hack', 'dispo' => '1; DROP']);
check('produits : valeurs de filtre invalides ignorées', $l['total'] === 12 && $l['filtered'] === false);

// --- 6. Filtres commandes ----------------------------------------------------
$oc   = fn (callable $f) => count(array_filter($orders, $f));
$list = fn (array $g) => $ordersRepo->paginate($g + ['per_page' => '100']);

check('commandes : statut payée', $list(['statut' => 'terminee'])['total'] === $oc(fn ($o) => $o['statut'] === 'terminee'));

// Période en heure de Madagascar (UTC+3) : 10 janv. 00:00 => 9 janv. 21:00 UTC
$inPeriod = fn ($o) => $o['created_at'] >= '2026-01-09 21:00:00' && $o['created_at'] < '2026-01-12 21:00:00';
check('commandes : période 10 → 12 janvier', $list(['du' => '2026-01-10', 'au' => '2026-01-12'])['total'] === $oc($inPeriod));
check('commandes : dates inversées => même résultat', $list(['du' => '2026-01-12', 'au' => '2026-01-10'])['total'] === $oc($inPeriod));
check('commandes : début de période seul', $list(['du' => '2026-01-20'])['total'] === $oc(fn ($o) => $o['created_at'] >= '2026-01-19 21:00:00'));
check('commandes : fin de période seule', $list(['au' => '2026-01-05'])['total'] === $oc(fn ($o) => $o['created_at'] < '2026-01-05 21:00:00'));

$isClient = fn (string $nom) => fn ($o) => $o['customer_id'] !== null && $custNom[$o['customer_id']] === $nom;
check('commandes : client « Rakoto »', $list(['client' => 'Rakoto'])['total'] === $oc($isClient('Rakoto')));

$combo = fn ($o) => $o['statut'] === 'terminee' && $o['created_at'] >= '2026-01-04 21:00:00' && $isClient('Rasoa')($o);
check('commandes : statut + période + client', $list(['statut' => 'terminee', 'du' => '2026-01-05', 'client' => 'Rasoa'])['total'] === $oc($combo));
check('commandes : filtre + tri + pagination',
    array_column($ordersRepo->paginate(['statut' => 'terminee', 'sort' => 'total', 'dir' => 'desc', 'per_page' => '10'])['rows'], 'total')
        === array_slice((function () use ($orders) {
            $t = array_column(array_filter($orders, fn ($o) => $o['statut'] === 'terminee'), 'total');
            rsort($t);
            return $t;
        })(), 0, 10));

$l = $list(['statut' => 'hack', 'du' => '2026-13-45', 'au' => 'abc']);
check('commandes : filtres invalides ignorés', $l['total'] === 60 && $l['filtered'] === false);
$l = $list(['statut' => 'terminee', 'client' => 'Personne-inconnue']);
check('commandes : combinaison sans résultat', $l['total'] === 0 && $l['filtered'] === true);
check('commandes : recherche par numéro', in_array($orders[9]['id'], array_column($list(['q' => (string) $orders[9]['id']])['rows'], 'id'), true));
check('commandes : client de passage sans erreur (jointure)', $oc(fn ($o) => $o['customer_id'] === null) > 0 && $list([])['total'] === 60);

// --- 7. Utilisateurs ---------------------------------------------------------
check('utilisateurs : filtre rôle', $usersRepo->paginate(['role' => 'utilisateur'])['total'] === 2);
check('utilisateurs : rôle invalide ignoré', $usersRepo->paginate(['role' => 'root'])['total'] === 4);
check('utilisateurs : recherche email', $usersRepo->paginate(['q' => 'u2@'])['total'] === 1);
check('utilisateurs : statut suspendu => 0', $usersRepo->paginate(['statut' => 'suspendu'])['total'] === 0);

echo PHP_EOL . ($total - $failed) . "/$total vérifications réussies." . PHP_EOL;
@unlink($dbFile);
exit($failed === 0 ? 0 : 1);