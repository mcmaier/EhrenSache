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
 * Terminanlage als wiederverwendbare Funktion: POST appointments und der
 * Abschluss einer Terminabstimmung (FI-26) teilen sich dieselben Regeln.
 * Die Funktionen geben nichts aus und setzen keinen Statuscode; das
 * Ergebnis traegt Status und Antwortkoerper, der Aufrufer antwortet.
 */
require_once __DIR__ . '/recurrence.php';           // seriesIsValidDate(), von appointment_details.php gebraucht
require_once __DIR__ . '/appointment_details.php';
require_once __DIR__ . '/appointment_series.php';   // seriesDefaultTypeId(), seriesTypeExists()
require_once __DIR__ . '/appointment_rules.php';
require_once __DIR__ . '/utils.php';                // checkinToleranceHours()

/**
 * Prueft die Angaben eines Termins, ohne zu schreiben: Normalisierung,
 * Standard-Terminart, Existenz der Terminart, Ort, Ende, Dublette.
 *
 * @param array $fields     title, date, start_time, description, type_id, location, end_time
 *                          (fehlend = null)
 * @param int[] $excludeIds Termine, die nicht als Dublette zaehlen
 * @return array{ok: true, core: array}|array{ok: false, status: int, body: array}
 *         core = normalisierte Felder; type_id ist bereits die aufgeloeste Terminart,
 *         dazu location und end_time
 */
function appointmentCheck(PDO $db, $database, array $fields, array $excludeIds = []): array
{
    $prefix = $database->table('');

    // Titel, Datum, Beginn, Beschreibung und Terminart pruefen, bevor
    // irgendetwas geschrieben wird. Fehlende Felder kommen als null an.
    [$core, $fehler] = appointmentNormalizeCore([
        'title'       => $fields['title'] ?? null,
        'date'        => $fields['date'] ?? null,
        'start_time'  => $fields['start_time'] ?? null,
        'description' => $fields['description'] ?? null,
        'type_id'     => $fields['type_id'] ?? null,
    ]);

    // Ohne Angabe gilt die Standard-Terminart.
    $typeId = null;
    if ($fehler === null) {
        $typeId = $core['type_id'] ?? seriesDefaultTypeId($db, $prefix);
        if ($core['type_id'] !== null && !seriesTypeExists($db, $prefix, $core['type_id'])) {
            $fehler = 'Die Terminart existiert nicht';
        }
    }

    // Ort und Ende (FI-23).
    $location = null;
    $endTime = null;
    if ($fehler === null) {
        [$location, $fehler] = appointmentNormalizeLocation($fields['location'] ?? null);
    }
    if ($fehler === null) {
        [$endTime, $fehler] = appointmentNormalizeEndTime($fields['end_time'] ?? null, $core['start_time']);
    }
    if ($fehler !== null) {
        return ['ok' => false, 'status' => 400, 'body' => ['message' => $fehler]];
    }

    // Dublettenpruefung: gleiche Terminart im Toleranzfenster (appointment_rules.php).
    $tolerance = checkinToleranceHours($db, $database);
    $conflict = findAppointmentConflict($db, $prefix, $core['date'], $core['start_time'],
                                        $typeId, $tolerance, $excludeIds);
    if ($conflict) {
        return ['ok' => false, 'status' => 409, 'body' => appointmentConflictBody($conflict, $tolerance)];
    }

    $core['type_id']  = $typeId;
    $core['location'] = $location;
    $core['end_time'] = $endTime;

    return ['ok' => true, 'core' => $core];
}

/**
 * Legt einen Termin an, nachdem appointmentCheck() ihn freigegeben hat.
 *
 * @return array{ok: true, id: int}|array{ok: false, status: int, body: array}
 *         status 400 und 409 wie appointmentCheck(), 500 wenn das INSERT scheitert
 */
function appointmentCreate(PDO $db, $database, array $fields, ?int $createdBy): array
{
    $check = appointmentCheck($db, $database, $fields);
    if (!$check['ok']) {
        return $check;
    }
    $core   = $check['core'];
    $prefix = $database->table('');

    $stmt = $db->prepare("INSERT INTO {$prefix}appointments (title, type_id, description, location, date,
                          start_time, end_time, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt->execute([$core['title'], $core['type_id'], $core['description'], $core['location'], $core['date'],
                         $core['start_time'], $core['end_time'], $createdBy])) {
        return ['ok' => false, 'status' => 500, 'body' => ['message' => 'Failed to create appointment']];
    }

    return ['ok' => true, 'id' => (int) $db->lastInsertId()];
}
