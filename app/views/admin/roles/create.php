<?php
/**
 * Création d'un rôle (Core)
 * Variables : $groupedPerms, $formAction
 */
?>

<div class="page-header">
    <div>
        <div class="page-header__title">Nouveau Rôle</div>
        <div class="page-header__subtitle">Définissez les informations de base. Les utilisateurs et permissions pourront être gérés ensuite.</div>
    </div>
</div>

<form method="POST" action="<?= e($formAction) ?>" id="form-role" data-unsaved>
    <?= csrf() ?>

    <div class="glass-card fade-in-up" style="max-width:640px;">
        <div style="font-size:.95rem; font-weight:700; color:var(--krono-text); margin-bottom:1.25rem;
                    padding-bottom:.75rem; border-bottom:1px solid var(--krono-border);">
            <i class="bi bi-info-circle-fill" style="color:var(--krono-accent); margin-right:.5rem;"></i>
            Informations générales
        </div>

        <div class="form-group">
            <label class="krono-label" for="f-display-name">Nom à afficher <span class="text-danger">*</span></label>
            <input type="text" id="f-display-name" name="display_name" class="krono-input"
                   placeholder="Ex: Éditeur, Gestionnaire..." required autofocus>
        </div>

        <div class="form-group">
            <label class="krono-label" for="f-name">Identifiant technique <span class="text-danger">*</span></label>
            <input type="text" id="f-name" name="name" class="krono-input"
                   placeholder="ex: editor, manager" required>
            <div class="krono-input-help">Utilisé dans le code. Minuscules et underscores uniquement.</div>
        </div>

        <div class="form-group" style="margin-bottom:0;">
            <label class="krono-label" for="f-description">Description</label>
            <textarea id="f-description" name="description" class="krono-input" rows="3"
                      placeholder="Décrivez brièvement le rôle..."></textarea>
        </div>
    </div>

    <div style="display:flex; gap:.75rem; flex-wrap:wrap; margin-top:1.5rem;" class="fade-in-up anim-delay-2">
        <button type="submit" class="btn-krono btn-krono--primary btn-krono--lg" data-loading="Création…">
            <i class="bi bi-plus-lg"></i> Créer le rôle
        </button>
        <a href="<?= url('/admin/roles') ?>" class="btn-krono btn-krono--ghost btn-krono--lg">Annuler</a>
    </div>

    <div class="krono-alert krono-alert--info" style="margin-top:1.5rem; max-width:640px;">
        <i class="bi bi-info-circle"></i>
        Les permissions et les utilisateurs rattachés à ce rôle pourront être configurés après la création.
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const displayNameInput = document.getElementById('f-display-name');
    const nameInput = document.getElementById('f-name');
    if (!displayNameInput || !nameInput) return;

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
});
</script>
