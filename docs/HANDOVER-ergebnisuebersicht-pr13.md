# Übergabe: Ergebnisübersicht (Vorschlag × Gruppe) aus PR 13

Stand: 2026-12-02 · Status: Konzept mit dem Nutzer besprochen, nichts umgesetzt, nichts committet.

## Ziel

Aus dem geschlossenen Fork-PR 13 soll **die Übersichtsmatrix** (Vorschlag × Gruppe) in die
Auswertung der Terminabstimmung (FI-26, seit 1.24.0) übernommen werden. Sie zeigt in den Zellen
die Zahl der Zusagen, den Spitzenwert je Gruppe grün hinterlegt, die Spaltenköpfe nennen die
Zahl der Rückmeldungen, darüber steht „N Rückmeldungen insgesamt“. Der Nutzer findet sie
„schön und praktisch“.

**Entschieden (Nutzer, 2026-12-02):**

1. Das PR-System selbst (Handler, Tabellen, Oberfläche) wird **nicht** übernommen; FI-26 deckt
   dessen Aufgabe bereits besser ab. Auch die PR-Ansicht „Nach Gruppen“ entfällt: Sie existiert
   in `common` als Umschalter Alphabetisch / Gruppe / Register.
2. Bei **`per_group`** erscheint die Matrix. Sie ist nur sinnvoll, wenn nach Gruppen eingeteilt
   ist.
3. Die Mitgliederlisten sind beim Öffnen **zugeklappt** (bei beiden Arten).
4. Bei Gleichstand werden **alle** gleich guten Termine markiert.
5. Auch bei **`common`** soll es eine Übersicht geben, damit man den besten Termin auf einen
   Blick sieht: Heute steht die Summe erst am Ende der langen Mitgliedertabelle. Gewünscht ist
   ein Aufbau **wie bei den Rückmeldungen**: Ergebnis je Gruppe bzw. Register zuerst, die Liste
   der einzelnen Stimmen nur bei Bedarf aufklappbar.

## Was FI-26 schon kann (Code gelesen: `public/js/modules/polls.js`, Spec `docs/superpowers/specs/2026-12-01-terminabstimmung-design.md`)

FI-26 kennt zwei Abstimmungsarten (`poll.mode`):

| Art | Zweck | Auswertung heute |
|---|---|---|
| `common` („Gemeinsam“) | ein Termin für alle, z. B. Uhrzeit eines Auftritts; teilnehmen dürfen die Gruppen einer Terminart | **eine** Tabelle Mitglied × Vorschlag über alle Teilnahmeberechtigten, umschaltbar **Alphabetisch / Gruppe / Register** (`renderJointTable`, `grouping.js`), Summenzeile, Abschnittszeilen „x von y abgestimmt“ |
| `per_group` („Je Gruppe“) | Registerproben: alle gewählten Gruppen stimmen über dieselben Vorschläge ab, jede Gruppe entscheidet für sich | **je Gruppe eine eigene** Tabelle Mitglied × Vorschlag mit Summenzeile (`renderGroupTable`), kein Umschalter |

Beim Abschließen entsteht bei `common` ein Termin mit der Terminart der Abstimmung, bei
`per_group` je Gruppe ein Termin mit je eigenem Vorschlag und eigener Terminart.

Die Ansicht „Nach Gruppen“ des PR ist damit für `common` schon vorhanden und besser in das
bestehende Konzept eingebunden (Alphabetisch / Gruppe / Register). Sie wird nicht übernommen.

## Was fehlt: der Quervergleich

Beide Arten zeigen nur Tabellen auf Mitgliedsebene; die Summe steht ganz unten. Es gibt keine
Stelle, an der man die Zusagen je Vorschlag **über Gruppen hinweg auf einen Blick** sieht.

### Entwurf (noch nicht abgestimmt, nur aus dem Code abgeleitet)

**Übersicht oben, Stimmen darunter, einklappbar.**

- **`per_group`:** Matrix Vorschlag × Gruppe wie im PR. Darunter die Tabelle je Gruppe, jeweils
  einklappbar (Kopf mit Name und „x von y abgestimmt“). Die Matrix hilft beim Abschluss, wo je
  Gruppe ein Vorschlag gewählt wird.
- **`common`:** Matrix Vorschlag × Abschnitt, wobei die Abschnitte der gewählten Gliederung
  folgen (Alphabetisch / Gruppe / Register) plus Spalte **Gesamt**. Bei „Alphabetisch“ gibt es
  keine Abschnitte, dann bleibt nur Gesamt. Der beste Gesamtwert ist markiert, bei Gleichstand
  alle gleichen. Darunter die bisherige Mitgliederliste mit den Abschnittsköpfen, standardmäßig
  **zugeklappt**, „Alle aufklappen“ wie bei den Rückmeldungen.

### Wiederverwendbar aus den Rückmeldungen (`public/js/modules/responses.js`, `grouping.js`)

- Aufklappen: `expandedSections` (Set je Abschnittsschlüssel), `isSectionExpanded()`, Aktionen
  `toggle-response-section` und `toggle-all-response-sections`, Knopf „Alle auf-/zuklappen“.
  Der Zustand wird beim Wechsel der Stufe bzw. des Termins geleert.
- Abschnittskopf: `groupingSectionHeaderHtml()` aus `grouping.js`.
- Gliederung: `groupingSections()`, `groupingAvailableStages()`, `groupingStored()` (in
  `renderJointTable` schon in Benutzung).

### Zu beachten

- **Der Abschnittskopf passt nicht 1:1.** `groupingSectionHeaderHtml()` kennt nur die Zähler
  Zusage / Unsicher / Absage / offen. Bei Terminvorschlägen sind es N Zahlen, eine je Vorschlag.
  Entweder bleibt der Kopf mit „x von y abgestimmt“ und die Zahlen stehen in der Matrix, oder
  der Helfer wird um eine Variante erweitert. Der Aktionsname `toggle-response-section` gehört
  zur Rückmeldeliste; ein eigener Name für die Abstimmung vermeidet Seiteneffekte.
- **Mitglieder in mehreren Abschnitten:** In `common` zählt die Spalte „Gesamt“ jedes Mitglied
  einmal (wie die bestehende Summenzeile und der Hinweis `groupingDuplicateCount`). Die
  Abschnittsspalten dürfen sich deshalb zu mehr als „Gesamt“ addieren. Das im UI kurz erklären.
- **Zählung konsistent halten:** Die Matrix muss dieselben Zahlen liefern wie die
  Summenzeilen der Mitgliedertabellen (`groupCounts()`).
- Vermutlich keine neue API und keine neuen Tabellen nötig: `poll.members` bzw.
  `poll.groups[].members` liefern die Daten schon. Das ist nicht gegen den Code geprüft, vor
  allem nicht, ob sie bei der gewählten Art vollständig gefüllt sind.

## Ausgangslage im PR

- **Quelle:** PR 13 (geschlossen, Fork), Branch `gruppenabstimmungen`, letzter Commit `0afdd9a`
  „Gruppenabstimmungen auswerten und Terminarten korrigieren“. Lokal als `refs/pr13`
  (`git fetch origin pull/13/head:refs/pr13`). Nicht in `dev`.
- **Als Vorlage für Markup und CSS:** `public/js/modules/group_polls.js` und
  `public/css/sections/group-polls.css` (grüne Spitzenwert-Zellen, Spaltenköpfe mit
  Rückmeldungszahl).
- **Nicht übernehmen:** `private/handlers/group_polls.php`, `version.json`, `1.23.1.php`
  samt Manifest-Eintrag, Schemaänderungen, `appointment_types.php`-Korrekturen. Der PR basiert
  auf 1.23.2 und kennt FI-26 nicht.

## Was geprüft wurde

- Vorschau des PR in `C:\xampp\htdocs\EhrenSache-pr13` (Worktree auf `0afdd9a`, ohne Branch) mit
  DB-Kopie `ehrensache_pr13` und Nutzer `pr13`. Der Update-Wizard wurde umgangen, weil die Kopie
  auf 1.24.0 steht, der PR aber auf 1.23.2 basiert; `migrate_1_23_1` lief direkt.
- Beispieldaten per SQL: „Sommerkonzert“, 3 Termine, 12 Stimmen in „Aktive“ und „SIM-Gruppe“.
  Die Matrix rendert wie im Screenshot des Nutzers.
- **Nicht geprüft:** der PR-Tab „Nach Gruppen“, alles weitere der PR-Oberfläche, die
  Auswertung in FI-26 im Browser (nur den Code gelesen), mobile Darstellung,
  Barrierefreiheit. Die Testsuite ist nicht gelaufen.

## Vorgaben aus `CLAUDE.md`

- Feature-Branch von `dev`. **Kein** Versionssprung (`version.json`, Migrationsschritt,
  `?v=`); Changelog-Eintrag unter `## [Unreleased]`. Das Release macht nur die Release-Sitzung.
- Frontend: keine Inline-Handler (CSP), nichts auf `window`; Neues per `data-action` und
  `registerActions()`. Neue CSS-Regeln in `components/` oder `sections/` einsortieren, Farben nur
  über `variables.css`. Grün für den Spitzenwert existiert bereits als `.poll-best`.
- Barrierefreiheit: Der Spitzenwert darf nicht nur über Farbe erkennbar sein (im PR steht dafür
  ein Textzusatz „höchste Anzahl in dieser Gruppe“ für Screenreader).
- Tests: Suite `polls_frontend` erweitern, dann `php tests/run.php`. Das Dashboard läuft unter
  CSP; Klickdurchgang `node tests/browser/click-through.mjs`.
- `docs/OPEN-ITEMS.md` vorab lesen. Der Code kam von außen: Urheberschaft beachten
  (AGPL-3.0, keine CLA).

## Vorgeschlagenes Vorgehen

1. Den Entwurf oben mit dem Nutzer abstimmen: offen ist noch die Gesamt-Spalte bei `common`.
   Zugeklappt als Standard und „alle Gleichstände markieren“ sind entschieden.
2. Feature-Branch von `dev`. Erst `per_group` (Matrix + einklappbare Gruppentabellen), dann
   `common` (Matrix nach Gliederungsstufe + einklappbare Abschnitte).
3. Markup und CSS an der PR-Vorlage orientieren (`git show refs/pr13:<Pfad>`), Aufklapp-
   Mechanik aus `responses.js`/`grouping.js` nachbauen oder verallgemeinern.
4. Zählung gegen die Summenzeilen prüfen, auch mit Mitgliedern in mehreren Gruppen.
5. Tests (`polls_frontend` erweitern, `php tests/run.php`), `CHANGELOG.md` (Unreleased),
   Browserprüfung inklusive Mobilansicht und Tastaturbedienung.

## Aufräumen der Vorschau

```powershell
git worktree remove C:\xampp\htdocs\EhrenSache-pr13 --force
```

```powershell
wsl -u root -e mariadb -e "DROP DATABASE ehrensache_pr13; DROP USER 'pr13'@'%'"
```

```powershell
git update-ref -d refs/pr13
```
