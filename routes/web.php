<?php

use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\GuestMiddleware;

Flight::route('GET /', [HomeController::class, 'index']);

// Visiteurs (non connectés)
Flight::group('', function () {
    Flight::route('GET /login',            [AuthController::class, 'showLogin']);
    Flight::route('POST /login',           [AuthController::class, 'login']);
    Flight::route('GET /register',         [AuthController::class, 'showRegister']);
    Flight::route('POST /register',        [AuthController::class, 'register']);
    Flight::route('GET /forgot-password',  [AuthController::class, 'showForgot']);
    Flight::route('POST /forgot-password', [AuthController::class, 'forgot']);
    Flight::route('GET /reset-password',   [AuthController::class, 'showReset']);
    Flight::route('POST /reset-password',  [AuthController::class, 'reset']);
}, [new GuestMiddleware()]);

// Utilisateurs connectés
Flight::group('', function () {
    Flight::route('GET /dashboard', [HomeController::class, 'dashboard']);
    Flight::route('POST /logout',   [AuthController::class, 'logout']);
}, [new AuthMiddleware()]);