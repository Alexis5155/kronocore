<?php
/**
 * Admin — Liste des utilisateurs
 * Variables : $result (rows, total, page, totalPages), $filters, $roles
 */
?>

<div class="page-header">
    <div>
        <div class="page-header__title">Utilisateurs</div>
        <div class="page-header__subtitle">
            <?= number_format($result['total']) ?> compte<?= $result['total'] > 1 ? 's' : '' ?> enregistré<?= $result['total'] > 1 ? 's' : '' ?>
        </div>
    </div>
    <div class="page-header__actions">
        <?php if (\Krono\Core\Session::hasPermission('users.approuve')): ?>
            <button type="button" class="btn-krono btn-krono--secondary" onclick="openApprovalsModal()" style="position:relative; margin-right: .5rem;">
                <i class="bi bi-person-check-fill"></i> Approbations
                <?php if (!empty($pending)): ?>
                    <span class="krono-notif-badge" style="display:flex;"><?= count($pending) ?></span>
                <?php endif; ?>
            </button>
        <?php endif; ?>
        <a href="<?= url('/admin/users/create') ?>" class="btn-krono btn-krono--primary">
            <i class="bi bi-person-plus-fill"></i> Nouvel utilisateur
        </a>
    </div>
</div>

<!-- Filtres -->
<?php $activeFilters = count(array_filter($filters)); ?>
<form method="GET" action="<?= url('/admin/users') ?>" class="krono-filter-bar">

    <div class="krono-filter-bar__field krono-filter-bar__field--grow">
        <div class="krono-filter-search">
            <i class="bi bi-search krono-filter-search-icon"></i>
            <input type="text" name="q" class="krono-input"
                   aria-label="Recherche"
                   placeholder="Nom, prénom, e-mail…"
                   value="<?= e($filters['search']) ?>">
        </div>
    </div>

    <div class="krono-filter-bar__sep"></div>

    <div class="krono-filter-bar__field krono-filter-bar__field--md">
        <select name="status" class="krono-input" aria-label="Statut">
            <option value="">Tous les statuts</option>
            <option value="actif" <?= $filters['status'] === 'actif' ? 'selected' : '' ?>>Actif</option>
            <option value="desactive" <?= $filters['status'] === 'desactive' ? 'selected' : '' ?>>Désactivé</option>
            <option value="attente_validation" <?= $filters['status'] === 'attente_validation' ? 'selected' : '' ?>>Attente validation</option>
            <option value="verification_mail" <?= $filters['status'] === 'verification_mail' ? 'selected' : '' ?>>Attente e-mail</option>
        </select>
    </div>

    <div class="krono-filter-bar__field krono-filter-bar__field--md">
        <select name="role" class="krono-input" aria-label="Rôle">
            <option value="">Tous les rôles</option>
            <?php foreach ($roles as $r): ?>
                <option value="<?= e($r['name']) ?>" <?= $filters['role'] === $r['name'] ? 'selected' : '' ?>>
                    <?= e($r['display_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="krono-filter-bar__actions">
        <?php if ($activeFilters > 0): ?>
        <span class="krono-filter-count" title="<?= $activeFilters ?> filtre<?= $activeFilters > 1 ? 's' : '' ?> actif<?= $activeFilters > 1 ? 's' : '' ?>">
            <i class="bi bi-funnel-fill"></i> <?= $activeFilters ?>
        </span>
        <a href="<?= url('/admin/users') ?>" class="btn-krono btn-krono--ghost" title="Réinitialiser">
            <i class="bi bi-x-lg"></i>
        </a>
        <?php endif; ?>
        <button type="submit" class="btn-krono btn-krono--primary">
            <i class="bi bi-funnel-fill"></i> Filtrer
        </button>
    </div>

</form>

<!-- Tableau -->
<div class="krono-table-wrap fade-in-up anim-delay-2">
    <table class="krono-table">
        <thead>
            <tr>
                <th>Utilisateur</th>
                <th>Rôle</th>
                <th>Statut</th>
                <th>Dernière connexion</th>
                <th>Créé le</th>
                <th style="text-align:right;">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($result['rows'])): ?>
            <tr>
                <td colspan="6">
                    <div class="krono-table-empty">
                        <i class="bi bi-people"></i>
                        Aucun utilisateur trouvé
                    </div>
                </td>
            </tr>
        <?php else: ?>
            <?php foreach ($result['rows'] as $u): ?>
            <tr>
                <!-- Utilisateur -->
                <td>
                    <div style="display:flex; align-items:center; gap:.75rem;">
                        <div style="width:36px;height:36px;border-radius:50%;
                                    background: var(--krono-accent-gradient);
                                    color:white;display:flex;align-items:center;justify-content:center;
                                    font-size:.75rem;font-weight:700;flex-shrink:0;">
                            <?= strtoupper(substr($u['prenom'],0,1) . substr($u['nom'],0,1)) ?>
                        </div>
                        <div>
                            <div style="font-weight:600;color:var(--krono-text);">
                                <?= e($u['prenom'] . ' ' . $u['nom']) ?>
                            </div>
                            <div style="font-size:.78rem;color:var(--krono-text-3);">
                                <?= e($u['email']) ?>
                            </div>
                        </div>
                    </div>
                </td>

                <!-- Rôle -->
                <td>
                    <?php $roleColor = match($u['role']) {
                        'super_admin' => 'danger',
                        'admin'       => 'warning',
                        'user'        => 'neutral',
                        default       => 'info',
                    }; ?>
                    <span class="badge-krono badge-krono--<?= $roleColor ?> badge-no-dot">
                        <?= e($u['role_display'] ?? $u['role']) ?>
                    </span>
                </td>

                <!-- Statut -->
                <td>
                    <?php $statusColor = match($u['status']) {
                        'actif' => 'success',
                        'desactive' => 'danger',
                        'attente_validation' => 'warning',
                        'verification_mail' => 'info',
                        default => 'neutral'
                    }; 
                    $statusLabel = match($u['status']) {
                        'actif' => 'Actif',
                        'desactive' => 'Désactivé',
                        'attente_validation' => 'Attente validation',
                        'verification_mail' => 'Attente e-mail',
                        default => 'Inconnu'
                    };
                    ?>
                    <span class="badge-krono badge-krono--<?= $statusColor ?>">
                        <?= $statusLabel ?>
                    </span>
                </td>

                <!-- Dernière connexion -->
                <td style="color:var(--krono-text-3); font-size:.83rem;">
                    <?= $u['last_login_at']
                        ? date('d/m/Y H:i', strtotime($u['last_login_at']))
                        : '<span style="opacity:.5;">Jamais</span>' ?>
                </td>

                <!-- Créé le -->
                <td style="color:var(--krono-text-3); font-size:.83rem;">
                    <?= date('d/m/Y', strtotime($u['created_at'])) ?>
                </td>

                <!-- Actions -->
                <td>
                    <div class="table-actions">
                        <?php 
                        $isSuperAdminTarget = $u['role'] === 'super_admin';
                        $isCurrentUserSuperAdmin = \Krono\Core\Session::hasRole('super_admin');
                        $canEdit = !$isSuperAdminTarget || $isCurrentUserSuperAdmin;
                        ?>

                        <?php if ($canEdit): ?>
                            <a href="<?= url("/admin/users/edit/{$u['id']}") ?>"
                               class="btn-krono btn-krono--secondary btn-krono--sm"
                               title="Modifier">
                                <i class="bi bi-pencil-fill"></i>
                            </a>
                        <?php else: ?>
                            <button type="button" class="btn-krono btn-krono--secondary btn-krono--sm" title="Modification restreinte aux Super-Admin" disabled style="opacity: 0.5; cursor: not-allowed;">
                                <i class="bi bi-pencil-fill"></i>
                            </button>
                        <?php endif; ?>

                        <?php if ($u['id'] !== ($currentUser['id'] ?? 0)): ?>
                            <?php if ($canEdit && in_array($u['status'], ['actif', 'desactive'])): ?>
                                <form method="POST" action="<?= url("/admin/users/{$u['id']}/toggle") ?>"
                                      style="display:inline;">
                                    <?= csrf() ?>
                                    <button type="submit"
                                            class="btn-krono btn-krono--sm <?= $u['status'] === 'actif' ? 'btn-krono--warning' : 'btn-krono--success' ?>"
                                            title="<?= $u['status'] === 'actif' ? 'Désactiver' : 'Activer' ?>"
                                            data-confirm="<?= $u['status'] === 'actif' ? 'Désactiver ce compte ?' : 'Activer ce compte ?' ?>">
                                        <i class="bi <?= $u['status'] === 'actif' ? 'bi-person-dash-fill' : 'bi-person-check-fill' ?>"></i>
                                    </button>
                                </form>
                            <?php else: ?>
                                <button type="button" class="btn-krono btn-krono--sm <?= $u['status'] === 'actif' ? 'btn-krono--warning' : 'btn-krono--success' ?>" title="Action non disponible ou restreinte" disabled style="opacity: 0.5; cursor: not-allowed;">
                                    <i class="bi <?= $u['status'] === 'actif' ? 'bi-person-dash-fill' : 'bi-person-check-fill' ?>"></i>
                                </button>
                            <?php endif; ?>

                            <?php if ((int)$u['id'] === 1): ?>
                                <button type="button" class="btn-krono btn-krono--danger btn-krono--sm" title="Le compte fondateur ne peut pas être supprimé" disabled style="opacity: 0.5; cursor: not-allowed;">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            <?php elseif ($canEdit): ?>
                                <form method="POST" action="<?= url("/admin/users/{$u['id']}/delete") ?>"
                                      style="display:inline;">
                                    <?= csrf() ?>
                                    <button type="submit"
                                            class="btn-krono btn-krono--danger btn-krono--sm"
                                            title="Supprimer"
                                            data-confirm="Supprimer définitivement <?= e($u['prenom'] . ' ' . $u['nom']) ?> ? Cette action est irréversible.">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </form>
                            <?php else: ?>
                                <button type="button" class="btn-krono btn-krono--danger btn-krono--sm" title="Action restreinte aux Super-Admin" disabled style="opacity: 0.5; cursor: not-allowed;">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if ($result['totalPages'] > 1): ?>
<div style="padding-top:1.25rem; display:flex; justify-content:flex-end;">
    <div class="krono-pagination" style="padding:0;">
        <?php
        $qs = http_build_query(array_filter($filters));
            $base = url('/admin/users') . ($qs ? '?' . $qs . '&page=' : '?page=');
            $p    = $result['page'];
            $last = $result['totalPages'];
            $start = max(1, $p - 1);
            $end   = min($last, $p + 1);
            ?>
            <!-- Précédent -->
            <?php if ($p > 1): ?>
            <a href="<?= $base ?><?= $p - 1 ?>"><i class="bi bi-chevron-left"></i></a>
            <?php else: ?>
            <span class="disabled"><i class="bi bi-chevron-left"></i></span>
            <?php endif; ?>

            <!-- Première page et "..." -->
            <?php if ($start > 1): ?>
                <a href="<?= $base ?>1">1</a>
                <?php if ($start > 2): ?>
                <span class="page-jump-btn" data-base="<?= $base ?>" data-max="<?= $last ?>" title="Aller à une page..." style="cursor:pointer;">...</span>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Pages -->
            <?php for ($i = $start; $i <= $end; $i++): ?>
                <?php if ($i === $p): ?>
                <span class="active"><?= $i ?></span>
                <?php else: ?>
                <a href="<?= $base ?><?= $i ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <!-- Dernière page et "..." -->
            <?php if ($end < $last): ?>
                <?php if ($end < $last - 1): ?>
                <span class="page-jump-btn" data-base="<?= $base ?>" data-max="<?= $last ?>" title="Aller à une page..." style="cursor:pointer;">...</span>
                <?php endif; ?>
                <a href="<?= $base ?><?= $last ?>"><?= $last ?></a>
            <?php endif; ?>

            <!-- Suivant -->
            <?php if ($p < $last): ?>
            <a href="<?= $base ?><?= $p + 1 ?>"><i class="bi bi-chevron-right"></i></a>
            <?php else: ?>
            <span class="disabled"><i class="bi bi-chevron-right"></i></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Approbations -->
<?php if (\Krono\Core\Session::hasPermission('users.approuve')): ?>
<div class="krono-modal-backdrop" id="approvalsModal" style="display:none;">
    <div class="glass-card krono-modal-content" style="max-width: 600px; width: 90%; text-align: left;">
        
        <!-- Header compact -->
        <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--krono-border); padding-bottom: 1rem; margin-bottom: 1rem;">
            <div style="display: flex; align-items: center; gap: .75rem;">
                <div style="width: 42px; height: 42px; border-radius: 12px; background: var(--krono-info-bg); color: var(--krono-info); display: flex; align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0;">
                    <i class="bi bi-person-check-fill"></i>
                </div>
                <div>
                    <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: var(--krono-text);">Approbations en attente</h3>
                    <div style="font-size: .8rem; color: var(--krono-text-3); margin-top: .1rem;">
                        <?= count($pending) ?> compte<?= count($pending) > 1 ? 's' : '' ?> en attente de validation
                    </div>
                </div>
            </div>
            <button type="button" class="btn-krono btn-krono--ghost btn-krono--sm" onclick="closeApprovalsModal()" title="Fermer" style="padding: .4rem .6rem; border: none;">
                <i class="bi bi-x-lg" style="font-size: 1.2rem;"></i>
            </button>
        </div>

        <div style="max-height: 400px; overflow-y: auto; padding-right: .5rem;">
            <?php if (empty($pending)): ?>
                <div style="text-align:center; padding: 2rem; color: var(--krono-text-3);">
                    <i class="bi bi-check-circle" style="font-size:2rem; margin-bottom:.5rem; display:block;"></i>
                    Aucune approbation en attente
                </div>
            <?php else: ?>
                <div style="display:flex; flex-direction:column; gap:1rem;">
                    <?php foreach ($pending as $u): ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; padding: 1rem; border: 1px solid var(--krono-border); border-radius: var(--krono-radius); background: var(--krono-surface-3);">
                            <div style="display:flex; align-items:center; gap:.75rem;">
                                <div style="width:36px;height:36px;border-radius:50%;
                                            background: var(--krono-warning-bg);
                                            color:var(--krono-warning);display:flex;align-items:center;justify-content:center;
                                            font-size:.75rem;font-weight:700;flex-shrink:0;">
                                    <?= strtoupper(substr($u['prenom'],0,1) . substr($u['nom'],0,1)) ?>
                                </div>
                                <div>
                                    <div style="font-weight:600;color:var(--krono-text);">
                                        <?= e($u['prenom'] . ' ' . $u['nom']) ?>
                                    </div>
                                    <div style="font-size:.78rem;color:var(--krono-text-3);">
                                        <?= e($u['email']) ?>
                                    </div>
                                    <div style="font-size:.70rem;color:var(--krono-text-3); margin-top:.1rem;">
                                        Inscrit le <?= date('d/m/Y', strtotime($u['created_at'])) ?>
                                    </div>
                                </div>
                            </div>
                            <div style="display:flex; gap:.5rem;">
                                <form method="POST" action="<?= url("/admin/users/{$u['id']}/approve") ?>" style="margin:0;">
                                    <?= csrf() ?>
                                    <button type="submit" class="btn-krono btn-krono--success btn-krono--sm" title="Approuver le compte" data-confirm="Approuver et activer ce compte ?">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                </form>
                                <form method="POST" action="<?= url("/admin/users/{$u['id']}/reject") ?>" style="margin:0;">
                                    <?= csrf() ?>
                                    <button type="submit" class="btn-krono btn-krono--danger btn-krono--sm" title="Rejeter et supprimer" data-confirm="Rejeter définitivement cette inscription ? Le compte sera supprimé.">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="modal-buttons" style="margin-top: 1.5rem; justify-content: flex-end;">
            <button type="button" class="btn-krono btn-krono--secondary" onclick="closeApprovalsModal()">Fermer</button>
        </div>
    </div>
</div>

<script>
function openApprovalsModal() {
    const modal = document.getElementById('approvalsModal');
    modal.style.display = 'flex';
    // L'animation fade in gérée par la classe "is-open"
    setTimeout(() => modal.classList.add('is-open'), 10);
}

function closeApprovalsModal() {
    const modal = document.getElementById('approvalsModal');
    modal.classList.remove('is-open');
    setTimeout(() => {
        modal.style.display = 'none';
    }, 300);
}

document.getElementById('approvalsModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeApprovalsModal();
    }
});
</script>
<?php endif; ?>