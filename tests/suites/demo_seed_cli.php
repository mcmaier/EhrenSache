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

require_once __DIR__ . '/../../private/demo/seed.php';

// ---- parseOptions ---------------------------------------------------------

test('parseOptions liefert die Vorgaben ohne weitere Argumente', function () {
    $options = parseOptions(['seed.php']);
    assertSame(false, $options['yes']);
    assertSame(20260908, $options['seed']);
    assertSame('probelauf', $options['password']);
    assertSame(false, $options['quiet']);
    assertSame(1, preg_match('/^\d{4}-\d{2}-\d{2}$/', $options['reference_date']), 'reference_date im Format YYYY-MM-DD');
});

test('parseOptions liest alle Optionen zusammen richtig', function () {
    $options = parseOptions([
        'seed.php',
        '--yes',
        '--quiet',
        '--seed=7',
        '--reference-date=2025-01-31',
        '--password=geheim',
    ]);
    assertSame(true, $options['yes']);
    assertSame(true, $options['quiet']);
    assertSame(7, $options['seed']);
    assertSame('2025-01-31', $options['reference_date']);
    assertSame('geheim', $options['password']);
});

test('parseOptions wirft bei unbekannter Option', function () {
    assertThrows(fn () => parseOptions(['seed.php', '--unsinn']));
});

test('parseOptions wirft bei ungueltigem Stichtag (falsches Format)', function () {
    assertThrows(fn () => parseOptions(['seed.php', '--reference-date=08.09.2026']));
});

test('parseOptions wirft bei ungueltigem Stichtag (unmoegliches Datum)', function () {
    assertThrows(fn () => parseOptions(['seed.php', '--reference-date=2026-13-45']));
});

// Bekanntes, nicht korrigiertes Verhalten: (int) auf einen nicht-numerischen
// String ergibt 0. --seed=abc wird also stillschweigend zu seed 0, statt
// abzulehnen. Wird hier festgehalten, nicht als Bug behandelt — sollte sich
// das als falsch herausstellen, gehört die Entscheidung nach OPEN-ITEMS.md.
test('parseOptions macht aus einem nicht-numerischen --seed= den Wert 0', function () {
    $options = parseOptions(['seed.php', '--seed=abc']);
    assertSame(0, $options['seed']);
});

// ---- assertSchema -----------------------------------------------------

function demoSeedCliMakeSchemaDb(array $versions): PDO
{
    $db = new PDO('sqlite::memory:');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('CREATE TABLE test_schema_version (version TEXT NOT NULL)');
    $stmt = $db->prepare('INSERT INTO test_schema_version (version) VALUES (:version)');
    foreach ($versions as $version) {
        $stmt->execute(['version' => $version]);
    }

    return $db;
}

test('assertSchema wirft, wenn schema_version leer ist', function () {
    $db = demoSeedCliMakeSchemaDb([]);
    assertThrows(fn () => assertSchema($db, 'test_'));
});

test('assertSchema wirft bei zu altem Schemastand', function () {
    // 1.8.0 bringt is_subgroup/sort_order in member_groups; ohne die Spalten
    // scheitert writePlan().
    $db = demoSeedCliMakeSchemaDb(['1.7.1']);
    assertThrows(fn () => assertSchema($db, 'test_'));
});

test('assertSchema wirft bei 1.10.0 (appointment_series fehlt)', function () {
    // clearAll() leert seit 1.11.0 appointment_series; auf 1.10.0 fehlt die
    // Tabelle. Zugleich Wache gegen string-alphabetischen Vergleich.
    $db = demoSeedCliMakeSchemaDb(['1.10.0']);
    assertThrows(fn () => assertSchema($db, 'test_'));
});

test('assertSchema laesst den Mindeststand durch', function () {
    // Grenzfall bewusst ueber die Konstante statt ueber ein Literal: der Test
    // prueft, dass DEMO_MIN_SCHEMA selbst als ausreichend gilt (inklusive
    // Grenze), unabhaengig davon, welchen Wert die Konstante gerade traegt.
    $db = demoSeedCliMakeSchemaDb([DEMO_MIN_SCHEMA]);
    assertSchema($db, 'test_');
});

test('assertSchema wirft bei 1.19.0 (subgroup_parents fehlt)', function () {
    // Seit 1.20.0 schreibt der Generator subgroup_parents; auf 1.19.0 fehlt die
    // Tabelle.
    $db = demoSeedCliMakeSchemaDb(['1.19.0']);
    assertThrows(fn () => assertSchema($db, 'test_'));
});

test('assertSchema wirft bei 1.20.2 (member_group_history fehlt)', function () {
    // Seit 1.21.0 leert der Generator member_group_history; auf 1.20.2 fehlt die
    // Tabelle.
    $db = demoSeedCliMakeSchemaDb(['1.20.2']);
    assertThrows(fn () => assertSchema($db, 'test_'));
});

test('assertSchema wirft bei 1.22.2 (calendar_feeds fehlt)', function () {
    // Seit 1.23.0 leert der Generator calendar_feeds; auf 1.22.2 fehlt die
    // Tabelle.
    $db = demoSeedCliMakeSchemaDb(['1.22.2']);
    assertThrows(fn () => assertSchema($db, 'test_'));
});

test('assertSchema wirft bei 1.23.1 (Tabellen der Terminabstimmung fehlen)', function () {
    // Seit 1.24.0 leert der Generator die Tabellen der Terminabstimmung; auf
    // 1.23.1 fehlen sie.
    $db = demoSeedCliMakeSchemaDb(['1.23.1']);
    assertThrows(fn () => assertSchema($db, 'test_'));
});

test('assertSchema laesst einen Patchstand ueber dem Mindeststand durch', function () {
    $db = demoSeedCliMakeSchemaDb(['1.24.1']);
    assertSchema($db, 'test_');
});

// Versionen absichtlich in falscher Reihenfolge eingetragen (Mindeststand vor
// 1.7.1): assertSchema sortiert selbst ueber version_compare und darf sich
// nicht auf die Einfuegereihenfolge oder eine string-alphabetische Sortierung
// verlassen (die wuerde bei "1.10.0" vor "1.8.0" zu falschen Ergebnissen
// fuehren).
test('assertSchema ermittelt den hoechsten Stand unabhaengig von der Reihenfolge', function () {
    $db = demoSeedCliMakeSchemaDb([DEMO_MIN_SCHEMA, '1.7.1']);
    assertSchema($db, 'test_');
});

// ---- insertRows / clearAll gegen SQLite im Speicher -----------------------
//
// SQLite statt MySQL: keine Netzwerkverbindung, keine Gefahr fuer die
// Entwicklungsdatenbank. clearAll() ruft `SET FOREIGN_KEY_CHECKS = 0` bzw.
// `= 1` auf -- eine MySQL-Anweisung, die SQLite nicht kennt; exec() wuerde
// dafuer unter ERRMODE_EXCEPTION eine PDOException werfen und clearAll() vor
// den eigentlichen DELETEs abbrechen. Statt die beiden exec()-Aufrufe in
// clearAll() dafuer zu kapseln (und damit in Produktion einen echten
// MySQL-Fehler dort zu verschlucken), bekommt die Testverbindung hier bewusst
// ERRMODE_SILENT: exec() liefert dann `false` statt zu werfen, der Rest von
// clearAll() (die DELETEs) laeuft unveraendert weiter. clearAll() selbst
// bleibt so exakt der Code aus der Aufgabenstellung, ungeaendert.
//
// insertRows() braucht das nicht -- es fuehrt kein MySQL-spezifisches SQL aus
// -- und wird deshalb mit ERRMODE_EXCEPTION geprueft, wie im echten Ablauf.

function demoSeedCliMakeSqliteDb(bool $strict = true): PDO
{
    $db = new PDO('sqlite::memory:');
    $db->setAttribute(PDO::ATTR_ERRMODE, $strict ? PDO::ERRMODE_EXCEPTION : PDO::ERRMODE_SILENT);

    return $db;
}

test('insertRows fuegt Zeilen ein und liefert die Anzahl geschriebener Zeilen', function () {
    $db = demoSeedCliMakeSqliteDb();
    $db->exec('CREATE TABLE test_widgets (widget_id INTEGER, name TEXT)');

    $count = insertRows($db, 'test_', 'widgets', [
        ['widget_id' => 1, 'name' => 'Erste'],
        ['widget_id' => 2, 'name' => 'Zweite'],
    ]);

    assertSame(2, $count);
    $stmt = $db->query('SELECT COUNT(*) FROM test_widgets');
    assertSame(2, (int) $stmt->fetchColumn());
    $stmt = $db->query('SELECT name FROM test_widgets ORDER BY widget_id');
    assertSame(['Erste', 'Zweite'], $stmt->fetchAll(PDO::FETCH_COLUMN));
});

test('insertRows liefert 0 und schreibt nichts bei leerem Array', function () {
    $db = demoSeedCliMakeSqliteDb();
    $db->exec('CREATE TABLE test_widgets (widget_id INTEGER, name TEXT)');

    $count = insertRows($db, 'test_', 'widgets', []);

    assertSame(0, $count);
    $stmt = $db->query('SELECT COUNT(*) FROM test_widgets');
    assertSame(0, (int) $stmt->fetchColumn());
});

test('insertRows wirft, wenn eine Folgezeile andere Schluesselreihenfolge traegt', function () {
    $db = demoSeedCliMakeSqliteDb();
    $db->exec('CREATE TABLE test_widgets (widget_id INTEGER, name TEXT)');

    assertThrows(fn () => insertRows($db, 'test_', 'widgets', [
        ['widget_id' => 1, 'name' => 'Erste'],
        ['name' => 'Zweite', 'widget_id' => 2],
    ]));
});

test('insertRows wirft, wenn einer Folgezeile ein Schluessel fehlt', function () {
    $db = demoSeedCliMakeSqliteDb();
    $db->exec('CREATE TABLE test_widgets (widget_id INTEGER, name TEXT)');

    assertThrows(fn () => insertRows($db, 'test_', 'widgets', [
        ['widget_id' => 1, 'name' => 'Erste'],
        ['widget_id' => 2],
    ]));
});

test('insertRows wirft, wenn eine Folgezeile einen zusaetzlichen Schluessel traegt', function () {
    $db = demoSeedCliMakeSqliteDb();
    $db->exec('CREATE TABLE test_widgets (widget_id INTEGER, name TEXT)');

    assertThrows(fn () => insertRows($db, 'test_', 'widgets', [
        ['widget_id' => 1, 'name' => 'Erste'],
        ['widget_id' => 2, 'name' => 'Zweite', 'extra' => 'zu viel'],
    ]));
});

test('clearAll leert alle DEMO_TABLES-Tabellen und laesst Auto-Increment unangetastet', function () {
    // ERRMODE_SILENT: siehe Erklaerung oben. clearAll() bleibt dabei exakt
    // die Funktion aus der Aufgabenstellung, unveraendert.
    $db = demoSeedCliMakeSqliteDb(false);
    foreach (DEMO_TABLES as $table) {
        $db->exec("CREATE TABLE test_{$table} (id INTEGER PRIMARY KEY AUTOINCREMENT)");
        $db->exec("INSERT INTO test_{$table} DEFAULT VALUES");
        $db->exec("INSERT INTO test_{$table} DEFAULT VALUES");
    }

    clearAll($db, 'test_');

    foreach (DEMO_TABLES as $table) {
        $stmt = $db->query("SELECT COUNT(*) FROM test_{$table}");
        assertSame(0, (int) $stmt->fetchColumn(), "Tabelle {$table} wurde nicht geleert");
    }
});

test('clearAll leert eine bereits leere Tabelle klaglos', function () {
    $db = demoSeedCliMakeSqliteDb(false);
    $db->exec('CREATE TABLE test_members (id INTEGER)');
    clearAll($db, 'test_');
    $stmt = $db->query('SELECT COUNT(*) FROM test_members');
    assertSame(0, (int) $stmt->fetchColumn());
});

// ---- Gesamtplan passt zu den Tabellen --------------------------------------
//
// Faengt genau den Fehler, den die Spalten-Ableitung in insertRows() sonst
// still macht: Eine Zeile mit abweichenden Schluesseln wuerde in die
// falschen Spalten geschrieben, statt eine Ausnahme auszuloesen.

test('jeder Abschnitt des Gesamtplans traegt in allen Zeilen dieselben Schluessel in derselben Reihenfolge', function () {
    foreach ([20260908, 1, 42, 151] as $seed) {
        $plan = buildDemoPlan($seed, '2026-09-08');
        foreach ($plan as $section => $rows) {
            if ($section === 'settings') {
                continue; // assoziatives Array (setting_key => Wert), keine Zeilenliste
            }
            if ($rows === []) {
                continue;
            }
            $expectedKeys = array_keys($rows[0]);
            foreach ($rows as $index => $row) {
                assertSame(
                    $expectedKeys,
                    array_keys($row),
                    "Saat {$seed}, Abschnitt '{$section}', Zeile {$index}: Schluessel weichen ab"
                );
            }
        }
    }
});

// ---- writePlan gegen SQLite im Speicher -------------------------------------
//
// Die Tabellen entstehen aus den Schluesseln des Plans plus den Spalten, die
// writePlan() selbst ergaenzt. SQLite kennt keine Typen und Fremdschluessel --
// geprueft wird, was writePlan() aus dem Plan macht, nicht das MySQL-Schema.

function demoSeedCliPlanDb(array $plan): PDO
{
    $db     = demoSeedCliMakeSqliteDb();
    $tables = ['groups' => 'member_groups'];
    $extra  = [
        'members'            => ['pin_hash', 'pin_updated_at'],
        'users'              => ['password_hash', 'api_token', 'totp_secret'],
        'appointment_series' => ['created_by'],
        'appointments'       => ['created_by', 'is_auto_created'],
    ];

    foreach ($plan as $section => $rows) {
        if ($section === 'settings' || $rows === []) {
            continue;
        }
        $table   = $tables[$section] ?? $section;
        $columns = array_unique(array_merge(array_keys($rows[0]), $extra[$table] ?? []));
        $db->exec("CREATE TABLE test_{$table} (" . implode(', ', array_map(fn ($c) => "`{$c}`", $columns)) . ')');
    }

    $db->exec('CREATE TABLE test_system_settings (setting_key TEXT, setting_value TEXT, updated_by INTEGER)');
    $insert = $db->prepare("INSERT INTO test_system_settings (setting_key, setting_value) VALUES (?, '')");
    foreach (array_keys($plan['settings']) as $key) {
        $insert->execute([$key]);
    }

    return $db;
}

test('writePlan schreibt die Serien mit exdates als JSON und die Serientermine mit series_id', function () {
    $plan    = buildDemoPlan(20260908, '2026-09-21');
    $db      = demoSeedCliPlanDb($plan);
    $written = writePlan($db, 'test_', $plan, 'probelauf');

    assertSame(6, $written['appointment_series']);
    $rows = $db->query('SELECT * FROM test_appointment_series ORDER BY series_id')->fetchAll(PDO::FETCH_ASSOC);
    assertSame(count($plan['appointment_series']), count($rows));
    foreach ($rows as $i => $row) {
        $expected = $plan['appointment_series'][$i];
        assertSame($expected['exdates'], json_decode($row['exdates'], true), "Serie {$row['series_id']}: exdates");
        assertSame($expected['rrule'], $row['rrule']);
        assertSame($expected['until'], $row['until']);
        assertSame(1, (int) $row['created_by'], 'Serie gehoert dem Admin');
    }
    assertTrue(in_array('2026-12-25', json_decode($rows[3]['exdates'], true), true), 'Weihnachten fehlt in den exdates der laufenden Gesamtprobe');

    $inSeries = (int) $db->query('SELECT COUNT(*) FROM test_appointments WHERE series_id IS NOT NULL')->fetchColumn();
    $planned  = count(array_filter($plan['appointments'], fn ($a) => $a['series_id'] !== null));
    assertSame($planned, $inSeries);
    assertTrue($inSeries > 100, "nur {$inSeries} Serientermine");
    $orphans = (int) $db->query('SELECT COUNT(*) FROM test_appointments a
                                 WHERE a.series_id IS NOT NULL
                                   AND NOT EXISTS (SELECT 1 FROM test_appointment_series s WHERE s.series_id = a.series_id)')->fetchColumn();
    assertSame(0, $orphans, 'Termine zeigen auf eine unbekannte Serie');
    // CAST: execute() bindet als Text, und in SQLite ist '0' <> 0.
    assertSame(0, (int) $db->query('SELECT COUNT(*) FROM test_appointments WHERE CAST(is_detached AS INTEGER) <> 0')->fetchColumn());
});

test('writePlan setzt holiday_region auf BW', function () {
    $plan = buildDemoPlan(20260908, '2026-09-21');
    $db   = demoSeedCliPlanDb($plan);
    writePlan($db, 'test_', $plan, 'probelauf');

    $stmt = $db->query("SELECT setting_value FROM test_system_settings WHERE setting_key = 'holiday_region'");
    assertSame('BW', $stmt->fetchColumn());
});

test('writePlan setzt den festen Stations-Token nur fuer die Kiosk-Station', function () {
    $plan  = buildDemoPlan(20260908, '2026-09-21');
    $db    = demoSeedCliPlanDb($plan);
    $token = str_repeat('ab12', 12);
    writePlan($db, 'test_', $plan, 'probelauf', $token);

    $rows = $db->query("SELECT device_type, api_token FROM test_users WHERE role = 'device'")->fetchAll(PDO::FETCH_KEY_PAIR);
    assertSame($token, $rows['kiosk']);
    assertTrue($rows['totp_location'] !== $token, 'TOTP-Geraet darf den Stations-Token nicht bekommen');
    assertSame(48, strlen($rows['totp_location']));
});

test('writePlan wuerfelt den Stations-Token ohne Konfiguration', function () {
    $plan = buildDemoPlan(20260908, '2026-09-21');
    $db   = demoSeedCliPlanDb($plan);
    writePlan($db, 'test_', $plan, 'probelauf');

    $kiosk = $db->query("SELECT api_token FROM test_users WHERE device_type = 'kiosk'")->fetchColumn();
    assertTrue(is_string($kiosk) && preg_match('/^[0-9a-f]{48}$/', $kiosk) === 1, 'gewuerfelter Token erwartet');
});

test('demoStationToken laesst null durch und prueft gesetzte Werte', function () {
    assertSame(null, demoStationToken(null));
    $ok = str_repeat('a1', 16);
    assertSame($ok, demoStationToken($ok));
    foreach (['zu-kurz', str_repeat('a', 31), str_repeat('a', 65), str_repeat('a', 31) . '!'] as $bad) {
        $threw = false;
        try {
            demoStationToken($bad);
        } catch (InvalidArgumentException $e) {
            $threw = true;
        }
        assertTrue($threw, "ungueltiger Token angenommen: {$bad}");
    }
});

test('DEMO_TABLES leert appointments vor appointment_series (Kinder vor Eltern)', function () {
    assertTrue(array_search('appointments', DEMO_TABLES, true) < array_search('appointment_series', DEMO_TABLES, true));
});

// ---- showTargetListing ----------------------------------------------------

/**
 * Die Regel ist sicherheitsrelevant und deshalb festgenagelt: Unterdrueckt
 * wird die Zielanzeige nur im Cron-Fall (--quiet zusammen mit --yes). Sobald
 * jemand LOESCHEN tippen soll, erscheint sie -- auch mit --quiet.
 */
test('showTargetListing unterdrueckt nur im Cron-Fall', function () {
    assertSame(false, showTargetListing(true, true), '--yes --quiet: Cron, keine Anzeige');
});

test('showTargetListing zeigt an, sobald zurueckgefragt wird', function () {
    assertSame(true, showTargetListing(false, true), '--quiet ohne --yes: Rueckfrage braucht die Anzeige');
    assertSame(true, showTargetListing(false, false), 'ohne beides');
    assertSame(true, showTargetListing(true, false), '--yes ohne --quiet');
});

// ---- Rueckgabewert fuer den Cron ------------------------------------------

/**
 * Fuehrt $body in einem eigenen PHP-Prozess aus, nachdem seed.php geladen ist.
 *
 * Ein eigener Prozess ist noetig, weil jeder Pruefling mit exit() endet. Der
 * Ablaufblock von seed.php laeuft dabei nicht - es wird keine Datenbank
 * geoeffnet.
 *
 * @return array{code: int, stderr: string}
 */
function demoSeedCliRunExit(string $body): array
{
    $script = tempnam(sys_get_temp_dir(), 'seedexit') . '.php';
    $seed   = var_export(realpath(__DIR__ . '/../../private/demo/seed.php'), true);
    file_put_contents($script, "<?php\nrequire {$seed};\n{$body}\n");

    $proc = proc_open(
        [PHP_BINARY, $script],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes
    );
    stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($proc);
    unlink($script);

    return ['code' => $code, 'stderr' => $stderr];
}

/**
 * Database::getConnection() beendet bei einem Verbindungsfehler mit exit()
 * ohne Code. Ohne Waechter meldete der stuendliche Cron dann Erfolg, obwohl
 * nichts geschrieben wurde - nachgemessen, bevor der Waechter kam.
 */
test('ein ungeplantes exit() ohne Code wird zum Rueckgabewert 1', function () {
    $run = demoSeedCliRunExit("registerExitGuard();\necho '{\"message\":\"Database connection error\"}';\nexit();");
    assertSame(1, $run['code'], 'exit() ohne Code nach registerExitGuard()');
    assertTrue(str_contains($run['stderr'], 'unerwartet beendet'), 'Hinweis auf STDERR');
});

test('ein geplantes Ende behaelt seinen Rueckgabewert', function () {
    $ok = demoSeedCliRunExit("registerExitGuard();\nfinishRun(0);");
    assertSame(0, $ok['code'], 'finishRun(0)');
    assertSame('', $ok['stderr'], 'Erfolg bleibt still');

    $fail = demoSeedCliRunExit("registerExitGuard();\nfinishRun(1);");
    assertSame(1, $fail['code'], 'finishRun(1)');
    assertSame('', $fail['stderr'], 'keine zweite Meldung des Waechters zum geplanten Fehler');
});

// OI-118: Mit FOREIGN_KEY_CHECKS=0 greift ON DELETE CASCADE nicht; die Tabelle muss
// deshalb selbst in der Liste stehen, vor member_groups (Kinder vor Eltern).
test('DEMO_TABLES leert subgroup_parents vor member_groups', function () {
    $pos = array_search('subgroup_parents', DEMO_TABLES, true);
    assertTrue($pos !== false, 'subgroup_parents fehlt in DEMO_TABLES');
    assertTrue($pos < array_search('member_groups', DEMO_TABLES, true));
});

// OI-115: Zugehoerigkeitsverlauf wird mit den Gruppen geleert (Kinder vor Eltern).
test('DEMO_TABLES leert member_group_history vor member_groups', function () {
    $pos = array_search('member_group_history', DEMO_TABLES, true);
    assertTrue($pos !== false, 'member_group_history fehlt in DEMO_TABLES');
    assertTrue($pos < array_search('member_groups', DEMO_TABLES, true));
    assertTrue($pos < array_search('members', DEMO_TABLES, true));
});

// FI-8: clearAll() schaltet die Fremdschluesselpruefung ab, ON DELETE CASCADE
// greift dort nicht -- ein Abo-Link ueberlebte sonst die Ruecksetzung und gaelte
// fuer das neu angelegte Konto mit derselben user_id (OI-128).
// FI-26: Die Tabellen der Terminabstimmung verweisen auf Mitglieder, Gruppen,
// Termine und Terminarten. clearAll() schaltet die Fremdschluesselpruefung ab --
// stehengebliebene Zeilen zeigten sonst auf neu angelegte Saetze derselben ID.
test('DEMO_TABLES leert die Tabellen der Terminabstimmung vor ihren Eltern', function () {
    $order = ['poll_vote_choices', 'poll_votes', 'poll_appointments', 'poll_groups', 'poll_options', 'polls'];
    $prev = -1;
    foreach ($order as $t) {
        $pos = array_search($t, DEMO_TABLES, true);
        assertTrue($pos !== false, "{$t} fehlt in DEMO_TABLES");
        assertTrue($pos > $prev, "{$t} steht vor einer Kindtabelle");
        $prev = $pos;
    }
    foreach (['appointments', 'appointment_types', 'members', 'member_groups'] as $parent) {
        assertTrue(array_search('polls', DEMO_TABLES, true) < array_search($parent, DEMO_TABLES, true), "polls muss vor {$parent} geleert werden");
    }
});

test('DEMO_TABLES leert calendar_feeds vor users', function () {
    $pos = array_search('calendar_feeds', DEMO_TABLES, true);
    assertTrue($pos !== false, 'calendar_feeds fehlt in DEMO_TABLES');
    assertTrue($pos < array_search('users', DEMO_TABLES, true));
});

test('writePlan schreibt subgroup_parents aus dem Plan', function () {
    $plan    = buildDemoPlan(20260908, '2026-09-21');
    $db      = demoSeedCliPlanDb($plan);
    $written = writePlan($db, 'test_', $plan, 'probelauf');

    assertSame(count($plan['subgroup_parents']), $written['subgroup_parents']);
    assertSame(count($plan['subgroup_parents']), (int) $db->query('SELECT COUNT(*) FROM test_subgroup_parents')->fetchColumn());
});

test('writePlan schreibt die Abstimmungen und legt den Schalter polls_enabled an, wenn die Zeile fehlt', function () {
    $plan = buildDemoPlan(20260908, '2026-12-02', '12:00:00');
    $db   = demoSeedCliPlanDb($plan);
    // Migrierte Installation: Die Migration legt die Zeile nicht an.
    $db->exec("DELETE FROM test_system_settings WHERE setting_key = 'polls_enabled'");
    $db->exec('ALTER TABLE test_system_settings ADD COLUMN setting_type TEXT');
    $db->exec('ALTER TABLE test_system_settings ADD COLUMN category TEXT');
    $db->exec('ALTER TABLE test_system_settings ADD COLUMN description TEXT');

    $written = writePlan($db, 'test_', $plan, 'probelauf');

    $row = $db->query("SELECT setting_value, setting_type, category FROM test_system_settings WHERE setting_key = 'polls_enabled'")->fetch(PDO::FETCH_ASSOC);
    assertSame(['setting_value' => '1', 'setting_type' => 'boolean', 'category' => 'general'], $row);
    foreach (['polls', 'poll_options', 'poll_groups', 'poll_votes', 'poll_vote_choices', 'poll_appointments'] as $table) {
        assertSame(count($plan[$table]), $written[$table], "written {$table}");
        assertSame(count($plan[$table]), (int) $db->query("SELECT COUNT(*) FROM test_{$table}")->fetchColumn(), $table);
    }
});

test('writePlan aktualisiert polls_enabled, wenn die Zeile vorhanden ist', function () {
    $plan = buildDemoPlan(20260908, '2026-12-02', '12:00:00');
    $db   = demoSeedCliPlanDb($plan);
    writePlan($db, 'test_', $plan, 'probelauf');
    assertSame('1', $db->query("SELECT setting_value FROM test_system_settings WHERE setting_key = 'polls_enabled'")->fetchColumn());
    assertSame(1, (int) $db->query("SELECT COUNT(*) FROM test_system_settings WHERE setting_key = 'polls_enabled'")->fetchColumn());
});

test('DEMO_TABLES leert die Tabellen der Abstimmung vor ihren Eltern', function () {
    $pos = fn (string $t) => array_search($t, DEMO_TABLES, true);
    assertTrue($pos('poll_vote_choices') < $pos('poll_votes') && $pos('poll_votes') < $pos('polls'));
    assertTrue($pos('poll_appointments') < $pos('appointments') && $pos('poll_appointments') < $pos('polls'));
});
