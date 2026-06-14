<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\Security;
use Krono\Core\Session;
use Krono\Core\Logger;
use Krono\Core\Database;
use Krono\Models\AdminModel;
use Krono\Models\UserModel;

class AdminUserController extends BaseController
{
    private AdminModel $admin;
    private array $kcConfig;

    public function __construct()
    {
        parent::__construct();
        $this->admin = new AdminModel();
        $kcFile = CONFIG_PATH . '/kronoconnect.php';
        $this->kcConfig = file_exists($kcFile) ? require $kcFile : [];
    }

    // GET /admin/users
    public function users(): void
    {
        if ($this->kcConfig['enabled'] ?? false) {
            $this->abort(403);
        }

        if (!Session::hasPermission('users.view')) {
            $this->redirect('/admin', ['error' => 'Accès refusé.']);
        }

        $filters = [
            'search' => Security::sanitize($_GET['q']    ?? ''),
            'status' => Security::sanitize($_GET['status'] ?? ''),
            'role'   => Security::sanitize($_GET['role'] ?? ''), // role_id en string
        ];
        $page   = max(1, (int) ($_GET['page'] ?? 1));
        $result = $this->admin->listUsers($filters, $page);

        $roleModel = new \Krono\Models\RoleModel();
        $roles = $roleModel->all();

        $usersModel = new UserModel();
        // On liste les utilisateurs en attente de validation
        $pending = [];
        if (Session::hasPermission('users.approuve')) {
            $pending = $usersModel->where(['status' => 'attente_validation'], 'created_at', 'ASC');
        }

        $this->render('admin/users/index', [
            'pageTitle'  => 'Utilisateurs',
            'breadcrumb' => [['label' => 'Administration'], ['label' => 'Utilisateurs']],
            'result'     => $result,
            'filters'    => $filters,
            'roles'      => $roles,
            'pending'    => $pending,
        ]);
    }

    // GET /admin/users/create
    public function createUser(): void
    {
        if ($this->kcConfig['enabled'] ?? false) {
            $this->abort(403);
        }

        if (!Session::hasPermission('users.create')) {
            $this->redirect('/admin/users', ['error' => 'Accès refusé.']);
        }

        $roleModel = new \Krono\Models\RoleModel();
        $roles = $roleModel->all();

        $services = [];
        if (\Krono\Core\ModuleLoader::get('features')['services'] ?? false) {
            $services = $this->admin->listServices();
        }

        $this->render('admin/users/form', [
            'pageTitle'  => 'Nouvel utilisateur',
            'breadcrumb' => [
                ['label' => 'Administration'],
                ['href'  => '/admin/users', 'label' => 'Utilisateurs'],
                ['label' => 'Nouveau'],
            ],
            'user'       => null,
            'roles'      => $roles,
            'services'   => $services,
            'formAction' => url('/admin/users/create'),
        ]);
    }

    // POST /admin/users/create
    public function storeUser(): void
    {
        if ($this->kcConfig['enabled'] ?? false) {
            $this->abort(403);
        }

        Security::verifyCsrf();
        if (!Session::hasPermission('users.create')) {
            $this->redirect('/admin/users', ['error' => 'Accès refusé.']);
        }

        $data   = $this->extractUserForm();
        $errors = $this->validateUserForm($data, null);

        if ($errors) {
            $roleModel = new \Krono\Models\RoleModel();
            $roles = $roleModel->all();

            $services = [];
            if (\Krono\Core\ModuleLoader::get('features')['services'] ?? false) {
                $services = $this->admin->listServices();
            }

            $this->render('admin/users/form', [
                'pageTitle'  => 'Nouvel utilisateur',
                'breadcrumb' => [
                    ['label' => 'Administration'],
                    ['href'  => '/admin/users', 'label' => 'Utilisateurs'],
                    ['label' => 'Nouveau'],
                ],
                'user'       => null,
                'roles'      => $roles,
                'services'   => $services,
                'formAction' => url('/admin/users/create'),
                'errors'     => $errors,
                'old'        => $data,
            ]);
            return;
        }

        $data['password'] = Security::hashPassword($data['password']);

        $id = $this->admin->createUser($data);

        Logger::info('Admin : utilisateur créé', ['new_user_id' => $id, 'by' => Session::userId()]);
        $this->redirect('/admin/users', ['success' => 'Utilisateur créé avec succès.']);
    }

    // GET /admin/users/edit/{id}
    public function editUser(int|string $id): void
    {
        if ($this->kcConfig['enabled'] ?? false) {
            $this->abort(403);
        }

        if (!Session::hasPermission('users.edit')) {
            $this->redirect('/admin/users', ['error' => 'Accès refusé.']);
        }

        $user = $this->admin->findUserById($id);
        if (!$user) $this->abort(404);

        if ($user['role'] === 'super_admin' && !Session::hasRole('super_admin')) {
            $this->redirect('/admin/users', ['error' => 'Accès refusé : vous ne pouvez pas modifier un super_admin.']);
        }

        $roleModel = new \Krono\Models\RoleModel();
        $roles = $roleModel->all();

        $services = [];
        if (\Krono\Core\ModuleLoader::get('features')['services'] ?? false) {
            $services = $this->admin->listServices();
        }

        $this->render('admin/users/form', [
            'pageTitle'  => 'Modifier ' . e($user['prenom'] . ' ' . $user['nom']),
            'breadcrumb' => [
                ['label' => 'Administration'],
                ['href'  => '/admin/users', 'label' => 'Utilisateurs'],
                ['label' => 'Modifier'],
            ],
            'user'       => $user,
            'roles'      => $roles,
            'services'   => $services,
            'formAction' => url("/admin/users/edit/{$id}"),
        ]);
    }

    // POST /admin/users/edit/{id}
    public function updateUser(int|string $id): void
    {
        if ($this->kcConfig['enabled'] ?? false) {
            $this->abort(403);
        }

        Security::verifyCsrf();
        if (!Session::hasPermission('users.edit')) {
            $this->redirect('/admin/users', ['error' => 'Accès refusé.']);
        }

        $user = $this->admin->findUserById($id);
        if (!$user) $this->abort(404);

        if ($user['role'] === 'super_admin' && !Session::hasRole('super_admin')) {
            $this->redirect('/admin/users', ['error' => 'Accès refusé : vous ne pouvez pas modifier un super_admin.']);
        }

        $data   = $this->extractUserForm(editing: true);

        // Bloquer le rétrogradage du compte n°1
        if ((int)$id === 1 && $data['role_id'] !== $user['role_id']) {
            $data['role_id'] = $user['role_id'];
            Session::flash('error', 'Le rôle du compte fondateur (ID 1) ne peut pas être modifié.');
        }

        $errors = $this->validateUserForm($data, $id);

        if ($errors) {
            $roleModel = new \Krono\Models\RoleModel();
            $roles = $roleModel->all();

            $services = [];
            if (\Krono\Core\ModuleLoader::get('features')['services'] ?? false) {
                $services = $this->admin->listServices();
            }

            $this->render('admin/users/form', [
                'pageTitle'  => 'Modifier ' . e($user['prenom'] . ' ' . $user['nom']),
                'breadcrumb' => [
                    ['label' => 'Administration'],
                    ['href'  => '/admin/users', 'label' => 'Utilisateurs'],
                    ['label' => 'Modifier'],
                ],
                'user'       => $user,
                'roles'      => $roles,
                'services'   => $services,
                'formAction' => url("/admin/users/edit/{$id}"),
                'errors'     => $errors,
                'old'        => $data,
            ]);
            return;
        }

        // Hash seulement si un nouveau mot de passe est fourni
        if (!empty($data['password'])) {
            $data['password'] = Security::hashPassword($data['password']);
        } else {
            unset($data['password']);
        }

        $this->admin->updateUser($id, $data);
        Logger::info('Admin : utilisateur modifié', ['user_id' => $id, 'by' => Session::userId()]);
        $this->redirect('/admin/users', ['success' => 'Utilisateur mis à jour.']);
    }

    // POST /admin/users/{id}/toggle
    public function toggleUser(int|string $id): void
    {
        if ($this->kcConfig['enabled'] ?? false) {
            $this->abort(403);
        }

        Security::verifyCsrf();
        if (!Session::hasPermission('users.edit')) {
            $this->redirect('/admin/users', ['error' => 'Accès refusé.']);
        }

        $user = $this->admin->findUserById($id);
        if (!$user) {
            $this->redirect('/admin/users', ['error' => 'Utilisateur introuvable.']);
            return;
        }

        if ($user['role'] === 'super_admin' && !Session::hasRole('super_admin')) {
            $this->redirect('/admin/users', ['error' => 'Accès refusé : vous ne pouvez pas modifier un super_admin.']);
        }

        $result = $this->admin->toggleActif($id, Session::userId());

        if ($result === null) {
            $this->redirect('/admin/users', ['error' => 'Action impossible sur ce compte.']);
            return;
        }

        $msg = $result ? 'Compte activé.' : 'Compte désactivé.';
        Logger::info('Admin : toggle status', ['user_id' => $id, 'active' => $result, 'by' => Session::userId()]);
        $this->redirect('/admin/users', ['success' => $msg]);
    }

    // POST /admin/users/{id}/delete
    public function deleteUser(int|string $id): void
    {
        if ($this->kcConfig['enabled'] ?? false) {
            $this->abort(403);
        }

        Security::verifyCsrf();
        if (!Session::hasPermission('users.delete')) {
            $this->redirect('/admin/users', ['error' => 'Accès refusé.']);
        }

        if ((int)$id === 1) {
            $this->redirect('/admin/users', ['error' => 'Le compte fondateur (ID 1) ne peut pas être supprimé.']);
        }

        $user = $this->admin->findUserById($id);
        if (!$user) {
            $this->redirect('/admin/users', ['error' => 'Utilisateur introuvable.']);
            return;
        }

        if ($user['role'] === 'super_admin' && !Session::hasRole('super_admin')) {
            $this->redirect('/admin/users', ['error' => 'Accès refusé : vous ne pouvez pas supprimer un super_admin.']);
        }

        $ok = $this->admin->deleteUser($id, Session::userId());

        if (!$ok) {
            $this->redirect('/admin/users', ['error' => 'Impossible de supprimer ce compte.']);
            return;
        }

        Logger::warning('Admin : utilisateur supprimé', ['user_id' => $id, 'by' => Session::userId()]);
        $this->redirect('/admin/users', ['success' => 'Utilisateur supprimé.']);
    }

    // POST /admin/users/{id}/approve
    public function approveUser(int|string $id): void
    {
        if ($this->kcConfig['enabled'] ?? false) {
            $this->abort(403);
        }

        Security::verifyCsrf();
        if (!Session::hasPermission('users.approuve')) {
            $this->redirect('/admin', ['error' => 'Accès refusé.']);
        }

        $this->admin->updateUser($id, ['status' => 'actif']);
        Logger::info('Inscription approuvée', ['user_id' => $id, 'by' => Session::userId()]);
        $this->redirect('/admin/users', ['success' => 'Le compte a été approuvé et activé.']);
    }

    // POST /admin/users/{id}/reject
    public function rejectUser(int|string $id): void
    {
        if ($this->kcConfig['enabled'] ?? false) {
            $this->abort(403);
        }

        Security::verifyCsrf();
        if (!Session::hasPermission('users.approuve')) {
            $this->redirect('/admin', ['error' => 'Accès refusé.']);
        }

        $this->admin->deleteUser($id, Session::userId());
        Logger::info('Inscription rejetée (supprimée)', ['user_id' => $id, 'by' => Session::userId()]);
        $this->redirect('/admin/users', ['success' => 'L\'inscription a été rejetée et le compte supprimé.']);
    }

    // GET /admin/users/search (AJAX JSON)
    public function searchUsers(): void
    {
        if ($this->kcConfig['enabled'] ?? false) {
            $this->json(['error' => 'Not available in SSO mode'], 403);
        }

        if (!Session::hasPermission('users.view')) {
            $this->json(['error' => 'Forbidden'], 403);
        }

        $query = Security::sanitize($_GET['q'] ?? '');
        if (mb_strlen($query) < 2) {
            $this->json([]);
        }

        // On utilise listUsers avec seulement le filtre search
        $result = $this->admin->listUsers(['search' => $query], 1, 15);
        
        // On ne retourne que les champs nécessaires pour le front
        $formatted = array_map(function($u) {
            return [
                'id'     => (int)$u['id'],
                'nom'    => $u['nom'],
                'prenom' => $u['prenom'],
                'email'  => $u['email']
            ];
        }, $result['rows']);

        $this->json($formatted);
    }

    private function extractUserForm(bool $editing = false): array
    {
        return [
            'nom'        => Security::sanitize($_POST['nom']    ?? ''),
            'prenom'     => Security::sanitize($_POST['prenom'] ?? ''),
            'email'      => Security::sanitizeEmail($_POST['email'] ?? ''),
            'role_id'    => (int) ($_POST['role_id'] ?? 3),
            'status'     => Security::sanitize($_POST['status'] ?? 'actif'),
            'service_id' => !empty($_POST['service_id']) ? (int)$_POST['service_id'] : null,
            'password'   => $_POST['password'] ?? '',
        ];
    }

    private function validateUserForm(array $data, int|string|null $editingId): array
    {
        $errors = [];
        $users  = new UserModel();

        if (!$data['prenom']) $errors[] = 'Le prénom est obligatoire.';
        if (!$data['nom'])    $errors[] = 'Le nom est obligatoire.';
        if (!$data['email'])  $errors[] = 'L\'adresse e-mail est invalide.';

        if ($data['email']) {
            $existing = $users->findByEmail($data['email']);
            if ($existing && (int) $existing['id'] !== (int) $editingId) {
                $errors[] = 'Cette adresse e-mail est déjà utilisée.';
            }
        }

        if ($editingId === null && strlen($data['password']) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($editingId !== null && !empty($data['password']) && strlen($data['password']) < 8) {
            $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }

        $roleModel = new \Krono\Models\RoleModel();
        if (!$roleModel->find($data['role_id'])) {
            $errors[] = 'Rôle invalide.';
        }

        return $errors;
    }
}
