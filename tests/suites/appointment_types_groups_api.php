<?php
/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 *
 * Copyright (c) 2026 Martin Maier
 *
 * Dieses Programm ist unter der AGPL-3.0-Lizenz für gemeinnützige Nutzung
 * oder unter einer kommerziellen Lizenz verfügbar.
 * Siehe LICENSE und COMMERCIAL-LICENSE.md für Details.
 */

/**
 * POST/PUT appointment_types mit unbekannter oder ungültiger group_ids.
 *
 * Vorher scheiterte der Insert in appointment_type_groups am Fremdschlüssel
 * (1452) als ungefangene Exception: HTTP 200 mit PHP-Fehlertext, und die
 * Terminart blieb ohne Rollback angelegt. Jetzt: 400 mit JSON-Meldung, und
 * der Bestand bleibt unverändert (auch is_default).
 */
declare(strict_types=1);

require_once __DIR__ . '/../lib/api.php';
require_once __DIR__ . '/../lib/cleanup.php';

if (!extension_loaded('curl')) {
    return;
}

const ATG_UNKNOWN_GROUP = 999999999;

function atgTypes(): array
{
    $res = apiRequest('GET', 'appointment_types', ['token' => apiToken('admin')]);
    assertStatus(200, $res);
    return $res['body'];
}

function atgCount(): int
{
    return count(atgTypes());
}

/** @return array<string,mixed>|null */
function atgFind(int $typeId): ?array
{
    foreach (atgTypes() as $type) {
        if ((int) $type['type_id'] === $typeId) {
            return $type;
        }
    }
    return null;
}

function atgGroup(string $suffix): int
{
    $res = apiRequest('POST', 'member_groups', ['token' => apiToken('admin'),
        'body' => ['group_name' => "ATG {$suffix}"]]);
    assertStatus(201, $res);
    return (int) $res['body']['id'];
}

function atgDefaultTypeId(): ?int
{
    foreach (atgTypes() as $type) {
        if ((int) $type['is_default'] === 1) {
            return (int) $type['type_id'];
        }
    }
    return null;
}

test('POST mit unbekannter Gruppe: 400, nichts angelegt, is_default unberuehrt', function () {
    $suffix = uniqid();
    $before = atgCount();
    $defaultBefore = atgDefaultTypeId();
    $strayIds = [];
    try {
        $res = apiRequest('POST', 'appointment_types', ['token' => apiToken('admin'), 'body' => [
            'type_name' => "ATG {$suffix}", 'is_default' => 1,
            'group_ids' => [ATG_UNKNOWN_GROUP],
        ]]);
        if (isset($res['body']['id'])) {
            $strayIds[] = (int) $res['body']['id'];
        }
        assertStatus(400, $res);
        assertTrue(is_array($res['body']) && isset($res['body']['message']),
            'Antwort muss JSON mit message sein, war: ' . substr($res['raw'], 0, 200));
        assertSame($before, atgCount(), 'Anzahl der Terminarten darf sich nicht aendern');
        assertSame($defaultBefore, atgDefaultTypeId(), 'is_default darf nicht verschoben werden');
    } finally {
        // Reste (falls der Fehler doch eine Terminart hinterliess) per Name finden
        foreach (atgTypes() as $type) {
            if ($type['type_name'] === "ATG {$suffix}") {
                $strayIds[] = (int) $type['type_id'];
            }
        }
        cleanupAll(cleanupDeleteEach('appointment_types', array_unique($strayIds)));
    }
});

test('POST mit gueltiger und unbekannter Gruppe zugleich: 400, keine halbe Terminart', function () {
    $suffix = uniqid();
    $group = atgGroup($suffix);
    $before = atgCount();
    $strayIds = [];
    try {
        $res = apiRequest('POST', 'appointment_types', ['token' => apiToken('admin'), 'body' => [
            'type_name' => "ATG {$suffix}", 'group_ids' => [$group, ATG_UNKNOWN_GROUP],
        ]]);
        if (isset($res['body']['id'])) {
            $strayIds[] = (int) $res['body']['id'];
        }
        assertStatus(400, $res);
        assertSame($before, atgCount());
    } finally {
        cleanupAll(
            cleanupDeleteEach('appointment_types', $strayIds),
            fn () => cleanupDelete('member_groups', $group)
        );
    }
});

test('POST mit ungueltigem group_ids-Wert: 400', function () {
    $suffix = uniqid();
    $before = atgCount();
    $strayIds = [];
    try {
        foreach ([['abc'], [0], [-3], [1.5], [null], [[1]]] as $bad) {
            $res = apiRequest('POST', 'appointment_types', ['token' => apiToken('admin'), 'body' => [
                'type_name' => "ATG {$suffix}", 'group_ids' => $bad,
            ]]);
            if (isset($res['body']['id'])) {
                $strayIds[] = (int) $res['body']['id'];
            }
            assertStatus(400, $res, json_encode($bad));
        }
        assertSame($before, atgCount());
    } finally {
        cleanupAll(cleanupDeleteEach('appointment_types', $strayIds));
    }
});

test('POST mit doppelter Gruppen-ID legt die Zuordnung einmal an', function () {
    $suffix = uniqid();
    $group = atgGroup($suffix);
    $typeId = null;
    try {
        $res = apiRequest('POST', 'appointment_types', ['token' => apiToken('admin'), 'body' => [
            'type_name' => "ATG {$suffix}", 'group_ids' => [$group, (string) $group, $group],
        ]]);
        assertStatus(201, $res);
        $typeId = (int) $res['body']['id'];
        $type = atgFind($typeId);
        assertSame(1, count($type['groups']));
        assertSame($group, (int) $type['groups'][0]['group_id']);
    } finally {
        cleanupAll(
            fn () => cleanupDelete('appointment_types', $typeId),
            fn () => cleanupDelete('member_groups', $group)
        );
    }
});

test('PUT mit unbekannter Gruppe: 400, Terminart und Zuordnung unveraendert', function () {
    $suffix = uniqid();
    $group = atgGroup($suffix);
    $typeId = null;
    try {
        $res = apiRequest('POST', 'appointment_types', ['token' => apiToken('admin'), 'body' => [
            'type_name' => "ATG {$suffix}", 'description' => 'vorher', 'is_default' => 0,
            'group_ids' => [$group],
        ]]);
        assertStatus(201, $res);
        $typeId = (int) $res['body']['id'];
        $defaultBefore = atgDefaultTypeId();
        $count = atgCount();

        $put = apiRequest('PUT', 'appointment_types', ['token' => apiToken('admin'),
            'query' => ['id' => $typeId],
            'body' => ['type_name' => "ATG {$suffix} neu", 'description' => 'nachher',
                       'is_default' => 1, 'group_ids' => [ATG_UNKNOWN_GROUP]]]);
        assertStatus(400, $put);
        assertTrue(is_array($put['body']) && isset($put['body']['message']),
            'Antwort muss JSON mit message sein, war: ' . substr($put['raw'], 0, 200));

        $type = atgFind($typeId);
        assertSame("ATG {$suffix}", $type['type_name']);
        assertSame('vorher', $type['description']);
        assertSame(1, count($type['groups']), 'bestehende Zuordnung muss bleiben');
        assertSame($group, (int) $type['groups'][0]['group_id']);
        assertSame($defaultBefore, atgDefaultTypeId(), 'is_default darf nicht verschoben werden');
        assertSame($count, atgCount());
    } finally {
        cleanupAll(
            fn () => cleanupDelete('appointment_types', $typeId),
            fn () => cleanupDelete('member_groups', $group)
        );
    }
});

test('PUT mit gueltigen Gruppen ersetzt die Zuordnung, leeres Array loescht sie', function () {
    $suffix = uniqid();
    $g1 = atgGroup("{$suffix} a");
    $g2 = atgGroup("{$suffix} b");
    $typeId = null;
    try {
        $res = apiRequest('POST', 'appointment_types', ['token' => apiToken('admin'), 'body' => [
            'type_name' => "ATG {$suffix}", 'group_ids' => [$g1],
        ]]);
        assertStatus(201, $res);
        $typeId = (int) $res['body']['id'];

        assertStatus(200, apiRequest('PUT', 'appointment_types', ['token' => apiToken('admin'),
            'query' => ['id' => $typeId], 'body' => ['group_ids' => [$g2]]]));
        $type = atgFind($typeId);
        assertSame([$g2], array_map(fn ($g) => (int) $g['group_id'], $type['groups']));

        assertStatus(200, apiRequest('PUT', 'appointment_types', ['token' => apiToken('admin'),
            'query' => ['id' => $typeId], 'body' => ['group_ids' => []]]));
        assertSame(0, count(atgFind($typeId)['groups']));
    } finally {
        cleanupAll(
            fn () => cleanupDelete('appointment_types', $typeId),
            fn () => cleanupDelete('member_groups', $g1),
            fn () => cleanupDelete('member_groups', $g2)
        );
    }
});
