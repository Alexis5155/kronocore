# Créer un module métier KronoCore

Ce guide décrit **comment construire un module applicatif** pour KronoCore — de
l'arborescence minimale jusqu'aux intégrations avancées (hooks, middlewares
custom, migrations SQL, surcharge de vues).

---

## 1. Modèle mental — un seul module à la fois

KronoCore héberge **un module applicatif unique**, logé dans `app/module/`,
exposé sous le namespace `Module\`. Le module incarne le métier (ex :
délibérations, ressources humaines, gestion électorale) ; le core fournit
l'authentification, la session, le routing, la base de données, les
permissions, et la coquille UI.

> Si vous voulez plusieurs modules sur la même installation, **séparez-les en
> autant d'instances KronoCore distinctes** plutôt que de tenter du
> multi-tenant : c'est la voie supportée.

Le module est **autonome** : son code, ses vues, ses routes, ses migrations,
ses middlewares vivent dans `app/module/`. Il **ne touche jamais** un fichier
du core.

---

## 2. Arborescence

```
app/module/
├── module.json           # OBLIGATOIRE — métadonnées + intégrations déclaratives
├── bootstrap.php         # Optionnel — point d'entrée (listeners, init services)
├── routes.php            # Optionnel — routes propres au module
│
├── Controllers/          # Namespace : Module\Controllers
│   └── DashboardController.php
│
├── Models/               # Namespace : Module\Models
│   └── DeliberationModel.php
│
├── Middleware/           # Namespace : Module\Middleware
│   └── ActesAccess.php
│
├── Services/             # Namespace : Module\Services
│   └── DeliberationExporter.php
│
├── Core/                 # Namespace : Module\Core (utilitaires libres)
│
├── Views/                # Surcharge prioritairement app/views/
│   ├── dashboard/
│   ├── deliberations/
│   └── partials/
│
└── database/
    └── migrations/       # Fichiers .sql appliqués via Migration::run()
        └── 2026_05_01_000000_create_deliberations.sql
```

L'autoloader connaît déjà tous ces namespaces — aucune configuration
supplémentaire à faire. Référence : [app/core/AutoLoader.php](../app/core/AutoLoader.php).

---

## 3. `module.json` — la déclaration du module

C'est le **seul fichier obligatoire**. KronoCore le lit au démarrage via
`ModuleLoader::init()` (voir [app/core/ModuleLoader.php](../app/core/ModuleLoader.php)).

### Schéma complet

```json
{
  "name":               "KronoActes",
  "version":            "1.2.0",
  "requires_kronocore": ">=1.0.0",
  "description":        "Gestion des délibérations et actes administratifs.",
  "icon":               "bi-file-earmark-text-fill",
  "primary_color":      "#3b5fc0",

  "sidebar": [
    { "section": "Délibérations" },
    {
      "href":       "/actes",
      "icon":       "bi-file-text",
      "label":      "Toutes les délibérations",
      "permission": "actes.read"
    },
    {
      "href":       "/actes/create",
      "icon":       "bi-plus-circle",
      "label":      "Nouvelle délibération",
      "permission": "actes.create",
      "badge":      "Nouveau"
    }
  ],

  "permissions": [
    { "key": "actes.read",   "label": "Lire les actes",      "description": "Consulter les délibérations." },
    { "key": "actes.create", "label": "Créer un acte",       "description": "Saisir une nouvelle délibération." },
    { "key": "actes.publish","label": "Publier un acte",     "description": "Mettre en ligne une délibération validée." }
  ],

  "middlewares": {
    "actes.access": "Module\\Middleware\\ActesAccess",
    "role-elu":     "Krono\\Middleware\\RoleMiddleware:elu"
  },

  "migrations": "database/migrations",

  "features": [
    {
      "icon":        "bi-shield-check",
      "title":       "Signature électronique",
      "description": "Signez vos actes au format eIDAS."
    }
  ],

  "install": {
    "db_name":           "kronocore",
    "kronoconnect_step": true
  }
}
```

### Référence des clés

| Clé | Obligatoire | Effet |
|---|---|---|
| `name` | oui | Nom affichable du module. Sert aussi de clé `module` dans `PermissionService::getAllPermissions()`. |
| `version` | oui | Version SemVer du module. |
| `requires_kronocore` | non | Contrainte de compatibilité (`>=1.0.0`, `^1.2`, `~1.2.3`, `1.0.0`, `*`). Si non satisfaite → module rejeté, `ModuleLoader::error()` documente la raison. |
| `description` / `icon` / `primary_color` | non | Métadonnées d'affichage (page d'accueil, pied de page, thème). |
| `sidebar` | non | Liste d'entrées injectées dans la sidebar principale. Une entrée `{ "section": "..." }` rend un titre de section ; sinon `{href, icon, label, permission?, badge?}`. La clé `permission` masque l'entrée si l'utilisateur ne l'a pas. |
| `permissions` | non | Permissions exposées par le module. Fusionnées avec celles du core par `PermissionService::getAllPermissions()` puis envoyées à KronoConnect via le manifest SSO. |
| `middlewares` | non | Map `nom → FQCN` (avec paramètre optionnel `Classe:param`). Enregistrée dans le registre statique du Router au boot ; les routes peuvent ensuite y faire référence par nom. |
| `migrations` | non | Chemin **relatif au dossier du module** vers un dossier de fichiers `.sql`. Ajouté à `Migration::registerPath()` ; les fichiers sont appliqués par l'admin via le bouton « Exécuter les migrations » des paramètres. |
| `features` | non | Cartes affichées sur la page d'accueil publique (avant login). |
| `install` | non | Hints pour l'installeur (`install/install.php`) — nom de base par défaut, activation de l'étape KronoConnect. |

> **Compatibilité version.** La contrainte `requires_kronocore` est validée par
> un parser SemVer minimaliste maison (`ModuleLoader::satisfiesCoreVersion()`).
> Pas de Composer ici — on supporte `>=`, `<=`, `>`, `<`, `=`, `!=`, `^`, `~`,
> et l'égalité brute. La version du core vient de `app/config/app.php` (clé
> `version`).

---

## 4. Cycle de vie au démarrage

Lorsqu'une requête arrive, voici ce qui se passe dans `index.php` :

```
1. Autoloader + helpers
2. Handlers d'erreurs globaux        (set_error_handler / set_exception_handler)
3. Security headers + Session
4. ModuleLoader::init()
     a. Parse module.json + valide name / version / requires_kronocore
     b. Enregistre les middlewares déclarés (Router::registerMiddleware)
     c. Enregistre les dossiers de migrations (Migration::registerPath)
     d. Exécute bootstrap.php du module (si présent)
     e. Émet le hook  module.loaded
5. EventEmitter::emit('app.boot', [])
6. Router instancié → routes.php du core (qui inclut routes.php du module en premier)
7. Router::dispatch()
     a. emit  request.before
     b. middlewares puis contrôleur
     c. emit  request.after  (dans finally — toujours)
```

**Ordre important.** Les routes du module sont chargées **avant** celles du
core (cf. [app/config/routes.php:15](../app/config/routes.php#L15)). Première
correspondance gagne — un module peut donc **surcharger une route core** en
redéclarant exactement la même URI.

---

## 5. `bootstrap.php` — point d'entrée du module

Optionnel. C'est l'endroit pour brancher des listeners d'événements, instancier
des services, ou enregistrer dynamiquement des middlewares.

```php
<?php
declare(strict_types=1);

use Krono\Core\EventEmitter;
use Krono\Core\Logger;

// Audit log à chaque connexion
EventEmitter::on('user.login', function (array $user) {
    Logger::info('Connexion utilisateur', ['email' => $user['email']]);
});

// Recalcule un cache métier dès qu'une délibération est sauvée
EventEmitter::on('model.saved', function (array $payload) {
    if ($payload['table'] !== 'deliberations') return;
    \Module\Services\DeliberationCache::invalidate((int) $payload['id']);
});

// Hook de fin de boot : préchauffer des données
EventEmitter::once('app.boot', function () {
    \Module\Services\Counters::warmup();
});
```

Ce fichier est exécuté à l'intérieur d'un try/catch : une exception y est
loguée mais **ne casse pas le bootstrap du core**. C'est protégé par design
pour qu'un bug module ne mette pas l'app à terre.

---

## 6. `routes.php` — déclaration des routes

Le fichier reçoit le router via la variable `$router` (injectée par
`ModuleLoader::loadRoutes()`).

```php
<?php
declare(strict_types=1);

use Module\Controllers\DeliberationController;
use Module\Controllers\DashboardController;

/** @var \Krono\Core\Router $router */

// Zone authentifiée
$router->group(['prefix' => '', 'middleware' => ['auth']], function ($router) {

    // Surcharge volontaire de la route core /dashboard
    $router->get('/',          [DashboardController::class, 'index']);
    $router->get('/dashboard', [DashboardController::class, 'index']);

    // Zone métier — middleware custom déclaré dans module.json
    $router->group(['prefix' => '/actes', 'middleware' => ['actes.access']], function ($router) {
        $router->get('/',                 [DeliberationController::class, 'index']);
        $router->get('/create',           [DeliberationController::class, 'create']);
        $router->post('/create',          [DeliberationController::class, 'store']);
        $router->get('/{id}',             [DeliberationController::class, 'show']);
        $router->get('/{id}/edit',        [DeliberationController::class, 'edit']);
        $router->post('/{id}/edit',       [DeliberationController::class, 'update']);
        $router->post('/{id}/publish',    [DeliberationController::class, 'publish']);
        $router->post('/{id}/delete',     [DeliberationController::class, 'delete']);
    });
});
```

**Conventions :**
- Paramètres d'URL : `{id}`, `{slug}` → passés positionnellement à la méthode.
- Méthodes HTTP : `get`, `post`, `put`, `delete` (PUT/DELETE simulés via
  `POST + _method`).
- Groupes : préfixes et middlewares concaténés en cascade.

---

## 7. Controllers — héritent de `BaseController`

```php
<?php
declare(strict_types=1);

namespace Module\Controllers;

use Krono\Controllers\BaseController;
use Module\Models\DeliberationModel;

class DeliberationController extends BaseController
{
    public function index(): void
    {
        $this->requirePermission('actes.read');

        $items = (new DeliberationModel())->all('date_seance', 'DESC');

        $this->render('deliberations/index', [
            'pageTitle' => 'Délibérations',
            'items'     => $items,
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('actes.create');

        $model = new DeliberationModel();
        $id = $model->create([
            'titre'      => $this->getPost('titre'),
            'contenu'    => $this->getPost('contenu'),
            'date_seance'=> $this->getPost('date_seance'),
        ]);

        $this->redirect("/actes/{$id}", ['success' => 'Délibération créée.']);
    }

    public function delete(int $id): void
    {
        $this->requirePermission('actes.publish');

        if ((new DeliberationModel())->delete($id)) {
            return $this->json(['ok' => true]);
        }
        $this->json(['ok' => false], 404, 'Introuvable.');
    }
}
```

**API de `BaseController` à connaître** ([app/controllers/BaseController.php](../app/controllers/BaseController.php)) :

| Méthode | Rôle |
|---|---|
| `render($view, $data, $layout)` | Rend une vue dans un layout. Injecte automatiquement flash, currentUser, settings. |
| `json($data, $status, $message)` | Réponse JSON. Encapsule dans `{success, data, message}` sauf si `$data` a déjà une forme API connue. |
| `redirect($url, $flash)` | Redirection + flash messages. |
| `requireAuth()` | 401 ou redirect login si non connecté. |
| `requirePermission($key)` | 403 si la permission manque. |
| `abort($code, $message)` | Délègue à `ErrorController` — 404 / 403 / 500 cohérents partout. |
| `getPost($key, $default)` / `getGet($key, $default)` | Accès sûr aux superglobales. |
| `isPost()` / `isGet()` | Helpers. |

---

## 8. Models — héritent de `BaseModel`

```php
<?php
declare(strict_types=1);

namespace Module\Models;

use Krono\Models\BaseModel;

class DeliberationModel extends BaseModel
{
    protected string $table      = 'deliberations';
    protected string $primaryKey = 'id';
    protected array  $fillable   = ['titre', 'contenu', 'date_seance', 'status'];

    public function publishedThisYear(): array
    {
        return $this->query(
            "SELECT * FROM `{$this->table}`
              WHERE status = 'published' AND YEAR(date_seance) = YEAR(NOW())
              ORDER BY date_seance DESC"
        )->fetchAll();
    }
}
```

**Méthodes héritées** ([app/models/BaseModel.php](../app/models/BaseModel.php)) :
`all`, `find`, `findBy`, `where`, `count`, `create`, `update`, `delete`,
`query`, **`transaction(callable $fn)`**.

### Transactions

```php
$model = new DeliberationModel();

$model->transaction(function ($m) use ($data) {
    $id = $m->create($data);
    $m->update($id, ['slug' => 'acte-' . $id]);
    (new \Module\Models\HistoryModel())->create([
        'action' => 'create',
        'target' => $id,
    ]);
    return $id;
});
```

Commit auto si le callable retourne, rollback auto + re-throw si une exception
est levée. Le modèle est passé en argument pour faciliter le chaînage.

### Hooks de cycle de vie automatiques

Tout `create()`, `update()`, `delete()` réussi émet automatiquement
`model.saved` ou `model.deleted` (voir §11). Vos listeners (dans
`bootstrap.php`) peuvent réagir sans wrapper supplémentaire.

---

## 9. Middlewares custom

Un middleware module est une classe avec une méthode `handle(): void`.
Convention : il **redirige ou exit** s'il bloque, et **return rien** s'il
laisse passer.

```php
<?php
declare(strict_types=1);

namespace Module\Middleware;

use Krono\Core\Session;

class ActesAccess
{
    public function handle(): void
    {
        if (!Session::isLoggedIn()) {
            header('Location: ' . url('/login'));
            exit;
        }
        if (!Session::hasPermission('actes.read') && !Session::hasRole('admin', 'super_admin')) {
            http_response_code(403);
            Session::flash('error', 'Accès au module Actes refusé.');
            header('Location: ' . url('/dashboard'));
            exit;
        }
    }
}
```

**Enregistrement** — deux options :

```json
// Dans module.json (déclaratif, recommandé)
"middlewares": {
  "actes.access": "Module\\Middleware\\ActesAccess"
}
```

```php
// Dans bootstrap.php (programmatique — utile pour des middlewares paramétrés)
\Krono\Core\Router::registerMiddleware('actes.access', \Module\Middleware\ActesAccess::class);
\Krono\Core\Router::registerMiddleware('role-elu',     \Krono\Middleware\RoleMiddleware::class . ':elu');
```

Une fois enregistré, le middleware est utilisable comme nom dans n'importe
quelle route ou groupe : `['middleware' => ['actes.access']]`.

---

## 10. Vues — surcharge prioritaire

`View::render($view, ...)` cherche d'abord dans `app/module/Views/`, puis
dans `app/views/` ([app/core/View.php:60-64](../app/core/View.php#L60)).

Conséquences :
- `app/module/Views/dashboard/index.php` **remplace**
  `app/views/dashboard/index.php` automatiquement.
- Pareil pour les partials : `View::partial('header')` → cherche
  `app/module/Views/partials/header.php` en priorité.
- C'est la voie officielle pour **rebrander le dashboard**, le footer, les
  emails, sans toucher au core.

### Variables disponibles dans toutes les vues

Injectées par `BaseController::render()` et `View::render()` :

| Variable | Source |
|---|---|
| `$appConfig` | `app/config/app.php` + overrides BDD (app_name, collectivite, subtitle) |
| `$settings` | `AdminModel::getSettings()` mis en cache 300s |
| `$currentUser` | `Session::user()` |
| `$flashSuccess`, `$flashError`, `$flashWarning` | Flash messages consommés |
| `$pageTitle`, `$breadcrumb`, … | Tout ce que vous passez dans `$data` |

### Helpers utiles dans une vue

```php
<?= e($variable) ?>                  // échappement HTML
<?= csrf() ?>                        // <input type="hidden" name="csrf">
<?= url('/actes') ?>                 // URL absolue
<?= asset('img/logo.png') ?>         // /assets/img/logo.png
<?php if (can('actes.publish')): ?>  // permission check
<?= dateFormat($row['date_seance'], true) ?>
```

---

## 11. Hooks — réagir aux événements du core

Documentation exhaustive dans le docblock de
[app/core/EventEmitter.php](../app/core/EventEmitter.php). Récapitulatif :

| Hook | Quand | Payload |
|---|---|---|
| `app.boot` | Fin du bootstrap, avant le routing | `[]` |
| `request.before` | Entrée du dispatch | `['method', 'uri']` |
| `request.after` | Sortie du dispatch (toujours, même 404/500) | `['method', 'uri', 'status']` |
| `module.loaded` | Après `ModuleLoader::init()` réussi | `['name', 'version', 'meta']` |
| `user.login` | Après `Session::login()` | `array $user` |
| `user.logout` | Au début de `Session::logout()` (avant destruction) | `['id', 'email']` |
| `model.saved` | Après `BaseModel::create()` / `update()` | `['table', 'id', 'data', 'op']` (op = `'create'`\|`'update'`) |
| `model.deleted` | Après `BaseModel::delete()` | `['table', 'id']` |
| `user.created` | Inscription locale réussie | `array $newUser` |
| `settings.updated` | Sauvegarde des paramètres admin | `array $data` |

### API EventEmitter

```php
use Krono\Core\EventEmitter;

EventEmitter::on('model.saved', $callback);     // listener permanent
EventEmitter::once('app.boot', $callback);      // listener à usage unique
EventEmitter::off('user.login', $callback);     // désenregistre (===)
EventEmitter::emit('my.module.event', $data);   // émettre votre propre événement
```

**Garanties :**
- Listeners synchrones, exécutés dans l'ordre d'enregistrement.
- Une exception dans un listener est loguée mais **n'interrompt pas** les
  autres listeners ni le flow applicatif.
- `once()` se désenregistre proprement même si l'émission est en cours
  (snapshot interne).

### Définir ses propres événements

Rien à déclarer — un événement existe dès qu'on `emit()` dessus. Convention :
préfixez par votre namespace métier pour éviter les collisions :

```php
EventEmitter::emit('actes.published', ['id' => $id, 'numero' => $numero]);
```

---

## 12. Permissions — déclaration et vérification

### Déclaration

Dans `module.json`, clé `permissions` :

```json
"permissions": [
  { "key": "actes.read",   "label": "Lire les actes",   "description": "..." },
  { "key": "actes.create", "label": "Créer un acte",    "description": "..." }
]
```

Ces permissions sont :
- **Fusionnées** avec celles du core par `PermissionService::getAllPermissions()`.
- **Exposées** à KronoConnect via le manifest SSO (`/kronoconnect/manifest`).
- **Affichables** en local pour assignation aux rôles dans `/admin/roles`.

### Vérification

| Contexte | API |
|---|---|
| Controller (bloquant) | `$this->requirePermission('actes.read')` → 403 si absent |
| Controller (test) | `Session::hasPermission('actes.read')` |
| Vue | `<?php if (can('actes.read')): ?>` |
| Service / classe libre | `PermissionService::has('actes.read')` ou `PermissionService::requireAccess('actes.read')` |

> Le rôle `super_admin` court-circuite **toutes** les vérifications de
> permission — pas la peine de l'ajouter à la liste.

### Mode SSO vs local

- **Mode SSO** (`kronoconnect.enabled = true`) : les permissions de
  l'utilisateur sont fournies par KronoConnect au callback OAuth et stockées
  dans `$_SESSION['user_permissions']`.
- **Mode autonome** : les permissions sont calculées depuis la table
  `krono_role_permissions` pour le `role_id` du user, avec un cache statique
  par requête HTTP.

Côté module, **rien à faire** : `PermissionService` masque la différence.

---

## 13. Migrations SQL

### Déclaration

```json
"migrations": "database/migrations"
```

Le chemin est relatif au dossier du module. Au boot, `ModuleLoader` appelle
`Migration::registerPath(app/module/database/migrations)` ;
`Migration::status()` et `Migration::run()` scannent ensuite ce dossier en
plus de ceux du core.

### Convention de nommage

Préfixe par date triable : `YYYY_MM_DD_HHMMSS_description.sql`.

```
app/module/database/migrations/
├── 2026_05_01_000000_create_deliberations.sql
├── 2026_05_02_000000_add_status_to_deliberations.sql
└── 2026_06_10_000000_create_actes_history.sql
```

L'ordre d'exécution est l'**ordre alphabétique global** (tous chemins
confondus) — donc le préfixe date suffit à garantir un ordre déterministe
même entre migrations core et module.

### Format d'un fichier

```sql
-- 2026_05_01_000000_create_deliberations.sql

CREATE TABLE IF NOT EXISTS deliberations (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre         VARCHAR(255) NOT NULL,
    contenu       MEDIUMTEXT NOT NULL,
    date_seance   DATE NOT NULL,
    status        ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status_date (status, date_seance)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Plusieurs instructions séparées par `;` sont supportées (split naïf — pas de
procédures stockées contenant des `;` internes sans séparateur custom).

### Exécution

L'admin lance les migrations en attente via le bouton **Exécuter les
migrations** dans `/admin/settings` (route `POST /admin/migrations/run`).
Chaque migration tourne dans sa propre transaction ; en cas d'échec, rollback
et abort.

---

## 14. Activation / désactivation

KronoCore est **mono-module** par installation. « Désactiver » un module = le
retirer ou le remplacer. Trois approches :

1. **Renommer le dossier** : `app/module/` → `app/module.disabled/`. Au
   prochain boot, `ModuleLoader::init()` stocke « Aucun module détecté » dans
   `error()` et continue ; le core fonctionne seul.
2. **Vider `module.json`** : supprimer la clé `name` provoque une erreur de
   validation contrôlée, le module est ignoré.
3. **Bloquer par version** : mettre `"requires_kronocore": ">=99.0.0"` →
   incompatibilité explicite, message clair en log debug.

Pour passer d'un module à un autre, **swap le contenu de `app/module/`** —
vider la base concernée si besoin.

---

## 15. Exemple minimal de bout en bout

Le plus petit module fonctionnel possible :

### `app/module/module.json`
```json
{
  "name":               "MonModule",
  "version":            "0.1.0",
  "requires_kronocore": ">=1.0.0",
  "sidebar": [
    { "href": "/hello", "icon": "bi-emoji-smile", "label": "Hello" }
  ]
}
```

### `app/module/routes.php`
```php
<?php
use Module\Controllers\HelloController;

/** @var \Krono\Core\Router $router */
$router->group(['middleware' => ['auth']], function ($router) {
    $router->get('/hello', [HelloController::class, 'index']);
});
```

### `app/module/Controllers/HelloController.php`
```php
<?php
declare(strict_types=1);

namespace Module\Controllers;

use Krono\Controllers\BaseController;

class HelloController extends BaseController
{
    public function index(): void
    {
        $this->render('hello/index', ['pageTitle' => 'Hello']);
    }
}
```

### `app/module/Views/hello/index.php`
```php
<h1>Bonjour <?= e($currentUser['prenom']) ?></h1>
<p>Module : <?= e(\Krono\Core\ModuleLoader::get('name')) ?></p>
```

C'est tout. Connectez-vous → la sidebar montre l'entrée « Hello » →
`/hello` rend la vue. Aucun fichier du core n'a été touché.

---

## 16. Checklist avant publication

- [ ] `module.json` : `name` et `version` renseignés, `requires_kronocore`
      cohérent avec la version core ciblée.
- [ ] Toutes les permissions citées dans les `sidebar.permission` et dans les
      `requirePermission()` des contrôleurs sont **déclarées** dans la clé
      `permissions`.
- [ ] Toutes les routes sont sous un groupe `middleware: ['auth']` (sauf si
      vraiment public — type webhook).
- [ ] Les contrôleurs étendent `Krono\Controllers\BaseController`.
- [ ] Les modèles étendent `Krono\Models\BaseModel` et déclarent `$table`,
      `$primaryKey` (si ≠ id), `$fillable`.
- [ ] Les migrations sont **idempotentes** (`CREATE TABLE IF NOT EXISTS`,
      `ALTER ... ADD COLUMN IF NOT EXISTS` via test SHOW COLUMNS, etc.).
- [ ] Toute sortie utilisateur passe par `e()` dans les vues.
- [ ] Aucun `session_start()`, `header('Set-Cookie')` ou `$_SESSION =` direct
      — passer par `Session::*`.
- [ ] Aucun `echo` dans `bootstrap.php` ni dans les listeners (output avant
      les vues = headers déjà envoyés).
- [ ] Les vues spécifiques au module sont dans `app/module/Views/`, **pas**
      dans `app/views/`.
- [ ] Test en mode autonome **et** en mode SSO (`kronoconnect.enabled = true`).

---

## 17. Référence rapide — fichiers core utiles

| Sujet | Fichier |
|---|---|
| Bootstrap & cycle de requête | [index.php](../index.php) |
| Chargeur de module | [app/core/ModuleLoader.php](../app/core/ModuleLoader.php) |
| Routeur + registre middlewares | [app/core/Router.php](../app/core/Router.php) |
| Événements (hooks) | [app/core/EventEmitter.php](../app/core/EventEmitter.php) |
| Session & auth | [app/core/Session.php](../app/core/Session.php) |
| Base contrôleur | [app/controllers/BaseController.php](../app/controllers/BaseController.php) |
| Base modèle | [app/models/BaseModel.php](../app/models/BaseModel.php) |
| Vues + override module | [app/core/View.php](../app/core/View.php) |
| Migrations SQL | [app/core/Migration.php](../app/core/Migration.php) |
| Permissions (mode dual) | [app/services/PermissionService.php](../app/services/PermissionService.php) |
| Helpers globaux (`e`, `url`, `can`, `csrf`, …) | [app/core/helpers.php](../app/core/helpers.php) |
