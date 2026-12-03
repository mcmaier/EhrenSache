/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 *
 * Copyright (c) 2026 Martin Maier
 *
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 */

// Teilen in Messenger (FI-28): Vorschau-Dialog fuer einen fertigen Text samt
// Link, den das Backend im Feld `share` liefert. Der Server verschickt nichts;
// ein Mensch postet den Text ueber das Teilen-Menue, die Zwischenablage oder
// WhatsApp. Spec docs/superpowers/specs/2026-12-03-fi-28-teilen-in-messenger-design.md, 4.3.

import { showToast } from './ui.js';
import { registerActions } from './actions.js';
import { trapFocus } from './utils.js';

let currentText = '';
// Freigabe des Fokusfangs; null, solange der Dialog zu ist
let releaseFocusTrap = null;

/**
 * Oeffnet den Dialog mit der Vorschau.
 *
 * @param {{text: string, url: string}} share
 */
export function openShareDialog(share) {
    if (!share?.text) {
        return;
    }
    currentText = share.text;
    document.getElementById('shareText').value = share.text;
    document.getElementById('shareWhatsapp').href = 'https://wa.me/?text=' + encodeURIComponent(share.text);
    document.getElementById('shareNativeButton').hidden = typeof navigator.share !== 'function';
    const modal = document.getElementById('shareModal');
    modal.classList.add('active');
    document.addEventListener('keydown', onKey);

    // Tab bleibt im Dialog; der Fokus startet auf der haeufigsten Aktion,
    // nicht auf dem Schliessen-Kreuz, das trapFocus als erstes faende.
    releaseFocusTrap?.(false);
    releaseFocusTrap = trapFocus(modal.querySelector('.modal-content'), closeShareDialog);
    modal.querySelector('[data-action="share-copy"]').focus();
}

function closeShareDialog() {
    // Escape erreicht den Fang und den Hoerer auf document -- der zweite
    // Aufruf findet den Dialog schon geschlossen.
    if (!releaseFocusTrap) {
        return;
    }
    document.getElementById('shareModal').classList.remove('active');
    document.removeEventListener('keydown', onKey);
    const release = releaseFocusTrap;
    releaseFocusTrap = null;
    // Zurueck auf den Knopf, der den Dialog geoeffnet hat
    release();
}

function onKey(e) {
    if (e.key === 'Escape') {
        closeShareDialog();
    }
}

function shareNative() {
    // Direkt aus dem Klick: Ein await davor kostet die Nutzergeste, Safari
    // verweigert dann das Teilen-Menue (Spec 3, Weg C). Den Link traegt der Text.
    navigator.share({ text: currentText }).catch((err) => {
        if (err?.name !== 'AbortError') {
            showToast('Teilen nicht möglich – bitte den Text kopieren', 'warning');
        }
    });
}

function copyText() {
    const area = document.getElementById('shareText');
    const fallback = () => {
        area.select();
        const ok = document.execCommand('copy');
        showToast(ok ? 'Text kopiert' : 'Bitte den Text manuell kopieren', ok ? 'success' : 'warning');
    };
    if (navigator.clipboard?.writeText) {
        navigator.clipboard.writeText(currentText).then(() => showToast('Text kopiert', 'success'), fallback);
    } else {
        fallback();
    }
}

registerActions({
    'share-close': () => closeShareDialog(),
    'share-copy': () => copyText(),
    'share-native': () => shareNative(),
});
