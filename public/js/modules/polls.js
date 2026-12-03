/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 *
 * Copyright (c) 2026 Martin Maier
 *
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 *
 * Teile: Christian (chadam77), PR 13, überarbeitet 2026-12
 */

// ============================================
// TERMINABSTIMMUNG (FI-26) - Verwaltung im Dashboard
// ============================================
// Liste, Anlegen/Bearbeiten, Auswertung je Gruppe mit Namen und Abschluss zu
// Terminen. Mitglieder stimmen auf der öffentlichen Seite abstimmung.html ab;
// der Link traegt das Token im Fragment (abstimmung.html#<token>).
//
// Geladen wird das Modul erst beim Oeffnen des Bereichs (ui.js, loadAllData).
// Neue Terminarten beim Abschluss darf nur ein Admin anlegen (wie
// POST appointment_types); Managern zeigt der Dialog stattdessen einen Hinweis.

import { apiCall, isAdmin } from './api.js';
import { showToast, showConfirm, invalidateCache, refreshYearFilters, subgroupLabel } from './ui.js';
import { escapeHtml } from './utils.js';
import { registerActions } from './actions.js';
import { openShareDialog } from './share.js';
import { groupingAvailableStages, groupingSections, groupingDuplicateCount, groupingStored, groupingStore, GROUPING_KEY_POLLS } from './grouping.js';
import { formatPollDate, formatPollOption, formatPollTime } from '../poll_dates.js';

const MAX_OPTIONS = 50;
const STATE_LABELS = {
    open:   ['Offen', 'status-approved'],
    ended:  ['Beendet', 'status-pending'],
    closed: ['Abgeschlossen', 'type-badge'],
};

let view = null;
let listData = { polls: [], groups: [], types: [] };
let current = null;     // Detail der geoeffneten Auswertung
const expandedSections = new Set();   // aufgeklappte Stimmenlisten der Auswertung, standardmaessig alle zu
let editing = null;     // Detail beim Bearbeiten, null beim Anlegen
let closing = null;     // Zustand des Abschlussdialogs
let listSeq = 0;
let detailSeq = 0;
let previewSeq = 0;
let busy = false;

function byId(id) {
    return document.getElementById(id);
}

function initView() {
    if (view) {
        return;
    }
    view = {
        listPage: byId('pollListPage'),
        list: byId('pollList'),
        resultsPage: byId('pollResultsPage'),
        heading: byId('pollResultsHeading'),
        message: byId('pollResultsMessage'),
        detail: byId('pollResultsDetail'),
        status: byId('pollResultsStatus'),
        description: byId('pollResultsDescription'),
        linkBox: byId('pollLinkBox'),
        link: byId('pollLink'),
        appointments: byId('pollResultsAppointments'),
        results: byId('pollResults'),
        openClose: byId('pollOpenClose'),
        modal: byId('pollModal'),
        modalTitle: byId('pollModalTitle'),
        title: byId('poll_title'),
        descriptionInput: byId('poll_description'),
        typeBox: byId('pollTypeBox'),
        type: byId('poll_type'),
        groupsBox: byId('pollGroupsBox'),
        options: byId('pollOptions'),
        addOption: byId('pollAddOption'),
        visibility: byId('poll_visibility'),
        formError: byId('pollFormError'),
        save: byId('pollSaveBtn'),
        deadline: byId('poll_deadline'),
        openDeadline: byId('pollOpenDeadline'),
        deadlineModal: byId('pollDeadlineModal'),
        deadlineEdit: byId('poll_deadline_edit'),
        deadlineError: byId('pollDeadlineError'),
        deadlineSave: byId('pollDeadlineSave'),
        closeModal: byId('pollCloseModal'),
        closeIntro: byId('pollCloseIntro'),
        closeItems: byId('pollCloseItems'),
        take: byId('pollCloseTakeResponses'),
        takeBlocked: byId('pollCloseTakeBlocked'),
        closeError: byId('pollCloseError'),
        closeSubmit: byId('pollCloseSubmit'),
    };
}

/** Zeitstempel in UTC ("JJJJ-MM-TT HH:MM:SS") als Datum in Ortszeit. */
function formatUtcDate(value) {
    if (!value) {
        return '–';
    }
    const d = new Date(String(value).replace(' ', 'T') + 'Z');
    return Number.isNaN(d.getTime()) ? '–' : d.toLocaleDateString('de-DE', {
        day: '2-digit', month: '2-digit', year: 'numeric', timeZone: 'Europe/Berlin'
    });
}

function stateBadge(state) {
    const [label, css] = STATE_LABELS[state] ?? [state, 'type-badge'];
    return `<span class="status-badge ${css}">${escapeHtml(label)}</span>`;
}

/**
 * Oeffentlicher Link, aufgebaut wie der PWA-Link (devices.js). Nur Rueckfall:
 * Massgeblich ist share.url vom Server (BASE_URL), damit Linkfeld und
 * Teilen-Text dieselbe Adresse zeigen (FI-28).
 */
function pollLink(token) {
    const base = window.location.origin + window.location.pathname.replace('index.html', '');
    return base + 'abstimmung.html#' + token;
}

// ============================================
// LISTE
// ============================================

export async function showPollSection() {
    initView();
    showList();
    await loadList();
}

function showList() {
    ++detailSeq;
    current = null;
    view.resultsPage.hidden = true;
    view.listPage.hidden = false;
}

async function loadList() {
    const seq = ++listSeq;
    const result = await apiCall('polls');
    if (seq !== listSeq) {
        return;
    }
    if (!result?.success) {
        view.list.innerHTML = `<tr><td colspan="6" class="loading">${escapeHtml(result?.message || 'Die Abstimmungen konnten nicht geladen werden.')}</td></tr>`;
        return;
    }
    listData = result.data;
    renderList();
}

function renderList() {
    const polls = listData.polls ?? [];
    if (!polls.length) {
        view.list.innerHTML = '<tr><td colspan="6" class="loading">Noch keine Abstimmung angelegt.</td></tr>';
        return;
    }
    view.list.innerHTML = polls.map(poll => {
        const id = Number(poll.id);
        const editable = poll.status === 'open' && Number(poll.votes) === 0;
        return `
            <tr>
                <td><strong>${escapeHtml(poll.title)}</strong></td>
                <td>${poll.mode === 'per_group' ? 'Je Gruppe' : 'Gemeinsam'}</td>
                <td>${stateBadge(poll.state)}</td>
                <td>${Number(poll.votes)}</td>
                <td>${escapeHtml(formatUtcDate(poll.created_at))}<br><small>${escapeHtml(poll.creator_name || '–')}</small></td>
                <td class="actions-cell">
                    <button class="action-btn btn-icon btn-view" data-action="polls-open-results" data-id="${id}" title="Auswertung">📊</button>
                    ${editable ? `<button class="action-btn btn-icon btn-edit" data-action="polls-open-edit" data-id="${id}" title="Bearbeiten">✎</button>` : ''}
                    <button class="action-btn btn-icon btn-delete" data-action="polls-delete" data-id="${id}" title="Löschen">🗑</button>
                </td>
            </tr>`;
    }).join('');
}

async function deletePoll(id) {
    const poll = (listData.polls ?? []).find(p => Number(p.id) === id) ?? current;
    const title = poll?.title ?? 'Abstimmung';
    const ok = await showConfirm(
        `„${title}“ löschen? Alle Stimmen gehen verloren und der Link wird ungültig. Bereits entstandene Termine bleiben.`,
        'Abstimmung löschen'
    );
    if (!ok) {
        return;
    }
    const result = await apiCall('polls', 'DELETE', null, { id });
    if (!result?.success) {
        return;
    }
    showToast('Abstimmung gelöscht', 'success');
    if (current && current.id === id) {
        showList();
    }
    await loadList();
}

// ============================================
// AUSWERTUNG
// ============================================

async function openResults(id) {
    const seq = ++detailSeq;
    view.listPage.hidden = true;
    view.resultsPage.hidden = false;
    view.heading.textContent = 'Auswertung';
    view.detail.hidden = true;
    view.openClose.hidden = true;
    view.openDeadline.hidden = true;
    view.message.hidden = false;
    view.message.textContent = 'Lade Auswertung …';
    const result = await apiCall('polls', 'GET', null, { id });
    if (seq !== detailSeq) {
        return;
    }
    if (!result?.success) {
        view.message.textContent = result?.message || 'Die Auswertung konnte nicht geladen werden.';
        return;
    }
    current = result.data;
    expandedSections.clear();
    renderResults();
    view.heading.focus();
}

/** Frist "JJJJ-MM-TT HH:MM" (Ortszeit des Vereins) als „Fr., 12.06.2031, 18:30 Uhr“. */
function formatDeadline(deadline) {
    const [date, time] = String(deadline).split(' ');
    return date ? `${formatPollDate(date)}, ${time} Uhr` : '–';
}

/** Kreuze je Vorschlag in einer Gruppe. */
function groupCounts(poll, group) {
    const counts = new Map(poll.options.map(o => [o.id, 0]));
    for (const member of group.members) {
        for (const optionId of member.choices ?? []) {
            if (counts.has(optionId)) {
                counts.set(optionId, counts.get(optionId) + 1);
            }
        }
    }
    return counts;
}

function renderResults() {
    const poll = current;
    view.heading.textContent = 'Auswertung · ' + poll.title;
    view.description.textContent = poll.description ?? '';
    view.description.hidden = !poll.description;

    const mode = poll.mode === 'per_group' ? 'je Gruppe' : 'gemeinsam';
    const stateText = {
        open: `offen, Abstimmen bis ${formatDeadline(poll.deadline)}`,
        ended: 'beendet, Abstimmen nicht mehr möglich – Abschließen geht weiterhin',
        closed: 'abgeschlossen',
    }[poll.state] ?? poll.state;
    view.status.textContent = `Abstimmung ${mode}, ${stateText}.`;

    view.linkBox.hidden = poll.state !== 'open';
    view.link.value = poll.state === 'open' ? (poll.share?.url ?? pollLink(poll.token)) : '';
    view.openClose.hidden = poll.status === 'closed';
    view.openDeadline.hidden = poll.status === 'closed';

    renderCreatedAppointments(poll);

    if (!poll.groups.length) {
        view.results.innerHTML = '<p class="input-hint">Keine Gruppe nimmt an dieser Abstimmung teil.</p>';
    } else if (poll.mode === 'per_group') {
        // Je Gruppe entscheidet jede Gruppe fuer sich: Uebersicht aller Gruppen, darunter je Gruppe die Stimmen.
        view.results.innerHTML = renderGroupOverview(poll);
    } else {
        view.results.innerHTML = renderJointTable(poll);
    }
    view.message.hidden = true;
    view.detail.hidden = false;
}

function renderCreatedAppointments(poll) {
    const list = poll.appointments ?? [];
    if (!list.length) {
        view.appointments.hidden = true;
        view.appointments.innerHTML = '';
        return;
    }
    const options = new Map(poll.options.map(o => [o.id, o]));
    const groups = new Map(poll.groups.map(g => [g.id, g.name]));
    const items = list.map(a => {
        const option = options.get(a.option_id);
        const when = option ? formatPollOption(option) : '–';
        const group = a.group_id === null ? '' : ` · ${escapeHtml(groups.get(a.group_id) ?? 'Gruppe')}`;
        return `<li>${escapeHtml(when)}${group}</li>`;
    }).join('');
    view.appointments.innerHTML = `<h3>Entstandene Termine</h3><ul>${items}</ul>
        <p class="input-hint">Weitere Änderungen laufen über die Termine und deren Rückmeldungen.</p>`;
    view.appointments.hidden = false;
}

/** Spaltenkopf eines Vorschlags: Datum und Uhrzeit untereinander, damit mehr Spalten passen. */
function optionHeadHtml(option) {
    const time = formatPollTime(option);
    return `<th><span class="poll-head-date">${escapeHtml(formatPollDate(option.date))}</span>`
        + (time ? `<span class="poll-head-time">${escapeHtml(time)}</span>` : '') + '</th>';
}

/** Zeile eines Mitglieds; ohne Stimme leere Zellen je Vorschlag und ein Hinweis am Namen. */
function memberRowHtml(poll, member) {
    const name = `${escapeHtml(member.surname)}, ${escapeHtml(member.name)}`;
    if (member.choices === null) {
        const cells = poll.options.map(() => '<td class="poll-empty"></td>').join('');
        return `<tr class="poll-no-vote"><td>${name} <small class="poll-no-vote-hint">keine Stimme</small></td>${cells}</tr>`;
    }
    const chosen = new Set(member.choices);
    const cells = poll.options.map(o => (chosen.has(o.id)
        ? '<td class="poll-yes" title="kann">✓</td>'
        : '<td class="poll-no">–</td>')).join('');
    return `<tr><td>${name}</td>${cells}</tr>`;
}

function votedCount(members) {
    return members.filter(m => m.choices !== null).length;
}

/** Tabelle mit Kopf und Summenzeile; rows ist der fertige Inhalt des tbody. */
function resultsTableHtml(poll, members, rows, emptyText) {
    const counts = groupCounts(poll, { members });
    const max = Math.max(0, ...counts.values());
    const sums = poll.options.map(o => {
        const n = counts.get(o.id);
        return `<td class="${n > 0 && n === max ? 'poll-best' : ''}">${n}</td>`;
    }).join('');
    const empty = members.length
        ? ''
        : `<tr><td colspan="${poll.options.length + 1}" class="loading">${escapeHtml(emptyText)}</td></tr>`;
    return `
            <div class="data-table poll-results-table">
                <table>
                    <thead><tr><th>Mitglied</th>${poll.options.map(optionHeadHtml).join('')}</tr></thead>
                    <tbody>${rows}${empty}</tbody>
                    <tfoot><tr><th>Summe</th>${sums}</tr></tfoot>
                </table>
            </div>`;
}

/** Nur fuer Screenreader: Hervorhebung allein ueber Farbe waere nicht wahrnehmbar. */
function srOnly(text) {
    return `<span class="poll-sr">${escapeHtml(text)}</span>`;
}

/**
 * Uebersicht Vorschlag x Spalte mit den Zusagen auf einen Blick. Je Spalte ist der
 * hoechste Wert hervorgehoben, bei Gleichstand alle gleich hohen (nie bei 0).
 * columns: [{label, members, total?}] -- total hebt die Spalte „Gesamt“ hervor.
 */
function overviewHtml(poll, columns, caption) {
    const counts = columns.map(column => groupCounts(poll, column));
    const maxima = counts.map(map => Math.max(0, ...map.values()));
    const head = columns.map(column => `
        <th scope="col"${column.total ? ' class="poll-total-col"' : ''}>
            <span class="poll-head-date">${escapeHtml(column.label)}</span>
            <span class="poll-head-time">${votedCount(column.members)} von ${column.members.length}</span>
        </th>`).join('');
    const rows = poll.options.map(option => {
        const cells = columns.map((column, i) => {
            const n = counts[i].get(option.id);
            const best = n > 0 && n === maxima[i];
            const classes = [best ? 'poll-best' : '', column.total ? 'poll-total-col' : ''].filter(Boolean).join(' ');
            return `<td${classes ? ` class="${classes}"` : ''}>${n}${best ? srOnly(' Zusagen, höchste Anzahl in dieser Spalte') : ''}</td>`;
        }).join('');
        const time = formatPollTime(option);
        return `<tr><th scope="row">${escapeHtml(formatPollDate(option.date))}${time ? ` <span class="poll-head-time-inline">${escapeHtml(time)}</span>` : ''}</th>${cells}</tr>`;
    }).join('');
    return `
        <div class="data-table poll-results-table poll-overview">
            <table>
                <caption class="poll-sr">${escapeHtml(caption)}</caption>
                <thead><tr><th scope="col">Terminvorschlag</th>${head}</tr></thead>
                <tbody>${rows}</tbody>
            </table>
        </div>`;
}

/** Zuklappbarer Kopf einer Stimmenliste; der Schluessel gilt je Auswertung. */
function sectionToggleHtml(key, label, members) {
    const expanded = expandedSections.has(key);
    return `<button type="button" class="section-head" aria-expanded="${expanded ? 'true' : 'false'}"
                data-action="polls-toggle-section" data-key="${escapeHtml(key)}">
            <span class="section-head__chevron" aria-hidden="true">${expanded ? '▾' : '▸'}</span>
            <span class="section-head__label" title="${escapeHtml(label)}">${escapeHtml(label)}</span>
            <span class="section-head__summary">${votedCount(members)} von ${members.length} abgestimmt</span>
        </button>`;
}

function toggleAllHtml(keys) {
    if (keys.length < 2) {
        return '';
    }
    const allOpen = keys.every(key => expandedSections.has(key));
    return `<button type="button" class="list-grouping__btn list-grouping__toggle-all" data-action="polls-toggle-all-sections"
                data-keys="${escapeHtml(keys.join('|'))}">${allOpen ? 'Alle zuklappen' : 'Alle aufklappen'}</button>`;
}

/** Je Gruppe: Uebersicht aller Gruppen nebeneinander, darunter je Gruppe die Stimmen (zugeklappt). */
function renderGroupOverview(poll) {
    const keys = poll.groups.map(group => 'g' + group.id);
    const blocks = poll.groups.map(group => {
        const key = 'g' + group.id;
        const body = expandedSections.has(key)
            ? resultsTableHtml(poll, group.members, group.members.map(member => memberRowHtml(poll, member)).join(''),
                'Der Gruppe ist heute kein aktives Mitglied zugeordnet.')
            : '';
        return `<div class="poll-group-result">${sectionToggleHtml(key, group.name, group.members)}${body}</div>`;
    }).join('');
    const columns = poll.groups.map(group => ({ label: group.name, members: group.members }));
    return `
        <h3>Zusagen je Gruppe</h3>
        ${overviewHtml(poll, columns, 'Zusagen je Terminvorschlag und Gruppe')}
        <h3>Einzelne Stimmen</h3>
        ${toggleAllHtml(keys)}
        <div class="data-table poll-group-list">${blocks}</div>`;
}

/**
 * Gemeinsame Abstimmung: eine Tabelle aller Teilnahmeberechtigten (jedes
 * Mitglied einmal), gegliedert wie Anwesenheit und Rückmeldungen
 * (grouping.js). Wer in zwei Abschnitten steht, zählt in der Summe einmal.
 */
function renderJointTable(poll) {
    const members = poll.members ?? [];
    const stages = groupingAvailableStages(members);
    const stage = groupingStored(GROUPING_KEY_POLLS, stages, 'group');
    const emptyLabel = stage === 'subgroup' ? `Ohne ${subgroupLabel()}` : 'Ohne Gruppe';
    const colspan = poll.options.length + 1;
    // Bei „Alphabetisch“ gibt es nur einen Abschnitt ohne Namen; auch er ist zuklappbar.
    const sections = groupingSections(members, stage, emptyLabel)
        .map(section => ({ ...section, key: 's' + section.key, label: section.label ?? 'Alle Teilnahmeberechtigten' }));
    const rows = sections.map(section => {
        const head = `<tr class="poll-section-row"><th colspan="${colspan}" scope="colgroup">${sectionToggleHtml(section.key, section.label, section.members)}</th></tr>`;
        return head + (expandedSections.has(section.key) ? section.members.map(member => memberRowHtml(poll, member)).join('') : '');
    }).join('');

    let switcher = '';
    if (stages.length > 1) {
        const labels = { alpha: 'Alphabetisch', group: 'Gruppe', subgroup: subgroupLabel() };
        switcher = `<div class="list-grouping">${stages.map(s => `
            <button type="button" class="list-grouping__btn${stage === s ? ' is-active' : ''}"
                    aria-pressed="${stage === s ? 'true' : 'false'}"
                    data-action="polls-set-grouping" data-value="${escapeHtml(s)}">${escapeHtml(labels[s])}</button>`).join('')}</div>`;
    }
    const duplicates = groupingDuplicateCount(members, stage);
    const hint = duplicates > 0
        ? `<p class="list-grouping-hint">${duplicates === 1 ? '1 Mitglied steht' : `${duplicates} Mitglieder stehen`} in mehreren Abschnitten, „Gesamt“ zählt jedes einmal.</p>`
        : '';

    // „Gesamt“ steht vorn: Der beste Termin ist das Erste, was man sieht.
    const columns = [{ label: 'Gesamt', members, total: true }];
    if (stage !== 'alpha') {
        sections.forEach(section => columns.push({ label: section.label, members: section.members }));
    }
    return `
        <div class="poll-group-result">
            <h3>Zusagen <small>${votedCount(members)} von ${members.length} abgestimmt</small></h3>
            ${switcher}${hint}
            ${overviewHtml(poll, columns, 'Zusagen je Terminvorschlag, gesamt und je Abschnitt')}
            <h3>Einzelne Stimmen</h3>
            ${toggleAllHtml(sections.map(section => section.key))}
            ${resultsTableHtml(poll, members, rows, 'Den Gruppen der Terminart ist heute kein aktives Mitglied zugeordnet.')}
        </div>`;
}

/** Nach dem Neuzeichnen den Fokus auf den bedienten Knopf zurueckgeben. */
function rerenderKeepingFocus(selector) {
    renderResults();
    view.results.querySelector(selector)?.focus();
}

function toggleSection(key) {
    if (!current || !key) {
        return;
    }
    if (expandedSections.has(key)) {
        expandedSections.delete(key);
    } else {
        expandedSections.add(key);
    }
    rerenderKeepingFocus(`[data-action="polls-toggle-section"][data-key="${CSS.escape(key)}"]`);
}

function toggleAllSections(keys) {
    if (!current || !keys.length) {
        return;
    }
    if (keys.every(key => expandedSections.has(key))) {
        keys.forEach(key => expandedSections.delete(key));
    } else {
        keys.forEach(key => expandedSections.add(key));
    }
    rerenderKeepingFocus('[data-action="polls-toggle-all-sections"]');
}

function setResultsGrouping(stage) {
    if (!current) {
        return;
    }
    groupingStore(GROUPING_KEY_POLLS, stage);
    expandedSections.clear();    // Schluessel gelten je Gliederungsstufe
    rerenderKeepingFocus(`[data-action="polls-set-grouping"][data-value="${CSS.escape(stage)}"]`);
}

function copyLink() {
    const input = view.link;
    if (!input?.value) {
        return;
    }
    const fallback = () => {
        input.select();
        const ok = document.execCommand('copy');
        showToast(ok ? 'Link kopiert' : 'Bitte den Link manuell kopieren', ok ? 'success' : 'warning');
    };
    if (navigator.clipboard?.writeText) {
        navigator.clipboard.writeText(input.value).then(() => showToast('Link kopiert', 'success'), fallback);
    } else {
        fallback();
    }
}

// ============================================
// ANLEGEN / BEARBEITEN
// ============================================

function selectedMode() {
    return view.modal.querySelector('input[name="poll_mode"]:checked')?.value ?? 'joint';
}

function applyMode() {
    const perGroup = selectedMode() === 'per_group';
    view.typeBox.hidden = perGroup;
    view.groupsBox.hidden = !perGroup;
}

function renderTypeSelect(selectedId) {
    // Gemeinsam braucht eine Terminart mit Gruppen -- sonst stimmt niemand ab.
    const types = (listData.types ?? []).filter(t => (t.group_ids ?? []).length > 0);
    view.type.innerHTML = '<option value="">Bitte wählen …</option>' + types.map(t =>
        `<option value="${Number(t.id)}"${Number(t.id) === selectedId ? ' selected' : ''}>${escapeHtml(t.name)}</option>`
    ).join('');
}

function renderGroupChecks(selected) {
    // Reihenfolge wie vom Server (sort_order, Name). Eingefrorene Gruppen einer
    // bestehenden Abstimmung auch dann zeigen, wenn es sie nicht mehr gibt.
    const groups = new Map((listData.groups ?? []).map(g => [Number(g.id), { name: g.name, sub: g.is_subgroup === true }]));
    for (const g of selected) {
        if (!groups.has(g.id)) {
            groups.set(g.id, { name: g.name, sub: false });
        }
    }
    if (!groups.size) {
        view.groupsBox.innerHTML = '<p class="input-hint">Lege zuerst eine Gruppe an.</p>';
        return;
    }
    const ids = new Set(selected.map(g => g.id));
    const block = (title, entries) => !entries.length ? '' : `
        <div class="poll-group-block">
            <p class="poll-group-block__title">${escapeHtml(title)}</p>
            <div class="poll-group-grid">${entries.map(([id, g]) => `
                <label class="checkbox-label">
                    <input type="checkbox" class="poll-group-check" value="${id}"${ids.has(id) ? ' checked' : ''}>
                    <span>${escapeHtml(g.name)}</span>
                </label>`).join('')}
            </div>
        </div>`;
    const all = [...groups];
    view.groupsBox.innerHTML = block('Gruppen', all.filter(([, g]) => !g.sub))
        + block(subgroupLabel(), all.filter(([, g]) => g.sub));
}

function optionRowHtml(option = {}) {
    return `
        <div class="poll-option-row">
            <label>Tag*<input type="date" class="poll-option-date" required value="${escapeHtml(option.date ?? '')}"></label>
            <label>Beginn<input type="time" class="poll-option-start" value="${escapeHtml(option.start_time ?? '')}"></label>
            <label>Ende<input type="time" class="poll-option-end" value="${escapeHtml(option.end_time ?? '')}"></label>
            <button class="action-btn btn-icon btn-delete poll-option-remove" type="button" data-action="polls-remove-option" title="Vorschlag entfernen" aria-label="Vorschlag entfernen">🗑</button>
        </div>`;
}

function updateOptionControls() {
    const rows = view.options.querySelectorAll('.poll-option-row');
    view.addOption.disabled = rows.length >= MAX_OPTIONS;
    rows.forEach(row => {
        row.querySelector('.poll-option-remove').disabled = rows.length === 1;
    });
}

function addOptionRow(option) {
    view.options.insertAdjacentHTML('beforeend', optionRowHtml(option));
    updateOptionControls();
    return view.options.lastElementChild.querySelector('.poll-option-date');
}

function openEditor(poll = null) {
    editing = poll;
    view.modalTitle.textContent = poll ? 'Abstimmung bearbeiten' : 'Neue Abstimmung';
    view.title.value = poll?.title ?? '';
    view.descriptionInput.value = poll?.description ?? '';
    const mode = poll?.mode ?? 'joint';
    view.modal.querySelectorAll('input[name="poll_mode"]').forEach(r => { r.checked = r.value === mode; });
    renderTypeSelect(poll?.type_id ?? null);
    renderGroupChecks(poll && poll.mode === 'per_group' ? poll.groups.map(g => ({ id: g.id, name: g.name })) : []);
    view.options.innerHTML = '';
    for (const option of poll?.options ?? [{}]) {
        addOptionRow(option);
    }
    view.visibility.value = poll?.visibility ?? 'none';
    // Nur eine gewählte Frist zeigen; leer heißt Standard und folgt später geänderten Vorschlägen.
    view.deadline.value = poll && !poll.deadline_is_default ? poll.deadline.replace(' ', 'T') : '';
    view.formError.textContent = '';
    applyMode();
    view.modal.classList.add('active');
    view.title.focus();
}

async function openEditForId(id) {
    const result = await apiCall('polls', 'GET', null, { id });
    if (!result?.success) {
        return;
    }
    // Stimmen zaehlt die Liste vollstaendig; die Auswertung kennt nur heutige Mitglieder.
    const votes = Number((listData.polls ?? []).find(p => Number(p.id) === id)?.votes ?? 0);
    if (result.data.status === 'closed' || votes > 0) {
        showToast('Die Abstimmung hat schon Stimmen und lässt sich nicht mehr bearbeiten.', 'info');
        await loadList();
        return;
    }
    openEditor(result.data);
}

function collectForm() {
    const options = [...view.options.querySelectorAll('.poll-option-row')].map(row => {
        const option = { date: row.querySelector('.poll-option-date').value };
        const start = row.querySelector('.poll-option-start').value;
        const end = row.querySelector('.poll-option-end').value;
        if (start) option.start_time = start;
        if (end) option.end_time = end;
        return option;
    });
    const data = {
        title: view.title.value.trim(),
        description: view.descriptionInput.value,
        options,
        mode: selectedMode(),
        visibility: view.visibility.value,
        deadline: view.deadline.value,
    };
    if (data.mode === 'joint') {
        data.type_id = view.type.value ? Number(view.type.value) : null;
    } else {
        data.group_ids = [...view.groupsBox.querySelectorAll('.poll-group-check:checked')].map(c => Number(c.value));
    }
    return data;
}

function validateForm(data) {
    if (!data.title) return 'Bitte gib einen Titel an.';
    if (data.options.some(o => !o.date)) return 'Bitte gib für jeden Vorschlag einen Tag an.';
    if (data.options.some(o => o.end_time && !o.start_time)) return 'Ein Ende braucht einen Beginn.';
    if (data.mode === 'joint' && !data.type_id) return 'Bitte wähle eine Terminart.';
    if (data.mode === 'per_group' && !data.group_ids.length) return 'Bitte wähle mindestens eine Gruppe.';
    return null;
}

async function savePoll() {
    if (busy) {
        return;
    }
    const data = collectForm();
    const problem = validateForm(data);
    if (problem) {
        view.formError.textContent = problem;
        return;
    }
    busy = true;
    view.save.disabled = true;
    view.formError.textContent = '';
    try {
        const poll = editing;
        const result = poll
            ? await apiCall('polls', 'PUT', { ...data, revision: poll.revision }, { id: poll.id }, { silentStatuses: [400, 409] })
            : await apiCall('polls', 'POST', data, {}, { silentStatuses: [400] });
        if (!result?.success) {
            if (result?.reload || result?.code === 'POLL_LOCKED') {
                view.modal.classList.remove('active');
                showToast(result.message, 'warning');
                await loadList();
                return;
            }
            view.formError.textContent = result?.message || 'Die Abstimmung konnte nicht gespeichert werden.';
            return;
        }
        view.modal.classList.remove('active');
        showToast(poll ? 'Änderungen gespeichert' : 'Abstimmung angelegt – Link zum Kopieren in der Auswertung', 'success');
        const id = poll ? poll.id : Number(result.id);
        loadList();
        await openResults(id);
    } finally {
        busy = false;
        view.save.disabled = false;
    }
}

// ============================================
// FRIST ÄNDERN (auch nach Stimmen)
// ============================================

function openDeadlineDialog() {
    if (!current || current.status === 'closed') {
        return;
    }
    view.deadlineEdit.value = current.deadline_is_default ? '' : current.deadline.replace(' ', 'T');
    view.deadlineError.textContent = '';
    view.deadlineModal.classList.add('active');
    view.deadlineEdit.focus();
}

async function saveDeadline() {
    if (busy || !current) {
        return;
    }
    busy = true;
    view.deadlineSave.disabled = true;
    view.deadlineError.textContent = '';
    try {
        const id = current.id;
        const result = await apiCall('polls', 'POST', { action: 'deadline', deadline: view.deadlineEdit.value }, { id }, { silentStatuses: [400, 409] });
        if (!result?.success) {
            if (result?.code === 'POLL_CLOSED') {
                view.deadlineModal.classList.remove('active');
                showToast(result.message, 'warning');
                loadList();
                await openResults(id);
                return;
            }
            view.deadlineError.textContent = result?.message || 'Die Frist konnte nicht gespeichert werden.';
            return;
        }
        view.deadlineModal.classList.remove('active');
        showToast('Frist gespeichert', 'success');
        loadList();
        await openResults(id);
    } finally {
        busy = false;
        view.deadlineSave.disabled = false;
    }
}

// ============================================
// ABSCHLIESSEN
// ============================================

/** Vorschlag mit den meisten Kreuzen in der Gruppe (bei Gleichstand der fruehere). */
function bestOption(poll, groups) {
    const counts = new Map(poll.options.map(o => [o.id, 0]));
    for (const group of groups) {
        for (const [id, n] of groupCounts(poll, group)) {
            counts.set(id, counts.get(id) + n);
        }
    }
    let best = poll.options[0]?.id ?? null;
    for (const o of poll.options) {
        if (counts.get(o.id) > counts.get(best)) best = o.id;
    }
    return best;
}

function openCloseDialog() {
    if (!current || current.status === 'closed') {
        return;
    }
    const poll = current;
    const joint = poll.mode !== 'per_group';
    const items = joint
        ? [{ group_id: null, label: 'Gemeinsamer Termin', include: true, option_id: bestOption(poll, [{ members: poll.members ?? [] }]),
             type_id: poll.type_id, new_type: null, title: poll.title, start_time: '', location: '', preview: null }]
        : poll.groups.map(g => ({ group_id: g.id, label: g.name, include: true, option_id: bestOption(poll, [g]),
             type_id: null, new_type: null, title: `${poll.title} ${g.name}`, start_time: '', location: '', preview: null }));
    closing = { poll, joint, items, conflicts: [] };
    view.take.checked = false;
    view.closeError.textContent = '';
    view.closeIntro.textContent = joint
        ? 'Wähle den Vorschlag, aus dem der Termin entsteht. Terminart ist die der Abstimmung.'
        : 'Je Gruppe ein Vorschlag und eine Terminart, deren einzige Gruppe diese Gruppe ist. Gruppen ohne Häkchen bekommen keinen Termin.';
    renderCloseItems();
    view.closeModal.classList.add('active');
    requestPreview();
}

function optionById(id) {
    return closing.poll.options.find(o => o.id === id) ?? null;
}

/** Liest die Eingaben des Dialogs in den Zustand zurueck. */
function syncCloseItems() {
    view.closeItems.querySelectorAll('.poll-close-item').forEach(box => {
        const item = closing.items[Number(box.dataset.index)];
        const include = box.querySelector('.poll-item-include');
        if (include) item.include = include.checked;
        item.option_id = Number(box.querySelector('.poll-item-option').value);
        const type = box.querySelector('.poll-item-type');
        if (type) item.type_id = type.value ? Number(type.value) : null;
        const newType = box.querySelector('.poll-item-new-type');
        if (newType) item.new_type = newType.value;
        item.title = box.querySelector('.poll-item-title').value;
        const start = box.querySelector('.poll-item-start');
        if (start) item.start_time = start.value;
        item.location = box.querySelector('.poll-item-location').value;
    });
}

function namesList(members) {
    return members.map(m => `${escapeHtml(m.name)} ${escapeHtml(m.surname)}`).join(', ');
}

/** Eindeutige id eines Feldes im Abschlussdialog (für label for). */
function fieldId(index, name) {
    return `pollClose${index}-${name}`;
}

function typeAreaHtml(item, index) {
    if (closing.joint) {
        const type = (listData.types ?? []).find(t => Number(t.id) === item.type_id);
        return `<p class="poll-item-type-name">Terminart: <strong>${escapeHtml(type?.name ?? 'Terminart der Abstimmung')}</strong></p>`;
    }
    const choices = item.preview?.type_choices ?? null;
    if (choices === null) {
        return '<p class="input-hint">Terminarten werden geladen …</p>';
    }
    if (choices.length) {
        return `
            <div class="form-group">
                <label for="${fieldId(index, 'type')}">Terminart*</label>
                <select id="${fieldId(index, 'type')}" class="poll-item-type" data-action-change="polls-preview-close">
                    <option value="">Bitte wählen …</option>
                    ${choices.map(c => `<option value="${Number(c.id)}"${c.id === item.type_id ? ' selected' : ''}>${escapeHtml(c.name)}</option>`).join('')}
                </select>
            </div>`;
    }
    if (item.new_type !== null) {
        return `
            <div class="form-group">
                <label for="${fieldId(index, 'new-type')}">Neue Terminart (nur diese Gruppe)*</label>
                <input type="text" id="${fieldId(index, 'new-type')}" class="poll-item-new-type" maxlength="100" value="${escapeHtml(item.new_type)}">
                <small class="input-hint">Entsteht beim Abschließen mit Standardwerten, später in der Terminartenverwaltung änderbar.</small>
            </div>`;
    }
    if (isAdmin) {
        return `
            <div class="form-group poll-item-type-missing">
                <p class="input-hint">Es gibt keine Terminart, deren einzige Gruppe „${escapeHtml(item.label)}“ ist.</p>
                <button class="btn-secondary" type="button" data-action="polls-create-type" data-index="${index}">Terminart anlegen</button>
            </div>`;
    }
    return `<p class="poll-error">Es gibt keine Terminart, deren einzige Gruppe „${escapeHtml(item.label)}“ ist.
        Ein Admin muss sie anlegen, bevor für diese Gruppe ein Termin entstehen kann.</p>`;
}

function previewInfoHtml(item) {
    const p = item.preview;
    if (!item.include || !p) {
        return '';
    }
    const parts = [];
    parts.push(p.expected_yes.length
        ? `<p class="input-hint">Zusage beim Übernehmen (${p.expected_yes.length}): ${namesList(p.expected_yes)}</p>`
        : '<p class="input-hint">Niemand, der erwartet wird, hat diesen Vorschlag angekreuzt.</p>');
    if (p.not_expected.length) {
        parts.push(`<p class="poll-warning">Abgestimmt, aber nicht erwartet – bekommen keine Zusage: ${namesList(p.not_expected)}</p>`);
    }
    if (p.type_id !== null && !p.responses_possible) {
        parts.push('<p class="poll-warning">Diese Terminart erlaubt keine Rückmeldungen.</p>');
    }
    // Derselbe Konflikt kommt aus der Vorschau und aus der 409-Antwort: einmal zeigen.
    const conflicts = new Map();
    for (const c of [...(p.conflicts ?? []),
        ...closing.conflicts.filter(c => (c.group_id ?? null) === item.group_id)]) {
        conflicts.set(`${c.message}|${c.hint ?? ''}`, c);
    }
    for (const c of conflicts.values()) {
        parts.push(`<p class="poll-error">${escapeHtml(c.message)}${c.hint ? ' – ' + escapeHtml(c.hint) : ''}</p>`);
    }
    return parts.join('');
}

function renderCloseItems() {
    view.closeItems.innerHTML = closing.items.map((item, index) => {
        const option = optionById(item.option_id);
        const needsStart = option && !option.start_time;
        const optionChoices = closing.poll.options.map(o =>
            `<option value="${Number(o.id)}"${o.id === item.option_id ? ' selected' : ''}>${escapeHtml(formatPollOption(o))}</option>`
        ).join('');
        const include = closing.joint ? '' : `
            <div class="form-group">
                <label class="checkbox-label">
                    <input type="checkbox" class="poll-item-include" data-action-change="polls-preview-close"${item.include ? ' checked' : ''}>
                    Termin für diese Gruppe anlegen
                </label>
            </div>`;
        const id = name => fieldId(index, name);
        const fields = !item.include ? '' : `
            <div class="poll-item-fields">
                <div class="form-group">
                    <label for="${id('option')}">Vorschlag*</label>
                    <select id="${id('option')}" class="poll-item-option" data-action-change="polls-preview-close">${optionChoices}</select>
                </div>
                ${typeAreaHtml(item, index)}
                <div class="form-group">
                    <label for="${id('title')}">Titel*</label>
                    <input type="text" id="${id('title')}" class="poll-item-title" value="${escapeHtml(item.title)}">
                </div>
                ${needsStart ? `
                <div class="form-group">
                    <label for="${id('start')}">Beginn* (der Vorschlag hat keine Uhrzeit)</label>
                    <input type="time" id="${id('start')}" class="poll-item-start" required data-action-change="polls-preview-close" value="${escapeHtml(item.start_time)}">
                </div>` : ''}
                <div class="form-group">
                    <label for="${id('location')}">Ort</label>
                    <input type="text" id="${id('location')}" class="poll-item-location" value="${escapeHtml(item.location)}">
                </div>
            </div>`;
        // Ausgelassene Gruppen behalten ihren Vorschlag, ohne dass er sichtbar ist.
        const hiddenOption = item.include ? '' : `<select class="poll-item-option" hidden>${optionChoices}</select>
            <input type="hidden" class="poll-item-title" value="${escapeHtml(item.title)}">
            <input type="hidden" class="poll-item-location" value="${escapeHtml(item.location)}">`;
        return `
            <fieldset class="poll-close-item" data-index="${index}">
                <legend>${escapeHtml(item.label)}</legend>
                ${include}${fields}${hiddenOption}
                ${previewInfoHtml(item)}
            </fieldset>`;
    }).join('');
    updateTakeResponses();
}

/**
 * Zeichnet die Eintraege neu, nachdem eine Vorschau zurueckkam. Vorher werden
 * die Eingaben uebernommen -- Titel, Ort und Name der neuen Terminart haben
 * keinen Change-Handler, getipptes ginge sonst verloren. Fokus und Cursor
 * bleiben im selben Feld.
 */
function refreshCloseItems() {
    syncCloseItems();
    const active = document.activeElement;
    const box = active?.closest?.('.poll-close-item');
    let focus = null;
    if (box && view.closeItems.contains(box)) {
        const cls = [...active.classList].find(c => c.startsWith('poll-item-'));
        let caret = null;
        try {
            caret = [active.selectionStart, active.selectionEnd];
        } catch {
            caret = null;   // type="time" kennt keine Auswahl
        }
        focus = cls ? { index: box.dataset.index, cls, caret } : null;
    }
    renderCloseItems();
    if (focus) {
        const el = view.closeItems.querySelector(`.poll-close-item[data-index="${focus.index}"] .${focus.cls}`);
        if (el) {
            el.focus();
            if (focus.caret && focus.caret[0] !== null) {
                try {
                    el.setSelectionRange(focus.caret[0], focus.caret[1]);
                } catch {
                    // Feld ohne Cursor
                }
            }
        }
    }
}

/** Das Haekchen sperrt, sobald eine gewaehlte, bestehende Terminart keine Rueckmeldung erlaubt. */
function updateTakeResponses() {
    // Ohne type_id meldet die Vorschau responses_possible = true (neue Terminart
    // entstuende mit Rueckmeldung) -- das sagt nichts ueber eine bestehende Art.
    const blocked = closing.items.filter(item => item.include && item.preview
        && item.preview.type_id !== null && item.preview.responses_possible === false);
    view.take.disabled = blocked.length > 0;
    if (blocked.length) {
        view.take.checked = false;
        view.takeBlocked.textContent = 'Nicht möglich: Die Terminart für '
            + blocked.map(i => `„${i.label}“`).join(', ')
            + ' erlaubt keine Rückmeldungen. Rückmeldung in der Terminartenverwaltung erlauben oder eine andere Terminart wählen.';
    }
    view.takeBlocked.hidden = !blocked.length;
}

function previewPayload() {
    return closing.items.filter(item => item.include).map(item => {
        const entry = { group_id: item.group_id, option_id: item.option_id };
        if (!closing.joint && item.type_id !== null && item.new_type === null) entry.type_id = item.type_id;
        const option = optionById(item.option_id);
        if (option && !option.start_time && item.start_time) entry.start_time = item.start_time;
        return entry;
    });
}

async function requestPreview() {
    if (!closing) {
        return;
    }
    const payload = previewPayload();
    const included = closing.items.filter(item => item.include);
    if (!payload.length) {
        refreshCloseItems();
        return;
    }
    const seq = ++previewSeq;
    const result = await apiCall('polls', 'GET', null,
        { id: closing.poll.id, preview: 'close', items: JSON.stringify(payload) }, { silentStatuses: [400, 409] });
    if (seq !== previewSeq || !closing) {
        return;
    }
    if (!result?.success) {
        view.closeError.textContent = result?.message || 'Die Vorschau konnte nicht geladen werden.';
        refreshCloseItems();
        return;
    }
    view.closeError.textContent = '';
    // Was waehrend der Anfrage getippt wurde, zuerst in den Zustand
    syncCloseItems();
    let again = false;
    result.data.items.forEach((preview, i) => {
        const item = included[i];
        item.preview = preview;
        if (closing.joint) {
            return;
        }
        const ids = preview.type_choices.map(c => c.id);
        if (item.type_id !== null && !ids.includes(item.type_id)) {
            item.type_id = null;
        }
        // Genau eine passende Terminart: vorbelegen und fuer sie neu pruefen
        if (item.type_id === null && item.new_type === null && ids.length === 1) {
            item.type_id = ids[0];
            again = true;
        }
    });
    refreshCloseItems();
    if (again) {
        await requestPreview();
    }
}

function onCloseChange() {
    if (!closing) {
        return;
    }
    syncCloseItems();
    closing.conflicts = [];
    renderCloseItems();
    requestPreview();
}

function createTypeFor(index) {
    if (!closing || !isAdmin) {
        return;
    }
    syncCloseItems();
    const item = closing.items[index];
    if (!item) {
        return;
    }
    item.type_id = null;
    item.new_type = `Registerprobe ${item.label}`;
    renderCloseItems();
    view.closeItems.querySelector(`.poll-close-item[data-index="${index}"] .poll-item-new-type`)?.focus();
    requestPreview();
}

function validateClose() {
    const included = closing.items.filter(item => item.include);
    if (!included.length) return 'Bitte wähle mindestens eine Gruppe, für die ein Termin entsteht.';
    for (const item of included) {
        const option = optionById(item.option_id);
        if (!option) return `${item.label}: Bitte wähle einen Vorschlag.`;
        if (!closing.joint && item.type_id === null && !(item.new_type ?? '').trim()) {
            return `${item.label}: Bitte wähle eine Terminart${isAdmin ? ' oder lege eine an' : ''}.`;
        }
        if (!item.title.trim()) return `${item.label}: Bitte gib einen Titel an.`;
        if (!option.start_time && !item.start_time) return `${item.label}: Der Vorschlag hat keine Uhrzeit – bitte einen Beginn angeben.`;
    }
    return null;
}

async function submitClose() {
    if (!closing || busy) {
        return;
    }
    syncCloseItems();
    const problem = validateClose();
    if (problem) {
        view.closeError.textContent = problem;
        return;
    }
    const included = closing.items.filter(item => item.include);
    const count = included.length;
    const ok = await showConfirm(
        `${count === 1 ? 'Einen Termin' : count + ' Termine'} anlegen und die Abstimmung abschließen? Danach sind keine Stimmen und keine Änderungen mehr möglich.`,
        'Abstimmung abschließen'
    );
    if (!ok || !closing) {
        return;
    }
    const items = included.map(item => {
        const entry = { group_id: item.group_id, option_id: item.option_id, title: item.title.trim() };
        if (!closing.joint) {
            if (item.new_type !== null && item.type_id === null) {
                entry.new_type = { type_name: item.new_type.trim() };
            } else {
                entry.type_id = item.type_id;
            }
        }
        const option = optionById(item.option_id);
        if (!option.start_time) entry.start_time = item.start_time;
        if (item.location.trim()) entry.location = item.location.trim();
        return entry;
    });
    const years = new Set(included.map(item => Number(optionById(item.option_id).date.slice(0, 4))));

    busy = true;
    view.closeSubmit.disabled = true;
    view.closeError.textContent = '';
    try {
        const poll = closing.poll;
        const result = await apiCall('polls', 'POST', { action: 'close', take_responses: view.take.checked, items },
            { id: poll.id }, { silentStatuses: [400, 403, 409] });
        if (!result?.success) {
            if (result?.code === 'APPOINTMENT_CONFLICT') {
                closing.conflicts = result.conflicts ?? [];
                renderCloseItems();
            }
            if (result?.code === 'POLL_CLOSED') {
                view.closeModal.classList.remove('active');
                closing = null;
                showToast(result.message, 'warning');
                await openResults(poll.id);
                return;
            }
            view.closeError.textContent = result?.message || 'Die Abstimmung konnte nicht abgeschlossen werden.';
            return;
        }
        for (const year of years) {
            await invalidateCache('appointments', year);
        }
        await invalidateCache('types');
        await refreshYearFilters();
        view.closeModal.classList.remove('active');
        closing = null;
        const n = (result.appointments ?? []).length;
        showToast(`Abstimmung abgeschlossen, ${n === 1 ? 'ein Termin' : n + ' Termine'} angelegt`, 'success');
        loadList();
        await openResults(poll.id);
    } finally {
        busy = false;
        view.closeSubmit.disabled = false;
    }
}

function closeModal(el) {
    const modal = byId(el.dataset.modal);
    if (!modal || busy) {
        return;
    }
    modal.classList.remove('active');
    if (modal === view.closeModal) {
        closing = null;
        ++previewSeq;
    }
}

registerActions({
    'close-polls-modal': (el) => closeModal(el),
    'polls-add-option': () => addOptionRow().focus(),
    'polls-back': () => {
        showList();
        loadList();
    },
    'polls-copy-link': () => copyLink(),
    // FI-28: Text kommt fertig vom Server (Feld share, nur bei offener Abstimmung).
    'polls-share': () => openShareDialog(current?.share),
    'polls-create-type': (el) => createTypeFor(Number(el.dataset.index)),
    'polls-delete': (el) => deletePoll(Number(el.dataset.id)),
    'polls-mode-change': () => applyMode(),
    'polls-open-close': () => openCloseDialog(),
    'polls-open-deadline': () => openDeadlineDialog(),
    'polls-open-create': () => openEditor(null),
    'polls-open-edit': (el) => openEditForId(Number(el.dataset.id)),
    'polls-open-results': (el) => openResults(Number(el.dataset.id)),
    'polls-preview-close': () => onCloseChange(),
    'polls-refresh': () => showPollSection(),
    'polls-remove-option': (el) => {
        el.closest('.poll-option-row')?.remove();
        updateOptionControls();
    },
    'polls-save': () => savePoll(),
    'polls-save-deadline': () => saveDeadline(),
    'polls-set-grouping': (el) => setResultsGrouping(el.dataset.value),
    'polls-submit-close': () => submitClose(),
    'polls-toggle-all-sections': (el) => toggleAllSections((el.dataset.keys ?? '').split('|').filter(Boolean)),
    'polls-toggle-section': (el) => toggleSection(el.dataset.key),
});
