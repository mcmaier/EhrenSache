/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 *
 * Copyright (c) 2026 Martin Maier
 *
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 */

// Abstimmungen in der Check-in-App (FI-26): openItemHtml() mit Art "poll" und
// die Leseansicht des Letzten Stands. app.js ist zu gross zum Laden; die
// Funktion wird aus dem Quelltext geschnitten.
// Aufruf: node --test tests/js/pwa_polls.test.mjs

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const APP = readFileSync(new URL('../../public/checkin/js/app.js', import.meta.url), 'utf8').replace(/\r\n/g, '\n');
const SNAP = readFileSync(new URL('../../public/checkin/js/snapshot.js', import.meta.url), 'utf8');

function cut(src, name) {
    const start = src.indexOf(`function ${name}(`);
    assert.notEqual(start, -1, `${name}() fehlt`);
    return src.slice(start, src.indexOf('\n}', start) + 2);
}

const escapeHtml = v => String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

function loadOpenItemHtml() {
    const ctx = vm.createContext({ escapeHtml, localStorage: { getItem: () => null }, document: {} });
    vm.runInContext(`${SNAP}\n${cut(APP, 'openItemsWhen')}\n${cut(APP, 'openItemHtml')}\n;globalThis.f = openItemHtml;`, ctx);
    return ctx.f;
}

test('openItemHtml: Abstimmung zeigt Titel, Gruppe und Ablauf, nicht "Arbeitszeit"', () => {
    const html = loadOpenItemHtml()({
        kind: 'poll', state: 'open', poll_id: 7, group_id: 3,
        title: 'Probe <b>x</b>', group_name: 'Tenor', expires_at: '2031-06-15 12:00:00'
    });
    assert.match(html, /data-kind="poll"/);
    assert.match(html, /Probe &lt;b&gt;x&lt;\/b&gt;/);
    assert.match(html, /Tenor/);
    assert.match(html, /Abstimmung/);
    assert.match(html, /bis /);
    assert.doesNotMatch(html, /Arbeitszeit/);
    assert.doesNotMatch(html, /undefined|NaN/);
});

test('openItemHtml: Abstimmung ohne Gruppe nennt keine Gruppe', () => {
    const html = loadOpenItemHtml()({
        kind: 'poll', state: 'open', poll_id: 7, group_id: null,
        title: 'Fest', group_name: null, expires_at: '2031-06-15 12:00:00'
    });
    assert.doesNotMatch(html, /null/);
});

// --- Leseansicht ---------------------------------------------------------

class FakeEl {
    constructor(tag) { this.tag = tag; this.className = ''; this.textContent = ''; this.children = []; }
    appendChild(c) { this.children.push(c); return c; }
    replaceChildren(...c) { this.children = c; }
}
const texts = root => [root.textContent, ...root.children.flatMap(texts)].filter(Boolean);

function view(snap, now) {
    const ctx = vm.createContext({ localStorage: { getItem: () => null }, document: { createElement: t => new FakeEl(t) } });
    vm.runInContext(`${SNAP}\n;globalThis.r = renderSnapshotView;`, ctx);
    const root = new FakeEl('div'); const stamp = new FakeEl('div');
    ctx.r(root, stamp, snap, now);
    return texts(root);
}

const base = { version: 1, member_id: 2, saved_at: '2031-06-10T10:00:00.000Z', header: { organization: 'V', member: 'A' },
    appointments: { saved_at: '2031-06-10T10:00:00.000Z', items: [] }, history: null };

test('Leseansicht: offene Abstimmungen nur zum Lesen, abgelaufene fehlen', () => {
    const t = view({ ...base, polls: { saved_at: '2031-06-10T10:00:00.000Z', items: [
        { title: 'Offen', group_name: 'Tenor', expires_at: '2031-06-15 12:00:00', voted: false,
          options: [{ date: '2031-06-20', start_time: '19:00', end_time: null }] },
        { title: 'Vorbei', group_name: null, expires_at: '2031-06-01 12:00:00', voted: true, options: [] }
    ] } }, new Date('2031-06-10T12:00:00Z'));
    assert.ok(t.includes('Offene Abstimmungen'));
    assert.ok(t.includes('Offen'));
    assert.ok(!t.includes('Vorbei'));
});

test('Leseansicht: Schnappschuss ohne Teil polls bleibt gueltig', () => {
    const t = view(base, new Date('2031-06-10T12:00:00Z'));
    assert.ok(!t.includes('Offene Abstimmungen'));
});

test('Leseansicht: abgeschalteter Teil polls blendet den Abschnitt aus', () => {
    const t = view({ ...base, polls: { off: true } }, new Date('2031-06-10T12:00:00Z'));
    assert.ok(!t.includes('Offene Abstimmungen'));
});
