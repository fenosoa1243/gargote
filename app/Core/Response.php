<?php

namespace App\Core;

final class Response
{
    public static function redirect(string $path): never
    {
        session_write_close();
        header('Location: ' . $path, true, 303);
        exit;
    }

    public static function forbidden(): never
    {
        http_response_code(403);
        View::render('errors/403', [
            'title'       => 'Accès interdit',
            'breadcrumbs' => [['label' => 'Accès interdit']],
        ], 'layouts/app');
        exit;
    }
}