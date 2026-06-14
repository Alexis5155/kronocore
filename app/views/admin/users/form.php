<?php
/**
 * Admin — Formulaire création / édition utilisateur
 * Variables : $user (null = création), $formAction, $errors, $old, $roles
 */
$isEdit = $user !== null;
$old    = $old  ?? [];
$errors = $errors ?? [];
?>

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

<form method="POST" action="<?= e($formAction) ?>" data-unsaved>
    <?= csrf() ?>

    <div class="user-form-grid" style="display:grid; gap:1.5rem; align-items:start;">

        <!-- Colonne gauche — Informations -->
        <div class="glass-card fade-in-up">
            <div style="font-size:.95rem; font-weight:700; color:var(--krono-text); margin-bottom:1.25rem;
                        padding-bottom:.75rem; border-bottom:1px solid var(--krono-border);">
                <i class="bi bi-person-fill" style="color:var(--krono-accent);margin-right:.5rem;"></i>
                Informations personnelles
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:.9rem;">
                <div class="form-group">
                    <label class="krono-label" for="f-prenom">Prénom *</label>
                    <input type="text" id="f-prenom" name="prenom" class="krono-input"
                           value="<?= e($old['prenom'] ?? $user['prenom'] ?? '') ?>"
                           placeholder="Jean" required autofocus>
                </div>
                <div class="form-group">
                    <label class="krono-label" for="f-nom">Nom *</label>
                    <input type="text" id="f-nom" name="nom" class="krono-input"
                           value="<?= e($old['nom'] ?? $user['nom'] ?? '') ?>"
                           placeholder="Dupont" required>
                </div>
            </div>

            <div class="form-group">
                <label class="krono-label" for="f-email">Adresse e-mail *</label>
                <input type="email" id="f-email" name="email" class="krono-input"
                       value="<?= e($old['email'] ?? $user['email'] ?? '') ?>"
                       placeholder="jean.dupont@collectivite.fr" required>
            </div>

            <?php if (!empty($services)): ?>
            <div class="form-group">
                <label class="krono-label" for="f-service">Service / Département</label>
                <select id="f-service" name="service_id" class="krono-input">
                    <option value="">-- Aucun --</option>
                    <?php 
                    $selectedServiceId = (int)($old['service_id'] ?? $user['service_id'] ?? 0);
                    foreach ($services as $s): 
                    ?>
                        <option value="<?= $s['id'] ?>" <?= $selectedServiceId === (int)$s['id'] ? 'selected' : '' ?>>
                            <?= e($s['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="form-group" style="margin-bottom:0;">
                <label class="krono-label" for="f-password">
                    <?= $isEdit ? 'Nouveau mot de passe' : 'Mot de passe *' ?>
                </label>
                <input type="password" id="f-password" name="password" class="krono-input"
                       placeholder="<?= $isEdit ? 'Laisser vide pour ne pas modifier' : '8 caractères minimum' ?>"
                       <?= !$isEdit ? 'required minlength="8"' : 'minlength="8"' ?>>
                <?php if ($isEdit): ?>
                <div class="krono-input-help">Laissez vide pour conserver le mot de passe actuel.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Colonne droite — Rôle & statut -->
        <div style="display:flex; flex-direction:column; gap:1.5rem;">

            <!-- Rôle -->
            <div class="glass-card fade-in-up anim-delay-1">
                <div style="font-size:.95rem; font-weight:700; color:var(--krono-text); margin-bottom:1.1rem;
                            padding-bottom:.75rem; border-bottom:1px solid var(--krono-border);">
                    <i class="bi bi-shield-fill" style="color:var(--krono-accent);margin-right:.5rem;"></i>
                    Rôle & Permissions
                </div>

                <?php
                $selectedRoleId = (int) ($old['role_id'] ?? $user['role_id'] ?? 3);
                $isFounder = $isEdit && (int)$user['id'] === 1;
                foreach ($roles as $r):
                ?>
                <label style="display:flex; align-items:center; gap:.85rem; padding:.7rem .85rem;
                              border-radius:var(--krono-radius); border:1.5px solid var(--krono-border);
                              <?= $isFounder ? 'opacity:0.6; cursor:not-allowed;' : 'cursor:pointer;' ?> margin-bottom:.6rem; transition:all var(--krono-transition);
                              <?= $selectedRoleId === (int)$r['id'] ? 'border-color:var(--krono-accent);background:var(--krono-accent-light);' : '' ?>"
                      <?= !$isFounder ? 'onclick="highlightRole(this)"' : '' ?>>
                    <input type="radio" name="role_id" value="<?= (int)$r['id'] ?>"
                           <?= $selectedRoleId === (int)$r['id'] ? 'checked' : '' ?>
                           <?= $isFounder ? 'disabled' : '' ?>
                           style="accent-color:var(--krono-accent); width:16px; height:16px; flex-shrink:0;">
                    <div>
                        <div style="font-weight:600; font-size:.88rem; color:var(--krono-text);">
                            <?= e($r['display_name']) ?>
                            <?php if ((int)$r['is_system'] === 1): ?>
                                <span style="font-size: 0.65rem; color: var(--krono-warning); margin-left: 0.25rem;">(Système)</span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size:.75rem; color:var(--krono-text-3); margin-top:.1rem;">
                            <?= e($r['description'] ?: 'Aucune description') ?>
                        </div>
                    </div>
                </label>
                <?php endforeach; ?>
                <?php if ($isFounder): ?>
                    <!-- Hidden field to send the role_id anyway -->
                    <input type="hidden" name="role_id" value="<?= $selectedRoleId ?>">
                <?php endif; ?>
            </div>

            <!-- Statut -->
            <div class="glass-card glass-card--sm fade-in-up anim-delay-2" <?= $isFounder ? 'style="opacity:0.6;"' : '' ?>>
                <div style="font-weight:600; color:var(--krono-text); font-size:.9rem; margin-bottom:.5rem;">Statut du compte</div>
                <?php $currentStatus = $old['status'] ?? $user['status'] ?? 'actif'; ?>
                <select name="status" class="krono-input" <?= $isFounder ? 'disabled' : '' ?>>
                    <option value="actif" <?= $currentStatus === 'actif' ? 'selected' : '' ?>>Actif (Connecté)</option>
                    <option value="desactive" <?= $currentStatus === 'desactive' ? 'selected' : '' ?>>Désactivé (Bloqué)</option>
                    <option value="attente_validation" <?= $currentStatus === 'attente_validation' ? 'selected' : '' ?>>Attente d'approbation admin</option>
                    <option value="verification_mail" <?= $currentStatus === 'verification_mail' ? 'selected' : '' ?>>Attente validation e-mail</option>
                </select>
                <?php if ($isFounder): ?>
                    <input type="hidden" name="status" value="actif">
                <?php endif; ?>
            </div>

            <!-- Actions -->
            <div style="display:flex; gap:.75rem; flex-wrap:wrap;">
                <button type="submit" class="btn-krono btn-krono--primary btn-krono--lg"
                        data-loading="<?= $isEdit ? 'Enregistrement…' : 'Création…' ?>">
                    <i class="bi <?= $isEdit ? 'bi-check-lg' : 'bi-person-plus-fill' ?>"></i>
                    <?= $isEdit ? 'Enregistrer les modifications' : 'Créer l\'utilisateur' ?>
                </button>
                <a href="<?= url('/admin/users') ?>" class="btn-krono btn-krono--ghost btn-krono--lg">
                    Annuler
                </a>
            </div>

        </div>
    </div>
</form>

<!-- CSS toggle switch + JS highlight radio -->
<style>
.user-form-grid { grid-template-columns: 1fr 1fr; }
@media (max-width: 992px) {
    .user-form-grid { grid-template-columns: 1fr; }
}

.krono-toggle { position:relative; display:inline-block; width:48px; height:26px; flex-shrink:0; }
.krono-toggle input { opacity:0; width:0; height:0; }
.krono-toggle__slider {
    position:absolute; inset:0; cursor:pointer;
    background:var(--krono-border-strong); border-radius:26px;
    transition:background .25s;
}
.krono-toggle__slider::before {
    content:''; position:absolute;
    height:20px; width:20px; left:3px; bottom:3px;
    background:white; border-radius:50%;
    transition:transform .25s;
    box-shadow:0 1px 4px rgba(0,0,0,.2);
}
.krono-toggle input:checked + .krono-toggle__slider { background:var(--krono-success); }
.krono-toggle input:checked + .krono-toggle__slider::before { transform:translateX(22px); }
</style>
<script>
function highlightRole(label) {
    document.querySelectorAll('[name="role_id"]').forEach(r => {
        const lbl = r.closest('label');
        lbl.style.borderColor = '';
        lbl.style.background  = '';
    });
    label.style.borderColor = 'var(--krono-accent)';
    label.style.background  = 'var(--krono-accent-light)';
}
</script>