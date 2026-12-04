# Teilen in Messenger (FI-28) — Design

**Stand:** 2026-12-03 · **Idee:** `docs/FEATURE-IDEAS.md`, FI-28 · **Verworfener Gegenweg:**
WhatsApp Business API, `docs/project_history.md`, „Verworfene Wege“

## 1 · Warum

Die meisten Vereine organisieren sich in WhatsApp-Gruppen. EhrenSache hat bewusst keinen eigenen
Chat (*Keine Pinnwand, kein Chat, keine Dateiablage* in `OPEN-ITEMS.md`) und hat heute keinen Weg,
Mitglieder aktiv anzustoßen (FI-6 ist offen). Wer eine Abstimmung startet oder sieht, dass für einen
Termin noch Rückmeldungen oder Besetzung fehlen, tippt den Hinweis an die Gruppe heute von Hand ab.

FI-28 erzeugt diesen Hinweis fertig — Text samt Link — und übergibt ihn an das Teilen-Menü des
Geräts. Ein Mensch postet ihn. Kein Server-Versand, kein Cron, keine Telefonnummern.

**Wer teilt:** Admin und Manager (Dirigent, Vorstand). Abstimmungen vom Rechner aus, weil sie nur
im Dashboard angelegt werden; Termin-Hinweise auch vom Handy aus der Check-in-App (entschieden
2026-12-03).

## 2 · Ziele, Nicht-Ziele, Anti-Ziele

**Ziele**
- Abstimmung teilen: Titel, Frist, öffentlicher Link — im Dashboard (vorrangiger Anlass).
- Termin teilen: Rückmeldestand und Besetzung je Register, Link in die Check-in-App — im Dashboard
  (Rückmeldedialog) und in der Check-in-App (Terminkarte).
- Ein Text, gleich in Dashboard und Check-in-App, gleiche Zahlen wie die Druckansicht.

**Nicht-Ziele**
- Teilen für die Rolle `user`.
- Abstimmungen in der Check-in-App teilen (`my_polls` liefert kein Token, und das bleibt so).
- Ein Anlass „Termin fällt aus“ — es gibt keinen Absage-Status am Termin; ein freier Text ist in
  WhatsApp schneller getippt.
- Open-Graph-Vorschaukarte für `abstimmung.html` (möglich, aber eigenes Thema).
- Bearbeiten des Texts in EhrenSache vor dem Teilen (die Messenger erlauben das im Teilen-Dialog).
- Gruppenleiter ohne Manager-Rolle (FI-15).

**Anti-Ziele**
- **Namen im geteilten Text.** Nur Zahlen. Eine Liste der Säumigen im Gruppenchat wäre ein Pranger
  und gäbe Daten an alle Chat-Teilnehmer weiter.
- **Persönliche Zugangsmittel im Text:** kein Kalender-Abo-Token, kein API-Token, kein Einmal-Link.
  Erlaubt sind nur der Abstimmungslink (dafür gemacht, öffentlich geteilt zu werden) und der
  Rückmelde-Link `checkin/#rueckmeldung=<id>` (ohne Token, verlangt Anmeldung).
- Ein Messenger wird bevorzugt oder angebunden. Das Teilen-Menü des Geräts entscheidet.
- Der Server verschickt etwas.

## 3 · Bauwege (Approaches)

| Weg | Kern | Abwägung |
|---|---|---|
| A · Browser baut den Text | Dashboard und Check-in-App formatieren aus Daten, die sie schon haben | keine API-Änderung, aber zwei Formatierungen in zwei Codebasen, die auseinanderlaufen; Besetzung würde ein drittes Mal im Client gerechnet |
| **B · Backend liefert den Text mit** | vorhandene Antworten bekommen für Admin/Manager ein Feld `share` | eine Quelle, gleiche Zahlen wie der Druck (`responsesStaffing()`), Leitplanke „Fachlogik im Backend“; dafür API-Änderung mit Doku und Tests |
| C · Eigene Ressource beim Tippen | Knopf holt den Text per Anfrage | **verworfen:** `navigator.share()` braucht eine unmittelbare Nutzergeste; nach einer wartenden Anfrage verweigert vor allem Safari/iOS das Teilen-Menü |

**Gewählt: B** (entschieden 2026-12-03).

## 4 · Verhalten

### 4.1 Abstimmung (Dashboard)

- **Wo:** in der Detailansicht der Abstimmung, im vorhandenen Kasten `#pollLinkBox` neben
  „Kopieren“ ein Knopf „Teilen“.
- **Wann:** genau dann, wenn der Link heute angezeigt wird (`state === 'open'`,
  `renderResults()` in `polls.js`).
- **Text** (Beispiel):

  ```
  Abstimmung: Zusatzprobe Frühjahrskonzert
  Bitte bis Fr, 12.12., 18:00 Uhr abstimmen:
  https://verein.example/abstimmung.html#<token>
  ```

  Ohne Beschreibung (kann lang sein).
- **Frist** (entschieden 2026-12-03): Jede Abstimmung hat eine Frist (`polls.expires_at` ist
  `NOT NULL`; ohne Eingabe 00:00 Uhr am Tag des ersten Vorschlags, `pollDefaultExpiry()`).
  Grundlage ist die lokale Frist aus `pollDeadlineLocal()` (Zeitzone `POLL_TIMEZONE`).
  - Uhrzeit 00:00 → als Vortag ohne Uhrzeit: „Bitte bis einschließlich So, 14.12. abstimmen:“.
    Gilt für jede Frist auf 00:00, nicht nur die vorgegebene.
  - Jede andere Uhrzeit wörtlich: „Bitte bis Fr, 12.12., 18:00 Uhr abstimmen:“.
  - Die Anzeige „00:00 Uhr“ im Dashboard bleibt unverändert (eigenes Thema).

### 4.2 Termin (Dashboard und Check-in-App)

- **Dashboard:** im Rückmeldedialog (`openResponsesModal()`), neben „🖨 Druckansicht“, sichtbar für
  Admin und Manager.
- **Check-in-App:** auf der Terminkarte in `managerActionsHtml()` neben „✎ Bearbeiten“, unter
  denselben Bedingungen (Manager, Termin nicht begonnen) und offline deaktiviert wie dieser.
- **Wann es einen Text gibt:** Rückmeldung am Termin eingeschaltet und Termin noch nicht begonnen.
  Nach Beginn hilft kein Anstoß mehr; dann fehlt `share` und der Knopf erscheint nicht.
- **Text** (Beispiel):

  ```
  Probe · Do, 11.12., 19:30 Uhr · Probenlokal
  Zusagen 23 · Unsicher 2 · Absagen 4 · Offen 12

  Besetzung:
  Trompete 3 von 5
  Tenorhorn 1 von 3
  Tuba 0 von 2

  Bitte zurückmelden: https://verein.example/checkin/#rueckmeldung=123
  ```

  - Kopfzeile: Titel, Wochentag kurz, Datum ohne Jahr, Beginn; Ort nur wenn gesetzt.
  - Zahlenzeile aus `summary` (dieselben Zahlen wie in der Terminliste).
  - Besetzungsblock nur, wenn `responsesStaffing()` Register liefert. Je Register „Zusagen von
    Erwarteten“. Die Zeile „Ohne <Register>“ entfällt im Text (meine Festlegung: Sie sagt der Gruppe
    nichts, wer fehlt). Bezeichnung des Registers aus der Einstellung `subgroup_label` wird im Text
    nicht gebraucht, die Überschrift heißt immer „Besetzung“.
  - Alle Register werden aufgeführt, nicht nur die mit Lücke — eine Mindestbesetzung gibt es nicht
    (FI-14 ohne Mindestbesetzung).

### 4.3 Der Knopf

- **Check-in-App (Handy):** `navigator.share({ text })` direkt beim Tippen. Gibt es
  `navigator.share` nicht oder scheitert es (Nachtrag 2026-12-03): Text in die Zwischenablage,
  Hinweis „Text kopiert“. Abbruch durch den Nutzer (`AbortError`) bleibt stumm.
- **Dashboard (Rechner):** Der Knopf öffnet einen kleinen Dialog mit dem Text zur Ansicht
  (nur lesend) und den Knöpfen „Teilen“ (nur wenn `navigator.share` vorhanden), „Kopieren“ und
  „Schließen“. Grund: Am Rechner ist das Teilen-Menü uneinheitlich, und der Manager sieht vor
  dem Posten, was rausgeht.
- **Kein Knopf für einen bestimmten Messenger** (Nachtrag 2026-12-04; ursprünglich stand hier
  „In WhatsApp öffnen“ über `wa.me`). Am Handy zeigt das Teilen-Menü jede installierte App,
  WhatsApp ebenso wie Signal oder Threema; am Rechner fügt man den kopierten Text in WhatsApp Web
  oder die Desktop-App ein. Ein eigener WhatsApp-Knopf sparte nur diesen einen Schritt und
  schreckt Vereine ab, die bewusst kein WhatsApp nutzen.
- Der Link steht **im Text**, nicht im Feld `url` von `navigator.share()` — einige Messenger
  verwerfen sonst den einen oder anderen Teil.

## 5 · Schnittstelle

Neues Feld `share` in vorhandenen Antworten, **nur für Admin und Manager**, sonst fehlt es:

```json
"share": { "text": "…", "url": "https://…" }
```

`url` ist der Link allein (für „Kopieren“ des Links o. Ä.), `text` enthält ihn bereits.

| Antwort | Bedingung für `share` |
|---|---|
| `GET appointment_responses&appointment_id=<id>` (Dashboard-Dialog) | Admin/Manager, Rückmeldung an, nicht begonnen |
| `GET appointment_responses&upcoming=1` (Check-in-App) | Admin/Manager (dort als `$managerNames` durchgereicht), je Termin wie oben; nicht an Info-Karten ohne Rückmeldung |
| `GET polls&id=<id>` | `state === 'open'` (die Ressource ist ohnehin nur für Admin/Manager) |

Die Listenantwort von `polls` bekommt **kein** `share` (sie hat auch kein Token).

Links werden mit `BASE_URL` gebaut, wie der Kalender-Feed (`calendar.php`). Ein falsch gesetztes
`base_url` ergäbe falsche Links — derselbe Fall wie beim Kalender-Abo, kein neuer.

## 6 · Bausteine

- **`private/helpers/share_text.php`** (neu, `declare(strict_types=1)`, Copyright-Kopf): reine
  Funktionen ohne Datenbankzugriff, damit sie per Unit-Test prüfbar sind:
  - `shareAppointment(array $payload, array $staffing, string $baseUrl): array{text: string, url: string}`
  - `sharePoll(array $poll, string $baseUrl): array{text: string, url: string}`
  - Datumsformat mit deutschen Wochentagskürzeln (Mo … So) im Helfer, nicht über `setlocale`.
- `appointment_responses.php`: `responsesPayload()` hängt `share` an; Besetzung über
  `responsesStaffing()` aus den `members` samt Untergruppen, die dort für Verwalter ohnehin
  geladen werden.
- `polls.php`: Detailantwort hängt `share` an.
- **Dashboard:** neues Modul `public/js/modules/share.js` (Dialog, Zwischenablage),
  Aktionen über `registerActions()` / `data-action`; Knöpfe in `polls.js`/`index.html` und
  `responses.js`/`index.html`. Kein Inline-Handler (CSP).
- **Check-in-App:** Knopf in `managerActionsHtml()`, Behandlung im vorhandenen Klick-Verteiler
  der Terminkarten (wie `response-card__edit`), kleine Teilen-Funktion in `app.js`.
- **Keine** Schemaänderung, keine Migration, kein neuer Schalter: Termin-Teilen hängt an
  `appointments`, Abstimmung-Teilen an `polls` (beide in `FEATURES`).
- Keine neue Ressource, also kein Eintrag in `demo_mode.php`.

## 7 · Bekannte Grenze

Die Check-in-App zeigt Terminkarten nur für Termine, zu denen der Angemeldete selbst erwartet wird
(`responsesGetUpcoming`: „Die Liste ist zum Antworten da, die Planung sitzt im Dashboard“). Ein
Manager, der zu einem Termin nicht erwartet wird, teilt ihn deshalb aus dem Dashboard. Das bleibt
so; FI-28 erweitert die Liste nicht.

## 8 · Prüfung

- Unit-Suite für `share_text.php`: Format, Wochentag, Ort optional, Frist auf 00:00 als
  „einschließlich Vortag“ (auch über Monats- und Jahreswechsel), andere Frist wörtlich, Besetzungsblock nur mit
  Registern, „Ohne …“ entfällt, kein Name eines Mitglieds im Text, Link korrekt.
- API-Suite: `share` für Manager vorhanden, für `user` nicht; fehlt nach Beginn und bei
  ausgeschalteter Rückmeldung; Abstimmung nur im Zustand offen.
- Frontend: vorhandene Wächter (`csp.php`, `actions_frontend.php`) grün; `js_syntax`.
- Manuell bzw. Browser-Pane: Dialog im Dashboard, Teilen in der Check-in-App (Zwischenablage als
  Rückfall).
- Doku: `API.md` (Feld `share` bei beiden Ressourcen), `CHANGELOG.md` unter `## [Unreleased]`,
  Status von FI-28 in `FEATURE-IDEAS.md`, `docs/testplan.md`. Kein Versionssprung (Feature-Branch).

## 9 · Dem Umsetzenden überlassen

- Genaue Formulierung von Knopf- und Hinweistexten im Rahmen der Beispiele.
- Ob der Dashboard-Dialog ein vorhandenes Modal-Muster wiederverwendet.
- Aufteilung der Tests auf neue oder vorhandene Suiten.

## 10 · Festlegungen ohne ausdrückliche Rückfrage

Zur Prüfung beim Lesen — jede davon ist korrigierbar:

- Zeile „Ohne <Register>“ entfällt im geteilten Text (4.2).
- Alle Register stehen im Text, nicht nur die mit Lücke (4.2).
- Abstimmungstext ohne Beschreibung (4.1).
- Dashboard: Dialog mit Vorschau und drei Knöpfen statt direktem Teilen; Check-in-App: direkt
  das Teilen-Menü, Zwischenablage als Rückfall (4.3).
- Kein Termin-Text nach Beginn (4.2).
