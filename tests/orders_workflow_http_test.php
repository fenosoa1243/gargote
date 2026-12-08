<?php

declare(strict_types=1);

// Usage : php tests/orders_workflow_http_test.php   (serveur lancé, composer seed:demo fait)
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';
require __DIR__ . '/http_helpers.php';

use App\Core\Database;
use App\Core\Env;

Env::load(BASE_PATH . '/.env');
$base = 'http://localhost:8000';
$pw   = 'Gargote2026!';
$total = $failed = 0;
function check(string $l, bool $ok): void { global $total, $failed; $total++; if (!$ok) { $failed++; echo "ÉCHEC  $l" . PHP_EOL; } }

$db = Database::connection();
$one = function (string $sql, array $p = []) use ($db) { $s = $db->prepare($sql); $s->execute($p); $v = $s->fetchColumn(); $s->closeCursor(); return $v; };
$G = login_as('gestionnaire@gargote.local', $pw);
$U = login_as('user@gargote.local', $pw);

$cid = (int) $one('SELECT id FROM customers WHERE deleted_at IS NULL LIMIT 1');
$pid = (int) $one('SELECT id FROM products WHERE deleted_at IS NULL AND disponible = 1 LIMIT 1');
$off = (int) $one('SELECT id FROM products WHERE deleted_at IS NULL AND disponible = 0 LIMIT 1');
$prix = (int) $one('SELECT prix FROM products WHERE id = ?', [$pid]);

function post_form($jar, $formUrl, $postUrl, $fields) {
    $r = http('GET', $formUrl, $jar);
    preg_match('/name="_form" value="([^"]+)"/', $r['body'], $m);
    return http('POST', $postUrl, $jar, ['_token' => token($r['body']), '_form' => $m[1] ?? ''] + $fields);
}

// Création sans client => refusée
$n0 = (int) $one('SELECT COUNT(*) FROM orders');
$r = post_form($U, '/commandes/creer', '/commandes', ['customer_id' => '', 'lines' => [['product_id' => $pid, 'quantite' => '2']]]);
check('création sans client refusée', str_ends_with((string) $r['location'], '/commandes/creer') && (int) $one('SELECT COUNT(*) FROM orders') === $n0);

// Produit indisponible refusé
if ($off) {
    $r = post_form($U, '/commandes/creer', '/commandes', ['customer_id' => (string) $cid, 'lines' => [['product_id' => $off, 'quantite' => '1']]]);
    check('produit indisponible refusé', (int) $one('SELECT COUNT(*) FROM orders') === $n0);
}

// Création valide, prix forcé par le navigateur ignoré
$r = post_form($U, '/commandes/creer', '/commandes', ['customer_id' => (string) $cid, 'total' => '1',
    'lines' => [['product_id' => $pid, 'quantite' => '3', 'prix_unitaire' => '1']]]);
preg_match('#^/commandes/(\d+)$#', (string) $r['location'], $m);
$oid = (int) ($m[1] ?? 0);
check('création valide', $oid > 0);
check('total = 3 × prix catalogue', (int) $one('SELECT total FROM orders WHERE id = ?', [$oid]) === 3 * $prix);
check('utilisateur ne peut pas modifier (403)', http('GET', "/commandes/$oid/modifier", $U)['status'] === 403);

// Statut seul : en_attente -> terminee interdit
$r = post_form($G, "/commandes/$oid/modifier", "/commandes/$oid/modifier", ['customer_id' => (string) $cid, 'statut' => 'terminee', 'lines' => [['product_id' => $pid, 'quantite' => '3']]]);
check('saut de statut refusé', $one('SELECT statut FROM orders WHERE id = ?', [$oid]) === 'en_attente');

// Modification des lignes + passage en préparation
$db->exec("UPDATE products SET prix = prix + 500 WHERE id = $pid");
$r = post_form($G, "/commandes/$oid/modifier", "/commandes/$oid/modifier", ['customer_id' => (string) $cid, 'statut' => 'en_preparation', 'lines' => [['product_id' => $pid, 'quantite' => '4']]]);
check('modification + en_preparation', $one('SELECT statut FROM orders WHERE id = ?', [$oid]) === 'en_preparation');
check('prix historique conservé malgré hausse du catalogue', (int) $one('SELECT total FROM orders WHERE id = ?', [$oid]) === 4 * $prix);
$db->exec("UPDATE products SET prix = prix - 500 WHERE id = $pid");

// En préparation : lignes figées, seul le statut change
$f = http('GET', "/commandes/$oid/modifier", $G);
check('formulaire statut seul (pas de lignes éditables)', $f['status'] === 200 && !str_contains($f['body'], 'id="lines-body"'));
post_form($G, "/commandes/$oid/modifier", "/commandes/$oid/modifier", ['statut' => 'prete', 'lines' => [['product_id' => $pid, 'quantite' => '99']]]);
check('statut seul : lignes inchangées', (int) $one('SELECT quantite FROM order_lines WHERE order_id = ?', [$oid]) === 4 && $one('SELECT statut FROM orders WHERE id = ?', [$oid]) === 'prete');

// Annulation puis verrouillage
post_form($G, "/commandes/$oid/modifier", "/commandes/$oid/modifier", ['statut' => 'annulee']);
check('annulation acceptée', $one('SELECT statut FROM orders WHERE id = ?', [$oid]) === 'annulee');
check('commande annulée : formulaire => redirection', http('GET', "/commandes/$oid/modifier", $G)['status'] === 303);
post_form($G, "/commandes/$oid/modifier", "/commandes/$oid/modifier", ['statut' => 'en_attente']);
check('commande annulée : POST ignoré', $one('SELECT statut FROM orders WHERE id = ?', [$oid]) === 'annulee');
$show = http('GET', "/commandes/$oid", $G)['body'];
check('fiche annulée : pas de bouton Modifier', !str_contains($show, "/commandes/$oid/modifier"));

$db->exec("DELETE FROM orders WHERE id = $oid");
echo PHP_EOL . ($total - $failed) . "/$total vérifications réussies." . PHP_EOL;
exit($failed === 0 ? 0 : 1);
