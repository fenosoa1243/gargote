<?php

namespace App\Services;

final class Validator
{
    public static function registration(array $d): array
    {
        $errors = [];

        foreach (['nom' => 'Le nom', 'prenom' => 'Le prénom'] as $field => $label) {
            $v = $d[$field] ?? '';
            if ($v === '') {
                $errors[$field] = "$label est obligatoire.";
            } elseif (mb_strlen($v) > 100) {
                $errors[$field] = "$label est trop long (100 caractères maximum).";
            }
        }

        $email = $d['email'] ?? '';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors['email'] = 'Veuillez saisir une adresse email valide.';
        }

        if ($msg = self::password($d['password'] ?? '', $d['password_confirmation'] ?? '')) {
            $errors['password'] = $msg;
        }

        return $errors;
    }

    /** Retourne un message d'erreur ou null si le mot de passe est valide. */
    public static function password(string $password, string $confirmation): ?string
    {
        $min = (int) config('app.security.min_password_length', 8);

        if (strlen($password) < $min) {
            return "Le mot de passe doit contenir au moins $min caractères.";
        }
        if (strlen($password) > 72) { // limite de bcrypt
            return 'Le mot de passe est trop long (72 caractères maximum).';
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            return 'Le mot de passe doit contenir au moins une lettre et un chiffre.';
        }
        if ($password !== $confirmation) {
            return 'La confirmation ne correspond pas au mot de passe.';
        }
        return null;
    }
}