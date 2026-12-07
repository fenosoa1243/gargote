<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use App\Core\Env;
use App\Repositories\UserRepository;

Env::load(BASE_PATH . '/.env');

if (config('app.env') !== 'local') {
    exit("Seed refusé : APP_ENV doit valoir 'local'." . PHP_EOL);
}

$password = 'Gargote2026!';
$users = new UserRepository();

$accounts = [
    ['nom' => 'Admin',   'prenom' => 'Gargote', 'email' => 'admin@gargote.local',   'role' => 'admin'],
    ['nom' => 'Manager', 'prenom' => 'Gargote', 'email' => 'gestionnaire@gargote.local', 'role' => 'gestionnaire'],
    ['nom' => 'Client',  'prenom' => 'Test',    'email' => 'user@gargote.local',    'role' => 'utilisateur'],
];

foreach ($accounts as $account) {
    if ($users->findByEmail($account['email'])) {
        echo "Existe déjà : {$account['email']}" . PHP_EOL;
        continue;
    }
    $users->create($account + ['password' => password_hash($password, PASSWORD_DEFAULT)]);
    echo "Créé : {$account['email']} ({$account['role']})" . PHP_EOL;
}

echo PHP_EOL . "Mot de passe de démonstration : $password (à ne jamais utiliser en production)" . PHP_EOL;