-- ============================================================
-- Community Polling Platform - Schéma de base de données
-- Import: sélectionner la base dans phpMyAdmin avant d'importer
-- Local: community_polling | Production: tai_etu_selim_bourguiba
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- Nettoyage des tables existantes
DROP TABLE IF EXISTS `event_tags`, `poll_tags`, `reports`, `status_history`, `notifications`, `comments`, `rsvps`, `invitations`, `votes`, `options`, `polls`, `events`, `allowed_transitions`, `tags`, `categories`, `users`, `roles`;

-- 1. ROLES
CREATE TABLE `roles` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE,
    `description` VARCHAR(255) DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'admin', 'Accès complet : gestion utilisateurs, modération, configuration'),
(2, 'organizer', 'Gestion des workflows et organisation d\'événements/sondages'),
(3, 'participant', 'Participation aux sondages et événements'),
(4, 'registered', 'Utilisateur inscrit : création et gestion de son propre contenu');

-- 2. USERS
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `first_name` VARCHAR(100) DEFAULT NULL,
    `last_name` VARCHAR(100) DEFAULT NULL,
    `avatar_url` VARCHAR(500) DEFAULT NULL,
    `bio` TEXT DEFAULT NULL,
    `role_id` INT UNSIGNED NOT NULL DEFAULT 4,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. CATEGORIES
CREATE TABLE `categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `description` VARCHAR(255) DEFAULT NULL,
    `color` VARCHAR(7) DEFAULT '#818cf8',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `categories` (`name`, `description`, `color`) VALUES
('Général', 'Sondages généraux', '#818cf8'),
('Technologie', 'Sondages liés à la tech', '#06b6d4'),
('Éducation', 'Sujets académiques et pédagogiques', '#34d399'),
('Divertissement', 'Sondages loisirs et culture', '#fbbf24'),
('Communauté', 'Décisions et retours communautaires', '#fb7185');

-- 4. TAGS
CREATE TABLE `tags` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `tags` (`name`) VALUES ('urgent'), ('feedback'), ('vote'), ('discussion'), ('anonyme'), ('public'), ('privé');

-- 5. EVENTS
CREATE TABLE `events` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `location` VARCHAR(255) DEFAULT NULL,
    `start_date` DATETIME DEFAULT NULL,
    `end_date` DATETIME DEFAULT NULL,
    `status` ENUM('draft','published','ongoing','completed','cancelled') NOT NULL DEFAULT 'draft',
    `category_id` INT UNSIGNED DEFAULT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_events_status` (`status`),
    INDEX `idx_events_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. POLLS
CREATE TABLE `polls` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `status` ENUM('draft','published','closed','archived') NOT NULL DEFAULT 'draft',
    `poll_type` ENUM('single_choice','multiple_choice') NOT NULL DEFAULT 'single_choice',
    `is_anonymous` TINYINT(1) NOT NULL DEFAULT 0,
    `max_votes_per_user` INT UNSIGNED DEFAULT 1,
    `start_date` DATETIME DEFAULT NULL,
    `end_date` DATETIME DEFAULT NULL,
    `category_id` INT UNSIGNED DEFAULT NULL,
    `event_id` INT UNSIGNED DEFAULT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_polls_status` (`status`),
    INDEX `idx_polls_created_by` (`created_by`),
    INDEX `idx_polls_category` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. OPTIONS
CREATE TABLE `options` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `poll_id` INT UNSIGNED NOT NULL,
    `label` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `sort_order` INT UNSIGNED DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`poll_id`) REFERENCES `polls`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. VOTES
CREATE TABLE `votes` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `poll_id` INT UNSIGNED NOT NULL,
    `option_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_vote` (`poll_id`, `option_id`, `user_id`),
    FOREIGN KEY (`poll_id`) REFERENCES `polls`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`option_id`) REFERENCES `options`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_votes_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. INVITATIONS
CREATE TABLE `invitations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `poll_id` INT UNSIGNED DEFAULT NULL,
    `event_id` INT UNSIGNED DEFAULT NULL,
    `sender_id` INT UNSIGNED NOT NULL,
    `recipient_id` INT UNSIGNED NOT NULL,
    `status` ENUM('pending','accepted','declined') NOT NULL DEFAULT 'pending',
    `message` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`poll_id`) REFERENCES `polls`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`recipient_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. RSVPS
CREATE TABLE `rsvps` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `event_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `response` ENUM('going','maybe','not_going') NOT NULL DEFAULT 'going',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_rsvp` (`event_id`, `user_id`),
    FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. COMMENTS
CREATE TABLE `comments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `poll_id` INT UNSIGNED DEFAULT NULL,
    `event_id` INT UNSIGNED DEFAULT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `content` TEXT NOT NULL,
    `is_moderated` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`poll_id`) REFERENCES `polls`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_comments_poll` (`poll_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. POLL TAGS
CREATE TABLE `poll_tags` (
    `poll_id` INT UNSIGNED NOT NULL,
    `tag_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`poll_id`, `tag_id`),
    FOREIGN KEY (`poll_id`) REFERENCES `polls`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`tag_id`) REFERENCES `tags`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `event_tags` (
    `event_id` INT UNSIGNED NOT NULL,
    `tag_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`event_id`, `tag_id`),
    FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`tag_id`) REFERENCES `tags`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 13. NOTIFICATIONS
CREATE TABLE `notifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `type` ENUM('invitation','vote','comment','status_change','moderation','system') NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `link` VARCHAR(500) DEFAULT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_notif_user_read` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 14. STATUS HISTORY
CREATE TABLE `status_history` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `entity_type` ENUM('poll','event','invitation') NOT NULL,
    `entity_id` INT UNSIGNED NOT NULL,
    `old_status` VARCHAR(50) NOT NULL,
    `new_status` VARCHAR(50) NOT NULL,
    `changed_by` INT UNSIGNED NOT NULL,
    `reason` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`changed_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_entity` (`entity_type`, `entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 15. REPORTS
CREATE TABLE `reports` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `reporter_id` INT UNSIGNED NOT NULL,
    `entity_type` ENUM('poll','event','comment') NOT NULL,
    `entity_id` INT UNSIGNED NOT NULL,
    `reason` TEXT NOT NULL,
    `status` ENUM('pending','reviewed','resolved','dismissed') NOT NULL DEFAULT 'pending',
    `resolved_by` INT UNSIGNED DEFAULT NULL,
    `resolution_note` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`reporter_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`resolved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_reports_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 16. ALLOWED TRANSITIONS (workflow rules)
CREATE TABLE `allowed_transitions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `entity_type` ENUM('poll','event','invitation') NOT NULL,
    `from_status` VARCHAR(50) NOT NULL,
    `to_status` VARCHAR(50) NOT NULL,
    `required_role` VARCHAR(50) DEFAULT NULL,
    UNIQUE KEY `unique_transition` (`entity_type`, `from_status`, `to_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Poll: brouillon -> publié -> clôturé -> archivé
INSERT INTO `allowed_transitions` (`entity_type`, `from_status`, `to_status`, `required_role`) VALUES
('poll', 'draft', 'published', NULL),
('poll', 'published', 'closed', NULL),
('poll', 'closed', 'archived', NULL),
('poll', 'published', 'draft', NULL),
('poll', 'closed', 'published', 'admin');

-- Event: brouillon -> publié -> en cours -> terminé/annulé
INSERT INTO `allowed_transitions` (`entity_type`, `from_status`, `to_status`, `required_role`) VALUES
('event', 'draft', 'published', NULL),
('event', 'published', 'ongoing', NULL),
('event', 'ongoing', 'completed', NULL),
('event', 'published', 'cancelled', NULL),
('event', 'ongoing', 'cancelled', NULL),
('event', 'published', 'draft', NULL);

-- Invitation: en attente -> acceptée/refusée
INSERT INTO `allowed_transitions` (`entity_type`, `from_status`, `to_status`, `required_role`) VALUES
('invitation', 'pending', 'accepted', NULL),
('invitation', 'pending', 'declined', NULL);

-- ============================================================
-- COMPTES DE DEMONSTRATION
-- ============================================================
INSERT INTO `users` (`username`, `email`, `password_hash`, `first_name`, `last_name`, `role_id`) VALUES
('admin',       'admin@community-polling.local',       '$2b$12$/fVgLV2.KZEc00w6qTMApekSYujBQrXVFJ0VRkAJQTPZA1WilK9wi', 'Admin', 'Système', 1),
('organizer',   'organizer@community-polling.local',   '$2b$12$LgkoM1LOzhDjuLrRsxeYu.nhQy/dQ6bdX2j1eHUQZBCSVb1j774ny', 'Orga', 'Test', 2),
('participant', 'participant@community-polling.local', '$2b$12$f0X09ux44M9v5Zr3vBiXIed4PRaI21HpkHYiEEHHB0GE33gFTcmFC', 'Parti', 'Test', 3),
('user',        'user@community-polling.local',        '$2b$12$E/s6P2qQQfpi1CO11FZVYeZt3S8/23EZGMZm2a2/FdabCKDb/UMuq', 'Utilisateur', 'Test', 4);

-- Sondage de démonstration
INSERT INTO `polls` (`title`, `description`, `status`, `poll_type`, `category_id`, `created_by`) VALUES
('Quel langage préférez-vous ?', 'Votez pour votre langage de programmation préféré.', 'published', 'single_choice', 2, 1);
SET @poll1 = LAST_INSERT_ID();
INSERT INTO `options` (`poll_id`, `label`, `sort_order`) VALUES
(@poll1, 'Python', 0), (@poll1, 'JavaScript', 1), (@poll1, 'PHP', 2), (@poll1, 'Java', 3), (@poll1, 'Rust', 4);

INSERT INTO `polls` (`title`, `description`, `status`, `poll_type`, `category_id`, `created_by`) VALUES
('Meilleur jour pour les réunions ?', 'Choisissez le jour idéal pour nos réunions hebdomadaires.', 'published', 'single_choice', 1, 2);
SET @poll2 = LAST_INSERT_ID();
INSERT INTO `options` (`poll_id`, `label`, `sort_order`) VALUES
(@poll2, 'Lundi', 0), (@poll2, 'Mercredi', 1), (@poll2, 'Vendredi', 2);

COMMIT;
