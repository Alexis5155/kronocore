<?php
declare(strict_types=1);

namespace Krono\Core;

class Migration
{
    private static array $paths = [
        ROOT_PATH . '/database/migrations'
    ];

    /**
     * Enregistre un nouveau dossier contenant des migrations SQL.
     */
    public static function registerPath(string $path): void
    {
        if (is_dir($path) && !in_array($path, self::$paths)) {
            self::$paths[] = $path;
        }
    }

    private static function ensureTable(): void
    {
        $db = Database::getInstance()->getRawPdo();
        $table = Database::getInstance()->t('migrations');
        $db->exec("
            CREATE TABLE IF NOT EXISTS {$table} (
                id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                migration_name VARCHAR(255) NOT NULL UNIQUE,
                applied_at     DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    /**
     * Retourne la liste de toutes les migrations trouvées et leur statut.
     *
     * @return array<int, array{filename: string, path: string, applied: bool}>
     */
    public static function status(): array
    {
        self::ensureTable();
        $db = Database::getInstance()->getRawPdo();
        $table = Database::getInstance()->t('migrations');

        $stmt = $db->query("SELECT migration_name FROM {$table}");
        $applied = $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: [];
        $appliedSet = array_flip($applied);

        $files = [];
        foreach (self::$paths as $path) {
            $jsonFile = $path . '/migrations.json';
            if (is_file($jsonFile)) {
                $data = json_decode(file_get_contents($jsonFile), true);
                if (is_array($data) && !empty($data['migrations'])) {
                    foreach ($data['migrations'] as $file) {
                        $fullPath = $path . '/' . $file;
                        if (is_file($fullPath)) {
                            $files[] = $fullPath;
                        }
                    }
                }
            }
        }

        // Éliminer les doublons éventuels de noms de fichiers
        $uniqueFiles = [];
        foreach ($files as $file) {
            $uniqueFiles[basename($file)] = $file;
        }

        $status = [];
        foreach ($uniqueFiles as $filename => $path) {
            $status[] = [
                'filename' => $filename,
                'path'     => $path,
                'applied'  => isset($appliedSet[$filename])
            ];
        }

        return $status;
    }

    /**
     * Exécute toutes les migrations en attente.
     *
     * @return array<string> Liste des fichiers exécutés
     * @throws \RuntimeException Si une migration échoue
     */
    public static function run(): array
    {
        $statusList = self::status();
        $db = Database::getInstance()->getRawPdo();
        $executed = [];

        foreach ($statusList as $item) {
            if (!$item['applied']) {
                $filename = $item['filename'];
                $path = $item['path'];

                try {
                    $sql = file_get_contents($path);
                    $prefix = Database::getInstance()->t('');
                    $sql = str_replace('{PREFIX}', $prefix, $sql);

                    // Note: MySQL fait un commit implicite sur les DDL (ALTER, CREATE...).
                    // Les transactions ne servent donc à rien ici pour le rollback.
                    $statements = array_filter(array_map('trim', explode(';', $sql)));
                    foreach ($statements as $stmt) {
                        if (!empty($stmt)) {
                            $db->exec($stmt);
                        }
                    }

                    $table = Database::getInstance()->t('migrations');
                    $insertStmt = $db->prepare("INSERT INTO {$table} (migration_name, applied_at) VALUES (?, NOW())");
                    $insertStmt->execute([$filename]);
                    
                    $executed[] = $filename;
                } catch (\Exception $e) {
                    throw new \RuntimeException("Erreur lors de l'exécution de la migration {$filename} : " . $e->getMessage());
                }
            }
        }

        return $executed;
    }
}
