<?php

declare(strict_types=1);

// Usage : php tests/dashboard_test.php   (serveur lancé : composer start ; base de démonstration)
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';
require __DIR__ . '/http_helpers.php';

use App\Core\Database;
use App\Core\Env;
use App\Repositories\DashboardRepository;
use App\Services\DashboardService;

Env::load(BASE_PATH . '/.env');
$base = 'http://localhost:8000';
$pw   = 'Gargote2026!';
$total = $failed = 0;
function check(string $l, bool $ok): void { global $total, $failed; $total++; if (!$ok) { $failed++; echo "ÉCHEC  $l" . PHP_EOL; } }

$db  = Database::connection();
$one = function (string $sql, array $p = []) use ($db) { $s = $db->prepare($sql); $s->execute($p); $v = $s->fetchColumn(); $s->closeCursor(); return $v; };
$ins = function (string $sql, array $p) use ($db): int { $db->prepare($sql)->execute($p); return (int) $db->lastInsertId(); };

$tag = 'ZZ' . strtr(strtoupper(bin2hex(random_bytes(3))), '0123456789', 'GHIJKLMNOP');
$ids = ['orders' => [], 'products' => [], 'categories' => [], 'customers' => []];
register_shutdown_function(function () use (&$ids, $db) {
    $in = fn (array $a) => implode(',', array_map('intval', $a ?: [0]));
    $db->exec('DELETE FROM orders WHERE id IN (' . $in($ids['orders']) . ')');
    $db->exec('DELETE FROM products WHERE id IN (' . $in($ids['products']) . ')');
    $db->exec('DELETE FROM categories WHERE id IN (' . $in($ids['categories']) . ')');
    $db->exec('DELETE FROM customers WHERE id IN (' . $in($ids['customers']) . ')');
});

$uid  = (int) $one("SELECT id FROM users WHERE email = 'user@gargote.local'");
$cat  = $ids['categories'][] = $ins('INSERT INTO categories (nom) VALUES (?)', ["{$tag}Cat"]);
$prod = $ids['products'][]   = $ins('INSERT INTO products (nom, category_id, prix) VALUES (?,?,5000)', ["{$tag}Plat", $cat]);
$cust = $ids['customers'][]  = $ins('INSERT INTO customers (nom, prenom, telephone, created_at) VALUES (?,?,?,?)', ["{$tag}Nom", 'Test', '034' . random_int(1000000, 9999999), '2001-03-10 08:00:00']);

$mk = function (string $statut, int $total, string $date, int $qty, int $price, ?string $deletedAt = null) use ($ins, &$ids, $cust, $prod, $uid): int {
    $o = $ids['orders'][] = $ins('INSERT INTO orders (customer_id, user_id, statut, total, created_at, deleted_at) VALUES (?,?,?,?,?,?)', [$cust, $uid, $statut, $total, $date, $deletedAt]);
    $ins('INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire) VALUES (?,?,?,?)', [$o, $prod, $qty, $price]);
    return $o;
};

// === 1. Calculs exacts sur une période isolée (mars 2001, aucune autre donnée) ====
$mk('terminee',   10000, '2001-03-15 10:00:00', 2, 5000);
$mk('terminee',    6000, '2001-03-15 22:30:00', 2, 3000);   // 01h30 locale le 16 (UTC+3)
$mk('en_attente',  4000, '2001-03-20 09:00:00', 1, 4000);
$mk('annulee',     9000, '2001-03-21 09:00:00', 1, 9000);
$mk('terminee',    5000, '2001-03-22 09:00:00', 1, 5000, '2001-03-23 00:00:00');   // supprimée : ignorée
$mk('terminee',    2000, '2001-02-10 09:00:00', 1, 2000);   // période précédente

$repo = new DashboardRepository();
[$f, $t] = ['2001-03-01 00:00:00', '2001-04-01 00:00:00'];
$k = $repo->kpis($f, $t);
check('commandes enregistrées (supprimée exclue)', $k['nb'] === 4);
check('chiffre d\'affaires = terminées seulement (10000 + 6000)', $k['ca'] === 16000 && $k['nb_done'] === 2);
check('commande annulée jamais comptée dans le CA', $k['nb_canceled'] === 1 && $k['canceled_amount'] === 9000);
check('commandes en cours séparées du CA', $k['nb_open'] === 1 && $k['open_amount'] === 4000);
check('nouveaux clients sur la période', $repo->newCustomers($f, $t) >= 1);
$st = $repo->byStatus($f, $t);
check('répartition par statut', ($st['terminee'] ?? 0) === 2 && ($st['en_attente'] ?? 0) === 1 && ($st['annulee'] ?? 0) === 1);

$series = $repo->salesSeries($f, $t, 'day', 10800);
check('série par jour en heure locale (vente de 22h30 UTC => jour suivant)',
    ($series['2001-03-15']['ca'] ?? 0) === 10000 && ($series['2001-03-16']['ca'] ?? 0) === 6000 && count($series) === 2);
$month = $repo->salesSeries($f, $t, 'month', 10800);
check('série par mois', ($month['2001-03']['ca'] ?? 0) === 16000 && ($month['2001-03']['nb'] ?? 0) === 2);

$tp = $repo->topProducts($f, $t);
check('produit le plus vendu : quantité et CA issus des lignes (prix historiques)', count($tp) === 1 && (int) $tp[0]['qty'] === 4 && (int) $tp[0]['revenue'] === 16000);
$tc = $repo->topCustomers($f, $t);
check('meilleur client : 2 ventes, 16000', count($tc) === 1 && (int) $tc[0]['nb'] === 2 && (int) $tc[0]['revenue'] === 16000);
$bc = $repo->salesByCategory($f, $t);
check('ventes par catégorie', count($bc) === 1 && (int) $bc[0]['revenue'] === 16000);

// Le prix du catalogue change : les statistiques ne bougent pas
$db->exec("UPDATE products SET prix = 99999 WHERE id = $prod");
check('prix catalogue modifié : CA historique inchangé', $repo->kpis($f, $t)['ca'] === 16000 && (int) $repo->topProducts($f, $t)[0]['revenue'] === 16000);

check('variation : 16000 vs 2000 = +700 %', DashboardService::variation(16000, 2000) === 700);
check('variation : baisse', DashboardService::variation(50, 100) === -50);
check('variation : base nulle => pas de pourcentage', DashboardService::variation(10, 0) === null);

// === 2. Périodes (heure fixe : 9 décembre 2026, 10h locale) =======================
$tz  = new DateTimeZone('Indian/Antananarivo');
$now = new DateTimeImmutable('2026-12-09 10:00:00', $tz);
$svc = new DashboardService($repo, $tz);
$p   = $svc->resolve('30j', $now);
check('30 jours : début local 10/11, fin exclue 10/12', $p['from']->format('Y-m-d H:i') === '2026-11-10 00:00' && $p['to']->format('Y-m-d H:i') === '2026-12-10 00:00');
check('30 jours : bornes converties en UTC (UTC+3)', $p['fromUtc'] === '2026-11-09 21:00:00' && $p['toUtc'] === '2026-12-09 21:00:00');
check('période précédente de même durée', $p['prevToUtc'] === $p['fromUtc'] && (strtotime($p['prevToUtc']) - strtotime($p['prevFromUtc'])) === 30 * 86400);
check('aujourd\'hui : 24 heures', count($svc->build('today', $now)['series']) === 24);
check('7 jours : 7 points', count($svc->build('7j', $now)['series']) === 7);
check('30 jours : 30 points', count($svc->build('30j', $now)['series']) === 30);
check('ce mois : 9 points au 9 décembre', count($svc->build('mois', $now)['series']) === 9);
check('cette année : 12 mois (janvier à décembre)', count($svc->build('annee', $now)['series']) === 12);
check('depuis le début : pas de comparaison', $svc->resolve('tout', $now)['prevFromUtc'] === null && $svc->build('tout', $now)['variation'] === null);
check('période invalide => période par défaut', DashboardService::normalize('hack') === '30j' && DashboardService::normalize(['x']) === '30j' && DashboardService::normalize(null) === '30j');

// Cohérence interne sur les données réelles, pour chaque période
$allOk = true;
foreach (array_keys(DashboardService::PERIODS) as $key) {
    $d = $svc->build($key);
    $kk = $d['kpi'];
    $ok = $kk['nb_done'] + $kk['nb_open'] + $kk['nb_canceled'] === $kk['nb']
        && array_sum(array_column($d['status'], 'n')) === $kk['nb']
        && ($key === 'tout' || array_sum(array_column($d['series'], 'ca')) === $kk['ca'])   // « tout » : graphique limité à 24 mois
        && array_sum(array_column($d['categories'], 'revenue')) === $kk['ca'];
    if (!$ok) { $allOk = false; echo "   incohérence période $key" . PHP_EOL; }
}
check('toutes périodes : statuts, série et catégories égaux au total', $allOk);

// === 3. Effet d'une nouvelle commande sur « aujourd'hui » ===========================
$nowReal = new DateTimeImmutable('now');
$before  = (new DashboardService())->build('today', $nowReal)['kpi'];
$mk('annulee', 7777777, gmdate('Y-m-d H:i:s'), 1, 7777777);
$a = (new DashboardService())->build('today', $nowReal)['kpi'];
check('annulée ajoutée : CA inchangé, annulées +1', $a['ca'] === $before['ca'] && $a['nb_canceled'] === $before['nb_canceled'] + 1 && $a['canceled_amount'] === $before['canceled_amount'] + 7777777);
$mk('terminee', 12345, gmdate('Y-m-d H:i:s'), 1, 12345);
$b = (new DashboardService())->build('today', $nowReal)['kpi'];
check('terminée ajoutée : CA +12345', $b['ca'] === $a['ca'] + 12345 && $b['nb_done'] === $a['nb_done'] + 1);
$mk('terminee', 555, gmdate('Y-m-d H:i:s'), 1, 555, gmdate('Y-m-d H:i:s'));
check('terminée supprimée : aucun effet', (new DashboardService())->build('today', $nowReal)['kpi']['ca'] === $b['ca']);

// === 4. Accès HTTP =========================================================================
$V = tempnam(sys_get_temp_dir(), 'gj');
check('visiteur => /login', str_ends_with((string) http('GET', '/dashboard', $V)['location'], '/login'));
check('utilisateur => 403', http('GET', '/dashboard', login_as('user@gargote.local', $pw))['status'] === 403);
foreach (['gestionnaire@gargote.local' => 'gestionnaire', 'admin@gargote.local' => 'admin'] as $mail => $role) {
    $j = login_as($mail, $pw);
    $r = http('GET', '/dashboard', $j);
    check("$role : tableau de bord accessible", $r['status'] === 200 && str_contains($r['body'], 'Chiffre d'));
    check("$role : aucun style en ligne (CSP)", !str_contains($r['body'], 'style="'));
    check("$role : graphique SVG présent ou message vide", str_contains($r['body'], '<svg class="chart"') || str_contains($r['body'], 'Aucune vente'));
    foreach (array_keys(DashboardService::PERIODS) as $k) {
        if (http('GET', "/dashboard?periode=$k", $j)['status'] !== 200) { check("$role : période $k", false); }
    }
    check("$role : période invalide ignorée", http('GET', '/dashboard?periode=%27%3E%3Cscript%3E', $j)['status'] === 200
        && !str_contains(http('GET', '/dashboard?periode=%27%3E%3Cscript%3E', $j)['body'], '<script>alert'));
}

echo PHP_EOL . ($total - $failed) . "/$total vérifications réussies." . PHP_EOL;
exit($failed === 0 ? 0 : 1);
