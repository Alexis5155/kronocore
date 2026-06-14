<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>
        (function() {
            const html = document.documentElement;
            const updateTheme = () => {
                const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                html.setAttribute('data-theme', systemTheme);
                html.style.colorScheme = systemTheme;
            };
            updateTheme();
            // Écoute les changements de thème du système en temps réel
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', updateTheme);
        })();
    </script>
    <title><?= e($pageTitle ?? 'Connexion') ?> — <?= e($appConfig['name'] ?? 'Krono') ?></title>
    <link rel="icon" href="<?= asset('images/favicon.ico') ?>">
    <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@400,500,700,800&display=swap" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@300..700&display=swap" rel="stylesheet">
    <!-- Variables CSS Krono (chargé en premier) -->
    <link rel="stylesheet" href="<?= asset('styles/krono-variables.css') ?>?v=1.1">
    <!-- CSS Auth -->
    <link rel="stylesheet" href="<?= asset('styles/krono-auth.css') ?>?v=1.1">
    <!-- Bootstrap Icons (CDN — pas de dépendance NPM) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <?php if (!empty($settings['primary_color'])): 
        $primary = $settings['primary_color'];
        [$r, $g, $b] = hexToRgb($primary);
        $primaryLight = colorMix($primary, '#ffffff', 8); 
        $primarySecondary = colorMix($primary, '#ffffff', 80);
        $primaryHover = adjustBrightness($primary, -12);
    ?>
    <style>
        :root {
            --krono-accent: <?= $primary ?>;
            --krono-accent-rgb: <?= $r ?>, <?= $g ?>, <?= $b ?>;
            --krono-accent-hover: <?= $primaryHover ?>;
            --krono-accent-light: <?= $primaryLight ?>;
            --krono-accent-gradient: linear-gradient(135deg, <?= $primary ?>, <?= $primarySecondary ?>);
            --krono-glass-shadow: 0 8px 32px rgba(<?= $r ?>, <?= $g ?>, <?= $b ?>, 0.12), 0 2px 8px rgba(0,0,0,0.06);
        }
        
        [data-theme="dark"] {
            --krono-glass-shadow: 0 12px 48px rgba(0, 0, 0, 0.50);
        }
    </style>
    <?php endif; ?>
</head>
<body class="auth-body">

<!-- Fond animé -->
<div class="auth-bg"></div>
<div class="auth-halo auth-halo-1"></div>
<div class="auth-halo auth-halo-2"></div>
<div class="auth-halo auth-halo-3"></div>

<!-- Zone de toasts (injectée par JS) -->
<div class="auth-toast-wrap" id="toastWrap"></div>

<!-- Contenu principal (login / register / reset) -->
<?= $content ?>

<!-- JS Auth commun -->
<script src="<?= asset('scripts/krono-auth.js') ?>"></script>

</body>
</html>