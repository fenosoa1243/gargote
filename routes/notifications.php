<?php

use App\Controllers\NotificationController;
use App\Middlewares\PermissionMiddleware;

$guard = fn () => new PermissionMiddleware('notifications.view');

Flight::route('GET /notifications', [NotificationController::class, 'index'])->addMiddleware($guard());
Flight::route('POST /notifications/tout-lire', [NotificationController::class, 'readAll'])->addMiddleware($guard());
Flight::route('POST /notifications/@id:[0-9]+/lire', [NotificationController::class, 'read'])->addMiddleware($guard());
