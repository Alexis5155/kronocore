<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\Session;
use Krono\Core\Security;
use Krono\Services\KronoConnectService;

class KronoConnectSetupController extends BaseController
{
    private function getTmpFile(string $token): string
    {
        $dir = STORAGE_PATH . '/tmp';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        return $dir . '/kc_setup_' . $token . '.json';
    }

    public function start(): void
    {
        $kcUrl = trim($_GET['kc_url'] ?? '');
        
        if (!$kcUrl || !filter_var($kcUrl, FILTER_VALIDATE_URL)) {
            Session::set('kc_setup_status', 'error_url');
            $this->render('admin/kc_setup_result', [
                'title' => 'Erreur',
                'status' => 'error',
                'message' => 'L\'URL de KronoConnect est invalide.',
            ]);
            return;
        }

        $kcService = new KronoConnectService();
        $ping = $kcService->ping($kcUrl);
        
        if (!$ping['online']) {
            Session::set('kc_setup_status', 'error_ping');
            $this->render('admin/kc_setup_result', [
                'title' => 'Serveur injoignable',
                'status' => 'error',
                'message' => 'Impossible de joindre le serveur KronoConnect à cette adresse.',
            ]);
            return;
        }

        $setupToken = bin2hex(random_bytes(32));
        Session::set('kc_setup_token', $setupToken);
        Session::set('kc_setup_status', 'pending');
        
        $tmpFile = $this->getTmpFile($setupToken);
        file_put_contents($tmpFile, json_encode(['status' => 'pending']));

        $baseUrl = rtrim(url('/'), '/');
        $callbackUrl = $baseUrl . '/admin/kronoconnect/setup/callback';

        $redirectUrl = rtrim($kcUrl, '/') . '/admin/clients/create' .
            '?setup_url=' . urlencode($callbackUrl) .
            '&setup_token=' . urlencode($setupToken) .
            '&app_url=' . urlencode($baseUrl);

        header("Location: $redirectUrl");
        exit;
    }

    public function callback(): void
    {
        $token        = $_REQUEST['setup_token'] ?? '';
        $clientId     = $_REQUEST['client_id'] ?? '';
        $clientSecret = $_REQUEST['client_secret'] ?? '';
        $kcUrl        = $_REQUEST['kc_url'] ?? '';
        $status       = $_REQUEST['status'] ?? '';

        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            $this->render('admin/kc_setup_result', [
                'title' => 'Jeton invalide',
                'status' => 'error',
                'message' => 'Jeton de sécurité mal formaté.',
            ]);
            return;
        }

        $tmpFile = $this->getTmpFile($token);
        if (!file_exists($tmpFile)) {
            $this->render('admin/kc_setup_result', [
                'title' => 'Jeton expiré ou invalide',
                'status' => 'error',
                'message' => 'Jeton de sécurité introuvable ou expiré. L\'association a échoué.',
            ]);
            return;
        }

        if ($status === 'refused') {
            file_put_contents($tmpFile, json_encode(['status' => 'refused']));
            $this->render('admin/kc_setup_result', [
                'title' => 'Association refusée',
                'status' => 'error',
                'message' => 'L\'association a été refusée côté KronoConnect.',
            ]);
            return;
        }

        if (!$clientId || !$clientSecret || !$kcUrl) {
            file_put_contents($tmpFile, json_encode(['status' => 'error_data']));
            $this->render('admin/kc_setup_result', [
                'title' => 'Données incomplètes',
                'status' => 'error',
                'message' => 'Données reçues incomplètes depuis KronoConnect.',
            ]);
            return;
        }

        $redirectUri = rtrim(url('/'), '/') . '/auth/callback';

        $content = sprintf(
            "<?php\ndeclare(strict_types=1);\n\n/**\n * Configuration KronoConnect — SSO & RBAC\n" .
            " * Fichier autogénéré par le Setup Wizard.\n */\n\nreturn [\n" .
            "    'enabled'           => true,\n" .
            "    'url'               => %s,\n" .
            "    'client_id'         => %s,\n" .
            "    'client_secret_raw' => %s,\n" .
            "    'redirect_uri'      => %s,\n" .
            "];\n",
            var_export($kcUrl,         true),
            var_export($clientId,      true),
            var_export($clientSecret,  true),
            var_export($redirectUri,   true)
        );

        if (file_put_contents(CONFIG_PATH . '/kronoconnect.php', $content) === false) {
            file_put_contents($tmpFile, json_encode(['status' => 'error_write']));
            $this->render('admin/kc_setup_result', [
                'title' => 'Erreur d\'écriture',
                'status' => 'error',
                'message' => 'Impossible d\'enregistrer le fichier de configuration.',
            ]);
            return;
        }

        try {
            $kc = new KronoConnectService();
            $kc->syncManifest();
        } catch (\Throwable $e) {}

        \Krono\Core\Logger::info('KronoConnect activé automatiquement via Wizard', ['by' => Session::userId(), 'url' => $kcUrl]);

        file_put_contents($tmpFile, json_encode(['status' => 'success']));
        $this->render('admin/kc_setup_result', [
            'title' => 'Association validée',
            'status' => 'success',
            'message' => 'KronoCore est maintenant connecté à KronoConnect avec succès !',
        ]);
    }

    public function status(): void
    {
        $status = Session::get('kc_setup_status') ?? 'none';
        $token = Session::get('kc_setup_token');
        
        if ($token) {
            $tmpFile = $this->getTmpFile($token);
            if (file_exists($tmpFile)) {
                $data = json_decode(file_get_contents($tmpFile), true);
                if (is_array($data) && isset($data['status'])) {
                    $status = $data['status'];
                    Session::set('kc_setup_status', $status);
                }
            }
        }
        
        if (in_array($status, ['success', 'refused', 'error_url', 'error_ping', 'error_token', 'error_data', 'error_write'])) {
            Session::remove('kc_setup_status');
            Session::remove('kc_setup_token');
            if ($token) {
                @unlink($this->getTmpFile($token));
            }
        }

        $this->json(['success' => true, 'status' => $status]);
    }
}
