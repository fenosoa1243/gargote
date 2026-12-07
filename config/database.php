<?php

use App\Core\Env;

$path = Env::get('DB_PATH', 'database/gargote.sqlite');

// Chemin relatif => relatif à la racine du projet
if (!preg_match('#^([a-zA-Z]:)?[\\\\/]#', $path)) {
    $path = BASE_PATH . '/' . $path;
}

return [
    'path' => $path,
];