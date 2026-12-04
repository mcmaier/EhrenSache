# EhrenSache – Testplan (v1.1.x)

## Teststrategie & Vorgehen

**Prioritätenreihenfolge:**
1. Authentifizierung & Session (alles hängt davon ab)
2. Rollenbasierte Zugriffssteuerung (RBAC) – Quer durch alle Features
3. Kernfunktionen: Mitglieder → Termine → Anwesenheitserfassung → Ausnahmen
4. Check-in-Wege (Auto, TOTP)
5. Statistik & Auswertung
6. Import/Export
7. Einstellungen, Geräteverwaltung, Benutzerverwaltung

**Testrollen (Accounts bereitstellen):**
- `admin_test` – Rolle: admin, mit verknüpftem Mitglied
- `manager_test` – Rolle: manager, mit verknüpftem Mitglied
- `user_test` – Rolle: user, mit verknüpftem Mitglied
- `user_nolink` – Rolle: user, **ohne** verknüpftes Mitglied
- `device_totp` – Rolle: device, Typ: totp_location
- `device_auth` – Rolle: device, Typ: auth_device

---

## 1. Installation & Erreichbarkeit

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| SETUP-1 | `GET /api/api.php?resource=ping` vor Installation | HTTP 503, `status: "not_installed"` |
| SETUP-2 | `GET /api/api.php?resource=ping` nach Installation | HTTP 200, `status: "ok"`, Version vorhanden |
| SETUP-3 | Direktzugriff auf `private/` im Browser | HTTP 403 / Forbidden – niemals Dateiinhalt |
| SETUP-4 | Direktzugriff auf `install/` nach Installation | HTTP 403 (via `.htaccess` gesperrt) |
| SETUP-5 | `config.php` im Browser abrufbar | HTTP 403 / Forbidden |

---

## 2. Authentifizierung & Session

### 2.1 Login (Session-basiert – Web)

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| AUTH-1 | Gültige Zugangsdaten | 200, `success: true`, `csrf_token` in Antwort, Session-Cookie gesetzt |
| AUTH-2 | Falsches Passwort | 401, `"Ungültige Anmeldedaten"` |
| AUTH-3 | Unbekannte E-Mail | 401, `"Ungültige Anmeldedaten"` |
| AUTH-4 | Deaktivierter Account (`is_active=0`) | 403, `"Account deaktiviert"` |
| AUTH-5 | Gesperrter Account (`account_status='suspended'`) | 403, `"Account wurde gesperrt"` |
| AUTH-6 | Ausstehender Account (`account_status='pending'`) | 403, `"Account wurde noch nicht aktiviert"` |
| AUTH-7 | 5× falsche Anmeldung in 15 Min. | 429, `"Zu viele Login-Versuche. Bitte versuchen Sie es in 15 Minuten erneut."` |
| AUTH-8 | Login als Device-User (role=device) | Muss fehlschlagen oder eingeschränkten Zugang liefern |

### 2.2 Login (Token-basiert – PWA/API)

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| AUTH-9 | Gültige Zugangsdaten per Token-Login | 200, `api_token` in Antwort |
| AUTH-10 | Abgelaufenes Token | Neues Token wird generiert, `expires_at` auf +1 Jahr |
| AUTH-11 | Bearer Token im Header (`Authorization: Bearer …`) | Authentifizierung erfolgreich |
| AUTH-12 | `X-API-Key` Header | Authentifizierung erfolgreich |
| AUTH-13 | `?api_token=…` Query-Parameter | Authentifizierung erfolgreich (IoT-Geräte) |

### 2.3 Session-Management

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| SESSION-1 | Nach Login: `GET /me` | 200, user_id, email, role, `auth_type: "session"` |
| SESSION-2 | Nach Token-Auth: `GET /me` | 200, zusätzlich member_id, `auth_type: "token"` |
| SESSION-3 | Inaktivität > 30 Min. (Frontend-Timeout) | Redirect zu Login; Session-Warnung erscheint vorher |
| SESSION-4 | Inaktivität > 60 Min. (Server-Session) | 401 `"Session expired due to inactivity"` bei nächstem API-Call |
| SESSION-5 | Logout | Session zerstört; folgende Requests liefern 401 |
| SESSION-6 | POST ohne CSRF-Token (Session-Auth) | 403 `"Invalid CSRF token"` |
| SESSION-7 | DELETE ohne CSRF-Token als Query-Param | 403 `"Invalid CSRF token"` |
| SESSION-8 | Token-Auth: CSRF-Prüfung | Wird übersprungen (CSRF nur für Sessions) |

---

## 3. Rate Limiting

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| RATE-1 | > 150 API-Requests/Minute von gleicher IP | 429, Rate-Limit-Meldung |
| RATE-2 | Request nach Ablauf des Zeitfensters | Normal verarbeitet |

---

## 4. Rollenbasierte Zugriffssteuerung (RBAC)

Diese Tests systematisch mit allen Rollen durchführen:

| ID | Ressource & Methode | admin | manager | user | device |
|----|---------------------|-------|---------|------|--------|
| RBAC-1 | GET /members (alle) | ✓ | ✓ | Nur eigene Daten | 403 |
| RBAC-2 | POST /members | ✓ | ✓ | 403 | 403 |
| RBAC-3 | DELETE /members | ✓ | ✓ | 403 | 403 |
| RBAC-4 | GET /users (Liste) | ✓ | 403 | 403 | 403 |
| RBAC-5 | POST /users | ✓ | 403 | 403 | 403 |
| RBAC-6 | GET /settings | ✓ | 403 | 403 | 403 |
| RBAC-7 | POST /import | ✓ | 403 | 403 | 403 |
| RBAC-8 | GET /export | ✓ | ✓ | 403 | 403 |
| RBAC-9 | GET /statistics | Alle Gruppen | Alle Gruppen | Nur eigene | 403 |
| RBAC-10 | POST /auto_checkin für anderes Mitglied | ✓ | ✓ | 403 (Warnung + eigener Check-in) | ✓ |
| RBAC-11 | DELETE /exceptions (fremde Anfrage) | ✓ | ✓ | 403 | 403 |

---

## 5. Mitgliederverwaltung

### 5.1 Abrufen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| MEM-GET-1 | Admin: alle Mitglieder | Vollständige Liste, inkl. Gruppen |
| MEM-GET-2 | `include_inactive=true` | Inaktive Mitglieder enthalten |
| MEM-GET-3 | Filter `group_id=X` | Nur Mitglieder der Gruppe X |
| MEM-GET-4 | Filter `year=2025` (mit membership_dates) | Nur Mitglieder aktiv in 2025 |
| MEM-GET-5 | Filter `year=2025` (ohne membership_dates) | Alle aktiven Mitglieder |
| MEM-GET-6 | User: `GET /members/{fremde_id}` | 403 Access denied |
| MEM-GET-7 | User: `GET /members/{eigene_mitglied_id}` | Eingeschränkte Daten (Name, Nummer, Gruppen) |
| MEM-GET-8 | User ohne Mitgliedsverknüpfung | Leeres Array |

### 5.2 Erstellen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| MEM-POST-1 | Gültige Pflichtfelder (name, surname) | 201, member_id zurück |
| MEM-POST-2 | Fehlendes `name` | 400 Fehler |
| MEM-POST-3 | Fehlendes `surname` | 400 Fehler |
| MEM-POST-4 | Doppelte Mitgliedsnummer | Erlaubt (kein UNIQUE-Constraint) |

### 5.3 Bearbeiten & Löschen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| MEM-PUT-1 | Name/Vorname ändern | 200, aktualisiert |
| MEM-PUT-2 | `active=0` setzen | 200, Mitglied inaktiv |
| MEM-PUT-3 | Nicht existierende ID | 404 `"Member not found"` |
| MEM-DEL-1 | Mitglied löschen | 200; CASCADE: records, exceptions, membership_dates gelöscht |

### 5.4 Oberfläche (seit 1.9.2)

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| MEM-UI-1 | Mitglieder öffnen | Chip „Aktiv" ist vorgewählt, nur aktive Mitglieder in der Tabelle (seit 1.13.0, siehe CHIP-06) |
| MEM-UI-2 | Chip „Inaktiv" wählen | Nur inaktive Mitglieder in der Tabelle (CHIP-07) |
| MEM-UI-3 | Chip „Alle" wählen | Aktive und inaktive Mitglieder zusammen |
| MEM-UI-4 | Gruppe im Filter wählen | Alle drei Chip-Zähler zählen nur Mitglieder dieser Gruppe — sie folgen der Gruppe, nicht dem gewählten Chip (OI-71) |

---

## 6. Terminverwaltung

### 6.1 Abrufen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| APT-GET-1 | Admin: alle Termine | Vollständige Liste, sortiert nach Datum DESC |
| APT-GET-2 | User: Termine abrufen | Nur Termine der Gruppen, in denen der User Mitglied ist |
| APT-GET-3 | User in keiner Gruppe | Leeres Array |
| APT-GET-4 | Filter `year=2025` | Nur 2025er Termine |
| APT-GET-5 | Filter `year=2025&month=3` | Nur März 2025 |
| APT-GET-6 | Filter `from_date` / `to_date` | Datumsbereich korrekt |
| APT-GET-7 | Filter `type_id=X` | Nur Termine dieses Typs |
| APT-GET-8 | Einzeltermin per ID | Vollständig inkl. type_name, color, description |
| APT-GET-9 | User: `member_id` eines Mitglieds einer fremden Gruppe | Parameter wird ignoriert, nur eigene Gruppen (automatisiert: `appointments_visibility_api.php`) |
| APT-GET-10 | Filter `year` (oder `from_date`/`to_date`) mit `include=attendance`, Zahlen eines vergangenen Termins gegen die Anwesenheitsliste desselben Termins prüfen | Admin/Manager: `attendance` stimmt mit `attendance_list` überein; als Rolle `user` erscheint nur der eigene Status (`own_attendance`), keine Zahlen über andere (automatisiert: `calendar_attendance_api`) |

### 6.2 Erstellen & Bearbeiten

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| APT-POST-1 | Gültig (title, date, start_time) | 201 erstellt |
| APT-POST-2 | Fehlendes `title` | 400 |
| APT-POST-3 | Ungültiges Datumsformat | 400 |
| APT-PUT-1 | `type_id` ändern | 200, Gruppenfilterung aktualisiert |
| APT-DEL-1 | Termin löschen | 200; CASCADE: Records und Exceptions gelöscht |

### 6.3 Filterleiste im Dashboard (seit 1.9.2)

Die Verdrahtung prüft `tests/suites/dashboard_filter_frontend.php` statisch. Hier steht, was
nur im Browser sichtbar wird.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| APT-UI-1 | Terminart wählen | Tabelle, Kalender und Anzeige-Chips „Vergangen"/„Kommend" zeigen denselben Ausschnitt |
| APT-UI-2 | Herkunft „Nur von Hand angelegte" | Automatisch erzeugte Termine verschwinden aus Tabelle und Kalender; Summe mit „Nur automatisch erzeugte" ergibt den Gesamtbestand |
| APT-UI-3 | Mit gesetztem Filter im Kalender vor- und zurückblättern | Filter bleibt, Kalender ist nicht leer |
| APT-UI-4 | Mit gesetztem Filter auf einen Kalendertag klicken | Popup zeigt nur gefilterte Termine |
| APT-UI-5 | Jahr wechseln und zurück | Terminart-Filter bleibt erhalten, Kalender springt ins gewählte Jahr |
| APT-UI-6 | „Filter zurücksetzen" | Beide Auswahlfelder leer, Seite 1, vollständige Liste |
| APT-UI-7 | Als Rolle `user` | Herkunftsfeld unsichtbar; Terminartliste zeigt nur Arten mit mindestens einer eigenen Gruppe |

### 6.4 Ort und Ende (seit 1.10.0)

Automatisiert: `appointment_details_unit`, `appointment_details_api`,
`appointment_details_frontend`, `export_import`.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| APT-DET-1 | Termin mit Ort und Ende anlegen (Dashboard) | Liste zeigt „…, 19:30–22:00" und „📍 Ort"; Kalender-Popup ebenso |
| APT-DET-2 | Ortsfeld antippen | Vorschläge aus bisher verwendeten Orten |
| APT-DET-3 | Ende 01:00 bei Beginn 20:00 | Gespeichert; Anzeige „20:00–01:00" |
| APT-DET-4 | Ende gleich Beginn | Fehlermeldung, nichts gespeichert |
| APT-DET-5 | Termin in der PWA-Terminanlage mit Ort bearbeiten | Felder vorbelegt; Speichern behält beide |
| APT-DET-6 | CSV exportieren, Ort ändern, importieren | Ort übernommen |
| APT-DET-7 | CSV ohne die Spalten end_time/location importieren | Ort und Ende bleiben erhalten |

### 6.5 Sprung zur Anwesenheitsliste (seit 1.14.0)

Automatisiert: `calendar_attendance_frontend`, `module_imports`.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| APT-ANW-1 | Als Admin im Kalender einen vergangenen Tag mit Termin anklicken | Das festgehaltene Popup zeigt neben „Bearbeiten“ den Knopf „Anwesenheit“ |
| APT-ANW-2 | Derselbe Griff bei einem künftigen Termin **außerhalb des Check-in-Fensters** (Beginn später als das eingestellte „Zeitfenster für die Zuordnung“) | Kein Knopf „Anwesenheit“ |
| APT-ANW-3 | „Anwesenheit“ anklicken | Bereich Anwesenheit ist aktiv, der Termin steht im Terminfilter, seine Liste ist sichtbar, der Statusfilter steht auf „Alle“, oben steht „← Zurück zu Termine“ |
| APT-ANW-4 | „← Zurück zu Termine“ nach einem Sprung aus dem **Kalender** | Terminverwaltung, Kalender im Monat des Termins, Ansicht am Kalender |
| APT-ANW-5 | In der Terminliste auf 📋 eines begonnenen Termins, dann zurück | Wie APT-ANW-3; der Rückweg führt an die **Zeile des Termins in der Liste**, der Kalendermonat bleibt unverändert |
| APT-ANW-6 | Sprung auf einen Termin aus einem **anderen Jahr** | Die Jahresauswahl der Anwesenheit zeigt das Jahr des Termins; der Rückweg stellt es wieder her |
| APT-ANW-7 | Nach dem Sprung einen anderen Filter wählen (Mitglied, Terminart, Termin, Zurücksetzen) | Der Rückweg-Knopf verschwindet; ein Wechsel des Status-Chips lässt ihn stehen |
| APT-ANW-8 | Nach dem Sprung den Bereich über die Navigation verlassen und zurückkehren | Rückweg-Knopf ist weg |
| APT-ANW-9 | Nach dem Sprung eine Anwesenheit korrigieren und speichern | Funktioniert wie ohne Sprung; offene Anträge (seit 1.13.0) bleiben sichtbar |
| APT-ANW-10 | Als einfaches Mitglied Kalender und Terminliste ansehen | Weder Knopf noch Zeichen 📋 |
| APT-ANW-11 | Zwei Termine schnell hintereinander anspringen | Es gewinnt der zuletzt geklickte; Liste, Terminfilter und Rückweg gehören zusammen |
| APT-ANW-12 | Termin anlegen, der **in zwei Stunden** beginnt, dann Kalender-Popup und Terminliste ansehen | Knopf „Anwesenheit“ bzw. 📋 ist bereits da — das Check-in-Fenster läuft, es kann schon Erfassungen geben |
| APT-ANW-13 | Popup eines vergangenen Termins festhalten, oben rechts das **Jahr wechseln**, dann „Anwesenheit“ klicken | Der Sprung gelingt; der Termin wird einzeln nachgeladen, keine Meldung „Termin nicht gefunden“ |

**Anwesenheit im Kalender (Schritt 2, seit 1.14.0).** Automatisiert: `calendar_attendance_api`,
`calendar_attendance_frontend`.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| APT-ANW-14 | Als Admin einen vergangenen Tag mit Termin ansehen | Am unteren Rand ein dreifarbiger Balken; die Anteile entsprechen den Zahlen im Popup |
| APT-ANW-15 | Tag mit **mehreren** Terminen | Der Balken zählt alle Termine des Tages zusammen; im Popup steht je Termin eine eigene Zeile |
| APT-ANW-16 | Popup eines begonnenen Termins (überfahren **und** angeklickt) | Zeile „Anwesend … Entschuldigt … Fehlend … von …“, in beiden Fällen |
| APT-ANW-17 | Termin, dessen **Check-in-Fenster noch nicht offen** ist | Kein Balken, keine Zeile. Seit 1.15.0 (OI-89) erscheinen Zahlen und Knopf gemeinsam mit Beginn des Fensters — bis 1.14.1 kamen die Zahlen erst zur Startzeit |
| APT-ANW-18 | Termin einer Terminart **ohne Gruppenzuordnung** (niemand erwartet) | Kein Balken, keine Zeile (statt dreimal der Null) |
| APT-ANW-19 | Termin, der **gerade läuft**, noch ohne Erfassung | Balken vollständig rot — **so gewollt** (Entscheidung 24.09.2026): Er zeigt, dass noch niemand erfasst wurde |
| APT-ANW-20 | Tag mit sehr wenigen Fehlenden bei vielen Erwarteten (etwa 1 von 200) | Der rote Streifen ist noch sichtbar; die Anteile sind dabei bewusst zugunsten der Sichtbarkeit verzerrt |
| APT-ANW-21 | Feiertag **mit** Termin / Feiertag **ohne** Termin | Mit Termin rückt der Feiertagsname über den Balken; ohne Termin bleibt er an seiner gewohnten Stelle |
| APT-ANW-22 | Als einfaches Mitglied | Kein Balken, keine Zahlen über andere; stattdessen ein Punkt oben links in der Farbe des eigenen Status, im Popup „Du warst anwesend/entschuldigt/nicht da“ |
| APT-ANW-23 | Mitglied mit mehreren Terminen an einem Tag, davon einer gefehlt | Der Punkt zeigt den schlechtesten Status des Tages (fehlend vor entschuldigt vor anwesend) |
| APT-ANW-24 | Eine Anwesenheit korrigieren, zurück zum Kalender | Der Balken zeigt die neuen Zahlen ohne Neuladen der Seite |
| APT-ANW-25 | Ein Mitglied einer Gruppe zuordnen oder entfernen, dann in den Kalender | Die Zahl der Erwarteten ändert sich entsprechend |
| APT-ANW-26 | Screenreader auf einem Tagesfeld | Der Vorlesetext nennt die Zahlen bzw. den eigenen Status; Balken und Punkt selbst sind stumm |
| APT-ANW-27 | Als einfaches Mitglied ein Termin, der **gerade läuft**, noch ohne Erfassung | Punkt rot, im Popup „Du warst nicht da“ — **so gewollt** (Entscheidung 24.09.2026), dieselbe Regel wie beim vollroten Balken in APT-ANW-19 |
| APT-ANW-28 | Festgehaltenes Popup an einem Tag mit **sehr vielen** Terminen | Das Popup wird höchstens fensterhoch und lässt sich darin scrollen, statt unten aus dem Bild zu laufen (beim bloßen Überfahren nicht prüfbar: es verschwindet, sobald der Zeiger das Tagesfeld verlässt) |

| APT-ANW-29 | Seit 1.15.0: „Zeitfenster für die Zuordnung“ auf 1 Stunde stellen, speichern, ohne Neuladen in den Kalender; Termin, der in 90 Minuten beginnt | Kein Knopf „Anwesenheit“ — der Kalender übernimmt die geänderte Einstellung sofort, nicht mehr fest zwei Stunden |

---

## 7. Anwesenheitserfassung (Records)

### 7.0 „Kommend“ statt „Fehlend“ (seit 1.15.0, OI-89)

Automatisiert: `attendance_started_unit`, `attendance_upcoming_api`, `filter_chips_unit`,
`filter_chips_frontend`, `calendar_attendance_frontend`.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| KOM-1 | Anwesenheit, Mitglied wählen, dessen Gruppe eine Terminserie bis ins nächste Jahr hat | „Alle“ zeigt nur begonnene Termine; die Zähler von Anwesend/Entschuldigt/Fehlend enthalten keine kommenden |
| KOM-2 | Derselbe Bildschirm, Chip „Kommend“ | Nur Termine, deren Check-in-Fenster noch nicht offen ist; Status grau „◷ Kommend“, Zeile nicht ausgegraut |
| KOM-3 | Für einen kommenden Termin eine Entschuldigung genehmigen, dann KOM-2 | Der Termin steht unter „Kommend“ mit dem Status „Entschuldigt“ |
| KOM-4 | Anwesenheit, einen kommenden **Termin** wählen | Alle Erwarteten sichtbar, ohne Eintrag „Kommend“; Chip „Kommend“ zählt sie, „Fehlend“ steht auf 0 |
| KOM-5 | Termin, der in weniger als dem Check-in-Fenster beginnt | In beiden Ansichten schon „Fehlend“, nicht „Kommend“ — es können bereits Erfassungen vorliegen |
| KOM-6 | Statistik am Vormittag, Probe heute Abend | Die Probe zählt noch nicht (bis 1.14.1 zählte sie ab Mitternacht, alle Erwarteten standen als unentschuldigt) |
| KOM-7 | Statistik und Anwesenheitsbericht für ein **abgeschlossenes** Jahr, vor und nach dem Update | Zahlen unverändert |

### 7.1 Abrufen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| REC-GET-1 | Admin: alle Records | Vollständig inkl. Mitglieds- und Termindetails |
| REC-GET-2 | User: eigene Records | Nur eigene member_id |
| REC-GET-3 | User: fremde Record-ID | 403 Access denied |
| REC-GET-4 | Filter `appointment_id=X` | Nur Records für diesen Termin |
| REC-GET-5 | Filter `status=excused` | Nur entschuldigte Einträge |
| REC-GET-6 | User ohne Mitglied | Leeres Array |

### 7.1a Fehlende Ankunftszeit (ab 1.5.0)

Vor 1.5.0 setzte das System in diesen Fällen die Startzeit des Termins ein — der Eintrag sah aus
wie eine Messung, ohne eine zu sein.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| REC-NUL-1 | Anwesenheitsliste abhaken, ohne Uhrzeit einzutragen | Eintrag entsteht, Ankunftsspalte bleibt **leer** — nicht die Terminzeit |
| REC-NUL-2 | Bei diesem Eintrag im Anwesenheitsbericht die Spalte Herkunft prüfen | `nachgetragen`, keine Uhrzeit |
| REC-NUL-3 | Vorhandene Ankunftszeit im Dialog löschen und speichern | Spalte bleibt leer; **kein** 01.01.1970 und kein 00:00 |
| REC-NUL-4 | Danach per Kiosk oder PWA einchecken | Die gemessene Zeit ersetzt die leere Angabe |
| REC-NUL-5 | Zeitkorrektur-Antrag stellen und genehmigen | Ankunft steht, Herkunft im Bericht ist `korrigiert` |
| REC-NUL-6 | Eigene Daten als CSV herunterladen (`my_data`) | Datum aus dem Termin, Ankunftsspalte leer, kein 01.01.1970 |
| REC-NUL-7 | Anwesenheiten exportieren und dieselbe Datei wieder importieren | Keine Fehlerzeile; leere Ankunftszeit bleibt leer |
| REC-NUL-8 | Termin am 31.12. spät abends, Check-in nach Mitternacht | Das Folgejahr erscheint **nicht** in der Jahresauswahl |
| REC-NUL-9 | Im Dialog Status auf „Entschuldigt" stellen | Ankunftsfeld verschwindet; nach Zurückstellen auf „Anwesend" ist es wieder da und leer |
| REC-NUL-10 | Termin im Dialog wechseln | Die Ankunftszeit bleibt unverändert — sie wird **nicht** automatisch gesetzt |
| REC-NUL-11 | Knopf „Terminbeginn" drücken | Startzeit des gewählten Termins steht im Feld, Fokus dort |
| REC-NUL-12 | Ankunft weit außerhalb eintragen (z. B. 15:00 bei 20-Uhr-Termin) | Abweisung mit „liegt zu weit vom Termin entfernt" |

### 7.1b Nachträglicher Antrag mit Ankunftszeit (ab 1.5.0)

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| ANT-1 | In der Check-in-App einen Antrag stellen | Feld „Wann warst du da?" erscheint, vorbelegt mit der aktuellen Zeit |
| ANT-2 | Antrag für einen Termin von gestern stellen | Vorbelegung ist der **Terminbeginn**, nicht die aktuelle Zeit |
| ANT-3 | Im Feld eine Zeit weit außerhalb wählen | Browser verhindert die Eingabe (Grenzen am Feld); über die API abgewiesen |
| ANT-4 | Antrag genehmigen, danach den Eintrag ansehen | Ankunft entspricht der beantragten Zeit, Quelle zeigt **„📝 Antrag"** |
| ANT-5 | Als Admin die Wunschzeit vor der Freigabe ändern | Übernommen, solange sie im Toleranzband liegt |

### 7.1c Pünktlichkeit und Zuverlässigkeit (ab 1.5.1)

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| PZ-1 | Frische Installation oder Update: Statistik öffnen | Keine Kacheln für Pünktlichkeit oder Zuverlässigkeit — beide ab Werk aus |
| PZ-2 | Einstellungen: nur die neue Karte ansehen, dann eine andere Einstellung speichern | Speichern gelingt; die Karenz steht auf 0, nicht leer |
| PZ-3 | Pünktlichkeit einschalten, Statistik ohne Mitgliedsfilter | Eine Kachel für den ganzen Bereich, keine Liste je Person |
| PZ-4 | Mitgliedsfilter auf eine Person mit weniger als fünf Messungen | „Zu wenige Messungen (n von mindestens 5)", keine Prozentzahl |
| PZ-5 | Karenz auf −5 stellen | Die Quote sinkt; die Verspätungszeile ändert sich nicht |
| PZ-6 | Als Mitglied anmelden, Statistik öffnen | Nur die eigenen Werte |
| PZ-7 | Benutzer ohne verknüpftes Mitglied, Statistik öffnen | Keine Werte anderer Personen, keine Fehlermeldung |
| PZ-8 | Abmeldung **nach** Terminbeginn stellen und genehmigen | Zuverlässigkeit zählt den Termin als ausgefallen, die Anwesenheit als entschuldigt |
| PZ-9 | Anwesenheitsbericht drucken | Zusätzliche Zeilen im ersten Abschnitt, nur für eingeschaltete Kennzahlen |
| PZ-10 | „Meine Daten" als CSV | Abschnitt „PÜNKTLICHKEIT UND ZUVERLÄSSIGKEIT" je Jahr; ausgeschaltet fehlt er |

### 7.2 Erstellen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| REC-POST-1 | Gültig (member_id, appointment_id) | 201; arrival_time aus Termin-start_time |
| REC-POST-2 | Mit eigenem `arrival_time` | 201; angegebene Zeit gespeichert |
| REC-POST-3 | Duplikat (gleiche member_id + appointment_id) | 409 `"Already checked in"` |
| REC-POST-4 | Fehlendes `member_id` | 400 |
| REC-POST-5 | Fehlendes `appointment_id` | 400 |
| REC-POST-6 | Termin ohne start_time | Fallback auf NOW() |

### 7.3 Bearbeiten & Löschen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| REC-PUT-1 | `arrival_time` korrigieren | 200 aktualisiert |
| REC-PUT-2 | `status` auf 'excused' setzen | 200 aktualisiert |
| REC-PUT-3 | Änderung würde Duplikat erzeugen | 409 Konflikt |
| REC-DEL-1 | Einzelnen Record löschen | 200 |
| REC-DEL-2 | Bulk-Delete per `member_id` | Alle Records gelöscht, Anzahl zurück |
| REC-DEL-3 | Bulk-Delete mit `before_date` | Nur Records vor Datum gelöscht |

---

## 8. Ausnahmen (Abwesenheits-/Zeitkorrekturanträge)

### 8.1 Abrufen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| EXC-GET-1 | Admin: alle Ausnahmen | Vollständig inkl. Mitglied, Termin, Antragsteller |
| EXC-GET-2 | User: eigene Ausnahmen | Nur eigene member_id |
| EXC-GET-3 | User: fremde Ausnahme per ID | 403 Access denied |
| EXC-GET-4 | Filter `status=pending` | Nur ausstehende |
| EXC-GET-5 | Filter `type=time_correction` | Nur Zeitkorrekturen |

### 8.2 Erstellen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| EXC-POST-1 | User: eigener Abwesenheitsantrag | 201, `status=pending` |
| EXC-POST-2 | User: Zeitkorrektur mit `requested_arrival_time` | 201, Zeit gespeichert |
| EXC-POST-3 | User: Antrag für fremdes Mitglied | 403 `"You can only create requests for yourself"` |
| EXC-POST-4 | Admin: Antrag für beliebiges Mitglied | 201 erlaubt |
| EXC-POST-5 | Fehlendes `exception_type` | 400 |
| EXC-POST-6 | Fehlendes `reason` | 400 |
| EXC-POST-7 | User: Antrag zu einem Termin einer fremden Gruppe | 400 „Unbekannter Termin“, wie bei einer nicht vorhandenen ID; Admin: 201 (automatisiert: `appointments_visibility_api.php`) |
| EXC-POST-8 | Zeitkorrektur zu einem künftigen Termin, mit und ohne Wunschzeit | 400; Abmeldung zum selben Termin 201 (automatisiert: `arrival_api.php`) |
| EXC-POST-9 | PWA „Nachträglicher Antrag“ | Nur Termine, deren Check-in-Fenster begonnen hat; Ankunftszeit höchstens jetzt |

### 8.3 Bearbeiten (Genehmigen/Ablehnen)

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| EXC-PUT-1 | Admin genehmigt Abwesenheit | `status=approved`; Record mit `status=excused` erstellt |
| EXC-PUT-2 | Admin genehmigt Zeitkorrektur | `status=approved`; Record mit korrigierter `arrival_time` |
| EXC-PUT-3 | Admin lehnt ab | `status=rejected` |
| EXC-PUT-4 | Manager genehmigt | Erlaubt |
| EXC-PUT-5 | User versucht eigene Ausnahme zu genehmigen | 403 |
| EXC-PUT-6 | Zeitkorrektur, deren Termin inzwischen in der Zukunft liegt | Genehmigen 400, Ablehnen 200 (automatisiert: `arrival_api.php`) |

### 8.4 Löschen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| EXC-DEL-1 | User löscht eigene ausstehende Anfrage | 200 |
| EXC-DEL-2 | User löscht bereits genehmigte Anfrage | 403 (nur pending löschbar) |

---

## 9. Check-in

### 9.1 Auto-Checkin

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| CIN-1 | User: Self-Check-in | Record mit `checkin_source='auto_checkin'` |
| CIN-2 | Admin: Check-in für Mitglied per `member_id` | Record mit `checkin_source='admin_session'` |
| CIN-3 | Admin: Check-in per `member_number` | Mitglied aufgelöst, Record erstellt |
| CIN-4 | Device: Check-in per `member_number` | Record mit `checkin_source='device_auth'` |
| CIN-5 | User ohne Mitgliedsverknüpfung | 403 `"No member linked to your account"` |
| CIN-6 | User gibt fremde `member_id` an | Warnung; eigene member_id verwendet |
| CIN-7 | Fehlendes `arrival_time` | 400 `"arrival_time is required"` |
| CIN-8 | Ungültiges `arrival_time`-Format | 400 |
| CIN-9 | Unbekannte `member_number` | 404 `"Member not found"` |
| CIN-10 | Zweiter Check-in desselben Mitglieds beim gleichen Termin | 409 Konflikt |
| CIN-11 | Automatik aus (`checkin_auto_create_appointment='0'`), Check-in ohne Treffer | Toast „Kein passender Termin gefunden", kein neuer Termin |
| CIN-12 | Automatik an, Check-in ohne Treffer | Toast nennt den angelegten Termin, Badge in der Verwaltung |
| CIN-13 | Termin in der PWA-Auswahl wählen, einchecken | Record hängt an diesem Termin |
| CIN-14 | Hinweistext unter der Terminauswahl bei beiden Schalterstellungen prüfen | Zweiter Satz wechselt je nach `checkin_auto_create_appointment` |
| CIN-15 | PWA nach 22:00 Uhr öffnen | Auswahl zeigt heutige Termine, nicht die von morgen |
| CIN-16 | `checkin_tolerance_hours` auf 4 setzen, Termin 3 h entfernt | Check-in trifft ihn |
| CIN-17 | Termin von 10:00 Uhr in der PWA wählen, um 16:47 Uhr einchecken | 409 `appointment_outside_tolerance`, kein Check-in |
| CIN-18 | Erfassen-Tab bei zwei Absichten öffnen, dann erneut antippen | Zurück zur Absichtswahl, kein Zurück-Pfeil sichtbar |
| CIN-19 | Anwesenheits-Ansicht öffnen, Terminauswahl steht am Ende | Scan/NFC/Code/Antrag vor der Auswahl, keine optische Pflichtfeld-Wirkung |
| CIN-20 | Anwesenheits-Ansicht öffnen, Termin im Toleranzfenster vorhanden | Banner „📍 Du checkst ein für: …" erscheint, Auswahl vorbelegt |
| CIN-21 | Anwesenheits-Ansicht öffnen, kein Termin im Fenster | Kein Banner, Auswahl leer, bestehender Hinweistext unverändert |
| CIN-22 | Anderen Termin von Hand wählen | Banner wechselt auf den neu gewählten Termin |
| CIN-23 | Tab verlassen (z. B. Verlauf) und zu „Erfassen" zurückkehren, nachdem von Hand gewählt wurde | Auswahl bleibt erhalten, wird nicht durch die automatische Suche überschrieben |
| CIN-24 | Erfolgreichen Check-in durchführen | Liste und Banner aktualisieren sich mit dem neuen Stand |
| CIN-25 | Antragsdialog öffnen | Unverändert zu 1.2.4, verlangt weiterhin einen bestehenden Termin |

### 9.2 TOTP-Checkin

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| TOTP-1 | Gültiger 6-stelliger TOTP-Code | 200; Record mit `checkin_source='user_totp'` |
| TOTP-2 | Ungültiger Code | 401 `"Ungültiger oder abgelaufener TOTP Code"` |
| TOTP-3 | Code kürzer/länger als 6 Stellen | 400 `"Code must be exactly 6 digits"` |
| TOTP-4 | Keine TOTP-Stationen konfiguriert | 400 `"Keine TOTP-Stationen konfiguriert"` |
| TOTP-5 | Benutzer ohne Mitglied | 403 |

---

## 10. Benutzerverwaltung

### 10.1 Abrufen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| USR-GET-1 | Admin: alle Benutzer | Liste mit role_name, status_text |
| USR-GET-2 | Admin: Geräte (`user_type=device`) | Liste mit device_type, is_active |
| USR-GET-3 | Non-Admin: User-Liste | 403 `"Admin Access required"` |
| USR-GET-4 | Jeder: eigenes Profil per ID | 200, vollständige Daten |
| USR-GET-5 | User: fremdes Profil per ID | 403 |

### 10.2 Erstellen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| USR-POST-1 | Admin erstellt Benutzer | 201; `api_token` generiert; `account_status=active` |
| USR-POST-2 | Doppelte E-Mail | 409 `"Diese E-Mail-Adresse ist bereits registriert"` |
| USR-POST-3 | Ungültige E-Mail | 400 `"Ungültige Email-Adresse"` |
| USR-POST-4 | Fehlendes Passwort | 400 `"Passwort darf nicht leer sein"` |
| USR-POST-5 | Passwort < 6 Zeichen | 400 `"Passwort muss mindestens 6 Zeichen lang sein"` |
| USR-POST-6 | Ungültige Rolle | 400 |
| DEV-POST-1 | Gerät erstellen (`action=create_device`) | 201, `role=device`, TOTP-Secret generiert |
| USR-POST-7 | Benutzer mit gewähltem Mitglied anlegen | Die Verknüpfung steht sofort am Benutzer — kein zweiter Gang über „Bearbeiten“ |
| USR-POST-8 | Benutzer mit bereits verknüpftem Mitglied anlegen | 409 „bereits mit einem anderen Benutzer verknüpft“, kein Benutzer entsteht |
| USR-POST-9 | Benutzer mit unbekannter `member_id` anlegen | 404 „Mitglied nicht gefunden“ |

### 10.3 Bearbeiten & Löschen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| USR-PUT-1 | Admin: Rolle ändern | 200 |
| USR-PUT-2 | Admin: Benutzer deaktivieren | `is_active=0` |
| USR-PUT-3 | Admin: Mitglied verknüpfen | `member_id` gesetzt |
| USR-PUT-4 | Non-Admin: fremden User ändern | 403 |
| USR-DEL-1 | Admin löscht Benutzer | 200 |
| USR-DEL-2 | Non-Admin löscht | 403 |

---

## 11. Gruppen & Termintypen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| GRP-1 | Gruppe erstellen | 201, `group_name`, `is_default` |
| GRP-2 | `is_default=true` setzen | Alle anderen Gruppen auf `false` gesetzt |
| GRP-3 | Mitglieder einer Gruppe hinzufügen | Verknüpfung in `member_group_assignments` |
| GRP-4 | Gruppe löschen | CASCADE: Zuordnungen gelöscht; Mitglieder bleiben |
| APTTYPE-1 | Termintyp erstellen | `type_name`, `color`, `is_default` |
| APTTYPE-2 | Termintyp mit Gruppen verknüpfen | `appointment_type_groups` befüllt |
| APTTYPE-3 | Termine nach Typ filtern | Korrekt auf Gruppen gefiltert |
| APTTYPE-4 | `PUT` nur mit `color` | Name, Beschreibung, Vorgabe-Kennzeichen und Gruppen bleiben stehen (OI-54) |
| ACTTYPE-1 | `PUT` einer ausgemusterten Tätigkeitsart nur mit `description` | Die Art bleibt ausgemustert, `verification` unverändert (OI-54) |

---

## 12. Mitgliedschaftszeiträume

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| MEMD-1 | Zeitraum erstellen (start_date, end_date optional) | 201 |
| MEMD-2 | Mehrere überlappende Zeiträume | Erlaubt |
| MEMD-3 | Jahresfilter bei Mitgliedern | Nur aktive Zeiträume im Jahr |

---

## 12a. Systemeinstellungen (Untertabs, ab 1.9.0)

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| SET-1 | Einstellungen öffnen, Reiter wechseln, Bereich verlassen und zurückkehren | Der zuletzt gewählte Reiter ist wieder offen |
| SET-2 | Auf Reiter A etwas ändern, auf Reiter B wechseln, speichern | Beides wird gespeichert; der Punkt am Reiter verschwindet |
| SET-3 | Farbschwellen verdreht eintragen (z. B. 90/60/80) und speichern | Nichts wird gespeichert, alle drei Felder rot, Sprung auf den Reiter |
| SET-4 | Einen serverseitig unzulässigen Wert zusammen mit einem gültigen speichern | Hinweis „n gespeichert, 1 abgelehnt“, Sprung auf den Reiter mit dem Fehler |
| SET-5 | Mit offener Änderung den Bereich verlassen | Rückfrage; „Abbrechen“ bleibt im Bereich, der Wert steht noch im Feld |
| SET-6 | Zeiterfassung abschalten | Obergrenze und Notizpflicht sind ausgegraut |
| SET-7 | Schwelle „Ab hier Gelb“ auf 70 setzen | Eine Quote von 65 % wird im Dashboard **und** in der Check-in-App orange statt gelb |
| SET-8 | Löschfrist ändern, ohne zu speichern, dann bereinigen | Die Rückfrage weist darauf hin, dass nach dem angezeigten Wert gelöscht wird |
| SET-9 | Einstellungen am Telefon (375 px) | Die Reiterleiste scrollt waagerecht, die Seite selbst nicht |

---

## 13. Statistik

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| STAT-1 | Admin: alle Gruppen | Gesamt: Termine, Anwesend, Entschuldigt, Unentschuldigt |
| STAT-2 | User: eigene Statistik | Nur eigene member_id |
| STAT-3 | User: fremde member_id | 403 oder Warnung; nur eigene Daten |
| STAT-4 | Filter nach `group_id` | Nur Gruppenmitiglieder und -termine |
| STAT-5 | Filter `appointment_type_id` | Nur dieser Typ |
| STAT-6 | Kein Datenjahr | Nullwerte zurück |
| STAT-7 | Prozentberechnung | `(present / total) * 100` korrekt |
| STAT-8 | Verfügbare Jahre | Aktuelles Jahr immer enthalten; sortiert DESC |
| STAT-9 | Gruppe mit mehreren Terminarten öffnen | Je Terminart eine Spalte, Namen stimmen |
| STAT-10 | Terminart ohne Termine im gewählten Jahr | Spalte vorhanden, Wert „–" |
| STAT-11 | Summe der `by_type`-Werte eines Mitglieds | ergibt seine Gesamtzahlen |
| STAT-12 | Kopfzahlen gegen die Summe der Gruppentabellen | gleich, solange sich keine Terminarten überschneiden |
| STAT-13 | „Filter zurücksetzen" (seit 1.9.2) | Steht rechts neben den Auswahlfeldern, Unterkanten bündig; auf schmalem Bildschirm bricht er mit Abstand unter die Felder um |

### 13.1 Anwesenheitsbericht (Druckansicht)

Automatisiert abgedeckt in `tests/suites/report_api.php`. Hier steht, was ein Testlauf nicht
sehen kann: das Druckbild, das Verhalten echter Browser und die Rolle `device`.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| BER-1 | Admin: Statistik öffnen, Jahr und Gruppe wählen, „📄 Bericht" | Neuer Tab; die Kennzahlen des Berichts stimmen mit den Karten auf dem Bildschirm überein |
| BER-2 | Gruppe wechseln, erneut öffnen | Der Bericht folgt der Filterauswahl |
| BER-3 | Admin: ein Mitglied im Filter wählen | Abschnitt „Termine im Einzelnen" erscheint; ohne Mitgliedsfilter fehlt er |
| BER-4 | User: Statistik öffnen, „📄 Bericht" | Knopf sichtbar; Bericht zeigt nur die eigene Person, mit Terminliste |
| BER-5 | Herkunftsspalte an einem von Hand angelegten Eintrag | `nachgetragen`; bei einem Stations-Check-in `gemessen`; bei genehmigter Zeitkorrektur `korrigiert` |
| BER-6 | Zeile mit Status „Entschuldigt" | Ankunft und Herkunft bleiben leer |
| BER-7 | Druckvorschau in Chrome **und** Firefox | Kopfzeile, Logo, Tabellen und Fußnoten sitzen; keine abgeschnittenen Spalten |
| BER-8 | Bericht ohne hinterlegtes Vereinslogo | Kopfzeile bleibt sauber, kein leeres Bild |
| BER-9 | Bericht auf einer Demo-Installation | Hinweisblock „kein gültiger Nachweis" erscheint |
| BER-10 | Fußnote zur ausgewerteten Terminart | Nennt je Gruppe eine Terminart; **keine** interne Vorgangsnummer auf dem Blatt |
| BER-11 | **Geräte-Token:** `?resource=statistics_report` aufrufen | 403 |
| BER-12 | **Geräte-Token:** `?resource=export&type=worktime_member&format=html` | 403 |

BER-11 und BER-12 haben bewusst keinen automatischen Test: `apiToken()` meldet sich mit E-Mail
und Passwort an, Gerätekonten authentifizieren sich per Token. Ein erfundener `device`-Eintrag
in `tests/config.php` zerbräche beim nächsten Lauf des Demo-Generators.

### 13.2 Stundennachweis in der Rolle `user`

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| BER-13 | User: Zeiterfassung → „📄 Bericht" | Dialogtitel „Mein Stundennachweis"; keine Berichtsart-Auswahl, kein Mitgliedsfeld, kein CSV-Knopf |
| BER-14 | User: Druckansicht auslösen, Adresse ansehen | Enthält `format=html`, **kein** `member_id` |
| BER-15 | Im selben Tab abmelden, als Admin anmelden, Dialog öffnen | Dialog wieder vollständig — keine Einschränkung bleibt hängen |
| BER-16 | Admin: Berichtsart auf „Summen nach Tätigkeit" und zurück | Mitgliedsfeld verschwindet und erscheint wieder |

---

## 14. Import / Export

### Export

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| EXP-1 | Mitglieder exportieren | CSV, UTF-8 BOM; `name;surname;member_number;active;groups` |
| EXP-2 | Termine exportieren | `date;start_time;title;type_name;groups;description` — **`type_name`**, nicht `type` |
| EXP-3 | Anwesenheiten exportieren (Jahresfilter) | `member_name;member_surname;member_number;appointment_date;appointment_start_time;appointment_type;appointment_title;arrival_date_time;status;checkin_source` |
| EXP-4 | Gruppen pipe-separiert | `GROUP_CONCAT` korrekt |
| EXP-5 | Terminschlüssel in EXP-3 gefüllt | `appointment_date`, `appointment_start_time` und `appointment_type` tragen Werte, nicht nur Überschriften |

### Import

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| IMP-1 | Gültige Mitglieder-CSV | Mitglieder erstellt/aktualisiert; import_log Eintrag |
| IMP-2 | Datei > 5 MB | 413 `"File too large"` |
| IMP-3 | Falscher MIME-Typ (z.B. .xlsx) | 400 `"Invalid file type"` |
| IMP-4 | Datei mit `<?php` Tag | 400 `"File contains forbidden code"` |
| IMP-5 | Ungültiges CSV-Format | Fehler im Log; Partial-Import |
| IMP-6 | `import_logs` Eintrag | total_rows, successful_rows, failed_rows, errors korrekt |

### Round-Trip: Export → Import

> **Nur auf einem Testsystem durchführen.** Diese Fälle schreiben in die Datenbank, und
> RT-6 legt bewusst Termine an. Die automatisierte Suite `export_import` prüft deshalb nur
> die Kopfzeilen — der Beleg, dass eine exportierte Datei tatsächlich wieder eingeht, bleibt
> dieser manuelle Durchgang.

Vorlage für die Struktur sind die drei Dateien, mit denen der Import zuletzt geprüft wurde
(je ein Datensatz, Spalten in Projektreihenfolge).

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| RT-1 | Mitglieder exportieren, unverändert reimportieren | Kein neuer Datensatz, keine Fehlerzeile; Gruppen bleiben zugeordnet (`\|`-Trennung greift in beide Richtungen) |
| RT-2 | Termine exportieren, unverändert reimportieren | Keine Duplikate, keine Fehlerzeile — insbesondere **kein** „missing required columns" |
| RT-3 | Anwesenheiten exportieren, unverändert reimportieren | Jede Zeile landet wieder an **demselben** Termin wie zuvor |
| RT-4 | **Kernfall:** Zwei Termine *verschiedener Art* am selben Abend anlegen (z. B. Probe 19:00, Vorstandssitzung 20:00), je eine Anwesenheit erfassen, exportieren, reimportieren | Beide Anwesenheiten kehren an ihren eigenen Termin zurück. Vor dem Terminschlüssel wären beide am zeitlich nächstgelegenen gelandet |
| RT-5 | Datei mit den alten Spaltennamen `type` bzw. `arrival_time` einlesen | Wird angenommen — archivierte Exporte bleiben lesbar |
| RT-6 | Anwesenheits-CSV mit einem Termin, den es im Ziel nicht gibt: **ohne** Haken importieren | Fehlerzeile „No appointment found within … hours"; **kein** Termin angelegt |
| RT-7 | Dieselbe Datei **mit** `create_missing_appointments` | Termin wird mit Datum, Zeit, Art und Titel aus der Datei angelegt; Antwort meldet `appointments_created: 1` |
| RT-8 | RT-7 mit einer Terminart, die im Ziel **nicht** existiert | Fehlerzeile „Unknown appointment type …"; kein Termin, keine Terminart angelegt |
| RT-9 | `extract_appointments` auf dieselbe Datei | Liefert nur `suggestions`; die Terminliste ist danach **unverändert** |
| RT-10 | Verschobener Termin: Startzeit im Ziel um 3 h ändern, dann reimportieren | Weder exakter Treffer noch Toleranzfenster greifen → Fehlerzeile. Bewusst so; siehe Restrisiko in OI-24 |
| RT-11 | Serientermin (Terminserie, 1.11.0) exportieren, Titel oder Ort in der CSV ändern, reimportieren (seit 1.12.0, OI-75) | Termin übernimmt die Werte und ist aus der Serie **abgelöst**; eine anschließende Serienänderung „Dieser und alle folgenden“ lässt ihn unverändert |
| RT-12 | Denselben Serientermin unverändert reimportieren | Termin bleibt Teil der Serie — ein Reimport gleicher Werte löst nicht ab (automatisiert: `import_series_api`) |

---

## 15. Systemeinstellungen

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| SET-1 | Admin: Einstellungen abrufen | Alle Key-Value-Paare |
| SET-2 | Non-Admin: Einstellungen abrufen | 403 |
| SET-3 | Organisationsname ändern | `INSERT … ON DUPLICATE KEY UPDATE`; sofort wirksam |
| SET-4 | Logo hochladen | Pfad gespeichert; korrekt ausgeliefert |
| SET-5 | SMTP-Konfiguration speichern | 200 |
| SET-6 | SMTP-Test-E-Mail senden | E-Mail bei Empfänger angekommen |

---

## 16. Passwort & Token

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| PWD-1 | Passwort ändern (eigenes) | 200; neues Passwort funktioniert |
| PWD-2 | Passwort-Reset via E-Mail | Token generiert; Reset-Link zugestellt |
| TOKEN-1 | API-Token regenerieren | Neuer Token; alter Token ungültig |
| TOKEN-2 | Token mit abgelaufenem `expires_at` | 401 Unauthorized |

---

## 17. Frontend-Querschnittstests

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| UI-1 | Seite nach Session-Ablauf (30 Min.) | Warnung erscheint; Redirect zu Login |
| UI-2 | Caching: Mitgliederliste nach Änderung | Cache invalidiert; frische Daten geladen |
| UI-3 | Caching: Termine jahresweise | Nur das geänderte Jahr invalidiert |
| UI-4 | Navigation ohne Login | Redirect zur Login-Seite |
| UI-5 | PWA: Service Worker registriert | App-Rahmen lädt offline; mit gespeicherter Anmeldung meldet der Startbildschirm ‚Server nicht erreichbar.‘ — Daten und Check-ins nur online |
| UI-6 | Statistik-Chart: Daten korrekt | Anzeige stimmt mit API-Werten überein |

---

## 18. Kritische End-to-End-Szenarien

| ID | Szenario | Schritte | Erwartetes Ergebnis |
|----|----------|----------|---------------------|
| E2E-1 | **Vollständiger Onboarding-Prozess** | Admin erstellt Benutzer → verknüpft Mitglied → User loggt ein → sieht eigene Statistik | Zugang zu eigenen Daten, keine fremden |
| E2E-2 | **Ausnahmen-Workflow** | User stellt Abwesenheitsantrag → Admin genehmigt → Record mit status=excused erscheint | Statistik zeigt korrekt "entschuldigt" |
| E2E-3 | **TOTP Check-in komplett** | Gerät konfiguriert → User scannt Code → Record erstellt → Anwesenheitsliste aktualisiert | Zuverlässige Anwesenheitserfassung |
| E2E-4 | **Parallelzugriff** | Zwei gleichzeitige Check-ins für dasselbe Mitglied beim gleichen Termin | Zweiter Request liefert 409 |
| E2E-5 | **Import → Export Konsistenz** | Mitglieder exportieren → CSV anpassen → re-importieren → Daten prüfen | Änderungen korrekt übernommen |
| E2E-6 | **Rollenrechte-Eskalationsversuch** | User sendet `POST /users` mit gültigen Daten | 403 `"Zugriff verweigert"` – keine Umgehung möglich |
| E2E-7 | **Mitglied löschen mit Daten** | Mitglied mit Records/Exceptions/membership_dates löschen | Alle verknüpften Daten per CASCADE gelöscht |
| E2E-8 | **Jahreswechsel** | Termine für neues Jahr anlegen | `available_years` enthält neues Jahr; Statistik nur für jeweiliges Jahr |

---

## 19. Bekannte Bugs (aus CLAUDE.md)

Diese sollten explizit getestet werden:

| ID | Bug | Test |
|----|-----|------|
| BUG-1 | Dropdowns Records/Exceptions nicht gegenseitig gefiltert | Record für Termin A eintragen, dann Exception für Termin B desselben Mitglieds anlegen → sollte auf gleiche Termine beschränkt sein |

---

## Priorisierung der Testdurchführung

```
Sofort (Blocker):   SETUP, AUTH, RBAC, E2E-4 (Concurrency), BUG-1
Hoch:               MEMBERS, APPOINTMENTS, RECORDS, CHECKIN, EXCEPTIONS
Mittel:             STATISTICS, USERS, GROUPS, MEMBERSHIP_DATES
Niedrig:            IMPORT_EXPORT, SETTINGS, PWD/TOKEN, UI-Tests
```

---

## Update-Wizard (Migrationskette)

### Automatisiert

```bash
php tests/run.php
```

Reine Logik ohne Datenbank: Versionsbestimmung, Normalisierung, Manifest, Kettenauflösung.

```bash
php tests/db/verify_migration_chain.php "mysql:host=127.0.0.1;port=3306" root ""
```

Bildet UPD-1 bis UPD-6 nach: Versionserkennung, Ausführung und Stempelung der Kette,
Umbenennung auf das Präfix, Umbau der `config.php`, Folgenlosigkeit eines zweiten Laufs.

```bash
php tests/db/verify_schema_convergence.php "mysql:host=127.0.0.1;port=3306" root "" ez_
```

Beantwortet die Frage, die der Kettentest offen lässt: Er spielt für den Fall „Stand 1.0.0"
das **heutige** Schema ein, Migrationen laufen dort also gegen Spalten, die es schon gibt.
Dieses Skript startet mit dem echten Schema aus dem Tag `v1.1.3`, füllt es mit Daten in den
Spalten von damals, fährt die Kette bis zur Version aus `version.json` und vergleicht das
Ergebnis Tabelle für Tabelle mit einer Neuinstallation — Spalten samt Typ, Nullbarkeit,
Vorgabe, `EXTRA` und Generierungsausdruck, dazu alle Indizes. Nötig wird das, weil beide Wege
sonst unbemerkt auseinanderlaufen: Ein Verein, der aktualisiert, und einer, der neu
installiert, hätten dann verschiedene Schemata.

Die Zugriffssperren von Installer und Assistent:

```bash
php tests/run.php htaccess_locks
```

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| SP-1 | `public/update/.htaccess` und `public/install/.htaccess` | beide Syntaxen, je im `<IfModule>`-Wächter |
| SP-2 | Direktiven der Datei gegen die des erzeugenden Skripts | identisch — sonst laufen beide Fassungen auseinander |
| SP-3 | `GET /public/update/` und `/public/install/` im Browser | **403**, nicht 500; im Apache-Log `authz_core AH01630` |

Gegen eine echte Datenbank. Legt die Wegwerf-Datenbank `ehrensache_chaintest` an und
entfernt sie am Ende; bestehende Datenbanken und `private/config/config.php` bleiben
unberührt. Deckt UPD-1 bis UPD-5a ab.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| UPD-1 | Neuinstallation, dann `schema_version` lesen | Genau eine Zeile mit der Version aus `version.json` |
| UPD-2 | Kette bei aktuellem Stand auflösen | „bereits auf Stand X", keine Warnungen |
| UPD-3 | Kette bei Stand 1.0.0 | `1.0.0 → 1.1.3`, Tabellen erhalten das Prefix, `config.php` bekommt `$prefix` und `table()`, beide Versionen gestempelt |
| UPD-4 | Zweiter Lauf | Folgenlos, keine Fehler, keine Warnungen |
| UPD-5 | Leere Datenbank | `detectDbVersion` meldet `unbekannt`, klare Fehlermeldung statt PHP-Fatal |
| UPD-5a | Echte 1.0.0-Datenbank (Tag `v1.0.0`, Tabellen ohne Präfix), Erkennung mit **leerem** Präfix | `1.0.0` erkannt, Kette läuft bis zur Zielversion. Der Fall aus der Wirklichkeit, den UPD-3 nicht abbildet: Dort wird ein Präfix mitgegeben, obwohl eine 1.0.0-`config.php` keines kennt |
| UPD-6 | `php tests/run.php` | Alle Suites bestehen, Exit-Code 0 |

### Manuell (Oberfläche)

Die Wizard-Oberfläche selbst ist nicht automatisiert: mehrstufig, mit Session-Zustand und
`.htaccess`-Selbstsperre. Vor einem Release einmal von Hand durchgehen.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| UPD-7 | `public/update/.htaccess` öffnen, Wizard aufrufen, Schritte 1–3 | Schritt 1 zeigt erkannte und Zielversion, Schritt 3 protokolliert die Kette |
| UPD-8 | Nach erfolgreichem Lauf `public/update/.htaccess` prüfen | Enthält `Deny from all` — der Wizard hat sich selbst gesperrt |
| UPD-9 | Wizard ohne `install.lock` aufrufen | Systemprüfung schlägt fehl, keine Migration möglich |

---

## Zeiterfassung (Kern)

Das Feature hängt an `worktime_enabled`. Ist es aus, antworten beide Ressourcen mit `404`
und der PWA-Tab bleibt verborgen.

### Automatisiert

```bash
php tests/run.php
```

86 Tests: Migrationslogik, Zeitrechnung und Validierung ohne Datenbank, dazu alle Endpunkte
gegen die laufende Instanz. Die API-Suite räumt alles wieder ab, was sie anlegt.

```bash
php tests/db/verify_stale_sessions.php "mysql:host=127.0.0.1;port=3306;dbname=ehrensache" root "" ez_
```

Der automatische Abschluss überfälliger Sitzungen. Eigenes Skript, weil dafür `start_time`
direkt in der Datenbank verschoben werden muss — im Handler gibt es dafür bewusst keine
Testhintertür.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| WT-1 | `php tests/run.php` | 86 Tests bestehen, Exit-Code 0 |
| WT-2 | `worktime_enabled = 0`, dann `GET activity_types` / `GET work_sessions` | Beide `404` |
| WT-3 | Timer-Start ohne Termin | `source = timer`, `status = confirmed` — zählt ohne Freigabe |
| WT-4 | Zweiter Start bei laufender Sitzung | `409`, der Unique-Index greift |
| WT-5 | Start mit Termin ohne vorhandenen Check-in | `records`-Eintrag mit `checkin_source = timer` entsteht |
| WT-6 | Start mit Termin nach einem früheren Check-in | `arrival_time` und `checkin_source` bleiben unverändert |
| WT-7 | Manueller Eintrag | `status = submitted`, zählt erst nach Freigabe |
| WT-8 | Mitglied ändert eigenen bestätigten Eintrag | Fällt auf `submitted` zurück |
| WT-9 | Manager ändert einen bestätigten Eintrag | Bleibt `confirmed` |
| WT-10 | Ende vor Beginn, Pause ≥ Bruttodauer, Zeiten in der Zukunft | Jeweils `400` |
| WT-11 | Löschen durch Manager / durch Admin | `403` / `200` |
| WT-12 | Tätigkeitsart löschen, an der Sitzungen hängen | `409` mit Hinweis auf `is_active = 0` |
| WT-13 | Sitzung älter als `worktime_max_session_hours` | Gekappt auf die Obergrenze, `status = submitted`, Vermerk `auto_closed` im Log |
| WT-14 | User: Start, Nachtrag oder Änderung mit einem Termin einer fremden Gruppe | Jeweils `400` „Unknown appointment_id“, wie bei einer nicht vorhandenen ID; mit eigenem Termin `201` (automatisiert: `appointments_visibility_api.php`) |
| WT-14 | Auditspur nach dem Löschen einer Sitzung | Einträge bleiben, `delete` hält den letzten Stand |

### Manuell (PWA)

Die Oberfläche lässt sich nicht sinnvoll automatisieren. Vor einem Release einmal durchgehen,
angemeldet als Mitglied mit verknüpftem `member_id`.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| WT-P1 | `worktime_enabled = 0`, PWA öffnen | Tab „Zeit" nicht sichtbar, keine Konsolenfehler außer dem bekannten Service-Worker-Hinweis über HTTP |
| WT-P2 | Tab „Zeit", Tätigkeit wählen, **Start** | Anzeige wechselt auf die laufende Uhr mit Tätigkeitsnamen |
| WT-P3 | **Pause** | Knopf wird zu **Weiter**, Uhr läuft weiter |
| WT-P4 | Seite neu laden, Tab „Zeit" | Sitzung ist noch da **und** noch pausiert — der Zustand kommt vom Server |
| WT-P5 | **Weiter**, Notiz eintragen, **Stopp** | Meldung mit erfassten Minuten, Eintrag erscheint in „Erfasste Zeiten" mit Notiz und „✓ bestätigt" |
| WT-P6 | Erneut starten nach dem Stoppen | Funktioniert, keine `409` |

**Testdaten:** Mindestens eine Tätigkeitsart muss existieren, sonst ist die Auswahl leer.
Die automatisierten Suites legen eigene an und entfernen sie wieder — für die manuelle
Prüfung eine dauerhafte Art anlegen.

---

## Zeiterfassung: Ortsnachweis (Stufe 2)

Setzt mindestens eine aktive TOTP-Station voraus (Dashboard → Geräte, Typ
`totp_location` mit Secret). Ohne Station beendet das Prüfskript sich mit Exit-Code 3.

### Automatisiert

```bash
php tests/db/verify_totp_location.php "mysql:host=127.0.0.1;port=3306;dbname=ehrensache" root "" ez_
```

Eigenes Skript, weil gültige Codes nur mit dem Secret der Station erzeugt werden können.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| OT-1 | `resolveTotpLocation` mit gültigem Code | Liefert die Station mit `device_name` |
| OT-2 | Mit falschem Code, falschem Format, leerem String | Jeweils `null` |
| OT-3 | Mit einem Code aus fünf Zeitfenstern zurück | `null` — Toleranz ist ein Fenster |
| OT-4 | `verification = none`, Code trotzdem mitgesendet | Wird in `start_location_name` festgehalten |
| OT-5 | `verification = start`, Start ohne Code | `403`, kein `force`-Ausweg |
| OT-6 | `verification = start`, Start mit ungültigem Code | `401` |
| OT-7 | `verification = start`, Stoppen | Braucht keinen Code, bleibt `confirmed` |
| OT-8 | `verification = start_end`, Stopp ohne Code | `409` mit Hinweis auf `force` |
| OT-9 | `verification = start_end`, Stopp mit `force` | Beendet, `status = submitted` |
| OT-10 | `verification = start_end`, Stopp mit Code | Start und Ende belegt, bleibt `confirmed` |
| OT-11 | Pause und Weiter bei `start_end` | Verlangen nie einen Code |
| OT-12 | Ortsbelegter Start mit Termin | `records`-Eintrag mit `checkin_source = user_totp` und Stationsnamen |

### Manuell (PWA)

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| OT-P1 | Nachweispflichtige Tätigkeit wählen, **Start** | Wechsel zum Check-in-Tab, blauer Hinweis „Code für den Start der Zeiterfassung scannen" |
| OT-P2 | Code per QR, NFC **oder** manueller Eingabe liefern | Zurück zum Zeit-Tab, Meldung „Gestartet · Ort belegt: <Station>" |
| OT-P3 | Statt zu scannen auf „Verlauf" wechseln, dann normal einchecken | Der Check-in läuft normal — die Anforderung der Zeiterfassung ist verfallen |
| OT-P4 | Bei `start_end` auf **Stopp** | Fordert erneut einen Code an |
| OT-P5 | „Ohne Nachweis beenden" | Eigenes Modal der App; nach Bestätigung „Beendet ohne Nachweis — wartet auf Freigabe", Eintrag erscheint als `pending` |
| OT-P6 | Tätigkeit ohne Nachweispflicht | Start ohne Umweg, kein „Ohne Nachweis beenden"-Knopf |

---

## Zeiterfassung: Auswertung (Stufe 3)

### Automatisiert

```bash
php tests/db/verify_worktime_reporting.php "mysql:host=127.0.0.1;port=3306;dbname=ehrensache" root "" ez_
```

Misst bewusst **Differenzen** statt absoluter Summen — in einer benutzten Datenbank liegen
bereits Sitzungen, und ein Test, der eine leere Tabelle voraussetzt, schlägt aus dem
falschen Grund fehl.

```bash
php tests/db/verify_proof_drop.php "mysql:host=127.0.0.1;port=3306;dbname=ehrensache" root "" ez_
```

Prüft, was über HTTP nicht erreichbar ist: Eine Sitzung mit gesetztem Ortsnachweis verliert bei
verschobenem Beginn genau `start_location_name`, bei verschobenem Ende genau
`end_location_name`, behält bei einer reinen Notizkorrektur beide und behält beide auch, wenn
derselbe Zeitpunkt in anderer Schreibweise mitkommt.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| AW-1 | `statistics` ohne `include` | Kein `worktime`-Block |
| AW-2 | `statistics?include=worktime` | Summiert nur `confirmed` mit `end_time`; `submitted` zählt nicht |
| AW-3 | Nachweisgrade im `worktime`-Block | Getrennt nach stundenbelegt / teilbelegt / unbelegt |
| AW-4 | Aufschlüsselung nach Tätigkeitsart | Summen je Art stimmen |
| AW-5 | `statistics?include=worktime` als `user` | Nur das eigene Mitglied |
| AW-6 | `worktime_enabled = 0` | `worktime`-Block bleibt `null` |
| AW-7 | `export?type=worktime_member` | CSV mit Nachweisgrad, Einzelzeilen und Summenblock |
| AW-8 | Export enthält keine `submitted`-Einträge | Nicht bestätigte Zeiten fehlen im Nachweis |
| AW-9 | `export?type=worktime_activity` | Summen je Tätigkeitsart plus Gesamtzeile |
| AW-10 | Export als `user` | `403` — Auswertungen sind Managern vorbehalten |
| AW-11 | `my_data` (JSON) | Enthält `work_sessions` **und** `work_session_log` |
| AW-12 | `my_data` als CSV | Abschnitte „ARBEITSZEITEN“ und „ÄNDERUNGSHISTORIE ARBEITSZEIT“ mit denselben Sitzungen wie die JSON-Form (OI-50) |

### Manuell (Dashboard)

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| AW-D1 | `worktime_enabled = 0`, Dashboard laden | Navigationspunkt „Zeiterfassung" und Block „Tätigkeitsarten" bleiben verborgen |
| AW-D2 | Als `user` die Sektion öffnen | Nur eigene Einträge; kein Mitgliedsfilter, keine Export-Knöpfe; eigene Einträge bearbeitbar |
| AW-D3 | Als Manager/Admin | Alle Einträge, Mitgliedsfilter gefüllt, Export-Knöpfe sichtbar |
| AW-D4 | Eintrag mit Status „wartet auf Freigabe" | Vier Aktionen: Freigeben, Ablehnen, Bearbeiten, Löschen |
| AW-D5 | Freigeben klicken | Status wechselt auf „bestätigt", Auditspur erhält `approve` |
| AW-D6 | „Zeit nachtragen" speichern | Eintrag erscheint mit Status „wartet auf Freigabe" |
| AW-D7 | Tätigkeitsart mit erfassten Zeiten löschen | Fehlermeldung; Ausmustern über „Aktiv"-Haken bleibt möglich |
| AW-D8 | Knopf „📄 Bericht" | Dialog öffnet sich, Zeitraum auf das laufende Jahr vorbelegt |

### Manuell (PWA)

Angemeldet als Mitglied mit verknüpftem `member_id` und mindestens einer Tätigkeitsart.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| AW-P1 | Mitglied ohne Tätigkeitsarten, Tab „Statistik" | Kein Block „Arbeitszeit"; Karten und Gruppenübersicht unverändert |
| AW-P2 | Mitglied mit bestätigten Stunden | Block zeigt die Jahressumme als `h:mm h`, darunter „bestätigt · N Sitzungen" |
| AW-P3 | Summe gegen den Bericht desselben Jahres | Beide Zahlen stimmen überein |
| AW-P4 | Ein Eintrag im Status „wartet auf Freigabe" | Fußnote „… aus 1 Eintrag wartet auf Freigabe"; er zählt nicht in die Summe |
| AW-P5 | Jahr mit 0 bestätigten, 1 eingereichten Eintrag | „0:00 h" **und** Fußnote — keine kommentarlose Null |
| AW-P6 | Jahr ohne jede Sitzung | Eine Zeile „Keine Stunden in <Jahr>", keine leere Liste |
| AW-P7 | Jahreswechsel über ‹ › | Summe, Fußnote und Tätigkeitsliste wechseln mit |
| AW-P8 | Abmelden, anderes Konto anmelden | Kein Rest des Vorgängers im Statistik-Tab |
| AW-P9 | Verlauf, „✎ Korrigieren" an einer bestätigten Sitzung, Beginn zwei Stunden zurücksetzen | Status fällt auf „wartet auf Freigabe", Nachweisgrad im Dashboard auf „unbelegt" |
| AW-P10 | Dieselbe Sitzung, nur die Notiz ändern | Zeiten und Nachweisgrad bleiben unverändert |
| AW-P11 | „Zeit nachtragen", Beginn und Ende ausfüllen, speichern | Neuer Eintrag im Verlauf mit „wartet auf Freigabe" |
| AW-P12 | „Zeit nachtragen" mit Ende vor Beginn | Fehlerkasten im Modal mit der Servermeldung, Modal bleibt offen |
| AW-P13 | `worktime_require_note = 1`, Nachtrag ohne Notiz | Fehlerkasten „Eine Notiz ist erforderlich" |
| AW-P14 | Laufende Sitzung im Verlauf | Kein Korrigieren-Knopf |
| AW-P15 | Sitzung mit einer Tätigkeit aus einer inzwischen verlassenen Gruppe korrigieren | Die Tätigkeit steht in der Auswahl und bleibt vorausgewählt |
| AW-P16 | Modal offen lassen, abmelden, neu anmelden | Kein offenes Modal, keine Werte des Vorgängers |

---

## Zeitraum und Druckansicht (ab 1.2.2)

### Automatisiert

```bash
php tests/run.php worktime_unit
```

```bash
php tests/run.php worktime_api
```

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| ZR-1 | `worktimeResolvePeriod` mit Jahr, Monat, freiem Zeitraum | Grenzen, Label und Slug je Fall korrekt |
| ZR-2 | `to` vor `from`, unparsbares Datum, 30. Februar, über 24 Monate | jeweils abgewiesen |
| ZR-3 | `export?type=worktime_member&from=…&to=…` | `200` |
| ZR-4 | Ungültiger Zeitraum am Export | `400` mit benannter Meldung |
| ZR-5 | `format=html` | HTML-Dokument mit `print.css` |
| ZR-6 | Notiz mit `<script>alert(1)</script>` im Bericht | erscheint maskiert, nicht ausgeführt |
| ZR-7 | Bericht enthält kein `<script>` und kein `window.print` | bestätigt |

### Manuell

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| ZR-M1 | Sitzung 31.01. 22:00 – 01.02. 02:00 anlegen und freigeben | erscheint **vollständig** im Januarbericht, **gar nicht** im Februarbericht |
| ZR-M2 | Summe Januar + Summe Februar gegen Zeitraum 01.01.–28.02. | identisch |
| ZR-M3 | Schnellwahl „Dieser Monat", „Letzter Monat", „Laufendes Jahr" | füllt Von/Bis; „Laufendes Jahr" folgt dem Jahresfilter, nicht dem heutigen Datum |
| ZR-M4 | Berichtsart auf „nach Tätigkeit" wechseln | Mitgliedsauswahl verschwindet |
| ZR-M5 | „📄 Druckansicht" | öffnet neuen Tab; **kein** Druckdialog beim Laden |
| ZR-M6 | Im Browser drucken, Vorschau prüfen | Querformat; Kopfzeile wiederholt sich auf Folgeseiten; keine Zeile über den Umbruch zerrissen |
| ZR-M7 | Fußnote der Druckansicht | Zuordnungsregel und alle drei Nachweisgrade erklärt |
| ZR-M8 | „💾 CSV" mit Monatszeitraum | Dateiname trägt den Monat, z. B. `stundennachweis_2026-01.csv` |
| ZR-M9 | Zeitraum über 24 Monate wählen | **Toast im Dialog**, kein Seitenwechsel und kein neuer Tab. Die Meldung darf nicht als JSON-Seite erscheinen |
| ZR-M10 | Bericht ohne Logo (Einstellung leer) | Kopf ohne Bild, kein gebrochenes Bildsymbol |

---

## Terminbezug beim Nachtragen (ab 1.2.2)

### Automatisiert

```bash
php tests/run.php worktime_api
```

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| TB-1 | Nachtrag mit `appointment_id` | Sitzung trägt den Termin |
| TB-2 | Nachtrag mit Termin, danach Freigabe | **kein** `records`-Eintrag, weder beim Anlegen noch bei der Freigabe |
| TB-3 | Korrektur trägt einen Termin nach | Termin gesetzt |
| TB-4 | Korrektur mit leerem `appointment_id` | Zuordnung gelöst |
| TB-5 | Korrektur ohne das Feld im Payload | Termin bleibt unangetastet |
| TB-6 | Korrektur mit unbekanntem `appointment_id` | `400` |

### Manuell (Dashboard)

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| TB-M1 | „Zeit nachtragen" öffnen | Feld „Termin" mit „Kein Termin" vorbelegt, darunter der Hinweis, dass kein Anwesenheitseintrag entsteht |
| TB-M2 | Terminliste aufklappen | Termine des gewählten Jahres, neueste zuerst, mit Datum im Eintrag |
| TB-M3 | Nachtrag mit Termin speichern, Liste prüfen | Spalte „Termin" zeigt den Titel statt „—" |
| TB-M4 | Denselben Eintrag erneut öffnen | Der Termin ist vorausgewählt |
| TB-M5 | Termin auf „Kein Termin" setzen und speichern | Spalte zeigt wieder „—" |
| TB-M6 | Anwesenheitsliste des Termins prüfen | **kein** Eintrag für dieses Mitglied entstanden |
| TB-M7 | Bericht „Summen nach Termin" | Die nachgetragenen Stunden erscheinen unter dem Termin, nicht mehr unter „(ohne Termin)" |
| TB-M8 | Jahresfilter auf ein anderes Jahr stellen, Eintrag mit Termin aus dem Vorjahr öffnen | Der Termin steht mit dem Zusatz „(zugeordnet)" in der Liste und bleibt vorausgewählt — er darf beim Speichern nicht verlorengehen |

---

## Zeiterfassung ohne Anwesenheitskopplung (ab 1.2.3)

### Automatisiert

```bash
php tests/run.php worktime_api
```

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| AK-1 | Timer-Start mit Termin **heute** | **kein** `records`-Eintrag |
| AK-2 | Timer-Start bei bereits vorhandenem Check-in | Der bestehende Eintrag bleibt unverändert |
| AK-3 | `GET activity_types` | `appointment_type_ids` vorhanden, leer bei unverknüpfter Art |
| AK-4 | `POST` mit `appointment_type_ids` | Verknüpfung angelegt |
| AK-5 | `PUT` mit leerem Array | Verknüpfung gelöst — zulässig, anders als bei `group_ids` |
| AK-6 | `PUT` ohne das Feld | Verknüpfung unangetastet |
| AK-7 | `PUT` mit unbekannter `type_id` | `400` |

### Manuell

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| AK-M1 | PWA: Zeiterfassung mit Termin heute starten, danach Anwesenheitsliste des Termins | **kein** neuer Eintrag |
| AK-M2 | Anwesenheitsquote des Mitglieds vor und nach dem Start vergleichen | unverändert |
| AK-M3 | PWA: Terminauswahl öffnen (seit 1.11.0 auch bei aktiven Terminserien) | Fenster 60 Tage zurück / 30 Tage voraus, gruppiert in „Heute", „Zurückliegend" (neueste zuerst) und „Kommend" (nächster zuerst); leere Gruppen fehlen; Termine außerhalb des Fensters erscheinen nicht neu wählbar |
| AK-M4 | PWA: Termin wählen | Hinweis sagt, dass die Stunden zugerechnet werden und **kein** Check-in entsteht |
| AK-M5 | Tätigkeitsart mit zwei Terminarten verknüpfen, dann in PWA und Nachtrag-Dialog wählen | Terminliste zeigt nur Termine dieser Arten |
| AK-M6 | Tätigkeitsart ohne Verknüpfung wählen | Terminliste zeigt alle Termine |
| AK-M7 | Bei gewähltem Termin die Tätigkeitsart wechseln, sodass der Termin nicht mehr passt | Der Termin bleibt gewählt und in der Liste |
| AK-M8 | Update-Wizard auf einer Installation mit alten Timer-Check-ins | Protokoll nennt deren Anzahl als Warnung; die Einträge bleiben |
| AK-M9 | Sitzung mit Termin älter als 60 Tage im Korrekturmodal öffnen, dann Tätigkeitsart hin und zurück wechseln | Termin bleibt durchgehend vorbelegt und wählbar — außerhalb des Fensters und unabhängig davon, ob er zur gewählten Terminart passt |
| AK-M10 | Termin ohne bestehende Zuordnung, älter als 60 Tage bzw. mehr als 30 Tage voraus, in der Terminauswahl suchen | Erscheint nicht — nur bereits zugeordnete Termine sind außerhalb des Fensters wählbar |

---

## Gruppenbindung der Tätigkeitsarten (ab 1.2.1)

**Vorbereitung:** Zwei Gruppen anlegen, das Testmitglied nur einer davon zuordnen.
Eine Tätigkeitsart der Gruppe des Mitglieds zuordnen, eine zweite ausschließlich der
anderen Gruppe.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| GB-1 | Dashboard: Tätigkeitsart anlegen, eine Gruppe ankreuzen | Übersicht zeigt die Gruppe als Badge |
| GB-2 | Dieselbe Art erneut öffnen | Die Checkbox ist gesetzt |
| GB-3 | Häkchen entfernen, speichern | Übersicht zeigt „Keine" |
| GB-4 | PWA als Mitglied öffnen | Nur die Tätigkeitsart der eigenen Gruppe steht zur Wahl |
| GB-5 | Start der fremden Art per Direktaufruf der API | 403 `"Activity type not allowed for this member"` |
| GB-6 | Nachtrag der fremden Art durch das Mitglied selbst | 403, gleiche Meldung |
| GB-7 | Nachtrag durch Manager **für dieses Mitglied** | 201 — Stellvertretung bleibt erlaubt |
| GB-8 | Mitglied in eine Gruppe **ohne** Tätigkeitsarten setzen, PWA laden | Kein Kachel-Einstieg, direkt der Anwesenheits-Scanner; im Dashboard fehlt der Menüpunkt „Zeiterfassung" |
| GB-9 | Als Admin dieselbe Lage | Menüpunkt und Stammdatenblock bleiben sichtbar — sonst ließe sich die erste Art nie anlegen |

---

## PWA: Erfassen-Tab (ab 1.2.1)

**Diese Reihe ist vor jedem Merge nach `main` vollständig zu durchlaufen.** Sie berührt
den Check-in, die meistgenutzte Funktion der Anwendung, und kein automatisierter Test
deckt sie ab.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| ERF-1 | Beide Absichten verfügbar, Tab öffnen | Zwei Kacheln: Anwesenheit, Arbeitszeit |
| ERF-2 | Nur Anwesenheit verfügbar | Direkt der Scanner, keine Kachelseite, kein „Zurück" |
| ERF-3 | Kachel Anwesenheit → QR scannen | Anwesenheitseintrag entsteht |
| ERF-4 | Kachel Arbeitszeit, nachweisfreie Tätigkeit, Start | Sitzung läuft, Timer sichtbar |
| ERF-5 | **Fehlerweg:** Arbeitszeit → nachweispflichtige Art → Start → nicht scannen → Zurück → Anwesenheit → scannen | **Anwesenheitseintrag**, KEINE Arbeitszeitsitzung |
| ERF-6 | Sucher läuft: „Abbrechen" | Kamera aus, zurück zum Ausgangsformular |
| ERF-7 | Sucher läuft: „Code eingeben" | Kamera aus, Eingabefeld erscheint; eingegebener Code wirkt für die Absicht, aus der gestartet wurde |
| ERF-8 | Sucher läuft | „← Zurück" ist ausgeblendet; beide Knöpfe gleich hoch, „Abbrechen" farblich abgesetzt |
| ERF-9 | Zweck über dem Sucher | „📍 Anwesenheit erfassen" bzw. „⏱️ Zeiterfassung starten" — passend zur Absicht |
| ERF-10 | Tätigkeit mit `start_end` beenden | Sucher öffnet erneut, Zweck weist auf das Beenden hin |
| ERF-11 | Breiten prüfen (360 px und 320 px) | Knöpfe und „Zurück" fluchten; Terminauswahl ändert die Breite nicht |

---

## PWA: Laufende Sitzung und Verlauf (ab 1.2.1)

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| LS-1 | Sitzung starten | Leiste über der Tab-Leiste zeigt Tätigkeit und laufende Zeit |
| LS-2 | Auf Verlauf und Statistik wechseln | Leiste bleibt sichtbar und zählt weiter |
| LS-3 | **App neu laden, Arbeitszeit-Ansicht NICHT öffnen** | Leiste steht sofort — der eigentliche Zweck |
| LS-4 | Pause | Symbol wechselt zu ⏸, die Zeit steht still |
| LS-5 | Leiste antippen | Führt zur Arbeitszeit-Ansicht, aus jedem Tab |
| LS-6 | Stoppen | Leiste verschwindet |
| VL-1 | Verlauf öffnen | Anwesenheiten (📍), Anträge (📋) und Arbeitszeiten (⏱️) in einer Zeitachse |
| VL-2 | Sortierung | Neuester Eintrag oben, quellenübergreifend |
| VL-3 | Laufende Sitzung | Erscheint als „läuft", ohne Freigabestatus |
| VL-4 | Antrag mit Status „pending" (seit 1.12.0) | Chip „⏳ Entschuldigung beantragt" bzw. „⏳ Zeitantrag offen" — derselbe Wortlaut wie an der Infokarte im Tab „Termine"; Arbeitszeit: „⏳ wartet auf Freigabe" |
| VL-5 | Mitglied ohne Zeiterfassung | Nur Anwesenheiten und Anträge, keine Fehlermeldung |
| VL-6 | Arbeitszeit-Ansicht | Enthält KEINE eigene Liste „Erfasste Zeiten" mehr |
| VL-7 | Aufbau (seit 1.12.0) | Titel links, Zeitpunkt rechts; darunter Terminart bzw. Dauer, sofern vorhanden; unten Status-Chip links, Löschen/Korrigieren rechts in derselben Zeile; Rand in Termin- bzw. Tätigkeitsfarbe |
| VL-8 | Titel gleich Terminart („Gesamtprobe") | Terminart entfällt, kein einzelner Farbpunkt |
| VL-9 | Antrag zu einem künftigen Termin | Zeitpunkt ist der des Termins; einsortiert wird weiter nach Antragszeit, der Eintrag steht deshalb oben |

---

## PWA: Fehlermeldungen (ab 1.2.1)

Jede Meldung mindestens einmal auslösen und den Text lesen. Der Schlüssel ist die
englische Servermeldung, nicht der Statuscode — siehe `API.md`, Abschnitt Arbeitszeiten.

| ID | Auslöser | Erwarteter Text |
|----|----------|-----------------|
| FM-1 | Zweiter Start bei laufender Sitzung | „Es läuft bereits eine Zeiterfassung. Bitte zuerst beenden." |
| FM-2 | Start ohne Code bei `verification != none` | „Diese Tätigkeit verlangt beim Start den QR-Code der Station." |
| FM-3 | Start einer Art aus fremder Gruppe | „Diese Tätigkeit ist für deine Gruppe nicht vorgesehen." |
| FM-4 | Falscher Code beim Timer | „Der Code ist ungültig oder abgelaufen." |
| FM-5 | Pause ohne laufende Sitzung | „Es läuft gerade keine Zeiterfassung." |
| FM-6 | Tätigkeit gelöscht, App noch offen, Start | „Diese Tätigkeit gibt es nicht mehr. Bitte die App neu laden." |
| FM-7 | Unbekannte Meldung vom Server | Fällt auf den allgemeinen Statustext zurück; Rohmeldung steht im `debug.log` |

---

## DSGVO-Bereinigung (ab 1.2.5)

> **Warnung:** `cleanup` löscht endgültig, ohne Probelauf und ohne Rückgängig. Vor jedem
> manuellen Testfall eine Sicherung der Datenbank anlegen. Die automatisierten Tests arbeiten
> ausschließlich mit Fristen von 30 und 100 Jahren, die nur ihre eigenen Testdaten treffen —
> eine kleine Frist in diesen Suiten eingetragen, und der Bestand ist weg.

### Automatisiert

```bash
php tests/run.php cleanup_unit
```

```bash
php tests/run.php cleanup_api
```

Zusätzlich, weil zurückdatierte `start_time`/`changed_at` nötig sind:

```bash
php tests/db/verify_cleanup_retention.php "mysql:host=127.0.0.1;port=3306;dbname=ehrensache" root "" ez_
```

DL-11 bis DL-13 laufen im Kettentest mit (Fall UPD-6), auf einer Wegwerf-Datenbank:

```bash
php tests/db/verify_migration_chain.php "mysql:host=127.0.0.1;port=3306" root ""
```

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| DL-1 | `retentionYears(0)`, `(-1)`, `('drei')`, `('2.5')` | jeweils `null` — die Fristprüfung schlägt vor jedem `DELETE` zu |
| DL-2 | `POST cleanup` als `user` bzw. `manager` | `403` |
| DL-3 | `POST cleanup` mit nicht numerischer Frist | `400`, `field` benennt das Feld |
| DL-4 | Antwort eines gültigen Laufs | drei Stichtage, fünf Zählwerte |
| DL-5 | Beendete Sitzung jenseits der Arbeitszeitfrist | gelöscht, ihre Logzeilen mit |
| DL-6 | Sitzung von heute | bleibt |
| DL-7 | Laufende Sitzung mit altem `start_time` | bleibt — Fehlerfall, kein Löschfall |
| DL-8 | Verwaiste Logzeile jenseits der Auditfrist | `changes` und `changed_by` sind `NULL`, die Zeile bleibt |
| DL-9 | Verwaiste Logzeile innerhalb der Auditfrist | unverändert |
| DL-10 | Logzeile einer jungen Sitzung | unverändert |
| DL-11 | Migration 1.2.4 → 1.2.5 mit `dsgvo-cleanup-years` = 7 | Wert steht danach in `cleanup_years_records`, alter Schlüssel entfernt, Protokoll meldet die Übernahme |
| DL-12 | dieselbe Migration mit unbrauchbarem Wert (0) | Vorgabe 3, Warnung im Protokoll |
| DL-13 | dieselbe Migration, wenn `cleanup_years_records` bereits existiert | vorhandener Wert bleibt, Protokoll behauptet keine Übernahme, Warnung nennt beide Werte |

### Manuell (Dashboard)

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| DL-M1 | Einstellungen → DSGVO Datenverwaltung | Drei Fristfelder mit Beschriftung, Vorgaben 3/3/1 |
| DL-M2 | Eine Frist auf 0 setzen und speichern | Feld wird als ungültig markiert, `min="1"` greift |
| DL-M3 | Fristen ändern, speichern, Seite neu laden | Werte stehen noch — sie liegen in `system_settings` |
| DL-M4 | Auf „Alte Daten löschen" klicken | Rückfrage nennt **alle drei** Fristen einzeln und den Hinweis auf die Endgültigkeit |
| DL-M5 | Rückfrage abbrechen | Nichts passiert, keine Meldung |
| DL-M6 | Rückfrage bestätigen | Ergebnisblock nennt Anwesenheiten, Ausnahmen, Arbeitszeiten, Logzeilen und anonymisierte Einträge mit den jeweiligen Stichtagen |
| DL-M7 | Update-Wizard durchlaufen (Kern automatisiert als DL-11 bis DL-13) | Schritt 3 nennt die Zeilen zu den drei Fristen; danach stehen die Werte in den Einstellungsfeldern |

---

## 20. Virtuelle Station (Kiosk, seit 1.3.0)

Automatisiert: `php tests/run.php station_unit` und `php tests/run.php station_api`.
Manuell im Dashboard:

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| ST-1 | Gerät vom Typ „Virtuelle Station" mit Code-Anzeige anlegen | Nach dem Speichern öffnet sich das Gerät im Bearbeiten-Modal mit Token (Auge/Kopieren); kein Secret sichtbar, nur das Häkchen |
| ST-2 | Häkchen „zeigt Stations-Code" entfernen, speichern | `GET station&action=totp` antwortet 404 |
| ST-3 | Einstellung „Stations-Anmeldung" aus | Profil zeigt keine PIN-Karte; Mitglieds-Modal kein PIN-Feld; `PUT members` mit `pin` → 409 |
| ST-4 | Einstellung an, Mitglied bearbeiten, PIN `1234` | Fehlermeldung „keine Zahlenfolge", nicht gespeichert |
| ST-5 | PIN `2580` setzen | Liste zeigt 🔢 an der Mitgliedsnummer; Modal-Hinweis „PIN gesetzt (Datum)" |
| ST-6 | Profil: PIN mit falschem Passwort ändern | Fehlertoast, Formular behält die Eingaben |
| ST-7 | Anwesenheiten nach einem Kiosk-Stempel | Badge „🖥️ Station (PIN)" mit Kiosk-Name als Ort |
| ST-8 | Selbstauskunft herunterladen (JSON und CSV) | `has_pin` und `pin_updated_at` bzw. Zeilen „Stations-PIN gesetzt"/„PIN zuletzt geändert", kein Hash |
| ST-9 | Neues Mitglied mit ungültiger PIN anlegen | Mitglied wird angelegt, Modal bleibt im Bearbeiten-Modus offen, Fehlertoast zur PIN |
| ST-10 | Im selben Browser erst `station/` mit Token aufrufen, dann am Dashboard anmelden | Dashboard bleibt nutzbar, kein 401 nach dem Login |
| ST-11 | Kiosk: „Weiter" ohne Mitgliedsnummer | Roter Hinweis „Nummer darf nicht leer sein" unter dem Ziffernblock; verschwindet beim nächsten Tastendruck |
| ST-12 | Kiosk: Taste „ABC" im Ziffernblock, dann „123" | Buchstabentastatur mit Bindestrich, Umschalter zurück ist doppelt breit; Navigationszeile zeigt nur Abbrechen/Weiter |
| ST-13 | Kiosk: PIN-Bild nach Eingabe von „B77" | Unter „PIN" steht „Mitgliedsnummer: B77"; nach Abbruch oder Ruhezeit ist der Text weg |
| ST-14 | Kiosk: Seite mitten in einer TOTP-Periode neu laden, dann drei Codewechsel abwarten | Balken beginnt sofort bei der tatsächlichen Restlaufzeit (nicht voll) und läuft bei jedem neuen Code von 100 % auf 0 %; bleibt nie grau |
| ST-15 | Mitglied mit Zeitraum, der gestern endete, am Kiosk anmelden (OI-27) | „Mitgliedsnummer oder PIN ungültig" — derselbe Text wie bei falscher PIN, der Grund wird nicht genannt |
| ST-16 | Demselben Mitglied einen offenen Zeitraum ab gestern geben, erneut anmelden | Anmeldung gelingt, der Stempel wird geschrieben |
| ST-17 | Mitglied ganz ohne Mitgliedschaftszeiträume am Kiosk anmelden | Anmeldung gelingt wie bisher; Zeiträume sind kein Pflichtfeld |

---

## 21. Sitzungswechsel in der PWA und Mitgliedsfilter (seit 1.3.1)

Drei Fehlerbilder aus 1.3.1, die alle davon leben, dass die PWA ohne Reload weiterläuft
und der Bereichswechsel im Dashboard seine Daten im Hintergrund nachlädt. Ein Reload
verdeckt sie — deshalb steht in jedem Testfall, ob nachgeladen werden darf.

Automatisiert: `php tests/run.php worktime_frontend` (statische Gegenproben) und
`php tests/run.php worktime_api`.

### Mitgliedsfilter der Zeiterfassung (Dashboard)

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| MF-1 | Als Admin anmelden und **als Erstes** die Zeiterfassung öffnen, ohne vorher die Mitgliederliste zu besuchen | Der Filter „Mitglied" ist gefüllt, nicht nur „Alle Mitglieder" |
| MF-2 | Im selben Zug „Zeit nachtragen" öffnen | Die Mitgliedsauswahl im Dialog ist gefüllt; Mitglieder ohne Mitgliedschaft im gewählten Jahr fehlen |
| MF-3 | Ein Mitglied im Filter wählen | Tabelle, Stundenkarte und alle vier Chip-Zähler (Läuft/Wartet/Bestätigt/Abgelehnt) zeigen nur dessen Einträge (bis 1.9.1 folgten nur die Stunden) |
| MF-3a | Nacheinander jede Tätigkeit wählen | Die Chip-Zähler der einzelnen Tätigkeiten ergeben zusammen die Werte ohne Filter; die Stundenkarte folgt Tätigkeit und Mitglied, nicht dem gewählten Chip |
| MF-4 | Jahr wechseln, danach den Filter aufklappen | Auswahl passt zum neuen Jahr, ausgetretene Mitglieder tragen „(inaktiv)" |
| MF-5 | Als Manager statt Admin | Gleiches Verhalten; als einfaches Mitglied ist der Filter gar nicht sichtbar |

### Tabelle der Zeiterfassung (Dashboard, seit 1.12.0)

OI-10. Automatisiert: `worktime_frontend` (Klasse, Spaltenregeln).

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| ZT-1 | Zeiterfassung bei 1280 px Fensterbreite | Beginn, Dauer und Status je auf **einer** Zeile; die Tabelle lässt sich waagerecht rollen |
| ZT-2 | Waagerecht bis zum Anfang rollen | Die Spalte „Aktionen“ bleibt am rechten Rand stehen, Freigeben ist ohne Zurückrollen möglich; keine Zeileninhalte scheinen neben ihr durch |
| ZT-3 | Fenster breiter als etwa 1400 px | Kein Rollbalken, Darstellung wie bisher |

### Verlauf der Check-in-PWA

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| PV-1 | Als **Admin** in der PWA anmelden, Verlauf öffnen | Ausschließlich eigene Arbeitszeiten — die Gesamtübersicht gibt es nur im Dashboard |
| PV-2 | Dasselbe als Manager | Ebenfalls nur eigene Einträge |
| PV-3 | Als Admin abmelden, als einfaches Mitglied anmelden, **ohne Reload** in den Verlauf | Kein Eintrag des Admins; die Zeitachse gehört dem neu angemeldeten Mitglied |
| PV-4 | Nach dem Abmelden, **ohne Reload** | Die App startet im Erfassen-Tab, nicht im zuletzt geöffneten; Statistik und Anwesenheitsliste sind leer |
| PV-5 | Abmelden während einer laufenden Sitzung, neu anmelden | Die Leiste über der Tab-Leiste zeigt keine fremde Sitzung mehr |

### Doppelt gebundene Ereignisse (Check-in-PWA)

> Alle Fälle brauchen **denselben Reiter ohne Reload**: anmelden → abmelden → wieder anmelden.
> Genau dieser Zyklus hat die Ereignisse zuvor ein zweites Mal angehängt.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| DE-1 | Nach dem Zyklus eine Zeiterfassung starten | Genau eine Sitzung; kein Fehlertoast „Es läuft bereits eine Zeiterfassung" |
| DE-2 | Sitzung beenden | Läuft einmal durch, keine zweite fehlschlagende Anfrage |
| DE-3 | In der Statistik einmal auf „◀" oder „▶" | Das Jahr ändert sich um **eins** |
| DE-4 | Auf „Verlauf" und „Statistik" wechseln | Im `debug.log` je eine „Loading …"-Zeile, nicht zwei |
| DE-5 | Als Verwalter einen Termin über die Anwesenheitsliste anlegen | Der Termin entsteht **einmal** |
| DE-6 | „Ohne Ortsnachweis beenden" antippen | Ein Bestätigungsdialog, nicht zwei übereinander |

---

## 22. Schnellinbetriebnahme des Kiosks per QR-Code (seit 1.5.0)

Automatisiert: `php tests/run.php assets` (Skriptpfade und externe Skripte).
Manuell — Dashboard und Station:

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| QR-1 | Kiosk bearbeiten, 📱 drücken | Modal „🖥️ Station in Betrieb nehmen" mit QR und der Adresse `…/station/#t=…`; rote Warnzeile sichtbar |
| QR-2 | Gerät vom Typ „TOTP-Standort" oder „Auth-Gerät" bearbeiten | Kein 📱 |
| QR-3 | „Neues Gerät", Typ „Virtuelle Station" wählen, nicht speichern | Kein 📱 — es gibt noch keinen Token |
| QR-4 | Station ohne gespeicherten Token, `station/#t=<gültig>` aufrufen | Ruhebild mit Uhr und Stations-Code; Adresszeile ohne `#` |
| QR-5 | Auf einer bereits gekoppelten Station den QR eines zweiten Kiosks scannen | Überschreibt still; das Ruhebild zeigt den zweiten Gerätenamen |
| QR-6 | `station/#t=abc123` aufrufen | Einrichtungs-Bildschirm mit „Token ungültig oder Gerät deaktiviert"; Adresszeile ohne `#`; der bisherige Token bleibt erhalten |
| QR-7 | Direkt nach QR-6 die Seite neu laden | Station ist wieder mit dem bisherigen Token verbunden, Ruhebild |
| QR-8 | Station offen lassen und **ohne Neuladen** die Adresse auf `station/#t=<gültig>` ändern | Die Seite lädt von selbst neu und übernimmt den Token |
| QR-9 | Nach einem Scan im Verlauf zurückgehen | Kein Eintrag mit Token in der Adresszeile |
| QR-10 | Ohne Neuladen erst QR-1, dann den PWA-Quicklink der Seitenleiste | Titel „📱 Check-In App öffnen", `checkin/`-Adresse, **keine** Warnzeile |
| QR-11 | Dashboard bei getrennter Internetverbindung (Server erreichbar) öffnen, QR-1 wiederholen | QR-Code wird weiterhin erzeugt |
| QR-12 | `station/#t=` (leerer Wert) aufrufen | Bestandsverhalten: gespeicherter Token wird geladen |
| QR-13 | Demo: Reset abwarten, als Admin den Kiosk öffnen, neu scannen | Station läuft nach einem Scan wieder |
| QR-14 | Neues Kiosk-Gerät anlegen und speichern | Das Modal öffnet sich sofort im Bearbeiten-Modus, 📱 ist ohne Zwischenschritt da und liefert einen QR mit dem neuen Token |
| QR-15 | **Nur mit echtem Tablet:** QR-1 aufrufen, mit der Kamera-App eines Tablets scannen, auf dem die Station bereits in einem Reiter offen ist | Der Bediener sieht die Kopplung **auf dem Gerät, das er vor Augen hat**. Öffnet der Browser stattdessen einen zweiten Reiter, koppelt sich dieser, während der sichtbare Reiter unverändert bleibt — dann greift OI-45 |
| QR-16 | Mitgliedsnummer oder PIN eintippen und **währenddessen** die Adresse auf `station/#t=<gültig>` ändern | Die Seite lädt neu, die Eingabe ist weg. Bewusst so — siehe „Bewusst entschieden" in `docs/OPEN-ITEMS.md` |

---

## 23. Terminrückmeldung (seit 1.7.0)

Automatisiert: `php tests/run.php responses_unit`, `responses_api`, `responses_frontend`,
`punctuality_unit`, `demo_seed_unit`, seit OI-124 `responses_reset_unit`, `responses_reset_api`,
`responses_reset_frontend`. Manuell:

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| RM-1 | Terminart „Konzert" mit „Rückmeldung erbeten" anlegen, Probe unverändert | Terminliste: Konzert zeigt `✓ 0 · ? 0 · ✗ 0 · — n`, Probe `–` |
| RM-2 | Terminart-Modal: „Rückmeldung erbeten" aus | Drei abhängige Felder ausgegraut und nicht bedienbar |
| RM-3 | Frist `800` im Terminart-Modal speichern | Warnung, nichts gespeichert |
| RM-4 | PWA als Mitglied: Tab „Termine" | Tab mit Zähler; Konzert oben; nach Zusage sinkt der Zähler |
| RM-5 | Entschuldigungspflicht an, PWA „Absage" ohne Text | Hinweis, Bemerkungsfeld fokussiert, nichts gespeichert |
| RM-6 | wie RM-5 mit Text | Gespeichert; Dashboard → Anträge zeigt den offenen Antrag |
| RM-7 | danach „Zusage" | Antrag verschwindet |
| RM-8 | Absage mit Text, Antrag genehmigen, dann Zusage | Antrag bleibt genehmigt; Modal zeigt „Entschuldigung: genehmigt" |
| RM-9 | Terminart-Frist `720`, Termin in drei Tagen, Absage | Markierung „kurzfristig" in PWA und Dashboard |
| RM-10 | PWA ohne Netz (Flugmodus bzw. Netzwerk im Browser trennen) | Knöpfe gesperrt, Hinweis „Ohne Netz …"; nach Wiederverbindung wieder bedienbar |
| RM-11 | Mitglied ohne „Namen sichtbar" öffnet im Dashboard die Rückmeldungen | nur Summen und eigene Antwort |
| RM-12 | „Namen sichtbar" an | Liste mit Namen und Status, keine Bemerkungen |
| RM-13 | Manager: vergangener Termin | vier Kacheln; „Keine Antwort" filtert die Tabelle |
| RM-14 | Manager: „Setzen …" → Absage bei Entschuldigungspflicht | Dialog fragt Begründung; ohne Text nichts gespeichert |
| RM-15 | Druckansicht | neuer Tab, Tabellen je Gruppe, Summen und Frist unten |
| RM-16 | Zuverlässigkeit eingeschaltet, Mitglied sagt vor der Frist ab und kommt nicht | Statistik der Person: als rechtzeitig abgemeldet gezählt |
| RM-17 | Selbstauskunft als Mitglied, CSV | Abschnitt „TERMINRÜCKMELDUNGEN" mit den eigenen Antworten |
| RM-18 | Update von 1.6.1 über den Assistenten | Log nennt vier Spalten, Tabelle, drei Fremdschlüssel, Einstellung; zweiter Lauf ohne Fehler |
| RM-19 | Eigenständig über „Anträge" gestellten Antrag zum Termin verknüpfen: Absage mit Bemerkung, dann Bemerkung ändern, dann Zusage | Bemerkungsänderung ändert die Begründung des Antrags nicht; Zusage löscht den Antrag nicht — er bleibt offen |
| RM-20 | Admin löscht einen von der Rückmeldung erzeugten Antrag unter „Anträge"; danach nur die Bemerkung zur Absage ändern; danach Zusage, dann erneut Absage mit Bemerkung | Bemerkungsänderung legt keinen neuen Antrag an; nach dem Wechsel Zusage → Absage entsteht ein neuer, offener Antrag |
| RM-21 | Entschuldigungspflicht nachträglich für eine Terminart ausschalten, die bereits offene Anträge aus Absagen hat | Die bestehenden Anträge bleiben verknüpft und offen, sichtbar unter „Anträge"; keine automatische Änderung |
| RM-22 | Absage mit Begründung, Admin lehnt den Antrag unter „Anträge" ab, danach Zusage, danach erneut Absage mit Begründung | Zusage nach abgelehntem Antrag gelingt (kein Fehler); der abgelehnte Antrag bleibt sichtbar unverändert; die erneute Absage legt einen neuen, offenen Antrag an — zwei Anträge insgesamt, einer abgelehnt, einer offen |
| RM-23 | Absage mit Begründung bei einer Terminart mit Entschuldigungspflicht, danach unter „Anträge" einen zweiten Abwesenheitsantrag zum selben Termin stellen | Der zweite Antrag wird abgewiesen, der Dialog bleibt offen und meldet, dass es zu diesem Termin bereits einen Antrag dieser Art gibt; unter „Anträge" steht weiterhin genau einer |
| RM-24 | Manager öffnet Rückmeldungen eines Termins, klickt ohne zu entsperren auf eine Aktion einer fremden Zeile; dann das Schloss 🔒 im Spaltenkopf „Aktion" klicken und erneut versuchen; danach Modal schließen und neu öffnen | Erster Klick ändert nichts, Knöpfe zeigen den Hinweis „Zum Ändern zuerst entsperren"; nach dem Entsperren funktionieren sie; ist der Manager selbst in der Liste, ist seine eigene Zeile von Anfang an bedienbar; nach erneutem Öffnen ist der Dialog wieder gesperrt (OI-63) |
| RM-25 | Manager öffnet die Rückmeldungen eines Termins, zu dem ein Mitglied ohne Benutzerkonto und eines mit gesperrtem Konto erwartet sind, beide ohne Antwort; danach für eines von beiden eine Zusage eintragen (zuvor über das Schloss 🔒 entsperren); danach „Druckansicht“ | Beide offenen Zeilen zeigen „kein Zugang“ mit Tooltip, der Filterknopf „Keine Antwort (n, davon 2 ohne Zugang)“; nach der Zusage verschwindet das Kennzeichen dieser Zeile und die Zahl sinkt auf 1; die Druckansicht nennt „davon 1 ohne Zugang“; als Mitglied mit „Namen sichtbar“ erscheint nichts davon (OI-109) |
| RM-26 | Termin mit Zusage, „unsicher“ und Absage im Dashboard auf einen anderen Tag legen; Rückfrage erst mit „Abbrechen“, dann erneut speichern und „Zurücksetzen“ | Rückfrage nennt 2 Rückmeldungen; Abbrechen lässt den Dialog offen und speichert nichts; „Zurücksetzen“ speichert, Toast nennt „2 Rückmeldungen zurückgesetzt“, nur die Absage bleibt (OI-124) |
| RM-27 | wie RM-26 in der Check-in-App (Liste → Termin bearbeiten → Uhrzeit ändern), „Beibehalten“ | Termin verlegt, alle drei Rückmeldungen bleiben (OI-124) |
| RM-28 | Serie: „Dieser und alle folgenden“ mit neuer Uhrzeit, wenn an folgenden Terminen Zusagen vorliegen | Rückfrage nennt Zahl der Termine und Rückmeldungen; Titel- oder Ortsänderung fragt nicht (OI-124) |

### Terminliste der PWA (seit 1.10.0)

Automatisiert: `responses_api` (Fenster, Sichtbarkeit bis Tagesende, Sortierung),
`pwa_termine_frontend`.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| PWA-TL-1 | Tab „Termine" öffnen | Chronologisch, Monatsüberschriften, alles zugeklappt |
| PWA-TL-2 | Verein ohne Terminrückmeldung | Tab sichtbar, zeigt die Termine der nächsten acht Wochen |
| PWA-TL-3 | Rückmeldetermin in mehr als acht Wochen | erscheint, im Folgejahr mit Jahreszahl („Mai 2027") |
| PWA-TL-4 | Infokarte ohne Beschreibung | seit 1.12.0 aufklappbar, der Körper trägt „Entschuldigen“ |
| PWA-TL-5 | Rückmeldekarte aufklappen, zusagen | Chip wechselt auf „✓ zugesagt", Karte bleibt offen |
| PWA-TL-6 | Heute begonnener Rückmeldetermin | sichtbar, Chip „hat begonnen" bzw. eigene Antwort, keine Knöpfe |
| PWA-TL-7 | Badge | zählt nur offene Rückmeldungen, deren Frist noch läuft (seit 1.12.0; vorher bis Terminbeginn) |
| PWA-TL-8 | Am 20.12. öffnen | Januartermine des Folgejahres sichtbar |
| PWA-TL-9 | Offline | Hinweis nur an Rückmeldekarten |
| PWA-TL-10 | Infokarte aufklappen, „Entschuldigen“ ohne Begründung (seit 1.12.0) | Hinweis „Bitte eine Begründung angeben“, Feld fokussiert, nichts eingereicht |
| PWA-TL-11 | wie TL-10 mit Begründung | Chip „⏳ Entschuldigung beantragt“, Knopf „Zurückziehen“; Dashboard → Anträge zeigt den offenen Antrag |
| PWA-TL-12 | „Zurückziehen“ | Rückfrage; danach Antrag gelöscht, Karte bietet wieder „Entschuldigen“ |
| PWA-TL-13 | Antrag im Dashboard ablehnen bzw. genehmigen | Chip „Entschuldigung abgelehnt“ mit erneutem „Entschuldigen“ bzw. „✗ entschuldigt“ ohne Knopf |
| PWA-TL-14 | Heute begonnene Infokarte ohne Antrag | Chip „hat begonnen“, kein „Entschuldigen“ |
| PWA-TL-15 | Als Manager, Terminplanung an: Tab „Termine“ (seit OI-123) | Plus-Knopf rechts neben „Kommende Termine“; als Mitglied (user) kein Knopf |
| PWA-TL-16 | Plus → Termin der eigenen Gruppe nächste Woche anlegen | Datum/Uhrzeit leer vorbelegt; Toast „Termin erstellt“, Karte erscheint in der Liste |
| PWA-TL-17 | Plus → Termin gestern oder Infotermin in drei Monaten anlegen | Toast „… erscheint nicht in deiner Liste (…)“; Termin im Dashboard vorhanden |
| PWA-TL-18 | Anwesenheit aus, Terminplanung an, als Manager | Kein Tab „Anwesenheitsliste“; Plus-Knopf im Tab „Termine“ öffnet den Dialog, Speichern und Abbrechen funktionieren |
| PWA-TL-19 | Manager ohne kommende Termine | Tab „Termine“ sichtbar mit „Keine Termine in den nächsten acht Wochen.“ und Plus-Knopf |
| PWA-TL-20 | Manager: kommende Karte aufklappen (seit OI-125) | „✎ Bearbeiten“ unten rechts; nicht bei begonnenen Terminen, nicht für Mitglieder |
| PWA-TL-21 | Bearbeiten → Titel ändern → Speichern | Toast „Termin aktualisiert“, Karte zeigt neuen Titel |
| PWA-TL-22 | Bearbeiten → „Termin löschen“ bei Termin mit Rückmeldungen | Rückfrage nennt Zahl der Rückmeldungen/Anträge; nach „Löschen“ Toast „Termin gelöscht“, Karte weg |
| PWA-TL-23 | „Termin löschen“ bei Termin mit Erfassung (Check-in-Fenster vor Beginn) | Hinweis „…bitte im Dashboard löschen“, nichts gelöscht |
| PWA-TL-24 | „Termin löschen“ bei Serientermin | Rückfrage mit „Nur dieser Termin, die Serie bleibt bestehen“; Dashboard zeigt den Tag als Ausnahme |

### Anträge in der Anwesenheitsliste der PWA (seit 1.12.0)

Automatisiert: `responses_api` (pending_exceptions), `pwa_termine_frontend`.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| PWA-AL-1 | Als Manager Tab „Liste“, Termin mit offenen Anträgen | Oben „⏳ n offene Anträge“; betroffene Zeilen tragen „⏳ Entschuldigung“ bzw. „⏳ Zeitantrag 19:55 Uhr“, zugeklappt |
| PWA-AL-2 | Antrag aufklappen | Begründung, „Genehmigen“ und „Ablehnen“ |
| PWA-AL-3 | Entschuldigung genehmigen | Zeile „✗ entschuldigt“, Antrag verschwindet, Zähler sinkt |
| PWA-AL-4 | Zeitantrag genehmigen | Zeile anwesend mit der beantragten Ankunft |
| PWA-AL-5 | Ablehnen | Rückfrage; danach Antrag weg, Zeile unverändert |
| PWA-AL-6 | Eigener Antrag des Managers | Hinweis „Eigener Antrag …“, keine Knöpfe |
| PWA-AL-7 | Entschuldigt-Zeile, Knopf ✗ | Rückfrage „Entschuldigt-Eintrag entfernen“; danach abwesend, der Antrag bleibt genehmigt |
| PWA-AL-8 | Antrag zu einem Termin außerhalb des Check-in-Fensters | Termin steht nicht in der Auswahl der Liste — bewusst, die Liste ist für den laufenden Termin; entschieden wird unter „Offene Anträge“ (siehe PWA-OA), im Dashboard oder am Tag |
| PWA-AL-9 | Termin wählen, wieder abwählen, dann „Gruppe“/„Register“ antippen | Umschalter verschwindet mit der Abwahl; keine Liste des vorigen Termins |
| PWA-AL-10 | Kein Termin im Zeitfenster | Hinweis auf „➕ Termin anlegen“ statt leerer Fläche |
| PWA-AL-11 | Termin gewählt, Tab wechseln und zurück | Termin bleibt gewählt, Liste steht wieder da |

### Offene Anträge in der Check-in-App (FI-24)

Automatisiert: `exceptions_pending_api` (Serverfelder), `self_decision_unit` (Sperrregel), `pending_requests_pwa_frontend` (Verdrahtung). Als Manager anmelden, Anwesenheit eingeschaltet; mindestens je eine Entschuldigung und ein Zeitantrag zu einem kommenden und einem vergangenen Termin außerhalb des Check-in-Fensters.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| PWA-OA-1 | Tab „Liste“ öffnen | Oben Umschalter „Anwesenheit \| Offene Anträge (n)“; „Anwesenheit“ gewählt, bisherige Ansicht unverändert. Als Mitglied (Rolle user) oder ohne Anwesenheit: kein Umschalter |
| PWA-OA-2 | Zahl am Umschalter | Entspricht der Zahl offener Anträge im Dashboard; ohne offene Anträge steht „Offene Anträge“ ohne Zahl |
| PWA-OA-3 | „Offene Anträge“ antippen | Terminauswahl und Liste verschwinden; Abschnitte „Kommende Termine“ (aufsteigend, heute zählt dazu) und „Vergangene Termine“ (neueste zuerst), nur wenn befüllt |
| PWA-OA-4 | Kopfzeile eines Termins | Datum, Beginn, Titel; die Terminart nur, wenn sie vom Titel abweicht |
| PWA-OA-5 | Antrag zugeklappt/aufgeklappt | Zugeklappt nur „Entschuldigung“ bzw. „Zeitantrag 19:45 Uhr“, ohne Begründung; aufgeklappt Begründung, Genehmigen, Ablehnen |
| PWA-OA-6 | Zeitantrag mit Erfassung, aufgeklappt | „erfasst: 19:52 Uhr“ bzw. „entschuldigt“ je nach Erfassung |
| PWA-OA-7 | Zeitantrag ohne Erfassung, aufgeklappt | „keine Erfassung“ |
| PWA-OA-8 | Antrag genehmigen | Antrag verschwindet, Zahl am Umschalter sinkt; ist ein Termin leer, verschwindet auch seine Kopfzeile, ebenso ein leerer Abschnitt |
| PWA-OA-9 | Antrag ablehnen | Rückfrage; nach Bestätigung Antrag weg, Zahl sinkt; Erfassung des Mitglieds unverändert |
| PWA-OA-10 | Nach einer Entscheidung zurück zu „Anwesenheit“ | Liste lädt einmal neu und zeigt die Folge der Entscheidung (z. B. „entschuldigt“) |
| PWA-OA-11 | Eigener Antrag des Managers (zweites aktives Verwalterkonto vorhanden) | Statt der Knöpfe der Hinweis „Eigener Antrag – bitte im Dashboard von jemand anderem entscheiden lassen.“ |
| PWA-OA-12 | Verein mit nur einem Verwalterkonto: eigener Antrag | Knöpfe vorhanden, Genehmigung möglich |
| PWA-OA-13 | Keine offenen Anträge | Hinweis „Keine offenen Anträge.“ |
| PWA-OA-14 | Tab wechseln und zurück zu „Liste“ | „Anwesenheit“ ist wieder gewählt; Zahl neu geladen |
| PWA-OA-15 | Offline (Flugmodus) | Genehmigen und Ablehnen gesperrt; Ladefehler erscheint als Hinweis, die Ansicht bleibt bedienbar |
| PWA-OA-16 | Breite 375 px | Umschalter, Kopfzeilen und Antragszeilen ohne waagerechtes Scrollen |

### Anträge in der Anwesenheitsliste des Dashboards (OI-87)

Automatisiert: `self_approval_api` (Serverregel, Flag, Kennzeichnung), `attendance_requests_frontend` (Verdrahtung).

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| DA-1 | Als Manager einen Termin mit offenen Anträgen wählen | Über der Liste „⏳ offene Anträge n“ (reine Anzeige); betroffene Zeilen tragen „⏳ Entschuldigung“ bzw. „⏳ Zeitantrag HH:MM Uhr“, Begründung im Tooltip |
| DA-2 | „Antrag genehmigen“ an einer Zeile | Antragsdialog mit Status „genehmigt“, Mitglied/Termin/Art gesperrt; nach dem Speichern zeigt die Zeile „⚠ Entschuldigt“ bzw. die beantragte Ankunft, ohne Neuladen |
| DA-3 | „Antrag ablehnen“ | Dialog mit Status „abgelehnt“; danach ist der Hinweis weg, die Anwesenheit unverändert |
| DA-4 | Eigener Antrag des angemeldeten Verwalters | Keine Entscheidungsknöpfe, stattdessen „Eigener Antrag – ein anderer Verwalter entscheidet“ |
| DA-5 | Verein mit **einem** Verwalterkonto: eigener Antrag | Knöpfe vorhanden, Genehmigung möglich; Antragsliste zeigt danach „selbst genehmigt“ |
| DA-6 | Genehmigte Entschuldigung, danach Bereich „Anwesenheit“ ohne Termin-Filter | Der Eintrag steht sofort in der Gesamtliste (Zwischenspeicher verworfen) |

### Ladeanzeige und Timeout (OI-85, nach 1.12.0)

Automatisiert: `api_loading_frontend` (statisch). Einen langsamen Server stellt man im Browser
nach: DevTools → Netzwerk → Drosselung, oder in der Konsole `fetch` durch eine nie
antwortende Fassung ersetzen, die auf `signal` hört.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| LT-1 | Antwort unter 300 ms | Kein Balken, kein Flackern |
| LT-2 | Antwort nach etwa 2 s | Schmaler Balken am oberen Rand, die Seite bleibt bedienbar; verschwindet mit der Antwort |
| LT-3 | Zwei Anfragen, die erste schnell, die zweite langsam | Balken bleibt, bis auch die zweite fertig ist |
| LT-4 | Server antwortet nicht, lesend (Liste öffnen) | Nach 20 s „Der Server antwortet nicht. Bitte erneut versuchen.“ |
| LT-5 | Server antwortet nicht, speichernd (Eintrag anlegen) | Nach 20 s „… Ob gespeichert wurde, ist unklar …“ — nicht „fehlgeschlagen“ |
| LT-6 | PWA, wie LT-4 | Meldung wie LT-4, **kein** Offline-Hinweis |
| LT-7 | Einstellungen → Löschfristen ausführen bzw. Update holen bei langsamem Server | Kein Abbruch nach 20 s |

### Startkette (OI-121, unveröffentlicht)

Automatisiert: `startup_chain_frontend` (statisch), `tests/browser/startup-chain.mjs`
(Wartestufen, Wiederholung, Abmelderegel). Von Hand im Mobilfunk bzw. mit Drosselung
(DevTools → Netzwerk → „Slow 4G").

| ID | Szenario | Erwartetes Ergebnis |
|----|----------|---------------------|
| SK-1 | Check-in-App mit gespeicherter Anmeldung öffnen | Logo und „Wird geladen …", **nie** das Anmeldeformular; danach der Hauptbildschirm |
| SK-2 | Check-in-App ohne gespeicherte Anmeldung öffnen | Sofort das Anmeldeformular |
| SK-3 | Wie SK-1, Netz vorher abschalten | „Server nicht erreichbar." mit „Erneut versuchen" und „Mit anderem Konto anmelden"; Netz an, „Erneut versuchen" → App erscheint, ohne neue Anmeldung |
| SK-4 | Wie SK-3, dann „Mit anderem Konto anmelden" | Anmeldeformular; nach Neuladen weiterhin das Formular (Zugang verworfen) |
| SK-5 | Konto im Dashboard deaktivieren, dann Check-in-App öffnen | Anmeldeformular |
| SK-6 | Check-in-App: Tab „Verlauf" direkt nach dem Start | Einträge mit Farbpunkt der Terminart |
| SK-7 | Dashboard neu laden, Bereich „Mein Profil" | Ansicht steht, Name in der Kopfzeile folgt kurz danach, Versionsnummer erscheint |
| SK-8 | Admin mit mindestens einer Tätigkeitsart: Dashboard neu laden, Bereich „Zeiterfassung" | Bereich lädt; im Netzwerk `activity_types` nur einmal |

### CSS-Bündel (OI-120, unveröffentlicht)

Automatisiert: `css_bundle_unit`, `assets`, `asset_caching_http`, `tests/browser/cache-reuse.mjs`.

| ID | Szenario | Erwartetes Ergebnis |
|----|----------|---------------------|
| CB-1 | Dashboard mit leerem Cache öffnen, Netzwerkliste | Genau eine CSS-Anfrage `css/v<Version>/main.css`, Antwort ohne `@import` |
| CB-2 | Anmeldeseite mit leerem Cache öffnen | Genau eine CSS-Anfrage `css/v<Version>/login.css` |
| CB-3 | Layout, Farben, Dunkelmodus und Druckansicht von Dashboard und Anmeldeseite | Unverändert gegenüber der Version davor |

### Kompression (OI-120, unveröffentlicht)

Automatisiert: `css_bundle_unit`, `assets`, `asset_caching_http`.

| ID | Szenario | Erwartetes Ergebnis |
|----|----------|---------------------|
| KO-1 | Dashboard mit leerem Cache öffnen, Netzwerkliste | CSS-, JS- und HTML-Antworten tragen `content-encoding: gzip` |
| KO-2 | `api/api.php?resource=ping` und `reset_password.php` aufrufen | Antworten ohne `content-encoding` |
| KO-3 | Eine Seite der Check-in-App neu laden (F5) | Dateien kommen mit 304, nicht mit 200 |

### Status-Chips (OI-86, 1.13.0)

Automatisiert: `filter_chips_unit` (Node), `filter_chips_frontend` (statisch).

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| CHIP-01 | Anträge öffnen | Vier Chips, Summe der Status = „Alle“, „Alle“ aktiv in Primärfarbe, Zurücksetzen-Knopf sichtbar und ausgegraut |
| CHIP-02 | Anträge: „Ausstehend“ klicken | Nur ausstehende; Zähler der übrigen Chips bleiben stehen (facettierte Zählung); Zurücksetzen wird bedienbar |
| CHIP-03 | Anträge: Typ wählen | Alle Zähler sinken passend |
| CHIP-04 | Zurücksetzen | Chip „Alle“, Felder leer, Jahr unverändert, Knopf wieder ausgegraut |
| CHIP-05 | Arbeitszeit mit laufender Sitzung | Sitzung zählt nur unter „Läuft“; der Chip „Stunden“ ändert sich beim Chipwechsel nicht |
| CHIP-06 | Mitglieder öffnen | „Aktiv“ vorausgewählt, keine Inaktiven in der Tabelle, Zurücksetzen ausgegraut |
| CHIP-07 | Mitglieder: „Inaktiv“ | Nur Inaktive, Zähler „Aktiv“ bleibt |
| CHIP-08 | Anwesenheit: Termin wählen, „Fehlend“ | Nur fehlende Mitglieder, Gruppierung zählt mit |
| CHIP-09 | Anwesenheit: „Fehlend“ aktiv, Termin zurück auf „Alle“ | Chip springt auf „Alle“, „Fehlend“ verschwindet |
| CHIP-10 | Termine: Chip anklicken | Nichts passiert, kein Handcursor; Kalender vollständig |
| CHIP-11 | Benutzer: Rolle wechseln | Liste lädt einmal; Zähler folgen der Rolle |
| CHIP-12 | Geräte: „Inaktiv“, Seite 2 | Bleibt im Filter |
| CHIP-13 | Branding-Primärfarbe ändern | Aktiver neutraler Chip und Zurücksetzen-Knopf folgen |
| CHIP-14 | Anträge, Arbeitszeit, Anwesenheit als `user` | Zähler nur über eigene Einträge; Terminfeld der Anwesenheit ausgeblendet; die Mitgliederverwaltung ist für `user` nicht erreichbar (Menüpunkt nur für Verwalter); Mitgliedsauswahl leer, siehe OI-91 |
| CHIP-15 | Schmales Fenster (375 px) | Chips umbrechen, Jahreskarte darunter, keine horizontale Scrollleiste |
| CHIP-16 | Leere Auswahl (Chip mit 0) in Benutzer, Geräte, Anwesenheitsliste | Hinweiszeile statt leerer Tabelle, keine Seitenknöpfe |
| CHIP-17 | Jede Ansicht mit Jahresbezug öffnen | Jahresauswahl einzeilig oben rechts, gleiche Breite und Höhe in allen Ansichten |
| CHIP-18 | Statistik öffnen | Sechs Anzeige-Chips im Kopf (Termine, Anwesend, Entschuldigt, Unentschuldigt, Pünktlichkeit, Zuverlässigkeit), keine Kennzahlkarten mehr; Filterleiste wie in den übrigen Ansichten |
| CHIP-19 | Statistik: Gruppe wählen, dann zurücksetzen | Zurücksetzen wird bedienbar und wieder ausgegraut wie in den Listen; Jahr bleibt |
| CHIP-20 | Statistik als `user` | Mitgliedsfeld ausgeblendet, Filterleiste bricht nicht um |
| CHIP-21 | Gruppen & Terminarten öffnen | Über jeder Tabelle eine Chipzeile mit „Alle“ vorgewählt; Summe der hinteren Chips ergibt „Alle“; ein Klick filtert die Tabelle |
| CHIP-22 | Untergruppen-Bezeichnung in den Einstellungen ändern | Der dritte Gruppen-Chip trägt das neue Wort |
| CHIP-23 | Tätigkeitsarten mit einer ausgemusterten Art | Chip „Ausgemustert“ zählt sie; ein Klick zeigt nur sie in der Tabelle |
| CHIP-24 | Schmales Fenster (375 px), alle Ansichten | Label über dem Feld, Jahresauswahl volle Breite, keine horizontale Scrollleiste |
| CHIP-25 | Statistik: Maus über „Pünktlichkeit“ | Tooltip nennt gemessene Ankünfte und Termine wie früher der Kartentext |
| CHIP-26 | Statistik mit abgeschalteter Pünktlichkeit | Der Chip fehlt ganz, die übrigen rücken auf |
| CHIP-27 | Arbeitszeit: Tätigkeit wählen | Der Chip „Stunden“ folgt der Tätigkeit, nicht dem Statuschip; sein Tooltip nennt den Bezug |
| CHIP-28 | Gruppen: Chip „Register“ klicken | Nur Untergruppen in der Tabelle, Zähler bleiben stehen |
| CHIP-29 | Geräte: Typ „Virtuelle Station“ wählen | Chips zählen nur noch Kiosk-Geräte, Zurücksetzen wird bedienbar |
| CHIP-30 | Alle Ansichten ohne gesetzten Filter | „Filter zurücksetzen“ ist sichtbar, ausgegraut und nicht klickbar |
| CHIP-31 | Statistik mit mehreren Gruppen | Unter jeder Gruppenüberschrift ein Chip „Durchschnitt“ mit der Quote dieser Gruppe (bestätigte Anwesenheiten je möglicher Mitglied-Termin-Paare, gleicher Wert wie der Server rechnet) |
| CHIP-32 | Statistik in einem Jahr mit zu wenigen Messungen | Der betroffene Chip zeigt „–“, die Begründung steht zusätzlich als Text unter der Chipzeile (nicht nur im Tooltip) |

---

### Offene Punkte (FI-17)

Automatisiert: `php tests/run.php open_items_api`, `open_items_frontend`.

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| OP-1 | Mitglied mit je einer offenen Rückmeldung, einem wartenden Antrag und einer wartenden Arbeitszeit öffnet Dashboard → Mein Profil | Karte „Offene Punkte“ ganz oben, je eine Zeile korrekt beschriftet mit Termin/Antrags-/Arbeitszeitangaben |
| OP-2 | Mitglied ohne offene Punkte öffnet die Karte | „Nichts offen ✓“, Karte bleibt sichtbar |
| OP-3 | In der Karte auf die Rückmeldungs-Zeile tippen, im Dialog antworten und schließen | Rückmeldungsdialog öffnet sich passend zum Termin; nach dem Schließen ist die Zeile aus der Karte verschwunden |
| OP-4 | PWA öffnen: einmal ohne offene Punkte, einmal mit offener Rückmeldung | Ohne Punkte kein Block im Tab „Erfassen“; mit offener Rückmeldung ist der Block beim ersten Erscheinen aufgeklappt |
| OP-5 | Block manuell zuklappen, App wechseln (bzw. `visibilitychange`) und zu „Erfassen“ zurückkehren, ohne dass sich die Zahl offener Rückmeldungen erhöht hat | Block bleibt zugeklappt |
| OP-6 | Im aufgeklappten Block auf eine Rückmeldungs-Zeile tippen | Wechsel zu Tab „Termine“, passende Karte aufgeklappt und ins Bild gescrollt; Antrags- bzw. Arbeitszeit-Zeilen führen stattdessen zu Tab „Verlauf“ |
| OP-7 | Antrag ablehnen, danach im Verlauf und in der Übersicht (Karte/Block) prüfen; nach 14 Tagen (Systemzeit vorstellen oder `approved_at` in der DB zurückdatieren) erneut prüfen | Abgelehnter Antrag erscheint mit Chip „abgelehnt“ im Verlauf und in der Übersicht (DB-Spalte `approved_at`, API-Feld `decided_at`); nach 14 Tagen weder in der Übersicht noch im PWA-Verlauf, da auch dieser Ablehnungen auf 14 Tage begrenzt |
| OP-8 | Termin in 20 Tagen mit offener Rückmeldung | Erscheint weder in der Karte noch im PWA-Block (außerhalb des 14-Tage-Horizonts) |
| OP-9 | PWA, Tab „Termine“: mehrere offene Rückmeldungen, davon eine zu einem Termin in 20 Tagen | Zähler am Tab „Termine“ zählt nur Rückmeldungen der nächsten 14 Tage, gleiche Zahl wie im Block „Offene Punkte“ |
| OP-10 | PWA: Antrag stellen, danach 20 neuere Verlaufseinträge (Anwesenheiten) anhäufen, ohne über den Antrag zu entscheiden | Der seit Wochen wartende Antrag erscheint weiterhin im Verlauf, auch wenn 20 neuere Einträge existieren |

---

## 24. Untergruppen (seit 1.8.0)

Automatisiert: `php tests/run.php groups_unit`, `subgroups_api`, `subgroups_frontend`,
`migrations`. Manuell:

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| UG-1 | Keine Gruppe als Untergruppe markiert: Anwesenheitsliste (Dashboard und PWA) und Namensliste der Terminrückmeldung öffnen | Verhalten wie vor 1.8.0 — kein Umschalter bzw. Umschalter nur mit „Alphabetisch" und „Gruppe"; alphabetisch nach Nachname sortiert |
| UG-2 | Ein Mitglied zwei als Untergruppe markierten Gruppen zuordnen (z. B. Klarinette **und** Saxophon), Anwesenheitsliste eines gemeinsamen Termins auf die dritte Umschalterstufe stellen | Das Mitglied erscheint in **beiden** Abschnitten; darüber steht die Hinweiszeile, dass Mitglieder in mehreren Abschnitten stehen |
| UG-3 | `sort_order` zweier Untergruppen in der Verwaltung vertauschen, Liste neu laden | Die Abschnitte erscheinen in der neuen Reihenfolge, nicht mehr alphabetisch |
| UG-4 | In den Einstellungen die Bezeichnung ändern (z. B. „Register" → „Stimme") | Die dritte Umschalterstufe, der Sammelabschnitt „Ohne <Wort>" und das Feld in der Gruppenverwaltung zeigen das neue Wort — im Dashboard **und** in der Check-in-PWA |
| UG-5 | Umschalter auf „Untergruppe" stellen, Seite neu laden (Dashboard und PWA je einmal) | Die Wahl bleibt erhalten, kein Rücksprung auf „Alphabetisch" |
| UG-6 | Mitglied ohne Untergruppenzuordnung in einer Liste mit aktivem Umschalter „Untergruppe" | Es erscheint im Abschnitt „Ohne <Wort>" am Ende der Liste |

---

## 25. Terminserien, Feiertage, Anlegen im Kalender (1.11.0)

Automatisiert: `php tests/run.php recurrence_unit`, `holidays_unit`, `appointment_series_api`,
`appointment_series_frontend`, `demo_mode`, `migrations`. Manuell (Admin, sofern nicht anders
angegeben):

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| TS-1 | Kalender → leerer Dienstag anklicken, im Dialog „Wiederholen" einschalten | Dialog mit vorbelegtem Datum; Dienstag als Wochentag vorausgewählt; „Bis" auf Datum + 3 Monate setzen |
| TS-2 | Im selben Dialog „Vorschau" | Datumsliste; Feiertage abgewählt mit Namen; Zähler „N von M ausgewählt"; Knopf „N Termine anlegen"; ein Tag abwählen lässt den Zähler sinken |
| TS-3 | „N Termine anlegen" | Meldung „Serie: … angelegt"; Kalender und Terminliste zeigen die neuen Termine mit dem Serien-Symbol |
| TS-4 | Einen Serientermin öffnen, Titel ändern, speichern, Auswahl „Dieser und alle folgenden" | Folgende Termine tragen den neuen Titel, frühere nicht; Kasten „Teil der Serie: jeden Di · 19:30 · bis …" oben im Dialog |
| TS-5 | Einen anderen Serientermin öffnen, ein Feld ändern, „Nur dieser" | Symbol wechselt auf „abgelöst" (halbtransparent); Dialog erneut geöffnet zeigt „Von der Serie abgelöst", keine Serienaktionen mehr |
| TS-6 | Serienkasten → „Serie fortsetzen …", neues Enddatum wählen, Vorschau, anlegen | Serie reicht bis zum neuen Datum; neue Termine im verlängerten Bereich |
| TS-7 | Serienkasten → „Regel ändern …", anderen Wochentag wählen, Vorschau | Hinweis, dass folgende Termine ersetzt werden; nach dem Anlegen folgt die Serie ab diesem Termin der neuen Regel, frühere Termine unverändert |
| TS-8 | Einen Serientermin löschen, Auswahl „Dieser und alle folgenden" | Serie endet an diesem Termin; folgende Termine verschwinden bzw. bleiben als abgelöste stehen, wenn sie Daten tragen |
| TS-9 | Serie mit „Serie fortsetzen" in ein Jahr verlängern, das im Jahresfilter bereits auswählbar ist, dorthin wechseln | Die neuen Termine sind sofort sichtbar, ohne die Seite neu zu laden (der Termin-Cache des Jahres wird invalidiert) |
| TS-9b | Dieselbe Serie in ein Jahr verlängern, das im Jahresfilter noch **nicht** auswählbar ist (z. B. erste Serie über einen Jahreswechsel hinaus) | Das Jahr erscheint im Filter erst nach dem Neuladen der Seite, obwohl die Termine schon in der Datenbank stehen (OI-79) |
| TS-10 | Als Manager: Serie anlegen (Kurzform von TS-1–TS-3) | Gelingt wie beim Admin |
| TS-11 | Als Nutzer ohne Verwaltungsrecht: Kalender öffnen, auf einen leeren Tag klicken | Keine Reaktion; keine Serienknöpfe im Termin-Popup |
| TS-12 | Bundesland in den Einstellungen wechseln (Termine → Kalender), zurück zum Kalender | Feiertagsnamen und -markierung ändern sich sofort, ohne Neuladen der Seite |
| TS-13 | Als Manager/Admin: Herkunftsfilter auf „Nur Serientermine" bzw. „Ohne Serientermine" stellen | Liste, Kalender und Anzeige-Chips „Vergangen"/„Kommend" zeigen nur die passende Teilmenge; „Filter zurücksetzen" stellt „Alle" wieder her |

---

## 26. Register (Gruppen, Statistik, Besetzung) — unveröffentlicht

Specs `docs/superpowers/specs/2026-10-01-register-statistik-besetzung-design.md` (Soll-Menge,
Abschnitt 3) und `2026-10-02-register-gruppe-besetzung-design.md` (ersetzt dort die Abschnitte 4
und 5) — OI-70, FI-14, OI-114. Automatisiert: `php tests/run.php subgroup_parent_api`,
`subgroup_parent_frontend`, `statistics_subgroups_api`, `subgroups_api`, `responses_staffing_unit`,
`responses_staffing_api`, `staffing_frontend`, dazu `tests/db/verify_statistics_parity.php`
(Gleichheitsprüfung) und `tests/db/apply_subgroup_parent.php` (Tabelle `subgroup_parents` auf
einer Testdatenbank anlegen, solange der Migrationsschritt fehlt, OI-116). Der Klickdurchgang
`tests/browser/click-through.mjs` (nur lokal) belegt, dass die Knöpfe unter der CSP etwas tun,
prüft aber weder Zahlen noch Balken.

Voraussetzung: Gruppen „Aktive“, „Jugend“, „Vorstandschaft“; mindestens zwei Register, eines mit
eigener Terminart (Registerprobe); ein Mitglied, das in „Vorstandschaft“ und einem Register steht;
eine Terminart mit Rückmeldung für „Aktive“ und eine für „Vorstandschaft“. Der Oberbegriff
(`subgroup_label`) steht unten als <Wort>. **Nach dem Update** (bzw. nach
`apply_subgroup_parent.php`) stehen alle Register ohne Gruppe — für REG-1 bis REG-6 zuerst die
Register ihren Gruppen zuordnen.

**Gruppen und Mitgliedschaftsregel**

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| REG-1 | Verwaltung → Gruppen, ein Register bearbeiten | Bei gesetztem Häkchen „Untergruppe“ erscheint „Gehört zu“ mit allen gewöhnlichen Gruppen außer der eigenen als Checkboxen; ohne Häkchen ist die Auswahl verborgen |
| REG-2 | Register „Aktive“ und „Jugend“ zuordnen, speichern, Gruppenliste ansehen | Das Register steht eingerückt unter **beiden** Gruppen; ein Register ohne Gruppe steht am Ende mit „ohne Gruppe — bitte zuordnen; bis dahin keine Registerstatistik“ |
| REG-3 | Register mit **einer** Gruppe zuordnen, in dem ein Mitglied steht, das nicht in dieser Gruppe ist | Hinweis „1 Mitglied(er) zusätzlich der Gruppe des Registers zugeordnet“; das Mitglied steht danach in der Gruppe |
| REG-4 | Dasselbe mit **zwei** Gruppen | Hinweis „… stehen in keiner der Gruppen des Registers — bitte prüfen“; niemand wird ergänzt oder entfernt |
| REG-5 | Gewöhnliche Gruppe, der ein Register zugeordnet ist, zur Untergruppe machen | Fehlermeldung, nichts gespeichert (`400`) |
| REG-6 | Mitgliederdialog: ein Register mit **einer** Gruppe anhaken | Die Gruppe wird mit angehakt; nach dem Speichern ggf. „Zusätzlich den Gruppen zugeordnet: …“ |
| REG-7 | Mitgliederdialog: ein Register mit **zwei** Gruppen anhaken, keine davon | Hinweis neben dem Register „in keiner seiner Gruppen: Aktive, Jugend“; Speichern gelingt, danach Warnhinweis „Steht in keiner der Gruppen des Registers: …“ |
| REG-8 | Mitgliederdialog: eine Gruppe abwählen, deren Register angehakt ist und keine weitere angehakte Gruppe hat | Das Register wird mit abgewählt |
| REG-9 | Terminart bearbeiten, Gruppenauswahl ansehen | Register eingerückt unter ihrer ersten Gruppe (nach Name), weitere Gruppen als Unterzeile, Hinweis „nur für eigene Termine, z. B. Registerprobe“ |

**Statistik**

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| REG-10 | Admin: Statistik ohne Gruppenfilter | Erst die gewöhnlichen Gruppen, danach die Register nach `sort_order`; Register ohne Gruppe fehlen; kein Hinweis „Untergruppe ohne Terminarten“ |
| REG-11 | Filter auf ein Register der Gruppen „Aktive“ und „Jugend“ | Unterzeile „<Wort> von Aktive, Jugend: Termine von Aktive, Jugend und eigene Termine“; Spalten = Terminarten von Aktive, Jugend und dem Register; **keine** Spalte „Vorstandssitzung“, auch wenn Vorstandsmitglieder im Register stehen; ein Jugendlicher im Register zählt mit seinen Jugendproben |
| REG-12 | Doppelspieler in zwei Registern, nur eines mit Registerprobe; Statistik des **anderen** Registers | Das Mitglied steht in beiden Tabellen; die Tabelle ohne eigene Registerprobe zeigt **keine** Spalte „Registerprobe“ des anderen Registers |
| REG-13 | Filter auf ein Register **ohne** Gruppe | Keine Tabelle, Kopfzahlen 0, kein Fehlerhinweis |
| REG-14 | Gewöhnliche Gruppe filtern (z. B. „Aktive“) | Keine Unterzeile; Spalten nur die eigenen Terminarten der Gruppe, wie bisher |
| REG-15 | User: Statistik, Filter auf das eigene Register | Registertabelle mit genau einer Zeile (die eigene); fremdes Register → 403 bzw. kein Eintrag im Filter |
| REG-16 | Statistik eines Mitglieds, das im gewählten Jahr eingetreten ist (Admin: Mitgliedsfilter), danach „📄 Bericht“ | Termine vor dem Eintritt zählen nicht, Kopfzahl „Termine“ = Termine, zu denen es erwartet war; im Bericht beginnt „Termine im Einzelnen“ mit dem Eintritt, Registertabellen tragen in der Überschrift den Zusatz „(<Wort> von …: Termine von … und eigene Termine)“ |

**Rückmeldung: Gliederung und Besetzung**

| ID | Testfall | Erwartetes Ergebnis |
|----|----------|---------------------|
| REG-17 | Admin: Rückmeldungsdialog eines Termins für „Aktive“, Gliederung „<Wort>“ | Kein eigener Block „Besetzung“; je Register eine zugeklappte Kopfzeile „▸ <Name> [Balken] ✓ x ? x ✗ x — x von n“ (Nullwerte grau), Chips und „von n“ über alle Zeilen bündig, am Ende „Ohne <Wort>“; Hinweis „n Mitglied(er) … in mehreren Abschnitten“ beim Doppelspieler |
| REG-18 | Kopfzeile anklicken, danach per Tastatur (Tab, Enter/Leertaste) | Abschnitt klappt auf und zu; der Fokus bleibt auf der Kopfzeile; Screenreader liest den Zustand (`aria-expanded`), nicht den Balken |
| REG-19 | „Alle aufklappen“ (rechts neben dem Umschalter), dann „Alle zuklappen“ | Alle Abschnitte öffnen bzw. schließen; Beschriftung wechselt; Fokus bleibt auf dem Knopf. Auf der Stufe „Gruppe“ dasselbe, bei „Alphabetisch“ kein Knopf |
| REG-20 | Chip „Ohne Antwort“ anklicken, danach eine Vergleichskachel (nach Beginn) | Alle Abschnitte offen, Kopfzeilen nicht klickbar, „Alle aufklappen“ verschwindet; die Zahlen der Kopfzeilen ändern sich **nicht** (zählen alle Mitglieder des Abschnitts). Filter aus → gemerkter Klappzustand kehrt zurück |
| REG-21 | Rückmeldungsdialog eines Termins für „Vorstandschaft“ | Die Stufe „<Wort>“ fehlt im Umschalter, obwohl Vorstandsmitglieder in Registern stehen |
| REG-22 | Register **ohne** Gruppe, das direkt einer Terminart zugeordnet ist (Registerprobe): Rückmeldung dieses Termins | Das Register erscheint als Abschnitt; auf Terminen für „Aktive“ erscheint es nicht |
| REG-23 | Rückmeldung im Dialog ändern (z. B. Zusage für ein Registermitglied eintragen) | Kopfzeile und Balken zeigen nach dem Speichern ohne Neuladen die neue Zahl |
| REG-24 | Mitglied (Rolle `user`) bei „Namen sichtbar“ | Gegliederte Liste mit Status, zugeklappt mit Kopfzeilen, ohne Bemerkungen |
| REG-25 | Mitglied (Rolle `user`) **ohne** „Namen sichtbar“ | Nur der Gesamtbalken, keine Registerzeilen, keine Namen |
| REG-26 | Check-in-App als Manager: Tab „Rückmeldungen“, Karte eines Termins mit Registermitgliedern, „Wer hat geantwortet?“ öffnen | Dieselbe gegliederte Liste wie im Dashboard mit Namen, auch bei Terminen **ohne** „Namen sichtbar“; Kopfzeilen klappen per Tipp; kein Block „Besetzung“, kein Knopf „Alle aufklappen“ |
| REG-27 | REG-26 bei 320 px Breite | Kein waagerechtes Scrollen, Kopfzeilen umbrechen lesbar, Balken bleibt sichtbar |
| REG-28 | Admin: Druckansicht der Rückmeldungen desselben Termins | Am Kopf Tabelle „Besetzung“ mit Spalten <Wort>, Zusagen („x von n“), Unsicher, Absagen, Offen, „Mehrfach eingeteilt“ (leer bei 0), nur Register, die zum Termin passen; die Gliederung darunter bleibt nach Terminart-Gruppe. Bei einer Vorstandssitzung keine Tabelle |
| REG-29 | Admin: Chips oben im Rückmeldungsdialog nacheinander anklicken (Zusage, Unsicher, Absage, Ohne Antwort), denselben Chip ein zweites Mal | Keine eigene Filterleiste mehr; der Chip ist umrandet, die Tabelle zeigt nur diesen Status; zweiter Klick → wieder „Alle“, Fokus bleibt auf dem Chip. „Ohne Antwort“ trägt „davon n ohne Zugang“, wenn es solche gibt. Als Mitglied (Rolle `user`) sind die Chips nicht klickbar |

## 27. Gruppenzugehörigkeit mit Zeitraum — unveröffentlicht

Spec `docs/superpowers/specs/2026-10-05-gruppen-zeitraum-design.md` (OI-115). Automatisiert:
`php tests/run.php group_history_unit`, `group_history_api`, `group_history_frontend`, `group_history_read_api`,
`group_history_migrate_db`, dazu
`tests/db/verify_statistics_parity.php` (Gleichheit ohne Verlauf) und `tests/db/apply_group_history.php`
(Spalte und Tabelle auf einer Testdatenbank anlegen, solange der Migrationsschritt fehlt, OI-122).

Voraussetzung: Gruppen „Jugend“ und „Aktive“ mit je einer Terminart und regelmäßigen Terminen im
Vorjahr (vor und nach dem 01.06.); ein Mitglied in „Jugend“; ein Benutzer mit Rolle `user`, der mit
diesem Mitglied verknüpft ist.

| ID | Testfall | Erwartetes Ergebnis |
|---|---|---|
| GZ-1 | Mitglied anlegen und eine Gruppe ankreuzen | Kein Feld „Änderung gilt ab“, kein „seit“ bei der Gruppe; nach dem Speichern und erneuten Öffnen ebenfalls nicht |
| GZ-2 | Mitglied bearbeiten, nur den Namen ändern | Kein Feld „Änderung gilt ab“ |
| GZ-3 | Mitglied bearbeiten, ein Häkchen ändern; danach zurücksetzen | Feld erscheint mit heutigem Datum, `max` ist heute, Vorschau „X endet am … · Y ab …“; nach dem Zurücksetzen verschwindet das Feld wieder |
| GZ-4 | Wechsel Jugend → Aktive mit Datum 01.06. des Vorjahres speichern, Mitglied erneut öffnen | Aktive zeigt „seit 01.06.“, darunter „Bisher: Jugend bis 31.05.“ |
| GZ-5 | Statistik des Vorjahres nach GZ-4 | Das Mitglied steht in beiden Gruppentabellen, jeweils nur mit den Terminen seines Zeitraums; keine unentschuldigten Termine der Aktiven vor dem Wechsel; `summary.total_members` zählt es einmal je Gruppe |
| GZ-6 | Rückmeldedialog und Anwesenheitsliste eines Termins vor dem Wechsel | Das Mitglied steht unter der Gruppe Jugend, bei einem Termin nach dem Wechsel unter Aktive |
| GZ-7 | Anwesenheit „nach Mitglied“ im Vorjahr; ebenso für ein Mitglied, das heute in keiner Gruppe mehr steht | Termine beider Zeiträume erscheinen; beim Mitglied ohne heutige Gruppe die Termine der früheren Gruppen |
| GZ-8 | `PUT members` mit `groups_valid_from` in der Zukunft bzw. im falschen Format, danach mit unbekannter Gruppe in `group_ids`, danach für ein unbekanntes Mitglied | `422` (`field: groups_valid_from`); `400` (`field: group_ids`); `404`; jeweils ohne dass etwas gespeichert wurde |
| GZ-9 | CSV-Import mit geänderter Gruppe eines bestehenden Mitglieds; danach dieselbe Datei erneut | Ergebnis nennt „Gruppenänderungen gelten ab heute“, entfernte Gruppe steht im Verlauf bis gestern; zweiter Import: keine Änderung, `group_changes` 0 |
| GZ-10 | Als Mitglied (Rolle `user`) die Statistik einer ehemaligen Gruppe öffnen | Erreichbar, nur die eigene Zeile |
| GZ-11 | Eine Gruppe löschen, die im Verlauf eines Mitglieds steht | Kein Fehler; Verlaufszeile verschwindet mit der Gruppe |
| GZ-12 | Häkchen entfernen, speichern, am selben Tag wieder ankreuzen und speichern | Ausgangszustand: Gruppe gilt von Anfang an (kein „seit“), kein Verlauf („Bisher“ fehlt) |
| GZ-13 | Gruppe heute mit Datum von vor zwei Tagen ergänzen, dann mit Datum von vor drei Tagen wieder entfernen | Zuordnung weg, kein Verlaufseintrag (Korrektur, die Gruppe hat nie gegolten) |
| GZ-14 | Ein bestehendes Mitglied nachträglich einer Gruppe zuordnen, ohne das Datum zu ändern; Statistik des Vorjahres | Die Gruppe zählt erst ab heute; für das Vorjahr keine Termine dieser Gruppe — mit früherem „Änderung gilt ab“ erscheinen sie |
| GZ-15 | Selbstauskunft (Profil → „Meine Daten“, JSON und CSV) nach GZ-4 | Beendete Zuordnung mit Gruppe, von, bis steht in der Auskunft; die heutige Gruppe trägt ihr Beginndatum |

## 28. Kalender-Abo (FI-8) — unveröffentlicht

Spec `docs/superpowers/specs/2026-10-07-kalender-abo-design.md`. Automatisiert:
`php tests/run.php ical_unit`, `calendar_feed_api`, `calendar_feed_frontend`; Rückmelde-Link im Browser: CAL-13. Die Tabelle `calendar_feeds` legt
`php tests/db/apply_calendar_feed.php` an, solange der Migrationsschritt fehlt (OI-128).

| ID | Testfall | Erwartetes Ergebnis |
|---|---|---|
| CAL-1 | Schalter „Kalender-Abo“ aus | Karte im Profil fehlt; `…/api/calendar/<token>.ics` → 404 |
| CAL-2 | Schalter an, Profil als Mitglied öffnen | Karte mit „Abo-Link erzeugen“ |
| CAL-3 | Link erzeugen | Link, „Kopieren“, „In Kalender öffnen“, Warnhinweis; Status „noch nie abgerufen“ |
| CAL-4 | Link im Browser öffnen | `.ics`-Datei mit den Terminen der eigenen Gruppen |
| CAL-5 | Profil neu laden bzw. Bereich wechseln und zurück | Link nicht mehr sichtbar, Status „zuletzt abgerufen …“ |
| CAL-6 | Termin absagen, Feed neu laden | Termin fehlt; Schalter „Abgesagte …“ aus → Termin mit „✗“ |
| CAL-7 | „Neuen Link erzeugen“ | Rückfrage; alter Link → 404, neuer liefert |
| CAL-8 | „Abo beenden“ | Rückfrage; Link → 404; Karte zeigt wieder „Abo-Link erzeugen“ |
| CAL-9 | Konto ohne Mitglied | Hinweis, kein Knopf |
| CAL-10 | Link in Thunderbird/Outlook/Apple Kalender abonnieren (Vorprüfung automatisiert: `node tests/browser/ics-check.mjs` parst den Feed mit ical.js, dem Parser von Thunderbird) | Termine mit richtiger Uhrzeit, Ort, Rückmeldung im Titel |
| CAL-11 | Demo-Betrieb: Profil öffnen, Feed-URL abrufen | Hinweis „Im Demo-Betrieb nicht verfügbar.“, keine Knöpfe; Feed → 404 |
| CAL-12 | Öffentlich erreichbare Installation **ohne** Demo-Modus: Link in Google Kalender abonnieren | Termine erscheinen (verzögert) |
| CAL-13 | Im Kalender bei einem kommenden Termin mit Rückmeldung den Link „Rückmeldung geben“ (bzw. das URL-Feld) öffnen — einmal mit gespeicherter Anmeldung, einmal abgemeldet | Check-in-App öffnet den Tab „Termine“ mit aufgeklappter Karte genau dieses Termins, abgemeldet erst nach der Anmeldung; danach steht kein `#rueckmeldung=` mehr in der Adresse. Vergangene Termine und Terminarten ohne Rückmeldung tragen keinen Link |
| CAL-14 | Mitglied mit Mitgliedschaftszeitraum, der vor einem kommenden Termin endet; Feed abrufen. Danach einen Rückmelde-Link öffnen, dessen Termin nicht (mehr) in der Terminliste der App steht (z. B. aus einem älteren Kalenderstand, Termin inzwischen gelöscht) | Termin im inaktiven Zeitraum fehlt im Feed; Termine jenseits der 50 kommenden stehen ohne Link im Kalender. Der Link öffnet den Tab „Termine“ und zeigt „Dieser Termin steht nicht in deiner Terminliste.“ |

## 29. Teilen in Messenger (FI-28) — unveröffentlicht

Spec `docs/superpowers/specs/2026-12-03-fi-28-teilen-in-messenger-design.md`. Automatisiert:
`php tests/run.php share_text_unit`, `responses_staffing_api`, `polls_api`, `share_frontend`,
`responses_pwa_frontend`.

| ID | Testfall | Erwartetes Ergebnis |
|---|---|---|
| SHR-1 | Als Manager eine offene Abstimmung auswerten, „Teilen …“ neben „Kopieren“ | Dialog „Text für die Gruppe“: Titel, „Bitte bis … abstimmen:“, öffentlicher Link |
| SHR-2 | Abstimmung mit Standardfrist (00:00 am Tag des ersten Vorschlags) teilen | „bis einschließlich <Vortag>“ ohne Uhrzeit; Frist mit anderer Uhrzeit erscheint wörtlich |
| SHR-3 | Beendete oder abgeschlossene Abstimmung öffnen | Kein Linkkasten, kein „Teilen …“ |
| SHR-4 | Im Dialog „Kopieren“, dann Text in WhatsApp Web einfügen; Escape | Hinweis „Text kopiert“; der eingefügte Text samt Link stimmt; Escape schließt, Fokus zurück auf „Teilen …“; kein Knopf für einen bestimmten Messenger |
| SHR-5 | Als Manager die Rückmeldungen eines kommenden Termins mit Registern öffnen, „Teilen …“ | Zahlenzeile, Block „Besetzung:“ je Register („Zusagen von Erwarteten“), Rückmelde-Link; **kein Name** |
| SHR-6 | Rückmeldungen eines begonnenen Termins bzw. als Mitglied öffnen | Kein „Teilen …“ |
| SHR-7 | Check-in-App am Handy als Manager, Termin aufklappen, „Teilen“ | Teilen-Menü des Geräts mit dem Text; WhatsApp-Gruppe wählen, Text samt Link steht im Eingabefeld |
| SHR-8 | Check-in-App ohne Netz | „Teilen“ ausgegraut |
| SHR-9 | Check-in-App im Desktop-Browser ohne Teilen-Menü (z. B. Firefox) | „Text kopiert“ |
| SHR-10 | Geteilten Rückmelde-Link in der Gruppe antippen | Check-in-App öffnet die Karte des Termins (wie CAL-13) |
