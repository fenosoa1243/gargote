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
}