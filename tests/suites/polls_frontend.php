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
 * Terminabstimmung (FI-26): statische Gegenproben an der öffentlichen Seite
 * public/abstimmung.html. Die Seite ist ohne Anmeldung erreichbar, ihr Token
 * steckt im URL-Fragment.
 */
declare(strict_types=1);

require_once __DIR__ . '/../lib/api.php';

$plRoot = dirname(__DIR__, 2);

test('Abstimmungsseite: kein Inline-Skript, keine on…-Attribute, nur lokale Quellen', function () use ($plRoot) {
    $html = (string) sourceCodeIfExists($plRoot . '/public/abstimmung.html');
    assertTrue($html !== '', 'public/abstimmung.html fehlt');
    $html = preg_replace('/<!--.*?-->/s', '', $html);

    preg_match_all('/<script\b[^>]*>/i', $html, $m);
    assertTrue($m[0] !== [], 'kein <script src> gefunden');
    foreach ($m[0] as $tag) {
        assertTrue(stripos($tag, ' src=') !== false, "Inline-Skript: {$tag}");
        assertTrue(preg_match('#\ssrc="(?:https?:)?//#i', $tag) !== 1, "externes Skript: {$tag}");
    }
    assertSame(0, preg_match('/\son[a-z]+\s*=/i', $html), 'on…-Attribut im Markup');
    assertSame(0, preg_match('/\sstyle\s*=/i', $html), 'style-Attribut (CSP ohne unsafe-inline)');
    assertSame(0, preg_match('/\b(?:href|src)\s*=\s*["\']\s*javascript:/i', $html), 'javascript:-URL');
});

test('Abstimmungsseite: Branding ueber theme.js, Logo und Vereinsname im Markup', function () use ($plRoot) {
    $html = (string) sourceCodeIfExists($plRoot . '/public/abstimmung.html');
    $version = json_decode((string) sourceCode($plRoot . '/version.json'), true)['version'];
    assertTrue(str_contains($html, '<script type="module" src="js/v' . $version . '/theme.js"></script>'),
        'theme.js wird nicht ueber den Versionspfad eingebunden');
    assertSame(1, preg_match('/<img\s+class="org-logo"/', $html), 'Logo-Element .org-logo fehlt');
    assertSame(1, preg_match('/<[a-z0-9]+\s+class="org-name"/', $html), 'Element .org-name fehlt');
    $theme = (string) sourceCode($plRoot . '/public/js/theme.js');
    assertTrue(str_contains($theme, "'.org-logo, .login-logo'") && str_contains($theme, "'.org-name'"),
        'theme.js nutzt die erwarteten Selektoren nicht mehr');
});

test('Abstimmungsseite: Seitentitel mit Abstimmungstitel nach dem Laden von theme.js', function () use ($plRoot) {
    $js = (string) sourceCode($plRoot . '/public/js/poll_public.js');
    assertSame(0, preg_match('/^import\s[^;]*theme\.js/m', $js), 'theme.js darf nicht statisch importiert werden (Top-Level-await blockiert die Abstimmung)');
    assertTrue(str_contains($js, "const themeReady = import('./theme.js').catch(() => {});"), 'dynamischer Import von theme.js fehlt');
    assertSame(0, preg_match('/await\s+themeReady/', $js), 'die Abstimmung darf nicht auf theme.js warten');
    assertSame(1, preg_match('/themeReady\.then\(\(\) => \{[^}]*document\.title\s*=\s*orgName\s*\?\s*poll\.title/s', $js),
        'Seitentitel wird nicht erst nach theme.js gesetzt');
});

test('Abstimmungsseite: Token aus location.hash, nicht aus der Query', function () use ($plRoot) {
    $js = (string) sourceCodeIfExists($plRoot . '/public/js/poll_public.js');
    assertTrue($js !== '', 'public/js/poll_public.js fehlt');
    assertTrue(str_contains($js, 'location.hash'), 'Token wird nicht aus location.hash gelesen');
    assertSame(0, preg_match('/location\.search|URLSearchParams/', $js), 'Token darf nicht aus der Query kommen');
});

test('Abstimmungsseite: Servertexte nur ueber textContent, kein innerHTML', function () use ($plRoot) {
    foreach (['/public/js/poll_public.js', '/public/js/poll_dates.js'] as $rel) {
        $js = (string) sourceCodeIfExists($plRoot . $rel);
        assertTrue($js !== '', "{$rel} fehlt");
        assertSame(0, preg_match('/innerHTML|outerHTML|insertAdjacentHTML|document\.write|\beval\s*\(/', $js),
            "{$rel}: unsicheres Einfuegen von Text");
    }
    $js = (string) sourceCode($plRoot . '/public/js/poll_public.js');
    assertTrue(str_contains($js, 'textContent'), 'poll_public.js setzt keinen Text ueber textContent');
});

test('Abstimmungsseite: Seite spricht nur poll_public an und sendet kein Cookie', function () use ($plRoot) {
    $js = (string) sourceCode($plRoot . '/public/js/poll_public.js');
    assertTrue(str_contains($js, 'resource=poll_public'), 'Ressource poll_public fehlt');
    assertTrue(str_contains($js, "credentials: 'omit'"), "credentials: 'omit' fehlt");
    assertSame(0, preg_match('/localStorage|sessionStorage|document\.cookie/', $js), 'Seite darf nichts speichern');
});

test('Abstimmungsseite: in der Demo Hinweis statt Fehler, Formular gesperrt', function () use ($plRoot) {
    $js = (string) sourceCode($plRoot . '/public/js/poll_public.js');
    assertTrue(str_contains($js, 'poll.demo'), 'Seite wertet das Feld demo der Leseantwort nicht aus');
    assertTrue(str_contains($js, 'result.demo'), 'Seite faengt die Demo-Sperre beim Abstimmen nicht ab');
    assertTrue(str_contains($js, 'function setDemo'), 'setDemo() fehlt');
    $handler = (string) sourceCode($plRoot . '/private/handlers/poll_public.php');
    assertTrue(str_contains($handler, "'demo'") && str_contains($handler, 'demoModeActive()'), 'Leseantwort traegt kein demo');
});

test('Abstimmungsseite: .htaccess hat genau eine scharfe CSP und no-referrer', function () use ($plRoot) {
    $lines = preg_split('/\R/', (string) sourceCode($plRoot . '/public/.htaccess')) ?: [];
    $in = false;
    $csp = [];
    $referrer = 0;
    foreach ($lines as $line) {
        $line = trim($line);
        if (preg_match('/^<Files\s+"abstimmung\.html"\s*>$/', $line) === 1) {
            $in = true;
            continue;
        }
        if ($in && $line === '</Files>') {
            break;
        }
        if ($in && preg_match('/^Header\s+always\s+set\s+Content-Security-Policy\s+"([^"]+)"$/', $line, $m) === 1) {
            $csp[] = $m[1];
        }
        if ($in && preg_match('/^Header\s+always\s+set\s+Referrer-Policy\s+"no-referrer"$/', $line) === 1) {
            $referrer++;
        }
    }
    assertSame(1, count($csp), 'erwartet genau eine CSP im Abschnitt <Files "abstimmung.html">');
    assertTrue(str_contains($csp[0], "script-src 'self'"), "script-src 'self' fehlt");
    assertTrue(!str_contains($csp[0], 'unsafe-inline') && !str_contains($csp[0], 'unsafe-eval'), 'CSP ist aufgeweicht');
    assertSame(1, $referrer, 'Referrer-Policy: no-referrer fehlt');
});

test('Abstimmungsseite: wird mit CSP und no-referrer ausgeliefert', function () use ($plRoot) {
    $base = rtrim(testConfig()['base_url'], '/');
    $ch = curl_init($base . '/abstimmung.html');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 10, CURLOPT_PROXY => '']);
    $raw = (string) curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    assertSame(200, $code, 'abstimmung.html nicht erreichbar');
    assertTrue(stripos($raw, "content-security-policy: default-src 'self'; script-src 'self'") !== false, 'CSP-Kopfzeile fehlt');
    assertTrue(stripos($raw, 'referrer-policy: no-referrer') !== false, 'Referrer-Policy fehlt');
    $version = json_decode((string) rawSource($plRoot . '/version.json'), true)['version'] ?? '';
    assertTrue($version !== '', 'version.json ohne version');
    foreach (["/js/v{$version}/poll_public.js", "/js/v{$version}/poll_dates.js", "/css/v{$version}/abstimmung.css"] as $p) {
        $ch = curl_init($base . $p);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_PROXY => '']);
        curl_exec($ch);
        $c = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        assertSame(200, $c, "{$p} nicht erreichbar");
    }
});

// ============================================
// Dashboard (Task 8): Bereich, Dialoge, Aktionen
// ============================================

const PL_DASHBOARD_ACTIONS = [
    'polls-refresh', 'polls-open-create', 'polls-open-edit', 'polls-delete', 'polls-open-results',
    'polls-copy-link', 'polls-open-close', 'polls-submit-close', 'polls-create-type', 'polls-back',
];

test('Dashboard: jede Abstimmungsaktion steht im Markup und ist in polls.js registriert', function () use ($plRoot) {
    $js = (string) sourceCodeIfExists($plRoot . '/public/js/modules/polls.js');
    assertTrue($js !== '', 'public/js/modules/polls.js fehlt');
    $html = (string) sourceCode($plRoot . '/public/index.html');
    assertTrue(preg_match('/^registerActions\(\{\R(.*?)^\}\);/ms', $js, $block) === 1, 'kein registerActions-Block in polls.js');
    foreach (PL_DASHBOARD_ACTIONS as $name) {
        $needle = 'data-action="' . $name . '"';
        assertTrue(str_contains($html, $needle) || str_contains($js, $needle), "{$needle} steht weder in index.html noch in polls.js");
        assertTrue(preg_match("/^\s+'" . preg_quote($name, '/') . "':/m", $block[1]) === 1, "{$name} ist in polls.js nicht registriert");
    }
});

test('Dashboard: polls.js setzt Aktionen nie per dataset', function () use ($plRoot) {
    $js = (string) sourceCode($plRoot . '/public/js/modules/polls.js');
    assertSame(0, preg_match('/\bdataset\s*(?:\?\.|\.)\s*action|\bdataset\s*\[/', $js), 'dataset.action/dataset[…] in polls.js');
    assertSame(0, preg_match('/setAttribute\s*\([^,)]*data-action/', $js), 'setAttribute(data-action…) in polls.js');
});

test('Dashboard: Tabellenzeilen mit Aktionsknoepfen nutzen <td class="actions-cell">', function () use ($plRoot) {
    $js = (string) sourceCode($plRoot . '/public/js/modules/polls.js');
    preg_match_all('/<tr\b.*?<\/tr>/s', $js, $rows);
    $withButtons = 0;
    foreach ($rows[0] as $row) {
        if (!str_contains($row, 'action-btn')) {
            continue;
        }
        $withButtons++;
        assertTrue(str_contains($row, '<td class="actions-cell">'), "Zeile mit Aktionsknopf ohne actions-cell:\n" . substr($row, 0, 200));
        // Kein Aktionsknopf ausserhalb der Aktionszelle
        $outside = preg_replace('/<td class="actions-cell">.*?<\/td>/s', '', $row);
        assertTrue(!str_contains((string) $outside, 'action-btn'), 'Aktionsknopf ausserhalb der actions-cell');
    }
    assertTrue($withButtons >= 1, 'keine Tabellenzeile mit Aktionsknoepfen in polls.js gefunden');
});

test('Dashboard: Menuepunkt traegt Rolle und Feature, Bereich und CSS sind eingebunden', function () use ($plRoot) {
    $html = (string) sourceCode($plRoot . '/public/index.html');
    assertTrue(str_contains($html, '<li class="nav-item" data-section="abstimmungen" data-role="manager" data-feature="polls">'),
        'Menuepunkt abstimmungen mit data-role="manager" data-feature="polls" fehlt');
    assertTrue(preg_match('/<section class="content-section" id="abstimmungen"[^>]*>/', $html) === 1, 'Bereich #abstimmungen fehlt');
    $css = (string) sourceCode($plRoot . '/public/css/main.css');
    assertTrue(str_contains($css, "@import url('sections/polls.css');"), 'main.css bindet sections/polls.css nicht ein');
    assertTrue(is_file($plRoot . '/public/css/sections/polls.css'), 'public/css/sections/polls.css fehlt');
    assertSame(0, preg_match('#<link[^>]+polls\.css#', $html), 'polls.css darf nicht als eigenes <link> geladen werden');
});

test('Dashboard: Menuepunkt mit Rolle UND Feature bleibt bei abgeschalteter Funktion zu', function () use ($plRoot) {
    // updateUIForRole() setzt fuer Manager display = '' und hob damit das
    // Ausblenden durch applyFeatureVisibility() wieder auf.
    $js = (string) sourceCode($plRoot . '/public/js/modules/ui.js');
    $start = strpos($js, 'export function updateUIForRole(');
    assertTrue($start !== false, 'updateUIForRole() nicht gefunden');
    $end = strpos($js, "\nexport ", $start + 1);
    $body = substr($js, $start, ($end === false ? strlen($js) : $end) - $start);
    assertTrue(str_contains($body, 'applyFeatureVisibility()'), 'updateUIForRole() wendet die Feature-Sichtbarkeit nicht erneut an');
});

test('Dashboard: Bereich laedt nur mit Rolle und Funktion, Abschluss verwirft Termin- und Terminarten-Cache', function () use ($plRoot) {
    $ui = (string) sourceCode($plRoot . '/public/js/modules/ui.js');
    assertTrue(preg_match("/case 'abstimmungen':\s*if\s*\(\s*isAdminOrManager\s*&&\s*isFeatureOn\('polls'\)\s*\)\s*\{\s*const \{ showPollSection \} = await import\('\.\/polls\.js'\);\s*await showPollSection\(\);/", $ui) === 1,
        "loadAllData(): case 'abstimmungen' mit dynamischem Import fehlt");
    $js = (string) sourceCode($plRoot . '/public/js/modules/polls.js');
    assertTrue(preg_match("/invalidateCache\('appointments',\s*\w+\)/", $js) === 1, "invalidateCache('appointments', <Jahr>) fehlt");
    assertTrue(str_contains($js, "invalidateCache('types')"), "invalidateCache('types') fehlt");
});

test('Dashboard: Link im Format abstimmung.html#<token>, neue Terminart nur fuer Admins', function () use ($plRoot) {
    $js = (string) sourceCode($plRoot . '/public/js/modules/polls.js');
    assertTrue(str_contains($js, "'abstimmung.html#'"), 'Link abstimmung.html#<token> fehlt');
    assertTrue(preg_match('/\bisAdmin\b/', $js) === 1, 'polls.js unterscheidet Admin und Manager nicht (new_type nur Admin)');
    assertTrue(str_contains($js, 'new_type'), 'polls.js sendet nie new_type');
});

test('Dashboard: Vorschau uebernimmt Eingaben vor dem Neuzeichnen und zeigt Konflikte einmal', function () use ($plRoot) {
    // Titel, Ort und Name der neuen Terminart haben keinen Change-Handler: Kam die
    // Vorschau zurueck, setzte renderCloseItems() sie auf den alten Stand zurueck.
    $js = (string) sourceCode($plRoot . '/public/js/modules/polls.js');
    $fn = static function (string $name) use ($js): string {
        $start = strpos($js, $name . '(');
        assertTrue($start !== false, $name . '() nicht gefunden');
        $end = preg_match('/\n(?:export\s+)?(?:async\s+)?function\s/', $js, $m, PREG_OFFSET_CAPTURE, $start + 1)
            ? $m[0][1] : strlen($js);
        return substr($js, $start, $end - $start);
    };
    $preview = $fn('async function requestPreview');
    assertTrue(!str_contains($preview, 'renderCloseItems()'), 'requestPreview() zeichnet ohne Uebernahme der Eingaben neu');
    $afterAwait = substr($preview, (int) strpos($preview, 'await apiCall('));
    assertTrue(strpos($afterAwait, 'syncCloseItems()') !== false
        && strpos($afterAwait, 'syncCloseItems()') < strpos($afterAwait, 'item.preview = preview'),
        'requestPreview() uebernimmt die Eingaben nicht, bevor es die Vorschau einsetzt');
    $refresh = $fn('function refreshCloseItems');
    assertTrue(strpos($refresh, 'syncCloseItems()') < strpos($refresh, 'renderCloseItems()'), 'refreshCloseItems() synchronisiert nicht vor dem Zeichnen');
    assertTrue(str_contains($refresh, '.focus()'), 'refreshCloseItems() stellt den Fokus nicht wieder her');
    $info = $fn('function previewInfoHtml');
    assertTrue(str_contains($info, 'new Map()'), 'Konflikte aus Vorschau und 409 werden nicht zusammengefasst');
});

// ============================================
// Korrekturen aus der Handprüfung (Task 10)
// ============================================

/** Rumpf einer Funktion in polls.js (bis zur nächsten function-Deklaration). */
function plJsFunction(string $js, string $head): string
{
    $start = strpos($js, $head . '(');
    assertTrue($start !== false, $head . '() nicht gefunden');
    $end = preg_match('/\n(?:export\s+)?(?:async\s+)?function\s/', $js, $m, PREG_OFFSET_CAPTURE, $start + 1)
        ? $m[0][1] : strlen($js);

    return substr($js, $start, $end - $start);
}

test('Formulare: Radio-Zeilen wie Checkbox-Zeilen (Knopf links, Text daneben)', function () use ($plRoot) {
    $css = (string) sourceCode($plRoot . '/public/css/components/forms.css');
    assertTrue(str_contains($css, '.form-group label:has(input[type="radio"])'), 'Label mit Radio wird nicht als Zeile gesetzt');
    assertTrue(preg_match('/\.form-group input\[type="radio"\][^{]*\{[^}]*width:\s*auto/s', $css) === 1
        || preg_match('/\.form-group input\[type="checkbox"\],\s*\.form-group input\[type="radio"\]\s*\{[^}]*width:\s*auto/s', $css) === 1,
        'Radio behält die volle Breite der Eingabefelder');
});

test('Dashboard: Vorschlag entfernen ist ein Löschknopf, auf Höhe der Felder', function () use ($plRoot) {
    $row = plJsFunction((string) sourceCode($plRoot . '/public/js/modules/polls.js'), 'function optionRowHtml');
    assertTrue(preg_match('/<button class="[^"]*\bbtn-delete\b[^"]*"[^>]*data-action="polls-remove-option"/', $row) === 1,
        'Entfernen-Knopf nutzt nicht btn-delete');
    assertTrue(!str_contains($row, 'btn-secondary'), 'Entfernen-Knopf ist noch btn-secondary (grün)');
    $css = (string) sourceCode($plRoot . '/public/css/sections/polls.css');
    assertTrue(preg_match('/\.poll-option-row\s*\{[^}]*align-items:\s*(?:flex-)?end/s', $css) === 1, 'Zeile richtet nicht unten aus');
});

test('Dashboard: Gruppenauswahl getrennt in Gruppen und Untergruppen, als Raster', function () use ($plRoot) {
    $fn = plJsFunction((string) sourceCode($plRoot . '/public/js/modules/polls.js'), 'function renderGroupChecks');
    assertTrue(str_contains($fn, 'is_subgroup'), 'renderGroupChecks trennt nicht nach is_subgroup');
    assertTrue(str_contains($fn, 'subgroupLabel()'), 'Überschrift der Untergruppen kommt nicht aus subgroupLabel()');
    assertTrue(str_contains($fn, 'poll-group-grid'), 'kein Raster poll-group-grid');
    $css = (string) sourceCode($plRoot . '/public/css/sections/polls.css');
    assertTrue(preg_match('/\.poll-group-grid\s*\{[^}]*display:\s*grid/s', $css) === 1, '.poll-group-grid ist kein Grid');
});

test('Dashboard: Auswertung bricht Kopf in Datum und Uhrzeit, „keine Stimme“ bleibt spaltentreu', function () use ($plRoot) {
    $js = (string) sourceCode($plRoot . '/public/js/modules/polls.js');
    assertSame(0, preg_match('/colspan="[^"]*"\s*>\s*keine Stimme/', $js), '„keine Stimme“ über alle Spalten gestreckt');
    assertTrue(str_contains($js, 'poll-head-date') && str_contains($js, 'poll-head-time'), 'Spaltenkopf nicht zweizeilig');
    $dates = (string) sourceCode($plRoot . '/public/js/poll_dates.js');
    assertTrue(str_contains($dates, 'export function formatPollTime'), 'formatPollTime fehlt in poll_dates.js');
});

test('Dashboard: Abschlussdialog nutzt form-group mit Label über dem Feld', function () use ($plRoot) {
    $fn = plJsFunction((string) sourceCode($plRoot . '/public/js/modules/polls.js'), 'function renderCloseItems')
        . plJsFunction((string) sourceCode($plRoot . '/public/js/modules/polls.js'), 'function typeAreaHtml');
    assertTrue(substr_count($fn, 'class="form-group"') >= 4, 'zu wenige form-group im Abschlussdialog');
    assertSame(0, preg_match('/<label>[^<]*<(?:input|select)/', $fn), 'Label umschließt das Feld noch (alte Gestaltung)');
    assertTrue(preg_match_all('/<label for="\$\{/', $fn) >= 4, 'Labels ohne for');
});

test('Dashboard: gemeinsame Auswertung mit Gliederungsumschalter aus grouping.js', function () use ($plRoot) {
    $js = (string) sourceCode($plRoot . '/public/js/modules/polls.js');
    foreach (['groupingAvailableStages', 'groupingSections', 'groupingStored', 'groupingStore', 'GROUPING_KEY_POLLS'] as $name) {
        assertTrue(preg_match('/^import \{[^}]*\b' . $name . '\b[^}]*\} from \'\.\/grouping\.js\';/m', $js) === 1, "{$name} nicht aus grouping.js importiert");
    }
    assertTrue(str_contains($js, 'class="list-grouping"'), 'Leiste .list-grouping fehlt');
    assertTrue(preg_match("/^\s+'polls-set-grouping':/m", $js) === 1, 'Aktion polls-set-grouping nicht registriert');
    $grouping = (string) sourceCode($plRoot . '/public/js/modules/grouping.js');
    assertTrue(preg_match("/export const GROUPING_KEY_POLLS\s*=\s*'es_grouping_polls';/", $grouping) === 1, 'eigener Speicherschlüssel fehlt');
});

test('Abstimmungsseite: kein Knopf für eine weitere Stimme, Token 32 Hex', function () use ($plRoot) {
    $html = (string) sourceCode($plRoot . '/public/abstimmung.html');
    $js   = (string) sourceCode($plRoot . '/public/js/poll_public.js');
    assertTrue(!str_contains($html, 'pollAgain') && !str_contains($js, 'pollAgain'), 'Knopf „Weitere Stimme abgeben“ ist noch da');
    assertTrue(str_contains($js, '/^[0-9a-f]{32}$/'), 'poll_public.js prüft nicht auf 32 Hex');
    assertTrue(!str_contains($js, '{64}'), 'poll_public.js prüft noch auf 64 Zeichen');
    $php = (string) sourceCode($plRoot . '/private/handlers/poll_public.php');
    assertTrue(str_contains($php, "'/^[0-9a-f]{32}$/D'"), 'poll_public.php prüft nicht auf 32 Hex');
});

test('Dashboard: Auswertung mit Übersicht Vorschlag × Spalte, Stimmenlisten standardmäßig zugeklappt', function () use ($plRoot) {
    $js = (string) sourceCode($plRoot . '/public/js/modules/polls.js');
    // Übersicht für beide Arten
    assertTrue(str_contains($js, 'function overviewHtml'), 'overviewHtml fehlt');
    assertTrue(str_contains($js, 'function renderGroupOverview') && str_contains($js, 'renderGroupOverview(poll)'),
        'Art „Je Gruppe“ nutzt die Übersicht nicht');
    assertSame(0, preg_match('/function renderGroupTable/', $js), 'alte Gruppentabelle renderGroupTable noch da');
    $joint = plJsFunction($js, 'function renderJointTable');
    assertTrue(str_contains($joint, 'overviewHtml(') && str_contains($joint, "label: 'Gesamt'"), 'gemeinsame Art ohne Übersicht mit „Gesamt“');
    // Standard zugeklappt: leeres Set, geleert beim Öffnen und beim Wechsel der Gliederung
    assertTrue(preg_match('/const expandedSections = new Set\(\)/', $js) === 1, 'expandedSections fehlt');
    assertTrue(str_contains(plJsFunction($js, 'async function openResults'), 'expandedSections.clear()'), 'Aufklappzustand wird beim Öffnen nicht geleert');
    assertTrue(str_contains(plJsFunction($js, 'function setResultsGrouping'), 'expandedSections.clear()'), 'Aufklappzustand überlebt den Wechsel der Gliederung');
    // Zugänglichkeit: Knopf mit aria-expanded, Spitzenwert nicht nur über Farbe
    assertTrue(str_contains(plJsFunction($js, 'function sectionToggleHtml'), 'aria-expanded'), 'Aufklappkopf ohne aria-expanded');
    assertTrue(str_contains(plJsFunction($js, 'function overviewHtml'), 'höchste Anzahl'), 'Spitzenwert ohne Textalternative');
    // Aktionen statt Inline-Handler
    foreach (['polls-toggle-section', 'polls-toggle-all-sections'] as $action) {
        assertTrue(preg_match("/^\s+'" . preg_quote($action, '/') . "':/m", $js) === 1, "Aktion {$action} nicht registriert");
    }
    assertSame(0, preg_match('/\son(?:click|change|submit)\s*=/i', $js), 'Inline-Handler im Modul');
});

test('Dashboard: Übersicht markiert bei Gleichstand alle, nie die Null; CSS ohne feste Farbwerte', function () use ($plRoot) {
    $fn = plJsFunction((string) sourceCode($plRoot . '/public/js/modules/polls.js'), 'function overviewHtml');
    assertTrue(str_contains($fn, 'n > 0 && n === maxima[i]'), 'Spitzenwert nicht „größer 0 und gleich dem Maximum“');
    $css = (string) sourceCode($plRoot . '/public/css/sections/polls.css');
    assertTrue(preg_match('/\.poll-overview td\.poll-best\s*\{[^}]*var\(--success-color\)/s', $css) === 1, '.poll-overview td.poll-best ohne Farbvariable');
    assertTrue(preg_match('/\.poll-sr\s*\{[^}]*clip-path/s', $css) === 1, '.poll-sr (nur Screenreader) fehlt');
    assertTrue(preg_match('/\.poll-overview td\s*\{[^}]*position:\s*relative/s', $css) === 1,
        'ohne position: relative an den Zellen verbreitert .poll-sr auf dem Handy die ganze Seite');
    assertSame(0, preg_match('/\.poll-overview[^{]*\{[^}]*#[0-9a-f]{3,6}\b/is', $css), 'Festfarbe in den Regeln der Übersicht');
});
