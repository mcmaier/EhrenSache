<?php
/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 *
 * Copyright (c) 2026 Martin Maier
 *
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 *
 * Teile: Christian (chadam77), PR 13, überarbeitet 2026-12
 */
declare(strict_types=1);

/**
 * Fachlogik der Terminabstimmung (FI-26): Validierung, Ablauf, Namensabgleich,
 * Revision und Zustand. Rein fachlich, ohne HTTP; Fehler als
 * InvalidArgumentException mit deutscher Meldung.
 */

const POLL_MAX_OPTIONS = 50;
const POLL_TIMEZONE    = 'Europe/Berlin';

/** Gültiges Datum JJJJ-MM-TT. */
function pollValidDate($date): bool
{
    return is_string($date) && preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $date, $parts)
        && (int) $parts[1] <= 9998 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
}

/** Uhrzeit HH:MM oder null. */
function pollTime($value): ?string
{
    if ($value === null || $value === '') {
        return null;
    }
    if (!is_string($value) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $value)) {
        throw new InvalidArgumentException('Bitte gib Start- und Endzeiten im Format Stunde:Minute an.');
    }
    return $value;
}

/**
 * Titel und Beschreibung.
 *
 * @return array{0: string, 1: ?string}
 */
function pollNormalizeText(array $data): array
{
    $title = is_string($data['title'] ?? null) ? trim($data['title']) : '';
    if ($title === '' || mb_strlen($title, 'UTF-8') > 120) {
        throw new InvalidArgumentException('Bitte gib einen Titel mit höchstens 120 Zeichen an.');
    }
    $description = $data['description'] ?? '';
    if (!is_string($description) || mb_strlen($description, 'UTF-8') > 2000) {
        throw new InvalidArgumentException('Die Beschreibung darf höchstens 2.000 Zeichen lang sein.');
    }
    $description = trim($description);

    return [$title, $description === '' ? null : $description];
}

/**
 * Terminvorschläge prüfen, sortieren, Dubletten ablehnen.
 *
 * @return list<array{date: string, start_time: ?string, end_time: ?string}>
 */
function pollNormalizeOptions($input): array
{
    if (!is_array($input) || $input === [] || count($input) > POLL_MAX_OPTIONS) {
        throw new InvalidArgumentException('Bitte gib einen bis 50 Terminvorschläge an.');
    }

    $options = [];
    foreach ($input as $option) {
        $date = is_array($option) ? ($option['date'] ?? null) : null;
        if (!pollValidDate($date)) {
            throw new InvalidArgumentException('Bitte gib für jeden Vorschlag ein gültiges Datum an.');
        }
        $start = pollTime($option['start_time'] ?? null);
        $end   = pollTime($option['end_time'] ?? null);
        if ($start !== null && $end !== null && $end < $start) {
            throw new InvalidArgumentException('Die Endzeit darf nicht vor der Startzeit liegen.');
        }

        $key = $date . ' ' . ($start ?? '') . ' ' . ($end ?? '');
        if (isset($options[$key])) {
            throw new InvalidArgumentException('Ein Terminvorschlag wurde doppelt eingegeben.');
        }
        $options[$key] = ['date' => $date, 'start_time' => $start, 'end_time' => $end];
    }

    ksort($options, SORT_STRING);

    return array_values($options);
}

/** Ablauf: Mitternacht Europe/Berlin nach dem letzten Vorschlagstag, in UTC. */
function pollExpiry(array $options): DateTimeImmutable
{
    $lastDate = max(array_map(static fn(array $option): string => $option['date'], $options));
    $midnight = new DateTimeImmutable($lastDate . ' 00:00:00', new DateTimeZone(POLL_TIMEZONE));

    return $midnight->modify('+1 day')->setTimezone(new DateTimeZone('UTC'));
}

/** Name für den Abgleich: Leerraum zusammenfassen, trimmen, kleinschreiben; null wenn leer. */
function pollNormalizeName($name): ?string
{
    if (!is_string($name) || strlen($name) > 400) {
        return null;
    }
    $clean = preg_replace('/[\p{Z}\s]+/u', ' ', $name);
    if ($clean === null || trim($clean) === '') {
        return null;
    }

    return mb_strtolower(trim($clean), 'UTF-8');
}

/**
 * Das eine heute (Europe/Berlin) aktive Mitglied der Gruppe mit diesem Namen.
 * $firstName/$lastName sind bereits mit pollNormalizeName() normalisiert.
 * Null bei keinem oder mehreren Treffern.
 *
 * @param Database $database
 */
function pollFindMember(PDO $db, $database, int $groupId, string $firstName, string $lastName): ?int
{
    $prefix       = $database->table('');
    $today        = new DateTimeImmutable('now', new DateTimeZone(POLL_TIMEZONE));
    $dateSql      = $db->quote($today->format('Y-m-d'));
    $assignments  = groupAssignmentsSql($database);
    $groupActive  = groupAssignmentActiveOn('ga', $dateSql);
    $memberActive = getMemberActivityWhere('m', $dateSql, false, $database);
    $stmt = $db->prepare("SELECT DISTINCT m.member_id, m.name, m.surname
                          FROM {$prefix}members m
                          JOIN {$assignments} ga ON ga.member_id = m.member_id
                          WHERE ga.group_id = ? AND {$groupActive} AND {$memberActive}");
    $stmt->execute([$groupId]);

    $memberId = null;
    while ($member = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if (pollNormalizeName($member['name']) === $firstName && pollNormalizeName($member['surname']) === $lastName) {
            if ($memberId !== null) {
                return null;
            }
            $memberId = (int) $member['member_id'];
        }
    }

    return $memberId;
}

/**
 * Prüfsumme dessen, was ein Abstimmender gesehen hat: ändert sich eines davon
 * zwischen Laden und Absenden, ist die Stimme veraltet.
 *
 * @param array $poll Zeile aus polls (title, description, visibility)
 * @param list<array{date: string, start_time: ?string, end_time: ?string}> $options
 * @param list<array{id: int, name: string}> $groups
 */
function pollRevision(array $poll, array $options, array $groups): string
{
    usort($groups, static fn(array $a, array $b): int => (int) $a['id'] <=> (int) $b['id']);
    $groupList = array_map(static fn(array $g): array => [(int) $g['id'], (string) $g['name']], $groups);
    $optionList = array_map(
        static fn(array $o): array => [$o['date'], $o['start_time'] ?? null, $o['end_time'] ?? null],
        array_values($options)
    );

    return hash('sha256', json_encode([
        $poll['title'], $poll['description'] ?? null, $poll['visibility'], $optionList, $groupList,
    ], JSON_THROW_ON_ERROR));
}

/** Zustand: 'closed' (abgeschlossen), 'ended' (abgelaufen, noch offen) oder 'open'. */
function pollState(array $pollRow, DateTimeImmutable $nowUtc): string
{
    if (($pollRow['status'] ?? '') === 'closed') {
        return 'closed';
    }
    $expires = new DateTimeImmutable((string) $pollRow['expires_at'], new DateTimeZone('UTC'));

    return $expires <= $nowUtc ? 'ended' : 'open';
}

/**
 * Terminvorschläge einer Abstimmung, in der Reihenfolge des Speicherns (sort_order).
 * Die EINE Quelle für Revision und Ausgabe: Verwaltung und öffentliche Seite müssen
 * dieselbe Reihenfolge sehen, sonst weicht die Revision ab.
 *
 * @param Database $database
 * @return list<array{id: int, date: string, start_time: ?string, end_time: ?string}>
 */
function pollLoadOptions(PDO $db, $database, int $pollId): array
{
    $prefix = $database->table('');
    $stmt = $db->prepare("SELECT option_id, option_date, start_time, end_time
                          FROM {$prefix}poll_options WHERE poll_id = ?
                          ORDER BY sort_order, option_id");
    $stmt->execute([$pollId]);

    $options = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $options[] = [
            'id'         => (int) $row['option_id'],
            'date'       => (string) $row['option_date'],
            'start_time' => $row['start_time'] === null ? null : substr((string) $row['start_time'], 0, 5),
            'end_time'   => $row['end_time'] === null ? null : substr((string) $row['end_time'], 0, 5),
        ];
    }

    return $options;
}

/**
 * Gruppen einer Abstimmung mit der beim Anlegen eingefrorenen Bezeichnung, nach id.
 *
 * @param Database $database
 * @return list<array{id: int, name: string}>
 */
function pollLoadGroups(PDO $db, $database, int $pollId): array
{
    $prefix = $database->table('');
    $stmt = $db->prepare("SELECT group_id, group_name FROM {$prefix}poll_groups WHERE poll_id = ? ORDER BY group_id");
    $stmt->execute([$pollId]);

    $groups = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $groups[] = ['id' => (int) $row['group_id'], 'name' => (string) $row['group_name']];
    }

    return $groups;
}
