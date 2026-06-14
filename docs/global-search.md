# Injection de résultats dans la Recherche Globale

KronoCore intègre une barre de recherche globale (accessible via la topbar ou avec `Ctrl+K`). Cette recherche est conçue pour être "Deep Search" et peut agréger des résultats provenant directement de votre base de données métier (ex: Actes administratifs, Dossiers RH, Factures, etc.).

Pour injecter vos propres résultats sans modifier le cœur de KronoCore, vous devez utiliser le système d'événements interne (`EventEmitter`).

## Comment ça marche ?

À chaque fois que l'utilisateur tape une recherche, le contrôleur `SearchController` déclenche l'événement `search.global`. 
Votre module peut "écouter" cet événement et ajouter ses propres résultats à l'objet `$context->results`.

### Étape 1 : S'abonner à l'événement

Vous devez déclarer votre écouteur lors du chargement de votre module. Le meilleur endroit pour le faire est dans le fichier `bootstrap.php` de votre module (`app/module/bootstrap.php`).

### Étape 2 : Ajouter des résultats

L'objet `$context` passé à votre écouteur contient deux propriétés :
- `$context->query` (string) : Le texte tapé par l'utilisateur (en minuscules).
- `$context->results` (array) : Le tableau contenant tous les résultats.

Vous devez ajouter un tableau associatif pour chaque résultat avec le format suivant :
```php
[
    'label'    => 'Titre affiché',
    'href'     => url('/chemin/vers/la/page'),
    'icon'     => 'bi-nom-de-l-icone', // Optionnel, par défaut bi-file-earmark
    'category' => 'Nom de votre module ou catégorie' // Permet de grouper les résultats
]
```

## Exemple Pratique : Recherche d'Actes Administratifs

Voici un exemple complet que vous pouvez placer dans `app/module/bootstrap.php` pour un module gérant des actes :

```php
<?php

use Krono\Core\EventEmitter;
use Krono\Core\Session;
use Krono\Core\Database;

// ... autre code de bootstrap ...

/**
 * Hook pour la recherche globale
 */
EventEmitter::on('search.global', function ($context) {
    
    // 1. Vérification des permissions
    // On ne cherche des actes que si l'utilisateur a le droit de les voir
    if (!Session::hasPermission('actes.view')) {
        return;
    }

    $query = $context->query;
    $db = Database::getInstance();
    
    // 2. Requête en base de données (sécurisée)
    // On cherche les actes dont le titre contient la requête
    $likeQuery = '%' . $query . '%';
    $stmt = $db->query(
        "SELECT id, titre, numero FROM module_actes WHERE titre LIKE :q LIMIT 5",
        ['q' => $likeQuery]
    );

    // 3. Injection des résultats
    foreach ($stmt->fetchAll() as $acte) {
        $context->results[] = [
            'label'    => $acte['numero'] . ' - ' . $acte['titre'],
            'href'     => url('/actes/details/' . $acte['id']),
            'icon'     => 'bi-file-text', // Icône Bootstrap
            'category' => 'Actes Administratifs' // Titre du groupe dans la recherche
        ];
    }
});
```

## Bonnes pratiques

1.  **Performances** : N'oubliez pas d'utiliser un `LIMIT` dans vos requêtes SQL (ex: `LIMIT 5`). La recherche est appelée à chaque frappe de clavier, elle doit rester très rapide.
2.  **Permissions** : Utilisez toujours `Session::hasPermission('votre_permission')` avant d'exécuter la requête pour éviter les fuites de données.
3.  **Sécurité** : Utilisez des requêtes préparées avec paramètres (`:q`) via l'instance de base de données.
4.  **Catégories** : Utilisez un nom de catégorie cohérent et clair (le nom de votre module ou de l'entité recherchée) pour regrouper visuellement les résultats dans l'interface.
