<?php /* 503.php - Mode Maintenance */ ?>
<div style="display: flex; justify-content: center; align-items: center; min-height: 60vh;">
    <div class="glass-card" style="text-align: center; padding: 4rem 3rem; max-width: 500px; width: 100%; border-color: rgba(245, 158, 11, 0.35); background: rgba(245, 158, 11, 0.02);">
        <div style="margin-bottom: 2rem;">
            <div class="maintenance-icon-wrap" style="width: 80px; height: 80px; margin: 0 auto; background: rgba(245, 158, 11, 0.15); color: #d97706; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; animation: pulse 2s infinite;">
                <i class="bi bi-gear-wide-connected"></i>
            </div>
        </div>
        
        <h1 style="font-size: 1.6rem; font-weight: 800; color: var(--krono-text); margin-bottom: 0.75rem; margin-top: 0; letter-spacing: -0.5px;">
            Plateforme en maintenance
        </h1>
        
        <p style="color: var(--krono-text-2); margin-bottom: 2.25rem; font-size: 0.95rem; line-height: 1.6;">
            <?= e($message ?? 'Cette application est actuellement en maintenance planifiée pour des opérations techniques. Merci pour votre compréhension.') ?>
        </p>

        <?php if (\Krono\Core\Session::isLoggedIn()): ?>
            <div style="display: flex; gap: 0.75rem; justify-content: center;">
                <a href="#" class="btn-krono btn-krono--secondary" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="bi bi-box-arrow-right"></i> Se déconnecter
                </a>
            </div>
            <form id="logout-form" action="<?= url('/logout') ?>" method="POST" style="display: none;">
                <?= csrf() ?>
            </form>
        <?php else: ?>
            <a href="<?= url('/login') ?>" class="btn-krono btn-krono--primary">
                <i class="bi bi-box-arrow-in-right"></i> Se connecter
            </a>
        <?php endif; ?>
    </div>
</div>

<style>
@keyframes pulse {
    0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.4); }
    70% { transform: scale(1.05); box-shadow: 0 0 0 15px rgba(245, 158, 11, 0); }
    100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
}
.maintenance-icon-wrap i {
    animation: spin-gear 12s linear infinite;
    display: inline-block;
}
@keyframes spin-gear {
    100% { transform: rotate(360deg); }
}
</style>
