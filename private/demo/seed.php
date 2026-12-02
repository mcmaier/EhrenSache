<?php

/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 *
 * Copyright (c) 2026 Martin Maier
 *
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 */

/**
 * Schreibt den Demo-Bestand in die Datenbank.
 *
 * Aufruf:
 *   php private/demo/seed.php [--yes] [--seed=<int>] [--reference-date=Y-m-d]
 *                             [--password=<klartext>] [--quiet]
 *
 * ACHTUNG: Das Skript LEERT die Fachtabellen. Ohne --yes fragt es vorher nach.
 *
 * Was der Plan liefert, wird hier nur geschrieben. Alles Gewürfelte steht in
 * plan.php; hier entstehen ausschließlich die Geheimnisse: Hashes für PIN und
 * Passwort, Token und TOTP-Secret für die Geräte.
 */
declare(strict_types=1);

require_once __DIR__ . '/../helpers/bootstrap.php';
require_once __DIR__ . '/plan.php';

// Seit 1.24.0 leert der Generator die Tabellen der Terminabstimmung (FI-26).
// Davor: Seit 1.23.0 leert der Generator calendar_feeds (Kalender-Abo, FI-8).
// Davor: Seit 1.21.0 leert der Generator member_group_history (Gruppenzeitraum, OI-115).
// Davor: Seit 1.20.0 schreibt der Generator subgroup_parents (Register gehören zu Gruppen).
// Davor: Seit 1.11.0 leert und schreibt der Generator appointment_series samt
// appointments.series_id/is_detached; ältere Schemata kennen beides nicht. Davor war 1.8.0 die Schwelle
// (member_groups mit is_subgroup/sort_order), davor 1.7.0
// (appointment_responses).
const DEMO_MIN_SCHEMA = '1.24.0';

/**
 * Einstellungen, deren Zeile die Migration nicht anlegt und die writePlan() deshalb
 * selbst anlegt, wenn sie fehlt: Schlüssel => [Typ, Kategorie, Beschreibung].
 */
const DEMO_CREATABLE_SETTINGS = [
    'polls_enabled' => ['boolean', 'general', 'Terminabstimmung: Abstimmen ohne Konto über einen Link (setzt die Terminplanung voraus)'],
];

/**
 * Reihenfolge beim Leeren: Kinder vor Eltern.
 * system_settings fehlt bewusst — dort wird aktualisiert, nicht gelöscht.
 */
const DEMO_TABLES = [
    'poll_vote_choices',
    'poll_votes',
    'poll_appointments',
    'poll_groups',
    'poll_options',
    'polls',
    'appointment_responses',
    'work_session_log',
    'work_sessions',
    'exceptions',
    'records',
    'appointment_type_groups',
    'appointments',
    'appointment_series',
    'appointment_types',
    'activity_type_appointment_types',
    'activity_type_groups',
    'activity_types',
    'member_group_history',
    'member_group_assignments',
    'subgroup_parents',
    'membership_dates',
    'members',
    'member_groups',
    'calendar_feeds',
    'users',
    'rate_limits',
    'email_verification_tokens',
    'password_reset_tokens',
    'import_logs',
];

/**
 * Kommandozeile auswerten.
 *
 * Wirft bei fehlerhafter Eingabe, statt den Prozess zu beenden: So lässt sich
 * die Auswertung prüfen, ohne einen Unterprozess zu starten. Der Ablauf am Ende
 * der Datei fängt die Ausnahme und beendet mit Code 1.
 *
 * @param array<int, string> $argv
 * @return array{yes: bool, seed: int, reference_date: string, password: string, quiet: bool}
 */
function parseOptions(array $argv): array
{
    $options = [
        'yes'            => false,
        'seed'           => 20260908,
        'reference_date' => date('Y-m-d'),
        'password'       => 'probelauf',
        'quiet'          => false,
    ];

    foreach (array_slice($argv, 1) as $arg) {
        if ($arg === '--yes') {
            $options['yes'] = true;
        } elseif ($arg === '--quiet') {
            $options['quiet'] = true;
        } elseif (str_starts_with($arg, '--seed=')) {
            $options['seed'] = (int) substr($arg, 7);
        } elseif (str_starts_with($arg, '--reference-date=')) {
            $date = substr($arg, 17);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) {
                throw new InvalidArgumentException("Ungültiger Stichtag: {$date} (erwartet YYYY-MM-DD)");
            }
            $options['reference_date'] = $date;
        } elseif (str_starts_with($arg, '--password=')) {
            $options['password'] = substr($arg, 11);
        } else {
            throw new InvalidArgumentException("Unbekannte Option: {$arg}");
        }
    }

    return $options;
}

/**
 * Prüft den festen Stations-Token aus der Konfiguration ('demo_station_token').
 *
 * null bleibt null (dann würfelt writePlan() wie bisher). Ein gesetzter Wert
 * muss 32 bis 64 Zeichen aus Buchstaben und Ziffern haben: Die Spalte
 * api_token fasst 64 Zeichen, und der Token steht öffentlich in einer URL.
 * Wirft statt zu beenden — wie parseOptions().
 */
function demoStationToken(?string $token): ?string
{
    if ($token === null) {
        return null;
    }
    if (!preg_match('/^[A-Za-z0-9]{32,64}$/', $token)) {
        throw new InvalidArgumentException(
            "demo_station_token in config.php ist ungültig: 32 bis 64 Zeichen aus Buchstaben und Ziffern erwartet."
        );
    }

    return $token;
}

/**
 * Ein Aufruf über den Webserver würde die Datenbank eines Besuchers leeren.
 *
 * Rückgabewert 1 statt exit('…'): Ein exit mit Text endet mit 0. Manche
 * Aufgabenplaner im Shared Hosting starten Skripte über php-cgi — dort landet
 * der Cron genau hier und meldete sonst stündlich Erfolg, ohne je etwas
 * geschrieben zu haben.
 */
function requireCli(): void
{
    if (php_sapi_name() !== 'cli') {
        http_response_code(403);
        echo 'Nur über die Kommandozeile aufrufbar.';
        exit(1);
    }
}

/**
 * Beendet den Lauf mit einem geplanten Rückgabewert.
 *
 * Jedes Ende des Ablaufs geht hierüber, damit der Wächter aus
 * registerExitGuard() geplante von ungeplanten Enden unterscheiden kann.
 */
function finishRun(int $code): void
{
    if (!defined('DEMO_SEED_EXIT_PLANNED')) {
        define('DEMO_SEED_EXIT_PLANNED', true);
    }

    exit($code);
}

/**
 * Macht aus einem ungeplanten Ende einen Fehler.
 *
 * Database::getConnection() aus config.php beantwortet einen Verbindungsfehler
 * mit einer JSON-Meldung auf STDOUT und exit() ohne Code — für die API richtig,
 * für den Cron fatal: Er meldete Erfolg, obwohl nichts geschrieben wurde.
 * Nachgemessen. Ein exit(1) in einer Shutdown-Funktion überschreibt den
 * Rückgabewert des vorherigen exit().
 */
function registerExitGuard(): void
{
    register_shutdown_function(static function (): void {
        if (defined('DEMO_SEED_EXIT_PLANNED')) {
            return;
        }

        fwrite(STDERR, "seed.php: Lauf unerwartet beendet, der Demo-Bestand wurde nicht geschrieben.\n");
        exit(1);
    });
}

/**
 * Prüft den Schemastand.
 *
 * Verlangt wird DEMO_MIN_SCHEMA (Begründung an der Konstante). Der
 * Update-Assistent stempelt bei jeder Migration deren to-Version in
 * schema_version — eine aktualisierte Installation trägt daher mindestens
 * diesen Stand als letzten Stempel.
 */
function assertSchema(PDO $db, string $prefix): void
{
    $stmt = $db->query("SELECT version FROM {$prefix}schema_version");
    $rows = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];

    if ($rows === []) {
        throw new RuntimeException('Kein Eintrag in schema_version — ist die Installation abgeschlossen?');
    }

    usort($rows, 'version_compare');
    $current = (string) end($rows);

    if (version_compare($current, DEMO_MIN_SCHEMA, '<')) {
        throw new RuntimeException(
            "Schemastand {$current} ist zu alt (erwartet mindestens " . DEMO_MIN_SCHEMA . "). "
            . 'Bitte zuerst den Update-Assistenten unter /update ausführen.'
        );
    }
}

/**
 * Entscheidet, ob die Zielanzeige erscheint.
 *
 * Unterdrückt wird sie nur, wenn beides gesetzt ist: `--quiet` **und** `--yes`.
 * Das ist der Cron-Fall — dort liest die Anzeige niemand, und rund zwanzig
 * Zeilen je Lauf bedeuten bei einem stündlichen Job je nach Konfiguration eine
 * Mail pro Stunde.
 *
 * Ohne `--yes` erscheint sie **immer**, auch mit `--quiet`: Wer aufgefordert
 * wird, LOESCHEN zu tippen, muss sehen, was er löscht. Eine stille Rückfrage
 * wäre gefährlicher als eine laute Ausgabe lästig ist.
 */
function showTargetListing(bool $yes, bool $quiet): bool
{
    return !$quiet || !$yes;
}

/**
 * Nennt das Ziel und verlangt eine Bestätigung.
 *
 * Ohne diese Anzeige wäre nicht erkennbar, welche Datenbank getroffen wird —
 * und das Skript löscht. Zur Ausnahme siehe showTargetListing().
 */
function confirmTarget(PDO $db, string $prefix, string $dbName, bool $yes, bool $quiet = false): void
{
    if (showTargetListing($yes, $quiet)) {
        echo "Ziel:      Datenbank '{$dbName}', Präfix '{$prefix}'\n";
        echo "Folgende Tabellen werden GELEERT:\n";

        foreach (DEMO_TABLES as $table) {
            $stmt  = $db->query("SELECT COUNT(*) FROM {$prefix}{$table}");
            $count = $stmt !== false ? (int) $stmt->fetchColumn() : 0;
            printf("  %-32s %6d Zeile(n)\n", $table, $count);
        }
    }

    if ($yes) {
        if (!$quiet) {
            echo "\n--yes gesetzt, keine Rückfrage.\n";
        }

        return;
    }

    echo "\nZum Fortfahren LOESCHEN eingeben: ";
    $answer = trim((string) fgets(STDIN));

    if ($answer !== 'LOESCHEN') {
        echo "Abgebrochen.\n";
        finishRun(0);
    }
}

/**
 * Leert die Fachtabellen.
 *
 * Bewusst `DELETE` und nicht `TRUNCATE`: TRUNCATE löst in MySQL ein implizites
 * COMMIT aus. Der ganze Lauf steht aber in einer Transaktion, damit ein Fehler
 * beim Schreiben keine halb geleerte Datenbank hinterlässt — mit TRUNCATE wäre
 * das rollBack() wirkungslos und die Daten trotzdem weg.
 *
 * Auto-Increment-Werte bleiben dabei stehen. Das ist folgenlos, weil der
 * Generator alle IDs ausdrücklich setzt.
 */
function clearAll(PDO $db, string $prefix): void
{
    $db->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (DEMO_TABLES as $table) {
        $db->exec("DELETE FROM {$prefix}{$table}");
    }
    $db->exec('SET FOREIGN_KEY_CHECKS = 1');
}

/**
 * Fügt Zeilen in eine Tabelle ein.
 *
 * Die Spaltenliste wird aus den Schlüsseln der ersten Zeile abgeleitet und
 * das Prepared Statement einmal vorbereitet. Jede weitere Zeile muss exakt
 * dieselben Schlüssel in derselben Reihenfolge tragen — gebunden wird nach
 * Position, nicht nach Name. Eine abweichende Zeile würde sonst
 * stillschweigend in die falschen Spalten geschrieben, statt laut zu
 * scheitern.
 *
 * @param array<int, array<string, mixed>> $rows
 */
function insertRows(PDO $db, string $prefix, string $table, array $rows): int
{
    if ($rows === []) {
        return 0;
    }

    $columns = array_keys($rows[0]);
    // Backticks: appointment_series hat eine Spalte `until`, ein Schlüsselwort.
    $columnList  = implode(', ', array_map(fn (string $c): string => "`{$c}`", $columns));
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));

    $stmt = $db->prepare("INSERT INTO {$prefix}{$table} ({$columnList}) VALUES ({$placeholders})");

    foreach ($rows as $index => $row) {
        if (array_keys($row) !== $columns) {
            throw new RuntimeException(
                "insertRows: Tabelle '{$table}', Zeile {$index}: Schlüssel weichen von der ersten Zeile ab "
                . '(erwartet ' . implode(', ', $columns) . ', erhalten ' . implode(', ', array_keys($row)) . ').'
            );
        }
        $stmt->execute(array_values($row));
    }

    return count($rows);
}

/**
 * Zufälliges 32-stelliges Base32-Secret für TOTP-Geräte.
 *
 * Alphabet und Länge wie an anderer Stelle im Produktivcode (siehe
 * private/helpers/totp.php), damit ein erzeugtes Gerät dieselben Regeln
 * erfüllt wie ein über die Oberfläche angelegtes.
 */
function demoBase32Secret(): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret   = '';
    for ($i = 0; $i < 32; $i++) {
        $secret .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }

    return $secret;
}

/**
 * Löst die Platzhalter 'member', 'manager' und 'admin' aus dem Plan in
 * tatsächliche Benutzer-IDs auf (3 = Mitgliedskonto, 2 = Schriftführung/Manager,
 * 1 = Vereinsverwaltung/Admin, siehe demoApproverFor() in plan.php). `null`
 * bleibt `null`. Der Plan kennt keine Konten, siehe Kommentar über
 * buildExceptions() und buildWorkSessions() in plan.php.
 */
function demoResolveActor(string|int|null $value): int|null
{
    if ($value === 'member') {
        return 3;
    }
    if ($value === 'manager') {
        return 2;
    }
    if ($value === 'admin') {
        return 1;
    }

    return $value;
}

/**
 * Schreibt den vollständigen Bestand und gibt Tabellenname => geschriebene
 * Zeilen zurück. Hier — und nur hier — entstehen die Geheimnisse: Passwort-
 * und PIN-Hashes, Geräte-Token und TOTP-Secret. plan.php kennt sie bewusst
 * nicht, sonst wäre der Plan nicht reproduzierbar (password_hash() salzt bei
 * jedem Aufruf neu).
 *
 * Reihenfolge: Eltern vor Kindern. Eine Abweichung vom Vorgabetext ist
 * bewusst: `members` steht vor `users`, nicht danach — `users.member_id` ist
 * ein Fremdschlüssel auf `members.member_id` (`users_ibfk_member_id1`), und
 * das Benutzerkonto 'user@musterhausen.example' hängt an Mitglied 1. Mit
 * users vor members würde dieser INSERT unter MySQL mit aktiven
 * Fremdschlüsselprüfungen scheitern (clearAll() schaltet sie am Ende wieder
 * ein). member_groups vor members ist unkritisch, da keine Abhängigkeit in
 * beide Richtungen besteht — hier trotzdem vorgezogen, um alle Stammdaten
 * ohne Fremdschlüssel zuerst zu schreiben.
 *
 * @return array<string, int>
 */
function writePlan(PDO $db, string $prefix, array $plan, string $password, ?string $stationToken = null): array
{
    $written = [];

    // 1. Einstellungen. rowCount() taugt hier nicht als Existenzprüfung: Es
    // liefert 0, wenn der Wert schon stimmte, nicht nur wenn der Schlüssel
    // fehlt. Deshalb vorher per SELECT prüfen. Ein fehlender Schlüssel wird
    // nicht stillschweigend übersprungen, sondern als Warnung gemeldet —
    // sonst bliebe z. B. der Vereinsname falsch, ohne dass es auffiele.
    $settingsWritten = 0;
    $existsStmt = $db->prepare("SELECT COUNT(*) FROM {$prefix}system_settings WHERE setting_key = ?");
    $updateStmt = $db->prepare("UPDATE {$prefix}system_settings SET setting_value = ?, updated_by = NULL WHERE setting_key = ?");
    foreach ($plan['settings'] as $key => $value) {
        $existsStmt->execute([$key]);
        $missing = (int) $existsStmt->fetchColumn() === 0;
        if ($missing && isset(DEMO_CREATABLE_SETTINGS[$key])) {
            // Die Migration legt die Zeile dieses Schalters nicht an (ohne Zeile gilt der
            // Default „aus“). Der Generator legt sie an, sonst bliebe die Funktion aus.
            [$type, $category, $description] = DEMO_CREATABLE_SETTINGS[$key];
            $db->prepare("INSERT INTO {$prefix}system_settings (setting_key, setting_value, setting_type, category, description) VALUES (?, ?, ?, ?, ?)")
               ->execute([$key, $value, $type, $category, $description]);
            $settingsWritten++;
            continue;
        }
        if ($missing) {
            fwrite(STDERR, "Warnung: setting_key '{$key}' existiert nicht — übersprungen.\n");
            continue;
        }
        $updateStmt->execute([$value, $key]);
        $settingsWritten++;
    }
    $written['system_settings'] = $settingsWritten;

    // 2. member_groups (vorgezogen, siehe Hinweis oben — keine Abhängigkeit
    // zu members/users in beide Richtungen).
    $written['member_groups'] = insertRows($db, $prefix, 'member_groups', $plan['groups']);
    // Register → Gruppen (OI-118); nach member_groups, beide Spalten sind Fremdschlüssel darauf.
    $written['subgroup_parents'] = insertRows($db, $prefix, 'subgroup_parents', $plan['subgroup_parents']);

    // 3. members. `pin` ist im Plan Klartext und darf nicht in die
    // Datenbank — ersetzt durch pin_hash, mit pin_updated_at nur, wenn eine
    // PIN vorliegt.
    $now = date('Y-m-d H:i:s');
    $memberRows = [];
    foreach ($plan['members'] as $member) {
        $pin = $member['pin'];
        unset($member['pin']);
        $member['pin_hash']       = $pin !== null ? password_hash($pin, PASSWORD_DEFAULT) : null;
        $member['pin_updated_at'] = $pin !== null ? $now : null;
        $memberRows[] = $member;
    }
    $written['members'] = insertRows($db, $prefix, 'members', $memberRows);

    // 4. users. Konten (role !== 'device') bekommen ein Passwort-Hash, Geräte
    // bekommen Token und TOTP-Secret. Die Kiosk-Station bekommt den festen
    // Token aus der Konfiguration, wenn einer gesetzt ist — sonst wie jedes
    // Gerät einen gewürfelten.
    $userRows = [];
    foreach ($plan['users'] as $user) {
        $isDevice = $user['role'] === 'device';
        $isKiosk  = $isDevice && $user['device_type'] === 'kiosk';
        $user['password_hash'] = $isDevice ? null : password_hash($password, PASSWORD_DEFAULT);
        $user['api_token']     = $isKiosk && $stationToken !== null
            ? $stationToken
            : ($isDevice ? bin2hex(random_bytes(24)) : null);
        $user['totp_secret']   = $isDevice ? demoBase32Secret() : null;
        $userRows[] = $user;
    }
    $written['users'] = insertRows($db, $prefix, 'users', $userRows);

    // 5. Restliche Stammdaten, unverändert aus dem Plan.
    $written['member_group_assignments'] = insertRows($db, $prefix, 'member_group_assignments', $plan['member_group_assignments']);
    $written['membership_dates']         = insertRows($db, $prefix, 'membership_dates', $plan['membership_dates']);
    $written['appointment_types']        = insertRows($db, $prefix, 'appointment_types', $plan['appointment_types']);
    $written['appointment_type_groups']  = insertRows($db, $prefix, 'appointment_type_groups', $plan['appointment_type_groups']);
    $written['activity_types']           = insertRows($db, $prefix, 'activity_types', $plan['activity_types']);
    $written['activity_type_groups']     = insertRows($db, $prefix, 'activity_type_groups', $plan['activity_type_groups']);

    // 6. appointment_series vor appointments (appointments.series_id zeigt
    // dorthin). exdates ist im Plan eine Liste, in der Tabelle JSON — wie
    // seriesSaveExdates() es schreibt. created_by = 1 (Admin).
    $seriesRows = [];
    foreach ($plan['appointment_series'] as $series) {
        $series['exdates']    = json_encode(array_values($series['exdates']));
        $series['created_by'] = 1;
        $seriesRows[] = $series;
    }
    $written['appointment_series'] = insertRows($db, $prefix, 'appointment_series', $seriesRows);

    // appointments. created_by = 1 (Admin), is_auto_created = 0.
    $appointmentRows = [];
    foreach ($plan['appointments'] as $appointment) {
        $appointment['created_by']      = 1;
        $appointment['is_auto_created'] = 0;
        $appointmentRows[] = $appointment;
    }
    $written['appointments'] = insertRows($db, $prefix, 'appointments', $appointmentRows);

    // 7. records, unverändert.
    $written['records'] = insertRows($db, $prefix, 'records', $plan['records']);

    // 8. exceptions, work_sessions, work_session_log: Platzhalter 'member'
    // und 'manager' durch die tatsächlichen Benutzer-IDs ersetzen.
    $exceptionRows = [];
    foreach ($plan['exceptions'] as $exception) {
        $exception['created_by']  = demoResolveActor($exception['created_by']);
        $exception['approved_by'] = demoResolveActor($exception['approved_by']);
        $exceptionRows[] = $exception;
    }
    $written['exceptions'] = insertRows($db, $prefix, 'exceptions', $exceptionRows);

    // appointment_responses, unverändert. Nach exceptions, weil exception_id
    // dorthin zeigen dürfte; der Plan setzt es durchweg auf null.
    $written['appointment_responses'] = insertRows($db, $prefix, 'appointment_responses', $plan['appointment_responses']);

    // Terminabstimmung (FI-26), Eltern vor Kindern. Nach appointments und members
    // (poll_appointments, poll_votes), appointment_types und member_groups.
    foreach (['polls', 'poll_options', 'poll_groups', 'poll_votes', 'poll_vote_choices', 'poll_appointments'] as $pollTable) {
        $written[$pollTable] = insertRows($db, $prefix, $pollTable, $plan[$pollTable]);
    }

    // work_sessions: kein Feld active_member — es ist eine generierte
    // virtuelle Spalte (siehe Kommentar über buildWorkSessions() in
    // plan.php) und darf im INSERT nicht auftauchen, sonst weist MySQL ihn
    // ab.
    $sessionRows = [];
    foreach ($plan['work_sessions'] as $session) {
        $session['created_by']  = demoResolveActor($session['created_by']);
        $session['approved_by'] = demoResolveActor($session['approved_by']);
        $sessionRows[] = $session;
    }
    $written['work_sessions'] = insertRows($db, $prefix, 'work_sessions', $sessionRows);

    $logRows = [];
    foreach ($plan['work_session_log'] as $log) {
        $log['changed_by'] = demoResolveActor($log['changed_by']);
        $logRows[] = $log;
    }
    $written['work_session_log'] = insertRows($db, $prefix, 'work_session_log', $logRows);

    return $written;
}

// ---------------------------------------------------------------------
// Ablauf
// ---------------------------------------------------------------------
//
// Läuft nur, wenn diese Datei direkt aufgerufen wurde — nicht bei einem
// require_once aus der Testsuite. Ohne diese Schranke würde schon das Laden
// der Testsuite parseOptions() mit den Argumenten des Testrunners aufrufen,
// eine echte Datenbankverbindung öffnen und mit exit() den gesamten
// Testlauf abwürgen.
//
// Zweiter Einstieg: cron.php definiert DEMO_SEED_ENTRY und setzt $argv, weil
// viele Aufgabenplaner im Shared Hosting keine Argumente übergeben können.
$isMainScript = (isset($_SERVER['SCRIPT_FILENAME'])
        && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__)
    || (defined('DEMO_SEED_ENTRY') && DEMO_SEED_ENTRY === true);

if ($isMainScript) {
    requireCli();
    registerExitGuard();

    try {
        $options      = parseOptions($argv);
        $stationToken = demoStationToken(appConfig()['demo_station_token']);
    } catch (InvalidArgumentException $e) {
        fwrite(STDERR, $e->getMessage() . "\n");
        finishRun(1);
    }

    $database = new Database(appConfig()['db']);
    $db       = $database->getConnection();
    $prefix   = $database->table('');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    try {
        assertSchema($db, $prefix);
    } catch (RuntimeException $e) {
        fwrite(STDERR, $e->getMessage() . "\n");
        finishRun(1);
    }

    $dbName = (string) $db->query('SELECT DATABASE()')->fetchColumn();

    confirmTarget($db, $prefix, $dbName, $options['yes'], $options['quiet']);

    // Uhrzeit des tatsächlichen Laufs, nicht nur das Datum: buildWorkSessions()
    // braucht sie, damit die eine laufende Sitzung im Bestand vor diesem
    // Zeitpunkt beginnt statt auf einem gewürfelten Slot zwischen 08:00 und
    // 18:45 — sonst könnte sie in der Zukunft liegen (siehe Docblock dort).
    $plan = buildDemoPlan($options['seed'], $options['reference_date'], date('H:i:s'));

    try {
        $db->beginTransaction();
        clearAll($db, $prefix);
        $written = writePlan($db, $prefix, $plan, $options['password'], $stationToken);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        fwrite(STDERR, 'Fehler beim Schreiben, Transaktion zurückgerollt: ' . $e->getMessage() . "\n");
        finishRun(1);
    }

    if (!$options['quiet']) {
        echo "\nGeschrieben:\n";
        foreach ($written as $table => $count) {
            printf("  %-32s %6d Zeile(n)\n", $table, $count);
        }

        echo "\nVerein:    " . DEMO_ORG_NAME . "\n";
        echo "Stichtag:  {$options['reference_date']}\n";
        echo "Saat:      {$options['seed']}\n";
        echo "\nKonten (Passwort: {$options['password']}):\n";
        echo "  admin@musterhausen.example    (admin)\n";
        echo "  manager@musterhausen.example  (manager, Mitglied M" . sprintf('%03d', DEMO_MANAGER_MEMBER_ID) . ")\n";
        echo "  user@musterhausen.example     (Mitglied M" . sprintf('%03d', DEMO_PUBLIC_PIN_MEMBER_ID) . ")\n";
        echo "\nÖffentliche Stations-PIN: M" . sprintf('%03d', DEMO_PUBLIC_PIN_MEMBER_ID) . ' / ' . DEMO_PUBLIC_PIN . "\n";
        echo $stationToken !== null
            ? "Stations-Token: fest aus config.php (demo_station_token).\n"
            : "Der Stations-Token steht im Dashboard unter Geräte (bei jedem Lauf neu).\n";
    }

    finishRun(0);
}
