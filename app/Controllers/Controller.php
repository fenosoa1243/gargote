<?php

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Response;
use App\Core\Session;

abstract class Controller
{
    /** Lit des champs POST (trim sauf pour les mots de passe). */
    protected function post(array $keys): array
    {
        $data = [];
        foreach ($keys as $key) {
            $value = $_POST[$key] ?? '';
            $value = is_string($value) ? $value : '';
            $data[$key] = str_contains($key, 'password') ? $value : trim($value);
        }
        return $data;
    }

    protected function verifyCsrf(string $backTo): void
    {
        if (!Csrf::verify($_POST['_token'] ?? null)) {
            Session::flash('error', 'Votre session a expiré. Veuillez réessayer.');
            Response::redirect($backTo);
        }
    }

    protected function backWithErrors(string $path, array $errors, array $old = []): never
    {
        Session::set('errors', $errors);
        Session::set('old', $old);
        Response::redirect($path);
    }

    protected function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

        /** Paramètres d'URL sous forme de chaînes uniquement (les tableaux sont écartés). */
    protected function query(): array
    {
        return array_filter($_GET, 'is_string');
    }
}