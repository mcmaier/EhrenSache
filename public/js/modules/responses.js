/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 *
 * Copyright (c) 2026 Martin Maier
 *
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 */

import { API_BASE } from '../config.js';
import { apiCall, isAdminOrManager, currentUser } from './api.js';
import { showToast, showConfirm, showReasonDialog, invalidateCache, subgroupLabel } from './ui.js';
import { escapeHtml, translateExceptionStatus } from './utils.js';
import { registerActions } from './actions.js';
import { isFeatureOn } from './features.js';
import { openShareDialog } from './share.js';
// Kreisimport (appointments.js importiert von hier): unbedenklich, weil
// refreshAppointmentsKeepPage erst beim Schliessen des Modals gerufen wird,
// nie beim Laden des Moduls.
import { refreshAppointmentsKeepPage } from './appointments.js';
import { groupingAvailableStages, groupingSections, groupingDuplicateCount, groupingStatusCounts, groupingSectionHeaderHtml, groupingStored, groupingStore, GROUPING_KEY_RESPONSES } from './grouping.js';

// ============================================
// TERMINRUECKMELDUNG (FI-1)
// Spec: docs/superpowers/specs/2026-09-14-terminrueckmeldung-design.md
//
// Kein dataCache: Rueckmeldungen sollen aktuell sein, und der Abruf je
// Termin ist klein. Nach einer Aenderung wird nur die Terminliste des
// Jahres invalidiert, damit ihre Summen stimmen.
// ============================================

export const RESPONSE_LABELS = { yes: 'Zusage', maybe: 'Unsicher', no: 'Absage', open: 'Ohne Antwort' };
export const RESPONSE_ICONS = { yes: '✓', maybe: '?', no: '✗', open: '—' };

// Reihenfolge der Ampel-Chips in Terminliste und Modal (yes/maybe/no/open).
const CHIP_ORDER = ['yes', 'maybe', 'no', 'open'];

let current = null;          // letzte API-Antwort des offenen Modals
let currentFilter = 'all';

// Aufgeklappte Abschnitte der Rückmeldeliste (Spec 2026-10-02, Abschnitt 6),
// Schlüssel = section.key. Wird beim Öffnen eines anderen Termins und beim
// Wechsel der Gliederungsstufe geleert -- Schlüssel gelten nur je Stufe.
const expandedSections = new Set();

/** Unter jedem aktiven Filter zählt alles als aufgeklappt (und ist nicht umschaltbar), sonst der gemerkte Zustand. */
function isSectionExpanded(key) {
    return currentFilter !== 'all' || expandedSections.has(key);
}

// OI-63: Schutzschritt gegen einen Fehlklick auf die fremde Rueckmeldung
// eines anderen Mitglieds. Das Modal oeffnet gesperrt und sperrt sich beim
// naechsten Oeffnen wieder zu -- pro Dialogoeffnung, nicht pro Zeile. Die
// eigene Zeile des Verwalters (isOwnMember()) bleibt davon unberuehrt.
let locked = true;

// Race-Schutz: reloadResponses() wird mehrfach ueberlappend aufgerufen
// (schneller Klick auf mehrere Termine, Aenderung waehrend ein Abruf laeuft).
// loadToken zaehlt jeden Abruf durch, openAppointmentId haelt fest, welcher
// Termin gerade im Modal steht -- nur die aktuellste Antwort fuer den noch
// offenen Termin darf current ueberschreiben.
let loadToken = 0;
let openAppointmentId = null;

// Nach einer Aenderung wird NICHT sofort die ganze Terminliste neu geladen
// (das waere pro Klick in der Tabelle ein weiterer API-Aufruf). Stattdessen
// nur die Anfrage-Zwischenspeicher des Jahres verwerfen und einmal beim
// Schliessen des Modals nachladen, wenn sich tatsaechlich etwas geaendert hat.
let listDirty = false;

function formatDateTimeDe(mysql) {
    if (!mysql) return '';
    const d = new Date(mysql.replace(' ', 'T'));
    return `${d.toLocaleDateString('de-DE')} ${d.toTimeString().substring(0, 5)}`;
}

/** Ausgeschriebener Tooltip-Text der Ampel, z.B. fuer title/aria-label. */
export function responseSummaryTitle(summary) {
    return `${Number(summary.yes)} Zusagen · ${Number(summary.maybe)} unsicher · `
        + `${Number(summary.no)} Absagen · ${Number(summary.open)} ohne Antwort`;
}

/**
 * Chip-Gruppe der Ampel (Zusage/Unsicher/Absage/Ohne Antwort). `large` schaltet
 * die beschriftete Modal-Variante ein (Terminliste bleibt bei Icon + Zahl).
 */
export function responseChipsHtml(summary, { large = false, skip = [] } = {}) {
    const chips = CHIP_ORDER.filter(key => !skip.includes(key)).map(key => {
        const count = Number(summary[key] ?? 0);
        const zero = count === 0 ? ' is-zero' : '';
        const label = large ? `<span class="response-chip__label">${RESPONSE_LABELS[key]}</span>` : '';
        return `<span class="response-chip response-chip--${key}${zero}">${label}`
            + `<span class="response-chip__icon" aria-hidden="true">${RESPONSE_ICONS[key]}</span>`
            + `<span class="response-chip__count">${count}</span></span>`;
    }).join('');
    return `<span class="response-chip-group${large ? ' response-chip-group--lg' : ''}">${chips}</span>`;
}

/**
 * Filter-Chips der Verwalter-Tabelle: dieselben beschrifteten Chips wie der
 * Summenblock, aber als Knöpfe mit "Alle" davor -- Anzeige und Filter in einem
 * (wie die Status-Chips des Dashboards, OI-86). Ein zweiter Klick auf den
 * aktiven Chip hebt den Filter wieder auf. Die Zahl ohne Zugang (OI-109)
 * steht im Chip "Ohne Antwort", dort, wo sie vorher im Filterknopf stand.
 */
function responseFilterChipsHtml(summary, noAccessCount) {
    const total = CHIP_ORDER.reduce((sum, key) => sum + Number(summary[key] ?? 0), 0);
    const chip = (key, cls, inner) => {
        const active = currentFilter === key;
        const target = active && key !== 'all' ? 'all' : key;
        return `<button type="button" class="response-chip response-chip--btn ${cls}${active ? ' is-active' : ''}"
                aria-pressed="${active ? 'true' : 'false'}" data-action="filter-responses" data-value="${escapeHtml(target)}" data-chip="${escapeHtml(key)}">${inner}</button>`;
    };
    const all = chip('all', 'response-chip--all',
        `<span class="response-chip__label">Alle</span><span class="response-chip__count">${total}</span>`);
    const status = CHIP_ORDER.map(key => {
        const count = Number(summary[key] ?? 0);
        const note = key === 'open' && noAccessCount > 0
            ? `<span class="response-chip__note">davon ${Number(noAccessCount)} ohne Zugang</span>` : '';
        return chip(key, `response-chip--${key}${count === 0 ? ' is-zero' : ''}`,
            `<span class="response-chip__label">${RESPONSE_LABELS[key]}</span>`
            + `<span class="response-chip__icon" aria-hidden="true">${RESPONSE_ICONS[key]}</span>`
            + `<span class="response-chip__count">${count}</span>${note}`);
    }).join('');
    return `<span class="response-chip-group response-chip-group--lg" role="group" aria-label="Nach Rückmeldung filtern">${all}${status}</span>`;
}

/** Summenblock des Modals: beschriftete Chips plus gestapelter Balken. Für
 * Verwalter sind die Chips zugleich der Filter (responseFilterChipsHtml()). */
function responseSummaryBlock(summary, { filterable = false, noAccessCount = 0 } = {}) {
    const total = CHIP_ORDER.reduce((sum, key) => sum + Number(summary[key] ?? 0), 0);
    const bar = total > 0 ? `
        <div class="response-bar" role="img" aria-label="${responseSummaryTitle(summary)}">
            ${CHIP_ORDER.filter(key => Number(summary[key]) > 0).map(key =>
                `<span class="response-bar__seg response-bar__seg--${key}" style="width:${(Number(summary[key]) / total * 100).toFixed(2)}%"></span>`
            ).join('')}
        </div>` : '';
    const chips = filterable
        ? responseFilterChipsHtml(summary, noAccessCount)
        : responseChipsHtml(summary, { large: true });
    return `<div class="response-summary">${chips}</div>${bar}`;
}

/** Zelle der Terminliste. */
export function responseSummaryCell(apt) {
    if (!apt.responses) {
        return '<span class="response-none">–</span>';
    }
    const own = apt.responses.own
        ? ` <span class="response-own response-own--${apt.responses.own}" title="Eigene Rückmeldung: ${RESPONSE_LABELS[apt.responses.own]}">${RESPONSE_ICONS[apt.responses.own]}</span>`
        : '';
    const title = responseSummaryTitle(apt.responses);
    const chips = responseChipsHtml(apt.responses);

    // Wer selbst nicht zu diesem Termin erwartet wird und auch nicht
    // verwaltet, bekommt keine anklickbare Zelle -- das Modal wuerde ihm
    // ohnehin nur eine leere oder fremde Mitgliederliste zeigen.
    if (!apt.responses.expected && !isAdminOrManager) {
        return `<span class="response-summary-text" title="${title}">${chips}</span>${own}`;
    }

    return `<button type="button" class="response-summary-btn" data-action="open-responses-modal" data-id="${Number(apt.appointment_id)}" title="${title}">${chips}</button>${own}`;
}

export async function openResponsesModal(appointmentId) {
    currentFilter = 'all';
    if (openAppointmentId !== appointmentId) expandedSections.clear();
    locked = true;
    openAppointmentId = appointmentId;
    document.getElementById('responsesModalBody').innerHTML = '<p class="loading">Lade Rückmeldungen...</p>';
    document.getElementById('responsesModal').classList.add('active');
    await reloadResponses(appointmentId);
}

export function closeResponsesModal() {
    document.getElementById('responsesModal').classList.remove('active');
    current = null;
    openAppointmentId = null;

    // Erst jetzt, statt nach jeder einzelnen Aenderung, die Terminliste
    // nachladen -- auf der bereits angezeigten Seite, ohne den Aufruf,
    // wenn im Modal gar nichts geaendert wurde.
    if (listDirty) {
        listDirty = false;
        // Offene Punkte im Profil (FI-17) hoeren darauf.
        document.dispatchEvent(new CustomEvent('responses:changed'));
        refreshAppointmentsKeepPage();
    }
}

async function reloadResponses(appointmentId) {
    const token = ++loadToken;
    const result = await apiCall('appointment_responses', 'GET', null, { appointment_id: appointmentId });

    // Waehrend des Abrufs wurde das Modal geschlossen, ein anderer Termin
    // geoeffnet, oder ein neuerer Abruf fuer denselben Termin gestartet:
    // diese Antwort ist ueberholt und darf current nicht mehr anfassen.
    if (token !== loadToken || openAppointmentId !== appointmentId) {
        return;
    }

    if (!result || !result.success) {
        closeResponsesModal();   // apiCall hat den Fehler bereits gemeldet
        return;
    }
    current = result;
    renderResponsesModal();
}

function deadlineText(data) {
    if (data.started) {
        // Unterscheidung nach Kalendertag, nicht nach Uhrzeit: ein heute
        // begonnener Termin bekommt weiterhin den alten Text, ein laengst
        // vergangener einen eigenen -- der bisherige Text wirkte sonst auch
        // Wochen spaeter noch, als koennte man gleich mitmachen.
        const heute = new Date();
        const heuteStr = `${heute.getFullYear()}-${String(heute.getMonth() + 1).padStart(2, '0')}-${String(heute.getDate()).padStart(2, '0')}`;
        if (data.appointment.date < heuteStr) {
            return 'Der Termin ist vorbei – Rückmeldungen sind abgeschlossen.';
        }
        return 'Der Termin hat begonnen.';
    }
    const deadline = new Date(data.settings.deadline.replace(' ', 'T'));
    return deadline < new Date()
        ? 'Frist abgelaufen – Änderung wird als kurzfristig vermerkt.'
        : `Rückmeldung bis ${formatDateTimeDe(data.settings.deadline)} Uhr`;
}

function renderResponsesModal() {
    const data = current;
    const apt = data.appointment;
    const date = new Date(apt.date + 'T00:00:00').toLocaleDateString('de-DE');

    document.getElementById('responsesModalTitle').textContent =
        `Rückmeldungen: ${apt.title} (${date}, ${apt.start_time.substring(0, 5)})`;

    let html = `<p class="response-deadline">${escapeHtml(deadlineText(data))}</p>`;
    const filterable = isAdminOrManager && Boolean(data.members);
    // OI-109: aus derselben Quelle wie die Tabelle, damit Chip und Zeilen passen.
    const noAccessCount = filterable
        ? data.members.filter(m => m.status === null && m.has_access === false).length : 0;
    html += responseSummaryBlock(data.summary, { filterable, noAccessCount });

    if (data.expected) html += ownResponseHtml(data);
    if (data.comparison) html += comparisonHtml(data.comparison);
    if (data.members) html += isAdminOrManager ? managerTableHtml(data) : namesListHtml(data.members);

    document.getElementById('responsesModalBody').innerHTML = html;
    document.getElementById('responsesPrintButton').hidden = !isAdminOrManager;
    // FI-28: Teilen nur, wenn der Server einen Text liefert (Verwalter, vor Beginn).
    document.getElementById('responsesShareButton').hidden = !data.share;
}

function ownResponseHtml(data) {
    // G7: Ein vergangener Termin bekommt keine Bedienelemente mehr (Formular
    // waere nutzlos), nur noch eine kompakte, lesende Zeile.
    if (data.started) {
        return ownResponseCompactHtml(data);
    }

    const own = data.own;
    const buttons = ['yes', 'maybe', 'no'].map(s => `
        <button type="button" class="response-segment__btn response-segment__btn--${s}${own?.status === s ? ' is-active' : ''}"
                aria-pressed="${own?.status === s ? 'true' : 'false'}"
                data-action="set-own-response" data-value="${escapeHtml(s)}">${RESPONSE_ICONS[s]} ${RESPONSE_LABELS[s]}</button>`).join('');

    // G6: "kurzfristig" nur bei einer Absage zeigen -- Spec 3.4 spricht von
    // Absagen, is_late bleibt in der API fuer jeden Status unveraendert.
    return `
        <div class="response-own-block">
            <h3>Meine Rückmeldung ${own?.status === 'no' && own?.is_late ? '<span class="response-late">kurzfristig</span>' : ''}</h3>
            <div class="response-segment">${buttons}</div>
            <div class="form-group">
                <label for="responseOwnComment">Bemerkung</label>
                <textarea id="responseOwnComment" rows="2" maxlength="255">${escapeHtml(own?.comment ?? '')}</textarea>
                ${data.settings.require_excuse ? '<small class="input-hint">Eine Absage wird als Entschuldigung eingereicht und braucht eine Begründung.</small>' : ''}
                ${own?.excuse_state ? `<small class="input-hint">Entschuldigung: ${escapeHtml(translateExceptionStatus(own.excuse_state))}</small>` : ''}
            </div>
            ${own ? `
                <div class="response-own-actions">
                    <button type="button" class="btn-secondary" data-action="save-own-comment">Bemerkung speichern</button>
                    <button type="button" class="btn-cancel" data-action="withdraw-own-response">Zurücknehmen</button>
                </div>` : ''}
        </div>`;
}

/**
 * G7: Kompakte, nur lesende Zeile der eigenen Rueckmeldung fuer einen
 * bereits begonnenen/vergangenen Termin -- ersetzt Segmentgruppe, Textfeld
 * und Aktionen dort vollstaendig. statusBadge() liefert denselben Badge wie
 * die Verwaltungstabelle, auch "keine Antwort" fuer einen fehlenden Datensatz.
 */
function ownResponseCompactHtml(data) {
    const own = data.own;
    const late = own?.status === 'no' && own?.is_late
        ? ' <span class="response-late">kurzfristig</span>' : '';
    const comment = own?.comment
        ? ` <span class="response-own-compact__comment">${escapeHtml(own.comment)}</span>` : '';
    const excuse = own?.excuse_state
        ? ` <span class="response-own-compact__excuse">Entschuldigung: ${escapeHtml(translateExceptionStatus(own.excuse_state))}</span>` : '';

    return `
        <div class="response-own-block response-own-block--compact">
            <p class="response-own-compact"><strong>Meine Rückmeldung:</strong> ${statusBadge(own?.status ?? null)}${late}${comment}${excuse}</p>
        </div>`;
}

function comparisonHtml(c) {
    const tiles = [
        ['yes_present', 'Zugesagt und gekommen', c.yes_present],
        ['yes_absent', 'Zugesagt, nicht gekommen', c.yes_absent],
        ['no_present', 'Abgesagt, trotzdem da', c.no_present],
        ['open', 'Keine Antwort', c.none_present + c.none_absent],
    ];

    return `<div class="response-tiles">${tiles.map(([filter, label, count]) => `
        <button type="button" class="response-tile${currentFilter === filter ? ' is-active' : ''}"
                aria-pressed="${currentFilter === filter ? 'true' : 'false'}" data-action="filter-responses" data-value="${escapeHtml(filter)}">
            <span class="response-tile__count">${Number(count)}</span>
            <span class="response-tile__label">${label}</span>
        </button>`).join('')}</div>`;
}

function matchesFilter(m, filter) {
    switch (filter) {
        case 'yes':
        case 'maybe':
        case 'no':          return m.status === filter;
        case 'open':        return m.status === null;
        case 'yes_present': return m.status === 'yes' && m.present === true;
        case 'yes_absent':  return m.status === 'yes' && m.present === false;
        case 'no_present':  return m.status === 'no' && m.present === true;
        default:            return true;
    }
}

function statusBadge(status) {
    return status === null
        ? '<span class="response-badge response-badge--none">keine Antwort</span>'
        : `<span class="response-badge response-badge--${status}">${RESPONSE_LABELS[status]}</span>`;
}

/**
 * OI-63: True, wenn memberId der eingeloggte Verwalter selbst ist -- der
 * Dirigent kann auch in der eigenen Terminart erwartet sein und steht dann
 * mit in data.members. Seine eigene Zeile bleibt ohne Entsperren bedienbar,
 * genau wie ownResponseHtml() das fuer ihn ausserhalb der Tabelle waere.
 */
function isOwnMember(memberId) {
    return currentUser?.member_id != null && Number(memberId) === Number(currentUser.member_id);
}

/** Vier quadratische Icon-Aktionen (Zusage/Unsicher/Absage/Zuruecknehmen) je Mitgliederzeile. */
function memberActionButtons(m) {
    const memberLabel = `${escapeHtml(m.name)} ${escapeHtml(m.surname)}`;
    // OI-63: gesperrt und keine eigene Zeile -- Knoepfe bleiben sichtbar,
    // aber bedienungsunfaehig, mit erklaerendem Titel statt des normalen.
    const disabled = locked && !isOwnMember(m.member_id);
    const disabledAttr = disabled ? ' disabled' : '';
    const lockedTitle = 'Zum Ändern zuerst entsperren';

    const buttons = ['yes', 'maybe', 'no'].map(s => {
        const active = m.status === s;
        const title = disabled ? lockedTitle : `${RESPONSE_LABELS[s]} für ${memberLabel} setzen`;
        return `<button type="button" class="action-btn btn-icon response-action response-action--${s}${active ? ' is-active' : ''}"
                    aria-pressed="${active ? 'true' : 'false'}"
                    title="${title}"
                    aria-label="${RESPONSE_LABELS[s]} für ${memberLabel} setzen"
                    data-action="set-member-response" data-id="${Number(m.member_id)}" data-value="${escapeHtml(s)}"${disabledAttr}>${RESPONSE_ICONS[s]}</button>`;
    }).join('');

    const reset = m.status !== null
        ? `<button type="button" class="action-btn btn-icon response-action response-action--reset"
                title="${disabled ? lockedTitle : `Rückmeldung für ${memberLabel} zurücknehmen`}"
                aria-label="Rückmeldung für ${memberLabel} zurücknehmen"
                data-action="set-member-response" data-id="${Number(m.member_id)}" data-value="delete"${disabledAttr}>↺</button>`
        : '';

    return buttons + reset;
}

/**
 * Umschalter des Schutzschritts (OI-63): oeffnet gesperrt, ein Klick
 * entsperrt alle fremden Zeilen der Tabelle bis das Modal erneut geoeffnet
 * wird. Reiner UI-Baustein -- die eigentliche Sperre sitzt als Guard in
 * setMemberResponse(), nicht nur im disabled-Attribut der Knoepfe.
 */
function responseLockToggleHtml() {
    // Nur das Symbol, im Spaltenkopf "Aktion" -- direkt ueber den Knoepfen,
    // die es sperrt. Der Text steht in title und aria-label.
    const label = locked ? 'Bearbeiten fremder Rückmeldungen entsperren' : 'Fremde Rückmeldungen wieder sperren';
    return `<button type="button" id="responsesLockToggle" class="response-lock-toggle${locked ? '' : ' is-unlocked'}"
                aria-pressed="${locked ? 'false' : 'true'}" aria-label="${label}" title="${label}"
                data-action="toggle-responses-lock">${locked ? '🔒' : '🔓'}</button>`;
}

export function toggleResponsesLock() {
    locked = !locked;
    if (current) renderResponsesModal();
}

// OI-109: Tooltip des Kennzeichens "kein Zugang" in der Verwalter-Tabelle.
const NO_ACCESS_TITLE = 'Kein aktives Benutzerkonto – Rückmeldung nur durch die Verwaltung';

/** Baut die volle Tabellenzeile eines Mitglieds -- steht ein Mitglied in
 * mehreren Abschnitten (Gruppe/Untergruppe), bekommt es je Abschnitt eine
 * eigene, vollstaendige Zeile mit Aktionsknoepfen statt nur einen Namen. */
function managerMemberRowHtml(m, started) {
    const excuse = m.excuse_state
        ? `<br><small>Entschuldigung: ${escapeHtml(translateExceptionStatus(m.excuse_state))}</small>` : '';
    // OI-109: offen und ohne Zugang. Strikt auf false -- ein aelterer Server
    // ohne das Feld zeigt nichts an.
    const noAccess = m.status === null && m.has_access === false
        ? ` <span class="response-no-access" title="${escapeHtml(NO_ACCESS_TITLE)}">kein Zugang</span>` : '';

    // G6: "kurzfristig" nur bei einer Absage.
    return `<tr>
                <td>${escapeHtml(m.surname)}, ${escapeHtml(m.name)}</td>
                <td>${statusBadge(m.status)}${noAccess}${m.status === 'no' && m.is_late ? ' <span class="response-late">kurzfristig</span>' : ''}${excuse}</td>
                <td>${escapeHtml(m.comment ?? '')}</td>
                <td>${escapeHtml(formatDateTimeDe(m.status_changed_at))}</td>
                ${started ? `<td>${m.present ? 'anwesend' : '–'}</td>` : ''}
                <td class="actions-cell">${memberActionButtons(m)}</td>
            </tr>`;
}

/**
 * Verwalter-Tabelle (admin/manager): derselbe Umschalter, derselbe
 * Speicherschluessel (GROUPING_KEY_RESPONSES) und dieselbe Vorgabe ('group')
 * wie namesListHtml() -- der Dirigent mit Manager-Konto ist der eigentliche
 * Anlass des Vorhabens, und die Wahl darf beim Rollenwechsel zwischen
 * Verwalter- und Namensliste nicht springen. Die Stufen-Verfuegbarkeit
 * richtet sich nach ALLEN Mitgliedern (data.members), nicht nach dem
 * aktuellen Filter -- sonst wuerde "Untergruppe" verschwinden, sobald der
 * Filter "Keine Antwort" zufaellig niemanden mit Untergruppe zeigt.
 */
function managerTableHtml(data) {
    // Spalte „Anwesenheit“ nur mit eingeschalteter Anwesenheit (OI-62, Etappe 2).
    const started = data.started && isFeatureOn('attendance');
    const colspan = started ? 6 : 5;
    const filtered = data.members.filter(m => matchesFilter(m, currentFilter));

    const stages = groupingAvailableStages(data.members);
    const stage  = groupingStored(GROUPING_KEY_RESPONSES, stages, 'group');
    // "Ohne Gruppe" nur bei der Stufe 'group' -- bei 'subgroup' zeigt der
    // Sammelabschnitt das eingestellte Wort (z.B. "Ohne Register").
    const emptyLabel = stage === 'subgroup' ? `Ohne ${subgroupLabel()}` : 'Ohne Gruppe';
    const sections = groupingSections(filtered, stage, emptyLabel);
    // Zahlen der Kopfzeile je Abschnitt aus ALLEN Mitgliedern des Abschnitts
    // (Spec 5.2): Bei aktivem Filter "Keine Antwort" stuende sonst "0 von 2"
    // ueber einem Register, in dem vier von sechs zugesagt haben.
    const sectionCounts = new Map(groupingSections(data.members, stage, emptyLabel).map(s => [
        s.key,
        groupingStatusCounts(s.members),
    ]));
    const duplicates = groupingDuplicateCount(filtered, stage);

    let hint = '';
    if (duplicates > 0) {
        const text = duplicates === 1 ? '1 Mitglied steht' : `${duplicates} Mitglieder stehen`;
        hint = `<p class="list-grouping-hint">${text} in mehreren Abschnitten.</p>`;
    }

    const rows = sections.map(section => {
        // Alphabetisch: flache Liste ohne Kopfzeile
        if (section.label === null) {
            return section.members.map(m => managerMemberRowHtml(m, started)).join('');
        }
        const counts = sectionCounts.get(section.key) ?? groupingStatusCounts(section.members);
        const expanded = isSectionExpanded(section.key);
        const groupRow = `<tr class="response-group-row"><td colspan="${colspan}">${groupingSectionHeaderHtml({
            key: section.key, label: section.label, counts, expanded, disabled: currentFilter !== 'all',
            chipsHtml: responseChipsHtml(counts) })}</td></tr>`;
        return groupRow + (expanded ? section.members.map(m => managerMemberRowHtml(m, started)).join('') : '');
    }).join('');

    return `
        ${responsesToolbarHtml(responsesGroupingSwitcher(stages, stage), toggleAllSectionsHtml(stage, sectionKeys(data.members, stage, emptyLabel)))}${hint}
        <div class="data-table">
            <table>
                <thead><tr>
                    <th>Name</th><th>Rückmeldung</th><th>Bemerkung</th><th>Zeitpunkt</th>
                    ${started ? '<th>Anwesenheit</th>' : ''}<th class="response-actions-head">Aktion ${responseLockToggleHtml()}</th>
                </tr></thead>
                <tbody>${rows || `<tr><td colspan="${colspan}" class="loading">Keine Einträge für diese Auswahl</td></tr>`}</tbody>
            </table>
        </div>`;
}

/** Ein Namens-Chip, nach Status eingefaerbt und mit Icon-Praefix statt nur
 * Farbe (Kontrast/Nicht-nur-Farbe) -- wie responseNameChip() in der PWA. */
function responseNameChip(m) {
    const key = m.status ?? 'open';
    return `<span class="response-name-chip response-name-chip--${key}">${RESPONSE_ICONS[key]} ${escapeHtml(m.name)} ${escapeHtml(m.surname)}</span>`;
}

/** Umschalter Alphabetisch/Gruppe/Untergruppe -- ueber der Namensliste UND
 * der Verwalter-Tabelle, dieselbe Gestaltung an beiden Stellen (Spec 6.1). */
function responsesGroupingSwitcher(stages, stage) {
    if (stages.length <= 1) return '';
    const stageLabels = { alpha: 'Alphabetisch', group: 'Gruppe', subgroup: escapeHtml(subgroupLabel()) };
    const buttons = stages.map(s => `
        <button type="button" class="list-grouping__btn${stage === s ? ' is-active' : ''}"
                aria-pressed="${stage === s ? 'true' : 'false'}"
                data-action="set-responses-grouping" data-value="${escapeHtml(s)}">${stageLabels[s]}</button>`).join('');
    return `<div class="list-grouping">${buttons}</div>`;
}

/** Eine Zeile unter den Chips: Gliederung links, "Alle aufklappen" rechts. */
function responsesToolbarHtml(switcher, toggleAll) {
    if (!switcher && !toggleAll) return '';
    return `<div class="response-toolbar">${switcher}${toggleAll}</div>`;
}

/** Schlüssel der Abschnitte, wie sie die Anzeige bildet (ungefiltert). */
function sectionKeys(members, stage, emptyLabel) {
    return groupingSections(members, stage, emptyLabel).map(s => s.key);
}

/** Knopf "Alle aufklappen/zuklappen" über der Liste; bei alphabetischer Stufe gibt es keine Abschnitte. */
function toggleAllSectionsHtml(stage, keys) {
    if (stage === 'alpha' || keys.length === 0 || currentFilter !== 'all') return '';
    const allOpen = keys.every(isSectionExpanded);
    return `<button type="button" class="list-grouping__btn list-grouping__toggle-all" data-action="toggle-all-response-sections">${allOpen ? 'Alle zuklappen' : 'Alle aufklappen'}</button>`;
}

/** Klick auf "Alle aufklappen/zuklappen": gleiche Stufe wie die Anzeige. */
function toggleAllResponseSections() {
    if (!current || !current.members || currentFilter !== 'all') return;
    const members = current.members;
    const stage = groupingStored(GROUPING_KEY_RESPONSES, groupingAvailableStages(members), 'group');
    const emptyLabel = stage === 'subgroup' ? `Ohne ${subgroupLabel()}` : 'Ohne Gruppe';
    const keys = sectionKeys(members, stage, emptyLabel);
    const allOpen = keys.every(key => expandedSections.has(key));
    if (allOpen) keys.forEach(key => expandedSections.delete(key));
    else keys.forEach(key => expandedSections.add(key));
    renderKeepingFocus();
}

/** Rendert das Modal neu und setzt den Fokus auf den gleichen Knopf zurück (Kopfzeile je Schlüssel, sonst der Alle-Knopf). */
function renderKeepingFocus(key) {
    renderResponsesModal();
    const selector = key === undefined
        ? '.list-grouping__toggle-all'
        : `.section-head[data-key="${CSS.escape(key)}"]`;
    document.getElementById('responsesModalBody').querySelector(selector)?.focus();
}

/**
 * Antworten anderer Mitglieder (Rolle user, names_visible): gegliedert nach
 * dem gewaehlten Umschalter statt fest nach Terminart-Gruppe -- denselben
 * Umschalter fuehrt seit Commit 6d08a05 auch die PWA (public/checkin/js/app.js),
 * dort als eigene, absichtlich gleich gehaltene Fassung der grouping.js-
 * Funktionen, weil die PWA kein Modulsystem hat. Vorgabe 'group', ausser es
 * gibt Untergruppen (groupingStored()). Je
 * Abschnitt eine Kopfzeile mit Balken (groupingSectionHeaderHtml(), Zahlen aus
 * allen Mitgliedern des Abschnitts); die Abschnitte sind einklappbar
 * (isSectionExpanded(), Alle-Knopf toggleAllSectionsHtml()), im aufgeklappten
 * Abschnitt stehen Namens-Chips Zusage -> Unsicher -> Absage -> ohne Antwort
 * (CHIP_ORDER), darin nach Nachname/Vorname (schon durch groupingSections()
 * sortiert). Alphabetisch gibt es nur eine flache Liste ohne Kopfzeile.
 * Nur fuer die Rolle user: Admin/Manager bekommen managerTableHtml(). Wer in
 * mehreren Abschnitten steht (Gruppe/Untergruppe), erscheint mehrfach --
 * groupingDuplicateCount() macht das ueber der Liste sichtbar (Spec 6.4).
 */
function namesListHtml(members) {
    const stages = groupingAvailableStages(members);
    const stage  = groupingStored(GROUPING_KEY_RESPONSES, stages, 'group');
    // "Ohne Gruppe" nur bei der Stufe 'group' -- bei 'subgroup' zeigt der
    // Sammelabschnitt das eingestellte Wort (z.B. "Ohne Register").
    const emptyLabel = stage === 'subgroup' ? `Ohne ${subgroupLabel()}` : 'Ohne Gruppe';
    const sections = groupingSections(members, stage, emptyLabel);
    const duplicates = groupingDuplicateCount(members, stage);

    let hint = '';
    if (duplicates > 0) {
        const text = duplicates === 1 ? '1 Mitglied steht' : `${duplicates} Mitglieder stehen`;
        hint = `<p class="list-grouping-hint">${text} in mehreren Abschnitten.</p>`;
    }

    const groups = sections.map(section => {
        const chipsHtml = () => CHIP_ORDER.map(key =>
            section.members.filter(m => (m.status ?? 'open') === key).map(responseNameChip).join('')
        ).join('');

        // Alphabetisch: eine flache Liste ohne Kopfzeile
        if (section.label === null) {
            return `<div class="response-name-group">
            <div class="response-name-chips">${chipsHtml()}</div>
        </div>`;
        }

        const expanded = isSectionExpanded(section.key);
        return `<div class="response-name-group">
            ${groupingSectionHeaderHtml({ key: section.key, label: section.label,
                counts: groupingStatusCounts(section.members), expanded, disabled: currentFilter !== 'all',
                chipsHtml: responseChipsHtml(groupingStatusCounts(section.members)) })}
            ${expanded ? `<div class="response-name-chips">${chipsHtml()}</div>` : ''}
        </div>`;
    }).join('');

    return `${responsesToolbarHtml(responsesGroupingSwitcher(stages, stage), toggleAllSectionsHtml(stage, sections.map(s => s.key)))}${hint}<div class="response-names-grouped">${groups}</div>`;
}

/** Umschalter-Klick: merkt die Wahl und rendert das offene Modal aus den
 * vorliegenden Daten neu -- kein erneuter API-Aufruf. */
function setResponsesGrouping(stage) {
    expandedSections.clear();
    groupingStore(GROUPING_KEY_RESPONSES, stage);
    if (current) renderResponsesModal();
}

/** chip: Schlüssel des geklickten Filter-Chips -- der Fokus bleibt nach dem
 * Neuzeichnen auf ihm (Tastaturbedienung), auch wenn er den Filter aufhebt. */
export function filterResponses(filter, chip) {
    currentFilter = filter;
    renderResponsesModal();
    if (chip) {
        document.getElementById('responsesModalBody')
            .querySelector(`.response-chip--btn[data-chip="${CSS.escape(chip)}"]`)?.focus();
    }
}

/**
 * Nach einer erfolgreichen Aenderung: Terminliste als veraltet markieren
 * (einmalig beim Schliessen nachgeladen, siehe closeResponsesModal) und,
 * falls das Modal noch denselben Termin zeigt, dessen Rueckmeldungen neu
 * laden. appointmentId/year kommen als Parameter vom Aufrufer, der sie VOR
 * seinem eigenen await aus current gelesen hat -- current kann sich waehrend
 * eines await veraendert haben (anderer Termin geoeffnet, Modal geschlossen).
 */
async function afterChange(appointmentId, year) {
    invalidateCache('appointments', year);
    // Eine Absage legt serverseitig einen Abwesenheitsantrag an, eine
    // Ruecknahme aendert oder loescht ihn.
    invalidateCache('exceptions', year);
    listDirty = true;
    if (openAppointmentId === appointmentId) {
        await reloadResponses(appointmentId);
    }
}

/**
 * Text der Ruecknahme-Bestaetigung (G3): Die Loeschung eines Antrags wird nur
 * angekuendigt, wenn die Rueckmeldung ihn selbst angelegt hat und er noch
 * offen ist. Ein nur verknuepfter, offener Antrag bleibt bei der Ruecknahme
 * bestehen -- das wird stattdessen gesagt.
 */
function withdrawConfirmText(excuseState, excuseCreated) {
    if (excuseState === 'pending' && excuseCreated) {
        return 'Rückmeldung zurücknehmen? Der offene Entschuldigungsantrag wird ebenfalls gelöscht.';
    }
    if (excuseState === 'pending') {
        return 'Rückmeldung zurücknehmen? Der verknüpfte Antrag bleibt bestehen.';
    }
    return 'Rückmeldung zurücknehmen?';
}

async function submitResponse(body, memberId = null) {
    if (!current) return;
    const appointmentId = current.appointment.appointment_id;
    const year = Number(current.appointment.date.substring(0, 4));

    const params = { appointment_id: appointmentId };
    if (memberId !== null) params.member_id = memberId;

    const result = await apiCall('appointment_responses', 'PUT', body, params);
    if (!result || !result.success) return;

    showToast('Rückmeldung gespeichert', 'success');
    await afterChange(appointmentId, year);
}

export async function setOwnResponse(status) {
    if (!current) return;
    const comment = document.getElementById('responseOwnComment')?.value.trim() ?? '';
    if (status === 'no' && current.settings.require_excuse && comment === '') {
        showToast('Bitte eine Begründung für die Absage eintragen', 'warning');
        document.getElementById('responseOwnComment')?.focus();
        return;
    }

    // G4: Wechsel von einer Absage zu Zusage/Unsicher, waehrend das Feld noch
    // unveraendert die gespeicherte Begruendung der Absage traegt -- wie in
    // der PWA (public/checkin/js/app.js submitResponse()) nicht automatisch
    // an die neue Antwort haengen. Eine bewusst angepasste Bemerkung bleibt.
    const previousStatus = current.own?.status ?? null;
    const previousComment = current.own?.comment ?? '';
    const effectiveComment = (status !== 'no' && previousStatus === 'no' && comment === previousComment)
        ? ''
        : comment;

    await submitResponse({ status, comment: effectiveComment || null });
}

export async function saveOwnComment() {
    if (!current?.own) return;
    await setOwnResponse(current.own.status);
}

export async function withdrawOwnResponse() {
    if (!current) return;
    const appointmentId = current.appointment.appointment_id;
    const year = Number(current.appointment.date.substring(0, 4));

    const confirmed = await showConfirm(withdrawConfirmText(current.own?.excuse_state, current.own?.excuse_created));
    if (!confirmed) return;
    // Waehrend des Confirm-Dialogs kann das Modal geschlossen oder ein
    // anderer Termin geoeffnet worden sein -- mit den vorher erfassten
    // Werten weiterarbeiten, aber nur, wenn dieser Termin noch offen ist.
    if (openAppointmentId !== appointmentId) return;

    const result = await apiCall('appointment_responses', 'DELETE', null, { appointment_id: appointmentId });
    if (!result || !result.success) return;
    showToast('Rückmeldung zurückgenommen', 'success');
    await afterChange(appointmentId, year);
}

export async function setMemberResponse(memberId, value) {
    if (value === '' || !current) return;
    // OI-63: Guard in JS, nicht nur im disabled-Attribut -- ein direkter
    // Aufruf (Konsole, veraltetes DOM) darf die Sperre nicht umgehen.
    if (locked && !isOwnMember(memberId)) return;
    const appointmentId = current.appointment.appointment_id;
    const year = Number(current.appointment.date.substring(0, 4));

    const member = current.members?.find(m => Number(m.member_id) === Number(memberId));

    // Klick auf den bereits aktiven Status der Zeile: kein erneuter Request.
    if (value !== 'delete' && member?.status === value) return;

    if (value === 'delete') {
        const confirmed = await showConfirm(withdrawConfirmText(member?.excuse_state, member?.excuse_created));
        if (!confirmed) return;
        if (openAppointmentId !== appointmentId) return;

        const result = await apiCall('appointment_responses', 'DELETE', null,
            { appointment_id: appointmentId, member_id: memberId });
        if (result && result.success) {
            showToast('Rückmeldung zurückgenommen', 'success');
            await afterChange(appointmentId, year);
        }
        return;
    }

    // W1: Ein Verwalter, der nur den Status setzt, darf die bestehende
    // Bemerkung des Mitglieds nicht loeschen -- sie wird mitgeschickt, bei
    // einer Absage mit Entschuldigungspflicht als Vorgabe im Dialog.
    const existingComment = member?.comment ?? null;
    let comment = existingComment;
    if (value === 'no' && current.settings.require_excuse) {
        const memberLabel = member ? `${member.name} ${member.surname}` : 'das Mitglied';
        // Eigenes Dialogfeld statt eines blockierenden Browser-Prompts: passt
        // sich der Optik der Oberflaeche an und ist einheitlich bedienbar.
        const begruendung = await showReasonDialog({
            title: 'Absage mit Begründung',
            message: `Die Absage für ${memberLabel} wird als Entschuldigung eingereicht.`,
            value: existingComment ?? '',
            placeholder: 'Begründung der Absage',
            confirmLabel: 'Absage speichern',
        });
        if (begruendung === null) return;
        comment = begruendung;
    }
    await submitResponse({ status: value, comment }, memberId);
}

export function printResponses() {
    const id = current?.appointment?.appointment_id;
    if (!id) return;
    const params = new URLSearchParams({ resource: 'appointment_responses', appointment_id: id, format: 'html' });
    window.open(`${API_BASE}?${params.toString()}`, '_blank', 'noopener');
}

registerActions({
    'close-responses-modal': () => closeResponsesModal(),
    'filter-responses': (el) => filterResponses(el.dataset.value, el.dataset.chip),
    'open-responses-modal': (el) => openResponsesModal(Number(el.dataset.id)),
    'print-responses': () => printResponses(),
    'responses-share': () => openShareDialog(current?.share),
    'save-own-comment': () => saveOwnComment(),
    'set-member-response': (el) => setMemberResponse(Number(el.dataset.id), el.dataset.value),
    'set-own-response': (el) => setOwnResponse(el.dataset.value),
    'set-responses-grouping': (el) => setResponsesGrouping(el.dataset.value),
    'toggle-all-response-sections': () => toggleAllResponseSections(),
    'toggle-response-section': (el) => {
        if (currentFilter !== 'all') return;
        const key = el.dataset.key;
        expandedSections.has(key) ? expandedSections.delete(key) : expandedSections.add(key);
        renderKeepingFocus(key);
    },
    'toggle-responses-lock': () => toggleResponsesLock(),
    'withdraw-own-response': () => withdrawOwnResponse(),
});
