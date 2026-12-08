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
            'title'       => 'Utilisateurs',
            'list'        => $this->users->paginate($this->query()),
            'roles'       => User::ROLES,
            'breadcrumbs' => [['label' => 'Utilisateurs']],
        ], 'layouts/app');
    }

    /** Route protégée par la permission roles.manage (voir routes/admin.php). */
    public function updateRole(string $id): void
    {
        $back = $this->backUrl();   // on revient sur la liste avec ses filtres
        $this->verifyCsrf($back);

        $id   = (int) $id;
        $role = $_POST['role'] ?? '';

        if (!is_string($role) || !in_array($role, User::ROLES, true)) {
            Session::flash('error', 'Rôle invalide.');
            Response::redirect($back);
        }

        // Un admin ne peut pas modifier son propre rôle (il reste toujours un administrateur)
        if ($id === (int) Gate::user()['id']) {
            Session::flash('error', 'Vous ne pouvez pas modifier votre propre rôle.');
            Response::redirect($back);
        }

        $target = $this->users->findById($id);
        if ($target === null) {
            Session::flash('error', 'Utilisateur introuvable.');
            Response::redirect($back);
        }

        $this->users->updateRole($id, $role);

        Session::flash('success', sprintf(
            'Le rôle de %s %s est maintenant « %s ».',
            $target['prenom'], $target['nom'], Gate::LABELS[$role]
        ));
        Response::redirect($back);
    }

    private function backUrl(): string
    {
        $return = $_POST['return'] ?? '';
        if (is_string($return)
            && str_starts_with($return, '/admin/utilisateurs')
            && safe_path($return, '') !== '') {
            return $return;
        }
        return '/admin/utilisateurs';
    }
}