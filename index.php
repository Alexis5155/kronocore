<?php
declare(strict_types=1);

// ─── Constantes de chemins ─────────────────────────────────────────────────
define('ROOT_PATH',    __DIR__);
define('APP_PATH',     ROOT_PATH . '/app');
define('VIEW_PATH',    APP_PATH  . '/views');
define('CONFIG_PATH',  APP_PATH  . '/config');
define('STORAGE_PATH', ROOT_PATH . '/storage');

// ─── Autoloader PSR-4 maison ───────────────────────────────────────────────
// DOIT être le premier require, avant tout appel de classe
require_once APP_PATH . '/core/Autoloader.php';

$autoloader = new \Krono\Core\Autoloader();
$autoloader->register();

// Autoloader Composer (si présent)
if (file_exists(ROOT_PATH . '/vendor/autoload.php')) {
    require_once ROOT_PATH . '/vendor/autoload.php';
}

// ─── Helpers globaux (après l'autoloader) ─────────────────────────────────
require_once APP_PATH . '/core/helpers.php';

// ─── Gestion des erreurs PHP (avant tout le reste) ────────────────────────
$appConfigRaw = require CONFIG_PATH . '/app.php';
$appDebug     = ($appConfigRaw['debug'] ?? false) === true;

if ($appDebug) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

date_default_timezone_set($appConfigRaw['timezone'] ?? 'Europe/Paris');

// ─── Handlers globaux (erreurs PHP → exceptions, exceptions → ErrorController)
// On convertit les erreurs PHP réelles (E_ERROR, E_WARNING, etc.) en exceptions
// pour que set_exception_handler puisse les capturer de façon uniforme.
// Les erreurs supprimées par @ ou exclues de error_reporting() sont ignorées.
set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new \ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function (\Throwable $e) use ($appDebug): void {
    try {
        \Krono\Core\Logger::error('Uncaught: ' . $e->getMessage(), [
            'file'  => $e->getFile(),
            'line'  => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);
    } catch (\Throwable $_) {
        // Logger HS → on continue avec le rendu d'erreur
    }

    if (!headers_sent()) {
        http_response_code(500);
    }

    $msg = $appDebug ? $e->getMessage() : '';

    try {
        (new \Krono\Controllers\ErrorController())->show(500, $msg);
    } catch (\Throwable $_) {
        // Dernier filet : ErrorController inutilisable (ex: BDD HS sur une page
        // qui en dépend). On émet une réponse minimale plutôt qu'un écran blanc.
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">'
            . '<title>Erreur 500</title></head><body>'
            . '<h1>500 — Erreur serveur</h1>'
            . ($msg ? '<p>' . htmlspecialchars($msg) . '</p>' : '')
            . '</body></html>';
    }
});

// ─── Headers de sécurité (avant tout output) ──────────────────────────────
\Krono\Core\Security::sendSecurityHeaders();

// ─── Session sécurisée ─────────────────────────────────────────────────────
\Krono\Core\Session::start();

// ── Vérification installation ─────────────────────────────────────────────
$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$basePath   = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');

$_localUri  = ($basePath !== '' && str_starts_with($requestUri, $basePath))
              ? substr($requestUri, strlen($basePath))
              : $requestUri;
$isInstall  = str_starts_with($_localUri, '/install');

if (!file_exists(ROOT_PATH . '/install/install.lock') && !$isInstall) {
    header('Location: ' . $basePath . '/install/');
    exit;
}

// ─── Vérification "Remember Me" ────────────────────────────────────────────
if (!\Krono\Core\Session::isLoggedIn()) {
    $kcFile = CONFIG_PATH . '/kronoconnect.php';
    $kcConfig = file_exists($kcFile) ? require $kcFile : [];
    $ssoEnabled = ($kcConfig['enabled'] ?? false);

    // On n'utilise le cookie Remember Me QUE si le SSO est désactivé.
    // Si le SSO est actif, on veut systématiquement repasser par KronoConnect
    // une fois que la session a expiré.
    if (!$ssoEnabled) {
        $cookieName = $appConfigRaw['remember_me']['cookie_name'] ?? 'krono_remember';
        if (!empty($_COOKIE[$cookieName])) {
            $userModel = new \Krono\Models\UserModel();
            $user = $userModel->findByRememberToken($_COOKIE[$cookieName]);
            if ($user && $user['status'] === 'actif') {
                \Krono\Core\Session::login($user);
            } else {
                // Token invalide → supprime le cookie
                setcookie($cookieName, '', time() - 3600, '/');
            }
        }
    }
}

// ─── Chargement du module applicatif ───────────────────────────────────────
// Ne lève jamais d'exception : si le module est absent, le core fonctionne seul.
\Krono\Core\ModuleLoader::init();

if ($appDebug && \Krono\Core\ModuleLoader::error()) {
    error_log('[ModuleLoader] ' . \Krono\Core\ModuleLoader::error());
}

// ─── Hook : bootstrap terminé ──────────────────────────────────────────────
\Krono\Core\EventEmitter::emit('app.boot', []);

// ─── Routeur ───────────────────────────────────────────────────────────────
$router = new \Krono\Core\Router();
require CONFIG_PATH . '/routes.php';
$router->dispatch();