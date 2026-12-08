<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use App\Core\Database;
use App\Core\Env;

Env::load(BASE_PATH . '/.env');

if (config('app.env') !== 'local') {
    exit("Seed refusé : APP_ENV doit valoir 'local'." . PHP_EOL);
}

$db = Database::connection();

if (in_array('--reset', $argv, true)) {
    foreach (['order_lines', 'orders', 'products', 'categories', 'customers'] as $t) {
        $db->exec("DELETE FROM $t");
    }
    $db->exec("DELETE FROM sqlite_sequence WHERE name IN ('order_lines','orders','products','categories','customers')");
    echo "Données de démonstration effacées." . PHP_EOL;
}

if ((int) $db->query('SELECT COUNT(*) FROM customers')->fetchColumn() > 0) {
    exit("Des données existent déjà. Relancez avec --reset pour repartir de zéro." . PHP_EOL);
}

$userIds = $db->query("SELECT id FROM users WHERE statut = 'actif'")->fetchAll(PDO::FETCH_COLUMN);
if (!$userIds) {
    exit("Aucun utilisateur : lancez d'abord « composer seed »." . PHP_EOL);
}

mt_srand(2026); // données reproductibles

$catalogue = [
    'Plats traditionnels' => ['plat', [['Romazava', 7000], ['Ravitoto sy henakisoa', 9000], ['Henakisoa sy voanio', 9500], ['Tsaramaso', 6000], ['Vary amin\'anana', 5500]]],
    'Grillades'           => ['plat', [['Zebu grillé', 12000], ['Poulet grillé', 10000], ['Brochettes de zébu', 8000], ['Saucisses grillées', 6500]]],
    'Accompagnements'     => ['plat', [['Riz blanc', 1500], ['Mskaka (légumes sautés)', 3000], ['Salade de crudités', 2500], ['Frites', 3500]]],
    'Soupes'              => ['plat', [['Soupe chinoise', 5000], ['Bouillon de poulet', 4500], ['Soupe de légumes', 4000]]],
    'Desserts'            => ['plat', [['Mofo gasy', 1000], ['Banane flambée', 3500], ['Salade de fruits', 3000]]],
    'Boissons chaudes'    => ['boisson', [['Café', 1500], ['Thé', 1000], ['Ranon\'apango', 800]]],
    'Boissons fraîches'   => ['boisson', [['Jus de litchi', 2500], ['Coca-Cola', 2500], ['THB (bière)', 4000], ['Eau minérale', 1500], ['Jus de mangue', 2800]]],
];

$db->beginTransaction();

$insCat  = $db->prepare('INSERT INTO categories (nom, description) VALUES (:n, :d)');
$insProd = $db->prepare('INSERT INTO products (nom, category_id, type, prix, disponible, description) VALUES (:n, :c, :t, :p, :d, :desc)');
$products = [];
foreach ($catalogue as $catName => [$type, $items]) {
    $insCat->execute(['n' => $catName, 'd' => "Catégorie « $catName » de la gargote."]);
    $catId = (int) $db->lastInsertId();
    foreach ($items as [$nom, $prix]) {
        $insProd->execute(['n' => $nom, 'c' => $catId, 't' => $type, 'p' => $prix, 'd' => mt_rand(1, 10) > 1 ? 1 : 0,
                           'desc' => "$nom : préparé chaque jour dans la cuisine de la gargote."]);
        $products[] = ['id' => (int) $db->lastInsertId(), 'prix' => $prix];
    }
}

$noms     = ['Rakoto', 'Rasoa', 'Randria', 'Andrianina', 'Razafy', 'Rabe', 'Ravelo', 'Rajaona', 'Ramanana', 'Rasolofo'];
$prenoms  = ['Hery', 'Lanto', 'Voahangy', 'Tiana', 'Mamy', 'Fanja', 'Noro', 'Tahina', 'Aina', 'Faly', 'Soa', 'Toky'];
$quartiers = ['Analakely', 'Ambohijatovo', 'Isotry', 'Ankadifotsy', 'Behoririka', 'Andohalo', 'Ivandry', 'Ambatonakanga'];

$insCust = $db->prepare('INSERT INTO customers (nom, prenom, telephone, adresse, created_at) VALUES (:n, :p, :t, :a, :d)');
$customerIds = [];
for ($i = 0; $i < 150; $i++) {
    $insCust->execute([
        'n' => $noms[array_rand($noms)],
        'p' => $prenoms[array_rand($prenoms)],
        't' => sprintf('03%d %02d %03d %02d', mt_rand(2, 4), mt_rand(0, 99), mt_rand(0, 999), mt_rand(0, 99)),
        'a' => 'Lot ' . mt_rand(1, 200) . ' ' . $quartiers[array_rand($quartiers)],
        'd' => gmdate('Y-m-d H:i:s', time() - mt_rand(0, 400 * 86400)),
    ]);
    $customerIds[] = (int) $db->lastInsertId();
}

$statuts = ['terminee', 'terminee', 'terminee', 'terminee', 'terminee', 'terminee', 'prete', 'prete', 'en_preparation', 'en_attente', 'annulee'];
$insOrder = $db->prepare('INSERT INTO orders (customer_id, user_id, statut, total, created_at) VALUES (:c, :u, :s, :t, :d)');
$insLine  = $db->prepare('INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire) VALUES (:o, :p, :q, :pu)');

for ($i = 0; $i < 400; $i++) {
    $lines = [];
    $total = 0;
    foreach ((array) array_rand($products, mt_rand(1, 4)) as $k) {
        $qty = mt_rand(1, 3);
        $lines[] = [$products[$k]['id'], $qty, $products[$k]['prix']];
        $total += $qty * $products[$k]['prix'];
    }
    $insOrder->execute([
        'c' => mt_rand(1, 5) === 1 ? null : $customerIds[array_rand($customerIds)],
        'u' => $userIds[array_rand($userIds)],
        's' => $statuts[array_rand($statuts)],
        't' => $total,
        'd' => gmdate('Y-m-d H:i:s', time() - mt_rand(0, 120 * 86400)),
    ]);
    $orderId = (int) $db->lastInsertId();
    foreach ($lines as [$pid, $qty, $pu]) {
        $insLine->execute(['o' => $orderId, 'p' => $pid, 'q' => $qty, 'pu' => $pu]);
    }
}

$db->commit();
echo "Données de démonstration créées : 7 catégories, " . count($products) . " produits, 150 clients, 400 commandes." . PHP_EOL;