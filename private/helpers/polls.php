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

/** Der früheste Vorschlag (Tag, bei gleichem Tag der ohne Uhrzeit zuerst), wie sortiert gespeichert. */
function pollFirstOption(array $options): array
{
    $first = null;
    foreach ($options as $option) {
        $key = $option['date'] . ' ' . ($option['start_time'] ?? '');
        if ($first === null || $key < $first[0]) {
            $first = [$key, $option];
        }
    }

    return $first[1];
}

/** Spätester Zeitpunkt der Frist: Beginn des ersten Vorschlags, ohne Uhrzeit das Ende seines Tages. */
function pollDeadlineLimit(array $options): DateTimeImmutable
{
    $first = pollFirstOption($options);
    $tz    = new DateTimeZone(POLL_TIMEZONE);
    $limit = $first['start_time'] !== null && $first['start_time'] !== ''
        ? new DateTimeImmutable($first['date'] . ' ' . $first['start_time'] . ':00', $tz)
        : (new DateTimeImmutable($first['date'] . ' 00:00:00', $tz))->modify('+1 day');

    return $limit->setTimezone(new DateTimeZone('UTC'));
}

/**
 * Standardfrist: Mitternacht Europe/Berlin zu Beginn des ersten Vorschlagstages, in UTC.
 * Ist die schon vorbei (erster Vorschlag heute), gilt die Grenze aus pollDeadlineLimit().
 * Null, wenn auch die vorbei ist.
 */
function pollDefaultExpiry(array $options, DateTimeImmutable $nowUtc): ?DateTimeImmutable
{
    $first    = pollFirstOption($options);
    $midnight = (new DateTimeImmutable($first['date'] . ' 00:00:00', new DateTimeZone(POLL_TIMEZONE)))
        ->setTimezone(new DateTimeZone('UTC'));
    if ($midnight > $nowUtc) {
        return $midnight;
    }
    $limit = pollDeadlineLimit($options);

    return $limit > $nowUtc ? $limit : null;
}

/** Frist aus der Eingabe "JJJJ-MM-TT HH:MM" (Europe/Berlin) oder "JJJJ-MM-TTTHH:MM"; null bei leer. */
function pollParseDeadline($raw): ?DateTimeImmutable
{
    if ($raw === null || $raw === '') {
        return null;
    }
    if (!is_string($raw) || !preg_match('/^(\d{4}-\d{2}-\d{2})[ T]([01]\d|2[0-3]):([0-5]\d)$/D', $raw, $m)
        || !pollValidDate($m[1])) {
        throw new InvalidArgumentException('Bitte gib die Frist als Datum mit Uhrzeit an.');
    }

    return (new DateTimeImmutable($m[1] . ' ' . $m[2] . ':' . $m[3] . ':00', new DateTimeZone(POLL_TIMEZONE)))
        ->setTimezone(new DateTimeZone('UTC'));
}

/**
 * Ablauf der Abstimmung: die gewünschte Frist, sonst der Standard. Eine gewünschte
 * Frist muss in der Zukunft und darf nicht nach dem ersten Vorschlag liegen.
 */
function pollResolveExpiry(array $options, $rawDeadline, DateTimeImmutable $nowUtc): DateTimeImmutable
{
    $deadline = pollParseDeadline($rawDeadline);
    if ($deadline === null) {
        $default = pollDefaultExpiry($options, $nowUtc);
        if ($default === null) {
            throw new InvalidArgumentException('Der erste Terminvorschlag liegt schon in der Vergangenheit.');
        }

        return $default;
    }
    if ($deadline <= $nowUtc) {
        throw new InvalidArgumentException('Die Frist muss in der Zukunft liegen.');
    }
    if ($deadline > pollDeadlineLimit($options)) {
        throw new InvalidArgumentException('Die Frist darf nicht nach dem ersten Terminvorschlag liegen.');
    }

    return $deadline;
}

/** Frist für die Oberfläche: "JJJJ-MM-TT HH:MM" in Europe/Berlin. */
function pollDeadlineLocal(string $expiresAtUtc): string
{
    return (new DateTimeImmutable($expiresAtUtc, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone(POLL_TIMEZONE))->format('Y-m-d H:i');
}

/** Zugang der öffentlichen Seite: 32 Hex-Zeichen (128 Bit), hält den Link kurz. */
function pollNewToken(): string
{
    return bin2hex(random_bytes(16));
}

/**
 * Beschriftung der Gruppenauswahl auf der öffentlichen Seite: die Bezeichnung
 * der Untergruppen (z. B. „Register“) nur, wenn alle Gruppen Untergruppen sind.
 *
 * @param list<bool> $isSubgroup je Gruppe der Abstimmung
 */
function pollGroupLabel(array $isSubgroup, string $subgroupLabel): string
{
    return $isSubgroup !== [] && !in_array(false, $isSubgroup, true) ? $subgroupLabel : 'Gruppe';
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

/**
 * Terminarten, deren Gruppen genau [$groupId] sind: die einzigen, die beim
 * Abschluss je Gruppe zur Wahl stehen (Spec 4.4, sperren statt warnen).
 *
 * @param Database $database
 * @return list<array{id: int, name: string}>
 */
function pollExactTypeChoices(PDO $db, $database, int $groupId): array
{
    $prefix = $database->table('');
    $stmt = $db->prepare("SELECT t.type_id, t.type_name
                          FROM {$prefix}appointment_types t
                          JOIN {$prefix}appointment_type_groups atg ON atg.type_id = t.type_id
                          GROUP BY t.type_id, t.type_name
                          HAVING COUNT(*) = 1 AND MIN(atg.group_id) = ?
                          ORDER BY t.type_name, t.type_id");
    $stmt->execute([$groupId]);

    $types = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $types[] = ['id' => (int) $row['type_id'], 'name' => (string) $row['type_name']];
    }

    return $types;
}

/**
 * Wer den Vorschlag im Geltungsbereich angekreuzt hat (gemeinsam: 0, je Gruppe: die Gruppe).
 *
 * @param Database $database
 * @return list<array{member_id: int, name: string, surname: string}>
 */
function pollChoosers(PDO $db, $database, int $pollId, int $optionId, int $scope): array
{
    $prefix = $database->table('');
    $stmt = $db->prepare("SELECT DISTINCT m.member_id, m.name, m.surname
                          FROM {$prefix}poll_votes v
                          JOIN {$prefix}poll_vote_choices c ON c.vote_id = v.vote_id AND c.option_id = ?
                          JOIN {$prefix}members m ON m.member_id = v.member_id
                          WHERE v.poll_id = ? AND v.scope_group_id = ?
                          ORDER BY m.surname, m.name, m.member_id");
    $stmt->execute([$optionId, $pollId, $scope]);

    $out = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $out[] = ['member_id' => (int) $row['member_id'], 'name' => (string) $row['name'], 'surname' => (string) $row['surname']];
    }

    return $out;
}

/**
 * Teilt die Ankreuzer in erwartete (werden Zusagen) und nicht erwartete.
 *
 * @param list<array{member_id: int, name: string, surname: string}> $choosers
 * @param array<int, array> $expectedRows Zeilen aus responsesFetchExpectedFor() (Dubletten erlaubt)
 * @return array{0: list<array>, 1: list<array>}
 */
function pollSplitExpected(array $choosers, array $expectedRows): array
{
    $expected = [];
    foreach ($expectedRows as $row) {
        $expected[(int) $row['member_id']] = true;
    }
    $yes = [];
    $not = [];
    foreach ($choosers as $member) {
        if (isset($expected[$member['member_id']])) {
            $yes[] = $member;
        } else {
            $not[] = $member;
        }
    }

    return [$yes, $not];
}

/** Wahlen: Liste verschiedener ids aus $optionIds (leer erlaubt), sonst null. */
function pollChoicesFrom($input, array $optionIds): ?array
{
    if (!is_array($input) || !array_is_list($input) || count($input) > POLL_MAX_OPTIONS) {
        return null;
    }
    $choices = [];
    foreach ($input as $id) {
        if (!is_int($id) || !in_array($id, $optionIds, true) || isset($choices[$id])) {
            return null;
        }
        $choices[$id] = $id;
    }

    return array_values($choices);
}

/** Stimmen je Vorschlag im Geltungsbereich: {option_id: n}. */
function pollVoteCounts(PDO $db, string $prefix, int $pollId, int $scope, array $optionIds): array
{
    $counts = array_fill_keys($optionIds, 0);
    $stmt = $db->prepare("SELECT c.option_id, COUNT(*) AS n
                          FROM {$prefix}poll_votes v
                          JOIN {$prefix}poll_vote_choices c ON c.vote_id = v.vote_id
                          WHERE v.poll_id = ? AND v.scope_group_id = ?
                          GROUP BY c.option_id");
    $stmt->execute([$pollId, $scope]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $counts[(int) $row['option_id']] = (int) $row['n'];
    }

    return $counts;
}

/**
 * Stimme eines Mitglieds speichern oder ersetzen. Gemeinsam für die öffentliche Seite
 * und die Check-in-App. Läuft in der Transaktion des Aufrufers, in der die
 * Abstimmungszeile gesperrt ist; Zustand und Revision prüft der Aufrufer. Kein Commit,
 * kein Rollback, keine Ausgabe.
 *
 * @param Database $database
 * @param int $groupId Gruppe, die in der Stimme gespeichert wird (bei per_group zugleich der Geltungsbereich)
 * @param mixed $choicesInput Liste von Vorschlags-ids
 * @return array{ok: true, counts: ?array}|array{ok: false, status: int, message: string}
 */
function pollCastVote(PDO $db, $database, array $poll, array $options, int $memberId, int $groupId, $choicesInput): array
{
    $prefix    = $database->table('');
    $pollId    = (int) $poll['poll_id'];
    $optionIds = array_column($options, 'id');

    $choices = pollChoicesFrom($choicesInput, $optionIds);
    if ($choices === null) {
        return ['ok' => false, 'status' => 400, 'message' => 'Bitte prüfe deine Terminauswahl.'];
    }

    $scope = $poll['mode'] === 'per_group' ? $groupId : 0;
    $find  = $db->prepare("SELECT vote_id FROM {$prefix}poll_votes
                           WHERE poll_id = ? AND member_id = ? AND scope_group_id = ? FOR UPDATE");
    $find->execute([$pollId, $memberId, $scope]);
    $voteId = $find->fetchColumn();
    if ($voteId === false) {
        $db->prepare("INSERT INTO {$prefix}poll_votes (poll_id, member_id, group_id, scope_group_id, updated_at)
                      VALUES (?, ?, ?, ?, ?)")
           ->execute([$pollId, $memberId, $groupId, $scope, gmdate('Y-m-d H:i:s')]);
        $voteId = (int) $db->lastInsertId();
    } else {
        $voteId = (int) $voteId;
        $db->prepare("UPDATE {$prefix}poll_votes SET group_id = ?, updated_at = ? WHERE vote_id = ?")
           ->execute([$groupId, gmdate('Y-m-d H:i:s'), $voteId]);
        $db->prepare("DELETE FROM {$prefix}poll_vote_choices WHERE vote_id = ?")->execute([$voteId]);
    }
    $insert = $db->prepare("INSERT INTO {$prefix}poll_vote_choices (vote_id, option_id) VALUES (?, ?)");
    foreach ($choices as $optionId) {
        $insert->execute([$voteId, $optionId]);
    }

    return [
        'ok'     => true,
        'counts' => $poll['visibility'] === 'counts' ? pollVoteCounts($db, $prefix, $pollId, $scope, $optionIds) : null,
    ];
}

/**
 * Gruppen aus $pollGroupIds, in denen das Mitglied heute (Europe/Berlin) ist, bei heute aktivem
 * Mitglied. Dieselbe Regel wie pollFindMember(), nur ohne Namen. Reihenfolge: sort_order der
 * Gruppe, dann id; die erste ist bei gemeinsamen Abstimmungen die gespeicherte Gruppe.
 *
 * @param Database $database
 * @param list<int> $pollGroupIds
 * @return list<int>
 */
function pollMemberGroups(PDO $db, $database, int $memberId, array $pollGroupIds): array
{
    if ($pollGroupIds === []) {
        return [];
    }
    $prefix       = $database->table('');
    $today        = new DateTimeImmutable('now', new DateTimeZone(POLL_TIMEZONE));
    $dateSql      = $db->quote($today->format('Y-m-d'));
    $assignments  = groupAssignmentsSql($database);
    $groupActive  = groupAssignmentActiveOn('ga', $dateSql);
    $memberActive = getMemberActivityWhere('m', $dateSql, false, $database);
    $marks        = implode(',', array_fill(0, count($pollGroupIds), '?'));
    $stmt = $db->prepare("SELECT DISTINCT g.group_id, g.sort_order
                          FROM {$prefix}members m
                          JOIN {$assignments} ga ON ga.member_id = m.member_id
                          JOIN {$prefix}member_groups g ON g.group_id = ga.group_id
                          WHERE m.member_id = ? AND ga.group_id IN ({$marks}) AND {$groupActive} AND {$memberActive}
                          ORDER BY g.sort_order, g.group_id");
    $stmt->execute(array_merge([$memberId], $pollGroupIds));

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Offene Abstimmungen für ein angemeldetes Mitglied (Check-in-App, offene Punkte): je
 * Abstimmung ein Eintrag, bei "je Gruppe" je Gruppe des Mitglieds einer. Nie Token oder Namen;
 * Zahlen nur bei Sichtbarkeit counts und nach eigener Stimme.
 *
 * @param Database $database
 * @return list<array{poll_id: int, group_id: ?int, group_name: ?string, title: string, description: ?string,
 *                    expires_at: string, revision: string, options: list<array>, my_choices: ?list<int>, counts?: array}>
 */
function pollsOpenForMember(PDO $db, $database, int $memberId): array
{
    $prefix = $database->table('');
    $stmt = $db->prepare("SELECT DISTINCT p.* FROM {$prefix}polls p
                          JOIN {$prefix}poll_groups pg ON pg.poll_id = p.poll_id
                          WHERE p.status = 'open' AND p.expires_at > ?
                          ORDER BY p.expires_at, p.poll_id");
    $stmt->execute([gmdate('Y-m-d H:i:s')]);

    $entries = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $poll) {
        $pollId = (int) $poll['poll_id'];
        $groups = pollLoadGroups($db, $database, $pollId);
        $mine   = pollMemberGroups($db, $database, $memberId, array_column($groups, 'id'));
        if ($mine === []) {
            continue;
        }
        $options   = pollLoadOptions($db, $database, $pollId);
        $optionIds = array_column($options, 'id');
        $revision  = pollRevision($poll, $options, $groups);
        $names     = array_column($groups, 'name', 'id');
        $perGroup  = $poll['mode'] === 'per_group';

        foreach ($perGroup ? $mine : [$mine[0]] as $groupId) {
            $scope = $perGroup ? $groupId : 0;
            $vote  = $db->prepare("SELECT vote_id FROM {$prefix}poll_votes WHERE poll_id = ? AND member_id = ? AND scope_group_id = ?");
            $vote->execute([$pollId, $memberId, $scope]);
            $voteId = $vote->fetchColumn();

            $myChoices = null;
            if ($voteId !== false) {
                $rows = $db->prepare("SELECT option_id FROM {$prefix}poll_vote_choices WHERE vote_id = ?");
                $rows->execute([(int) $voteId]);
                $chosen    = array_map('intval', $rows->fetchAll(PDO::FETCH_COLUMN));
                $myChoices = array_values(array_filter($optionIds, static fn(int $id): bool => in_array($id, $chosen, true)));
            }

            $entry = [
                'poll_id'     => $pollId,
                'group_id'    => $perGroup ? $groupId : null,
                'group_name'  => $perGroup ? ($names[$groupId] ?? null) : null,
                'title'       => (string) $poll['title'],
                'description' => $poll['description'] === null ? null : (string) $poll['description'],
                'expires_at'  => (string) $poll['expires_at'],
                'revision'    => $revision,
                'options'     => array_map(static fn(array $o): array => [
                    'option_id'  => $o['id'],
                    'date'       => $o['date'],
                    'start_time' => $o['start_time'],
                    'end_time'   => $o['end_time'],
                ], $options),
                'my_choices'  => $myChoices,
            ];
            if ($poll['visibility'] === 'counts' && $myChoices !== null) {
                $entry['counts'] = pollVoteCounts($db, $prefix, $pollId, $scope, $optionIds);
            }
            $entries[] = $entry;
        }
    }

    return $entries;
}
