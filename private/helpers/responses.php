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

// ============================================
// TERMINRUECKMELDUNG (FI-1)
// ============================================
//
// Spec: docs/superpowers/specs/2026-09-14-terminrueckmeldung-design.md
//
// Aufbau wie attendance.php: formende Funktionen entscheiden und kommen ohne
// Datenbank aus (tests/suites/responses_unit.php), holende fuehren SQL aus.

require_once __DIR__ . '/member_activity.php';
// attendanceExpectedMemberIds(): dieselbe Regel fuer "erwartet" wie die
// Anwesenheitszahlen im Kalender (Spec 2026-09-22-kalender-anwesenheit),
// hier direkt eingebunden statt sich auf die Ladereihenfolge des Aufrufers
// zu verlassen.
require_once __DIR__ . '/appointment_attendance.php';
require_once __DIR__ . '/group_history.php';  // groupAssignmentsSql(), groupAssignmentActiveOn()
require_once __DIR__ . '/groups.php';   // groupSortCompare() fuer responsesStaffing()

const RESPONSE_STATUSES = ['yes', 'no', 'maybe'];

/** Frist, wenn weder Terminart noch Einstellung einen brauchbaren Wert tragen. */
const RESPONSE_DEADLINE_DEFAULT_HOURS = 24;

/** 30 Tage. Laenger im Voraus plant kein Verein eine verbindliche Frist. */
const RESPONSE_DEADLINE_MAX_HOURS = 720;

const RESPONSE_COMMENT_MAX_LENGTH = 255;

/** Fenster fuer Termine ohne Rueckmeldung in der PWA-Terminliste: acht Wochen. */
const UPCOMING_INFO_DAYS = 56;

/** Vorgaben einer Terminart ohne Rueckmeldung. */
const RESPONSE_TYPE_DEFAULTS = [
    'responses_enabled'        => 0,
    'responses_names_visible'  => 0,
    'responses_require_excuse' => 0,
    'response_deadline_hours'  => null,
];

// ---- formend ---------------------------------------------------------------

/**
 * Stundenzahl aus Einstellung, Datenbank oder Anfrage; null, wenn unbrauchbar.
 */
function responseHoursFromRaw(mixed $raw): ?int
{
    if (is_int($raw)) {
        $value = $raw;
    } elseif (is_string($raw) && preg_match('/^\d+\z/', trim($raw)) === 1) {
        $value = (int) trim($raw);
    } else {
        return null;
    }

    return ($value >= 0 && $value <= RESPONSE_DEADLINE_MAX_HOURS) ? $value : null;
}

/**
 * Wirksame Frist: Terminart vor Einstellung vor Vorgabe.
 */
function responseDeadlineHours(mixed $typeHours, string $globalRaw): int
{
    return responseHoursFromRaw($typeHours)
        ?? responseHoursFromRaw($globalRaw)
        ?? RESPONSE_DEADLINE_DEFAULT_HOURS;
}

/**
 * Zeitpunkt der Frist als 'Y-m-d H:i:s'.
 *
 * Gerechnet in UTC, also ohne Zeitumstellung: Die Zuverlaessigkeit bildet
 * dieselbe Grenze in MySQL mit DATE_SUB auf DATETIME, und das kennt keine
 * Zeitzone. Liefen beide auseinander, waere eine Absage in der Oberflaeche
 * rechtzeitig und in der Statistik nicht.
 */
function responseDeadline(string $date, string $startTime, int $hours): string
{
    $utc = new DateTimeZone('UTC');
    $hours = max(0, $hours);

    return (new DateTimeImmutable("{$date} {$startTime}", $utc))
        ->modify("-{$hours} hours")
        ->format('Y-m-d H:i:s');
}

/**
 * Beide Werte als 'Y-m-d H:i:s' -- der Textvergleich ist dann chronologisch.
 *
 * $statusChangedAt ist lokale Wanduhrzeit, wie sie date('Y-m-d H:i:s') liefert
 * -- das UTC in responseDeadline() ist nur ein Rechenhilfsmittel, keine
 * eigene Zeitbasis.
 */
function responseIsLate(string $statusChangedAt, string $deadline): bool
{
    return $statusChangedAt > $deadline;
}

/**
 * $now ist lokale Wanduhrzeit, wie sie date('Y-m-d H:i:s') liefert -- das UTC
 * in responseDeadline() ist nur ein Rechenhilfsmittel, keine eigene Zeitbasis.
 */
function responseHasStarted(string $date, string $startTime, string $now): bool
{
    return $now >= "{$date} {$startTime}";
}

/** Fehlermeldung zur Eingabe oder null. */
function responseInputError(mixed $status, mixed $comment): ?string
{
    if (!is_string($status) || !in_array($status, RESPONSE_STATUSES, true)) {
        return "status muss 'yes', 'no' oder 'maybe' sein";
    }
    if ($comment !== null && !is_string($comment)) {
        return 'comment muss Text sein';
    }
    if (is_string($comment) && mb_strlen(trim($comment)) > RESPONSE_COMMENT_MAX_LENGTH) {
        return 'Die Bemerkung darf höchstens ' . RESPONSE_COMMENT_MAX_LENGTH . ' Zeichen lang sein';
    }

    return null;
}

function responseNormalizeComment(mixed $comment): ?string
{
    if (!is_string($comment)) {
        return null;
    }
    $comment = trim($comment);

    return $comment === '' ? null : $comment;
}

/**
 * Was mit dem Abwesenheitsantrag geschieht (Spec 5.4, Entscheidungen 3b, 4b und A1).
 *
 * Entscheidung 3b: Ein Antrag, den das Mitglied unabhaengig ueber exceptions
 * gestellt hat (nur verknuepft, $excuseCreatedByResponse = false), wird von
 * einer Rueckmeldung nie geaendert oder geloescht -- nur ein Antrag, den die
 * Rueckmeldung selbst angelegt hat.
 *
 * Entscheidung 4b: Ein neuer Antrag entsteht nur bei einem echten Wechsel auf
 * 'no'. Bleibt der Status 'no' (z. B. weil ein Verwalter den zuvor erzeugten
 * Antrag geloescht hat und nur die Bemerkung geaendert wird), entsteht keiner.
 *
 * Entscheidung A1 (Review, ergaenzt am 2026-09-15): Ein abgelehnter Antrag
 * blockiert keinen neuen. Bei einem echten Wechsel auf 'no' zaehlt ein
 * abgelehnter verknuepfter Antrag wie keiner -- es entsteht ein neuer bzw.
 * wird ein eigener, nicht abgelehnter Antrag verknuepft. Wechselt das Mitglied
 * danach von 'no' weg, loest 'unlink' die Verknuepfung; der abgelehnte Antrag
 * selbst bleibt unangetastet. Bei reiner Bemerkungsaenderung ('no' -> 'no')
 * bleibt ein abgelehnter Antrag verknuepft ('keep') -- das ist kein echter
 * Statuswechsel.
 *
 * @param ?string $newStatus null heisst: Antwort wird zurueckgenommen
 * @param ?string $excuseState Status des verknuepften Antrags, null ohne
 * @param bool $ownAbsenceExists Mitglied hat schon einen eigenen, nicht abgelehnten Antrag
 * @param bool $excuseCreatedByResponse Der verknuepfte Antrag wurde von einer Rueckmeldung angelegt, nicht nur verknuepft
 * @return 'none'|'create'|'link'|'update_reason'|'delete'|'unlink'|'keep'
 */
function responseExcuseAction(bool $requireExcuse, ?string $oldStatus, ?string $newStatus,
                              ?string $excuseState, bool $ownAbsenceExists,
                              bool $excuseCreatedByResponse): string
{
    if (!$requireExcuse) {
        return 'none';
    }

    $realChangeToNo = $newStatus === 'no' && $oldStatus !== 'no';

    if ($newStatus === 'no') {
        // A1: ein abgelehnter Antrag zaehlt bei einem echten Statuswechsel wie
        // keiner -- er blockiert weder einen neuen Antrag noch eine Verknuepfung.
        if ($excuseState === null || ($excuseState === 'rejected' && $realChangeToNo)) {
            // 4b: keine echte Statusaenderung -- der alte Antrag wurde entfernt
            // (etwa durch den Verwalter), eine reine Bemerkungsaenderung legt
            // keinen neuen an.
            if (!$realChangeToNo) {
                return 'none';
            }

            return $ownAbsenceExists ? 'link' : 'create';
        }

        if ($excuseState !== 'pending') {
            return 'keep';
        }

        // 3b: nur ein von der Rueckmeldung selbst angelegter Antrag wird mitgezogen.
        return $excuseCreatedByResponse ? 'update_reason' : 'keep';
    }

    if ($oldStatus === 'no' && $excuseState === 'pending') {
        // 3b: nur ein von der Rueckmeldung selbst angelegter Antrag wird geloescht.
        return $excuseCreatedByResponse ? 'delete' : 'keep';
    }

    if ($oldStatus === 'no' && $excuseState === 'rejected') {
        // A1: die Verknuepfung loest sich, der abgelehnte Antrag selbst bleibt bestehen.
        return 'unlink';
    }

    return $excuseState === null ? 'none' : 'keep';
}

/**
 * @param array<int, int> $expectedMemberIds
 * @param array<int, string> $statusByMember member_id => status
 * @return array{yes: int, no: int, maybe: int, open: int}
 */
function responseSummary(array $expectedMemberIds, array $statusByMember): array
{
    $summary = ['yes' => 0, 'no' => 0, 'maybe' => 0, 'open' => 0];

    foreach (array_unique($expectedMemberIds) as $memberId) {
        $status = $statusByMember[$memberId] ?? null;
        if ($status !== null && isset($summary[$status]) && $status !== 'open') {
            $summary[$status]++;
        } else {
            $summary['open']++;
        }
    }

    return $summary;
}

/**
 * Besetzung je Untergruppe (Spec 2026-10-01-register-statistik-besetzung, 5.1).
 *
 * $members sind die erwarteten Mitglieder eines Termins mit ihren
 * Untergruppen (subgroups aus groupsAttachToMembers()). Ein Doppelspieler
 * zaehlt in jeder seiner Untergruppen voll und erhoeht dort 'shared'. Wer in
 * keiner Untergruppe steht, landet in der Abschlusszeile mit group_id null.
 * Gibt es unter den Erwarteten keine Untergruppe, ist das Ergebnis leer --
 * dann gibt es keine Besetzung zu zeigen.
 *
 * @param array<int, array<string, mixed>> $members
 * @param array<int, string> $statusByMember member_id => yes|no|maybe
 * @return array<int, array{group_id: ?int, name: ?string, expected: int, yes: int, maybe: int, no: int, open: int, shared: int}>
 */
function responsesStaffing(array $members, array $statusByMember): array
{
    $empty   = ['expected' => 0, 'yes' => 0, 'maybe' => 0, 'no' => 0, 'open' => 0, 'shared' => 0];
    $bySub   = [];
    $meta    = [];
    $without = null;

    foreach ($members as $member) {
        $status = $statusByMember[(int) $member['member_id']] ?? null;
        $key    = in_array($status, ['yes', 'maybe', 'no'], true) ? $status : 'open';
        $subs   = $member['subgroups'] ?? [];

        if ($subs === []) {
            $without ??= ['group_id' => null, 'name' => null] + $empty;
            $without['expected']++;
            $without[$key]++;
            continue;
        }

        foreach ($subs as $sub) {
            $gid = (int) $sub['group_id'];
            if (!isset($bySub[$gid])) {
                $bySub[$gid] = ['group_id' => $gid, 'name' => (string) $sub['group_name']] + $empty;
                $meta[$gid]  = ['group_name' => (string) $sub['group_name'], 'sort_order' => (int) ($sub['sort_order'] ?? 0)];
            }
            $bySub[$gid]['expected']++;
            $bySub[$gid][$key]++;
            if (count($subs) > 1) {
                $bySub[$gid]['shared']++;
            }
        }
    }

    if ($bySub === []) {
        return [];
    }

    uksort($bySub, static fn (int $a, int $b) => groupSortCompare($meta[$a], $meta[$b]));
    $rows = array_values($bySub);

    if ($without !== null) {
        $rows[] = $without;
    }

    return $rows;
}

/**
 * Gegenueberstellung nach Beginn (Spec 5.6), als Mitglieds-IDs je Feld.
 *
 * @param array<int, int> $expectedMemberIds
 * @param array<int, string> $statusByMember
 * @param array<int, int> $presentMemberIds
 * @return array<string, array<int, int>>
 */
function responseComparison(array $expectedMemberIds, array $statusByMember, array $presentMemberIds): array
{
    $fields = [
        'yes_present' => [], 'yes_absent' => [],
        'no_present' => [], 'no_absent' => [],
        'maybe_present' => [], 'maybe_absent' => [],
        'none_present' => [], 'none_absent' => [],
    ];
    $present = array_flip($presentMemberIds);

    foreach (array_unique($expectedMemberIds) as $memberId) {
        $status = $statusByMember[$memberId] ?? null;
        if (!in_array($status, RESPONSE_STATUSES, true)) {
            $status = 'none';
        }
        $fields[$status . (isset($present[$memberId]) ? '_present' : '_absent')][] = $memberId;
    }

    return $fields;
}

/**
 * Eine Zeile je Mitglied, die erste gewinnt. Die holende Abfrage sortiert nach
 * Gruppenname -- ein Mitglied in zwei Gruppen erscheint unter der ersten.
 *
 * @param array<int, array<string, mixed>> $rows
 * @return array<int, array<string, mixed>> member_id => Zeile
 */
function responsesDedupeExpected(array $rows): array
{
    $out = [];
    foreach ($rows as $row) {
        $memberId = (int) $row['member_id'];
        if (!isset($out[$memberId])) {
            $out[$memberId] = $row;
        }
    }

    return $out;
}

/**
 * Einstellungen der Terminart aus einem Anfragekoerper.
 *
 * Nur mitgeschickte Felder aendern etwas: Das Terminart-PUT ist ein
 * Voll-Update (OI-54), und ein aelterer Client ohne diese Felder darf eine
 * eingeschaltete Rueckmeldung nicht still abschalten.
 *
 * @param array<string, int|null> $current
 * @return array<string, int|null>
 * @throws InvalidArgumentException bei ungueltiger Frist
 */
function responseTypeSettings(object $data, array $current): array
{
    $out = $current;

    foreach (['responses_enabled', 'responses_names_visible', 'responses_require_excuse'] as $flag) {
        if (property_exists($data, $flag)) {
            $out[$flag] = filter_var($data->$flag, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }
    }

    if (property_exists($data, 'response_deadline_hours')) {
        $raw = $data->response_deadline_hours;
        if ($raw === null || $raw === '') {
            $out['response_deadline_hours'] = null;
        } else {
            $hours = responseHoursFromRaw(is_int($raw) ? $raw : (is_string($raw) ? $raw : null));
            if ($hours === null) {
                throw new InvalidArgumentException(
                    'response_deadline_hours muss leer oder eine ganze Zahl von 0 bis '
                    . RESPONSE_DEADLINE_MAX_HOURS . ' sein'
                );
            }
            $out['response_deadline_hours'] = $hours;
        }
    }

    return $out;
}

// ---- holend ----------------------------------------------------------------

/** Termin mit den Einstellungen seiner Terminart, oder null. */
function responsesFetchAppointment($db, $database, int $appointmentId): ?array
{
    $prefix = $database->table('');
    $stmt = $db->prepare("
        SELECT a.appointment_id, a.title, a.date, a.start_time, a.end_time, a.location, a.description,
               a.type_id,
               t.type_name, t.color,
               COALESCE(t.responses_enabled, 0)        AS responses_enabled,
               COALESCE(t.responses_names_visible, 0)  AS responses_names_visible,
               COALESCE(t.responses_require_excuse, 0) AS responses_require_excuse,
               t.response_deadline_hours
        FROM {$prefix}appointments a
        LEFT JOIN {$prefix}appointment_types t ON t.type_id = a.type_id
        WHERE a.appointment_id = ?
    ");
    $stmt->execute([$appointmentId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row === false ? null : $row;
}

/**
 * Erwartete Mitglieder: Terminart -> Gruppe -> Mitglied, aktiv am Termindatum
 * und Mitglied der Gruppe am Termindatum (Gruppenzeitraum, Spec 2026-10-05).
 * Dieselbe Regel wie expectedPairsSql() (Soll-Menge; Stichtag a.date), hier
 * eigens gebaut, weil die Gruppennamen mitgebraucht werden. Ein Mitglied in
 * zwei Gruppen kommt zweimal -- entdoppelt wird mit responsesDedupeExpected().
 */
function responsesFetchExpected($db, $database, int $appointmentId): array
{
    $prefix = $database->table('');
    $stmt = $db->prepare("SELECT type_id, date FROM {$prefix}appointments WHERE appointment_id = ?");
    $stmt->execute([$appointmentId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row === false || $row['type_id'] === null) {
        return [];   // ohne Terminart gibt es keine erwarteten Mitglieder
    }

    return responsesFetchExpectedFor($db, $database, (int) $row['type_id'], (string) $row['date']);
}

/**
 * Wie responsesFetchExpected(), aber fuer eine Terminart und einen Tag, ohne
 * dass der Termin schon existiert (Abschluss einer Terminabstimmung, FI-26).
 */
function responsesFetchExpectedFor($db, $database, int $typeId, string $date): array
{
    $prefix = $database->table('');

    return responsesFetchExpectedFrom($db, $database, $date,
        "{$prefix}appointment_type_groups atg", 'atg.type_id = ?', [$typeId]);
}

/**
 * Wie responsesFetchExpectedFor(), fuer eine Terminart, die es noch nicht gibt
 * und die genau diese eine Gruppe haben wird (Abschluss einer Terminabstimmung
 * je Gruppe mit neu anzulegender Terminart, FI-26). Dieselbe Regel.
 */
function responsesFetchExpectedForGroup($db, $database, int $groupId, string $date): array
{
    return responsesFetchExpectedFrom($db, $database, $date,
        '(SELECT CAST(? AS SIGNED) AS group_id) atg', '1 = 1', [$groupId]);
}

/**
 * Gemeinsame Abfrage der Erwarteten. $source liefert die Gruppen als atg.group_id.
 */
function responsesFetchExpectedFrom($db, $database, string $date, string $source, string $where, array $params): array
{
    // Das Datum geht als Literal in die Abfrage (die Aktivitaetsregel nutzt es
    // mehrfach), deshalb strikt auf YYYY-MM-DD geprueft -- wie memberIsActiveOn().
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date) {
        throw new InvalidArgumentException("responsesFetchExpectedFor: invalid date '{$date}'");
    }

    $prefix      = $database->table('');
    $activity    = getMemberActivityWhere('m', "'" . $date . "'", false, $database);
    $assignments = groupAssignmentsSql($database);
    $activeOn    = groupAssignmentActiveOn('mga', "'" . $date . "'");

    $stmt = $db->prepare("
        SELECT m.member_id, m.name, m.surname, g.group_id, g.group_name
        FROM {$source}
        JOIN {$assignments} mga ON mga.group_id = atg.group_id AND {$activeOn}
        JOIN {$prefix}member_groups g ON g.group_id = mga.group_id
        JOIN {$prefix}members m ON m.member_id = mga.member_id AND {$activity}
        WHERE {$where}
        ORDER BY g.group_name, m.surname, m.name
    ");
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Antworten eines Termins, member_id => Zeile, mit dem Status des verknuepften Antrags.
 *
 * G2: dieselbe zusaetzliche JOIN-Bindung an Mitglied, Termin und
 * exception_type wie responsesFetchOneForUpdate() -- aus demselben Grund
 * (A2): eine wiederverwendete exception_id darf auch hier nie als
 * excuse_state eines fremden Antrags erscheinen.
 *
 * @return array<int, array<string, mixed>>
 */
function responsesFetchForAppointment($db, $database, int $appointmentId): array
{
    $prefix = $database->table('');
    $stmt = $db->prepare("
        SELECT r.member_id, r.status, r.comment, r.status_changed_at, r.updated_at,
               r.exception_id, r.exception_created, e.status AS excuse_state
        FROM {$prefix}appointment_responses r
        LEFT JOIN {$prefix}exceptions e ON e.exception_id = r.exception_id
            AND e.member_id = r.member_id AND e.appointment_id = r.appointment_id
            AND e.exception_type = 'absence'
        WHERE r.appointment_id = ?
    ");
    $stmt->execute([$appointmentId]);

    $out = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $out[(int) $row['member_id']] = $row;
    }

    return $out;
}

/** @return array<int, int> */
function responsesFetchPresentMemberIds($db, $database, int $appointmentId): array
{
    $prefix = $database->table('');
    $stmt = $db->prepare("SELECT DISTINCT member_id FROM {$prefix}records
                          WHERE appointment_id = ? AND status = 'present'");
    $stmt->execute([$appointmentId]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Mitglieder aus $memberIds, die sich selbst anmelden und antworten koennen
 * (OI-109): aktiver, verknuepfter Benutzer, kein Geraet. Eingeladene Konten
 * tragen das Mitglied erst nach der Aktivierung in member_id und fallen damit
 * von selbst heraus.
 *
 * @param array<int, int> $memberIds
 * @return array<int, true> member_id => true
 */
function responsesFetchMemberIdsWithAccess($db, $database, array $memberIds): array
{
    $memberIds = array_values(array_unique(array_map('intval', $memberIds)));
    if ($memberIds === []) {
        return [];
    }

    $prefix       = $database->table('');
    $placeholders = implode(',', array_fill(0, count($memberIds), '?'));
    $stmt = $db->prepare("SELECT DISTINCT member_id
                          FROM {$prefix}users
                          WHERE member_id IN ({$placeholders})
                            AND is_active = 1
                            AND account_status = 'active'
                            AND role <> 'device'");
    $stmt->execute($memberIds);

    $out = [];
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $memberId) {
        $out[(int) $memberId] = true;
    }

    return $out;
}

/**
 * Kommende Termine mit Rueckmeldung, zu denen das Mitglied erwartet ist.
 * Begrenzt auf 50: Die Liste ist zum Antworten da, nicht als Jahresplan.
 *
 * Termine von heute bleiben bis Tagesende enthalten, auch wenn sie schon
 * begonnen haben (seit 1.10.0): Auf dem Weg zum Termin will man ihn noch
 * nachsehen. Der Payload traegt dann started = true; eine eigene
 * Rueckmeldung nimmt der Server nach Beginn ohnehin nicht mehr an.
 *
 * @return array<int, int>
 */
function responsesFetchUpcomingIds($db, $database, int $memberId, string $now): array
{
    $prefix   = $database->table('');
    $activity = getMemberActivityWhere('m', 'a.date');

    $stmt = $db->prepare("
        SELECT DISTINCT a.appointment_id, a.date, a.start_time
        FROM {$prefix}appointments a
        JOIN {$prefix}appointment_types t ON t.type_id = a.type_id AND t.responses_enabled = 1
        JOIN {$prefix}appointment_type_groups atg ON atg.type_id = a.type_id
        JOIN {$prefix}member_group_assignments mga
             ON mga.group_id = atg.group_id AND mga.member_id = ?
        JOIN {$prefix}members m ON m.member_id = mga.member_id AND {$activity}
        WHERE a.date >= DATE(?)
        ORDER BY a.date, a.start_time
        LIMIT 50
    ");
    $stmt->execute([$memberId, $now]);

    return array_map(static fn ($r) => (int) $r['appointment_id'], $stmt->fetchAll(PDO::FETCH_ASSOC));
}

/**
 * Kommende Termine OHNE Rueckmeldung fuer die PWA-Terminliste (seit 1.10.0):
 * dieselben Gruppen- und Aktivitaetsregeln wie responsesFetchUpcomingIds(),
 * aber nur Terminarten ohne Rueckmeldung und nur im Fenster von heute bis
 * UPCOMING_INFO_DAYS Tage voraus.
 *
 * @return array<int, array> schlanke Eintraege, siehe responsesInfoItem()
 */
function responsesFetchUpcomingInfo($db, $database, int $memberId, string $now): array
{
    $prefix   = $database->table('');
    $activity = getMemberActivityWhere('m', 'a.date');
    $tage     = (int) UPCOMING_INFO_DAYS;

    // Der juengste eigene Entschuldigungsantrag je Termin (seit 1.12.0): Die
    // Karte bietet damit „Entschuldigen“ an oder zeigt den Stand. Juengster,
    // weil nach einer Ablehnung ein neuer Antrag moeglich ist.
    $latestAbsence = "SELECT e.exception_id FROM {$prefix}exceptions e
                      WHERE e.member_id = mga.member_id AND e.appointment_id = a.appointment_id
                        AND e.exception_type = 'absence'
                      ORDER BY e.exception_id DESC LIMIT 1";

    $stmt = $db->prepare("
        SELECT DISTINCT a.appointment_id, a.title, a.date, a.start_time, a.end_time,
               a.location, a.description, a.type_id, t.type_name, t.color,
               x.exception_id AS absence_id, x.status AS absence_status
        FROM {$prefix}appointments a
        JOIN {$prefix}appointment_types t
             ON t.type_id = a.type_id AND COALESCE(t.responses_enabled, 0) = 0
        JOIN {$prefix}appointment_type_groups atg ON atg.type_id = a.type_id
        JOIN {$prefix}member_group_assignments mga
             ON mga.group_id = atg.group_id AND mga.member_id = ?
        JOIN {$prefix}members m ON m.member_id = mga.member_id AND {$activity}
        LEFT JOIN {$prefix}exceptions x ON x.exception_id = ({$latestAbsence})
        WHERE a.date BETWEEN DATE(?) AND DATE(?) + INTERVAL {$tage} DAY
        ORDER BY a.date, a.start_time
    ");
    $stmt->execute([$memberId, $now, $now]);

    // Ohne Anwesenheit (OI-62, Etappe 2) antwortet exceptions mit 403: keine
    // eigene Entschuldigung ausliefern, die Karte bietet dann nichts an.
    $attendanceOn = isFeatureEnabled($db, $database, 'attendance');

    return array_map(static fn (array $row) => responsesInfoItem($row, $now, $attendanceOn),
                     $stmt->fetchAll(PDO::FETCH_ASSOC));
}

/**
 * Schlanker Eintrag ohne Zaehlung und Namen.
 *
 * started und own_absence tragen die Entschuldigung an der Karte (seit
 * 1.12.0): bis Terminbeginn beantragen, solange offen zurueckziehen.
 * Mit ausgeschalteter Anwesenheit ist own_absence immer null.
 */
function responsesInfoItem(array $row, string $now, bool $attendanceOn = true): array
{
    return [
        'started'     => responseHasStarted($row['date'], $row['start_time'], $now),
        'own_absence' => ($row['absence_id'] === null || !$attendanceOn) ? null : [
            'exception_id' => (int) $row['absence_id'],
            'status'       => $row['absence_status'],
        ],
        'appointment' => [
            'appointment_id'    => (int) $row['appointment_id'],
            'title'             => $row['title'],
            'date'              => $row['date'],
            'start_time'        => $row['start_time'],
            'end_time'          => $row['end_time'],
            'location'          => $row['location'],
            'description'       => $row['description'],
            'type_id'           => $row['type_id'] === null ? null : (int) $row['type_id'],
            'type_name'         => $row['type_name'],
            'color'             => $row['color'],
            'responses_enabled' => false,
        ],
    ];
}

/**
 * Eine Antwort mit Antragsstatus, gesperrt fuer die laufende Transaktion.
 *
 * Die JOIN-Bedingung bindet den verknuepften Antrag zusaetzlich an Mitglied,
 * Termin und exception_type = 'absence' (A2, Review): exception_id ist eine
 * fortlaufende ID -- geht ein Antrag verloren und eine andere Zeile erbt
 * zufaellig dieselbe ID (z. B. nach Loeschen und Neuanlegen), darf sie nie als
 * excuse_state eines fremden Antrags erscheinen. Passt sie nicht, liefert die
 * JOIN-Spalte NULL, exakt wie ohne Verknuepfung.
 */
function responsesFetchOneForUpdate($db, $database, int $appointmentId, int $memberId): ?array
{
    $prefix = $database->table('');
    $stmt = $db->prepare("
        SELECT r.response_id, r.status, r.comment, r.status_changed_at, r.exception_id,
               r.exception_created, e.status AS excuse_state
        FROM {$prefix}appointment_responses r
        LEFT JOIN {$prefix}exceptions e ON e.exception_id = r.exception_id
            AND e.member_id = r.member_id AND e.appointment_id = r.appointment_id
            AND e.exception_type = 'absence'
        WHERE r.appointment_id = ? AND r.member_id = ?
        FOR UPDATE
    ");
    $stmt->execute([$appointmentId, $memberId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row === false ? null : $row;
}

/**
 * Haengt jedem Termin 'responses' an: Summen und eigene Antwort, oder null bei
 * Terminarten ohne Rueckmeldung. Zwei Abfragen fuer die ganze Liste, nicht je Termin.
 *
 * 'own' bezieht sich immer auf das Mitglied des angemeldeten Kontos, unabhaengig von
 * einem etwaigen member_id-Filter der Liste, und kann eine Antwort zeigen, die nicht
 * mehr zaehlt, weil das Mitglied nicht mehr erwartet ist.
 *
 * @param array<int, array<string, mixed>> $appointments Zeilen mit responses_enabled
 * @return array<int, array<string, mixed>>
 */
function responsesAttachSummaries($db, $database, array $appointments, ?int $viewerMemberId): array
{
    $ids = [];
    foreach ($appointments as $a) {
        if ((int) ($a['responses_enabled'] ?? 0) === 1) {
            $ids[] = (int) $a['appointment_id'];
        }
    }

    $expectedBy = [];
    $statusBy   = [];

    if ($ids !== []) {
        $prefix       = $database->table('');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        // Gemeinsame Regel mit den Anwesenheitszahlen im Kalender
        // (attendanceExpectedMemberIds()); hier auf die Listenform gebracht,
        // die responseSummary() und responseComparison() erwarten.
        foreach (attendanceExpectedMemberIds($db, $database, $ids) as $appointmentId => $memberIds) {
            $expectedBy[$appointmentId] = array_keys($memberIds);
        }

        $stmt = $db->prepare("SELECT appointment_id, member_id, status
                              FROM {$prefix}appointment_responses
                              WHERE appointment_id IN ({$placeholders})");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $statusBy[(int) $row['appointment_id']][(int) $row['member_id']] = $row['status'];
        }
    }

    $enabled = array_flip($ids);
    foreach ($appointments as &$appointment) {
        $appointmentId = (int) $appointment['appointment_id'];
        if (!isset($enabled[$appointmentId])) {
            $appointment['responses'] = null;
            continue;
        }

        $summary = responseSummary($expectedBy[$appointmentId] ?? [], $statusBy[$appointmentId] ?? []);
        $summary['own'] = $viewerMemberId !== null ? ($statusBy[$appointmentId][$viewerMemberId] ?? null) : null;
        // Ob der Betrachter selbst zu diesem Termin erwartet wird -- Grundlage
        // dafuer, ob die Zelle in der Terminliste anklickbar ist (Nicht-Erwartete
        // ohne Verwaltungsrechte sehen nur die Summen, kein Modal).
        $summary['expected'] = $viewerMemberId !== null
            && in_array($viewerMemberId, $expectedBy[$appointmentId] ?? [], true);
        $appointment['responses'] = $summary;
    }
    unset($appointment);

    return $appointments;
}

/** Juengster eigener, nicht abgelehnter Abwesenheitsantrag zum Termin, oder null. */
function responsesFetchOwnAbsence($db, $database, int $appointmentId, int $memberId): ?array
{
    $prefix = $database->table('');
    $stmt = $db->prepare("
        SELECT exception_id, status FROM {$prefix}exceptions
        WHERE appointment_id = ? AND member_id = ?
          AND exception_type = 'absence' AND status <> 'rejected'
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$appointmentId, $memberId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row === false ? null : $row;
}

/**
 * Menge der Terminart-Gruppen aus den noch nicht entdoppelten erwarteten
 * Mitgliedern (responsesFetchExpected()).
 *
 * responsesFetchExpected() joint atg.group_id = mga.group_id = g.group_id --
 * jede Zeile traegt also bereits eine Gruppe der Terminart, eine eigene
 * Abfrage dafuer waere redundant. Vor responsesDedupeExpected() aufrufen,
 * sonst fehlen Gruppen der Mitglieder, die in mehreren Terminart-Gruppen
 * stehen und deren Zeile dedupliziert wurde.
 *
 * @param array<int, array<string, mixed>> $rows Rohzeilen aus responsesFetchExpected()
 * @return array<int, int>
 */
function responsesTermGroupIds(array $rows): array
{
    return array_values(array_unique(array_map(static fn ($r) => (int) $r['group_id'], $rows)));
}

// ---- Verlegen eines Termins (OI-124) ----------------------------------------

/**
 * Liest reset_responses aus dem Anfragekoerper eines Termin-PUT.
 *
 * null = nicht angegeben: Der Server fragt per 409 zurueck, wenn Zusagen
 * betroffen sind. Nur echte Wahrheitswerte gelten -- "true" als Text oder 1
 * sind ein Fehler, damit kein Client versehentlich zuruecksetzt.
 *
 * @return array{value: ?bool, error: bool}
 */
function responsesResetFlag(array $body): array
{
    if (!array_key_exists('reset_responses', $body)) {
        return ['value' => null, 'error' => false];
    }
    $value = $body['reset_responses'];

    return is_bool($value)
        ? ['value' => $value, 'error' => false]
        : ['value' => null, 'error' => true];
}

/**
 * Zaehlt Zusagen und "unsicher" der Termine -- das, was beim Verlegen
 * zurueckgesetzt wuerde. Absagen zaehlen nicht (Spec E1).
 *
 * @param int[] $appointmentIds
 * @return array{appointments: int, responses: int}
 */
function responsesCountResettable($db, string $prefix, array $appointmentIds): array
{
    if ($appointmentIds === []) {
        return ['appointments' => 0, 'responses' => 0];
    }
    $in = implode(',', array_fill(0, count($appointmentIds), '?'));
    $stmt = $db->prepare("SELECT COUNT(DISTINCT appointment_id) AS a, COUNT(*) AS r
                          FROM {$prefix}appointment_responses
                          WHERE appointment_id IN ({$in}) AND status IN ('yes', 'maybe')");
    $stmt->execute(array_map('intval', array_values($appointmentIds)));
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return ['appointments' => (int) $row['a'], 'responses' => (int) $row['r']];
}

/**
 * Loescht Zusagen und "unsicher" der Termine und liefert die Anzahl.
 *
 * Absagen bleiben (Spec E1). Ein verknuepfter Antrag bleibt stehen wie beim
 * Zuruecknehmen einer Rueckmeldung: responseExcuseAction() liefert fuer
 * yes/maybe -> null nie 'delete', nur 'none' oder 'keep'. Laeuft in der
 * Transaktion des Aufrufers.
 *
 * @param int[] $appointmentIds
 */
function responsesReset($db, string $prefix, array $appointmentIds): int
{
    if ($appointmentIds === []) {
        return 0;
    }
    $in = implode(',', array_fill(0, count($appointmentIds), '?'));
    $stmt = $db->prepare("DELETE FROM {$prefix}appointment_responses
                          WHERE appointment_id IN ({$in}) AND status IN ('yes', 'maybe')");
    $stmt->execute(array_map('intval', array_values($appointmentIds)));

    return $stmt->rowCount();
}

/**
 * 409-Koerper der Rueckfrage. Der Dubletten-409 (appointmentConflictBody)
 * traegt kein 'code' -- daran unterscheiden die Clients die beiden.
 *
 * @param array{appointments: int, responses: int} $count
 */
function responsesAffectedBody(array $count): array
{
    return [
        'code'         => 'responses_affected',
        'message'      => 'Für den Termin liegen Zusagen vor, Datum oder Beginn ändern sich',
        'appointments' => $count['appointments'],
        'responses'    => $count['responses'],
    ];
}
