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
 * Teilen in Messenger (FI-28), Dashboard: statische Gegenproben fuer Dialog,
 * Knoepfe und das Modul share.js. Spec 2026-12-03, 4.3.
 */

$shfRoot = dirname(__DIR__, 2);

test('Dashboard: Teilen-Knoepfe und Dialog vorhanden', function () use ($shfRoot) {
    $html = (string) sourceCode($shfRoot . '/public/index.html');
    assertTrue(str_contains($html, 'data-action="polls-share"'), 'Knopf an der Abstimmung fehlt');
    assertTrue(str_contains($html, 'data-action="responses-share"'), 'Knopf im Rueckmeldedialog fehlt');
    assertTrue(str_contains($html, 'id="shareModal"'), 'Dialog fehlt');
    assertTrue(str_contains($html, 'id="shareText"'), 'Vorschau fehlt');
});

test('Teilen bleibt neutral: kein Knopf fuer einen bestimmten Messenger', function () use ($shfRoot) {
    // Am Handy zeigt das Teilen-Menue jede Messenger-App, am Rechner fuegt man
    // nach "Kopieren" ein. Ein WhatsApp-Knopf schreckt Vereine ohne WhatsApp ab.
    $html = (string) sourceCode($shfRoot . '/public/index.html');
    assertTrue((bool) preg_match('/id="shareModal"(.*?)id="confirmModal"/s', $html, $modal), 'Dialog fehlt');
    assertTrue(!preg_match('/whatsapp|signal|threema|telegram/i', $modal[1]), 'Messenger-Knopf im Teilen-Dialog');
    $js = (string) sourceCode($shfRoot . '/public/js/modules/share.js');
    assertTrue(!preg_match('/wa\.me|whatsapp/i', $js), 'Messenger-Link in share.js');
});

test('Teilen-Dialog: kompakte Knoepfe mit Tooltip, ohne Icons', function () use ($shfRoot) {
    $html = (string) sourceCode($shfRoot . '/public/index.html');
    assertTrue((bool) preg_match('/id="shareModal".*?<div class="modal-footer">(.*?)<\/div>/s', $html, $footer), 'Footer fehlt');
    $count = preg_match_all('/<(button|a)\b[^>]*>/', $footer[1], $tags);
    assertSame(3, $count, 'Teilen, Kopieren, Schliessen');
    foreach ($tags[0] as $tag) {
        assertTrue(str_contains($tag, 'share-action'), "Klasse share-action fehlt: {$tag}");
        assertTrue((bool) preg_match('/title="[^"]{8,}"/', $tag), "Tooltip fehlt: {$tag}");
    }
    // Icons auf der Vereinsfarbe wirken unruhig und lassen die Knoepfe umbrechen
    assertTrue(!str_contains($footer[1], '<span'), 'keine Icons in den Knoepfen');
    $css = (string) sourceCode($shfRoot . '/public/css/components/modals.css');
    assertTrue((bool) preg_match('/\.share-action\s*\{[^}]*min-height:\s*(\d+)px/', $css, $m), 'share-action ohne min-height');
    assertTrue((int) $m[1] < 39, 'kleiner als btn-secondary (39px)');
    // display: inline-flex wuerde sonst das hidden des Teilen-Knopfs ueberstimmen
    assertTrue((bool) preg_match('/\.share-action\[hidden\]\s*\{[^}]*display:\s*none/', $css), 'share-action[hidden] muss verborgen bleiben');
});

test('Linkkasten der Abstimmung: eine Rasterspalte je Element (Feld, Kopieren, Teilen)', function () use ($shfRoot) {
    $html = (string) sourceCode($shfRoot . '/public/index.html');
    assertTrue((bool) preg_match('/<div class="poll-link">(.*?)<\/div>/s', $html, $box), 'Linkkasten fehlt');
    $items = preg_match_all('/<(input|button)\b/', $box[1]);
    $css = (string) sourceCode($shfRoot . '/public/css/sections/polls.css');
    assertTrue((bool) preg_match('/\.poll-link\s*\{[^}]*grid-template-columns:\s*([^;]+);/', $css, $cols), 'Rasterspalten fehlen');
    $tracks = preg_match_all('/minmax\([^)]*\)|\bauto\b|\d+(?:fr|px|rem|em)/', $cols[1]);
    assertSame($items, $tracks, 'Spalten im Raster: ' . $cols[1]);
});

test('share.js: navigator.share mit text, AbortError still, nichts auf window', function () use ($shfRoot) {
    $js = (string) sourceCode($shfRoot . '/public/js/modules/share.js');
    assertTrue(str_contains($js, 'export function openShareDialog('), 'openShareDialog fehlt');
    assertTrue(str_contains($js, 'navigator.share({ text'), 'Link steht im Text, nicht in url');
    assertTrue(str_contains($js, 'AbortError'), 'Abbruch durch den Nutzer muss still bleiben');
    assertTrue(!str_contains($js, 'window.'), 'nichts auf window');
});

test('share.js: Fokus in den Dialog (Kopieren), gefangen, beim Schliessen zurueck', function () use ($shfRoot) {
    $js = (string) sourceCode($shfRoot . '/public/js/modules/share.js');
    assertTrue((bool) preg_match("/import \{[^}]*\btrapFocus\b[^}]*\} from '\.\/utils\.js'/", $js), 'trapFocus aus utils.js fehlt');
    assertTrue((bool) preg_match('/function openShareDialog\(.*?trapFocus\(.*?data-action="share-copy".*?\.focus\(\)/s', $js),
        'openShareDialog muss den Fang setzen und danach Kopieren fokussieren');
    assertTrue((bool) preg_match('/function closeShareDialog\(\)\s*\{(.*?)\n\}/s', $js, $close), 'closeShareDialog fehlt');
    // Freigabe ohne Argument = Fokus zurueck (trapFocus: returnFocus = true)
    assertTrue((bool) preg_match('/\brelease\w*\(\);/', $close[1]), 'Schliessen gibt den Fokus nicht zurueck');
    // Escape erreicht Fang und document-Hoerer: zweimal schliessen darf nichts doppelt tun
    assertTrue((bool) preg_match('/if \(!releaseFocus\w*\)\s*\{?\s*return/', $close[1]), 'Schliessen ist nicht idempotent');
});

test('polls.js: Linkfeld nimmt die Adresse aus share.url (wie der Teilen-Text, BASE_URL)', function () use ($shfRoot) {
    $js = (string) sourceCode($shfRoot . '/public/js/modules/polls.js');
    assertTrue((bool) preg_match('/view\.link\.value = [^;]*poll\.share\?\.url/', $js),
        'Linkfeld und Teilen-Text koennen sonst verschiedene Adressen zeigen');
});

test('polls.js und responses.js reichen nur share weiter', function () use ($shfRoot) {
    foreach (['polls.js', 'responses.js'] as $file) {
        $js = (string) sourceCode($shfRoot . '/public/js/modules/' . $file);
        assertTrue(str_contains($js, "from './share.js'"), "{$file} importiert share.js nicht");
        assertTrue(str_contains($js, 'openShareDialog('), "{$file} oeffnet den Dialog nicht");
        assertTrue(str_contains($js, '.share'), "{$file} nutzt das Feld share nicht");
    }
});
