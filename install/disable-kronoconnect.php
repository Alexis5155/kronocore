<?php
/**
 * Script de secours — Désactivation d'urgence de KronoConnect.
 *
 * Accessible à : /install/disable-kronoconnect.php
 * Supprime ce fichier après usage.
 */

define('KC_CONFIG', __DIR__ . '/../app/config/kronoconnect.php');
define('DB_CONFIG', __DIR__ . '/../app/config/database.php');

// ── Vérification que le fichier de config existe ──────────────────────────
if (!file_exists(KC_CONFIG)) {
    die('Fichier kronoconnect.php introuvable.');
}

$error   = '';
$success = false;

// ── Traitement du formulaire ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {

    $password = $_POST['db_password'] ?? '';

    // Vérification via connexion PDO directe (preuve que l'opérateur a accès au serveur)
    try {
        $dbConf = require DB_CONFIG;
        $dbName = $dbConf['database'] ?? $dbConf['dbname'] ?? '';
        $dsn    = 'mysql:host=' . ($dbConf['host'] ?? 'localhost')
                . ';dbname=' . $dbName
                . ';charset=utf8mb4';
        new PDO($dsn, $dbConf['username'] ?? 'root', $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    } catch (PDOException $e) {
        $error = 'Mot de passe de base de données incorrect.';
        goto render;
    }

    // Lecture de la config actuelle pour conserver toutes les clés
    $current = require KC_CONFIG;

    // Génération du nouveau fichier avec enabled => false
    $url           = var_export($current['url']            ?? '', true);
    $clientId      = var_export($current['client_id']      ?? '', true);
    $clientSecret  = var_export($current['client_secret']  ?? '', true);
    $secretRaw     = var_export($current['client_secret_raw'] ?? $current['client_secret'] ?? '', true);
    $redirectUri   = var_export($current['redirect_uri']   ?? '', true);

    $newContent = <<<PHP
<?php
declare(strict_types=1);

/**
 * Configuration KronoConnect — SSO & RBAC
 * Ce fichier est ignoré par git (.gitignore).
 * Voir kronoconnect.example.php pour la structure.
 */

return [
    'enabled'           => false,
    'url'               => {$url},
    'client_id'         => {$clientId},
    'client_secret'     => {$clientSecret},
    'client_secret_raw' => {$secretRaw},
    'redirect_uri'      => {$redirectUri},
];
PHP;

    if (file_put_contents(KC_CONFIG, $newContent) === false) {
        $error = 'Impossible d\'écrire dans kronoconnect.php — vérifiez les permissions fichier.';
        goto render;
    }

    $success = true;
}

render:
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Désactivation d'urgence — KronoConnect</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #e2e8f0; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 1rem; }
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 2rem; max-width: 480px; width: 100%; }
        .icon { font-size: 2.5rem; text-align: center; margin-bottom: 1rem; }
        h1 { font-size: 1.25rem; font-weight: 700; color: #f1f5f9; margin-bottom: .5rem; text-align: center; }
        .subtitle { font-size: .85rem; color: #94a3b8; text-align: center; margin-bottom: 1.5rem; }
        label { display: block; font-size: .8rem; font-weight: 600; color: #94a3b8; margin-bottom: .4rem; }
        input[type=password] { width: 100%; background: #0f172a; border: 1px solid #334155; border-radius: 8px; padding: .65rem .9rem; color: #e2e8f0; font-size: .9rem; outline: none; }
        input[type=password]:focus { border-color: #ef4444; }
        button { width: 100%; margin-top: 1rem; background: #dc2626; color: white; border: none; border-radius: 8px; padding: .75rem; font-size: .95rem; font-weight: 600; cursor: pointer; }
        button:hover { background: #b91c1c; }
        .alert-danger { background: #450a0a; border: 1px solid #dc2626; border-radius: 8px; padding: .75rem 1rem; font-size: .85rem; color: #fca5a5; margin-bottom: 1rem; }
        .alert-success { background: #052e16; border: 1px solid #16a34a; border-radius: 8px; padding: 1rem; font-size: .9rem; color: #86efac; text-align: center; }
        .alert-success a { color: #4ade80; }
        .warning { background: #431407; border: 1px solid #ea580c; border-radius: 8px; padding: .75rem 1rem; font-size: .8rem; color: #fdba74; margin-bottom: 1.25rem; }
        .warning strong { display: block; margin-bottom: .25rem; }
        hr { border: none; border-top: 1px solid #334155; margin: 1.25rem 0; }
    </style>
</head>
<body>
<div class="card">
    <div class="icon">🔴</div>
    <h1>Désactivation d'urgence</h1>
    <p class="subtitle">KronoConnect — Single Sign-On</p>

    <?php if ($success): ?>

        <div class="alert-success">
            <strong>✅ KronoConnect désactivé.</strong><br><br>
            Le fichier <code>kronoconnect.php</code> a été mis à jour.<br>
            L'authentification locale est de nouveau active.<br><br>
            <a href="../">→ Aller à la page de connexion</a>
        </div>
        <hr>
        <p style="font-size:.75rem; color:#64748b; text-align:center;">
            Supprime ce fichier dès que possible :<br>
            <code style="color:#94a3b8;">install/disable-kronoconnect.php</code>
        </p>

    <?php else: ?>

        <div class="warning">
            <strong>⚠️ Utilisation réservée à l'administrateur serveur</strong>
            Ce script modifie directement <code>kronoconnect.php</code> et désactive le SSO.
            Utilise-le uniquement si tu ne peux pas accéder à l'interface d'administration.
        </div>

        <?php if ($error): ?>
            <div class="alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div style="margin-bottom:1rem;">
                <label for="db_password">Mot de passe MySQL (preuve d'accès serveur)</label>
                <input type="password" id="db_password" name="db_password" placeholder="Mot de passe de la base de données" autofocus>
            </div>
            <button type="submit" name="confirm" value="1">
                Désactiver KronoConnect
            </button>
        </form>

    <?php endif; ?>
</div>
</body>
</html>
