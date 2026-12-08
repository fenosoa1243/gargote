<?php

use App\Controllers\ModuleController;
use App\Middlewares\PermissionMiddleware;

foreach (config('modules') as $key => $m) {
    $c = new ModuleController($key);                                          // pages provisoires
    $r = isset($m['list_controller']) ? new $m['list_controller']() : $c;     // pages réelles
    $p = $m['path'];
    $guard = fn (string $action) => new PermissionMiddleware($m['permissions'][$action]);
    $real  = fn (string $method) => method_exists($r, $method) ? $r : $c;

    if (empty($m['custom_index'])) {
        Flight::route("GET $p", [$r, 'index'])->addMiddleware($guard('index'));
    }
    Flight::route("GET $p/creer",                 [$real('create'), 'create'])->addMiddleware($guard('create'));
    Flight::route("POST $p",                      [$real('store'),  'store'])->addMiddleware($guard('store'));
    Flight::route("GET $p/@id:[0-9]+",            [$r, 'show'])->addMiddleware($guard('show'));
    Flight::route("GET $p/@id:[0-9]+/modifier",   [$real('edit'),   'edit'])->addMiddleware($guard('edit'));
    Flight::route("POST $p/@id:[0-9]+/modifier",  [$real('update'), 'update'])->addMiddleware($guard('update'));
    Flight::route("POST $p/@id:[0-9]+/supprimer", [$real('destroy'), 'destroy'])->addMiddleware($guard('destroy'));
}