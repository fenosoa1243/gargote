<?php

declare(strict_types=1);

use App\Core\Env;
use App\Core\Logger;
use App\Core\Session;
use App\Core\View;

Env::load(BASE_PATH . '/.env');
require_once BASE_PATH . '/app/helpers_i18n.php';

date_default_timezone_set('UTC'); // toutes les dates sont stockées en UTC

// Gestion des erreurs PHP
$debug = config('app.debug');
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
error_reporting(E_ALL);

// En-têtes de sécurité
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");

Session::start();

// Page 404
Flight::map('notFound', function (): void {
    Flight::response()->status(404);
    http_response_code(404);
    View::render('errors/404', [
        'title'       => 'Page introuvable',
        'breadcrumbs' => [['label' => 'Page introuvable']],
    ], View::errorLayout());
});

// Erreur 500 : on journalise, on n'affiche jamais les détails en production
Flight::map('error', function (Throwable $e): void {
    $ref = Logger::reference();
    Logger::error($e, $ref);
    Flight::response()->status(500);
    http_response_code(500);
    View::render('errors/500', [
        'title'       => 'Erreur serveur',
        'breadcrumbs' => [['label' => 'Erreur serveur']],
        'details'     => config('app.debug') ? $e->getMessage() : null,
        'reference'   => $ref,
    ], View::errorLayout());
});