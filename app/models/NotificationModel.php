<?php
declare(strict_types=1);

namespace Krono\Models;

class NotificationModel extends BaseModel
{
    protected string $table = 'notifications';

    /**
     * Récupère les notifications non lues pour un utilisateur (inclut les globales).
     */
    public function getUnread(int|string $userId, int $limit = 10): array
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE (user_id = ? OR user_id IS NULL) 
                  AND is_read = 0 
                ORDER BY created_at DESC 
                LIMIT ?";
        
        $stmt = $this->db->getRawPdo()->prepare($sql);
        $stmt->bindValue(1, $userId);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    /**
     * Compte le nombre de notifications non lues.
     */
    public function countUnread(int|string $userId): int
    {
        $sql = "SELECT COUNT(*) as n FROM {$this->table} 
                WHERE (user_id = ? OR user_id IS NULL) 
                  AND is_read = 0";
        $result = $this->db->fetchOne($sql, [$userId]);
        return (int) ($result['n'] ?? 0);
    }

    /**
     * Marque une notification comme lue (vérifie l'appartenance ou globale).
     * Synchronise `read_at` et le flag legacy `is_read` pour rétro-compat.
     */
    public function markAsRead(int|string $id, int|string $userId): bool
    {
        $sql = "UPDATE {$this->table}
                   SET is_read = 1, read_at = COALESCE(read_at, NOW())
                 WHERE id = ? AND (user_id = ? OR user_id IS NULL)";
        // Retourne true même si rowCount = 0 (idempotent : déjà lue ≠ erreur).
        $this->db->query($sql, [$id, $userId]);
        return true;
    }

    /**
     * Marque toutes les notifications non lues comme lues pour un utilisateur.
     */
    public function markAllAsRead(int|string $userId): bool
    {
        $sql = "UPDATE {$this->table}
                   SET is_read = 1, read_at = COALESCE(read_at, NOW())
                 WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0";
        $this->db->query($sql, [$userId]);
        return true;
    }

    /**
     * Récupère l'historique complet avec pagination.
     */
    public function getHistory(int|string $userId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        
        $countSql = "SELECT COUNT(*) as n FROM {$this->table} WHERE (user_id = ? OR user_id IS NULL)";
        $total = $this->db->fetchOne($countSql, [$userId])['n'] ?? 0;

        $sql = "SELECT * FROM {$this->table} 
                WHERE (user_id = ? OR user_id IS NULL) 
                ORDER BY created_at DESC 
                LIMIT ? OFFSET ?";
        
        $stmt = $this->db->getRawPdo()->prepare($sql);
        $stmt->bindValue(1, $userId);
        $stmt->bindValue(2, $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        return [
            'rows'       => $rows,
            'total'      => (int) $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => (int) ceil($total / $perPage),
        ];
    }
    
    /**
     * Nettoyage automatique des vieilles notifications lues.
     * Borne minimale : 7 jours.
     */
    public function gc(int $days = 30): int
    {
        $days = max(7, $days);
        $sql = "DELETE FROM {$this->table}
                 WHERE is_read = 1
                   AND created_at < DATE_SUB(NOW(), INTERVAL {$days} DAY)";
        return $this->db->query($sql)->rowCount();
    }
}
