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
 * Terminabstimmung (FI-26), Verwaltung: Liste, Detail, Anlegen, Bearbeiten, Löschen.
 * Admin und Manager; Session und Bearer-Token. Die Fachlogik steht in helpers/polls.php.
 */

function pollsRespond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
}

/** Ein Vorschlagsende, das schon vorbei ist, ergäbe eine sofort beendete Abstimmung. */
function pollAssertNotExpired(array $options): void
{
    if (pollExpiry($options) <= new DateTimeImmutable("now", new DateTimeZone("UTC"))) {
        throw new InvalidArgumentException("Der letzte vorgeschlagene Tag ist bereits abgelaufen.");
    }
}

/** Gruppen für die Auswahl im Dashboard. */
function pollsGroupList(PDO $db, string $prefix): array
{
    $groups = $db->query("SELECT group_id AS id, group_name AS name
                          FROM {$prefix}member_groups ORDER BY sort_order, group_name, group_id")
                 ->fetchAll(PDO::FETCH_ASSOC);
    foreach ($groups as &$group) {
        $group['id'] = (int) $group['id'];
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

    pollsRespond(200, ['success' => true, 'data' => [
        'id'           => $id,
        'title'        => $poll['title'],
        'description'  => $poll['description'],
        'mode'         => $poll['mode'],
        'type_id'      => $poll['type_id'] === null ? null : (int) $poll['type_id'],
        'visibility'   => $poll['visibility'],
        'token'        => $poll['token'],
        'expires_at'   => $poll['expires_at'],
        'status'       => $poll['status'],
        'revision'     => pollRevision($poll, $options, $groups),
        'state'        => pollState($poll, new DateTimeImmutable('now', new DateTimeZone('UTC'))),
        'options'      => $options,
        'groups'       => $groupsOut,
        'appointments' => $appointments,
    ]]);
}

function pollsCreate(PDO $db, $database, array $data, int $userId): void
{
    $prefix = $database->table('');
    try {
        [$title, $description] = pollNormalizeText($data);
        $options = pollNormalizeOptions($data['options'] ?? null);
        pollAssertNotExpired($options);
        $scope   = pollsNormalizeScope($db, $prefix, $data);
    } catch (InvalidArgumentException $e) {
        pollsRespond(400, ['success' => false, 'message' => $e->getMessage()]);
        return;
    }
    $expires = pollExpiry($options)->format('Y-m-d H:i:s');
    $token   = bin2hex(random_bytes(32));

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
            pollAssertNotExpired($options);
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
                      pollExpiry($options)->format('Y-m-d H:i:s'), $id]);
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
            $pollId === null ? pollsList($db, $database) : pollsDetail($db, $database, $pollId);
            return;
        case 'POST':
            pollsCreate($db, $database, $data, $userId);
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
