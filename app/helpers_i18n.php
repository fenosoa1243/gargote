<?php

// Aides ajoutées pour la langue, les notifications et le stock (chargées par config/bootstrap.php).

use App\Core\Gate;
use App\Core\I18n;
use App\Repositories\NotificationRepository;

/** Texte de l'interface dans la langue de l'utilisateur ; {nom} est remplacé par $params['nom']. */
if (!function_exists('t')) {
    function t(string $text, array $params = []): string
    {
        return I18n::t($text, $params);
    }
}

/** Code de langue courant (fr, en) pour <html lang>. */
if (!function_exists('locale')) {
    function locale(): string
    {
        return I18n::locale();
    }
}

/** Nombre de notifications non lues de l'utilisateur connecté (calculé une fois par requête). */
if (!function_exists('unread_notifications')) {
    function unread_notifications(): int
    {
        static $count = null;
        if ($count === null) {
            $user  = Gate::user();
            $count = $user === null ? 0 : (new NotificationRepository())->unreadCount((int) $user['id']);
        }
        return $count;
    }
}

/** Filet de sécurité : certaines copies du projet n'ont pas cette aide (nom complet d'une personne). */
if (!function_exists('full_name')) {
    function full_name(?string $prenom, ?string $nom): string
    {
        return trim(($prenom ?? '') . ' ' . ($nom ?? ''));
    }
}
