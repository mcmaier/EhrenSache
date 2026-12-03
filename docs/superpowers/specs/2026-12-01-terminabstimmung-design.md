# Terminabstimmung ohne Konto (FI-26) — Design

**Stand:** 2026-12-01 · **Grundlage:** PR 13 von Christian (`chadam77`), „Gruppenabstimmungen“ ·
**Feature-Idee:** [FI-26](../../FEATURE-IDEAS.md#fi-26--terminabstimmung-mit-übernahme-in-den-termin)

## 1 · Warum

Viele Mitglieder haben weder ein EhrenSache-Konto noch eine Vereins-App (Check-in-App,
Konzertmeister o. ä.). Terminfindungen erreichen sie nur als **Link in einer Rundmail**, die der
Verein außerhalb von EhrenSache verschickt. Heute läuft das über Doodle oder die Messenger-Gruppe,
und das Ergebnis wird von Hand in einen Termin übertragen.

EhrenSache soll beides abdecken: Abstimmen ohne Konto über einen gemeinsamen Link, und aus dem
Ergebnis direkt einen oder mehrere reguläre Termine anlegen.

Zwei typische Fälle:

- **Gemeinsame Abstimmung:** Welche Uhrzeit für den Auftritt? → ein Termin.
- **Abstimmung je Gruppe:** Registerproben — alle Register stimmen über dieselben Vorschläge ab,
  jedes Register bekommt seinen eigenen Termin.

## 2 · Ziele, Nicht-Ziele, Anti-Ziele

**Ziele**
- Abstimmen über **einen** Link für alle, ohne Konto, im Browser, auf dem Telefon bedienbar.
- Ergebnis **je Abstimmung oder je Gruppe** in einen regulären Termin übernehmen.
- Wahlweise die Stimmen als **Zusagen** am entstandenen Termin eintragen.
- Abschaltbar über einen Feature-Schalter, Standard **aus**.

**Nicht-Ziele**
- Persönliche Links je Mitglied, Versand von Mails aus EhrenSache (der Verein verschickt selbst).
- Abstimmen in der Check-in-App oder mit Anmeldung (kann später folgen, nicht Teil dieses Vorhabens).
- Allgemeine Umfragen ohne Terminbezug ([FI-20](../../FEATURE-IDEAS.md#fi-20--einfache-umfragen)).
- Mehrere Termine aus einem Ergebnis, Schichten ([FI-9](../../FEATURE-IDEAS.md#fi-9--dienst--und-schichtplanung-für-veranstaltungen)).
- Eigene Vorschläge je Gruppe — alle Gruppen stimmen über **dieselben** Vorschläge ab.

**Anti-Ziele** (wäre ein Fehlschlag, auch wenn es technisch läuft)
- Eine Zusage am Termin, die das Mitglied nie gegeben hat, **ohne dass die Verwaltung das bewusst
  angeschaltet hat**. Deshalb ist „Zusagen übernehmen“ standardmäßig aus.
- Eine erfundene Absage: Wer die gewählte Option nicht angekreuzt hat, bleibt *ohne Rückmeldung*.
- Namen von Mitgliedern auf der öffentlichen Seite, lesbar für jeden, dem die Rundmail
  weitergeleitet wird.
- Eigene Gruppen am Termin. Wer erwartet wird, ergibt sich weiterhin allein aus der Terminart
  (Grundsatz „Sichtbarkeit über Terminart → Gruppe“, `docs/project_history.md`).
- Kein Update mehr: Der PR schaltete den Updater ab, das darf nicht mitkommen.

## 3 · Vertrauensniveau (entschieden)

**Doodle-Niveau.** Das Mitglied gibt Vor- und Nachnamen ein und wählt seine Gruppe; der Server
sucht genau **ein** aktives Mitglied dieser Gruppe mit diesem Namen (am heutigen Tag aktiv, Gruppe am
heutigen Tag zugeordnet; Abgleich ohne Groß-/Kleinschreibung und mit vereinheitlichten
Leerzeichen, wie `groupPollName()` im PR). Wer den Link und einen Namen kennt, kann unter fremdem
Namen abstimmen — **das ist in Kauf genommen**.

**Stimme ändern:** Stimmt derselbe Name in derselben Abstimmung erneut ab, **ersetzt** die neue
Stimme die alte. Eindeutig ist eine Stimme bei *je Gruppe* je **Mitglied und Gruppe** (wer in zwei
Registern spielt, stimmt in beiden getrennt ab), bei *gemeinsam* je **Mitglied**; die gewählte
Gruppe wird dort nur zur Anzeige mitgespeichert, eine neue Stimme mit anderer Gruppe ersetzt die
alte (meine Festlegung). Damit verrät die Seite nicht, ob jemand schon abgestimmt hat, und Verklicken
korrigiert das Mitglied selbst.

**Restrisiko, bewusst getragen:** Die Seite muss einen unbekannten Namen als Fehler melden, sonst
gingen Stimmen mit Tippfehlern still verloren. Damit lässt sich über den Link prüfen, ob ein Name
Mitglied einer der Gruppen ist. Gebremst wird das durch eine eigene Grenze für Stimmabgaben je IP
(wie im PR, `RateLimiter`, z. B. 30 je Minute) zusätzlich zur globalen Grenze für unangemeldete
Aufrufe. In `DATENSCHUTZ.md` beschreiben.

Mehrdeutige Namen (zwei gleichnamige aktive Mitglieder in der Gruppe): dieselbe Fehlermeldung wie
„nicht gefunden“, Hinweis auf die Verwaltung.

## 4 · Ablauf

### 4.1 Anlegen (Dashboard, Admin und Manager)

- Titel (Pflicht, ≤ 120 Zeichen), Beschreibung (optional, ≤ 2000 Zeichen).
- **Vorschläge:** 1 bis 50, je Tag, optional Beginn und Ende (Ende nicht vor Beginn, keine
  Dubletten). Dieselben für alle Gruppen.
- **Art:**
  - *gemeinsam* → eine **Terminart** wählen; teilnehmen dürfen die Gruppen dieser Terminart.
  - *je Gruppe* → **Gruppen** direkt wählen (typisch: Register/Untergruppen), mindestens eine.
- **Zwischenstände auf der öffentlichen Seite:** *aus* (Standard) oder *nur Zahlen*.
- Nach dem Speichern zeigt das Dashboard den Link zum Kopieren.

**Bearbeiten** ist erlaubt, bis die erste Stimme vorliegt (wie im PR). Danach nur noch Löschen
oder Abschließen. Löschen einer Abstimmung löscht ihre Stimmen, nicht die daraus entstandenen
Termine.

### 4.2 Abstimmen (öffentliche Seite, ohne Konto)

- Seite zeigt Titel, Beschreibung, Vorschläge als Ankreuzfelder (angekreuzt = „kann“), Felder
  Vorname, Nachname und Auswahl der Gruppe (Bezeichnung „Gruppe“ bzw. die Untergruppen-Bezeichnung
  aus den Einstellungen, `subgroup_label`, nur wenn alle Gruppen der Abstimmung Untergruppen sind).
- Bei *gemeinsam* stehen in der Auswahl die Gruppen der Terminart, bei *je Gruppe* die gewählten.
- Nach dem Absenden: Bestätigung, kein Knopf für eine weitere Stimme (eine erneute Stimme
  ersetzt serverseitig die alte, wird aber nicht beworben). Bei *nur Zahlen* darunter je Vorschlag die Anzahl der Kreuze —
  bei *je Gruppe* die Zahlen **der eigenen Gruppe**.
- Abgelaufene oder abgeschlossene Abstimmung: Hinweis, kein Formular.
- Wurde die Abstimmung zwischen Laden und Absenden geändert: Hinweis „bitte neu laden“ (Revision
  wie im PR).

### 4.3 Auswerten (Dashboard)

- Liste der Abstimmungen mit Status (offen / beendet / abgeschlossen), Ersteller, Anzahl Stimmen.
- Detail: je Gruppe eine Tabelle Mitglied × Vorschlag mit Kreuzen und Summen; Mitglieder der
  Gruppe ohne Stimme erscheinen als „keine Stimme“. Die Verwaltung sieht Namen, damit fremde
  Stimmen auffallen und die Übernahme nachvollziehbar ist.

### 4.4 Abschließen und übernehmen

- *gemeinsam:* einen Vorschlag wählen → ein Termin mit der Terminart der Abstimmung.
- *je Gruppe:* **je Gruppe** einen Vorschlag und eine **Terminart** wählen → je Gruppe ein Termin.
  **Zur Auswahl stehen nur Terminarten, deren Gruppen genau diese eine Gruppe sind** (entschieden:
  sperren statt warnen). So erwartet der Termin der Klarinetten nur die Klarinetten, und Statistik
  und Anwesenheitsliste bleiben sauber. Gibt es genau eine, ist sie vorbelegt. Gibt es keine,
  bietet der Dialog an, sie **mit einem Klick anzulegen** (Name vorbelegt, z. B. „Registerprobe
  Klarinette“, änderbar; Gruppe = diese Gruppe; übrige Einstellungen wie Farbe und Rückmeldung mit
  den Standardwerten neuer Terminarten, später in der Terminartenverwaltung änderbar; ist
  „Zusagen übernehmen“ angehakt, wird die neue Terminart mit erlaubter Rückmeldung angelegt, sonst
  wäre das Häkchen sofort gesperrt — meine Festlegung). Weil jede
  Gruppe ihre eigene Terminart hat, kollidieren die neuen Termine untereinander nie. Gruppen dürfen
  ausgelassen werden (kein Termin für sie).
- Titel des Termins: vorbelegt mit dem Titel der Abstimmung (bei *je Gruppe* plus Gruppenname),
  änderbar. Datum, Beginn, Ende aus dem Vorschlag. Ohne Uhrzeit im Vorschlag muss die Verwaltung
  einen Beginn angeben (`appointments.start_time` ist Pflicht). Ort optional.
- Häkchen **„Stimmen als Zusagen übernehmen“**, Standard aus, gilt für alle Termine dieses
  Abschlusses:
  - an: wer den gewählten Vorschlag angekreuzt hat **und** von der Terminart erwartet wird, bekommt
    in `appointment_responses` den Status `yes`. Alle anderen: keine Zeile.
  - Nur möglich, wenn die Terminart Rückmeldungen erlaubt (`responses_enabled`); sonst ist das
    Häkchen für diesen Termin gesperrt, mit Hinweis.
- Danach ist die Abstimmung **abgeschlossen** und schreibgeschützt; sie verweist auf die
  entstandenen Termine. Spätere Änderungen laufen über Termin und Rückmeldung.
- **Wessen Kreuze werden Zusagen** (meine Festlegung): am Termin von Gruppe X nur die Stimmen, die
  **in Gruppe X** abgegeben wurden, geschnitten mit den Erwarteten der Terminart. Bei *gemeinsam*
  alle Stimmen der Abstimmung, ebenfalls geschnitten mit den Erwarteten.
- **„Abgestimmt, aber nicht erwartet“** (meine Festlegung): Wer den gewählten Vorschlag angekreuzt
  hat, aber von der Terminart am Termindatum nicht erwartet wird (etwa weil sich die Terminart
  seit dem Anlegen geändert hat oder das Mitglied die Gruppe gewechselt hat), bekommt keine
  Zusage. Der Abschlussdialog nennt diese Mitglieder vorab mit Namen, nichts wird still verworfen.
- **Doppelte Termine** (meine Festlegung): Vor dem Anlegen läuft für jeden neuen Termin dieselbe
  Dublettenprüfung wie bei `POST appointments` (`findAppointmentConflict()`), auch der neuen
  Termine untereinander. Gibt es einen Konflikt, legt der Abschluss **nichts** an und nennt die
  Konflikte; die Verwaltung ändert Vorschlag, Terminart oder Uhrzeit und schließt erneut ab. Kein
  „trotzdem anlegen“.
- Ein Abschluss ist ein Vorgang (eine Transaktion): entweder entstehen alle Termine oder keiner.

### 4.5 Ende ohne Abschluss

Nach der **Frist** ist die Abstimmung **beendet**: keine Stimmen mehr, Abschließen bleibt möglich.
Standardfrist ist Mitternacht Europe/Berlin zu Beginn des ersten Vorschlagstages (der PR ließ sie
erst nach dem letzten Vorschlagstag enden — dann stimmt man über Termine ab, die schon vorbei sind).
Beim Anlegen lässt sich eine eigene Frist wählen: in der Zukunft, nicht nach dem ersten Vorschlag
(Beginn, ohne Uhrzeit Ende des Tages). Liegt die Standardfrist schon hinter uns (erster Vorschlag
heute), gilt der Beginn bzw. das Ende dieses Tages. Die Frist lässt sich auch nach Stimmen ändern
(`POST … {action: "deadline"}`), weil Verlängern gerade dann nötig ist; sie gehört nicht zur
Revision. Keine Schemaänderung: `expires_at` trägt die Frist, `deadline_is_default` im Detail
unterscheidet Standard von gewählt (Vergleich mit dem Standard der aktuellen Vorschläge).

## 5 · Weg (entschieden: B)

| Weg | Kurz | Abwägung |
|---|---|---|
| A · PR umbauen | zwei Tabellen, Vorschläge/Gruppen/Verwaltungsdaten als JSON | schnell, aber Auswertung mit Namen, Ergebnis je Gruppe und Übernahme laufen gegen das Modell |
| **B · eigenes Modell, Brauchbares aus dem PR** | normalisierte Tabellen, Übernahme über `responses.php` | mehr Arbeit, passt zu Konventionen und FI-26 — **gewählt** |
| C · Vorschläge als vorläufige Termine | Abstimmung über die vorhandene Rückmeldung | nutzt am meisten Bestehendes, aber vorläufige Termine müssten aus Kalender, Statistik, Check-in und Abo ausgefiltert werden |

**Aus dem PR übernommen** (mit Nennung, siehe 8): öffentliche Seite samt eigener CSP und
`Referrer-Policy: no-referrer`, Prüfung von Datum/Zeit/Vorschlägen, Namensabgleich, Revision gegen
gleichzeitiges Bearbeiten, Grenze für Stimmabgaben, Teile des Dashboard-Moduls und der Styles.
**Nicht übernommen:** Änderung an `update_source.php`, `version.json`, Migrationsschritt,
`?v=`-/Pfadversionen, MySQL-8-Änderung am Schema, geänderte Pfadversion in `css_bundle.php`.

## 6 · Technischer Rahmen

- **Daten** (Namen sind Sache des Builders, Präfix über `$database->table()`): Abstimmung
  (Titel, Beschreibung, Art, Terminart bei *gemeinsam*, Sichtbarkeit, Token, Ablauf, Status,
  Ersteller, Zeitpunkte) · Vorschläge (Tag, Beginn, Ende, Reihenfolge) · Gruppen der Abstimmung
  (bei *je Gruppe*; bei *gemeinsam* aus der Terminart, beim Anlegen **eingefroren**, damit eine
  spätere Änderung der Terminart die laufende Abstimmung nicht verschiebt) · Stimmen (Mitglied,
  Gruppe, Zeitpunkt) mit Kreuzen je Vorschlag · Verknüpfung Abschluss → entstandene Termine.
  Fremdschlüssel mit `ON DELETE CASCADE` an Abstimmung und Mitglied.
- **Token:** 32 Hex-Zeichen aus `random_bytes(16)` (kürzerer Link, Handprüfung 2026-12-01), **im Klartext** gespeichert (wie im PR), weil
  das Dashboard den Link jederzeit wieder zum Kopieren anzeigen muss. Lesbar nur für Admin und
  Manager; der Link erlaubt ohnehin nur das Abstimmen (meine Festlegung).
- **API:** eine Ressource für die Verwaltung (`requireAdminOrManager()`, Session und
  Bearer-Token wie alle Ressourcen), eine öffentliche (nur POST mit JSON, `action` = `read`/`vote`,
  `Cache-Control: no-store`), beide in `api.php`, in `demo_mode.php` (öffentliche Teilnahme und
  Anlegen im Demo-Modus gesperrt, wie im PR), in `API.md`.
- **Feature-Schalter** in `FEATURES` (`private/helpers/features.php`), `requires` mindestens
  `appointments`; öffentliche Ressource prüft den Schalter selbst (Muster `calendar`) und antwortet
  ohne Schalter 404.
- **Schema:** Anlage über einen Helfer nach dem Muster `private/helpers/calendar_feed_schema.php`
  plus Ergänzung in `private/setup/ehrensache_db.sql`. **Kein** Migrationsschritt, **kein**
  Versionssprung im Feature-Zweig (Regel „Releases bei parallelen Sitzungen“); die Release-Sitzung
  hängt den Helfer in die Kette. Bis dahin ruft die API-Suite den Helfer zu Beginn selbst auf
  (wiederholbar, legt nur Fehlendes an), und lokale Datenbanken bekommen die Tabellen über ein
  kleines Skript unter `tests/db/`, das denselben Helfer nutzt (meine Festlegung). Im Commit und im
  CHANGELOG-Eintrag für die Release-Sitzung vermerken, dass der Helfer in den Migrationsschritt
  gehört.
- **Frontend:** Dashboard-Modul in `public/js/modules/`, Aktionen nur über `data-action` +
  `registerActions()` (die vier Fehlschläge des PR in `actions_frontend`, `csp` und der
  `actions-cell`-Prüfung dürfen nicht wiederkehren), CSS in `components/`/`sections/` über
  `@import` in `main.css`, Farben aus `variables.css`. Öffentliche Seite unter `public/` mit eigener
  Richtlinie in `public/.htaccess` und Eintrag in `tests/suites/csp.php`; Asset-Pfade nach OI-120.
- **Übernahme der Zusagen** über die Regeln und Abfragen in `private/helpers/responses.php`
  (erwartete Mitglieder), nicht mit eigenem SQL daneben. `responsesFetchExpected()` arbeitet heute
  über eine `appointment_id`; für die Vorschau im Abschlussdialog bekommt `responses.php` eine
  Variante, die Terminart und Datum nimmt, und die bestehende Funktion nutzt sie mit (meine
  Festlegung).
- **Termine anlegen:** Prüfung, Normalisierung (`appointmentNormalizeCore` u. a.),
  Dublettenprüfung und INSERT stecken heute inline in `handleAppointments()`. Vor dem Abschluss
  in eine wiederverwendbare Funktion ziehen, die `POST appointments` und der Abschluss gemeinsam
  nutzen — keine zweite Fassung (meine Festlegung).
- **Cache im Dashboard:** nach dem Abschluss `appointments` (Jahr des Termins) invalidieren.
- **Header:** neue Dateien mit dem AGPL-Kopf des Projekts (Vorlage `public/js/app.js`), in
  Dateien mit wesentlichem PR-Code zusätzlich Christian als Urheber und ein Änderungsvermerk.
- **Tests:** API-Suite (Anlegen, Bearbeitungssperre, Abstimmen, Ändern der Stimme, unbekannter und
  mehrdeutiger Name, Ablauf, Sichtbarkeit *nur Zahlen*, Abschluss beider Arten mit und ohne
  Zusagen, gesperrte Zusagen bei `responses_enabled = 0`, Feature-Schalter, Demo-Modus) und
  Unit-Suite für die Prüffunktionen.

## 7 · Datenschutz und Aufbewahrung

- Öffentlich sichtbar: Titel, Beschreibung, Vorschläge, Gruppennamen, bei *nur Zahlen* Summen.
  Nie Namen.
- Gespeichert je Stimme: Mitglied, Gruppe, Kreuze, Zeitpunkt. Keine IP (nur im Rate Limiter, wie
  überall).
- **Aufbewahrung (meine Festlegung):** Stimmen bleiben, bis die Abstimmung gelöscht wird; die
  Verwaltung löscht sie nach dem Abschluss. Eine automatische Frist folgt, falls `cleanup` sie
  später bekommt — als offener Punkt in `docs/OPEN-ITEMS.md` notieren.
- `DATENSCHUTZ.md`: Abschnitt zur Terminabstimmung inkl. Restrisiko aus 3.

## 8 · Nennung des Beitragenden

Christian (`chadam77`) als Mitautor: `Co-authored-by` im Commit, Urhebervermerk im Kopf der
Dateien mit wesentlichem Code aus PR 13, Eintrag im `CHANGELOG.md` unter `## [Unreleased]`.
Die gewünschte Namensform hat er noch nicht genannt (per Mail gefragt). PR 13 wird nach dem Merge
mit Verweis auf den Commit geschlossen.

## 9 · Dem Builder überlassen

Tabellen- und Ressourcennamen, Datei- und Seitennamen, Aufteilung in Handler und Helfer,
Gestaltung der Dashboard-Ansichten im Rahmen der bestehenden Komponenten, genaue Grenze für
Stimmabgaben, Reihenfolge der Umsetzungsschritte.
