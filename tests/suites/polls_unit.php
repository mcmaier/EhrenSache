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
require_once __DIR__ . '/../../private/helpers/group_history.php';
require_once __DIR__ . '/../../private/helpers/member_activity.php';
require_once __DIR__ . '/../../private/helpers/polls.php';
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

// ---- Fachlogik (Task 3) ------------------------------------------------------

function pollsUThrows(callable $fn): ?string
{
    try {
        $fn();
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
    return null;
}

test('pollNormalizeOptions prueft Anzahl, Datum, Zeiten und Dubletten', function () {
    assertTrue(pollsUThrows(fn() => pollNormalizeOptions([])) !== null, '0 Vorschlaege');
    assertTrue(pollsUThrows(fn() => pollNormalizeOptions(null)) !== null, 'kein Array');
    $many = [];
    for ($i = 0; $i < 51; $i++) {
        $many[] = ['date' => date('Y-m-d', strtotime("2027-01-01 +{$i} days"))];
    }
    assertTrue(pollsUThrows(fn() => pollNormalizeOptions($many)) !== null, '51 Vorschlaege');
    assertSame(50, count(pollNormalizeOptions(array_slice($many, 0, 50))));

    assertTrue(pollsUThrows(fn() => pollNormalizeOptions([['date' => '2027-02-30']])) !== null, 'ungueltiges Datum');
    assertTrue(pollsUThrows(fn() => pollNormalizeOptions([['date' => '2027-02-10', 'start_time' => '25:00']])) !== null, 'ungueltige Zeit');
    assertTrue(pollsUThrows(fn() => pollNormalizeOptions([['date' => '2027-02-10', 'start_time' => '19:00', 'end_time' => '18:00']])) !== null, 'Ende vor Beginn');
    assertTrue(pollsUThrows(fn() => pollNormalizeOptions([['date' => '2027-02-10', 'start_time' => '19:00'], ['date' => '2027-02-10', 'start_time' => '19:00']])) !== null, 'Dublette');

    $sorted = pollNormalizeOptions([
        ['date' => '2027-03-02', 'start_time' => '19:00', 'end_time' => '21:00'],
        ['date' => '2027-03-01'],
        ['date' => '2027-03-02', 'start_time' => '18:00'],
    ]);
    assertSame([
        ['date' => '2027-03-01', 'start_time' => null, 'end_time' => null],
        ['date' => '2027-03-02', 'start_time' => '18:00', 'end_time' => null],
        ['date' => '2027-03-02', 'start_time' => '19:00', 'end_time' => '21:00'],
    ], $sorted);
});

test('pollNormalizeText begrenzt Titel und Beschreibung', function () {
    assertTrue(pollsUThrows(fn() => pollNormalizeText(['title' => str_repeat('ä', 121)])) !== null, 'Titel 121');
    assertTrue(pollsUThrows(fn() => pollNormalizeText(['title' => '  '])) !== null, 'leerer Titel');
    assertTrue(pollsUThrows(fn() => pollNormalizeText(['title' => 'T', 'description' => str_repeat('x', 2001)])) !== null, 'Beschreibung 2001');
    assertSame(['T', null], pollNormalizeText(['title' => ' T ', 'description' => '  ']));
    assertSame([str_repeat('ä', 120), 'Text'], pollNormalizeText(['title' => str_repeat('ä', 120), 'description' => 'Text ']));
});

test('pollDefaultExpiry ist Mitternacht Berlin zu Beginn des ersten Tages, in UTC', function () {
    $now    = new DateTimeImmutable('2027-03-01 12:00:00', new DateTimeZone('UTC'));
    $winter = pollDefaultExpiry([['date' => '2027-03-26'], ['date' => '2027-03-27']], $now);
    assertSame('2027-03-25 23:00:00', $winter->format('Y-m-d H:i:s'));
    assertSame('UTC', $winter->getTimezone()->getName());
    $summer = pollDefaultExpiry([['date' => '2027-07-10', 'start_time' => '19:00', 'end_time' => null]], $now);
    assertSame('2027-07-09 22:00:00', $summer->format('Y-m-d H:i:s'));
    // Unsortiert: der früheste Tag zählt
    $any = pollDefaultExpiry([['date' => '2027-07-12'], ['date' => '2027-07-10']], $now);
    assertSame('2027-07-09 22:00:00', $any->format('Y-m-d H:i:s'));
});

test('pollDefaultExpiry: erster Vorschlag heute -> Beginn bzw. Ende des Tages, sonst null', function () {
    // 2027-07-10 08:00 Berlin = 06:00 UTC; Mitternacht des Tages ist vorbei
    $now = new DateTimeImmutable('2027-07-10 06:00:00', new DateTimeZone('UTC'));
    $timed = pollDefaultExpiry([['date' => '2027-07-10', 'start_time' => '19:00', 'end_time' => null]], $now);
    assertSame('2027-07-10 17:00:00', $timed->format('Y-m-d H:i:s'));
    $untimed = pollDefaultExpiry([['date' => '2027-07-10', 'start_time' => null, 'end_time' => null]], $now);
    assertSame('2027-07-10 22:00:00', $untimed->format('Y-m-d H:i:s'));
    // Beginn schon vorbei (08:00 Berlin, Vorschlag 07:00)
    assertSame(null, pollDefaultExpiry([['date' => '2027-07-10', 'start_time' => '07:00', 'end_time' => null]], $now));
    assertSame(null, pollDefaultExpiry([['date' => '2027-07-09']], $now));
});

test('pollParseDeadline: Berlin-Ortszeit nach UTC, leer = null, Unsinn = Fehler', function () {
    assertSame(null, pollParseDeadline(null));
    assertSame(null, pollParseDeadline(''));
    assertSame('2027-07-10 16:30:00', pollParseDeadline('2027-07-10 18:30')->format('Y-m-d H:i:s'));
    assertSame('2027-01-10 17:30:00', pollParseDeadline('2027-01-10T18:30')->format('Y-m-d H:i:s'));
    foreach (['2027-07-10', '2027-07-10 25:00', '2027-02-30 10:00', 'morgen', 5, []] as $bad) {
        assertTrue(pollsUThrows(fn() => pollParseDeadline($bad)) !== null, 'ungültig: ' . json_encode($bad));
    }
});

test('pollResolveExpiry: Frist gewählt, sonst Standard; Zukunft und Grenze werden geprüft', function () {
    $now     = new DateTimeImmutable('2027-03-01 12:00:00', new DateTimeZone('UTC'));
    $options = [['date' => '2027-03-26', 'start_time' => '19:00', 'end_time' => null], ['date' => '2027-03-27']];
    assertSame('2027-03-25 23:00:00', pollResolveExpiry($options, null, $now)->format('Y-m-d H:i:s'));
    assertSame('2027-03-10 11:00:00', pollResolveExpiry($options, '2027-03-10 12:00', $now)->format('Y-m-d H:i:s'));
    // Grenze: genau der Beginn des ersten Vorschlags (19:00 Berlin = 18:00 UTC) geht, eine Minute später nicht
    assertSame('2027-03-26 18:00:00', pollResolveExpiry($options, '2027-03-26 19:00', $now)->format('Y-m-d H:i:s'));
    assertTrue(pollsUThrows(fn() => pollResolveExpiry($options, '2027-03-26 19:01', $now)) !== null, 'nach dem ersten Vorschlag');
    assertTrue(pollsUThrows(fn() => pollResolveExpiry($options, '2027-03-01 13:00', $now)) !== null, 'Vergangenheit');
    // Erster Vorschlag ohne Uhrzeit: bis Ende dieses Tages
    $untimed = [['date' => '2027-03-26']];
    assertSame('2027-03-26 23:00:00', pollResolveExpiry($untimed, '2027-03-27 00:00', $now)->format('Y-m-d H:i:s'));
    assertTrue(pollsUThrows(fn() => pollResolveExpiry($untimed, '2027-03-27 00:01', $now)) !== null, 'nach dem Tag');
    // Vergangener erster Vorschlag ohne Frist
    assertTrue(pollsUThrows(fn() => pollResolveExpiry([['date' => '2020-01-01']], null, $now)) !== null, 'alt');
});

test('pollNormalizeName faltet Gross-/Kleinschreibung und Leerraum', function () {
    assertSame('jürgen müller', pollNormalizeName("  Jürgen\u{00A0} MÜLLER "));
    assertSame(null, pollNormalizeName(''));
    assertSame(null, pollNormalizeName("\u{00A0} "));
    assertSame(null, pollNormalizeName(null));
    assertSame(null, pollNormalizeName(str_repeat('a', 401)));
});

test('pollState unterscheidet offen, abgelaufen und abgeschlossen', function () {
    $now = new DateTimeImmutable('2027-03-01 12:00:00', new DateTimeZone('UTC'));
    assertSame('open', pollState(['status' => 'open', 'expires_at' => '2027-03-01 12:00:01'], $now));
    assertSame('ended', pollState(['status' => 'open', 'expires_at' => '2027-03-01 12:00:00'], $now));
    assertSame('ended', pollState(['status' => 'open', 'expires_at' => '2027-02-01 00:00:00'], $now));
    assertSame('closed', pollState(['status' => 'closed', 'expires_at' => '2027-02-01 00:00:00'], $now));
    assertSame('closed', pollState(['status' => 'closed', 'expires_at' => '2028-02-01 00:00:00'], $now));
});

test('pollRevision ist deterministisch und reagiert auf jede Aenderung', function () {
    $poll    = ['title' => 'T', 'description' => null, 'visibility' => 'public'];
    $options = [['date' => '2027-03-01', 'start_time' => null, 'end_time' => null]];
    $groups  = [['id' => 2, 'name' => 'B'], ['id' => 1, 'name' => 'A']];
    $base    = pollRevision($poll, $options, $groups);
    assertSame(64, strlen($base));
    assertSame($base, pollRevision($poll, $options, array_reverse($groups)), 'Gruppenreihenfolge egal');
    assertTrue($base !== pollRevision(['title' => 'U'] + $poll, $options, $groups), 'Titel');
    assertTrue($base !== pollRevision(['description' => 'x'] + $poll, $options, $groups), 'Beschreibung');
    assertTrue($base !== pollRevision(['visibility' => 'x'] + $poll, $options, $groups), 'Sichtbarkeit');
    assertTrue($base !== pollRevision($poll, [['date' => '2027-03-02', 'start_time' => null, 'end_time' => null]], $groups), 'Optionen');
    assertTrue($base !== pollRevision($poll, $options, [['id' => 1, 'name' => 'A']]), 'Gruppen');
});

test('pollFindMember trifft genau ein aktives Mitglied der Gruppe', function () {
    $world = pollsUWorld();
    $extra = [];
    try {
        $db = puDb();
        $mk = function (string $first, string $last, int $active) use ($world, &$extra) {
            $res = pollsUApi('POST', 'members', ['name' => $first, 'surname' => $last, 'active' => $active, 'group_ids' => [$world['group']]]);
            assertStatus(201, $res);
            $extra[] = (int) $res['body']['id'];
            return (int) $res['body']['id'];
        };
        $zoe  = $mk('Zoë', 'Ünal-Test', 1);
        $find = fn(string $f, string $l) => pollFindMember($db, pollsUDatabase(), $world['group'], pollNormalizeName($f), pollNormalizeName($l));

        assertSame($zoe, $find('zoë', 'ünal-test'));
        assertSame($zoe, $find("  ZOË\u{00A0}", ' Ünal-Test'));
        assertSame(null, $find('zoe', 'ünal-test'), 'Schreibung ohne Umlaut');
        assertSame(null, pollFindMember($db, pollsUDatabase(), $world['group'] + 100000, 'zoë', 'ünal-test'), 'andere Gruppe');

        $mk('Zoë', 'Ünal-Test', 1);
        assertSame(null, $find('zoë', 'ünal-test'), 'mehrdeutig');

        $mk('Ina', 'Inaktiv', 0);
        assertSame(null, $find('ina', 'inaktiv'), 'inaktiv');
    } finally {
        foreach ($extra as $id) {
            pollsUApi('DELETE', 'members', [], ['id' => $id]);
        }
        pollsUDropWorld($world);
    }
});

// ---- Korrekturen aus der Handprüfung (Task 10) -------------------------------

test('pollNewToken: 32 Hex-Zeichen, jedes Mal ein anderes', function () {
    $a = pollNewToken();
    $b = pollNewToken();
    assertTrue((bool) preg_match('/^[0-9a-f]{32}$/D', $a), "Token: {$a}");
    assertTrue($a !== $b, 'zwei gleiche Token');
});

test('Schema: Token-Spalte CHAR(32) in Migration und Schema-Datei', function () {
    foreach (['/../../private/helpers/poll_schema.php', '/../../private/setup/ehrensache_db.sql'] as $rel) {
        $src = sourceCode(__DIR__ . $rel);
        assertTrue(str_contains($src, '`token` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL'), "{$rel}: token nicht char(32)");
    }
});

test('pollGroupLabel: Untergruppen-Bezeichnung nur, wenn alle Gruppen Untergruppen sind', function () {
    assertSame('Register', pollGroupLabel([true, true], 'Register'));
    assertSame('Gruppe', pollGroupLabel([true, false], 'Register'));
    assertSame('Gruppe', pollGroupLabel([false], 'Register'));
    assertSame('Gruppe', pollGroupLabel([], 'Register'));
});

// ---- Gemeinsame Stimmabgabe (Mitglieder in der Check-in-App) -----------------

test('pollCastVote ersetzt eine Stimme und liefert Zahlen nur bei counts', function () {
    $world  = pollsUWorld();
    $pdo    = puDb();
    $db     = pollsUDatabase();
    $prefix = $db->table('');
    $pollId = 0;
    try {
        $pdo->prepare("INSERT INTO {$prefix}polls (token, title, mode, visibility, expires_at, status, created_at)
                       VALUES (?, 'PU Stimme', 'joint', 'counts', ?, 'open', ?)")
            ->execute([pollNewToken(), gmdate('Y-m-d H:i:s', time() + 86400), gmdate('Y-m-d H:i:s')]);
        $pollId = (int) $pdo->lastInsertId();
        $ins = $pdo->prepare("INSERT INTO {$prefix}poll_options (poll_id, option_date, sort_order) VALUES (?, ?, ?)");
        foreach ([1, 2, 3] as $i) {
            $ins->execute([$pollId, date('Y-m-d', strtotime("+{$i} month")), $i]);
        }
        $pdo->prepare("INSERT INTO {$prefix}poll_groups (poll_id, group_id, group_name) VALUES (?, ?, 'PU')")
            ->execute([$pollId, $world['group']]);

        $cast = function (array $choices) use ($pdo, $db, $pollId, $world): array {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('SELECT * FROM ' . $db->table('polls') . ' WHERE poll_id = ? FOR UPDATE');
                $stmt->execute([$pollId]);
                $poll    = $stmt->fetch(PDO::FETCH_ASSOC);
                $options = pollLoadOptions($pdo, $db, $pollId);
                $res     = pollCastVote($pdo, $db, $poll, $options, $world['member'], $world['group'], $choices);
                $pdo->commit();

                return [$res, array_column($options, 'id')];
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
        };

        [, $ids] = $cast([]);
        [$first] = $cast([$ids[0], $ids[1]]);
        assertSame(true, $first['ok']);
        [$second, ] = $cast([$ids[2]]);
        assertSame(true, $second['ok']);
        assertSame([$ids[0] => 0, $ids[1] => 0, $ids[2] => 1], $second['counts'], 'Zahlen nach der Ersetzung');

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$prefix}poll_votes WHERE poll_id = ? AND member_id = ?");
        $stmt->execute([$pollId, $world['member']]);
        assertSame(1, (int) $stmt->fetchColumn(), 'genau eine Stimmzeile');
        $stmt = $pdo->prepare("SELECT c.option_id FROM {$prefix}poll_vote_choices c
                               JOIN {$prefix}poll_votes v ON v.vote_id = c.vote_id WHERE v.poll_id = ?");
        $stmt->execute([$pollId]);
        assertSame([$ids[2]], array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)), 'Kreuze = zweiter Aufruf');

        $bad = $cast([999999999]);
        assertSame(false, $bad[0]['ok']);
        assertSame(400, $bad[0]['status']);
        assertSame('Bitte prüfe deine Terminauswahl.', $bad[0]['message']);

        $pdo->prepare("UPDATE {$prefix}polls SET visibility = 'none' WHERE poll_id = ?")->execute([$pollId]);
        [$hidden] = $cast([$ids[0]]);
        assertSame(true, $hidden['ok']);
        assertSame(null, $hidden['counts'], 'ohne counts keine Zahlen');
    } finally {
        if ($pollId) {
            $pdo->prepare("DELETE FROM {$prefix}polls WHERE poll_id = ?")->execute([$pollId]);
        }
        pollsUDropWorld($world);
    }
});
