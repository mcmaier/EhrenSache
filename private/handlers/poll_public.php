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
 * Terminabstimmung (FI-26), öffentliche Teilnahme ohne Konto: Abstimmung lesen und
 * abstimmen, allein über das Token. Eingabe ist feindlich: nur POST mit JSON bis
 * 16 KiB, kein Name im Ergebnis, keine Unterscheidung zwischen „aus“ und „unbekannt“.
 */

const POLL_MATCH_ERROR = 'Deine Angaben konnten keinem Mitglied eindeutig zugeordnet werden. Bitte wende dich an den Admin.';

function pollPublicRespond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
}

function pollPublicError(int $status, string $message, array $extra = []): void
{
    pollPublicRespond($status, array_merge(['success' => false, 'message' => $message], $extra));
}

/** JSON-Rumpf (höchstens 16 KiB, Content-Type application/json), sonst null. */
function pollPublicBody(): ?array
{
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
    if ($type !== 'application/json') {
        return null;
    }
    $raw = file_get_contents('php://input', false, null, 0, 16385);
    if ($raw === false || strlen($raw) > 16384) {
        return null;
    }
    $data = json_decode($raw, true, 16);

    return is_array($data) ? $data : null;
}

/** is_subgroup je Gruppe der Abstimmung; eine inzwischen gelöschte Gruppe zählt als gewöhnliche. */
function pollPublicSubgroupFlags(PDO $db, $database, array $groups): array
{
    if ($groups === []) {
        return [];
    }
    $ids  = array_column($groups, 'id');
    $stmt = $db->prepare('SELECT group_id FROM ' . $database->table('member_groups')
        . ' WHERE is_subgroup = 1 AND group_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
    $stmt->execute($ids);
    $subgroups = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    return array_map(static fn(int $id): bool => in_array($id, $subgroups, true), $ids);
}

function pollPublicRead(PDO $db, $database, array $poll, array $options, array $groups, string $revision): void
{
    $label = pollGroupLabel(pollPublicSubgroupFlags($db, $database, $groups),
        groupSubgroupLabel(systemSetting($db, $database, 'subgroup_label', '')));
    pollPublicRespond(200, ['success' => true, 'data' => [
        'title'       => $poll['title'],
        'description' => $poll['description'],
        'revision'    => $revision,
        'state'       => 'open',
        'options'     => array_map(static fn(array $o): array => [
            'option_id'  => $o['id'],
            'date'       => $o['date'],
            'start_time' => $o['start_time'],
            'end_time'   => $o['end_time'],
        ], $options),
        'groups'      => $groups,
        'group_label' => $label,
        // Nur ein Hinweis fuer die Seite: In der Demo liest sie, stimmen kann sie nicht.
        'demo'        => demoModeActive(),
    ]]);
}

/** Stimme speichern oder ersetzen. Läuft in der Transaktion, in der die Abstimmung gesperrt ist. */
function pollPublicVote(PDO $db, $database, array $poll, array $options, array $groups, array $data): void
{
    $optionIds = array_column($options, 'id');

    // Vorab, damit eine ungültige Auswahl wie bisher vor dem Namensabgleich mit 400 scheitert.
    $choices = pollChoicesFrom($data['choices'] ?? null, $optionIds);
    if ($choices === null) {
        $db->rollBack();
        pollPublicError(400, 'Bitte prüfe deine Terminauswahl.');
        return;
    }
    $groupId   = $data['group_id'] ?? null;
    $firstName = pollNormalizeName($data['first_name'] ?? null);
    $lastName  = pollNormalizeName($data['last_name'] ?? null);
    if (!is_int($groupId) || !in_array($groupId, array_column($groups, 'id'), true)
        || $firstName === null || $lastName === null) {
        $db->rollBack();
        pollPublicError(422, POLL_MATCH_ERROR);
        return;
    }
    $memberId = pollFindMember($db, $database, $groupId, $firstName, $lastName);
    if ($memberId === null) {
        $db->rollBack();
        pollPublicError(422, POLL_MATCH_ERROR);
        return;
    }

    $cast = pollCastVote($db, $database, $poll, $options, $memberId, $groupId, $choices);
    if (!$cast['ok']) {
        $db->rollBack();
        pollPublicError($cast['status'], $cast['message']);
        return;
    }

    $body = ['success' => true];
    if ($cast['counts'] !== null) {
        $body['counts'] = $cast['counts'];
    }
    $db->commit();
    pollPublicRespond(201, $body);
}

function handlePublicPoll(PDO $db, $database, string $method): void
{
    header('Cache-Control: no-store');
    if ($method !== 'POST') {
        header('Allow: POST');
        pollPublicError(405, 'Diese Methode ist nicht verfügbar.');
        return;
    }

    // Aus: 404 wie ein unbekannter Link, nicht FEATURE_DISABLED. Im Demo-Betrieb
    // fängt demoGuard() in api.php vorher ab, was nicht action=read ist.
    $notFound = 'Dieser Abstimmungslink ist ungültig.';
    if (!isFeatureEnabled($db, $database, 'polls')) {
        pollPublicError(404, $notFound);
        return;
    }

    $data = pollPublicBody();
    if ($data === null) {
        pollPublicError(400, 'Ungültige Anfrage.');
        return;
    }
    $token  = $data['token'] ?? null;
    $action = $data['action'] ?? null;
    if (!is_string($token) || !preg_match('/^[0-9a-f]{32}$/D', $token)) {
        pollPublicError(404, $notFound);
        return;
    }
    if (!in_array($action, ['read', 'vote'], true)) {
        pollPublicError(400, 'Ungültige Anfrage.');
        return;
    }

    $prefix = $database->table('');
    try {
        if ($action === 'vote') {
            $limit = new RateLimiter($db, $database);
            if (!$limit->check(currentClientIp(), 'poll_vote', 30, 60)) {
                header('Retry-After: 60');
                pollPublicError(429, 'Zu viele Anfragen. Bitte versuche es in einer Minute erneut.');
                return;
            }
            // Dieselbe Sperre wie pollsUpdate(): Stimme und Bearbeitung schließen einander aus.
            $db->beginTransaction();
        }

        $stmt = $db->prepare("SELECT * FROM {$prefix}polls WHERE token = ?" . ($action === 'vote' ? ' FOR UPDATE' : ''));
        $stmt->execute([$token]);
        $poll = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$poll) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            pollPublicError(404, $notFound);
            return;
        }
        if (pollState($poll, new DateTimeImmutable('now', new DateTimeZone('UTC'))) !== 'open') {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            pollPublicError(410, 'Diese Abstimmung ist beendet.');
            return;
        }

        $pollId   = (int) $poll['poll_id'];
        $options  = pollLoadOptions($db, $database, $pollId);
        $groups   = pollLoadGroups($db, $database, $pollId);
        $revision = pollRevision($poll, $options, $groups);

        if ($action === 'read') {
            pollPublicRead($db, $database, $poll, $options, $groups, $revision);
            return;
        }

        $sent = $data['revision'] ?? null;
        if (!is_string($sent) || !hash_equals($revision, $sent)) {
            $db->rollBack();
            pollPublicError(409, 'Die Abstimmung wurde geändert. Bitte lade die Seite neu und wähle erneut.', ['reload' => true]);
            return;
        }
        pollPublicVote($db, $database, $poll, $options, $groups, $data);
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Teilnahme an Terminabstimmung: ' . $e->getMessage());
        pollPublicError(500, 'Die Abstimmung konnte nicht verarbeitet werden.');
    }
}
