<?php
declare(strict_types=1);

namespace Krono\Models;

use Krono\Core\Database;
use Krono\Core\EventEmitter;
use PDOStatement;

/**
 * Modèle de base dont héritent tous les modèles Krono.
 *
 * Chaque modèle enfant définit :
 *   protected string $table      = 'nom_de_la_table';
 *   protected string $primaryKey = 'id';            // optionnel, 'id' par défaut
 *   protected array  $fillable   = ['col1', 'col2']; // colonnes autorisées en écriture
 */
abstract class BaseModel
{
    protected string $table;
    protected string $primaryKey = 'id';
    protected array  $fillable   = [];

    protected \Krono\Core\Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
        if (isset($this->table)) {
            $this->table = $this->db->t($this->table);
        }
    }

    // ── Lecture ───────────────────────────────────────────────────────────

    /**
     * Retourne tous les enregistrements.
     */
    public function all(string $orderBy = '', string $direction = 'ASC'): array
    {
        $sql = "SELECT * FROM `{$this->table}`";
        if ($orderBy) {
            $sql .= " ORDER BY `{$orderBy}` {$direction}";
        }
        return $this->query($sql)->fetchAll();
    }

    /**
     * Retourne un enregistrement par sa clé primaire.
     */
    public function find(int|string $id): array|false
    {
        $sql  = "SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id LIMIT 1";
        $stmt = $this->query($sql, ['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Retourne le premier enregistrement correspondant à des conditions.
     *
     * Exemple : $this->findBy(['email' => 'a@b.fr', 'actif' => 1])
     */
    public function findBy(array $conditions): array|false
    {
        [$where, $params] = $this->buildWhere($conditions);
        $sql = "SELECT * FROM `{$this->table}` WHERE {$where} LIMIT 1";
        return $this->query($sql, $params)->fetch();
    }

    /**
     * Retourne tous les enregistrements correspondant à des conditions.
     */
    public function where(array $conditions, string $orderBy = '', string $direction = 'ASC'): array
    {
        [$where, $params] = $this->buildWhere($conditions);
        $sql = "SELECT * FROM `{$this->table}` WHERE {$where}";
        if ($orderBy) {
            $sql .= " ORDER BY `{$orderBy}` {$direction}";
        }
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * Compte les enregistrements (avec conditions optionnelles).
     */
    public function count(array $conditions = []): int
    {
        if ($conditions) {
            [$where, $params] = $this->buildWhere($conditions);
            $sql = "SELECT COUNT(*) FROM `{$this->table}` WHERE {$where}";
        } else {
            $sql    = "SELECT COUNT(*) FROM `{$this->table}`";
            $params = [];
        }
        return (int) $this->query($sql, $params)->fetchColumn();
    }

    // ── Écriture ──────────────────────────────────────────────────────────

    /**
     * Insère un enregistrement et retourne l'ID généré.
     * Seules les colonnes listées dans $fillable sont acceptées.
     */
    public function create(array $data): int|string
    {
        $filtered = $this->filterFillable($data);
        $columns  = implode('`, `', array_keys($filtered));
        $placeholders = implode(', ', array_map(fn($k) => ":$k", array_keys($filtered)));

        $sql = "INSERT INTO `{$this->table}` (`{$columns}`) VALUES ({$placeholders})";
        $this->query($sql, $filtered);

        $id = $this->db->lastInsertId();

        EventEmitter::emit('model.saved', [
            'table' => $this->table,
            'id'    => $id,
            'data'  => $filtered,
            'op'    => 'create',
        ]);

        return $id;
    }

    /**
     * Met à jour un enregistrement par sa clé primaire.
     */
    public function update(int|string $id, array $data): bool
    {
        $filtered = $this->filterFillable($data);

        $sets = implode(', ', array_map(fn($k) => "`$k` = :$k", array_keys($filtered)));
        $params = $filtered;
        $params[$this->primaryKey] = $id;

        $sql = "UPDATE `{$this->table}` SET {$sets} WHERE `{$this->primaryKey}` = :{$this->primaryKey}";
        $ok = $this->query($sql, $params)->rowCount() > 0;

        if ($ok) {
            EventEmitter::emit('model.saved', [
                'table' => $this->table,
                'id'    => $id,
                'data'  => $filtered,
                'op'    => 'update',
            ]);
        }

        return $ok;
    }

    /**
     * Supprime un enregistrement par sa clé primaire.
     */
    public function delete(int|string $id): bool
    {
        $sql = "DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id";
        $ok = $this->query($sql, ['id' => $id])->rowCount() > 0;

        if ($ok) {
            EventEmitter::emit('model.deleted', [
                'table' => $this->table,
                'id'    => $id,
            ]);
        }

        return $ok;
    }

    /**
     * Exécute un callable dans une transaction.
     * Commit automatique si le callable retourne sans exception,
     * rollback automatique si une exception est levée (elle est re-lancée).
     *
     * Le modèle courant ($this) est passé en argument du callable pour
     * faciliter l'enchaînement d'opérations atomiques.
     *
     *   $userModel->transaction(function ($m) use ($data) {
     *       $id = $m->create($data);
     *       $m->update($id, ['status' => 'ok']);
     *       return $id;
     *   });
     */
    public function transaction(callable $fn): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $fn($this);
            $this->db->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // ── Requête brute ─────────────────────────────────────────────────────

    /**
     * Exécute une requête SQL préparée et retourne le PDOStatement.
     * Méthode de base accessible aux modèles enfants pour les requêtes complexes.
     */
    public function query(string $sql, array $params = []): \PDOStatement
    {
        return $this->db->query($sql, $params);
    }

    // ── Helpers privés ────────────────────────────────────────────────────

    /**
     * Construit la clause WHERE à partir d'un tableau conditions.
     * Retourne [$whereClause, $params].
     */
    private function buildWhere(array $conditions): array
    {
        $parts  = [];
        $params = [];
        foreach ($conditions as $column => $value) {
            $placeholder         = 'w_' . $column; // préfixe pour éviter collision
            $parts[]             = "`{$column}` = :{$placeholder}";
            $params[$placeholder] = $value;
        }
        return [implode(' AND ', $parts), $params];
    }

    /**
     * Filtre les données pour ne garder que les colonnes $fillable.
     * Si $fillable est vide, aucun filtre n'est appliqué (modèles internes).
     */
    private function filterFillable(array $data): array
    {
        if (empty($this->fillable)) {
            return $data;
        }
        return array_filter(
            $data,
            fn($key) => in_array($key, $this->fillable, true),
            ARRAY_FILTER_USE_KEY
        );
    }
}