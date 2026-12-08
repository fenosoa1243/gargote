<?php

declare(strict_types=1);

// Usage : php tests/forms_http_test.php [http://localhost:8000]
// Serveur lancé, composer seed et composer seed:demo faits.
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';
require __DIR__ . '/http_helpers.php';

use App\Core\Database;
use App\Core\Env;

Env::load(BASE_PATH . '/.env');
$base     = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$password = 'Gargote2026!';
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

function scalar(string $sql, array $p = []): mixed
{
    global $db;
    $st = $db->prepare($sql);
    $st->execute($p);
    return $st->fetchColumn();
}

/** Ouvre un formulaire et retourne ses deux jetons. */
function form_page(string $jar, string $path): array
{
    $r = http('GET', $path, $jar);
    preg_match('/name="_form" value="([^"]+)"/', $r['body'], $m);
    return ['status' => $r['status'], 'token' => token($r['body']), 'nonce' => $m[1] ?? '', 'body' => $r['body']];
}

function send(string $jar, string $path, array $page, array $fields): array
{
    return http('POST', $path, $jar, ['_token' => $page['token'], '_form' => $page['nonce']] + $fields);
}

/** Corps de la page vers laquelle le serveur redirige. */
function follow(string $jar, array $r): string
{
    return http('GET', (string) $r['location'], $jar)['body'];
}

function new_id(array $r, string $prefix): ?int
{
    return preg_match('#^' . preg_quote($prefix, '#') . '/(\d+)$#', (string) $r['location'], $m) ? (int) $m[1] : null;
}

// --- Nettoyage garanti --------------------------------------------------------
$tag  = 'ZZ' . strtr(strtoupper(bin2hex(random_bytes(3))), '0123456789', 'GHIJKLMNOP');   // lettres seulement : les noms de clients n'acceptent pas les chiffres
$made = ['orders' => [], 'customers' => [], 'products' => [], 'categories' => []];
register_shutdown_function(function () use (&$made, $db) {
    try {
        $in = fn (array $ids) => implode(',', array_map('intval', $ids ?: [0]));
        $db->exec('DELETE FROM orders WHERE id IN (' . $in($made['orders']) . ')
                   OR customer_id IN (' . $in($made['customers']) . ')
                   OR id IN (SELECT order_id FROM order_lines WHERE product_id IN (' . $in($made['products']) . '))');
        $db->exec('DELETE FROM products WHERE id IN (' . $in($made['products']) . ')');
        $db->exec('DELETE FROM categories WHERE id IN (' . $in($made['categories']) . ')');
        $db->exec('DELETE FROM customers WHERE id IN (' . $in($made['customers']) . ')');
    } catch (Throwable $e) {
        echo 'Nettoyage incomplet : ' . $e->getMessage() . PHP_EOL;
    }
});

$existingOrder = (int) scalar("SELECT id FROM orders WHERE deleted_at IS NULL AND statut = 'en_attente' ORDER BY id LIMIT 1");   // modifiable
if ($existingOrder === 0) {
    exit('Aucune commande : lancez « composer seed:demo ».' . PHP_EOL);
}

$U = login_as('user@gargote.local', $password);
$G = login_as('gestionnaire@gargote.local', $password);
$uid = (int) scalar("SELECT id FROM users WHERE email = 'user@gargote.local'");

// ============================================================================
// Droits
// ============================================================================
$visitor = tempnam(sys_get_temp_dir(), 'gj');
$r = http('POST', '/clients', $visitor, ['nom' => 'x']);
check('visiteur : POST /clients => /login', $r['status'] === 303 && str_ends_with((string) $r['location'], '/login'));

$pg = form_page($U, '/clients/creer');
check('utilisateur : formulaire client accessible', $pg['status'] === 200 && $pg['nonce'] !== '' && $pg['token'] !== '');
check('formulaire client : boutons Enregistrer et Annuler', str_contains($pg['body'], 'Enregistrer') && str_contains($pg['body'], 'Annuler'));
check('utilisateur : formulaire de commande accessible', form_page($U, '/commandes/creer')['status'] === 200);
check('utilisateur : formulaire produit => 403', http('GET', '/produits/creer', $U)['status'] === 403);
check('utilisateur : formulaire catégorie => 403', http('GET', '/categories/creer', $U)['status'] === 403);
check('utilisateur : POST /produits (jetons valides) => 403', send($U, '/produits', $pg, ['nom' => "$tag-X", 'category_id' => '1', 'type' => 'plat', 'prix' => '1000'])['status'] === 403);
check('utilisateur : POST /categories => 403', send($U, '/categories', $pg, ['nom' => "$tag-X"])['status'] === 403);
check('utilisateur : modification de commande => 403', http('GET', "/commandes/$existingOrder/modifier", $U)['status'] === 403);
check('utilisateur : POST modification commande => 403', send($U, "/commandes/$existingOrder/modifier", $pg, ['statut' => 'annulee'])['status'] === 403);
check('gestionnaire : modification de commande accessible', http('GET', "/commandes/$existingOrder/modifier", $G)['status'] === 200);
check('modification d\'un client inexistant => 404', http('GET', '/clients/99999999/modifier', $U)['status'] === 404);
check('modification d\'un produit inexistant => 404', http('GET', '/produits/99999999/modifier', $G)['status'] === 404);

// ============================================================================
// Clients
// ============================================================================
$digits = '034' . str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
$intl   = '+261 ' . substr($digits, 1, 2) . ' ' . substr($digits, 3, 2) . ' ' . substr($digits, 5, 3) . ' ' . substr($digits, 8, 2);
$nom    = "{$tag}Nom";

$pg = form_page($U, '/clients/creer');
$r  = send($U, '/clients', $pg, ['nom' => $nom, 'prenom' => 'Test', 'telephone' => $intl, 'adresse' => 'Lot 1']);
$cid = new_id($r, '/clients');
check('client : création => redirection vers la fiche', $cid !== null);
$made['customers'][] = (int) $cid;
check('client : enregistré, téléphone normalisé', scalar('SELECT telephone FROM customers WHERE id = ?', [$cid]) === $digits);
check('client : fiche affichée avec message de succès', str_contains(follow($U, $r), $nom));

$r2 = send($U, '/clients', $pg, ['nom' => $nom, 'prenom' => 'Test', 'telephone' => $intl, 'adresse' => 'Lot 1']);
check('client : double envoi ignoré', (int) scalar('SELECT COUNT(*) FROM customers WHERE nom = ?', [$nom]) === 1 && str_ends_with((string) $r2['location'], '/clients'));
check('client : double envoi => message d\'information', str_contains(follow($U, $r2), 'déjà été envoyé'));

$pg = form_page($U, '/clients/creer');
$r  = send($U, '/clients', $pg, ['nom' => '', 'prenom' => 'Zed', 'telephone' => 'abc', 'adresse' => '']);
check('client invalide : retour au formulaire', str_ends_with((string) $r['location'], '/clients/creer'));
$body = follow($U, $r);
check('client invalide : erreur sous le champ nom', str_contains($body, 'Le nom est obligatoire'));
check('client invalide : erreur sous le champ téléphone', str_contains($body, 'Numéro de téléphone invalide'));
check('client invalide : saisie conservée', str_contains($body, 'value="abc"') && str_contains($body, 'value="Zed"'));
check('client invalide : message général', str_contains($body, 'contient des erreurs'));

$pg = form_page($U, '/clients/creer');
$r  = send($U, '/clients', $pg, ['nom' => "{$tag}Dup", 'prenom' => '', 'telephone' => $digits, 'adresse' => '']);
check('client : numéro déjà utilisé refusé', str_contains(follow($U, $r), 'déjà utilisé') && (int) scalar('SELECT COUNT(*) FROM customers WHERE nom = ?', ["{$tag}Dup"]) === 0);

$r = http('POST', '/clients', $U, ['nom' => "{$tag}Csrf"]);
check('client : sans jeton CSRF refusé', str_ends_with((string) $r['location'], '/clients/creer') && str_contains(follow($U, $r), 'session a expiré')
    && (int) scalar('SELECT COUNT(*) FROM customers WHERE nom = ?', ["{$tag}Csrf"]) === 0);

$page = http('GET', "/clients/$cid/modifier", $U);
check('client : formulaire de modification prérempli', $page['status'] === 200 && str_contains($page['body'], 'value="' . $nom . '"'));
$pg = form_page($U, "/clients/$cid/modifier");
$r  = send($U, "/clients/$cid/modifier", $pg, ['nom' => $nom, 'prenom' => 'Modifié', 'telephone' => $digits, 'adresse' => 'Lot 2']);
check('client : modification (son propre numéro n\'est pas un doublon)',
    new_id($r, '/clients') === $cid && scalar('SELECT adresse FROM customers WHERE id = ?', [$cid]) === 'Lot 2' && scalar('SELECT prenom FROM customers WHERE id = ?', [$cid]) === 'Modifié');
$pg = form_page($U, "/clients/$cid/modifier");
$r  = send($U, "/clients/$cid/modifier", $pg, ['nom' => '', 'prenom' => '', 'telephone' => '', 'adresse' => '']);
check('client : modification invalide => erreurs sur la page de modification', str_contains(follow($U, $r), 'Le nom est obligatoire'));

// ============================================================================
// Catégories
// ============================================================================
$catName = "{$tag}Cat";
$pg = form_page($G, '/categories/creer');
$r  = send($G, '/categories', $pg, ['nom' => $catName, 'description' => 'Test']);
$catId = new_id($r, '/categories');
check('catégorie : création', $catId !== null);
$made['categories'][] = (int) $catId;

$pg = form_page($G, '/categories/creer');
$r  = send($G, '/categories', $pg, ['nom' => strtolower($catName), 'description' => '']);
check('catégorie : doublon (casse différente) refusé', str_contains(follow($G, $r), 'existe déjà'));
$pg = form_page($G, '/categories/creer');
check('catégorie : nom vide refusé', str_contains(follow($G, send($G, '/categories', $pg, ['nom' => '', 'description' => ''])), 'Le nom est obligatoire'));
$pg = form_page($G, '/categories/creer');
check('catégorie : nom trop court refusé', str_contains(follow($G, send($G, '/categories', $pg, ['nom' => 'a', 'description' => ''])), 'au moins 2'));
$pg = form_page($G, "/categories/$catId/modifier");
$r  = send($G, "/categories/$catId/modifier", $pg, ['nom' => $catName, 'description' => 'Nouvelle description']);
check('catégorie : modification', new_id($r, '/categories') === $catId && scalar('SELECT description FROM categories WHERE id = ?', [$catId]) === 'Nouvelle description');

// ============================================================================
// Produits
// ============================================================================
$pg = form_page($G, '/produits/creer');
check('produit : formulaire avec la catégorie de test', str_contains($pg['body'], $catName));

$bad = ['-5' => 'entier positif', 'abc' => 'entier positif', '0' => 'supérieur à 0', '7500.5' => 'entier positif', '' => 'obligatoire', '99999999999' => 'dépasser'];
foreach ($bad as $price => $expected) {
    $pg = form_page($G, '/produits/creer');
    $r  = send($G, '/produits', $pg, ['nom' => "{$tag}Bad", 'description' => '', 'category_id' => (string) $catId, 'type' => 'plat', 'prix' => (string) $price, 'disponible' => '1']);
    check("produit : prix « $price » refusé", str_contains(follow($G, $r), $expected));
}
check('produit : aucun produit créé avec un prix invalide', (int) scalar('SELECT COUNT(*) FROM products WHERE nom = ?', ["{$tag}Bad"]) === 0);

$pg = form_page($G, '/produits/creer');
$r  = send($G, '/produits', $pg, ['nom' => "{$tag}Bad", 'category_id' => '99999999', 'type' => 'plat', 'prix' => '1000']);
check('produit : catégorie inexistante refusée', str_contains(follow($G, $r), 'sélectionnée'));
$pg = form_page($G, '/produits/creer');
$r  = send($G, '/produits', $pg, ['nom' => "{$tag}Bad", 'category_id' => (string) $catId, 'type' => 'dessert', 'prix' => '1000']);
check('produit : type invalide refusé', (int) scalar('SELECT COUNT(*) FROM products WHERE nom = ?', ["{$tag}Bad"]) === 0);

$pg = form_page($G, '/produits/creer');
$r  = send($G, '/produits', $pg, ['nom' => "{$tag}P1", 'description' => 'Plat test', 'category_id' => (string) $catId, 'type' => 'plat', 'prix' => '7 000', 'disponible' => '1']);
$p1 = new_id($r, '/produits');
check('produit : création (prix « 7 000 » => 7000)', $p1 !== null && (int) scalar('SELECT prix FROM products WHERE id = ?', [$p1]) === 7000);
$made['products'][] = (int) $p1;

$pg = form_page($G, '/produits/creer');
$r  = send($G, '/produits', $pg, ['nom' => "{$tag}P2", 'description' => '', 'category_id' => (string) $catId, 'type' => 'boisson', 'prix' => '1500', 'disponible' => '1']);
$p2 = new_id($r, '/produits');
$made['products'][] = (int) $p2;
check('produit : seconde création', $p2 !== null && scalar('SELECT type FROM products WHERE id = ?', [$p2]) === 'boisson');

$pg = form_page($G, '/produits/creer');
$r  = send($G, '/produits', $pg, ['nom' => strtolower("{$tag}P1"), 'category_id' => (string) $catId, 'type' => 'plat', 'prix' => '1000']);
check('produit : doublon dans la même catégorie refusé', str_contains(follow($G, $r), 'existe déjà'));

$pg = form_page($G, "/produits/$p2/modifier");
$r  = send($G, "/produits/$p2/modifier", $pg, ['nom' => "{$tag}P2", 'description' => '', 'category_id' => (string) $catId, 'type' => 'boisson', 'prix' => '1500']);
check('produit : case « Disponible » décochée => indisponible', new_id($r, '/produits') === $p2 && (int) scalar('SELECT disponible FROM products WHERE id = ?', [$p2]) === 0);
$pg = form_page($G, "/produits/$p2/modifier");
send($G, "/produits/$p2/modifier", $pg, ['nom' => "{$tag}P2", 'description' => '', 'category_id' => (string) $catId, 'type' => 'boisson', 'prix' => '1500', 'disponible' => '1']);
check('produit : réactivé', (int) scalar('SELECT disponible FROM products WHERE id = ?', [$p2]) === 1);

// Produits créés directement pour les cas particuliers de commande
$ins = $db->prepare('INSERT INTO products (nom, category_id, type, prix, disponible) VALUES (?, ?, ?, ?, ?)');
$ins->execute(["{$tag}Off", $catId, 'plat', 2000, 0]);
$pOff = (int) $db->lastInsertId();
$ins->execute(["{$tag}P4", $catId, 'plat', 3000, 1]);
$p4 = (int) $db->lastInsertId();
array_push($made['products'], $pOff, $p4);

// ============================================================================
// Commandes
// ============================================================================
$L = fn (int|string $p, int|string $q) => ['product_id' => (string) $p, 'quantite' => (string) $q];

$pg = form_page($U, '/commandes/creer');
check('commande : catalogue et client dans le formulaire', str_contains($pg['body'], "{$tag}P1") && str_contains($pg['body'], $nom) && !str_contains($pg['body'], "{$tag}Off"));
check('commande : indisponible absent du formulaire', !str_contains($pg['body'], "{$tag}Off"));

// Création avec prix, sous-total et total falsifiés
$r = send($U, '/commandes', $pg, [
    'customer_id' => (string) $cid, 'statut' => 'annulee', 'total' => '1',
    'lines' => [
        0 => ['product_id' => (string) $p1, 'quantite' => '2', 'prix_unitaire' => '1', 'prix' => '1', 'sous_total' => '1'],
        1 => $L($p2, 3),
    ],
]);
$o1 = new_id($r, '/commandes');
check('commande : création de 2 produits', $o1 !== null);
$made['orders'][] = (int) $o1;
check('commande : prix du navigateur ignorés (7000 et 1500)',
    (int) scalar('SELECT prix_unitaire FROM order_lines WHERE order_id = ? AND product_id = ?', [$o1, $p1]) === 7000
    && (int) scalar('SELECT prix_unitaire FROM order_lines WHERE order_id = ? AND product_id = ?', [$o1, $p2]) === 1500);
check('commande : total recalculé par le serveur (18 500)', (int) scalar('SELECT total FROM orders WHERE id = ?', [$o1]) === 18500);
check('commande : 2 lignes, statut « en_attente », employé = utilisateur connecté',
    (int) scalar('SELECT COUNT(*) FROM order_lines WHERE order_id = ?', [$o1]) === 2
    && scalar('SELECT statut FROM orders WHERE id = ?', [$o1]) === 'en_attente'
    && (int) scalar('SELECT user_id FROM orders WHERE id = ?', [$o1]) === $uid);
check('commande : client enregistré', (int) scalar('SELECT customer_id FROM orders WHERE id = ?', [$o1]) === $cid);
check('commande : fiche avec le total', str_contains(follow($U, $r), e(ariary(18500))));

$before = (int) scalar('SELECT COUNT(*) FROM orders WHERE customer_id = ?', [$cid]);
$r2 = send($U, '/commandes', $pg, ['customer_id' => (string) $cid, 'lines' => [0 => $L($p1, 1)]]);
check('commande : double envoi ignoré', (int) scalar('SELECT COUNT(*) FROM orders WHERE customer_id = ?', [$cid]) === $before);

$pg = form_page($U, '/commandes/creer');
$n0 = (int) scalar('SELECT COUNT(*) FROM orders');
$r  = send($U, '/commandes', $pg, ['customer_id' => '', 'lines' => [0 => $L($p1, 1)]]);
check('commande : client obligatoire (client vide refusé)', str_ends_with((string) $r['location'], '/commandes/creer') && (int) scalar('SELECT COUNT(*) FROM orders') === $n0);

$pg = form_page($U, '/commandes/creer');
$r  = send($U, '/commandes', $pg, ['customer_id' => (string) $cid, 'lines' => [0 => $L($p1, 1), 1 => $L($p1, 2)]]);
$o2 = new_id($r, '/commandes');
$made['orders'][] = (int) $o2;
check('commande : même produit sur 2 lignes fusionné (1 ligne, qté 3, total 21 000)',
    $o2 !== null && (int) scalar('SELECT COUNT(*) FROM order_lines WHERE order_id = ?', [$o2]) === 1
    && (int) scalar('SELECT quantite FROM order_lines WHERE order_id = ?', [$o2]) === 3
    && (int) scalar('SELECT total FROM orders WHERE id = ?', [$o2]) === 21000);
check('commande : client enregistré', $o2 !== null && (int) scalar('SELECT customer_id FROM orders WHERE id = ?', [$o2]) === $cid);

$cases = [
    'aucune ligne'           => [[], 'au moins un produit'],
    'quantité 0'             => [[0 => $L($p1, 0)], 'minimale'],
    'quantité 100'           => [[0 => $L($p1, 100)], 'maximale'],
    'quantité texte'         => [[0 => $L($p1, 'abc')], 'entier positif'],
    'quantité négative'      => [[0 => $L($p1, -1)], 'entier positif'],
    'produit inexistant'     => [[0 => $L(99999999, 1)], 'existe plus'],
    'produit indisponible'   => [[0 => $L($pOff, 1)], 'plus disponible'],
    'quantité sans produit'  => [[0 => $L('', 5)], 'Choisissez un produit'],
];
$ordersBefore = (int) scalar('SELECT COUNT(*) FROM orders WHERE customer_id = ?', [$cid]);
foreach ($cases as $name => [$lines, $expected]) {
    $pg = form_page($U, '/commandes/creer');
    $r  = send($U, '/commandes', $pg, ['customer_id' => (string) $cid, 'lines' => $lines]);
    check("commande : $name refusé", str_ends_with((string) $r['location'], '/commandes/creer') && str_contains(follow($U, $r), $expected));
}
$pg = form_page($U, '/commandes/creer');
$r  = send($U, '/commandes', $pg, ['customer_id' => '99999999', 'lines' => [0 => $L($p1, 1)]]);
check('commande : client inexistant refusé', str_contains(follow($U, $r), 'client sélectionné'));
check('commande : aucune commande créée par les cas invalides', (int) scalar('SELECT COUNT(*) FROM orders WHERE customer_id = ?', [$cid]) === $ordersBefore);

// Saisie conservée après erreur
$pg = form_page($U, '/commandes/creer');
$r  = send($U, '/commandes', $pg, ['customer_id' => (string) $cid, 'lines' => [0 => $L($p1, 2), 1 => $L($p2, 'zz')]]);
$body = follow($U, $r);
check('commande : saisie conservée après erreur (produit, quantité, client)',
    str_contains($body, 'value="2"') && str_contains($body, 'value="zz"') && str_contains($body, 'value="' . $cid . '" selected'));

// Modification : prix d'origine conservé, nouveau produit au prix actuel
$db->exec("UPDATE products SET prix = 9999 WHERE id = $p1");
$page = http('GET', "/commandes/$o1/modifier", $G);
check('commande : formulaire de modification prérempli', $page['status'] === 200 && str_contains($page['body'], 'name="statut"'));
check('commande : prix d\'origine transmis à l\'aperçu', str_contains($page['body'], '&quot;' . $p1 . '&quot;:7000'));

$pg = form_page($G, "/commandes/$o1/modifier");
$r  = send($G, "/commandes/$o1/modifier", $pg, [
    'customer_id' => (string) $cid, 'statut' => 'en_preparation',
    'lines' => [0 => $L($p1, 4), 1 => $L($p2, 1), 2 => $L($p4, 2)],
]);
check('commande : modification enregistrée', new_id($r, '/commandes') === $o1 && scalar('SELECT statut FROM orders WHERE id = ?', [$o1]) === 'en_preparation');
check('commande : ancien prix conservé malgré le nouveau prix du catalogue',
    (int) scalar('SELECT prix_unitaire FROM order_lines WHERE order_id = ? AND product_id = ?', [$o1, $p1]) === 7000);
check('commande : nouveau produit au prix actuel',
    (int) scalar('SELECT prix_unitaire FROM order_lines WHERE order_id = ? AND product_id = ?', [$o1, $p4]) === 3000);
check('commande : total recalculé (4×7000 + 1500 + 2×3000 = 35 500)', (int) scalar('SELECT total FROM orders WHERE id = ?', [$o1]) === 35500);

$pg = form_page($G, "/commandes/$o1/modifier");
$r  = send($G, "/commandes/$o1/modifier", $pg, ['customer_id' => (string) $cid, 'statut' => 'hack', 'lines' => [0 => $L($p1, 1)]]);
check('commande : statut invalide refusé', str_contains(follow($G, $r), 'Changement de statut non autorisé') && scalar('SELECT statut FROM orders WHERE id = ?', [$o1]) === 'en_preparation');

// Cohérence globale
check('cohérence : totaux = somme des lignes pour toutes les commandes de test',
    (int) scalar('SELECT COUNT(*) FROM orders o WHERE o.id IN (' . implode(',', array_map('intval', $made['orders'])) . ')
                  AND o.total <> COALESCE((SELECT SUM(quantite * prix_unitaire) FROM order_lines WHERE order_id = o.id), 0)') === 0);

echo PHP_EOL . ($total - $failed) . "/$total vérifications réussies." . PHP_EOL;
exit($failed === 0 ? 0 : 1);