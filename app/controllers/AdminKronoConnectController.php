<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\Security;
use Krono\Core\Session;
use Krono\Core\Logger;
use Krono\Services\KronoConnectService;

class AdminKronoConnectController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    // GET /admin/settings/kronoconnect/ping
    public function kronoconnectPing(): void
    {
        $url = !empty($_GET['url']) ? (string)$_GET['url'] : null;
        $kc = new KronoConnectService();
        $this->json($kc->ping($url));
    }

    // POST /admin/settings/kronoconnect/save (Update Secret)
    public function kronoconnectUpdateSecret(): void
    {
        Security::verifyCsrf();
        $this->requirePermission('settings.manage');

        $url          = $_POST['url']           ?? '';
        $clientId     = $_POST['client_id']     ?? '';
        $clientSecret = $_POST['client_secret'] ?? '';
        $redirectUri  = $_POST['redirect_uri']  ?? '';

        if (!$url || !$clientId || !$clientSecret) {
            $this->json(['success' => false, 'error' => 'Données incomplètes.']);
            return;
        }

        $content = sprintf(
            "<?php\ndeclare(strict_types=1);\n\n/**\n * Configuration KronoConnect — SSO & RBAC\n" .
            " * Fichier mis à jour manuellement.\n */\n\nreturn [\n" .
            "    'enabled'           => true,\n" .
            "    'url'               => %s,\n" .
            "    'client_id'         => %s,\n" .
            "    'client_secret_raw' => %s,\n" .
            "    'redirect_uri'      => %s,\n" .
            "];\n",
            var_export($url,          true),
            var_export($clientId,     true),
            var_export($clientSecret, true),
            var_export($redirectUri,  true)
        );

        if (file_put_contents(CONFIG_PATH . '/kronoconnect.php', $content) === false) {
            $this->json(['success' => false, 'error' => 'Impossible d\'écrire le fichier de configuration.']);
            return;
        }

        $this->json(['success' => true]);
    }

    // POST /admin/settings/kronoconnect/sync-permissions
    // Pousse manuellement le manifest de permissions vers KronoConnect.
    public function kronoconnectSyncPermissions(): void
    {
        Security::verifyCsrf();
        $this->requirePermission('settings.manage');

        $kcConfig = file_exists(CONFIG_PATH . '/kronoconnect.php')
            ? require CONFIG_PATH . '/kronoconnect.php'
            : [];

        if (empty($kcConfig['enabled'])) {
            $this->json(['success' => false, 'error' => 'KronoConnect est désactivé.']);
            return;
        }

        $kc = new KronoConnectService();
        $ok = $kc->syncManifest();

        if (!$ok) {
            $this->json(['success' => false, 'error' => 'Synchronisation échouée — consultez les logs.']);
            return;
        }

        // Reset du throttle pour qu'une sync auto ne ré-écrase pas tout de suite.
        Logger::info('Sync manifest manuelle', ['by' => Session::userId()]);
        $this->json(['success' => true]);
    }

    // POST /admin/settings/kronoconnect/disable
    public function kronoconnectDisable(): void
    {
        Security::verifyCsrf();
        $this->requirePermission('settings.manage');

        $current = file_exists(CONFIG_PATH . '/kronoconnect.php')
            ? require CONFIG_PATH . '/kronoconnect.php'
            : [];

        $content = sprintf(
            "<?php\ndeclare(strict_types=1);\n\n/**\n * Configuration KronoConnect — SSO & RBAC\n" .
            " * Ce fichier est ignoré par git (.gitignore).\n" .
            " * Voir kronoconnect.example.php pour la structure.\n */\n\nreturn [\n" .
            "    'enabled'           => false,\n" .
            "    'url'               => %s,\n" .
            "    'client_id'         => %s,\n" .
            "    'client_secret_raw' => %s,\n" .
            "    'redirect_uri'      => %s,\n" .
            "];\n",
            var_export($current['url']               ?? '', true),
            var_export($current['client_id']         ?? '', true),
            var_export($current['client_secret_raw'] ?? $current['client_secret'] ?? '', true),
            var_export($current['redirect_uri']      ?? '', true)
        );

        file_put_contents(CONFIG_PATH . '/kronoconnect.php', $content);

        Logger::warning('KronoConnect désactivé', ['by' => Session::userId()]);
        $this->json(['success' => true]);
    }
}
