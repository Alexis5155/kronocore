<?php
declare(strict_types=1);

/**
 * Configuration KronoConnect — SSO & RBAC
 * Copier ce fichier en kronoconnect.php et remplir les valeurs.
 * Ne jamais versionner kronoconnect.php (voir .gitignore).
 */

return [
    // Activer le SSO KronoConnect (true = auth locale désactivée)
    'enabled' => false,

    // URL de base du serveur KronoConnect (sans slash final)
    'url' => '',

    // Identifiant public de l'application cliente
    'client_id' => '',

    // Secret en clair pour signer les échanges HMAC — NE JAMAIS COMMITTER
    'client_secret_raw' => '',

    // URI de retour après authentification SSO
    'redirect_uri' => '',

    // Vérification du certificat SSL lors des appels vers KronoConnect.
    // Mettre à false UNIQUEMENT en développement local avec un cert auto-signé.
    'ssl_verify' => true,
];
