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
    assertTrue((bool) preg_match('/<a[^>]*id="shareWhatsapp"[^>]*rel="noopener"|<a[^>]*rel="noopener"[^>]*id="shareWhatsapp"/', $html),
        'WhatsApp-Link mit rel="noopener" fehlt');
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

test('share.js: navigator.share mit text, wa.me kodiert, AbortError still, nichts auf window', function () use ($shfRoot) {
    $js = (string) sourceCode($shfRoot . '/public/js/modules/share.js');
    assertTrue(str_contains($js, 'export function openShareDialog('), 'openShareDialog fehlt');
    assertTrue(str_contains($js, 'navigator.share({ text'), 'Link steht im Text, nicht in url');
    assertTrue(str_contains($js, "'https://wa.me/?text=' + encodeURIComponent("), 'wa.me-Link nicht kodiert');
    assertTrue(str_contains($js, 'AbortError'), 'Abbruch durch den Nutzer muss still bleiben');
    assertTrue(!str_contains($js, 'window.'), 'nichts auf window');
});

test('polls.js und responses.js reichen nur share weiter', function () use ($shfRoot) {
    foreach (['polls.js', 'responses.js'] as $file) {
        $js = (string) sourceCode($shfRoot . '/public/js/modules/' . $file);
        assertTrue(str_contains($js, "from './share.js'"), "{$file} importiert share.js nicht");
        assertTrue(str_contains($js, 'openShareDialog('), "{$file} oeffnet den Dialog nicht");
        assertTrue(str_contains($js, '.share'), "{$file} nutzt das Feld share nicht");
    }
});
