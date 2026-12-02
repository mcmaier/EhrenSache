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
 * Offene Abstimmungen in der Check-in-App (FI-26, Spec 2026-12-02-terminabstimmung-pwa).
 *
 * Quelltextpruefungen der Verdrahtung; das Verhalten von openItemHtml() und der
 * Leseansicht pruefen die Node-Tests (tests/js/pwa_polls.test.mjs).
 */

$pollRepo = dirname(__DIR__, 2);

/** Rumpf einer Funktion (ab "function $name(" bis zur ersten "\n}" in Spalte 0). */
function pollFunctionBody(string $src, string $name): string
{
    foreach (["async function {$name}(", "function {$name}("] as $needle) {
        $start = strpos($src, $needle);
        if ($start !== false) {
            $end = strpos($src, "\n}", $start);
            return $end === false ? '' : substr($src, $start, $end - $start);
        }
    }

    return '';
}

function pollAppJs(string $repo): string
{
    return str_replace("\r\n", "\n", (string) sourceCode($repo . '/public/checkin/js/app.js'));
}

test('my_polls wird nur hinter pwaFeatureOn(polls) abgerufen', function () use ($pollRepo) {
    $js = pollAppJs($pollRepo);
    $body = pollFunctionBody($js, 'loadPolls');
    assertTrue($body !== '', 'loadPolls() fehlt');
    assertTrue(str_contains($body, "pwaFeatureOn('polls')"), 'loadPolls() muss den Feature-Schalter pruefen');
    assertTrue(strpos($body, "pwaFeatureOn('polls')") < strpos($body, "apiCall('my_polls'"),
        'my_polls darf erst nach der Schalterpruefung abgerufen werden');
    // Jeder Abruf von my_polls steht in loadPolls() oder im Speichern, nie anderswo ungeschuetzt.
    assertSame(2, substr_count($js, "apiCall('my_polls'"), 'my_polls wird ausserhalb von loadPolls()/savePoll() aufgerufen');
    assertTrue(str_contains(pollFunctionBody($js, 'loadResponses'), 'loadPolls('), 'loadResponses() muss die Abstimmungen mitladen');
});

test('Abstimmungen werden per textContent gebaut, ohne Inline-Handler', function () use ($pollRepo) {
    $js = pollAppJs($pollRepo);
    $render = pollFunctionBody($js, 'renderPolls') . pollFunctionBody($js, 'pollCardEl') . pollFunctionBody($js, 'pollEl');
    assertTrue($render !== '', 'renderPolls()/pollCardEl() fehlen');
    assertTrue(str_contains($render, 'textContent'), 'Texte muessen per textContent gesetzt werden');
    foreach (['innerHTML', 'outerHTML', 'insertAdjacentHTML', 'onclick', 'onchange'] as $sink) {
        assertTrue(!str_contains($render, $sink), "Abstimmungsdarstellung nutzt {$sink}");
    }
    $html = (string) sourceCode($pollRepo . '/public/checkin/index.html');
    assertTrue(str_contains($html, 'id="pollsList"'), '#pollsList fehlt in index.html');
    assertTrue(!preg_match('/id="pollsSection"[^>]*\son\w+=/', $html), 'Inline-Handler an #pollsSection');
});

test('Abzeichen zaehlt Abstimmungen ohne eigene Stimme', function () use ($pollRepo) {
    $js = pollAppJs($pollRepo);
    $body = pollFunctionBody($js, 'updateResponsesBadge');
    assertTrue(str_contains($body, 'my_choices === null'), 'updateResponsesBadge() muss Eintraege mit my_choices === null zaehlen');
    assertTrue(str_contains($body, 'openPolls'), 'updateResponsesBadge() liest openPolls nicht');
});

test('Nach 409 und 410 wird neu geladen', function () use ($pollRepo) {
    $js = pollAppJs($pollRepo);
    $body = pollFunctionBody($js, 'savePoll');
    assertTrue($body !== '', 'savePoll() fehlt');
    foreach (['409', '410'] as $code) {
        assertTrue(str_contains($body, $code), "savePoll() behandelt {$code} nicht");
    }
    assertTrue(substr_count($body, 'loadPolls(') >= 1, 'savePoll() laedt nach 409/410 nicht neu');
    assertTrue(str_contains($body, 'navigator.onLine'), 'savePoll() muss ohne Netz abbrechen');
    assertTrue(str_contains($body, 'revision'), 'savePoll() muss die Revision mitsenden');
});

test('Snapshot-Teil polls ohne neue Schnappschussversion', function () use ($pollRepo) {
    $js = pollAppJs($pollRepo);
    $snap = str_replace("\r\n", "\n", (string) sourceCode($pollRepo . '/public/checkin/js/snapshot.js'));
    assertTrue(str_contains($js, "saveSnapshotPart('polls'"), "app.js legt den Teil 'polls' nicht ab");
    assertTrue(str_contains($js, "dropSnapshotPart('polls'"), "app.js markiert 'polls' bei ausgeschaltetem Schalter nicht als abgeschaltet");
    assertTrue(str_contains($snap, 'const SNAPSHOT_VERSION = 1;'), 'SNAPSHOT_VERSION darf nicht erhoeht werden');
    assertTrue(str_contains($snap, 'snap.polls'), 'Die Leseansicht liest snap.polls nicht');
});

test('Offline: Speichern-Knopf gesperrt', function () use ($pollRepo) {
    $js = pollAppJs($pollRepo);
    $card = pollFunctionBody($js, 'pollCardEl');
    assertTrue(str_contains($card, 'navigator.onLine'), 'pollCardEl() sperrt den Knopf ohne Netz nicht');
    assertTrue(str_contains($js, 'refreshPollCards'), 'refreshPollCards() fehlt (online/offline)');
    $snap = (string) sourceCode($pollRepo . '/public/checkin/js/snapshot.js');
    foreach (['button', 'input'] as $needle) {
        // Die Leseansicht darf keine Bedienelemente bauen.
        assertTrue(!str_contains($snap, "'{$needle}'"), "snapshot.js baut ein {$needle}");
    }
});

test('Kein Zugriff auf ein Feld token', function () use ($pollRepo) {
    $js = pollAppJs($pollRepo);
    $body = pollFunctionBody($js, 'loadPolls') . pollFunctionBody($js, 'savePoll')
        . pollFunctionBody($js, 'renderPolls') . pollFunctionBody($js, 'pollCardEl');
    assertTrue($body !== '', 'Abstimmungsfunktionen fehlen');
    assertTrue(!preg_match('/\.token\b|\[[\'"]token[\'"]\]/', $body), 'Abstimmungscode greift auf ein Feld token zu');
});

test('Offener Punkt poll: eigener Zweig und Sprung in den Reiter Termine', function () use ($pollRepo) {
    $js = pollAppJs($pollRepo);
    $item = pollFunctionBody($js, 'openItemHtml');
    assertTrue(str_contains($item, "item.kind === 'poll'"), 'openItemHtml() kennt die Art poll nicht');
    $click = pollFunctionBody($js, 'onOpenItemsClick');
    assertTrue(str_contains($click, "'poll'"), 'onOpenItemsClick() behandelt poll nicht');
    assertTrue(str_contains($click, 'data-tab="responses"'), 'poll oeffnet nicht den Reiter Termine');
});

test('Tab Termine bleibt mit Abstimmungen sichtbar', function () use ($pollRepo) {
    $js = pollAppJs($pollRepo);
    $load = pollFunctionBody($js, 'loadResponses');
    assertTrue(str_contains($load, 'openPolls'), 'loadResponses() beruecksichtigt openPolls beim Einblenden des Tabs nicht');
});

test('Node-Tests der Abstimmungen in der App', function () use ($pollRepo) {
    exec('node --version 2>&1', $version, $rc);
    if ($rc !== 0) {
        fwrite(STDERR, "  HINWEIS  node nicht gefunden - pwa_polls_frontend prueft das Verhalten nicht\n");
        return;
    }
    $test = $pollRepo . '/tests/js/pwa_polls.test.mjs';
    exec('node --test ' . escapeshellarg($test) . ' 2>&1', $out, $rc);
    assertSame(0, $rc, "node --test meldet Fehler:\n" . implode("\n", $out));
});
