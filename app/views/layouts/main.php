<?php
/**
 * Layout principal — topbar + sidebar + contenu + footer
 * Variables disponibles : $appConfig, $currentUser, $content,
 *                         $pageTitle, $sidebarLinks, $breadcrumb
 */
// Charge les métadonnées du module
$moduleData = json_decode(@file_get_contents(ROOT_PATH . '/app/module/module.json'), true) ?: [];

$appName    = $moduleData['name']       ?? 'Krono';
$moduleName = ''; // Pas d'affichage du nom du module (icône suffit)
$version    = $moduleData['version']    ?? '1.0.0';
$moduleIcon = $moduleData['icon'] ?? 'bi-cube';

// Charge le nom de l'application et de la collectivité depuis les settings
try {
    $adminModel = new \Krono\Models\AdminModel();
    $settings = $adminModel->getSettings();
    $applicationName = $settings['app_name'] ?? 'KronoCore';
    $collectivite = $settings['collectivite'] ?? 'Ma Mairie';
} catch (\Throwable) {
    $applicationName = 'KronoCore';
    $collectivite = 'Ma Mairie';
}
$userName   = trim(($currentUser['prenom'] ?? '') . ' ' . ($currentUser['nom'] ?? ''));
$userRole   = $currentUser['role'] ?? 'user';
$initiales  = strtoupper(
    substr($currentUser['prenom'] ?? 'U', 0, 1) .
    substr($currentUser['nom']    ?? '',  0, 1)
);

$moduleSidebar = \Krono\Core\ModuleLoader::get('sidebar') ?? [];

// Liens sidebar par défaut — surchargés par chaque module via $sidebarLinks
$navLinks = $sidebarLinks ?? [
    'main' => array_merge([
        ['href' => '/dashboard', 'icon' => 'bi-grid-1x2-fill', 'label' => 'Tableau de bord'],
    ], $moduleSidebar),
    'admin' => [
        // L'accueil admin est accessible si on a au moins une permission
        ['href' => '/admin',          'icon' => 'bi-speedometer2',   'label' => 'Administration', 'permission' => 'any'],
        ['href' => '/admin/users',    'icon' => 'bi-people-fill',    'label' => 'Utilisateurs',   'permission' => 'users.view'],
        ['href' => '/admin/services', 'icon' => 'bi-building-fill',  'label' => 'Services',       'permission' => 'users.view', 'feature' => 'services'],
        ['href' => '/admin/roles',    'icon' => 'bi-shield-lock',    'label' => 'Rôles',          'permission' => 'roles.manage'],
        ['href' => '/admin/settings', 'icon' => 'bi-gear-fill',      'label' => 'Paramètres',     'permission' => 'settings.manage'],
        ['href' => '/admin/logs',     'icon' => 'bi-journal-text',   'label' => 'Journal',        'permission' => 'logs.view'],
    ],
];

$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$_basePath  = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$currentPath = ($_basePath !== '' && str_starts_with($requestUri, $_basePath))
               ? substr($requestUri, strlen($_basePath))
               : $requestUri;
if ($currentPath === '') $currentPath = '/';

// Détermine l'item de sidebar actif (best-match : href le plus long qui préfixe
// le chemin courant). Compatible nativement avec les onglets injectés par les
// modules — aucune config requise côté contrôleur.
$activeHref = null;
$activeLen  = -1;
foreach (array_merge($navLinks['main'] ?? [], $navLinks['admin'] ?? []) as $l) {
    if (!isset($l['href'])) continue;
    $h = $l['href'];
    $matches = ($currentPath === $h) || str_starts_with($currentPath, rtrim($h, '/') . '/');
    if ($matches && strlen($h) > $activeLen) {
        $activeHref = $h;
        $activeLen  = strlen($h);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= \Krono\Core\Security::csrfToken() ?>">
    <script>
        window.KRONO_BASE_URL = '<?= rtrim(url('/'), '/') ?>';
        (function() {
            const theme = '<?= e($currentUser['theme'] ?? 'system') ?>';
            const html = document.documentElement;
            html.setAttribute('data-user-theme', theme);
            if (theme === 'system') {
                const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                html.setAttribute('data-theme', systemTheme);
            } else {
                html.setAttribute('data-theme', theme);
            }
        })();
    </script>
    <title><?= e($pageTitle ?? 'Tableau de bord') ?> — <?= e($moduleName ?: $appName) ?></title>
    <link rel="icon" href="<?= asset('images/favicon.ico') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@100..900&display=swap" rel="stylesheet">
    <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@400,500,700,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('styles/krono-variables.css') ?>?v=2.0">
    <link rel="stylesheet" href="<?= asset('styles/krono-components.css') ?>?v=2.0">
    <link rel="stylesheet" href="<?= asset('styles/krono-layout.css') ?>?v=2.1">
    <link rel="stylesheet" href="<?= asset('styles/krono-animations.css') ?>?v=2.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php if (!empty($settings['primary_color'])): 
        $primary = $settings['primary_color'];
        [$r, $g, $b] = hexToRgb($primary);
        
        $primaryLight = colorMix($primary, '#ffffff', 8); 
        $primarySecondary = colorMix($primary, '#ffffff', 80);
        $primaryHover = adjustBrightness($primary, -12);
        
        // Calculs pour la sidebar
        $sidebarBgDark = colorMix($primary, '#000000', 8);
    ?>
    <style>
        :root {
            --krono-accent: <?= $primary ?>;
            --krono-accent-rgb: <?= $r ?>, <?= $g ?>, <?= $b ?>;
            --krono-accent-hover: <?= $primaryHover ?>;
            --krono-accent-light: <?= $primaryLight ?>;
            
            /* Sidebar Mode Jour : Claire */
            --krono-sidebar-bg: rgba(255, 255, 255, 0.65);
            --krono-sidebar-text: #1a1f36;
            --krono-sidebar-border: rgba(0, 0, 0, 0.08);
            
            --krono-accent-gradient: linear-gradient(135deg, <?= $primary ?>, <?= $primarySecondary ?>);
            --krono-glass-shadow: 0 8px 32px rgba(<?= $r ?>, <?= $g ?>, <?= $b ?>, 0.12), 0 2px 8px rgba(0,0,0,0.06);
        }

        [data-theme="dark"] {
            /* Version sombre de l'accentuation (translucide au lieu de opaque claire) */
            --krono-accent-light: rgba(<?= $r ?>, <?= $g ?>, <?= $b ?>, 0.12);
            
            /* Sidebar Mode Nuit : Sombre teintée */
            --krono-sidebar-bg: rgba(<?= hexToRgb($sidebarBgDark)[0] ?>, <?= hexToRgb($sidebarBgDark)[1] ?>, <?= hexToRgb($sidebarBgDark)[2] ?>, 0.85);
            --krono-sidebar-text: rgba(255, 255, 255, 0.8);
            --krono-sidebar-border: rgba(255, 255, 255, 0.08);
            
            /* Ombre neutre en mode nuit (plus professionnelle et moins fantaisiste) */
            --krono-glass-shadow: 0 12px 48px rgba(0, 0, 0, 0.50);
        }
    </style>
    <?php endif; ?>
</head>
<body>

<div class="krono-app">
    <!-- Blobs décoratifs pour le Glassmorphisme -->
    <div class="glass-blob glass-blob--1"></div>
    <div class="glass-blob glass-blob--2"></div>
    <div class="glass-blob glass-blob--3"></div>
    <div class="glass-blob glass-blob--4"></div>

    <!-- ══ SIDEBAR ══════════════════════════════════════════════ -->
    <aside class="krono-sidebar" id="sidebar" role="navigation" aria-label="Navigation principale">

        <!-- Logo -->
        <a href="<?= url('/dashboard') ?>" class="sidebar-logo">
            <div class="sidebar-logo__icon">
                <i class="bi <?= $moduleIcon ?>"></i>
            </div>
            <div class="sidebar-logo__text">
                <div class="sidebar-logo__name"><?= e($applicationName) ?></div>
                <div class="sidebar-logo__module"><?= e($collectivite) ?></div>
            </div>
        </a>

        <!-- Navigation principale -->
        <nav class="sidebar-nav">

            <?php if (!empty($navLinks['main'])): ?>
            <div class="sidebar-section-title">Navigation</div>
            <?php foreach ($navLinks['main'] as $link):
                // Entrée de type séparateur/titre de section (clé "section" présente)
                if (isset($link['section'])) { ?>
                    <div class="sidebar-section-title" style="margin-top:.75rem;"><?= e($link['section']) ?></div>
                <?php continue; }

                // Vérification de la permission (particulièrement utile pour les liens injectés par les modules)
                $perm = $link['permission'] ?? null;
                if ($perm && $perm !== 'any' && !can($perm)) {
                    continue;
                }
                $isActive = ($link['href'] === $activeHref);
            ?>
                <a href="<?= url($link['href']) ?>"
                   class="krono-nav-item <?= $isActive ? 'active' : '' ?>">
                    <i class="bi <?= e($link['icon']) ?>"></i>
                    <?= e($link['label']) ?>
                    <?php if (!empty($link['badge'])): ?>
                        <span class="nav-badge"><?= e($link['badge']) ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
            <?php endif; ?>

            <!-- Section admin (visible si au moins une permission) -->
            <?php
            $kcFile = CONFIG_PATH . '/kronoconnect.php';
            $kcConfig = file_exists($kcFile) ? require $kcFile : [];
            $kcEnabled = $kcConfig['enabled'] ?? false;

            $hasAnyAdminPerm = \Krono\Core\Session::hasRole('super_admin', 'admin') || !empty(\Krono\Core\Session::userPermissions());
            if (!empty($navLinks['admin']) && $hasAnyAdminPerm):
            ?>
            <div class="sidebar-section-title" style="margin-top:.5rem;">Administration</div>
            <?php foreach ($navLinks['admin'] as $link):
                // Vérification de la permission
                $perm = $link['permission'] ?? null;
                if ($perm && $perm !== 'any' && !can($perm)) {
                    continue; // L'utilisateur n'a pas le droit de voir ce lien
                }

                // Vérification de la fonctionnalité requise (feature)
                $feature = $link['feature'] ?? null;
                if ($feature && !(\Krono\Core\ModuleLoader::get('features')[$feature] ?? false)) {
                    continue;
                }

                // Cacher la gestion des utilisateurs, rôles et services si KronoConnect est activé
                if ($kcEnabled && in_array($link['href'], ['/admin/users', '/admin/roles', '/admin/services'])) {
                    continue;
                }

                $isActive = ($link['href'] === $activeHref);
            ?>
                <a href="<?= url($link['href']) ?>"
                   class="krono-nav-item <?= $isActive ? 'active' : '' ?>">
                    <i class="bi <?= e($link['icon']) ?>"></i>
                    <?= e($link['label']) ?>
                </a>
            <?php endforeach; ?>
            <?php endif; ?>

        </nav>

        <!-- Footer Sidebar avec bouton de bascule de thème -->
        <div class="sidebar-footer">
            <div class="theme-dropdown-container">
                <button type="button" 
                        class="theme-toggle-btn" 
                        id="sidebarThemeToggleBtn" 
                        data-url="<?= url('/profile/theme') ?>" 
                        data-csrf="<?= \Krono\Core\Security::csrfToken() ?>" 
                        title="Changer de thème">
                    <i class="bi bi-sun-fill theme-icon-sun"></i>
                    <i class="bi bi-moon-stars-fill theme-icon-moon"></i>
                </button>
                <div class="theme-dropdown-menu">
                    <button type="button" class="theme-dropdown-item" data-theme-val="light">
                        <i class="bi bi-sun-fill"></i> Clair
                    </button>
                    <button type="button" class="theme-dropdown-item" data-theme-val="dark">
                        <i class="bi bi-moon-stars-fill"></i> Sombre
                    </button>
                    <button type="button" class="theme-dropdown-item" data-theme-val="system">
                        <i class="bi bi-display"></i> Système
                    </button>
                </div>
            </div>
        </div>

    </aside>

    <!-- Overlay mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- ══ ZONE PRINCIPALE ══════════════════════════════════════ -->
    <div class="krono-main">

        <!-- Topbar -->
        <header class="krono-topbar">
            <div class="topbar-left">
                <!-- Hamburger mobile -->
                <button class="topbar-hamburger" id="hamburger" aria-label="Menu" aria-expanded="false">
                    <i class="bi bi-list"></i>
                </button>

                <!-- Titre de page -->
                <span class="topbar-page-title"><?= e($pageTitle ?? 'Tableau de bord') ?></span>
            </div>

            <div class="topbar-right">

                <!-- Recherche Globale -->
                <div class="krono-search-container">
                    <button type="button" class="topbar-icon-btn" id="btnToggleSearch" title="Rechercher (Ctrl+K)">
                        <i class="bi bi-search"></i>
                    </button>
                </div>

                <!-- Notifications -->
                <div style="position:relative;">
                    <button type="button" class="topbar-icon-btn" id="btnToggleNotifs" title="Notifications" style="margin-right:.5rem;">
                        <i class="bi bi-bell"></i>
                        <span class="krono-notif-badge" id="notifBadge" style="display:none;">0</span>
                    </button>
                </div>

                <!-- Chip utilisateur -->
                <?php
                    $kcFile = CONFIG_PATH . '/kronoconnect.php';
                    $kcConfig = file_exists($kcFile) ? require $kcFile : [];
                ?>
                <button type="button" id="btnToggleUser" class="topbar-user" title="Mon compte">
                    <div class="topbar-avatar"><?= e($initiales) ?></div>
                    <span class="topbar-user__name"><?= e($userName) ?></span>
                </button>

                <!-- Déconnexion rapide -->
                <form method="POST" action="<?= url('/logout') ?>" id="form-logout-topbar" style="margin:0;display:inline;">
                    <?= csrf() ?>
                    <button type="submit" class="topbar-icon-btn"
                            title="Se déconnecter"
                            data-confirm="Confirmer la déconnexion ?"
                            style="background:none;border:none;cursor:pointer;padding:0;">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>

            </div>
        </header>

        <!-- Notification Overlay -->
        <div class="krono-notif-overlay" id="notifOverlay">
            <div class="krono-notif-header">
                <div>
                    <div style="font-weight:700; font-size:.95rem; color:var(--krono-text);">Notifications</div>
                    <div style="font-size:.75rem; color:var(--krono-text-3);" id="notifCountText">0 non lue(s)</div>
                </div>
                <button type="button" class="btn-krono btn-krono--ghost btn-krono--sm" id="btnMarkAllRead" title="Tout marquer comme lu" style="padding:.3rem .5rem;">
                    <i class="bi bi-check2-all" style="font-size:1rem;"></i>
                </button>
            </div>
            <div class="krono-notif-body" id="notifList">
                <div style="padding:2rem; text-align:center; color:var(--krono-text-3); font-size:.85rem;">
                    <i class="bi bi-bell-slash" style="font-size:1.5rem; display:block; margin-bottom:.5rem; opacity:.5;"></i>
                    Aucune notification
                </div>
            </div>
            <div class="krono-notif-footer">
                <a href="<?= url('/notifications') ?>">Voir toutes mes notifications</a>
            </div>
        </div>

        <!-- User Profile Overlay -->
        <div class="krono-notif-overlay" id="userOverlay" style="width: 320px;">
            <div class="krono-notif-header" style="position: relative; flex-direction: column; justify-content: center; padding: 2rem 1rem 1.5rem; gap: 0.5rem; border-bottom: none;">
                <?php if ($kcConfig['enabled'] ?? false): ?>
                <div style="position: absolute; top: 0.75rem; right: 0.75rem; font-size: 0.65rem; background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 0.25rem 0.5rem; border-radius: 6px; font-weight: 600; display: flex; align-items: center; gap: 0.3rem;" title="Synchronisé avec KronoConnect">
                    <i class="bi bi-cloud-check-fill"></i> KronoConnect
                </div>
                <?php endif; ?>
                <div class="topbar-avatar" style="width: 72px; height: 72px; font-size: 2rem; margin-bottom: 0.5rem; box-shadow: var(--krono-glass-shadow);"><?= e($initiales) ?></div>
                <div style="font-weight: 800; font-size: 1.2rem; color: var(--krono-text); font-family: 'Cabinet Grotesk', sans-serif;"><?= e($userName) ?></div>
                <div style="font-size: 0.85rem; color: var(--krono-text-3); background: var(--krono-surface-3); padding: 0.25rem 0.75rem; border-radius: 50px; font-weight: 500;"><?= e($currentUser['email'] ?? '') ?></div>
                <div style="margin-top: 0.5rem; font-size: 0.75rem; background: var(--krono-accent-light); color: var(--krono-accent); padding: 0.3rem 0.8rem; border-radius: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;"><?= e($userRole === 'super_admin' ? 'Super Admin' : ucfirst($userRole)) ?></div>
            </div>
            <div class="krono-notif-body" style="padding: 0 1.5rem 1.5rem; display: flex; flex-direction: column; gap: 0.5rem;">
                <?php if ($kcConfig['enabled'] ?? false): ?>
                <a href="<?= e(rtrim($kcConfig['url'] ?? '', '/') . '/profile') ?>" target="_blank" rel="noopener noreferrer" class="btn-krono btn-krono--secondary" style="width: 100%; justify-content: center;">
                    <i class="bi bi-pencil-square" style="margin-right: 0.4rem;"></i> Éditer mon profil
                </a>
                <?php else: ?>
                <a href="<?= url('/profile') ?>" class="btn-krono btn-krono--secondary" style="width: 100%; justify-content: center;">
                    <i class="bi bi-person-fill" style="margin-right: 0.4rem;"></i> Éditer mon profil
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Contenu -->
        <main class="krono-content" id="main-content">
            <div class="krono-container">
                <!-- Breadcrumb (optionnel) -->
                <?php if (!empty($breadcrumb)): ?>
                <nav class="krono-breadcrumb" aria-label="Fil d'Ariane">
                    <a href="<?= url('/dashboard') ?>"><i class="bi bi-house-fill"></i></a>
                    <?php foreach ($breadcrumb as $crumb): ?>
                        <span class="krono-breadcrumb__sep"><i class="bi bi-chevron-right"></i></span>
                        <?php if (!empty($crumb['href'])): ?>
                            <a href="<?= url($crumb['href']) ?>"><?= e($crumb['label']) ?></a>
                        <?php else: ?>
                            <span class="krono-breadcrumb__current"><?= e($crumb['label']) ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
                <?php endif; ?>

                <!-- Vue injectée -->
                <?= $content ?>
            </div>
        </main>


        <!-- Modal de confirmation universelle -->
        <div class="krono-modal-backdrop" id="kronoConfirmModal">
            <div class="glass-card krono-modal-content">
                <div class="modal-icon-box modal-icon-box--warning" id="kConfirmIconBox">
                    <i class="bi bi-exclamation-triangle-fill" id="kConfirmIcon"></i>
                </div>
                <h3 class="modal-title" id="kConfirmTitle">Confirmation</h3>
                <p class="modal-text" id="kConfirmText">Êtes-vous sûr de vouloir continuer ?</p>
                <div class="modal-buttons">
                    <button type="button" class="btn-krono btn-krono--secondary" id="kConfirmCancel">Annuler</button>
                    <button type="button" class="btn-krono btn-krono--primary" id="kConfirmBtn">Confirmer</button>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="krono-footer">
            <div class="krono-container" style="display:flex; justify-content:space-between; align-items:center;">
                <div style="display: flex; align-items: center; gap: 0.5rem; opacity: 0.85;">
                    <i class="bi bi-github" style="color: var(--krono-text-3);"></i>
                    <a href="https://github.com/Alexis5155/kronocore" target="_blank" rel="noopener" style="font-weight: 600;">
                        <?= e($appName) ?>
                    </a>
                    <span style="opacity: 0.3;">•</span>
                    <i class="bi bi-shield-shaded" style="font-size: 0.8rem;"></i>
                    <a href="https://github.com/Alexis5155/kronocore/blob/main/LICENSE" target="_blank" rel="noopener" style="font-weight: 500; font-size: 0.7rem; letter-spacing: 0.5px;">AGPL-3.0 LICENSE</a>
                </div>
                <div style="display:flex; align-items:center; gap:.75rem;">
                    <a href="https://github.com/Alexis5155/kronocore" target="_blank" rel="noopener" style="text-decoration: none;">
                        <span class="krono-footer__version" title="Version KronoCore">
                            <i class="bi bi-hexagon-fill"></i>
                            v<?= e($appConfig['version'] ?? '0.0.1') ?>
                        </span>
                    </a>
                    <span class="krono-footer__version" title="Version du Module">
                        <i class="bi bi-puzzle-fill"></i>
                        v<?= e($version) ?>
                    </span>
                </div>
            </div>
        </footer>

    </div><!-- /krono-main -->

</div><!-- /krono-app -->

<!-- Recherche Globale (Overlay) -->
<div class="krono-search-overlay" id="searchOverlay" style="z-index: 10000;">
    <div class="krono-search-box">
        <div class="krono-search-input-wrapper">
            <i class="bi bi-search search-icon"></i>
            <input type="text" id="globalSearchInput" placeholder="Rechercher une page, un outil..." autocomplete="off">
            <div class="search-kbd">ESC</div>
        </div>
        <div class="krono-search-results" id="searchResults">
            <!-- Les résultats seront injectés ici -->
        </div>
    </div>
</div>

<!-- Modal de confirmation BDD (uniquement admin/settings) -->
<div class="krono-modal-backdrop" id="dbModal">
    <div class="glass-card krono-modal-content">
        <div class="modal-icon-box modal-icon-box--danger">
            <i class="bi bi-shield-lock-fill"></i>
        </div>
        <h3 class="modal-title">Validation requise</h3>
        <p class="modal-text">Entrez votre mot de passe administrateur pour confirmer la modification de la base de données.</p>
        <div class="form-group" style="margin-top: 1.5rem;">
            <input type="password" id="confirm_password_input" class="krono-input" placeholder="Votre mot de passe">
        </div>
        <div class="modal-buttons">
            <button type="button" class="btn-krono btn-krono--secondary" onclick="closeDbModal()">Annuler</button>
            <button type="button" class="btn-krono btn-krono--danger" onclick="submitDbForm()">Confirmer</button>
        </div>
    </div>
</div>

<!-- JS principal -->
<script src="<?= asset('scripts/krono-core.js') ?>?v=2.1"></script>

<script>
    // Injection des messages Flash du serveur en Toasts
    document.addEventListener('DOMContentLoaded', () => {
        const flashSuccess = <?= json_encode($flashSuccess ?? '') ?>;
        const flashError   = <?= json_encode($flashError ?? '') ?>;

        if (flashSuccess) {
            window.kronoToast({ message: flashSuccess, level: 'success', duration: 6000 });
        }
        if (flashError) {
            window.kronoToast({ message: flashError, level: 'danger', duration: 8000 });
        }
        <?php if (\Krono\Core\ModuleLoader::error()): ?>
        window.kronoToast({
            title: 'Erreur Système Module',
            message: <?= json_encode(e(\Krono\Core\ModuleLoader::error())) ?>,
            level: 'danger',
            duration: -1
        });
        <?php endif; ?>
        
        <?php
        $allMissing = array_merge($missingCoreDependencies ?? [], $missingModuleDependencies ?? []);
        if (!empty($allMissing) && can('settings.manage')):
        ?>
        window.kronoToast({
            title: 'Dépendances manquantes',
            message: <?= json_encode('Les dépendances suivantes sont requises mais absentes : ' . implode(', ', array_map('e', $allMissing))) ?>,
            level: 'danger',
            duration: -1
        });
        <?php endif; ?>
    });

    // Drapeau côté front : utile à d'autres modules (statut SSO).
    <?php
        $__kcFile   = CONFIG_PATH . '/kronoconnect.php';
        $__kcConfig = file_exists($__kcFile) ? require $__kcFile : [];
        $__kcOn     = (bool) ($__kcConfig['enabled'] ?? false);
    ?>
    window.kcSsoEnabled = <?= json_encode($__kcOn) ?>;
</script>


<script src="<?= asset('js/theme.js') ?>?v=2.0"></script>
</body>
</html>