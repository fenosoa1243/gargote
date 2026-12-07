<?php

namespace App\Controllers;

use App\Core\Gate;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\User;
use App\Repositories\UserRepository;

final class AdminUserController extends Controller
{
    private UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    public function index(): void
    {
        View::render('admin/users', [
            'title' => 'Utilisateurs',
            'users' => $this->users->all(),
            'roles' => User::ROLES,
        ], 'layouts/app');
    }

    /** Route protégée par la permission roles.manage (voir routes/web.php). */
    public function updateRole(string $id): void
    {
        $this->verifyCsrf('/admin/users');

        $id   = (int) $id;
        $role = $_POST['role'] ?? '';

        if (!is_string($role) || !in_array($role, User::ROLES, true)) {
            Session::flash('error', 'Rôle invalide.');
            Response::redirect('/admin/users');
        }

        // Un admin ne peut pas modifier son propre rôle : cela garantit aussi
        // qu'il reste toujours au moins un administrateur.
        if ($id === (int) Gate::user()['id']) {
            Session::flash('error', 'Vous ne pouvez pas modifier votre propre rôle.');
            Response::redirect('/admin/users');
        }

        $target = $this->users->findById($id);
        if ($target === null) {
            Session::flash('error', 'Utilisateur introuvable.');
            Response::redirect('/admin/users');
        }

        $this->users->updateRole($id, $role);

        Session::flash('success', sprintf(
            'Le rôle de %s %s est maintenant « %s ».',
            $target['prenom'], $target['nom'], Gate::LABELS[$role]
        ));
        Response::redirect('/admin/users');
    }
}