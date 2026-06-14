<?php
/** @var array $settings        Réglages clé => valeur (BDD) */
/** @var array $config          Config app (app.php) */
/** @var array $dbConfig        Config BDD (database.php) */
/** @var array $kcConfig        Config KronoConnect (kronoconnect.php) */
/** @var array $updateHistory   Historique des MAJ */
/** @var array $updateBackups   Liste des backups */
/** @var array $migrations      Statut des migrations SQL */

$kcEnabled  = !empty($kcConfig['enabled']);
$kcReady    = $kcEnabled && !empty($kcConfig['url']) && !empty($kcConfig['client_id']);

$s = fn($key, $default = '') => $settings[$key] ?? $default;
$currentVersion = $config['version'] ?? '1.0.0';
$moduleVersion = \Krono\Core\ModuleLoader::get('version') ?? 'Non installé';
$moduleName = \Krono\Core\ModuleLoader::get('display_name') ?? 'Module Inconnu';
$moduleRepo = \Krono\Core\ModuleLoader::get('update_repo') ?? '';
$moduleIcon = \Krono\Core\ModuleLoader::get('icon') ?? 'bi-puzzle';
?>

<style>
/* ── LAYOUT & TABS ────────────────────────────────────────── */
.settings-layout { display: flex; gap: 2rem; align-items: flex-start; }
.settings-sidebar { width: 280px; flex-shrink: 0; position: sticky; top: calc(var(--krono-topbar-height) + 2rem); }
.settings-content { flex: 1; min-width: 0; }

.settings-nav { display: flex; flex-direction: column; gap: 0.5rem; }
.settings-nav-btn {
    display: flex; align-items: center; gap: 0.75rem; padding: 0.85rem 1rem;
    border: none; background: transparent; color: var(--krono-text-2);
    font-size: 0.9rem; font-weight: 600; border-radius: var(--krono-radius);
    cursor: pointer; transition: all var(--krono-transition); text-align: left; width: 100%;
}
.settings-nav-btn i { font-size: 1.1rem; opacity: 0.7; }
.settings-nav-btn:hover { background: var(--krono-surface-3); color: var(--krono-accent); }
.settings-nav-btn.active { background: var(--krono-accent-light); color: var(--krono-accent); }
.settings-nav-btn.active i { opacity: 1; }

.settings-tab { display: none; animation: fadeInUp 0.4s ease both; }
.settings-tab.active { display: block; }

/* ── CARDS & SECTIONS ─────────────────────────────────────── */
.card-title-area { display: flex; gap: 1.25rem; align-items: center; margin-bottom: 2rem; }
.card-icon { 
    width: 48px; height: 48px; border-radius: 14px; background: var(--krono-accent-light); 
    color: var(--krono-accent); display: flex; align-items: center; justify-content: center; font-size: 1.5rem; flex-shrink: 0;
}
.card-title-area h3 { margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--krono-text); }
.card-title-area p { margin: 0.2rem 0 0; font-size: 0.85rem; color: var(--krono-text-3); }

/* ── VERSION BADGE ────────────────────────────────────────── */
.version-badge-card { margin-top: 0.75rem; padding: 0.6rem 1rem; display: flex; flex-direction: column; align-items: center; gap: 0.15rem; text-align: center; }
.version-label { font-size: 0.6rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--krono-text-3); }
.version-number { font-size: 0.95rem; font-weight: 900; color: var(--krono-accent); }

/* ── TOGGLES ──────────────────────────────────────────────── */
.settings-toggles { display: flex; flex-direction: column; gap: 0.5rem; }
.toggle-item { 
    display: flex; align-items: center; justify-content: space-between; padding: 1rem; 
    background: var(--krono-surface-2); border-radius: 12px; border: 1px solid var(--krono-border); transition: all 0.3s ease;
}
.toggle-info { display: flex; flex-direction: column; gap: 0.15rem; }
.toggle-title { font-size: 0.9rem; font-weight: 700; color: var(--krono-text); }
.toggle-desc { font-size: 0.8rem; color: var(--krono-text-3); }
.form-hint { font-size: 0.8rem; color: var(--krono-text-3); margin-top: 0.4rem; display: flex; align-items: center; gap: 0.4rem; opacity: 0.8; }

/* ── KRONOCONNECT ─────────────────────────────────────────── */
.kc-premium-card { 
    margin-top: 1.5rem; background: linear-gradient(135deg, #3b5fc0, #2d4fa8) !important; 
    border: none; color: white; overflow: hidden; position: relative;
}
.kc-premium-card::before {
    content: ''; position: absolute; top: -20%; right: -10%; width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%); pointer-events: none;
}
.kc-card-head { display: flex; align-items: center; gap: 1.25rem; margin-bottom: 1.5rem; }
.kc-icon { 
    width: 48px; height: 48px; border-radius: 14px; background: rgba(255,255,255,0.15); 
    color: #60a5fa; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; flex-shrink: 0;
}
.kc-title-box { display: flex; flex-direction: column; gap: 0.15rem; }
.kc-title-box h3 { margin: 0; color: white; font-size: 1.1rem; font-weight: 800; }
.kc-title-box p { margin: 0; font-size: 0.85rem; opacity: 0.8; }
.kc-header-row { display: flex; align-items: center; gap: 0.75rem; }
.kc-badge { background: rgba(255,255,255,0.2); padding: 0.15rem 0.5rem; border-radius: 6px; font-size: 0.6rem; font-weight: 800; }
.kc-switch { margin-left: auto; }
.kc-features-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 0; }
.kc-feature-card { background: rgba(255,255,255,0.08); padding: 1rem; border-radius: 12px; text-align: center; border: 1px solid rgba(255,255,255,0.1); }
.kc-feature-card i { font-size: 1.25rem; color: #93c5fd; display: block; margin-bottom: 0.5rem; }
.kc-feature-card h4 { font-size: 0.8rem; font-weight: 700; margin: 0 0 0.25rem; }
.kc-feature-card p { font-size: 0.7rem; opacity: 0.7; margin: 0; line-height: 1.3; }
.kc-expandable { max-height: 0; overflow: hidden; transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1); opacity: 0; }
.kc-expandable.is-visible { max-height: 500px; opacity: 1; margin-top: 1.5rem; }
.kc-divider { height: 1px; background: rgba(255,255,255,0.15); margin-bottom: 1.5rem; }
.kc-input { background: rgba(255,255,255,0.1) !important; border-color: rgba(255,255,255,0.2) !important; color: white !important; }
.kc-input::placeholder { color: rgba(255,255,255,0.4) !important; }

/* ── COLOR CUSTOMIZER REDESIGN ────────────────────────────── */
.color-customizer-container { margin-top: 1rem; }
.color-controls-bar { 
    display: flex; align-items: center; gap: 1.25rem; background: var(--krono-surface-2); 
    padding: 0.75rem 1.25rem; border-radius: 50px; border: 1px solid var(--krono-border);
    width: fit-content;
}
.picker-compact-wrapper { 
    position: relative; width: 32px; height: 32px; border-radius: 50%; overflow: hidden; 
    border: 2px solid white; box-shadow: 0 0 0 1px var(--krono-border-strong); flex-shrink: 0; cursor: pointer;
}
.picker-compact-wrapper input[type="color"] { 
    position: absolute; inset: -5px; width: 150%; height: 150%; cursor: pointer; border: none; padding: 0; 
}
.picker-dot { position: absolute; inset: 0; pointer-events: none; border-radius: 50%; box-shadow: inset 0 0 0 2px rgba(255,255,255,0.3); }

.swatches-row { display: flex; align-items: center; gap: 0.5rem; padding-right: 1.25rem; border-right: 1px solid var(--krono-border); }
.swatch-pill { width: 22px; height: 22px; border-radius: 6px; border: 1px solid rgba(0,0,0,0.1); flex-shrink: 0; transition: transform 0.2s; }
.swatch-pill:hover { transform: translateY(-2px); }
.swatch-pill--gradient { width: 36px; border-radius: 10px; }

.btn-reset-pill { 
    background: none; border: none; font-size: 0.65rem; font-weight: 800; color: var(--krono-text-3);
    cursor: pointer; display: flex; align-items: center; gap: 0.4rem; transition: all 0.2s; text-transform: uppercase;
}
.btn-reset-pill:hover { color: var(--krono-accent); transform: translateX(2px); }

/* Animated Preview Wrapper */
.color-visual-preview-wrap { 
    max-height: 0; opacity: 0; overflow: hidden; 
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    margin-top: 0;
}
.color-visual-preview-wrap.is-visible { 
    max-height: 800px; opacity: 1; margin-top: 1.25rem; 
}

.color-visual-preview { 
    background: var(--krono-surface-2); border: 1px solid var(--krono-border); 
    border-radius: var(--krono-radius-lg); padding: 1.25rem; overflow: hidden;
}

.quad-preview-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }
.preview-theme-box { 
    padding: 1.25rem; border-radius: 12px; border: 1px solid var(--krono-border); 
    display: flex; flex-direction: column; 
    box-shadow: 0 4px 12px rgba(0,0,0,0.02);
    position: relative; overflow: hidden;
    --krono-sidebar-active: rgba(var(--krono-accent-rgb), 0.1);
}
.preview-theme-box.initial-preview { background: var(--krono-surface-3); border-style: dashed; box-shadow: none; opacity: 0.85; }
.preview-theme-box.light-preview { background: var(--krono-surface); }
.preview-theme-box.dark-preview { background: #12151c; border-color: rgba(255,255,255,0.06); box-shadow: 0 8px 24px rgba(0,0,0,0.15); --krono-sidebar-active: rgba(var(--krono-accent-rgb), 0.2); }
.preview-theme-box.dark-preview .preview-label { color: rgba(255,255,255,0.4); }
.preview-theme-box.dark-preview .preview-logo-box { color: #e2e8f0; }

.preview-theme-box.sidebar-preview { 
    box-shadow: 0 4px 12px rgba(0,0,0,0.02); 
    border: 1px solid var(--krono-border);
    transition: all 0.3s ease;
    background: rgba(255, 255, 255, 0.75); /* Valeur initiale en clair */
}
.preview-theme-box.sidebar-preview .preview-label { 
    color: var(--krono-text-3); 
    margin-bottom: 0.75rem; 
}
[data-theme="dark"] .preview-theme-box.sidebar-preview {
    background: rgba(20, 25, 35, 0.85); /* Valeur initiale en sombre */
    border-color: rgba(255,255,255,0.08);
}
[data-theme="dark"] .preview-theme-box.sidebar-preview .preview-label {
    color: rgba(255, 255, 255, 0.4);
}

.preview-label { font-size: 0.6rem; font-weight: 800; text-transform: uppercase; color: var(--krono-text-3); letter-spacing: 0.5px; margin-bottom: 1rem; }
.preview-components { display: flex; flex-direction: column; gap: 0.85rem; align-items: flex-start; width: 100%; }

.preview-logo-box { display: flex; align-items: center; gap: 0.5rem; font-weight: 900; font-size: 0.9rem; color: var(--krono-text); }
.preview-logo-icon { 
    width: 32px; height: 32px; border-radius: 8px; 
    display: flex; align-items: center; justify-content: center; color: white; font-size: 0.9rem;
    background: var(--krono-accent-gradient);
    box-shadow: 0 4px 10px rgba(var(--krono-accent-rgb), 0.2);
}
.preview-theme-box .krono-nav-item.active::before { display: none !important; }

@media (max-width: 992px) {
    .quad-preview-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 600px) {
    .quad-preview-grid { grid-template-columns: 1fr; }
}
.sidebar-active-indicator {
    position: absolute; left: 0; top: 0.5rem; bottom: 0.5rem; width: 4px;
    background: var(--krono-accent); border-radius: 0 4px 4px 0;
}

@media (max-width: 992px) {
    .triple-preview-grid { grid-template-columns: 1fr; }
}

@media (max-width: 768px) {
    .dual-preview-grid { grid-template-columns: 1fr; }
    .color-controls-bar { width: 100%; flex-wrap: wrap; border-radius: 20px; }
}

/* ── UPDATES ──────────────────────────────────────────────── */
.update-hero { background: var(--krono-surface-2); border: 1px solid var(--krono-border); border-radius: 16px; padding: 1.5rem; display: flex; align-items: center; justify-content: space-between; margin-bottom: 2rem; }
.u-hero-main { display: flex; align-items: center; gap: 1.25rem; }
.u-hero-icon { width: 56px; height: 56px; background: var(--krono-accent); color: white; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; box-shadow: 0 8px 20px rgba(var(--krono-accent-rgb), 0.3); }
.u-hero-label { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--krono-text-3); letter-spacing: 0.5px; }
.u-hero-value { font-size: 1.5rem; font-weight: 900; color: var(--krono-text); }
.u-hero-status { font-weight: 700; font-size: 0.9rem; }

.terminal-box { margin-top: 1.5rem; background: #0f172a; border-radius: 12px; overflow: hidden; border: 1px solid #1e293b; font-family: 'Fira Code', monospace; }
.terminal-head { padding: 0.5rem 1rem; background: #1e293b; color: #94a3b8; font-size: 0.7rem; font-weight: 700; letter-spacing: 1px; }
.terminal-body { padding: 1rem; color: #e2e8f0; font-size: 0.85rem; line-height: 1.6; max-height: 300px; overflow-y: auto; white-space: pre-wrap; }

/* ── RESPONSIVE ───────────────────────────────────────────── */
@media (max-width: 1024px) {
    .settings-layout { flex-direction: column; gap: 1.5rem; }
    .settings-sidebar { width: 100%; position: static; }
    .settings-nav { flex-direction: row; flex-wrap: wrap; gap: 0.5rem; }
    .settings-nav-btn { flex: 1 1 auto; justify-content: center; min-width: 140px; }
    
    .settings-save-bar { 
        position: fixed; bottom: 0; left: 0; right: 0; width: 100%;
        padding: 1.25rem; pointer-events: none; z-index: 1000;
    }
    .save-bar-content { 
        width: 100%; max-width: 100%; min-width: 0; border-radius: var(--krono-radius); 
        pointer-events: all; box-shadow: 0 -5px 25px rgba(0,0,0,0.12);
        background: var(--krono-surface); border: 1px solid var(--krono-border-strong);
    }
}

@media (max-width: 768px) {
    .krono-grid-2 { grid-template-columns: 1fr; }
    .krono-form-row { flex-direction: column; }
    .krono-form-row > * { width: 100%; }

    .save-bar-content { flex-direction: column; text-align: center; gap: 0.75rem; padding: 1.25rem; }
    .save-bar-content p { white-space: normal; font-size: 0.85rem; }
    .save-bar-content .btn-krono { width: 100%; justify-content: center; }
    
    .kc-features-grid { grid-template-columns: 1fr; }
    .update-hero { flex-direction: column; text-align: center; gap: 1.25rem; }
    .version-badge-card { display: none; }
}

/* Sécurité absolue contre le blocage des clics */
.sidebar-overlay:not(.visible) { display: none !important; }

/* Radio Cards pour Mode d'envoi SMTP */
.driver-radio { flex: 1; cursor: pointer; }
.driver-radio input { display: none; }
.driver-card {
    padding: 1rem 1.5rem;
    background: var(--krono-surface-2);
    border: 1.5px solid var(--krono-border-strong);
    border-radius: var(--krono-radius);
    display: flex; align-items: center; gap: 0.75rem;
    transition: all var(--krono-transition);
    color: var(--krono-text-2);
    font-weight: 600;
    font-size: 0.9rem;
}
.driver-card i { font-size: 1.3rem; color: var(--krono-text-3); transition: color var(--krono-transition); }

.driver-radio input:checked + .driver-card {
    background: var(--krono-accent-light);
    border-color: var(--krono-accent);
    color: var(--krono-accent);
    box-shadow: 0 4px 15px rgba(var(--krono-accent-rgb), 0.1);
}
.driver-radio input:checked + .driver-card i {
    color: var(--krono-accent);
}
.driver-card:hover { border-color: var(--krono-accent); transform: translateY(-1px); }
</style>

<!-- Marked.js pour le rendu Markdown -->
<script src="<?= asset('js/vendor/marked.min.js') ?>"></script>


<div class="page-header">
    <div>
        <div class="page-header__title">Configuration Système</div>
        <div class="page-header__subtitle">Gérez les paramètres globaux, la sécurité et les mises à jour de l'instance.</div>
    </div>
</div>

<div class="settings-layout">
    <!-- Navigation latérale -->
    <aside class="settings-sidebar">
        <div class="glass-card settings-nav-card">
            <nav class="settings-nav">
                <button class="settings-nav-btn active" data-tab="identite">
                    <i class="bi bi-display"></i> <span>Identité</span>
                </button>
                <button class="settings-nav-btn" data-tab="kronoconnect" style="position:relative;">
                    <i class="bi bi-link-45deg"></i> <span>KronoConnect</span>
                    <?php if ($kcReady): ?>
                        <span style="width:7px;height:7px;border-radius:50%;background:#16a34a;position:absolute;right:.6rem;top:.6rem;box-shadow:0 0 6px rgba(22,163,74,.6);"></span>
                    <?php endif; ?>
                </button>
                <?php if (!$kcEnabled): ?>
                <button class="settings-nav-btn" data-tab="connexion">
                    <i class="bi bi-shield-lock"></i> <span>Comptes</span>
                </button>
                <?php endif; ?>
                <button class="settings-nav-btn" data-tab="smtp">
                    <i class="bi bi-envelope-at"></i> <span>E-mails</span>
                </button>
                <button class="settings-nav-btn" data-tab="captcha">
                    <i class="bi bi-shield-check"></i> <span>Captcha</span>
                </button>
                <button class="settings-nav-btn" data-tab="updates">
                    <i class="bi bi-cloud-arrow-down"></i> <span>Mises à jour</span>
                </button>
                <button class="settings-nav-btn" data-tab="bdd">
                    <i class="bi bi-database-gear"></i> <span>Base de données</span>
                </button>
            </nav>
        </div>

        <div class="glass-card version-badge-card">
            <span class="version-label">Version actuelle</span>
            <span class="version-number">v<?= e($currentVersion) ?></span>
        </div>
    </aside>

    <!-- Contenu principal -->
    <main class="settings-content">
        <form action="<?= url('/admin/settings') ?>" method="POST" id="form-settings" data-unsaved enctype="multipart/form-data">
            <?= csrf() ?>
            <input type="hidden" name="active_tab" id="active_tab_field" value="identite">

            <!-- ══ TAB: IDENTITÉ ══ -->
            <div class="settings-tab active" id="tab-identite">
                <div class="glass-card">
                    <div class="card-title-area">
                        <div class="card-icon"><i class="bi bi-card-heading"></i></div>
                        <div>
                            <h3>Identité du site</h3>
                            <p>Personnalisez le nom et les textes publics de votre instance.</p>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="krono-label">Nom de l'application</label>
                        <input type="text" name="app_name" id="app_name_input" class="krono-input" value="<?= e($s('app_name', 'KronoCore')) ?>">
                        <div class="form-hint"><i class="bi bi-info-circle"></i> Utilisé comme titre principal dans les onglets. Ce paramètre reste indépendant de KronoConnect.</div>
                    </div>
                    
                    <div class="krono-divider"></div>

                    <div class="sync-group" style="<?= $kcEnabled ? 'padding: 1.5rem; background: var(--krono-surface-2); border-radius: 12px; border: 1px solid var(--krono-border); margin-bottom: 2rem;' : '' ?>">
                        
                        <?php if ($kcEnabled): ?>
                        <div style="margin-bottom: 1.5rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--krono-border);">
                            <label class="krono-toggle" style="margin-bottom:0;">
                                <input type="checkbox" name="sync_identity_with_kc" id="sync_identity_toggle" value="1" <?= ($s('sync_identity_with_kc', '1') === '1') ? 'checked' : '' ?>>
                                <span class="krono-toggle-slider"></span>
                                <span style="font-weight:600; margin-left:0.5rem; color:var(--krono-text);">Synchroniser l'identité avec KronoConnect</span>
                            </label>
                            <div class="form-hint" style="margin-top:0.5rem; margin-left:2.8rem;">
                                <i class="bi bi-link-45deg"></i> La collectivité et le logo seront hérités automatiquement de votre portail KronoConnect.
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label class="krono-label">Nom de la collectivité</label>
                            <input type="text" name="collectivite" id="collectivite_input" class="krono-input" value="<?= e($s('collectivite', 'Ma Mairie')) ?>">
                            <div class="form-hint"><i class="bi bi-info-circle"></i> S'affiche sur vos documents et dans le pied de page du site.</div>
                        </div>

                        <?php if (\Krono\Core\ModuleLoader::get('features')['logo'] ?? true): ?>
                        <div class="form-group" style="margin-top: 1.5rem;">
                            <label class="krono-label">Logo de la collectivité (carré)</label>
                            <div style="display: flex; gap: 1.25rem; align-items: center;">
                                <div id="logo-preview-container" style="width: 72px; height: 72px; border-radius: 14px; background: var(--krono-surface-3); display: flex; align-items: center; justify-content: center; overflow: hidden; border: 1px dashed var(--krono-border-strong); flex-shrink: 0;">
                                    <?php 
                                        // Logo KronoConnect
                                        $kcLogoSrc = $s('kc_logo_url');
                                        // Logo Local
                                        $localLogoSrc = $s('logo_uuid') ? url('/public/logo') . '?v=' . $s('logo_uuid') : '';
                                        
                                        // Active by default if sync is checked
                                        $isKcSync = $kcEnabled && ($s('sync_identity_with_kc', '1') === '1');
                                        $activeLogoSrc = $isKcSync ? $kcLogoSrc : $localLogoSrc;
                                    ?>
                                    <img src="<?= e($activeLogoSrc) ?>" alt="Logo" style="width: 100%; height: 100%; object-fit: contain; background: white; <?= $activeLogoSrc ? '' : 'display: none;' ?>" id="logo-preview-img" data-local-src="<?= e($localLogoSrc) ?>" data-kc-src="<?= e($kcLogoSrc) ?>">
                                    <i class="bi bi-image" style="font-size: 1.8rem; color: var(--krono-text-3); <?= $activeLogoSrc ? 'display: none;' : '' ?>" id="logo-preview-icon"></i>
                                </div>
                                <div style="flex: 1;">
                                    <input type="file" name="logo" id="logo-upload" accept="image/png, image/jpeg, image/webp" class="krono-input" style="padding: 0.5rem; cursor: pointer;">
                                    <div class="form-hint" style="margin-top: 0.5rem;"><i class="bi bi-magic"></i> Le logo sera automatiquement recadré en carré (1:1) et converti au format PNG.</div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                    </div>

                    <div class="krono-divider"></div>

                    <div class="form-group">
                        <label class="krono-label">Identité visuelle & Couleur primaire</label>
                        <div class="color-customizer-container">
                            <!-- Barre de contrôle -->
                            <div class="color-controls-bar">
                                <div class="picker-compact-wrapper" title="Changer la couleur">
                                    <input type="color" name="primary_color" id="primary_color_picker" value="<?= e($s('primary_color', $config['default_primary_color'] ?? '#3b5fc0')) ?>">
                                    <div class="picker-dot"></div>
                                </div>
                                
                                <div class="swatches-row" id="color-swatches-container">
                                    <div class="swatch-pill" id="swatch-accent" style="background: var(--krono-accent);" title="Base"></div>
                                    <div class="swatch-pill" id="swatch-secondary" style="background: var(--krono-accent-hover);" title="Secondaire"></div>
                                    <div class="swatch-pill" id="swatch-light" style="background: var(--krono-accent-light);" title="Sélection"></div>
                                    <div class="swatch-pill" id="swatch-sidebar" style="background: var(--krono-sidebar-bg);" title="Sidebar"></div>
                                    <div class="swatch-pill swatch-pill--gradient" id="swatch-gradient" style="background: var(--krono-accent-gradient);" title="Dégradé"></div>
                                </div>

                                <button type="button" class="btn-reset-pill" id="btn-reset-color">
                                    <i class="bi bi-arrow-counterclockwise"></i> Réinitialiser
                                </button>
                            </div>

                            <!-- Zone de prévisualisation (Surgit si modif) -->
                            <div class="color-visual-preview-wrap" id="color-preview-wrapper">
                                <div class="color-visual-preview">
                                    <div class="quad-preview-grid">
                                        <!-- État Actuel (Référence) -->
                                        <div class="preview-theme-box initial-preview">
                                            <div class="preview-label">État Actuel</div>
                                            <div class="preview-components">
                                                <div class="preview-logo-box">
                                                    <div class="preview-logo-icon"><i class="bi bi-hexagon-fill"></i></div>
                                                    <span>Krono</span>
                                                </div>
                                                <div class="btn-krono btn-krono--primary" style="pointer-events:none; font-size:0.6rem; padding:0.3rem 0.6rem;">Bouton</div>
                                                <div class="krono-nav-item active" style="margin:0; pointer-events:none; font-size:0.65rem; padding:0.35rem 0.6rem; width: 100%;">
                                                    <i class="bi bi-house-fill"></i> Sélection
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Nouveau Mode Clair -->
                                        <div class="preview-theme-box light-preview">
                                            <div class="preview-label">Thème Clair (Nouveau)</div>
                                            <div class="preview-components">
                                                <div class="preview-logo-box">
                                                    <div class="preview-logo-icon"><i class="bi bi-hexagon-fill"></i></div>
                                                    <span>Krono</span>
                                                </div>
                                                <div class="btn-krono btn-krono--primary" style="pointer-events:none; font-size:0.6rem; padding:0.3rem 0.6rem;">Bouton</div>
                                                <div class="krono-nav-item active" style="margin:0; pointer-events:none; font-size:0.65rem; padding:0.35rem 0.6rem; width: 100%;">
                                                    <i class="bi bi-house-fill"></i> Sélection
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Nouveau Mode Sombre -->
                                        <div class="preview-theme-box dark-preview" data-theme="dark">
                                            <div class="preview-label">Thème Sombre (Nouveau)</div>
                                            <div class="preview-components">
                                                <div class="preview-logo-box">
                                                    <div class="preview-logo-icon"><i class="bi bi-hexagon-fill"></i></div>
                                                    <span>Krono</span>
                                                </div>
                                                <div class="btn-krono btn-krono--primary" style="pointer-events:none; font-size:0.6rem; padding:0.3rem 0.6rem;">Bouton</div>
                                                <div class="krono-nav-item active" style="margin:0; pointer-events:none; font-size:0.65rem; padding:0.35rem 0.6rem; width: 100%;">
                                                    <i class="bi bi-house-fill"></i> Sélection
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Sidebar (Nouvelle couleur) -->
                                        <div class="preview-theme-box sidebar-preview">
                                            <div class="preview-label">Sidebar Admin</div>
                                            
                                            <div class="preview-components" style="gap: 0.4rem;">
                                                <div class="sidebar-section-title" style="padding: 0.2rem 0; margin: 0 0 0.2rem; font-size: 0.55rem; color: var(--krono-text-3); font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; opacity: 0.7;">Administration</div>
                                                
                                                <div class="krono-nav-item active" style="margin:0; pointer-events:none; font-size:0.68rem; padding:0.45rem 0.65rem; width: 100%; border-radius: var(--krono-radius); display: flex; align-items: center; gap: 0.5rem; font-weight: 700; background: var(--krono-sidebar-active); color: var(--krono-accent); position: relative;">
                                                    <div class="sidebar-active-indicator" style="position: absolute; left: 0; top: 0.4rem; bottom: 0.4rem; width: 3px; background: var(--krono-accent); border-radius: 0 3px 3px 0; box-shadow: 1px 0 6px rgba(var(--krono-accent-rgb), 0.3);"></div>
                                                    <i class="bi bi-gear-fill" style="font-size: 0.85rem; opacity: 1; color: var(--krono-accent);"></i> Configuration
                                                </div>
                                                
                                                <div class="krono-nav-item" style="margin:0; pointer-events:none; font-size:0.68rem; padding:0.45rem 0.65rem; width: 100%; border-radius: var(--krono-radius); display: flex; align-items: center; gap: 0.5rem; color: var(--sidebar-preview-inactive, var(--krono-text-3)); font-weight: 500;">
                                                    <i class="bi bi-people-fill" style="font-size: 0.85rem; opacity: 0.6;"></i> Utilisateurs
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-hint" style="margin-top: 1rem;"><i class="bi bi-palette"></i> L'aperçu compare votre configuration actuelle avec vos nouveaux réglages.</div>
                    </div>
                </div>

                <div class="glass-card" style="margin-top: 1.5rem; border-color: rgba(245, 158, 11, 0.35); background: rgba(245, 158, 11, 0.03);">
                    <div class="card-title-area" style="margin-bottom: 1.25rem;">
                        <div class="card-icon" style="background: rgba(245, 158, 11, 0.15); color: #d97706;"><i class="bi bi-gear-wide-connected"></i></div>
                        <div>
                            <h3 style="color: #d97706; margin: 0; font-size: 1.05rem; font-weight: 800;">Mode Maintenance</h3>
                            <p style="margin: 0.15rem 0 0; font-size: 0.82rem; color: var(--krono-text-3);">Restreindre temporairement l'accès à la plateforme.</p>
                        </div>
                    </div>
                    <div class="toggle-item" style="border: none; background: transparent; padding: 0;">
                        <div class="toggle-info">
                            <span class="toggle-title" style="font-weight: 700; color: var(--krono-text);">Activer le Mode Maintenance</span>
                            <span class="toggle-desc" style="font-size: 0.8rem; color: var(--krono-text-3);">Bloque l'accès aux citoyens et utilisateurs. Seuls les comptes disposant de la permission <code>toggle.maintenance</code> pourront naviguer.</span>
                        </div>
                        <label class="krono-switch">
                            <input type="checkbox" name="maintenance_mode" value="1" <?= (($settings['maintenance_mode'] ?? '0') === '1') ? 'checked' : '' ?>>
                            <span class="krono-slider"></span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- ══ TAB: COMPTES ══ -->
            <?php if (!$kcEnabled): ?>
            <div class="settings-tab" id="tab-connexion">
                <div class="glass-card">
                    <div class="card-title-area">
                        <div class="card-icon"><i class="bi bi-people-fill"></i></div>
                        <div>
                            <h3>Gestion des comptes</h3>
                            <p>Règles d'inscription et de sécurité des utilisateurs.</p>
                        </div>
                    </div>

                    <div class="settings-toggles">
                        <div class="toggle-item">
                            <div class="toggle-info">
                                <span class="toggle-title">Autoriser les inscriptions</span>
                                <span class="toggle-desc">Autoriser la création de compte libre sur la page de connexion.</span>
                            </div>
                            <label class="krono-switch">
                                <input type="checkbox" name="registration" id="toggle-registration" value="1" <?= $s('registration', '1') === '1' ? 'checked' : '' ?>>
                                <span class="krono-slider"></span>
                            </label>
                        </div>

                        <div class="toggle-item" id="row-approval" style="<?= $s('registration', '1') !== '1' ? 'opacity:.4; pointer-events:none;' : '' ?>">
                            <div class="toggle-info">
                                <span class="toggle-title">Approbation manuelle</span>
                                <span class="toggle-desc">Les nouveaux comptes doivent être validés par un administrateur.</span>
                            </div>
                            <label class="krono-switch">
                                <input type="checkbox" name="manual_approval" value="1" <?= $s('manual_approval', '0') === '1' ? 'checked' : '' ?>>
                                <span class="krono-slider"></span>
                            </label>
                        </div>

                        <div class="toggle-item">
                            <div class="toggle-info">
                                <span class="toggle-title">Modification de l'e-mail</span>
                                <span class="toggle-desc">Permettre aux utilisateurs de changer leur adresse e-mail eux-mêmes.</span>
                            </div>
                            <label class="krono-switch">
                                <input type="checkbox" name="allow_email_change" value="1" <?= $s('allow_email_change', '1') === '1' ? 'checked' : '' ?>>
                                <span class="krono-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Teaser KronoConnect → onglet dédié -->
                <div class="glass-card kc-premium-card" style="cursor:pointer;" onclick="document.querySelector('[data-tab=kronoconnect]').click()">
                    <div class="kc-card-head">
                        <div class="kc-icon"><i class="bi bi-patch-check-fill"></i></div>
                        <div class="kc-title-box">
                            <div class="kc-header-row">
                                <h3>KronoConnect</h3>
                                <?php if ($kcReady): ?>
                                    <span class="kc-badge" style="background:rgba(22,163,74,.25);color:#4ade80;">ACTIF</span>
                                <?php else: ?>
                                    <span class="kc-badge">RECOMMANDÉ</span>
                                <?php endif; ?>
                            </div>
                            <p><?= $kcReady ? 'SSO actif — ' . e($kcConfig['url']) : 'Liez cette instance à votre annuaire central pour un SSO unifié.' ?></p>
                        </div>
                        <span style="color:rgba(255,255,255,0.5);font-size:1.1rem;margin-left:auto;"><i class="bi bi-arrow-right-circle"></i></span>
                    </div>
                    <div class="kc-features-grid">
                        <div class="kc-feature-card"><i class="bi bi-shield-lock-fill"></i><h4>Authentification SSO</h4><p>Connexion unique sécurisée via le serveur centralisé KronoConnect.</p></div>
                        <div class="kc-feature-card"><i class="bi bi-box-arrow-right"></i><h4>Single Logout (SLO)</h4><p>Déconnexion globale et instantanée de toutes vos applications liées.</p></div>
                        <div class="kc-feature-card"><i class="bi bi-person-badge-fill"></i><h4>Permissions RBAC</h4><p>Synchronisation et gestion centralisée des rôles et droits d'accès.</p></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- ══ TAB: CAPTCHA ══ -->
            <div class="settings-tab" id="tab-captcha">
                <div class="glass-card">
                    <div class="card-title-area">
                        <div class="card-icon"><i class="bi bi-shield-check"></i></div>
                        <div>
                            <h3>Sécurité & CAPTCHA</h3>
                            <p>Protégez vos formulaires publics contre les robots (ex: mot de passe oublié).</p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="krono-label">Fournisseur anti-robot</label>
                        <select name="captcha_provider" class="krono-input" id="captcha_provider" onchange="document.getElementById('captcha_keys').style.display = ['recaptcha', 'hcaptcha', 'turnstile'].includes(this.value) ? 'block' : 'none'">
                            <option value="none" <?= $s('captcha_provider', 'none') === 'none' ? 'selected' : '' ?>>Désactivé (Non recommandé)</option>
                            <option value="image" <?= $s('captcha_provider') === 'image' ? 'selected' : '' ?>>Image locale (PHP GD, aucune clé requise)</option>
                            <option value="recaptcha" <?= $s('captcha_provider') === 'recaptcha' ? 'selected' : '' ?>>Google reCAPTCHA v2</option>
                            <option value="hcaptcha" <?= $s('captcha_provider') === 'hcaptcha' ? 'selected' : '' ?>>hCaptcha</option>
                            <option value="turnstile" <?= $s('captcha_provider') === 'turnstile' ? 'selected' : '' ?>>Cloudflare Turnstile</option>
                        </select>
                        <div class="form-hint" id="hint-image" style="display:none;">
                            <i class="bi bi-info-circle"></i> Génère une image de sécurité sur votre serveur. Aucune API externe requise.
                        </div>
                        <div class="form-hint" id="hint-external" style="display:none; justify-content: flex-end; margin-top: 0.25rem;">
                            <a href="#" id="captcha-link" target="_blank" rel="noopener" style="text-decoration: none; color: var(--krono-accent); font-weight: 700; font-size: 0.8rem; display: flex; align-items: center; gap: 0.4rem;">
                                Obtenir mes clés sur le site du fournisseur <i class="bi bi-box-arrow-up-right" style="font-size: 0.7rem;"></i>
                            </a>
                        </div>
                    </div>

                    <div id="captcha_keys" style="display: <?= in_array($s('captcha_provider', 'none'), ['recaptcha', 'hcaptcha', 'turnstile']) ? 'block' : 'none' ?>;">
                        <div class="form-group">
                            <label class="krono-label">Clé du site (Site Key)</label>
                            <input type="text" name="captcha_site_key" class="krono-input" value="<?= e($s('captcha_site_key', '')) ?>">
                            <div class="form-hint" id="hint-recaptcha-v2" style="display:none;"><i class="bi bi-exclamation-circle"></i> Utilisez une clé <strong>reCAPTCHA v2 "Case à cocher"</strong>. Les clés v3 ne sont pas compatibles.</div>
                            <div class="form-hint" id="hint-turnstile" style="display:none;"><i class="bi bi-info-circle"></i> Assurez-vous d'avoir autorisé votre domaine (ex: <code>localhost</code>) dans votre console Cloudflare.</div>
                        </div>
                        <div class="form-group">
                            <label class="krono-label">Clé secrète (Secret Key)</label>
                            <input type="password" name="captcha_secret_key" class="krono-input" placeholder="<?= $s('captcha_secret_key') ? '•••••••• (enregistrée)' : 'Saisir la clé secrète' ?>" value="">
                        </div>
                    </div>

                    <div id="captcha-preview-area" style="margin-top: 1.5rem; padding: 1.25rem; background: var(--krono-surface-2); border-radius: var(--krono-radius); border: 1px dashed var(--krono-border-strong); display: none;">
                        <div style="font-size: 0.65rem; font-weight: 800; text-transform: uppercase; color: var(--krono-text-3); margin-bottom: 1rem; letter-spacing: 0.5px;">Aperçu du rendu</div>
                        <div id="captcha-render-placeholder" style="display: flex; justify-content: center; min-height: 50px; align-items: center;"></div>
                    </div>

                    <div class="settings-toggles" style="margin-top: 1.5rem;">
                        <div class="toggle-item">
                            <div class="toggle-info">
                                <span class="toggle-title">Activer sur la page de connexion</span>
                                <span class="toggle-desc">Affiche le CAPTCHA lors de la saisie des identifiants.</span>
                            </div>
                            <label class="krono-switch">
                                <input type="checkbox" name="captcha_login" value="1" <?= (($settings['captcha_login'] ?? '0') === '1') ? 'checked' : '' ?>>
                                <span class="krono-slider"></span>
                            </label>
                        </div>
                        <div class="toggle-item">
                            <div class="toggle-info">
                                <span class="toggle-title">Activer sur l'inscription</span>
                                <span class="toggle-desc">Protège le formulaire de création de compte public.</span>
                            </div>
                            <label class="krono-switch">
                                <input type="checkbox" name="captcha_register" value="1" <?= (($settings['captcha_register'] ?? '1') === '1') ? 'checked' : '' ?>>
                                <span class="krono-slider"></span>
                            </label>
                        </div>
                        <div class="toggle-item">
                            <div class="toggle-info">
                                <span class="toggle-title">Activer sur l'oubli de mot de passe</span>
                                <span class="toggle-desc">Empêche l'énumération d'e-mails via la récupération.</span>
                            </div>
                            <label class="krono-switch">
                                <input type="checkbox" name="captcha_reset" value="1" <?= (($settings['captcha_reset'] ?? '1') === '1') ? 'checked' : '' ?>>
                                <span class="krono-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ══ TAB: SMTP ══ -->
            <div class="settings-tab" id="tab-smtp">
                <div class="glass-card">
                    <div class="card-title-area">
                        <div class="card-icon"><i class="bi bi-envelope-paper-heart"></i></div>
                        <div>
                            <h3>Configuration E-mail</h3>
                            <p>Paramètres du serveur SMTP pour les notifications système.</p>
                        </div>
                    </div>

                    <div id="smtp-fields-container">
                        <div class="krono-form-row">
                            <div class="form-group" style="flex: 2;">
                                <label class="krono-label">Serveur SMTP</label>
                                <input type="text" name="smtp_host" class="krono-input" value="<?= e($config['mail']['host'] ?? '') ?>" placeholder="smtp.domain.com">
                            </div>
                            <div class="form-group">
                                <label class="krono-label">Port</label>
                                <input type="number" name="smtp_port" id="smtp_port" class="krono-input" value="<?= e($config['mail']['port'] ?? '587') ?>">
                            </div>
                        </div>

                        <div class="krono-grid-2">
                            <div class="form-group">
                                <label class="krono-label">Utilisateur / Login</label>
                                <input type="text" name="smtp_user" class="krono-input" value="<?= e($config['mail']['username'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="krono-label">Mot de passe</label>
                                <div style="position: relative;">
                                    <input type="password" name="smtp_pass" id="smtp_pass" class="krono-input" placeholder="••••••••">
                                    <button type="button" onclick="togglePassword('smtp_pass', this)" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--krono-text-3); cursor: pointer;">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="krono-label">Sécurité du transport</label>
                            <?php $enc = $config['mail']['encryption'] ?? 'tls'; ?>
                            <select name="smtp_encryption" id="smtp_encryption" class="krono-input" onchange="autoUpdatePort()">
                                <option value="" <?= $enc === '' ? 'selected' : '' ?>>Aucune (non sécurisé)</option>
                                <option value="tls" <?= $enc === 'tls' ? 'selected' : '' ?>>STARTTLS (Recommandé)</option>
                                <option value="ssl" <?= $enc === 'ssl' ? 'selected' : '' ?>>SSL/TLS</option>
                            </select>
                        </div>
                    </div>

                    <div class="krono-grid-2">
                        <div class="form-group">
                            <label class="krono-label">E-mail de l'expéditeur</label>
                            <input type="email" name="mail_from" class="krono-input" value="<?= e($config['mail']['from_email'] ?? '') ?>" placeholder="noreply@collectivite.fr">
                        </div>
                        <div class="form-group">
                            <label class="krono-label">Nom de l'expéditeur</label>
                            <input type="text" name="mail_from_name" class="krono-input" value="<?= e($config['mail']['from_name'] ?? 'KronoCore') ?>" placeholder="Mairie de...">
                        </div>
                    </div>
                </div>

                <div class="glass-card glass-card--sm" style="margin-top: 1.5rem;">
                    <div class="krono-section-title" style="margin-top: 0; margin-bottom: 1rem;">
                        <i class="bi bi-send-check"></i> Tester la configuration
                    </div>
                    <label class="krono-label">Adresse de destination</label>
                    <div style="display: flex; gap: 0.75rem; align-items: stretch; flex-wrap: wrap;">
                        <input type="email" id="test_email_dest" class="krono-input" placeholder="destinataire@exemple.com" value="<?= e($currentUser['email'] ?? '') ?>" style="margin-bottom: 0; flex: 1; min-width: 200px;">
                        <button type="button" class="btn-krono btn-krono--secondary" onclick="sendTestEmail()" id="btn-test-smtp" style="white-space: nowrap;">
                            <i class="bi bi-send"></i> Envoyer le test
                        </button>
                    </div>
                    <div id="test-smtp-status" style="margin-top: 1rem; display: none;"></div>
                </div>
            </div>

            <!-- ACTIONS STATIQUES -->
            <div id="static-save-row" class="krono-form-actions">
                <button type="submit" class="btn-krono btn-krono--primary">
                    <i class="bi bi-check-circle"></i> Enregistrer les paramètres
                </button>
            </div>
        </form>

        <!-- ══ TAB: UPDATES ══ -->
        <div class="settings-tab" id="tab-updates">
            <div class="glass-card" style="margin-bottom: 1.5rem;">
                <div class="card-title-area">
                    <div class="card-icon"><i class="bi bi-cloud-arrow-down"></i></div>
                    <div>
                        <h3>Mise à jour KronoCore</h3>
                        <p>Maintenance et évolution du noyau KronoCore.</p>
                    </div>
                </div>
                <div class="update-hero">
                    <div class="u-hero-main">
                        <div class="u-hero-icon"><i class="bi bi-hexagon-fill"></i></div>
                        <div>
                            <div class="u-hero-label">Version actuelle (Core)</div>
                            <div class="u-hero-value">v<?= e($currentVersion) ?></div>
                        </div>
                    </div>
                    <div class="u-hero-status" id="u-status-badge-core"><span class="u-spinner"></span> Vérification...</div>
                </div>
                <div class="update-section-head" style="display:flex; justify-content: space-between; align-items:center; margin-bottom:1rem; flex-wrap: wrap; gap: 1rem;">
                    <h4 style="margin:0; font-size:0.9rem; font-weight:800;">État du serveur (Core)</h4>
                    <button type="button" class="btn-krono btn-krono--ghost btn-krono--sm" onclick="checkUpdate('core')">
                        <i class="bi bi-arrow-clockwise"></i> Actualiser
                    </button>
                </div>
                <div id="u-update-area-core"></div>
            </div>

            <?php if ($moduleRepo): ?>
            <div class="glass-card" style="margin-bottom: 1.5rem;">
                <div class="card-title-area">
                    <div class="card-icon"><i class="bi bi-puzzle"></i></div>
                    <div>
                        <h3>Mise à jour Module</h3>
                        <p>Maintenance de <?= e($moduleName) ?>.</p>
                    </div>
                </div>
                <div class="update-hero">
                    <div class="u-hero-main">
                        <div class="u-hero-icon" style="background:var(--krono-accent); color:white;"><i class="bi <?= e($moduleIcon) ?>"></i></div>
                        <div>
                            <div class="u-hero-label">Version actuelle (Module)</div>
                            <div class="u-hero-value">v<?= e($moduleVersion) ?></div>
                        </div>
                    </div>
                    <div class="u-hero-status" id="u-status-badge-module"><span class="u-spinner"></span> Vérification...</div>
                </div>
                <div class="update-section-head" style="display:flex; justify-content: space-between; align-items:center; margin-bottom:1rem; flex-wrap: wrap; gap: 1rem;">
                    <h4 style="margin:0; font-size:0.9rem; font-weight:800;">État du serveur (Module)</h4>
                    <button type="button" class="btn-krono btn-krono--ghost btn-krono--sm" onclick="checkUpdate('module')">
                        <i class="bi bi-arrow-clockwise"></i> Actualiser
                    </button>
                </div>
                <div id="u-update-area-module"></div>
            </div>
            <?php endif; ?>

            <div class="glass-card" style="background:transparent; border:none; padding:0; box-shadow:none;">
                <div class="terminal-box" id="u-terminal" style="display:none; margin-top: 0;">
                    <div class="terminal-head">CONSOLE DE MAINTENANCE</div>
                    <div class="terminal-body" id="u-term-body"></div>
                </div>
            </div>
        </div>

        <!-- ══ TAB: BDD ══ -->
        <div class="settings-tab" id="tab-bdd">
            <!-- Santé et Métriques -->
            <div class="fade-in-up anim-delay-6 glass-card" style="margin-bottom: 1.5rem;">
                <div class="card-title-area">
                    <div class="card-icon"><i class="bi bi-activity"></i></div>
                    <div>
                        <h3>Santé de la Base de données</h3>
                        <p>Aperçu en temps réel de l'état du stockage et des migrations.</p>
                    </div>
                </div>
                <div class="update-hero" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; background: transparent; padding: 0; border: none; margin-bottom: 0;">
                    <div class="glass-card" style="padding: 1.25rem; display: flex; align-items: center; gap: 1rem; margin-bottom: 0;">
                        <div class="u-hero-icon" style="background: var(--krono-surface-3); color: var(--krono-text); width: 48px; height: 48px; font-size: 1.5rem; box-shadow: none;"><i class="bi bi-hdd-stack"></i></div>
                        <div>
                            <div class="u-hero-label">Taille Globale</div>
                            <div class="u-hero-value" style="font-size: 1.25rem;"><?= number_format($dbMetrics['size_mb'] ?? 0, 2) ?> <span style="font-size: 0.8rem; color: var(--krono-text-3);">Mo</span></div>
                        </div>
                    </div>
                    <div class="glass-card" style="padding: 1.25rem; display: flex; align-items: center; gap: 1rem; margin-bottom: 0;">
                        <div class="u-hero-icon" style="background: var(--krono-surface-3); color: var(--krono-text); width: 48px; height: 48px; font-size: 1.5rem; box-shadow: none;"><i class="bi bi-table"></i></div>
                        <div>
                            <div class="u-hero-label">Tables</div>
                            <div class="u-hero-value" style="font-size: 1.25rem;"><?= $dbMetrics['tables'] ?? 0 ?></div>
                        </div>
                    </div>
                    <div class="glass-card" style="padding: 1.25rem; display: flex; align-items: center; gap: 1rem; margin-bottom: 0;">
                        <?php $pending = $dbMetrics['pending_migrations'] ?? 0; ?>
                        <div class="u-hero-icon" style="background: <?= $pending > 0 ? 'var(--krono-danger)' : 'var(--krono-success)' ?>; width: 48px; height: 48px; font-size: 1.5rem; box-shadow: none; color: white;">
                            <i class="bi <?= $pending > 0 ? 'bi-exclamation-triangle' : 'bi-check-circle' ?>"></i>
                        </div>
                        <div>
                            <div class="u-hero-label">Migrations Appliquées</div>
                            <div class="u-hero-value" style="font-size: 1.25rem;">
                                <?= $dbMetrics['applied_migrations'] ?? 0 ?> / <?= $dbMetrics['total_migrations'] ?? 0 ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php if (($dbMetrics['pending_migrations'] ?? 0) > 0): ?>
                <div style="margin-top: 1rem; padding: 0.75rem 1rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); border-radius: var(--krono-radius); color: #ef4444; font-size: 0.85rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="bi bi-exclamation-octagon-fill"></i> <strong>Attention :</strong> <?= $dbMetrics['pending_migrations'] ?> migration(s) en attente. Une mise à jour système est peut-être incomplète.
                </div>
                <?php endif; ?>
            </div>

            <!-- Outils de maintenance -->
            <div class="fade-in-up anim-delay-7 glass-card" style="margin-bottom: 1.5rem;">
                <div class="card-title-area">
                    <div class="card-icon"><i class="bi bi-tools"></i></div>
                    <div>
                        <h3>Outils de maintenance</h3>
                        <p>Sauvegarde manuelle des données et de la structure SQL.</p>
                    </div>
                </div>
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; background: var(--krono-surface-2); padding: 1.25rem; border-radius: var(--krono-radius); border: 1px solid var(--krono-border);">
                    <div>
                        <div style="font-weight: 700; margin-bottom: 0.25rem;">Générer une sauvegarde SQL</div>
                        <div style="font-size: 0.85rem; color: var(--krono-text-3);">Télécharge un fichier <code>.sql</code> contenant l'intégralité des tables et données actuelles de l'application.</div>
                    </div>
                    <a href="<?= url('/admin/settings/db/export') ?>" class="btn-krono btn-krono--secondary" target="_blank" style="white-space: nowrap;">
                        <i class="bi bi-download"></i> Télécharger le dump
                    </a>
                </div>
            </div>

            <!-- Paramètres BDD -->
            <div class="fade-in-up anim-delay-8 glass-card">
                <div class="card-title-area">
                    <div class="card-icon" style="background:var(--krono-danger-bg, rgba(239,68,68,0.1)); color:var(--krono-danger, #ef4444);"><i class="bi bi-database-fill-exclamation"></i></div>
                    <div>
                        <h3 class="text-danger" style="color: #ef4444; margin: 0; font-size: 1.1rem; font-weight: 800;">Paramètres de connexion</h3>
                        <p class="text-danger-muted" style="margin: 0.2rem 0 0; font-size: 0.85rem; color: var(--krono-text-3);">Paramètres critiques. Une modification erronée peut rendre le site inaccessible.</p>
                    </div>
                </div>
                <form action="<?= url('/admin/settings/db') ?>" method="POST" id="form-db">
                    <?= csrf() ?>
                    <div class="krono-form-row">
                        <div class="form-group" style="flex: 2;">
                            <label class="krono-label">Hôte SQL</label>
                            <input type="text" name="db_host" class="krono-input" value="<?= e($dbConfig['host'] ?? 'localhost') ?>">
                        </div>
                        <div class="form-group">
                            <label class="krono-label">Port</label>
                            <input type="number" name="db_port" class="krono-input" value="<?= e($dbConfig['port'] ?? 3306) ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="krono-label">Nom de la base</label>
                        <input type="text" name="db_name" class="krono-input" value="<?= e($dbConfig['database'] ?? '') ?>">
                    </div>
                    <div class="krono-grid-2">
                        <div class="form-group">
                            <label class="krono-label">Utilisateur SQL</label>
                            <input type="text" name="db_username" class="krono-input" value="<?= e($dbConfig['username'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="krono-label">Mot de passe SQL</label>
                            <input type="password" name="db_password" class="krono-input" placeholder="••••••••">
                        </div>
                    </div>
                    <div class="krono-form-actions" style="border-top: none; padding-top: 0; background: transparent; justify-content: flex-end;">
                        <button type="button" class="btn-krono btn-krono--danger" onclick="confirmDbChange()">
                            <i class="bi bi-shield-lock"></i> Tester et enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ══ TAB: KRONOCONNECT ══ -->
        <div class="settings-tab" id="tab-kronoconnect">
        <?php if ($kcReady): ?>
            <!-- ─── ÉTAT B : Tableau de bord de gestion ─────────────────── -->
            <div class="glass-card" style="margin-bottom:1.5rem;">
                <div class="card-title-area">
                    <div class="card-icon" style="background:rgba(22,163,74,.12);color:#16a34a;"><i class="bi bi-shield-check"></i></div>
                    <div>
                        <h3>KronoConnect</h3>
                        <p>Cette instance est protégée et synchronisée avec votre annuaire central.</p>
                    </div>
                </div>

                <div class="krono-grid-2">
                    <!-- Statut du Serveur -->
                    <div style="background: var(--krono-surface-2); padding: 1.25rem; border-radius: var(--krono-radius); border: 1px solid var(--krono-border); display: flex; flex-direction: column; gap: 0.75rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <strong style="font-size: 0.9rem; color: var(--krono-text-2);">Serveur distant</strong>
                            <button type="button" class="btn-krono btn-krono--ghost" style="padding: 0.2rem 0.4rem; font-size: 0.8rem;" onclick="kcStatusCheck()" title="Rafraîchir le statut">
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>
                        </div>
                        
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <div class="kc-db-dot" id="kc-status-dot" style="width: 12px; height: 12px; border-radius: 50%; background: var(--krono-text-3); flex-shrink: 0;"></div>
                            <div style="min-width: 0;">
                                <div id="kc-status-text" style="font-weight: 600; color: var(--krono-text); font-size: 0.95rem;">Vérification en cours…</div>
                                <a href="<?= e($kcConfig['url']) ?>/admin" target="_blank" rel="noopener" style="font-family: monospace; font-size: 0.8rem; color: var(--krono-accent); text-decoration: none;" class="krono-link-hover">
                                    <?= e($kcConfig['url']) ?> <i class="bi bi-box-arrow-up-right" style="font-size: 0.7rem;"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Identifiants API -->
                    <div style="background: var(--krono-surface-2); padding: 1.25rem; border-radius: var(--krono-radius); border: 1px solid var(--krono-border); display: flex; flex-direction: column; gap: 0.75rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <strong style="font-size: 0.9rem; color: var(--krono-text-2);">Identifiants API</strong>
                            <button type="button" class="btn-krono btn-krono--ghost" style="padding: 0.2rem 0.4rem; font-size: 0.8rem;" onclick="document.getElementById('kc-secret-modal').classList.add('is-open')" title="Mettre à jour le secret">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                        </div>
                        
                        <div style="display: flex; flex-direction: column; gap: 0.4rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="font-size: 0.8rem; color: var(--krono-text-3);">Client ID</span>
                                <code style="font-size: 0.8rem; background: var(--krono-surface-3); padding: 0.1rem 0.4rem; border-radius: 4px; user-select: all;"><?= e($kcConfig['client_id']) ?></code>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="font-size: 0.8rem; color: var(--krono-text-3);">Secret</span>
                                <code style="font-size: 0.8rem; background: var(--krono-surface-3); padding: 0.1rem 0.4rem; border-radius: 4px; color: var(--krono-text-2); letter-spacing: 2px;">••••••••••••••••</code>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="krono-divider" style="margin: 2rem 0 1.5rem 0;"></div>

                <div style="display:flex; justify-content: flex-end; align-items: center; flex-wrap:wrap; gap: 1rem;">
                    <button type="button" class="btn-krono btn-krono--ghost" style="color:var(--krono-danger);" onclick="document.getElementById('kc-disable-modal').classList.add('is-open')">
                        <i class="bi bi-plug"></i> Désactiver la connexion SSO
                    </button>
                </div>
            </div>

        <?php else: ?>
            <!-- ─── ÉTAT A : KronoConnect non configuré ─────────────────────── -->
            <div class="glass-card">
                <div class="card-title-area">
                    <div class="card-icon" style="background:rgba(59,95,192,0.12);color:#3b5fc0;"><i class="bi bi-link-45deg"></i></div>
                    <div>
                        <h3>Connexion à KronoConnect</h3>
                        <p>Activez le Single Sign-On (SSO) pour gérer vos accès via un annuaire centralisé.</p>
                    </div>
                </div>

                <form id="kc-setup-wizard-form" onsubmit="handleKcSetupForm(event)">
                    <div class="form-group" style="margin-bottom: 2rem;">
                        <label class="krono-label" for="kc_url">URL du serveur KronoConnect</label>
                        <input type="url" name="kc_url" id="kc_url" class="krono-input"
                               placeholder="https://sso.macommune.fr" required autocomplete="off">
                        <div class="form-hint"><i class="bi bi-info-circle"></i> Indiquez l'URL de base de votre serveur KronoConnect (sans slash final). L'association est entièrement automatisée.</div>
                    </div>

                    <div class="krono-form-actions">
                        <button type="submit" class="btn-krono btn-krono--primary" style="background: linear-gradient(135deg, #3b5fc0, #2d4fa8); box-shadow: 0 4px 12px rgba(59,95,192,0.3); border: none; color: white;">
                            <i class="bi bi-magic"></i> Lancer l'association
                        </button>
                    </div>
                </form>
            </div>

            <div class="glass-card" style="margin-top: 1.5rem;">
                <div class="card-title-area">
                    <div class="card-icon" style="background:rgba(59,95,192,0.12);color:#3b5fc0;"><i class="bi bi-star"></i></div>
                    <div>
                        <h3>Pourquoi utiliser KronoConnect ?</h3>
                        <p>Découvrez les avantages d'un annuaire centralisé pour votre écosystème.</p>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; text-align: left;">
                    <div style="background: var(--krono-surface-2); padding: 1.5rem; border-radius: var(--krono-radius); border: 1px solid var(--krono-border);">
                        <i class="bi bi-person-badge" style="font-size: 1.8rem; color: #3b5fc0; display: block; margin-bottom: 1rem;"></i>
                        <h4 style="margin: 0 0 0.5rem; font-size: 1rem; font-weight: 700;">Annuaire Centralisé</h4>
                        <p style="margin: 0; font-size: 0.85rem; color: var(--krono-text-3); line-height: 1.5;">Gérez tous vos agents depuis une seule interface. Les ajouts et départs sont répercutés instantanément sur toutes les applications connectées.</p>
                    </div>
                    <div style="background: var(--krono-surface-2); padding: 1.5rem; border-radius: var(--krono-radius); border: 1px solid var(--krono-border);">
                        <i class="bi bi-shield-check" style="font-size: 1.8rem; color: #3b5fc0; display: block; margin-bottom: 1rem;"></i>
                        <h4 style="margin: 0 0 0.5rem; font-size: 1rem; font-weight: 700;">Sécurité Renforcée</h4>
                        <p style="margin: 0; font-size: 0.85rem; color: var(--krono-text-3); line-height: 1.5;">Bénéficiez d'une authentification unifiée (SSO) et d'une déconnexion globale (Single Logout) garantissant la protection de vos données.</p>
                    </div>
                    <div style="background: var(--krono-surface-2); padding: 1.5rem; border-radius: var(--krono-radius); border: 1px solid var(--krono-border);">
                        <i class="bi bi-diagram-3" style="font-size: 1.8rem; color: #3b5fc0; display: block; margin-bottom: 1rem;"></i>
                        <h4 style="margin: 0 0 0.5rem; font-size: 1rem; font-weight: 700;">Interopérabilité</h4>
                        <p style="margin: 0; font-size: 0.85rem; color: var(--krono-text-3); line-height: 1.5;">Connectez KronoCore, KronoRH, KronoPlanning et vos autres modules avec un échange de clés et permissions sécurisé en un clic.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        </div><!-- /tab-kronoconnect -->

        <!-- ══ TAB: MIGRATIONS ══ -->
        <div class="settings-tab" id="tab-migrations">
            <div class="glass-card">
                <div class="card-title-area">
                    <div class="card-icon"><i class="bi bi-database-gear"></i></div>
                    <div>
                        <h3>Migrations SQL</h3>
                        <p>État des schémas de la base de données. Exécutez les migrations en attente.</p>
                    </div>
                </div>
                
                <div style="margin-bottom: 1.5rem;">
                    <?php
                    $pendingCount = 0;
                    foreach (($migrations ?? []) as $m) {
                        if (!$m['applied']) $pendingCount++;
                    }
                    ?>
                    
                    <?php if ($pendingCount > 0): ?>
                        <div class="krono-alert krono-alert--warning">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <div>
                                <strong><?= $pendingCount ?> migration(s) en attente</strong><br>
                                Veuillez les appliquer pour garantir le bon fonctionnement du système.
                            </div>
                        </div>
                        <form action="<?= url('/admin/migrations/run') ?>" method="POST" style="margin-top: 1rem;">
                            <?= csrf() ?>
                            <button type="submit" class="btn-krono btn-krono--primary">
                                <i class="bi bi-play-circle-fill"></i> Appliquer les migrations en attente
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="krono-alert krono-alert--success">
                            <i class="bi bi-check-circle-fill"></i>
                            <div>
                                <strong>Base de données à jour</strong><br>
                                Aucune migration en attente d'exécution.
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="krono-table-wrapper">
                    <table class="krono-table">
                        <thead>
                            <tr>
                                <th>Fichier de migration</th>
                                <th style="width: 150px; text-align: center;">Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (($migrations ?? []) as $m): ?>
                            <tr>
                                <td style="font-family: monospace; font-size: 0.9rem;">
                                    <?= e($m['filename']) ?>
                                    <div style="font-size: 0.75rem; color: var(--krono-text-3);"><?= e(str_replace(ROOT_PATH, '', $m['path'])) ?></div>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($m['applied']): ?>
                                        <span class="badge-krono badge-krono--success"><i class="bi bi-check2"></i> Appliquée</span>
                                    <?php else: ?>
                                        <span class="badge-krono badge-krono--warning"><i class="bi bi-hourglass-split"></i> En attente</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($migrations)): ?>
                            <tr>
                                <td colspan="2" style="text-align: center; color: var(--krono-text-3); padding: 2rem;">Aucune migration trouvée.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Modale — Mettre à jour le secret -->
<div class="krono-modal-backdrop" id="kc-secret-modal">
    <div class="glass-card krono-modal-content">
        <div class="modal-icon-box modal-icon-box--warning"><i class="bi bi-key-fill"></i></div>
        <h3 class="modal-title">Mettre à jour le Client Secret</h3>
        <p class="modal-text">Saisissez le nouveau secret généré dans le panel KronoConnect. L'URL et le Client ID restent inchangés.</p>
        <div class="form-group" style="margin-top:1.25rem;">
            <div style="position:relative;">
                <input type="password" id="kc-new-secret-input" class="krono-input" placeholder="Nouveau client_secret">
                <button type="button" onclick="togglePassword('kc-new-secret-input',this)" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--krono-text-3);cursor:pointer;"><i class="bi bi-eye"></i></button>
            </div>
        </div>
        <div id="kc-secret-feedback" style="margin-top:.5rem;display:none;"></div>
        <div class="modal-buttons">
            <button type="button" class="btn-krono btn-krono--secondary" onclick="document.getElementById('kc-secret-modal').classList.remove('is-open')">Annuler</button>
            <button type="button" class="btn-krono btn-krono--primary" id="btn-kc-save-secret" onclick="kcUpdateSecret()">Mettre à jour</button>
        </div>
    </div>
</div>

<!-- Modale — Désactiver -->
<div class="krono-modal-backdrop" id="kc-disable-modal">
    <div class="glass-card krono-modal-content">
        <div class="modal-icon-box modal-icon-box--danger"><i class="bi bi-plug-fill"></i></div>
        <h3 class="modal-title">Désactiver KronoConnect</h3>
        <p class="modal-text">L'authentification SSO sera désactivée. Les utilisateurs devront se connecter avec leur compte local. La configuration sera conservée.</p>
        <div class="modal-buttons">
            <button type="button" class="btn-krono btn-krono--secondary" onclick="document.getElementById('kc-disable-modal').classList.remove('is-open')">Annuler</button>
            <button type="button" class="btn-krono btn-krono--danger" onclick="kcDisable()">Désactiver</button>
        </div>
    </div>
</div>

<!-- Modale — Association en cours -->
<div class="krono-modal-backdrop" id="kc-setup-wait-modal">
    <div class="glass-card krono-modal-content" style="text-align: center;">
        <div class="krono-spinner krono-spinner--lg" style="margin: 0 auto 1.5rem auto; border-color: var(--krono-border); border-top-color: var(--krono-primary);"></div>
        <h3 class="modal-title">Association en cours...</h3>
        <p class="modal-text">Veuillez valider la demande d'accès dans le nouvel onglet qui vient de s'ouvrir.</p>
        <p class="modal-text" style="font-size: 0.85rem; margin-top: 1rem;">Si l'onglet a été fermé, <a href="#" id="kc-reopen-link" target="_blank" style="color: var(--krono-accent);">cliquez ici pour le rouvrir</a>.</p>
        <div class="modal-buttons" style="justify-content: center; margin-top: 2rem;">
            <button type="button" class="btn-krono btn-krono--secondary" onclick="stopKcSetupPolling()">Annuler</button>
        </div>
    </div>
</div>

<!-- Modale — Recadrage Logo -->
<div class="krono-modal-backdrop" id="logo-crop-modal">
    <div class="glass-card krono-modal-content" style="max-width: 600px; width: 90%;">
        <h3 class="modal-title">Recadrer le logo</h3>
        <p class="modal-text">Ajustez la zone pour obtenir un logo parfaitement carré.</p>
        <div style="margin-top: 1rem; max-height: 50vh; overflow: hidden; background: #fafafa; border-radius: 8px;">
            <img id="logo-cropper-img" src="" style="max-width: 100%; display: block;">
        </div>
        <div class="modal-buttons" style="margin-top: 1.5rem;">
            <button type="button" class="btn-krono btn-krono--secondary" id="btn-cancel-crop">Annuler</button>
            <button type="button" class="btn-krono btn-krono--primary" id="btn-save-crop">Valider le recadrage</button>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.5.13/dist/cropper.min.css" />
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.5.13/dist/cropper.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.settings-nav-btn');
    const sections = document.querySelectorAll('.settings-tab');
    const staticSaveRow = document.getElementById('static-save-row');
    const activeTabField = document.getElementById('active_tab_field');
    const form = document.getElementById('form-settings');

    function switchTab(tabId) {
        tabs.forEach(t => t.classList.toggle('active', t.dataset.tab === tabId));
        sections.forEach(s => s.classList.toggle('active', s.id === 'tab-' + tabId));

        const isExcluded = ['updates', 'bdd', 'migrations', 'kronoconnect'].includes(tabId);
        staticSaveRow.style.display = isExcluded ? 'none' : 'flex';

        activeTabField.value = tabId;
        window.location.hash = tabId;
        if (tabId === 'updates') checkUpdate();
        if (tabId === 'kronoconnect') {
            // Déclenche le test de statut si on est en état B
            if (typeof kcStatusCheck === 'function') setTimeout(kcStatusCheck, 200);
        }
    }

    tabs.forEach(tab => tab.addEventListener('click', () => switchTab(tab.dataset.tab)));

    // Toggle sync identity with KronoConnect
    const syncToggle = document.getElementById('sync_identity_toggle');
    const appNameInput = document.getElementById('app_name_input');
    const collectiviteInput = document.getElementById('collectivite_input');
    const logoUpload = document.getElementById('logo-upload');
    
    function updateSyncState() {
        if (!syncToggle) return;
        const isSync = syncToggle.checked;
        if (collectiviteInput) { collectiviteInput.readOnly = isSync; collectiviteInput.style.opacity = isSync ? '0.6' : '1'; }
        if (logoUpload) { logoUpload.disabled = isSync; logoUpload.style.opacity = isSync ? '0.5' : '1'; }
        
        const previewImg = document.getElementById('logo-preview-img');
        const previewIcon = document.getElementById('logo-preview-icon');
        if (previewImg) {
            const kcSrc = previewImg.getAttribute('data-kc-src');
            const localSrc = previewImg.getAttribute('data-local-src');
            let activeSrc = '';
            if (isSync) {
                activeSrc = kcSrc;
            } else {
                activeSrc = localSrc;
            }
            if (activeSrc) {
                previewImg.src = activeSrc;
                previewImg.style.display = 'block';
                if (previewIcon) previewIcon.style.display = 'none';
            } else {
                previewImg.style.display = 'none';
                if (previewIcon) previewIcon.style.display = 'block';
            }
        }
    }
    
    if (syncToggle) {
        syncToggle.addEventListener('change', updateSyncState);
        updateSyncState();
    }

    // Logo crop logic
    let cropper = null;

    function closeLogoCropModal() {
        document.getElementById('logo-crop-modal').classList.remove('is-open');
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
    }

    document.getElementById('btn-cancel-crop')?.addEventListener('click', function() {
        closeLogoCropModal();
        document.getElementById('logo-upload').value = '';
    });

    document.getElementById('logo-upload')?.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) {
            closeLogoCropModal();
            return;
        }

        const url = URL.createObjectURL(file);
        const imgElement = document.getElementById('logo-cropper-img');
        const modalElement = document.getElementById('logo-crop-modal');
        
        // Déplace la modale à la racine du body pour éviter d'être bloquée par les z-index du layout (sidebar/topbar)
        if (modalElement.parentNode !== document.body) {
            document.body.appendChild(modalElement);
        }
        
        imgElement.onload = function() {
            modalElement.classList.add('is-open');

            setTimeout(() => {
                if (cropper) cropper.destroy();
                cropper = new Cropper(imgElement, {
                    aspectRatio: 1,
                    viewMode: 1,
                    dragMode: 'move',
                    autoCropArea: 1,
                    restore: false,
                    guides: true,
                    center: true,
                    highlight: false,
                    cropBoxMovable: true,
                    cropBoxResizable: true,
                    toggleDragModeOnDblclick: false,
                });
            }, 100);
        };
        imgElement.src = url;
    });

    document.getElementById('btn-save-crop')?.addEventListener('click', function() {
        if (!cropper) return;
        const canvas = cropper.getCroppedCanvas({ width: 512, height: 512, fillColor: 'transparent' });
        
        canvas.toBlob(blob => {
            const dt = new DataTransfer();
            dt.items.add(new File([blob], 'logo.png', { type: 'image/png' }));
            document.getElementById('logo-upload').files = dt.files;
            
            const previewImg = document.getElementById('logo-preview-img');
            const previewIcon = document.getElementById('logo-preview-icon');
            previewImg.src = URL.createObjectURL(blob);
            previewImg.style.display = 'block';
            previewIcon.style.display = 'none';

            closeLogoCropModal();
        }, 'image/png');
    });

    // Toggle Captcha Keys & Links
    const providerSelect = document.getElementById('captcha_provider');
    const keysWrap = document.getElementById('captcha_keys');
    const hintImage = document.getElementById('hint-image');
    const hintRecaptchaV2 = document.getElementById('hint-recaptcha-v2');
    const hintTurnstile = document.getElementById('hint-turnstile');
    const hintExternal = document.getElementById('hint-external');
    const captchaLink = document.getElementById('captcha-link');
    const previewArea = document.getElementById('captcha-preview-area');
    const previewPlaceholder = document.getElementById('captcha-render-placeholder');

    const providerLinks = {
        'recaptcha': 'https://www.google.com/recaptcha/admin',
        'hcaptcha': 'https://dashboard.hcaptcha.com/',
        'turnstile': 'https://dash.cloudflare.com/?to=/:account/turnstile'
    };

    function loadCaptchaScript(id, src, callback) {
        if (window.grecaptcha && id === 'recaptcha-js') return callback();
        if (window.hcaptcha && id === 'hcaptcha-js') return callback();
        if (window.turnstile && id === 'turnstile-js') return callback();

        if (document.getElementById(id)) return; // Already loading

        const s = document.createElement('script');
        s.id = id; s.src = src; s.async = true; s.defer = true;
        s.onload = callback;
        document.head.appendChild(s);
    }

    if (providerSelect) {
        providerSelect.addEventListener('change', function() {
            const v = this.value;
            const siteKeyInput = document.getElementsByName('captcha_site_key')[0];
            const siteKey = siteKeyInput ? siteKeyInput.value.trim() : '';
            const isExternal = ['recaptcha', 'hcaptcha', 'turnstile'].includes(v);
            
            keysWrap.style.display = isExternal ? 'block' : 'none';
            hintImage.style.display = (v === 'image') ? 'flex' : 'none';
            hintRecaptchaV2.style.display = (v === 'recaptcha') ? 'flex' : 'none';
            hintTurnstile.style.display = (v === 'turnstile') ? 'flex' : 'none';
            previewArea.style.display = (v === 'none') ? 'none' : 'block';

            if (isExternal && providerLinks[v]) {
                captchaLink.href = providerLinks[v];
                hintExternal.style.display = 'flex';
                
                if (siteKey) {
                    previewPlaceholder.innerHTML = '<div id="captcha-preview-widget"></div>';
                    const container = document.getElementById('captcha-preview-widget');

                    if (v === 'recaptcha') {
                        loadCaptchaScript('recaptcha-js', 'https://www.google.com/recaptcha/api.js?render=explicit', () => {
                            const interval = setInterval(() => {
                                if (window.grecaptcha && window.grecaptcha.render) {
                                    clearInterval(interval);
                                    try { window.grecaptcha.render(container, { 'sitekey': siteKey }); } catch(e) {}
                                }
                            }, 100);
                        });
                    } else if (v === 'hcaptcha') {
                        loadCaptchaScript('hcaptcha-js', 'https://js.hcaptcha.com/1/api.js?render=explicit', () => {
                            const interval = setInterval(() => {
                                if (window.hcaptcha && window.hcaptcha.render) {
                                    clearInterval(interval);
                                    try { window.hcaptcha.render(container, { 'sitekey': siteKey }); } catch(e) {}
                                }
                            }, 100);
                        });
                    } else if (v === 'turnstile') {
                        loadCaptchaScript('turnstile-js', 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', () => {
                            const interval = setInterval(() => {
                                if (window.turnstile && window.turnstile.render) {
                                    clearInterval(interval);
                                    try { window.turnstile.render(container, { 'sitekey': siteKey }); } catch(e) {}
                                }
                            }, 100);
                        });
                    }
                } else {
                    previewPlaceholder.innerHTML = '<div style="text-align:center; color:var(--krono-text-3); font-size:0.85rem;"><i class="bi bi-eye-slash" style="font-size:1.5rem; display:block; margin-bottom:0.5rem;"></i>Saisissez votre clé du site pour voir l\'aperçu.</div>';
                }
            } else {
                hintExternal.style.display = 'none';
                if (v === 'image') {
                    previewPlaceholder.innerHTML = '<div style="text-align:center;">' +
                        '<img src="<?= url("/captcha/image") ?>?' + Math.random() + '" alt="CAPTCHA" style="border-radius: 4px; border: 1px solid var(--krono-border);">' +
                        '<div style="margin-top: 0.5rem; width: 200px; margin-left: auto; margin-right: auto; position: relative;">' +
                        '<input type="text" class="krono-input" placeholder="Saisir le code" disabled style="cursor:not-allowed; padding-left: 2.5rem; margin-bottom: 0;">' +
                        '<i class="bi bi-shield-lock" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--krono-text-3);"></i></div></div>';
                }
            }
        });
        
        // Update preview when key changes
        const skInput = document.getElementsByName('captcha_site_key')[0];
        if (skInput) {
            skInput.addEventListener('input', function() {
                if (['recaptcha', 'hcaptcha', 'turnstile'].includes(providerSelect.value)) {
                    providerSelect.dispatchEvent(new Event('change'));
                }
            });
        }
        
        // Init state
        providerSelect.dispatchEvent(new Event('change'));
    }

    const hash = window.location.hash.replace('#', '');
    if (hash && document.getElementById('tab-' + hash)) { switchTab(hash); }

    // ── TELEPORTATION DES MODALES ──────────────────────────
    // On déplace les modales à la racine du <body> pour s'assurer
    // qu'elles floutent l'intégralité de l'écran (sidebar incluse).
    const kcModals = ['kc-secret-modal', 'kc-disable-modal'];
    kcModals.forEach(id => {
        const el = document.getElementById(id);
        if (el) document.body.appendChild(el);
    });

    // ── GESTION DYNAMIQUE DE LA COULEUR ────────────────────
    const colorPicker = document.getElementById('primary_color_picker');
    const btnReset    = document.getElementById('btn-reset-color');
    const previewWrap = document.getElementById('color-preview-wrapper');
    const defaultColor = '<?= $config['default_primary_color'] ?? '#3b5fc0' ?>'.toLowerCase();
    const initialColor = colorPicker.value.toLowerCase();

    // Cache des éléments pour performance et fiabilité
    const els = {
        sAccent:    document.getElementById('swatch-accent'),
        sSecondary: document.getElementById('swatch-secondary'),
        sLight:     document.getElementById('swatch-light'),
        sSidebar:   document.getElementById('swatch-sidebar'),
        sGradient:  document.getElementById('swatch-gradient')
    };

    function hexToRgb(hex) {
        const r = parseInt(hex.slice(1, 3), 16);
        const g = parseInt(hex.slice(3, 5), 16);
        const b = parseInt(hex.slice(5, 7), 16);
        return { r, g, b };
    }

    function colorMix(hex, mixWith, weight) {
        const c1 = hexToRgb(hex);
        const c2 = hexToRgb(mixWith);
        const r = Math.round(c1.r * (weight / 100) + c2.r * (1 - weight / 100));
        const g = Math.round(c1.g * (weight / 100) + c2.g * (1 - weight / 100));
        const b = Math.round(c1.b * (weight / 100) + c2.b * (1 - weight / 100));
        return `#${((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1)}`;
    }

    function updateColorPreviews() {
        if (!colorPicker) return;
        const newColor = colorPicker.value.toLowerCase();
        const rgb = hexToRgb(newColor);
        
        // 1. Visibilité du bloc d'aperçu (si différent de l'état au chargement)
        if (newColor !== initialColor) {
            previewWrap?.classList.add('is-visible');
        } else {
            previewWrap?.classList.remove('is-visible');
        }

        // 2. Calcul des teintes
        const rgbStr = `${rgb.r}, ${rgb.g}, ${rgb.b}`;
        const hoverHex = colorMix(newColor, '#000000', 85); // 15% assombrissement
        const lightHex = colorMix(newColor, '#ffffff', 15); // 85% éclaircissement
        const gradient = `linear-gradient(135deg, ${newColor}, ${hoverHex})`;
        
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        const sidebarBgDarkHex = colorMix(newColor, '#000000', 8); // 8% de couleur primaire dans la sidebar sombre (réel)
        const sidebarHex = isDark ? sidebarBgDarkHex : '#ffffff';
        
        // Injection CSS locale ciblant uniquement les nouvelles boites d'aperçu
        if (previewWrap) {
            const newBoxes = previewWrap.querySelectorAll('.light-preview, .dark-preview, .sidebar-preview');
            newBoxes.forEach(box => {
                box.style.setProperty('--krono-accent', newColor);
                box.style.setProperty('--krono-accent-rgb', rgbStr);
                box.style.setProperty('--krono-accent-hover', hoverHex);
                box.style.setProperty('--krono-accent-light', `rgba(${rgbStr}, 0.15)`);
                box.style.setProperty('--krono-accent-gradient', gradient);
                box.style.setProperty('--krono-sidebar-active', box.classList.contains('dark-preview') ? `rgba(${rgbStr}, 0.2)` : `rgba(${rgbStr}, 0.1)`);
            });
            
            // Personnalisation dynamique de l'aperçu Sidebar pour correspondre EXACTEMENT à la réalité
            const sbBox = previewWrap.querySelector('.sidebar-preview');
            if (sbBox) {
                if (isDark) {
                    const sbRgb = hexToRgb(sidebarBgDarkHex);
                    sbBox.style.background = `rgba(${sbRgb.r}, ${sbRgb.g}, ${sbRgb.b}, 0.85)`;
                    sbBox.style.setProperty('--sidebar-preview-text', 'rgba(255, 255, 255, 0.8)');
                    sbBox.style.setProperty('--sidebar-preview-border', 'rgba(255, 255, 255, 0.08)');
                    sbBox.style.setProperty('--sidebar-preview-inactive', 'rgba(255, 255, 255, 0.5)');
                    sbBox.style.setProperty('--krono-sidebar-active', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.2)`);
                } else {
                    sbBox.style.background = 'rgba(255, 255, 255, 0.75)';
                    sbBox.style.setProperty('--sidebar-preview-text', 'var(--krono-text)');
                    sbBox.style.setProperty('--sidebar-preview-border', 'var(--krono-border)');
                    sbBox.style.setProperty('--sidebar-preview-inactive', 'var(--krono-text-3)');
                    sbBox.style.setProperty('--krono-sidebar-active', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.1)`);
                }
            }
        }

        // 3. Mise à jour des pastilles (swatches)
        if (els.sAccent)    els.sAccent.style.background = newColor;
        if (els.sSecondary) els.sSecondary.style.background = hoverHex;
        if (els.sLight)     els.sLight.style.background = `rgba(${rgbStr}, 0.15)`;
        if (els.sSidebar)   els.sSidebar.style.background = sidebarHex;
        if (els.sGradient)  els.sGradient.style.background = gradient;
    }

    if (colorPicker) {
        colorPicker.addEventListener('input', updateColorPreviews);
        colorPicker.addEventListener('change', updateColorPreviews);
    }

    btnReset?.addEventListener('click', function() {
        if (colorPicker) {
            colorPicker.value = defaultColor;
            updateColorPreviews();
        }
    });

    const toggleReg = document.getElementById('toggle-registration');
    if (toggleReg) {
        toggleReg.addEventListener('change', function() {
            const row = document.getElementById('row-approval');
            row.style.opacity = this.checked ? '1' : '.4';
            row.style.pointerEvents = this.checked ? '' : 'none';
            
            if (!this.checked) {
                const manualApprovalInput = row.querySelector('input[name="manual_approval"]');
                if (manualApprovalInput && manualApprovalInput.checked) {
                    manualApprovalInput.checked = false;
                    manualApprovalInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        });
    }
    const toggleKC = document.getElementById('toggle-kc');
    if (toggleKC) {
        toggleKC.addEventListener('change', function() {
            document.getElementById('kc-fields').classList.toggle('is-visible', this.checked);
        });
    }
});

function confirmDbChange() { document.getElementById('dbModal').classList.add('is-open'); }
function closeDbModal() { document.getElementById('dbModal').classList.remove('is-open'); }
function submitDbForm() {
    const pwd = document.getElementById('confirm_password_input').value;
    if (!pwd) return Krono.alert('Mot de passe requis.', { type: 'warning' });
    const hidden = document.createElement('input');
    hidden.type = 'hidden'; hidden.name = 'confirm_password'; hidden.value = pwd;
    const form = document.getElementById('form-db');
    form.appendChild(hidden);
    form.submit();
}

async function sendTestEmail() {
    const dest = document.getElementById('test_email_dest').value;
    const status = document.getElementById('test-smtp-status');
    const btn = document.getElementById('btn-test-smtp');
    if (!dest) return Krono.alert('Veuillez saisir une adresse e-mail de destination.', { type: 'warning' });
    status.style.display = 'block';
    status.innerHTML = '<div class="badge-krono badge-krono--neutral"><span class="u-spinner"></span> Tentative d\'envoi en cours...</div>';
    btn.disabled = true;
    try {
        const formData = new FormData();
        formData.append('email', dest);
        formData.append('_csrf_token', '<?= \Krono\Core\Security::csrfToken() ?>');

        const fields = ['smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_encryption', 'mail_from', 'mail_from_name'];        fields.forEach(f => {
            const el = document.getElementsByName(f)[0];
            if (el) formData.append(f, el.value);
        });
        
        const r = await fetch('<?= url('/admin/settings/test-email') ?>', { 
            method: 'POST', 
            body: formData 
        });
        const data = await r.json();
        if (data.success) {
            status.innerHTML = '<div class="krono-alert krono-alert--success"><i class="bi bi-check-circle"></i> ' + data.message + '</div>';
        } else {
            status.innerHTML = '<div class="krono-alert krono-alert--danger"><i class="bi bi-x-circle"></i> ' + data.message + '</div>';
        }
    } catch (e) {
        status.innerHTML = '<div class="krono-alert krono-alert--danger"><i class="bi bi-exclamation-triangle"></i> Erreur réseau ou serveur.</div>';
    } finally {
        btn.disabled = false;
    }
}

async function checkUpdate(type = 'core') {
    const area = document.getElementById('u-update-area-' + type);
    const badge = document.getElementById('u-status-badge-' + type);
    if (!area || !badge) return;

    area.innerHTML = '<div class="krono-alert krono-alert--info"><i class="bi bi-arrow-repeat spin"></i> Consultation du serveur de mise à jour...</div>';
    try {
        const formData = new FormData();
        formData.append('type', type);
        formData.append('_csrf_token', '<?= \Krono\Core\Security::csrfToken() ?>');

        const r = await fetch('<?= url('/admin/updates/check') ?>', {
            method:'POST',
            body: formData
        });
        const data = await r.json();
        if (data.error) throw new Error(data.error);
        if (!data.update_available) {
            badge.innerHTML = '<i class="bi bi-check-lg text-success"></i> À jour';
            area.innerHTML = '<div class="krono-alert krono-alert--success"><i class="bi bi-check-circle-fill"></i> Votre instance ('+type+') est à jour (v'+data.latest_version+').</div>';
        } else {
            badge.innerHTML = '<i class="bi bi-exclamation-circle-fill text-warning"></i> Mise à jour disponible';
            area.innerHTML = `
                <div class="krono-alert krono-alert--warning">
                    <i class="bi bi-info-circle-fill"></i>
                    <div>
                        <strong>Version v${data.latest_version} disponible.</strong><br>
                        Une nouvelle version stable est prête à être installée.
                    </div>
                </div>
                <div style="margin-top: 1rem;">
                    <button type="button" class="btn-krono btn-krono--primary" onclick="startUpdate('${data.latest_version}', '${type}')">
                        <i class="bi bi-cloud-arrow-down"></i> Mettre à jour vers v${data.latest_version}
                    </button>
                </div>`;
        }
    } catch(e) {
        badge.innerHTML = '<i class="bi bi-x-circle-fill text-danger"></i> Erreur';
        area.innerHTML = '<div class="krono-alert krono-alert--danger"><i class="bi bi-exclamation-triangle"></i> ' + e.message + '</div>';
    }
}

async function startUpdate(version, type = 'core') {
    const ok = await Krono.confirm('Lancer la mise à jour (' + type + ') vers la version v' + version + ' ?');
    if (!ok) return;
    document.getElementById('u-terminal').style.display = 'block';
    const body = document.getElementById('u-term-body');
    body.innerHTML = '<span style="color:#94a3b8"># Initialisation du processus...</span>\n';
    try {
        const resp = await fetch('<?= url('/admin/updates/apply') ?>', { 
            method: 'POST', 
            headers: { 'Content-Type':'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': '<?= \Krono\Core\Security::csrfToken() ?>' }, 
            body: 'version=' + version + '&type=' + type
        });
        const reader = resp.body.getReader();
        const decoder = new TextDecoder();
        while (true) {
            const {done, value} = await reader.read();
            if (done) break;
            const text = decoder.decode(value);
            const lines = text.split('\n');
            for(const line of lines) {
                if (!line.trim()) continue;
                try {
                    const obj = JSON.parse(line);
                    body.innerHTML += `<span style="color:#22c55e">></span> ${obj.msg}\n`;
                    body.scrollTop = body.scrollHeight;
                } catch(e) { if(line.includes('error')) body.innerHTML += `<span style="color:#ef4444">! ${line}</span>\n`; }
            }
        }
        body.innerHTML += '\n<span style="color:#facc15"># Mise à jour terminée avec succès. Redémarrage...</span>';
        setTimeout(() => window.location.reload(), 2000);
    } catch(e) { body.innerHTML += `<span style="color:#ef4444">!! ERREUR CRITIQUE : ${e.message}</span>\n`; }
}

// ── FONCTIONS SMTP ────────────────────────────────────────────────────────

function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}

function autoUpdatePort() {
    const enc = document.getElementById('smtp_encryption').value;
    const port = document.getElementById('smtp_port');
    
    // Si l'utilisateur a entré un port non standard, on évite de l'écraser
    // Sauf s'il était sur une des valeurs par défaut
    const defaultPorts = ['25', '465', '587'];
    
    if (port.value === '' || defaultPorts.includes(port.value)) {
        if (enc === 'tls') port.value = '587';
        else if (enc === 'ssl') port.value = '465';
        else if (enc === '') port.value = '25';
    }
}

// Initialisation de l'affichage SMTP au chargement
document.addEventListener('DOMContentLoaded', () => {
    //
});



/* ═══════════════════════════════════════════════════════════
   KRONOCONNECT — Dashboard État B
═══════════════════════════════════════════════════════════ */
const KW_CSRF = '<?= \Krono\Core\Security::csrfToken() ?>';
const KW_BASE = window.KRONO_BASE_URL || '';

async function kcStatusCheck() {
    const dot  = document.getElementById('kc-status-dot');
    const text = document.getElementById('kc-status-text');
    if (!dot || !text) return;

    text.textContent = 'Vérification…';

    try {
        const resp = await fetch(KW_BASE + '/admin/settings/kronoconnect/ping?' + new URLSearchParams({ url: '' }), {
            signal: AbortSignal.timeout(6000)
        });
        const data = await resp.json();
        if (data.online) {
            dot.style.background = 'var(--krono-success)';
            text.innerHTML = 'En ligne' + (data.version ? ' <span class="badge-krono badge-krono--success" style="font-size: 0.7rem; padding: 0.15rem 0.4rem; margin-left: 0.5rem; vertical-align: middle;">v' + data.version + '</span>' : '');
        } else {
            dot.style.background = 'var(--krono-danger)';
            text.textContent = 'Instance inaccessible';
        }
    } catch {
        dot.style.background = 'var(--krono-danger)';
        text.textContent = 'Erreur de connexion';
    }
}

async function kcUpdateSecret() {
    const secret  = (document.getElementById('kc-new-secret-input')?.value || '').trim();
    const feedback = document.getElementById('kc-secret-feedback');
    const btn      = document.getElementById('btn-kc-save-secret');

    if (!secret) { feedback.style.display='block'; feedback.innerHTML='<div class="krono-alert krono-alert--warning">Veuillez saisir le nouveau secret.</div>'; return; }

    btn.disabled = true;
    feedback.style.display = 'none';

    try {
        const body = new FormData();
        body.append('url',           '<?= e($kcConfig['url'] ?? '') ?>');
        body.append('client_id',     '<?= e($kcConfig['client_id'] ?? '') ?>');
        body.append('client_secret', secret);
        body.append('redirect_uri',  '<?= e($kcConfig['redirect_uri'] ?? '') ?>');
        body.append('_csrf_token',   KW_CSRF);

        const resp = await fetch(KW_BASE + '/admin/settings/kronoconnect/save', { method:'POST', body });
        const data = await resp.json();

        if (data.success) {
            feedback.style.display = 'block';
            feedback.innerHTML = '<div class="krono-alert krono-alert--success">Secret mis à jour avec succès.</div>';
            setTimeout(() => location.reload(), 1200);
        } else {
            feedback.style.display = 'block';
            feedback.innerHTML = '<div class="krono-alert krono-alert--danger">' + (data.error || 'Erreur.') + '</div>';
            btn.disabled = false;
        }
    } catch {
        feedback.style.display = 'block';
        feedback.innerHTML = '<div class="krono-alert krono-alert--danger">Erreur réseau.</div>';
        btn.disabled = false;
    }
}

async function kcSyncPermissions() {
    const btn      = document.getElementById('btn-kc-sync-perms');
    const feedback = document.getElementById('kc-sync-feedback');
    btn.disabled   = true;
    btn.innerHTML  = '<i class="bi bi-arrow-repeat"></i> Synchronisation…';
    feedback.style.display = 'none';

    try {
        const body = new FormData();
        body.append('_csrf_token', KW_CSRF);
        const resp = await fetch(KW_BASE + '/admin/settings/kronoconnect/sync-permissions', { method:'POST', body });
        const data = await resp.json();
        feedback.style.display = 'block';
        if (data.success) {
            feedback.innerHTML = '<div class="krono-alert krono-alert--success">Permissions synchronisées avec KronoConnect.</div>';
        } else {
            feedback.innerHTML = '<div class="krono-alert krono-alert--danger">' + (data.error || 'Erreur.') + '</div>';
        }
    } catch {
        feedback.style.display = 'block';
        feedback.innerHTML = '<div class="krono-alert krono-alert--danger">Erreur réseau.</div>';
    } finally {
        btn.disabled  = false;
        btn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Synchroniser les permissions';
    }
}

async function kcDisable() {
    try {
        const body = new FormData();
        body.append('_csrf_token', KW_CSRF);
        const resp = await fetch(KW_BASE + '/admin/settings/kronoconnect/disable', { method:'POST', body });
        const data = await resp.json();
        if (data.success) location.reload();
    } catch { /* silent */ }
}

let kcSetupPollInterval = null;

function startKcSetupPolling() {
    const kcUrl = document.getElementById('kc_url').value;
    const startUrl = '<?= url("/admin/kronoconnect/setup/start") ?>?kc_url=' + encodeURIComponent(kcUrl);
    document.getElementById('kc-reopen-link').href = startUrl;
    
    const waitModal = document.getElementById('kc-setup-wait-modal');
    if (waitModal.parentNode !== document.body) {
        document.body.appendChild(waitModal);
    }
    waitModal.classList.add('is-open');
    
    if (kcSetupPollInterval) clearInterval(kcSetupPollInterval);
    
    kcSetupPollInterval = setInterval(() => {
        fetch('<?= url("/admin/kronoconnect/setup/status") ?>')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    clearInterval(kcSetupPollInterval);
                    window.location.reload();
                } else if (data.status === 'refused') {
                    stopKcSetupPolling();
                    Krono.alert('L\'association a été refusée côté KronoConnect.', { type: 'error' });
                } else if (data.status === 'error_url') {
                    stopKcSetupPolling();
                    Krono.alert('L\'URL de KronoConnect est invalide.', { type: 'error' });
                } else if (data.status === 'error_ping') {
                    stopKcSetupPolling();
                    Krono.alert('Serveur KronoConnect injoignable.', { type: 'error' });
                } else if (data.status === 'error_token' || data.status === 'error_data' || data.status === 'error_write') {
                    stopKcSetupPolling();
                    Krono.alert('Une erreur technique s\'est produite pendant l\'association.', { type: 'error' });
                }
            })
            .catch(err => console.error(err));
    }, 2000);
}

function stopKcSetupPolling() {
    if (kcSetupPollInterval) clearInterval(kcSetupPollInterval);
    const waitModal = document.getElementById('kc-setup-wait-modal');
    if (waitModal) {
        waitModal.classList.remove('is-open');
    }
}

async function handleKcSetupForm(e) {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    const kcUrl = document.getElementById('kc_url').value.trim();

    if (!kcUrl) {
        Krono.alert('Veuillez entrer une URL.', { type: 'warning' });
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-arrow-repeat spin"></i> Vérification...';

    try {
        const resp = await fetch('<?= url("/admin/settings/kronoconnect/ping") ?>?' + new URLSearchParams({ url: kcUrl }), {
            signal: AbortSignal.timeout(5000)
        });
        const data = await resp.json();
        
        if (data.online) {
            // URL valide, on ouvre l'onglet et lance le polling
            const startUrl = '<?= url("/admin/kronoconnect/setup/start") ?>?kc_url=' + encodeURIComponent(kcUrl);
            window.open(startUrl, '_blank');
            startKcSetupPolling();
        } else {
            Krono.alert('Impossible de joindre KronoConnect à cette adresse.', { type: 'error' });
        }
    } catch (err) {
        Krono.alert('Erreur de connexion. Vérifiez l\'URL du serveur.', { type: 'error' });
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}
</script>
