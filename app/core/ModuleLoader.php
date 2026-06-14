<?php
declare(strict_types=1);

namespace Krono\Core;

/**
 * Chargeur du module applicatif actif.
 *
 * KronoCore héberge UN module applicatif à la fois, logé dans `app/module/`.
 * Structure attendue :
 *
 *   app/module/
 *   ├── module.json        # Métadonnées (obligatoire)
 *   ├── routes.php         # Routes propres au module (optionnel)
 *   ├── bootstrap.php      # Point d'entrée du module (optionnel) — listeners,
 *   │                      # middlewares custom, init de services
 *   ├── Core/              # Classes utilitaires du module (optionnel)
 *   ├── Controllers/       # Contrôleurs (optionnel)
 *   ├── Models/            # Modèles (optionnel)
 *   ├── Middleware/        # Middlewares du module (optionnel)
 *   └── Views/             # Vues — surchargent celles du core (optionnel)
 *
 * Le namespace racine du module est `Module\` (Module\Controllers\…, Module\Models\…,
 * Module\Core\…, Module\Middleware\…). Les vues du module sont prioritaires sur
 * celles du core (cf. View.php).
 *
 * Clés reconnues dans module.json :
 *   - name (obligatoire), version (obligatoire), description, icon, primary_color
 *   - requires_kronocore : contrainte SemVer minimale (ex: ">=1.0.0")
 *   - sidebar : entrées de menu injectées dans la sidebar principale
 *       [ { "href":"/...", "icon":"bi-...", "label":"...", "permission":"..." }, ... ]
 *   - permissions : permissions exposées par le module (mêmes champs que app/config/permissions.php)
 *       [ { "key":"...", "label":"...", "description":"..." }, ... ]
 *   - middlewares : map nom → FQCN (avec paramètre optionnel "Classe:param")
 *       { "actes": "Module\\Middleware\\ActesAccess",
 *         "role-rh": "Krono\\Middleware\\RoleMiddleware:rh" }
 *   - migrations : chemin relatif au dossier du module pointant un dossier de
 *       fichiers .sql ajouté à Migration::registerPath().
 *       Ex: "database/migrations"
 *
 * Hook émis : module.loaded (cf. EventEmitter)
 */
class ModuleLoader
{
    public const MODULE_DIR = 'module';

    private static array $data    = [];
    private static bool  $loaded  = false;
    private static ?string $error = null;

    /**
     * Initialise le chargeur. Sans argument, utilise le chemin par défaut
     * `app/module/module.json`. Ne lève jamais d'exception : si le module
     * est absent ou invalide, l'erreur est stockée et l'app continue à
     * fonctionner avec le core seul.
     */
    public static function init(?string $jsonPath = null): void
    {
        self::$loaded = true;
        self::$data   = [];
        self::$error  = null;

        $jsonPath = $jsonPath ?? self::path('module.json');

        if (!is_file($jsonPath)) {
            self::$error = "Aucun module détecté : {$jsonPath} introuvable.";
            return;
        }

        $raw = @file_get_contents($jsonPath);
        if ($raw === false) {
            self::$error = "Impossible de lire {$jsonPath}.";
            return;
        }

        $data = json_decode($raw, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            self::$error = "module.json invalide : " . json_last_error_msg();
            return;
        }

        if (empty($data['name']) || empty($data['version'])) {
            self::$error = "module.json invalide : 'name' et 'version' sont obligatoires.";
            return;
        }

        // Vérification de compatibilité de version avec le core.
        if (!empty($data['requires_kronocore']) && !self::satisfiesCoreVersion($data['requires_kronocore'])) {
            self::$error = sprintf(
                "Module '%s' incompatible : requiert KronoCore %s, version installée %s.",
                $data['name'],
                $data['requires_kronocore'],
                self::coreVersion()
            );
            return;
        }

        // Normalisation des structures optionnelles pour éviter les vérifications partout.
        $data['sidebar']     = self::normalizeList($data['sidebar']     ?? []);
        $data['permissions'] = self::normalizeList($data['permissions'] ?? []);

        self::$data = $data;

        // ── Intégrations déclaratives ─────────────────────────────────────
        // Middlewares nommés exposés au routeur.
        if (!empty($data['middlewares']) && is_array($data['middlewares'])) {
            foreach ($data['middlewares'] as $name => $definition) {
                if (is_string($name) && is_string($definition) && $name !== '' && $definition !== '') {
                    Router::registerMiddleware($name, $definition);
                }
            }
        }

        // Dossier(s) de migrations du module — résolu relativement à app/module/.
        if (!empty($data['migrations'])) {
            $paths = is_array($data['migrations']) ? $data['migrations'] : [$data['migrations']];
            foreach ($paths as $rel) {
                if (is_string($rel) && $rel !== '') {
                    Migration::registerPath(self::path($rel));
                }
            }
        }

        // ── Bootstrap optionnel du module ─────────────────────────────────
        // Exécuté APRÈS la config déclarative (middlewares/migrations) afin que
        // le bootstrap puisse s'appuyer dessus, et AVANT module.loaded pour que
        // les listeners qui écoutent cet événement voient un module pleinement
        // initialisé. Toute exception est piégée pour ne pas tuer le core.
        $bootstrapFile = self::path('bootstrap.php');
        if (is_file($bootstrapFile)) {
            try {
                require_once $bootstrapFile;
            } catch (\Throwable $e) {
                Logger::error("Erreur dans bootstrap.php du module '{$data['name']}'", [
                    'exception' => $e->getMessage(),
                    'file'      => $e->getFile(),
                    'line'      => $e->getLine(),
                ]);
            }
        }

        EventEmitter::emit('module.loaded', [
            'name'    => (string) $data['name'],
            'version' => (string) $data['version'],
            'meta'    => $data,
        ]);
    }

    /**
     * Indique si un module est correctement chargé.
     */
    public static function isLoaded(): bool
    {
        return self::$loaded && self::$data !== [];
    }

    /**
     * Message d'erreur du dernier chargement (null si OK).
     */
    public static function error(): ?string
    {
        return self::$error;
    }

    /**
     * Retourne les métadonnées (toutes ou une clé précise).
     */
    public static function get(?string $key = null): mixed
    {
        if ($key === null) {
            return self::$data;
        }
        return self::$data[$key] ?? null;
    }

    /**
     * Entrées de menu déclarées par le module pour la sidebar principale.
     * @return array<int, array{href:string,icon:string,label:string,permission?:string,badge?:string}>
     */
    public static function sidebar(): array
    {
        return self::$data['sidebar'] ?? [];
    }

    /**
     * Permissions déclarées par le module — fusionnées dans
     * PermissionService::getAllPermissions().
     * @return array<int, array{key:string,label:string,description:string}>
     */
    public static function permissions(): array
    {
        return self::$data['permissions'] ?? [];
    }

    /**
     * Charge le fichier routes.php du module si présent.
     * $router est passé pour que routes.php puisse l'utiliser directement.
     */
    public static function loadRoutes(Router $router): void
    {
        $file = self::path('routes.php');
        if (is_file($file)) {
            require $file;
        }
    }

    /**
     * Chemin absolu vers un fichier du dossier module.
     */
    public static function path(string $relative = ''): string
    {
        $base = APP_PATH . '/' . self::MODULE_DIR;
        return $relative === '' ? $base : $base . '/' . ltrim($relative, '/');
    }

    // ── Internes ──────────────────────────────────────────────────────────

    private static function coreVersion(): string
    {
        $appConfig = is_file(CONFIG_PATH . '/app.php') ? require CONFIG_PATH . '/app.php' : [];
        return (string) ($appConfig['version'] ?? '0.0.0');
    }

    /**
     * Vérifie une contrainte simple du type ">=1.0.0", "^1.2", "~1.2.3" ou "1.0.0".
     * On reste volontairement minimaliste — pas de Composer ici.
     */
    private static function satisfiesCoreVersion(string $constraint): bool
    {
        $core = self::coreVersion();
        $constraint = trim($constraint);

        if ($constraint === '' || $constraint === '*') {
            return true;
        }

        // Opérateur explicite : >=, <=, >, <, =, !=
        if (preg_match('/^(>=|<=|>|<|=|!=)\s*([0-9][0-9\.]*)$/', $constraint, $m)) {
            return version_compare($core, $m[2], $m[1]);
        }

        // ^1.2.3 → >=1.2.3 et <2.0.0
        if (preg_match('/^\^\s*([0-9]+)(?:\.([0-9]+))?(?:\.([0-9]+))?$/', $constraint, $m)) {
            $min  = sprintf('%d.%d.%d', (int)$m[1], (int)($m[2] ?? 0), (int)($m[3] ?? 0));
            $next = sprintf('%d.0.0', (int)$m[1] + 1);
            return version_compare($core, $min, '>=') && version_compare($core, $next, '<');
        }

        // ~1.2.3 → >=1.2.3 et <1.3.0   |   ~1.2 → >=1.2 et <2.0
        if (preg_match('/^~\s*([0-9]+)\.([0-9]+)(?:\.([0-9]+))?$/', $constraint, $m)) {
            if (isset($m[3]) && $m[3] !== '') {
                $min  = "{$m[1]}.{$m[2]}.{$m[3]}";
                $next = "{$m[1]}." . ((int)$m[2] + 1) . ".0";
            } else {
                $min  = "{$m[1]}.{$m[2]}.0";
                $next = ((int)$m[1] + 1) . ".0.0";
            }
            return version_compare($core, $min, '>=') && version_compare($core, $next, '<');
        }

        // Version brute → égalité stricte
        if (preg_match('/^[0-9][0-9\.]*$/', $constraint)) {
            return version_compare($core, $constraint, '>=');
        }

        // Contrainte non reconnue : on échoue franchement plutôt que d'autoriser silencieusement.
        return false;
    }

    /**
     * Garantit qu'une valeur attendue comme liste d'objets est bien un tableau indexé.
     * Tolère un seul objet passé directement.
     */
    private static function normalizeList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        // Objet unique → enveloppé en liste
        if (!empty($value) && array_keys($value) !== range(0, count($value) - 1)) {
            return [$value];
        }
        return $value;
    }
}
