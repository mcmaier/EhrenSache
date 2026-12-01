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
 * Die Versionsangabe an den Asset-Links — `?v=` in Check-in-App und Station, der
 * Pfadabschnitt `v<Version>/` in Dashboard und Anmeldeseite — muss zu version.json
 * passen.
 *
 * Ohne Build-Kette wird er von Hand gepflegt — und genau das wird vergessen.
 * Diese Suite lässt einen vergessenen Sprung auffliegen, statt ihn erst beim
 * Mitglied mit veralteter CSS sichtbar werden zu lassen.
 */

$repoRoot = dirname(__DIR__, 2);

test('version.json ist lesbar und enthaelt eine Version', function () use ($repoRoot) {
    $data = json_decode((string) sourceCode($repoRoot . '/version.json'), true);
    assertTrue(is_array($data) && !empty($data['version']), 'version.json ohne Version');
});

test('Alle Asset-Links mit ?v= tragen die aktuelle Version', function () use ($repoRoot) {
    $version = json_decode((string) sourceCode($repoRoot . '/version.json'), true)['version'];

    $files = [
        '/public/index.html',
        '/public/login.html',
        '/public/checkin/index.html',
        '/public/station/index.html',
        '/public/abstimmung.html',
    ];

    $found = 0;
    foreach ($files as $rel) {
        $html = (string) sourceCode($repoRoot . $rel);

        if (!preg_match_all('/(?:href|src)="[^"]*\?v=([^"&]*)"/', $html, $m)) {
            continue;
        }

        foreach ($m[1] as $v) {
            $found++;
            assertSame($version, $v, "{$rel}: Versions-Query passt nicht zu version.json");
        }
    }

    assertTrue($found > 0, 'Kein einziger Asset-Link mit ?v= gefunden');
});

test('ES-Module tragen KEINEN Versions-Query', function () use ($repoRoot) {
    // Module importieren sich gegenseitig relativ. Ein Query nur am Script-Tag
    // laedt dieselbe Datei ein zweites Mal als eigenstaendiges Modul — mit
    // doppeltem Zustand. Deshalb ist das hier ein Fehler, kein Versaeumnis.
    foreach (['/public/index.html', '/public/login.html', '/public/checkin/index.html'] as $rel) {
        $html = (string) sourceCode($repoRoot . $rel);

        preg_match_all('/<script[^>]*type="module"[^>]*>/', $html, $m);
        foreach ($m[0] as $tag) {
            assertTrue(
                strpos($tag, '?v=') === false,
                "{$rel}: Modul-Script mit Versions-Query — das erzeugt doppelte Module: {$tag}"
            );
        }
    }
});

test('Die .htaccess laesst CSS und JS revalidieren', function () use ($repoRoot) {
    // Grundregel no-cache fuer alles ohne Versionsabschnitt im Pfad: unversionierte
    // Aufrufe von CSS/JS, die HTML-Seiten sowie Check-in-App und Station (die
    // ihre Dateien per ?v= versionieren). Das lange Caching fuer css/v<Version>/
    // und js/v<Version>/ prueft der Test zu VERSIONIERTE PFADE weiter unten.
    $htaccess = (string) sourceCode($repoRoot . '/public/.htaccess');

    assertTrue(
        strpos($htaccess, 'Cache-Control "no-cache, must-revalidate"') !== false,
        'Cache-Control-Regel fehlt in public/.htaccess'
    );
    assertTrue(
        strpos($htaccess, '(css|js|html)$') !== false,
        'Die Cache-Control-Regel greift nicht fuer css/js/html'
    );
});

test('getAuthHeaders baut keinen Authorization-Header ohne Token', function () use ($repoRoot) {
    // Wächter für OI-24. `Bearer ${sessionStorage.getItem('api_token')}` ergibt
    // im Dashboard buchstäblich "Bearer null" — dort liegt nie ein Token. Ein
    // solcher Header verdrängt in api.php die Session
    // (`if (!$apiToken) session_start()`) und lässt jeden Aufruf mit 401 enden.
    //
    // Vier Monate blieb das folgenlos, weil Apache den Header verschluckte, bis
    // 3d1a30e ihn für die Token-Auth durchreichte und die CSV-Exporte lahmlegte.
    // Ein serverseitiger Test kann das nicht fangen — er sieht nur, was der
    // Client schickt. Deshalb hier, an der Quelle.
    $js = (string) sourceCode($repoRoot . '/public/js/modules/api.js');

    assertTrue(
        preg_match('/Bearer \$\{\s*sessionStorage\.getItem/', $js) === 0,
        'api.js baut einen Bearer-Header direkt aus sessionStorage — ohne Prüfung ergibt '
        . 'das "Bearer null" und bricht jeden Session-Aufruf (OI-24)'
    );
});

test('DEBUG wird aus der Umgebung abgeleitet, nicht hart gesetzt', function () use ($repoRoot) {
    // Waechter fuer den Debug-Schalter. Solange DEBUG eine handgesetzte
    // Konstante war, hing die Ruhe einer Produktivinstallation daran, dass beim
    // Merge dev -> main jemand daran denkt. In 1.4.0 hat das nicht geklappt:
    // die Check-in-PWA schrieb `debug.log("Login response:", result)` — und
    // damit das Bearer-Token — in die Konsole jedes Mitglieds.
    //
    // Der Wert wird deshalb nicht mehr gesetzt, sondern aus location.hostname
    // abgeleitet und faellt bei allem Unbekannten auf false. Dieser Test haelt
    // fest, dass niemand zum Literal zurueckkehrt.
    $files = [
        '/public/js/app.js',
        '/public/checkin/js/app.js',
        '/public/station/js/app.js',
    ];

    foreach ($files as $rel) {
        $js = (string) sourceCode($repoRoot . $rel);

        assertTrue(
            preg_match('/const\s+DEBUG\s*=\s*(?:true|false)\s*;/', $js) === 0,
            "{$rel}: DEBUG ist hart gesetzt — auf einer Produktivinstallation "
            . 'entscheidet dann der Zufall des letzten Merges ueber die Konsolenausgabe'
        );

        assertTrue(
            preg_match('/const\s+DEBUG\s*=(.*?)const\s+debug\s*=/s', $js, $m) === 1
            && strpos($m[1], 'location.hostname') !== false,
            "{$rel}: die DEBUG-Definition wertet location.hostname nicht aus"
        );
    }
});

test('Kein ungeschuetztes console.log/warn/debug in Auslieferungsskripten', function () use ($repoRoot) {
    // Der debug-Wrapper nuetzt nichts, solange direkt daneben ungeschuetzt
    // geloggt wird. console.error bleibt erlaubt: eine Fehlermeldung soll auch
    // produktiv sichtbar sein, sie traegt keine Sitzungsdaten.
    $fremdcode = ['qrcode.js', 'html5-qrcode.min.js'];

    $verstoesse = [];
    foreach (projectFiles($repoRoot . '/public', 'js') as $pfad) {
        if (in_array(basename($pfad), $fremdcode, true)) {
            continue;
        }

        $rel   = substr($pfad, strlen($repoRoot));
        $lines = sourceLines($pfad);

        foreach ($lines as $i => $line) {
            if (preg_match('/console\.(log|warn|debug)\s*\(/', $line) !== 1) {
                continue;
            }
            // Die Wrapper-Definition selbst ist der erlaubte Aufrufer.
            if (strpos($line, 'DEBUG &&') !== false) {
                continue;
            }
            $verstoesse[] = $rel . ':' . ($i + 1) . ' — ' . trim($line);
        }
    }

    assertTrue(
        $verstoesse === [],
        "Ungeschuetzte Konsolenausgabe (console.error ist erlaubt):\n  " . implode("\n  ", $verstoesse)
    );
});

test('Die Station schaltet im Vereins-LAN nicht auf DEBUG', function () use ($repoRoot) {
    // Dashboard und PWA laufen bei der Entwicklung oft ueber die LAN-Adresse des
    // Rechners — dort ist 192.168.* bewusst debug-wuerdig. Die Station nicht:
    // sie haengt als Kiosk dauerhaft im Vereins-LAN und wird genau so
    // aufgerufen. Waeren die privaten Netze dort eingeschlossen, liefe jedes
    // Stationsgeraet im Publikumsbetrieb mit offener Konsole.
    $js = (string) sourceCode($repoRoot . '/public/station/js/app.js');

    assertTrue(
        preg_match('/const\s+DEBUG\s*=(.*?)const\s+debug\s*=/s', $js, $m) === 1,
        'DEBUG-Definition der Station nicht gefunden'
    );
    assertTrue(
        strpos($m[1], 'startsWith(') === false,
        'Die Station leitet DEBUG aus einem Adresspraefix ab — im Vereins-LAN '
        . 'schaltet das jeden Kiosk auf laut'
    );
    assertTrue(
        strpos($m[1], '.local') === false,
        'Die Station erkennt .local als Entwicklungsumgebung — unter genau diesem '
        . 'Namen wird ein Kiosk im Vereinsnetz aber im Regelbetrieb aufgerufen'
    );
});

test('Keine Oberflaeche laedt externe Skripte', function () use ($repoRoot) {
    // Eine Vereinsinstallation steht oft in einem Netz ohne Internetzugang. Ein
    // Skript von einem CDN faellt dort still aus — kein Fehler, der QR-Code
    // fehlt einfach. Deshalb liegen die Bibliotheken im Paket. Zudem blockiert
    // die CSP von Check-in-PWA und Station (script-src 'self', OI-17) jede
    // fremde Quelle.
    //
    // Bis OI-17 lud die Check-in-PWA html5-qrcode von unpkg und war hier
    // ausgenommen; seither liegt es unter public/js/vendor/.
    foreach (['/public/index.html', '/public/login.html', '/public/checkin/index.html', '/public/station/index.html', '/public/abstimmung.html'] as $rel) {
        $html = (string) sourceCode($repoRoot . $rel);

        preg_match_all('/<script[^>]*\ssrc="((?:https?:)?\/\/[^"]+)"/', $html, $m);

        assertTrue(
            $m[1] === [],
            "{$rel}: laedt Skripte von aussen: " . implode(', ', $m[1])
        );
    }
});

test('Jedes Script-Tag zeigt auf eine vorhandene Datei', function () use ($repoRoot) {
    // Ohne Build-Kette faellt ein verschobenes Skript erst im Browser auf — und
    // dort nur, wenn jemand genau diese Seite oeffnet. Der Fallback-Zweig, der
    // das frueher abgefangen haette, ist mit dem CDN entfallen.
    $files = [
        '/public/index.html',
        '/public/login.html',
        '/public/checkin/index.html',
        '/public/station/index.html',
        '/public/abstimmung.html',
    ];

    $fehlend = [];
    foreach ($files as $rel) {
        $html = (string) sourceCode($repoRoot . $rel);
        $dir  = dirname($repoRoot . $rel);

        preg_match_all('/<script[^>]*\ssrc="([^"]+)"/', $html, $m);
        foreach ($m[1] as $src) {
            // Externe Quellen deckt der Test darueber ab.
            if (preg_match('#^(?:https?:)?//#', $src) === 1) {
                continue;
            }
            // OI-120: der Pfadabschnitt v<Version>/ gibt es nur als Rewrite, nicht als Ordner.
            $src  = preg_replace('#^((?:\./)?(?:css|js))/v[0-9][0-9.]*/#', '$1/', $src);
            $pfad = $dir . '/' . explode('?', $src)[0];
            if (!is_file($pfad)) {
                $fehlend[] = $rel . ' -> ' . $src;
            }
        }
    }

    assertTrue($fehlend === [], "Script-Tag ohne Datei:\n  " . implode("\n  ", $fehlend));
});

test('Oeffnende und schliessende Container-Tags sind ausgeglichen', function () use ($repoRoot) {
    // Der Browser verzeiht beides stillschweigend: ein fehlendes </div> ergaenzt
    // er am </body>, ein ueberzaehliges ignoriert er. Deshalb fiel keins davon
    // auf. 1.2.1 schloss in der PWA einen offenen Container und fuegte dabei im
    // Dashboard ein ueberzaehliges </div> ein, das bis 1.17.1 stand (OI-15).
    $files = [
        '/public/index.html',
        '/public/login.html',
        '/public/checkin/index.html',
        '/public/station/index.html',
        '/public/abstimmung.html',
    ];

    $schief = [];
    foreach ($files as $rel) {
        $html = (string) sourceCode($repoRoot . $rel);
        foreach (['div', 'main', 'section', 'form', 'table'] as $tag) {
            $auf = preg_match_all('/<' . $tag . '\b/i', $html);
            $zu  = preg_match_all('/<\/' . $tag . '\s*>/i', $html);
            if ($auf !== $zu) {
                $schief[] = "{$rel}: <{$tag}> {$auf} geoeffnet, {$zu} geschlossen";
            }
        }
    }

    assertTrue($schief === [], "Unausgeglichene Tags:\n  " . implode("\n  ", $schief));
});
test('Die Station raeumt das Fragment mit replaceState ab', function () use ($repoRoot) {
    // Waechter gegen eine Neulade-Schleife. `location.hash = ''` waere die
    // naheliegende Vereinfachung von clearHash() und genau falsch: Sie loest
    // ein hashchange aus, der Zuhoerer daneben laedt daraufhin neu, beim Laden
    // wird der Hash erneut abgeraeumt — die Station laedt sich im Kreis.
    // replaceState loest kein hashchange aus und haengt zudem keinen
    // Verlaufseintrag mit dem Token an.
    $js = (string) sourceCode($repoRoot . '/public/station/js/app.js');

    assertTrue(
        preg_match('/function clearHash\(\)\s*\{(.*?)\n\}/s', $js, $m) === 1,
        'clearHash() in public/station/js/app.js nicht gefunden'
    );
    assertTrue(
        strpos($m[1], 'replaceState') !== false,
        'clearHash() raeumt den Hash nicht mit replaceState ab'
    );
    assertTrue(
        preg_match('/location\.hash\s*=[^=]/', $m[1]) === 0,
        'clearHash() schreibt location.hash — das loest hashchange aus und ergibt '
        . 'zusammen mit dem Zuhoerer eine Neulade-Schleife'
    );
});

test('Farbwerte aus der DB landen nur ueber eine Hex-Whitelist im style-Attribut', function () use ($repoRoot) {
    // Waechter gegen die Sicherheitskorrektur vom 16.09.2026 (Terminart-/
    // Aktivitaetsfarbe in appointments.js, records.js, management.js): ohne CSP
    // (OI-17) muss ein Farbwert aus der DB vor der Verwendung in einem
    // style-Attribut gegen /^#[0-9a-f]{3,8}$/i geprueft werden, sonst sprengt
    // ein Wert wie `#fff" onmouseover="alert(1)` das Attribut. Das Muster im
    // Projekt: erst pruefen und in eine eigene Variable legen, dann erst
    // interpolieren — nie das Objektfeld selbst (${apt.color}, ${type.color})
    // direkt in den style-String schreiben.
    $ausnahmen = [
        // getSourceBadge() in records.js: 'source' ist eine im Code fest
        // verdrahtete Lookup-Tabelle (checkin_source -> Icon/Label/Farbe),
        // keine DB-Spalte — der Wert ist nicht von aussen erreichbar.
        'public/js/modules/records.js' => ['${source.color}'],
    ];

    $verstoesse = [];
    foreach (projectFiles($repoRoot . '/public/js', 'js') as $pfad) {
        $rel   = substr($pfad, strlen($repoRoot) + 1);
        $lines = sourceLines($pfad);

        foreach ($lines as $i => $line) {
            if (preg_match('/style="[^"]*\$\{[a-zA-Z_][a-zA-Z0-9_]*\.color\b/', $line) !== 1) {
                continue;
            }
            $erlaubt = false;
            foreach ($ausnahmen[$rel] ?? [] as $muster) {
                if (strpos($line, $muster) !== false) {
                    $erlaubt = true;
                }
            }
            if (!$erlaubt) {
                $verstoesse[] = $rel . ':' . ($i + 1) . ' — ' . trim($line);
            }
        }
    }

    assertTrue(
        $verstoesse === [],
        "Farbwert direkt (ohne Whitelist-Variable) im style-Attribut:\n  " . implode("\n  ", $verstoesse)
    );
});

test('Mitgliedsname landet in <option>-Listen nur maskiert', function () use ($repoRoot) {
    // Waechter gegen die Sicherheitskorrektur vom 16.09.2026: das Muster
    // `<option value="${m.member_id}">${m.surname}, ${m.name}</option>` per
    // innerHTML(+=) fand sich unabhaengig voneinander in records.js,
    // statistics.js und users.js — member.surname/member.name kommen aus der
    // DB, innerHTML maskiert nicht von selbst. Haelt fest, dass der Name dabei
    // immer durch escapeHtml() (utils.js) läuft.
    $verstoesse = [];
    foreach (projectFiles($repoRoot . '/public/js', 'js') as $pfad) {
        $rel   = substr($pfad, strlen($repoRoot) + 1);
        $lines = sourceLines($pfad);

        foreach ($lines as $i => $line) {
            if (preg_match('/<option[^>]*>\$\{/', $line) !== 1) {
                continue;
            }
            // Unmaskiert waere z.B. "${member.surname}" -- maskiert steht dort
            // "${escapeHtml(member.surname)}" (kein "}" direkt nach ".surname").
            if (preg_match('/\.surname\}|\.name\}/', $line) === 1) {
                $verstoesse[] = $rel . ':' . ($i + 1) . ' — ' . trim($line);
            }
        }
    }

    assertTrue(
        $verstoesse === [],
        "<option> mit unmaskiertem Mitgliedsnamen:\n  " . implode("\n  ", $verstoesse)
    );
});

test('Die .htaccess bildet versionierte Pfade ab und laesst sie lange cachen', function () use ($repoRoot) {
    // OI-120/OI-74: css/v<Version>/… und js/v<Version>/… zeigen auf die echten
    // Dateien; nur diese Antworten duerfen ein Jahr liegen. Die Bedingung ist
    // bewusst eng: nur schlichte .css/.js-Pfade, kein % und kein "..", weil das
    // interne Umschreiben ein zweites Mal dekodiert (%252e%252e wuerde zu "..").
    $htaccess = (string) sourceCode($repoRoot . '/public/.htaccess');

    assertTrue(str_contains($htaccess, 'RewriteCond %{REQUEST_URI} ^(.*)/(css|js)/v[0-9][0-9.]*/([A-Za-z0-9_./-]+\.(?:css|js))$'),
        'Die enge Rewrite-Bedingung fuer versionierte Pfade fehlt');
    assertTrue(str_contains($htaccess, 'RewriteCond %3 !\.\.'),
        'Die Bedingung gegen ".." im abgebildeten Pfad fehlt');
    assertTrue(str_contains($htaccess, 'RewriteRule ^(css|js)/v[0-9][0-9.]*/[A-Za-z0-9_./-]+\.(?:css|js)$ %1/%2/%3 [L,E=ES_VERSIONED:1]'),
        'Die Rewrite-Regel fuer versionierte Pfade fehlt oder setzt die Markierung nicht');
    assertTrue(preg_match('#^\s*RewriteCond %\{REQUEST_URI\} \^\(\.\*\)/\(css\|js\)/v[^\r\n]*\(\.\+\)\$#m', $htaccess) === 0,
        'Die alte, weite Bedingung (.+) steht noch in der .htaccess');
    assertTrue(preg_match('/Header set Cache-Control "public, max-age=31536000, immutable" env=(REDIRECT_)?ES_VERSIONED/', $htaccess) === 1,
        'Versionierte Pfade bekommen kein langes Caching');
});

test('Die .htaccess schickt main.css und login.css unter Version an das Buendel', function () use ($repoRoot) {
    // OI-120 Weg 1: css/v<Version>/main.css und login.css kommen als eine
    // Antwort aus public/css/bundle.php. Die Regel muss VOR der allgemeinen
    // Versionsregel stehen -- die endet mit [L] und liesse sonst die statische
    // main.css mit ihren 21 @import ausliefern.
    $htaccess = (string) sourceCode($repoRoot . '/public/.htaccess');
    $fs   = 'RewriteCond %{REQUEST_FILENAME} ^(.+)[/\x5C]css[/\x5C]v[0-9][0-9.]*(?:[/\x5C]|$)';
    $exist = 'RewriteCond %1/css/bundle.php -f';
    $cond = 'RewriteCond %{REQUEST_URI} ^(.*)/css/v[0-9][0-9.]*/(main|login)\.css$';
    $rule = 'RewriteRule ^css/v[0-9][0-9.]*/(main|login)\.css$ %1/css/bundle.php?entry=$1 [L]';
    $allg = 'RewriteCond %{REQUEST_URI} ^(.*)/(css|js)/v[0-9][0-9.]*/';

    foreach (['Pfadbedingung' => $fs, 'Existenzpruefung (-f)' => $exist, 'URL-Bedingung' => $cond, 'Regel' => $rule] as $was => $zeile) {
        assertTrue(str_contains($htaccess, $zeile), "{$was} fuer das CSS-Buendel fehlt");
    }
    // Die REQUEST_URI-Bedingung steht zuletzt: %1 in der Regel meint die zuletzt
    // gepruefte Bedingung (URL-Praefix), %1 in der -f-Bedingung die davor (Dateipfad).
    $lines = [$fs, $exist, $cond, $rule];
    $pos = array_map(static fn (string $z): int => (int) strpos($htaccess, $z), $lines);
    $sorted = $pos;
    sort($sorted);
    assertSame($sorted, $pos, 'Bedingungen und Regel des Buendels stehen nicht in der Reihenfolge Pfad, -f, URL, Regel');
    assertTrue($pos[3] - $pos[0] < 400, 'Bedingungen und Regel des Buendels gehoeren direkt zusammen');
    $posAllg = strpos($htaccess, $allg);
    assertTrue($posAllg !== false && $pos[3] < $posAllg,
        'Die Buendel-Regel muss vor der allgemeinen Versionsregel stehen');
});

test('Die .htaccess komprimiert statische Textdateien, aber kein JSON und kein PHP', function () use ($repoRoot) {
    // Kompression (OI-120). API-JSON und PHP-Ausgaben bleiben unkomprimiert:
    // Token neben Eingaben aus der Anfrage sind die Voraussetzung fuer BREACH.
    $h = (string) sourceCode($repoRoot . '/public/.htaccess');

    assertTrue(preg_match('/^\s*<IfModule mod_deflate\.c>\s*$/m', $h) === 1, 'Block <IfModule mod_deflate.c> fehlt');
    $posDeflate = strpos($h, '<IfModule mod_deflate.c>');
    assertTrue($posDeflate !== false, 'Block <IfModule mod_deflate.c> fehlt (auskommentiert?)');
    // Der Block endet am schliessenden </FilesMatch> des no-gzip-Teils; ein
    // anderes <FilesMatch "\.php$"> weiter oben in der Datei zaehlt nicht.
    $posEndFm = strpos($h, '</FilesMatch>', (int) $posDeflate);
    assertTrue($posEndFm !== false, 'FilesMatch im mod_deflate-Block fehlt');
    $block = substr($h, (int) $posDeflate, $posEndFm - (int) $posDeflate);

    assertTrue(preg_match('/^\s*AddOutputFilterByType DEFLATE ([^\r\n]*)\r?$/m', $block, $m) === 1,
        'AddOutputFilterByType DEFLATE fehlt (auskommentiert?)');
    $typen = preg_split('/\s+/', trim($m[1]));
    foreach (['text/html', 'text/css', 'text/javascript', 'application/javascript'] as $typ) {
        assertTrue(in_array($typ, $typen, true), "DEFLATE nennt {$typ} nicht");
    }
    // application/manifest+json (PWA-Manifest) ist erlaubt, JSON der API nicht.
    foreach (['application/json', 'text/json', 'text/plain'] as $typ) {
        assertTrue(!in_array($typ, $typen, true), "DEFLATE darf {$typ} nicht nennen (API, BREACH)");
    }
    assertTrue(preg_match('/^\s*<FilesMatch "\\\.php\$">\s*$/m', $block) === 1
        && preg_match('/^\s*SetEnv no-gzip 1\s*$/m', $block) === 1,
        'no-gzip fuer .php fehlt im mod_deflate-Block');

    // Spec 3.2: ohne diese Zeile kommt jede Revalidierung komprimierter Dateien als 200.
    $pos = strpos($h, 'RequestHeader edit "If-None-Match"');
    assertTrue($pos !== false, 'RequestHeader edit "If-None-Match" fehlt (gzip-ETag, Spec 3.2)');
    $vor = substr($h, 0, (int) $pos);
    $auf = strrpos($vor, '<IfModule mod_headers.c>');
    assertTrue($auf !== false && $auf > (int) strrpos($vor, '</IfModule>'),
        'Die ETag-Zeile gehoert in <IfModule mod_headers.c>');
});

test('Dashboard und Login laden jede lokale CSS- und JS-Datei ueber die Version im Pfad', function () use ($repoRoot) {
    // OI-120/OI-74. Eine einzige Referenz ohne Abschnitt laedt eine Datei unter
    // zweiter Adresse: bei einem Modul mit eigenem Zustand, bei allem anderen
    // bleibt nach einem Update die alte Fassung im Cache.
    $version = json_decode((string) sourceCode($repoRoot . '/version.json'), true)['version'];

    foreach (['/public/index.html', '/public/login.html', '/public/abstimmung.html'] as $rel) {
        $html = (string) sourceCode($repoRoot . $rel);

        // Jede href/src in einfachen oder doppelten Anfuehrungszeichen. Lokal ist
        // alles ausser http(s)://, //… und data:; jede lokale Referenz, die css/
        // oder js/ enthaelt (auch ../js/… oder /…/js/…), muss die Form
        // [./]css|js/v<Version>/… haben.
        preg_match_all('/\b(?:href|src)\s*=\s*(["\'])(.*?)\1/i', $html, $m);
        $lokal = array_filter($m[2], static function (string $ref): bool {
            return preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $ref) !== 1
                && preg_match('#(?:^|/)(?:css|js)/#', $ref) === 1;
        });
        assertTrue(count($lokal) > 0, "{$rel}: keine css/js-Referenz gefunden");

        foreach ($lokal as $ref) {
            assertTrue(
                preg_match('#^(?:\./)?(?:css|js)/v' . preg_quote($version, '#') . '/[^?"\']+$#', $ref) === 1,
                "{$rel}: {$ref} traegt nicht den Pfadabschnitt v{$version} (oder noch ?v=)"
            );
        }
    }
});
