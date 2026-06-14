<?php
/**
 * Formulaire création / modification de Rôle
 * Variables : $role, $groupedPerms, $rolePerms, $formAction, $errors
 */
$isEdit       = !empty($role);
$isSystem     = $isEdit && (int)$role['is_system'] === 1;
$isSuperAdmin = $isEdit && ($role['name'] ?? '') === 'super_admin';
$errors       = $errors ?? [];
?>

<div class="page-header">
    <div>
        <h1 class="page-header__title">
            <i class="bi bi-shield-lock-fill" style="color:var(--krono-text-3); margin-right:.5rem;"></i>
            <?= $isEdit ? e($role['display_name']) : 'Nouveau rôle' ?>
            <?php if ($isSystem): ?>
                <span class="badge-krono badge-krono--warning badge-no-dot" style="font-size:.65rem; margin-left:.5rem; vertical-align:middle;">Système</span>
            <?php endif; ?>
        </h1>
        <p class="page-header__subtitle">
            <?= $isEdit
                ? e($role['description'] ?: 'Configurez les permissions attribuées à ce rôle.')
                : 'Définissez le nom du rôle et configurez ses permissions.' ?>
        </p>
    </div>
</div>

<!-- Erreurs -->
<?php if ($errors): ?>
<div class="krono-alert krono-alert--danger fade-in" style="margin-bottom:1.25rem;">
    <i class="bi bi-exclamation-circle-fill"></i>
    <div>
        <strong>Merci de corriger les erreurs suivantes :</strong>
        <ul style="margin:.4rem 0 0 1rem; padding:0;">
            <?php foreach ($errors as $err): ?>
            <li style="font-size:.85rem;"><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<!-- Onglets -->
<div class="krono-tabs">
    <button type="button" class="krono-tab-btn active" onclick="switchRoleTab('info', this)">
        <i class="bi bi-info-circle-fill"></i> Informations
    </button>
    <button type="button" class="krono-tab-btn" onclick="switchRoleTab('perms', this)">
        <i class="bi bi-shield-lock-fill"></i> Permissions
    </button>
</div>

<form method="POST" action="<?= e($formAction) ?>" id="form-role" data-unsaved>
    <?= csrf() ?>

    <!-- SECTION : Informations -->
    <section id="tab-info" class="role-section active">
    <div class="glass-card fade-in-up" style="padding:1.5rem; margin-bottom:1.5rem;">
        <div style="font-size:.95rem; font-weight:700; color:var(--krono-text); margin-bottom:1.25rem;
                    padding-bottom:.75rem; border-bottom:1px solid var(--krono-border);">
            <i class="bi bi-info-circle-fill" style="color:var(--krono-accent);margin-right:.5rem;"></i>
            Informations générales
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem; margin-bottom:1rem;">
            <div>
                <label class="krono-label" for="f-display-name">Nom à afficher <span style="color:var(--krono-danger);">*</span></label>
                <input type="text" id="f-display-name" name="display_name" class="krono-input"
                       value="<?= e($role['display_name'] ?? '') ?>"
                       placeholder="Ex: Éditeur, Gestionnaire..." required autofocus>
            </div>

            <div>
                <label class="krono-label" for="f-name">Identifiant technique <span style="color:var(--krono-danger);">*</span></label>
                <input type="text" id="f-name" name="name" class="krono-input"
                       value="<?= e($role['name'] ?? '') ?>"
                       <?= $isSystem ? 'readonly title="Lecture seule pour les rôles système"' : 'required' ?>
                       placeholder="ex: editor, manager">
                <div class="krono-input-help" style="font-size:.75rem; color:var(--krono-text-3); margin-top:.3rem;">
                    <?= $isSystem ? 'Lecture seule.' : 'Minuscules et underscores uniquement.' ?>
                </div>
            </div>
        </div>

        <div style="margin-bottom:0;">
            <label class="krono-label" for="f-description">Description</label>
            <textarea id="f-description" name="description" class="krono-input" rows="2"
                      placeholder="Décrivez brièvement ce rôle..."><?= e($role['description'] ?? '') ?></textarea>
        </div>
    </div>
    </section>

    <!-- SECTION : Permissions -->
    <section id="tab-perms" class="role-section">
    <div class="glass-card fade-in-up anim-delay-1" style="padding:1.5rem; margin-bottom:1.5rem;">
        <div style="display:flex; align-items:center; gap:.75rem; margin-bottom:1rem;">
            <div style="width:32px; height:32px; border-radius:6px; background:var(--krono-accent-light); display:flex; align-items:center; justify-content:center; color:var(--krono-accent);">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <div>
                <h3 style="margin:0; font-size:1.1rem; font-weight:700; color:var(--krono-text);">Permissions attribuées</h3>
                <span style="font-size:.75rem; color:var(--krono-text-3);">Cochez les permissions que ce rôle recevra automatiquement.</span>
            </div>
        </div>

        <?php if ($isSuperAdmin): ?>
            <div class="krono-alert krono-alert--info" style="margin-bottom:0;">
                <i class="bi bi-info-circle-fill"></i>
                Le rôle <strong>Super-Administrateur</strong> possède automatiquement toutes les permissions du système.
            </div>
        <?php else: ?>
            <div class="perms-grid">
                <?php foreach ($groupedPerms as $module => $perms): ?>
                    <div class="perm-module">
                        <div class="perm-module-title">
                            <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer; margin:0;">
                                <input type="checkbox" class="module-check" onchange="toggleModule(this, '<?= e($module) ?>')">
                                <strong><?= e($module) ?></strong>
                            </label>
                        </div>
                        <div class="perm-module-list" id="mod-<?= e($module) ?>">
                            <?php foreach ($perms as $p): ?>
                                <?php $checked = in_array($p['name'], $rolePerms, true); ?>
                                <label class="perm-item">
                                    <input type="checkbox" name="permissions[]" value="<?= e($p['name']) ?>" <?= $checked ? 'checked' : '' ?>>
                                    <span class="perm-label"><?= e($p['display_name']) ?></span>
                                    <span class="perm-name"><?= e($p['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    </section>

    <!-- Actions -->
    <div style="display:flex; gap:.75rem; flex-wrap:wrap;" class="fade-in-up anim-delay-2">
        <button type="submit" class="btn-krono btn-krono--primary"
                data-loading="<?= $isEdit ? 'Enregistrement…' : 'Création…' ?>">
            <i class="bi <?= $isEdit ? 'bi-check-lg' : 'bi-plus-lg' ?>"></i>
            <?= $isEdit ? 'Enregistrer les modifications' : 'Créer le rôle' ?>
        </button>
        <a href="<?= url('/admin/roles') ?>" class="btn-krono btn-krono--ghost">Annuler</a>
    </div>
</form>

<style>
.perms-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1rem; }
.perm-module { background: var(--krono-surface-2); border: 1px solid var(--krono-border); border-radius: var(--krono-radius); overflow: hidden; }
.perm-module-title { padding: 0.6rem 0.85rem; background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--krono-border); }
.perm-module-title strong { font-size: 0.85rem; color: var(--krono-text); }
.perm-module-list { padding: 0.4rem; display: flex; flex-direction: column; gap: 2px; }
.perm-item { display: flex; align-items: center; gap: 0.6rem; padding: 0.4rem 0.5rem; border-radius: var(--krono-radius-sm); cursor: pointer; transition: background 0.2s; margin: 0; }
.perm-item:hover { background: var(--krono-surface-3); }
.perm-item input { margin: 0; }
.perm-label { font-size: 0.8rem; color: var(--krono-text-2); font-weight: 500; flex: 1; line-height: 1.2; }
.perm-name { font-size: 0.6rem; color: var(--krono-text-3); font-family: monospace; background: rgba(0,0,0,0.05); padding: 0.15rem 0.3rem; border-radius: 4px; text-align: right; }

.role-section { display: none; }
.role-section.active { display: block; animation: fadeIn 0.3s; }
@keyframes fadeIn { from { opacity:0; transform:translateY(5px); } to { opacity:1; transform:translateY(0); } }

@media (max-width: 768px) {
    .glass-card [style*="grid-template-columns:1fr 1fr"] { grid-template-columns: 1fr !important; }
}
</style>

<script>
function switchRoleTab(id, btn) {
    document.querySelectorAll('.role-section').forEach(s => s.classList.remove('active'));
    document.getElementById('tab-' + id).classList.add('active');
    document.querySelectorAll('.krono-tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}

function toggleModule(masterCheckbox, moduleName) {
    const list = document.getElementById('mod-' + moduleName);
    if (!list) return;
    const checkboxes = list.querySelectorAll('input[type="checkbox"]');
    checkboxes.forEach(cb => cb.checked = masterCheckbox.checked);
}

document.addEventListener('DOMContentLoaded', () => {
    // Master checkbox par module
    document.querySelectorAll('.perm-module').forEach(module => {
        const master = module.querySelector('.module-check');
        const children = module.querySelectorAll('.perm-module-list input[type="checkbox"]');
        if (master && children.length > 0) {
            const updateMaster = () => {
                const allChecked = Array.from(children).every(c => c.checked);
                const someChecked = Array.from(children).some(c => c.checked);
                master.checked = allChecked;
                master.indeterminate = someChecked && !allChecked;
            };
            children.forEach(c => c.addEventListener('change', updateMaster));
            updateMaster();
        }
    });

    // Auto-remplissage identifiant technique
    const displayNameInput = document.getElementById('f-display-name');
    const nameInput = document.getElementById('f-name');

    if (displayNameInput && nameInput) {
        let isManuallyEdited = nameInput.value.trim() !== '';

        nameInput.addEventListener('input', () => {
            isManuallyEdited = nameInput.value.trim() !== '';
        });

        displayNameInput.addEventListener('input', (e) => {
            if (!nameInput.readOnly && (!isManuallyEdited || nameInput.value.trim() === '')) {
                let slug = e.target.value.toLowerCase().trim();
                slug = slug.normalize("NFD").replace(/[̀-ͯ]/g, "");
                slug = slug.replace(/[^a-z0-9\s-]/g, '');
                slug = slug.replace(/[\s-]+/g, '_');
                nameInput.value = slug;
            }
        });
    }
});
</script>
