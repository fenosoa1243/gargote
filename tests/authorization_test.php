<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use App\Core\Gate;

// permission => rôles attendus (la matrice du cahier des charges, écrite à part)
$expected = [
    'auth.login'        => ['visiteur', 'utilisateur', 'gestionnaire', 'admin'],
    'orders.view'       => ['utilisateur', 'gestionnaire', 'admin'],
    'orders.create'     => ['utilisateur', 'gestionnaire', 'admin'],
    'orders.update'     => ['gestionnaire', 'admin'],
    'orders.delete'     => ['gestionnaire', 'admin'],
    'customers.manage'  => ['utilisateur', 'gestionnaire', 'admin'],
    'products.manage'   => ['gestionnaire', 'admin'],
    'categories.manage' => ['gestionnaire', 'admin'],
    'dashboard.view'    => ['gestionnaire', 'admin'],
    'users.manage'      => ['admin'],
    'roles.manage'      => ['admin'],
];

$roles  = ['visiteur', 'utilisateur', 'gestionnaire', 'admin'];
$failed = 0;
$total  = 0;

foreach ($expected as $permission => $allowed) {
    foreach ($roles as $role) {
        $total++;
        $want = in_array($role, $allowed, true);
        $got  = Gate::roleCan($role, $permission);
        if ($want !== $got) {
            $failed++;
            echo "ÉCHEC  $role / $permission : attendu " . ($want ? 'oui' : 'non') . PHP_EOL;
        }
    }
}

// Cas limites : tout ce qui est inconnu doit être refusé
$edge = [
    ['admin', 'permission.inexistante'],
    ['superadmin', 'orders.view'],
    ['', 'orders.view'],
    ["admin' OR 1=1", 'users.manage'],
];
foreach ($edge as [$role, $permission]) {
    $total++;
    if (Gate::roleCan($role, $permission)) {
        $failed++;
        echo "ÉCHEC  « $role » / $permission devrait être refusé" . PHP_EOL;
    }
}

echo PHP_EOL . ($total - $failed) . "/$total vérifications réussies." . PHP_EOL;
exit($failed === 0 ? 0 : 1);