# EhrenSache API-Dokumentation

>[!NOTE]
> Dokumentation noch in Arbeit

## Übersicht

Die EhrenSache REST API ermöglicht die Verwaltung von Mitgliedern, Terminen, Anwesenheitserfassung und Ausnahmen für ehrenamtliche Organisationen.

**Base URL:** `https://meine-domain.de/api/api.php`

## Authentifizierung

Die API unterstützt zwei Authentifizierungsmethoden:

### Session-basiert (Web-Dashboard)
Nach erfolgreicher Anmeldung wird ein Session-Cookie gesetzt. Alle nachfolgenden Requests nutzen diesen Cookie automatisch.

### Token-basiert (IoT-Geräte, PWA)
Für API-Token wird der Token im Header übergeben:

```http
Authorization: Bearer YOUR_API_TOKEN
```

Alternative Header-Varianten:
```http
X-API-Key: YOUR_API_TOKEN
```

Query-Parameter (nicht empfohlen):
```
?api_token=YOUR_API_TOKEN
```

### Die beiden Methoden schließen einander aus

**Sobald ein Token mitgeschickt wird, wird die Session gar nicht erst gestartet.** `api.php`
prüft `if (!$apiToken) session_start()` — ein vorhandener Token-Header hat also Vorrang, und
zwar bevor irgendjemand nachsieht, ob er gültig ist.

Daraus folgt ein Fallstrick, der leicht zu übersehen ist:

> **Einen leeren `Authorization`-Header niemals mitsenden.**

Ein Header wie `Authorization: Bearer null` oder `Bearer ` ist für den Server ein Token — er
sucht danach, findet nichts und antwortet mit `401 Invalid or inactive API token`. Die
Session wird dabei nie angesehen, obwohl das Cookie gültig ist und mitgeschickt wurde. Der
Aufruf scheitert also **härter** als ohne jeden Header, denn ohne Header hätte die Session
gegriffen.

Für Clients heißt das: Den Header nur setzen, wenn tatsächlich ein Token vorliegt. Wer aus
dem Browser heraus mit Session arbeitet, sendet stattdessen `credentials: 'same-origin'`.

Diese Falle hat die CSV-Exporte des Dashboards vier Monate lang unbrauchbar gemacht, siehe
OI-24 in `docs/OPEN-ITEMS.md`.

**Ein Token-Aufruf legt keine Session an und setzt kein Cookie** (seit OI-25). Die Rolle des
Tokens gilt nur für diese eine Anfrage. Wer im selben Browser angemeldet ist und nebenbei
etwas mit Token abruft — etwa über `?api_token=` in der Adressleiste —, bleibt angemeldet:
Die beiden Wege stören einander nicht mehr. Bis 1.13.0 überschrieb der Token-Aufruf die
Sitzung, und der nächste Aufruf ohne Token endete in `401 "Token-created session cannot be
used without the token"`. Unverändert gilt: Ein Token erbt **nie** Rechte aus einer
vorhandenen Sitzung — wer mit Mitgliedstoken aufruft, wird als Mitglied bedient, auch wenn im
selben Browser ein Admin angemeldet ist.

### CSRF-Schutz

Bei Session-basierter Authentifizierung ist ein CSRF-Token erforderlich:
- **POST/PUT:** Im Request-Body als `csrf_token`
- **DELETE:** Als Query-Parameter `?csrf_token=XXX`
- **Ausnahmen:** `login`, `logout`, `auth`, `register`, `regenerate_token`

### Aufrufe aus dem Browser (CORS) und HTTP-Methoden

Die API sendet **keine CORS-Header** (`Access-Control-*`, seit OI-126). Dashboard, Check-in-App
und Station laufen auf demselben Ursprung wie die API und brauchen keine. Browser-Anwendungen
auf einem **fremden Ursprung** werden nicht unterstützt — der Browser gibt ihnen die Antwort
nicht heraus. Fremdsysteme rufen die API serverseitig auf (eigener Server, Skript, IoT-Gerät)
und melden sich dabei mit Token an (siehe oben).

Angenommen werden nur `GET`, `HEAD`, `POST`, `PUT` und `DELETE`. Jede andere Methode —
auch `OPTIONS`, also ein CORS-Preflight — antwortet vor Anmeldung und Routing mit `405`,
`Allow: GET, HEAD, POST, PUT, DELETE` und `{"message": "Method not allowed"}`. Ob eine
Ressource `HEAD` tatsächlich bedient, steht bei der Ressource (heute nur der Kalender-Feed).

## Rollen & Berechtigungen

| Rolle | Beschreibung |
|-------|--------------|
| `admin` | Volle Systemrechte, Konfiguration, Benutzerverwaltung |
| `manager` | Verwaltung von Mitgliedern, Terminen, Anwesenheit |
| `user` | Eigene Anwesenheit einsehen, Check-in durchführen |

## Rate Limiting

- **150 Requests pro Minute je IP-Adresse für unangemeldete Aufrufe.** Bei Überschreitung:
  HTTP 429 mit `retry_after` in Sekunden. Ein ungültiger Token zählt als unangemeldet — sonst
  ließe sich die Grenze mit Zufallstoken umgehen und Token wären ungebremst durchprobierbar.
- **Angemeldete Aufrufe** (gültiger Token oder Sitzung) zählen hier nicht mit. Missbrauch ist
  dort einem Konto zurechenbar und lässt sich abschalten; die heiklen Einzelwege haben eigene,
  engere Grenzen.
- **Eigene Grenzen, jeweils in der Datenbank gezählt:** Anmeldung (5 Fehlversuche je Konto und
  IP in 15 Minuten), Stations-PIN (5 je Mitglied, 30 je Kiosk in 15 Minuten), Mailversand.
- `ping` zählt nicht mit: Die Statusabfrage kommt ohne Datenbank aus.

## HTTP Status Codes

| Code | Bedeutung |
|------|-----------|
| 200 | Erfolg |
| 201 | Ressource erstellt |
| 400 | Ungültige Anfrage |
| 401 | Nicht authentifiziert |
| 403 | Keine Berechtigung / CSRF-Fehler / Funktion abgeschaltet (`code: FEATURE_DISABLED`) |
| 404 | Ressource nicht gefunden |
| 405 | Methode nicht erlaubt (unbekannte Methode wie `OPTIONS`, oder von der Ressource nicht bedient) |
| 409 | Konflikt (z.B. Duplikat) |
| 429 | Rate Limit überschritten |
| 500 | Serverfehler |
| 503 | Service nicht verfügbar |

## Zeit & Datum

Einheitliches Datumsformat für Endpoints: YYYY-MM-DD HH:MM:SS

---

## Öffentliche Endpoints

### System Status
Prüft ob das System installiert und betriebsbereit ist.

**Endpoint:** `GET /api.php?resource=ping`

**Authentifizierung:** Keine

**Response:**
```json
{
  "status": "ok",
  "message": "System ready",
  "version": "1.0"
}
```
`version` ist ein fester Wert (`"1.0"`) und sagt **nichts** über den Stand der Installation.
Für Versionsprüfungen gilt die Ressource [`version`](#version); `ping` meldet nur, ob das
System antwortet und installiert ist.

**Fehler-Status:** `503`
```json
{
  "status": "not_installed",
  "message": "Installation required"
}
```
`message` ist je nach Ursache `"Installation required"` (keine `config.php`),
`"Installation not completed"` (kein `install.lock`), `"Database schema missing"` (Tabelle
`users` fehlt) oder `"Database connection failed"`.

---

### Appearance
Lädt Branding-Einstellungen (Logo, Farben, Name).

**Endpoint:** `GET /api.php?resource=appearance`

**Authentifizierung:** Keine

**Response:**
```json
{
  "settings": {
    "organization_name": "Mein Verein",
    "primary_color": "#1F5FBF",
    "secondary_color": "#4CAF50",
    "background_color": "#f8f9fa",
    "organization_logo": "uploads/logos/logo.png",
    "privacy_policy_url": "https://meine-domain.de/datenschutzerklaerung/",
    "subgroup_label": "Register"
  },
  "demo": false
}
```

`settings` enthält alle Einträge aus `system_settings` mit `category = 'public'` — welche
Schlüssel das sind, hängt von der Installation ab. Ein Client darf keinen davon voraussetzen.
`subgroup_label` (seit 1.8.0, Vorgabe „Untergruppe") gehört dazu, weil der Umschalter und die
Gruppenverwaltung aller Rollen ihn brauchen — Details bei `settings` unten.

`demo` liegt bewusst **neben** `settings` und nicht darin: `settings` kommt aus der Datenbank,
`demo` aus `config.php`. Der Wert ist nur auf einer Demo-Installation `true` (siehe
`DEMO_MODE` in `private/config/config_example.php`) und steuert das Hinweisband, das alle
Oberflächen daraufhin einblenden.

> Bis 1.4.0 zeigte dieser Abschnitt ein flaches Objekt mit den Schlüsseln `org_name` und
> `logo_url`. Das war nie die ausgelieferte Form — korrigiert am 2026-09-10.

---

### Login (Web)
Session-basierte Anmeldung für das Web-Dashboard.

**Endpoint:** `POST /api.php?resource=login`

**Authentifizierung:** Keine

**Request:**
```json
{
  "email": "user@example.com",
  "password": "password123"
}
```

**Response:**
```json
{
  "success": true,
  "user": { "user_id": 1, "email": "user@example.com", "role": "admin" },
  "csrf_token": "abc123..."
}
```
`user_id`, `email` und `role` stehen im Objekt `user`, nicht auf oberster Ebene (bis OI-100 falsch
dokumentiert).

**Fehler:**
```json
{
  "success": false,
  "message": "Invalid credentials"
}
```

---

### Login (Token)
Token-basierte Anmeldung für PWA/IoT-Geräte.

**Endpoint:** `POST /api.php?resource=auth`

**Authentifizierung:** Keine

**Request:**
```json
{
  "email": "user@example.com",
  "password": "password123"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Login erfolgreich",
  "token": "abc123...",
  "user": { "user_id": 1, "email": "user@example.com", "role": "user", "member_id": 5 }
}
```
Die Kontodaten stehen im Objekt `user` (bis OI-100 falsch auf oberster Ebene dokumentiert).

---

### Logout
Beendet Session.

**Endpoint:** `POST /api.php?resource=logout`

**Authentifizierung:** Session

**Response:**
```json
{
  "success": true,
  "message": "Logged out"
}
```

---

### Registrierung
Erstellt neuen Benutzer-Account (falls aktiviert).

**Endpoint:** `POST /api.php?resource=register`

**Authentifizierung:** Keine

**Request:**
```json
{
  "email": "new@example.com",
  "password": "SecurePass123!"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Registration successful",
  "user_id": 42
}
```

---

### Passwort-Reset Anfrage
Sendet Reset-Link per E-Mail.

**Endpoint:** `POST /api.php?resource=password_reset_request`

**Request:**
```json
{
  "email": "user@example.com"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Reset link sent"
}
```

---

## Geschützte Endpoints

### Benutzer-Info
Gibt Informationen über den aktuell angemeldeten Benutzer zurück.

**Endpoint:** `GET /api.php?resource=me`

**Authentifizierung:** Session oder Token

**Response:**
```json
{
  "user_id": 1,
  "email": "admin@example.com",
  "role": "admin",
  "member_id": 5,
  "auth_type": "session",
  "features": {
    "appointments": true,
    "attendance": true,
    "worktime": true,
    "station_pin": false,
    "punctuality": true,
    "reliability": false
  }
}
```

`features` nennt für jede abschaltbare Funktion, ob sie eingeschaltet ist (seit OI-62). Die
Werte sind für alle Rollen gleich. Abgeschaltete Funktionen antworten mit `403` und
`"code": "FEATURE_DISABLED"`, siehe Fehlerbehandlung.

Seit Etappe 2 auch `appointments` (Einstellung `appointments_enabled`) und `attendance`
(`attendance_enabled`), beide ab Werk an. Funktionen bauen aufeinander auf: Anwesenheit setzt
die Terminplanung voraus, Pünktlichkeit und Zuverlässigkeit die Anwesenheit. Ein Wert ist nur
`true`, wenn die eigene Einstellung **und** alle Voraussetzungen an sind — bei abgeschalteter
Terminplanung melden also auch `attendance`, `punctuality` und `reliability` `false`, ohne
dass sich deren Einstellung ändert.

---

### Session-Status
Restlaufzeit der aktuellen Web-Session. Gedacht als Grundlage für eine Ablaufwarnung in der
Oberfläche.

**Endpoint:** `GET /api.php?resource=session_info`

**Authentifizierung:** Nur Session. Aufrufe mit Bearer-Token erreichen den Endpoint nicht —
für Token-Aufrufe wird gar keine Session gestartet.

**Response:**
```json
{
  "success": true,
  "data": {
    "role": "admin",
    "last_activity": 1772787600,
    "time_since_activity": 42,
    "remaining_seconds": 1758
  }
}
```

`remaining_seconds` rechnet gegen `SESSION_TIMEOUT_SECONDS` aus `public/api/api.php` — also
gegen dieselbe Grenze, die der Server beim nächsten Aufruf durchsetzt.

**Bewusst nicht enthalten:** `session_id` und der Inhalt von `$_SESSION` (und damit der
CSRF-Token). Das Session-Cookie ist `HttpOnly`; die ID hier auszugeben, würde sie genau dem
JavaScript zurückgeben, dem `HttpOnly` sie entzieht. Siehe OI-18 in `docs/OPEN-ITEMS.md` —
diese Felder sind nicht wieder aufzunehmen.

**Fehler:**

| Status | Bedingung | Antwort |
|---|---|---|
| 401 | keine angemeldete Session | `{"message":"Unauthorized"}` |
| 403 | mutierendes Verfahren ohne gültigen CSRF-Token | `{"message":"Invalid CSRF token"}` |

Beide Fälle fängt die zentrale Prüfung in `public/api/api.php` ab, bevor der Handler läuft.
Die Prüfungen in `getSessionStatus()` selbst sind zweite Verteidigungslinie und im
Normalbetrieb nicht erreichbar.

---

### Version
Versionsstand der Installation. Das Dashboard zeigt daraus die Versionsnummer an.

**Endpoint:** `GET /api.php?resource=version`

**Authentifizierung:** Session oder Token, jede Rolle

**Response:**
```json
{
  "version": "1.7.0",
  "build": "2026-09-16",
  "commit": "auto",
  "name": "EhrenSache",
  "requires": {
    "php": "8.0.0",
    "extensions": ["pdo", "pdo_mysql", "json"]
  },
  "server_time": "2026-09-14 13:05:00",
  "php_version": "8.2.12",
  "config_format": "array",
  "update_available": null
}
```

`config_format` wird **nur an die Rolle `admin`** ausgeliefert und nennt die Form von
`private/config/config.php`:

| Wert | Bedeutung |
|---|---|
| `array` | reine Datendatei, Stand ab 1.6.0 |
| `legacy` | alte Klassenform — die Umstellung beim Update ist nicht gelungen; das Dashboard zeigt einen Hinweis |
| `missing` | keine Datei gefunden |
| `unknown` | Datei vorhanden, aber keine der beiden Formen |

`update_available` wird ebenfalls **nur an `admin`** ausgeliefert: die Versionsnummer aus der
zuletzt gespeicherten Update-Prüfung, sofern sie höher ist als die installierte, sonst `null`.

---

### Update-Prüfung
Fragt auf Knopfdruck nach einer neueren Version. Es gibt **keinen** automatischen Abruf.

**Endpoint:** `GET|POST /api.php?resource=update_check`

**Authentifizierung:** Session oder Token, nur `admin`

- `GET` liefert den gespeicherten Stand, ohne nach außen zu gehen.
- `POST` fragt `api.github.com` nach dem neuesten Release und speichert das Ergebnis in
  `system_settings` (`update_check_last`, `update_check_result`). Dabei erfährt GitHub die
  IP-Adresse des Servers.

**Response (beide Methoden):**
```json
{
  "installed": "1.6.0",
  "last_checked": "2026-09-14 13:05:00",
  "latest": {
    "version": "1.7.0",
    "tag": "v1.7.0",
    "published_at": "2026-10-01T08:00:00Z",
    "html_url": "https://github.com/mcmaier/EhrenSache/releases/tag/v1.7.0",
    "zipball_url": "https://api.github.com/repos/mcmaier/EhrenSache/zipball/v1.7.0",
    "notes": "…"
  },
  "update_available": "1.7.0"
}
```

`latest` ist `null`, solange nie geprüft wurde. `notes` stammt von GitHub und ist als Text zu
behandeln, nie als HTML.

**Fehler:**

| Status | Bedingung |
|---|---|
| 403 | nicht `admin`; im Demo-Modus `POST` |
| 405 | andere Methode als `GET` oder `POST` |
| 502 | GitHub nicht erreichbar, Anfragen begrenzt oder Antwort unbrauchbar — `message` nennt den Grund |

---

## Mitglieder (members)

### Alle Mitglieder abrufen
**Endpoint:** `GET /api.php?resource=members`

**Query-Parameter:**
- `id` (optional): Einzelnes Mitglied abrufen
- `group_id` (optional): Mitglieder einer Gruppe abrufen
- `year`, `date` (optional): Aktivitätsfilter über die Mitgliedschaftszeiträume
- `include_inactive` (optional): `true` nimmt inaktive Mitglieder mit auf. **Wirkt nur für
  Admin/Manager** (`members.php:97`) — bei den Rollen `user` und `device` wird der Parameter
  still ignoriert.

**Welche Mitglieder die Liste enthält:** Mit `date` gilt die Aktivregel für diesen Tag
(`members.active = 1` und der Tag nach `membership_dates` aktiv, siehe
[Mitgliedschaftszeiträume](#mitgliedschaftszeiträume-membership_dates)), mit `year` „im
Jahr irgendwann aktiv". **Ohne beide** unterscheidet sich das nach Rolle: Die Rolle `device`
bekommt die Regel von heute — dieselbe wie am Kiosk, damit ein Terminal Zuordnungen zu
ausgetretenen Mitgliedern als verwaist erkennen kann (bis dahin kamen alle Mitglieder). Admin,
Manager und `user` bekommen ohne `date`/`year` **alle** Mitglieder, auch inaktive; Admin und
Manager sehen die Aktivität dann an `active`.

**Response:** ein **Array**, kein Objekt — es gibt weder einen `members`-Umschlag noch eine
Paginierung. Die Liste kommt vollständig; die Einstellung „Datenreihen pro Seite“ wirkt allein
im Browser (`globalPaginationValue` in `settings.js`). Serverseitig paginiert einzig
`import_logs`.

**Der Listenabruf liefert drei verschiedene Antwortformen, je nach Rolle:**

| Rolle | Felder je Mitglied |
|---|---|
| `admin`, `manager` | vollständige Zeile (siehe Beispiel unten) |
| `device` | nur `name`, `surname`, `member_number` (`members.php:210-223`) |
| `user` | nur `name`, `surname` (`members.php:224-235`) |

**Response (Admin/Manager):**
```json
[
  {
    "member_id": 1,
    "name": "Max",
    "surname": "Mustermann",
    "member_number": "M001",
    "pin_updated_at": null,
    "active": 1,
    "created_at": "2026-09-10 11:41:55",
    "group_ids": "2, 5720",
    "group_names": "Jugend, Klarinetten",
    "is_active_in_period": 1,
    "is_active_today": 1,
    "has_pin": false
  }
]
```

`group_ids` und `group_names` sind **Zeichenketten** mit `, ` als Trenner, keine Arrays.
`is_active_in_period` bezieht sich auf den über `year` oder `date` gewählten Zeitraum.
`is_active_today` ist der Stand von heute, unabhängig von `year` und `date` (seit OI-130) —
das Dashboard zeigt damit aktiv/inaktiv tagesgenau an; `is_active_in_period` steuert weiter die
Auswahllisten (Anwesenheit, Ausnahmen, Statistik).
Mitgliedschaftszeiträume liefert die Liste nicht — dafür gibt es die eigene Ressource
`membership_dates`.

**Response (`device`):**
```json
[
  { "name": "Max", "surname": "Mustermann", "member_number": "M001" }
]
```

**Response (`user`):**
```json
[
  { "name": "Max", "surname": "Mustermann" }
]
```

**Einzelnes Mitglied:**
```
GET /api.php?resource=members&id=1
```

Die Einzelantwort ist ein Objekt und trägt statt der beiden Zeichenketten ein `groups`-Array:

```json
{
  "member_id": 1,
  "name": "Max",
  "surname": "Mustermann",
  "member_number": "M001",
  "pin_updated_at": null,
  "active": 1,
  "created_at": "2026-09-10 11:41:55",
  "is_active_today": 1,
  "groups": [
    { "group_id": 2, "group_name": "Jugend", "valid_from": null },
    { "group_id": 5720, "group_name": "Klarinetten", "valid_from": "2026-06-01" }
  ],
  "group_history": [
    { "group_id": 9, "group_name": "Horn", "valid_from": null, "valid_to": "2026-05-31" }
  ],
  "has_pin": false
}
```

`groups[].valid_from` ist der Beginn der heutigen Zuordnung (`null` = von Anfang an),
`group_history` die beendeten Zuordnungen, neueste zuerst. Beim `PUT` steuert das optionale
`groups_valid_from` (`JJJJ-MM-TT`, heute oder früher, Vorgabe heute), ab wann eine Änderung von
`group_ids` gilt; ein ungültiges oder künftiges Datum ergibt `422` mit `field: groups_valid_from`,
ohne dass etwas gespeichert wird. `GET my_data` führt `groups[].valid_from` und
`group_history` auf; im Verlauf der Selbstauskunft fehlt `group_id` (nur Gruppenname, von, bis). Die Mitgliederliste (`GET members` ohne `id`) bleibt beim heutigen Stand und
trägt weder `valid_from` noch `group_history`.

Ein `user` ohne Admin- oder Managerrolle bekommt auf denselben Endpunkt nur die eigenen
Stammdaten (`member_id`, `name`, `surname`, `member_number`, `active`, `group_ids`,
`is_active_in_period`, `is_active_today`) und bei fremder `id` zusätzlich ein `warning`; die fremde `id` wird
ignoriert, nicht abgewiesen. `is_active_in_period` folgt derselben Regel wie im Listenabruf: mit
`year` „im Jahr irgendwann aktiv“, ohne `year` gleich `active` (seit OI-91).

```json
{
  "member_id": 2,
  "name": "Anna",
  "surname": "Beispiel",
  "member_number": "M002",
  "active": 1,
  "group_ids": "2, 5720",
  "is_active_in_period": 1,
  "is_active_today": 1,
  "warning": null
}
```

**Stations-PIN (seit 1.3.0):** Jede Admin/Manager-Antwort (einzeln und Liste) trägt `has_pin`
(Boolean) und `pin_updated_at`; der Hash selbst (`pin_hash`) verlässt den Server nie.
`member_number` wird beim Speichern getrimmt (seit 1.3.0); ein danach leerer Wert wird als `null` gespeichert.

---

### Mitglied erstellen
**Endpoint:** `POST /api.php?resource=members`

**Berechtigung:** Admin/Manager

**Request:**
```json
{
  "name": "Max",
  "surname": "Mustermann",
  "member_number": "M001",
  "active": 1,
  "group_ids": [1, 3],
  "membership_dates": [
    {
      "start_date": "2024-01-01",
      "end_date": null,
      "status": "active"
    }
  ]
}
```

Ein mitgeschicktes `pin` wird beim Anlegen ignoriert — die Stations-PIN wird erst über ein
anschließendes `PUT` gesetzt (so verfährt auch das Dashboard).

**Gruppen beim Anlegen (noch unveröffentlicht):** Die Zuordnungen in `group_ids` gelten **von
Anfang an** (`valid_from: null`); begrenzt wird das neue Mitglied allein durch seine
Mitgliedschaftszeiträume. `groups_valid_from` ist beim Anlegen nicht vorgesehen und wird
ignoriert. Eine unbekannte Gruppe in `group_ids` ergibt `400` mit `field: "group_ids"`, bevor
etwas gespeichert wird; Mitglied und Zuordnungen entstehen in einer Transaktion.

**Response:**
```json
{
  "message": "Member created",
  "id": 42,
  "added_groups": [ { "member_id": 42, "group_id": 1 } ],
  "group_warnings": [ { "member_id": 42, "subgroup_id": 7 } ]
}
```

**Mitgliedschaftsregel für Register (noch unveröffentlicht, Spec
`2026-10-02-register-gruppe-besetzung-design.md`):** Ein Register (Untergruppe) kann zu einer
oder mehreren gewöhnlichen Gruppen gehören (`parent_group_ids` bei `member_groups`). Steht in
`group_ids` ein Register, aber keine seiner Gruppen, dann

- ergänzt der Server bei **genau einer** Gruppe diese Gruppe und meldet sie in `added_groups`
  (`[{member_id, group_id}]`);
- speichert er bei **mehreren** Gruppen unverändert und meldet das Register in `group_warnings`
  (`[{member_id, subgroup_id}]`) — etwa ein Jugendlicher im Register „Klarinetten“ der Gruppen
  „Aktive“ und „Jugend“, bei dem der Server nicht wissen kann, welche gemeint ist;
- tut er bei einem Register **ohne** Gruppe nichts.

Das Ergebnis hängt nicht von der Reihenfolge in `group_ids` ab: Erst werden die Gruppen der
Register mit genau einer Gruppe ergänzt, danach die Register mit mehreren gegen die ergänzte
Liste geprüft. Entfernt wird nie etwas. Beide Felder stehen immer in der Antwort, ohne Treffer
als leeres Array. Dieselbe Regel gilt für `PUT` (unten) und den CSV-Import.

---

### Mitglied aktualisieren
**Endpoint:** `PUT /api.php?resource=members&id=1`

**Berechtigung:** Admin/Manager

**Request:** Wie bei POST, zusätzlich optional `pin` für die Stations-PIN (seit 1.3.0):

| Wert | Wirkung |
|---|---|
| Ziffernfolge (String) | setzt die PIN — 4 bis 8 Ziffern, Mindestlänge aus `station_pin_min_length`, nicht eine einzige wiederholte Ziffer, keine auf- oder absteigende Zahlenfolge |
| `null` oder `""` | löscht die PIN |

`403 FEATURE_DISABLED` (mit `field: "pin"`) wenn `station_pin_enabled = 0` — die
Mitgliedsaktualisierung selbst bleibt eine gültige Ressource (seit OI-62 `403`, vorher `409`). `400` mit Fehlertext und `field: "pin"` bei einem
Regelverstoß. Setzen oder Löschen der PIN hebt eine bestehende Sperre des Mitglieds
(`station: identify`) auf.

**Response:**
```json
{
  "message": "Member updated",
  "added_groups": [],
  "group_warnings": []
}
```

`added_groups` und `group_warnings` wie bei POST (Mitgliedschaftsregel für Register); ohne
`group_ids` im Körper bleiben die Zuordnungen unverändert und beide Listen leer.

**Gruppenwechsel mit Datum (noch unveröffentlicht, Spec `2026-10-05-gruppen-zeitraum-design.md`):**
Mit `group_ids` darf der Körper zusätzlich `groups_valid_from` führen:

| Feld | Wert | Wirkung |
|---|---|---|
| `groups_valid_from` | `JJJJ-MM-TT`, nicht nach heute, Jahr ab 1000; Vorgabe heute; nur zusammen mit `group_ids` wirksam | ab wann die Änderung der Gruppen gilt |

Je Gruppe gilt: Unverändert bleibt unberührt. Eine **entfernte** Gruppe endet am Vortag des
Datums und steht danach in `group_history`; hatte die Zuordnung erst am oder nach dem Datum
begonnen, war sie nie gültig (Korrektur) und hinterlässt keinen Verlauf. Eine **hinzugefügte**
Gruppe gilt ab dem Datum; Verlauf derselben Gruppe, der darüber hinausreicht, wird gekürzt, und
ein Verlauf, der lückenlos davor endet, wird mit der neuen Zuordnung zusammengeführt (Häkchen weg
und am selben Tag wieder dran ergibt den Ausgangszustand). Gruppen, die die Mitgliedschaftsregel
für Register ergänzt, bekommen dasselbe Datum.

Fehler, jeweils vor jeder Änderung: `422` mit `field: "groups_valid_from"` bei ungültigem oder
künftigem Datum; `400` mit `field: "group_ids"` bei einer unbekannten Gruppe oder einer Liste, die
keine Zahlen enthält; `404 "Member not found"` bei unbekanntem Mitglied, auch wenn nur
`group_ids` kommt. Name, Stammdaten und Gruppen werden zusammen in **einer Transaktion**
gespeichert — scheitert eines, bleibt nichts zurück.

---

### Mitglied löschen
**Endpoint:** `DELETE /api.php?resource=members&id=1`

**Berechtigung:** Admin/Manager

Löscht kaskadierend alle zugehörigen Daten des Mitglieds — `records`, `appointment_responses`,
`exceptions`, `membership_dates` und `member_group_assignments` — sowie die Verknüpfung eines
etwaigen Benutzerkontos (`users.member_id` wird auf `NULL` gesetzt, das Konto bleibt bestehen).

**Response:**
```json
{
  "message": "Member and all associated data deleted"
}
```

---

## Termine (appointments)

**Abschaltbar** (seit OI-62, Etappe 2): Bei `appointments_enabled = 0` antwortet die Ressource `403 FEATURE_DISABLED` mit `"feature": "appointments"`.

### Alle Termine abrufen
**Endpoint:** `GET /api.php?resource=appointments`

**Query-Parameter:**
- `id`: Einzelner Termin. **Die Gruppengrenze gilt hier genauso wie für die Liste:** Für alle
  Rollen außer Admin und Manager wird nur ein Termin geliefert, dessen Terminart einer Gruppe
  des eigenen Mitglieds zugeordnet ist. Jeder andere Termin wird wie ein nicht vorhandener
  beantwortet (`404 "Appointment not found"`), damit die Antwort seine Existenz nicht verrät —
  ebenso ein Konto ohne verknüpftes Mitglied oder ohne Gruppe. Eine Terminart **ohne**
  Gruppenzuordnung ist damit, wie in der Liste, für Mitglieder unsichtbar. Der Einzelabruf
  liefert kein `responses_enabled` und keine `responses`-Summen (siehe unten)
- `year`: Filter nach Jahr
- `month`: Filter nach Monat (Auch in Kombination mit Jahr)
- `from_date`: Filter nach Termine ab Zeitpunkt
- `to_date`: Filter nach Termine bis Zeitpunkt
- `type_id`: Filter auf eine bestimmte Terminart
- `member_id`: Nur Termine, deren Terminart einer Gruppe dieses Mitglieds zugeordnet ist.
  **Wirkt nur für Admin und Manager.** Für alle anderen Rollen wird der Parameter ignoriert;
  sie sehen immer die Termine der Gruppen ihres eigenen Mitglieds (bis 1.9.2 ließ sich die
  Gruppengrenze damit verschieben)
- `locations=1`: Statt der Terminliste ein Array bisher verwendeter Orte (letzte zwei Jahre,
  häufigste zuerst, höchstens 50) — für die Vorschlagsliste des Ortsfelds. **Nur Admin und
  Manager**, sonst `403`. Seit 1.10.0:

  ```json
  ["Probelokal", "Stadthalle Musterhausen", "Vereinsheim"]
  ```

**Response:**
```json
[
  {
    "appointment_id": 1,
    "title": "Probe",
    "description": null,
    "location": "Proberaum",
    "date": "2024-03-15",
    "start_time": "19:00:00",
    "end_time": "21:00:00",
    "created_by": 1,
    "created_at": "2024-03-01 10:12:00",
    "is_auto_created": 0,
    "series_id": null,
    "is_detached": 0,
    "type_id": 1,
    "type_name": "Probe",
    "color": "#667eea",
    "type_description": null,
    "responses_enabled": 0,
    "responses": {
      "yes": 6,
      "no": 3,
      "maybe": 4,
      "open": 20,
      "own": null,
      "expected": false
    }
  }
]
```

`responses` erscheint nur in der gefilterten Abfrage und ist bei Terminarten ohne Rückmeldung
`null` — Einzelheiten unten unter „Feld `responses`".

**Felder `location` und `end_time` (seit 1.10.0):** Ort und Ende des Termins, beide optional und
`null`, wenn nicht gesetzt. Rein informativ — sie gehen in keine Auswertung ein. Liegt
`end_time` vor `start_time`, meint es den Folgetag. Bis 1.9.3 stand beides in diesem Beispiel,
ohne dass es die Felder gab.

**Felder `series_id` und `is_detached` (seit 1.11.0, FI-7):** `series_id` verweist auf die Serie
(Ressource [`appointment_series`](#terminserien-appointment_series)), `null` bei einem
gewöhnlichen Einzeltermin. `is_detached` (0/1) heißt: sichtbar Teil der Serie, aber von
Serienaktionen ausgenommen — gesetzt durch Bearbeiten „nur dieser" oder automatisch, wenn eine
Serienaktion einen Termin mit erfassten Daten stehen lassen muss. **`PUT` auf einen Serientermin
setzt `is_detached = 1`** (bei der ersten tatsächlichen Änderung; ein `PUT` ohne Felder ändert
nichts); dasselbe gilt für einen [CSV-Import](#import), der den Termin ändert. **`DELETE` eines Serientermins trägt sein Datum in `exdates` der Serie ein**, damit
„Serie fortsetzen" es nicht wieder erzeugt; die Serienzeile selbst bleibt dabei stehen, auch wenn
danach kein Termin mehr auf sie zeigt — das erledigt nur `DELETE appointment_series`.

Die Gruppen eines Termins ergeben sich aus seiner Terminart (`appointment_types`), nicht aus
dem Termin selbst.

**Feld `responses` (seit 1.7.0):** Nur wenn die Anfrage `year`, `from_date` oder `to_date`
mitschickt — ohne einen dieser Filter fehlt der Schlüssel ganz, damit die je Termin korrelierten
Abfragen nicht bei jedem ungefilterten Abruf der gesamten Historie laufen (so ruft die
Check-in-PWA die Liste mit `member_id` allein ab; sie holt Rückmeldungen stattdessen über
`resource=appointment_responses&upcoming=1`). Bei Terminarten mit Rückmeldung
`{"yes": 12, "no": 3, "maybe": 2, "open": 8, "own": "yes", "expected": true}` — `open` zählt
erwartete Mitglieder ohne Antwort, `own` ist die Antwort des Mitglieds, das mit dem angemeldeten
Konto verknüpft ist (sonst `null`) — **unabhängig von einer `member_id`-Filterung**, immer das
eigene Mitglied des Kontos, auch für Admin und Manager; die Zusage kann dadurch eine Antwort
zeigen, die inzwischen gar nicht mehr zählt (Mitglied nicht mehr erwartet). `expected` (Boolean)
sagt, ob dieses Mitglied für den Termin erwartet ist. Bei Terminarten ohne Rückmeldung `null`.

**`include=attendance`** (nur zusammen mit `year`, `from_date` oder `to_date`): hängt je Termin,
dessen Check-in-Fenster offen ist (Startzeit minus `checkin_tolerance_hours`, Uhr der Datenbank),
die Anwesenheit an.

- Admin und Manager: `"attendance": {"expected": 22, "present": 18, "excused": 3, "missing": 1}` —
  `expected` folgt derselben Regel wie die Anwesenheitsliste (Gruppen der Terminart, Aktivzeitraum
  des Mitglieds), `missing` ist der Rest und nie negativ.
- Alle übrigen Rollen (Mitglieder): stattdessen `"own_attendance": "present" | "excused" | "missing" | null` — `null`,
  wenn der Termin noch nicht begonnen hat oder das Mitglied nicht erwartet wurde. Zahlen über
  andere erhalten Mitglieder nicht.
- Künftige Termine tragen `"attendance": null` bzw. `"own_attendance": null`.
- Ohne den Parameter bleibt die Antwort unverändert.
- **Ohne Zeitraum wird der Parameter stillschweigend ignoriert** (keine Fehlermeldung): Ohne
  `year`, `from_date` oder `to_date` liefe die Zählung über die ganze Historie — dieselbe
  Kostengrenze wie bei den Rückmeldungssummen darüber.
- Der Einzelabruf (`?id=`) kennt den Zusatz nicht.

Bei abgeschalteter Anwesenheitserfassung entfällt der Zusatz still: Die Antwort trägt dann
weder `attendance` noch `own_attendance` (seit OI-62, Etappe 2).

**`dependents=1`** (nur Einzelabruf `?id=`, nur Admin und Manager, seit OI-125): hängt an den Termin,
was ein `DELETE` mitlöschen würde:

`"dependents": {"records": 0, "responses": 12, "exceptions": 3}`

- `records` Erfassungen, `responses` Rückmeldungen, `exceptions` Anträge jeder Art (Entschuldigung
  und Zeitkorrektur).
- Andere Rollen erhalten mit dem Parameter `403`; ohne ihn bleibt der Einzelabruf unverändert.
- Die Check-in-App nennt die Zahlen in der Rückfrage vor dem Löschen und löscht bei `records > 0`
  nicht selbst, sondern verweist aufs Dashboard.

---

### Termin erstellen
**Endpoint:** `POST /api.php?resource=appointments`

**Berechtigung:** Admin/Manager

**Request:**
```json
{
  "title": "Konzert",
  "description": "Treffpunkt 18:00 am Bühneneingang",
  "date": "2024-06-15",
  "start_time": "19:00",
  "end_time": "21:30",
  "location": "Stadthalle",
  "type_id": 1
}
```

Pflicht sind `title`, `date` und `start_time`. Fehlt `type_id` (oder ist es `null` bzw. leer),
gilt die Standard-Terminart.

**Pflichtfelder, Beschreibung und Terminart** werden geprüft, bevor etwas geschrieben wird; ein
Verstoß ergibt `400 {"message": "…"}`:

| Feld | Regel |
|---|---|
| `title` | Text, wird getrimmt; nicht leer, höchstens 200 Zeichen |
| `date` | `JJJJ-MM-TT` und ein echtes Kalenderdatum (`2026-02-30` wird abgelehnt) |
| `start_time` | `HH:MM` oder `HH:MM:SS`, 00:00 bis 23:59; gespeichert als `HH:MM:SS` |
| `description` | optional; Text oder `null`, wird getrimmt, leer = `null` |
| `type_id` | positive Ganzzahl einer **vorhandenen** Terminart |

Bis einschließlich 1.17.1 fehlte diese Prüfung: Ein Datum `"kaputt"` wurde mit `201` angelegt,
eine unbekannte `type_id` endete in HTTP `200` mit einer HTML-Fehlerseite statt JSON, und eine
Liste als `description` wurde als Text `"Array"` gespeichert.

**`end_time` und `location` (seit 1.10.0), beide optional:**

| Feld | Regel | Fehler |
|---|---|---|
| `end_time` | `HH:MM` oder `HH:MM:SS`; leer oder `null` = kein Ende; vor dem Beginn = Folgetag | `400` bei ungültigem Format oder wenn es **gleich** dem Beginn ist |
| `location` | Text, wird getrimmt; leer oder `null` = kein Ort | `400` bei mehr als 200 Zeichen |

**Response:**
```json
{
  "message": "Appointment created",
  "id": 42
}
```

Existiert im Toleranzfenster bereits ein Termin derselben Terminart, antwortet der Endpunkt mit
`409` und nennt ihn.

---

### Termin aktualisieren
**Endpoint:** `PUT /api.php?resource=appointments&id=1`

**Berechtigung:** Admin/Manager

**Felder:** `title`, `type_id`, `description`, `date`, `start_time`, `end_time`, `location`
(die beiden letzten seit 1.10.0, Regeln wie bei „Termin erstellen")

Für mitgeschickte `title`, `date`, `start_time`, `description` und `type_id` gelten dieselben
Regeln wie bei „Termin erstellen“ (`400` bei Verstoß, der Termin bleibt dann unverändert).
`title`, `date` und `start_time` lassen sich nicht per `null` löschen; `"type_id": null` entfernt
die Terminart, `"description": null` oder `""` die Beschreibung.

Ein Ende gleich dem Beginn wird auch dann mit `400` abgelehnt, wenn nur eines der beiden Felder
im Request steht: Ändert der Request nur `start_time` auf das gespeicherte Ende, gilt dieselbe
Regel wie umgekehrt.

**`PUT` ist eine Teiländerung, keine Vollersetzung.** Geschrieben wird nur, was im Request steht;
alle übrigen Felder bleiben unberührt. Ein ausdrückliches `null` ist dagegen eine Angabe und
löscht den Wert. Ein `PUT` auf eine unbekannte `id` ergibt `404 {"message": "Appointment not
found"}`.

Liegt nach der Änderung ein anderer Termin **derselben Terminart** im Toleranzfenster
(`checkin_tolerance_hours`), antwortet der Endpunkt mit `409` und nennt den bestehenden Termin.
Geprüft wird der Zustand nach dem Update: Fehlen `date`, `start_time` oder `type_id` im Request,
gelten die gespeicherten Werte.

**Bis einschließlich 1.9.0 war dies eine Vollersetzung.** Ein `PUT` ohne `title` und `type_id`
nullte beide, `date` und `start_time` wurden zu `0000-00-00`; die Dublettenprüfung fiel bei einem
Teil-Update still aus (OI-69). Wer vor 1.9.1 alle fünf Felder mitschickte, ist davon nicht
betroffen — die mitgelieferte Oberfläche tut das.

**Verschiebt ein `PUT` das `date` eines Serientermins tatsächlich** (seit 1.11.0, FI-7): Das
**alte** Datum wandert zusätzlich in `exdates` der Serie — genau wie bei `DELETE appointments`.
Ohne diesen Eintrag würde eine spätere Serienaktion mit einer Regel, die denselben Wochentag
trifft (z. B. ein `action=split`), am alten Datum erneut einen Termin anlegen: eine doppelte
Probe. Geprüft wird `appointmentFieldChanged('date', …)` — ein `PUT`, das `date` unverändert
mitschickt oder gar nicht sendet, trägt nichts nach.

**Verlegen mit vorhandenen Zusagen (seit OI-124):** Ändern sich `date` oder `start_time`
tatsächlich und liegen für den Termin Rückmeldungen `yes` oder `maybe` vor, entscheidet der
Aufrufer über das zusätzliche Feld `reset_responses`:

| `reset_responses` | Wirkung |
|---|---|
| fehlt | `409` (siehe unten), **nichts** wird geschrieben |
| `true` | Termin geändert, Rückmeldungen `yes`/`maybe` gelöscht — in einer Transaktion |
| `false` | Termin geändert, alle Rückmeldungen bleiben (Verhalten bis OI-124) |
| anderer Typ | `400 {"message": "reset_responses muss true oder false sein"}` |

Absagen (`no`) bleiben immer stehen, samt verknüpftem Antrag. Andere Felder (`title`, `location`,
`end_time`, `type_id`, `description`) lösen keine Rückfrage aus, ebenso wenig unverändert
mitgeschickte Werte. Die Dublettenprüfung läuft vorher; ihr `409` trägt kein `code`.

```json
{
  "code": "responses_affected",
  "message": "Für den Termin liegen Zusagen vor, Datum oder Beginn ändern sich",
  "appointments": 1,
  "responses": 12
}
```

**Antwort (`200`):** `{"message": "Appointment updated", "responses_reset": 0}` — `responses_reset`
zählt die gelöschten Rückmeldungen.

**Änderung für Skripte:** Bis OI-124 antwortete ein solches `PUT` mit `200`. Wer Termine per API
verlegt, schickt `reset_responses` mit, um die Rückfrage zu vermeiden.

---

### Termin löschen
**Endpoint:** `DELETE /api.php?resource=appointments&id=1`

**Berechtigung:** Admin/Manager

**Seit 1.8.0:** Trifft `id` keinen Datensatz (bereits gelöscht, erfundene ID), antwortet der
Endpunkt mit `404` statt wie zuvor mit `200`.

**Seit 1.9.1:** Fehlt `id` ganz, antwortet der Endpunkt mit `400 {"message": "id ist
erforderlich"}` statt mit einer Erfolgsmeldung (OI-56).

---

## Terminserien (appointment_series)

**Abschaltbar** (seit OI-62, Etappe 2): Bei `appointments_enabled = 0` antwortet die Ressource `403 FEATURE_DISABLED` mit `"feature": "appointments"`.

**Seit 1.11.0 (FI-7).** Eine Serie ist eine Regel (Teilmenge von RFC 5545) plus Vorlage; die
Termine selbst sind gewöhnliche `appointments` mit `series_id` (siehe oben). Termine mit
erfassten Daten löscht keine Serienaktion — sie löst sie ab (`is_detached = 1`) und meldet sie,
statt sie zu verwerfen.

**Berechtigung:** Admin/Manager für **jeden** Aufruf dieser Ressource. Ein einfacher Nutzer oder
ein Gerät bekommt `403`.

**Vorschau statt Materialisierung:** `POST` (Anlegen), `POST …&action=split` und
`POST …&action=extend` akzeptieren zusätzlich `?preview=…` — derselbe Code rechnet den Plan,
schreibt aber nichts. **Jeder gesetzte Wert außer `'0'`** (`preview=1`, `preview=true`,
`preview=yes` …) gilt als Vorschau; nur ein fehlender Parameter oder `preview=0` schreibt
tatsächlich.

**„Seriendefinition"** — gemeinsamer Anfragekörper für Anlegen und `action=split`:
```json
{
  "rrule": "FREQ=WEEKLY;INTERVAL=1;BYDAY=TU",
  "start_date": "2026-10-06", "until": "2027-07-27",
  "exdates": ["2026-12-29"],
  "title": "Gesamtprobe", "type_id": 3, "description": null,
  "start_time": "19:30", "end_time": "22:00", "location": "Probelokal"
}
```
Pflicht sind `rrule`, `start_date`, `until`, `title` und `start_time`; `type_id`, `description`,
`end_time`, `exdates` sind optional. Fehlt `type_id`, gilt die Standard-Terminart wie bei
`POST appointments`. `end_time` und `location` folgen denselben Regeln wie bei `appointments`
(seit 1.10.0).

### Serie abrufen
**Endpoint:** `GET /api.php?resource=appointment_series&id=1`

```json
{
  "series_id": 1, "rrule": "FREQ=WEEKLY;INTERVAL=1;BYDAY=TU",
  "start_date": "2026-10-06", "until": "2027-07-27", "exdates": ["2026-12-29"],
  "title": "Gesamtprobe", "type_id": 3, "description": null,
  "start_time": "19:30:00", "end_time": "22:00:00", "location": "Probelokal",
  "created_by": 1, "created_at": "2026-09-18 10:00:00",
  "appointment_count": 39, "detached_count": 2
}
```
`appointment_count` und `detached_count` zählen die zugehörigen `appointments` (letztere davon
mit `is_detached = 1`). Unbekannte `id` → `404`.

### Serie anlegen (und Vorschau)
**Endpoint:** `POST /api.php?resource=appointment_series` (Vorschau: `?preview=1`)

**Request:** die Seriendefinition (siehe oben), ohne `id`.

**Antwort der Vorschau (`200`)** — Beispiel für `FREQ=WEEKLY;INTERVAL=1;BYDAY=FR` über Ostern:
```json
{
  "occurrences": [
    { "date": "2031-04-04", "holiday": null, "conflict": null, "excluded": false, "locked": false },
    { "date": "2031-04-11", "holiday": "Karfreitag", "conflict": null, "excluded": false, "locked": false },
    { "date": "2031-04-18", "holiday": null,
      "conflict": { "appointment_id": 88, "title": "Jugendprobe", "start_time": "19:45:00" },
      "excluded": false, "locked": false },
    { "date": "2031-04-25", "holiday": null, "conflict": null, "excluded": false, "locked": false }
  ],
  "count": 3
}
```
`occurrences` enthält **alle** Daten der Regel im Zeitraum — **ohne** die gesendeten `exdates`
angewandt, damit die Oberfläche sie als bereits abgewählt anzeigen kann (`excluded: true`).
Ebenfalls `excluded: true`, aber zusätzlich `locked: true`: Ausfälle, die der Server unabhängig
von der Auswahl der Oberfläche immer anwendet (in der Praxis nur bei `action=split`, siehe dort —
die aus dem Bestand übernommenen `exdates`) — nicht abwählbar.

**`holiday` schließt einen Tag NICHT automatisch aus.** Der Server meldet mit `holiday` nur den
Namen; `excluded` bleibt bei einem Feiertag `false`, solange das Datum nicht zusätzlich in den
gesendeten `exdates` steht oder gesperrt (`locked`) ist — ein Feiertagstermin würde also
angelegt, wenn die Oberfläche ihn nicht selbst abwählt. Das tut sie: Sie zeigt einen Tag mit
`holiday` von vornherein abgewählt an und schickt ihn beim Anlegen als `exdates` mit, sofern die
Nutzerin ihn nicht bewusst wieder anhakt. Wer die Ressource direkt aufruft (nicht über die
mitgelieferte Oberfläche), muss Feiertage also **selbst** in `exdates` aufnehmen, wenn sie nicht
entstehen sollen.

`conflict` zeigt einen kollidierenden Bestandstermin (Toleranzfenster,
`checkin_tolerance_hours`); ein solcher Tag zählt nicht in `count`. `count` ist die Zahl der
Termine, die ein tatsächliches Schreiben anlegen würde (`excluded: false` **und**
`conflict: null` — ein reiner Feiertag ohne abgewähltes `exdate` zählt hier also mit). Ergibt die
Regel im Zeitraum **keinen einzigen** Termin (auch keinen ausgeschlossenen), antwortet der
Endpunkt mit `400 {"message": "Die Regel ergibt in diesem Zeitraum keinen Termin"}` — auch in der
Vorschau.

**Schreiben (`201`):** legt die Serienzeile und je nicht abgewähltem Datum einen Termin an, in
einer Transaktion. Kollisionen werden dabei **erneut** geprüft (die Vorschau ist nur ein
Vorschlag) und ausgelassen; ausgelassene Daten — abgewählte **und** neu kollidierende — landen in
`exdates` der gespeicherten Serie.
```json
{
  "series_id": 12, "created": 34,
  "skipped": [
    { "date": "2026-10-20", "reason": "conflict",
      "conflict": { "appointment_id": 88, "title": "Jugendprobe", "start_time": "19:45:00" } }
  ]
}
```
Kollidieren oder entfallen **alle** Termine der Regel, wird **nichts** geschrieben (Rollback):
`409 {"message": "Alle Termine der Serie kollidieren mit bestehenden Terminen oder sind
abgewählt", "skipped": [...]}`.

### Serie ändern: „Dieser und alle folgenden" ohne Regeländerung
**Endpoint:** `PUT /api.php?resource=appointment_series&id=1`

**Request:** `from_date` (Pflicht) plus eine beliebige Teilmenge der Vorlagenfelder (`title`,
`type_id`, `description`, `start_time`, `end_time`, `location`) — wie bei `PUT appointments` ist
das eine **Teiländerung**: nur gesendete Felder wirken.
```json
{ "from_date": "2027-01-05", "start_time": "20:00" }
```

Aktualisiert werden die Vorlage der Serie **und** alle ihre Termine mit `date >= from_date` und
`is_detached = 0`, **an Ort und Stelle** (IDs bleiben, damit Anwesenheit, Rückmeldungen und
Arbeitszeit hängen bleiben). Geprüft wird **je Termin mit seinen wirksamen Werten**: das
gesendete (normalisierte) Feld, sonst der bisherige Stand dieses einzelnen Termins — ein
früherer Teil-`PUT` mit einem anderen `from_date` kann Termine bereits von der aktuellen Vorlage
abweichen lassen.

Ein Termin bleibt unverändert, wird abgelöst (`is_detached = 1`) und im Ergebnis gemeldet, wenn:
- die Änderung sein Ende dem Beginn gleichmachen würde (`reason: invalid_time`),
- **nur** bei einer Änderung von `start_time` oder `type_id`: die neuen Werte mit einem
  bestehenden Termin derselben Terminart im Toleranzfenster kollidieren würden
  (`reason: conflict`, mit `conflict {appointment_id, title, start_time}`), oder
- **nur** bei einer Änderung von `start_time` oder `type_id`: für den Termin bereits
  **Anwesenheit erfasst** ist (`reason: has_data` — geprüft wird ausschließlich `records`, **nicht**
  Rückmeldungen, Ausnahmen oder Arbeitszeit; diese ziehen mit der Serie weiter, damit sich ein
  bereits zugesagter künftiger Termin noch verschieben lässt — was mit den Zusagen geschieht,
  regelt `reset_responses`, siehe unten).

Titel, Beschreibung, Ort und Ende ändern sich bei erfasster Anwesenheit normal weiter — nur
Beginn und Terminart schützen eine erfasste Anwesenheit (Pünktlichkeit) vor dem Mitziehen.

**Antwort (`200`):**
```json
{
  "updated": 27,
  "detached": [
    { "appointment_id": 145, "date": "2027-01-12", "reason": "has_data" },
    { "appointment_id": 146, "date": "2027-01-19", "reason": "conflict",
      "conflict": { "appointment_id": 90, "title": "Jugendprobe", "start_time": "20:00:00" } }
  ]
}
```
`updated` zählt **jeden tatsächlich geschriebenen** Termin — auch wenn sich kein Feld dadurch
inhaltlich ändert (der Request schickt z. B. denselben Wert erneut). Die **Vorlage der Serie
wird geschrieben, sobald mindestens ein Feld im Request steht** — unabhängig davon, wie viele
(oder ob überhaupt) folgende Termine tatsächlich aktualisiert werden; `updated: 0` ist also
möglich, während die Serienvorlage bereits den neuen Wert trägt (z. B. wenn ab `from_date` alle
Termine abgelöst sind oder es dort keine mehr gibt). **Fehlt jedes Vorlagenfeld im Request**,
ändert sich nichts — auch die Serienvorlage nicht —, und die Antwort ist sofort
`{"updated": 0, "detached": []}`.

**Verlegen mit vorhandenen Zusagen (seit OI-124):** Ändert sich der Beginn aktualisierter Termine
und liegen dort Rückmeldungen `yes` oder `maybe` vor, gilt dasselbe Feld `reset_responses` wie bei
`PUT appointments` (fehlt → `409 responses_affected`, nichts geschrieben, auch nicht die
Serienvorlage; `true` → löschen; `false` → behalten; anderer Typ → `400`). `appointments` im
`409` zählt die betroffenen Termine. Abgelöste Termine (`detached`) behalten ihren Beginn und
zählen nicht mit. Die Antwort `200` enthält zusätzlich `responses_reset`.

### Regel ab einem Termin ändern: „Dieser und alle folgenden" mit Regeländerung (Split)
**Endpoint:** `POST /api.php?resource=appointment_series&id=1&action=split`
(Vorschau: zusätzlich `?preview=1`)

**Request:** `from_date` (Pflicht) plus eine vollständige Seriendefinition (`rrule` bis
`location`, ohne `start_date` — `from_date` wird dafür verwendet).

Beendet die **alte** Serie am Vortag von `from_date` (wie `DELETE …&from=` unten) und legt eine
**neue** Serie ab `from_date` nach der neuen Regel an — beides in **einer** Transaktion. Die
`exdates` der alten Serie ab `from_date` gehen automatisch in die neue Serie über (ein einzeln
gelöschter Termin kommt so nicht zurück); in der Vorschau erscheinen sie als
`excluded: true, locked: true` und lassen sich nicht abwählen.

**Vorschau (`200`)** ergänzt `occurrences` und `count` um:
- `removes`: Zahl der folgenden Termine ohne Daten, die das Beenden der alten Serie löschen würde,
- `keeps`: Zahl der folgenden Termine **mit** Daten, die abgelöst stehen bleiben statt ersetzt zu
  werden.

**Schreiben (`201`):**
```json
{
  "series_id": 13, "created": 20, "skipped": [],
  "removed": 5,
  "detached": [ { "appointment_id": 150, "date": "2027-01-12", "reason": "has_data" } ],
  "series_deleted": false
}
```
`removed`, `detached` und `series_deleted` beschreiben das Beenden der **alten** Serie (siehe
`DELETE …&from=`) — `series_deleted: true` heißt, ihre Zeile wurde gelöscht, weil kein Termin
mehr auf sie zeigt (oder weil `from_date` der Serienbeginn war und die alte Serie damit ganz
endet).

Kollidieren oder entfallen **alle** Termine der **neuen** Regel, wird die gesamte Aktion
zurückgerollt — **auch das Beenden der alten Serie unterbleibt**: `409 {"message": "Alle Termine
der neuen Regel kollidieren oder sind abgewählt", "skipped": [...]}`. Ist `from_date` inzwischen
nicht mehr innerhalb der (zwischenzeitlich geänderten) Serie, antwortet der Endpunkt mit
`409 {"message": "Die Serie wurde inzwischen geändert"}` (Wettlauf zweier Aufrufe, z. B. ein
Doppelklick).

### Serie fortsetzen
**Endpoint:** `POST /api.php?resource=appointment_series&id=1&action=extend`
(Vorschau: zusätzlich `?preview=1`)

**Request:** `until` (Pflicht, neues Ende) sowie optional `exdates` (zusätzliche Ausfälle, werden
mit den bestehenden der Serie zusammengeführt).
```json
{ "until": "2028-01-31", "exdates": ["2027-08-03"] }
```
Das neue `until` muss **nach** dem bisherigen liegen und darf höchstens 12 Monate über das
bisherige hinausgehen, sonst `400`. Erzeugt werden nur Termine im Bereich `(altes until, neues
until]`, nach der gespeicherten Regel und Vorlage — der Wochentakt (alle `n` Wochen) bleibt am
ursprünglichen Serienbeginn verankert, nicht am neuen Bereich.

**Antwort (`200`, kein `201` — dieselbe Serie):**
```json
{ "created": 22, "skipped": [] }
```
Hat sich `until` der Serie seit der Vorschau bereits geändert (Wettlauf), antwortet der Endpunkt
mit `409 {"message": "Die Serie wurde inzwischen geändert"}`.

### Serie ab einem Termin beenden
**Endpoint:** `DELETE /api.php?resource=appointment_series&id=1&from=2027-01-05`

Setzt `until` der Serie auf den Vortag von `from`. Ihre nicht abgelösten Termine ab `from`:
ohne erfasste Daten werden **gelöscht** (wie ein einzelnes `DELETE appointments`), mit Daten
werden sie **abgelöst** (`is_detached = 1`) und gemeldet — geprüft wird hier die **breite**
Definition „Termin mit Daten" (`records`, `appointment_responses`, `exceptions`,
`work_sessions`), nicht nur Anwesenheit.

Ist `from` der Serienbeginn (oder liegt davor), endet die Serie **ganz**: Die Serienzeile wird in
jedem Fall gelöscht, und verbleibende (abgelöste) Termine werden zu gewöhnlichen Einzelterminen
(`series_id = NULL`, `is_detached = 0`) — sonst bliebe ein verwaister Ablöse-Merker stehen. Liegt
`from` **nach** dem Serienbeginn, wird die Serienzeile nur gelöscht, wenn danach kein Termin mehr
auf sie zeigt.

```json
{
  "removed": 8,
  "detached": [ { "appointment_id": 150, "date": "2027-01-12", "reason": "has_data" } ],
  "series_deleted": true
}
```

**Hinweis zu `DELETE appointments`:** Das Löschen eines **einzelnen** Serientermins löscht die
Serienzeile dagegen **nie**, auch wenn danach kein Termin mehr auf sie zeigt — sonst würde ein
versehentliches Löschen des letzten Termins „Serie fortsetzen" unmöglich machen. Nur
`DELETE appointment_series` räumt die Zeile auf.

### Validierung (`400`)
- `rrule` außerhalb der Teilmenge (`WEEKLY` mit `INTERVAL` 1–4 und mindestens einem Wochentag,
  `MONTHLY` mit `INTERVAL=1` und genau einer Position wie `2TU` oder `-1WE`) — je nach Verstoß
  eine eigene deutsche Meldung
- `start_date`/`until` kein gültiges Datum; `until < start_date`; `until` mehr als 12 Monate nach
  `start_date` (bei `extend`: nach dem bisherigen `until`)
- die Regel ergibt im Zeitraum keinen einzigen Termin
- Vorlagenfelder wie bei `POST`/`PUT appointments` (Titel Pflicht, `start_time` Pflicht,
  `end_time`- und `location`-Regeln aus 1.10.0)
- `from_date` (PUT, `action=split`) außerhalb `[start_date, until]` der Serie
- `exdates` fehlerhaft: kein Array oder ein Eintrag kein gültiges Datum

Unbekannte `id` → `404`. Einfacher Nutzer oder Gerät → `403`.

---

## Feiertage (holidays)

**Abschaltbar** (seit OI-62, Etappe 2): Bei `appointments_enabled = 0` antwortet die Ressource `403 FEATURE_DISABLED` mit `"feature": "appointments"`.

**Seit 1.11.0 (FI-16).** Berechnete gesetzliche Feiertage (Gauß/Meeus-Osterformel), **ohne**
externe Quelle und **ohne** `ext-calendar`. Bundesweite Feiertage immer, dazu die des in den
Einstellungen hinterlegten Bundeslands (`holiday_region`, siehe unten).

**Ostersonntag und Pfingstsonntag stehen immer in der Antwort** — unabhängig von `region`, auch
ohne hinterlegtes Bundesland. Gesetzliche Feiertage sind beide nur in Brandenburg (`BB`); hier
zählt nicht der Rechtsstatus: Sie sind bewusst gesetzt, damit Serien an diesen Tagen
standardmäßig ausfallen. In der Serienvorschau lassen sie sich wieder anhaken.

### Feiertage abrufen
**Endpoint:** `GET /api.php?resource=holidays&from=2026-10-01&to=2027-07-31`

**Berechtigung:** jede angemeldete Rolle **außer Gerät** (`403`).

**Query-Parameter:** `from`, `to` — beide Pflicht, gültige Datumsangaben, `to >= from`, Zeitraum
höchstens 400 Tage, sonst `400 {"message": "Ungültiger Zeitraum (höchstens 400 Tage)"}`.

**Response:**
```json
{
  "region": "BY",
  "holidays": {
    "2026-10-03": "Tag der Deutschen Einheit",
    "2026-11-01": "Allerheiligen",
    "2026-12-25": "1. Weihnachtstag",
    "2026-12-26": "2. Weihnachtstag"
  }
}
```
`region` ist das eingestellte Länderkürzel oder `null`, wenn keines oder ein unbekanntes
hinterlegt ist — dann liefert `holidays` nur die bundesweiten Feiertage.

**Nicht erzeugt** (bewusst, siehe Einstellung): Feiertage, die nur regional innerhalb eines
Bundeslands gelten (Mariä Himmelfahrt in Bayern, Augsburger Friedensfest, Fronleichnam in Teilen
Sachsens und Thüringens) sowie einmalige Feiertage (z. B. Reformationstag 2017 bundesweit,
8.5.2025 in Berlin).

---

## Kalender-Abo (calendar_feed, calendar)

Seit FI-8. Abschaltbar über `calendar_feed_enabled` (Standard **aus**, setzt die
Terminplanung voraus). Je Konto höchstens ein Abo-Link; gespeichert wird nur der SHA-256
des Tokens.

**Demo-Betrieb:** `POST`, `PUT` und `DELETE` auf `calendar_feed` sperrt der Wächter (`403`,
`"demo": true`), `GET` bleibt lesbar. Der Feed antwortet dort immer `404` — Besucher könnten
sonst selbst angelegte Termine als abonnierbaren Kalender unter der Demo-Domain verbreiten.

### Status abrufen

`GET ?resource=calendar_feed`

**Berechtigung:** angemeldetes Konto; Geräte `403`; Funktion aus `403 FEATURE_DISABLED`

```json
{
  "active": true,
  "member_linked": true,
  "hide_declined": true,
  "created_at": "2026-10-07 14:20:00",
  "last_fetched_at": null
}
```

`member_linked: false` bei einem Konto ohne verknüpftes Mitglied — dann ist kein Abo möglich.
`last_fetched_at` wird höchstens stündlich fortgeschrieben.

### Abo-Link erzeugen oder ersetzen

`POST ?resource=calendar_feed` — kein Rumpf nötig. Antwort `201`; **der Link steht nur in
dieser Antwort.** Ersetzen macht den bisherigen Link sofort ungültig und behält
`hide_declined`.

```json
{
  "url": "https://verein.example/api/calendar/3f2a…e9.ics",
  "webcal_url": "webcal://verein.example/api/calendar/3f2a…e9.ics",
  "created_at": "2026-10-07 14:20:00",
  "hide_declined": true
}
```

`409` mit `code: "NO_MEMBER"` ohne verknüpftes Mitglied. Die URL baut der Server aus `BASE_URL`.

### Abgesagte Termine ein- oder ausblenden

`PUT ?resource=calendar_feed` mit `{"hide_declined": false}`. Antwort wie „Status abrufen“.
`400`, wenn `hide_declined` fehlt, `null` oder kein Wahrheitswert ist; `404` ohne Abo.

### Abo beenden

`DELETE ?resource=calendar_feed` — `200 {"message": "Kalender-Abo beendet"}`, auch wenn keins
bestand.

### Feed abrufen

`GET …/api/calendar/<token>.ics` (gleichwertig `?resource=calendar&token=<token>`), auch `HEAD`,
andere Methoden `405`. **Öffentlich** — das Token ist der Zugang; keine Sitzung, kein Cookie.
Antwort `text/calendar` (RFC 5545), Zeitzone `Europe/Berlin`, Zeitraum heute − 3 Monate bis
heute + 12 Monate, nur Termine der Gruppen des verknüpften Mitglieds, ohne automatisch angelegte
Termine und ohne Termine an Tagen, an denen das Mitglied laut Mitgliedschaftszeiträumen inaktiv
ist (dieselbe Regel wie Terminliste der Check-in-App und Statistik). Die eigene Rückmeldung steht
als Präfix im Titel (`✓ `, `✗ `, `? `) und in der Beschreibung; mit `hide_declined` fehlen
abgesagte Termine. Termine, die auch in der Terminliste der Check-in-App stehen (Terminart mit
Rückmeldungen, ab heute nach Serverdatum, höchstens die nächsten 50), tragen einen
**Rückmelde-Link** in die App, `<Basis-URL>/checkin/#rueckmeldung=<appointment_id>` — als
`URL`-Feld und als letzte Zeile der Beschreibung („Rückmeldung geben: …“, mit eigener Rückmeldung
„Rückmeldung ändern: …“). Spätere Termine stehen ohne Link im Kalender und bekommen ihn, sobald
sie nachrücken. Der Link enthält kein Token; die App verlangt die Anmeldung. Ein Termin mit nicht lesbarer
Uhrzeit wird übersprungen (im Fehlerlog vermerkt), der übrige Feed wird geliefert.

Der Feed sendet wie die ganze API **keine CORS-Header**. Es gilt die globale
`Referrer-Policy` aus `public/.htaccess` (`strict-origin-when-cross-origin`); eine eigene setzt
der Feed nicht, Apache würde sie nur als zweiten Header danebenstellen.

`404` mit leerem Rumpf bei unbekanntem Token, deaktiviertem Konto, Konto ohne Mitglied,
abgeschalteter Funktion und im Demo-Betrieb — bewusst ununterscheidbar. Abrufe mit gültigem Token zählen nicht in
die Rate-Grenze für unangemeldete Aufrufe, ungültige schon.

---

## Anwesenheit (records)

**Abschaltbar** (seit OI-62, Etappe 2): Bei `attendance_enabled = 0` — oder abgeschalteter Terminplanung, die sie voraussetzt — antwortet die Ressource `403 FEATURE_DISABLED` mit `"feature": "attendance"`.

### Anwesenheitseinträge abrufen
**Endpoint:** `GET /api.php?resource=records`

**Query-Parameter:**
- `appointment_id`: Alle Einträge eines Termins
- `member_id`: Alle Einträge eines Mitglieds
- `year`: Filter nach Jahr
- `month`: Filter nach Monat (auch in Kombination mit Jahr)
- `from_date`: Filter nach Einträge ab Datum
- `to_date`: Filter nach Einträge bis Datum
- `status`: Filter nach Status (Anwesend / Entschuldigt)
- `appointment_type_id`: Filter nach Termin-Arten

**Response:** Es gibt weder `member_name` noch `appointment_title` — Name und Vorname stehen
getrennt (`name`, `surname`), der Termin liefert `title`:
```json
[
  {
    "record_id": 1,
    "member_id": 5,
    "appointment_id": 10,
    "arrival_time": "2024-03-15 19:05:00",
    "status": "present",
    "checkin_source": "user_totp",
    "source_device": null,
    "location_name": null,
    "created_at": "2024-03-15 19:05:01",
    "name": "Max",
    "surname": "Mustermann",
    "member_number": "M005",
    "title": "Probe",
    "date": "2024-03-15",
    "start_time": "19:00:00",
    "appointment_type_name": "Probe",
    "appointment_type_id": 1
  }
]
```

**`arrival_time` kann seit 1.5.0 `null` sein** und heißt dann: keine Aussage über die Ankunft.
Vorher trug die Spalte in diesem Fall die Startzeit des Termins — ein Eintrag, der wie eine
Messung aussah, ohne eine zu sein. Wer die Spalte auswertet, muss `null` behandeln; das Datum
eines Eintrags steht am Termin (`appointments.date`), nicht an der Ankunft.

`checkin_source` kennt zusätzlich `exception_request` für Einträge aus einem genehmigten
Zeitkorrektur-Antrag. Die Uhrzeit stammt dort aus der Selbstauskunft des Mitglieds.

---

### Einzelner Eintrag
**Endpoint:** `GET /api.php?resource=records&id=1`

**Achtung — andere Feldnamen als die Liste:** Statt `title`/`date`/`start_time` liefert der
Einzelabruf `appointment_title`, `appointment_date` und `appointment_start`:
```json
{
  "record_id": 1,
  "member_id": 5,
  "appointment_id": 10,
  "arrival_time": "2024-03-15 19:05:00",
  "status": "present",
  "checkin_source": "user_totp",
  "source_device": null,
  "location_name": null,
  "created_at": "2024-03-15 19:05:01",
  "name": "Max",
  "surname": "Mustermann",
  "member_number": "M005",
  "appointment_title": "Probe",
  "appointment_date": "2024-03-15",
  "appointment_start": "19:00:00",
  "appointment_type_name": "Probe",
  "appointment_type_id": 1
}
```

**Berechtigung:** Ohne Admin- oder Managerrolle nur der eigene Datensatz. Ein fremder
Datensatz wird wie ein nicht vorhandener beantwortet (`404 "Record not found"`), damit die
Antwort seine Existenz nicht verrät — seit 1.14.1; davor `403 "Access denied"`.

---

### Anwesenheit erfassen (manuell)
**Endpoint:** `POST /api.php?resource=records`

**Berechtigung:** Admin/Manager

**Request:**
```json
{
  "member_id": 5,
  "appointment_id": 10,
  "arrival_time": "2024-03-15 19:05:00",
  "status": "present"
}
```

**Status-Werte:** `present` (anwesend) und `excused` (entschuldigt) — mehr kennt die Spalte
nicht. Unentschuldigtes Fehlen wird nicht gespeichert, sondern aus dem Fehlen eines Eintrags
abgeleitet.

**`arrival_time` ist optional.** Fehlt sie oder ist sie leer, entsteht der Eintrag ohne
Ankunftszeit. Bei Status `excused` ist das der Regelfall: Wer nicht da war, ist nicht angekommen.

**Toleranzband:** Eine angegebene Ankunftszeit muss innerhalb von `checkin_tolerance_hours`
(Vorgabe 2) um die Startzeit des Termins liegen, sonst `400`. Dasselbe Fenster gilt für den
nachträglichen Antrag — ohne diese Grenze ließe sich über den direkten Weg eintragen, was
`resource=exceptions` abweist.

**Fehler:** `400` bei fehlender `member_id`/`appointment_id` oder einer Ankunftszeit außerhalb
des Toleranzbands · `409` wenn für dieses Paar aus Mitglied und Termin bereits ein Eintrag
besteht.

---

### Anwesenheit aktualisieren
**Endpoint:** `PUT /api.php?resource=records&id=1`

**Berechtigung:** Admin/Manager

Dieselben Regeln wie beim Anlegen: `arrival_time` darf leer sein (ein Leerstring löscht die
Angabe), und das Toleranzband wird geprüft — gegen den Termin, der nach der Änderung gilt, denn
ein `PUT` darf den Termin wechseln.

**`PUT` ist eine Teiländerung, keine Vollersetzung.** Geschrieben wird nur, was im Request steht;
`member_id`, `appointment_id`, `arrival_time` und `status` bleiben unberührt, wenn sie fehlen.
Bei `arrival_time` sind „fehlt" und „ist leer" ausdrücklich verschieden: Ein fehlendes Feld lässt
die gespeicherte Zeit stehen, ein Leerstring löscht sie.

**Bis einschließlich 1.9.0 war dies eine Vollersetzung** — ein `PUT` ohne `member_id`,
`appointment_id` und `status` nullte alle drei (OI-69).

---

### Anwesenheit löschen
**Endpoint:** `DELETE /api.php?resource=records&id=1`

**Berechtigung:** Admin/Manager

**Seit 1.8.0:** Trifft `id` keinen Datensatz (bereits gelöscht, erfundene ID), antwortet der
Endpunkt mit `404` statt wie zuvor mit `200`.

**Seit 1.9.1:** Fehlen `id` **und** `member_id`, antwortet der Endpunkt mit `400`. Die
Massenlöschung über `member_id` (ohne `id`) bleibt davon unberührt.

**Massenlöschung:** `DELETE /api.php?resource=records&member_id=5` löscht **alle** Einträge
dieses Mitglieds. Optional zusätzlich `before_date` (Format `YYYY-MM-DD`, undokumentiert bis
jetzt) schränkt auf Einträge vor diesem Termindatum ein — geprüft wird `appointments.date`, nicht
`arrival_time` (die seit 1.5.0 `null` sein darf). Die Antwort trägt statt `message: "Record
deleted"` ein `deleted_count`:
```json
{
  "message": "Records deleted",
  "deleted_count": 42
}
```

---

## Auto Check-In

**Abschaltbar** (seit OI-62, Etappe 2): Bei `attendance_enabled = 0` — oder abgeschalteter Terminplanung, die sie voraussetzt — antwortet die Ressource `403 FEATURE_DISABLED` mit `"feature": "attendance"`.

### Automatischer Check-In
Geräte-Endpunkt (source_device).

**Source-Werte:**
- `user_totp`: QR-Code Scan via PWA
- `device_auth`: Authentifizierungs-Gerät
- `auto_checkin`: Anderes IoT-Gerät

Erfasst Anwesenheit basierend auf aktueller Zeit und Terminzuordnung. 
Sucht passenden Termin im Zeitfenster. Kann automatisch einen neuen Termin anlegen, wenn aktiviert.

**Endpoint:** `POST /api.php?resource=auto_checkin`

**Authentifizierung:** Token empfohlen

**Request:**
```json
{
  "member_id": 5 ODER "member_number": "M123",
  "arrival_time": "2024-03-15 19:05:32",
  "source_device": "device_auth"
}
```

**Wessen Uhr gilt (seit 1.22.2):** `arrival_time` ist **optional**. Fehlt sie, stempelt der
Server mit seiner Uhr. Ob ein mitgeschickter Wert wirkt, hängt am Konto:

| Konto | `arrival_time` aus dem Request |
|---|---|
| `user` (eigenes Mitglied) | **wirkt nicht** — immer die Serveruhr |
| Gerät (`auth_device`, `totp_location`) | wirkt, aber nur bis `checkin_tolerance_hours` zurück (mindestens 10 Minuten) und höchstens 5 Minuten voraus; sonst `400 arrival_time_out_of_range`. Gedacht für die Offline-Warteschlange eines Terminals |
| `admin`, `manager` | wirkt ohne Grenze — sie schreiben Anwesenheiten ohnehin über `records` |

Über `totp_checkin` gilt immer die Serveruhr, gleich welches Konto. Bis 1.22.1 wurde der Wert
von jedem Konto übernommen, und Tagesgrenze wie Toleranzfenster rechneten gegen ihn.

Dasselbe gilt für `tolerance_hours` im Request (0–8): Er wirkt seit 1.22.2 nur noch für
Geräte, sonst gilt die Einstellung `checkin_tolerance_hours`.

**Response (Erfolg, 201 — neu angelegt):** kein `success`, kein `appointment_title` — die
Termindaten stecken verschachtelt in `appointment`:
```json
{
  "message": "Check-in successful",
  "record_action": "created",
  "record_id": 42,
  "arrival_time": "2024-03-15 19:05:32",
  "appointment_id": 10,
  "member_id": 5,
  "checkin_source": "device_auth",
  "source_device": "device_auth",
  "location_name": "Terminal Eingang",
  "appointment_action": "matched",
  "appointment": {
    "appointment_id": 10,
    "title": "Probe",
    "date": "2024-03-15",
    "start_time": "19:00:00",
    "type_id": 1
  },
  "warning": null
}
```
`appointment_action` nennt, woher der Termin stammt: `"matched"` — ein bestehender Termin,
gefunden im Toleranzfenster oder über `appointment_id` gewählt; `"created"` — ohne Treffer neu
angelegt, weil `checkin_auto_create_appointment` eingeschaltet ist (dann trägt `appointment`
zusätzlich `is_auto_created: 1`). Andere Werte gibt es nicht.

`record_action` und `message` hängen zusammen: neu angelegt → `"created"` / „Check-in
successful" (`201`); ein vorhandener Datensatz wird übernommen → `"updated"` / „Check-in
updated" (`200`), oder bleibt stehen (spätere Ankunft, kein Ersatz) → `"unchanged"` / „Check-in
unchanged" (`200`). `warning` steht nur bei `201` im Objekt (auch wenn `null`).

`arrival_time` (seit 1.22.2) ist die Ankunft, die der Datensatz nach dem Aufruf trägt — bei
`"unchanged"` also die frühere, gespeicherte Zeit, nicht die dieses Aufrufs.

**Ort bei Geräten (OI-102):** Ruft ein Gerätekonto auf, ist `location_name` der Gerätename —
wie am Kiosk. Bis dahin stand dort `users.email`, und weil Geräte keine E-Mail haben, war der
Ort immer `null`. Bestandsdaten bleiben so.

**Aktivprüfung bei Geräten (OI-103):** Für ein Gerätekonto muss das Mitglied am **Tag der
`arrival_time`** aktiv sein — `members.active = 1` und der Tag in einem Zeitraum aus
`membership_dates` (ohne Zeiträume genügt `active`), dieselbe Regel wie am Kiosk. Sonst:
```json
{ "message": "Member not active", "reason": "member_inactive" }
```
mit `404`. Maßgeblich ist `reason`; eine unbekannte Nummer bleibt `404 "Member not found"`
**ohne** `reason` (mit `searched_for`). Ein Terminal markiert an `member_inactive` die
Zuordnung als verwaist. Weil der Stichtag das Ankunftsdatum ist, wird ein nachgereichter
Eintrag nach seinem eigenen Tag beurteilt. Die Prüfung gilt **nur für Gerätekonten**: Admin und
Manager dürfen über diesen Endpunkt bewusst auch für inaktive Mitglieder nachtragen, und auch für
`user` wird nicht geprüft.

**Fehler (kein Termin):** `409`
```json
{
  "message": "Kein passender Termin gefunden",
  "reason": "no_matching_appointment",
  "hint": "Bitte beim Vorstand melden"
}
```
Kein `success`-Feld; `message`, `reason` und `hint` sind die tatsächlichen Felder.

**Zusätzliches Feld (seit 1.2.4):**

| Feld | Typ | Pflicht | Beschreibung |
|---|---|---|---|
| `appointment_id` | int | nein | Bewusst gewählter Termin. Muss am selben Tag wie die Ankunft liegen und für die Gruppen des Mitglieds zugelassen sein. Ohne Angabe sucht der Server im Toleranzfenster. |

**Antworten (seit 1.2.4):**

| Status | `reason` | Bedeutung |
|---|---|---|
| `201` / `200` | – | Check-in angelegt oder aktualisiert |
| `400` | `arrival_time_out_of_range` | Nur Geräte: `arrival_time` liegt außerhalb des zulässigen Zeitraums (seit 1.22.2) |
| `403` | `appointment_not_permitted` | Termin gehört zu einer anderen Gruppe |
| `404` | – | `"Member not found"`: Nummer bzw. `member_id` unbekannt |
| `404` | `member_inactive` | Nur Gerätekonten: Mitglied am Tag der Ankunft nicht aktiv (OI-103) |
| `404` | `appointment_not_found` | `appointment_id` existiert nicht |
| `409` | `appointment_wrong_day` | Termin liegt an einem anderen Tag |
| `409` | `appointment_outside_tolerance` | Termin liegt zeitlich außerhalb von `checkin_tolerance_hours` |
| `409` | `no_matching_appointment` | Kein Treffer und die Automatik ist abgeschaltet |

Das Zeitfenster steht in der Einstellung `checkin_tolerance_hours`, ob ohne Treffer ein Termin
angelegt wird in `checkin_auto_create_appointment` (siehe
[Systemeinstellungen](#systemeinstellungen-settings)). Ein automatisch erzeugter Termin trägt
`is_auto_created = 1`.

**Die Toleranz gilt auch für einen gewählten Termin** (`appointment_id`), nicht nur für die
automatische Suche. Die Tagesgrenze allein reicht nicht als Schutz: Ohne die Zeitprüfung ließe
sich für einen beliebigen Termin desselben Tages einchecken, unabhängig von der tatsächlichen
Uhrzeit.

**Seit 1.3.0:** `record_id`, `member_id` und `appointment_id` sind in den Antworten JSON-Zahlen
(zuvor teils Strings). Wo der Request-Wert wirkt (Gerät, Verwalter), wird `arrival_time` als
`Y-m-d H:i:s` gespeichert — ein ISO-Input mit `T` (z. B. `2026-09-04T19:05:32`) wird ebenso
normalisiert wie das PWA-Format.

---

## TOTP Check-In

**Abschaltbar** (seit OI-62, Etappe 2): Bei `attendance_enabled = 0` — oder abgeschalteter Terminplanung, die sie voraussetzt — antwortet die Ressource `403 FEATURE_DISABLED` mit `"feature": "attendance"`.

### Check-In mit TOTP-Code
Standortverifizierter Check-In mit zeitbasiertem Einmalpasswort.
Wird automatisch für Authorisierten User durchgeführt (z.B. User über PWA).

**Endpoint:** `POST /api.php?resource=totp_checkin`

**Authentifizierung:** Token empfohlen

**Request:**
```json
{
  "totp_code": "123456",
  "source_device": "user_totp"
}
```

Seit 1.22.2 stempelt ein TOTP-Check-in **immer** mit der Serveruhr: Der Code belegt, dass
jemand die Station jetzt sieht. `arrival_time` ist nicht mehr Pflicht; wer sie weiter schickt
(die Check-in-App bis 1.22.1), wird nicht abgewiesen, der Wert wirkt aber nicht.

**Response (gültiger Code):** Ein gültiger Code ruft intern `handleAutoCheckin()` auf — die
Antwort ist **identisch** mit der des Auto-Check-In (siehe oben), inklusive `message`,
`record_action`, `record_id`, `appointment_id`, `member_id`, `checkin_source` (hier
`user_totp`), `source_device`, `location_name`, `appointment_action`, `appointment`, ggf.
`warning`. Felder `verified`/`success` gibt es **nicht**.

**Fehler (ungültiger oder abgelaufener Code):** `401`
```json
{
  "message": "Ungültiger oder abgelaufener TOTP Code",
  "tested_locations": 3
}
```

**Weitere Fehler:**

| Status | Bedingung | `message` |
|---|---|---|
| `400` | `totp_code` fehlt | „totp_code is required" (mit `example`) |
| `400` | `totp_code` ist nicht genau 6 Ziffern | „Ungültiges Code-Format" |
| `400` | keine TOTP-Station konfiguriert | „Keine TOTP-Stationen konfiguriert." |

---

## Station (station)

Endpunkt der **virtuellen Station** (Gerätetyp `kiosk`, seit 1.3.0): ein Tablet, das den
Stations-Code anzeigt und Mitglieder per Mitgliedsnummer + PIN stempeln lässt.

**Authentifizierung:** ausschließlich Geräte-Token eines Kiosks. Ein Kiosk-Token darf
**nur** diese Ressource (und `version`) aufrufen — abgesehen von den öffentlichen Endpunkten
(`ping`, `appearance`, `login`, `register`, `password_reset_request`, `auth`, `logout`, die
noch vor der Authentifizierung laufen) antwortet jede andere Ressource `403`.
Eine vom Token erzeugte Session ist ohne den Token nicht nutzbar (`401`).
Im Unterschied zu `auto_checkin` (das Gerät bürgt für die Identität) prüft hier der Server
die Identität des Mitglieds; das Gerät ist nur Tastatur und Bildschirm.

**Hardware-Terminal (`auth_device`, OI-101):** Auch das Token eines `auth_device` wird
angenommen, damit ein Terminal mit Keypad Mitglieder ohne Fingerabdruck oder Karte per
Mitgliedsnummer + PIN stempeln lassen kann. Es darf hier nur `GET status`, `POST identify`
und `POST checkin`; `GET totp` und `POST work_*` antworten
`403 "Action not available for this device type"` — geprüft vor der PIN, ein solcher Aufruf
zählt also keinen Fehlversuch. Unbekannte Actions bleiben `400`. Im Status steht
`totp_enabled` mangels Secret auf `false`, `worktime_enabled` am Terminal immer auf `false`,
ebenso in der `identify`-Antwort (dort zusätzlich `activities: []`, `running_session: null`).
Der Record trägt wie am Kiosk `checkin_source = station_pin` und den Gerätenamen. Gerätename
Pflicht, Sperren und der Schalter `station_pin_enabled` gelten gleich. Anders als ein Kiosk
behält ein `auth_device` alle übrigen Ressourcen, insbesondere `auto_checkin`. Ein Gerät
erkennt die Unterstützung an `GET status` (`200` statt `403`). Andere Gerätetypen und
Nicht-Geräte bekommen `403 "Kiosk device token required"`.

**Hinweis für Clients:** `401` bedeutet an diesem Endpunkt entweder ein ungültiges Token oder
`"Invalid member number or PIN"` — unterscheidbar nur an `message`.

Steuerung über `?action=`. Andere Methoden als GET und POST antworten `405`.

### Status
**Endpoint:** `GET /api.php?resource=station&action=status`

```json
{
  "device_name": "Tablet Proberaum",
  "totp_enabled": true,
  "pin_enabled": true,
  "pin_min_length": 4,
  "worktime_enabled": true,
  "attendance_enabled": true,
  "server_time": "2026-09-04 19:02:11",
  "server_unix": 1788800531
}
```

`attendance_enabled` (seit OI-62, Etappe 2): `false`, wenn die Anwesenheitserfassung aus ist.
Dann liefert `identify` `checkin_candidate: null`, und `POST checkin` antwortet
`403 FEATURE_DISABLED` (`"feature": "attendance"`) — geprüft vor der PIN, nach der Prüfung
von `station_pin_enabled`.

### Stations-Code
**Endpoint:** `GET /api.php?resource=station&action=totp`

Das Secret verlässt den Server nicht. Der Kiosk erhält den aktuellen Code, den Folgecode und
das Fensterende (Unix-Sekunden) sowie `now`, um die Restlaufzeit gegen die Serveruhr zu rechnen.

```json
{ "code": "287082", "next_code": "081620", "valid_until": 1788800550, "period": 30, "now": 1788800531 }
```

`404` wenn der Kiosk keinen Code anzeigt (Häkchen in der Geräteverwaltung).

### Anmeldung: identify
**Endpoint:** `POST /api.php?resource=station&action=identify`

Alle POST-Aktionen tragen `member_number` und `pin` im Body (Strings; numerische Werte werden
angenommen); der Kiosk hält beides nur im Speicher und verwirft es nach der Ruhezeit.
`403 FEATURE_DISABLED` wenn `station_pin_enabled = 0` — geprüft vor der
Anmeldung (seit OI-62, vorher `409`); gilt ebenso für `checkin` und `work_*`. `409 "Device has no name"` wenn dem Kiosk der Gerätename fehlt (er ist der Ortsnachweis).

```json
{ "member_number": "M123", "pin": "2580" }
```

**Response 200:**
```json
{
  "member": { "name": "Anna", "surname": "Muster" },
  "checkin_candidate": { "appointment_id": 42, "title": "Probe", "date": "2026-09-04", "start_time": "19:30:00", "already_checked_in": false, "record_status": null },
  "worktime_enabled": true,
  "running_session": null,
  "activities": [ { "activity_id": 3, "activity_name": "Aufbau", "color": "#1F5FBF", "is_default": 1, "verification": "start" } ]
}
```
`already_checked_in` ist nur bei einem Eintrag mit Status `present` wahr; `record_status` nennt
den vorhandenen Status (`present`, `excused`) oder `null`. `identify`, `checkin` und
`server_time` (Status-Endpunkt) rechnen mit der Datenbankuhr des Servers; `server_unix` und der
Stations-Code (TOTP) laufen dagegen auf Unix-Zeit, unabhängig von der Zeitzone der Datenbank.

**Wer als aktiv gilt (OI-27):** `members.active = 1` **und** der heutige Tag ist nach
`membership_dates` aktiv (Regel seit OI-130 siehe
[Mitgliedschaftszeiträume](#mitgliedschaftszeiträume-membership_dates)) — dieselbe Regel, nach der Statistik und Anwesenheitsbericht
rechnen (`getMemberActivityWhere()`). Ein Mitglied ohne Einträge in `membership_dates` gilt wie
bisher allein über `active` als aktiv; das ist der Normalfall. Bis 1.13.0 prüfte der Kiosk nur
`active` — ein Mitglied mit abgelaufenem oder erst künftigem Zeitraum konnte also stempeln,
obwohl es in keiner Auswertung vorkam.

**Fehler:** `400` Nummer oder PIN fehlt · `401 "Invalid member number or PIN"` — dieselbe
Meldung bei unbekannter Nummer, falscher PIN, fehlender PIN, inaktivem Mitglied (auch außerhalb
seiner Mitgliedschaftszeiträume) und mehrdeutiger Nummer · `423 "Too many attempts"` mit
`retry_after` (Sekunden): 5 Fehlversuche
je Mitgliedsnummer (auch unbekannte) innerhalb von 15 Minuten · `423 "Station temporarily
locked"`: 30 Fehlversuche je Kiosk innerhalb von 15 Minuten. `retry_after` nennt in beiden
Fällen die volle Fensterlänge (900 Sekunden), nicht die verbleibende Sperrzeit. Eine neu
gesetzte PIN hebt die Mitgliedssperre auf; eine erfolgreiche Anmeldung setzt beide Zähler
zurück. Eine Sperre auf eine unbekannte oder mehrdeutige Nummer kennt kein Mitglied, dem eine
neue PIN die Sperre abnehmen könnte — sie läuft stattdessen 15 Minuten nach dem letzten
Fehlversuch von selbst ab.

### Anwesenheit: checkin
**Endpoint:** `POST /api.php?resource=station&action=checkin`

Body wie `identify`. Terminwahl serverseitig wie `auto_checkin` (Toleranzfenster,
Gruppenregel), **keine** automatische Terminanlage. Record mit `checkin_source = station_pin`,
`source_device` und `location_name` = Gerätename des Kiosks. `404 "Kein passender Termin gefunden"`
(`reason: no_matching_appointment`). Antwort wie `auto_checkin` (`record_action` created /
updated / unchanged) plus `appointment {appointment_id, title, date, start_time}`. Ein
bestehender Record mit Status `excused` wird von einem Check-in immer auf `present` mit der
neuen Ankunftszeit gehoben (`record_action: updated`) — ein tatsächlicher Stempel schlägt eine
Entschuldigung, unabhängig vom sonst geltenden Zeitvergleich.
`403 FEATURE_DISABLED` wenn die Anwesenheitserfassung aus ist (seit OI-62, Etappe 2).

### Arbeitszeit: work_start, work_pause, work_resume, work_stop
**Endpoint:** `POST /api.php?resource=station&action=work_start` (Body zusätzlich `activity_id`, positive Ganzzahl)

Verhalten wie `work_sessions` mit `action` start/pause/resume/stop, mit drei Unterschieden:
`source = station`; `start_location_name` und `end_location_name` = Gerätename des Kiosks
(der Kiosk gilt als Ortsnachweis, auch für nachweispflichtige Tätigkeitsarten); die
Notizpflicht (`worktime_require_note`) gilt am Kiosk nicht. `created_by` ist das Kioskkonto.
`403 FEATURE_DISABLED` wenn die Zeiterfassung aus ist · `400` bei fehlender oder ungültiger `activity_id` ·
`409` bei bereits laufender Sitzung bzw. `work_stop` ohne laufende Sitzung.

---

## Ausnahmen (exceptions)

**Abschaltbar** (seit OI-62, Etappe 2): Bei `attendance_enabled = 0` — oder abgeschalteter Terminplanung, die sie voraussetzt — antwortet die Ressource `403 FEATURE_DISABLED` mit `"feature": "attendance"`.

### Ausnahmen abrufen
**Endpoint:** `GET /api.php?resource=exceptions`

**Query-Parameter:**
- `member_id`: Filter nach Mitglied
- `status`: `pending`, `approved`, `rejected`
- `year`: Filter nach Jahr des Termins (`appointments.date`)
- `type`: Filter nach `exception_type` (`absence` oder `time_correction`)

**Response:**
```json
[
  {
    "exception_id": 1,
    "member_id": 5,
    "appointment_id": 10,
    "exception_type": "absence",
    "reason": "Krankheit",
    "requested_arrival_time": null,
    "status": "pending",
    "created_by": 2,
    "approved_by": null,
    "approved_at": null,
    "created_at": "2024-03-19 10:00:00",
    "name": "Max",
    "surname": "Mustermann",
    "appointment_title": "Probe",
    "appointment_date": "2024-03-20",
    "appointment_start_time": "19:00:00",
    "appointment_type_id": 1,
    "appointment_type_name": "Probe",
    "created_by_email": "manager@example.com",
    "approved_by_email": null,
    "self_approved": 0,
    "self_decision_blocked": false,
    "recorded_arrival_time": "2024-03-20 19:20:00",
    "recorded_status": "present"
  }
]
```

Die letzten drei Felder (`self_decision_blocked`, `recorded_arrival_time`, `recorded_status`) gibt es **nur für Admin und Manager** (FI-24, Check-in-App). `self_decision_blocked` folgt der Selbstgenehmigungsregel: `true`, wenn der Antrag dem Mitglied des anfragenden Kontos gehört, solange ein zweites aktives Verwalterkonto existiert; ein Konto ohne Mitglied erhält immer `false`. Der Server verweigert nur die Genehmigung (403); Ablehnen bleibt erlaubt, die App blendet der Einfachheit halber beide Knöpfe aus. `recorded_arrival_time` und `recorded_status` (`present`/`excused`) stammen aus der Erfassung (`records`) desselben Mitglieds zum selben Termin, ohne Erfassung sind sie `null`. Mitglieder erhalten die Felder nicht; der Einzelabruf (`id`) liefert sie ebenfalls nicht.

Felder gibt es weder `exception_date` noch `type` — richtig heißen sie `appointment_date` und
`exception_type`.

**Berechtigung:** Ohne Admin- oder Managerrolle nur die eigenen Anträge — in der Liste wie im
Einzelabruf (`id`). Ein fremder Antrag wird wie ein nicht vorhandener beantwortet
(`404 "Exception not found"`), damit die Antwort seine Existenz nicht verrät — seit 1.14.1;
davor `403 "Access denied"`. Für `PUT` und `DELETE` bleibt es bei `403`: dort entscheidet die
Rolle, nicht die Existenz.

---

### Ausnahme beantragen
**Endpoint:** `POST /api.php?resource=exceptions`

**Request:**
```json
{
  "member_id": 5,
  "appointment_id": 10,
  "exception_type": "time_correction",
  "reason": "QR-Scanner nicht verfügbar",
  "requested_arrival_time": "2024-03-20 19:55:00",
  "status": "pending"
}
```

**Exception-Typen:** `absence` (Abmeldung) und `time_correction` (nachgetragene Ankunftszeit) —
mehr kennt die Spalte nicht. Ein Antrag hängt immer an einem Termin, nicht an einem freien Datum.

**`requested_arrival_time`** gehört zu `time_correction` und muss innerhalb von
`checkin_tolerance_hours` (Vorgabe 2) um die Startzeit des Termins liegen, sonst `400`. Die Zeit
ist die **Ankunft des Mitglieds**, nicht der Zeitpunkt des Antrags — wer erst später merkt, dass
das Stempeln misslungen ist, würde sich sonst selbst eine Verspätung eintragen.

Genehmigt ein Admin den Antrag, entsteht daraus ein Eintrag in `records` mit
`checkin_source = 'exception_request'`. Die Grenze gilt auch beim Bearbeiten — für das Mitglied,
das seinen Antrag nachbessert, wie für den Admin, der ihn vor der Freigabe korrigiert.

**Ein Zeitantrag braucht eine Ankunft, die schon war (ab 1.11.2).** Solange das Check-in-Fenster
des Termins nicht begonnen hat oder `requested_arrival_time` nach jetzt liegt, antwortet der
Server mit `400`. Das gilt auch ohne Wunschzeit. Maßgeblich ist die Uhr der Datenbank, mit
5 Minuten Spielraum für eine vorgehende Uhr des Telefons. Die Regel gilt beim Anlegen, beim
Bearbeiten und bei der Genehmigung. **Ablehnen** (`status: rejected`) ist immer möglich, auch wenn
der Termin inzwischen verschoben wurde und die Wunschzeit nicht mehr in sein Fenster passt. Eine
Abmeldung (`absence`) im Voraus ist nicht betroffen.

**Nur Termine der eigenen Gruppen (ab 1.11.2).** Ohne Verwalterrolle nimmt der Server nur einen
Termin an, zu dem das Mitglied auch einchecken dürfte: Die Terminart muss einer seiner Gruppen
zugeordnet sein (Termine ohne Terminart oder ohne Gruppen gelten wie beim Check-in für alle).
Ein fremder Termin ergibt `400` „Unbekannter Termin“, genau wie ein nicht vorhandener. Admin und
Manager verknüpfen jeden Termin.

**`status`** übernimmt der Server nur von Admin und Manager; jeder andere Antrag entsteht als
`pending`, unabhängig davon, was im Körper steht.

**Ein Antrag je Termin und Art.** Existiert zu Mitglied, Termin und `exception_type` bereits ein
Antrag, der nicht abgelehnt ist, antwortet der Server mit `409` und nennt im Feld `exception_id`
den vorhandenen Antrag. Das betrifft vor allem Terminarten mit Rückmeldung: dort entsteht aus
einer Absage bereits ein Antrag, der im Antragsdialog kein zweites Mal gestellt werden soll. Ein
abgelehnter Antrag blockiert nicht — nach einem Nein ist ein neuer Versuch möglich.

---

### Ausnahme genehmigen/ablehnen
**Endpoint:** `PUT /api.php?resource=exceptions&id=1`

**Berechtigung:** Admin/Manager

**Request:**
```json
{
  "status": "approved"
}
```

**`PUT` ist eine Teiländerung, keine Vollersetzung.** Geschrieben wird nur, was im Request steht;
`reason` und `requested_arrival_time` bleiben unberührt, wenn sie fehlen. Die Art des Antrags
(`exception_type`) und der Termin lassen sich nicht nachträglich wechseln — beide kommen aus dem
Bestand.

**Bis einschließlich 1.9.0 löschte genau der oben gezeigte Aufruf die Begründung** und bei einer
Zeitkorrektur die beantragte Uhrzeit, weil beide Felder bedingungslos geschrieben wurden — also
gerade das, was die Entscheidung nachvollziehbar macht (OI-69). Die Dokumentation war hier
richtig, der Server nicht.

**Seit 1.9.1** ergibt ein `DELETE` ohne `id` `400` statt `404`.

**Seit 1.13.0 (OI-87): Selbstgenehmigungssperre.** Den eigenen Antrag genehmigt niemand,
solange ein weiteres aktives Verwalterkonto existiert — maßgeblich ist das Konto, nicht ein
verknüpftes Mitglied. Ohne ein zweites aktives Verwalterkonto bleibt die Selbstgenehmigung
erlaubt, sonst hinge im Verein mit nur einem Verwalter jeder seiner Anträge fest. Ablehnen und
Löschen sind nie betroffen.
```json
{
  "message": "Den eigenen Antrag genehmigt ein anderer Verwalter"
}
```
(`403`)

---

## Mitgliedergruppen (member_groups)

### Gruppen abrufen
**Endpoint:** `GET /api.php?resource=member_groups`

**Response:**
```json
[
  {
    "group_id": 1,
    "group_name": "Trompeten",
    "description": "Trompetenregister",
    "is_default": 0,
    "created_at": "2026-09-10 11:41:55",
    "is_subgroup": 1,
    "sort_order": 20,
    "member_count": 9,
    "parent_group_ids": [1, 2]
  }
]
```

Sortiert nach `sort_order`, bei Gleichstand nach `group_name`.

**Gruppen eines Registers (noch unveröffentlicht, Spec
`2026-10-02-register-gruppe-besetzung-design.md`):** `parent_group_ids` nennt die gewöhnlichen
Gruppen, zu denen eine Untergruppe gehört — aufsteigend sortiert, leer bei gewöhnlichen Gruppen
und bei einem Register ohne Gruppe. Gespeichert in der Tabelle `subgroup_parents`. Es gibt genau
zwei Ebenen und **keine Vererbung**: Erwartet wird weiterhin nur über die Gruppen der Terminart.
Die Zuordnung bestimmt, welche Termine in der Registerstatistik zählen (siehe `statistics`) und
welche Register eine Liste gliedern (siehe `attendance_list`, `appointment_responses`); sie
steuert die Mitgliedschaftsregel bei `members` (siehe „Mitglied erstellen“). Ein Register ohne
Gruppe ist weiterhin eine Untergruppe, rechnet aber keine Statistik.

**Seit 1.8.0:** `is_subgroup` (0/1) markiert eine Gruppe als Untergruppe (z. B. Register), die
Anwesenheitslisten und Namenslisten der Terminrückmeldung gliedert — siehe `attendance_list` und
`appointment_responses`. `sort_order` (Ganzzahl, Vorgabe 0) gilt für **alle** Gruppen, nicht nur
Untergruppen, und bestimmt die Reihenfolge der Abschnitte; bei Gleichstand entscheidet
`group_name`.

Eine Untergruppe darf ganz normal einer Terminart zugeordnet werden (`group_ids` bei
`appointment_types`) — Anwendungsfall ist die Registerprobe: Die Terminart „Registerprobe
Klarinette" bekommt nur das Register Klarinette zugewiesen, erwartet werden dann genau dessen
Mitglieder, und Statistik/Berichte rechnen entsprechend nur für dieses Register.

`is_subgroup=1` und `is_default=1` schließen sich aus (400 bei Verstoß, auch wenn nur eines der
beiden Felder im Request-Körper steht und das andere bereits gespeichert ist) — eine Untergruppe
als Standardgruppe würde jedes neue Mitglied ungefragt einem Register zuordnen.

**Einzelne Gruppe mit Mitgliedern:**
```
GET /api.php?resource=member_groups&id=1
```
Antwort ist die Gruppenzeile mit zusätzlichem Feld `members`: Admin/Manager erhalten je
Mitglied `member_id`, `name`, `surname`, `member_number`, `active`, `created_at`; andere
Rollen nur `member_id`, `name`, `surname`. Weder `pin_hash` noch `pin_updated_at` werden hier
je ausgeliefert. Auch die Einzelantwort trägt `parent_group_ids`.

---

### Gruppe erstellen
**Endpoint:** `POST /api.php?resource=member_groups`

**Berechtigung:** Admin

**Request:**
```json
{
  "group_name": "Posaunen",
  "description": "Posaunenregister",
  "is_default": false,
  "is_subgroup": true,
  "sort_order": 60,
  "parent_group_ids": [1]
}
```

`is_subgroup` und `sort_order` sind optional, Vorgabe `false`/`0`. `parent_group_ids` ist
optional (noch unveröffentlicht); fehlt es, entsteht ein Register ohne Gruppe.

**Response (`201`):**
```json
{
  "message": "Group created",
  "id": 12,
  "added_groups": [ { "member_id": 42, "group_id": 1 } ],
  "group_warnings": []
}
```

`id` ist eine Zahl (bis 1.19.0 eine Zeichenkette). `added_groups` und `group_warnings` folgen der
Mitgliedschaftsregel, angewandt auf die Mitglieder des Registers — bei einer neuen Gruppe sind
beide in der Regel leer (siehe „Gruppe aktualisieren“).

**`400` bei `parent_group_ids`:**

| Meldung | Fall |
|---|---|
| `parent_group_ids muss eine Liste sein` | kein Array |
| `parent_group_ids darf nur Gruppen-IDs enthalten` | ein Eintrag ist keine ganze Zahl (Zahl oder Ziffernfolge) |
| `Nur eine Untergruppe kann Gruppen haben` | nicht leere Liste bei `is_subgroup` falsch |
| `Eine Untergruppe kann nicht zu sich selbst gehören` | eigene ID in der Liste (nur `PUT`) |
| `Jede Gruppe muss existieren und eine gewöhnliche Gruppe sein` | unbekannte ID oder eine Untergruppe in der Liste |

Gruppe, Zuordnungen und Mitgliedschaftsregel werden in einer Transaktion geschrieben — ganz oder
gar nicht. Ein Datenbankkonflikt (Deadlock, Lock-Timeout) antwortet mit `503`, der Aufruf kann
wiederholt werden.

---

### Gruppe aktualisieren
**Endpoint:** `PUT /api.php?resource=member_groups&id=1`

**Berechtigung:** Admin

**Request:** wie beim Erstellen. `group_name`, `description` und `is_default` sind ein
Voll-Update: Fehlen sie im Körper, werden sie auf ihren Leerwert zurückgesetzt (`description`
auf `null`, `is_default` auf `false`) statt unverändert zu bleiben.

**Seit 1.8.0 abweichend:** `is_subgroup` und `sort_order` bleiben unverändert, wenn sie im
Körper fehlen — ein `PUT`, das nur `group_name` ändert, löscht damit nicht still die gepflegte
Reihenfolge (gleiches Muster wie bei Terminarten, OI-54).

**Gruppen eines Registers (noch unveröffentlicht):**

- `parent_group_ids` fehlt: Die Zuordnungen bleiben unverändert.
- `parent_group_ids` gesetzt: Die Zuordnungen werden ersetzt (`[]` = ohne Gruppe). Danach gilt
  die Mitgliedschaftsregel für jedes Mitglied des Registers, das in keiner der neuen Gruppen
  steht: bei genau einer Gruppe ergänzt (`added_groups`), bei mehreren nur gemeldet
  (`group_warnings`). Niemand wird aus einer Gruppe entfernt.
- Wird aus einer Untergruppe eine gewöhnliche Gruppe (`is_subgroup` falsch), verliert sie ihre
  Zuordnungen.
- Eine gewöhnliche Gruppe, der Register zugeordnet sind, kann keine Untergruppe werden:
  `400 "Eine Gruppe mit Untergruppen kann nicht selbst Untergruppe werden"`.
- Übrige `400`-Fälle wie bei „Gruppe erstellen“.

Trifft `id` keine Gruppe, antwortet der Endpunkt mit `404 "Group not found"` (bis 1.19.0
`200 "Group updated"`, ohne etwas zu ändern).

**Response:**
```json
{
  "message": "Group updated",
  "added_groups": [],
  "group_warnings": [ { "member_id": 42, "subgroup_id": 12 } ]
}
```

---

### Gruppe löschen
**Endpoint:** `DELETE /api.php?resource=member_groups&id=1`

**Berechtigung:** Admin

**Seit 1.9.1:** Fehlt `id`, antwortet der Endpunkt mit `400 {"message": "id ist erforderlich"}`;
trifft `id` keinen Datensatz, mit `404`. Zuvor meldete beides `200 "Group deleted"` (OI-56).

Das Löschen entfernt die Zuordnungen in `subgroup_parents` mit (Fremdschlüssel `ON DELETE
CASCADE`): Wird ein Register gelöscht, verschwinden seine Gruppen; wird eine Gruppe gelöscht,
verschwindet nur sie aus der Liste ihrer Register — ein Register mit zwei Gruppen behält die
andere, eines mit nur dieser steht danach ohne Gruppe.

---

## Terminarten (appointment_types)

**Abschaltbar** (seit OI-62, Etappe 2): Bei `appointments_enabled = 0` antwortet die Ressource `403 FEATURE_DISABLED` mit `"feature": "appointments"`.

### Terminarten abrufen
**Endpoint:** `GET /api.php?resource=appointment_types`

**Response:**
```json
[
  {
    "type_id": 1,
    "type_name": "Probe",
    "description": "Wöchentliche Probe",
    "color": "#667eea",
    "is_default": 1,
    "created_at": "2026-09-10 11:41:55",
    "responses_enabled": 0,
    "responses_names_visible": 0,
    "responses_require_excuse": 0,
    "response_deadline_hours": null,
    "groups": [
      {
        "group_id": 1,
        "group_name": "Trompeten",
        "description": "Trompetenregister",
        "is_default": 0,
        "created_at": "2026-09-10 11:41:55",
        "is_subgroup": 1,
        "sort_order": 20
      }
    ]
  }
]
```

`groups` enthält je Eintrag die **vollständige** Gruppenzeile (wie `resource=member_groups`,
aber ohne `member_count`), nicht nur `group_id`/`group_name`.

---

### Terminart erstellen
**Endpoint:** `POST /api.php?resource=appointment_types`

**Berechtigung:** Admin/Manager

**Request:**
```json
{
  "type_name": "Konzert",
  "description": "Öffentliches Konzert",
  "color": "#f39c12",
  "is_default": false,
  "group_ids": [1, 2]
}
```

**Rückmeldung (seit 1.7.0):** Optional `responses_enabled`, `responses_names_visible`,
`responses_require_excuse` (je `true`/`false`) und `response_deadline_hours` (0–720 oder `null` für
die globale Frist). Eine Frist außerhalb 0–720 ergibt `400`. Ein `PUT` auf eine
unbekannte `id` ergibt `404 {"message": "Type not found"}`.

**`PUT` ist eine Teiländerung, keine Vollersetzung.** Geschrieben wird nur, was im Request steht;
`type_name`, `description`, `color` und `is_default` bleiben unberührt, wenn sie fehlen. Auch ein
fehlendes `group_ids` lässt die Gruppenzuordnung stehen — ein leeres Array löscht sie. Bis
einschließlich 1.7.0 schrieb der Server alle Grundfelder bedingungslos und löste die Gruppen bei
jedem `PUT` ohne `group_ids` (OI-54).

**`group_ids` wird vorab geprüft (`POST` und `PUT`).** Jeder Eintrag muss eine positive Ganzzahl sein
und eine vorhandene Gruppe benennen; Dubletten werden zusammengefasst. Sonst antwortet der Server
`400 {"message": "Unbekannte Gruppe: 999"}` bzw. `400 {"message": "group_ids darf nur gültige
Gruppen-IDs enthalten"}` und ändert nichts. Terminart, Standardmarkierung und Gruppenzuordnung werden
in einer Transaktion geschrieben; ein Fehler dabei ergibt `500` ohne Rest. Bis einschließlich 1.23.1
beantwortete der Server eine unbekannte Gruppe mit `200` und PHP-Fehlertext und ließ die Terminart
ohne Zuordnung stehen.

---

## Terminrückmeldungen (appointment_responses)

**Abschaltbar** (seit OI-62, Etappe 2): Bei `appointments_enabled = 0` antwortet die Ressource `403 FEATURE_DISABLED` mit `"feature": "appointments"`.

Seit 1.7.0. Mitglieder melden sich zu kommenden Terminen zu, ab oder unsicher. Nur bei
Terminarten mit `responses_enabled`. Erwartet ist, wer über Terminart → Gruppe erreicht wird und
am Termindatum aktiv ist. Geräte haben keinen Zugriff (`403`).

### Kommende Termine
**Endpoint:** `GET /api.php?resource=appointment_responses&upcoming=1`

**Berechtigung:** jede angemeldete Rolle außer Gerät. Liefert die Termine, zu denen das Mitglied
des Kontos erwartet ist — auch für Admin und Manager in der Sicht eines Mitglieds. Ohne
verknüpftes Mitglied: leere Liste. Höchstens 50 Termine. Für Admin und Manager trägt jeder
Termin mit Rückmeldung zusätzlich `members` (siehe „Ein Termin“, nur die Felder `member_id`,
`name`, `surname`, `group_name`, `status`, `groups`, `subgroups`) — auch ohne „Namen sichtbar“
(noch unveröffentlicht). Die Check-in-App zeigt Verwaltern damit dieselbe gegliederte Liste wie
das Dashboard, mit einer Kopfzeile und den Zahlen je Abschnitt. Mitglieder bekommen `members`
wie bei „Ein Termin“ nur bei `names_visible`.

**Response:**
```json
{ "appointments": [ { "appointment": {…}, "settings": {…}, "started": false,
                      "expected": true, "own": null, "summary": {…} } ] }
```

**Seit 1.10.0:**

- **Termine von heute bleiben bis Tagesende enthalten**, auch wenn sie schon begonnen haben —
  dann mit `"started": true`. Bis 1.9.3 verschwand ein Termin mit seinem Beginn. Eine eigene
  Rückmeldung nimmt der Server nach Beginn weiterhin nicht an.
- Das Objekt `appointment` trägt zusätzlich `end_time`, `location`, `description` und
  `responses_enabled` (hier immer `true`).
- **Schalter `with_info=1`:** hängt die Termine der eigenen Gruppen **ohne** Rückmeldung an, die
  von heute bis acht Wochen voraus liegen. Diese Einträge sind schlank — `appointment` mit
  `responses_enabled: false`, ohne `settings`, `own`, `summary` und `members`. Seit 1.12.0 tragen
  sie zusätzlich `started` (wie oben) und `own_absence`: den jüngsten eigenen
  Entschuldigungsantrag zum Termin als `{"exception_id", "status"}` oder `null`. Die Check-in-App
  bietet damit bis Terminbeginn „Entschuldigen“ an und zeigt den Stand. Eingereicht wird über
  `POST exceptions` mit `exception_type: absence`, zurückgezogen über `DELETE exceptions`. Mit ausgeschalteter Anwesenheit ist `own_absence` immer `null` (seit OI-62, Etappe 2). Die Antwort ist
  dann chronologisch nach Datum und Beginn sortiert. Ohne den Schalter bleibt sie wie bisher,
  damit ein vor dem Update geöffneter Tab der Check-in-App keine Einträge bekommt, die sein Code
  nicht kennt.

```json
{ "appointment": { "appointment_id": 51, "title": "Gesamtprobe", "date": "2026-09-22",
                   "start_time": "19:30:00", "end_time": "22:00:00", "location": "Probelokal",
                   "description": null, "type_id": 1, "type_name": "Gesamtprobe",
                   "color": "#667eea", "responses_enabled": false },
  "started": false,
  "own_absence": { "exception_id": 2123, "status": "pending" } }
```

### Ein Termin
**Endpoint:** `GET /api.php?resource=appointment_responses&appointment_id=42`

**Response:**
```json
{
  "appointment": { "appointment_id": 42, "title": "Herbstkonzert", "date": "2026-09-26",
                   "start_time": "19:00:00", "type_id": 3, "type_name": "Auftritt", "color": "#F5A623" },
  "settings": { "names_visible": false, "require_excuse": true, "deadline_hours": 168,
                "deadline": "2026-09-19 19:00:00" },
  "started": false,
  "expected": true,
  "own": { "status": "no", "comment": "Urlaub", "status_changed_at": "2026-09-15 08:12:00",
           "is_late": false, "excuse_state": "pending", "excuse_created": true },
  "summary": { "yes": 21, "no": 4, "maybe": 3, "open": 9, "open_without_access": 5 },
  "members": [ … ],
  "comparison": { … }
}
```

- `share` — **noch unveröffentlicht (FI-28), nur Admin/Manager, nur vor Beginn** (deshalb nicht
  im Beispiel oben, das einen begonnenen Termin zeigt), in der Einzelantwort und je Element von
  `?upcoming=1`: `{ "text": "…", "url": "…" }`, ein fertiger Text für den Gruppenchat samt Link. Er enthält Titel,
  Wochentag, Datum, Beginn und Ort, die Zahlen aus `summary` (ohne `open_without_access`), bei
  Registern einen Block „Besetzung:“ mit „Zusagen von Erwarteten“ je Register (dieselbe Rechnung
  wie die Druckansicht, ohne die Zeile ohne Register) und am Ende „Bitte zurückmelden:“ mit `url`.
  `url` ist der Rückmelde-Link der Check-in-App (`<Basis>/checkin/#rueckmeldung=<appointment_id>`,
  ohne Token, verlangt Anmeldung). **Nie ein Name eines Mitglieds.** Fehlt nach Beginn, bei
  ausgeschalteter Rückmeldung, an Infokarten und für Mitglieder ohne Verwalterrolle.

- `members` — **Admin/Manager:** alle erwarteten Mitglieder nach Gruppen mit `status` (`null` =
  keine Antwort), `comment`, `status_changed_at`, `is_late`, `excuse_state`, `excuse_created` und
  nach Beginn `present`, **seit OI-109** außerdem `has_access`. **Mitglied:** nur bei
  `names_visible`, dann ausschließlich `member_id`,
  Name, Gruppe und Status. Ohne `names_visible` und ohne Admin/Manager-Rechte fehlt `members`
  ganz — keine Namen, keine Zugehörigkeiten. **Liste `?upcoming=1` für Admin/Manager:** `members`
  steht auch ohne `names_visible`, jedoch nur mit `member_id`, `name`, `surname`, `group_name`,
  `status`, `groups` und `subgroups` — ohne Bemerkung, Antragsstand und Zugangshinweis.
  **Kein Feld `staffing`:** Der erste Entwurf der Besetzung je Register (unveröffentlicht) lieferte
  es; es ist wieder entfallen. Dashboard, App und Druck bilden die Zahlen je Abschnitt aus
  `members` und `subgroups`.

  Jedes Element trägt außerdem `group_name` (die Gruppe der Terminart, über die das Mitglied
  erwartet wird) sowie **seit 1.8.0** `groups` und `subgroups` — dieselbe Struktur wie bei
  `attendance_list`: `groups` sind die Gruppen des Mitglieds, die zur Terminart gehören und
  **seit 1.9.0** nicht als Untergruppe markiert sind, `subgroups` die als Untergruppe
  markierten Gruppen des Mitglieds — **noch unveröffentlicht** nur noch die, die zum Termin
  passen: das Register ist selbst der Terminart zugeordnet, oder mindestens eine seiner Gruppen
  (`parent_group_ids`) ist es. Ein Vorstandsmitglied, das Trompete spielt, trägt auf der Liste
  einer Vorstandssitzung kein Register; ohne passendes Register bietet die Oberfläche die Stufe
  „<Oberbegriff>“ gar nicht an. Bis dahin standen hier alle Untergruppen des Mitglieds,
  unabhängig vom Termin. Beide Listen sind überschneidungsfrei
  und unterliegen denselben Sichtbarkeitsregeln wie die Namen selbst — ohne Namen keine
  Zugehörigkeiten.
- `has_access` (in `members`) und `summary.open_without_access` — **nur Admin/Manager** (OI-109).
  `has_access` ist wahr, wenn ein aktiver Benutzer (`is_active = 1`, `account_status = 'active'`,
  kein Gerät) mit dem Mitglied verknüpft ist. Eingeladene, noch nicht aktivierte Konten zählen
  nicht: Sie tragen das Mitglied erst nach der Aktivierung. `open_without_access` zählt die
  erwarteten Mitglieder ohne Rückmeldung und ohne Zugang, eine Teilmenge von `open`. Beide Felder
  fehlen in der Mitgliedssicht und bei `upcoming=1`. Die Druckansicht (`format=html`) nennt dieselbe
  Zahl und kennzeichnet die Zeilen mit „keine Antwort (kein Zugang)“.
- `comparison` — nur Admin/Manager, nur nach Beginn: Anzahl je `yes_present`, `yes_absent`,
  `no_present`, `no_absent`, `maybe_present`, `maybe_absent`, `none_present`, `none_absent`.
  Bei abgeschalteter Anwesenheitserfassung entfällt `comparison`, und `present` ist bei jedem
  Mitglied `null` (seit OI-62, Etappe 2).
- `is_late` — die letzte **Statusänderung** liegt nach der Frist (Frist = Beginn minus
  `deadline_hours`). Eine geänderte Bemerkung verschiebt den Zeitpunkt nicht. Wird für jeden Status
  geliefert; die Oberflächen (Dashboard, Druckansicht, PWA) kennzeichnen „kurzfristig" nur bei einer
  Absage (`status = 'no'`).
- `excuse_created` (bei `own` und in `members`) — wahr, wenn der verknüpfte Antrag von der
  Rückmeldung selbst angelegt wurde (`appointment_responses.exception_created`) **und** die
  Verknüpfung noch besteht (`excuse_state` nicht `null`). Entscheidet, ob eine Rücknahme den Antrag
  mitlöscht oder ein nur verknüpfter Antrag bestehen bleibt.
- `&format=html` (Admin/Manager): Druckansicht der Besetzung je Gruppe. Gehört mindestens
  ein erwartetes Mitglied einem zum Termin passenden Register an (dieselbe Regel wie `subgroups`
  oben), steht am Kopf des Blatts ein Abschnitt „Besetzung“ mit den Spalten <Oberbegriff>,
  Zusagen („3 von 6“ — 6 ist die Zahl der zu diesem Termin erwarteten Registermitglieder, keine
  gepflegte Mindestbesetzung), Unsicher, Absagen, Offen und „Mehrfach eingeteilt“ (leer bei 0),
  am Ende „Ohne <Oberbegriff>“; die Gliederung darunter bleibt nach Terminart-Gruppe. Die Zahlen
  bildet der Server aus derselben Mitgliederliste wie `members`.

### Antworten
**Endpoint:** `PUT /api.php?resource=appointment_responses&appointment_id=42`

**Request:**
```json
{ "status": "no", "comment": "Urlaub" }
```

`status`: `yes`, `no` oder `maybe`. `comment`: optional, höchstens 255 Zeichen; fehlt er, ist die
Bemerkung danach leer. Antwort wie „Ein Termin", `own` ist die gespeicherte Antwort.

Admin und Manager tragen mit `&member_id=7` für ein Mitglied ein, auch nach Beginn.

**Entschuldigungspflicht** (`require_excuse`): Ein echter Wechsel auf `no` (der vorherige Status war
nicht schon `no`) braucht `comment` und legt einen Abwesenheitsantrag (`exceptions`, `pending`) an.
Hat das Mitglied schon einen eigenen offenen oder genehmigten Antrag zum Termin — etwa direkt über
`exceptions` gestellt —, wird dieser nur **verknüpft**, statt einen zweiten anzulegen.

Solange die Anwesenheitserfassung aus ist, ruht die Pflicht (seit OI-62, Etappe 2):
`settings.require_excuse` ist `false`, eine Absage braucht keine Begründung und legt keinen
Antrag an. Bereits angelegte Anträge bleiben unverändert.

Ob der verknüpfte Antrag der Rückmeldung „gehört", entscheidet, was mit ihm geschieht:

- **Von der Rückmeldung selbst angelegt:** Eine spätere Bemerkungsänderung bei weiterhin `no` zieht
  `reason` mit (solange der Antrag noch `pending` ist); eine Zusage oder Rücknahme löscht ihn, wenn
  er noch `pending` ist. Ein genehmigter oder abgelehnter Antrag bleibt in jedem Fall bestehen.
- **Nur verknüpft** (eigenständig über `exceptions` gestellt): Er bleibt immer unverändert — weder
  eine geänderte Bemerkung noch eine Zusage wirkt sich auf ihn aus. Er gehört dem Mitglied, nicht
  der Rückmeldung (Entscheidung 3b, Spec `2026-09-14-terminrueckmeldung-design.md` Abschnitt 5.4).

Ein neuer Antrag entsteht **nur bei einem echten Statuswechsel auf `no`**, nie bei einer reinen
Bemerkungsänderung während der Status schon `no` ist (Entscheidung 4b) — das greift insbesondere,
wenn ein Verwalter einen zuvor erzeugten Antrag direkt über `exceptions` löscht: Die Rückmeldung
bleibt danach bei `no` stehen, `excuse_state` wird `null`, aber erst ein echter Wechsel (z. B. über
`yes` und zurück auf `no`) legt wieder einen Antrag an.

**Ein abgelehnter Antrag blockiert keinen neuen** (A1): Ist der verknüpfte Antrag `rejected`, zählt
er bei einem echten Statuswechsel auf `no` wie kein Antrag — es entsteht ein neuer, oder ein
eigener, nicht abgelehnter Antrag wird verknüpft. Wechselt das Mitglied danach von `no` weg
(`yes`, `maybe` oder Rücknahme), löst sich nur die Verknüpfung (`excuse_state` wird `null`); der
abgelehnte Antrag selbst bleibt unverändert bestehen. Bei einer reinen Bemerkungsänderung
(`no` → `no`) bleibt ein abgelehnter Antrag hingegen verknüpft — das ist kein echter Statuswechsel.

Schreibzugriffe auf denselben Termin sind serialisiert (Zeilensperre auf den Termin) — zwei
gleichzeitige Erstantworten laufen damit nacheinander statt in einen Deadlock.

### Zurücknehmen
**Endpoint:** `DELETE /api.php?resource=appointment_responses&appointment_id=42[&member_id=7]`

Löscht die Antwort und einen offenen, **von der Rückmeldung selbst angelegten** Antrag. Ein nur
verknüpfter Antrag bleibt bestehen (Entscheidung 3b). Rechte wie beim PUT. Anders als bei `GET` und
`PUT` prüft das `DELETE` nicht, ob die Terminart überhaupt `responses_enabled` hat — eine
vorhandene Antwort lässt sich immer zurücknehmen, auch wenn die Terminart die Rückmeldung
zwischenzeitlich abgeschaltet hat.

### Fehler

| Code | Anlass |
|---|---|
| `400` | `appointment_id` fehlt oder ungültig, ungültiger `status`, Bemerkung zu lang |
| `403` | Mitglied nicht erwartet; `member_id` ohne Admin/Manager; Konto ohne Mitglied; Gerät |
| `404` | Termin oder Mitglied unbekannt; beim DELETE keine Antwort vorhanden |
| `409` | Terminart ohne Rückmeldung (nur `GET` und `PUT`, siehe oben); Termin hat begonnen (Mitglied für sich selbst) |
| `422` | Absage ohne Begründung bei Entschuldigungspflicht |

---

## Tätigkeitsarten (activity_types)

Stammdaten der Arbeitszeiterfassung. Ist die Zeiterfassung abgeschaltet
(`worktime_enabled = 0`), antwortet die Ressource mit **403** und
`"code": "FEATURE_DISABLED"` (seit OI-62, vorher 404).

### Tätigkeitsarten abrufen
**Endpoint:** `GET /api.php?resource=activity_types`

**Filterung nach Mitgliedergruppen.** Eine Tätigkeitsart ist nur für Mitglieder
der zugeordneten Gruppen erfassbar (`activity_type_groups`, seit 1.2.1):

| Aufrufer | Parameter | Ergebnis |
|---|---|---|
| Rolle `user` | egal | nur Arten aus den Gruppen des **eigenen** Mitglieds |
| Admin / Manager | ohne `member_id` | alle Arten — sie erfassen Nachträge zugunsten anderer |
| Admin / Manager | `member_id=<id>` | nur Arten aus den Gruppen dieses Mitglieds |

Ein Mitglied ohne passende Gruppe erhält ein **leeres Array mit Status 200**,
nicht 404. Die beiden Fälle sind so unterscheidbar: leere Auswahl gegen
abgeschaltetes Feature.

Nicht-Admins sehen zusätzlich nur Arten mit `is_active = 1` — der **Manager
eingeschlossen**, für den die Gruppengrenze oben nicht gilt. Ausmustern ist
Systemkonfiguration und damit Adminsache.

**Query-Parameter:**
- `id`: Einzelne Tätigkeitsart. **Beide Grenzen gelten hier genauso wie für die Liste:** die
  Gruppenzuordnung nach der Tabelle oben und das Ausblenden ausgemusterter Arten für
  Nicht-Admins. Jede Art, die der Aufrufer in der Liste nicht zu sehen bekäme, wird wie eine
  nicht vorhandene beantwortet (`404 "Activity type not found"`), damit die Antwort ihre
  Existenz nicht verrät — ebenso für ein Konto ohne verknüpftes Mitglied oder ohne Gruppe.
  Eine Tätigkeitsart **ohne** Gruppenzuordnung ist damit, wie in der Liste, für die Rolle
  `user` unsichtbar. `member_id` wirkt im Einzelabruf wie in der Liste
- `member_id`: siehe Tabelle oben

**Response:**
```json
[
  {
    "activity_id": 1,
    "activity_name": "Vereinsheim-Pflege",
    "description": "Pflege und Instandhaltung",
    "color": "#1F5FBF",
    "is_default": 0,
    "is_active": 1,
    "verification": "start_end",
    "created_at": "2026-09-10 11:41:56",
    "groups": [
      {
        "group_id": 1,
        "group_name": "Aktive",
        "description": "Aktive Mitglieder",
        "is_default": 0,
        "created_at": "2026-09-10 11:41:54",
        "is_subgroup": 0,
        "sort_order": 0
      }
    ],
    "appointment_type_ids": [2, 5]
  }
]
```

`verification` steuert den Ortsnachweis: `none` (kein Code), `start` (Code beim
Start) oder `start_end` (Code beim Start und beim Beenden).

**Eingrenzung der Terminauswahl** (`activity_type_appointment_types`, seit 1.2.3).
`appointment_type_ids` nennt die Terminarten, zu denen diese Tätigkeit passt; die Oberfläche
bietet beim Erfassen dann nur solche Termine an. „Bühnenaufbau" zeigt so nur Konzerte, nicht
jede Probe des Jahres.

**Ein leeres Array bedeutet keine Einschränkung** — die Tätigkeitsart bietet alle Termine an.
Das ist die **andere** Semantik als bei `groups`, wo eine fehlende Zuordnung „niemand" heißt.
Der Unterschied liegt im Schaden der jeweils falschen Vorbelegung: Bei Gruppen wäre
„leer = alle" eine stille Rechteausweitung, bei Terminarten wäre „leer = keine" eine
Selbstblockade nach dem Update. Die Migration legt deshalb keine Zuordnungen an.

Die Eingrenzung ist eine Erfassungshilfe, keine Rechteprüfung: Der Server nimmt einen
Terminbezug auch dann an, wenn er nicht zu den verknüpften Terminarten passt. Ein bereits
zugeordneter Termin bleibt in der Oberfläche deshalb wählbar, auch wenn er durch den Filter
fällt — sonst löste ein Speichern die Zuordnung stillschweigend.

---

### Tätigkeitsart erstellen
**Endpoint:** `POST /api.php?resource=activity_types`

**Berechtigung:** Admin

**Request:**
```json
{
  "activity_name": "Bühnenaufbau",
  "description": "Auf- und Abbau",
  "color": "#8E44AD",
  "is_default": false,
  "is_active": true,
  "verification": "none",
  "group_ids": [1, 2],
  "appointment_type_ids": [2, 5]
}
```

`group_ids` ist **erforderlich** und darf nicht leer sein — ohne Gruppe wäre die
Tätigkeitsart für niemanden erfassbar. `appointment_type_ids` ist **optional**; fehlt es,
bleibt die Art unverknüpft und bietet alle Termine an.

Beim `PUT` gilt für beide Felder: Ein fehlendes Feld lässt die Zuordnung unangetastet. Ein
leeres `group_ids` wird mit `400` abgewiesen, ein leeres `appointment_type_ids` dagegen
angenommen — es löst die Eingrenzung. Eine unbekannte `type_id` ergibt `400`.

---

### Tätigkeitsart aktualisieren
**Endpoint:** `PUT /api.php?resource=activity_types&id=<id>`

**Berechtigung:** Admin

**`PUT` ist eine Teiländerung, keine Vollersetzung.** Geschrieben wird nur, was im Request steht —
`activity_name`, `description`, `color`, `verification`, `is_default` und `is_active` bleiben
unberührt, wenn sie fehlen. `activity_name` ist damit beim `PUT` nicht mehr Pflicht; mitgeschickt
darf es aber nicht leer sein (`400`). Bis einschließlich 1.7.0 schrieb der Server alle Grundfelder
bedingungslos — ein `PUT` ohne `is_active` aktivierte eine ausgemusterte Art still wieder (OI-54).

Ein **fehlendes** `group_ids` lässt die Zuordnung unangetastet, ein **leeres
Array** löscht sie.

---

### Tätigkeitsart löschen
**Endpoint:** `DELETE /api.php?resource=activity_types&id=<id>`

**Berechtigung:** Admin

Hängen Sitzungen an der Art, antwortet der Server mit **409** — Löschen würde
bestätigten Nachweisstunden ihre Zuordnung nehmen. Stattdessen `is_active = 0`
setzen.

**Seit 1.9.1:** Fehlt `id`, antwortet der Endpunkt mit `400 {"message": "id ist erforderlich"}`;
trifft `id` keinen Datensatz, mit `404`. Zuvor meldete beides `200` (OI-56).

---

## Arbeitszeiten (work_sessions)

Erfassung geleisteter Arbeitszeit. Wie `activity_types` mit **403 `FEATURE_DISABLED`**, wenn die
Zeiterfassung abgeschaltet ist. Geräte (Rolle `device`) haben keinen Zugriff.

Je Mitglied kann höchstens **eine** Sitzung offen sein; ein zweiter Start
antwortet mit **409**. Eine vergessene Sitzung wird beim nächsten Zugriff
automatisch geschlossen, sobald `worktime_max_session_hours` überschritten ist —
gekappt auf Start plus Obergrenze, Status `submitted`.

### Sitzungen abrufen
**Endpoint:** `GET /api.php?resource=work_sessions`

**Parameter:** `id`, `running=1` (nur die laufende Sitzung, sonst `null`),
`year`, `month` (nur zusammen mit `year`), `from_date`, `to_date`, `member_id`,
`activity_id`, `appointment_id`, `status`, `open=1` (nur Sitzungen ohne `end_time`)

**Berechtigung:** Ohne Admin- oder Managerrolle nur die eigenen Sitzungen. Eine fremde Sitzung
wird im Einzelabruf (`id`) wie eine nicht vorhandene beantwortet
(`404 "Session not found"`), damit die Antwort ihre Existenz nicht verrät — seit 1.14.1;
davor `403 "Access denied"`.

**Response (Liste/Einzelsatz):**
```json
[
  {
    "session_id": 1,
    "member_id": 5,
    "activity_id": 2,
    "appointment_id": null,
    "start_time": "2026-09-10 18:00:00",
    "end_time": "2026-09-10 20:30:00",
    "break_minutes": 15,
    "break_started_at": null,
    "note": null,
    "start_location_name": "Probelokal",
    "end_location_name": "Probelokal",
    "status": "confirmed",
    "source": "timer",
    "created_by": 5,
    "approved_by": null,
    "approved_at": null,
    "created_at": "2026-09-10 18:00:01",
    "updated_at": "2026-09-10 20:30:05",
    "active_member": null,
    "activity_name": "Bühnenaufbau",
    "color": "#667eea",
    "verification": "none",
    "name": "Max",
    "surname": "Mustermann",
    "member_number": "M005",
    "appointment_title": null,
    "appointment_date": null,
    "duration_minutes": 135,
    "is_running": false,
    "is_paused": false
  }
]
```

---

### Sitzung steuern
**Endpoint:** `POST /api.php?resource=work_sessions`

**Request** (`action` bestimmt den Vorgang):
```json
{
  "action": "start",
  "activity_id": 1,
  "appointment_id": 196,
  "totp_code": "123456"
}
```

`action` kennt `start`, `pause`, `resume` und `stop`. Beim Stoppen sind `note`
und `force` möglich; `force` beendet ohne Ortsnachweis und setzt den Eintrag auf
`submitted`, also freigabepflichtig.

**Response (`start`/`stop`, sinngemäß auch `pause`/`resume`):**
```json
{
  "message": "Session started",
  "session": { "session_id": 1, "member_id": 5, "…": "…" }
}
```
`message` lautet u. a. „Session started", „Paused", „Already paused", „Resumed", „Not paused"
oder „Stopped"; `session` trägt dieselben Felder wie die Liste oben (inkl. `duration_minutes`,
`is_running`, `is_paused`).

**Terminbezug:** `appointment_id` ordnet die Stunden einem Termin zu — für die Auswertung,
was eine Veranstaltung an Arbeit gekostet hat.

**Es entsteht dabei kein Anwesenheitseintrag.** Bis 1.2.2 legte ein Start mit einem Termin
am selben Tag einen `records`-Eintrag mit `checkin_source = 'timer'` an. Das ist seit 1.2.3
entfallen: Die Anwesenheitsauswertung liest `records` ohne Rücksicht auf `checkin_source`,
ein so erzeugter Eintrag zählte also voll in Anwesenheitsquote und Pünktlichkeit. Wer
morgens die Bühne für das Abendkonzert aufbaute, galt als anwesend und als Stunden zu früh.

Damit gilt für alle Erfassungswege dasselbe: Kein Weg der Zeiterfassung erzeugt Anwesenheit.
Wer beides festhalten will, nutzt zusätzlich den regulären Check-in.

---

### Nachtrag, Korrektur, Löschung
**Endpoints:** `POST` (ohne `action`), `PUT ...&id=<id>`, `DELETE ...&id=<id>`

Ein Nachtrag durch das Mitglied selbst landet in `submitted` und braucht eine
Freigabe; ein Nachtrag durch Admin oder Manager gilt sofort. Löschen darf nur
der Admin. Jede Änderung wird in `work_session_log` protokolliert.

**Eine Zeitkorrektur nimmt den Ortsnachweis mit.** Ändert ein `PUT` die `start_time`, wird
`start_location_name` auf `NULL` gesetzt; ändert es die `end_time`, entsprechend
`end_location_name`. Der Nachweisgrad fällt damit von `hours` auf `start` oder `none`.
Das gilt für **alle Rollen**: Ein Ortsnachweis gilt für den gestempelten Zeitpunkt, nicht für
den behaupteten — wird der Zeitpunkt verschoben, verliert das Etikett seine Grundlage.
Unveränderte Zeiten lassen beide Nachweise stehen, auch wenn sie in einer anderen Schreibweise
mitkommen (`08:00` gegen `08:00:00`).

**Terminbezug (`appointment_id`)**

Optional bei `POST` und `PUT`. Beim `PUT` entscheidet die Anwesenheit des Feldes im Payload:

| Payload | Wirkung |
|---|---|
| `appointment_id` fehlt | Der bestehende Terminbezug bleibt unverändert |
| `appointment_id: <id>` | Zuordnung auf diesen Termin; unbekannte ID ergibt `400`. Ohne Verwalterrolle ebenso ein Termin, dessen Terminart keiner Gruppe des Mitglieds zugeordnet ist (ab 1.11.2, gilt auch für `action: 'start'`) |
| `appointment_id: null` (oder leer) | Die Zuordnung wird gelöst |

**Bei abgeschalteter Terminplanung** (seit OI-62, Etappe 2): Ein gesetztes `appointment_id`
bei `POST` oder `PUT` antwortet `403 FEATURE_DISABLED` mit `"field": "appointment_id"`. Ein
leerer Wert wird ignoriert, die bestehende Zuordnung bleibt; Lesen ist unverändert.

**Ein Nachtrag erzeugt keinen Anwesenheitseintrag** — auch nicht bei der Freigabe. Arbeit für
einen Termin ist keine Anwesenheit bei ihm: Wer den Bühnenaufbau nachträgt, war nicht
notwendig beim Konzert. Zudem ist ein Nachtrag bis zur Freigabe eine ungeprüfte Behauptung.
Den `records`-Eintrag erzeugt allein der Timer-Start (`action: 'start'`), und auch dort nur,
wenn der Termin am selben Tag liegt.

---

### Freigeben / Ablehnen
**Endpoint:** `PUT /api.php?resource=work_sessions&id=<id>`

**Berechtigung:** Admin/Manager — sonst `403 {"message": "Only managers can approve or reject"}`

**Request:**
```json
{ "action": "approve" }
```
oder `{"action": "reject"}`. Setzt `status` auf `confirmed` bzw. `rejected` sowie `approved_by`
und `approved_at`, und protokolliert die Änderung in `work_session_log`.

**Response:**
```json
{ "message": "Session approved" }
```
(bzw. `"Session rejected"`)

---

### Meldungstexte sind eine Schnittstelle

Die PWA ordnet den **englischen Meldungstexten** dieser Ressource deutsche
Anzeigetexte zu (`SERVER_MESSAGES` in `public/checkin/js/app.js`). Der Schlüssel
ist die Meldung, nicht der Statuscode: Ein 403 trägt hier mehrere Ursachen —
fehlender Ortsnachweis und fremde Mitgliedergruppe —, die Meldung dagegen ist
eindeutig.

**Wer einen dieser Texte ändert, muss die Zuordnung dort mitziehen.** Für den
Gruppen-403 (`Activity type not allowed for this member`) sichert ein Test in
`tests/suites/worktime_api.php` den Wortlaut ab.

---

## Statistiken (statistics)

### Statistik abrufen
**Endpoint:** `GET /api.php?resource=statistics`

**Query-Parameter:**
- `member_id`: Statistik eines Mitglieds (User nur eigene)
- `group_id`: auf eine Gruppe einschränken; ohne Zugriff **403**
- `year`: Jahr (Standard: aktuelles)
- `appointment_type_id`: auf eine Terminart einschränken
- `include=worktime`: hängt den Arbeitszeitblock an (siehe unten); jeder andere Wert wird ignoriert

**Bei abgeschalteter Anwesenheitserfassung** (seit OI-62, Etappe 2): ohne `include=worktime`
`403 FEATURE_DISABLED` (`"feature": "attendance"`). Mit `include=worktime` enthält die Antwort
nur `warning`, `year` und `worktime` — oder `403` mit `"feature": "worktime"`, wenn auch die
Zeiterfassung aus ist.

**Response:**
```json
{
  "warning": null,
  "year": 2026,
  "worktime": null,
  "rate_bands": { "mid": 40, "fair": 60, "good": 80 },
  "punctuality": { "enabled": false },
  "reliability": { "enabled": false },
  "summary": {
    "total_appointments": 37,
    "total_members": 33,
    "total_present": 751,
    "total_excused": 0,
    "total_unexcused": 211,
    "overall_average": 78.1
  },
  "statistics": [
    {
      "group_id": 1,
      "group_name": "Aktive",
      "is_subgroup": false,
      "parent_group_names": [],
      "appointment_types": [
        { "type_id": 1, "type_name": "Gesamtprobe" },
        { "type_id": 2, "type_name": "Registerprobe" }
      ],
      "members": [
        {
          "member_id": 5,
          "member_name": "Muster, Anna",
          "total_appointments": 37,
          "attended": 32,
          "excused": 0,
          "unexcused_absences": 5,
          "attendance_rate": 86.5,
          "by_type": [
            {
              "type_id": 1,
              "type_name": "Gesamtprobe",
              "total_appointments": 25,
              "attended": 22,
              "excused": 0,
              "unexcused_absences": 3,
              "attendance_rate": 88.0
            },
            {
              "type_id": 2,
              "type_name": "Registerprobe",
              "total_appointments": 12,
              "attended": 10,
              "excused": 0,
              "unexcused_absences": 2,
              "attendance_rate": 83.3
            }
          ]
        }
      ]
    }
  ]
}
```

`warning` trägt einen Hinweis, wenn ein Parameter ignoriert wurde — etwa eine fremde
`member_id` bei einem `user`. `excused` ergibt sich aus
`total_appointments − attended − unexcused_absences`, wird aber serverseitig gerechnet und
mitgeliefert: Jeder Verbraucher, der es selbst ausrechnet, ist eine Stelle mehr, an der die
Formel auseinanderlaufen kann.

**Ein Termin zählt nur, wenn er bereits begonnen hat**, und nur innerhalb der
Mitgliedschaftszeiträume des Mitglieds. Begonnen heißt: Das Check-in-Fenster ist offen —
Startzeit minus `checkin_tolerance_hours`, gemessen an der Uhr der Datenbank. Bis OI-89 zählte
hier `date <= CURDATE() + 2h` gegen die Datumsspalte, also jeder Termin von heute ab Mitternacht.

**Erwartet ist ein Mitglied zu einem Termin, wenn die Terminart einer seiner Gruppen zugeordnet
ist und es am Termindatum aktiv ist** — dieselbe Regel wie in Anwesenheitsliste, Kalender und
Rückmeldung. Bis 1.19.0 genügte der Statistik „irgendwann im Jahr aktiv“: Wer unterm Jahr ein-
oder austrat, bekam die Termine außerhalb seines Mitgliedschaftszeitraums als unentschuldigt
angerechnet. Pünktlichkeit, Zuverlässigkeit und der Anwesenheitsbericht rechnen über dieselbe
Menge.

**Die Gruppe gilt am Termindatum (noch unveröffentlicht, OI-115).** Wer im Juni von „Jugend“ zu
„Aktive“ wechselt, ist für Termine bis Mai in der Jugend erwartet und ab Juni bei den Aktiven;
er steht in beiden Gruppentabellen des Jahres, jeweils nur mit den Terminen seines Zeitraums. Das
gilt ebenso für Register (Zugehörigkeit am Termindatum; die Zuordnung Register → Gruppe hat keinen
Zeitraum), Pünktlichkeit, Zuverlässigkeit und Anwesenheitsbericht. `summary.total_members` zählt
je Gruppe die Mitglieder, deren Gruppenzeitraum das Jahr überschneidet **und** die im Jahr aktiv
waren. Mitglieder (Rolle `user`) erreichen auch die Statistik **ehemaliger** Gruppen; sichtbar
bleibt nur die eigene Zeile.

**Untergruppen (`is_subgroup: true`, noch unveröffentlicht)** — im Musikverein die Register —
rechnen über ihre Mitglieder, aber nur über die Termine, die über das Register selbst oder über
eine seiner Gruppen kommen (`parent_group_ids` bei `member_groups`, Spec
`2026-10-02-register-gruppe-besetzung-design.md`, Abschnitt 5.1):

- **Termine:** Paare der Soll-Menge mit einem Mitglied des Registers, deren Termin über das
  Register oder über eine seiner Gruppen erwartet wird. Nicht dazu gehören Termine über andere
  Gruppen der Mitglieder (die Vorstandssitzung eines Vorstandsmitglieds, das Trompete spielt)
  und über ein anderes Register (die Registerprobe Flügelhorn eines Doppelspielers). Ein
  Jugendlicher in einem Register der Gruppen „Aktive“ und „Jugend“ zählt mit seinen
  Jugendproben, ohne selbst in „Aktive“ zu stehen.
- **Spalten (`appointment_types`):** die Terminarten des Registers und seiner Gruppen, etwa
  Gesamtprobe und Auftritt über „Aktive“, Jugendprobe über „Jugend“, dazu die Registerprobe.
  Gehört eine dieser Terminarten zu keiner Gruppe eines Mitglieds, trägt sein `by_type`-Eintrag
  dazu `total_appointments: 0`.
- **Zeilen:** die Mitglieder des Registers mit mindestens einem Termin im Bereich. Wer in zwei
  Registern steht, erscheint in beiden Tabellen voll.
- **`parent_group_names`:** jeder Eintrag in `statistics[]` trägt die Namen der Gruppen des
  Registers, nach Name sortiert; bei gewöhnlichen Gruppen leer. Die Oberfläche schreibt daraus
  die Unterzeile „<Oberbegriff> von Aktive, Jugend: Termine von Aktive, Jugend und eigene
  Termine“.
- **Register ohne Gruppe** haben **keine Tabelle**. Mit `group_id` eines solchen Registers ist
  die ganze Antwort leer — `statistics: []`, Kopfzahlen 0, Pünktlichkeit und Zuverlässigkeit
  über einen leeren Bereich —, ohne `warning`, weil es kein Zugriffsproblem ist. Ohne Filter
  zählen seine eigenen Termine (etwa eine nur ihm zugeordnete Registerprobe) in den Kopfzahlen
  trotzdem mit: Zu ihnen werden Mitglieder erwartet.
- **Reihenfolge:** Tabellen der Untergruppen folgen nach den gewöhnlichen Gruppen, sortiert nach
  `sort_order`, dann Name.
- **Mit `group_id` eines Registers** rechnen auch `summary`, Pünktlichkeit und Zuverlässigkeit
  über denselben Bereich, entdoppelt wie ohne Filter. Ohne Filter ändern Register an den
  Kopfzahlen nichts: Ihr Bereich ist eine Teilmenge der Termine aller Gruppen.

Bis 1.19.0 rechnete eine Untergruppe nur über die Terminarten, denen sie selbst zugeordnet war
(meist keine — dann blieb sie leer). Der erste, unveröffentlichte Entwurf rechnete über alle
Termine aller Gruppen der Mitglieder; das zog Vorstandssitzungen in die Registerquote und ist
durch die Regel oben ersetzt. Gewöhnliche Gruppen (`is_subgroup: false`) rechnen unverändert über
ihre eigenen Terminarten.

`appointment_types` listet **alle** Terminarten, an denen die Gruppe hängt. `by_type` führt sie
je Mitglied in **derselben Länge und derselben Reihenfolge** — Eintrag *n* von `by_type` gehört
zu Eintrag *n* von `appointment_types`. Wer die Spalten einer Terminart sucht, muss also nicht
nach `type_id` filtern, sondern kann beide Listen parallel durchlaufen.

Ein `by_type`-Eintrag mit `total_appointments: 0` heißt „diese Terminart hatte im gewählten Jahr
keinen Termin" — das ist etwas anderes als eine Quote von 0 %, bei der Termine stattfanden und
das Mitglied bei keinem anwesend war. `attendance_rate` steht in beiden Fällen auf `0.0`; wer die
beiden unterscheiden will, muss auf `total_appointments` schauen.

`summary.total_appointments` ist **entdoppelt**: Gezählt werden unterschiedliche Termine, nicht
Zeilen. Erreicht ein Mitglied denselben Termin über zwei Gruppen — weil es beiden angehört —,
zählt dieser Termin in der Kopfzahl einmal. Die Gruppentabellen darunter zählen dagegen je
Gruppe, ohne Rücksicht auf andere Gruppen. Deshalb kann die **Summe der Gruppentabellen größer
sein als `summary.total_appointments`**, ohne dass das ein Widerspruch wäre — es ist der
Unterschied zwischen „je Gruppe gezählt" und „unterschiedliche Termine gezählt". Im Bestand vom
2026-09-11 etwa tragen „Aktive" und „Jugend" je 62 Termine, die Vorstandschaft 9 — macht 133 in
der Summe der Gruppentabellen, während die Kopfzahl bei 71 steht, weil sich Aktive und Jugend
dieselben 62 Termine teilen.

`summary.total_appointments` zählt außerdem nur Termine, zu denen im Bereich mindestens ein
Mitglied erwartet wurde — mit `member_id` (für `user` immer erzwungen) also nur die Termine, zu
denen dieses Mitglied erwartet war. Bis 1.19.0 stand dort mit Mitgliedsfilter die Zahl aller
Termine des Bereichs, bei einem Admin ohne Gruppenfilter die aller Termine des Vereins.

#### Arbeitszeit im Ergebnis (`include=worktime`)

`include=worktime` hängt der Antwort einen eigenen Schlüssel `worktime` an. Ohne den
Parameter steht dort `null` — ebenso, wenn die Zeiterfassung abgeschaltet ist
(`worktime_enabled`); der Aufruf bleibt dann trotzdem **200**.

Der Block steht bewusst neben der Anwesenheitsauswertung und nicht in ihr: Anwesenheitsquote
und geleistete Stunden sind verschiedene Fragen.

Gezählt wird ausschließlich, was **bestätigt und beendet** ist — `status = 'confirmed'` mit
gesetztem `end_time`. Sitzungen in `submitted`, `rejected` oder noch laufende erscheinen nicht.
Der Zeitraum ist das Kalenderjahr aus `year`, maßgeblich ist `start_time`. Die Dauer ist netto:
Ende minus Start minus `break_minutes`, nie negativ.

`by_proof` teilt die Minuten nach dem Ortsnachweis der Sitzung auf:

| Wert | Bedeutung |
|---|---|
| `hours` | Start **und** Ende ortsbelegt — die Stunden selbst sind nachgewiesen |
| `start` | genau **eine** der beiden Grenzen ortsbelegt — Start oder Ende |
| `none` | kein Ortsnachweis |

Für die Sichtbarkeit gelten dieselben Regeln wie für die übrige Statistik: Ein `user` erhält
ausschließlich sein eigenes Mitglied, eine fremde `member_id` wird ignoriert und im Feld
`warning` quittiert. Admin und Manager bekommen ohne `member_id` alle Mitglieder mit Stunden
im Jahr.

```json
{
  "year": 2026,
  "worktime": {
    "summary": {
      "total_minutes": 736,
      "hours_proven": 365,
      "start_proven": 194,
      "unproven": 177,
      "sessions": 18
    },
    "members": [
      {
        "member_id": 5,
        "name": "Anna",
        "surname": "Muster",
        "member_number": "M001",
        "worked_minutes": 736,
        "sessions": 18,
        "by_proof": { "hours": 365, "start": 194, "none": 177 },
        "by_activity": [
          { "activity_id": 1, "activity_name": "Bühnenaufbau", "minutes": 152, "sessions": 11 },
          { "activity_id": 3, "activity_name": "Vereinsheim",  "minutes": 584, "sessions": 7 }
        ]
      }
    ]
  }
}
```

`summary` summiert über alle enthaltenen Mitglieder; `hours_proven`, `start_proven` und
`unproven` ergeben zusammen `total_minutes`.

#### Pünktlichkeit und Zuverlässigkeit im Ergebnis (ab 1.5.1)

**Pünktlichkeit und Zuverlässigkeit** stehen als zwei Blöcke auf der obersten Ebene,
neben `summary`. Beide gelten für den **gefilterten Bereich** — ohne `member_id` für Verein oder
Gruppe, mit `member_id` für diese Person. Für die Rolle `user` ist das immer die eigene Person.

```json
"punctuality": {
  "enabled": true, "sufficient": true, "min_measurements": 5,
  "measured_count": 15, "total_count": 22,
  "on_time_count": 12, "rate": 80.0,
  "late_count": 3, "avg_late_minutes": 7.3,
  "self_reported_count": 1
},
"reliability": {
  "enabled": true,
  "total": 22, "appeared": 15, "excused_in_time": 4, "missed": 3, "rate": 86.4
}
```

Ist eine Kennzahl ausgeschaltet (`punctuality_enabled` bzw. `reliability_enabled`, ab Werk `0`),
steht dort nur `{"enabled": false}`.

| Feld | Bedeutung |
|---|---|
| `rate` | Prozent, eine Nachkommastelle — dieselbe Einheit wie `summary.overall_average`. `null` unter `min_measurements` Messungen bzw. ohne Termine |
| `measured_count` | Ankünfte mit Uhrzeit, ohne Import und Timer |
| `total_count`, `total` | Soll-Paare aus Mitglied und Termin im Bereich |
| `on_time_count` | Ankünfte bis `punctuality_grace_minutes` nach Beginn (negativ: vor Beginn) |
| `avg_late_minutes` | Mittel der Verspätung **ab Beginn**, je Ankunft gekappt bei 20 Minuten, nur über Zuspätkommer; `null` ohne Verspätung |
| `self_reported_count` | davon aus genehmigten Zeitkorrektur-Anträgen |
| `excused_in_time` | rechtzeitig abgemeldet oder vom Verwalter ohne Abmeldung entschuldigt. Maßgeblich ist bei Terminarten **ohne** Rückmeldung der Terminbeginn (nicht abgelehnter `absence`-Antrag davor), bei Terminarten **mit** Rückmeldung die Frist — Absage oder Antrag davor; verlangt die Terminart eine Entschuldigung (`responses_require_excuse`), zählt die rechtzeitige Absage nur mit verknüpftem, nicht abgelehntem Antrag |
| `missed` | weder erschienen noch rechtzeitig abgemeldet — auch eine nach Beginn gemeldete, später genehmigte Abmeldung |

Minuten werden abgerundet: 20:00:59 gilt als 20:00.

**Farbschwellen (seit 1.9.0):** Jede Antwort trägt `rate_bands` mit den drei Schwellen der
Anwesenheitsquote — `{ "mid": 40, "fair": 60, "good": 80 }`. Darunter färbt die Oberfläche rot,
ab `mid` orange, ab `fair` gelb, ab `good` grün. Die Werte kommen aus `system_settings`
(`rate_threshold_mid`, `_fair`, `_good`); der Server klammert sie auf 1–99, fällt bei
unbrauchbaren Werten auf 40/60/80 zurück und sortiert sie aufsteigend. Sie reisen im Payload,
weil `settings` Admins vorbehalten ist, die Statistik aber jede Rolle sieht.

---

## Anwesenheitsbericht (statistics_report)

### Bericht abrufen
Liefert die Anwesenheitsstatistik als **druckbare HTML-Seite** — nicht als JSON. Gedacht zum
Lesen, Drucken und Vorlegen; die Zahlen selbst holt man über `resource=statistics`.

**Endpoint:** `GET /api.php?resource=statistics_report`

`403 FEATURE_DISABLED` (`"feature": "attendance"`), wenn die Anwesenheitserfassung aus ist
(seit OI-62, Etappe 2).

**Berechtigung:** Admin, Manager und User. Ein `user` erhält ausschließlich die eigene Person;
eine mitgeschickte fremde `member_id` wird **ignoriert, nicht abgewiesen**. Ein Gerätekonto
erhält 403, weil ihm kein Mitglied zugeordnet ist.

**Query-Parameter:**

| Parameter | Bedeutung |
|---|---|
| `year` | Kalenderjahr, Standard: laufendes |
| `group_id` | auf eine Gruppe einschränken; ohne Zugriff **403** |
| `member_id` | auf ein Mitglied einschränken; für `user` wirkungslos |

**Antwort:** `Content-Type: text/html`. Die Seite lädt `css/print.css` über ein
`<base href="../">` und enthält **kein JavaScript** — sie druckt sich nicht selbst, sondern
will vor dem Drucken gelesen werden. Auf einer Demo-Installation trägt sie einen Hinweisblock,
dass es sich um erfundene Daten handelt.

**Aufbau:**
1. Kennzahlen des Gesamtergebnisses
2. je Gruppe eine Tabelle: Mitglied, Termine, Anwesend, Entschuldigt, Unentschuldigt, Quote —
   danach **je Terminart der Gruppe eine weitere Spalte** mit der Quote des Mitglieds für
   genau diese Terminart. Hat eine Terminart im Berichtsjahr keine Termine, steht dort ein
   Strich statt „0 %": Eine Null läse sich auf einem Nachweis wie ein Vorwurf. Tabellen von
   Untergruppen folgen nach den gewöhnlichen Gruppen; ihre Überschrift trägt den Zusatz
   „(<Oberbegriff> von Aktive, Jugend: Termine von Aktive, Jugend und eigene Termine)“ mit den
   Gruppen des Registers, Spalten wie bei `statistics` beschrieben. Register ohne Gruppe haben
   keine Tabelle.
3. **nur bei genau einem Mitglied** — für `user` also immer — der Abschnitt
   „Termine im Einzelnen": Datum, Termin, Terminart, Status, Ankunft, Herkunft. Er enthält nur
   Termine, zu denen das Mitglied erwartet war — keine vor seinem Eintritt oder nach seinem
   Austritt (bis 1.19.0 auch diese)

**Die Spalte Herkunft** sagt, worauf eine Ankunftszeit beruht. `records.arrival_time` ist keine
durchgehende Messung — seit 1.5.0 darf sie aber `null` sein und sagt dann aus, dass keine Ankunft
bekannt ist, statt die Startzeit des Termins zu behaupten.

| Wert | Bedingung |
|---|---|
| `gemessen` | Ankunftszeit vorhanden **und** `checkin_source` ist `station_pin`, `device_auth`, `user_totp` oder `auto_checkin` |
| `korrigiert` | `checkin_source` ist `exception_request` — der Eintrag stammt aus einem genehmigten Zeitkorrektur-Antrag |
| `nachgetragen` | alles Übrige — `admin`, `import`, `timer`, und jeder Eintrag ohne Ankunftszeit |

Eine Quelle allein macht noch keine Messung: Ohne Uhrzeit gilt `nachgetragen`, auch wenn der
Datensatz von einem Kiosk stammt.

Ankunft und Herkunft bleiben leer, außer bei Status `present` mit gesetzter Ankunftszeit.

**Kein CSV.** Anwesenheitsdaten liefert `resource=export&type=records` bereits als CSV; ein
zweiter Weg dorthin wäre eine Dublette mit eigener Rechteprüfung.

**Fehler:** `405` bei anderem Verfahren als `GET`, `403` ohne verknüpftes Mitglied oder ohne
Gruppenzugriff, `500` bei einem Fehler im Berichtsaufbau (die Einzelheiten stehen im Serverlog,
nicht in der Antwort).

---

## Benutzerverwaltung (users)

### Benutzer abrufen
**Endpoint:** `GET /api.php?resource=users`

**Berechtigung:** Admin

**Query-Parameter:**
- `user_type`: `human` (Vorgabe, wenn der Parameter fehlt) oder `device`
- `device_type` (seit 1.3.0, nur zusammen mit `user_type=device`): schränkt auf
  `totp_location`, `auth_device` oder `kiosk` ein

**Response (`user_type=human`, Vorgabe):** aus der View `v_users_extended`, 18 Felder:
```json
[
  {
    "user_id": 1,
    "email": "admin@example.com",
    "user_name": "Vereinsverwaltung",
    "email_verified": 1,
    "account_status": "active",
    "role": "admin",
    "is_active": 1,
    "member_id": null,
    "pending_member_id": null,
    "created_at": "2024-01-01 12:00:00",
    "member_number": null,
    "member_name": null,
    "member_surname": null,
    "pending_member_number": null,
    "pending_member_name": null,
    "pending_member_surname": null,
    "status_text": "✓ Aktiv (kein Member)",
    "role_name": "Administrator"
  }
]
```

`member_*` ist gefüllt, wenn ein Mitglied verknüpft ist; `pending_member_*` bei einer noch
unbestätigten Verknüpfung. `api_token_expires_at` gehört **nicht** zu dieser Antwort — das Feld
gibt es nur in der Geräteliste (`user_type=device`, siehe unten).

**Response (`user_type=device`):** eigene Feldmenge — `user_id`, `device_name`, `device_type`,
`is_active`, `totp_secret` (nur bei `totp_location`, sonst durch `has_totp_secret` ersetzt),
`api_token`, `api_token_expires_at`, `created_at`, `device_type_name`, `status_text`. Details zu
`totp_secret`/`has_totp_secret` siehe „Gerät aktualisieren" weiter unten.

---

### Benutzer erstellen
**Endpoint:** `POST /api.php?resource=users`

**Berechtigung:** Admin

**Request:**
```json
{
  "action": "create",
  "email": "new@example.com",
  "password": "SecurePass123!",
  "role": "user",
  "member_id": 10
}
```

`member_id` ist optional und wird **beim Anlegen** geprüft wie beim Bearbeiten: **409**, wenn das
Mitglied bereits an einem anderen Benutzer hängt, **404**, wenn es nicht existiert. Ein Mitglied
gehört zu höchstens einem Benutzer; in der Datenbank steht darauf kein `UNIQUE`, die Prüfung ist
also die einzige Schranke.

---

### Gerät anlegen
**Endpoint:** `POST /api.php?resource=users`

**Berechtigung:** Admin

**Request:**
```json
{
  "action": "create_device",
  "device_name": "Tablet Proberaum",
  "device_type": "kiosk",
  "totp_enabled": true
}
```

`device_type` ist `totp_location`, `auth_device` oder `kiosk` (seit 1.3.0, „Virtuelle
Station“). Für `kiosk` ist `totp_enabled` optional (Standard `false`) und steuert, ob das
Gerät von Anfang an einen Stations-Code anzeigen darf. Ein beim Anlegen mitgeschicktes
`totp_secret` wird für `kiosk` und `auth_device` vollständig ignoriert — das Secret entsteht
für diese beiden Typen ausschließlich serverseitig (nur `PUT` lehnt ein eigenes
`totp_secret` bei `kiosk` mit `400` ab, siehe unten). Nur für `totp_location` wird ein
mitgeschicktes `totp_secret` verwendet und validiert: es muss ein String, Base32-kodiert
(Zeichen `A`–`Z`, `2`–`7`) und 16 bis 64 Zeichen lang sein, sonst antwortet die Anfrage mit
`400`. `is_active` ist optional (Standard `true`, also aktiv) und wird beim Anlegen direkt
übernommen.

**Response:**
```json
{
  "success": true,
  "device": {
    "user_id": 12,
    "device_name": "Tablet Proberaum",
    "device_type": "kiosk",
    "api_token": "generated_token_here",
    "totp_secret": null,
    "has_totp_secret": true
  }
}
```

Die Create-Antwort enthält für jeden Gerätetyp sowohl `totp_secret` (bei `kiosk` immer
`null`) als auch `has_totp_secret` — das Secret selbst verlässt den Server nie,
`has_totp_secret` zeigt an, ob eines hinterlegt wurde. `GET` lässt das Feld `totp_secret` bei
`kiosk` dagegen ganz weg, sowohl einzeln als auch in der Liste (siehe unten). `api_token`
erscheint nur in dieser Antwort; danach ist er nur noch über das Bearbeiten-Formular abrufbar.

### Gerät aktualisieren
**Endpoint:** `PUT /api.php?resource=users&id={user_id}`

**Berechtigung:** Admin

Geschrieben wird nur, was im Request steht. Das gilt auch für die Mitgliedsverknüpfung eines
Benutzers: Ohne `member_id` bleibt sie unverändert, `"member_id": null` trennt sie, eine andere
ID hängt sie um (dieselbe Prüfung wie beim Anlegen: `409`, wenn das Mitglied schon mit einem
anderen Benutzer verknüpft ist, `404`, wenn es nicht existiert). Früher trennte jedes
Admin-`PUT` ohne `member_id` die Verknüpfung. Enthält der Request kein verwertbares Feld,
antwortet der Endpunkt mit `400 "Keine Daten zum Aktualisieren"`.

Um das TOTP-Secret eines Geräts zu ändern, ohne den Wert selbst zu übertragen:
```json
{
  "totp_action": "generate"
}
```
oder `"totp_action": "clear"`, um es zu entfernen. Ein unbekannter Wert antwortet `400`.
Eine `kiosk`-Anfrage mit einem eigenen `totp_secret` wird ebenfalls mit `400` abgelehnt. Ein
mitgeschicktes `totp_secret` muss wie beim Anlegen Base32-kodiert sein (16–64 Zeichen), sonst
antwortet `400`; gespeichert wird der normalisierte (großgeschriebene, getrimmte) Wert.
`"totp_secret": null` ist ein No-op — das gespeicherte Secret bleibt unverändert; entfernen
lässt es sich nur über `"totp_action": "clear"` (bei `totp_location` nicht erlaubt, siehe unten).
Ein Wechsel des `device_type` verwirft das gespeicherte Secret, außer die gleiche Anfrage
liefert oder erzeugt ein neues. Eine `totp_location` braucht dabei immer ein Secret: sowohl
`"totp_action": "clear"` auf einer `totp_location` als auch ein Wechsel zu `totp_location`
ohne mitgeschicktes oder erzeugtes Secret antworten mit `400`.

`totp_secret` liefert `GET` — einzeln wie in der Liste — nur für `totp_location` unverändert
zurück. Für `kiosk` **und** `auth_device` steht stattdessen `has_totp_secret` (Boolean); das
Secret selbst verlässt für diese beiden Typen den Server nie.

Für `auth_device` wird `totp_action: "generate"` mit `400 "Auth-Geräte haben kein Secret"`
abgelehnt — das Secret einer `auth_device` entsteht nicht am Server; es gibt dort nichts zu
erzeugen.

---

### Registrierung freigeben
**Endpoint:** `POST /api.php?resource=activate_user`

**Berechtigung:** Admin

Gibt eine **Registrierung** frei (`account_status = 'pending'`) — kein Schalter zum An- und
Abschalten. Gesperrte Konten entsperrt `user_status`, Geräte schaltet `PUT users&id=<gerät>` mit
`is_active`. Ein mitgeschicktes `is_active` wird ignoriert.

**Request:**
```json
{
  "user_id": 5,
  "member_id": 10
}
```

| Feld | Pflicht | Bedeutung |
|------|---------|-----------|
| `user_id` | ja | das freizugebende Konto |
| `member_id` | nein | Mitglied, mit dem das Konto verknüpft wird. Ohne das Feld gilt das bei der Registrierung gewählte `pending_member_id` (kann `null` sein) |

**Wirkung:** Setzt `account_status = 'active'`, `is_active = 1`, `member_id` (aus dem Request bzw.
`pending_member_id`) und leert `pending_member_id`. Danach geht die Aktivierungsmail an die
Adresse des Kontos, sofern Mailversand, SMTP und Aktivierungsmails in den Einstellungen
eingeschaltet sind. Ob das Mitglied schon mit einem anderen Benutzer verknüpft ist, prüft der
Endpunkt — anders als `PUT users` — nicht; ein nicht vorhandenes Mitglied scheitert an der
Datenbank (`500`).

**Response:**
```json
{
  "success": true,
  "message": "Benutzer erfolgreich aktiviert"
}
```

**Fehler:**

| Code | Wann |
|------|------|
| `400` | `user_id` fehlt (`"User ID erforderlich"`), Gerätekonto (seit OI-127, nichts wird geändert) oder E-Mail-Adresse noch nicht bestätigt (`"Email noch nicht verifiziert"`) |
| `403` | nicht Admin |
| `404` | Konto existiert nicht |
| `405` | andere Methode als `POST` |
| `409` | Konto ist nicht mehr offen (seit OI-127, nichts wird geändert, keine Mail): bereits aktiv (`account_status = 'active'`, `is_active = 1`, `"Benutzer ist bereits aktiv"`), freigegeben, aber abgeschaltet (`active`, `is_active = 0`) oder gesperrt (`suspended`, `"Konto ist gesperrt – über „Entsperren“ freigeben"`). Die beiden letzten schaltet `user_status` mit `status: "active"` wieder ein |
| `500` | Datenbankfehler — **oder Versand der Aktivierungsmail gescheitert**: Die Freigabe ist dann bereits gespeichert |

Durch kommt damit nur ein Konto mit `account_status = 'pending'`. Das Dashboard ruft den Endpunkt
nur für solche Registrierungen auf.

---

### Benutzer sperren und entsperren
**Endpoint:** `POST /api.php?resource=user_status`

**Berechtigung:** Admin

**Request:**
```json
{
  "user_id": 5,
  "status": "suspended"
}
```

`status` ist `active` oder `suspended`. Gesetzt werden `account_status = status` und
`is_active` (`1` bei `active`, `0` bei `suspended`); weitere Felder liest der Endpunkt nicht. Die
Kontoart prüft er nicht.

**Response:**
```json
{
  "success": true,
  "message": "Benutzer gesperrt"
}
```

Bei `status: "active"` lautet `message` `"Benutzer aktiviert"`.

**Fehler:**

| Code | Wann |
|------|------|
| `400` | `user_id` fehlt oder `status` ist weder `active` noch `suspended` (`"Ungültige Parameter"`) |
| `403` | nicht Admin |
| `404` | keine Zeile geändert (`"User nicht gefunden"`) — auch wenn das Konto existiert und Status und `is_active` schon den Zielwert haben |
| `405` | andere Methode als `POST` |
| `500` | Datenbankfehler |

---

## Token-Verwaltung

### API-Token neu generieren
**Endpoint:** `POST /api.php?resource=regenerate_token`

**Berechtigung:** jedes Konto außer Geräten für den **eigenen** Token; nur Admin für ein anderes
Konto über `user_id` im Body. Ohne `user_id` wird der Token des Aufrufers ersetzt — der bisherige
gilt danach nicht mehr.

**Request (optional):**
```json
{ "user_id": 12 }
```

**Response:**
```json
{
  "message": "Token regenerated",
  "api_token": "new_generated_token_here",
  "expires_at": "2027-09-30 15:46:18",
  "user_id": 12
}
```
Laufzeit: ein Jahr, für Geräte zehn Jahre. Bis OI-100 standen hier `success` und `token` — diese
Schlüssel gibt es nicht.

---

### Passwort ändern
**Endpoint:** `POST /api.php?resource=change_password`

Doppelte Eingabeprüfung erfolgt in HTML.

**Request:**
```json
{
  "current_password": "oldPass123",
  "new_password": "newSecurePass456!"
}
```

---

### Stations-PIN ändern
**Endpoint:** `POST /api.php?resource=change_pin`
**Berechtigung:** angemeldeter Nutzer mit verknüpftem Mitglied; `403 FEATURE_DISABLED` wenn `station_pin_enabled = 0` (seit OI-62, vorher `404`); Geräte `403`

```json
{ "current_password": "geheim", "new_pin": "2580" }
```
`403 "Current password incorrect"` · `400` mit Fehlertext und `field: "new_pin"` · `404 "Member not found"` wenn das verknüpfte Mitglied nicht mehr existiert · `200 "PIN changed successfully"`. Hebt eine bestehende Sperre des Mitglieds auf.

---

## Import/Export

### Export
Exportiert Daten als CSV-Datei oder – für die Arbeitszeitberichte – als druckbare
HTML-Seite.

**Endpoint:** `GET /api.php?resource=export`

**Berechtigung:** je Exporttyp verschieden.

| Typ | Admin/Manager | User |
|---|---|---|
| `members`, `appointments`, `records` | ja | **nein** (403) |
| `worktime_activity`, `worktime_appointment` | ja | **nein** (403) |
| `worktime_member` | ja, auch als CSV, auch für fremde `member_id` | ja — **nur** die eigene Person, **nur** mit `format=html` |

Abgeschaltete Funktionen (seit OI-62, Etappe 2): Typ `appointments` antwortet bei
abgeschalteter Terminplanung `403 FEATURE_DISABLED` (`"feature": "appointments"`), Typ
`records` bei abgeschalteter Anwesenheit (`"feature": "attendance"`). Die Arbeitszeit-Exporte
hängen nur an der Zeiterfassung; `worktime_appointment` nennt weiter die Titel vorhandener
Termine.

Ein `user` bekommt den eigenen Stundennachweis also ausschließlich als Druckansicht. Ohne
`format=html` antwortet der Server mit **403**, nicht mit einer stillen HTML-Ausgabe: Der
Aufrufer soll wissen, dass er nicht bekommt, was er angefordert hat. Eine mitgeschickte fremde
`member_id` wird **ignoriert, nicht abgewiesen** — eine Fehlermeldung wäre ein Orakel darüber,
welche IDs existieren. Gerätekonten erhalten 403, weil ihnen kein Mitglied zugeordnet ist.

Ist die Zeiterfassung abgeschaltet, antworten alle drei `worktime_*`-Typen mit
**403 `FEATURE_DISABLED`** (seit OI-62).

Die eigenen Rohdaten gibt es über `resource=my_data`. **JSON und CSV enthalten dasselbe** — die
CSV-Form führt neben Stammdaten, Gruppen, Anwesenheiten und Ausnahmen auch die Abschnitte
„MITGLIEDSCHAFTSZEITRÄUME", „ARBEITSZEITEN" (Beginn, Ende, Pause, Dauer, Tätigkeit, Termin,
Status, Nachweis, Quelle, Notiz) und „ÄNDERUNGSHISTORIE ARBEITSZEIT" (Zeitpunkt, Sitzung,
Vorgang, Änderungen als JSON). **Seit 1.7.0** trägt die JSON-Antwort
zusätzlich `appointment_responses` (Termin, Status, Bemerkung, Zeitpunkte der letzten Status- und
der letzten Änderung), die CSV-Form einen Abschnitt „TERMINRÜCKMELDUNGEN" mit den Spalten
Termindatum, Termin, Rückmeldung, Bemerkung, Status geändert, Zuletzt geändert.
**Noch unveröffentlicht:** `groups[]` trägt `valid_from` (Beginn der heutigen Zuordnung, `null` =
von Anfang an), dazu steht `group_history` mit den beendeten Zuordnungen (`group_name`,
`valid_from`, `valid_to`); die CSV-Form führt die heutigen Gruppen mit „seit“ und den Abschnitt „GRUPPEN – FRÜHER“ (Gruppe, von, bis). Die
Verhaltenskennzahlen (`behavior`) rechnen auch mit ehemaligen Gruppen.

**Query-Parameter:**

| Parameter | Gilt für | Bedeutung |
|---|---|---|
| `type` | alle | `members`, `appointments`, `records`, `worktime_member`, `worktime_activity`, `worktime_appointment` |
| `year` | `appointments`, `records`, Arbeitszeit | Kalenderjahr |
| `from`, `to` | nur Arbeitszeit | Zeitraum als `JJJJ-MM-TT`, beide Grenzen einschließend |
| `format` | nur Arbeitszeit | `csv` (Standard) oder `html` für die Druckansicht |
| `member_id` | nur `worktime_member` | auf ein Mitglied einschränken |

**Zeitraum der Arbeitszeitberichte**

`from`/`to` haben Vorrang vor `year`. Ist nur eine der beiden Grenzen gesetzt, begrenzt das
Jahr die offene Seite; fehlen alle drei, gilt das laufende Jahr. `?year=2026` allein liefert
weiterhin genau das bisherige Ergebnis – bestehende Aufrufe brechen nicht.

Ein Monat ist damit kein eigener Parameter, sondern ein Zeitraum:
`&from=2026-01-01&to=2026-01-31`.

**Sitzungen zählen zu dem Zeitraum, in dem sie begonnen haben.** Eine Sitzung vom 31.01.
22:00 bis 01.02. 02:00 erscheint vollständig im Januar und gar nicht im Februar. Die Summe
über zwölf Monate entspricht deshalb der Jahressumme. Gezählt wird nur, was bestätigt
(`status = confirmed`) und beendet ist.

**Response**

- `format=csv`: CSV-Datei (`;` als Trennzeichen, UTF-8 mit BOM). Der Dateiname trägt den
  Zeitraum: `stundennachweis_2026-01.csv`, `taetigkeiten_2026.csv`,
  `termine_2026-02-01_2026-03-31.csv`.
  Der Stundennachweis (`worktime_member`) führt je Sitzung hinter `proof` die Spalte `source`:
  wie die Sitzung entstanden ist (`Timer`, `Nachgetragen`, `Admin`, `Import`,
  `Station (PIN)`), in der Druckansicht als Spalte „Quelle“ (seit OI-33).
- `format=html`: HTML-Seite mit Vereinslogo, Zeitraum, Tabelle, Summen und Fußnote, gestaltet
  über `public/css/print.css`. Enthält kein JavaScript; gedruckt wird über den Browserdialog.

**Fehler:**

| Status | Bedingung |
|---|---|
| 400 | `to` liegt vor `from`, ein Datum ist nicht `JJJJ-MM-TT`, oder der Zeitraum umfasst mehr als 24 Monate |
| 400 | unbekannter `type` |
| 405 | anderes Verfahren als `GET` |

---

### Import
Liest eine CSV-Datei ein. Ein Export dieser Anwendung ist ohne Umbau wieder importierbar —
Spaltenreihenfolge spielt keine Rolle, gelesen wird nach Namen, und unbekannte Spalten werden
übergangen.

**Endpoint:** `POST /api.php?resource=import&type=<typ>`

`type` steht in der **Query**, nicht im Formular: `members` (Vorgabe, wenn `type` fehlt),
`appointments`, `records`, `extract_appointments`.

Abgeschaltete Funktionen (seit OI-62, Etappe 2), geprüft vor der Datei: `appointments`
antwortet bei abgeschalteter Terminplanung `403 FEATURE_DISABLED`, `records` und
`extract_appointments` bei abgeschalteter Anwesenheit.

**Berechtigung:** Admin

**Content-Type:** `multipart/form-data`

**Form-Data:**

| Feld | Bedeutung |
|---|---|
| `file` | CSV-Datei, höchstens 5 MB |
| `csrf_token` | CSRF-Token |
| `create_missing_appointments` | nur bei `records`, siehe unten |
| `min_records`, `round_minutes`, `tolerance_hours` | nur bei `extract_appointments` |

**Pflichtspalten**

| `type` | verlangt |
|---|---|
| `members` | `name`, `surname` |
| `appointments` | `date`, `start_time`, `title`, `type_name` |
| `records` | `member_number`, `arrival_date_time`¹ |

¹ `arrival_date_time` darf seit 1.5.0 **leer bleiben**, wenn `appointment_date`,
`appointment_start_time` und `appointment_type` den Termin treffen — der Export dieser Anwendung
führt alle drei. Der Eintrag entsteht dann ohne Ankunftszeit. Fehlt der Terminschlüssel, bleibt
die Spalte Pflicht: Sie spannt dann das Toleranzfenster auf, über das der Termin gefunden wird.

Die früheren Namen `type` und `arrival_time` werden weiterhin akzeptiert, damit archivierte
Exporte einlesbar bleiben.

**Terminzuordnung bei `records`**

Führt die Datei `appointment_date`, `appointment_start_time` und `appointment_type` — wie der
Export dieser Anwendung —, wird der Termin darüber **exakt** bestimmt. Das ist derselbe
Schlüssel, an dem die Anwendung Termine unterscheidet: Zwei Termine derselben Art im
Toleranzfenster gelten als Konflikt, zwei verschiedene Arten am selben Abend nicht.

Fehlen die Spalten, sucht der Import den zeitlich nächsten Termin im Fenster von
`AUTO_CHECKIN_TOLERANCE_HOURS`. Das ist der richtige Weg für Daten aus einem Fremdsystem,
kann aber bei zwei Terminen am selben Abend den anderen treffen.

`create_missing_appointments=1` legt einen fehlenden Termin an — nur bei vollständigem
Schlüssel, und nur wenn die Terminart im Ziel bereits existiert. Standardmäßig aus: Ein
Import, der stillschweigend Termine anlegt, macht aus einem Tippfehler im Datum eine
Karteileiche.

**Response:**
```json
{
  "success": true,
  "imported": 25,
  "updated": 3,
  "skipped": 0,
  "appointments_created": 0,
  "errors": [],
  "added_groups": [ { "member_id": 42, "group_id": 1 } ],
  "group_warnings": [],
  "group_changes": 0
}
```

**Gruppen bei `members` (noch unveröffentlicht):** Die Spalte mit den Gruppen eines Mitglieds
folgt derselben Mitgliedschaftsregel wie `POST`/`PUT members`: Steht ein Register in der Zeile,
aber keine seiner Gruppen, ergänzt der Import bei genau einer Gruppe diese (`added_groups`) und
meldet bei mehreren das Register (`group_warnings`), jeweils als `[{member_id, group_id}]` bzw.
`[{member_id, subgroup_id}]` über alle Zeilen. Beide Felder stehen nur in der Antwort auf
`type=members`, dort immer, ohne Treffer leer. Beim Import trägt jeder Eintrag zusätzlich
`member_name` (`"Nachname, Vorname"` der CSV-Zeile), weil die Mitglieder dem Aufrufer noch nicht
bekannt sein müssen; `POST`/`PUT members` und `member_groups` liefern das Feld nicht.

Der Import vergleicht die Gruppen mit dem Bestand, statt sie zu löschen und neu anzulegen
(Gruppenzugehörigkeit mit Zeitraum): Neue Mitglieder bekommen ihre Gruppen von Anfang an,
bei bestehenden Mitgliedern gelten Änderungen ab heute, entfernte Gruppen wandern in den
Verlauf. `group_changes` (nur bei `type=members`) zählt die bestehenden Mitglieder, deren
heutige Gruppen sich geändert haben. Wird in einer Zeile keine einzige Gruppe aufgelöst,
bleiben die Gruppen eines bestehenden Mitglieds unverändert.

**Bestehende Termine bei `appointments`.** Ein Termin gleicher Terminart, gleichen Datums und
gleicher Startzeit wird aktualisiert statt neu angelegt: Titel und Beschreibung immer, Ort und
Ende nur, wenn die Datei die Spalte führt. Ändert der Import dabei einen **Serientermin**
tatsächlich, wird er wie bei `PUT` abgelöst (`is_detached = 1`), damit eine spätere
Serienaktion die importierten Werte nicht stillschweigend überschreibt (OI-75). Ein Reimport
derselben Werte — auch in anderer Schreibweise wie `19:30` statt `19:30:00` — lässt den Termin
in der Serie.

**`type=extract_appointments` schreibt nicht.** Es liest nur `arrival_date_time`, gruppiert
die Zeitstempel und **schlägt** Termine vor — für den Fall, dass eine Anwesenheitsdatei aus
einem System kommt, das gar keine Termine kennt. Die Antwort enthält `suggestions` mit Datum,
gerundeter Startzeit und Anzahl der Einträge; angelegt wird nichts.

---

## Offene Punkte (my_open_items)

### Eigene offene Punkte abrufen
**Endpoint:** `GET /api.php?resource=my_open_items`

**Berechtigung:** angemeldet (Session oder Token). Rolle `device` → `403`. Admin, Manager und
User erhalten ausschließlich die Punkte des **eigenen verknüpften Mitglieds** — auch für Admin
und Manager, das ist keine Arbeitsliste. Ohne verknüpftes Mitglied `200` mit `"member": false`,
leerer `items`-Liste und Zählung `0`. Andere Methoden als `GET` → `405`.

**Welche Punkte erscheinen:**

| `kind` | `state` | Bedingung |
|---|---|---|
| `response` | `open` | Terminart mit Rückmeldung, Mitglied über seine Gruppen erwartet und im Zeitraum aktiv, Termin noch nicht begonnen, Frist noch nicht abgelaufen, keine eigene Antwort (**„unsicher" zählt als Antwort**), Termin höchstens 14 Tage voraus |
| `exception` | `pending` | eigener Antrag, `status = pending` |
| `exception` | `rejected` | `status = rejected`, Entscheidung höchstens 14 Tage her |
| `work_session` | `pending` | eingereicht (`status = submitted`) und beendet; nur bei eingeschalteter Arbeitszeiterfassung |
| `work_session` | `rejected` | `status = rejected`, Entscheidung höchstens 14 Tage her; nur bei eingeschalteter Arbeitszeiterfassung |
| `poll` | `open` | offene Abstimmung (Terminabstimmung) der eigenen Gruppen ohne eigene Stimme; bei `per_group` ein Punkt je Abstimmung und Gruppe; nur bei eingeschaltetem `polls_enabled` |

**Felder je Art:**

- `response`: `appointment_id`, `title`, `date`, `start_time`, `deadline`
- `exception`: `id`, `exception_type` (`absence` oder `time_correction`), `appointment_id`,
  `title`, `date`, `start_time`, bei `rejected` zusätzlich `decided_at`
- `work_session`: `id`, `activity_name`, `start_time`, `duration_minutes`, bei `rejected`
  zusätzlich `decided_at`
- `poll`: `poll_id`, `group_id` (oder `null`), `title`, `group_name`, `expires_at` (UTC)

**Keine Freitexte:** Begründung, Ablehnungsgrund und Notiz sind nicht enthalten — die Übersicht
verweist nur, gelesen wird an der Zielstelle (`exceptions`, `work_sessions`).

**Sortierung:** zuerst alle `open` nach `deadline` aufsteigend, dann alle `pending` nach Datum
bzw. `start_time` aufsteigend, dann alle `rejected` nach `decided_at` absteigend. Abstimmungen
(`poll`) zählen zu den `open`-Punkten und werden dort nach `expires_at` (UTC) statt nach
`deadline` einsortiert.

**Response:**
```json
{
  "member": true,
  "items": [
    { "kind": "response", "state": "open", "appointment_id": 812,
      "title": "Gesamtprobe", "date": "2026-09-25", "start_time": "19:30:00",
      "deadline": "2026-09-24 19:30:00" },
    { "kind": "work_session", "state": "pending", "id": 1402,
      "activity_name": "Notenarchiv", "start_time": "2026-09-20 10:00:00",
      "duration_minutes": 135 },
    { "kind": "exception", "state": "rejected", "id": 57, "exception_type": "absence",
      "appointment_id": 790, "title": "Registerprobe", "date": "2026-09-18",
      "start_time": "19:00:00", "decided_at": "2026-09-19 08:12:00" }
  ],
  "counts": { "open": 1, "pending": 1, "rejected": 1 }
}
```

Ohne verknüpftes Mitglied:
```json
{ "member": false, "items": [], "counts": { "open": 0, "pending": 0, "rejected": 0 } }
```

Genutzt von der Karte „Offene Punkte" im Dashboard (Bereich „Mein Profil") und vom Block oben
im Tab „Erfassen" der Check-in-App (FI-17).

---

## Systemeinstellungen (settings)

### Einstellungen abrufen
**Endpoint:** `GET /api.php?resource=settings`

**Berechtigung:** Admin

**Response:**
```json
{
  "settings": [
    {
      "setting_key": "org_name",
      "setting_value": "Mein Verein"
    }
  ]
}
```

---

### Client-Einstellungen (seit 1.2.4)
**Endpoint:** `GET /api.php?resource=settings&scope=client`

Liefert eine feste Auswahl an Einstellungen an **jede angemeldete Rolle**, nicht nur an
Administratoren. Die Liste steht als Whitelist im Handler und umfasst derzeit
`checkin_auto_create_appointment`, `checkin_tolerance_hours` und `station_pin_min_length`
(seit 1.3.0). `station_pin_enabled` steht seit OI-62 in `me` (`features.station_pin`).

Ohne `scope=client` bleibt die Ressource Administratoren vorbehalten.

**Berechtigung:** jede angemeldete Rolle

**Response:**
```json
{
  "settings": {
    "checkin_auto_create_appointment": "1",
    "checkin_tolerance_hours": "2",
    "station_pin_min_length": "4"
  }
}
```

---

### Einstellung aktualisieren
**Endpoint:** `PUT /api.php?resource=settings`

**Berechtigung:** Admin

**Request:**
```json
{
  "setting_key": "org_name",
  "setting_value": "Neuer Vereinsname"
}
```

**`response_deadline_hours` (seit 1.7.0):** Vorgabe 24, zulässig eine ganze Zahl (auch als
getrimmter String) von 0 bis 720, sonst `400`. Gilt als globale Frist für Terminarten ohne eigene.

**`subgroup_label` (seit 1.8.0):** Die Bezeichnung der Untergruppen (z. B. „Register",
„Mannschaft") in Überschriften, Umschalter und Verwaltung. Wird beim Speichern normalisiert:
getrimmt, Steuerzeichen entfernt. Ein leerer oder nur aus Leerraum bestehender Wert ergibt die
Vorgabe `Untergruppe`. Länger als 30 Zeichen (nach dem Trimmen) wird mit `400`
(`{"message": "Die Bezeichnung darf höchstens 30 Zeichen haben"}`) abgewiesen.

**`holiday_region` (seit 1.11.0, FI-16):** Das Bundesland für die Berechnung der Feiertage
(Ressource [`holidays`](#feiertage-holidays) und die Vorschau von
[`appointment_series`](#terminserien-appointment_series)). Zulässig: leerer String (= nur
bundesweite Feiertage) oder eines der 16 Länderkürzel (`BW`, `BY`, `BE`, `BB`, `HB`, `HH`, `HE`,
`MV`, `NI`, `NW`, `RP`, `SL`, `SN`, `ST`, `SH`, `TH`). Alles andere `400 {"message": "Unbekanntes
Bundesland"}`.

---

### SMTP-Konfiguration
**Endpoint:** `POST /api.php?resource=settings`

**Berechtigung:** Admin

**Request (Konfiguration speichern):**
```json
{
  "action": "save_smtp_config",
  "config": {
    "smtp_host": "mail.example.com",
    "smtp_port": 587,
    "smtp_encryption": "tls",
    "smtp_username": "noreply@example.com",
    "smtp_password": "password123",
    "smtp_from_email": "noreply@example.com",
    "smtp_from_name": "Vereinsname"
  }
}
```

**Request (Test-Mail senden):**
```json
{
  "action": "test_mail",
  "recipient": "test@example.com"
}
```

---

## Datenlöschung (cleanup)

### Bestand nach Fristen bereinigen
**Endpoint:** `POST /api.php?resource=cleanup`

**Berechtigung:** Admin

Löscht endgültig. Es gibt keinen Rückgängig-Pfad und keinen Probelauf.

Drei getrennte Fristen, weil die Tabellen unterschiedlich lange gebraucht
werden. Jede Frist ist eine **ganze Zahl ab 1**; fehlt ein Feld, gilt die
gleichnamige Einstellung aus `system_settings`, sonst die Vorgabe.

| Feld | Einstellung | Vorgabe | Wirkung |
|---|---|---|---|
| `years` | `cleanup_years_records` | 3 | `records` (nach `arrival_time`), `exceptions` (nach `created_at`) und `appointment_responses` (nach dem Termindatum, seit 1.7.0) werden gelöscht |
| `years_worktime` | `cleanup_years_worktime` | 3 | `work_sessions` (nach `start_time`) und deren `work_session_log`-Einträge werden gelöscht |
| `years_audit` | `cleanup_years_audit` | 1 | Verwaiste `work_session_log`-Einträge (nach `changed_at`) werden **anonymisiert** |

**Laufende Sitzungen** (`end_time IS NULL`) fallen nie in die Frist — eine seit
Jahren offene Sitzung ist ein Fehlerfall, kein Löschfall.

**Verwaiste Einträge** der Änderungshistorie werden nicht gelöscht, sondern
anonymisiert: `changes` und `changed_by` werden auf `NULL` gesetzt, die Zeile
bleibt mit `session_id`, `action` und `changed_at` bestehen. Die Auditspur soll
weiterhin belegen, dass an dieser Stelle etwas geschah — ohne Personenbezug.
Siehe `DATENSCHUTZ.md` 10.4.

Alle Schritte laufen in **einer Transaktion**.

**Request:**
```json
{
  "years": 3,
  "years_worktime": 3,
  "years_audit": 1
}
```

**Response (200):**
```json
{
  "message": "Cleanup completed",
  "cutoff_date": "2023-09-04",
  "cutoff_date_worktime": "2023-09-04",
  "cutoff_date_audit": "2025-09-04",
  "deleted_records": 128,
  "deleted_exceptions": 4,
  "deleted_appointment_responses": 17,
  "deleted_work_sessions": 31,
  "deleted_work_session_log": 76,
  "anonymized_work_session_log": 12
}
```

**Response (400):** Eine Frist ist keine ganze Zahl ab 1.
```json
{
  "message": "Invalid retention period",
  "field": "years_worktime",
  "hint": "Whole number of years, at least 1"
}
```

---

## Logo-Upload

### Logo hochladen
**Endpoint:** `POST /api.php?resource=upload-logo`

**Berechtigung:** Admin

**Content-Type:** `multipart/form-data`

**Form-Data:**
- `logo`: Bild-Datei (PNG, JPEG oder SVG, max. 500 KB)
- `csrf_token`: CSRF-Token

**Response:** Feld heißt `path`, nicht `logo_url`, und trägt keinen führenden Schrägstrich:
```json
{
  "success": true,
  "path": "uploads/logo_1a2b3c4d.png"
}
```

---

## Anwesenheitsliste

**Abschaltbar** (seit OI-62, Etappe 2): Bei `attendance_enabled = 0` — oder abgeschalteter Terminplanung, die sie voraussetzt — antwortet die Ressource `403 FEATURE_DISABLED` mit `"feature": "attendance"`.

### Anwesenheitsliste für Termin
**Endpoint:** `GET /api.php?resource=attendance_list&appointment_id=10`

Wer erwartet ist und unter welcher Gruppe oder welchem Register er erscheint, richtet sich
(noch unveröffentlicht, OI-115) nach der Gruppenzugehörigkeit am **Termindatum**: Ein Mitglied, das
nach dem Termin die Gruppe gewechselt hat, steht weiter unter der alten. Dasselbe gilt für die
Namensliste des Rückmeldedialogs (`appointment_responses`) zu einem vergangenen Termin.

**Response:**
```json
{
  "appointment": {
    "appointment_id": 10,
    "title": "Probe",
    "type_id": 1,
    "series_id": null,
    "is_detached": 0,
    "description": null,
    "location": null,
    "date": "2024-03-15",
    "start_time": "19:00:00",
    "end_time": null,
    "created_by": 1,
    "created_at": "2024-03-01 10:00:00",
    "is_auto_created": 0,
    "type_name": "Probe",
    "color": "#1F5FBF",
    "group_ids": "1,2",
    "appointment_started": 1
  },
  "members": [
    {
      "member_id": 5,
      "name": "Max",
      "surname": "Mustermann",
      "member_number": "M005",
      "record_id": null,
      "arrival_time": null,
      "checkin_source": null,
      "status": null,
      "groups":    [{ "group_id": 1, "group_name": "Aktive",     "sort_order": 0 }],
      "subgroups": [{ "group_id": 9, "group_name": "Klarinette", "sort_order": 20 }],
      "pending_exceptions": [{ "exception_id": 2235, "exception_type": "absence",
                               "reason": "Familienfeier", "requested_arrival_time": null }],
      "appointment_started": 1
    }
  ],
  "self_approval_blocked": true
}
```

**Feld `self_approval_blocked` (seit 1.13.0, OI-87):** `true`, wenn neben dem aufrufenden Konto
mindestens ein weiteres aktives Verwalterkonto existiert. Nur dann weist der Server die
Genehmigung des **eigenen** Antrags mit `403` ab (siehe
[Ausnahmen](#ausnahme-genehmigen--ablehnen)). In einem Verein mit einem einzigen Verwalter steht
hier `false`, und er darf seinen Antrag selbst bescheiden — sonst bliebe er liegen. Die
Check-in-App sperrt ihre Knöpfe nach diesem Flag, statt eine eigene Regel zu führen.

`group_ids` am Termin sind die Gruppen-IDs seiner Terminart, kommagetrennt. `record_id`,
`arrival_time`, `checkin_source` und `status` (`present`/`excused`) bleiben `null`, solange
für das Mitglied noch kein Anwesenheitseintrag zu diesem Termin vorliegt.

**Seit 1.8.0** treten je Mitglied zwei strukturierte Listen an die Stelle der früheren
Zeichenkette `groups`:
- `groups`: die Gruppen des Mitglieds, die zur Terminart gehören **und nicht als Untergruppe
  markiert sind**. Vor 1.9.0 enthielt diese Liste auch Terminart-Gruppen, die zugleich als
  Untergruppe markiert waren — eine Terminart mit direkt zugeordnetem Register führte so zu
  einer doppelten Erwartung desselben Mitglieds (einmal über `groups`, einmal über `subgroups`).
- `subgroups`: die als Untergruppe markierten Gruppen des Mitglieds (z. B. das Register). Bis
  1.19.0 **alle**, unabhängig vom Termin; **noch unveröffentlicht** nur die, die selbst der
  Terminart zugeordnet sind oder von deren Gruppen (`parent_group_ids` bei `member_groups`)
  mindestens eine es ist. Ein Register ohne Gruppe erscheint damit nur noch auf Listen, deren
  Terminart es direkt zugeordnet ist (etwa die Registerprobe).

Die beiden Listen sind seit 1.9.0 überschneidungsfrei: eine als Untergruppe markierte Gruppe
steht nie in `groups`, auch wenn sie zur Terminart gehört. Beide Listen sind nach `sort_order`,
bei Gleichstand nach `group_name` sortiert.

**Seit 1.12.0** trägt jedes Mitglied `pending_exceptions`: die **offenen** Anträge (`status = pending`)
zu diesem Termin, sortiert nach Anlage, sonst ein leeres Array. Genehmigte zeigen sich im `status`
des Eintrags (`excused` bzw. die beantragte Ankunft), abgelehnte fehlen. Die Check-in-App lässt Admin
und Manager sie damit in der Liste bescheiden, über `PUT exceptions` mit `status`. Den eigenen Antrag
entscheidet die App dort nicht, dafür bleibt das Dashboard.

**Feld `appointment_started` (OI-89, unveröffentlicht):** `1`, sobald das Check-in-Fenster des
Termins offen ist — Startzeit minus `checkin_tolerance_hours`, gemessen an der Uhr der Datenbank —,
sonst `0`. Es steht am Termin und, gleichlautend, an jedem Mitglied. Ein Mitglied ohne Eintrag
ist vor diesem Zeitpunkt „kommend“, nicht „fehlend“. Dieselbe Grenze gilt für die Zahlen an
`GET appointments` mit `include=attendance` und für Statistik, Pünktlichkeit und Anwesenheitsbericht.

> Bis 1.8.0 zeigte dieser Abschnitt eine Antwort mit einem `attendance`-Array und Feldern
> `member_name`/`appointment_date`/`group_name`, die der Server so nie geliefert hat — geliefert
> wurde und wird ein `members`-Array mit `name`/`surname`/`date`. Korrigiert am 2026-09-16.

### Anwesenheitsliste für Mitglied
**Endpoint:** `GET /api.php?resource=attendance_list&member_id=10`

**Query-Parameter:** 
- `year`: Jahr (Standard: Aktuelles Jahr)

**Response:**
```json
{
  "member": {
    "member_id": 5,
    "name": "Max",
    "surname": "Mustermann",
    "member_number": "M005",
    "groups": "Aktive, Klarinette",
    "group_ids": "1,9"
  },
  "year": "2024",
  "appointments": [
    {
      "appointment_id": 10,
      "title": "Probe",
      "date": "2024-03-15",
      "start_time": "19:00:00",
      "description": null,
      "type_id": 1,
      "type_name": "Probe",
      "color": "#1F5FBF",
      "record_id": 42,
      "arrival_time": "2024-03-15 19:05:00",
      "checkin_source": "admin",
      "status": "present",
      "member_was_active": 1,
      "appointment_started": 1
    },
    ...
  ]
}
```

Die Liste enthält die Termine, zu denen das Mitglied am Termindatum über eine Gruppe erwartet
war — auch Termine **ehemaliger** Gruppen und auch dann, wenn es heute in keiner Gruppe mehr
steht (noch unveröffentlicht, OI-115).

`member.groups` bleibt hier die kommagetrennte Zeichenkette aller Gruppen des Mitglieds — diese
Ansicht wurde von der Untergruppen-Gliederung (1.8.0) nicht angefasst, da sie zum Ausfüllen
einer Mitgliedskarte dient, nicht zum Gliedern einer Liste. `member_was_active` zeigt, ob das
Mitglied am Termindatum aktiv war (siehe `membership_dates`). `appointment_started` folgt derselben
Regel wie in der Anwesenheitsliste für einen Termin: Die Liste enthält alle Termine des Jahres,
auch kommende, und das Dashboard trennt sie über dieses Feld ab.

> Bis 1.8.0 zeigte dieser Abschnitt eine Antwort mit dem Schlüssel `member_id` statt `member`
> und einem `attendance`-Array statt `appointments`, mit Feldern (`member_name`,
> `appointment_date`), die der Server so nie geliefert hat. Korrigiert am 2026-09-16.

---

## Verfügbare Jahre

### Jahre mit Daten abrufen
**Endpoint:** `GET /api.php?resource=available_years`

**Response:** ein **nacktes Array**, kein `{"years": …}`-Umschlag — absteigend sortiert
(Jahre von `appointments.date`, seit OI-62 Etappe 2 zusätzlich die Jahre von
`work_sessions.start_time`, solange die Zeiterfassung an ist; das laufende Jahr ist immer
dabei; neuestes zuerst):
```json
[2026, 2025]
```

---

## Mitgliedschaftszeiträume (membership_dates)

**Wann ein Mitglied an einem Tag aktiv ist (seit OI-130):** `members.active = 1`, der Tag liegt
in **keinem** Zeitraum mit `status: "inactive"`, und — sofern das Mitglied Zeiträume mit
`status: "active"` hat — in einem davon. Ohne aktive Zeiträume gilt das Mitglied außerhalb der
inaktiven als aktiv, ohne jeden Zeitraum allein über `active`. Ein inaktiver Zeitraum hat damit
Vorrang: „ab 01.10. inaktiv“ (offenes Ende) beendet die Aktivität am 01.10., ein inaktiver
Zeitraum innerhalb eines aktiven unterbricht ihn. Bis dahin wurde `status` nirgends ausgewertet,
jeder Zeitraum wirkte wie ein aktiver. Dieselbe Regel gilt in Mitgliederliste, Statistik,
Anwesenheitsliste, Kiosk, `auto_checkin`, Terminrückmeldungen und Kalender-Abo
(`getMemberActivityWhere()`); „im Jahr aktiv“ heißt: an mindestens einem Tag des Jahres.

### Zeiträume abrufen
**Endpoint:** `GET /api.php?resource=membership_dates`

**Berechtigung:** Admin/Manager

**Query-Parameter:**
- `member_id`: Filter nach Mitglied

**Response:**
```json
[
  {
    "membership_date_id": 1,
    "member_id": 5,
    "start_date": "2020-01-01",
    "end_date": null,
    "status": "active",
    "created_at": "2024-01-01 12:00:00",
    "name": "Max",
    "surname": "Mustermann"
  }
]
```

---

### Zeitraum erstellen
**Endpoint:** `POST /api.php?resource=membership_dates`

**Berechtigung:** Admin/Manager

**Request:**
```json
{
  "member_id": 5,
  "start_date": "2024-01-01",
  "end_date": null,
  "status": "active"
}
```

---

### Zeitraum aktualisieren
**Endpoint:** `PUT /api.php?resource=membership_dates&id=1`

**Berechtigung:** Admin/Manager

**Felder:** `start_date`, `end_date`, `status`

**`PUT` ist eine Teiländerung, keine Vollersetzung.** Geschrieben wird nur, was im Request steht.
Ein ausdrückliches `end_date: null` ist dagegen eine Angabe und öffnet den Zeitraum wieder. Ein
`PUT` auf eine unbekannte `id` ergibt `404`.

**Bis einschließlich 1.9.0 war dies eine Vollersetzung:** `start_date` wurde bedingungslos
gelesen, und ohne `status` fiel der Zeitraum auf `active` zurück — wer nur das Enddatum
nachtrug, führte einen beendeten Zeitraum danach wieder als laufend (OI-69).

---

### Zeitraum löschen
**Endpoint:** `DELETE /api.php?resource=membership_dates&id=1`

**Berechtigung:** Admin/Manager

**Seit 1.9.1:** Fehlt `id`, antwortet der Endpunkt mit `400 {"message": "id ist erforderlich"}`;
trifft `id` keinen Datensatz, mit `404`. Zuvor meldete beides `200` (OI-56).

---

## Terminabstimmung (polls)

Seit FI-26. Abschaltbar über `polls_enabled` (Standard **aus**, setzt die Terminplanung voraus;
aus: `403 FEATURE_DISABLED`). **Berechtigung:** Admin und Manager, Session oder Bearer-Token;
andere Rollen `403`. Die öffentliche Abstimmungsseite ist eine eigene Ressource.

**Demo-Betrieb:** `POST`, `PUT` und `DELETE` sperrt der Wächter (`403`, `"demo": true`), `GET`
bleibt lesbar — Abstimmungslinks würden sonst unter der Projektdomain verbreitet.

Alle Antworten tragen `success`; Fehler `{"success": false, "message": "…"}`.

### Abstimmungen auflisten

`GET ?resource=polls`

```json
{
  "success": true,
  "data": {
    "polls": [
      {
        "id": 7,
        "title": "Probenwochenende",
        "mode": "joint",
        "status": "open",
        "state": "open",
        "expires_at": "2031-06-11 22:00:00",
        "created_at": "2026-12-01 09:15:00",
        "creator_name": "Erika Muster",
        "votes": 12
      }
    ],
    "groups": [{ "id": 3, "name": "Klarinetten", "is_subgroup": true }],
    "types": [{ "id": 2, "name": "Probe", "group_ids": [3, 4] }]
  }
}
```

`status` ist der gespeicherte Zustand (`open`, `closed`), `state` der abgeleitete (`open`,
`ended` = Ablauf überschritten und noch nicht abgeschlossen, `closed`). `expires_at` und
`created_at` sind UTC. `votes` zählt Stimmen (bei `per_group` eine je Mitglied und Gruppe).
`groups` und `types` füllen die Auswahl beim Anlegen; `groups` ist nach `sort_order` und Name
sortiert, `is_subgroup` markiert Untergruppen (z. B. Register) für die getrennte Auswahl.

### Abstimmung abrufen

`GET ?resource=polls&id=7` — `404`, wenn es sie nicht gibt.

```json
{
  "success": true,
  "data": {
    "id": 7,
    "title": "Probenwochenende",
    "description": "Wann passt es?",
    "mode": "joint",
    "type_id": 2,
    "visibility": "none",
    "token": "3f2a…e9",
    "expires_at": "2031-06-11 22:00:00",
    "deadline": "2031-06-12 00:00",
    "deadline_is_default": true,
    "status": "open",
    "revision": "9c1b…d4",
    "state": "open",
    "options": [
      { "id": 21, "date": "2031-06-12", "start_time": null, "end_time": null },
      { "id": 22, "date": "2031-06-14", "start_time": "19:30", "end_time": "21:00" }
    ],
    "groups": [
      {
        "id": 3,
        "name": "Klarinetten",
        "members": [
          { "member_id": 41, "name": "Erika", "surname": "Muster", "choices": [21] },
          { "member_id": 42, "name": "Max", "surname": "Beispiel", "choices": null }
        ]
      }
    ],
    "members": [
      {
        "member_id": 41, "name": "Erika", "surname": "Muster", "choices": [21],
        "groups": [{ "group_id": 3, "group_name": "Klarinetten", "sort_order": 0 }],
        "subgroups": []
      }
    ],
    "appointments": [{ "appointment_id": 310, "group_id": null, "option_id": 22 }],
    "share": {
      "text": "Abstimmung: Probenwochenende\nBitte bis einschließlich Mi, 11.06. abstimmen:\nhttps://verein.example/abstimmung.html#3f2a…e9",
      "url": "https://verein.example/abstimmung.html#3f2a…e9"
    }
  }
}
```

`share` (**noch unveröffentlicht, FI-28**) steht nur bei `state = "open"`: ein fertiger Text für
den Gruppenchat mit Titel, Frist und dem öffentlichen Link (`url`). Eine Frist um 00:00 Uhr
erscheint als „bis einschließlich“ Vortag, jede andere wörtlich mit Uhrzeit. Die Liste
(`GET polls` ohne `id`) trägt kein `share`.

`token` ist der Zugang der öffentlichen Seite (32 Hex-Zeichen). `deadline` ist die Frist in
Ortszeit (Europe/Berlin, `JJJJ-MM-TT HH:MM`, dieselbe Zeit wie `expires_at`), `deadline_is_default`
sagt, ob sie der Standard ist (dann folgt sie beim Bearbeiten den Vorschlägen) oder gewählt wurde.
`groups[].members` sind die heute
zugeordneten, aktiven Mitglieder der Gruppe; `choices` ist die Liste der angekreuzten
`option_id`, `null` heißt: keine Stimme (`[]` = abgestimmt, aber nichts angekreuzt). Die
Gruppenbezeichnung ist die beim Anlegen eingefrorene. `appointments` nennt die beim Abschluss
entstandenen Termine. Nur bei `joint` kommt `members` hinzu: alle Teilnahmeberechtigten, jedes
Mitglied einmal, mit `groups` und `subgroups` in der Form der Anwesenheitsliste (Gliederung nach
Gruppe bzw. Untergruppe); bei `per_group` fehlt der Schlüssel. `revision` ändert sich mit Titel, Beschreibung, Zwischenständen,
Vorschlägen und Gruppen.

### Abstimmung anlegen

`POST ?resource=polls`

```json
{
  "title": "Probenwochenende",
  "description": "Wann passt es?",
  "options": [
    { "date": "2031-06-12" },
    { "date": "2031-06-14", "start_time": "19:30", "end_time": "21:00" }
  ],
  "mode": "joint",
  "type_id": 2,
  "visibility": "none"
}
```

| Feld | Regel |
|---|---|
| `title` | Pflicht, höchstens 120 Zeichen |
| `description` | optional, höchstens 2000 Zeichen |
| `options` | 1 bis 50 Vorschläge `{date, start_time?, end_time?}`; Zeiten `HH:MM`, Ende nicht vor Beginn, keine Dubletten; gespeichert nach Datum und Zeit sortiert |
| `mode` | `joint` (eine Terminart, ihre Gruppen werden eingefroren) oder `per_group` |
| `type_id` | bei `joint` Pflicht; Terminart ohne Gruppen `400` |
| `group_ids` | bei `per_group` Pflicht, mindestens eine vorhandene Gruppe |
| `visibility` | `none` (Standard) oder `counts` (öffentliche Seite zeigt Zahlen) |
| `deadline` | optional: Frist zum Abstimmen als `JJJJ-MM-TT HH:MM` (`T` statt Leerzeichen geht auch), Ortszeit Europe/Berlin. Muss in der Zukunft liegen und darf nicht nach dem ersten Vorschlag liegen (Beginn, ohne Uhrzeit Ende des Tages). Fehlt sie oder ist sie leer (`null`, `""`): Standard |

Antwort `201`: `{"success": true, "id": 7, "token": "3f2a…e9"}`. **Standardfrist** ist Mitternacht
(Europe/Berlin) zu Beginn des ersten Vorschlagstages, also das Ende des Vortags. Liegt die schon
hinter uns (erster Vorschlag heute), gilt der Beginn des ersten Vorschlags, ohne Uhrzeit das Ende
dieses Tages. Liegt auch das in der Vergangenheit, `400`. Bis 1.24.0 war der Ablauf Mitternacht nach
dem **letzten** Vorschlagstag; bestehende Abstimmungen behalten ihren Wert. `400` bei jeder
Verletzung, mit deutscher Meldung.

### Abstimmung bearbeiten

`PUT ?resource=polls&id=7` — Rumpf wie beim Anlegen **plus** `revision` aus dem Abruf.
Antwort `200 {"success": true}`; Token und Link bleiben. Ersetzt Vorschläge und Gruppen.

- `400` ohne `revision` oder bei ungültigen Angaben (auch `deadline`; ohne `deadline` wird die Standardfrist nach den neuen Vorschlägen neu berechnet)
- `409` mit `code: "POLL_LOCKED"`, sobald eine Stimme vorliegt oder die Abstimmung abgeschlossen ist
- `409` mit `code: "REVISION_MISMATCH"` und `reload: true`, wenn sie sich inzwischen geändert hat
- `404` bei unbekannter id

### Frist ändern

`POST ?resource=polls&id=7` mit `{"action": "deadline", "deadline": "2031-06-12 12:00"}`

Ändert nur die Frist, **auch nach der ersten Stimme** (Verlängern, Verkürzen) — im Gegensatz zu
`PUT`, das dann `POLL_LOCKED` meldet. Die `revision` bleibt gleich, wartende Abstimmende müssen
nichts neu laden. Regeln und Standard wie beim Anlegen; `deadline` leer oder `null` setzt auf den
Standard zurück. Eine beendete, noch nicht abgeschlossene Abstimmung ist mit einer Frist in der
Zukunft wieder offen.

Antwort `200`: `{"success": true, "expires_at": "2031-06-12 10:00:00"}` (UTC).
`400` bei ungültiger Frist, `409` mit `code: "POLL_CLOSED"` bei abgeschlossener Abstimmung,
`404` bei unbekannter id.

### Abstimmung löschen

`DELETE ?resource=polls&id=7` — `200 {"success": true}`. Stimmen und Vorschläge werden mit
gelöscht, die aus der Abstimmung entstandenen Termine bleiben. `404` bei unbekannter id.

### Abschluss vorab prüfen (Vorschau)

`GET ?resource=polls&id=7&preview=close&items=<JSON>` — schreibt nichts. `items` ist eine
JSON-Liste wie beim Abschluss, je Eintrag `{group_id, option_id, type_id, start_time?}`;
bei `per_group` darf `type_id` fehlen (dann zählen die Erwarteten einer Terminart, die genau
diese Gruppe hätte).

```json
{
  "success": true,
  "data": { "items": [ {
    "group_id": null, "option_id": 41, "type_id": 2,
    "type_choices": [ { "id": 2, "name": "Probe" } ],
    "expected_yes": [ { "member_id": 5, "name": "Anna", "surname": "Muster" } ],
    "not_expected": [ { "member_id": 9, "name": "Ben", "surname": "Beispiel" } ],
    "conflicts": [],
    "responses_possible": true,
    "needs_start_time": false
  } ] }
}
```

- `type_choices`: bei `joint` die Terminart der Abstimmung, bei `per_group` nur Terminarten,
  deren Gruppen **genau** diese eine Gruppe sind (leer: beim Abschluss `new_type` anlegen)
- `expected_yes`: hat den Vorschlag angekreuzt (bei `per_group` nur in dieser Gruppe) und wird
  von der Terminart am Termindatum erwartet — wird mit `take_responses` zur Zusage
- `not_expected`: hat angekreuzt, wird aber nicht erwartet — bekommt keine Zusage
- `conflicts`: Dubletten wie bei `POST appointments` (`message`, `conflict`, `hint`); `null`,
  solange der Beginn fehlt
- `responses_possible`: die Terminart erlaubt Rückmeldungen (ohne `type_id`: `true`, die neue
  Terminart entstünde mit Rückmeldung)
- `needs_start_time`: der Vorschlag hat keine Uhrzeit und `start_time` fehlt

`400` bei ungültigen Einträgen (Regeln wie beim Abschluss), `409` mit `code: "POLL_CLOSED"`
bei abgeschlossener Abstimmung, `404` bei unbekannter id.

### Abstimmung abschließen

`POST ?resource=polls&id=7`

```json
{
  "action": "close",
  "take_responses": false,
  "items": [
    { "group_id": 3, "option_id": 41, "type_id": 8, "title": "Registerprobe Klarinette", "location": "Saal" },
    { "group_id": 4, "option_id": 40, "new_type": { "type_name": "Registerprobe Flöte" },
      "title": "Registerprobe Flöte", "start_time": "18:30" }
  ]
}
```

| Feld | Regel |
|---|---|
| `action` | `close`; andere Werte `400` |
| `take_responses` | optional, Standard `false`: Ankreuzer des gewählten Vorschlags, die von der Terminart erwartet werden, bekommen `status = "yes"` in `appointment_responses`; sonst entsteht keine Zeile. Erlaubt die gewählte Terminart keine Rückmeldung: `400` |
| `items` | `joint`: genau ein Eintrag mit `group_id: null` und der Terminart der Abstimmung (`type_id` darf fehlen). `per_group`: höchstens ein Eintrag je Gruppe der Abstimmung, ausgelassene Gruppen bekommen keinen Termin |
| `option_id` | ein Vorschlag dieser Abstimmung; Datum, Beginn und Ende kommen aus ihm |
| `type_id` / `new_type` | bei `per_group` genau eines: `type_id` aus den `type_choices` der Vorschau, sonst `400`; `new_type: {type_name}` (1–100 Zeichen) legt eine Terminart mit genau dieser Gruppe an, Rückmeldung nach `take_responses`, übrige Werte Standard. `new_type` nur für Admins, sonst `403` (wie `POST appointment_types`) |
| `start_time` | nur wirksam, wenn der Vorschlag keine Uhrzeit hat — dann Pflicht (`400`) |
| `title` | wie bei `POST appointments`; fehlt er, gilt der Titel der Abstimmung (bei `per_group` plus Gruppenname) |
| `location` | optional |

Antwort `201`: `{"success": true, "appointments": [{"appointment_id": 120, "group_id": 3}, …]}`.
Die Abstimmung ist danach abgeschlossen (`status: "closed"`, `closed_at`): Stimmen `410`,
`PUT` `409`.

Alles geschieht in einer Transaktion — bei jedem Fehler entsteht nichts, auch keine neue
Terminart:

- `409` mit `code: "APPOINTMENT_CONFLICT"` und `conflicts: [{group_id, option_id, message, conflict, hint}]`,
  wenn ein Termin dieser Art im Toleranzfenster existiert
- `409` mit `code: "POLL_CLOSED"`, wenn die Abstimmung schon abgeschlossen ist
- `400` bei ungültigen Angaben, `403` bei `new_type` ohne Admin-Rolle, `404` bei unbekannter id

---

## Terminabstimmung öffentlich (poll_public)

Seit FI-26. Die Seite, die Mitglieder über den Abstimmungslink öffnen — **ohne Anmeldung**, das
32-stellige Token (Hex) der Abstimmung ist der Zugang. Nur `POST` mit `Content-Type: application/json`,
Rumpf höchstens 16 KiB, Antworten mit `Cache-Control: no-store`. Ist `polls_enabled` aus, ein Token
unbekannt oder ungültig, antwortet jeder Aufruf `404` (nicht `FEATURE_DISABLED`). Die Antworten
enthalten nie Namen von Mitgliedern. **Demo-Betrieb:** `action: read` geht durch (die Seite zeigt die
Beispiele der Demo), `action: vote` sperrt der Wächter (`403`, `"demo": true`); ein Aufruf ohne lesbare
Aktion ebenfalls.

Alle Antworten tragen `success`; Fehler `{"success": false, "message": "…"}`.

### Abstimmung lesen

`POST ?resource=poll_public` mit `{"action": "read", "token": "…"}`

```json
{
  "success": true,
  "data": {
    "title": "Probenwochenende",
    "description": "Wann passt es?",
    "revision": "9c1f…",
    "state": "open",
    "options": [
      {"option_id": 41, "date": "2031-06-12", "start_time": null, "end_time": null},
      {"option_id": 42, "date": "2031-06-14", "start_time": "19:30", "end_time": "21:00"}
    ],
    "groups": [{"id": 3, "name": "Register Flöten"}],
    "group_label": "Gruppe",
    "demo": false
  }
}
```

`group_label` beschriftet die Gruppenauswahl: die Bezeichnung der Untergruppen (Einstellung
`subgroup_label`, z. B. „Register“), wenn alle Gruppen der Abstimmung Untergruppen sind, sonst
„Gruppe“. `demo` ist nur auf einer Demo-Installation `true`; die Seite zeigt dann einen Hinweis und
sperrt das Formular.

`410`, wenn die Abstimmung abgelaufen oder abgeschlossen ist.

### Abstimmen

`POST ?resource=poll_public` mit

```json
{"action": "vote", "token": "…", "revision": "9c1f…", "group_id": 3,
 "first_name": "Anna", "last_name": "Muster", "choices": [41, 42]}
```

`choices` sind die `option_id` der passenden Vorschläge (leer erlaubt, keine Dubletten). Das
Mitglied wird über Vor- und Nachname in der gewählten Gruppe gefunden (Groß-/Kleinschreibung und
Leerraum egal). Eine erneute Stimme desselben Mitglieds **ersetzt** die alte; bei „je Gruppe“
zählt sie je Gruppe getrennt.

- `201 {"success": true}`; bei Sichtbarkeit `counts` zusätzlich `"counts": {"41": 3, "42": 5}` —
  Stimmen je Vorschlag der eigenen Gruppe (je Gruppe) bzw. aller (gemeinsam)
- `400` bei ungültigen `choices`
- `404` bei unbekanntem Token oder ausgeschalteter Funktion
- `409` mit `reload: true`, wenn die Abstimmung seit dem Laden geändert wurde (`revision` weicht ab)
- `410` bei abgelaufener oder abgeschlossener Abstimmung
- `422`, wenn Name und Gruppe keinem Mitglied eindeutig zugeordnet werden können
- `429` mit `Retry-After: 60` ab 30 Stimmen je Minute und Adresse

---

## Terminabstimmung für Mitglieder (my_polls)

Seit FI-26 (Check-in-App). Angemeldete Mitglieder sehen die offenen Abstimmungen ihrer Gruppen und
stimmen ohne Namenseingabe ab. Gilt nur für das **eigene** Mitglied, auch für Admin und Manager.
Abschaltbar über `polls_enabled` (aus: `403` mit `"code": "FEATURE_DISABLED"`). Geräte: `403`.
Ohne verknüpftes Mitglied liefert `GET` eine leere Liste, `POST` antwortet `403`. Antworten tragen
`Cache-Control: no-store`, nie ein Token, nie Namen; Fehler `{"success": false, "message": "…"}`.
**Demo-Betrieb:** `GET` geht durch, `POST` sperrt der Wächter.

### Offene Abstimmungen abrufen

`GET ?resource=my_polls`

```json
{
  "success": true,
  "data": [
    {
      "poll_id": 7,
      "group_id": null,
      "group_name": null,
      "title": "Probenwochenende",
      "description": "Wann passt es?",
      "expires_at": "2031-06-15 00:00:00",
      "revision": "9c1f…",
      "options": [
        {"option_id": 41, "date": "2031-06-12", "start_time": null, "end_time": null},
        {"option_id": 42, "date": "2031-06-14", "start_time": "19:30", "end_time": "21:00"}
      ],
      "my_choices": [41],
      "counts": {"41": 3, "42": 5}
    }
  ]
}
```

Ein Eintrag je Abstimmung; bei „je Gruppe“ einer je Gruppe des Mitglieds (`group_id` und
`group_name` gesetzt, sonst `null`). Berechtigt ist, wer heute aktiv und heute einer Gruppe der
Abstimmung zugeordnet ist. `expires_at` ist UTC. `my_choices` ist `null`, solange das Mitglied
nicht abgestimmt hat (eine Stimme über den Abstimmungslink zählt), sonst die gewählten `option_id`.
`counts` (Stimmen je Vorschlag der eigenen Gruppe bzw. aller) gibt es nur bei Sichtbarkeit
`counts` **und** erst nach eigener Stimme. Abgelaufene und abgeschlossene Abstimmungen fehlen.

### Abstimmen

`POST ?resource=my_polls` mit

```json
{"poll_id": 7, "group_id": null, "revision": "9c1f…", "choices": [41, 42]}
```

`group_id` ist bei „je Gruppe“ die Gruppe des Eintrags, bei gemeinsamen Abstimmungen `null`
(der Server wählt die erste passende Gruppe nach Reihenfolge und ID). Eine erneute Stimme **ersetzt**
die alte; Link- und App-Stimme desselben Mitglieds sind dieselbe Stimme.

- `201 {"success": true}`; bei Sichtbarkeit `counts` zusätzlich `"counts": {"41": 3, "42": 5}`
- `400` bei ungültigem Rumpf oder ungültigen `choices`
- `403`, wenn das Mitglied für diese Abstimmung (bzw. Gruppe) nicht berechtigt ist, oder ohne Mitglied
- `404` bei unbekannter Abstimmung
- `409` mit `reload: true`, wenn die Abstimmung seit dem Laden geändert wurde (`revision` weicht ab)
- `410` bei abgelaufener oder abgeschlossener Abstimmung

---

## Fehlerbehandlung

### Typische Fehler-Responses

**Authentifizierung fehlgeschlagen:**
```json
{
  "message": "Unauthorized"
}
```

**Ungültiger CSRF-Token:**
```json
{
  "message": "Invalid CSRF token"
}
```

**Fehlende Berechtigung:**
```json
{
  "error": "Zugriff verweigert"
}
```

**Rate Limit überschritten:**
```json
{
  "message": "Rate limit exceeded",
  "retry_after": 60
}
```

**Ressource nicht gefunden:**
```json
{
  "message": "Endpoint not found"
}
```

**Funktion abgeschaltet** (seit OI-62):
```json
{
  "message": "Diese Funktion ist abgeschaltet",
  "code": "FEATURE_DISABLED",
  "feature": "worktime"
}
```
Welche Funktionen eingeschaltet sind, meldet `me` im Feld `features`. `feature` nennt den
gefragten Schlüssel, nicht die Voraussetzung: Ein `GET records` bei abgeschalteter
Terminplanung meldet `"feature": "attendance"`. Erreichbar bleibt bei jedem Stand `my_data`
(Auskunft nach DSGVO Art. 15) — Abschalten ist keine Löschung.

---

## Best Practices

### Sicherheit
1. **HTTPS verwenden** in Produktion
2. **API-Tokens sicher aufbewahren** (Umgebungsvariablen)
3. **Token-Ablaufdatum prüfen** vor Verwendung
4. **Rate Limits beachten** bei automatisierten Anfragen

### Performance
1. **Pagination** Erfolgt Client-Seitig
2. **Caching** für statische Daten auf Jahresbasis
3. **Jahr-Filter verwenden** bei Anwesenheitsabfragen
4. **Batch-Operationen** statt Einzelaufrufen

### Fehlerbehandlung
1. **HTTP Status Codes auswerten**
2. **Retry-Logic** bei 429/500 Fehlern
3. **Logging** von API-Fehlern implementieren
4. **Timeout-Handling** (empfohlen: 30s)

---

## Beispiel-Implementierungen

### JavaScript (Fetch)
```javascript
const API_BASE = 'https://your-domain.com/api/api.php';
const API_TOKEN = 'your_api_token_here';

async function getMembers() {
  const response = await fetch(`${API_BASE}?resource=members`, {
    method: 'GET',
    headers: {
      'Authorization': `Bearer ${API_TOKEN}`,
      'Content-Type': 'application/json'
    }
  });
  
  if (!response.ok) {
    throw new Error(`HTTP ${response.status}`);
  }
  
  return await response.json();
}

// member_id/appointment_id werden NICHT mitgeschickt — die Zuordnung läuft
// serverseitig über die TOTP-Auflösung (totp_checkin.php:31-44).
async function checkIn(totpCode) {
  const response = await fetch(`${API_BASE}?resource=totp_checkin`, {
    method: 'POST',
    headers: {
      'Authorization': `Bearer ${API_TOKEN}`,
      'Content-Type': 'application/json'
    },
    body: JSON.stringify({
      totp_code: totpCode,
      source_device: 'web-scanner-1'
    })
  });
  
  return await response.json();
}
```

---

### Python
```python
import requests

API_BASE = 'https://your-domain.com/api/api.php'
API_TOKEN = 'your_api_token_here'

headers = {
    'Authorization': f'Bearer {API_TOKEN}',
    'Content-Type': 'application/json'
}

def get_members():
    response = requests.get(
        f'{API_BASE}?resource=members',
        headers=headers
    )
    response.raise_for_status()
    return response.json()

# member_id/appointment_id werden NICHT mitgeschickt — die Zuordnung läuft
# serverseitig über die TOTP-Auflösung (totp_checkin.php:31-44).
def check_in(totp_code):
    data = {
        'totp_code': totp_code,
        'source_device': 'iot-scanner-1'
    }
    
    response = requests.post(
        f'{API_BASE}?resource=totp_checkin',
        headers=headers,
        json=data
    )
    
    return response.json()
```

---

### Arduino/ESP32
```cpp
#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>

const char* API_BASE = "https://your-domain.com/api/api.php";
const char* API_TOKEN = "your_api_token_here";

// member_id/appointment_id werden NICHT mitgeschickt — die Zuordnung läuft
// serverseitig über die TOTP-Auflösung (totp_checkin.php:31-44).
bool checkIn(String totpCode) {
  HTTPClient http;
  
  String url = String(API_BASE) + "?resource=totp_checkin";
  http.begin(url);
  
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Authorization", "Bearer " + String(API_TOKEN));
  
  StaticJsonDocument<200> doc;
  doc["totp_code"] = totpCode;
  doc["source_device"] = "esp32-scanner-1";
  
  String jsonData;
  serializeJson(doc, jsonData);
  
  int httpCode = http.POST(jsonData);
  
  if (httpCode == 200 || httpCode == 201) {
    String payload = http.getString();
    DynamicJsonDocument response(1024);
    deserializeJson(response, payload);
    
    http.end();
    return response.containsKey("record_id");
  }
  
  http.end();
  return false;
}
```

---

## Support & Lizenz

**GitHub:** https://github.com/mcmaier/EhrenSache

**Lizenz:** AGPL-3.0

**Support:** Issues auf GitHub erstellen
