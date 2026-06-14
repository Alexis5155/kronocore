<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\View;
use Krono\Core\Session;

/**
 * Contrôleur de base dont héritent tous les contrôleurs Krono (core et modules).
 */
abstract class BaseController
{
    protected array $config;

    public function __construct()
    {
        $this->config = require CONFIG_PATH . '/app.php';

        // Surcharge les features depuis la BDD pour que les toggles admin aient un effet réel.
        if (file_exists(ROOT_PATH . '/install/install.lock')) {
            try {
                $rows = \Krono\Core\Cache::remember('app_features_settings', 600, function() {
                    $db = \Krono\Core\Database::getInstance();
                    $settingsTable = $db->t('settings');
                    return $db->fetchAll(
                        "SELECT setting_key, setting_value FROM {$settingsTable}
                         WHERE setting_key IN ('registration','manual_approval')
                           AND setting_value != ''"
                    );
                });
                foreach ($rows as $row) {
                    $this->config['features'][$row['setting_key']] = $row['setting_value'] === '1';
                }
            } catch (\Throwable) {}
        }
    }

    /**
     * Raccourci vers View::render().
     */
    protected function render(string $view, array $data = [], string $layout = 'main'): void
    {
        // Injecte les flash messages dans toutes les vues
        $data['flashSuccess'] = Session::getFlash('success');
        $data['flashError']   = Session::getFlash('error');
        $data['flashWarning'] = Session::getFlash('warning');

        // Injecte l'utilisateur courant
        $data['currentUser'] = Session::user();

        // Injecte les paramètres du site
        $adminModel = new \Krono\Models\AdminModel();
        $data['settings'] = \Krono\Core\Cache::remember('settings', 300, fn() => $adminModel->getSettings());

        if (class_exists(\Krono\Services\DependencyService::class)) {
            $data['missingCoreDependencies'] = \Krono\Services\DependencyService::getCoreMissingDependencies();
            $data['missingModuleDependencies'] = \Krono\Services\DependencyService::getModuleMissingDependencies();
        } else {
            $data['missingCoreDependencies'] = [];
            $data['missingModuleDependencies'] = [];
        }

        View::render($view, $data, $layout);
    }

    /**
     * Réponse JSON standardisée.
     * Pour préserver la rétrocompatibilité, on envoie le tableau tel quel si la requête
     * provient d'un ancien composant. Mais on encapsule par défaut dans {success, data, message}.
     */
    protected function json(mixed $data, int $status = 200, string $message = ''): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        $isSuccess = $status >= 200 && $status < 300;

        // Si $data est déjà un tableau de type "réponse API" ou "UpdateService" 
        // (avec error, success, ok, ou update_available), on le renvoie tel quel
        // pour ne pas casser le frontend existant.
        if (is_array($data) && (isset($data['success']) || isset($data['error']) || isset($data['ok']) || isset($data['update_available']))) {
            $response = $data;
        } else {
            $response = [
                'success' => $isSuccess,
                'data'    => $data,
                'message' => $message,
            ];
        }

        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Redirige vers une URL et stoppe l'exécution.
     */
    protected function redirect(string $url, array $flash = []): never
    {
        foreach ($flash as $key => $message) {
            Session::flash($key, $message);
        }
        // Utilise la fonction url() pour gérer le base_url
        header('Location: ' . url($url));
        exit;
    }

    /**
     * Vérifie la session utilisateur. Redirige vers /login sinon.
     */
    protected function requireAuth(): void
    {
        if (!Session::isLoggedIn()) {
            if ($this->isPost() || isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                $this->json(['error' => 'Non autorisé'], 401, 'Veuillez vous connecter.');
            }
            $this->redirect('/login');
        }
    }

    /**
     * Vérifie si l'utilisateur possède une permission précise.
     * Retourne une 403 (ou redirection) sinon.
     */
    protected function requirePermission(string $permission): void
    {
        $this->requireAuth();
        
        if (!Session::hasPermission($permission)) {
            if ($this->isPost() || isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                $this->json(['error' => 'Accès refusé'], 403, 'Permission insuffisante.');
            }
            $this->redirect('/admin', ['error' => 'Accès refusé.']);
        }
    }

    /**
     * Accès sécurisé à une variable POST.
     */
    protected function getPost(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    /**
     * Accès sécurisé à une variable GET.
     */
    protected function getGet(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    /**
     * Détermine si la requête est en POST.
     */
    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /**
     * Détermine si la requête est en GET.
     */
    protected function isGet(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET';
    }

    /**
     * Déclenche une erreur HTTP générique.
     * Délègue à ErrorController pour un rendu unique partagé avec le Router.
     */
    protected function abort(int $code, string $message = ''): never
    {
        (new ErrorController())->show($code, $message);
        exit;
    }
}
