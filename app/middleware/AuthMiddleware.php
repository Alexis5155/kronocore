<?php
declare(strict_types=1);

namespace Krono\Middleware;

use Krono\Core\Session;

/**
 * Vérifie que l'utilisateur est connecté.
 * Si non, redirige vers /login avec un message flash.
 * Si connecté mais marqué force_logout, invalide la session locale.
 */
class AuthMiddleware
{
    public function handle(): void
    {
        // ── Vérification Mode Maintenance ──────────────────────────────────
        $settings = \Krono\Core\Cache::remember('settings', 300, function() {
            return (new \Krono\Models\AdminModel())->getSettings();
        });

        if (!empty($settings['maintenance_mode']) && $settings['maintenance_mode'] === '1') {
            $isAdmin = Session::isLoggedIn() && Session::hasPermission('toggle.maintenance');
            if (!$isAdmin) {
                http_response_code(503);
                (new \Krono\Controllers\ErrorController())->show(503, 'Notre application municipale subit actuellement des opérations de maintenance. Merci de votre patience.');
                exit;
            }
        }

        if (!Session::isLoggedIn()) {
            Session::flash('error', 'Vous devez être connecté pour accéder à cette page.');

            $uri = $_SERVER['REQUEST_URI'] ?? '/dashboard';
            $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
            if ($basePath !== '' && str_starts_with($uri, $basePath)) {
                $uri = substr($uri, strlen($basePath));
            }
            $uri = '/' . ltrim($uri, '/');

            Session::set('intended_url', $uri);
            header('Location: ' . url('/login'));
            exit;
        }

        // Vérification du flag de déconnexion forcée (single logout back-channel KronoConnect)
        $kcFile = CONFIG_PATH . '/kronoconnect.php';
        $kcConfig = file_exists($kcFile) ? require $kcFile : [];
        if ($kcConfig['enabled'] ?? false) {
            $userId = Session::userId();
            if ($userId) {
                if ((new \Krono\Models\UserModel())->isForceLogoutSet($userId)) {
                    (new \Krono\Models\UserModel())->clearForceLogout($userId);
                    
                    // Détruit la session et le cookie remember me
                    $appConfig = require CONFIG_PATH . '/app.php';
                    $cookieName = $appConfig['remember_me']['cookie_name'] ?? 'krono_remember';
                    if (isset($_COOKIE[$cookieName])) {
                        setcookie($cookieName, '', time() - 3600, '/');
                    }

                    Session::logout();
                    Session::flash('error', 'Votre session a expiré ou vous avez été déconnecté depuis un autre service.');
                    header('Location: ' . url('/login'));
                    exit;
                }
            }
        }
    }
}