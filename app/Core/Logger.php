<?php

namespace App\Core;

use Throwable;

final class Logger
{
    /** Journalise une erreur ; $ref (affichée à l'utilisateur) permet de la retrouver dans le journal. */
    public static function error(Throwable $e, ?string $ref = null): void
    {
        self::write('app.log', sprintf(
            "[%s]%s %s: %s in %s:%d\n%s\n\n",
            gmdate('c'), $ref !== null ? " ref=$ref" : '', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString()
        ));
    }

    /** Code court d'incident (6 caractères) à communiquer à l'administrateur. */
    public static function reference(): string
    {
        return strtoupper(bin2hex(random_bytes(3)));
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