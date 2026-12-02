<?php
/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 *
 * Copyright (c) 2026 Martin Maier
 *
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 */
declare(strict_types=1);

/**
 * Legt die Tabellen der Terminabstimmung (FI-26) an, soweit sie fehlen.
 *
 * Fuer die Release-Sitzung: Der Migrationsschritt ruft diese Funktion auf und
 * gibt log/warnings zurueck (Muster calendarFeedMigrate()). Wiederholbar,
 * veraendert keine Daten. Die Einstellungszeile polls_enabled braucht es nicht --
 * ohne Zeile gilt der Default aus FEATURES (aus).
 *
 * Steht im Update-Pfad: nur Syntax bis PHP 8.0.
 *
 * @return array{log: string[], warnings: string[]}
 */
function pollsMigrate(PDO $pdo, string $prefix): array
{
    $log = [];
    $exists = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');

    // Reihenfolge: Eltern vor Kindern (Fremdschluessel)
    $statements = [
        'polls' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `{PREFIX}polls` (
              `poll_id` int(11) NOT NULL AUTO_INCREMENT,
              `token` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
              `title` varchar(120) NOT NULL,
              `description` text DEFAULT NULL,
              `mode` enum('joint','per_group') NOT NULL,
              `type_id` int(11) DEFAULT NULL,
              `visibility` enum('none','counts') NOT NULL DEFAULT 'none',
              `expires_at` datetime NOT NULL,
              `status` enum('open','closed') NOT NULL DEFAULT 'open',
              `created_by` int(11) DEFAULT NULL,
              `created_at` datetime NOT NULL,
              `closed_at` datetime DEFAULT NULL,
              PRIMARY KEY (`poll_id`),
              UNIQUE KEY `token` (`token`),
              KEY `status_expires` (`status`, `expires_at`),
              CONSTRAINT `{PREFIX}polls_type_fk` FOREIGN KEY (`type_id`)
                  REFERENCES `{PREFIX}appointment_types` (`type_id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL,
        'poll_options' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `{PREFIX}poll_options` (
              `option_id` int(11) NOT NULL AUTO_INCREMENT,
              `poll_id` int(11) NOT NULL,
              `option_date` date NOT NULL,
              `start_time` time DEFAULT NULL,
              `end_time` time DEFAULT NULL,
              `sort_order` smallint(6) NOT NULL DEFAULT 0,
              PRIMARY KEY (`option_id`),
              KEY `poll_id` (`poll_id`),
              CONSTRAINT `{PREFIX}poll_options_poll_fk` FOREIGN KEY (`poll_id`)
                  REFERENCES `{PREFIX}polls` (`poll_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL,
        'poll_groups' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `{PREFIX}poll_groups` (
              `poll_id` int(11) NOT NULL,
              `group_id` int(11) NOT NULL,
              `group_name` varchar(100) NOT NULL,
              PRIMARY KEY (`poll_id`, `group_id`),
              KEY `group_id` (`group_id`),
              CONSTRAINT `{PREFIX}poll_groups_poll_fk` FOREIGN KEY (`poll_id`)
                  REFERENCES `{PREFIX}polls` (`poll_id`) ON DELETE CASCADE,
              CONSTRAINT `{PREFIX}poll_groups_group_fk` FOREIGN KEY (`group_id`)
                  REFERENCES `{PREFIX}member_groups` (`group_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL,
        'poll_votes' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `{PREFIX}poll_votes` (
              `vote_id` int(11) NOT NULL AUTO_INCREMENT,
              `poll_id` int(11) NOT NULL,
              `member_id` int(11) NOT NULL,
              `group_id` int(11) NOT NULL,
              `scope_group_id` int(11) NOT NULL DEFAULT 0,
              `updated_at` datetime NOT NULL,
              PRIMARY KEY (`vote_id`),
              UNIQUE KEY `poll_member_scope` (`poll_id`, `member_id`, `scope_group_id`),
              KEY `member_id` (`member_id`),
              CONSTRAINT `{PREFIX}poll_votes_poll_fk` FOREIGN KEY (`poll_id`)
                  REFERENCES `{PREFIX}polls` (`poll_id`) ON DELETE CASCADE,
              CONSTRAINT `{PREFIX}poll_votes_member_fk` FOREIGN KEY (`member_id`)
                  REFERENCES `{PREFIX}members` (`member_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL,
        'poll_vote_choices' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `{PREFIX}poll_vote_choices` (
              `vote_id` int(11) NOT NULL,
              `option_id` int(11) NOT NULL,
              PRIMARY KEY (`vote_id`, `option_id`),
              KEY `option_id` (`option_id`),
              CONSTRAINT `{PREFIX}poll_choices_vote_fk` FOREIGN KEY (`vote_id`)
                  REFERENCES `{PREFIX}poll_votes` (`vote_id`) ON DELETE CASCADE,
              CONSTRAINT `{PREFIX}poll_choices_option_fk` FOREIGN KEY (`option_id`)
                  REFERENCES `{PREFIX}poll_options` (`option_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL,
        'poll_appointments' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `{PREFIX}poll_appointments` (
              `poll_id` int(11) NOT NULL,
              `appointment_id` int(11) NOT NULL,
              `group_id` int(11) DEFAULT NULL,
              `option_id` int(11) NOT NULL,
              PRIMARY KEY (`poll_id`, `appointment_id`),
              KEY `appointment_id` (`appointment_id`),
              CONSTRAINT `{PREFIX}poll_appts_poll_fk` FOREIGN KEY (`poll_id`)
                  REFERENCES `{PREFIX}polls` (`poll_id`) ON DELETE CASCADE,
              CONSTRAINT `{PREFIX}poll_appts_appt_fk` FOREIGN KEY (`appointment_id`)
                  REFERENCES `{PREFIX}appointments` (`appointment_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL,
    ];

    foreach ($statements as $name => $sql) {
        $table = $prefix . $name;
        $exists->execute([$table]);
        if ((int) $exists->fetchColumn() > 0) {
            $log[] = "{$table} vorhanden";
            continue;
        }
        $pdo->exec(str_replace('{PREFIX}', $prefix, $sql));
        $log[] = "{$table} angelegt";
    }

    return ['log' => $log, 'warnings' => []];
}
