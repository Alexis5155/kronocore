<?php /* Vue : nouveau mot de passe via token */ ?>

<div class="auth-wrap" id="authWrap">
    <div class="auth-card" id="authCard">
        <div class="auth-panels-wrap">
            <div class="auth-panel active" style="position:relative; opacity:1; transform:none; pointer-events:auto;">

                <div style="text-align:center; margin-bottom:1.75rem;">
                    <div class="auth-logo" style="margin:0 auto .9rem;">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                    <div class="auth-title">Nouveau mot de passe</div>
                    <div class="auth-subtitle" style="margin-top:.3rem;">
                        Choisissez un mot de passe sécurisé
                    </div>
                </div>

                <?php if (!empty($resetError)): ?>
                <div style="background:var(--krono-danger-bg); border:1px solid var(--krono-danger-border);
                            color:var(--krono-danger); border-radius:var(--krono-radius); padding:.75rem 1rem;
                            font-size:.85rem; font-weight:600; margin-bottom:1rem; display:flex; align-items:center; gap:.5rem;">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <?= e($resetError) ?>
                </div>
                <?php endif; ?>

                <form method="POST" action="<?= url('/reset-password/' . e($token)) ?>">
                    <?= csrf() ?>

                    <div style="margin-bottom:.9rem;">
                        <label class="auth-label" for="rp-password">Nouveau mot de passe</label>
                        <div class="auth-field">
                            <input type="password" name="password" id="rp-password" class="auth-input"
                                   placeholder="8 caractères minimum" required minlength="8" autofocus>
                            <i class="bi bi-lock auth-field-icon"></i>
                        </div>
                        <div class="field-error" id="err-rp-password"></div>
                    </div>

                    <div style="margin-bottom:1.5rem;">
                        <label class="auth-label" for="rp-password2">Confirmer le mot de passe</label>
                        <div class="auth-field">
                            <input type="password" name="password2" id="rp-password2" class="auth-input"
                                   placeholder="Confirmer" required>
                            <i class="bi bi-lock-fill auth-field-icon"></i>
                        </div>
                        <div class="field-error" id="err-rp-password2"></div>
                    </div>

                    <button type="submit" class="auth-btn">
                        <i class="bi bi-check-lg" style="margin-right:.5rem;"></i>Enregistrer le mot de passe
                    </button>
                </form>

                <div style="text-align:center; margin-top:.9rem;">
                    <a href="<?= url('/login') ?>" class="auth-link">
                        Retour à la connexion
                    </a>
                </div>

            </div>
        </div>
    </div>

    <div class="auth-footer">
        <div style="margin-bottom:.35rem;">&copy; <?= date('Y') ?> — <?= e($appConfig['name'] ?? 'Krono') ?></div>
    </div>
</div>

<script>
window.INITIAL_PANEL  = 0;
window.ALLOW_REGISTER = false;
window.ALLOW_RESET    = false;
window.KRONO_AUTH     = {};

// Validation basique sur cette page autonome
document.querySelector('form')?.addEventListener('submit', function(e) {
    const p1  = document.getElementById('rp-password');
    const p2  = document.getElementById('rp-password2');
    const ep1 = document.getElementById('err-rp-password');
    const ep2 = document.getElementById('err-rp-password2');
    let err = false;

    if (p1.value.length < 8) {
        p1.classList.add('input-error');
        if (ep1) { ep1.innerHTML = '<i class="bi bi-exclamation-circle-fill" style="font-size:.65rem;"></i> 8 caractères minimum'; ep1.classList.add('show'); }
        err = true;
    }
    if (p1.value !== p2.value) {
        p2.classList.add('input-error');
        if (ep2) { ep2.innerHTML = '<i class="bi bi-exclamation-circle-fill" style="font-size:.65rem;"></i> Les mots de passe ne correspondent pas'; ep2.classList.add('show'); }
        err = true;
    }
    if (err) e.preventDefault();
});
</script>