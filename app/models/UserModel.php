<?php
declare(strict_types=1);

namespace Krono\Models;

class UserModel extends BaseModel
{
    protected string $table      = 'users';
    protected string $primaryKey = 'id';
    protected array  $fillable   = [
        'nom', 'prenom', 'email', 'password',
        'role_id', 'theme', 'status', 'remember_token', 'reset_token',
        'reset_token_expires_at', 'last_login_at', 'verification_token',
        'force_logout',
    ];

    // ── Méthodes spécifiques ──────────────────────────────────────────────

    private function getFullUserRecord(string $where, array $params): array|false
    {
        $rolesTable = $this->db->t('roles');
        $sql = "
            SELECT u.*, r.name as role, r.display_name as role_display
            FROM `{$this->table}` u
            LEFT JOIN `{$rolesTable}` r ON u.role_id = r.id
            WHERE {$where}
            LIMIT 1
        ";
        $user = $this->query($sql, $params)->fetch();

        if ($user) {
            // Charger les permissions
            $permsTable = $this->db->t('permissions');
            $rolePermsTable = $this->db->t('role_permissions');
            $sqlPerms = "
                SELECT p.name 
                FROM {$permsTable} p
                JOIN {$rolePermsTable} rp ON p.id = rp.permission_id
                WHERE rp.role_id = ?
            ";
            $perms = $this->query($sqlPerms, [$user['role_id']])->fetchAll(\PDO::FETCH_COLUMN);
            $user['permissions'] = $perms;
        }

        return $user;
    }

    public function find(int|string $id): array|false
    {
        return $this->getFullUserRecord("u.id = :id", ['id' => (int)$id]);
    }

    public function findByEmail(string $email): array|false
    {
        return $this->getFullUserRecord("u.email = :email", ['email' => $email]);
    }

    public function findByRememberToken(string $token): array|false
    {
        return $this->getFullUserRecord("u.remember_token = :token", ['token' => $token]);
    }

    public function findByResetToken(string $token): array|false
    {
        return $this->getFullUserRecord(
            "u.reset_token = :token AND u.reset_token_expires_at > NOW() AND u.status = 'actif'",
            ['token' => $token]
        );
    }

    public function updateLastLogin(int $id): void
    {
        $this->query(
            "UPDATE `{$this->table}` SET last_login_at = NOW() WHERE id = :id",
            ['id' => $id]
        );
    }

    public function getActiveUsers(): array
    {
        return $this->where(['status' => 'actif'], 'nom', 'ASC');
    }

    /**
     * Positionne force_logout = 1 pour l'utilisateur identifié par son email.
     * Appelé par le callback SSO logout de KronoConnect.
     */
    public function flagForLogout(string $email): bool
    {
        return $this->query(
            "UPDATE `{$this->table}` SET force_logout = 1 WHERE email = :email",
            ['email' => $email]
        )->rowCount() > 0;
    }

    /**
     * Remet force_logout à 0 après avoir détruit la session locale.
     */
    public function clearForceLogout(int $id): void
    {
        $this->query(
            "UPDATE `{$this->table}` SET force_logout = 0 WHERE id = :id",
            ['id' => $id]
        );
    }

    /**
     * Lecture légère (une seule colonne) pour la vérification par le middleware.
     */
    public function isForceLogoutSet(int $id): bool
    {
        $val = $this->query(
            "SELECT force_logout FROM `{$this->table}` WHERE id = :id LIMIT 1",
            ['id' => $id]
        )->fetchColumn();

        return (int) $val === 1;
    }

    /**
     * Liste paginée pour le panel admin.
     * Utilise AdminModel::listUsers() pour la pagination complète avec filtres.
     * Cette méthode est conservée comme raccourci simple sans filtres.
     */
    public function paginate(int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $sql    = "SELECT * FROM `{$this->table}` ORDER BY nom ASC LIMIT :limit OFFSET :offset";
        $stmt   = $this->db->getRawPdo()->prepare($sql);
        // \PDO:: avec le backslash de namespace global (fix bug #10)
        $stmt->bindValue(':limit',  $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
