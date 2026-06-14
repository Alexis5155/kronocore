<?php
declare(strict_types=1);

namespace Krono\Models;

/**
 * Gestion des rôles et permissions
 */
class RoleModel extends BaseModel
{
    protected string $table = 'roles';

    /**
     * Récupère tous les rôles avec le compte d'utilisateurs
     */
    public function getAllWithUserCount(): array
    {
        $usersTable = $this->db->t('users');
        $sql = "
            SELECT r.*, COUNT(u.id) as users_count
            FROM {$this->table} r
            LEFT JOIN {$usersTable} u ON u.role_id = r.id
            GROUP BY r.id
            ORDER BY r.id ASC
        ";
        return $this->db->fetchAll($sql);
    }

    /**
     * Liste paginée avec compteur utilisateurs
     */
    public function paginateWithUserCount(int $page = 1, int $limit = 15): array
    {
        $page   = max(1, $page);
        $offset = ($page - 1) * $limit;

        $total = (int) $this->query("SELECT COUNT(*) AS n FROM {$this->table}")->fetchColumn();

        $usersTable = $this->db->t('users');
        $sql = "
            SELECT r.*, COUNT(u.id) AS users_count
            FROM {$this->table} r
            LEFT JOIN {$usersTable} u ON u.role_id = r.id
            GROUP BY r.id
            ORDER BY r.id ASC
            LIMIT $limit OFFSET $offset
        ";

        return [
            'rows'       => $this->db->fetchAll($sql),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => max(1, (int) ceil($total / $limit)),
        ];
    }

    /**
     * Utilisateurs rattachés à un rôle (pour l'onglet Utilisateurs)
     */
    public function getUsers(int $roleId): array
    {
        $usersTable = $this->db->t('users');
        return $this->db->fetchAll(
            "SELECT id, nom, prenom, email, status FROM {$usersTable} WHERE role_id = ? ORDER BY nom ASC, prenom ASC",
            [$roleId]
        );
    }

    /**
     * Utilisateurs disponibles à attacher (n'ont pas déjà ce rôle)
     */
    public function getAvailableUsers(int $roleId): array
    {
        $usersTable = $this->db->t('users');
        return $this->db->fetchAll(
            "SELECT id, nom, prenom, email FROM {$usersTable} WHERE role_id <> ? ORDER BY nom ASC, prenom ASC",
            [$roleId]
        );
    }

    /**
     * Attache un utilisateur au rôle (remplace son role_id)
     */
    public function attachUser(int $roleId, int $userId): void
    {
        $usersTable = $this->db->t('users');
        $this->db->query("UPDATE {$usersTable} SET role_id = ? WHERE id = ?", [$roleId, $userId]);
    }

    /**
     * Détache un utilisateur du rôle (le réassigne au rôle par défaut "user")
     */
    public function detachUser(int $roleId, int $userId): void
    {
        $defaultId = (int) ($this->db->fetchOne("SELECT id FROM {$this->table} WHERE name = 'user' LIMIT 1")['id'] ?? 3);
        if ($defaultId === $roleId) return; // ne pas se détacher du rôle "user" vers lui-même
        $usersTable = $this->db->t('users');
        $this->db->query("UPDATE {$usersTable} SET role_id = ? WHERE id = ? AND role_id = ?", [$defaultId, $userId, $roleId]);
    }

    /**
     * Utilisateurs disponibles à attacher (n'ont pas déjà ce rôle)
     * Surcharge de la méthode précédente pour gérer le NOT NULL
     */
    public function getAvailableUsersSafe(int $roleId): array
    {
        $usersTable = $this->db->t('users');
        return $this->db->fetchAll(
            "SELECT id, nom, prenom, email FROM {$usersTable} WHERE role_id <> ? ORDER BY nom ASC, prenom ASC",
            [$roleId]
        );
    }

    /**
     * Active ou désactive une permission unique pour un rôle (utilisé en AJAX)
     */
    public function togglePermission(int $roleId, string $permName, bool $granted): bool
    {
        $permsTable = $this->db->t('permissions');
        $rolePermsTable = $this->db->t('role_permissions');

        $perm = $this->db->fetchOne("SELECT id FROM {$permsTable} WHERE name = ?", [$permName]);
        if (!$perm) return false;
        $pid = (int) $perm['id'];

        $this->db->query(
            "DELETE FROM {$rolePermsTable} WHERE role_id = ? AND permission_id = ?",
            [$roleId, $pid]
        );
        if ($granted) {
            $this->db->query(
                "INSERT INTO {$rolePermsTable} (role_id, permission_id) VALUES (?, ?)",
                [$roleId, $pid]
            );
        }
        return true;
    }

    /**
     * Récupère toutes les permissions groupées par module
     */
    public function getGroupedPermissions(): array
    {
        $permsTable = $this->db->t('permissions');
        // On récupère aussi la colonne parent_key si elle existe
        $sql = "SELECT * FROM {$permsTable} ORDER BY module ASC, id ASC";
        $permissions = $this->db->fetchAll($sql);
        
        $grouped = [];
        foreach ($permissions as $p) {
            $grouped[$p['module']][] = $p;
        }
        return $grouped;
    }

    /**
     * Récupère les permissions d'un rôle
     */
    public function getRolePermissions(int $roleId): array
    {
        $permsTable = $this->db->t('permissions');
        $rolePermsTable = $this->db->t('role_permissions');
        $sql = "
            SELECT p.name 
            FROM {$permsTable} p
            JOIN {$rolePermsTable} rp ON p.id = rp.permission_id
            WHERE rp.role_id = ?
        ";
        $result = $this->db->fetchAll($sql, [$roleId]);
        return array_column($result, 'name');
    }

    /**
     * Met à jour les permissions d'un rôle
     */
    public function syncPermissions(int $roleId, array $permissionNames): void
    {
        $permsTable = $this->db->t('permissions');
        $rolePermsTable = $this->db->t('role_permissions');

        // 1. Supprimer les anciennes
        $this->db->query("DELETE FROM {$rolePermsTable} WHERE role_id = ?", [$roleId]);

        if (empty($permissionNames)) return;

        // 2. Trouver les IDs des permissions fournies
        $placeholders = implode(',', array_fill(0, count($permissionNames), '?'));
        $sql = "SELECT id FROM {$permsTable} WHERE name IN ($placeholders)";
        $permIds = $this->db->fetchAll($sql, $permissionNames);

        // 3. Insérer les nouvelles liaisons
        if (!empty($permIds)) {
            $insertSql = "INSERT INTO {$rolePermsTable} (role_id, permission_id) VALUES ";
            $values = [];
            $params = [];
            foreach ($permIds as $p) {
                $values[] = "(?, ?)";
                $params[] = $roleId;
                $params[] = $p['id'];
            }
            $this->db->query($insertSql . implode(', ', $values), $params);
        }
    }

    /**
     * Crée un rôle
     */
    public function createRole(array $data): int
    {
        return (int) $this->create([
            'name'         => $data['name'],
            'display_name' => $data['display_name'],
            'description'  => $data['description'] ?? null,
            'is_system'    => 0,
        ]);
    }

    /**
     * Compte le nombre d'utilisateurs rattachés à un rôle
     */
    public function countUsers(int $roleId): int
    {
        $usersTable = $this->db->t('users');
        $sql = "SELECT COUNT(*) as n FROM {$usersTable} WHERE role_id = ?";
        return (int) $this->query($sql, [$roleId])->fetchColumn();
    }

    /**
     * Supprime un rôle (si non système)
     */
    public function deleteRole(int $id): bool
    {
        $role = $this->find($id);
        if (!$role || (int)$role['is_system'] === 1) {
            return false;
        }
        return $this->delete($id);
    }
}
