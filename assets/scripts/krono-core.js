/* ══════════════════════════════════════════════════════════════
   KronoCore — JS principal
   Sidebar mobile, flash auto-dismiss, CSRF auto-inject
══════════════════════════════════════════════════════════════ */

(function () {
    'use strict';

    // ── Sidebar mobile ────────────────────────────────────────

    const sidebar  = document.getElementById('sidebar');
    const overlay  = document.getElementById('sidebarOverlay');
    const hamburger = document.getElementById('hamburger');

    function openSidebar() {
        sidebar?.classList.add('open');
        overlay?.classList.add('visible');
        hamburger?.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    }
    function closeSidebar() {
        sidebar?.classList.remove('open');
        overlay?.classList.remove('visible');
        hamburger?.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    hamburger?.addEventListener('click', () => {
        sidebar?.classList.contains('open') ? closeSidebar() : openSidebar();
    });
    overlay?.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeSidebar();
    });

    // ── Flash messages auto-dismiss ───────────────────────────
    // Les alertes dans la topbar disparaissent après 4s

    document.querySelectorAll('.krono-topbar .krono-alert').forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            alert.style.opacity    = '0';
            alert.style.transform  = 'translateY(-8px)';
            setTimeout(() => alert.remove(), 400);
        }, 4000);
    });

    // ── CSRF auto-inject ──────────────────────────────────────
    // Ajoute automatiquement le token CSRF à tous les fetch() POST

    const originalFetch = window.fetch;
    window.fetch = function (url, options = {}) {
        if (options.method && options.method.toUpperCase() === 'POST') {
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) {
                options.headers = options.headers || {};
                options.headers['X-CSRF-Token'] = csrfMeta.content;
            }
        }
        return originalFetch(url, options);
    };

    // ── Système de Modal de Confirmation ─────────────────────
    
    window.Krono = window.Krono || {};

    /**
     * Affiche une modal d'alerte stylisée
     * @param {string} message 
     * @param {Object} options 
     */
    window.Krono.alert = function (message, options = {}) {
        const modal = document.getElementById('kronoConfirmModal');
        const titleEl = document.getElementById('kConfirmTitle');
        const textEl = document.getElementById('kConfirmText');
        const btnConfirm = document.getElementById('kConfirmBtn');
        const btnCancel = document.getElementById('kConfirmCancel');
        const iconBox = document.getElementById('kConfirmIconBox');
        const icon = document.getElementById('kConfirmIcon');

        if (!modal) return alert(message);

        titleEl.textContent = options.title || 'Information';
        textEl.innerHTML = message.replace(/\n/g, '<br>');
        btnCancel.style.display = 'none'; // Masquer annuler pour une alerte
        
        const type = options.type || 'info';
        iconBox.className = `modal-icon-box modal-icon-box--${type}`;
        icon.className = `bi bi-${type === 'danger' ? 'trash-fill' : (type === 'warning' ? 'exclamation-triangle-fill' : 'info-circle-fill')}`;
        
        btnConfirm.className = `btn-krono btn-krono--primary`;
        btnConfirm.textContent = options.confirmText || 'OK';

        return new Promise((resolve) => {
            const onConfirm = () => {
                modal.classList.remove('is-open');
                btnConfirm.removeEventListener('click', onConfirm);
                btnCancel.style.display = ''; // Restaurer pour les prochains appels
                resolve();
            };
            btnConfirm.addEventListener('click', onConfirm);
            modal.classList.add('is-open');
        });
    };

    /**
     * Affiche une modal de confirmation stylisée
     * @param {string} message - Le message à afficher
     * @param {Object} options - Options (title, type: 'warning'|'danger'|'info')
     * @returns {Promise<boolean>} - Résout true si confirmé, false si annulé
     */
    window.Krono.confirm = function (message, options = {}) {
        const modal = document.getElementById('kronoConfirmModal');
        const titleEl = document.getElementById('kConfirmTitle');
        const textEl = document.getElementById('kConfirmText');
        const btnConfirm = document.getElementById('kConfirmBtn');
        const btnCancel = document.getElementById('kConfirmCancel');
        const iconBox = document.getElementById('kConfirmIconBox');
        const icon = document.getElementById('kConfirmIcon');

        if (!modal) return Promise.resolve(window.confirm(message));

        // Configuration
        titleEl.textContent = options.title || 'Confirmation';
        textEl.innerHTML = message.replace(/\n/g, '<br>');
        btnCancel.style.display = ''; // Assurer que le bouton Annuler est visible
        
        const type = options.type || 'warning';
        iconBox.className = `modal-icon-box modal-icon-box--${type}`;
        icon.className = `bi bi-${type === 'danger' ? 'trash-fill' : (type === 'warning' ? 'exclamation-triangle-fill' : 'info-circle-fill')}`;
        
        btnConfirm.className = `btn-krono btn-krono--${type === 'danger' ? 'danger' : 'primary'}`;
        btnConfirm.textContent = options.confirmText || 'Confirmer';

        return new Promise((resolve) => {
            const onConfirm = () => {
                cleanup();
                resolve(true);
            };
            const onCancel = () => {
                cleanup();
                resolve(false);
            };
            const cleanup = () => {
                modal.classList.remove('is-open');
                btnConfirm.removeEventListener('click', onConfirm);
                btnCancel.removeEventListener('click', onCancel);
                modal.removeEventListener('click', onOutsideClick);
            };
            const onOutsideClick = (e) => { if (e.target === modal) onCancel(); };

            btnConfirm.addEventListener('click', onConfirm);
            btnCancel.addEventListener('click', onCancel);
            modal.addEventListener('click', onOutsideClick);
            
            modal.classList.add('is-open');
        });
    };

    // ── Confirmations data-confirm ────────────────────────────
    // Intercepte les clics sur les éléments ayant data-confirm pour utiliser la nouvelle modal

    document.addEventListener('click', async function (e) {
        const el = e.target.closest('[data-confirm]');
        if (!el) return;

        // Si l'attribut data-confirmed est présent, on laisse passer (déjà validé)
        if (el.dataset.confirmed === 'true') return;

        e.preventDefault();
        e.stopImmediatePropagation();

        const msg = el.dataset.confirm || 'Confirmer cette action ?';
        const type = el.classList.contains('btn-krono--danger') ? 'danger' : 'warning';
        
        const confirmed = await window.Krono.confirm(msg, { 
            title: el.title || 'Confirmation',
            type: type 
        });

        if (confirmed) {
            el.dataset.confirmed = 'true';
            el.click(); // Re-déclenche le clic
            delete el.dataset.confirmed; // Nettoyage immédiat pour les clics futurs
        }
    });

    // ── Thème (Clair / Sombre / Système) ─────────────────────

    const html = document.documentElement;

    function updateTheme() {
        const userTheme = html.getAttribute('data-user-theme') || 'system';
        if (userTheme === 'system') {
            const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            html.setAttribute('data-theme', systemTheme);
        } else {
            html.setAttribute('data-theme', userTheme);
        }
    }

    // Écoute les changements de thème système
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (html.getAttribute('data-user-theme') === 'system') {
            updateTheme();
        }
    });

    // Initialisation
    updateTheme();

    // Changement dynamique (aperçu live)
    document.addEventListener('change', (e) => {
        if (e.target.name === 'theme') {
            html.setAttribute('data-user-theme', e.target.value);
            updateTheme();
        }
    });

    // ── Détection de changements (Unsaved changes - API Krono.FormWatcher) ───────────

    window.Krono = window.Krono || {};
    
    window.Krono.FormWatcher = (function() {
        let watchedForms = new Map();
        let floatingBar = null;
        let isNavigatingAway = false;
        
        // Création dynamique de la barre dans le DOM
        function createFloatingBar() {
            if (floatingBar) return;
            
            floatingBar = document.createElement('div');
            floatingBar.className = 'krono-floating-bar';
            floatingBar.innerHTML = `
                <div class="krono-floating-bar__text">
                    <i class="bi bi-exclamation-triangle-fill krono-pulse-icon"></i>
                    <span>Modifications non enregistrées sur cette page.</span>
                </div>
                <button type="button" class="btn-krono btn-krono--primary" id="btnSaveFloating">
                    <i class="bi bi-save2-fill"></i> Enregistrer
                </button>
            `;
            document.body.appendChild(floatingBar);
            
            // Événement clic sur le bouton global
            floatingBar.querySelector('#btnSaveFloating').addEventListener('click', () => {
                const dirtyFormEl = document.querySelector('form.is-dirty');
                if (dirtyFormEl) {
                    const submitBtn = dirtyFormEl.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.click(); // This will trigger native validation and the global 'submit' event if valid
                    } else {
                        isNavigatingAway = true; // By-pass beforeunload as .submit() bypasses the 'submit' event
                        dirtyFormEl.submit();
                    }
                }
            });

            // Tracking d'intersection pour le footer
            const footer = document.querySelector('.krono-footer');
            if (footer && window.IntersectionObserver) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            floatingBar.style.bottom = (footer.offsetHeight + 20) + 'px';
                        } else {
                            floatingBar.style.bottom = '2rem';
                        }
                    });
                }, { threshold: 0 });
                observer.observe(footer);
            }
        }
        
        // Mise à jour de la visibilité de la barre globale
        function updateFloatingBarVisibility() {
            if (!floatingBar) createFloatingBar();
            const hasDirtyForms = document.querySelector('form.is-dirty') !== null;
            if (hasDirtyForms) {
                floatingBar.classList.add('visible');
            } else {
                floatingBar.classList.remove('visible');
            }
        }

        // Sérialisation parfaite avec URLSearchParams (supporte inputs multiples, fichiers basiques)
        function getFormState(form) {
            const formData = new FormData(form);
            formData.delete('active_tab'); // Ignore le changement d'onglet actif (état purement UI)
            return new URLSearchParams(formData).toString();
        }

        // Vérifie si un formulaire a changé par rapport à son état initial
        function checkDirty(form) {
            const data = watchedForms.get(form);
            if (!data) return;
            
            const currentState = getFormState(form);
            if (currentState !== data.initialState) {
                form.classList.add('is-dirty');
            } else {
                form.classList.remove('is-dirty');
            }
            updateFloatingBarVisibility();
        }

        // Interception navigation (click liens)
        document.addEventListener('click', async function(e) {
            // Ignorer si aucun formulaire n'est dirty
            if (!document.querySelector('form.is-dirty')) return;
            
            const a = e.target.closest('a');
            if (!a) return;
            
            const href = a.getAttribute('href');
            // Ignorer les ancres, js, liens externes _blank, download, etc.
            if (!href || href.startsWith('#') || href.startsWith('javascript:') || a.target === '_blank' || a.hasAttribute('download')) {
                return;
            }

            // Ignorer si c'est un clic pour se déconnecter (géré autrement ou on s'en fiche)
            if (href.includes('/logout')) return;

            e.preventDefault();
            e.stopImmediatePropagation();
            
            const msg = "Vous avez des modifications non enregistrées sur cette page.\n\nÊtes-vous sûr de vouloir quitter la page et perdre ces changements ?";
            
            const confirmed = await window.Krono.confirm(msg, { 
                title: 'Modifications non enregistrées',
                type: 'warning',
                confirmText: 'Quitter sans sauvegarder'
            });

            if (confirmed) {
                isNavigatingAway = true; // Pour by-passer le beforeunload
                window.location.href = a.href;
            }
        }, true); // Capture phase to intercept before normal link logic

        // Interception globale de TOUTES les soumissions de formulaire
        document.addEventListener('submit', () => {
            isNavigatingAway = true;
        }, true); // Capture phase pour garantir l'exécution

        // Interception F5 / Fermeture d'onglet
        window.addEventListener('beforeunload', (e) => {
            if (isNavigatingAway) return;
            if (document.querySelector('form.is-dirty')) {
                e.preventDefault();
                e.returnValue = ''; // Standard HTML5 for generic unsaved changes prompt
                return '';
            }
        });

        // API Publique
        return {
            /**
             * Attache la détection à un formulaire.
             * @param {HTMLFormElement} form Le formulaire HTML
             */
            watch: function(form) {
                if (!form || watchedForms.has(form)) return;
                
                // Mémoriser l'état initial
                watchedForms.set(form, {
                    initialState: getFormState(form),
                    timeoutId: null
                });

                // Debounce input event
                const onInput = () => {
                    const data = watchedForms.get(form);
                    clearTimeout(data.timeoutId);
                    data.timeoutId = setTimeout(() => checkDirty(form), 150);
                };
                
                form.addEventListener('input', onInput);
                form.addEventListener('change', () => checkDirty(form));
            },

            /**
             * Réinitialise l'état "propre" d'un formulaire à son état actuel.
             * Utile après une sauvegarde en AJAX.
             */
            reset: function(form) {
                if (!form || !watchedForms.has(form)) return;
                
                watchedForms.get(form).initialState = getFormState(form);
                checkDirty(form); // Fera disparaître le statut dirty et la barre
            },

            /**
             * Initie l'auto-détection sur tous les formulaires ciblés de la page
             */
            autoInit: function() {
                const forms = document.querySelectorAll('form[data-unsaved-detection], form[data-unsaved]');
                forms.forEach(f => this.watch(f));
            }
        };
    })();

    // Lancement de l'auto-init au chargement
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            window.Krono.FormWatcher.autoInit();
        });
    } else {
        window.Krono.FormWatcher.autoInit();
    }

    // ── Boutons loading data-loading ──────────────────────────
    // <button data-loading="Enregistrement..."> → désactivé au submit

    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function () {
            const btn = form.querySelector('button[type="submit"][data-loading]');
            if (!btn) return;
            const label = btn.dataset.loading;
            btn.disabled = true;
            btn.innerHTML = `<span class="krono-spinner krono-spinner--sm"></span> ${label}`;
        });
    });

    // ── Système de Notifications (Cloche & Polling) ───────────

    const notifBtn = document.getElementById('btnToggleNotifs');
    const notifOverlay = document.getElementById('notifOverlay');
    const notifBadge = document.getElementById('notifBadge');
    const notifCountText = document.getElementById('notifCountText');
    const notifList = document.getElementById('notifList');
    const btnMarkAllRead = document.getElementById('btnMarkAllRead');
    
    // Suivi des IDs pour détecter les nouvelles notifs (popup)
    let knownNotifIds = new Set();
    let isFirstLoad = true;

    // ── Système de Toasts (Simple - en bas à droite) ─────────────────
    let toastContainer = document.getElementById('kronoToastContainer');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'kronoToastContainer';
        document.body.appendChild(toastContainer);
    }

    window.kronoToast = function(options, type = 'info') {
        if (!toastContainer) return;

        const config = typeof options === 'string' ? { message: options, level: type } : options;
        const level  = config.level || config.type || 'info';
        
        const icons = {
            info: 'bi-info-circle-fill',
            success: 'bi-check-circle-fill',
            warning: 'bi-exclamation-triangle-fill',
            danger: 'bi-exclamation-octagon-fill',
            alert: 'bi-exclamation-octagon-fill'
        };

        const toast = document.createElement('div');
        toast.className = `krono-toast krono-toast--${level}`;
        toast.innerHTML = `
            <i class="bi ${icons[level] || 'bi-info-circle-fill'}"></i>
            <span class="krono-toast__message">${config.message}</span>
        `;

        toast.addEventListener('click', () => {
            hideToast(toast);
        });

        toastContainer.appendChild(toast);

        const duration = config.duration || 4000;
        if (duration > 0) {
            setTimeout(() => hideToast(toast), duration);
        }
    };

    function hideToast(toast) {
        if (!toast || toast.classList.contains('hiding')) return;
        toast.classList.add('hiding');
        setTimeout(() => toast.remove(), 400);
    }

    // ── Système d'Alertes de Notifications Riches (Top-Right) ──────────
    let notifAlertContainer = document.getElementById('kronoNotifAlertContainer');
    if (!notifAlertContainer) {
        notifAlertContainer = document.createElement('div');
        notifAlertContainer.id = 'kronoNotifAlertContainer';
        document.body.appendChild(notifAlertContainer);
    }

    window.showRichNotification = function(options) {
        if (!notifAlertContainer) return;

        const colors = {
            info: 'info', success: 'success', warning: 'warning', danger: 'danger', alert: 'danger'
        };
        const icons = {
            info: 'bi-info-circle-fill',
            success: 'bi-check-circle-fill',
            warning: 'bi-exclamation-triangle-fill',
            danger: 'bi-exclamation-octagon-fill',
            alert: 'bi-exclamation-octagon-fill'
        };

        const level = options.level || 'info';
        const colorVal = colors[level] || 'info';

        const alertEl = document.createElement('div');
        alertEl.className = 'krono-notif-alert';
        alertEl.style.setProperty('--notif-color', `var(--krono-${colorVal})`);
        alertEl.innerHTML = `
            <div style="display:flex; align-items:flex-start; gap:1rem; width:100%;">
                <div style="width:40px; height:40px; border-radius:12px; background:var(--krono-${colorVal}-bg); color:var(--krono-${colorVal}); display:flex; align-items:center; justify-content:center; font-size:1.25rem; flex-shrink:0; box-shadow:0 4px 10px rgba(0,0,0,0.05);">
                    <i class="bi ${icons[level] || 'bi-bell-fill'}"></i>
                </div>
                <div style="flex:1; min-width:0; display:flex; flex-direction:column; gap:0.25rem; padding-top:0.1rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <div style="font-size:0.75rem; font-weight:800; text-transform:uppercase; letter-spacing:0.6px; color:var(--krono-${colorVal});">
                            ${options.title || 'Notification'}
                        </div>
                        <span style="font-size:0.7rem; color:var(--krono-text-3); font-weight:500;">À l'instant</span>
                    </div>
                    <div style="font-size:0.9rem; font-weight:600; color:var(--krono-text); line-height:1.4;">
                        ${options.message}
                    </div>
                </div>
                <button type="button" style="background:none; border:none; color:var(--krono-text-3); cursor:pointer; padding:0; font-size:1.3rem; line-height:1; opacity:0.5; margin-left:0.5rem; transition:opacity 0.2s;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=0.5" onclick="event.stopPropagation(); this.closest('.krono-notif-alert').classList.add('hiding'); setTimeout(()=>this.closest('.krono-notif-alert').remove(), 400);">
                    <i class="bi bi-x"></i>
                </button>
            </div>
        `;

        if (options.link || options.onclick) {
            alertEl.addEventListener('click', (e) => {
                if (e.target.closest('button')) return;
                if (options.onclick) options.onclick();
                if (options.link) window.location.href = options.link;
                hideRichNotification(alertEl);
            });
        }

        notifAlertContainer.prepend(alertEl);

        const duration = options.duration || 6000;
        if (duration > 0) {
            setTimeout(() => hideRichNotification(alertEl), duration);
        }
    };

    function hideRichNotification(el) {
        if (!el || el.classList.contains('hiding')) return;
        el.classList.add('hiding');
        setTimeout(() => el.remove(), 400);
    }

    // Compatibilité avec l'ancien système de notifs
    function showToast(notif) {
        window.showRichNotification({
            title: 'Nouvelle notification',
            message: notif.message,
            level: notif.level,
            link: notif.link,
            id: notif.id
        });
    }

    if (notifBtn && notifOverlay) {

        const baseUrl   = window.KRONO_BASE_URL || '';
        const pollUrl   = baseUrl + '/api/notifications/poll';
        const readUrl   = baseUrl + '/api/notifications/poll/read';
        const centerUrl = baseUrl + '/notifications';

        const csrfMeta  = document.querySelector('meta[name="csrf-token"]');
        const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

        const TYPE_ICONS = {
            info:    'bi-info-circle-fill',
            success: 'bi-check-circle-fill',
            warning: 'bi-exclamation-triangle-fill',
            error:   'bi-exclamation-octagon-fill',
        };
        const TYPE_LEVELS = {
            info: 'info', success: 'success', warning: 'warning', error: 'danger',
        };

        function escapeHtml(s) {
            return String(s).replace(/[&<>"']/g, c => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
            }[c]));
        }
        function hexToRgb(hex) {
            let h = String(hex || '').replace('#', '');
            if (h.length === 3) h = h.split('').map(x => x + x).join('');
            if (h.length !== 6) return '59,95,192';
            const n = parseInt(h, 16);
            return [(n >> 16) & 255, (n >> 8) & 255, n & 255].join(',');
        }
        function formatRelative(iso) {
            if (!iso) return '';
            const d = new Date(iso.replace(' ', 'T'));
            if (isNaN(d.getTime())) return '';
            const diffSec = Math.max(0, Math.floor((Date.now() - d.getTime()) / 1000));
            if (diffSec < 60)  return 'à l\'instant';
            if (diffSec < 3600) return 'il y a ' + Math.floor(diffSec / 60) + ' min';
            if (diffSec < 86400) return 'il y a ' + Math.floor(diffSec / 3600) + ' h';
            return d.toLocaleDateString('fr-FR') + ' à ' + d.toLocaleTimeString('fr-FR').slice(0, 5);
        }

        function setBadge(count) {
            if (count > 0) {
                notifBadge.textContent  = count > 99 ? '99+' : String(count);
                notifBadge.style.display = '';
            } else {
                notifBadge.style.display = 'none';
            }
            if (notifCountText) {
                notifCountText.textContent = count + ' non lue' + (count > 1 ? 's' : '');
            }
        }

        function renderRow(n) {
            const type     = TYPE_ICONS[n.type] ? n.type : 'info';
            const icon     = TYPE_ICONS[type];
            const appColor = n.app_color || '#3b5fc0';
            const appIcon  = (n.app_icon || 'app-indicator').replace(/^bi-/, '');
            const rgb      = hexToRgb(appColor);
            const url      = n.url ? escapeHtml(n.url) : (centerUrl + '#n-' + n.id);
            const title    = escapeHtml(n.title || '');
            const message  = escapeHtml(n.message || '');
            const appLabel = escapeHtml(n.app_name || '');

            return ''
              + '<a class="krono-notif-item krono-notif-item--unread krono-notif-item--' + type + '" '
              + '   data-notif-id="' + n.id + '" '
              + '   href="' + url + '" '
              + '   style="--app-color:' + appColor + ';--app-color-rgb:' + rgb + ';">'
              + '  <span class="krono-notif-item__app"><i class="bi bi-' + escapeHtml(appIcon) + '"></i></span>'
              + '  <span class="krono-notif-item__body">'
              + '    <span class="krono-notif-item__title">'
              + '      <i class="bi ' + icon + ' krono-notif-item__type"></i>'
              + (title ? title : message.substring(0, 80))
              + '    </span>'
              + (title && message ? '    <span class="krono-notif-item__msg">' + message + '</span>' : '')
              + '    <span class="krono-notif-item__meta">'
              + '      <span class="krono-notif-item__app-label">' + appLabel + '</span>'
              + '      <span class="krono-notif-item__date">' + escapeHtml(formatRelative(n.created_at)) + '</span>'
              + '    </span>'
              + '  </span>'
              + '</a>';
        }

        function renderEmpty() {
            return '<div class="krono-notif-empty">'
                 + '  <i class="bi bi-bell-slash"></i>'
                 + '  <div>Aucune notification</div>'
                 + '</div>';
        }

        function postMarkRead(payload) {
            const body = new URLSearchParams();
            if (payload === 'all') {
                body.set('mark_all', '1');
            } else {
                body.set('id', String(payload));
            }
            return fetch(readUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': csrfToken,
                },
                body: body.toString(),
                keepalive: true,
            }).then(r => r.ok ? r.json() : null).catch(() => null);
        }

        // Exposée globalement — appelée notamment depuis la vue /notifications.
        window.refreshNotifications = function () {
            return fetch(pollUrl, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then(res => {
                    if (res.status === 401) return null; // session expirée
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.json();
                })
                .then(payload => {
                    if (!payload) return;
                    const items = Array.isArray(payload.notifications) ? payload.notifications : [];
                    const count = typeof payload.unread_count === 'number' ? payload.unread_count : items.length;

                    setBadge(count);

                    // Détection des nouvelles notifs depuis le dernier poll → toast.
                    const currentIds = new Set();
                    items.forEach(n => {
                        currentIds.add(String(n.id));
                        if (!isFirstLoad && !knownNotifIds.has(String(n.id))) {
                            const level = TYPE_LEVELS[n.type] || 'info';
                            window.showRichNotification({
                                title: n.app_name || 'Notification',
                                message: n.title
                                    ? (n.title + (n.message ? ' — ' + n.message : ''))
                                    : (n.message || ''),
                                level: level,
                                link: n.url || null,
                                duration: level === 'danger' ? 8000 : 6000,
                            });
                        }
                    });
                    knownNotifIds = currentIds;

                    notifList.innerHTML = items.length ? items.map(renderRow).join('') : renderEmpty();
                    isFirstLoad = false;
                })
                .catch(err => console.warn('[krono notif] poll error:', err));
        };

        // Polling 30s + pause si onglet caché.
        const POLL_MS = 30000;
        let pollTimer = setInterval(window.refreshNotifications, POLL_MS);
        window.refreshNotifications();

        document.addEventListener('visibilitychange', () => {
            if (document.hidden && pollTimer) {
                clearInterval(pollTimer); pollTimer = null;
            } else if (!document.hidden && !pollTimer) {
                window.refreshNotifications();
                pollTimer = setInterval(window.refreshNotifications, POLL_MS);
            }
        });

        // Toggle overlay
        notifBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            notifOverlay.classList.toggle('is-open');
            const userOverlay = document.getElementById('userOverlay');
            if (userOverlay) userOverlay.classList.remove('is-open');
        });
        
        const userBtn = document.getElementById('btnToggleUser');
        const userOverlay = document.getElementById('userOverlay');
        if (userBtn && userOverlay) {
            userBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                userOverlay.classList.toggle('is-open');
                if (notifOverlay) notifOverlay.classList.remove('is-open');
            });
        }
        
        document.addEventListener('click', (e) => {
            if (!notifOverlay.contains(e.target) && !notifBtn.contains(e.target)) {
                notifOverlay.classList.remove('is-open');
            }
            if (userOverlay && userBtn && !userOverlay.contains(e.target) && !userBtn.contains(e.target)) {
                userOverlay.classList.remove('is-open');
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                notifOverlay.classList.remove('is-open');
                if (userOverlay) userOverlay.classList.remove('is-open');
            }
        });

        // Clic sur une ligne → marque lue avant nav (keepalive).
        notifList.addEventListener('click', (e) => {
            const row = e.target.closest('.krono-notif-item[data-notif-id]');
            if (row) postMarkRead(row.getAttribute('data-notif-id'));
        });

        // Tout marquer lu
        if (btnMarkAllRead) {
            btnMarkAllRead.addEventListener('click', (e) => {
                e.stopPropagation();
                // UI optimistic
                setBadge(0);
                notifList.innerHTML = renderEmpty();
                postMarkRead('all').then(() => window.refreshNotifications());
            });
        }
    }

    // ── Pagination Jump ───────────────────────────────────────
    
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.page-jump-btn');
        if (!btn) return;
        
        e.preventDefault();
        
        // Si l'input existe déjà, on ignore
        if (btn.nextElementSibling && btn.nextElementSibling.tagName === 'INPUT') return;

        const maxPage = parseInt(btn.dataset.max || '100', 10);
        const base    = btn.dataset.base;

        const input = document.createElement('input');
        input.type = 'number';
        input.min = 1;
        input.max = maxPage;
        input.className = 'krono-input';
        // Style minimaliste pour s'intégrer au design des boutons de pagination
        input.style.width = '60px';
        input.style.height = '34px';
        input.style.padding = '0.2rem 0.5rem';
        input.style.textAlign = 'center';
        input.style.margin = '0 0.15rem';
        input.style.borderRadius = 'var(--krono-radius-sm)';
        input.placeholder = '...';

        btn.style.display = 'none';
        btn.parentNode.insertBefore(input, btn.nextSibling);
        input.focus();

        const goToPage = () => {
            const val = parseInt(input.value, 10);
            if (!isNaN(val) && val >= 1 && val <= maxPage) {
                window.location.href = base + val;
            } else {
                // Annuler si la valeur est invalide ou vide
                input.remove();
                btn.style.display = '';
            }
        };

        input.addEventListener('blur', goToPage);
        input.addEventListener('keydown', (ev) => {
            if (ev.key === 'Enter') goToPage();
            if (ev.key === 'Escape') {
                input.remove();
                btn.style.display = '';
            }
        });
    });

    // ── Recherche Globale ────────────────────────────────────────────────

    const searchOverlay  = document.getElementById('searchOverlay');
    const searchInput    = document.getElementById('globalSearchInput');
    const searchResults  = document.getElementById('searchResults');
    let searchTimeout    = null;
    let selectedIndex    = -1;

    function openSearch() {
        if (!searchOverlay) return;
        searchOverlay.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        setTimeout(() => {
            if (searchInput) {
                searchInput.focus();
                searchInput.value = '';
            }
        }, 100);
    }

    function closeSearch() {
        if (!searchOverlay) return;
        searchOverlay.classList.remove('is-open');
        document.body.style.overflow = '';
        if (searchInput) searchInput.value = '';
        if (searchResults) searchResults.innerHTML = '';
        selectedIndex = -1;
    }

    // Utilise la délégation d'événement pour plus de robustesse
    document.addEventListener('click', (e) => {
        if (e.target.closest('#btnToggleSearch')) {
            e.preventDefault();
            openSearch();
        }
        if (e.target === searchOverlay) {
            closeSearch();
        }
    });

    // Raccourci Ctrl+K ou Cmd+K
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            if (searchOverlay?.classList.contains('is-open')) closeSearch();
            else openSearch();
        }
        if (e.key === 'Escape') closeSearch();
    });

    // Recherche dynamique
    searchInput?.addEventListener('input', (e) => {
        const q = e.target.value.trim();
        clearTimeout(searchTimeout);

        if (q.length < 2) {
            searchResults.innerHTML = '';
            return;
        }

        searchTimeout = setTimeout(() => {
            const baseUrl = window.KRONO_BASE_URL || '';
            fetch(`${baseUrl}/api/search?q=${encodeURIComponent(q)}`)
                .then(r => r.json())
                .then(res => {
                    const results = res.data || [];
                    if (results.length === 0) {
                        searchResults.innerHTML = `
                            <div class="search-no-results">
                                <i class="bi bi-search"></i>
                                Aucun r\u00e9sultat pour "<strong>${escapeHtml(q)}</strong>"
                            </div>`;
                        return;
                    }

                    let html = '';
                    let lastCat = '';
                    results.forEach((item, index) => {
                        if (item.category !== lastCat) {
                            html += `<div class="search-result-group">${item.category}</div>`;
                            lastCat = item.category;
                        }
                        html += `
                            <a href="${item.href}" class="search-result-item" data-index="${index}">
                                <i class="bi ${item.icon}"></i>
                                <div class="search-result-info">
                                    <span class="search-result-label">${item.label}</span>
                                    <span class="search-result-category">${item.category}</span>
                                </div>
                            </a>`;
                    });
                    searchResults.innerHTML = html;
                    
                    // Sélectionner automatiquement le premier résultat
                    selectedIndex = 0;
                    const items = searchResults.querySelectorAll('.search-result-item');
                    if (items.length) updateSelection(items);
                });
        }, 300);
    });

    // Navigation clavier dans les résultats
    searchInput?.addEventListener('keydown', (e) => {
        const items = searchResults.querySelectorAll('.search-result-item');
        
        if (e.key === 'ArrowDown') {
            if (!items.length) return;
            e.preventDefault();
            selectedIndex = (selectedIndex + 1) % items.length;
            updateSelection(items);
        } else if (e.key === 'ArrowUp') {
            if (!items.length) return;
            e.preventDefault();
            selectedIndex = (selectedIndex - 1 + items.length) % items.length;
            updateSelection(items);
        } else if (e.key === 'Enter') {
            if (items.length > 0) {
                e.preventDefault();
                const targetIndex = selectedIndex > -1 ? selectedIndex : 0;
                items[targetIndex].click();
            }
        }
    });

    // Handling clicks on search results to ensure hash fragments work without full reload
    searchResults?.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (link) {
            const url = new URL(link.href);
            // If the link points to the current page but with a different hash
            if (url.pathname === window.location.pathname && url.hash) {
                e.preventDefault();
                window.location.hash = url.hash;
                // Si on est sur la page settings, on déclenche le changement manuellement si nécessaire
                const tabId = url.hash.replace('#', '');
                const tabBtn = document.querySelector(`.settings-nav-btn[data-tab="${tabId}"]`);
                if (tabBtn) tabBtn.click();
                closeSearch();
            }
        }
    });

    function updateSelection(items) {
        items.forEach((item, idx) => {
            item.classList.toggle('is-selected', idx === selectedIndex);
            if (idx === selectedIndex) {
                item.scrollIntoView({ block: 'nearest' });
            }
        });
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        }[c]));
    }

})();