<?php
/**
 * Dashboard Core — Page de débogage
 * Affichée uniquement si le module ne surcharge pas la route '/' ou '/dashboard'.
 */
?>

<div class="page-header">
    <div>
        <div class="page-header__title">KronoCore — Mode Débogage</div>
        <div class="page-header__subtitle">
            Attention : Le tableau de bord applicatif n'a pas été défini.
        </div>
    </div>
</div>

<div class="glass-card fade-in-up" style="margin-bottom:1.5rem; border-left: 4px solid var(--krono-warning);">
    <div style="display:flex; gap:1rem; align-items:flex-start;">
        <i class="bi bi-exclamation-triangle-fill" style="color:var(--krono-warning); font-size:1.5rem;"></i>
        <div>
            <h3 style="margin:0 0 .5rem 0; font-size:1.1rem;">Aucun tableau de bord applicatif détecté</h3>
            <p style="margin:0; font-size:.9rem; color:var(--krono-text-3); line-height:1.5;">
                Vous voyez cette page car le module installé n'a pas surchargé la route <code>/dashboard</code> dans son fichier <code>routes.php</code>. 
                Un module doit obligatoirement définir son propre tableau de bord pour remplacer cette vue.
            </p>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
    <!-- Infos Module -->
    <div class="glass-card fade-in-up anim-delay-1">
        <h3 style="margin-top:0; margin-bottom:1rem; display:flex; align-items:center; gap:.5rem;">
            <i class="bi bi-plug-fill" style="color:var(--krono-accent);"></i>
            Module chargé
        </h3>
        
        <?php if (!empty($moduleInfo)): ?>
            <table class="krono-table" style="background:transparent; box-shadow:none; border:1px solid var(--krono-border);">
                <tbody>
                    <tr>
                        <td style="width:40%; font-weight:600; color:var(--krono-text-3);">Nom technique</td>
                        <td><code><?= e($moduleInfo['name'] ?? 'N/A') ?></code></td>
                    </tr>
                    <tr>
                        <td style="font-weight:600; color:var(--krono-text-3);">Nom d'affichage</td>
                        <td><?= e($moduleInfo['display_name'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <td style="font-weight:600; color:var(--krono-text-3);">Version</td>
                        <td><span class="badge-krono badge-krono--info badge-no-dot">v<?= e($moduleInfo['version'] ?? 'N/A') ?></span></td>
                    </tr>
                    <tr>
                        <td style="font-weight:600; color:var(--krono-text-3);">Auteur</td>
                        <td><?= e($moduleInfo['author'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <td style="font-weight:600; color:var(--krono-text-3);">KronoCore requis</td>
                        <td><code><?= e($moduleInfo['requires_kronocore'] ?? 'N/A') ?></code></td>
                    </tr>
                </tbody>
            </table>
        <?php else: ?>
            <div style="color:var(--krono-danger); font-weight:600;">
                <i class="bi bi-x-circle-fill"></i> Aucun module détecté dans app/module/
            </div>
        <?php endif; ?>
    </div>

    <!-- Infos Système -->
    <div class="glass-card fade-in-up anim-delay-2">
        <h3 style="margin-top:0; margin-bottom:1rem; display:flex; align-items:center; gap:.5rem;">
            <i class="bi bi-cpu-fill" style="color:var(--krono-accent);"></i>
            Système KronoCore
        </h3>
        
        <table class="krono-table" style="background:transparent; box-shadow:none; border:1px solid var(--krono-border);">
            <tbody>
                <tr>
                    <td style="width:40%; font-weight:600; color:var(--krono-text-3);">Version Core</td>
                    <td><span class="badge-krono badge-krono--primary badge-no-dot">v<?= e($appConfig['version']) ?></span></td>
                </tr>
                <tr>
                    <td style="font-weight:600; color:var(--krono-text-3);">Version PHP</td>
                    <td><?= e($phpVersion) ?></td>
                </tr>
                <tr>
                    <td style="font-weight:600; color:var(--krono-text-3);">Environnement</td>
                    <td>
                        <?php if ($appConfig['debug'] ?? false): ?>
                            <span class="badge-krono badge-krono--danger">Développement (Debug ON)</span>
                        <?php else: ?>
                            <span class="badge-krono badge-krono--success">Production</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td style="font-weight:600; color:var(--krono-text-3);">Chemin Racine</td>
                    <td style="font-size:.8rem; word-break:break-all;"><code><?= ROOT_PATH ?></code></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>