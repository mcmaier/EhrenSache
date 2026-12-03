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

test('Abstimmungskarte klappt wie die Terminkarte auf und zu', function () use ($pollRepo) {
    $js = pollAppJs($pollRepo);
    $card = pollFunctionBody($js, 'pollCardEl');
    assertTrue(str_contains($card, "pollEl('details'"), 'Die Karte muss ein details-Element sein');
    assertTrue(str_contains($card, "pollEl('summary', 'response-card__summary')"), 'Kopf der Karte ist keine summary');
    assertTrue(str_contains($card, 'pollsExpanded.has('), 'Aufklappzustand wird beim Neuaufbau nicht aus pollsExpanded gelesen');
    assertTrue(str_contains($card, 'card.open ='), 'Der Zustand wird nicht gesetzt (sonst klappt ein Neuaufbau alles zu)');
    assertTrue(!str_contains($card, 'card.open = true'), 'Die Karte darf nicht fest aufgeklappt werden');
    // Ankreuzfelder und Knopf gehoeren in den Rumpf, nicht in die summary -- sonst klappt ein Tipp darauf die Karte.
    $summaryEnd = strpos($card, 'card.appendChild(summary)');
    assertTrue($summaryEnd !== false, 'summary wird nicht an die Karte gehaengt');
    assertTrue(strpos($card, "type = 'checkbox'") > $summaryEnd, 'Ankreuzfelder stehen vor dem Ende der summary');
    assertTrue(strpos($card, "'poll-card__save'") > $summaryEnd, 'Der Speichern-Knopf steht in der summary');
    assertTrue(!str_contains($card, 'summary.appendChild(button)') && !str_contains($card, 'summary.appendChild(options)'),
        'Bedienelemente duerfen nicht in der summary stehen');

    $render = pollFunctionBody($js, 'renderPolls');
    assertTrue(str_contains($render, "addEventListener('toggle'"), 'renderPolls() merkt Auf- und Zuklappen nicht');
    assertTrue(str_contains($render, 'pollsExpanded.delete('), 'Zuklappen entfernt den Zustand nicht');
    assertTrue(str_contains($render, 'pollsExpanded.add('), 'Aufklappen merkt den Zustand nicht');
    assertTrue(str_contains(pollFunctionBody($js, 'resetResponsesTab'), 'pollsExpanded.clear()'), 'Abmelden leert pollsExpanded nicht');

    // loadPolls()/savePoll() duerfen den Zustand nie auf "offen" zwingen.
    $loads = pollFunctionBody($js, 'loadPolls') . pollFunctionBody($js, 'savePoll');
    assertTrue(!str_contains($loads, 'pollsExpanded.add('), 'Laden/Speichern klappt die Karte auf');
    // Der Klickweg reagiert nur auf den Speichern-Knopf.
    assertTrue(str_contains(pollFunctionBody($js, 'onPollsClick'), "closest('.poll-card__save')"), 'onPollsClick() reagiert auf mehr als den Knopf');
});

test('Abstimmungskarte nutzt die Farben der Terminkarte, keine eigenen', function () use ($pollRepo) {
    $css = (string) sourceCode($pollRepo . '/public/checkin/css/style.css');
    preg_match_all('/^\.(?:poll-[a-z_-]+|polls-section)[^{]*\{[^}]*\}/m', $css, $blocks);
    assertTrue($blocks[0] !== [], 'Keine .poll-*-Regeln gefunden');
    foreach ($blocks[0] as $block) {
        if (strpos($block, 'color') === false && strpos($block, 'background') === false) {
            continue;
        }
        assertTrue(!preg_match('/#[0-9a-fA-F]{3,8}\b|rgba?\(/', $block), "Fest codierte Farbe in: " . strtok($block, '{'));
    }
    $js = pollAppJs($pollRepo);
    assertTrue(str_contains(pollFunctionBody($js, 'pollCardEl'), "'response-card poll-card"), 'Die Karte traegt nicht die Klasse response-card');
});

test('savePoll zeigt bei 403 die Servermeldung statt des Allgemeinsatzes', function () use ($pollRepo) {
    $body = pollFunctionBody(pollAppJs($pollRepo), 'savePoll');
    $pos  = strpos($body, 'result.status === 403');
    assertTrue($pos !== false, 'savePoll() behandelt 403 nicht eigens');
    $branch = substr($body, $pos, 400);
    assertTrue(str_contains($branch, 'result.data.message'), 'Servermeldung (data.message) wird bei 403 nicht angezeigt');
});

test('Abstimmungsbestaetigung hat genug Kontrast (eigene Textfarbe, nicht --success)', function () use ($pollRepo) {
    $css = (string) sourceCode($pollRepo . '/public/checkin/css/style.css');
    assertTrue(preg_match('/^\.poll-card__confirm\s*\{([^}]*)\}/m', $css, $m) === 1, '.poll-card__confirm fehlt');
    assertTrue(str_contains($m[1], 'var(--success-text)'), '.poll-card__confirm nutzt nicht --success-text');
    assertTrue(preg_match('/--success-text:\s*#([0-9a-fA-F]{6})/', $css, $c) === 1, '--success-text ist nicht definiert');
    $lin = static function (int $v): float {
        $s = $v / 255;
        return $s <= 0.03928 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
    };
    $lum = static function (string $hex) use ($lin): float {
        return 0.2126 * $lin((int) hexdec(substr($hex, 0, 2))) + 0.7152 * $lin((int) hexdec(substr($hex, 2, 2))) + 0.0722 * $lin((int) hexdec(substr($hex, 4, 2)));
    };
    $ratio = ($lum('f8f9fa') + 0.05) / ($lum($c[1]) + 0.05);
    assertTrue($ratio >= 4.5, sprintf('Kontrast %.2f:1 unter 4,5:1', $ratio));
});
