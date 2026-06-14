<?php
/**
 * Déclaration de toutes les routes KronoCore.
 * $router est injecté depuis index.php.
 */

use Krono\Controllers\AuthController;
use Krono\Controllers\DashboardController;
use Krono\Controllers\AdminController;
use Krono\Controllers\UpdateController;

// ── Chargement des routes du module ───────────────────────────────────────
// Chargées en premier pour qu'une route module l'emporte sur la route core
// éventuellement dupliquée (premier match gagne dans le Router).
\Krono\Core\ModuleLoader::loadRoutes($router);

// ── Authentification (publique) ───────────────────────────────────────────
$router->get('/login',           [AuthController::class, 'showLogin']);
$router->post('/login',          [AuthController::class, 'login']);
$router->post('/logout',         [AuthController::class, 'logout']);
$router->get('/register',        [AuthController::class, 'showRegister']);
$router->post('/register',       [AuthController::class, 'register']);
$router->post('/verify-code',    [AuthController::class, 'verifyCode']);
$router->get('/reset-password',  [AuthController::class, 'showReset']);
$router->post('/reset-password', [AuthController::class, 'sendReset']);
$router->get('/reset-password/{token}',  [AuthController::class, 'showNewPassword']);
$router->post('/reset-password/{token}', [AuthController::class, 'saveNewPassword']);

$router->get('/captcha/image',   [AuthController::class, 'captchaImage']);
$router->get('/public/logo',     [\Krono\Controllers\FileController::class, 'publicLogo']);

// ── KronoConnect SSO ─────────────────────────────────────────────────────
$router->get('/auth/callback',         [AuthController::class, 'callback']);
$router->get('/kronoconnect/manifest', [AuthController::class, 'manifest']);
$router->post('/kronoconnect/logout',  [AuthController::class, 'ssoLogoutCallback']);
$router->post('/kronoconnect/disconnect', [AuthController::class, 'ssoDisconnectCallback']);

// ── Zone authentifiée ─────────────────────────────────────────────────────
$router->group(['prefix' => '', 'middleware' => ['auth']], function ($router) {

    $router->get('/',          [DashboardController::class, 'index']);
    $router->get('/dashboard', [DashboardController::class, 'index']);
    $router->get('/profile',   [\Krono\Controllers\UserController::class, 'showProfile']);
    $router->post('/profile',  [\Krono\Controllers\UserController::class, 'updateProfile']);
    $router->get('/profile/theme', [\Krono\Controllers\UserController::class, 'updateTheme']);
    $router->get('/api/search',    [\Krono\Controllers\SearchController::class, 'search']);

    
    // Fichiers (générique)
    $router->get('/file/{uuid}', [\Krono\Controllers\FileController::class, 'download']);
    
    // Notifications — page historique + endpoints polling unifiés (dual-mode SSO/local).
    $router->get('/notifications',                [\Krono\Controllers\NotificationController::class, 'index']);
    $router->get('/api/notifications/poll',       [\Krono\Controllers\NotificationPollController::class, 'poll']);
    $router->post('/api/notifications/poll/read', [\Krono\Controllers\NotificationPollController::class, 'markRead']);

    // ── Zone admin ────────────────────────────────────────────────────
    $router->group(['prefix' => '/admin', 'middleware' => ['admin']], function ($router) {

        $router->get('',        [AdminController::class, 'index']);
        $router->get('/module', [\Krono\Controllers\AdminModuleController::class, 'index']);

        // Utilisateurs
        $router->get('/users',               [\Krono\Controllers\AdminUserController::class, 'users']);
        $router->get('/users/search',        [\Krono\Controllers\AdminUserController::class, 'searchUsers']);
        $router->get('/users/create',        [\Krono\Controllers\AdminUserController::class, 'createUser']);
        $router->post('/users/create',       [\Krono\Controllers\AdminUserController::class, 'storeUser']);
        $router->get('/users/edit/{id}',     [\Krono\Controllers\AdminUserController::class, 'editUser']);
        $router->post('/users/edit/{id}',    [\Krono\Controllers\AdminUserController::class, 'updateUser']);
        $router->post('/users/{id}/toggle',  [\Krono\Controllers\AdminUserController::class, 'toggleUser']);
        $router->post('/users/{id}/delete',  [\Krono\Controllers\AdminUserController::class, 'deleteUser']);

        // Approbations
        $router->post('/users/{id}/approve', [\Krono\Controllers\AdminUserController::class, 'approveUser']);
        $router->post('/users/{id}/reject',  [\Krono\Controllers\AdminUserController::class, 'rejectUser']);

        // Services
        $router->get('/services',              [\Krono\Controllers\AdminServiceController::class, 'services']);
        $router->post('/services',             [\Krono\Controllers\AdminServiceController::class, 'storeService']);
        $router->post('/services/{id}/delete', [\Krono\Controllers\AdminServiceController::class, 'deleteService']);

        // Rôles et Permissions (RBAC)
        $router->get('/roles',               [\Krono\Controllers\RoleController::class, 'index']);
        $router->get('/roles/create',        [\Krono\Controllers\RoleController::class, 'create']);
        $router->post('/roles/create',       [\Krono\Controllers\RoleController::class, 'store']);
        $router->get('/roles/edit/{id}',     [\Krono\Controllers\RoleController::class, 'edit']);
        $router->post('/roles/edit/{id}',    [\Krono\Controllers\RoleController::class, 'update']);
        $router->post('/roles/{id}/delete',  [\Krono\Controllers\RoleController::class, 'delete']);
        $router->post('/roles/edit/{id}/permissions', [\Krono\Controllers\RoleController::class, 'togglePermission']);
        $router->post('/roles/edit/{id}/users',    [\Krono\Controllers\RoleController::class, 'updateUsers']);

        // Paramètres et Logs
        $router->get('/settings',             [\Krono\Controllers\AdminSettingsController::class, 'settings']);
        $router->post('/settings',            [\Krono\Controllers\AdminSettingsController::class, 'saveSettings']);
        $router->post('/settings/db',         [\Krono\Controllers\AdminSettingsController::class, 'saveDatabase']);
        $router->get('/settings/db/export',   [\Krono\Controllers\AdminSettingsController::class, 'exportDatabase']);
        $router->post('/settings/test-email', [\Krono\Controllers\AdminSettingsController::class, 'testEmail']);
        $router->post('/migrations/run',      [\Krono\Controllers\AdminSettingsController::class, 'runMigrations']);

        $router->get('/kronoconnect/setup/start',       [\Krono\Controllers\KronoConnectSetupController::class, 'start']);
        $router->get('/kronoconnect/setup/callback',    [\Krono\Controllers\KronoConnectSetupController::class, 'callback']);
        $router->post('/kronoconnect/setup/callback',   [\Krono\Controllers\KronoConnectSetupController::class, 'callback']);
        $router->get('/kronoconnect/setup/status',      [\Krono\Controllers\KronoConnectSetupController::class, 'status']);

        // KronoConnect — gestion post-setup
        $router->get('/settings/kronoconnect/ping',              [\Krono\Controllers\AdminKronoConnectController::class, 'kronoconnectPing']);
        $router->post('/settings/kronoconnect/save',             [\Krono\Controllers\AdminKronoConnectController::class, 'kronoconnectUpdateSecret']);
        $router->post('/settings/kronoconnect/disable',          [\Krono\Controllers\AdminKronoConnectController::class, 'kronoconnectDisable']);
        $router->post('/settings/kronoconnect/sync-permissions', [\Krono\Controllers\AdminKronoConnectController::class, 'kronoconnectSyncPermissions']);

        // Journal
        $router->get('/logs', [AdminController::class, 'logs']);

        // ── Mises à jour (super_admin uniquement, via AJAX dans Settings) ────────
        $router->post('/updates/check',    [UpdateController::class, 'check']);
        $router->post('/updates/download', [UpdateController::class, 'download']);
        $router->post('/updates/apply',    [UpdateController::class, 'apply']);
        $router->get('/updates/history',   [UpdateController::class, 'history']);
    });
});