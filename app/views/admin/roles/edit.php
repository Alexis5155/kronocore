<?php
/**
 * Édition d'un rôle (Core) — design unifié avec /admin/groups (Connect)
 * Variables : $role, $groupedPerms, $rolePerms, $assignedUsers, $availableUsers
 */
$isSystem      = (int)($role['is_system'] ?? 0) === 1;
$isSuperAdmin  = $isSystem && $role['name'] === 'super_admin';
?>

<div class="page-header">
    <div>
        <div class="page-header__title">
            <i class="bi bi-shield-lock" style="color:var(--krono-text-3); margin-right:.5rem;"></i><?= e($role['display_name']) ?>
            <?php if ($isSystem): ?>
                <span class="badge-krono badge-krono--warning badge-no-dot" style="font-size:.65rem; margin-left:.5rem; vertical-align:middle;">Système</span>
            <?php endif; ?>
        </div>
        <div class="page-header__subtitle"><?= e($role['description']) ?: 'Aucune description' ?></div>
    </div>
</div>

<form method="POST" action="<?= url("/admin/roles/edit/{$role['id']}") ?>" id="form-role-edit" data-unsaved>
    <?= csrf() ?>

    <!-- ── Onglets : Infos / Utilisateurs / Permissions ── -->
    <div class="krono-tabs">
        <button type="button" class="krono-tab-btn active" onclick="switchRoleTab('info', this)">
            <i class="bi bi-info-circle"></i> Informations
        </button>
        <button type="button" class="krono-tab-btn" onclick="switchRoleTab('users', this)">
            <i class="bi bi-people"></i> Utilisateurs (<?= count($assignedUsers) ?>)
        </button>
        <button type="button" class="krono-tab-btn" onclick="switchRoleTab('perms', this)">
            <i class="bi bi-shield-lock"></i> Permissions
        </button>
    </div>

    <!-- SECTION : INFORMATIONS -->
    <section id="tab-info" class="role-section active">
        <div class="glass-card fade-in-up" style="margin-bottom:1.5rem;">
            <div style="font-size:.95rem; font-weight:700; color:var(--krono-text); margin-bottom:1.25rem;
                        padding-bottom:.75rem; border-bottom:1px solid var(--krono-border);">
                <i class="bi bi-info-circle-fill" style="color:var(--krono-accent); margin-right:.5rem;"></i>
                Informations générales
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                <div class="form-group" style="margin-bottom:0;">
                    <label class="krono-label" for="f-display-name">Nom à afficher <span class="text-danger">*</span></label>
                    <input type="text" id="f-display-name" name="display_name" class="krono-input"
                           value="<?= e($role['display_name']) ?>" required>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="krono-label" for="f-name">Identifiant technique</label>
                    <input type="text" id="f-name" name="name" class="krono-input"
                           value="<?= e($role['name']) ?>"
                           <?= $isSystem ? 'readonly title="Lecture seule pour un rôle système"' : '' ?>>
                </div>
                <div class="form-group" style="margin-bottom:0; grid-column: span 2;">
                    <label class="krono-label" for="f-description">Description</label>
                    <textarea id="f-description" name="description" class="krono-input" rows="2"
                              placeholder="Décrivez brièvement le rôle..."><?= e($role['description'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION : UTILISATEURS -->
    <section id="tab-users" class="role-section">
        <div class="glass-card" style="padding:1.5rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
                <h2 class="krono-section-title" style="margin:0;"><i class="bi bi-people"></i> Utilisateurs ayant ce rôle</h2>
                <button type="button" class="btn-krono btn-krono--primary btn-krono--sm" onclick="document.getElementById('modalAddUserToRole').classList.add('is-open')">
                    <i class="bi bi-person-plus"></i> Ajouter des membres
                </button>
            </div>

            <?php if (empty($assignedUsers)): ?>
                <div class="krono-table-empty">
                    <i class="bi bi-people"></i>
                    Aucun utilisateur n'a ce rôle pour le moment.
                </div>
            <?php else: ?>
                <div class="krono-table-wrap">
                    <table class="krono-table">
                        <thead>
                            <tr>
                                <th>Utilisateur</th>
                                <th>Email</th>
                                <th>Statut</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignedUsers as $u): ?>
                            <tr>
                                <td style="font-weight:600;"><?= e($u['prenom'] . ' ' . $u['nom']) ?></td>
                                <td style="font-size:.85rem; color:var(--krono-text-3);"><?= e($u['email']) ?></td>
                                <td>
                                    <?php $statusColor = match($u['status']) {
                                        'actif' => 'success',
                                        'desactive' => 'danger',
                                        'attente_validation' => 'warning',
                                        'verification_mail' => 'info',
                                        default => 'neutral'
                                    }; ?>
                                    <span class="badge-krono badge-krono--<?= $statusColor ?>"><?= e($u['status']) ?></span>
                                </td>
                                <td style="text-align:right;">
                                    <div class="table-actions">
                                        <!-- Note: removal of user remains a separate form or handled via JS -->
                                        <button type="button" class="btn-krono btn-krono--danger btn-krono--sm"
                                                title="Détacher du rôle (réassigné au rôle Utilisateur)"
                                                onclick="removeUserFromRole(<?= (int)$u['id'] ?>, '<?= e(addslashes($u['prenom'] . ' ' . $u['nom'])) ?>')">
                                            <i class="bi bi-person-dash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- SECTION : PERMISSIONS -->
    <section id="tab-perms" class="role-section">
        <?php if ($isSuperAdmin): ?>
            <div class="krono-alert krono-alert--info">
                <i class="bi bi-info-circle-fill"></i> Le rôle Super-Administrateur possède automatiquement toutes les permissions du système.
            </div>
        <?php else: ?>
            <p style="font-size:.85rem; color:var(--krono-text-3); margin-bottom:1rem;">
                Activez les permissions accordées par ce rôle. La sauvegarde est immédiate.
            </p>

            <div style="display:flex; flex-direction:column; gap:1.5rem;">
                <?php foreach ($groupedPerms as $module => $perms): ?>
                    <div class="glass-card" style="padding:1.5rem;">
                        <div style="display:flex; align-items:center; gap:.75rem; margin-bottom:1rem;">
                            <div style="width:32px; height:32px; border-radius:6px; background:var(--krono-accent-light); display:flex; align-items:center; justify-content:center; color:var(--krono-accent);">
                                <i class="bi bi-folder2"></i>
                            </div>
                            <div>
                                <h3 style="margin:0; font-size:1.1rem; font-weight:700; color:var(--krono-text);"><?= e($module) ?></h3>
                                <span style="font-family:monospace; font-size:.7rem; color:var(--krono-text-3);"><?= count($perms) ?> permission<?= count($perms) > 1 ? 's' : '' ?></span>
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(280px, 1fr)); gap:.75rem;">
                            <?php foreach ($perms as $p): ?>
                                <?php 
                                    $isChecked = in_array($p['name'], $rolePerms, true);
                                    $parentKey = $p['parent_key'] ?? null;
                                    $hasParent = !empty($parentKey);
                                    $parentIsChecked = $hasParent ? in_array($parentKey, $rolePerms, true) : true;
                                    $isDisabled = $hasParent && !$parentIsChecked;
                                ?>
                                <label class="perm-card <?= $isDisabled ? 'is-disabled' : '' ?>" 
                                       data-perm="<?= e($p['name']) ?>"
                                       data-parent="<?= e($parentKey ?: '') ?>"
                                       style="display:flex; align-items:flex-start; justify-content:space-between; gap:.75rem; padding:.75rem; background:var(--krono-surface-2); border:1px solid var(--krono-border); border-radius:var(--krono-radius); cursor:<?= $isDisabled ? 'not-allowed' : 'pointer' ?>; transition: opacity 0.2s;">
                                    <div style="display:flex; flex-direction:column;">
                                        <strong style="font-size:.85rem; color:var(--krono-text);"><?= e($p['display_name']) ?></strong>
                                        <span style="font-family:monospace; font-size:.7rem; color:var(--krono-text-3);"><?= e($p['name']) ?></span>
                                        <?php if (!empty($p['description'])): ?>
                                            <span style="font-size:.75rem; color:var(--krono-text-2); margin-top:.2rem;"><?= e($p['description']) ?></span>
                                        <?php endif; ?>
                                        <?php if ($hasParent): ?>
                                            <span style="font-size:.7rem; color:var(--krono-accent); font-weight:600; margin-top:.4rem;">
                                                <i class="bi bi-link-45deg"></i> Requis : <?= e($parentKey) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="krono-switch" style="margin:0; flex-shrink:0;">
                                        <input type="checkbox" 
                                               id="perm-<?= e($p['name']) ?>"
                                               name="permissions[]"
                                               value="<?= e($p['name']) ?>"
                                               onchange="handlePermChange(this, '<?= e($p['name']) ?>')" 
                                               <?= $isChecked ? 'checked' : '' ?>
                                               <?= $isDisabled ? 'disabled' : '' ?>>
                                        <span class="krono-slider"></span>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Actions statiques (Barre d'enregistrement en bas à droite) -->
    <div id="role-save-bar" class="krono-form-actions">
        <button type="submit" class="btn-krono btn-krono--primary">
            <i class="bi bi-check-circle"></i> Enregistrer les modifications
        </button>
    </div>
</form>

<!-- Formulaire caché pour le détachement d'utilisateur -->
<form id="form-remove-user" method="POST" action="<?= url("/admin/roles/{$role['id']}/users") ?>" style="display:none;">
    <?= csrf() ?>
    <input type="hidden" name="action" value="remove">
    <input type="hidden" name="user_id" id="remove-user-id">
</form>

<!-- Modale Attachement Utilisateur -->
<div class="krono-modal-backdrop" id="modalAddUserToRole">
    <div class="glass-card krono-modal-content" style="width:100%; max-width:500px; padding:1.5rem; text-align:left; overflow:visible;">
        <h3 style="margin-top:0; margin-bottom:1rem;">Ajouter des membres</h3>
        <form method="POST" action="<?= url("/admin/roles/{$role['id']}/users") ?>">
            <?= csrf() ?>
            <input type="hidden" name="action" value="add">

            <p style="font-size:0.85rem; color:var(--krono-text-3); margin-bottom:1rem;">
                Attention : Un utilisateur ne peut appartenir qu'à un seul rôle. S'il est déjà dans un autre rôle, il en sera retiré.
            </p>

            <div style="margin-bottom:1.5rem;">
                <label class="krono-label">Rechercher des utilisateurs</label>
                
                <div class="selected-users" id="selected-users-container" style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem; min-height: 2px;"></div>
                
                <div class="user-search-wrap" style="position: relative;">
                    <div style="position: relative;">
                        <i class="bi bi-search" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--krono-text-3);"></i>
                        <input type="text" id="user-search-input" class="krono-input" placeholder="Nom, prénom ou email..." autocomplete="off" style="padding-left: 2.5rem;">
                    </div>
                    <div class="user-search-results" id="user-search-results" style="position: absolute; top: 100%; left: 0; right: 0; background: var(--krono-surface); border: 1px solid var(--krono-border); border-radius: var(--krono-radius); max-height: 200px; overflow-y: auto; z-index: 100; box-shadow: 0 4px 12px rgba(0,0,0,0.1); display: none;"></div>
                </div>
                
                <div id="hidden-inputs-container"></div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:.5rem;">
                <button type="button" class="btn-krono btn-krono--ghost" onclick="document.getElementById('modalAddUserToRole').classList.remove('is-open')">Annuler</button>
                <button type="submit" class="btn-krono btn-krono--primary">Ajouter la sélection</button>
            </div>
        </form>
    </div>
</div>

<style>
.role-section { display: none; }
.role-section.active { display: block; animation: fadeIn 0.3s; }
@keyframes fadeIn { from { opacity:0; transform:translateY(5px); } to { opacity:1; transform:translateY(0); } }

/* Visibilité de la barre d'action */
#role-save-bar { display: flex; }

.perm-card.is-disabled { opacity: 0.5; filter: grayscale(1); }

/* Styles pour la recherche d'utilisateurs */
.user-search-item { padding: 0.75rem 1rem; cursor: pointer; border-bottom: 1px solid var(--krono-border-light); display: flex; flex-direction: column; }
.user-search-item:hover { background: var(--krono-surface-2); }
.user-search-item:last-child { border-bottom: none; }
.user-search-item .name { font-weight: 600; color: var(--krono-text); font-size: 0.9rem; }
.user-search-item .email { font-size: 0.8rem; color: var(--krono-text-3); }

.user-pill { 
    background: var(--krono-accent-light); color: var(--krono-accent); 
    padding: 0.35rem 0.75rem; border-radius: 50px; font-size: 0.85rem; 
    display: inline-flex; align-items: center; gap: 0.5rem; border: 1px solid var(--krono-accent);
}
.user-pill button { 
    background: none; border: none; color: inherit; cursor: pointer; 
    padding: 0; display: flex; align-items: center; opacity: 0.7; transition: opacity 0.2s; font-size: 1rem;
}
.user-pill button:hover { opacity: 1; }
</style>

<script>
function switchRoleTab(id, btn) {
    document.querySelectorAll('.role-section').forEach(s => s.classList.remove('active'));
    const targetSection = document.getElementById('tab-' + id);
    if (targetSection) targetSection.classList.add('active');
    
    document.querySelectorAll('.krono-tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}

// Initialisation
document.addEventListener('DOMContentLoaded', () => {
    // Téléporte la modale à la racine du body pour qu'elle soit au-dessus de tout (sidebar incluse)
    const modal = document.getElementById('modalAddUserToRole');
    if (modal) {
        document.body.appendChild(modal);
    }

    // Logique de recherche et de sélection d'utilisateurs
    const searchInput = document.getElementById('user-search-input');
    const resultsContainer = document.getElementById('user-search-results');
    const pillsContainer = document.getElementById('selected-users-container');
    const hiddenInputsContainer = document.getElementById('hidden-inputs-container');
    
    if (!searchInput) return;

    // IDs des membres déjà dans le groupe pour ne pas les proposer
    const existingMemberIds = <?= json_encode(array_column($assignedUsers, 'id')) ?>.map(id => parseInt(id, 10));
    let selectedUsers = [];
    let searchTimeout = null;

    searchInput.addEventListener('input', (e) => {
        clearTimeout(searchTimeout);
        const q = e.target.value.trim();
        
        if (q.length < 2) {
            resultsContainer.style.display = 'none';
            return;
        }

        searchTimeout = setTimeout(() => {
            fetch(`<?= url('/admin/users/search') ?>?q=${encodeURIComponent(q)}`)
                .then(res => res.json())
                .then(users => {
                    resultsContainer.innerHTML = '';
                    
                    // Filtrer ceux qui sont déjà membres de CE groupe ou déjà sélectionnés
                    const filteredUsers = users.filter(u => {
                        const uid = parseInt(u.id, 10);
                        return !existingMemberIds.includes(uid) && !selectedUsers.find(su => su.id === uid);
                    });

                    if (filteredUsers.length === 0) {
                        resultsContainer.innerHTML = '<div style="padding: 1rem; color: var(--krono-text-3); text-align: center; font-size: 0.9rem;">Aucun utilisateur correspondant trouvé.</div>';
                    } else {
                        filteredUsers.forEach(u => {
                            const div = document.createElement('div');
                            div.className = 'user-search-item';
                            div.innerHTML = `<span class="name">${u.prenom} ${u.nom}</span><span class="email">${u.email}</span>`;
                            div.addEventListener('click', () => addUser(u));
                            resultsContainer.appendChild(div);
                        });
                    }
                    resultsContainer.style.display = 'block';
                });
        }, 300);
    });

    // Cacher les résultats au clic à l'extérieur
    document.addEventListener('click', (e) => {
        if (!searchInput.contains(e.target) && !resultsContainer.contains(e.target)) {
            resultsContainer.style.display = 'none';
        }
    });

    function addUser(user) {
        const uid = parseInt(user.id, 10);
        if (selectedUsers.find(u => u.id === uid)) return;
        
        selectedUsers.push(user);
        searchInput.value = '';
        resultsContainer.style.display = 'none';
        renderPills();
    }

    function removeUser(uid) {
        selectedUsers = selectedUsers.filter(u => u.id !== uid);
        renderPills();
    }

    // Exposer removeUser globalement pour le onclick inline
    window.removeSelectedUser = removeUser;

    function renderPills() {
        pillsContainer.innerHTML = '';
        hiddenInputsContainer.innerHTML = '';
        
        selectedUsers.forEach(u => {
            const pill = document.createElement('div');
            pill.className = 'user-pill';
            pill.innerHTML = `
                ${u.prenom} ${u.nom} 
                <button type="button" onclick="removeSelectedUser(${u.id})"><i class="bi bi-x"></i></button>
            `;
            pillsContainer.appendChild(pill);

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'user_ids[]';
            hidden.value = u.id;
            hiddenInputsContainer.appendChild(hidden);
        });
    }
});

function removeUserFromRole(userId, userName) {
    Krono.confirm(`Détacher ${userName} de ce rôle ?`, {
        type: 'danger',
        confirmText: 'Détacher',
        callback: (ok) => {
            if (ok) {
                document.getElementById('remove-user-id').value = userId;
                document.getElementById('form-remove-user').submit();
            }
        }
    });
}

function handlePermChange(checkbox, permName) {
    const granted = checkbox.checked;

    // Gestion des dépendances (Cascading uniquement UI)
    if (!granted) {
        // Si on décoche, on désactive tous les enfants directs
        document.querySelectorAll(`.perm-card[data-parent="${permName}"]`).forEach(childCard => {
            const childInput = childCard.querySelector('input[type="checkbox"]');
            if (childInput.checked) {
                childInput.checked = false;
                // Appel récursif pour les enfants
                handlePermChange(childInput, childCard.dataset.perm);
            }
            childInput.disabled = true;
            childCard.classList.add('is-disabled');
            childCard.style.cursor = 'not-allowed';
        });
    } else {
        // Si on coche, on réactive les enfants directs
        document.querySelectorAll(`.perm-card[data-parent="${permName}"]`).forEach(childCard => {
            const childInput = childCard.querySelector('input[type="checkbox"]');
            childInput.disabled = false;
            childCard.classList.remove('is-disabled');
            childCard.style.cursor = 'pointer';
        });
    }
}
</script>
