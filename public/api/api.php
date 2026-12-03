<?php

/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 * 
 * Copyright (c) 2026 Martin Maier
 * 
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 */

// ============================================
// 1. HEADERS
// ============================================

// Headers
header("Content-Type: application/json; charset=UTF-8");

// Keine CORS-Header (OI-126): Dashboard, Check-in-App und Station laufen auf
// demselben Ursprung wie die API, das IoT-Terminal ist kein Browser. Bis 1.22.x
// standen hier Allow-Origin: * und Allow-Credentials: true -- eine Kombination,
// die Browser verwerfen. Browser-Anwendungen auf fremden Urspruengen werden
// nicht unterstuetzt; Fremdsysteme rufen serverseitig mit Token ab.
// Wache: tests/suites/cors_api.php.

// ============================================
// 2. INCLUDES
// ============================================

// Wartung: Während der Update-Assistent Dateien tauscht, würde ein Request alten
// und neuen Code mischen. Deshalb steht diese Prüfung vor allen übrigen Includes.
require_once '../../private/helpers/maintenance.php';
if (maintenanceActive(maintenanceFlagPath())) {
    http_response_code(503);
    header('Retry-After: 60');
    echo json_encode([
        'status'  => 'maintenance',
        'message' => 'Ein Update wird eingespielt. Bitte in einer Minute erneut versuchen.',
    ]);
    exit();
}

//Module laden
require_once '../../private/helpers/bootstrap.php';
require_once '../../private/helpers/auth.php';
require_once '../../private/helpers/rate_limiter.php';
require_once '../../private/helpers/totp.php';
require_once '../../private/helpers/utils.php';
require_once '../../private/helpers/mailer.php';
require_once '../../private/helpers/version.php';
require_once '../../private/helpers/worktime.php';
require_once '../../private/helpers/station.php';
require_once '../../private/helpers/report.php';
require_once '../../private/helpers/attendance.php';
require_once '../../private/helpers/responses.php';
require_once '../../private/helpers/share_text.php';
require_once '../../private/helpers/appointment_details.php';
require_once '../../private/helpers/recurrence.php';
require_once '../../private/helpers/holidays.php';
require_once '../../private/helpers/appointment_rules.php';
require_once '../../private/helpers/appointment_series.php';
require_once '../../private/helpers/groups.php';
require_once '../../private/helpers/group_history.php';
require_once '../../private/helpers/demo_mode.php';
require_once '../../private/helpers/open_items.php';
require_once '../../private/helpers/features.php';

// Handler laden
require_once '../../private/handlers/members.php';
require_once '../../private/handlers/appointments.php';
require_once '../../private/handlers/records.php';
require_once '../../private/handlers/exceptions.php';
require_once '../../private/handlers/users.php';
require_once '../../private/handlers/membership_dates.php';
require_once '../../private/handlers/auto_checkin.php';
require_once '../../private/handlers/totp_checkin.php';
require_once '../../private/handlers/regenerate_token.php';
require_once '../../private/handlers/change_password.php';
require_once '../../private/handlers/change_pin.php';
require_once '../../private/handlers/member_groups.php';
require_once '../../private/handlers/appointment_types.php';
require_once '../../private/handlers/statistics.php';
require_once '../../private/handlers/report_statistics.php';
require_once '../../private/handlers/export.php';
require_once '../../private/handlers/import.php';
require_once '../../private/handlers/settings.php';
require_once '../../private/handlers/user_mailer.php';
require_once '../../private/handlers/attendance_list.php';
require_once '../../private/handlers/my_data.php';
require_once '../../private/handlers/my_open_items.php';
require_once '../../private/handlers/activity_types.php';
require_once '../../private/handlers/work_sessions.php';
require_once '../../private/handlers/station.php';
require_once '../../private/helpers/update_status.php';
require_once '../../private/handlers/update_check.php';
require_once '../../private/handlers/appointment_responses.php';
require_once '../../private/handlers/appointment_series.php';
require_once '../../private/handlers/holidays.php';
require_once '../../private/handlers/calendar.php';
require_once '../../private/helpers/polls.php';
require_once '../../private/handlers/polls.php';
require_once '../../private/handlers/poll_public.php';
require_once '../../private/handlers/my_polls.php';


// ============================================
// 3. REQUEST VARIABLEN
// ============================================
$request_method = $_SERVER['REQUEST_METHOD'];

// Nur die Methoden, die die API kennt (HEAD fuer den Kalender-Feed). Bis 1.22.x
// beantwortete ein Sonderzweig OPTIONS als CORS-Preflight mit leerem 200; ohne
// CORS (OI-126) gibt es keinen Preflight mehr. Durchgereicht lieferte OPTIONS bei
// mehreren Handlern ohne default-Zweig ebenfalls ein leeres 200, und die
// CSRF-Pruefung (Abschnitt 8) kennt nur POST/PUT/DELETE -- deshalb 405 fuer alles
// Uebrige, vor Sitzung und Anmeldung.
if (!in_array($request_method, ['GET', 'HEAD', 'POST', 'PUT', 'DELETE'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD, POST, PUT, DELETE');
    echo json_encode(['message' => 'Method not allowed']);
    exit();
}

// $_GET['resource'] kann ein Array sein (?resource[]=x). api.php hat kein
// declare(strict_types=1), aber Array -> string ist auch im schwachen Modus
// keine gueltige Umwandlung: ohne diese Absicherung wuerde demoGuard() weiter
// unten mit einem TypeError abbrechen (Argument #1 muss string sein), und der
// Fehlerrumpf gaebe bei aktiviertem display_errors den Serverpfad preis. Eine
// leere Zeichenkette steht in keiner der drei Demo-Listen und faellt damit wie
// jede unbekannte Ressource zur sicheren Seite.
$resource = is_string($_GET['resource'] ?? null) ? $_GET['resource'] : '';
$id = $_GET['id'] ?? null;

// ============================================
// 4. SESSION-START (nur wo nötig)
// ============================================

// Secure-Flag nur über HTTPS setzen; berücksichtigt auch TLS-Terminierung am Proxy (Shared Hosting)
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443);

// Inaktivitaetsgrenze einer Web-Session in Sekunden.
//
// Der Wert wird hier gesetzt statt aus session.gc_maxlifetime gelesen: Die
// Anwendung bringt keine eigene php.ini mit, der Standard haengt also vom
// Hoster ab (haeufig 1440). Ein Timeout, der sich je nach Installation
// unterscheidet, ist weder dokumentierbar noch pruefbar.
define('SESSION_TIMEOUT_SECONDS', 1800);

// Session-Konfiguration (nur wenn Session gestartet wird)
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', $isHttps ? 1 : 0);   // war: fix 1
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', 1);

// Auch fuer PHPs eigene Aufraeumung setzen, damit die Session-Datei nicht
// vor Ablauf der Frist entfernt wird. helpers/auth.php liest den Wert fuer
// session_info aus derselben Quelle.
ini_set('session.gc_maxlifetime', (string) SESSION_TIMEOUT_SECONDS);


// Liste der Endpoints die Session brauchen (ohne Token)
$sessionEndpoints = ['login', 'logout', 'register'];

// Prüfe ob API-Token vorhanden ist
$apiToken = null;

if(isset($_SERVER['HTTP_AUTHORIZATION'])) {
    $auth = $_SERVER['HTTP_AUTHORIZATION'];
    if(strpos($auth, 'Bearer ') === 0) {
        $apiToken = substr($auth, 7);
    } else {
        $apiToken = $auth;
    }
}

if(!$apiToken && isset($_SERVER['HTTP_X_API_KEY'])) {
    $apiToken = $_SERVER['HTTP_X_API_KEY'];
}

if(!$apiToken && isset($_GET['api_token'])) {
    $apiToken = $_GET['api_token'];
}

// Session NUR starten wenn:
// 1. Kein Token vorhanden UND
// 2. Nicht auf öffentlichem Endpoint (außer login/logout/register)
// Der Kalender-Feed (FI-8) braucht keine Sitzung: Kalender-Apps nehmen keine
// Cookies an, jeder Abruf legte sonst eine neue Sitzungsdatei an.
// Ebenso die oeffentliche Abstimmungsseite (FI-26): Besucher haben keine Sitzung.
if (!$apiToken && $resource !== 'calendar' && $resource !== 'poll_public') {
    session_start();

    // Die Ablaufpruefung steht bei der Authentifizierung weiter unten. Hier ist
    // noch nicht entschieden, ob der Aufruf ueberhaupt eine Anmeldung braucht --
    // ein oeffentlicher Endpoint soll an einer abgelaufenen Session nicht
    // scheitern.
}

// ============================================
// 5. RATE LIMITING — steht weiter unten, hinter der Datenbankverbindung
// ============================================
//
// Die Grenze zaehlt in der Datenbank und braucht dafuer $db. Sie stand bis
// 1.13.0 hier oben und wurde ohne Datenbank gebaut -- also im Sitzungsmodus.
// Wer keine Cookies annimmt, bekam bei jeder Anfrage eine frische, leere
// Sitzung: Der Zaehler stand immer bei null, die Grenze bremste niemanden.
// Siehe Abschnitt 6.2.

// ============================================
// 5.1 DEMO-MODUS
// ============================================
// Wirkungslos, solange config.php DEMO_MODE nicht setzt.
//
// Diese Stelle ist nicht beliebig: Abschnitt 6 beendet register und
// password_reset_request mit exit(). Stuende der Waechter erst vor dem
// switch in Abschnitt 10, blieben genau die beiden Endpunkte ungeschuetzt,
// die Mail an fremde Adressen verschicken. tests/suites/demo_mode.php
// haelt diese Reihenfolge fest.
//
// Der Abschnitt heisst 5.1 und nicht 6, damit die gewachsene Nummerierung
// der uebrigen Abschnitte nicht verrutscht (Muster wie 6.1 und 7.1: ein
// eingeschobener Unterabschnitt haengt sich an die vorangehende Ganzzahl).

demoGuard($resource, $request_method);

// ============================================
// 6. ÖFFENTLICHE ENDPOINTS
// ============================================

if($resource === 'ping' && $request_method === 'GET') {
    // Prüfe ob config.php existiert
    $configPath = __DIR__ . '/../../private/config/config.php';
    
    if (!file_exists($configPath)) {
        http_response_code(503);
        echo json_encode([
            "status" => "not_installed",
            "message" => "Installation required"
        ]);
        exit();
    }
    
    // Prüfe ob Lock-File existiert
    $lockPath = __DIR__ . '/../../private/config/install.lock';
    
    if (!file_exists($lockPath)) {
        http_response_code(503);
        echo json_encode([
            "status" => "not_installed",
            "message" => "Installation not completed"
        ]);
        exit();
    }
    
    // Prüfe DB-Verbindung
    try {
        $database = new Database(appConfig()['db']);
        $testDb = $database->getConnection();
        $prefix = $database->table('');

        // Prüfe ob users Tabelle existiert
        $stmt = $testDb->query("SHOW TABLES LIKE '{$prefix}users'");
        $tableExists = $stmt->rowCount() > 0;        
        
        if (!$tableExists) {
            http_response_code(503);
            echo json_encode([
                "status" => "not_installed",
                "message" => "Database schema missing"
            ]);
            exit();
        }
        
        // Alles OK
        echo json_encode([
            "status" => "ok",
            "message" => "System ready",
            "version" => "1.0"
        ]);
        exit();
        
    } catch (Exception $e) {
        http_response_code(503);
        echo json_encode([
            "status" => "not_installed",
            "message" => "Database connection failed"
        ]);
        exit();
    }
}

// ============================================
// 6.1 Datenbank verbinden
// ============================================

//Datenbank verbinden
$database = new Database(appConfig()['db']);
$db = $database->getConnection();
$prefix = $database->table('');

// ============================================
// 6.2 RATE LIMITING
// ============================================
//
// Gezaehlt wird in der Datenbank, wie bei Anmeldung, Stations-PIN und
// Mailversand -- der Sitzungsmodus zaehlte nur, wer Cookies annimmt, und war
// damit wirkungslos: Ein Aufrufer ohne Cookie bekam bei jeder Anfrage einen
// leeren Zaehler.
//
// Die Grenze gilt fuer **unangemeldete** Aufrufe, je Adresse. Das ist genau
// die Luecke, die offen stand. Angemeldete Konten und Geraete zaehlen nicht
// mit: Ihr Missbrauch ist zurechenbar und laesst sich abschalten, und die
// heiklen Einzelwege haben ohnehin eigene, engere Grenzen (Anmeldung 5/15 min,
// Stations-PIN, Mailversand). Ein UNGUELTIGER Token gilt als unangemeldet und
// zaehlt mit -- sonst liesse sich die Grenze mit Zufallstoken umgehen, und das
// Durchprobieren von Token waere ungebremst.
//
// `ping` liegt bewusst davor: Die Statusabfrage soll ohne Datenbank
// funktionieren und keinen Schreibvorgang ausloesen.

// Den Token-Inhaber schon hier bestimmen; die Authentifizierung weiter unten
// nutzt dasselbe Ergebnis, es wird also nur einmal nachgeschlagen.
$tokenUser = null;
if ($apiToken) {
    $stmt = $db->prepare("SELECT user_id, member_id, role, is_active, email, api_token_expires_at, device_type
                          FROM {$prefix}users
                          WHERE api_token = ?");
    $stmt->execute([$apiToken]);
    $tokenUser = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// Als angemeldet gilt nur ein Token, der auch WIRKLICH traegt: Dass eine Zeile
// dazu existiert, genuegt nicht. Ein deaktiviertes Konto und ein abgelaufener
// Token laufen weiter unten in den 401 -- wuerden sie hier schon als angemeldet
// gelten, koennte ein ausgetretenes Mitglied oder ein ausgemustertes Geraet die
// API ungebremst anfragen (belegt: 160 Aufrufe mit dem Token eines
// deaktivierten Kontos, kein einziger 429). Dieselben zwei Bedingungen prueft
// der Auth-Block danach noch einmal; sie stehen hier bewusst doppelt, damit die
// Grenze nicht von der Reihenfolge weiter unten abhaengt.
$tokenTraegt = $tokenUser !== null
    && $tokenUser['is_active']
    && (empty($tokenUser['api_token_expires_at'])
        || new DateTime($tokenUser['api_token_expires_at']) >= new DateTime());

// Eine ABGELAUFENE Browser-Sitzung gilt hier dagegen weiter als angemeldet: Die
// Zeitueberschreitung greift erst im Auth-Block. Das ist bewusst so -- dafuer
// braucht es eine echte Anmeldung vorher, und ein Cookie laeuft nur mit dem
// Browser mit, der es bekommen hat.
// Kalender-Feed (FI-8): Ein Abruf mit gueltigem Abo-Token zaehlt nicht mit.
// Kalenderanbieter rufen alle Feeds von wenigen eigenen Adressen ab und
// liefen sonst in die Grenze. Ein ungueltiger Token zaehlt wie jeder
// unangemeldete Aufruf -- das bremst das Durchprobieren.
// Bei ausgeschalteter Funktion wird der Token gar nicht nachgeschlagen: Der
// Abruf zaehlt wie jeder unangemeldete Aufruf, und die Tabelle calendar_feeds
// wird nicht beruehrt (vor dem Migrationsschritt gibt es sie noch nicht).
// Ebenso im Demo-Betrieb: Dort gibt es keine Feeds (handleCalendarDownload()
// antwortet 404), jeder Abruf zaehlt also wie ein unangemeldeter.
$calendarFeedOwner = ($resource === 'calendar' && !demoModeActive()
                      && isFeatureEnabled($db, $database, 'calendar_feed'))
    ? calendarFeedOwner($db, $prefix, $_GET['token'] ?? null)
    : null;

$istAngemeldet = $tokenTraegt || isset($_SESSION['user_id']) || $calendarFeedOwner !== null;

if (!$istAngemeldet) {
    $rateLimiter = new RateLimiter($db, $database);

    // API Rate Limit: 150 Requests pro Minute je Adresse. Hinter einem Proxy die
    // des Besuchers (config.php: trusted_proxies), sonst teilten sich alle einen Zaehler.
    if (!$rateLimiter->check(currentClientIp(), 'api_request', 150, 60)) {
        http_response_code(429);
        echo json_encode([
            "message" => "Rate limit exceeded",
            "retry_after" => 60
        ]);
        exit();
    }
}

// KALENDER-FEED (FI-8, oeffentlich; das Token in der URL ist der Zugang)
if ($resource === 'calendar') {
    handleCalendarDownload($db, $database, $request_method, $calendarFeedOwner);
    exit();
}

// TERMINABSTIMMUNG OHNE KONTO (FI-26, oeffentlich; das Token im Rumpf ist der Zugang)
if ($resource === 'poll_public') {
    handlePublicPoll($db, $database, $request_method);
    exit();
}

// APPEARANCE
if($resource === 'appearance' && $request_method === 'GET') {
    getAppearance($db, $database);
    exit();
}

// LOGIN
if($resource === 'login' && $request_method === 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    $result = login($db, $database, $data->email, $data->password);
    if (!$result['success']) {
        $code = ($result['code'] === 'RATE_LIMIT_EXCEEDED') ? 429 : 401;
        http_response_code($code);
    }
    echo json_encode($result);
    exit();
}

// PWA LOGIN (Token-basiert)
if($resource === 'auth' && $request_method === 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    echo json_encode(loginWithToken($db, $database, $data->email, $data->password));
    exit();
}

// LOGOUT
if($resource === 'logout' && $request_method === 'POST') {
    // Session wurde oben bereits gestartet
    echo json_encode(logout());
    exit();
}

// REGISTRATION (öffentlich, Session für Rate-Limit)
if($resource === 'register' && $request_method === 'POST') {
    // Session wurde oben bereits gestartet (für Rate-Limiting)
    $result = registerNewUser($db, $database);
    echo json_encode($result);
    exit();    
}


// PASSWORD RESET REQUEST (öffentlich)
if($resource === 'password_reset_request' && $request_method === 'POST') {
    handlePasswordResetRequest($db, $database, $request_method);
    exit();
}

// ============================================
// 7. AUTHENTIFIZIERUNG (geschützte Endpoints)
// ============================================

// Globale Auth-Variablen
$isTokenAuth = false;
$authUserId = null;
$authUserRole = null;
$authMemberId = null;
$authDeviceType = null;   // nur bei Geraete-Token gesetzt: totp_location | auth_device | kiosk

// Token-Authentifizierung
if($apiToken) {
    //error_log("Token Auth: Token received, length=" . strlen($apiToken));
    
    // $tokenUser steht schon aus Abschnitt 6.2 bereit (die Rate-Grenze zaehlt
    // je Konto und musste den Inhaber dafuer kennen) -- kein zweiter Nachschlag.
    if(!$tokenUser || !$tokenUser['is_active']) {
        //error_log("Token Auth: Invalid token");
        http_response_code(401);
        echo json_encode(["message" => "Invalid or inactive API token"]);
        exit();
    }

    // Prüfe Token-Ablauf
    if($tokenUser['api_token_expires_at']) {
        $expiresAt = new DateTime($tokenUser['api_token_expires_at']);
        $now = new DateTime();
        
        if($now > $expiresAt) {
            http_response_code(401);
            echo json_encode([
                "message" => "API token expired",
                "expired_at" => $tokenUser['api_token_expires_at'],
                "hint" => "Contact administrator to regenerate token"
            ]);
            exit();
        }
    }
    
    $isTokenAuth = true;
    $authUserId   = intval($tokenUser['user_id']);
    $authUserRole = $tokenUser['role'];
    $authMemberId = $tokenUser['member_id'] ? intval($tokenUser['member_id']) : null;
    $authDeviceType = $tokenUser['device_type'] ?? null;

    // Für Kompatibilität mit auth-Hilfsfunktionen (isAdmin(), isAdminOrManager()
    // etc.), die $_SESSION['role'] lesen: Die Token-Daten stehen im
    // $_SESSION-Array — aber OHNE session_start(), also nur im Arbeitsspeicher
    // dieser einen Anfrage. Nichts wird gespeichert, kein Cookie gesetzt.
    //
    // Bis 1.13.0 wurde hier eine echte Session gestartet und überschrieben. Das
    // schützte zwar davor, dass ein Token die Rechte einer fremden Anmeldung
    // erbt — erledigte aber zugleich die Anmeldung im selben Browser: Der
    // nächste Aufruf nur mit Cookie lief in 401 "Token-created session cannot
    // be used without the token", für den Nutzer ein grundloser Rauswurf
    // (OI-25). Im Arbeitsspeicher gilt beides: Der Token bestimmt allein, wer
    // bedient wird, und die Sitzung des Browsers bleibt unberührt.
    //
    // $_SESSION ist ohne aktive Session ein gewöhnliches Array. Alle Helfer
    // lesen es unverändert; ein späterer session_start() in derselben Anfrage
    // würde es allerdings aus dem Speicher der Sitzung neu füllen — im
    // Token-Zweig ruft ihn niemand auf (Gegenprobe: tests/suites/token_session_api.php).
    $_SESSION['user_id']   = $authUserId;
    $_SESSION['role']      = $authUserRole;
    $_SESSION['email']     = $tokenUser['email'];
    $_SESSION['logged_in'] = true;
    $_SESSION['auth_type'] = 'token';
} else {
    //error_log("Session Auth: No token, checking session");
    
    if(!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        http_response_code(401);
        echo json_encode(["message" => "Unauthorized"]);
        exit();
    }

    // Eine Session, die ein Token angelegt hat, darf ohne dieses Token nicht
    // weiterverwendet werden: Wer nur das PHPSESSID-Cookie weiterreicht,
    // umginge sonst alle Einschraenkungen, die am Token haengen (z. B. die
    // Kiosk-Sperre weiter unten). Dieser Zweig laeuft nur ohne Token, das
    // Cookie allein reicht hier also nicht.
    // Seit OI-25 legt der Token-Zweig selbst keine Session mehr an; die
    // Pruefung bleibt fuer Sessions, die eine aeltere Fassung gestartet hat
    // und die im Browser noch liegen.
    // login() in helpers/auth.php entfernt auth_type seit 1.3.0 aktiv per
    // unset() (Regeneration einer zuvor per Token gestarteten Session),
    // Dashboard-Sessions sind davon also nicht betroffen.
    if(($_SESSION['auth_type'] ?? null) === 'token') {
        session_unset();
        session_destroy();
        http_response_code(401);
        echo json_encode(["message" => "Token-created session cannot be used without the token"]);
        exit();
    }

    // Session-Timeout prüfen (optional, falls du serverseitig auch timeout willst)
    $sessionLifetime = SESSION_TIMEOUT_SECONDS;
    
    if(isset($_SESSION['last_activity'])) {
        $inactiveTime = time() - $_SESSION['last_activity'];
        
        if($inactiveTime > $sessionLifetime) {
            // Session abgelaufen
            session_unset();
            session_destroy();
            http_response_code(401);
            echo json_encode(["message" => "Session expired due to inactivity"]);
            exit();
        }
    }

    // Session verlängern: Last Activity aktualisieren
    $_SESSION['last_activity'] = time();

    // Letzter Schreibzugriff auf die Sitzung -- jetzt freigeben. PHP sperrt die
    // Sitzungsdatei bis zum Schliessen; offen gelassen liefen alle parallelen
    // Abrufe des Dashboards nacheinander, und jeder wartende belegte einen
    // PHP-Prozess. $_SESSION bleibt lesbar, Schreiben danach ginge still
    // verloren (Waechter: tests/suites/session_lock_api.php).
    session_write_close();

    $authUserId = intval($_SESSION['user_id']);
    $authUserRole = $_SESSION['role'];
    
    $stmt = $db->prepare("SELECT member_id, device_type FROM {$prefix}users WHERE user_id = ?");
    $stmt->execute([$authUserId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $authMemberId = $result && $result['member_id'] ? intval($result['member_id']) : null;
    // Auch in der Session-Authentifizierung bekannt, damit die Kiosk-Sperre
    // unten unabhaengig vom Anmeldeweg greift.
    $authDeviceType = $result['device_type'] ?? null;
    
    //error_log("Session Auth: User ID: $authUserId, Role: $authUserRole, Member ID: " . ($authMemberId ?? 'NULL'));
}

// ============================================
// 7.1 KIOSK-TOKEN: nur die Station selbst
// ============================================
// Ein Kiosk ist Tastatur und Bildschirm; die Identitaet des Mitglieds prueft
// der Server ueber die PIN. Darum darf ein Kiosk-Token weder auto_checkin
// (dort buergt das Geraet) noch irgendeine Liste aufrufen — ein gestohlenes
// Token waere sonst ein Generalschluessel (Spec 8).
if ($authUserRole === 'device' && $authDeviceType === 'kiosk'
    && !in_array($resource, ['station', 'version'], true)) {
    http_response_code(403);
    echo json_encode(["message" => "Kiosk devices may only use the station resource"]);
    exit();
}

// ============================================
// ME ENDPOINT
// ============================================

if($resource === 'me' && $request_method === 'GET') {

    // features (OI-62): der eine Kanal, ueber den Dashboard und PWA erfahren,
    // welche Funktionen an sind -- me rufen beide beim Start ohnehin auf.
    if($isTokenAuth) {
        echo json_encode([
            "user_id" => $authUserId,
            "email" => $_SESSION['email'] ?? "token-auth",
            "role" => $authUserRole,
            "member_id" => $authMemberId,
            "auth_type" => "token",
            "features" => enabledFeatures($db, $database)
        ]);
    } else {
        // member_id gehoert in beide Zweige (OI-87): Das Dashboard meldet sich
        // per Sitzung an, und ohne dieses Feld weiss es nicht, welches Mitglied
        // zum angemeldeten Konto gehoert -- jede Regel "eigener Eintrag" lief
        // dort ins Leere. $authMemberId ist oben fuer beide Wege ermittelt.
        echo json_encode([
            "user_id" => $_SESSION['user_id'],
            "email" => $_SESSION['email'],
            "role" => $_SESSION['role'],
            "member_id" => $authMemberId,
            "auth_type" => "session",
            "features" => enabledFeatures($db, $database)
        ]);
    }
    exit();
}

// ============================================
// CSRF-SCHUTZ FÜR SESSION-AUTH
// ============================================

// Nur für Session-Auth (nicht Token) und bei modifizierenden Operationen
if(!$isTokenAuth && in_array($request_method, ['POST', 'PUT', 'DELETE'])) {

    //Von CSRF ausgenommen
    $excludedResources = ['login', 'logout', 'auth', 'regenerate_token','import','register','upload-logo'];
    
    // Login und Logout sind ausgenommen
    if(!in_array($resource, $excludedResources)) {
        
        $csrfToken = null;

        if($request_method === 'DELETE') {
                // Bei DELETE: Token aus Query-Parameter
                $csrfToken = $_GET['csrf_token'] ?? null;
        } else {
            // Bei POST/PUT: Token aus Request-Body
            $data = json_decode(file_get_contents("php://input"));
            $csrfToken = $data->csrf_token ?? null;                                
        }
        //error_log("POST/PUT - Session CSRF Token: " . ($_SESSION['csrf_token'] ?? 'NULL'));
        
        if(!$csrfToken || !validateCSRFToken($csrfToken)) {
            //error_log("CSRF VALIDATION FAILED!");
            http_response_code(403);
            echo json_encode(["message" => "Invalid CSRF token"]);
            exit();
        }        
    }
    else if($resource === 'import')
    {
    // CSRF-Token aus $_POST (FormData) lesen, nicht aus JSON-Body
        $csrfToken = $_POST['csrf_token'] ?? null;
        
        if (!$csrfToken || !validateCSRFToken($csrfToken)) {
            http_response_code(403);
            echo json_encode(["message" => "Invalid CSRF token"]);
            exit();
        }
    }
}        

// ============================================
// 10. ROUTING
// ============================================

// Abgeschaltete Funktionen (OI-62): Haengt die Ressource vollstaendig an
// einer Funktion (FEATURES in private/helpers/features.php), endet die
// Anfrage hier mit 403 FEATURE_DISABLED -- kein Handler kann die Pruefung
// vergessen. Teilpfade pruefen an ihrer Stelle mit requireFeature().
$sperrendeFunktion = featureForResource($resource);
if ($sperrendeFunktion !== null) {
    requireFeature($db, $database, $sperrendeFunktion);
}

// renderReport() (private/helpers/report.php) wirft InvalidArgumentException,
// wenn einem Bericht ein Pflichtschluessel fehlt -- ein Vertragsbruch zwischen
// Handler und Renderer, kein Nutzerfehler. Ungefangen wuerde sie den Dispatch
// verlassen: bei display_errors=Off eine leere 500-Antwort, bei
// display_errors=On der Serverpfad samt Zeilennummer. Derselbe Grundsatz wie
// bei der $resource-Absicherung oben, nur dass sich der Fehler hier nicht
// durch Validieren vor dem Aufruf vermeiden laesst -- der Fang muss zentral
// um den Dispatch stehen, weil mehrere Ressourcen (statistics_report, export)
// ueber renderReport() ausliefern.
try {
    switch($resource) {
    case 'available_years':
        handleAvailableYears($db, $database, $request_method, $id);
        break;
    case 'members':
        handleMembers($db, $database, $request_method, $id, $authUserId, $authMemberId);
        break;
    case 'appointments':
        handleAppointments($db, $database, $request_method, $id);
        break;
    case 'appointment_series':
        handleAppointmentSeries($db, $database, $request_method, $id);
        break;
    case 'records':
        handleRecords($db, $database, $request_method, $id);
        break;
    case 'exceptions':
        handleExceptions($db, $database, $request_method, $id);
        break;
    case 'users':
        handleUsers($db, $database, $request_method, $id, $authUserId);
        break;
    case 'membership_dates':
        handleMembershipDates($db, $database, $request_method, $id);        
        break;    
    case 'member_groups':
        handleMemberGroups($db, $database, $request_method, $id);
        break;        
    case 'appointment_types':
        handleAppointmentTypes($db, $database, $request_method, $id);
        break;
    case 'appointment_responses':
        handleAppointmentResponses($db, $database, $request_method, $authUserId, $authUserRole, $authMemberId);
        break;
    case 'activity_types':
        handleActivityTypes($db, $database, $request_method, $id);
        break;
    case 'work_sessions':
        handleWorkSessions($db, $database, $request_method, $id,
                           $authUserId, $authMemberId, $isTokenAuth);
        break;        
    case 'statistics':
        handleStatistics($db, $database, $request_method, $authUserId, $authUserRole, $authMemberId);
        break;
    case 'statistics_report':
        handleStatisticsReport($db, $database, $request_method, $authUserRole, $authMemberId);
        break;
    case 'auto_checkin':
        handleAutoCheckin($db, $database, $request_method, $authUserId, $authUserRole, $authMemberId, $isTokenAuth);
        break;        
    case 'totp_checkin':
        handleTotpCheckin($db, $database, $request_method, $authUserId, $authUserRole, $authMemberId, $isTokenAuth);
        break;        
    case 'regenerate_token':
        handleTokenRegeneration($db, $database, $request_method, $authUserId);
        break;                
    case 'change_password':
        handlePasswordChange($db, $database, $request_method, $authUserId);
        break;
    case 'change_pin':
        handlePinChange($db, $database, $request_method, $authUserId, $authMemberId);
        break;
    case 'export':
        handleExport($db, $database, $request_method, $authMemberId);
        break;
    case 'import':
        handleImport($db, $database, $request_method);
        break;
    case 'settings':
        handleSettings($db, $database, $request_method,$authUserId);
        break;
    case 'upload-logo':
        uploadLogo($db, $database, $request_method,$authUserId);
        break;
    case 'attendance_list':
        handleAttendanceList($db, $database, $request_method, $id);
        break;
    case 'activate_user':
        handleUserActivation($db, $database, $request_method);
        break;    
    case 'user_status':
        handleUserStatus($db, $database, $request_method);
        break;    
    case 'import_logs':
        handleImportLogs($db, $database, $request_method, $id);
        break;
    case 'cleanup':
        handleCleanup($db, $database, $request_method);
        break;
    case 'my_data':
        handleMyData($db, $database, $request_method, $authUserId);
        break;
    case 'my_open_items':
        handleMyOpenItems($db, $database, $request_method, $authUserRole, $authMemberId);
        break;
    case 'my_polls':
        handleMyPolls($db, $database, $request_method, $authUserRole, $authMemberId);
        break;
    case 'session_info':
        getSessionStatus($request_method);
        break;
    case 'version':
        getVersion($authUserRole, $db, $database);
    break;
    case 'update_check':
        handleUpdateCheck($db, $database, $request_method);
        break;
    case 'station':
        handleStation($db, $database, $request_method, $authUserId, $authUserRole, $authDeviceType);
        break;
    case 'holidays':
        handleHolidays($db, $database, $request_method);
        break;
    case 'calendar_feed':
        handleCalendarFeed($db, $database, $request_method, $authUserId, $authMemberId);
        break;
    case 'polls':
        handlePolls($db, $database, $request_method, $id, (int) $authUserId);
        break;

    default:
        http_response_code(404);
        echo json_encode([
            "message" => "Endpoint not found",
            "resource" => $resource
        ]);
        exit();
    }
} catch (InvalidArgumentException $e) {
    error_log("Report error (resource={$resource}): " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["message" => "Fehler beim Erstellen des Berichts"]);
    exit();
}

?>
