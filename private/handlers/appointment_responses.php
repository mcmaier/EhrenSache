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
// APPOINTMENT_RESPONSES Controller (FI-1)
// Spec: docs/superpowers/specs/2026-09-14-terminrueckmeldung-design.md
// ============================================

function handleAppointmentResponses($db, $database, $method, $authUserId, $authUserRole, $authMemberId)
{
    if ($authUserRole === 'device') {
        responsesFail(403, 'Geräte haben keinen Zugriff auf Rückmeldungen');
        return;
    }

    $now          = date('Y-m-d H:i:s');
    $isManager    = in_array($authUserRole, ['admin', 'manager'], true);
    $authMemberId = $authMemberId === null ? null : (int) $authMemberId;

    // Einmal je Anfrage gelesen, nicht je Termin -- responsesPayload() bekommt
    // den Wert durchgereicht, statt selbst systemSetting() aufzurufen.
    $globalHours = responseDeadlineHours(null, systemSetting(
        $db, $database, 'response_deadline_hours', (string) RESPONSE_DEADLINE_DEFAULT_HOURS
    ));

    switch ($method) {
        case 'GET':
            if (isset($_GET['upcoming'])) {
                responsesGetUpcoming($db, $database, $authMemberId, $now, $globalHours, isset($_GET['with_info']), $isManager);
            } else {
                responsesGetOne($db, $database, $isManager, $authMemberId, $now, $globalHours);
            }
            return;

        case 'PUT':
            responsesPut($db, $database, (int) $authUserId, $isManager, $authMemberId, $now, $globalHours);
            return;

        case 'DELETE':
            responsesDelete($db, $database, $isManager, $authMemberId, $now);
            return;

        default:
            responsesFail(405, 'Methode nicht erlaubt');
    }
}

function responsesFail(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['message' => $message], JSON_UNESCAPED_UNICODE);
}

/**
 * Anwesenheit eingeschaltet? Einmal je Anfrage gelesen (OI-62, Etappe 2) --
 * responsesPayload() laeuft in der Liste je Termin. Ist sie aus, entfallen
 * der Abgleich mit den Anwesenden und die Entschuldigungspflicht: Ein Antrag
 * waere eine Anwesenheitsressource, die niemand bearbeiten kann.
 */
function responsesAttendanceOn($db, $database): bool
{
    static $on = null;

    return $on ??= isFeatureEnabled($db, $database, 'attendance');
}

/** Entschuldigungspflicht der Terminart -- ruht, solange die Anwesenheit aus ist. */
function responsesRequireExcuse($db, $database, array $apt): bool
{
    return (int) $apt['responses_require_excuse'] === 1 && responsesAttendanceOn($db, $database);
}

/** null = nicht angegeben, -1 = ungueltig, sonst die positive Zahl. */
function responsesQueryInt(string $key): ?int
{
    $raw = $_GET[$key] ?? null;
    if ($raw === null || $raw === '') {
        return null;
    }
    if (!is_string($raw)) {
        return -1;   // z. B. appointment_id[]=1 -- ein Array, keine Zahl
    }

    return (ctype_digit($raw) && (int) $raw > 0) ? (int) $raw : -1;
}

function responsesGetUpcoming($db, $database, ?int $memberId, string $now, int $globalHours, bool $withInfo = false, bool $isManager = false): void
{
    if ($memberId === null) {
        echo json_encode(['appointments' => []]);
        return;
    }

    $items = [];
    foreach (responsesFetchUpcomingIds($db, $database, $memberId, $now) as $appointmentId) {
        $apt = responsesFetchAppointment($db, $database, $appointmentId);
        if ($apt !== null) {
            // Auch Admin und Manager bekommen hier die Sicht des Mitglieds:
            // Die Liste ist zum Antworten da, die Planung sitzt im Dashboard.
            $items[] = responsesPayload($db, $database, $apt, false, $memberId, $now, $globalHours, $isManager);
        }
    }

    // Termine ohne Rueckmeldung nur auf Anforderung (seit 1.10.0). Ein
    // PWA-Tab, der vor dem Update geoeffnet wurde, fragt ohne with_info und
    // haelt Code, der nur Rueckmeldekarten kennt.
    if ($withInfo) {
        $items = array_merge($items, responsesFetchUpcomingInfo($db, $database, $memberId, $now));
        usort($items, static fn ($a, $b) =>
            strcmp($a['appointment']['date'] . ' ' . $a['appointment']['start_time'],
                   $b['appointment']['date'] . ' ' . $b['appointment']['start_time']));
    }

    echo json_encode(['appointments' => $items], JSON_UNESCAPED_UNICODE);
}

function responsesGetOne($db, $database, bool $isManager, ?int $memberId, string $now, int $globalHours): void
{
    $appointmentId = responsesQueryInt('appointment_id');
    if ($appointmentId === null || $appointmentId < 0) {
        responsesFail(400, 'appointment_id fehlt oder ist ungültig');
        return;
    }

    $apt = responsesFetchAppointment($db, $database, $appointmentId);
    if ($apt === null) {
        responsesFail(404, 'Termin nicht gefunden');
        return;
    }
    if ((int) $apt['responses_enabled'] !== 1) {
        responsesFail(409, 'Für diese Terminart sind keine Rückmeldungen vorgesehen');
        return;
    }

    if (!$isManager && $memberId === null) {
        responsesFail(403, 'Mit diesem Benutzerkonto ist kein Mitglied verknüpft');
        return;
    }

    $payload = responsesPayload($db, $database, $apt, $isManager, $memberId, $now, $globalHours);

    if (!$isManager && !$payload['expected']) {
        responsesFail(403, 'Für dieses Mitglied ist zu diesem Termin keine Rückmeldung vorgesehen');
        return;
    }

    if ($isManager && ($_GET['format'] ?? '') === 'html') {
        responsesRenderPrint($db, $database, $payload);
        return;   // renderReport() beendet die Anfrage normalerweise per exit()
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
}

/**
 * Antwortstruktur eines Termins (Spec 6.1).
 *
 * @param ?int $viewerMemberId Mitglied, dessen Antwort als "own" erscheint
 * @param int $globalHours Globale Frist-Einstellung, einmal je Anfrage gelesen
 */
function responsesPayload($db, $database, array $apt, bool $isManager, ?int $viewerMemberId, string $now, int $globalHours,
                          bool $managerNames = false): array
{
    $appointmentId = (int) $apt['appointment_id'];
    $hours = responseDeadlineHours($apt['response_deadline_hours'], (string) $globalHours);
    $deadline = responseDeadline($apt['date'], $apt['start_time'], $hours);
    $started  = responseHasStarted($apt['date'], $apt['start_time'], $now);

    $expectedRows   = responsesFetchExpected($db, $database, $appointmentId);
    $expected       = responsesDedupeExpected($expectedRows);
    $termGroupIds   = responsesTermGroupIds($expectedRows);
    $responses      = responsesFetchForAppointment($db, $database, $appointmentId);
    $expectedIds    = array_keys($expected);
    $statusByMember = array_map(static fn ($r) => $r['status'], $responses);

    $payload = [
        'appointment' => [
            'appointment_id' => $appointmentId,
            'title'          => $apt['title'],
            'date'           => $apt['date'],
            'start_time'     => $apt['start_time'],
            'type_id'        => $apt['type_id'] === null ? null : (int) $apt['type_id'],
            'type_name'      => $apt['type_name'],
            'color'          => $apt['color'],
            'end_time'          => $apt['end_time'] ?? null,
            'location'          => $apt['location'] ?? null,
            'description'       => $apt['description'] ?? null,
            'responses_enabled' => (int) $apt['responses_enabled'] === 1,
        ],
        'settings' => [
            'names_visible'  => (int) $apt['responses_names_visible'] === 1,
            'require_excuse' => responsesRequireExcuse($db, $database, $apt),
            'deadline_hours' => $hours,
            'deadline'       => $deadline,
        ],
        'started'  => $started,
        'expected' => $viewerMemberId !== null && isset($expected[$viewerMemberId]),
        'own'      => null,
        'summary'  => responseSummary($expectedIds, $statusByMember),
    ];

    if ($viewerMemberId !== null && isset($responses[$viewerMemberId])) {
        $own = $responses[$viewerMemberId];
        $payload['own'] = [
            'status'            => $own['status'],
            'comment'           => $own['comment'],
            'status_changed_at' => $own['status_changed_at'],
            'is_late'           => responseIsLate($own['status_changed_at'], $deadline),
            'excuse_state'      => $own['excuse_state'],
            // G3: nur wahr, wenn die Rueckmeldung den Antrag selbst angelegt
            // hat UND ihre Verknuepfung noch besteht (excuse_state !== null) --
            // sonst duerfte die Oberflaeche eine Loeschung ankuendigen, die gar
            // nicht mehr stattfindet.
            'excuse_created'    => $own['excuse_state'] !== null && (int) $own['exception_created'] === 1,
        ];
    }

    if ($isManager) {
        // Abgleich mit Anwesenden nur mit eingeschalteter Anwesenheit (OI-62, Etappe 2).
        $compare = $started && responsesAttendanceOn($db, $database);
        $present = $compare ? responsesFetchPresentMemberIds($db, $database, $appointmentId) : [];
        $presentLookup = array_flip($present);
        // OI-109: nur fuer Verwalter -- Mitglieder sollen nicht sehen, wer ein Konto hat.
        $withAccess = responsesFetchMemberIdsWithAccess($db, $database, $expectedIds);
        $openWithoutAccess = 0;

        $members = [];
        foreach ($expected as $memberId => $m) {
            $r = $responses[$memberId] ?? null;
            $hasAccess = isset($withAccess[$memberId]);
            if ($r === null && !$hasAccess) {
                $openWithoutAccess++;
            }
            $members[] = [
                'member_id'         => $memberId,
                'name'              => $m['name'],
                'surname'           => $m['surname'],
                'group_name'        => $m['group_name'],
                'status'            => $r['status'] ?? null,
                'comment'           => $r['comment'] ?? null,
                'status_changed_at' => $r['status_changed_at'] ?? null,
                'is_late'           => $r === null ? null : responseIsLate($r['status_changed_at'], $deadline),
                'excuse_state'      => $r['excuse_state'] ?? null,
                // G3: wie bei 'own' -- angelegt UND noch verknuepft.
                'excuse_created'    => $r !== null && $r['excuse_state'] !== null && (int) $r['exception_created'] === 1,
                'present'           => $compare ? isset($presentLookup[$memberId]) : null,
                'has_access'        => $hasAccess,
            ];
        }
        $payload['members'] = groupsAttachToMembers($db, $database, $members, $termGroupIds, (string) $apt['date']);
        $payload['summary']['open_without_access'] = $openWithoutAccess;

        if ($compare) {
            $payload['comparison'] = array_map('count', responseComparison($expectedIds, $statusByMember, $present));
        }
    } elseif ($payload['settings']['names_visible'] || $managerNames) {
        // Bemerkungen, Zeitpunkte und Antraege anderer sieht ein Mitglied nie (Spec 3.6).
        // $managerNames: die Listenantwort der App gibt Verwaltern die Namen
        // auch ohne "Namen sichtbar" -- daraus bildet die App die Besetzung.
        $members = array_values(array_map(static fn ($m, $id) => [
            'member_id'  => $id,
            'name'       => $m['name'],
            'surname'    => $m['surname'],
            'group_name' => $m['group_name'],
            'status'     => $responses[$id]['status'] ?? null,
        ], $expected, array_keys($expected)));
        $payload['members'] = groupsAttachToMembers($db, $database, $members, $termGroupIds, (string) $apt['date']);
    }

    // FI-28: fertiger Text fuer den Gruppenchat, nur fuer Verwalter und nur
    // solange ein Anstoss noch etwas bringt. Besetzung wie im Druck.
    if (($isManager || $managerNames) && !$started && $payload['appointment']['responses_enabled']) {
        $payload['share'] = shareAppointment($payload, responsesStaffing($payload['members'] ?? [], $statusByMember), BASE_URL);
    }

    return $payload;
}

/** Druckansicht der Besetzung ueber renderReport() -- beendet die Anfrage. */
function responsesRenderPrint($db, $database, array $payload): void
{
    $labels = ['yes' => 'Zusage', 'no' => 'Absage', 'maybe' => 'Unsicher'];
    $apt    = $payload['appointment'];

    $byGroup = [];
    foreach ($payload['members'] as $m) {
        $status = $m['status'] === null ? 'keine Antwort' : $labels[$m['status']];
        // G6: "kurzfristig" nur bei einer Absage.
        if ($m['status'] === 'no' && $m['is_late']) {
            $status .= ' (kurzfristig)';
        }
        // OI-109: offen und ohne Zugang -- Nachhaken hilft hier nicht.
        if ($m['status'] === null && ($m['has_access'] ?? true) === false) {
            $status .= ' (kein Zugang)';
        }
        $byGroup[$m['group_name']][] = [
            $m['surname'] . ', ' . $m['name'],
            $status,
            (string) ($m['comment'] ?? ''),
            $m['status_changed_at'] === null ? '' : date('d.m.Y H:i', strtotime($m['status_changed_at'])),
        ];
    }

    $sections = [];
    foreach ($byGroup as $groupName => $rows) {
        $sections[] = [
            'heading' => $groupName,
            'columns' => ['Name', 'Rückmeldung', 'Bemerkung', 'Zeitpunkt'],
            'rows'    => $rows,
        ];
    }

    // Besetzung je Register am Kopf des Blatts (Spec 2026-10-01, 5.2); die
    // Gliederung darunter bleibt nach Terminart-Gruppe (Entscheidung 1.8.0).
    $statusByMember = [];
    foreach ($payload['members'] as $m) {
        if ($m['status'] !== null) {
            $statusByMember[(int) $m['member_id']] = $m['status'];
        }
    }
    $staffing = responsesStaffing($payload['members'], $statusByMember);
    if (!empty($staffing)) {
        $word = groupSubgroupLabel(systemSetting($db, $database, 'subgroup_label', ''));
        $rows = [];
        foreach ($staffing as $st) {
            $rows[] = [
                $st['group_id'] === null ? "Ohne {$word}" : (string) $st['name'],
                "{$st['yes']} von {$st['expected']}",
                (string) $st['maybe'],
                (string) $st['no'],
                (string) $st['open'],
                $st['shared'] > 0 ? (string) $st['shared'] : '',
            ];
        }
        array_unshift($sections, [
            'heading' => 'Besetzung',
            'columns' => [$word, 'Zusagen', 'Unsicher', 'Absagen', 'Offen', 'Mehrfach eingeteilt'],
            'rows'    => $rows,
        ]);
    }

    $s = $payload['summary'];
    $withoutAccess = (int) ($s['open_without_access'] ?? 0);
    $openNote = "keine Antwort {$s['open']}"
        . ($withoutAccess > 0 ? " (davon {$withoutAccess} ohne Zugang)" : '');
    renderReport($db, $database, [
        'title'    => 'Rückmeldungen: ' . $apt['title'],
        'period'   => date('d.m.Y', strtotime($apt['date'])) . ', ' . substr($apt['start_time'], 0, 5) . ' Uhr',
        'sections' => $sections,
        'notes'    => [
            "Zusage {$s['yes']} · Unsicher {$s['maybe']} · Absage {$s['no']} · {$openNote}",
            'Frist: ' . date('d.m.Y H:i', strtotime($payload['settings']['deadline'])) . ' Uhr',
        ],
    ]);
}

/**
 * Fuer wen geschrieben wird. Sendet bei einem Fehler die Antwort selbst und liefert null.
 *
 * @return ?array{member_id: int, for_other: bool}
 */
function responsesResolveTarget($db, $database, bool $isManager, ?int $authMemberId): ?array
{
    $memberParam = responsesQueryInt('member_id');

    if ($memberParam !== null) {
        if (!$isManager) {
            responsesFail(403, 'Nur Admin und Manager dürfen für andere Mitglieder eintragen');
            return null;
        }
        if ($memberParam < 0) {
            responsesFail(400, 'member_id ist ungültig');
            return null;
        }
        $prefix = $database->table('');
        $stmt = $db->prepare("SELECT 1 FROM {$prefix}members WHERE member_id = ?");
        $stmt->execute([$memberParam]);
        if ($stmt->fetchColumn() === false) {
            responsesFail(404, 'Mitglied nicht gefunden');
            return null;
        }

        return ['member_id' => $memberParam, 'for_other' => true];
    }

    if ($authMemberId === null) {
        responsesFail(403, 'Mit diesem Benutzerkonto ist kein Mitglied verknüpft');
        return null;
    }

    return ['member_id' => $authMemberId, 'for_other' => false];
}

/**
 * Termin, Ziel und Erwartung pruefen -- gemeinsam fuer PUT und DELETE.
 *
 * @return ?array{apt: array, member_id: int}
 */
function responsesPrepareWrite($db, $database, bool $isManager, ?int $authMemberId, string $now,
                               bool $requireEnabled): ?array
{
    $appointmentId = responsesQueryInt('appointment_id');
    if ($appointmentId === null || $appointmentId < 0) {
        responsesFail(400, 'appointment_id fehlt oder ist ungültig');
        return null;
    }

    $apt = responsesFetchAppointment($db, $database, $appointmentId);
    if ($apt === null) {
        responsesFail(404, 'Termin nicht gefunden');
        return null;
    }
    if ($requireEnabled && (int) $apt['responses_enabled'] !== 1) {
        responsesFail(409, 'Für diese Terminart sind keine Rückmeldungen vorgesehen');
        return null;
    }

    $target = responsesResolveTarget($db, $database, $isManager, $authMemberId);
    if ($target === null) {
        return null;
    }

    $expected = responsesDedupeExpected(responsesFetchExpected($db, $database, $appointmentId));
    if (!isset($expected[$target['member_id']])) {
        responsesFail(403, 'Für dieses Mitglied ist zu diesem Termin keine Rückmeldung vorgesehen');
        return null;
    }

    // Nach Beginn nur noch Verwalter fuer ein Mitglied, etwa nach einem Anruf (Spec 5.2).
    if (!$target['for_other'] && responseHasStarted($apt['date'], $apt['start_time'], $now)) {
        responsesFail(409, 'Der Termin hat bereits begonnen');
        return null;
    }

    return ['apt' => $apt, 'member_id' => $target['member_id']];
}

function responsesPut($db, $database, int $authUserId, bool $isManager, ?int $authMemberId, string $now,
                      int $globalHours): void
{
    $ctx = responsesPrepareWrite($db, $database, $isManager, $authMemberId, $now, true);
    if ($ctx === null) {
        return;
    }
    $apt           = $ctx['apt'];
    $memberId      = $ctx['member_id'];
    $appointmentId = (int) $apt['appointment_id'];

    $data       = json_decode((string) file_get_contents('php://input'), true);
    $status     = is_array($data) ? ($data['status'] ?? null) : null;
    $commentRaw = is_array($data) ? ($data['comment'] ?? null) : null;

    $error = responseInputError($status, $commentRaw);
    if ($error !== null) {
        responsesFail(400, $error);
        return;
    }
    $comment       = responseNormalizeComment($commentRaw);
    $requireExcuse = responsesRequireExcuse($db, $database, $apt);

    if ($requireExcuse && $status === 'no' && $comment === null) {
        responsesFail(422, 'Eine Absage zu diesem Termin braucht eine Begründung');
        return;
    }

    $prefix = $database->table('');
    $db->beginTransaction();

    try {
        // Termin zuerst sperren: Ohne diese Sperre nehmen zwei gleichzeitige
        // Erst-PUTs auf denselben Termin je eine Luecken-Sperre in uq_response
        // auf eine noch nicht vorhandene Zeile, und beide INSERTs verklemmen
        // sich gegenseitig (Deadlock 1213). Die Termin-Sperre serialisiert
        // Schreibzugriffe je Termin und macht daraus ein Warten statt eines
        // Deadlocks.
        $db->prepare("SELECT appointment_id FROM {$prefix}appointments WHERE appointment_id = ? FOR UPDATE")
           ->execute([$appointmentId]);

        $existing   = responsesFetchOneForUpdate($db, $database, $appointmentId, $memberId);
        $ownAbsence = responsesFetchOwnAbsence($db, $database, $appointmentId, $memberId);

        $exceptionId      = $existing['exception_id'] ?? null;
        $exceptionCreated = (int) ($existing['exception_created'] ?? 0);
        // Ohne Anwesenheit ist $requireExcuse false und die Aktion 'none'
        // (OI-62, Etappe 2): Ein zuvor angelegter offener Antrag bleibt
        // verknuepft -- Abschalten aendert keine Daten. Er wird wieder
        // sichtbar, sobald die Anwesenheit wieder an ist.
        $action = responseExcuseAction($requireExcuse, $existing['status'] ?? null, $status,
                                       $existing['excuse_state'] ?? null, $ownAbsence !== null,
                                       $exceptionCreated === 1);

        switch ($action) {
            case 'create':
                // G1: created_at explizit auf $now -- Anfrage und Antwort teilen
                // dieselbe PHP-Zeitbasis, statt sich auf CURRENT_TIMESTAMP() der
                // Datenbank zu verlassen (koennte in derselben Millisekunde,
                // aber auf einem anderen Server als $now entstehen).
                $db->prepare("INSERT INTO {$prefix}exceptions
                              (member_id, appointment_id, exception_type, reason,
                               requested_arrival_time, status, created_by, created_at)
                              VALUES (?, ?, 'absence', ?, NULL, 'pending', ?, ?)")
                   ->execute([$memberId, $appointmentId, $comment, $authUserId, $now]);
                $exceptionId      = (int) $db->lastInsertId();
                $exceptionCreated = 1;
                break;

            case 'link':
                // Ein unabhaengig gestellter Antrag wird nur verknuepft (Spec
                // 5.4), 3b: er gehoert weiterhin dem Mitglied, nicht der
                // Rueckmeldung, und wird deshalb nie durch sie geaendert.
                $exceptionId      = (int) $ownAbsence['exception_id'];
                $exceptionCreated = 0;
                break;

            case 'update_reason':
                // A2: zusaetzlich an Mitglied, Termin und exception_type gebunden --
                // eine wiederverwendete exception_id darf nie einen fremden Antrag treffen.
                $db->prepare("UPDATE {$prefix}exceptions SET reason = ?
                              WHERE exception_id = ? AND status = 'pending'
                                AND member_id = ? AND appointment_id = ? AND exception_type = 'absence'")
                   ->execute([$comment, $exceptionId, $memberId, $appointmentId]);
                break;

            case 'delete':
                // A2: dieselbe zusaetzliche Bindung wie bei 'update_reason'.
                $stmt = $db->prepare("DELETE FROM {$prefix}exceptions
                              WHERE exception_id = ? AND status = 'pending'
                                AND member_id = ? AND appointment_id = ? AND exception_type = 'absence'");
                $stmt->execute([$exceptionId, $memberId, $appointmentId]);
                // Nur loesen, wenn wirklich geloescht wurde -- ist der Antrag
                // inzwischen genehmigt (nicht mehr 'pending'), hat eine
                // gleichzeitige Genehmigung gewonnen, und die Verknuepfung bleibt.
                if ($stmt->rowCount() > 0) {
                    $exceptionId      = null;
                    $exceptionCreated = 0;
                }
                break;

            case 'unlink':
                // A1: die Verknuepfung zu einem abgelehnten Antrag loest sich --
                // der abgelehnte Antrag selbst bleibt unveraendert bestehen.
                $exceptionId      = null;
                $exceptionCreated = 0;
                break;
        }

        $statusChangedAt = ($existing !== null && $existing['status'] === $status)
            ? $existing['status_changed_at']
            : $now;

        $db->prepare("INSERT INTO {$prefix}appointment_responses
                      (appointment_id, member_id, status, comment, exception_id, exception_created,
                       status_changed_at, updated_at)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                      ON DUPLICATE KEY UPDATE status = VALUES(status), comment = VALUES(comment),
                          exception_id = VALUES(exception_id), exception_created = VALUES(exception_created),
                          status_changed_at = VALUES(status_changed_at), updated_at = VALUES(updated_at)")
           ->execute([$appointmentId, $memberId, $status, $comment, $exceptionId, $exceptionCreated, $statusChangedAt, $now]);

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('appointment_responses PUT: ' . $e->getMessage());
        responsesFail(500, 'Rückmeldung konnte nicht gespeichert werden');
        return;
    }

    // "own" traegt die Antwort des betroffenen Mitglieds, auch wenn ein Verwalter schrieb.
    echo json_encode(responsesPayload($db, $database, $apt, $isManager, $memberId, $now, $globalHours), JSON_UNESCAPED_UNICODE);
}

function responsesDelete($db, $database, bool $isManager, ?int $authMemberId, string $now): void
{
    $ctx = responsesPrepareWrite($db, $database, $isManager, $authMemberId, $now, false);
    if ($ctx === null) {
        return;
    }
    $apt           = $ctx['apt'];
    $memberId      = $ctx['member_id'];
    $appointmentId = (int) $apt['appointment_id'];
    $prefix        = $database->table('');

    $db->beginTransaction();

    try {
        // Termin zuerst sperren -- derselbe Grund wie in responsesPut(): Ohne
        // diese Sperre koennen gleichzeitige Schreibzugriffe auf denselben
        // Termin ueber die Luecken-Sperren in uq_response in einen Deadlock
        // laufen. Die Termin-Sperre serialisiert sie stattdessen.
        $db->prepare("SELECT appointment_id FROM {$prefix}appointments WHERE appointment_id = ? FOR UPDATE")
           ->execute([$appointmentId]);

        $existing = responsesFetchOneForUpdate($db, $database, $appointmentId, $memberId);
        if ($existing === null) {
            $db->rollBack();
            responsesFail(404, 'Keine Rückmeldung vorhanden');
            return;
        }

        $exceptionCreated = (int) ($existing['exception_created'] ?? 0);
        $action = responseExcuseAction(responsesRequireExcuse($db, $database, $apt),
                                       $existing['status'], null, $existing['excuse_state'], false,
                                       $exceptionCreated === 1);
        if ($action === 'delete') {
            // A2: dieselbe zusaetzliche Bindung wie in responsesPut().
            $db->prepare("DELETE FROM {$prefix}exceptions WHERE exception_id = ? AND status = 'pending'
                          AND member_id = ? AND appointment_id = ? AND exception_type = 'absence'")
               ->execute([(int) $existing['exception_id'], $memberId, $appointmentId]);
        }
        // 'unlink' braucht hier keine Sonderbehandlung: Die ganze Antwortzeile wird
        // gleich geloescht, die Verknuepfung verschwindet mit ihr von selbst.

        $db->prepare("DELETE FROM {$prefix}appointment_responses WHERE response_id = ?")
           ->execute([(int) $existing['response_id']]);

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('appointment_responses DELETE: ' . $e->getMessage());
        responsesFail(500, 'Rückmeldung konnte nicht zurückgenommen werden');
        return;
    }

    echo json_encode(['message' => 'Rückmeldung zurückgenommen'], JSON_UNESCAPED_UNICODE);
}
