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
 * Migration 1.3.1 gegen die echte Datenbank: unter MariaDB VIRTUAL → STORED,
 * unter MySQL unverändert VIRTUAL. In beiden Fällen muss der Unique-Index
 * danach stehen -- bis 2026-12-01 löschte die Migration unter MySQL erst Index
 * und Spalte und scheiterte dann am Neuanlegen.
 *
 * Die Suite baut die Tabelle unter eigenem Präfix nach, so wie 1.1.3 sie
 * anlegte, und räumt sie wieder ab. Welcher Zweig läuft, hängt an der
 * Datenbank aus private/config/config.php; für beide Zweige die Suite einmal
 * gegen MariaDB und einmal gegen MySQL laufen lassen.
 */

require_once __DIR__ . '/../../private/helpers/config_reader.php';
require_once __DIR__ . '/../../private/migrations/1.3.1.php';

$configPath = __DIR__ . '/../../private/config/config.php';
if (!is_file($configPath) || !extension_loaded('pdo_mysql')) {
    return;
}

const MIG131_PREFIX = 'zz131_';

function mig131Pdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $db  = configWithDefaults(readConfigFile(__DIR__ . '/../../private/config/config.php'))['db'];
        $pdo = new PDO(
            'mysql:host=' . $db['host'] . ';dbname=' . $db['name'] . ';charset=utf8mb4',
            $db['user'],
            $db['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    return $pdo;
}

function mig131Drop(PDO $pdo): void
{
    $p = MIG131_PREFIX;
    $pdo->exec("DROP TABLE IF EXISTS `{$p}work_sessions`");
    $pdo->exec("DROP TABLE IF EXISTS `{$p}members`");
}

function mig131Extra(PDO $pdo): string
{
    $stmt = $pdo->prepare("SELECT EXTRA FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'active_member'");
    $stmt->execute([MIG131_PREFIX . 'work_sessions']);

    return (string) $stmt->fetchColumn();
}

test('Migration 1.3.1: Spalte passend zur Datenbank, Unique-Index bleibt', function () {
    $pdo = mig131Pdo();
    $p   = MIG131_PREFIX;
    mig131Drop($pdo);
    try {
        $pdo->exec("CREATE TABLE `{$p}members` (member_id INT NOT NULL PRIMARY KEY) ENGINE=InnoDB");
        // Wie in 1.1.3: VIRTUAL, Unique-Index, Fremdschlüssel mit CASCADE.
        $pdo->exec("CREATE TABLE `{$p}work_sessions` (
            session_id    INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            member_id     INT NOT NULL,
            end_time      DATETIME DEFAULT NULL,
            active_member INT AS (IF(end_time IS NULL, member_id, NULL)) VIRTUAL,
            UNIQUE KEY `{$p}uq_running_session` (active_member),
            CONSTRAINT `{$p}ws_member_fk` FOREIGN KEY (member_id)
                REFERENCES `{$p}members` (member_id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
        $pdo->exec("INSERT INTO `{$p}members` VALUES (1), (2)");
        $pdo->exec("INSERT INTO `{$p}work_sessions` (member_id, end_time) VALUES (1, NULL), (1, '2026-01-01 10:00:00'), (2, NULL)");

        $result = migrate_1_3_1($pdo, $p, '');
        assertSame([], $result['warnings'], 'Warnungen der Migration');

        $mariadb = migrate_1_3_1_is_mariadb($pdo);
        $extra   = mig131Extra($pdo);
        assertTrue(
            stripos($extra, $mariadb ? 'STORED' : 'VIRTUAL') !== false,
            ($mariadb ? 'MariaDB' : 'MySQL') . ": active_member meldet '{$extra}'"
        );

        $index = $pdo->query("SHOW INDEX FROM `{$p}work_sessions` WHERE Key_name = '{$p}uq_running_session'")->fetch();
        assertTrue($index !== false, 'Unique-Index uq_running_session fehlt nach der Migration');

        // Der Index wirkt: eine zweite laufende Sitzung von Mitglied 1 wird abgewiesen.
        assertThrows(function () use ($pdo, $p) {
            $pdo->exec("INSERT INTO `{$p}work_sessions` (member_id, end_time) VALUES (1, NULL)");
        }, 'zweite laufende Sitzung desselben Mitglieds');

        // Zweiter Lauf ändert nichts und warnt nicht.
        $again = migrate_1_3_1($pdo, $p, '');
        assertSame([], $again['warnings'], 'Warnungen beim zweiten Lauf');
    } finally {
        mig131Drop($pdo);
    }
});
