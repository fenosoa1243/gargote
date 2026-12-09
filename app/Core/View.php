<?php

namespace App\Core;

final class View
{
    public static array $old = [];
    public static array $errors = [];

    public static function render(string $view, array $data = [], string $layout = 'layouts/auth'): void
    {
        Session::start();
        self::$old    = Session::pull('old', []);
        self::$errors = Session::pull('errors', []);
        $flash        = array_map(fn ($m) => array_values((array) $m), Session::pull('_flash', []));   // type => liste de messages

        extract($data, EXTR_SKIP);

        if ($layout === 'layouts/app') {
            $user ??= Gate::user();   // toujours issu de la base, jamais de la requête
        }

        ob_start();
        require BASE_PATH . "/resources/views/$view.php";
        $content = ob_get_clean();

        require BASE_PATH . "/resources/views/$layout.php";
    }

        /** Les pages d'erreur gardent le menu pour un utilisateur connecté. */
    public static function errorLayout(): string
    {
        try {
            return Gate::user() ? 'layouts/app' : 'layouts/auth';
        } catch (\Throwable) {
            return 'layouts/auth'; // base inaccessible, par exemple
        }
    }
}