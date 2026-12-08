<?php

declare(strict_types=1);

use App\Core\Database;
use App\Repositories\CategoryRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Services\FormValidator;
use App\Services\OrderService;

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

$dbFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gargote_forms_test.sqlite';
foreach (['', '-wal', '-shm'] as $s) {
    @unlink($dbFile . $s);
}
$_ENV['DB_PATH'] = $dbFile;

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
// 1. Validation des champs
// ============================================================================
$c = fn (array $in) => FormValidator::customer($in + ['nom' => 'Rakoto', 'prenom' => 'Hery', 'telephone' => '', 'adresse' => '']);

$r = $c([]);
check('client valide, champs facultatifs vides => null', $r['errors'] === [] && $r['data']['telephone'] === null && $r['data']['adresse'] === null);
check('client : nom vide', isset($c(['nom' => '   '])['errors']['nom']));
check('client : nom avec chiffres refusé', isset($c(['nom' => 'R2D2'])['errors']['nom']));
check('client : nom de 101 caractères refusé', isset($c(['nom' => str_repeat('a', 101)])['errors']['nom']));
check("client : nom composé accepté", $c(['nom' => "O'Neil-Rakoto", 'prenom' => 'Jean Pierre'])['errors'] === []);
check('client : espaces superflus réduits', $c(['nom' => "  Ra   koto "])['data']['nom'] === 'Ra koto');
check('client : prénom invalide', isset($c(['prenom' => '<b>x</b>'])['errors']['prenom']));
check('client : +261 converti en 0', $c(['telephone' => '+261 34 12 345 67'])['data']['telephone'] === '0341234567');
check('client : espaces du téléphone retirés', $c(['telephone' => '034 12 345 67'])['data']['telephone'] === '0341234567');
foreach (['123', 'abcdefghij', '034 12 345 67 89 01 23 45'] as $bad) {
    check("client : téléphone « $bad » refusé", isset($c(['telephone' => $bad])['errors']['telephone']));
}
check('client : adresse de 256 caractères refusée', isset($c(['adresse' => str_repeat('a', 256)])['errors']['adresse']));
check('client : champ envoyé en tableau ignoré', isset($c(['nom' => ['x']])['errors']['nom']));

$k = fn (array $in) => FormValidator::category($in + ['nom' => 'Desserts', 'description' => '']);
check('catégorie valide', $k([])['errors'] === [] && $k([])['data']['description'] === null);
check('catégorie : nom vide / trop court / trop long',
    isset($k(['nom' => ''])['errors']['nom']) && isset($k(['nom' => 'a'])['errors']['nom']) && isset($k(['nom' => str_repeat('a', 101)])['errors']['nom']));
check('catégorie : description de 501 caractères refusée', isset($k(['description' => str_repeat('a', 501)])['errors']['description']));
check('catégorie : retours à la ligne conservés', $k(['description' => "a\nb"])['data']['description'] === "a\nb");

$p = fn (array $in) => FormValidator::product($in + ['nom' => 'Romazava', 'description' => '', 'category_id' => '1', 'type' => 'plat', 'prix' => '7000', 'disponible' => '1']);
check('produit valide', $p([])['errors'] === [] && $p([])['data']['prix'] === 7000 && $p([])['data']['disponible'] === 1);
foreach ([['7 500', 7500], ["7\u{00A0}500", 7500], ['0007500', 7500], ['1', 1], ['10000000', 10000000]] as [$raw, $want]) {
    $r = $p(['prix' => $raw]);
    check("prix « $raw » accepté", $r['errors'] === [] && $r['data']['prix'] === $want);
}
foreach (['', '0', '000', '-5', 'abc', '7500.5', '7500,5', '10000001', '99999999999999999999'] as $bad) {
    check("prix « $bad » refusé", isset($p(['prix' => $bad])['errors']['prix']));
}
check('produit : prix en tableau refusé', isset($p(['prix' => ['1']])['errors']['prix']));
check('produit : catégorie vide / 0 / texte refusées',
    isset($p(['category_id' => ''])['errors']['category_id']) && isset($p(['category_id' => '0'])['errors']['category_id']) && isset($p(['category_id' => 'x'])['errors']['category_id']));
check('produit : type invalide refusé', isset($p(['type' => 'dessert'])['errors']['type']));
check('produit : disponibilité absente => 0', $p(['disponible' => ''])['data']['disponible'] === 0);
check('produit : nom vide refusé', isset($p(['nom' => ''])['errors']['nom']));

// ============================================================================
// 2. Dépôts : création, modification, doublons
// ============================================================================
$db = Database::connection();
$db->exec(file_get_contents(BASE_PATH . '/database/schema.sql'));
$db->exec("
    INSERT INTO users (nom, prenom, email, password, role) VALUES ('Emp', 'Loye', 'emp@test.local', 'x', 'utilisateur');
    INSERT INTO categories (nom) VALUES ('Plats'), ('Boissons');
    INSERT INTO products (nom, category_id, type, prix, disponible) VALUES ('Romazava', 1, 'plat', 7000, 1);
    INSERT INTO products (nom, category_id, type, prix, disponible) VALUES ('Café', 2, 'boisson', 1500, 1);
    INSERT INTO products (nom, category_id, type, prix, disponible) VALUES ('Épuisé', 1, 'plat', 2000, 0);
    INSERT INTO products (nom, category_id, type, prix, disponible, deleted_at) VALUES ('Retiré', 1, 'plat', 1000, 1, '2026-01-01 00:00:00');
    INSERT INTO customers (nom, prenom, telephone) VALUES ('Rakoto', 'Hery', '0341111111');
    INSERT INTO customers (nom, prenom, deleted_at) VALUES ('Supprimé', 'Client', '2026-01-01 00:00:00');
");
// Produits : 1 Romazava, 2 Café, 3 Épuisé (indisponible), 4 Retiré (supprimé). Clients : 1 actif, 2 supprimé.

$customers = new CustomerRepository();
$cats      = new CategoryRepository();
$products  = new ProductRepository();
$orders    = new OrderRepository();

$id = $customers->create(['nom' => 'Rasoa', 'prenom' => 'Voahangy', 'telephone' => '0342222222', 'adresse' => null]);
check('client créé', (int) $customers->find($id)['id'] === $id && $customers->find($id)['nom'] === 'Rasoa');
check('doublon de téléphone détecté', (int) ($customers->findByPhone('0342222222')['id'] ?? 0) === $id);
check('doublon : le client lui-même est ignoré', $customers->findByPhone('0342222222', $id) === null);
$db->exec("INSERT INTO customers (nom, prenom, telephone) VALUES ('Espaces', 'X', '034 33 333 33')");
check('doublon détecté malgré les espaces en base', $customers->findByPhone('0343333333') !== null);
check('numéro inconnu => aucun doublon', $customers->findByPhone('0349999999') === null);
$customers->update($id, ['nom' => 'Rasoa', 'prenom' => 'V.', 'telephone' => '0342222222', 'adresse' => 'Lot 9']);
check('client modifié', $customers->find($id)['adresse'] === 'Lot 9' && $customers->find($id)['prenom'] === 'V.');
check('client : exists / supprimé / inconnu', $customers->exists(1) && !$customers->exists(2) && !$customers->exists(999));
check('liste déroulante : inclut le client demandé même supprimé',
    in_array(2, array_map('intval', array_column($customers->options(2), 'id')), true));

$cid = $cats->create(['nom' => 'Desserts', 'description' => null]);
check('catégorie créée', $cats->exists($cid));
check('doublon de nom insensible à la casse', $cats->existsByName('desserts') && !$cats->existsByName('desserts', $cid) && !$cats->existsByName('Autre'));
try {
    $cats->create(['nom' => 'DESSERTS', 'description' => null]);
    check('index unique des catégories', false);
} catch (PDOException $e) {
    check('index unique des catégories', $e->getCode() === '23000');
}
$cats->update($cid, ['nom' => 'Desserts', 'description' => 'Sucré']);
check('catégorie modifiée', $cats->find($cid)['description'] === 'Sucré');

$pid = $products->create(['nom' => 'Banane', 'description' => null, 'category_id' => $cid, 'type' => 'plat', 'prix' => 3500, 'disponible' => 1]);
check('produit créé', (int) $products->find($pid)['prix'] === 3500);
check('doublon produit : même nom et catégorie', $products->existsByName('banane', $cid) && !$products->existsByName('banane', $cid, $pid));
check('même nom dans une autre catégorie : autorisé', !$products->existsByName('Banane', 1));
check('nom d\'un produit supprimé réutilisable', !$products->existsByName('Retiré', 1));
try {
    $products->create(['nom' => 'BANANE', 'description' => null, 'category_id' => $cid, 'type' => 'plat', 'prix' => 1, 'disponible' => 1]);
    check('index unique des produits', false);
} catch (PDOException $e) {
    check('index unique des produits', $e->getCode() === '23000');
}
$products->update($pid, ['nom' => 'Banane', 'description' => 'Flambée', 'category_id' => $cid, 'type' => 'plat', 'prix' => 4000, 'disponible' => 0]);
$row = $products->find($pid);
check('produit modifié', (int) $row['prix'] === 4000 && (int) $row['disponible'] === 0 && $row['description'] === 'Flambée');
check('produit : catégorie inexistante refusée par la clé étrangère', (function () use ($products) {
    try {
        $products->create(['nom' => 'Fantôme', 'description' => null, 'category_id' => 9999, 'type' => 'plat', 'prix' => 1, 'disponible' => 1]);
        return false;
    } catch (PDOException) {
        return true;
    }
})());

// ============================================================================
// 3. Service de commande
// ============================================================================
$svc = new OrderService();
$mk  = fn (array $lines, array $in = [], bool $edit = false, array $kept = [], ?int $cur = null, ?string $curStatut = null)
    => $svc->build($in + ['customer_id' => '1', 'statut' => ''], $lines, $edit, $kept, $cur, $curStatut);
$L   = fn (string $p, string $q) => ['product_id' => $p, 'quantite' => $q];

$r = $mk([$L('1', '2'), $L('2', '3')], ['customer_id' => '1']);
check('commande valide : 2 lignes, total 18 500', $r['errors'] === [] && count($r['data']['lines']) === 2 && $r['data']['total'] === 18500);
check('commande : prix unitaires pris au catalogue', $r['data']['lines'][0]['prix_unitaire'] === 7000 && $r['data']['lines'][1]['prix_unitaire'] === 1500);
check('création : statut forcé à « en_attente »', $mk([$L('1', '1')], ['statut' => 'terminee'])['data']['statut'] === 'en_attente');

$r = $mk([['product_id' => '1', 'quantite' => '1', 'prix_unitaire' => '1', 'prix' => '1', 'sous_total' => '1']], ['total' => '1']);
check('prix, sous-total et total envoyés par le navigateur ignorés', $r['errors'] === [] && $r['data']['total'] === 7000 && $r['data']['lines'][0]['prix_unitaire'] === 7000);

$r = $mk([$L('1', '1'), $L('1', '2')]);
check('même produit sur 2 lignes => fusion (qté 3, total 21 000)', $r['errors'] === [] && count($r['data']['lines']) === 1 && $r['data']['lines'][0]['quantite'] === 3 && $r['data']['total'] === 21000);
check('fusion au-delà de 99 refusée', isset($mk([$L('1', '60'), $L('1', '60')])['errors']['lines.1.quantite']));
check('ligne vide ignorée', $mk([$L('', '1'), $L('1', '1')])['errors'] === []);
check('aucune ligne => erreur', isset($mk([])['errors']['lines']) && isset($mk([$L('', '1')])['errors']['lines']));
check('lignes non tableau => erreur', isset($svc->build([], 'abc', false)['errors']['lines']));
check('quantité sans produit => erreur', isset($mk([$L('', '3')])['errors']['lines.0.product_id']));

foreach (['' => 'vide', '0' => 'zéro', '100' => '100', 'abc' => 'texte', '-1' => 'négative', '2.5' => 'décimale', '1000' => '1000'] as $q => $name) {
    check("quantité $name refusée", isset($mk([$L('1', (string) $q)])['errors']['lines.0.quantite']));
}
check('quantité 99 acceptée', $mk([$L('1', '99')])['errors'] === []);
check('produit inexistant refusé', isset($mk([$L('999', '1')])['errors']['lines.0.product_id']));
check('produit supprimé refusé', isset($mk([$L('4', '1')])['errors']['lines.0.product_id']));
check('produit indisponible refusé', isset($mk([$L('3', '1')])['errors']['lines.0.product_id']));
check('produit invalide (texte) refusé', isset($mk([$L('abc', '1')])['errors']['lines.0.product_id']));
$r = $mk([$L('3', '1')], ['statut' => 'en_attente'], true, [3 => 1800], null);
check('modification : produit indisponible déjà présent, prix d\'origine conservé', $r['errors'] === [] && $r['data']['lines'][0]['prix_unitaire'] === 1800);
$r = $mk([$L('1', '2')], [], true, [1 => 5000], null);
check('modification : prix d\'origine conservé même si le catalogue a changé', $r['data']['lines'][0]['prix_unitaire'] === 5000 && $r['data']['total'] === 10000);

check('client obligatoire à la création', isset($mk([$L('1', '1')], ['customer_id' => ''])['errors']['customer_id']));
check('modification : client obligatoire (sauf ancienne commande sans client)',
    isset($mk([$L('1', '1')], ['customer_id' => '', 'statut' => 'en_attente'], true, [], 1)['errors']['customer_id'])
    && !isset($mk([$L('1', '1')], ['customer_id' => '', 'statut' => 'en_attente'], true, [], null)['errors']['customer_id']));
check('client valide', $mk([$L('1', '1')], ['customer_id' => '1'])['data']['customer_id'] === 1);
check('client inexistant / supprimé / texte refusés',
    isset($mk([$L('1', '1')], ['customer_id' => '999'])['errors']['customer_id'])
    && isset($mk([$L('1', '1')], ['customer_id' => '2'])['errors']['customer_id'])
    && isset($mk([$L('1', '1')], ['customer_id' => 'x'])['errors']['customer_id']));
check('modification : client supprimé conservé tel quel', $mk([$L('1', '1')], ['customer_id' => '2', 'statut' => 'prete'], true, [], 2)['errors'] === []);
check('modification : statut invalide refusé', isset($mk([$L('1', '1')], ['statut' => 'hack'], true)['errors']['statut']));
check('modification : statut valide accepté', $mk([$L('1', '1')], ['statut' => 'prete'], true)['data']['statut'] === 'prete');
check('transition en_attente => en_preparation / annulee acceptée',
    $mk([$L('1', '1')], ['statut' => 'en_preparation'], true, [], null, 'en_attente')['errors'] === []
    && $mk([$L('1', '1')], ['statut' => 'annulee'], true, [], null, 'en_attente')['errors'] === []);
check('transition en_attente => terminee refusée (étape sautée)', isset($mk([$L('1', '1')], ['statut' => 'terminee'], true, [], null, 'en_attente')['errors']['statut']));
check('transition : retour en arrière refusé', isset($svc->buildStatusChange(['statut' => 'en_attente'], 'prete')['errors']['statut']));
check('transition : terminée et annulée verrouillées', \App\Models\Order::isLocked('terminee') && \App\Models\Order::isLocked('annulee') && !\App\Models\Order::isLocked('prete'));
check('transition prete => terminee acceptée', $svc->buildStatusChange(['statut' => 'terminee'], 'prete')['errors'] === []);
check('lignes modifiables uniquement en attente', \App\Models\Order::linesEditable('en_attente') && !\App\Models\Order::linesEditable('en_preparation'));
check('erreurs : numérotation alignée sur les lignes conservées',
    isset($mk([$L('', '1'), $L('1', '1'), $L('1', 'x')])['errors']['lines.1.quantite']));
check('valeurs saisies conservées pour le formulaire', $mk([$L('1', 'x')])['old']['lines'][0]['quantite'] === 'x');

// ============================================================================
// 4. Enregistrement : transaction et historique des prix
// ============================================================================
$res = $mk([$L('1', '2'), $L('2', '3')], ['customer_id' => '1']);
$oid = $orders->create($res['data'], 1);
$o   = $orders->find($oid);
$ln  = $orders->lines($oid);
check('commande enregistrée avec ses 2 lignes', count($ln) === 2 && (int) $o['user_id'] === 1 && $o['statut'] === 'en_attente');
check('total en base = 18 500', (int) $o['total'] === 18500);
check('total = somme des lignes', (int) $o['total'] === array_sum(array_map(fn ($l) => $l['quantite'] * $l['prix_unitaire'], $ln)));

$db->exec('UPDATE products SET prix = 99999 WHERE id = 1');
check('historique : changer le prix du produit ne modifie pas la commande',
    (int) $orders->lines($oid)[0]['prix_unitaire'] === 7000 && (int) $orders->find($oid)['total'] === 18500);

$kept = [1 => 7000, 2 => 1500];
$res  = $mk([$L('1', '4'), $L('2', '1'), $L('2', '1')], ['customer_id' => '1', 'statut' => 'en_preparation'], true, $kept, 1, 'en_attente');
check('modification : mise à jour réussie', $orders->update($oid, $res['data'], 'en_attente') === true);
$o = $orders->find($oid);
check('modification : prix d\'origine conservés, total recalculé (4×7000 + 2×1500)', (int) $o['total'] === 31000 && $o['statut'] === 'en_preparation' && (int) $o['customer_id'] === 1);
check('modification concurrente : statut attendu périmé => refusée, rien écrasé', $orders->update($oid, $res['data'], 'en_attente') === false && (int) $orders->find($oid)['total'] === 31000);
check('changement de statut seul : lignes et total intacts', $orders->updateStatus($oid, 'en_preparation', 'prete') === true && $orders->find($oid)['statut'] === 'prete' && (int) $orders->find($oid)['total'] === 31000 && count($orders->lines($oid)) === 2);
check('changement de statut seul : statut périmé refusé', $orders->updateStatus($oid, 'en_preparation', 'annulee') === false);
check('modification : nouvelles lignes, anciennes remplacées', count($orders->lines($oid)) === 2);
$res = $mk([$L('1', '1')], [], true, $kept, null);
check('modification : nouveau produit au prix actuel', $mk([$L('1', '1'), $L('2', '1')], [], true, [1 => 7000], null)['data']['lines'][1]['prix_unitaire'] === 1500);

$countOrders = fn () => (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$countLines  = fn () => (int) $db->query('SELECT COUNT(*) FROM order_lines')->fetchColumn();
[$o0, $l0] = [$countOrders(), $countLines()];
try {
    $orders->create(['customer_id' => null, 'statut' => 'en_attente', 'lines' => [
        ['product_id' => 1, 'quantite' => 1, 'prix_unitaire' => 7000],
        ['product_id' => 9999, 'quantite' => 1, 'prix_unitaire' => 1],   // clé étrangère invalide
    ]], 1);
    check('transaction : erreur attendue', false);
} catch (Throwable) {
    check('transaction : erreur attendue', true);
}
check('transaction : rien d\'enregistré après l\'échec (commande ni lignes)', $countOrders() === $o0 && $countLines() === $l0);
check('transaction : terminée proprement', !$db->inTransaction());

[$o0, $l0] = [$countOrders(), $countLines()];
check('modification d\'une commande inconnue : refusée sans rien écrire',
    $orders->update(99999, ['customer_id' => null, 'statut' => 'prete', 'lines' => [['product_id' => 1, 'quantite' => 1, 'prix_unitaire' => 1]]]) === false);
check('modification échouée : lignes existantes intactes', $countOrders() === $o0 && $countLines() === $l0 && !$db->inTransaction());

try {
    $orders->update($oid, ['customer_id' => null, 'statut' => 'prete', 'lines' => [
        ['product_id' => 1, 'quantite' => 1, 'prix_unitaire' => 7000],
        ['product_id' => 9999, 'quantite' => 1, 'prix_unitaire' => 1],
    ]], 'prete');
} catch (Throwable) {
}
check('modification interrompue : anciennes lignes et total conservés',
    count($orders->lines($oid)) === 2 && (int) $orders->find($oid)['total'] === 31000);
check('cohérence : aucune clé étrangère cassée', $db->query('PRAGMA foreign_key_check')->fetchAll() === []);

echo PHP_EOL . ($total - $failed) . "/$total vérifications réussies." . PHP_EOL;
@unlink($dbFile);
exit($failed === 0 ? 0 : 1);