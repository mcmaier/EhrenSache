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

// Datumsanzeige der Abstimmungsseite (aus PR 13, group_poll_dates.js).
// Das Datum "JJJJ-MM-TT" wird in UTC formatiert, damit die Zeitzone des
// Geräts den Tag nicht verschiebt.

const dateFormat = new Intl.DateTimeFormat('de-DE', {
    weekday: 'short',
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    timeZone: 'UTC'
});

export function formatPollDate(date) {
    return dateFormat.format(new Date(date + 'T00:00:00Z'));
}

/** Uhrzeit eines Vorschlags („10:00–12:00 Uhr“, „10:00 Uhr“), leer ohne Beginn. */
export function formatPollTime({ start_time, end_time }) {
    if (start_time && end_time) return `${start_time}–${end_time} Uhr`;
    if (start_time) return `${start_time} Uhr`;
    return '';
}

export function formatPollOption(option) {
    const day = formatPollDate(option.date);
    const time = formatPollTime(option);
    return time ? `${day}, ${time}` : day;
}
