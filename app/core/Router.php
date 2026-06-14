<?php
declare(strict_types=1);

namespace Krono\Core;

use Krono\Controllers\ErrorController;

/**
 * Routeur regex léger.
 *
 * Supporte :
 *   - Routes statiques : GET /dashboard
 *   - Routes dynamiques : GET /admin/users/{id}
 *   - Middlewares par route (registre extensible — cf. registerMiddleware)
 *   - Groupes de routes (prefix + middleware commun)
 *
 * Hooks émis :
 *   - request.before  ['method' => string, 'uri' => string]
 *   - request.after   ['method' => string, 'uri' => string, 'status' => int]
 */
class Router
{
    private array $routes    = [];
    private string $prefix   = '';
    private array  $groupMiddlewares = [];

    /**
     * Registre nom → définition de middleware.
     * Définition acceptée :
     *   - 'Namespace\Classe'              (instanciation simple)
     *   - 'Namespace\Classe:param'        (instanciation avec un paramètre constructeur)
     *
     * La map par défaut couvre les middlewares historiques ; les modules
     * peuvent ajouter les leurs via registerMiddleware().
     */
    private static array $middlewareRegistry = [
        'auth'    => \Krono\Middleware\AuthMiddleware::class,
        'admin'   => \Krono\Middleware\RoleMiddleware::class . ':admin',
        'install' => \Krono\Middleware\InstallMiddleware::class,
    ];

    /**
     * Enregistre un middleware nommé.
     * Permet aux modules d'exposer un middleware sans modifier le core.
     *
     * Exemples :
     *   Router::registerMiddleware('actes', \Module\Middleware\ActesAccess::class);
     *   Router::registerMiddleware('role-rh', \Krono\Middleware\RoleMiddleware::class . ':rh');
     */
    public static function registerMiddleware(string $name, string $definition): void
    {
        self::$middlewareRegistry[$name] = $definition;
    }

    // ── Enregistrement des routes ─────────────────────────────────────────

    public function get(string $uri, array $action, array $middlewares = []): void
    {
        $this->addRoute('GET', $uri, $action, $middlewares);
    }

    public function post(string $uri, array $action, array $middlewares = []): void
    {
        $this->addRoute('POST', $uri, $action, $middlewares);
    }

    public function put(string $uri, array $action, array $middlewares = []): void
    {
        $this->addRoute('PUT', $uri, $action, $middlewares);
    }

    public function delete(string $uri, array $action, array $middlewares = []): void
    {
        $this->addRoute('DELETE', $uri, $action, $middlewares);
    }

    /**
     * Groupe de routes avec préfixe et/ou middlewares communs.
     *
     * Exemple :
     *   $router->group(['prefix' => '/admin', 'middleware' => ['auth', 'admin']], function($r) {
     *       $r->get('/users', [AdminController::class, 'users']);
     *   });
     */
    public function group(array $options, callable $callback): void
    {
        $previousPrefix     = $this->prefix;
        $previousMiddlewares = $this->groupMiddlewares;

        $this->prefix            = $previousPrefix . ($options['prefix'] ?? '');
        $this->groupMiddlewares  = array_merge($previousMiddlewares, $options['middleware'] ?? []);

        $callback($this);

        // Restauration après le groupe
        $this->prefix           = $previousPrefix;
        $this->groupMiddlewares = $previousMiddlewares;
    }

    // ── Dispatch ──────────────────────────────────────────────────────────

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri    = $this->parseUri();

        // Simulation de PUT/DELETE via POST + _method (hébergement mutualisé)
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        }

        EventEmitter::emit('request.before', ['method' => $method, 'uri' => $uri]);

        $status = 200;

        try {
            $status = $this->doDispatch($method, $uri);
        } catch (\Throwable $e) {
            $status = 500;
            Logger::error('Exception non catchée dans le dispatch : ' . $e->getMessage(), [
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            $appConfig = is_file(CONFIG_PATH . '/app.php') ? require CONFIG_PATH . '/app.php' : [];
            $msg = ($appConfig['debug'] ?? false) ? $e->getMessage() : '';
            $this->abort(500, $msg);
        } finally {
            EventEmitter::emit('request.after', [
                'method' => $method,
                'uri'    => $uri,
                'status' => $status,
            ]);
        }
    }

    /**
     * Cœur du dispatch — séparé pour permettre le try/catch global.
     * Retourne le code HTTP final (200 si route trouvée, 404 sinon).
     */
    private function doDispatch(string $method, string $uri): int
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $params = $this->matchRoute($route['uri'], $uri);

            if ($params === false) {
                continue;
            }

            // ── Exécution des middlewares ─────────────────────────────
            foreach ($route['middlewares'] as $middlewareName) {
                $middleware = $this->resolveMiddleware($middlewareName);
                $middleware->handle();
            }

            // ── Appel du contrôleur ───────────────────────────────────
            [$controllerClass, $controllerMethod] = $route['action'];

            if (!class_exists($controllerClass)) {
                $this->abort(500, "Contrôleur introuvable : $controllerClass");
                return 500;
            }

            $controller = new $controllerClass();

            if (!method_exists($controller, $controllerMethod)) {
                $this->abort(500, "Méthode introuvable : $controllerClass::$controllerMethod");
                return 500;
            }

            $controller->$controllerMethod(...array_values($params));
            return 200;
        }

        // Aucune route trouvée → 404
        $this->abort(404);
        return 404;
    }

    // ── Méthodes privées ──────────────────────────────────────────────────

    private function addRoute(string $method, string $uri, array $action, array $middlewares): void
    {
        $this->routes[] = [
            'method'      => $method,
            'uri'         => $this->prefix . $uri,
            'action'      => $action,
            'middlewares' => array_merge($this->groupMiddlewares, $middlewares),
        ];
    }

    /**
     * Nettoie l'URI courante (retire la query string et le sous-dossier éventuel).
     */
    private function parseUri(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $uri = strtok($uri, '?'); // Retire ?param=value

        // Support sous-dossier (ex: /kronocore/dashboard → /dashboard)
        $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
        if ($basePath !== '' && str_starts_with($uri, $basePath)) {
            $uri = substr($uri, strlen($basePath));
        }

        return '/' . trim($uri, '/') ?: '/';
    }

    /**
     * Compare l'URI de la route (avec {param}) à l'URI courante.
     * Retourne un tableau de paramètres extraits, ou false si pas de match.
     */
    private function matchRoute(string $routeUri, string $requestUri): array|false
    {
        // Convertit /admin/users/{id} en regex /admin/users/([^/]+)
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '([^/]+)', $routeUri);
        $pattern = '#^' . $pattern . '$#';

        if (!preg_match($pattern, $requestUri, $matches)) {
            return false;
        }

        // Extrait les noms des paramètres depuis la route
        preg_match_all('/\{([a-zA-Z_]+)\}/', $routeUri, $paramNames);
        array_shift($matches); // Retire le match complet

        return array_combine($paramNames[1], $matches) ?: [];
    }

    /**
     * Résout un nom de middleware vers une instance, via le registre statique.
     */
    private function resolveMiddleware(string $name): object
    {
        if (!isset(self::$middlewareRegistry[$name])) {
            throw new \RuntimeException("Middleware inconnu : $name");
        }

        $definition = self::$middlewareRegistry[$name];

        // Support paramètre (ex: "RoleMiddleware:admin")
        [$class, $param] = array_pad(explode(':', $definition, 2), 2, null);

        return $param ? new $class($param) : new $class();
    }

    private function abort(int $code, string $message = ''): void
    {
        try {
            $controller = new ErrorController();
            $controller->show($code, $message);
        } catch (\Throwable $_) {
            // Filet de sécurité ultime : si ErrorController crashe (ex: BDD HS),
            // on émet une réponse minimale plutôt qu'une page blanche.
            if (!headers_sent()) {
                http_response_code($code);
                header('Content-Type: text/html; charset=utf-8');
            }
            echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">'
                . '<title>Erreur ' . $code . '</title></head><body>'
                . '<h1>Erreur ' . $code . '</h1>'
                . ($message ? '<p>' . htmlspecialchars($message) . '</p>' : '')
                . '</body></html>';
        }
    }
}
