<?php

use App\Controllers\PageController;
use App\Middlewares\PermissionMiddleware;

Flight::route('GET /dashboard', [PageController::class, 'dashboard'])
    ->addMiddleware(new PermissionMiddleware('dashboard.view'));