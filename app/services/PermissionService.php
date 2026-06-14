<?php
declare(strict_types=1);

namespace Krono\Services;

use Krono\Core\Session;
use Krono\Models\RoleModel;
use Krono\Models\UserModel;

/**
 * Service de gestion des permissions KronoCore.
 *
 * Fonctionne en deux modes :
 *  - Mode KC  : les permissions sont dans $_SESSION['permissions'] (tableau fourni par KC au callback SSO).
 *  - Mode local : les permissions sont calculées depuis RoleModel::getRolePermissions() pour le role_id du user.
 *
 * Usage contrôleur :
 *   PermissionService::requireAccess('admin.access');
 *
 * Usage vue :
 *   <?php if (can('admin.access')): ?>
 */
class PermissionService
{
    /**
     * Cache statique des permissions locales du user courant.
     * Évite une requête SQL répétée sur chaque appel has() dans la même requête HTTP.
     * @var array<string>|null
     */
    private static ?array $localPermissionsCache = null;

    // ── Source de vérité ──────────────────────────────────────────────────

    /**
     * Retourne toutes les permissions déclarées dans ce projet (core + module actif).
     *
     * Charge app/config/permissions.php (permissions core), puis fusionne les
     * permissions exposées par le module applicatif dans son module.json
     * (clé "permissions") via ModuleLoader::permissions().
     * Le résultat est indexé par 'key' pour un accès O(1).
     *
     * @return array<string, array{key: string, label: string, description: string, module: string}>
     */
    public static function getAllPermissions(): array
    {
        $all = [];

        // 1. Permissions core
        $core = require CONFIG_PATH . '/permissions.php';
        ksort($core); // Tri des catégories core par ordre alphabétique

        $kcFile = CONFIG_PATH . '/kronoconnect.php';
        $kcConfig = file_exists($kcFile) ? require $kcFile : [];
        $isSso = $kcConfig['enabled'] ?? false;

        foreach ($core as $category => $perms) {
            foreach ($perms as $perm) {
                if ($isSso && !empty($perm['off_kronoconnect'])) {
                    continue;
                }
                $key = $perm['key'];
                $all[$key] = array_merge($perm, ['module' => $category]);
            }
        }

        // 2. Permissions du module applicatif actif
        if (\Krono\Core\ModuleLoader::isLoaded()) {
            $moduleData = \Krono\Core\ModuleLoader::get('permissions') ?? [];
            $moduleName = (string) (\Krono\Core\ModuleLoader::get('name') ?? 'Module');

            // Si c'est une liste plate
            if (array_keys($moduleData) === range(0, count($moduleData) - 1)) {
                foreach ($moduleData as $perm) {
                    if (empty($perm['key'])) continue;
                    $all[$perm['key']] = array_merge($perm, ['module' => $moduleName]);
                }
            } else {
                ksort($moduleData); // Tri des catégories du module par ordre alphabétique
                foreach ($moduleData as $category => $perms) {
                    if (!is_array($perms)) continue;
                    foreach ($perms as $perm) {
                        if (empty($perm['key'])) continue;
                        $all[$perm['key']] = array_merge($perm, ['module' => $category]);
                    }
                }
            }
        }

        return $all;
    }

    /**
     * Synchronise les permissions déclarées (core + module) avec la table 'permissions' en base de données.
     */
    public static function syncDatabasePermissions(): void
    {
        $declared = self::getAllPermissions();
        $db = \Krono\Core\Database::getInstance();
        $rawTable = 'permissions';
        $prefixedTable = $db->t($rawTable);

        // Récupère les colonnes existantes
        $cols = $db->fetchAll("DESCRIBE {$prefixedTable}");
        $hasDescription = false;
        $hasParentKey = false;
        foreach ($cols as $c) {
            if ($c['Field'] === 'description') $hasDescription = true;
            if ($c['Field'] === 'parent_key')  $hasParentKey = true;
        }

        // Récupère les permissions déjà en base
        $existingRows = $db->fetchAll("SELECT name FROM {$prefixedTable}");
        $existingNames = array_column($existingRows, 'name');

        foreach ($declared as $key => $data) {
            $payload = [
                'display_name' => $data['label'] ?? $data['display_name'] ?? $key,
                'module'       => $data['module'] ?? 'core'
            ];
            if ($hasDescription) {
                $payload['description'] = $data['description'] ?? '';
            }
            if ($hasParentKey) {
                $payload['parent_key'] = $data['requires'] ?? $data['parent_key'] ?? null;
            }

            if (in_array($key, $existingNames, true)) {
                $db->update($rawTable, $payload, ['name' => $key]);
            } else {
                $payload['name'] = $key;
                $db->insert($rawTable, $payload);
            }
        }
    }

    // ── Vérification de permission ─────────────────────────────────────────

    /**
     * Vérifie si l'utilisateur connecté possède la permission demandée.
     *
     * Mode KC  : lit $_SESSION['permissions'] (tableau fourni par KronoConnect).
     * Mode local : interroge RoleModel (avec cache statique pour éviter N requêtes SQL).
     *
     * Le rôle super_admin bypass toutes les vérifications.
     */
    public static function has(string $permKey): bool
    {
        $kcFile = CONFIG_PATH . '/kronoconnect.php';
        $kcConfig = file_exists($kcFile) ? require $kcFile : [];

        if ($kcConfig['enabled'] ?? false) {
            // ── Mode KC : permissions viennent de la session (fournies par KC au callback)
            $permissions = Session::userPermissions();
            return in_array($permKey, $permissions, true);
        }

        // ── Mode local : calcul via RoleModel avec cache statique ──────────
        // Session::user() ne retourne pas role_id → lookup BDD via userId() (une seule fois par requête)
        if (self::$localPermissionsCache === null) {
            $userId = Session::userId();

            if (!$userId) {
                self::$localPermissionsCache = [];
            } else {
                if (Session::hasRole('super_admin')) {
                    self::$localPermissionsCache = array_keys(self::getAllPermissions());
                } else {
                    $userModel = new UserModel();
                    $userRecord = $userModel->find($userId);
                    $roleId = (int) ($userRecord['role_id'] ?? 0);

                    if ($roleId === 0) {
                        self::$localPermissionsCache = [];
                    } else {
                        $roleModel = new RoleModel();
                        self::$localPermissionsCache = $roleModel->getRolePermissions($roleId);
                    }
                }
            }
        }

        return in_array($permKey, self::$localPermissionsCache, true);
    }

    /**
     * Exige une permission ; envoie une 403 si l'utilisateur ne l'a pas.
     * À appeler en début de méthode dans les contrôleurs sensibles.
     */
    public static function requireAccess(string $permKey): void
    {
        if (!self::has($permKey)) {
            http_response_code(403);
            \Krono\Core\View::render('errors/403', [
                'pageTitle' => 'Accès refusé',
                'message'   => 'Vous n\'avez pas la permission requise pour accéder à cette ressource.',
            ], 'auth');
            exit;
        }
    }

    /**
     * Alias public de has() — préféré dans les vues.
     *
     *   <?php if (can('users.edit')): ?>
     */
    public static function can(string $permKey): bool
    {
        return self::has($permKey);
    }

    /**
     * Réinitialise le cache statique des permissions locales.
     * À appeler si le rôle de l'utilisateur change en cours de requête (tests, edge cases).
     */
    public static function flushCache(): void
    {
        self::$localPermissionsCache = null;
    }
}
