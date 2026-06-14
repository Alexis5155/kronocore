<?php
declare(strict_types=1);

namespace Krono\Middleware;

/**
 * Vérifie que l'application est installée.
 * Déjà géré dans index.php, mais disponible comme middleware
 * pour une vérification explicite sur certaines routes.
 */
class InstallMiddleware
{
    public function handle(): void
    {
        if (!file_exists(ROOT_PATH . '/install/install.lock')) {
            header('Location: /install/');
            exit;
        }
    }
}