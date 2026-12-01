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
require_once __DIR__ . '/../../private/helpers/database.php';
require_once __DIR__ . '/../../private/helpers/appointment_create.php';
require_once __DIR__ . '/../../private/helpers/responses.php';
require_once __DIR__ . '/../lib/api.php';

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

// ---- Terminanlage und Erwartete wiederverwendbar (Task 2) -------------------

function pollsUDatabase(): Database
{
    return new Database(puConfig());
}

function pollsUApi(string $method, string $resource, array $body = [], array $query = []): array
{
    return apiRequest($method, $resource, ['token' => apiToken('admin'), 'body' => $body ?: null, 'query' => $query]);
}

/** Gruppe, Terminart und Mitglied per API; Aufraeumen ueber pollsUDropWorld(). */
function pollsUWorld(): array
{
    $suffix = uniqid();
    $world  = ['group' => null, 'type' => null, 'member' => null, 'appointments' => []];
    try {
        $res = pollsUApi('POST', 'member_groups', ['group_name' => "PU {$suffix}"]);
        assertStatus(201, $res);
        $world['group'] = (int) $res['body']['id'];
        $res = pollsUApi('POST', 'appointment_types', [
            'type_name' => "PU {$suffix}", 'is_default' => 0, 'color' => '#667eea', 'group_ids' => [$world['group']],
        ]);
        assertStatus(201, $res);
        $world['type'] = (int) $res['body']['id'];
        $res = pollsUApi('POST', 'members', [
            'name' => 'Pu', 'surname' => "Test {$suffix}", 'active' => 1, 'group_ids' => [$world['group']],
        ]);
        assertStatus(201, $res);
        $world['member'] = (int) $res['body']['id'];
    } catch (Throwable $e) {
        pollsUDropWorld($world);
        throw $e;
    }

    return $world;
}

function pollsUDropWorld(array $world): void
{
    foreach ($world['appointments'] as $id) {
        pollsUApi('DELETE', 'appointments', [], ['id' => $id]);
    }
    if ($world['member'] !== null) {
        pollsUApi('DELETE', 'members', [], ['id' => $world['member']]);
    }
    if ($world['type'] !== null) {
        pollsUApi('DELETE', 'appointment_types', [], ['id' => $world['type']]);
    }
    if ($world['group'] !== null) {
        pollsUApi('DELETE', 'member_groups', [], ['id' => $world['group']]);
    }
}

test('appointmentCheck meldet 409 bei Dublette derselben Terminart im Toleranzfenster', function () {
    $world = pollsUWorld();
    try {
        $date = date('Y-m-d', strtotime('+40 days'));
        $res  = pollsUApi('POST', 'appointments', [
            'title' => 'PU-Termin', 'date' => $date, 'start_time' => '19:00', 'type_id' => $world['type'],
        ]);
        assertStatus(201, $res);
        $world['appointments'][] = (int) $res['body']['id'];

        $fields = ['title' => 'PU-Zweit', 'date' => $date, 'start_time' => '19:30', 'type_id' => $world['type']];
        $check  = appointmentCheck(puDb(), pollsUDatabase(), $fields);
        assertSame(false, $check['ok']);
        assertSame(409, $check['status']);
        assertTrue(isset($check['body']['conflict']['title']), 'Konfliktkoerper fehlt');

        // Ausgenommen zaehlt der vorhandene Termin nicht als Dublette.
        $free = appointmentCheck(puDb(), pollsUDatabase(), $fields, [$world['appointments'][0]]);
        assertSame(true, $free['ok']);
        assertSame($world['type'], $free['core']['type_id']);

        // Anderer Tag: frei; fehlender Titel: 400 ohne Ausgabe.
        $other = appointmentCheck(puDb(), pollsUDatabase(), ['date' => date('Y-m-d', strtotime('+41 days'))] + $fields);
        assertSame(true, $other['ok']);
        $bad = appointmentCheck(puDb(), pollsUDatabase(), ['title' => ''] + $fields);
        assertSame(false, $bad['ok']);
        assertSame(400, $bad['status']);
    } finally {
        pollsUDropWorld($world);
    }
});

test('appointmentCreate legt an und meldet Dublette ohne zweite Zeile', function () {
    $world = pollsUWorld();
    try {
        $db   = puDb();
        $date = date('Y-m-d', strtotime('+42 days'));
        $res  = appointmentCreate($db, pollsUDatabase(), [
            'title' => 'PU-Create', 'date' => $date, 'start_time' => '18:00', 'type_id' => $world['type'],
            'location' => 'Saal', 'end_time' => '20:00',
        ], null);
        assertSame(true, $res['ok']);
        $world['appointments'][] = $res['id'];

        $row = $db->query('SELECT title, location, end_time, type_id FROM ' . puConfig()['prefix'] . 'appointments WHERE appointment_id = ' . (int) $res['id'])->fetch(PDO::FETCH_ASSOC);
        assertSame('Saal', $row['location']);
        assertSame('20:00:00', $row['end_time']);

        $dup = appointmentCreate($db, pollsUDatabase(), [
            'title' => 'PU-Dublette', 'date' => $date, 'start_time' => '18:00', 'type_id' => $world['type'],
        ], null);
        assertSame(false, $dup['ok']);
        assertSame(409, $dup['status']);
    } finally {
        pollsUDropWorld($world);
    }
});

test('responsesFetchExpectedFor liefert dieselben Mitglieder wie responsesFetchExpected', function () {
    $world = pollsUWorld();
    try {
        $date = date('Y-m-d', strtotime('+44 days'));
        $res  = pollsUApi('POST', 'appointments', [
            'title' => 'PU-Erwartet', 'date' => $date, 'start_time' => '19:00', 'type_id' => $world['type'],
        ]);
        assertStatus(201, $res);
        $appointmentId = (int) $res['body']['id'];
        $world['appointments'][] = $appointmentId;

        $viaAppointment = responsesFetchExpected(puDb(), pollsUDatabase(), $appointmentId);
        $viaTypeAndDate = responsesFetchExpectedFor(puDb(), pollsUDatabase(), $world['type'], $date);
        assertSame(1, count($viaAppointment), 'genau das Testmitglied erwartet');
        assertSame($world['member'], (int) $viaAppointment[0]['member_id']);
        assertSame($viaAppointment, $viaTypeAndDate);

        assertSame([], responsesFetchExpected(puDb(), pollsUDatabase(), 2147483000), 'unbekannter Termin');
    } finally {
        pollsUDropWorld($world);
    }
});
