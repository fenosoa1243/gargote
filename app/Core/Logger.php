<?php

namespace App\Core;

use Throwable;

final class Logger
{
    public static function error(Throwable $e): void
    {
        self::write('app.log', sprintf(
            "[%s] %s: %s in %s:%d\n%s\n\n",
            gmdate('c'), get_class($e), $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString()
        ));
    }

    public static function write(string $file, string $content): void
    {
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents("$dir/$file", $content, FILE_APPEND | LOCK_EX);
    }
}