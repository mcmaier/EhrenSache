/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 * 
 * Copyright (c) 2026 Martin Maier
 * 
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 */

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `appointments`
--

CREATE TABLE IF NOT EXISTS `{PREFIX}appointments` (
  `appointment_id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_auto_created` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`appointment_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `exceptions`
--

CREATE TABLE IF NOT EXISTS `{PREFIX}exceptions` (
  `exception_id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `exception_type` enum('absence','time_correction') NOT NULL,
  `reason` text NOT NULL,
  `requested_arrival_time` datetime DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_by` int(11) NOT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`exception_id`),
  KEY `member_id` (`member_id`),
  KEY `appointment_id` (`appointment_id`),
  KEY `created_by` (`created_by`),
  KEY `approved_by` (`approved_by`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `members`
--

CREATE TABLE IF NOT EXISTS `{PREFIX}members` (
  `member_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `surname` varchar(100) NOT NULL,
  `member_number` varchar(50) DEFAULT NULL,
  `pin_hash` varchar(255) DEFAULT NULL,
  `pin_updated_at` datetime DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `membership_dates`
--

CREATE TABLE IF NOT EXISTS `{PREFIX}membership_dates` (
  `membership_date_id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`membership_date_id`),
  KEY `idx_member_dates` (`member_id`,`start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `records`
--

CREATE TABLE IF NOT EXISTS `{PREFIX}records` (
  `record_id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `arrival_time` datetime DEFAULT NULL,
  `status` enum('present','excused') DEFAULT 'present',
  `checkin_source` enum('admin','user_totp','device_auth','auto_checkin','import','timer','station_pin','exception_request') DEFAULT 'admin',
  `source_device` varchar(100) DEFAULT NULL,
  `location_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`record_id`),
  UNIQUE KEY `unique_member_appointment` (`member_id`,`appointment_id`),
  KEY `appointment_id` (`appointment_id`),
  KEY `idx_arrival` (`arrival_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `users`
--

CREATE TABLE IF NOT EXISTS `{PREFIX}users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NULL,
  `name` varchar(100) NULL,
  `device_name` varchar(100) NULL,
  `email_verified` TINYINT(1) DEFAULT 0,
  `account_status` enum('pending', 'active', 'suspended') DEFAULT 'pending',
  `password_hash` varchar(255) NULL,
  `role` enum('admin','manager','user','device') DEFAULT 'user',
  `device_type` enum('totp_location','auth_device','kiosk') DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `member_id` int(11) DEFAULT NULL,
  `pending_member_id` INT(11) DEFAULT NULL,
  `api_token` varchar(64) DEFAULT NULL,
  `api_token_expires_at` datetime DEFAULT NULL,
  `totp_secret` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `api_token` (`api_token`),
  KEY `member_id` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Check Constraint nur hinzufügen wenn nicht vorhanden
SET @check_exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS 
    WHERE CONSTRAINT_SCHEMA = DATABASE() 
    AND TABLE_NAME = '{PREFIX}users'
    AND CONSTRAINT_NAME = '{PREFIX}check_device_email');

SET @sql = IF(@check_exists = 0,
    'ALTER TABLE `{PREFIX}users` ADD CONSTRAINT `{PREFIX}check_device_email` CHECK ((role = ''device'' AND email IS NULL) OR (role != ''device'' AND email IS NOT NULL))',
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Indizes für die Tabelle `users` bereits in CREATE TABLE definiert
-- Nur pending_member_id FK muss separat hinzugefügt werden (wegen Reihenfolge)
--
SET @sql = 'ALTER TABLE `{PREFIX}users` ADD CONSTRAINT `{PREFIX}users_ibfk_pending` FOREIGN KEY (`pending_member_id`) REFERENCES `{PREFIX}members` (`member_id`) ON DELETE SET NULL';
SET @exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = '{PREFIX}users' AND CONSTRAINT_NAME = '{PREFIX}users_ibfk_pending');
SET @prep_sql = IF(@exists = 0, @sql, 'SELECT 1');
PREPARE stmt FROM @prep_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

--
-- Constraints der Tabelle `appointments`
-- (Constraint wird nur hinzugefügt wenn nicht vorhanden, sonst stillschweigend übersprungen)
--
SET @sql = 'ALTER TABLE `{PREFIX}appointments` ADD CONSTRAINT `{PREFIX}appointments_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `{PREFIX}users` (`user_id`) ON DELETE SET NULL';
SET @constraint_exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS 
    WHERE CONSTRAINT_SCHEMA = DATABASE() 
    AND TABLE_NAME = '{PREFIX}appointments'
    AND CONSTRAINT_NAME = '{PREFIX}appointments_ibfk_1');
SET @prep_sql = IF(@constraint_exists = 0, @sql, 'SELECT 1');
PREPARE stmt FROM @prep_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

--
-- Constraints der Tabelle `exceptions`
--
SET @sql1 = 'ALTER TABLE `{PREFIX}exceptions` ADD CONSTRAINT `{PREFIX}exceptions_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `{PREFIX}members` (`member_id`) ON DELETE CASCADE';
SET @exists1 = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = '{PREFIX}exceptions' AND CONSTRAINT_NAME = '{PREFIX}exceptions_ibfk_1');
SET @prep_sql = IF(@exists1 = 0, @sql1, 'SELECT 1');
PREPARE stmt1 FROM @prep_sql;
EXECUTE stmt1;
DEALLOCATE PREPARE stmt1;

SET @sql2 = 'ALTER TABLE `{PREFIX}exceptions` ADD CONSTRAINT `{PREFIX}exceptions_ibfk_2` FOREIGN KEY (`appointment_id`) REFERENCES `{PREFIX}appointments` (`appointment_id`) ON DELETE CASCADE';
SET @exists2 = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = '{PREFIX}exceptions' AND CONSTRAINT_NAME = '{PREFIX}exceptions_ibfk_2');
SET @prep_sql = IF(@exists2 = 0, @sql2, 'SELECT 1');
PREPARE stmt2 FROM @prep_sql;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

SET @sql3 = 'ALTER TABLE `{PREFIX}exceptions` ADD CONSTRAINT `{PREFIX}exceptions_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `{PREFIX}users` (`user_id`) ON DELETE CASCADE';
SET @exists3 = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = '{PREFIX}exceptions' AND CONSTRAINT_NAME = '{PREFIX}exceptions_ibfk_3');
SET @prep_sql = IF(@exists3 = 0, @sql3, 'SELECT 1');
PREPARE stmt3 FROM @prep_sql;
EXECUTE stmt3;
DEALLOCATE PREPARE stmt3;

SET @sql4 = 'ALTER TABLE `{PREFIX}exceptions` ADD CONSTRAINT `{PREFIX}exceptions_ibfk_4` FOREIGN KEY (`approved_by`) REFERENCES `{PREFIX}users` (`user_id`) ON DELETE SET NULL';
SET @exists4 = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = '{PREFIX}exceptions' AND CONSTRAINT_NAME = '{PREFIX}exceptions_ibfk_4');
SET @prep_sql = IF(@exists4 = 0, @sql4, 'SELECT 1');
PREPARE stmt4 FROM @prep_sql;
EXECUTE stmt4;
DEALLOCATE PREPARE stmt4;

--
-- Constraints der Tabelle `membership_dates`
--
SET @sql = 'ALTER TABLE `{PREFIX}membership_dates` ADD CONSTRAINT `{PREFIX}membership_dates_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `{PREFIX}members` (`member_id`) ON DELETE CASCADE';
SET @exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = '{PREFIX}membership_dates' AND CONSTRAINT_NAME = '{PREFIX}membership_dates_ibfk_1');
SET @prep_sql = IF(@exists = 0, @sql, 'SELECT 1');
PREPARE stmt FROM @prep_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

--
-- Constraints der Tabelle `records`
--
SET @sql1 = 'ALTER TABLE `{PREFIX}records` ADD CONSTRAINT `{PREFIX}records_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `{PREFIX}members` (`member_id`) ON DELETE CASCADE';
SET @exists1 = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = '{PREFIX}records' AND CONSTRAINT_NAME = '{PREFIX}records_ibfk_1');
SET @prep_sql = IF(@exists1 = 0, @sql1, 'SELECT 1');
PREPARE stmt1 FROM @prep_sql;
EXECUTE stmt1;
DEALLOCATE PREPARE stmt1;

SET @sql2 = 'ALTER TABLE `{PREFIX}records` ADD CONSTRAINT `{PREFIX}records_ibfk_2` FOREIGN KEY (`appointment_id`) REFERENCES `{PREFIX}appointments` (`appointment_id`) ON DELETE CASCADE';
SET @exists2 = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = '{PREFIX}records' AND CONSTRAINT_NAME = '{PREFIX}records_ibfk_2');
SET @prep_sql = IF(@exists2 = 0, @sql2, 'SELECT 1');
PREPARE stmt2 FROM @prep_sql;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

--
-- Constraints der Tabelle `users`
--
SET @sql = 'ALTER TABLE `{PREFIX}users` ADD CONSTRAINT `{PREFIX}users_ibfk_member_id1` FOREIGN KEY (`member_id`) REFERENCES `{PREFIX}members` (`member_id`) ON DELETE SET NULL';
SET @exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = '{PREFIX}users' AND CONSTRAINT_NAME = '{PREFIX}users_ibfk_member_id1');
SET @prep_sql = IF(@exists = 0, @sql, 'SELECT 1');
PREPARE stmt FROM @prep_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Neue Tabelle: Benutzergruppen
CREATE TABLE  IF NOT EXISTS `{PREFIX}member_groups` (
  group_id INT PRIMARY KEY AUTO_INCREMENT,
  group_name VARCHAR(100) NOT NULL,
  description TEXT,
  is_default BOOLEAN DEFAULT 0,
  is_subgroup TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- M:N-Tabelle: Member <-> Groups
CREATE TABLE IF NOT EXISTS `{PREFIX}member_group_assignments` (
  member_id INT NOT NULL,
  group_id INT NOT NULL,
  valid_from DATE NULL,
  PRIMARY KEY (member_id, group_id),
  FOREIGN KEY (member_id) REFERENCES `{PREFIX}members`(member_id) ON DELETE CASCADE,
  FOREIGN KEY (group_id) REFERENCES `{PREFIX}member_groups`(group_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Beendete Gruppenzuordnungen (Spec 2026-10-05): valid_from NULL = von Anfang an,
-- valid_to = letzter Tag der Zugehoerigkeit
CREATE TABLE IF NOT EXISTS `{PREFIX}member_group_history` (
  history_id INT NOT NULL AUTO_INCREMENT,
  member_id INT NOT NULL,
  group_id INT NOT NULL,
  valid_from DATE NULL,
  valid_to DATE NOT NULL,
  PRIMARY KEY (history_id),
  KEY `{PREFIX}idx_mgh_member` (member_id),
  KEY `{PREFIX}idx_mgh_group_to` (group_id, valid_to),
  FOREIGN KEY (member_id) REFERENCES `{PREFIX}members`(member_id) ON DELETE CASCADE,
  FOREIGN KEY (group_id) REFERENCES `{PREFIX}member_groups`(group_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Register -> Gruppen (ein Register kann zu mehreren Gruppen gehoeren)
CREATE TABLE IF NOT EXISTS `{PREFIX}subgroup_parents` (
  subgroup_id INT NOT NULL,
  group_id INT NOT NULL,
  PRIMARY KEY (subgroup_id, group_id),
  FOREIGN KEY (subgroup_id) REFERENCES `{PREFIX}member_groups`(group_id) ON DELETE CASCADE,
  FOREIGN KEY (group_id) REFERENCES `{PREFIX}member_groups`(group_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Neue Tabelle: Terminarten
CREATE TABLE IF NOT EXISTS `{PREFIX}appointment_types` (
  type_id INT PRIMARY KEY AUTO_INCREMENT,
  type_name VARCHAR(100) NOT NULL,
  description TEXT,
  is_default BOOLEAN DEFAULT 0,
  color VARCHAR(7) DEFAULT '#667eea',
  responses_enabled TINYINT(1) NOT NULL DEFAULT 0,
  responses_names_visible TINYINT(1) NOT NULL DEFAULT 0,
  responses_require_excuse TINYINT(1) NOT NULL DEFAULT 0,
  response_deadline_hours SMALLINT UNSIGNED NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- M:N-Tabelle: Terminarten <-> Gruppen (welche Gruppen sind betroffen)
CREATE TABLE IF NOT EXISTS `{PREFIX}appointment_type_groups` (
  type_id INT NOT NULL,
  group_id INT NOT NULL,
  PRIMARY KEY (type_id, group_id),
  FOREIGN KEY (type_id) REFERENCES `{PREFIX}appointment_types`(type_id) ON DELETE CASCADE,
  FOREIGN KEY (group_id) REFERENCES `{PREFIX}member_groups`(group_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Appointments erweitern
-- Spalte type_id nur hinzufügen wenn nicht vorhanden
SET @column_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = '{PREFIX}appointments' 
    AND COLUMN_NAME = 'type_id');

SET @sql_column = IF(@column_exists = 0,
    'ALTER TABLE `{PREFIX}appointments` ADD COLUMN type_id INT DEFAULT NULL AFTER title',
    'SELECT 1');
PREPARE stmt FROM @sql_column;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Foreign Key nur hinzufügen wenn nicht vorhanden
SET @fk_exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS 
    WHERE CONSTRAINT_SCHEMA = DATABASE() 
    AND TABLE_NAME = '{PREFIX}appointments'
    AND CONSTRAINT_NAME = '{PREFIX}appointments_type_fk');

SET @sql_fk = IF(@fk_exists = 0,
    'ALTER TABLE `{PREFIX}appointments` ADD CONSTRAINT `{PREFIX}appointments_type_fk` FOREIGN KEY (type_id) REFERENCES `{PREFIX}appointment_types`(type_id) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql_fk;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Zusätzliche Indizes nur hinzufügen wenn nicht vorhanden
SET @idx1 = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{PREFIX}records' AND INDEX_NAME = '{PREFIX}idx_member_year');
SET @prep_sql = IF(@idx1 = 0, 'ALTER TABLE `{PREFIX}records` ADD INDEX `{PREFIX}idx_member_year` (member_id, arrival_time)', 'SELECT 1');
PREPARE stmt FROM @prep_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Kein Index auf records(arrival_time) mehr: Er stuetzte allein
-- YEAR(arrival_time) in handleAvailableYears(), und diese Abfrage entfaellt
-- seit 1.5.0 -- die Jahresliste kommt aus appointments.date. Migration
-- 1.4.1.php entfernt ihn in bestehenden Installationen.

SET @idx3 = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{PREFIX}appointments' AND INDEX_NAME = '{PREFIX}idx_year');
SET @prep_sql = IF(@idx3 = 0, 'ALTER TABLE `{PREFIX}appointments` ADD INDEX `{PREFIX}idx_year` (date)', 'SELECT 1');
PREPARE stmt FROM @prep_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx4 = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{PREFIX}member_group_assignments' AND INDEX_NAME = '{PREFIX}idx_member');
SET @prep_sql = IF(@idx4 = 0, 'ALTER TABLE `{PREFIX}member_group_assignments` ADD INDEX `{PREFIX}idx_member` (member_id)', 'SELECT 1');
PREPARE stmt FROM @prep_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx5 = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{PREFIX}member_group_assignments' AND INDEX_NAME = '{PREFIX}idx_group');
SET @prep_sql = IF(@idx5 = 0, 'ALTER TABLE `{PREFIX}member_group_assignments` ADD INDEX `{PREFIX}idx_group` (group_id)', 'SELECT 1');
PREPARE stmt FROM @prep_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle appointment_series
-- Terminserien (FI-7): Regel, Zeitraum, exdates und Vorlage. Die Einzeltermine
-- bleiben gewoehnliche appointments mit series_id und is_detached.
--

CREATE TABLE IF NOT EXISTS `{PREFIX}appointment_series` (
  `series_id` int(11) NOT NULL AUTO_INCREMENT,
  `rrule` varchar(100) NOT NULL,
  `start_date` date NOT NULL,
  `until` date NOT NULL,
  `exdates` text DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `type_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `start_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`series_id`),
  KEY `type_id` (`type_id`),
  KEY `created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Appointments um die Serienzugehoerigkeit erweitern
-- Spalten nur hinzufügen wenn nicht vorhanden (Muster wie type_id oben)
SET @column_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = '{PREFIX}appointments'
    AND COLUMN_NAME = 'series_id');

SET @sql_column = IF(@column_exists = 0,
    'ALTER TABLE `{PREFIX}appointments` ADD COLUMN `series_id` INT(11) NULL DEFAULT NULL AFTER `type_id`',
    'SELECT 1');
PREPARE stmt FROM @sql_column;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @column_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = '{PREFIX}appointments'
    AND COLUMN_NAME = 'is_detached');

SET @sql_column = IF(@column_exists = 0,
    'ALTER TABLE `{PREFIX}appointments` ADD COLUMN `is_detached` TINYINT(1) NOT NULL DEFAULT 0 AFTER `series_id`',
    'SELECT 1');
PREPARE stmt FROM @sql_column;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Index vor dem Fremdschluessel anlegen, sonst legt InnoDB einen eigenen an
SET @idx6 = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{PREFIX}appointments' AND INDEX_NAME = 'idx_series');
SET @prep_sql = IF(@idx6 = 0, 'ALTER TABLE `{PREFIX}appointments` ADD INDEX `idx_series` (`series_id`)', 'SELECT 1');
PREPARE stmt FROM @prep_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

--
-- Constraints der Tabelle `appointment_series` und appointments.series_id
-- (Constraint wird nur hinzugefügt wenn nicht vorhanden, sonst stillschweigend übersprungen)
--
SET @sql = 'ALTER TABLE `{PREFIX}appointment_series` ADD CONSTRAINT `{PREFIX}series_type_fk` FOREIGN KEY (`type_id`) REFERENCES `{PREFIX}appointment_types` (`type_id`) ON DELETE SET NULL';
SET @constraint_exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = '{PREFIX}appointment_series'
    AND CONSTRAINT_NAME = '{PREFIX}series_type_fk');
SET @prep_sql = IF(@constraint_exists = 0, @sql, 'SELECT 1');
PREPARE stmt FROM @prep_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = 'ALTER TABLE `{PREFIX}appointment_series` ADD CONSTRAINT `{PREFIX}series_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `{PREFIX}users` (`user_id`) ON DELETE SET NULL';
SET @constraint_exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = '{PREFIX}appointment_series'
    AND CONSTRAINT_NAME = '{PREFIX}series_created_by_fk');
SET @prep_sql = IF(@constraint_exists = 0, @sql, 'SELECT 1');
PREPARE stmt FROM @prep_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = 'ALTER TABLE `{PREFIX}appointments` ADD CONSTRAINT `{PREFIX}appointments_series_fk` FOREIGN KEY (`series_id`) REFERENCES `{PREFIX}appointment_series` (`series_id`) ON DELETE SET NULL';
SET @constraint_exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = '{PREFIX}appointments'
    AND CONSTRAINT_NAME = '{PREFIX}appointments_series_fk');
SET @prep_sql = IF(@constraint_exists = 0, @sql, 'SELECT 1');
PREPARE stmt FROM @prep_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Rate Limiting
CREATE TABLE IF NOT EXISTS `{PREFIX}rate_limits` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    identifier VARCHAR(64) NOT NULL,
    action VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_identifier_action (identifier, action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Email-Verifikation für neue Registrierungen
CREATE TABLE IF NOT EXISTS `{PREFIX}email_verification_tokens` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES `{PREFIX}users`(user_id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Passwort-Reset Tokens
CREATE TABLE IF NOT EXISTS `{PREFIX}password_reset_tokens` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES `{PREFIX}users`(user_id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `{PREFIX}system_settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(50) NOT NULL UNIQUE,
  `setting_value` TEXT,
  `setting_type` ENUM('text', 'number', 'color', 'boolean') DEFAULT 'text',
  `category` ENUM('general', 'public', 'pagination', 'security') DEFAULT 'general',
  `description` VARCHAR(255),
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT,
  FOREIGN KEY (`updated_by`) REFERENCES `{PREFIX}users`(`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `{PREFIX}import_logs` (
  `log_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `import_type` ENUM('members', 'records', 'appointments') NOT NULL,
  `filename` VARCHAR(255),
  `total_rows` INT DEFAULT 0,
  `successful_rows` INT DEFAULT 0,
  `failed_rows` INT DEFAULT 0,
  `errors` TEXT,  -- JSON mit Fehlerdetails
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `{PREFIX}users`(`user_id`) ON DELETE CASCADE,
  INDEX idx_user_date (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Foreign Key
SET @fk_exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS 
    WHERE CONSTRAINT_SCHEMA = DATABASE() 
    AND TABLE_NAME = '{PREFIX}import_logs'
    AND CONSTRAINT_NAME = '{PREFIX}import_logs_user_fk');

SET @sql = IF(@fk_exists = 0,
    'ALTER TABLE `{PREFIX}import_logs` ADD CONSTRAINT `{PREFIX}import_logs_user_fk` FOREIGN KEY (`user_id`) REFERENCES `{PREFIX}users`(`user_id`) ON DELETE CASCADE',
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Standard-Werte einfügen (nur wenn noch nicht vorhanden)
INSERT IGNORE INTO `{PREFIX}system_settings` (`setting_key`, `setting_value`, `setting_type`, `category`, `description`) VALUES
('organization_name', 'EhrenSache', 'text', 'public', 'Name der Organisation'),
('privacy_policy_url', '', 'text', 'public', 'Link zur Datenschutzerklärung'),
('primary_color', '#1F5FBF', 'color', 'public', 'Primärfarbe'),
('secondary_color', '#4CAF50', 'color', 'public', 'Sekundärfarbe'),
('background_color', '#f8f9fa', 'color', 'public', 'Hintergrundfarbe'), 
('organization_logo', 'assets/logo-default.png', 'text', 'public', 'Logo-Pfad (relativ zu /public/)'),
('pagination_limit', '25', 'number', 'pagination', 'Einträge pro Seite'),
('mail_enabled', '0', 'boolean', 'general', 'E-Mail-Versand aktiviert'),
('mail_from_email', 'noreply@ehrensache.de', 'text', 'general', 'Absender E-Mail-Adresse'),
('mail_from_name', 'EhrenSache System', 'text', 'general', 'Absender Name'),
('mail_registration_enabled', '1', 'boolean', 'general', 'Registrierungs-Mails senden'),
('mail_password_reset_enabled', '1', 'boolean', 'general', 'Passwort-Reset-Mails senden'),
('mail_activation_enabled', '1', 'boolean', 'general', 'Aktivierungs-Mails senden'),
('smtp_configured', '0', 'boolean', 'general', 'SMTP-Server konfiguriert');


--
-- Schema-Versionierung
--
CREATE TABLE IF NOT EXISTS `{PREFIX}schema_version` (
  `version`    VARCHAR(20) NOT NULL,
  `applied_at` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- --------------------------------------------------------
--
-- Zeiterfassung: Tätigkeitsarten
--
CREATE TABLE IF NOT EXISTS `{PREFIX}activity_types` (
  activity_id   INT PRIMARY KEY AUTO_INCREMENT,
  activity_name VARCHAR(100) NOT NULL,
  description   TEXT,
  color         VARCHAR(7) DEFAULT '#1F5FBF',
  is_default    BOOLEAN DEFAULT 0,
  is_active     BOOLEAN DEFAULT 1,
  verification  ENUM('none','start','start_end') NOT NULL DEFAULT 'none',
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Zeiterfassung: Tätigkeitsart ↔ Mitgliedergruppe
--
-- Wer keiner Gruppe mit Tätigkeitsarten angehört, erfasst keine Arbeitszeit.
-- Gegenstück zu {PREFIX}appointment_type_groups.
--
CREATE TABLE IF NOT EXISTS `{PREFIX}activity_type_groups` (
  activity_id INT NOT NULL,
  group_id    INT NOT NULL,
  PRIMARY KEY (activity_id, group_id),
  CONSTRAINT `{PREFIX}atg_activity_fk` FOREIGN KEY (activity_id)
      REFERENCES `{PREFIX}activity_types`(activity_id) ON DELETE CASCADE,
  CONSTRAINT `{PREFIX}atg_group_fk` FOREIGN KEY (group_id)
      REFERENCES `{PREFIX}member_groups`(group_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- M:N-Tabelle: Taetigkeitsarten <-> Terminarten
--
-- Grenzt die Terminauswahl bei der Zeiterfassung ein: "Buehnenaufbau" bietet
-- nur Konzerte an, nicht jede Probe des Jahres.
--
-- Achtung, andere Semantik als bei activity_type_groups: Dort bedeutet eine
-- fehlende Zuordnung "niemand", hier bedeutet sie "keine Einschraenkung".
-- Eine Taetigkeitsart ohne Eintrag in dieser Tabelle bietet alle Termine an.
-- Grund: Bei Gruppen waere "leer = alle" eine stille Rechteausweitung, bei
-- Terminarten waere "leer = keine" eine Selbstblockade.
--
CREATE TABLE IF NOT EXISTS `{PREFIX}activity_type_appointment_types` (
  activity_id INT NOT NULL,
  type_id     INT NOT NULL,
  PRIMARY KEY (activity_id, type_id),
  CONSTRAINT `{PREFIX}atat_activity_fk` FOREIGN KEY (activity_id)
      REFERENCES `{PREFIX}activity_types`(activity_id) ON DELETE CASCADE,
  CONSTRAINT `{PREFIX}atat_type_fk` FOREIGN KEY (type_id)
      REFERENCES `{PREFIX}appointment_types`(type_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Zeiterfassung: Arbeitssitzungen
--
-- Laeuft gerade:    end_time IS NULL
-- Pausiert gerade:  break_started_at IS NOT NULL
-- Zaehlbar:         status = 'confirmed' AND end_time IS NOT NULL
--
CREATE TABLE IF NOT EXISTS `{PREFIX}work_sessions` (
  session_id          INT PRIMARY KEY AUTO_INCREMENT,
  member_id           INT NOT NULL,
  activity_id         INT NOT NULL,
  appointment_id      INT DEFAULT NULL,
  start_time          DATETIME NOT NULL,
  end_time            DATETIME DEFAULT NULL,
  break_minutes       INT NOT NULL DEFAULT 0,
  break_started_at    DATETIME DEFAULT NULL,
  note                VARCHAR(255) DEFAULT NULL,
  start_location_name VARCHAR(100) DEFAULT NULL,
  end_location_name   VARCHAR(100) DEFAULT NULL,
  status              ENUM('confirmed','submitted','rejected') NOT NULL DEFAULT 'submitted',
  source              ENUM('timer','manual','admin','import','station') NOT NULL DEFAULT 'manual',
  created_by          INT DEFAULT NULL,
  approved_by         INT DEFAULT NULL,
  approved_at         DATETIME DEFAULT NULL,
  created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  -- STORED, nicht VIRTUAL: Eine indizierte virtuelle Spalte steht im Verdacht,
  -- nach einer InnoDB-Crash-Recovery den AUTO_INCREMENT-Zaehler dieser Tabelle
  -- zu verlieren (OI-1). Gespeichert liegt der Wert im Zeilenformat.
  active_member       INT AS (IF(end_time IS NULL, member_id, NULL)) STORED,
  UNIQUE KEY `{PREFIX}uq_running_session` (active_member),
  KEY `{PREFIX}idx_ws_member_start` (member_id, start_time),
  KEY `{PREFIX}idx_ws_appointment` (appointment_id),
  KEY `{PREFIX}idx_ws_activity` (activity_id),
  KEY `{PREFIX}idx_ws_status_start` (status, start_time),
  CONSTRAINT `{PREFIX}ws_member_fk`   FOREIGN KEY (member_id)      REFERENCES `{PREFIX}members`(member_id)           ON DELETE CASCADE,
  CONSTRAINT `{PREFIX}ws_activity_fk` FOREIGN KEY (activity_id)    REFERENCES `{PREFIX}activity_types`(activity_id)  ON DELETE RESTRICT,
  CONSTRAINT `{PREFIX}ws_apt_fk`      FOREIGN KEY (appointment_id) REFERENCES `{PREFIX}appointments`(appointment_id) ON DELETE SET NULL,
  CONSTRAINT `{PREFIX}ws_creator_fk`  FOREIGN KEY (created_by)     REFERENCES `{PREFIX}users`(user_id)               ON DELETE SET NULL,
  CONSTRAINT `{PREFIX}ws_approver_fk` FOREIGN KEY (approved_by)    REFERENCES `{PREFIX}users`(user_id)               ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Zeiterfassung: Auditspur
--
-- Bewusst OHNE Fremdschluessel auf session_id: eine Spur, die beim Loeschen
-- des Datensatzes mitgeloescht wird, dokumentiert die Loeschung nicht.
--
CREATE TABLE IF NOT EXISTS `{PREFIX}work_session_log` (
  log_id     INT PRIMARY KEY AUTO_INCREMENT,
  session_id INT NOT NULL,
  changed_by INT DEFAULT NULL,
  changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  action     ENUM('create','update','approve','reject','delete') NOT NULL,
  changes    TEXT,
  KEY `{PREFIX}idx_wsl_session` (session_id),
  KEY `{PREFIX}idx_wsl_changed` (changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Terminrueckmeldungen (FI-1): aktueller Stand je Mitglied und Termin
--
CREATE TABLE IF NOT EXISTS `{PREFIX}appointment_responses` (
  response_id       INT PRIMARY KEY AUTO_INCREMENT,
  appointment_id    INT NOT NULL,
  member_id         INT NOT NULL,
  status            ENUM('yes','no','maybe') NOT NULL,
  comment           VARCHAR(255) DEFAULT NULL,
  exception_id      INT DEFAULT NULL,
  exception_created TINYINT(1) NOT NULL DEFAULT 0,
  status_changed_at DATETIME NOT NULL,
  updated_at        DATETIME NOT NULL,
  UNIQUE KEY uq_response (appointment_id, member_id),
  KEY idx_member (member_id),
  CONSTRAINT `{PREFIX}resp_appointment_fk` FOREIGN KEY (appointment_id)
      REFERENCES `{PREFIX}appointments`(appointment_id) ON DELETE CASCADE,
  CONSTRAINT `{PREFIX}resp_member_fk` FOREIGN KEY (member_id)
      REFERENCES `{PREFIX}members`(member_id) ON DELETE CASCADE,
  CONSTRAINT `{PREFIX}resp_exception_fk` FOREIGN KEY (exception_id)
      REFERENCES `{PREFIX}exceptions`(exception_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `calendar_feeds` (FI-8, Kalender-Abo)
-- Je Konto höchstens ein Abo-Link; gespeichert wird nur der SHA-256 des Tokens.
--

CREATE TABLE IF NOT EXISTS `{PREFIX}calendar_feeds` (
  `user_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `hide_declined` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `last_fetched_at` datetime DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  CONSTRAINT `{PREFIX}calfeed_user_fk` FOREIGN KEY (`user_id`)
      REFERENCES `{PREFIX}users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tabellenstruktur für die Tabellen der Terminabstimmung (FI-26)
-- polls, poll_options, poll_groups, poll_votes, poll_vote_choices, poll_appointments
--

CREATE TABLE IF NOT EXISTS `{PREFIX}polls` (
  `poll_id` int(11) NOT NULL AUTO_INCREMENT,
  `token` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `{PREFIX}poll_vote_choices` (
  `vote_id` int(11) NOT NULL,
  `option_id` int(11) NOT NULL,
  PRIMARY KEY (`vote_id`, `option_id`),
  KEY `option_id` (`option_id`),
  CONSTRAINT `{PREFIX}poll_choices_vote_fk` FOREIGN KEY (`vote_id`)
      REFERENCES `{PREFIX}poll_votes` (`vote_id`) ON DELETE CASCADE,
  CONSTRAINT `{PREFIX}poll_choices_option_fk` FOREIGN KEY (`option_id`)
      REFERENCES `{PREFIX}poll_options` (`option_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- records.checkin_source auf den vollen Wertevorrat ziehen
--
-- Geprueft wird der JUENGSTE Wert, nicht irgendeiner: Bis 2026-09-17 fragte
-- der Guard nach 'station_pin' (seit 1.2.5) und schrieb dann eine Liste ohne
-- 'exception_request' (seit 1.4.1). Auf einer Datenbank vor 1.2.5 setzte er
-- die Spalte damit auf einen Zwischenstand zurueck, und eine genehmigte
-- Zeitkorrektur konnte ihre Herkunft danach nicht mehr ablegen.
SET @hat_alle_quellen = (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = '{PREFIX}records'
      AND COLUMN_NAME  = 'checkin_source'
      AND COLUMN_TYPE LIKE '%exception_request%');
SET @prep_sql = IF(@hat_alle_quellen = 0,
    'ALTER TABLE `{PREFIX}records` MODIFY `checkin_source` ENUM(''admin'',''user_totp'',''device_auth'',''auto_checkin'',''import'',''timer'',''station_pin'',''exception_request'') DEFAULT ''admin''',
    'SELECT 1');
PREPARE stmt FROM @prep_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

--
-- Systemeinstellungen der Zeiterfassung
--
INSERT IGNORE INTO `{PREFIX}system_settings` (`setting_key`, `setting_value`, `setting_type`, `category`, `description`) VALUES
('worktime_enabled', '0', 'boolean', 'general', 'Zeiterfassung aktiviert'),
('worktime_max_session_hours', '12', 'number', 'general', 'Obergrenze in Stunden, ab der eine laufende Sitzung automatisch beendet wird'),
('worktime_require_note', '0', 'boolean', 'general', 'Notiz beim Stoppen und bei manuellen Einträgen erzwingen'),
('checkin_auto_create_appointment', '0', 'boolean', 'general', 'Beim Check-in einen Termin anlegen, wenn keiner passt'),
('checkin_tolerance_hours', '2', 'number', 'general', 'Zeitfenster in Stunden, in dem ein Check-in einem Termin zugeordnet wird'),
('holiday_region', '', 'text', 'general', 'Bundesland für die Feiertage im Kalender (leer = nur bundesweite)'),
('cleanup_years_records', '3', 'number', 'general', 'Löschfrist in Jahren für Anwesenheiten und Ausnahmen'),
('cleanup_years_worktime', '3', 'number', 'general', 'Löschfrist in Jahren für Arbeitszeiten und die zugehörige Änderungshistorie'),
('cleanup_years_audit', '1', 'number', 'general', 'Frist in Jahren, nach der verwaiste Einträge der Änderungshistorie anonymisiert werden'),
('station_pin_enabled', '0', 'boolean', 'general', 'Anmeldung mit Mitgliedsnummer und PIN an einer Station erlauben'),
('station_pin_min_length', '4', 'number', 'general', 'Mindestlänge der Stations-PIN (4 bis 8 Ziffern)'),
('punctuality_enabled', '0', 'boolean', 'general', 'Pünktlichkeitskennzahl berechnen und anzeigen'),
('reliability_enabled', '0', 'boolean', 'general', 'Zuverlässigkeitskennzahl berechnen und anzeigen'),
('appointments_enabled', '1', 'boolean', 'general', 'Terminplanung aktiviert (Termine, Terminarten, Kalender, Rückmeldungen)'),
('attendance_enabled', '1', 'boolean', 'general', 'Anwesenheitserfassung aktiviert (setzt die Terminplanung voraus)'),
('calendar_feed_enabled', '0', 'boolean', 'general', 'Kalender-Abo: persönlicher ICS-Link für Mitglieder (setzt die Terminplanung voraus)'),
('polls_enabled', '0', 'boolean', 'general', 'Terminabstimmung: Abstimmen ohne Konto über einen Link (setzt die Terminplanung voraus)'),
('punctuality_grace_minutes', '0', 'number', 'general', 'Karenz in Minuten relativ zum Terminbeginn (-60 bis 60)'),
('response_deadline_hours', '24', 'number', 'general', 'Frist für Terminrückmeldungen in Stunden vor Beginn (0 bis 720)'),
('rate_threshold_mid', '40', 'number', 'general', 'Ab dieser Quote Orange statt Rot'),
('rate_threshold_fair', '60', 'number', 'general', 'Ab dieser Quote Gelb'),
('rate_threshold_good', '80', 'number', 'general', 'Ab dieser Quote Grün');

INSERT IGNORE INTO `{PREFIX}system_settings` (setting_key, setting_value, category) VALUES
('subgroup_label', 'Untergruppe', 'public');


CREATE OR REPLACE VIEW `{PREFIX}v_users_extended` AS
SELECT 
    u.user_id,
    u.email,
    u.name AS user_name,
    u.device_name,
    u.email_verified,
    u.account_status,
    u.role,
    u.device_type,
    u.is_active,
    u.member_id,
    u.pending_member_id,
    u.created_at,
    u.api_token,
    u.api_token_expires_at,
    
    -- Display Name (User-Name oder Geräte-Name)
    COALESCE(u.name, u.device_name, 'Unbenannt') AS display_name,
    
    -- Aktiver Member
    m_active.member_number,
    m_active.name AS member_name,
    m_active.surname AS member_surname,
    
    -- Pending Member
    m_pending.member_number AS pending_member_number,
    m_pending.name AS pending_member_name,
    m_pending.surname AS pending_member_surname,
    
    -- Status-Text
    CASE 
        -- GERÄTE
        WHEN u.role = 'device' AND u.is_active = 1 THEN 
            CONCAT('🔧 Gerät aktiv (', COALESCE(u.device_name, 'Unbenannt'), ')')
        WHEN u.role = 'device' AND u.is_active = 0 THEN 
            '🔧 Gerät deaktiviert'
            
        -- NORMALE USER
        WHEN u.role != 'device' AND u.account_status = 'pending' AND u.email_verified = 0 THEN 
            '📧 Email-Bestätigung ausstehend'
        WHEN u.role != 'device' AND u.account_status = 'pending' AND u.email_verified = 1 AND u.pending_member_id IS NULL THEN 
            '⏳ Wartet auf Member-Verknüpfung'
        WHEN u.role != 'device' AND u.account_status = 'pending' AND u.email_verified = 1 AND u.pending_member_id IS NOT NULL THEN 
            CONCAT('⏳ Bereit zur Aktivierung (→ ', m_pending.member_number, ')')
        WHEN u.role != 'device' AND u.account_status = 'active' AND u.member_id IS NOT NULL THEN 
            CONCAT('✓ Aktiv (', m_active.member_number, ')')
        WHEN u.role != 'device' AND u.account_status = 'active' AND u.member_id IS NULL THEN 
            '✓ Aktiv (kein Member)'
        WHEN u.role != 'device' AND u.account_status = 'suspended' THEN 
            '🚫 Gesperrt'
        ELSE 'Unbekannt'
    END AS status_text,
    
    -- Role-Name
    CASE u.role
        WHEN 'admin' THEN 'Administrator'
        WHEN 'manager' THEN 'Manager'
        WHEN 'user' THEN 'Benutzer'
        WHEN 'device' THEN CASE u.device_type
            WHEN 'totp_location' THEN 'TOTP-Station'
            WHEN 'auth_device' THEN 'Auth-Gerät'
            WHEN 'kiosk' THEN 'Virtuelle Station'
            ELSE 'Gerät'
        END
        ELSE 'Unbekannt'
    END AS role_name
    
FROM `{PREFIX}users` u
LEFT JOIN `{PREFIX}members` m_active ON u.member_id = m_active.member_id
LEFT JOIN `{PREFIX}members` m_pending ON u.pending_member_id = m_pending.member_id;

