<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use App\Core\Database;
use App\Core\Env;

Env::load(BASE_PATH . '/.env');

$pdo = Database::connection();
$pdo->exec(file_get_contents(BASE_PATH . '/database/schema.sql'));

echo "Migration terminée : " . config('database.path') . PHP_EOL;