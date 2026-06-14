<?php
declare(strict_types=1);

namespace Krono\Services;

use Krono\Core\Security;
use Krono\Services\PermissionService;

/**
 * Centralise toutes les communications avec le serveur KronoConnect.
 * Toutes les requêtes API sont signées HMAC-SHA256 (server-to-server).
 */
class KronoConnectService
{
    private string $url;
    private string $clientId;
    private string $clientSecretRaw;
    private string $redirectUri;
    private bool   $sslVerify;

    public function __construct()
    {
        $kcFile = CONFIG_PATH . '/kronoconnect.php';
        $config = file_exists($kcFile) ? require $kcFile : [];

        $this->url             = rtrim($config['url'] ?? '', '/');
        $this->clientId        = $config['client_id'] ?? '';
        $this->clientSecretRaw = $config['client_secret_raw'] ?? '';
        $this->redirectUri     = $config['redirect_uri'] ?? '';
        $this->sslVerify       = (bool) ($config['ssl_verify'] ?? true);
    }

    // ── URLs publiques ────────────────────────────────────────────────────

    /**
     * Génère l'URL de redirection vers KronoConnect pour initier le flux SSO.
     */
    public function getAuthUrl(): string
    {
        $state = Security::generateToken();
        \Krono\Core\Session::set('oauth_state', $state);

        return $this->url . '/sso/authorize?' . http_build_query([
            'client_id'     => $this->clientId,
            'redirect_uri'  => $this->redirectUri,
            'response_type' => 'code',
            'state'         => $state,
        ]);
    }

    // ── Appels API signés ─────────────────────────────────────────────────

    /**
     * Échange un code d'autorisation contre les données utilisateur.
     * POST {url}/api/token — body JSON {"code": "..."}
     *
     * @return array{id: int, email: string, nom: string, prenom: string, role: string, theme: string}
     * @throws \RuntimeException si la réponse est invalide ou le statut HTTP != 200
     */
    public function exchangeCode(string $code): array
    {
        $body = json_encode(['code' => $code], JSON_THROW_ON_ERROR);

        $response = $this->request('POST', '/api/token', $body);

        return $response;
    }

    /**
     * Vérifie la validité d'un token de session et récupère les permissions.
     * GET {url}/api/v1/user/{sessionToken}
     *
     * ⚠️ USAGE : Réservé aux vérifications ponctuelles POST-LOGIN
     * (ex: vérifier si l'utilisateur a toujours accès après une mise à jour de permissions)
     *
     * N'est PAS utilisé dans le flux callback() qui récupère tout via exchangeCode()
     *
     * @return array{access_granted: bool, permissions: string[]}
     * @throws \RuntimeException si la réponse est invalide ou le statut HTTP != 200
     */
    public function getUserPermissions(string $sessionToken): array
    {
        $response = $this->request('GET', '/api/v1/user/' . rawurlencode($sessionToken));

        return [
            'access_granted' => (bool) ($response['access_granted'] ?? false),
            'permissions'    => (array) ($response['permissions'] ?? []),
        ];
    }

    public function getServices(): array
    {
        $response = $this->request('GET', '/api/v1/services');

        return (array) ($response['services'] ?? []);
    }

    // ── Manifest ──────────────────────────────────────────────────────────

    /**
     * Retourne le manifest KronoCore signé pour que KronoConnect puisse
     * identifier et synchroniser cette application.
     *
     * Les métadonnées (name, version, icon…) sont lues depuis app/config/app.php.
     * Les permissions sont construites dynamiquement depuis PermissionService::getAllPermissions()
     * qui agrège app/config/permissions.php + les modules installés.
     *
     * @return array Le manifest (JSON public, sans signature HMAC)
     */
    public function getManifest(): array
    {
        // Métadonnées via ModuleLoader (déjà initialisé au bootstrap dans index.php)
        $module = \Krono\Core\ModuleLoader::get();

        // Métadonnées & couleur primaire : settings BDD en priorité, puis module.json, puis défaut
        try {
            $adminModel = new \Krono\Models\AdminModel();
            $settings   = \Krono\Core\Cache::remember('settings', 300, fn() => $adminModel->getSettings());
            $name       = !empty($settings['app_name']) ? $settings['app_name'] : ($module['name'] ?? 'KronoCore');
            $color      = $settings['primary_color'] ?? ($module['primary_color'] ?? '#3B82F6');
            $logo       = !empty($settings['logo_uuid']) ? url('/public/logo') . '?v=' . $settings['logo_uuid'] : null;
        } catch (\Throwable) {
            $name  = $module['name'] ?? 'KronoCore';
            $color = $module['primary_color'] ?? '#3B82F6';
            $logo  = null;
        }

        // Permissions : core (app/config/permissions.php) + module (clé "permissions" de module.json)
        $permissions = [];
        foreach (PermissionService::getAllPermissions() as $perm) {
            $permissions[] = [
                'key'         => $perm['key'],
                'label'       => $perm['label'],
                'description' => $perm['description'] ?? '',
                'parent_key'  => $perm['requires'] ?? $perm['parent_key'] ?? null,
            ];
        }

        return [
            'name'        => $name,
            'version'     => $module['version']     ?? '1.0.0',
            'description' => $module['description'] ?? 'Plateforme de gestion municipale',
            'icon'        => $module['icon']        ?? 'cube',
            'color'       => $color,
            'logo'        => $logo,
            'logout_url'  => url('/'),
            'base_url'    => url('/'),
            'permissions' => $permissions,
        ];
    }

    /**
     * Pousse la liste des permissions déclarées localement (core + module)
     * vers KronoConnect via POST /api/v1/manifest.
     *
     * No-op silencieux si SSO désactivé ou config incomplète.
     * Échecs réseau loggés mais jamais propagés (pas d'exception fatale).
     *
     * @return bool true si la synchro a réussi, false sinon.
     */
    public function syncManifest(): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        $manifest = $this->getManifest();
        $payload  = [
            'permissions' => $manifest['permissions'] ?? [],
            'logo'        => $manifest['logo'] ?? null,
        ];

        try {
            $body     = json_encode($payload, JSON_THROW_ON_ERROR);
            $response = $this->request('POST', '/api/v1/manifest', $body);
        } catch (\Throwable $e) {
            \Krono\Core\Logger::error('KronoConnect : sync manifest échouée', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }

        if (($response['status'] ?? '') !== 'ok') {
            \Krono\Core\Logger::error('KronoConnect : sync manifest réponse inattendue', [
                'response' => $response,
            ]);
            return false;
        }

        \Krono\Core\Logger::info('KronoConnect : manifest synchronisé', [
            'synced'      => $response['synced']      ?? 0,
            'deactivated' => $response['deactivated'] ?? 0,
        ]);

        return true;
    }

    /**
     * Variante throttlée de syncManifest() : ne lance la synchro que si la
     * dernière a eu lieu il y a plus de $ttl secondes.
     *
     * Le timestamp est stocké dans un fichier cache (storage/cache/) pour
     * persister entre requêtes et processus PHP-FPM.
     *
     * Pensée pour être appelée depuis un listener `app.boot` : on touche
     * le fichier de cache AVANT l'appel HTTP pour éviter qu'une indisponibilité
     * de KC ne déclenche un appel cURL à chaque hit (timeout = latence ajoutée).
     */
    public static function syncManifestIfStale(int $ttl = 3600): bool
    {
        $instance = new self();
        if (!$instance->isEnabled()) {
            return false;
        }

        $cacheFile = self::manifestCacheFile();
        if ($cacheFile === null) {
            return false;
        }

        if (is_file($cacheFile) && (time() - (int) filemtime($cacheFile)) < $ttl) {
            return false;
        }

        // Marquer la tentative AVANT l'appel HTTP : si KC est down, on ne
        // retentera pas à chaque requête pendant la fenêtre TTL.
        @touch($cacheFile);

        return $instance->syncManifest();
    }

    public function syncIdentity(): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        $res = $this->ping();
        if (!$res['online'] || empty($res['identity'])) {
            return false;
        }

        $id = $res['identity'];
        $admin = new \Krono\Models\AdminModel();
        
        $data = [];
        if (!empty($id['app_name'])) $data['kc_app_name'] = $id['app_name'];
        if (!empty($id['collectivite'])) $data['kc_collectivite'] = $id['collectivite'];
        if (isset($id['logo_url'])) $data['kc_logo_url'] = $id['logo_url'];
        
        $admin->saveSettings($data);
        
        if (class_exists('\Krono\Core\Cache')) {
            \Krono\Core\Cache::forget('settings');
            \Krono\Core\Cache::forget('app_features_settings');
            \Krono\Core\Cache::forget('app_config_settings');
        }

        return true;
    }

    public static function syncIdentityIfStale(int $ttl = 3600): bool
    {
        $instance = new self();
        if (!$instance->isEnabled()) {
            return false;
        }

        if (!defined('STORAGE_PATH')) return false;
        $cacheFile = STORAGE_PATH . '/cache/kc_identity_sync.touch';

        if (is_file($cacheFile) && (time() - (int) filemtime($cacheFile)) < $ttl) {
            return false;
        }

        @touch($cacheFile);
        return $instance->syncIdentity();
    }

    /**
     * Indique si l'intégration KC est activée et configurée correctement.
     */
    private function isEnabled(): bool
    {
        $kcFile = CONFIG_PATH . '/kronoconnect.php';
        $config = file_exists($kcFile) ? require $kcFile : [];

        if (empty($config['enabled'])) {
            return false;
        }

        return $this->url !== '' && $this->clientId !== '' && $this->clientSecretRaw !== '';
    }

    private static function manifestCacheFile(): ?string
    {
        if (!defined('STORAGE_PATH')) {
            return null;
        }
        $dir = STORAGE_PATH . '/cache';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        return $dir . '/kc_manifest_sync.touch';
    }

    // ── Tests & Diagnostic ───────────────────────────────────────────────

    /**
     * Valide la signature HMAC d'une notification entrante depuis KronoConnect.
     *
     * KronoConnect signe ses appels avec le même schéma que nos appels sortants :
     *   HMAC-SHA256( clientId + ':' + timestamp + ':' + rawBody, clientSecretRaw )
     *
     * @param string $rawBody  Corps brut de la requête POST (avant json_decode)
     * @return bool  true si la signature est valide et le timestamp dans la tolérance
     */
    public function verifyWebhookSignature(string $rawBody): bool
    {
        $clientId  = $_SERVER['HTTP_X_CLIENT_ID']  ?? '';
        $timestamp = $_SERVER['HTTP_X_TIMESTAMP']  ?? '';
        $received  = $_SERVER['HTTP_X_SIGNATURE']  ?? '';

        if ($clientId === '' || $timestamp === '' || $received === '') {
            return false;
        }

        // Rejeter les requêtes dont le timestamp dépasse 60 secondes
        if (abs(time() - (int) $timestamp) > 60) {
            return false;
        }

        // Le client_id envoyé doit correspondre au nôtre
        if ($clientId !== $this->clientId) {
            return false;
        }

        $expected = hash_hmac('sha256', $this->clientId . ':' . $timestamp . ':' . $rawBody, $this->clientSecretRaw);

        return hash_equals($expected, $received);
    }

    /**
     * Teste la joignabilité d'une instance KronoConnect sans authentification.
     * Utilisé par le wizard (étape 2) et le tableau de bord (statut temps réel).
     *
     * @param string|null $url URL à tester ; si null, utilise la config courante
     * @return array{online: bool, version: string, error?: string}
     */
    public function ping(?string $url = null): array
    {
        $base = ($url !== null && trim($url) !== '') ? rtrim($url, '/') : $this->url;
        $fullUrl = $base . '/api/v1/ping';

        if (!function_exists('curl_init')) {
            return ['online' => false, 'version' => '', 'error' => 'curl n\'est pas disponible.'];
        }

        $ch = curl_init($fullUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => $this->sslVerify,
            CURLOPT_SSL_VERIFYHOST => $this->sslVerify ? 2 : 0,
        ]);

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($errno !== 0) {
            return ['online' => false, 'version' => '', 'error' => "Erreur réseau: $curlError"];
        }

        if ($raw === false) {
            return ['online' => false, 'version' => '', 'error' => 'Hôte inaccessible.'];
        }

        $data = json_decode($raw, true);

        if (!is_array($data) || ($data['status'] ?? '') !== 'ok') {
            $snippet = mb_substr(trim((string)$raw), 0, 100);
            return [
                'online' => false, 
                'ok'     => false,
                'version' => '', 
                'error' => "Réponse inattendue (HTTP $httpCode) : " . ($snippet ?: 'vide')
            ];
        }

        return [
            'online'  => true, 
            'ok'      => true,
            'version' => $data['version'] ?? '',
            'identity'=> $data['identity'] ?? []
        ];
    }

    /**
     * Vérifie qu'un triplet (url, client_id, client_secret) est valide
     * en effectuant un appel HMAC signé vers GET {url}/api/v1/ping.
     * Utilisé par le wizard (étape 3 — vérification des clés).
     */
    public function testCredentials(string $url, string $clientId, string $secret): bool
    {
        if (!function_exists('curl_init')) {
            return false;
        }

        $base      = rtrim($url, '/');
        $timestamp = time();
        $body      = '';
        $payload   = $clientId . ':' . $timestamp . ':' . $body;
        $signature = hash_hmac('sha256', $payload, $secret);

        $ch = curl_init($base . '/api/v1/ping');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => $this->sslVerify,
            CURLOPT_SSL_VERIFYHOST => $this->sslVerify ? 2 : 0,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-Client-ID: ' . $clientId,
                'X-Timestamp: ' . $timestamp,
                'X-Signature: ' . $signature,
            ],
        ]);

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            return false;
        }

        return $httpCode >= 200 && $httpCode < 300;
    }

    // ── Helpers privés ────────────────────────────────────────────────────

    /**
     * Exécute une requête HTTP signée HMAC vers KronoConnect.
     * Primitive partagée entre services internes (NotificationService, etc.).
     *
     * @param string $method  GET ou POST
     * @param string $path    Chemin (ex: /api/token)
     * @param string $body    Corps JSON (vide pour GET)
     * @param int    $timeout Timeout cURL en secondes (défaut 10)
     * @return array          Réponse décodée
     * @throws \RuntimeException en cas d'erreur réseau ou de réponse invalide
     */
    public function request(string $method, string $path, string $body = '', int $timeout = 10): array
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('KronoConnect : curl n\'est pas disponible.');
        }

        $timestamp = time();
        $payload   = $this->clientId . ':' . $timestamp . ':' . $body;
        $signature = hash_hmac('sha256', $payload, $this->clientSecretRaw);

        $headers = [
            'Content-Type: application/json',
            'X-Client-ID: ' . $this->clientId,
            'X-Timestamp: ' . $timestamp,
            'X-Signature: ' . $signature,
        ];

        $ch = curl_init($this->url . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min($timeout, 5),
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => $this->sslVerify,
            CURLOPT_SSL_VERIFYHOST => $this->sslVerify ? 2 : 0,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_CUSTOMREQUEST  => $method,
        ]);

        if ($method === 'POST' && $body) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            throw new \RuntimeException('KronoConnect : impossible de joindre le serveur SSO.');
        }

        if ($raw === false) {
            throw new \RuntimeException('KronoConnect : impossible de joindre le serveur SSO.');
        }

        $data = json_decode($raw, true);

        if (!is_array($data)) {
            \Krono\Core\Logger::error('KronoConnect raw response (debug)', [
                'http_code' => $httpCode,
                'raw'       => substr((string) $raw, 0, 500),
            ]);
            throw new \RuntimeException('KronoConnect : réponse invalide (JSON malformé).');
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $errCode = $data['error'] ?? 'unknown_error';
            throw new \RuntimeException('KronoConnect : erreur ' . $httpCode . ' — ' . $errCode);
        }

        return $data;
    }
}
