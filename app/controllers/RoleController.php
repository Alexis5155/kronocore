<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\Security;
use Krono\Core\Session;
use Krono\Core\Logger;
use Krono\Models\RoleModel;
use Krono\Services\PermissionService;

/**
 * Gestion des rôles et permissions (RBAC)
 */
class RoleController extends BaseController
{
    private RoleModel $roleModel;
    private array $kcConfig;

    public function __construct()
    {
        parent::__construct();

        $kcFile = CONFIG_PATH . '/kronoconnect.php';
        $this->kcConfig = file_exists($kcFile) ? require $kcFile : [];

        if ($this->kcConfig['enabled'] ?? false) {
            $this->abort(403);
        }

        $this->requirePermission('roles.manage');

        $this->roleModel = new RoleModel();
    }

    // GET /admin/roles
    public function index(): void
    {
        PermissionService::syncDatabasePermissions();
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $result = $this->roleModel->paginateWithUserCount($page, 15);

        $this->render('admin/roles/index', [
            'pageTitle'  => 'Rôles & Permissions',
            'breadcrumb' => [
                ['label' => 'Administration'],
                ['label' => 'Rôles'],
            ],
            'result'  => $result,
            'filters' => ['page' => $page],
        ]);
    }

    // GET /admin/roles/create
    public function create(): void
    {
        PermissionService::syncDatabasePermissions();
        $groupedPermissions = $this->roleModel->getGroupedPermissions();

        $this->render('admin/roles/create', [
            'pageTitle'  => 'Nouveau Rôle',
            'breadcrumb' => [
                ['label' => 'Administration'],
                ['href'  => '/admin/roles', 'label' => 'Rôles'],
                ['label' => 'Nouveau'],
            ],
            'role'         => null,
            'groupedPerms' => $groupedPermissions,
            'rolePerms'    => [],
            'formAction'   => url('/admin/roles/create'),
        ]);
    }

    // POST /admin/roles/create
    public function store(): void
    {
        Security::verifyCsrf();

        $name        = Security::sanitize($_POST['name'] ?? '');
        $displayName = Security::sanitize($_POST['display_name'] ?? '');
        $description = Security::sanitize($_POST['description'] ?? '');
        $perms       = $_POST['permissions'] ?? [];

        if (empty($name) || empty($displayName)) {
            $this->redirect('/admin/roles/create', ['error' => 'Le nom et l\'identifiant sont obligatoires.']);
        }

        if ($this->roleModel->findBy(['name' => $name])) {
            $this->redirect('/admin/roles/create', ['error' => 'Ce nom technique (identifiant) est déjà utilisé.']);
        }

        $id = $this->roleModel->createRole([
            'name'         => $name,
            'display_name' => $displayName,
            'description'  => $description,
        ]);

        if (!empty($perms) && is_array($perms)) {
            $this->roleModel->syncPermissions((int)$id, $perms);
        }

        Logger::info('Admin : rôle créé', ['role_id' => $id, 'by' => Session::userId()]);
        $this->redirect("/admin/roles/edit/{$id}", ['success' => 'Rôle créé avec succès.']);
    }

    // GET /admin/roles/edit/{id}  — Vue tabulée (Infos + Utilisateurs + Permissions)
    public function edit(int|string $id): void
    {
        PermissionService::syncDatabasePermissions();
        $role = $this->roleModel->find($id);
        if (!$role) {
            $this->abort(404);
        }

        $groupedPermissions = $this->roleModel->getGroupedPermissions();
        $rolePerms          = $this->roleModel->getRolePermissions((int)$id);
        $assignedUsers      = $this->roleModel->getUsers((int)$id);
        $availableUsers     = $this->roleModel->getAvailableUsers((int)$id);

        $this->render('admin/roles/edit', [
            'pageTitle'      => 'Modifier le rôle : ' . e($role['display_name']),
            'breadcrumb'     => [
                ['label' => 'Administration'],
                ['href'  => '/admin/roles', 'label' => 'Rôles'],
                ['label' => $role['display_name']],
            ],
            'role'           => $role,
            'groupedPerms'   => $groupedPermissions,
            'rolePerms'      => $rolePerms,
            'assignedUsers'  => $assignedUsers,
            'availableUsers' => $availableUsers,
        ]);
    }

    // POST /admin/roles/edit/{id} — Mise à jour des infos générales
    public function update(int|string $id): void
    {
        Security::verifyCsrf();

        $role = $this->roleModel->find($id);
        if (!$role) {
            $this->abort(404);
        }

        $displayName = Security::sanitize($_POST['display_name'] ?? '');
        $description = Security::sanitize($_POST['description'] ?? '');

        if (empty($displayName)) {
            $this->redirect("/admin/roles/edit/{$id}", ['error' => 'Le nom du rôle est obligatoire.']);
        }

        $updateData = ['display_name' => $displayName, 'description' => $description];

        if (!(bool)$role['is_system'] && !empty($_POST['name'])) {
            $newName = Security::sanitize($_POST['name']);
            $existing = $this->roleModel->findBy(['name' => $newName]);
            if ($existing && $existing['id'] != $id) {
                $this->redirect("/admin/roles/edit/{$id}", ['error' => 'Ce nom technique (identifiant) est déjà utilisé.']);
            }
            $updateData['name'] = $newName;
        }

        $this->roleModel->update($id, $updateData);

        // Synchronisation des permissions (depuis le bouton Enregistrer global)
        $perms = $_POST['permissions'] ?? [];
        if (is_array($perms)) {
            $this->roleModel->syncPermissions((int)$id, $perms);
        }

        Logger::info('Admin : rôle modifié', ['role_id' => $id, 'by' => Session::userId()]);
        $this->redirect("/admin/roles/edit/{$id}", ['success' => 'Informations mises à jour.']);
    }

    // POST /admin/roles/{id}/permissions  (AJAX JSON, toggle unique)
    public function togglePermission(int|string $id): void
    {
        Security::verifyCsrf();

        $role = $this->roleModel->find($id);
        if (!$role) {
            $this->json(['error' => 'Rôle introuvable'], 404);
        }
        if ((int)$role['is_system'] === 1 && $role['name'] === 'super_admin') {
            $this->json(['error' => 'Le rôle Super-Administrateur possède toutes les permissions.'], 403);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $this->json(['error' => 'Invalid JSON'], 400);
        }
        $permName = (string)($input['perm_name'] ?? '');
        $granted  = (bool)($input['granted'] ?? false);

        if ($permName === '') {
            $this->json(['error' => 'perm_name manquant'], 400);
        }

        $ok = $this->roleModel->togglePermission((int)$id, $permName, $granted);
        if (!$ok) {
            $this->json(['error' => 'Permission introuvable'], 404);
        }

        Logger::info('Admin : permission rôle togglée', [
            'role_id' => $id, 'perm' => $permName, 'granted' => $granted, 'by' => Session::userId()
        ]);
        $this->json(['success' => true]);
    }

    // POST /admin/roles/{id}/users — Add/Remove utilisateur
    public function updateUsers(int|string $id): void
    {
        Security::verifyCsrf();

        $role = $this->roleModel->find($id);
        if (!$role) {
            $this->redirect('/admin/roles', ['error' => 'Rôle introuvable.']);
        }

        $action  = $_POST['action']  ?? '';
        $userIds = $_POST['user_ids'] ?? [];
        if (!is_array($userIds) && !empty($_POST['user_id'])) {
            $userIds = [(int)$_POST['user_id']];
        }

        if (empty($userIds)) {
            $this->redirect("/admin/roles/edit/{$id}", ['error' => 'Aucun utilisateur sélectionné.']);
        }

        if ($action === 'add') {
            foreach ($userIds as $uid) {
                $this->roleModel->attachUser((int)$id, (int)$uid);
            }
            $msg = count($userIds) > 1 ? 'Utilisateurs attachés au rôle.' : 'Utilisateur attaché au rôle.';
        } elseif ($action === 'remove') {
            $uid = (int)($userIds[0] ?? 0);
            if ($uid > 0) {
                $this->roleModel->detachUser((int)$id, $uid);
                $msg = 'Utilisateur détaché du rôle.';
            } else {
                $this->redirect("/admin/roles/edit/{$id}", ['error' => 'Utilisateur invalide.']);
            }
        } else {
            $this->redirect("/admin/roles/edit/{$id}", ['error' => 'Action inconnue.']);
        }

        Logger::info('Admin : rôle/utilisateur mis à jour', [
            'role_id' => $id, 'user_ids' => $userIds, 'action' => $action, 'by' => Session::userId()
        ]);
        $this->redirect("/admin/roles/edit/{$id}", ['success' => $msg]);
    }

    // POST /admin/roles/{id}/delete
    public function delete(int|string $id): void
    {
        Security::verifyCsrf();

        $role = $this->roleModel->find($id);
        if (!$role) {
            $this->redirect('/admin/roles', ['error' => 'Rôle introuvable.']);
        }

        if ((int)$role['is_system'] === 1) {
            $this->redirect('/admin/roles', ['error' => 'Impossible de supprimer un rôle système.']);
        }

        $usersCount = $this->roleModel->countUsers((int)$id);
        if ($usersCount > 0) {
            $this->redirect('/admin/roles', ['error' => 'Impossible de supprimer ce rôle car ' . $usersCount . ' utilisateur(s) l\'utilisent.']);
        }

        $this->roleModel->deleteRole((int)$id);

        Logger::warning('Admin : rôle supprimé', ['role_id' => $id, 'by' => Session::userId()]);
        $this->redirect('/admin/roles', ['success' => 'Rôle supprimé.']);
    }

}
