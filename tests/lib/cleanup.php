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
 * Aufräumen, das auch nach einem Fehlschlag vollständig läuft.
 *
 * Ein `finally` allein genügt nicht: Scheitert darin der erste Löschaufruf mit
 * einer Exception (assertStatus, Login, Server weg), bleiben alle folgenden
 * Schritte aus. Und ein Löschaufruf, dessen Status niemand prüft, scheitert
 * still. Beides hat Testgruppen in der Datenbank hinterlassen.
 *
 * cleanupAll() führt jeden Schritt aus, sammelt die Fehler und meldet sie am
 * Ende gemeinsam. Wirft sie im `finally` eines gescheiterten Tests, hängt PHP
 * den ursprünglichen Fehler als previous an; test() gibt beide aus.
 */
declare(strict_types=1);

require_once __DIR__ . '/api.php';

/** Führt alle Schritte aus, auch wenn einer scheitert; wirft danach gesammelt. */
function cleanupAll(callable ...$steps): void
{
    $errors = [];
    foreach ($steps as $step) {
        try {
            $step();
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
    if ($errors !== []) {
        throw new RuntimeException('Aufraeumen unvollstaendig: ' . implode(' | ', $errors));
    }
}

/**
 * Löscht einen Satz über die API als Admin. 2xx und 404 (schon weg) gelten als
 * Erfolg, alles andere wirft — ein stilles Scheitern hinterlässt Reste.
 */
function cleanupDelete(string $resource, ?int $id, array $query = []): void
{
    if ($id === null || $id <= 0) {
        return;
    }
    $res = apiRequest('DELETE', $resource, ['token' => apiToken('admin'),
        'query' => array_merge(['id' => $id], $query)]);
    if (($res['status'] < 200 || $res['status'] > 299) && $res['status'] !== 404) {
        throw new RuntimeException("DELETE {$resource} {$id}: HTTP {$res['status']} "
            . substr($res['raw'], 0, 200));
    }
}

/** Ein Schritt für cleanupAll(): löscht mehrere Sätze derselben Ressource, jeden für sich. */
function cleanupDeleteEach(string $resource, array $ids): callable
{
    return static function () use ($resource, $ids): void {
        cleanupAll(...array_map(
            static fn ($id) => static fn () => cleanupDelete($resource, (int) $id),
            array_values($ids)
        ));
    };
}
