<?php

declare(strict_types=1);

/**
 * Démonstration : active le suivi de stock sur les produits qui n'en ont pas encore.
 * Stocks variés (confortable, bas, rupture) pour voir les alertes du tableau de bord.
 * Usage : composer seed:stock      (sans effet sur les produits dont le stock est déjà suivi)
 */
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use App\Core\Database;
use App\Core\Env;

Env::load(BASE_PATH . '/.env');
$db = Database::connection();

$ids = $db->query('SELECT id FROM products WHERE deleted_at IS NULL AND stock IS NULL ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
if (!$ids) {
    echo "Tous les produits ont déjà un stock suivi.\n";
    exit(0);
}

$up = $db->prepare('UPDATE products SET stock = :s, seuil_alerte = 5 WHERE id = :id');
$n  = 0;
foreach ($ids as $i => $id) {
    // 1 produit sur 8 en rupture, 1 sur 6 en stock bas, les autres confortables
    $stock = match (true) {
        $i % 8 === 7 => 0,
        $i % 6 === 5 => random_int(1, 5),
        default      => random_int(20, 120),
    };
    $up->execute(['s' => $stock, 'id' => $id]);
    $n++;
}
echo "Stock activé sur $n produit(s).\n";
