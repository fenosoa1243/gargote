<?php

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');

        session_name('GARGOTE_SESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        // Expiration après inactivité
        $ttl  = (int) Config::get('app.session.lifetime', 120) * 60;
        $last = $_SESSION['_last_activity'] ?? null;
        if ($last !== null && (time() - $last) > $ttl) {
            $wasLoggedIn = !empty($_SESSION['user_id']);
            $_SESSION = [];
            session_regenerate_id(true);
            if ($wasLoggedIn) {   // on explique pourquoi l'utilisateur est renvoyé vers la connexion
                $_SESSION['_flash']['info'] = ['Votre session a expiré après une période d\'inactivité. Veuillez vous reconnecter.'];
            }
        }
        $_SESSION['_last_activity'] = time();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function pull(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION[$key] ?? $default;
        unset($_SESSION[$key]);
        return $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * $type : success | error | warning | info | dev.
     * Plusieurs messages peuvent coexister (un même message n'est pas répété).
     */
    public static function flash(string $type, string $message): void
    {
        self::start();
        $list = $_SESSION['_flash'][$type] ?? [];
        $list = is_array($list) ? $list : [$list];
        if (!in_array($message, $list, true)) {
            $list[] = $message;
        }
        $_SESSION['_flash'][$type] = $list;
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $p['path'],
                'domain'   => $p['domain'],
                'secure'   => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'] ?? 'Lax',
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}