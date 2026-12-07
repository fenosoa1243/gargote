<?php

namespace App\Services;

use App\Core\Logger;

/**
 * Pour l'instant, les emails sont écrits dans storage/logs/mail.log.
 * Un vrai envoi SMTP pourra être branché ici plus tard.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $body): void
    {
        Logger::write('mail.log', sprintf(
            "[%s] À : %s | Sujet : %s\n%s\n\n", gmdate('c'), $to, $subject, $body
        ));
    }
}