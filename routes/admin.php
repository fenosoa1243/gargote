<?php

use App\Controllers\AdminUserController;
use App\Middlewares\PermissionMiddleware;

Flight::route('GET /admin/utilisateurs', [AdminUserController::class, 'index'])
    ->addMiddleware(new PermissionMiddleware('users.manage'));

Flight::route('POST /admin/utilisateurs/@id:[0-9]+/role', [AdminUserController::class, 'updateRole'])
    ->addMiddleware(new PermissionMiddleware('roles.manage'));