<?php /* 500.php */ ?>
<div style="display: flex; justify-content: center; align-items: center; min-height: 60vh;">
    <div style="text-align: center; padding: 4rem 3rem; max-width: 560px; width: 100%; background: rgba(255,255,255,0.85); border-radius: 16px; box-shadow: 0 8px 32px rgba(0,0,0,0.12);">
        <div style="font-size: 6rem; font-weight: 900; color: #dc2626; line-height: 1; margin-bottom: 1rem;">
            500
        </div>
        <h1 style="font-size: 1.5rem; font-weight: 700; color: #1a1f36; margin-bottom: 0.5rem; margin-top: 0;">
            Erreur serveur
        </h1>
        <p style="color: #4a5176; margin-bottom: <?= !empty($message) ? '1rem' : '2rem' ?>; font-size: 1rem; line-height: 1.5;">
            Une erreur interne est survenue. Veuillez réessayer plus tard ou contacter l'administrateur si le problème persiste.
        </p>
        <?php if (!empty($message)): ?>
        <pre style="text-align: left; background: #1a1f36; color: #f87171; padding: 1rem 1.25rem; border-radius: 8px; font-size: .82rem; line-height: 1.6; overflow-x: auto; margin-bottom: 2rem; white-space: pre-wrap; word-break: break-all;"><?= e($message) ?></pre>
        <?php endif; ?>
        <a href="<?= url('/login') ?>" style="display: inline-block; padding: .75rem 1.5rem; background: #3b5fc0; color: white; border-radius: 8px; text-decoration: none; font-weight: 600;">
            ← Retour à la connexion
        </a>
    </div>
</div>
