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
 * Terminabstimmung (FI-26): Schema und Migrationsfunktion.
 */
require_once __DIR__ . '/../lib/source.php';
require_once __DIR__ . '/../../private/helpers/config_reader.php';
require_once __DIR__ . '/../../private/helpers/poll_schema.php';

const PU_TABLES = ['polls', 'poll_options', 'poll_groups', 'poll_votes', 'poll_vote_choices', 'poll_appointments'];

function puConfig(): array
{
    return configWithDefaults(readConfigFile(__DIR__ . '/../../private/config/config.php'))['db'];
}

function puDb(): PDO
{
    $db = puConfig();
    return new PDO(
        'mysql:host=' . $db['host'] . ';dbname=' . $db['name'] . ';charset=utf8mb4',
        $db['user'],
        $db['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
}

test('pollsMigrate legt alle sechs Tabellen an und ist wiederholbar', function () {
    $pdo    = puDb();
    $prefix = puConfig()['prefix'];

    pollsMigrate($pdo, $prefix);
    $second = pollsMigrate($pdo, $prefix);
    assertSame([], $second['warnings'], 'zweiter Aufruf ohne Warnungen');

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    foreach (PU_TABLES as $name) {
        $stmt->execute([$prefix . $name]);
        assertSame(1, (int) $stmt->fetchColumn(), "Tabelle {$name} fehlt");
    }
});

test('Schema-Datei enthält dieselben sechs Tabellen', function () {
    $sql = sourceCode(__DIR__ . '/../../private/setup/ehrensache_db.sql');
    foreach (PU_TABLES as $name) {
        assertTrue(str_contains($sql, 'CREATE TABLE IF NOT EXISTS `{PREFIX}' . $name . '`'), "{$name} fehlt im Schema");
    }
    assertTrue((bool) preg_match("/\('polls_enabled'\s*,\s*'0'/", $sql), 'polls_enabled fehlt im Insert');
});
