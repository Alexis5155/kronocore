<?php
/**
 * Vue détaillée de l'état et de la configuration du module applicatif
 * Variables disponibles : $moduleExists, $moduleInfo, $dependencies
 */
$breadcrumb = [
    ['label' => 'Administration', 'href' => '/admin'],
    ['label' => 'État du Module'],
];
?>

<div class="page-header">
    <div>
        <div class="page-header__title">État du Module</div>
        <div class="page-header__subtitle">Vue d'ensemble technique, fonctionnelle et statut opérationnel du module applicatif.</div>
    </div>
</div>

<?php if (!$moduleExists): ?>
    <div class="glass-card fade-in-up" style="padding: 3rem; text-align: center;">
        <div style="width: 64px; height: 64px; border-radius: 50%; background: rgba(239, 68, 68, 0.1); display: inline-flex; align-items: center; justify-content: center; color: #ef4444; margin-bottom: 1.5rem;">
            <i class="bi bi-exclamation-triangle-fill" style="font-size: 2rem;"></i>
        </div>
        <h2 style="margin: 0 0 0.5rem 0; font-size: 1.4rem; font-weight: 700; color: var(--krono-text);">Aucun module applicatif chargé</h2>
        <p style="color: var(--krono-text-3); font-size: 0.9rem; max-width: 500px; margin: 0 auto 1.5rem auto;">
            KronoCore fonctionne actuellement en mode minimaliste. Pour charger un module, assurez-vous que le fichier de configuration <code>app/module/module.json</code> est présent et correctement structuré.
        </p>
    </div>
<?php else: ?>

    <div class="module-grid">
        
        <!-- ================= COLONNE DE GAUCHE ================= -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            
            <!-- Identité & Métadonnées -->
            <div class="glass-card fade-in-up" style="padding: 2rem; display: flex; flex-direction: column; align-items: center; text-align: center; gap: 1rem; position: relative; overflow: hidden;">
                <!-- Effet lumineux décoratif -->
                <div style="position: absolute; top: -50px; left: -50px; width: 150px; height: 150px; background: var(--krono-accent); filter: blur(70px); opacity: 0.15; border-radius: 50%;"></div>
                
                <div style="width: 72px; height: 72px; border-radius: 18px; background: var(--krono-accent-gradient); display: flex; align-items: center; justify-content: center; color: white; box-shadow: var(--krono-glass-shadow); z-index: 1;">
                    <i class="bi <?= e($moduleInfo['icon'] ?? 'bi-box') ?>" style="font-size: 2.2rem;"></i>
                </div>
                
                <div style="margin-top: 0.5rem; z-index: 1;">
                    <h2 style="margin: 0; font-size: 1.5rem; font-weight: 800; color: var(--krono-text);">
                        <?= e($moduleInfo['name'] ?? 'Module Inconnu') ?>
                    </h2>
                    <span class="badge-krono badge-krono--info badge-no-dot" style="margin-top: 0.6rem; display: inline-block; font-size: 0.8rem; padding: 0.25rem 0.75rem;">
                        v<?= e($moduleInfo['version'] ?? '1.0.0') ?>
                    </span>
                </div>
                
                <p style="color: var(--krono-text-2); font-size: 0.9rem; line-height: 1.5; margin: 0.5rem 0 1rem 0; z-index: 1;">
                    <?= e($moduleInfo['description'] ?? 'Aucune description fournie.') ?>
                </p>
                
                <div style="width: 100%; border-top: 1px solid var(--krono-border-light); padding-top: 1.25rem; display: flex; flex-direction: column; gap: 0.85rem; text-align: left; z-index: 1;">
                    <?php if (!empty($moduleInfo['update_repo'])): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem;">
                        <span style="color: var(--krono-text-3); font-weight: 500;">Dépôt de mise à jour</span>
                        <a href="https://github.com/<?= e($moduleInfo['update_repo']) ?>" target="_blank" rel="noopener" style="font-weight: 600; color: var(--krono-accent); text-decoration: none; display: flex; align-items: center; gap: 0.25rem;">
                            <i class="bi bi-github"></i> <?= e($moduleInfo['update_repo']) ?>
                        </a>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($moduleInfo['requires_kronocore'])): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem;">
                        <span style="color: var(--krono-text-3); font-weight: 500;">KronoCore requis</span>
                        <span class="badge-krono badge-krono--neutral badge-no-dot" style="font-family: monospace; font-weight: 700; font-size: 0.75rem; padding: 0.2rem 0.5rem;">
                            <?= e($moduleInfo['requires_kronocore']) ?>
                        </span>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($moduleInfo['primary_color'])): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem;">
                        <span style="color: var(--krono-text-3); font-weight: 500;">Couleur principale</span>
                        <span style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600; color: var(--krono-text);">
                            <span style="width: 14px; height: 14px; border-radius: 50%; background-color: <?= e($moduleInfo['primary_color']) ?>; border: 1px solid var(--krono-border); display: inline-block;"></span>
                            <?= e($moduleInfo['primary_color']) ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>


            <!-- Dépendances Système -->
            <div class="glass-card fade-in-up" style="padding: 1.5rem; animation-delay: 0.14s;">
                <h3 style="margin-top: 0; margin-bottom: 1.25rem; font-size: 1.05rem; color: var(--krono-text); display: flex; align-items: center; gap: 0.5rem; border-bottom: 1px solid var(--krono-border-light); padding-bottom: 0.75rem;">
                    <i class="bi bi-plug-fill" style="color: var(--krono-accent);"></i> Dépendances système
                </h3>
                
                <?php if (empty($dependencies)): ?>
                    <p style="color: var(--krono-text-3); font-size: 0.88rem; margin: 0; text-align: center; padding: 1rem 0;">
                        Ce module ne requiert aucune dépendance externe.
                    </p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <?php foreach ($dependencies as $dep): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.6rem 0.8rem; background: var(--krono-surface-3); border-radius: 8px; border: 1px solid var(--krono-border-light);">
                                <div style="display: flex; flex-direction: column; min-width: 0;">
                                    <span style="font-size: 0.82rem; font-weight: 700; color: var(--krono-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 140px;" title="<?= e($dep['name']) ?>"><?= e($dep['name']) ?></span>
                                    <span style="font-size: 0.65rem; color: var(--krono-text-3); text-transform: uppercase; margin-top: 0.1rem;"><?= e($dep['type']) ?></span>
                                </div>
                                <div>
                                    <?php if ($dep['installed']): ?>
                                        <span class="badge-krono badge-krono--info badge-no-dot" style="font-size: 0.7rem; font-weight: 700; padding: 0.2rem 0.5rem; background: rgba(22, 163, 74, 0.15); color: #22c55e;">
                                            <i class="bi bi-check-circle-fill"></i> Actif
                                        </span>
                                    <?php else: ?>
                                        <span class="badge-krono badge-krono--danger badge-no-dot" style="font-size: 0.7rem; font-weight: 700; padding: 0.2rem 0.5rem;">
                                            <i class="bi bi-x-circle-fill"></i> Manquant
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>

        <!-- ================= COLONNE DE DROITE ================= -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            
            <!-- Fonctionnalités Déclarées -->
            <div class="glass-card fade-in-up" style="padding: 2rem; animation-delay: 0.07s;">
                <h3 style="margin-top: 0; margin-bottom: 1.5rem; font-size: 1.15rem; color: var(--krono-text); display: flex; align-items: center; gap: 0.5rem; border-bottom: 1px solid var(--krono-border-light); padding-bottom: 0.75rem;">
                    <i class="bi bi-award-fill" style="color: var(--krono-accent);"></i> Fonctionnalités du module
                </h3>
                
                <?php if (empty($moduleInfo['features'])): ?>
                    <p style="color: var(--krono-text-3); font-size: 0.9rem; text-align: center; padding: 2rem 0; margin: 0;">
                        Aucune fonctionnalité spécifique déclarée dans la configuration.
                    </p>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                        <?php foreach ($moduleInfo['features'] as $feat): ?>
                            <div class="feature-card" style="padding: 1.25rem; background: var(--krono-surface-3); border-radius: 12px; border: 1px solid var(--krono-border-light); display: flex; flex-direction: column; gap: 0.75rem; transition: transform 0.2s, box-shadow 0.2s;">
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: var(--krono-accent-light); display: flex; align-items: center; justify-content: center; color: var(--krono-accent);">
                                    <i class="bi <?= e($feat['icon'] ?? 'bi-star-fill') ?>" style="font-size: 1.1rem;"></i>
                                </div>
                                <div>
                                    <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--krono-text);"><?= e($feat['title'] ?? 'Sans Titre') ?></h4>
                                    <p style="margin: 0.35rem 0 0 0; font-size: 0.8rem; color: var(--krono-text-2); line-height: 1.4;"><?= e($feat['description'] ?? '') ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Permissions Exposées -->
            <div class="glass-card fade-in-up" style="padding: 2rem; animation-delay: 0.21s;">
                <h3 style="margin-top: 0; margin-bottom: 1.5rem; font-size: 1.15rem; color: var(--krono-text); display: flex; align-items: center; gap: 0.5rem; border-bottom: 1px solid var(--krono-border-light); padding-bottom: 0.75rem;">
                    <i class="bi bi-shield-lock-fill" style="color: var(--krono-accent);"></i> Permissions déclarées
                </h3>
                
                <?php if (empty($moduleInfo['permissions'])): ?>
                    <p style="color: var(--krono-text-3); font-size: 0.9rem; text-align: center; padding: 2rem 0; margin: 0;">
                        Ce module ne déclare aucune permission spécifique.
                    </p>
                <?php else: ?>
                    <div class="table-responsive" style="margin: 0; border: 1px solid var(--krono-border-light); border-radius: 12px; overflow: hidden;">
                        <table class="krono-table" style="margin: 0;">
                            <thead>
                                <tr>
                                    <th style="background: var(--krono-surface-3); font-weight: 700; font-size: 0.8rem; text-transform: uppercase;">Clé</th>
                                    <th style="background: var(--krono-surface-3); font-weight: 700; font-size: 0.8rem; text-transform: uppercase;">Nom</th>
                                    <th style="background: var(--krono-surface-3); font-weight: 700; font-size: 0.8rem; text-transform: uppercase;">Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($moduleInfo['permissions'] as $perm): ?>
                                    <tr>
                                        <td style="white-space: nowrap;">
                                            <span class="badge-krono badge-krono--neutral badge-no-dot" style="font-family: monospace; font-size: 0.75rem; font-weight: 700;">
                                                <i class="bi bi-key-fill" style="margin-right: 0.25rem;"></i>
                                                <?= e($perm['key'] ?? '') ?>
                                            </span>
                                        </td>
                                        <td style="font-weight: 600; color: var(--krono-text); font-size: 0.85rem; white-space: nowrap;">
                                            <?= e($perm['label'] ?? '') ?>
                                        </td>
                                        <td style="color: var(--krono-text-2); font-size: 0.8rem; line-height: 1.4;">
                                            <?= e($perm['description'] ?? '') ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Éléments de navigation (Sidebar) -->
            <div class="glass-card fade-in-up" style="padding: 2rem; animation-delay: 0.28s;">
                <h3 style="margin-top: 0; margin-bottom: 1.5rem; font-size: 1.15rem; color: var(--krono-text); display: flex; align-items: center; gap: 0.5rem; border-bottom: 1px solid var(--krono-border-light); padding-bottom: 0.75rem;">
                    <i class="bi bi-menu-button-wide-fill" style="color: var(--krono-accent);"></i> Éléments de navigation injectés
                </h3>
                
                <?php if (empty($moduleInfo['sidebar'])): ?>
                    <p style="color: var(--krono-text-3); font-size: 0.9rem; text-align: center; padding: 2rem 0; margin: 0;">
                        Ce module n'injecte aucun élément dans le menu latéral.
                    </p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <?php foreach ($moduleInfo['sidebar'] as $link): ?>
                            <?php if (isset($link['section'])): ?>
                                <div style="font-size: 0.75rem; font-weight: 700; color: var(--krono-accent); text-transform: uppercase; letter-spacing: 1px; margin-top: 0.75rem; margin-bottom: 0.25rem; display: flex; align-items: center; gap: 0.5rem;">
                                    <i class="bi bi-grid-fill"></i> Section : <?= e($link['section']) ?>
                                </div>
                            <?php else: ?>
                                <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.75rem 1rem; background: var(--krono-surface-3); border-radius: 10px; border: 1px solid var(--krono-border-light);">
                                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                                        <div style="width: 28px; height: 28px; border-radius: 6px; background: var(--krono-border-light); display: flex; align-items: center; justify-content: center; color: var(--krono-text-2);">
                                            <i class="bi <?= e($link['icon'] ?? 'bi-link') ?>"></i>
                                        </div>
                                        <span style="font-size: 0.85rem; font-weight: 600; color: var(--krono-text);"><?= e($link['label'] ?? '') ?></span>
                                    </div>
                                    <code style="font-size: 0.75rem; color: var(--krono-text-3); background: var(--krono-border-light); padding: 0.15rem 0.4rem; border-radius: 4px;">
                                        <?= e($link['href'] ?? '') ?>
                                    </code>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>

    </div>

<?php endif; ?>

<style>
.module-grid {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 1.5rem;
    align-items: start;
}
@media (max-width: 992px) {
    .module-grid {
        grid-template-columns: 1fr;
    }
}
.feature-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--krono-glass-shadow);
}
</style>
