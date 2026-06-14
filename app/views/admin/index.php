<?php
/**
 * Admin — Tableau de bord
 * Variables : $stats, $recentLogs, $recentUsers, $serverInfo, $moduleData, $currentUser, $appConfig
 */
$version    = $appConfig['version'] ?? '1.0.0';
$isDebug    = (bool) ($appConfig['debug'] ?? false);
$modName    = $moduleData['name']    ?? null;
$modVersion = $moduleData['version'] ?? null;
$modIcon    = $moduleData['icon']    ?? 'bi-puzzle-fill';
?>

<div class="page-header">
    <div>
        <div class="page-header__title">Administration</div>
        <div class="page-header__subtitle">Vue d'ensemble de la plateforme</div>
    </div>
    <div class="page-header__actions">
        <a href="<?= url('/admin/users') ?>" class="btn-krono btn-krono--primary">
            <i class="bi bi-people-fill"></i> Gérer les utilisateurs
        </a>
    </div>
</div>

<!-- ══ STAT CARDS ═══════════════════════════════════════════════ -->
<div class="adm-stats">

    <div class="adm-stat-card glass-card fade-in-up">
        <div class="adm-stat-card__icon" style="background:var(--krono-accent-gradient);">
            <i class="bi bi-people-fill"></i>
        </div>
        <div class="adm-stat-card__body">
            <div class="adm-stat-card__value"><?= number_format((int)($stats['total_users'] ?? 0)) ?></div>
            <div class="adm-stat-card__label">Utilisateurs</div>
        </div>
    </div>

    <div class="adm-stat-card glass-card fade-in-up" style="animation-delay:.07s;">
        <div class="adm-stat-card__icon" style="background:linear-gradient(135deg,#16a34a,#22c55e);">
            <i class="bi bi-person-check-fill"></i>
        </div>
        <div class="adm-stat-card__body">
            <div class="adm-stat-card__value"><?= number_format((int)($stats['active_users'] ?? 0)) ?></div>
            <div class="adm-stat-card__label">Comptes actifs</div>
        </div>
    </div>

    <?php $pending = (int)($stats['pending_users'] ?? 0); ?>
    <div class="adm-stat-card glass-card fade-in-up" style="animation-delay:.14s;">
        <div class="adm-stat-card__icon" style="background:linear-gradient(135deg,#d97706,#f59e0b);">
            <i class="bi bi-person-exclamation"></i>
        </div>
        <div class="adm-stat-card__body">
            <div class="adm-stat-card__value"><?= $pending ?></div>
            <div class="adm-stat-card__label">En attente</div>
        </div>
        <?php if ($pending > 0): ?>
            <a href="<?= url('/admin/users') ?>" class="adm-stat-card__action" title="Voir les comptes en attente">
                <i class="bi bi-arrow-right"></i>
            </a>
        <?php endif; ?>
    </div>

    <div class="adm-stat-card glass-card fade-in-up" style="animation-delay:.21s;">
        <div class="adm-stat-card__icon" style="background:linear-gradient(135deg,#64748b,#94a3b8);">
            <i class="bi bi-tag-fill"></i>
        </div>
        <div class="adm-stat-card__body">
            <div class="adm-stat-card__value" style="font-size:1.4rem;">v<?= e($version) ?></div>
            <div class="adm-stat-card__label">Version KronoCore</div>
        </div>
    </div>

</div>

<!-- ══ GRILLE PRINCIPALE ═════════════════════════════════════════ -->
<div class="adm-grid">

    <!-- Colonne principale -->
    <div class="adm-col-main">

        <!-- Activité récente -->
        <div class="glass-card fade-in-up adm-card-flush" style="animation-delay:.28s;">
            <div class="adm-card-header">
                <span class="adm-card-header__title">
                    <i class="bi bi-journal-text" style="color:var(--krono-accent);"></i>
                    Activité récente
                </span>
                <a href="<?= url('/admin/logs') ?>" class="adm-card-header__link">Tout voir</a>
            </div>

            <?php if (empty($recentLogs)): ?>
                <div class="adm-empty">Aucune activité enregistrée.</div>
            <?php else: ?>
                <?php
                $levelColors = [
                    'info'     => 'info',
                    'warning'  => 'warning',
                    'error'    => 'danger',
                    'critical' => 'danger',
                    'debug'    => 'neutral',
                ];
                $levelIcons = [
                    'info'     => 'bi-info-circle-fill',
                    'warning'  => 'bi-exclamation-triangle-fill',
                    'error'    => 'bi-x-circle-fill',
                    'critical' => 'bi-radioactive',
                    'debug'    => 'bi-bug-fill',
                ];
                foreach ($recentLogs as $log):
                    $lvl   = $log['level'] ?? 'info';
                    $color = $levelColors[$lvl] ?? 'neutral';
                    $icon  = $levelIcons[$lvl]  ?? 'bi-dot';
                ?>
                    <div class="adm-log-row">
                        <div class="adm-log-row__badge">
                            <span class="badge-krono badge-krono--<?= $color ?> badge-no-dot">
                                <i class="bi <?= $icon ?>" style="font-size:.65rem;"></i>
                                <?= ucfirst($lvl) ?>
                            </span>
                        </div>
                        <div class="adm-log-row__body">
                            <div class="adm-log-row__msg"><?= e($log['message']) ?></div>
                            <div class="adm-log-row__time"><?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Informations Système -->
        <div class="glass-card fade-in-up" style="animation-delay:.42s;">
            <div class="adm-section-title">
                <i class="bi bi-cpu-fill" style="color:var(--krono-accent);"></i>
                Informations Système
            </div>
            <div class="adm-sysinfo-grid">
                <div class="adm-sysinfo-item">
                    <span class="adm-sysinfo-item__key">PHP</span>
                    <span class="adm-sysinfo-item__val"><?= e($serverInfo['php']) ?></span>
                </div>
                <div class="adm-sysinfo-item">
                    <span class="adm-sysinfo-item__key">MySQL</span>
                    <span class="adm-sysinfo-item__val"><?= e($serverInfo['mysql']) ?></span>
                </div>
                <div class="adm-sysinfo-item">
                    <span class="adm-sysinfo-item__key">Système</span>
                    <span class="adm-sysinfo-item__val"><?= e($serverInfo['os']) ?></span>
                </div>
                <div class="adm-sysinfo-item">
                    <span class="adm-sysinfo-item__key">Memory Limit</span>
                    <span class="adm-sysinfo-item__val"><?= e($serverInfo['limit']) ?></span>
                </div>
                <div class="adm-sysinfo-item">
                    <span class="adm-sysinfo-item__key">Environnement</span>
                    <span class="adm-sysinfo-item__val">
                        <?php if ($isDebug): ?>
                            <span class="badge-krono badge-krono--warning badge-no-dot">
                                <i class="bi bi-bug-fill"></i> Développement
                            </span>
                        <?php else: ?>
                            <span class="badge-krono badge-krono--success badge-no-dot">
                                <i class="bi bi-shield-check"></i> Production
                            </span>
                        <?php endif; ?>
                    </span>
                </div>
                <?php if ($modName): ?>
                <div class="adm-sysinfo-item">
                    <span class="adm-sysinfo-item__key">Module</span>
                    <span class="adm-sysinfo-item__val">
                        <i class="bi <?= e($modIcon) ?>" style="color:var(--krono-accent); margin-right:.25rem;"></i>
                        <?= e($modName) ?><?= $modVersion ? ' <span style="color:var(--krono-text-3); font-weight:400;">v' . e($modVersion) . '</span>' : '' ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>
        </div>

    </div><!-- /adm-col-main -->

    <!-- Colonne secondaire -->
    <div class="adm-col-side">

        <!-- Derniers membres -->
        <div class="glass-card fade-in-up adm-card-flush anim-delay-6">
            <div class="adm-card-header">
                <span class="adm-card-header__title">
                    <i class="bi bi-person-plus-fill" style="color:var(--krono-accent);"></i>
                    Nouveaux membres
                </span>
            </div>

            <?php if (empty($recentUsers)): ?>
                <div class="adm-empty">Aucun utilisateur.</div>
            <?php else: ?>
                <?php foreach ($recentUsers as $u):
                    $init = strtoupper(substr($u['prenom'], 0, 1) . substr($u['nom'], 0, 1));
                ?>
                    <div class="adm-user-row">
                        <div class="adm-user-row__avatar"><?= e($init) ?></div>
                        <div class="adm-user-row__body">
                            <div class="adm-user-row__name"><?= e($u['prenom'] . ' ' . $u['nom']) ?></div>
                            <div class="adm-user-row__date">Inscrit le <?= date('d/m/y', strtotime($u['created_at'])) ?></div>
                        </div>
                        <a href="<?= url('/admin/users/edit/' . $u['id']) ?>" class="adm-user-row__edit" title="Modifier">
                            <i class="bi bi-pencil-square"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
                <div class="adm-card-footer">
                    <a href="<?= url('/admin/users') ?>" class="btn-krono btn-krono--secondary" style="width:100%; font-size:.75rem; padding:.4rem;">
                        Voir tous les utilisateurs
                    </a>
                </div>
            <?php endif; ?>
        </div>

    </div><!-- /adm-col-side -->

</div><!-- /adm-grid -->

<style>
/* ── Stat cards ────────────────────────────────────────────── */
.adm-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}
.adm-stat-card {
    display: flex;
    align-items: center;
    gap: 1rem;
    position: relative;
    overflow: hidden;
}
.adm-stat-card__icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 1.25rem;
    flex-shrink: 0;
}
.adm-stat-card__value {
    font-size: 1.75rem;
    font-weight: 800;
    color: var(--krono-text);
    line-height: 1;
}
.adm-stat-card__label {
    font-size: .75rem;
    color: var(--krono-text-3);
    margin-top: .15rem;
}
.adm-stat-card__action {
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--krono-text-3);
    font-size: .9rem;
    text-decoration: none;
    transition: color .15s;
}
.adm-stat-card__action:hover { color: var(--krono-accent); }

/* ── Grille principale ────────────────────────────────────── */
.adm-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}
@media (max-width: 992px) {
    .adm-grid { grid-template-columns: 1fr; }
}
.adm-col-main,
.adm-col-side {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

/* ── Cards avec flush (padding zéro + header interne) ─────── */
.adm-card-flush { padding: 0; }
.adm-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.1rem 1.5rem;
    border-bottom: 1px solid var(--krono-border);
}
.adm-card-header__title {
    font-size: .8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .7px;
    color: var(--krono-text-2);
    display: flex;
    align-items: center;
    gap: .5rem;
}
.adm-card-header__link {
    font-size: .75rem;
    font-weight: 600;
    color: var(--krono-accent);
    text-decoration: none;
}
.adm-card-header__link:hover { text-decoration: underline; }
.adm-card-footer {
    padding: 1rem 1.5rem;
    border-top: 1px solid var(--krono-border-light);
}
.adm-empty {
    padding: 2rem;
    text-align: center;
    color: var(--krono-text-3);
    font-size: .85rem;
}

/* ── Section title (pour les cards normales) ──────────────── */
.adm-section-title {
    font-size: .8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .7px;
    color: var(--krono-text-2);
    display: flex;
    align-items: center;
    gap: .5rem;
    margin-bottom: 1.1rem;
}

/* ── Lignes de log ────────────────────────────────────────── */
.adm-log-row {
    display: flex;
    gap: 1rem;
    align-items: flex-start;
    padding: .7rem 1.5rem;
    border-bottom: 1px solid var(--krono-border-light);
}
.adm-log-row:last-child { border-bottom: none; }
.adm-log-row__badge { width: 80px; flex-shrink: 0; display: flex; justify-content: center; }
.adm-log-row__msg { font-size: .85rem; color: var(--krono-text); line-height: 1.4; }
.adm-log-row__time { font-size: .7rem; color: var(--krono-text-3); margin-top: .15rem; }

/* ── Grille système ───────────────────────────────────────── */
.adm-sysinfo-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: .75rem;
}
.adm-sysinfo-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: .55rem .75rem;
    background: var(--krono-surface-3);
    border-radius: 8px;
    border: 1px solid var(--krono-border-light);
    gap: .5rem;
}
.adm-sysinfo-item__key {
    font-size: .75rem;
    color: var(--krono-text-3);
    white-space: nowrap;
}
.adm-sysinfo-item__val {
    font-size: .75rem;
    font-weight: 700;
    color: var(--krono-text);
    text-align: right;
}

/* ── Lignes utilisateurs ──────────────────────────────────── */
.adm-user-row {
    display: flex;
    align-items: center;
    gap: .75rem;
    padding: .7rem 1.5rem;
    border-bottom: 1px solid var(--krono-border-light);
}
.adm-user-row:last-of-type { border-bottom: none; }
.adm-user-row__avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: var(--krono-accent-gradient);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .68rem;
    font-weight: 700;
    flex-shrink: 0;
}
.adm-user-row__body { flex: 1; min-width: 0; }
.adm-user-row__name {
    font-size: .82rem;
    font-weight: 600;
    color: var(--krono-text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.adm-user-row__date { font-size: .68rem; color: var(--krono-text-3); }
.adm-user-row__edit {
    color: var(--krono-text-3);
    font-size: .9rem;
    text-decoration: none;
    transition: color .15s;
}
.adm-user-row__edit:hover { color: var(--krono-accent); }
</style>
