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
 * Teilen in Messenger (FI-28): fertige Texte samt Link fuer den Gruppenchat.
 * Spec docs/superpowers/specs/2026-12-03-fi-28-teilen-in-messenger-design.md.
 *
 * Reine Funktionen ohne Datenbank. Nie ein Name eines Mitglieds im Text --
 * nur Zahlen (Anti-Ziel der Spec, Abschnitt 2).
 */

const SHARE_WEEKDAYS = [1 => 'Mo', 2 => 'Di', 3 => 'Mi', 4 => 'Do', 5 => 'Fr', 6 => 'Sa', 7 => 'So'];

/** Zieht Text auf eine Zeile mit einfachen Leerzeichen. */
function shareOneLine(?string $s): string
{
    return trim((string) preg_replace('/\s+/u', ' ', (string) $s));
}

function shareDate(string $ymd): DateTimeImmutable
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd);
    if ($d === false) {
        throw new InvalidArgumentException("Ungültiges Datum: {$ymd}");
    }

    return $d;
}

/** z. B. 'Do, 11.12.' */
function shareDay(string $ymd): string
{
    $d = shareDate($ymd);

    return SHARE_WEEKDAYS[(int) $d->format('N')] . ', ' . $d->format('d.m.');
}

/**
 * Text fuer einen Termin: Rueckmeldestand, Besetzung je Register, Link in die App.
 *
 * @param array $payload Struktur aus responsesPayload()
 * @param array $staffing Rueckgabe von responsesStaffing()
 * @return array{text: string, url: string}
 */
function shareAppointment(array $payload, array $staffing, string $baseUrl): array
{
    $apt = $payload['appointment'];
    $sum = $payload['summary'];
    $url = rtrim($baseUrl, '/') . '/checkin/#rueckmeldung=' . (int) $apt['appointment_id'];

    $head = shareOneLine($apt['title']) . ' · ' . shareDay((string) $apt['date']) . ', '
        . substr((string) $apt['start_time'], 0, 5) . ' Uhr';
    $location = shareOneLine($apt['location'] ?? null);
    if ($location !== '') {
        $head .= ' · ' . $location;
    }

    $blocks = [
        $head . "\n" . "Zusagen {$sum['yes']} · Unsicher {$sum['maybe']} · Absagen {$sum['no']} · Offen {$sum['open']}",
    ];

    $rows = [];
    foreach ($staffing as $st) {
        if ($st['group_id'] !== null) {
            $rows[] = shareOneLine((string) $st['name']) . " {$st['yes']} von {$st['expected']}";
        }
    }
    if ($rows !== []) {
        $blocks[] = "Besetzung:\n" . implode("\n", $rows);
    }

    $blocks[] = 'Bitte zurückmelden: ' . $url;

    return ['text' => implode("\n\n", $blocks), 'url' => $url];
}

/**
 * Text fuer eine offene Abstimmung. Eine Frist um 00:00 erscheint als
 * "einschliesslich" Vortag (entschieden 2026-12-03, Spec 4.1).
 *
 * @param array $poll Detailantwort von polls (title, token, deadline 'Y-m-d H:i' lokal)
 * @return array{text: string, url: string}
 */
function sharePoll(array $poll, string $baseUrl): array
{
    $url = rtrim($baseUrl, '/') . '/abstimmung.html#' . $poll['token'];
    [$date, $time] = explode(' ', (string) $poll['deadline']) + [1 => '00:00'];
    $time = substr($time, 0, 5);

    if ($time === '00:00') {
        $until = 'einschließlich ' . shareDay(shareDate($date)->modify('-1 day')->format('Y-m-d'));
    } else {
        $until = shareDay($date) . ", {$time} Uhr";
    }

    $text = 'Abstimmung: ' . shareOneLine($poll['title']) . "\n"
        . "Bitte bis {$until} abstimmen:\n"
        . $url;

    return ['text' => $text, 'url' => $url];
}
