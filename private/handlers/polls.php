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
 * Terminabstimmung (FI-26), Verwaltung: Liste, Detail, Anlegen, Bearbeiten, Löschen,
 * Vorschau und Abschluss mit Übernahme in Termine.
 * Admin und Manager; Session und Bearer-Token. Die Fachlogik steht in helpers/polls.php.
 */

require_once __DIR__ . '/../helpers/appointment_create.php';   // appointmentCheck(), appointmentCreate()

function pollsRespond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
}

/** Frist der Abstimmung aus dem Rumpf (Feld deadline) oder der Standard; Fehler als InvalidArgumentException. */
function pollsExpiry(array $options, array $data): string
{
    return pollResolveExpiry($options, $data['deadline'] ?? null, new DateTimeImmutable('now', new DateTimeZone('UTC')))
        ->format('Y-m-d H:i:s');
}

/** Gruppen für die Auswahl im Dashboard, Untergruppen (Register) markiert. */
function pollsGroupList(PDO $db, string $prefix): array
{
    $groups = $db->query("SELECT group_id AS id, group_name AS name, is_subgroup
                          FROM {$prefix}member_groups ORDER BY sort_order, group_name, group_id")
                 ->fetchAll(PDO::FETCH_ASSOC);
    foreach ($groups as &$group) {
        $group['id']          = (int) $group['id'];
        $group['is_subgroup'] = (int) $group['is_subgroup'] === 1;
    }

    return $groups;
}

/** Terminarten mit den ids ihrer Gruppen. */
function pollsTypeList(PDO $db, string $prefix): array
{
    $types = $db->query("SELECT type_id AS id, type_name AS name FROM {$prefix}appointment_types ORDER BY type_name")
                ->fetchAll(PDO::FETCH_ASSOC);
    $links = $db->query("SELECT type_id, group_id FROM {$prefix}appointment_type_groups ORDER BY group_id")
                ->fetchAll(PDO::FETCH_ASSOC);
    $byType = [];
    foreach ($links as $link) {
        $byType[(int) $link['type_id']][] = (int) $link['group_id'];
    }
    foreach ($types as &$type) {
        $type['id']        = (int) $type['id'];
        $type['group_ids'] = $byType[$type['id']] ?? [];
    }

    return $types;
}

/** Ganzzahl-id aus JSON (int oder Ziffernfolge), sonst null. */
function pollsId($value): ?int
{
    if (is_int($value) && $value > 0) {
        return $value;
    }
    if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
        return (int) $value;
    }

    return null;
}

/**
 * Art, Terminart/Gruppen und Zwischenstände prüfen.
 *
 * @return array{mode: string, type_id: ?int, visibility: string, groups: list<array{id: int, name: string}>}
 */
function pollsNormalizeScope(PDO $db, string $prefix, array $data): array
{
    $visibility = $data['visibility'] ?? 'none';
    if (!in_array($visibility, ['none', 'counts'], true)) {
        throw new InvalidArgumentException('Bitte wähle, ob Zwischenstände angezeigt werden.');
    }

    $mode = $data['mode'] ?? null;
    $all  = [];
    foreach (pollsGroupList($db, $prefix) as $group) {
        $all[$group['id']] = $group['name'];
    }

    if ($mode === 'joint') {
        $typeId = pollsId($data['type_id'] ?? null);
        if ($typeId === null) {
            throw new InvalidArgumentException('Bitte wähle eine Terminart.');
        }
        $exists = $db->prepare("SELECT COUNT(*) FROM {$prefix}appointment_types WHERE type_id = ?");
        $exists->execute([$typeId]);
        if ((int) $exists->fetchColumn() === 0) {
            throw new InvalidArgumentException('Die gewählte Terminart gibt es nicht.');
        }
        $stmt = $db->prepare("SELECT group_id FROM {$prefix}appointment_type_groups WHERE type_id = ? ORDER BY group_id");
        $stmt->execute([$typeId]);
        $groups = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $groupId) {
            if (isset($all[(int) $groupId])) {
                $groups[] = ['id' => (int) $groupId, 'name' => $all[(int) $groupId]];
            }
        }
        if ($groups === []) {
            throw new InvalidArgumentException('Die gewählte Terminart hat keine Gruppen.');
        }

        return ['mode' => 'joint', 'type_id' => $typeId, 'visibility' => $visibility, 'groups' => $groups];
    }

    if ($mode === 'per_group') {
        $ids = $data['group_ids'] ?? null;
        if (!is_array($ids) || $ids === []) {
            throw new InvalidArgumentException('Bitte wähle mindestens eine Gruppe.');
        }
        $groups = [];
        foreach ($ids as $raw) {
            $id = pollsId($raw);
            if ($id === null || !isset($all[$id])) {
                throw new InvalidArgumentException('Bitte prüfe die ausgewählten Gruppen.');
            }
            $groups[$id] = ['id' => $id, 'name' => $all[$id]];
        }
        ksort($groups);

        return ['mode' => 'per_group', 'type_id' => null, 'visibility' => $visibility, 'groups' => array_values($groups)];
    }

    throw new InvalidArgumentException('Bitte wähle, ob gemeinsam oder je Gruppe abgestimmt wird.');
}

/** Schreibt Vorschläge und Gruppen einer Abstimmung (nach dem Löschen der alten). */
function pollsWriteChildren(PDO $db, string $prefix, int $pollId, array $options, array $groups): void
{
    $insertOption = $db->prepare("INSERT INTO {$prefix}poll_options (poll_id, option_date, start_time, end_time, sort_order)
                                  VALUES (?, ?, ?, ?, ?)");
    foreach ($options as $index => $option) {
        $insertOption->execute([$pollId, $option['date'], $option['start_time'], $option['end_time'], $index]);
    }
    $insertGroup = $db->prepare("INSERT INTO {$prefix}poll_groups (poll_id, group_id, group_name) VALUES (?, ?, ?)");
    foreach ($groups as $group) {
        $insertGroup->execute([$pollId, $group['id'], $group['name']]);
    }
}

function pollsList(PDO $db, $database): void
{
    $prefix = $database->table('');
    $rows = $db->query("SELECT p.poll_id, p.title, p.mode, p.status, p.expires_at, p.created_at,
                               u.name AS creator_name,
                               (SELECT COUNT(*) FROM {$prefix}poll_votes v WHERE v.poll_id = p.poll_id) AS votes
                        FROM {$prefix}polls p
                        LEFT JOIN {$prefix}users u ON u.user_id = p.created_by
                        ORDER BY p.created_at DESC, p.poll_id DESC")->fetchAll(PDO::FETCH_ASSOC);

    $now   = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $polls = [];
    foreach ($rows as $row) {
        $polls[] = [
            'id'           => (int) $row['poll_id'],
            'title'        => $row['title'],
            'mode'         => $row['mode'],
            'status'       => $row['status'],
            'state'        => pollState($row, $now),
            'expires_at'   => $row['expires_at'],
            'created_at'   => $row['created_at'],
            'creator_name' => $row['creator_name'],
            'votes'        => (int) $row['votes'],
        ];
    }

    pollsRespond(200, ['success' => true, 'data' => [
        'polls'  => $polls,
        'groups' => pollsGroupList($db, $prefix),
        'types'  => pollsTypeList($db, $prefix),
    ]]);
}

function pollsDetail(PDO $db, $database, int $id): void
{
    $prefix = $database->table('');
    $stmt = $db->prepare("SELECT * FROM {$prefix}polls WHERE poll_id = ?");
    $stmt->execute([$id]);
    $poll = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$poll) {
        pollsRespond(404, ['success' => false, 'message' => 'Abstimmung nicht gefunden']);
        return;
    }

    $options = pollLoadOptions($db, $database, $id);
    $groups  = pollLoadGroups($db, $database, $id);

    // Stimmen: [member_id][scope_group_id] => [option_id, ...]
    $votes = [];
    $voteStmt = $db->prepare("SELECT v.member_id, v.scope_group_id, c.option_id
                              FROM {$prefix}poll_votes v
                              LEFT JOIN {$prefix}poll_vote_choices c ON c.vote_id = v.vote_id
                              WHERE v.poll_id = ?
                              ORDER BY c.option_id");
    $voteStmt->execute([$id]);
    while ($row = $voteStmt->fetch(PDO::FETCH_ASSOC)) {
        $member = (int) $row['member_id'];
        $scope  = (int) $row['scope_group_id'];
        $votes[$member][$scope] = $votes[$member][$scope] ?? [];
        if ($row['option_id'] !== null) {
            $votes[$member][$scope][] = (int) $row['option_id'];
        }
    }

    // Je Gruppe alle heute zugeordneten aktiven Mitglieder
    $today        = new DateTimeImmutable('now', new DateTimeZone(POLL_TIMEZONE));
    $dateSql      = $db->quote($today->format('Y-m-d'));
    $assignments  = groupAssignmentsSql($database);
    $groupActive  = groupAssignmentActiveOn('ga', $dateSql);
    $memberActive = getMemberActivityWhere('m', $dateSql, false, $database);
    $memberStmt = $db->prepare("SELECT DISTINCT m.member_id, m.name, m.surname
                                FROM {$prefix}members m
                                JOIN {$assignments} ga ON ga.member_id = m.member_id
                                WHERE ga.group_id = ? AND {$groupActive} AND {$memberActive}
                                ORDER BY m.surname, m.name, m.member_id");

    $groupsOut = [];
    foreach ($groups as $group) {
        $scope = $poll['mode'] === 'per_group' ? $group['id'] : 0;
        $memberStmt->execute([$group['id']]);
        $members = [];
        while ($m = $memberStmt->fetch(PDO::FETCH_ASSOC)) {
            $memberId  = (int) $m['member_id'];
            $members[] = [
                'member_id' => $memberId,
                'name'      => $m['name'],
                'surname'   => $m['surname'],
                'choices'   => $votes[$memberId][$scope] ?? null,
            ];
        }
        $groupsOut[] = ['id' => $group['id'], 'name' => $group['name'], 'members' => $members];
    }

    // Gemeinsam: eine Tabelle aller Teilnahmeberechtigten, jedes Mitglied einmal,
    // mit groups/subgroups für den Gliederungsumschalter (Form wie attendance_list).
    $jointMembers = null;
    if ($poll['mode'] !== 'per_group') {
        $unique = [];
        foreach ($groupsOut as $group) {
            foreach ($group['members'] as $member) {
                $unique[$member['member_id']] ??= $member;
            }
        }
        $jointMembers = array_values($unique);
        usort($jointMembers, static fn(array $a, array $b): int =>
            [$a['surname'], $a['name'], $a['member_id']] <=> [$b['surname'], $b['name'], $b['member_id']]);
        $jointMembers = groupsAttachToMembers($db, $database, $jointMembers, array_column($groups, 'id'),
            $today->format('Y-m-d'));
    }

    $apptStmt = $db->prepare("SELECT appointment_id, group_id, option_id FROM {$prefix}poll_appointments
                              WHERE poll_id = ? ORDER BY appointment_id");
    $apptStmt->execute([$id]);
    $appointments = [];
    foreach ($apptStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $appointments[] = [
            'appointment_id' => (int) $row['appointment_id'],
            'group_id'       => $row['group_id'] === null ? null : (int) $row['group_id'],
            'option_id'      => (int) $row['option_id'],
        ];
    }

    $out = [
        'id'           => $id,
        'title'        => $poll['title'],
        'description'  => $poll['description'],
        'mode'         => $poll['mode'],
        'type_id'      => $poll['type_id'] === null ? null : (int) $poll['type_id'],
        'visibility'   => $poll['visibility'],
        'token'        => $poll['token'],
        'expires_at'   => $poll['expires_at'],
        'deadline'     => pollDeadlineLocal($poll['expires_at']),
        'deadline_is_default' => $poll['expires_at'] === pollDefaultExpiry($options, new DateTimeImmutable('@0'))->format('Y-m-d H:i:s'),
        'status'       => $poll['status'],
        'revision'     => pollRevision($poll, $options, $groups),
        'state'        => pollState($poll, new DateTimeImmutable('now', new DateTimeZone('UTC'))),
        'options'      => $options,
        'groups'       => $groupsOut,
        'appointments' => $appointments,
    ];
    if ($jointMembers !== null) {
        $out['members'] = $jointMembers;
    }
    // FI-28: Teilen-Text nur, solange abgestimmt werden kann.
    if ($out['state'] === 'open') {
        $out['share'] = sharePoll($out, BASE_URL);
    }
    pollsRespond(200, ['success' => true, 'data' => $out]);
}

function pollsCreate(PDO $db, $database, array $data, int $userId): void
{
    $prefix = $database->table('');
    try {
        [$title, $description] = pollNormalizeText($data);
        $options = pollNormalizeOptions($data['options'] ?? null);
        $expires = pollsExpiry($options, $data);
        $scope   = pollsNormalizeScope($db, $prefix, $data);
    } catch (InvalidArgumentException $e) {
        pollsRespond(400, ['success' => false, 'message' => $e->getMessage()]);
        return;
    }
    $token   = pollNewToken();

    $db->beginTransaction();
    try {
        $db->prepare("INSERT INTO {$prefix}polls
                      (token, title, description, mode, type_id, visibility, expires_at, status, created_by, created_at)
                      VALUES (?, ?, ?, ?, ?, ?, ?, 'open', ?, ?)")
           ->execute([$token, $title, $description, $scope['mode'], $scope['type_id'], $scope['visibility'],
                      $expires, $userId > 0 ? $userId : null, gmdate('Y-m-d H:i:s')]);
        $pollId = (int) $db->lastInsertId();
        pollsWriteChildren($db, $prefix, $pollId, $options, $scope['groups']);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }

    pollsRespond(201, ['success' => true, 'id' => $pollId, 'token' => $token]);
}

function pollsUpdate(PDO $db, $database, int $id, array $data): void
{
    $prefix   = $database->table('');
    $revision = $data['revision'] ?? null;
    if (!is_string($revision) || $revision === '') {
        pollsRespond(400, ['success' => false, 'message' => 'Die Revision fehlt.']);
        return;
    }

    $db->beginTransaction();
    try {
        $stmt = $db->prepare("SELECT * FROM {$prefix}polls WHERE poll_id = ? FOR UPDATE");
        $stmt->execute([$id]);
        $poll = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$poll) {
            $db->rollBack();
            pollsRespond(404, ['success' => false, 'message' => 'Abstimmung nicht gefunden']);
            return;
        }

        $votes = $db->prepare("SELECT COUNT(*) FROM {$prefix}poll_votes WHERE poll_id = ?");
        $votes->execute([$id]);
        if ($poll['status'] === 'closed' || (int) $votes->fetchColumn() > 0) {
            $db->rollBack();
            pollsRespond(409, ['success' => false, 'code' => 'POLL_LOCKED',
                'message' => 'Die Abstimmung ist abgeschlossen oder hat schon Stimmen und lässt sich nicht mehr bearbeiten.']);
            return;
        }

        $current = pollRevision($poll, pollLoadOptions($db, $database, $id), pollLoadGroups($db, $database, $id));
        if (!hash_equals($current, $revision)) {
            $db->rollBack();
            pollsRespond(409, ['success' => false, 'code' => 'REVISION_MISMATCH', 'reload' => true,
                'message' => 'Die Abstimmung wurde inzwischen geändert. Bitte lade sie neu.']);
            return;
        }

        try {
            [$title, $description] = pollNormalizeText($data);
            $options = pollNormalizeOptions($data['options'] ?? null);
            $expires = pollsExpiry($options, $data);
            $scope   = pollsNormalizeScope($db, $prefix, $data);
        } catch (InvalidArgumentException $e) {
            $db->rollBack();
            pollsRespond(400, ['success' => false, 'message' => $e->getMessage()]);
            return;
        }

        $db->prepare("UPDATE {$prefix}polls
                      SET title = ?, description = ?, mode = ?, type_id = ?, visibility = ?, expires_at = ?
                      WHERE poll_id = ?")
           ->execute([$title, $description, $scope['mode'], $scope['type_id'], $scope['visibility'],
                      $expires, $id]);
        $db->prepare("DELETE FROM {$prefix}poll_options WHERE poll_id = ?")->execute([$id]);
        $db->prepare("DELETE FROM {$prefix}poll_groups WHERE poll_id = ?")->execute([$id]);
        pollsWriteChildren($db, $prefix, $id, $options, $scope['groups']);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }

    pollsRespond(200, ['success' => true]);
}

function pollsDelete(PDO $db, $database, int $id): void
{
    $prefix = $database->table('');
    $stmt   = $db->prepare("DELETE FROM {$prefix}polls WHERE poll_id = ?");
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) {
        pollsRespond(404, ['success' => false, 'message' => 'Abstimmung nicht gefunden']);
        return;
    }

    pollsRespond(200, ['success' => true]);
}

/**
 * Einträge eines Abschlusses (oder seiner Vorschau) prüfen.
 *
 * Gemeinsam: genau ein Eintrag ohne Gruppe mit der Terminart der Abstimmung.
 * Je Gruppe: höchstens ein Eintrag je Gruppe der Abstimmung, Terminart nur aus
 * pollExactTypeChoices() oder neu (new_type). In der Vorschau darf die
 * Terminart je Gruppe fehlen, new_type wird dort nicht ausgewertet.
 * Der Beginn kommt aus dem Vorschlag; nur ohne Uhrzeit im Vorschlag zählt start_time.
 *
 * @return list<array{group_id: ?int, option_id: int, date: string, start_time: ?string, end_time: ?string,
 *                    type_id: ?int, new_type: ?string, type_choices: list<array{id: int, name: string}>,
 *                    title: mixed, location: mixed}>
 */
function pollsCloseItems(PDO $db, $database, array $poll, $raw, bool $preview): array
{
    if (!is_array($raw) || $raw === [] || !array_is_list($raw)) {
        throw new InvalidArgumentException('Bitte wähle mindestens einen Termin aus.');
    }
    $joint = $poll['mode'] === 'joint';
    if ($joint && count($raw) !== 1) {
        throw new InvalidArgumentException('Eine gemeinsame Abstimmung ergibt genau einen Termin.');
    }

    $options = [];
    foreach (pollLoadOptions($db, $database, (int) $poll['poll_id']) as $option) {
        $options[$option['id']] = $option;
    }
    $groups = [];
    foreach (pollLoadGroups($db, $database, (int) $poll['poll_id']) as $group) {
        $groups[$group['id']] = $group['name'];
    }

    $jointChoices = [];
    if ($joint && $poll['type_id'] !== null) {
        $stmt = $db->prepare('SELECT type_id, type_name FROM ' . $database->table('appointment_types') . ' WHERE type_id = ?');
        $stmt->execute([(int) $poll['type_id']]);
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $jointChoices = [['id' => (int) $row['type_id'], 'name' => (string) $row['type_name']]];
        }
    }

    $seen  = [];
    $items = [];
    foreach ($raw as $entry) {
        if (!is_array($entry)) {
            throw new InvalidArgumentException('Ungültiger Eintrag.');
        }

        $groupId = null;
        if ($joint) {
            if (($entry['group_id'] ?? null) !== null) {
                throw new InvalidArgumentException('Bei einer gemeinsamen Abstimmung gehört der Termin keiner einzelnen Gruppe.');
            }
        } else {
            $groupId = pollsId($entry['group_id'] ?? null);
            if ($groupId === null || !isset($groups[$groupId])) {
                throw new InvalidArgumentException('Bitte wähle eine Gruppe dieser Abstimmung.');
            }
            if (isset($seen[$groupId])) {
                throw new InvalidArgumentException('Je Gruppe ist höchstens ein Termin möglich.');
            }
            $seen[$groupId] = true;
        }

        $optionId = pollsId($entry['option_id'] ?? null);
        if ($optionId === null || !isset($options[$optionId])) {
            throw new InvalidArgumentException('Bitte wähle einen Vorschlag dieser Abstimmung.');
        }
        $option = $options[$optionId];

        $rawType = $entry['type_id'] ?? null;
        $hasNew  = ($entry['new_type'] ?? null) !== null;
        $typeId  = null;
        $newType = null;
        if ($joint) {
            if ($jointChoices === []) {
                throw new InvalidArgumentException('Die Terminart der Abstimmung gibt es nicht mehr.');
            }
            if ($hasNew || ($rawType !== null && pollsId($rawType) !== $jointChoices[0]['id'])) {
                throw new InvalidArgumentException('Eine gemeinsame Abstimmung übernimmt ihre eigene Terminart.');
            }
            $typeId  = $jointChoices[0]['id'];
            $choices = $jointChoices;
        } else {
            $choices = pollExactTypeChoices($db, $database, $groupId);
            if ($hasNew && !$preview) {
                if ($rawType !== null) {
                    throw new InvalidArgumentException('Bitte wähle entweder eine Terminart oder lege eine neue an.');
                }
                $name = is_array($entry['new_type']) && is_string($entry['new_type']['type_name'] ?? null)
                    ? trim($entry['new_type']['type_name']) : '';
                if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
                    throw new InvalidArgumentException('Bitte gib für die neue Terminart einen Namen mit höchstens 100 Zeichen an.');
                }
                $newType = $name;
            } elseif ($rawType !== null) {
                $typeId = pollsId($rawType);
                if ($typeId === null || !in_array($typeId, array_column($choices, 'id'), true)) {
                    throw new InvalidArgumentException('Zur Wahl stehen nur Terminarten, deren Gruppen genau diese eine Gruppe sind.');
                }
            } elseif (!$preview) {
                throw new InvalidArgumentException('Bitte wähle eine Terminart oder lege eine neue an.');
            }
        }

        $start = $option['start_time'] ?? pollTime($entry['start_time'] ?? null);

        $title = $entry['title'] ?? null;
        if ($title === null) {
            $title = $joint ? $poll['title'] : rtrim(mb_substr($poll['title'] . ' ' . $groups[$groupId], 0, 200, 'UTF-8'));
        }

        $items[] = [
            'group_id'     => $groupId,
            'option_id'    => $optionId,
            'date'         => $option['date'],
            'start_time'   => $start,
            'end_time'     => $option['end_time'],
            'type_id'      => $typeId,
            'new_type'     => $newType,
            'type_choices' => $choices,
            'title'        => $title,
            'location'     => $entry['location'] ?? null,
        ];
    }

    return $items;
}

/** Felder für appointmentCheck()/appointmentCreate() aus einem geprüften Eintrag. */
function pollsAppointmentFields(array $item): array
{
    return [
        'title'       => $item['title'],
        'date'        => $item['date'],
        'start_time'  => $item['start_time'],
        'description' => null,
        'type_id'     => $item['type_id'],
        'location'    => $item['location'],
        'end_time'    => $item['end_time'],
    ];
}

/** Lädt die Abstimmung (optional gesperrt); antwortet 404 bzw. 409 und liefert null. */
function pollsLoadOpenForClose(PDO $db, $database, int $id, bool $lock): ?array
{
    $stmt = $db->prepare('SELECT * FROM ' . $database->table('polls') . ' WHERE poll_id = ?' . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$id]);
    $poll = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$poll) {
        pollsRespond(404, ['success' => false, 'message' => 'Abstimmung nicht gefunden']);
        return null;
    }
    if ($poll['status'] === 'closed') {
        pollsRespond(409, ['success' => false, 'code' => 'POLL_CLOSED', 'message' => 'Die Abstimmung ist bereits abgeschlossen.']);
        return null;
    }

    return $poll;
}

/** responses_enabled der Terminart; null, wenn es sie nicht gibt. */
function pollsTypeResponsesEnabled(PDO $db, $database, int $typeId): ?bool
{
    $stmt = $db->prepare('SELECT responses_enabled FROM ' . $database->table('appointment_types') . ' WHERE type_id = ?');
    $stmt->execute([$typeId]);
    $value = $stmt->fetchColumn();

    return $value === false ? null : (int) $value === 1;
}

/**
 * GET polls&id=N&preview=close&items=<json>: je Eintrag Terminarten zur Wahl,
 * künftige Zusagen, „abgestimmt, aber nicht erwartet“ und Dubletten.
 */
function pollsClosePreview(PDO $db, $database, int $id): void
{
    $raw = json_decode((string) ($_GET['items'] ?? ''), true);
    $poll = pollsLoadOpenForClose($db, $database, $id, false);
    if ($poll === null) {
        return;
    }
    try {
        $items = pollsCloseItems($db, $database, $poll, $raw, true);
    } catch (InvalidArgumentException $e) {
        pollsRespond(400, ['success' => false, 'message' => $e->getMessage()]);
        return;
    }

    $out = [];
    foreach ($items as $item) {
        $scope    = $item['group_id'] ?? 0;
        $choosers = pollChoosers($db, $database, $id, $item['option_id'], $scope);
        $expected = $item['type_id'] !== null
            ? responsesFetchExpectedFor($db, $database, $item['type_id'], $item['date'])
            : responsesFetchExpectedForGroup($db, $database, $item['group_id'], $item['date']);
        [$yes, $not] = pollSplitExpected($choosers, $expected);

        $needsStart = $item['start_time'] === null;
        $conflicts  = null;
        if (!$needsStart) {
            $conflicts = [];
            if ($item['type_id'] !== null) {   // eine neue Terminart hat noch keine Termine
                $check = appointmentCheck($db, $database, pollsAppointmentFields($item));
                if (!$check['ok'] && $check['status'] === 409) {
                    $conflicts[] = $check['body'];
                } elseif (!$check['ok']) {
                    pollsRespond($check['status'], ['success' => false] + $check['body']);
                    return;
                }
            }
        }

        $out[] = [
            'group_id'           => $item['group_id'],
            'option_id'          => $item['option_id'],
            'type_id'            => $item['type_id'],
            'type_choices'       => $item['type_choices'],
            'expected_yes'       => $yes,
            'not_expected'       => $not,
            'conflicts'          => $conflicts,
            'responses_possible' => $item['type_id'] === null
                ? true   // eine neue Terminart entsteht mit Rückmeldung, wenn Zusagen übernommen werden
                : (bool) pollsTypeResponsesEnabled($db, $database, $item['type_id']),
            'needs_start_time'   => $needsStart,
        ];
    }

    pollsRespond(200, ['success' => true, 'data' => ['items' => $out]]);
}

/**
 * POST polls&id=N {action: 'close', take_responses, items}: legt in einer
 * Transaktion die Termine an (vorher fehlende Terminarten), optional die
 * Zusagen, und schließt die Abstimmung. Ein Fehler -- nichts entsteht.
 */
function pollsClose(PDO $db, $database, int $id, array $data, int $userId): void
{
    $take = $data['take_responses'] ?? false;
    if (!is_bool($take)) {
        pollsRespond(400, ['success' => false, 'message' => 'take_responses muss wahr oder falsch sein.']);
        return;
    }
    $prefix = $database->table('');

    $db->beginTransaction();
    try {
        $poll = pollsLoadOpenForClose($db, $database, $id, true);
        if ($poll === null) {
            $db->rollBack();
            return;
        }
        try {
            $items = pollsCloseItems($db, $database, $poll, $data['items'] ?? null, false);
        } catch (InvalidArgumentException $e) {
            $db->rollBack();
            pollsRespond(400, ['success' => false, 'message' => $e->getMessage()]);
            return;
        }

        foreach ($items as $item) {
            // Terminarten anlegen darf nur, wer es auch über appointment_types darf.
            if ($item['new_type'] !== null && !isAdmin()) {
                $db->rollBack();
                pollsRespond(403, ['success' => false, 'message' => 'Nur Administratoren können eine Terminart anlegen.']);
                return;
            }
            if ($take && $item['type_id'] !== null && !pollsTypeResponsesEnabled($db, $database, $item['type_id'])) {
                $db->rollBack();
                pollsRespond(400, ['success' => false,
                    'message' => 'Die gewählte Terminart erlaubt keine Rückmeldungen, Zusagen lassen sich nicht übernehmen.']);
                return;
            }
        }

        // Fehlende Terminarten: Standardwerte wie POST appointment_types, Rückmeldung nach take_responses.
        $settings   = responseTypeSettings((object) ['responses_enabled' => $take], RESPONSE_TYPE_DEFAULTS);
        $insertType = $db->prepare("INSERT INTO {$prefix}appointment_types
                                    (type_name, description, is_default, color,
                                     responses_enabled, responses_names_visible,
                                     responses_require_excuse, response_deadline_hours)
                                    VALUES (?, NULL, 0, '#667eea', ?, ?, ?, ?)");
        $linkType   = $db->prepare("INSERT INTO {$prefix}appointment_type_groups (type_id, group_id) VALUES (?, ?)");
        foreach ($items as &$item) {
            if ($item['new_type'] !== null) {
                $insertType->execute([$item['new_type'], $settings['responses_enabled'], $settings['responses_names_visible'],
                                      $settings['responses_require_excuse'], $settings['response_deadline_hours']]);
                $item['type_id'] = (int) $db->lastInsertId();
                $linkType->execute([$item['type_id'], $item['group_id']]);
            }
        }
        unset($item);

        // Erst alles prüfen, dann anlegen. Untereinander kollidieren die neuen
        // Termine nicht: gemeinsam ist es einer, je Gruppe hat jede ihre Terminart.
        $conflicts = [];
        foreach ($items as $item) {
            $check = appointmentCheck($db, $database, pollsAppointmentFields($item));
            if ($check['ok']) {
                continue;
            }
            if ($check['status'] !== 409) {
                $db->rollBack();
                pollsRespond($check['status'], ['success' => false] + $check['body']);
                return;
            }
            $conflicts[] = ['group_id' => $item['group_id'], 'option_id' => $item['option_id']] + $check['body'];
        }
        if ($conflicts !== []) {
            $db->rollBack();
            pollsRespond(409, ['success' => false, 'code' => 'APPOINTMENT_CONFLICT',
                'message' => 'Mindestens ein Termin dieser Art existiert bereits. Es wurde nichts angelegt.',
                'conflicts' => $conflicts]);
            return;
        }

        $now        = date('Y-m-d H:i:s');   // wie appointment_responses
        $linkAppt   = $db->prepare("INSERT INTO {$prefix}poll_appointments (poll_id, appointment_id, group_id, option_id)
                                    VALUES (?, ?, ?, ?)");
        $insertYes  = $db->prepare("INSERT INTO {$prefix}appointment_responses
                                    (appointment_id, member_id, status, comment, exception_id, exception_created,
                                     status_changed_at, updated_at)
                                    VALUES (?, ?, 'yes', NULL, NULL, 0, ?, ?)");
        $created    = [];
        foreach ($items as $item) {
            $result = appointmentCreate($db, $database, pollsAppointmentFields($item), $userId > 0 ? $userId : null);
            if (!$result['ok']) {
                $db->rollBack();
                pollsRespond($result['status'], ['success' => false] + $result['body']);
                return;
            }
            $apptId = $result['id'];
            $linkAppt->execute([$id, $apptId, $item['group_id'], $item['option_id']]);

            if ($take) {
                $choosers = pollChoosers($db, $database, $id, $item['option_id'], $item['group_id'] ?? 0);
                [$yes]    = pollSplitExpected($choosers,
                    responsesFetchExpectedFor($db, $database, $item['type_id'], $item['date']));
                foreach ($yes as $member) {
                    $insertYes->execute([$apptId, $member['member_id'], $now, $now]);
                }
            }
            $created[] = ['appointment_id' => $apptId, 'group_id' => $item['group_id']];
        }

        $db->prepare("UPDATE {$prefix}polls SET status = 'closed', closed_at = ? WHERE poll_id = ?")
           ->execute([gmdate('Y-m-d H:i:s'), $id]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }

    pollsRespond(201, ['success' => true, 'appointments' => $created]);
}

/**
 * POST polls&id=N {action: 'deadline', deadline}: ändert nur die Frist, auch nach
 * Stimmen (Verlängern!). Leer = Standard. Eine beendete, noch nicht abgeschlossene
 * Abstimmung wird damit wieder offen.
 */
function pollsSetDeadline(PDO $db, $database, int $id, array $data): void
{
    $prefix = $database->table('');
    $db->beginTransaction();
    try {
        $stmt = $db->prepare("SELECT status FROM {$prefix}polls WHERE poll_id = ? FOR UPDATE");
        $stmt->execute([$id]);
        $status = $stmt->fetchColumn();
        if ($status === false) {
            $db->rollBack();
            pollsRespond(404, ['success' => false, 'message' => 'Abstimmung nicht gefunden']);
            return;
        }
        if ($status === 'closed') {
            $db->rollBack();
            pollsRespond(409, ['success' => false, 'code' => 'POLL_CLOSED',
                'message' => 'Die Abstimmung ist abgeschlossen.']);
            return;
        }
        try {
            $expires = pollsExpiry(pollLoadOptions($db, $database, $id), $data);
        } catch (InvalidArgumentException $e) {
            $db->rollBack();
            pollsRespond(400, ['success' => false, 'message' => $e->getMessage()]);
            return;
        }
        $db->prepare("UPDATE {$prefix}polls SET expires_at = ? WHERE poll_id = ?")->execute([$expires, $id]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }

    pollsRespond(200, ['success' => true, 'expires_at' => $expires]);
}

function handlePolls(PDO $db, $database, string $method, ?string $id, int $userId = 0): void
{
    requireAdminOrManager();

    $pollId = null;
    if ($id !== null && $id !== '') {
        if (!ctype_digit($id)) {
            pollsRespond(400, ['success' => false, 'message' => 'Ungültige Abstimmung']);
            return;
        }
        $pollId = (int) $id;
    }

    $data = [];
    if ($method === 'POST' || $method === 'PUT') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            pollsRespond(400, ['success' => false, 'message' => 'Ungültige Anfrage']);
            return;
        }
    }

    switch ($method) {
        case 'GET':
            if ($pollId !== null && ($_GET['preview'] ?? null) === 'close') {
                pollsClosePreview($db, $database, $pollId);
                return;
            }
            $pollId === null ? pollsList($db, $database) : pollsDetail($db, $database, $pollId);
            return;
        case 'POST':
            if ($pollId === null) {
                pollsCreate($db, $database, $data, $userId);
                return;
            }
            if (($data['action'] ?? null) === 'deadline') {
                pollsSetDeadline($db, $database, $pollId, $data);
                return;
            }
            if (($data['action'] ?? null) !== 'close') {
                pollsRespond(400, ['success' => false, 'message' => 'Unbekannte Aktion']);
                return;
            }
            pollsClose($db, $database, $pollId, $data, $userId);
            return;
        case 'PUT':
            if ($pollId === null) {
                pollsRespond(400, ['success' => false, 'message' => 'Abstimmung fehlt']);
                return;
            }
            pollsUpdate($db, $database, $pollId, $data);
            return;
        case 'DELETE':
            if ($pollId === null) {
                pollsRespond(400, ['success' => false, 'message' => 'Abstimmung fehlt']);
                return;
            }
            pollsDelete($db, $database, $pollId);
            return;
        default:
            pollsRespond(405, ['success' => false, 'message' => 'Methode nicht erlaubt']);
    }
}
