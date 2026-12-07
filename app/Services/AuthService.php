<?php

namespace App\Services;

use App\Core\Csrf;
use App\Core\Session;
use App\Repositories\LoginAttemptRepository;
use App\Repositories\PasswordResetRepository;
use App\Repositories\UserRepository;
use PDOException;

final class AuthService
{
    // Hash factice : permet de faire le même travail même si l'email n'existe pas
    private const DUMMY_HASH = '$2y$10$abcdefghijklmnopqrstuuYhB1d8Z3v0FQJQ1p5tU6kZ0bQ1x3y6W';

    private UserRepository $users;
    private LoginAttemptRepository $attempts;
    private PasswordResetRepository $resets;

    // Cache de la requête : évite de relire la base à chaque contrôle d'accès
    private static bool $resolved = false;
    private static ?array $current = null;

    public function __construct()
    {
        $this->users    = new UserRepository();
        $this->attempts = new LoginAttemptRepository();
        $this->resets   = new PasswordResetRepository();
    }

    /** @return array<string,string> erreurs par champ (vide si succès) */
    public function register(array $data): array
    {
        $errors = Validator::registration($data);
        if ($errors) {
            return $errors;
        }

        $email = strtolower($data['email']);
        if ($this->users->findByEmail($email)) {
            return ['email' => 'Cette adresse email est déjà utilisée.'];
        }

        try {
            $this->users->create([
                'nom'      => $data['nom'],
                'prenom'   => $data['prenom'],
                'email'    => $email,
                'password' => password_hash($data['password'], PASSWORD_DEFAULT),
                'role'     => 'utilisateur', // jamais choisi par le visiteur
                'statut'   => 'actif',
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { // violation d'unicité (course critique)
                return ['email' => 'Cette adresse email est déjà utilisée.'];
            }
            throw $e;
        }

        return [];
    }

    /** @return array{ok:bool,error:?string} */
    public function attempt(string $email, string $password, string $ip): array
    {
        $email  = strtolower(trim($email));
        $max    = (int) config('app.security.max_login_attempts', 5);
        $window = (int) config('app.security.lockout_minutes', 15);

        if ($this->attempts->countByEmailAndIp($email, $ip, $window) >= $max
            || $this->attempts->countByIp($ip, $window) >= $max * 4) {
            return ['ok' => false, 'error' => "Trop de tentatives. Réessayez dans $window minutes."];
        }

        $user  = $this->users->findByEmail($email);
        $valid = password_verify($password, $user['password'] ?? self::DUMMY_HASH) && $user !== null;

        if (!$valid) {
            $this->attempts->record($email, $ip);
            return ['ok' => false, 'error' => 'Email ou mot de passe incorrect.'];
        }

        if ($user['statut'] !== 'actif') {
            return ['ok' => false, 'error' => "Votre compte n'est pas actif. Contactez l'administrateur."];
        }

        $this->attempts->clear($email, $ip);

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $this->users->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        $this->login((int) $user['id']);
        return ['ok' => true, 'error' => null];
    }

    private function login(int $userId): void
    {
        Session::regenerate();   // contre la fixation de session
        Csrf::reset();
        Session::set('user_id', $userId);
        self::$resolved = false; // le cache sera recalculé
    }

    public function logout(): void
    {
        Session::destroy();
        self::$resolved = false;
        self::$current  = null;
    }

    /** Utilisateur connecté, relu en base (rôle et statut vérifiés à chaque requête). */
    public function currentUser(): ?array
    {
        if (self::$resolved) {
            return self::$current;
        }

        $id = Session::get('user_id');
        if (!$id) {
            self::$resolved = true;
            return self::$current = null;
        }

        $user = $this->users->findById((int) $id);
        if ($user === null || $user['statut'] !== 'actif') {
            $this->logout();
            self::$resolved = true;
            return self::$current = null;
        }

        unset($user['password']);
        self::$resolved = true;
        return self::$current = $user;
    }

    /**
     * Demande de réinitialisation. Ne révèle jamais si l'email existe.
     * @return ?string lien de réinitialisation (uniquement utilisé en mode local)
     */
    public function requestPasswordReset(string $email): ?string
    {
        $user = $this->users->findByEmail(strtolower(trim($email)));
        if ($user === null || $user['statut'] !== 'actif') {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $ttl   = (int) config('app.security.reset_token_ttl', 60);

        $this->resets->create(
            (int) $user['id'],
            hash('sha256', $token),            // seul le hash est stocké
            gmdate('Y-m-d H:i:s', time() + $ttl * 60)
        );

        $link = config('app.url') . '/reset-password?token=' . $token;

        Mailer::send(
            $user['email'],
            'Réinitialisation de votre mot de passe Gargote',
            "Bonjour {$user['prenom']},\n\nCliquez sur ce lien (valable $ttl minutes) :\n$link\n\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message."
        );

        return $link;
    }

    public function isResetTokenValid(string $token): bool
    {
        if ($token === '') {
            return false;
        }
        $row = $this->resets->findValid(hash('sha256', $token));
        return $row !== null && $row['statut'] === 'actif';
    }

    public function resetPassword(string $token, string $newPassword): bool
    {
        $row = $this->resets->findValid(hash('sha256', $token));
        if ($row === null || $row['statut'] !== 'actif') {
            return false;
        }

        $this->users->updatePassword((int) $row['user_id'], password_hash($newPassword, PASSWORD_DEFAULT));
        $this->resets->deleteForUser((int) $row['user_id']);   // jeton à usage unique
        $this->attempts->clearEmail($row['email']);
        return true;
    }
}