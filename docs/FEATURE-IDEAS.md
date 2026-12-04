# Feature-Ideen — EhrenSache

Ideensammlung für mögliche künftige Funktionen. **Nichts hier ist beschlossen, geplant oder
terminiert.** Der Zweck ist, Einfälle festzuhalten, bevor sie verloren gehen, und ihre Kosten
grob abzuschätzen — nicht, sie zu versprechen.

**Angelegt:** 2026-09-02 · **Zuletzt abgeglichen:** 2026-10-01 (Status gegen git und `OPEN-ITEMS.md`) ·
**Bezugsstand:** `dev`, Version 1.19.0

## Abgrenzung zu `docs/OPEN-ITEMS.md`

|  | `OPEN-ITEMS.md` | **diese Datei** |
|---|---|---|
| Gegenstand | Funde am Bestand, angefangene Arbeit, zu klärende Entscheidungen | Neuland, an dem noch keine Zeile geschrieben ist |
| Verbindlichkeit | Restarbeit oder Blocker — muss adressiert werden | unverbindlich, jederzeit streichbar |
| Auslöser | etwas ist gebaut, unfertig oder kaputt | jemand hatte einen Einfall |

Wandert eine Idee von hier in die Umsetzung, entsteht zuerst eine Spec unter
`docs/superpowers/specs/`. Erst was daraus als Restarbeit oder offene Entscheidung übrig
bleibt, gehört nach `OPEN-ITEMS.md`. Eine Idee steht nie in beiden Dateien.

> **Auch diese Datei ist öffentlich.** Für sicherheitsrelevante Inhalte gilt dieselbe Grenze
> wie in `OPEN-ITEMS.md`: Überlegungen zur Härtung künftiger Funktionen ja — konkrete
> ungepatchte Lücken am Bestand nein, die gehen den Weg aus `SECURITY.md`.

## Bewertungsschema

**Nutzen** — *hoch* = Grund, EhrenSache statt einer Alternative zu wählen · *mittel* =
spürbare Erleichterung im Alltag · *niedrig* = nett, aber niemand vermisst es.

**Aufwand** — *S* = ein Handler, ein Modul, keine Schemaänderung · *M* = Migration plus
Oberfläche plus API-Doku · *L* = neues Datenmodell, das in Statistik, Export und PWA
durchschlägt.

---

## Übersicht

| ID | Idee | Nutzen | Aufwand | Hängt ab von |
|---|---|---|---|---|
| [FI-1](#fi-1--terminzusage-im-vorfeld) | Terminzusage im Vorfeld — **umgesetzt in 1.7.0** | hoch | M | — |
| [FI-2](#fi-2--abgleich-zusage--tatsächliche-anwesenheit) | Abgleich Zusage ↔ tatsächliche Anwesenheit — **je Termin umgesetzt in 1.7.0** | hoch | S | FI-1 |
| [FI-3](#fi-3--gps-gestützter-check-in) | GPS-gestützter Check-in | mittel | M | — |
| [FI-4](#fi-4--registrierungsprozess-für-auth-geräte) | Registrierungsprozess für Auth-Geräte (Rest: NFC/Biometrie) | mittel | M | — |
| [FI-5](#fi-5--pin-anmeldung-am-auth-gerät) | PIN-Anmeldung am Auth-Gerät — **umgesetzt in 1.3.0** | mittel | M | FI-4 |
| [FI-6](#fi-6--benachrichtigungskanal-e-mail-web-push) | Benachrichtigungskanal (E-Mail, Web-Push) | hoch | M | — |
| [FI-7](#fi-7--terminserien-für-wiederkehrende-proben) | Terminserien für wiederkehrende Proben — **umgesetzt in 1.11.0** | hoch | M | — |
| [FI-8](#fi-8--kalender-abo-ics-feed) | Kalender-Abo (ICS-Feed) — **umgesetzt in 1.23.0** | mittel | S | — |
| [FI-9](#fi-9--dienst--und-schichtplanung-für-veranstaltungen) | Dienst- und Schichtplanung für Veranstaltungen — **erstes Bedarfssignal 2026-11-20** | mittel | L | FI-1 (erfüllt), FI-6 für die Wirkung |
| [FI-10](#fi-10--jubiläen-und-ehrungen-automatisch-ermitteln) | Jubiläen und Ehrungen automatisch ermitteln | mittel | S | — |
| [FI-11](#fi-11--mehrsprachigkeit-der-oberfläche) | Mehrsprachigkeit der Oberfläche | niedrig | L | — |
| [FI-12](#fi-12--material--und-instrumentenausleihe) | Material- und Instrumentenausleihe | niedrig | L | — |
| [FI-13](#fi-13--geburtstagsliste-mit-gratulationsvermerk) | Geburtstagsliste mit Gratulationsvermerk | mittel | M | — |
| [FI-14](#fi-14--untergruppen-register-und-besetzungsübersicht) | Untergruppen (Register) und Besetzungsübersicht — **Variante B in 1.8.0; Register mit Gruppen und Besetzung je Register umgesetzt auf `feat/register-statistik`, unveröffentlicht** (ohne Mindestbesetzung, ohne Vererbung) | mittel¹ | M | FI-1 für die Wirkung |
| [FI-15](#fi-15--rolle-gruppenleiter) | Rolle „Gruppenleiter" | hoch | L | — |
| [FI-16](#fi-16--feiertage-und-ferien-im-terminkalender) | Feiertage und Ferien im Terminkalender — **Feiertagsteil umgesetzt in 1.11.0, Ferien offen bei FI-18** | mittel | M | FI-7 für die Wirkung |
| [FI-17](#fi-17--offene-punkte-unter-mein-konto) | Offene Punkte unter „Mein Konto" — **umgesetzt in 1.13.0** | hoch | S | — |
| [FI-18](#fi-18--kalender-import-ics) | Kalender-Import (ICS) | niedrig | M | — |
| [FI-19](#fi-19--terminvorlagen) | Terminvorlagen | niedrig | S | — |
| [FI-20](#fi-20--einfache-umfragen) | Einfache Umfragen | niedrig | M | FI-6 |
| [FI-21](#fi-21--aufgaben-mit-zuweisung-und-fälligkeit) | Aufgaben mit Zuweisung und Fälligkeit | niedrig | L | FI-6 |
| [FI-22](#fi-22--musikstücke-und-programme) | Musikstücke und Programme | niedrig | L | — |
| [FI-23](#fi-23--ort-und-ende-am-termin) | Ort und Ende am Termin (rein informativ) — **umgesetzt in 1.10.0** | mittel | M | — |
| [FI-24](#fi-24--freigaben-in-der-check-in-app) | Freigaben in der Check-in-App (Anträge außerhalb des Zeitfensters) — **umgesetzt in 1.23.0** | mittel | M | — |
| [FI-25](#fi-25--docker-als-zweiter-auslieferungsweg) | Docker als zweiter Auslieferungsweg | niedrig² | S/M | — |
| [FI-26](#fi-26--terminabstimmung-mit-übernahme-in-den-termin) | Terminabstimmung mit Übernahme in den Termin — **ohne Konto umgesetzt in 1.24.0**, Check-in-App umgesetzt in 1.25.0 | mittel | M | FI-1, FI-6 für die Wirkung |
| [FI-27](#fi-27--begleit-plugin-für-wordpress) | Begleit-Plugin für WordPress (Termine auf der Vereinsseite) | mittel | S/M | — |
| [FI-28](#fi-28--teilen-in-messenger-whatsapp-signal-threema) | Teilen in Messenger (WhatsApp, Signal, Threema) — Text für die Gruppe, ohne Schnittstelle — **umgesetzt auf `feat/fi-28-teilen`, unveröffentlicht** | hoch | S | — |

¹ hoch in Kombination mit [FI-1](#fi-1--terminzusage-im-vorfeld), für sich allein mittel.
² für Vereine; als Entwicklungs- und Testumgebung mittel. Aufwand S für die Compose-Variante,
M für ein offizielles Image — die Folgekosten stecken nicht im Bau, sondern im Betrieb.

FI-1 bis FI-5 und FI-13 bis FI-15 stammen aus der Ideensammlung, FI-6 bis FI-12 sind
Ergänzungen aus der Sichtung des Bestands. Die Nummern folgen dem Eingang, die Abschnitte dem
Thema — deshalb steht FI-14 unter A und nicht am Ende.

FI-23 kam am 2026-09-17 aus der Sichtung der Terminverwaltung dazu (Spec
`2026-09-17-dashboard-filterleisten-design.md`) — nicht als eigener Wunsch, sondern weil drei
bestehende Einträge die Felder stillschweigend voraussetzten.

FI-24 kam am 2026-09-23 aus der Frage auf, ob Verwalter Anträge auch in der Check-in-App
freigeben können — was seit 1.12.0 möglich ist, aber nur im Zeitfenster der Anwesenheitsliste.

FI-25 kam am 2026-10-01 aus der Frage auf, ob EhrenSache zusätzlich als Docker-Container
ausgeliefert werden kann. Es ist keine Funktion, sondern ein Auslieferungsweg, und steht deshalb
in einem eigenen Abschnitt F.

FI-26 kam am 2026-10-06 als Wunsch dazu: Abstimmung über mehrere Termine oder Zeitfenster,
aus der ein Termin samt Zusagen entsteht. Sie überschneidet sich mit
[FI-20](#fi-20--einfache-umfragen), ist aber enger gefasst und steht deshalb unter A.

FI-27 kam am 2026-11-18 aus der Frage auf, ob EhrenSache als WordPress-Plugin laufen könnte.
Aufgenommen ist nur die schmale Variante — ein Begleit-Plugin neben der eigenständigen
Installation. Sie steht wie FI-25 unter F, weil sie EhrenSache nach außen anbindet, statt eine
Funktion hinzuzufügen.

FI-28 kam am 2026-12-03 aus der Frage auf, ob eine Anbindung an WhatsApp einen Vorteil bringt,
weil die meisten Vereine ihre Kommunikation dort führen. Aufgenommen ist nur das Teilen über das
Betriebssystem, keine Schnittstelle zu einem Messenger. Sie steht unter C neben
[FI-6](#fi-6--benachrichtigungskanal-e-mail-web-push), weil beide dieselben Anlässe bedienen.
Aus derselben Runde stammt die Stufung der Auslöser in FI-6.

FI-16 bis FI-22 kamen am 2026-09-16 aus einem getrennt geführten Ideen-Backlog dazu, teils aus
einem Vergleich mit `konzertmeister.app`. Aus demselben Abgleich stammen die Ergänzungen an
[FI-6](#fi-6--benachrichtigungskanal-e-mail-web-push), [FI-7](#fi-7--terminserien-für-wiederkehrende-proben)
und [FI-8](#fi-8--kalender-abo-ics-feed); was davon Bestandsarbeit war, ging nach
`OPEN-ITEMS.md` (OI-62 bis OI-65).

---

## A · Planung im Vorfeld

### FI-1 · Terminzusage im Vorfeld
**Nutzen:** hoch · **Aufwand:** M

**Umgesetzt in 1.7.0** — Spec `docs/superpowers/specs/2026-09-14-terminrueckmeldung-design.md`.
Die Fragen unten sind dort entschieden: Rückmeldung als Planungswerkzeug ohne Freigabe,
Entschuldigungspflicht und Namenssichtbarkeit je Terminart, Frist für „rechtzeitig". Ohne
Benachrichtigung (FI-6) gebaut.

Mitglieder geben vor einem Termin an, ob sie kommen: *zugesagt / abgesagt / unsicher*, mit
optionaler Bemerkung. Dirigent oder Vorstand sehen die Besetzung, bevor die Probe stattfindet.

**Warum interessant:** Das ist das stärkste Argument der Konkurrenz (Konzertmeister). Die
Frage „reicht die Besetzung für Samstag?" stellt sich jede Woche; die Anwesenheitserfassung
beantwortet sie erst hinterher. Das meiste andere auf dieser Liste ist Komfort — das hier ist
ein eigener Anwendungsfall.

**Berührt:** neue Tabelle `appointment_responses` (member_id, appointment_id, status, comment,
responded_at, unique je Paar) · neue Ressource in `api.php` · Terminansicht im Dashboard ·
Erfassen-Tab der PWA · Statistik (Zusagequote als eigene Kennzahl).

**Umgesetzt in 1.7.0 mit einer Abweichung von dieser ursprünglichen Idee:** Die gebaute Tabelle
trägt statt eines einzelnen `responded_at` zwei Zeitstempel — `status_changed_at` (ändert sich nur
bei einem echten Statuswechsel) und `updated_at` (jede Änderung, auch nur der Bemerkung) —, siehe
Spec 3.8 und 4.1. Eine „Zusagequote als eigene Kennzahl" der Statistik wurde bewusst nicht gebaut
(Entscheidung 3.7 der Spec: das beantwortet schon die Zuverlässigkeit). Der Rest dieses Abschnitts
ist die ursprüngliche Idee, nicht der umgesetzte Stand — Einzelheiten stehen in
`docs/superpowers/specs/2026-09-14-terminrueckmeldung-design.md`.

**Vorher zu klären — der eigentliche Knackpunkt:**

- **Verhältnis zu `exceptions`.** Eine Abmeldung im Vorfeld gibt es bereits: `exceptions` mit
  `exception_type = 'absence'`, Freigabe über `status`. Eine zweite, freigabefreie Absage
  daneben zu stellen, erzeugt zwei Wahrheiten über denselben Sachverhalt. Entweder wird die
  Zusage der neue Vordergrund und die Entschuldigung entsteht daraus (Absage mit Begründung →
  `exceptions`-Eintrag), oder `exceptions` wird um einen zusagenden Fall erweitert. Diese
  Entscheidung ist wichtiger als die Oberfläche.
- **Braucht eine Absage weiterhin eine Freigabe?** Bei einer Pflichtprobe ja, bei einem
  freiwilligen Arbeitseinsatz nein. Womöglich eine Eigenschaft der Terminart.
- **Nutzt es ohne Erinnerung überhaupt?** Eine Abfrage, an die niemand erinnert wird,
  beantwortet die Hälfte der Mitglieder nicht — siehe FI-6.
- **Wer sieht die Antworten der anderen?** Eine offene Liste fördert Verbindlichkeit, ist aber
  eine Offenlegung personenbezogener Daten innerhalb des Vereins (`DATENSCHUTZ.md`).

---

### FI-2 · Abgleich Zusage ↔ tatsächliche Anwesenheit
**Nutzen:** hoch · **Aufwand:** S — **setzt FI-1 voraus**

**Teilweise umgesetzt in 1.7.0** — nur als Gegenüberstellung je Termin für Admin und Manager.
Eine personenbezogene Kennzahl gibt es bewusst nicht; die Frage „auf wen ist Verlass"
beantwortet die Zuverlässigkeit (1.5.1), die rechtzeitige Absagen seit 1.7.0 mitzählt.

Gegenüberstellung von angekündigtem und eingetretenem Verhalten: zugesagt und gekommen,
zugesagt und nicht gekommen, abgesagt und trotzdem da, gar nicht geantwortet.

**Warum interessant:** Es ist der Grund, warum die Zusage mehr ist als eine Umfrage. Der Verein
erfährt, auf wessen Zusage Verlass ist — und ein Auftritt lässt sich planen. Technisch fast
geschenkt: Beide Seiten liegen dann in derselben Datenbank, es ist ein Join plus eine
Auswertungsspalte.

**Berührt:** `statistics.php` (neuer Block analog zum `worktime`-Block) · `statistics.js` ·
`export.php` (eigener Export-Typ).

**Vorher zu klären:** Wie hart wird das dargestellt? Eine Spalte „Zusageverlässlichkeit 62 %"
ist eine Bewertung von Personen und keine Betriebsstatistik mehr. Im Ehrenamt kann das
Stimmung kosten. Möglicherweise nur aggregiert je Termin und je Gruppe zeigen, personenbezogen
nur dem Mitglied selbst — dieselbe Abwägung, die `my_data` schon einmal getroffen hat.

---

### FI-14 · Untergruppen (Register) und Besetzungsübersicht
**Nutzen:** mittel — hoch zusammen mit [FI-1](#fi-1--terminzusage-im-vorfeld) · **Aufwand:** M

**Teilweise umgesetzt in 1.8.0** — Spec
`docs/superpowers/specs/2026-09-16-untergruppen-gliederung-design.md`. Gebaut ist Variante B
(Gruppenart, siehe Tabelle unten): eine Gruppe lässt sich als Untergruppe markieren
(`is_subgroup`) und bekommt eine pflegbare Reihenfolge (`sort_order`); Anwesenheitslisten und
die Namensliste der Terminrückmeldung lassen sich per Umschalter „Alphabetisch · Gruppe ·
<Wort>" danach gliedern, der Oberbegriff ist frei wählbar (Einstellung `subgroup_label`, z. B.
„Register" oder „Mannschaft"). Offen bleibt aus der ursprünglichen Idee weiterhin die
**Besetzungsübersicht mit Sollstärke** — „Klarinette 3 von 6" statt nur der Gliederung nach
Register. Der Rest dieses Abschnitts beschreibt diesen offenen Teil.

**Umgesetzt am 2026-10-02, noch unveröffentlicht** (Zweig `feat/register-statistik`) — Specs
`docs/superpowers/specs/2026-10-01-register-statistik-besetzung-design.md` und, nach einem
Praxistest am selben Tag, `docs/superpowers/specs/2026-10-02-register-gruppe-besetzung-design.md`,
zusammen mit [OI-70](OPEN-ITEMS.md#oi-70--statistik-nach-untergruppe-rechnet-nicht) (Statistik
nach Register).

- **Register gehören zu Gruppen.** Ein Register gehört zu einer oder mehreren gewöhnlichen Gruppen
  (Tabelle `subgroup_parents`, im Gruppendialog „gehört zu“) — mehrere, weil Jungmusiker im
  Register mitspielen und Register so Mitglieder aus „Aktive“ und „Jugend“ haben. **Ohne
  Vererbung:** Erwartet wird weiterhin nur über die Terminart. Das ist ein Teil von Variante C
  (unten) — die Verbindung, nicht die Hierarchie.
- **Mitgliedschaftsregel:** Wer in einem Register steht, steht auch in einer seiner Gruppen. Bei
  genau einer Gruppe ergänzt der Server sie, bei mehreren warnt er und speichert, ohne Gruppe tut
  er nichts. Gilt für Mitgliederdialog, API, CSV-Import und das Zuordnen der Gruppen eines
  Registers.
- **Besetzung in der Gliederung:** Rückmeldungsdialog und Check-in-App zeigen keinen eigenen
  Block „Besetzung“ mehr (so der erste Entwurf), sondern zugeklappte Abschnitte je Register mit
  Balken und „2 von 5 · 1 unsicher · 2 offen“, „Alle aufklappen“ und offenen Abschnitten unter
  jedem Filter. Als Abschnitte erscheinen nur Register, deren Gruppe (oder die selbst) der
  Terminart zugeordnet ist — eine Vorstandssitzung wird nicht nach Register gegliedert.
  Verwalter sehen die Liste mit Namen auch in der App; Mitglieder ohne „Namen sichtbar“ nur den
  Gesamtbalken. Der Druck behält die Tabelle „Besetzung“, gebildet aus derselben Liste; ein
  Feld `staffing` in der API gibt es nicht.

Die beiden offenen Fragen unten sind so entschieden:

- **Sollstärke = Zahl der zu diesem Termin erwarteten Registermitglieder**, keine gepflegte
  Mindestbesetzung. Kein neues Pflegefeld; Mindestbesetzung und Warnfarben bleiben weg.
- **Doppelspieler zählen in jedem ihrer Register voll** und werden ausgewiesen (Hinweis „in
  mehreren Abschnitten“, im Druck Spalte „Mehrfach eingeteilt“). Die Gesamtzahlen der
  Rückmeldung bleiben entdoppelt.

Nicht enthalten: Anwesenheit je Register nach Terminbeginn (wäre FI-2 je Register), Kurzform in
der Terminliste, Hauptregister je Mitglied. Variante C bleibt weggelassen.

Zusammen mit der Zusage ([FI-1](#fi-1--terminzusage-im-vorfeld), umgesetzt in 1.7.0) ergäbe das
die eigentlich interessante Auskunft vor einem Auftritt: nicht „38 von 55 haben zugesagt",
sondern „Klarinette 3 von 6, Horn 0 von 2" — also die Frage, ob das Stück überhaupt spielbar
ist.

**Warum interessant:** Eine reine Kopfzahl beantwortet die Besetzungsfrage nicht. Fehlen zehn
Beliebige, geht die Probe; fehlt die einzige Tuba, klingt sie nicht.

| Variante | Was sie kostet | Was sie kann |
|---|---|---|
| **A: gar nichts** — Register als gewöhnliche Gruppe | nichts | Zuordnung und Filter. Keine Auswertung „nach Register" |
| **B: Gruppenart** — Häkchen `is_subgroup` und `sort_order` an `member_groups` | eine Migration, etwas Oberfläche | **Umgesetzt in 1.8.0:** Listen nach Register gliedern, ohne dass bestehende Logik sich ändert. Keine Besetzungsübersicht |
| **C: echte Hierarchie** — `parent_group_id` in `member_groups` | schlägt in Terminarten-Zuordnung, Sichtbarkeitsprüfung, Cross-Filtering, Statistik, Import/Export durch | Vererbung: ein Termin für das Orchester erreicht alle Register automatisch |

Variante C bleibt in ihrem Kern weggelassen (Spec-Abschnitt 10 von 1.8.0): Ein Mitglied in
mehreren Untergruppen wird mehrfach angezeigt, statt es einem Hauptregister zuzuordnen oder
Ebenen zu vererben — die Doppelnennung ist die gewählte Antwort auf Mehrfachzugehörigkeit, nicht
eine Hierarchie. **Seit 2026-10-02 (unveröffentlicht) gibt es die Verbindung Register → Gruppen**,
allerdings als eigene Tabelle mit mehreren Gruppen je Register statt `parent_group_id` und
**ohne Vererbung** — Terminarten, Sichtbarkeit und Cross-Filtering bleiben unberührt. Begründung
in `docs/project_history.md`, Kapitel 12.

**Berührt (für die Besetzungsübersicht):** `statistics.php`, Filterleisten der
Mitgliederliste, Druckbericht der Besetzung (bleibt bewusst nach Terminart-Gruppe gegliedert,
Spec-Abschnitt 10) · bei Variante C zusätzlich `appointment_type_groups`,
`hasStatisticsGroupAccess()` und die Cross-Filtering-Logik aus
`docs/superpowers/specs/2026-04-15-dropdown-cross-filtering-design.md`.

**Vorher zu klären** (die ersten beiden Punkte am 2026-10-01 entschieden, siehe „Umgesetzt“
oben; der dritte bleibt offen, falls Variante C je verfolgt wird):

- **Sollstärke je Register.** „3 von 6" setzt voraus, dass irgendwo 6 steht. Ist das die Zahl
  der zugeordneten Mitglieder oder eine gepflegte Mindestbesetzung? Ersteres ist geschenkt,
  Letzteres aussagekräftiger und ein weiteres Pflegefeld.
- **Zählweise bei Doppelspielern.** 1.8.0 zeigt, wer in zwei Registern steht, zweimal an —
  gewollt für die Gliederung (Spec 3.2), aber ungelöst für eine Auswertung: Zählt „Klarinette 3
  von 6" einen Doppelspieler mit, der schon bei „Saxophon 2 von 4" mitgezählt wurde? Eine
  Besetzungsübersicht muss das entscheiden, die entdoppelten Kennzahlen der Rückmeldung
  (`responseSummary()`) helfen hier nicht weiter.
- **Wieviel Hierarchie für Variante C wirklich?** Nur relevant, falls C doch einmal verfolgt
  wird: Erbt eine Untergruppe die Terminarten der Obergruppe? Sieht ein Nutzer mit Zugriff auf
  das Register auch die Orchesterdaten — oder umgekehrt? Jede Antwort ist für sich vertretbar,
  muss aber zusammenpassen.

---

### FI-26 · Terminabstimmung mit Übernahme in den Termin
**Stand 2026-12-03: umgesetzt ohne Konto (1.24.0) und in der Check-in-App (1.25.0)** (Spec
`docs/superpowers/specs/2026-12-01-terminabstimmung-design.md`, Zweig `feat/terminabstimmung`,
Grundlage PR 13): Link mit Namenseingabe, Abschluss erzeugt Termine samt Zusagen. Das Abstimmen
in der Check-in-App (angemeldet, ohne Namenseingabe; Spec `2026-12-02-terminabstimmung-pwa-design.md`)
ist mit 1.25.0 veröffentlicht. **Offen bleibt** die Benachrichtigung
([FI-6](#fi-6--benachrichtigungskanal-e-mail-web-push)). Der folgende Text ist die ursprüngliche
Idee.

**Nutzen:** mittel · **Aufwand:** M — baut auf [FI-1](#fi-1--terminzusage-im-vorfeld) auf, **wirkt erst mit [FI-6](#fi-6--benachrichtigungskanal-e-mail-web-push)**

Eine Abstimmung mit mehreren Optionen: verschiedene Tage für einen Termin oder ein Tag mit
mehreren Zeitfenstern (Doodle-Prinzip). Mitglieder antworten je Option, die Verwaltung sieht die
Verteilung und wählt eine Option aus. Daraus entsteht ein regulärer Termin, und wer für diese
Option gestimmt hat, ist dort bereits als *zugesagt* eingetragen — ebenso *abgesagt* und
*unsicher*, falls die Abstimmung diese Abstufung kennt.

**Warum interessant:** Die Terminfindung für Zusatzproben, Arbeitseinsätze oder Ausschusssitzungen
läuft heute außerhalb von EhrenSache (Doodle, Messenger-Gruppe), und das Ergebnis wird danach von
Hand übertragen. Die Übernahme in die Rückmeldung schließt genau diese Lücke — und unterscheidet
die Idee von [FI-20](#fi-20--einfache-umfragen): Sie ist kein zweites Antwortmuster neben FI-1,
sondern dessen Vorstufe. Die Antwort auf die gewählte Option *ist* die spätere Zusage.

**Berührt:** neue Tabellen für Abstimmung, Optionen und Antworten je Mitglied und Option ·
neue Ressource in `api.php` samt Eintrag in `demo_mode.php` · Übernahme nach
`appointment_responses` (Regeln aus `private/helpers/responses.php`) · Dashboard: Anlegen,
Auswertung, Auswahl · PWA: Abstimmen · [FI-17](#fi-17--offene-punkte-unter-mein-konto) als
Hinweis „offene Abstimmung", solange FI-6 fehlt · vermutlich ein Feature-Schalter (`FEATURES`).

**Vorher zu klären:**

- **Wer darf abstimmen?** Naheliegend dieselbe Zielgruppe wie beim späteren Termin, also
  Terminart und Gruppen schon an der Abstimmung festlegen. Sonst stimmen Mitglieder ab, die beim
  entstandenen Termin gar nicht erwartet werden, und ihre Zusage hängt an einem Termin, der sie
  nicht betrifft.
- **Antwortstufen je Option.** Nur ja/nein oder ja/vielleicht/nein? Die dreistufige Variante
  passt direkt auf *zugesagt / unsicher / abgesagt*, ist aber mühsamer auszufüllen.
- **Was wird aus Nichtantworten?** Wer nicht abgestimmt hat, bekommt keine Rückmeldung — er
  bleibt „ohne Rückmeldung", wie bei jedem neuen Termin. Keine Absage erfinden.
- **Mehrere Optionen übernehmen?** Bei Zeitfenstern kann es sinnvoll sein, zwei Fenster als zwei
  Termine anzulegen (z. B. Schichten). Das streift [FI-9](#fi-9--dienst--und-schichtplanung-für-veranstaltungen)
  — klare Grenze ziehen, sonst wird die Abstimmung zur Schichtplanung.
- **Frist und Abschluss.** Endet die Abstimmung zu einem Zeitpunkt oder erst mit der Auswahl?
  Danach schreibgeschützt; spätere Änderungen laufen über die Rückmeldung am Termin.
- **Sichtbarkeit der Stimmen.** Wie bei FI-1 eine Offenlegung innerhalb des Vereins
  (`DATENSCHUTZ.md`); sinnvoll dieselbe Regel wie die Namenssichtbarkeit der Terminart.
- **Aufbewahrung.** Nach der Übernahme sind die Stimmen zu den nicht gewählten Optionen
  wertlos — Löschfrist festlegen, statt sie unbegrenzt zu halten.
- **Verhältnis zu FI-20.** Wird FI-26 gebaut, ist FI-20 im Kern erledigt oder wird zur
  Verallgemeinerung (Optionen ohne Terminbezug). Nicht beides getrennt bauen.

---

## B · Weitere Check-in-Wege

### FI-3 · GPS-gestützter Check-in
**Nutzen:** mittel · **Aufwand:** M

Für Termine an wechselnden Orten (Auftritt, Umzug, Arbeitseinsatz im Wald) gibt ein
Administrator den Check-in frei und hinterlegt Koordinaten samt Radius. Wer sich innerhalb des
Radius befindet, kann sich in der PWA eintragen.

**Warum interessant:** Deckt genau die Lücke, für die keine TOTP-Station aufgebaut werden kann.
Eine feste Station im Proberaum lohnt sich, für einen einmaligen Auftritt lohnt sie sich nicht.

**Wo die Koordinaten sitzen, hat [FI-23](#fi-23--ort-und-ende-am-termin) vorentschieden:**
Der Ort ist seit 1.10.0 ein Freitextfeld am Termin, keine Ortstabelle. FI-3 braucht deshalb eine
eigene Ablage für Koordinaten und Radius. Naheliegend ist eine Ortstabelle, die sich aus den
vorhandenen Werten von `appointments.location` ableiten lässt — die Vorschlagsliste
(`appointments?locations=1`) zeigt, welche Orte tatsächlich benutzt werden.

**Berührt:** Koordinaten und Radius am Termin oder an einer eigenen Check-in-Freigabe · neue
Quelle im `checkin_source`-Enum von `records` (Migration; das Feld ist heute
`admin|user_totp|device_auth|auto_checkin|import`) · `auto_checkin.php` · PWA-Erfassen-Tab ·
`DATENSCHUTZ.md`. Wie eine neue Quelle sauber gekennzeichnet wird, zeigt seit 1.3.0
`station_pin` — Enum-Wert, Anzeige „Station (PIN)" in der Oberfläche und Erwähnung in
`DATENSCHUTZ.md` gehören zusammen.

**Vorher zu klären:**

- **Beweiswert.** Browser-Standort ist ohne Aufwand fälschbar — Entwicklerwerkzeuge und
  Mock-Location-Apps genügen. Für einen Förder-Verwendungsnachweis ist das schwächer als eine
  TOTP-Station (vgl. OI-6 in `OPEN-ITEMS.md` und `DATENSCHUTZ.md` Abschnitt 10.7). Die Quelle
  muss im Datensatz und in jeder Auswertung als das kenntlich sein, was sie ist.
- **Was wird gespeichert?** Aus Datenschutzsicht nur das Ergebnis („innerhalb des Radius, Ort
  *Stadthalle*"), nicht die Rohkoordinate des Mitglieds. Alles andere ist eine
  Standortdatenbank über Ehrenamtliche und braucht eine sehr gute Begründung.
- **Freigabefenster.** Nur solange der Termin läuft, mit Vor- und Nachlauf — sonst kann sich
  jemand drei Wochen später am selben Ort eintragen.
- **Technische Voraussetzung.** Die Geolocation-API verlangt HTTPS. Auf einer per HTTP
  betriebenen Vereinsinstanz ist die Funktion schlicht nicht verfügbar; das gehört in die
  Installationsvoraussetzungen.

---

### FI-4 · Registrierungsprozess für Auth-Geräte
**Nutzen:** mittel · **Aufwand:** M

Der Gerätetyp `auth_device` existiert bereits in `users.device_type` und wird in der
Geräteverwaltung als „Authentifiziert Benutzer (z. B. Fingerabdruck, Karte, PIN)" beschrieben —
ein festgelegter Registrierungs- und Zuordnungsweg existiert nicht. Diese Idee holt das nach:
Wie kommt ein Gerät in den Verein, wie lernt es ein Mitglied, wie wird es wieder entzogen?

Das Verfahren *PIN, serverseitig geprüft* und der Registrierungsweg der virtuellen Station
sind seit 1.3.0 gebaut. Seit 1.17.0 meldet sich auch ein Hardware-Terminal vom Typ
`auth_device` mit der Mitglieds-PIN über die Ressource `station` an
([OI-101](OPEN-ITEMS.md#oi-101--station-für-auth_device-öffnen-pin-anmeldung-am-hardware-terminal)).
Offen bleiben NFC und Biometrie.

**Warum interessant:** Ohne definierten Ablauf ist der Gerätetyp eine Zusage, die die Software
nicht einlöst. Und der Weg entscheidet mit, ob OI-6 — TOTP-Secret im Klartext — sich bei dieser
Gelegenheit gleich mit erledigen lässt: In der Spec ist die Selbstregistrierung der Station
bereits als Lösungsweg vorgemerkt.

**Berührt:** `users.php` · `devices.js` · `regenerate_token.php` · Gerätedokumentation ·
je nach Entscheidung eine Zuordnungstabelle Gerät ↔ Mitglied (Kartennummer, Template-Id).

**Vorher zu klären — die drei genannten Verfahren sind nicht ein Thema, sondern drei:**

| Verfahren | Wo liegt das Geheimnis | Trägt es sich selbst? |
|---|---|---|
| TOTP | Secret auf Server **und** Station, symmetrisch | nein — Registrierung heißt: einmalige Übertragung, verschlüsselte Ablage, kein Rücklesen |
| NFC | Kartennummer, praktisch eine Kennung ohne Geheimnis | nein — klonbar, nur so gut wie die Kontrolle über die Karten |
| Biometrie | Template auf dem Gerät (ESP32-Sensor) oder Schlüsselpaar im Endgerät (WebAuthn) | ja, im Fall WebAuthn |

Insbesondere sind **Fingerabdrucksensor am ESP32** und **WebAuthn auf dem Mitgliedstelefon**
zwei völlig verschiedene Produkte mit verschiedenem Datenschutzprofil: biometrisches Template in
der Hand des Vereins gegenüber einem privaten Schlüssel, der den Server nie erreicht. Vor allem
anderen ist zu entscheiden, welches der drei Verfahren überhaupt gebaut wird — alle drei
gleichzeitig ist der sichere Weg, keines davon fertig zu bekommen.

---

### FI-5 · PIN-Anmeldung am Auth-Gerät
**Nutzen:** mittel · **Aufwand:** M — **setzt FI-4 voraus**

**Umgesetzt in 1.3.0** — Spec `docs/superpowers/specs/2026-09-04-station-pin-kiosk-design.md`.

Für Mitglieder ohne installierte PWA, ohne NFC-Karte und ohne Fingerabdruck: Eingabe einer
persönlichen PIN an einem fest installierten Gerät — Prinzip Stempeluhr. Die PIN vergibt sich
das Mitglied selbst im Profil des Dashboards.

**Warum interessant:** Deckt den Rest ab. In jedem Verein gibt es Mitglieder ohne Smartphone
oder ohne Bereitschaft, eine App zu installieren; solange für die noch eine Liste geführt wird,
ist die Erfassung nicht digital. Für die Arbeitszeiterfassung mit Kommen und Gehen ist die
Analogie zur Stempeluhr zudem genau das, was Nutzer erwarten.

**Berührt:** `users` oder `members` um einen PIN-Hash erweitern (Migration) · `profile.js` ·
`change_password.php` als Vorbild für die Änderung · eigener Endpunkt für die Geräteanmeldung ·
`rate_limiter.php`.

**Vorher zu klären:**

- **Die PIN allein genügt nicht als Kennung.** Bei vierstelliger PIN und sechzig Mitgliedern
  kollidieren Werte zwangsläufig. Der Ablauf braucht zwei Schritte: erst Mitglied wählen oder
  Kennnummer eingeben, dann PIN. Bedienbar ist das, entworfen werden muss es trotzdem.
- **Rohgewalt.** Vier Stellen sind 10 000 Möglichkeiten. Das vorhandene Rate Limiting greift pro
  IP und Nutzer — an einer Station ist die IP für alle dieselbe. Es braucht eine Sperre je
  Mitgliedskonto plus eine Verzögerung, sonst ist die Idee ein Rückschritt gegenüber TOTP.
- **Speicherung.** Nur als Hash über `password_hash()`, nie im Klartext, nie in der
  Geräteverwaltung anzeigbar — ausdrücklich nicht der Weg, den `totp_secret` heute geht.
- **Beweiswert.** Eine PIN ist weitergebbar. Für die Anwesenheitserfassung im Verein
  angemessen, für einen Verwendungsnachweis das schwächste der Verfahren. Wie bei FI-3:
  kenntlich machen, nicht überhöhen.

---

## C · Vereinspflege und Komfort

### FI-6 · Benachrichtigungskanal (E-Mail, Web-Push)
**Nutzen:** hoch · **Aufwand:** M

Ein gemeinsamer Weg, Mitglieder aktiv zu erreichen: Terminerinnerung, Bitte um Zusage,
Entscheidung über einen Antrag, Freigabe einer Arbeitszeit.

**Warum interessant:** Heute ist EhrenSache eine Holschuld — wer nicht hineinschaut, erfährt
nichts. Fast jede andere Idee auf dieser Liste wird erst dadurch wirksam, FI-1 am deutlichsten.
Die Bausteine liegen bereits: Mailer, Vorlagensystem mit `base.html`, Service Worker in der PWA.

**Berührt:** `mailer.php` · `private/email_templates/` · Benachrichtigungseinstellungen in
`system_settings` und je Mitglied · Service Worker für Web-Push (VAPID-Schlüssel, Abo-Tabelle).

**Anlässe, die es heute schon gäbe:** offene Rückmeldung vor Ablauf der Frist (die Frist selbst
ist seit 1.7.0 gebaut, `responseDeadlineHours()`), Absage eines Mitglieds an Admin und Manager,
Entscheidung über einen Antrag, Freigabe einer Arbeitszeit. Quelle der Anlässe ist seit FI-17
`openItemsForMember()` in `private/helpers/open_items.php`.

**Rückmeldung direkt aus der Mail** — ein signierter Einmal-Link je Mitglied und Termin, der
ohne Anmeldung auf Zusage oder Absage führt. Das ist der Unterschied zwischen einer Mail, die
gelesen wird, und einer, die beantwortet wird. Es ist zugleich der heikelste Teil: Der Link ist
ein Zugangsmittel im Postfach. Zu entscheiden wären Gültigkeitsdauer, Einmaligkeit,
Widerrufbarkeit und was der Link außer der einen Antwort erlaubt — nach heutigem Stand nichts,
insbesondere kein Einloggen. Vor dem Bau gehört das durch dieselbe Prüfung wie die
Passwort-Reset-Token.

**Vorher zu klären:** Der Versand braucht einen Auslöser zur richtigen Zeit — ohne Cron auf dem
Hosting bleibt nur ein Anstoß beim nächsten Seitenaufruf, was unzuverlässig ist. Außerdem:
E-Mail zuerst (funktioniert überall) oder Push zuerst (auffälliger, aber an die PWA gebunden)?
Und wer schaltet was ab — sonst empfindet ein Teil der Mitglieder das Ganze als Belästigung.

**Was den Cron-Teil entschärft:** `private/demo/cron.php` zeigt seit 1.6.x, dass ein
argumentloser Dateiaufruf als Aufhänger im Shared Hosting trägt. Das löst die Frage nicht — ein
Verein ohne Aufgabenplaner bleibt ohne Versand —, aber das Muster ist erprobt und muss nicht
erfunden werden. Solange FI-6 nicht steht, deckt [FI-17](#fi-17--offene-punkte-unter-mein-konto)
denselben Bedarf als Holschuld: ohne Infrastruktur, ohne Zustellrisiko und mit einem Bruchteil
des Aufwands.

**Web-Push — Stand der Überlegung vom 2026-10-08:**

- *Die PWA verschickt nichts selbst.* Sie holt die Erlaubnis ein (nur nach einem Tipp des
  Nutzers) und meldet sich beim Push-Dienst des Browsers an; Endpoint und Schlüssel speichert
  der Server in einer Abo-Tabelle je Gerät. Zur gegebenen Zeit schickt **der Server** eine mit
  VAPID signierte Nachricht, der Service Worker zeigt sie an — auch bei geschlossener App.
  Lokal geplante Erinnerungen ohne Server gibt es nicht (die Notification Triggers API wurde
  nie ausgeliefert). Push hängt damit an derselben Auslöserfrage wie die Mail.
- *iOS* stellt Push erst ab 16.4 zu und **nur an eine auf dem Home-Bildschirm installierte**
  PWA, nicht im Safari-Tab. Ein Teil der Mitglieder bekäme also nichts, ohne es zu merken.
- *Verschlüsselung:* Nachrichten mit Inhalt verlangen RFC 8291 (ECDH + AES-GCM). Mit
  `ext-openssl` von Hand machbar, aber fehleranfällig; `web-push-php` brächte Abhängigkeiten,
  die das Projekt bewusst nicht hat. Ausweg: **Push ohne Inhalt** als reiner Weckruf, der
  Service Worker holt sich dann `my_open_items` selbst. Dafür braucht er das Token, das heute
  in `localStorage` liegt und im Service Worker nicht erreichbar ist — es müsste zusätzlich
  in IndexedDB.
- *Datenschutz:* Die Endpoints liegen bei Google, Apple bzw. Mozilla. Mit verschlüsseltem
  Inhalt sehen sie nur Metadaten, trotzdem gehört das samt Einwilligung und Abmeldung je
  Gerät in `DATENSCHUTZ.md`.
- *Kein Ersatz für [OI-67](OPEN-ITEMS.md#oi-67--offene-ansichten-merken-nicht-dass-sich-daten-geändert-haben):*
  Push als Signal „Daten haben sich geändert“ wäre eine Zweckentfremdung; SSE und WebSocket
  sind dort aus demselben Hosting-Grund verworfen.
- *Unabhängig von [OI-43](OPEN-ITEMS.md#oi-43--offline-betrieb-der-check-in-pwa):* Push braucht
  den Service Worker, aber keinen Cache.

**Vorschlag zur Reihenfolge:** E-Mail zuerst, weil sie jeden erreicht, auch iOS ohne
installierte App; Push danach als zweiter Kanal mit denselben Anlässen aus
`openItemsForMember()`. Beide erst, wenn die Auslöserfrage beantwortet ist — sonst entsteht
ein Kanal ohne Absender.

**Stufung nach Auslöser — Stand der Überlegung vom 2026-12-03:**

Die Auslöserfrage betrifft nicht alle Anlässe, sondern nur die zeitgesteuerten. Getrennt nach
dem, was den Versand anstößt:

| Stufe | Auslöser | Anlässe | Braucht Cron |
|---|---|---|---|
| 1a | Ereignis im selben Request | Absage an Admin und Manager, Antrag entschieden, Arbeitszeit freigegeben, neue Abstimmung, Termin abgesagt oder verschoben | nein |
| 1b | Mensch per Knopf | „An offene Rückmeldungen erinnern“ am Termin bzw. an der Abstimmung — der Manager ist der Auslöser | nein |
| 2 | Uhrzeit | Frist läuft morgen ab, Termin morgen, Geburtstag oder Jubiläum (FI-10, FI-13) | ja |
| 3 | wie 1 und 2 | dieselben Anlässe als Web-Push ohne Inhalt (siehe oben) | wie 1 und 2 |

Stufe 1 lässt sich bauen, ohne die Auslöserfrage zu beantworten, und deckt bereits die meisten
Anlässe ab. Nur Stufe 2 hängt an einem Aufgabenplaner.

*Anleitung für den Webmaster (Stufe 2)* — drei Wege, in dieser Reihenfolge dokumentieren:

1. **Cron des Hosters.** Die meisten Pakete für Shared Hosting haben einen, oft nur mit
   Dateipfad und ohne Argumente. Muster ist `private/demo/cron.php` (`docs/DEMO.md`, Abschnitt 3):
   ein argumentloser Einstieg, der bei falschem Stand mit Rückgabewert 1 endet statt still.
2. **Web-Cron.** Für Hoster ohne Aufgabenplaner: ein Endpunkt, den der Web-Cron des Hosters oder
   ein externer Dienst (etwa cron-job.org) aufruft. Er braucht ein eigenes Geheimnis, das nur
   den Versand anstößt, keine Daten zurückgibt und mehrfach aufgerufen nichts doppelt versendet.
   Das Geheimnis steht dabei in der Adresse und damit in Zugriffsprotokollen; deshalb darf es
   nichts weiter erlauben.
3. **Kein Aufgabenplaner.** Dann bleiben Stufe 1 und [FI-17](#fi-17--offene-punkte-unter-mein-konto).
   Ehrlich so dokumentieren. **Kein Pseudo-Cron** über den nächsten Seitenaufruf: Er versagt genau
   dann, wenn niemand die App öffnet — und das ist der Fall, für den die Erinnerung gedacht ist.

*Zum Betrieb gehört dazu:*
- Die Einstellungen zeigen, wann der Aufgabenplaner zuletzt lief. Ohne diese Anzeige fällt ein
  nie gelaufener Cron niemandem auf.
- Versand je Lauf drosseln — SMTP im Shared Hosting hat Stundengrenzen.
- Abmeldung je Mitglied und Anlass, dazu ein `List-Unsubscribe`-Header in jeder Mail.

**Verhältnis zu [FI-28](#fi-28--teilen-in-messenger-whatsapp-signal-threema):** Das Teilen in den
Gruppenchat deckt die Anstöße an die ganze Gruppe ab, ohne Cron und ohne Zustellweg. FI-6 bleibt
für das, was persönlich ist: Erinnerung an das einzelne Mitglied, Entscheidung über den eigenen
Antrag, Einmal-Links zur Rückmeldung.

---

### FI-28 · Teilen in Messenger (WhatsApp, Signal, Threema)
**Nutzen:** hoch · **Aufwand:** S

EhrenSache erzeugt einen fertigen Text samt Link für den Gruppenchat; ein Mensch postet ihn. Kein
Bot, keine Schnittstelle zu einem Messenger, kein Versand durch den Server.

**Warum interessant:** Die meisten Vereine organisieren sich in WhatsApp-Gruppen, und andere
Vereins-Apps setzen dagegen auf eigenen Chat und eigene Gruppen. EhrenSache hat das bewusst
nicht (*Keine Pinnwand, kein Chat, keine Dateiablage* in `OPEN-ITEMS.md`) — FI-28 ist die
Kehrseite dieser Entscheidung: Es nutzt den Chat, den der Verein schon hat, statt mit ihm zu
konkurrieren. Weil ein Mensch auslöst, braucht es weder Cron noch Telefonnummern noch Einwilligung
in einen neuen Kanal, und es wirkt in jeder Installation sofort.

**Technik:**
- `navigator.share()` in Check-in-App und Dashboard öffnet das Teilen-Menü des Geräts. Damit ist
  WhatsApp ein Ziel unter vielen, neben Signal, Threema und Telegram — kein Messenger wird
  bevorzugt, was für datenschutzbewusste Vereine zählt.
- Ersatz am Desktop: „Text kopieren“ (`navigator.clipboard`, wie heute schon in `polls.js` und
  `calendar_feed.js`). Ein Knopf „In WhatsApp öffnen“ über `wa.me` war gebaut und ist am
  2026-12-04 wieder entfallen: Er sparte nur das Einfügen und bevorzugte einen Messenger.
- Den Text baut das Backend, damit Zahlen und Formulierung in Dashboard und PWA gleich sind
  (Leitplanke „Die Fachlogik liegt im Backend“). Frontend nur über `data-action`, CSP bleibt.

**Anlässe:**

| Anlass | Beispieltext |
|---|---|
| Abstimmung ([FI-26](#fi-26--terminabstimmung-mit-übernahme-in-den-termin)) | „Wann proben wir das Zusatzkonzert? Bitte bis Fr. abstimmen: <Link>“ — der stärkste Fall, weil die Seite ohne Konto funktioniert |
| Offene Rückmeldungen ([FI-1](#fi-1--terminzusage-im-vorfeld)) | „Probe Do 19:30: 23 Zusagen, 12 noch offen. Bitte zurückmelden: <Link>“ |
| Besetzungslücke ([FI-14](#fi-14--untergruppen-register-und-besetzungsübersicht)) | „Konzert 14.12.: Tenorhorn 1 von 3, Tuba 0 von 2“ |
| Absage oder Änderung eines Termins | „Probe am Do. fällt aus“ / „Neuer Ort: …“ |
| Offene Schichten ([FI-9](#fi-9--dienst--und-schichtplanung-für-veranstaltungen)) | „Ausschank Sa 18–21 Uhr: noch 2 Plätze frei“ — nimmt FI-9 die Abhängigkeit von FI-6 für diesen Anlass |

**Grenzen, die von Anfang an gelten:**
- **Keine Namen der Säumigen** im Gruppentext — nur Zahlen. Eine Liste, wer sich noch nicht
  gemeldet hat, im Gruppenchat ist ein Pranger und gibt Daten an alle Gruppenmitglieder weiter,
  auch an Nicht-Mitglieder des Registers.
- **Gruppenlinks sind nie persönlich.** Der Link führt in die App (meist angemeldet) bzw. auf die
  öffentliche Abstimmungsseite. Rückmelden ohne Anmeldung per Einmal-Link bleibt FI-6 vorbehalten,
  weil ein solcher Link einem Mitglied gehört.
- **Das Kalender-Abo (FI-8) nie in die Gruppe** — das Token ist persönlich. Teilen dort höchstens
  an sich selbst.
- **Linkvorschau:** Der Abstimmungslink trägt das Token im Fragment (`abstimmung.html#<token>`),
  der Abruf der Vorschau sieht es nicht. Möglich ist nur eine allgemeine Vorschaukarte über
  statische Open-Graph-Angaben in `abstimmung.html`; ein Vereinsname darin bräuchte PHP. Das
  Fragment bleibt trotzdem richtig.

**Bewusst nicht: WhatsApp Business Platform (Cloud API von Meta).** Am 2026-12-03 geprüft und
verworfen. Jeder Verein bräuchte ein eigenes Meta-Business-Konto mit verifizierter Nummer und
freigegebenen Vorlagen, jede Nachricht kostet, die Telefonnummern aller Mitglieder müssten mit
Einwilligung erhoben werden, die Daten gingen an Meta in die USA, und in bestehende Gruppen
posten kann die Schnittstelle praktisch nicht. Kanäle und Communities haben keine Schnittstelle.
Inoffizielle Brücken, die ein WhatsApp-Konto fernsteuern, scheiden ebenfalls aus: Sie verstoßen
gegen die Nutzungsbedingungen, das Konto kann gesperrt werden, und sie bräuchten einen
Dauerdienst, den Shared Hosting nicht hat.

**Berührt:** kleine Ressource oder Erweiterung der vorhandenen Handler für den Text · `polls.js`,
`appointments.js`, Termin- und Abstimmungsansicht der Check-in-App · ggf. Open-Graph-Angaben in
`abstimmung.html`.

**Vorher zu klären:**
- Wer darf teilen? Abstimmungs- und Absagetexte Admin und Manager; offene Rückmeldungen und
  Besetzung zeigen Zahlen, die einem Mitglied nicht unbedingt zustehen — Sichtbarkeit wie in der
  jeweiligen Ansicht, keine neue Regel.
- Feste Texte oder bearbeitbar vor dem Teilen? Das Teilen-Menü der meisten Messenger lässt den
  Text vor dem Absenden ohnehin ändern; eine eigene Bearbeitung ist vermutlich unnötig.

---

### FI-7 · Terminserien für wiederkehrende Proben
**Nutzen:** hoch · **Aufwand:** M

**Umgesetzt in 1.11.0** — Spec `docs/superpowers/specs/2026-09-18-terminserien-feiertage-design.md`,
zusammen mit dem Feiertagsteil von [FI-16](#fi-16--feiertage-und-ferien-im-terminkalender) und
[OI-64](OPEN-ITEMS.md#oi-64--im-kalender-lässt-sich-kein-termin-anlegen). Entschieden: Serie als
Regel **und** echte Einzeltermine mit `series_id` (nicht berechnet); immer mit Enddatum, höchstens
12 Monate, „Serie fortsetzen" verlängert; wöchentlich (alle 1–4 Wochen, mehrere Wochentage) oder
monatlich nach Position, keine tägliche/jährliche Regel; Ausfälle in `exdates` statt eines
`is_cancelled`-Felds; Bearbeiten als „nur dieser" oder „dieser und alle folgenden" — kein „alle";
Termine mit erfassten Daten werden von Serienaktionen nie gelöscht, sondern abgelöst
(`is_detached`) und gemeldet; Vorschau vor jedem Schreiben, vom Server berechnet. Der Text unten
beschreibt den Entwurfsstand vor der Umsetzung, einschließlich zweier damals offener Fragen —
beide sind in der Spec entschieden.

Ein Termin mit Wiederholungsregel („jeden Dienstag 19:30 bis Ende Juli") erzeugt die
Einzeltermine; einzelne Ausfälle lassen sich streichen.

**Warum interessant:** Die wöchentliche Probe ist der Normalfall eines Musikvereins. Heute legt
jemand rund vierzig Termine im Jahr von Hand an — die absehbar lästigste wiederkehrende Arbeit
im System und ein guter Grund, es gar nicht erst zu benutzen.

**Berührt:** `appointments` um einen Serienbezug erweitern (Migration) · `appointments.php` ·
`appointments.js` · Kalenderansicht.

**Entwurfsstand vom 2026-09-16.** Die beiden Fragen, die hier bis dahin offen standen —
materialisieren oder berechnen, und was beim Ändern mit bereits erfassten Anwesenheiten
geschieht — sind aus dem Ideen-Backlog beantwortet. Sie sind damit **nicht** beschlossen; sie
sind ein durchgerechneter Vorschlag, der in eine Spec gehört, bevor eine Zeile entsteht:

| Frage | Vorschlag | Begründung |
|---|---|---|
| Speicherform | Serie als Regel, dazu **echte Einzeltermine** mit `series_id` | `records`, `exceptions` und `appointment_responses` zeigen alle auf eine `appointment_id`. Eine berechnete Serie hätte keine |
| Horizont | offene Serien bis ca. 12 Monate erzeugen, ein Cron verlängert | Ohne Cron bleibt der Verein im ersten Jahr trotzdem vollständig bedient — die Verlängerung ist Komfort, kein Blocker (anders als bei [FI-6](#fi-6--benachrichtigungskanal-e-mail-web-push)) |
| Regelformat | Teilmenge von RFC 5545, z. B. `FREQ=WEEKLY;INTERVAL=2;BYDAY=TU` | Direkt verwendbar für [FI-8](#fi-8--kalender-abo-ics-feed), kein eigenes Format zu pflegen |
| Bearbeiten | „nur dieser" / „dieser und alle folgenden" / „alle" | Der Bedienstandard jedes Kalenders; alles andere überrascht |
| Einzeln Geänderte | Kennzeichen `is_detached`, wird von der Serie nicht mehr überschrieben | Sonst überschreibt eine Serienänderung genau die Termine, die jemand bewusst angefasst hat |
| Ausfälle | übersprungene Daten in `exdates` der Serie | Ein gestrichener Termin ist eine Eigenschaft der Regel, kein gelöschter Datensatz |
| Löschen | Termine mit Anwesenheiten oder Rückmeldungen nie hart löschen, nur `is_cancelled` | Erfasste Anwesenheit ist die Primärdatei des Systems |
| Zeitzone | lokale Zeit speichern (`DATE` + `TIME`), Erzeugung über `DateTimeImmutable` | „Jeden Dienstag 19:30" heißt auch nach der Zeitumstellung 19:30 |
| Gruppen | Zuordnung an der Serie, Vererbung auf die Einzeltermine | Ansonsten pflegt jemand vierzigmal dieselbe Gruppe |

**Weiterhin offen:** Was geschieht bei „dieser und alle folgenden", wenn an einem der folgenden
Termine schon Anwesenheiten hängen — mitziehen, abhängen (`is_detached`) oder die Änderung
verweigern? Der Vorschlag oben legt das Abhängen nahe, entschieden ist es nicht. Zweitens die
Rückwirkung auf [FI-1](#fi-1--terminzusage-im-vorfeld): Erbt ein neu erzeugter Serientermin die
Rückmeldepflicht seiner Terminart, und was passiert mit den Antworten, wenn ein Termin
verschoben wird?

**Gehört zusammen mit** [FI-16](#fi-16--feiertage-und-ferien-im-terminkalender) entworfen: Eine
Wochenserie ohne die Option „Feiertage überspringen" legt den Termin zuverlässig auf
Fronleichnam.

**Eingeplant am 2026-09-18** als 1.11.0, zusammen mit dem Feiertagsteil von FI-16 und
[OI-64](OPEN-ITEMS.md#oi-64--im-kalender-lässt-sich-kein-termin-anlegen) (Anlegen per Klick in
den Kalender — dort beginnt eine Serie). Erst nach 1.10.0: Eine Serie muss Ort und Ende aus
[FI-23](#fi-23--ort-und-ende-am-termin) mitführen, und beide Vorhaben bräuchten sonst eine
Migration mit demselben `from`.

---

### FI-23 · Ort und Ende am Termin
**Nutzen:** mittel · **Aufwand:** M — *der Ort allein wäre S*

**Umgesetzt in 1.10.0** — Spec `docs/superpowers/specs/2026-09-18-pwa-terminliste-ort-ende-design.md`,
zusammen mit der Terminliste der Check-in-App. Entschieden: Ort als Freitext mit Vorschlägen aus
bisher verwendeten Orten (keine Ortstabelle), Ende als Uhrzeit mit Folgetag-Regel, ein Ende
gleich dem Beginn wird abgelehnt. Kein zweites Freitextfeld „Anmerkungen". Der Text unten
beschreibt den Stand vor der Umsetzung.

Ein Termin trägt heute Titel, Beschreibung, Datum und Startzeit — mehr nicht
(`{PREFIX}appointments`). Es fehlen **wo** und **wie lange**. Wer den Ort eines Auftritts
mitteilen will, schreibt ihn in die Beschreibung; wer die Dauer angeben will, gar nicht.

**Rein informativ.** Beide Felder sind eine Mitteilung an die Mitglieder und **nichts
weiter**. Das Ende wird nicht ausgewertet, beeinflusst die Anwesenheit nicht und verändert die
Pünktlichkeitsrechnung nicht — ein Check-in nach Terminende bleibt genau das, was er heute ist.
Das ist die wichtigste Festlegung dieses Eintrags, weil sie den Aufwand begrenzt: Ohne sie
zöge das Feld `statistics.php`, den Druckbericht und die Zeitkorrektur nach sich.

**Warum interessant:** Weniger wegen des eigenen Nutzens als deshalb, weil **drei Einträge
dieser Liste die Felder bereits voraussetzen, ohne es zu sagen**:

- [FI-8](#fi-8--kalender-abo-ics-feed) braucht `LOCATION` und `DTEND`. Ohne sie liefert das
  Kalender-Abo ortlose Termine mit geratener Länge — und verliert genau den Nutzen, der es zur
  günstigsten Idee der Liste macht. Die Einstufung „Aufwand S" bei FI-8 gilt nur, wenn die
  Felder vorher existieren.
- [FI-19](#fi-19--terminvorlagen) nennt „Ort" wörtlich als eines der Vorbelegungsfelder.
- [FI-3](#fi-3--gps-gestützter-check-in) hängt Koordinaten an den Termin. Anderer Datentyp,
  aber dieselbe Stelle im Modell — wird beides getrennt entschieden, steht später ein
  Ortsname neben einem Koordinatenpaar, das nichts von ihm weiß.

Für die Mitglieder zählt der Unterschied zwischen Probenabend und Auftritt: Die wöchentliche
Probe ist immer am selben Ort und ungefähr gleich lang, ein Auftritt oder Arbeitseinsatz nicht.
Gerade dort steht die Information heute im Fließtext oder nirgends.

**Berührt:** Migration plus `private/setup/ehrensache_db.sql` ·
`private/handlers/appointments.php` (SELECT, `$allowedFields` in POST und PUT,
Dublettenprüfung) · `public/js/modules/appointments.js` (Tabelle, Modal, Kalender-Popup) ·
PWA: Terminwahl beim Check-in und Terminliste · CSV-Import und -Export samt Spaltenzuordnung ·
`API.md`. **Nicht berührt:** `statistics.php`, Pünktlichkeit, Druckberichte.

**Vorher zu klären:**

- **Kein zweites Freitextfeld.** `description` gibt es bereits und steht im Dashboard als
  eigene Tabellenspalte. Ein zusätzliches „Anmerkungen" wären zwei Felder ohne trennscharfe
  Bedeutung — die füllt auf Dauer niemand konsistent, und die Anzeige muss beide unterbringen.
  Vorschlag: Ort und Ende als benannte Felder, Beschreibung bleibt, wie sie ist.
- **Dauer als Endzeit oder als Minutenzahl?** `end_time TIME NULL` liegt an ICS (`DTEND`) näher
  und liest sich im Formular natürlicher, braucht aber eine Regel für den Überlauf über
  Mitternacht (Vorschlag: `end_time < start_time` bedeutet Folgetag — kleinster Eingriff, weil
  `date` und `start_time` ohnehin getrennt liegen). `duration_minutes` hat das Problem nicht,
  zwingt aber jede Anzeige zum Rechnen und jede Eingabe zum Umdenken.
- **Ort als Freitext oder als eigene Tabelle?** Freitext ist eine Spalte und fertig. Eine
  Ortsliste (`locations`) wäre dagegen die Stelle, an der [FI-3](#fi-3--gps-gestützter-check-in)
  später Koordinaten und Radius anhängt, statt sie ein zweites Mal am Termin zu führen. Die
  Entscheidung gehört deshalb **vor** FI-3, nicht danach.
- **Beide Felder optional.** Alles andere bricht jeden Bestandstermin und jeden automatisch
  erzeugten Check-in-Termin, der weder Ort noch Ende kennt und auch keins bekommen kann.
  Anzeige und Export müssen den leeren Fall sauber darstellen — das ist der Normalfall, nicht
  die Ausnahme.
- **Reimport-Identität bleibt unberührt.** Ein Termin wird beim CSV-Reimport über Datum,
  Uhrzeit und Terminart wiedererkannt (siehe `OPEN-ITEMS.md`, Abschnitt zur Terminzuordnung).
  Weder Ort noch Ende dürfen in dieses Merkmal einfließen, sonst erzeugt derselbe Bestand nach
  einer Ortskorrektur Dubletten.

**Aufteilbar.** Der Ort zuerst ist der lohnendste Schritt: eine optionale Spalte, keine
Berührung der Auswertung, und er hebt sofort den Wert von FI-8 und FI-19. Das Ende kann mit
FI-8 zusammen kommen oder warten, bis ein Verein danach fragt.

---

### FI-8 · Kalender-Abo (ICS-Feed)
**Nutzen:** mittel · **Aufwand:** S — Voraussetzung [FI-23](#fi-23--ort-und-ende-am-termin) **seit 1.10.0 erfüllt**

**Umgesetzt in 1.23.0** — Spec `docs/superpowers/specs/2026-10-07-kalender-abo-design.md`.
Entschieden: eigenes Token (nur Hash gespeichert), Termine der eigenen Gruppen für jede Rolle,
eigene Rückmeldung im Titel, abgesagte standardmäßig ausgeblendet, Europe/Berlin mit VTIMEZONE,
Einzeltermine statt RRULE, Funktion standardmäßig aus.

Persönliche, mit Token geschützte Kalender-URL, die jedes Mitglied in Telefon oder
Mail-Programm abonniert. Nur lesend, nur die Termine der eigenen Gruppen.

**Der Aufwand „S" gilt nur mit FI-23.** Ohne `location` und `end_time` am Termin exportiert der
Feed Einträge ohne Ort und mit geratener Länge — technisch ein gültiger Kalender, praktisch
eine Liste von Titeln. Seit 1.10.0 sind beide Felder da: `LOCATION` und `DTEND` lassen sich
direkt übernehmen; ein Ende vor dem Beginn ergibt `DTEND` am Folgetag, ohne Ende bleibt es beim
reinen `DTSTART`. *(Am 2026-10-07 anders entschieden: Termine ohne Ende oder mit Ende gleich
Beginn erhalten im Feed zwei Stunden Dauer.)*

**Warum interessant:** Sehr viel Wirkung für sehr wenig Code — ICS ist Textausgabe, keine
Bibliothek nötig, was zur Linie des Projekts passt (kein PDF-Export, „würde eine Bibliothek
einschleppen"). Vereinstermine stehen damit dort, wo die Leute ohnehin hinschauen.

**Berührt:** neue Ressource in `api.php` · Token-Erzeugung analog `regenerate_token.php` ·
Profilbereich für die URL.

**Vorher zu klären:** Ein Abo-Link wird zwangsläufig weitergegeben oder landet in einem
Cloud-Kalender. Deshalb ein eigenes, separat widerrufbares Token — nicht das API-Token
wiederverwenden, das schreibenden Zugriff hätte.

**Nur die Abo-Richtung.** FI-8 gibt Termine nach außen. Die Gegenrichtung — fremde Kalender
einlesen, etwa Schulferien — ist ein anderes Feature mit anderen Problemen und steht als
[FI-18](#fi-18--kalender-import-ics). Gemeinsam ist beiden nur das Dateiformat. Wird
[FI-7](#fi-7--terminserien-für-wiederkehrende-proben) vorher gebaut, fällt der Export der
Wiederholungsregel hier ohne Zusatzarbeit an, weil die Serie ohnehin in RFC-5545-Schreibweise
vorliegt.

**Stand 2026-09-18:** Nach 1.10.0 (FI-23) erfüllt, damit echt „S". Bewusst **nicht** Teil von
1.11.0 (FI-7/FI-16) — unabhängig davon und als eigenes kleines Paket vor oder nach der Serie
möglich; danach entfällt nur der Nachtrag der Regel.

---

### FI-16 · Feiertage und Ferien im Terminkalender
**Nutzen:** mittel · **Aufwand:** M — **entfaltet sich erst mit [FI-7](#fi-7--terminserien-für-wiederkehrende-proben)**

**Feiertagsteil umgesetzt in 1.11.0** — Spec
`docs/superpowers/specs/2026-09-18-terminserien-feiertage-design.md`, zusammen mit
[FI-7](#fi-7--terminserien-für-wiederkehrende-proben). Entschieden: berechnet (Gauß/Meeus), ohne
`ext-calendar`, bundesweite Feiertage plus ein einstellbares Bundesland (`holiday_region`, leer =
nur bundesweit); im Kalender angezeigt und in der Serienvorschau abgewählt, nicht als eigener
Termin angelegt. **Ferien bleiben offen und hängen weiterhin an [FI-18](#fi-18--kalender-import-ics)**
— dafür gebraucht wird ein Import, den es nicht gibt. Der Text unten beschreibt den Entwurfsstand
vor der Umsetzung.

Der Kalender kennt gesetzliche Feiertage und, optional, Schulferien. Eine Terminserie bekommt
dadurch die Optionen „Feiertage überspringen" und „Ferien überspringen".

**Warum interessant:** Ohne das legt jede Wochenserie zuverlässig Proben auf Karfreitag und in
die Sommerferien, und jemand räumt sie von Hand wieder ab — womit der Hauptnutzen von FI-7 zur
Hälfte wieder verloren ist. Für sich allein ist es dagegen nur Kalenderdekoration; deshalb
gemeinsam entwerfen, auch wenn nur FI-7 gebaut wird.

**Berechnen statt importieren.** Die beweglichen Feiertage hängen alle am Osterdatum, und das
lässt sich rechnen (Gauß/Meeus). Damit braucht es keine Datenquelle, keinen jährlichen Import
und keine Internetverbindung — und ausdrücklich **nicht** `ext-calendar`: `easter_days()` ist an
diese Erweiterung gebunden, die auf einem Teil der Hostings fehlt, und stünde damit im
Widerspruch zu `requires` in `version.json`. Eine eigene kleine Klasse (Arbeitstitel
`HolidayCalculator`) ist ein paar Dutzend Zeilen und hat keine Abhängigkeit.

**Berührt:** neuer Helfer in `private/helpers/` · Bundesland als Einstellung in
`system_settings` · Kalenderansicht in `appointments.js` · bei FI-7 zwei Serienoptionen.

**Vorher zu klären:**

- **Wie weit geht der Feiertagsteil?** Bundesweite Feiertage plus das eigene Bundesland deckt
  den Normalfall. Die Sonderfälle sind zwei: Buß- und Bettag ist nur in Sachsen gesetzlich, und
  Mariä Himmelfahrt gilt in Bayern nur in Gemeinden mit überwiegend katholischer Bevölkerung —
  Letzteres ist auf Bundeslandebene gar nicht korrekt abbildbar. Ehrlicher wäre, das offen zu
  benennen und zusätzlich eigene Termine als Feiertag markierbar zu machen, als eine Tabelle zu
  pflegen, die stillschweigend falsch liegt.
- **Ein Bundesland oder mehrere?** Ein Verein an einer Landesgrenze hat Mitglieder aus zwei
  Bundesländern. Voraussichtlich trotzdem eine Einstellung je Installation — alles andere zieht
  eine Zuordnung je Mitglied nach sich.
- **Ferien sind keine Feiertage.** Sie sind nicht berechenbar, ändern sich jährlich und müssten
  eingelesen werden — das ist [FI-18](#fi-18--kalender-import-ics) und sollte FI-16 nicht
  blockieren. Feiertage zuerst, Ferien später oder nie.
- **Was heißt „überspringen"?** Den Termin gar nicht erzeugen oder ihn als abgesagt anlegen?
  Ersteres ist sauberer, Letzteres zeigt dem Mitglied, dass an dem Tag bewusst nichts ist.
  Berührt `is_cancelled` und `exdates` aus FI-7 und ist dort mitzuentscheiden.

**Eingeplant am 2026-09-18:** Der **Feiertagsteil** geht mit FI-7 in 1.11.0. Ferien bleiben
draußen — sie hängen an [FI-18](#fi-18--kalender-import-ics), und das ist nicht eingeplant.
Einen „Feiertag-Import" gibt es in diesem Sinne nicht: berechnet, nicht eingelesen.

---

### FI-17 · Offene Punkte unter „Mein Konto"
**Nutzen:** hoch · **Aufwand:** S

**Umgesetzt in 1.13.0** (Branch `feat/fi17-offene-punkte`, Spec
`docs/superpowers/specs/2026-09-22-offene-punkte-design.md`): Karte „Offene Punkte" im Dashboard
unter „Mein Profil" und einklappbarer Block oben im PWA-Tab „Erfassen", beide gespeist über die
neue Ressource `my_open_items` bzw. den Helfer `openItemsForMember()`. Entschieden wurde: nur
systemerzeugte Punkte, kein Hinweistext eines Admins (dafür bräuchte es einen adressierten Weg,
siehe „Vorher zu klären" unten); Ablehnungen bleiben 14 Tage ab Entscheidung sichtbar;
Rückmeldungen zählen nur bis 14 Tage im Voraus, damit Terminserien die Übersicht nicht fluten;
Antippen springt an die zuständige Stelle, statt die Aktion selbst anzubieten.

Eine Übersicht im eigenen Bereich, die zeigt, was das System gerade von einem will: Termine
ohne Rückmeldung, deren Frist läuft; ein abgelehnter oder noch offener Entschuldigungsantrag;
eine Arbeitszeit, die auf Freigabe wartet; ein Hinweis, den ein Admin hinterlegt hat.

**Warum interessant:** Es ist die billigste Antwort auf das Problem, das
[FI-6](#fi-6--benachrichtigungskanal-e-mail-web-push) teuer löst. EhrenSache ist heute eine
Holschuld — wer hineinschaut, erfährt nichts Gebündeltes, sondern muss vier Bereiche einzeln
durchsehen. Eine Sammelansicht braucht dafür keinen Versandweg, keinen Cron, keine
VAPID-Schlüssel und kein Opt-out je Mitglied: Die Daten liegen alle schon da, es ist im Kern
eine Abfrage und eine Karte. Wer beides baut, speist FI-6 später aus derselben Quelle.

**Berührt:** Profilbereich in `public/index.html` und `public/js/modules/profile.js` · eine
sammelnde Abfrage (entweder neue Ressource oder Erweiterung von `session_info`) ·
`responses.php` für die offenen Rückmeldungen · PWA, wenn die Übersicht auch dort erscheinen
soll.

**Vorher zu klären:**

- **Eine Ressource oder vier Abfragen?** Vier vorhandene Endpunkte nacheinander aufzurufen ist
  ohne neuen Code zu haben, kostet aber vier Anfragen bei jedem Aufruf des Profils. Eine eigene
  Ressource ist sauberer und der Ort, an dem später auch FI-6 nachsieht.
- **Was ist eine „Nachricht eines Admins"?** Das ist der Punkt, an dem der Eintrag kippen kann.
  Ein vom Admin gesetzter Hinweistext, den jeder sieht, ist eine Einstellung und harmlos. Eine
  Nachricht **an ein bestimmtes Mitglied** ist der Anfang eines Postfachs — und damit genau das,
  was unter „Nicht auf dieser Liste" als Chat ausgeschlossen ist. Vorschlag: nur systemerzeugte
  Punkte plus ein globaler Hinweistext; alles Adressierte bleibt draußen, bis jemand einen
  belegten Bedarf nennt.
- **Leerer Zustand.** Die Ansicht muss gut aussehen, wenn nichts offen ist — das ist der
  Normalfall. „Nichts zu tun" ist eine Aussage, keine leere Liste.
- **Nur eigene Daten.** Die Übersicht zeigt ausschließlich den angemeldeten Benutzer. Für
  Manager ist sie keine Arbeitsliste — deren offene Freigaben sind eine andere Frage und
  gehören nicht hierher. Diese Frage ist [FI-24](#fi-24--freigaben-in-der-check-in-app).

---

### FI-24 · Freigaben in der Check-in-App
**Nutzen:** mittel · **Aufwand:** M

**Umgesetzt in 1.23.0** — Spec `docs/superpowers/specs/2026-10-08-fi-24-freigaben-pwa-design.md`.
Entschieden: kein sechster Tab, sondern ein Umschalter „Anwesenheit | Offene Anträge (n)“ im Tab
„Liste“; Entschuldigungen und Zeitanträge (Arbeitszeiten bleiben im Dashboard); alle offenen
Anträge, geteilt in „Kommende“ und „Vergangene Termine“; keine Gruppengrenze für Manager (FI-15
bliebe eigene Frage); Selbstgenehmigung über dieselbe Regel wie die Liste (OI-87), vom Server als
`self_decision_blocked` geliefert; Zeitanträge zeigen die erfasste Ankunft. Keine neue Ressource:
`GET exceptions` trägt für Verwalter drei Zusatzfelder. Die gemeinsame Abfrage mit OI-39 ist damit
vorbereitet, aber nicht gebaut. Der ursprüngliche Text unten bleibt als Begründung stehen.

Ein eigener Bereich in der Check-in-App, in dem Admin und Manager **alle** offenen Anträge
sehen und entscheiden — unabhängig davon, ob gerade ein Termin läuft.

**Warum interessant:** Entscheiden geht in der PWA seit 1.12.0 bereits, aber nur im Tab
„Liste" und damit nur zu dem Termin, der gerade gewählt ist. Wählbar sind Termine nur im
Check-in-Toleranzfenster (`checkin_tolerance_hours`, ab Werk zwei Stunden um den Beginn). Wer
am Vortag wissen will, wer sich für die Probe entschuldigt hat, kommt in der PWA also gar nicht
an die Anträge — dafür bleibt heute nur das Dashboard. Genau das ist der Anlass für diese Idee:
Die Entscheidung ist gebaut, ihr fehlt nur der Zugang außerhalb des Zeitfensters.

**Abgrenzung:** [FI-17](#fi-17--offene-punkte-unter-mein-konto) zeigt jedem Benutzer
ausschließlich **eigene** offene Punkte, auch Verwaltern. FI-24 ist das Gegenstück für die
Verwaltersicht und bleibt davon getrennt — sonst vermischt eine Ansicht „was will das System von
mir" mit „was wartet auf meine Entscheidung".

**Bewusst nicht enthalten: Arbeitszeiten.** Deren Freigabe bleibt im Dashboard
(Entscheidung vom 2026-09-23). Die Prüfung einer Arbeitszeit braucht Nachweis, Notiz und
Änderungshistorie nebeneinander; das ist keine Aufgabe für ein Telefon zwischen Tür und Angel.
Die PWA kennt für `work_sessions` deshalb weiterhin kein `approve`/`reject`.

**Vorher zu klären:**

- **Welche Anträge?** Nur Entschuldigungen oder auch Zeitanträge (`exception_type =
  'time_correction'`)? Beide sind heute im Tab „Liste" entscheidbar, aber ein Zeitantrag ohne den
  zugehörigen Anwesenheitseintrag daneben ist schwerer zu beurteilen.
- **Welcher Zeitraum?** Alle offenen Anträge oder nur die zu Terminen der nächsten Tage? Ein
  Verein mit vielen Altlasten bekäme sonst eine lange Liste, die niemand abarbeitet. Naheliegend
  ist derselbe Horizont wie bei FI-17 (14 Tage), aber rückwärts gedacht: Ein Antrag zu einem
  Termin, der schon vorbei ist, gehört trotzdem entschieden.
- **Gruppengrenze?** Manager sehen heute bewusst alle Datensätze ohne Gruppengrenze (siehe
  `OPEN-ITEMS.md`). Für eine Freigabeliste ist das die Frage, ob ein Registerleiter künftig nur
  seine Gruppe sieht — das wäre [FI-15](#fi-15--rolle-gruppenleiter) und keine Nebenentscheidung.
- **Wo im Menü?** Eigener Tab neben „Liste" oder ein Einstieg im Tab „Erfassen"? Ein sechster Tab
  ist auf schmalen Telefonen teuer; ein Einstieg, der nur Verwaltern erscheint, ist unauffälliger.
- **Selbstgenehmigung.** Es gilt dieselbe Serverregel wie in der Liste (OI-87): Der eigene Antrag
  ist gesperrt, solange ein zweites aktives Verwalterkonto existiert. Die Oberfläche übernimmt
  das Flag, statt eine eigene Regel zu erfinden.
- **Eine Abfrage mit OI-39.** [OI-39](OPEN-ITEMS.md#oi-39--freigaben-liegen-an-zwei-orten)
  schlägt für das Dashboard einen zusammenfassenden Lesezugriff auf offene Freigaben vor; FI-24
  braucht ebenfalls eine sammelnde Abfrage (siehe „Berührt"). Dann eine für beide, nicht
  zwei — auch wenn FI-24 Arbeitszeiten bewusst weglässt.

**Berührt:** `public/checkin/` (neuer Bereich, `attendanceRequestsHtml()` und
`decideRequest()` sind wiederverwendbar) · eine sammelnde Abfrage für offene Anträge — heute
liefert `attendance_list` sie nur je Termin, `exceptions?status=pending` dagegen ohne
Terminbezug und für Manager ungefiltert.

---

### FI-18 · Kalender-Import (ICS)
**Nutzen:** niedrig · **Aufwand:** M

Eine `.ics`-Datei oder eine abonnierte URL einlesen und daraus Termine oder Sperrzeiten
erzeugen — in erster Linie Schulferien und Schließtage, die kein Mensch von Hand einträgt.

**Warum interessant:** Die Gegenrichtung zu [FI-8](#fi-8--kalender-abo-ics-feed) und die
einzige praktikable Quelle für Ferien, die sich nicht berechnen lassen (siehe
[FI-16](#fi-16--feiertage-und-ferien-im-terminkalender)).

**Warum eher nicht, jedenfalls nicht bald:** Lesen ist um ein Vielfaches aufwendiger als
Schreiben. ICS erlaubt Zeitzonen, Wiederholungsregeln, Ausnahmen, Anhänge und beliebig große
Dateien; ein Import muss entscheiden, was er davon ignoriert, was ein Termin wird und was
passiert, wenn dieselbe Datei ein zweites Mal kommt. Dazu ist es eine Datei aus fremder Hand —
Größenbegrenzung, Zeitbudget und strikte Feldprüfung gehören von Anfang an dazu, nicht später.

**Vorher zu klären:** Einmaliger Upload oder dauerhaftes Abo mit erneutem Abruf? Werden
importierte Termine zu gewöhnlichen `appointments` (dann brauchen sie eine Herkunft und dürfen
nicht in die Anwesenheitsstatistik zählen) oder zu einer eigenen Kategorie „Sperrzeit", die nur
FI-7 beim Erzeugen berücksichtigt? Die zweite Variante ist kleiner und beantwortet den
eigentlichen Bedarf.

---

### FI-9 · Dienst- und Schichtplanung für Veranstaltungen
**Nutzen:** mittel · **Aufwand:** L — **setzt FI-1 voraus (seit 1.7.0 erfüllt), wirkt erst mit
[FI-6](#fi-6--benachrichtigungskanal-e-mail-web-push)**

Für Feste: Schichten mit Aufgabe, Zeitfenster und Sollbesetzung („Ausschank Samstag 18–21 Uhr,
3 Personen"), in die sich Mitglieder eintragen. Die geleistete Schicht führt direkt in die
Arbeitszeiterfassung.

**Warum interessant:** Für Vereine mit Festbetrieb der Punkt, an dem heute Papierlisten und
Gruppenchats regieren. Zusammen mit der seit 1.2.0 vorhandenen Arbeitszeiterfassung und den
Tätigkeitsarten wäre der Kreis geschlossen: Planung, Erfassung und Nachweis in einem System.

**Berührt:** neues Datenmodell Schicht ↔ Termin ↔ Tätigkeitsart · Zuordnung Mitglied ↔ Schicht ·
`work_sessions` · Statistik · PWA.

**Vorher zu klären:** Das ist der größte Brocken der Liste und funktioniert erst, wenn die
Zusage (FI-1) steht — eine Schichtzuteilung ist deren Spezialfall. Vorher lohnt die Frage, ob
es die Bedarfslage überhaupt gibt: Ein Verein mit zwei Festen im Jahr plant die auf einem Zettel
und wird das weiter tun.

**Stand 2026-11-20 — erstes Bedarfssignal.** Eine externe Anfrage will EhrenSache als Planungs-
und Trackingtool für ehrenamtliche Arbeitseinsätze nutzen: Schicht- und Arbeitspläne zu einem
Termin (Fest, Veranstaltung, auch Regeltermin) und Arbeitseinteilungen, einmalig oder
wiederkehrend. Die Sperre durch FI-1 ist seit 1.7.0 weg; Terminserien (FI-7), Tätigkeitsarten,
`work_sessions` und die Freigaben in der Check-in-App (FI-24) stehen. Eine einzelne Anfrage ist
noch kein Bedarf, aber der erste konkrete Hinweis.

**Vorgeschlagener Zuschnitt:**

| Punkt | Vorschlag |
|---|---|
| Schicht an einem Termin | Kern des Vorhabens: Zeitfenster, Tätigkeitsart, Sollbesetzung |
| Datenmodell | eigene Tabelle `shifts` plus Zuordnung Mitglied ↔ Schicht, **keine Untertermine** — die würden in die Anwesenheitsstatistik zählen |
| Eintragen | selbst eintragen und durch Manager einteilen — beides dieselbe Zuordnung, nur der Auslöser unterscheidet sich |
| Nachweis | aus der geleisteten Schicht entsteht eine vorbefüllte `work_session`; hier liegt der eigentliche Mehrwert |
| Regeltermine | Schichten per Vorlage auf eine Terminserie übertragen |
| Rückmeldung | FI-1 bleibt auf Ebene des Termins; die Schichtzuordnung kommt hinzu, ersetzt sie nicht |
| Sichtbarkeit | wer sich wo eingetragen hat, folgt der vorhandenen Namenssichtbarkeit der Terminart — keine neue Regel |
| Wiederkehrende Einteilung (Rotation, „jede 4. Woche Kassendienst") | **zurückstellen** — Verteilungslogik, großer Aufwand, für die meisten Vereine wenig Nutzen |

**Bewusst außerhalb:** Schichttausch, Verfügbarkeitsangaben, automatische Verteilung. Damit
würde aus FI-9 ein eigenständiges Dienstplanprodukt — dieselbe Grenze wie bei
[FI-21](#fi-21--aufgaben-mit-zuweisung-und-fälligkeit).

**Abhängigkeit FI-6:** „Ausschank Samstag, noch 2 Plätze frei" muss die Mitglieder erreichen.
Als Holschuld verliert die Schichtliste gegen den Gruppenchat. FI-6 ist deshalb der sinnvollere
Schritt davor, sofern die Rückfragen nicht auf Pflichtstunden hinauslaufen.

**Rückfragen an Anfragende, bevor FI-9 vorgezogen wird:**
- Wie viele Einsätze im Jahr, mit wie vielen Schichten und Personen?
- Tragen sich Mitglieder selbst ein, oder teilt jemand ein?
- Gibt es Pflicht-Arbeitsstunden mit Nachweis oder Ersatzzahlung? Das wäre der stärkste
  Anwendungsfall, weil dann der Nachweis zählt und nicht der Plan.
- Wie erfahren Mitglieder heute von offenen Schichten?

---

### FI-10 · Jubiläen und Ehrungen automatisch ermitteln
**Nutzen:** mittel · **Aufwand:** S

Eine Ansicht, die aus `membership_dates` die anstehenden Jubiläen eines Jahres berechnet — 10,
25, 40 Jahre aktive Mitgliedschaft, Schwellen konfigurierbar.

**Warum interessant:** Eine Aufgabe, die jeden Verein jedes Jahr trifft und heute in einer
Excel-Tabelle des Schriftführers lebt. Die Daten liegen bereits vollständig vor, samt der
Unterbrechungen — genau die Rechnung, die von Hand fehleranfällig ist. Zudem verwertet es
`member_activity.php`, das ohnehin schon existiert.

**Berührt:** `statistics.php` oder eine eigene kleine Ressource · Verwaltungsbereich ·
Schwellen in `system_settings` · Export.

**Vorher zu klären:** Zählen Pausen mit oder unterbrechen sie? Vereinssatzungen regeln das
unterschiedlich, also gehört es in die Einstellungen und nicht in den Code. Zweitens: Ist das
Eintrittsdatum in den Bestandsdaten realistisch gepflegt genug, damit die Zahl stimmt?

---

### FI-11 · Mehrsprachigkeit der Oberfläche
**Nutzen:** niedrig · **Aufwand:** L

Oberflächentexte aus Sprachdateien statt fest im Markup — zunächst Deutsch und Englisch.

**Warum interessant:** Öffnet das Projekt über den deutschsprachigen Raum hinaus, was für ein
AGPL-Projekt auf GitHub den Unterschied zwischen einzelnen und vielen Anwendern machen kann.

**Warum vermutlich nicht jetzt:** Betrifft jede HTML-Datei, jedes JS-Modul und jede
Server-Meldung, ohne einem bestehenden Nutzer irgendetwas zu bringen. Die Konvention „Deutsch in
der Oberfläche, Englisch im Code" ist bewusst gesetzt. Realistisch nur sinnvoll, wenn jemand von
außen die Übersetzung tatsächlich beiträgt — vorher wäre es Arbeit auf Vorrat.

---

### FI-12 · Material- und Instrumentenausleihe
**Nutzen:** niedrig · **Aufwand:** L

Verwaltung vereinseigener Gegenstände — Instrumente, Uniformen, Noten — mit Ausgabe, Rückgabe
und Zustand.

**Warum interessant:** Reales Problem jedes Musikvereins, und die Mitgliederverwaltung liegt
schon da.

**Warum eher nicht:** Es ist ein zweites Produkt in derselben Anwendung. Mit Anwesenheit,
Pünktlichkeit und Arbeitszeit hat es keine Datenberührung außer dem Mitglied selbst. Hier
festzuhalten ist trotzdem richtig, damit die Idee bei der nächsten Nennung nicht neu diskutiert,
sondern auf diesen Eintrag verwiesen werden kann.

---

### FI-13 · Geburtstagsliste mit Gratulationsvermerk
**Nutzen:** mittel · **Aufwand:** M

Liste der anstehenden Geburtstage für Manager und Admin, mit Vermerk je Jahr, ob und wie
reagiert wurde: gratuliert, Karte geschickt, Geschenk übergeben, Ständchen gespielt — plus
Notizfeld. Für Mitglieder der Rolle `user` nicht sichtbar.

**Warum interessant:** Gehört zu den Aufgaben, an denen Vorstände tatsächlich scheitern, und
scheitert immer auf dieselbe Art: Nicht das Datum ist das Problem, sondern die Frage „hat sich
schon jemand gekümmert?" Genau die beantwortet ein geteilter Erledigungsvermerk und eine
private Liste im Kalender des Schriftführers nicht. Vom Muster her identisch zu
[FI-10](#fi-10--jubiläen-und-ehrungen-automatisch-ermitteln): kalendarischer Stichtag plus
Erledigungsvermerk — wenn beides kommt, sollte es **ein** Modell sein und nicht zwei.

**Berührt:** `members` um `birth_date` erweitern (Migration) · neue Tabelle für den Vermerk
(member_id, year, art, notiz, erledigt_von, erledigt_am; unique je Mitglied und Jahr) ·
`members.php`, `members.js` · Import/Export · Rollenprüfung · `DATENSCHUTZ.md`.

**Vorher zu klären:**

- **Das Geburtsdatum gibt es heute nicht.** `members` führt nur Name, Vorname, Nummer und
  Aktiv-Kennzeichen; im gesamten Code kommt kein Geburtsdatum vor. Es muss also erst erhoben
  werden — der Aufwand liegt weniger in der Migration als beim Verein, der sechzig Datensätze
  nachpflegt. Ohne diese Bereitschaft ist die Liste leer und die Funktion wertlos.
- **Datenschutz.** Das Geburtsdatum ist eine neue Datenkategorie mit eigenem Zweck und eigener
  Löschfrist und gehört vor dem Bau in `DATENSCHUTZ.md`. Es ist zudem das Feld, das eine
  Mitgliederliste am ehesten zur Identitätsdatenbank macht. Sichtbarkeit deshalb eng halten:
  Manager und Admin, nicht in der allgemeinen Mitgliederansicht, und ein Mitglied sollte der
  Veröffentlichung im Verein widersprechen können.
- **Feste Kategorien oder Freitext?** Auswerten lässt sich nur, was kategorisiert ist; was
  Vereine tatsächlich tun, ist aber individuell. Wahrscheinlich beides: kleine feste Liste plus
  Notiz.
- **Wer bekommt überhaupt etwas?** Viele Vereine gratulieren nur zu runden Geburtstagen oder ab
  einem Alter. Schwellen konfigurierbar halten — dieselbe Entscheidung wie bei FI-10, und ein
  weiteres Argument für ein gemeinsames Modell.
- **Wen zeigt die Liste?** Ausgetretene und inaktive Mitglieder müssen über `membership_dates`
  gefiltert werden, sonst steht in der Januar-Liste jemand, der seit drei Jahren weg ist.
- **Erinnerung.** Ohne Hinweis ein paar Tage vorher schaut niemand in die Liste — siehe
  [FI-6](#fi-6--benachrichtigungskanal-e-mail-web-push). Ohne FI-6 nützt sie vor allem dem, der
  ohnehin regelmäßig hineinsieht.

---

## D · Rollen und Berechtigungen

### FI-15 · Rolle „Gruppenleiter"
**Nutzen:** hoch · **Aufwand:** L

Eine vierte Rolle zwischen `manager` und `user`: im Wesentlichen die Rechte eines Managers,
aber nur für die Gruppen, die diese Person leitet. Anwesenheiten und Entschuldigungen der
eigenen Gruppe sehen und pflegen, Statistik der eigenen Gruppe auswerten — und
Arbeitszeit-Anträge freigeben, sofern die Arbeitszeiterfassung für diese Gruppe greift.

**Warum interessant:** Es ist die Rolle, die Vereine tatsächlich haben — Registerführer,
Abteilungs- oder Jugendleiter. Heute bleibt nur die Wahl zwischen zu wenig (`user`: sieht nur
sich selbst) und zu viel (`manager`: sieht und ändert alles vereinsweit). In größeren Vereinen
ist das der Grund, warum die Pflege an zwei Personen hängen bleibt, statt sich zu verteilen.

**Der Preis, ehrlich benannt — es fehlt nicht ein Enum-Wert, sondern die halbe Zugriffslogik:**

Eine Gruppengrenze existiert im Backend **nirgends** außer für einfache Nutzer. In
`hasStatisticsGroupAccess()` ([statistics.php:227](../private/handlers/statistics.php)) steht
der ganze Mechanismus: Admin und Manager bekommen `true`, alle anderen werden gegen ihre
Gruppenzugehörigkeit geprüft. Das ist die einzige Stelle dieser Art. Zum Vergleich: `records`,
`exceptions`, `work_sessions`, `members`, `appointments` und `export` liefern Managern
schlicht alles, ohne Gruppenbedingung in der Abfrage.

Konkret sind das **41 Prüfungen auf `isAdminOrManager()` oder `requireAdminOrManager()` in
zwölf Handlern**. Jede davon muss beantwortet werden, und zwar zweimal:

1. *Darf diese Rolle die Aktion überhaupt?* — die einfachere Hälfte, eine Fallunterscheidung.
2. *Welche Zeilen sieht sie dabei?* — dafür braucht jede Listenabfrage eine Join-Bedingung
   über `member_group_assignments`, die es heute in keiner dieser Abfragen gibt.

Immerhin ist der Ausgangszustand sicher: `isAdminOrManager()` liefert für eine unbekannte
Rolle `false`, ein Gruppenleiter fiele also zunächst in den Nutzerpfad. Nichts öffnet sich
versehentlich — aber jede Fähigkeit muss einzeln freigeschaltet werden.

**Berührt:** `users.role` als ENUM erweitern (Migration) · `auth.php` (neue Helfer, `isAdmin`
und `isAdminOrManager` bleiben unangetastet) · alle zwölf genannten Handler · `api.js`,
`ui.js` und die Sichtbarkeit der Bereiche im Dashboard · `API.md` · Rollentabelle in
`CLAUDE.md` und `README.md`.

**Vorher zu klären:**

- **Leitung ist nicht Mitgliedschaft.** Ein Dirigent leitet mehrere Register, ohne in allen
  Mitglied zu sein; ein Jugendleiter ist selten selbst in der Jugendgruppe.
  `member_group_assignments` taugt deshalb nicht als Grundlage — es braucht eine eigene
  Zuordnung „leitet Gruppe", mehrfach je Person.
- **Überlappung.** Ein Mitglied gehört zu Blasorchester **und** Jugend. Sieht der Jugendleiter
  dessen Anwesenheit bei der Orchesterprobe? Datensätze in `records` und `work_sessions` hängen
  an Mitglied und Termin, nicht an einer Gruppe — die Zuordnung ist also mehrdeutig, und die
  Antwort muss gesetzt werden, bevor die erste Abfrage geschrieben wird. Die naheliegende
  Regel: Der Gruppenleiter sieht den Datensatz, wenn der **Termin** seiner Gruppe zugeordnet
  ist, nicht schon dann, wenn das Mitglied es ist.
- **„Arbeitszeiterfassung für die Gruppe aktiv" gibt es heute nicht.** `worktime_enabled` ist
  ein globaler Schalter in `system_settings`. Gruppenbezug existiert nur bei den Tätigkeitsarten
  über `activity_type_groups` (seit 1.2.0). Also entweder so lesen — „die Gruppe hat mindestens
  eine Tätigkeitsart" — oder einen echten Schalter je Gruppe einführen. Ersteres ist geschenkt
  und vermutlich schon die gemeinte Semantik, Letzteres ausdrücklicher.
- **Freigabe der eigenen Stunden.** [OI-3](OPEN-ITEMS.md#oi-3--vier-augen-prinzip-bei-manager-nachträgen) ist bereits offen: Ein Manager
  bestätigt seinen eigenen Nachtrag ohne Kontrolle. Mit einer dritten freigebenden Rolle
  vervielfacht sich die Frage — und beim Gruppenleiter wiegt sie schwerer, weil er in seiner
  kleinen Gruppe oft die einzige freigebende Instanz ist. Diese Entscheidung gehört zu OI-3 und
  sollte dort mitgetroffen werden, nicht hier zum zweiten Mal.
- **Rückwirkung auf eine bewusste Entscheidung.** „Manager sehen alle Datensätze ohne
  Gruppengrenze" steht in `CLAUDE.md` und in `OPEN-ITEMS.md` unter *Bewusst entschieden*.
  FI-15 stellt das nicht infrage — schafft aber erstmals den technischen Weg, eine Grenze zu
  ziehen. Damit wird die alte Entscheidung erneut zur Wahl, und das sollte man wissen, bevor
  man anfängt.
- **Passt zu [FI-14](#fi-14--untergruppen-register-und-besetzungsübersicht).** Registerführer
  ist der wahrscheinlichste Gruppenleiter überhaupt. Wenn beides kommt, sollte die
  Leitungszuordnung auf demselben Gruppenbegriff aufsetzen — sonst leitet jemand ein Register,
  das im Berechtigungsmodell keine Gruppe ist.

---

## E · Module, die eigene Produkte wären

Vier Ideen aus dem Vergleich mit `konzertmeister.app`, festgehalten, damit sie bei der nächsten
Nennung nicht neu diskutiert werden. Allen gemeinsam: Sie berühren Anwesenheit, Pünktlichkeit
und Arbeitszeit nicht, hätten also nichts vom vorhandenen Datenmodell — und wenn eine davon
kommt, dann als abschaltbares Modul (siehe OI-62 in `OPEN-ITEMS.md`, ohne das jede weitere
Funktion die Oberfläche für Vereine zumüllt, die sie nicht brauchen).

### FI-19 · Terminvorlagen
**Nutzen:** niedrig · **Aufwand:** S

Ein benannter Satz Vorbelegungen (Terminart, Uhrzeit, Gruppen, Ort), aus dem sich ein neuer
Termin mit einem Klick füllt. Die kleinste Idee der Liste — im Kern eine Tabelle und ein
Auswahlfeld im Anlegen-Dialog.

Das Feld „Ort" gibt es am Termin seit 1.10.0 ([FI-23](#fi-23--ort-und-ende-am-termin)), dazu
das Ende. Beide gehören in eine Vorlage.

**Warum eher nicht zuerst:** [FI-7](#fi-7--terminserien-für-wiederkehrende-proben) nimmt ihr den
Anlass. Was sich regelmäßig wiederholt, ist dann eine Serie; was einmalig ist, lohnt keine
Vorlage. Sinnvoll bleibt sie höchstens für unregelmäßig wiederkehrende Terminarten — Auftritte,
Ständchen — und erst, nachdem FI-7 gezeigt hat, was übrig bleibt.

---

### FI-20 · Einfache Umfragen
**Nutzen:** niedrig · **Aufwand:** M — **wirkt erst mit [FI-6](#fi-6--benachrichtigungskanal-e-mail-web-push)**

Eine Frage an alle oder an eine Gruppe, mit ein paar Antwortmöglichkeiten und einer Auswertung
— etwa zur Terminfindung oder zur Auswahl des Ausflugsziels.

**Warum eher nicht:** Es ist [FI-1](#fi-1--terminzusage-im-vorfeld) noch einmal, nur ohne
Termin — dieselbe Mechanik aus Frage, Antwort je Mitglied, Frist und Auswertung. Wer das baut,
hat entweder zwei Umsetzungen desselben Musters oder muss die vorhandene verallgemeinern, und
das ist der eigentliche Aufwand. Ohne Versandweg beantwortet außerdem niemand eine Umfrage, von
der er nichts erfährt.

**Siehe auch [FI-26](#fi-26--terminabstimmung-mit-übernahme-in-den-termin):** der Fall
„Terminfindung“ enger gefasst, mit Übernahme der Stimmen als Zusagen — das löst den Einwand
oben, weil die Abstimmung dort in FI-1 mündet statt daneben zu stehen.

---

### FI-21 · Aufgaben mit Zuweisung und Fälligkeit
**Nutzen:** niedrig · **Aufwand:** L — **wirkt erst mit [FI-6](#fi-6--benachrichtigungskanal-e-mail-web-push)**

Aufgabenliste mit Zuständigem, Fälligkeitsdatum, Wiederholung und Erledigungsvermerk.

**Warum eher nicht:** Ein eigenständiges Produkt, für das es gute kostenlose Alternativen gibt,
und das mit der Anwesenheitserfassung nur das Mitglied gemeinsam hat. Es überschneidet sich
zudem mit [FI-9](#fi-9--dienst--und-schichtplanung-für-veranstaltungen) (Schicht = zugewiesene
Aufgabe mit Zeitfenster) und mit dem Erledigungsvermerk aus
[FI-10](#fi-10--jubiläen-und-ehrungen-automatisch-ermitteln) und
[FI-13](#fi-13--geburtstagsliste-mit-gratulationsvermerk). Wenn überhaupt, dann ein Modell für
alle drei — sonst entstehen drei.

---

### FI-22 · Musikstücke und Programme
**Nutzen:** niedrig · **Aufwand:** L

Notenarchiv und Programmzusammenstellung je Auftritt.

**Warum eher nicht:** Als einzige Idee der Liste spartenspezifisch — für einen Sportverein
wertlos, während EhrenSache ausdrücklich für ehrenamtliche Organisationen allgemein gebaut ist.
Berührungspunkt zur Anwesenheit gäbe es nur über [FI-14](#fi-14--untergruppen-register-und-besetzungsübersicht)
(„ist das Stück mit den Zusagen besetzbar?"), und das ist eine Auswertung, kein Archiv.
Verwandt mit [FI-12](#fi-12--material--und-instrumentenausleihe) und aus demselben Grund
zurückgestellt.

---

## F · Betrieb und Auslieferung

### FI-25 · Docker als zweiter Auslieferungsweg
**Nutzen:** niedrig (Vereine) / mittel (Entwicklung) · **Aufwand:** S (Variante A) / M (Variante B)

EhrenSache zusätzlich zum ZIP-Paket als Container anbieten: ein Image auf Basis von
`php:8.x-apache` mit `pdo_mysql` und `mod_headers`, dazu MariaDB in einer
`docker-compose.yml`. Das Dokumentenverzeichnis zeigt auf `public/`, `private/` liegt damit
von selbst außerhalb.

**Warum interessant:** Ausprobieren in fünf Minuten ohne eigene LAMP-Umgebung — für den
technikaffinen Vereinsadmin mit NAS (Synology, Unraid) oder VPS. Intern wäre es eine
reproduzierbare Entwicklungs- und Testumgebung: Die Testdatenbank unter XAMPP ist am 16.09.
und 01.10.2026 korrupt geworden, eine Container-Datenbank ist in Sekunden neu aufgesetzt, auch
je Worktree.

**Was schon passt** (Stand 1.19.0 geprüft):
- Kein Build-Step, kein Composer — das Image ist im Kern „Code hineinkopieren".
- Der Mailversand läuft ausschließlich über SMTP (`private/helpers/mailer.php`), ein MTA im
  Container ist nicht nötig.
- `api.php` wertet `X-Forwarded-Proto` für das `Secure`-Cookie bereits aus; ein vorgeschalteter
  Reverse Proxy für HTTPS (Traefik, Caddy, NAS-Proxy) funktioniert damit grundsätzlich.

**Was zu bauen wäre:**
1. **Updater abschalten.** Der Update-Wizard holt ein Paket und tauscht Programmdateien
   (`update_package.php`, `update_swap.php`). Im Container kommt neuer Code mit einem neuen
   Image, ein Tausch im laufenden Container ginge beim nächsten Neustart verloren. Nötig ist ein
   Konfigurationsschalter, der Schritt 0 sperrt, während die Migrationskette weiter über den
   Wizard oder beim Start läuft. Das ist der einzige Punkt mit echter Designarbeit — es entstehen
   zwei Update-Wege, die beide getestet werden müssen.
2. **Zustand auf Volumes.** `private/config/config.php`, `install.lock`, `private/uploads/` und
   `public/uploads/` liegen im Code-Baum und müssen persistent eingehängt werden. Sauberer
   (Variante B): `config_reader.php` liest die Werte zusätzlich aus Umgebungsvariablen, dann
   schreibt der Installer im Container nichts in den Code-Baum.
3. **Zeitzone** im Container explizit setzen — sonst verschieben sich Check-in-Zeiten und der
   Terminbezug.
4. **Apache-Konfiguration:** `AllowOverride All`, `mod_headers`, sonst greifen CSP und Sperren
   aus den `.htaccess`-Dateien nicht.

**Zwei Varianten:**

| | A · Compose-Datei mit Doku | B · Offizielles Image |
|---|---|---|
| Umfang | Dockerfile, Compose, Volumes, Updater-Schalter, README-Abschnitt; das Image baut der Nutzer | A plus Umgebungsvariablen, Migration beim Start, Health-Check, Bauen per GitHub Actions nach GHCR, amd64 + arm64, Tests im Container |
| Aufwand | ca. 1–2 Tage | ca. 1 Woche, danach laufend |
| Zusage | Community-Variante, ohne Support | Release-Pfad mit Pflege |

**Warum B vermutlich nicht jetzt:** Zielgruppe ist der Webspace eines Vereins
(`project_history.md`, „Shared Hosting ist die Messlatte"). Die Nachfrage nach Docker ist
unbelegt. Ein offizielles Image ist ein Versprechen mit Dauerlast: Neubau bei Lücken im
Basis-Image auch ohne eigenes Release, Mitprüfen bei jedem Release — bei der derzeitigen
Taktung samt Sicherheitshinweisen spürbar. Dazu Support-Fragen zu Umgebungen, die niemand im
Projekt kennt.

**Vorher zu klären:**
- Gibt es überhaupt Anfragen? Ohne die bleibt es bei A, und A vorrangig als Entwicklungshilfe.
- Leitplanke bleibt: Docker ist *zusätzlich*. Nichts im Code darf davon abhängen — keine
  Hintergrunddienste, keine Worker, kein Composer, nur weil der Container es könnte.
- Fällt die Entscheidung gegen Docker, gehört sie mit Begründung in die Liste der verworfenen
  Wege in `project_history.md`, nicht nur hierher.

### FI-27 · Begleit-Plugin für WordPress
**Nutzen:** mittel · **Aufwand:** S (nur Links und Feed) / M (mit öffentlichem Endpunkt)

Ein kleines WordPress-Plugin, das die Vereinsseite mit einer **bestehenden, eigenständigen**
EhrenSache-Installation verbindet. EhrenSache selbst bleibt, wo es ist; das Plugin liest nur und
verlinkt.

**Umfang:**
- Shortcode bzw. Block „Nächste Termine“ — Titel, Datum, Uhrzeit, Ort der kommenden Termine.
- Knopf bzw. Link zum Dashboard und zur Check-in-App.
- Einstellungsseite im WordPress-Backend: Adresse der Installation, Anzahl der Termine,
  Zwischenspeicher (Transient, etwa 15 Minuten), damit nicht jeder Seitenaufruf die API trifft.

**Warum interessant:** Sehr viele Vereine haben bereits eine WordPress-Seite. Termine stehen
damit dort, wo Außenstehende und Mitglieder ohnehin nachsehen, ohne doppelte Pflege. Das Plugin
wäre zugleich ein Vertriebsweg — im Plugin-Verzeichnis findet man EhrenSache, ohne es zu suchen.

**Bewusst nicht: EhrenSache als WordPress-Plugin portieren.** Am 2026-11-18 geprüft und
verworfen. Router, Authentifizierung, Datenbankzugriff, Migrationskette und Updater müssten auf
die WordPress-Mechanismen umgebaut werden; die CSP (`script-src 'self'`, OI-17) ließe sich in der
WordPress-Oberfläche nicht halten; Mitglieder-, Anwesenheits- und Arbeitszeitdaten lägen in einer
Datenbank, auf die jedes andere Plugin vollen Zugriff hat. Dazu käme eine zweite Codebasis neben
der eigenständigen Installation — dasselbe Muster wie die verworfene zweite PWA. Ebenfalls
zurückgestellt: Anmeldung über WordPress (SSO), siehe OAuth/SSO in `project_history.md`.

**Was schon passt:**
- Der Kalender-Feed ([FI-8](#fi-8--kalender-abo-ics-feed), 1.23.0) liefert Termine als ICS.
- Die API ist JSON über einen Einstiegspunkt; ein Plugin braucht keine Bibliothek, nur
  `wp_remote_get()`.

**Was zu bauen wäre:**
1. **Datenquelle für öffentliche Termine.** Der FI-8-Feed ist **persönlich**: eigenes Token, Termine
   der eigenen Gruppen, eigene Rückmeldung im Titel. Ein solches Token in ein WordPress-Plugin zu
   legen, würde die Sicht eines Mitglieds veröffentlichen. Nötig ist deshalb eine eigene, schmale
   Lesequelle — etwa ein Feed nur für Terminarten bzw. Termine, die ausdrücklich als öffentlich
   markiert sind. Das ist die eigentliche Designarbeit und macht aus S ein M (Schemafeld,
   Einstellung, neue Ressource samt Eintrag in `demo_mode.php`, `API.md`, vermutlich ein Schalter
   in `FEATURES`, standardmäßig aus).
2. **Das Plugin selbst:** eine PHP-Datei plus Block-Registrierung, getrennt vom Hauptpaket
   (eigenes Repository oder eigener Ordner mit `export-ignore`), mit eigenem Release-Takt.
3. **Ausgabe maskieren** auf WordPress-Seite (`esc_html()`), auch wenn die Daten aus der eigenen
   API kommen.

**Vorher zu klären:**
- **Welche Termine sind öffentlich?** Opt-in je Terminart oder je Termin, nie „alle“. Interne
  Termine (Vorstandssitzung, Probe einer Jugendgruppe mit Ort) dürfen nicht auf der Webseite
  landen, nur weil das Plugin installiert ist. Datenschutzfolgen in `DATENSCHUTZ.md` nachziehen.
- **Keine Einbettung per iframe.** `X-Frame-Options: DENY` und `frame-ancestors 'none'` bleiben;
  das Plugin verlinkt, es bettet das Dashboard nicht ein.
- **Lizenz im Plugin-Verzeichnis:** Seit 2026-12-01 steht EhrenSache nur noch unter der
  AGPL-3.0, die Frage nach der Zweitlizenz entfällt. Ob das Verzeichnis ein Plugin unter
  AGPL-3.0 annimmt, ist ungeprüft. Ein schlanker Begleiter könnte auch einzeln unter GPL stehen,
  da er keinen EhrenSache-Code enthält.
- **Gibt es Nachfrage?** Ohne Anfragen von Vereinen genügt vorerst die Abo-URL aus FI-8, die
  sich mit vorhandenen ICS-Plugins für WordPress anzeigen lässt — mit dem Vorbehalt aus Punkt 1.

---

## Wenn etwas davon kommt: sinnvolle Reihenfolge

Keine Zusage, nur die Abhängigkeiten in ihrer natürlichen Ordnung.

> **Geändert am 2026-09-16.** Bis dahin stand hier FI-6 an erster und FI-7 an vierter Stelle,
> mit der Begründung, ohne Versandweg werde eine Zusageabfrage nicht beantwortet. Das Argument
> stimmt, trägt die Reihenfolge aber nicht mehr: FI-1 ist seit 1.7.0 gebaut — **ohne** FI-6 —,
> und FI-6 hängt weiterhin an einer Frage, die das Projekt gar nicht entscheiden kann, nämlich
> ob die Installation eines Vereins einen Aufgabenplaner hat. FI-7 hängt an nichts, und die
> Lücke, die FI-6 füllen sollte, deckt FI-17 zum Bruchteil des Aufwands. Die alte Reihenfolge
> steht in der Versionshistorie, falls die Begründung noch einmal gebraucht wird.

1. ~~**FI-7 Terminserien**~~ (zusammen mit dem Feiertagsteil von **FI-16**, umgesetzt in 1.11.0) —
   die lästigste wiederkehrende Arbeit im System und der häufigste Grund, es gar nicht erst zu
   benutzen. Es hing von nichts ab, und es beschafft FI-1 überhaupt erst die Termine, zu denen
   jemand etwas zurückmeldet.
2. ~~**FI-17 Offene Punkte unter „Mein Konto"**~~ (umgesetzt in 1.13.0) — kleinster
   sinnvoller Schritt gegen die Holschuld. Kein Cron, kein Zustellrisiko, keine Einwilligung;
   bündelt, was FI-6 später verschickt, und speist sich aus derselben Abfrage.
3. ~~**FI-14 Register** in der kleinen Variante, dann die Besetzungsansicht~~ (Gruppenart
   umgesetzt in 1.8.0, Register mit Gruppen und Besetzung je Register zusammen mit
   [OI-70](OPEN-ITEMS.md#oi-70--statistik-nach-untergruppe-rechnet-nicht) am 2026-10-02 gebaut,
   noch unveröffentlicht) — ~~die Besetzungsansicht ist der Grund, warum die Zusagen aus 1.7.0
   mehr sind als eine Anwesenheitsprognose; beide brauchen dieselbe Rechengrundlage für ein
   Register ohne eigene Terminart~~.
4. **FI-28 Teilen in Messenger**, dann **FI-6 Benachrichtigungen** in der Stufung aus FI-6
   (2026-12-03): Teilen zuerst, weil es ohne Infrastruktur sofort wirkt und die Anstöße an die
   ganze Gruppe übernimmt. Danach FI-6 Stufe 1 (Ereignis und Knopf, ohne Cron), erst dann
   Stufe 2 mit Aufgabenplaner und Anleitung für den Webmaster. Danach wird alles Vorherige
   wirksamer, FI-1 am deutlichsten. Die Einmal-Links aus der Mail gehören in dieselbe Runde wie
   Stufe 1, weil sie dieselbe Sicherheitsprüfung brauchen.
5. ~~**FI-23 Ort und Ende**~~ (umgesetzt in 1.10.0), dann ~~**FI-8 ICS-Abo**~~ (umgesetzt in 1.23.0) — in dieser Reihenfolge. FI-8 ist weiterhin
   die günstigste Idee der Liste, aber ein Feed ohne Ort und ohne Dauer ist eine Liste von
   Titeln; die zwei Felder davor gebaut, macht aus derselben Arbeit einen brauchbaren Kalender.
   FI-23 nützt außerdem für sich allein und hebt nebenbei FI-19. Nach FI-7 wird FI-8 noch
   günstiger, weil die Wiederholungsregel dann schon in der richtigen Schreibweise vorliegt.
   **FI-18 ICS-Import** ist davon unabhängig und deutlich teurer — nicht zusammen einplanen,
   nur weil beide „ICS" heißen.
6. **FI-4 Auth-Geräte (Rest: NFC/Biometrie)**, dann **FI-3 GPS** — die Check-in-Wege gemeinsam
   entscheiden, damit Beweiswert und Kennzeichnung der Quellen einmal einheitlich festgelegt
   werden statt dreimal verschieden.
7. **FI-10 Jubiläen** und **FI-13 Geburtstage** zusammen entwerfen, auch wenn nur eines davon
   gebaut wird — beides ist ein Stichtag mit Erledigungsvermerk. Zwei getrennte Modelle dafür
   wären ein selbstgemachtes Problem. **FI-21 Aufgaben** gehört, falls es je kommt, in dasselbe
   Modell.
8. **FI-15 Gruppenleiter** eigenständig planen, nicht nebenbei. Die Rolle ist der einzige
   Punkt der Liste, der jeden Handler anfasst — sie verträgt sich schlecht damit, parallel zu
   etwas anderem zu laufen. Sinnvoll erst nach [FI-14](#fi-14--untergruppen-register-und-besetzungsübersicht),
   damit feststeht, worauf sich „seine Gruppe" bezieht.
9. Alles Übrige — Abschnitt E, FI-9, FI-11, FI-12 — nur, wenn ein Verein danach fragt.

**FI-25 Docker** steht außerhalb dieser Reihenfolge: Es berührt keine Funktion und hängt an
keiner. Variante A kann jederzeit als Entwicklungshilfe dazwischen, Variante B erst auf Nachfrage.

**Berührungspunkte mit `OPEN-ITEMS.md`** — welche offenen Einträge beim Bau einer Idee ohnehin
auf dem Tisch liegen (etwa OI-6 bei FI-4, OI-97 bei FI-8, OI-20 bei FI-18), steht seit
2026-10-01 als Tabelle im Kopf von `OPEN-ITEMS.md` unter „Nächste Umsetzung". Hier bewusst
nicht doppelt geführt.

---

## Nicht auf dieser Liste

Bereits verworfen und hier nicht erneut aufzunehmen — Begründungen in `OPEN-ITEMS.md`,
Abschnitt „Bewusst entschieden — nicht erneut aufmachen": PDF-Export, Offline-Betrieb der PWA,
Segmentmodell für Pausen, Gruppengrenze für Manager sowie **Pinnwand, Chat und Dateiablage**
(seit 2026-09-16 dort eingetragen).

Ebenfalls schon gebaut und deshalb keine Idee mehr, auch wenn es gelegentlich noch als eine
genannt wird: Kommentar zur Rückmeldung (`appointment_responses.comment`, 1.7.0),
Rückmeldefrist je Terminart (`responseDeadlineHours()`, 1.7.0) und der Druckbericht der
Statistik (`openStatisticsReport()`, seit 1.2.2 — ein PDF entsteht daraus im Druckdialog des
Browsers).

Ebenfalls nicht hierher gehören Fehler und Restarbeiten am Bestehenden — die stehen in
`OPEN-ITEMS.md`.
