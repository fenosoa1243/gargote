<?php

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Response;
use App\Core\Session;
use App\Core\FormGuard;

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

        /**
     * Début du traitement d'un formulaire : jeton CSRF, puis identifiant à usage unique.
     * Un formulaire déjà envoyé n'est jamais traité deux fois.
     */
    protected function begin(string $backTo, string $doneTo, array $keys): array
    {
        $this->verifyCsrf($backTo);

        if (!FormGuard::consume($_POST['_form'] ?? null)) {
            Session::flash('info', "Ce formulaire a déjà été envoyé : rien n'a été enregistré une seconde fois.");
            Response::redirect($doneTo);
        }

        return $this->post($keys);
    }

    /** Retour au formulaire avec les erreurs et les valeurs saisies. */
    protected function invalid(string $path, array $errors, array $old): never
    {
        Session::flash('error', 'Le formulaire contient des erreurs : corrigez les champs signalés.');
        $this->backWithErrors($path, $errors, $old);
    }

    /** Suppression logique d'une ressource (règles dans TrashService), puis retour liste ou fiche. */
    protected function destroyResource(string $type, int $id, string $showPath, string $listPath): never
    {
        $this->verifyCsrf($showPath);
        $r = (new \App\Services\TrashService())->delete($type, $id);
        Session::flash($r['ok'] ? 'success' : 'error', $r['message']);
        Response::redirect($r['ok'] ? $listPath : $showPath);
    }
}
