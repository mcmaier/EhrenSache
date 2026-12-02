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
 * Terminabstimmung (FI-26), Ressource `my_polls`: angemeldete Mitglieder sehen die
 * offenen Abstimmungen ihrer Gruppen und stimmen ohne Namenseingabe ab.
 *
 * Das Testkonto `user` ist mit einem Mitglied verknüpft; es wird je Test über die
 * Datenbank einer Testgruppe zugeordnet und am Ende wieder herausgenommen. Alles, was
 * die Suite anlegt, wird gelöscht. Der Schalter polls_enabled wird je Test gesetzt
 * und zurückgestellt.
 */
declare(strict_types=1);

require_once __DIR__ . '/../lib/api.php';
require_once __DIR__ . '/../../private/helpers/config_reader.php';
require_once __DIR__ . '/../../private/helpers/poll_schema.php';

if (!extension_loaded('curl')) {
    return;
}

function mpPdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $db  = configWithDefaults(readConfigFile(__DIR__ . '/../../private/config/config.php'))['db'];
        $pdo = new PDO(
            'mysql:host=' . $db['host'] . ';dbname=' . $db['name'] . ';charset=utf8mb4',
            $db['user'],
            $db['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    return $pdo;
}

function mpPrefix(): string
{
    return configWithDefaults(readConfigFile(__DIR__ . '/../../private/config/config.php'))['db']['prefix'];
}

pollsMigrate(mpPdo(), mpPrefix());

function mpSetting(string $key, ?string $value = null): string
{
    if ($value !== null) {
        assertStatus(200, apiRequest('PUT', 'settings', [
            'token' => apiToken('admin'),
            'body'  => ['setting_key' => $key, 'setting_value' => $value],
        ]), "Einstellung {$key} nicht gesetzt");

        return $value;
    }
    $res = apiRequest('GET', 'settings', ['token' => apiToken('admin')]);
    assertStatus(200, $res);
    foreach ($res['body']['settings'] as $row) {
        if ($row['setting_key'] === $key) {
            return (string) $row['setting_value'];
        }
    }
    throw new RuntimeException("Einstellung {$key} nicht gefunden");
}

/** Führt $fn mit eingeschaltetem (oder $value) polls_enabled aus und stellt den Schalter zurück. */
function mpWithFeature(callable $fn, string $value = '1'): void
{
    $vorher = mpSetting('polls_enabled');
    mpSetting('polls_enabled', $value);
    try {
        $fn();
    } finally {
        mpSetting('polls_enabled', $vorher);
    }
}

/** Zwei Gruppen und eine Terminart mit beiden. */
function mpWorld(): array
{
    $suffix = uniqid();
    $admin  = apiToken('admin');
    $world  = ['g1' => 0, 'g2' => 0, 'type' => 0, 'polls' => [], 'suffix' => $suffix];
    foreach (['g1', 'g2'] as $i => $key) {
        $res = apiRequest('POST', 'member_groups', ['token' => $admin, 'body' => ['group_name' => 'MP' . ($i + 1) . " {$suffix}"]]);
        assertStatus(201, $res);
        $world[$key] = (int) $res['body']['id'];
    }
    $type = apiRequest('POST', 'appointment_types', ['token' => $admin, 'body' => [
        'type_name' => "MP {$suffix}", 'is_default' => 0, 'color' => '#667eea',
        'group_ids' => [$world['g1'], $world['g2']],
    ]]);
    assertStatus(201, $type);
    $world['type'] = (int) $type['body']['id'];

    return $world;
}

function mpDropWorld(array $world): void
{
    $admin = apiToken('admin');
    // Direkt in der Datenbank: Der Schalter ist hier schon zurückgestellt, die API würde sperren.
    foreach ($world['polls'] as $pollId) {
        mpPdo()->prepare('DELETE FROM ' . mpPrefix() . 'polls WHERE poll_id = ?')->execute([$pollId]);
    }
    if ($world['type']) {
        apiRequest('DELETE', 'appointment_types', ['token' => $admin, 'query' => ['id' => $world['type']]]);
    }
    foreach (['g1', 'g2'] as $key) {
        if ($world[$key]) {
            apiRequest('DELETE', 'member_groups', ['token' => $admin, 'query' => ['id' => $world[$key]]]);
        }
    }
}

/** Legt eine Abstimmung an (Standard: gemeinsam, ohne Zahlen) und merkt die id zum Aufräumen. */
function mpCreate(array &$world, array $over = []): array
{
    $res = apiRequest('POST', 'polls', ['token' => apiToken('admin'), 'body' => array_merge([
        'title'       => 'Probenwochenende',
        'description' => 'Wann passt es?',
        'options'     => [
            ['date' => '2031-06-14', 'start_time' => '19:30', 'end_time' => '21:00'],
            ['date' => '2031-06-12', 'start_time' => null, 'end_time' => null],
        ],
        'mode'        => 'joint',
        'type_id'     => $world['type'],
        'visibility'  => 'none',
    ], $over)]);
    if (isset($res['body']['id'])) {
        $world['polls'][] = (int) $res['body']['id'];
    }

    return $res;
}

function mpApi(string $method, ?array $body = null, string $role = 'user'): array
{
    $opts = ['token' => apiToken($role)];
    if ($body !== null) {
        $opts['body'] = $body;
    }

    return apiRequest($method, 'my_polls', $opts);
}

function mpAssign(int $memberId, int $groupId): void
{
    mpPdo()->prepare('INSERT INTO ' . mpPrefix() . 'member_group_assignments (member_id, group_id) VALUES (?, ?)')
           ->execute([$memberId, $groupId]);
}

function mpUnassign(int $memberId, int $groupId): void
{
    mpPdo()->prepare('DELETE FROM ' . mpPrefix() . 'member_group_assignments WHERE member_id = ? AND group_id = ?')
           ->execute([$memberId, $groupId]);
}

function mpToken(int $pollId): string
{
    $stmt = mpPdo()->prepare('SELECT token FROM ' . mpPrefix() . 'polls WHERE poll_id = ?');
    $stmt->execute([$pollId]);

    return (string) $stmt->fetchColumn();
}

function mpVoteRows(int $pollId, int $memberId): int
{
    $stmt = mpPdo()->prepare('SELECT COUNT(*) FROM ' . mpPrefix() . 'poll_votes WHERE poll_id = ? AND member_id = ?');
    $stmt->execute([$pollId, $memberId]);

    return (int) $stmt->fetchColumn();
}

/** @return list<array> Einträge für eine Abstimmung aus GET my_polls */
function mpEntries(int $pollId): array
{
    $res = mpApi('GET');
    assertStatus(200, $res);

    return array_values(array_filter($res['body']['data'], static fn(array $e): bool => $e['poll_id'] === $pollId));
}

/** Rumpf für POST per_group-Abstimmungen über die Verwaltungs-API. */
function mpPerGroup(array $groupIds, array $over = []): array
{
    return array_merge(['mode' => 'per_group', 'type_id' => null, 'group_ids' => $groupIds], $over);
}

/**
 * Rahmen: Welt, Testmitglied, eingeschaltete Funktion, Aufräumen auch bei Fehlern.
 * $fn erhält Welt, die member_id des Testkontos und eine Funktion, die das Konto einer Gruppe zuordnet.
 */
function mpWith(callable $fn): void
{
    $memberId = apiMemberId('user');
    if ($memberId === null) {
        throw new RuntimeException("Testkonto 'user' ohne verknüpftes Mitglied");
    }
    $world    = mpWorld();
    $assigned = [];
    $assign   = static function (int $groupId) use ($memberId, &$assigned): void {
        mpAssign($memberId, $groupId);
        $assigned[] = $groupId;
    };
    try {
        mpWithFeature(function () use ($fn, &$world, $memberId, $assign) {
            $fn($world, $memberId, $assign);
        });
    } finally {
        foreach ($assigned as $groupId) {
            mpUnassign($memberId, $groupId);
        }
        mpDropWorld($world);
    }
}

test('my_polls: Mitglied der Gruppe sieht die offene Abstimmung, ohne Token', function () {
    mpWith(function (array &$world, int $memberId, callable $assign) {
        $assign($world['g1']);
        $res = mpCreate($world, ['title' => 'Sichtbar']);
        assertStatus(201, $res);
        $pollId = (int) $res['body']['id'];

        $entries = mpEntries($pollId);
        assertSame(1, count($entries));
        $e = $entries[0];
        assertSame('Sichtbar', $e['title']);
        assertSame(null, $e['group_id'], 'joint: keine Gruppe');
        assertSame(null, $e['group_name']);
        assertSame(null, $e['my_choices']);
        assertTrue(!isset($e['counts']), 'keine Zahlen ohne Stimme');
        assertSame(2, count($e['options']));
        assertTrue(is_string($e['revision']) && $e['revision'] !== '');
        assertTrue(!str_contains(mpApi('GET')['raw'], mpToken($pollId)), 'kein Token in der Antwort');
        assertTrue(!str_contains(json_encode($e), 'token'), 'kein token-Feld');
    });
});

test('my_polls: Abstimmung einer fremden Gruppe bleibt unsichtbar', function () {
    mpWith(function (array &$world, int $memberId, callable $assign) {
        $assign($world['g1']);
        $res = mpCreate($world, mpPerGroup([$world['g2']]));
        assertStatus(201, $res);
        assertSame([], mpEntries((int) $res['body']['id']));
    });
});

test('my_polls: per_group mit zwei Gruppen ergibt zwei Einträge', function () {
    mpWith(function (array &$world, int $memberId, callable $assign) {
        $assign($world['g1']);
        $assign($world['g2']);
        $res = mpCreate($world, mpPerGroup([$world['g1'], $world['g2']]));
        assertStatus(201, $res);
        $entries = mpEntries((int) $res['body']['id']);
        assertSame(2, count($entries));
        $ids = array_column($entries, 'group_id');
        sort($ids);
        assertSame([$world['g1'], $world['g2']], $ids);
        foreach ($entries as $e) {
            assertTrue(is_string($e['group_name']) && $e['group_name'] !== '');
        }
    });
});

test('my_polls: POST speichert, GET zeigt my_choices', function () {
    mpWith(function (array &$world, int $memberId, callable $assign) {
        $assign($world['g1']);
        $res = mpCreate($world);
        assertStatus(201, $res);
        $pollId = (int) $res['body']['id'];
        $e      = mpEntries($pollId)[0];
        $first  = $e['options'][0]['option_id'];

        $vote = mpApi('POST', ['poll_id' => $pollId, 'group_id' => null, 'revision' => $e['revision'], 'choices' => [$first]]);
        assertStatus(201, $vote);
        assertTrue($vote['body']['success'] === true);
        assertTrue(!isset($vote['body']['counts']), 'visibility none: keine Zahlen');

        assertSame([$first], mpEntries($pollId)[0]['my_choices']);

        // Leere Auswahl ist eine gültige Stimme.
        assertStatus(201, mpApi('POST', ['poll_id' => $pollId, 'group_id' => null, 'revision' => $e['revision'], 'choices' => []]));
        assertSame([], mpEntries($pollId)[0]['my_choices']);
        assertSame(1, mpVoteRows($pollId, $memberId));
    });
});

test('my_polls: Link-Stimme, danach App-Stimme -> eine Zeile', function () {
    mpWith(function (array &$world, int $memberId, callable $assign) {
        $assign($world['g1']);
        $res = mpCreate($world);
        assertStatus(201, $res);
        $pollId = (int) $res['body']['id'];
        $e      = mpEntries($pollId)[0];
        $opts   = array_column($e['options'], 'option_id');

        $member = mpPdo()->prepare('SELECT name, surname FROM ' . mpPrefix() . 'members WHERE member_id = ?');
        $member->execute([$memberId]);
        $m = $member->fetch(PDO::FETCH_ASSOC);

        $link = apiRequest('POST', 'poll_public', ['body' => [
            'action' => 'vote', 'token' => mpToken($pollId), 'revision' => $e['revision'],
            'group_id' => $world['g1'], 'first_name' => $m['name'], 'last_name' => $m['surname'],
            'choices' => [$opts[0]],
        ]]);
        assertStatus(201, $link);
        assertSame([$opts[0]], mpEntries($pollId)[0]['my_choices'], 'Link-Stimme ist in der App sichtbar');

        assertStatus(201, mpApi('POST', ['poll_id' => $pollId, 'group_id' => null, 'revision' => $e['revision'], 'choices' => [$opts[1]]]));
        assertSame(1, mpVoteRows($pollId, $memberId));
        assertSame([$opts[1]], mpEntries($pollId)[0]['my_choices']);
    });
});

test('my_polls: Zahlen erst nach eigener Stimme und nur bei Sichtbarkeit counts', function () {
    mpWith(function (array &$world, int $memberId, callable $assign) {
        $assign($world['g1']);
        $shown  = mpCreate($world, ['visibility' => 'counts']);
        $hidden = mpCreate($world, ['visibility' => 'none', 'title' => 'Ohne Zahlen']);
        assertStatus(201, $shown);
        assertStatus(201, $hidden);
        $shownId  = (int) $shown['body']['id'];
        $hiddenId = (int) $hidden['body']['id'];

        $e = mpEntries($shownId)[0];
        assertTrue(!isset($e['counts']), 'vor der Stimme keine Zahlen');
        $opt = $e['options'][0]['option_id'];

        $vote = mpApi('POST', ['poll_id' => $shownId, 'group_id' => null, 'revision' => $e['revision'], 'choices' => [$opt]]);
        assertStatus(201, $vote);
        assertSame(1, $vote['body']['counts'][(string) $opt] ?? null);
        assertSame(1, mpEntries($shownId)[0]['counts'][(string) $opt] ?? null);

        $h  = mpEntries($hiddenId)[0];
        $hv = mpApi('POST', ['poll_id' => $hiddenId, 'group_id' => null, 'revision' => $h['revision'], 'choices' => [$h['options'][0]['option_id']]]);
        assertStatus(201, $hv);
        assertTrue(!isset($hv['body']['counts']), 'none: nie Zahlen');
        assertTrue(!isset(mpEntries($hiddenId)[0]['counts']), 'none: nie Zahlen im GET');
    });
});

test('my_polls: abgelaufen -> nicht im GET, POST 410', function () {
    mpWith(function (array &$world, int $memberId, callable $assign) {
        $assign($world['g1']);
        $res = mpCreate($world);
        assertStatus(201, $res);
        $pollId = (int) $res['body']['id'];
        $e      = mpEntries($pollId)[0];
        mpPdo()->prepare('UPDATE ' . mpPrefix() . 'polls SET expires_at = ? WHERE poll_id = ?')
               ->execute([gmdate('Y-m-d H:i:s', time() - 3600), $pollId]);

        assertSame([], mpEntries($pollId));
        assertStatus(410, mpApi('POST', ['poll_id' => $pollId, 'group_id' => null, 'revision' => $e['revision'], 'choices' => []]));
        assertSame(0, mpVoteRows($pollId, $memberId));
    });
});

test('my_polls: falsche Revision -> 409 reload; unbekannte Abstimmung -> 404; ungültige Wahl -> 400', function () {
    mpWith(function (array &$world, int $memberId, callable $assign) {
        $assign($world['g1']);
        $res = mpCreate($world);
        assertStatus(201, $res);
        $pollId = (int) $res['body']['id'];
        $e      = mpEntries($pollId)[0];

        $old = mpApi('POST', ['poll_id' => $pollId, 'group_id' => null, 'revision' => 'abc', 'choices' => []]);
        assertStatus(409, $old);
        assertTrue(($old['body']['reload'] ?? false) === true, 'reload');

        assertStatus(404, mpApi('POST', ['poll_id' => 2147483000, 'group_id' => null, 'revision' => $e['revision'], 'choices' => []]));
        assertStatus(400, mpApi('POST', ['poll_id' => $pollId, 'group_id' => null, 'revision' => $e['revision'], 'choices' => [999999999]]));
        assertSame(0, mpVoteRows($pollId, $memberId));
    });
});

test('my_polls: Mitglied aus der Gruppe entfernt -> nicht im GET, POST 403', function () {
    mpWith(function (array &$world, int $memberId, callable $assign) {
        $assign($world['g1']);
        $res = mpCreate($world);
        assertStatus(201, $res);
        $pollId = (int) $res['body']['id'];
        $e      = mpEntries($pollId)[0];
        mpUnassign($memberId, $world['g1']);

        assertSame([], mpEntries($pollId));
        assertStatus(403, mpApi('POST', ['poll_id' => $pollId, 'group_id' => null, 'revision' => $e['revision'], 'choices' => []]));
        assertSame(0, mpVoteRows($pollId, $memberId));
    });
});

test('my_polls: per_group verlangt eine Gruppe, in der das Mitglied heute ist', function () {
    mpWith(function (array &$world, int $memberId, callable $assign) {
        $assign($world['g1']);
        $res = mpCreate($world, mpPerGroup([$world['g1'], $world['g2']]));
        assertStatus(201, $res);
        $pollId = (int) $res['body']['id'];
        $e      = mpEntries($pollId)[0];
        assertSame($world['g1'], $e['group_id']);
        $opt = $e['options'][0]['option_id'];

        assertStatus(403, mpApi('POST', ['poll_id' => $pollId, 'group_id' => $world['g2'], 'revision' => $e['revision'], 'choices' => [$opt]]));
        assertStatus(403, mpApi('POST', ['poll_id' => $pollId, 'group_id' => null, 'revision' => $e['revision'], 'choices' => [$opt]]));
        assertSame(0, mpVoteRows($pollId, $memberId));
        assertStatus(201, mpApi('POST', ['poll_id' => $pollId, 'group_id' => $world['g1'], 'revision' => $e['revision'], 'choices' => [$opt]]));
        assertSame([$opt], mpEntries($pollId)[0]['my_choices']);
    });
});

test('my_polls: Gerätekonto -> 403, Konto ohne Mitglied -> GET leer, POST 403', function () {
    mpWithFeature(function () {
        $dev = apiRequest('POST', 'users', ['token' => apiToken('admin'), 'body' => [
            'action' => 'create_device', 'device_name' => 'Test-Kiosk mp ' . uniqid(),
            'device_type' => 'kiosk', 'totp_enabled' => true,
        ]]);
        assertStatus(200, $dev);
        $deviceId = (int) $dev['body']['device']['user_id'];
        try {
            $token = (string) $dev['body']['device']['api_token'];
            assertStatus(403, apiRequest('GET', 'my_polls', ['token' => $token]));
            assertStatus(403, apiRequest('POST', 'my_polls', ['token' => $token, 'body' => []]));
        } finally {
            apiRequest('DELETE', 'users', ['token' => apiToken('admin'), 'query' => ['id' => $deviceId]]);
        }

        // Eigenes Konto ohne Mitglied: unabhängig davon, ob der Test-Admin verknüpft ist.
        $email    = 'ohne-mitglied-mp-' . uniqid() . '@example.invalid';
        $password = 'Pruefung-' . bin2hex(random_bytes(6));
        $userId   = null;
        try {
            $created = apiRequest('POST', 'users', ['token' => apiToken('admin'), 'body' => [
                'email' => $email, 'password' => $password, 'role' => 'user', 'name' => 'Ohne Mitglied']]);
            assertTrue(in_array($created['status'], [200, 201], true),
                'Testkonto konnte nicht angelegt werden: ' . substr($created['raw'], 0, 200));
            $userId = (int) ($created['body']['id'] ?? $created['body']['user_id'] ?? 0);
            assertTrue($userId > 0, 'Antwort ohne Kennung des Testkontos: ' . substr($created['raw'], 0, 200));

            $auth = apiRequest('POST', 'auth', ['body' => ['email' => $email, 'password' => $password]]);
            assertStatus(200, $auth, 'Anmeldung des Testkontos');
            assertSame(null, $auth['body']['user']['member_id'] ?? null, 'Vorbedingung: Konto ohne Mitglied');
            $token = (string) $auth['body']['token'];

            $res = apiRequest('GET', 'my_polls', ['token' => $token]);
            assertStatus(200, $res);
            assertSame([], $res['body']['data']);
            assertStatus(403, apiRequest('POST', 'my_polls', ['token' => $token,
                'body' => ['poll_id' => 1, 'group_id' => null, 'revision' => 'x', 'choices' => []]]));
        } finally {
            if ($userId) {
                apiRequest('DELETE', 'users', ['token' => apiToken('admin'), 'query' => ['id' => $userId]]);
            }
        }
    });
});

test('my_polls: Schalter aus -> 403 FEATURE_DISABLED', function () {
    mpWithFeature(function () {
        foreach (['GET', 'POST'] as $method) {
            $res = mpApi($method, $method === 'POST' ? [] : null);
            assertStatus(403, $res, $method);
            assertSame('FEATURE_DISABLED', $res['body']['code'] ?? null, $method);
        }
    }, '0');
});
