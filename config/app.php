<?php

use App\Core\Env;

return [
    'name'  => Env::get('APP_NAME', 'Gargote'),
    'env'   => Env::get('APP_ENV', 'production'),
    'debug' => Env::get('APP_DEBUG', 'false') === 'true',
    'url'   => rtrim(Env::get('APP_URL', 'http://localhost:8000'), '/'),
    'display_timezone' => Env::get('APP_TIMEZONE', 'Indian/Antananarivo'),

    // Une commande ouverte (en attente, en préparation, prête) depuis plus de N heures est « en retard »
    'late_order_hours' => (int) Env::get('LATE_ORDER_HOURS', '24'),

    'session' => [
        'lifetime' => (int) Env::get('SESSION_LIFETIME', '120'), // minutes d'inactivité
    ],

    'security' => [
        'max_login_attempts' => (int) Env::get('MAX_LOGIN_ATTEMPTS', '5'),
        'lockout_minutes'    => (int) Env::get('LOCKOUT_MINUTES', '15'),
        'reset_token_ttl'    => (int) Env::get('RESET_TOKEN_TTL', '60'), // minutes
        'min_password_length' => 8,
    ],
];