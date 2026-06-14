<?php
declare(strict_types=1);

namespace Krono\Core;

/**
 * Autoloader PSR-4 maison.
 * 
 * Mappe les namespaces vers les dossiers :
 *   Krono\Core\Router       → app/core/Router.php
 *   Krono\Controllers\Auth  → app/controllers/AuthController.php
 *   Krono\Models\User       → app/models/UserModel.php
 *   Krono\Middleware\Auth   → app/middleware/AuthMiddleware.php
 */
class Autoloader
{
    /**
     * Map namespace prefix → répertoire physique
     */
    private array $prefixes = [];

    public function __construct()
    {
        // Enregistrement des namespaces de base
        $this->addNamespace('Krono\\Core',        APP_PATH . '/core');
        $this->addNamespace('Krono\\Controllers', APP_PATH . '/controllers');
        $this->addNamespace('Krono\\Models',      APP_PATH . '/models');
        $this->addNamespace('Krono\\Middleware',  APP_PATH . '/middleware');
        $this->addNamespace('Krono\\Services',    APP_PATH . '/services');

        // Namespaces du module applicatif actif (app/module/)
        $this->addNamespace('Module\\Core',        APP_PATH . '/module/Core');
        $this->addNamespace('Module\\Controllers', APP_PATH . '/module/Controllers');
        $this->addNamespace('Module\\Models',      APP_PATH . '/module/Models');
        $this->addNamespace('Module\\Services',    APP_PATH . '/module/Services');
        $this->addNamespace('Module\\Middleware',  APP_PATH . '/module/Middleware');

        // Support pour PHPMailer (fallback si Composer n'est pas utilisé)
        $this->addNamespace('PHPMailer\\PHPMailer', ROOT_PATH . '/vendor/phpmailer/phpmailer/src');
    }

    /**
     * Ajoute un mapping namespace → dossier.
     * Utilisé par les modules pour enregistrer leurs propres namespaces.
     */
    public function addNamespace(string $prefix, string $baseDir): void
    {
        $prefix  = trim($prefix, '\\') . '\\';
        $baseDir = rtrim($baseDir, '/') . '/';
        $this->prefixes[$prefix] = $baseDir;
    }

    /**
     * Enregistre l'autoloader dans la pile SPL.
     */
    public function register(): void
    {
        spl_autoload_register([$this, 'loadClass']);
    }

    /**
     * Charge le fichier correspondant à la classe demandée.
     */
    public function loadClass(string $class): bool
    {
        foreach ($this->prefixes as $prefix => $baseDir) {
            if (!str_starts_with($class, $prefix)) {
                continue;
            }

            $relativeClass = substr($class, strlen($prefix));
            $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

            if (file_exists($file)) {
                require $file;
                return true;
            }
        }

        return false;
    }
}