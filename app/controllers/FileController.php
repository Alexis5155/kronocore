<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\FileManager;
use Krono\Core\Session;

class FileController extends BaseController
{
    /**
     * Route de téléchargement générique.
     * Accessible uniquement aux utilisateurs connectés.
     * ATTENTION : Les modules nécessitant une sécurité granulaire (ex:
     * appartenance à un groupe) DOIVENT déclarer leur propre route
     * et ne pas utiliser celle-ci, ou vérifier les droits avant
     * d'appeler FileManager::download().
     *
     * @param string $uuid
     */
    public function download(string $uuid): void
    {
        $this->requireAuth();
        FileManager::download($uuid, Session::userId());
    }

    /**
     * Sert le logo de la collectivité de manière publique (inline).
     */
    public function publicLogo(): void
    {
        $adminModel = new \Krono\Models\AdminModel();
        $settings = $adminModel->getSettings();
        $uuid = $settings['logo_uuid'] ?? null;

        if (!$uuid) {
            http_response_code(404);
            echo "No logo_uuid in settings";
            exit;
        }

        $db = \Krono\Core\Database::getInstance()->getRawPdo();
        $filesTable = \Krono\Core\Database::getInstance()->t('files');
        $stmt = $db->prepare("SELECT * FROM {$filesTable} WHERE uuid = ?");
        $stmt->execute([$uuid]);
        $fileInfo = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$fileInfo) {
            http_response_code(404);
            echo "File not found in DB: $uuid";
            exit;
        }

        $path = ROOT_PATH . '/storage/files/' . $uuid . '.' . $fileInfo['extension'];

        if (!file_exists($path)) {
            http_response_code(404);
            echo "File not found on disk: $path";
            exit;
        }

        if (ob_get_level()) {
            ob_end_clean();
        }

        $maxAge = 86400 * 7; // Cache navigateur 1 semaine
        header('Content-Type: ' . $fileInfo['mime_type']);
        header('Content-Disposition: inline; filename="logo.' . $fileInfo['extension'] . '"');
        header('Cache-Control: public, max-age=' . $maxAge);
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $maxAge) . ' GMT');
        header('Content-Length: ' . filesize($path));

        readfile($path);
        exit;
    }
}
