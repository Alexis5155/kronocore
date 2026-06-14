-- Migration 001 : Schéma complet de l'application KronoCore

CREATE TABLE IF NOT EXISTS `{PREFIX}roles` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`         VARCHAR(50)  NOT NULL UNIQUE,
    `display_name` VARCHAR(100) NOT NULL,
    `description`  VARCHAR(255) NULL,
    `is_system`    TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `{PREFIX}roles` (`id`, `name`, `display_name`, `is_system`) VALUES
    (1, 'super_admin', 'Super-Administrateur', 1),
    (2, 'admin',       'Administrateur',       1),
    (3, 'user',        'Utilisateur',          1);

CREATE TABLE IF NOT EXISTS `{PREFIX}permissions` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`         VARCHAR(100) NOT NULL UNIQUE,
    `display_name` VARCHAR(100) NOT NULL,
    `description`  VARCHAR(255) NULL,
    `parent_key`   VARCHAR(100) NULL,
    `module`       VARCHAR(50)  NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `{PREFIX}permissions` (`name`, `display_name`, `description`, `module`) VALUES
    ('roles.manage',    'Gérer les rôles et permissions', NULL, 'Système'),
    ('settings.manage', 'Gérer les paramètres globaux',   NULL, 'Système'),
    ('updates.manage',  'Gérer les mises à jour',         NULL, 'Système'),
    ('logs.view',       'Consulter le journal système',   NULL, 'Système'),
    ('users.view',      'Voir les utilisateurs',          NULL, 'Utilisateurs'),
    ('users.create',    'Créer un utilisateur',           NULL, 'Utilisateurs'),
    ('users.edit',      'Modifier un utilisateur',        NULL, 'Utilisateurs'),
    ('users.delete',    'Supprimer un utilisateur',       NULL, 'Utilisateurs'),
    ('users.approuve',  'Approuver les inscriptions',     NULL, 'Utilisateurs');

CREATE TABLE IF NOT EXISTS `{PREFIX}role_permissions` (
    `role_id`       INT UNSIGNED NOT NULL,
    `permission_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`role_id`, `permission_id`),
    FOREIGN KEY (`role_id`) REFERENCES `{PREFIX}roles`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`permission_id`) REFERENCES `{PREFIX}permissions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `{PREFIX}role_permissions` (`role_id`, `permission_id`)
SELECT 1, id FROM `{PREFIX}permissions`;

INSERT IGNORE INTO `{PREFIX}role_permissions` (`role_id`, `permission_id`)
SELECT 2, id FROM `{PREFIX}permissions` WHERE `name` NOT IN ('roles.manage', 'updates.manage');

CREATE TABLE IF NOT EXISTS `{PREFIX}services` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `parent_id`   INT UNSIGNED NULL,
    `name`        VARCHAR(150) NOT NULL,
    `description` TEXT         NULL,
    `order_index` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_services_parent` FOREIGN KEY (`parent_id`) REFERENCES `{PREFIX}services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `{PREFIX}users` (
    `id`                      INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `nom`                     VARCHAR(100)     NOT NULL,
    `prenom`                  VARCHAR(100)     NOT NULL,
    `email`                   VARCHAR(255)     NOT NULL UNIQUE,
    `password`                VARCHAR(255)     NOT NULL,
    `role_id`                 INT UNSIGNED     NOT NULL,
    `theme`                   ENUM('system', 'light', 'dark') NOT NULL DEFAULT 'system',
    `status`                  ENUM('verification_mail', 'attente_validation', 'actif', 'desactive') NOT NULL DEFAULT 'verification_mail',
    `service_id`              INT UNSIGNED     NULL,
    `force_logout`            TINYINT(1)       NOT NULL DEFAULT 0,
    `verification_token`      VARCHAR(255)     NULL,
    `remember_token`          VARCHAR(255)     NULL,
    `reset_token`             VARCHAR(255)     NULL,
    `reset_token_expires_at`  DATETIME         NULL,
    `last_login_at`           DATETIME         NULL,
    `created_at`              DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`              DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_email`         (`email`),
    INDEX `idx_status`        (`status`),
    CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `{PREFIX}roles`(`id`),
    CONSTRAINT `fk_users_service` FOREIGN KEY (`service_id`) REFERENCES `{PREFIX}services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `{PREFIX}settings` (
    `setting_key`   VARCHAR(100)  NOT NULL,
    `setting_value` TEXT          NULL,
    `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `{PREFIX}settings` (`setting_key`, `setting_value`) VALUES
    ('registration',    '1'),
    ('manual_approval', '0'),
    ('mail_from',       ''),
    ('mail_from_name',  ''),
    ('primary_color',   '#3b5fc0');

CREATE TABLE IF NOT EXISTS `{PREFIX}logs` (
    `id`         BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `level`      ENUM('debug','info','warning','error') NOT NULL DEFAULT 'info',
    `message`    TEXT             NOT NULL,
    `context`    JSON             NULL,
    `created_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_level`      (`level`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `{PREFIX}notifications` (
    `id`         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id`    INT UNSIGNED NULL DEFAULT NULL COMMENT 'NULL = notification globale',
    `level`      ENUM('info', 'success', 'warning', 'error') NOT NULL DEFAULT 'info',
    `title`      VARCHAR(255) NULL,
    `message`    TEXT NOT NULL,
    `link`       VARCHAR(500) NULL DEFAULT NULL,
    `url`        VARCHAR(500) NULL DEFAULT NULL,
    `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
    `read_at`    DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `{PREFIX}users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX `idx_notif_user_read` ON `{PREFIX}notifications` (`user_id`, `is_read`);
CREATE INDEX `idx_notif_created` ON `{PREFIX}notifications` (`created_at`);
CREATE INDEX `idx_notif_user_unread_recent` ON `{PREFIX}notifications` (`user_id`, `read_at`, `created_at`);

CREATE TABLE IF NOT EXISTS `{PREFIX}files` (
  `uuid`          VARCHAR(36) NOT NULL PRIMARY KEY,
  `original_name` VARCHAR(255) NOT NULL,
  `mime_type`     VARCHAR(100) NOT NULL,
  `extension`     VARCHAR(10) NOT NULL,
  `size`          INT NOT NULL,
  `module`        VARCHAR(50) NOT NULL,
  `uploaded_by`   INT UNSIGNED DEFAULT NULL,
  `created_at`    DATETIME NOT NULL,
  CONSTRAINT `fk_krono_files_uploaded_by` FOREIGN KEY (`uploaded_by`) REFERENCES `{PREFIX}users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `{PREFIX}migrations` (
    `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `migration_name` VARCHAR(255) NOT NULL UNIQUE,
    `applied_at`     DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `{PREFIX}updates` (
    `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `update_type`  VARCHAR(50) NOT NULL DEFAULT 'core',
    `from_version` VARCHAR(20) NOT NULL,
    `to_version`   VARCHAR(20) NOT NULL,
    `applied_at`   DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
