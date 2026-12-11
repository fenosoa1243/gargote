<?php

namespace App\Services;

use App\Core\Csrf;
use App\Core\I18n;
use App\Core\Logger;
use App\Core\Session;
use App\Repositories\LoginAttemptRepository;
use App\Repositories\UserRepository;
use PDOException;

/**
 * Règles du profil : jamais de rôle ni de statut modifiable ici, mot de passe actuel exigé
 * pour changer l'email ou le mot de passe, essais limités comme à la connexion.
 */
final class ProfileService
{
    public const PER_PAGE = [10, 25, 50, 100];

    private UserRepository $users;
    private LoginAttemptRepository $attempts;

    public function __construct(?UserRepository $users = null, ?LoginAttemptRepository $attempts = null)
    {
        $this->users    = $users ?? new UserRepository();
        $this->attempts = $attempts ?? new LoginAttemptRepository();
    }

    /** @return array<string,string> erreurs par champ (vide = enregistré) */
    public function updateProfile(array $user, array $in, string $ip): array
    {
        $nom    = FormValidator::line($in['nom'] ?? '');
        $prenom = FormValidator::line($in['prenom'] ?? '');
        $email  = strtolower(trim((string) ($in['email'] ?? '')));
        $errors = [];

        foreach (['nom' => [$nom, 'Le nom'], 'prenom' => [$prenom, 'Le prénom']] as $f => [$v, $label]) {
            if ($v === '') {
                $errors[$f] = "$label est obligatoire.";
            } elseif (mb_strlen($v) > 100) {
                $errors[$f] = "$label est trop long (100 caractères maximum).";
            }
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors['email'] = 'Veuillez saisir une adresse email valide.';
        }
        if ($errors) {
            return $errors;
        }

        $id           = (int) $user['id'];
        $emailChanged = $email !== strtolower((string) $user['email']);

        if ($emailChanged) {
            $other = $this->users->findByEmail($email);
            if ($other !== null && (int) $other['id'] !== $id) {
                return ['email' => 'Cette adresse email est déjà utilisée.'];
            }
            if ($err = $this->checkCurrentPassword($id, (string) ($in['current_password'] ?? ''), $ip)) {
                return ['current_password' => $err];
            }
        }

        try {
            $this->users->updateProfile($id, $nom, $prenom, $email);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {   // unicité (course critique)
                return ['email' => 'Cette adresse email est déjà utilisée.'];
            }
            throw $e;
        }

        if ($emailChanged) {
            $this->log($id, 'email modifié');
        }
        return [];
    }

    /** @return array<string,string> erreurs par champ (vide = mot de passe changé) */
    public function changePassword(array $user, array $in, string $ip): array
    {
        $id      = (int) $user['id'];
        $current = (string) ($in['current_password'] ?? '');
        $new     = (string) ($in['password'] ?? '');

        if ($err = $this->checkCurrentPassword($id, $current, $ip)) {
            return ['current_password' => $err];
        }
        if ($msg = Validator::password($new, (string) ($in['password_confirmation'] ?? ''))) {
            return ['password' => $msg];
        }
        if (hash_equals($current, $new)) {
            return ['password' => 'Le nouveau mot de passe doit être différent de l\'actuel.'];
        }

        $this->users->updatePassword($id, password_hash($new, PASSWORD_DEFAULT));
        Session::regenerate();   // nouvel identifiant de session après un changement sensible
        Csrf::reset();
        $this->log($id, 'mot de passe modifié');
        return [];
    }

    /**
     * Préférences : lignes par page, période du tableau de bord, langue, notifications.
     * @param bool $canDashboard le rôle a accès au tableau de bord (sinon la période n'est pas modifiable)
     * @param bool $canStock     le rôle gère le catalogue (sinon les alertes de stock ne le concernent pas)
     * @return array<string,string>
     */
    public function updateSettings(array $user, array $in, bool $canDashboard, bool $canStock = false): array
    {
        $errors  = [];
        $perRaw  = trim((string) ($in['pref_per_page'] ?? ''));
        $perPage = null;
        if ($perRaw !== '') {
            if (!in_array((int) $perRaw, self::PER_PAGE, true)) {
                $errors['pref_per_page'] = t('Choisissez une valeur proposée.');
            } else {
                $perPage = (int) $perRaw;
            }
        }

        // Période du tableau de bord : seulement pour qui y a accès, sinon la valeur actuelle est conservée
        $periode = $user['pref_periode'] ?? null;
        if ($canDashboard) {
            $pRaw    = trim((string) ($in['pref_periode'] ?? ''));
            $periode = null;
            if ($pRaw !== '') {
                if (!isset(DashboardService::PERIODS[$pRaw])) {
                    $errors['pref_periode'] = t('Choisissez une période proposée.');
                } else {
                    $periode = $pRaw;
                }
            }
        }

        // Langue : une des langues proposées (le français si le champ est absent)
        $lRaw   = trim((string) ($in['pref_langue'] ?? ''));
        $langue = null;
        if ($lRaw !== '') {
            if (!I18n::isSupported($lRaw)) {
                $errors['pref_langue'] = t('Choisissez une langue proposée.');
            } else {
                $langue = $lRaw;
            }
        }

        // Notifications : cases à cocher (une case décochée n'est pas envoyée)
        $notifCommandes = ($in['notif_commandes'] ?? '') === '1' ? 1 : 0;
        $notifStock     = $canStock ? (($in['notif_stock'] ?? '') === '1' ? 1 : 0) : (int) ($user['notif_stock'] ?? 1);

        if (!$errors) {
            $this->users->updatePreferences((int) $user['id'], $perPage, $periode, $langue, $notifCommandes, $notifStock);
            I18n::force($langue);   // la page suivante s'affiche déjà dans la nouvelle langue
        }
        return $errors;
    }

    /** Message d'erreur si le mot de passe actuel est faux ou si trop d'essais ont échoué. */
    private function checkCurrentPassword(int $id, string $password, string $ip): ?string
    {
        $key    = 'pwd:' . $id;
        $max    = (int) config('app.security.max_login_attempts', 5);
        $window = (int) config('app.security.lockout_minutes', 15);

        if ($this->attempts->countByEmailAndIp($key, $ip, $window) >= $max) {
            return "Trop de tentatives. Réessayez dans $window minutes.";
        }
        $row = $this->users->findById($id);
        if ($password === '' || $row === null || !password_verify($password, $row['password'])) {
            $this->attempts->record($key, $ip);
            return 'Le mot de passe actuel est incorrect.';
        }
        $this->attempts->clear($key, $ip);
        return null;
    }

    private function log(int $id, string $what): void
    {
        Logger::write('security.log', sprintf("[%s] user=%d %s\n", gmdate('c'), $id, $what));
    }
}
