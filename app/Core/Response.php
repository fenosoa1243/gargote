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

    /** Fiche introuvable : vraie réponse 404, avec retour vers la liste. */
    public static function notFound(string $heading, string $message, string $listLabel, string $listUrl): never
    {
        http_response_code(404);
        View::render('errors/404', [
            'title'       => $heading,
            'heading'     => $heading,
            'message'     => $message,
            'backUrl'     => $listUrl,
            'backLabel'   => "← Retour : $listLabel",
            'breadcrumbs' => [['label' => $listLabel, 'url' => $listUrl], ['label' => 'Introuvable']],
        ], View::errorLayout());
        exit;
    }
}