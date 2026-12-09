<?php

use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\ProfileController;
use App\Middlewares\AuthMiddleware;

Flight::group('', function () {
    Flight::route('GET /accueil', [HomeController::class, 'accueil']);
    Flight::route('GET /profil',  [ProfileController::class, 'show']);
    Flight::route('GET /profil/modifier',       [ProfileController::class, 'edit']);
    Flight::route('POST /profil/modifier',      [ProfileController::class, 'update']);
    Flight::route('GET /profil/mot-de-passe',   [ProfileController::class, 'passwordForm']);
    Flight::route('POST /profil/mot-de-passe',  [ProfileController::class, 'changePassword']);
    Flight::route('GET /parametres',            [ProfileController::class, 'settings']);
    Flight::route('POST /parametres',           [ProfileController::class, 'saveSettings']);
    Flight::route('POST /logout', [AuthController::class, 'logout']);
}, [new AuthMiddleware()]);