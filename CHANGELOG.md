# Changelog

Alle wesentlichen Änderungen an EhrenSache werden in dieser Datei dokumentiert.

Format basiert auf [Keep a Changelog](https://keepachangelog.com/de/1.0.0/).
Versionierung folgt [Semantic Versioning](https://semver.org/lang/de/).

---

## [Unreleased]

## [1.26.0] – 2026-12-04

### Neu

- **Teilen in Messenger (FI-28).** Admin und Manager teilen eine offene Abstimmung und den
  Rückmeldestand eines kommenden Termins als fertigen Text samt Link: im Dashboard über
  „Teilen …“ in der Auswertung der Abstimmung bzw. im Rückmeldedialog (Vorschau mit „Kopieren“
  und, wo das Gerät ein Teilen-Menü hat, „Teilen“; per Tastatur bedienbar), in der
  Check-in-App über „Teilen“ auf der Terminkarte (Teilen-Menü des Geräts; fehlt es oder scheitert
  es, landet der Text in der Zwischenablage). Der Termintext nennt Zusagen, Unsicher, Absagen und
  Offen sowie die Besetzung je Register, **nie Namen**; der Link führt in die Check-in-App bzw.
  zur Abstimmung. Eine Frist um 00:00 Uhr steht als „bis einschließlich“ Vortag im Text. Der
  Server verschickt nichts, angebunden ist kein Messenger. Das Linkfeld in der Auswertung der
  Abstimmung zeigt jetzt dieselbe Adresse wie der Teilen-Text, gebildet aus der eingestellten
  Basis-URL statt aus der Adresszeile des Browsers.
  **API:** neues Feld `share` (`text`, `url`) in `appointment_responses` (nur Admin/Manager, vor
  Beginn) und in der Detailantwort von `polls` (nur offene Abstimmung).

### Behoben

- **Abstimmung: Tastaturfokus bleibt beim Wechsel der Gliederung.** In der Auswertung sprang der
  Fokus beim Umschalten zwischen Alphabetisch, Gruppe und Register an den Seitenanfang; er bleibt
  jetzt auf dem gewählten Knopf.
- **Entwicklungswerkzeug: Klickdurchgang löst keine datenändernden Aktionen mehr aus.** Die
  Sperrliste in `tests/browser/click-through.mjs` erfasste Aktionen mit Bereichspräfix nicht
  (Abstimmungen, Kalender-Abo). `tests/suites/actions_frontend.php` meldet neue Lücken. Betrifft
  nicht das Installationspaket.

## [1.25.0] – 2026-12-03

### Neu

- **Terminabstimmung in der Check-in-App (FI-26).** Mitglieder mit Konto stimmen im Tab „Termine“
  der App ab, ohne Namenseingabe: Abschnitt „Offene Abstimmungen“ mit Zähler am Tab; ohne Netz
  steht der Abschnitt im „Letzten Stand“ nur zur Ansicht. Es entsteht dieselbe Stimme wie über den
  öffentlichen Link (die spätere ersetzt die frühere), die Sichtbarkeit der Summen gilt unverändert
  (aus oder nur Summen, nie Namen); keine neuen personenbezogenen Daten. In der Demo ist Ansehen
  erlaubt, Abstimmen gesperrt; der Schalter `polls_enabled` blendet alles aus. Im Dashboard zeigt
  „Mein Konto“ offene Abstimmungen mit dem Hinweis „In der Check-in-App abstimmen“.
  **API:** neue Ressource `my_polls` (GET offene Abstimmungen der eigenen Gruppen, POST Stimme);
  `my_open_items` kennt die neue Art `poll`.

### Geändert

- **Abstimmung: Übersicht der Zusagen auf einen Blick.** Die Auswertung zeigt zuerst eine Matrix
  Terminvorschlag × Spalte mit den Zusagen; der beste Wert je Spalte ist hervorgehoben, bei
  Gleichstand alle gleich guten (nie eine 0, für Screenreader zusätzlich als Text). Bei „Je
  Gruppe“ sind die Spalten die Gruppen bzw. Register. Bei „Gemeinsam“ steht vorn die Spalte
  „Gesamt“ (jedes Mitglied einmal), dahinter folgen die Abschnitte der gewählten Gliederung
  (Gruppe, Register); bei „Alphabetisch“ bleibt nur „Gesamt“. Die einzelnen Stimmen stehen
  darunter und sind je Abschnitt bzw. Gruppe zugeklappt, „Alle aufklappen“ öffnet sie. Nur
  Dashboard, keine Änderung an API und Datenbank. Vorlage war die Auswertung aus PR 13.

- **Terminabstimmung: Frist endet vor dem ersten Termin, nicht nach dem letzten (FI-26).**
  Bisher blieb eine Abstimmung bis Mitternacht nach dem letzten Vorschlagstag offen, man konnte also
  noch über Termine abstimmen, die längst vorbei waren. Jetzt endet sie standardmäßig zu Mitternacht
  vor dem ersten Vorschlagstag (Europe/Berlin); liegt der schon hinter uns, mit Beginn bzw. Ende des
  ersten Vorschlagstages. Beim Anlegen und Bearbeiten lässt sich eine eigene Frist wählen (Feld
  `deadline`, Zukunft, nicht nach dem ersten Vorschlag, leer = Standard). In der Auswertung ändert
  „Frist ändern …“ sie auch nach der ersten Stimme (`POST polls`, `action: "deadline"`, `409
  POLL_CLOSED` bei abgeschlossener Abstimmung); eine beendete Abstimmung wird damit wieder offen.
  Das Detail liefert zusätzlich `deadline` (Ortszeit) und `deadline_is_default`. Keine Schemaänderung,
  bestehende Abstimmungen behalten ihre Frist. Die Meldung beim Anlegen mit Vorschlägen in der
  Vergangenheit lautet jetzt „Der erste Terminvorschlag liegt schon in der Vergangenheit.“

- **Demo: Terminabstimmung vorzeigbar (FI-26).** Der Demo-Generator schaltet `polls_enabled` ein
  (legt die Zeile an, falls die Migration sie nicht angelegt hat) und schreibt drei Beispiele
  relativ zum Laufdatum: eine laufende gemeinsame Abstimmung mit Stimmenstand, eine laufende
  je Register und eine abgeschlossene, deren Gewinner als Auftritt samt Zusagen übernommen ist.
  Der Demo-Wächter lässt `poll_public` mit `action: read` durch, damit der Link die Abstimmung
  zeigt; Abstimmen (`vote`) und Anlegen bleiben gesperrt. Die öffentliche Seite zeigt dort einen
  Hinweis statt eines Fehlers; die Leseantwort trägt dafür das Feld `demo` (nur Demo `true`).
  Auf dem Demo-Server müssen `private/demo/plan.php` und `seed.php` von Hand ersetzt werden.

## [1.24.0] – 2026-12-02

### Neu

- **Terminabstimmung ohne Konto (FI-26).** Admin und Manager legen im Dashboard eine Abstimmung
  über mehrere Terminvorschläge an (je Gruppe oder gemeinsam für eine Terminart) und geben einen
  Link weiter (`…/abstimmung.html#<Token>`; das Token steht im Fragment und landet nicht in
  Protokollen oder Referrern). Mitglieder stimmen ohne Konto mit ihrem Namen ab. Beim Abschluss
  entstehen die Termine; die Stimmen werden nur als Zusagen übernommen, wenn die Verwaltung
  „Stimmen als Zusagen übernehmen“ ankreuzt (Standard: aus, sonst entstehen keine
  Rückmeldungen). Abschaltbar über
  `polls_enabled` (ab Werk aus, setzt Termine voraus), im Demo-Modus gesperrt. Neue Ressourcen
  `polls` (Verwaltung, Session und Bearer-Token) und `poll_public` (öffentlich) — siehe `API.md`.
  Eine neue Terminart beim Abschluss anzulegen bleibt Admins vorbehalten; Manager sehen einen
  Hinweis. Datenschutz: `DATENSCHUTZ.md` Abschnitt 13b (Restrisiko: der Link verrät, ob ein Name
  Mitglied ist; Stimmabgaben auf 30 je Minute und IP begrenzt). Idee und erste Umsetzung:
  Christian (chadam77), PR 13.
  Der Migrationsschritt legt die sechs Tabellen der Abstimmung an.

### Geändert

- **Intern: `POST appointments` nutzt `appointmentCreate()`** (`private/helpers/appointment_create.php`),
  damit die Terminabstimmung dieselbe Anlage verwendet. Verhalten unverändert.
- **Lizenz: nur noch AGPL-3.0.** Die kommerzielle Zweitlizenz entfällt, `COMMERCIAL-LICENSE.md`
  ist entfernt. EhrenSache darf für jeden Zweck genutzt werden, auch kommerziell; wer es
  verändert weitergibt oder über das Netz bereitstellt, legt den geänderten Quellcode unter der
  AGPL-3.0 offen. Die bisherige Formulierung „AGPL-3.0 für gemeinnützige Nutzung“ ist aus
  Dateiköpfen, README und API-Referenz gestrichen — die AGPL lässt keine solche Einschränkung
  zu. Beiträge werden unter der AGPL-3.0 aufgenommen, eine CLA ist nicht nötig.

### Behoben

- **Terminart mit unbekannter Gruppe: HTTP 200 mit PHP-Fehlertext und halb angelegte Terminart.**
  `POST` und `PUT` auf `appointment_types` mit einer nicht vorhandenen oder ungültigen Gruppen-ID in
  `group_ids` scheiterten am Fremdschlüssel als ungefangene Exception; die Terminart blieb ohne
  Zuordnung bestehen, bei `is_default` war der bisherige Standard schon abgewählt. Der Server prüft
  `group_ids` jetzt vorab und antwortet `400` mit JSON-Meldung; Terminart, Standardmarkierung und
  Gruppenzuordnung werden in einer Transaktion geschrieben.

- **Dashboard: Abmeldung wegen Inaktivität nach Export, Import oder Logo-Upload.** Diese
  Vorgänge laufen am gemeinsamen API-Aufruf vorbei und verlängerten nur die Sitzung auf dem
  Server, nicht den Countdown oben rechts. Nach einem langen Import konnte das Dashboard
  deshalb abmelden, obwohl die Sitzung noch lief. Sie setzen den Countdown jetzt ebenfalls
  zurück.
- **Datenbanken in Standardeinstellung (MySQL 8, MariaDB mit `STRICT_TRANS_TABLES`).**
  Terminarten und Gruppen ließen sich dort nicht anlegen bzw. speichern: Ein `false` aus
  dem Formular kam als leere Zeichenkette in einer Zahlenspalte an (Fehler 1366). Alle
  Verbindungen wandeln Wahrheitswerte jetzt an einer Stelle in 0 und 1
  (`private/helpers/database.php`).
- **Zeitzone der Datenbank.** Läuft der Datenbankserver in einer anderen Zeitzone als PHP
  (bei Hostern oft UTC), rechneten Terminbeginn, Check-in-Fenster, Rückmeldefristen und die
  Sperre der Station um Stunden versetzt. Jede Verbindung übernimmt jetzt die Zeitzone von
  PHP. Bestehende Zeitstempel, die der Server früher in seiner eigenen Zeitzone geschrieben
  hat, bleiben unverändert.
- **MySQL 8: Anwesenheitsliste je Mitglied blieb leer.** Der Spaltenname `groups` ist dort
  ein reserviertes Wort, die Abfrage brach ab. Die Suite `database_compat` wacht über
  reservierte Wörter, die Umwandlung der Wahrheitswerte und die Zeitzone.
- Die Neuinstallation unterstützt MySQL 8.4. Die erzeugte Spalte der
  Arbeitszeittabelle verwendet unter MySQL `VIRTUAL` und unter MariaDB `STORED`,
  damit der Fremdschlüssel mit `ON DELETE CASCADE` angelegt werden kann.
- **Update unter MySQL: Migration 1.3.1 beschädigte die Arbeitszeittabelle.** Sie löschte
  Unique-Index und Spalte `active_member` und scheiterte erst beim Neuanlegen als `STORED`
  (Fehler 1215). Zurück blieb eine Tabelle ohne Schutz gegen zwei gleichzeitig laufende
  Sitzungen eines Mitglieds. Unter MySQL lässt die Migration die Spalte jetzt `VIRTUAL`,
  unter MariaDB stellt sie weiter auf `STORED` um. Die Suite `migration_1_3_1_db` führt
  die Migration gegen die eingestellte Datenbank aus.

### Entfernt

- Toter Code rund um den Sitzungs-Timeout: der nie gelesene Wert `SESSION_TIMEOUT` (eine
  Stunde) samt Objekt `config` in `js/config.js` sowie das ungenutzte `checkAuth()` in
  `modules/auth.js`, das eine nicht vorhandene `api/auth.php` abfragte. Maßgeblich bleiben
  die 30 Minuten des Servers.

## [1.23.1] – 2026-10-09

### Behoben

- **Check-in-App: Admins und Manager sahen fremde Tätigkeitsarten.** Die Auswahl der
  Arbeitszeit bot ihnen alle Tätigkeitsarten an, auch solche außerhalb der eigenen Gruppen;
  deren Start lehnte der Server ab. Die App fragt jetzt nur die Arten des eigenen Mitglieds ab.
- **Check-in-App: Terminliste der Arbeitszeit ungefiltert nach Änderungen im Dashboard.** Die
  Tätigkeitsarten samt ihrer Terminart-Zuordnung kamen nur bei der Anmeldung; eine danach
  gesetzte Zuordnung wirkte erst nach einem Neustart der App. Die Ansicht lädt sie jetzt bei
  jedem Öffnen nach, die getroffene Auswahl bleibt stehen.
- **Zeiträume mit Status „Inaktiv“ wirkten wie aktive (OI-130).** Ein Mitglied, das z. B. ab dem
  1. des Monats auf „Inaktiv“ gesetzt wurde, blieb überall aktiv — in Statistik,
  Anwesenheitsliste, Station, Terminrückmeldungen und Kalender-Abo. Jetzt gilt: Ein inaktiver
  Zeitraum beendet oder unterbricht die Aktivität; gibt es aktive Zeiträume, muss der Tag in einem
  davon liegen. **Bestandsdaten prüfen:** Wer einen beendeten Zeitraum bisher als „Inaktiv“
  markiert hat, um das Ende der Mitgliedschaft anzuzeigen, stellt ihn auf „Aktiv“ um. Der
  Update-Assistent nennt die Mitglieder, bei denen das zutreffen kann (aktiv in den Stammdaten,
  beendeter Zeitraum „Inaktiv“, kein Zeitraum „Aktiv“), und ändert selbst nichts.
- **Mitgliederliste zeigt aktiv/inaktiv tagesgenau.** Bisher galt ein Mitglied als aktiv, wenn es
  irgendwann im gewählten Jahr aktiv war; ein im September beendeter Zeitraum stand bis
  Jahresende als „Aktiv“ da. Spalte, Hervorhebung und Filter „Aktiv/Inaktiv“ zeigen jetzt den
  Stand von heute. `GET members` liefert dafür `is_active_today` (API.md).

## [1.23.0] – 2026-10-08

### Neu

- **Offene Anträge in der Check-in-App (FI-24):** Verwalter schalten im Tab „Liste“ auf „Offene
  Anträge“ um und entscheiden Entschuldigungen und Zeitanträge zu allen Terminen, auch außerhalb
  des Check-in-Fensters — kommende Termine oben, vergangene darunter; Zeitanträge zeigen die
  erfasste Ankunft. Die Zahl steht am Umschalter. `GET exceptions` liefert Verwaltern dafür
  `self_decision_blocked`, `recorded_arrival_time` und `recorded_status` (API.md).
- **Kalender-Abo (FI-8):** Mitglieder erzeugen unter „Mein Profil“ einen persönlichen Link und
  abonnieren ihre Termine in Google Kalender, Apple Kalender oder Outlook — nur lesend, nur die
  Termine der eigenen Gruppen, die eigene Rückmeldung im Titel, abgesagte Termine auf Wunsch
  ausgeblendet. Termine ohne Ende erscheinen mit zwei Stunden Dauer. Kommende Termine mit
  Rückmeldung enthalten einen Link, der die Check-in-App direkt auf der Karte des Termins öffnet;
  wie die Terminliste der App lässt der Feed Termine in inaktiven Zeiträumen des Mitglieds weg und
  verlinkt nur Termine, die auch in dieser Liste stehen.
  Link jederzeit ersetzbar oder widerrufbar; gespeichert wird nur ein Hash.
  **Standardmäßig aus** (Systemeinstellungen → Termine & Anwesenheit). Neue Ressourcen
  `calendar_feed` und `calendar` (API.md). **Braucht die Tabelle `calendar_feeds`** — der
  Migrationsschritt legt sie an. In der öffentlichen Demo lassen sich keine Abo-Links
  erzeugen, der Feed antwortet dort immer mit 404.
- **Die Check-in-App öffnet auch ohne Verbindung.** Ihr Service Worker hält den App-Rahmen vor,
  statt jede Anfrage nur durchzureichen. Ohne Netz erscheint mit gespeicherter Anmeldung der
  Startbildschirm mit „Server nicht erreichbar.“ statt der Fehlerseite des Browsers (ohne
  gespeicherte Anmeldung das Anmeldeformular), bei schlechtem Netz lädt die Oberfläche sofort.
  Daten werden nicht zwischengespeichert, Check-ins ohne Netz gibt es weiterhin nicht. Eine neue
  Version kündigt eine Leiste „Neue Version verfügbar“ an; erst „Neu laden“ übernimmt sie (OI-43).
- **Letzter Stand ohne Verbindung in der Check-in-App.** Startet die App ohne Netz, bietet der
  Startbildschirm „Letzten Stand ansehen“ an: die kommenden Termine mit eigener Rückmeldung und
  der Verlauf, so wie sie zuletzt geladen wurden, klar als alter Stand gekennzeichnet und ohne
  Aktionen. Gespeichert wird nur bei „Angemeldet bleiben“ und gelöscht mit der Abmeldung (OI-43).

### Geändert

- **API ohne CORS-Header (OI-126):** `api.php` sendet keine `Access-Control-*`-Köpfe mehr. Bisher
  stand dort `Allow-Origin: *` zusammen mit `Allow-Credentials: true`, eine Kombination, die
  Browser verwerfen. Alle eigenen Oberflächen laufen auf demselben Ursprung wie die API;
  Browser-Anwendungen auf fremden Domains werden nicht unterstützt, Fremdsysteme rufen
  serverseitig mit Token ab. `OPTIONS` und andere unbekannte Methoden antworten jetzt mit `405`
  (bisher leeres `200`). Die auskommentierten CORS-Zeilen in `public/api/.htaccess` sind entfernt.
- **Leistung: Terminliste mit Anwesenheit für Mitglieder (OI-98):** Bei `include=attendance` rechnet
  der Server für Konten ohne Verwaltungsrechte nur noch das eigene Mitglied statt der Soll-Menge des
  ganzen Vereins; die Antwort bleibt gleich, ein Jahresabruf wird bei 500 Mitgliedern und 600
  Terminen im Jahr rund 300 ms schneller.

### Behoben

- **`activate_user` weist Geräte und aktive Konten ab (OI-127):** Die Freigabe einer
  Registrierung setzte auf einem Gerätekonto `account_status` und versuchte eine Mail an eine
  leere Adresse; auf einem bereits aktiven Konto verschickte sie die Aktivierungsmail erneut und
  überschrieb dabei die Mitgliedsverknüpfung. Jetzt antwortet sie mit `400` (Gerät) bzw. `409`
  (bereits aktiv, abgeschaltet oder gesperrt — gesperrte Konten gibt nur noch „Entsperren“ frei),
  bevor etwas geändert wird. Das Dashboard ruft den Endpunkt nur für offene
  Registrierungen auf und ist nicht betroffen. Die Abschnitte zu `activate_user` und
  `user_status` in `API.md` beschrieben andere Felder (`is_active`, `role`) und sind nach dem Code
  neu geschrieben.
- **Import-Dialog: Fehlermeldung als Text (OI-113):** Scheiterte ein CSV-Import (Mitglieder,
  Termine, Anwesenheiten), wurde die Meldung des Servers ungeprüft als HTML in das Ergebnis
  eingesetzt; sie wird jetzt maskiert. Gefunden vom Senken-Wächter
  (`tests/suites/html_sinks_frontend.php`), der jetzt auch Werten folgt, die per `join()` oder
  `+`-Verkettung zusammengesetzt werden.
- **Seitenleiste: Symbole auf älteren Systemen:** „Mein Profil“ trug den Ausweis 🪪 (Emoji 14.0),
  den Windows 10 nicht kennt — dort erschien ein leeres Kästchen. Profil und Mitglieder tragen
  jetzt ℹ️ und 👫 aus Emoji 1.0.

## [1.22.2] – 2026-10-08

### Sicherheit
- **Ein Mitglied kann sich nicht mehr rückwirkend als anwesend eintragen.** Der Check-in
  übernahm die Ankunftszeit, die der Aufrufer mitschickte, und prüfte Tag und Zeitfenster gegen
  genau diesen Wert. Ein angemeldetes Konto mit Rolle `user` konnte sich so für jeden
  vergangenen Termin seiner Gruppe als anwesend und pünktlich eintragen — über den TOTP-Weg
  sogar mit Ortsnachweis, sobald es einen gerade gültigen Code kannte. Mitglieder und jeder
  TOTP-Check-in stempeln jetzt mit der Uhr des Servers; `arrival_time` ist dort nicht mehr
  Pflicht und wirkt nicht. Geräte dürfen ihre Zeit weiter mitschicken (Offline-Warteschlange
  des Terminals), aber nur innerhalb des Toleranzfensters zurück und höchstens fünf Minuten
  voraus. Ebenso wirkt `tolerance_hours` aus dem Request nur noch für Geräte. Die Antwort
  enthält jetzt `arrival_time`. Betroffen waren alle bisherigen Versionen. Siehe Advisory
  GHSA-vmrc-3c9f-mfgv.

## [1.22.1] – 2026-10-06

### Geändert
- **CSS, JS und HTML kommen komprimiert an.** `public/.htaccess` schaltet gzip für statische
  Textdateien ein (`mod_deflate`, sofern der Hoster es lädt); das CSS-Bündel komprimiert sich
  selbst. Das Dashboard überträgt beim Erstbesuch rund 210 statt 870 KB, auch Check-in-App und
  Station werden kleiner. API-Antworten und von PHP erzeugte Seiten bleiben bewusst
  unkomprimiert (OI-120).

### Behoben
- **Demo-Bestand ohne Einträge aus der Zukunft.** Ein Termin am Abend bekam schon beim Lauf am
  Morgen Anwesenheiten mit Ankunft am Abend, und Genehmigungen von Anträgen und Arbeitszeiten zu
  kürzlich vergangenen Terminen trugen ein Datum einige Tage nach dem Lauf. Solche Anwesenheiten
  fehlen jetzt bis zum Terminbeginn, solche Entscheidungen bleiben offen. Betrifft nur den
  Demo-Generator (`private/demo/plan.php`).

## [1.22.0] – 2026-10-06

### Neu
- **Check-in-App: Termine anlegen im Tab „Termine“** (OI-123). Admin und Manager sehen neben
  „Kommende Termine“ einen Plus-Knopf, der den Termin-Dialog öffnet – auch wenn die
  Anwesenheitserfassung abgeschaltet ist. Bisher ging das nur über die Anwesenheitsliste. Datum und
  Uhrzeit sind hier nicht mit „jetzt“ vorbelegt. Erscheint der neue Termin nicht in der eigenen
  Liste (fremde Gruppe, vergangen, mehr als acht Wochen voraus), sagt die App das. Für Verwalter
  bleibt der Tab auch ohne kommende Termine sichtbar.
- **Check-in-App: kommende Termine bearbeiten und löschen** (OI-125). Admin und Manager finden in
  der aufgeklappten Karte im Tab „Termine“ „✎ Bearbeiten“, im Dialog „Termin löschen“ – beides nur
  bis Terminbeginn. Die Rückfrage nennt, wie viele Rückmeldungen und Anträge mit verloren gehen; gibt
  es schon Erfassungen, verweist die App aufs Dashboard. Bei Serienterminen löscht sie nur diesen
  einen Termin. Neu in der API: `GET appointments?id=X&dependents=1` (nur Verwalter).
- **Rückfrage beim Verlegen eines Termins mit Zusagen (OI-124).** Ändern sich Datum oder Beginn
  eines Termins, zu dem schon Zusagen oder „unsicher“ vorliegen, fragen Dashboard und Check-in-App,
  ob diese Rückmeldungen zurückgesetzt werden sollen. Absagen bleiben immer stehen. Gilt auch für
  „Dieser und alle folgenden“ bei Serien; zurückgesetzte Mitglieder sehen den Termin wieder unter
  „Offene Punkte“. Titel, Ort oder Ende zu ändern, löst keine Rückfrage aus.

### Geändert
- **Dashboard: Die Rückfrage beim Löschen eines Termins nennt, was mit verloren geht** (Folge aus
  OI-125), etwa „Dabei gehen 18 Erfassungen, 12 Rückmeldungen und 3 Anträge verloren.“ Bisher
  fragte das Dashboard nur „wirklich löschen?“ und nahm die Erfassungen ohne Hinweis mit. Bei
  Serienterminen steht der Satz in der Auswahl „Nur dieser / Dieser und alle folgenden“ und gilt
  für diesen einen Termin; die Folgen von „Dieser und alle folgenden“ zählt das Dashboard nicht.
- **API: `PUT appointments` und `PUT appointment_series` können mit `409 responses_affected`
  antworten** (OI-124). Das geschieht, wenn sich Datum oder Beginn ändern, Zusagen vorliegen und
  das neue Feld `reset_responses` fehlt — geschrieben wird dann nichts. Skripte, die Termine
  verlegen, schicken `reset_responses: true` oder `false` mit. Die Erfolgsantwort nennt
  `responses_reset`. Details in `API.md`.
- **Demo-Bestand: Der Manager hängt an einem Mitglied** (M013, Aktive und Vorstandschaft). Wer die
  Demo als `manager@` öffnet, sieht in der Check-in-App eigene Termine, offene Punkte und die
  Zeiterfassung. Anträge und Arbeitszeiten dieses Mitglieds entscheidet im Bestand der Admin,
  damit nichts als Selbstgenehmigung erscheint. Nebenbei laufen `self_approval_api` und
  `responses_staffing_api` nach einem Generatorlauf wieder durch; sie verlangten das Mitglied.
- **Check-in-App: Konten ohne verknüpftes Mitglied werden abgewiesen.** Bisher startete die App
  trotzdem, zeigte nur einen Hinweis, und die Tabs blieben leer oder liefen ins Leere. Jetzt
  erscheint nach der Anmeldung nur noch die Meldung, dass das Konto mit keinem Mitglied verknüpft
  ist, und der Knopf „Zurück zum Login“. Ein gespeicherter Zugang wird dabei verworfen. Das
  Dashboard ist nicht betroffen.
- **Dashboard und Anmeldeseite laden ihr CSS als eine Datei.** Statt 22 bzw. 3 einzelner
  Stylesheets liefert der Server ein Bündel aus, das die `@import`-Zeilen auflöst
  (`public/css/bundle.php`). Der Erstbesuch und der erste Aufruf nach einem Update brauchen
  dadurch 21 Anfragen weniger, und das Layout wartet nicht mehr auf eine zweite Stufe. Die
  Quelldateien bleiben einzeln, es gibt keinen Build-Schritt (OI-120).
- Der Updater schreibt `public/.htaccess` jetzt kurz vor den Einstiegsseiten.
- Fehlt `bundle.php` (z. B. mitten im Update), lädt die Seite die Einzeldateien.

### Behoben
- **Check-in-App: Dialoge rollen auf kurzen Displays.** Der Dialog „Termin anlegen“ ragte bei
  niedriger Bildschirmhöhe über den Rand, „Speichern“ war nicht erreichbar, und ein Wischen rollte
  stattdessen die ausgeblendete Seite dahinter. Alle Dialoge der App sind jetzt in der Höhe begrenzt
  und rollen selbst; die Seite dahinter steht still, solange ein Dialog offen ist.
- **Check-in-App: Doppeltipp auf „Speichern“ im Termin-Dialog.** Bei langsamem Netz gingen mehrere
  Anfragen hinaus; der Termin wurde angelegt, der Dialog blieb aber mit der Dublettenmeldung der
  zweiten Anfrage offen. Der Knopf ist jetzt gesperrt, bis die Antwort da ist.
- **Check-in-App: Fokus nach dem Termin-Dialog.** Nach Abbrechen, Klick daneben oder Speichern
  springt der Fokus zurück auf den Knopf, der den Dialog geöffnet hat, statt an den Seitenanfang –
  wichtig für Tastatur und Screenreader.

---

## [1.21.0] – 2026-10-05

### Neu
- **Gruppenwechsel mit Datum.** Im Mitgliederdialog erscheint beim Ändern der Gruppen „Änderung
  gilt ab“ (Vorgabe heute, auch rückwirkend); darunter steht, was geschieht („Jugend endet am
  31.05.2026 · Aktive ab 01.06.2026“). Der Dialog zeigt, seit wann eine Gruppe gilt und welche
  früher galten („Bisher: Jugend bis 31.05.2026“). Statistik, Druckbericht, Kalender, Rückmeldung
  und Anwesenheitsliste vergangener Termine rechnen mit der Gruppe am Termindatum: Wer im Juni von
  „Jugend“ zu „Aktive“ wechselt, zählt bis Mai bei der Jugend und hat keine unentschuldigten
  Aktive-Proben vor dem Wechsel; in der Statistik steht er in beiden Gruppentabellen, jeweils mit
  den Terminen seines Zeitraums. Ein Datum in der Zukunft ist nicht möglich. Häkchen weg und am
  selben Tag wieder dran ergibt den Ausgangszustand, ein Verlauf, der lückenlos davor endet, wird
  mit der neuen Zuordnung zusammengeführt; wer ein Häkchen mit zu frühem Datum setzt, kann es mit
  einem früheren Datum berichtigen, ohne dass ein falscher Verlauf zurückbleibt (OI-115).
- **Anwesenheit „nach Mitglied“ zeigt auch Termine ehemaliger Gruppen**, selbst wenn das Mitglied
  heute in keiner Gruppe mehr steht. Die Abschnitte (Gruppe, Register) im Rückmeldedialog und in
  der Anwesenheitsliste eines Termins richten sich nach dem Termindatum.
- **Selbstauskunft:** `my_data` (JSON und CSV) führt beendete Gruppenzugehörigkeiten (Gruppe, von,
  bis); die Verhaltenskennzahlen berücksichtigen ehemalige Gruppen.

### Geändert
- **Wer ein bestehendes Mitglied nachträglich einer Gruppe zuordnet, muss für vergangene Termine
  ein früheres „Änderung gilt ab“ wählen.** Ohne diese Angabe gilt die neue Gruppe ab heute —
  bisher galt sie rückwirkend für alle Termine. Neu angelegte Mitglieder und Gruppen aus dem
  Import neuer Mitglieder gelten weiterhin von Anfang an. Vorhandene Anwesenheiten vor dem gewählten
  Datum erscheinen dann nicht in Anwesenheitsliste und Statistik der neuen Gruppe.
- **CSV-Import vergleicht die Gruppen bestehender Mitglieder, statt sie neu anzulegen.**
  Änderungen gelten ab dem Importtag, entfernte Gruppen wandern in den Verlauf; die Antwort nennt
  `group_changes`, die Ergebnisanzeige „Gruppenänderungen gelten ab heute“. Eine Zeile, in der
  keine einzige Gruppe aufgelöst werden kann, lässt die Gruppen des Mitglieds unverändert.
- **Mitglieder (Rolle `user`) sehen in der Statistik auch ehemalige Gruppen** (nur die eigene
  Zeile). `summary.total_members` zählt je Gruppe, wessen Gruppenzeitraum das Jahr überschneidet
  und wer im Jahr aktiv war.
- API `members`: `groups[].valid_from`, `group_history` (nur im Einzelabruf) und `groups_valid_from`
  bei `PUT`. Eine unbekannte Gruppe in `group_ids` ergibt bei `POST` und `PUT` `400`
  (`field: group_ids`), ein unbekanntes Mitglied bei `PUT` `404` — beides vor jeder Änderung. Name
  und Gruppen eines Mitglieds werden bei `POST` und `PUT` in einer Transaktion gespeichert.
- **Abgeschaltete Funktionen antworten einheitlich mit 403.** Ist die Zeiterfassung aus,
  antworten `activity_types`, `work_sessions`, die drei Arbeitszeit-Exporte und die
  Arbeitszeit-Aktionen der Station mit `403` und `"code": "FEATURE_DISABLED"` statt `404`. Ist
  die Stations-PIN aus, antworten `change_pin` (bisher `404`), das Feld `pin` bei `members` PUT
  und die PIN-Aktionen der Station (bisher `409`) ebenso. Welche Funktionen an sind, steht
  jetzt in der Antwort von `me` im Feld `features`; `settings&scope=client` führt
  `station_pin_enabled` nicht mehr. Dashboard und Check-in-App erkennen die Zeiterfassung
  darüber statt an einem `404` (OI-62).
- **Terminplanung und Anwesenheitserfassung lassen sich abschalten.** Zwei neue Schalter in
  den Einstellungen (Tab „Termine & Anwesenheit“), `appointments_enabled` und
  `attendance_enabled`, ab Werk an; Anwesenheit setzt die Terminplanung voraus. Ist die
  Terminplanung aus, antworten `appointments`, `appointment_series`, `appointment_types`,
  `appointment_responses` und `holidays` mit `403` und `"code": "FEATURE_DISABLED"`; ist die
  Anwesenheit aus (oder die Terminplanung), ebenso `records`, `exceptions`, `attendance_list`,
  `auto_checkin`, `totp_checkin`, `statistics_report`, `statistics` ohne `include=worktime`,
  die Exporte und Importe der betroffenen Typen und `station` `checkin`. `statistics` mit
  `include=worktime` liefert dann nur den Arbeitszeitblock, `station` `status` meldet
  `attendance_enabled`, `me` meldet `features.appointments` und `features.attendance`;
  Pünktlichkeit und Zuverlässigkeit gelten ohne Anwesenheit als aus. `available_years` nennt
  zusätzlich die Jahre mit Arbeitszeit, solange die Zeiterfassung an ist. Dashboard,
  Check-in-App und Station blenden aus, was abgeschaltet ist; `my_data` bleibt erreichbar.
  Solange beide Schalter an sind, ändert sich für bestehende Clients nichts (OI-62).

### Behoben
- **Check-in-App und Dashboard starten deutlich schneller, vor allem im Mobilfunk.** Beide
  warteten beim Start jeden Abruf einzeln ab — die Check-in-App zehnmal hintereinander, das
  Dashboard fünfmal. Jede Wartezeit im Mobilfunk und jeder kurze Hänger beim Hoster addierte
  sich; auf der Demo stand die Check-in-App erst nach 1,7 bis 3,1 Sekunden. Jetzt laden beide
  nach der Anmeldeprüfung alles für die erste Ansicht gleichzeitig.
- **Die Check-in-App zeigt beim Start eine Ladeanzeige statt der Anmeldemaske.** Angemeldete
  Mitglieder sahen bisher bis zum Ende des Starts das Anmeldeformular.
- **Ein überlasteter Server meldet in der Check-in-App niemanden mehr ab.** Bisher löschte jeder
  Fehlschlag der Anmeldeprüfung beim Start den gespeicherten Zugang, auch ein kurzer 503 des
  Hosters. Jetzt nur noch eine echte Ablehnung (401/403); sonst bietet die Ladeanzeige
  „Erneut versuchen“ und „Mit anderem Konto anmelden“.
- **Lesende Abrufe überstehen eine kurze Überlastung.** Antwortet der Server mit 502, 503, 504
  oder einem Cloudflare-Fehler 520–524, fragen Dashboard und Check-in-App nach einer kurzen Pause
  einmal nach. Speichernde Abrufe werden nie wiederholt.
- **Dashboard und Anmeldeseite laden beim wiederholten Aufruf keine CSS- und JS-Datei mehr
  nach.** Bisher fragte der Browser bei jedem Aufruf rund 45 Dateien beim Server nach; auf Shared
  Hosting mit knapper Grenze gleichzeitiger Prozesse führte diese Welle zu Fehlern (503). Die
  Dateien tragen die Version jetzt im Pfad und dürfen im Browser liegen; nach einem Update kommen
  sie über die neue Adresse frisch an. Damit erreicht der Versionssprung auch alle Dateien, die
  bisher ohne Versionsangabe nachgeladen wurden (OI-74). Der Update-Assistent schreibt
  `index.html` und `login.html` deshalb als letzte Dateien; wer von Hand hochlädt, lädt diese
  beiden ebenfalls zuletzt hoch (README).

### Intern
- **Neue Suite `js_syntax`:** Jede ausgelieferte JavaScript-Datei (Dashboard, Check-in-App,
  Station, Service Worker, vendor) wird von Node geparst. Anlass war eine doppelte
  `const`-Deklaration in `ui.js`, die das Dashboard leer ließ, während alle PHP-Suiten grün
  waren. Die Suite braucht Node.js im PATH und schlägt ohne Node fehl, statt zu überspringen.

---

## [1.20.2] – 2026-10-05

### Sicherheit
- **Die Statistik zeigt die Arbeitszeiten nur noch für das eigene Mitglied.** Ein angemeldetes
  Konto mit Rolle `user`, das mit keinem Mitglied verknüpft ist — so entsteht etwa jedes
  selbst registrierte Konto —, bekam bei eingeschalteter Zeiterfassung über die Statistik die
  Arbeitsstunden aller Mitglieder mit Name, Mitgliedsnummer und Tätigkeit zu sehen. Betroffen
  waren alle Versionen seit 1.2.0. Siehe Advisory GHSA-48rv-x952-g7xm.

---

## [1.20.1] – 2026-10-05

### Sicherheit
- **Der Rate Limiter erkennt die Besucheradresse auch hinter einem Reverse-Proxy oder CDN.**
  Neuer Schlüssel `trusted_proxies` in `config.php`: Kommt eine Anfrage von einer dort
  eingetragenen Adresse, gilt die weitergereichte Besucheradresse (`CF-Connecting-IP` bzw.
  `X-Forwarded-For`); Header von anderen Adressen werden ignoriert. Bisher zählte der Rate
  Limiter hinter Cloudflare alle Besucher unter der Adresse des Proxys. Ohne Eintrag bleibt
  alles wie bisher. Für Installationen hinter Cloudflare siehe README, Abschnitt Update.

### Behoben
- **Das Dashboard lud langsam, weil parallele Abrufe nacheinander liefen.** Die API hielt die
  Sitzung jedes Abrufs bis zu dessen Ende gesperrt. Startete das Dashboard mehrere Abrufe
  gleichzeitig, bediente der Server sie deshalb der Reihe nach, und jeder wartende Abruf
  belegte einen PHP-Prozess (auf der Demo wartete ein schneller Abruf 1,2 s hinter einem
  langsamen). Die Sitzung wird jetzt freigegeben, sobald die Anmeldung geprüft ist. Spürbar
  vor allem bei mobiler Verbindung und auf Hostern, die gleichzeitige PHP-Prozesse knapp
  begrenzen.

---

## [1.20.0] – 2026-10-02

### Neu
- **Register gehören zu Gruppen.** Im Gruppendialog erscheint bei einer Untergruppe die Auswahl
  „gehört zu“ mit allen gewöhnlichen Gruppen, mehrere sind möglich — etwa Klarinetten zu
  „Aktive“ und „Jugend“, weil Jungmusiker im Register mitspielen. Es gibt keine Vererbung:
  Erwartet wird weiterhin nur über die Gruppen der Terminart. Die Gruppenverwaltung zeigt Register
  eingerückt unter jeder ihrer Gruppen, Register ohne Gruppe am Ende mit dem Hinweis „ohne Gruppe
  — bitte zuordnen; bis dahin keine Registerstatistik“. Die API liest und schreibt dazu
  `parent_group_ids` an `member_groups`.
- **Wer in einem Register steht, steht auch in einer seiner Gruppen.** Hat das Register genau
  eine Gruppe, ergänzt der Server sie beim Speichern eines Mitglieds, beim CSV-Import und beim
  Zuordnen der Gruppen eines Registers; hat es mehrere und das Mitglied steht in keiner, speichert
  er und meldet es. Entfernt wird nie jemand. Der Mitgliederdialog hakt die Gruppe gleich mit an
  und zeigt bei mehreren Gruppen einen Hinweis; die Antworten tragen `added_groups` und
  `group_warnings`. Auch das Ergebnis des Mitgliederimports nennt Zuordnungen und Register ohne
  Gruppe, mit Namen (`member_name` in der Antwort).
- **Statistik nach Register:** Ein Register rechnet über seine Mitglieder; gezählt werden die
  Termine seiner Gruppen und seine eigenen (Registerprobe). Eine Vorstandssitzung zählt nicht in
  die Registerquote, nur weil Vorstandsmitglieder auch im Register spielen. Bisher blieb eine
  Untergruppe leer oder zeigte nur ihre eigene Terminart. Die Tabellen der Register stehen nach
  den gewöhnlichen Gruppen und tragen die Unterzeile „Register von Aktive, Jugend: Termine von
  Aktive, Jugend und eigene Termine“, im Anwesenheitsbericht als Zusatz in der Überschrift.
  Kopfzahlen, Pünktlichkeit und Zuverlässigkeit rechnen mit Filter auf ein Register über
  denselben Bereich. Ein Register ohne Gruppe bekommt keine Tabelle. Der Hinweis „Untergruppe ohne
  Terminarten“ aus 1.8.0 entfällt. Die API liefert dazu `is_subgroup` und `parent_group_names` je
  Tabelle (OI-70).
- **Filter-Chips im Rückmeldungsdialog:** Für Verwalter sind die Chips oben im Dialog (Alle,
  Zusage, Unsicher, Absage, Ohne Antwort) zugleich der Filter der Tabelle, wie die Status-Chips im
  Dashboard; ein zweiter Klick hebt ihn auf. Die eigene Filterleiste entfällt, „davon n ohne Zugang“
  steht im Chip „Ohne Antwort“. Gliederung und „Alle aufklappen“ teilen sich eine Zeile.
- **Besetzung je Register in der Rückmeldung:** Rückmeldungsdialog und Check-in-App gliedern die
  Liste in zugeklappte Abschnitte; jede Kopfzeile zeigt einen Balken in den Farben des
  Ampelbalkens und dahinter vier Chips (✓ 2 · ? 1 · ✗ 1 · — 1) mit „von 5“ am Ende. Die 5 ist die
  Zahl der zu diesem Termin erwarteten Registermitglieder, keine gepflegte Mindestbesetzung. Im
  Dashboard öffnet „Alle aufklappen“ alle Abschnitte, ein aktiver Filter ebenso; in der App genügt
  der Tipp auf die Zeile. Wer in mehreren Registern steht, zählt in jedem voll.
  Als Abschnitte erscheinen nur Register, die zum Termin passen: Eine Vorstandssitzung bietet
  die Gliederung nach Register nicht mehr an. Verwalter sehen in der App jetzt dieselbe
  gegliederte Namensliste wie im Dashboard; Mitglieder mit „Namen sichtbar“ die Liste mit
  Status, ohne „Namen sichtbar“ nur den Gesamtbalken. Der Druck der Rückmeldungen beginnt mit
  einer Tabelle „Besetzung“ (Zusagen, Unsicher, Absagen, Offen, Mehrfach eingeteilt) (FI-14).
- **Nach dem Update: Register einmal ihren Gruppen zuordnen.** Das Update leitet keine
  Zuordnung ab — jedes bestehende Register steht danach ohne Gruppe, und bis zur Zuordnung in
  der Gruppenverwaltung gibt es keine Registerstatistik. Der Update-Assistent nennt die
  betroffenen Register.

### Geändert
- **API `member_groups`:** `POST` liefert `id` als Zahl (bisher als String). `PUT` auf eine
  unbekannte ID antwortet mit 404 (bisher 200, ohne dass etwas geändert wurde).
- **API `members`:** `group_ids` muss eine Liste ganzer Zahlen sein (auch als Ziffern-String);
  `POST` und `PUT` antworten sonst mit 400 statt die Werte still umzuwandeln. Ein `PUT` mit
  falschem Typ löschte bisher die bestehende Gruppenzuordnung.

### Behoben
- **Die Statistik zählte Termine vor dem Eintritt und nach dem Austritt mit.** Wer im Laufe
  eines Jahres ein- oder austrat, bekam alle Termine außerhalb seines Mitgliedschaftszeitraums
  als unentschuldigt angerechnet — die Quoten dieser Mitglieder waren zu niedrig (im Testbestand
  5 % statt 20 %). Sie steigen jetzt auf ihren richtigen Wert, ebenso die Gruppen- und
  Gesamtquoten, in denen sie stecken; Pünktlichkeit, Zuverlässigkeit und Anwesenheitsbericht
  folgen. Die Statistik prüft die Aktivität jetzt am Termindatum, wie Anwesenheitsliste,
  Kalender und Rückmeldung schon bisher. Die Zahl der Termine in den Kopfzahlen zählt nur noch
  Termine, zu denen jemand erwartet wurde (OI-114).
- **Kopfzahl „Termine“ mit Mitgliedsfilter:** Sie zählt nur noch die Termine, zu denen das
  gewählte Mitglied erwartet war. Bisher stand dort die Zahl aller Termine des Bereichs — bei
  einem Admin ohne Gruppenfilter die aller Termine des Vereins. Betrifft auch die Rolle `user`,
  deren Statistik immer auf das eigene Mitglied gefiltert ist.
- **Anwesenheitsbericht:** Die Einzeltermine eines Mitglieds enthalten nur noch Termine, zu
  denen es erwartet war, also keine vor seinem Eintritt oder nach seinem Austritt.

## [1.19.0] – 2026-10-01

### Geändert
- **Die Spalte „Aktionen“ bleibt in allen Tabellen am rechten Rand stehen.** Bisher tat sie das
  nur in der Zeiterfassung; auf Tablet und Handy lagen Bearbeiten und Löschen in Mitgliedern,
  Terminen, Anwesenheit, Anträgen, Benutzern, Geräten, der Verwaltung und den Import-Logs am
  Ende des waagerechten Rollwegs. Ohne Aktionsspalte, etwa in der Ansicht der Rolle `user`, klebt
  auch keine andere Spalte. In inaktiven Mitgliederzeilen scheint die festgehaltene Spalte nicht
  durch (OI-92).
- **Die Zeiterfassung zeigt, wie ein Eintrag entstanden ist:** Timer, nachgetragen, Admin,
  Import oder Station (PIN), mit denselben Zeichen wie die Quellen der Anwesenheit. Der
  Stundennachweis führt die Quelle als Spalte `source` im CSV und als „Quelle“ in der
  Druckansicht (OI-33).
- **Die Zeiterfassung wird paginiert wie alle anderen Listen.** Bisher zeigte sie alle Einträge
  des Jahres auf einer Seite; jetzt gilt die Einstellung „Datenreihen pro Seite“ (OI-92).
- **Leere Listen melden einheitlich „Keine … für diese Auswahl“.** Bisher stand dort je nach
  Liste „Keine Einträge gefunden“, „Keine Einträge“ oder derselbe Text mit Punkt (OI-90).
- **Die Ankunftsspalte der Anwesenheit heißt durchgehend „Ankunftszeit“.** Beim ersten
  Moduswechsel wechselte die Überschrift bisher auf „Ankunft“ (OI-105).
- **Das Dashboard lädt beim Wechsel zwischen den Bereichen nicht mehr jedes Mal neu.** Bisher
  holten Mitglieder, Termine, Anträge, Benutzer, Geräte und Verwaltung ihre Daten bei jedem Klick
  von vorn, der Zwischenspeicher wirkte dort nie. Jetzt bleibt er zwei Minuten gültig statt zehn,
  damit Änderungen anderer Benutzer ohne Neuladen der Seite ankommen (OI-67). Beim Jahreswechsel
  werden Mitglieder, Termine und Anwesenheiten nur noch einmal statt doppelt abgerufen, beim
  Seitenstart ebenso die Anmeldedaten, die Tätigkeitsarten und die Einstellungen für Check-in und
  Stations-PIN.

### Behoben
- **Nach Genehmigen oder Löschen des letzten Eintrags einer Seite erscheint die letzte
  vorhandene Seite** statt einer leeren Tabelle ohne Hinweis. Betraf Termine, Anwesenheit,
  Anträge, Mitglieder, Benutzer und Geräte (OI-88).
- **Die Mitgliedsauswahl der Anwesenheit ist für einfache Nutzer nicht mehr leer.** Der Abruf
  des eigenen Mitglieds lieferte weder dessen ID noch den Aktivstatus im gewählten Jahr; beides
  ist jetzt dabei (`GET members&id` für die Rolle `user`, siehe API.md) (OI-91).
- **Eine geänderte Bezeichnung für Untergruppen wirkt sofort,** nicht erst nach dem Neuladen der
  Seite (OI-93).
- **Ein neues Terminjahr erscheint sofort im Jahresfilter,** wenn eine Serie oder ein einzelner
  Termin erstmals in dieses Jahr reicht (OI-79).
- **Nach dem Aufräumen der Altdaten zeigt die Oberfläche keine gelöschten Daten mehr** aus dem
  Zwischenspeicher (OI-99).
- **Das Dashboard leert Gruppen, Terminarten und Profildaten im Zwischenspeicher sauber.**
  `invalidateCache()` hielt diese Einträge für jahresabhängig und schrieb in `data` und
  `timestamp` je ein Objekt statt einer leeren Liste. Neu geladen wurde trotzdem, aber nur, weil
  die Gültigkeitsprüfung daraus zufällig „ungültig“ errechnete. Jahresabhängige Daten sind nicht
  betroffen.
- **Eigene Änderungen erscheinen sofort auch in den anderen Bereichen.** Wer eine Gruppe
  umbenennt, ein Mitglied oder einen Termin löscht, eine Anwesenheit erfasst, einen Termin absagt
  oder Daten importiert, sah in Mitgliederliste, Anwesenheit, Anträgen oder Benutzern teils bis zu
  zehn Minuten den alten Stand. Bei Mitgliedern, Terminen und Anträgen verdeckte das bisher das
  Neuladen beim Bereichswechsel; die Anwesenheitsliste war schon immer betroffen.
- **Gleichzeitig gelöschte Termine einer Serie verlieren keinen Ausfall mehr.** Löschten zwei
  Anfragen fast zeitgleich Termine derselben Serie, ging ein Teil der Ausfalldaten verloren, und
  „Serie fortsetzen“ hätte die gelöschten Tage wieder angelegt. Im Test gingen bei vier
  gleichzeitigen Löschungen regelmäßig Daten verloren (OI-76).
- **Die Geräteliste zeigt eine TOTP-Station ohne Secret an.** Ein solches Gerät (Rest aus der
  Zeit vor 1.3.0) nimmt keine Codes an; bisher war das nirgends zu sehen (OI-30).
- **Check-in-App: Terminfarben werden wie im Dashboard geprüft,** mit derselben grauen
  Ersatzfarbe. Eine Farbe mit 5 oder 7 Hexstellen ließ den Farbstreifen im Verlauf bisher ganz
  verschwinden; Rückmeldekarten ohne gültige Farbe erschienen blau statt grau (OI-108).
- **Check-in-App: Die Knöpfe im Dialog „Nachträglicher Antrag“ bleiben bei 320 px Breite
  einzeilig** (OI-72).

### Intern
- Hinweismeldungen (`showToast()`) setzen ihren Text als Text, nicht als HTML; die aufrufenden
  Stellen maskieren nicht mehr einzeln. Bauart-Härtung, kein bekannter Angriffsweg (OI-111).
- Die Reiter „Verwaltung“ und „System“ registrierten ihre Klick-Handler für Admins doppelt
  (OI-90).
- Toter Code aus Geräteverwaltung, Anträgen und Stylesheets entfernt (OI-90).
- Der Abgleich von API.md gegen die echten Antworten prüft fünf weitere Lesepfade und neu
  25 Schreib- und Check-in-Pfade in einer eigenen Testwelt (OI-100). Dabei fielen drei falsch
  dokumentierte Antworten auf: Login (Web), Login (Token) und „API-Token neu generieren“ —
  API.md ist korrigiert.
- Das seit Dezember 2025 stillgelegte, nie sichtbare Terminart-Feld im Dialog „Anwesenheit
  erfassen“ ist entfernt; die Terminart steht weiter im Optionstext der Terminauswahl (OI-106).

## [1.18.0] – 2026-09-30

### Sicherheit
- **Das Dashboard trägt jetzt eine Content-Security-Policy.** Der Browser führt dort nur noch
  Skripte aus, die aus der Installation selbst kommen; eingeschleuster Code in Knöpfen, Links
  oder Skript-Blöcken läuft nicht mehr, selbst wenn er es an der Maskierung vorbei ins Markup
  schafft. Dafür bedient sich das Dashboard nicht mehr über Inline-Handler, sondern über eine
  zentrale Aktionstabelle. Die öffentlichen Seiten „Passwort zurücksetzen“ und „E-Mail
  bestätigen“ dürfen gar kein Skript ausführen. Damit gilt die CSP für alle Oberflächen außer
  den Assistenten für Installation und Update (OI-17).

### Behoben
- **`POST appointments` prüft Titel, Datum, Beginn, Beschreibung und Terminart.** Ein Datum
  wie `"kaputt"` oder `2026-02-30` wurde mit `201` angelegt; eine nicht vorhandene `type_id`
  endete in HTTP `200` mit einer PHP-Fehlerseite statt einer JSON-Antwort; eine Liste als
  `description` wurde als Text „Array“ gespeichert, samt PHP-Warnung mit Serverpfad in der
  Antwort; fehlten `title`, `date` oder `start_time`, gab es PHP-Warnungen. Jetzt antwortet der
  Endpunkt mit `400` und einer Meldung, bevor etwas geschrieben wird. `PUT appointments` prüft
  dieselben Felder, sofern sie mitgeschickt werden; ein leerer Titel oder `"date": null` wird
  dort nicht mehr gespeichert. Titel und Beschreibung werden getrimmt, eine leere Beschreibung
  wird zu `null`, der Beginn wird als `HH:MM:SS` gespeichert. Die Oberfläche und die
  Check-in-App schicken nur gültige Werte und waren nicht betroffen.

## [1.17.1] – 2026-09-28

### Behoben
- **Ein Teil-Update eines Benutzers trennt ihn nicht mehr von seinem Mitglied.** `PUT users`
  setzte bei Admins `member_id` auf leer, sobald der Schlüssel im Request fehlte — wer per API
  nur `account_status`, `is_active` oder den Namen änderte, nahm dem Konto still Check-in,
  eigene Statistik und Rückmeldungen. Die Verknüpfung ändert sich jetzt nur, wenn `member_id`
  mitkommt; `"member_id": null` trennt sie weiterhin. Die Oberfläche schickt das Feld immer mit
  und war nicht betroffen. Ein `PUT` ohne verwertbares Feld antwortet jetzt auch bei Admins mit
  `400` statt `200`.
- **Anwesenheitsliste: Termine am selben Tag laufen nicht mehr ineinander.** Die Liste
  sortierte nur nach Datum und Ankunftszeit; bei zwei Terminen an einem Tag mischten sich deren
  Einträge, und alle ohne Ankunftszeit standen gesammelt alphabetisch am Tagesende. Jetzt gilt:
  Termin (neuester zuerst), darin Ankunft (neueste zuerst, fehlende zuletzt), erst bei gleicher
  Zeit alphabetisch. Die eigenen Anwesenheiten im Datenexport (`my_data`) folgen derselben
  Terminreihenfolge.
- **Der Kalender lässt sich ohne Maus bedienen.** Ein Tag mit Terminen ist jetzt mit Tab
  anzufahren und öffnet sich mit Enter oder der Leertaste. Im Popup führt Tab durch alle
  Schaltflächen und hinter der letzten wieder zur ersten, Shift+Tab rückwärts; Escape schließt es
  und setzt den Fokus zurück auf den Tag. Bisher waren „Bearbeiten“, „Anwesenheit“, die
  Rückmeldezeile und die Anwesenheitszahlen **nur mit der Maus** erreichbar — leere Tage ließen
  sich schon vorher per Tastatur öffnen. Ein Klick auf freie Fläche **im** Popup schließt es nicht
  mehr; ein Klick daneben weiterhin.
- **Die Vorlesehilfe nennt jetzt den Feiertag, den sehende Nutzer im Tagesfeld lesen.** Bisher
  hörte man nur die Termine des Tages — ein Feiertag ohne Termine war überhaupt nur als Zahl
  hörbar. Bei mehreren Terminen an einem Tag sagt sie beim Durchgehen des Popups außerdem, zu
  welchem Termin die Schaltflächen gehören.

---

## [1.17.0] – 2026-09-28

### Sicherheit
- **Eingaben aus der Datenbank werden jetzt auch in HTML-Attributen vollständig maskiert.** Die
  Maskierung der Oberfläche ließ Anführungszeichen stehen, ein gespeicherter Wert konnte dadurch
  aus einem Attribut ausbrechen; einige Stellen waren gar nicht maskiert. Betroffen waren unter
  anderem die Begründung von Anträgen, der Ort von Terminen, Mitgliedsnamen und die
  Mitgliedsnummer in der Benutzerverwaltung. Über diese Felder konnte ein angemeldetes Konto —
  bis hinunter zum einfachen Mitglied — Code in der Sitzung von Verwaltern oder Administratoren
  ausführen. Betroffen waren alle Versionen seit 1.0.0. Siehe Advisory GHSA-fj3f-3q3v-w274.
- **Die Seite „Passwort zurücksetzen“ maskiert unabhängig von der PHP-Version** und prüft den
  Token vor jeder Verarbeitung. Unter PHP 8.0 war dort eine Einschleusung ohne Anmeldung möglich;
  ab PHP 8.1 nicht.
- **Farben des Erscheinungsbilds werden auf ihr Format geprüft**, bevor sie in öffentliche Seiten
  und E-Mails gelangen.
- **Meldungen aus Serverantworten gelangen maskiert in die Seite.**
- **Anmeldeseite, Check-in-App und virtuelle Station tragen eine Content-Security-Policy.** Der
  Browser führt dort nur noch Skripte aus, die aus der Installation selbst kommen. Eingeschleuster
  Code in Knöpfen, Links oder Skript-Blöcken läuft nicht mehr, selbst wenn er es an der
  Maskierung vorbei ins Markup schaffen sollte. Das Dashboard folgt in einem eigenen Schritt;
  es arbeitet noch mit Inline-Handlern (OI-17).

### Neu
- **Das Hardware-Terminal kann Mitglieder per Mitgliedsnummer und PIN stempeln lassen.** Die
  Ressource `station` nimmt neben dem Kiosk jetzt auch Geräte vom Typ `auth_device` an, damit
  Mitglieder ohne Fingerabdruck oder Karte am Keypad des Terminals einchecken können. Der Server
  prüft die PIN wie am Kiosk; der Eintrag trägt die Quelle „Stations-PIN“ und den Gerätenamen.
  Erlaubt sind dort nur Status, Anmeldung und Check-in — Stations-Code und Arbeitszeit bleiben
  dem Kiosk vorbehalten und werden abgewiesen, ohne einen PIN-Versuch zu verbrauchen. Finger und
  Karte laufen unverändert über `auto_checkin` (OI-101).

### Geändert
- **Der Rückmeldungs-Dialog zeigt, wer gar nicht selbst antworten kann.** Offene Rückmeldungen von
  Mitgliedern ohne aktives Benutzerkonto tragen in der Verwaltungstabelle den Hinweis „kein
  Zugang“, der Filterknopf nennt ihre Zahl („Keine Antwort (12, davon 8 ohne Zugang)“), der
  Druckbericht ebenso. Nachhaken hilft bei ihnen nicht, eintragen muss die Verwaltung. Mitglieder
  sehen davon nichts (OI-109).
- **Die Check-in-App lädt den QR-Scanner nicht mehr aus dem Internet.** Die Bibliothek
  `html5-qrcode` (2.3.8) liegt jetzt im Installationspaket unter `public/js/vendor/`, statt bei
  jedem Aufruf von unpkg.com geholt zu werden. Der Scanner funktioniert damit auch in einem
  Vereinsnetz ohne Internetzugang, und kein fremder Server erfährt mehr, wann die App geöffnet
  wird.
- **Ein Gerät checkt ein ausgetretenes Mitglied nicht mehr ein.** `auto_checkin` prüft für
  Gerätekonten jetzt dieselbe Regel wie der Kiosk: Mitglied aktiv und der Tag der Ankunft in
  einem Mitgliedschaftszeitraum. Bisher reichte, dass es die Nummer gab — ein noch angelernter
  Finger oder eine Karte erzeugte Anwesenheiten, die in keiner Auswertung auftauchten. Die
  Antwort trägt `reason: "member_inactive"`, das Terminal markiert daran die Zuordnung als
  verwaist. Admin und Manager dürfen über den Endpunkt weiterhin auch für inaktive Mitglieder
  nachtragen (OI-103).
- **Die Mitgliederliste für Geräte enthält nur noch heute aktive Mitglieder.** Ohne Jahr oder
  Datum lieferte `GET members` einem Gerät bisher alle Mitglieder, auch ausgetretene. Damit
  kann das Terminal verwaiste Zuordnungen erkennen und im Admin-Menü zum Löschen anbieten.

### Behoben
- **Check-ins von Geräten tragen den Gerätenamen als Ort.** Bisher las `auto_checkin` dafür die
  E-Mail des Gerätekontos, die es nicht gibt — der Ort blieb immer leer. Bestehende Einträge
  bleiben ohne Ort (OI-102).

---

## [1.16.0] – 2026-09-25

### Geändert
- **Die Spalte „Terminart“ entfällt — die Terminart steht jetzt als farbiger Streifen am linken
  Rand.** In der Terminliste und in der Anwesenheitsliste fällt damit eine ganze Tabellenspalte
  weg; ihr Inhalt geht nicht verloren, sondern rückt in die Zeile unter den Termin
  („Auftritt · 26.9.2026, 19:00“), die Farbe sitzt als Streifen an der ersten Zelle. So macht es
  die Check-in-App seit jeher. Im Kalender-Popup wird dadurch jeder Termin ein eigener Block —
  bei mehreren Terminen an einem Tag ist damit erkennbar, welche Knöpfe zu welchem gehören.
  Termine ohne Terminart bekommen einheitlich einen grauen Streifen statt bisher drei
  verschiedener Farben. Wer nach Terminart eingrenzen will, nimmt wie bisher den Filter
  „Terminart“ über der Liste.
- **Die Rückmeldezeile im festgehaltenen Kalender-Popup ist als anklickbar erkennbar.** Sie trägt
  dort eine gepunktete Unterlinie und Linkfarbe — bisher verriet nur der Mauszeiger, dass sie zu
  den Rückmeldungen führt, und auf dem Telefon gibt es keinen. Im Popup beim Überfahren bleibt
  sie unverändert schlichter Text.

---

## [1.15.0] – 2026-09-24

### Neu
- **„Kommend“ statt „Fehlend“.** Die Anwesenheitsliste zeigt bei Terminen, die noch nicht
  begonnen haben, „Kommend“ statt „✗ Fehlend“ — mit Serienterminen stand die Mitgliedsansicht
  bis zu ein Jahr voraus voller Fehlzeiten. In der Mitgliedsansicht zeigen „Alle“ und die
  Statusfilter nur begonnene Termine, der neue Filter „Kommend“ die kommenden. In der
  Terminansicht bleibt alles sichtbar, Mitglieder ohne Eintrag stehen dort als „Kommend“. Eine
  vorab genehmigte Entschuldigung bleibt „Entschuldigt“.

### Behoben
- **Statistik, Pünktlichkeit und Anwesenheitsbericht zählen einen Termin erst ab dem
  Check-in-Fenster.** Bisher galt jeder Termin von heute ab Mitternacht als begonnen: Eine Probe
  um 20 Uhr stand schon morgens in der Statistik, und alle Erwarteten waren bis zu den ersten
  Check-ins unentschuldigt abwesend. Jetzt zählt er ab Startzeit minus Check-in-Fenster
  (Einstellung „Zeitfenster für die Zuordnung“, Vorgabe zwei Stunden). Vergangene Termine zählen unverändert; die
  Zahlen ändern sich nur am laufenden Tag.
- **Eine Regel für „hat begonnen“.** Anwesenheitsliste, Kalender und Statistik rechneten mit drei
  verschiedenen Grenzen; der Kalender nahm fest zwei Stunden Vorlauf, auch wenn der Verein ein
  anderes Check-in-Fenster eingestellt hat. Alle folgen jetzt der Einstellung. Im Kalender
  erscheinen die Anwesenheitszahlen dadurch zusammen mit dem Knopf „Anwesenheit“ schon ab Beginn
  des Fensters, nicht erst zur Startzeit.

---

## [1.14.1] – 2026-09-24

### Sicherheit
- **Ein Datensatz, den man nicht sehen darf, gibt sich nicht mehr zu erkennen.** Der Abruf eines
  einzelnen Anwesenheitssatzes, Antrags oder einer einzelnen Arbeitszeitsitzung antwortete bei
  einem fremden Satz anders als bei einem nicht vorhandenen. Der Inhalt war nie sichtbar, die
  bloße Existenz schon. Beides sieht jetzt gleich aus. Wer die Sätze ohnehin sehen darf — Admin
  und Manager — merkt nichts; für das Ändern und Löschen fremder Sätze bleibt es bei der
  bisherigen Abweisung.

### Behoben
- **Die Begrenzung der Anfragen pro Minute wirkt jetzt.** Sie zählte bisher in der Sitzung des
  Browsers; ein Programm, das keine Cookies annimmt, bekam bei jeder Anfrage einen frischen
  Zähler und wurde nie gebremst. Gezählt wird jetzt in der Datenbank, und zwar für Aufrufe ohne
  Anmeldung, 150 pro Minute je Adresse. Für angemeldete Nutzer und für Geräte ändert sich
  nichts. Die Anmeldung selbst, die Stations-PIN und der Mailversand hatten immer schon eigene
  Grenzen; die waren nie betroffen.

---

## [1.14.0] – 2026-09-24

### Neu
- **Die Anwesenheit steht im Kalender.** Vergangene Tage tragen am unteren Rand einen
  dreifarbigen Balken: anwesend, entschuldigt, fehlend — bei mehreren Terminen am Tag
  zusammengezählt. Das Popup nennt die Zahlen je Termin, schon beim Überfahren.
  Mitglieder sehen statt der Zahlen anderer einen Punkt in der Farbe ihres eigenen Status
  und im Popup „Du warst anwesend“. Solange ein Termin noch nicht begonnen hat, bleibt das
  Feld leer.
- **Vom Termin direkt in die Anwesenheitsliste.** Im Kalender-Popup und in der Terminliste führt
  bei bereits begonnenen Terminen ein Knopf „Anwesenheit“ (in der Liste das Zeichen 📋) sofort in
  die Anwesenheitsliste dieses Termins — bisher musste man den Bereich wechseln und den Termin dort
  erneut suchen. „← Zurück zu Termine“ führt wieder dorthin, wo man war: in den Kalendermonat des
  Termins oder an seine Zeile in der Liste. Nur für Admin und Manager.
- **Anwesenheitszahlen je Termin über die Schnittstelle:** `GET appointments` liefert mit
  `include=attendance` für vergangene Termine, wie viele Mitglieder anwesend, entschuldigt oder
  abwesend waren; Mitglieder erhalten nur ihren eigenen Status. Grundlage für die Anzeige im
  Kalender.

### Geändert
- **Die virtuelle Station achtet jetzt auf die Mitgliedschaftszeiträume.** Wer laut seinen
  Zeiträumen gerade nicht aktiv ist — etwa nach einem Austritt oder vor dem Eintritt —, kann am
  Kiosk nicht mehr stempeln. Bisher genügte das Häkchen „aktiv" am Mitglied, und der Stempel
  erzeugte Anwesenheiten, die in keiner Auswertung auftauchten, weil Statistik und Berichte
  schon immer die Zeiträume zugrunde legen. Der Kiosk meldet wie bei einer falschen PIN
  „Mitgliedsnummer oder PIN ungültig", nennt den Grund also nicht. Wer keine Zeiträume gepflegt
  hat — der Normalfall —, merkt nichts: Dann zählt weiterhin allein das Häkchen.

### Behoben
- **Ein Abruf mit API-Token meldete im selben Browser vom Dashboard ab.** Wer angemeldet war und
  nebenher etwas mit Token abrief, flog beim nächsten Klick ohne erkennbaren Grund aus dem
  Dashboard und musste sich neu anmelden. Ein Token-Aufruf legt jetzt gar keine Sitzung mehr an
  und lässt die Anmeldung im Browser unberührt. Unverändert bleibt, dass ein Token nie die Rechte
  einer angemeldeten Sitzung erbt: Wer mit dem Token eines Mitglieds abruft, wird als dieses
  Mitglied bedient, auch wenn im selben Browser ein Administrator angemeldet ist.
- **Das schnelle Erfassen einer Anwesenheit meldete Erfolg, auch wenn nichts gespeichert wurde.**
  Wer in der Anwesenheitsliste eines Termins auf „Anwesend“ oder „Entschuldigt“ tippte, bekam die
  Bestätigung „Anwesenheit erfasst“ — selbst wenn der Server die Eintragung abgelehnt hatte oder
  die Sitzung abgelaufen war. Die Zeile sprang dann beim nächsten Laden wieder auf „Fehlend“
  zurück. Jetzt erscheint in diesem Fall eine Fehlermeldung.
- **In der Anwesenheit stand die Jahresauswahl nicht mehr oben rechts.** Sobald ein Termin
  gewählt war, rutschte sie unter die Statuschips, und an ihrer gewohnten Stelle blieb ein
  leerer weißer Kasten stehen. Ursache war der mit 1.13.0 hinzugekommene Zähler der offenen
  Anträge, für den in der Kopfzeile kein Platz vorgesehen war.

### Sicherheit
- **Der Einzelabruf eines Termins prüft jetzt dieselbe Gruppengrenze wie die Terminliste.**
  Bisher wandte nur die Liste sie an. Für Admin und Manager ändert sich nichts — sie sehen
  weiterhin alle Termine ohne Gruppengrenze.
- **Der Einzelabruf einer Tätigkeitsart wendet jetzt dieselben Grenzen an wie deren Liste.**
  Bisher galten die Gruppenzuordnung und das Ausblenden ausgemusterter Einträge nur für die
  Liste. Beide Regeln stehen nun an einer Stelle; eine nicht sichtbare Tätigkeitsart wird wie
  eine nicht vorhandene beantwortet. Für Admins ändert sich nichts. Ein **Manager** sieht eine
  ausgemusterte Tätigkeitsart jetzt auch dann nicht mehr, wenn er sie direkt aufruft — die Liste
  blendet sie für ihn schon immer aus, jetzt tun es beide Wege gleich.

---

## [1.13.0] – 2026-09-23

### Neu
- **Anträge lassen sich in der Anwesenheitsliste des Dashboards entscheiden.** Wer die Liste
  eines Termins öffnet, sieht bei jedem Mitglied dessen offene Entschuldigung oder Zeitkorrektur,
  mit der Begründung im Tooltip, und entscheidet sie dort über den gewohnten Antragsdialog.
  Über der Liste steht, wie viele Anträge zu diesem Termin offen sind. Bisher ging das nur im
  Bereich „Anträge“; in der Check-in-App gibt es es seit 1.12.0.
- **Den eigenen Antrag genehmigt jetzt ein anderer Verwalter.** Solange es ein weiteres aktives
  Konto mit Rolle Admin oder Manager gibt, weist der Server die Selbstgenehmigung ab — Ablehnen
  und Zurückziehen bleiben möglich. In einem Verein mit nur einem Verwalter bleibt die
  Selbstgenehmigung erlaubt, sonst bliebe sein Antrag liegen; die Antragsliste kennzeichnet sie
  dann als „selbst genehmigt“. Dieselbe Regel gilt in der Check-in-App, deren pauschale Sperre
  damit entfällt.
- **Offene Punkte auf einen Blick.** Was das System gerade von einem will, stand bisher verstreut
  in drei Bereichen. Jetzt zeigt „Mein Profil“ im Dashboard ganz oben eine Karte „Offene Punkte“,
  die Check-in-App einen Block oben im Tab „Erfassen“: Termine der nächsten zwei Wochen, deren
  Rückmeldefrist läuft, Anträge und Arbeitszeiten, über die noch nicht entschieden ist, und
  Ablehnungen der letzten 14 Tage. Antippen führt an die Stelle, an der man den Punkt erledigt.
  Ist nichts offen, bleibt die Check-in-App unverändert. Der Verlauf der Check-in-App zeigt dafür
  jetzt auch abgelehnte Anträge der letzten 14 Tage.

### Geändert
- **Status als farbige Chips mit Zähler in allen Listen.** Anträge, Arbeitszeit, Mitglieder,
  Anwesenheit, Benutzer und Geräte filtern ihren Status jetzt mit einem Klick auf einen Chip,
  der zugleich zeigt, wie viele Einträge es sind. Die bisherigen Zählkarten und Status-
  Auswahlfelder entfallen; bei den Mitgliedern ersetzt der vorgewählte Chip „Aktiv“ den
  bisherigen Schalter „Inaktive anzeigen“. Die Zähler berücksichtigen die übrigen Filter, aber
  nicht den gewählten Status — so bleibt sichtbar, wie viele es in den anderen Status gibt. Der
  aktive Chip nimmt die Primärfarbe des Brandings an. In der Terminverwaltung zeigen die Chips
  „Vergangen“ und „Kommend“ nur an, der Kalender bleibt vollständig.
- **In der Anwesenheitsliste eines Termins lässt sich nach „Fehlend“ filtern.**
- **„Filter zurücksetzen“ ist ein unauffälliger Textknopf** und steht dauerhaft an derselben
  Stelle: Solange kein Filter gesetzt ist, ist er ausgegraut und nicht bedienbar. So springen
  die Auswahlfelder daneben nicht mehr.
- **Benutzer- und Geräteliste zeigen bei leerer Auswahl einen Hinweis statt einer leeren
  Tabelle.** Die Anwesenheitsliste eines Termins oder Mitglieds macht es ebenso, ebenfalls die
  drei Verwaltungstabellen (Gruppen, Terminarten, Tätigkeitsarten), die jetzt nach Chip filtern.
- **Der Kopfbereich aller Listen ist flacher und überall gleich gebaut.** Die Jahresauswahl steht
  als eine Zeile („Jahr: 2026“) an ihrer gewohnten Stelle oben rechts statt als zweizeilige Karte,
  die Beschriftungen der Filter stehen neben statt über den Feldern. Die Statistik nutzt jetzt
  dieselbe Filterleiste wie alle anderen Ansichten.
- **Die Jahresauswahl hat jetzt eine echte Beschriftung.** Die sechs Auswahlfelder hatten zuvor
  keinen zugänglichen Namen — Screenreader kündigten nichts an; jetzt steht „Jahr:“ als Label
  davor.
- **Die Statistik zeigt ihre Kennzahlen als Chips.** Im Kopf stehen sechs: Termine, Anwesend,
  Entschuldigt und Unentschuldigt sowie Pünktlichkeit und Zuverlässigkeit; die bisherigen
  Kennzahlkarten entfallen. Der Erklärtext der Karten steht jetzt im Tooltip des Chips — zeigt
  eine Quote „–“, weil zu wenig gemessen wurde, steht die Begründung zusätzlich als Text unter
  der Zeile. **Der Durchschnitt steht je Gruppe** als eigener Chip unter deren Überschrift und
  gilt damit für genau diese Gruppe. Gerechnet wird er nach derselben Regel wie zuvor die
  Kopfzahl: bestätigte Anwesenheiten geteilt durch alle möglichen Mitglied-Termin-Paare der
  Gruppe, nicht als Mittelwert der einzelnen Mitgliederquoten.
- **Die Arbeitszeit zeigt die bestätigten Stunden als Chip** in derselben Zeile wie die
  Statuschips („Stunden 214:42 h“); die Kennzahlkarte entfällt. Der Tooltip nennt, worauf sich
  die Summe bezieht. Die Summe folgt den übrigen Filtern, etwa der gewählten Tätigkeit.
- **Gruppen, Terminarten und Tätigkeitsarten bekommen eine Chipzeile** über der Tabelle, etwa
  „Alle 7 · Hauptgruppen 4 · Register 3“. Sie zählt nicht nur, sondern filtert die Tabelle auch
  — mit „Alle“ als Vorgabe, wie bei den Geräten.
- **Die Geräteverwaltung filtert nach Gerätetyp.** Unter den Status-Chips steht eine Filterleiste
  mit dem Feld „Typ“ (TOTP-Station, Auth-Gerät, Virtuelle Station); die Chips zählen dann nur
  noch Geräte dieses Typs.

### Behoben
- **Eine genehmigte Entschuldigung erscheint sofort in der Anwesenheitsliste.** Bisher verwarf
  das Dashboard seinen Zwischenspeicher nur bei Zeitkorrekturen, der Eintrag „entschuldigt“
  tauchte deshalb erst nach bis zu zehn Minuten oder einem Neuladen auf.
- **Das Dashboard kennt wieder das eigene Mitglied.** Bei der Anmeldung über die Sitzung — und so
  meldet sich das Dashboard an — fehlte die Mitgliedskennung in der Auskunft des Servers. Regeln,
  die zwischen eigenen und fremden Einträgen unterscheiden, liefen dort ins Leere.
- **Benutzerverwaltung: Die Zähler fielen auf 0,** sobald ein Status gewählt war.
- **Benutzerverwaltung: Ein Rollenwechsel lud die Liste doppelt.**

---

## [1.12.2] – 2026-09-23

### Behoben
- **Die Statistik öffnete sich für einfache Mitglieder nicht mehr, sobald Untergruppen angelegt
  waren.** Der Bereich blieb leer. Betroffen waren alle Vereine mit Untergruppen, und zwar seit
  deren Einführung in 1.8.0. Admin und Manager waren nie betroffen.
- **Die Geräteliste zeigte inaktive Geräte als „Aktiv“.** Die Kennzahl darüber zählte sie
  richtig, die Liste widersprach ihr — je nachdem, wie die Datenbank den Wert lieferte.
- **Nach dem Einschalten der Zeiterfassung blieb die Liste der Tätigkeitsarten auf „Lade
  Daten…“ stehen**, bis die Seite neu geladen wurde.

---

## [1.12.1] – 2026-09-22

### Neu
- **Ladeanzeige und Zeitgrenze bei langsamer Verbindung.** Dashboard und Check-in-App warteten
  auf den Server ohne jede Rückmeldung und ohne Grenze. Jetzt erscheint nach einer kurzen
  Verzögerung ein schmaler Balken am oberen Rand, der nichts blockiert. Antwortet der Server
  nach 20 Sekunden nicht, gibt es eine Meldung. Beim Speichern lautet sie bewusst „Ob gespeichert
  wurde, ist unklar“, denn der Server kann den Auftrag trotzdem ausgeführt haben. Wer
  dann einfach erneut speichert, legt womöglich etwas doppelt an. Das Aufräumen alter Daten und
  das Holen eines Updates haben keine Zeitgrenze.

### Behoben
- **Der Update-Assistent sperrt sich erst, nachdem er sein Ergebnis angezeigt hat.** Bisher
  schrieb er die Sperre vor der Ergebnisseite. Scheiterte die Anzeige, war der Assistent zu und
  das Ergebnis nirgends mehr zu sehen. Nach einer fehlgeschlagenen Migration sperrt er sich
  weiterhin nicht.
- **Installer und Update-Assistent schreiben ihre Sperrdatei mit einheitlichen Zeilenenden.**
  Auf Windows-Arbeitskopien entstand bisher eine Datei mit gemischten Zeilenenden, die Git nach
  jedem Update als geändert meldete, obwohl ihr Inhalt gleich war. Installationen aus dem
  ZIP-Paket waren nicht betroffen.

---

## [1.12.0] – 2026-09-22

### Neu
- **Entschuldigen in der Check-in-App auch bei Terminen ohne Rückmeldung.** Proben und
  Trainings ohne Terminrückmeldung standen im Tab „Termine“ nur zur Ansicht da. Im Voraus
  entschuldigen ließ sich dort nichts, das ging nur über das Dashboard. Jetzt trägt die
  aufgeklappte Karte bis Terminbeginn den Knopf „Entschuldigen“, eine Begründung ist Pflicht. Den
  Stand zeigt ein Chip am Kartenkopf. Einen offenen Antrag kann man nach Rückfrage
  zurückziehen, nach einer Ablehnung ist ein neuer möglich.
- **Anträge live in der Anwesenheitsliste der Check-in-App entscheiden.** Admin und Manager sehen
  im Tab „Liste“ zu jedem Mitglied dessen offene Entschuldigungen und Zeitanträge und können sie
  direkt genehmigen oder ablehnen. Bisher ging das nur im Dashboard. Die Begründung erscheint
  erst nach dem Antippen, und Ablehnen fragt nach. Über der Liste steht, wie viele Anträge offen
  sind. Den eigenen Antrag entscheidet dort niemand, dafür bleibt das Dashboard.

### Geändert
- **Der Verlauf der Check-in-App ist aufgebaut wie die Terminkarten.** Bisher standen Kopf,
  Titel, Status und Terminart untereinander, und die Terminart wiederholte oft nur den Titel.
  Jetzt steht der Titel links und der Zeitpunkt rechts, darunter Terminart oder Dauer. Unten
  links steht der Status als Chip, in denselben Worten und Farben wie im Tab „Termine“.
  Der farbige Rand zeigt die Farbe der Terminart bzw. der Tätigkeit statt des Status, wie im Tab
  „Termine“. Löschen und Korrigieren stehen in derselben Zeile rechts. Anträge nennen den Zeitpunkt des
  Termins, nicht den des Antrags.

### Behoben
- **Die Anwesenheitsliste der Check-in-App unterscheidet „entschuldigt“ von „anwesend“.** Bisher
  zeigte sie jeden Eintrag mit ✓, auch ein genehmigtes Fernbleiben. Jetzt steht dort
  „✗ entschuldigt“. Entfernen fragt mit eigenem Text nach, der genehmigte Antrag bleibt dabei
  bestehen.
- **Der Zähler am Tab „Termine“ zählt keine Rückmeldungen mehr, deren Frist abgelaufen ist.**
  Bisher blieb die rote Zahl bis Terminbeginn stehen, auch wenn niemand mehr zu antworten
  brauchte.
- **Anwesenheitsliste ohne gewählten Termin.** Wurde ein Termin abgewählt, blieb die Umschaltung
  „Gruppe/Register“ stehen und zeigte beim Antippen wieder die Liste des vorigen Termins. Jetzt
  verschwindet beides. Ohne Termin im Zeitfenster steht dort ein Hinweis statt einer leeren
  Fläche.
- **Ein CSV-Import konnte an Serienterminen verloren gehen.** Änderte eine Termin-CSV einen
  Termin, der zu einer Serie gehört, blieb er Teil der Serie. Eine spätere Serienänderung
  „Dieser und alle folgenden“ überschrieb die importierten Werte dann ohne Warnung. Jetzt löst
  der Import einen Serientermin ab, sobald er tatsächlich etwas an ihm ändert, genau wie das
  Bearbeiten eines einzelnen Termins. Ein erneuter Import derselben Datei ändert nichts und
  lässt die Termine in der Serie.
- **Die Tabelle der Zeiterfassung ist auf Notebook-Bildschirmen wieder lesbar.** Unter etwa
  1900 Pixel Fensterbreite quetschte der Browser die acht Spalten so stark, dass Datum, Dauer
  und Status über mehrere Zeilen umbrachen. Die Zeilen wurden dadurch deutlich höher. Jetzt
  bleiben diese drei Angaben auf einer Zeile. Ist das Fenster zu schmal, lässt sich die Tabelle
  waagerecht rollen. Die Spalte „Aktionen“ bleibt dabei am rechten Rand stehen, Freigeben geht
  also ohne Rollen. Bei 1280 Pixel Breite sinkt die Zeilenhöhe von durchschnittlich 124 auf
  82 Pixel.

---

## [1.11.3] – 2026-09-22

### Sicherheit
- **Ein Termintitel konnte im Verlauf der Check-in-App Skript ausführen.** Der Verlauf setzte
  Titel und Terminart von Anwesenheiten und Anträgen ungeschützt in die Seite ein. Ein Manager
  konnte so einen Termin anlegen, dessen Titel im Browser jedes Mitglieds lief, das den Termin
  im Verlauf hat. Das galt auch für den Admin, und das Skript lief mit dessen Anmeldung. Jetzt
  werden Titel, Terminart und Gruppenname maskiert, und Terminfarben gelten nur noch als
  Farbwert. Das Dashboard und die virtuelle Station waren nicht betroffen. Die Stelle bestand
  seit 1.0.0.

---

## [1.11.2] – 2026-09-22

### Sicherheit
- **Ein Mitglied konnte Titel und Datum von Terminen fremder Gruppen abrufen.** Anträge und
  Arbeitszeiten nahmen von einfachen Mitgliedern jede vorhandene Termin-Kennung an. Hängte man
  einen Antrag oder eine Arbeitszeit über die Schnittstelle an den Termin einer Gruppe, der man
  nicht angehört, lieferte der Abruf dieses eigenen Eintrags Titel, Datum, Uhrzeit und Terminart
  des fremden Termins mit. Personendaten waren nicht betroffen, wohl aber die Gruppengrenze. Jetzt
  gilt dieselbe Grenze wie beim Check-in, und ein fremder Termin wird wie ein nicht vorhandener
  beantwortet. Admin und Manager sind nicht betroffen. Die Stelle bestand bei Anträgen seit
  1.0.0, bei Arbeitszeiten seit 1.2.0.

### Geändert
- **Demo:** Der Beispielbestand zeigt Terminserien und Feiertage. Gesamtprobe, Registerprobe und
  Vorstandssitzung sind echte Serien – je eine ausgelaufene und eine laufende, weil eine Serie
  höchstens zwölf Monate umfasst – und reichen fünf bis sechs Monate in die Zukunft statt vier
  Termine. Feiertage in Baden-Württemberg fallen als Ausfälle der Serie weg, das Bundesland ist
  eingestellt. Der Bestand ändert sich dadurch insgesamt (weniger Proben an Feiertagen, andere
  Anwesenheiten); vorhandene Screenshots der Demo stimmen nicht mehr.

### Behoben
- **Arbeitszeit mit Ortsnachweis geht in der PWA auch ohne Kamera.** Bisher führten Start und
  Stopp nur in den Kamerasucher. Ohne Kamera, bei verweigerter Freigabe oder bei Aufruf über
  HTTP ließ sich die Sitzung deshalb nicht starten. Jetzt steht neben Start und Stopp der Knopf
  „Code eingeben“ für den Code der Station. Scheitert die Kamera, öffnet sich die Eingabe von
  selbst (OI-83).
- **Ein Filter ohne Treffer lässt keine alte Paginierung mehr stehen.** In Anwesenheiten,
  Mitgliedern und Anträgen blieben die Seitenknöpfe und „von 196 Einträgen“ des vorigen Filters
  stehen. Ein Klick darauf zeigte dessen Einträge wieder an. Für Admins und Manager heißt die
  Leermeldung der Mitgliederliste außerdem „Keine Mitglieder für diese Auswahl“ statt
  „Kein Profil verknüpft“ (OI-84).
- **Zeitanträge gibt es nur noch für Ankünfte, die schon stattgefunden haben.** Der
  „Nachträgliche Antrag“ der PWA bot auch künftige Termine an, und der Server nahm dafür jede
  Wunschzeit im Fenster des Termins an. Wurde so ein Antrag genehmigt, entstand eine Anwesenheit
  für einen Termin, der noch gar nicht stattgefunden hatte. Jetzt weist der Server einen
  Zeitantrag ab, solange das Check-in-Fenster des Termins nicht begonnen hat oder die Wunschzeit
  nach jetzt liegt. Die PWA bietet solche Termine nicht mehr an. Entschuldigungen im Voraus
  bleiben erlaubt. Ablehnen lässt sich ein Zeitantrag jetzt immer, auch wenn sein Termin
  inzwischen verschoben wurde (OI-82).
- **Tests:** Die Suite `appointment_series_api` setzt das Bundesland nach ihren Tests auf den
  vorigen Wert zurück statt auf leer – ein Testlauf ließ den Demo-Bestand sonst ohne
  Landesfeiertage zurück.

---

## [1.11.1] – 2026-09-21

### Behoben
- **Ein im Listen-Tab der PWA angelegter Termin verschwindet nicht mehr kommentarlos.** Die
  Auswahl zeigt nur Termine im Check-in-Fenster um jetzt – diese Liste erfasst Anwesenheit.
  Ein neuer Termin darin wird jetzt gleich ausgewählt, einer außerhalb bekommt einen
  erklärenden Hinweis statt der Meldung „Termin erstellt" ohne sichtbares Ergebnis. Der Dialog
  ist mit dem aktuellen Zeitpunkt vorbelegt und bleibt bei einem Fehler offen, etwa bei einer
  Dublette; bisher schloss er sich und die Eingaben waren verloren. Die Fehlermeldung steht jetzt
  im Dialog selbst, bei einer Dublette mit dem bestehenden Termin — als Einblendung lag sie
  unter dem offenen Dialog und war nicht zu sehen.
- **Kurz nach Mitternacht fehlte in derselben Auswahl ein Termin vom Vorabend**, obwohl er noch
  im Fenster lag: Die Abfrage begann erst mit dem heutigen Datum.

---

## [1.11.0] – 2026-09-21

### Neu
- **Terminserien** (FI-7): wöchentlich (alle 1–4 Wochen, mehrere Tage) oder monatlich nach Position
  („jeden ersten Freitag", „letzten Mittwoch"), höchstens 12 Monate, mit Vorschau vor dem Anlegen.
  Bearbeiten als „Nur dieser" oder „Dieser und alle folgenden", Serie fortsetzen, Regel ab einem
  Termin ändern, ab einem Termin beenden. Termine mit erfassten Daten werden dabei nie gelöscht,
  sondern aus der Serie gelöst.
- **Feiertage** (FI-16): berechnet je Bundesland (Einstellung unter Termine → Kalender), im
  Kalender angezeigt und in der Serienvorschau abgewählt; Oster- und Pfingstsonntag erscheinen
  dabei unabhängig vom Bundesland immer.
- **Termin per Klick im Kalender anlegen** (OI-64); das Popup belegter Tage bietet „Bearbeiten"
  und „+ Termin an diesem Tag".
- **Die Terminliste der PWA zeigt den Rückmeldestand schon an der zugeklappten Karte.** Ein
  schmaler Balken unter Ort und eigenem Status teilt sich in Zusagen, Unsichere, Absagen und
  Mitglieder ohne Antwort — dieselbe Zählung wie im aufgeklappten Teil, nur ohne Aufklappen lesbar.

### Geändert
- Die Vorschau „Termine aus Records ableiten" nutzt dieselbe Datumsliste wie die Serienvorschau.
- Der Herkunftsfilter der Terminverwaltung kennt zusätzlich „Nur Serientermine" und „Ohne
  Serientermine"; die Auswahl wirkt wie gehabt auf Liste, Kalender und Kennzahlen gemeinsam.
- Die Terminauswahl der Zeiterfassung (Check-in-PWA) zeigt nur noch ein Fenster von 60 Tagen
  zurück bis 30 Tage voraus, gruppiert in „Heute", „Zurückliegend" und „Kommend" statt einer nach
  Nähe zu heute sortierten, mit Terminserien unübersichtlich langen Liste. Termine außerhalb des
  Fensters lassen sich nicht neu zuordnen; ein bereits zugeordneter Termin bleibt davon
  unberührt und wählbar, auch über einen Wechsel der Tätigkeitsart hinweg.
- Der Rückmeldungs-Dialog für Admin/Manager öffnet gesperrt; fremde Antworten lassen sich erst
  nach einem ausdrücklichen Entsperren ändern (Schloss im Spaltenkopf „Aktion"), die eigene Zeile
  bleibt davon unberührt (OI-63). Die Status-Badges der Tabelle tragen dieselbe ruhige Optik wie
  die Summen im Kopf des Dialogs.

### Datenbank
- Migration 1.10.0 → 1.11.0: Tabelle `appointment_series`, Spalten `appointments.series_id` und
  `appointments.is_detached`, Einstellung `holiday_region`.

---

## [1.10.0] – 2026-09-18

### Neu
- **Termine haben einen Ort und ein Ende.** Beide sind optional und rein informativ — sie gehen
  in keine Auswertung ein, weder in die Anwesenheit noch in die Pünktlichkeit. Das Ortsfeld
  schlägt bisher verwendete Orte vor. Liegt das Ende vor dem Beginn, gilt der Folgetag
  (Nachtauftritt 20:00–01:00). Dashboard, Check-in-App und Kalender zeigen beide an; der
  CSV-Export führt sie als letzte Spalten, der Import nimmt sie optional an. Eine ältere Datei
  ohne die Spalten lässt Ort und Ende beim Aktualisieren stehen.
- **Der Tab „Termine" der Check-in-App zeigt alle kommenden Termine.** Bisher erschienen dort nur
  Termine mit Rückmeldung; ein Verein, der die Rückmeldung nicht nutzt, hatte in der App keine
  Terminübersicht, der Tab blieb ganz verborgen. Jetzt stehen dort die Termine der eigenen
  Gruppen der nächsten acht Wochen, Termine mit Rückmeldung auch darüber hinaus —
  chronologisch, nach Monaten gegliedert und zugeklappt. Ein Tipp klappt eine Karte auf. Die
  Liste reicht über den Jahreswechsel: Am 20. Dezember stehen die Januartermine schon darin.

### Geändert
- Die Terminliste der Check-in-App stellt unbeantwortete Rückmeldungen nicht mehr an den Anfang.
  Lange vorausgeplante Veranstaltungen, für die noch keine Zusage möglich ist, standen dort
  dauerhaft oben und verdrängten die Proben der Woche. Offene Rückmeldungen sind am Chip
  „Rückmeldung offen" und am farbigen Rand erkennbar.
- **Termine von heute bleiben bis Tagesende in der Liste**, auch wenn sie schon begonnen haben —
  so lässt sich der Ort auf dem Weg noch nachsehen. Das Badge am Tab zählt begonnene Termine
  nicht mehr mit, denn eine Rückmeldung ist dann nicht mehr möglich.
- Die Demo-Daten tragen Ort und Ende für Proben, Sitzungen und Auftritte.

---

## [1.9.3] – 2026-09-18

### Sicherheit
- **Ein Mitglied konnte die Termine fremder Gruppen abrufen.** Die Terminliste der Schnittstelle
  wertete den Parameter `member_id` auch für einfache Mitglieder aus. Mit der Kennung eines
  anderen Mitglieds ließen sich damit Titel, Datum und Beschreibung der Termine von Gruppen
  abrufen, denen man selbst nicht angehört. Personendaten waren nicht betroffen, wohl aber die
  Gruppengrenze, die sonst überall gilt. Der Parameter wirkt jetzt nur noch für Admin und
  Manager. Die Check-in-App schickt die eigene Kennung mit und ist nicht betroffen. Die Stelle
  bestand seit 1.0.0.

---

## [1.9.2] – 2026-09-18

### Geändert
- **Die Terminverwaltung lässt sich nach Terminart filtern.** Sie war der einzige
  Listenbereich ohne Filterleiste. Die Leiste sitzt wie in den übrigen Bereichen direkt unter
  den Kennzahlen; Benutzer ohne Verwaltungsrechte sehen darin nur die Terminarten ihrer
  Gruppen.
- **Der Schalter für automatisch erzeugte Termine ist aus der Kennzahlkarte in die
  Filterleiste gewandert** und kennt jetzt drei Zustände: alle, nur automatisch erzeugte, nur
  von Hand angelegte. Die letzte Richtung fehlte bisher — sie zeigt, was ohne die automatische
  Erzeugung übrig bliebe.
- **Der Kalender berücksichtigt die Filter.** Bisher zeigte er unabhängig von jeder Auswahl
  alle Termine des Jahres, während Tabelle und Kennzahlen darunter nur den gefilterten
  Ausschnitt zählten.
- In der Mitgliederverwaltung steht der Schalter „Inaktive anzeigen" in der Filterleiste; die
  Kennzahlkarte zeigt nur noch die Zahl.
- **Die Kennzahlkarten folgen jetzt überall der Auswahl.** In der Zeiterfassung blieben „Wartet
  auf Freigabe" und „Laufende Sitzungen" bei jedem Filter auf dem Gesamtwert stehen, nur die
  Stunden änderten sich. In der Mitgliederverwaltung zählen die Karten jetzt die Mitglieder der
  gewählten Gruppe — unabhängig vom Schalter „Inaktive anzeigen", damit die Zahl der Inaktiven
  auch bei ausgeblendeten Inaktiven sichtbar bleibt.
- In der Statistik steht „Filter zurücksetzen" bündig neben den Auswahlfeldern statt ohne
  Abstand darunter.

---

## [1.9.1] – 2026-09-17

### Sicherheit
- **Das Rate Limiting arbeitete auf strengen Datenbanken lautlos gar nicht.** Die Tabelle
  `rate_limits` verlangte eine Spalte `expires_at`, die nie geschrieben wurde. Unter
  `STRICT_TRANS_TABLES` — bei manchem Hosting die Voreinstellung — scheiterte damit jeder
  Schreibvorgang des Limiters, und weil er einen Datenbankfehler bewusst durchlässt, blieben
  Brute-Force-Schutz und die Sperre der Stations-PIN dauerhaft aus, ohne jeden Hinweis im
  Betrieb. Die Spalte ist entfernt; der Limiter rechnet wie bisher über `created_at` (OI-40).
- **Eine Störung dieses Schutzes bleibt nicht mehr unbemerkt.** Kann EhrenSache seine Zähler
  nicht schreiben, lässt es die Anfrage weiterhin bewusst durch — eine gestörte Datenbank soll
  niemanden aussperren, auch nicht den Admin, der sie reparieren will. Die Systemeinstellungen
  zeigen im Tab „System" jetzt aber an, ob der Schutz arbeitet, und nennen Zeitpunkt und
  Fehlernummer der letzten Störung (OI-28).
- **Freitext aus der Datenbank kann in keiner CSV mehr als Formel ausgeführt werden.** Eine
  Zelle, die mit `=`, `+`, `-` oder `@` beginnt, wertet eine Tabellenkalkulation beim Öffnen
  einer CSV-Datei aus. Wer eine Bemerkung oder einen Terminstitel entsprechend beginnen ließ,
  konnte damit auf dem Rechner desjenigen etwas auslösen, der den Export öffnet — typischerweise
  ein Vorstandsmitglied. Alle Exporte und die Selbstauskunft entschärfen solche Zellen jetzt.
  Zahlen bleiben Zahlen, damit im Stundennachweis weiter gerechnet werden kann (OI-59).

### Geändert
- Die Abschnittsüberschriften der Selbstauskunft als CSV heißen `[ STAMMDATEN ]` statt
  `=== STAMMDATEN ===`. Ein führendes Gleichheitszeichen hätte sonst in jeder Trennzeile ein
  Schutzapostroph nach sich gezogen, das beim Import je nach Programm sichtbar bleibt.
- **Jeder Bereich der Check-in-PWA trägt jetzt dieselbe Überschrift mit Symbol.** Die
  Anwesenheitserfassung bekommt einen eigenen Kasten („📍 Anwesenheit erfassen") wie die
  Arbeitszeit daneben, Statistik und Anwesenheitsliste erhalten überhaupt erst eine
  Überschrift, und die Überschrift im Termine-Tab steht nicht mehr mittig, sondern links wie
  alle anderen. Der Erfassen-Tab selbst bleibt ohne Überschrift: die beiden großen Kacheln
  sagen bereits, worum es geht.
- **Die Überschrift im Termin-Modal der PWA sieht aus wie die der übrigen vier.** Sie stand als
  `h3` im Markup und fiel damit auf die Vorgabe des Browsers zurück, während „Code manuell
  eingeben", „Nachträglicher Antrag", „Zeit nachtragen" und „Löschen bestätigen" blau und
  fett erscheinen.
- **Auch die Knöpfe sehen in allen fünf Dialogen gleich aus.** Das Termin-Modal hatte eigene
  Knopfklassen mit blauer Bestätigung, die übrigen vier eine grüne. Grün bleibt — es ist in
  der Check-in-App die Farbe der Hauptaktion, so wie Blau im Dashboard. Beide Knöpfe eines
  Dialogs sind jetzt außerdem gleich breit: die Regel dafür stand auf einer Klasse, die in
  dieser Oberfläche nirgends vergeben wird, weshalb sich die Breite nach der Beschriftung
  richtete und „Antrag stellen" in seinem Knopf umbrach.
- **Unter „Wer hat geantwortet?" trennt eine feine Linie die Gruppen.** Bei mehreren Registern
  liefen Überschriften und Namens-Chips bisher als ein Block ineinander. Bewusst eine Linie und
  kein Kasten je Gruppe: Die Liste steckt schon in zwei Kästen, ein dritter Rahmen wäre eine
  Schachtelungsebene zu viel.
- **„Termin anlegen" und „Termin bearbeiten" sind nicht mehr orange.** Orange ist in dieser
  Oberfläche die Warnfarbe, und keiner der beiden Knöpfe warnt vor etwas. „Anlegen" trägt
  jetzt die Vereinsfarbe, „Bearbeiten" steht als Umriss daneben, weil es zusammen mit
  „Aktualisieren" über einer bereits gefüllten Liste erscheint.
- **Die Anwesenheitsquote in der Statistik der PWA bekommt einen Farbbalken.** Bisher war die
  Einordnung in die vier Bänder nur in der Gruppenliste darunter zu sehen, nicht bei der
  Gesamtquote. Die Zahl selbst bleibt schwarz — in dieser Größe liest sie sich gefärbt
  schlechter; die Farbe trägt der Balken, mit denselben Schwellen wie Gruppenliste und
  Dashboard.

### Behoben
- **Ein `PUT` löscht keine Felder mehr, die gar nicht mitgeschickt wurden.** Wer über die
  Schnittstelle nur ein einzelnes Feld ändern wollte, verlor bei Terminen Titel und Terminart,
  bei Anwesenheiten Mitglied, Termin und Status, bei Anträgen die Begründung und bei
  Mitgliedschaftszeiträumen den Beginn. Am schwersten wog die Terminart: Ein Termin ohne sie hat
  keine Gruppenzuordnung mehr, verschwindet aus den Listen der Mitglieder und zählt in keiner
  Auswertung mit. Die mitgelieferte Oberfläche schickt immer alle Felder mit und war deshalb nie
  betroffen (OI-69).
- **Die Dublettenprüfung beim Verschieben eines Termins greift wieder.** Wurde ein Termin ohne
  Angabe seiner Terminart verschoben, fiel die Prüfung auf einen bereits bestehenden Termin
  derselben Art still aus (OI-69).
- **Ein Löschaufruf ohne Kennung meldet keinen Erfolg mehr.** `DELETE` ohne `id` traf keine
  Zeile, antwortete aber mit „gelöscht" — bei Benutzern, Terminarten, Tätigkeitsarten, Gruppen
  und Mitgliedschaftszeiträumen. Jetzt kommt `400`, und eine unbekannte Kennung ergibt `404`
  (OI-56).
- **Die Geräteliste zeigte nie mehr als 25 Geräte — ohne Weg zu den übrigen.** Die Blätterung
  sprach ein Element an, das es unter diesem Namen nicht gab, und blieb deshalb unsichtbar.
  Vereine mit vielen Stationen kamen an ihre restlichen Geräte nicht heran (OI-29).
- **Das Mitglieder-Dashboard nennt die Zahl der inaktiven Mitglieder.** Bisher stand dort nur
  das Häkchen zum Einblenden; wer wissen wollte, wie viele Karteileichen im Bestand stehen,
  musste filtern und zählen. Beide Zahlen beziehen sich jetzt auf den Bestand des gewählten
  Jahres, nicht auf die gerade gefilterte Liste (OI-71).
- **Die Statistik hat einen Knopf „Filter zurücksetzen"**, wie die übrigen Ansichten. Das Jahr
  bleibt dabei stehen (OI-71).
- **„Mein Profil": drei Ungenauigkeiten, die in die Irre führten.** Die Token-Karte heißt nach
  der Check-in-App statt nach der Zeiterfassung — der Token ist der Zugang zur ganzen App, nicht
  nur zu einer ihrer Funktionen. Die Formatauswahl bei „Meine Daten" sah gesperrt aus, obwohl
  sie ausgewertet wird; wer die CSV wollte, probierte es gar nicht erst. Und der
  Bestätigungsdialog zählte vier von zehn Datenarten auf und ließ die Auskunft damit kleiner
  erscheinen, als sie ist — er nennt jetzt keine Liste mehr (OI-68).
- **Die Tab-Leiste der Check-in-PWA ragte auf schmalen Telefonen über den Bildschirmrand.**
  Betroffen waren Manager, die fünf Tabs sehen: Die Schaltflächen durften nicht unter die
  Breite ihres längsten Wortes schrumpfen, weshalb „Anwesenheit" die Leiste aufspreizte.
  Die Beschriftungen richten sich jetzt nach der Gerätebreite, der Anwesenheitstab heißt
  kürzer „Liste", und reicht der Platz trotzdem nicht, wird gekürzt statt übergelaufen.
- **Eine vergrößerte Systemschriftgröße zerlegt die Oberfläche der PWA nicht mehr.** Android
  skaliert Schriften, nicht aber feste Maße in Pixeln: Die Rolle im Benutzerkästchen verlor
  ihre Mitgliedsnummer hinter Auslassungspunkten, die Zahl im Termin-Abzeichen stand über
  ihrem Kreis, die Beschriftung der Scanner-Knöpfe lief heraus und die Jahrespfeile der
  Statistik sprengten ihr Kästchen. Diese Maße wachsen jetzt mit.

---

## [1.9.0] – 2026-09-17

### Neu
- **Systemeinstellungen in sieben Untertabs**: Allgemein, Termine & Anwesenheit, Zeiterfassung,
  Stationen, Datenschutz, E-Mail und System. Statt einer Spalte aus zwölf Karten ist immer nur
  ein Bereich sichtbar; der zuletzt gewählte Tab wird gemerkt. Knöpfe, die ohne Speichern wirken
  (Bereinigung, Test-Mail, Update-Prüfung), sind als solche gekennzeichnet, und wer den Bereich
  mit ungespeicherten Änderungen verlässt, wird gefragt.
- **Farbschwellen der Anwesenheitsquote einstellbar** (Termine & Anwesenheit). Ab wann ein Balken
  orange, gelb oder grün wird, entscheidet der Verein — eine Wochenprobe verlangt einen anderen
  Maßstab als ein Monatsdienst. Vorgabe bleibt 40/60/80. Dashboard und Check-in-App nutzen jetzt
  dieselbe Skala; die App färbte bisher nach eigenen Werten (OI-55).

### Behoben
- **Doppelte Mitglieder bei Registern, die direkt einer Terminart zugeordnet sind.** War ein
  Register (Untergruppe) einer Terminart zugeordnet, erschien jedes Mitglied sowohl bei der
  Gruppe als auch beim Register — Anwesenheitsliste und Terminrückmeldung zeigten es doppelt,
  inklusive einer falsch hohen Zahl an Mehrfachnennungen. Gruppe und Register schließen sich in
  der Gliederung jetzt aus.
- **Ein fehlgeschlagenes Speichern wird benannt.** Lehnte der Server einen Wert ab, sagte die
  Oberfläche nichts über die übrigen. Jetzt nennt der Hinweis beides („2 gespeichert,
  1 abgelehnt“), das betroffene Feld wird markiert und sein Tab angesprungen (OI-31).
- Zahlenfelder der Einstellungen schicken den geprüften Wert statt der Roheingabe.
- Die Bereinigung weist darauf hin, wenn die angezeigten Löschfristen nicht gespeichert sind —
  gelöscht wird nach den angezeigten Werten.

---

## [1.8.0] – 2026-09-16

### Neu
- **Untergruppen.** Eine Gruppe lässt sich jetzt als Untergruppe markieren — im Musikverein zum
  Beispiel das Register (Klarinette, Trompete, Tenorhorn), im Sportverein die Mannschaft. Die
  Reihenfolge der Untergruppen ist frei pflegbar (Verwaltung → Gruppen), sodass sie zum Beispiel
  in Partiturreihenfolge statt alphabetisch erscheinen.

  Die Anwesenheitsliste (Dashboard und Check-in-App) und die Namensliste der Terminrückmeldung
  „Wer hat geantwortet?" (Dashboard und Check-in-App) zeigen darüber einen Umschalter
  „Alphabetisch · Gruppe · <Bezeichnung>" — mit einem Klick lässt sich die Liste nach Register
  gliedern, statt nur alphabetisch nach Nachname zu sortieren. Die gewählte Ansicht wird je
  Liste gemerkt und bleibt auch nach einem Neuladen erhalten. Wer mehreren Registern angehört,
  erscheint in jedem davon; eine Hinweiszeile macht das kenntlich, damit niemand übersehen wird.

  Wie die Untergruppen heißen sollen, ist in den Einstellungen frei wählbar — ein Musikverein
  trägt „Register" ein, ein Sportverein „Mannschaft". Vorgabe ist „Untergruppe".

  Eine Untergruppe lässt sich wie jede andere Gruppe auch einer Terminart zuordnen — zum
  Beispiel die Terminart „Registerprobe Klarinette" mit dem Register Klarinette: Erwartet
  werden dann genau dessen Mitglieder, und die Statistik rechnet für diese Terminart auch
  nur für dieses Register.

  Ohne einen einzigen gesetzten Haken verhält sich die Anwendung wie bisher.

### Geändert
- **Demo:** Der Beispielbestand des „Musikverein Musterhausen" hat jetzt fünf Register (Flöte,
  Klarinette, Trompete, Tenorhorn, Schlagzeug) in Partiturreihenfolge, auf die fast alle
  Mitglieder verteilt sind — einige davon bewusst auf zwei Register, einige bewusst auf keines.

### Behoben
- **Verknüpftes Mitglied beim Anlegen eines Benutzers.** Die im Dialog gewählte Verknüpfung kam
  nicht beim Server an; sie musste nach dem Anlegen im Bearbeiten-Dialog noch einmal gesetzt
  werden. Der Server prüft die Verknüpfung jetzt auch beim Anlegen — ein bereits vergebenes
  Mitglied wird abgewiesen statt doppelt verknüpft.
- **`PUT` auf Terminarten und Tätigkeitsarten ändert nur mitgeschickte Felder.** Bisher schrieb
  der Server alle Grundfelder bedingungslos: Ein Aufruf, der nur die Farbe ändern wollte, verlor
  Beschreibung und Vorgabe-Kennzeichen, löste bei Terminarten die Gruppenzuordnung und
  aktivierte bei Tätigkeitsarten eine ausgemusterte Art still wieder (OI-54).
- **Selbstauskunft als CSV war unvollständig.** „Meine Daten" lieferte als CSV weder
  Arbeitszeiten noch deren Änderungshistorie noch die Mitgliedschaftszeiträume, während die
  JSON-Form sie enthielt — zwei Formate desselben Auskunftsersuchens mit unterschiedlichem
  Inhalt. Die CSV führt jetzt dieselben Daten (OI-50).
- **Ein Antrag je Termin und Antragsart.** Über die Absage einer Terminrückmeldung und über den
  Antragsdialog ließen sich zwei Abwesenheitsanträge zum selben Termin stellen, die einzeln
  beschieden werden mussten. Der Server weist den zweiten jetzt ab und nennt den vorhandenen.
  Ein abgelehnter Antrag blockiert wie bisher keinen neuen.
- **Eingetragene Texte erschienen vielerorts ungeschützt im Seitencode.** Namen, Titel,
  Bemerkungen und Begründungen wurden in Dashboard und Check-in-App an zahlreichen Stellen
  unmaskiert ausgegeben; Farben und der Link zur Datenschutzerklärung wurden ohne Formatprüfung
  übernommen. An einigen dieser Stellen konnte ein gewöhnliches Mitgliedskonto Inhalte
  hinterlegen, die Admin und Manager in ihren Ansichten zu sehen bekamen. Alle bekannten
  Stellen sind abgesichert; Einzelheiten stehen im Security Advisory (siehe Release-Hinweise).

---

## [1.7.0] – 2026-09-16

### Neu
- **Terminrückmeldung.** Mitglieder sagen vor einem Termin zu, ab oder „unsicher", mit
  optionaler Bemerkung — im Dashboard und im neuen Tab „Termine" der Check-in-App. Admin und
  Manager sehen je Termin, wer wie geantwortet hat und wer noch nicht, und drucken die Besetzung.
  Nach dem Termin stellt die Terminansicht Zusage und Anwesenheit gegenüber.

  Eingeschaltet wird die Rückmeldung **je Terminart** (Verwaltung → Terminarten), ab Werk ist sie
  überall aus. Dort außerdem: ob Mitglieder die Namen sehen, ob eine Absage eine Entschuldigung
  braucht (dann entsteht ein Abwesenheitsantrag zur Freigabe) und eine eigene Frist.

  Die Antwort bleibt bis Terminbeginn änderbar. Eine Absage nach der Frist (Vorgabe 24 Stunden,
  Einstellungen → Terminrückmeldungen) wird gespeichert und als kurzfristig markiert.

### Geändert
- **Zuverlässigkeit** zählt eine rechtzeitige Absage als abgemeldet, auch ohne Antrag. Bei
  Terminarten mit Rückmeldung entscheidet für Absage **und** Antrag die Frist statt des
  Terminbeginns. Bei allen anderen Terminarten bleibt es bei der Regel aus 1.5.1.
- **`DATENSCHUTZ.md`** hat einen Abschnitt 12 zur Terminrückmeldung. Die bisherigen Abschnitte 12
  bis 14 heißen jetzt 13 bis 15.
- **Demo:** Auftritte fragen Rückmeldungen ab, dazu ein kommendes Konzert. Der Generator verlangt
  Schemastand 1.7.0.
- `mbstring` ist jetzt eine geprüfte Anforderung (war bereits für den Kiosk nötig).

### Behoben
- Beim Anlegen eines Antrags übernimmt der Server den Status nur noch von Admin und Manager.

---

## [1.6.1] – 2026-09-14

> **Ab 1.6.0 über den Assistenten.** Schritt 0 des Update-Assistenten holt dieses Paket selbst.
> Wer von einer älteren Version kommt, lädt es wie bisher von Hand hoch — ein Zwischenschritt
> über 1.6.0 ist nicht nötig.

### Geändert
- **Anforderungen stehen in `version.json`.** `requires` nennt PHP-Version und PHP-Erweiterungen;
  Installer, Update-Assistent und Updater prüfen dieselbe Angabe.
- **Der Updater spielt keine Version ein, deren Anforderungen der Server nicht erfüllt.** Er
  prüft vor dem Tausch; der neue Code prüft im Folgeaufruf noch einmal und spielt sonst die
  Sicherung zurück — das schützt auch Installationen auf 1.6.0.

### Behoben
- Migration 1.2.3 band die `config.php` per `require` ein. Das hätte den direkten Sprung von
  Versionen bis 1.2.2 abgebrochen, sobald der Update-Assistent die Datenbankklasse lädt. Sie liest
  die Toleranz jetzt als Text; ein Ausdruck statt einer Zahl ergibt die Vorgabe 2 mit Warnung.

---

## [1.6.0] – 2026-09-14

> **Dieses Update noch von Hand.** Der Assistent holt Pakete erst ab 1.6.0 selbst von GitHub.
> Wer von 1.5.1 oder älter kommt, lädt die Dateien dieses eine Mal wie bisher hoch und startet
> dann den Update-Assistenten. Er stellt dabei `config.php` auf die neue Form um und legt vorher
> `config.php.bak-1.5.1` an; die Sicherung enthält die Zugangsdaten und kann nach einer
> erfolgreichen Anmeldung gelöscht werden.

### Neu
- **Der Update-Assistent holt das Paket selbst von GitHub.** Ein neuer Schritt 0 fragt auf
  Knopfdruck nach der neuesten Version, lädt das Paket, prüft Aufbau und Migrationskette,
  sichert jede ersetzte Datei nach `private/backup/` und tauscht die Dateien. Während des Tauschs
  antwortet die API mit 503. Nach dem Tausch prüft der getauschte Code die Kette ein zweites Mal
  und spielt bei einem Fehler die Sicherung zurück. Der Weg von Hand bleibt.
- **Updates prüfen in den Einstellungen.** Nur auf Knopfdruck; es gibt keinen automatischen
  Abruf. Ist eine neuere Version bekannt, weist das Dashboard Administratoren darauf hin.
- Ressource `update_check`; `version` meldet der Rolle `admin` zusätzlich `update_available`.

### Geändert
- **`config.php` enthält nur noch Daten.** Zugangsdaten, `base_url` und `demo_mode` als Array;
  die Klasse `Database`, die Ermittlung der Basis-URL und das Laden der Konfiguration liegen
  jetzt in `private/helpers/` (`database.php`, `bootstrap.php`, `config_reader.php`) und werden
  bei jedem Update mit ausgetauscht. Bisher veraltete dieser Code bei jedem Release still,
  weil `config.php` nie überschrieben wird.
- **Der Update-Assistent stellt bestehende Dateien um.** Er legt vorher
  `config.php.bak-1.5.1` an, liest das Ergebnis gegen und spielt die Sicherung zurück, falls
  die Werte abweichen. Ein gesetztes `BASE_URL` und `DEMO_MODE` werden übernommen, `DEMO_MODE`
  mitsamt Rohwert. Kann er die Datei nicht schreiben, läuft die Installation weiter; das
  Dashboard weist Administratoren darauf hin.
- **Künftige Konfigurationsschalter brauchen keinen Eingriff mehr** in die `config.php` einer
  bestehenden Installation — fehlende Schlüssel erhalten einen Default.
- Die Ressource `version` meldet der Rolle `admin` zusätzlich `config_format`.
- Der Update-Assistent prüft die Migrationskette schon in Schritt 1 und listet in Schritt 2 die
  tatsächlich anstehenden Migrationen. Die Warnung „weicht von der erwarteten Ausgangsversion
  (1.0.0) ab" und die feste Liste aus der 1.0.0-Zeit entfallen — beide erschienen bei jedem
  regulären Update.

### Behoben
- Der Installer setzte das Datenbankpasswort unmaskiert in `config.php`: Ein `"` darin ergab
  eine kaputte Datei, ein `$` wurde von PHP still verändert.
- Bei fehlender `config.php` brach `api.php` mit einem Fatal Error ab; `ping` meldet jetzt wie
  vorgesehen `not_installed`.

### Entfernt
- `getMailConfig()` — seit `loadMailConfig()` nirgends mehr aufgerufen.
- Der wirkungslose Installer-Patch, der ein `require_once 'config.php'` in `api.php`
  umschreiben sollte.
- `AUTO_CHECKIN_TOLERANCE_HOURS` aus der Vorlage; der Wert steht seit 1.2.3 in den
  Einstellungen.

---

## [1.5.1] – 2026-09-14

### Neu
- **Pünktlichkeit und Zuverlässigkeit.** Zwei getrennte Kennzahlen in Statistik,
  Anwesenheitsbericht und Selbstauskunft, **beide ab Werk ausgeschaltet**. Eingeschaltet werden
  sie in den Einstellungen; vorher gehört `DATENSCHUTZ.md` Abschnitt 11 gelesen — eine Kennzahl,
  die aussagt, wie verlässlich ein Mitglied ist, ist etwas anderes als eine Anwesenheitsliste.

  **Pünktlichkeit** ist der Anteil der Ankünfte bis zu einer einstellbaren Karenz (Vorgabe:
  Terminbeginn; negative Werte verlangen Anwesenheit davor), dazu die durchschnittliche Verspätung
  der Zuspätkommer, je Ankunft gekappt bei 20 Minuten. Gerechnet wird nur über Ankünfte mit
  bekannter Uhrzeit, und unter fünf Messungen gibt es keine Quote. Die Messabdeckung steht immer
  daneben.

  **Zuverlässigkeit** ist der Anteil der Termine, zu denen jemand erschienen ist oder sich vor
  Beginn abgemeldet hat. Die heutige Anwesenheitsquote bestraft eine rechtzeitige Absage wie
  unentschuldigtes Fehlen; das behebt diese Kennzahl. Eine Abmeldung nach Beginn zählt als
  ausgefallen, auch wenn sie später genehmigt wird.

  Beide gelten für den gewählten Bereich — Verein, Gruppe oder eine einzelne, gezielt aufgerufene
  Person. Eine Liste, in der alle Mitglieder nach Pünktlichkeit nebeneinanderstehen, gibt es nicht.

  Grundlage war ein in einem Verein praktiziertes Verfahren; warum es nicht eins zu eins
  übernommen wurde, steht in der Spec.

### Geändert
- **`DATENSCHUTZ.md`** hat einen Abschnitt 11 zu den neuen Kennzahlen. Die bisherigen Abschnitte
  11 bis 13 heißen jetzt 12 bis 14.

### Behoben
- **Neues Mitglied mit Gruppe verlor PIN und Mitgliedschaftszeiträume.** Beim Anlegen lieferte die
  API die ID `0`, sobald Gruppen mitgeschickt wurden — sie wurde erst nach dem Speichern der
  Gruppenzuordnung gelesen. Die Oberfläche schickte PIN und Zeiträume dann an ein Mitglied, das es
  nicht gibt, und meldete einen Fehler wie „Member not found" — obwohl das Mitglied selbst angelegt
  war. Wer diese Meldung beim Anlegen gesehen hat: PIN und Zeitraum beim Mitglied nachtragen.
- **Die Dialoge der Zeiterfassung zeigen die ID des Eintrags** (OI-57). „Zeit nachtragen" bzw.
  „Eintrag bearbeiten" und der Dialog für Tätigkeitsarten trugen als einzige Bearbeitungsdialoge
  kein ID-Badge im Kopf.

## [1.5.0] – 2026-09-11

### Geändert
- **Die Ankunftszeit darf fehlen.** Wer eine Anwesenheitsliste abhakt, erzeugte bisher einen
  Eintrag mit der **Startzeit des Termins** als Ankunft. Der Datensatz war damit konstruiert
  pünktlich, und keine Auswertung konnte ihn von einer echten Messung unterscheiden. `arrival_time`
  darf jetzt leer sein und heißt dann: keine Aussage über die Ankunft.

  Das betrifft mehr als das Anlegen: Die Jahresauswahl der Statistik kommt jetzt allein aus den
  Terminen, und die DSGVO-Löschfrist rechnet über das Termindatum statt über die Ankunftszeit —
  ein Eintrag ohne Uhrzeit wäre sonst von keiner Frist mehr erfasst worden. Im Auskunftsexport
  nach Art. 15 DSGVO steht bei fehlender Uhrzeit eine leere Zelle statt des 01.01.1970.

  **Die Migration ist nicht umkehrbar.** Sie leert Ankunftszeiten, die exakt auf der Startminute
  liegen und von einem Listeneintrag stammen (`admin`, `timer`). Kiosk- und Gerätestempel bleiben
  unangetastet, auch wenn sie zufällig punktgenau fielen. Eine vom Verwalter *bewusst* auf die
  Startminute gesetzte Zeit ist davon nicht unterscheidbar und geht mit verloren — zulasten der
  Messabdeckung, nicht zulasten einer Quote.

- **Ein genehmigter Zeitkorrektur-Antrag kennzeichnet seine Herkunft.** Bisher behielt ein so
  überschriebener Eintrag die Quelle der Messung, die er ersetzt hat — eine vom Mitglied selbst
  angegebene Zeit lief als Kiosk-Stempel weiter. Neuer Wert `exception_request` in
  `checkin_source`; der Anwesenheitsbericht weist solche Zeiten als *korrigiert* aus.

- **Der Import verträgt eine leere Ankunftszeit**, sofern die Terminspalten den Termin treffen.
  Ohne diese Ausnahme hätte der Import den eigenen Export abgelehnt.

- **Im Anwesenheitsdialog steht der Status jetzt vor der Ankunftszeit.** Bei „Entschuldigt" wird
  die Ankunft ausgeblendet — wer nicht da war, ist nicht angekommen. Bei „Anwesend" bleibt das
  Feld leer und ist kein Pflichtfeld mehr; ein Knopf setzt den Terminbeginn ein, wenn der Nachtrag
  von dort ausgehen soll.

  Zuvor trug der Dialog beim Wechsel des Termins **stillschweigend dessen Startzeit** ein. Wer
  danach speicherte, erzeugte eine Ankunftszeit, die niemand gemessen und niemand gewollt hat.

- **Der nachträgliche Antrag fragt, wann man da war.** Die Check-in-App hat bisher ungefragt den
  Zeitpunkt der Antragstellung als Ankunft eingetragen: Wer um 19:55 kam, das gescheiterte
  Stempeln erst um 20:30 bemerkte und dann den Antrag stellte, beantragte damit 20:30. Das
  Mitglied gibt die Zeit jetzt selbst an.

- **Ein Toleranzband für Ankunftszeiten.** Eine eingetragene oder beantragte Ankunft muss
  innerhalb der Check-in-Toleranz (Vorgabe: zwei Stunden) um den Terminbeginn liegen. Das gilt
  für alle Wege gleichermaßen — Dialog, Antrag, Bearbeitung durch das Mitglied und durch die
  Verwaltung.

### Neu
- **Schnellinbetriebnahme des Kiosks per QR-Code.** Der Gerätedialog einer virtuellen Station
  zeigt neben Token und Kopieren einen QR-Code mit der Adresse `…/station/#t=<token>`. Statt
  48 Hex-Zeichen auf einem Tablet ohne Tastatur abzutippen, scannt man ihn mit der Kamera; die
  Station verbindet sich und entfernt den Token aus Adresszeile und Verlauf.

  Bewusst das **Fragment** und nicht der Query: Es wird vom Browser nie gesendet und steht damit
  in keinem Zugriffsprotokoll, keinem Referrer und keinem Reverse-Proxy-Log. Der Token bleibt
  ohne Mitglieds-PIN wertlos und darf weiterhin nur die Ressource `station` aufrufen — der
  QR-Code macht ihn nicht angreifbarer, als er im Gerätedialog ohnehin ist.

  Ein fehlgeschlagener Scan kostet die Station nicht ihre Kopplung: Der bisherige Token wird
  wiederhergestellt. Die Station wechselt aber sichtbar auf den Einrichtungs-Bildschirm mit der
  Fehlermeldung und **bleibt dort, bis jemand die Seite neu lädt** — in dieser Zeit nimmt sie
  keine Stempel an. Das ist Absicht: Ein stiller Rückfall auf den alten Token würde einen
  fehlgeschlagenen Scan verschweigen.

  **Reihenfolge beachten:** erst koppeln, dann zum Startbildschirm hinzufügen. Unter iPadOS hat
  eine installierte Web-App einen eigenen Speichercontainer; ein später gescannter Code landet
  in Safari und erreicht die installierte Station nicht.

- **Der QR-Code des Dashboards funktioniert ohne Internetzugang.** Die Bibliothek kam bisher von
  cdnjs und fiel in einem Netz ohne Internetzugang still aus — der QR-Code des PWA-Quicklinks
  fehlte dort einfach. Sie liegt jetzt als `public/js/vendor/qrcode.js` im Paket und dient
  Dashboard und Station gemeinsam. Zwei Tests halten fest, dass jedes Skript auf eine vorhandene
  Datei zeigt und weder Dashboard noch Station etwas von außen laden.

- **Demo-Modus für öffentlich erreichbare Installationen.** `define('DEMO_MODE', true);` in
  `private/config/config.php` begrenzt schreibende Zugriffe auf eine feste Erlaubnisliste:
  Mitglieder, Termine, Anwesenheit, Anträge, Arbeitszeit, Check-in und Kiosk bleiben nutzbar;
  Konten, Rechte, Mailversand, Dateiannahme und Systemeinstellungen sind gesperrt. Ohne die
  Zeile ist der Modus wirkungslos — eine Vereinsinstallation merkt nichts davon.

  Der Wächter steht an **einer** Stelle im Router, nicht in den Handlern, und die Liste ist
  eine **Erlaubnis**- und keine Sperrliste: Eine künftig neue Ressource ist damit von selbst
  gesperrt, bis jemand bewusst entscheidet. Genau daran ist der Vorgänger gescheitert — der
  alte `demo`-Branch schützte über zwölf harte `exit`-Aufrufe in Handler-Rümpfen, und als
  danach neun Ressourcen dazukamen, bemerkte das niemand.

  Ein gesetzter, aber unsauberer Wert fällt zur sicheren Seite: `true` heißt an, `false` aus,
  jeder andere Wert ebenfalls **an**, dazu eine Meldung im Protokoll. Ein Tippfehler lässt die
  öffentliche Demo also nicht stillschweigend ungeschützt.

- **Hinweisband auf allen Oberflächen.** `appearance` meldet zusätzlich `demo`; Dashboard,
  Anmeldung, Check-in-PWA und Kiosk blenden daraufhin ein Band ein. Der ausdruckbare
  Arbeitszeitnachweis trägt einen eigenen, deutlicheren Hinweis — er ist das einzige
  Erzeugnis, das den Bildschirm verlässt, und wäre sonst von einem echten Nachweis äußerlich
  nicht zu unterscheiden.

- **Die Anwesenheitsstatistik hat einen Druckbericht.** `GET ?resource=statistics_report`
  liefert eine eigenständige HTML-Seite mit Vereinslogo, Kennzahlen, einer Tabelle je Gruppe und
  Fußnoten — dasselbe Papierformat, das die Arbeitszeit seit 1.2.2 kennt. In der
  Statistik-Sektion öffnet der Knopf „📄 Bericht" ihn mit der aktuellen Filterauswahl in einem
  neuen Tab. Bewusst ohne eigenen Dialog: Die Sektion trägt Jahr, Gruppe und Mitglied bereits in
  der Filterleiste, ein zweites Formular hätte nur die Frage aufgeworfen, welche der beiden
  Auswahlen gilt.

  Ist genau ein Mitglied gewählt, folgt ein Abschnitt **„Termine im Einzelnen"**: Datum, Termin,
  Terminart, Status, Ankunft und Herkunft. Erst diese Liste macht das Blatt zum Nachweis statt
  zur Kennzahl.

- **Mitglieder drucken ihre Nachweise selbst.** Anwesenheitsbericht und Stundennachweis stehen
  jetzt auch der Rolle `user` offen — ausschließlich über die eigene Person, ausschließlich als
  Druckansicht. Wer eine Ehrenamtskarte beantragt oder dem Arbeitgeber etwas vorlegen muss,
  braucht dafür niemanden mehr.

  Der Server erzwingt die eigene Person; eine mitgeschickte fremde `member_id` wird ignoriert,
  nicht abgewiesen. CSV bleibt Admin und Manager vorbehalten — die eigenen Rohdaten gibt es über
  `?resource=my_data`.

### Geändert
- **Neues Zeichen, neuer Icon-Satz.** Logo, Favicon und die PWA-Icons stammen jetzt aus einer
  überarbeiteten Vorlage: zwei Farben statt vier, der Haken sitzt in einem eigenen Kreis. Neu
  sind eigene **maskable**-Icons — bisher trugen `icon-192/512` die Kennzeichnung
  `any maskable`, weshalb Android das Zeichen beim runden Zuschnitt an den Rändern abschnitt.
  Das Apple-Touch-Icon ist nicht mehr das 192er-Icon, sondern eine eigene Datei mit weißem
  Grund, weil iOS keine Transparenz kennt. Das Favicon zeigt unter 48 px nur noch den
  Haken-Kreis; das vollständige Zeichen war dort nicht mehr lesbar. Die Check-in-PWA meldet
  zudem `#1F5FBF` als Themenfarbe statt des alten `#667eea` aus der ersten Entwurfspalette
- **Die Anmeldeseite trägt jetzt „Einsatz ist EhrenSache".** „Anwesenheit" beschrieb die
  Anwendung nicht mehr vollständig, seit sie auch Arbeitszeit erfasst; „Einsatz" deckt beide
  Erfassungsarten ab. Derselbe Claim steht in der README
- **Anmeldeseite: ruhige Fläche statt Zweifarb-Verlauf.** Der lineare Verlauf stellte die beiden
  frei einstellbaren Vereinsfarben unvermittelt nebeneinander — bei fremden Farbpaaren
  (Rot/Orange, Gelb/Anthrazit) wurde das unruhig bis grell. Jetzt trägt eine aus der Primärfarbe
  abgeleitete, abgedunkelte Fläche den Bildschirm, überlagert von zwei weichen Lichtern und einem
  feinen Punktraster gegen Streifenbildung; die Sekundärfarbe klingt nur noch als Schimmer an.
  Neue Tokens `--login-bg` und `--login-glow` in `variables.css`, per `color-mix` aus den
  eingestellten Farben abgeleitet, mit festem Rückfallwert für Browser ohne Unterstützung. Die
  Anmeldekarte bekommt gestaffelte Schatten und 16 px Radius, damit sie auf der Fläche aufliegt
  statt wie ein Ausschnitt zu wirken
- `private/demo/seed.php`: `--quiet` schweigt zusammen mit `--yes` vollständig. Zuvor gab auch
  ein stiller Lauf rund zwanzig Zeilen aus — bei einem stündlichen Cron-Job je nach
  Konfiguration eine Mail pro Stunde. Ohne `--yes` bleibt die Zielanzeige, weil danach nach
  `LOESCHEN` gefragt wird: Wer das tippen soll, muss sehen, was er löscht.

- **Installations- und Update-Assistent verlangen jetzt PHP 8.0.** Beide prüften bisher nur
  auf 7.4 — eine Version, die seit November 2022 keine Sicherheitsupdates mehr erhält und die
  weder README noch Projektdokumentation je als unterstützt genannt haben. Die Prüfzeile nennt
  zusätzlich die tatsächlich laufende Version, damit im Fehlerfall nicht erst im
  Hosting-Panel nachgesehen werden muss.

  **Folge für Bestandsinstallationen auf PHP 7.4:** Der Update-Assistent bricht in Schritt 1 ab,
  bis die PHP-Version im Hosting umgestellt ist. Die bestehende Installation läuft bis dahin
  unverändert weiter — blockiert ist nur der Weg auf eine neuere Version. Der Hinweistext im
  Assistenten sagt das jetzt auch.

- **Der Bericht sagt, worauf seine Ankunftszeiten beruhen.** `records.arrival_time` ist keine
  durchgehende Messung: Hakt jemand eine Anwesenheitsliste ab, ohne eine Uhrzeit einzutragen,
  setzt das System die **Startzeit des Termins** — der Eintrag ist damit konstruiert pünktlich.
  Diese Uhrzeit ununterschieden auf einen Nachweis zu drucken, hieße eine Messung zu behaupten,
  die nie stattgefunden hat. Die Terminliste trägt deshalb eine Spalte **Herkunft** mit drei
  Stufen, erklärt in den Fußnoten:

  | Wert | Bedeutung |
  |---|---|
  | `gemessen` | bei der Anmeldung an einer Station oder in der App aufgezeichnet |
  | `korrigiert` | auf Antrag geändert und genehmigt |
  | `nachgetragen` | nicht bei der Anmeldung erfasst — von Hand, eingelesen oder aus einem anderen Vorgang |

  `korrigiert` schlägt `gemessen`: Eine genehmigte Zeitkorrektur überschreibt die Ankunftszeit,
  lässt die Quelle aber unverändert. Ohne diese Vorrangregel trüge eine korrigierte Zeit weiter
  das Etikett der ursprünglichen Messung.

- **Berichtsausgabe an einer Stelle.** Die HTML-Ausgabe der Arbeitszeitberichte lag in
  `handlers/export.php` und konnte eine Tabelle plus einen Summenblock. Sie liegt jetzt als
  `renderReport()` in `helpers/report.php` und kennt beliebig viele Abschnitte — der
  Anwesenheitsbericht braucht einen je Gruppe. Die drei Arbeitszeitberichte sehen unverändert
  aus; das ist byteweise nachgewiesen.

- **Bildschirm und Papier rechnen dasselbe.** Die Aggregation der Statistik lag als Schleife
  mitten im Handler und war für nichts anderes benutzbar. Sie steht jetzt als
  `buildStatisticsResult()` daneben, und der Bericht benutzt sie. Zwei Rechnungen, die dasselbe
  behaupten, laufen bei der ersten Änderung auseinander.

- **`?resource=statistics` liefert zwei Felder mehr.** Je Mitglied `excused` — bisher musste
  jeder Verbraucher es aus drei anderen Zahlen selbst ausrechnen, zuletzt an zwei Stellen
  gleichzeitig —, je Gruppe `appointment_type_name`. Beides additiv, bestehende Aufrufer sind
  unberührt. Ohne `year`-Parameter trägt die Antwort jetzt `"year": 2026` als Zahl statt
  `"year": "2026"` als Zeichenkette.

### Behoben
- **Die Statistik wertete je Gruppe nur eine einzige Terminart aus (OI-48) — die Quoten ändern
  sich dadurch in jeder bestehenden Installation.** In welche Richtung, hängt davon ab, wie
  diszipliniert bisher bei den ignorierten Terminarten erfasst wurde: Ein Verein, der seine
  Zahlen über Jahre verfolgt, sollte das wissen, bevor er sich über einen Sprung wundert, statt
  einen Rechenfehler zu vermuten.

  Der Grund lag in `calculateGroupStatistics()`: `appointment_type_groups` ist eine M:N-Tabelle
  — eine Gruppe kann an mehreren Terminarten hängen —, aber die Funktion las mit `fetch()` nur
  eine einzige Zeile davon, **ohne `ORDER BY`**. Welche Terminart damit gewann, entschied die
  Datenbank, nicht die Fachlogik. Im Demo-Bestand blieben dadurch **24 Termine — knapp 40 Prozent
  aller erfassten Termine — unsichtbar** (Stand 2026-09-11: 47 von 71 gezählt).

  Jetzt werden alle Terminarten einer Gruppe ausgewertet, je Mitglied unter `by_type` einzeln
  ausgewiesen, und die Kopfzahlen sind entdoppelt: Erreicht ein Mitglied denselben Termin über
  zwei Gruppen, zählt er in `summary.total_appointments` einmal statt doppelt.

  Wie irreführend die alte Zahl war, zeigt ein Befund aus dem Demo-Bestand: Die bisherige
  „Anwesenheitsquote" eines Mitglieds stimmt auf die Nachkommastelle mit seiner neuen Quote für
  die Terminart „Gesamtprobe" überein. Es war also nie eine Gesamtquote — nur die Quote einer
  einzelnen Terminart unter falschem Namen.

  Die Check-in-PWA war von dem Fehler nicht separat betroffen und braucht auch keine eigene
  Änderung, um korrekt zu werden: Ihre Gruppenkacheln beruhen auf derselben Statistik-Ressource
  und zeigen ab sofort automatisch die vollständige Auswertung.

- **Die Navigation war im Querformat nicht bedienbar, sondern unsichtbar** (OI-53). Gemeldet
  war ein „zu kleines" Menü; gemessen wurde etwas anderes. Die Seitenleiste ist ein
  Flex-Container über die volle Fensterhöhe, in dem Kopf- und Fußbereich ihre Höhe behalten
  und allein die Navigationsliste nachgibt (`flex: 1`). Bei einem quer gehaltenen Telefon —
  rund 390 px hoch — beanspruchen Kopf (213 px), Reiter (33 px) und Fußbereich (145 px)
  bereits mehr als das ganze Fenster. Die Liste bekam **0 px**: Alle Einträge waren da, keiner
  war zu sehen.

  Dazu kam der Haltepunkt. Quer ist ein Telefon 844 bis 926 px breit und damit oberhalb der
  768 px, an denen die mobile Bedienung hing — der Menüknopf verschwand, die 250 px breite
  Leiste stand fest im Layout, und dieselbe Liste kollabierte dort auf 17 px. Entschieden hat
  das ohnehin nicht das Stylesheet, sondern ein Inline-Style aus `ui.js`, der die Fensterbreite
  selbst gegen 768 prüfte; die zugehörigen CSS-Regeln waren wirkungslos.

  Behoben an allen drei Stellen: Ein eigener Block `@media (max-height: 500px)` in
  `responsive.css` bringt Menüknopf und ausfahrbare Leiste ins flache Querformat, die Liste
  behält dort ihre Eintragshöhe (50 px Trefferfläche) und die Leiste scrollt als Ganzes;
  `ui.js` wertet über `matchMedia` dieselbe Bedingung aus wie das Stylesheet; und
  `.sidebar` rechnet mit `100dvh` statt `100vh`, damit die eingeblendete Adressleiste des
  Telefons die Leiste nicht unten abschneidet. Der Block `min-width: 1200px` trägt jetzt
  zusätzlich `min-height: 501px` — ohne das hätte er bei einem flach gezogenen Fenster gegen
  die neue Regel gewonnen und den Menüknopf wieder versteckt, während die Leiste bereits
  ausgefahren war. Das Tablet im Querformat ist nicht betroffen: Es misst quer 744 px Höhe
  und mehr und behält seine Leiste. Festgehalten in `tests/suites/responsive_nav.php`

- **`API.md` beschrieb `appearance` falsch.** Das Beispiel zeigte ein flaches Objekt mit
  `org_name` und `logo_url`; ausgeliefert wird seit Langem `{"settings": {…}}` mit anderen
  Schlüsselnamen. Gegen die laufende Installation geprüft und ersetzt.

- **Die README beschrieb einen Stand, den es nicht gibt.** Am schwersten wog das Versprechen
  „XSS-Schutz durch Content Security Policy" — ausgeliefert wird bewusst keine CSP (OI-17).
  Ebenfalls falsch: der Zwischenspeicher liege im `localStorage` (er liegt im Arbeitsspeicher
  und ist nach jedem Neuladen leer), vier API-Beispiele riefen `api.php&resource=` statt
  `?resource=` auf, das Rollensystem habe drei statt vier Rollen, und „~90 % Reduktion der
  API-Anfragen" war eine unbelegte Zahl. Ergänzt wurden die seit 1.2.0 vorhandene
  Arbeitszeiterfassung und die virtuelle Station, die beide bisher nirgends erwähnt waren.

- **`API.md` beschrieb auch die Statistik-Antwort falsch.** Dasselbe Muster, andere Stelle: Das
  dokumentierte Beispiel führte `attended`, `absent`, `attendance_rate` und `monthly_stats` auf;
  die tatsächliche Antwort trägt `summary` und `statistics`. Wer nach dieser Referenz baute,
  baute gegen etwas, das nie existiert hat. Das Beispiel entspricht jetzt der Wirklichkeit.

  Darin standen auch `late_count` und `avg_arrival_minutes` — die Pünktlichkeitsauswertung, die
  das Projekt an mehreren Stellen bewirbt und nirgends einlöst. Sie sind aus der Referenz
  entfernt, statt eine Zusage stehen zu lassen, die kein Code erfüllt; als offener Punkt ist
  die Metrik in `docs/OPEN-ITEMS.md` festgehalten.

### Intern
- `tests/run.php` meldet einen vorzeitigen Abbruch. Bisher lud es alle Suiten in **einem**
  Prozess und rief die Zusammenfassung erst am Ende — ein `exit()` in irgendeiner Suite
  beendete den Lauf mit Rückgabewert **0** und übersprang stillschweigend alle späteren
  Suiten. Von außen sah das wie ein Erfolg aus.
- `tests/suites/demo_mode.php` liest `public/api/api.php` und verlangt, dass jede dort
  geroutete Ressource in genau einer der drei Listen steht, und dass der Wächter vor dem
  ersten öffentlichen Endpunkt aufgerufen wird — geprüft über den Tokenstrom, nicht über eine
  Textsuche.
- `$_GET['resource']` wird auf eine Zeichenkette geprüft. `?resource[]=x` lieferte sonst ein
  Array, das die Typprüfung des Wächters mit einem Fatal Error zerlegt hätte.
- Der `demo`-Branch entfällt. Sein Stand liegt als Tag `demo-legacy`.

---

## [1.4.1] – 2026-09-09

### Sicherheit
- **Dashboard und Check-in-PWA liefen mit eingeschaltetem Debug-Modus aus.** `DEBUG` stand in
  `public/js/app.js` und `public/checkin/js/app.js` fest auf `true` — eine Konstante, die vor
  einer Veröffentlichung von Hand umzustellen war. Das ist seit 1.1.3 in **jeder**
  veröffentlichten Version unterblieben — 1.4.0 ist nicht der Anfang, nur das Ende; einzig
  1.0.0 wurde stumm ausgeliefert. Folge: die PWA schrieb bei jeder Anmeldung die
  vollständige Serverantwort in die Browserkonsole, einschließlich des Bearer-Tokens, mit
  dem sich das Gerät danach dauerhaft ausweist.

  Das Token verließ das Gerät dabei nicht — es stand in der Konsole des Browsers, in dem die
  Anmeldung stattfand. Wer die Entwicklerwerkzeuge dieses Geräts öffnen kann, konnte es
  jedoch im Klartext mitlesen: relevant vor allem bei Geräten, die sich mehrere Personen
  teilen, und bei Fernwartungssitzungen mit geteiltem Bildschirm. **Wer solche Geräte im
  Einsatz hat, sollte die betroffenen Token nach dem Update neu erzeugen** (Profil →
  „Token neu generieren"; für Geräte derselbe Weg in der Geräteverwaltung).

  Der Schalter wird jetzt nicht mehr gesetzt, sondern aus `location.hostname` abgeleitet:
  lokal laut, auf jeder echten Domain still. Damit gibt es nichts mehr umzustellen, was
  vergessen werden könnte. Die virtuelle Station ist bewusst enger gefasst als Dashboard und
  PWA — sie hängt als Kiosk dauerhaft im Vereinsnetz und bleibt auch unter privaten Adressen
  und `.local`-Namen stumm. Für den Bedarfsfall lässt sich die Ausgabe an jedem Gerät
  einzeln über `localStorage.setItem('es_debug', '1')` in der Konsole zuschalten.

### Intern
- Zwei Prüfungen in der Suite `assets` halten den Zustand fest: kein hart gesetztes `DEBUG`
  mehr, und keine ungeschützte `console.log`/`warn`/`debug` in den ausgelieferten Skripten.
  `console.error` bleibt erlaubt — eine Fehlermeldung soll auch produktiv sichtbar sein und
  trägt keine Sitzungsdaten. Eine dritte Prüfung hält die engere Regel der Station fest
- Die Migration `1.4.0 → 1.4.1` ändert nichts am Schema. Sie existiert, damit die Kette
  lückenlos bis `version.json` reicht und der Update-Wizard für eine 1.4.0-Installation einen
  Weg findet

---
## [1.4.0] – 2026-09-09

### Neu
- **Der Kalender der Terminverwaltung zeigt die Termine schon beim Überfahren.** Bisher öffnete
  erst ein Klick das Popup; das Überfahren zeigte nur einen nativen Browser-Tooltip —
  unformatiert und erst nach rund einer Sekunde. Jetzt erscheint dasselbe Popup nach 180
  Millisekunden. Ein per Klick geöffnetes bleibt stehen, ein überfahrenes verschwindet beim
  Verlassen; der Klick bleibt damit der Weg auf Geräten ohne Mauszeiger

### Geändert
- **`public/.htaccess` leitet jetzt selbst auf HTTPS um.** Der Block war bisher auskommentiert
  und musste von Hand aktiviert werden — was beim nächsten Update verloren ging, weil die Datei
  zum Paket gehört und überschrieben wird. Der sichere Zustand ist deshalb jetzt der
  Auslieferungszustand. **Nach dem Update gilt die Umleitung ohne weiteres Zutun**; wer sie
  nicht will, kommentiert den Block aus und muss das nach jedem Update wiederholen.
  Drei Ausnahmen verhindern eine Endlosschleife dort, wo `%{HTTPS}` trügt: TLS-Terminierung am
  Proxy (`X-Forwarded-Proto`), Port 443, und `localhost` für die lokale Entwicklung. Es ist
  dieselbe dreifache Prüfung, die `public/api/api.php` schon für das Secure-Flag der Session
  verwendet
- **`work_sessions.active_member` ist jetzt eine gespeicherte statt einer virtuellen Spalte.**
  Die Migration legt Spalte und Unique-Index neu an — MariaDB lehnt die Umstellung per `MODIFY`
  ab (Fehler 1907). Der Wert folgt vollständig aus `end_time` und `member_id` und entsteht beim
  Neuanlegen aus den vorhandenen Zeilen; verloren geht nichts. Grund ist der Verdacht aus OI-1,
  dass die indizierte virtuelle Spalte nach einer Crash-Recovery den AUTO_INCREMENT-Zähler der
  Tabelle kostet. **Bei sehr vielen Sitzungen schreibt der Schritt die Tabelle neu und dauert
  entsprechend**; der Update-Assistent weist ab 50 000 Zeilen darauf hin
- **Datum und Uhrzeit im Kalender-Popup sind formatiert.** Statt `2026-09-04` und `20:00:00`
  steht dort `Fr., 04.09.2026` und `20:00` — dasselbe Muster wie an den übrigen Stellen der
  Oberfläche. Seit das Popup schon beim Überfahren erscheint, fiel die Rohform ständig auf
- **Der Anwesenheits-Export führt den Termin jetzt eindeutig.** Neu sind die Spalten
  `appointment_start_time` und `appointment_type`; zusammen mit `appointment_date` bilden sie
  den Schlüssel, den die Anwendung ohnehin verwendet — beim Anlegen gilt ein Termin *dieser
  Art* im Toleranzfenster als Konflikt, zwei verschiedene Arten am selben Abend sind erlaubt.
  Der Reimport ordnet damit exakt zu, statt über zeitliche Nähe zu raten und dabei Probe und
  Vorstandssitzung verwechseln zu können. Fehlen die Spalten — ältere Dateien, Fremdsysteme —,
  greift unverändert die bisherige Suche

### Hinzugefügt
- **Der Anwesenheits-Import kann fehlende Termine anlegen**, auf ausdrückliche Anforderung
  (`create_missing_appointments`). Verlangt denselben vollständigen Schlüssel und legt nichts
  auf Verdacht an; die Antwort nennt unter `appointments_created`, wie viele entstanden sind.
  Standardmäßig aus, damit ein Tippfehler im Datum keine Karteileiche erzeugt. Wer Termine
  aus bloßen Ankunftszeiten *rekonstruieren* will, nutzt weiterhin `extract_appointments` —
  das schlägt vor, ohne zu schreiben
- Neue Testsuite `export_import`: prüft die Kopfzeilen der drei Exporte gegen die
  Pflichtspalten des Imports, den Terminschlüssel auf Vorhandensein **und** Inhalt, und hält
  die Arbeitsteilung fest, dass `extract_appointments` nicht schreibt
- **Arbeitszeit in der Statistik der Check-in-PWA.** Der Statistik-Tab zeigt für Mitglieder,
  die Zeiten erfassen dürfen, die bestätigte Jahressumme, eine Aufschlüsselung nach Tätigkeit
  und eine Fußnote über eingereichte und abgelehnte Einträge. Die Summe stammt aus derselben
  Auswertung wie der Verwendungsnachweis (`statistics?include=worktime`); nur bestätigte und
  beendete Sitzungen zählen. Ohne die Fußnote läse sich eine „0:00 h" nach einem frischen
  Nachtrag als Fehler. Server, Schema und API bleiben unverändert.
- **Arbeitszeit aus der PWA korrigieren und nachtragen.** Eigene abgeschlossene Sitzungen
  lassen sich über den Verlauf korrigieren, vergessene über den Arbeitszeit-Tab nachtragen.
  Beides geht erneut in die Freigabe. **Eine Zeitkorrektur nimmt dem Eintrag den Ortsnachweis
  für die verschobene Zeit** — bisher behielt eine um Stunden zurückdatierte Sitzung das
  Etikett „stundenbelegt", obwohl für die zusätzliche Zeit nichts belegt war. Das gilt für alle
  Rollen und wirkt sich auf Statistik, Export und Verwendungsnachweis aus.

### Behoben
- **Eine Installation im Stand 1.0.0 ließ sich über den Update-Assistenten nicht
  aktualisieren.** Schritt 1 brach mit „Die installierte Datenbankversion konnte nicht
  bestimmt werden" ab — unabhängig vom Zielstand, und seit es den Assistenten gibt. Der Grund:
  Er übergibt der Versionserkennung den Präfix aus der Konfiguration, und eine 1.0.0-`config.php`
  kennt das Feld `$prefix` noch gar nicht. Die Prüfung lautete damit
  `tableExists('users') && !tableExists('users')` und hob sich selbst auf. Wer es versucht hat,
  hatte Grund, seine Datenbank zu verdächtigen statt der Software. Der Fall steht jetzt als
  `UPD-5a` in `tests/db/verify_migration_chain.php` — mit dem echten Schema aus dem Tag
  `v1.0.0` statt einer nachgebauten Ausgangslage
- **Der Installer stempelte eine geratene Version in die Datenbank.** Fehlte `version.json`,
  trug er fest `1.1.3` in `schema_version` ein. Eine frische Installation hätte sich damit als
  veraltet ausgegeben, und der Update-Assistent wäre später über ein längst aktuelles Schema
  gelaufen. Jetzt bricht die Installation mit klarer Meldung ab: Ein unvollständiges Paket soll
  auffallen. Der Kopf des Installers **nennt die Version außerdem sichtbar**, wie der
  Update-Assistent es schon tat
- **„Teilbelegt" gilt jetzt für beide Grenzen einer Sitzung, nicht nur für den Start.** Die
  Leiter des Nachweisgrades kannte eine Stufe für „nur der Start ist ortsbelegt", aber keine
  für „nur das Ende ist ortsbelegt" — letztere fiel bis „unbelegt" durch. Eine Sitzung mit
  verschobenem Beginn galt damit als gänzlich unbelegt, obwohl ihr Ende weiter belegt war.
  Tragbar war das, solange Ortsnachweise nur vom Timer kamen: Wer stoppt, hat vorher
  gestartet. Seit eine Zeitkorrektur den Nachweis der geänderten Zeit fallen lässt, ist der
  umgekehrte Fall alltäglich. **Die Änderung wirkt rückwirkend:** Bestehende Sitzungen mit
  belegtem Ende und unbelegtem Start rutschen von „unbelegt" auf „teilbelegt" — auch in
  abgeschlossenen Jahren. Ein neu erzeugter Verwendungsnachweis weicht dort von einem früher
  eingereichten ab
- **Verlauf und Anwesenheitsliste der Check-in-PWA rollten in einem eigenen Kasten
  innerhalb einer Seite, die selbst rollt.** Beide trugen die feste Obergrenze
  `calc(100vh - 320px)`; die 320 Pixel beschrieben eine Kopfzone, die je nach Fensterbreite
  umbricht und tatsächlich 377 bis 453 Pixel hoch ist. Der Kasten ragte damit aus dem Fenster,
  und wer über ihm wischte, bewegte ihn statt der Seite — es sah aus, als höre die Liste dort
  auf. Im Verlauf waren auf einem Handy 3 von 20 geladenen Einträgen ohne Geste sichtbar.
  Beide Listen wachsen jetzt mit ihrem Inhalt; eine einzige Geste erreicht alles
- **Der Knopf „Zeit nachtragen" war auf der weißen Karte kaum zu sehen.** `.action-button`
  setzt `border: none`, die Variante `secondary` überschrieb nur den Hintergrund — ihr
  Hover-Zustand setzte seit jeher ein `border-color`, das ins Leere lief. Alle fünf sekundären
  Knöpfe der PWA sind jetzt Umriss-Knöpfe in der Hausfarbe
- **Der Knopf „Korrigieren" im Verlauf steht rechts oben**, an derselben Stelle und in
  derselben Form wie der Löschen-Knopf eines Antrags — blau statt rot, weil Korrigieren nichts
  zerstört. Zuvor klebte er am Datum
- **Ein Anwesenheitsantrag heißt im Verlauf der PWA nicht mehr „Zeitkorrektur".** Das Wort
  meinte dort die Ankunftszeit und war neben den Arbeitszeit-Einträgen derselben Liste mit
  einer Korrektur der *Arbeitszeit* zu verwechseln. Ein Antrag liest sich jetzt als „Antrag
  wartet auf Freigabe", eine Entschuldigung behält ihr eindeutiges Wort. Das Dashboard nennt
  die Antragsart weiterhin „Zeitkorrektur" — die PWA sagt weniger, nicht etwas anderes
- **Die Zeiterfassung heilt einen verlorenen AUTO_INCREMENT-Zähler selbst.** Nach einer
  InnoDB-Crash-Recovery las sich der Zähler von `work_sessions` zweimal als `0`; jeder Versuch,
  eine Sitzung anzulegen, endete mit `1467 Failed to read auto-increment value from storage
  engine` und HTTP 500. Ein Verein ohne Datenbankkenntnisse kann das nicht beheben. Der Handler
  erkennt jetzt genau diesen Fehler, setzt den Zähler auf `MAX + 1` und wiederholt den
  Schreibvorgang einmal. **Der Eingriff wird laut protokolliert** — er behandelt ein Symptom,
  dessen Ursache außerhalb der Anwendung liegt, und soll künftige Diagnosen nicht erschweren.
  Siehe OI-1
- **Das Kalender-Popup lief am Fensterrand aus dem Bild.** Es wurde ohne Rücksicht auf die
  Fenstergröße positioniert; in der rechten Spalte und in der letzten Zeile war es teilweise
  unerreichbar. Es klappt jetzt um. Beim Klick fiel das selten auf, beim Überfahren ständig
- **Datum und Uhrzeit in der Terminliste standen in normaler Textgröße.** Ein fehlendes Wort im
  Markup (`<style=…>` statt `<small style=…>`) erzeugte ein unbekanntes Element, die
  Kleinschrift blieb wirkungslos

### Intern
- **Demo-Datengenerator** (`private/demo/`): Ein CLI-Skript füllt eine Datenbank reproduzierbar
  mit einem fiktiven Verein — als Bildmaterial für die Werbeseite und als Reset-Bestand der
  öffentlichen Demo, deren bisheriges SQL-Skript seit 1.1.0 nicht mehr lauffähig war. Getrennt
  in einen reinen Teil (`plan.php`, 99 Tests ohne Datenbank) und eine Schreibschicht
  (`seed.php`). Über `export-ignore` nicht im ZIP-Download enthalten
- `tests/suites/station_api.php` sammelte über Läufe hinweg eine Sperre an: Der Test mit
  falscher PIN schickte eine **feste** unbekannte Mitgliedsnummer, und die Stationssperre zählt
  Fehlversuche auch für unbekannte Nummern. Ab dem sechsten Lauf binnen 15 Minuten antwortete
  der Server `423` statt `401`. Die Nummer trägt jetzt ein `uniqid()`
- `tests/suites/worktime_api.php`: Zwei Tests setzten einen freien Timer-Zustand voraus, statt
  ihn herzustellen. Neue Testsuiten `demo_seed_unit`, `demo_seed_cli` und die Einzelprüfung
  `tests/db/verify_autoinc_repair.php`

---

## [1.3.1] – 2026-09-07

### Behoben
- **CSV-Export von Mitgliedern, Terminen und Anwesenheiten war unbenutzbar.** Das Dashboard
  schickte bei diesen drei Downloads den Header `Authorization: Bearer null` mit — es legt
  gar keinen API-Token ab, `getAuthHeaders()` baute den Header aber unbedingt. Ein solcher
  Header verdrängt in `api.php` die Session (`if (!$apiToken) session_start()`), läuft in die
  Token-Prüfung und endet mit `401`, obwohl der Nutzer angemeldet ist. Der Header entsteht
  jetzt nur noch, wenn tatsächlich ein Token vorliegt.

  Der Fehler lag seit der Einführung des Exports im Code, blieb aber vier Monate folgenlos,
  weil Apache den `Authorization`-Header verschluckte. Sichtbar wurde er erst, als dieser
  Header für die Token-Authentifizierung der PWA durchgereicht wurde — ein berechtigter Fix,
  der einen schlafenden Fehler geweckt hat. Betroffen waren ausschließlich diese drei
  Exporte; der Import und alle übrigen Aufrufe laufen über andere Wege. Siehe OI-24.
- **Der Termin-Export lud Fehlermeldungen als CSV-Datei herunter.** Ihm fehlte die Prüfung
  auf `response.ok`, sodass der Fehlerkörper zum Blob wurde und als `.csv` mit JSON darin
  auf der Platte landete.
- **Exportierte CSV-Dateien ließen sich nicht wieder importieren.** Der Termin-Export
  schrieb die Spalte `type`, der Import verlangt `type_name`; beim Anwesenheits-Export hieß
  die Spalte `arrival_time` statt `arrival_date_time`. Beide Dateien wurden mit „missing
  required columns" abgewiesen, bevor eine Zeile gelesen war. Der Export nutzt jetzt die
  Namen des Imports; der Import akzeptiert die alten weiter, damit archivierte Dateien
  einlesbar bleiben. Mitglieder-Exporte waren nie betroffen. Siehe OI-24
- **Mitgliedsfilter der Zeiterfassung war beim ersten Öffnen leer.** Die Auswahl wurde aus
  dem Mitglieder-Cache aufgebaut, den der Bereichswechsel erst 500 ms später im Hintergrund
  füllt. Filterleiste und Nachtrags-Dialog laden die Liste jetzt selbst (`loadMembers()`)
- **Check-in-PWA zeigte Administratoren und Managern im Verlauf die Arbeitszeiten aller
  Mitglieder.** Der Abruf ging ohne `member_id` an `work_sessions`; ohne diese Eingrenzung
  antwortet die Ressource für beide Rollen absichtlich ungefiltert (so gewollt fürs
  Dashboard). Der Verlauf grenzt jetzt auf das angemeldete Mitglied ein — die
  Gesamtübersicht bleibt dem Dashboard vorbehalten
- **Check-in-PWA behielt nach der Abmeldung die Ansichten des vorigen Mitglieds.** Verlauf,
  Statistik, Anwesenheitsliste, Auswahlfelder und der zuletzt geöffnete Tab standen unverändert
  weiter, bis ein Reload dazwischenkam. Die Abmeldung räumt diesen Zustand jetzt ab
- **Check-in-PWA hängte bei jeder Anmeldung dieselben Ereignisse erneut an.** Nach einem Zyklus
  Abmelden → Anmelden schickte ein Klick auf „Start" zwei Anfragen, ein Klick auf ein Jahr
  sprang zwei Jahre weit, und ein Tab-Wechsel lud seine Daten doppelt. Neues `bindOnce()`
  bindet je Element und Ereignisart nur einmal — dieselbe Sperre, die
  `initAttendanceList()` schon von Hand hatte

- **Kiosk: Restlaufzeit-Balken des TOTP-Codes begann nach einem Reload immer voll und blieb
  nach dem nächsten Codewechsel grau.** Die Leiste wurde in zwei Schritten gesetzt (Startbreite,
  dann per `requestAnimationFrame` das Ziel 0 %), doch der Browser fasst beide zu einer
  Stilberechnung zusammen — rAF-Callbacks laufen vor dem Style-Recalc desselben Frames. Die
  Transition startete deshalb vom vorigen Wert: nach dem Laden von 100 %, nach einem
  abgelaufenen Code von 0 % nach 0 %, also gar nicht. Nur ein Klick (Stempeln/Abbrechen)
  erzwang zufällig einen Flush dazwischen. Jetzt erzwingt `renderBar()` den Reflow selbst.

### Intern
- Neue Testsuite `worktime_frontend` (statische Gegenproben am Zeiterfassungs-Frontend) und
  ein API-Test, der die Eingrenzung per `member_id` festhält
- `initAttendanceList()` nutzt `bindOnce()` statt siebenmal `dataset.listenerAdded` von Hand;
  das Speichern des Termindialogs steht als `submitAppointmentForm()` daneben
- Testplan: Abschnitt 21 zu Sitzungswechsel in der PWA und Mitgliedsfilter

---

## [1.3.0] – 2026-09-07

### Neu
- **Virtuelle Station (Kiosk).** Neuer Gerätetyp `kiosk`: ein Tablet zeigt den rotierenden
  Stations-Code und nimmt Stempel per Mitgliedsnummer + PIN entgegen — Anwesenheit und
  Arbeitszeit (Start, Pause, Ende). Eigene PWA unter `public/station/`, eigene Ressource
  `station`. Das TOTP-Secret verlässt den Server nicht; der Kiosk holt nur den gültigen Code
- **Stations-PIN.** `members.pin_hash` (nur Hash). Mitglieder setzen die PIN im Profil
  (`change_pin`), Verwalter im Mitglieds-Modal. Regeln: 4–8 Ziffern, keine Einheitsziffern,
  keine Zahlenfolge. Sperre nach 5 Fehlversuchen je Mitgliedsnummer (auch unbekannte) und
  30 je Station, jeweils 15 Minuten; eine neue PIN hebt die Mitgliedssperre auf.
  Einstellungen `station_pin_enabled`, `station_pin_min_length`
- Neue Quellen `station_pin` (Anwesenheit) und `station` (Arbeitszeit), in der Oberfläche als
  „Station (PIN)" gekennzeichnet. Der Kiosk-Name gilt als Ortsnachweis an Start und Ende
- `GET users&user_type=device&device_type=` filtert Geräte; `is_active` wird beim Anlegen
  eines Geräts berücksichtigt
- Selbstauskunft (`my_data`) nennt `has_pin` und `pin_updated_at`, auch im CSV
- Testsuiten `station_unit` (ohne Datenbank, u. a. Sperrlogik gegen SQLite) und `station_api`

### Geändert
- Ein Geräte-Token vom Typ Kiosk darf ausschließlich `station` (und `version`) aufrufen
- **Eine vom Token erzeugte PHP-Session ist ohne den Token nicht mehr nutzbar (401).**
  Der Token-Zweig legte bislang eine vollwertige Session an, deren Cookie allein genügte
- Beim Wechsel des Gerätetyps wird das gespeicherte TOTP-Secret verworfen; `auth_device`
  und `kiosk` speichern nie ein Secret aus dem Request; ein Secret muss Base32 (16–64
  Zeichen) sein; eine `totp_location` kann ihr Secret nicht löschen
- Die Notizpflicht der Zeiterfassung gilt am Kiosk nicht (keine Tastatur für Fließtext)
- `auto_checkin`: Terminsuche und Eintrag in `findCheckinAppointment()` und
  `writeCheckinRecord()` herausgelöst. Ein bestehender Eintrag mit Status `excused` wird
  durch einen Stempel zu `present`; `record_id`, `member_id`, `appointment_id` sind
  JSON-Zahlen; `arrival_time` wird normalisiert gespeichert
- `member_number` wird beim Speichern getrimmt; „0" ist eine gültige Nummer
- Migration 1.2.5 → 1.3.0 meldet doppelte Mitgliedsnummern als Warnung, sichert alle
  Spaltenänderungen ab und erzeugt die View `v_users_extended` neu

### Behoben
- **`GET member_groups&id=` lieferte `m.*` ohne Rollenprüfung** und damit seit der
  Migration auch den PIN-Hash an jede angemeldete Rolle. Jetzt feste Spaltenlisten je Rolle
- `login()` löscht `auth_type` aus einer wiederverwendeten Session
- Geräte-Modal: `toggleDeviceTypeFields()` setzte `required` am Secret-Feld nicht zurück

---

## [1.2.5] – 2026-09-04

### Geändert
- **Die DSGVO-Bereinigung kennt drei Löschfristen statt einer.** Getrennt einstellbar für
  Anwesenheiten und Ausnahmen (`cleanup_years_records`), für Arbeitszeiten samt ihrer
  Änderungshistorie (`cleanup_years_worktime`) und für verwaiste Einträge der
  Änderungshistorie (`cleanup_years_audit`). Alle Schritte laufen in einer Transaktion
- Der Schlüssel `dsgvo-cleanup-years` heißt jetzt `cleanup_years_records` — die Migration
  übernimmt den eingestellten Wert

### Neu
- **`cleanup` löscht Arbeitszeiten und ihre Änderungshistorie.** Bis 1.2.4 kannte der
  Endpunkt nur `records` und `exceptions`; die Frist aus `DATENSCHUTZ.md` 10.4 musste jeder
  Betreiber selbst per SQL durchsetzen
- **Verwaiste Einträge der Änderungshistorie werden anonymisiert, nicht gelöscht.** `changes`
  und `changed_by` fallen weg, der Eintrag bleibt mit Zeitpunkt und Art der Änderung stehen.
  Die Spur belegt weiter, dass etwas geschah — ohne Personenbezug
- `cleanup` ist erstmals in `API.md` dokumentiert
- Testsuiten `cleanup_unit` und `cleanup_api` sowie `tests/db/verify_cleanup_retention.php`

### Behoben
- **`cleanup` nahm jede Frist an, auch `0`.** Der Stichtag war dann der heutige Tag, und der
  Aufruf löschte den gesamten Bestand an Anwesenheiten und Ausnahmen. Die Untergrenze stand
  nur als `min="1"` im Formular und wirkte bei einem direkten API-Aufruf nicht. Jede Frist
  muss jetzt eine ganze Zahl ab 1 sein, geprüft vor dem ersten `DELETE`
- Laufende Sitzungen (`end_time IS NULL`) fallen nicht mehr in die Löschfrist. Eine seit
  Jahren offene Sitzung ist ein Fehlerfall, kein Löschfall
- **Der Update-Wizard zeigte in Schritt 3 eine leere Seite.** Die Schleife über die
  Migrationskette lief mit `foreach ($chain as $step)` und überschrieb damit die Nummer des
  Wizard-Schritts. Danach traf keine der Bedingungen `$step == 1|2|3` mehr, und weder
  Protokoll noch Fehlermeldung wurden gerendert — obwohl die Migration sauber durchlief.
  Da der Wizard sich im selben Durchgang per `.htaccess` aussperrt, war das Ergebnis
  anschließend auch nicht mehr erreichbar. Der Fehler betraf jedes Update mit mindestens
  einem Migrationsschritt
- Der Wizard überschrieb beim Sperren die Anleitung zum Wiederöffnen in
  `public/update/.htaccess`. Nach dem ersten Update stand nirgends mehr, wie man den
  Assistenten für das nächste erreichbar macht
- **Die Zugriffssperren von Installer und Update-Assistent nutzten reine Apache-2.2-Syntax**
  (`Order Deny,Allow` / `Deny from all`). Auf einem Apache 2.4 ohne `mod_access_compat`
  beantwortet der Server das mit HTTP 500 statt 403 — gesperrt bleibt das Verzeichnis, es
  sieht aber nach einem Defekt aus. Beide Dateien und beide erzeugenden Skripte tragen jetzt
  beide Syntaxen, je in einem `<IfModule>`-Wächter
- **Der Installer wurde mit der Sperre des `abgeschlossenen` Zustands ausgeliefert.** Die
  Datei im Repository trug den Text, den der Installer nach seinem Lauf schreibt — wer klonte
  oder das Paket lud, bekam an Schritt 4 der Anleitung ein `403 Forbidden` und eine Datei,
  die ihm sagte, er sei fertig. Die Sperre bleibt (ein hochgeladener, noch nicht eingerichteter
  Webspace soll den Installer nicht offen zeigen); der Text benennt jetzt den
  Auslieferungszustand, und die README ergänzt den Freischaltschritt — wortgleich zum
  Update-Ablauf
- Die `.gitignore` enthielt seit jeher eine wirkungslose Regel `install/.htaccess`: falscher
  Pfad (nicht `public/install/`) und die Datei ist getrackt, wo `.gitignore` ohnehin nicht
  greift. Entfernt, damit niemand annimmt, hier wirke etwas

### Warum
Die Änderungshistorie überlebt das Löschen einer Arbeitszeit absichtlich — sonst wäre
ausgerechnet die Löschung nicht dokumentiert. Sie enthält damit personenbezogene Daten, die
den eigentlichen Datensatz überdauern, und braucht eine eigene Frist. Sie am Ende ganz zu
löschen nähme ihr allerdings den Zweck; deshalb die Anonymisierung.

Die Bereinigung läuft weiterhin nicht von selbst. Ein unbeaufsichtigt löschender Job ohne
Sicherung wäre die schlechtere Variante — und einen Scheduler hat das Projekt bewusst nicht.

---

## [1.2.4] – 2026-09-03

### Geändert
- **Die automatische Terminerzeugung beim Check-in ist abschaltbar.** Findet ein Check-in
  keinen passenden Termin, entscheidet `checkin_auto_create_appointment`, ob einer angelegt
  oder der Check-in mit einem Hinweis abgelehnt wird. Die Einstellung gilt für alle
  Check-in-Wege — PWA, IoT-Station und API
- **Bestandsinstallationen starten auf „an", Neuinstallationen auf „aus".** Ein Update ändert
  damit nichts am laufenden Betrieb; wer neu anfängt, entscheidet bewusst
- **Das Zeitfenster der Terminzuordnung steht in den Einstellungen**
  (`checkin_tolerance_hours`) statt in `config.php`. Die Migration übernimmt den bisherigen
  Wert der Konstante `AUTO_CHECKIN_TOLERANCE_HOURS`; die Konstante bleibt als Rückfall
  bestehen. Der Wert gilt jetzt auch für die Dublettenprüfung beim Anlegen von Terminen und
  für die Terminauswahl in der PWA, wo bis 1.2.3 eine abweichende Zahl stand

### Neu
- **Terminauswahl beim Check-in in der PWA.** Ein optionales Feld über dem Scan-Knopf bietet
  die Termine des Tages an. Ohne Auswahl sucht der Server wie bisher
- **Automatisch erzeugte Termine sind markiert** (`appointments.is_auto_created`), tragen in
  der Terminverwaltung ein Badge und lassen sich dort filtern. Die Migration markiert den
  Altbestand und nennt seine Anzahl im Protokoll

### Behoben
- Ein vom Client geschickter Termin wird serverseitig gegen Tag, Gruppenzugehörigkeit **und
  Zeitfenster** geprüft. Ohne diese Prüfungen ließe sich über den Check-in-Endpunkt rückwirkend
  Anwesenheit behaupten — die Tagesgrenze allein erlaubte einen Check-in zu jeder Uhrzeit
  desselben Tages, ein zeitlich weit entfernter Termin wurde ebenso angenommen wie ein naher

### Warum
Bis 1.2.3 legte ein Check-in ohne passenden Termin unbemerkt einen neuen an — Standard-
Terminart, Zeit auf fünf Minuten gerundet. `statistics.php` zählt jeden Termin einer Terminart
bei jedem aktiven Mitglied der verknüpften Gruppen als Solltermin; ein Fehlscan senkte damit
die Quote aller anderen. Strukturell derselbe Fall, der in 1.2.3 zur Regel „kein Weg der
Zeiterfassung erzeugt Anwesenheit" geführt hat.

**Automatisch erzeugte Termine zählen weiterhin voll in die Anwesenheitsquote.** Wer die
Automatik eingeschaltet lässt, sollte den neuen Filter regelmäßig durchsehen — siehe OI-20 in
`docs/OPEN-ITEMS.md`.

---

## [1.2.3] – 2026-09-03

### Geändert
- **Der Start der Zeiterfassung erzeugt keinen Anwesenheitseintrag mehr.** Bisher legte ein
  Timer-Start mit Terminbezug einen Check-in an, sofern der Termin am selben Tag lag.
  Damit gilt jetzt für alle drei Erfassungswege derselbe Satz: Kein Weg der Zeiterfassung
  erzeugt Anwesenheit. Wer beides festhalten will, tut beides — in der PWA liegen die Wege
  nebeneinander
- **Die PWA bietet alle Termine des Jahres an**, nicht mehr nur die des heutigen Tages.
  Vorbereitung findet vor der Veranstaltung statt, Nachbereitung danach; genau diese Stunden
  zeigt der Bericht „nach Termin", und genau sie ließen sich bisher nicht zuordnen
- Terminlisten sind nach zeitlicher Nähe sortiert — in der PWA zu heute, im Nachtrag-Dialog
  zum eingetragenen Datum

### Neu
- **Tätigkeitsarten lassen sich mit Terminarten verknüpfen.** „Bühnenaufbau" bietet dann nur
  noch Konzerte an, nicht jede Probe des Jahres. Ohne Verknüpfung stehen weiterhin alle
  Termine zur Wahl — die Migration legt deshalb keine einzige Zuordnung an, und wer die
  Eingrenzung nicht nutzt, merkt nicht, dass es sie gibt

### Warum
Die Anwesenheitsauswertung liest `records` ohne Rücksicht auf `checkin_source`. Ein vom Timer
erzeugter Eintrag zählte damit voll in die Anwesenheitsquote und — wegen `arrival_time = NOW()`
— auch in die Pünktlichkeit. Wer um 08:00 die Bühne für das Konzert um 19:00 aufbaute, galt
als anwesend und als elf Stunden zu früh. Der Datumsschutz sollte das verhindern, wehrte aber
nur den Vortag ab und ließ den Regelfall durch: Am Veranstaltungstag wird gearbeitet.

### Hinweis für bestehende Installationen
Anwesenheitseinträge, die vor dem Update aus der Zeiterfassung entstanden sind
(`checkin_source = 'timer'`), **bleiben erhalten** und zählen weiterhin in Anwesenheit und
Pünktlichkeit. Ein Teil davon ist korrekt — das Mitglied war tatsächlich da —, und welcher,
lässt sich nachträglich nicht entscheiden. Das Update-Protokoll nennt ihre Anzahl.

---

## [1.2.2] – 2026-09-03

### Neu
- **Zeitraum für Arbeitszeitberichte**: Alle drei Auswertungen nehmen `from` und `to` als
  Datum entgegen, nicht mehr nur ein Kalenderjahr. Damit sind Monats-, Quartals- und
  Förderzeiträume möglich; das Vereinsjahr von September bis Juni ebenso. `?year=` bleibt
  gültig und liefert unverändert das bisherige Ergebnis
- **Druckansicht**: `&format=html` liefert die Berichte als druckbare Seite mit Vereinslogo,
  Zeitraum, Summen und einer Fußnote, die Zuordnungsregel und Nachweisgrade erklärt. Das PDF
  entsteht über den Druckdialog des Browsers — ohne zusätzliche Bibliothek
- **Berichtsdialog** in der Zeiterfassung mit Schnellwahl für „Dieser Monat", „Letzter Monat"
  und „Laufendes Jahr". Er ersetzt die beiden bisherigen Export-Knöpfe und macht die Auswertung
  nach Termin erstmals über die Oberfläche erreichbar
- `public/css/print.css` — das Projekt hatte bisher kein Print-Stylesheet
- **Terminfeld beim Nachtragen von Zeiten** im Dashboard. Damit füllt sich die Spalte „Termin"
  auch für Einträge, die nicht über die PWA entstanden sind — und der Bericht „nach Termin"
  beantwortet erstmals vollständig, was eine Veranstaltung an Arbeit gekostet hat.
  Die Zuordnung erzeugt **keinen** Anwesenheitseintrag: Arbeit für einen Termin ist keine
  Anwesenheit bei ihm, und ein Nachtrag ist bis zur Freigabe eine ungeprüfte Behauptung. Den
  Check-in erzeugt weiterhin allein der Timer-Start

### Geändert
- Dateinamen der Exporte tragen den Zeitraum: `stundennachweis_2026-01.csv` statt
  `stundennachweis_2026.csv`. Ohne das ist ein gespeichertes Monats-CSV von einem Jahres-CSV
  nicht zu unterscheiden
- Die Summenzeile der CSV nennt den Zeitraum, über den sie gebildet wurde
- Der Zeitraumvergleich nutzt `>=` und `< Ende + 1 Tag` statt `YEAR(start_time)`. Das ist
  indextauglich und verliert keine Sitzung mehr, die am letzten Tag nach Mitternacht beginnt

### Behoben
- Die Korrektur einer Arbeitszeitsitzung verarbeitete `appointment_id` nicht. Ein über die API
  mitgesendeter Terminbezug wurde beim Bearbeiten stillschweigend verworfen; ein einmal
  gesetzter Termin ließ sich weder ändern noch entfernen

### Sicherheit
- Jeder Wert der Druckansicht wird maskiert. Notizen und Ortsnamen stammen aus der PWA, also
  aus Rollen unterhalb von `admin`; ohne Maskierung wäre der Bericht ein gespeichertes XSS in
  genau der Ansicht, die ein Administrator zum Prüfen öffnet. Die Berichtsseite enthält
  keinerlei JavaScript

### Hinweis
- Sitzungen zählen zu dem Zeitraum, in dem sie **begonnen** haben. Eine Sitzung über
  Mitternacht erscheint vollständig im Monat ihres Beginns; die Summe über zwölf Monate
  entspricht deshalb der Jahressumme. Die Regel steht auf jedem Bericht

---

## [1.2.1] – 2026-09-02

### Neu
- **Gruppenbindung der Tätigkeitsarten**: Eine Tätigkeitsart lässt sich Mitgliedergruppen
  zuordnen (`activity_type_groups`), analog zu den Terminarten. Nur Mitglieder dieser Gruppen
  sehen und erfassen sie — geprüft wird auch serverseitig beim Start und beim Selbst-Nachtrag,
  nicht nur in der Anzeige
- **Erfassen-Tab in der PWA**: Check-in und Zeiterfassung sind ein Tab. Stehen beide Absichten
  offen, erscheint zuerst eine Auswahl; wer nur eine hat, landet direkt beim Werkzeug
- **Laufende Sitzung über allen Tabs sichtbar**: Eine schmale Leiste zeigt Tätigkeit und
  laufende Zeit und führt auf Tippen zur Sitzung zurück
- **Zusammengeführter Verlauf**: Anwesenheiten, Anträge und Arbeitszeiten in einer Zeitachse

### Geändert
- Tätigkeitsarten sind nur noch für Mitglieder der zugeordneten Gruppen erfassbar. Die Migration
  ordnet den Bestand **allen** Gruppen zu — es ändert sich also nichts, bis ein Administrator die
  Zuordnung pflegt
- Die Liste „Erfasste Zeiten" in der Zeiterfassung ist entfallen; der Verlauf führt sie mit
- Fehlermeldungen der PWA benennen die Ursache, statt sie durch einen Statustext zu ersetzen
- Antrag und Arbeitszeit verwenden im Verlauf denselben Wortlaut für die Freigabe

### Behoben
- Ein Scan für den Check-in konnte versehentlich eine Arbeitszeitsitzung starten: Die Umleitung
  des nächsten Codes war unsichtbar, ohne Zeitlimit und überlebte den Tabwechsel. Der Zweck
  eines Scans folgt jetzt aus der sichtbaren Ansicht
- Der Start einer nachweispflichtigen Tätigkeit führte in eine Sackgasse — kein Abbruch, keine
  manuelle Eingabe
- Die Terminauswahl der Zeiterfassung blieb leer, wenn zuvor nicht der Antragsdialog geöffnet
  worden war; das Tagesdatum wurde zudem aus UTC gebildet und sprang abends auf den Folgetag
- Anwesenheitseinträge aus dem Timer zeigten im Dashboard keine Quelle
- Bei abgeschalteter Zeiterfassung meldete das Dashboard bei jedem Neuladen einen Fehler
- `id="scannerContainer"` existierte zweimal in der PWA

---

## [1.2.0] – 2026-09-01

### Neu
- **Zeiterfassung** für ehrenamtliche Arbeit (standardmäßig deaktiviert, siehe Einstellung `worktime_enabled`)
  - Live-Timer in der PWA mit Start, Pause und Stopp
  - Nachträgliche Erfassung über ein Formular, mit Freigabe durch Manager
  - Tätigkeitsarten als Stammdaten (`activity_types`)
  - Optionaler Terminbezug: Der Timer-Start erzeugt den Anwesenheits-Eintrag mit
  - Auditspur aller Änderungen (`work_session_log`)
- **Migrationskette**: Der Update-Wizard führt beliebig viele aufeinanderfolgende
  Migrationen aus, statt fest verdrahtet genau eine. Neue Schritte werden in
  `private/migrations/manifest.php` deklariert
- **Schema-Versionierung bei Neuinstallation**: Der Installer stempelt die Version
  aus `version.json`, sodass der Update-Wizard den Ausgangsstand kennt
- **Testharness** unter `tests/` – abhängigkeitsfrei, Aufruf über `php tests/run.php`

### Geändert
- `records.checkin_source` kennt zusätzlich den Wert `timer`

### Behoben
- Der Update-Wizard bestimmte die installierte Version über `ORDER BY applied_at`.
  Bei mehreren Einträgen in derselben Sekunde war das Ergebnis zufällig, und
  `1.10.0` hätte als kleiner als `1.9.0` gegolten. Jetzt entscheidet `version_compare`

---

## [1.1.3] – 2026-04-16

### Neu
- **Update-Wizard** (`/update`): Schritt-für-Schritt Datenbank-Migration ohne Datenverlust
  - Automatische Erkennung der installierten DB-Version
  - Tabellen-Prefix-Migration (v1.0.0 → v1.1.x)
  - `config.php` wird automatisch um Prefix-Feld und `table()`-Methode ergänzt
  - Migrationsprotokoll mit Warnhinweisen
  - Wizard sperrt sich nach erfolgter Migration automatisch
- **Schema-Versionierung**: Tabelle `schema_version` für künftiges Versions-Tracking
- **Import-Protokollierung**: Neue Tabelle `import_logs`
- **Terminarten-Zuordnung**: Neue Spalte `appointments.type_id`
- **Performance**: Zusätzliche Indizes auf `records`, `appointments`, `member_group_assignments`
- **Dropdown-Querfilterung**: Mitglieder- und Termin-Dropdowns in Record- und Ausnahmen-Modal filtern sich gegenseitig
- **Mitglieder-Aktivitätsstatus**: Inaktive Mitglieder werden in Listen hervorgehoben, Toggle zum Ein-/Ausblenden
- **Rollenbasierte Filter**: Statistik- und Terminart-Filter für normale Benutzer auf eigene Gruppen eingeschränkt

### Geändert
- `system_settings`: ENUM-Wert `appearance` → `public` für Einstellungskategorien
- Neue Einstellung `privacy_policy_url` in system_settings
- Mitglieder-Modal: `is_active`-Checkbox durch schreibgeschütztes Status-Badge ersetzt
- Statistik-Filterung nach Mitgliedschaftszeitraum (jahresbasiert) statt `active`-Flag

### Fixes
- **Sicherheit**: Direktzugriff auf `private/`-Verzeichnis über HTTP gesperrt (BUG-1)
- **Authentifizierung**: `Authorization`-Header wird korrekt durch Apache weitergeleitet (BUG-4)
- **Authentifizierung**: Session-Shadowing bei Token-Authentifizierung verhindert (BUG-4)
- **Authentifizierung**: Rate Limiting für Token- und Session-Login vereinheitlicht (BUG-5, BUG-6)
- **Authentifizierung**: Atomare Rate-Limiter-Transaktionen (BUG-5, BUG-6)
- **Login**: HTTP 401/429 statt 200 bei fehlgeschlagenem Login (BUG-7)
- **Login**: Expliziter Fehlercode statt String-Matching (BUG-7)
- **Mitglieder**: Eingabevalidierung ergänzt (BUG-2)
- **Mitglieder**: PUT verwendet PATCH-Semantik (BUG-2)
- **Mitglieder**: DELETE in Transaktion mit Deadlock-Behandlung (BUG-3, BUG-9)
- **Mitglieder**: Aktiv-Voraussetzung für DELETE entfernt (BUG-3, BUG-9)
- **Ausnahmen**: Eingabevalidierung ergänzt
- **Dropdowns**: Mitglied-/Termin-Dropdowns filtern nach aktiven Mitgliedschaftszeiträumen
- **Statistik**: Mitglieder-Dropdown filtert nach aktivem Zeitraum im gewählten Jahr
- **TOTP**: Geräte-Generierung und Datenbank-Initialisierung für Einstellungen korrigiert
- **version.php**: Pfad zu `version.json` auf `__DIR__`-basiert umgestellt

---

## [1.0.0] – 2026-01-23

### Erstveröffentlichung

- Mehrstufiges Rollensystem (Admin, Manager, Benutzer, Gerät)
- Session-basierte Authentifizierung (Web) und Bearer-Token (API/PWA)
- Terminverwaltung mit Terminarten und Gruppenzuordnung
- Anwesenheitserfassung (Web, QR-Code, TOTP-Station)
- Ausnahmenverwaltung (Entschuldigungen, Zeitkorrekturen)
- Gruppenverwaltung mit M:N-Zuordnung
- Mitgliederverwaltung mit CSV-Import
- Statistikauswertung nach Termin, Mitglied und Gruppe
- Progressive Web App (PWA) für mobilen Check-in
- TOTP-basierte Standortverifikation für Geräte
- Installations-Wizard (`/install`)
- Duales Lizenzmodell (AGPL-3.0 / Kommerziell)
