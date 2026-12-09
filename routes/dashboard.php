<?php

use App\Controllers\DashboardController;
use App\Middlewares\PermissionMiddleware;

Flight::route('GET /dashboard', [DashboardController::class, 'index'])
    ->addMiddleware(new PermissionMiddleware('dashboard.view'));