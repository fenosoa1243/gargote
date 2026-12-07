<?php

use App\Controllers\AdminUserController;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\GuestMiddleware;
use App\Middlewares\PermissionMiddleware;

Flight::route('GET /', [HomeController::class, 'index']);

// --- Visiteurs (non connectés) ---------------------------------------------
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

// --- Tout compte connecté ---------------------------------------------------
Flight::group('', function () {
    Flight::route('GET /accueil',   [HomeController::class, 'accueil']);
    Flight::route('POST /logout',   [AuthController::class, 'logout']);
}, [new AuthMiddleware()]);

// --- Routes protégées par permission ---------------------------------------
// Chaque route déclare la permission exigée : la matrice reste dans config/permissions.php.
// Un visiteur est renvoyé vers /login, un utilisateur non autorisé reçoit une 403.
Flight::route('GET /orders',        [PageController::class, 'orders'])
    ->addMiddleware(new PermissionMiddleware('orders.view'));

Flight::route('GET /orders/create', [PageController::class, 'orderCreate'])
    ->addMiddleware(new PermissionMiddleware('orders.create'));

Flight::route('GET /customers',     [PageController::class, 'customers'])
    ->addMiddleware(new PermissionMiddleware('customers.manage'));

Flight::route('GET /products',      [PageController::class, 'products'])
    ->addMiddleware(new PermissionMiddleware('products.manage'));

Flight::route('GET /categories',    [PageController::class, 'categories'])
    ->addMiddleware(new PermissionMiddleware('categories.manage'));

Flight::route('GET /dashboard',     [PageController::class, 'dashboard'])
    ->addMiddleware(new PermissionMiddleware('dashboard.view'));

// --- Administration ---------------------------------------------------------
Flight::route('GET /admin/users', [AdminUserController::class, 'index'])
    ->addMiddleware(new PermissionMiddleware('users.manage'));

Flight::route('POST /admin/users/@id:[0-9]+/role', [AdminUserController::class, 'updateRole'])
    ->addMiddleware(new PermissionMiddleware('roles.manage'));