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
        $flash        = Session::pull('_flash', []);

        extract($data, EXTR_SKIP);

        if ($layout === 'layouts/app') {
            $user ??= Gate::user();   // toujours issu de la base, jamais de la requête
        }

        ob_start();
        require BASE_PATH . "/resources/views/$view.php";
        $content = ob_get_clean();

        require BASE_PATH . "/resources/views/$layout.php";
    }
}