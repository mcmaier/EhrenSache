# Offene Punkte — EhrenSache

Sammelstelle für Funde, offene Entscheidungen und Restarbeiten. Ergänzt die Spezifikationen
unter `docs/superpowers/specs/`, ersetzt sie nicht: Was hier steht, ist noch nicht entschieden
oder noch nicht gebaut.

**Zuletzt geprüft:** 2026-09-28 gegen `v1.17.1` (`8d77479`), Eintrag für Eintrag gegen Code und git ·
**Status nachgezogen:** 2026-10-01 gegen `v1.19.0` (`d672b8d`) — nur Veröffentlichungsvermerke und
Kopfzeilen gegen git, **nicht** Eintrag für Eintrag gegen den Code ·
**Version:** 1.26.0

> **Diese Angabe ist Teil der Pflege, nicht Zierde.** Am 2026-09-17 stand hier noch 1.7.0,
> während der Code auf 1.9.0 war — fünf Punkte waren längst behoben, ohne dass ihr Eintrag es
> sagte. Wer aus dieser Datei heraus priorisiert, plant dann Arbeit ein, die schon getan ist.
> **Deshalb: jeden Punkt vor der Umsetzung gegen den Code prüfen, nicht gegen diese Datei**,
> und `git log --since=<letztes Prüfdatum>` lesen — dort stehen die Korrekturen paralleler
> Sitzungen unter ihren eigenen `fix(...)`-Titeln.

> **Diese Datei ist öffentlich.** Sie liegt seit 2026-09-02 im Repository (siehe
> [OI-14](#oi-14--dokumentation-liegt-unversioniert)). Was hier steht, kann jeder lesen — die Grenze für sicherheitsrelevante
> Einträge regelt der Abschnitt [Sicherheit](#sicherheit) und `SECURITY.md`.

**Priorität:** *hoch* = blockiert einen Merge nach `main` oder den produktiven Einsatz ·
*mittel* = sollte vor der Freigabe an Vereine gelöst sein · *niedrig* = Verbesserung

**Nächste Umsetzung (Stand 2026-10-02):** noch nicht festgelegt.
[OI-70](#oi-70--statistik-nach-untergruppe-rechnet-nicht) (Statistik nach Untergruppe) ist am
2026-10-02 zusammen mit der Besetzung je Register aus
[FI-14](FEATURE-IDEAS.md#fi-14--untergruppen-register-und-besetzungsübersicht) gebaut, veröffentlicht
mit 1.20.0 (Specs `2026-10-01-register-statistik-besetzung-design.md` und
`2026-10-02-register-gruppe-besetzung-design.md`; Register gehören seither zu Gruppen). Dabei
fiel [OI-114](#oi-114--statistik-zählte-termine-vor-eintritt-und-nach-austritt) an und wurde
behoben, [OI-115](#oi-115--gruppenzugehörigkeit-ohne-zeitachse) blieb zunächst als bekannte Grenze
offen und ist am 2026-10-05 behoben (unveröffentlicht, Zweig `feat/gruppen-zeitraum`;
Migrationsschritt: [OI-122](#oi-122--migrationsschritt-für-member_group_history-fehlt)).
Mit demselben Release erledigt:
[OI-116](#oi-116--migrationsschritt-für-subgroup_parents-fehlt) (Migrationsschritt) und
[OI-118](#oi-118--demo-generator-kennt-subgroup_parents-nicht) (Demo).

**Berührungspunkte mit Feature-Ideen** (Vorschlag vom 2026-10-01, nicht entschieden) — Einträge
dieser Datei, die beim Bau einer Idee ohnehin auf dem Tisch liegen:

| Idee | Eintrag | Warum zusammen |
|---|---|---|
| FI-24 Freigaben in der App | [OI-39](#oi-39--freigaben-liegen-an-zwei-orten) | beide brauchen eine sammelnde Abfrage offener Freigaben — eine für beide, nicht zwei (FI-24 lässt Arbeitszeiten bewusst weg) |
| FI-4 / FI-3 Check-in-Wege | [OI-6](#oi-6--totp-secret-im-klartext), [OI-46](#oi-46--einmal-kopplungscode-statt-token-im-qr-bild), [OI-7](#oi-7--gültigkeitsfenster-der-totp-codes), [OI-45](#oi-45--kamera-scanner-in-der-station) | Gerätekopplung, Beweiswert und Quellen einmal festlegen |
| FI-8 ICS-Abo | [OI-97](#oi-97--terminarten-kennen-keine-gruppengrenze) | der Feed braucht die Gruppengrenze, die bei Terminarten fehlt — geklärt 2026-10-07: nicht nötig, siehe OI-97 |
| FI-18 ICS-Import | [OI-20](#oi-20--auto-termine-zählen-weiter-in-die-statistik) | Termine mit Herkunft, die nicht in die Statistik zählen — dieselbe Regel; OI-20 müsste dafür neu aufgemacht werden |
| FI-2 Rest (je Person) | [OI-61](#oi-61--terminrückmeldung-einstellungen-der-terminart-wirken-rückwirkend-auf-die-zuverlässigkeit) | dieselbe Kennzahl, dieselbe Frage nach rückwirkenden Einstellungen |

Offen mit Priorität *mittel*: OI-67, OI-63 (nur noch die Spur), OI-6, OI-22, OI-23 (am
2026-09-25 einzeln gegen den Code geprüft);
[OI-113](#oi-113--der-senken-wächter-folgt-join-nicht--fehlende-maskierung-bleibt-unbemerkt)
ist am 2026-10-08 erledigt (unveröffentlicht). OI-67 ist im Dashboard seit 1.19.0 entschärft (Cache-TTL zwei
Minuten), in der Check-in-App unverändert. **OI-3 und OI-20 tragen ebenfalls *mittel*, stehen aber
bewusst so** — sie halten eine in Kauf genommene Folge fest, keine Restarbeit, und gehören deshalb
nicht in eine Umsetzungsreihe. OI-62 steht auf *niedrig–mittel*, OI-104 auf *niedrig*, OI-98 seit der Messung vom 2026-10-08
ebenfalls.

Seit der Durchsicht vom 17.09. veröffentlicht: OI-82 bis OI-84 (1.11.2), OI-85 (1.12.1),
OI-86 und OI-87 (1.13.0), OI-25, OI-27, OI-66 und OI-95 (1.14.x),
[OI-89](#oi-89--anwesenheit-eines-mitglieds-zählt-kommende-termine-als-fehlend) (1.15.0),
[OI-94](#oi-94--terminfarbe-als-randakzent-statt-badge-terminliste-anwesenheit-kalender-popup)
(1.16.0), [OI-107](#oi-107--zusicherungen-die-ein-kommentar-erfüllt), OI-101 bis OI-103 und
OI-109 (1.17.0), [OI-96](#oi-96--kalendertage-mit-terminen-sind-per-tastatur-nicht-erreichbar)
(1.17.1), [OI-17](#oi-17--keine-content-security-policy) Etappe 2, OI-110 und OI-112 (1.18.0),
OI-30, OI-33, OI-72, OI-76, OI-79, OI-88, OI-91 bis OI-93, OI-99, OI-105, OI-106, OI-108 und
OI-111 (1.19.0); OI-90 und OI-100 mit 1.19.0 weitgehend, ihr Rest steht im Eintrag.

---

## Zu klären

### OI-1 · Verlorener AUTO_INCREMENT nach Crash-Recovery
**Erledigt am 2026-09-09** — mit 1.4.0. Selbstheilung gebaut, Ursache entfernt.
Beobachtung läuft weiter: Ob die Umstellung wirklich hilft, zeigt erst der nächste Absturz.

`ez_work_sessions` verliert nach einer InnoDB-**Crash-Recovery** seinen AUTO_INCREMENT-Zähler.
Er liest sich dann als `0`, und jeder `INSERT` scheitert mit
`SQLSTATE[HY000] 1467 Failed to read auto-increment value from storage engine`. Die
Zeiterfassung steht damit vollständig still — Timer-Start und Nachtrag antworten mit HTTP 500.

**Zweimal beobachtet:** 2026-09-02 (bei `MAX(session_id) = 1176`) und 2026-09-09 (bei 6200,
33 von 395 Tests rot). Beide Male war **keine andere Tabelle** betroffen.

#### Ursache — seit 2026-09-09 belegt, nicht mehr vermutet

Das MariaDB-Fehlerprotokoll (`C:\xampp\mysql\data\mysql_error.log`) nennt sie ausdrücklich:

```
Assertion failure in file …\os0file.cc line 6132        ← Absturz
…
[Note] InnoDB: Starting crash recovery from checkpoint LSN=20592797
…
[Note] InnoDB: AUTOINC next value generation is disabled
                for '`ehrensache`.`ez_work_sessions`'
```

InnoDB **schaltet** die Zählergenerierung für diese eine Tabelle ab, weil es die
AUTOINC-Spalte im eigenen Datenwörterbuch nicht mehr findet — Wörterbuch und
Tabellendefinition sind auseinandergelaufen. `ez_work_sessions` ist die einzige Tabelle des
Schemas mit einer **indizierten virtuellen Spalte** (`active_member`, `GENERATED ALWAYS AS
(if(end_time is null, member_id, NULL)) VIRTUAL`, dazu ein Unique-Index). Virtuelle Spalten
werden nicht gespeichert und verschieben damit die Spaltenzuordnung zwischen der Definition
und den tatsächlich abgelegten Spalten.

**Der Auslöser ist die Crash-Recovery, nicht der Neustart.** Das erklärt, warum ein sauberer
Neustart am 2026-09-02 nichts reproduzierte und `FLUSH TABLES` es ebenfalls nicht auslöst:
Der Zähler übersteht das Neuöffnen einer Tabelle, verloren geht er beim Wiederaufbau des
Wörterbuchs nach einer Recovery.

Ausgeschlossen wurde: `innodb_force_recovery` ist `0` und steht in keiner `my.ini` —
der Verdacht, ein erzwungener Wiederherstellungsmodus schalte AUTOINC ab, trifft nicht zu.

Am 2026-09-09 ging dem Absturz voraus, dass MariaDB überhaupt nicht startete (Verdacht
Virenscanner); erst ein Rechnerneustart und XAMPP mit Administratorrechten brachten den
Dienst hoch. Auf dem Webspace eines Vereins entsprechen dem Stromausfall, OOM-Kill oder eine
erzwungene Wartung des Hosters — der Fall ist also nicht auf die Entwicklungsumgebung
beschränkt.

#### Was gebaut wurde (2026-09-09)

Die Anwendung heilt den Zustand selbst. In `private/helpers/worktime.php`:

- `worktimeIsLostAutoinc(PDOException)` — erkennt genau Fehler 1467
- `worktimeRepairAutoinc(PDO, table, idColumn)` — setzt den Zähler auf `MAX + 1`, prüft
  Tabellen- und Spaltenname gegen `/^[A-Za-z0-9_]+$/` (ALTER TABLE erlaubt keine
  Platzhalter) und **protokolliert den Eingriff laut** über `error_log()`
- `worktimeWithAutoincRepair(PDO, database, callable)` — fängt 1467, rollt eine offene
  Transaktion zurück (`ALTER TABLE` ist DDL und würde sie sonst unbemerkt festschreiben),
  repariert und wiederholt den Schreibvorgang **genau einmal**

Eingehängt an beiden Einfügestellen in `private/handlers/work_sessions.php`: dem Timer-Start
(transaktional) und dem Nachtrag.

Der Einwand aus der früheren Fassung — *ein stiller Reparaturpfad erschwert künftige
Diagnosen* — ist durch die Protokollierung beantwortet: Die Meldung nennt Tabelle, gesetzten
Wert, die Ursache außerhalb der Anwendung und verweist auf diesen Eintrag.

**Nicht End-to-End belegt:** Der Zustand „InnoDB hat AUTOINC abgeschaltet" lässt sich nicht
auf Kommando herstellen — `ALTER TABLE … AUTO_INCREMENT = 1` hebt MariaDB selbsttätig wieder
auf `MAX + 1` an. Geprüft sind die Erkennung (Unit) und die Reparatur gegen eine
Wegwerftabelle (`tests/db/verify_autoinc_repair.php`); der Wiederholungspfad läuft in keinem
Test durch. Tritt der Fehler erneut auf, ist die Log-Meldung der erste verlässliche Beleg,
dass er greift.

#### Umgestellt mit 1.4.0

`active_member` ist seit dem 2026-09-09 **`STORED`** statt `VIRTUAL`. Migration
`private/migrations/1.3.1.php`, Basisschema nachgezogen. Gespeicherte Spalten liegen im
Zeilenformat und verschieben die Zuordnung zwischen Definition und abgelegten Spalten nicht —
genau die Verschiebung, die als Ursache vermutet wird.

Gegen die Testdatenbank belegt: 120 Sitzungen unverändert, die laufende behält ihren Eintrag,
der Unique-Index weist eine zweite laufende Sitzung weiterhin ab (`Non_unique: 0`, Duplicate
entry beim Test-Insert), ein zweiter Lauf der Migration erkennt sich als erledigt.

**Die Selbstheilung bleibt.** Sie behandelt die Folge, die Umstellung nimmt dem Fehler die
*vermutete* Ursache — belegt ist der Zusammenhang nicht, und das lässt sich auch nicht
belegen, solange der Zustand nicht auf Kommando herbeizuführen ist. Tritt der Fehler erneut
auf, steht die Meldung der Selbstheilung im Server-Log; dann war die Umstellung nicht die
Lösung und dieser Eintrag ist wieder zu öffnen.

Die frühere Abwägung, festgehalten für den Fall, dass er wieder aufgemacht werden muss:

- *Dafür:* Der Auslöser verschwindet, statt abgefangen zu werden. Der Unique-Index und die
  Garantie „höchstens eine laufende Sitzung je Mitglied" bleiben unverändert.
- *Dagegen:* Braucht eine Migration, kostet vier Byte je Zeile — und ob es wirklich hilft,
  ist unbewiesen, solange sich der Fehler nicht gezielt herbeiführen lässt. Bei sehr vielen
  Sitzungen schreibt der Umbau die Tabelle neu; der Update-Assistent weist ab 50 000 Zeilen
  darauf hin.

**Verhalten geprüft (2026-09-09), gegen Wegwerftabellen in der Testdatenbank:** `STORED`
bildet die Regel unverändert ab. Mehrere beendete Sitzungen desselben Mitglieds gehen durch
(der Ausdruck liefert `NULL`, und davon erlaubt ein Unique-Index beliebig viele), eine
laufende geht durch, die zweite scheitert mit `Duplicate entry '7' for key 'uq_active'`.

**Der direkte Weg ist nicht möglich.** MariaDB 10.4 lehnt die Umstellung einer generierten
Spalte von `VIRTUAL` auf `STORED` ab:

```
ALTER TABLE … MODIFY active_member int(11) GENERATED ALWAYS AS (…) STORED;
→ ERROR 1907 (HY000): This is not yet supported for generated columns
```

**Was stattdessen geht** — geprüft, die Werte werden dabei korrekt neu berechnet und der
Unique-Index greift danach unverändert:

```sql
ALTER TABLE {PREFIX}work_sessions DROP INDEX `{PREFIX}uq_running_session`;
ALTER TABLE {PREFIX}work_sessions DROP COLUMN active_member;
ALTER TABLE {PREFIX}work_sessions
  ADD COLUMN active_member int(11) GENERATED ALWAYS AS
      (if(end_time is null, member_id, NULL)) STORED,
  ADD UNIQUE KEY `{PREFIX}uq_running_session` (active_member);
```

Das Löschen der Spalte ist dabei ungefährlich: Ihr Wert folgt vollständig aus `end_time` und
`member_id` und entsteht beim Neuanlegen aus den vorhandenen Zeilen neu. Das unterscheidet
eine generierte Spalte von einer gewöhnlichen, bei der ein `DROP COLUMN` Daten vernichtet.

So umgesetzt in `private/migrations/1.3.1.php`, ergänzt um zwei Sicherungen: Der Schritt
bricht ab, wenn es Mitglieder mit mehr als einer laufenden Sitzung gibt — der Unique-Index
ließe sich danach nicht wieder anlegen und die Tabelle bliebe ohne Spalte zurück —, und er
erkennt eine bereits gespeicherte Spalte als erledigt.

Ein früher angelegter Kontrollaufbau (`zz_virt` / `zz_plain` in der Testdatenbank) wurde am
2026-09-09 wieder entfernt: Er hätte nur nach einem echten Absturz etwas gezeigt, nicht nach
einem gewöhnlichen Neustart.

---

### OI-2 · Löschfrist für die Änderungshistorie
**Erledigt am 2026-09-04** — mit 1.2.5

`cleanup` kennt jetzt drei Fristen statt einer: Anwesenheiten und Ausnahmen, Arbeitszeiten samt
ihrer Änderungshistorie, und verwaiste Einträge der Historie. Alles läuft in einer Transaktion.

**Entschieden:** Die Historie einer bestehenden Sitzung wird nicht gesondert gelöscht — sie
folgt der Frist ihrer Sitzung, wie `DATENSCHUTZ.md` 10.4 es vorgibt. Verwaiste Einträge
bekommen eine eigene, kürzere Frist und werden dann **anonymisiert statt gelöscht**: `changes`
und `changed_by` fallen weg, die Zeile bleibt. Die Auditspur soll weiterhin belegen, dass an
dieser Stelle etwas geschah — ein vollständiges Löschen nähme ihr genau den Zweck.

Laufende Sitzungen (`end_time IS NULL`) fallen nie in die Frist. Eine seit Jahren offene
Sitzung ist ein Fehlerfall, kein Löschfall.

**Mit erledigt:** Die Fristen wurden serverseitig geprüft. Bis dahin nahm der Endpunkt jeden
Wert an — `years: 0` ergab den heutigen Tag als Stichtag und löschte damit den gesamten
Bestand. Das `min="1"` stand nur im Formular. Genau das ist am 2026-09-04 bei einem Testlauf
gegen die Entwicklungsdatenbank passiert — 1379 Anwesenheiten und 3 Ausnahmen waren weg, ohne
Sicherung und ohne Binlog nicht wiederherstellbar. Die Prüfung sitzt jetzt in
`retentionYears()` und greift vor jedem `DELETE`.

**Offen geblieben:** [OI-22](#oi-22--selbstauskunft-findet-verwaiste-logzeilen-nicht) — verwaiste Einträge erscheinen bis zum Ablauf ihrer Frist
in keiner Selbstauskunft.

**Restrisiko, bewusst so:** Die Bereinigung läuft nicht von selbst; ein Admin stößt sie an.
Ein Cronlauf hätte keinen Ort im Projekt — es gibt keinen Scheduler, und ein unbeaufsichtigt
löschender Job ohne Sicherung ist die schlechtere Variante.

---

### OI-3 · Vier-Augen-Prinzip bei Manager-Nachträgen
**Priorität:** mittel — bewusst so entschieden, Folge dokumentieren

Seit `0097bd2` gilt ein von Manager oder Admin angelegter Nachtrag sofort als `confirmed`
(`source = 'admin'`). Begründung: Sie sind die freigebende Instanz und müssten sich sonst selbst
genehmigen — dieselbe Regel wie bei ihren Änderungen.

**Folge:** Trägt ein Manager sich selbst Stunden ein, gelten sie ohne jede Kontrolle. Bei einem
Verwendungsnachweis ist das die Stelle, an die ein Prüfer zuerst schaut.

**Offene Variante:** Nur Nachträge für **fremde** Mitglieder sofort bestätigen, eigene in die
Freigabe geben. Preis: In einem Verein mit nur einem Manager bleibt dessen Eintrag hängen, bis
ein Admin ihn freigibt.

**Dieselbe Lücke an einer weiteren Stelle:** Der mit [OI-35](#oi-35--pwa-arbeitszeit-korrigieren-und-nachtragen) gebaute
Korrekturweg der PWA hat denselben Effekt — korrigiert ein Manager die eigene Sitzung, bleibt sie
`confirmed`, ohne dass jemand anderes zustimmt.

**Vorgeschlagene Lösung (2026-09-22, zu entscheiden):** Die Variante oben ohne ihren Preis —
eigene Einträge gehen nur dann in die Freigabe, wenn es **ein anderes aktives Konto mit Rolle Admin
oder Manager** gibt (`is_active = 1`, `account_status = active`). Ob dieses Konto mit einem Mitglied
verknüpft ist, spielt keine Rolle: Freigeben braucht nur die Rolle. Ohne zweiten Verwalter bleibt
es beim sofortigen `confirmed`. Dieselbe Regel ist für Anträge vorgesehen, siehe
[OI-87](#oi-87--anträge-in-der-anwesenheitsliste-des-dashboards-selbstgenehmigung-nur-ohne-zweiten-verwalter).
Für die Arbeitszeit bewusst getrennt entschieden: Sie ändert den Arbeitsablauf der Manager spürbar
(eigene Nachträge warten dann auf Freigabe), bei Anträgen kaum.

**Stand 2026-09-25, gegen den Code geprüft.** Unverändert: `private/handlers/work_sessions.php`
entscheidet den Status weiter allein an der Rolle (`$status = $isApprover ? 'confirmed' :
'submitted'`). Der Baustein der vorgeschlagenen Lösung liegt inzwischen aber bereit —
`otherActiveApproverExists()` in `private/helpers/utils.php` beantwortet genau die Frage „gibt es
ein zweites freigabeberechtigtes Konto?“ und wird von den Anträgen (OI-87) seit 1.13.0 benutzt.
Offen ist damit die Entscheidung und ihr Aufruf an dieser Stelle, nicht mehr die Regel selbst.

---

### OI-20 · Auto-Termine zählen weiter in die Statistik
**Priorität:** mittel — bewusst so entschieden am 2026-09-03

Seit 1.2.4 ist die automatische Terminerzeugung abschaltbar und ein erzeugter Termin trägt
`is_auto_created = 1`. **Die Auswertung kennt die Markierung nicht.** Ein Auto-Termin zählt
bei jedem Mitglied der zugehörigen Gruppen als Solltermin; wer nicht eingecheckt hat,
erscheint als unentschuldigt abwesend.

Entschieden wurde: erst sichtbar machen, dann sehen, ob es reicht. Der Filter in der
Terminverwaltung zeigt den Bestand.

**Stand 1.9.2:** Der Filter sitzt jetzt in der Filterleiste der Terminverwaltung und kennt drei
Zustände — alle, nur automatisch erzeugte, nur von Hand angelegte. Die dritte Richtung fehlte
bisher und ist genau die, die der unten angekündigte Bestandsvergleich braucht: Sie zeigt, was
ohne die automatische Erzeugung übrig bliebe. Kalender und Kennzahlen filtern mit.

**Offene Variante:** Ein Auto-Termin zählt erst, wenn Admin oder Manager ihn bestätigt hat.
Preis: Eingriffe in `statistics.php` und den Bericht, plus ein Bestätigungsschritt in der
Oberfläche.

**Nächster Schritt:** Nach einem Halbjahr Betrieb prüfen, wie viele Auto-Termine anfallen und
wie viele davon nachbearbeitet wurden.

---

### OI-21 · `checkin_tolerance_hours` kennt nur ganze Stunden
**Priorität:** niedrig

Das Zuordnungsfenster ist durchgehend ganzzahlig. Das Eingabefeld ist
`<input type="number" min="0" max="8" step="1">` ([public/index.html](../public/index.html)),
und jeder Leser schneidet Nachkommastellen ab: `parseInt(…, 10)` in der PWA
([app.js](../public/checkin/js/app.js), vier Stellen (`app.js:750, 1311, 2530, 2602`) — seit
`7f4d445` mit derselben NaN-geprüften Regel, vorher fiel die Anwesenheitsliste bei `'0'` still
auf 2 h zurück), `(int)` in `checkinToleranceHours()` ([utils.php:195](../private/helpers/utils.php),
Rückgabetyp `int`), `intval()` in [auto_checkin.php:383](../private/handlers/auto_checkin.php).
`saveAllSettings()` ([settings.js](../public/js/modules/settings.js)) prüfte mit `parseInt`,
speicherte danach aber den Rohstring — wer `0,5` eintrug, bekam in der Datenbank `"0,5"`
und überall sonst `0`. **Dieser Teilbefund ist seit 1.9.0 behoben:** Zahlenfelder senden den
geprüften Wert. Die Frage Stunden gegen Minuten bleibt offen.

**Folge:** Der kleinste Nicht-Standardwert ist `0` = sekundengenauer Treffer (bewusst erlaubt,
Range-Check ist nur `< 0 || > 8`, und `tests/suites/checkin_appointment.php` deckt `'0'`
explizit ab). Praktisch ist das unbrauchbar — die nächste Stufe darüber ist `1` Stunde.
Ein Verein, der das Fenster enger als die Vorgabe `2` will, aber nicht auf Sekunden, hat
keine Option. 30 Minuten sind nicht darstellbar.

**Zu entscheiden:** Feld auf **Minuten** umstellen (`step="15"`, Werte 0/15/30/60/120) —
vermeidet Fließkomma und ist verständlicher — oder Bruchstunden mit `parseFloat`/`floatval`
durch die ganze Kette ziehen.

**Preis:** `checkinToleranceHours()` und ihre rund 15 Aufrufer (records, exceptions, import,
station, attendance_list, report_statistics, appointment_attendance, appointments,
appointment_series, auto_checkin), dazu 4× `app.js` und `settings.js`, Migration (Bestandswert
steht in Stunden), `tests/suites/checkin_appointment.php`, und Doku (`API.md`,
`docs/testplan.md`, Spec). Die Konstante `AUTO_CHECKIN_TOLERANCE_HOURS` wird seit 1.6.0
nirgends mehr definiert; der Fallback in `checkinToleranceHours()` ist toter Code.

**Nächster Schritt:** Bedarf abwarten. Meldet ein Verein, dass `1` h zu grob ist, das
Minuten-Modell in einer eigenen Spec umsetzen.

---

### OI-27 · `members.active` vs. `membership_dates` am Kiosk
**Priorität:** erledigt am 2026-09-24 — mit **1.14.0** (`4b10791`); seit 1.17.0 über
`memberIsActiveOn()`.
Entschieden: umstellen. `stationAuthenticate()` prüft die Aktivität über
`getMemberActivityWhere()` mit dem heutigen Tag, also dieselbe Regel wie Statistik und
Anwesenheitsbericht; ohne Einträge in `membership_dates` bleibt es bei `members.active`, dem
Normalfall im Verein. Ein Mitglied mit abgelaufenem oder erst künftigem Zeitraum kann nicht
mehr stempeln. Die Antwort an den Kiosk bleibt für jeden Ablehnungsgrund wortgleich
(„Invalid member number or PIN“), der Grund wird also nicht verraten, und der Dummy-Hash hält
die Laufzeit konstant. `getMemberActivityWhere()` nimmt die Datenbank seither optional als
vierten Parameter, damit die Station sie hereinreichen kann statt sie global zu halten; als
Vergleichsdatum steht ein Literal aus `date('Y-m-d')` statt `CURDATE()`, weil die Unit-Suite
gegen SQLite läuft. Tests: `station_unit` (vier Fälle plus statische Gegenprobe, dass die
gemeinsame Regel genutzt wird), `station_api` (vier Fälle über HTTP), Handprüfungen ST-15 bis
ST-17 in `docs/testplan.md`.

**Ausgangslage:** `stationAuthenticate()` prüft für den Stempel nur `active = 1` auf `members`. Die Statistik
und die übrige Anwesenheitslogik werten dagegen `getMemberActivityWhere()` gegen
`membership_dates` aus — ein Mitglied kann `active = 1` sein, aber außerhalb seines aktiven
Zeitraums liegen (Austritt zu einem künftigen Datum, Karenzzeit, Datenpflegefehler). Ein
solches Mitglied kann am Kiosk weiterhin stempeln, obwohl es für den fraglichen Zeitraum in
keiner Auswertung als aktiv zählt.

**Zu entscheiden (Ausgangslage):** `stationAuthenticate()` auf dieselbe Aktivitätsprüfung wie die Statistik
umstellen, oder bewusst bei `active` belassen, weil ein Kiosk-Stempel ohnehin nur eine
Anwesenheit erzeugt und die nachgelagerte Auswertung über `membership_dates` filtert.

---

### OI-32 · Wake Lock / Kiosk-Modus
**Priorität:** erledigt — Wake Lock seit **1.3.0** (`fc47332`, `requestWakeLock()` in
`public/station/js/app.js`), mit einmaligem Hinweis, wenn der Browser ihn nicht unterstützt, und
Neuanforderung bei `visibilitychange`. Das Verriegeln der Navigation bleibt bewusst Sache des
Vereins (`public/station/README.md`, Abschnitt Kiosk-Modus).

Die Station kann den Browser nicht gegen Bildschirmsperre oder Verlassen der Seite
verriegeln — dokumentiert in `public/station/README.md`. Ohne Wake Lock oder echten
Kiosk-Modus des Tablets kann der Bildschirm während des Betriebs einschlafen oder jemand
navigiert versehentlich weg.

**Zu entscheiden (entschieden, siehe oben):** Ob die Web-App eine Wake-Lock-API anfordert (nicht auf allen Browsern
verfügbar) oder ob das Vereinssache bleibt (Tablet-eigene Kiosk-App, Geräteverwaltung durch
MDM). Eine native Kiosk-App ist ausdrücklich außerhalb des Projektumfangs.

---

### OI-37 · Ortsnachweis überlebt jede Zeitkorrektur
**Priorität:** erledigt am 2026-09-08 — mit **1.4.0** (`96cd645`); `workSessionUpdate()` nullt den Ortsnachweis der geänderten Zeit, Regel in `worktimeProofDrop()` (`private/helpers/worktime.php`), Tests in `tests/suites/worktime_unit.php` und `tests/db/verify_proof_drop.php`

**Nachtrag vom 2026-09-08.** Beim Nachmessen fiel eine Asymmetrie in der Leiter des
Nachweisgrades auf: Es gab eine Stufe für „nur der Start ist belegt", aber keine für „nur das
Ende ist belegt" — letztere fiel bis „unbelegt" durch. Eine voll belegte Sitzung mit
verschobenem Beginn galt damit als gänzlich unbelegt, obwohl ihr Ende weiter belegt war.
Tragbar war das, solange Ortsnachweise nur vom Timer kamen (wer stoppt, hat gestartet); mit
diesem Punkt wurde der Fall alltäglich. `worktimeProofExpression()` prüft die mittlere Stufe
jetzt mit ODER statt nur auf den Start — „teilbelegt" heißt „genau eine der beiden Grenzen ist
belegt", gleich welche. Der Wert heißt weiterhin `start`, weil er über `by_proof` und
`start_proven` bis in `API.md` und in die Auswertungen der Vereine reist.

`workSessionUpdate()` schreibt `start_time` und `end_time` neu, lässt `start_location_name`
und `end_location_name` dabei aber unberührt
([work_sessions.php:793](../private/handlers/work_sessions.php)). Der Nachweisgrad wird aus
genau diesen beiden Feldern abgeleitet — im Dashboard clientseitig (`proofOf()` in
[worktime.js:99](../public/js/modules/worktime.js)), in Statistik und Export serverseitig über
`worktimeProofExpression()`. Er hängt damit daran, dass **irgendwann** ein Ortsnachweis vorlag,
nicht an dem Zeitraum, für den er gelten soll.

**Folge:** Wer um 10:00 mit TOTP startet, um 11:00 mit TOTP stoppt und den Start danach auf
06:00 zieht, hat fünf Stunden mit dem Etikett „stundenbelegt“ — nachgewiesen ist davon eine.
Der Eintrag fällt zwar auf `submitted` zurück und braucht eine Freigabe, aber in der
Freigabeliste steht dasselbe grüne „stundenbelegt“ wie bei einer sauber gestempelten Sitzung.
Was geändert wurde, hält `work_session_log` fest — angezeigt wird es nirgends außer in der
Selbstauskunft (`my_data`). Auch `source` bleibt auf `timer`, obwohl die Zeiten von Hand
stammen (verwandt: [OI-33](#oi-33--keine-quellen-kennzeichnung-bei-arbeitszeit-sitzungen)).

Der Weg steht heute jedem Mitglied offen: „✎ Bearbeiten“ an der eigenen abgeschlossenen
Sitzung im Dashboard. Mit [OI-35](#oi-35--pwa-arbeitszeit-korrigieren-und-nachtragen) käme er zusätzlich in die PWA — deshalb vorher
klären. Absicht war er nicht: Der Kommentar an der Stelle begründet den Statuswechsel, den
Ortsnachweis erwähnt er nicht.

**Vorschlag:** Den betroffenen Nachweis mit der Zeit fallen lassen — `start_time` geändert →
`start_location_name = NULL`, `end_time` geändert → `end_location_name = NULL`. Der
Nachweisgrad rutscht damit auf `start` bzw. `none`. Ein Ortsnachweis gilt für den gestempelten
Zeitpunkt, nicht für den behaupteten; das ist die einzige Lesart, die vor einem Fördergeber
hält.

**Zu entscheiden:**

- **Gilt das auch für Manager und Admin?** Fachlich ja — die Verschiebung macht den Nachweis
  sachlich falsch, gleich wer sie vornimmt. Es nimmt der freigebenden Instanz allerdings die
  Möglichkeit, einen offensichtlichen Vertipper zu heilen, ohne den Nachweis zu opfern.
- **Toleranz für Minutenkorrekturen?** Hier ohne Empfehlung dafür: Eine Schwelle erzeugt einen
  Sonderfall, den später niemand mehr erklären kann.
- **Oder statt dessen:** Geänderte Sitzungen in der Freigabeliste kennzeichnen und das
  `work_session_log` dort anzeigen. Ehrlicher gegenüber dem Manager, aber deutlich mehr Arbeit
  — und das Etikett bliebe trotzdem falsch. Beides zusammen wäre das Vollbild.
- **Bestand.** Ob bereits korrigierte Sitzungen nachträglich herabgestuft werden, ist offen.
  Ermitteln ließen sie sich über `work_session_log` (Änderungssätze mit `start_time` oder
  `end_time`), solange die Auditspur nicht schon gelöscht ist — siehe [OI-2](#oi-2--löschfrist-für-die-änderungshistorie).

**Berührt:** `private/handlers/work_sessions.php` (`workSessionUpdate()`),
`tests/suites/worktime_api.php`. Frontend unberührt: Der Nachweisgrad wird überall aus den
Ortsfeldern abgeleitet, hier wie dort.

---

### OI-39 · Freigaben liegen an zwei Orten
**Priorität:** niedrig — offen, aufgekommen bei den PWA-Korrekturen am 2026-09-08

Ein Manager, der wissen will, was seine Entscheidung braucht, muss zwei Bereiche öffnen:

| Bereich | Inhalt | Zähler |
|---|---|---|
| „📋 Anträge" | Entschuldigungen und Zeitkorrekturen aus `exceptions` | Status-Chip „Ausstehend“ (seit 1.13.0, OI-86) |
| „Zeiterfassung" | Arbeitszeitsitzungen in `submitted`, Freigabe über ✓/✗ in der Tabellenzeile | Status-Chip „Wartet“ (seit 1.13.0, OI-86) |

Beide sind Freigaben desselben Zuschnitts — jemand behauptet etwas, ein Manager entscheidet
darüber. Sie heißen nur verschieden und liegen an verschiedenen Stellen. Wer ausschließlich in die Anträge schaut, übersieht wartende Stunden
vollständig.

**Der Aufwand ist geringer, als er wirkt.** Für eine gemeinsame Ansicht braucht es **keine**
Schemaänderung: `exceptions` und `work_sessions` tragen beide einen Status und kennen beide
den Weg „freigeben / ablehnen". Die Check-in-PWA führt es bereits vor — ihr Verlauf mischt
`records`, `exceptions` und `work_sessions` in einer Zeitachse und unterscheidet sie über
Symbol und Beschriftung (`loadHistory()` in `public/checkin/js/app.js`). Dasselbe ließe sich
für eine Freigabeliste tun.

**Zwei Stufen, die man nicht verwechseln sollte:**

- **Gemeinsame Ansicht** — eine Liste, die beide Quellen liest und je Zeile in die zuständige
  Ressource schreibt. Frontend und höchstens ein zusammenfassender Lesezugriff. Kein
  Datenmodell, keine Migration.
- **Gemeinsame Entität** — ein Antragsdatensatz, auf den beides zurückgeht. Das wäre die
  aufwendige Variante: Migration, Umbau beider Handler, Auswirkungen auf Export, Statistik und
  Auditspur. Für den Zweck („ich will an einer Stelle sehen, was offen ist") ist sie nicht
  nötig.

**Vor der Umsetzung zu klären:**

- **Was heißt „Antrag" dann?** Heute steht das Wort im Dashboard ausschließlich für
  `exceptions`. Nimmt die Liste Arbeitszeiten auf, ändert sich die Bedeutung des Bereichsnamens
  und die des Zählers — beides muss dann überall mitgezogen werden.
- **Getrennte Wortwelten.** Die Anträge sprechen von „genehmigt", die Arbeitszeit von
  „bestätigt"; die Statuswerte heißen `approved` beziehungsweise `confirmed`. Eine gemeinsame
  Liste braucht eine gemeinsame Sprache, ohne die Werte in der Datenbank anzufassen.
- **Nebenwirkung der Freigabe.** Eine genehmigte Zeitkorrektur schreibt in `records` zurück,
  eine freigegebene Arbeitszeitsitzung nicht. Die Liste darf nicht suggerieren, beide täten
  dasselbe.
- **Verhältnis zu [OI-38](#oi-38--die-auditspur-ist-nirgends-zu-sehen).** Wird die Auditspur in der Freigabe sichtbar, gehört sie in
  dieselbe Ansicht. Beide Punkte betreffen denselben Arbeitsplatz und sollten zusammen gedacht
  werden.

**Berührt:** `public/index.html`, `public/js/modules/exceptions.js`,
`public/js/modules/worktime.js`, gegebenenfalls `private/handlers/` für einen
zusammenfassenden Lesezugriff. Kein Schemabedarf für die erste Stufe.

FI-24 (2026-10-08) hat `GET exceptions` um Verwalterfelder erweitert; eine gemeinsame Ansicht im
Dashboard kann darauf aufsetzen.

---

### OI-42 · Neun Versionen haben den Release-Branch nie erreicht
**Priorität:** erledigt am 2026-09-09 — `main` steht auf **1.4.0** (`fcf0d2e`), die neun Tags liegen auf `origin`, das Release ist angelegt. Der Rückstand von neun Versionen ist damit aufgeholt; `SECURITY.md` nennt wieder eine Version, die es wirklich gibt.

`main` steht auf **1.1.3** (Build 2026-04-15), `dev` auf **1.3.1**. Dazwischen liegen
**230 Commits**, und der CHANGELOG führt neun Versionen als veröffentlicht, die es auf dem
Release-Branch nie gab: 1.2.0 bis 1.3.1, alle datiert zwischen dem 1. und 7. September 2026.
Tags gibt es nur bis `v1.1.3`.

**Was das für einen Verein bedeutet:**

- `origin/HEAD` zeigt auf `main`. Wer der Anleitung in `README.md` folgt und das Repository
  klont — oder das ZIP von GitHub lädt —, bekommt **1.1.3**. Alles, was seit September
  dokumentiert ist (Arbeitszeiterfassung, virtuelle Station, Kiosk, die gesamte PWA-Arbeit),
  ist für eine Neuinstallation nicht erreichbar.
- `SECURITY.md` sagt zu: Sicherheitsupdates für **1.2.x**, und 1.1.x-Nutzer sollen „über den
  Update-Wizard auf 1.2.x aktualisieren". Beides geht nicht: 1.2.x ist nirgends zu beziehen,
  und die einzige beziehbare Version — 1.1.3 — ist dort als nicht unterstützt geführt. 1.3.x
  kommt in der Tabelle gar nicht vor.
- Die Migrationskette in `private/migrations/manifest.php` ist vollständig (1.0.0 → 1.1.3 →
  … → 1.3.1), aber das hilft niemandem, der bei 1.1.3 steht: Eine Installation führt die
  Kette aus, die in **ihrem eigenen** Code liegt, und 1.1.3 kennt nur den Schritt bis 1.1.3.
  Die Kette wirkt erst, nachdem der neue Code angekommen ist.

**Die gute Nachricht:** `main` ist ein reiner Vorfahr von `dev` — 230 Commits voraus, **null**
zurück. Ein Merge wäre ein Fast-Forward, es gibt nichts aufzulösen.

**Entschieden am 2026-09-09:**

- **Die Zwischenstände werden nachträglich getaggt.** `v1.2.0` bis `v1.3.1` liegen als
  Commits vor; die Tags kommen auf die jeweiligen Commits, damit CHANGELOG und Tags sich
  decken. Eine **Rückdatierung ist nicht nötig** — der zeitliche Verlauf ergibt sich aus der
  Historie des `dev`-Branches.
- **`SECURITY.md` ist richtiggestellt** (2026-09-09). Die Zusage gilt jetzt der jeweils
  neuesten veröffentlichten Version statt einer Versionsnummer, die es auf `main` nie gab;
  der Abstand zu `dev` ist dort benannt.
- **Vorbereitung des Releases** — Stand 2026-09-09:

  **Erledigt auf `dev`:**
  1. `version.json` steht auf **1.4.0**, Build `2026-09-09`.
  2. Die `?v=`-Querys in den HTML-Dateien stehen geschlossen auf `1.4.0`; die Suite `assets`
     wacht darüber.
  3. Der `CHANGELOG.md` führt den Block als `[1.4.0] – 2026-09-09`.
  4. Die Migrationskette reicht durchgängig bis `1.4.0`. Der Schritt `1.3.1 → 1.4.0`
     (`private/migrations/1.3.1.php`) stellt `work_sessions.active_member` von `VIRTUAL` auf
     `STORED` um und behebt damit [OI-1](#oi-1--verlorener-auto_increment-nach-crash-recovery). **Er ist Pflicht:** Eine Installation, die
     ihn überspringt, verliert bei einer InnoDB-Crash-Recovery weiterhin den
     AUTO_INCREMENT-Zähler.
  5. **Die Kette ist von Hand belegt**, am 2026-09-09 auf einer echten Installation über den
     Assistenten:

     | Ausgangsstand | Bezug | Ergebnis |
     |---|---|---|
     | 1.1.3 | ZIP von `main` | durchgelaufen |
     | 1.0.0 | ZIP von `v1.0.0` | **erst gescheitert**, nach der Korrektur durchgelaufen |

     Der Fehlschlag war echt: `detectDbVersion()` erkannte eine 1.0.0-Installation nie, weil
     der Assistent den Präfix aus der Konfiguration übergibt und eine 1.0.0-`config.php` das
     Feld `$prefix` nicht kennt. Die Bedingung lautete dann
     `tableExists('users') && !tableExists('users')` und hob sich selbst auf. Behoben in
     `af29e63`.

     **Beide automatisierten Skripte waren dabei grün** — sie geben der Erkennung einen
     Präfix mit, den eine echte 1.0.0-Installation nicht haben kann. Der Fall aus der
     Wirklichkeit steht jetzt als `UPD-5a` in `tests/db/verify_migration_chain.php`; die
     Schema-Konvergenz prüft `tests/db/verify_schema_convergence.php` (46 Prüfungen).

     Die Lehre für künftige Releases: Ein manueller Lauf aus einem **echten alten Paket**
     ersetzt keine Tests, findet aber, was Tests mit selbstgebauten Ausgangslagen nicht
     sehen können.

  **Beim Release ausgeführt (2026-09-09):**
  6. Fast-Forward auf `main` — `fcf0d2e`, 230 Commits, konfliktfrei.
  7. Tags gesetzt, annotiert, und auf `origin` gepusht. Die Zuordnung ist am 2026-09-09 entschieden und geprüft — an jedem Ziel
     nennt `version.json` die passende Version, und alle sind Vorfahren von `dev`:

     | Tag | Commit | | Tag | Commit |
     |---|---|---|---|---|
     | `v1.2.0` | `c68bbad` | | `v1.2.4` | `70848dd` |
     | `v1.2.1` | `6520ae7` | | `v1.2.5` | `14ef156` |
     | `v1.2.2` | `5034860` | | `v1.3.0` | `79e8796` |
     | `v1.2.3` | `72090c0` | | `v1.3.1` | `a849ca7` |

     `v1.4.0` zeigt auf `fcf0d2e`. Für die acht nachgeholten Stände wurde bewusst **kein**
     GitHub-Release angelegt: Sie waren nie beziehbar, und leere Einträge verwässerten die
     Release-Seite. Als Tags bleiben sie auffindbar.

  8. Das Release zu `v1.4.0` ist angelegt und als *Latest* markiert. Die Notizen sind der
     `[1.4.0]`-Block aus dem `CHANGELOG.md`, davor die Update-Anleitung und ein Hinweis auf
     die beiden Änderungen, die ohne Zutun wirken: die HTTPS-Umleitung und der veränderte
     Nachweisgrad bestehender Arbeitszeiten. Das ZIP stammt von GitHub selbst — nur das
     beachtet die `export-ignore`-Regeln aus `.gitattributes`.

     **Warum nicht durchgängig dieselbe Regel?** Für `v1.2.0` bis `v1.3.0` markiert der Tag
     den **letzten** Commit, der diese Version in `version.json` trug — sonst fehlten bis zu
     42 Commits Arbeit, weil der Sprung jeweils am Anfang der Arbeit an einer Version steht,
     nicht am Ende. Bei `1.3.1` führt dieselbe Regel in die Irre: Zwischen dem Sprung (`a849ca7`,
     07.09.) und dem auf 1.4.0 liegen **86 Commits** — der Demo-Datengenerator, die PWA-Arbeit,
     OI-1 —, die der `CHANGELOG.md` bereits 1.4.0 zurechnet. Dort markiert der Tag deshalb den
     Punkt, an dem 1.3.1 ausgerufen wurde. Da diese Zwischenstände nie ausgeliefert wurden, hat
     niemand je einen davon in der Hand gehabt; die Tags sind historische Marken, keine
     Auslieferungspunkte.

     Gesetzt werden sie **annotiert** (`git tag -a`): Ihr eigenes Datum weist sie als
     nachträglich gesetzt aus, statt ein Auslieferungsdatum vorzutäuschen.

     **Nebenbefund:** Der `CHANGELOG.md` datiert 1.3.0 auf den 07.09., der Sprung war am 04.09.
     Vermutlich wurde das Datum beim Schreiben des Eintrags gesetzt. Nicht korrigiert — die
     Angabe ist harmlos, und eine nachträgliche Änderung veröffentlichter Daten wäre die
     schlechtere Wahl.
  9. ~~In `SECURITY.md` die Zeile „Aktuell veröffentlicht" ziehen~~ — **erledigt auf `dev`**
     (2026-09-09). Sie nennt bereits 1.4.0, und der Absatz zum Abstand von `dev` ist auf eine
     dauerhafte Formulierung umgestellt, die nach jedem Release stimmt. Das musste **vor** dem
     Fast-Forward geschehen: Er überträgt genau den Stand von `dev`, eine spätere Korrektur
     bräuchte einen zweiten Durchlauf. Bis dahin trägt `main` weiterhin die für `main`
     richtige Angabe 1.1.3.

  **Kein Handlungsbedarf besteht bei:** Auslieferungsumfang (`.gitattributes` nimmt `docs/`,
  `CLAUDE.md`, `test_credentials.md`, `temporary_screenshots/` und `private/demo/` aus dem
  ZIP) und Geheimnissen im Index (`config.php`, `tests/config.php` und `test_credentials.md`
  sind über `.gitignore` draußen; der Demo-Seeder, der die Tabelle `users` leert, liegt unter
  `private/` und verweigert den Dienst außerhalb der CLI).

**Berührt:** Branch `main`, Tags, `version.json`, `CHANGELOG.md`, `SECURITY.md`, `README.md`
(Bezugsweg). Kein Code.

---

### OI-43 · Offline-Betrieb der Check-in-PWA
**Priorität:** niedrig · **Richtung entschieden am 2026-10-08:** Rahmen ja, Lesestand begrenzt, Schreiben nein · **Stufe 1 und 2 veröffentlicht mit 1.23.0** (2026-10-08)

Bis zu Stufe 1 (2026-10-08) hatte die Check-in-PWA **keinen Cache**: Ihr Service Worker reichte
jede Anfrage ans Netz durch und diente allein der Installierbarkeit auf dem Startbildschirm; ohne
Verbindung zeigte die App nichts. Heute hält der Service Worker nur den App-Rahmen vor; Antworten
der API gehen immer ans Netz.

**Wie es dazu kam.** Eine Zwischenspeicherung war gebaut und wurde am 2025-12-08 mit `ffe4690`
stillgelegt — demselben Umbau, der die Web-Root auf `public/` legte. Danach zeigten die
absoluten Pfade der Vorabladeliste (`/index.html`, `/css/style.css`, `/js/app.js`) nicht mehr
auf die PWA, sondern auf das Dashboard, und `/manifest.json` gab es dort gar nicht. Ein
`cache.add()` auf eine 404 scheitert; der Folgecommit desselben Tages heißt „Fixed service
worker" und behebt es durch Abschalten.

Der abgeschaltete Code stand danach neun Monate auskommentiert in der Datei, zusammen mit
`CACHE_NAME` und `urlsToCache` — zwei Konstanten, die nach Bedeutung aussahen und keine
hatten. Am 2026-09-09 entfernt; der entfernte Code steht in der Historie (git), und der damals
an seine Stelle gesetzte Kommentar zum Verzicht wurde mit Stufe 1 ersetzt.

**Zu entscheiden:** Soll die PWA offline etwas können?

- *Dafür:* Ein Proberaum im Keller hat oft schlechten Empfang. Ein zwischengespeicherter
  Rahmen lädt sofort und zeigt wenigstens Verlauf und Statistik des letzten Standes.
- *Dagegen:* Check-in und Zeiterfassung brauchen die API. Ein Rahmen, der lädt und dann bei
  jeder Aktion scheitert, kann irreführender sein als eine klare Meldung „keine Verbindung".
  Die virtuelle Station hat sich aus demselben Grund bewusst dagegen entschieden — dort steht
  zusätzlich, dass eine Offline-Warteschlange keine verlässliche Uhr hätte.

**Widerspruch bis 2026-10-08.** Dieser Eintrag nannte die Frage „nie entschieden“, die Tabelle
[Bewusst entschieden](#bewusst-entschieden--nicht-erneut-aufmachen) führte „Kein Offline-Betrieb
in der PWA“ zugleich als „So belassen“. Beides stimmte halb: Die Tabellenbegründung (Zeitstempel
vom Client sind als Nachweis wertlos) trägt für **Schreibaktionen**, sagt aber nichts über das
Laden des Rahmens oder das Lesen. Die Tabellenzeile ist entsprechend eingegrenzt.

**Richtung, drei Stufen:**

1. **App-Rahmen zwischenspeichern — ja.** HTML, CSS, JS, Manifest und Icons beim Installieren
   vorladen. Im Funkloch erscheint die Oberfläche mit der vorhandenen Meldung „keine Verbindung“
   statt der Fehlerseite des Browsers; bei langsamer Verbindung wartet nur noch der API-Abruf.
   Voraussetzungen: Pfade relativ zum Scope (`./index.html` statt `/index.html` — genau daran
   scheiterte es 2025), Cache-Name an `version.json` hängen und wie die `?v=`-Links per Test
   absichern (`tests/suites/pwa_cache_frontend.php`), alte Caches in `activate` löschen und eine neue
   Version sichtbar anbieten („Neue Version — neu laden“), damit niemand an einem veralteten
   Rahmen hängen bleibt.
   **Umgesetzt** (Spec `docs/superpowers/specs/2026-10-08-pwa-rahmen-cache-design.md`): Speicher
   `checkin-<VERSION>`, Hinweisleiste „Neue Version verfügbar“, Wächter
   `tests/suites/pwa_cache_frontend.php`, Browserprüfung `tests/browser/pwa-offline.mjs`. Der
   Service Worker legt `./` vor (Apache leitet `index.html` auf `./` um; eine umgeleitete Antwort
   im Speicher bricht Navigationen) und beantwortet `./`, `index.html` und den Rückmelde-Link
   `#rueckmeldung=…` aus dem Speicher, Query und Fragment werden vor dem Vergleich abgeschnitten.
   Bekannte Grenzen: (1) Ohne Netz fehlt das Erscheinungsbild des Vereins — die
   Darstellungsdaten kommen aus der API, die App zeigt dann Name „EhrenSache“, Standardlogo und
   Standardfarben. (2) Ein zweiter offener Tab, in dem niemand „Neu laden“ gedrückt hat, behält
   den alten Rahmen bis zum Neuladen. (3) Bei unveränderter `VERSION` (Feature-Zweige, `dev`)
   überschreibt ein geänderter Service Worker den aktiven Speicher an Ort und Stelle — nur
   außerhalb von Releases, denn jedes Release erhöht `VERSION` (Test `pwa_cache_frontend`).
2. **Gelesene Daten — höchstens begrenzt.** Für Terminliste und eigenen Verlauf denkbar als
   „Netz zuerst, sonst letzter Stand“. Bedingungen: Jede so gezeigte Ansicht trägt sichtbar
   „Stand von hh:mm, ohne Verbindung“ — sonst entsteht absichtlich, was
   [OI-67](#oi-67--offene-ansichten-merken-nicht-dass-sich-daten-geändert-haben) als Fehler
   beschreibt. Der Speicher ist an ein Konto gebunden und wird beim Abmelden und beim
   Kontowechsel geleert (geteilte Geräte, `DATENSCHUTZ.md`). Statistik und offene Punkte
   nicht — dort wäre ein alter Stand eher irreführend als hilfreich.
   **Umgesetzt** (Spec `docs/superpowers/specs/2026-10-08-pwa-letzter-stand-design.md`):
   Nur-Lese-Ansicht „Letzter Stand“ auf dem Startbildschirm ohne Verbindung, Schnappschuss in
   `localStorage` nur bei „Angemeldet bleiben“, gelöscht mit dem Token. Bekannte Grenze: Der
   Verlauf wird erst geschrieben, wenn das Mitglied den Tab „Verlauf“ geöffnet hat (oder ein
   Check-in ihn auffrischt); sonst zeigt die Ansicht dort „Nicht geladen, solange Verbindung
   bestand.“ Abgeschaltete Funktionen hinterlassen keinen Teil, ihr Abschnitt entfällt.
3. **Schreibaktionen in einer Warteschlange — nein.**
   - *Check-in mit und ohne TOTP, Arbeitszeit:* Der Zeitpunkt käme vom Client und hätte keinen
     Nachweiswert. Beim TOTP-Check-in kommt hinzu: Online muss ein abfotografierter Code
     binnen Sekunden eingelöst werden, mit Warteschlange ließe er sich Stunden später für den
     damaligen Zeitpunkt nachreichen. Der Ortsnachweis wäre entwertet; eine kurze
     Nachreichfrist deckt nur den Keller ohne Empfang und macht den Server komplizierter.
   - *Rückmeldungen:* fachlich kein Nachweis, aber während der Wartezeit kann die Frist
     (`responseDeadlineHours()`) ablaufen, ein Manager zurücksetzen
     ([OI-124](#oi-124--terminänderung-lässt-vorhandene-rückmeldungen-unverändert-stehen), `409 responses_affected`) oder der Termin
     verschoben werden. Ein „zugesagt“ auf dem Telefon, das nie angekommen ist, ist schlimmer
     als der heute gesperrte Knopf mit „Ohne Netz ist keine Rückmeldung möglich.“
   - *Anträge:* unkritisch, weil ein Mensch genehmigt — lohnt die Warteschlange samt
     Konfliktbehandlung aber nicht allein.

**Push-Benachrichtigungen** sind ein eigenes Thema und gehören zu
[FI-6](FEATURE-IDEAS.md#fi-6--benachrichtigungskanal-e-mail-web-push). Sie brauchen ebenfalls den
Service Worker, aber keinen Cache.

**Berührt bei Umsetzung:** `public/checkin/service-worker.js` (Kommentar dort nachziehen),
`public/checkin/js/app.js` (Versionshinweis, ggf. Standvermerk),
`tests/suites/pwa_cache_frontend.php`, `public/checkin/README.md`, bei Stufe 2 `DATENSCHUTZ.md`.

---

### OI-45 · Kamera-Scanner in der Station
**Priorität:** niedrig — heute über die Kamera-App des Tablets gelöst

Die Schnellinbetriebnahme (ab 1.5.0) setzt darauf, dass die **Kamera-App des Tablets** den
QR-Code scannt und die Station öffnet. Die Station selbst hat keinen Scanner.

Das trägt, solange gekoppelt wird, **bevor** die Station zum Startbildschirm hinzugefügt wird.
Danach greift unter **iPadOS** der eigene Speichercontainer der installierten Web-App: ein
später gescannter Code landet in Safari, die installierte Station sieht ihn nie. Unter Android
teilen sich installierte PWA und Chrome den Speicher, dort besteht das Problem nicht.

**Zu entscheiden:** Bekommt der Einrichtungs- und Einstellungs-Bildschirm der Station einen
eigenen Kamera-Scanner?

- *Dafür:* Eine installierte iPadOS-Station ließe sich ohne Tippen neu koppeln — der Fall
  tritt bei jedem neuen Token auf, in der öffentlichen Demo stündlich.
- *Dagegen:* Eine zweite Fremdbibliothek (`html5-qrcode`, ~370 kB; liegt seit OI-17 Etappe 1
  unter `public/js/vendor/` (seit 1.17.0, bislang nur von der Check-in-PWA geladen), wäre also schon im Paket), Kamerarechte auf einem Kiosk-Tablet,
  mehr Testfläche. Der Weg
  über die Kamera-App kostet nichts davon.

**Heutiger Ausweg:** 5 Sekunden auf die Uhr drücken und den Token eingeben. Die Reihenfolge
„erst koppeln, dann installieren" steht in `public/station/README.md`.

**Ungeprüft, weil kein Tablet zur Hand war:** Ist die Station bereits in einem Reiter offen,
hängt es vom Browser ab, ob ein aus der Kamera-App geöffneter Link **diesen** Reiter aktualisiert
oder einen zweiten öffnet. Im zweiten Fall koppelt sich der neue Reiter erfolgreich, während der
sichtbare — womöglich angeheftete — Reiter unverändert das alte Bild zeigt: Der Scan wirkt dann
folgenlos, obwohl er funktioniert hat. Der `hashchange`-Zuhörer in `public/station/js/app.js`
greift nur im ersten Fall. Verifiziert ist bislang nur die Änderung des Fragments im selben
Reiter. **Vor einem produktiven Rollout auf einem echten Tablet nachstellen** (Testfall QR-15 in
`docs/testplan.md`); bestätigt sich das Zwei-Reiter-Verhalten, ist die manuelle Token-Eingabe
über die Einstellungen der verlässlichere Weg für eine bereits laufende Station.

---

### OI-46 · Einmal-Kopplungscode statt Token im QR-Bild
**Priorität:** niedrig — bewusst zurückgestellt, siehe Abwägung

Der QR-Code zur Inbetriebnahme enthält den API-Token der Station im Klartext. Wer den Bildschirm
abfotografiert, hat ihn.

**Warum das heute vertretbar ist:** Der Token darf nur die Ressource `station` aufrufen
(`public/api/api.php`), `handleStation()` lässt nur `kiosk` und (seit 1.17.0, OI-101)
`auth_device` zu, und ohne die PIN eines Mitglieds bewirkt er nichts. Er ist nur für Admins lesbar
(`private/handlers/users.php`) und steht im Gerätedialog ohnehin im Klartextfeld — der QR-Code
macht ihn nicht exponierter, als er dort schon ist. Das Modal warnt ausdrücklich.

**Die Alternative:** Der QR enthält nur einen kurzlebigen Einmal-Code (etwa 8 Zeichen, 5 Minuten,
einmal einlösbar), den die Station an einem neuen, unauthentifizierten Endpunkt gegen den echten
Token tauscht. Der Token stünde dann nie in einem Bild.

**Was das kostet:** neue Spalte oder Tabelle samt Migration, ein Endpunkt ohne Authentifizierung,
ein eigenes Rate-Limit, Ablauflogik, Tests — und in der öffentlichen Demo eine zusätzliche
Freischaltung in `private/helpers/demo_mode.php`, also genau an der Stelle, die dort alles trägt.

**Zu entscheiden, falls das je gebaut wird:** Der Aufnahmeweg in der Station
(`tokenFromHash()` in `public/station/js/app.js`) ist bewusst eine einzige Eintrittsstelle. Ein
Kopplungscode kann dieselbe nutzen und muss keine zweite aufmachen.

---

### OI-47 · Gesperrtes Gerät: totes Polling nach fehlgeschlagenem Verbindungsversuch
**Priorität:** niedrig — Bestandsverhalten, seit 1.5.0 über einen weiteren Weg erreichbar

`api()` in `public/station/js/app.js` behandelt 403 und „Device has no name" (409) bewusst anders
als 401: Der Token wird **behalten** und `enterBlocked()` pollt im Minutentakt auf Besserung
(Entscheidung I1). `connect()` setzt bei jedem Fehlschlag jedoch `state.token = null`.

Trifft ein Verbindungsversuch auf ein gesperrtes Gerät, laufen beide Mechanismen gegeneinander:
`enterBlocked()` registriert ein 60-Sekunden-Intervall, das anschließend mit
`Authorization: Bearer null` abfragt und deshalb nie wieder greift, während der Aufrufer den
Einrichtungs-Bildschirm zeigt. Ein Banner-Rest und der Einrichtungs-Bildschirm liegen dabei
übereinander.

**Das ist kein neuer Fehler:** Derselbe Ablauf besteht schon im Kaltstart (`init()`, Zweig mit
`loadToken()`) und in `setupSave`. Seit der Schnellinbetriebnahme ist er zusätzlich über einen
gescannten QR-Code erreichbar.

**Zu entscheiden:** Soll `connect()` den Sperrfall vom Tokenverlust trennen — etwa indem es
`state.token` nur bei 401 verwirft — oder soll `enterBlocked()` bei fehlendem Token gar nicht
erst starten? Gefunden im Codequalitäts-Review zur Schnellinbetriebnahme.

---

### OI-101 · `station` für `auth_device` öffnen (PIN-Anmeldung am Hardware-Terminal)
**Priorität:** erledigt am 2026-09-25 — mit **1.17.0** (`c953f55`) · aufgenommen am 2026-09-25 · **Bezug:** [FI-4](FEATURE-IDEAS.md),
Kiosk-Spec `docs/superpowers/specs/2026-09-04-station-pin-kiosk-design.md` Abschnitt 5
(„später `auth_method: device` für `auth_device`")

**Anlass.** Für das Hardware-Terminal (ESP32-S3, eigenes Repository `mcmaier/EhrenSache_IoT`,
Spezifikation dort in `docs/spezifikation-auth-geraet.md`, Gerätetyp `auth_device`) ist entschieden, dass es beide Vertrauensmodelle bedient: Finger und
Karte über `auto_checkin` (das Gerät bürgt), Mitgliedsnummer + PIN über `station` (der Server
prüft). Das Terminal hat ein Keypad und soll damit auch Mitgliedern ohne Fingerabdruck oder
Karte die Anmeldung erlauben. Bis 1.16.0 nahm `handleStation()` nur Kiosk-Token an
([station.php:27](../private/handlers/station.php), `403 "Kiosk device token required"`).

**Warum nicht lokal am Gerät.** Eine PIN-Prüfung auf dem Gerät hieße, die PIN-Hashes aller
Mitglieder dorthin zu kopieren und das Ergebnis über `auto_checkin` als `device_auth` zu melden
— also als Beleg, für den das Gerät bürgt, obwohl nur eine weitergebbare PIN dahintersteht. Das
vermischt die beiden Vertrauensmodelle, die die Kiosk-Spec (2.1) bewusst trennt. Entschieden:
Der Server prüft die PIN, das Terminal ist dort nur Tastatur und Bildschirm — wie der Kiosk.

**Soll-Verhalten**

| Action | `kiosk` | `auth_device` (neu) |
|---|---|---|
| `GET status` | ja | ja (`totp_enabled` mangels Secret `false`) |
| `GET totp` | ja | `403` |
| `POST identify` | ja | ja |
| `POST checkin` | ja | ja |
| `POST work_*` | ja | `403` (Arbeitszeit am Terminal nicht entschieden) |
| andere Ressourcen | nur `version` | unverändert, insbesondere `auto_checkin` |

- Record wie beim Kiosk: `checkin_source = 'station_pin'`, `source_device` und `location_name`
  = `device_name` ([station.php:292](../private/handlers/station.php)). Die Auswertung braucht
  so keinen Sonderfall.
- Gerätename bleibt Pflicht (`409 "Device has no name"`), Sperren je Mitglied und je
  Gerätekonto wie beim Kiosk, der Schalter `station_pin_enabled` gilt für beide Typen.
- **Keine Schemaänderung:** `station_pin` (`records.checkin_source`) und `auth_device`
  (`users.device_type`) stehen in den ENUMs bereits.

**Umsetzungsskizze**

- [station.php](../private/handlers/station.php), `handleStation()`: Typprüfung auf
  `['kiosk', 'auth_device']` erweitern; für `auth_device` Positivliste `status`, `identify`,
  `checkin`, sonst `403 "Action not available for this device type"`. Die Prüfung muss **vor**
  `stationRequireMember()` liegen — eine gesperrte Action darf keinen PIN-Versuch verbrauchen
  (dieselbe Überlegung wie bei `$knownPostActions`, station.php:78).
- [api.php](../public/api/api.php) Abschnitt 7.1 (Kiosk-Sperre, Zeile 529) bleibt unverändert:
  Sie greift nur bei `device_type = 'kiosk'`, ein `auth_device` behält `auto_checkin`.
- `API.md`, Abschnitt „Station": Gerätetyp `auth_device` und Positivliste ergänzen.
- `tests/suites/station_api.php`: `auth_device` darf `status`/`identify`/`checkin`; `403` auf
  `totp` und `work_*`; Record trägt `station_pin` und den Gerätenamen; `totp_location` bekommt
  weiterhin `403`; ein `403` auf eine gesperrte Action zählt keinen Fehlversuch.

**Abwärtskompatibilität.** Die Firmware erkennt die Unterstützung an
`GET station&action=status` (`200` gegen `403`) und schaltet die PIN-Eingabe sonst ab. Ein
Server ohne diese Änderung bricht das Terminal also nicht.

**Hinweis für Clients.** `401` bedeutet an diesem Endpunkt entweder ein ungültiges Token oder
„Invalid member number or PIN" — unterscheidbar nur an `message`. Das gehört in `API.md` beim
Abschnitt `station` ausdrücklich vermerkt.

**Nicht sicherheitsrelevant** — die Prüfung bleibt auf dem Server, das Gerät bekommt keine
zusätzlichen Rechte außerhalb der Ressource `station`.

**Umgesetzt wie skizziert,** mit einer Ergänzung: `worktime_enabled` steht für ein `auth_device`
in `status` und `identify` immer auf `false` (dort auch `activities: []`) — sonst böte das
Terminal eine Zeiterfassung an, deren Actions es mit `403` beantwortet bekommt. Tests in
`tests/suites/station_api.php` (Abschnitt OI-101), gegengeprüft durch Abschalten der Sperre
und der Zeiterfassungsregel.

---

### OI-123 · Check-in-App: „Termin anlegen“ fehlt in der Stufe „nur Terminplanung“
**Priorität:** erledigt am 2026-10-06 — veröffentlicht mit 1.22.0 (`dca87d1`).
Plus-Knopf im Tab „Termine“ wie unten entschieden, alle vier Punkte umgesetzt; die Meldung nennt
zusätzlich den Acht-Wochen-Horizont der Infotermine. Nebenbei behoben: Die Dialoge der App rollen
auf kurzen Displays selbst, die Seite dahinter steht still. · aufgenommen am 2026-10-06 (Rest aus
[OI-62](#oi-62--feature-schalter-ohne-gemeinsame-prüfstelle), Etappe 2)

Der Knopf „➕ Termin anlegen“ der Check-in-App sitzt im Tab „Anwesenheitsliste“
(`public/checkin/index.html`, `#btnCreateAppointment`). Seit 1.21.0 blendet `initAttendanceList()`
(`public/checkin/js/app.js`) diesen Tab aus, sobald die Anwesenheitserfassung abgeschaltet ist —
der Tab lebt von Erfassungen. Mit ihm verschwindet der Knopf: **Ist nur die Terminplanung an,
können Verwalter in der App keine Termine anlegen**, nur im Dashboard. Der Kommentar an der
Stelle hält das als bewusste Grenze von Etappe 2 fest.

Keine Daten gehen verloren, Server und Rechte sind unberührt — es ist eine Lücke in der
Bedienung, kein Fehler.

**Entschieden (2026-10-06):** Admin und Manager bekommen im Tab „Termine“ oben rechts neben der
Überschrift „🗓️ Kommende Termine“ einen Plus-Knopf, der den bestehenden Termin-Dialog öffnet —
**immer**, sobald die Terminplanung an ist, nicht nur in der Stufe „nur Terminplanung“. Planen
wohnt damit im Tab „Termine“, das spontane Anlegen („jetzt“) bleibt zusätzlich in der
Anwesenheitsliste. Verworfen: „So lassen“ (Verwalter planen auch unterwegs).

Die Startzeit war auch in der Anwesenheitsliste nie eingegrenzt: Der Dialog setzt kein
`min`/`max`, er belegt nur Datum und Uhrzeit mit „jetzt“ vor und meldet nach dem Speichern, wenn
der Termin außerhalb des Fensters liegt. Daran ist nichts zu öffnen.

**Bei der Umsetzung zu beachten:**

- **Tab muss für Verwalter sichtbar bleiben.** `loadResponses()` blendet den Tab aus, solange
  keine kommenden Termine da sind (`tab.hidden = !hasResponses`). Ein Verein ohne geplante Termine
  sähe den Plus-Knopf also nie. Für Admin und Manager bleibt der Tab deshalb stehen, mit leerem
  Hinweis statt Karten. (Konten ohne verknüpftes Mitglied sind kein Fall: Die PWA wird für sie
  künftig ohnehin abgefangen, weil sie ohne Mitglied nicht funktioniert.)
- **Neuer Termin erscheint womöglich nicht in der Liste.** Die Liste zeigt nur Termine, deren
  Terminart einer Gruppe zugeordnet ist, in der der Verwalter selbst Mitglied ist
  (`responsesFetchUpcomingIds()` / `responsesFetchUpcomingInfo()` in
  `private/helpers/responses.php`). Legt er einen Termin für eine fremde Gruppe an, braucht es eine
  Meldung, wo er geblieben ist — nach dem Muster der Anwesenheitsliste in
  `submitAppointmentForm()`. Sonst wiederholt sich „Termin erstellt“ ohne sichtbaren Termin (bis
  1.11.0).
- **Dialog und Speichern hängen an der Anwesenheitsliste.** Abbrechen, Klick daneben und `submit`
  des `#appointmentModal` werden in `initAttendanceList()` gebunden, die bei abgeschalteter
  Anwesenheit vorher zurückkehrt — ohne Umbau speichert der Dialog dort nicht. Die Bindung gehört
  heraus; `submitAppointmentForm()` lädt danach fest die Anwesenheitsliste neu und muss je nach
  Herkunft stattdessen `loadResponses()` aufrufen.
- **Vorbelegung:** Aus dem Tab „Termine“ nicht „jetzt“ vorbelegen — wer dort anlegt, plant für
  später.

**Nicht sicherheitsrelevant.**

---

### OI-124 · Terminänderung lässt vorhandene Rückmeldungen unverändert stehen
**Priorität:** erledigt am 2026-10-06 — auf `feat/oi-124-responses-reset`, unveröffentlicht ·
aufgenommen am 2026-10-06 (Wunsch des Nutzers, Rest aus FI-1 / 1.7.0)

**Umgesetzt** nach Spec `docs/superpowers/specs/2026-10-06-oi-124-rueckmeldungen-zuruecksetzen-design.md`:
Der Server fragt bei geändertem Datum oder Beginn per `409 responses_affected` zurück, der Client
wiederholt mit `reset_responses`. Zurückgesetzt werden nur Zusagen und „unsicher“; Absagen samt
Antrag bleiben. Gilt für Einzeltermin, „dieser und alle folgenden“ und die Check-in-App. Tests:
`responses_reset_unit`, `responses_reset_api`, `responses_reset_frontend`. Der Rest dieses
Abschnitts ist die ursprüngliche Fragestellung.

Wird ein Termin bearbeitet, für den schon Rückmeldungen vorliegen, bleiben sie unverändert
stehen — `PUT appointments` (`private/handlers/appointments.php`) fasst `appointment_responses`
nicht an, das Folgetermin-Bearbeiten der Serien (`seriesHandleUpdateFollowing()`) ebenso wenig.
Eine Zusage für „Dienstag 19 Uhr“ gilt nach einer Verlegung auf Donnerstag stillschweigend
weiter, obwohl das Mitglied dann womöglich gar nicht kann. Die Besetzungsübersicht zeigt eine
Zahl, die niemand mehr bestätigt hat.

**Gewünscht:** Beim Speichern eines Termins mit vorhandenen Rückmeldungen eine Rückfrage, ob
die Rückmeldungen zurückgesetzt werden sollen.

**Zu entscheiden:**

- **Wann fragen?** Nur bei Änderungen, die die Zusage berühren (Datum, Beginn, Ende, evtl.
  Ort), nicht bei Titel oder Beschreibung. Sonst wird die Rückfrage zur Klickhürde.
- **Was zurücksetzen?** Alle Rückmeldungen oder nur Zusagen und „unsicher“? Eine Absage zu einem
  verlegten Termin kann hinfällig sein, ist aber oft weiter richtig.
- **Absagen mit Entschuldigung.** `appointment_responses.exception_id` verweist auf einen
  `exceptions`-Antrag (Spec 2026-09-14). Ein Zurücksetzen muss klären, was aus dem Antrag wird —
  vor allem aus einem schon genehmigten.
- **Serien.** Das Bearbeiten „dieser und folgende“ betrifft viele Termine auf einmal; die
  Rückfrage braucht dort eine Zahl („bei 7 Terminen liegen 43 Rückmeldungen vor“).
- **Wo entscheidet sich das?** Die Rückfrage ist Oberfläche, die Ausführung gehört in den Server
  (ein Parameter am `PUT`, etwa `reset_responses`), damit Dashboard und Check-in-App dasselbe tun.
- **Benachrichtigung.** Ohne [FI-6](FEATURE-IDEAS.md#fi-6--benachrichtigungskanal-e-mail-web-push)
  erfährt niemand, dass er neu antworten soll; der Termin taucht wieder unter „Offene Punkte“
  (FI-17) auf, das ist bis dahin der einzige Hinweis.

**Nicht sicherheitsrelevant.**

### OI-125 · Check-in-App: kommende Termine bearbeiten und löschen
**Priorität:** erledigt am 2026-10-06 — veröffentlicht mit 1.22.0 (`f39d7a8`).
Umgesetzt wie unten entschieden; neu in der API `GET appointments?id=X&dependents=1`. Bewusst offen:
Nach einer Terminverlegung nennt der Tab „Termine“ die Zahl zurückgesetzter Rückmeldungen nicht
(die Anwesenheitsliste schon). · aufgenommen am 2026-10-06 (Folge aus
[OI-123](#oi-123--check-in-app-termin-anlegen-fehlt-in-der-stufe-nur-terminplanung))

Mit OI-123 legen Verwalter Termine im Tab „Termine“ an, können einen falsch angelegten dort aber
weder korrigieren noch löschen. Bearbeiten gibt es nur in der Anwesenheitsliste (Fenster um jetzt,
nur mit Anwesenheit), Löschen gar nicht.

**Entschieden** (Spec `docs/superpowers/specs/2026-10-06-oi-125-pwa-termin-bearbeiten-loeschen-design.md`):
nur Admin/Manager, nur bis Terminbeginn; „Bearbeiten“ in der aufgeklappten Karte, „Löschen“ im
Bearbeiten-Dialog; die Rückfrage nennt die Zahl der Rückmeldungen und Anträge, die mitgelöscht
werden (neu: `GET appointments?id=X&dependents=1`); bei vorhandenen Erfassungen verweist die App aufs
Dashboard; bei Serien nur dieser Termin.

**Nicht sicherheitsrelevant.**

### OI-129 · Kein Rückkanal von Vereinen, die EhrenSache einsetzen
**Priorität:** niedrig · aufgenommen am 2026-10-08 (Frage des Nutzers, nicht entschieden)

Es gibt keinen Weg zu erfahren, ob und wo EhrenSache eingesetzt wird. Ein Verein meldet sich
nur, wenn etwas nicht funktioniert; ein GitHub-Issue ist für einen Vereinsadmin ohne Konto eine
hohe Hürde.

**Bewertet und abgelehnt** (Gespräch vom 2026-10-08):

- **Popup oder automatische Meldung aus der Software an ehrensache.app** — Verantwortlicher nach
  DSGVO ist der Verein; eine selbständige Übertragung müsste er kennen und dokumentieren und
  widerspricht dem Selbstverständnis selbst gehosteter Software. Die CSP (`connect-src 'self'`)
  müsste dafür aufgeweicht werden; ein Fork entfernt es ohnehin.
- **Freiwillige Registrierung** — bei kostenloser Software kaum genutzt, erzeugt aber
  Datenhaltung und Löschpflichten.

**Vorschlag:**

1. **Kontaktformular der Website** (`ehrensache_app/index.php`, Abschnitt `#kontakt`) richtet
   sich heute an Interessenten (Einführung, Lizenz, Anpassungen). Ergänzen: Option „Wir setzen
   EhrenSache ein / Rückmeldung“ im Feld „Interesse“, ein Satz im Einleitungstext, Name für diesen
   Anlass optional; Vorauswahl über einen Parameter wie `?anlass=rueckmeldung`.
2. **Link aus der Software**: „Rückmeldung geben“ für Admins in den Einstellungen, als normaler
   Link auf `https://ehrensache.app/?anlass=rueckmeldung#kontakt` (optional mit
   `utm_source=app`). Kein Datenabfluss vom Server, CSP unverändert. Höchstens ein einmaliger,
   nicht-modaler, dauerhaft ausblendbarer Hinweis — kein Popup.
3. **Vorhandenes Signal auswerten**: Die Anwendung sendet `Referrer-Policy:
   strict-origin-when-cross-origin` (`public/.htaccess`). Ein Klick auf den Schriftzug
   „EhrenSache“ in der Seitenleiste (`public/index.html`) übermittelt die Domain der Installation;
   Umami auf ehrensache.app zeigt sie unter „Referrer“. Lückenhaft (nur bei Klick, kein
   `localhost`, Blocker). Die Domains nicht ungefragt anschreiben oder als Referenz nennen.

**Bewusst offen gelassen:** Update-Prüfung über ehrensache.app statt direkt gegen GitHub, um
aktive Installationen zu zählen — aussagekräftigster, aber heikelster Weg (IP-Adresse,
Offenlegung in `DATENSCHUTZ.md`, eigener Server als Abhängigkeit). Nur als Grundsatzentscheidung.

**Nicht sicherheitsrelevant.**

---

### OI-131 · Stimmen der Terminabstimmung haben keine automatische Löschfrist
**Priorität:** niedrig · aufgenommen am 2026-12-01 (Zweig `feat/terminabstimmung`)

**Befund:** Stimmen (Mitglied, Gruppe, Kreuze, Zeitpunkt) bleiben, bis die Abstimmung gelöscht
wird. `cleanup` kennt Fristen für Anwesenheiten, Arbeitszeiten und Rückmeldungen, aber keine für
Abstimmungen; eine abgeschlossene Abstimmung bleibt sonst unbegrenzt liegen.

**Offen:** Frist in `cleanup` (z. B. nach Ablauf bzw. Abschluss plus N Monate, Einstellung wie
`cleanup_years_records`), Anzeige in *Einstellungen → DSGVO Datenverwaltung*, Test in der
Cleanup-Suite und Satz in `DATENSCHUTZ.md` Abschnitt 13b nachziehen. Bis dahin gilt die Empfehlung
dort: nach dem Abschluss von Hand löschen.

**Nicht sicherheitsrelevant.** Das Restrisiko „Link verrät Mitgliedschaft“ ist eine dokumentierte
Entwurfsentscheidung (Spec `2026-12-01-terminabstimmung-design.md`, Abschnitt 3; Grenze 30
Stimmabgaben je Minute und IP), keine ungepatchte Lücke.

---

### OI-130 · Status „Inaktiv“ der Mitgliedschaftszeiträume wirkte nicht
**Priorität:** erledigt mit 1.23.1 (2026-10-09) · aufgenommen und behoben am 2026-10-08 (Zweig
`fix/aktivzeitraum-status`)

**Befund:** Der Mitglieds-Dialog bietet je Zeitraum „Aktiv“ oder „Inaktiv“, gespeichert in
`membership_dates.status`. Keine Abfrage las die Spalte — jeder Zeitraum wirkte wie ein aktiver.
Ein Zeitraum „ab 01.10. Inaktiv“ machte das Mitglied also ab dem 01.10. *aktiv*, und zwar in
Statistik, Anwesenheitsliste, Kiosk, `auto_checkin`, Rückmeldungen und Kalender-Abo. Daneben
zeigte die Mitgliederliste „Aktiv“, wenn das Mitglied **irgendwann im gewählten Jahr** aktiv war:
Ein Zeitraum, der im September endete, stand bis 31.12. als aktiv da.

**Entschieden (Nutzer, 2026-10-08):** Status auswerten (Variante a, nicht Feld abschaffen).
Aktiv an einem Tag ist, wer `members.active = 1` hat, an dem Tag in keinem inaktiven Zeitraum
liegt und — sofern es aktive Zeiträume gibt — in einem davon (`memberActivityPeriodsSql()` in
`private/helpers/member_activity.php`). „Im Jahr aktiv“ prüft die Tage, an denen sich der Status
ändern kann. Die Mitgliederliste im Dashboard zeigt den Stand **heute** (`is_active_today`), die
Auswahllisten bleiben bei „im Jahr aktiv“ (`is_active_in_period`), damit rückwirkend erfasst werden
kann. Die Kopie der Jahresregel in `members.php` ist entfernt. Wächter:
`tests/suites/member_activity_api.php`, Kiosk-Fall in `station_unit.php`.

**Bestandsdaten:** Wer bisher einen *beendeten* Zeitraum als „Inaktiv“
markiert hat (so tat es auch der Demo-Datengenerator, jetzt korrigiert), meinte „war aktiv von–bis“.
Nach der neuen Regel heißt derselbe Eintrag „war inaktiv von–bis“; hat das Mitglied keinen
weiteren aktiven Zeitraum und steht `members.active` auf 1, gilt es danach wieder als aktiv.
Ist `members.active = 0`, ändert sich nichts. **Entschieden 2026-10-08 (Variante b):** Der
Migrationsschritt 1.23.0 → 1.23.1 (`membershipStatusCheck()` in
`private/helpers/membership_status_check.php`) nennt solche Mitglieder im Update-Assistenten als
Warnung und ändert nichts; der Verein prüft selbst.

**Nicht sicherheitsrelevant.**

---

## Restarbeiten

### OI-4 · Terminbezug: Oberfläche unvollständig
**Priorität:** erledigt am 2026-09-03 (1.2.2 und 1.2.3)

Backend war fertig seit `7e9ec6a`; es fehlte der Zugang in der Oberfläche. Alle drei
Teilpunkte sind geschlossen:

- **Terminfeld im Dashboard-Nachtrag** (1.2.2). Dabei fiel auf, dass `workSessionUpdate()`
  `appointment_id` überhaupt nicht verarbeitete — beim **Bearbeiten** wäre die Auswahl
  stillschweigend verworfen worden. Der Update-Pfad unterscheidet jetzt drei Fälle: Feld
  fehlt (Termin bleibt), Feld gesetzt (Zuordnung), Feld leer (Zuordnung gelöst).
- **Zugang zum Termin-Bericht** (1.2.2). Der Berichtsdialog bietet „Summen nach Termin" als
  CSV und als Druckansicht; ein dritter Knopf war damit nicht mehr nötig.
- **PWA bietet alle Termine des Jahres an** (1.2.3), nicht mehr nur die heutigen. Die
  Beschränkung war die falsche: Vorbereitung findet vor der Veranstaltung statt,
  Nachbereitung danach — genau die Stunden, die der Bericht zeigen soll.

**Die Anwesenheitskopplung ist ersatzlos entfallen** (1.2.3). Der ursprünglich hier notierte
„Datumsschutz trifft die Sache nur ungefähr" hat sich damit erledigt, aber anders als gedacht:
Nicht der Schutz wurde verfeinert, sondern das Geschützte abgeschafft.

Ausschlaggebend war ein Befund, der beim Abwägen auftauchte: `statistics.php` liest `records`
**ohne Rücksicht auf `checkin_source`**. Ein vom Timer erzeugter Eintrag zählte damit voll in
die Anwesenheitsquote und — wegen `arrival_time = NOW()` — auch in die Pünktlichkeit. Wer um
08:00 die Bühne für das Konzert um 19:00 aufbaute, galt als anwesend **und** als elf Stunden
zu früh. Beide Kernauswertungen nahmen Schaden, und zwar zugunsten des Mitglieds.

Der Datumsschutz sollte das verhindern, wehrte aber nur den Vortag ab und ließ den Regelfall
durch: Am Veranstaltungstag wird gearbeitet.

Seither gilt für alle Erfassungswege ein Satz: **Kein Weg der Zeiterfassung erzeugt
Anwesenheit.** Die bisherige Regel — der Timer ja, der Nachtrag nein, und der Timer auch nur
heute — konnte niemand erklären.

**Eingrenzung statt Kopplung** (1.2.3): Tätigkeitsarten lassen sich mit Terminarten
verknüpfen (`activity_type_appointment_types`). Eine leere Zuordnung bedeutet hier **keine
Einschränkung**, anders als bei den Gruppen — die Migration legt deshalb keine Datenzeile an,
und wer die Eingrenzung nicht pflegt, verliert nichts. Zusammen mit der Gruppenbindung
beantwortet das beide Fragen getrennt: die Gruppe **wer** eine Tätigkeit erfassen darf, die
Terminart **wozu** sie passt.

**Nicht bereinigt:** Anwesenheitseinträge mit `checkin_source = 'timer'` aus der Zeit vor
1.2.3 bleiben bestehen und zählen weiter in beide Auswertungen. Ein Teil davon ist korrekt —
das Mitglied war tatsächlich da —, und welcher, lässt sich nachträglich nicht entscheiden.
Löschen wäre ein nicht umkehrbarer Eingriff in erfasste Daten. Die Migration nennt ihre
Anzahl als Warnung im Update-Protokoll.

**Teilweise erledigt am 2026-09-02:** Die Auswahl in der PWA war zusätzlich schlicht leer,
weil sie nur beim Öffnen des Antragsdialogs befüllt wurde, und das Tagesdatum kam aus UTC —
abends ab 22:00 MESZ zeigte sie den Folgetag. Beides behoben (`d7ee191`).

---

### OI-5 · Automatisches Löschen der Auditspur
**Erledigt am 2026-09-04** — siehe [OI-2](#oi-2--löschfrist-für-die-änderungshistorie), dort zusammengefasst.

---

### OI-23 · Der Kettentest bildet den Wizard nach, statt ihn auszuführen
**Priorität:** mittel

`tests/db/verify_migration_chain.php` enthält `runWizardStep3()` — eine Nachbildung von
Schritt 3 aus `public/update/index.php`. Beide Seiten können auseinanderlaufen, und genau das
ist am 2026-09-04 passiert: Der Wizard rendete nach einer erfolgreichen Migration eine leere
Seite, weil `foreach ($chain as $step)` die Nummer des Wizard-Schritts überschrieb. Der
Kettentest lief grün durch, weil seine Nachbildung diese Variable nicht kennt.

Behoben ist der Fehler; die Ursache für sein Übersehen nicht. `tests/suites/update_wizard.php`
prüft seither die Quelle statisch — das fängt dieselbe Fehlerklasse, aber keine andere.

**Zu entscheiden:** Schritt 3 aus dem Wizard in eine eigene Funktion ziehen, die beide Seiten
aufrufen. Preis: Der Wizard ist bewusst eine einzelne, abhängigkeitsfreie Datei, die auch dann
läuft, wenn der Rest der Installation nicht mehr zusammenpasst.

**Nebenbefund, unabhängig davon:** ~~Der Wizard sperrt sich per `.htaccess` aus, **bevor** er
sein Ergebnis rendert.~~ **Erledigt am 2026-09-22**, veröffentlicht mit **1.12.1** (`6d07750`): Die Sperre
steht jetzt hinter `</html>` am Dateiende, weiterhin nur bei `$migrationOk`. Scheitert das
Rendern, bleibt der Assistent offen und das Ergebnis erreichbar. Test in
`tests/suites/update_wizard.php`. Offen bleibt allein die Entscheidung oben.

**Zweiter Nebenbefund, am selben Tag behoben:** `public/update/.htaccess` stand nach jedem
lokalen Update als geändert in `git status`, bei identischem Inhalt. Ursache: Unter Windows mit
`core.autocrlf=true` steht `index.php` mit CRLF im Arbeitsbaum, das Heredoc der Sperre also auch;
das angehängte `"\n"` ergab gemischte Zeilenenden. Git hält unter `autocrlf` nur reines CRLF für
unverändert. Behoben mit zwei Teilen, die nur zusammen wirken: Beide Generatoren (Assistent und
Installer) schreiben reines LF, und `.gitattributes` legt `eol=lf` für beide Sperrdateien fest.
Tests in `tests/suites/htaccess_locks.php`. Der Installer schreibt bewusst einen anderen
Kommentartext als die ausgelieferte Datei („Installation abgeschlossen“); nach einem lokalen
Installerlauf bleibt `public/install/.htaccess` deshalb als geändert stehen. Das ist gewollt.

**Am 2026-09-25 gegen den Code geprüft: unverändert.** `runWizardStep3()` steht weiter in
`tests/db/verify_migration_chain.php` (Zeile 141) und wird dort achtmal aufgerufen; der Wizard
hat seinen Schritt 3 nicht ausgelagert.

---

### OI-22 · Selbstauskunft findet verwaiste Logzeilen nicht
**Priorität:** mittel

`my_data` liest die Änderungshistorie über einen Join auf `work_sessions`
(`private/handlers/my_data.php`). Ist die Sitzung gelöscht, taucht ihre Historie in keiner
Selbstauskunft mehr auf — obwohl der `delete`-Eintrag in `changes` die komplette Sitzung samt
`member_id`, Notiz und Ortsnamen weiterträgt. Für Art. 15 DSGVO ist das eine Lücke.

Mit [OI-2](#oi-2--löschfrist-für-die-änderungshistorie) ist sie zeitlich begrenzt: Nach Ablauf der Auditfrist wird der Eintrag
anonymisiert und enthält nichts Personenbezogenes mehr. Bis dahin bleibt sie offen.

**Zu entscheiden:** Die Zuordnung ginge nur über `member_id` aus dem JSON in `changes` —
`JSON_EXTRACT` in einer Abfrage, die bisher ohne auskommt, für einen Datenbestand, den es in
den meisten Installationen gar nicht gibt.

- *Dafür:* Die Auskunft wäre vollständig, solange der Eintrag Personenbezug hat.
- *Dagegen:* Die Abfrage hinge am inneren Aufbau der Logzeilen. Ändert sich das Format der
  `changes`, liefert die Auskunft still wieder nichts — schlechter als eine bekannte Lücke.

**Alternative:** Die Auditfrist in der Vorgabe kurz halten (steht auf 1 Jahr) und den Punkt
in `DATENSCHUTZ.md` benennen, statt ihn technisch zu lösen. Das ist der aktuelle Stand.

**Am 2026-09-25 gegen den Code geprüft: unverändert.** `my_data.php` liest die Historie
weiterhin über ein `JOIN {$prefix}work_sessions` — ein innerer Join, verwaiste Zeilen fallen
heraus. Kein `JSON_EXTRACT` im Handler.

---

### OI-19 · Fehler eines Exports erscheinen als JSON-Seite
**Priorität:** niedrig

Alle Exporte werden über einen Seitenaufruf geholt — `window.location.href` für den
Download, `window.open` für die Druckansicht. Antwortet der Server mit einem Fehler, ist
diese Antwort die neue Seite: Der Nutzer sieht `{"message":"…"}` im Vollbild oder in einem
neuen Tab, statt einer Meldung in der Oberfläche.

**Gefunden** beim manuellen Test ZR-M9 am 2026-09-03 mit einem Zeitraum über 24 Monate.

**Korrektur vom 2026-09-07.** Hier stand: „`exportMembers`, `exportAppointments` und
`exportRecords` nutzen dasselbe Muster seit jeher." **Das war falsch** — ungeprüft aus dem
Muster der Arbeitszeit-Exporte geschlossen. Die drei nutzen seit ihrer Einführung
`fetch` + Blob, also genau den Weg, der hier als Lösung vorgeschlagen wird.

Damit dreht sich die Bewertung: Betroffen sind allein die Arbeitszeit-Berichte, die über
`window.location.href` und `window.open` gehen. Dass ausgerechnet dieses Muster
funktioniert, während die „bessere" Variante mit `fetch` an einem leeren Auth-Header
scheiterte (OI-24), ist der Grund, warum der Umbau hier ohne Not nichts gewinnt.

**Teilweise entschärft.** Der konkrete Fall ist behoben: `runWorktimeReport()` prüft die
24-Monats-Grenze und das verdrehte Datum vor dem Aufruf und meldet beides als Toast. Die
Rechnung ist gegen die serverseitige geprüft — für zehn Datumspaare einschließlich
Schaltjahr liefern PHP und JavaScript denselben letzten zulässigen Tag. Die Prüfung im
Server bleibt die verbindliche.

**Was offen bleibt:** Läuft die Session ab, während der Berichtsdialog offen steht, erscheint
weiterhin `{"message":"Unauthorized"}` als Seite. Dasselbe gilt für jede von Hand
zusammengesetzte URL. Die drei älteren Exporte sind seit 2026-09-07 nicht mehr betroffen —
sie prüfen den Status und melden über einen Toast (OI-24).

**Ergänzung vom 2026-09-17:** Betroffen ist nicht nur die Arbeitszeit. `openStatisticsReport()`
([statistics.js](../public/js/modules/statistics.js)) öffnet den **Anwesenheitsbericht** ebenfalls
über `window.open` auf die nackte URL — der Punkt oben nennt nur die Arbeitszeit-Berichte und
unterschätzt damit seinen Umfang. Beide sind Druckansichten und führen deshalb in denselben
Fallstrick: Eine `blob:`-URL würde die `<base href="../">` aushöhlen, der Bericht käme ohne
Stylesheet und ohne Vereinslogo. Der Weg bleibt die Vorabprüfung per `fetch` und danach ein
`window.open` auf die echte URL — bewusst zwei Anfragen, jetzt aber für zwei Berichte.

**Lösungsweg:** Eine gemeinsame Funktion, die den Export per `fetch` anfordert, den Status
prüft und erst bei `200` ausliefert. Zwei Fallstricke:

- Der **Download** ließe sich dann aus einem Blob speisen. Das ist der einfache Teil.
- Die **Druckansicht** darf *nicht* aus einem Blob kommen: Die Seite setzt `<base href="../">`,
  damit `css/print.css` und das Vereinslogo laden. Unter einer `blob:`-URL greift diese Basis
  nicht, der Bericht käme ohne Stylesheet und ohne Logo. Hier bliebe nur eine Vorabprüfung
  per `fetch` und danach ein `window.open` auf die echte URL — also bewusst zwei Anfragen.

---

### OI-34 · Kiosk: Bedienbarkeit der Nummern- und PIN-Eingabe
**Priorität:** erledigt am 2026-09-07 — mit **1.4.0** (`04a8f92`); Rückmeldung aus dem ersten Tablet-Test, umgesetzt in `public/station/` (Umschalter „ABC“/„123“ als Taste im Ziffernblock, Hinweis „Nummer darf nicht leer sein“, Mitgliedsnummer im PIN-Bild)

Drei Beobachtungen aus dem Probebetrieb der virtuellen Station (`public/station/`):

- **„ABC"-Taste absetzen.** Im Nummernbild steht der Umschalter auf die Buchstabentastatur
  zwischen „Abbrechen" und „Weiter" und sieht aus wie eine dritte Navigationstaste. Er gehört
  optisch zur Tastatur — abgesetzt von den beiden Aktionen, eher größer, etwa als eigene Taste
  im Ziffernblock.
- **Leere Nummer benennen.** Ein Tipp auf „Weiter" ohne Nummer tut heute nichts
  (`numberNext` bricht still ab). Ein Hinweis „Nummer darf nicht leer sein" gehört ins
  Nummernbild, analog zum Fehlertext unter dem PIN-Block.
- **Nummer im PIN-Bild anzeigen.** Wer „Nummer oder PIN falsch" liest, weiß nicht, ob er sich
  bei der Nummer oder bei der PIN vertippt hat. Die eingegebene Nummer im PIN-Bild als Text
  zu zeigen, verrät nichts Neues (er hat sie selbst eingetippt) und spart den zweiten
  Durchlauf. Die Einheitlichkeit der Fehlermeldung (E12) bleibt unberührt.

**Berührt:** `public/station/index.html`, `public/station/css/style.css`,
`public/station/js/app.js` (`renderNumberPad()`, `numberNext`, `showScreen('pin')`).
Kein Server-Anteil.

---

### OI-35 · PWA: Arbeitszeit korrigieren und nachtragen
**Priorität:** erledigt am 2026-09-08 — mit **1.4.0** (`35e97ba`, `6413f7d`); umgesetzt in `public/checkin/` (Modal mit zwei Einstiegen: „Korrigieren“ am Verlaufseintrag, „Zeit nachtragen“ im Arbeitszeit-Tab)

Der Verlauf-Tab der Check-in-PWA führt Arbeitszeitsitzungen in der Zeitachse mit, aber ohne
jede Aktion: `addWorkSessionToHistory()` rendert Datum, Tätigkeit, Dauer, Notiz und Status —
keinen Knopf. Wer einen Vertipper in Start, Ende oder Notiz bemerkt, muss ans Dashboard. Dort
darf ein einfacher Nutzer seine eigenen abgeschlossenen Sitzungen korrigieren
([worktime.js:211](../public/js/modules/worktime.js), `renderWorktimeActions()`). Die PWA bleibt
hinter dieser Möglichkeit zurück — obwohl sie das Gerät ist, mit dem die Zeit erfasst wurde.

**Serverseitig ist der Weg schon da.** `workSessionUpdate()` lässt den Eigentümer seine eigene
Sitzung ändern und setzt den Status dabei zurück auf `submitted`: Eine Änderung durch das
Mitglied entzieht die Bestätigung und verlangt eine neue Freigabe
([work_sessions.php:767](../private/handlers/work_sessions.php)). Ein „Korrektur-Antrag“ ist
damit kein neuer Datentyp und keine neue Ressource, sondern ein `PUT work_sessions` aus der PWA.
Zu bauen wäre allein die Oberfläche: Knopf am Verlaufseintrag, ein Formular (Tätigkeit, Start,
Ende, Pause, Notiz) und danach ein Neuladen des Verlaufs.

**Zweiter Fall: vergessenes Anstempeln.** Wer den Start ganz vergessen hat, hat keine Sitzung
zu korrigieren, sondern eine anzulegen. Auch dafür ist der Server fertig: `POST work_sessions`
**ohne** `action` legt über `workSessionCreateManual()` eine vollständige Sitzung an — Status
`submitted`, `source = manual`, ohne Ortsnachweis, ohne Rückwirkungsgrenze. Das Dashboard hat
den Dialog dafür („+ Zeit nachtragen“, [index.html:1160](../public/index.html)), die PWA nicht.
Beides gehört in dieselbe Oberfläche: „Korrigieren“ am Verlaufseintrag (`PUT`), „Zeit
nachtragen“ im Arbeitszeit-Tab (`POST`) — ein Formular, zwei Einstiege.

**Vor der Umsetzung zu klären:**

- **Welche Sitzungen dürfen korrigiert werden?** `submitted` und `confirmed` liegen nahe. Bei
  `rejected` ist offen, ob eine Korrektur den Fall wieder öffnen soll oder ob eine Ablehnung
  endgültig bleibt.
- **Laufende Sitzungen bleiben außen vor.** Ein `PUT` auf eine laufende Sitzung antwortet
  **409** („Session is still running“), solange kein `end_time` mitkommt. Wer zu spät
  angestempelt hat, stoppt also zuerst und korrigiert danach. Ein Sonderweg für laufende
  Sitzungen wäre nicht ratsam: Eine zurückverlegte Startzeit kann die Sitzung sofort überfällig
  machen (`worktime_max_session_hours`), der nächste Zugriff kappt sie dann auf Start plus
  Obergrenze — das Mitglied verlöre genau die Zeit, die es nachtragen wollte.
- **Rückwirkende Frist.** Eine Korrektur an einer Sitzung aus dem Vorjahr verändert eine bereits
  abgeschlossene Auswertung und einen womöglich schon eingereichten Verwendungsnachweis. Ob es
  eine Grenze braucht — und ob sie eine Einstellung wird, analog `checkin_tolerance_hours`
  ([OI-21](#oi-21--checkin_tolerance_hours-kennt-nur-ganze-stunden)) —, ist offen.
- **Begründung.** Wer eine bestätigte Zeit ändert, sollte vermutlich sagen warum. Heute gäbe es
  dafür nur das Notizfeld; `work_session_log` hält zwar jede Änderung fest, aber keinen Grund.
- **Berührt [OI-3](#oi-3--vier-augen-prinzip-bei-manager-nachträgen):** Ein Manager, der seine eigene Sitzung über die PWA korrigiert,
  behält `confirmed` — dieselbe Lücke wie beim Nachtrag, nur an einer weiteren Stelle.
- **Voraussetzung [OI-37](#oi-37--ortsnachweis-überlebt-jede-zeitkorrektur):** Eine Zeitkorrektur lässt den Ortsnachweis heute
  unangetastet. Solange das so bleibt, vervielfacht jeder neue Korrekturweg die Zahl falsch
  etikettierter Stunden.

**Berührt:** `public/checkin/index.html`, `public/checkin/js/app.js`
(`addWorkSessionToHistory()`, `loadHistory()`, Arbeitszeit-Tab), `public/checkin/css/style.css`.
Server voraussichtlich unberührt.

---

### OI-36 · PWA-Statistik ohne geleistete Stunden
**Priorität:** erledigt am 2026-09-07 — mit **1.4.0** (`3167fa9`, `719940b`); umgesetzt in `public/checkin/` (Block „Arbeitszeit“ im Statistik-Tab: bestätigte Jahressumme, Fußnote über Eingereichtes und Abgelehntes, Aufschlüsselung nach Tätigkeit)

Der Statistik-Tab der PWA zeigt zwei Karten — Anwesenheitsquote und Terminzahl — und die
Übersicht nach Gruppen. Die seit 1.2.0 erfassten Stunden kommen darin nicht vor. Ein Mitglied,
das seine Arbeitszeit über die PWA erfasst, kann dort seinen Verlauf sehen, aber keine Summe:
„Wie viele Stunden habe ich dieses Jahr geleistet?“ beantwortet die PWA nicht.

**Der Server liefert die Zahlen bereits.** `statistics` kennt den Parameter `include=worktime`
und hängt dann einen eigenen `worktime`-Block an
([statistics.php:153](../private/handlers/statistics.php), `worktimeStatistics()` in
[worktime.php:445](../private/helpers/worktime.php)): Gesamtminuten, Sitzungszahl, Aufteilung
nach Nachweisart und nach Tätigkeit, für einen `user` auf das eigene Mitglied begrenzt.
`loadStatistics()` in der PWA fragt den Parameter schlicht nicht an
([app.js:3080](../public/checkin/js/app.js)) — und auch das Dashboard nutzt den Block nirgends;
es rechnet seine Summen in `updateWorktimeStats()` selbst aus der Sitzungsliste. Bis 1.4.0
hatte der Block keinen Abnehmer im Frontend; seither nutzt ihn die PWA-Statistik.

**Vor der Umsetzung zu klären:**

- **Wann die Karte erscheint.** Nur wenn das Mitglied überhaupt Arbeitszeit erfassen darf —
  dieselbe Bedingung, die der Verlauf schon nutzt (`worktimeActivities.length > 0`). Sonst
  zeigt die Statistik allen anderen dauerhaft „0 h“.
- **Was mit `submitted` passiert.** `worktimeStatistics()` summiert ausschließlich `confirmed`
  mit `end_time` (Testplan AW-2). Wer gestern acht Stunden eingetragen hat und heute „0 h“ liest,
  hält das für einen Fehler. Ein zweiter Wert „davon x h in Freigabe“ wäre die ehrlichere
  Anzeige, verlangt aber eine Erweiterung des Blocks oder einen zweiten Abruf auf
  `work_sessions`.
- **Wie tief die Aufschlüsselung geht.** `by_activity` und `by_proof` liegen bereit; auf einem
  Handybildschirm ist die Frage, ob mehr als eine Summe plus Tätigkeitsliste noch lesbar ist.
- **Getrennt bleiben.** Die Stunden gehören in einen eigenen Block, nicht in die Anwesenheits-
  quote — siehe „Statistik getrennt von Anwesenheit“ unter *Bewusst entschieden*.

**Erledigt vorab:** `include=worktime` war nur über `docs/testplan.md` (AW-2, AW-5) belegt und
ist seit 2026-09-07 in `API.md` dokumentiert (Abschnitt *Statistiken → Arbeitszeit im Ergebnis*).

**Berührt:** `public/checkin/index.html` (Statistik-Tab), `public/checkin/js/app.js`
(`loadStatistics()`, `displayStatistics()`), `public/checkin/css/style.css`.
Server voraussichtlich unberührt.

---

### OI-38 · Die Auditspur ist nirgends zu sehen
**Priorität:** niedrig — vorgemerkt, entstanden bei der Planung von [OI-35](#oi-35--pwa-arbeitszeit-korrigieren-und-nachtragen)

Jede Änderung an einer Arbeitszeitsitzung wird protokolliert: `logSessionChange()` schreibt
Vorher/Nachher-Werte als JSON in `work_session_log.changes`
([worktime.php:409](../private/helpers/worktime.php)). Angezeigt wird das nirgends. Der einzige
Weg heraus ist die Selbstauskunft — `my_data` gibt die eigenen Logzeilen aus
([my_data.php:159](../private/handlers/my_data.php)) —, und die liest niemand zur Freigabe.

**Folge für die Freigabe.** In der Freigabeliste des Dashboards steht ein Eintrag mit Status
„wartet auf Freigabe". Ob das eine frisch nachgetragene Sitzung ist oder eine bestätigte, deren
Zeiten das Mitglied nachträglich verschoben hat, ist daran nicht zu erkennen. Der Manager gibt
also frei, ohne zu wissen, worüber er entscheidet. Seit [OI-35](#oi-35--pwa-arbeitszeit-korrigieren-und-nachtragen) (1.4.0) — Korrigieren und
Nachtragen aus der PWA — ist dieser Fall der Regelfall.

Zwei Teilsignale gibt es bereits: Der Nachweisgrad fällt bei einer Zeitkorrektur auf
„teilbelegt" oder „unbelegt" (seit [OI-37](#oi-37--ortsnachweis-überlebt-jede-zeitkorrektur), 2026-09-08), und `source` unterscheidet
`timer` von `manual`. Beides sagt aber nur, *dass* etwas anders ist, nicht *was*.

**Zu klären:**

- **Wie viel gehört in die Liste?** Ein Vermerk „geändert am … von …" mit ausklappbarem
  Vorher/Nachher wäre das Vollbild; ein Badge „geändert" die kleinste brauchbare Stufe.
- **Wer darf die Spur sehen?** Naheliegend Admin und Manager für alle Sitzungen, das Mitglied
  für die eigenen. Letzteres gibt es über `my_data` bereits, nur nicht in der Oberfläche.
- **Neue Ressource oder Erweiterung?** `work_sessions` könnte die Logzeilen bei `GET` mit `id`
  mitliefern; sauberer wäre `work_session_log` als eigene, lesende Ressource. Die Listenansicht
  darf davon nicht langsamer werden.
- **Begründungsfeld.** Bei der Planung von [OI-35](#oi-35--pwa-arbeitszeit-korrigieren-und-nachtragen) wurde eine Pflichtbegründung für
  Korrekturen bewusst verworfen: In der Notiz verschmutzte sie den Verwendungsnachweis, in der
  Auditspur wäre sie unsichtbar geblieben. Wird die Spur sichtbar, ist ein zusätzlicher
  Schlüssel `reason` im vorhandenen JSON von `changes` der naheliegende Ort — ohne Migration.

**Berührt:** `private/handlers/work_sessions.php`, `public/js/modules/worktime.js`,
`API.md`, `docs/testplan.md`. Kein Schemabedarf.

---

### OI-102 · `auto_checkin` von Geräten: `location_name` bleibt leer
**Priorität:** erledigt am 2026-09-25 — mit **1.17.0** (`10546c4`) · aufgenommen am 2026-09-25

`handleAutoCheckin()` liest für Gerätekonten die Spalte `email` und schreibt sie als
`location_name` in den Record ([auto_checkin.php:535](../private/handlers/auto_checkin.php),
Block „Bei Device: Hole Device-Info aus users Tabelle"). Gerätekonten werden aber ohne E-Mail
angelegt — `createDevice()` fügt nur `device_name`, `role`, `device_type`, Token und Secret ein
([users.php](../private/handlers/users.php), INSERT „Gerät anlegen (OHNE Email, OHNE
Passwort)"). Jeder Check-in über ein `auth_device` trägt damit `location_name = NULL`. Der
Kiosk schreibt an derselben Stelle `device_name`
([station.php:292](../private/handlers/station.php)).

**Vorschlag:** `device_name` lesen statt `email`; Test in `tests/suites/arrival_api.php` oder
`station_api.php`, dass der Record eines `auth_device` den Gerätenamen trägt. Bestandsdaten
bleiben `NULL` — nachträglich befüllen ließe sich höchstens über `source_device`, und auch das
nur, wo es gesetzt wurde.

**Nicht sicherheitsrelevant.**

---

### OI-103 · `auto_checkin` prüft den Aktivstatus des Mitglieds nicht
**Priorität:** erledigt am 2026-09-25 — mit **1.17.0** (`10546c4`, `43b049a`) · aufgenommen am 2026-09-25 · **Bezug:**
[OI-27](#oi-27--membersactive-vs-membership_dates-am-kiosk)

`resolveMemberIdByNumber()` ([utils.php:106](../private/helpers/utils.php)) und der
`member_id`-Zweig in `handleAutoCheckin()`
([auto_checkin.php:291](../private/handlers/auto_checkin.php)) prüfen nur, ob das Mitglied
existiert — weder `members.active` noch `membership_dates`. Der Kiosk prüft seit OI-27 beides
über `getMemberActivityWhere()` ([station.php:253](../private/helpers/station.php)).

**Folge:** Ein ausgetretenes Mitglied, dessen Fingerabdruck oder Karte am Terminal noch
angelernt ist, checkt weiter ein. Der Eintrag taucht in keiner Auswertung auf, liegt aber in
`records`. Dasselbe gilt für Admin und Manager über diesen Endpunkt.

**Vorschlag:** Aktivprüfung wie am Kiosk, Stichtag ist das Datum der `arrival_time`. Die
Antwort sollte für Geräte von „unbekannt" unterscheidbar sein, damit das Terminal die
Zuordnung als verwaist markieren kann — etwa `404` mit `reason: "member_inactive"` neben
`"Member not found"`.

**Vorher zu klären:** Ob Admin und Manager über diesen Endpunkt bewusst auch für inaktive
Mitglieder nachtragen dürfen sollen. Wenn ja, greift die Prüfung nur für `isDevice()`.

**Umgesetzt für Gerätekonten** (`isDevice()`), Stichtag das Datum der `arrival_time`, Antwort
`404 {"message": "Member not active", "reason": "member_inactive"}` — so, wie die Firmware
sie auswertet. **Entschieden am 2026-09-25:** Es bleibt bei der Prüfung nur für Geräte. Admin
und Manager dürfen über `auto_checkin` weiterhin auch für inaktive Mitglieder nachtragen; auch
für `user` wird nicht geprüft. Mit erledigt: `GET members` liefert Geräten ohne `date`/`year`
jetzt nur heute aktive Mitglieder (vorher alle), damit das Terminal verwaiste Zuordnungen
erkennt. Die Regel steht in `memberIsActiveOn()` (`private/helpers/member_activity.php`), die
der Kiosk mitbenutzt.

**Nicht sicherheitsrelevant** im Sinne von `SECURITY.md`: kein Rechtezuwachs, es braucht ein
gültiges Gerätetoken und eine am Gerät angelernte Biometrie. Es geht um Datenqualität.

---

### OI-116 · Migrationsschritt für `subgroup_parents` fehlt
**Priorität:** — · **erledigt mit 1.20.0 (2026-10-02)** · aufgenommen am 2026-10-02 (Zweig
`feat/register-statistik`, Spec `2026-10-02-register-gruppe-besetzung-design.md`, Abschnitt 8)

**Umsetzung:** `private/migrations/1.19.0.php` ruft `subgroupParentMigrate()` auf, Manifest
1.19.0 → 1.20.0. `tests/db/verify_schema_convergence.php` ist damit grün (52/52); gegen die
Hauptdatenbank meldete die Migration die vier Register ohne Gruppe und änderte nichts. Der
Release-Text beginnt mit „Nach dem Update: Register einmal ihren Gruppen zuordnen“.
`DEMO_MIN_SCHEMA` steht auf 1.20.0. Der Text darunter ist der Stand vor der Umsetzung.

Register gehören seit diesem Zweig zu Gruppen; die Zuordnung steht in der neuen Tabelle
`subgroup_parents`. `private/setup/ehrensache_db.sql` legt sie für neue Installationen an, einen
Schritt in `private/migrations/` legt nach der Regel für parallele Sitzungen (`CLAUDE.md`) aber
erst die Release-Sitzung an. **Ohne ihn fehlt bestehenden Installationen die Tabelle**, und jede
Abfrage, die sie liest — Gruppenliste, Statistik, Rückmeldung, Anwesenheitsliste, Speichern eines
Mitglieds —, scheitert mit einem Datenbankfehler.

**Für die Release-Sitzung:** neue Migrationsdatei mit dem nächsten Manifest-Eintrag, die
`subgroupParentMigrate(PDO $pdo, string $prefix)` aus `private/helpers/subgroup_parent.php`
aufruft und deren `log`/`warnings` zurückgibt. Die Funktion

- legt `subgroup_parents` an, falls sie fehlt (`information_schema.TABLES`), und ist wiederholbar;
- **leitet nichts ab** und ergänzt niemanden — jedes bestehende Register steht danach ohne
  Gruppe;
- meldet je Register ohne Gruppe die Warnung „Register <Name> (<ID>) ohne Gruppe -- bitte in der
  Gruppenverwaltung zuordnen.“, die der Update-Assistent anzeigt.

`subgroup_parent.php` hält PHP-8.0-Syntax und steht in der Liste von `tests/suites/update_path_syntax.php`.
Das Changelog nennt bereits, dass Register nach dem Update einmal ihren Gruppen zugeordnet werden
müssen.

**Testdatenbanken:** `php tests/db/apply_subgroup_parent.php` wendet die Funktion auf die
Datenbank aus `private/config/config.php` an (für die Worktree-Kopie `ehrensache_reg` erledigt).
Die Datenbank des Hauptverzeichnisses (laut Spec `ehrensache`) braucht die Tabelle vor dem Merge
nach `dev` — nur mit Freigabe des Nutzers; sonst scheitern dort die Suiten. Bis der Schritt in der Kette steht, ist `tests/db/verify_schema_convergence.php` rot
(drei Fehler: `subgroup_parents` fehlt im migrierten Schema); das ist erwartet und wird mit dem
Schritt grün.

**Nicht sicherheitsrelevant.**

---

### OI-118 · Demo-Generator kennt `subgroup_parents` nicht
**Priorität:** — · **erledigt am 2026-10-02 — veröffentlicht mit 1.20.0** ·
aufgenommen am 2026-10-02

`private/demo/plan.php` legt fünf Register an (Flöte, Klarinette, Trompete, Tenorhorn,
Schlagzeug), ordnet sie aber keiner Gruppe zu. Nach einem Reset hat die Demo damit **keine
Registerstatistik** — genau die Funktion, die sie zeigen soll —, und die Gruppenverwaltung zeigt
alle Register mit dem Hinweis „ohne Gruppe“.

Dazu ein Rückstand beim Leeren: `private/demo/seed.php` löscht die Tabellen aus `DEMO_TABLES`
mit `FOREIGN_KEY_CHECKS = 0`; dabei greift `ON DELETE CASCADE` nicht. `subgroup_parents` steht
nicht in der Liste, also überlebt eine Zuordnung, die ein Besucher angelegt hat, den Reset — und
weil der Plan die Gruppen mit festen IDs neu anlegt, gilt sie danach wieder.

**Erledigt:** `subgroup_parents` steht in `DEMO_TABLES` (vor `member_groups`), der Plan liefert
über `buildSubgroupParents()` je Register seine Gruppen (alle: Aktive und Jugend; die Ehrenmitglieder 9–12
spielen in keinem Register mit, damit ihre Termine nicht in die Registerstatistik zählen), `writePlan()` schreibt sie. Die
Suiten `demo_seed_unit` und `demo_seed_cli` prüfen Zuordnung, Mitgliedschaftsregel, Leerungsliste
und Schreiben. `DEMO_MIN_SCHEMA` (`private/demo/seed.php`) steht seit 1.20.0 auf 1.20.0, dem Schemastand,
der `subgroup_parents` anlegt.

**Nicht sicherheitsrelevant:** Es überleben nur Zuordnungen zwischen Gruppen-IDs, keine Texte.

---

### OI-122 · Migrationsschritt für `member_group_history` fehlt
**Priorität:** hoch · aufgenommen am 2026-10-05 (Zweig `feat/gruppen-zeitraum`, Spec
`2026-10-05-gruppen-zeitraum-design.md`, Abschnitt 3.2)

Die Gruppenzugehörigkeit hat seit diesem Zweig einen Zeitraum: eine Spalte `valid_from` an
`member_group_assignments` und die neue Tabelle `member_group_history`.
`private/setup/ehrensache_db.sql` legt beides für neue Installationen an, einen Schritt in
`private/migrations/` legt nach der Regel für parallele Sitzungen (`CLAUDE.md`) aber erst die
Release-Sitzung an. **Ohne ihn fehlen bestehenden Installationen Spalte und Tabelle**, und jede
Abfrage, die sie liest — Statistik, Rückmeldung, Anwesenheitsliste, Mitgliederdialog, Selbstauskunft,
Speichern eines Mitglieds, Import —, scheitert mit einem Datenbankfehler.

**Für die Release-Sitzung:** neue Migrationsdatei mit dem nächsten Manifest-Eintrag, die
`groupHistoryMigrate(PDO $pdo, string $prefix)` aus `private/helpers/group_history.php`
aufruft und deren `log`/`warnings` zurückgibt. Die Funktion

- fügt `valid_from` hinzu, falls sie fehlt, und legt `member_group_history` an, falls sie fehlt
  (`information_schema`), und ist wiederholbar;
- **verändert keine Daten:** alle bestehenden Zuordnungen behalten `valid_from` NULL, das Verhalten
  ist bis zum ersten Wechsel identisch zu vorher.

`group_history.php` hält PHP-8.0-Syntax und steht in der Liste von
`tests/suites/update_path_syntax.php`. **`DEMO_MIN_SCHEMA`** (`private/demo/seed.php`) ist mit dem
Schritt auf den neuen Schemastand anzuheben. Das Changelog nennt unter „Geändert“, dass die
Gruppen bestehender Mitglieder nachträglich nur noch ab heute gelten, sofern kein früheres Datum
gewählt wird.

**Testdatenbanken:** `php tests/db/apply_group_history.php` wendet die Funktion auf die
Datenbank aus `private/config/config.php` an (für die Worktree-Kopie `ehrensache_zr` erledigt). Die
Datenbank des Hauptverzeichnisses (`ehrensache`) braucht Spalte und Tabelle vor dem Merge nach
`dev` — nur mit Freigabe des Nutzers; sonst scheitern dort die Suiten. Bis der Schritt in der Kette
steht, ist `tests/db/verify_schema_convergence.php` rot (erwartet); mit dem Schritt wird sie grün.
Die Umstellungsfunktion ist durch `tests/suites/group_history_migrate_db.php` abgesichert.

**Nicht sicherheitsrelevant.**

---

### OI-132 · `cleanupDelete()` hält eine vertippte Ressource für schon gelöscht
**Priorität:** niedrig · aufgenommen am 2026-12-04 (bei der Übertragung von `699ad62`, Commits
`6ed0d56` und `ef3cb2b`)

`cleanupDelete()` in `tests/lib/cleanup.php` wertet HTTP 404 als Erfolg — gedacht für einen Satz,
der schon weg ist. `api.php` antwortet aber auch auf eine **unbekannte Ressource** mit 404
(`default:` im Router, „Endpoint not found“). Ein Tippfehler im Ressourcennamen eines
Aufräumschritts bleibt deshalb grün, und der Satz bleibt liegen. Nachgewiesen per Mutationsprobe:
`cleanupDelete('member_groupsX', …)` in `arrival_api.php` — Suite 13/13 grün, eine Testgruppe in
der Datenbank. Eine abgeschaltete Funktion ist nicht betroffen, `requireFeature()` antwortet mit 403.

Betroffen ist jede Suite, die `cleanupDelete()`/`cleanupDeleteEach()` nutzt (derzeit
`appointment_series_api`, `appointment_types_groups_api`, `arrival_api`, `checkin_appointment`,
`record_scope_api`, `report_api`, `station_api`, `subgroup_parent_api`). Heute steht in keiner ein
falscher Name; die Lücke trifft erst den nächsten Tippfehler.

**Vorschlag:** 404 nur als Erfolg werten, wenn die Antwort nicht die Router-Meldung trägt
(`resource` im Body bzw. `message` „Endpoint not found“), oder die Ressource gegen eine feste Liste
prüfen. Danach dieselbe Mutationsprobe: rot, mit Hinweis auf den Namen.

**Nicht sicherheitsrelevant** (nur Testcode).

---

## Sicherheit

> **Was hier stehen darf.** Dieser Abschnitt ist öffentlich. Aufgenommen werden nur
> Schwächen, die bereits privilegierten Zugang voraussetzen, aus dem AGPL-Quellcode ohnehin
> ablesbar sind oder eine bewusst getroffene Abwägung darstellen. **Ungepatchte Lücken, die
> ohne vorherigen Zugang ausnutzbar sind oder eine Rechteausweitung erlauben, gehören nicht
> hierher**, sondern als privates GitHub Security Advisory — und erscheinen erst mit dem Fix
> in dieser Liste. Ablauf in `SECURITY.md`.

### OI-6 · TOTP-Secret im Klartext
**Priorität:** hoch für den Nachweiszweck, mittel für den Betrieb

Risiko R5 aus der Spec. Das Secret der Stationen liegt unverschlüsselt in `users.totp_secret` und
wird in der Geräte-Verwaltung angezeigt ([devices.js:377](../public/js/modules/devices.js) —
Zeilennummer am 2026-09-25 nachgezogen). Wer
Administrator- oder Manager-Zugang hat, kann Codes offline erzeugen und Ortsnachweise fälschen.

Für die Anwesenheitserfassung war das vertretbar. Für einen Förder-Verwendungsnachweis begrenzt
es, was „ortsbelegt" aussagt — das steht so auch in `DATENSCHUTZ.md` Abschnitt 10.7.

**Vorgemerkt als Lösungsweg** (Spec, Abschnitt 13):

- **Selbstregistrierung von Stationen:** Das Gerät erzeugt das Secret selbst und meldet sich
  einmalig an; danach ist es in der Oberfläche nicht mehr lesbar. Einschränkung: TOTP ist
  symmetrisch, der Server muss das Secret kennen. Erreichbar ist einmalige Übertragung,
  verschlüsselte Ablage und kein Rücklesen — nicht: „verlässt das Gerät nie".
- **PWA im Stations-Modus — seit 1.3.0 gebaut** (`public/station/`, Gerätetyp `kiosk`): Der
  Kiosk erhält nur den gültigen Code, nie das Secret; für Kiosks und Auth-Geräte zeigt die
  Geräteverwaltung kein Secret mehr. **Bleibt offen:** die verschlüsselte Ablage in
  `users.totp_secret` für TOTP-Stationen (Schlüssel in `config.php`, Installer und Updater
  schreiben ihn, Umschlüsselung im Update).

---

### OI-7 · Gültigkeitsfenster der TOTP-Codes
**Priorität:** niedrig

Risiko R6. `verify($code, null, 1)` erlaubt ein Zeitfenster Toleranz in beide Richtungen, ein Code
gilt also rund 90 Sekunden — lange genug, um ihn per Screenshot an einen Abwesenden zu schicken.
Toleranz `0` wäre strenger, aber anfällig für Uhrendrift auf dem Mitgliedsgerät.

Bewusst unverändert. Nur dokumentieren, nicht als stärker beschreiben, als es ist.

---

### OI-17 · Keine Content-Security-Policy
**Priorität:** erledigt am 2026-09-29 — Etappe 1 (Anmeldung, Check-in-PWA, Station) mit
**1.17.0** (`c163cd2`), Etappe 2 (Dashboard, öffentliche PHP-Seiten) mit
**1.18.0** (`383a111`); Spec
`docs/superpowers/specs/2026-09-29-csp-dashboard-design.md`

Bis 2026-09-25 lieferte die Anwendung **keine** CSP — weder als Header noch als
`<meta http-equiv>`. Am 2026-09-03 nachgeprüft: keine der neun `.htaccess`-Dateien und kein
`header()`-Aufruf setzte sie. `CLAUDE.md` behauptete das Gegenteil; die Zeile war schlicht falsch
und ist korrigiert. Seit Etappe 1 tragen Anmeldung, Check-in-PWA und Station eine; das Dashboard
weiterhin nicht.

**Warum sie nicht einfach nachgereicht wird.** Die Oberfläche steckt voller Inline-Code, und
jedes Stück davon blockiert eine CSP:

- CSP ohne `'unsafe-inline'` → die Oberfläche funktioniert nicht mehr
- CSP mit `'unsafe-inline'` für `script-src` → gegen XSS praktisch wirkungslos

Die zweite Variante wäre eine Zeile, die in einem Audit gut aussieht und nichts verhindert.
Deshalb bewusst keine CSP, statt einer, die nur so heißt.

**Bestand, am 2026-09-25 über ganz `public/` gezählt.** Frühere Zählungen (95, dann 98
`onclick`) erfassten nur `public/index.html` und unterschätzten den Umfang um mehr als die
Hälfte:

| Befund | Umfang |
|---|---|
| Inline-Handler in `index.html` | 109 (`onclick`, `onchange`, `onmouseover`/`-out`) |
| Inline-Handler in HTML aus JS-Templates | 114 in 12 Modulen unter `public/js/modules/` (records 21, members 16, exceptions 15, appointments 15, responses 11, users 10, devices 10, worktime 6, management 6, import_export 2, ui 1, auth 1; gezählt mit dem Muster `on[a-z]+="`) |
| Check-in-PWA | 4 Handler in `public/checkin/js/app.js` — sie war **nicht** frei davon, wie hier früher stand (Etappe 1: umgestellt) |
| Login | 1 Handler in `public/login.html` (Etappe 1: umgestellt) |
| Station-PWA | 0 Handler, nur externe Scripts |
| Inline-`<script>` | 1 Block in `index.html` (Installationsprüfung am Dateiende) |
| Fremdquelle | `public/checkin/index.html` lud `html5-qrcode` von unpkg.com (Etappe 1: liegt unter `public/js/vendor/`) |
| `window.*`-Exporte, die nur den Handlern dienen | 135 (nach Entfernen von `saveMemberLink` in 1.17.1) |
| `style=`-Attribute | 245, davon 15 mit interpolierten Werten; dazu `<style>`-Blöcke in install, update, `reset_password.php`, `verify_email.php` |

Summe: **223 Inline-Handler in 13 Dateien** (109 in `index.html` + 114 in Modulen). Nicht betroffen sind Zuweisungen über
`element.style.…` (CSSOM, von einer CSP nicht erfasst) und die Druckberichte
(`private/helpers/report.php`, bewusst ohne JavaScript).

**Was stattdessen gesetzt wurde** (`public/.htaccess`, seit 2026-09-03):
`X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`,
`Referrer-Policy: strict-origin-when-cross-origin`.

**Weg zu einer echten CSP** — in zwei Etappen, sonst bricht der Header die Oberfläche:

*Etappe 1 — die kleinen Oberflächen. **Erledigt am 2026-09-25.***

1. **Station-PWA:** eigene `public/station/.htaccess` mit der Richtlinie, sonst nichts umzubauen.
   Der QR-Code entsteht als Inline-SVG im DOM und braucht kein `img-src data:`.
2. **Login:** den Schließen-Knopf des Passwort-vergessen-Dialogs per `addEventListener`
   gebunden. Die Richtlinie steht in `public/.htaccess` im Abschnitt `<Files "login.html">` —
   auf Verzeichnisebene träfe sie das Dashboard mit.
3. **Check-in-PWA:** die vier Handler auf `data-action` plus `data-*`-Argumente und einen
   delegierten Zuhörer am `document` umgestellt (Vorlage für Etappe 2). `html5-qrcode` 2.3.8 liegt
   unter `public/js/vendor/`. Die Richtlinie in `public/checkin/.htaccess` erlaubt zusätzlich
   `img-src data:` für den Pfeil der Auswahlfelder in `css/style.css`.

Die Richtlinie lautet an allen drei Stellen `default-src 'self'; script-src 'self';
style-src 'self' 'unsafe-inline'; img-src 'self'; object-src 'none'; base-uri 'self';
form-action 'self'; frame-ancestors 'none'` (PWA mit `img-src 'self' data:`).
`tests/suites/csp.php` hält fest: kein Inline-Handler, kein Inline-Skript, keine
`javascript:`-URL in den drei Oberflächen, genau eine scharfe Richtlinie je Oberfläche ohne
Aufweichung in `script-src`, keine Richtlinie außerhalb von `<Files "login.html">` in
`public/.htaccess`, und der Server liefert sie tatsächlich aus. Beide Wächter sind mit einer
Mutation gegengeprüft.

Eine Report-Only-Phase gab es nicht: Ein Puppeteer-Durchgang hat jeden umgebauten Knopf
ausgelöst und Verstöße über `securitypolicyviolation` gesammelt — null Funde, und eine
Gegenprobe mit eingeschleustem `onclick` wurde blockiert und gemeldet. Report-Only auf
Vereinsinstallationen hätte ohnehin niemanden erreicht, es gibt keinen Meldeendpunkt.

*Etappe 2 — das Dashboard, Modul für Modul. **Erledigt am 2026-09-29.** Umsetzung und
Abweichungen von diesem Plan stehen in der Spec
`docs/superpowers/specs/2026-09-29-csp-dashboard-design.md`; die Knöpfe laufen über
`registerActions()` in `public/js/modules/actions.js`, ein Puppeteer-Klickdurchgang unter
`tests/browser/` hat jede Sektion ohne Verstoß durchlaufen.*

4. Handler auf Event-Delegation umstellen: `data-action` plus Argumente als `data-*`-Attribute,
   eine zentrale Zuordnung Aktionsname → Funktion. Die Paginierung ist in jedem Modul kopiert —
   ein gemeinsamer Helfer erledigt einen guten Teil der Template-Handler auf einmal.
   Sonderfälle: `this.parentElement` im Toast (`ui.js`), die mehrteiligen Handler im
   Kalender-Popup (`appointments.js`), die Hover-Handler, ein `onsubmit`.
5. Inline-Script aus `index.html` in eine eigene Datei ziehen. Die `window.*`-Exporte können
   danach schrittweise entfallen.
6. Inline-`style` als bewusste Ausnahme behalten (`style-src 'self' 'unsafe-inline'`) —
   Inline-Styles sind das deutlich kleinere Risiko. Die Folge: `safeTypeColor()` bleibt die
   einzige Schranke für das Farbfeld der Terminart (siehe unten und OI-107).

*Für beide Etappen:*

7. Vor dem Scharfschalten jede Sektion im Browser mit gesammelten Verstößen durchgehen, wie in
   Etappe 1 (ein Puppeteer-Durchgang statt Report-Only im Feld). Richtlinie wie in Etappe 1;
   ob das Dashboard `img-src data:` braucht, ist für seine CSS-Dateien zu prüfen.
8. Den Wächter `tests/suites/csp.php` auf `index.html` und `public/js/modules/` ausweiten
   (Liste `$cspSurfaces`); er nimmt reine Kommentarzeilen aus, wertet aber Code-Zeilen mit
   angehängtem Kommentar als Fund (OI-107). Dessen Gegenprobe „Dashboard ohne CSP“ entfällt
   dann. 13 bestehende Zusicherungen in fünf Frontend-Suiten (`arrival`,
   `calendar_attendance`, `filter_chips`, `profile_dashboard`, `subgroups`) prüfen heute
   `onclick`-Strings und sind anzupassen.

**Aufwand, geschätzt am 2026-09-25:** Etappe 1 ist erledigt. Etappe 2 etwa zwei bis drei Tage,
davon den größten Teil für die 114 Template-Handler; dazu ein vollständiger Durchgang durch
`docs/testplan.md`, denn ein vergessener Handler fällt erst beim Klicken auf, nicht in der
Suite. Etappe 2 gehört in eine eigene Spec. OI-107, das vorausgehen sollte, ist mit 1.17.0
erledigt, der abschließende Testcommit kam mit 1.17.1.

**Keine Entwarnung.** Eine CSP ist die zweite Verteidigungslinie, nicht die erste. Ihr Fehlen
ist kein Freibrief für ungeprüfte Ausgabe: Jede neue serverseitig gerenderte HTML-Ansicht
maskiert ihre Werte selbst. Das betrifft insbesondere die geplante Druckansicht der
Arbeitszeitauswertung, in die freie Nutzereingaben aus der PWA fließen — siehe
`docs/superpowers/specs/2026-09-03-zeitraumfilter-druckansicht-design.md`, Abschnitt
„Sicherheit".

**Was dieses Fehlen konkret kostet — Beispiel seit 1.16.0.** Die Farbe einer Terminart ist ein
freies Textfeld und fließt im Dashboard in ein `style`-Attribut (Randakzent der Termin- und
Anwesenheitslisten, OI-94). Ohne CSP ist `safeTypeColor()`
([utils.js](../public/js/modules/utils.js)) die **einzige** Schranke zwischen diesem Feld und dem
Markup — eine einzelne Funktion, die vier vorher verstreute Kopien ersetzt. Wie viel Last darauf
liegt, zeigte [OI-107](#oi-107--zusicherungen-die-ein-kommentar-erfüllt): Der Wächter, der ihren
Einsatz sichern sollte, suchte nur den Funktionsnamen im Dateitext und blieb grün, nachdem die
Prüfung ersatzlos entfernt war. Deshalb hatte OI-107 trotz *mittel* Vorrang; mit 1.17.0 erledigt, der abschließende Testcommit
kam mit 1.17.1.

---

### OI-18 · `session_info` gab Session-ID und CSRF-Token heraus
**Priorität:** erledigt am 2026-09-03 — mit **1.2.1** (`3dc2a5d`)

`GET ?resource=session_info` lieferte jeder angemeldeten Rolle — auch `user` — die
Session-ID im Klartext und das vollständige `$_SESSION`-Array, darin den CSRF-Token,
`user_id`, `email` und interne Rate-Limit-Schlüssel. Die Funktion hieß
`getSessionDebugInfo()` ([auth.php:263](../private/helpers/auth.php)) — ein Debug-Werkzeug,
produktiv geroutet.

**Warum das zählte.** Das Session-Cookie ist `HttpOnly`, JavaScript kommt also nicht daran.
Dieser Endpoint reichte die ID per `fetch()` an genau dieses JavaScript zurück, zusammen mit
dem CSRF-Token. Bei einem XSS war der Unterschied zwischen gesetztem und nicht gesetztem
`HttpOnly` damit aufgehoben: ein Request, und Sitzungsübernahme wie CSRF-Umgehung lagen
zusammen vor.

**Warum es keine eigenständige Lücke war.** Ohne XSS ist die Antwort nicht auslesbar — die
Same-Origin-Policy schützt sie, CORS ist nicht aktiv. Der Fund verstärkte andere Lücken,
öffnete aber keine. Aufgefallen ist er beiläufig bei der Arbeit an OI-17.

**Behoben am 2026-09-03.** Ausgeliefert werden nur noch `role`, `last_activity`,
`time_since_activity` und `remaining_seconds`. `session_id` und `session_data` sind entfernt;
ein Kommentar an der Fundstelle und der Abschnitt „Session-Status" in `API.md` halten fest,
dass sie nicht wieder aufzunehmen sind.

**Fußangel, die bestehen bleibt.** In [public/api/.htaccess](../public/api/.htaccess) liegen
CORS-Zeilen auskommentiert unter der Überschrift „bei Bedarf". `Access-Control-Allow-Origin: *`
allein ist harmlos, weil der Browser dann keine Cookies mitsendet. Wer dort je eine konkrete
Origin zusammen mit `Access-Control-Allow-Credentials: true` einträgt, macht jede
Session-Antwort für diese Origin lesbar. Vor dem Aktivieren zu prüfen, welche Endpoints dann
von fremden Seiten lesbar würden. *Nachtrag 2026-10-08:* Die Zeilen sind mit
[OI-126](#oi-126--api-sendet-access-control-allow-origin--zusammen-mit-allow-credentials-true)
entfernt; an ihrer Stelle steht eine Warnung, CORS dort nicht einzuschalten.

Die Funktion heißt seit demselben Tag `getSessionStatus()`; der alte Name benannte einen
Zweck, den sie nach der Kürzung nicht mehr hat.

**Offen geblieben:** Der Endpoint hat **keinen Aufrufer** im Frontend. Bewusst behalten — die
gekürzte Antwort ist die vorgesehene Grundlage für eine Ablaufwarnung in der Oberfläche.
Kommt sie nicht, ist der Endpoint ersatzlos entfernbar.

---

### OI-25 · Token-erzeugte Sessions
**Priorität:** erledigt am 2026-09-24 — mit **1.14.0** (`797d332`). Der
Token-Zweig in `public/api/api.php` startet keine Session mehr; die Token-Daten stehen nur im
`$_SESSION`-Array des Arbeitsspeichers, ohne gespeicherten Zustand und ohne Cookie. Damit
überlebt eine angemeldete Browser-Sitzung einen Token-Aufruf im selben Browser, und der 401
„Token-created session cannot be used without the token“ kann nicht mehr grundlos auftreten.
Die Schutzrichtung von 1.3.0 bleibt und ist jetzt geprüft: Ein Token erbt keine Rechte einer
fremden Sitzung (`tests/suites/token_session_api.php`). Die in diesem Punkt beschriebene
Fußangel `Bearer null` war bereits mit OI-24 behoben. Nebenbefund behoben: `tests/lib/api.php`
merkte sich das erste statt des letzten `Set-Cookie` und arbeitete nach einer Anmeldung mit
einer verworfenen Sitzungskennung weiter — daran wäre der neue Test fast fälschlich grün
geworden. Der Sperrzweig für `auth_type = token` bleibt für Sitzungen stehen, die eine
ältere Fassung im Browser angelegt hat; der Kommentar dort ist entsprechend richtiggestellt.

`api.php` befüllt bei einem Bearer-Token-Request eine vollwertige PHP-Session. Seit 1.3.0 ist
eine so entstandene Session ohne den Token nicht mehr nutzbar — ein Zugriff allein über das
Session-Cookie liefert `401`. Das schließt die Lücke, dass ein einmal ausgestelltes
Session-Cookie eines Geräte-Tokens den Token selbst überflüssig machte.

*Ursprünglicher Stand, erledigt durch OI-24 und den Fix oben:*

**Fußangel dabei gefunden:** `public/js/modules/api.js::getAuthHeaders()` sendet
`Bearer ${sessionStorage.api_token}` — dieser Schlüssel wird im Dashboard nirgends gesetzt,
der Header lautet also faktisch `Bearer null`. Die Exporte in `import_export.js` scheiterten
dadurch bereits vor 1.3.0 mit `401`, nur unauffällig, weil der Fehler wie ein normaler
Session-Timeout aussah ([OI-19](#oi-19--fehler-eines-exports-erscheinen-als-json-seite)). Einfach einen echten Token in
`sessionStorage.api_token` zu hinterlegen würde das Problem verschieben statt lösen: Die
Dashboard-Session liefe dann über den Token-Zweig und würde als `auth_type = 'token'`
markiert — mit allen Einschränkungen, die seit 1.3.0 für Token-Sessions gelten (siehe oben),
obwohl der Nutzer per Passwort angemeldet ist.

**Zu entscheiden:** Der Token-Zweig in `api.php` darf eine bereits bestehende
Browser-Session nicht überschreiben. Sauberer wäre, `getAuthHeaders()` im Dashboard-Kontext
gar keinen Bearer-Header zu setzen und Exporte über die normale Session laufen zu lassen —
das API-Token ist für Geräte und die PWA gedacht, nicht für das eigene Dashboard.

---

### OI-28 · `RateLimiter::check()` fail-open
**Priorität:** erledigt am 2026-09-17 — mit 1.9.1. Der Durchlass bleibt, die Störung wird
sichtbar. Entschieden im Zuge von [OI-40](#oi-40--rate_limitsexpires_at-wird-nie-geschrieben),
das erst durch dieses Verhalten so lange unbemerkt blieb.

Der DB-gestützte Zweig von `RateLimiter::check()` gibt bei einer `PDOException` `true`
zurück — der Aufruf gilt dann als nicht gesperrt. Für einfaches Rate Limiting ist das
vertretbar (lieber durchlassen als die Anwendung lahmlegen). Für eine Sperre, die
Brute-Force verhindern soll — Login, seit 1.3.0 auch die Kiosk-PIN — bedeutet ein
Datenbank-Hänger dasselbe: keine Sperre, solange die Störung andauert.

**Entschieden am 2026-09-17:** fail-open bleibt, wird aber gemeldet. Drei Wege standen zur
Wahl — Durchlass sichtbar machen, fail-closed, oder nur OI-40 beheben und das Verhalten
lassen. Gewählt ist der erste:

- **fail-closed** hätte einen stillen Sicherheitsausfall gegen einen lauten Betriebsausfall
  getauscht. Für eine Anwendung, die Vereine selbst hosten und bei der niemand nachts ein
  Datenbankproblem behebt, ist das die schlechtere Richtung: Eine hängende Datenbank sperrte
  dann jeden aus, auch den Admin, der sie reparieren will.
- **Nichts tun** hätte den nächsten Auslöser derselben Art wieder unbemerkt durchgehen lassen.
  OI-40 lag jahrelang vor, ohne dass etwas darauf hinwies.

`noteFailure()` hält Zeitpunkt und Fehlernummer in `system_settings` fest
([rate_limiter.php](../private/helpers/rate_limiter.php)); die Systemeinstellungen zeigen im
Tab „System", ob der Schutz arbeitet — grün im Normalfall, gelb mit Zeitpunkt und
Fehlernummer, solange die letzte Störung keine 24 Stunden her ist.

**Bewusst nicht gespeichert wird der Meldungstext.** Er trägt Tabellen- und Spaltennamen und
wäre über `resource=settings` für jeden Admin lesbar; die vollständige Meldung bleibt im
Fehlerprotokoll von PHP. Scheitert auch der Vermerk, fängt ein zweites `catch` das ab — ein
Fehler im Melden darf den Aufrufer nie treffen.

**Offen geblieben:** Die Meldung erreicht nur, wer die Einstellungen öffnet. Ein aktiver Weg
(E-Mail an den Admin) wurde nicht gebaut — er bräuchte eine Entprellung, sonst schickt eine
hängende Datenbank im Minutentakt Post.

---

## Kleinere Funde

### OI-8 · Doppelte `id="scannerContainer"` in der PWA
**Priorität:** erledigt am 2026-09-02 — mit **1.2.1** (`a0bafb2`)

`public/checkin/index.html` enthielt das Element zweimal mit derselben Id. `getElementById`
lieferte nur das erste; das zweite war toter Markup.

**Behoben** beim Zusammenführen von Check-in und Zeiterfassung zum Erfassen-Tab (Branch
`feat/pwa-capture-tab`): Der Scanner steht nun einmal, eine Ebene über den Ansichten, weil beide
Absichten ihn brauchen. Ein Skript über alle `id`-Attribute der Datei bestätigt, dass keine Id
mehr doppelt vorkommt.

---

### OI-9 · `currentUser` ohne `member_id` im Dashboard
**Priorität:** erledigt — geprüft am 2026-09-17, die Lücke besteht nicht mehr

Die Login-Antwort (`resource=login`) liefert `user_id`, `email`, `role` — **kein** `member_id`.
Der Token-Login (`resource=auth`) liefert es. In `worktime.js` war das die Ursache eines Fehlers;
umgangen, weil der Server Nicht-Managern ohnehin nur eigene Sitzungen liefert.

**Gegengeprüft am 2026-09-17: nicht mehr aktuell.** `login()` liefert `member_id` in der
Login-Antwort mit ([auth.php](../private/helpers/auth.php)), und das Frontend wertet es aus
([api.js](../public/js/modules/api.js)). Nachgezogen bereits vor 1.0.0 (Commit `1468a8a`,
2025-12-17) — der Eintrag blieb stehen, obwohl die Sache erledigt war.

---

### OI-10 · Breite Tabelle in der Zeiterfassung
**Priorität:** erledigt am 2026-09-22 — mit **1.12.0** (`fa13bbb`), Wege 1 und 2 kombiniert.
`#worktimeTable` trägt `table-worktime` mit eigener Untergrenze `min-width: 1400px`
(`public/css/components/tables.css`); Beginn, Dauer und Status tragen `cell-nowrap`
(`renderWorkSessions()`). Gemessen mit 25 Zeilen aus dem Demo-Bestand und dem echten CSS: Die
Tabelle braucht ohne jeden Umbruch 1394 px, daher die 1400. Bei 1280 px Fensterbreite sinkt die
mittlere Zeilenhöhe von 124 auf 82 px (höchste Zeile 162 → 85 px), dafür rollt die Tabelle
waagerecht. Ab etwa 1725 px Fensterbreite (Seitenleiste und Innenabstand kosten 325 px) rollt nichts mehr. Der Status kam dazu, weil „wartet auf
Freigabe" ebenfalls umbrach. Test: `tests/suites/worktime_frontend.php`. Damit die Spalte
„Aktionen" auf einem Notebook nicht außerhalb des sichtbaren Bereichs liegt, steht sie per
`position: sticky; right: 0` am rechten Rand fest; im Browser bei 1280 px über den ganzen
Rollweg geprüft. Den Innenabstand rechts daneben deckt ein `::after` ab — ein äußerer
`box-shadow` hätte gereicht, Chrome zeichnet ihn an Tabellenzellen aber nicht. **Bleibt offen:**
Die allgemeine Untergrenze von 600 px für alle übrigen Tabellen ist unverändert und weiterhin
ungeprüft.

Acht Spalten scrollen auf schmalen Fenstern horizontal. Das ist `overflow-x: auto` aus
`.data-table` und verhält sich wie jede andere Tabelle der App — fällt hier nur stärker auf.
Kein Fehler, aber ein Kandidat für Spaltenpriorisierung auf kleinen Bildschirmen.

**Ergänzung 2026-09-09 — der Befund war zu milde.** Beim Aufnehmen der Produktbilder für
die Werbeseite fiel auf, dass die Tabelle nicht erst auf schmalen Fenstern leidet, sondern
schon auf gewöhnlichen Notebook-Auflösungen. `public/css/components/tables.css` setzt für
**jede** Tabelle dieselbe Untergrenze:

```css
table { width: 100%; border-collapse: collapse; min-width: 600px; }
```

600px ist für diese acht Spalten viel zu wenig. Gemessen am Demo-Bestand (admin-Ansicht,
25 Zeilen je Seite):

| Fensterbreite | Platz für die Tabelle | Eigenbedarf der Tabelle | Zeilenhöhe |
|---|---|---|---|
| 1280 px | 970 px | ~1570 px | 108 px |
| 1440 px | 1130 px | ~1570 px | 108 px |
| 1680 px | 1370 px | ~1570 px | 108 px |
| 1920 px | 1610 px | ~1570 px | 83 px |

Die Tabelle braucht rund 1570 px Inhaltsbreite. Weil die Seitenleiste etwa 250 px abzieht,
liefert ein Fenster das erst ab knapp 1900 px. Darunter greift nicht der waagerechte
Rollbalken — der käme erst unter 600 px —, sondern die automatische Tabellenberechnung des
Browsers quetscht die Spalten und bricht den Zellinhalt um. Sichtbare Folgen:

- Datumsangaben brechen mitten im Wert: `2026-` / `09-09` / `10:38` auf drei Zeilen
- Dauerangaben zerfallen: `4:39 h` / `15` / `Min.` / `Pause` auf vier Zeilen
- Zeilen wachsen von 83 px auf 108 px. Bei 25 Einträgen je Seite sind das gut 600 px
  zusätzliche Scrollstrecke ohne jeden Informationsgewinn.

Denkbare Wege (Stand 2026-09-09; mit 1.12.0 für 1 + 2 entschieden):

1. Eine eigene Untergrenze für diese Tabelle (Modifikator-Klasse mit `min-width` um 1550px),
   damit sie unterhalb davon rollt statt umzubrechen. Kleinster Eingriff, löst aber nur das
   Umbrechen — die Tabelle bleibt breit.
2. `white-space: nowrap` auf den Zellen mit Datum und Dauer. Behebt die schlimmsten Brüche,
   ohne die Gesamtbreite anzufassen.
3. Spaltenpriorisierung wie oben schon angedacht: `Nachweis` und `Termin` unter einer
   Schwelle ausblenden oder in die Mitgliedszelle einklappen.

Die Untergrenze von 600px betrifft **alle** Tabellen der Anwendung. Ob andere Ansichten
mit weniger Spalten ebenfalls unter der Schwelle leiden, ist nicht geprüft.

---

### OI-11 · `manager@example.com` ohne verknüpftes Mitglied
**Priorität:** niedrig · Testdaten, nicht Code

Der Manager-Testaccount hat kein `member_id`. Ein Test musste deshalb umgebaut werden. Wer
Manager-Funktionen mit eigenem Mitgliedsbezug testen will, muss das Konto erst verknüpfen.

---

### OI-12 · `mod_expires` lokal nicht geladen
**Priorität:** niedrig · nur Entwicklungsumgebung

Der Block für Bilder-Caching in `public/.htaccess` ist in diesem XAMPP wirkungslos, weil das Modul
auskommentiert ist. Auf Hostern mit `mod_expires` greift er. Deshalb in `<IfModule>` gekapselt —
kein Handlungsbedarf, nur zur Kenntnis.

---

### OI-13 · Versions-Query muss von Hand gepflegt werden
**Priorität:** niedrig · abgesichert

`?v=<version>` an den CSS-Links wird bei jedem Release manuell nachgezogen.
`tests/suites/assets.php` schlägt fehl, wenn es vergessen wird — die Disziplin ist also
abgesichert, aber nicht automatisiert.

---

### OI-14 · Dokumentation liegt unversioniert
**Priorität:** erledigt am 2026-09-02

`docs/` und `CLAUDE.md` waren in `.gitignore` (Commits `82725c8`, `e511a93` vom 2026-04-16),
damit KI-Arbeitsdateien nicht im veröffentlichten AGPL-Release landen. Folge: Spezifikationen,
Umsetzungspläne, Testplan **und diese Datei** existierten nur lokal und wären mit dem
Arbeitsverzeichnis verloren gegangen.

**Entscheidung:** Als Open-Source-Projekt gehört die Doku ins Repository. Versioniert sind
seither `CLAUDE.md`, `docs/OPEN-ITEMS.md`, `docs/testplan.md` und `docs/superpowers/specs/`
— inzwischen außerdem `docs/project_history.md`, `docs/DEMO.md` und `docs/FEATURE-IDEAS.md`.

Weiterhin ignoriert bleiben:

- `docs/superpowers/plans/` — Prozessprotokolle abgeschlossener Arbeit, für Beitragende
  Rauschen. Die Specs erklären das *Warum*, die Pläne nur das *Wie es damals lief*.
  Nebeneffekt: Sie enthalten Testzugangsdaten inline und müssten vor einem Commit bereinigt
  werden.
- `test_credentials.md` — eine Datei dieses Namens im Repo ist ein schlechtes Signal und lädt
  zum Kopieren schwacher Vorgaben ein. Die erwarteten Testrollen stehen ohne Passwörter in
  `docs/testplan.md`.
- `.claude/` und `temporary_screenshots/` — lokale Werkzeug- und Arbeitsdateien.

Der bestehende `export-ignore`-Eintrag in `.gitattributes` wirkt dadurch endlich: Die
Dokumente sind im Repository sichtbar, fehlen aber im ZIP-Download, den ein Verein zur
Installation zieht.

**Offene Folge:** Diese Datei ist damit öffentlich. Für sicherheitsrelevante Einträge gilt
die Grenze im Abschnitt [Sicherheit](#sicherheit) und der Ablauf in `SECURITY.md`.

---

### OI-15 · `mainScreen` wird nie geschlossen
**Priorität:** erledigt am 2026-09-02 — mit **1.2.1** (`1028565`); der Teilbefund zu
`public/index.html` war falsch, siehe Korrektur

`public/checkin/index.html` öffnet in Zeile 70 `<div id="mainScreen">`, schließt es aber nie —
über die ganze Datei bleibt genau ein `<div>` offen. Browser ergänzen das fehlende Tag
stillschweigend am `</body>`, deshalb ist bisher nichts aufgefallen.

Gefunden am 2026-09-02 beim Umbau zum Erfassen-Tab durch eine Zählung der `div`-Tags; die
Differenz bestand schon vor diesem Umbau (nachgeprüft gegen den vorherigen Commit).

**Tatsächliche Ursache — kein Strukturproblem, sondern ein Tippfehler.** In Zeile 353 stand
`</div` ohne schließende spitze Klammer. Der HTML-Parser liest die folgende Zeile als Fortsetzung
desselben Tags und verschluckt sie: aus zwei schließenden Tags wurde eines. Die Einrückung war
die ganze Zeit korrekt, es fehlte ein einzelnes Zeichen.

**Zweiter Fund derselben Art:** In `public/index.html` fehlte das schließende Tag von
`<div class="dashboard">` tatsächlich — ebenfalls unbemerkt, weil der Browser es am `</body>`
ergänzte. Auch dort lagen sämtliche 16 Modals im Dashboard-Container.

**Korrektur (Durchsicht 2026-09-28):** `public/index.html` war vor `1028565` ausgeglichen (409
öffnende, 409 schließende `div`, Kommentare nicht mitgezählt); das Dashboard wurde nach
`</main>` geschlossen. Der Fix hat ein überzähliges `</div>` eingefügt, das bis heute steht
(1.17.1: 484 zu 485). Der Browser ignoriert es. **Entfernt am 2026-09-28**, veröffentlicht mit **1.18.0** (`5ab992a`), samt dem
Kommentar, der die falsche Vorgeschichte festhielt.

**Folge des Fixes:** Die Modals liegen jetzt außerhalb ihrer Bildschirm-Container und sind damit
von deren `display` unabhängig. Das ist richtig so — sie tragen `position: fixed` und werden
ohnehin nur über `.active` sichtbar. Es hatte aber eine Konsequenz, die zuvor der Container
verdeckte: Ein offener Dialog überlebte in der PWA das Abmelden und stünde über dem
Anmeldebildschirm. `handleLogout()` schließt offene Dialoge deshalb jetzt ausdrücklich. Im
Dashboard entfällt das, weil der Abmeldevorgang zu `login.html` navigiert.

Geprüft: Check-in und Station sind ausgeglichen (`index.html` erst seit der Korrektur oben),
alle 16 Dashboard-Modals und
alle 4 PWA-Modals öffnen weiterhin, und das offene Modal verschwindet beim Abmelden.

**Absicherung seit 2026-09-28:** Der Test „Oeffnende und schliessende Container-Tags sind
ausgeglichen“ in `tests/suites/assets.php` prüft `div`, `main`, `section`, `form` und `table` in
den vier ausgelieferten HTML-Dateien. Gegenprobe: Auf dem Stand vor der Korrektur meldet er
„484 geöffnet, 485 geschlossen“.

---

### OI-16 · Zeiterfassung zeigt inaktive Mitglieder zur Auswahl
**Priorität:** erledigt am 2026-09-02 — mit **1.2.1** (`2bd7e0c`)

Die Mitgliederauswahl der Zeiterfassung nahm den Jahres-Cache ungefiltert:

- **Filterleiste** — `fillWorktimeFilters()`, [worktime.js:298](../public/js/modules/worktime.js)
- **Nachtrag-Modal** — `openWorkSessionModal()`, [worktime.js:480](../public/js/modules/worktime.js)

Beide bauen ihre Optionen aus `dataCache.members[currentYear].data`, ohne den
Mitgliedschaftszeitraum zu berücksichtigen. Wer im gewählten Jahr nicht aktiv war, steht
trotzdem zur Wahl — und ein Nachtrag für ein ausgetretenes Mitglied lässt sich anlegen.

**Woran es sich messen lassen muss:** Die Statistik löst das bereits. Sie filtert mit
`allMembers.filter(m => m.is_active_in_period)`
([statistics.js:138](../public/js/modules/statistics.js)). Das Feld liefert der Server
jahresabhängig aus `membership_dates` — es steht im selben Cache, wird in der Zeiterfassung
nur nicht ausgewertet.

**Behoben** mit unterschiedlicher Regel je Ort, weil die beiden Auswahlen Verschiedenes tun:

- **Nachtrag-Modal:** Ausschluss. Für einen Zeitraum ohne Mitgliedschaft soll gar kein
  Eintrag entstehen können.
- **Filterleiste:** Kennzeichnung mit „(inaktiv)", kein Ausschluss. Sie dient dem Sichten
  vorhandener Einträge; geleistete Stunden bleiben ein gültiger Nachweis, auch wenn das
  Mitglied ausgetreten ist. Wären sie nicht auffindbar, fehlten sie in der Auswertung.

Die Anwesenheitsverwaltung blendet Einträge inaktiver Mitglieder sogar ganz aus
([records.js:559](../public/js/modules/records.js)). Für Arbeitszeiten wurde das **bewusst
nicht** übernommen: Stunden dürfen nicht verschwinden, weil jemand den Verein verlässt.

**Fallstrick beim Bearbeiten:** Das Modal setzt `memberSelect.value = session.member_id`.
Fiele das zugeordnete Mitglied aus der Liste, bliebe das Feld leer und das Speichern
verschöbe den Eintrag stillschweigend auf ein anderes Mitglied. Die Sitzung wird deshalb
**vor** dem Aufbau der Auswahl geladen, und ihr Mitglied bleibt enthalten — gekennzeichnet.
Am lebenden Objekt geprüft: neuer Eintrag 73 Optionen, Bearbeiten desselben Formulars 74 mit
korrekter Vorauswahl.

---

### OI-24 · CSV-Export war durch einen leeren Auth-Header blockiert
**Priorität:** erledigt am 2026-09-07 — mit **1.4.0** (`13c52fe`, `a069900`); Import manuell
geprüft, Round-Trip durch die Suite `export_import` bewacht

Der CSV-Export von Terminen, Mitgliedern und Anwesenheiten funktionierte nicht:

- Kalender: heruntergeladene Datei mit einer JSON-Fehlermeldung darin
- Mitglieder und Anwesenheiten: Fehlermeldung in der Oberfläche

**Ursache.** `getAuthHeaders()` baute den Header
`Authorization: Bearer ${sessionStorage.getItem('api_token')}` **unbedingt**. Das Dashboard
legt aber nie einen Token ab — `sessionStorage` hält dort nur `csrf_token` und
`current_user`. Der Header lautete also wörtlich `Bearer null`.

`api.php` startet die Session nur, wenn **kein** Token mitkommt
(`if (!$apiToken) session_start()`). Der Aufruf lief damit in die Token-Prüfung, fand
keinen Nutzer zu `"null"` und endete mit `401 Invalid or inactive API token` — trotz
gültiger Anmeldung. `getAuthHeaders()` wurde ausschließlich von diesen drei Exporten
benutzt; deshalb war sonst nichts betroffen.

**Warum es erst spät auffiel — und warum es vorher funktionierte.** Der Fehler steckt seit
der Einführung des Exports (`8766480`, 2025-12-11) im Code, blieb aber wirkungslos: Apache
verschluckte den `Authorization`-Header, PHP sah ihn nie, `$apiToken` blieb leer und die
Session griff.

Geweckt hat ihn `3d1a30e` (2026-04-16),
*„pass Authorization header through Apache; prevent session shadowing on token auth
(BUG-4)"* — ein in beiden Teilen berechtigter Fix: Ohne das Durchreichen funktioniert
Token-Auth unter Apache nicht, und das `session_unset()` verhindert, dass eine alte
Admin-Session die Rechte eines Token-Nutzers ausweitet. Der Nebeneffekt war, dass
`Bearer null` von da an ankam.

**Warum eine 1.1.3-Installation betroffen sein kann.** Die Version wurde am 2026-04-15
gestempelt und blieb bis zum 2026-09-01 stehen. Der Bruch liegt am **zweiten Tag** dieses
Fensters: Eine 1.1.3 von vor dem 16.04. exportiert einwandfrei, eine von danach nicht — bei
gleicher Versionsnummer.

**Behoben am 2026-09-07.** `getAuthHeaders()` setzt den Header nur noch, wenn ein Token
vorliegt. Die drei Exporte senden zusätzlich `credentials: 'same-origin'`, und der
Termin-Export prüft jetzt `response.ok` — ohne das wurde der Fehlerkörper zum Blob und
landete als `.csv` mit JSON darin auf der Platte.

Abgesichert durch drei Tests: Export über die Session ohne Auth-Header (`api_selftest`),
ein leerer Bearer-Header wird abgewiesen (hält das Server-Verhalten fest), und ein Wächter
in `assets`, der anschlägt, sobald in `api.js` wieder ein Bearer-Header direkt aus
`sessionStorage` gebaut wird. Der Wächter ist gegengeprüft: Mit der alten Fassung von
`api.js` schlägt er fehl.

**Import.** Von dieser Ursache **nicht** betroffen — die Import-Aufrufe nutzen
`credentials: 'same-origin'` und schicken den CSRF-Token im FormData, ohne
`getAuthHeaders()`. Am 2026-09-07 mit je einem Datensatz manuell geprüft: funktioniert.

---

**Der eigentliche Punkt: Export und Import passten nicht zusammen** (behoben am 2026-09-07)

Die Anforderung hinter diesem Eintrag ist der Round-Trip — ein exportiertes CSV soll ohne
Umbau wieder importierbar sein. Zwei Spaltennamen standen dem im Weg:

| Bereich | Export schrieb | Import verlangt |
|---|---|---|
| Termine | `type` | `type_name` |
| Anwesenheiten | `arrival_time` | `arrival_date_time` |

Beide Male wurde die Datei mit „missing required columns" abgewiesen, bevor eine Zeile
gelesen war. **Mitglieder waren immer schon round-trip-fähig**, auch die Gruppen: Der Export
verkettet mit `GROUP_CONCAT(… SEPARATOR '|')`, der Import zerlegt mit `explode('|', …)`.

Die **Reihenfolge** der Spalten spielt keine Rolle und tat es nie — der Import bildet mit
`array_combine($header, $data)` ab und liest nach Namen. Zusatzspalten wie `groups` im
Termin-Export oder `checkin_source` im Anwesenheits-Export werden ignoriert.

**Gelöst durch Angleichung des Exports** an die Namen des Imports; die sind die präziseren
(`type_name` ist auch die Spalte in der Datenbank, `arrival_date_time` sagt, dass Datum und
Uhrzeit darinstehen). Der Import akzeptiert die alten Namen weiter als Zweitnamen, damit
archivierte Dateien einlesbar bleiben.

Abgesichert durch die neue Suite `export_import`: Sie ruft die drei Exporte ab und hält die
Kopfzeile gegen die Pflichtspalten des Imports — rein lesend, ohne Importlauf, weil ein
Test, der Datensätze anlegt, nicht in einen beiläufig gestarteten Durchlauf gehört.
Gegengeprüft: Mit der alten Fassung von `export.php` schlagen genau die zwei betroffenen
Fälle fehl, Mitglieder bleiben grün.

**Terminzuordnung beim Reimport** (gelöst am 2026-09-07)

`importRecords()` ordnete allein über zeitliche Nähe zu und konnte deshalb Probe und
Vorstandssitzung am selben Abend verwechseln.

Der Schlüssel dafür musste nicht erfunden werden — die Anwendung hat ihn: Beim Anlegen weist
`appointments.php` einen Termin **dieser Art** im Toleranzfenster als Konflikt ab, während
zwei verschiedene Arten am selben Abend erlaubt sind. Termin-Identität ist also
**Art + Datum + Startzeit**. Genau die Art fehlte der Zuordnung; sie nutzte nur die Hälfte
des Merkmals, an dem die Anwendung selbst Termine unterscheidet.

`appointment_id` schied aus: beim Umzug in eine andere Installation bedeutungslos.
`appointment_title` ebenfalls — zwei Proben heißen beide „Probe"; ein Titel benennt, er
identifiziert nicht. Er dient nur zum Anlegen.

Der Export führt deshalb zusätzlich `appointment_start_time` und `appointment_type`. Der
Import steigt ab:

1. **Exakt** über Datum + Startzeit + Terminart, wenn die Spalten vorhanden sind
2. **Zeitliche Nähe** wie bisher — für ältere Dateien und Fremdsysteme, die keine zu unseren
   passende Terminart kennen
3. **Anlegen**, nur mit `create_missing_appointments` und nur bei vollständigem Schlüssel

**Verhältnis zu `extract_appointments`** — geklärt, weil beide nach „Termine aus einer
Anwesenheitsdatei" aussehen:

| | `extract_appointments` | Stufe 3 des Record-Imports |
|---|---|---|
| Eingabe | nur `arrival_date_time` | mitgelieferter Schlüssel |
| Verfahren | raten: clustern, runden, Schwellwert ≥ 5 | übernehmen |
| Ergebnis | **Vorschläge, kein Schreibzugriff** | Termin wird angelegt |
| Wofür | Termine sind unbekannt und sollen rekonstruiert werden | Termine sind bekannt und fehlen nur im Ziel |

Sie überschneiden sich nicht, und nur einer der beiden Wege schreibt überhaupt.
`extractAppointments()` enthält kein einziges `INSERT` — ein Test hält das fest, damit die
Arbeitsteilung nicht unbemerkt verwischt.

**Restrisiko, bewusst getragen:** Heißt eine Terminart im Zielsystem anders („Gesamtprobe"
statt „Probe"), greift Stufe 1 nicht und es geht auf Stufe 2 — also auf das bisherige
Verhalten, nicht schlechter. Wird ein Termin nachträglich um Stunden verschoben, findet ihn
weder Stufe 1 noch die Toleranz. Der Schlüssel ist genau so belastbar wie die Regel, mit der
die Anwendung ohnehin arbeitet.

---

### OI-26 · Schema-Guard nur für `checkin_source`
**Priorität:** erledigt am 2026-09-17 — anders als hier beschrieben, siehe unten

Hier stand: `device_type` und `work_sessions.source` bräuchten denselben Guard wie
`checkin_source`, sonst breche ein direktes Einspielen von `ehrensache_db.sql` auf eine
bereits migrierte Datenbank mit einem SQL-Fehler ab.

**Gegengeprüft am 2026-09-17: gegenstandslos.** Für beide Spalten gibt es gar kein `ALTER
TABLE`, das abbrechen könnte — sie stehen vollständig in ihren `CREATE TABLE`-Anweisungen
(`device_type` Z. 129, `work_sessions.source` Z. 526), und die tragen `IF NOT EXISTS`. Der
Eintrag hat einen Guard für einen Fall verlangt, den es nicht gibt.

**Der echte Fund an derselben Stelle.** Der vorhandene Guard prüfte auf `station_pin` (seit
1.2.5), schrieb dann aber eine Enum-Liste **ohne** `exception_request` (seit 1.4.1). Auf einer
Datenbank vor 1.2.5 setzte ein Einspielen des Schemas die Spalte damit auf einen
Zwischenstand, und eine genehmigte Zeitkorrektur konnte ihre Herkunft danach nicht mehr
ablegen.

**Nachgestellt, nicht geschlossen:** In einer Wegwerf-Datenbank mit `checkin_source` im Stand
vor 1.2.5 ergab der alte Guard `…,'timer','station_pin'` ohne `exception_request`, der
korrigierte die volle Liste.

**Behoben am 2026-09-17** (1.9.1): Der Guard fragt jetzt nach dem **jüngsten** Wert und
schreibt den vollen Wertevorrat. Damit gilt die Regel, die vorher nur zufällig stimmte — wer
den Guard beim nächsten neuen Enum-Wert anfasst, muss die Abfrage mitziehen, sonst greift sie
zu früh.

---

### OI-29 · `devices.js` Altlasten
**Priorität:** erledigt am 2026-09-17 — Maskierung am 2026-09-16 mit **1.8.0**, der Rest mit **1.9.1**. Der Fund war größer als hier beschrieben, siehe unten

Mehrere kleine, voneinander unabhängige Funde in `public/js/modules/devices.js`:

- Fünf `getElementById`-Aufrufe ohne zugehöriges Markup: `devicesPagination`,
  `filterDeviceRole`, `filterDeviceStatus`, `filterGroup`, `resetDeviceFilters`.
- `device_name` fließt ungeschützt in `innerHTML`/`onclick` ein — ein Apostroph im Namen
  bricht den generierten `onclick`-Handler des Lösch-Buttons.
- `showDeviceSection(true, page)` ignoriert den übergebenen `page`-Parameter.
- Dieselbe Lücke besteht in der Mitgliederliste: Namen werden ohne `escapeHtml()`
  interpoliert.

**Erledigt in zwei Schritten.**

**2026-09-16:** `device_name` und die Mitgliedsnamen laufen über `escapeHtml()` (`70d6e08`,
`2ee35d6`), abgesichert durch einen Wächter in `tests/suites/assets.php` (`d4890b4`).

**2026-09-17 (1.9.1) — und dabei war der erste Punkt kein Aufräumen, sondern ein Fehler:**
`devicesPagination` hat sehr wohl ein Markup, es heißt nur `devicePagination` (Singular,
[index.html](../public/index.html)). Der Code suchte den Plural, `renderDevicesPagination()`
stieg also immer über `if (!container) return` aus. **Folge: Ab dem 26. Gerät war die Liste
abgeschnitten, und es gab keinen Weg zu den übrigen** — `renderDevices()` schneidet auf
`devicesPerPage = 25` zu. Ein Tippfehler, der Datensätze unerreichbar machte.

Nachgestellt: Mit `devicesPerPage = 1` erscheint die Blätterung, der Sprung auf Seite 2 zeigt
das zweite Gerät. Vorher blieb die Leiste leer.

`filterDeviceRole`, `filterDeviceStatus` und `resetDeviceFilters` haben dagegen wirklich kein
Markup — die Geräteliste hat keine Filterleiste. Die drei Handler sind entfernt; der
Reset-Handler hätte beim Feuern sogar geworfen, weil er ohne Optional Chaining auf `.value`
zugriff. `showDeviceSection()` wertet seinen `page`-Parameter jetzt aus, statt fest die 1 zu
nehmen. `filterGroup` ist ebenfalls nicht mehr in `devices.js`.

Festgehalten in `tests/suites/profile_dashboard_frontend.php`.

---

### OI-30 · `totp_location` ohne Secret aus der Zeit vor 1.3.0
**Priorität:** erledigt am 2026-09-30 — mit **1.19.0**

**Erledigt am 2026-09-30** (`84c546a`, veröffentlicht mit **1.19.0**): Die Typspalte der Geräteliste zeigt „⚠ Kein Secret – nimmt keine Codes an“. Die Angabe `has_totp_secret` gibt es nur für `kiosk` und `auth_device`; für `totp_location` liefert die Liste `totp_secret` selbst (API.md), daran hängt der Hinweis. Keine Serveränderung.

Vor 1.3.0 konnte `clear` ein TOTP-Stationsgerät ohne Secret zurücklassen. Ein solches Gerät
fällt in `resolveTotpLocation()` heute stillschweigend heraus, ohne dass die Geräteliste
darauf hinweist — für den Betrieb unauffällig, aber schwer zu erklären, wenn eine Station
plötzlich keine Codes mehr annimmt.

**Zu tun (optional):** Warnhinweis in der Geräteliste für ein `totp_location`-Gerät ohne
gesetztes Secret. Der Server liefert bereits `has_totp_secret` (`users.php`); es fehlt nur die
Anzeige.

---

### OI-31 · `settings.js` prüft PUT-Ergebnisse nicht
**Priorität:** erledigt am 2026-09-16 — mit **1.9.0** (`a0b421f`); Teilerfolg wird benannt, Feld und Reiter markiert

**Umgesetzt** mit den Untertabs (1.9.0): Die Speicherschleife bricht bei einer Ablehnung nicht
mehr ab, sondern arbeitet die übrigen Schlüssel ab und sammelt die gescheiterten. Der Hinweis
nennt beide Zahlen („2 gespeichert, 1 abgelehnt“), das abgelehnte Feld bekommt `invalid`, sein
Reiter einen roten Punkt, und die Ansicht springt dorthin — mit Tabs läge der Fehler sonst auf
einer Seite, die niemand ansieht.

**Zwischenstand, der hier fehlte:** Die Prüfung auf `result.success` gab es bereits; was fehlte,
war die Behandlung danach. Die Schleife verließ sich stumm mit `return`, nachdem frühere
Schlüssel schon gespeichert waren.

<details>
<summary>Ursprünglicher Befund</summary>

Die Speicherschleife in `settings.js` zählt jeden abgesetzten `PUT`-Request als Erfolg und
meldet am Ende „N gespeichert", ohne die Antwort auszuwerten. Scheitert einer der Requests
(z. B. Validierungsfehler einer einzelnen Einstellung), meldet die Oberfläche trotzdem
Erfolg.

**Zu tun:** Antwort jedes `PUT` prüfen und einen Fehlschlag im Toast von den erfolgreichen
Speicherungen unterscheiden.
</details>

---

### OI-33 · Keine Quellen-Kennzeichnung bei Arbeitszeit-Sitzungen
**Priorität:** erledigt am 2026-09-30 — mit **1.19.0**

**Erledigt am 2026-09-30** (veröffentlicht mit **1.19.0**): Die Dashboard-Ansicht zeigt die Quelle in der Spalte „Nachweis“ (`b1e4c53`); ein Wächter verlangt für jeden ENUM-Wert eine Beschriftung. Der Stundennachweis (`export&type=worktime_member`) führt sie als CSV-Spalte `source` hinter `proof` und in der Druckansicht als „Quelle“ (`94e797b`, Test in `worktime_api.php`). Die Summenberichte je Tätigkeit und Termin haben keine Einzelsitzungen und bleiben ohne Quelle.

Anwesenheits-Datensätze zeigen ihre Quelle als Badge (u. a. „Station (PIN)"), Arbeitszeit-
Sitzungen dagegen nicht: Weder die Dashboard-Ansicht der Zeiterfassung noch der Export
zeigen `source` (`timer`/`manual`/`admin`/`import`/`station`) an. Eine Kiosk-Sitzung ist
bis dahin nur an Start- und Endort (Name der Station) erkennbar, nicht an einem eigenen
Kennzeichen — siehe `DATENSCHUTZ.md` §10.7.

**Zu tun (optional):** Badge oder Spalte für `source` in Zeiterfassungs-Ansicht und -Export.
Bis dahin genügen die Ortsfelder zur Einordnung.

---

### OI-40 · `rate_limits.expires_at` wird nie geschrieben
**Priorität:** erledigt am 2026-09-17 — mit 1.9.1, Spalte entfernt (Migration `1.9.0.php`).
Zusammen mit [OI-28](#oi-28--ratelimitercheck-fail-open) behoben; die Wirkung war schwerer
als der ursprüngliche Eintrag annahm, siehe unten.

`RateLimiter` schreibt beim Zählen nur `identifier`, `action` und `created_at`
([rate_limiter.php:104](../private/helpers/rate_limiter.php)) und rechnet seine Fenster
ausschließlich über `created_at`. Die Spalte `expires_at` ist im Schema aber `NOT NULL` ohne
Vorgabewert. Jede Zeile trägt deshalb das ungültige Nulldatum `0000-00-00 00:00:00`.

Solange MariaDB nicht im strengen Modus läuft, bleibt das folgenlos. Unter
`STRICT_TRANS_TABLES` — auf manchem Hosting die Voreinstellung — scheitert dagegen **jeder**
Schreibvorgang des Limiters.

**Korrektur vom 2026-09-17.** Hier stand: „und damit jeder Anmeldeversuch". **Das war falsch**
— aus der Fehlermeldung geschlossen, ohne den Aufrufer zu lesen. `checkDatabase()` fängt die
`PDOException` und gibt `true` zurück (fail-open, [OI-28](#oi-28--ratelimitercheck-fail-open)).
Die Anmeldung läuft also durch; **aus ist der Limiter**. Auf strengem Hosting fehlen damit seit
jeher der Schutz gegen das Durchprobieren von Passwörtern und die Sperre der Stations-PIN,
ohne einen anderen Hinweis als eine Zeile im Fehlerprotokoll von PHP.

Das dreht die Bewertung: kein Betriebsausfall, sondern ein stiller Ausfall einer
Sicherheitsfunktion — und die beiden Punkte gehören zusammen. Wer nur OI-40 behebt, beseitigt
den heutigen Auslöser, nicht die Klasse.

**Behoben am 2026-09-17** (1.9.1). Die Spalte ist entfernt statt gefüllt, weil sie nirgends
gelesen wird; an die Stelle von `idx_expires` tritt ein Index auf `created_at` (der alte lag
auf einer Spalte, die nur Nulldaten enthielt, und half dem Aufräumen nie).

**Kein Advisory — entschieden am 2026-09-17.** Die Lage erfüllt zwar die Grenze aus
`SECURITY.md` (ohne vorherigen Zugang ausnutzbar), aber ein GHSA warnt nur jemanden, den es
gibt: EhrenSache läuft bislang in praktisch keiner produktiven Installation. Der Punkt steht
im Changelog unter „Sicherheit" und hier in voller Länge — das ist die Offenlegung, die der
Sache angemessen ist. **Bei späterer Verbreitung gilt die Abwägung neu:** Derselbe Fund wäre
mit Vereinen im Feld advisory-würdig, gerade weil Betroffene ihn nicht selbst erkennen
können.

**Nachgestellt, nicht nur gelesen:** `tests/db/verify_rate_limiter_strict.php` fährt den
Limiter gegen eine Verbindung mit `STRICT_TRANS_TABLES`. Gegen den Stand vor der Migration
lässt er dort viermal durch, wo er beim vierten Mal sperren müsste — Fehler 1364. Nicht Teil
von `tests/run.php`, weil die Datei den SQL-Modus der Verbindung umstellt.

---

### OI-41 · `checkin_appointment` ist am selben Tag nicht wiederholbar
**Priorität:** erledigt mit **1.2.4** (`e695f08`) — geprüft am 2026-09-17, die Suite räumt ab

Die Suite legt ihre Termine mit festen Uhrzeiten am aktuellen Tag an („Nachtrag-Termin" 07:00,
„Frueher Check-in" 04:00, „Spaeter zugeordnet" 13:00 …) und räumt sie nicht wieder ab. Beim
zweiten Lauf am selben Tag liegen zwei gleichartige Termine im Toleranzfenster, die Automatik
trifft den älteren, und der Test „Check-in trifft einen Termin im Toleranzfenster" meldet rot,
obwohl nichts kaputt ist.

Am 2026-09-09 hinterließen zwei Läufe zwölf solcher Termine. Aufgeräumt über den Titelanhang,
den die Suite vergibt: Titel mit einem angehängten 13-stelligen Hex-Wert.

**Erledigt — die erste Variante.** `tests/suites/checkin_appointment.php` schließt mit einem
Aufräumtest, der Termine, Terminarten und Gruppen in dieser Reihenfolge entfernt und den ersten
angelegten Termin als Stichprobe gegenprüft; die `records` der Check-ins fallen per
`ON DELETE CASCADE` mit ihren Terminen. Wie bei OI-9 stand der Eintrag hier noch, obwohl die
Sache getan war.

Dieselbe Familie wie die Stationssperre in `station_api`, dort am 2026-09-09 behoben: Der Test
„identify mit falscher PIN" schickte eine **feste** unbekannte Mitgliedsnummer
(`'gibt-es-nicht'`). Die Sperre zählt Fehlversuche auch für unbekannte Nummern — absichtlich,
damit sich Nummern nicht durchprobieren lassen —, also sammelte diese eine Zeichenkette über
Läufe hinweg an und der sechste Lauf binnen 15 Minuten bekam `423` statt `401`. Die Nummer
trägt jetzt ein `uniqid()`, wie alles andere in der Suite auch. Sieben Läufe hintereinander
sind seither grün.

---

### OI-109 · „Keine Antwort“ unterscheidet nicht, wer gar nicht antworten kann
**Priorität:** erledigt am 2026-09-28 · aufgenommen am 2026-09-25 (Beobachtung aus dem manuellen Test) ·
mit **1.17.0**, Spec `docs/superpowers/specs/2026-09-28-rueckmeldung-ohne-zugang-design.md`

Selbst zurückmelden kann nur ein Mitglied mit Benutzerkonto — also ein `users`-Satz mit dieser
`member_id`, `account_status = 'active'` und `is_active = 1`. Für alle anderen trägt die
Verwaltung ein: Admin und Manager setzen die Rückmeldung jedes Mitglieds über
`?member_id=<id>` (`responsesResolveTarget()`,
[appointment_responses.php](../private/handlers/appointment_responses.php)), in der Oberfläche
über das Schloss im Rückmeldungs-Dialog ([OI-63](#oi-63--rückmeldung-für-andere-kein-schutzschritt-keine-spur)).
Die Funktion fehlt also nicht.

**Was fehlt, ist die Unterscheidung in der Anzeige.** „Keine Antwort“ bzw. „ohne Antwort“ zählt
zwei verschiedene Fälle zusammen:

- das Mitglied *könnte* antworten und hat es nicht getan — Nachhaken lohnt;
- das Mitglied *kann* nicht antworten, weil es keinen Zugang hat — hier hilft nur, dass die
  Verwaltung selbst einträgt.

In einem Verein mit vielen Mitgliedern ohne Konto wird die Zahl damit zum Rauschen: Zwölf offene
Rückmeldungen, von denen acht niemand abgeben kann, sehen aus wie zwölf säumige Mitglieder.

**Betroffene Stellen:** Ampel-Chips und Zusammenfassung in der Terminliste und im Dialog sowie
der Filter „Keine Antwort (n)“ ([responses.js](../public/js/modules/responses.js)) und der
Druckbericht (`keine Antwort {$s['open']}` in `appointment_responses.php`). Die Check-in-App ist
**nicht** betroffen: Sie holt Rückmeldungen auch für Verwalter nur in der Mitgliedssicht
(`upcoming=1`).

**Nicht betroffen:** die Zuverlässigkeit. `reliabilityOutcome()`
([punctuality.php](../private/helpers/punctuality.php)) wertet eine fehlende Rückmeldung nicht
als Versäumnis, nur Absage, Antrag und Anwesenheit. Ein Mitglied ohne Konto verliert dort nichts.

**Vorschlag:**

- Die Antwort von `appointment_responses` liefert je Mitglied ein `has_account` (EXISTS auf
  `users` mit den Bedingungen oben), nur für Admin und Manager.
- Offene Zeilen ohne Zugang tragen ein dezentes Kennzeichen mit Tooltip, etwa „Kein Zugang –
  Rückmeldung nur durch die Verwaltung“.
- Optional die Zusammenfassung aufteilen: „keine Antwort 12 (davon 8 ohne Zugang)“.

**Umgesetzt** als `has_access` (nicht `has_account`: ein eingeladenes oder gesperrtes Konto ist ein
Konto, aber kein Zugang) und `summary.open_without_access`, beide nur in der Verwaltersicht.
Umfang: Rückmeldungs-Dialog (Kennzeichen „kein Zugang“, Filterknopf „Keine Antwort (12, davon 8
ohne Zugang)“) und Druckbericht. Die Ampel-Chips der Terminliste bleiben ohne.

**Bewusst nicht:** keine eigene Kategorie in der Zuverlässigkeit, keine eigene Filterleiste.
`API.md` ist nachgezogen; der Lesepfad bleibt nach
[OI-100](#oi-100--api-abgleich-schreibpfade-und-fünf-lesepfade-nicht-bewacht) unbewacht.

**Geklärt:** Ein Konto im Zustand `pending` trägt das Mitglied nur in `pending_member_id`
(`member_id` wird erst bei der Aktivierung gesetzt) und zählt damit als ohne Zugang.

**Nicht sicherheitsrelevant.**

---

### OI-114 · Statistik zählte Termine vor Eintritt und nach Austritt
**Priorität:** erledigt am 2026-10-02 — veröffentlicht mit 1.20.0 ·
gefunden am 2026-10-01 (beim Entwurf zu [OI-70](#oi-70--statistik-nach-untergruppe-rechnet-nicht))

Die Statistik prüfte die Aktivität eines Mitglieds mit `getMemberActivityWhereYear()`:
„irgendwann im Jahr aktiv“. Anwesenheitsliste, Kalender und Rückmeldung prüfen dagegen am
Termindatum. Wer unterm Jahr ein- oder austrat, bekam deshalb jeden Termin außerhalb seines
Mitgliedschaftszeitraums als unentschuldigt angerechnet.

**Beleg (Testdatenbank):** Mitglied #6, Eintritt 01.12.2025 — die Statistik 2025 rechnete mit
20 Terminen statt 5 und kam bei einer Anwesenheit auf eine Quote von 5 % statt 20 %. Betroffen waren Quote, Kopfzahlen,
Pünktlichkeit (Messabdeckung), Zuverlässigkeit und die Einzeltermine des Anwesenheitsberichts —
jede Stelle mit einer eigenen Kopie derselben Joins.

**Behoben** (Spec `2026-10-01-register-statistik-besetzung-design.md`, Abschnitt 3): Alle
Statistikabfragen und `attendanceExpectedMemberIds()` lesen aus einer gemeinsamen Soll-Menge
(`private/helpers/expected_pairs.php`, `fdfabb5`, `332d8a6`), die die Aktivität am Termindatum
prüft. Die Einzeltermine des Berichts folgen (`ffb3b3b`). Dabei mitbehoben (`6afc6aa`): Die
Kopfzahl „Termine“ beachtete den Mitgliedsfilter nicht und zählte mit `member_id` — also für jede
Rolle `user` — alle Termine des Bereichs, bei einem Admin ohne Gruppenfilter die des ganzen
Vereins. Die Gleichheitsprüfung `tests/db/verify_statistics_parity.php` vergleicht vor und nach
dem Umbau: Abweichungen nur bei Mitgliedern mit Ein- oder Austritt im Jahr und den Zahlen, in
denen sie stecken, sowie bei den neuen Untergruppen-Tabellen.

**Bewusst unverändert:** Auswahllisten (`members.php`, `attendance_list.php`) und die Kopfzahl
„Mitglieder“ bleiben bei „im Jahr aktiv“ — dort ist das die richtige Frage.

**Nicht sicherheitsrelevant.**

---

### OI-115 · Gruppenzugehörigkeit ohne Zeitachse
**Priorität:** — · **erledigt am 2026-10-05 — unveröffentlicht (Zweig `feat/gruppen-zeitraum`)** ·
aufgenommen am 2026-10-02 (Spec `2026-10-01-register-statistik-besetzung-design.md`, Abschnitt 4.5)

**Umsetzung:** Spec `docs/superpowers/specs/2026-10-05-gruppen-zeitraum-design.md`. Der heutige
Stand bleibt in `member_group_assignments` (neue Spalte `valid_from`, NULL = von Anfang an),
beendete Zuordnungen stehen in der neuen Tabelle `member_group_history`. Alle Schreibwege
(Mitgliederdialog, `POST`/`PUT members`, CSV-Import) laufen über `groupsApplyChange()` in
`private/helpers/group_history.php`; gelesen wird über `groupAssignmentsSql()` und
`groupAssignmentActiveOn()` mit Stichtag Termindatum — in der gemeinsamen Soll-Menge, in Rückmeldung,
Anwesenheitsliste und Abschnittsgliederung. Gepflegt wird nur über „Änderung gilt ab“ (nicht in
der Zukunft); der Verlauf ist nicht bearbeitbar. Folge für die Bedienung: Wer ein bestehendes
Mitglied nachträglich einer Gruppe zuordnet, wählt für vergangene Termine ein früheres Datum,
sonst gilt die Gruppe ab heute. Offen bleibt der Migrationsschritt:
[OI-122](#oi-122--migrationsschritt-für-member_group_history-fehlt). Der Text darunter ist der
Stand vor der Umsetzung.

`member_group_assignments` kennt keinen Zeitraum. Wer im Juni von Klarinette zu Saxophon wechselt
oder von „Jugend“ zu „Aktive“, zählt in der Statistik das ganze Jahr in der neuen Gruppe und gar
nicht mehr in der alten — auch rückwirkend für Jahre, in denen er noch in der alten stand. Das
betrifft alle Gruppen, nicht nur Register, und ebenso Anwesenheitsliste, Kalender und
Rückmeldung vergangener Termine: Erwartet ist, wer **heute** in der Gruppe steht und am
Termindatum aktiv war.

Seit [OI-114](#oi-114--statistik-zählte-termine-vor-eintritt-und-nach-austritt) gilt die
Aktivität je Termindatum; für die Gruppenzugehörigkeit fehlt das Gegenstück.

**Lösung, falls gewünscht:** Zeiträume an `member_group_assignments` (Migration), ausgewertet in
der gemeinsamen Soll-Menge (`expected_pairs.php`) — dort an einer Stelle, nicht in jeder Abfrage.
Offen wäre dann die Pflege: Wer trägt den Wechsel mit Datum ein, und was zeigt die
Mitgliederverwaltung? Bewusst nicht Teil von OI-70.

**Nicht sicherheitsrelevant.**

---

### OI-117 · Check-in-App: Registerzeilen erst hinter „Wer hat geantwortet?“
**Priorität:** niedrig · aufgenommen am 2026-10-02 (Zweig `feat/register-statistik`) ·
**Entscheidung des Nutzers vom 2026-10-02: so belassen** — die Registerzeilen bleiben im Bereich „Wer hat geantwortet?“.

In der Check-in-App stehen die zugeklappten Registerabschnitte mit Balken innerhalb des
bestehenden Aufklappbereichs „Wer hat geantwortet?“ der Terminkarte. Ein Verwalter, der vor
einem Auftritt nur die Besetzung sehen will, tippt damit einmal mehr als im Dashboard: Karte
aufklappen, „Wer hat geantwortet?“ öffnen, dann erst die Abschnitte. So gebaut, damit die Karte
kompakt bleibt und keine zweite Aufklappstelle neben der vorhandenen entsteht.

**Falls es stört:** die Kopfzeilen der Abschnitte (Name, Balken, Zahlen) für Verwalter direkt
unter dem Gesamtbalken der Karte zeigen und nur die Namen hinter „Wer hat geantwortet?“ lassen.
Vorher die Praxis abwarten.

**Nicht sicherheitsrelevant.**

---

### OI-119 · CSV-Import zeigt die Folgen der Mitgliedschaftsregel nicht an
**Priorität:** erledigt am 2026-10-02 — veröffentlicht mit 1.20.0 · aufgenommen am 2026-10-02

Der Mitgliederimport wendet die Mitgliedschaftsregel für Register an und liefert `added_groups`
und `group_warnings` in der Antwort (siehe `API.md`, „Import“). Die Oberfläche
(`public/js/modules/import_export.js`) zeigt aber nur neue, aktualisierte und fehlerhafte Zeilen
an. Ein Admin erfährt also nicht, dass der Import Mitglieder einer Gruppe hinzugefügt hat oder
dass ein Mitglied in keiner der Gruppen seines Registers steht. Mitgliederdialog und
Gruppendialog zeigen beides als Hinweis (Spec `2026-10-02-register-gruppe-besetzung-design.md`,
Abschnitt 4.3, verlangt das für alle Wege).

**Zu tun:** im Ergebnis des Mitgliederimports zwei Zeilen „n Mitglied(er) zusätzlich einer Gruppe
zugeordnet“ und „n Mitglied(er) in keiner Gruppe ihres Registers“, Namen über den Gruppen-Cache.

**Umgesetzt:** `displayImportResult()` hängt `importGroupSummaryHtml()` an. Den Mitgliedsnamen liefert der Server je Eintrag als `member_name` (nur beim Import); die Gruppennamen kommen aus dem Cache, gesichert in `importNameLookup()` vor der Invalidierung. Ist der Gruppen-Cache nicht geladen, erscheint „Gruppe #ID“. Wächter in `tests/suites/subgroup_parent_frontend.php`.

**Nicht sicherheitsrelevant.**

---

### OI-120 · Das Dashboard lädt rund 45 Einzeldateien
**Priorität:** erledigt am 2026-10-06 — mit **1.21.0** (Version im Pfad), **1.22.0** (CSS-Bündel)
und **1.22.1** (Kompression); auf der Demo nachgemessen (Abschnitte unten). JS-Bündeln bleibt
bewusst offen, weil es einen Build-Schritt verlangt · zuvor mittel (bis 2026-10-05 niedrig) ·
aufgenommen am 2026-10-02 (Demo nach dem Update auf 1.20.0)

**Stand 2026-10-06:** Weg 2 als **Version im Pfad** mit 1.21.0 veröffentlicht (Spec
`docs/superpowers/specs/2026-10-05-version-im-pfad-design.md`). Auf der Demo nachgemessen: Beim
erneuten Aufruf kommen 0 von 51 CSS/JS-Dateien des Dashboards und 0 von 5 der Anmeldeseite vom
Server. Dashboard und Anmeldeseite laden CSS und JS über `css/v<Version>/…` bzw.
`js/v<Version>/…`, diese Antworten sind `immutable`. Wiederkehrende Nutzer fragen keine Datei mehr
nach. **Offen bleibt der Erstbesuch** (und der erste Aufruf nach einem Update): Er lädt weiter alle
Dateien einzeln — dafür bliebe Weg 1 (Bündeln).

**CSS-Bündel (veröffentlicht mit 1.22.0):** Dashboard und Anmeldeseite laden ihr CSS als eine
Antwort (`public/css/bundle.php`, Spec `docs/superpowers/specs/2026-10-06-css-buendel-design.md`)
— beim Erstbesuch 21 bzw. 2 Anfragen weniger, keine serielle `@import`-Stufe mehr.

**Messung Erstbesuch auf der Demo (2026-10-06, 1.22.0, „DNS only“, HTTP/1.1, frisches Profil,
Cache aus, je 3 Läufe, ohne Anmeldung — das Dashboard lädt alle Module vor der Umleitung):**

| | ohne Drosselung | „Fast 4G“ (150 ms, ~1,4 Mbit/s) |
|---|---|---|
| Anmeldeseite: CSS fertig / JS fertig | 0,19–0,21 s / 0,26–0,28 s | 0,52–0,54 s / 0,67–0,69 s |
| Dashboard: CSS + JS fertig | 0,59–0,63 s | 6,2–6,96 s |

- Das Bündel kommt auf dem Hoster an: genau eine CSS-Anfrage je Seite, ohne `@import`,
  `immutable`, Serverzeit 33–40 ms (die 1-s-Hänger der API-Abrufe, OI-121, trafen es nicht).
- Das Dashboard überträgt rund 870 KB (743 KB JS in 31 Dateien, 127 KB CSS) — **unkomprimiert**.
  Der Hoster komprimiert keine Antwort, auch HTML und API nicht; der Abschnitt `mod_deflate` in
  `public/.htaccess` ist seit dem Anfang auskommentiert. Bei „Fast 4G“ sind ~870 KB allein rund
  5 s Übertragung; JS-Anfragen warten bis 3,6 s auf eine freie Verbindung, weil die Leitung voll
  ist, nicht weil es zu viele Anfragen sind. Die Serverzeit je Datei liegt bei 33–51 ms
  (ungedrosselt).
- **Folgerung:** JS-Bündeln brächte geschätzt unter 1 s (weniger Runden), verlangt aber einen
  Build-Schritt — **nicht empfohlen**. Kompression (gzip) bringt CSS+JS von ~870 KB auf ~210 KB
  (lokal gemessen: JS 699 → 177 KB, CSS-Bündel 129 → 30 KB), also geschätzt 3–4 s bei
  „Fast 4G“, ohne Build-Schritt. Nächster Schritt wäre `mod_deflate` für statische Typen (CSS,
  JS, HTML; **nicht** `application/json` der API wegen BREACH) und gzip im `bundle.php`, dazu
  prüfen, ob der Hoster `mod_deflate` überhaupt lädt.

**Kompression (veröffentlicht mit 1.22.1):** umgesetzt nach Spec
`docs/superpowers/specs/2026-10-06-kompression-design.md` — `mod_deflate` für CSS, JS, HTML,
SVG und Manifest, nicht für API-JSON und PHP-Ausgaben; das CSS-Bündel komprimiert sich selbst.

**Nachmessung auf der Demo (2026-10-06, 1.22.1, gleiches Verfahren wie oben):** Der Hoster lädt
`mod_deflate`. CSS, JS, HTML, Check-in-App, Station und Manifest kommen mit `content-encoding:
gzip` und `Vary: Accept-Encoding`; API (`ping`) und `reset_password.php` unkomprimiert.
Revalidierung von `/` und `/checkin/` mit dem `-gzip`-ETag ergibt 304.

| | vorher (1.22.0) | nachher (1.22.1) |
|---|---|---|
| Dashboard übertragen (JS / CSS-Bündel) | 743 / 127 KB | 224 / 30 KB |
| Dashboard „Fast 4G“, CSS + JS fertig | 6,2–7,0 s | 3,1–3,6 s |
| Dashboard ungedrosselt | 0,59–0,63 s | 0,56–0,78 s (ein Ausreißer 1,57 s) |
| Anmeldeseite „Fast 4G“, JS fertig | 0,67–0,69 s | 0,56–0,58 s |

Bei „Fast 4G“ warten JS-Anfragen noch bis 1,7 s auf eine Verbindung (vorher 3,6 s). Den Rest
könnte nur noch JS-Bündeln holen (Build-Schritt, siehe Messung oben) — derzeit nicht
vorgesehen. Damit ist OI-120 für den Erstbesuch so weit erledigt, wie es ohne Build-Schritt geht.

Ein Aufruf des Dashboards fordert rund 45 Dateien gleichzeitig an: 21 CSS-Module per `@import`
aus `main.css` und gut 20 JS-Module per `import`. Ohne Build-Kette gibt es kein Bündel. Weil CSS
und JS mit `no-cache` ausgeliefert werden (siehe Abschnitt Caching in `public/.htaccess`), fragt
der Browser bei **jedem** Seitenaufruf alle diese Dateien nach — unverändert beantwortet der
Server mit 304, aber jede Nachfrage ist eine eigene Anfrage.

Auf der Demo (Shared Hosting) weist der Hoster ab etwa der zwölften gleichzeitigen Anfrage mit
Apaches eigenem `503 Service Unavailable` ab. Das fiel auf, als Cloudflare die Dateien nicht
mehr selbst zwischenspeicherte: Die JS-Module kamen mit 503, das Dashboard blieb leer. Mit einer
Cache-Regel bei Cloudflare ist es behoben (README, Abschnitt Update; `docs/DEMO.md` Abschnitt 6).
**Ohne** CDN trifft dieselbe Grenze jeden Verein, dessen Hoster gleichzeitige Anfragen so knapp
begrenzt — dort gibt es keine Einstellung, die hilft.

**Nachtrag 2026-10-05: Die Cache-Regel behebt es nicht dauerhaft.** Der Nutzer sah auf der Demo
wiederholt erst eine ungestylte Login-Seite, dann eine weiße, kurz darauf die richtige. Messung:
Die Regel wirkt (eine fehlende Datei liegt beim zweiten Abruf im Zwischenspeicher), aber
Cloudflare verdrängt auf einer wenig besuchten Seite Dateien lange vor Ablauf der Edge TTL.
`main.css`, `app.js` und `ui.js` waren eine Stunde nach einem Dashboard-Aufruf schon wieder weg.
Jeder leere Zwischenspeicher schickt die ganze Welle an den Hoster. Tiered Cache ist auf der Demo
seither eingeschaltet und macht das seltener (README, `docs/DEMO.md` Abschnitt 6), verhindern
kann es das nicht. Damit trifft die Grenze auch Vereine **mit** CDN, sobald sie wenig Verkehr
haben, und das ist der Normalfall. Deshalb Priorität mittel. Weg 3 (erst messen) ist damit für
die Demo beantwortet.

Verwandt, aber eigene Ursache: Bis zum Fix `fix/session-lock` hielt die API die Sitzung über den
ganzen Abruf gesperrt. Parallele API-Abrufe liefen dadurch nacheinander und belegten wartend
PHP-Prozesse, was auf dieselbe Grenze des Hosters einzahlte (siehe CHANGELOG, `[Unreleased]`).

**Mögliche Wege, nicht entschieden:**
1. CSS ohne Build bündeln: `main.css` statt `@import`-Kette eine zusammengesetzte Datei, die das
   Update-Paket fertig mitbringt (Erzeugen beim Paketbau, nicht im Repository pflegen).
2. Für CSS und JS `max-age` plus Inhalts-Versionierung statt `no-cache`: spart die Nachfragen,
   setzt aber Versionsangaben an den Modul-Importen voraus — genau das, wovor der Kommentar in
   `public/.htaccess` warnt (doppelte Modulinstanzen). Bräuchte eine Import-Map.
3. Erst messen: Wie viele Vereine laufen auf Hostern mit so knapper Grenze? Ohne Rückmeldung aus
   dem Betrieb kein Umbau.

Siehe [OI-74](#oi-74--der-cache-bust-erreicht-nur-einen-teil-der-dateien) — dieselbe Ursache
(Module ohne eigene Versionsangabe), dort für das Erneuern nach einem Update.

**Nicht sicherheitsrelevant.**

---

### OI-121 · Dashboard und Check-in-App laden beim Start Stufe für Stufe
**Priorität:** erledigt mit 1.21.0 · aufgenommen am 2026-10-05 (Messung auf der Demo nach dem
Update auf 1.20.1)

**Nachmessung 2026-10-06 auf der Demo (1.21.0, DNS only, ohne Cloudflare-Proxy):**

| | vorher (1.20.1) | nachher (1.21.0) |
|---|---|---|
| Dashboard, Profil fertig | 1,5 / 2,8 / 1,6 s, fünf Stufen | 0,42 / 0,41 / 0,43 s, zwei Stufen |
| Check-in-App, Hauptbildschirm | 1,7 / 3,1 s, zehn Stufen, Anmeldemaske | 0,74 / 1,58 / 1,61 s, zwei Stufen, Ladeanzeige |

Beide starten in zwei Stufen; die Check-in-App zeigt die Ladeanzeige, nie die Anmeldemaske. Die
zwei langsameren Läufe der Check-in-App gehen je auf einen Hänger des Hosters von rund 1,1 s
zurück, der jetzt nur noch einmal zählt. **Beobachtung ohne belegte Ursache:** In allen drei
Läufen der Check-in-App (Token) hing mindestens ein Abruf so lange — einmal alle drei Abrufe der
Stufe 3 gleichzeitig —, im Dashboard (Sitzung) in drei Läufen keiner. Die Rate-Grenze scheidet
aus (gültige Token zählen nicht mit). Drei Läufe reichen für keinen Schluss; fällt es weiter auf,
eigener Punkt.

Nach dem Fix der Sitzungssperre (1.20.1) laufen gleichzeitige API-Abrufe auch gleichzeitig; ein
einzelner Abruf braucht auf der Demo im Median rund 40 ms. Trotzdem stand die Profilansicht in
drei Messungen erst nach 1,5 s, 2,8 s und 1,6 s. Ohne Ausreißer wären es rund 0,6 s.

**Ausreißer beim Hoster.** 80 nacheinander gesendete Abrufe (`ping`, `version`, `me`,
`settings`): etwa 4 % brauchten 1,0 bis 1,25 s statt 40 ms, unabhängig vom Endpunkt — auch
`ping`, das fast keinen Code ausführt. Die Ursache liegt beim Hoster (vermutlich Start eines
PHP-Prozesses), nicht im Code, und ist von hier aus nicht zu beheben.

**Warum sie so durchschlagen.** Der Start wartet Stufe für Stufe (Admin, Bereich Profil):

| Stufe | Abrufe | Ausgelöst von |
|---|---|---|
| 1 | `me` | `checkAuth()` in `app.js` |
| 2 | `users&user_type=human`, `activity_types`, `available_years` | `initEventHandlers()` (lädt die Benutzerliste, auch wenn der Bereich Benutzer gar nicht offen ist), `initAllYearFilters()` (abgewartet) |
| 3 | `version` | `loadVersion()`, abgewartet vor `showDashboard()` |
| 4 | `my_open_items`, `users&id=<eigene>` | `loadProfile()` |
| 5 | `settings&scope=client` | `loadProfile()`, erst nach den Benutzerdaten |

Danach folgt nach 500 ms das Vorladen der übrigen Bereiche (`loadAllData()`, sechs Abrufe
gleichzeitig) — gewollt und nicht auf dem Weg zur sichtbaren Ansicht. Zwingend hängt nur alles
an `me` (Rolle). Version und Jahresliste sperren die Ansicht, ohne dass sie sie brauchte; die
Profilabrufe hängen voneinander nicht ab. Jeder Ausreißer auf diesem Weg addiert sich, bei rund
zehn Abrufen trifft es grob jeden dritten Seitenaufruf.

**Check-in-App: zehn Stufen, und solange steht die Anmeldemaske da.** Gemessen am selben Tag,
angemeldet als Mitglied, Handy-Ansicht. `checkAutoLogin()` (`public/checkin/js/app.js`) wartet
jeden Abruf einzeln ab: `me` → `appointment_types` → `me` (ein zweites Mal, in
`loadUserData()`) → `members&id` → `activity_types` → `work_sessions&running=1` →
`settings&scope=client` → `appointments` (heute) → dann `my_open_items` und
`appointment_responses`. Erst danach blendet `showScreen('main')` die App ein. Bis dahin sieht
ein angemeldetes Mitglied die **Anmeldemaske** — in zwei Läufen 1,7 s und 3,1 s lang (im zweiten
mit zwei Ausreißern). Im Mobilfunk kostet jede Stufe zusätzlich die Laufzeit der Verbindung
(typisch 50 bis 150 ms), die Kette vervielfacht sie. Das ist der Hauptgrund für den Eindruck „vor
allem mobil langsam“.

**Ziel:** nach `me` alles Nötige gleichzeitig, also zwei Stufen statt fünf (Dashboard) bzw. zehn
(Check-in-App). Ein Ausreißer kostet
dann höchstens einmal eine Sekunde. Reiner Frontend-Umbau, keine Migration. **Entschieden 2026-10-05:** Weg „erst
parallelisieren, dann messen“, mit zwei Wellen und einmaliger Wiederholung lesender Abrufe bei
503; dazu meldet ein Fehlschlag von `me` außer 401 niemanden mehr ab. Spec
`docs/superpowers/specs/2026-10-05-startkette-parallel-design.md`.

Verwandt: [OI-120](#oi-120--das-dashboard-lädt-rund-45-einzeldateien) (Dateien, eigene Ursache).

**Nicht sicherheitsrelevant.**

---

### OI-126 · API sendet `Access-Control-Allow-Origin: *` zusammen mit `Allow-Credentials: true`
**Priorität:** erledigt mit 1.23.0 (2026-10-08) · aufgenommen am 2026-10-06
(Messung auf der Demo nach dem Update auf 1.22.0)

**Umgesetzt:** Kein Aufrufer braucht CORS (Dashboard, Check-in-App und Station auf demselben
Ursprung, IoT-Terminal kein Browser, die Werbeseite ruft die API nicht aus dem Browser ab). Alle
vier Köpfe und der `OPTIONS`-Sonderzweig sind aus `api.php` entfernt, ebenso das `header_remove()`
im Kalender-Feed und die auskommentierten Zeilen in `public/api/.htaccess`. **Abweichend vom
Vorschlag** weist `api.php` jetzt jede Methode außer `GET`, `HEAD`, `POST`, `PUT`, `DELETE` vor
Sitzung und Anmeldung mit `405` ab: Durchgereicht lieferte `OPTIONS` bei mehreren Handlern ohne
`default`-Zweig (`members`, `users`, `appointments`, `records`) ein leeres `200`, und die
CSRF-Prüfung kennt nur `POST`/`PUT`/`DELETE`. Wächter: `tests/suites/cors_api.php`; API.md
(Abschnitt „Aufrufe aus dem Browser (CORS) und HTTP-Methoden“).

`public/api/api.php` setzt in Abschnitt 1 für jede Antwort `Access-Control-Allow-Origin: *` und
`Access-Control-Allow-Credentials: true`. Die Kombination ist laut Fetch-Standard ungültig: Bei
Abrufen mit Cookies verwerfen Browser die Antwort, wenn der Ursprung `*` lautet. Die Zeile
`Allow-Credentials` bewirkt also nichts, und der Kopf verspricht etwas, das nicht gilt.

Ausnutzbar ist das nicht: Eine fremde Seite kann eine angemeldete Sitzung über CORS nicht lesen,
genau weil der Browser die Kombination ablehnt. Ohne Cookies liest sie nur, was ohnehin ohne
Anmeldung abrufbar ist.

**Zu klären:** Braucht überhaupt ein Aufrufer CORS? Dashboard, Check-in-App und Station laufen auf
demselben Ursprung wie die API, das IoT-Terminal ist kein Browser. Falls niemand: alle vier
CORS-Köpfe und die Sonderbehandlung von `OPTIONS` entfernen. Falls doch: nur
`Allow-Credentials` streichen, `*` bleibt für Token-Aufrufe. Die auskommentierten Zeilen in
`public/api/.htaccess` gleich mit aufräumen.

Der Kalender-Feed (FI-8, Ressource `calendar`) sendet bereits keine CORS-Header; er entfernt sie für sich.

**Nicht sicherheitsrelevant** (Härtung).

---

### OI-127 · `activate_user` und `user_status` sind in API.md falsch beschrieben
**Priorität:** erledigt mit 1.23.0 (2026-10-08) · aufgenommen am 2026-10-07
(Fund beim Bau des Gerätesimulators im IoT-Repo)

**Umgesetzt wie vorgeschlagen:** Beide Abschnitte in `API.md` sind nach dem Code neu geschrieben
(„Registrierung freigeben“, „Benutzer sperren und entsperren“, mit Fehlertabellen).
`handleUserActivation()` weist Gerätekonten mit `400` und bereits aktive Konten
(`account_status = 'active'` und `is_active = 1`) mit `409` ab, bevor etwas geändert oder eine
Mail versucht wird. Das Dashboard ruft `activate_user` nur für `pending`-Konten auf
(`users.js`), der `409` trifft dort keinen Ablauf. Tests: `tests/suites/user_activation_api.php`
— dort auch der Schlüssel-Abgleich der beiden Erfolgsantworten und ein Abgleich der
Request-Beispiele gegen die Felder, die der Handler liest (`api_doc_keys_write` ruft
`activate_user` bewusst nicht auf, weil es Mails verschickt).

**Nachtrag 2026-10-08 (Entscheidung des Nutzers):** Auch gesperrte Konten (`suspended`) und
freigegebene, aber abgeschaltete (`active`, `is_active = 0`) weist `activate_user` mit `409` ab;
beide schaltet `user_status` mit `status: "active"` wieder ein, ohne Mail und ohne die
Mitgliedsverknüpfung anzufassen. Durch kommt nur noch `pending`.

**Dabei aufgefallen, offen gelassen** (in API.md dokumentiert): `activate_user` prüft nicht, ob das Mitglied schon mit einem anderen Benutzer verknüpft ist (anders
als `PUT users`); scheitert der Mailversand (SMTP nicht erreichbar), antwortet es `500`, obwohl
die Freigabe bereits gespeichert ist. `user_status` antwortet `404`, wenn Status und
`is_active` schon den Zielwert haben (`rowCount() === 0`). Alles nur für Admins erreichbar.

`API.md` (Abschnitte „Benutzer aktivieren/deaktivieren“ und „Benutzerstatus aktualisieren“)
beschreibt beide Ressourcen anders, als der Code arbeitet:

| Ressource | API.md | Code (`private/handlers/users.php`) |
|---|---|---|
| `activate_user` | `{user_id, is_active}`, „aktivieren/deaktivieren“ | `handleUserActivation()`: liest nur `user_id` und `member_id`, `is_active` wird ignoriert. Setzt immer `account_status = 'active'`, `is_active = 1`, übernimmt `pending_member_id` und verschickt die Aktivierungsmail — die Freigabe einer Registrierung, kein Schalter |
| `user_status` | `{user_id, role, member_id}` | `handleUserStatus()`: erwartet `{user_id, status}` mit `status` = `active` oder `suspended` und setzt `account_status` und `is_active` |

Das Dashboard ruft beide richtig auf (`public/js/modules/users.js`), betroffen ist nur, wer nach
der Doku arbeitet. Der Gerätesimulator im IoT-Repo schaltete ein Gerät zunächst per
`activate_user {is_active: 0}` ab — der Aufruf antwortete 200, das Gerät blieb aktiv. Geräte
schaltet man über `PUT users&id=<gerät>` mit `is_active` (Gerätezweig, `users.php`).

**Nebenbefund:** `handleUserActivation()` prüft die Kontoart nicht. Auf ein Gerätekonto
angewandt, setzt es `account_status` und versucht `sendActivationEmail()` an eine leere Adresse
(Geräte haben keine E-Mail).

**Vorschlag:** Beide Abschnitte in `API.md` nach dem Code neu schreiben; `activate_user` für
Geräte und für bereits aktive Konten mit `400` bzw. `409` abweisen. Ob `api_doc_keys` die
Request-Felder dieser beiden Ressourcen mit abdecken kann, dabei prüfen.

**Nicht sicherheitsrelevant:** beide Ressourcen verlangen die Rolle Admin.

---

### OI-128 · Migrationsschritt für `calendar_feeds` fehlt
**Priorität:** erledigt mit 1.23.0 (2026-10-08, `private/migrations/1.22.2.php`, Demo-Rücksetzung leert `calendar_feeds`) · aufgenommen am 2026-10-07 (Zweig `feat/fi-8-ics-abo`, Spec
`2026-10-07-kalender-abo-design.md`)

Das Kalender-Abo (FI-8) braucht die Tabelle `calendar_feeds`. `private/setup/ehrensache_db.sql`
legt sie für neue Installationen an; den Schritt in `private/migrations/` legt nach der Regel für
parallele Sitzungen erst die Release-Sitzung an. **Ohne ihn scheitert bei bestehenden
Installationen die Datenauskunft (`my_data`)** — sie liest den Abo-Status auch bei
abgeschalteter Funktion. Bei **eingeschalteter** Funktion scheitern zusätzlich die Verwaltung
(`calendar_feed`) und der öffentliche Feed (`calendar`). Bei abgeschalteter Funktion berührt der
öffentliche Feed die Tabelle nicht: `api.php` schlägt den Token nur bei eingeschalteter Funktion
nach, der Abruf endet mit 404 und zählt wie jeder unangemeldete Aufruf in die Rate-Grenze.

**Für die Release-Sitzung:** Migrationsdatei mit dem nächsten Manifest-Eintrag, die
`calendarFeedMigrate(PDO $pdo, string $prefix)` aus `private/helpers/calendar_feed_schema.php`
aufruft und `log`/`warnings` zurückgibt (wiederholbar, verändert keine Daten; die
Einstellungszeile ist nicht nötig, der Default aus `FEATURES` greift).
`calendar_feed_schema.php` hält PHP-8.0-Syntax und gehört dann in die Liste von
`tests/suites/update_path_syntax.php`. `DEMO_MIN_SCHEMA` (`private/demo/seed.php`) mit anheben.

**Demo-Rücksetzung, mit demselben Schritt:** `DEMO_TABLES` in `private/demo/seed.php` braucht
`calendar_feeds` (vor `users`), dazu ein Test analog zur Prüfung von `subgroup_parents` in
`tests/suites/demo_seed_cli.php`. `clearAll()` schaltet die Fremdschlüsselprüfung ab, das
`ON DELETE CASCADE` greift dort also nicht: Ein Abo-Link eines Demo-Besuchers überlebte sonst die
nächtliche Rücksetzung und funktionierte für das neu angelegte Konto mit derselben `user_id`
weiter. Nicht vorab eintragen — `seed.php` scheiterte sonst auf Datenbanken ohne die Tabelle.
Seit dem Demo-Schloss (Wächter sperrt `calendar_feed` schreibend, Feed antwortet in der Demo
immer `404`) kann die Demo keine Abo-Links mehr anlegen; der Eintrag bleibt als Absicherung
sinnvoll, ist aber nicht mehr dringend.

**Testdatenbanken:** `php tests/db/apply_calendar_feed.php` legt die Tabelle in der Datenbank
aus `private/config/config.php` an (für `ehrensache_fi8` erledigt). Die Datenbank des
Hauptverzeichnisses braucht sie vor dem Merge nach `dev` — nur mit Freigabe des Nutzers.

**Nicht sicherheitsrelevant.**

---

## Bewusst entschieden — nicht erneut aufmachen

| Thema | Entscheidung | Grund |
|---|---|---|
| Manager sehen alle Sitzungen | Keine Gruppengrenze | Konsistent mit `records`, `exceptions` und `statistics` — dort gibt es sie auch nicht. Eine Grenze nur hier wäre überraschend |
| Pause verlangt nie einen Nachweis | So belassen | Eine Pause ist keine Anwesenheitsbehauptung |
| Kein `force` beim Timer-Start | So belassen | Ein unbelegter Start bei nachweispflichtiger Tätigkeit soll gar nicht erst als Timer laufen; der Weg ist die nachträgliche Erfassung mit Freigabe |
| Kein Segmentmodell für Pausen | So belassen | Nachweise verlangen Dauer, nicht die Lage der Pausen. Nachrüstbar ohne Datenmigration |
| Keine Offline-Schreibaktionen in der PWA | So belassen (eingegrenzt 2026-10-08) | Erzeugte Client-Zeitstempel, die als Nachweis wertlos sind. Gilt für Check-in, Arbeitszeit und Rückmeldungen; Rahmen und begrenzter Lesestand sind davon getrennt, siehe [OI-43](#oi-43--offline-betrieb-der-check-in-pwa) |
| Keine Pinnwand, kein Chat, keine Dateiablage | Bleibt draußen (2026-09-16) | Drei Funktionen, die jede Vereins-App mitbringt und die hier bewusst fehlen. Sie haben keine Datenberührung zu Anwesenheit, Pünktlichkeit oder Arbeitszeit, kosten aber jeweils ein eigenes Datenmodell mit Moderation, Löschfristen und Missbrauchsfällen. Eine Dateiablage bringt zusätzlich Uploads fremder Herkunft in ein System, das heute nur ein Vereinslogo entgegennimmt; ein Chat macht aus einer Anwesenheitserfassung einen Nachrichtendienst mit allem, was die DSGVO daran hängt. Wer Kommunikation braucht, hat sie bereits — EhrenSache tritt nicht gegen Messenger an. Die Grenze berührt auch FI-17: systemerzeugte offene Punkte ja, an einzelne Mitglieder adressierte Nachrichten nein |
| Kein PDF-Export | So belassen | Würde eine Bibliothek einschleppen, die das Projekt bewusst nicht hat. Der Bedarf ist seit 1.2.2 über die Druckansicht (`&format=html`) gedeckt: Das PDF entsteht im Druckdialog des Browsers |
| Installer und Update-Assistent werden gesperrt ausgeliefert | So belassen | Ein hochgeladener, aber noch nicht eingerichteter Webspace soll `/install` nicht offen zeigen. Der Freischaltschritt steht für beide in der README; nach dem Lauf sperrt sich jeder Assistent selbst wieder. Die Alternative — ungesperrt ausliefern — nähme dem Ersteinrichter eine Hürde, öffnete aber ein Zeitfenster zwischen Upload und Installation |
| Statistik getrennt von Anwesenheit | Eigener `worktime`-Block | Anwesenheitsquote und geleistete Stunden sind verschiedene Fragen |
| Keine Sortierung nach Terminart | So belassen (2026-09-25) | Die Frage kam mit OI-94 auf, weil dort die Spalte „Terminart“ entfiel. Sie beruhte auf einem Missverständnis: Sortieren nach Terminart war **nie** möglich — das Dashboard kennt überhaupt keine Sortierung über Tabellenköpfe (kein `sortTable`, keine klickbaren `<th>`, kein `.sort(` in `appointments.js`), und `grouping.js` gruppiert nur Mitglieder (`alpha`, `group`, `subgroup`). Der Filter „Terminart“ über der Liste deckt den Bedarf ab; bei nach Datum sortierten Terminen wäre eine Sortierung nach Terminart ohnehin von zweifelhaftem Nutzen. Festgehalten, damit es nicht als vermeintlicher Verlust wiederkehrt |
| Kiosk-Sperre als Gruppen-DoS | So belassen (E12) | 30 Fehlversuche je Station sperren die ganze Station 15 Minuten — trifft damit alle, die an ihr stempeln wollen, nicht nur den Angreifer. Die Fehlermeldung unterscheidet Gerät und Konto, damit ein gesperrtes Mitglied von einer gesperrten Station unterscheidbar bleibt. Akzeptiert, weil die Alternative — keine Stationssperre — Nummern-Durchprobieren ohne Bremse erlaubt |
| Kiosk: Terminwahl serverseitig, keine Auto-Anlage (E9) | So belassen | Der Kiosk wählt den passenden Termin wie `auto_checkin` serverseitig aus, zeigt keine Terminliste zur Auswahl und legt keinen Termin an. Ein Stempel ohne passenden Termin bekommt nur eine Meldung, keinen Datensatz. Ziel ist ein Stempelvorgang in drei Tipps; die Terminauswahl bleibt der Handy-PWA vorbehalten |
| Kiosk: Notizpflicht entfällt (P1) | So belassen | Der Kiosk hat keine Tastatur für Fließtext. Ist `worktime_require_note` aktiv, verlangt ein Stopp über `station` trotzdem keine Notiz; die Tätigkeitsart bleibt die Beschreibung |
| Token im Fragment, nicht im Query (ab 1.5.0) | So belassen | `…/station/#t=<token>` statt `?t=`: Das Fragment wird vom Browser nie gesendet und steht damit in keinem Zugriffsprotokoll, keinem Referrer und keinem Reverse-Proxy-Log. Ein Query-Parameter landet in jedem davon. Die Station entfernt den Hash nach der Übernahme per `replaceState`, damit er auch nicht im Verlauf bleibt |
| QR-Übernahme überschreibt still (ab 1.5.0) | So belassen | Wer den Code vor das Tablet hält, steht physisch davor — dieselbe Schwelle wie beim Einstellungsdialog der Station. Eine Rückfrage kostet in der Demo bei jedem stündlichen Reset einen zusätzlichen Tipp und schützt vor nichts, was nicht schon durch den physischen Zugang gedeckt wäre |
| Der Scan-Reload unterbricht auch eine laufende Eingabe (ab 1.5.0) | So belassen | Der `hashchange`-Zuhörer lädt neu, ohne zu prüfen, ob gerade jemand Mitgliedsnummer oder PIN tippt — die Eingabe ist dann weg. Die Alternative, den Reload auf Ruhebild und Einrichtung zu beschränken, holt den Fehler zurück, den er behebt: Ein Scan täte dann in genau diesem Zustand wieder sichtbar nichts. Eine verlorene Eingabe kostet zwei Tipps und ist selbsterklärend; ein folgenloser Scan ist es nicht. Es geht dabei nichts verloren, was schon gespeichert wäre — gestempelt wird erst nach der PIN-Prüfung |
| Updater prüft das Paket nur über TLS | Keine Signatur, kein Hash | Ein Hash aus den Release-Notizen käme aus derselben Quelle wie das Paket und schützte nicht gegen eine Übernahme des GitHub-Kontos; über den bei Bedarf erzeugten zipball wäre er zudem nicht stabil. Eine Signatur mit einem Schlüssel außerhalb von GitHub schützte als einzige, erzeugt aber dauerhafte Betriebslast, und bei Schlüsselverlust könnte keine Installation mehr aktualisieren. Aussage damit: „Wir vertrauen GitHub und TLS." Zusätzlich muss jede Adresse, auch nach Weiterleitungen, auf einen GitHub-Host zeigen. Begründung in `docs/superpowers/specs/2026-09-11-integrierter-updater-design.md`, Abschnitt 6 |
| Updater fragt nie von selbst | Nur auf Knopfdruck | Ohne Zutun soll nichts den Server verlassen. Preis: Wer nie klickt, erfährt nichts von einem Sicherheitsupdate — dafür steht in der README das Abonnieren der Releases |
| Jede Version ist direkt von jedem älteren Stand erreichbar | Kein Pflicht-Zwischenschritt | Drei Regeln halten das: Migrationsdateien werden nie gelöscht (`tests/suites/migrations.php` erzwingt die lückenlose Kette); der Leser in `config_reader.php` behält die alte Klassenform, weil `migrate_1_5_1()` und der Update-Assistent sie brauchen; der Update-Pfad bleibt auf PHP 8.0 lauffähig (`tests/suites/update_path_syntax.php`), damit auch eine Installation auf 1.6.0 — deren Updater `requires` nicht kennt — über den Folgeaufruf der neuen Version zurückrollen kann. Keine Migration bindet die `config.php` ein (Test in `migrations.php`). Aufheben lässt sich die PHP-8.0-Grenze des Update-Pfads nur mit der ausdrücklichen Entscheidung, Installationen auf 1.6.0 nur noch von Hand zu aktualisieren. Begründung: `docs/superpowers/specs/2026-09-14-direktsprung-requires-design.md` |

---

## Historie der Korrekturen

Punkte, bei denen eine frühere Einschätzung revidiert wurde — als Warnung vor demselben Irrtum:

- **R1 „entschärft" war zu früh.** Am 2026-09-01 als geprüft vermerkt, nachdem Anlegen und
  Sperrwirkung des Unique-Index auf der virtuellen Spalte funktionierten. Nicht geprüft war das
  Verhalten nach einem Neustart. Am Folgetag trat [OI-1](#oi-1--verlorener-auto_increment-nach-crash-recovery) auf. Ein sauberer Neustart hat
  die Konstruktion inzwischen entlastet, die Ursache bleibt offen.
- **Gruppengrenze für Manager gab es nie.** Die Spec berief sich auf
  `hasStatisticsGroupAccess()`; diese Funktion liefert für Admin **und** Manager `true` und
  begrenzt nur einfache Nutzer.
- **Der Service Worker cacht nichts.** Seine Caching-Logik ist auskommentiert. Veraltete Assets
  kamen von gewöhnlichem HTTP-Caching.
- **`location_name` war immer `NULL`.** Der Bestandscode las `users.email` von Gerätekonten —
  ein Feld, das die Check-Constraint auf `NULL` zwingt.

**Aus der Durchsicht für 1.9.1 (2026-09-17) — fünf Einträge, die falsch lagen:**

- **OI-40 nannte die falsche Folge.** „Scheitert jeder Anmeldeversuch" war aus der Fehlermeldung
  geschlossen, ohne den Aufrufer zu lesen. `checkDatabase()` fängt die Exception und lässt durch:
  Nicht die Anmeldung fällt aus, sondern der Limiter — ein **stiller Ausfall einer
  Sicherheitsfunktion** statt eines Betriebsausfalls. Die Lehre ist nicht „genauer lesen",
  sondern: Eine Folge, die man aus einer Fehlermeldung ableitet, ist eine Vermutung, bis der
  aufrufende Code sie bestätigt.
- **OI-26 verlangte einen Guard für einen Fall, den es nicht gibt.** `device_type` und
  `work_sessions.source` haben gar kein `ALTER`, das abbrechen könnte. Dafür steckte an derselben
  Stelle ein echter Fehler, den der Eintrag nicht sah.
- **OI-56 führte `users.php` als versorgt.** Das dortige `400` gilt dem Löschen des eigenen
  Kontos, nicht einer fehlenden `id`. Ein `awk` über den Zweig hatte die beiden Prüfungen
  verwechselt — aufgedeckt hat es der Test, nicht das Lesen.
- **OI-29 hielt einen Fehler für Aufräumen.** „Tote `getElementById`-Aufrufe" — tatsächlich war
  einer davon ein Tippfehler gegen vorhandenes Markup (`devicesPagination` statt
  `devicePagination`), der **die Geräteliste ab dem 26. Eintrag unerreichbar machte**.
- **OI-9 und OI-41 waren längst erledigt**, ohne dass ihr Eintrag es sagte.

Das gemeinsame Muster: **Diese Datei ist ein Gedächtnis, kein Zustand.** Sie hält fest, was
jemand einmal gesehen hat — ob es noch gilt, sagt nur der Code.

### OI-44 · Demo: gespeichertes XSS zwischen zwei Resets
**Priorität:** niedrig · bewusst in Kauf genommen

Der Demo-Modus lässt Schreibzugriffe auf Mitglieder, Termine, Anwesenheiten, Anträge und
Arbeitszeiten zu — das ist sein Zweck. Was ein Besucher dabei in ein Freitextfeld schreibt,
bekommt bis zum nächsten Reset jeder weitere Besucher zu sehen. Anmeldung, Check-in-PWA und
Station tragen seit Etappe 1 (1.17.0) von [OI-17](#oi-17--keine-content-security-policy) eine
CSP. Seit OI-17 Etappe 2
trägt auch das Dashboard eine CSP; eingeschleustes Skript läuft zwischen zwei Resets nicht mehr,
eingeschleustes Markup bleibt sichtbar.

Beim Entwurf am 2026-09-09 erwogen und für die Ausbaustufe „Sandkasten mit Grenzen"
hingenommen. Die Alternative wäre eine reine Schaufenster-Demo gewesen, die weder Check-in
noch Zeiterfassung zeigen kann — also genau die Funktionen, für die die Werbeseite gebaut
wurde. Der stündliche Reset begrenzt die Wirkung zeitlich, hebt sie nicht auf.

**Betroffen ist ausschließlich die Demo-Installation mit erfundenen Daten.** Eine
Vereinsinstallation setzt `DEMO_MODE` nicht und ist unberührt; dort schützt weiterhin die
normale Rechteprüfung, die einen anonymen Besucher gar nicht erst schreiben lässt.

Fällt OI-17, fällt dieser Punkt mit.

---

### OI-48 · Statistik zählt je Gruppe nur **eine** Terminart
**Priorität:** erledigt am 2026-09-11 — mit **1.5.0**; alle Terminarten einer Gruppe werden jetzt ausgewertet,
Kopfzahlen sind entdoppelt; Fundstellen: `private/helpers/attendance.php` (neu, trennt holende
von formenden Funktionen), `private/handlers/statistics.php`,
`private/handlers/report_statistics.php`, `public/js/modules/statistics.js`, Tests in
`tests/suites/statistics_unit.php`, `tests/suites/report_unit.php` und
`tests/suites/report_api.php`

`calculateGroupStatistics()` in `private/handlers/statistics.php` ermittelt die Terminart einer
Gruppe so:

```php
SELECT atg.type_id, mg.group_name
FROM {PREFIX}appointment_type_groups atg
JOIN {PREFIX}member_groups mg ON atg.group_id = mg.group_id
WHERE atg.group_id = ?
```

und liest davon **eine** Zeile (`fetch()`). Die gesamte folgende Auswertung filtert dann auf
`WHERE a.type_id = ?`.

`appointment_type_groups` ist aber eine M:N-Tabelle. Sie beantwortet die Frage „welche Gruppen
betrifft diese Terminart" — in der Gegenrichtung gelesen hängt eine Gruppe damit
selbstverständlich an mehreren Terminarten. Genau so ist der Bestand aufgebaut.

**Wirkung im Demo-Datenbestand (Stand 2026-09-10):**

| Gruppe | verknüpfte Terminarten | in der Statistik gezählt |
|---|---|---|
| Aktive | Gesamtprobe, Registerprobe, Auftritt | nur eine davon |
| Jugend | Gesamtprobe, Registerprobe, Auftritt | nur eine davon |
| Vorstandschaft | Vorstandssitzung | vollständig |

Für 2026 sind das 37 gezählte gegenüber 61 erfassten Terminen — **24 Termine, knapp 40 %,
bleiben unsichtbar**. Die Abfrage trägt kein `ORDER BY`; welche Terminart gewinnt, entscheidet
die Datenbank.

Die Quoten sind dadurch nicht in sich falsch, sie beantworten nur eine engere Frage als die,
die die Oberfläche stellt: nicht „wie zuverlässig erscheint dieses Mitglied", sondern „wie
zuverlässig erscheint es bei einer nicht näher bestimmten der ihm zugeordneten Terminarten".

**Wie es aufgefallen ist:** Beim Bau des Anwesenheitsberichts (1.5.0) stand die Spalte
„Entschuldigt" für jedes Mitglied und jedes Jahr auf null. Der einzige verwertbare
`excused`-Eintrag im Bestand hängt an einer Registerprobe — einer Terminart, die für die Gruppe
des Mitglieds nicht ausgewertet wird.

**Dass die Summenbildung in `buildStatisticsResult()` doppelte Terminarten über
`$countedAppointmentTypes` entschärft, zeigt die ursprüngliche Annahme:** je Gruppe genau eine
Terminart. Das Datenmodell hat diese Annahme nie getragen.

**Zu tun:** `calculateGroupStatistics()` muss alle Terminarten einer Gruppe auswerten
(`fetchAll()` statt `fetch()`, `IN (…)` statt `= ?`), und die Terminzählung in
`buildStatisticsResult()` muss entsprechend nachziehen — `$stats['appointment_type_id']` ist
dann kein einzelner Wert mehr.

**Vorher zu entscheiden, deshalb nicht nebenbei behoben:** Die Korrektur verschiebt **jede
bestehende Anwesenheitsquote in jeder Installation**, in unvorhersehbare Richtung — je nachdem,
wie diszipliniert bei den bisher ignorierten Terminarten erfasst wurde. Das braucht eine eigene
Spec, eine Aussage im Changelog und vermutlich einen Hinweis für Vereine, die ihre Zahlen über
Jahre verfolgen.

**Bis dahin** benennt der Anwesenheitsbericht (1.5.0) in einer Fußnote je Gruppe die Terminart,
über die gerechnet wurde. Das Blatt behauptet damit keine Vollständigkeit, die es nicht hat.

**Nicht sicherheitsrelevant:** ohne vorherigen Zugang nicht auslösbar, keine Rechteausweitung,
keine Preisgabe fremder Daten. Betroffen ist allein die Aussagekraft der Zahlen.

**Umsetzung vom 2026-09-11.** Die Rechnung liegt jetzt in einem eigenen Helfer
(`private/helpers/attendance.php`), getrennt in holende Funktionen (SQL) und formende Funktionen
(reine Funktionen ohne Datenbankzugriff) — Letztere sind ohne Datenbank prüfbar. Die Entdopplung
über zwei Gruppen hinweg ist durch einen eigens dafür geschriebenen HTTP-Test belegt, weil dieser
Fall im bestehenden Datenbestand nicht vorkommt. **Die oben genannten Zahlen (37 von 61) sind
stichtagsabhängig** und bezeichnen den Stand vom 10.09.2026; am 11.09.2026 waren es bereits 47
von 71 — jeden Tag rutschen weitere Termine in die Zählung, weil nur bereits begonnene Termine
zählen. Konstant ist allein die Differenz von 24 Terminen.

---

### OI-49 · Demo-Generator legt genehmigte Entschuldigungen ohne Anwesenheitseintrag an
**Priorität:** niedrig — betrifft nur die Demo- und Testdaten

Im Bestand vom 2026-09-10 stehen 14 genehmigte Ausnahmen vom Typ `absence`, aber nur **eine**
davon hat einen zugehörigen `records`-Eintrag mit `status = 'excused'`. Die übrigen 13
Mitglieder erscheinen in der Statistik als **unentschuldigt** — das Gegenteil dessen, was die
Demo erzählen will.

Der Produktivpfad ist in Ordnung: `handleApprovedAbsence()` in `private/helpers/utils.php` legt
den Eintrag beim Genehmigen korrekt an. Der Demo-Generator schreibt die Ausnahmen jedoch direkt
in die Tabelle und geht an dieser Funktion vorbei: `buildExceptions()` in
`private/demo/plan.php` erzeugt `absence` nur für Paare ohne Record, `private/demo/seed.php`
schreibt sie direkt.

**Zu tun:** Der Generator legt für jede genehmigte `absence` zusätzlich den `records`-Eintrag
mit `status = 'excused'` an — oder er ruft beim Erzeugen denselben Weg wie die Oberfläche.

**Am Rande aufgefallen:** `handleApprovedAbsence()` arbeitet mit `INSERT IGNORE`. Existiert
bereits ein Eintrag — etwa weil das Mitglied vorher als anwesend erfasst wurde —, verpufft die
Genehmigung wirkungslos, und das Mitglied bleibt „anwesend". `handleApprovedTimeCorrection()`
aktualisiert in derselben Lage einen vorhandenen Eintrag. Seit 1.5.0 ist das als Absicht im
Code festgehalten (Kommentar in `handleApprovedAbsence()`, `private/helpers/utils.php`: eine
nachträgliche Entschuldigung überschreibt keine Anwesenheit).

---

### OI-50 · `my_data` als CSV enthält keine Arbeitszeiten
**Priorität:** erledigt am 2026-09-16 — mit **1.8.0** (`d8e32df`); die CSV führt jetzt dieselben
Daten wie die JSON-Form

**Umgesetzt** in `private/handlers/my_data.php`: drei neue Abschnitte
— `[ MITGLIEDSCHAFTSZEITRÄUME ]`, `[ ARBEITSZEITEN ]` (Beginn, Ende, Pause, Dauer,
Tätigkeit, Termin, Status, Nachweis, Quelle, Notiz) und
`[ ÄNDERUNGSHISTORIE ARBEITSZEIT ]` (Zeitpunkt, Sitzung, Vorgang, Änderungen als JSON; umbenannt
mit OI-59, 1.9.1).
Die Aufbereitung kommt aus `export.php` und `worktime.php` (`worktimeReportTimes()`,
`sessionDurationMinutes()`, `worktimeHours()`, `worktimeProofLabel()`), der Nachweisgrad über
`worktimeProofExpression()` aus der Abfrage — der Nachweis rechnet damit nicht anders als der
Stundennachweis des Vereins.

**Beim Umsetzen zusätzlich gefunden:** Auch die **Mitgliedschaftszeiträume** fehlten in der CSV,
obwohl der Handler sie holt und die JSON-Form sie ausgibt. Sie sind mit aufgenommen; der
ursprüngliche Befund nannte nur die Arbeitszeiten. Die offene Frage zur Änderungshistorie ist
mit „gehört hinein" entschieden: Sie enthält personenbezogene Daten und überlebt die Löschung
einer Sitzung bewusst.

**`DATENSCHUTZ.md` war damit ungenau, ist es jetzt nicht mehr:** Abschnitt 9 beschreibt die
Auskunft als „enthält auch Arbeitszeiten und deren Änderungshistorie" und die
Datenübertragbarkeit als „CSV-Export nutzen". Beides stimmt erst mit dieser Änderung.

**Abgesichert durch** `tests/suites/worktime_api.php` („my_data: Arbeitszeiten stehen in JSON UND
in der CSV") und `docs/testplan.md` AW-12.

<details>
<summary>Ursprünglicher Befund</summary>

`?resource=my_data` gibt einer angemeldeten Person ihre eigenen Daten heraus. Der Handler holt
dabei auch `work_sessions` und `work_session_log` (`private/handlers/my_data.php`, ab der
Sitzungsabfrage), und die **JSON**-Form gibt beides vollständig aus.

`exportAsCSV()` in derselben Datei schreibt dagegen nur vier Blöcke:
`=== STAMMDATEN ===`, `=== GRUPPEN ===`, `=== ANWESENHEITEN ===` und
`=== AUSNAHMEN/ANTRÄGE ===`. **Die Arbeitszeitsitzungen fehlen**, obwohl sie im Datensatz
stehen, den die Funktion entgegennimmt.

Zwei Formate desselben Auskunftsersuchens liefern damit unterschiedlich viel. Wer die CSV wählt
— das naheliegende Format für jemanden, der seine Daten in einer Tabelle ansehen will —,
bekommt einen unvollständigen Auszug, ohne dass irgendwo steht, dass etwas fehlt.

**Aufgefallen am 2026-09-10** beim Review der Berichtsrechte: Dort wird der Rolle `user` das
CSV des Stundennachweises verweigert, mit der Begründung, der Selbstexport über `my_data` decke
das bereits ab. Für die CSV-Form stimmt das nicht.

**Zu tun:** `exportAsCSV()` um einen Block `=== ARBEITSZEITEN ===` ergänzen — Beginn, Ende,
Pause, Dauer, Tätigkeit, Termin, Status, Nachweisgrad. Die Aufbereitung dafür gibt es bereits in
`private/handlers/export.php` (`worktimeHours()`, `worktimeProofLabel()`,
`worktimeReportTimes()`); sie ist nicht neu zu erfinden.

**Zu prüfen dabei:** ob auch `work_session_log` in die CSV gehört. Die Änderungshistorie ist
Teil dessen, was über eine Person gespeichert ist; in der JSON-Form steht sie drin.

**Berührt** `DATENSCHUTZ.md`: Dort ist zu prüfen, ob die Beschreibung des Auskunftswegs die
beiden Formate als gleichwertig darstellt. Falls ja, ist sie bis zur Behebung ungenau.

**Nicht sicherheitsrelevant:** Es werden keine fremden Daten preisgegeben, sondern eigene
zurückgehalten. Kein Zugang, keine Rechteausweitung.
</details>

---

### OI-51 · Pünktlichkeit wird beworben, aber nirgends ausgewertet
**Priorität:** erledigt am 2026-09-14 — mit 1.5.1. Pünktlichkeit und Zuverlässigkeit in Statistik, Anwesenheitsbericht und Selbstauskunft, beide ab Werk ausgeschaltet; `DATENSCHUTZ.md` Abschnitt 11.

**Entwurf liegt vor (2026-09-11):**
`docs/superpowers/specs/2026-09-11-puenktlichkeit-und-zuverlaessigkeit-design.md`. Er entscheidet
die unten offenen Punkte und **revidiert zwei der Vorentscheidungen** — statt des Medians eine
Quote als Leitzahl (Abschnitt 3.1), und statt der Spalte `arrival_measured` eine Ankunftszeit, die
`NULL` sein darf (Abschnitt 4.1). Die Spec ist maßgeblich; die Punkte unten bleiben stehen, damit
die Revision nachvollziehbar ist.

Die Umsetzung ist in zwei Schritte geteilt.

**Schritt 1 (Datenmodell) ist umgesetzt und liegt in 1.5.0.** `records.arrival_time` darf leer
sein, statt die Startzeit des Termins zu behaupten; ein genehmigter Zeitkorrektur-Antrag trägt
`checkin_source = 'exception_request'`; Jahresauswahl und Löschfrist rechnen über
`appointments.date`. Die Spalte `arrival_measured` aus den Vorentscheidungen wird damit nicht
gebraucht.

**Schritt 2 (die Kennzahlen selbst) ist umgesetzt und liegt in 1.5.1.** Pünktlichkeit und
Zuverlässigkeit stehen in Statistik, Anwesenheitsbericht und Selbstauskunft, beide ab Werk
ausgeschaltet; `DATENSCHUTZ.md` Abschnitt 11 beschreibt Zweck, Sichtbarkeit und Auskunft.
Die Farbskala der Quoten bleibt bei [OI-55](#oi-55--farbschwellen-der-anwesenheitsquote-sind-fest-verdrahtet).

**OI-51 ist damit erledigt.**

`README.md` schreibt „Inklusive Ankunftszeit, für alle die Pünktlichkeit belohnen wollen".
`CLAUDE.md` beschreibt das Projekt als „Statistische Auswertung von Anwesenheit **und
Pünktlichkeit**". `API.md` führte bis 2026-09-10 die Antwortfelder `late_count` und
`avg_arrival_minutes` auf. Die Werbeseite nennt es ebenfalls.

**Im Code gibt es davon nichts.** `records.arrival_time` wird erfasst und — außer zur
Terminzuordnung im Toleranzfenster — nirgends verwendet. Keine Verspätung wird berechnet, keine
Quote gebildet, keine Kennzahl ausgegeben.

Die falschen Felder sind am 2026-09-10 aus `API.md` entfernt worden; eine Referenz, die
Nichtvorhandenes beschreibt, ist schlimmer als eine Lücke. Die Zusage selbst bleibt offen.

**Was vorher entschieden werden muss — und warum es nicht einfach „nachgebaut" werden kann:**

`arrival_time` ist keine verlässliche Messung. Legt ein Admin einen Anwesenheitseintrag ohne
Uhrzeit an, setzt `private/handlers/records.php` die **Startzeit des Termins**. Der Datensatz ist
damit konstruiert pünktlich. In vielen Vereinen dürfte das die Mehrheit sein — wer eine Liste
abhakt, tippt keine Uhrzeiten. Eine Pünktlichkeitsquote über diesen Bestand läge nahe 100 % und
wäre Fiktion.

| `checkin_source` | Herkunft der Zeit | Messung? |
|---|---|---|
| `station_pin`, `device_auth`, `user_totp` | Serverzeit bei der Authentifizierung | ja, belastbar |
| `auto_checkin` | vom Client mitgeschickt | ja, aber fremde Uhr |
| `admin` ohne mitgegebene Zeit | **Startzeit des Termins** | nein |
| `import` | aus der CSV | unbekannte Güte |
| `timer` | historisch `NOW()`; erzeugt seit 1.2.3 keine Einträge mehr | nein — misst Arbeitsbeginn, nicht Ankunft |

**Vorentscheidungen, beim Entwurf der Berichte am 2026-09-10 getroffen** (ausführlich in
`docs/superpowers/specs/2026-09-10-berichte-statistik-und-nutzerrolle-design.md`, Abschnitt 11) —
Punkt 1 und der Median in Punkt 2 sind durch den Entwurf vom 2026-09-11 überholt, siehe oben:

1. **Herkunft dauerhaft speichern**, nicht heuristisch ableiten: eine Spalte `arrival_measured`
   in `records`, von jedem Schreibpfad gesetzt, per Migration rückwirkend befüllt. Der
   Anwesenheitsbericht (1.5.0) leitet sie bis dahin aus `checkin_source` ab — das ist die
   Übergangslösung, nicht das Ziel.
2. **Zwei getrennte Kennzahlen, niemals multipliziert.** Ein zusammengerechneter „Score"
   verbirgt, was tatsächlich passiert ist, und lädt zum Missbrauch ein.
   - *Pünktlichkeit* nur über gemessene Ankünfte: Quote innerhalb einer Karenz plus der
     **Median** der Verspätung — der Mittelwert kippt bei einem einzigen Ausreißer. Immer mit
     Bezugsgröße; unter fünf Messungen keine Quote, sondern „zu wenige Messungen".
   - *Zuverlässigkeit* über alle Termine, mit drei Ausgängen: **erschienen**, **abgemeldet**
     (Ausnahme vor Terminbeginn angelegt, ablesbar an `exceptions.created_at`), **ausgefallen**.
     Quote = (erschienen + abgemeldet) / Termine. Die heutige Anwesenheitsquote bestraft eine
     rechtzeitige Absage wie unentschuldigtes Fehlen; das ist der Punkt, den sie verfehlt.
3. **Eigene Einstellung für die Karenz**, Vorgabe 5 Minuten. `checkin_tolerance_hours` wird
   **nicht** wiederverwendet: Die zwei Stunden dort sind das Fenster für die *Terminzuordnung*.
   Wer 90 Minuten zu spät kommt, wird korrekt zugeordnet und ist trotzdem zu spät.
4. **Vor der Umsetzung** gehört eine personenbezogene Verhaltenskennzahl nach `DATENSCHUTZ.md` —
   Zweck, Aufbewahrung, Sichtbarkeit für andere Rollen. Eine Zahl, die aussagt, wie verlässlich
   ein einzelnes Mitglied ist, ist etwas anderes als eine Anwesenheitsliste.

**Zusammenhang mit [OI-48](#oi-48--statistik-zählt-je-gruppe-nur-eine-terminart):** Solange die Statistik je Gruppe nur eine Terminart
auswertet, würde eine Pünktlichkeitsquote denselben Ausschnitt erben. OI-48 gehört davor.

---

### OI-52 · Anwesenheitsbericht kennt nur ganze Jahre
**Priorität:** niedrig · bewusst verschoben

Der Anwesenheitsbericht (1.5.0) übernimmt die Filter der Statistik-Sektion: Jahr, Gruppe,
Mitglied. Einen freien Zeitraum wie der Arbeitszeitbericht (`from`/`to`, höchstens 24 Monate)
kennt er nicht.

Das ist keine Nachlässigkeit, sondern eine Entscheidung beim Entwurf am 2026-09-10: Die Statistik
rechnet durchgehend über `YEAR(a.date) = ?`, und die Mitgliedschaftszeiträume kommen über
`getMemberActivityWhereYear()` dazu. Ein freier Zeitraum würde die Gruppenrechnung in
`private/helpers/attendance.php`, die Terminzählung und die Aktivitätsprüfung umbauen — ein
Eingriff in Zahlen, die Vereine seit Jahren kennen, für einen Bedarf, den niemand geäußert hat.

Solange der Bericht dieselben Filter benutzt wie der Bildschirm, können beide sich nicht
widersprechen. Das ist der eigentliche Gewinn der Beschränkung.

**Zu tun, falls der Bedarf entsteht:** Monat, Quartal oder Vereinsjahr auswerten zu können, hieße
die Jahresbasis der gesamten Statistik aufzugeben — nicht nur die des Berichts.
[OI-48](#oi-48--statistik-zählt-je-gruppe-nur-eine-terminart) ist seit 1.5.0 erledigt; ein freier
Zeitraum setzt an denselben Funktionen in `attendance.php` an.

---

### OI-53 · Navigation im Querformat auf dem Telefon kaum bedienbar
**Priorität:** erledigt am 2026-09-11 — mit **1.5.0** (`4ad5b5c`); Ursache war eine andere als
hier vermutet, siehe unten

**Gemeldet am 2026-09-10** vom Betreiber: In der mobilen Ansicht im **Querformat** ist das
Navigationsmenü zu klein und lässt sich nicht bedienen.

**Nachgestellt am 2026-09-11** in der laufenden Instanz, und der Befund fiel deutlicher aus als
die Meldung: Das Menü war nicht zu klein, es war **nicht vorhanden**. Gemessen bei 667x375 mit
aufgeklappter Leiste — Kopfbereich 213 px, Reiter 33 px, Fußbereich 145 px, zusammen 391 px in
einem 375 px hohen Fenster. `.nav-menu` trägt `flex: 1`, bekommt also den Rest, und der ist
null. Die sieben Einträge zu je 56 px waren im Baum vorhanden und auf 0 px Höhe zusammengelegt.

Die hier notierte Vermutung — Sprung über den Breiten-Haltepunkt, dadurch winzige Trefferflächen
— war **zur Hälfte richtig und zur Hälfte irreführend.** Richtig war der Haltepunkt: Quer ist ein
Telefon 844 bis 926 px breit, die Mobilregel greift nicht, die Leiste steht fest im Layout; dort
kollabierte dieselbe Liste auf 17 px. Irreführend war „winzige Trefferflächen": Die Einträge
behalten ihre 56 px, sie bekommen nur keinen Platz. Wer nur den Haltepunkt erweitert hätte,
hätte einen Menüknopf gebaut, der eine leere Leiste aufklappt.

**Dritte Ursache, hier nicht vermutet:** Über die Sichtbarkeit des Menüknopfs entscheidet gar
nicht das Stylesheet, sondern ein Inline-Style aus `updateMobileMenuVisibility()`
(`public/js/modules/ui.js`), der `window.innerWidth <= 768` selbst prüft. Inline-Styles schlagen
jede CSS-Regel — die Regeln für `.mobile-menu-btn` in `responsive.css` waren wirkungslos, und die
Schwelle stand ein zweites Mal im JavaScript.

**Umgesetzt:**

1. Eigener Block `@media (max-height: 500px)` in `public/css/responsive.css`: Menüknopf,
   ausfahrbare Leiste, Inhalt über die volle Breite. Bewusst ein eigener Block statt einer
   Komma-Erweiterung des 768-px-Blocks — dessen übrige Regeln (Statistik einspaltig,
   Filterleiste gestapelt) wären auf einem breiten, flachen Fenster eine Verschlechterung.
2. Im selben Block behält die Liste ihre Höhe (`flex: none`), und die Leiste scrollt als Ganzes
   (`overflow-y: auto`). Kopf- und Fußbereich sind dort kompakt, damit nach dem Aufklappen
   sofort Einträge zu sehen sind; die Trefferfläche bleibt bei 50 px.
3. `ui.js` wertet über `matchMedia` **dieselbe** Bedingung aus wie das Stylesheet. Die Schwelle
   steht weiterhin zwangsläufig zweimal da — ein Test hält die beiden deckungsgleich.
4. `.sidebar` rechnet mit `100dvh` als Nachzug zu `100vh`; ältere Browser überlesen die Zeile.
5. `@media (min-width: 1200px)` trägt jetzt `and (min-height: 501px)`. **Das war die Falle:**
   Der Block steht in der Datei nach der neuen Regel und hätte bei einem flach gezogenen
   Fenster gewonnen — Leiste ausgefahren, Menüknopf versteckt, Inhalt mit 250 px Rand ins Leere.

**Gegenproben** in der laufenden Instanz, jeweils frisch geladen: 844x390 und 667x375 (Telefon
quer) zeigen Menüknopf und eine Liste von 347 px, drei Einträge ohne Scrollen sichtbar, der
Abmelden-Knopf über die scrollende Leiste erreichbar. 1024x768 (Tablet quer) behält Leiste und
250 px Inhaltsrand, kein Menüknopf. 1400x450 (flach gezogenes Fenster) verhält sich mobil,
1400x900 und 390x844 sind unverändert. Beim Flachziehen ohne Neuladen schaltet der
`resize`-Handler den Knopf korrekt ein.

**Nicht Teil dieses Punktes, dabei aufgefallen:** Der Menüknopf liegt als `position: fixed` bei
15/15 über dem Vereinsnamen in der aufgeklappten Leiste — im Hochformat genauso wie im
Querformat. Ein Anzeigefehler, keine Bedienhürde, und älter als dieser Punkt.

**Berührt:** `public/css/responsive.css`, `public/css/sections/sidebar.css`,
`public/js/modules/ui.js`, `tests/suites/responsive_nav.php`. Die Kiosk- und die Check-in-PWA
sind **nicht** betroffen — beide laden ein eigenes `css/style.css` und erben diese Regeln nicht.

**Nicht sicherheitsrelevant.**

---

### OI-54 · PUT auf Terminarten überschreibt nicht mitgeschickte Felder
**Priorität:** erledigt am 2026-09-16 — mit **1.8.0** (`f583ce5`); beide Handler schreiben nur
noch mitgeschickte Felder

**Umgesetzt** in `private/handlers/appointment_types.php` und
`private/handlers/activity_types.php`: dynamisches `UPDATE` wie
bei `members`, `API.md` weist die Teiländerung bei beiden Ressourcen ausdrücklich aus.
`activity_name` ist beim `PUT` damit nicht mehr Pflicht — mitgeschickt darf es aber nicht leer
sein.

**Zusätzlich gefunden:** Bei den Terminarten lief das `DELETE` auf
`appointment_type_groups` **bedingungslos** vor dem bedingten Neuanlegen. Ein `PUT` ohne
`group_ids` löste damit sämtliche Gruppen der Terminart — schwerer als der ursprüngliche Befund,
weil die Terminart danach niemanden mehr erreicht. Der Punkt hatte das nur für
`activity_types` geprüft, wo es bereits richtig war.

**Am Rande bestätigt:** Der Datenverlust blieb unbemerkt, weil MySQL ohne `STRICT_TRANS_TABLES`
ein fehlendes `type_name` als leeren String annimmt statt die Abfrage abzuweisen — der Name war
danach `''`, nicht `NULL`.

**Abgesichert durch** `tests/suites/partial_update_api.php` (vier Fälle, vor der Korrektur alle
rot).

<details>
<summary>Ursprünglicher Befund</summary>

`handleAppointmentTypes()` in `private/handlers/appointment_types.php:110` schreibt bei `PUT`
alle vier Grundfelder bedingungslos, ohne zu prüfen, ob sie im Request überhaupt enthalten
waren:

```php
$stmt = $db->prepare("UPDATE {$prefix}appointment_types
                      SET type_name = ?, description = ?, is_default = ?, color = ?
                      WHERE type_id = ?");
$stmt->execute([
    $data->type_name,
    $data->description ?? null,
    $data->is_default ?? false,
    $data->color ?? '#667eea',
    $id
]);
```

Ein PUT, das nur `color` ändern will, verliert dadurch `description` (wird `null`) und
`is_default` (wird `false`); fehlt `type_name` ganz, scheitert die Abfrage sogar, weil die
Spalte `NOT NULL` ist. Es gibt keine `isset`-Prüfung je Feld — das PUT ist eine stille
Vollersetzung, obwohl nichts in `API.md` das ausweist.

**Im Gegensatz dazu `handleMembers()`** (`private/handlers/members.php`, ab Zeile 367): Dort
baut ein dynamisches `UPDATE` das `SET` ausschließlich aus den tatsächlich gelieferten Feldern
(`$updatable` plus `isset()`-Prüfung je Feld). Zwei Ressourcen desselben Projekts mit
gegensätzlichem PUT-Verhalten sind für jeden Verbraucher eine Falle — was bei der einen
Ressource ein harmloses Teil-Update ist, löscht bei der anderen still Daten.

**Nachgeprüft, ob weitere Handler dasselbe Muster zeigen:** `private/handlers/activity_types.php`
ist derselbe Fall. Der `PUT`-Zweig (ab Zeile 286) schreibt `activity_name`, `description`,
`color`, `is_default`, `is_active` und `verification` ebenfalls bedingungslos in einem
UPDATE-Statement — mit denselben `?? null` / `?? false`-Rückfällen. Einzig `group_ids` und
`appointment_type_ids` sind dort bereits sauber über `isset()` abgesichert und bleiben bei
fehlendem Feld unangetastet (mit Kommentar, der das Verhalten bewusst begründet) — nur die
Grundfelder der Terminart selbst tragen den Fehler. Bemerkenswert: Fehlt `is_active`, fällt es
auf `1` zurück — ein PUT ohne dieses Feld kann eine deaktivierte Tätigkeitsart also still
wieder aktivieren.

**Zu tun:** Entweder ein dynamisches `UPDATE` wie bei `members` (nur gelieferte Felder
schreiben), oder das heutige Verhalten in `API.md` ausdrücklich als Vollersetzung dokumentieren
— beides ist vertretbar, es muss aber **eines** von beiden sein, statt der stillen Lücke, die
heute besteht.

**Wie es aufgefallen ist:** beim Schreiben des Entdopplungstests für OI-48 — ein PUT, das
zunächst nur `group_ids` schickte, setzte `type_name` auf `NULL` und scheiterte an der
`NOT NULL`-Spalte. `description` und `is_default` wären ohne diesen Fehlschlag still verloren
gegangen.

**Nicht sicherheitsrelevant:** setzt ein angemeldetes Adminkonto voraus und erweitert keine
Rechte — es zerstört nur Daten, die derselbe Admin ohnehin ändern dürfte.
</details>

---

### OI-55 · Farbschwellen der Anwesenheitsquote sind fest verdrahtet

**Priorität:** erledigt am 2026-09-16 — drei Schwellen als Systemeinstellung, global

**Umgesetzt** in 1.9.0 (Migration `1.8.0.php`): `rate_threshold_mid`, `_fair` und `_good` mit den
bisherigen Werten 40/60/80 als Vorgabe, einzustellen im Tab „Termine & Anwesenheit“. Der Server
klammert jeden Wert auf 1–99 und sortiert die drei beim Lesen (`rateBands()` in
`private/helpers/utils.php`); die Reihenfolge prüft die Oberfläche vor dem Absenden, weil jede
Einstellung einzeln geschrieben wird und ein Zwischenstand sie zwangsläufig verletzt. Ausgeliefert
werden die Werte im Statistik-Payload (`rate_bands`) — `settings` ist Admins vorbehalten, die
Statistik sehen alle Rollen.

**Entschieden:** global, **nicht je Terminart**. Das wäre fachlich verteidigbar, kostet aber eine
Zuordnungstabelle samt Pflegeoberfläche statt dreier Zahlen. Die Farben bleiben fest.

**Beim Umsetzen gefunden, hier nicht vermerkt:** Die Check-in-PWA färbte dieselbe Quote nach einer
**eigenen** Skala — drei Bänder bei 50/75 mit fest eingetragenen Hex-Werten
(`public/checkin/js/app.js`). Ein Mitglied mit 65,6 % war im Dashboard gelb und in der PWA orange.
Die PWA nutzt jetzt dieselben vier Bänder und dieselben Schwellen; nachgestellt in der laufenden
Instanz: Mit `fair = 70` wechselt dieselbe Quote dort von Gelb auf Orange.

<details>
<summary>Ursprünglicher Befund</summary>

Die Statistiktabelle färbt jeden Quotenbalken nach vier Bändern ein, gesetzt in `rateBand()`
in `public/js/modules/statistics.js`:

| Band | Quote | Farbe |
|---|---|---|
| `rate-low` | unter 40 % | Rot |
| `rate-mid` | 40 bis 59 % | Orange |
| `rate-fair` | 60 bis 79 % | Gelb |
| `rate-good` | 80 % und mehr | Grün |

**Das ist ein Urteil darüber, was gute Anwesenheit ist** — und es fällt je nach Organisation
verschieden aus. Ein Blasorchester mit wöchentlicher Probe bewertet 65 % anders als eine
Feuerwehr mit Monatsdienst oder ein Verein, dessen Mitglieder berufsbedingt schichten. Fest
verdrahtet gibt EhrenSache jedem Verein dieselbe Meinung vor und färbt Mitglieder rot, die
nach dem Maßstab ihres Vereins unauffällig sind.

**Warum die Schwellen trotzdem nicht bei 20er-Schritten liegen:** Die naheliegende Einteilung
(20/40/60/80) wurde verworfen, weil die realen Quoten überwiegend oberhalb von 50 % liegen.
Eine Skala, die genau dort nicht mehr unterscheidet, wo die Daten sich sammeln, hilft beim
Überfliegen nicht. 40/60/80 verteilt den vorhandenen Bestand über alle vier Bänder.

**Zu tun:** Die drei Schwellen als Systemeinstellung führen (`system_settings`, analog zu den
übrigen Darstellungsoptionen), mit den heutigen Werten als Vorgabe. Die Farben selbst sollten
nicht mitkonfigurierbar sein — Rot für „schlecht" ist eine Konvention, an der zu drehen mehr
schadet als nützt.

**Vorher zu klären:** ob die Schwellen je Terminart gelten sollen. Für einen Auftritt ist eine
andere Erwartung angemessen als für eine Registerprobe, und die Statistik weist beide
inzwischen getrennt aus. Das spricht für Schwellen je Terminart — kostet aber eine
Zuordnungstabelle statt dreier Zahlen.

**Wie es aufgefallen ist:** bei der Überarbeitung der Statistiktabelle. Der Vorgänger war ein
Farbverlauf von Rot nach Grün, den eine Maske beschnitt — dort begann *jeder* Balken bei Rot,
auch der eines Mitglieds mit 92 %. Die Farbe trug damit keine Information. Beim Ersetzen durch
eine Skala nach Wertebereich wurde die Vorgabe überhaupt erst zu einer Aussage.

**Nicht sicherheitsrelevant:** reine Darstellung, keine Datenänderung, kein Rechtebezug.
</details>

---

### OI-56 · DELETE ohne `id` meldet Erfolg, ohne zu löschen
**Priorität:** erledigt am 2026-09-17 — mit 1.9.1, alle acht Ressourcen. Teilweise schon am
2026-09-16 (`appointments`, `records`), ohne dass es hier vermerkt war.

Ein `DELETE` ohne `id`-Parameter führt in den meisten Handlern
`DELETE FROM <tabelle> WHERE <spalte> = NULL` aus. Das trifft **keine Zeile** — `= NULL` ist in
SQL niemals wahr —, aber `PDOStatement::execute()` liefert trotzdem `true`. Der Handler antwortet
mit `200` und einer Erfolgsmeldung wie „Appointment deleted".

**Kein Datenverlustrisiko.** Es wird zu wenig gelöscht, nicht zu viel; ein `WHERE` steht überall.
Auch keine Rechteausweitung: Die Rollenprüfung (`requireAdmin()` bzw. `requireAdminOrManager()`)
läuft davor und bleibt wirksam.

**Das Problem ist die Antwort.** Ein Client kann nicht erkennen, dass sein Aufruf wirkungslos
war — er bekommt dieselbe Antwort wie bei einer erfolgreichen Löschung.

**Wie es aufgefallen ist:** beim Schreiben der Suite `arrival_api` (1.5.0). Ein Testtermin
verschwand nicht, obwohl der Aufruf `200 "Appointment deleted"` meldete. Ursache war dort ein
Fehler im Test — `apiRequest()` kennt keinen Schlüssel `id`, die Angabe gehört in `query` —, aber
der Handler hätte es sagen müssen.

**Betroffen** (geprüft am 2026-09-11, `DELETE`-Zweig ohne vorherige `id`-Prüfung):
`appointments.php`, `records.php`, `users.php`, `exceptions.php`, `activity_types.php`,
`appointment_types.php`, `member_groups.php`, `membership_dates.php`.

Es geht auch anders: `import.php`, `members.php` und `work_sessions.php` prüfen die `id` vorher
und antworten mit `400`.

**Zu tun:** In den betroffenen Zweigen vor dem Löschen auf eine vorhandene `id` prüfen und sonst
`400` liefern. Wo es fachlich passt, zusätzlich `rowCount()` auswerten und `404` melden, wenn kein
Datensatz getroffen wurde — das fängt auch den Fall einer gültigen, aber unbekannten ID.

**Vorsicht bei `records.php`:** Der Zweig kennt zwei Betriebsarten — einzelner Datensatz über
`id` und Massenlöschung über `member_id`. Eine Prüfung auf `id` allein würde die zweite
abwürgen. Die Prüfung steht deshalb **im** Einzelzweig, nicht davor; ein eigener Testfall hält
die Massenlöschung fest.

**Korrektur der Bestandsaufnahme:** Oben stand, `users.php` gehöre zu den Handlern, die es
richtig machen. **Das war falsch** — das dortige `400` galt dem Löschen des eigenen Kontos, nicht
einer fehlenden `id`. Aufgefallen ist es erst durch den Test; ein Blick in den Code hatte die
beiden Prüfungen verwechselt.

**Behoben am 2026-09-17.** Einheitlich in allen acht Ressourcen: fehlende `id` → `400`,
unbekannte `id` → `404`. `tests/suites/delete_id_api.php` prüft beides für jede Ressource,
einschließlich der vier bereits korrigierten — 13 der 17 Fälle waren gegen den alten Stand rot.

**Folge in einer anderen Suite:** `worktime_api` verlangte beim Aufräumen strikt `200`. Das ging
nur durch, weil der Handler jeden Aufruf als Erfolg meldete; jetzt gilt dort `200` oder `404`.

**Nicht sicherheitsrelevant:** keine Rechteausweitung, kein Zugriff ohne Anmeldung, kein
zusätzlicher Datenabfluss.

---

### OI-57 · ID-Badge fehlt in den Modals der Zeiterfassung
**Erledigt am 2026-09-14** — mit **1.5.1** (`f1355d9`); beide Dialoge rufen `updateModalId()`.

<details>
<summary>Ursprünglicher Befund</summary>

Die Bearbeitungsdialoge zeigen oben rechts im Kopf die Datenbank-ID des bearbeiteten
Datensatzes (`updateModalId()` in `public/js/modules/utils.js`, Stil `.modal-id-badge` in
`public/css/components/modals.css`). Das erleichtert das Zuordnen zwischen Oberfläche,
Exporten und Datenbank.

**Zwei Dialoge machen es nicht mit** — beide in `public/js/modules/worktime.js`:

| Dialog | Funktion | Modal-ID | vorhandene ID |
|---|---|---|---|
| Arbeitszeiteintrag | `openWorkSessionModal()` (ab Zeile 443) | `workSessionModal` | `sessionId` |
| Tätigkeitsart | `openActivityTypeModal()` (ab Zeile 811) | `activityTypeModal` | `activityId` |

Beide Funktionen kennen die ID bereits — sie schreiben sie in ein verstecktes Feld und
schalten den Titel auf „bearbeiten" — und `worktime.js` importiert `updateModalId` bisher
nicht.

**Zu tun:** `updateModalId` in `worktime.js` importieren und in beiden Funktionen aufrufen:
beim Bearbeiten mit der ID, beim Neuanlegen mit `null` (sonst bleibt der Badge des zuvor
bearbeiteten Datensatzes stehen — die Funktion entfernt einen alten Badge zwar, aber nur,
wenn sie überhaupt gerufen wird).

**Vollständig ist die Liste damit:** members, appointments, records, exceptions, users,
devices, groups und Terminarten rufen `updateModalId` bereits.

**Nicht sicherheitsrelevant:** keine Datenänderung, kein Rechtebezug; die IDs sind für den
Bearbeitenden ohnehin über die API sichtbar.
</details>

---

### OI-58 · Terminrückmeldung: bewusst nicht gebaut
**Priorität:** niedrig — Entscheidungen, keine Mängel

Mit 1.7.0 (Spec `2026-09-14-terminrueckmeldung-design.md`, Abschnitt 12) bewusst weggelassen,
damit es nicht erneut vorgeschlagen wird, ohne dass sich an den Gründen etwas geändert hat:

| Punkt | Grund | Wo es weitergeht |
|---|---|---|
| Erinnerung an offene Rückmeldungen | braucht einen Versandweg | FI-6 |
| Besetzungsansicht mit Sollstärke | Untergruppen gibt es seit 1.8.0, die Sollstärke fehlt | FI-14 — Besetzung je Register seit 1.20.0: zugeklappte Abschnitte mit Balken und „x von n“, n = Zahl der Erwarteten statt einer gepflegten Mindestbesetzung |
| Rolle „Gruppenleiter" | der Dirigent erhält ein Manager-Konto | FI-15 |
| Kennzahl „Zusagetreue" je Person | Personenbewertung; die Zuverlässigkeit deckt die Frage ab | — |
| Verlauf der Antwortänderungen | mehr Datenbestand, eigene Löschfrist, wäre wieder eine Personenauswertung | — |
| Rückmeldung je Termin abweichend von der Terminart | kein Bedarf erkennbar | — |
| Offline-Warteschlange in der PWA | die PWA arbeitet onlinebasiert | OI-43 |

**Nicht sicherheitsrelevant.**

---

### OI-59 · CSV-Exporte entschärfen führende Formelzeichen nicht
**Priorität:** erledigt am 2026-09-17 — mit 1.9.1, alle 63 Ausgabestellen

Freitextfelder, die mit `=`, `+`, `-`, `@` (oder einem führenden Tab/CR) beginnen, werden von
Tabellenkalkulationen (Excel, LibreOffice Calc, Google Sheets) beim Öffnen einer CSV-Datei als
Formel ausgewertet („CSV-/Formel-Injection", CWE-1236). Betroffen sind Freitextfelder, die
Mitglieder oder Manager selbst setzen — Rückmeldungs- und Ausnahme-Bemerkungen, Ausnahmegründe,
Terminstitel — und unverändert in eine CSV-Datei gelangen: die Selbstauskunft
(`resource=my_data`, `private/handlers/my_data.php`) und die allgemeinen Exporte
(`private/handlers/export.php`).

**Wirkung:** Öffnet ein Empfänger — typischerweise ein Vorstandsmitglied, das den Export prüft
oder weiterverarbeitet — die Datei in einer Tabellenkalkulation mit Standardeinstellungen, kann
eine präparierte Zelle eine Formel ausführen. Das Risiko trifft den **Öffnenden**, nicht den
Schreibenden der Datenbank.

**Warum ein öffentlicher Eintrag zulässig ist** (`SECURITY.md`, „Umgang mit bekannten
Schwachstellen"): Ausnutzbar ist die Lücke nur über ein Konto, das ein solches Feld beschreiben
darf (`user`, `manager` oder `admin`, je nach Feld) — kein anonymer Zugriff — und sie erlaubt
innerhalb der Anwendung selbst keine Rechteausweitung; die eigentliche Wirkung entsteht
ausschließlich außerhalb, in der Tabellenkalkulation des Empfängers.

**Behoben am 2026-09-17.** `csvCell()` und `csvRow()` in `private/helpers/utils.php`; alle 63
Ausgabestellen laufen darüber (20 in `export.php`, 43 in `my_data.php`).

**Der Wächter ist der eigentliche Schutz, nicht die Funktion.** Eine Regel, die man bei jeder
neuen Exportspalte von Hand einhalten muss, wird irgendwann vergessen —
`tests/suites/csv_formula_unit.php` meldet deshalb jedes direkte `fputcsv()` in den beiden
Handlern, wie `demo_mode.php` es für die Registrierung neuer Ressourcen tut. Gegengeprüft: Mit
einem eingebauten `fputcsv()` schlägt der Test fehl.

**Zahlen sind ausgenommen.** Ohne die Prüfung auf `is_numeric()` würde jeder negative Wert zu
Text, und der Empfänger könnte im Stundennachweis nicht mehr rechnen. Gefährlich wird ein Minus
erst in Verbindung mit einem Bezug oder Funktionsnamen — dann ist die Zelle nicht mehr numerisch.

**Mitgezogen:** Die Abschnittsüberschriften der Selbstauskunft hießen `=== STAMMDATEN ===` und
hätten selbst ein Schutzapostroph bekommen. Sie heißen jetzt `[ STAMMDATEN ]` — programmerzeugte
Überschriften brauchen kein Formelzeichen. Ein Test hält das fest.

**Sicherheitsrelevanz:** real, aber nach der Grenze in `SECURITY.md` öffentlich dokumentierbar —
kein Zugriff ohne vorherige Anmeldung, keine Rechteausweitung innerhalb von EhrenSache.

---

### OI-60 · Zeitbasis der Terminrückmeldung: PHP-Uhr statt MySQL-Uhr
**Priorität:** niedrig

`responseDeadline()` selbst rechnet **in UTC** — bewusst nur als Rechenhilfsmittel, um über eine
Zeitumstellung hinweg dieselbe Wanduhr-Arithmetik wie MySQLs `DATE_SUB` auf `DATETIME` zu liefern
(siehe Kommentar dort); die Funktion liest keine Systemzeitzone. Die eigentliche Abhängigkeit von
der PHP-Uhr steckt in ihren **Eingaben**: `$now` (`date('Y-m-d H:i:s')` in
`handleAppointmentResponses()`) und `status_changed_at` (ebenfalls mit `date()` geschrieben) sind
Wanduhrzeit der Zeitzone des PHP-Prozesses. `exceptions.created_at` dagegen ist ein MySQL-
`TIMESTAMP`, geschrieben in der Sitzungszeitzone der Datenbankverbindung. Stehen PHP und MySQL auf
unterschiedlichen Zeitzonen, können Fristvergleiche zwischen einer Rückmeldung und einem daraus
entstandenen Antrag um den Zeitunterschied auseinanderlaufen.

Aktuell ist nirgends in der Anwendung eine Zeitzone konfiguriert; PHP und MySQL laufen beide auf
der Serveruhr. Der Fall tritt also nicht auf, solange Webserver und Datenbank auf derselben
Maschine mit derselben Systemzeitzone stehen — der übliche Fall bei einer Vereinsinstallation.

**Zu tun:** entweder dokumentieren, dass PHP- und MySQL-Zeitzone übereinstimmen müssen, oder
beide explizit auf denselben Wert setzen (`date.timezone` in PHP, `SET time_zone` bzw.
Verbindungsparameter bei PDO).

**Nicht sicherheitsrelevant:** keine Rechteausweitung, kein zusätzlicher Datenabfluss — im
schlechtesten Fall eine falsch eingeordnete Frist, kein Zugriff auf fremde Daten.

---

### OI-61 · Terminrückmeldung: Einstellungen der Terminart wirken rückwirkend auf die Zuverlässigkeit
**Priorität:** niedrig — bewusst so entschieden am 2026-09-15

`responseDeadlineHours()` (`private/helpers/responses.php`) und `responses_enabled`, ausgewertet in
`reliabilityFetchPairs()` (`private/helpers/punctuality.php`),
lesen die Einstellungen der Terminart zum Zeitpunkt der Auswertung, nicht als Schnappschuss je
Termin. Ändert der Admin sie später — etwa schaltet er Rückmeldungen für eine
Terminart erst nachträglich ein oder verschiebt die Frist —, wertet das auch **vergangene** Termine
neu aus. Die Zuverlässigkeit eines Mitglieds für einen bereits gelaufenen Termin kann sich dadurch
nachträglich verschieben, ohne dass sich am tatsächlichen Verhalten des Mitglieds etwas geändert
hätte.

Entschieden wurde, das bewusst in Kauf zu nehmen (Spec
`2026-09-14-terminrueckmeldung-design.md`, Abschnitt 3.5):

- Die Kennzahl ist ab Werk aus (`reliability_enabled`, seit 1.5.1) und wird nur bewusst
  eingeschaltet — wer sie nutzt, sieht auch, wenn sich ihre Grundlage ändert.
- Terminarten ändern sich in der Praxis selten, meist einmalig beim Einrichten.
- Ein Schnappschuss je Termin würde das nachträgliche Bearbeiten einer Terminart verkomplizieren
  (welcher Termin bekäme welchen Stand der Einstellungen?), ohne dass dafür bisher ein Bedarf
  erkennbar wäre.

**Nicht sicherheitsrelevant:** keine Rechteausweitung, kein zusätzlicher Datenabfluss — im
schlechtesten Fall eine nachträglich verschobene Kennzahl.

---

### OI-62 · Feature-Schalter ohne gemeinsame Prüfstelle
**Priorität:** Erledigt am 2026-10-05. Etappe 1 (Zweig `feat/feature-schalter`, Spec
`docs/superpowers/specs/2026-10-05-feature-schalter-design.md`): Liste `FEATURES` in
`private/helpers/features.php`, zentrale Sperre in `api.php`, `403 FEATURE_DISABLED`, Feld
`features` in `me`. Etappe 2 (Zweig `feat/feature-schalter-2`, Spec
`docs/superpowers/specs/2026-10-05-feature-schalter-etappe-2-design.md`): Schalter
`appointments` und `attendance`, Feld `requires` (Anwesenheit setzt Terminplanung voraus,
Pünktlichkeit und Zuverlässigkeit die Anwesenheit), Teilpfade in Statistik, Export/Import,
Station, Rückmeldungen und Arbeitszeit. Nicht Teil: weitere Schalter (etwa Rückmeldungen
vereinsweit). Ursprünglich niedrig–mittel · aufgenommen am 2026-09-16

Abschaltbare Grundfunktionen gibt es bereits, aber jede wurde einzeln nachgerüstet und wird
anders geprüft:

| Schalter | Prüfung |
|---|---|
| `worktime_enabled` | `isWorktimeEnabled()` über `worktimeSetting()` (`private/helpers/worktime.php`) |
| `punctuality_enabled`, `reliability_enabled` | direkt über `systemSetting()` in `private/helpers/punctuality.php` |
| `responses_enabled` | je Terminart, an mehreren Stellen als Spalte der Zeile geprüft (`appointment_responses.php`, `responses.php`, `punctuality.php`) |
| `station_pin_enabled`, `mail_enabled` | jeweils an ihrem Ort |

Es fehlt eine gemeinsame Stelle — Arbeitstitel `isFeatureEnabled()` —, über die Menü, Routing
und API dieselbe Antwort bekommen. Für Terminplanung und Anwesenheitserfassung, die beiden
Grundfunktionen, gibt es gar keinen Schalter; ein Verein, der EhrenSache nur zur
Arbeitszeiterfassung nutzt, sieht trotzdem die volle Oberfläche.

**Warum das zunehmend drückt:** Jede weitere Funktion aus `FEATURE-IDEAS.md` vergrößert die
Oberfläche für alle Vereine, auch die, die sie nicht brauchen. Ohne zentrale Prüfung wächst
zudem die Wahrscheinlichkeit, dass eine abgeschaltete Funktion im Menü verschwindet, ihr
Endpunkt aber weiter antwortet — das ist dann keine Kosmetik mehr.

**Zu entscheiden:**

- **Eine Prüfstelle oder eine Registrierung?** Eine Funktion `isFeatureEnabled(string $key)`
  wäre schnell gebaut, verlagert die Vollständigkeit aber weiter auf die Aufrufer. Eine Liste
  aller Funktionen mit ihren Ressourcen — analog zu den drei Listen in
  `private/helpers/demo_mode.php`, deren Vollständigkeit ein Test erzwingt — wäre die
  belastbarere Variante und passt zur bestehenden Konvention.
- **Was heißt „aus"?** Nur im Menü verbergen, oder der Endpunkt antwortet mit 403? Nur Letzteres
  ist eine Zusage.
- **Bestehende Daten.** Wird die Arbeitszeit abgeschaltet, sind die erfassten Sitzungen nicht
  weg. Bleiben sie über `my_data` und den Export erreichbar? Vermutlich ja — Abschalten ist
  keine Löschung, und der Auskunftsanspruch endet nicht mit einem Schalter.
- **Reihenfolge.** ~~Sinnvoll gemeinsam mit der Gruppierung der Einstellungen in Untertabs.~~
  **Erledigt am 2026-09-16, soweit die Oberfläche betroffen ist:** Die Untertabs stehen (1.9.0),
  und das Muster ist in ihrer Spec (3.2) festgeschrieben — ein Tab je Funktion, die erste Karte
  trägt den Schalter, abhängige Parameter darunter werden bei „aus“ per `disabled` gesperrt
  (umgesetzt für Zeiterfassung, Stations-PIN und Pünktlichkeit). Offen bleibt der Backend-Teil
  dieses Punktes: die gemeinsame Prüfstelle, 403 statt bloßem Verstecken und Schalter für
  Terminplanung und Anwesenheitserfassung. Die Einstellungsseite muss dafür nur ergänzt, nicht
  erneut umgebaut werden.

**Nicht sicherheitsrelevant:** Alle heutigen Prüfungen greifen, nur eben je Funktion
verschieden. Es geht um die Vollständigkeit künftiger Schalter, nicht um eine Lücke am Bestand.

---

### OI-63 · Rückmeldung für andere: kein Schutzschritt, keine Spur
**Priorität:** mittel · aufgenommen am 2026-09-16 · Schutzschritt erledigt in 1.11.0

`responsesResolveTarget()` (`private/handlers/appointment_responses.php`) erlaubt Admin und
Manager, mit `?member_id=<id>` die Rückmeldung eines **anderen** Mitglieds zu setzen oder zu
löschen. Das ist gewollt — jemand ruft an und sagt ab, der Dirigent trägt es ein. Zwei Dinge
fehlten drumherum:

1. ~~**Kein Schutzschritt in der Oberfläche.**~~ **Erledigt in 1.11.0:** Der
   Rückmeldungs-Dialog öffnet gesperrt; die Aktionsknöpfe fremder Zeilen sind ausgegraut
   (`title="Zum Ändern zuerst entsperren"`), bis das Schloss 🔒 im Spaltenkopf „Aktion" geklickt wird — je
   Dialogöffnung, nicht je Zeile, und beim nächsten Öffnen wieder zu. Die eigene Zeile bleibt
   ohne Entsperren bedienbar (`isOwnMember()`, `public/js/modules/responses.js`). Bewusst nur
   in der Oberfläche: Eine serverseitige Prüfung könnte nur wiederholen, was Rolle und
   Mitgliedsprüfung bereits leisten (siehe „Nicht sicherheitsrelevant" unten) — sie kann nicht
   feststellen, *ob ein Fehlklick vorlag*, nur *ob der Aufruf erlaubt ist*. Das entspricht der
   Einordnung: kein Rechteproblem, sondern ein Bedienschutz gegen den Fehlklick.
2. **Keine Spur.** Weder `appointment_responses` noch ein Protokoll hält fest, dass *jemand
   anderes* geschrieben hat. Nachträglich ist nicht unterscheidbar, ob ein Mitglied selbst
   abgesagt oder der Manager es für es getan hat — und auch nicht, wer. Die Arbeitszeit löst
   dieselbe Frage seit 1.2.0 über `work_session_log`. **Offen.**

Das wiegt schwerer, seit die Rückmeldung in die Zuverlässigkeitskennzahl einfließt (1.7.0): Ein
fremder Eintrag verschiebt eine Kennzahl, die einer Person zugerechnet wird.

**Zu entscheiden:**

- ~~**Schutzschritt:**~~ **Erledigt in 1.11.0** — ausdrückliches Entsperren je Dialog, die
  stärkere der beiden erwogenen Varianten, passend zum Vier-Augen-Gedanken aus
  [OI-3](#oi-3--vier-augen-prinzip-bei-manager-nachträgen). Nur UI-seitig (siehe oben).
- **Spur:** Reicht ein Feld `entered_by` in `appointment_responses` (billig, beantwortet „wer
  war es") oder braucht es ein Protokoll wie `work_session_log` (beantwortet zusätzlich „was
  stand vorher da")? Der Verlauf von Antwortänderungen ist in
  [OI-58](#oi-58--terminrückmeldung-bewusst-nicht-gebaut) bewusst abgelehnt worden — ein Feld
  für die Herkunft ist davon zu unterscheiden und widerspricht dem nicht.
- **Anzeige:** Wird ein fremder Eintrag dem Mitglied gegenüber kenntlich gemacht? Ohne das
  erfährt jemand nie, dass in seinem Namen geantwortet wurde. Mit FI-17
  (`docs/FEATURE-IDEAS.md`) wäre das der natürliche Ort dafür.

**Nicht sicherheitsrelevant im Sinne von `SECURITY.md`:** keine Rechteausweitung — wer das
kann, darf es bereits, und Rolle wie Mitgliedsprüfung greifen. Es fehlt die Nachvollziehbarkeit
einer erlaubten Handlung, nicht ihre Begrenzung.

**Am 2026-09-25 gegen den Code geprüft: die Spur fehlt weiterhin.** Weder das Schema in
`private/setup/ehrensache_db.sql` noch ein Handler kennt ein `entered_by` oder ein Protokoll zu
`appointment_responses`.

---

### OI-64 · Im Kalender lässt sich kein Termin anlegen
**Erledigt** in 1.11.0

**Priorität:** niedrig · aufgenommen am 2026-09-16

`createCalendarDay()` (`public/js/modules/appointments.js`) hängt an einen Tag ohne Termine
keinen Handler. Ein Klick auf den 14. tut nichts; der Weg zu einem neuen Termin führt immer über
den Knopf und das Datumsfeld im Dialog. Erwartet wird von jedem Kalender das Gegenteil.

**Zu entscheiden:** Klick auf einen leeren Tag öffnet den Anlegen-Dialog mit vorbelegtem Datum —
sichtbar nur für Admin und Manager, da ein einfacher Nutzer keine Termine anlegt. Zu beachten
ist, dass Tage **mit** Terminen bereits ein Klickverhalten haben (Popup mit der Terminliste);
beides muss sich vertragen, statt einander zu überlagern.

**Vorschlag vom 2026-09-18:** Kein eigenes Kontextmenü. Es kostet beim leeren Tag einen Klick
mehr, und ein Rechtsklick ist auf dem Telefon nicht auffindbar. Stattdessen:

- **Leerer Tag** → Anlegen-Dialog direkt, Datum vorbelegt.
- **Tag mit Terminen** → das vorhandene Popup (`showAppointmentPopup()`) bleibt und bekommt je
  Termin „Bearbeiten" sowie unten „+ Termin an diesem Tag".

Damit gibt es ein Bedienmuster statt zwei. Für einfache Nutzer bleibt alles wie heute.
**Eingeplant** zusammen mit [FI-7](FEATURE-IDEAS.md#fi-7--terminserien-für-wiederkehrende-proben)
für 1.11.0, nach 1.10.0 — das Popup und der Termin-Dialog werden dort gerade um Ort und Ende
erweitert.

**Nicht sicherheitsrelevant.**

---

### OI-65 · Station: das Ruhebild leuchtet unvermindert weiter
**Priorität:** niedrig · aufgenommen am 2026-09-16

Die Station fällt nach `station_idle_seconds` auf das Ruhebild zurück
(`public/station/js/app.js`), zeigt dort aber unverändert helle Flächen in der Vereinsfarbe.
Ein Tablet, das im Probenraum dauerhaft hängt, brennt damit über Monate dasselbe Bild ein und
zieht rund um die Uhr Strom.

**Zu entscheiden:** Was im Ruhezustand passiert. Drei Stufen, aufsteigend im Aufwand:

1. **Gedämpftes Ruhebild** — nach einer zweiten, längeren Frist dunkle Darstellung mit
   reduzierter Helligkeit. Reines CSS, kein neues Recht, keine API.
2. **Bewegtes Ruhebild** — die Uhr wandert langsam über den Bildschirm, damit nichts einbrennt.
   Wenige Zeilen mehr.
3. **Dunkle Darstellung für die ganze Station** — als Einstellung oder über
   `prefers-color-scheme`. Das berührt die Vereinsfarben und das Branding und ist deshalb eine
   Gestaltungsentscheidung, keine technische.

Zur Energiefrage ehrlich bleiben: Spürbar spart eine dunkle Darstellung nur bei OLED. Die
üblichen Tablets im Vereinsheim haben LCD, dort hilft nur geringere Helligkeit oder ein
abgeschalteter Bildschirm — und Letzteres kann die Web-App nicht, siehe
[OI-32](#oi-32--wake-lock--kiosk-modus). Beides gehört zusammen entschieden: Es wäre
widersprüchlich, den Bildschirm per Wake Lock wachzuhalten und zugleich Strom sparen zu wollen.

**Nicht sicherheitsrelevant.**

---

### OI-66 · `API.md` gegen die echten Antworten prüfen
**Priorität:** erledigt am 2026-09-23 — mit **1.14.0** (`9d6a50a`, `04b8f51`). Alle 31
dokumentierten Lesepfade gegen eine laufende Instanz abgerufen und `API.md` dagegen geprüft: 30
Abweichungen, davon 14 Felder oder Antwortformen, die der Server **nie** geliefert hat — unter
anderem `member_name`/`appointment_title` bei den Anwesenheiten, `{"years": …}` bei
`available_years`, `logo_url` beim Logo-Upload, `{"message": "Admin access required"}` in der
Fehlerbehandlung und alle drei Beispiel-Implementierungen für eigene Geräte (JavaScript, Python,
Arduino schickten Felder, die `totp_checkin` nie gelesen hat; wer den ESP32-Code kopierte, bekam
einen 400er). Alle korrigiert. Die unten offene Frage nach einem Test ist entschieden und
umgesetzt: `tests/suites/api_doc_keys.php` prüft für 20 Lesepfade, dass jeder dokumentierte
Schlüssel in der echten Antwort vorkommt; zusätzliche Felder im Server melden nur INFO.
Nebenbefund behoben: `private/handlers/users.php` las einen Parameter `search`, ohne ihn je zu
verwenden — ein Versprechen ohne Wirkung, entfernt.

Die sieben Stellen, an denen die Dokumentation **weniger** zeigte als der Server liefert, sind am
selben Tag nachgezogen (`04b8f51`): `responses` bei den Terminen, `created_at` bei Termin- und
Tätigkeitsarten, die Blöcke `rate_bands`, `punctuality` und `reliability` bei `statistics` und
`self_approval_blocked` bei `attendance_list` — letzteres samt Erklärung, wann der Server die
Genehmigung des eigenen Antrags abweist (siehe [OI-87](#oi-87--anträge-in-der-anwesenheitsliste-des-dashboards-selbstgenehmigung-nur-ohne-zweiten-verwalter)).

**Restpunkte** (seit 2026-09-24 als eigener Eintrag
[OI-100](#oi-100--api-abgleich-schreibpfade-und-fünf-lesepfade-nicht-bewacht)): Nicht bewacht sind die Schreibpfade sowie `appointment_responses`,
`session_info`, `update_check`, die Terminserien und die Check-in-Endpunkte. Bei `holidays` und `my_open_items.items` vergleicht der Wächter bewusst
nicht die inneren Schlüssel — dort sind Kalenderdaten die Schlüssel beziehungsweise die Felder
hängen am `kind`.

_Aufgenommen am 2026-09-16._

Beim Durchsehen der Dokumentation fiel auf, dass der Abschnitt „Alle Mitglieder abrufen" einen
Endpunkt beschrieb, den es so **nie gab**: eine Antwort `{"members": [...], "pagination": {…}}`
mit Seitenzahl, Gesamtzahl und Einträgen pro Seite, dazu verschachtelte `groups` und
`membership_dates`.

Tatsächlich liefert `GET ?resource=members` ein **nacktes Array**, ohne Umschlag und ohne jede
Paginierung — `private/handlers/members.php` enthält weder `LIMIT` noch `OFFSET` —, und die
Felder heißen anders (`group_ids` und `group_names` als kommagetrennte Zeichenketten,
`is_active_in_period`, `has_pin`, `pin_updated_at`). Serverseitig paginiert im ganzen Projekt
einzig `import_logs`; die Einstellung „Datenreihen pro Seite" wirkt allein im Browser.

**Der Mitglieder-Abschnitt ist korrigiert** (Branch `fix/api-korrekturen`). Offen ist die Frage,
die der Fund aufwirft: **Wie viele der übrigen Abschnitte beschreiben Wunschdenken?** Das
Beispiel sah plausibel aus und stand vermutlich seit der ersten Fassung darin; niemand hat es je
gegen eine laufende Instanz gehalten.

**Zweiter Fall, am selben Tag bestätigt:** Der Abschnitt „Anwesenheitsliste für Termin"
dokumentiert ein Array `attendance` mit `member_name` und `group_name`. Geliefert wird
`members`, und die Einträge tragen `name`, `surname`, `groups`, `record_id`, `checkin_source`.
Gegen die Testinstanz nachgestellt (Termin 104, HTTP 200): Schlüssel `appointment` und
`members`. Gemeldet aus dem parallelen Untergruppen-Vorhaben, das diesen Abschnitt in seiner
Dokumentationsaufgabe mitzieht — zwei unabhängige Funde an zwei Abschnitten machen den
Verdacht zur Regel.

**Warum das mehr als Kosmetik ist:** `API.md` ist die einzige Beschreibung der Schnittstelle für
alles, was nicht die mitgelieferte Oberfläche ist — eigene Skripte, die ESP32-Geräte, ein
späterer Fremdzugriff. Ein erfundenes Antwortformat fällt dort erst zur Laufzeit auf, und zwar
beim Anwender, nicht beim Entwickler.

**Zu tun:** Ressource für Ressource gegen die Testinstanz abrufen und Form, Feldnamen und
Statuscodes abgleichen. Der Weg steht schon: `tests/lib/api.php` spricht mit jeder Rolle, ein
kurzes Skript genügt je Endpunkt. Vorrangig die Lesepfade mit Beispielantwort in der
Dokumentation; Schreibpfade brauchen eine Welt zum Anlegen und Aufräumen.

**Zu entscheiden:** ob am Ende ein **Test** die Übereinstimmung festhält — etwa eine Suite, die
jeden in `API.md` ausgewiesenen Antwortschlüssel gegen eine echte Antwort prüft. Das wäre der
einzige Weg, der die Dokumentation dauerhaft ehrlich hält; es ist aber ein eigenes Vorhaben und
kein Nebenprodukt der Sichtung.

**Nicht sicherheitsrelevant:** falsche Dokumentation, keine falsche Berechtigung. Zu prüfen ist
allerdings, ob irgendwo **mehr** Felder beschrieben sind als der Server herausgibt — dann steht
dort ein Versprechen, das eine spätere Umsetzung einzulösen versuchen könnte.


---

### OI-67 · Offene Ansichten merken nicht, dass sich Daten geändert haben
**Priorität:** mittel · aufgenommen am 2026-09-16

Legt ein Manager im Dashboard einen Termin für heute an, während auf dem Telefon die
Check-in-PWA bereits geöffnet ist, fehlt dieser Termin in der Auswahl „Termin wählen …". Er
erscheint erst, wenn die Seite neu geladen wird.

**Der Service Worker ist es nicht.** `public/checkin/service-worker.js` hält nur den App-Rahmen
vor ([OI-43](#oi-43--offline-betrieb-der-check-in-pwa), Stufe 1); Antworten der API gehen
immer ans Netz. Der veraltete Stand steckt im JavaScript-Zustand der laufenden Seite: `loadCheckinAppointments()`
(`public/checkin/js/app.js`) läuft genau zweimal — beim Anmelden bzw. beim Start mit
gespeichertem Token und nach einem erfolgreichen Check-in. Danach nie wieder.

**Korrektur vom 2026-09-25.** Hier stand: „Der einzige `visibilitychange`-Hörer der Datei
richtet den Sekundentakt der Uhr neu aus und holt keine Daten.“ Das gilt nicht mehr. Mit FI-17
(1.13.0) lädt derselbe Hörer beim Zurückkehren die **offenen Punkte** nach und nennt im
Kommentar ausdrücklich die „Regel aus OI-67“ als Begründung. Weg 1 unten ist damit nicht mehr
hypothetisch, sondern für eine Liste gebaut und im Betrieb — die Terminauswahl, also der
beobachtete Fall, hat ihn nicht. Das senkt den Aufwand und macht es zugleich schwerer zu
begründen, warum es bei einer Liste bleibt.

Eine PWA ist als Dauergast gebaut — sie bleibt auf dem Telefon tagelang offen —, und
genau dort fällt das auf.

**Gegenprobe im selben Modul:** Der Entschuldigungsdialog macht es richtig, `openExceptionModal()`
ruft `loadAppointments()` bei jedem Öffnen. Es fehlt also keine Technik, sondern eine Regel,
wann nachgeladen wird.

**Stand Dashboard seit 2026-09-30:** Der Bereichswechsel lud bis dahin jeden Bereich erzwungen
neu und war damit unbeabsichtigt der Weg, auf dem fremde Änderungen ankamen. Er nimmt jetzt den
Cache; `CACHE_TTL` ist dafür von zehn auf zwei Minuten gesenkt. Fremde Änderungen sind im
Dashboard damit höchstens zwei Minuten alt — entschärft, nicht gelöst. Der Absatz unten
beschreibt den Stand davor.

**Dasselbe Thema im Dashboard, andere Wurzel:** `dataCache` in `public/js/modules/ui.js` hält
Mitglieder, Termine, Aufzeichnungen, Ausnahmen und Arbeitszeiten zehn Minuten (`CACHE_TTL`).
`invalidateCache()` greift nach **eigenen** Mutationen; ändert ein *anderer* Benutzer etwas,
greift nichts. Zwei Manager an zwei Rechnern sehen bis zu zehn Minuten lang verschiedene Listen.
Bisher nicht als Fehler gemeldet, aber derselbe Sachverhalt — und der Grund, warum das hier als
eine Frage steht und nicht als zwei.

**Zu tun, vor jeder Lösung:** sichten, an welchen Stellen ein einmal geladener Stand beliebig
alt werden kann. Kandidaten sind alle Listen, die beim Start einmal gefüllt und danach nur nach
eigener Mutation erneuert werden — in der Check-in-PWA neben der Terminauswahl auch
Tätigkeitsarten und Einstellungen (`clientSettings`), in der Station die Mitgliederliste, im
Dashboard jeder Schlüssel des `dataCache`.

**Zu entscheiden,** aufsteigend im Aufwand:

1. **Beim Zurückkehren neu laden** — `visibilitychange` und `pageshow` lösen einen Nachlauf der
   Ladefunktionen aus. Wenige Zeilen, keine API-Änderung, deckt den beobachteten Fall
   vollständig ab (das Telefon wird aus der Tasche geholt, *dann* wird eingecheckt). Deckt
   **nicht** den Fall ab, dass die Seite ununterbrochen im Vordergrund liegt.
2. **Kurzes Nachladeintervall für die Terminauswahl**, etwa alle paar Minuten, solange die Seite
   sichtbar ist. Der Master-Tick (`tick()`) ist vorhanden und wäre der Aufhänger.
3. **Änderungsstempel serverseitig** — die Frage nach dem Dirty-Flag. Ein Flag *pro Client* gibt
   es nicht ohne Zustand auf dem Server; realistisch ist ein Stempel je Ressource, den eine
   offene Seite billig abfragt und nur bei Abweichung die volle Liste nachlädt. Der Haken ist
   die Datenbank: `appointments`, `members`, `records` und `exceptions` haben **kein**
   `updated_at` (nur `system_settings`, `work_sessions` und `appointment_responses` führen
   eines). Ein belastbarer Stempel bedeutet also eine Schemaänderung samt Migration; der billige
   Ersatz aus `MAX(id)` und Zeilenzahl erkennt Anlegen und Löschen, aber keine Bearbeitung.

**Verworfen, bevor es vorgeschlagen wird:** Push über SSE oder WebSocket. Das setzt einen
dauerhaft laufenden Prozess voraus und passt nicht zu PHP auf dem Standard-Hosting, für das
diese Anwendung gebaut ist.

**Nicht sicherheitsrelevant:** veraltete Anzeige, keine falsche Berechtigung. Der Server prüft
jeden Check-in unabhängig von dem, was die Auswahlliste zeigt — ein fehlender Eintrag führt
höchstens dazu, dass der automatische Terminabgleich greift oder der Check-in abgewiesen wird.

---

### OI-68 · „Mein Profil“: falscher Kartentitel, scheinbar gesperrtes Feld, veralteter Hinweistext
**Priorität:** erledigt am 2026-09-17 — mit 1.9.1, alle drei Punkte

Drei kleine Ungenauigkeiten auf der Profilseite, beim Umbau der Einstellungen (1.9.0) aufgefallen
und dort nur im Abgrenzungsabschnitt der Spec notiert. Keine davon ist ein Fehlverhalten des
Servers — alle drei führen den Nutzer in die Irre.

1. **Der Kartentitel nennt die falsche Anwendung.** Die Karte heißt „API-Token für
   Zeiterfassung“ ([`index.html:210`](../public/index.html)), der Text darunter erklärt: „Der
   API-Token wird für die Check-In App benötigt.“ Der Token ist der Zugang zur Check-in-PWA, die
   Zeiterfassung ist nur eine ihrer Funktionen und obendrein abschaltbar. Wer die Zeiterfassung
   nicht nutzt, hält den Token für überflüssig.

2. **Die Formatauswahl bei „Meine Daten“ sieht gesperrt aus, ist es aber nicht.** Das `<select>`
   trägt inline `background: #f8f9fa; cursor: not-allowed`
   ([`index.html:154`](../public/index.html)) — dieselbe Optik wie die echten Nur-Lese-Felder
   darüber (E-Mail, Rolle, verknüpftes Mitglied). Ausgewertet wird es sehr wohl:
   `downloadMyData()` liest den Wert ([`profile.js:279`](../public/js/modules/profile.js)). Wer
   die CSV will, probiert es gar nicht erst.

3. **Der Bestätigungsdialog zählt zu wenig auf.** Er nennt „Stammdaten, Anwesenheiten, Ausnahmen,
   Gruppenzugehörigkeiten“ ([`profile.js:277`](../public/js/modules/profile.js)). Tatsächlich
   enthält die Auskunft außerdem Mitgliedschaftszeiträume, Terminrückmeldungen, Arbeitszeiten samt
   Änderungshistorie sowie Pünktlichkeit und Zuverlässigkeit — seit OI-50 in **beiden** Formaten.
   Für eine Auskunft nach Art. 15 DSGVO ist eine zu kurze Aufzählung die unangenehmere Richtung:
   Sie erweckt den Eindruck, es werde weniger gespeichert, als es der Fall ist.

**Behoben am 2026-09-17** (1.9.1), alle drei. Der Dialog nennt jetzt keine Datenarten mehr,
sondern nur noch: „Die Datei enthält alles, was zu Ihnen gespeichert ist." Das ist die einzige
Formulierung, die beim nächsten Feature nicht wieder veraltet — und für eine Auskunft nach
Art. 15 DSGVO die richtige Richtung.

**Nicht Teil dieses Punktes: der Umbau der Seite.** Bis 2026-09-22 war vorgesehen, „Mein Profil“
zu „Mein Konto“ mit eigenen Reitern zu machen (entschieden am 2026-09-15, Abschnitt 8 der Spec
`docs/superpowers/specs/2026-09-16-einstellungen-untertabs-design.md`), ausgelöst durch die
Sammelkarte aus [FI-17](FEATURE-IDEAS.md#fi-17--offene-punkte-unter-mein-konto).

**Am 2026-09-23 verworfen — keine Reiter auf der Profilseite.** „Offene Punkte“ ist eine tägliche
Arbeitsfläche, der Rest der Seite (Passwort, Token, PIN, Datenexport) ist Einmal-Kram. Ein Reiter
neben „Konto“ würde zementieren, dass man erst ins Profil muss, um zu sehen, was ansteht.
**Zielzustand stattdessen:** ein eigener Bereich **„Übersicht“** in der Seitenleiste, der die
offenen Punkte trägt und nach dem Anmelden Landeseite wird, während „Mein Profil“ reines Konto
bleibt. Das erspart zugleich das Herauslösen von `.settings-tabs`/`showSettingsTab()` aus der
Einstellungsseite.

**Auslöser ist [FI-6](FEATURE-IDEAS.md#fi-6--benachrichtigungskanal-e-mail-web-push), nicht die
Kartenzahl:** Sobald Benachrichtigungseinstellungen je Mitglied dazukommen, hat die Kontoseite
genug Inhalt und die Übersicht genug Eigengewicht. Das frühere Kriterium „solange die Seite vier
Karten hat“ ist damit überholt.

**Offen dabei:** Wo landen Konten **ohne** verknüpftes Mitglied? Für sie wäre der Bereich leer —
`my_open_items` antwortet in dem Fall mit `member: false` (seit FI-17).

**Nicht sicherheitsrelevant:** Beschriftung und Darstellung, keine Datenänderung, kein
Rechtebezug. Punkt 3 berührt allerdings die Auskunftspflicht und ist deshalb der wichtigste der
drei.

---

### OI-69 · `PUT` auf Termine ist eine Vollersetzung — ein Teil-Update nullt Titel und Terminart
**Priorität:** erledigt am 2026-09-17 — mit 1.9.1, und nicht nur bei Terminen: Die drei als
„bisher nicht angesehen" vermerkten Ressourcen waren **alle** betroffen.

Dieselbe Familie wie [OI-54](#oi-54--put-auf-terminarten-überschreibt-nicht-mitgeschickte-felder),
nur bei `appointments` — dort geblieben, als die beiden Typ-Ressourcen in 1.8.0 umgestellt wurden.

Der `PUT`-Zweig ([`appointments.php:236`](../private/handlers/appointments.php)) baut `$data`
sauber über `isset()` aus den erlaubten Feldern. **Danach greift er unbedingt auf Felder zu, die
darin fehlen dürfen:**

| Stelle | Verhalten bei fehlendem Feld |
|---|---|
| `$newDateTime = $data->date . ' ' . $data->start_time` (Z. 247) | Notice, Vergleichswert wird `" "` |
| Konfliktprüfung mit `$data->type_id ?? null` (Z. 259) | `type_id = NULL` trifft nie — die Dublettenprüfung fällt still aus |
| `UPDATE … SET title=?, type_id=?, …` mit `$data->title` (Z. 285–287) | Notice `Undefined property: stdClass::$title`, gespeichert wird `NULL` |

Auffällig ist der Bruch mitten in der Funktion: `description` wird drei Zeilen über dem `UPDATE`
sorgfältig über `isset()` abgesichert, `title` und `type_id` nicht.

**Die schwerere Folge nennt nicht der Titel, sondern die Terminart.** Ein Termin ohne `type_id`
hat keine Gruppenzuordnung mehr — er verschwindet aus den Listen der Mitglieder, die ihn über
Terminart → Gruppe gesehen hätten, und zählt in keiner Auswertung mehr mit. Der fehlende Titel
fällt sofort auf, die fehlende Terminart nicht.

**Wie es aufgefallen ist:** beim Test der Untergruppen-Korrektur (1.9.0) in der parallelen
Sitzung — dort wurde ein Termin per Direkt-`PUT` verschoben und danach vollständig
wiederhergestellt. **Im Code belegt, nicht nachgestellt:** Für eine Reproduktion müsste ein echter
Termin verändert werden; die Zeilen oben sind eindeutig genug.

**Warum es im Betrieb bisher niemanden getroffen hat:** Die eigene Oberfläche schickt bei jedem
`PUT` alle fünf Felder mit ([`appointments.js:704`](../public/js/modules/appointments.js)). Wie
bei OI-54 trägt also allein die Disziplin des Aufrufers, dass nichts verloren geht — und `API.md`
weist die Vollersetzung nicht aus.

**Zu tun:** Dynamisches `UPDATE` wie bei `members`, `appointment_types` und `activity_types`
(1.8.0) — nur schreiben, was der Request enthält. Dazu die Konfliktprüfung: Fehlen `date` oder
`start_time`, gehören die gespeicherten Werte als Grundlage genommen, statt mit `" "` zu
vergleichen. `API.md` nachziehen, wie bei den beiden Typ-Ressourcen geschehen.

**Geprüft am 2026-09-17 — alle drei betroffen:**

| Ressource | Was ein Teil-Update zerstörte |
|---|---|
| `records` | `member_id`, `appointment_id` und `status` wurden genullt. Weil `NULL != member_id` als „geändert" galt, lief der Datensatz zusätzlich in die Dublettenprüfung |
| `exceptions` | `reason` und `requested_arrival_time` verschwanden bei jedem Genehmigen oder Ablehnen — `API.md` dokumentierte genau diesen Aufruf (`{"status": "approved"}`) als richtigen Weg |
| `membership_dates` | `start_date` wurde genullt, `status` fiel auf `active` zurück. Wer nur das Enddatum nachtrug, führte einen beendeten Zeitraum danach wieder als laufend |

**Behoben am 2026-09-17** in allen vier Ressourcen, dazu die Konfliktprüfung (sie rechnet jetzt
mit dem Zustand **nach** dem Update) und `404` statt Erfolg bei unbekannter `id`.

**Nebenbei richtiggestellt:** Der Feldaufbau nutzt `property_exists` statt `isset`. Ein
ausdrückliches `null` ist eine Angabe („Beschreibung löschen"), ein fehlendes Feld ist keine —
`isset()` warf beides in denselben Topf. Bei `records` bleiben „fehlt" und „ist leer" bewusst
verschieden: Ein Leerstring löscht die Ankunftszeit weiterhin, ein fehlendes Feld lässt sie
stehen. Beide Fälle stehen als Gegenprobe nebeneinander in der Suite.

**Acht neue Fälle** in `tests/suites/partial_update_api.php`, alle gegen den alten Stand rot.

**Nicht sicherheitsrelevant:** setzt ein Konto mit Schreibrecht auf Termine voraus (Admin oder
Manager) und erweitert keine Rechte. Es zerstört Daten, die derselbe Aufrufer ohnehin ändern
dürfte.

---

### OI-70 · Statistik nach Untergruppe rechnet nicht
**Priorität:** erledigt am 2026-10-02 — veröffentlicht mit 1.20.0 ·
aufgenommen am 2026-09-17

**Erledigt am 2026-10-02** nach Spec
`docs/superpowers/specs/2026-10-01-register-statistik-besetzung-design.md`, am selben Tag nach
einem Praxistest korrigiert durch
`docs/superpowers/specs/2026-10-02-register-gruppe-besetzung-design.md`, zusammen mit der
Besetzung je Register aus [FI-14](FEATURE-IDEAS.md#fi-14--untergruppen-register-und-besetzungsübersicht).
Alle Statistikabfragen lesen aus einer gemeinsamen Soll-Menge (`private/helpers/expected_pairs.php`,
`fdfabb5`).

**Endstand:** Ein Register gehört zu einer oder mehreren gewöhnlichen Gruppen (Tabelle
`subgroup_parents`, `parent_group_ids` an `member_groups`, ohne Vererbung). Seine Tabelle rechnet
über die Mitglieder des Registers und die Termine, die über das Register selbst oder eine seiner
Gruppen kommen; Spalten sind die Terminarten des Registers und seiner Gruppen (`150e1a8`). Ein
Register ohne Gruppe hat keine Tabelle; mit Filter darauf sind auch die Kopfzahlen leer
(`ef953ec`). `statistics[]` trägt `is_subgroup` und `parent_group_names`; die Unterzeile lautet
„<Oberbegriff> von Aktive, Jugend: Termine von Aktive, Jugend und eigene Termine“ (`0a17944`),
der Anwesenheitsbericht trägt denselben Zusatz in der Überschrift.

**Warum korrigiert:** Die erste Fassung rechnete über alle Termine aller Gruppen der Mitglieder.
In den Demodaten stehen alle sechs Vorstandsmitglieder auch in einem Register — die
Registertabelle bekam eine Spalte „Vorstandssitzung“, und die Sitzungen zählten in die
Registerquote. Ebenso ein Doppelspieler: Die Registerprobe seines anderen Registers wurde zur
Spalte. Die Verbindung Register → Gruppe beseitigt beides.

Die Antworten auf die Fragen unten: Es zählen die Termine des Registers und seiner Gruppen; ein
Doppelspieler steht in beiden Registertabellen voll; Pünktlichkeit und Zuverlässigkeit rechnen
mit Filter auf ein Register über denselben Bereich. Nebenbei fiel die Jahresregel auf
([OI-114](#oi-114--statistik-zählte-termine-vor-eintritt-und-nach-austritt)), offen blieb
[OI-115](#oi-115--gruppenzugehörigkeit-ohne-zeitachse) (inzwischen erledigt, unveröffentlicht). Abgesichert durch
`statistics_subgroups_api` (Welt mit drei Gruppen und Registern mit zwei, keiner und einer
Gruppe), `subgroup_parent_api` und die Gleichheitsprüfung `tests/db/verify_statistics_parity.php`
— die meldet für gewöhnliche Gruppen nur die Abweichungen aus OI-114, für die Demo-Register nach
der Umstellung **keine** Tabellen mehr (sie stehen ohne Gruppe, gewollt). Veröffentlicht mit
1.20.0 samt Migrationsschritt ([OI-116](#oi-116--migrationsschritt-für-subgroup_parents-fehlt)).

Der Text darunter ist der Stand vor der Umsetzung.

Wählt man in der Statistik eine Gruppe, die als Untergruppe markiert ist (im Musikverein das
Register), bleibt die Auswertung leer. Das ist kein Fehler, sondern die Folge der Datenlage: Die
Statistik ermittelt ihren Bereich über Terminarten und deren Gruppen. Einem Register sind in der
Regel keine Terminarten zugeordnet, also gibt es keine Termine, über die gerechnet werden könnte.
Seit 1.8.0 erklärt ein Hinweis in der Statistik genau das, statt eine stumme leere Tabelle zu
zeigen ([`statistics.js`](../public/js/modules/statistics.js)).

**Entschieden am 2026-09-16:** Die richtige Auswertung soll kommen — gerechnet über die
**Mitglieder** der Untergruppe, ausgewertet über die Termine, zu denen diese Mitglieder über ihre
Zugehörigkeitsgruppen erwartet werden. Das ist die eigentlich interessante Auskunft („wie
zuverlässig ist das Register Klarinette?“) und der Grund, warum die Gliederung überhaupt gebaut
wurde.

**Warum es eine eigene Spec braucht:** Die Auswertung läuft heute konsequent über Terminarten. Ein
zweiter Weg daneben wirft Fragen auf, die zusammenpassen müssen: Welche Termine zählen für ein
Register — alle, zu denen seine Mitglieder erwartet werden, oder nur die der Terminarten, denen es
selbst zugeordnet ist? Wie verhält sich die Zuverlässigkeit aus 1.5.1 dazu? Und wie zählt jemand,
der in zwei Registern steht — einmal je Register oder anteilig? Ohne Antworten darauf entsteht
eine Zahl, der man nicht ansieht, was sie misst.

**Was heute schon geht:** Wer eine Registerstatistik braucht, ordnet das Register einer Terminart
zu (die Registerprobe) — dann rechnet die Statistik für diese Terminart. Das deckt den
Registerproben-Fall ab, nicht die Frage nach der Zuverlässigkeit eines Registers über alle
Termine.

**Berührt:** `private/handlers/statistics.php`, `private/helpers/punctuality.php`,
`private/helpers/attendance.php`, `public/js/modules/statistics.js`. Siehe auch
[FI-14](FEATURE-IDEAS.md#fi-14--untergruppen-register-und-besetzungsübersicht) — dort bleibt die
Besetzungsübersicht mit Sollstärke offen, die auf derselben Gliederung aufsetzt, aber eine andere
Frage beantwortet.

**Am 2026-09-25 gegen den Code geprüft: unverändert.** `statistics.php` und
`punctuality.php` kennen `is_subgroup` nicht; die Auswertung läuft weiter allein über
Terminarten, und `statistics.js` zeigt bei einer Untergruppe nach wie vor nur den erklärenden
Hinweis.

---

### OI-71 · Zwei Kleinigkeiten in den Dashboards
**Priorität:** erledigt am 2026-09-17 — mit 1.9.1, beide Punkte

Aus dem manuellen Test zum Untergruppen-Vorhaben (2026-09-16), bewusst zurückgestellt, weil ohne
Bezug zu diesem Vorhaben:

1. **Mitglieder-Dashboard: die Zahl der inaktiven Mitglieder fehlt.** Die Kennzahlenkarte zeigt
   das Häkchen für inaktive Mitglieder, aber nicht, wie viele es sind. Wer wissen will, wie viele
   Karteileichen im Bestand stehen, muss filtern und zählen.
2. **Statistik-Dashboard: kein „Filter zurücksetzen“.** Andere Ansichten haben einen Knopf dafür,
   die Statistik nicht — nach mehreren gesetzten Filtern bleibt nur, sie einzeln zurückzustellen
   oder die Seite neu zu laden.

**Behoben am 2026-09-17** (1.9.1).

**Beim Bauen zeigte sich ein zweiter Boden:** Die Kennzahlen rechneten über die **gefilterte**
Liste. Aus ihr gerechnet, hätte die neue Zahl genau dann 0 gezeigt, wenn das Häkchen daneben aus
ist — also immer dann, wenn jemand die Frage nach den Karteileichen überhaupt stellt. Beide
Zahlen kommen jetzt aus dem Gesamtbestand des gewählten Jahres; die Tabelle darunter zeigt das
Filterergebnis ohnehin.

Das Zurücksetzen in der Statistik lässt das Jahr stehen — wie bei den anderen Ansichten, deren
Knopf ebenfalls nur die Filterleiste meint.

**Nicht sicherheitsrelevant:** beides reine Anzeige und Bedienung.

---

### OI-72 · Zwei Reste aus der PWA-Überarbeitung
**Priorität:** erledigt am 2026-09-30 — mit **1.19.0** · aufgenommen am 2026-09-17

**Punkt 2 erledigt am 2026-09-30** (`0aa83e6`, veröffentlicht mit **1.19.0**), im Browser gemessen: bei 320 px vorher 109 px je Knopf und zweizeilig, nachher 125 px und einzeilig (`@media (max-width: 359px)`: Dialog 94 % breit, Rand 20 px). Punkt 1 war verworfen — **OI-72 ist damit abgeschlossen.**

Aus der Arbeit an der Check-in-PWA für 1.9.1 (`8f47006`, `044797d`), dort bewusst
zurückgestellt und nicht release-blockierend. Hier festgehalten, damit sie nicht allein in
einer Sitzungsnachricht stehen.

1. ~~**Die Trennlinie zwischen den Antwortgruppen fehlt im Dashboard.**~~ **Verworfen am
   2026-09-17 (Nutzerentscheidung): Im Dashboard genügt die vorhandene graue Zeile.** Der
   Befund als solcher stimmte und wurde bestätigt: `namesListHtml()`
   ([responses.js](../public/js/modules/responses.js)) erzeugt dieselben
   `.response-name-group`-Blöcke wie die PWA, und die Regel
   `.response-name-group + .response-name-group { border-top: ... }` steht allein in
   ([checkin/css/style.css](../public/checkin/css/style.css)). Nachgezogen wird sie trotzdem
   nicht — im Dashboard gliedern der größere Abstand und die graue Gruppenzeile
   (`.response-group-row`) bereits ausreichend.

   Dieselbe Frage wie bei OI-68: Zwei Oberflächen teilen sich ein Markup, aber nicht sein CSS.
   Beim nächsten gemeinsamen Baustein gehören die Klassen nach `css/components/`, statt sie zu
   verdoppeln.

2. **„Antrag stellen" bricht bei 320 px auf zwei Zeilen um.** Im Dialog „Nachträglicher Antrag";
   ab 360 px einzeilig. **Übernommen aus der PWA-Sitzung, hier nicht nachgestellt** — der Knopf
   sitzt in einem geschlossenen Modal und lässt sich ohne Anmeldung nicht messen.

**Nicht sicherheitsrelevant:** beides Darstellung.

---

### OI-73 · `:has()`-Selektor hängt an einer Inline-Schreibweise
**Erledigt am 2026-09-23** — mit 1.13.0 (Nachtrag zu OI-86): Der Sonderbau der Statistik-
Filterkarte ist entfallen, Task 3 hat `.filter-grid` samt beider `:has()`-Regeln und der
unbenutzten Klassen `single-filter`/`dual-filter` aus `content.css` gelöscht.

[sections/content.css](../public/css/sections/content.css) schaltet die Spaltenzahl der
Statistik-Filterkarte über

```css
.filter-grid:has(#statMemberFilterGroup[style*="display: none"])
```

Der Selektor trifft auf die **Zeichenfolge** des Inline-Styles. `statistics.js` setzt ihn heute
als `display: none` mit Leerzeichen; schriebe jemand `display:none`, griffe die Regel
stillschweigend nicht mehr, und die Karte bliebe zweispaltig mit einer leeren Spalte.

Darunter stehen bereits `.filter-grid.single-filter` und `.filter-grid.dual-filter` — zwei
Klassen, die genau dafür gedacht waren und die niemand setzt. Der saubere Weg wäre, sie in
`statistics.js` zu vergeben und die beiden `:has()`-Regeln zu entfernen.

**Nicht dringend:** Der heutige Zustand funktioniert. Es ist eine Falle für den Nächsten, kein
Fehler. Aufgefallen bei den Filterleisten für 1.9.2 (Spec
`2026-09-17-dashboard-filterleisten-design.md`), dort bewusst nicht mitgenommen.

---

### OI-74 · Der Cache-Bust erreicht nur einen Teil der Dateien
**Priorität:** erledigt am 2026-10-05 — mit der Version im Pfad (OI-120): Jede CSS- und JS-Datei
von Dashboard und Anmeldeseite trägt die Version über ihren Pfad, auch ohne `mod_headers`.
Unveröffentlicht auf `feat/oi-120-version-im-pfad`. · aufgenommen am 2026-09-18

Jede HTML-Einstiegsseite hängt `?v=<version>` an ihre Assets, und `tests/suites/assets.php`
erzwingt, dass der Wert zu `version.json` passt. Im Dashboard erreicht das aber nur einen
Bruchteil dessen, was sich ändert:

- `public/index.html` bindet ein einziges Stylesheet ein, `css/main.css?v=…`. `main.css` lädt
  alles Weitere per `@import url('…')` **ohne** Parameter — `components/*.css` und
  `sections/*.css` bleiben vom Versionssprung unberührt.
- Die ES-Module unter `js/modules/` tragen gar keinen Parameter; sie werden per `import`
  nachgeladen, nicht per `<script src>`. `public/.htaccess` begründet, warum ein Query an den
  Modulen doppelte Modulinstanzen erzeugen würde.

Die PWA und die Station sind nicht betroffen: Sie binden je ein Stylesheet und ein `app.js`
direkt ein, beide mit Parameter.

Praktisch fällt das nicht auf, weil [public/.htaccess](../public/.htaccess) für `.css`, `.js`
und `.html` `Cache-Control: no-cache, must-revalidate` setzt — der Browser fragt ohnehin jedes
Mal nach. Der Block steht aber in `<IfModule mod_headers.c>`. Auf einem Hosting ohne
`mod_headers` fehlen damit der Header **und** ein wirksamer Cache-Bust; ein Mitglied sähe nach
einem Update alte Oberfläche zu neuer Logik, bis sein Browser-Cache von selbst verfällt.

**Mögliche Antworten**, keine ohne Preis:

- Die `@import`-Zeilen in `main.css` mit demselben Parameter versehen — ohne Build-Kette nur von
  Hand pflegbar; `assets.php` müsste `main.css` mitprüfen.
- Die Teil-Stylesheets einzeln in `index.html` einbinden — 21 (Stand 1.17.1) `<link>`-Zeilen statt einer.
- Für die Module eine Import-Map mit versionierten Pfaden — sauber, aber ein neues Konzept im
  Projekt.

Entschieden ist nichts. Aufgefallen, als die Spec für 1.9.2 den Versionssprung zunächst mit
dem Cache begründete; die Begründung hielt der Prüfung nicht stand.

**Nicht sicherheitsrelevant:** betrifft nur die Aktualität der Oberfläche.

---

### OI-75 · CSV-Import ändert Serientermine, ohne sie abzulösen
**Priorität:** erledigt am 2026-09-22 — mit **1.12.0** (`100e054`). Entschieden: ablösen nur bei
tatsächlicher Änderung. `importAppointments()` vergleicht Titel, Beschreibung und, falls die Datei
sie führt, Ort und Ende über `appointmentFieldsChanged()` (`private/helpers/appointment_rules.php`,
dieselben Regeln wie `appointmentFieldChanged()` beim `PUT`) und setzt dann `is_detached = 1`. Ein
Reimport derselben Werte, auch als `19:30` statt `19:30:00`, löst nicht ab. Tests:
`tests/suites/import_series_api.php`. Nebenbei in `API.md` korrigiert: `type` steht beim Import
in der Query, nicht im Formular.

`importAppointments()` (`private/handlers/import.php`) erkennt einen bestehenden Termin über
Terminart, Datum und Startzeit (`WHERE type_id = ? AND date = ? AND start_time = ?`) und
aktualisiert ihn dann per `UPDATE` — Titel und Beschreibung immer, Ort und Ende, wenn die Datei
die Spalte führt. `series_id` und `is_detached` bleiben dabei unberührt: Ein Serientermin, den der
Import verändert, sieht sich weiterhin als „folgt der Serie".

**Wirkung:** Ändert eine spätere Serienaktion „Dieser und alle folgenden" (`PUT
appointment_series`, siehe `API.md`) danach dieselben Felder,
überschreibt sie die per Import eingespielten Werte wieder — stillschweigend, ohne Warnung. Der
umgekehrte Fall (Import nach einer Serienänderung) betrifft dagegen nur den einen importierten
Termin und ist unauffällig.

**Zu entscheiden:** Beim Import ablösen (`is_detached = 1`, wie ein Einzel-`PUT`) oder nicht.
Dafür spricht Konsistenz mit `PUT appointments`; dagegen, dass ein reiner CSV-Reimport (dieselben
Werte erneut) heute keine Änderung ist und auch keine sein sollte — `appointmentFieldChanged()`
wird hier nicht gerufen, der Import setzt also selbst bei identischen Werten ab, sobald sich das
ändert.

**Nicht sicherheitsrelevant.**

---

### OI-76 · Wettlauf zweier gleichzeitiger Einzel-Löschungen kann einen Ausfall verlieren
**Priorität:** erledigt am 2026-09-30 — mit **1.19.0** · aufgenommen am 2026-09-21

**Erledigt am 2026-09-30** (`de56e79`, veröffentlicht mit **1.19.0**): `seriesAddExdates()` sperrt die Serienzeile (`SELECT … FOR UPDATE`) in einer eigenen kleinen Transaktion bzw. in der des Aufrufers. **Die Einschätzung „selten“ war zu mild:** Ein neuer Test löscht 16 Termine in Viererblöcken per `curl_multi` — mit dem alten Stand gingen in 3 von 3 Läufen 3 bis 7 Ausfälle verloren, mit Sperre 3 von 3 grün.

`DELETE appointments` (`private/handlers/appointments.php`) trägt das Datum eines gelöschten
Serientermins über `seriesAddExdates()` (`private/helpers/appointment_series.php`) in `exdates`
der Serie ein: lesen (`seriesLoad()`), im PHP-Array ergänzen, komplett zurückschreiben
(`seriesSaveExdates()`) — ohne `SELECT … FOR UPDATE` und ohne eigene Transaktion. Dasselbe gilt
seit 1.11.0 für `PUT appointments` mit Datumsänderung (`appointments.php`, Aufruf von
`seriesAddExdates()` nach dem UPDATE).

**Wettlauf:** Löschen zwei Anfragen nahezu gleichzeitig zwei **verschiedene** Termine derselben
Serie, können beide `seriesLoad()` vor der ersten `seriesSaveExdates()` lesen. Die zweite
schreibt dann ihren Stand (Ausgangsliste plus ihr eigenes Datum) über den der ersten — deren
Datum fehlt danach in `exdates`. Beide Termine sind trotzdem gelöscht (`DELETE FROM appointments`
läuft unabhängig davon), nur der Ausfall-Eintrag der zuerst geschriebenen Anfrage geht verloren:
„Serie fortsetzen" würde diesen Tag dann erneut anlegen, obwohl der ursprüngliche Termin bewusst
gelöscht wurde.

**Selten** — zwei Löschungen derselben Serie innerhalb von Millisekunden sind ein
Admin-Doppelklick oder zwei gleichzeitig arbeitende Verwalter, kein Alltagsfall.

**Zu tun:** `seriesAddExdates()` (bzw. beide Aufrufe in `appointments.php`: im `DELETE`-Zweig und
im `PUT`-Zweig nach dem UPDATE) in eine kleine
Transaktion mit `SELECT … FOR UPDATE` auf die Serienzeile fassen — wie `seriesFollowing()` es für
die Serienaktionen bereits tut (siehe dessen Kommentar zur `FOR UPDATE`-Sperre).

**Nicht sicherheitsrelevant.**

---

### OI-77 · Offene Zeitkorrektur kann an einer verschobenen Serie scheitern
**Priorität:** niedrig · aufgenommen am 2026-09-21

Ein Mitglied beantragt für einen künftigen Serientermin ohne erfasste Anwesenheit eine
Zeitkorrektur (`exceptions`, `exception_type = 'time_correction'`, noch `pending`). Die
gewünschte Ankunft wird beim Anlegen **und** bei jeder weiteren Änderung (auch der Genehmigung)
gegen den *aktuellen* Termin geprüft (`arrivalWithinAppointmentWindow()`,
`private/handlers/exceptions.php`, im `POST`- und im `PUT`-Zweig).

`PUT appointment_series` „Dieser und alle folgenden“ (`seriesHandleUpdateFollowing()`,
`private/handlers/appointment_series.php`) schützt vor dem Mitziehen von `start_time` nur, wenn
bereits **Anwesenheit** erfasst ist (`appointmentHasAttendance()` prüft ausschließlich
`records`) — eine offene Zeitkorrektur allein hält den Beginn nicht fest, sie zählt bewusst nicht
als „Termin mit Daten“ im engen Sinn dieser Prüfung (siehe Kommentar dort: „ein zukünftiger
Probentermin, zu dem schon zugesagt wurde, muss verschiebbar bleiben“).

**Wirkung:** Verschiebt die Serie den Beginn, bleibt die gespeicherte `requested_arrival_time`
unverändert stehen. Ändert das Mitglied danach nur die Bemerkung, oder genehmigt ein Verwalter
den Antrag unverändert, prüft `arrivalWithinAppointmentWindow()` dieselbe Ankunftszeit erneut —
jetzt gegen den **neuen** Beginn. Eine beim Beantragen gültige Ankunft kann dadurch außerhalb des
Toleranzfensters liegen und die Genehmigung mit `400 "Die angegebene Ankunftszeit liegt zu weit
vom Termin entfernt"` scheitern, obwohl der Antrag zum Zeitpunkt der Beantragung korrekt war.

**Zu entscheiden:** Eine offene Zeitkorrektur beim Verschieben des Beginns automatisch mit
anpassen (schwierig — welcher Bezug gilt: absolute Uhrzeit oder Abstand zum Beginn?), ablösen wie
bei erfasster Anwesenheit, oder die Prüfung beim Genehmigen entschärfen. Betrifft nur den
seltenen Fall einer offenen Zeitkorrektur auf einem noch nicht stattgefundenen Serientermin.

**Nicht sicherheitsrelevant.**

---

### OI-78 · „Serie fortsetzen" bleibt auf einer durch Split abgelösten Serie verfügbar
**Priorität:** niedrig · aufgenommen am 2026-09-21

Ein Split (`POST appointment_series?action=split`, „Regel ändern ab diesem Termin") beendet die
**alte** Serie am Vortag von `from_date` und legt eine **neue** Serie ab `from_date` an — die
alte Serienzeile bleibt bestehen, solange noch ein Termin **vor** `from_date` auf sie zeigt
(`seriesEndFrom()`, `private/helpers/appointment_series.php`).

`renderSeriesBox()` (`public/js/modules/appointments.js`) zeigt „Serie fortsetzen …" für **jeden**
nicht abgelösten Serientermin, unabhängig davon, ob für die Serie inzwischen bereits ein
Nachfolger existiert. Öffnet jemand einen der frühen, noch zur alten Serie gehörenden Termine und
wählt „Serie fortsetzen …", verlängert das die **alte** Serie ab ihrem (durch den Split
verkürzten) `until` — in den Zeitraum, den die **neue** Serie bereits abdeckt.

**Ob daraus wirklich unbemerkte Doppeltermine entstehen, hängt davon ab, worin sich Alt- und
Neu-Serie unterscheiden.** `seriesInsertOccurrences()` prüft jedes Datum erneut gegen
`findAppointmentConflict()` (gleiche Terminart, Beginn innerhalb der Toleranz,
`checkin_tolerance_hours`) — traf der Split nur Terminart oder Uhrzeit und lässt Regel und
Wochentag unverändert, kollidiert die verlängerte alte Serie an denselben Tagen mit den bereits
vorhandenen Terminen der neuen Serie und wird dort **ausgelassen und gemeldet** (`skipped`), wie
bei jeder anderen Kollision auch — kein stiller Doppeltermin, nur eine überraschende Meldung.
**Echte, unbemerkte Doppeltermine entstehen nur, wenn die Dublettenprüfung nicht greift:**
unterscheidet sich die Terminart, oder liegt die Uhrzeit weiter als die Toleranz auseinander,
legt die verlängerte alte Serie zusätzliche Termine an, ohne dass die neue Serie das verhindert.
Änderte der Split zusätzlich den Wochentag, treffen beide Serien ohnehin unterschiedliche Tage —
auch dann keine erkannte Kollision, aber zwei parallel laufende Serien, von denen nur eine
gewollt ist.

**Zu entscheiden:** Die Aktion ausblenden, sobald ein Nachfolger existiert (erfordert eine
Erkennung „gibt es eine jüngere Serie mit `start_date` = `until` + 1 Tag, derselben Regel-Herkunft
o. Ä." — die Datenbank hält diese Beziehung heute nicht fest), oder den Zustand hinnehmen und nur
in der Dokumentation/Oberfläche vor doppelter Verlängerung warnen.

**Nicht sicherheitsrelevant.**

---

### OI-79 · Jahresauswahl zeigt ein neues Serienjahr erst nach Neuladen
**Priorität:** erledigt am 2026-09-30 — mit **1.19.0** · aufgenommen am 2026-09-21

**Erledigt am 2026-09-30** (`59061a5`, veröffentlicht mit **1.19.0**): `refreshYearFilters()` in `ui.js` lädt die Jahre erzwungen und befüllt alle Jahresfilter neu. Aufgerufen in `invalidateSeriesYears()` (Anlegen, Split, Fortsetzen einer Serie) und nach dem Speichern eines einzelnen Termins, der ebenso ein neues Jahr eröffnen kann. Wächter: `tests/suites/dashboard_fixes_frontend.php`.

Die verfügbaren Jahre kommen aus `dataCache.availableYears` (`public/js/modules/ui.js`), einem
globalen (nicht jahresabhängigen) Cache-Schlüssel mit der üblichen TTL von 10 Minuten. Serien-
und Termin-Mutationen invalidieren gezielt `appointments` für die betroffenen Jahre, nicht aber
`availableYears`.

**Wirkung:** Reicht eine neu angelegte oder verlängerte Serie erstmals in ein Jahr, für das bisher
kein Termin existierte, fehlt dieses Jahr im Jahresfilter, bis der Cache abläuft oder die Seite
neu geladen wird — die neuen Termine dort sind zwar in der Datenbank, aber über die Jahresauswahl
nicht erreichbar.

**Zu tun:** Serienaktionen, die `until` über ein bisher unbeteiligtes Jahr hinaus verschieben
(Anlegen, Split, Fortsetzen), invalidieren zusätzlich `availableYears`.

**Nicht sicherheitsrelevant.**

---

### OI-80 · Kalendertage mit Terminen: keine Tastaturbedienung, Feiertag fehlt im Vorlesetext
**Erledigt mit 1.17.1** — am 2026-09-24 mit
[OI-96](#oi-96--kalendertage-mit-terminen-sind-per-tastatur-nicht-erreichbar) zusammengelegt und
dort umgesetzt (Tastatur und Feiertag im Vorlesetext). Der Eintrag bleibt für die Vorgeschichte
stehen.

_Ursprünglich:_ niedrig · aufgenommen am 2026-09-21

`createCalendarDay()` (`public/js/modules/appointments.js`) behandelt zwei Tagesarten
unterschiedlich:

- **Leerer Tag** (seit 1.11.0, OI-64): `tabindex="0"`, `role="button"`, `aria-label` mit dem
  Anlege-Hinweis — per Tastatur erreichbar und bedienbar.
- **Tag mit Terminen** (Zeilen ~550–616): nur `mouseenter`/`mouseleave`/`click`, **kein**
  `tabindex`, **kein** `keydown`-Zuhörer. Ein Tastaturnutzer kann das Popup dieses Tages nicht
  öffnen — vorbestehend, nicht durch dieses Vorhaben verursacht, aber mit dem Feiertagsteil von
  FI-16 zusätzlich relevant geworden, weil solche Tage jetzt zusätzliche Information tragen.

Das `aria-label` dieser Tage (Zeile ~585) listet Uhrzeit, Terminart, Titel und
Rückmeldungszusammenfassung je Termin, nennt aber **nicht**, wenn der Tag zusätzlich ein
Feiertag ist (`calendar-day--holiday`, `holidaysOfYear()`) — ein Screenreader-Nutzer erfährt den
Feiertagsnamen nicht, den sehende Nutzer als Text im Tagesfeld sehen.

**Zu tun:** Tage mit Terminen ebenfalls `tabindex="0"` und einen `keydown`-Zuhörer (Enter/Leertaste
öffnet das Popup) geben; den Feiertagsnamen, sofern vorhanden, vorn ins `aria-label` aufnehmen.

**Nicht sicherheitsrelevant.**

---

### OI-81 · Serie ohne Terminart: „Serie fortsetzen" legt Termine ohne Dublettenschutz und ohne Gruppe an
**Priorität:** niedrig · aufgenommen am 2026-09-21

`{PREFIX}appointment_series.type_id` verweist mit `ON DELETE SET NULL` auf `appointment_types`
(`series_type_fk`, `private/setup/ehrensache_db.sql`). `DELETE appointment_types`
(`private/handlers/appointment_types.php`) prüft vor dem Löschen nicht, ob noch eine Serie (oder
ein Einzeltermin) auf die Terminart zeigt — ein Admin kann eine Terminart löschen, die eine
laufende Serie noch trägt. Die Serienzeile bleibt bestehen, ihr `type_id` wird `NULL`.

**Wirkung:** `seriesHandleExtend()` („Serie fortsetzen") liest die Vorlage unverändert aus der
Serie (`seriesTemplateOf()`) und legt Termine mit `type_id = NULL` an:

- **Keine Dublettenprüfung.** `findAppointmentConflict()` liefert bei `typeId === null` immer
  `null` (Kommentar dort: „Ohne Terminart gibt es keine Dublette") — zwei fortgesetzte Serien
  ohne Terminart könnten beliebig oft auf denselben Tag treffen, ohne dass es auffällt.
- **Keine Gruppe.** Die Gruppen eines Termins ergeben sich aus `appointment_type_groups` über
  die Terminart (`API.md`, Abschnitt „Termine"); ohne Terminart hat der Termin keine Gruppe und
  ist für einfache Nutzer unsichtbar (Terminliste, Kalender-Rückmeldung, Check-in) — sichtbar nur
  für Admin und Manager, die ohne Gruppengrenze sehen.
- `POST appointment_series` (Anlegen) und `action=split` fangen den Fall meist ab
  (`seriesResolveType()` setzt eine fehlende oder leere `type_id` auf die Standard-Terminart) —
  nur ohne jede Standard-Terminart könnten auch sie mit `type_id = NULL` anlegen. Der hier
  beschriebene Weg über eine **bestehende**, nachträglich typlos gewordene Serie ist der
  naheliegendere: „Serie fortsetzen" übernimmt die gespeicherte Vorlage unverändert und fragt
  nicht erneut nach der Terminart.

**Zu entscheiden:** `POST appointment_series?action=extend` mit `400` ablehnen, wenn die
Vorlage der Serie `type_id = NULL` trägt (zwingt zu „Regel ändern …" / Split mit neuer
Terminart, statt stillschweigend weiterzulaufen) — oder generell verhindern, dass eine Terminart
gelöscht wird, solange eine Serie oder ein Termin auf sie zeigt (würde auch den analogen, schon
länger bestehenden Fall bei gewöhnlichen Einzelterminen mit erledigen, der hier nicht neu ist).

**Nicht sicherheitsrelevant.**

---

### OI-82 · Nachträglicher Zeitantrag auch für Termine in der Zukunft
**Priorität:** erledigt am 2026-09-22 — mit **1.11.2** (`95141c4`). Server: `timeCorrectionTooEarly()` in
`private/helpers/utils.php`, gilt für `POST` und `PUT`. Verglichen wird mit der Uhr der
Datenbank, mit 5 Minuten Spielraum für die Uhr des Telefons. PWA: Terminliste und Ankunftszeit
enden bei jetzt. Entschieden: Auch die Genehmigung eines Altbestands wird abgewiesen, die
Ablehnung nie. Die Ausnahme fürs Ablehnen gilt auch an der vorhandenen Fensterprüfung: Ein
Antrag zu einem verschobenen Termin ließ sich vorher gar nicht mehr bescheiden. Drei neue Tests
in `arrival_api` scheitern ohne die Korrektur. Die PWA ist im Browser geprüft (M002: drei
künftige Termine nicht mehr angeboten).

Der Dialog „Nachträglicher Antrag“ der Check-in-PWA bietet Termine der letzten drei Tage **und
alle künftigen** an. `loadAppointments()` in `public/checkin/js/app.js` (~Zeile 2248) filtert
bewusst so („Letzte 3 Tage + Zukunft (für nachträgliche Anträge)“). Ein Zeitantrag
(`exception_type = time_correction`) behauptet aber eine Ankunft, die schon stattgefunden hat —
für einen Termin in drei Wochen ergibt er keinen Sinn.

**Der Server fängt es nicht ab.** `POST exceptions` (`private/handlers/exceptions.php`, ~Zeile
194) prüft die Wunschzeit nur mit `arrivalWithinAppointmentWindow()` (`private/helpers/utils.php`)
gegen das Fenster **um den Termin**, nicht gegen die aktuelle Uhrzeit. Liegt der Termin in der
Zukunft, liegt auch jede gültige Wunschzeit in der Zukunft — und wird angenommen. Dasselbe gilt
für den `PUT`-Pfad (~Zeile 264). Die API ist direkt aufrufbar, eine Sperre allein in der PWA
reicht deshalb nicht.

**Wirkung:** Ein Mitglied kann für einen künftigen Termin eine Ankunft beantragen. Genehmigt ein
Verwalter den Antrag, entsteht über `handleApprovedTimeCorrection()` ein Anwesenheitseintrag für
einen Termin, der noch nicht stattgefunden hat — er zählt in Quote und Pünktlichkeit. Eine
Rechteausweitung ist es nicht: Der Antrag bleibt `pending`, bis jemand mit Verwalterrechten ihn
bescheidet.

**Zu tun:**

- **Server:** Für `time_correction` die Wunschzeit zusätzlich gegen die aktuelle Zeit prüfen
  (`requested_arrival_time <= jetzt`), in `POST` und `PUT`, mit `400` und verständlicher
  Meldung. Zeitbasis wie bei [OI-60](#oi-60--zeitbasis-der-terminrückmeldung-php-uhr-statt-mysql-uhr)
  beachten. Test in einer API-Suite.
- **PWA:** Terminliste des Dialogs auf Termine begrenzen, deren Fenster schon begonnen hat
  (Beginn minus `checkin_tolerance_hours` ≤ jetzt).
- **Nicht betroffen:** `absence`. Eine Entschuldigung im Voraus ist gewollt — die
  Terminrückmeldung legt genau so eine an (`responseExcuseAction()`).
- **Zu entscheiden:** Soll auch die Genehmigung ablehnen, wenn die Wunschzeit noch in der Zukunft
  liegt? Betrifft nur Anträge, die vor der Korrektur angelegt wurden.

**Nicht sicherheitsrelevant im Sinne von `SECURITY.md`:** ohne Verwalterfreigabe wirkungslos.

---

### OI-83 · Arbeitszeit mit Ortsnachweis ohne Kamera nicht startbar
**Priorität:** erledigt am 2026-09-22 — mit **1.11.2** (`7e12a7b`), alle drei Punkte unter „Zu tun“ umgesetzt
und im Browser geprüft: Start und Stopp per Handeingabe, simulierte verweigerte Kamera öffnet
die Eingabe. Nicht nachgestellt ist der Aufruf über HTTP im Netzwerk (`localhost` gilt als
sicherer Kontext).

**Nebenbefund:** Die Fehlermeldung unterscheidet die Ursachen nicht wirklich. `html5-qrcode`
reicht den Fehler als Text weiter, `error.name` ist nie `NotAllowedError`. Deshalb erscheint
immer „Kamera-Zugriff nicht möglich“. Seit die Handeingabe folgt, ist das nur noch kosmetisch.

Verlangt eine Tätigkeitsart einen Ortsnachweis, ruft `worktimeStart()` (`public/checkin/js/app.js`,
~Zeile 3520) direkt `toggleScanner()` auf. Dasselbe tut `worktimeStop()` bei `start_end`. Die
Handeingabe des Codes ist in der Arbeitszeit-Ansicht nur über `scanManualBtn` erreichbar, und
der sitzt in `#scannerActions` — sichtbar **nur, solange der Sucher läuft**
(`setScannerActionsVisible()`). Der Knopf „Code manuell eingeben“ (`manualCodeBtn`) steht allein in
der Ansicht „Anwesenheit erfassen“.

Scheitert der Kamerastart, fängt `toggleScanner()` den Fehler, setzt den Zustand auf `IDLE` und
zeigt eine Meldung. Der Sucher läuft dann nicht, also gibt es auch keinen Weg zur Handeingabe.
Betroffen sind:

- verweigerte Kamerafreigabe (`NotAllowedError`),
- Geräte ohne Kamera (`NotFoundError`), Kamera belegt (`NotReadableError`),
- Aufruf über HTTP statt HTTPS: Außerhalb eines sicheren Kontexts gibt es
  `navigator.mediaDevices` nicht, der Start scheitert immer.

**Wirkung:** Für Tätigkeiten mit Ortsnachweis lässt sich die Zeiterfassung auf solchen Geräten gar
nicht starten, obwohl der sechsstellige Code am Ort ablesbar wäre. Als Ausweg bleibt nur „Zeit
nachtragen“ — ohne Ortsnachweis und mit Freigabepflicht.

**Zu tun:**

- Knopf „Code eingeben“ in der Arbeitszeit-Ansicht neben „Start“ bzw. „Stopp“ — sichtbar, wenn
  die gewählte Tätigkeit (bzw. die laufende Sitzung) einen Nachweis verlangt. Er öffnet das
  vorhandene `manualCodeModal`. `deliverTotpCode()` leitet den Code nach der sichtbaren Ansicht
  weiter und braucht keine Änderung.
- Scheitert der Kamerastart, direkt die Handeingabe anbieten statt nur der Fehlermeldung — für
  beide Ansichten.
- Ohne `window.isSecureContext` den Kameraweg gar nicht erst versuchen und gleich die Handeingabe
  öffnen.

**Nicht sicherheitsrelevant:** Der Code wird serverseitig geprüft, egal auf welchem Weg er
eingegeben wird.

---

### OI-84 · Leeres Filterergebnis lässt die alte Paginierung stehen
**Priorität:** erledigt am 2026-09-22 — mit **1.11.2** (`500ad02`), im Browser als Admin geprüft. Anwesenheiten:
von Seite 2 bei 942 Einträgen auf eine Terminart ohne Einträge, danach ist die Paginierung leer.
Mitglieder: dasselbe, mit „Keine Mitglieder für diese Auswahl“. Anträge: Im Bestand gibt es nur
20, also keine Paginierung. Der leere Zweig läuft dort trotzdem sauber durch. Weil im Bestand
jede Terminart und jede Gruppe Einträge hat, kam der leere Fall über eine Option zustande, die
nur im Browser an die Auswahl angehängt wurde. Die Filterfunktion ist dieselbe. Die Frage nach
den Dropdowns (unten) ist geklärt.

Gemeldet in der Anwesenheitsverwaltung: Wählt man eine Terminart ohne Einträge, bleibt die
Paginierung beim alten Stand („von 196 Einträgen“). Erst die Wahl eines einzelnen Termins
wechselt in die Anwesenheitsliste.

**Ursache (aus dem Code, im Browser noch nicht nachgestellt):** Die Filterung selbst ist richtig.
`filterRecords()` liefert bei leerem Ergebnis `[]`, das Backend ist nicht beteiligt (gefiltert
wird im Client), und `applyRecordFilters()` ist bereits die zentrale Filterfunktion. Die beiden
Vermutungen aus der Notiz treffen also nicht. Der Fehler sitzt in `renderRecords()`
(`public/js/modules/records.js`, ~Zeile 131): Bei leerer Liste schreibt es „Keine Einträge
gefunden“ und kehrt **vor** `renderRecordsPagination()` zurück. Dadurch

1. bleibt der Inhalt von `#recordsPagination` stehen: Seitenknöpfe und „Zeige 1–25 von 196“,
2. bleibt `allFilteredRecords` auf der alten Liste. Ein Klick auf einen Seitenknopf ruft
   `goToRecordsPage()` auf, rendert **die alten 196 Einträge** und zeigt sie unter dem gesetzten
   Filter an.

**Dasselbe Muster** steckt in `renderMembers()` (`members.js`, ~Zeile 152) und
`renderExceptions()` (`exceptions.js`, ~Zeile 69). In `renderMembers()` kommt dazu, dass die
Leermeldung „Kein Profil verknüpft“ lautet — auch dann, wenn ein Admin einfach einen Filter ohne
Treffer gesetzt hat. Termine, Benutzer und Geräte sind nicht betroffen: Dort läuft auch eine
leere Liste durch die Paginierung, die sich bei `totalPages <= 1` selbst leert.

**Zu tun:** In den drei leeren Zweigen die Paginierung leeren und die gemerkte Liste auf `[]`
setzen. Die Leermeldung an den Fall anpassen („Keine Einträge für diese Auswahl“ bei gesetztem
Filter). Vorher im Browser nachstellen.

**Zum Hinweis auf „nicht gegenseitig gefilterte Dropdowns“:** Für die Modals von Anwesenheit und
Anträgen ist die gegenseitige Filterung seit der Spec `2026-04-15-dropdown-cross-filtering-design.md`
gebaut (`getCompatibleAppointments()`/`getCompatibleMembers()` in `utils.js`). In der
Filterleiste filtert die Terminart die Listen für Termin und Mitglied, und die Wahl von Termin
oder Mitglied sperrt die beiden anderen Felder. **Geklärt am 2026-09-22:** Gemeint war der
frühe Stand der Modals vor dieser Spec. Er ist behoben.

**Nicht sicherheitsrelevant:** reine Anzeige, die angezeigten Einträge liegen ohnehin im Cache
der Sitzung.

---

### OI-85 · Keine Ladeanzeige und kein Timeout bei langsamen API-Antworten
**Priorität:** erledigt am 2026-09-22 — mit 1.12.1 (`3300c26`), alle vier Punkte wie vorgeschlagen entschieden:
schmaler Balken oben erst nach 300 ms, nicht blockierend, an einem Zähler offener Anfragen;
Timeout 20 s, keiner für `cleanup` und `update_check` (Export und Import laufen ohnehin über
eigene `fetch`-Aufrufe); beim Speichern „Ob gespeichert wurde, ist unklar“; Dashboard und PWA,
nicht die Station. Im Browser geprüft, PWA und Dashboard, jeweils mit hängendem `fetch`: kein Balken nach 150 ms,
Balken nach 550 ms, nach 20 s beide Meldungen, danach kein Balken; PWA ohne Offline-Hinweis.

`apiCall()` (`public/js/modules/api.js`) und die gleichnamige Funktion der PWA
(`public/checkin/js/app.js`) warten ohne Rückmeldung und ohne zeitliche Grenze. Ladeanzeigen gibt
es nur vereinzelt: `.loading` als Tabellenplatzhalter, `statsLoading` im Statistik-Tab der PWA.
Bei langsamer Verbindung sieht die Oberfläche eingefroren aus.

**Vorschlag aus dem Test:** zentral im Wrapper statt je Ansicht. Die Anzeige erst nach etwa 300 ms
einblenden, damit schnelle Antworten nicht flackern. Timeout per `AbortController` mit
Fehlermeldung. Beide Wrapper brauchen das, die Station hat einen dritten.

**Vor der Umsetzung zu klären:**

- **Ein Timeout bricht nur das Warten ab, nicht die Anfrage.** Ein `POST`, der nach dem Abbruch
  auf dem Server doch durchläuft, hat trotzdem angelegt. Die Meldung darf deshalb bei Mutationen
  nicht „fehlgeschlagen“ heißen, sondern „Ergebnis unbekannt — bitte Ansicht neu laden“. Sonst
  schickt das Mitglied den Check-in ein zweites Mal ab (Dubletten fangen heute die Unique-Indizes
  und die Dublettenprüfung der Anträge ab, aber nicht jeder Weg hat eine).
- **Länge des Timeouts:** Export, Import und Druckbericht dauern legitim länger. Sie brauchen
  einen eigenen Wert oder gar keinen, über `callOptions`.
- **Gleichzeitige Anfragen:** Die Anzeige hängt an einem Zähler offener Anfragen, nicht an einem
  Schalter. Sonst blendet die erste fertige Antwort die Anzeige aus, während die zweite noch
  läuft.

**Nicht sicherheitsrelevant.**

---

### OI-86 · Bunte Status-Filterknöpfe nur in der Benutzerverwaltung
**Priorität:** erledigt am 2026-09-22 — mit 1.13.0, Spec docs/superpowers/specs/2026-09-22-filter-chips-design.md

**Umgesetzt mit 1.13.0:** Status-Chips in sieben Ansichten, Termine nur als Anzeige; die
Entscheidungsfrage unten ist damit beantwortet.

Die Benutzerverwaltung (`#userStatusFilter`, `public/index.html` ~Zeile 1264) filtert mit
farbigen Pillenknöpfen (`.filter-btn`, `.pending`, `.active-status`, `.suspended` in
`public/css/sections/content.css` ~Zeile 401). Alle anderen Ansichten filtern seit 1.9.2 über
Auswahlfelder in der Filterleiste.

**Die Farben tragen Bedeutung.** Gelb steht für ausstehend, Grün für aktiv, Rot für gesperrt, und
jeder Knopf zeigt die Anzahl. Damit ist die Frage aus der Notiz — ausweiten oder zurückbauen —
nach deren eigenem Kriterium beantwortet: nicht zurückbauen. Das eigentliche Problem ist die
Umsetzung. Die Farben sind hart codiert (`#ffc107`, `#28a745`, `#dc3545`, `#007bff`, `white`,
`#ddd`) statt über `variables.css`, entgegen der Konvention in `CLAUDE.md`. Im Branding
eingestellte Farben erreichen sie nicht, und das Blau des aktiven „Alle“ ist in keiner anderen
Ansicht Primärfarbe.

**Vorbild im Bestand:** `.response-chip--yes/--maybe/--no/--open` (`css/components/badges.css`)
lösen dieselbe Aufgabe schon mit Tokens (`color-mix()` über `--success-color`, `--warning-color`,
`--danger-color`).

**Zu tun:** Eine gemeinsame Komponente in `css/components/` (z. B. `.filter-chip` mit
Statusvarianten über die vorhandenen Farb-Tokens), die Benutzerverwaltung darauf umstellen.

**Zu entscheiden:** Ob weitere Ansichten mit festem Statussatz Chips bekommen — Anträge
(ausstehend/genehmigt/abgelehnt) und Arbeitszeit (eingereicht/bestätigt/abgelehnt) lägen nahe.
Das ginge gegen die Filterleisten-Konvention aus 1.9.2 und wäre eine eigene Entscheidung.
Dark Mode hat das Dashboard derzeit nicht. Mit Tokens wäre die Komponente dafür aber schon
vorbereitet.

**Nicht sicherheitsrelevant.**

---

### OI-87 · Anträge in der Anwesenheitsliste des Dashboards; Selbstgenehmigung nur ohne zweiten Verwalter
**Priorität:** erledigt am 2026-09-23 — mit **1.13.0** (`c1be11b` Umsetzung, `1e50ddc` Nachtrag), nach dem Merge
der Filter-Chips wie abgestimmt. Im Browser als Manager geprüft: Zähler, Hinweis je Zeile,
Genehmigen und Ablehnen über den Dialog, Sperre beim eigenen Antrag. Beide Nebenbefunde
(Zwischenspeicher, fehlendes `>`) sind mit erledigt.

**Bei der Prüfung gefunden:** `me` lieferte `member_id` nur im Token-Zweig, nicht bei der
Sitzungsanmeldung des Dashboards — die Regel zum eigenen Antrag lief dort ins Leere. Behoben in
`1e50ddc`. Wer künftig „eigener Eintrag“ im Dashboard prüft, kann sich auf `currentUser.member_id`
verlassen.

**1. Anträge in der Anwesenheitsliste.** Die PWA zeigt seit 1.12.0 in ihrer Liste je Mitglied die
offenen Anträge und lässt sie bescheiden. Das Dashboard nicht. Geprüft am 2026-09-22, ohne Änderung:

- **Daten sind da.** `loadAttendanceList()` (`public/js/modules/records.js`) ruft dieselbe Ressource
  `attendance_list?appointment_id=…` auf, die seit 1.12.0 je Mitglied `pending_exceptions` liefert.
  Keine Server-Änderung nötig.
- **Entscheiden ist da.** `quickApproveException()` und `quickRejectException()` (`exceptions.js`)
  öffnen den Antragsdialog mit vorbelegtem Status. Im Dashboard den Dialog nutzen statt eines
  Direktknopfs wie in der PWA: Begründung und Wunschzeit sind vollständig sichtbar, die Zeit
  lässt sich vor der Genehmigung korrigieren.
- **„Entschuldigt“ unterscheidet das Dashboard bereits** — der Nebenbefund aus der PWA betrifft es
  nicht.
- **Zu bauen:** Hinweis und ✓/✗ in `buildAttendanceRow()`, Zähler offener Anträge, und nach dem
  Speichern im Dialog auch die Anwesenheitsliste neu laden (heute lädt `saveException()` nur die
  Antragsliste). Nur für die Ansicht je Termin; die Ansicht je Mitglied bekommt vom Server keine
  Anträge.

**2. Selbstgenehmigung.** Heute darf ein Manager im Dashboard seinen eigenen Antrag genehmigen, in
der PWA ist das seit 1.12.0 pauschal gesperrt. Vorgeschlagene Regel für beide Oberflächen:

> Seinen eigenen Antrag **genehmigt** niemand, solange es ein anderes aktives Konto mit Rolle Admin
> oder Manager gibt. Gibt es keins, bleibt die Selbstgenehmigung erlaubt.

- Maßgeblich ist das freigebende **Konto**, nicht ein verknüpftes Mitglied. Beispiel Testbestand:
  Admin ohne Mitglied, Manager mit Mitglied — der Admin kann den Antrag des Managers bescheiden, die
  Sperre greift also.
- Prüfung **im Server** (`PUT exceptions`, Wechsel auf `approved`, Antragsteller = Mitglied des
  freigebenden Kontos), die Oberflächen blenden nur passend aus. Sonst per API umgehbar.
- **Ablehnen und Löschen** des eigenen Antrags bleiben erlaubt.
- Die pauschale PWA-Sperre folgt dann derselben Regel und wird im Ein-Verwalter-Verein lockerer.
- **Kennzeichnung** im Dashboard: „selbst genehmigt“, wenn Antragsteller und `approved_by`
  zusammenfallen — auch im Ein-Verwalter-Verein nachvollziehbar. Die Spalten gibt es schon.
- **Preis:** Ein zweites Verwalterkonto, das praktisch nie genutzt wird, lässt Anträge hängen.
  Abhilfe: nicht mehr genutzte Konten sperren.
- Für die Arbeitszeit dieselbe Regel als eigene Entscheidung, siehe
  [OI-3](#oi-3--vier-augen-prinzip-bei-manager-nachträgen).

**3. Nebenbefund:** Nach der Genehmigung einer **Entschuldigung** leert `saveException()`
(`exceptions.js`, um Zeile 687) den Zwischenspeicher der Anwesenheiten nicht — nur bei Zeitanträgen.
Die Gesamtliste zeigt den neuen Eintrag „entschuldigt“ erst nach bis zu 10 Minuten oder einem
Neuladen. Eine Zeile, im selben Zug mitnehmen.

**4. Nebenbefund:** In `buildAttendanceRow()` (`records.js`) fehlt beim Status „✓ Anwesend“ das
schließende `>`: `…✓ Anwesend</span` statt `</span>`. Der Browser repariert es stillschweigend, das
Markup ist trotzdem kaputt. Gemeldet von der Sitzung der Filter-Chips, die die Funktion bewusst
nicht anfasst — beim Umbau für OI-87 mitnehmen.

**Abstimmung mit den parallelen Sitzungen (2026-09-22):**

- **Reihenfolge:** (1) Merge der Filter-Chips (Spec `2026-09-22-filter-chips-design.md`), (2)
  Schritt 1 von „Kalender → Anwesenheit“ (Spec `2026-09-22-kalender-anwesenheit-design.md`), (3)
  OI-87, (4) Schritt 2 von „Kalender → Anwesenheit“ (Umbau von `attendance_list` auf einen
  gemeinsamen Helfer — muss `pending_exceptions` unverändert liefern, das steht dort als Pflicht).
- **Zähler offener Anträge:** kein Status-Chip — die Status-Chips einer Reihe schließen sich aus und
  ergeben zusammen „Alle“, ein offener Antrag liegt quer dazu. Stattdessen ein eigener
  Anzeige-Chip (`renderFilterChips(…, {static: true})`, Variante `pending`) hinter der Status-Reihe,
  nach dem Muster `appointmentTimeChips`. **Entschieden (2026-09-22): nur anzeigen**, kein zweiter
  Filter „nur offene Anträge“ — bei meist ein bis drei offenen Anträgen je Termin unnötig.
- **Überschneidungen:** Die Filter-Chips schreiben `renderAttendanceList()` neu, lassen
  `buildAttendanceRow()` und `saveException()` aber stehen. FI-17 fasst `exceptions.php` nicht an
  und in der PWA nicht `attendanceRequestsHtml()` — keine Wartezeit. **Bedingung von FI-17:** Der
  PUT-Zweig setzt `approved_at` weiterhin auch bei `rejected` (darauf baut das 14-Tage-Fenster
  abgelehnter Anträge unter „Mein Konto“). FI-17 zeigt eigene offene Anträge neutral als „wartet“;
  das stimmt auch für den Antrag eines Managers, der nach dieser Regel auf den zweiten Verwalter
  wartet.

**Nicht sicherheitsrelevant im Sinne von `SECURITY.md`:** Die Selbstgenehmigung ist eine bewusste,
dokumentierte Regel (OI-3), keine Rechteausweitung.

---

### OI-88 · Seitenzahl wird nach Speichern/Löschen nicht auf die letzte Seite begrenzt
**Priorität:** erledigt am 2026-09-30 — mit **1.19.0** · aufgenommen am 2026-09-22 (aus der Umsetzung der Filter-Chips, 1.13.0)

**Erledigt am 2026-09-30** (`2f5d38b`, veröffentlicht mit **1.19.0**): `clampPage()` in `utils.js`, eingesetzt in allen sechs paginierten Listen — die fünf genannten und zusätzlich `renderAppointments`, das dasselbe Muster hatte. Die gemerkte Seite ist die begrenzte. Wächter: `tests/suites/dashboard_fixes_frontend.php`.

`renderExceptions`, `renderRecords`, `renderMembers`, `renderUsers` und `renderDevices`
übernehmen `currentXPage` ungeprüft. Mit den Status-Chips fällt das häufiger auf: z. B. unter
„Ausstehend“ auf Seite 2 den letzten Eintrag genehmigen → leere Tabelle ohne Hinweis.

**Zu tun:** `page` auf `[1, totalPages]` begrenzen.

**Nicht sicherheitsrelevant.**

---

### OI-89 · Anwesenheit eines Mitglieds zählt kommende Termine als „Fehlend“
**Priorität:** erledigt am 2026-09-24 — mit **1.15.0** veröffentlicht (`fbfc73b`, Branch
`fix/oi-89-kommend`). Alle fünf Punkte unter „Beschlossen“ umgesetzt: `attendanceHasStarted()`
mit Vorlauf und Datenbankuhr, `attendanceStartedSql()` ersetzt `ATTENDANCE_STARTED_CUTOFF_SQL` in
allen fünf Abfragen, `attendance_list` liefert `appointment_started`, Chipsatz
`CHIPS_RECORDS_MEMBER` für die Mitgliedsansicht, Kalender liest `checkin_tolerance_hours` statt
`ATTENDANCE_LEAD_MS`. Danach gibt es nur noch **eine** Regel „begonnen“ — ein eigener Eintrag zu
den früheren drei Definitionen entfällt. Tests: `attendance_started_unit`,
`attendance_upcoming_api`, `tests/js/filter_chips.test.mjs`.

<details><summary>Ursprünglicher Eintrag</summary>

**Priorität:** niedrig · aufgenommen am 2026-09-22 (aus der Umsetzung der Filter-Chips, 1.13.0)

`attendance_list.php` (Modus je Mitglied, ~Z. 214–245) liefert alle Termine des Jahres
einschließlich zukünftiger, ohne Datumsgrenze. Die Zeilen zeigten schon vorher „✗ Fehlend“, der
neue Chip-Zähler macht es nur sichtbarer.

**Entschieden am 2026-09-23/24:** Umsetzung wie unten unter „Beschlossen“ — eigener Zustand
„Kommend“, **eine** Grenze „begonnen“ = Beginn des Check-in-Fensters für Anwesenheitsliste,
Kalender **und Statistik**.

**Stand 2026-09-24:** Nicht gebaut. Voraussetzung erfüllt — der Kalender-Zweig ist mit 1.14.0
auf `dev`/`main`, `attendanceHasStarted()` liegt vor. 1.14.1 (Sicherheitskorrekturen) ist ohne
OI-89 erschienen; Ziel ist der **nächste Release**, dessen Nummer die Release-Sitzung festlegt.

**Nachtrag 2026-09-23 (Hinweis des Nutzers):**
- Mit Serienterminen wird es deutlich: Eine Serie reicht bis ein Jahr in die Zukunft, die
  Mitgliedsansicht füllt sich mit Dutzenden „✗ Fehlend“-Zeilen, die Chip-Zähler sind verfälscht.
- **Auch der Modus je Termin** ist betroffen: Wird ein kommender Termin gewählt, stehen alle
  erwarteten Mitglieder als „Fehlend“ da (`attendance_list.php` ~Z. 51 ff., ebenfalls ohne
  Datumsprüfung). Das Frontend kennt nur drei Zustände — alles, was nicht `present`/`excused` ist,
  wird „Fehlend“ (`records.js` ~Z. 1310–1320 und ~Z. 1466–1476).
- Die Statistik schneidet kommende Termine längst ab: `ATTENDANCE_STARTED_CUTOFF_SQL` in
  `private/helpers/attendance.php` (genutzt in `attendance.php`, `punctuality.php`,
  `report_statistics.php`). Diese Grenze ist nur das Datum — nicht übernehmen, siehe Punkt 2 unten.

**Beschlossen (Nutzer, 2026-09-23/24):**
1. **Zustand „Kommend“:** Server liefert je Zeile ein Kennzeichen „noch nicht begonnen“,
   Frontend zeigt dann **„Kommend“** in neutraler Farbe statt „✗ Fehlend“. Eine vorab genehmigte
   Entschuldigung bleibt „Entschuldigt“ — die ist für kommende Termine gerade interessant.
2. **Grenze „begonnen“ = Beginn des Check-in-Fensters**, nicht die Startzeit: Termin gilt als
   begonnen ab `Startzeit − checkin_tolerance_hours`. Grund: Check-ins werden symmetrisch um die
   Startzeit erfasst (`auto_checkin.php`), in der Aufbauphase liegen schon Erfassungen vor — die
   Liste darf dann nicht „Kommend“ zeigen, während der Kalender „hat begonnen“ sagt.
   - **Eine Regel, keine zweite daneben:** `attendanceHasStarted()` in
     `private/helpers/appointment_attendance.php` (seit 1.14.0, ~Z. 35; vergleicht derzeit gegen
     die reine Startzeit, `?string $now` wird von niemandem gesetzt) um den Vorlauf ergänzen und
     mitbenutzen. Für SQL die Bedingung gegen die **Datenbankuhr** (OI-60), PHP-Fassung beim
     selben Cutoff halten.
   - **Einstellung überall:** Der Vorlauf kommt aus der Vereinseinstellung
     `checkin_tolerance_hours`, nicht fest verdrahtet. Der Kalender rechnet seit 1.14.0 mit
     festen 2 h (`ATTENDANCE_LEAD_MS`, `appointments.js` ~Z. 1640, weil das Dashboard die Einstellung
     nicht kennt — `settings` ist `requireAdmin()`). Mit OI-89 gibt der Server den Wert ans
     Dashboard weiter und der Kalender übernimmt ihn statt der Konstante. **Achtung:**
     `appointmentHasStarted()` läuft synchron mitten im Aufbau von Terminliste und Popup — der
     Wert muss vorher geladen und zwischengespeichert sein (z. B. mit den Session-Daten), ein
     `await` an dieser Stelle wäre ein größerer Umbau. `settings?scope=client` liefert den
     Schlüssel bereits, wird im Dashboard bisher nur für die Stations-PIN gelesen.
3. **Mitgliedsansicht — Chip „Kommend“ als gewöhnlicher Chip (Variante A):** „Alle“ und die
   Status-Chips zeigen nur begonnene Termine; der Chip „Kommend“ zeigt ausschließlich die
   kommenden. Kein zweiter, zuschaltbarer Mechanismus in der Chip-Leiste. Umsetzungshinweise
   der Chip-Sitzung:
   - Chip-Definitionen stehen in `public/js/modules/filter_chips.js` (`CHIPS_RECORDS_ALL`,
     `CHIPS_RECORDS_LIST`), nicht in `records.js`.
   - Zähler sind facettiert (OI-71): „Kommend“ muss in der **Klassifizierung** aus „Fehlend“
     herausfallen, nicht erst im Filter, sonst kippen die Zahlen der anderen Chips.
   - Kopfzeile der Anwesenheit ist voll (`.stats-grid--chips-extra`); ein weiteres Element
     braucht eine Rasterspalte, sonst meldet `tests/suites/filter_chips_frontend.php` rot.
4. **Terminansicht:** nicht ausblenden — wer einen kommenden Termin ausdrücklich wählt, will ihn
   sehen. Alle Zeilen ohne Eintrag zeigen „Kommend“.
5. **Statistik zieht mit (Nutzer, 2026-09-24):** `ATTENDANCE_STARTED_CUTOFF_SQL`
   (`private/helpers/attendance.php` Z. 39, `DATE_ADD(CURDATE(), INTERVAL 2 HOUR)`) wird gegen
   die DATE-Spalte `a.date` verglichen, also gegen Mitternacht: Jeder Termin von heute zählt ab
   0 Uhr als begonnen, die Erwarteten stehen tagsüber schon als fehlend. Die Konstante heißt
   „begonnen“, verhält sich aber anders als die beiden anderen Stellen.
   - Auf dieselbe Regel umstellen: Startzeitpunkt aus `a.date` und `a.start_time` bilden
     (z. B. `TIMESTAMP(a.date, a.start_time)`), Vorlauf `checkin_tolerance_hours` abziehen,
     gegen `NOW()` der Datenbank vergleichen (OI-60).
   - Betroffen sind fünf Abfragen: `attendance.php` ~Z. 336, 395, 435, `punctuality.php`
     ~Z. 232, `report_statistics.php` ~Z. 284. Tests dieser Suiten mitziehen.
   - Wirkung: Zahlen ändern sich nur am laufenden Tag, vor Öffnung des Check-in-Fensters.
     Im Changelog als Korrektur unter „Behoben“ nennen.
   - Ziel: danach genau **eine** Definition — SQL-Fassung und `attendanceHasStarted()` beim
     selben Cutoff, Frontend mit demselben Vorlaufwert.

**Nicht sicherheitsrelevant.**

</details>

---

### OI-90 · Kleinigkeiten aus der Umsetzung von OI-86
**Priorität:** weitgehend erledigt am 2026-09-30 — mit **1.19.0**, Rest niedrig · aufgenommen am 2026-09-22 (aus der Umsetzung der Filter-Chips, 1.13.0)

**Weitgehend erledigt am 2026-09-30** (`7b75b37`, veröffentlicht mit **1.19.0**): Leertexte einheitlich „Keine … für diese Auswahl“ (ohne Punkt), Antragskopf im Markup mit Aktionsspalte, `initNavTabs()` registriert die Handler nur einmal (im Browser belegt: vorher zwei Aufrufe je Klick), toter Code entfernt (`applyDeviceFilters`, `filterDevices`, `initDevicesEventHandlers`, Statuszweig in `filterExceptions`, `.stat-card`, `.system-active`). `resetWorktimeFilter` und `resetDeviceFilter` sind **kein** toter Code mehr — seit 1.13.0 per `addEventListener` verdrahtet. **Offen bleiben:** Kontrast der Chips bei heller Vereinsfarbe und die Testrückstände in der Datenbank (`import_series_api.php` räumt `import_logs` nicht auf).

- Antragstabelle: Kopf hat 7 Spalten, Zeilen 8 (`index.html` `#antraege`).
- `renderRecords`-Leerzeile: `colspan` 7, obwohl die Tabelle ohne Aktionsspalte nur 6 Spalten hat.
  — erledigt seit 1.16.0: `RECORDS_LIST_COLSPAN = 6`, bewusst die breitere Fassung, siehe
  Kommentar in `records.js`.
- Toter Code: `applyDeviceFilters`/`filterDevices` (`devices.js`), der Zweig `exceptionStatus` in
  `filterExceptions`, `window.resetWorktimeFilter` ohne Aufrufer. Ebenso `window.resetDeviceFilter`
  (`devices.js` ~Zeile 689) — die Filterleiste von 1.13.0 verdrahtet den Knopf direkt per
  `addEventListener` in `showDeviceSection()`, nicht mehr über den globalen Namen — und die leere,
  nie aufgerufene `initDevicesEventHandlers()` (`devices.js` ~Zeile 337).
- Toter Code seit 1.13.0: `.stat-card` samt `h3`/`.number` (`css/components/cards.css`) und die
  zugehörige Regel in `css/responsive.css`. Mit den Kennzahlkarten fiel die letzte Verwendung im
  Dashboard weg; die Check-in-PWA hat eine eigene Kopie in `public/checkin/css/style.css` und
  bleibt davon unberührt. Beim nächsten Aufräumen entfernen — nicht in dieser Runde, um den
  Sichtprüfungsstand nicht zu verändern.
- Testrückstände in der Testdatenbank (Tätigkeit „AV2 6ab23e39c28d5“, Termin „Tst5“) — Suche nach
  der erzeugenden Suite steht noch aus. Gleiches Muster in den Import-Protokollen: 43 Einträge
  `termine.csv` mit je einer Zeile, Zeitstempel genau auf den Testläufen vom 22./23.09.2026.
  Erzeuger hier bekannt — `tests/suites/import_series_api.php` räumt seine Zeilen in
  `import_logs` nicht auf.
- Leerzeilen-Texte uneinheitlich: Anträge und Anwesenheit (alle Einträge) melden „Keine Einträge
  gefunden“, Benutzer, Geräte und Mitglieder dagegen „… für diese Auswahl“. Dasselbe bei den in
  1.13.0 hinzugekommenen Zeilen: Verwaltung meldet zweimal ohne Punkt („Keine Gruppen für diese
  Auswahl“, „Keine Terminarten für diese Auswahl“, beide `management.js`), Arbeitszeit dagegen mit
  Punkt („Keine Einträge für diese Auswahl.“, `worktime.js` ~Zeile 238) — die Tätigkeitsarten
  derselben Datei (~Zeile 836) wiederum ohne.
- Der Kontrast der Chips ist nur für die Standard-Primärfarbe `#1F5FBF` nachgerechnet (Tabelle in
  `filter-chips.css`). Bei einer hellen Vereins-Primärfarbe ist WCAG AA für den aktiven neutralen
  Chip und „Läuft“ (beide `--primary-color`) nicht gesichert.
- `initNavTabs()` läuft zweimal (`app.js` beim Start und `ui.js` in `updateUIForRole()` für
  Admins) und registriert die Klick-Handler der Tabs doppelt. Die Regeln
  `.nav-tabs.system-active ~ …` in `css/sections/sidebar.css` sind toter Code — niemand vergibt
  die Klasse `system-active`.

**Nicht sicherheitsrelevant.**

---

### OI-91 · Anwesenheit: Mitgliedsauswahl für einfache Nutzer leer
**Priorität:** erledigt am 2026-09-30 — mit **1.19.0** · aufgenommen am 2026-09-22 (Sichtprüfung OI-86 als `user`)

**Erledigt am 2026-09-30** (`504a56b`, veröffentlicht mit **1.19.0**) — anders als vorgeschlagen serverseitig: Der Einzelabruf für `user` lieferte auch `member_id` nicht, ein Rückfall auf `member.active` im Frontend hätte die Auswahl also nur mit Einträgen ohne Wert gefüllt. Er liefert jetzt `member_id`, `active` und `is_active_in_period` (mit `year` nach derselben Regel wie der Listenabruf); `loadMembers()` schickt das Jahr mit. Davon profitieren alle Stellen, die für `user` auf `is_active_in_period` filtern (Anträge, Statistik, Zeiterfassung). Test: `tests/suites/members_own_api.php` (nur lesend), API.md ergänzt.

`loadMemberFilter()` (`public/js/modules/records.js`, ~Zeile 528) filtert auf
`m.is_active_in_period`. `loadMembers()` (`public/js/modules/members.js`) liefert für die Rolle
`user` aber den Einzelabruf (`private/handlers/members.php`, ~Zeile 48–71), und der liefert dieses
Feld nicht mit. Folge: Das Auswahlfeld „Mitglied“ der Anwesenheitsverwaltung hat für `user` keinen
Eintrag, der Modus „Anwesenheit eines Mitglieds“ ist für ihn nicht erreichbar. Nicht durch OI-86
verursacht (`loadMemberFilter` unverändert).

**Zu tun:** Feld im Einzelabruf mitliefern oder im Frontend auf `member.active` zurückfallen (wie
`loadMemberData` in `members.js`).

**Nicht sicherheitsrelevant.**

---

### OI-92 · Tabellen uneinheitlich: Aktionsspalte nur in der Arbeitszeit fixiert, Arbeitszeit ohne Paginierung
**Priorität:** erledigt am 2026-09-30 — mit **1.19.0** · aufgenommen am 2026-09-22 (Hinweis des Nutzers bei der Sichtprüfung zu
OI-86) · **erledigt am 2026-09-30** (Punkt 1 `13d4c5c`, Punkt 2 `af9551f`), veröffentlicht mit **1.19.0**

**1. Fixierte Aktionsspalte — erledigt.** Die Regel aus OI-10 hing an `.table-worktime`; sie gilt
jetzt für jede `td.actions-cell` (`public/css/components/tables.css`). Der Kopf klebt über
`table:has(td.actions-cell) > thead th:last-child`, also nur, wo es Aktionszellen gibt: Für die
Rolle `user` lassen `updateTableHeaders()` (`ui.js`) und `records.js` die Spalte „Aktionen“ weg,
ein bloßes `th:last-child` hätte dann die letzte Datenspalte festgehalten. Zwei Sonderfälle
mussten mit: `tr.row-inactive td` setzt `opacity` auf die ganze Zelle samt Hintergrund — die
festgehaltene Zelle bekommt deshalb einen deckenden Mischton, blass sind nur die Knöpfe. Und die
Abdeckung rechts neben der Spalte war fest `--spacing-lg` breit, unter 480 px ist das Polster
aber schmaler; das Polster von `.data-table` steht dafür jetzt in `--table-pad`, die Abdeckung
folgt ihm (auch im Rückmeldungs-Dialog, dort 0). Wächter: `tests/suites/tables_frontend.php`
(ersetzt den OI-10-Test in `worktime_frontend.php`), sechs Mutanten geprüft. Im Browser als
admin und user bei 1280, 800 und 375 px über alle Bereiche gemessen: Zelle bündig am rechten
Rand über den ganzen Rollweg, nicht überdeckt, Rollfläche nicht verbreitert.

**2. Keine Paginierung — erledigt.** Die Arbeitszeitliste nutzt jetzt `globalPaginationValue`
mit Seitenknöpfen oberhalb der Tabelle (`#worktimePagination`, Aktion `go-to-worktime-page`).
Chip- und Filterwechsel springen auf Seite 1; Freigeben, Ablehnen, Löschen und Speichern bleiben
auf der Seite, begrenzt über `clampPage()` (OI-88). Der Schalter „Stunden“ zählt weiter über
alle Seiten. Die Seitenknöpfe sind die **siebte** Kopie desselben Bausteins
(`render…Pagination()` je Modul): Ein gemeinsamer Baustein scheitert daran, dass Aktionsnamen
im Markup Literale sein müssen (`tests/suites/actions_frontend.php`). Wer das zusammenführen
will, braucht eine Aktion mit Ziel als `data-*`-Attribut statt sieben Aktionsnamen — eigener
Umbau, nicht Teil dieses Punkts. Test: `tests/suites/worktime_frontend.php`.

**Entschieden (2026-09-30):** fixierte Aktionsspalte für alle Tabellen, Arbeitszeit an die
gemeinsame Paginierung angeschlossen.

Verwandt: [OI-94](#oi-94--terminfarbe-als-randakzent-statt-badge-terminliste-anwesenheit-kalender-popup)
(Terminfarbe als Randakzent) ist mit 1.16.0 ohne diesen Punkt umgesetzt; die Tabellenfragen hier
bleiben offen.

**Nicht sicherheitsrelevant.**

---

### OI-93 · Geänderte Untergruppen-Bezeichnung wirkt erst nach dem Neuladen
**Priorität:** erledigt am 2026-09-30 — mit **1.19.0** · aufgenommen am 2026-09-23 (aus dem Nachtrag zu OI-86)

**Erledigt am 2026-09-30** (`656b461`, veröffentlicht mit **1.19.0**): `saveAllSettings()` zieht gespeicherte Werte über `syncThemeSettingsCache()` in `sessionStorage['theme-settings']` nach — nur Schlüssel, die der Zwischenspeicher schon kennt, und nur wenn er existiert.

`subgroupLabel()` ([ui.js](../public/js/modules/ui.js)) liest das eingestellte Wort aus
`sessionStorage['theme-settings']`. Geschrieben wird dieser Schlüssel aber nur von
[theme.js](../public/js/theme.js) beim Aufruf der Seite; `applyTheme()` in
[settings.js](../public/js/modules/settings.js) fasst ihn nicht an.

**Wirkung:** Nach dem Speichern einer neuen Bezeichnung schreibt `updateSubgroupLabelElements()`
das **alte** Wort zurück — entgegen dem Kommentar darüber, der ein Aktualisieren ohne Neuladen
verspricht. Betroffen sind alle `[data-subgroup-label]`-Stellen, das Badge in `management.js` und
der neue Chip über der Gruppentabelle. Nach einem Neuladen stimmt alles.

**Zu tun:** Beim Speichern der Einstellungen `theme-settings` in `sessionStorage` mitschreiben.

**Nicht sicherheitsrelevant.**

---

### OI-94 · Terminfarbe als Randakzent statt Badge (Terminliste, Anwesenheit, Kalender-Popup)
**Erledigt am 2026-09-25** — mit **1.16.0** veröffentlicht (Tag `v1.16.0` auf `82d38b2`,
`main` = `dev`), Branch `feat/oi-94-randakzent`, Spec
`docs/superpowers/specs/2026-09-24-terminfarbe-randakzent-design.md`. Alle drei Ansichten
umgebaut: Terminliste, beide Anwesenheitslisten (Erfassungsliste und Mitgliedsansicht) und das
Kalender-Popup, in dem jeder Termin ein eigener Block mit Farbstreifen wurde. Die Spalte
„Terminart“ ist in der Terminliste und in der Anwesenheitsliste entfallen, der Name steht in der
Unterzeile; die Liste **eines** Termins hatte nie eine solche Spalte und blieb unverändert. Die
Farbprüfung liegt als `safeTypeColor()` in `utils.js` — zusammengezogen aus **vier** Kopien, nicht
drei, und dabei enger gefasst: Nur die CSS-gültigen Hexlängen 3, 4, 6 und 8 passieren, das alte
`{3,8}` ließ auch 5 und 7 durch, die der Browser wortlos verwirft. Termine ohne Terminart tragen
einheitlich `--type-color-none`. Die Entscheidung zur Rückmeldezeile löst eine frühere aus FI-1 ab
und steht deshalb in `docs/project_history.md`, Kapitel 12 — nicht nur in der Spec. Tests:
`type_accent_frontend` (neu), Gesamtlauf 1409 grün.

**Nicht dazugehörig, beim Umbau aufgefallen:**
[OI-104](#oi-104--die-spaltenzahl-der-anwesenheitsliste-steht-an-sechs-stellen),
[OI-105](#oi-105--dieselbe-spalte-heißt-im-betrieb-zweimal-anders),
[OI-106](#oi-106--das-formularfeld-für-die-terminart-beim-erfassen-ist-toter-code),
[OI-107](#oi-107--zusicherungen-die-ein-kommentar-erfüllt),
[OI-108](#oi-108--die-check-in-app-führt-ihre-eigene-lockerere-farbprüfung). Dass es nach
Terminart **nie** eine Sortierung gab, steht unter
[Bewusst entschieden](#bewusst-entschieden--nicht-erneut-aufmachen).

<details><summary>Ursprünglicher Eintrag</summary>

**Priorität:** niedrig · aufgenommen am 2026-09-23 (Idee des Nutzers)

Die PWA zeigt die Terminart als farbigen linken Rand der Karte (`response-card`,
`style="border-left-color: …"` in `public/checkin/js/app.js` ~Zeile 4852 und 4978). Das
Dashboard zeigt dieselbe Information als farbiges Badge:

1. **Terminliste** — eigene Spalte „Terminart“ mit `type-badge`
   (`public/js/modules/appointments.js` ~Zeile 290–296, Kopf `public/index.html` ~Zeile 948).
2. **Anwesenheit** — `createAppointmentTypeBadge()` (`public/js/modules/records.js`
   ~Zeile 1528–1548), Spalte „Terminart“ (`public/index.html` ~Zeile 1016).
3. **Kalender-Popup** (Klick/Hover) — Titel plus `calendar-type-badge` mit Inline-Stilen
   (`showAppointmentPopup()`, `appointments.js` ~Zeile 843–905). Mehrere Termine eines Tages stehen darin nur
   untereinander, ohne sichtbare Trennung.

**Idee:** Farbakzent am linken Rand der Zeile bzw. des Popup-Eintrags wie in der PWA; das
Badge entfällt, die Zeile gewinnt Platz. Im Popup wird jeder Termin ein Listeneintrag mit eigenem
Rand — mehrere Termine an einem Tag gruppieren sich dadurch sichtbar.

**Vor der Umsetzung zu klären:**
- **Name der Terminart geht verloren**, wenn nur die Farbe bleibt — für Farbenblinde und
  Screenreader ist sie dann nicht mehr erkennbar. Name dezent in der Zeile behalten (z. B. als
  graue Kleinschrift unter dem Titel) oder mindestens als `title`/`aria-label`. Wird die Spalte
  gestrichen, fehlt sie auch beim Sortieren/Lesen der Tabelle.
- **Tabellenzeilen:** `border-left` auf `<tr>` greift nur mit `border-collapse: collapse` und
  kollidiert mit der Zebrastreifung/Hover. Üblicher Weg: `box-shadow: inset 4px 0 0 <farbe>` auf
  der ersten Zelle, Farbe per CSS-Variable (`style="--type-color: …"`) statt Inline-Rahmen.
- **Drei verschiedene Ersatzfarben** für ungültige/fehlende Terminart: `#667eea` (Dashboard),
  `#1F5FBF` (PWA), `#95a5a6` („Allgemein“ in `records.js`). Beim Umbau auf eine festlegen,
  am besten über `variables.css`.
- Die Farbprüfung per Regex (ohne CSP, OI-17) steht an allen drei Stellen einzeln — beim Umbau
  in eine gemeinsame Hilfsfunktion in `utils.js` ziehen.
- Verwandt: [OI-92](#oi-92--tabellen-uneinheitlich-aktionsspalte-nur-in-der-arbeitszeit-fixiert-arbeitszeit-ohne-paginierung)
  (Tabellen einheitlicher machen) — sinnvoll im selben Zug.

**Nachtrag 2026-09-23 — Bedienelemente im festgehaltenen Kalender-Popup:**
- Der Knopf „Bearbeiten“ (`.calendar-event-edit`, `appointments.js` ~Zeile 900) sitzt als
  kleiner Textknopf direkt unter der Rückmeldezeile und liegt ihr sehr nahe — Fehlklicks
  zwischen beiden sind leicht.
- Die Rückmeldezeile ist ein `<button class="response-summary-btn">`
  (`calendarResponseLineHtml()`, ~Zeile 778), sieht aber nicht so aus: `calendar.css`
  ~Zeile 202–208 nimmt ihr Rahmen und Hintergrund **absichtlich** (FI-1-Korrektur: Hover- und
  festgehaltenes Popup sollen gleich aussehen). Erkennbar ist sie nur an Cursor und Hover.
  Diese Entscheidung muss beim Umbau neu abgewogen werden — z. B. Knopfoptik nur im
  festgehaltenen Popup, im Hover-Popup weiter als reiner Text.
- **Idee:** „Bearbeiten“ als gelber Stift wie die Aktionsknöpfe der Tabellen
  (`action-btn btn-icon btn-edit`, `buttons.css` ~Zeile 220) an den rechten Rand des
  Termineintrags, auf Höhe der Titelzeile. Das trennt ihn räumlich von den Rückmeldungen und
  passt zum Eintrag mit farbigem Rand. Braucht `title`/`aria-label` „Termin bearbeiten“, da nur
  ein Symbol. „+ Termin an diesem Tag“ bleibt als Textknopf am Ende der Liste.
- **Seit 1.14.0** steht neben „Bearbeiten“ ein zweiter Knopf „Anwesenheit“ (gleiche Klasse
  `.calendar-event-edit`, ~Zeile 902, nur bei begonnenen Terminen), dazu die Zahlenzeile der
  Anwesenheit. Laut Spec Kalender → Anwesenheit ziehen beide Knöpfe **gemeinsam** um — etwa als
  Symbolgruppe rechts (Stift, Liste). Die Popup-Umbauten des Kalender-Zweigs sind damit
  abgeschlossen, OI-94 kann auf dem heutigen `dev` aufsetzen.

**Nicht sicherheitsrelevant.**

</details>

---

### OI-95 · Die globale Rate-Grenze zählt nur unangemeldete Aufrufe
**Priorität:** entschieden am 2026-09-24, umgesetzt mit 1.14.1 — nicht erneut aufmachen.

Die Grenze von 150 Anfragen je Minute gilt **je IP-Adresse und nur für Aufrufe ohne
Anmeldung**. Angemeldete Konten und Geräte zählen nicht mit. Ein **ungültiger** Token — unbekannt,
deaktiviert oder abgelaufen — gilt dabei als unangemeldet und zählt mit; sonst ließe sich die
Grenze mit Zufallstoken umgehen und das Durchprobieren von Token wäre ungebremst
(`public/api/api.php`, Abschnitt 6.2; Gegenproben in `tests/suites/rate_limit_frontend.php`, der
Flutfall in `tests/db/verify_rate_limit_token.php`).

**Warum nicht für alle.** Die erste Fassung zählte jeden Aufruf je Konto. Damit lief der eigene
Testlauf in 327 Fehlschläge: Eine Maschine erzeugt in 90 Sekunden ein Vielfaches dessen, was ein
Mensch an einem Tag auslöst. Dasselbe träfe im Betrieb die Check-in-App an einem Probenabend, wenn
dreißig Mitglieder gleichzeitig einchecken, oder einen Import. Eine Grenze, die den Normalbetrieb
abwürgt, wird beim ersten Vorfall hochgesetzt und schützt dann gar nicht mehr.

**Was angemeldeten Missbrauch begrenzt.** Er ist einem Konto zurechenbar und lässt sich
abschalten. Die heiklen Einzelwege haben eigene, engere Grenzen, jeweils in der Datenbank gezählt:
Anmeldung (5 Fehlversuche je Konto und IP in 15 Minuten), Stations-PIN (5 je Mitglied, 30 je
Kiosk), Mailversand.

**Messung zur Schreiblast:** Ein vollständiger Testlauf mit rund 1300 Fällen erzeugte **fünf**
Zeilen in `rate_limits` — angemeldete Aufrufe schreiben nichts. Die Last hängt also allein an
dem, was unangemeldet hereinkommt; auf Billighosting unkritisch.

**Folge, bewusst in Kauf genommen:** Angemeldete Aufrufe haben keine Obergrenze mehr. Vorher zählte
der Sitzungsmodus wenigstens Browser-Sitzungen mit Cookie mit — allerdings nur die, und genau
deshalb war die Grenze insgesamt wirkungslos.

**Nicht erneut vorschlagen:** „Endlich auch angemeldete Aufrufe begrenzen." Wer es doch will,
braucht zuerst eine Antwort darauf, wie Testlauf, Check-in-Abend und Import unter der Grenze
bleiben — und misst vorher, wie viele Aufrufe diese Fälle wirklich erzeugen.

---

### OI-96 · Kalendertage mit Terminen sind per Tastatur nicht erreichbar
**Erledigt am 2026-09-28** — mit **1.17.1** (Merge `730f5fc`); **beide Teile**: die
Tastaturbedienung *und* der aus
[OI-80](#oi-80--kalendertage-mit-terminen-keine-tastaturbedienung-feiertag-fehlt-im-vorlesetext)
übernommene Feiertagsname im Vorlesetext. Spec
`docs/superpowers/specs/2026-09-25-kalender-tastaturbedienung-design.md`.

Ein Tag mit Terminen trägt jetzt `role="button"`, `tabindex="0"`, `aria-haspopup="dialog"` und
einen `keydown`-Hörer für Enter und Leertaste. Das festgehaltene Popup ist ein Dialog
(`role="dialog"`, `aria-modal="true"`, `aria-label` mit dem Datum in deutscher Schreibweise) mit
Fokusfang und einer gemeinsamen Schließfunktion für alle Wege — Escape, Klick daneben, Knopf im
Popup. Der Fokusfang liegt als `trapFocus()` in `public/js/modules/utils.js`; es ist der erste im
Projekt, und OI-96 ist bis auf Weiteres sein einziger Aufrufer. Ein Klick auf freie Fläche **im**
Popup nimmt es nicht mehr weg. Das Überfahr-Popup (`fest === false`) blieb unangetastet: kein
`role`, kein `aria-modal`, kein Fokus. Der Feiertagsname steht nun vorn im `aria-label` **beider**
Zweige, auch im leeren — ein Feiertag ohne Termine war zuvor nur als Zahl hörbar.

**Der Fokusrahmen aus OI-94 ist wieder entfallen, nicht genutzt.** Dieser Eintrag nahm am
2026-09-25 an, `.calendar-event-block:focus-visible` in `calendar.css` sei „der Hinweis, dass das
der gedachte Weg ist“ — fokussierbare Termin-Blöcke. Beim Entwerfen zeigte sich der bessere Weg:
Jeder Block wurde `role="group"` mit einem Namen aus Terminart, Uhrzeit und Titel, **ohne**
Tab-Stopp. Wer durch die Knöpfe tabbt, hört beim Betreten der Gruppe, zu welchem Termin sie
gehört; bei drei Terminen an einem Tag spart das drei Tab-Stopps. Die CSS-Regel und ihre
Zusicherung aus `tests/suites/type_accent_frontend.php` sind damit gestrichen — eine Regel ohne
Wirkung und ein Test, der sie bewacht, wären schlechter als ihr Fehlen. Wer Blöcke später doch
fokussierbar machen will (Pfeiltasten, siehe „Nicht in diesem Vorhaben“ in der Spec), legt beides
neu an.

**Die offene Frage der Spec ist beantwortet:** Die 10-ms-Verzögerung vor dem Registrieren des
Klick-Hörers **bleibt**. Die neue Herkunftsprüfung macht sie nicht entbehrlich, denn der öffnende
Klick liegt auf dem Kalendertag, also *außerhalb* des Popups — die Prüfung ließe ihn durch. Die
Begründung steht als Kommentar an der Stelle.

**Prüfung:** neue Suite `tests/suites/calendar_keyboard_frontend.php`, jede Zusicherung mit einer
Mutation gegengeprüft (Lehre aus [OI-107](#oi-107--zusicherungen-die-ein-kommentar-erfüllt)),
Gesamtlauf 1485 grün. Im Browser als Admin **und** als einfaches Mitglied durchgegangen: Enter
öffnet, der Fokus wandert ins erste Bedienelement, Tab läuft um, Shift+Tab rückwärts, Escape
schließt und der Fokus steht wieder auf dem Tag. Als Mitglied gibt es nur **ein** Bedienelement —
Tab bleibt darauf, der Randfall des Fangs. Leere Tage tragen für Mitglieder bewusst keine Rolle,
der Anlegen-Weg gehört Verwaltern. Keine neuen Konsolenfehler.

<details><summary>Ursprünglicher Eintrag</summary>

**Priorität:** mittel · aufgenommen am 2026-09-24 (aus dem Abschlussreview zu 1.14.0)

`createCalendarDay()` ([appointments.js](../public/js/modules/appointments.js)) gibt einem Tag
**mit** Terminen nur `mouseenter`, `mouseleave` und `click` — kein `tabindex`, kein `role`, keinen
Tastatur-Handler. Das festgehaltene Popup entsteht damit ausschließlich mit der Maus. Leere Tage
machen es seit OI-64 richtig vor: Sie bekommen `role="button"`, `tabindex="0"`, `aria-label` und
einen Enter/Space-Handler.

**Wirkung:** Ohne Maus sind die Bedienelemente im Popup unerreichbar — seit 1.14.0 sind das der
Knopf „Anwesenheit“ (Sprung in die Anwesenheitsliste) und die Anwesenheitszahlen je Termin, davor
schon „Bearbeiten“ und die Rückmeldezeile. Das Tagesfeld selbst ist über `aria-label` lesbar, seine
Inhalte sind es nicht. Der Sprung bleibt über das Zeichen 📋 in der Terminliste erreichbar, die
Zahlen haben keinen zweiten Weg.

**Zu tun:** Den Belegt-Zweig genauso behandeln wie den Leer-Zweig darunter (`role`, `tabindex`,
Enter/Space). Dabei klären, wie das Popup per Tastatur wieder geschlossen wird — `mouseleave`
greift dort nicht, es braucht Escape und vermutlich einen Fokusrahmen.

*Überholt:* Es wurde Escape **und** ein Fokusfang, aber kein Fokusrahmen — siehe oben.

**Aus OI-80 übernommen (zusammengelegt am 2026-09-24):** Das `aria-label` eines Tages mit
Terminen nennt Uhrzeit, Terminart, Titel und Rückmeldungen, aber **nicht** den Feiertag
(`calendar-day--holiday`, `holidaysOfYear()`), den sehende Nutzer als Text im Tagesfeld lesen.
Den Feiertagsnamen, sofern vorhanden, vorn ins `aria-label` aufnehmen. Am 24.09. gegen den Code
geprüft: Beide Teile sind weiterhin offen, `tabindex`/`keydown` gibt es nur im Leer-Zweig.

**Reihenfolge geklärt, Zuschnitt verschoben (2026-09-25):** OI-94 ist mit 1.16.0 veröffentlicht,
der Vorbehalt entfällt. Derselbe Umbau hat zugleich vorgearbeitet: Im festgehaltenen Popup ist
jeder Termin jetzt ein eigener Block (`.calendar-event-block`), und ein Fokusrahmen dafür steht
schon in `public/css/components/calendar.css` (`.calendar-event-block:focus-visible`). Damit
endet die Arbeit **nicht** mehr am Tagesfeld: Erreichbar werden müssen die Bedienelemente je
Block, und der vorhandene Fokusrahmen ist der Hinweis, dass das der gedachte Weg ist. Am
2026-09-25 erneut gegen den Code geprüft: Der Belegt-Zweig von `createCalendarDay()` hat
weiterhin nur `mouseenter`, `mouseleave` und `click`; `tabindex`, `role` und `keydown` stehen
allein im Leer-Zweig darunter, und auch der Block selbst trägt kein `tabindex`. Beide Teile des
Punktes bleiben offen.

*Überholt:* Der Fokusrahmen war **nicht** der gedachte Weg. Er ist mit der Umsetzung entfallen,
die Blöcke wurden Gruppen mit Namen statt Tab-Stopps — siehe oben.

**Nicht sicherheitsrelevant.**

</details>

---

### OI-97 · Terminarten kennen keine Gruppengrenze
**Priorität:** niedrig · aufgenommen am 2026-09-24 (aus dem Abschlussreview zu 1.14.0)

`GET appointment_types` steht jedem angemeldeten Konto offen (`requireAdmin()` greift erst ab
POST), und **weder die Liste noch der Einzelabruf** wenden eine Gruppengrenze an. Jedes Mitglied
kann damit sämtliche Terminarten samt ihrer vollständigen Gruppenzuordnung lesen — auch die von
Gruppen, denen es nicht angehört.

Anders als bei den beiden Fällen, die mit 1.14.0 korrigiert wurden, gibt es hier **keine zwei
Wahrheiten**: Liste und Einzelabruf sind gleich offen. Es ist also kein Divergenzfehler, sondern
eine Frage an das Produkt.

**Zu klären:** Ist die Offenheit gewollt? Dafür spricht, dass die Oberfläche die Terminarten
überall zum Übersetzen von `type_id` braucht (Filter, Listen, PWA) und eine Einschränkung dort
Lücken risse. Dagegen spricht, dass Name und Gruppenzuordnung einer Terminart verraten, welche
Gruppen es gibt und was sie tun. Wenn eingeschränkt werden soll, ist der Weg vermutlich, die
**Gruppenliste** je Terminart für Nicht-Verwalter wegzulassen, nicht die Terminart selbst.

**Statistik nach Register ([OI-70](#oi-70--statistik-nach-untergruppe-rechnet-nicht),
seit 1.20.0):** Ein am 2026-10-02 notierter indirekter Weg — die Spalten einer
Registertabelle verrieten die Gruppen von Registerkollegen — ist mit der Korrektur am selben Tag
entfallen. Die Spalten sind jetzt nur noch die Terminarten des Registers und seiner eigenen
Gruppen, nicht mehr die der Gruppen seiner Mitglieder.

**Nicht sicherheitsrelevant** im Sinne von SECURITY.md: kein Zugriff ohne Konto, keine
Rechteausweitung, keine personenbezogenen Daten.

**Kalender-Abo (FI-8, 2026-10-07):** berührt diesen Punkt nicht. Der Feed gibt nur den
Namen der Terminart aus (`CATEGORIES`), nie ihre Gruppenzuordnung.

---

### OI-98 · Lastverhalten von `include=attendance` bei großem Bestand
**Priorität:** niedrig (am 2026-10-08 gemessen, von *mittel* gesenkt) · aufgenommen am 2026-09-24 (Vorbehalt aus der Spec zu 1.14.0)

Seit 1.14.0 hängt `loadAppointments()` ([appointments.js](../public/js/modules/appointments.js))
den Zusatz `include=attendance` an **jeden** Jahresabruf der Termine — nicht nur, wenn der Kalender
sichtbar ist. Jeder Bereich, der den Abruf auslöst (Anwesenheit, Anträge, Arbeitszeit, Statistik),
zahlt die Zählung also mit, für jede Rolle.

Serverseitig fährt `attendanceExpectedMemberIds()`
([appointment_attendance.php](../private/helpers/appointment_attendance.php)) dafür eine Abfrage
über alle begonnenen Termine des Zeitraums mal alle Mitglieder der zugehörigen Gruppen, mit zwei
korrelierten `EXISTS` auf `membership_dates` je Zeile.

**Gemessen** wurde am Demo-Bestand (91 Termine, 33 Mitglieder): mittlerer Aufschlag −5 ms über drei
Läufe, also im Rauschen, Antwort rund 6 KB größer. **Nicht gemessen** wurde ein großer Verein, etwa
200 Mitglieder und 300 Termine im Jahr.

**Zu tun:** Einmal mit großem Bestand messen. Falls es klemmt, ist der richtige Hebel ein
**monatsweiser** Abruf für den Kalender — nicht eine zweite Variante des Jahresabrufs ohne Zahlen:
Beide füllten denselben Cache-Schlüssel, und dann bräuchte jeder Treffer eine Prüfung „enthält diese
Kopie die Zahlen?“. Genau daraus entsteht später ein veralteter Balken.

**Am 2026-09-25 gegen den Code geprüft: unverändert.** `loadAppointments()` hängt
`include: 'attendance'` weiterhin an **jeden** Jahresabruf, unabhängig davon, ob der Kalender
sichtbar ist. Die Messung mit großem Bestand steht weiter aus.

**Am 2026-10-08 gemessen.** Eigenes Worktree mit Datenbankkopie, synthetischer Bestand aus
einem Generator (Seed fest), XAMPP unter Windows mit PHP 8.2 **ohne OPcache**. Ein leerer
Request kostet dort schon 105–110 ms; aussagekräftig ist der Unterschied mit und ohne Zusatz.

| Bestand | Mitglieder | Gruppen | Termine/Jahr | records | erwartete Paare 2026 |
|---|---:|---:|---:|---:|---:|
| L („großer Verein“) | 200 | 6 | 300 | 46 735 | 18 068 |
| XL (Stress) | 500 | 6 | 600 | 239 370 | 95 492 |

Mediane in ms, je 10 Läufe nach einem Aufwärmlauf (`GET appointments&year=…`):

| | ohne Zusatz | mit `include=attendance` | Aufschlag |
|---|---:|---:|---:|
| L admin 2026 / 2025 | 152 / 146 | 224 / 219 | +72 / +73 |
| L user 2026 / 2025 | 147 / 133 | 204 / 202 | +57 / +69 |
| XL admin 2026 / 2025 | 268 / 246 | 624 / 671 | +356 / +425 |
| XL user 2026 / 2025 | 265 / 261 | 571 / 612 | +306 / +351 |

Das Dashboard löst beim Start **einen** solchen Abruf aus (`sharedLoad()` legt Bereich und
Hintergrundladen zusammen), danach je Jahreswechsel und nach Ablauf der Cache-TTL einen.
Für L also unkritisch, für XL spürbar, aber unter einer Sekunde.

**Ursache, kein Index-Problem:** Die Kosten wachsen linear mit der Zahl der erwarteten Paare
(Termine × erwartete Mitglieder). Die Soll-Paar-Abfrage nutzt durchgehend Indizes; die beiden
korrelierten Unterabfragen auf `membership_dates` laufen über `idx_member_dates`. MariaDB schaltet
ihren Unterabfrage-Cache aber nach 200 Fehltreffern ab (`expression_cache: disabled`), sodass
`NOT EXISTS` bei XL gut 104 000-mal läuft — etwa die Hälfte der 138 ms Datenbankzeit; der Rest
bis rund 280 ms ist PHP, das die Paare holt und zählt. Zwei Index-Kandidaten
(`membership_dates(member_id, start_date, end_date)`, `records(appointment_id, member_id, status)`)
brachten über HTTP nichts Messbares und wurden verworfen. Eine Zählung per `GROUP BY` in SQL
sparte nur 15 %.

**Umgesetzt (Abhilfe für Mitglieder):** Ein Konto ohne Verwaltungsrechte bekommt nur
`own_attendance`, die Zahlen über andere sieht es nie. `attendanceAttachSummaries()` berechnete
dafür trotzdem die Soll-Menge des ganzen Vereins und las alle Records; jetzt grenzen beide
Abfragen auf das eigene Mitglied ein (Filter `member_id` von `expectedPairsSql()`), ohne
verknüpftes Mitglied entfallen sie. Antwortform und Cache-Schlüssel bleiben gleich — also nicht
die oben verworfene zweite Variante. Nachmessung XL: **user 2026 / 2025 mit Zusatz 277 / 266 ms**
(vorher 571 / 612), praktisch so schnell wie ohne Zusatz; admin unverändert (642 / 703 ms,
Rauschen). Wächter: `tests/suites/attendance_member_scope_unit.php`.

**Offen, nur bei Bedarf:** Für Verwalter bleibt der Jahresabruf bei XL um 0,6–0,7 s. Der Hebel
ist weiterhin der monatsweise Abruf für den Kalender (gemessen: ein Monat mit Zahlen rund
180 ms), mit eigenem Cache-Schlüssel je Monat. Erst angehen, wenn ein Verein dieser Größe die
Ladezeit tatsächlich bemerkt.

**Nicht sicherheitsrelevant.**

---

### OI-99 · Aufräumen der Altdaten verwirft den Zwischenspeicher nicht
**Priorität:** erledigt am 2026-09-30 — mit **1.19.0** · aufgenommen am 2026-09-24 (aus dem Abschlussreview zu 1.14.0)

**Erledigt am 2026-09-30** (`92bd36e`, veröffentlicht mit **1.19.0**): Nach erfolgreichem Aufräumen werden `records`, `appointments`, `exceptions` und `workSessions` ohne Jahresangabe verworfen.

Die Aufräumfunktion in den Einstellungen (`apiCall('cleanup', 'POST', …)` in
[settings.js](../public/js/modules/settings.js)) löscht serverseitig Anwesenheitsdaten jenseits der
eingestellten Frist (`cleanup_years_records`, Vorgabe drei Jahre). Die Oberfläche verwirft danach
**nichts** — weder `records` noch, seit 1.14.0, `appointments` mit den Anwesenheitszahlen.

**Wirkung:** Wer nach dem Aufräumen ohne Neuladen in ein betroffenes Jahr wechselt, sieht Daten,
die es nicht mehr gibt. Der falsche Stand hält höchstens `CACHE_TTL` an — **zehn Minuten**
([ui.js](../public/js/modules/ui.js)) — und verschwindet mit jedem Neuladen der Seite, weil der
Zwischenspeicher nur im Arbeitsspeicher liegt.

**Es ist ein reiner Anzeigefehler, keine falsche Auswertung.** Statistik, Pünktlichkeit und
Druckberichte holen ihre Zahlen über eigene Ressourcen direkt vom Server und rühren
`dataCache.appointments` nicht an (geprüft: nur `appointments.js`, `records.js`, `exceptions.js`
und `worktime.js` greifen darauf zu, alle vier nur für Anzeige und Auswahlfelder). Betroffen sind
also die Terminliste, der Kalender samt der Anwesenheitszahlen aus 1.14.0 und die Terminauswahl in
Anträgen und Zeiterfassung — nicht die Auswertung.

In der Praxis selten, weil betroffen nur Jahre jenseits der Löschfrist sind und die kaum im
Zwischenspeicher liegen.

**Zu tun:** Nach erfolgreichem Aufräumen `invalidateCache('records')` und
`invalidateCache('appointments')` aufrufen, beide **ohne** Jahresangabe — das Aufräumen trifft
mehrere Jahre auf einmal. Muster und Begründung stehen an den entsprechenden Stellen in
[records.js](../public/js/modules/records.js) und
[import_export.js](../public/js/modules/import_export.js).

**Nicht sicherheitsrelevant.**

---

### OI-100 · API-Abgleich: Schreibpfade und fünf Lesepfade nicht bewacht
**Priorität:** weitgehend erledigt am 2026-09-30 — mit **1.19.0**, Rest niedrig · aufgenommen am 2026-09-24 (Rest aus
[OI-66](#oi-66--apimd-gegen-die-echten-antworten-prüfen), bis dahin ohne eigene Nummer)

**Weitgehend erledigt am 2026-09-30** (veröffentlicht mit **1.19.0**):
- **Lesepfade** (`4ba591a`): `session_info`, `update_check`, `appointment_series`, beide Lesepfade von `appointment_responses`.
- **Schreibpfade und Check-in** (`6834dc7`, neue Suite `tests/suites/api_doc_keys_write.php`): alle 25 Pfade, zu denen API.md eine Erfolgsantwort als JSON zeigt, in einer eigenen Testwelt — Anmeldung, Mitglieder, Termine, alle Serienaktionen, Geräte, `regenerate_token` (an einem Wegwerf-Gerät), Station `status`/`totp`/`identify`, `auto_checkin` (Hardware-Terminal), `totp_checkin` (Code vom Kiosk), Rückmeldung, Arbeitszeit, Import, `cleanup` mit Fristen, die nichts treffen. Schalter werden zurückgestellt; belegt, dass zwei Läufe keine Zeilenzahl ändern.
- **Dabei gefunden und korrigiert** (`694725a`): API.md dokumentierte die Antworten von Login (Web), Login (Token) und `regenerate_token` falsch (Kontodaten stehen im Objekt `user`; `regenerate_token` liefert `api_token` statt `token`, kein `success`), dazu die Berechtigung von `regenerate_token`.
- Werkzeuge liegen jetzt gemeinsam in `tests/lib/api_doc.php`.

**Bewusst nicht aufgerufen**, weil der Aufruf über die Testwelt hinaus wirkt (die Suite läuft auch gegen die gemeinsame Entwicklungsinstanz): `register` und `password_reset_request` (Mails, Rate-Grenzen), `update_check` POST (GitHub), `upload-logo` (löscht die Logodatei), `regenerate_token` ohne `user_id` und `change_password` (Zugänge der Testkonten), `settings` POST (SMTP-Datei, Testmail).

**Offen — nicht prüfbar, weil API.md keine Erfolgsantwort als JSON zeigt:** POST/PUT/DELETE `records` (einzeln), PUT/DELETE `appointments`, `exceptions` (POST, Erfolg von PUT, DELETE), `member_groups`, `appointment_types`, `activity_types`, `membership_dates`, DELETE `appointment_responses`, `work_sessions` ohne `action` (Nachtrag, Korrektur, Löschung), Station `checkin` und `work_*`, `users` (POST, PUT, DELETE), `activate_user`, `user_status`, `change_pin`, PUT `settings`. Bei `activate_user` und `user_status` weicht zudem das dokumentierte **Request**-Format vom Code ab. Wer die Liste schließen will, ergänzt in API.md je ein Antwortbeispiel und einen Eintrag in der Schreibsuite.

`tests/suites/api_doc_keys.php` hält seit 1.14.0 für die Lesepfade fest, dass jeder in `API.md`
dokumentierte Antwortschlüssel in der echten Antwort vorkommt. **Nicht** bewacht sind:

- alle **Schreibpfade** (POST/PUT/DELETE) — sie brauchen eine Welt zum Anlegen und Aufräumen;
- die Lesepfade `appointment_responses`, `session_info`, `update_check`, die Terminserien und
  die Check-in-Endpunkte (`auto_checkin`, `totp_checkin`, `station`);
- bei `holidays` und `my_open_items.items` die inneren Schlüssel — bewusst, weil dort
  Kalenderdaten die Schlüssel sind bzw. die Felder am `kind` hängen.

Ohne Wächter kann die Dokumentation dieser Pfade wieder auseinanderlaufen, wie vor OI-66 an 30
Stellen geschehen.

**Zu tun:** Die fehlenden Lesepfade in `adEndpoints()` aufnehmen (günstig, dieselbe Mechanik).
Für Schreibpfade entscheiden, ob sich der Aufwand lohnt — Kandidaten zuerst dort, wo Fremdgeräte
anbinden (`totp_checkin`, `station`), weil ein falsches Format dort erst beim Anwender auffällt.

**Nicht sicherheitsrelevant.**

---

### OI-104 · Die Spaltenzahl der Anwesenheitsliste steht an sechs Stellen
**Priorität:** niedrig · aufgenommen am 2026-09-25 (beim Umbau für
[OI-94](#oi-94--terminfarbe-als-randakzent-statt-badge-terminliste-anwesenheit-kalender-popup))

Wie viele Spalten die Anwesenheitsliste hat, ist an sechs Stellen festgehalten:

| Wo | Was |
|---|---|
| [index.html](../public/index.html) ~Zeile 1016 | der Kopf im Markup |
| [ui.js](../public/js/modules/ui.js), `updateTableHeaders()` | schreibt denselben Kopf beim Sprachaufbau neu |
| [records.js](../public/js/modules/records.js), `updateTableHeader()` | **vier** Zweige: `member`, `appointment`, `all` für Verwalter, `all` für einfache Nutzer |
| `records.js`, `ATTENDANCE_LIST_COLSPAN`, `RECORDS_LIST_COLSPAN`, `MEMBER_ATTENDANCE_COLSPAN` | die Breite der Leerzeile je Modus |

`updateTableHeader()` überschreibt bei jedem Moduswechsel, was `index.html` und `ui.js` gesetzt
haben — wer nur dort eine Spalte streicht, bekommt sie im Betrieb zurück. Genau das ist bei OI-94
passiert und nur durch einen Test aufgefallen.

**Was OI-94 getan hat:** die drei `colspan`-Zahlen zu benannten Konstanten mit Kommentar gemacht
und an beiden Kopfstellen einen Warnhinweis hinterlassen. Das mildert den Fund, löst ihn nicht:
Es sind weiterhin sechs Stellen, die von Hand übereinstimmen müssen.

**Die saubere Fassung** wäre eine Titel-Tabelle je Modus — ein Array von Überschriften, aus dem
sich der Kopf rendert und `colspan` als dessen `.length` ergibt. Dann gäbe es **eine** Stelle
statt sechs, und die spröde Regex-Zerlegung `taRecordHeads()` in
`tests/suites/type_accent_frontend.php`, die heute die `thead.innerHTML`-Zeichenketten der vier
Zweige auseinandernimmt, könnte ersatzlos entfallen.

**Warum nicht in OI-94:** ein eigener Umbau mit Regressionsrisiko über vier Modi und zwei Rollen.
OI-94 war ein Gestaltungsvorhaben; es hätte die Prüfung seiner eigenen Änderung mit der Prüfung
eines fremden Umbaus vermischt.

**Nicht sicherheitsrelevant.**

---

### OI-105 · Dieselbe Spalte heißt im Betrieb zweimal anders
**Priorität:** erledigt am 2026-09-30 — mit **1.19.0** · aufgenommen am 2026-09-25 (beim Umbau für
[OI-94](#oi-94--terminfarbe-als-randakzent-statt-badge-terminliste-anwesenheit-kalender-popup))

**Erledigt am 2026-09-30** (`35b69a8`, veröffentlicht mit **1.19.0**): Entscheidung des Nutzers „Ankunftszeit“; die vier Zweige in `records.js` folgen. OI-104 (eine Titel-Tabelle statt sechs Stellen) bleibt offen.

Die Ankunftsspalte der Anwesenheitsliste trägt zwei verschiedene Überschriften:

- [index.html](../public/index.html) ~Zeile 1018 und `updateTableHeaders()` in
  [ui.js](../public/js/modules/ui.js) schreiben **„Ankunftszeit“**;
- alle vier Zweige von `updateTableHeader()` in [records.js](../public/js/modules/records.js)
  (~Zeile 2010) schreiben **„Ankunft“**.

**Folge:** Die Liste startet mit „Ankunftszeit“ und wechselt beim ersten Moduswechsel — etwa beim
Sprung in die Liste eines Termins — stillschweigend auf „Ankunft“. Vorbestehend, nicht durch
OI-94 entstanden; dort nur sichtbar geworden, weil beide Kopfstellen nebeneinander zu ändern
waren.

**Zu tun:** Eine Schreibweise festlegen und an beiden Stellen führen. Hängt sachlich an
[OI-104](#oi-104--die-spaltenzahl-der-anwesenheitsliste-steht-an-sechs-stellen) — mit einer
Titel-Tabelle je Modus kann der Fall gar nicht mehr auftreten.

**Warum nicht in OI-94:** Der Wortlaut der Ankunftsspalte hat mit der Terminart nichts zu tun.
Eine Umbenennung im selben Commit hätte eine Textänderung in ein Gestaltungsvorhaben geschmuggelt.

**Nicht sicherheitsrelevant.**

---

### OI-106 · Das Formularfeld für die Terminart beim Erfassen ist toter Code
**Priorität:** erledigt am 2026-09-30 — mit **1.19.0** · aufgenommen am 2026-09-25 (beim Umbau für
[OI-94](#oi-94--terminfarbe-als-randakzent-statt-badge-terminliste-anwesenheit-kalender-popup)) ·
**Entscheidung des Nutzers vom 2026-09-25:** bewusst nicht in OI-94 geklärt

**Erledigt am 2026-09-30** (veröffentlicht mit **1.19.0**) — Entscheidung des Nutzers: entfernen. Markup `#recordAppointmentTypeGroup`, `updateAppointmentTypeDisplay()`, der auskommentierte Aufruf und `createAppointmentTypeBadge()` sind weg; damit gibt es im Dashboard kein Schildchen der Terminart mehr. Die Zusicherungen in `tests/suites/type_accent_frontend.php`, die das Schildchen erhalten sollten, sind durch einen Test ersetzt, der die Rückkehr meldet.

`updateAppointmentTypeDisplay()` ([records.js](../public/js/modules/records.js) ~Zeile 1386) setzt
das Schildchen der Terminart in ein Feld des Erfassungsdialogs. Die Funktion hat **keinen lebenden
Aufrufer**: Der einzige steht seit `1468a8a` (2025-12-17) auskommentiert (`records.js` ~Zeile 1196).
Der zugehörige Container `#recordAppointmentTypeGroup` ([index.html](../public/index.html)
~Zeile 1705) steht auf `display: none` und wird nur noch einmal ausgeblendet (`records.js`
~Zeile 1157), nie eingeschaltet. Im Browser ist an dieser Stelle nichts zu sehen — geprüft am
2026-09-25.

**Vermutlicher Grund:** Das Auswahlfeld darüber nennt die Terminart bereits selbst
(„Probe (18.12.2026 - 20:00) [Gesamtprobe]“). Das Feld war damit doppelt.

**Folge für OI-94:** Die Spec entschied, `createAppointmentTypeBadge()` **aufzuteilen statt zu
ersetzen** — die Listen bekommen `appointmentTypeAccent()`, das Schildchen bleibt für das
Formularfeld erhalten. Diese Entscheidung beruht auf einem Aufrufer, der nicht läuft: Nach OI-94
hat `createAppointmentTypeBadge()` faktisch **null** lebende Aufrufer.

**Zu klären:** Entweder entfallen Funktion, auskommentierter Aufruf und Markup zusammen — dann
verschwindet das letzte Schildchen der Terminart aus dem Dashboard —, oder das Feld wird
wiederbelebt, dann braucht es einen Grund, warum die Angabe neben dem Auswahlfeld nochmals
erscheinen soll.

**Warum nicht in OI-94:** ausdrücklich so entschieden. OI-94 sollte die Gestaltung ändern, nicht
nebenbei einen Dialog entkernen; und ob ein seit neun Monaten stillgelegtes Feld weg soll oder
zurückkommt, ist eine Produktfrage, keine Aufräumarbeit.

**Nicht sicherheitsrelevant.**

---

### OI-107 · Zusicherungen, die ein Kommentar erfüllt
**Priorität:** erledigt am 2026-09-28, veröffentlicht mit 1.17.0, abschließender Testcommit
(`4414986`) mit 1.17.1 · aufgenommen am 2026-09-25 (beim Umbau für
[OI-94](#oi-94--terminfarbe-als-randakzent-statt-badge-terminliste-anwesenheit-kalender-popup))

Beim Umbau fiel auf: Eine Zusicherung der Form `str_contains($body, 'safeTypeColor(')` findet den
Funktionsnamen **auch im Kommentar darüber**. Dadurch blieb die gesamte Suite grün, obwohl die
Farbprüfung der Terminliste ersatzlos entfernt war — der erklärende Kommentar allein hielt den
Test am Leben.

**Warum das mehr ist als ein Testfehler:** Ohne Inhaltssicherheitsrichtlinie
([OI-17](#oi-17--keine-content-security-policy)) ist `safeTypeColor()` die einzige Schranke
zwischen dem Farbfeld einer Terminart und dem `style`-Attribut im Markup. Ein Wächter, der einen
Namen statt einer Wirkung prüft, sichert genau dann nichts, wenn es darauf ankommt.

**In OI-94 behoben** für die betroffenen Stellen: Geprüft wird jetzt die **Herkunft des Wertes**
(dass die gesetzte Variable aus dem Rückgabewert der Prüffunktion stammt), nicht das Vorkommen
eines Namens im Dateitext. Zwei dieser Stellen fielen erst im Abschlussreview auf — das Schildchen
in `records.js` und, schwerer wiegend, die Farbkachel der Terminartenverwaltung in
`management.js`, die anders als das Schildchen einen lebenden Aufrufer hat. Beide Wächter sind mit
einer Mutation gegengeprüft: Wird der rohe Datenbankwert eingesetzt, schlagen sie an.

**Derselbe Mechanismus steckt vermutlich in weiteren Suiten.** `str_contains` über einen
Dateiinhalt ist das übliche Werkzeug der statischen Gegenproben unter `tests/suites/`, und jede
dieser Stellen ist blind gegenüber dem Unterschied zwischen Code und Kommentar.

**Der Auftrag war:** ein eigener Durchgang durch `tests/suites/` mit der Frage, welche
Zusicherungen ein Vorkommen prüfen, das ein Kommentar erfüllen kann — Vorrang für die, die eine
Sicherheitseigenschaft festhalten; wo es sich lohnt, die Wirkung statt des Namens festnageln,
sonst wenigstens Kommentare vor dem Prüfen entfernen.

**Umgesetzt (1.17.0):**
- `tests/lib/source.php`: `sourceCode()` liest Quelltext ohne Kommentare, je Sprache — JS über
  einen Tokenizer, der Zeichenketten, Template-Literale und Regex-Literale kennt; PHP über
  `token_get_all`; dazu CSS, HTML samt Inline-Skripten, SQL und `.htaccess`. Die Zeilenstruktur
  bleibt erhalten. Der JS-Entferner ist gegen esprima abgeglichen: gleiche Token-Folge in allen
  31 JS-Dateien unter `public/`. `rawSource()` liest bewusst roh (Copyright-Kopf, Doku-Wächter).
- Alle Suiten lesen darüber; `tests/suites/source_lib.php` verbietet `file_get_contents` in den
  Suiten.
- Die Umstellung deckte **sechs** Zusicherungen auf, die am Kommentar hingen — darunter der
  14-Tage-Horizont der PWA (die Konstante stand nur im Kommentar, der Code nutzt eine
  Hilfsfunktion) und die Rate-Grenze (der Test las 3600 Zeichen ab einer Kommentarüberschrift).
  Nach dem Merge von OI-103 kam eine **siebte** hinzu: Die Aktivitätsregel der Station stand in
  `station.php` nur noch im Kommentar, auf `origin/dev` blieb der Test deshalb grün. Er prüft
  jetzt die Kette `stationAuthenticate()` → `memberIsActiveOn()` → `getMemberActivityWhere()`.
- Wirkung statt Name: `tests/suites/html_sinks_frontend.php` verfolgt jede HTML-Senke
  (`innerHTML`, `insertAdjacentHTML`, `showToast`, Markup-Templates) über Zwischenvariablen bis
  zum Freitextfeld; Ausnahmen tragen eine Prüfung ihrer Herkunft. `module_imports.php` prüft
  zusätzlich die Gegenrichtung — ein Aufruf ohne Import war in `import_export.js` unbemerkt.
- Mutationsprobe: Von 67 einzeln entfernten Maskierungen, die eine Suite ausdrücklich verlangt,
  blieben vorher **44** unbemerkt, danach **keine**.

**Der Wächter selbst musste geprüft werden**, nicht nur die Suiten, die er bewacht. Zwei
Werkzeugfehler kamen erst beim Anwenden ans Licht, beide nur durch Mutationsproben:
`html_sinks_frontend.php` kannte **keine Regex-Literale** — ein `"` in `/"/` brachte seine Scanner
aus dem Takt, wodurch ganze Markup-Vorlagen unsichtbar wurden — und es stieg **nicht in
verschachtelte Vorlagen** ab, sodass fünf von sechzehn `style`-Einsetzungen still herausfielen.
Beides behoben und mit Selbstproben festgenagelt.

**Was dahinter lag:** Der Durchgang führte zu einer Sicherheitslücke, veröffentlicht mit 1.17.0
als GHSA-fj3f-3q3v-w274: Freitext gelangte an mehreren Stellen unmaskiert oder mit einer
Maskierung ohne Anführungszeichen in HTML-Attribute. Die erste Fassung des neuen Wächters hielt
`escapeHtml()` für ausreichend, ohne zu prüfen, **wohin** der Wert geht — dieselbe Bauart
„Name statt Wirkung“, eine Ebene tiefer. Gefunden hat das erst die Durchsicht einer zweiten
Sitzung. Seit 1.17.0 erkennt der Wächter Attributkontexte
([OI-112](#oi-112--strenge-attributregel-gilt-nur-für-style-nicht-für-on)).

**Ausgelagert, inzwischen erledigt:** [OI-110](#oi-110--testsuiten-durchsuchen-fremde-arbeitsbäume-im-projektverzeichnis)
(Suiten sehen fremde Arbeitsbäume; mit 1.18.0, `e5adab3`), [OI-111](#oi-111--showtoast-maskiert-nicht-die-aufrufer-tun-es-einzeln)
(`showToast()`; mit 1.19.0), OI-112 (`on…`-Attribute; mit 1.18.0 gegenstandslos).

**Letzter Rest, am 2026-09-28 nach 1.17.0 behoben, veröffentlicht mit 1.17.1 (`4414986`):** `file()` las in **vier** Suiten weiter am
Entferner vorbei (`assets.php` 3×, `mailer_unit.php`, `pwa_escaping_frontend.php`,
`registration_unit.php`) — dieselbe Falle durch eine andere Tür. `registration_unit` hätte ein
Kommentar mit `inTransaction()` in der Zeile vor `rollBack()` genügt; `mailer_unit` hatte einen
eigenen Filter, der nur ganzzeilige Kommentare kannte. Alle lesen jetzt über `sourceLines()`, und
der Wächter in `source_lib.php` verbietet jeden lesenden Zugriff an der Bibliothek vorbei
(`file_get_contents`, `file`, `readfile`, `SplFileObject`, `fopen` mit Lesemodus). Vor der
Umstellung schlug er an genau diesen sechs Stellen an.

**Nicht wiederholt:** Eine breite Mutationsprobe über **jede** `escapeHtml`-Stelle wurde bei 116 von
192 Stellen abgebrochen (79 erkannt, 37 unbemerkt) — gemessen vor den Erweiterungen des Wächters in
1.17.0.

**Warum nicht in OI-94:** Der Vorgang hat seine eigenen Wächter geradegezogen; eine Durchsicht
aller Suiten ist Arbeit an der Testbasis und gehört nicht in ein Gestaltungsvorhaben.

**Einordnung bei Aufnahme:** „nicht sicherheitsrelevant“ — es ging um die Verlässlichkeit der
Wächter. Für die Wächter selbst stimmte das; hinter ihnen lag die oben genannte Lücke.

---

### OI-108 · Die Check-in-App führt ihre eigene, lockerere Farbprüfung
**Priorität:** erledigt am 2026-09-30 — mit **1.19.0** · aufgenommen am 2026-09-25 (aus dem Abschlussreview zu
[OI-94](#oi-94--terminfarbe-als-randakzent-statt-badge-terminliste-anwesenheit-kalender-popup))

**Erledigt am 2026-09-30** (`dee5c66`, veröffentlicht mit **1.19.0**) — Entscheidung des Nutzers: Ersatzfarbe vereinheitlichen. `safeHexColor()` der PWA prüft wie `safeTypeColor()` (3, 4, 6, 8 Stellen) und fällt auf `var(--type-color-none)` zurück, in `checkin/css/style.css` mit demselben Wert wie im Dashboard (`#7f8c8d`); ein Test hält beide Werte gleich. Die PWA behält ihre eigene Funktion, weil sie `utils.js` nicht lädt. Wie im Dashboard bleibt der Farbpunkt einer Tätigkeit **ohne** Farbe `#1F5FBF`.

`/^#[0-9a-f]{3,8}$/i` steht in [public/checkin/js/app.js](../public/checkin/js/app.js) nur
noch **einmal**, in `safeHexColor()`; seit 1.17.0 (`eb77fae`) laufen auch die Rückmeldekarten,
`historyItem()`, der Tätigkeitspunkt und `getTypeColor()` darüber. Das ist die Fassung, die OI-94 im Dashboard abgelöst hat: Sie lässt auch die Hexlängen 5 und 7 durch,
die es in CSS nicht gibt. Ein solcher Wert passiert die Prüfung als „sicher“, ergibt aber eine
ungültige Deklaration, die der Browser wortlos verwirft.

**Warum es hier besonders zählt:** `historyItem()`
([app.js:2914](../public/checkin/js/app.js)) setzt in Zeile 2917 damit einen `borderLeftColor` —
genau den Randakzent, dessen Versagensfall OI-94 beschreibt. Bei einer Farbe der Länge 5 oder 7
fehlt der Streifen dann **ganz**, statt grau zu erscheinen. Die Funktion hat drei lebende Aufrufer
(Arbeitszeitverlauf, Anwesenheitsverlauf, Anträge). Die PWA war das Vorbild für den ganzen Umbau
und hat den Fehler noch.

**Warum es nicht in OI-94 gehörte:** Die Spec nimmt die Check-in-App ausdrücklich aus. Sie bezieht
ihre Farben **nicht** aus `variables.css`, hat eigene Ersatzfarben und einen eigenen Service
Worker; `utils.js` mit `safeTypeColor()` ist ein ES6-Modul des Dashboards, das die PWA nicht lädt.
Eine gemeinsame Prüfung über beide Anwendungen hinweg ist ein eigener Schritt.

**Offen bleibt nur:** die Prüfung auf die Längen 3/4/6/8 beschränken und die Ersatzfarbe
festlegen.

**Zu klären:** Ob die PWA `safeTypeColor()` mitbenutzen kann — und auf welchem Weg, ohne die
Trennung der beiden Auslieferungen aufzuweichen — oder ob sie ihre eigene Fassung behält und nur
enger gefasst wird (3, 4, 6, 8). Mitzuentscheiden ist die **Ersatzfarbe**: Die PWA führt derzeit
zwei (`#1F5FBF` für Rückmeldekarte und Tätigkeitspunkt, `#95a5a6` für Verlauf und
`getTypeColor()`), das Dashboard seit OI-94 nur noch `--type-color-none`.

**Nicht sicherheitsrelevant:** Die Prüfung ist vorhanden und schließt eingeschleustes CSS aus;
die zu weite Fassung kostet die Ersatzfarbe, nicht die Schranke.

---

### OI-110 · Testsuiten durchsuchen fremde Arbeitsbäume im Projektverzeichnis
**Priorität:** erledigt am 2026-09-28 — mit **1.18.0** (`e5adab3`) · aufgenommen am 2026-09-28

Die Desktop-App legt Arbeitsbäume unter `.claude/worktrees/<name>/` **innerhalb** des
Projektverzeichnisses an. Dort liegt eine vollständige Kopie des Repositorys, einschließlich
`tests/` und `private/`.

`tests/suites/mailer_unit.php` durchläuft `$repoRoot` rekursiv und überspringt dabei `/tests/`
und `/.git/`, aber **nicht** `/.claude/`. Es findet deshalb die Dateien des fremden Arbeitsbaums
und meldet sie als Verstoß — zwei rote Tests, ohne dass etwas kaputt ist. Am 2026-09-28
beobachtet mit `.claude/worktrees/unruffled-feynman-3b7d94`.

**Das betrifft nicht nur diese eine Suite.** Rekursiv durchsuchen den Baum ebenfalls:
`assets.php`, `escape_html_frontend.php`, `module_imports.php`, `update_package_unit.php`.
Dass bisher nur `mailer_unit` auffiel, heißt nur, dass die anderen nach Mustern suchen, die im
fremden Baum zufällig nicht vorkamen — nicht, dass sie gefeit sind.

**Wirkung:** Wer einen Arbeitsbaum über die Desktop-App anlegt, färbt den Gesamtlauf aller
anderen Sitzungen rot. Das trifft besonders die Release-Sitzung, die vor einem Tag einen grünen
Lauf braucht — sie sieht dann einen Fehler, der keiner ist, und muss ihn wegerklären.

**Zu tun:** `.claude/` in allen fünf Suiten überspringen. Sinnvoller als fünf Einzelfilter wäre
ein gemeinsamer Helfer in `tests/lib/` — etwa ein Iterator, der die auszuschließenden
Verzeichnisse an einer Stelle kennt. `.gitignore` schließt `.claude` bereits aus; die Suiten
lesen aber das Dateisystem, nicht git.

**Nicht sicherheitsrelevant.**

**Umgesetzt:** `projectFiles()` in `tests/lib/source.php` liefert die Dateien einer Endung und
betritt `.git`, `.claude` und `node_modules` auf keiner Tiefe (`PROJECT_FILES_SKIP_DIRS`, eine
Stelle). `mailer_unit`, `assets`, `escape_html_frontend` und `module_imports` laufen darüber;
`source_lib` verbietet eigene `RecursiveDirectoryIterator` in den Suiten (Ausnahme:
`update_package_unit` räumt damit eigene Temp-Verzeichnisse ab). Gegenprobe: Ein Verstoß unter
`.claude/worktrees/` bleibt grün, derselbe unter `private/` wird rot.

**Richtigstellung zur Reichweite:** Tatsächlich durchlief nur `mailer_unit` das
Projektwurzelverzeichnis. `assets`, `escape_html_frontend` und `module_imports` laufen über
`public/` bzw. `public/js/` und waren nie betroffen, `update_package_unit` nur über eigene
Temp-Verzeichnisse. Umgestellt sind sie trotzdem, damit kein Durchlauf die Ausnahmen selbst
kennen muss.

---

### OI-111 · `showToast()` maskiert nicht, die Aufrufer tun es einzeln
**Priorität:** erledigt am 2026-09-30 — mit **1.19.0** · aufgenommen am 2026-09-28

**Erledigt am 2026-09-30** (`33e4d28`, veröffentlicht mit **1.19.0**): `showToast()` setzt die Meldung per `textContent`, die Aufrufer maskieren nicht mehr selbst. Es waren **sechs** Aufrufer, nicht fünf — der neue Wächter fand den sechsten in `management.js` (Standard-Terminart). `html_sinks_frontend.php` führt `showToast` nicht mehr als HTML-Senke, sondern prüft `textContent` und verbietet doppelte Maskierung; `hsIsRawField()` erkennt jetzt Rückfallketten über ein zweites Feld.

`showToast()` (`public/js/modules/ui.js`) setzt seine Meldung per `innerHTML`, maskiert sie aber
nicht. Statt dessen maskieren **fünf** Aufrufstellen selbst (`appointments.js` 2×,
`management.js` 2×, `users.js` 1×) — und die übrigen nicht. Genau diese Aufteilung „die Senke
verlässt sich auf ihre Aufrufer“ hat schon einmal dazu geführt, dass eine Stelle vergessen wurde.

`api.js` schiebt bei jeder Fehlerantwort `result.message || result.hint` dorthin. **Ein Weg von
einem Nutzer zu einem anderen wurde gesucht und nicht gefunden** (2026-09-28): Die Meldungstexte
der Handler sind fest formuliert; die einzigen fremdbestimmten sind `$e->getMessage()`-Pfade, und
die sieht nur der Absender selbst. Es ist also kein Angriffsweg, sondern eine Bauart, die
irgendwann einer wird.

**Zu tun:** In `showToast()` zentral maskieren. Dabei müssen die fünf Aufrufstellen ihr eigenes
`escapeHtml()` verlieren, sonst steht dort künftig `&amp;amp;`. Der Wächter
`html_sinks_frontend.php` führt `showToast` dann wieder als Senke.

**Nebenbefund:** `hsIsRawField()` im Wächter erkennt nur einen Rückfall auf ein Literal, nicht die
verkettete Form `feld || anderesFeld || 'x'`. Deshalb fällt diese Stelle heute nicht auf. Beides
gehört zusammen behoben.

**Nicht sicherheitsrelevant.**

---

### OI-112 · Strenge Attributregel gilt nur für `style`, nicht für `on…`
**Priorität:** erledigt am 2026-09-29 — mit **1.18.0** gegenstandslos: seit OI-17 Etappe 2 gibt es im Dashboard
keine `on…`-Attribute mehr; `csp.php` verbietet sie · aufgenommen am 2026-09-28

Seit 2026-09-28 erkennt `tests/suites/html_sinks_frontend.php` Attributkontexte und verlangt für
`style`-Attribute mehr als Maskierung: Der Wert muss durch `safeTypeColor()`/`safeHexColor()`
laufen, eine Zahl sein oder ein Literal. Für `on…`-Attribute gilt diese Strenge **nicht**, obwohl
dort derselbe Grund vorliegt — im Attribut steht JavaScript, Maskierung trägt dort ebenso wenig.

**Warum nicht gleich mitgemacht:** Gemessen **86** Einsetzungen in `on…` gegen 16 in `style`. Fast
alle sind numerische IDs oder kurze Schlüsselwörter (`'present'`, `'excused'`). Eine Regel dafür
braucht einen Begriff von „dieser Wert kann nur eine Zahl oder ein Schlüsselwort sein“, den es im
Wächter nicht gibt — ohne ihn wüchse die Ausnahmeliste auf Dutzende und der Wächter wäre nicht
mehr zu pflegen.

**Die eigentliche Abhilfe ist die Content-Security-Policy fürs Dashboard**
([OI-17](#oi-17--keine-content-security-policy), Etappe 2). Mit ihr sind Inline-Handler
grundsätzlich unwirksam, und die Frage stellt sich nicht mehr. `hsAttributeAt()` liefert den
Attributnamen bereits — eine künftige Regel wäre nur ein Zweig, falls die CSP länger auf sich
warten lässt.

**Nicht sicherheitsrelevant.**

---

### OI-113 · Der Senken-Wächter folgt `join()` nicht — fehlende Maskierung bleibt unbemerkt
**Priorität:** erledigt mit 1.23.0 (2026-10-08) · aufgenommen am 2026-09-28
(bei der Umsetzung von
[OI-96](#oi-96--kalendertage-mit-terminen-sind-per-tastatur-nicht-erreichbar))

**Umgesetzt:** `hsValueParts()` zerlegt einen Ausdruck in die Werte, aus denen er einen String
baut — Glieder einer `+`-Verkettung, Elemente eines Array-Literals vor `.join()` (auch hinter
`.filter()`/`.map()`; ein `.map()` durch `escapeHtml` gilt als maskiert). `hsRawFieldsReaching()`
behandelt diese Werte wie eine Einsetzung und folgt Bezeichnern darunter — damit auch einer
Variablen, die ohne `${…}` direkt in einer Senke steht (`el.innerHTML = html`). Werkzeugtest mit
beiden Formen, roh und maskiert. Der Fall aus OI-96 ist nachgestellt: `escapeHtml()` im
`aria-label` der Kalenderblöcke entfernt → Wächter rot (zwei Felder, zwei Senken).

**Die Zahl der bisher unsichtbaren Stellen:** eine Bauart an drei Stellen —
`import_export.js`, die Fehlermeldung eines gescheiterten Imports (`result?.message`) im
Import-Dialog, per `html +=` angehängt und per `innerHTML` gesetzt. Maskiert. Erreichbar nur im
Import-Dialog eines Admins. Keine Ausnahme nötig. Verbleibende Grenzen stehen im Kopf der Suite
(`push()`, Verkettung innerhalb eines Ternär-Zweigs).

`tests/suites/html_sinks_frontend.php` verfolgt eine Variable nur, wenn **ihre eigene Definition**
eine Template-Einsetzung `${…}` enthält. Entsteht ihr Wert anders, sieht der Wächter nichts:

```js
const name = [apt.type_name, zeit, apt.title].filter(Boolean).join(', ');
… aria-label="${name}"     // kein escapeHtml — Wächter bleibt grün
```

**Belegt, nicht vermutet:** Bei der Umsetzung von OI-96 wurde `escapeHtml()` an genau dieser Stelle
probeweise entfernt. Der Wächter meldete **nichts**, obwohl Terminart und Titel damit roh in einem
Attribut landen. Eine Diagnose gegen `hsSinks()`/`hsRawFieldsReaching()` zeigt: `${a},${b}` wird
gesehen, `[a, b].join(', ')` und `a + ', ' + b` nicht.

**Warum das zählt:** Das Dashboard trägt seit [OI-17](#oi-17--keine-content-security-policy)
Etappe 2 eine Content-Security-Policy, die eingeschleustes Skript blockiert. Eingeschleustes
Markup und Attributwerte (etwa `style`) fängt sie nicht; dagegen ist die Maskierung die
Schranke — und dieser Wächter ist das einzige, was sie ehrlich hält. Mit der Aktionstabelle
erlaubte eine fehlende Maskierung zudem, `data-action`-Attribute einzuschleusen, die eine
registrierte Aktion ohne Rückfrage auslösen (etwa `approve-work-session` oder `set-*-response`);
der Wächter schützt damit auch gegen Aktions-Injektion. Er ist im September 2026 aus
einem Sicherheitsvorgang entstanden, dessen Ursache genau war, dass niemand bemerkte, wo Maskierung
fehlt.

**Die `+`-Verkettung stand schon als bewusste Grenze im Kopf der Suite, `join()` nicht.** Der
Unterschied ist willkürlich: Beide bauen einen String aus Feldern zusammen. Die Grenze ist dort
inzwischen ergänzt — damit ist sie wenigstens benannt.

**Zu tun:** `hsRawFieldsReaching()` auch `join()` und `+`-Verkettung folgen lassen. Dabei prüfen,
wie viele bisher unsichtbare Stellen dadurch auftauchen — die Zahl ist der eigentliche Befund.

**Nicht sicherheitsrelevant** im Sinne von `SECURITY.md`: Die geprüften Stellen sind heute korrekt
maskiert (in OI-96 eigens gegengeprüft). Es geht um die Verlässlichkeit des Wächters, nicht um
eine offene Lücke.
