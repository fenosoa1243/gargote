<?php

use App\Controllers\ModuleController;
use App\Middlewares\PermissionMiddleware;

foreach (config('modules') as $key => $m) {
    $c = new ModuleController($key);
    $p = $m['path'];
    $guard = fn (string $action) => new PermissionMiddleware($m['permissions'][$action]);

    if (empty($m['custom_index'])) {
        $list = isset($m['list_controller']) ? [new $m['list_controller'](), 'index'] : [$c, 'index'];
        Flight::route("GET $p", $list)->addMiddleware($guard('index'));
    }
    Flight::route("GET $p/creer",                      [$c, 'create'])->addMiddleware($guard('create'));
    Flight::route("POST $p",                           [$c, 'store'])->addMiddleware($guard('store'));
    Flight::route("GET $p/@id:[0-9]+",                 [$c, 'show'])->addMiddleware($guard('show'));
    Flight::route("GET $p/@id:[0-9]+/modifier",        [$c, 'edit'])->addMiddleware($guard('edit'));
    Flight::route("POST $p/@id:[0-9]+/modifier",       [$c, 'update'])->addMiddleware($guard('update'));
    Flight::route("POST $p/@id:[0-9]+/supprimer",      [$c, 'destroy'])->addMiddleware($guard('destroy'));
}