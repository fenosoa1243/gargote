<?php

use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Middlewares\AuthMiddleware;

Flight::group('', function () {
    Flight::route('GET /accueil', [HomeController::class, 'accueil']);
    Flight::route('GET /profil',  [PageController::class, 'profil']);
    Flight::route('POST /logout', [AuthController::class, 'logout']);
}, [new AuthMiddleware()]);