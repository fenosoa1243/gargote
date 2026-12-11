<?php

declare(strict_types=1);

// Usage : php tests/stock_notifications_test.php   (serveur lancé : composer start ; base migrée : composer migrate)
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';
require BASE_PATH . '/app/helpers_i18n.php';
require __DIR__ . '/http_helpers.php';

use App\Core\Database;
use App\Core\Env;
use App\Core\I18n;
use App\Repositories\OrderRepository;
use App\Services\DashboardService;
use App\Services\StockException;

Env::load(BASE_PATH . '/.env');
$base = 'http://localhost:8000';
$total = $failed = 0;
function check(string $l, bool $ok): void { global $total, $failed; $total++; if (!$ok) { $failed++; echo "ÉCHEC  $l" . PHP_EOL; } }

$db  = Database::connection();
$one = function (string $sql, array $p = []) use ($db) { $s = $db->prepare($sql); $s->execute($p); $v = $s->fetchColumn(); $s->closeCursor(); return $v; };
$ins = function (string $sql, array $p) use ($db): int { $db->prepare($sql)->execute($p); return (int) $db->lastInsertId(); };

// === Jeu de données jetable ======================================================
$tag = 'zz' . strtolower(strtr(bin2hex(random_bytes(3)), '0123456789', 'ghijklmnop'));
$pw  = 'Motdepasse1';
$ids = ['orders' => [], 'products' => [], 'categories' => [], 'customers' => [], 'users' => []];
register_shutdown_function(function () use (&$ids, $db) {
    $in = fn (array $a) => implode(',', array_map('intval', $a ?: [0]));
    $db->exec('DELETE FROM orders WHERE id IN (' . $in($ids['orders']) . ')');
    $db->exec('DELETE FROM notifications WHERE user_id IN (' . $in($ids['users']) . ')');
    $db->exec('DELETE FROM products WHERE id IN (' . $in($ids['products']) . ')');
    $db->exec('DELETE FROM categories WHERE id IN (' . $in($ids['categories']) . ')');
    $db->exec('DELETE FROM customers WHERE id IN (' . $in($ids['customers']) . ')');
    $db->exec('DELETE FROM users WHERE id IN (' . $in($ids['users']) . ')');
});
$mkUser = function (string $role, int $nc = 1, int $ns = 1) use ($ins, &$ids, $tag, $pw): array {
    $mail = "$tag.$role@example.test";
    $id = $ids['users'][] = $ins('INSERT INTO users (nom, prenom, email, password, role, notif_commandes, notif_stock) VALUES (?,?,?,?,?,?,?)',
        ["Nom$role", 'Test', $mail, password_hash($pw, PASSWORD_DEFAULT), $role, $nc, $ns]);
    return [$id, $mail];
};
[$uid, $uMail] = $mkUser('utilisateur');
[$gid, $gMail] = $mkUser('gestionnaire');
$cat   = $ids['categories'][] = $ins('INSERT INTO categories (nom) VALUES (?)', ["{$tag}Cat"]);
$pS    = $ids['products'][]   = $ins('INSERT INTO products (nom, category_id, prix, stock, seuil_alerte) VALUES (?,?,5000,10,4)', ["{$tag}Suivi", $cat]);
$pN    = $ids['products'][]   = $ins('INSERT INTO products (nom, category_id, prix) VALUES (?,?,3000)', ["{$tag}Libre", $cat]);
$cust  = $ids['customers'][]  = $ins('INSERT INTO customers (nom, prenom, telephone) VALUES (?,?,?)', ["{$tag}Nom", 'Test', '034' . random_int(1000000, 9999999)]);

$stock = fn (int $p) => $one('SELECT stock FROM products WHERE id = ?', [$p]);
$U = login_as($uMail, $pw);
$G = login_as($gMail, $pw);
$submit = function (string $jar, string $formUrl, string $postUrl, array $f) {
    $r = http('GET', $formUrl, $jar); preg_match('/name="_form" value="([^"]+)"/', $r['body'], $m);
    return http('POST', $postUrl, $jar, ['_token' => token($r['body']), '_form' => $m[1] ?? ''] + $f);
};
$order = function (string $jar, array $lines) use ($submit, $cust, &$ids): ?int {
    $r = $submit($jar, '/commandes/creer', '/commandes', ['customer_id' => (string) $cust, 'lines' => $lines]);
    if (preg_match('#^/commandes/(\d+)$#', (string) $r['location'], $m)) { $ids['orders'][] = (int) $m[1]; return (int) $m[1]; }
    return null;
};
$edit = fn (int $o, string $statut, array $lines) => $submit($G, "/commandes/$o/modifier", "/commandes/$o/modifier", ['customer_id' => (string) $cust, 'statut' => $statut, 'lines' => $lines]);
$flash = fn (string $jar, string $url) => html_entity_decode(strip_tags(http('GET', $url, $jar)['body']));

// === 1. Fiche produit : stock et seuil ============================================
$prodForm = fn (array $f) => $submit($G, '/produits/creer', '/produits', $f + ['nom' => "{$tag}P" . random_int(100, 999), 'category_id' => (string) $cat, 'type' => 'plat', 'prix' => '2000', 'disponible' => '1']);
$n0 = (int) $one('SELECT COUNT(*) FROM products');
$prodForm(['stock' => 'abc']);   check('stock : texte refusé', (int) $one('SELECT COUNT(*) FROM products') === $n0);
$prodForm(['stock' => '-3']);    check('stock : négatif refusé', (int) $one('SELECT COUNT(*) FROM products') === $n0);
$prodForm(['stock' => '5', 'seuil_alerte' => 'x']); check('seuil : texte refusé', (int) $one('SELECT COUNT(*) FROM products') === $n0);
$r = $prodForm(['stock' => '12', 'seuil_alerte' => '3']); preg_match('#/produits/(\d+)#', (string) $r['location'], $m); $pNew = (int) ($m[1] ?? 0); $ids['products'][] = $pNew;
check('produit créé avec stock 12 et seuil 3', $pNew > 0 && (int) $stock($pNew) === 12 && (int) $one('SELECT seuil_alerte FROM products WHERE id = ?', [$pNew]) === 3);
$r = $prodForm(['stock' => '', 'seuil_alerte' => '']); preg_match('#/produits/(\d+)#', (string) $r['location'], $m); $pNone = (int) ($m[1] ?? 0); $ids['products'][] = $pNone;
check('stock vide = non suivi (NULL), seuil par défaut 5', $stock($pNone) === null && (int) $one('SELECT seuil_alerte FROM products WHERE id = ?', [$pNone]) === 5);
check('fiche produit : stock affiché', str_contains($flash($G, "/produits/$pNew"), '12'));
check('liste produits : colonne Stock', str_contains(http('GET', '/produits?q=' . $tag, $G)['body'], 'Stock'));

// === 2. Décompte du stock à la commande ==============================================
$o1 = $order($U, [['product_id' => $pS, 'quantite' => '3'], ['product_id' => $pN, 'quantite' => '2']]);
check('commande enregistrée', $o1 !== null);
check('stock décompté (10 - 3 = 7)', (int) $stock($pS) === 7);
check('produit non suivi : stock toujours NULL', $stock($pN) === null);
check('lignes marquées : suivi = 1, non suivi = 0',
    (int) $one('SELECT stock_applied FROM order_lines WHERE order_id = ? AND product_id = ?', [$o1, $pS]) === 1
    && (int) $one('SELECT stock_applied FROM order_lines WHERE order_id = ? AND product_id = ?', [$o1, $pN]) === 0);
$n = (int) $one('SELECT COUNT(*) FROM orders');
$bad = $order($U, [['product_id' => $pS, 'quantite' => '8']]);
check('stock insuffisant : commande refusée', $bad === null && (int) $one('SELECT COUNT(*) FROM orders') === $n && (int) $stock($pS) === 7);
check('stock insuffisant : message clair', str_contains($flash($U, '/commandes/creer'), 'Stock insuffisant'));
check('formulaire : stock indiqué dans la liste des produits', str_contains(http('GET', '/commandes/creer', $U)['body'], 'stock : 7'));

// === 3. Modification d'une commande en attente ======================================
$edit($o1, 'en_attente', [['product_id' => $pS, 'quantite' => '5'], ['product_id' => $pN, 'quantite' => '2']]);
check('modification 3 → 5 : stock 5', (int) $stock($pS) === 5);
$edit($o1, 'en_attente', [['product_id' => $pS, 'quantite' => '1']]);
check('modification 5 → 1 : stock 9', (int) $stock($pS) === 9);
$edit($o1, 'en_attente', [['product_id' => $pS, 'quantite' => '11']]);
check('au-delà du stock + quantité déjà réservée : refusé, rien ne bouge', (int) $stock($pS) === 9 && (int) $one('SELECT quantite FROM order_lines WHERE order_id = ? AND product_id = ?', [$o1, $pS]) === 1);
$edit($o1, 'en_attente', [['product_id' => $pS, 'quantite' => '10']]);
check('quantité = stock + déjà réservé (10) : accepté, stock 0', (int) $stock($pS) === 0);
$r = $order($U, [['product_id' => $pS, 'quantite' => '1']]);
check('stock à 0 : nouvelle commande refusée', $r === null);

// === 4. Annulation : le stock revient ====================================================
$edit($o1, 'en_preparation', [['product_id' => $pS, 'quantite' => '10']]);
check('changement de statut : stock inchangé', (int) $stock($pS) === 0);
$submit($G, "/commandes/$o1/modifier", "/commandes/$o1/modifier", ['statut' => 'annulee']);
check('annulation : stock restitué (10)', (int) $stock($pS) === 10 && $one('SELECT statut FROM orders WHERE id = ?', [$o1]) === 'annulee');
$submit($G, "/commandes/$o1/modifier", "/commandes/$o1/modifier", ['statut' => 'annulee']);
check('commande annulée verrouillée : pas de double restitution', (int) $stock($pS) === 10);

$o2 = $order($U, [['product_id' => $pS, 'quantite' => '4']]);
check('nouvelle commande : stock 6', (int) $stock($pS) === 6);
$edit($o2, 'annulee', [['product_id' => $pS, 'quantite' => '4']]);
check('annulation par le formulaire complet : stock restitué (10)', (int) $stock($pS) === 10);

// Ancienne commande (avant le suivi du stock) : l'annulation ne crée pas de stock fictif
$o3 = $ids['orders'][] = $ins("INSERT INTO orders (customer_id, user_id, statut, total) VALUES (?,?,'en_attente',5000)", [$cust, $uid]);
$ins('INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire) VALUES (?,?,1,5000)', [$o3, $pS]);
$submit($G, "/commandes/$o3/modifier", "/commandes/$o3/modifier", ['statut' => 'annulee']);
check('ancienne commande (non décomptée) annulée : stock inchangé', (int) $stock($pS) === 10);

// === 5. Garde-fou en base : deux commandes simultanées ============================
$repo = new OrderRepository();
$n = (int) $one('SELECT COUNT(*) FROM orders');
try {
    $repo->create(['customer_id' => $cust, 'statut' => 'en_attente', 'lines' => [['product_id' => $pN, 'quantite' => 1, 'prix_unitaire' => 3000], ['product_id' => $pS, 'quantite' => 11, 'prix_unitaire' => 5000]]], $uid);
    check('dépôt : stock insuffisant => exception', false);
} catch (StockException $e) {
    check('dépôt : stock insuffisant => exception, tout annulé', (int) $one('SELECT COUNT(*) FROM orders') === $n && (int) $stock($pS) === 10 && str_contains($e->getMessage(), 'Stock insuffisant'));
}

// === 6. Notifications ===============================================================
$db->exec("DELETE FROM notifications WHERE user_id IN ($uid, $gid)");
$o4 = $order($U, [['product_id' => $pS, 'quantite' => '7']]);   // 10 - 7 = 3 <= seuil 4
check('seuil atteint : le gestionnaire reçoit une alerte de stock', (int) $one("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'low_stock'", [$gid]) === 1);
check('alerte de stock : pas pour un simple utilisateur', (int) $one("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'low_stock'", [$uid]) === 0);
$o5 = $order($U, [['product_id' => $pS, 'quantite' => '1']]);
check('pas de doublon tant que l\'alerte n\'est pas lue', (int) $one("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'low_stock'", [$gid]) === 1);
$page = http('GET', '/notifications', $G)['body'];
check('cloche : compteur de non lues', str_contains(http('GET', '/accueil', $G)['body'], 'bell-count'));
check('page notifications : message d\'alerte', str_contains($page, 'Stock bas') && str_contains($page, "{$tag}Suivi"));
$nid = (int) $one("SELECT id FROM notifications WHERE user_id = ? AND type = 'low_stock'", [$gid]);
$r = http('POST', "/notifications/$nid/lire", $G, []);
check('lecture sans jeton CSRF : sans effet', $one('SELECT read_at FROM notifications WHERE id = ?', [$nid]) === null);
$r = $submit($G, '/notifications', "/notifications/$nid/lire", []);
check('ouvrir la notification : marquée lue puis redirigée vers le produit', $one('SELECT read_at FROM notifications WHERE id = ?', [$nid]) !== null && str_contains((string) $r['location'], "/produits/$pS"));
$o6 = $order($U, [['product_id' => $pS, 'quantite' => '1']]);
check('après lecture, une nouvelle alerte peut être créée', (int) $one("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'low_stock'", [$gid]) === 2);
$r = $submit($U, '/notifications', "/notifications/$nid/lire", []);
check('la notification d\'un autre utilisateur reste inaccessible (404)', $r['status'] === 404);

// Changement de statut : prévient la personne qui a saisi la commande
$db->exec("DELETE FROM notifications WHERE user_id = $uid");
$submit($G, "/commandes/$o4/modifier", "/commandes/$o4/modifier", ['customer_id' => (string) $cust, 'statut' => 'en_preparation', 'lines' => [['product_id' => $pS, 'quantite' => '7']]]);
check('statut modifié par le gestionnaire : le créateur est prévenu', (int) $one("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'order_status'", [$uid]) === 1);
$m = http('GET', '/notifications', $U)['body'];
check('message de statut lisible (n° et libellé)', str_contains($m, "Commande n° $o4") && str_contains($m, 'En préparation'));
$db->exec("UPDATE users SET notif_commandes = 0 WHERE id = $uid; DELETE FROM notifications WHERE user_id = $uid");
$submit($G, "/commandes/$o4/modifier", "/commandes/$o4/modifier", ['statut' => 'prete']);
check('préférence désactivée : aucune notification', (int) $one('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$uid]) === 0);
$db->exec("UPDATE users SET notif_commandes = 1 WHERE id = $uid");
$db->exec("UPDATE users SET notif_stock = 0 WHERE id = $gid; DELETE FROM notifications WHERE user_id = $gid");
$o7 = $order($U, [['product_id' => $pS, 'quantite' => '1']]);
check('alerte de stock désactivée : aucune notification', (int) $one('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$gid]) === 0);
$db->exec("UPDATE users SET notif_stock = 1 WHERE id = $gid");
$r = $submit($U, '/notifications', '/notifications/tout-lire', []);
check('tout marquer comme lu', (int) $one('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$uid]) === 0);
$vis = tempnam(sys_get_temp_dir(), 'gj');
check('visiteur : notifications => /login', str_ends_with((string) http('GET', '/notifications', $vis)['location'], '/login'));

// === 7. Tableau de bord : alertes de retard et de stock ===============================
$late = $ids['orders'][] = $ins("INSERT INTO orders (customer_id, user_id, statut, total, created_at) VALUES (?,?,'en_attente',1000, datetime('now', '-30 hours'))", [$cust, $uid]);
$ins('INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire) VALUES (?,?,1,1000)', [$late, $pN]);
$fresh = $ids['orders'][] = $ins("INSERT INTO orders (customer_id, user_id, statut, total, created_at) VALUES (?,?,'en_attente',1000, datetime('now', '-2 hours'))", [$cust, $uid]);
$ins('INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire) VALUES (?,?,1,1000)', [$fresh, $pN]);
$a = (new DashboardService())->build('30j')['alerts'];
$lateIds = array_column($a['late']['rows'], 'id');
check('commande ouverte depuis 30 h : en retard', $a['late']['count'] >= 1 && ($a['late']['count'] > 5 || in_array($late, array_map('intval', $lateIds), true)));
check('commande ouverte depuis 2 h : pas en retard', !in_array($fresh, array_map('intval', $lateIds), true));
check('retard : seuil de 24 h par défaut', $a['late_hours'] === 24);
$db->exec("UPDATE orders SET statut = 'terminee' WHERE id = $late");
$a2 = (new DashboardService())->build('30j')['alerts'];
check('commande terminée : n\'est plus en retard', $a2['late']['count'] === $a['late']['count'] - 1);
check('stock bas : le produit apparaît (stock 1 ≤ seuil 4)', in_array($pS, array_map('intval', array_column($a2['low_stock']['rows'], 'id')), true) || $a2['low_stock']['count'] > 5);
$dash = http('GET', '/dashboard', $G)['body'];
check('page : bloc « À traiter » avec retard et stock bas', str_contains($dash, 'en retard') && str_contains($dash, 'stock bas'));
check('filtre produits : stock bas', str_contains(http('GET', "/produits?stock=bas&q=$tag", $G)['body'], "{$tag}Suivi"));
$db->exec("UPDATE products SET stock = 0 WHERE id = $pS");
check('filtre produits : rupture', str_contains(http('GET', "/produits?stock=rupture&q=$tag", $G)['body'], "{$tag}Suivi"));
check('page produits : rupture signalée', str_contains(http('GET', "/produits?q=$tag", $G)['body'], 'rupture'));

// === 8. Préférences : langue et notifications ============================================
check('par défaut : français', str_contains(http('GET', '/dashboard', $G)['body'], '<html lang="fr">') && str_contains(http('GET', '/dashboard', $G)['body'], 'Tableau de bord'));
$submit($G, '/parametres', '/parametres', ['pref_langue' => 'de']);
check('langue non proposée refusée', $one('SELECT pref_langue FROM users WHERE id = ?', [$gid]) === null);
$submit($G, '/parametres', '/parametres', ['pref_langue' => 'en', 'pref_per_page' => '', 'pref_periode' => '', 'notif_commandes' => '1']);
check('langue anglaise enregistrée', $one('SELECT pref_langue FROM users WHERE id = ?', [$gid]) === 'en');
check('notification de stock décochée => 0, commandes cochée => 1', (int) $one('SELECT notif_stock FROM users WHERE id = ?', [$gid]) === 0 && (int) $one('SELECT notif_commandes FROM users WHERE id = ?', [$gid]) === 1);
$d = http('GET', '/dashboard', $G)['body'];
check('tableau de bord en anglais', str_contains($d, '<html lang="en">') && str_contains($d, 'Revenue') && str_contains($d, 'To handle') && str_contains($d, 'Best-selling products'));
check('menu en anglais', str_contains($d, 'Orders') && str_contains($d, 'Customers') && str_contains($d, 'Log out'));
check('notifications en anglais', str_contains(http('GET', '/notifications', $G)['body'], 'Mark all as read') || str_contains(http('GET', '/notifications', $G)['body'], 'No notifications at the moment'));
check('profil en anglais', str_contains(http('GET', '/profil', $G)['body'], 'My profile'));
check('pages non traduites : restent en français (pas de clé brute)', str_contains(http('GET', '/clients', $G)['body'], 'Clients') && !str_contains(http('GET', '/clients', $G)['body'], 'pref_'));
$submit($G, '/parametres', '/parametres', ['pref_langue' => 'fr', 'notif_commandes' => '1', 'notif_stock' => '1']);
check('retour au français', $one('SELECT pref_langue FROM users WHERE id = ?', [$gid]) === 'fr' && str_contains(http('GET', '/dashboard', $G)['body'], 'Tableau de bord'));
check('utilisateur simple : pas de case « stock »', !str_contains(http('GET', '/parametres', $U)['body'], 'notif_stock'));
$submit($U, '/parametres', '/parametres', ['pref_langue' => 'fr', 'notif_stock' => '0']);
check('utilisateur simple : réglage stock inchangé', (int) $one('SELECT notif_stock FROM users WHERE id = ?', [$uid]) === 1);

// === 9. Traductions et outils ==============================================================
I18n::force('fr');
check('t() : français tel quel + paramètres', t('{n} par page', ['n' => 25]) === '25 par page');
I18n::force('en');
check('t() : anglais + paramètres', t('{n} par page', ['n' => 25]) === '25 per page' && t('Texte jamais traduit') === 'Texte jamais traduit');
I18n::force('xx');
check('t() : langue inconnue => français', I18n::locale() === 'fr');
I18n::force(null);

$need = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(BASE_PATH . '/resources/views')) as $f) {
    if ($f->getExtension() === 'php') { $need[] = $f->getPathname(); }
}
foreach (['app/Controllers', 'app/Services'] as $dir) { foreach (glob(BASE_PATH . "/$dir/*.php") as $f) { $need[] = $f; } }
$missing = [];
$en = require BASE_PATH . '/resources/lang/en.php';
foreach ($need as $file) {
    if (preg_match_all("/\\bt\\(\\s*('(?:[^'\\\\]|\\\\.)*'|\"(?:[^\"\\\\]|\\\\.)*\")/", file_get_contents($file), $mm)) {
        foreach ($mm[1] as $raw) {
            $text = $raw[0] === "'" ? str_replace("\\'", "'", substr($raw, 1, -1)) : str_replace('\\"', '"', substr($raw, 1, -1));
            if (!isset($en[$text])) { $missing[] = $text; }
        }
    }
}
check('catalogue anglais : tous les textes t() sont traduits' . ($missing ? ' (manque : ' . implode(' | ', array_slice($missing, 0, 3)) . ')' : ''), !$missing);

$out = shell_exec('php ' . escapeshellarg(BASE_PATH . '/database/migrate.php') . ' 2>&1');
check('migration relançable sans erreur', str_contains((string) $out, 'Migration terminée'));

echo PHP_EOL . ($total - $failed) . "/$total vérifications réussies." . PHP_EOL;
exit($failed === 0 ? 0 : 1);
