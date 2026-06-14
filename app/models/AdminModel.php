<?php
declare(strict_types=1);

namespace Krono\Models;

/**
 * Modèle dédié aux opérations d'administration.
 * Hérite de BaseModel (accès à $this->db, find, findAll, etc.)
 */
class AdminModel extends BaseModel
{
    protected string $table = 'users';

    // ── Utilisateurs ──────────────────────────────────────────

    /**
     * Liste paginée avec filtres.
     */
    public function listUsers(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $where  = [];
        $params = [];

        if (!empty($filters['search'])) {
            $s = '%' . $filters['search'] . '%';
            $where[]  = '(u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)';
            $params[] = $s; $params[] = $s; $params[] = $s;
        }
        if (!empty($filters['status'])) {
            $where[]  = 'u.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['role'])) {
            $where[]  = 'r.name = ?';
            $params[] = $filters['role'];
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $offset   = ($page - 1) * $perPage;

        $rolesTable = $this->db->t('roles');
        $servicesTable = $this->db->t('services');
        $total = $this->db->fetchOne(
            "SELECT COUNT(u.id) as n FROM {$this->table} u LEFT JOIN {$rolesTable} r ON u.role_id = r.id {$whereSql}",
            $params
        )['n'] ?? 0;

        // Utiliser bindValue pour LIMIT/OFFSET (sûreté et cohérence avec le reste du code)
        $sql  = "SELECT u.id, u.nom, u.prenom, u.email, r.name as role, r.display_name as role_display, u.status, u.created_at, u.last_login_at, s.name as service_name
                 FROM {$this->table} u
                 LEFT JOIN {$rolesTable} r ON u.role_id = r.id
                 LEFT JOIN {$servicesTable} s ON u.service_id = s.id
                 {$whereSql}
                 ORDER BY u.created_at DESC
                 LIMIT ? OFFSET ?";
        $stmt = $this->db->getRawPdo()->prepare($sql);
        foreach ($params as $i => $val) {
            $stmt->bindValue($i + 1, $val);
        }
        $stmt->bindValue(count($params) + 1, $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, $offset,  \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return [
            'rows'       => $rows,
            'total'      => (int) $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Trouve un utilisateur par ID (admin view — champs complets).
     */
    public function findUserById(int|string $id): ?array
    {
        $rolesTable = $this->db->t('roles');
        $servicesTable = $this->db->t('services');
        return $this->db->fetchOne(
            "SELECT u.id, u.nom, u.prenom, u.email, u.role_id, r.name as role, u.status, u.created_at, u.last_login_at, u.service_id, s.name as service_name
             FROM {$this->table} u 
             LEFT JOIN {$rolesTable} r ON u.role_id = r.id 
             LEFT JOIN {$servicesTable} s ON u.service_id = s.id
             WHERE u.id = ?",
            [$id]
        ) ?: null;
    }

    /**
     * Crée un utilisateur depuis l'admin (actif par défaut).
     */
    public function createUser(array $data): int|string
    {
        return $this->db->insert($this->table, [
            'nom'        => $data['nom'],
            'prenom'     => $data['prenom'],
            'email'      => $data['email'],
            'password'   => $data['password'],
            'role_id'    => $data['role_id'] ?? 3, // 3 = user par défaut
            'status'     => $data['status'] ?? 'actif',
            'service_id' => $data['service_id'] ?? null,
        ]);
    }

    /**
     * Met à jour un utilisateur.
     */
    public function updateUser(int|string $id, array $data): void
    {
        $allowed = ['nom', 'prenom', 'email', 'role_id', 'status', 'password', 'service_id'];
        $payload = array_intersect_key($data, array_flip($allowed));
        if ($payload) {
            $this->db->update($this->table, $payload, ['id' => $id]);
        }
    }

    // ── Services ──────────────────────────────────────────────

    /**
     * Liste tous les services.
     */
    public function listServices(): array
    {
        $servicesTable = $this->db->t('services');
        return $this->db->fetchAll("SELECT * FROM {$servicesTable} ORDER BY order_index ASC, name ASC");
    }

    public function findServiceById(int|string $id): ?array
    {
        $servicesTable = $this->db->t('services');
        return $this->db->fetchOne("SELECT * FROM {$servicesTable} WHERE id = ?", [$id]) ?: null;
    }

    public function createService(array $data): int|string
    {
        $servicesTable = $this->db->t('services');
        return $this->db->insert($servicesTable, [
            'name'        => $data['name'],
            'parent_id'   => $data['parent_id'] ?? null,
            'description' => $data['description'] ?? null,
            'order_index' => (int)($data['order_index'] ?? 0),
        ]);
    }

    public function updateServiceById(int|string $id, array $data): void
    {
        $servicesTable = $this->db->t('services');
        $allowed = ['name', 'parent_id', 'description', 'order_index'];
        $payload = array_intersect_key($data, array_flip($allowed));
        if ($payload) {
            $this->db->update($servicesTable, $payload, ['id' => $id]);
        }
    }

    public function deleteService(int|string $id): void
    {
        $servicesTable = $this->db->t('services');
        $this->db->delete($servicesTable, ['id' => $id]);
    }

    /**
     * Supprime un utilisateur.
     * Guards : impossible de se supprimer soi-même,
     *          impossible de supprimer le dernier super_admin actif.
     */
    public function deleteUser(int|string $id, int|string $currentUserId): bool
    {
        if ($id === $currentUserId) return false;

        $user = $this->findUserById($id);
        if (!$user) return false;

        // Guard : protéger le dernier super_admin actif
        if ($user['role'] === 'super_admin') {
            $rolesTable = $this->db->t('roles');
            $remaining = $this->db->fetchOne(
                "SELECT COUNT(u.id) as n FROM {$this->table} u JOIN {$rolesTable} r ON u.role_id = r.id WHERE r.name = 'super_admin' AND u.status = 'actif' AND u.id != ?",
                [$id]
            );
            if ((int) ($remaining['n'] ?? 0) === 0) {
                return false; // Impossible : serait le dernier super_admin actif
            }
        }

        $this->db->delete($this->table, ['id' => $id]);
        return true;
    }

    /**
     * Active ou désactive un compte.
     * Guards : impossible sur soi-même,
     *          impossible de désactiver le dernier super_admin actif.
     */
    public function toggleActif(int|string $id, int|string $currentUserId): ?bool
    {
        if ($id === $currentUserId) return null; // interdit sur soi-même

        $user = $this->findUserById($id);
        if (!$user) return null;

        if (!in_array($user['status'], ['actif', 'desactive'])) return null;

        $newVal = $user['status'] === 'actif' ? 'desactive' : 'actif';

        // Guard : protéger le dernier super_admin actif lors d'une désactivation
        if ($newVal === 'desactive' && $user['role'] === 'super_admin') {
            $rolesTable = $this->db->t('roles');
            $remaining = $this->db->fetchOne(
                "SELECT COUNT(u.id) as n FROM {$this->table} u JOIN {$rolesTable} r ON u.role_id = r.id WHERE r.name = 'super_admin' AND u.status = 'actif' AND u.id != ?",
                [$id]
            );
            if ((int) ($remaining['n'] ?? 0) === 0) {
                return null; // Impossible : serait le dernier super_admin actif
            }
        }

        $this->db->update($this->table, ['status' => $newVal], ['id' => $id]);
        return $newVal === 'actif';
    }

    // ── Journal ───────────────────────────────────────────────

    /**
     * Récupère le journal des actions (table krono_logs).
     */
    public function getLogs(array $filters = [], int $page = 1, int $perPage = 50): array
    {
        $where  = [];
        $params = [];

        if (!empty($filters['level'])) {
            $where[]  = 'level = ?';
            $params[] = $filters['level'];
        }
        if (!empty($filters['search'])) {
            $where[]  = 'message LIKE ?';
            $params[] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['date_from'])) {
            $where[]  = 'created_at >= ?';
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[]  = 'created_at <= ?';
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        $dirSql = isset($filters['dir']) && strtolower($filters['dir']) === 'asc' ? 'ASC' : 'DESC';
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $offset   = ($page - 1) * $perPage;

        $logsTable = $this->db->t('logs');
        $total = $this->db->fetchOne(
            "SELECT COUNT(*) as n FROM {$logsTable} {$whereSql}", $params
        )['n'] ?? 0;

        // LIMIT/OFFSET via bindValue (cohérence + sécurité)
        $sql  = "SELECT * FROM {$logsTable} {$whereSql} ORDER BY created_at {$dirSql} LIMIT ? OFFSET ?";
        $stmt = $this->db->getRawPdo()->prepare($sql);
        foreach ($params as $i => $val) {
            $stmt->bindValue($i + 1, $val);
        }
        $stmt->bindValue(count($params) + 1, $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, $offset,  \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return [
            'rows'       => $rows,
            'total'      => (int) $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => (int) ceil($total / $perPage),
        ];
    }

    // ── Paramètres ────────────────────────────────────────────

    /**
     * Lit les paramètres depuis la table krono_settings.
     * Retourne un tableau clé => valeur.
     */
    public function getSettings(): array
    {
        $settingsTable = $this->db->t('settings');
        $rows = $this->db->fetchAll("SELECT setting_key, setting_value FROM {$settingsTable}");
        $out  = [];
        foreach ($rows as $row) {
            $out[$row['setting_key']] = $row['setting_value'];
        }

        // Override with KronoConnect synced identity if enabled
        $kcFile = CONFIG_PATH . '/kronoconnect.php';
        $kcConfig = file_exists($kcFile) ? require $kcFile : [];
        if (!empty($kcConfig['enabled']) && ($out['sync_identity_with_kc'] ?? '1') === '1') {
            if (!empty($out['kc_collectivite'])) $out['collectivite'] = $out['kc_collectivite'];
        }

        return $out;
    }

    /**
     * Sauvegarde un tableau clé => valeur dans krono_settings.
     */
    public function saveSettings(array $data): void
    {
        $settingsTable = $this->db->t('settings');
        foreach ($data as $key => $value) {
            $this->db->query(
                "INSERT INTO {$settingsTable} (setting_key, setting_value)
                 VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = ?",
                [$key, $value, $value]
            );
        }
    }
}
