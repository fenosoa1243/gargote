<?php

use App\Controllers\TrashController;
use App\Middlewares\PermissionMiddleware;

$guard = fn () => new PermissionMiddleware('trash.manage');

Flight::route('GET /corbeille', [TrashController::class, 'index'])->addMiddleware($guard());
Flight::route('POST /corbeille/@type:[a-z]+/@id:[0-9]+/restaurer', [TrashController::class, 'restore'])->addMiddleware($guard());
