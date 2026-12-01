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
    $world  = ['g1' => 0, 'g2' => 0, 'type' => 0, 'typeEmpty' => 0, 'a' => 0, 'b' => 0, 'polls' => []];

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
    $admin = apiToken('admin');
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

test('polls: gemeinsam anlegen -> 201, Gruppen der Terminart eingefroren, Token 64 Hex', function () {
    $world = plWorld();
    try {
        plWithFeature(function () use (&$world) {
            $res = plCreate($world);
            assertStatus(201, $res);
            assertTrue((bool) preg_match('/^[0-9a-f]{64}$/', (string) $res['body']['token']), 'Token: ' . $res['raw']);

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
            // Ablauf: Mitternacht Berlin nach 2031-06-14 = 2031-06-14 22:00 UTC (Sommerzeit)
            assertSame('2031-06-14 22:00:00', $d['expires_at']);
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
            assertSame('2031-07-01 22:00:00', $n['expires_at']);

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

test('Aufraeumen polls_api: keine Testreste', function () {
    $prefix = plPrefix();
    $stmt = plPdo()->query("SELECT COUNT(*) FROM {$prefix}polls WHERE title IN ('Probenwochenende', 'Neuer Titel')");
    assertSame(0, (int) $stmt->fetchColumn(), 'Abstimmungen aus den Tests übrig');
    $stmt = plPdo()->query("SELECT COUNT(*) FROM {$prefix}member_groups WHERE group_name LIKE 'PL% %'");
    assertSame(0, (int) $stmt->fetchColumn(), 'Testgruppen übrig');
});
