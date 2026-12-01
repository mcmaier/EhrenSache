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
 * Der lesende Einzelabruf verrät nicht, dass es den Satz gibt.
 *
 * `GET records|exceptions|work_sessions&id=…` antwortete einem Mitglied bei
 * einem fremden Satz mit 403, bei einer erfundenen Kennung mit 404. Der
 * Unterschied ist die Auskunft: Wer die Kennungen durchzählt, erfährt allein
 * aus dem Rückgabewert, welche belegt sind und welche nicht — ohne je einen
 * Inhalt zu sehen.
 *
 * Seit 1.14.1 sind beide Antworten gleich: 404 mit derselben Meldung. Diese
 * Suite prüft nicht die Zahl allein, sondern die Gleichheit von Antwortstatus
 * und Rumpf — daran scheitert auch eine Fassung, die zwar 404 meldet, aber mit
 * einem verräterischen Text.
 *
 * Schreibende Zugriffe bleiben, wie sie sind: Wer ein PUT oder DELETE auf einen
 * fremden Satz schickt, bekommt weiter 403. Dort ist die Rolle der Grund, nicht
 * die Frage, ob der Satz existiert.
 *
 * Der Einzelabruf von `work_sessions` steht in `worktime_api` — dort liegen die
 * Helfer für die Arbeitszeit.
 */

require_once __DIR__ . '/../lib/api.php';
require_once __DIR__ . '/../lib/cleanup.php';

if (!extension_loaded('curl')) {
    return;
}

/** Kennung, die es sicher nicht gibt. */
const RS_FEHLT = 999000111;

/**
 * Ein fremder Anwesenheitssatz und ein fremder Antrag, einmal angelegt.
 *
 * Fremd heißt: für ein anderes Mitglied als das des Testkontos `user`.
 */
function rsWelt(): array
{
    static $welt   = null;
    static $fehler = null;
    if ($welt !== null) {
        return $welt;
    }
    // Einmal gescheitert, bleibt es gescheitert. Sonst legte jeder Test, der
    // rsWelt() ruft, eine neue Gruppe, Terminart und einen Termin an -- und der
    // Aufraeumtest kannte keine davon (sieben RS-Gruppen je Fehllauf).
    if ($fehler !== null) {
        throw new RuntimeException('Testwelt wurde nicht angelegt: ' . $fehler->getMessage());
    }

    try {
        return $welt = rsWeltAnlegen();
    } catch (Throwable $e) {
        $fehler = $e;
        throw $e;
    }
}

/**
 * Was rsWeltAnlegen() angelegt hat, eingetragen direkt nach jedem Schritt --
 * so raeumt der Aufraeumtest auch eine halb angelegte Welt ab.
 */
function &rsAngelegt(): array
{
    static $ids = [];

    return $ids;
}

function rsWeltAnlegen(): array
{
    $ids    = &rsAngelegt();
    $admin  = apiToken('admin');
    $suffix = uniqid();

    $group = apiRequest('POST', 'member_groups', ['token' => $admin,
        'body' => ['group_name' => "RS {$suffix}"]]);
    assertStatus(201, $group);
    $groupId = $ids['member_groups'] = (int) $group['body']['id'];

    $type = apiRequest('POST', 'appointment_types', ['token' => $admin, 'body' => [
        'type_name' => "RS {$suffix}", 'is_default' => 0, 'color' => '#667eea',
        'group_ids' => [$groupId]]]);
    assertStatus(201, $type);
    $typeId = $ids['appointment_types'] = (int) $type['body']['id'];

    $apt = apiRequest('POST', 'appointments', ['token' => $admin, 'body' => [
        'title' => 'RS-Test', 'date' => date('Y-m-d', strtotime('-3 days')),
        'start_time' => '19:00:00', 'type_id' => $typeId]]);
    assertStatus(201, $apt);
    $aptId = $ids['appointments'] = (int) $apt['body']['id'];

    $ownMemberId = apiMemberId('user');
    assertTrue($ownMemberId !== null, 'Das Testkonto user hat kein verknuepftes Mitglied');

    $members = apiRequest('GET', 'members', ['token' => $admin]);
    $otherId = null;
    foreach (($members['body'] ?? []) as $m) {
        if ((int) $m['member_id'] !== (int) $ownMemberId) {
            $otherId = (int) $m['member_id'];
            break;
        }
    }
    assertTrue($otherId !== null, 'Kein zweites Mitglied fuer den Test vorhanden');

    $record = apiRequest('POST', 'records', ['token' => $admin, 'body' => [
        'member_id' => $otherId, 'appointment_id' => $aptId, 'status' => 'present']]);
    assertStatus(201, $record);
    $ids['records'] = (int) $record['body']['id'];

    $exception = apiRequest('POST', 'exceptions', ['token' => $admin, 'body' => [
        'member_id'      => $otherId,
        'appointment_id' => $aptId,
        'exception_type' => 'absence',
        'reason'         => 'Fremder Antrag fuer den Sichtbarkeitstest']]);
    assertStatus(201, $exception);
    $ids['exceptions'] = (int) $exception['body']['id'];

    return [
        'group'       => $groupId,
        'type'        => $typeId,
        'appointment' => $aptId,
        'member'      => $otherId,
        'record'      => $ids['records'],
        'exception'   => $ids['exceptions'],
    ];
}

/** Fremd und nicht vorhanden müssen von außen ununterscheidbar sein. */
function rsGleicheAntwort(string $resource, int $fremd): void
{
    $token = apiToken('user');

    $aufFremd = apiRequest('GET', $resource, ['token' => $token, 'query' => ['id' => $fremd]]);
    $aufNichts = apiRequest('GET', $resource, ['token' => $token, 'query' => ['id' => RS_FEHLT]]);

    assertStatus(404, $aufFremd, "{$resource}: der fremde Satz wird noch durch den Status verraten");
    assertSame($aufNichts['status'], $aufFremd['status'],
        "{$resource}: fremd und nicht vorhanden liefern verschiedene Status");
    assertSame(json_encode($aufNichts['body']), json_encode($aufFremd['body']),
        "{$resource}: fremd und nicht vorhanden liefern verschiedene Antworten");
}

test('records: ein fremder Satz antwortet wie ein nicht vorhandener', function () {
    rsGleicheAntwort('records', rsWelt()['record']);
});

test('exceptions: ein fremder Antrag antwortet wie ein nicht vorhandener', function () {
    rsGleicheAntwort('exceptions', rsWelt()['exception']);
});

test('records: der eigene Satz bleibt lesbar', function () {
    $welt  = rsWelt();
    $admin = apiToken('admin');

    $eigen = apiRequest('POST', 'records', ['token' => $admin, 'body' => [
        'member_id' => apiMemberId('user'), 'appointment_id' => $welt['appointment'],
        'status' => 'present']]);
    assertStatus(201, $eigen);
    $eigenId = (int) $eigen['body']['id'];

    try {
        $get = apiRequest('GET', 'records', ['token' => apiToken('user'), 'query' => ['id' => $eigenId]]);
        assertStatus(200, $get, 'Der eigene Satz ist mit der neuen Regel mitverschwunden');
        assertSame($eigenId, (int) ($get['body']['record_id'] ?? 0));
    } finally {
        cleanupDelete('records', $eigenId);
    }
});

test('records: der Verwalter sieht den fremden Satz weiterhin', function () {
    $get = apiRequest('GET', 'records', ['token' => apiToken('manager'),
        'query' => ['id' => rsWelt()['record']]]);
    assertStatus(200, $get, 'Die neue Regel trifft auch Verwalter');
});

test('exceptions: der Verwalter sieht den fremden Antrag weiterhin', function () {
    $get = apiRequest('GET', 'exceptions', ['token' => apiToken('manager'),
        'query' => ['id' => rsWelt()['exception']]]);
    assertStatus(200, $get, 'Die neue Regel trifft auch Verwalter');
});

test('exceptions: schreibende Zugriffe auf einen fremden Antrag bleiben bei 403', function () {
    $welt  = rsWelt();
    $token = apiToken('user');

    assertStatus(403, apiRequest('PUT', 'exceptions', ['token' => $token,
        'query' => ['id' => $welt['exception']], 'body' => ['reason' => 'Uebernahmeversuch']]),
        'PUT auf einen fremden Antrag');
    assertStatus(403, apiRequest('DELETE', 'exceptions', ['token' => $token,
        'query' => ['id' => $welt['exception']]]),
        'DELETE auf einen fremden Antrag');
});

// Ruft rsWelt() bewusst nicht: Ist das Anlegen gescheitert, raeumt dieser Test
// trotzdem ab, was bis dahin entstanden ist.
test('record_scope: aufraeumen', function () {
    $ids = &rsAngelegt();
    $abgeraeumt = $ids;
    $ids = [];

    // Reihenfolge nach Fremdschluesseln: Antrag und Satz vor dem Termin,
    // der Termin vor der Terminart, die Terminart vor der Gruppe.
    $steps = [];
    foreach (['exceptions', 'records', 'appointments', 'appointment_types', 'member_groups'] as $resource) {
        if (isset($abgeraeumt[$resource])) {
            $id = $abgeraeumt[$resource];
            $steps[] = static fn () => cleanupDelete($resource, $id);
        }
    }
    cleanupAll(...$steps);

    if (isset($abgeraeumt['records'])) {
        assertStatus(404, apiRequest('GET', 'records', ['token' => apiToken('admin'),
            'query' => ['id' => $abgeraeumt['records']]]), 'Der Testsatz blieb stehen');
    }
    if (isset($abgeraeumt['member_groups'])) {
        assertStatus(404, apiRequest('GET', 'member_groups', ['token' => apiToken('admin'),
            'query' => ['id' => $abgeraeumt['member_groups']]]), 'Die Testgruppe blieb stehen');
    }
});
