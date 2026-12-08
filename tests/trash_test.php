<?php

declare(strict_types=1);

// Usage : php tests/trash_test.php   (serveur lancé : composer start ; base de démonstration)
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

$db  = Database::connection();
$one = function (string $sql, array $p = []) use ($db) { $s = $db->prepare($sql); $s->execute($p); $v = $s->fetchColumn(); $s->closeCursor(); return $v; };
$ins = function (string $sql, array $p) use ($db): int { $db->prepare($sql)->execute($p); return (int) $db->lastInsertId(); };

// --- Jeu de données isolé (nettoyé à la fin, même en cas d'échec) -------------
$tag = 'ZZ' . strtr(strtoupper(bin2hex(random_bytes(3))), '0123456789', 'GHIJKLMNOP');
$ids = ['orders' => [], 'products' => [], 'categories' => [], 'customers' => []];
register_shutdown_function(function () use (&$ids, $db) {
    $in = fn (array $a) => implode(',', array_map('intval', $a ?: [0]));
    $db->exec('DELETE FROM orders WHERE id IN (' . $in($ids['orders']) . ')');
    $db->exec('DELETE FROM products WHERE id IN (' . $in($ids['products']) . ')');
    $db->exec('DELETE FROM categories WHERE id IN (' . $in($ids['categories']) . ')');
    $db->exec('DELETE FROM customers WHERE id IN (' . $in($ids['customers']) . ')');
});

$uid = (int) $one("SELECT id FROM users WHERE email = 'user@gargote.local'");
$phone = '034' . str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT);

$cat  = $ids['categories'][] = $ins('INSERT INTO categories (nom) VALUES (?)', ["{$tag}Cat"]);
$prod = $ids['products'][]   = $ins('INSERT INTO products (nom, category_id, prix) VALUES (?,?,5000)', ["{$tag}Plat", $cat]);
$cust = $ids['customers'][]  = $ins('INSERT INTO customers (nom, prenom, telephone) VALUES (?,?,?)', ["{$tag}Nom", 'Test', $phone]);
$mkOrder = function (string $statut) use ($ins, &$ids, $cust, $prod, $uid): int {
    $o = $ids['orders'][] = $ins('INSERT INTO orders (customer_id, user_id, statut, total) VALUES (?,?,?,10000)', [$cust, $uid, $statut]);
    $ins('INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire) VALUES (?,?,2,5000)', [$o, $prod]);
    return $o;
};
$oOpen = $mkOrder('en_attente');
$oCanc = $mkOrder('annulee');
$oDone = $mkOrder('terminee');

$deleted = fn (string $t, int $id) => $one("SELECT deleted_at FROM $t WHERE id = ?", [$id]) !== null;
$V = tempnam(sys_get_temp_dir(), 'gj');
$U = login_as('user@gargote.local', $pw);
$G = login_as('gestionnaire@gargote.local', $pw);

/** POST d'action avec jeton CSRF pris sur une page donnée. */
$act = function (string $jar, string $pageUrl, string $postUrl) {
    $r = http('GET', $pageUrl, $jar);
    return http('POST', $postUrl, $jar, ['_token' => token($r['body'])]);
};

// === Droits ===================================================================
check('visiteur : suppression => /login', str_ends_with((string) http('POST', "/commandes/$oCanc/supprimer", $V)['location'], '/login'));
check('utilisateur : suppression commande => 403', $act($U, '/commandes', "/commandes/$oCanc/supprimer")['status'] === 403);
check('utilisateur : suppression client => 403 (réservée au gestionnaire)', $act($U, '/clients', "/clients/$cust/supprimer")['status'] === 403);
check('utilisateur : pas de bouton Supprimer sur la fiche client', !str_contains(http('GET', "/clients/$cust", $U)['body'], "/clients/$cust/supprimer"));
check('utilisateur : corbeille => 403', http('GET', '/corbeille', $U)['status'] === 403);
check('visiteur : corbeille => /login', str_ends_with((string) http('GET', '/corbeille', $V)['location'], '/login'));
check('gestionnaire : corbeille accessible', http('GET', '/corbeille', $G)['status'] === 200);
check('élément inexistant : suppression => 404', $act($G, '/clients', '/clients/99999999/supprimer')['status'] === 404);
$noCsrf = http('POST', "/commandes/$oCanc/supprimer", $G);
check('sans jeton CSRF : rien n\'est supprimé', !$deleted('orders', $oCanc));

// === Règles de suppression ====================================================
$act($G, "/clients/$cust", "/clients/$cust/supprimer");
check('client avec commande en cours : refusé', !$deleted('customers', $cust));
$act($G, "/categories/$cat", "/categories/$cat/supprimer");
check('catégorie contenant des produits : refusé', !$deleted('categories', $cat));
$act($G, "/produits/$prod", "/produits/$prod/supprimer");
check('produit dans une commande en cours : refusé', !$deleted('products', $prod));
$act($G, "/commandes/$oOpen", "/commandes/$oOpen/supprimer");
check('commande non annulée : refusé', !$deleted('orders', $oOpen));
$act($G, "/commandes/$oDone", "/commandes/$oDone/supprimer");
check('commande terminée (vente réalisée) : refusé', !$deleted('orders', $oDone));
check('fiche commande en attente : pas de bouton Supprimer', !str_contains(http('GET', "/commandes/$oOpen", $G)['body'], "/commandes/$oOpen/supprimer"));

// === Commande annulée : suppression logique, corbeille, restauration ==========
check('fiche commande annulée : bouton Supprimer', str_contains(http('GET', "/commandes/$oCanc", $G)['body'], "/commandes/$oCanc/supprimer"));
$act($G, "/commandes/$oCanc", "/commandes/$oCanc/supprimer");
check('commande annulée : supprimée logiquement', $deleted('orders', $oCanc) && (int) $one('SELECT COUNT(*) FROM orders WHERE id = ?', [$oCanc]) === 1);
check('commande supprimée : lignes conservées', (int) $one('SELECT COUNT(*) FROM order_lines WHERE order_id = ?', [$oCanc]) === 1);
check('commande supprimée : fiche => 404', http('GET', "/commandes/$oCanc", $G)['status'] === 404);
check('commande supprimée : absente de la liste', !str_contains(http('GET', "/commandes?q=$oCanc&per_page=100", $G)['body'], "/commandes/$oCanc\""));
check('commande supprimée : présente dans la corbeille', str_contains(http('GET', '/corbeille?type=commandes', $G)['body'], "/corbeille/commandes/$oCanc/restaurer"));
$act($G, '/corbeille?type=commandes', "/corbeille/commandes/$oCanc/restaurer");
check('commande restaurée', !$deleted('orders', $oCanc) && http('GET', "/commandes/$oCanc", $G)['status'] === 200);
check('commande restaurée : total inchangé', (int) $one('SELECT total FROM orders WHERE id = ?', [$oCanc]) === 10000);
check('utilisateur : restauration => 403', $act($U, '/commandes', "/corbeille/commandes/$oCanc/restaurer")['status'] === 403);

// === Client : suppression sans perdre l'historique ============================
$db->exec("UPDATE orders SET statut = 'annulee' WHERE id = $oOpen");
$act($G, "/clients/$cust", "/clients/$cust/supprimer");
check('client sans commande en cours : supprimé logiquement', $deleted('customers', $cust));
check('client supprimé : fiche => 404', http('GET', "/clients/$cust", $G)['status'] === 404);
$fiche = http('GET', "/commandes/$oDone", $G);
check('historique conservé : la commande terminée reste consultable', $fiche['status'] === 200 && str_contains($fiche['body'], $tag . 'Nom'));
check('client supprimé : absent du formulaire de commande', !str_contains(http('GET', '/commandes/creer', $G)['body'], $tag . 'Nom'));
$other = $ids['customers'][] = $ins('INSERT INTO customers (nom, telephone) VALUES (?,?)', ["{$tag}Autre", $phone]);
$act($G, '/corbeille?type=clients', "/corbeille/clients/$cust/restaurer");
check('restauration client refusée si le téléphone est repris', $deleted('customers', $cust));
$db->exec("DELETE FROM customers WHERE id = $other");
$act($G, '/corbeille?type=clients', "/corbeille/clients/$cust/restaurer");
check('client restauré une fois le conflit levé', !$deleted('customers', $cust));

// === Produit et catégorie ======================================================
$db->exec("UPDATE orders SET statut = 'terminee' WHERE id = $oOpen");   // plus aucune commande en cours
$act($G, "/produits/$prod", "/produits/$prod/supprimer");
check('produit hors commande en cours : supprimé logiquement', $deleted('products', $prod));
check('historique des prix conservé : ligne de commande intacte', (int) $one('SELECT prix_unitaire FROM order_lines WHERE order_id = ?', [$oDone]) === 5000);
$act($G, "/categories/$cat", "/categories/$cat/supprimer");
check('catégorie vide : supprimée logiquement', $deleted('categories', $cat));
$act($G, '/corbeille?type=produits', "/corbeille/produits/$prod/restaurer");
check('produit : restauration refusée tant que sa catégorie est supprimée', $deleted('products', $prod));
$act($G, '/corbeille?type=categories', "/corbeille/categories/$cat/restaurer");
check('catégorie restaurée', !$deleted('categories', $cat));
$act($G, '/corbeille?type=produits', "/corbeille/produits/$prod/restaurer");
check('produit restauré après sa catégorie', !$deleted('products', $prod));
check('restauration d\'un élément actif : sans effet', $act($G, '/corbeille', "/corbeille/produits/$prod/restaurer")['status'] === 303);
check('type inconnu : 404', $act($G, '/corbeille', '/corbeille/zzz/1/restaurer')['status'] === 404);

echo PHP_EOL . ($total - $failed) . "/$total vérifications réussies." . PHP_EOL;
exit($failed === 0 ? 0 : 1);
