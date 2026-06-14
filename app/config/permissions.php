<?php
declare(strict_types=1);

/**
 * Source de vérité des permissions de KronoCore.
 *
 * Ce fichier sert à deux fins :
 *  1. Construire le manifest envoyé à KronoConnect (liste des permissions déclarées).
 *  2. Alimenter PermissionService::getAllPermissions() pour les vues et contrôleurs.
 *
 * Les tables krono_permissions / krono_role_permissions restent la référence
 * pour le mode auth local (RBAC base de données). Ce fichier les complète
 * sans les remplacer.
 *
 * Le module applicatif actif ajoute ses propres permissions dans son
 * `app/module/module.json` sous la clé "permissions" — fusionnées au runtime
 * par PermissionService::getAllPermissions() via ModuleLoader::permissions().
 */

return [

    'Administration' => [
        [
            'key'         => 'admin.access',
            'label'       => 'Accès au panel admin',
            'description' => 'Permet d\'accéder au panel d\'administration de KronoCore.',
        ],
        [
            'key'         => 'settings.manage',
            'label'       => 'Gérer les paramètres',
            'description' => 'Accès aux paramètres globaux de KronoCore (email, BDD, KC…).',
        ],
        [
            'key'         => 'updates.manage',
            'label'       => 'Gérer les mises à jour',
            'description' => 'Permet de vérifier et d\'appliquer les mises à jour de KronoCore.',
        ],
        [
            'key'         => 'logs.view',
            'label'       => 'Consulter le journal',
            'description' => 'Permet de consulter le journal d\'activité et les événements système.',
        ],
    ],

    'Utilisateurs' => [
        [
            'key'         => 'users.view',
            'label'       => 'Voir les utilisateurs',
            'description' => 'Permet de consulter la liste des utilisateurs.',
            'off_kronoconnect' => true,
        ],
        [
            'key'         => 'users.create',
            'label'       => 'Créer un utilisateur',
            'description' => 'Autorise la création d\'un nouveau compte utilisateur.',
            'off_kronoconnect' => true,
        ],
        [
            'key'         => 'users.edit',
            'label'       => 'Modifier un utilisateur',
            'description' => 'Autorise la modification des informations d\'un utilisateur.',
            'off_kronoconnect' => true,
        ],
        [
            'key'         => 'users.delete',
            'label'       => 'Supprimer un utilisateur',
            'description' => 'Autorise la suppression définitive d\'un compte utilisateur.',
            'off_kronoconnect' => true,
        ],
        [
            'key'         => 'users.approuve',
            'label'       => 'Approuver les inscriptions',
            'description' => 'Permet de valider ou rejeter les demandes d\'inscription en attente.',
            'off_kronoconnect' => true,
        ],
    ],

    'Système' => [
        [
            'key'         => 'roles.manage',
            'label'       => 'Gérer les rôles',
            'description' => 'Permet de créer, modifier, supprimer des rôles et leurs permissions.',
            'off_kronoconnect' => true,
        ],
        [
            'key'         => 'toggle.maintenance',
            'label'       => 'Gérer le mode maintenance',
            'description' => 'Permet d\'activer/désactiver le mode maintenance et de conserver l\'accès complet.',
            'requires'    => 'settings.manage',
        ],
    ],
];
