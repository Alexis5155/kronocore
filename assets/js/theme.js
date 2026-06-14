(function () {
    'use strict';

    var html = document.documentElement;

    function applyTheme() {
        var userTheme = html.getAttribute('data-user-theme') || 'system';
        var resolved = userTheme;
        if (userTheme === 'system') {
            resolved = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        html.setAttribute('data-theme', resolved);
        
        var body = document.body;
        if (body) {
            body.classList.toggle('theme-dark',  resolved === 'dark');
            body.classList.toggle('theme-light', resolved === 'light');
        }
    }

    // Appliquer au chargement
    applyTheme();

    // Écouter les changements système si nécessaire
    if (window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
            if (html.getAttribute('data-user-theme') === 'system') {
                applyTheme();
            }
        });
    }

    // Exposer l'API globale KronoTheme
    window.KronoTheme = {
        set: function (theme) {
            html.setAttribute('data-user-theme', theme);
            applyTheme();
        },
        get: function () {
            return html.getAttribute('data-user-theme') || 'system';
        }
    };

    // Gestionnaire du menu de bascule de thème
    document.addEventListener('DOMContentLoaded', function () {
        applyTheme();

        // 1. Gérer l'ouverture/fermeture des dropdowns
        var toggleBtns = document.querySelectorAll('.theme-toggle-btn');
        toggleBtns.forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var container = btn.closest('.theme-dropdown-container');
                if (!container) return;
                
                var menu = container.querySelector('.theme-dropdown-menu');
                if (!menu) return;
                
                // Fermer les autres menus
                document.querySelectorAll('.theme-dropdown-menu').forEach(function (m) {
                    if (m !== menu) m.classList.remove('active');
                });
                
                menu.classList.toggle('active');
            });
        });

        // 2. Fermer au clic extérieur
        document.addEventListener('click', function () {
            document.querySelectorAll('.theme-dropdown-menu').forEach(function (menu) {
                menu.classList.remove('active');
            });
        });

        // 3. Gérer le choix d'un thème
        var menuItems = document.querySelectorAll('.theme-dropdown-item');
        menuItems.forEach(function (item) {
            item.addEventListener('click', function (e) {
                e.stopPropagation();
                var selectedTheme = item.getAttribute('data-theme-val');
                if (!selectedTheme) return;
                
                var container = item.closest('.theme-dropdown-container');
                var btn = container ? container.querySelector('.theme-toggle-btn') : null;
                var menu = container ? container.querySelector('.theme-dropdown-menu') : null;
                
                if (menu) menu.classList.remove('active');
                
                // Transition immédiate côté client
                window.KronoTheme.set(selectedTheme);
                
                // Mettre à jour la classe .active dans le dropdown
                if (container) {
                    container.querySelectorAll('.theme-dropdown-item').forEach(function (el) {
                        el.classList.toggle('active', el.getAttribute('data-theme-val') === selectedTheme);
                    });
                }
                
                // Persistance asynchrone
                if (btn) {
                    var url = btn.getAttribute('data-url');
                    var csrf = btn.getAttribute('data-csrf');
                    if (url) {
                        var formData = new FormData();
                        formData.append('theme', selectedTheme);
                        if (csrf) {
                            formData.append('csrf_token', csrf);
                        }
                        
                        fetch(url, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(function (res) {
                            return res.json();
                        })
                        .then(function (data) {
                            if (data && data.success) {
                                console.log('[KronoTheme] Thème synchronisé :', selectedTheme);
                            }
                        })
                        .catch(function (err) {
                            console.warn('[KronoTheme] Erreur réseau lors de la bascule :', err);
                        });
                    }
                }
            });
        });

        // 4. Initialiser la classe active sur les items au chargement
        var initialTheme = html.getAttribute('data-user-theme') || 'system';
        document.querySelectorAll('.theme-dropdown-container').forEach(function (container) {
            container.querySelectorAll('.theme-dropdown-item').forEach(function (item) {
                item.classList.toggle('active', item.getAttribute('data-theme-val') === initialTheme);
            });
        });
    });
})();
