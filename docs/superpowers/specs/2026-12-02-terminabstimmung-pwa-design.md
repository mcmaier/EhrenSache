# Terminabstimmung in der Check-in-App — Design

**Stand:** 2026-12-02 · **Baut auf:** Terminabstimmung ohne Konto (FI-26, 1.24.0),
`docs/superpowers/specs/2026-12-01-terminabstimmung-design.md`

## 1 · Warum

Seit 1.24.0 stimmen Mitglieder über einen Link aus der Rundmail ab und geben dafür Namen und
Gruppe ein. Mitglieder, die die Check-in-App mit Login nutzen, sollen offene Abstimmungen **ohne
Link und ohne Namenseingabe** direkt in der App sehen und beantworten — die App weiß, wer sie sind.
Der Weg über Rundmail und öffentliche Seite bleibt für alle ohne Konto unverändert.

## 2 · Ziele, Nicht-Ziele, Anti-Ziele

**Ziele**
- Offene Abstimmungen der eigenen Gruppen erscheinen **von selbst** in der App (entschieden).
- Abstimmen per Ankreuzen, Mitglied aus dem Konto, Stimme bis zum Ende änderbar.
- Offene Abstimmungen ohne eigene Stimme zählen im Abzeichen des Reiters „Termine“ und unter
  „Offene Punkte“ (FI-17) mit.

**Nicht-Ziele**
- Anlegen, Auswerten, Abschließen in der App — bleibt im Dashboard (meine Festlegung: der
  Abschlussdialog ist für das Telefon zu umfangreich).
- Namen anderer Mitglieder in der App; eigene Sichtbarkeitseinstellung für die App.
- Benachrichtigungen (FI-6).
- Abstimmen im Dashboard für die Rolle `user`.

**Anti-Ziele**
- Zwei Regelwerke: App und öffentliche Seite dürfen sich bei Gültigkeit einer Stimme, Ablauf,
  Sperren und Zählung nicht unterscheiden.
- Abstimmungslinks (Token) in der App oder in Antworten an Mitglieder.
- Mehr Sichtbarkeit als öffentlich: in der App gilt dieselbe Einstellung (*aus* / *nur Zahlen*), nie
  Namen (entschieden).

## 3 · Verhalten

- **Welche Abstimmungen:** Status offen und nicht abgelaufen, und das angemeldete Mitglied ist am
  heutigen Tag aktiv und einer Gruppe der Abstimmung (`poll_groups`) am heutigen Tag zugeordnet —
  dieselbe Regel wie der Namensabgleich (`pollFindMember`), nur ohne Namen.
- **Je Gruppe:** Ist das Mitglied in mehreren Gruppen einer Abstimmung *je Gruppe*, erscheint je
  Gruppe ein eigener Eintrag mit eigener Stimme (Scope wie bisher: `scope_group_id` = Gruppe).
  Bei *gemeinsam* genau ein Eintrag; als Gruppe der Stimme wird die erste passende Gruppe
  gespeichert (nach `sort_order`, dann ID) — sie dient nur der Anzeige (meine Festlegung).
- **Anzeige** im Reiter „Termine“ oberhalb von „Kommende Termine“, Abschnitt „Offene
  Abstimmungen“: Titel, Beschreibung, bei *je Gruppe* der Gruppenname, Vorschläge als Ankreuzfelder
  mit dem eigenen Stand vorbelegt, Knopf „Stimme speichern“ (bzw. „Stimme ändern“). Danach
  Bestätigung und — nur bei *nur Zahlen* — die Zahlen je Vorschlag (bei *je Gruppe* der eigenen
  Gruppe).
- **Gleiche Stimme auf beiden Wegen:** App und Link schreiben dieselbe Zeile in `poll_votes`; die
  spätere Stimme gilt.
- **Revision:** Wie auf der öffentlichen Seite; wurde die Abstimmung zwischendurch geändert, lädt
  die App neu und weist darauf hin.
- **Nach dem Ende:** Abgelaufene und abgeschlossene Abstimmungen verschwinden aus der App.
  Entstandene Termine erscheinen wie jeder Termin unter „Kommende Termine“ (mit Zusage, falls die
  Verwaltung „Stimmen als Zusagen übernehmen“ angehakt hat).
- **Offline:** Der „Letzte Stand“ (OI-43, `offline_snapshot`) enthält die offenen Abstimmungen nur
  zum Lesen; Abstimmen nur mit Verbindung (meine Festlegung).
- **Demo-Modus:** Lesen erlaubt, Abstimmen gesperrt — wie auf der öffentlichen Seite (meine
  Festlegung).
- **Feature-Schalter:** `polls_enabled` aus → Abschnitt und Zähler fehlen, die Ressource antwortet
  wie andere Ressourcen gesperrter Funktionen (`FEATURE_DISABLED`).

### 3.1 Festlegungen nach der Prüfung (meine Festlegungen)

- **Zählung je Eintrag:** Bei *je Gruppe* zählt jeder Eintrag (Abstimmung × Gruppe) ohne eigene
  Stimme einzeln — im Abzeichen und als je ein offener Punkt. So stimmen Zähler und Liste überein.
- **Zahlen erst nach der eigenen Stimme:** Bei *nur Zahlen* liefert `GET` die Zahlen nur für
  Einträge, in denen das Mitglied schon abgestimmt hat (`my_choices` nicht null) — genau wie die
  öffentliche Seite, die Zahlen nur nach dem Abstimmen zeigt.
- **Dashboard „Mein Konto“:** Der offene Punkt erscheint dort als Hinweis „In der Check-in-App
  abstimmen“ ohne Aktion, damit die Zähler in Dashboard und App gleich sind.
- **Rollen:** wie `my_open_items` — `device` → 403; Konto ohne verknüpftes Mitglied → leere Liste
  bzw. 403 beim Abstimmen.
- **Snapshot:** neuer, optionaler Teil `polls` ohne Erhöhung von `SNAPSHOT_VERSION`; ältere
  Snapshots ohne den Teil bleiben gültig (dann einfach keine Abstimmungen offline).
- **Demo-Modus:** `my_polls` in `DEMO_WRITE_DENIED` (GET bleibt erlaubt, POST gesperrt), **nicht** in
  `DEMO_READ_ONLY` — die Ressource schreibt.
- **Gemeinsame Speicherlogik** gibt ein Ergebnis zurück statt selbst zu antworten; der öffentliche
  Weg behält seine Statuscodes (400/409/410/422), `my_polls` antwortet bei fehlender Berechtigung
  mit 403 statt 422.

## 4 · Weg (entschieden: A)

| Weg | Kurz | Abwägung |
|---|---|---|
| **A · eigener Mitglieder-Zugang `my_polls`** | GET offene Abstimmungen des Mitglieds, POST Stimme; Speicherlogik aus `poll_public` gemeinsam genutzt | klar getrennt, kein Token in der App, Muster wie `my_open_items` — **gewählt** |
| B · `poll_public` mit Anmeldung erweitern | Token des Kontos ersetzt den Namensabgleich | ein Handler weniger, aber die App bräuchte alle Abstimmungslinks; öffentlich und angemeldet vermischen sich |
| C · an `appointment_responses` anhängen | Abstimmungen als weitere Einträge der Terminliste | eine Anfrage, aber zwei Ressourcen mit verschiedenen Regeln verquickt |

## 5 · Technischer Rahmen

- **Ressource `my_polls`** (Name Builder-Sache, muss in `api.php`, `FEATURES['polls']['resources']`,
  `demo_mode.php` und `API.md`): angemeldet per Session oder Bearer-Token, jede Rolle mit
  verknüpftem Mitglied (`$authMemberId`); ohne Mitglied leere Liste bzw. 403 beim Abstimmen.
  - `GET` → Liste `{poll_id, group_id|null, group_name|null, title, description, revision,
    options:[{id, date, start_time, end_time}], my_choices:[option_id…]|null, counts?}`. **Kein
    Token.**
  - `POST` `{poll_id, group_id|null, revision, choices:[option_id…]}` → wie die öffentliche Stimme
    (201, 409 reload, 410 beendet, 400 ungültige Auswahl, 403 nicht berechtigt für diese
    Abstimmung/Gruppe).
- **Gemeinsame Speicherlogik:** Die Schritte von `pollPublicVote()` (Sperre `FOR UPDATE` auf der
  Abstimmung, Zustand, Revision, Auswahl prüfen, Stimme ersetzen, Zahlen) in eine Funktion in
  `private/helpers/polls.php` ziehen, die öffentlicher Weg (nach Namensabgleich) und `my_polls`
  (Mitglied aus dem Konto, Berechtigung über Gruppenzuordnung am heutigen Tag) gleich aufrufen.
  Verhalten der öffentlichen Seite bleibt unverändert (Tests aus `polls_api` grün).
- **Ausschalten:** Bei `polls_enabled` aus liefert `my_open_items` still keine Abstimmungs-Punkte
  (kein Fehler).
- **Rate-Limit:** angemeldete Aufrufe zählen nicht gegen die Grenze für Unangemeldete (Regel in
  `api.php`); keine eigene Grenze nötig (meine Festlegung).
- **Offene Punkte (FI-17):** neue Art `poll` in `openItemsForMember()` (`private/helpers/open_items.php`)
  für jede offene Abstimmung ohne eigene Stimme; Sortierung nach Ablauf; Zähler in
  `openItemsCounts()`; Anzeige in PWA und Dashboard „Mein Konto“ dort, wo Arten schon dargestellt
  werden. Nur wenn `polls_enabled` an ist.
- **PWA** (`public/checkin/`): Abschnitt im Reiter „Termine“, Laden zusammen mit den Terminen,
  Abzeichen zählt offene Abstimmungen ohne Stimme mit; Snapshot nimmt die Liste auf; Aktionen nach
  den Regeln der App (keine Inline-Handler, CSP der App). Service-Worker-Version **nicht** erhöhen
  (Release-Sitzung).
- **Datenschutz:** keine neuen Daten. `DATENSCHUTZ.md` (Abschnitt Terminabstimmung) um den Weg über
  die App ergänzen.
- **Doku:** `API.md`, `CHANGELOG.md` unter `## [Unreleased]`, FI-26 in `docs/FEATURE-IDEAS.md`
  (App-Abstimmung erledigt), `public/checkin/README.md` falls dort Reiter beschrieben sind.
- **Tests:** API-Suite für `my_polls` (Sichtbarkeit nach Gruppe/Aktivität, je Gruppe zwei Einträge,
  gemeinsame Stimme mit Link-Stimme ersetzt, Revision, Ablauf, Sichtbarkeit Zahlen, Rolle ohne
  Mitglied, Schalter aus, Demo), Unit-Tests für offene Punkte, Frontend-Quelltextprüfungen der PWA.
- **Kein** Schemawechsel, keine Migration, kein Versionssprung.

## 6 · Dem Builder überlassen

Ressourcen- und Funktionsnamen, Aufteilung der gemeinsamen Speicherlogik, Gestaltung des
Abschnitts im Rahmen der vorhandenen Termin-Karten der App, Reihenfolge der Schritte.
