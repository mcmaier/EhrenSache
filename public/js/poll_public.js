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

import { formatPollOption } from './poll_dates.js';

// Öffentliche Abstimmungsseite (FI-26). Der Token steht im URL-Fragment und
// geht damit weder in Server-Logs noch in einen Referer. Texte vom Server
// kommen ausschließlich über textContent oder DOM-Knoten auf die Seite.

// Vereinsname und Logo kommen von theme.js (Anfrage appearance, rein kosmetisch).
// Dynamischer Import derselben Adresse wie im <script>-Tag der Seite, also
// dieselbe Modulinstanz. Die Abstimmung darf nicht darauf warten.
const themeReady = import('./theme.js').catch(() => {});

const byId = id => document.getElementById(id);
const token = location.hash.slice(1);
const status = byId('pollStatus');
const form = byId('pollVoteForm');
const identity = byId('pollIdentityFields');
const choiceFields = byId('pollChoiceFields');
const optionsList = byId('pollOptions');
const groups = byId('pollGroup');
const errorBox = byId('pollError');
const done = byId('pollDone');
const countsBox = byId('pollCounts');
let revision;
let optionTexts = new Map();
let demo = false;

async function request(action, data = {}) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 20000);
    try {
        const response = await fetch('./api/api.php?resource=poll_public', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'omit',
            cache: 'no-store',
            signal: controller.signal,
            body: JSON.stringify({ action, token, ...data })
        });
        let body = {};
        try { body = await response.json(); } catch { /* keine JSON-Antwort */ }
        return { ...body, ok: response.ok, status: response.status };
    } finally {
        clearTimeout(timer);
    }
}

function showMessage(text) {
    form.hidden = true;
    done.hidden = true;
    status.textContent = text;
}

async function loadPoll() {
    if (!/^[0-9a-f]{32}$/.test(token)) {
        showMessage('Dieser Abstimmungslink ist ungültig.');
        return false;
    }
    try {
        const result = await request('read');
        if (!result.ok) {
            showMessage(result.status === 404 || result.status === 410
                ? (result.message || 'Die Abstimmung ist nicht erreichbar.')
                : 'Die Abstimmung konnte nicht geladen werden.');
            return false;
        }
        const poll = result.data;
        revision = poll.revision;
        byId('pollTitle').textContent = poll.title;
        document.title = poll.title;
        // theme.js setzt document.title auf den Vereinsnamen; der Titel wird erst
        // danach gesetzt, ohne dass die Abstimmung darauf wartet.
        themeReady.then(() => {
            const orgName = byId('pollOrgName').textContent.trim();
            document.title = orgName ? poll.title + ' – ' + orgName : poll.title;
        });
        const description = byId('pollDescription');
        description.textContent = poll.description ?? '';
        description.hidden = !poll.description;
        byId('pollGroupLabel').textContent = poll.group_label;

        optionsList.replaceChildren();
        optionTexts = new Map();
        for (const option of poll.options) {
            const text = formatPollOption(option);
            optionTexts.set(String(option.option_id), text);
            const label = document.createElement('label');
            label.className = 'poll-option';
            const input = document.createElement('input');
            input.type = 'checkbox';
            input.value = String(option.option_id);
            const span = document.createElement('span');
            span.textContent = text;
            label.append(input, span);
            optionsList.append(label);
        }
        const selectedGroup = groups.value;
        groups.length = 1;
        for (const group of poll.groups) {
            groups.add(new Option(group.name, String(group.id)));
        }
        groups.value = selectedGroup;
        form.hidden = false;
        done.hidden = true;
        status.textContent = '';
        if (poll.demo) {
            setDemo();
        }
        return true;
    } catch {
        showMessage('Die Abstimmung konnte nicht geladen werden. Bitte lade die Seite erneut.');
        return false;
    }
}

form.addEventListener('change', () => { errorBox.textContent = ''; });

form.addEventListener('submit', async event => {
    event.preventDefault();
    errorBox.textContent = '';
    const first = byId('pollFirstName').value.trim();
    const last = byId('pollLastName').value.trim();
    if (!groups.value || !first || !last) {
        errorBox.textContent = 'Bitte wähle eine Gruppe und gib Vor- und Nachnamen an.';
        return;
    }
    const choices = [...optionsList.querySelectorAll('input:checked')].map(input => Number(input.value));
    setBusy(true);
    try {
        const result = await request('vote', {
            revision,
            group_id: Number(groups.value),
            first_name: first,
            last_name: last,
            choices
        });
        if (result.demo) {
            setDemo();
            errorBox.textContent = DEMO_TEXT;
        } else if (result.ok) {
            showDone(result.counts, choices.length);
        } else if (result.reload) {
            // Die Abstimmung wurde geändert: neu laden, Namen bleiben stehen.
            if (await loadPoll()) {
                errorBox.textContent = 'Die Abstimmung wurde inzwischen geändert. Bitte prüfe die Termine und gib deine Stimme erneut ab.';
            }
        } else if (result.status === 404 || result.status === 410) {
            showMessage(result.message || 'Die Abstimmung ist beendet.');
        } else if (result.status === 429) {
            errorBox.textContent = 'Zu viele Versuche. Bitte warte eine Minute und versuche es erneut.';
        } else {
            errorBox.textContent = result.message || 'Deine Stimme konnte nicht gespeichert werden.';
        }
    } catch {
        errorBox.textContent = 'Der Server hat die Abgabe nicht bestätigt. Bitte versuche es erneut.';
    } finally {
        setBusy(false);
    }
});

// Demo: Die Seite liest, abstimmen sperrt der Server. Hinweis statt Fehlermeldung.
const DEMO_TEXT = 'Das ist die Demo: Hier kannst du dir die Abstimmung ansehen, aber nicht abstimmen.';

function setDemo() {
    demo = true;
    status.textContent = DEMO_TEXT;
    identity.disabled = true;
    choiceFields.disabled = true;
    byId('pollSubmit').disabled = true;
}

function setBusy(busy) {
    if (demo) {
        return;
    }
    identity.disabled = busy;
    choiceFields.disabled = busy;
    byId('pollSubmit').disabled = busy;
}

function showDone(counts, chosen) {
    form.hidden = true;
    done.hidden = false;
    status.textContent = chosen > 0
        ? 'Danke, deine Stimme wurde gespeichert.'
        : 'Danke, deine Stimme wurde gespeichert (kein Termin passt).';
    countsBox.replaceChildren();
    if (counts && typeof counts === 'object') {
        const heading = document.createElement('p');
        heading.textContent = 'Bisherige Stimmen:';
        countsBox.append(heading);
        for (const [optionId, text] of optionTexts) {
            const row = document.createElement('p');
            row.className = 'poll-count';
            row.textContent = `${text}: ${Number(counts[optionId] ?? 0)}`;
            countsBox.append(row);
        }
    }
}

loadPoll();
