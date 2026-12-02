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

require_once __DIR__ . '/../../private/demo/plan.php';

// ---- DemoRandom ----------------------------------------------------------
// Eigener Generator statt mt_rand: Die Folge muss unabhaengig davon sein, ob
// anderer Code zwischendurch aus dem globalen Zufall zieht.

test('DemoRandom liefert bei gleichem Saat dieselbe Folge', function () {
    $a = new DemoRandom(4711);
    $b = new DemoRandom(4711);
    $seqA = [$a->int(0, 999), $a->int(0, 999), $a->int(0, 999)];
    $seqB = [$b->int(0, 999), $b->int(0, 999), $b->int(0, 999)];
    assertSame($seqA, $seqB);
});

test('DemoRandom liefert bei anderem Saat eine andere Folge', function () {
    $a = new DemoRandom(1);
    $b = new DemoRandom(2);
    assertTrue($a->int(0, 999999) !== $b->int(0, 999999));
});

test('DemoRandom::int haelt die Grenzen ein', function () {
    $r = new DemoRandom(99);
    for ($i = 0; $i < 500; $i++) {
        $v = $r->int(3, 7);
        assertTrue($v >= 3 && $v <= 7, "Wert {$v} ausserhalb 3..7");
    }
});

test('DemoRandom::int mit min === max liefert genau diesen Wert', function () {
    $r = new DemoRandom(5);
    assertSame(42, $r->int(42, 42));
});

test('DemoRandom::pick waehlt aus der Liste', function () {
    $r    = new DemoRandom(7);
    $list = ['a', 'b', 'c'];
    for ($i = 0; $i < 50; $i++) {
        assertTrue(in_array($r->pick($list), $list, true));
    }
});

test('DemoRandom::chance(1.0) ist immer wahr, chance(0.0) immer falsch', function () {
    $r = new DemoRandom(13);
    for ($i = 0; $i < 50; $i++) {
        assertSame(true, $r->chance(1.0));
        assertSame(false, $r->chance(0.0));
    }
});

// Ankerwert: haelt einen konkreten Folgewert fest. Ohne diesen Test liefe eine
// Aenderung der Generatorkonstanten (Multiplikator, Inkrement, Maske) gruen
// durch die Suite, obwohl damit jeder bereits erstellte Demo-Screenshot nicht
// mehr reproduzierbar waere.
test('DemoRandom::int liefert fuer Saat 20260908 den festgehaltenen Wert', function () {
    $r = new DemoRandom(20260908);
    assertSame(905, $r->int(0, 999));
});

// Faengt eine Rueckkehr zu "next() % n" (oder eine aequivalente Ziehung aus den
// unteren Bits) ab: Bei einem Zweierpotenz-Bereich wie 0..3 wiederholt sich die
// Folge dann starr mit Periode 4 und enthaelt nie zwei gleiche Werte in Folge.
test('DemoRandom::int(0,3) zeigt kein starres Wiederholungsmuster', function () {
    $r    = new DemoRandom(20260908);
    $seq  = [];
    for ($i = 0; $i < 40; $i++) {
        $seq[] = $r->int(0, 3);
    }
    $hasAdjacentRepeat = false;
    for ($i = 1; $i < count($seq); $i++) {
        if ($seq[$i] === $seq[$i - 1]) {
            $hasAdjacentRepeat = true;
            break;
        }
    }
    assertTrue($hasAdjacentRepeat, 'Folge wirkt wie eine starre Zyklusfolge der Periode 4: ' . implode('', $seq));
});

test('DemoRandom::int(0,4) verteilt ueber 10000 Ziehungen annaehernd gleich', function () {
    $r      = new DemoRandom(20260908);
    $counts = array_fill(0, 5, 0);
    for ($i = 0; $i < 10000; $i++) {
        $counts[$r->int(0, 4)]++;
    }
    foreach ($counts as $value => $count) {
        assertTrue($count >= 1800 && $count <= 2200, "Wert {$value} kam {$count}x vor, erwartet 1800..2200");
    }
});

test('DemoRandom::pick auf leerer Liste wirft', function () {
    assertThrows(fn () => (new DemoRandom(1))->pick([]));
});

// ---- Stammdaten ----------------------------------------------------------

test('buildGroups liefert neun Gruppen mit fortlaufenden IDs, die ersten vier ohne Untergruppe', function () {
    $groups = buildGroups();
    assertSame(9, count($groups));
    assertSame(1, $groups[0]['group_id']);
    assertSame('Aktive', $groups[0]['group_name']);
    assertSame(4, $groups[3]['group_id']);
    assertSame('Ehrenmitglieder', $groups[3]['group_name']);
    foreach (array_slice($groups, 0, 4) as $g) {
        assertSame(0, $g['is_subgroup'], "Gruppe {$g['group_name']} sollte keine Untergruppe sein");
    }
});

test('buildGroups markiert genau eine Gruppe als Vorgabe', function () {
    $defaults = array_filter(buildGroups(), fn ($g) => $g['is_default'] === 1);
    assertSame(1, count($defaults));
});

// ---- Register (Untergruppen) ----------------------------------------------
// Erste echte Untergruppen im Demo-Bestand -- vorher liess sich die dritte
// Stufe des Umschalters nur mit eingeschleusten Testdaten pruefen.

test('buildGroups enthaelt fuenf Untergruppen mit is_subgroup=1 und aufsteigender sort_order', function () {
    $subgroups = array_values(array_filter(buildGroups(), fn ($g) => $g['is_subgroup'] === 1));
    assertSame(5, count($subgroups));

    $expectedNames = ['Flöte', 'Klarinette', 'Trompete', 'Tenorhorn', 'Schlagzeug'];
    $lastOrder     = -1;
    foreach ($subgroups as $idx => $g) {
        assertSame(1, $g['is_subgroup']);
        assertSame($expectedNames[$idx], $g['group_name']);
        assertTrue($g['sort_order'] > $lastOrder, "sort_order von {$g['group_name']} ist nicht aufsteigend");
        $lastOrder = $g['sort_order'];
    }
});

test('jedes Mitglied hat hoechstens zwei Register, mindestens eines hat zwei', function () {
    $subgroupIds = array_map(fn ($g) => $g['group_id'], array_filter(buildGroups(), fn ($g) => $g['is_subgroup'] === 1));

    $r              = new DemoRandom(20260908);
    $m              = buildMembers($r, '2026-09-08');
    $countPerMember = [];
    foreach ($m['assignments'] as $a) {
        if (in_array($a['group_id'], $subgroupIds, true)) {
            $countPerMember[$a['member_id']] = ($countPerMember[$a['member_id']] ?? 0) + 1;
        }
    }

    foreach ($m['members'] as $member) {
        $count = $countPerMember[$member['member_id']] ?? 0;
        assertTrue($count <= 2, "Mitglied {$member['member_id']} hat {$count} Register, erwartet hoechstens 2");
    }

    $withTwo = array_filter($countPerMember, fn ($c) => $c === 2);
    assertTrue(count($withTwo) >= 1, 'Kein Mitglied mit zwei Registern -- die Doppelnennung waere ungeprueft');
});

// Ohne mindestens ein Mitglied ganz ohne Register bliebe der Sammelabschnitt
// ("Ohne " . subgroup_label) im Demo-Bestand leer -- die Oberfläche liesse
// sich dann nie mit echten Daten pruefen, nur mit eingeschleusten Testdaten.
test('mindestens ein Mitglied hat kein Register -- der Sammelabschnitt ist mit echten Daten pruefbar', function () {
    $subgroupIds = array_map(fn ($g) => $g['group_id'], array_filter(buildGroups(), fn ($g) => $g['is_subgroup'] === 1));

    $r              = new DemoRandom(20260908);
    $m              = buildMembers($r, '2026-09-08');
    $countPerMember = [];
    foreach ($m['assignments'] as $a) {
        if (in_array($a['group_id'], $subgroupIds, true)) {
            $countPerMember[$a['member_id']] = ($countPerMember[$a['member_id']] ?? 0) + 1;
        }
    }

    $withoutRegister = array_filter($m['members'], fn ($member) => ($countPerMember[$member['member_id']] ?? 0) === 0);
    assertTrue(count($withoutRegister) >= 1, 'Kein Mitglied ohne Register -- der Sammelabschnitt bliebe ungeprueft');
});

test('buildAppointmentTypes liefert vier Arten mit Farbe', function () {
    $types = buildAppointmentTypes();
    assertSame(4, count($types));
    assertSame('Gesamtprobe', $types[0]['type_name']);
    foreach ($types as $t) {
        assertTrue(preg_match('/^#[0-9A-Fa-f]{6}$/', $t['color']) === 1, "Farbe fehlerhaft: {$t['color']}");
    }
});

test('buildAppointmentTypeGroups bindet die Vorstandssitzung nur an die Vorstandschaft', function () {
    $links = buildAppointmentTypeGroups();
    $board = array_values(array_filter($links, fn ($l) => $l['type_id'] === 4));
    assertSame(1, count($board));
    assertSame(3, $board[0]['group_id']);
});

test('buildAppointmentTypeGroups bindet die Registerprobe an Aktive und Jugend', function () {
    $links   = buildAppointmentTypeGroups();
    $section = array_map(fn ($l) => $l['group_id'], array_filter($links, fn ($l) => $l['type_id'] === 2));
    sort($section);
    assertSame([1, 2], array_values($section));
});

test('buildActivityTypes liefert sechs Taetigkeiten mit gueltigem Nachweisgrad', function () {
    $acts = buildActivityTypes();
    assertSame(6, count($acts));
    foreach ($acts as $a) {
        assertTrue(in_array($a['verification'], ['none', 'start', 'start_end'], true), "unbekannt: {$a['verification']}");
    }
});

test('buildActivityTypes enthaelt mindestens je einen Nachweisgrad', function () {
    $grades = array_unique(array_map(fn ($a) => $a['verification'], buildActivityTypes()));
    sort($grades);
    assertSame(['none', 'start', 'start_end'], array_values($grades));
});

// ---- Mitglieder ----------------------------------------------------------
// validateStationPin ist die echte Pruefung aus dem Produktivcode. Wenn der
// Generator eine PIN erzeugt, die sie ablehnt, koennte sich das Mitglied an der
// Station nicht anmelden — und niemand faende es vor dem Fototermin heraus.
require_once __DIR__ . '/../../private/helpers/station.php';

test('buildMembers liefert 40 Mitglieder mit fortlaufender Nummer', function () {
    $m = buildMembers(new DemoRandom(20260908));
    assertSame(40, count($m['members']));
    assertSame('M001', $m['members'][0]['member_number']);
    assertSame('M040', $m['members'][39]['member_number']);
});

test('buildMembers vergibt eindeutige Mitgliedsnummern und IDs', function () {
    $m       = buildMembers(new DemoRandom(20260908));
    $numbers = array_map(fn ($x) => $x['member_number'], $m['members']);
    $ids     = array_map(fn ($x) => $x['member_id'], $m['members']);
    assertSame(40, count(array_unique($numbers)));
    assertSame(40, count(array_unique($ids)));
});

test('buildMembers setzt genau drei Mitglieder inaktiv', function () {
    $m        = buildMembers(new DemoRandom(20260908));
    $inactive = array_filter($m['members'], fn ($x) => $x['active'] === 0);
    assertSame(3, count($inactive));
});

test('buildMembers gibt jedem Mitglied genau einen Mitgliedschaftszeitraum', function () {
    $m = buildMembers(new DemoRandom(20260908));
    assertSame(40, count($m['membership_dates']));
});

test('buildMembers beendet den Zeitraum genau bei den inaktiven Mitgliedern', function () {
    $m      = buildMembers(new DemoRandom(20260908));
    $closed = array_filter($m['membership_dates'], fn ($d) => $d['end_date'] !== null);
    assertSame(3, count($closed));
    // Ein beendeter Zeitraum ist die Zeit, in der das Mitglied aktiv WAR --
    // Status inactive hiesse seit OI-130 "in diesem Zeitraum inaktiv".
    foreach ($m['membership_dates'] as $d) {
        assertSame('active', $d['status']);
    }
});

test('buildMembers ordnet jedes Mitglied mindestens einer Gruppe zu', function () {
    $m      = buildMembers(new DemoRandom(20260908));
    $byMemb = [];
    foreach ($m['assignments'] as $a) {
        $byMemb[$a['member_id']] = true;
    }
    assertSame(40, count($byMemb));
});

test('buildMembers haelt die Gruppenstaerken ein', function () {
    $m     = buildMembers(new DemoRandom(20260908));
    $count = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
    foreach ($m['assignments'] as $a) {
        // Nur die vier Zugehoerigkeits-Gruppen zaehlen. Seit den Registern
        // (Gruppe 5-9, is_subgroup=1) enthaelt $m['assignments'] eine
        // zweite, unabhaengige Zuordnung je Mitglied -- DEMO_GROUP_SIZES
        // beschreibt nur die Staerke von Aktive/Jugend/Vorstandschaft/
        // Ehrenmitglieder, Register haben hier keine erwartete Staerke.
        if (isset($count[$a['group_id']])) {
            $count[$a['group_id']]++;
        }
    }
    assertSame(28, $count[1], 'Aktive');
    assertSame(8, $count[2], 'Jugend');
    assertSame(6, $count[3], 'Vorstandschaft');
    assertSame(4, $count[4], 'Ehrenmitglieder');
});

test('buildMembers vergibt 15 gewuerfelte PINs plus die oeffentliche', function () {
    // Mit der Standard-Saat faellt Mitglied 1 nicht unter die 15 gewuerfelten,
    // die oeffentliche PIN kommt also als sechzehnte hinzu.
    $m       = buildMembers(new DemoRandom(20260908));
    $withPin = array_filter($m['members'], fn ($x) => $x['pin'] !== null);
    assertSame(16, count($withPin));
});

test('Mitglied 1 traegt bei jeder Saat die oeffentliche Stations-PIN', function () {
    assertSame(null, validateStationPin(DEMO_PUBLIC_PIN, 4), 'oeffentliche PIN verletzt die PIN-Regeln');
    foreach ([20260908, 1, 42, 99999] as $saat) {
        $m = buildMembers(new DemoRandom($saat));
        $eins = array_values(array_filter($m['members'], fn ($x) => $x['member_id'] === DEMO_PUBLIC_PIN_MEMBER_ID))[0];
        assertSame('M001', $eins['member_number']);
        assertSame(DEMO_PUBLIC_PIN, $eins['pin'], "Saat {$saat}");
    }
});

test('jede erzeugte PIN besteht validateStationPin', function () {
    $m = buildMembers(new DemoRandom(20260908));
    foreach ($m['members'] as $x) {
        if ($x['pin'] === null) {
            continue;
        }
        assertSame(null, validateStationPin($x['pin'], 4), "PIN {$x['pin']} abgelehnt");
    }
});

test('buildMembers ist bei gleichem Saat reproduzierbar', function () {
    $a = buildMembers(new DemoRandom(20260908));
    $b = buildMembers(new DemoRandom(20260908));
    assertSame($a, $b);
});

// start_date und end_date wurden unabhaengig gezogen und konnten invertiert sein
// (z. B. Saat 151, Mitglied 19: start 2025-11-01, end 2025-08-13). Der Vorgabesaat
// 20260908 zeigt den Fehler nicht -- deshalb hier ueber viele Saaten pruefen statt
// nur ueber den einen Vorgabewert.
test('buildMembers: end_date liegt fuer alle Saaten 1..300 nach start_date und nicht nach dem Stichtag', function () {
    $referenceDate = '2026-09-08';
    for ($seed = 1; $seed <= 300; $seed++) {
        $m = buildMembers(new DemoRandom($seed), $referenceDate);
        foreach ($m['membership_dates'] as $d) {
            if ($d['end_date'] === null) {
                continue;
            }
            assertTrue(
                strtotime($d['end_date']) > strtotime($d['start_date']),
                "Saat {$seed}, Mitglied {$d['member_id']}: end_date {$d['end_date']} liegt nicht nach start_date {$d['start_date']}"
            );
            assertTrue(
                strtotime($d['end_date']) <= strtotime($referenceDate),
                "Saat {$seed}, Mitglied {$d['member_id']}: end_date {$d['end_date']} liegt nach dem Stichtag {$referenceDate}"
            );
        }
    }
});

test('demoShiftDate wirft bei ungueltigem Datum statt still auf die Systemuhr zurueckzufallen', function () {
    assertThrows(fn () => demoShiftDate('kein-datum', 5));
});

// ---- Termine -------------------------------------------------------------

test('buildAppointments deckt zwoelf Monate rueckwaerts bis zum Ende der laufenden Serie ab', function () {
    $appts = buildAppointments(new DemoRandom(20260908), '2026-09-08');
    $dates = array_map(fn ($a) => $a['date'], $appts);
    sort($dates);
    assertTrue($dates[0] >= '2025-09-08', "frühester Termin {$dates[0]} liegt vor dem Fenster");
    // Monatsletzter fuenf Monate nach dem Stichtagsmonat (demoSeriesWindow()).
    assertTrue(end($dates) <= '2027-02-28', 'spätester Termin liegt hinter dem Fenster');
});

test('buildAppointments liefert zwischen 120 und 150 Termine', function () {
    $count = count(buildAppointments(new DemoRandom(20260908), '2026-09-08'));
    assertTrue($count >= 120 && $count <= 150, "unerwartete Menge: {$count}");
});

// Kalender und PWA-Terminliste brauchen Termine ueber Monate voraus -- bis
// 1.11.1 endete der Bestand vier Termine nach dem Stichtag.
test('buildAppointments plant Proben und Vorstandssitzung mindestens vier Monate voraus', function () {
    foreach (['2026-09-08', '2026-09-30', '2027-01-01', '2028-02-29'] as $ref) {
        $appts = buildAppointments(new DemoRandom(20260908), $ref);
        // Die Serie endet fuenf bis sechs Monate nach dem Stichtag; der letzte
        // Termin einer Regel (erster Montag, alle zwei Wochen) liegt je nach
        // Kalender bis zu einem Monat davor.
        $limit = demoShiftDate($ref, 120);
        foreach ([1, 2, 4] as $typeId) {
            $late  = array_filter($appts, fn ($a) => $a['type_id'] === $typeId && $a['date'] > $limit);
            assertTrue(count($late) > 0, "Stichtag {$ref}: Terminart {$typeId} endet vor {$limit}");
        }
        $future = array_filter($appts, fn ($a) => $a['date'] > $ref);
        assertTrue(count($future) >= 30, "Stichtag {$ref}: nur " . count($future) . ' kuenftige Termine');
    }
});

test('buildAppointments legt keinen Auftritt in die Zukunft', function () {
    // Der kommende Auftritt entsteht getrennt in buildFutureConcert().
    $appts  = buildAppointments(new DemoRandom(20260908), '2026-09-08');
    $future = array_filter($appts, fn ($a) => $a['type_id'] === 3 && $a['date'] > '2026-09-08');
    assertSame(0, count($future));
});

test('buildAppointments nutzt alle vier Terminarten', function () {
    $types = array_unique(array_map(fn ($a) => $a['type_id'], buildAppointments(new DemoRandom(20260908), '2026-09-08')));
    sort($types);
    assertSame([1, 2, 3, 4], array_values($types));
});

test('Gesamtproben liegen freitags um 20:00', function () {
    $appts = buildAppointments(new DemoRandom(20260908), '2026-09-08');
    foreach ($appts as $a) {
        if ($a['type_id'] !== 1) {
            continue;
        }
        assertSame('20:00:00', $a['start_time']);
        assertSame('5', date('N', strtotime($a['date'])), "{$a['date']} ist kein Freitag");
    }
});

test('buildAppointments vergibt eindeutige, fortlaufende IDs', function () {
    $appts = buildAppointments(new DemoRandom(20260908), '2026-09-08');
    $ids   = array_map(fn ($a) => $a['appointment_id'], $appts);
    assertSame(count($ids), count(array_unique($ids)));
    assertSame(1, min($ids));
});

test('buildAppointments vergibt die IDs in chronologischer Reihenfolge', function () {
    $appts = buildAppointments(new DemoRandom(20260908), '2026-09-08');
    assertSame(range(1, count($appts)), array_column($appts, 'appointment_id'));
    $keys   = array_map(fn ($a) => $a['date'] . ' ' . $a['start_time'], $appts);
    $sorted = $keys;
    sort($sorted);
    assertSame($sorted, $keys);
});

// ---- Terminserien (FI-7) ---------------------------------------------------

/**
 * Seriendefinition, wie die Oberflaeche sie an POST appointment_series schickt.
 * seriesDefinitionFromRequest() ist die Pruefung der Anwendung -- was sie
 * ablehnt, liesse sich dort so nie anlegen.
 */
function demoSeriesRequest(array $series): array
{
    return [
        'rrule' => $series['rrule'], 'start_date' => $series['start_date'], 'until' => $series['until'],
        'exdates' => $series['exdates'], 'title' => $series['title'], 'type_id' => $series['type_id'],
        'description' => $series['description'], 'start_time' => $series['start_time'],
        'end_time' => $series['end_time'], 'location' => $series['location'],
    ];
}

test('buildAppointmentSeries liefert je Probe und Vorstandssitzung eine ausgelaufene und eine laufende Serie', function () {
    $series = buildAppointmentSeries('2026-09-21')['series'];
    assertSame([1, 2, 3, 4, 5, 6], array_column($series, 'series_id'));
    assertSame(['Gesamtprobe', 'Registerprobe', 'Vorstandssitzung', 'Gesamtprobe', 'Registerprobe', 'Vorstandssitzung'],
        array_column($series, 'title'));
    assertSame([1, 2, 4, 1, 2, 4], array_column($series, 'type_id'));
    assertSame('FREQ=WEEKLY;INTERVAL=1;BYDAY=FR', $series[0]['rrule']);
    assertSame('FREQ=WEEKLY;INTERVAL=2;BYDAY=TU', $series[1]['rrule']);
    assertSame('FREQ=MONTHLY;INTERVAL=1;BYDAY=1MO', $series[2]['rrule']);

    // Stichtag 21.09.2026: Grenze 01.06.2026, Horizont 28.02.2027.
    foreach ([0, 1, 2] as $i) {
        assertSame('2026-05-31', $series[$i]['until'], "Serie {$series[$i]['series_id']}");
        assertSame('2027-02-28', $series[$i + 3]['until'], "Serie {$series[$i + 3]['series_id']}");
        assertTrue($series[$i + 3]['start_date'] >= '2026-06-01', "Serie {$series[$i + 3]['series_id']} beginnt zu frueh");
    }
});

test('jede Serie besteht die Pruefung von POST appointment_series (hoechstens zwoelf Monate, gueltige Regel)', function () {
    require_once __DIR__ . '/../../private/helpers/appointment_details.php';
    require_once __DIR__ . '/../../private/helpers/appointment_series.php';

    foreach (['2026-09-08', '2026-09-21', '2026-12-31', '2027-03-01', '2028-02-29', '2031-08-15'] as $ref) {
        foreach (buildAppointmentSeries($ref)['series'] as $series) {
            [$def, $fehler] = seriesDefinitionFromRequest(demoSeriesRequest($series));
            assertSame(null, $fehler, "Stichtag {$ref}, Serie {$series['series_id']}: {$fehler}");
            assertSame($series['rrule'], $def['rrule'], "Stichtag {$ref}: Regel nicht kanonisch");
        }
    }
});

test('Serientermine sind genau die Regel ohne exdates, und die exdates sind genau die Feiertage', function () {
    foreach (['2026-09-08', '2026-09-21', '2027-04-10', '2028-02-29'] as $ref) {
        $plan = buildAppointmentSeries($ref);
        foreach ($plan['series'] as $series) {
            $all        = expandOccurrences(parseRrule($series['rrule']), $series['start_date'], $series['until']);
            $holidays   = holidaysBetween($series['start_date'], $series['until'], 'BW');
            $expectedEx = array_values(array_filter($all, fn ($d) => isset($holidays[$d])));

            assertSame($expectedEx, $series['exdates'], "Stichtag {$ref}, Serie {$series['series_id']}: exdates");
            assertSame(array_values(array_diff($all, $expectedEx)), $plan['dates'][$series['series_id']],
                "Stichtag {$ref}, Serie {$series['series_id']}: Termine");
            assertSame($all[0], $series['start_date'], "Stichtag {$ref}, Serie {$series['series_id']}: Beginn ist nicht der erste Termin");
        }
    }
});

test('der Serienbestand enthaelt keinen Feiertag in Baden-Wuerttemberg, die exdates aber welche', function () {
    $exdates = 0;
    foreach (['2026-09-08', '2026-09-21', '2027-06-01'] as $ref) {
        $appts    = buildAppointments(new DemoRandom(20260908), $ref);
        $holidays = holidaysBetween(demoShiftDate($ref, -400), demoShiftDate($ref, 400), 'BW');
        foreach ($appts as $a) {
            if ($a['series_id'] !== null) {
                assertTrue(!isset($holidays[$a['date']]), "Stichtag {$ref}: {$a['title']} am Feiertag {$a['date']}");
            }
        }
        foreach (buildAppointmentSeries($ref)['series'] as $series) {
            $exdates += count($series['exdates']);
        }
    }
    // Karfreitag faellt immer auf einen Freitag -- ohne exdates waere der Ausschluss nicht wirksam geprueft.
    assertTrue($exdates > 0, 'kein einziger Feiertag ausgelassen');
});

test('Proben und Vorstandssitzungen tragen ihre Serie, Auftritte keine; nichts ist abgeloest', function () {
    $appts  = buildAppointments(new DemoRandom(20260908), '2026-09-21');
    $series = [];
    foreach (buildAppointmentSeries('2026-09-21')['series'] as $s) {
        $series[$s['series_id']] = $s;
    }
    foreach ($appts as $a) {
        assertSame(0, $a['is_detached']);
        if ($a['type_id'] === 3) {
            assertSame(null, $a['series_id'], "Auftritt {$a['date']} haengt an einer Serie");
            continue;
        }
        $s = $series[$a['series_id']] ?? null;
        assertTrue($s !== null, "{$a['title']} {$a['date']} ohne Serie");
        assertSame($s['title'], $a['title']);
        assertSame($s['type_id'], $a['type_id']);
        assertSame($s['start_time'], $a['start_time']);
        assertSame($s['end_time'], $a['end_time']);
        assertSame($s['location'], $a['location']);
        assertTrue($a['date'] >= $s['start_date'] && $a['date'] <= $s['until'], "{$a['date']} liegt ausserhalb von Serie {$s['series_id']}");
    }
});

test('vergangene Serientermine tragen Anwesenheiten', function () {
    $plan     = buildDemoPlan(20260908, '2026-09-21');
    $inSeries = [];
    foreach ($plan['appointments'] as $a) {
        if ($a['series_id'] !== null && $a['date'] <= '2026-09-21') {
            $inSeries[$a['appointment_id']] = true;
        }
    }
    $withRecords = array_filter($plan['records'], fn ($r) => isset($inSeries[$r['appointment_id']]));
    assertTrue(count($withRecords) > 1000, 'zu wenige Anwesenheiten an Serienterminen: ' . count($withRecords));
});

test('die laufende Registerprobe haelt den Zweiwochentakt der vorigen', function () {
    foreach (['2026-09-08', '2026-09-21', '2027-01-15'] as $ref) {
        $plan  = buildAppointmentSeries($ref);
        $dates = array_merge(
            expandOccurrences(parseRrule($plan['series'][1]['rrule']), $plan['series'][1]['start_date'], $plan['series'][1]['until']),
            expandOccurrences(parseRrule($plan['series'][4]['rrule']), $plan['series'][4]['start_date'], $plan['series'][4]['until'])
        );
        for ($i = 1; $i < count($dates); $i++) {
            $gap = (int) round((strtotime($dates[$i]) - strtotime($dates[$i - 1])) / 86400);
            assertSame(14, $gap, "Stichtag {$ref}: {$dates[$i - 1]} -> {$dates[$i]}");
        }
    }
});

test('die Seriengrenzen haengen am Monat, nicht am Tag', function () {
    // Die oeffentliche Demo setzt sich stuendlich mit dem aktuellen Datum zurueck.
    $a = buildAppointmentSeries('2026-09-01')['series'];
    $b = buildAppointmentSeries('2026-09-30')['series'];
    assertSame(array_column($a, 'until'), array_column($b, 'until'));
    assertSame(array_column(array_slice($a, 3), 'start_date'), array_column(array_slice($b, 3), 'start_date'));
});

test('buildAppointmentSeries ist rein: gleicher Stichtag, gleicher Bestand', function () {
    assertSame(buildAppointmentSeries('2026-09-21'), buildAppointmentSeries('2026-09-21'));
});

test('buildAppointments ist bei gleichem Saat reproduzierbar', function () {
    $a = buildAppointments(new DemoRandom(20260908), '2026-09-08');
    $b = buildAppointments(new DemoRandom(20260908), '2026-09-08');
    assertSame($a, $b);
});

test('Auftrittstitel passen zum Monat des Termins', function () {
    // Ein "Adventsstaendchen" im Juli faellt auf dem Screenshot der
    // Terminuebersicht sofort auf. Der Titel muss aus dem Datum folgen,
    // nicht aus der Position in einer Liste.
    foreach ([20260908, 1, 77, 4711] as $seed) {
        foreach (buildAppointments(new DemoRandom($seed), '2026-09-08') as $a) {
            if ($a['type_id'] !== 3) {
                continue;
            }
            $month = (int) date('n', strtotime($a['date']));
            assertSame(DEMO_PERFORMANCE_TITLES[$month], $a['title'], "{$a['date']} traegt '{$a['title']}'");
        }
    }
});

// ---- Anwesenheiten -------------------------------------------------------

test('buildRecords erzeugt nur Eintraege zu vergangenen Terminen', function () {
    $r      = new DemoRandom(20260908);
    $m      = buildMembers($r, '2026-09-08');
    $appts  = buildAppointments($r, '2026-09-08');
    $recs   = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');
    $byId   = [];
    foreach ($appts as $a) {
        $byId[$a['appointment_id']] = $a['date'];
    }
    foreach ($recs as $rec) {
        assertTrue($byId[$rec['appointment_id']] <= '2026-09-08', 'Anwesenheit an einem Zukunftstermin');
    }
});

test('buildRecords erzeugt keine Anwesenheit ausserhalb der Gruppenbindung', function () {
    $r     = new DemoRandom(20260908);
    $m     = buildMembers($r, '2026-09-08');
    $appts = buildAppointments($r, '2026-09-08');
    $recs  = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');

    $groupsOf = [];
    foreach ($m['assignments'] as $a) {
        $groupsOf[$a['member_id']][] = $a['group_id'];
    }
    $typeOf = [];
    foreach ($appts as $a) {
        $typeOf[$a['appointment_id']] = $a['type_id'];
    }
    $groupsForType = [];
    foreach (buildAppointmentTypeGroups() as $l) {
        $groupsForType[$l['type_id']][] = $l['group_id'];
    }

    foreach ($recs as $rec) {
        $allowed = $groupsForType[$typeOf[$rec['appointment_id']]];
        $mine    = $groupsOf[$rec['member_id']];
        assertTrue(count(array_intersect($allowed, $mine)) > 0, "Mitglied {$rec['member_id']} gehoert nicht zum Termin");
    }
});

test('buildRecords streut die Ankunftszeit um den Terminbeginn', function () {
    $r      = new DemoRandom(20260908);
    $m      = buildMembers($r, '2026-09-08');
    $appts  = buildAppointments($r, '2026-09-08');
    $recs   = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');
    $startOf = [];
    foreach ($appts as $a) {
        $startOf[$a['appointment_id']] = $a['date'] . ' ' . $a['start_time'];
    }
    $offsets = [];
    foreach ($recs as $rec) {
        $offsets[] = (strtotime($rec['arrival_time']) - strtotime($startOf[$rec['appointment_id']])) / 60;
    }
    assertTrue(min($offsets) <= -5, 'niemand kommt zu frueh — Streuung fehlt');
    assertTrue(max($offsets) >= 15, 'niemand kommt spaet — Streuung fehlt');
    assertTrue(max($offsets) <= 40, 'Ausreisser ueber 40 Minuten');
});

test('buildRecords nutzt vier verschiedene Check-in-Quellen', function () {
    $r       = new DemoRandom(20260908);
    $m       = buildMembers($r, '2026-09-08');
    $appts   = buildAppointments($r, '2026-09-08');
    $recs    = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');
    $sources = array_unique(array_map(fn ($x) => $x['checkin_source'], $recs));
    sort($sources);
    assertSame(['admin', 'auto_checkin', 'station_pin', 'user_totp'], array_values($sources));
});

test('Station-Anwesenheiten tragen den Stationsnamen als Ort', function () {
    $r     = new DemoRandom(20260908);
    $m     = buildMembers($r, '2026-09-08');
    $appts = buildAppointments($r, '2026-09-08');
    $recs  = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');
    foreach ($recs as $rec) {
        if ($rec['checkin_source'] === 'station_pin') {
            assertSame(DEMO_STATION_NAME, $rec['location_name']);
        }
    }
});

test('buildRecords erzeugt genug Eintraege fuer eine aussagekraeftige Statistik', function () {
    $r     = new DemoRandom(20260908);
    $m     = buildMembers($r, '2026-09-08');
    $appts = buildAppointments($r, '2026-09-08');
    $recs  = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');
    assertTrue(count($recs) > 1500, 'zu wenige Anwesenheiten: ' . count($recs));
});

test('buildRecords ist bei gleichem Saat reproduzierbar', function () {
    $r1 = new DemoRandom(20260908);
    $m1 = buildMembers($r1, '2026-09-08');
    $a1 = buildAppointments($r1, '2026-09-08');
    $x1 = buildRecords($r1, $m1['members'], $m1['assignments'], $m1['membership_dates'], $a1, buildAppointmentTypeGroups(), '2026-09-08');

    $r2 = new DemoRandom(20260908);
    $m2 = buildMembers($r2, '2026-09-08');
    $a2 = buildAppointments($r2, '2026-09-08');
    $x2 = buildRecords($r2, $m2['members'], $m2['assignments'], $m2['membership_dates'], $a2, buildAppointmentTypeGroups(), '2026-09-08');

    assertSame($x1, $x2);
});

test('buildRecords erzeugt keine Anwesenheit ausserhalb des Mitgliedschaftszeitraums', function () {
    // Das Mitgliedsprofil nennt das Eintrittsdatum. Steht in der
    // Anwesenheitsliste ein frueherer Termin, faellt das auf dem Screenshot auf.
    // Ueber mehrere Saaten geprueft: Beim Vorgabesaat allein waren es 14 Faelle,
    // ueber 50 Saaten 370.
    foreach ([20260908, 1, 42, 151] as $seed) {
        $r      = new DemoRandom($seed);
        $m      = buildMembers($r, '2026-09-08');
        $appts  = buildAppointments($r, '2026-09-08');
        $recs   = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');

        $period = [];
        foreach ($m['membership_dates'] as $d) {
            $period[$d['member_id']] = $d;
        }
        $dateOf = [];
        foreach ($appts as $a) {
            $dateOf[$a['appointment_id']] = $a['date'];
        }

        foreach ($recs as $rec) {
            $p    = $period[$rec['member_id']];
            $date = $dateOf[$rec['appointment_id']];
            assertTrue($date >= $p['start_date'], "Saat {$seed}: Mitglied {$rec['member_id']} am {$date}, Eintritt {$p['start_date']}");
            if ($p['end_date'] !== null) {
                assertTrue($date <= $p['end_date'], "Saat {$seed}: Mitglied {$rec['member_id']} am {$date}, Austritt {$p['end_date']}");
            }
        }
    }
});

// ---- Antraege ------------------------------------------------------------

test('buildExceptions liefert 25 Antraege', function () {
    $r     = new DemoRandom(20260908);
    $m     = buildMembers($r, '2026-09-08');
    $appts = buildAppointments($r, '2026-09-08');
    $recs  = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');
    assertSame(25, count(buildExceptions($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), $recs, '2026-09-08')));
});

test('buildExceptions enthaelt mindestens vier offene Antraege', function () {
    $r       = new DemoRandom(20260908);
    $m       = buildMembers($r, '2026-09-08');
    $appts   = buildAppointments($r, '2026-09-08');
    $recs    = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');
    $pending = array_filter(buildExceptions($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), $recs, '2026-09-08'), fn ($e) => $e['status'] === 'pending');
    assertTrue(count($pending) >= 4, 'zu wenige offene Antraege: ' . count($pending));
});

test('buildExceptions nutzt beide Antragsarten', function () {
    $r     = new DemoRandom(20260908);
    $m     = buildMembers($r, '2026-09-08');
    $appts = buildAppointments($r, '2026-09-08');
    $recs  = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');
    $kinds = array_unique(array_map(fn ($e) => $e['exception_type'], buildExceptions($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), $recs, '2026-09-08')));
    sort($kinds);
    assertSame(['absence', 'time_correction'], array_values($kinds));
});

test('Zeitkorrekturen tragen eine gewuenschte Ankunftszeit, Abwesenheiten nicht', function () {
    $r     = new DemoRandom(20260908);
    $m     = buildMembers($r, '2026-09-08');
    $appts = buildAppointments($r, '2026-09-08');
    $recs  = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');
    foreach (buildExceptions($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), $recs, '2026-09-08') as $e) {
        if ($e['exception_type'] === 'time_correction') {
            assertTrue($e['requested_arrival_time'] !== null, 'Zeitkorrektur ohne Zeit');
        } else {
            assertSame(null, $e['requested_arrival_time']);
        }
    }
});

test('entschiedene Antraege tragen Entscheider und Zeitpunkt, offene nicht', function () {
    $r     = new DemoRandom(20260908);
    $m     = buildMembers($r, '2026-09-08');
    $appts = buildAppointments($r, '2026-09-08');
    $recs  = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');
    foreach (buildExceptions($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), $recs, '2026-09-08') as $e) {
        if ($e['status'] === 'pending') {
            assertSame(null, $e['approved_by']);
            assertSame(null, $e['approved_at']);
        } else {
            assertTrue($e['approved_by'] !== null, 'entschiedener Antrag ohne Entscheider');
            assertTrue($e['approved_at'] !== null, 'entschiedener Antrag ohne Zeitpunkt');
        }
    }
});

test('Antraege liegen im Mitgliedschaftszeitraum des Mitglieds', function () {
    // Gemessen vor der Behebung: 2 von 25 beim Vorgabesaat, 113 von 1250
    // ueber 50 Saaten. Ein Antrag fuer einen Termin, an dem das Mitglied noch
    // nicht im Verein war.
    foreach ([20260908, 1, 42, 151] as $seed) {
        $r      = new DemoRandom($seed);
        $m      = buildMembers($r, '2026-09-08');
        $appts  = buildAppointments($r, '2026-09-08');
        $recs   = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');
        $exc    = buildExceptions($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), $recs, '2026-09-08');

        $period = [];
        foreach ($m['membership_dates'] as $d) {
            $period[$d['member_id']] = $d;
        }
        $dateOf = [];
        foreach ($appts as $a) {
            $dateOf[$a['appointment_id']] = $a['date'];
        }

        foreach ($exc as $e) {
            $p    = $period[$e['member_id']];
            $date = $dateOf[$e['appointment_id']];
            assertTrue($date >= $p['start_date'], "Saat {$seed}: Antrag am {$date}, Eintritt {$p['start_date']}");
            if ($p['end_date'] !== null) {
                assertTrue($date <= $p['end_date'], "Saat {$seed}: Antrag am {$date}, Austritt {$p['end_date']}");
            }
        }
    }
});

test('Entschuldigungen betreffen nur Termine ohne erfasste Anwesenheit', function () {
    // Gemessen vor der Behebung: 9 von 17 Entschuldigungen beim Vorgabesaat
    // betrafen Termine, an denen das Mitglied anwesend war.
    foreach ([20260908, 1, 42, 151] as $seed) {
        $r     = new DemoRandom($seed);
        $m     = buildMembers($r, '2026-09-08');
        $appts = buildAppointments($r, '2026-09-08');
        $recs  = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');
        $exc   = buildExceptions($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), $recs, '2026-09-08');

        $present = [];
        foreach ($recs as $rec) {
            $present[$rec['member_id'] . '-' . $rec['appointment_id']] = true;
        }

        foreach ($exc as $e) {
            $key = $e['member_id'] . '-' . $e['appointment_id'];
            if ($e['exception_type'] === 'absence') {
                assertTrue(!isset($present[$key]), "Saat {$seed}: Entschuldigung trotz Anwesenheit ({$key})");
            } else {
                assertTrue(isset($present[$key]), "Saat {$seed}: Zeitkorrektur ohne Anwesenheit ({$key})");
            }
        }
    }
});

test('kein Mitglied stellt zweimal denselben Antrag', function () {
    foreach ([20260908, 1, 42, 151] as $seed) {
        $r     = new DemoRandom($seed);
        $m     = buildMembers($r, '2026-09-08');
        $appts = buildAppointments($r, '2026-09-08');
        $recs  = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');
        $exc   = buildExceptions($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), $recs, '2026-09-08');

        $keys = array_map(fn ($e) => $e['member_id'] . '-' . $e['appointment_id'], $exc);
        assertSame(count($keys), count(array_unique($keys)), "Saat {$seed}: doppelter Antrag");
    }
});

// ---- Arbeitszeiten ---------------------------------------------------------
// activity_type_groups entscheidet, wer eine Taetigkeitsart ueberhaupt sieht
// und buchen darf (siehe activity_types.php und memberMayUseActivity() in
// work_sessions.php). Eine Taetigkeit ohne Gruppenbindung waere im Bestand
// vorhanden, aber in der Oberflaeche fuer niemanden erreichbar.

/**
 * Erzeugt einmalig den vollstaendigen Arbeitszeit-Bestand fuer einen Saat, samt
 * der Stammdaten, von denen er abhaengt. Buendelt den wiederkehrenden Aufbau
 * fuer die folgenden Tests.
 */
function demoBuildWorkSessionsBundle(int $seed, string $referenceDate = '2026-09-08', string $referenceTime = '12:00:00'): array
{
    $r              = new DemoRandom($seed);
    $m              = buildMembers($r, $referenceDate);
    $appts          = buildAppointments($r, $referenceDate);
    $typeGroups     = buildAppointmentTypeGroups();
    $activityGroups = buildActivityTypeGroups();
    $ws             = buildWorkSessions(
        $r,
        $m['members'],
        $m['assignments'],
        $m['membership_dates'],
        $appts,
        $typeGroups,
        $activityGroups,
        $referenceDate,
        $referenceTime
    );

    return [
        'members'         => $m['members'],
        'assignments'     => $m['assignments'],
        'membershipDates' => $m['membership_dates'],
        'appointments'    => $appts,
        'typeGroups'      => $typeGroups,
        'activityGroups'  => $activityGroups,
        'sessions'        => $ws['sessions'],
        'log'             => $ws['log'],
    ];
}

test('buildActivityTypeGroups bindet jede Taetigkeit an mindestens eine Gruppe und jede Gruppe an mindestens eine Taetigkeit', function () {
    $links = buildActivityTypeGroups();

    $groupsForActivity = [];
    $activitiesForGroup = [];
    foreach ($links as $l) {
        $groupsForActivity[$l['activity_id']][]  = $l['group_id'];
        $activitiesForGroup[$l['group_id']][]    = $l['activity_id'];
    }

    foreach (buildActivityTypes() as $a) {
        assertTrue(!empty($groupsForActivity[$a['activity_id']]), "Taetigkeit {$a['activity_id']} ohne Gruppe");
    }
    // Register (is_subgroup=1) sind absichtlich aussen vor: Sie gliedern nur
    // Listen und haengen an keiner Taetigkeit -- siehe buildGroups().
    $nonSubgroups = array_filter(buildGroups(), fn ($g) => $g['is_subgroup'] === 0);
    foreach ($nonSubgroups as $g) {
        assertTrue(!empty($activitiesForGroup[$g['group_id']]), "Gruppe {$g['group_id']} ohne Taetigkeit");
    }
});

test('buildWorkSessions liefert 120 Sitzungen', function () {
    $b = demoBuildWorkSessionsBundle(20260908);
    assertSame(120, count($b['sessions']));
});

test('buildWorkSessions verteilt den Status ueber den Zaehler: confirmed >= 100, submitted = 10, rejected = 4', function () {
    $b       = demoBuildWorkSessionsBundle(20260908);
    $counts  = ['confirmed' => 0, 'submitted' => 0, 'rejected' => 0];
    foreach ($b['sessions'] as $s) {
        $counts[$s['status']]++;
    }
    assertTrue($counts['confirmed'] >= 100, 'zu wenige confirmed: ' . $counts['confirmed']);
    assertSame(10, $counts['submitted']);
    assertSame(4, $counts['rejected']);
});

test('genau eine Sitzung hat kein end_time, und sie gehoert Mitglied 1', function () {
    $b       = demoBuildWorkSessionsBundle(20260908);
    $running = array_values(array_filter($b['sessions'], fn ($s) => $s['end_time'] === null));
    assertSame(1, count($running));
    assertSame(1, $running[0]['member_id']);
});

test('die laufende Sitzung nutzt eine Taetigkeit ohne Nachweispflicht', function () {
    // Eine Taetigkeit mit verification start/start_end verlangt beim Beenden
    // einen TOTP-Code. Eine dauerhaft offene Sitzung mit so einer Taetigkeit
    // bekommt weder die Testsuite noch ein Besucher der Demo wieder zu.
    $verificationOf = [];
    foreach (buildActivityTypes() as $a) {
        $verificationOf[$a['activity_id']] = $a['verification'];
    }
    foreach ([20260908, 1, 42, 151] as $seed) {
        $b       = demoBuildWorkSessionsBundle($seed);
        $open    = array_values(array_filter($b['sessions'], fn ($s) => $s['end_time'] === null))[0];
        assertSame('none', $verificationOf[$open['activity_id']], "Saat {$seed}");
    }
});

// Faengt eine "laufende" Sitzung, die in Wahrheit noch nicht begonnen hat: In
// der PWA zeigt das eine negative Laufzeit, und stop() (Ende vor Beginn)
// weist die Sitzung ab, sodass sie sich gar nicht beenden laesst. Ueber
// mehrere Uhrzeiten geprueft, weil der Fehler nur auftrat, wenn der
// Generator vor der gewuerfelten Uhrzeit (bis 18:45) lief.
test('die laufende Sitzung beginnt vor dem Bezugszeitpunkt, ueber mehrere Uhrzeiten', function () {
    foreach (['00:30:00', '08:00:00', '23:59:00'] as $referenceTime) {
        $b       = demoBuildWorkSessionsBundle(20260908, '2026-09-08', $referenceTime);
        $running = array_values(array_filter($b['sessions'], fn ($s) => $s['end_time'] === null))[0];
        $reference = strtotime('2026-09-08 ' . $referenceTime);
        assertTrue(
            strtotime($running['start_time']) < $reference,
            "Uhrzeit {$referenceTime}: start_time {$running['start_time']} liegt nicht vor dem Bezugszeitpunkt"
        );
    }
});

test('die laufende Sitzung stammt aus der Quelle timer', function () {
    $b       = demoBuildWorkSessionsBundle(20260908);
    $running = array_values(array_filter($b['sessions'], fn ($s) => $s['end_time'] === null))[0];
    assertSame('timer', $running['source']);
});

test('der create-Eintrag der laufenden Sitzung stimmt mit ihrem Beginn ueberein', function () {
    $b       = demoBuildWorkSessionsBundle(20260908);
    $running = array_values(array_filter($b['sessions'], fn ($s) => $s['end_time'] === null))[0];
    $create  = array_values(array_filter(
        $b['log'],
        fn ($e) => $e['session_id'] === $running['session_id'] && $e['action'] === 'create'
    ))[0];
    assertSame($running['start_time'], $create['changed_at']);
});

test('hoechstens eine laufende Sitzung je Mitglied', function () {
    // work_sessions.active_member ist eine generierte Spalte mit UNIQUE-Index:
    // if(end_time is null, member_id, NULL). Zwei offene Sitzungen desselben
    // Mitglieds liefen daher beim Schreiben in einen Constraint-Fehler. Der
    // Plan darf sie gar nicht erst erzeugen.
    $open = [];
    foreach (demoBuildWorkSessionsBundle(20260908)['sessions'] as $row) {
        if ($row['end_time'] === null) {
            $open[] = $row['member_id'];
        }
    }
    assertSame(count($open), count(array_unique($open)));
});

test('beendete Sitzungen enden nach ihrem Beginn', function () {
    $b = demoBuildWorkSessionsBundle(20260908);
    foreach ($b['sessions'] as $s) {
        if ($s['end_time'] === null) {
            continue;
        }
        assertTrue(strtotime($s['end_time']) > strtotime($s['start_time']), "Sitzung {$s['session_id']}: end_time nicht nach start_time");
    }
});

test('Sitzungen der Quelle station tragen den Stationsnamen', function () {
    $b = demoBuildWorkSessionsBundle(20260908);
    foreach ($b['sessions'] as $s) {
        if ($s['source'] !== 'station') {
            continue;
        }
        assertSame(DEMO_STATION_NAME, $s['start_location_name']);
        if ($s['end_time'] !== null) {
            assertSame(DEMO_STATION_NAME, $s['end_location_name']);
        } else {
            assertSame(null, $s['end_location_name']);
        }
    }
});

test('buildWorkSessions nutzt alle drei Quellen', function () {
    $b       = demoBuildWorkSessionsBundle(20260908);
    $sources = array_unique(array_map(fn ($s) => $s['source'], $b['sessions']));
    sort($sources);
    assertSame(['manual', 'station', 'timer'], array_values($sources));
});

test('jede Sitzung nutzt eine Taetigkeit, die zu einer Gruppe des Mitglieds passt', function () {
    foreach ([20260908, 1, 42, 151] as $seed) {
        $b = demoBuildWorkSessionsBundle($seed);

        $groupsOf = [];
        foreach ($b['assignments'] as $a) {
            $groupsOf[$a['member_id']][] = $a['group_id'];
        }
        $groupsForActivity = [];
        foreach ($b['activityGroups'] as $l) {
            $groupsForActivity[$l['activity_id']][] = $l['group_id'];
        }

        foreach ($b['sessions'] as $s) {
            $allowed = $groupsForActivity[$s['activity_id']] ?? [];
            $mine    = $groupsOf[$s['member_id']] ?? [];
            assertTrue(
                count(array_intersect($allowed, $mine)) > 0,
                "Saat {$seed}: Sitzung {$s['session_id']}, Mitglied {$s['member_id']} darf Taetigkeit {$s['activity_id']} nicht nutzen"
            );
        }
    }
});

test('jede Sitzung liegt im Mitgliedschaftszeitraum ihres Mitglieds', function () {
    foreach ([20260908, 1, 42, 151] as $seed) {
        $b = demoBuildWorkSessionsBundle($seed);

        $period = [];
        foreach ($b['membershipDates'] as $d) {
            $period[$d['member_id']] = $d;
        }

        foreach ($b['sessions'] as $s) {
            $p    = $period[$s['member_id']];
            $date = substr($s['start_time'], 0, 10);
            assertTrue($date >= $p['start_date'], "Saat {$seed}: Sitzung {$s['session_id']} am {$date} vor Eintritt {$p['start_date']}");
            if ($p['end_date'] !== null) {
                assertTrue($date <= $p['end_date'], "Saat {$seed}: Sitzung {$s['session_id']} am {$date} nach Austritt {$p['end_date']}");
            }
        }
    }
});

test('gesetzte appointment_id gehoert zu einem Termin, zu dem das Mitglied erwartet wurde', function () {
    foreach ([20260908, 1, 42, 151] as $seed) {
        $b = demoBuildWorkSessionsBundle($seed);

        $expected = demoExpectedPairs(
            $b['members'],
            $b['assignments'],
            $b['membershipDates'],
            $b['appointments'],
            $b['typeGroups'],
            '2026-09-08'
        );
        $expectedSet = [];
        foreach ($expected as $pair) {
            $expectedSet[$pair['member_id'] . '-' . $pair['appointment_id']] = true;
        }

        foreach ($b['sessions'] as $s) {
            if ($s['appointment_id'] === null) {
                continue;
            }
            $key = $s['member_id'] . '-' . $s['appointment_id'];
            assertTrue(isset($expectedSet[$key]), "Saat {$seed}: Sitzung {$s['session_id']} haengt an unerwartetem Termin");
        }
    }
});

test('jede Sitzung hat einen create-Eintrag, confirmed zusaetzlich approve, rejected zusaetzlich reject', function () {
    $b = demoBuildWorkSessionsBundle(20260908);

    $actionsBySession = [];
    foreach ($b['log'] as $entry) {
        $actionsBySession[$entry['session_id']][] = $entry['action'];
    }

    foreach ($b['sessions'] as $s) {
        $actions = $actionsBySession[$s['session_id']] ?? [];
        assertTrue(in_array('create', $actions, true), "Sitzung {$s['session_id']} ohne create-Eintrag");

        if ($s['status'] === 'confirmed' && $s['end_time'] !== null) {
            assertTrue(in_array('approve', $actions, true), "Sitzung {$s['session_id']} (confirmed) ohne approve-Eintrag");
        }
        if ($s['status'] === 'rejected') {
            assertTrue(in_array('reject', $actions, true), "Sitzung {$s['session_id']} (rejected) ohne reject-Eintrag");
            $reject = array_values(array_filter($b['log'], fn ($e) => $e['session_id'] === $s['session_id'] && $e['action'] === 'reject'))[0];
            assertSame('Doppelte Erfassung', $reject['changes']);
        }
        if ($s['end_time'] === null) {
            assertSame(['create'], $actions, "laufende Sitzung {$s['session_id']} hat mehr als nur create");
        }
    }
});

test('der Anteil der Sitzungen mit Terminbezug liegt zwischen 20% und 50%', function () {
    $b        = demoBuildWorkSessionsBundle(20260908);
    $withAppt = array_filter($b['sessions'], fn ($s) => $s['appointment_id'] !== null);
    $share    = count($withAppt) / count($b['sessions']);
    assertTrue($share >= 0.20 && $share <= 0.50, "Anteil mit Terminbezug: {$share}");
});

test('buildWorkSessions ist bei gleichem Saat reproduzierbar', function () {
    $a = demoBuildWorkSessionsBundle(20260908);
    $b = demoBuildWorkSessionsBundle(20260908);
    assertSame($a['sessions'], $b['sessions']);
    assertSame($a['log'], $b['log']);
});

// ---- Gesamtplan ----------------------------------------------------------
// buildDemoPlan() fuegt alle Bausteine zu einem Bestand zusammen. Die
// Reihenfolge der Aufrufe darin ist fest (siehe Kommentar ueber der Funktion) —
// hier wird nur das Gesamtergebnis geprueft, nicht die Reihenfolge selbst.

test('buildDemoPlan liefert genau die erwarteten Abschnitte', function () {
    $plan = buildDemoPlan(20260908, '2026-09-08');
    $keys = array_keys($plan);
    sort($keys);
    assertSame([
        'activity_type_groups', 'activity_types', 'appointment_responses', 'appointment_series', 'appointment_type_groups',
        'appointment_types', 'appointments', 'exceptions', 'groups', 'member_group_assignments',
        'members', 'membership_dates', 'poll_appointments', 'poll_groups', 'poll_options', 'poll_vote_choices', 'poll_votes', 'polls',
        'records', 'settings', 'subgroup_parents', 'users', 'work_session_log', 'work_sessions',
    ], $keys);
});

test('buildDemoPlan ist bei gleichem Saat und Stichtag vollstaendig reproduzierbar', function () {
    $a = buildDemoPlan(20260908, '2026-09-08');
    $b = buildDemoPlan(20260908, '2026-09-08');
    assertSame($a, $b);
});

test('buildDemoPlan liefert bei anderem Saat einen anderen Bestand', function () {
    $a = buildDemoPlan(1, '2026-09-08');
    $b = buildDemoPlan(2, '2026-09-08');
    assertTrue($a['records'] !== $b['records'], 'Anwesenheiten sind bei verschiedenen Saaten identisch');
});

test('buildSettings setzt Vereinsname, leeres Logo und aktivierte Arbeitszeit/Station-PIN', function () {
    $settings = buildDemoPlan(20260908, '2026-09-08')['settings'];
    assertSame(DEMO_ORG_NAME, $settings['organization_name']);
    assertSame('', $settings['organization_logo']);
    assertSame('1', $settings['worktime_enabled']);
    assertSame('1', $settings['station_pin_enabled']);
});

// Ohne diesen Schlüssel zeigt eine frisch aufgesetzte Demo ueberall die
// Vorgabe "Untergruppe" statt der fuenf angelegten Register beim Namen zu
// nennen -- subgroup_label gehoert zu den Einstellungen, die der Generator
// aktualisiert (Kategorie 'public' in system_settings).
test('buildSettings setzt subgroup_label auf Register', function () {
    $settings = buildDemoPlan(20260908, '2026-09-08')['settings'];
    assertSame('Register', $settings['subgroup_label']);
});

// Ohne Bundesland zeigte der Kalender der Demo keine Feiertage, obwohl die
// Serien sie auslassen -- und die Demo sperrt die Systemeinstellungen.
test('buildSettings setzt holiday_region auf BW, passend zu den exdates der Serien', function () {
    $settings = buildDemoPlan(20260908, '2026-09-08')['settings'];
    assertSame('BW', $settings['holiday_region']);
    assertTrue(array_key_exists($settings['holiday_region'], HOLIDAY_REGIONS), 'unbekanntes Bundesland');
});

test('buildDemoPlan fuehrt die Serien, auf die die Termine zeigen', function () {
    $plan = buildDemoPlan(20260908, '2026-09-21');
    $ids  = array_column($plan['appointment_series'], 'series_id');
    foreach ($plan['appointments'] as $a) {
        if ($a['series_id'] !== null) {
            assertTrue(in_array($a['series_id'], $ids, true), "series_id {$a['series_id']} unbekannt");
        }
    }
    assertSame(buildAppointmentSeries('2026-09-21')['series'], $plan['appointment_series']);
});

test('buildUsers liefert vier Konten und zwei Geraete', function () {
    $users   = buildDemoPlan(20260908, '2026-09-08')['users'];
    $regular = array_filter($users, fn ($u) => $u['role'] !== 'device');
    $devices = array_filter($users, fn ($u) => $u['role'] === 'device');
    assertSame(4, count($regular));
    assertSame(2, count($devices));
});

test('Testkonto und Demokonto haengen an verschiedenen Mitgliedern', function () {
    // Teilten sie sich ein Mitglied, beendete jeder Testlauf die laufende
    // Sitzung, die das PWA-Bild zeigen soll -- und die Timer-Tests scheiterten
    // an einer Sitzung, die sie nicht erwarten. Genau das war am 2026-09-09 der
    // Fall: 16 rote Tests nach dem ersten Generatorlauf.
    $plan     = buildDemoPlan(20260908, '2026-09-08');
    $verknuepft = array_values(array_filter($plan['users'], fn ($u) => $u['member_id'] !== null));

    assertSame(3, count($verknuepft), 'drei Mitgliedskonten erwartet (manager, user, user2)');
    $mitglieder = array_column($verknuepft, 'member_id');
    assertSame(count($mitglieder), count(array_unique($mitglieder)), 'zwei Konten haengen am selben Mitglied');

    // Die Konten der Testsuite (tests/config.php, Rollen "user" und "manager")
    // sind user2@ und manager@ und duerfen kein Mitglied mit laufender Sitzung
    // tragen.
    $testkonten = array_values(array_filter(
        $plan['users'],
        fn ($u) => in_array($u['email'], ['user2@musterhausen.example', 'manager@musterhausen.example'], true)
    ));
    assertSame(2, count($testkonten));
    foreach ($plan['work_sessions'] as $s) {
        if ($s['end_time'] === null) {
            foreach ($testkonten as $test) {
                assertTrue(
                    $s['member_id'] !== $test['member_id'],
                    "die laufende Sitzung gehoert dem Testkonto {$test['email']}"
                );
            }
        }
    }
});

test('Manager haengt an einem aktiven Mitglied der Vorstandschaft', function () {
    // Die Check-in-App zeigt einem Konto ohne Mitglied keine eigenen Termine,
    // und self_approval_api sowie responses_staffing_api verlangen das
    // verknuepfte Mitglied -- ohne es waren beide nach jedem Generatorlauf rot.
    $plan    = buildDemoPlan(20260908, '2026-09-08');
    $manager = array_values(array_filter($plan['users'], fn ($u) => $u['role'] === 'manager'))[0];
    assertSame(DEMO_MANAGER_MEMBER_ID, $manager['member_id']);

    $member = array_values(array_filter($plan['members'], fn ($m) => $m['member_id'] === $manager['member_id']))[0];
    assertSame(1, $member['active'], 'Mitglied des Managers ist inaktiv');

    $gruppen = array_column(array_filter($plan['member_group_assignments'], fn ($a) => $a['member_id'] === $manager['member_id']), 'group_id');
    assertTrue(in_array(3, $gruppen, true), 'Mitglied des Managers ist nicht in der Vorstandschaft');
    assertTrue(in_array(1, $gruppen, true), 'Mitglied des Managers ist nicht bei den Aktiven');
});

test('Der Manager entscheidet nichts ueber sein eigenes Mitglied (OI-87)', function () {
    // Sonst stuende jeder dieser Eintraege in der Oberflaeche als
    // Selbstgenehmigung markiert. Der Bestand haengt am Stichtag, der Cron
    // nimmt jeden Tag einen anderen -- deshalb mehrere Stichtage. Am ersten
    // (2026-10-06) hat das Mitglied entschiedene Antraege und Arbeitszeiten;
    // die Zaehler unten halten fest, dass die Pruefung nicht ins Leere geht.
    $own = DEMO_MANAGER_MEMBER_ID;
    foreach (['2026-10-06', '2026-09-08', '2026-12-15', '2027-03-01'] as $i => $stichtag) {
        $plan = buildDemoPlan(20260908, $stichtag);

        $ownExceptions = array_filter($plan['exceptions'], fn ($e) => $e['member_id'] === $own && $e['approved_by'] !== null);
        foreach ($ownExceptions as $e) {
            assertSame('admin', $e['approved_by'], 'Antrag des Manager-Mitglieds vom Manager entschieden');
        }
        foreach ($plan['exceptions'] as $e) {
            if ($e['member_id'] !== $own && $e['approved_by'] !== null) {
                assertSame('manager', $e['approved_by'], 'fremder Antrag nicht vom Manager entschieden');
            }
        }

        $ownSessions = [];
        foreach ($plan['work_sessions'] as $s) {
            if ($s['member_id'] === $own) {
                $ownSessions[$s['session_id']] = true;
                if ($s['approved_by'] !== null) {
                    assertSame('admin', $s['approved_by'], 'Arbeitszeit des Manager-Mitglieds vom Manager entschieden');
                }
            }
        }
        $ownDecisions = 0;
        foreach ($plan['work_session_log'] as $l) {
            if (isset($ownSessions[$l['session_id']]) && in_array($l['action'], ['approve', 'reject'], true)) {
                assertSame('admin', $l['changed_by'], 'Auditspur nennt den Manager als Entscheider');
                $ownDecisions++;
            }
        }

        if ($i === 0) {
            assertTrue(count($ownExceptions) > 0, 'Mitglied des Managers hat keinen entschiedenen Antrag -- Pruefung leer');
            assertTrue($ownDecisions > 0, 'Mitglied des Managers hat keine entschiedene Arbeitszeit -- Pruefung leer');
        }
    }
});

test('buildUsers legt genau einen Kiosk mit dem Stationsnamen an', function () {
    $users  = buildDemoPlan(20260908, '2026-09-08')['users'];
    $kiosks = array_values(array_filter($users, fn ($u) => $u['device_type'] === 'kiosk'));
    assertSame(1, count($kiosks));
    assertSame(DEMO_STATION_NAME, $kiosks[0]['device_name']);
});

test('das Demokonto haengt an Mitglied 1, das Testkonto an einem anderen', function () {
    // user@ ist das Konto, mit dem die PWA fotografiert wird — es muss an dem
    // Mitglied haengen, das die laufende Sitzung traegt. user2@ gehoert der
    // Testsuite und darf das nicht.
    $users = buildDemoPlan(20260908, '2026-09-08')['users'];
    $mit   = [];
    foreach ($users as $u) {
        if ($u['role'] === 'user') {
            $mit[$u['email']] = $u['member_id'];
        }
    }
    assertSame(2, count($mit));
    assertSame(1, $mit['user@musterhausen.example']);
    assertSame(2, $mit['user2@musterhausen.example']);
});

test('alle Zeilen von users tragen dieselben Schluessel in derselben Reihenfolge', function () {
    // Die Schreibschicht leitet die Spaltenliste aus der ersten Zeile ab — eine
    // abweichende Zeile wuerde dort stillschweigend falsche Spalten erzeugen.
    $users        = buildDemoPlan(20260908, '2026-09-08')['users'];
    $expectedKeys = array_keys($users[0]);
    foreach ($users as $u) {
        assertSame($expectedKeys, array_keys($u), 'Schluessel weichen ab');
    }
});

test('Fremdschluessel im Gesamtplan zeigen ueberall auf vorhandene Zeilen', function () {
    foreach ([20260908, 1, 42] as $seed) {
        $plan = buildDemoPlan($seed, '2026-09-08');

        $memberIds      = array_column($plan['members'], 'member_id');
        $appointmentIds = array_column($plan['appointments'], 'appointment_id');
        $activityIds    = array_column($plan['activity_types'], 'activity_id');
        $groupIds       = array_column($plan['groups'], 'group_id');
        $sessionIds     = array_column($plan['work_sessions'], 'session_id');

        foreach (['records', 'exceptions', 'work_sessions', 'member_group_assignments', 'appointment_responses'] as $section) {
            foreach ($plan[$section] as $row) {
                assertTrue(in_array($row['member_id'], $memberIds, true), "Saat {$seed}, {$section}: member_id {$row['member_id']} unbekannt");
            }
        }
        foreach (['records', 'exceptions', 'appointment_responses'] as $section) {
            foreach ($plan[$section] as $row) {
                assertTrue(in_array($row['appointment_id'], $appointmentIds, true), "Saat {$seed}, {$section}: appointment_id {$row['appointment_id']} unbekannt");
            }
        }
        foreach ($plan['work_sessions'] as $row) {
            if ($row['appointment_id'] !== null) {
                assertTrue(in_array($row['appointment_id'], $appointmentIds, true), "Saat {$seed}: work_sessions.appointment_id {$row['appointment_id']} unbekannt");
            }
            assertTrue(in_array($row['activity_id'], $activityIds, true), "Saat {$seed}: work_sessions.activity_id {$row['activity_id']} unbekannt");
        }
        foreach (['member_group_assignments', 'appointment_type_groups', 'activity_type_groups'] as $section) {
            foreach ($plan[$section] as $row) {
                assertTrue(in_array($row['group_id'], $groupIds, true), "Saat {$seed}, {$section}: group_id {$row['group_id']} unbekannt");
            }
        }
        foreach ($plan['work_session_log'] as $row) {
            assertTrue(in_array($row['session_id'], $sessionIds, true), "Saat {$seed}: work_session_log.session_id {$row['session_id']} unbekannt");
        }
    }
});

// ---- Terminrueckmeldungen (FI-1) ---------------------------------------------

test('buildAppointmentTypes: nur der Auftritt fragt Rueckmeldungen ab', function () {
    foreach (buildAppointmentTypes() as $type) {
        assertSame($type['type_id'] === 3 ? 1 : 0, $type['responses_enabled'], "Terminart {$type['type_id']}");
        assertSame(0, $type['responses_require_excuse'], 'Demo-Antraege entstehen getrennt in buildExceptions()');
    }
});

test('buildFutureConcert legt einen Auftritt an einem Samstag mindestens zehn Tage nach dem Stichtag an', function () {
    $appts   = buildAppointments(new DemoRandom(20260908), '2026-09-08');
    $concert = buildFutureConcert($appts, '2026-09-08');

    assertSame(3, $concert['type_id']);
    assertSame('6', date('N', strtotime($concert['date'])), 'kein Samstag');
    assertTrue($concert['date'] >= '2026-09-18', 'weniger als zehn Tage Vorlauf');
    assertSame(max(array_column($appts, 'appointment_id')) + 1, $concert['appointment_id']);
});

test('buildDemoPlan: der Gesamtplan enthaelt genau einen kommenden Auftritt ausserhalb der Abstimmungen', function () {
    $plan    = buildDemoPlan(20260908, '2026-09-08');
    $viaPoll = array_column($plan['poll_appointments'], 'appointment_id');
    $future  = array_filter($plan['appointments'], fn ($a) => $a['type_id'] === 3 && $a['date'] > '2026-09-08'
        && !in_array($a['appointment_id'], $viaPoll, true));
    assertSame(1, count($future));
});

test('buildDemoPlan: die bestehenden Abschnitte bleiben durch die Rueckmeldungen unveraendert', function () {
    // Die neuen Bausteine ziehen erst nach allen anderen aus dem Zufall. Aendert
    // sich hier etwas, verschiebt sich der ganze Demo-Bestand. Lauf um
    // 23:59:59, nach dem letzten Termin des Tages: Mittags verwirft
    // demoDropFuture() die Anwesenheiten der Abendprobe.
    $plan = buildDemoPlan(20260908, '2026-09-08', '23:59:59');
    $r    = new DemoRandom(20260908);
    $m    = buildMembers($r, '2026-09-08');
    $appts = buildAppointments($r, '2026-09-08');
    $recs  = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');

    assertSame($recs, $plan['records']);
});

test('buildAppointmentResponses: nur Auftritte, gueltige Status, jedes Paar hoechstens einmal', function () {
    foreach ([20260908, 1, 42] as $seed) {
        $plan  = buildDemoPlan($seed, '2026-09-08');
        $types = array_column($plan['appointments'], 'type_id', 'appointment_id');
        $seen  = [];

        assertTrue(count($plan['appointment_responses']) > 0, "Saat {$seed}: keine Rueckmeldungen");

        foreach ($plan['appointment_responses'] as $row) {
            assertSame(3, $types[$row['appointment_id']], "Saat {$seed}: Rueckmeldung zu einer Probe");
            assertTrue(in_array($row['status'], ['yes', 'no', 'maybe'], true), "Saat {$seed}: Status {$row['status']}");
            assertSame(null, $row['exception_id']);

            $key = $row['member_id'] . '-' . $row['appointment_id'];
            assertTrue(!isset($seen[$key]), "Saat {$seed}: Paar {$key} doppelt");
            $seen[$key] = true;
        }
    }
});

test('buildAppointmentResponses: Zeitpunkt nie nach Beginn und nie nach dem Lauf', function () {
    foreach ([20260908, 1, 42] as $seed) {
        $plan    = buildDemoPlan($seed, '2026-09-08', '12:00:00');
        $startOf = [];
        foreach ($plan['appointments'] as $a) {
            $startOf[$a['appointment_id']] = "{$a['date']} {$a['start_time']}";
        }

        foreach ($plan['appointment_responses'] as $row) {
            assertTrue($row['status_changed_at'] <= $startOf[$row['appointment_id']],
                "Saat {$seed}: Antwort nach Beginn");
            assertTrue($row['status_changed_at'] <= '2026-09-08 12:00:00', "Saat {$seed}: Antwort in der Zukunft");
            assertSame($row['status_changed_at'], $row['updated_at']);
        }
    }
});

test('buildAppointmentResponses: nur ein kleiner Teil antwortet kurzfristig, innerhalb der Frist von 168 Stunden', function () {
    // Vorher zog der Grossteil aus 24..336 Stunden vor Beginn -- bei einer
    // Frist von 168 Stunden waren so fast die Haelfte aller Antworten
    // "kurzfristig" (nach Fristablauf). Jetzt liegt der Regelfall vor der
    // Frist, nur jede zehnte Antwort danach.
    foreach ([20260908, 1, 42] as $seed) {
        $plan    = buildDemoPlan($seed, '2026-09-08');
        $startOf = [];
        foreach ($plan['appointments'] as $a) {
            $startOf[$a['appointment_id']] = new DateTimeImmutable("{$a['date']} {$a['start_time']}");
        }

        $total       = count($plan['appointment_responses']);
        $kurzfristig = 0;
        foreach ($plan['appointment_responses'] as $row) {
            $threshold = $startOf[$row['appointment_id']]->modify('-168 hours');
            if (new DateTimeImmutable($row['status_changed_at']) > $threshold) {
                $kurzfristig++;
            }
        }

        assertTrue($kurzfristig > 0, "Saat {$seed}: keine kurzfristige Antwort");
        $share = $kurzfristig / $total;
        assertTrue($share <= 0.20, "Saat {$seed}: Anteil kurzfristig {$share} (" . $kurzfristig . '/' . $total . ')');
    }
});

test('buildAppointmentResponses: der kommende Auftritt hat Zusagen und offene Antworten', function () {
    $plan    = buildDemoPlan(20260908, '2026-09-08');
    $concert = array_values(array_filter($plan['appointments'], fn ($a) => $a['type_id'] === 3 && $a['date'] > '2026-09-08'))[0];
    $rows    = array_filter($plan['appointment_responses'], fn ($r) => $r['appointment_id'] === $concert['appointment_id']);
    $status  = array_count_values(array_column($rows, 'status'));

    assertTrue(($status['yes'] ?? 0) > 0, 'keine Zusage zum Konzert');

    $expected = demoExpectedPairs($plan['members'], $plan['member_group_assignments'], $plan['membership_dates'],
        [$concert], $plan['appointment_type_groups'], '9999-12-31');
    assertTrue(count($rows) < count($expected), 'Alle haben geantwortet -- die Demo zeigt dann keine offenen');
});

// OI-118: Register gehoeren zu Gruppen (subgroup_parents). Ohne Zuordnung gaebe es
// in der Demo keine Registerstatistik und keine Besetzung.
test('jedes Register hat mindestens eine Gruppe im Plan, und zwar eine gewoehnliche', function () {
    $plan      = buildDemoPlan(20260908, '2026-09-08');
    $ordinary  = array_map(fn ($g) => $g['group_id'], array_filter($plan['groups'], fn ($g) => $g['is_subgroup'] === 0));
    $parentsOf = [];
    foreach ($plan['subgroup_parents'] as $row) {
        assertSame(['subgroup_id', 'group_id'], array_keys($row));
        assertTrue(in_array($row['group_id'], $ordinary, true), "Gruppe {$row['group_id']} ist kein gewoehnliche Gruppe");
        $parentsOf[$row['subgroup_id']][] = $row['group_id'];
    }
    foreach ($plan['groups'] as $g) {
        if ($g['is_subgroup'] === 1) {
            assertTrue(!empty($parentsOf[$g['group_id']]), "Register {$g['group_name']} ohne Gruppe");
        } else {
            assertTrue(!isset($parentsOf[$g['group_id']]), "Gewoehnliche Gruppe {$g['group_name']} als Register zugeordnet");
        }
    }
    assertSame(count($plan['subgroup_parents']), count(array_unique(array_map(fn ($r) => $r['subgroup_id'] . '-' . $r['group_id'], $plan['subgroup_parents']))));
});

test('jedes Registermitglied steht in mindestens einer Gruppe seines Registers (Mitgliedschaftsregel)', function () {
    $plan      = buildDemoPlan(20260908, '2026-09-08');
    $parentsOf = [];
    foreach ($plan['subgroup_parents'] as $row) {
        $parentsOf[$row['subgroup_id']][] = $row['group_id'];
    }
    $groupsOf = [];
    foreach ($plan['member_group_assignments'] as $a) {
        $groupsOf[$a['member_id']][] = $a['group_id'];
    }
    $checked = 0;
    foreach ($plan['member_group_assignments'] as $a) {
        if (!isset($parentsOf[$a['group_id']])) {
            continue;
        }
        $checked++;
        $hit = array_intersect($groupsOf[$a['member_id']], $parentsOf[$a['group_id']]);
        assertTrue($hit !== [], "Mitglied {$a['member_id']} im Register {$a['group_id']}, aber in keiner seiner Gruppen");
    }
    assertTrue($checked > 0, 'Kein Registermitglied geprueft');
});

/**
 * Alle Zeitstempel eines Plans, die nach $now liegen, als lesbare Liste.
 */
function demoFutureStamps(array $plan, string $now): array
{
    $fields = [
        'records'               => ['arrival_time'],
        'exceptions'            => ['created_at', 'approved_at', 'requested_arrival_time'],
        'work_sessions'         => ['start_time', 'end_time', 'approved_at'],
        'work_session_log'      => ['changed_at'],
        'appointment_responses' => ['status_changed_at', 'updated_at'],
        'polls'                 => ['created_at', 'closed_at'],
        'poll_votes'            => ['updated_at'],
    ];
    $found = [];
    foreach ($fields as $table => $columns) {
        foreach ($plan[$table] as $row) {
            foreach ($columns as $col) {
                if (($row[$col] ?? null) !== null && $row[$col] > $now) {
                    $found[] = "{$table}.{$col} = {$row[$col]}";
                }
            }
        }
    }
    return $found;
}

test('Kein Zeitstempel im Plan liegt nach dem Zeitpunkt des Laufs', function () {
    // demoExpectedPairs() entscheidet nach dem Datum: Ohne demoDropFuture()
    // bekam die Registerprobe am 2026-10-06 um 19:30 schon mittags 28
    // Anwesenheiten mit Ankunft am Abend, und Genehmigungen trugen Daten
    // einige Tage nach dem Lauf.
    $laeufe = [
        ['2026-10-06', '12:00:00'], ['2026-10-06', '19:29:00'], ['2026-10-09', '08:00:00'],
        ['2026-10-13', '12:00:00'], ['2026-11-03', '12:00:00'], ['2026-12-04', '23:00:00'],
        ['2027-01-15', '12:00:00'],
    ];
    foreach ($laeufe as [$tag, $zeit]) {
        $found = demoFutureStamps(buildDemoPlan(20260908, $tag, $zeit), "{$tag} {$zeit}");
        assertSame([], array_slice($found, 0, 5), "Lauf {$tag} {$zeit}: " . count($found) . ' Zeitstempel nach dem Lauf');
    }
});

test('Ein Termin bekommt seine Anwesenheiten, sobald er begonnen hat', function () {
    // Gegenprobe zu oben: demoDropFuture() darf nicht mehr verwerfen als
    // noetig. Termin 98 ist die Registerprobe am 2026-10-06 um 19:30.
    $count = function (string $zeit): int {
        $plan = buildDemoPlan(20260908, '2026-10-06', $zeit);
        $appt = array_values(array_filter($plan['appointments'], fn ($a) => $a['date'] === '2026-10-06'));
        assertSame(1, count($appt), 'Vorbedingung: genau ein Termin am 2026-10-06');
        assertSame('19:30:00', $appt[0]['start_time']);
        return count(array_filter($plan['records'], fn ($r) => $r['appointment_id'] === $appt[0]['appointment_id']));
    };
    assertSame(0, $count('12:00:00'), 'Anwesenheiten vor Beginn');
    assertTrue($count('23:00:00') > 10, 'nach Beginn fehlen die Anwesenheiten');
});

test('Die Uhrzeit des Laufs verschiebt keine Ziehung', function () {
    // Mittags fehlt gegenueber dem Abend nur, was erst danach liegt: Jede
    // Anwesenheit von mittags steht abends unveraendert da, Mitglieder,
    // Termine und Antraege sind dieselben. Haengte die Ziehung an der Stunde,
    // saehe die stuendlich zurueckgesetzte Demo nach jedem Reset anders aus.
    $mittag = buildDemoPlan(20260908, '2026-10-06', '12:00:00');
    $abend  = buildDemoPlan(20260908, '2026-10-06', '23:00:00');

    assertSame($mittag['members'], $abend['members']);
    assertSame($mittag['appointments'], $abend['appointments']);

    $key       = fn ($r) => $r['member_id'] . '-' . $r['appointment_id'] . '-' . $r['arrival_time'];
    $abendKeys = array_flip(array_map($key, $abend['records']));
    foreach ($mittag['records'] as $r) {
        assertTrue(isset($abendKeys[$key($r)]), 'Anwesenheit von mittags fehlt abends: ' . $key($r));
    }
    assertTrue(count($abend['records']) > count($mittag['records']), 'abends keine zusaetzlichen Anwesenheiten');

    $exKey = fn ($e) => $e['member_id'] . '-' . $e['appointment_id'] . '-' . $e['exception_type'] . '-' . $e['created_at'];
    $abendEx = array_map($exKey, $abend['exceptions']);
    foreach (array_map($exKey, $mittag['exceptions']) as $k) {
        assertTrue(in_array($k, $abendEx, true), "Antrag von mittags fehlt abends: {$k}");
    }
});

// ---- Terminabstimmung (FI-26) ----------------------------------------------

test('buildSettings schaltet die Terminabstimmung ein', function () {
    assertSame('1', buildSettings()['polls_enabled']);
});

test('buildPolls: zwei laufende und eine abgeschlossene Abstimmung, Zeiten nach dem Stichtag', function () {
    foreach ([['2026-09-08', '12:00:00'], ['2026-12-02', '12:00:00'], ['2027-02-27', '23:00:00']] as [$day, $time]) {
        $plan  = buildDemoPlan(20260908, $day, $time);
        $polls = $plan['polls'];
        $now   = "{$day} {$time}";
        assertSame(3, count($polls), "{$day}: Anzahl");
        assertSame(['open', 'open', 'closed'], array_column($polls, 'status'), "{$day}: Status");
        assertSame(['joint', 'per_group', 'joint'], array_column($polls, 'mode'), "{$day}: Modus");

        $tokens = array_column($polls, 'token');
        assertSame(3, count(array_unique($tokens)), 'Token eindeutig');
        foreach ($tokens as $token) {
            assertTrue(preg_match('/^[0-9a-f]{32}$/D', $token) === 1, "Token: {$token}");
        }
        foreach ($polls as $poll) {
            assertTrue($poll['created_at'] <= $now, "{$day}: Anlage in der Zukunft");
            assertTrue($poll['closed_at'] === null || ($poll['closed_at'] <= $now && $poll['closed_at'] > $poll['created_at']), 'Abschluss');
        }
        // Laufende Abstimmungen laufen noch: Ablauf (UTC) liegt nach dem Lauf.
        foreach (array_slice($polls, 0, 2) as $poll) {
            assertTrue($poll['expires_at'] > $now, "{$day}: laufende Abstimmung ist abgelaufen");
            assertSame(null, $poll['closed_at']);
        }
    }
});

test('buildPolls: Vorschlaege, Gruppen und Stimmen sind in sich stimmig', function () {
    foreach ([20260908, 1, 42] as $seed) {
        $plan = buildDemoPlan($seed, '2026-12-02', '12:00:00');
        $pollIds    = array_column($plan['polls'], 'poll_id');
        $mode       = array_column($plan['polls'], 'mode', 'poll_id');
        $optionPoll = array_column($plan['poll_options'], 'poll_id', 'option_id');
        $subgroup   = array_column($plan['groups'], 'is_subgroup', 'group_id');

        foreach ($plan['poll_options'] as $o) {
            assertTrue(in_array($o['poll_id'], $pollIds, true), 'Vorschlag ohne Abstimmung');
            assertTrue($o['option_date'] > '2026-12-02', 'Vorschlag liegt nicht in der Zukunft');
        }
        foreach ($pollIds as $id) {
            assertTrue(count(array_filter($plan['poll_options'], fn ($o) => $o['poll_id'] === $id)) >= 3, "Abstimmung {$id}: zu wenige Vorschlaege");
        }

        // Die Abstimmung je Gruppe geht ueber Register, die gemeinsamen ueber gewoehnliche Gruppen.
        foreach ($plan['poll_groups'] as $g) {
            $isSub = (int) $subgroup[$g['group_id']] === 1;
            assertSame($mode[$g['poll_id']] === 'per_group', $isSub, "Gruppe {$g['group_id']} in Abstimmung {$g['poll_id']}");
        }

        $assigned = [];
        foreach ($plan['member_group_assignments'] as $a) {
            $assigned[$a['member_id'] . '-' . $a['group_id']] = true;
        }
        $pollGroups = [];
        foreach ($plan['poll_groups'] as $g) {
            $pollGroups[$g['poll_id']][$g['group_id']] = $g['group_name'];
        }
        $seen = [];
        foreach ($plan['poll_votes'] as $v) {
            $key = "{$v['poll_id']}-{$v['member_id']}-{$v['scope_group_id']}";
            assertTrue(!isset($seen[$key]), "Stimme doppelt: {$key}");
            $seen[$key] = true;
            assertTrue(isset($pollGroups[$v['poll_id']][$v['group_id']]), 'Stimme aus einer Gruppe ausserhalb der Abstimmung');
            assertTrue(isset($assigned[$v['member_id'] . '-' . $v['group_id']]), 'Mitglied steht nicht in der Gruppe, fuer die es stimmt');
            assertSame($mode[$v['poll_id']] === 'per_group' ? $v['group_id'] : 0, $v['scope_group_id'], 'scope_group_id');
        }
        $voteIds    = array_column($plan['poll_votes'], 'poll_id', 'vote_id');
        $choiceSeen = [];
        foreach ($plan['poll_vote_choices'] as $c) {
            assertTrue(isset($voteIds[$c['vote_id']]), 'Wahl ohne Stimme');
            assertSame($voteIds[$c['vote_id']], $optionPoll[$c['option_id']] ?? null, 'Wahl verweist auf einen Vorschlag einer anderen Abstimmung');
            assertTrue(!isset($choiceSeen[$c['vote_id'] . '-' . $c['option_id']]), 'Wahl doppelt');
            $choiceSeen[$c['vote_id'] . '-' . $c['option_id']] = true;
        }
        foreach ($pollIds as $id) {
            assertTrue(count(array_filter($plan['poll_votes'], fn ($v) => $v['poll_id'] === $id)) >= 5, "Abstimmung {$id}: zu wenige Stimmen");
        }
        // Je Register stimmt mindestens ein Mitglied: Die Abstimmung zeigt ihre Gliederung.
        $perGroupVotes = array_filter($plan['poll_votes'], fn ($v) => $mode[$v['poll_id']] === 'per_group');
        assertTrue(count(array_unique(array_column($perGroupVotes, 'group_id'))) >= 3, 'Register ohne Stimmen');
    }
});

test('buildPolls: die abgeschlossene Abstimmung hat ihren Termin uebernommen, samt Zusagen', function () {
    foreach ([20260908, 1, 42] as $seed) {
        $plan   = buildDemoPlan($seed, '2026-12-02', '12:00:00');
        $closed = array_values(array_filter($plan['polls'], fn ($p) => $p['status'] === 'closed'));
        assertSame(1, count($closed));
        assertSame(1, count($plan['poll_appointments']));
        $link = $plan['poll_appointments'][0];
        assertSame($closed[0]['poll_id'], $link['poll_id']);
        assertSame(null, $link['group_id'], 'gemeinsame Abstimmung: keine Gruppe');

        $appt = array_values(array_filter($plan['appointments'], fn ($a) => $a['appointment_id'] === $link['appointment_id']));
        assertSame(1, count($appt), 'Termin fehlt im Plan');
        $option = array_values(array_filter($plan['poll_options'], fn ($o) => $o['option_id'] === $link['option_id']));
        assertSame($closed[0]['poll_id'], $option[0]['poll_id'], 'Vorschlag gehoert zu einer anderen Abstimmung');
        assertSame($option[0]['option_date'], $appt[0]['date']);
        assertSame($closed[0]['type_id'], $appt[0]['type_id']);
        assertTrue($appt[0]['date'] > '2026-12-02', 'Termin liegt nicht in der Zukunft');

        // Kein Gewinner mit weniger Stimmen als ein anderer Vorschlag.
        $count = array_fill_keys(array_column(array_filter($plan['poll_options'], fn ($o) => $o['poll_id'] === $closed[0]['poll_id']), 'option_id'), 0);
        foreach ($plan['poll_vote_choices'] as $c) {
            if (isset($count[$c['option_id']])) {
                $count[$c['option_id']]++;
            }
        }
        assertSame(max($count), $count[$link['option_id']], 'uebernommen wurde nicht der Vorschlag mit den meisten Stimmen');

        // Zusagen: nur Waehlende des Gewinners, mit Abschlusszeitpunkt, ohne doppelte Paare.
        $yes = array_filter($plan['appointment_responses'], fn ($r) => $r['appointment_id'] === $appt[0]['appointment_id']);
        assertTrue(count($yes) >= 3, 'zu wenige Zusagen');
        $voteOf = array_column($plan['poll_votes'], 'member_id', 'vote_id');
        $voters = [];
        foreach ($plan['poll_vote_choices'] as $c) {
            if ($c['option_id'] === $link['option_id']) {
                $voters[$voteOf[$c['vote_id']]] = true;
            }
        }
        $ids = [];
        foreach ($yes as $r) {
            assertSame('yes', $r['status']);
            assertTrue(isset($voters[$r['member_id']]), 'Zusage ohne Stimme');
            assertSame($closed[0]['closed_at'], $r['updated_at']);
            $ids[] = $r['member_id'];
        }
        assertSame(count($ids), count(array_unique($ids)), 'Zusage doppelt');
        $respIds = array_column($plan['appointment_responses'], 'response_id');
        assertSame(count($respIds), count(array_unique($respIds)), 'response_id doppelt');
    }
});

test('buildPolls: Abstimmungen aendern keine Ziehung der uebrigen Abschnitte', function () {
    // Gewuerfelt wird zuletzt: Mitglieder und Anwesenheiten bleiben wie ohne Abstimmungen.
    $plan  = buildDemoPlan(20260908, '2026-09-08', '23:59:59');
    $r     = new DemoRandom(20260908);
    $m     = buildMembers($r, '2026-09-08');
    $appts = buildAppointments($r, '2026-09-08');
    $recs  = buildRecords($r, $m['members'], $m['assignments'], $m['membership_dates'], $appts, buildAppointmentTypeGroups(), '2026-09-08');
    assertSame($m['members'], $plan['members']);
    assertSame($recs, $plan['records']);
});

test('buildPolls: gleicher Saat und Stichtag ergeben dieselben Abstimmungen samt Token', function () {
    $a = buildDemoPlan(20260908, '2026-12-02', '12:00:00');
    $b = buildDemoPlan(20260908, '2026-12-02', '12:00:00');
    foreach (['polls', 'poll_options', 'poll_groups', 'poll_votes', 'poll_vote_choices', 'poll_appointments'] as $k) {
        assertSame($a[$k], $b[$k], $k);
    }
});
