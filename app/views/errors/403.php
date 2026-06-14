<?php /* 403.php */ ?>
<div style="display: flex; justify-content: center; align-items: center; min-height: 60vh;">
    <div class="glass-card" style="text-align: center; padding: 4rem 3rem; max-width: 500px; width: 100%;">
        <div style="font-size: 6rem; font-weight: 900; color: var(--krono-accent); line-height: 1; margin-bottom: 1rem; text-shadow: 0 4px 12px var(--krono-accent-light);">
            403
        </div>
        <h1 style="font-size: 1.5rem; font-weight: 700; color: var(--krono-text); margin-bottom: 0.5rem; margin-top: 0;">
            Accès refusé
        </h1>
        <p style="color: var(--krono-text-2); margin-bottom: 2rem; font-size: 1rem; line-height: 1.5;">
            <?= e($message ?? 'Vous n\'avez pas les permissions nécessaires pour accéder à cette page.') ?>
        </p>
        <a href="<?= url('/dashboard') ?>" class="btn-krono btn-krono--primary">
            <i class="bi bi-house-fill"></i> Retour à l'accueil
        </a>
    </div>
</div>
