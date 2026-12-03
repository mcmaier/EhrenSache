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
 * Terminabstimmung (FI-26), Verwaltungs-API `polls`: Anlegen, Liste, Detail,
 * Bearbeiten, Löschen.
 *
 * Gruppen, Terminart und Mitglieder entstehen über die API, Stimmen direkt in der
 * Datenbank (die öffentliche Seite kommt erst später). Alles wird am Ende gelöscht.
 * Der Schalter polls_enabled wird je Test gesetzt und zurückgestellt.
 */
declare(strict_types=1);

require_once __DIR__ . '/../lib/api.php';
require_once __DIR__ . '/../../private/helpers/config_reader.php';
require_once __DIR__ . '/../../private/helpers/poll_schema.php';

if (!extension_loaded('curl')) {
    return;
}

function plPdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $cfg = configWithDefaults(readConfigFile(__DIR__ . '/../../private/config/config.php'));
        $db  = $cfg['db'];
        $pdo = new PDO(
            'mysql:host=' . $db['host'] . ';dbname=' . $db['name'] . ';charset=utf8mb4',
            $db['user'],
            $db['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    return $pdo;
}

function plPrefix(): string
{
    return configWithDefaults(readConfigFile(__DIR__ . '/../../private/config/config.php'))['db']['prefix'];
}

pollsMigrate(plPdo(), plPrefix());

function plGetSetting(string $key): string
{
    $res = apiRequest('GET', 'settings', ['token' => apiToken('admin')]);
    assertStatus(200, $res);
    foreach ($res['body']['settings'] as $row) {
        if ($row['setting_key'] === $key) {
            return (string) $row['setting_value'];
        }
    }
    throw new RuntimeException("Einstellung {$key} nicht gefunden");
}

function plSetSetting(string $key, string $value): void
{
    assertStatus(200, apiRequest('PUT', 'settings', [
        'token' => apiToken('admin'),
        'body'  => ['setting_key' => $key, 'setting_value' => $value],
    ]), "Einstellung {$key} nicht gesetzt");
}

/** Führt $fn mit eingeschaltetem (oder $value) polls_enabled aus und stellt den Schalter zurück. */
function plWithFeature(callable $fn, string $value = '1'): void
{
    $vorher = plGetSetting('polls_enabled');
    plSetSetting('polls_enabled', $value);
    try {
        $fn();
    } finally {
        plSetSetting('polls_enabled', $vorher);
    }
}

function plApi(string $role, string $method, array $query = [], ?array $body = null): array
{
    $opts = ['token' => apiToken($role)];
    if ($query !== []) {
        $opts['query'] = $query;
    }
    if ($body !== null) {
        $opts['body'] = $body;
    }

    return apiRequest($method, 'polls', $opts);
}

/**
 * Zwei Gruppen, eine Terminart mit beiden, eine Terminart ohne Gruppen,
 * je Gruppe ein Mitglied (A in G1, B in G2).
 *
 * @return array{g1: int, g2: int, type: int, typeEmpty: int, a: int, b: int, polls: list<int>}
 */
function plWorld(): array
{
    $suffix = uniqid();
    $admin  = apiToken('admin');
    $world  = ['g1' => 0, 'g2' => 0, 'type' => 0, 'typeEmpty' => 0, 'a' => 0, 'b' => 0, 'polls' => [],
               'suffix' => $suffix, 'appts' => []];

    foreach (['g1', 'g2'] as $i => $key) {
        $res = apiRequest('POST', 'member_groups', ['token' => $admin, 'body' => ['group_name' => 'PL' . ($i + 1) . " {$suffix}"]]);
        assertStatus(201, $res);
        $world[$key] = (int) $res['body']['id'];
    }
    $type = apiRequest('POST', 'appointment_types', ['token' => $admin, 'body' => [
        'type_name' => "PL {$suffix}", 'is_default' => 0, 'color' => '#667eea',
        'group_ids' => [$world['g1'], $world['g2']],
    ]]);
    assertStatus(201, $type);
    $world['type'] = (int) $type['body']['id'];
    $empty = apiRequest('POST', 'appointment_types', ['token' => $admin, 'body' => [
        'type_name' => "PL leer {$suffix}", 'is_default' => 0, 'color' => '#667eea', 'group_ids' => [],
    ]]);
    assertStatus(201, $empty);
    $world['typeEmpty'] = (int) $empty['body']['id'];

    foreach (['a' => 'g1', 'b' => 'g2'] as $key => $groupKey) {
        $res = apiRequest('POST', 'members', ['token' => $admin, 'body' => [
            'name' => 'Pl' . strtoupper($key), 'surname' => "Abstimmung {$suffix}", 'active' => 1,
            'group_ids' => [$world[$groupKey]],
        ]]);
        assertStatus(201, $res);
        $world[$key] = (int) $res['body']['id'];
    }

    return $world;
}

function plDropWorld(array $world): void
{
    $admin  = apiToken('admin');
    $prefix = plPrefix();
    // Termine aus Abschlüssen und eigens angelegte Termine zuerst (Rückmeldungen hängen per CASCADE daran).
    $apptIds = $world['appts'];
    foreach ($world['polls'] as $pollId) {
        $stmt = plPdo()->prepare("SELECT appointment_id FROM {$prefix}poll_appointments WHERE poll_id = ?");
        $stmt->execute([$pollId]);
        $apptIds = array_merge($apptIds, array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)));
    }
    foreach (array_unique($apptIds) as $apptId) {
        plPdo()->prepare("DELETE FROM {$prefix}appointments WHERE appointment_id = ?")->execute([$apptId]);
    }
    // Direkt in der Datenbank: Der Schalter ist hier schon zurückgestellt, die API würde sperren.
    foreach ($world['polls'] as $pollId) {
        plPdo()->prepare('DELETE FROM ' . plPrefix() . 'polls WHERE poll_id = ?')->execute([$pollId]);
    }
    foreach (['a', 'b'] as $key) {
        if ($world[$key]) {
            apiRequest('DELETE', 'members', ['token' => $admin, 'query' => ['id' => $world[$key]]]);
        }
    }
    foreach (['type', 'typeEmpty'] as $key) {
        if ($world[$key]) {
            apiRequest('DELETE', 'appointment_types', ['token' => $admin, 'query' => ['id' => $world[$key]]]);
        }
    }
    // Weitere Terminarten der Tests und die beim Abschluss angelegten tragen das Suffix im Namen.
    plPdo()->prepare("DELETE FROM {$prefix}appointment_types WHERE type_name LIKE ?")
           ->execute(['%' . $world['suffix']]);
    foreach (['g1', 'g2'] as $key) {
        if ($world[$key]) {
            apiRequest('DELETE', 'member_groups', ['token' => $admin, 'query' => ['id' => $world[$key]]]);
        }
    }
}

function plBody(array $world, array $over = []): array
{
    return array_merge([
        'title'       => 'Probenwochenende',
        'description' => 'Wann passt es?',
        'options'     => [
            ['date' => '2031-06-14', 'start_time' => '19:30', 'end_time' => '21:00'],
            ['date' => '2031-06-12', 'start_time' => null, 'end_time' => null],
        ],
        'mode'        => 'joint',
        'type_id'     => $world['type'],
        'visibility'  => 'none',
    ], $over);
}

/** Legt an und merkt die id zum Aufräumen. */
function plCreate(array &$world, array $over = []): array
{
    $res = plApi('admin', 'POST', [], plBody($world, $over));
    if (isset($res['body']['id'])) {
        $world['polls'][] = (int) $res['body']['id'];
    }

    return $res;
}

function plInsertVote(int $pollId, int $memberId, int $groupId, int $scope, array $optionIds): int
{
    $prefix = plPrefix();
    plPdo()->prepare("INSERT INTO {$prefix}poll_votes (poll_id, member_id, group_id, scope_group_id, updated_at)
                      VALUES (?, ?, ?, ?, UTC_TIMESTAMP())")->execute([$pollId, $memberId, $groupId, $scope]);
    $voteId = (int) plPdo()->lastInsertId();
    foreach ($optionIds as $optionId) {
        plPdo()->prepare("INSERT INTO {$prefix}poll_vote_choices (vote_id, option_id) VALUES (?, ?)")->execute([$voteId, $optionId]);
    }

    return $voteId;
}

test('polls: Schalter aus -> 403 FEATURE_DISABLED (alle Methoden)', function () {
    plWithFeature(function () {
        foreach (['GET', 'POST', 'PUT', 'DELETE'] as $method) {
            $res = plApi('admin', $method, [], in_array($method, ['POST', 'PUT'], true) ? [] : null);
            assertStatus(403, $res, $method);
            assertSame('FEATURE_DISABLED', $res['body']['code'] ?? null, $method);
        }
    }, '0');
});

test('polls: Rolle user -> 403 (GET und POST)', function () {
    plWithFeature(function () {
        assertStatus(403, plApi('user', 'GET'));
        assertStatus(403, plApi('user', 'POST', [], ['title' => 'x']));
    });
});

test('polls: gemeinsam anlegen -> 201, Gruppen der Terminart eingefroren, Token 32 Hex', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $res = plCreate($world);
            assertStatus(201, $res);
            assertTrue((bool) preg_match('/^[0-9a-f]{32}$/', (string) $res['body']['token']), 'Token: ' . $res['raw']);

            $detail = plApi('admin', 'GET', ['id' => $res['body']['id']]);
            assertStatus(200, $detail);
            $d = $detail['body']['data'];
            assertSame($res['body']['token'], $d['token']);
            assertSame('joint', $d['mode']);
            assertSame($world['type'], $d['type_id']);
            assertSame([$world['g1'], $world['g2']], array_column($d['groups'], 'id'));
            // Vorschläge sortiert gespeichert, Uhrzeit ohne Sekunden
            assertSame('2031-06-12', $d['options'][0]['date']);
            assertSame(null, $d['options'][0]['start_time']);
            assertSame('19:30', $d['options'][1]['start_time']);
            assertSame('21:00', $d['options'][1]['end_time']);
            assertSame('open', $d['state']);
            // Standardfrist: Mitternacht Berlin zu Beginn von 2031-06-12 = 2031-06-11 22:00 UTC (Sommerzeit)
            assertSame('2031-06-11 22:00:00', $d['expires_at']);
            assertSame('2031-06-12 00:00', $d['deadline']);
            assertSame(true, $d['deadline_is_default']);
            assertSame([], $d['appointments']);
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls: eingefrorene Gruppen folgen einer späteren Änderung der Terminart nicht', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $res = plCreate($world);
            assertStatus(201, $res);
            assertStatus(200, apiRequest('PUT', 'appointment_types', ['token' => apiToken('admin'),
                'query' => ['id' => $world['type']],
                'body'  => ['type_name' => 'PL geaendert', 'group_ids' => [$world['g1']]]]));

            $d = plApi('admin', 'GET', ['id' => $res['body']['id']])['body']['data'];
            assertSame([$world['g1'], $world['g2']], array_column($d['groups'], 'id'));
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls: Ablehnungen -> 400', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $cases = [
                'per_group ohne group_ids'  => ['mode' => 'per_group', 'type_id' => null],
                'per_group leere Liste'     => ['mode' => 'per_group', 'type_id' => null, 'group_ids' => []],
                'per_group unbekannte Gruppe' => ['mode' => 'per_group', 'type_id' => null, 'group_ids' => [999999999]],
                'joint ohne Terminart'      => ['type_id' => null],
                'joint unbekannte Terminart' => ['type_id' => 999999999],
                'Terminart ohne Gruppen'    => ['type_id' => $world['typeEmpty']],
                'ohne Titel'                => ['title' => '  '],
                'ohne Vorschläge'           => ['options' => []],
                'Dublette'                  => ['options' => [['date' => '2031-06-12'], ['date' => '2031-06-12']]],
                'unbekannte Art'            => ['mode' => 'x'],
                'unbekannte Sichtbarkeit'   => ['visibility' => 'names'],
            ];
            foreach ($cases as $name => $over) {
                $res = plApi('admin', 'POST', [], plBody($world, $over));
                if (isset($res['body']['id'])) {
                    $world['polls'][] = (int) $res['body']['id'];
                }
                assertStatus(400, $res, $name);
                assertSame(false, $res['body']['success'] ?? null, $name);
            }
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls: je Gruppe anlegen -> Gruppen = gewählte, Liste zeigt Abstimmung, Gruppen und Terminarten', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $res = plCreate($world, ['mode' => 'per_group', 'type_id' => null, 'group_ids' => [$world['g2']], 'visibility' => 'counts']);
            assertStatus(201, $res);
            $d = plApi('admin', 'GET', ['id' => $res['body']['id']])['body']['data'];
            assertSame('per_group', $d['mode']);
            assertSame(null, $d['type_id']);
            assertSame('counts', $d['visibility']);
            assertSame([$world['g2']], array_column($d['groups'], 'id'));

            $list = plApi('admin', 'GET');
            assertStatus(200, $list);
            $row = null;
            foreach ($list['body']['data']['polls'] as $p) {
                if ($p['id'] === $res['body']['id']) {
                    $row = $p;
                }
            }
            assertTrue($row !== null, 'Abstimmung fehlt in der Liste');
            assertSame(0, $row['votes']);
            assertSame('open', $row['status']);
            assertSame('per_group', $row['mode']);
            assertTrue(array_key_exists('creator_name', $row));
            assertTrue(in_array($world['g1'], array_column($list['body']['data']['groups'], 'id'), true));
            $type = null;
            foreach ($list['body']['data']['types'] as $t) {
                if ($t['id'] === $world['type']) {
                    $type = $t;
                }
            }
            assertTrue($type !== null, 'Terminart fehlt');
            assertSame([$world['g1'], $world['g2']], $type['group_ids']);
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls: Detail listet Mitglied ohne Stimme mit choices null, mit Stimme die Optionen', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $res = plCreate($world);
            $pollId = (int) $res['body']['id'];
            $d = plApi('admin', 'GET', ['id' => $pollId])['body']['data'];
            $members = array_column($d['groups'][0]['members'], null, 'member_id');
            assertTrue(array_key_exists($world['a'], $members), 'Mitglied A fehlt in Gruppe 1');
            assertSame(null, $members[$world['a']]['choices']);
            $optionId = $d['options'][0]['id'];

            plInsertVote($pollId, $world['a'], $world['g1'], 0, [$optionId]);
            $d = plApi('admin', 'GET', ['id' => $pollId])['body']['data'];
            $members = array_column($d['groups'][0]['members'], null, 'member_id');
            assertSame([$optionId], $members[$world['a']]['choices']);
            // Gemeinsam: Stimme gilt auch, wenn das Mitglied in mehreren Gruppen stünde; B hat keine
            $other = array_column($d['groups'][1]['members'], null, 'member_id');
            assertSame(null, $other[$world['b']]['choices']);
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls: je Gruppe -> Stimme zählt nur im eigenen Geltungsbereich', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $res = plCreate($world, ['mode' => 'per_group', 'type_id' => null, 'group_ids' => [$world['g1'], $world['g2']]]);
            $pollId = (int) $res['body']['id'];
            $d = plApi('admin', 'GET', ['id' => $pollId])['body']['data'];
            $optionId = $d['options'][0]['id'];
            plInsertVote($pollId, $world['a'], $world['g1'], $world['g1'], [$optionId]);
            $d = plApi('admin', 'GET', ['id' => $pollId])['body']['data'];
            $a = array_column($d['groups'][0]['members'], null, 'member_id')[$world['a']];
            assertSame([$optionId], $a['choices']);
            $b = array_column($d['groups'][1]['members'], null, 'member_id')[$world['b']];
            assertSame(null, $b['choices']);
        });
    } finally {
        plDropWorld($world);
    }
});

/** Markiert Gruppen direkt in der Datenbank als Untergruppe (1) oder Gruppe (0). */
function plSetSubgroup(array $groupIds, int $flag): void
{
    $stmt = plPdo()->prepare('UPDATE ' . plPrefix() . 'member_groups SET is_subgroup = ? WHERE group_id = ?');
    foreach ($groupIds as $id) {
        $stmt->execute([$flag, $id]);
    }
}

/** Bezeichnung der Untergruppen, wie sie die Einstellung subgroup_label ergibt. */
function plSubgroupLabel(): string
{
    require_once __DIR__ . '/../../private/helpers/groups.php';
    $stmt = plPdo()->prepare('SELECT setting_value FROM ' . plPrefix() . "system_settings WHERE setting_key = 'subgroup_label'");
    $stmt->execute();
    $value = $stmt->fetchColumn();

    return groupSubgroupLabel($value === false ? null : (string) $value);
}

test('polls: Liste liefert is_subgroup je Gruppe', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plSetSubgroup([$world['g1']], 1);
            $list = plApi('admin', 'GET');
            assertStatus(200, $list);
            $groups = array_column($list['body']['data']['groups'], null, 'id');
            assertSame(true, $groups[$world['g1']]['is_subgroup'] ?? null, 'g1 ist Untergruppe');
            assertSame(false, $groups[$world['g2']]['is_subgroup'] ?? null, 'g2 ist Gruppe');
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls: gemeinsam -> members je Mitglied einmal, mit groups und subgroups; je Gruppe ohne members', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plSetMemberGroups($world['a'], [$world['g1'], $world['g2']]);
            plSetSubgroup([$world['g2']], 1);
            $res = plCreate($world);
            assertStatus(201, $res);
            $pollId = (int) $res['body']['id'];
            $d = plApi('admin', 'GET', ['id' => $pollId])['body']['data'];
            plInsertVote($pollId, $world['a'], $world['g1'], 0, [$d['options'][1]['id']]);
            $d = plApi('admin', 'GET', ['id' => $pollId])['body']['data'];

            assertTrue(isset($d['members']) && is_array($d['members']), 'members fehlt');
            $ids = array_column($d['members'], 'member_id');
            assertSame(1, count(array_keys($ids, $world['a'], true)), 'A steht nicht genau einmal in members');
            assertTrue(in_array($world['b'], $ids, true), 'B fehlt');
            $a = array_column($d['members'], null, 'member_id')[$world['a']];
            assertSame([$d['options'][1]['id']], $a['choices']);
            assertSame([$world['g1']], array_column($a['groups'], 'group_id'), 'groups ohne Untergruppe');
            assertSame([$world['g2']], array_column($a['subgroups'], 'group_id'), 'subgroups');
            assertTrue(isset($a['groups'][0]['group_name'], $a['groups'][0]['sort_order']), 'Form wie grouping.js');
            $b = array_column($d['members'], null, 'member_id')[$world['b']];
            assertSame(null, $b['choices']);

            $per = plCreate($world, ['mode' => 'per_group', 'type_id' => null, 'group_ids' => [$world['g1']]]);
            $p = plApi('admin', 'GET', ['id' => (int) $per['body']['id']])['body']['data'];
            assertTrue(!array_key_exists('members', $p), 'je Gruppe liefert members');
        });
    } finally {
        plDropWorld($world);
    }
});

test('poll_public: group_label = Untergruppen-Bezeichnung nur, wenn alle Gruppen Untergruppen sind', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plClearRateLimits();
            $d = plOpenPoll($world);
            plSetSubgroup([$world['g1']], 1);
            $r = plPublic(['action' => 'read', 'token' => $d['token']]);
            assertStatus(200, $r);
            assertSame('Gruppe', $r['body']['data']['group_label'], 'gemischt');

            plSetSubgroup([$world['g2']], 1);
            $r = plPublic(['action' => 'read', 'token' => $d['token']]);
            assertSame(plSubgroupLabel(), $r['body']['data']['group_label'], 'nur Untergruppen');
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls: PUT vor der ersten Stimme -> 200, danach 409; falsche Revision -> 409 reload', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $res = plCreate($world);
            $pollId = (int) $res['body']['id'];
            $d = plApi('admin', 'GET', ['id' => $pollId])['body']['data'];

            // Revision fehlt -> 400, falsche -> 409 reload
            assertStatus(400, plApi('admin', 'PUT', ['id' => $pollId], plBody($world)));
            $stale = plApi('admin', 'PUT', ['id' => $pollId], plBody($world, ['revision' => str_repeat('0', 64)]));
            assertStatus(409, $stale);
            assertSame(true, $stale['body']['reload'] ?? null);

            $put = plApi('admin', 'PUT', ['id' => $pollId], plBody($world, [
                'revision' => $d['revision'], 'title' => 'Neuer Titel',
                'options'  => [['date' => '2031-07-01']],
            ]));
            assertStatus(200, $put);
            $n = plApi('admin', 'GET', ['id' => $pollId])['body']['data'];
            assertSame('Neuer Titel', $n['title']);
            assertSame(1, count($n['options']));
            assertTrue($n['revision'] !== $d['revision'], 'Revision muss sich ändern');
            assertSame($d['token'], $n['token'], 'Token bleibt');
            assertSame('2031-06-30 22:00:00', $n['expires_at']);

            plInsertVote($pollId, $world['a'], $world['g1'], 0, [$n['options'][0]['id']]);
            $locked = plApi('admin', 'PUT', ['id' => $pollId], plBody($world, ['revision' => $n['revision']]));
            assertStatus(409, $locked);
            assertSame('POLL_LOCKED', $locked['body']['code'] ?? null);
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls: PUT einer abgeschlossenen Abstimmung -> 409', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $pollId = (int) plCreate($world)['body']['id'];
            $d = plApi('admin', 'GET', ['id' => $pollId])['body']['data'];
            $prefix = plPrefix();
            plPdo()->prepare("UPDATE {$prefix}polls SET status = 'closed', closed_at = UTC_TIMESTAMP() WHERE poll_id = ?")->execute([$pollId]);
            assertStatus(409, plApi('admin', 'PUT', ['id' => $pollId], plBody($world, ['revision' => $d['revision']])));
            $n = plApi('admin', 'GET', ['id' => $pollId])['body']['data'];
            assertSame('closed', $n['state']);
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls: DELETE entfernt Abstimmung und Stimmen, der Termin bleibt', function () {
    $world = plWorld();
    $apptId = null;
    try {
        plWithFeature(function () use (&$world, &$apptId) {
            $pollId = (int) plCreate($world)['body']['id'];
            $d = plApi('admin', 'GET', ['id' => $pollId])['body']['data'];
            $optionId = $d['options'][0]['id'];
            $voteId = plInsertVote($pollId, $world['a'], $world['g1'], 0, [$optionId]);

            $apt = apiRequest('POST', 'appointments', ['token' => apiToken('admin'), 'body' => [
                'title' => 'PL-Termin', 'date' => '2031-06-12', 'start_time' => '19:30', 'type_id' => $world['type'],
            ]]);
            assertStatus(201, $apt);
            $apptId = (int) $apt['body']['id'];
            $prefix = plPrefix();
            plPdo()->prepare("INSERT INTO {$prefix}poll_appointments (poll_id, appointment_id, group_id, option_id) VALUES (?, ?, NULL, ?)")
                   ->execute([$pollId, $apptId, $optionId]);

            $detail = plApi('admin', 'GET', ['id' => $pollId])['body']['data'];
            assertSame([['appointment_id' => $apptId, 'group_id' => null, 'option_id' => $optionId]], $detail['appointments']);

            assertStatus(200, plApi('admin', 'DELETE', ['id' => $pollId]));
            assertStatus(404, plApi('admin', 'GET', ['id' => $pollId]));
            assertStatus(404, plApi('admin', 'DELETE', ['id' => $pollId]));

            foreach (['poll_votes' => 'vote_id', 'poll_vote_choices' => 'vote_id', 'poll_options' => 'poll_id', 'poll_groups' => 'poll_id'] as $table => $col) {
                $value = $col === 'vote_id' ? $voteId : $pollId;
                $stmt = plPdo()->prepare("SELECT COUNT(*) FROM {$prefix}{$table} WHERE {$col} = ?");
                $stmt->execute([$value]);
                assertSame(0, (int) $stmt->fetchColumn(), "{$table} nicht geleert");
            }
            $stmt = plPdo()->prepare("SELECT COUNT(*) FROM {$prefix}appointments WHERE appointment_id = ?");
            $stmt->execute([$apptId]);
            assertSame(1, (int) $stmt->fetchColumn(), 'Termin wurde mitgelöscht');
        });
    } finally {
        if ($apptId !== null) {
            apiRequest('DELETE', 'appointments', ['token' => apiToken('admin'), 'query' => ['id' => $apptId]]);
        }
        plDropWorld($world);
    }
});

test('polls: gelöschtes Mitglied verschwindet aus dem Detail, votes sinkt', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $pollId = (int) plCreate($world)['body']['id'];
            $d = plApi('admin', 'GET', ['id' => $pollId])['body']['data'];
            plInsertVote($pollId, $world['a'], $world['g1'], 0, [$d['options'][0]['id']]);

            $count = static function () use ($pollId): int {
                foreach (plApi('admin', 'GET')['body']['data']['polls'] as $p) {
                    if ($p['id'] === $pollId) {
                        return $p['votes'];
                    }
                }
                throw new RuntimeException('Abstimmung fehlt in der Liste');
            };
            assertSame(1, $count());

            assertStatus(200, apiRequest('DELETE', 'members', ['token' => apiToken('admin'), 'query' => ['id' => $world['a']]]));
            $world['a'] = 0;

            $d = plApi('admin', 'GET', ['id' => $pollId])['body']['data'];
            assertSame([], $d['groups'][0]['members'], 'gelöschtes Mitglied noch sichtbar');
            assertSame(0, $count());
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls: Manager darf, Session-lose Anfrage ohne Token nicht', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $res = plApi('manager', 'POST', [], plBody($world));
            if (isset($res['body']['id'])) {
                $world['polls'][] = (int) $res['body']['id'];
            }
            assertStatus(201, $res);
            assertStatus(401, apiRequest('GET', 'polls'));
        });
    } finally {
        plDropWorld($world);
    }
});

// ---------------------------------------------------------------------------
// Öffentliche Ressource poll_public (Task 5)
// ---------------------------------------------------------------------------

/** Setzt die Gruppen eines Mitglieds über die API. */
function plSetMemberGroups(int $memberId, array $groupIds): void
{
    assertStatus(200, apiRequest('PUT', 'members', [
        'token' => apiToken('admin'),
        'query' => ['id' => $memberId],
        'body'  => ['group_ids' => $groupIds],
    ]), "Gruppen von Mitglied {$memberId} konnten nicht gesetzt werden");
}

/** Anfrage ohne Anmeldung an poll_public. */
function plPublic(array $body, string $method = 'POST'): array
{
    return apiRequest($method, 'poll_public', ['body' => $body]);
}

/** Zähler des Ratenbegrenzers der Abstimmung (und der allgemeinen Grenze) zurücksetzen. */
function plClearRateLimits(): void
{
    plPdo()->exec('DELETE FROM ' . plPrefix() . "rate_limits WHERE action IN ('poll_vote', 'api_request')");
}

/** @return array{first: string, last: string} Name des Testmitglieds aus der Datenbank */
function plName(int $memberId): array
{
    $stmt = plPdo()->prepare('SELECT name, surname FROM ' . plPrefix() . 'members WHERE member_id = ?');
    $stmt->execute([$memberId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return ['first' => $row['name'], 'last' => $row['surname']];
}

/** Legt eine Abstimmung an und liefert das Detail (mit Token, Revision, Optionen). */
function plOpenPoll(array &$world, array $over = []): array
{
    $res = plCreate($world, $over);
    assertStatus(201, $res);

    return plApi('admin', 'GET', ['id' => (int) $res['body']['id']])['body']['data'];
}

function plVoteBody(array $d, int $memberId, int $groupId, array $choices, array $over = []): array
{
    $name = plName($memberId);

    return array_merge([
        'action' => 'vote', 'token' => $d['token'], 'revision' => $d['revision'], 'group_id' => $groupId,
        'first_name' => $name['first'], 'last_name' => $name['last'], 'choices' => $choices,
    ], $over);
}

function plVoteCount(int $pollId): int
{
    $stmt = plPdo()->prepare('SELECT COUNT(*) FROM ' . plPrefix() . 'poll_votes WHERE poll_id = ?');
    $stmt->execute([$pollId]);

    return (int) $stmt->fetchColumn();
}

test('poll_public: read -> 200, ohne Namen, Revision wie im Detail', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plClearRateLimits();
            $d = plOpenPoll($world);
            plInsertVote($d['id'], $world['a'], $world['g1'], 0, [$d['options'][0]['id']]);

            $res = plPublic(['action' => 'read', 'token' => $d['token']]);
            assertStatus(200, $res);
            $r = $res['body']['data'];
            assertSame($d['revision'], $r['revision']);
            assertSame('open', $r['state']);
            assertSame('Probenwochenende', $r['title']);
            assertSame(2, count($r['options']));
            assertSame($d['options'][0]['id'], $r['options'][0]['option_id']);
            assertSame('2031-06-12', $r['options'][0]['date']);
            assertSame(array_column($d['groups'], 'id'), array_column($r['groups'], 'id'));
            assertTrue(isset($r['group_label']), 'group_label fehlt');
            $name = plName($world['a']);
            assertTrue(stripos($res['raw'], $name['last']) === false, 'Nachname im Body');
            assertTrue(stripos($res['raw'], $name['first']) === false, 'Vorname im Body');

            assertStatus(405, plPublic([], 'GET'));
            assertStatus(404, plPublic(['action' => 'read', 'token' => str_repeat('a', 32)]));
            assertStatus(404, plPublic(['action' => 'read', 'token' => $d['token'] . $d['token']]), '64 Zeichen gelten nicht mehr');
            assertStatus(404, plPublic(['action' => 'read', 'token' => 'kurz']));
            assertStatus(400, plPublic(['action' => 'löschen', 'token' => $d['token']]));
        });
    } finally {
        plDropWorld($world);
    }
});

test('poll_public: vote -> 201, zweite Stimme ersetzt die erste, Schreibweise egal', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plClearRateLimits();
            $d = plOpenPoll($world);
            [$o1, $o2] = array_column($d['options'], 'id');

            assertStatus(201, plPublic(plVoteBody($d, $world['a'], $world['g1'], [$o1])));
            $detail = plApi('admin', 'GET', ['id' => $d['id']])['body']['data'];
            $members = array_column($detail['groups'][0]['members'], null, 'member_id');
            assertSame([$o1], $members[$world['a']]['choices']);

            $name = plName($world['a']);
            $res = plPublic(plVoteBody($d, $world['a'], $world['g1'], [$o2], [
                'first_name' => '  ' . strtoupper($name['first']) . ' ',
                'last_name'  => mb_strtolower($name['last'], 'UTF-8'),
            ]));
            assertStatus(201, $res);
            assertTrue(!array_key_exists('counts', $res['body']), 'counts bei visibility none');
            assertSame(1, plVoteCount($d['id']), 'genau eine Stimme');
            $detail = plApi('admin', 'GET', ['id' => $d['id']])['body']['data'];
            $members = array_column($detail['groups'][0]['members'], null, 'member_id');
            assertSame([$o2], $members[$world['a']]['choices']);

            // Alle abwählen ist erlaubt
            assertStatus(201, plPublic(plVoteBody($d, $world['a'], $world['g1'], [])));
            $detail = plApi('admin', 'GET', ['id' => $d['id']])['body']['data'];
            $members = array_column($detail['groups'][0]['members'], null, 'member_id');
            assertSame([], $members[$world['a']]['choices']);
        });
    } finally {
        plDropWorld($world);
    }
});

test('poll_public: Ablehnungen (Name, Gruppe, Wahlen) -> 422 bzw. 400, keine Stimme', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plClearRateLimits();
            $d = plOpenPoll($world);
            $o1 = $d['options'][0]['id'];
            $msg = 'Deine Angaben konnten keinem Mitglied eindeutig zugeordnet werden. Bitte wende dich an den Admin.';

            $unknown = plPublic(plVoteBody($d, $world['a'], $world['g1'], [$o1], ['first_name' => 'Niemand']));
            assertStatus(422, $unknown);
            assertSame($msg, $unknown['body']['message']);
            // Mitglied B gehört nicht zu Gruppe 1
            assertStatus(422, plPublic(plVoteBody($d, $world['b'], $world['g1'], [$o1])));
            // Gruppe, die nicht zur Abstimmung gehört / falscher Typ / leerer Name
            assertStatus(422, plPublic(plVoteBody($d, $world['a'], 999999999, [$o1])));
            assertStatus(422, plPublic(plVoteBody($d, $world['a'], $world['g1'], [$o1], ['group_id' => (string) $world['g1']])));
            assertStatus(422, plPublic(plVoteBody($d, $world['a'], $world['g1'], [$o1], ['first_name' => '   '])));
            assertStatus(422, plPublic(plVoteBody($d, $world['a'], $world['g1'], [$o1], ['last_name' => ['x']])));
            // Wahlen: fremde id, Dublette, Zeichenkette statt Liste, Zeichenkette als id
            assertStatus(400, plPublic(plVoteBody($d, $world['a'], $world['g1'], [999999999])));
            assertStatus(400, plPublic(plVoteBody($d, $world['a'], $world['g1'], [$o1, $o1])));
            assertStatus(400, plPublic(plVoteBody($d, $world['a'], $world['g1'], [], ['choices' => 'alle'])));
            assertStatus(400, plPublic(plVoteBody($d, $world['a'], $world['g1'], [(string) $o1])));
            assertSame(0, plVoteCount($d['id']));
        });
    } finally {
        plDropWorld($world);
    }
});

test('poll_public: je Gruppe -> dasselbe Mitglied in zwei Gruppen stimmt zweimal', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plClearRateLimits();
            plSetMemberGroups($world['a'], [$world['g1'], $world['g2']]);
            $d = plOpenPoll($world, ['mode' => 'per_group', 'type_id' => null, 'group_ids' => [$world['g1'], $world['g2']]]);
            [$o1, $o2] = array_column($d['options'], 'id');

            assertStatus(201, plPublic(plVoteBody($d, $world['a'], $world['g1'], [$o1])));
            assertStatus(201, plPublic(plVoteBody($d, $world['a'], $world['g2'], [$o2])));
            assertSame(2, plVoteCount($d['id']));
            $detail = plApi('admin', 'GET', ['id' => $d['id']])['body']['data'];
            $g1 = array_column($detail['groups'][0]['members'], null, 'member_id');
            $g2 = array_column($detail['groups'][1]['members'], null, 'member_id');
            assertSame([$o1], $g1[$world['a']]['choices']);
            assertSame([$o2], $g2[$world['a']]['choices']);
        });
    } finally {
        plDropWorld($world);
    }
});

test('poll_public: gemeinsam -> ein Mitglied in zwei Gruppen hat nur eine Stimme', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plClearRateLimits();
            plSetMemberGroups($world['a'], [$world['g1'], $world['g2']]);
            $d = plOpenPoll($world);
            [$o1, $o2] = array_column($d['options'], 'id');

            assertStatus(201, plPublic(plVoteBody($d, $world['a'], $world['g1'], [$o1])));
            assertStatus(201, plPublic(plVoteBody($d, $world['a'], $world['g2'], [$o2])));
            assertSame(1, plVoteCount($d['id']));
        });
    } finally {
        plDropWorld($world);
    }
});

test('poll_public: Abstimmung nach dem Laden geändert -> 409 reload, keine Stimme', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plClearRateLimits();
            $d = plOpenPoll($world);
            $o1 = $d['options'][0]['id'];
            $read = plPublic(['action' => 'read', 'token' => $d['token']])['body']['data'];

            assertStatus(200, plApi('admin', 'PUT', ['id' => $d['id']], plBody($world, [
                'revision' => $d['revision'], 'title' => 'Neuer Titel',
            ])));

            $res = plPublic(plVoteBody($d, $world['a'], $world['g1'], [$o1], ['revision' => $read['revision']]));
            assertStatus(409, $res);
            assertSame(true, $res['body']['reload'] ?? null);
            assertSame(0, plVoteCount($d['id']));
            // Ohne Revision ebenso
            $none = plVoteBody($d, $world['a'], $world['g1'], [$o1]);
            unset($none['revision']);
            assertStatus(409, plPublic($none));
            assertSame(0, plVoteCount($d['id']));
        });
    } finally {
        plDropWorld($world);
    }
});

test('poll_public: abgelaufen oder abgeschlossen -> 410, Stimmen bleiben', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plClearRateLimits();
            $d = plOpenPoll($world);
            $o1 = $d['options'][0]['id'];
            plInsertVote($d['id'], $world['b'], $world['g2'], 0, [$o1]);
            $prefix = plPrefix();

            plPdo()->prepare("UPDATE {$prefix}polls SET expires_at = ? WHERE poll_id = ?")
                   ->execute([gmdate('Y-m-d H:i:s', time() - 60), $d['id']]);
            assertStatus(410, plPublic(['action' => 'read', 'token' => $d['token']]));
            assertStatus(410, plPublic(plVoteBody($d, $world['a'], $world['g1'], [$o1])));

            plPdo()->prepare("UPDATE {$prefix}polls SET expires_at = ?, status = 'closed' WHERE poll_id = ?")
                   ->execute([gmdate('Y-m-d H:i:s', time() + 3600), $d['id']]);
            assertStatus(410, plPublic(['action' => 'read', 'token' => $d['token']]));
            assertStatus(410, plPublic(plVoteBody($d, $world['a'], $world['g1'], [$o1])));
            assertSame(1, plVoteCount($d['id']));
        });
    } finally {
        plDropWorld($world);
    }
});

test('poll_public: counts nur bei visibility counts, gemeinsam alle, je Gruppe die eigene', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plClearRateLimits();
            // gemeinsam, Zwischenstände an
            $d = plOpenPoll($world, ['visibility' => 'counts']);
            [$o1, $o2] = array_column($d['options'], 'id');
            $first = plPublic(plVoteBody($d, $world['a'], $world['g1'], [$o1, $o2]));
            assertStatus(201, $first);
            assertSame([$o1 => 1, $o2 => 1], $first['body']['counts']);
            $second = plPublic(plVoteBody($d, $world['b'], $world['g2'], [$o2]));
            assertStatus(201, $second);
            assertSame([$o1 => 1, $o2 => 2], $second['body']['counts']);
            assertTrue(!str_contains($second['raw'], 'PlA'), 'Name in counts-Antwort');

            // je Gruppe: nur die eigene Gruppe zählt
            $g = plOpenPoll($world, ['visibility' => 'counts', 'mode' => 'per_group', 'type_id' => null,
                                     'group_ids' => [$world['g1'], $world['g2']]]);
            [$p1, $p2] = array_column($g['options'], 'id');
            assertStatus(201, plPublic(plVoteBody($g, $world['a'], $world['g1'], [$p1])));
            $own = plPublic(plVoteBody($g, $world['b'], $world['g2'], [$p2]));
            assertStatus(201, $own);
            assertSame([$p1 => 0, $p2 => 1], $own['body']['counts']);
        });
    } finally {
        plDropWorld($world);
    }
});

test('poll_public: Schalter aus -> 404 (lesen und abstimmen), Stimmen bleiben', function () {
    $world = plWorld();
    try {
        $d = null;
        plWithFeature(function () use (&$world, &$d) {
            plClearRateLimits();
            $d = plOpenPoll($world);
            assertStatus(201, plPublic(plVoteBody($d, $world['a'], $world['g1'], [$d['options'][0]['id']])));
        });
        // Ausdrücklich aus -- der Ausgangszustand kann auch „an“ sein (Handprüfung).
        plWithFeature(function () use (&$world, &$d) {
            $res = plPublic(['action' => 'read', 'token' => $d['token']]);
            assertStatus(404, $res);
            assertTrue(($res['body']['code'] ?? null) !== 'FEATURE_DISABLED', 'darf nicht FEATURE_DISABLED sein');
            assertStatus(404, plPublic(plVoteBody($d, $world['b'], $world['g2'], [$d['options'][0]['id']])));
            assertSame(1, plVoteCount($d['id']), 'Stimmen unverändert');
        }, '0');
    } finally {
        plDropWorld($world);
    }
});

test('poll_public: Rumpf ohne JSON-Typ oder über 16 KiB -> 400', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plClearRateLimits();
            $d = plOpenPoll($world);
            $res = plPublic(['action' => 'read', 'token' => $d['token'], 'x' => str_repeat('a', 17000)]);
            assertStatus(400, $res);
            $url = rtrim(testConfig()['base_url'], '/') . '/api/api.php?resource=poll_public';
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => ['Content-Type: text/plain'],
                CURLOPT_POSTFIELDS => json_encode(['action' => 'read', 'token' => $d['token']])]);
            curl_exec($ch);
            assertSame(400, (int) curl_getinfo($ch, CURLINFO_HTTP_CODE));
            curl_close($ch);
        });
    } finally {
        plDropWorld($world);
    }
});

test('poll_public: mehr als 30 Stimmen je Minute -> 429', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plClearRateLimits();
            $d = plOpenPoll($world);
            $body = plVoteBody($d, $world['a'], $world['g1'], [$d['options'][0]['id']]);
            for ($i = 1; $i <= 30; $i++) {
                assertStatus(201, plPublic($body), "Stimme {$i}");
            }
            assertStatus(429, plPublic($body), 'Stimme 31');
        });
    } finally {
        plClearRateLimits();
        plDropWorld($world);
    }
});

test('polls: eigene Frist beim Anlegen -> gespeichert; ungültige Fristen -> 400', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $res = plCreate($world, ['deadline' => '2031-06-10 18:00']);
            assertStatus(201, $res);
            $d = plApi('admin', 'GET', ['id' => $res['body']['id']])['body']['data'];
            assertSame('2031-06-10 16:00:00', $d['expires_at']);   // Sommerzeit: 18:00 Berlin = 16:00 UTC
            assertSame('2031-06-10 18:00', $d['deadline']);
            assertSame(false, $d['deadline_is_default']);

            // Grenze: erster Vorschlag ohne Uhrzeit -> bis zum Ende dieses Tages (2031-06-13 00:00 Berlin)
            assertStatus(201, plCreate($world, ['deadline' => '2031-06-13 00:00']));
            foreach (['2031-06-13 00:01' => 'nach dem ersten', '2020-01-01 10:00' => 'Vergangenheit', 'bald' => 'Format'] as $bad => $why) {
                $over = plApi('admin', 'POST', [], plBody($world, ['deadline' => $bad]));
                if (isset($over['body']['id'])) {
                    $world['polls'][] = (int) $over['body']['id'];
                }
                assertStatus(400, $over, $why);
            }
            // Leer = Standard
            $empty = plOpenPoll($world, ['deadline' => '']);
            assertSame('2031-06-11 22:00:00', $empty['expires_at']);
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls: PUT berechnet die Standardfrist neu, eine gewählte Frist bleibt gültig geprüft', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $d = plOpenPoll($world, ['deadline' => '2031-06-10 18:00']);
            // Frist nach dem neuen ersten Vorschlag -> 400
            $late = plApi('admin', 'PUT', ['id' => $d['id']], plBody($world, [
                'revision' => $d['revision'], 'deadline' => '2031-06-10 18:00', 'options' => [['date' => '2031-06-09']],
            ]));
            assertStatus(400, $late);
            // ohne Frist: Standard nach den neuen Vorschlägen
            $put = plApi('admin', 'PUT', ['id' => $d['id']], plBody($world, [
                'revision' => $d['revision'], 'options' => [['date' => '2031-06-09']],
            ]));
            assertStatus(200, $put);
            $n = plApi('admin', 'GET', ['id' => $d['id']])['body']['data'];
            assertSame('2031-06-08 22:00:00', $n['expires_at']);
            assertSame(true, $n['deadline_is_default']);
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls: action deadline ändert die Frist auch nach Stimmen und öffnet Beendete wieder', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plClearRateLimits();
            $d = plOpenPoll($world);
            $id = $d['id'];
            plInsertVote($id, $world['a'], $world['g1'], 0, [$d['options'][0]['id']]);
            $prefix = plPrefix();

            // Verlängern trotz Stimme (PUT wäre POLL_LOCKED)
            assertStatus(409, plApi('admin', 'PUT', ['id' => $id], plBody($world, ['revision' => $d['revision']])));
            $res = plApi('admin', 'POST', ['id' => $id], ['action' => 'deadline', 'deadline' => '2031-06-12 12:00']);
            assertStatus(200, $res);
            assertSame('2031-06-12 10:00:00', $res['body']['expires_at']);
            $n = plApi('admin', 'GET', ['id' => $id])['body']['data'];
            assertSame('2031-06-12 12:00', $n['deadline']);
            assertSame(false, $n['deadline_is_default']);
            assertSame($d['revision'], $n['revision'], 'Revision unberührt: wartende Abstimmende bleiben gültig');

            // Leer = zurück zum Standard
            assertStatus(200, plApi('admin', 'POST', ['id' => $id], ['action' => 'deadline', 'deadline' => null]));
            assertSame('2031-06-11 22:00:00', plApi('admin', 'GET', ['id' => $id])['body']['data']['expires_at']);

            // Ungültig -> 400, Frist unverändert
            assertStatus(400, plApi('admin', 'POST', ['id' => $id], ['action' => 'deadline', 'deadline' => '2031-06-13 00:01']));
            assertStatus(400, plApi('admin', 'POST', ['id' => $id], ['action' => 'deadline', 'deadline' => '2020-01-01 10:00']));
            assertSame('2031-06-11 22:00:00', plApi('admin', 'GET', ['id' => $id])['body']['data']['expires_at']);

            // Beendet -> mit neuer Frist wieder offen
            plPdo()->prepare("UPDATE {$prefix}polls SET expires_at = ? WHERE poll_id = ?")
                   ->execute([gmdate('Y-m-d H:i:s', time() - 60), $id]);
            assertSame('ended', plApi('admin', 'GET', ['id' => $id])['body']['data']['state']);
            assertStatus(200, plApi('admin', 'POST', ['id' => $id], ['action' => 'deadline', 'deadline' => '2031-06-12 12:00']));
            assertSame('open', plApi('admin', 'GET', ['id' => $id])['body']['data']['state']);

            // Abgeschlossen -> 409, unbekannt -> 404, Rolle user -> 403
            plPdo()->prepare("UPDATE {$prefix}polls SET status = 'closed' WHERE poll_id = ?")->execute([$id]);
            $closed = plApi('admin', 'POST', ['id' => $id], ['action' => 'deadline', 'deadline' => '2031-06-12 12:00']);
            assertStatus(409, $closed);
            assertSame('POLL_CLOSED', $closed['body']['code'] ?? null);
            assertStatus(404, plApi('admin', 'POST', ['id' => 999999999], ['action' => 'deadline', 'deadline' => '2031-06-12 12:00']));
            assertStatus(403, plApi('user', 'POST', ['id' => $id], ['action' => 'deadline', 'deadline' => '2031-06-12 12:00']));
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls: Vorschläge, die schon vorbei sind -> 400 bei POST und PUT', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $past = ['options' => [['date' => '2020-01-01']]];
            $res = plApi('admin', 'POST', [], plBody($world, $past));
            if (isset($res['body']['id'])) {
                $world['polls'][] = (int) $res['body']['id'];
            }
            assertStatus(400, $res);
            assertSame('Der erste Terminvorschlag liegt schon in der Vergangenheit.', $res['body']['message']);

            $d = plOpenPoll($world);
            $put = plApi('admin', 'PUT', ['id' => $d['id']], plBody($world, $past + ['revision' => $d['revision']]));
            assertStatus(400, $put);
            assertSame('Der erste Terminvorschlag liegt schon in der Vergangenheit.', $put['body']['message']);
        });
    } finally {
        plDropWorld($world);
    }
});

// ---- Abschluss und Übernahme in Termine ---------------------------------------

/** Terminart nur für die eine Gruppe, mit Rückmeldung; Name trägt das Suffix (Aufräumen). */
function plSingleGroupType(array $world, int $groupId, string $label, int $responses = 1): int
{
    $res = apiRequest('POST', 'appointment_types', ['token' => apiToken('admin'), 'body' => [
        'type_name' => "PL {$label} {$world['suffix']}", 'is_default' => 0, 'color' => '#667eea',
        'group_ids' => [$groupId], 'responses_enabled' => $responses,
    ]]);
    assertStatus(201, $res);

    return (int) $res['body']['id'];
}

function plSetTypeResponses(int $typeId, int $enabled): void
{
    assertStatus(200, apiRequest('PUT', 'appointment_types', [
        'token' => apiToken('admin'), 'query' => ['id' => $typeId], 'body' => ['responses_enabled' => $enabled],
    ]));
}

function plClose(int $pollId, array $items, bool $take = false, string $role = 'admin'): array
{
    return plApi($role, 'POST', ['id' => $pollId], ['action' => 'close', 'take_responses' => $take, 'items' => $items]);
}

function plPreview(int $pollId, array $items): array
{
    return plApi('admin', 'GET', ['id' => $pollId, 'preview' => 'close', 'items' => json_encode($items)]);
}

/** @return array<int, string> member_id => status der Rückmeldungen eines Termins */
function plResponses(int $apptId): array
{
    $stmt = plPdo()->prepare('SELECT member_id, status FROM ' . plPrefix() . 'appointment_responses WHERE appointment_id = ? ORDER BY member_id');
    $stmt->execute([$apptId]);
    $out = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $out[(int) $row['member_id']] = $row['status'];
    }

    return $out;
}

function plAppointment(int $apptId): array
{
    $stmt = plPdo()->prepare('SELECT * FROM ' . plPrefix() . 'appointments WHERE appointment_id = ?');
    $stmt->execute([$apptId]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

function plCountLike(string $table, string $column, string $like): int
{
    $stmt = plPdo()->prepare('SELECT COUNT(*) FROM ' . plPrefix() . "{$table} WHERE {$column} LIKE ?");
    $stmt->execute([$like]);

    return (int) $stmt->fetchColumn();
}

test('polls close: gemeinsam ohne Zusagen -> 1 Termin, keine Rückmeldung, Abstimmung abgeschlossen', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $d = plOpenPoll($world);
            [$untimed, $timed] = $d['options'];
            plInsertVote($d['id'], $world['a'], $world['g1'], 0, [$timed['id']]);

            $res = plClose($d['id'], [['group_id' => null, 'option_id' => $timed['id'], 'type_id' => $world['type'],
                                       'title' => 'PL-Probe', 'location' => 'Saal']]);
            assertStatus(201, $res);
            assertSame(1, count($res['body']['appointments']));
            $apptId = $res['body']['appointments'][0]['appointment_id'];
            assertSame(null, $res['body']['appointments'][0]['group_id']);

            $appt = plAppointment($apptId);
            assertSame('PL-Probe', $appt['title']);
            assertSame('2031-06-14', $appt['date']);
            assertSame('19:30', substr($appt['start_time'], 0, 5));
            assertSame('21:00', substr((string) $appt['end_time'], 0, 5));
            assertSame('Saal', $appt['location']);
            assertSame($world['type'], (int) $appt['type_id']);
            assertSame([], plResponses($apptId));

            $detail = plApi('admin', 'GET', ['id' => $d['id']])['body']['data'];
            assertSame('closed', $detail['status']);
            assertSame([['appointment_id' => $apptId, 'group_id' => null, 'option_id' => $timed['id']]], $detail['appointments']);
            $closedAt = plPdo()->query('SELECT closed_at FROM ' . plPrefix() . "polls WHERE poll_id = {$d['id']}")->fetchColumn();
            assertTrue($closedAt !== null, 'closed_at gesetzt');

            // Zweiter Abschluss -> 409, kein weiterer Termin
            $again = plClose($d['id'], [['group_id' => null, 'option_id' => $untimed['id'], 'type_id' => $world['type'],
                                         'title' => 'PL-Probe', 'start_time' => '18:00']]);
            assertStatus(409, $again);
            assertSame(1, plCountLike('appointments', 'title', 'PL-Probe'));
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls close: gemeinsam mit Zusagen -> nur Ankreuzer der gewählten Option als yes', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plSetTypeResponses($world['type'], 1);
            $d = plOpenPoll($world);
            [$untimed, $timed] = $d['options'];
            plInsertVote($d['id'], $world['a'], $world['g1'], 0, [$timed['id']]);
            plInsertVote($d['id'], $world['b'], $world['g2'], 0, [$untimed['id']]);

            $res = plClose($d['id'], [['group_id' => null, 'option_id' => $timed['id'], 'type_id' => $world['type'],
                                       'title' => 'PL-Probe']], true);
            assertStatus(201, $res);
            $apptId = $res['body']['appointments'][0]['appointment_id'];
            assertSame([$world['a'] => 'yes'], plResponses($apptId));
            $row = plPdo()->query('SELECT status_changed_at, updated_at FROM ' . plPrefix() . "appointment_responses WHERE appointment_id = {$apptId}")
                          ->fetch(PDO::FETCH_ASSOC);
            assertTrue($row['status_changed_at'] !== null && $row['updated_at'] !== null, 'Zeitstempel gesetzt');
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls close: Zusagen bei Terminart ohne Rückmeldung -> 400, nichts angelegt', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $d = plOpenPoll($world);
            $item = ['group_id' => null, 'option_id' => $d['options'][1]['id'], 'type_id' => $world['type'], 'title' => 'PL-Probe'];
            assertSame(false, plPreview($d['id'], [$item])['body']['data']['items'][0]['responses_possible']);
            $res = plClose($d['id'], [$item], true);
            assertStatus(400, $res);
            assertSame(0, plCountLike('appointments', 'title', 'PL-Probe'));
            assertSame('open', plApi('admin', 'GET', ['id' => $d['id']])['body']['data']['status']);
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls close: gemeinsam -> fremde Terminart, Gruppe oder zwei Einträge -> 400', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $d = plOpenPoll($world);
            $o = $d['options'][1]['id'];
            $base = ['group_id' => null, 'option_id' => $o, 'type_id' => $world['type'], 'title' => 'PL-Probe'];
            assertStatus(400, plClose($d['id'], [array_merge($base, ['type_id' => $world['typeEmpty']])]), 'fremde Terminart');
            assertStatus(400, plClose($d['id'], [array_merge($base, ['group_id' => $world['g1']])]), 'mit Gruppe');
            assertStatus(400, plClose($d['id'], [$base, $base]), 'zwei Einträge');
            assertStatus(400, plClose($d['id'], []), 'leer');
            assertStatus(400, plClose($d['id'], [array_merge($base, ['option_id' => 999999999])]), 'fremder Vorschlag');
            assertStatus(400, plApi('admin', 'POST', ['id' => $d['id']], ['action' => 'nope']), 'unbekannte Aktion');
            assertStatus(400, plApi('admin', 'GET', ['id' => $d['id'], 'preview' => 'close', 'items' => 'kein json']), 'Vorschau ohne JSON');
            assertSame(0, plCountLike('appointments', 'title', 'PL-Probe'));
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls close: je Gruppe mit eigener Terminart -> 2 Termine, Zusagen nur aus der eigenen Gruppe', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $t1 = plSingleGroupType($world, $world['g1'], 'G1');
            $t2 = plSingleGroupType($world, $world['g2'], 'G2');
            plSetMemberGroups($world['b'], [$world['g1'], $world['g2']]);   // B in beiden, stimmt nur in G2
            $d = plOpenPoll($world, ['mode' => 'per_group', 'type_id' => null, 'group_ids' => [$world['g1'], $world['g2']]]);
            $o = $d['options'][1]['id'];
            plInsertVote($d['id'], $world['a'], $world['g1'], $world['g1'], [$o]);
            plInsertVote($d['id'], $world['b'], $world['g2'], $world['g2'], [$o]);

            $preview = plPreview($d['id'], [['group_id' => $world['g1'], 'option_id' => $o, 'type_id' => null]]);
            assertStatus(200, $preview);
            $p = $preview['body']['data']['items'][0];
            assertSame([['id' => $t1, 'name' => "PL G1 {$world['suffix']}"]], $p['type_choices'], 'nur Terminart genau dieser Gruppe');
            assertSame([$world['a']], array_column($p['expected_yes'], 'member_id'), 'ohne Terminart: Erwartete der Gruppe');

            $res = plClose($d['id'], [
                ['group_id' => $world['g1'], 'option_id' => $o, 'type_id' => $t1, 'title' => 'PL-G1'],
                ['group_id' => $world['g2'], 'option_id' => $o, 'type_id' => $t2, 'title' => 'PL-G2'],
            ], true);
            assertStatus(201, $res);
            $byGroup = array_column($res['body']['appointments'], 'appointment_id', 'group_id');
            assertSame(2, count($byGroup));
            assertSame([$world['a'] => 'yes'], plResponses($byGroup[$world['g1']]), 'G1: nur A, nicht B');
            assertSame([$world['b'] => 'yes'], plResponses($byGroup[$world['g2']]));
            assertSame($t1, (int) plAppointment($byGroup[$world['g1']])['type_id']);
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls close: je Gruppe -> Terminart mit zwei Gruppen, fremde oder doppelte Gruppe -> 400', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $t1 = plSingleGroupType($world, $world['g1'], 'G1');
            $d = plOpenPoll($world, ['mode' => 'per_group', 'type_id' => null, 'group_ids' => [$world['g1']]]);
            $o = $d['options'][1]['id'];
            $base = ['group_id' => $world['g1'], 'option_id' => $o, 'type_id' => $t1, 'title' => 'PL-G1'];
            assertStatus(400, plClose($d['id'], [array_merge($base, ['type_id' => $world['type']])]), 'Terminart für zwei Gruppen');
            assertStatus(400, plClose($d['id'], [array_merge($base, ['group_id' => $world['g2']])]), 'Gruppe nicht in der Abstimmung');
            assertStatus(400, plClose($d['id'], [array_merge($base, ['group_id' => null])]), 'ohne Gruppe');
            assertStatus(400, plClose($d['id'], [$base, $base]), 'doppelt');
            assertStatus(400, plClose($d['id'], [array_merge($base, ['type_id' => null])]), 'weder Terminart noch neue');
            assertSame(0, plCountLike('appointments', 'title', 'PL-G1'));
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls close: new_type legt Terminart mit genau dieser Gruppe an, Rückmeldung nach take_responses', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $d = plOpenPoll($world, ['mode' => 'per_group', 'type_id' => null, 'group_ids' => [$world['g1'], $world['g2']]]);
            $o = $d['options'][1]['id'];
            plInsertVote($d['id'], $world['a'], $world['g1'], $world['g1'], [$o]);

            // Manager darf keine Terminart anlegen (wie POST appointment_types)
            $name = "PL neu {$world['suffix']}";
            assertStatus(403, plClose($d['id'], [['group_id' => $world['g1'], 'option_id' => $o,
                'new_type' => ['type_name' => $name], 'title' => 'PL-G1']], true, 'manager'));
            assertStatus(400, plClose($d['id'], [['group_id' => $world['g1'], 'option_id' => $o,
                'new_type' => ['type_name' => '   '], 'title' => 'PL-G1']], true));
            assertSame(0, plCountLike('appointment_types', 'type_name', $name));

            $res = plClose($d['id'], [['group_id' => $world['g1'], 'option_id' => $o,
                'new_type' => ['type_name' => $name], 'title' => 'PL-G1']], true);
            assertStatus(201, $res);
            $appt = plAppointment($res['body']['appointments'][0]['appointment_id']);
            $type = plPdo()->query('SELECT * FROM ' . plPrefix() . "appointment_types WHERE type_id = {$appt['type_id']}")->fetch(PDO::FETCH_ASSOC);
            assertSame($name, $type['type_name']);
            assertSame(1, (int) $type['responses_enabled']);
            assertSame(0, (int) $type['is_default']);
            $groups = plPdo()->query('SELECT group_id FROM ' . plPrefix() . "appointment_type_groups WHERE type_id = {$appt['type_id']}")
                             ->fetchAll(PDO::FETCH_COLUMN);
            assertSame([$world['g1']], array_map('intval', $groups));
            assertSame([$world['a'] => 'yes'], plResponses((int) $appt['appointment_id']));
            assertSame(1, count($res['body']['appointments']), 'G2 ausgelassen -> kein Termin');
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls close: new_type ohne take_responses -> Terminart ohne Rückmeldung', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $d = plOpenPoll($world, ['mode' => 'per_group', 'type_id' => null, 'group_ids' => [$world['g1']]]);
            $name = "PL neu {$world['suffix']}";
            $res = plClose($d['id'], [['group_id' => $world['g1'], 'option_id' => $d['options'][1]['id'],
                'new_type' => ['type_name' => $name], 'title' => 'PL-G1']]);
            assertStatus(201, $res);
            $appt = plAppointment($res['body']['appointments'][0]['appointment_id']);
            $enabled = plPdo()->query('SELECT responses_enabled FROM ' . plPrefix() . "appointment_types WHERE type_id = {$appt['type_id']}")->fetchColumn();
            assertSame(0, (int) $enabled);
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls close: Dublette zu bestehendem Termin -> 409, kein Termin und keine neue Terminart', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $t2 = plSingleGroupType($world, $world['g2'], 'G2');
            $existing = apiRequest('POST', 'appointments', ['token' => apiToken('admin'), 'body' => [
                'title' => 'PL-Bestand', 'date' => '2031-06-14', 'start_time' => '19:30', 'type_id' => $t2,
            ]]);
            assertStatus(201, $existing);
            $world['appts'][] = (int) $existing['body']['id'];

            $d = plOpenPoll($world, ['mode' => 'per_group', 'type_id' => null, 'group_ids' => [$world['g1'], $world['g2']]]);
            $o = $d['options'][1]['id'];

            $preview = plPreview($d['id'], [['group_id' => $world['g2'], 'option_id' => $o, 'type_id' => $t2]]);
            assertStatus(200, $preview);
            assertSame(1, count($preview['body']['data']['items'][0]['conflicts']));

            $name = "PL neu {$world['suffix']}";
            $res = plClose($d['id'], [
                ['group_id' => $world['g1'], 'option_id' => $o, 'new_type' => ['type_name' => $name], 'title' => 'PL-G1'],
                ['group_id' => $world['g2'], 'option_id' => $o, 'type_id' => $t2, 'title' => 'PL-G2'],
            ]);
            assertStatus(409, $res);
            assertSame(1, count($res['body']['conflicts']));
            assertSame($world['g2'], $res['body']['conflicts'][0]['group_id']);
            assertSame(0, plCountLike('appointments', 'title', 'PL-G_'));
            assertSame(0, plCountLike('appointment_types', 'type_name', $name));
            assertSame('open', plApi('admin', 'GET', ['id' => $d['id']])['body']['data']['status']);
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls close: Vorschlag ohne Uhrzeit -> 400 ohne start_time, 201 mit', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $d = plOpenPoll($world);
            $untimed = $d['options'][0];
            assertSame(null, $untimed['start_time']);
            $item = ['group_id' => null, 'option_id' => $untimed['id'], 'type_id' => $world['type'], 'title' => 'PL-Probe'];

            $preview = plPreview($d['id'], [$item]);
            assertStatus(200, $preview);
            assertSame(true, $preview['body']['data']['items'][0]['needs_start_time']);
            assertSame(null, $preview['body']['data']['items'][0]['conflicts']);

            assertStatus(400, plClose($d['id'], [$item]));
            assertSame(0, plCountLike('appointments', 'title', 'PL-Probe'));

            $res = plClose($d['id'], [$item + ['start_time' => '18:15']]);
            assertStatus(201, $res);
            $appt = plAppointment($res['body']['appointments'][0]['appointment_id']);
            assertSame('2031-06-12', $appt['date']);
            assertSame('18:15', substr($appt['start_time'], 0, 5));
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls close: Mitglied nach der Stimme aus der Gruppe -> Vorschau not_expected, keine Zusage', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plSetTypeResponses($world['type'], 1);
            $d = plOpenPoll($world);
            $o = $d['options'][1]['id'];
            plInsertVote($d['id'], $world['a'], $world['g1'], 0, [$o]);
            plInsertVote($d['id'], $world['b'], $world['g2'], 0, [$o]);
            plSetMemberGroups($world['a'], []);

            $item = ['group_id' => null, 'option_id' => $o, 'type_id' => $world['type'], 'title' => 'PL-Probe'];
            $preview = plPreview($d['id'], [$item]);
            assertStatus(200, $preview);
            $p = $preview['body']['data']['items'][0];
            assertSame([$world['b']], array_column($p['expected_yes'], 'member_id'));
            assertSame([$world['a']], array_column($p['not_expected'], 'member_id'));
            assertSame(['member_id', 'name', 'surname'], array_keys($p['not_expected'][0]));
            assertSame(true, $p['responses_possible']);
            assertSame([], $p['conflicts']);
            assertSame(false, $p['needs_start_time']);

            $res = plClose($d['id'], [$item], true);
            assertStatus(201, $res);
            assertSame([$world['b'] => 'yes'], plResponses($res['body']['appointments'][0]['appointment_id']));
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls close: danach vote -> 410, PUT -> 409, Vorschau -> 409', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plClearRateLimits();
            $d = plOpenPoll($world);
            $o = $d['options'][1]['id'];
            $item = ['group_id' => null, 'option_id' => $o, 'type_id' => $world['type'], 'title' => 'PL-Probe'];
            assertStatus(201, plClose($d['id'], [$item]));
            assertStatus(410, plPublic(plVoteBody($d, $world['a'], $world['g1'], [$o])));
            assertStatus(409, plApi('admin', 'PUT', ['id' => $d['id']], plBody($world, ['revision' => $d['revision']])));
            assertStatus(409, plPreview($d['id'], [$item]));
        });
    } finally {
        plDropWorld($world);
    }
});

test('polls close: je Gruppe mit langem Titel und langem Gruppennamen -> Fallback-Titel auf 200 Zeichen gekürzt', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            plPdo()->prepare('UPDATE ' . plPrefix() . 'member_groups SET group_name = ? WHERE group_id = ?')
                   ->execute(['PL1 ' . str_repeat('g', 70) . " {$world['suffix']}", $world['g1']]);
            $t1 = plSingleGroupType($world, $world['g1'], 'G1');
            $d = plOpenPoll($world, ['mode' => 'per_group', 'title' => str_repeat('t', 120), 'type_id' => null, 'group_ids' => [$world['g1']]]);
            $o = $d['options'][1]['id'];
            $item = ['group_id' => $world['g1'], 'option_id' => $o, 'type_id' => $t1];
            assertStatus(200, plPreview($d['id'], [$item]), 'Vorschau ohne Titel');
            $res = plClose($d['id'], [$item]);
            assertStatus(201, $res);
            $appt = plAppointment((int) $res['body']['appointments'][0]['appointment_id']);
            $len = mb_strlen((string) $appt['title'], 'UTF-8');
            assertTrue($len > 0 && $len <= 200, "Titel hat {$len} Zeichen");
        });
    } finally {
        plDropWorld($world);
    }
});

test('Aufraeumen polls_api: keine Testreste', function () {
    $prefix = plPrefix();
    $stmt = plPdo()->query("SELECT COUNT(*) FROM {$prefix}polls WHERE title IN ('Probenwochenende', 'Neuer Titel')");
    assertSame(0, (int) $stmt->fetchColumn(), 'Abstimmungen aus den Tests übrig');
    $stmt = plPdo()->query("SELECT COUNT(*) FROM {$prefix}member_groups WHERE group_name LIKE 'PL% %'");
    assertSame(0, (int) $stmt->fetchColumn(), 'Testgruppen übrig');
    $stmt = plPdo()->query("SELECT COUNT(*) FROM {$prefix}appointment_types WHERE type_name LIKE 'PL %'");
    assertSame(0, (int) $stmt->fetchColumn(), 'Test-Terminarten übrig');
    $stmt = plPdo()->query("SELECT COUNT(*) FROM {$prefix}appointments WHERE title LIKE 'PL-%'");
    assertSame(0, (int) $stmt->fetchColumn(), 'Testtermine übrig');
});

test('polls: Detail offen hat share (FI-28), beendet nicht, Liste nie', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $res = plCreate($world);
            assertStatus(201, $res);
            $id    = (int) $res['body']['id'];
            $token = (string) $res['body']['token'];

            $d = plApi('admin', 'GET', ['id' => $id])['body']['data'];
            assertTrue(is_array($d['share'] ?? null), 'share fehlt bei offener Abstimmung');
            assertTrue(str_ends_with($d['share']['url'], '/abstimmung.html#' . $token), 'URL: ' . $d['share']['url']);
            assertSame("Abstimmung: Probenwochenende\nBitte bis einschließlich Mi, 11.06. abstimmen:\n" . $d['share']['url'],
                $d['share']['text']);

            $list = plApi('admin', 'GET')['body']['data']['polls'];
            foreach ($list as $p) {
                assertTrue(!array_key_exists('share', $p), 'Liste ohne share');
            }

            $prefix = plPrefix();
            plPdo()->prepare("UPDATE {$prefix}polls SET expires_at = ? WHERE poll_id = ?")
                   ->execute([gmdate('Y-m-d H:i:s', time() - 3600), $id]);
            $ended = plApi('admin', 'GET', ['id' => $id])['body']['data'];
            assertSame('ended', $ended['state']);
            assertTrue(!array_key_exists('share', $ended), 'Beendete Abstimmung ohne share');
        });
    } finally {
        plDropWorld($world);
    }
});
