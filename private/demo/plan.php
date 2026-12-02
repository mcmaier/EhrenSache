<?php

/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 *
 * Copyright (c) 2026 Martin Maier
 *
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 */

/**
 * Bestand des Demo-Vereins — reine Berechnung.
 *
 * Diese Datei kennt weder Datenbank noch Uhr. Sie bekommt Saat und Stichtag und
 * gibt Zeilen zurück, benannt wie die Tabellenspalten. Alles, was gewürfelt oder
 * gerechnet wird, steht hier und ist damit ohne Datenbank prüfbar; das Schreiben
 * erledigt seed.php.
 *
 * Geheimnisse entstehen bewusst NICHT hier: Der Plan führt die PIN im Klartext,
 * seed.php hasht sie. Sonst wäre der Plan nicht mehr reproduzierbar, weil
 * password_hash() bei jedem Aufruf ein neues Salz zieht.
 */
declare(strict_types=1);

// validateStationPin() prüft die PIN-Regeln. Der Generator nutzt dieselbe
// Funktion wie die Anwendung, damit erzeugte PINs an der Station funktionieren.
require_once __DIR__ . '/../helpers/station.php';
// Serienregeln und Feiertage rechnen ohne Datenbank und ohne Uhr. Der Generator
// nutzt dieselben Funktionen wie die Serienaktionen der Anwendung, damit eine
// erzeugte Serie sich dort wie eine angelegte verhält (Fortsetzen, Split).
require_once __DIR__ . '/../helpers/recurrence.php';
require_once __DIR__ . '/../helpers/holidays.php';
// pollDefaultExpiry() rechnet das Ablaufdatum einer Abstimmung wie die Anwendung (Mitternacht
// zu Beginn des ersten Vorschlagstages, Europe/Berlin), ohne Datenbank und ohne Uhr.
require_once __DIR__ . '/../helpers/polls.php';

/**
 * Linearer Kongruenzgenerator.
 *
 * Bewusst nicht mt_rand: Dessen Zustand ist global. Zieht irgendwann anderer Code
 * dazwischen eine Zahl, verschiebt sich die gesamte Folge und zwei Läufe erzeugen
 * verschiedene Bestände. Hier hängt die Folge ausschließlich am Saat.
 */
final class DemoRandom
{
    private int $state;

    public function __construct(int $seed)
    {
        // 0 wäre ein Fixpunkt der Rekursion — auf 1 ausweichen.
        $this->state = ($seed & 0x7FFFFFFF) ?: 1;
    }

    private function next(): int
    {
        $this->state = (1103515245 * $this->state + 12345) & 0x7FFFFFFF;

        return $this->state;
    }

    public function int(int $min, int $max): int
    {
        if ($max <= $min) {
            return $min;
        }

        // Bewusst über float() und damit über die oberen Bits: Bei einem linearen
        // Kongruenzgenerator mit Modulus 2^31 hat Bit k nur die Periode 2^(k+1).
        // Ein "% n" liest genau diese schwachen unteren Bits und liefert bei
        // Zweierpotenzen eine starre Wiederholung — int(0,3) ergäbe 1230123012...
        return $min + (int) ($this->float() * ($max - $min + 1));
    }

    /** Gleichverteilt in [0, 1). */
    public function float(): float
    {
        return $this->next() / 2147483648.0;
    }

    /** @param array<int, mixed> $list */
    public function pick(array $list)
    {
        // Leere Liste ist in den Folgeaufgaben ein echter Fall (gefilterte Listen).
        // Lautloses null wäre dort schwer zu finden — lieber laut scheitern.
        if ($list === []) {
            throw new InvalidArgumentException('DemoRandom::pick() erhielt eine leere Liste.');
        }

        return $list[$this->int(0, count($list) - 1)];
    }

    public function chance(float $probability): bool
    {
        return $this->float() < $probability;
    }
}

const DEMO_ORG_NAME     = 'Musikverein Musterhausen';
const DEMO_STATION_NAME = 'Probenraum-Station';

/**
 * Öffentliche Stations-PIN. Die Werbeseite nennt sie, damit ein Besucher an der
 * Demo-Station stempeln kann, ohne erst als Admin eine PIN nachzuschlagen.
 * Mitglied 1 ist das Mitglied hinter user@ — was der Besucher an der Station
 * stempelt, sieht er in der Check-in-App wieder. Fest statt gewürfelt, damit
 * die veröffentlichte PIN nicht an der Saat hängt.
 */
const DEMO_PUBLIC_PIN_MEMBER_ID = 1;
const DEMO_PUBLIC_PIN           = '4711';

/**
 * Mitglied hinter manager@ (Schriftführung). Aktiv, in der Vorstandschaft und in
 * einem Register — so zeigt die Check-in-App dem Manager eigene Termine, und die
 * Testsuiten (self_approval_api, responses_staffing_api) finden das verknüpfte
 * Mitglied, das sie verlangen. Nicht 1 (laufende Sitzung) und nicht 2 (user2@).
 */
const DEMO_MANAGER_MEMBER_ID = 13;

/**
 * Wer einen Antrag oder eine Arbeitszeit von $memberId entscheidet: der Manager,
 * außer bei seinem eigenen Mitglied — das entscheidet der Admin. Sonst stünde
 * jeder dieser Einträge als Selbstgenehmigung markiert (OI-87).
 */
function demoApproverFor(int $memberId): string
{
    return $memberId === DEMO_MANAGER_MEMBER_ID ? 'admin' : 'manager';
}

/** Bundesland für Feiertage im Kalender und die Ausfälle der Serien (FI-16). */
const DEMO_HOLIDAY_REGION = 'BW';

/**
 * Auftrittstitel nach Monat.
 *
 * Nach Datum gewählt, nicht nach Reihenfolge: Ein „Adventsständchen" im Juli
 * fällt auf dem Screenshot der Terminübersicht sofort auf.
 */
const DEMO_PERFORMANCE_TITLES = [
    1  => 'Neujahrskonzert',
    2  => 'Faschingsumzug',
    3  => 'Frühjahrskonzert',
    4  => 'Osterkonzert',
    5  => 'Maibaumstellen',
    6  => 'Sommerserenade',
    7  => 'Dorffest',
    8  => 'Kirchweih',
    9  => 'Herbstkonzert',
    10 => 'Erntedankumzug',
    11 => 'Volkstrauertag',
    12 => 'Adventsständchen',
];

/** Ort je Auftrittsmonat, passend zum Titel (FI-23). Keine Zufallsziehung,
 * damit die Folge der uebrigen Ziehungen unveraendert bleibt. */
const DEMO_PERFORMANCE_LOCATIONS = [
    1  => 'Stadthalle Musterhausen',
    2  => 'Marktplatz',
    3  => 'Stadthalle Musterhausen',
    4  => 'Kirche St. Martin',
    5  => 'Dorfplatz',
    6  => 'Schlosshof',
    7  => 'Festzelt am Sportplatz',
    8  => 'Kirche St. Martin',
    9  => 'Stadthalle Musterhausen',
    10 => 'Marktplatz',
    11 => 'Kriegerdenkmal',
    12 => 'Seniorenheim St. Anna',
];

/**
 * Gruppen. Die IDs sind fest, weil alles Weitere sie referenziert.
 *
 * Gruppen 1–4 sind die Zugehörigkeit (Aktive, Jugend, ...), an der die
 * Terminarten hängen. Gruppen 5–9 sind die Register — als Untergruppe markiert
 * (`is_subgroup`), gliedern sie Listen (Abschnitt 8 der Spezifikation),
 * hängen aber an keiner Terminart. `sort_order` steht in Partiturreihenfolge,
 * nicht alphabetisch: Flöte vor Klarinette vor Trompete vor Tenorhorn vor
 * Schlagzeug.
 */
function buildGroups(): array
{
    return [
        ['group_id' => 1, 'group_name' => 'Aktive',          'description' => 'Aktive Musikerinnen und Musiker', 'is_default' => 1, 'is_subgroup' => 0, 'sort_order' => 0],
        ['group_id' => 2, 'group_name' => 'Jugend',          'description' => 'Jugendorchester und Ausbildung',  'is_default' => 0, 'is_subgroup' => 0, 'sort_order' => 0],
        ['group_id' => 3, 'group_name' => 'Vorstandschaft',  'description' => 'Gewählte Vorstandschaft',         'is_default' => 0, 'is_subgroup' => 0, 'sort_order' => 0],
        ['group_id' => 4, 'group_name' => 'Ehrenmitglieder', 'description' => 'Ehrenmitglieder ohne Dienstpflicht', 'is_default' => 0, 'is_subgroup' => 0, 'sort_order' => 0],
        ['group_id' => 5, 'group_name' => 'Flöte',           'description' => 'Register Flöte',      'is_default' => 0, 'is_subgroup' => 1, 'sort_order' => 10],
        ['group_id' => 6, 'group_name' => 'Klarinette',      'description' => 'Register Klarinette', 'is_default' => 0, 'is_subgroup' => 1, 'sort_order' => 20],
        ['group_id' => 7, 'group_name' => 'Trompete',        'description' => 'Register Trompete',   'is_default' => 0, 'is_subgroup' => 1, 'sort_order' => 30],
        ['group_id' => 8, 'group_name' => 'Tenorhorn',       'description' => 'Register Tenorhorn',  'is_default' => 0, 'is_subgroup' => 1, 'sort_order' => 40],
        ['group_id' => 9, 'group_name' => 'Schlagzeug',      'description' => 'Register Schlagzeug', 'is_default' => 0, 'is_subgroup' => 1, 'sort_order' => 50],
    ];
}

/** Feste Reihenfolge der Register-IDs, Partiturreihenfolge — Flöte zuerst. */
const DEMO_SUBGROUP_IDS = [5, 6, 7, 8, 9];

/**
 * Zu welchen gewöhnlichen Gruppen ein Register gehört (Tabelle subgroup_parents,
 * Spec 2026-10-02-register-gruppe-besetzung). Ohne diese Zuordnung gäbe es in der
 * Demo weder Registerstatistik noch Besetzung (OI-118).
 *
 * Aktive und Jugend spielen gemeinsam. Ehrenmitglieder (ohne Dienstpflicht) sind
 * bewusst kein Register-Elternteil und spielen in keinem Register mit — sonst
 * zählten ihre Termine in der Registerstatistik. Jedes Registermitglied muss in
 * mindestens einer Gruppe seines Registers stehen — das prüft die Suite demo_seed_unit.
 */
function buildSubgroupParents(): array
{
    $parentsOf = [
        5 => [1, 2],       // Flöte: Aktive, Jugend
        6 => [1, 2],       // Klarinette
        7 => [1, 2],       // Trompete
        8 => [1, 2],       // Tenorhorn
        9 => [1, 2],       // Schlagzeug
    ];

    $rows = [];
    foreach (DEMO_SUBGROUP_IDS as $subgroupId) {
        foreach ($parentsOf[$subgroupId] as $groupId) {
            $rows[] = ['subgroup_id' => $subgroupId, 'group_id' => $groupId];
        }
    }

    return $rows;
}

/**
 * Terminarten.
 *
 * Nur der Auftritt fragt Rueckmeldungen ab (FI-1) -- wie im Verein: Zur Probe
 * kommt man, fuer das Konzert muss der Dirigent wissen, wer spielt. Die
 * Entschuldigungspflicht bleibt aus, weil die Demo-Antraege getrennt in
 * buildExceptions() entstehen und sonst nicht zu den Absagen passten.
 * Alle Zeilen tragen dieselben Schluessel -- insertRows() verlangt das.
 */
function buildAppointmentTypes(): array
{
    $none = ['responses_enabled' => 0, 'responses_names_visible' => 0, 'responses_require_excuse' => 0, 'response_deadline_hours' => null];

    return [
        ['type_id' => 1, 'type_name' => 'Gesamtprobe',      'description' => 'Wöchentliche Probe des Gesamtorchesters', 'is_default' => 1, 'color' => '#1F5FBF'] + $none,
        ['type_id' => 2, 'type_name' => 'Registerprobe',    'description' => 'Probe einzelner Register',                'is_default' => 0, 'color' => '#4CAF50'] + $none,
        ['type_id' => 3, 'type_name' => 'Auftritt',         'description' => 'Konzert, Umzug, Ständchen',               'is_default' => 0, 'color' => '#F5A623',
         // Namen sichtbar: erfundene Demo-Mitglieder, kein Datenschutzproblem --
         // sonst sieht ein Mitgliedskonto "Wer hat geantwortet?" nie und damit
         // auch nicht die Gliederung nach Register, die die Demo zeigen soll.
         'responses_enabled' => 1, 'responses_names_visible' => 1, 'responses_require_excuse' => 0, 'response_deadline_hours' => 168],
        ['type_id' => 4, 'type_name' => 'Vorstandssitzung', 'description' => 'Sitzung der Vorstandschaft',              'is_default' => 0, 'color' => '#6B7280'] + $none,
    ];
}

/**
 * Gruppenbindung der Terminarten.
 *
 * Sie entscheidet später, wer zu einem Termin überhaupt erwartet wird — ohne sie
 * bekämen Ehrenmitglieder Anwesenheitspflicht bei der Vorstandssitzung.
 */
function buildAppointmentTypeGroups(): array
{
    return [
        ['type_id' => 1, 'group_id' => 1],
        ['type_id' => 1, 'group_id' => 2],
        ['type_id' => 2, 'group_id' => 1],
        ['type_id' => 2, 'group_id' => 2],
        ['type_id' => 3, 'group_id' => 1],
        ['type_id' => 3, 'group_id' => 2],
        ['type_id' => 4, 'group_id' => 3],
    ];
}

/** Tätigkeitsarten der Zeiterfassung, mit gestaffeltem Nachweisgrad. */
function buildActivityTypes(): array
{
    return [
        ['activity_id' => 1, 'activity_name' => 'Bühnenaufbau',            'description' => 'Auf- und Abbau bei Veranstaltungen', 'color' => '#1F5FBF', 'is_default' => 1, 'is_active' => 1, 'verification' => 'start_end'],
        ['activity_id' => 2, 'activity_name' => 'Festvorbereitung',        'description' => 'Vorbereitung von Vereinsfesten',     'color' => '#F5A623', 'is_default' => 0, 'is_active' => 1, 'verification' => 'start_end'],
        ['activity_id' => 3, 'activity_name' => 'Vereinsheim-Renovierung', 'description' => 'Instandhaltung des Vereinsheims',    'color' => '#4CAF50', 'is_default' => 0, 'is_active' => 1, 'verification' => 'start'],
        ['activity_id' => 4, 'activity_name' => 'Notenarchiv',             'description' => 'Pflege des Notenbestands',           'color' => '#6B7280', 'is_default' => 0, 'is_active' => 1, 'verification' => 'none'],
        ['activity_id' => 5, 'activity_name' => 'Instrumentenpflege',      'description' => 'Wartung der Vereinsinstrumente',     'color' => '#0F4F9F', 'is_default' => 0, 'is_active' => 1, 'verification' => 'none'],
        ['activity_id' => 6, 'activity_name' => 'Jugendbetreuung',         'description' => 'Betreuung des Jugendorchesters',     'color' => '#FFC83D', 'is_default' => 0, 'is_active' => 1, 'verification' => 'none'],
    ];
}

/**
 * Gruppenbindung der Tätigkeitsarten.
 *
 * Ohne Eintrag ist eine Tätigkeitsart für niemanden sichtbar: activity_types
 * filtert über EXISTS auf diese Tabelle, und memberMayUseActivity() weist
 * Timer-Start und Selbst-Nachtrag ab. Eine ungebundene Tätigkeit wäre in der
 * Demo also vorhanden, aber unbedienbar.
 */
function buildActivityTypeGroups(): array
{
    return [
        ['activity_id' => 1, 'group_id' => 1],   // Bühnenaufbau: Aktive
        ['activity_id' => 1, 'group_id' => 2],   // und Jugend
        ['activity_id' => 2, 'group_id' => 1],   // Festvorbereitung: Aktive
        ['activity_id' => 2, 'group_id' => 2],   // und Jugend
        ['activity_id' => 2, 'group_id' => 4],   // und Ehrenmitglieder
        ['activity_id' => 3, 'group_id' => 1],   // Vereinsheim-Renovierung: Aktive
        ['activity_id' => 4, 'group_id' => 1],   // Notenarchiv: Aktive
        ['activity_id' => 4, 'group_id' => 4],   // und Ehrenmitglieder
        ['activity_id' => 5, 'group_id' => 1],   // Instrumentenpflege: Aktive
        ['activity_id' => 5, 'group_id' => 2],   // und Jugend
        ['activity_id' => 6, 'group_id' => 1],   // Jugendbetreuung: Aktive
        ['activity_id' => 6, 'group_id' => 3],   // und Vorstandschaft
    ];
}

const DEMO_FIRST_NAMES = [
    'Andreas', 'Anna', 'Bernd', 'Birgit', 'Christian', 'Claudia', 'Daniel', 'Doris',
    'Elias', 'Eva', 'Florian', 'Franziska', 'Georg', 'Greta', 'Hannes', 'Heike',
    'Ingo', 'Irene', 'Jonas', 'Julia', 'Katrin', 'Klaus', 'Lena', 'Lukas',
    'Marion', 'Martin', 'Nadine', 'Nils', 'Olaf', 'Petra', 'Rainer', 'Sabine',
    'Simon', 'Sonja', 'Thomas', 'Tanja', 'Ulrich', 'Ursula', 'Volker', 'Wiebke',
];

const DEMO_LAST_NAMES = [
    'Albrecht', 'Bauer', 'Becker', 'Brandt', 'Dietrich', 'Ehlers', 'Fischer', 'Frank',
    'Graf', 'Hartmann', 'Hoffmann', 'Jung', 'Kaiser', 'Keller', 'Koch', 'Kramer',
    'Lang', 'Lehmann', 'Maier', 'Neumann', 'Ott', 'Peters', 'Reuter', 'Richter',
    'Sauer', 'Schmidt', 'Schneider', 'Schulz', 'Seidel', 'Sommer', 'Stein', 'Thiel',
    'Vogel', 'Wagner', 'Weber', 'Werner', 'Wolf', 'Zimmermann', 'Ziegler', 'Zorn',
];

/**
 * Gruppenstärken.
 *
 * Aktive, Jugend und Ehrenmitglieder decken zusammen genau die 40 Mitglieder ab
 * (28 + 8 + 4). Die Vorstandschaft kommt obendrauf: Sie besteht aus Aktiven, die
 * zusätzlich ein Amt tragen. Deshalb liegt die Summe aller Stärken über 40.
 */
const DEMO_GROUP_SIZES = [1 => 28, 2 => 8, 3 => 6, 4 => 4];

/**
 * Mitglieder samt Gruppenzuordnung, Mitgliedschaftszeiträumen und PINs.
 *
 * Rückgabe: ['members' => [...], 'assignments' => [...], 'membership_dates' => [...]]
 * Die PIN steht im Klartext unter 'pin'; seed.php hasht sie. Ohne diese Trennung
 * wäre der Plan nicht reproduzierbar, weil password_hash() je Aufruf salzt.
 */
// Die Reihenfolge der $random-Aufrufe innerhalb (und vor) dieser Funktion ist
// Teil der Schnittstelle, nicht Implementierungsdetail: Jede zusätzliche oder
// verschobene Ziehung verändert alle nachfolgenden Werte und damit den
// gesamten Demo-Bestand — bereits erstellte Screenshots stimmten dann nicht
// mehr. Neue Ziehungen gehören ans Ende, nie dazwischen.
function buildMembers(DemoRandom $random, string $referenceDate = '2026-09-08'): array
{
    $members     = [];
    $assignments = [];
    $dates       = [];

    // Inaktive Mitglieder stehen fest, damit die Menge nicht vom Zufall abhängt.
    $inactiveIds = [7, 19, 33];

    for ($i = 0; $i < 40; $i++) {
        $id     = $i + 1;
        $active = in_array($id, $inactiveIds, true) ? 0 : 1;

        $members[] = [
            'member_id'     => $id,
            'name'          => DEMO_FIRST_NAMES[$i],
            'surname'       => DEMO_LAST_NAMES[$i],
            'member_number' => sprintf('M%03d', $id),
            'active'        => $active,
            'pin'           => null, // wird unten für 15 Mitglieder gesetzt
        ];

        // Eintritt gestreut über die letzten zwölf Jahre.
        $joinYear  = (int) substr($referenceDate, 0, 4) - $random->int(1, 12);
        $startDate = sprintf('%04d-%02d-01', $joinYear, $random->int(1, 12));

        // Austritt aus dem Beginn ableiten statt unabhängig zu ziehen — sonst
        // könnte das Ende vor dem Beginn liegen (bei manchen Saaten tritt das
        // tatsächlich auf, und die Folgeaufgaben filtern über diesen Zeitraum).
        // $random->int() wird nur im Inaktiv-Fall aufgerufen: Bei aktiven
        // Mitgliedern bleibt end_date null, ohne dass eine Ziehung stattfindet,
        // damit sich die Reihenfolge für aktive Mitglieder nicht verschiebt.
        $endDate = null;
        if ($active === 0) {
            // Austritt zwischen einem Monat nach Eintritt und 60 Tagen vor dem
            // Stichtag.
            $latestEnd = demoShiftDate($referenceDate, -60);
            $spanDays  = (int) ((strtotime($latestEnd) - strtotime($startDate)) / 86400);
            $endDate   = $spanDays > 30
                ? demoShiftDate($startDate, $random->int(30, $spanDays))
                : $latestEnd;
        }

        $dates[] = [
            'member_id'  => $id,
            'start_date' => $startDate,
            'end_date'   => $endDate,
            // Auch ein beendeter Zeitraum ist ein aktiver: Status inactive
            // hiesse seit OI-130 "in diesem Zeitraum inaktiv".
            'status'     => 'active',
        ];
    }

    // Gruppenzuordnung der Reihe nach, damit die Stärken exakt stimmen statt
    // annähernd und jedes Mitglied genau einmal vorkommt:
    //   Mitglieder  1– 8  Jugend
    //   Mitglieder  9–12  Ehrenmitglieder
    //   Mitglieder 13–40  Aktive
    $cursor = 0;
    foreach ([2 => DEMO_GROUP_SIZES[2], 4 => DEMO_GROUP_SIZES[4], 1 => DEMO_GROUP_SIZES[1]] as $groupId => $size) {
        for ($n = 0; $n < $size; $n++) {
            $assignments[] = ['member_id' => $cursor + 1, 'group_id' => $groupId];
            $cursor++;
        }
    }
    // Vorstandschaft: sechs Aktive tragen zusätzlich dieses Amt. Alle sechs IDs
    // liegen im Bereich 13–40, sind also tatsächlich Aktive.
    foreach ([13, 16, 21, 27, 30, 35] as $memberId) {
        $assignments[] = ['member_id' => $memberId, 'group_id' => 3];
    }

    // PIN für 15 gewürfelte Mitglieder plus die öffentliche. Vierstellig, keine Einheitsziffern, keine Folge —
    // die Regeln stehen in validateStationPin().
    $pinFor = [];
    while (count($pinFor) < 15) {
        $candidate = $random->int(1, 40);
        if (!isset($pinFor[$candidate])) {
            $pinFor[$candidate] = demoPin($random);
        }
    }
    // Nach der Ziehung gesetzt, ohne $random zu befragen: So bleibt jede
    // folgende Ziehung und damit der übrige Bestand unverändert.
    $pinFor[DEMO_PUBLIC_PIN_MEMBER_ID] = DEMO_PUBLIC_PIN;
    foreach ($members as $idx => $member) {
        if (isset($pinFor[$member['member_id']])) {
            $members[$idx]['pin'] = $pinFor[$member['member_id']];
        }
    }

    // Register (Untergruppen): acht Mitglieder je Register, der Reihe nach --
    // dieselbe Herleitung wie bei der Zugehörigkeit oben, keine Ziehung aus
    // $random, damit sich die Reihenfolge der bestehenden Ziehungen nicht
    // verschiebt. Mitglied 1–8 Flöte, 9–16 Klarinette, 17–24 Trompete,
    // 25–32 Tenorhorn, 33–40 Schlagzeug -- bis auf zwei Ausnahmen direkt
    // darunter.
    //
    // Mitglieder 1 und 2 (Jugend, aktiv) bekommen bewusst KEIN Register: Ohne
    // mindestens ein Mitglied ohne Untergruppe bliebe der Sammelabschnitt
    // ("Ohne " . subgroup_label) im Demo-Bestand leer und ließe sich nie mit
    // echten Daten zeigen -- genau der Fall, den Abschnitt 3.2 der
    // Spezifikation als eigenen Abschnitt vorsieht.
    //
    // Ebenfalls ohne Register: die Ehrenmitglieder (Mitglieder 9–12, Gruppe 4,
    // "ohne Dienstpflicht"). Sie gehören keiner Gruppe eines Registers an; ein
    // Register verlangt aber Mitgliedschaft in einer seiner Gruppen. Die Zuordnung
    // der Reihe nach würde sie sonst in die Klarinette setzen.
    $noSubgroupMemberIds = [1, 2];
    $honoraryIds = [];
    foreach ($assignments as $a) {
        if ($a['group_id'] === 4) {
            $honoraryIds[] = $a['member_id'];
        }
    }
    foreach ($members as $member) {
        if (in_array($member['member_id'], $noSubgroupMemberIds, true)
            || in_array($member['member_id'], $honoraryIds, true)) {
            continue;
        }
        $registerIndex = intdiv($member['member_id'] - 1, 8);
        $assignments[] = ['member_id' => $member['member_id'], 'group_id' => DEMO_SUBGROUP_IDS[$registerIndex]];
    }
    // Etwa jedes zehnte Mitglied spielt ein zweites Register -- die
    // Doppelnennung, die die Oberfläche als solche ausweist (6.4 der
    // Spezifikation). Vier von 40 Mitgliedern (10 %), je das letzte jedes
    // Registers ab Klarinette, zusätzlich im vorherigen Register. Flöte hat
    // kein vorheriges Register, deshalb beginnt die Auswahl erst bei
    // Klarinette (Mitglied 16).
    foreach ([16, 24, 32, 40] as $memberId) {
        $registerIndex = intdiv($memberId - 1, 8);
        $assignments[] = ['member_id' => $memberId, 'group_id' => DEMO_SUBGROUP_IDS[$registerIndex - 1]];
    }

    return ['members' => $members, 'assignments' => $assignments, 'membership_dates' => $dates];
}

/** Vierstellige PIN, die validateStationPin() besteht. */
function demoPin(DemoRandom $random): string
{
    do {
        $pin = sprintf('%04d', $random->int(1000, 9999));
    } while (validateStationPin($pin, 4) !== null);

    return $pin;
}

/** Datum um $days Tage verschieben. Negativ = in die Vergangenheit. */
function demoShiftDate(string $date, int $days): string
{
    $ts = strtotime($date . ' ' . ($days >= 0 ? '+' : '-') . abs($days) . ' days');

    // Diese Datei kennt keine Uhr außer dem übergebenen Stichtag. Ein stiller
    // Rückfall auf time() würde das brechen, ohne dass es auffiele — analog zu
    // DemoRandom::pick(), das bei leerer Liste ebenfalls wirft statt null zu liefern.
    if ($ts === false) {
        throw new InvalidArgumentException("demoShiftDate() erhielt ein ungültiges Datum: \"{$date}\".");
    }

    return date('Y-m-d', $ts);
}

/**
 * Wiederkehrende Termine des Vereins als Vorlagen für Terminserien (FI-7).
 *
 * Felder wie in appointment_series, die Regel in der kanonischen Schreibweise
 * von buildRrule(). Der Zweiwochenrhythmus der Registerprobe hängt an der
 * Woche des ersten Termins im Fenster (siehe buildAppointmentSeries()).
 */
const DEMO_SERIES_TEMPLATES = [
    ['rrule' => 'FREQ=WEEKLY;INTERVAL=1;BYDAY=FR',   'title' => 'Gesamtprobe',      'type_id' => 1, 'description' => null, 'start_time' => '20:00:00', 'end_time' => '22:00:00', 'location' => 'Probelokal'],
    ['rrule' => 'FREQ=WEEKLY;INTERVAL=2;BYDAY=TU',   'title' => 'Registerprobe',    'type_id' => 2, 'description' => null, 'start_time' => '19:30:00', 'end_time' => '21:00:00', 'location' => 'Probelokal'],
    ['rrule' => 'FREQ=MONTHLY;INTERVAL=1;BYDAY=1MO', 'title' => 'Vorstandssitzung', 'type_id' => 4, 'description' => null, 'start_time' => '19:00:00', 'end_time' => '21:00:00', 'location' => 'Vereinsheim'],
];

/**
 * Zeitfenster der Serien, nur aus dem Stichtag abgeleitet.
 *
 * - start:    zwölf Monate zurück, wie der übrige Bestand (Anwesenheiten,
 *             Anträge, Arbeitszeit)
 * - boundary: Monatserster drei Monate vor dem Stichtagsmonat; hier beginnt
 *             die laufende Serie, am Vortag endet die vorige
 * - horizon:  Monatsletzter fünf Monate nach dem Stichtagsmonat
 *
 * Warum zwei Serien je Termin statt einer: Eine Serie umfasst höchstens zwölf
 * Monate (SERIES_MAX_MONTHS). Zwölf Monate Vergangenheit plus einige Monate
 * Zukunft passen in keine einzelne. Die Alternative -- eine Serie erst ab dem
 * Stichtag, davor Einzeltermine -- ließe genau die Termine mit Anwesenheiten
 * außerhalb jeder Serie, und das Dashboard zeigte an einer Probe mit Daten nie
 * den Serienkasten. So sieht es aus, wie ein Verein die Software nutzt: die
 * vorige Serie ist ausgelaufen, die laufende reicht ein halbes Jahr voraus.
 *
 * Die Grenzen hängen am Monat, nicht am Tag: Die öffentliche Demo setzt sich
 * stündlich mit dem aktuellen Datum als Stichtag zurück. Eine tagesgenaue
 * Grenze wanderte täglich mit, so bleibt sie einen Monat lang stehen. Die
 * laufende Serie umfasst damit immer neun Monate, die vorige acht bis neun;
 * die Zukunft reicht fünf bis sechs Monate voraus -- genug für Kalender und
 * Terminliste der PWA.
 *
 * @return array{start: string, boundary: string, horizon: string}
 */
function demoSeriesWindow(string $referenceDate): array
{
    $month = new DateTimeImmutable(substr($referenceDate, 0, 7) . '-01', new DateTimeZone('UTC'));

    return [
        'start'    => demoShiftDate($referenceDate, -365),
        'boundary' => $month->modify('-3 months')->format('Y-m-d'),
        'horizon'  => $month->modify('+6 months')->modify('-1 day')->format('Y-m-d'),
    ];
}

/**
 * Terminserien samt der Daten ihrer Termine.
 *
 * Je Vorlage zwei Serien (siehe demoSeriesWindow()): Serien 1–3 sind die
 * ausgelaufenen, Serien 4–6 die laufenden, jeweils in der Reihenfolge von
 * DEMO_SERIES_TEMPLATES.
 *
 * Feiertage des Bundeslands fallen aus und stehen in exdates -- genau so, wie
 * die Oberfläche sie in der Vorschau abwählt und beim Anlegen als exdates
 * mitschickt. Der Server schließt sie nicht selbst aus.
 *
 * Beginn einer Serie ist ihr erster Termin, wie beim Anlegen im Kalender. Die
 * laufende Serie der Registerprobe beginnt deshalb im Rhythmus der vorigen:
 * Der Zweiwochentakt wird einmal über das ganze Fenster gerechnet und erst
 * dann geteilt. expandOccurrences() aus der Anwendung ergibt ab diesem Beginn
 * dieselben Tage -- "Serie fortsetzen" hält den Takt.
 *
 * Kein Zufall: Die Serien hängen nur am Stichtag und verschieben die Folge der
 * übrigen Ziehungen nicht.
 *
 * @return array{series: array<int, array<string, mixed>>, dates: array<int, string[]>}
 */
function buildAppointmentSeries(string $referenceDate): array
{
    $window  = demoSeriesWindow($referenceDate);
    $earlier = [];
    $current = [];

    foreach (DEMO_SERIES_TEMPLATES as $template) {
        $rule   = parseRrule($template['rrule']);
        $rhythm = expandOccurrences($rule, $window['start'], $window['horizon']);
        $before = array_values(array_filter($rhythm, fn (string $d): bool => $d < $window['boundary']));
        $after  = array_values(array_filter($rhythm, fn (string $d): bool => $d >= $window['boundary']));
        if ($before === [] || $after === []) {
            throw new LogicException("Serie '{$template['title']}' hat vor oder nach {$window['boundary']} keinen Termin.");
        }

        $earlier[] = [$template, $rule, $before[0], seriesAddDays($window['boundary'], -1)];
        $current[] = [$template, $rule, $after[0], $window['horizon']];
    }

    $series = [];
    $dates  = [];
    $id     = 1;
    foreach (array_merge($earlier, $current) as [$template, $rule, $start, $until]) {
        // Dieselbe Grenze, die POST appointment_series prüft. Wird sie hier
        // verletzt, ist demoSeriesWindow() falsch -- laut scheitern.
        if ($until > seriesMaxUntil($start)) {
            throw new LogicException("Serie '{$template['title']}' {$start}–{$until} überschreitet " . SERIES_MAX_MONTHS . ' Monate.');
        }

        $holidays = holidaysBetween($start, $until, DEMO_HOLIDAY_REGION);
        $all      = expandOccurrences($rule, $start, $until);
        $exdates  = array_values(array_filter($all, fn (string $d): bool => isset($holidays[$d])));

        $series[] = [
            'series_id'   => $id,
            'rrule'       => buildRrule($rule),
            'start_date'  => $start,
            'until'       => $until,
            'exdates'     => $exdates,   // Liste; seed.php schreibt sie als JSON
            'title'       => $template['title'],
            'type_id'     => $template['type_id'],
            'description' => $template['description'],
            'start_time'  => $template['start_time'],
            'end_time'    => $template['end_time'],
            'location'    => $template['location'],
        ];
        $dates[$id] = array_values(array_diff($all, $exdates));
        $id++;
    }

    return ['series' => $series, 'dates' => $dates];
}

/**
 * Termine: die Serientermine aus buildAppointmentSeries() und zehn Auftritte.
 *
 * Proben und Vorstandssitzung reichen über die laufende Serie fünf bis sechs
 * Monate in die Zukunft -- sonst endet die Terminliste im Screenshot mit der
 * Vergangenheit und wirkt wie ein aufgegebener Verein. Die zehn Auftritte
 * liegen alle in der Vergangenheit.
 *
 * buildDemoPlan() hängt danach über buildFutureConcert() einen kommenden
 * Auftritt an, eigens für die Terminrückmeldung (FI-1). Diese Funktion selbst
 * kennt ihn nicht.
 */
function buildAppointments(DemoRandom $random, string $referenceDate): array
{
    $from = demoShiftDate($referenceDate, -365);

    $appointments = [];

    // Gesamtprobe, Registerprobe, Vorstandssitzung: die Termine der Serien.
    $plan = buildAppointmentSeries($referenceDate);
    foreach ($plan['series'] as $series) {
        foreach ($plan['dates'][$series['series_id']] as $date) {
            $appointments[] = [
                'appointment_id' => 0, // unten nach der Sortierung vergeben
                'title'          => $series['title'],
                'type_id'        => $series['type_id'],
                'description'    => $series['description'],
                'date'           => $date,
                'start_time'     => $series['start_time'],
                'end_time'       => $series['end_time'],
                'location'       => $series['location'],
                'series_id'      => $series['series_id'],
                'is_detached'    => 0,
            ];
        }
    }

    // Auftritte: zehn Samstage, gleichmäßig über die verfügbaren Samstage verteilt.
    $saturdays = demoWeekdaySeries($from, demoShiftDate($referenceDate, -1), 6, 1);
    $step      = max(1, intdiv(count($saturdays), 10));
    for ($n = 0; $n < 10 && $n * $step < count($saturdays); $n++) {
        $date           = $saturdays[$n * $step];
        $monat          = (int) date('n', strtotime($date));
        $stunde         = $random->int(10, 19);   // genau eine Ziehung, wie bisher
        $appointments[] = [
            'appointment_id' => 0,
            'title'          => DEMO_PERFORMANCE_TITLES[$monat],
            'type_id'        => 3,
            'description'    => null,
            'date'           => $date,
            'start_time'     => sprintf('%02d:00:00', $stunde),
            'end_time'       => sprintf('%02d:00:00', $stunde + 2),
            'location'       => DEMO_PERFORMANCE_LOCATIONS[$monat],
            'series_id'      => null,
            'is_detached'    => 0,
        ];
    }

    usort($appointments, fn ($x, $y) => strcmp($x['date'], $y['date']) ?: strcmp($x['start_time'], $y['start_time']));

    // IDs nach der Sortierung vergeben, damit sie der Chronologie folgen.
    foreach ($appointments as $idx => $row) {
        $appointments[$idx]['appointment_id'] = $idx + 1;
    }

    return $appointments;
}

/**
 * Alle Daten eines Wochentags zwischen zwei Grenzen.
 *
 * @param int $weekday 1 = Montag … 7 = Sonntag (wie date('N'))
 * @param int $every   1 = jede Woche, 2 = jede zweite …
 * @return array<int, string>
 */
function demoWeekdaySeries(string $from, string $to, int $weekday, int $every): array
{
    $dates  = [];
    $cursor = strtotime($from);
    $end    = strtotime($to);

    // Auf den ersten passenden Wochentag vorrücken.
    while ((int) date('N', $cursor) !== $weekday) {
        $cursor = strtotime('+1 day', $cursor);
    }

    $n = 0;
    while ($cursor <= $end) {
        if ($n % $every === 0) {
            $dates[] = date('Y-m-d', $cursor);
        }
        $cursor = strtotime('+1 week', $cursor);
        $n++;
    }

    return $dates;
}

/**
 * Alle (Mitglied, Termin)-Paare, zu denen ein Mitglied erwartet wird.
 *
 * Erwartet wird, wessen Mitgliedschaft am Termintag lief und wessen Gruppe an
 * der Terminart hängt. Beide Bedingungen brauchen Anwesenheiten wie Anträge —
 * eine Entschuldigung für einen Termin, zu dem jemand gar nicht erwartet wurde,
 * ergibt so wenig Sinn wie eine Anwesenheit dort.
 *
 * Die Reihenfolge ist Termin für Termin, darin Mitglied für Mitglied. Sie ist
 * Teil der Schnittstelle: buildRecords() zieht in genau dieser Reihenfolge aus
 * dem Zufallsgenerator.
 *
 * @return array<int, array{member_id: int, appointment_id: int}>
 */
function demoExpectedPairs(
    array $members,
    array $assignments,
    array $membershipDates,
    array $appointments,
    array $typeGroups,
    string $referenceDate
): array {
    $groupsOf = [];
    foreach ($assignments as $a) {
        $groupsOf[$a['member_id']][] = $a['group_id'];
    }
    $groupsForType = [];
    foreach ($typeGroups as $l) {
        $groupsForType[$l['type_id']][] = $l['group_id'];
    }
    $periodOf = [];
    foreach ($membershipDates as $d) {
        $periodOf[$d['member_id']] = ['start' => $d['start_date'], 'end' => $d['end_date']];
    }

    $pairs = [];
    foreach ($appointments as $appt) {
        if ($appt['date'] > $referenceDate) {
            continue;
        }
        $allowed = $groupsForType[$appt['type_id']] ?? [];

        foreach ($members as $m) {
            // Der Mitgliedschaftszeitraum entscheidet, nicht das active-Flag:
            // Das Flag kennt nur "heute", der Bestand reicht zwölf Monate
            // zurück. Ein im Februar ausgetretenes Mitglied war im Januar
            // anwesend, und ein im Dezember eingetretenes war es im
            // September nicht.
            $period = $periodOf[$m['member_id']];
            if ($appt['date'] < $period['start']) {
                continue;
            }
            if ($period['end'] !== null && $appt['date'] > $period['end']) {
                continue;
            }
            if (count(array_intersect($allowed, $groupsOf[$m['member_id']] ?? [])) === 0) {
                continue;
            }

            $pairs[] = ['member_id' => $m['member_id'], 'appointment_id' => $appt['appointment_id']];
        }
    }

    return $pairs;
}

/**
 * Anwesenheiten zu allen vergangenen Terminen.
 *
 * Jedes Mitglied bekommt eine eigene Grundquote. Ohne diese Streuung sähe die
 * Statistik aus wie ein Balken auf gleicher Höhe — genau das Bild, das niemanden
 * überzeugt. Die Ankunftszeiten streuen um den Terminbeginn, damit die
 * Pünktlichkeitsauswertung eine Verteilung zeigt statt einer Linie.
 *
 * Die Reihenfolge der $random-Aufrufe ist auch hier Teil der Schnittstelle
 * (siehe Hinweis über buildMembers()): Pro erzeugtem Datensatz stehen vier
 * Ziehungen (Quote-Vergleich, Verspätungswahrscheinlichkeit, Ankunftsoffset,
 * Check-in-Quelle) — jede zusätzliche oder verschobene Ziehung verändert die
 * gesamte Folge und damit bereits erstellte Screenshots.
 */
function buildRecords(
    DemoRandom $random,
    array $members,
    array $assignments,
    array $membershipDates,
    array $appointments,
    array $typeGroups,
    string $referenceDate
): array {
    // Grundquote je Mitglied, einmal gezogen und dann fest.
    $quota = [];
    foreach ($members as $m) {
        $quota[$m['member_id']] = $random->int(60, 95) / 100;
    }

    $startOf = [];
    foreach ($appointments as $appt) {
        $startOf[$appt['appointment_id']] = strtotime($appt['date'] . ' ' . $appt['start_time']);
    }

    $pairs   = demoExpectedPairs($members, $assignments, $membershipDates, $appointments, $typeGroups, $referenceDate);
    $records = [];
    foreach ($pairs as $pair) {
        if (!$random->chance($quota[$pair['member_id']])) {
            continue;
        }

        // Ankunft: meist knapp vor bis knapp nach Beginn, selten deutlich später.
        $offset = $random->chance(0.08)
            ? $random->int(16, 40)
            : $random->int(-10, 15);

        $source = $random->pick(['user_totp', 'user_totp', 'station_pin', 'auto_checkin', 'admin']);

        $records[] = [
            'member_id'      => $pair['member_id'],
            'appointment_id' => $pair['appointment_id'],
            'arrival_time'   => date('Y-m-d H:i:s', $startOf[$pair['appointment_id']] + $offset * 60),
            'status'         => 'present',
            'checkin_source' => $source,
            'source_device'  => $source === 'station_pin' ? DEMO_STATION_NAME : null,
            'location_name'  => $source === 'station_pin' ? DEMO_STATION_NAME : null,
        ];
    }

    return $records;
}

/**
 * Anträge auf Entschuldigung und Zeitkorrektur.
 *
 * Beide Antragsarten setzen voraus, dass das Mitglied zum Termin überhaupt
 * erwartet wurde (siehe demoExpectedPairs()) — eine `absence` entsteht nur zu
 * einem erwarteten Termin ohne Anwesenheitseintrag, eine `time_correction` nur
 * zu einem mit Eintrag. Gezogen wird je Art ohne Zurücklegen: Jedes Paar taucht
 * höchstens einmal auf.
 *
 * Ist eine der beiden Kandidatenlisten leer oder erschöpft, weicht die
 * Ziehung auf die andere aus. Läuft auch die leer, liefert die Funktion
 * weniger als 25 Anträge zurück, statt einen ungültigen Antrag zu erzeugen.
 *
 * Mindestens vier bleiben offen — sonst ist der Antrags-Tab im Screenshot leer,
 * und genau er belegt, dass es einen Freigabeweg gibt.
 *
 * created_by und approved_by tragen Platzhalter-IDs; seed.php ersetzt sie durch
 * die tatsächlichen Benutzer-IDs (2 = Manager, 1 = Admin für das Mitglied des
 * Managers, siehe demoApproverFor()). Der Plan kennt keine Konten.
 */
const DEMO_EXCEPTION_REASONS = [
    'Krankheit', 'Beruflich verhindert', 'Urlaub', 'Familienfeier',
    'Prüfungsvorbereitung', 'Kinderbetreuung', 'Arzttermin', 'Auswärtstermin',
];

function buildExceptions(
    DemoRandom $random,
    array $members,
    array $assignments,
    array $membershipDates,
    array $appointments,
    array $typeGroups,
    array $records,
    string $referenceDate
): array {
    $pairs = demoExpectedPairs($members, $assignments, $membershipDates, $appointments, $typeGroups, $referenceDate);
    if ($pairs === []) {
        return [];
    }

    $present = [];
    foreach ($records as $rec) {
        $present[$rec['member_id'] . '-' . $rec['appointment_id']] = true;
    }

    $absenceCandidates        = [];
    $timeCorrectionCandidates = [];
    foreach ($pairs as $pair) {
        if (isset($present[$pair['member_id'] . '-' . $pair['appointment_id']])) {
            $timeCorrectionCandidates[] = $pair;
        } else {
            $absenceCandidates[] = $pair;
        }
    }

    $appointmentById = [];
    foreach ($appointments as $a) {
        $appointmentById[$a['appointment_id']] = $a;
    }

    $exceptions = [];
    for ($n = 0; $n < 25; $n++) {
        $kind = $random->chance(0.65) ? 'absence' : 'time_correction';

        // Bevorzugte Liste erschöpft oder von Anfang an leer: auf die andere
        // ausweichen. Ist auch die leer, bricht die Erzeugung ab — lieber
        // weniger als 25 Anträge als ein ungültiges Paar.
        if ($kind === 'absence' && $absenceCandidates === []) {
            $kind = 'time_correction';
        } elseif ($kind === 'time_correction' && $timeCorrectionCandidates === []) {
            $kind = 'absence';
        }
        if ($absenceCandidates === [] && $timeCorrectionCandidates === []) {
            break;
        }

        $candidates = $kind === 'absence' ? $absenceCandidates : $timeCorrectionCandidates;
        $index      = $random->int(0, count($candidates) - 1);
        $pair       = $candidates[$index];
        // Gezogen ohne Zurücklegen, damit kein Paar zweimal einen Antrag erhält.
        if ($kind === 'absence') {
            array_splice($absenceCandidates, $index, 1);
        } else {
            array_splice($timeCorrectionCandidates, $index, 1);
        }

        $appt  = $appointmentById[$pair['appointment_id']];
        $start = strtotime($appt['date'] . ' ' . $appt['start_time']);

        // Die ersten fünf bleiben offen, der Rest ist entschieden.
        $status = $n < 5
            ? 'pending'
            : ($random->chance(0.8) ? 'approved' : 'rejected');

        $exceptions[] = [
            'member_id'              => $pair['member_id'],
            'appointment_id'         => $pair['appointment_id'],
            'exception_type'         => $kind,
            'reason'                 => $kind === 'absence'
                ? $random->pick(DEMO_EXCEPTION_REASONS)
                : 'Ankunft wurde nicht erfasst',
            'requested_arrival_time' => $kind === 'time_correction'
                ? date('Y-m-d H:i:s', $start + $random->int(-15, 20) * 60)
                : null,
            'status'                 => $status,
            'created_by'             => 'member',  // seed.php löst auf
            'approved_by'            => $status === 'pending' ? null : demoApproverFor($pair['member_id']),
            'approved_at'            => $status === 'pending'
                ? null
                : date('Y-m-d H:i:s', $start + $random->int(1, 5) * 86400),
            'created_at'             => date('Y-m-d H:i:s', $start - $random->int(1, 6) * 86400),
        ];
    }

    return $exceptions;
}

/** Kurze Freitextnotizen, wie sie in einem Nachtrag realistisch stehen könnten. */
const DEMO_WORK_SESSION_NOTES = [
    'Vor dem Auftritt aufgebaut',
    'Gemeinsam mit weiteren Helfern',
    'Kurzfristig eingesprungen',
    'Nacharbeiten am Wochenende',
    'Vorbereitung für den nächsten Termin',
];

/**
 * Arbeitszeitsitzungen samt Auditspur.
 *
 * Rückgabe: ['sessions' => [...], 'log' => [...]]
 *
 * Sitzung 120 läuft noch (end_time null) und gehört fest Mitglied 1 — das
 * Mitglied, mit dem später die PWA fotografiert wird. Alle anderen 119
 * Sitzungen sind abgeschlossen.
 *
 * Kein Feld active_member: work_sessions.active_member ist in der Datenbank
 * eine generierte virtuelle Spalte (if(end_time is null, member_id, NULL))
 * mit UNIQUE-Index. Die Datenbank berechnet den Wert beim Schreiben selbst;
 * ein INSERT, der ihn mitliefert, würde von MySQL abgewiesen. Der UNIQUE-Index
 * stellt zugleich sicher, dass je Mitglied höchstens eine Sitzung ohne
 * end_time im Bestand stehen darf — im Plan also genau die von Sitzung 120.
 *
 * Mitglied und Tätigkeit hängen zusammen: Eine Tätigkeit ohne Gruppenbindung
 * zum gewählten Mitglied wäre in der Oberfläche nicht buchbar (siehe
 * buildActivityTypeGroups()). Ein gesetzter appointment_id-Wert stammt
 * ausschließlich aus demoExpectedPairs() — sonst hinge eine Arbeitszeit an
 * einem Termin, zu dem das Mitglied gar nicht erwartet wurde.
 *
 * Der Status entsteht über den Zähler $n, nicht über eine Ziehung: n % 24 = 0
 * → rejected (24, 48, 72, 96 — vier Sitzungen), sonst n % 8 = 0 → submitted
 * (zehn Sitzungen), sonst confirmed. Die Reihenfolge der beiden Zweige ist
 * wesentlich: Jedes Vielfache von 24 ist auch eines von 8 — stünde der
 * 8er-Zweig zuerst, gäbe es nie eine Ablehnung. Sitzung 120 fällt zwar
 * ebenfalls auf ein Vielfaches von 24, wird aber danach fest auf confirmed
 * gesetzt: Eine laufende Sitzung kann nicht zugleich abgelehnt sein, und die
 * Zählung "106 confirmed inkl. der laufenden" schließt sie ausdrücklich ein.
 *
 * Die Reihenfolge der $random-Aufrufe ist wie bei den übrigen Build-Funktionen
 * Teil der Schnittstelle (siehe Hinweis über buildMembers()).
 *
 * Sitzung 120 (die laufende) beginnt 95 Minuten vor
 * "$referenceDate $referenceTime", nicht auf dem Raster der übrigen Sitzungen:
 * Ein Datum allein reicht für eine laufende Sitzung nicht, sie braucht eine
 * Uhrzeit relativ zum tatsächlichen Lauf des Generators — sonst kann sie in
 * der Zukunft liegen (bei einem Vormittagslauf mit gewürfelter Uhrzeit
 * zwischen 08:00 und 18:45) und lässt sich weder in der PWA noch über die API
 * beenden. Ihr create-Eintrag in der Auditspur trägt denselben Zeitpunkt.
 */
function buildWorkSessions(
    DemoRandom $random,
    array $members,
    array $assignments,
    array $membershipDates,
    array $appointments,
    array $typeGroups,
    array $activityGroups,
    string $referenceDate,
    string $referenceTime
): array {
    $windowStart = demoShiftDate($referenceDate, -360);
    $windowEnd   = demoShiftDate($referenceDate, -1);

    $groupsOf = [];
    foreach ($assignments as $a) {
        $groupsOf[$a['member_id']][] = $a['group_id'];
    }

    $activitiesForGroup = [];
    foreach ($activityGroups as $l) {
        $activitiesForGroup[$l['group_id']][] = $l['activity_id'];
    }

    // Nachweisgrad je Taetigkeit, fuer die Auswahl der laufenden Sitzung unten.
    $verificationOfActivity = [];
    foreach (buildActivityTypes() as $activityType) {
        $verificationOfActivity[$activityType['activity_id']] = $activityType['verification'];
    }

    $periodOf = [];
    foreach ($membershipDates as $d) {
        $periodOf[$d['member_id']] = ['start' => $d['start_date'], 'end' => $d['end_date']];
    }

    // Auswahlbereich je Mitglied: Schnittmenge aus Mitgliedschaftszeitraum und
    // dem 360-Tage-Fenster vor dem Stichtag. Mitglieder ohne Schnittmenge (z. B.
    // vor über einem Jahr ausgetreten) fehlen bewusst im Kandidatenpool — für
    // sie gäbe es sonst keinen gültigen Sitzungstag.
    $memberWindow = [];
    foreach ($members as $m) {
        $period = $periodOf[$m['member_id']] ?? null;
        if ($period === null) {
            continue;
        }
        $effEnd = $period['end'] ?? $windowEnd;
        $effStart = $period['start'] > $windowStart ? $period['start'] : $windowStart;
        $effEnd   = $effEnd < $windowEnd ? $effEnd : $windowEnd;
        if ($effStart <= $effEnd) {
            $memberWindow[$m['member_id']] = ['start' => $effStart, 'end' => $effEnd];
        }
    }
    $eligibleMemberIds = array_keys($memberWindow);

    $expectedByMember = [];
    foreach (demoExpectedPairs($members, $assignments, $membershipDates, $appointments, $typeGroups, $referenceDate) as $pair) {
        $expectedByMember[$pair['member_id']][] = $pair['appointment_id'];
    }

    $sessions = [];
    $log      = [];

    for ($n = 1; $n <= 120; $n++) {
        $isRunning = $n === 120;

        if ($isRunning) {
            // Fest auf Mitglied 1 — kein Zug aus dem Zufallsgenerator.
            $memberId = 1;
            $date     = $referenceDate;
        } else {
            $memberId = $random->pick($eligibleMemberIds);
            $window   = $memberWindow[$memberId];
            $spanDays = (int) ((strtotime($window['end']) - strtotime($window['start'])) / 86400);
            $date     = demoShiftDate($window['start'], $random->int(0, $spanDays));
        }

        // Uhrzeit: 08:00 bis 18:45 in Viertelstundenschritten (44 Raster-Werte).
        // Für die laufende Sitzung wird trotzdem gezogen — die Reihenfolge der
        // Ziehungen bleibt so für Sitzung 120 selbst unverändert (siehe
        // appointmentId und $note unten) —, das Ergebnis aber verworfen: Ihr
        // Start ergibt sich aus dem Bezugszeitpunkt, nicht aus dem Raster.
        $slot      = $random->int(0, 43);
        $minutes   = $slot * 15;
        $startTime = $isRunning
            ? date('Y-m-d H:i:s', strtotime($referenceDate . ' ' . $referenceTime) - 95 * 60)
            : sprintf('%s %02d:%02d:00', $date, 8 + intdiv($minutes, 60), $minutes % 60);

        $eligibleActivities = [];
        foreach ($groupsOf[$memberId] ?? [] as $groupId) {
            foreach ($activitiesForGroup[$groupId] ?? [] as $activityId) {
                $eligibleActivities[$activityId] = true;
            }
        }

        $activityPool = array_keys($eligibleActivities);
        if ($isRunning) {
            // Eine Taetigkeit mit Nachweispflicht (verification start/start_end)
            // laesst sich ohne TOTP-Code nicht beenden (workSessionStop() weist
            // das mit 409 ab). Fuer eine Sitzung, die im Demo-Bestand dauerhaft
            // offen steht, hiesse das: Weder die Testsuite noch ein Besucher der
            // Demo bekommt sie zu. Der laufende Timer soll etwas zeigen, das man
            // auch wieder ausschalten kann — deshalb bevorzugt die laufende
            // Sitzung eine Taetigkeit ohne Nachweispflicht.
            $noVerificationPool = array_values(array_filter(
                $activityPool,
                static fn (int $id): bool => ($verificationOfActivity[$id] ?? null) === 'none'
            ));
            if ($noVerificationPool !== []) {
                // Gibt es fuer die Gruppen des Mitglieds keine Taetigkeit ohne
                // Nachweispflicht, bleibt es beim bisherigen Verhalten: eine
                // beliebige erlaubte Taetigkeit.
                $activityPool = $noVerificationPool;
            }
        }
        $activityId = $random->pick($activityPool);

        if ($isRunning) {
            $breakMinutes = 0;
            $endTime      = null;
        } else {
            $durationMinutes = $random->int(45, 300);
            $breakMinutes    = $random->chance(0.3) ? $random->pick([15, 30, 45]) : 0;
            $endTime         = date('Y-m-d H:i:s', strtotime($startTime) + $durationMinutes * 60);
        }

        // Quelle: Ein manueller Nachtrag hat per Definition ein Ende, eine
        // laufende Sitzung kann also nicht 'manual' sein — bei ihr fest
        // 'timer'. Gezogen wird trotzdem, das Ergebnis dann verworfen, damit
        // sich weder die Folge der übrigen Sitzungen noch die von Sitzung 120
        // selbst verschobenen Ziehungen (appointment_id, note) gegenüber dem
        // bisherigen Bestand ändern.
        $drawnSource = $random->pick(['timer', 'timer', 'manual', 'station']);
        $source      = $isRunning ? 'timer' : $drawnSource;

        $appointmentId = null;
        if ($random->chance(1 / 3)) {
            // Nur ein Termin, zu dem dieses Mitglied tatsächlich erwartet wurde
            // (siehe demoExpectedPairs()). Findet sich keiner, bleibt es beim
            // null — kein zusätzlicher Zug, sonst würde ein leerer Kandidatenkreis
            // die Folge für alle nachfolgenden Sitzungen verschieben.
            $candidates = $expectedByMember[$memberId] ?? [];
            if ($candidates !== []) {
                $appointmentId = $random->pick($candidates);
            }
        }

        $note = $random->chance(0.4) ? $random->pick(DEMO_WORK_SESSION_NOTES) : null;

        if ($isRunning) {
            $status = 'confirmed';
        } elseif ($n % 24 === 0) {
            $status = 'rejected';
        } elseif ($n % 8 === 0) {
            $status = 'submitted';
        } else {
            $status = 'confirmed';
        }

        if ($isRunning) {
            // Eine laufende Sitzung wurde noch nicht freigegeben — dazu passt,
            // dass ihre Auditspur unten nur den create-Eintrag erhält.
            $approvedBy = null;
            $approvedAt = null;
        } elseif ($status === 'submitted') {
            $approvedBy = null;
            $approvedAt = null;
        } else {
            $approvedBy = demoApproverFor($memberId);
            $approvedAt = date('Y-m-d H:i:s', strtotime($startTime) + $random->int(1, 4) * 86400);
        }

        $sessions[] = [
            'session_id'          => $n,
            'member_id'           => $memberId,
            'activity_id'         => $activityId,
            'appointment_id'      => $appointmentId,
            'start_time'          => $startTime,
            'end_time'            => $endTime,
            'break_minutes'       => $breakMinutes,
            'break_started_at'    => null,
            'note'                => $note,
            'start_location_name' => $source === 'station' ? DEMO_STATION_NAME : null,
            'end_location_name'   => ($source === 'station' && $endTime !== null) ? DEMO_STATION_NAME : null,
            'status'              => $status,
            'source'              => $source,
            'created_by'          => 'member',   // seed.php löst auf
            'approved_by'         => $approvedBy, // seed.php löst auf
            'approved_at'         => $approvedAt,
        ];

        // Auditspur: jede Sitzung bekommt ihren create-Eintrag zum Beginn.
        $log[] = [
            'session_id' => $n,
            'changed_by' => 'member',   // seed.php löst auf
            'changed_at' => $startTime,
            'action'     => 'create',
            'changes'    => null,
        ];

        if (!$isRunning) {
            // Freigabe oder Ablehnung: einen Tag nach Beginn, fest — anders als
            // approved_at oben, das über einen eigenen Zug zwischen ein und
            // vier Tagen streut.
            $decisionAt = date('Y-m-d H:i:s', strtotime($startTime) + 86400);
            if ($status === 'confirmed') {
                $log[] = [
                    'session_id' => $n,
                    'changed_by' => demoApproverFor($memberId), // seed.php löst auf
                    'changed_at' => $decisionAt,
                    'action'     => 'approve',
                    'changes'    => null,
                ];
            } elseif ($status === 'rejected') {
                $log[] = [
                    'session_id' => $n,
                    'changed_by' => demoApproverFor($memberId), // seed.php löst auf
                    'changed_at' => $decisionAt,
                    'action'     => 'reject',
                    'changes'    => 'Doppelte Erfassung',
                ];
            }
        }
    }

    return ['sessions' => $sessions, 'log' => $log];
}

/**
 * Ein kommender Auftritt, damit die Terminrueckmeldung in der Demo etwas zu
 * beantworten hat (FI-1).
 *
 * Kein Zufall: Der Termin haengt nur am Stichtag. Samstag, mindestens zehn
 * Tage Vorlauf -- so liegt er bei jedem Stichtag hinter der Frist von sieben
 * Tagen, und Antworten sind noch rechtzeitig.
 *
 * @param array<int, array<string, mixed>> $appointments
 */
function buildFutureConcert(array $appointments, string $referenceDate): array
{
    $date = (new DateTimeImmutable($referenceDate))->modify('+10 days');
    while ((int) $date->format('N') !== 6) {
        $date = $date->modify('+1 day');
    }

    return [
        'appointment_id' => max(array_column($appointments, 'appointment_id')) + 1,
        'title'          => DEMO_PERFORMANCE_TITLES[(int) $date->format('n')],
        'type_id'        => 3,
        'description'    => null,
        'date'           => $date->format('Y-m-d'),
        'start_time'     => '19:00:00',
        'end_time'       => '22:00:00',
        'location'       => DEMO_PERFORMANCE_LOCATIONS[(int) $date->format('n')],
        'series_id'      => null,
        'is_detached'    => 0,
    ];
}

/**
 * Rueckmeldungen zu allen Auftritten (FI-1).
 *
 * Laeuft als letzter Baustein: Seine Ziehungen duerfen die Folge der anderen
 * nicht verschieben (siehe Hinweis ueber buildMembers()).
 *
 * Vergangene Auftritte folgen der Anwesenheit, damit die Gegenueberstellung
 * ein glaubwuerdiges Bild zeigt -- die meisten Zusagen kamen, einige nicht,
 * einzelne Absagen waren doch da. Beim kommenden Auftritt fehlt ein Viertel
 * der Antworten, damit der Zaehler "offen" etwas zeigt.
 *
 * Zeitpunkt: ueberwiegend innerhalb der Frist von 168 Stunden vor Beginn (168
 * bis 336 Stunden, also 7 bis 14 Tage vorher), bei jeder zehnten Antwort erst
 * 1 bis 20 Stunden vorher -- kurzfristig, nach Ablauf der Frist. Nie nach dem
 * Zeitpunkt des Laufs.
 *
 * @return array<int, array<string, mixed>>
 */
function buildAppointmentResponses(
    DemoRandom $random,
    array $members,
    array $assignments,
    array $membershipDates,
    array $appointments,
    array $typeGroups,
    array $records,
    string $referenceDate,
    string $referenceTime
): array {
    $performances = array_values(array_filter($appointments, fn ($a) => $a['type_id'] === 3));
    // '9999-12-31': demoExpectedPairs() laesst sonst alle kommenden Termine aus.
    $pairs = demoExpectedPairs($members, $assignments, $membershipDates, $performances, $typeGroups, '9999-12-31');

    $present = [];
    foreach ($records as $rec) {
        if ($rec['status'] === 'present') {
            $present[$rec['member_id'] . '-' . $rec['appointment_id']] = true;
        }
    }

    $startOf = [];
    foreach ($performances as $a) {
        $startOf[$a['appointment_id']] = "{$a['date']} {$a['start_time']}";
    }

    $now  = new DateTimeImmutable("{$referenceDate} {$referenceTime}");
    $rows = [];
    $id   = 1;

    foreach ($pairs as $pair) {
        $start = $startOf[$pair['appointment_id']];
        $roll  = $random->int(1, 100);

        if ($start <= $now->format('Y-m-d H:i:s')) {
            $status = isset($present[$pair['member_id'] . '-' . $pair['appointment_id']])
                ? ($roll <= 82 ? 'yes' : ($roll <= 92 ? 'maybe' : ($roll <= 95 ? 'no' : null)))
                : ($roll <= 55 ? 'no' : ($roll <= 70 ? 'yes' : ($roll <= 80 ? 'maybe' : null)));
        } else {
            $status = $roll <= 55 ? 'yes' : ($roll <= 65 ? 'maybe' : ($roll <= 75 ? 'no' : null));
        }

        if ($status === null) {
            continue;
        }

        // Ueberwiegend rechtzeitig (innerhalb der Frist von 168 Stunden), nur
        // jede zehnte Antwort kurzfristig (1 bis 20 Stunden vorher).
        $hoursBefore = $random->chance(0.1) ? $random->int(1, 20) : $random->int(168, 24 * 14);
        $changed     = (new DateTimeImmutable($start))->modify("-{$hoursBefore} hours");
        if ($changed > $now) {
            $changed = $now->modify('-' . $random->int(1, 72) . ' hours');
        }

        $comment = ($status === 'no' && $random->chance(0.5)) ? $random->pick(DEMO_EXCEPTION_REASONS) : null;
        $stamp   = $changed->format('Y-m-d H:i:s');

        $rows[] = [
            'response_id'       => $id++,
            'appointment_id'    => $pair['appointment_id'],
            'member_id'         => $pair['member_id'],
            'status'            => $status,
            'comment'           => $comment,
            'exception_id'      => null,
            'status_changed_at' => $stamp,
            'updated_at'        => $stamp,
        ];
    }

    return $rows;
}

/**
 * Beispiele zur Terminabstimmung (FI-26): zwei laufende, eine abgeschlossene.
 *
 * 1. „Probenwochenende“ — laufend, gemeinsam (Aktive und Jugend), Stimmenstand sichtbar.
 * 2. „Registerproben vor dem Konzert“ — laufend, je Register (Flöte bis Tenorhorn).
 * 3. „Auftritt bei der Jahresfeier“ — abgeschlossen; der Gewinner ist als Auftritt mit
 *    Zusagen der Wählenden übernommen (wie `take_responses` beim Abschluss).
 *
 * Alles hängt am Stichtag. Nichts liegt nach dem Zeitpunkt des Laufs: Anlage, Stimmen
 * und Abschluss sind vergangen; nur Vorschläge und der übernommene Termin liegen
 * später, wie bei jeder Abstimmung. Gewürfelt wird erst nach allen anderen
 * Bausteinen, damit sich deren Folge nicht verschiebt (siehe buildMembers()).
 *
 * @param array<int, array<string, mixed>> $appointments inkl. kommendem Auftritt
 * @return array{polls: array, poll_options: array, poll_groups: array, poll_votes: array,
 *     poll_vote_choices: array, poll_appointments: array, appointment: ?array, responses: array}
 */
function buildPolls(
    DemoRandom $random,
    array $members,
    array $assignments,
    array $membershipDates,
    array $appointments,
    array $typeGroups,
    array $groups,
    array $responses,
    string $referenceDate,
    string $referenceTime
): array {
    $now   = new DateTimeImmutable("{$referenceDate} {$referenceTime}");
    $ref   = new DateTimeImmutable($referenceDate);
    $stamp = static fn (DateTimeImmutable $t): string => $t->format('Y-m-d H:i:s');
    $nextWeekday = static function (int $days, int $isoWeekday) use ($ref): string {
        $d = $ref->modify("+{$days} days");
        while ((int) $d->format('N') !== $isoWeekday) {
            $d = $d->modify('+1 day');
        }
        return $d->format('Y-m-d');
    };
    $plusDays = static fn (string $date, int $days): string => (new DateTimeImmutable($date))->modify("+{$days} days")->format('Y-m-d');

    $groupName = [];
    foreach ($groups as $g) {
        $groupName[$g['group_id']] = $g['group_name'];
    }
    $activeIds = [];
    foreach ($members as $m) {
        if ((int) $m['active'] === 1) {
            $activeIds[$m['member_id']] = true;
        }
    }
    $membersOf = [];
    foreach ($assignments as $a) {
        if (isset($activeIds[$a['member_id']])) {
            $membersOf[$a['group_id']][] = $a['member_id'];
        }
    }

    $satA = $nextWeekday(14, 6);
    $wedA = $nextWeekday(9, 3);
    $fest = $nextWeekday(24, 6);

    $definitions = [
        [
            'title' => 'Probenwochenende vor dem Konzert',
            'description' => 'Wir wollen ein gemeinsames Probenwochenende ansetzen. Bitte kreuze alle Termine an, die für dich passen.',
            'mode' => 'joint', 'type_id' => null, 'visibility' => 'counts', 'status' => 'open',
            'created' => $now->modify('-6 days')->setTime(10, 0), 'closed' => null,
            'groups' => [1, 2],
            'options' => [
                [$satA, '14:00:00', '18:00:00'], [$plusDays($satA, 1), '10:00:00', '14:00:00'],
                [$plusDays($satA, 7), '14:00:00', '18:00:00'], [$plusDays($satA, 14), '14:00:00', '18:00:00'],
            ],
        ],
        [
            'title' => 'Registerproben vor dem Konzert',
            'description' => 'Jedes Register sucht sich seinen Abend selbst. Wähle bitte unter deinem Register.',
            'mode' => 'per_group', 'type_id' => 2, 'visibility' => 'none', 'status' => 'open',
            'created' => $now->modify('-3 days')->setTime(18, 30), 'closed' => null,
            'groups' => [5, 6, 7, 8],
            'options' => [
                [$wedA, '19:00:00', '20:30:00'], [$plusDays($wedA, 7), '19:00:00', '20:30:00'],
                [$nextWeekday(11, 5), '18:30:00', '20:00:00'],
            ],
        ],
        [
            'title' => 'Auftritt bei der Jahresfeier',
            'description' => 'Der Sportverein fragt uns für seine Jahresfeier an. Welcher Samstag passt?',
            'mode' => 'joint', 'type_id' => 3, 'visibility' => 'counts', 'status' => 'closed',
            'created' => $now->modify('-27 days')->setTime(9, 15), 'closed' => $now->modify('-20 days')->setTime(20, 5),
            'groups' => [1, 2],
            'options' => [[$fest, '15:00:00', '18:00:00'], [$plusDays($fest, 7), '15:00:00', '18:00:00'], [$plusDays($fest, 14), '15:00:00', '18:00:00']],
        ],
    ];

    $polls = $options = $pollGroups = $votes = $choices = $links = [];
    $pollId = $optionId = $voteId = 0;
    $winner = null;

    foreach ($definitions as $def) {
        $pollId++;
        $token = '';
        for ($i = 0; $i < 16; $i++) {
            $token .= sprintf('%02x', $random->int(0, 255));
        }
        $optionRows = [];
        foreach ($def['options'] as $sort => [$date, $start, $end]) {
            $optionId++;
            $optionRows[] = ['option_id' => $optionId, 'poll_id' => $pollId, 'option_date' => $date,
                'start_time' => $start, 'end_time' => $end, 'sort_order' => $sort];
        }
        $options = array_merge($options, $optionRows);
        $polls[] = [
            'poll_id' => $pollId, 'token' => $token, 'title' => $def['title'], 'description' => $def['description'],
            'mode' => $def['mode'], 'type_id' => $def['type_id'], 'visibility' => $def['visibility'],
            'expires_at' => pollDefaultExpiry(
                array_map(static fn (array $o): array => ['date' => $o['option_date']], $optionRows),
                new DateTimeImmutable('@0')   // ohne Uhr: immer der reine Standard
            )->format('Y-m-d H:i:s'),
            'status' => $def['status'], 'created_by' => 1, 'created_at' => $stamp($def['created']),
            'closed_at' => $def['closed'] !== null ? $stamp($def['closed']) : null,
        ];
        foreach ($def['groups'] as $groupId) {
            $pollGroups[] = ['poll_id' => $pollId, 'group_id' => $groupId, 'group_name' => $groupName[$groupId]];
        }

        // Wer abstimmt: ein Teil der aktiven Mitglieder der Gruppen. Gemeinsam gibt es
        // eine Stimme je Mitglied, je Gruppe eine je Gruppe. Die Stimmen liegen
        // zwischen Anlage und Abschluss bzw. dem Lauf.
        $end  = $def['closed'] ?? $now;
        $span = max(1, $end->getTimestamp() - $def['created']->getTimestamp() - 600);
        $seen = [];
        $pollVotes = [];
        foreach ($def['groups'] as $groupId) {
            foreach ($membersOf[$groupId] ?? [] as $memberId) {
                if (($def['mode'] === 'joint' && isset($seen[$memberId])) || !$random->chance(0.65)) {
                    continue;
                }
                $seen[$memberId] = true;
                $picked = [];
                foreach ($optionRows as $o) {
                    if ($random->chance(0.5)) {
                        $picked[] = $o['option_id'];
                    }
                }
                $voteId++;
                $at = $def['created']->modify('+' . (300 + $random->int(0, $span)) . ' seconds');
                $votes[] = ['vote_id' => $voteId, 'poll_id' => $pollId, 'member_id' => $memberId, 'group_id' => $groupId,
                    'scope_group_id' => $def['mode'] === 'per_group' ? $groupId : 0, 'updated_at' => $stamp($at)];
                $pollVotes[$voteId] = [$memberId, $picked];
                foreach ($picked as $oid) {
                    $choices[] = ['vote_id' => $voteId, 'option_id' => $oid];
                }
            }
        }

        if ($def['status'] === 'closed') {
            // Gewinner: die meisten Stimmen, bei Gleichstand der frühere Vorschlag.
            $count = array_fill_keys(array_column($optionRows, 'option_id'), 0);
            foreach ($pollVotes as [, $picked]) {
                foreach ($picked as $oid) {
                    $count[$oid]++;
                }
            }
            $best = max($count);
            $winnerOption = (int) array_key_first(array_filter($count, static fn (int $n): bool => $n === $best));
            $voters = [];
            foreach ($pollVotes as [$memberId, $picked]) {
                if (in_array($winnerOption, $picked, true)) {
                    $voters[] = $memberId;
                }
            }
            $winner = ['poll_id' => $pollId, 'option' => $winnerOption, 'closed' => $def['closed'], 'voters' => $voters,
                'row' => $optionRows[array_search($winnerOption, array_column($optionRows, 'option_id'), true)]];
        }
    }

    $appointment  = null;
    $newResponses = [];
    if ($winner !== null) {
        $row = $winner['row'];
        $appointment = [
            'appointment_id' => max(array_column($appointments, 'appointment_id')) + 1,
            'title'          => 'Auftritt Jahresfeier',
            'type_id'        => 3,
            'description'    => null,
            'date'           => $row['option_date'],
            'start_time'     => $row['start_time'],
            'end_time'       => $row['end_time'],
            'location'       => 'Vereinsheim Sportverein',
            'series_id'      => null,
            'is_detached'    => 0,
        ];
        $links[] = ['poll_id' => $winner['poll_id'], 'appointment_id' => $appointment['appointment_id'],
            'group_id' => null, 'option_id' => $winner['option']];

        // Zusagen der Wählenden, soweit sie zum Termin erwartet werden (wie beim Abschluss).
        $expected = [];
        foreach (demoExpectedPairs($members, $assignments, $membershipDates, [$appointment], $typeGroups, '9999-12-31') as $pair) {
            $expected[$pair['member_id']] = true;
        }
        $closedAt   = $stamp($winner['closed']);
        $responseId = $responses === [] ? 0 : max(array_column($responses, 'response_id'));
        foreach ($winner['voters'] as $memberId) {
            if (!isset($expected[$memberId])) {
                continue;
            }
            $newResponses[] = [
                'response_id' => ++$responseId, 'appointment_id' => $appointment['appointment_id'],
                'member_id' => $memberId, 'status' => 'yes', 'comment' => null, 'exception_id' => null,
                'status_changed_at' => $closedAt, 'updated_at' => $closedAt,
            ];
        }
    }

    return [
        'polls' => $polls, 'poll_options' => $options, 'poll_groups' => $pollGroups,
        'poll_votes' => $votes, 'poll_vote_choices' => $choices, 'poll_appointments' => $links,
        'appointment' => $appointment, 'responses' => $newResponses,
    ];
}

/** Einstellungen, die der Generator setzt. Werte als String wie in system_settings. */
function buildSettings(): array
{
    return [
        'organization_name'      => DEMO_ORG_NAME,
        'organization_logo'      => '',
        'primary_color'          => '#1F5FBF',
        'secondary_color'        => '#4CAF50',
        'worktime_enabled'       => '1',
        'station_pin_enabled'    => '1',
        'station_pin_min_length' => '4',
        'pagination_limit'       => '25',
        // Kategorie 'public' -- passend zu den fünf Registern, die der
        // Generator anlegt. Ohne diesen Schlüssel zeigt eine frisch
        // aufgesetzte Demo ueberall die Vorgabe "Untergruppe" ueber einer
        // Liste aus Floete, Klarinette, Trompete, Tenorhorn und Schlagzeug.
        'subgroup_label'         => 'Register',
        // Feiertage im Kalender und in der Serienvorschau. Die Serien des
        // Generators lassen die Feiertage desselben Bundeslands aus -- ohne
        // diesen Schlüssel zeigte der Kalender Lücken ohne Grund. Die Demo
        // sperrt Systemeinstellungen, ändern kann ihn dort niemand.
        'holiday_region'         => DEMO_HOLIDAY_REGION,
        // Terminabstimmung (FI-26): vorzeigbar, mit den Beispielen aus buildPolls().
        // Abstimmen sperrt der Demo-Wächter, die öffentliche Seite liest nur.
        'polls_enabled'          => '1',
    ];
}

/**
 * Konten und Geräte.
 *
 * Passwörter und Token stehen hier NICHT: seed.php hasht bzw. würfelt sie. Der
 * Plan nennt nur, welche Konten es gibt und woran sie hängen.
 */
function buildUsers(): array
{
    return [
        ['user_id' => 1, 'email' => 'admin@musterhausen.example',   'name' => 'Vereinsverwaltung', 'device_name' => null, 'role' => 'admin',   'device_type' => null, 'member_id' => null, 'is_active' => 1, 'account_status' => 'active', 'email_verified' => 1],
        ['user_id' => 2, 'email' => 'manager@musterhausen.example', 'name' => 'Schriftführung',    'device_name' => null, 'role' => 'manager', 'device_type' => null, 'member_id' => DEMO_MANAGER_MEMBER_ID, 'is_active' => 1, 'account_status' => 'active', 'email_verified' => 1],
        ['user_id' => 3, 'email' => 'user@musterhausen.example',    'name' => 'Mitglied',          'device_name' => null, 'role' => 'user',    'device_type' => null, 'member_id' => 1,    'is_active' => 1, 'account_status' => 'active', 'email_verified' => 1],
        ['user_id' => 4, 'email' => null, 'name' => null, 'device_name' => DEMO_STATION_NAME, 'role' => 'device', 'device_type' => 'kiosk',          'member_id' => null, 'is_active' => 1, 'account_status' => 'active', 'email_verified' => 0],
        ['user_id' => 5, 'email' => null, 'name' => null, 'device_name' => 'Proberaum',        'role' => 'device', 'device_type' => 'totp_location', 'member_id' => null, 'is_active' => 1, 'account_status' => 'active', 'email_verified' => 0],
        // Zweites Mitgliedskonto, ausschließlich für die Testsuiten. Es hängt
        // bewusst an einem Mitglied OHNE laufende Sitzung: Teilten sich Test und
        // Demo ein Konto, beendete jeder Testlauf den Timer, den das PWA-Bild
        // zeigen soll — und die Tests scheiterten an einer Sitzung, die sie nicht
        // erwarten. tests/config.php führt dieses Konto als Rolle "user".
        ['user_id' => 6, 'email' => 'user2@musterhausen.example',   'name' => 'Testmitglied',      'device_name' => null, 'role' => 'user',    'device_type' => null, 'member_id' => 2,    'is_active' => 1, 'account_status' => 'active', 'email_verified' => 1],
    ];
}

/**
 * Entfernt aus dem Bestand alles, was nach dem Zeitpunkt des Laufs ($now) läge.
 *
 * demoExpectedPairs() entscheidet nur nach dem Datum: Ein Termin heute um 19:30
 * zählt ab Mitternacht als vergangen und bekäme Anwesenheiten mit Ankunft um
 * 19:30. Genehmigungen tragen „Beginn + einige Tage“ und lägen bei kürzlich
 * vergangenen Terminen ebenfalls in der Zukunft.
 *
 * Die Prüfung geschieht nachträglich statt in demoExpectedPairs(), damit die
 * Ziehungen unverändert bleiben: Sonst hinge die Folge der Zufallswerte an der
 * Stunde des Laufs, und der stündlich zurückgesetzte Bestand sähe nach jedem
 * Reset anders aus. So fallen nur Einträge weg oder bleiben offen.
 *
 * - Anwesenheiten zu Terminen, die noch nicht begonnen haben, fallen weg,
 *   ebenso Zeitkorrekturen dazu. Entschuldigungen bleiben — sie dürfen vorab
 *   eingehen.
 * - Ein Antrag, dessen Entscheidung nach $now läge, bleibt offen (`pending`).
 * - Eine Arbeitszeit, deren Entscheidung nach $now läge, bleibt eingereicht
 *   (`submitted`); ihr approve-/reject-Eintrag in der Auditspur entfällt.
 *
 * @return array{0: array, 1: array, 2: array{sessions: array, log: array}}
 */
function demoDropFuture(array $records, array $exceptions, array $work, array $appointments, string $now): array
{
    $notStarted = [];
    foreach ($appointments as $a) {
        if ("{$a['date']} {$a['start_time']}" > $now) {
            $notStarted[$a['appointment_id']] = true;
        }
    }

    $records = array_values(array_filter($records, fn ($r) => !isset($notStarted[$r['appointment_id']])));

    $keptExceptions = [];
    foreach ($exceptions as $e) {
        if ($e['exception_type'] === 'time_correction' && isset($notStarted[$e['appointment_id']])) {
            continue;
        }
        if ($e['approved_at'] !== null && $e['approved_at'] > $now) {
            $e['status']      = 'pending';
            $e['approved_by'] = null;
            $e['approved_at'] = null;
        }
        $keptExceptions[] = $e;
    }

    $reopened = [];
    foreach ($work['sessions'] as $i => $s) {
        if ($s['approved_at'] !== null && $s['approved_at'] > $now) {
            $work['sessions'][$i]['status']      = 'submitted';
            $work['sessions'][$i]['approved_by'] = null;
            $work['sessions'][$i]['approved_at'] = null;
            $reopened[$s['session_id']]          = true;
        }
    }
    $work['log'] = array_values(array_filter(
        $work['log'],
        fn ($l) => !(isset($reopened[$l['session_id']]) && in_array($l['action'], ['approve', 'reject'], true))
    ));

    return [$records, $keptExceptions, $work];
}

/**
 * Der vollständige Bestand.
 *
 * Ein Aufruf, ein Zufallsgenerator, eine Reihenfolge — damit derselbe Saat
 * denselben Bestand ergibt. Wird hier eine Zeile eingefügt, verschiebt sich alles
 * Nachfolgende; das ist gewollt und der Grund, warum die Reihenfolge feststeht.
 *
 * Reproduzierbarkeit hängt an Saat und Stichtag ($referenceDate) — mit einer
 * Ausnahme: Der Start der einen laufenden Arbeitszeitsitzung (siehe
 * buildWorkSessions()) hängt zusätzlich an $referenceTime, dem Zeitpunkt des
 * Laufs. Außerdem verwirft bzw. öffnet demoDropFuture(), was nach diesem
 * Zeitpunkt läge — die Ziehungen selbst bleiben davon unberührt.
 *
 * Nach allen Ziehungen hängt diese Funktion einen kommenden Auftritt an — den
 * aus buildFutureConcert() (FI-1). Die übrigen künftigen Termine stammen aus
 * den Serien (buildAppointmentSeries()).
 */
function buildDemoPlan(int $seed, string $referenceDate, string $referenceTime = '12:00:00'): array
{
    $random = new DemoRandom($seed);

    $members        = buildMembers($random, $referenceDate);
    $appointments   = buildAppointments($random, $referenceDate);
    $activities     = buildActivityTypes();
    $activityGroups = buildActivityTypeGroups();
    $typeGroups     = buildAppointmentTypeGroups();

    $records    = buildRecords($random, $members['members'], $members['assignments'], $members['membership_dates'], $appointments, $typeGroups, $referenceDate);
    $exceptions = buildExceptions($random, $members['members'], $members['assignments'], $members['membership_dates'], $appointments, $typeGroups, $records, $referenceDate);
    $work       = buildWorkSessions($random, $members['members'], $members['assignments'], $members['membership_dates'], $appointments, $typeGroups, $activityGroups, $referenceDate, $referenceTime);

    // Ohne Ziehung: verwirft, was nach dem Lauf läge. Die Ziehungen oben
    // bleiben dadurch unverändert, siehe demoDropFuture().
    [$records, $exceptions, $work] = demoDropFuture($records, $exceptions, $work, $appointments, "{$referenceDate} {$referenceTime}");

    // Erst nach allen Ziehungen oben -- siehe buildAppointmentResponses().
    $appointments[] = buildFutureConcert($appointments, $referenceDate);
    $responses      = buildAppointmentResponses($random, $members['members'], $members['assignments'], $members['membership_dates'], $appointments, $typeGroups, $records, $referenceDate, $referenceTime);

    // Als Allerletztes, wie der kommende Auftritt: Die Ziehungen der Abstimmungen
    // dürfen die Folge aller anderen nicht verschieben. Der übernommene Auftritt der
    // abgeschlossenen Abstimmung hängt an die Termine, seine Zusagen an die Rückmeldungen.
    $polls = buildPolls($random, $members['members'], $members['assignments'], $members['membership_dates'], $appointments, $typeGroups, buildGroups(), $responses, $referenceDate, $referenceTime);
    if ($polls['appointment'] !== null) {
        $appointments[] = $polls['appointment'];
    }
    $responses = array_merge($responses, $polls['responses']);

    return [
        'settings'                 => buildSettings(),
        'groups'                   => buildGroups(),
        'members'                  => $members['members'],
        'subgroup_parents'         => buildSubgroupParents(),
        'member_group_assignments' => $members['assignments'],
        'membership_dates'         => $members['membership_dates'],
        'users'                    => buildUsers(),
        'appointment_types'        => buildAppointmentTypes(),
        'appointment_type_groups'  => $typeGroups,
        'appointment_series'       => buildAppointmentSeries($referenceDate)['series'],
        'activity_types'           => $activities,
        'activity_type_groups'     => $activityGroups,
        'appointments'             => $appointments,
        'records'                  => $records,
        'exceptions'               => $exceptions,
        'appointment_responses'    => $responses,
        'work_sessions'            => $work['sessions'],
        'work_session_log'         => $work['log'],
        'polls'                    => $polls['polls'],
        'poll_options'             => $polls['poll_options'],
        'poll_groups'              => $polls['poll_groups'],
        'poll_votes'               => $polls['poll_votes'],
        'poll_vote_choices'        => $polls['poll_vote_choices'],
        'poll_appointments'        => $polls['poll_appointments'],
    ];
}
