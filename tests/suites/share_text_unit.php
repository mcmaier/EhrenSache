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
 * Teilen in Messenger (FI-28): Texte ohne Datenbank.
 * Spec docs/superpowers/specs/2026-12-03-fi-28-teilen-in-messenger-design.md, 4.
 */
require_once __DIR__ . '/../../private/helpers/share_text.php';

function shtPayload(array $aptOver = []): array
{
    return [
        'appointment' => array_merge([
            'appointment_id' => 123,
            'title'          => 'Probe',
            'date'           => '2026-12-10',
            'start_time'     => '19:30:00',
            'location'       => 'Probenlokal',
        ], $aptOver),
        'summary' => ['yes' => 23, 'maybe' => 2, 'no' => 4, 'open' => 12],
    ];
}

function shtStaffing(): array
{
    return [
        ['group_id' => 1, 'name' => 'Trompete', 'expected' => 5, 'yes' => 3, 'maybe' => 0, 'no' => 1, 'open' => 1, 'shared' => 0],
        ['group_id' => 2, 'name' => 'Tenorhorn', 'expected' => 3, 'yes' => 1, 'maybe' => 1, 'no' => 0, 'open' => 1, 'shared' => 0],
        ['group_id' => null, 'name' => null, 'expected' => 4, 'yes' => 2, 'maybe' => 0, 'no' => 0, 'open' => 2, 'shared' => 0],
    ];
}

function shtFirstLine(string $text): string
{
    return explode("\n", $text)[0];
}

test('shareAppointment: voller Text mit Besetzung, ohne Zeile "Ohne Register"', function () {
    $r = shareAppointment(shtPayload(), shtStaffing(), 'https://verein.example/');
    assertSame('https://verein.example/checkin/#rueckmeldung=123', $r['url']);
    assertSame("Probe · Do, 10.12., 19:30 Uhr · Probenlokal\n"
        . "Zusagen 23 · Unsicher 2 · Absagen 4 · Offen 12\n\n"
        . "Besetzung:\nTrompete 3 von 5\nTenorhorn 1 von 3\n\n"
        . "Bitte zurückmelden: https://verein.example/checkin/#rueckmeldung=123", $r['text']);
});

test('shareAppointment: ohne Ort keine dritte Angabe', function () {
    foreach ([null, '', '   '] as $loc) {
        $r = shareAppointment(shtPayload(['location' => $loc]), [], 'https://verein.example');
        assertSame('Probe · Do, 10.12., 19:30 Uhr', shtFirstLine($r['text']), var_export($loc, true));
    }
});

test('shareAppointment: ohne Register kein Besetzungsblock', function () {
    $nurOhne = [shtStaffing()[2]];
    foreach ([[], $nurOhne] as $staffing) {
        $r = shareAppointment(shtPayload(), $staffing, 'https://verein.example');
        assertTrue(!str_contains($r['text'], 'Besetzung'), 'Kein Block ohne Register');
        assertSame("Probe · Do, 10.12., 19:30 Uhr · Probenlokal\n"
            . "Zusagen 23 · Unsicher 2 · Absagen 4 · Offen 12\n\n"
            . "Bitte zurückmelden: https://verein.example/checkin/#rueckmeldung=123", $r['text']);
    }
});

test('shareAppointment: Titel und Ort einzeilig', function () {
    $r = shareAppointment(shtPayload(['title' => "  Probe\nmit Chor ", 'location' => "Saal\r\n2"]), [], 'https://verein.example');
    assertSame('Probe mit Chor · Do, 10.12., 19:30 Uhr · Saal 2', shtFirstLine($r['text']));
});

test('sharePoll: Frist mit Uhrzeit woertlich', function () {
    $token = str_repeat('a', 32);
    $r = sharePoll(['title' => 'Zusatzprobe', 'token' => $token, 'deadline' => '2026-12-11 18:00'], 'https://verein.example/');
    assertSame("https://verein.example/abstimmung.html#{$token}", $r['url']);
    assertSame("Abstimmung: Zusatzprobe\nBitte bis Fr, 11.12., 18:00 Uhr abstimmen:\n"
        . "https://verein.example/abstimmung.html#{$token}", $r['text']);
});

test('sharePoll: Frist 00:00 als einschliesslich Vortag', function () {
    $r = sharePoll(['title' => 'X', 'token' => 'b', 'deadline' => '2026-12-15 00:00'], 'https://verein.example');
    assertSame('Bitte bis einschließlich Mo, 14.12. abstimmen:', explode("\n", $r['text'])[1]);
});

test('sharePoll: 00:00 ueber Jahres- und Monatswechsel', function () {
    $r = sharePoll(['title' => 'X', 'token' => 'b', 'deadline' => '2027-01-01 00:00'], 'https://verein.example');
    assertSame('Bitte bis einschließlich Do, 31.12. abstimmen:', explode("\n", $r['text'])[1]);
    $r = sharePoll(['title' => 'X', 'token' => 'b', 'deadline' => '2026-03-01 00:00'], 'https://verein.example');
    assertSame('Bitte bis einschließlich Sa, 28.02. abstimmen:', explode("\n", $r['text'])[1]);
});

test('sharePoll: Titel einzeilig', function () {
    $r = sharePoll(['title' => "Termin\n fuer  Fest", 'token' => 'b', 'deadline' => '2026-12-11 18:00'], 'https://verein.example');
    assertSame('Abstimmung: Termin fuer Fest', shtFirstLine($r['text']));
});

test('shareDay: alle sieben Wochentage', function () {
    $erwartet = ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'];
    foreach ($erwartet as $i => $kurz) {
        $tag = 7 + $i;
        assertSame(sprintf('%s, %02d.12.', $kurz, $tag), shareDay(sprintf('2026-12-%02d', $tag)));
    }
});
