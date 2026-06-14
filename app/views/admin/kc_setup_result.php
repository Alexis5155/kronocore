<?php
/**
 * Vue affichée dans le nouvel onglet d'association, lors du retour de KronoConnect.
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= e($title) ?> — KronoCore</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --krono-primary: #3b5fc0;
            --krono-danger: #ef4444;
            --krono-success: #10b981;
            --krono-bg: #f8fafc;
            --krono-surface: #ffffff;
            --krono-text: #0f172a;
            --krono-text-3: #64748b;
        }
        body {
            margin: 0; padding: 0;
            font-family: 'Inter', sans-serif;
            background: var(--krono-bg);
            color: var(--krono-text);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .result-card {
            background: var(--krono-surface);
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            padding: 3rem 2rem;
            text-align: center;
            max-width: 450px;
            width: 100%;
            animation: kc-fade-up 0.5s ease-out;
        }
        .icon-container {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
        }
        .icon-success { color: var(--krono-success); }
        .icon-error { color: var(--krono-danger); }
        h1 {
            font-size: 1.5rem;
            margin: 0 0 1rem 0;
            font-weight: 800;
        }
        p {
            color: var(--krono-text-3);
            line-height: 1.6;
            margin-bottom: 2rem;
        }
        .btn-close {
            background: var(--krono-primary);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: opacity 0.2s;
        }
        .btn-close:hover {
            opacity: 0.9;
        }
        @keyframes kc-fade-up {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<div class="result-card">
    <?php if (($status ?? '') === 'success'): ?>
        <div class="icon-container icon-success"><i class="bi bi-check-circle-fill"></i></div>
    <?php else: ?>
        <div class="icon-container icon-error"><i class="bi bi-x-circle-fill"></i></div>
    <?php endif; ?>

    <h1><?= e($title ?? 'Résultat') ?></h1>
    <p><?= e($message ?? 'L\'opération est terminée.') ?></p>

    <button class="btn-close" onclick="window.close()">Fermer cet onglet</button>
    <div style="margin-top: 1rem; font-size: 0.8rem; color: var(--krono-text-3);">
        Si l'onglet ne se ferme pas automatiquement, vous pouvez le fermer manuellement.
    </div>
</div>

<script>
    window.close();
</script>

</body>
</html>
