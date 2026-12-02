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
 * Demo-Modus für öffentlich erreichbare Installationen.
 *
 * Eingeschaltet wird er über `define('DEMO_MODE', ...);` in
 * private/config/config.php — einer Datei, die nicht im Repository liegt.
 * Fehlt die Konstante, ist der Wächter wirkungslos. Wie der Wert genau
 * gelesen wird — auch bei einem unsauberen Wert wie `1` statt `true` —
 * steht bei demoModeActive().
 *
 * Die Regel lautet: GET und HEAD gehen durch, sofern die Ressource in einer
 * der drei Listen steht (DEMO_WRITE_ALLOWED, DEMO_WRITE_DENIED oder
 * DEMO_READ_ONLY) — eine unbekannte Ressource ist auch lesend gesperrt.
 * Jeder schreibende Zugriff muss ausdrücklich in DEMO_WRITE_ALLOWED stehen.
 * Eine künftig neue Ressource ist damit von selbst gesperrt, bis jemand
 * bewusst entscheidet, in welche Liste sie gehört.
 *
 * Eine Vollständigkeitsprüfung, die diese drei Listen gegen die tatsächlich
 * in api.php gerouteten Ressourcen abgleicht, führt `tests/suites/demo_mode.php`
 * durch (Abschnitt „Vollständigkeit gegen api.php") — dort auch die Kopplung
 * im Detail.
 */

/** Schreibende Zugriffe, die ein Demo-Besucher ausführen darf. */
const DEMO_WRITE_ALLOWED = [
    'login'             => ['POST'],
    'logout'            => ['POST'],
    'auth'              => ['POST'],
    'members'           => ['POST', 'PUT', 'DELETE'],
    'appointments'      => ['POST', 'PUT', 'DELETE'],
    'appointment_series' => ['POST', 'PUT', 'DELETE'],
    'records'           => ['POST', 'PUT', 'DELETE'],
    'exceptions'        => ['POST', 'PUT', 'DELETE'],
    'appointment_responses' => ['PUT', 'DELETE'],
    'work_sessions'     => ['POST', 'PUT', 'DELETE'],
    'activity_types'    => ['POST', 'PUT', 'DELETE'],
    'membership_dates'  => ['POST', 'PUT', 'DELETE'],
    'member_groups'     => ['POST', 'PUT', 'DELETE'],
    'appointment_types' => ['POST', 'PUT', 'DELETE'],
    'auto_checkin'      => ['POST'],
    'totp_checkin'      => ['POST'],
    'station'           => ['POST'],
];

/**
 * Ressourcen, deren Schreibzugriffe bewusst gesperrt sind.
 *
 * Den Sperreffekt liefert weiterhin allein das Fehlen in DEMO_WRITE_ALLOWED
 * — diese Liste selbst sperrt keinen Schreibzugriff. Seit demoRequestAllowed()
 * aber nur bekannte Ressourcen lesend durchlässt, macht ein Eintrag hier die
 * Ressource bekannt und öffnet damit GET und HEAD. Wer einen Eintrag als rein
 * kosmetisch entfernt, sperrt damit unbemerkt auch das Lesen dieser Ressource.
 *
 * Daneben hält die Liste fest, dass die Entscheidung „gesperrt" bewusst
 * getroffen wurde, damit die Vollständigkeitsprüfung „bedacht und gesperrt"
 * von „vergessen" unterscheiden kann.
 */
const DEMO_WRITE_DENIED = [
    'change_password',        // macht die veröffentlichten Zugangsdaten unbrauchbar
    'change_pin',             // sperrt den direkten Weg; über members PUT bleibt
                              // pin_hash erreichbar, das fängt der stündliche Reset auf
    'users',                  // Konten und Rollen
    'activate_user',          // Konten
    'user_status',            // Konten
    'register',               // Mailversand an fremde Adressen
    'password_reset_request', // Mailversand an fremde Adressen
    'settings',               // könnte smtp_configured setzen und den Mailschutz aufheben
    'upload-logo',            // Dateiannahme
    'import',                 // Dateiannahme
    'cleanup',                // löscht Daten
    'regenerate_token',       // erzeugt API-Zugangsmittel
    'update_check',           // fragt GitHub an und schreibt Einstellungen
    'calendar_feed',          // Abo-Links (FI-8): Besucher legen Termine mit beliebigem
                              // Text an und koennten sie als abonnierbaren Kalender
                              // unter der Projektdomain verbreiten; GET (Status) bleibt
    'polls',                  // Abstimmungen (FI-26): oeffentliche Abstimmungslinks unter der
                              // Projektdomain; GET (Liste) bleibt
    'my_polls',               // Abstimmen als angemeldetes Mitglied (FI-26): Besucher
                              // fuellten fremde Abstimmungen mit Stimmen; GET (Liste) bleibt
    'poll_public',            // Abstimmen ohne Konto (FI-26): Besucher fuellten fremde
                              // Abstimmungen mit Stimmen. Auch das Lesen ist ein POST;
                              // nur action=read geht durch (DEMO_POST_READ_ACTIONS)
];

/**
 * Ressourcen, deren POST nur lesen kann, wenn er eine bestimmte Aktion traegt.
 *
 * Die oeffentliche Abstimmungsseite fragt auch zum Lesen per POST ab. Ohne diese
 * Ausnahme zeigte jeder Link in der Demo nur einen Fehler. Jede andere Aktion
 * (vote) und ein fehlender oder unlesbarer Rumpf bleiben gesperrt: Die Sperrgruende
 * (keine fremden Stimmen, keine verbreitbaren Links) gelten unveraendert, denn
 * Besucher koennen weiterhin keine Abstimmung anlegen (polls POST gesperrt).
 */
const DEMO_POST_READ_ACTIONS = [
    'poll_public' => ['read'],
];

/**
 * Ressourcen, die ausschließlich lesen.
 *
 * Ein Eintrag hier ist eine Behauptung: „diese Ressource verändert nichts".
 * Sie trägt die Annahme, auf der die Regel „GET und HEAD gehen durch, sofern
 * die Ressource bekannt ist" (demoRequestAllowed()) ruht.
 */
const DEMO_READ_ONLY = [
    'ping',
    'appearance',
    'me',
    'version',
    'session_info',
    'my_data',
    'my_open_items',
    'statistics',
    'statistics_report',
    'available_years',
    'attendance_list',
    'import_logs',
    'export',
    'holidays',
    'calendar',     // Kalender-Feed (FI-8), nur GET/HEAD
];

/**
 * Ist der Demo-Modus eingeschaltet?
 *
 * Fällt zur sicheren Seite: Fehlt die Konstante, ist der Modus aus, und
 * `false` bleibt ein gültiges „aus" — ein Betreiber muss den Modus
 * ausdrücklich abschalten können. Aber jeder andere Wert als `true` oder
 * `false` (z. B. `1`, `'true'`, `'false'` als Zeichenkette) gilt als „an".
 *
 * Grund: Ein `define('DEMO_MODE', 1);` in der Konfigurationsdatei sollte den
 * Wächter nicht stillschweigend abschalten. Ein früherer Entwurf prüfte
 * streng auf `=== true` — damit hätte ein Tippfehler in config.php die
 * öffentliche Demo ungeschützt gelassen, ohne jeden Hinweis. Ein unsauberer
 * Wert ist ein Versehen, kein bewusstes „aus", und wird deshalb als „an"
 * behandelt; zusätzlich landet ein Hinweis im error_log, damit das Versehen
 * nicht unbemerkt bleibt.
 */
function demoModeActive(): bool
{
    if (!defined('DEMO_MODE')) {
        return false;
    }

    if (DEMO_MODE === false) {
        return false;
    }

    if (DEMO_MODE === true) {
        return true;
    }

    error_log(
        'DEMO_MODE ist gesetzt, aber weder true noch false (Wert: '
        . var_export(DEMO_MODE, true) . '). Wird als eingeschaltet behandelt, '
        . 'weil ein unsauberer Wert zur sicheren Seite fallen muss.'
    );

    return true;
}

/**
 * Darf diese Kombination aus Ressource und Methode durch?
 *
 * Reine Entscheidung ohne Nebenwirkung und ohne Rücksicht auf DEMO_MODE —
 * deshalb im Test ohne Klimmzüge prüfbar. Der Name sagt bewusst nicht
 * "Write" — die Funktion entscheidet auch über lesende Anfragen.
 */
function demoRequestAllowed(string $resource, string $method, ?string $action = null): bool
{
    $known = isset(DEMO_WRITE_ALLOWED[$resource])
          || in_array($resource, DEMO_WRITE_DENIED, true)
          || in_array($resource, DEMO_READ_ONLY, true);

    // HEAD ist semantisch ein GET ohne Körper, deshalb behandelt der Wächter
    // es hier gleich. Ob die Handler dahinter HEAD tatsächlich annehmen, ist
    // ihre Sache — heute überwiegend nein.
    if ($method === 'GET' || $method === 'HEAD') {
        return $known;
    }

    if ($method === 'POST' && isset(DEMO_POST_READ_ACTIONS[$resource])) {
        return $action !== null && in_array($action, DEMO_POST_READ_ACTIONS[$resource], true);
    }

    return in_array($method, DEMO_WRITE_ALLOWED[$resource] ?? [], true);
}

/**
 * Aktion aus dem Rohtext eines JSON-Rumpfs (nur fuer DEMO_POST_READ_ACTIONS), sonst null.
 *
 * Alles Unerwartete (kein Text, zu lang, kein JSON, keine Zeichenkette) ergibt null
 * und damit die Sperre.
 *
 * @param string|false $raw
 */
function demoActionFromBody($raw): ?string
{
    if (!is_string($raw) || strlen($raw) > 16384) {
        return null;
    }
    $data = json_decode($raw, true, 16);

    return is_array($data) && is_string($data['action'] ?? null) ? $data['action'] : null;
}

/** Aktion der laufenden Anfrage; php://input bleibt fuer den Handler dahinter lesbar. */
function demoRequestAction(): ?string
{
    return demoActionFromBody(file_get_contents('php://input', false, null, 0, 16385));
}

/** Bricht die Anfrage ab, wenn der Demo-Modus sie nicht zulässt. */
function demoGuard(string $resource, string $method): void
{
    if (!demoModeActive()) {
        return;
    }
    $action = ($method === 'POST' && isset(DEMO_POST_READ_ACTIONS[$resource])) ? demoRequestAction() : null;
    if (demoRequestAllowed($resource, $method, $action)) {
        return;
    }

    http_response_code(403);
    echo json_encode([
        'message' => 'In der Demo ist diese Funktion abgeschaltet. '
                   . 'Die vollständige Anwendung steht zum Herunterladen bereit.',
        'demo'    => true,
    ]);
    exit();
}
