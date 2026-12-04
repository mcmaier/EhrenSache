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
 * Ankunftszeit darf fehlen (ab 1.5.0).
 *
 * Frueher setzte records.php die Startzeit des Termins ein, wenn beim Anlegen
 * keine Uhrzeit mitkam -- der Datensatz war damit konstruiert puenktlich.
 * Diese Suite haelt fest, dass eine fehlende Ankunft jetzt fehlend bleibt.
 *
 * Jeder Test legt seinen eigenen Termin an und raeumt ihn im finally wieder
 * weg: Ein Paar aus Mitglied und Termin aus dem Bestand traegt oft schon einen
 * Record, und der Endpunkt antwortet dann mit 409.
 */
declare(strict_types=1);

require_once __DIR__ . '/../lib/api.php';
require_once __DIR__ . '/../lib/cleanup.php';

if (!extension_loaded('curl')) {
    return;
}

/** Legt einen Termin an und liefert seine ID. */
function arrTempAppointment(string $token, string $date = '2031-03-04',
                            string $startTime = '20:00:00'): int
{
    $res = apiRequest('POST', 'appointments', [
        'token' => $token,
        'body'  => ['title' => 'Ankunftszeit-Test', 'date' => $date, 'start_time' => $startTime],
    ]);
    assertStatus(201, $res, 'Testtermin konnte nicht angelegt werden');

    return (int) $res['body']['id'];
}

/**
 * Raeumt den Testtermin samt seiner Records weg.
 *
 * Die ID gehoert in 'query': apiRequest() kennt keinen Schluessel 'id', und
 * ein DELETE ohne sie laeuft in appointments.php gegen appointment_id = NULL
 * -- es loescht nichts und meldet trotzdem Erfolg.
 */
function arrDropAppointment(string $token, int $appointmentId): void
{
    apiRequest('DELETE', 'appointments', [
        'token' => $token,
        'query' => ['id' => $appointmentId],
    ]);
}

/** Irgendein vorhandenes Mitglied — welches, ist fuer diese Suite gleichgueltig. */
function arrAnyMemberId(string $token): int
{
    $res = apiRequest('GET', 'members', ['token' => $token]);
    assertStatus(200, $res);
    assertTrue(!empty($res['body']), 'Kein Mitglied im Bestand');

    return (int) $res['body'][0]['member_id'];
}

/** Die Records eines Termins (GET records liefert eine Liste, kein Objekt). */
function arrRecordsOf(string $token, int $appointmentId): array
{
    $res = apiRequest('GET', 'records', [
        'token' => $token,
        'query' => ['appointment_id' => $appointmentId],
    ]);
    assertStatus(200, $res);

    return $res['body'];
}

test('Ein Record ohne Ankunftszeit bekommt keine erfundene Uhrzeit', function () {
    $token    = apiToken('admin');
    $memberId = arrAnyMemberId($token);
    $aptId    = arrTempAppointment($token);

    try {
        $res = apiRequest('POST', 'records', [
            'token' => $token,
            'body'  => ['member_id' => $memberId, 'appointment_id' => $aptId],
        ]);

        assertStatus(201, $res);
        assertSame(null, $res['body']['arrival_time'],
            'Ohne uebergebene Zeit darf keine Uhrzeit entstehen');

        $records = arrRecordsOf($token, $aptId);
        assertSame(1, count($records));
        assertSame(null, $records[0]['arrival_time'],
            'Auch gelesen muss die Ankunft leer bleiben');
    } finally {
        arrDropAppointment($token, $aptId);
    }
});

test('Eine genehmigte Entschuldigung erzeugt keine Ankunftszeit', function () {
    $token    = apiToken('admin');
    $memberId = arrAnyMemberId($token);
    $aptId    = arrTempAppointment($token, '2031-03-06');

    try {
        $create = apiRequest('POST', 'exceptions', [
            'token' => $token,
            'body'  => ['member_id'      => $memberId,
                        'appointment_id' => $aptId,
                        'exception_type' => 'absence',
                        'reason'         => 'Ankunftszeit-Test',
                        'status'         => 'pending'],
        ]);
        assertStatus(201, $create);
        $exceptionId = (int) $create['body']['id'];

        // Erst die Genehmigung legt den Record an (handleApprovedAbsence).
        $approve = apiRequest('PUT', 'exceptions', [
            'token' => $token,
            'query' => ['id' => $exceptionId],
            'body'  => ['exception_type' => 'absence',
                        'reason'         => 'Ankunftszeit-Test',
                        'status'         => 'approved'],
        ]);
        assertStatus(200, $approve);

        $records = arrRecordsOf($token, $aptId);
        assertSame(1, count($records), 'Die Genehmigung sollte einen Record anlegen');
        assertSame('excused', $records[0]['status']);
        assertSame(null, $records[0]['arrival_time'],
            'Entschuldigt heisst nicht "um 20:00 erschienen"');
    } finally {
        arrDropAppointment($token, $aptId);
    }
});

test('Eine geleerte Ankunftszeit wird als leer gespeichert', function () {
    $token    = apiToken('admin');
    $memberId = arrAnyMemberId($token);
    $aptId    = arrTempAppointment($token, '2031-03-05');

    try {
        $create = apiRequest('POST', 'records', [
            'token' => $token,
            'body'  => ['member_id'      => $memberId,
                        'appointment_id' => $aptId,
                        'arrival_time'   => '2031-03-05 19:58:00'],
        ]);
        assertStatus(201, $create);
        assertSame('2031-03-05 19:58:00', $create['body']['arrival_time']);
        $recordId = (int) $create['body']['id'];

        // Vollstaendiger Koerper, wie ihn das Dashboard schickt. Ein Teilaufruf
        // ist seit 1.9.1 ebenfalls erlaubt (OI-69) und in
        // tests/suites/partial_update_api.php abgedeckt; hier bleibt bewusst
        // der Weg der Oberflaeche stehen.
        $res = apiRequest('PUT', 'records', [
            'token' => $token,
            'query' => ['id' => $recordId],
            'body'  => ['member_id'      => $memberId,
                        'appointment_id' => $aptId,
                        'arrival_time'   => '',
                        'status'         => 'present'],
        ]);
        assertStatus(200, $res);

        $records = arrRecordsOf($token, $aptId);
        assertSame(null, $records[0]['arrival_time'],
            'Ein Leerstring muss als fehlende Zeit ankommen, nicht als Nulldatum');
    } finally {
        arrDropAppointment($token, $aptId);
    }
});

test('DELETE records: unbekannte oder bereits geloeschte id liefert 404, kein Bestand geht verloren', function () {
    // Haelt fest, was einen Fehler verdeckt hatte: die PWA schickte id=undefined,
    // execute() liefert unabhaengig von der Trefferzahl true, der Endpunkt
    // antwortete mit 200 "Record deleted" -- obwohl nichts geloescht wurde.
    $token    = apiToken('admin');
    $memberId = arrAnyMemberId($token);
    $aptId    = arrTempAppointment($token, '2031-03-07');

    try {
        // Eine erfundene ID trifft nichts.
        $frei = apiRequest('DELETE', 'records', [
            'token' => $token,
            'query' => ['id' => 999999],
        ]);
        assertStatus(404, $frei, 'Erfundene id muss 404 liefern, nicht 200');

        // Ein echter Record: einmal loeschen klappt (200), ein zweites Mal
        // auf dieselbe id trifft nichts mehr (404) -- der Bestand bleibt
        // dabei unveraendert, es entsteht kein Fehler in der Datenbank.
        $create = apiRequest('POST', 'records', [
            'token' => $token,
            'body'  => ['member_id' => $memberId, 'appointment_id' => $aptId],
        ]);
        assertStatus(201, $create);
        $recordId = (int) $create['body']['id'];

        assertStatus(200, apiRequest('DELETE', 'records', [
            'token' => $token,
            'query' => ['id' => $recordId],
        ]), 'Der erste Loeschversuch auf einen bestehenden Record muss 200 liefern');

        assertStatus(404, apiRequest('DELETE', 'records', [
            'token' => $token,
            'query' => ['id' => $recordId],
        ]), 'Derselbe Record ist jetzt weg -- ein zweiter Loeschversuch muss 404 liefern');

        assertSame(0, count(arrRecordsOf($token, $aptId)),
            'Nach beiden Versuchen darf kein Record mehr am Termin haengen');
    } finally {
        arrDropAppointment($token, $aptId);
    }
});

test('DELETE appointments: unbekannte oder bereits geloeschte id liefert 404, kein Bestand geht verloren', function () {
    // Derselbe Mangel wie bei records (siehe Test oben), hier fuer
    // appointments.php: execute() liefert unabhaengig von der Trefferzahl
    // true, eine erfundene oder bereits geloeschte id sah bisher wie ein
    // Erfolg aus.
    $token = apiToken('admin');
    $aptId = arrTempAppointment($token, '2031-03-08');

    try {
        // Eine erfundene ID trifft nichts.
        assertStatus(404, apiRequest('DELETE', 'appointments', [
            'token' => $token,
            'query' => ['id' => 999999],
        ]), 'Erfundene id muss 404 liefern, nicht 200');

        // Ein echter Termin: einmal loeschen klappt (200), ein zweites Mal auf
        // dieselbe id trifft nichts mehr (404).
        assertStatus(200, apiRequest('DELETE', 'appointments', [
            'token' => $token,
            'query' => ['id' => $aptId],
        ]), 'Der erste Loeschversuch auf einen bestehenden Termin muss 200 liefern');

        assertStatus(404, apiRequest('DELETE', 'appointments', [
            'token' => $token,
            'query' => ['id' => $aptId],
        ]), 'Derselbe Termin ist jetzt weg -- ein zweiter Loeschversuch muss 404 liefern');

        $nachher = apiRequest('GET', 'appointments', ['token' => $token, 'query' => ['id' => $aptId]]);
        assertStatus(404, $nachher, 'Der Termin darf nach beiden Versuchen nicht mehr existieren');
    } finally {
        // Nach einem gruenen Lauf ohne Wirkung (404), nach einem roten der
        // einzige Weg, den Termin wieder loszuwerden.
        cleanupDelete('appointments', $aptId);
    }
});

test('Die Jahresliste kennt kein Jahr ohne Termin', function () {
    $token = apiToken('admin');

    $before = apiRequest('GET', 'available_years', ['token' => $token]);
    assertStatus(200, $before);
    assertTrue(!empty($before['body']), 'Keine Jahre im Bestand');

    // Ein Jahr jenseits des Bestands, damit der Test niemandem ins Gehege kommt.
    $silvester = max(array_map('intval', $before['body'])) + 5;
    $folgejahr = $silvester + 1;

    $memberId = arrAnyMemberId($token);
    $aptId    = arrTempAppointment($token, "{$silvester}-12-31", '23:00:00');

    try {
        // Ankunft nach Mitternacht: Der Record faellt ins Folgejahr, der
        // Termin bleibt im alten.
        $rec = apiRequest('POST', 'records', [
            'token' => $token,
            'body'  => ['member_id'      => $memberId,
                        'appointment_id' => $aptId,
                        'arrival_time'   => "{$folgejahr}-01-01 00:15:00"],
        ]);
        assertStatus(201, $rec);

        $after = apiRequest('GET', 'available_years', ['token' => $token]);
        $years = array_map('intval', $after['body']);

        assertTrue(in_array($silvester, $years, true),
            "Jahr {$silvester} hat einen Termin und muss waehlbar sein");
        assertTrue(!in_array($folgejahr, $years, true),
            "Jahr {$folgejahr} hat keinen Termin und darf nicht waehlbar sein");
    } finally {
        arrDropAppointment($token, $aptId);
    }
});

test('Ein Record ohne Ankunftszeit wird nicht auf 1970 datiert', function () {
    $admin    = apiToken('admin');
    $memberId = (int) apiMemberId('user');
    $aptId    = arrTempAppointment($admin, '2031-03-07');

    try {
        $rec = apiRequest('POST', 'records', [
            'token' => $admin,
            'body'  => ['member_id' => $memberId, 'appointment_id' => $aptId],
        ]);
        assertStatus(201, $rec);

        $csv = apiRequest('GET', 'my_data', [
            'token' => apiToken('user'),
            'query' => ['format' => 'csv'],
        ]);
        assertStatus(200, $csv);

        assertTrue(
            !str_contains($csv['raw'], '01.01.1970'),
            'strtotime(null) hat den 01.01.1970 in den Auskunftsexport geschrieben'
        );
        assertTrue(
            str_contains($csv['raw'], '07.03.2031'),
            'Das Termindatum sollte im Auskunftsexport stehen'
        );
    } finally {
        arrDropAppointment($admin, $aptId);
    }
});

test('Eine beantragte Ankunft weit vom Termin wird abgewiesen', function () {
    $token    = apiToken('admin');
    $memberId = arrAnyMemberId($token);
    $aptId    = arrTempAppointment($token, '2021-03-08');   // 20:00 Uhr, vergangen: ein Zeitantrag braucht eine stattgefundene Ankunft (OI-82)

    try {
        // Fuenf Stunden vor dem Termin -- ausserhalb jedes Toleranzfensters.
        $res = apiRequest('POST', 'exceptions', [
            'token' => $token,
            'body'  => ['member_id'              => $memberId,
                        'appointment_id'         => $aptId,
                        'exception_type'         => 'time_correction',
                        'reason'                 => 'Ankunftszeit-Test',
                        'requested_arrival_time' => '2021-03-08 15:00:00',
                        'status'                 => 'pending'],
        ]);

        assertStatus(400, $res,
            'Ohne Grenze liesse sich eine Puenktlichkeit behaupten, die niemand pruefen kann');

        // Innerhalb des Fensters geht es weiterhin.
        $ok = apiRequest('POST', 'exceptions', [
            'token' => $token,
            'body'  => ['member_id'              => $memberId,
                        'appointment_id'         => $aptId,
                        'exception_type'         => 'time_correction',
                        'reason'                 => 'Ankunftszeit-Test',
                        'requested_arrival_time' => '2021-03-08 19:55:00',
                        'status'                 => 'pending'],
        ]);
        assertStatus(201, $ok);
    } finally {
        arrDropAppointment($token, $aptId);
    }
});

test('Eine Ankunftszeit weit vom Termin wird auch im Record abgewiesen', function () {
    $token    = apiToken('admin');
    $memberId = arrAnyMemberId($token);
    $aptId    = arrTempAppointment($token, '2031-03-09');   // 20:00 Uhr

    try {
        // Dasselbe Toleranzband wie beim Antrag -- sonst waere der direkte Weg
        // ueber den Record-Dialog die Luecke im Zaun.
        $res = apiRequest('POST', 'records', [
            'token' => $token,
            'body'  => ['member_id'      => $memberId,
                        'appointment_id' => $aptId,
                        'arrival_time'   => '2031-03-09 15:00:00'],
        ]);
        assertStatus(400, $res, 'Eine Ankunft fuenf Stunden vor dem Termin muss auffallen');

        // Ohne Zeit bleibt es erlaubt -- das ist der Hauptfall des Umbaus.
        $ohne = apiRequest('POST', 'records', [
            'token' => $token,
            'body'  => ['member_id' => $memberId, 'appointment_id' => $aptId],
        ]);
        assertStatus(201, $ohne);
        $recordId = (int) $ohne['body']['id'];

        // Nachtraeglich eine unsinnige Zeit setzen: ebenfalls abgewiesen.
        $put = apiRequest('PUT', 'records', [
            'token' => $token,
            'query' => ['id' => $recordId],
            'body'  => ['member_id'      => $memberId,
                        'appointment_id' => $aptId,
                        'arrival_time'   => '2031-03-09 03:00:00',
                        'status'         => 'present'],
        ]);
        assertStatus(400, $put);
    } finally {
        arrDropAppointment($token, $aptId);
    }
});

/** Das Check-in-Fenster in Stunden, wie der Server es gerade anwendet. */
function arrToleranceHours(string $token): int
{
    $res = apiRequest('GET', 'settings', ['token' => $token]);
    foreach ($res['body']['settings'] ?? [] as $setting) {
        if ($setting['setting_key'] === 'checkin_tolerance_hours') {
            return (int) $setting['setting_value'];
        }
    }

    return 2;
}

/** Legt einen Zeitantrag an; $arrival null heisst: ohne Wunschzeit. */
function arrTimeCorrection(string $token, int $memberId, int $aptId, ?string $arrival): array
{
    $body = ['member_id'      => $memberId,
             'appointment_id' => $aptId,
             'exception_type' => 'time_correction',
             'reason'         => 'OI-82-Test',
             'status'         => 'pending'];

    if ($arrival !== null) {
        $body['requested_arrival_time'] = $arrival;
    }

    return apiRequest('POST', 'exceptions', ['token' => $token, 'body' => $body]);
}

test('Kein Zeitantrag fuer einen Termin in der Zukunft (OI-82)', function () {
    $token    = apiToken('admin');
    $memberId = arrAnyMemberId($token);
    $aptId    = arrTempAppointment($token, '2031-03-10');   // 20:00 Uhr

    try {
        // Die Wunschzeit liegt im Fenster des Termins -- die Fensterpruefung
        // allein liess das durch, weil sie nicht gegen jetzt prueft.
        $res = arrTimeCorrection($token, $memberId, $aptId, '2031-03-10 19:55:00');
        assertStatus(400, $res, 'Eine Ankunft in fuenf Jahren laesst sich nicht nachtraeglich beantragen');
        assertTrue(strpos((string) ($res['body']['message'] ?? ''), 'stattgefunden') !== false,
            'Abgewiesen, aber nicht wegen der Zukunft: ' . $res['raw']);

        $ohneZeit = arrTimeCorrection($token, $memberId, $aptId, null);
        assertStatus(400, $ohneZeit, 'Auch ohne Wunschzeit ist ein Zeitantrag vor dem Termin sinnlos');

        // Eine Entschuldigung im Voraus bleibt erlaubt
        $absage = apiRequest('POST', 'exceptions', ['token' => $token, 'body' => [
            'member_id' => $memberId, 'appointment_id' => $aptId,
            'exception_type' => 'absence', 'reason' => 'OI-82-Test', 'status' => 'pending',
        ]]);
        assertStatus(201, $absage, 'Die Entschuldigung im Voraus darf nicht mitgesperrt werden');
    } finally {
        arrDropAppointment($token, $aptId);
    }
});

test('Zeitantrag nach Beginn: nur fuer eine Ankunft, die schon war (OI-82)', function () {
    $token    = apiToken('admin');
    $memberId = arrAnyMemberId($token);
    $tol      = arrToleranceHours($token);

    // Termin vor zehn Minuten: Das Fenster hat begonnen, die Ankunft kann
    // davor oder danach liegen -- aber nicht nach jetzt.
    //
    // Mit eigener Terminart: Ein Termin um jetzt mit der Standardart trifft
    // sonst auf jeden echten Termin derselben Art im Abstand von zwei Stunden
    // und scheitert an der Dublettenpruefung (409) -- abends an den Proben
    // des Demo-Bestands, mittags an einem beliebigen Testtermin.
    $suffix  = uniqid();
    $groupId = (int) (apiRequest('POST', 'member_groups', ['token' => $token,
        'body' => ['group_name' => "ARR {$suffix}"]])['body']['id'] ?? 0);
    $typeId  = $aptId = 0;

    try {
        $typeRes = apiRequest('POST', 'appointment_types', ['token' => $token, 'body' => [
            'type_name' => "ARR {$suffix}", 'is_default' => 0, 'color' => '#667eea', 'group_ids' => [$groupId]]]);
        // Die id vor der Zusicherung merken: Was angelegt ist, raeumt das
        // finally ab, auch wenn die Zusicherung danach rot wird.
        $typeId = (int) ($typeRes['body']['id'] ?? 0);
        assertStatus(201, $typeRes, 'Eigene Terminart fuer den Test');

        $start = new DateTimeImmutable('-10 minutes');
        $aptRes = apiRequest('POST', 'appointments', ['token' => $token, 'body' => [
            'title' => 'Ankunftszeit-Test', 'date' => $start->format('Y-m-d'),
            'start_time' => $start->format('H:i:00'), 'type_id' => $typeId]]);
        $aptId = (int) ($aptRes['body']['id'] ?? 0);
        assertStatus(201, $aptRes, 'Testtermin konnte nicht angelegt werden');

        $jetztOderFrueher = arrTimeCorrection($token, $memberId, $aptId, $start->format('Y-m-d H:i:00'));
        assertStatus(201, $jetztOderFrueher, 'Die Ankunft zum Terminbeginn liegt in der Vergangenheit');

        if ($tol >= 1) {
            // Im Fenster, aber eine halbe Stunde nach jetzt. Weit ueber dem
            // Spielraum fuer eine vorgehende Uhr des Telefons.
            $spaeter = (new DateTimeImmutable('+30 minutes'))->format('Y-m-d H:i:00');
            $res = apiRequest('PUT', 'exceptions', ['token' => $token,
                'query' => ['id' => (int) $jetztOderFrueher['body']['id']],
                'body'  => ['requested_arrival_time' => $spaeter]]);
            assertStatus(400, $res, 'Auch ein PUT darf die Wunschzeit nicht in die Zukunft legen');
        }
    } finally {
        // Termin vor Terminart: Ohne Art (ON DELETE SET NULL) traefe ein
        // liegengebliebener Termin von heute jeden Check-in im Fenster.
        // cleanupDelete() ueberspringt eine id 0 (nie angelegt).
        cleanupAll(
            static fn () => cleanupDelete('appointments', $aptId),
            static fn () => cleanupDelete('appointment_types', $typeId),
            static fn () => cleanupDelete('member_groups', $groupId),
        );
    }
});

test('Ein Zeitantrag fuer die Zukunft laesst sich ablehnen, aber nicht genehmigen (OI-82)', function () {
    $token    = apiToken('admin');
    $memberId = arrAnyMemberId($token);
    $aptId    = arrTempAppointment($token, '2021-03-11');   // 20:00 Uhr

    try {
        // Ein Antrag, der erst nachtraeglich in der Zukunft liegt: angelegt zu
        // einem vergangenen Termin, dann wird der Termin verschoben. Ueber die
        // API laesst sich kein Antrag herstellen, der nur an OI-82 scheitert --
        // die Genehmigung faellt hier schon an der Fensterpruefung. Geprueft
        // wird das Ergebnis: keine Genehmigung, aber eine Ablehnung.
        $antrag = arrTimeCorrection($token, $memberId, $aptId, '2021-03-11 19:55:00');
        assertStatus(201, $antrag);
        $id = (int) $antrag['body']['id'];

        assertStatus(200, apiRequest('PUT', 'appointments', ['token' => $token,
            'query' => ['id' => $aptId],
            'body'  => ['title' => 'Ankunftszeit-Test', 'date' => '2031-03-11', 'start_time' => '20:00:00']]));

        $genehmigt = apiRequest('PUT', 'exceptions', ['token' => $token,
            'query' => ['id' => $id], 'body' => ['status' => 'approved']]);
        assertStatus(400, $genehmigt, 'Die Genehmigung haette einen Record fuer 2031 erzeugt');

        $abgelehnt = apiRequest('PUT', 'exceptions', ['token' => $token,
            'query' => ['id' => $id], 'body' => ['status' => 'rejected']]);
        assertStatus(200, $abgelehnt, 'Ablehnen muss immer moeglich bleiben');
    } finally {
        arrDropAppointment($token, $aptId);
    }
});

test('Neben einer Entschuldigung bleibt ein Zeitantrag zum selben Termin moeglich', function () {
    // Die Dublettensperre gilt je Antragsart (G7). Bis OI-82 prueften das die
    // Rueckmelde-Tests an einem kuenftigen Termin -- dort ist ein Zeitantrag
    // jetzt zu Recht nicht mehr moeglich, deshalb steht die Probe hier.
    $token    = apiToken('admin');
    $memberId = arrAnyMemberId($token);
    $aptId    = arrTempAppointment($token, '2021-03-12');

    try {
        assertStatus(201, apiRequest('POST', 'exceptions', ['token' => $token, 'body' => [
            'member_id' => $memberId, 'appointment_id' => $aptId,
            'exception_type' => 'absence', 'reason' => 'G7-Test', 'status' => 'pending',
        ]]));

        assertStatus(201, arrTimeCorrection($token, $memberId, $aptId, '2021-03-12 19:55:00'),
            'Die Sperre gilt je Antragsart');
    } finally {
        arrDropAppointment($token, $aptId);
    }
});
