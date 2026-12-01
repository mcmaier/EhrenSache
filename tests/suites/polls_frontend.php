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
    foreach (['/js/v1.23.1/poll_public.js', '/js/v1.23.1/poll_dates.js', '/css/v1.23.1/abstimmung.css'] as $p) {
        $ch = curl_init($base . $p);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_PROXY => '']);
        curl_exec($ch);
        $c = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        assertSame(200, $c, "{$p} nicht erreichbar");
    }
});
