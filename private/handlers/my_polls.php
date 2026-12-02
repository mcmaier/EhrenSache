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
 * Terminabstimmung (FI-26) für angemeldete Mitglieder: GET liefert die offenen
 * Abstimmungen der eigenen Gruppen, POST gibt die Stimme ab, ohne Namenseingabe.
 *
 * Nur das eigene Mitglied, auch für Admin und Manager. Ob das Mitglied stimmen darf,
 * prüft der Server bei jeder Stimme neu (heute aktiv, heute in einer Gruppe der
 * Abstimmung); die Liste aus GET ist nur eine Anzeige. Abschaltung über polls_enabled
 * macht api.php (FEATURES).
 */

function handleMyPolls(PDO $db, $database, string $method, ?string $authUserRole, ?int $authMemberId): void
{
    header('Cache-Control: no-store');
    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        pollPublicError(405, 'Diese Methode ist nicht verfügbar.');
        return;
    }
    if ($authUserRole === 'device') {
        pollPublicError(403, 'Geräte können nicht abstimmen.');
        return;
    }

    if ($method === 'GET') {
        pollPublicRespond(200, ['success' => true, 'data' => $authMemberId === null
            ? [] : pollsOpenForMember($db, $database, $authMemberId)]);
        return;
    }
    if ($authMemberId === null) {
        pollPublicError(403, 'Dein Konto ist mit keinem Mitglied verknüpft.');
        return;
    }

    $data   = pollPublicBody();
    $pollId = $data['poll_id'] ?? null;
    if ($data === null || !is_int($pollId)) {
        pollPublicError(400, 'Ungültige Anfrage.');
        return;
    }

    $prefix = $database->table('');
    try {
        // Dieselbe Sperre wie pollsUpdate() und die öffentliche Stimme: Stimme und Bearbeitung schließen einander aus.
        $db->beginTransaction();
        $stmt = $db->prepare("SELECT * FROM {$prefix}polls WHERE poll_id = ? FOR UPDATE");
        $stmt->execute([$pollId]);
        $poll = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$poll) {
            $db->rollBack();
            pollPublicError(404, 'Diese Abstimmung gibt es nicht.');
            return;
        }
        if (pollState($poll, new DateTimeImmutable('now', new DateTimeZone('UTC'))) !== 'open') {
            $db->rollBack();
            pollPublicError(410, 'Diese Abstimmung ist beendet.');
            return;
        }

        $options  = pollLoadOptions($db, $database, $pollId);
        $groups   = pollLoadGroups($db, $database, $pollId);
        $revision = pollRevision($poll, $options, $groups);
        $sent     = $data['revision'] ?? null;
        if (!is_string($sent) || !hash_equals($revision, $sent)) {
            $db->rollBack();
            pollPublicError(409, 'Die Abstimmung wurde geändert. Bitte lade die Seite neu und wähle erneut.', ['reload' => true]);
            return;
        }

        // Berechtigung bei jeder Stimme neu: gemeinsam = erste passende Gruppe, je Gruppe = die angegebene.
        $mine = pollMemberGroups($db, $database, $authMemberId, array_column($groups, 'id'));
        if ($poll['mode'] === 'per_group') {
            $groupId = $data['group_id'] ?? null;
            $groupId = is_int($groupId) && in_array($groupId, $mine, true) ? $groupId : null;
        } else {
            $groupId = $mine[0] ?? null;
        }
        if ($groupId === null) {
            $db->rollBack();
            pollPublicError(403, 'Du bist für diese Abstimmung nicht stimmberechtigt.');
            return;
        }

        $cast = pollCastVote($db, $database, $poll, $options, $authMemberId, $groupId, $data['choices'] ?? null);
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
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Abstimmung in der App: ' . $e->getMessage());
        pollPublicError(500, 'Die Abstimmung konnte nicht verarbeitet werden.');
    }
}
