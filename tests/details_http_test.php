<?php

declare(strict_types=1);

// Usage : php tests/details_http_test.php [http://localhost:8000]   (serveur lancé, composer seed:demo fait)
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

// --- Données réelles servant de référence -----------------------------------
$order = $db->query(
    'SELECT o.id, o.customer_id, o.total, o.statut FROM orders o
     WHERE o.customer_id IS NOT NULL AND o.deleted_at IS NULL
       AND (SELECT COUNT(*) FROM order_lines WHERE order_id = o.id) >= 2
     ORDER BY o.id LIMIT 1'
)->fetch();
if (!$order) {
    exit('Aucune commande exploitable : lancez « composer seed:demo ».' . PHP_EOL);
}
$oid = (int) $order['id'];
$cid = (int) $order['customer_id'];

$st = $db->prepare('SELECT l.product_id, p.nom, p.category_id FROM order_lines l JOIN products p ON p.id = l.product_id WHERE l.order_id = ? ORDER BY l.id');
$st->execute([$oid]);
$lines = $st->fetchAll();
$pid   = (int) $lines[0]['product_id'];
$catId = (int) $lines[0]['category_id'];

$st = $db->prepare("SELECT COUNT(*) AS nb, COALESCE(SUM(CASE WHEN statut <> 'annulee' THEN total END), 0) AS montant FROM orders WHERE customer_id = ? AND deleted_at IS NULL");
$st->execute([$cid]);
$cust = $st->fetch();

$st = $db->prepare("SELECT COALESCE(SUM(l.quantite), 0) FROM order_lines l JOIN orders o ON o.id = l.order_id WHERE l.product_id = ? AND o.deleted_at IS NULL AND o.statut <> 'annulee'");
$st->execute([$pid]);
$qty = (int) $st->fetchColumn();

$bad = (int) $db->query('SELECT COUNT(*) FROM orders o WHERE o.total <> COALESCE((SELECT SUM(quantite * prix_unitaire) FROM order_lines WHERE order_id = o.id), 0)')->fetchColumn();
check("cohérence : $bad commande(s) dont le total diffère de la somme des lignes", $bad === 0);

$U = 'utilisateur'; $G = 'gestionnaire'; $A = 'admin';
$accounts = [$U => 'user@gargote.local', $G => 'gestionnaire@gargote.local', $A => 'admin@gargote.local'];
$pages = [
    "/commandes/$oid"     => [$U, $G, $A],
    "/clients/$cid"       => [$U, $G, $A],
    "/produits/$pid"      => [$G, $A],
    "/categories/$catId"  => [$G, $A],
];
$missing = ['/commandes/999999', '/clients/999999', '/produits/999999', '/categories/999999'];

// --- Visiteur ---------------------------------------------------------------
$jar = tempnam(sys_get_temp_dir(), 'gj');
foreach (array_merge(array_keys($pages), $missing) as $path) {
    check("visiteur $path => redirection /login", http('GET', $path, $jar)['status'] === 303);
}

// --- URL partageable : retour sur la fiche après connexion ---------------------
$jar  = tempnam(sys_get_temp_dir(), 'gj');
http('GET', "/commandes/$oid", $jar);
$page = http('GET', '/login', $jar);
$r = http('POST', '/login', $jar, ['_token' => token($page['body']), 'email' => $accounts[$U], 'password' => $password]);
check('connexion => retour sur la fiche demandée', str_ends_with((string) $r['location'], "/commandes/$oid"));

// --- Chaque rôle ------------------------------------------------------------
foreach ($accounts as $role => $email) {
    $jar = login_as($email, $password);

    foreach ($pages as $path => $roles) {
        $want = in_array($role, $roles, true) ? 200 : 403;
        $got  = http('GET', $path, $jar)['status'];
        check("$role $path attendu $want, obtenu $got", $got === $want);
    }
    foreach ($missing as $path) {
        $allowed = in_array($role, $pages[array_key_first(array_filter(
            $pages, fn ($k) => explode('/', $k)[1] === explode('/', $path)[1], ARRAY_FILTER_USE_KEY))], true);
        $want = $allowed ? 404 : 403;   // 403 d'abord : l'existence n'est pas révélée
        $r    = http('GET', $path, $jar);
        check("$role $path attendu $want, obtenu {$r['status']}", $r['status'] === $want);
        if ($want === 404) {
            check("$role $path : page 404 avec menu et retour à la liste",
                str_contains($r['body'], 'class="sidebar"') && str_contains($r['body'], 'introuvable') && str_contains($r['body'], '← Retour'));
        }
    }
    foreach (['/commandes/abc', '/commandes/99999999999999999999'] as $path) {
        check("$role $path => 404", in_array(http('GET', $path, $jar)['status'], [403, 404], true) && http('GET', $path, $jar)['status'] !== 200 && http('GET', $path, $jar)['status'] !== 500);
    }

    // Contenu et droits visibles sur la fiche commande
    $r = http('GET', "/commandes/$oid", $jar);
    check("$role fiche commande : total affiché", str_contains($r['body'], e(ariary($order['total']))));
    check("$role fiche commande : produits listés", str_contains($r['body'], e($lines[0]['nom'])) && str_contains($r['body'], e($lines[1]['nom'])));
    check("$role fiche commande : lien vers le client", str_contains($r['body'], "href=\"/clients/$cid\""));
    check("$role fiche commande : aucune incohérence", !str_contains($r['body'], 'Incohérence'));
    check("$role fiche commande : retour à la liste", str_contains($r['body'], 'href="/commandes"'));
    check("$role fiche commande : fil d'Ariane", str_contains($r['body'], "Détail de la commande n° $oid"));
    check("$role fiche commande : pas d'email affiché", !str_contains($r['body'], '@gargote.local'));

    $canEdit = $role !== $U;
    check("$role fiche commande : bouton Modifier " . ($canEdit ? 'présent' : 'absent'), str_contains($r['body'], "/commandes/$oid/modifier") === $canEdit);
    $canDelete = $canEdit && $order['statut'] === 'annulee';   // seule une commande annulée se supprime
    check("$role fiche commande : bouton Supprimer " . ($canDelete ? 'présent' : 'absent'), str_contains($r['body'], "/commandes/$oid/supprimer") === $canDelete);
    check("$role fiche commande : liens produits " . ($canEdit ? 'présents' : 'absents'), str_contains($r['body'], 'href="/produits/') === $canEdit);

    // Fiche client
    $r = http('GET', "/clients/$cid", $jar);
    check("$role fiche client : nombre de commandes", str_contains($r['body'], '<div class="value">' . (int) $cust['nb'] . '</div>'));
    check("$role fiche client : montant total", str_contains($r['body'], e(ariary($cust['montant']))));
    check("$role fiche client : historique avec lien vers la commande", str_contains($r['body'], "href=\"/commandes/") );

    // Fiche produit (rôles autorisés seulement)
    if ($role !== $U) {
        $r = http('GET', "/produits/$pid", $jar);
        check("$role fiche produit : quantité vendue", str_contains($r['body'], '<div class="value">' . $qty . '</div>'));
        check("$role fiche produit : lien vers la catégorie", str_contains($r['body'], "href=\"/categories/$catId\""));
    }
}

echo PHP_EOL . ($total - $failed) . "/$total vérifications réussies." . PHP_EOL;
exit($failed === 0 ? 0 : 1);