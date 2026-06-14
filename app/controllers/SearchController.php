<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\Session;
use Krono\Services\PermissionService;
use Krono\Core\ModuleLoader;
use Krono\Core\EventEmitter;

/**
 * Contrôleur pour la recherche globale.
 */
class SearchController extends BaseController
{
    /**
     * GET /api/search
     * Recherche dynamique dans les menus et pages disponibles.
     */
    public function search(): void
    {
        $this->requireAuth();

        $query = mb_strtolower(trim($this->getGet('q', '')));
        if ($query === '') {
            $this->json([]);
        }

        $results = [];

        // 1. Pages statiques du Core
        $corePages = [
            ['label' => 'Tableau de bord', 'href' => '/dashboard', 'icon' => 'bi-grid-1x2-fill', 'perm' => 'any'],
            ['label' => 'Mon profil', 'href' => '/profile', 'icon' => 'bi-person-circle', 'perm' => 'any'],
            ['label' => 'Notifications', 'href' => '/notifications', 'icon' => 'bi-bell', 'perm' => 'any'],
        ];

        // 2. Pages d'Administration
        $adminPages = [
            ['label' => 'Administration', 'href' => '/admin', 'icon' => 'bi-speedometer2', 'perm' => 'any'],
            ['label' => 'Utilisateurs', 'href' => '/admin/users', 'icon' => 'bi-people-fill', 'perm' => 'users.view'],
            ['label' => 'Rôles & Permissions', 'href' => '/admin/roles', 'icon' => 'bi-shield-lock', 'perm' => 'roles.manage'],
            ['label' => 'Paramètres', 'href' => '/admin/settings', 'icon' => 'bi-gear-fill', 'perm' => 'settings.manage'],
            ['label' => 'Journal d\'audit', 'href' => '/admin/logs', 'icon' => 'bi-journal-text', 'perm' => 'logs.view'],
            ['label' => 'État du Module', 'href' => '/admin/module', 'icon' => 'bi-puzzle-fill', 'perm' => 'any'],
        ];

        // 3. Pages du Module applicatif
        $modulePages = ModuleLoader::get('sidebar') ?? [];

        // Fusion et filtrage par recherche statique + permissions
        $allSearchable = array_merge($corePages, $adminPages, $modulePages);

        foreach ($allSearchable as $item) {
            if (isset($item['section'])) continue;
            
            $label = $item['label'] ?? '';
            $href  = $item['href'] ?? '';
            $perm  = $item['permission'] ?? $item['perm'] ?? 'any';

            if ($perm !== 'any' && !Session::hasPermission($perm)) {
                continue;
            }

            if (mb_strpos(mb_strtolower($label), $query) !== false) {
                $results[] = [
                    'label' => $label,
                    'href'  => url($href),
                    'icon'  => $item['icon'] ?? 'bi-file-earmark',
                    'category' => $this->getCategory($href)
                ];
            }
        }

        // 4. Recherche profonde en base de données (Utilisateurs et Rôles)
        // -> Uniquement si on n'est PAS en mode SSO strict pour ces entités.
        $kcConfig = file_exists(CONFIG_PATH . '/kronoconnect.php') ? require CONFIG_PATH . '/kronoconnect.php' : [];
        $isSso    = (bool) ($kcConfig['enabled'] ?? false);

        if (!$isSso) {
            $likeQuery = '%' . $query . '%';
            $db = \Krono\Core\Database::getInstance();

            if (Session::hasPermission('users.view')) {
                $userTable = $db->t('users');
                $stmt = $db->query(
                    "SELECT id, prenom, nom, email FROM {$userTable} WHERE nom LIKE :q1 OR prenom LIKE :q2 OR email LIKE :q3 LIMIT 5",
                    ['q1' => $likeQuery, 'q2' => $likeQuery, 'q3' => $likeQuery]
                );
                foreach ($stmt->fetchAll() as $u) {
                    $name = trim(($u['prenom'] ?? '') . ' ' . ($u['nom'] ?? ''));
                    $results[] = [
                        'label' => $name . ' (' . $u['email'] . ')',
                        'href'  => url('/admin/users?q=' . urlencode($name)),
                        'icon'  => 'bi-person',
                        'category' => 'Utilisateurs'
                    ];
                }
            }

            if (Session::hasPermission('roles.manage')) {
                $roleTable = $db->t('roles');
                $stmt = $db->query(
                    "SELECT id, name FROM {$roleTable} WHERE name LIKE :q LIMIT 3",
                    ['q' => $likeQuery]
                );
                foreach ($stmt->fetchAll() as $r) {
                    $results[] = [
                        'label' => $r['name'],
                        'href'  => url('/admin/roles/edit/' . $r['id']),
                        'icon'  => 'bi-shield-check',
                        'category' => 'Rôles'
                    ];
                }
            }
        }

        if (Session::hasPermission('settings.manage')) {
            // Sous-rubriques des paramètres avec mots-clés
            $settingsSub = [
                ['label' => 'Paramètres - Identité & Thème', 'href' => '/admin/settings#identite', 'icon' => 'bi-palette', 'keys' => 'couleur theme personnalisation logo visuel'],
                ['label' => 'Paramètres - Connexion & Inscription', 'href' => '/admin/settings#connexion', 'icon' => 'bi-door-open', 'keys' => 'connexion inscription compte'],
                ['label' => 'Paramètres - Captcha', 'href' => '/admin/settings#captcha', 'icon' => 'bi-shield-check', 'keys' => 'captcha recaptcha hcaptcha turnstile robot securite'],
                ['label' => 'Paramètres - Email SMTP', 'href' => '/admin/settings#smtp', 'icon' => 'bi-envelope-at', 'keys' => 'email smtp mail messagerie'],
                ['label' => 'Paramètres - Mises à jour', 'href' => '/admin/settings#updates', 'icon' => 'bi-cloud-download', 'keys' => 'mise a jour update version'],
                ['label' => 'Paramètres - Base de données', 'href' => '/admin/settings#bdd', 'icon' => 'bi-database-gear', 'keys' => 'base de donnees bdd database sql'],
                ['label' => 'Paramètres - Migrations', 'href' => '/admin/settings#migrations', 'icon' => 'bi-database-fill-up', 'keys' => 'migration sql schema'],
                ['label' => 'Paramètres - KronoConnect (SSO)', 'href' => '/admin/settings#kronoconnect', 'icon' => 'bi-diagram-3', 'keys' => 'kronoconnect sso authentification webhook api']
            ];
            
            foreach ($settingsSub as $item) {
                $searchableText = mb_strtolower($item['label'] . ' ' . $item['keys']);
                if (mb_strpos($searchableText, $query) !== false) {
                    $results[] = [
                        'label' => $item['label'],
                        'href'  => url($item['href']),
                        'icon'  => $item['icon'],
                        'category' => 'Administration'
                    ];
                }
            }
        }

        // 5. Hook pour les modules (Deep search)
        // Les modules peuvent écouter 'search.global' et ajouter des résultats à l'objet contextuel
        $searchContext = new \stdClass();
        $searchContext->query = $query;
        $searchContext->results = [];

        EventEmitter::emit('search.global', $searchContext);

        if (!empty($searchContext->results)) {
            $results = array_merge($results, $searchContext->results);
        }

        // Limiter pour la fluidité (garder les pages d'abord, puis limiter l'ensemble)
        $this->json(array_slice($results, 0, 15));
    }

    private function getCategory(string $href): string
    {
        if (str_starts_with($href, '/admin')) return 'Administration';
        if (in_array($href, ['/dashboard', '/profile', '/notifications'])) return 'Application';
        return 'Module';
    }
}
