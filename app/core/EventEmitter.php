<?php
declare(strict_types=1);

namespace Krono\Core;

/**
 * Système de hooks/events léger.
 * Permet aux modules de réagir aux événements du core sans le modifier.
 *
 * ── Hooks core émis par le framework ────────────────────────────────────────
 *
 *   app.boot                Fin du bootstrap (index.php), avant le routing.
 *                           Payload : []
 *
 *   request.before          Entrée du dispatch, avant la résolution de route.
 *                           Payload : ['method' => string, 'uri' => string]
 *
 *   request.after           Sortie du dispatch, après l'appel du contrôleur
 *                           (ou après abort 404/500).
 *                           Payload : ['method' => string, 'uri' => string,
 *                                      'status' => int]
 *
 *   module.loaded           Après que ModuleLoader::init() a validé module.json
 *                           et exécuté bootstrap.php du module.
 *                           Payload : ['name' => string, 'version' => string,
 *                                      'meta' => array]
 *
 *   user.login              Juste après Session::login() (session établie).
 *                           Payload : array $user
 *
 *   user.logout             Au tout début de Session::logout(), avant que la
 *                           session ne soit détruite.
 *                           Payload : ['id' => ?int, 'email' => ?string]
 *
 *   model.saved             Après BaseModel::create() ou ::update() réussis.
 *                           Payload : ['table' => string, 'id' => int|string,
 *                                      'data' => array, 'op' => 'create'|'update']
 *
 *   model.deleted           Après BaseModel::delete() réussi.
 *                           Payload : ['table' => string, 'id' => int|string]
 *
 *   user.created            Inscription locale réussie (AuthController).
 *                           Payload : array $newUser
 *
 *   settings.updated        Sauvegarde des paramètres admin (AdminController).
 *                           Payload : array $data
 *
 * Les listeners sont exécutés de façon synchrone, dans l'ordre d'enregistrement.
 * Une exception levée dans un listener est loguée mais n'interrompt ni le
 * dispatch des autres listeners ni le flow applicatif.
 */
class EventEmitter
{
    /**
     * @var array<string, callable[]>
     */
    private static array $listeners = [];

    /**
     * Enregistre un listener pour un événement donné.
     *
     * @param string   $event    Nom de l'événement (ex: 'user.created')
     * @param callable $callback Fonction à exécuter
     */
    public static function on(string $event, callable $callback): void
    {
        if (!isset(self::$listeners[$event])) {
            self::$listeners[$event] = [];
        }
        self::$listeners[$event][] = $callback;
    }

    /**
     * Enregistre un listener qui ne sera exécuté qu'une seule fois,
     * puis automatiquement désenregistré.
     */
    public static function once(string $event, callable $callback): void
    {
        $wrapper = null;
        $wrapper = function (mixed $data = null) use ($event, $callback, &$wrapper) {
            self::off($event, $wrapper);
            $callback($data);
        };
        self::on($event, $wrapper);
    }

    /**
     * Désenregistre un listener précédemment enregistré.
     * La comparaison est stricte (===) : il faut passer exactement la même
     * référence de callable que celle utilisée lors de on()/once().
     */
    public static function off(string $event, callable $callback): void
    {
        if (empty(self::$listeners[$event])) {
            return;
        }
        self::$listeners[$event] = array_values(array_filter(
            self::$listeners[$event],
            fn($listener) => $listener !== $callback
        ));
    }

    /**
     * Déclenche un événement et appelle tous ses listeners de manière synchrone.
     * Chaque listener est exécuté dans un bloc try/catch pour éviter qu'une
     * exception dans l'un d'eux n'interrompe l'exécution des autres ou du core.
     *
     * @param string $event Nom de l'événement
     * @param mixed  $data  Données associées à l'événement
     */
    public static function emit(string $event, mixed $data = null): void
    {
        if (empty(self::$listeners[$event])) {
            return;
        }

        // Snapshot pour autoriser les listeners à modifier la liste pendant l'émission
        // (notamment once() qui se désenregistre).
        $snapshot = self::$listeners[$event];

        foreach ($snapshot as $callback) {
            try {
                $callback($data);
            } catch (\Throwable $e) {
                // Enregistre l'erreur mais ne bloque pas la suite
                Logger::error("Erreur dans le listener de l'événement '{$event}'", [
                    'exception' => $e->getMessage(),
                ]);
            }
        }
    }
}
