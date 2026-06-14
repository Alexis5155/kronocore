<?php
/**
 * Liste des rôles (Core)
 * Variables : $result (rows, total, page, totalPages), $filters
 */
$filters = $filters ?? [];
?>

<div class="page-header">
    <div>
        <div class="page-header__title">Rôles & Permissions</div>
        <div class="page-header__subtitle">
            <?= number_format($result['total']) ?> rôle<?= $result['total'] > 1 ? 's' : '' ?> · Gérez les accès et les droits des utilisateurs du système.
        </div>
    </div>
    <div class="page-header__actions">
        <a href="<?= url('/admin/roles/create') ?>" class="btn-krono btn-krono--primary">
            <i class="bi bi-plus-lg"></i> Nouveau Rôle
        </a>
    </div>
</div>

<div class="krono-table-wrap fade-in-up">
    <table class="krono-table">
        <thead>
            <tr>
                <th>Rôle</th>
                <th>Identifiant</th>
                <th>Description</th>
                <th style="text-align: center;">Utilisateurs</th>
                <th style="text-align: right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($result['rows'])): ?>
                <tr>
                    <td colspan="5">
                        <div class="krono-table-empty">
                            <i class="bi bi-shield-lock"></i>
                            Aucun rôle trouvé
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($result['rows'] as $r): ?>
                    <tr>
                        <td>
                            <div style="font-weight: 600; color: var(--krono-text); display: flex; align-items: center; gap: 0.5rem;">
                                <?= e($r['display_name']) ?>
                                <?php if ((int)$r['is_system'] === 1): ?>
                                    <span class="badge-krono badge-krono--warning badge-no-dot" style="font-size: 0.6rem; padding: 0.15rem 0.4rem;">Système</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td style="color: var(--krono-text-2); font-family: monospace; font-size: 0.85rem;">
                            <?= e($r['name']) ?>
                        </td>
                        <td style="color: var(--krono-text-3); font-size: 0.85rem;">
                            <?= e($r['description'] ?: '—') ?>
                        </td>
                        <td style="text-align: center;">
                            <span class="badge-krono badge-krono--neutral badge-no-dot">
                                <?= (int) $r['users_count'] ?>
                            </span>
                        </td>
                        <td style="text-align: right;">
                            <div class="table-actions">
                                <a href="<?= url("/admin/roles/edit/{$r['id']}") ?>" class="btn-krono btn-krono--secondary btn-krono--sm" title="Modifier le rôle">
                                    <i class="bi bi-pencil-fill"></i>
                                </a>

                                <?php if ((int)$r['is_system'] === 1): ?>
                                    <button type="button" class="btn-krono btn-krono--danger btn-krono--sm" title="Impossible de supprimer un rôle système" disabled style="opacity: 0.5; cursor: not-allowed;">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                <?php elseif ((int)$r['users_count'] === 0): ?>
                                    <form action="<?= url("/admin/roles/{$r['id']}/delete") ?>" method="POST" style="display:inline-block;">
                                        <?= csrf() ?>
                                        <button type="submit" class="btn-krono btn-krono--danger btn-krono--sm"
                                                title="Supprimer"
                                                data-confirm="Supprimer définitivement ce rôle ?">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" class="btn-krono btn-krono--danger btn-krono--sm" title="Impossible (utilisateurs attachés)" disabled style="opacity: 0.5; cursor: not-allowed;">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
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
<?php if (($result['totalPages'] ?? 1) > 1): ?>
<div style="padding-top:1.25rem;">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.5rem;">
        <div style="font-size:.78rem; color:var(--krono-text-3);">
            <?= number_format($result['total']) ?> rôle<?= $result['total'] > 1 ? 's' : '' ?>
        </div>
        <div class="krono-pagination" style="padding:0;">
            <?php
            $qs = http_build_query(array_filter($filters));
            $base = url('/admin/roles') . ($qs ? '?' . $qs . '&page=' : '?page=');
            $p    = $result['page'];
            $last = $result['totalPages'];
            $start = max(1, $p - 1);
            $end   = min($last, $p + 1);
            ?>
            <?php if ($p > 1): ?>
            <a href="<?= $base ?><?= $p - 1 ?>"><i class="bi bi-chevron-left"></i></a>
            <?php else: ?>
            <span class="disabled"><i class="bi bi-chevron-left"></i></span>
            <?php endif; ?>

            <?php if ($start > 1): ?>
                <a href="<?= $base ?>1">1</a>
                <?php if ($start > 2): ?>
                <span class="page-jump-btn" data-base="<?= $base ?>" data-max="<?= $last ?>" title="Aller à une page..." style="cursor:pointer;">...</span>
                <?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $start; $i <= $end; $i++): ?>
                <?php if ($i === $p): ?>
                <span class="active"><?= $i ?></span>
                <?php else: ?>
                <a href="<?= $base ?><?= $i ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($end < $last): ?>
                <?php if ($end < $last - 1): ?>
                <span class="page-jump-btn" data-base="<?= $base ?>" data-max="<?= $last ?>" title="Aller à une page..." style="cursor:pointer;">...</span>
                <?php endif; ?>
                <a href="<?= $base ?><?= $last ?>"><?= $last ?></a>
            <?php endif; ?>

            <?php if ($p < $last): ?>
            <a href="<?= $base ?><?= $p + 1 ?>"><i class="bi bi-chevron-right"></i></a>
            <?php else: ?>
            <span class="disabled"><i class="bi bi-chevron-right"></i></span>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
