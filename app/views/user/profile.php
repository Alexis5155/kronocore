<?php
/** @var array $user */
/** @var bool $allowEmailChange */
?>

<div class="page-header">
    <div>
        <h1 class="page-header__title">Mon Profil</h1>
        <p class="page-header__subtitle">Gérez vos informations personnelles et vos préférences d'affichage.</p>
    </div>
</div>

<form action="<?= url('/profile') ?>" method="POST" class="fade-in-up" data-unsaved id="profileForm">
    <?= \Krono\Core\Security::csrfField() ?>

    <div class="profile-layout">
        
        <!-- Colonne Gauche : Header + Infos + Apparence -->
        <div class="profile-column">
            
            <!-- Carte 1 : En-tête -->
            <div class="glass-card profile-header-card">
                <div class="profile-banner-mini">
                    <div class="profile-avatar-large">
                        <i class="bi bi-person-fill"></i>
                    </div>
                    <div class="profile-header-info">
                        <h2><?= e($user['prenom'] . ' ' . $user['nom']) ?></h2>
                        <div class="badge-krono badge-krono--primary">
                            <?= e($user['role_display'] ?? $user['role'] ?? 'Utilisateur') ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Carte 2 : Informations personnelles -->
            <div class="glass-card">
                <div class="krono-section-title" style="margin-bottom: 1rem;">
                    <i class="bi bi-person-bounding-box"></i> Informations personnelles
                </div>
                
                <div class="krono-grid-2">
                    <div class="form-group">
                        <label class="krono-label">Prénom</label>
                        <input type="text" class="krono-input" value="<?= e($user['prenom']) ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label class="krono-label">Nom</label>
                        <input type="text" class="krono-input" value="<?= e($user['nom']) ?>" disabled>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 1rem;">
                    <label class="krono-label">Adresse e-mail</label>
                    <?php if ($allowEmailChange): ?>
                        <input type="email" name="email" class="krono-input" value="<?= e($user['email']) ?>" required>
                    <?php else: ?>
                        <input type="email" class="krono-input" value="<?= e($user['email']) ?>" disabled>
                        <p class="krono-input-help"><i class="bi bi-info-circle"></i> La modification est verrouillée.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Colonne Droite : Sécurité + Actions -->
        <div class="profile-column">
            
            <!-- Carte 4 : Sécurité -->
            <div class="glass-card">
                <div class="krono-section-title" style="margin-bottom: 0.15rem;">
                    <i class="bi bi-shield-lock"></i> Sécurité
                </div>
                <p class="krono-text-muted" style="font-size: 0.85rem; margin-bottom: 0.85rem;">
                    Laissez vide pour conserver votre mot de passe actuel.
                </p>
                
                <div class="form-group">
                    <label class="krono-label">Nouveau mot de passe</label>
                    <input type="password" name="password" class="krono-input" placeholder="••••••••">
                </div>
                <div class="form-group">
                    <label class="krono-label">Confirmer le mot de passe</label>
                    <input type="password" name="confirm_password" class="krono-input" placeholder="••••••••">
                </div>
            </div>

            <!-- Carte 5 : Infos Système -->
            <div class="glass-card">
                <div class="krono-section-title" style="margin-bottom: 0.8rem;">
                    <i class="bi bi-info-circle"></i> Activité
                </div>
                <div class="info-item">
                    <span class="info-label">Dernière connexion</span>
                    <span class="info-value"><?= $user['last_login_at'] ? date('d/m/Y à H:i', strtotime($user['last_login_at'])) : 'Jamais' ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Membre depuis le</span>
                    <span class="info-value"><?= date('d/m/Y', strtotime($user['created_at'])) ?></span>
                </div>
            </div>

            <!-- Actions -->
            <div class="profile-actions-card">
                <button type="submit" class="btn-krono btn-krono--primary" style="width: 100%; justify-content: center; padding: 1rem;">
                    <i class="bi bi-check-lg" style="font-size: 1.2rem;"></i> Enregistrer les modifications
                </button>
            </div>
        </div>

    </div>
</form>

<style>
.profile-layout {
    display: grid;
    grid-template-columns: 1.2fr 0.8fr;
    gap: 1.5rem;
    align-items: start;
}

.profile-column {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

/* Header Card Spécifique */
.profile-header-card {
    padding: 0;
    overflow: hidden;
}
.profile-banner-mini {
    background: var(--krono-accent-gradient);
    padding: 2rem;
    display: flex;
    align-items: center;
    gap: 1.5rem;
    color: white;
    position: relative;
}
.profile-banner-mini::after {
    content: ''; position: absolute; inset: 0;
    background: url('data:image/svg+xml,<svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><g fill="white" fill-opacity="0.05" fill-rule="evenodd"><circle cx="3" cy="3" r="3"/><circle cx="13" cy="13" r="3"/></g></svg>');
    opacity: 0.2;
}

.profile-avatar-large {
    width: 70px; height: 70px;
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: var(--krono-radius-lg);
    display: flex; align-items: center; justify-content: center;
    font-size: 2rem; color: white;
    flex-shrink: 0; z-index: 1;
}

.profile-header-info { z-index: 1; }
.profile-header-info h2 { margin: 0 0 0.4rem; font-size: 1.3rem; font-weight: 800; }

/* Badge spécifique à la bannière */
.profile-header-info .badge-krono {
    background: rgba(255, 255, 255, 0.15);
    color: white;
    border: 1px solid rgba(255, 255, 255, 0.25);
    backdrop-filter: blur(4px);
}
.profile-header-info .badge-krono::before { background: white; }

/* Items d'info */
.info-item {
    display: flex;
    justify-content: space-between;
    padding: 0.75rem 0;
    border-bottom: 1px solid var(--krono-border);
}
.info-item:last-child { border-bottom: none; }
.info-label { font-size: 0.85rem; color: var(--krono-text-3); }
.info-value { font-size: 0.85rem; font-weight: 600; color: var(--krono-text-2); }

/* Thème spécifique */
.theme-selector { display: flex; gap: 0.75rem; }
.theme-radio { flex: 1; cursor: pointer; }
.theme-radio input { display: none; }
.theme-card {
    padding: 1rem;
    background: var(--krono-surface-2);
    border: 1.5px solid var(--krono-border-strong);
    border-radius: var(--krono-radius);
    display: flex; flex-direction: column; align-items: center; gap: 0.5rem;
    transition: all var(--krono-transition);
}
.theme-card i { font-size: 1.2rem; color: var(--krono-text-3); }
.theme-card span { font-size: 0.75rem; font-weight: 700; color: var(--krono-text-2); }

.theme-radio input:checked + .theme-card {
    background: var(--krono-accent-light);
    border-color: var(--krono-accent);
}
.theme-radio input:checked + .theme-card i,
.theme-radio input:checked + .theme-card span {
    color: var(--krono-accent);
}
.theme-card:hover { border-color: var(--krono-accent); transform: translateY(-2px); }

@media (max-width: 992px) {
    .profile-layout { grid-template-columns: 1fr; }
}

@media (max-width: 600px) {
    .theme-selector { flex-direction: column; }
}
</style>
