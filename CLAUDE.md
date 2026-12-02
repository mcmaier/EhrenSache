# CLAUDE.md – EhrenSache

Anwesenheitserfassung, Termin- und Mitgliederverwaltung für ehrenamtliche Organisationen
(Musikvereine, Sportvereine etc.). Statistische Auswertung von Anwesenheit und Pünktlichkeit
nach Terminen und Gruppen, seit 1.2.0 zusätzlich Arbeitszeiterfassung.

**Version:** siehe `version.json` · **Arbeitsbranch:** `dev` · **Release-Branch:** `main`

---

## Dokumentenkarte

Diese Datei ist der Einstieg. Details stehen in eigenen Dokumenten — dort nachlesen,
statt sie hier zu duplizieren:

| Dokument | Inhalt | Im Repo? |
|---|---|---|
| `README.md` | Installation, Systemvoraussetzungen, Nutzersicht | ja |
| `API.md` | Vollständige REST-Referenz aller Ressourcen | ja |
| `CHANGELOG.md` | Versionshistorie | ja |
| `SECURITY.md` | Meldeweg für Lücken, unterstützte Versionen, Offenlegungsgrenze | ja |
| `DATENSCHUTZ.md` | DSGVO-Anforderungen, Löschfristen, Betroffenenrechte | ja |
| `DISCLAIMER.md`, `LICENSE` | Rechtliches | ja |
| `public/checkin/README.md` | PWA für mobilen Check-in | ja |
| `public/station/README.md` | PWA für die virtuelle Station (Kiosk) | ja |
| `docs/DEMO.md` | **Öffentliche Demo betreiben: Installation, Einstellungen, Cronjob, Prüfliste** | ja |
| `docs/OPEN-ITEMS.md` | **Offene Entscheidungen, Restarbeiten, bewusst Verworfenes** | ja |
| `docs/FEATURE-IDEAS.md` | **Ideen für künftige Funktionen — unverbindlich, nicht geplant** | ja |
| `docs/project_history.md` | **Warum das System so gebaut ist: Grundsatzentscheidungen und verworfene Wege (seit 11/2025)** | ja |
| `docs/testplan.md` | Manueller Testplan nach Feature-Bereichen | ja |
| `docs/superpowers/specs/` | Design-Spezifikationen je Feature | ja |
| `docs/superpowers/plans/` | Umsetzungspläne je Feature (Prozessprotokolle) | nein (ignoriert) |
| `test_credentials.md` | Zugangsdaten Testsystem | nein (ignoriert) |

Alles ab `docs/OPEN-ITEMS.md` ist zwar im Repository, aber über `.gitattributes`
(`export-ignore`) aus dem ZIP-Download ausgenommen — sichtbar für Beitragende, nicht im
Installationspaket eines Vereins.

**Vor dem Start einer Aufgabe:** `docs/OPEN-ITEMS.md` lesen. Dort steht, was bereits
entschieden und was bewusst verworfen wurde — das verhindert doppelte Diskussionen.

**Bei Architektur-, Technologie- oder Produktfragen** zusätzlich `docs/project_history.md`
lesen: die Begründungen hinter dem heutigen Aufbau, einschließlich einer Liste verworfener
Wege, die nicht erneut vorgeschlagen werden sollen. Bei Widerspruch gilt der Code; die Datei
wird nur ergänzt, wenn eine Grundsatzentscheidung fällt oder gekippt wird.

**Sicherheitsfunde:** `docs/OPEN-ITEMS.md` ist öffentlich. Ungepatchte Lücken, die ohne
vorherigen Zugang ausnutzbar sind oder eine Rechteausweitung erlauben, dort **nicht**
eintragen — Ablauf in `SECURITY.md`.

---

## Lizenz

Ausschließlich **AGPL-3.0** (seit 2026-12-01, vorher dual mit kommerzieller Lizenz; Begründung
in `docs/project_history.md`, Kapitel 10). Beiträge kommen unter der AGPL herein, keine CLA.
Keine Zusatzbeschränkungen formulieren (etwa „nur gemeinnützig“) — die AGPL lässt sie nicht zu.

Jede PHP- und JS-Datei trägt den Copyright-Header (Vorlage: `public/js/app.js`) — bei neuen
Dateien übernehmen.

## Tech-Stack

| Schicht    | Technologie                        |
|------------|------------------------------------|
| Backend    | PHP 8+ (Vanilla), MySQL 5.7+ / MariaDB 10.4+ |
| Frontend   | Vanilla HTML + JS (ES6 Modules), kein Build-Step |
| API        | REST, JSON                         |
| Auth       | Session (Web), Bearer Token (API/PWA), TOTP (Geräte) |
| IoT        | ESP32, TOTP-Verifikation via REST  |
| PWA        | Service Worker, Web App Manifest   |

## Projektstruktur

```
EhrenSache/
├── version.json                # Version, Build-Datum, requires (PHP, Erweiterungen) – einzige Quelle
├── private/                    # NICHT öffentlich zugänglich
│   ├── config/
│   │   ├── config.php          # Zugangsdaten und Schalter, reine Daten (nicht im Repo!)
│   │   ├── config_example.php  # Vorlage für config.php (Array-Form)
│   │   ├── install.lock        # Existiert nach erfolgreicher Installation
│   │   └── mail_config.php
│   ├── handlers/               # API-Logik, je ein File pro Ressource
│   │   ├── members.php, appointments.php, records.php, exceptions.php
│   │   ├── users.php, membership_dates.php, member_groups.php
│   │   ├── appointment_types.php, appointment_responses.php, activity_types.php
│   │   ├── work_sessions.php   # Arbeitszeiterfassung
│   │   ├── statistics.php, export.php, import.php, settings.php
│   │   ├── attendance_list.php, my_data.php, my_open_items.php, my_polls.php
│   │   ├── auto_checkin.php, totp_checkin.php, station.php
│   │   ├── regenerate_token.php, change_password.php, change_pin.php, user_mailer.php
│   │   ├── calendar.php        # Kalender-Abo: Verwaltung calendar_feed und öffentlicher Feed calendar
│   │   ├── polls.php, poll_public.php # Terminabstimmung ohne Konto (FI-26): Verwaltung und öffentliche Teilnahme
│   │   └── update_check.php    # Update-Prüfung auf Knopfdruck
│   ├── helpers/
│   │   ├── auth.php            # login(), requireRole(), isAdmin(), isDevice(), CSRF
│   │   ├── bootstrap.php       # appConfig(), BASE_URL, DEMO_MODE – ersetzt require auf config.php
│   │   ├── config_reader.php   # liest config.php in beiden Formen, Defaults, schreibt die neue
│   │   ├── database.php        # Klasse Database (bis 1.5.1 in config.php)
│   │   ├── maintenance.php     # Wartungsflag, api.php prüft es vor allen Includes
│   │   ├── updater.php         # Updater: Phasen apply und verify
│   │   ├── update_source.php, update_package.php, update_swap.php, update_status.php  # dessen Bausteine
│   │   ├── requirements.php    # requires aus version.json: PHP-Version, Erweiterungen
│   │   ├── worktime.php        # Fachlogik Arbeitszeit (Dauer, Validierung, Statistik)
│   │   ├── responses.php       # Regeln und Abfragen der Terminrückmeldung (FI-1)
│   │   ├── member_activity.php # Aktiv/Inaktiv-Zeiträume
│   │   ├── groups.php          # Fachlogik Untergruppen: Bezeichnung, Sortierung (FI-14, 1.8.0)
│   │   ├── station.php         # Fachlogik virtuelle Station (Kiosk): Code, PIN-Prüfung, Sperre
│   │   ├── open_items.php      # Offene Punkte je Mitglied, FI-17
│   │   ├── ical.php            # ICS-Erzeugung
│   │   ├── calendar_feed_schema.php # Tabelle calendar_feeds anlegen, für den Migrationsschritt
│   │   ├── polls.php, poll_schema.php # Fachlogik Terminabstimmung; pollsMigrate() legt die Tabellen an (Migrationsschritt 1.23.1 → 1.24.0)
│   │   ├── appointment_create.php # appointmentCheck()/appointmentCreate(), von POST appointments und polls genutzt
│   │   ├── migrations.php      # Ausführung der Migrationskette
│   │   ├── version.php         # Liest version.json
│   │   ├── branding.php, mail_template.php, mailer.php
│   │   └── rate_limiter.php, totp.php, utils.php
│   ├── migrations/
│   │   ├── manifest.php        # Kette from → to; einzige Datei, die beim Anlegen geändert wird
│   │   └── <von-version>.php   # z. B. 1.2.5.php mit migrate_1_2_5()
│   ├── email_templates/        # base.html + Vorlagen (Aktivierung, Reset, Verifikation)
│   ├── setup/
│   │   └── ehrensache_db.sql   # Schema, Tabellennamen als {PREFIX}<name>
│   └── uploads/
│
└── public/                     # Web-Root der Domain zeigt hierher!
    ├── index.html              # Hauptanwendung (Dashboard)
    ├── login.html, reset_password.php, verify_email.php
    ├── favicon.ico, robots.txt, .htaccess
    ├── api/
    │   └── api.php             # Einziger API-Einstiegspunkt (Router)
    ├── js/
    │   ├── config.js           # Automatische API-Basispfad-Erkennung
    │   ├── theme.js            # Wird früh geladen (Branding, Farben)
    │   ├── app.js              # Einstiegspunkt, Redirect-Loop-Schutz, debug-Logger
    │   ├── login.js
    │   └── modules/            # api, auth, ui, members, appointments, records,
    │                           # exceptions, users, devices, profile, management,
    │                           # settings, statistics, worktime, responses, grouping,
    │                           # import_export, open_items, calendar_feed, polls, utils
    ├── css/
    │   ├── variables.css, reset.css, main.css, responsive.css, utilities.css, login.css
    │   ├── components/         # buttons, cards, forms, modals, tables, badges,
    │   │                       # calendar, pagination, toast
    │   └── sections/           # sidebar, content, settings, statistics
    ├── assets/                 # logo-default.png etc.
    ├── uploads/                # Hochgeladenes Logo etc.
    ├── checkin/                # PWA für Mobile Check-in (eigener Service Worker)
    ├── station/                # PWA virtuelle Station (Kiosk)
    ├── abstimmung.html         # Öffentliche Abstimmungsseite (js/poll_public.js, js/poll_dates.js, css/abstimmung.css)
    ├── install/index.php       # Setup-Wizard (nach Installation via .htaccess gesperrt)
    └── update/index.php        # Update-Wizard: holt das Paket (Schritt 0), fährt die Migrationskette

tests/                          # PHP-Testharness, siehe Abschnitt Testing
docs/                           # Specs, Pläne, offene Punkte – NICHT im Repo
```

## API-Architektur

Einziger Einstiegspunkt: `public/api/api.php`

Request-Parameter: `?resource=<name>&id=<id>`

**Ablauf in api.php:**
1. Headers setzen
2. Includes laden (Bootstrap, helpers, alle handlers)
3. Request-Variablen lesen (`$resource`, `$id`, `$request_method`)
4. Session starten (nur ohne Bearer Token)
5. Rate Limiting prüfen
6. Öffentliche Endpoints (ping, login, register, password_reset)
7. Authentifizierung (Session oder Bearer Token → `$authUserId`, `$authUserRole`)
8. CSRF-Prüfung (für POST/PUT/DELETE via Session)
9. Routing via `switch($resource)` → Handler-Funktion aufrufen

**Ressourcen:** members, appointments, records, exceptions, users, membership_dates,
member_groups, appointment_types, appointment_responses, activity_types, work_sessions,
statistics, available_years, calendar_feed, calendar, polls, poll_public, my_polls,
auto_checkin, totp_checkin, station, regenerate_token, change_password, change_pin, export,
import, import_logs, settings, upload-logo, attendance_list, activate_user, user_status,
cleanup, my_data, my_open_items, session_info, version, update_check, ping — Details in `API.md`.

**Authentifizierungsmethoden:**
- `Authorization: Bearer <token>` Header
- `X-API-Key: <token>` Header
- `?api_token=<token>` Query-Parameter (Geräte)
- Session (Web-Browser)

## Datenbank

**Tabellenpräfix:** Alle Tabellen tragen ein konfigurierbares Präfix. Im Schema steht
`{PREFIX}`, zur Laufzeit liefert `$database->table('members')` den vollen Namen.
Tabellennamen nie hart codieren.

**Kernentitäten**

| Tabelle | Inhalt |
|---|---|
| `users` | Login-Accounts (optional mit member verknüpft) |
| `members` | Vereinsmitglieder (Stammdaten) |
| `member_groups`, `member_group_assignments` | Gruppen/Abteilungen und Zuordnung |
| `membership_dates` | Aktiv/Inaktiv-Zeiträume pro Mitglied |
| `appointments` | Termine mit Typ und Gruppenzuordnung |
| `appointment_types`, `appointment_type_groups` | Terminarten und ihre Gruppen |
| `appointment_responses` | Terminrückmeldungen: Zusage, Absage, Unsicher je Mitglied und Termin |
| `records` | Anwesenheitserfassungen |
| `exceptions` | Entschuldigungen, Zeitkorrekturen |
| `activity_types` | Tätigkeitsarten der Arbeitszeiterfassung |
| `work_sessions` | Arbeitszeitsitzungen (Start/Ende, Nachweis) |
| `work_session_log` | Änderungshistorie zu work_sessions |
| `system_settings` | Konfiguration (Organisation, Farben, Logo, Pagination, Arbeitszeit) |
| `schema_version` | Aktueller Migrationsstand |
| `import_logs`, `rate_limits`, `email_verification_tokens`, `password_reset_tokens` | Betrieb |

**Migrationen:** Kette aus `from`/`to`-Schritten in `private/migrations/manifest.php`.
Neue Migration = neue Datei `<from-version>.php` mit der Signatur
`fn(PDO $pdo, string $prefix, string $configPath): array{log: string[], warnings: string[]}`
plus **ein** neuer Manifest-Eintrag, dessen `from` dem `to` des Vorgängers entspricht.
Ausgeführt wird sie über `public/update/index.php`.

## Rollen

| Rolle   | Berechtigungen                                      |
|---------|-----------------------------------------------------|
| admin   | Vollzugriff, Systemeinstellungen, Benutzerverwaltung |
| manager | Mitglieder/Termine bearbeiten, keine Systemkonfiguration |
| user    | Eigenes Profil, Check-in, Statistik, Ausnahmenanträge |
| device  | Nur TOTP-Check-in, Biometrie-Device oder virtuelle Station (Kiosk: nur Ressource `station`) |

Hilfsfunktionen in `private/helpers/auth.php`: `isAdmin()`, `isAdminOrManager()`, `isDevice()`,
`requireAdmin()`, `requireAdminOrManager()`, `requireRole()`, `requireDevice()`.

Manager sehen bewusst **alle** Datensätze ohne Gruppengrenze — konsistent über records,
exceptions, statistics und work_sessions (siehe `docs/OPEN-ITEMS.md`).

## Caching (Frontend)

- Speicher: **In-Memory-Objekt `dataCache` in `public/js/modules/ui.js`** — kein localStorage,
  kein `cache.js`-Modul. Der Cache ist nach einem Reload leer.
- Globale Schlüssel: `users`, `devices`, `groups`, `types`, `availableYears`, `userData`
- Jahresabhängig (`dataCache.<key>[year]`): `members`, `appointments`, `records`, `exceptions`,
  `workSessions`
- TTL: 2 Minuten (`CACHE_TTL` in `ui.js`), geprüft über `isCacheValid(key, year)`. Der
  Bereichswechsel (`loadAllData()`) lädt **nicht** erzwungen neu, die TTL ist der einzige Weg,
  auf dem Änderungen anderer Benutzer ankommen (OI-67)
- Invalidierung nach Mutationen über `invalidateCache(key, year)` — an der Änderungsstelle
  **alle** Schlüssel verwerfen, deren Anzeige die Änderung betrifft (Namen per JOIN, Zähler,
  andere Jahre), nicht nur den eigenen; Wächter `tests/suites/cache_invalidation_frontend.php`
- Loader laufen über `sharedLoad()` aus `pending_loads.js`: gleichzeitige Abrufe desselben
  Schlüssels und Jahres teilen sich eine Anfrage
- `sessionStorage` wird nur für den Redirect-Loop-Schutz in `app.js` verwendet
- Die Check-in-App legt in `localStorage` den Token und bei „Angemeldet bleiben“ den „Letzten Stand“
  (`offline_snapshot`, OI-43) ab; gelöscht wird beides über `forgetSavedLogin()`.
- Ziel: Reduktion der API-Anfragen
- Browser-Cache der Dateien: CSS und JS von Dashboard und Anmeldeseite laufen über
  `css/v<Version>/…` bzw. `js/v<Version>/…` und sind `immutable` (OI-120, `public/.htaccess`).
  Jede neue lokale `css/`/`js/`-Referenz in diesen Seiten braucht den Abschnitt, sonst lädt die
  Datei unter zweiter Adresse.
  `css/v<Version>/main.css` und `login.css` liefert `public/css/bundle.php` als Bündel aus
  (`@import` aufgelöst, `private/helpers/css_bundle.php`). Eine neue CSS-Datei dieser Seiten
  wird nur per `@import url('…');` in `main.css` bzw. `login.css` eingebunden, nie als eigenes
  `<link>`; `tests/suites/css_bundle_unit.php` meldet einen Import, der sich nicht auflösen lässt

## Sicherheit

- Prepared Statements für alle DB-Queries (kein SQL-Injection-Risiko)
- CSRF-Token für alle mutierende Requests via Session
- Rate Limiting: 150 Requests/Minute je IP fuer **unangemeldete** Aufrufe, in der Datenbank
  gezaehlt (`private/helpers/rate_limiter.php`, Abschnitt 6.2 in `api.php`). Angemeldete zaehlen
  nicht mit; Anmeldung, Stations-PIN und Mailversand haben eigene, engere Grenzen
- Session-Timeout: 1800 Sekunden, gesetzt in `public/api/api.php`
- TOTP für standortgebundene Geräte-Check-ins
- HttpOnly + SameSite Cookies, `Secure` nur über HTTPS (`public/api/api.php`)
- `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` in `public/.htaccess`
- **CSP für alle Oberflächen außer `install/` und `update/`** (`script-src 'self'`; die
  öffentlichen PHP-Seiten `script-src 'none'`), gesetzt in `public/.htaccess` in
  `<Files>`-Abschnitten sowie in `public/checkin/.htaccess` und `public/station/.htaccess`.
  Der Abschnitt `<Files "index.html">` trifft auch `checkin/` und `station/index.html`, deshalb
  dort `Header always setifempty`, nicht `set`. **Keine Inline-Handler:** Knöpfe tragen
  `data-action` (bzw. `data-action-change`, `data-action-submit`), das Modul registriert die
  Aktion mit `registerActions()` aus `public/js/modules/actions.js`. `tests/suites/csp.php`
  (keine Inline-Handler, kein Inline-Skript) und `actions_frontend.php` (Abgleich Markup ↔
  Aktionstabelle, dazu Wächter gegen neue `window.*`-Exporte) wachen darüber;
  `tests/browser/click-through.mjs` prüft im Browser, dass jeder Knopf noch etwas tut.
  Maskierung bleibt Pflicht (zweite Verteidigungslinie, Markup wird nicht von der CSP gefangen)
- `private/` nie öffentlich erreichbar

## Lokale Entwicklung

```bash
# XAMPP/MAMP: Projekt nach htdocs/EhrenSache/
# Web-Root auf public/ zeigen lassen
# Datenbank aus private/setup/ehrensache_db.sql erstellen
# private/config/config_example.php → config.php kopieren und anpassen
# http://localhost/EhrenSache/public/install aufrufen
```

## Testing

```bash
php tests/run.php
```

```bash
php tests/run.php worktime_api
```

- Harness: `tests/lib/harness.php` (Assertions, Summary), `tests/lib/api.php` (HTTP-Aufrufe)
- Suites in `tests/suites/`: api_selftest, assets, harness_selftest, migrations,
  worktime_api, worktime_unit, station_api, station_unit, open_items_unit, open_items_api,
  open_items_frontend, polls_unit, polls_api, polls_frontend, my_polls_api, pwa_polls_frontend
- Einzelprüfungen gegen die Datenbank: `tests/db/verify_*.php`
- Die Suite `js_syntax` setzt **Node.js im PATH** voraus: Sie lässt jede `.js`-Datei unter
  `public/js`, `public/checkin` und `public/station` von Node parsen und schlägt ohne Node fehl.
  Nicht `node --check <datei>` nehmen — bei ES-Modulen in `.js` meldet Node 24 dort immer Erfolg.
- Klickdurchgang durch das Dashboard unter der CSP (nur lokal, nicht Teil von `tests/run.php`):
  `cd tests/browser && npm install`, dann `node tests/browser/click-through.mjs`; Details in
  `tests/browser/README.md`
- Kalender-Feed (FI-8) mit ical.js, dem Parser von Thunderbird, prüfen (ebenfalls nur lokal):
  `node tests/browser/ics-check.mjs` — schaltet die Funktion vorübergehend ein und räumt auf
- **Veraltetes CSS/JS im Browser:** Dashboard und Anmeldeseite laden CSS und JS über
  `css/v<Version>/…`, auch lokal ein Jahr `immutable` (OI-120). Im Feature-Branch ändert sich die
  Version nicht — nach einer Änderung an CSS oder JS zeigt ein Browser (auch die Browser-Pane)
  weiter den alten Stand, ein normales Neuladen hilft nicht. Abhilfe: harter Reload bzw. in den
  Entwicklerwerkzeugen „Disable cache“; Puppeteer-Skripte mit frischem Profil sind nicht
  betroffen. Die HTML-Seiten selbst bleiben `no-cache`
- **Check-in-App aus dem Service-Worker-Speicher:** Die PWA hält ihren Rahmen im Speicher
  `checkin-<Version>` (OI-43). Im Feature-Branch ändert sich die Version nicht — geänderte Dateien
  unter `public/checkin/` kommen im Browser weiter aus dem Speicher. Abhilfe: in den
  Entwicklerwerkzeugen unter Application → Service Workers „Update on reload“ oder „Bypass for
  network“. Puppeteer-Skripte mit `setBypassServiceWorker(true)` oder frischem Profil sind nicht
  betroffen. Verhalten prüfen: `node tests/browser/pwa-offline.mjs`
- Konfiguration: `tests/config.php` aus `tests/config.example.php` kopieren (ignoriert)
- Manueller Testplan: `docs/testplan.md`
- Verifizierung wenn möglich selbst durchführen
- Credentials für Testsystem sind in `@test_credentials.md` referenziert
- Wenn erforderlich Screenshots erstellen und in Ordner `temporary_screenshots` speichern
- Wenn keine Verifizierung möglich, Benutzer anleiten manuelle Verifizierung durchzuführen

## Konventionen

- PHP: Vanilla, keine Frameworks, Prepared Statements, `declare(strict_types=1)` in neuen Dateien
- JS: ES6 Module (`import`/`export`), kein Build-Step, kein Framework
- Neue API-Ressource: Handler in `private/handlers/<name>.php` + `require_once` und `case` in
  `api.php` + **Eintrag in einer der drei Listen in `private/helpers/demo_mode.php`** +
  Abschnitt in `API.md`. Die Registrierung im Demo-Modus wird durch einen Test erzwungen:
  `tests/suites/demo_mode.php` gleicht jede geroutete Ressource gegen diese Listen ab und meldet
  eine unbekannte als vergessen
- Neues Frontend-Feature: Modul in `public/js/modules/<name>.js`
- Knöpfe und Formularfelder im Dashboard: nie `onclick`/`onchange`, sondern
  `data-action="bereich-verb"` plus `registerActions({ 'name': (el) => fn(...) })` am Ende des
  Moduls, das die Funktion definiert — immer als Pfeilfunktion, Argumente als `data-*`, der
  Aktionsname als Literal. Nichts auf `window` ablegen. Details: Spec
  `docs/superpowers/specs/2026-09-29-csp-dashboard-design.md`
- Neues CSS: in `components/` oder `sections/` einsortieren, Farben nur über `variables.css`
- Schemaänderung: Migration anlegen **und** `private/setup/ehrensache_db.sql` nachziehen
- Neuer Konfigurationsschalter: Schlüssel mit Default in `configWithDefaults()`
  (`private/helpers/config_reader.php`) und in `config_example.php`. Die `config.php` bestehender
  Installationen wird dafür **nicht** angefasst — der Default greift. Seit 1.6.0 enthält
  `config.php` nur Daten; Programmcode gehört nach `private/helpers/`
- Neue abschaltbare Funktion: Eintrag in `FEATURES` (`private/helpers/features.php`) mit
  Einstellungsschlüssel im Schema und `requires` (Voraussetzungen, rekursiv aufgelöst);
  ganze Ressourcen sperrt `api.php` dann selbst, Teilpfade rufen `requireFeature()`.
  Frontend: `data-feature="<key>"` bzw. `isFeatureOn()` aus `features.js`, in der PWA
  `pwaFeatureOn()`. Einstellungsseite: abhängige Felder in `FEATURE_SWITCHES` (Reihenfolge =
  Stufung), Schlüssel in `FEATURE_KEYS` (`settings.js`). Wächter: `tests/suites/features_unit.php`
- Update-Pfad (`public/update/index.php` und die Helfer, die er lädt — Liste in
  `tests/suites/update_path_syntax.php`): **nur Syntax bis PHP 8.0**, auch wenn die Anwendung
  selbst mehr verlangt. Neue Anforderungen der Anwendung gehören nach `requires` in
  `version.json`, nicht in eigene Prüfungen
- Migrationen lesen die `config.php` nur über `private/helpers/config_reader.php`, nie per
  `require`/`include`; Migrationsdateien werden nie gelöscht
- Sprache: Deutsch (UI, Kommentare), Englisch (Code/Variablen)
- Versionssprung: `version.json` und `CHANGELOG.md` gemeinsam pflegen; dazu die Versionsangabe an
  den Assets — `?v=` in Check-in-App und Station, der Pfadabschnitt `v<Version>/` in
  `public/index.html` und `public/login.html` (Suchen und Ersetzen; `tests/suites/assets.php`
  meldet jede vergessene Stelle) und `VERSION` in `public/checkin/service-worker.js` (sonst
  behalten installierte Check-in-Apps den alten Rahmen; `tests/suites/pwa_cache_frontend.php`)

## Releases bei parallelen Sitzungen

Am Projekt arbeiten regelmäßig mehrere Sitzungen gleichzeitig, oft in eigenen Worktrees auf
demselben `dev`. Damit daraus nicht zwei Releasepläne werden, gilt (Entscheidung des Nutzers
vom 2026-09-23):

- **Es gibt genau eine Release-Sitzung.** Nur sie setzt `version.json`, legt den
  Migrationsschritt an, taggt und veröffentlicht. Wer sie gerade ist, sagt der Nutzer.
- **Kein Versionssprung in Feature-Branches.** Sie liefern ohne `version.json`, ohne
  Migrationsschritt und ohne `?v=`-Sprung ab; ihr Eintrag steht unter `## [Unreleased]`.
  Andernfalls reißt die Migrationskette, sobald ein Patch dazwischenkommt — zwei Schritte mit
  demselben `from` fallen erst beim zweiten Merge auf (`tests/suites/migrations.php`).
- **Ein Release nimmt den Stand von `dev`,** sofern die Suite grün ist, einschließlich der
  Doku-Commits anderer Sitzungen. Die Release-Sitzung listet vor dem Tag auf, was mitgeht.
- **Widersprüchliche Ansagen klärt die Release-Sitzung mit dem Nutzer**, bevor sie taggt —
  eine Sitzung kennt immer nur ihren Ausschnitt.
- **Vor dem Übernehmen eines fremden Branches** prüfen, ob er `version.json`,
  `private/migrations/` oder `private/setup/` anfasst; wenn ja, vorher abstimmen.

## Offene Aufgaben und geplante Features

Gepflegt in **`docs/OPEN-ITEMS.md`** (offene Entscheidungen, Restarbeiten, bewusst Verworfenes)
und `docs/superpowers/plans/`. Diese Datei führt bewusst keine zweite Liste — sie veraltet sonst.
