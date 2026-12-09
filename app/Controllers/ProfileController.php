<?php

namespace App\Controllers;

use App\Core\Gate;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\UserRepository;
use App\Services\DashboardService;
use App\Services\ProfileService;

/** Espace personnel : profil, mot de passe, préférences. Chacun ne voit et ne modifie que son propre compte. */
final class ProfileController extends Controller
{
    public function show(): void
    {
        $user = Gate::user();
        View::render('profile/show', [
            'title'       => 'Mon profil',
            'stats'       => (new UserRepository())->orderStats((int) $user['id']),
            'breadcrumbs' => [['label' => 'Mon profil']],
        ], 'layouts/app');
    }

    public function edit(): void
    {
        $this->page('profile/edit', 'Modifier mon profil', [['label' => 'Mon profil', 'url' => '/profil'], ['label' => 'Modifier']]);
    }

    public function update(): void
    {
        $user = Gate::user();
        $in   = $this->begin('/profil/modifier', '/profil', ['nom', 'prenom', 'email', 'current_password']);
        $errors = (new ProfileService())->updateProfile($user, $in, $this->ip());
        if ($errors) {
            unset($in['current_password']);
            $this->invalid('/profil/modifier', $errors, $in);
        }
        Session::flash('success', 'Votre profil a été mis à jour.');
        Response::redirect('/profil');
    }

    public function passwordForm(): void
    {
        $this->page('profile/password', 'Changer mon mot de passe', [['label' => 'Mon profil', 'url' => '/profil'], ['label' => 'Mot de passe']]);
    }

    public function changePassword(): void
    {
        $user = Gate::user();
        $in   = $this->begin('/profil/mot-de-passe', '/profil', ['current_password', 'password', 'password_confirmation']);
        $errors = (new ProfileService())->changePassword($user, $in, $this->ip());
        if ($errors) {
            $this->invalid('/profil/mot-de-passe', $errors, []);   // les mots de passe ne sont jamais renvoyés
        }
        Session::flash('success', 'Votre mot de passe a été changé.');
        Response::redirect('/profil');
    }

    public function settings(): void
    {
        $this->page('profile/settings', 'Mes préférences', [['label' => 'Mon profil', 'url' => '/profil'], ['label' => 'Préférences']], [
            'periods' => DashboardService::PERIODS,
        ]);
    }

    public function saveSettings(): void
    {
        $user = Gate::user();
        $in   = $this->begin('/parametres', '/profil', ['pref_per_page', 'pref_periode']);
        $errors = (new ProfileService())->updateSettings($user, $in, Gate::can('dashboard.view'));
        if ($errors) {
            $this->invalid('/parametres', $errors, $in);
        }
        Session::flash('success', 'Vos préférences ont été enregistrées.');
        Response::redirect('/profil');
    }

    private function page(string $view, string $title, array $crumbs, array $extra = []): void
    {
        View::render($view, $extra + ['title' => $title, 'breadcrumbs' => $crumbs], 'layouts/app');
    }
}
