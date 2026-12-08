<?php

namespace App\Controllers;

use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;
use App\Services\Validator;

final class AuthController extends Controller
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    // --- Connexion ---------------------------------------------------------

    public function showLogin(): void
    {
        View::render('auth/login', ['title' => 'Connexion']);
    }

    public function login(): void
    {
        $this->verifyCsrf('/login');
        $data = $this->post(['email', 'password']);

        $result = $this->auth->attempt($data['email'], $data['password'], $this->ip());

        if (!$result['ok']) {
            Session::flash('error', $result['error']);
            Session::set('old', ['email' => $data['email']]);
            Response::redirect('/login');
        }

        // Retour vers la page demandée avant la connexion (si elle existe)
        Response::redirect(safe_path(Session::pull('intended')));
    }

    // --- Inscription -------------------------------------------------------

    public function showRegister(): void
    {
        View::render('auth/register', ['title' => 'Inscription']);
    }

    public function register(): void
    {
        $this->verifyCsrf('/register');
        $data = $this->post(['nom', 'prenom', 'email', 'password', 'password_confirmation']);

        $errors = $this->auth->register($data);
        if ($errors) {
            $this->backWithErrors('/register', $errors, [
                'nom' => $data['nom'], 'prenom' => $data['prenom'], 'email' => $data['email'],
            ]);
        }

        Session::flash('success', 'Compte créé avec succès. Vous pouvez vous connecter.');
        Response::redirect('/login');
    }

    // --- Déconnexion -------------------------------------------------------

    public function logout(): void
    {
        $this->verifyCsrf('/accueil');
        $this->auth->logout();

        Session::start(); // nouvelle session propre pour le message
        Session::flash('success', 'Vous avez été déconnecté.');
        Response::redirect('/login');
    }

    // --- Mot de passe oublié ----------------------------------------------

    public function showForgot(): void
    {
        View::render('auth/forgot-password', ['title' => 'Mot de passe oublié']);
    }

    public function forgot(): void
    {
        $this->verifyCsrf('/forgot-password');
        $data = $this->post(['email']);

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->backWithErrors('/forgot-password', ['email' => 'Veuillez saisir une adresse email valide.'], $data);
        }

        $link = $this->auth->requestPasswordReset($data['email']);

        // Message identique que le compte existe ou non
        Session::flash('info', 'Si un compte correspond à cette adresse, un lien de réinitialisation a été envoyé.');

        // Commodité de test : lien affiché uniquement en environnement local
        if ($link !== null && config('app.env') === 'local') {
            Session::flash('dev', $link);
        }

        Response::redirect('/forgot-password');
    }

    // --- Réinitialisation --------------------------------------------------

    public function showReset(): void
    {
        $token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';

        View::render('auth/reset-password', [
            'title'      => 'Nouveau mot de passe',
            'token'      => $token,
            'tokenValid' => $this->auth->isResetTokenValid($token),
        ]);
    }

    public function reset(): void
    {
        $data  = $this->post(['token', 'password', 'password_confirmation']);
        $token = $data['token'];
        $back  = '/reset-password?token=' . urlencode($token);

        $this->verifyCsrf($back);

        if (!$this->auth->isResetTokenValid($token)) {
            Session::flash('error', 'Ce lien est invalide ou expiré. Veuillez refaire une demande.');
            Response::redirect('/forgot-password');
        }

        if ($msg = Validator::password($data['password'], $data['password_confirmation'])) {
            $this->backWithErrors($back, ['password' => $msg]);
        }

        if (!$this->auth->resetPassword($token, $data['password'])) {
            Session::flash('error', 'Ce lien est invalide ou expiré. Veuillez refaire une demande.');
            Response::redirect('/forgot-password');
        }

        Session::flash('success', 'Mot de passe modifié. Vous pouvez vous connecter.');
        Response::redirect('/login');
    }
}