/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 * 
 * Copyright (c) 2026 Martin Maier
 * 
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 */

// Der Schalter wird nicht gesetzt, sondern aus der Herkunft abgeleitet: lokal
// laut, auf jeder echten Domain still. Damit gibt es beim Merge dev -> main
// nichts mehr umzuschalten, und bei allem Unbekannten faellt der Wert auf false.
// Zum Nachsehen auf einer echten Installation: localStorage.setItem('es_debug', '1')
// in der Konsole. Bewusst kein URL-Parameter — der waere per Link von aussen
// ausloesbar und wuerde bei einem Mitglied unbemerkt die Konsole fuellen.
const DEBUG = (() => {
    const h = location.hostname;
    if (h === 'localhost' || h === '127.0.0.1' || h === '::1'
        || h.endsWith('.local') || h.endsWith('.test')
        || h.startsWith('192.168.') || h.startsWith('10.')) {
        return true;
    }
    try {
        return localStorage.getItem('es_debug') === '1';
    } catch (e) {
        return false;
    }
})();

const debug = {
  log:  (...args) => DEBUG && console.log(...args),
  warn: (...args) => DEBUG && console.warn(...args),
  error:(...args) => DEBUG && console.error(...args)
};

// ========================================
// KONFIGURATION
// ========================================
// Ermittle automatisch den korrekten Basis-Pfad
const API_BASE = (() => {
    const origin = window.location.origin;
    const pathname = window.location.pathname;
    
    // Extrahiere Basis-Pfad (alles vor /checkin/)
    // z.B. /ehrenzeit/checkin/ → /ehrenzeit/
    const match = pathname.match(/^(.*?)\/checkin\//);
    const basePath = match ? match[1] : '';
    
    debug.log('PWA API Base:', basePath);

    return `${origin}${basePath}/api/api.php`;    
})();

// ========================================
// STATE MANAGEMENT
// ========================================

const UI_STATE = {
    IDLE: 'idle',           // Ruhezustand
    QR_SCANNING: 'qr',      // QR-Scanner aktiv
    NFC_SCANNING: 'nfc'     // NFC-Scanner aktiv
};


let appearanceSettings = {
    organization_name: 'EhrenSache',
    primary_color: '#1F5FBF',
    background_color: '#f8f9fa'
};

let currentUIState = UI_STATE.IDLE;
let apiToken = null;
let userData = null;
let html5QrCode = null;
let isScanning = false;
let isNFCScanning = false;
let tickTimer = null;
let appointments = [];
let appointmentTypes = [];

// Laufender Abruf der Terminarten aus Stufe 3 des Starts. Der Verlauf faerbt
// nach Terminart und wartet darauf (OI-121).
let appointmentTypesLoad = null;

// Steigt bei jedem Abmelden. Ein Start, der danach noch Antworten bekommt,
// zeichnet nichts mehr (OI-121).
let sessionGeneration = 0;

// Rueckmelde-Link aus dem Kalender-Abo (FI-8): checkin/#rueckmeldung=<id>.
// Das Fragment geht nicht an den Server, der Link traegt kein Token. Gelesen
// wird es hier beim Laden; die Anmeldung laeuft ohne Neuladen in der Seite,
// das Fragment bleibt also stehen, bis startSession() es einloest.
let pendingResponseLink = parseResponseDeepLink(window.location.hash);

let checkinAppointments = [];
let clientSettings = { checkin_auto_create_appointment: '1', checkin_tolerance_hours: '2' };
// Aktion des Bestaetigungsdialogs: Seit OI-125 loescht er nicht mehr nur
// Antraege, sondern auch Termine -- wer ihn oeffnet, gibt mit, was „Loeschen“ tut.
let confirmDeleteAction = null;
let confirmDeleteOpener = null;
let nfcAbortController = null;
let nfcAvailable = false;
let currentStatsYear = new Date().getFullYear();
let currentEditAppointmentId = null;

// ========================================
// SERVICE WORKER (App-Rahmen, OI-43)
// ========================================
// Der Worker haelt den Rahmen vor. Eine neue Version installiert er im
// Hintergrund; sie wartet, bis das Mitglied sie ueber die Hinweisleiste
// uebernimmt. Erst dann laedt die Seite neu.
let swRegistration = null;
let updateRequested = false;

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('./service-worker.js', { scope: './' })
        .then(reg => {
            swRegistration = reg;
            debug.log('✓ Service Worker registriert:', reg.scope);
            watchForUpdate(reg);
        })
        .catch(err => debug.log('✗ Service Worker Fehler:', err));

    // Auch die Erstinstallation wechselt den Controller (clients.claim()).
    // Neu geladen wird nur, wenn das Mitglied es ueber den Knopf verlangt hat.
    let reloading = false;
    navigator.serviceWorker.addEventListener('controllerchange', () => {
        if (!updateRequested || reloading) return;
        reloading = true;
        window.location.reload();
    });
}

/**
 * Zeigt die Hinweisleiste, sobald eine neue Version wartet. Ohne bisherigen
 * Controller ist es die Erstinstallation — dann gibt es nichts anzubieten.
 */
function watchForUpdate(reg) {
    if (reg.waiting && navigator.serviceWorker.controller) {
        showUpdateBanner(true);
    }

    // Eine Installation, die beim Aufloesen von register() schon laeuft, hat
    // ihr updatefound bereits ausgeloest und wuerde sonst uebersehen.
    if (reg.installing) trackWorker(reg.installing);

    reg.addEventListener('updatefound', () => {
        if (reg.installing) trackWorker(reg.installing);
    });
}

function trackWorker(worker) {
    worker.addEventListener('statechange', () => {
        if (worker.state === 'installed' && navigator.serviceWorker.controller) {
            showUpdateBanner(true);
        }
        // Hat der Worker ohne Knopf uebernommen (Umstieg vom
        // Durchreich-Worker), gibt es nichts mehr anzubieten.
        // Bekannte Grenze: Ein zweiter offener Tab, in dem niemand getippt
        // hat, versteckt seine Leiste ebenfalls und laeuft mit dem alten
        // Rahmen weiter, bis er neu geladen wird -- in einer installierten
        // PWA selten, Folge nur eine verpasste Leiste. Bewusst so gelassen:
        // Liesse man die Leiste stehen, bliebe sie beim Umstieg vom
        // Durchreich-Worker grundlos sichtbar.
        if (worker.state === 'activated' && !updateRequested) {
            showUpdateBanner(false);
        }
    });
}

function showUpdateBanner(visible) {
    const banner = document.getElementById('updateBanner');
    if (banner) banner.hidden = !visible;
}

function applyUpdate() {
    const waiting = swRegistration?.waiting;
    if (!waiting) {
        window.location.reload();
        return;
    }
    updateRequested = true;
    waiting.postMessage({ type: 'SKIP_WAITING' });
}

// ========================================
// DOM ELEMENTS (werden nach DOMContentLoaded gesetzt)
// ========================================
const screens = {
    login: document.getElementById('loginScreen'),
    main: document.getElementById('mainScreen')
};

let elements = {};

// ========================================
// INITIALIZATION
// ========================================
document.addEventListener('DOMContentLoaded', function() {

    loadAppearanceSettings();

    // DOM Elements cachen
    elements = {
        emailInput: document.getElementById('emailInput'),
        passwordInput: document.getElementById('passwordInput'),
        saveLoginCheckbox: document.getElementById('saveLoginCheckbox'),
        //showTokenLoginButton: document.getElementById('showTokenLoginButton'),
        //tokenLoginSection: document.getElementById('tokenLoginSection'),
        //apiTokenInput: document.getElementById('apiTokenInput'),
        //tokenLoginButton: document.getElementById('tokenLoginButton'),
        loginScreen: document.getElementById('loginScreen'),
        mainScreen: document.getElementById('mainScreen'),
        loginForm: document.getElementById('loginForm'),
        loginError: document.getElementById('loginError'),
        logoutBtn: document.getElementById('logoutBtn'),
        userName: document.getElementById('userName'),
        userRole: document.getElementById('userRole'),
        currentDate: document.getElementById('currentDate'),
        currentTime: document.getElementById('currentTime'),
        scanButton: document.getElementById('scanButton'),
        statusMessage: document.getElementById('statusMessage'),
        qrReader: document.getElementById('qr-reader'),
        history: document.getElementById('history'),
        historyList: document.getElementById('historyList'),
        offlineIndicator: document.getElementById('offlineIndicator'),
        manualCodeBtn: document.getElementById('manualCodeBtn'),
        exceptionBtn: document.getElementById('exceptionBtn'),
        manualCodeModal: document.getElementById('manualCodeModal'),
        closeManualCodeBtn: document.getElementById('closeManualCodeBtn'),
        submitManualCodeBtn: document.getElementById('submitManualCodeBtn'),
        manualCode: document.getElementById('manualCode'),
        exceptionModal: document.getElementById('exceptionModal'),        
        closeExceptionBtn: document.getElementById('closeExceptionBtn'),
        submitExceptionBtn: document.getElementById('submitExceptionBtn'),
        exceptionAppointment: document.getElementById('exceptionAppointment'),
        exceptionArrivalTime: document.getElementById('exceptionArrivalTime'),
        exceptionArrivalHint: document.getElementById('exceptionArrivalHint'),
        exceptionReason: document.getElementById('exceptionReason'),
        confirmDeleteModal: document.getElementById('confirmDeleteModal'),
        closeConfirmDeleteBtn: document.getElementById('closeConfirmDeleteBtn'),
        submitConfirmDeleteBtn: document.getElementById('submitConfirmDeleteBtn'),
        stopScanButton: document.getElementById('stopScanButton'),        
        nfcButton: document.getElementById('nfcButton'),
        toDashboardBtn: document.getElementById('toDashboardBtn'),
        checkinDivider: document.getElementById('checkinDivider'),
        nfcScannerContainer: document.getElementById('nfcScannerContainer'),
        scannerContainer: document.getElementById('scannerContainer')
    };

    // Event Listeners
    elements.loginForm.addEventListener('submit', handleLogin);
    //elements.showTokenLoginButton.addEventListener('click', toggleTokenLogin);
    //elements.tokenLoginButton.addEventListener('click', handleTokenLogin);
    elements.logoutBtn.addEventListener('click', requestLogout);
    document.getElementById('updateReloadBtn')?.addEventListener('click', applyUpdate);
    elements.scanButton.addEventListener('click', toggleScanner);
    elements.manualCodeBtn.addEventListener('click', openManualCodeInput);
    elements.exceptionBtn.addEventListener('click', openExceptionModal);
    elements.closeManualCodeBtn.addEventListener('click', closeManualCodeModal);
    elements.submitManualCodeBtn.addEventListener('click', submitManualCode);
    elements.closeExceptionBtn.addEventListener('click', closeExceptionModal);
    // Das Fenster der Ankunftszeit haengt am gewaehlten Termin.
    elements.exceptionAppointment.addEventListener('change', updateExceptionArrivalBounds);
    elements.submitExceptionBtn.addEventListener('click', submitException);  
    elements.closeConfirmDeleteBtn.addEventListener('click', closeConfirmDeleteModal);
    elements.submitConfirmDeleteBtn.addEventListener('click', submitConfirmDelete);   
    elements.stopScanButton.addEventListener('click', toggleScanner);
    // Ausweg aus dem laufenden Sucher, in beiden Absichten. openManualCodeInput
    // stoppt die Kamera selbst, bevor das Eingabefeld erscheint.
    document.getElementById('scanManualBtn')?.addEventListener('click', openManualCodeInput);
    elements.nfcButton.addEventListener('click', toggleNFCReader);        
    toDashboardBtn.addEventListener('click', handleDashboardNavigation);

    // Knoepfe aus per innerHTML erzeugtem Markup: ein Zuhoerer fuer alle, die
    // Aktion steht in data-action, die Argumente in data-*. Inline-onclick
    // blockiert die CSP der PWA (OI-17, checkin/.htaccess).
    const dataActions = {
        'attendance-grouping':  (el) => window.setAttendanceGrouping(el.dataset.stage),
        'responses-grouping':   (el) => window.setResponsesGrouping(el.dataset.stage),
        'attendance-view':      (el) => setAttendanceView(el.dataset.view),
        'toggle-response-section':      (el) => toggleResponseSection(el.dataset.key),
        'correct-work-session': (el) => openWorkSessionModal(Number(el.dataset.sessionId)),
        'delete-exception':     (el) => deleteException(Number(el.dataset.exceptionId)),
        'start-retry':          () => checkAutoLogin(),
        'start-switch-account': () => switchAccount(),
        'start-snapshot':       () => openSnapshotView(),
        'snapshot-reconnect':   () => checkAutoLogin()
    };
    document.addEventListener('click', (event) => {
        const el = event.target.closest('[data-action]');
        const action = el ? dataActions[el.dataset.action] : null;
        if (action) {
            action(el);
        }
    });


    // Enter-Taste im Code-Input
    elements.manualCode.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            submitManualCode();
        }
    });

    checkNFCSupport();

    // Rueckmelde-Link bei offener App (FI-8): Ein zweiter Link auf dieselbe
    // Seite laedt nicht neu, der Browser meldet nur hashchange. Angemeldet
    // (Hauptansicht steht) sofort einloesen, sonst tut es startSession().
    window.addEventListener('hashchange', () => {
        const id = parseResponseDeepLink(window.location.hash);
        if (id === null) return;
        pendingResponseLink = id;
        if (elements.mainScreen?.classList.contains('active')) {
            openPendingResponseLink();
        }
    });

    // Auto-Login prüfen
    checkAutoLogin();

    // Online/Offline Detection
    window.addEventListener('online', () => debug.log('Online'));
    window.addEventListener('offline', showOfflineIndicator);
});

// ========================================
// EREIGNISSE EINMALIG BINDEN
// ========================================

/**
 * Haengt ein Ereignis genau einmal an ein Element.
 *
 * Die init*-Funktionen laufen bei JEDER Anmeldung erneut — die Elemente im
 * Dokument bleiben dabei dieselben. Ein zweites addEventListener mit einer
 * frisch erzeugten Arrow-Function haengt dort einen weiteren Handler an; nur
 * identische Funktionsreferenzen weist der Browser von sich aus ab. Nach einem
 * Zyklus Abmelden → Anmelden schickte deshalb ein Klick auf „Start" zwei
 * Anfragen, und einer auf „nächstes Jahr" sprang zwei Jahre weit.
 *
 * Gemerkt wird am Element selbst, nicht in einer Liste im Skript: So gilt die
 * Sperre auch, wenn das Element ausgetauscht wird. Die Idee stammt aus
 * initAttendanceList(), wo sie bis 1.3.1 siebenmal von Hand als
 * `dataset.listenerAdded` ausgeschrieben stand.
 *
 * Ein Element bekommt je Ereignisart genau einen Handler — mehr braucht keine
 * der Ansichten, und das haelt den Schluessel einfach.
 */
function bindOnce(el, type, handler) {
    if (!el) return;

    const bound = (el.dataset.boundEvents || '').split(' ').filter(Boolean);
    if (bound.includes(type)) return;

    el.addEventListener(type, handler);
    bound.push(type);
    el.dataset.boundEvents = bound.join(' ');
}

// ========================================
// API HELPER
// ========================================

/**
 * Uebersetzt Servermeldungen, statt sie durch einen Statustext zu ersetzen.
 *
 * Schluessel ist die englische Servermeldung, NICHT der HTTP-Status: Ein 403
 * traegt mehrere Ursachen — Nachweispflicht der Taetigkeitsart und fremde
 * Mitgliedergruppe —, die Meldung dagegen ist eindeutig. Beide landeten vorher
 * unter „Keine Berechtigung fuer diese Aktion", was in keinem der Faelle
 * zutrifft.
 *
 * Damit sind die Servertexte eine Schnittstelle. Wer einen aendert, aendert ihn
 * hier mit; ein Test in tests/suites/worktime_api.php sichert den Wortlaut des
 * Gruppen-403 ab.
 */
const SERVER_MESSAGES = {
    'A session is already running':
        'Es läuft bereits eine Zeiterfassung. Bitte zuerst beenden.',
    'This activity type requires a TOTP code to start':
        'Diese Tätigkeit verlangt beim Start den QR-Code der Station.',
    'This activity type requires a TOTP code to stop':
        'Diese Tätigkeit verlangt auch beim Beenden den QR-Code der Station.',
    'Activity type not allowed for this member':
        'Diese Tätigkeit ist für deine Gruppe nicht vorgesehen.',
    'Invalid or expired TOTP code':
        'Der Code ist ungültig oder abgelaufen.',
    'No TOTP station configured':
        'Es ist keine Station eingerichtet. Bitte an die Verwaltung wenden.',
    'Activity type is retired':
        'Diese Tätigkeit wird nicht mehr angeboten.',
    'A note is required to stop a session':
        'Für diese Erfassung ist eine Notiz erforderlich.',
    'No running session':
        'Es läuft gerade keine Zeiterfassung.',
    'No member linked to your account':
        'Dein Konto ist mit keinem Mitglied verknüpft. Bitte an die Verwaltung wenden.',
    'Session is still running':
        'Die Sitzung läuft noch — erst beenden, dann korrigieren.',

    // Tritt auf, wenn die Auswahl im Geraet veraltet ist — etwa weil ein
    // Administrator die Taetigkeit geloescht hat, waehrend die App offen lag.
    // Ohne Eintrag bliebe hier die englische Rohmeldung stehen: Status 400 ist
    // im Statuswerk unten auskommentiert.
    'Unknown activity_id':
        'Diese Tätigkeit gibt es nicht mehr. Bitte die App neu laden.',
    'Unknown appointment_id':
        'Diesen Termin gibt es nicht mehr. Bitte die App neu laden.',
    'Kein passender Termin gefunden':
        'Kein passender Termin gefunden. Bitte beim Vorstand melden.',
    'Termin liegt an einem anderen Tag':
        'Dieser Termin ist nicht von heute. Bitte die App neu laden.',
    'Termin gehoert zu einer anderen Gruppe':
        'Dieser Termin ist für deine Gruppe nicht vorgesehen.',
    'Termin liegt außerhalb des Zeitfensters':
        'Dieser Termin liegt zeitlich zu weit entfernt. Bitte den passenden Termin wählen.'
};

// ========================================
// LADEANZEIGE UND TIMEOUT (OI-85, seit 1.12.1)
// ========================================
// Dieselbe Regel wie in public/js/modules/api.js (Dashboard) -- die PWA ist
// ein eigenstaendiges Skript ohne Zugriff auf dessen Module. Weichen die
// beiden voneinander ab, verhalten sich Dashboard und App unterschiedlich.

// Serverregel zur Selbstgenehmigung aus attendance_list (OI-87)
let attendanceSelfBlocked = true;

const API_TIMEOUT_MS   = 20000;
const LOADING_DELAY_MS = 300;

let openRequests = 0;
let loadingTimer = null;

function setLoadingBar(visible) {
    let bar = document.getElementById('apiLoadingBar');
    if (!bar) {
        if (!visible) return;
        bar = document.createElement('div');
        bar.id = 'apiLoadingBar';
        bar.className = 'api-loading-bar';
        bar.setAttribute('role', 'progressbar');
        bar.setAttribute('aria-label', 'Lädt …');
        document.body.appendChild(bar);
    }
    bar.hidden = !visible;
}

function loadingStart() {
    openRequests++;
    if (openRequests === 1) {
        loadingTimer = setTimeout(() => setLoadingBar(true), LOADING_DELAY_MS);
    }
}

function loadingEnd() {
    openRequests = Math.max(0, openRequests - 1);
    if (openRequests === 0) {
        clearTimeout(loadingTimer);
        loadingTimer = null;
        setLoadingBar(false);
    }
}

/** Meldung nach einem Timeout -- siehe apiTimeoutMessage() im Dashboard. */
function apiTimeoutMessage(method) {
    return method === 'GET'
        ? 'Der Server antwortet nicht. Bitte erneut versuchen.'
        : 'Keine Antwort vom Server. Ob gespeichert wurde, ist unklar – bitte die Ansicht neu laden, bevor du es erneut versuchst.';
}

// Einmalige Wiederholung lesender Abrufe (OI-121) -- dieselbe Regel wie in
// public/js/modules/api.js: nur GET, nur bei Ueberlastung, einmal, Timeout
// fuer beide Versuche zusammen.
const RETRY_STATUSES = [502, 503, 504, 520, 521, 522, 523, 524];

/** 300 bis 600 ms -- gestreut, damit viele Geraete nicht im selben Takt erneut fragen. */
function retryPause() {
    return new Promise(resolve => setTimeout(resolve, 300 + Math.random() * 300));
}

async function apiCall(resource, method = 'GET', data = null, params = {}) {

    const url = new URL(API_BASE);

    url.searchParams.append('resource', resource);   
    
    for (const [key, value] of Object.entries(params)) {
        url.searchParams.append(key, value);
    }

    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${apiToken}`,
            'X-API-Key': apiToken
        },
        credentials: 'omit'
    };

    if (data && (method === 'POST' || method === 'PUT')) {
        options.body = JSON.stringify(data);
    }

    const controller = new AbortController();
    const abortTimer = setTimeout(() => controller.abort(), API_TIMEOUT_MS);
    options.signal = controller.signal;

    loadingStart();

    try {
        debug.log('API Call:', method, url.toString());
        let response = await fetch(url, options);
        if (method === 'GET' && RETRY_STATUSES.includes(response.status)) {
            await retryPause();
            response = await fetch(url, options);
        }

        // Parse Response Body
        let responseData = null;

        const contentType = response.headers.get('content-type');
        if (contentType && contentType.includes('application/json')) {
            responseData = await response.json();
        }

        // Erfolgreiche Antwort
        if (response.ok) {
            return {
                success: true,
                status: response.status,
                data: responseData
            };
        }

        // Fehlerhafte Antwort
        let errorMessage = responseData?.message || `HTTP ${response.status}`;

        // Eine bekannte Servermeldung ist genauer als jeder Statustext.
        const translated = SERVER_MESSAGES[responseData?.message];
        if (translated) {
            // Die Rohmeldung bleibt im Protokoll, sonst ist sie fuer die
            // Fehlersuche verloren.
            debug.log('Servermeldung:', responseData.message);

            return {
                success: false,
                status: response.status,
                error: translated,
                data: responseData
            };
        }

        // Abgeschaltete Funktion (OI-62): nicht "Keine Berechtigung".
        if (responseData?.code === 'FEATURE_DISABLED') {
            return {
                success: false,
                status: response.status,
                error: 'Diese Funktion ist abgeschaltet',
                data: responseData
            };
        }

        // Spezifische Fehlermeldungen
        switch (response.status) {
            /*case 400:
                break;
            case 401:                
                errorMessage = 'Anmeldedaten ungültig oder Token abgelaufen';
                break;*/
            case 403:
                errorMessage = 'Keine Berechtigung für diese Aktion';
                break;
            case 404:
                errorMessage = 'Ressource nicht gefunden';
                break;
            case 409:
                errorMessage = 'Konflikt - Eintrag existiert bereits';
                break;
            case 422:
                errorMessage = 'Ungültige Eingabedaten';
                break;
            case 429:
                errorMessage = 'Zu viele Anfragen - bitte warten';
                break;
            case 500:
                errorMessage = 'Serverfehler - bitte später erneut versuchen';
                break;            
        }

         return {
            success: false,
            status: response.status,
            error: errorMessage,
            data: responseData
        };
    } catch (error) {
        debug.error('API Error:', error);

        // Beim Timeout ist das Netz da -- nur der Server antwortet nicht.
        // Der Offline-Hinweis gehoert allein zum Verbindungsfehler.
        if (error.name === 'AbortError') {
            return {
                success: false,
                status: 0,
                timedOut: true,
                error: apiTimeoutMessage(method),
                data: null
            };
        }

        showOfflineIndicator();

         return {
            success: false,
            status: 0,
            error: 'Verbindungsfehler',
            data: null
        };
    } finally {
        clearTimeout(abortTimer);
        loadingEnd();
    }
}

// ========================================
// APPEARANCE
// ========================================

async function loadAppearanceSettings() {
    try {
        const url = new URL(API_BASE);
        url.searchParams.append('resource', 'appearance');
        
        const response = await fetch(url);
        if (response.ok) {
            const data = await response.json();
            appearanceSettings = data.settings;
            applyAppearanceSettings();

            if (data.demo === true) {
                showDemoBanner();
            }
        }
    } catch (error) {
        debug.error('Appearance Settings laden fehlgeschlagen:', error);
        // Fallback auf Standardwerte
        applyAppearanceSettings();
    }
}

// ========================================
// GRUPPIERUNG DER LISTEN (FI-14, Untergruppen, 1.8.0)
// ========================================
//
// Klassische Fassung von public/js/modules/grouping.js -- die PWA hat kein
// Modulsystem, dieselbe Doppelung hat 1.7.0 schon für die Terminrückmeldung
// in Kauf genommen (RESPONSE_NAME_GROUPS etc. weiter unten). Namen und
// Verhalten bleiben identisch zur Modul-Fassung, damit eine Änderung an
// einer Stelle in der anderen wiederzufinden ist.
//
// Abschnitte für Listen: alphabetisch, nach Gruppe, nach Untergruppe. Der
// Server liefert je Mitglied `groups` und `subgroups`; hier entstehen daraus
// die Abschnitte. Wer in zwei Gruppen steht, erscheint in beiden -- das ist
// Absicht (Spec 3.2).

const GROUPING_STAGES = ['alpha', 'group', 'subgroup'];

function sortMembers(members) {
    return [...members].sort((a, b) =>
        (a.surname || '').localeCompare(b.surname || '', 'de') ||
        (a.name || '').localeCompare(b.name || '', 'de'));
}

function listFor(member, stage) {
    const list = stage === 'group' ? member.groups : member.subgroups;
    return Array.isArray(list) ? list : [];
}

/** Welche Stufen lohnen sich für diese Liste? 'alpha' immer. */
function groupingAvailableStages(members) {
    const stages = ['alpha'];
    if (members.some(m => listFor(m, 'group').length > 0)) stages.push('group');
    if (members.some(m => listFor(m, 'subgroup').length > 0)) stages.push('subgroup');
    return stages;
}

/**
 * @returns {{key: string, label: string|null, members: object[]}[]}
 *   Bei 'alpha' ein einziger Abschnitt ohne Überschrift.
 */
function groupingSections(members, stage, emptyLabel) {
    if (stage !== 'group' && stage !== 'subgroup') {
        return [{ key: 'all', label: null, members: sortMembers(members) }];
    }

    const buckets = new Map();
    const without = [];

    members.forEach(member => {
        const list = listFor(member, stage);
        if (list.length === 0) {
            without.push(member);
            return;
        }
        list.forEach(group => {
            const key = String(group.group_id);
            if (!buckets.has(key)) {
                buckets.set(key, { key, label: group.group_name,
                                   sort: Number(group.sort_order) || 0, members: [] });
            }
            buckets.get(key).members.push(member);
        });
    });

    const sections = [...buckets.values()]
        .sort((a, b) => a.sort - b.sort || a.label.localeCompare(b.label, 'de'))
        .map(section => ({ ...section, members: sortMembers(section.members) }));

    if (without.length > 0) {
        sections.push({ key: 'none', label: emptyLabel, members: sortMembers(without) });
    }

    return sections;
}

/** Wie viele Mitglieder stehen in mehr als einem Abschnitt? */
function groupingDuplicateCount(members, stage) {
    if (stage !== 'group' && stage !== 'subgroup') return 0;
    return members.filter(m => listFor(m, stage).length > 1).length;
}

/**
 * Zählt Rückmeldungen eines Abschnitts; alles außer yes/maybe/no ist offen.
 * Absichtlich gleich gehalten mit groupingStatusCounts() in
 * public/js/modules/grouping.js -- die App hat kein Modulsystem.
 */
function groupingStatusCounts(members) {
    const counts = { yes: 0, maybe: 0, no: 0, open: 0 };
    members.forEach(m => {
        const key = ['yes', 'maybe', 'no'].includes(m.status) ? m.status : 'open';
        counts[key]++;
    });
    return counts;
}

/**
 * Kopfzeile eines zuklappbaren Abschnitts (Spec 2026-10-02, Abschnitt 6):
 * Knopf mit Name, Balken, vier Icon-Chips und am Ende "von 5" (Vollsatz im aria-label). Absichtlich
 * gleich gehalten mit groupingSectionHeaderHtml() in grouping.js. Die Aktion
 * steht als Literal im Markup, der Schlüssel in data-key; die Breiten der
 * Balkenteile sind Zahlen und gehen über toFixed() ins style-Attribut.
 */
function groupingSectionHeaderHtml({ key, label, counts, expanded, disabled = false }) {
    const total = counts.yes + counts.maybe + counts.no + counts.open;
    // Vorlesetext: Die Icon-Chips sind aria-hidden bzw. nur Symbole, der Knopf
    // bekommt deshalb den vollen Satz als aria-label.
    const spoken = `${label}: ${counts.yes} von ${total} zugesagt, ${counts.maybe} unsicher, `
        + `${counts.no} ${counts.no === 1 ? 'Absage' : 'Absagen'}, ${counts.open} ohne Antwort`;
    const segments = total === 0 ? '' : ['yes', 'maybe', 'no', 'open']
        .filter(k => counts[k] > 0)
        .map(k => `<span class="section-bar__seg section-bar__seg--${k}" style="width:${(counts[k] / total * 100).toFixed(2)}%"></span>`)
        .join('');

    return `<button type="button" class="section-head" aria-label="${escapeHtml(spoken)}" aria-expanded="${expanded ? 'true' : 'false'}"${disabled ? ' disabled' : ''}
                data-action="toggle-response-section" data-key="${escapeHtml(key)}">
            <span class="section-head__chevron" aria-hidden="true">${expanded ? '▾' : '▸'}</span>
            <span class="section-head__label" title="${escapeHtml(label)}">${escapeHtml(label)}</span>
            <span class="section-bar" aria-hidden="true">${segments}</span>
            <span class="section-head__summary" aria-hidden="true"><span class="response-count-row">${responseCountChipsHtml(counts)}</span><span class="section-head__total">von ${total}</span></span>
        </button>`;
}

/**
 * Gemerkte Wahl. Fällt auf die erste sinnvolle Stufe zurück: Untergruppe,
 * wenn es sie gibt, sonst die Vorgabe des Aufrufers. Jeder Zugriff ist
 * gekapselt -- im privaten Fenster wirft localStorage.
 */
function groupingStored(key, available, fallback) {
    let gespeichert = null;
    try {
        gespeichert = window.localStorage.getItem(key);
    } catch (e) {
        gespeichert = null;
    }
    if (gespeichert && available.includes(gespeichert)) return gespeichert;
    if (available.includes('subgroup')) return 'subgroup';
    return available.includes(fallback) ? fallback : 'alpha';
}

function groupingStore(key, stage) {
    try {
        window.localStorage.setItem(key, stage);
    } catch (e) {
        /* ohne Gedächtnis weiterarbeiten */
    }
}

const GROUPING_KEY_ATTENDANCE = 'es_grouping_attendance';
const GROUPING_KEY_RESPONSES  = 'es_grouping_responses';

/**
 * Abschaltbare Funktionen (OI-62): Stand aus me (userData.features). Fehlt der
 * Schluessel (aelterer Server), gilt die Funktion als an -- so verhielt sich
 * die App vor den Schaltern fuer Terminplanung und Anwesenheit.
 */
function pwaFeatureOn(key) {
    const f = userData?.features;
    if (!f || typeof f !== 'object' || !(key in f)) return true;
    return f[key] === true;
}

/**
 * Blendet Tabs und Felder aus, deren Funktion abgeschaltet ist (OI-62,
 * Etappe 2). Laeuft in initTabs(), also nach loadUserData() -- dann stehen
 * features und worktimeActivities fest.
 */
function applyPwaFeatureTabs() {
    const termine     = pwaFeatureOn('appointments');
    const anwesenheit = pwaFeatureOn('attendance');
    const arbeitszeit = worktimeActivities.length > 0;

    // Termine: resetResponsesTab() hat ihn verborgen; ohne Terminplanung laedt
    // initResponsesTab() nichts, also blendet ihn auch nichts wieder ein.
    const responsesTab = document.querySelector('.tab-button[data-tab="responses"]');
    if (responsesTab && !termine) responsesTab.hidden = true;

    // Verlauf und Statistik haben nur Abschnitte fuer Anwesenheit und Arbeitszeit.
    const historyTab = document.querySelector('.tab-button[data-tab="history"]');
    if (historyTab) historyTab.hidden = !anwesenheit && !arbeitszeit;
    // Ohne Verlauf laedt loadHistory() nie: ein alter Verlauf bliebe im letzten Stand.
    if (!anwesenheit && !arbeitszeit) dropSnapshotPart('history', userData?.member_id);
    const statsTab = document.querySelector('.tab-button[data-tab="stats"]');
    if (statsTab) statsTab.hidden = !anwesenheit && !arbeitszeit;

    // Terminbezug der Arbeitszeit
    ['worktimeAppointmentGroup', 'workSessionAppointmentGroup'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = termine ? '' : 'none';
    });
}

/**
 * Eingestelltes Wort für Untergruppen (z. B. "Register"), Vorgabe
 * "Untergruppe". `subgroup_label` liegt wie Vereinsname und Farben in der
 * Einstellungskategorie 'public' und kommt deshalb über denselben Weg:
 * loadAppearanceSettings() lädt resource=appearance ohne Anmeldung und legt
 * das Ergebnis in appearanceSettings ab -- kein eigener Ladeweg nötig.
 */
function subgroupLabel() {
    const wert = (appearanceSettings.subgroup_label || '').trim();
    return wert === '' ? 'Untergruppe' : wert;
}

// ========================================
// CHECK-IN: TERMINWAHL
// ========================================

/**
 * Liest die zwei Einstellungen, die der Client kennen muss.
 *
 * Ohne sie kuendigt der Hinweistext unter der Terminauswahl womoeglich etwas
 * an, das nicht eintritt. Schlaegt der Aufruf fehl, bleiben die Vorgaben
 * stehen — sie entsprechen dem Verhalten vor 1.2.4.
 */
async function loadClientSettings() {
    const result = await apiCall('settings', 'GET', null, { scope: 'client' });

    if (result.success && result.data && result.data.settings) {
        clientSettings = { ...clientSettings, ...result.data.settings };
    } else {
        debug.error('Client-Einstellungen nicht ladbar:', result.error);
    }
}

/**
 * Termine des heutigen Tages fuer die Check-in-Auswahl.
 *
 * Bewusst nur heute, anders als bei der Arbeitszeit: Anwesenheit ist an den
 * Tag gebunden, und der Server weist einen Termin an einem anderen Tag mit 409
 * ab.
 *
 * Das Datum kommt aus der LOKALEN Zeit. toISOString() liefert UTC und zeigte
 * bis d7ee191 abends ab 22:00 MESZ den Folgetag an.
 */
async function loadCheckinAppointments() {
    applyCheckinAppointments(await fetchCheckinAppointments());
}

/** Holt die Termine von heute, ohne zu zeichnen -- fuer Stufe 2 des Starts. */
async function fetchCheckinAppointments() {
    if (!userData || !userData.member_id) return null;

    const now = new Date();
    const heute = `${now.getFullYear()}-`
                + `${String(now.getMonth() + 1).padStart(2, '0')}-`
                + `${String(now.getDate()).padStart(2, '0')}`;

    return apiCall('appointments', 'GET', null, {
        member_id: userData.member_id,
        from_date: heute,
        to_date: heute
    });
}

/**
 * Uebernimmt die Antwort von fetchCheckinAppointments() und zeichnet die
 * Auswahl. Erst nach Stufe 2, weil der Hinweistext clientSettings liest.
 */
function applyCheckinAppointments(result) {
    if (!result || !document.getElementById('checkinAppointment')) return;

    checkinAppointments = (result.success && Array.isArray(result.data)) ? result.data : [];

    if (!result.success) {
        debug.error('Termine fuer den Check-in nicht ladbar:', result.error);
    }

    renderCheckinAppointmentOptions();
}

function renderCheckinAppointmentOptions() {
    const select = document.getElementById('checkinAppointment');
    const hint   = document.getElementById('checkinAppointmentHint');
    if (!select) return;

    const previous = select.value;

    // Nach Naehe zur aktuellen Uhrzeit: der wahrscheinlichste Termin steht oben.
    const now = Date.now();
    const options = checkinAppointments.slice().sort((a, b) =>
        Math.abs(new Date(`${a.date}T${a.start_time}`).getTime() - now)
        - Math.abs(new Date(`${b.date}T${b.start_time}`).getTime() - now));

    select.innerHTML = '<option value="">Termin wählen …</option>'
        + options.map(apt =>
            `<option value="${apt.appointment_id}">`
            + `${escapeHtml(apt.title)} · ${apt.start_time.substring(0, 5)}`
            + `</option>`).join('');

    select.value = previous;

    // Nur vorbelegen, wenn noch keine Auswahl steht — weder eine
    // wiederhergestellte (previous) noch eine, deren Termin nicht mehr in
    // der Liste ist (dann setzt der Browser value bereits auf '').
    if (!select.value) {
        const closest = findClosestCheckinAppointment();
        if (closest) {
            select.value = String(closest.appointment_id);
        }
    }

    if (hint) {
        hint.textContent = clientSettings.checkin_auto_create_appointment === '1'
            ? 'Ohne Auswahl wird der passende Termin gesucht — findet sich keiner, wird ein neuer angelegt.'
            : 'Ohne Auswahl wird der passende Termin gesucht — findet sich keiner, schlägt der Check-in fehl.';
    }

    renderCheckinSuggestion();
}

/**
 * Zeitlich naechster Termin im Toleranzfenster, oder null.
 *
 * Spiegelt die serverseitige Regel aus auto_checkin.php, ohne die
 * Standard-Gruppen-Prioritaet bei mehreren Kandidaten im selben Fenster —
 * fuer einen Hinweis ausreichend, verbindlich bleibt ohnehin der Server.
 */
function findClosestCheckinAppointment() {
    const parsedTolerance = parseInt(clientSettings.checkin_tolerance_hours, 10);
    const toleranceHours = Number.isNaN(parsedTolerance) ? 2 : parsedTolerance;
    const toleranceMs = toleranceHours * 60 * 60 * 1000;
    const now = Date.now();

    let closest = null;
    let closestDiff = Infinity;

    for (const apt of checkinAppointments) {
        const diff = Math.abs(new Date(`${apt.date}T${apt.start_time}`).getTime() - now);
        if (diff <= toleranceMs && diff < closestDiff) {
            closest = apt;
            closestDiff = diff;
        }
    }

    return closest;
}

/**
 * Zeigt oder verbirgt den Banner ueber den Buttons, passend zum aktuellen
 * Stand der Terminauswahl — nicht nur zum ersten automatischen Treffer.
 */
function renderCheckinSuggestion() {
    const banner = document.getElementById('checkinSuggestion');
    const select = document.getElementById('checkinAppointment');
    if (!banner || !select) return;

    const chosen = checkinAppointments.find(
        apt => String(apt.appointment_id) === select.value
    );

    if (chosen) {
        banner.textContent =
            `📍 Du checkst ein für: ${chosen.title}, ${chosen.start_time.substring(0, 5)} Uhr`;
        banner.hidden = false;
    } else {
        banner.hidden = true;
    }
}

function applyAppearanceSettings() {
    // Titel setzen
    document.title = appearanceSettings.organization_name || 'EhrenSache';
    
    // Alle Elemente mit class="org-name" aktualisieren
    document.querySelectorAll('.org-name').forEach(el => {
        el.textContent = appearanceSettings.organization_name || 'EhrenSache';
    });
    
    // Logo anzeigen
    if (appearanceSettings.organization_logo) {
        // Pfad relativ zur PWA anpassen (ein Verzeichnis höher)
        const logoPath = `../${appearanceSettings.organization_logo}`;
        
        document.querySelectorAll('.pwa-org-logo').forEach(img => {
            img.src = logoPath;
            img.style.display = 'block';                        
        });
    } else {
        // Kein Logo -> Fallback auf Standard oder Emoji
        document.querySelectorAll('.pwa-org-logo').forEach(img => {
            img.src = '../assets/logo-default.png';
            img.style.display = 'block';
        });
    }

    // CSS-Variablen setzen
    if (appearanceSettings.primary_color) {
        document.documentElement.style.setProperty('--primary-color', appearanceSettings.primary_color);
    }
    if (appearanceSettings.secondary_color) {
        document.documentElement.style.setProperty('--secondary-color', appearanceSettings.secondary_color);
    }
    if (appearanceSettings.background_color) {
        document.documentElement.style.setProperty('--background-color', appearanceSettings.background_color);
    }
}

// ========================================
// AUTHENTICATION
// ========================================
async function handleLogin(e) {
    e.preventDefault();
    
    const email = elements.emailInput.value.trim();
    const password = elements.passwordInput.value;
    
    if (!email || !password) {
        showError('Bitte E-Mail und Passwort eingeben');
        return;
    }
    
    elements.loginError.classList.remove('active');
    
    try {
        // Login via API
        const result = await apiCall('auth','POST',{email: email, password: password});

        debug.log("Login response:", result);

        if (!result.success) {
            const error = result.error;
            throw new Error(error || 'Login fehlgeschlagen');
        }    
        
        // Speichere Token
        apiToken = result.data.token;

        debug.log('✓ Login erfolgreich');

        showStartStatus('Wird geladen …', false);
        showScreen('start');

        const me = await apiCall('me');
        if (!me.success) {
            apiToken = null;
            showScreen('login');
            throw new Error(me.error || 'Login fehlgeschlagen');
        }

        // Erst speichern, wenn me den Token angenommen hat (OI-121).
        if (elements.saveLoginCheckbox.checked) {
            // Speichere Token (Base64 kodiert)
            localStorage.setItem('api_token', btoa(apiToken));
        }

        await startSession(me.data);

    } catch (error) {
        debug.error('Login Fehler:', error);
        // Die Fehlermeldung steht in der Anmeldemaske; laeuft der Fehler aus
        // startSession(), ist gerade die Ladeanzeige zu sehen.
        showScreen('login');
        showError(error.message || 'Ungültige Anmeldedaten oder Token abgelaufen');
    }

}


// ========================================
// TOKEN LOGIN (FALLBACK)
// ========================================
/*
async function handleTokenLogin() {
    const token = elements.apiTokenInput.value.trim();
    
    if (!token) {
        showError('Bitte Token eingeben');
        return;
    }
    
    elements.loginError.classList.remove('active');
    
    try {
        apiToken = token;
        
        // Test API-Verbindung
        await apiCall('me');
        debug.log('✓ Token-Login erfolgreich');
        
        // Speichere Token
        localStorage.setItem('api_token', btoa(token));
        
        // Lade Daten
        await loadAppointmentTypes();
        await loadUserData();
        //await loadHistory();
        await initTabs();
        await initYearNavigation();
        // Anwesenheitsliste initialisieren
        //await initAttendanceList();
        
        debug.log("Showing main screen");        
        showScreen('main');
        startTicker();
        
    } catch (error) {
        debug.error('Token-Login Fehler:', error);
        showError('Ungültiger Token');
        apiToken = null;
    }
}
*/

// ========================================
// AUTO LOGIN
// ========================================
async function checkAutoLogin() {
    const token = readSavedToken();

    if (!token) {
        showScreen('login');
        return;
    }

    apiToken = token;
    showStartStatus('Wird geladen …', false);
    showScreen('start');

    const result = await apiCall('me');

    // Nur ein abgelehnter Token meldet ab: 401 ungueltig oder abgelaufen, 403
    // fuer die App nicht zugelassen (etwa ein Kiosk-Token). Ein 503, ein
    // Timeout oder fehlendes Netz sagen nichts ueber den Token -- bis 1.20.1
    // loeschte ihn jeder Fehlschlag, und ein Haenger beim Hoster meldete das
    // Mitglied ab (OI-121).
    if (result.status === 401 || result.status === 403) {
        debug.log('Auto-Login: Token abgelehnt', result.status);
        forgetSavedLogin();
        apiToken = null;
        showScreen('login');
        return;
    }

    if (!result.success) {
        debug.log('Auto-Login: Server nicht erreichbar', result.error);
        showStartStatus(result.timedOut ? 'Der Server antwortet nicht.' : 'Server nicht erreichbar.', true);
        offerSnapshot();
        return;
    }

    debug.log('✓ Auto-Login erfolgreich');

    // Ein Fehler beim Aufbau darf die Ladeanzeige nicht ohne Ausweg stehen
    // lassen: checkAutoLogin() laeuft ohne await, die Ablehnung ginge verloren.
    try {
        await startSession(result.data);
    } catch (error) {
        debug.error('Start fehlgeschlagen:', error);
        showStartStatus('Die App konnte nicht starten.', true);
        showScreen('start');
    }
}

/** Gespeicherter Token oder '' -- auch bei einem unlesbaren Eintrag. */
function readSavedToken() {
    try {
        return atob(localStorage.getItem('api_token') || '');
    } catch (error) {
        return '';
    }
}

/**
 * Gespeicherten Zugang vergessen. Token und "Letzter Stand" gehoeren
 * zusammen: Wer abgemeldet ist, soll auf dem Geraet keine eigenen Termine und
 * keinen Verlauf mehr hinterlassen (OI-43, Stufe 2).
 */
function forgetSavedLogin() {
    localStorage.removeItem('api_token');
    clearSnapshot();
    // Auch die gezeichnete Ansicht: auf einem geteilten Geraet bliebe sie im DOM.
    document.getElementById('snapshotContent')?.replaceChildren();
}

/** Termine-Teil des letzten Stands aus dem gerade gehaltenen Stand (OI-43). */
function saveAppointmentsSnapshot() {
    saveSnapshotPart('appointments', upcomingResponses.map(snapshotAppointment),
        userData?.member_id, snapshotHeader());
}

/** Kopf des Schnappschusses: Verein und Mitglied, wie gerade angezeigt. */
function snapshotHeader() {
    return {
        organization: appearanceSettings.organization_name || 'EhrenSache',
        member: (elements.userName?.textContent || '').trim()
    };
}

/**
 * Alles nach einer erfolgreichen Anmeldung, fuer beide Wege (gespeicherter
 * Token und Formular). Bis 1.20.1 standen hier zwei Kopien, die jeden Abruf
 * einzeln abwarteten: zehn Stufen, und so lange stand die Anmeldemaske da
 * (OI-121). Jetzt Stufe 2 gleichzeitig, dann einblenden, Stufe 3 danach.
 */
async function startSession(meData) {
    // Ohne verknuepftes Mitglied kann die App nichts: kein Check-in, kein
    // Verlauf, keine Rueckmeldung. Bis hierher startete sie trotzdem und
    // zeigte nur einen Hinweis, die Tabs liefen ins Leere.
    if (!meData.member_id) {
        blockUnlinkedAccount();
        return;
    }

    // Ein Schnappschuss eines anderen Mitglieds gehoert nicht auf dieses
    // Konto (OI-43, Stufe 2).
    discardForeignSnapshot(meData.member_id);

    const generation = sessionGeneration;
    userData = meData;

    // Ohne Terminplanung laedt loadResponses() nie: Ein alter Stand bliebe
    // sonst stehen. pwaFeatureOn() liest userData.features aus "me" und ist
    // deshalb schon hier gueltig.
    if (!pwaFeatureOn('appointments')) dropSnapshotPart('appointments', meData.member_id);
    // Ebenso die Abstimmungen (FI-26): loadPolls() ruft ohne Schalter nichts ab.
    if (!pwaFeatureOn('polls')) dropSnapshotPart('polls', meData.member_id);

    // Stufe 2: was die Erfassen-Ansicht braucht. Keiner der Abrufe haengt von
    // einem anderen ab; member_id kommt aus me.
    const [memberResult, , appointmentsResult] = await Promise.all([
        apiCall('members', 'GET', null, { id: meData.member_id }),
        loadClientSettings(),
        // Check-in-Termine nur mit eingeschalteter Anwesenheit (OI-62, Etappe 2).
        pwaFeatureOn('attendance') ? fetchCheckinAppointments() : Promise.resolve(null),
        initWorktime(generation)
    ]);

    // Abgemeldet, waehrend Stufe 2 lief: nichts mehr zeichnen.
    if (generation !== sessionGeneration) return;

    renderUserHeader(meData, memberResult);
    applyCheckinAppointments(appointmentsResult);
    initAppointmentModal();
    await initAttendanceList();

    showScreen('main');
    startTicker();

    // Stufe 3: nach dem Einblenden. initTabs() startet ueber den Erfassen-Tab
    // die offenen Punkte und die Rueckmeldungen. Die Terminarten braucht erst
    // der Verlauf (Farben); der Termindialog laedt sie ohnehin selbst.
    initTabs();
    initYearNavigation();
    // Terminarten nur mit eingeschalteter Terminplanung (OI-62, Etappe 2).
    appointmentTypesLoad = pwaFeatureOn('appointments') ? loadAppointmentTypes() : null;

    // Rueckmelde-Link (FI-8): erst nach initTabs(), dessen initResponsesTab()
    // die aufgeklappten Karten zuruecksetzt. Gilt fuer beide Anmeldewege.
    openPendingResponseLink();
}

/**
 * Sperre fuer ein Konto ohne verknuepftes Mitglied: nur die Meldung und
 * "Zurueck zum Login". Der gespeicherte Token geht mit, sonst stuende die
 * Sperre bei jedem Oeffnen wieder da.
 */
function blockUnlinkedAccount() {
    forgetSavedLogin();
    apiToken = null;
    showStartStatus('Dieses Benutzerkonto ist mit keinem Mitglied verknüpft. '
        + 'Die Check-in-App steht deshalb nicht zur Verfügung. '
        + 'Bitte wenden Sie sich an die Vereinsverwaltung.', true, true);
    showScreen('start');
}

/**
 * Name, Rolle und Mitgliedsnummer im Kopf. memberResult ist die Antwort von
 * members&id oder null.
 */
function renderUserHeader(meData, memberResult) {
    let roleText = 'Mitglied';
    if (meData.role === 'admin') roleText = 'Administrator';
    else if (meData.role === 'manager') roleText = 'Manager';

    const member = memberResult && memberResult.success ? memberResult.data : null;
    if (member) {
        elements.userName.textContent = `${member.name} ${member.surname}`;
        elements.userRole.textContent = member.member_number
            ? `${roleText} • Nr. ${member.member_number}`
            : roleText;
        return;
    }

    if (meData.email && meData.email !== 'token-auth') {
        elements.userName.textContent = meData.email;
    } else if (meData.user_id) {
        elements.userName.textContent = `User #${meData.user_id}`;
    } else {
        elements.userName.textContent = 'Benutzer';
    }
    elements.userRole.textContent = roleText;
}

// ========================================
// TOGGLE TOKEN LOGIN
// ========================================
/*function toggleTokenLogin() {
    const section = elements.tokenLoginSection;
    if (section.style.display === 'none') {
        section.style.display = 'block';
        elements.showTokenLoginButton.textContent = 'Mit E-Mail anmelden';
    } else {
        section.style.display = 'none';
        elements.showTokenLoginButton.textContent = 'Mit Token anmelden';
    }
}*/

/**
 * Raeumt alles ab, was zum abgemeldeten Mitglied gehoert.
 *
 * Die PWA laeuft ohne Reload weiter: Ohne dieses Aufraeumen behaelt die
 * naechste Anmeldung auf demselben Geraet die Ansichten der vorigen. Verlauf,
 * Statistik und Anwesenheitsliste stehen gerendert da, und der zuletzt
 * geoeffnete Tab zeigt sie unveraendert weiter — fremde Daten, bis erst ein
 * Reload dazwischenkommt.
 */
function resetSessionState() {
    // Ein noch laufender Start zeichnet danach nichts mehr (OI-121).
    sessionGeneration++;
    appointmentTypesLoad = null;

    userData = null;
    resetResponsesTab();

    appointments = [];
    appointmentTypes = [];
    checkinAppointments = [];
    confirmDeleteAction = null;
    confirmDeleteOpener = null;
    appointmentModalData = null;
    currentEditAppointmentId = null;
    currentStatsYear = new Date().getFullYear();

    worktimeSession = null;
    worktimeActivities = [];
    worktimeAppointments = [];
    worktimeHistorySessions = {};
    renderWorktime();   // blendet laufende Sitzung und ihre Leiste aus

    // Ein offenes Korrekturmodal wuerde die Sitzung des Vorgaengers zeigen.
    closeWorkSessionModal();

    ['historyList', 'attendanceListContent', 'groupsList',
     'worktimeStatsBody'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.innerHTML = '';
    });

    // Offene Punkte des Vorgaengers nicht stehen lassen (FI-17); der naechste
    // Login entscheidet ueber loadOpenItems() neu, ob der Block erscheint.
    // openItemsSeq++ verwirft eine Antwort, die beim Abmelden noch unterwegs
    // war -- sonst koennten die Punkte des vorigen Mitglieds kurz aufblitzen.
    // openItemsLastOpen = null: die naechste Anmeldung soll wieder frei
    // entscheiden, ob sie beim ersten Erscheinen aufklappt.
    openItemsSeq++;
    openItemsLastOpen = null;
    const openItemsBlock = document.getElementById('openItemsBlock');
    if (openItemsBlock) openItemsBlock.hidden = true;

    const statsContent = document.getElementById('statsContent');
    if (statsContent) statsContent.style.display = 'none';

    // Der Arbeitszeitblock entscheidet sich beim naechsten Laden neu. Bis
    // dahin bleibt er verborgen, statt die Stunden des Vorgaengers zu zeigen.
    const worktimeStats = document.getElementById('worktimeStats');
    if (worktimeStats) worktimeStats.style.display = 'none';

    // Auswahlfelder tragen die Termine und Taetigkeiten des vorigen Mitglieds.
    ['checkinAppointment', 'exceptionAppointment', 'attendanceAppointmentFilter',
     'worktimeActivity', 'worktimeAppointment'].forEach(id => {
        const select = document.getElementById(id);
        if (select) select.innerHTML = '';
    });

    // Zurueck auf den ersten Tab: initTabs() setzt beim naechsten Login nur die
    // Ereignisse, nicht die Auswahl — sonst startet sie dort, wo die vorige
    // Sitzung aufgehoert hat.
    document.querySelectorAll('.tab-button').forEach(b =>
        b.classList.toggle('active', b.dataset.tab === 'capture'));
    document.querySelectorAll('.tab-content').forEach(c =>
        c.classList.toggle('active', c.dataset.tab === 'capture'));
}

async function handleLogout() {
    await stopScannerIfRunning();
    await stopNFCReader();

    forgetSavedLogin();
    apiToken = null;

    resetSessionState();

    elements.loginForm.reset();
    elements.emailInput.value = '';
    elements.passwordInput.value = '';
    elements.loginError.classList.remove('active');

    // Offene Dialoge schliessen. Solange die Modals faelschlich IM mainScreen
    // lagen, verschwanden sie mit ihm; seit die Verschachtelung stimmt, sind
    // sie davon unabhaengig und stuenden sonst ueber dem Anmeldebildschirm.
    document.querySelectorAll('.modal.active, .pwa-confirm-modal.active')
        .forEach(m => m.classList.remove('active'));

    showScreen('login');
    stopTicker();

    debug.log('✓ Abgemeldet');
}

// ========================================
// ATTENDANCE LIST (Admin/Manager)
// ========================================

/** Admin oder Manager -- die Rollen, die in der App Termine anlegen. */
function isPwaManager() {
    return !!userData && (userData.role === 'admin' || userData.role === 'manager');
}

/**
 * Bindet den Termin-Dialog: Abbrechen, Klick daneben, Speichern.
 *
 * Bis OI-123 stand das in initAttendanceList(). Seit der Dialog auch aus dem
 * Tab „Termine“ kommt, reicht das nicht: Bei „nur Terminplanung“ kehrt
 * initAttendanceList() vor den Bindungen zurueck, und der Dialog speicherte
 * nicht. bindOnce() macht wiederholte Aufrufe unschaedlich.
 */
function initAppointmentModal() {
    const appointmentModal = document.getElementById('appointmentModal');

    bindOnce(document.getElementById('btnCancelAppointment'), 'click', () => {
        closeAppointmentModal();
    });

    // Klick neben den Dialog schliesst ihn
    bindOnce(appointmentModal, 'click', (e) => {
        if (e.target.id === 'appointmentModal') {
            closeAppointmentModal();
        }
    });

    bindOnce(document.getElementById('btnDeleteAppointment'), 'click', deleteAppointmentFromModal);

    bindOnce(document.getElementById('appointmentForm'), 'submit', submitAppointmentForm);
}

/**
 * Schliesst den Termin-Dialog und gibt den Fokus an den Knopf zurueck, der ihn
 * geoeffnet hat -- sonst landet er am Seitenanfang, und wer mit Tastatur oder
 * Screenreader arbeitet, muss sich zurueckhangeln.
 */
function closeAppointmentModal() {
    document.getElementById('appointmentModal')?.classList.remove('active');

    const opener = appointmentModalOpener;
    appointmentModalOpener = null;
    // Nur, wenn der Knopf noch zu sehen ist: Nach dem Speichern in der
    // Anwesenheitsliste weicht „Termin anlegen“ dem gewaehlten Termin.
    if (opener && opener.isConnected && opener.offsetParent !== null) {
        opener.focus();
    }
}

/**
 * „Termin loeschen“ im Dialog (OI-125). Prueft der Reihe nach: hat der Termin
 * inzwischen begonnen, haengen Erfassungen daran -- dann loescht die App nicht
 * selbst, sondern verweist aufs Dashboard. Sonst fragt sie mit den Zahlen nach,
 * die mit verloren gehen.
 */
async function deleteAppointmentFromModal() {
    const apt = appointmentModalData;
    const knopf = document.getElementById('btnDeleteAppointment');
    if (!apt || !knopf || knopf.disabled) return;

    if (new Date(`${apt.date}T${apt.start_time}`) <= new Date()) {
        showFormErrors('appointmentErrors', ['Der Termin hat schon begonnen – löschen nur noch im Dashboard.']);
        return;
    }

    knopf.disabled = true;
    try {
        const result = await apiCall('appointments', 'GET', null, { id: apt.appointment_id, dependents: 1 });

        // Waehrend der Abfrage abgebrochen oder ein anderer Termin geoeffnet:
        // keine Rueckfrage ueber einer Liste oder zu einem fremden Termin.
        if (appointmentModalData !== apt
            || !document.getElementById('appointmentModal').classList.contains('active')) {
            return;
        }

        if (!result.success) {
            if (result.status === 404) {
                // Schon anderswo geloescht: nichts mehr zu loeschen, nur neu laden.
                closeAppointmentModal();
                await loadResponses();
                showMessage('Termin nicht mehr vorhanden', 'info');
                return;
            }
            showFormErrors('appointmentErrors', [result.error || 'Prüfung fehlgeschlagen']);
            return;
        }

        const termin = result.data;
        if (termin.dependents.records > 0) {
            showFormErrors('appointmentErrors',
                ['Zu diesem Termin gibt es schon Erfassungen – bitte im Dashboard löschen.']);
            return;
        }

        showFormErrors('appointmentErrors', []);
        openConfirmDeleteModal({
            text: appointmentDeleteQuestion(termin),
            onConfirm: () => confirmDeleteAppointment(termin.appointment_id),
            opener: knopf,
        });
    } finally {
        knopf.disabled = false;
    }
}

/** Text der Rueckfrage: Termin, was mit verloren geht, Hinweis bei Serien. */
function appointmentDeleteQuestion(apt) {
    const wann = formatResponseCardHead(apt.date, apt.start_time, null);
    const rueckmeldungen = apt.dependents?.responses ?? 0;
    const antraege = apt.dependents?.exceptions ?? 0;

    const teile = [];
    if (rueckmeldungen > 0) teile.push(rueckmeldungen === 1 ? '1 Rückmeldung' : `${rueckmeldungen} Rückmeldungen`);
    if (antraege > 0) teile.push(antraege === 1 ? '1 Antrag' : `${antraege} Anträge`);

    let text = `Termin „${apt.title}“ (${wann}) löschen?`;
    if (teile.length > 0) {
        const einzeln = rueckmeldungen + antraege === 1;
        text += ` Dabei ${einzeln ? 'geht' : 'gehen'} ${teile.join(' und ')} verloren.`;
    }
    if (apt.series_id) {
        text += ' Nur dieser Termin, die Serie bleibt bestehen.';
    }
    return text;
}

/**
 * Loescht nach der Rueckfrage. Ein inzwischen anderswo geloeschter Termin
 * (404) ist kein Fehler -- er ist weg, wie gewuenscht.
 */
async function confirmDeleteAppointment(appointmentId) {
    // Waehrend des DELETE weder erneut loeschen noch speichern: Ein Speichern
    // koennte den Termin noch aendern, den die Anfrage gerade entfernt.
    const knoepfe = ['btnDeleteAppointment', 'btnSaveAppointment']
        .map(id => document.getElementById(id)).filter(Boolean);
    knoepfe.forEach(k => { k.disabled = true; });

    let result;
    try {
        result = await apiCall('appointments', 'DELETE', null, { id: appointmentId });
    } finally {
        knoepfe.forEach(k => { k.disabled = false; });
    }

    const schonWeg = !result.success && result.status === 404;
    if (!result.success && !schonWeg) {
        showFormErrors('appointmentErrors', [result.error || 'Löschen fehlgeschlagen']);
        // Der Dialog bleibt mit der Meldung offen; der Fokus soll nicht im
        // Nichts landen, nachdem die Rueckfrage zu war.
        document.getElementById('btnDeleteAppointment')?.focus();
        return;
    }

    closeAppointmentModal();
    await loadResponses();
    showMessage(schonWeg ? 'Termin nicht mehr vorhanden' : 'Termin gelöscht', schonWeg ? 'info' : 'success');
}

async function initAttendanceList() {

    // Nur Verwalter, nur mit Anwesenheit (OI-62, Etappe 2): Der Tab lebt von
    // Erfassungen. Termine anlegen geht seit OI-123 auch im Tab „Termine“.
    if (!isPwaManager() || !pwaFeatureOn('attendance')) {
        // Tab ausblenden falls vorhanden
        const tab = document.querySelector('[data-tab="attendance-list"]');
        if (tab) tab.style.display = 'none';
        return;
    }

    const tab = document.querySelector('[data-tab="attendance-list"]');    
    if (tab) {
        tab.style.display = 'flex';      
    }
    
    // Die Sperre gegen mehrfaches Binden steckt seit 1.3.1 in bindOnce();
    // vorher stand sie hier siebenmal von Hand als dataset.listenerAdded.
    bindOnce(document.getElementById('attendanceAppointmentFilter'), 'change',
        loadAttendanceList);

    bindOnce(document.getElementById('btnRefreshAttendance'), 'click', async () => {
        await refreshAttendanceList();
    });

    bindOnce(document.getElementById('btnCreateAppointment'), 'click',
        () => showCreateAppointmentModal('attendance'));

    bindOnce(document.getElementById('btnEditAppointment'), 'click',
        () => showEditAppointmentModal('attendance'));
}

/**
 * Meldungen zu einem gescheiterten Speichern im Termin-Dialog.
 *
 * Bei einer Dublette (409) ersetzt apiCall() die Servermeldung durch das
 * allgemeine "Konflikt - Eintrag existiert bereits". Der Server sagt aber
 * genauer, was los ist, und nennt den bestehenden Termin -- beides steht in
 * result.data und wird hier bevorzugt.
 */
function appointmentErrorMessages(result) {
    const konflikt = result.status === 409 ? result.data?.conflict : null;
    if (!konflikt) {
        return [result.error || 'Speichern fehlgeschlagen'];
    }

    const wann = formatResponseCardHead(konflikt.date, konflikt.time, null);
    return [
        result.data.message || result.error,
        `Bestehender Termin: „${konflikt.title}“ (${wann})`,
    ];
}

/**
 * Speichert den Termin aus dem Termin-Dialog (Anwesenheitsliste oder Tab „Termine“).
 *
 * Steht als benannte Funktion neben initAttendanceList(), nicht als Arrow im
 * bindOnce()-Aufruf: Der Rumpf ist laenger als die uebrige Bindung zusammen
 * und verdeckte dort, was die Funktion sonst noch tut.
 */
async function submitAppointmentForm(e) {
    e.preventDefault();

    const formData = {
        title: document.getElementById('appointmentTitle').value,
        date: document.getElementById('appointmentDate').value,
        start_time: document.getElementById('appointmentTime').value,
        type_id: document.getElementById('appointmentType').value,
        end_time: document.getElementById('appointmentEndTime').value || null,
        location: document.getElementById('appointmentLocation').value.trim() || null,
    };

    // Ein Doppeltipp bei langsamem Netz legte den Termin an und zeigte danach
    // im noch offenen Dialog die Dublette (409) des zweiten Aufrufs. Dasselbe
    // Muster wie bei „Zeit nachtragen“.
    const knopf = document.getElementById('btnSaveAppointment');
    if (knopf?.disabled) return;
    if (knopf) knopf.disabled = true;

    try {
        const neu = !currentEditAppointmentId;
        let result = neu
            ? await apiCall('appointments', 'POST', formData)
            : await apiCall('appointments', 'PUT', formData, { id: currentEditAppointmentId });

        // OI-124: Verlegung mit Zusagen -- der Server fragt zurueck und hat noch
        // nichts geschrieben. Abbrechen laesst den Dialog mit den Eingaben offen.
        if (!result.success && result.status === 409 && result.data?.code === 'responses_affected') {
            const choice = await askResponsesReset(result.data);
            if (!choice) return;
            result = await apiCall('appointments', 'PUT',
                { ...formData, reset_responses: choice === 'reset' }, { id: currentEditAppointmentId });
        }

        // Bei einem Fehler bleibt der Dialog offen. Bis 1.11.0 schloss er sich
        // auch dann -- etwa bei einer Dublette (409) -- und die Eingaben waren
        // verloren. Die Meldung steht deshalb im Dialog selbst, nicht als
        // Toast: Den verdeckte der offene Dialog.
        if (!result.success) {
            showFormErrors('appointmentErrors', appointmentErrorMessages(result));
            return;
        }

        showFormErrors('appointmentErrors', []);
        closeAppointmentModal();

        const id = neu ? String(result.data?.id ?? '') : String(currentEditAppointmentId);

        // Aus dem Tab „Termine“ (OI-123): Die Liste dort zeigt nur kommende
        // Termine der eigenen Gruppen (responsesFetchUpcomingIds/-Info);
        // Termine ohne Rueckmeldung nur acht Wochen (56 Tage) voraus. Ein
        // Termin fuer eine fremde Gruppe, in der Vergangenheit oder weiter
        // in der Zukunft ist gespeichert, aber dort unsichtbar -- dann sagt die Meldung das,
        // statt still „erstellt“ zu melden. Die Anwesenheitsliste laedt beim
        // Tab-Wechsel ohnehin neu.
        if (appointmentModalOrigin === 'responses') {
            const geladen = await loadResponses();
            const sichtbar = geladen && id !== '' && upcomingResponses.some(
                i => String(i.appointment.appointment_id) === id);
            if (sichtbar || !geladen) {
                showMessage(neu ? 'Termin erstellt' : 'Termin aktualisiert', 'success');
            } else {
                const wann = formatResponseCardHead(formData.date, formData.start_time, null);
                showMessage(`Termin ${neu ? 'angelegt' : 'gespeichert'} (${wann}) – erscheint nicht in deiner Liste (nicht deine Gruppe, vergangen oder mehr als acht Wochen voraus).`, 'info');
            }
            return;
        }

        await loadAttendanceAppointments();

        // Die Auswahl zeigt nur Termine im Fenster um jetzt -- diese Liste
        // erfasst Anwesenheit. Liegt der Termin darin, wird er gleich
        // ausgewaehlt: dafuer wurde er hier angelegt. Sonst sagt die Meldung,
        // wo er geblieben ist. Bis 1.11.0 hiess es "Termin erstellt", und der
        // Termin tauchte nirgends auf.
        const select = document.getElementById('attendanceAppointmentFilter');
        const sichtbar = id !== '' && [...select.options].some(o => o.value === id);
        select.value = sichtbar ? id : '';
        await loadAttendanceList();

        const reset = Number(result.data?.responses_reset) || 0;
        if (sichtbar) {
            showMessage((neu ? 'Termin erstellt' : 'Termin aktualisiert')
                + (reset > 0 ? ` · ${reset} Rückmeldung${reset === 1 ? '' : 'en'} zurückgesetzt` : ''), 'success');
        } else {
            const wann = formatResponseCardHead(formData.date, formData.start_time, null);
            showMessage(`Termin ${neu ? 'angelegt' : 'gespeichert'} (${wann}) – außerhalb von ± ${attendanceWindowHours()} Std. um jetzt, daher nicht in dieser Liste.`, 'info');
        }

    } catch (error) {
        debug.log('Fehler beim Speichern:', error);
        showMessage('Fehler beim Speichern', 'error');
    } finally {
        if (knopf) knopf.disabled = false;
    }
}

/**
 * Fenster der Anwesenheitsliste in Stunden: dieselbe Toleranz wie beim
 * Check-in (Systemeinstellung), Rueckfall 2 wie auf dem Server. Hier stand bis
 * 1.2.4 eine 6, waehrend der Server mit 2 rechnete.
 */
function attendanceWindowHours() {
    const parsed = parseInt(clientSettings.checkin_tolerance_hours, 10);
    return Number.isNaN(parsed) ? 2 : parsed;
}

/** Liegt der Beginn dieses Termins im Fenster der Anwesenheitsliste? */
function isInAttendanceWindow(apt, now = new Date()) {
    const beginn = new Date(`${apt.date}T${apt.start_time}`);
    return Math.abs(now - beginn) / 3600000 <= attendanceWindowHours();
}

async function loadAttendanceAppointments() {
    try {
        // Abgefragt wird genau das Fenster um jetzt. Bis 1.11.0 begann die
        // Abfrage erst mit dem heutigen Datum (und reichte drei Tage voraus,
        // der Kommentar sprach von sieben): Kurz nach Mitternacht fehlte
        // dadurch ein Termin vom Vorabend, obwohl er noch im Fenster lag.
        const jetzt = new Date();
        const fenster = attendanceWindowHours() * 3600000;

        const result = await apiCall('appointments', 'GET', null, {
            from_date: formatDate(new Date(jetzt.getTime() - fenster)),
            to_date: formatDate(new Date(jetzt.getTime() + fenster))
        });
        
        if (!result.success) {
            throw new Error(result.error);
            }

        appointments = result.data;

        if (!appointments || !Array.isArray(appointments)) {
            appointments = [];
        }
        
        // Nur Termine im Fenster -- diese Liste erfasst Anwesenheit.
        const relevantAppointments = appointments.filter(apt => isInAttendanceWindow(apt, jetzt));
        
        // Dropdown befüllen
        const select = document.getElementById('attendanceAppointmentFilter');
        select.innerHTML = '<option value="">Termin wählen...</option>';
        
        relevantAppointments.forEach(apt => {
            const option = document.createElement('option');
            option.value = apt.appointment_id;
            option.textContent = `${apt.title} - ${formatDate(new Date(apt.date))} ${apt.start_time}`;
            select.appendChild(option);
        });
        
        if (relevantAppointments.length === 0) {
            select.innerHTML = '<option value="">Keine aktuellen Termine</option>';
        }

        // Die Auswahl ist neu aufgebaut. Der zuletzt gewaehlte Termin bleibt
        // gewaehlt, solange er noch im Fenster liegt. Steht sie danach auf
        // "keiner", muss die Ansicht darunter dazu passen -- sonst bleibt eine
        // leere Flaeche oder die Liste eines Termins stehen, der nicht mehr
        // gewaehlt ist (seit 1.12.0).
        const vorher = currentEditAppointmentId ? String(currentEditAppointmentId) : '';
        if (vorher && [...select.options].some(o => o.value === vorher)) {
            select.value = vorher;
        }
        if (!select.value) {
            await loadAttendanceList();
        }
        
    } catch (error) {
        debug.log('Fehler beim Laden der Termine:', error);
        showMessage('Fehler beim Laden der Termine', 'error');
    }
}

async function loadAttendanceList() {
    const appointmentId = document.getElementById('attendanceAppointmentFilter').value;
    const content = document.getElementById('attendanceListContent');
    const btnRefresh = document.getElementById('btnRefreshAttendance');
    const btnCreate = document.getElementById('btnCreateAppointment');
    const btnEdit = document.getElementById('btnEditAppointment');    
    
    if (!appointmentId) {
        // Den zuletzt geladenen Termin vergessen: Sonst zeichnete ein Klick auf
        // den Gliederungs-Umschalter dessen Liste wieder, ohne dass ein Termin
        // gewaehlt ist (seit 1.12.0).
        _lastAttendanceData = null;
        renderAttendanceGroupingBar([]);

        const select = document.getElementById('attendanceAppointmentFilter');
        const hatTermine = !!select && [...select.options].some(o => o.value !== '');
        content.innerHTML = hatTermine
            ? '<div class="info-box"><p>Bitte wähle einen Termin aus.</p></div>'
            : '<div class="info-box"><p>Kein Termin im Zeitfenster um jetzt. Über „➕ Termin anlegen“ lässt sich einer anlegen.</p></div>';
        btnRefresh.style.display = 'none';
        btnCreate.style.display = 'block';
        btnEdit.style.display = 'none';        
        currentEditAppointmentId = null;
        return;
    }

    // Speichere gewählten Termin
    currentEditAppointmentId = appointmentId;
    
    try {
        content.innerHTML = '<div class="loading">Lädt...</div>';
        
        const result = await apiCall('attendance_list', 'GET', null, {
            appointment_id: appointmentId
        });

        if (!result.success) {
            throw new Error(result.error);
        }
        
        if (!result.data) {
            throw new Error('Keine Daten erhalten');
        }
        // Serverregel zur Selbstgenehmigung (OI-87): Ohne Auskunft gesperrt
        attendanceSelfBlocked = result.data.self_approval_blocked !== false;
        renderAttendanceList(result.data);

        // Buttons anzeigen
        btnRefresh.style.display = 'block';
        btnCreate.style.display = 'none';
        btnEdit.style.display = 'block';
        
    } catch (error) {
        debug.log('Fehler beim Laden der Anwesenheitsliste:', error);
        content.innerHTML = '<div class="error-box"><p>Fehler beim Laden der Liste</p></div>';

        btnRefresh.style.display = 'none';
        btnCreate.style.display = 'block';
        btnEdit.style.display = 'none';        
        currentEditAppointmentId = null;

        showMessage('Fehler beim Laden der Anwesenheitsliste', 'error');
    }
}

function refreshAttendanceList()
{
    debug.log("Refreshing Attendance List");
    if(currentEditAppointmentId) {
        const select = document.getElementById('attendanceAppointmentFilter');
        if (select) {
            select.value = currentEditAppointmentId;
            loadAttendanceList();
        }
    }    
}

// Zuletzt geladene Anwesenheitsliste -- der Gruppierungs-Umschalter rendert
// aus diesen Daten neu, ohne einen weiteren API-Aufruf (Spec 3.5, wie
// _lastAttendanceData in records.js).
let _lastAttendanceData = null;

/**
 * Traegt eine Ein-/Austragung in den gehaltenen Bestand nach, aus dem
 * renderAttendanceList() zeichnet -- nicht nur in die Anzeige.
 *
 * Der Server liefert einen Mitglieds-Datensatz einmal (GROUP BY m.member_id
 * in attendance_list.php); groupingSections() verteilt dieselbe Objekt-
 * Referenz auf mehrere Abschnitte (Spec 3.2), ein einziges Nachfuehren hier
 * reicht deshalb fuer alle Zeilen eines Mitglieds. member_id kommt aus einem
 * data-Attribut (String) und muss deshalb locker mit dem Feld aus der
 * API-Antwort verglichen werden.
 */
function syncAttendanceMemberRecord(memberId, recordId, arrivalTime) {
    const member = _lastAttendanceData?.members?.find(
        m => String(m.member_id) === String(memberId));
    if (!member) return;
    member.record_id = recordId;
    member.arrival_time = arrivalTime;
    // Die Liste legt nur Anwesenheiten an; ein entfernter Eintrag hat keinen
    // Status mehr (seit 1.12.0 unterscheidet die Zeile entschuldigt)
    member.status = recordId ? 'present' : null;
}

function renderAttendanceList(data) {
    _lastAttendanceData = data;

    const content = document.getElementById('attendanceListContent');

    if (!data.members || data.members.length === 0) {
        content.innerHTML = '<div class="info-box"><p>Keine Mitglieder für diesen Termin gefunden.</p></div>';
        renderAttendanceGroupingBar([]);
        return;
    }

    renderAttendanceGroupingBar(data.members);

    // Umschalter-Stufen und gemerkte Wahl (Spec 6.1/6.2). Vorgabe 'group':
    // ohne gepflegte Untergruppen sieht die PWA aus wie bisher (ein
    // Abschnitt je Terminart-Gruppe). Für den Sammelabschnitt passt "Ohne
    // Gruppe" nur bei 'group' -- bei 'subgroup' zeigt er das eingestellte
    // Wort (z. B. "Ohne Register").
    const stages = groupingAvailableStages(data.members);
    const stage  = groupingStored(GROUPING_KEY_ATTENDANCE, stages, 'group');
    const emptyLabel = stage === 'subgroup' ? `Ohne ${subgroupLabel()}` : 'Ohne Gruppe';
    const sections = groupingSections(data.members, stage, emptyLabel);

    // Abschnitte bleiben aufgeklappt (kein <details>): Beim Abhaken darf
    // niemand hinter einem zugeklappten Titel verschwinden.
    let html = ``;
    sections.forEach(section => {
        const heading = section.label !== null
            ? `<h4 class="group-header">${escapeHtml(section.label)} · ${section.members.length}</h4>`
            : '';

        html += `<div class="group-section">
            ${heading}
            <div class="attendance-list">`;

        section.members.forEach(member => {
            // Ein Eintrag ist nicht immer eine Anwesenheit: Eine genehmigte
            // Entschuldigung legt einen Record mit status = 'excused' an. Bis
            // 1.12.0 zeigte die Liste beide als ✓ (Nebenbefund zu den Antraegen).
            const isPresent = member.record_id !== null;
            const isExcused = isPresent && member.status === 'excused';
            const statusClass = isExcused ? 'excused' : (isPresent ? 'present' : 'absent');
            const statusIcon = isExcused ? '✗' : (isPresent ? '✓' : '○');

            // Format Ankunftszeit
            let arrivalTimeHtml = '';
            if (isExcused) {
                arrivalTimeHtml = '<span class="arrival-time">entschuldigt</span>';
            } else if (isPresent && member.arrival_time) {
                const arrivalDate = new Date(member.arrival_time);
                const timeStr = arrivalDate.toLocaleTimeString('de-DE', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
                arrivalTimeHtml = `<span class="arrival-time">Ankunft: ${escapeHtml(timeStr)}</span>`;
            }

            html += `
                <div class="attendance-item ${statusClass}" data-member-id="${member.member_id}">
                    <div class="member-info">
                    <span class="status-icon">${statusIcon}</span>
                        <div class="member-info-row">
                            <span class="member-name">${escapeHtml(member.surname)}, ${escapeHtml(member.name)}</span>
                            ${arrivalTimeHtml}
                        </div>
                    </div>
                    <button class="btn-toggle-attendance"
                            data-member-id="${member.member_id}"
                            data-appointment-id="${data.appointment.appointment_id}"
                            data-record-id="${member.record_id || ''}"
                            data-is-present="${isPresent}"
                            data-is-excused="${isExcused}">
                        ${isPresent ? '✗' : '✓'}
                    </button>
                    ${attendanceRequestsHtml(member)}
                </div>`;
        });

        html += `</div></div>`;
    });

    content.innerHTML = attendanceRequestsCountHtml(data.members) + html;

    // Event Listener für Toggle-Buttons
    content.querySelectorAll('.btn-toggle-attendance').forEach(btn => {
        btn.addEventListener('click', handleAttendanceToggle);
    });
    content.querySelectorAll('.btn-request-decide').forEach(btn => {
        btn.addEventListener('click', handleRequestDecision);
    });
}

/**
 * Zaehler ueber der Liste (seit 1.12.0): Beim Durchscrollen soll kein offener
 * Antrag uebersehen werden. Ein Mitglied mit mehreren Untergruppen steht in
 * mehreren Abschnitten -- gezaehlt wird es einmal.
 */
function attendanceRequestsCountHtml(members) {
    const ids = new Set();
    (members || []).forEach(m => (m.pending_exceptions || []).forEach(e => ids.add(e.exception_id)));
    if (ids.size === 0) return '';

    const text = ids.size === 1 ? '1 offener Antrag' : `${ids.size} offene Anträge`;
    return `<div class="attendance-requests-count">⏳ ${text}</div>`;
}

/**
 * Eine Antragszeile (FI-24): gemeinsam fuer die Anwesenheitsliste und die
 * Ansicht "Offene Antraege". Zugeklappt nur die Art -- die Begruendung kann
 * Gesundheitliches enthalten. `blocked` = eigener Antrag nach der Serverregel
 * (OI-87): statt der Knoepfe der Hinweis.
 */
function requestItemHtml(a, blocked) {
    const zeit = a.requested_arrival_time ? String(a.requested_arrival_time).slice(11, 16) : '';
    const istZeit = a.exception_type !== 'absence';
    const art = istZeit ? (zeit ? `Zeitantrag ${zeit} Uhr` : 'Zeitantrag') : 'Entschuldigung';
    const off = navigator.onLine ? '' : ' disabled';

    // Nur wenn der Server die erfasste Ankunft mitliefert (Verwalter-Abruf);
    // in der Anwesenheitsliste fehlt das Feld, dort entfaellt der Absatz.
    let erfasst = '';
    if (istZeit && 'recorded_arrival_time' in a) {
        const text = a.recorded_status === 'excused'
            ? 'entschuldigt'
            : (a.recorded_arrival_time ? `erfasst: ${String(a.recorded_arrival_time).slice(11, 16)} Uhr` : 'keine Erfassung');
        erfasst = `<p class="attendance-request__recorded">${escapeHtml(text)}</p>`;
    }

    const aktionen = blocked
        ? '<p class="attendance-request__own">Eigener Antrag – bitte im Dashboard von jemand anderem entscheiden lassen.</p>'
        : `<div class="attendance-request__actions">
               <button type="button" class="btn-request-decide btn-request-decide--approve" data-exception-id="${Number(a.exception_id)}" data-decision="approved"${off}>Genehmigen</button>
               <button type="button" class="btn-request-decide btn-request-decide--reject" data-exception-id="${Number(a.exception_id)}" data-decision="rejected"${off}>Ablehnen</button>
           </div>`;

    return `
        <details class="attendance-request">
            <summary>⏳ ${escapeHtml(art)}</summary>
            <div class="attendance-request__body">
                <p class="attendance-request__reason">${escapeHtml(a.reason || '')}</p>
                ${erfasst}
                ${aktionen}
            </div>
        </details>`;
}

/**
 * Offene Antraege eines Mitglieds in seiner Zeile (seit 1.12.0).
 *
 * Zugeklappt nur die Art -- die Begruendung kann Gesundheitliches enthalten,
 * und das Telefon liegt bei der Probe womoeglich offen herum. Den eigenen
 * Antrag entscheidet hier niemand: live vor Publikum ist genau der Ort, an dem
 * das Vier-Augen-Prinzip fehlen wuerde (OI-3). Das Dashboard bleibt dafuer.
 */
function attendanceRequestsHtml(member) {
    const antraege = member.pending_exceptions || [];
    if (antraege.length === 0) return '';

    // Bis 1.12.0 war der eigene Antrag hier pauschal gesperrt. Seit OI-87 gilt
    // die Regel des Servers: Sie greift nur, solange ein zweites aktives
    // Verwalterkonto da ist. Im Verein mit einem einzigen Verwalter darf er
    // seinen Antrag also auch hier bescheiden — sonst bliebe er liegen.
    const eigener = attendanceSelfBlocked
        && userData && String(userData.member_id) === String(member.member_id);

    return `<div class="attendance-requests">${antraege.map(a => requestItemHtml(a, eigener)).join('')}</div>`;
}

/**
 * Genehmigt oder lehnt einen Antrag aus der Liste heraus ab. Ablehnen fragt
 * nach -- ohne Antwortfeld erfaehrt das Mitglied nur das Ergebnis, der Tipp
 * sollte also gewollt sein. Danach wird die Liste frisch geladen: Die
 * Genehmigung legt serverseitig den Eintrag an (entschuldigt bzw. die
 * beantragte Ankunft), den die Zeile dann zeigt.
 */
async function handleRequestDecision(event) {
    const btn = event.currentTarget;
    const exceptionId = Number(btn.dataset.exceptionId);
    const decision = btn.dataset.decision;
    if (!exceptionId || (decision !== 'approved' && decision !== 'rejected')) return;

    const entscheiden = async () => {
        const buttons = document.querySelectorAll(`.btn-request-decide[data-exception-id="${exceptionId}"]`);
        buttons.forEach(b => { b.disabled = true; });

        const result = await apiCall('exceptions', 'PUT', { status: decision }, { id: exceptionId });
        if (!result.success) {
            showMessage(result.error || 'Antrag konnte nicht entschieden werden', 'error');
            buttons.forEach(b => { b.disabled = !navigator.onLine; });
            return;
        }

        showMessage(decision === 'approved' ? '✓ Antrag genehmigt' : 'Antrag abgelehnt',
                    decision === 'approved' ? 'success' : 'warning');
        await reloadAttendanceView();
    };

    if (decision === 'rejected') {
        showNavigationConfirm('Antrag ablehnen?',
            'Das Mitglied sieht in der App, dass der Antrag abgelehnt wurde.', entscheiden);
        return;
    }
    await entscheiden();
}

// ========================================
// FI-24: OFFENE ANTRAEGE IM TAB „LISTE“
// ========================================

// Umschalter im Tab „Liste“: „Anwesenheit“ (bisherige Ansicht) oder „Offene
// Antraege“ (alle offenen Antraege, unabhaengig vom Check-in-Fenster). Die Wahl
// wird nicht gespeichert; beim Oeffnen des Tabs gilt „Anwesenheit“.
let attendanceViewMode = 'attendance';

// Eine Entscheidung in „Offene Antraege“ kann den in „Anwesenheit“ gewaehlten
// Termin betreffen (Genehmigung legt den Eintrag an). Dann beim Zurueckschalten
// einmal frisch laden, sonst bleibt die Ansicht unveraendert stehen.
let attendanceListStale = false;

function setAttendanceView(mode) {
    const vorher = attendanceViewMode;
    attendanceViewMode = mode === 'requests' ? 'requests' : 'attendance';
    document.querySelectorAll('#attendanceViewSwitch [data-view]').forEach(b => {
        const aktiv = b.dataset.view === attendanceViewMode;
        b.classList.toggle('is-active', aktiv);
        b.setAttribute('aria-pressed', aktiv ? 'true' : 'false');
    });
    // Nur das hidden-Attribut der Huellen -- die Inline-Anzeige der Knoepfe
    // (Aktualisieren/Bearbeiten) setzt loadAttendanceList() und bleibt so stehen.
    ['attendanceViewHeader', 'attendanceView'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.hidden = attendanceViewMode !== 'attendance';
    });
    const ansicht = document.getElementById('pendingRequestsView');
    if (ansicht) ansicht.hidden = attendanceViewMode !== 'requests';

    if (attendanceViewMode === 'requests') {
        loadPendingRequests();
    } else if (vorher === 'requests' && attendanceListStale) {
        attendanceListStale = false;
        if (document.getElementById('attendanceAppointmentFilter')?.value) {
            loadAttendanceList();
        }
    }
}

/** Laedt die gerade sichtbare Ansicht neu und aktualisiert die Zahl am Umschalter. */
async function reloadAttendanceView() {
    if (attendanceViewMode === 'requests') {
        attendanceListStale = true;
        await loadPendingRequests();
    } else {
        await loadAttendanceList();
        await loadPendingRequests({ countOnly: true });
    }
}

// Laufende Nummer der Abrufe offener Antraege: Es zaehlt der zuletzt
// angeforderte, nicht der zuletzt eintreffende (Zahl und Ansicht).
let pendingRequestsSeq = 0;

/**
 * Alle offenen Antraege (Entschuldigungen und Zeitantraege). Der Server liefert
 * Verwaltern je Zeile self_decision_blocked und die erfasste Ankunft mit.
 * countOnly: nur die Zahl am Umschalter, ohne Meldung bei einem Fehler.
 */
async function loadPendingRequests({ countOnly = false } = {}) {
    const seq = ++pendingRequestsSeq;
    const result = await apiCall('exceptions', 'GET', null, { status: 'pending' });
    // Ein spaeter angeforderter Abruf ist schon unterwegs: Diese Antwort waere
    // veraltet -- weder Zahl noch Ansicht noch Fehlermeldung.
    if (seq !== pendingRequestsSeq) return;
    if (!result.success) {
        if (!countOnly) {
            showMessage(result.error || 'Offene Anträge konnten nicht geladen werden', 'error');
            const content = document.getElementById('pendingRequestsContent');
            if (content && !content.innerHTML.trim()) {
                content.innerHTML = '<div class="info-box"><p>Offene Anträge konnten nicht geladen werden.</p></div>';
            }
        }
        return;
    }
    const antraege = Array.isArray(result.data) ? result.data : [];
    const zahl = document.getElementById('pendingRequestsCount');
    if (zahl) zahl.textContent = antraege.length > 0 ? ` (${antraege.length})` : '';
    if (!countOnly) renderPendingRequests(antraege);
}

/** Reihenfolge der Antraege eines Termins: Nachname, dann Vorname. */
function pendingRequestNameOrder(x, y) {
    return `${x.surname ?? ''} ${x.name ?? ''}`.localeCompare(`${y.surname ?? ''} ${y.name ?? ''}`, 'de');
}

/**
 * Ansicht „Offene Antraege“: je Termin eine Kopfzeile, darunter je Antrag Name
 * und die gemeinsame Antragszeile. Kommende Termine (ab heute) aufsteigend,
 * vergangene absteigend; ein leerer Abschnitt entfaellt.
 */
function renderPendingRequests(antraege) {
    const content = document.getElementById('pendingRequestsContent');
    if (!content) return;
    if (antraege.length === 0) {
        content.innerHTML = '<div class="info-box"><p>Keine offenen Anträge.</p></div>';
        return;
    }

    const heute = formatDate(new Date());   // YYYY-MM-DD in Ortszeit
    const key = a => `${String(a.appointment_date ?? '').slice(0, 10)} ${a.appointment_start_time ?? ''}`;
    const termine = new Map();
    antraege.forEach(a => {
        const id = Number(a.appointment_id);
        if (!termine.has(id)) termine.set(id, { kopf: a, antraege: [] });
        termine.get(id).antraege.push(a);
    });
    const liste = [...termine.values()];
    const kommend = liste.filter(t => String(t.kopf.appointment_date ?? '').slice(0, 10) >= heute)
        .sort((x, y) => key(x.kopf).localeCompare(key(y.kopf)));
    const vergangen = liste.filter(t => String(t.kopf.appointment_date ?? '').slice(0, 10) < heute)
        .sort((x, y) => key(y.kopf).localeCompare(key(x.kopf)));

    const terminHtml = t => {
        const k = t.kopf;
        // Terminart nur, wenn sie etwas sagt -- oft heisst der Termin wie seine Art.
        const art = k.appointment_type_name && k.appointment_type_name !== k.appointment_title
            ? ` · ${escapeHtml(k.appointment_type_name)}` : '';
        t.antraege.sort(pendingRequestNameOrder);
        const zeilen = t.antraege
            .map(a => `
                <div class="pending-request">
                    <span class="member-name">${escapeHtml(a.surname)}, ${escapeHtml(a.name)}</span>
                    ${requestItemHtml(a, a.self_decision_blocked === true)}
                </div>`).join('');
        return `
            <div class="pending-requests__appointment">
                <h5 class="pending-requests__head">${escapeHtml(formatResponseCardHead(k.appointment_date, k.appointment_start_time, null))}
                    · ${escapeHtml(k.appointment_title)}${art}</h5>
                ${zeilen}
            </div>`;
    };
    const abschnitt = (titel, gruppe) => gruppe.length === 0 ? '' : `
        <section class="pending-requests__section">
            <h4 class="group-header">${titel}</h4>
            ${gruppe.map(terminHtml).join('')}
        </section>`;

    content.innerHTML = abschnitt('Kommende Termine', kommend) + abschnitt('Vergangene Termine', vergangen);
    content.querySelectorAll('.btn-request-decide').forEach(btn => {
        btn.addEventListener('click', handleRequestDecision);
    });
}

/** Umschalter Alphabetisch/Gruppe/<Wort> + Hinweiszeile bei Mehrfachnennung
 * (Spec 6.1, 6.4) -- über der Anwesenheitsliste, gleiche Gestaltung wie bei
 * "Wer hat geantwortet?" weiter unten. */
function renderAttendanceGroupingBar(members) {
    const bar = document.getElementById('attendanceGroupingBar');
    if (!bar) return;

    const stages = groupingAvailableStages(members);
    if (stages.length <= 1) {
        bar.innerHTML = '';
        return;
    }

    const stage = groupingStored(GROUPING_KEY_ATTENDANCE, stages, 'group');
    const duplicates = groupingDuplicateCount(members, stage);

    const stageLabels = { alpha: 'Alphabetisch', group: 'Gruppe', subgroup: escapeHtml(subgroupLabel()) };
    const buttons = stages.map(s => `
        <button type="button" class="list-grouping__btn${stage === s ? ' is-active' : ''}"
                aria-pressed="${stage === s ? 'true' : 'false'}"
                data-action="attendance-grouping" data-stage="${s}">${stageLabels[s]}</button>`).join('');

    let hint = '';
    if (duplicates > 0) {
        const text = duplicates === 1 ? '1 Mitglied steht' : `${duplicates} Mitglieder stehen`;
        hint = `<p class="list-grouping-hint">${text} in mehreren Abschnitten.</p>`;
    }

    bar.innerHTML = `<div class="list-grouping">${buttons}</div>${hint}`;
}

/** Umschalter-Klick (Spec 6.2): merkt die Wahl und rendert aus den
 * vorliegenden Daten neu -- kein erneuter API-Aufruf. */
window.setAttendanceGrouping = function(stage) {
    groupingStore(GROUPING_KEY_ATTENDANCE, stage);
    if (_lastAttendanceData) {
        renderAttendanceList(_lastAttendanceData);
    }
};

async function handleAttendanceToggle(event) {
    const btn = event.target;
    const memberId = btn.dataset.memberId;
    const appointmentId = btn.dataset.appointmentId;
    const recordId = btn.dataset.recordId;
    const isPresent = btn.dataset.isPresent === 'true';
    const isExcused = btn.dataset.isExcused === 'true';

    // Ein Mitglied mit mehreren Untergruppen steht in mehreren Abschnitten
    // der Liste (Spec 3.2) -- jede seiner Zeilen traegt denselben
    // data-member-id und muss denselben Zustand zeigen. Ohne dieses Abgleichen
    // blieb eine zweite Zeile stehen, und ein Klick dort schickte einen
    // zweiten, widerspruechlichen Request (409).
    const content = document.getElementById('attendanceListContent');
    const memberItems = content
        ? Array.from(content.querySelectorAll(`.attendance-item[data-member-id="${memberId}"]`))
        : [btn.closest('.attendance-item')];
    const memberButtons = memberItems
        .map(item => item.querySelector('.btn-toggle-attendance'))
        .filter(Boolean);

    memberButtons.forEach(b => b.disabled = true);

    try {
        if (isPresent) {
            // Bestätigung vor dem Löschen
            // Ein entschuldigter Eintrag ist keine Anwesenheit -- die Rueckfrage
            // sagt, was tatsaechlich verschwindet. Der genehmigte Antrag bleibt.
            showNavigationConfirm(
                isExcused ? 'Entschuldigt-Eintrag entfernen' : 'Anwesenheit entfernen',
                isExcused
                    ? 'Der Eintrag „entschuldigt“ wird entfernt, der genehmigte Antrag bleibt bestehen. Danach lässt sich das Mitglied als anwesend eintragen.'
                    : 'Anwesenheit wirklich entfernen?',
                async () => {
                    memberButtons.forEach(b => b.disabled = true);

                    try{
                        // Entfernen der Anwesenheit
                        const result = await apiCall('records', 'DELETE', null, { id: recordId });

                        if (!result.success) {
                            throw new Error(result.error);
                        }

                        // Optimistisches UI-Update -- in ALLEN Zeilen dieses Mitglieds
                        memberItems.forEach(listItem => {
                            listItem.classList.remove('present', 'excused');
                            listItem.classList.add('absent');
                            const icon = listItem.querySelector('.status-icon');
                            if (icon) {
                                icon.textContent = '○';
                                icon.style.color = '#bdc3c7';
                            }
                            const arrivalTime = listItem.querySelector('.arrival-time');
                            if (arrivalTime) arrivalTime.remove();
                        });
                        memberButtons.forEach(b => {
                            b.textContent = '✓';
                            b.dataset.isPresent = 'false';
                            b.dataset.isExcused = 'false';
                            b.dataset.recordId = '';
                        });

                        // Gehaltenen Bestand nachfuehren (_lastAttendanceData): renderAttendanceList()
                        // zeichnet bei jedem Gliederungswechsel aus GENAU diesen Daten neu, nicht aus
                        // dem DOM. Ohne dieses Nachfuehren stand nach dem Umschalten wieder der Stand
                        // vom Laden da, obwohl die Anzeige laengst den entfernten Eintrag zeigte.
                        syncAttendanceMemberRecord(memberId, null, null);

                        showMessage('Anwesenheit entfernt', 'warning');
                    }
                    catch(error) {
                        debug.log('Fehler beim Entfernen:', error);
                        showMessage('Fehler beim Entfernen', 'error');
                    }
                    finally {
                        // Alle Zeilen wieder freigeben -- auch bei einem Fehlschlag,
                        // sonst bleibt eine der Zeilen taub.
                        memberButtons.forEach(b => b.disabled = false);
                    }
                });
        } else {
            // Hinzufügen der Anwesenheit
            const result = await apiCall('records', 'POST', {
                member_id: parseInt(memberId),
                appointment_id: parseInt(appointmentId)
            });

            if (!result.success) {
                throw new Error(result.error);
            }

            // Optimistisches UI-Update -- in ALLEN Zeilen dieses Mitglieds
            memberItems.forEach(listItem => {
                listItem.classList.remove('absent');
                listItem.classList.add('present');
                const icon = listItem.querySelector('.status-icon');
                if (icon) {
                    icon.textContent = '✓';
                    icon.style.color = '#27ae60';
                }
            });
            memberButtons.forEach(b => {
                b.textContent = '✗';
                b.dataset.isPresent = 'true';
                // apiCall() liefert den Serverkoerper unter .data -- die ID
                // steht dort verschachtelt, nicht direkt am Ergebnis (das
                // waere immer undefined). Ein DELETE mit dataset.recordId
                // "undefined" traf serverseitig keine Zeile, execute() gab
                // trotzdem true zurueck, und der 200er liess den Fehler
                // unbemerkt: die Anwesenheit blieb in der Datenbank stehen,
                // obwohl die Oberflaeche sie als entfernt zeigte.
                b.dataset.recordId = result.data.id;
            });

            // Füge Ankunftszeit hinzu (aus API-Response), in jeder Zeile
            if (result.data.arrival_time) {
                const arrivalDate = new Date(result.data.arrival_time);
                const timeStr = arrivalDate.toLocaleTimeString('de-DE', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
                const arrivalTimeHtml = `<span class="arrival-time">Ankunft: ${timeStr}</span>`;
                memberItems.forEach(listItem => {
                    const row = listItem.querySelector('.member-info-row');
                    if (row && !row.querySelector('.arrival-time')) {
                        row.insertAdjacentHTML('beforeend', arrivalTimeHtml);
                    }
                });
            }

            // Gehaltenen Bestand nachfuehren -- siehe Begruendung beim Entfernen oben.
            syncAttendanceMemberRecord(memberId, result.data.id, result.data.arrival_time || null);
        }

        // Bei isPresent oeffnet sich nur das Bestaetigungsmodal (asynchron ueber
        // onConfirm) -- an dieser Stelle also noch vor der eigentlichen
        // Entscheidung. Entspricht dem bisherigen Verhalten: die Zeilen bleiben
        // waehrend des offenen Dialogs bedienbar; der Klick auf "Weiter" sperrt
        // sie im onConfirm-Zweig erneut fuer die Dauer des Requests.
        memberButtons.forEach(b => b.disabled = false);

    } catch (error) {
        debug.log('Fehler beim Umschalten:', error);
        showMessage('Fehler beim Aktualisieren', 'error');
        memberButtons.forEach(b => b.disabled = false);
    }
}

// ========================================
// DASHBOARD BUTTON
// ========================================

function handleDashboardNavigation() {
    // Prüfe Rolle
    if (!userData) {
        showMessage('Bitte zuerst einloggen', 'error');
        return;
    }
    
    const baseUrl = window.location.origin + window.location.pathname.replace('checkin/index.html', '').replace('checkin/', '');
    const dashboardUrl = baseUrl + 'index.html';
    
    // Bestätigungsdialog
    showNavigationConfirm(
        'Zur Verwaltung wechseln?',
        'Du verlässt die Check-In App',
        () => {
            window.location.href = dashboardUrl;
        }
    );
}

function showNavigationConfirm(title, message, onConfirm) {
    // Modal erstellen
    let modal = document.getElementById('pwaConfirmModal');
    
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'pwaConfirmModal';
        modal.className = 'pwa-confirm-modal';
        modal.innerHTML = `
            <div class="pwa-confirm-content">
                <h3 id="pwaConfirmTitle">Bestätigung</h3>
                <p id="pwaConfirmMessage">Möchtest du fortfahren?</p>
                <div class="pwa-confirm-buttons">
                    <button class="btn-confirm-no" id="pwaConfirmNo">Abbrechen</button>
                    <button class="btn-confirm-yes" id="pwaConfirmYes">Weiter</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        
        // Event Listeners
        modal.querySelector('#pwaConfirmNo').addEventListener('click', () => {
            modal.classList.remove('active');
        });
        
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('active');
            }
        });
    }
    
    // Content setzen
    document.getElementById('pwaConfirmTitle').textContent = title;
    document.getElementById('pwaConfirmMessage').textContent = message;
    
    // Bestätigung-Handler
    const yesBtn = document.getElementById('pwaConfirmYes');
    const newYesBtn = yesBtn.cloneNode(true);
    yesBtn.parentNode.replaceChild(newYesBtn, yesBtn);
    
    newYesBtn.addEventListener('click', () => {
        modal.classList.remove('active');
        onConfirm();
    });
    
    modal.classList.add('active');
}

/**
 * Rueckfrage beim Verlegen eines Termins mit Zusagen (OI-124).
 * Liefert 'reset', 'keep' oder null (abgebrochen).
 *
 * Eigenes Modal nach dem Muster von showNavigationConfirm(): Browserdialoge
 * werden in einer installierten PWA teils unterdrueckt, und es braucht drei
 * Ausgaenge statt zwei.
 */
function askResponsesReset(info) {
    return new Promise((resolve) => {
        let modal = document.getElementById('pwaResponsesResetModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'pwaResponsesResetModal';
            modal.className = 'pwa-confirm-modal';
            modal.innerHTML = `
                <div class="pwa-confirm-content" role="dialog" aria-modal="true" aria-labelledby="pwaResponsesResetTitle">
                    <h3 id="pwaResponsesResetTitle">Rückmeldungen zurücksetzen?</h3>
                    <p id="pwaResponsesResetMessage"></p>
                    <div class="pwa-confirm-buttons pwa-confirm-buttons--stack">
                        <button type="button" class="btn-confirm-yes" data-choice="reset">Zurücksetzen</button>
                        <button type="button" class="btn-confirm-no" data-choice="keep">Beibehalten</button>
                        <button type="button" class="btn-confirm-no" data-choice="">Abbrechen</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        document.getElementById('pwaResponsesResetMessage').textContent =
            `Für diesen Termin liegen ${Number(info.responses) || 0} Zusagen bzw. „unsicher“ vor, `
            + 'und Datum oder Beginn ändern sich. Sollen diese Rückmeldungen zurückgesetzt werden? '
            + 'Absagen bleiben bestehen.';

        // Listener je Aufruf neu: Das Modal bleibt im DOM, das Promise nicht.
        const finish = (value) => {
            modal.classList.remove('active');
            modal.removeEventListener('click', onClick);
            resolve(value);
        };
        const onClick = (e) => {
            if (e.target === modal) {
                finish(null);
                return;
            }
            const btn = e.target.closest('button[data-choice]');
            if (btn) {
                finish(btn.dataset.choice || null);
            }
        };
        modal.addEventListener('click', onClick);
        modal.classList.add('active');
    });
}

// ========================================
// LOGOUT HANDLING
// ========================================
function requestLogout() {
    showNavigationConfirm(
        'Abmelden',
        'Möchten Sie sich wirklich abmelden?',
        async () => {
            await handleLogout();
        },
        () => {
            // Cancel - nichts tun
        }
    );
}

// ========================================
// MASTER-TICK — eine Quelle fuer Uhr und Arbeitszeit
// ========================================
// Ein gemeinsamer Tick fuer alle Sekundenanzeigen, ausgerichtet an der
// Systemsekunde: alles springt im selben Moment um, und zwar dann, wenn die
// Sekunde real wechselt. Zwei getrennte Intervalle liefen dagegen um bis zu
// einer Sekunde versetzt — je nachdem, wann sie gestartet wurden.
//
// setTimeout statt setInterval, weil setInterval kumulativ driftet: jede
// Verzoegerung des Callbacks addiert sich auf, die Anzeige laeuft mit der
// Zeit weg. Hier wird die Wartezeit vor jedem Tick neu aus der Systemuhr
// berechnet, ein Rueckstand kann sich also nicht ansammeln.
function startTicker() {
    stopTicker();
    tick();
}

function stopTicker() {
    if (tickTimer) {
        clearTimeout(tickTimer);
        tickTimer = null;
    }
}

function tick() {
    updateClock();

    if (worktimeSession && worktimeSession.is_running) {
        updateWorktimeElapsed();
    }

    // Bis zum naechsten Sekundenwechsel warten. Die 8 ms Zugabe fangen einen
    // minimal zu frueh feuernden Timer ab — ohne sie zeigte derselbe Wert
    // gelegentlich zweimal und die Anzeige stotterte.
    tickTimer = setTimeout(tick, 1000 - (Date.now() % 1000) + 8);
}

// Mobile Browser drosseln oder frieren Timer im Hintergrund ein. Beim
// Zurueckkehren wird deshalb neu ausgerichtet, damit die Anzeige nicht
// nachhinkt.
document.addEventListener('visibilitychange', () => {
    // Die App bleibt oft tagelang offen; der Browser sucht dann selten von
    // selbst nach einem neuen Service Worker (OI-43).
    if (!document.hidden) Promise.resolve(swRegistration?.update()).catch(() => {});
    if (!document.hidden && tickTimer) startTicker();
    // Offene Punkte beim Zurueckkehren nachladen (FI-17, Regel aus OI-67) --
    // nur, wenn der Erfassen-Tab gerade der sichtbare ist; sonst steht der
    // Block gar nicht im DOM-Ausschnitt, den man gerade ansieht.
    if (!document.hidden
        && document.querySelector('.tab-button[data-tab="capture"]')?.classList.contains('active')) {
        loadOpenItems();
    }
});

function updateClock() {
    const now = new Date();
    
    const dateStr = now.toLocaleDateString('de-DE', { 
        weekday: 'long', 
        day: 'numeric', 
        month: 'long',
        year: 'numeric'
    });
    
    const timeStr = now.toLocaleTimeString('de-DE', { 
        hour: '2-digit', 
        minute: '2-digit',
        second: '2-digit'
    });
    
    elements.currentDate.textContent = dateStr;
    elements.currentTime.textContent = timeStr;
}

// ========================================
// CHECKIN-API CALL
// ========================================

/**
 * Liefert einen eingelesenen Code an den Zweck der sichtbaren Ansicht.
 * Alle drei Eingabewege (QR, NFC, manuell) laufen hierdurch.
 *
 * Frueher entschied das eine Modulvariable, die der Zeiterfassung gehoerte,
 * sobald sie einen Code angefordert hatte. Sie war unsichtbar, hatte kein
 * Zeitlimit und ueberlebte den Tabwechsel: Wer den Start abbrach und danach
 * ganz normal einchecken wollte, startete mit seinem Scan versehentlich eine
 * Arbeitszeitsitzung. Der Zustand ist ersatzlos entfallen — der Zweck ergibt
 * sich daraus, welche Ansicht offen ist, und die sieht das Mitglied.
 */
async function deliverTotpCode(code, inputMethod) {
    if (isCaptureViewVisible('worktime')) {
        // Laeuft eine Sitzung, kann der Code nur ihr Ende belegen, sonst den
        // Start. Auch dieser Unterschied ist sichtbar: der Timer steht auf dem
        // Schirm oder das Startformular.
        const laeuft = document.getElementById('worktimeRunning');
        const istGestartet = laeuft && getComputedStyle(laeuft).display !== 'none';

        await (istGestartet ? worktimeStop(code) : worktimeStart(code));
        return;
    }

    await verifyCheckin(code, inputMethod);
}

async function verifyCheckin(code, inputMethod = 'unknown') {
    elements.scanButton.disabled = true;

    const now = new Date();
    const arrivalTime = formatDateTime(now);    

    // Prüfe ob member_id vorhanden (für Admin oder User)
    if (!userData || !userData.member_id) {
        showMessage('Kein Mitglied verknüpft. Bitte Administrator kontaktieren.', 'error');        
        elements.scanButton.disabled = false;
        return;
    }

    try {
        const requestData = {
            totp_code: code,
            arrival_time: arrivalTime,
            source_device: inputMethod,
            member_id: userData.member_id
        };

        const chosenAppointment = document.getElementById('checkinAppointment')?.value;
        if (chosenAppointment) {
            requestData.appointment_id = parseInt(chosenAppointment, 10);
        }

        // Admin muss member_id explizit mitschicken
        //if (userData.role === 'admin') {
        requestData.member_id = userData.member_id;
        //}
        // User: member_id wird vom Backend automatisch verwendet

        const result = await apiCall('totp_checkin', 'POST', requestData);
        
        if (!result.success) {
            throw new Error(result.error);
        }

        const data = result.data;

        if (data.appointment) {
            const methodText = inputMethod === 'QR' ? '📷 QR-Code' :
                             inputMethod === 'NFC' ? '📱 NFC' :
                             inputMethod === 'CODE' ? '⌨️ Manuell' : '';

            // Wer einen Termin erzeugt hat, soll das erfahren. Bis 1.2.3 stand
            // dort dieselbe Meldung wie bei einem Treffer.
            const text = data.appointment_action === 'created'
                ? `${methodText} eingecheckt — neuer Termin angelegt: `
                  + `${data.appointment.title}, ${String(data.appointment.start_time).substring(0, 5)} Uhr`
                : `${methodText} eingecheckt: ${data.appointment.title}`;

            showMessage(text, 'success');

            // Der neue Termin gehoert in die Auswahl, ohne dass jemand neu lädt.
            await loadCheckinAppointments();
        }
    } catch (error) {
        showMessage(error.message, 'error');
        debug.error(error.message);
    } finally {
        elements.scanButton.disabled = false;
    }
}

// ========================================
// UI STATE HELPER
// ========================================

/**
 * Beschriftet den Sucher mit dem Zweck des Scans.
 *
 * Der Text steht dauerhaft ueber dem Sucher — anders als eine Meldung, die
 * nach fuenf Sekunden verschwindet und den Nutzer im Unklaren laesst, wofuer
 * der naechste Scan zaehlt.
 *
 * Er wird beim Anzeigen des Suchers gesetzt und nirgends gespeichert: der
 * Zweck ergibt sich aus der Ansicht, in der der Scanner steht, nicht aus einer
 * Variablen, die einen Ansichtswechsel ueberlebt.
 */
function setScannerPurpose(text) {
    const el = document.getElementById('scannerPurpose');
    if (el) el.textContent = text || '';
}

/**
 * Wofuer der Sucher gerade laeuft — abgeleitet aus der sichtbaren Ansicht,
 * derselben Quelle, aus der auch deliverTotpCode() den Zweck nimmt. Anzeige
 * und Wirkung koennen so nicht auseinanderlaufen.
 */
function scannerPurposeText() {
    return isCaptureViewVisible('worktime')
        ? '⏱️ Zeiterfassung starten'
        : '📍 Anwesenheit erfassen';
}

/**
 * Blendet Abbrechen und manuelle Eingabe ein, solange der Sucher laeuft.
 *
 * Beides gehoert zum Scanner, nicht zu einer Absicht: Wer die Zeiterfassung
 * mit Ortsnachweis startet, landete frueher ohne Ausweg im Sucher — kein
 * Abbruch, keine Eingabe von Hand.
 */
function setScannerActionsVisible(visible) {
    const el = document.getElementById('scannerActions');
    if (el) el.style.display = visible ? 'flex' : 'none';
}

function setCheckinUIState(state) {
    currentUIState = state;

    switch(state) {
        case UI_STATE.IDLE:
            // Ruhezustand: Alle Optionen anzeigen
            elements.scannerContainer.style.display = 'none';
            setScannerActionsVisible(false);
            elements.scanButton.style.display = 'flex';
            elements.manualCodeBtn.style.display = 'flex';
            elements.exceptionBtn.style.display = 'flex';
            elements.checkinDivider.style.display = 'block';            
            elements.nfcScannerContainer.style.display = 'none';  

            // NFC Button wieder zeigen falls NFC verfügbar
            if (nfcAvailable) {                 
                elements.nfcButton.classList.remove('scanning');
                elements.nfcButton.innerHTML = '<span class="icon">📡</span><span>NFC-Tag scannen</span>';
                elements.nfcButton.style.background = '';
                elements.nfcButton.style.display = 'flex';
            }
            
            isScanning = false;
            isNFCScanning = false;
            break;
            
        case UI_STATE.QR_SCANNING:
            // QR-Scanner aktiv: Nur Scanner und Stop-Button
            //
            setScannerPurpose(scannerPurposeText());
            elements.scannerContainer.style.display = 'block';
            setScannerActionsVisible(true);
            elements.scanButton.style.display = 'none';
            elements.manualCodeBtn.style.display = 'none';
            elements.exceptionBtn.style.display = 'none';
            elements.checkinDivider.style.display = 'none';            
            elements.nfcButton.style.display = 'none';                        
            isScanning = true;
            break;
            
        case UI_STATE.NFC_SCANNING:

            elements.nfcScannerContainer.style.display = 'block';            
            
            // Alle anderen Buttons verstecken
            elements.scanButton.style.display = 'none';
            elements.manualCodeBtn.style.display = 'none';
            elements.exceptionBtn.style.display = 'none';
            elements.checkinDivider.style.display = 'none';
            elements.nfcButton.classList.add('scanning');
            elements.nfcButton.innerHTML = '<span class="icon">⏹️</span><span>NFC-Scan beenden</span>';
            elements.nfcButton.style.background = '#e74c3c';                        
            isNFCScanning = true;

            break;
    }
}

// ========================================
// QR SCANNER
// ========================================
async function toggleScanner() {
    const scannerContainer = document.getElementById('scannerContainer');
    
    if (isScanning) {

        try {
            await html5QrCode.stop();
        }
        catch(error){
            debug.log('Stopp-Error (ignoriert):', error);
        }

        setCheckinUIState(UI_STATE.IDLE);

    } else {

        // Ausserhalb eines sicheren Kontexts (HTTP) gibt es keinen
        // Kamerazugriff — der Versuch scheitert immer. Gleich zur Handeingabe.
        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            showMessage('Kamera hier nicht verfügbar – bitte Code eingeben', 'warning');
            await openManualCodeInput();
            return;
        }

        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode("qr-reader", {
                verbose: false // Zum Debugen aktivieren
            });
        }

        try {
            const config = {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                aspectRatio: 1.0,
                rememberLastUsedCamera: true
            };

            await html5QrCode.start(
                { facingMode: "environment" },
                config,
                onQRScanned,
                (errorMessage) => {
                    const msg = String(errorMessage || "");

                    // Alle „normalen“ Scan-Fehler rausfiltern
                    const isParseError =    msg.includes("QR code parse error") ||                   
                                            msg.includes("No barcode or QR code detected") ||
                                            msg.includes("No MultiFormat Readers were able to detect the code");
                    if (!isParseError) {
                        debug.warn("Scan error:", msg);
                    }
                }
            );

            setCheckinUIState(UI_STATE.QR_SCANNING);
            
        } catch (error) {
            debug.error('Kamera-Fehler:', error);

            // Bei Fehler: Alles zurücksetzen
            setCheckinUIState(UI_STATE.IDLE);
            
            let errorMsg = 'Kamera-Zugriff nicht möglich';
            if (error.name === 'NotAllowedError') {
                errorMsg = 'Kamera-Zugriff wurde verweigert. Bitte Berechtigung in den Browser-Einstellungen erteilen.';
            } else if (error.name === 'NotFoundError') {
                errorMsg = 'Keine Kamera gefunden';
            } else if (error.name === 'NotReadableError') {
                errorMsg = 'Kamera wird bereits von einer anderen App verwendet';
            }

            showMessage(errorMsg, 'error');

            // Ohne Kamera bleibt der Code am Ort ablesbar (OI-83): Frueher
            // endete der Weg hier, weil die Handeingabe nur neben dem
            // laufenden Sucher stand.
            await openManualCodeInput();
        }
    }
}

async function onQRScanned(decodedText) {
    await stopScannerIfRunning();
    
    // Extrahiere TOTP-Code aus QR
    let totpCode = decodedText;
    
    // Format: "CHECKIN:123456" oder nur "123456"
    if (decodedText.startsWith('CHECKIN:')) {
        totpCode = decodedText.substring(8); // Entferne Prefix
    }
    
    // Validiere 6-stellig
    if (!/^\d{6}$/.test(totpCode)) {
        showMessage('Ungültiges Code-Format (6 Ziffern erwartet)', 'error');
        return;
    }
    
    await deliverTotpCode(totpCode, 'QR');
}

// Helper-Funktion zum Stoppen des Scanners
async function stopScannerIfRunning() {
    if (isScanning && html5QrCode) {
        await html5QrCode.stop();

        setCheckinUIState(UI_STATE.IDLE);
    }
}

// ========================================
// MANUAL CODE INPUT
// ========================================
async function openManualCodeInput() {
    // Falls Scanner läuft, erst stoppen
    await stopScannerIfRunning();

    // Der Knopf sagt, was der Code bewirkt — dieselbe Ableitung aus der
    // sichtbaren Ansicht wie in deliverTotpCode()
    let label = 'Einchecken';
    if (isCaptureViewVisible('worktime')) {
        const running = document.getElementById('worktimeRunning');
        label = running && getComputedStyle(running).display !== 'none'
            ? 'Beenden' : 'Starten';
    }
    elements.submitManualCodeBtn.textContent = label;

    elements.manualCodeModal.classList.add('active');
    elements.manualCode.value = '';
    elements.manualCode.focus();
}

function closeManualCodeModal() {
    elements.manualCodeModal.classList.remove('active');
}

async function submitManualCode() {
    const code = elements.manualCode.value.trim();
    closeManualCodeModal();

    if (!/^\d{6}$/.test(code)) {
        showMessage('Bitte 6-stelligen Code eingeben', 'error');
        return;
    }
        
    await deliverTotpCode(code, 'CODE');
}


// ========================================
// NFC READER
// ========================================

async function checkNFCSupport() {    
    if ('NDEFReader' in window) {
        try {
            // Prüfe Permissions
            const permissionStatus = await navigator.permissions.query({ name: "nfc" });
                        
            if (permissionStatus.state === "granted" || permissionStatus.state === "prompt") {
                elements.nfcButton.style.display = 'flex';
                nfcAvailable = true;
                debug.log('✓ NFC wird unterstützt');
            } else {
                debug.log('✗ NFC-Berechtigung verweigert');
            }
        } catch (error) {
            debug.log('✗ NFC-Permission-Check fehlgeschlagen:', error);
            // Zeige Button trotzdem - User kann beim ersten Scan Berechtigung erteilen
            elements.nfcButton.style.display = 'flex';
            nfcAvailable = true;
        }
    } else {
        debug.log('✗ NFC wird von diesem Browser nicht unterstützt');
        elements.nfcButton.style.display = 'none';
    }
}

async function toggleNFCReader() {
    if (isNFCScanning) {
        stopNFCReader();
    } else {
        await startNFCReader();
    }
}

async function startNFCReader() {
    
    // Falls QR-Scanner läuft, erst stoppen
    await stopScannerIfRunning();

    if (!('NDEFReader' in window)) {
        showMessage('NFC wird von diesem Gerät nicht unterstützt', 'error');
        return;
    }
        
    try {
        
        const ndef = new NDEFReader();
        nfcAbortController = new AbortController();
        
        await ndef.scan({ signal: nfcAbortController.signal });

        setCheckinUIState(UI_STATE.NFC_SCANNING);                                   
        
        ndef.addEventListener("reading", ({ message, serialNumber }) => {
            debug.log('NFC-Tag erkannt:', serialNumber);
            onNFCTagRead(message, serialNumber);
        }, { signal: nfcAbortController.signal });
        
        ndef.addEventListener("readingerror", () => {
            showMessage('Fehler beim Lesen des NFC-Tags', 'error');
        }, { signal: nfcAbortController.signal });        
        
        
    } catch (error) {
        debug.error('NFC-Fehler:', error);
        
        if (error.name === 'NotAllowedError') {
            showMessage('NFC-Berechtigung wurde verweigert. Bitte erlaube NFC-Zugriff in den Browser-Einstellungen.', 'error');
        } else if (error.name === 'NotSupportedError') {
            showMessage('NFC wird von diesem Gerät nicht unterstützt', 'error');
        } else {
            showMessage('NFC konnte nicht gestartet werden: ' + error.message, 'error');
        }
        
        stopNFCReader();
    }
}

function stopNFCReader() {    

    if(isNFCScanning)
        setCheckinUIState(UI_STATE.IDLE);

    if (nfcAbortController) {
        nfcAbortController.abort();
        nfcAbortController = null;        
                    
        showMessage('NFC-Scan abgebrochen', 'warning');
    }       
}

async function onNFCTagRead(message, serialNumber) {
    debug.log('NFC-Tag gelesen:', { message, serialNumber });
    
    stopNFCReader();
    
    // Versuche NDEF-Records zu lesen
    let checkinCode = null;
    
    for (const record of message.records) {
        debug.log('NDEF Record:', record.recordType, record);
        
        if (record.recordType === "text") {
            const textDecoder = new TextDecoder(record.encoding || 'utf-8');
            const text = textDecoder.decode(record.data);
            debug.log('Text-Record:', text);
            
            // Prüfe ob es ein CHECKIN-Code ist
            if (text.startsWith('CHECKIN:')) {
                checkinCode = text;
                break;
            }
        } else if (record.recordType === "url") {
            const textDecoder = new TextDecoder();
            const url = textDecoder.decode(record.data);
            debug.log('URL-Record:', url);
            
            // Extrahiere Code aus URL (z.B. https://example.com/checkin?code=CHECKIN:123456)
            const match = url.match(/CHECKIN:\d{6}/);
            if (match) {
                checkinCode = match[0];
                break;
            }
        }
    }
    
    if (checkinCode) {
        await deliverTotpCode(checkinCod, 'NFC');
    } 
}

// ========================================
// EXCEPTION
// ========================================

async function loadAppointments() {
    try {
        const result = await apiCall('appointments','GET',null, {member_id:userData.member_id});

        if (!result.success) {
            throw new Error(result.error);
        }
        appointments = result.data;
        
        const today = new Date();
        today.setHours(0, 0, 0, 0);
            
        // Letzte 3 Tage bis jetzt. Ein Zeitantrag behauptet eine Ankunft, die
        // schon war -- angeboten wird deshalb nur, wessen Check-in-Fenster
        // begonnen hat (OI-82). Bis dahin standen hier auch alle kuenftigen
        // Termine; der Server weist sie inzwischen ab.
        const threeDaysAgo = new Date(today);
        threeDaysAgo.setDate(today.getDate() - 3);

        const parsedTolerance = parseInt(clientSettings.checkin_tolerance_hours, 10);
        const toleranceMs = (Number.isNaN(parsedTolerance) ? 2 : parsedTolerance) * 60 * 60 * 1000;
        const now = Date.now();

        const relevantAppointments = appointments.filter(a => {
            const aptDate = new Date(a.date);
            aptDate.setHours(0, 0, 0, 0);
            const windowStart = new Date(`${a.date}T${a.start_time}`).getTime() - toleranceMs;
            return aptDate >= threeDaysAgo && windowStart <= now;
        });
        
        elements.exceptionAppointment.innerHTML = '<option value="">Bitte wählen...</option>';
        
        relevantAppointments.forEach(apt => {
            const option = document.createElement('option');
            option.value = apt.appointment_id;
            option.textContent = `${apt.title} (${apt.date} ${apt.start_time})`;
            // Datum und Startzeit am Eintrag: Daraus ergibt sich das Fenster
            // fuer die Ankunftszeit, ohne die Terminliste erneut zu befragen.
            option.dataset.date = apt.date;
            option.dataset.startTime = apt.start_time;
            elements.exceptionAppointment.appendChild(option);
        });
    } catch (error) {
        debug.error('Fehler beim Laden der Termine:', error);
    }
}

async function openExceptionModal() {
    // Falls Scanner läuft, erst stoppen
    await stopScannerIfRunning();

    await loadAppointments();
    elements.exceptionModal.classList.add('active');
    elements.exceptionReason.value = '';
    updateExceptionArrivalBounds();
}

/** Zeitstempel im Format eines datetime-local-Feldes, in Ortszeit. */
function toDatetimeLocalValue(date) {
    const pad = (n) => String(n).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
         + `T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

/**
 * Grenzt die Ankunftszeit auf das Fenster des gewählten Termins ein.
 *
 * Dasselbe Fenster wie beim Check-in, symmetrisch um die Startzeit — der
 * Server prüft es ebenso, hier geht es nur darum, dem Mitglied eine
 * Fehlermeldung zu ersparen.
 *
 * Vorbelegt wird „jetzt", solange das hineinpasst, sonst der Terminbeginn: Wer
 * den Antrag erst am nächsten Tag stellt, meinte nicht „jetzt". Bis 1.5.0 wurde
 * ungefragt der Zeitpunkt der Antragstellung eingetragen.
 */
function updateExceptionArrivalBounds() {
    const select = elements.exceptionAppointment;
    const input  = elements.exceptionArrivalTime;
    const hint   = elements.exceptionArrivalHint;

    const option = select.selectedOptions[0];

    if (!option || !option.dataset.date) {
        input.value = '';
        input.removeAttribute('min');
        input.removeAttribute('max');
        hint.textContent = 'Zuerst einen Termin wählen.';
        return;
    }

    const parsedTolerance = parseInt(clientSettings.checkin_tolerance_hours, 10);
    const toleranceHours  = Number.isNaN(parsedTolerance) ? 2 : parsedTolerance;
    const toleranceMs     = toleranceHours * 60 * 60 * 1000;

    const start = new Date(`${option.dataset.date}T${option.dataset.startTime}`);
    const now   = new Date();
    const min   = new Date(start.getTime() - toleranceMs);
    // Nie nach jetzt: Beantragt wird eine Ankunft, die schon war (OI-82)
    const max   = new Date(Math.min(start.getTime() + toleranceMs, now.getTime()));

    input.min = toDatetimeLocalValue(min);
    input.max = toDatetimeLocalValue(max);

    input.value = toDatetimeLocalValue(now >= min && now <= max ? now
        : (start <= now ? start : now));

    const uhrzeit = (d) => d.toLocaleTimeString('de-DE', { hour: '2-digit', minute: '2-digit' });
    hint.textContent = `Möglich zwischen ${uhrzeit(min)} und ${uhrzeit(max)} Uhr.`;
}

function closeExceptionModal() {
    elements.exceptionModal.classList.remove('active');
}

async function submitException() {
    const appointmentId = elements.exceptionAppointment.value;
    const reason = elements.exceptionReason.value.trim();
    
    if (!appointmentId) {
        closeExceptionModal();
        showMessage('Bitte Termin auswählen', 'error');
        return;
    }
    
    if (!reason) {
        closeExceptionModal();
        showMessage('Bitte Begründung angeben', 'error');
        return;
    }

    // Prüfe ob member_id vorhanden
    if (!userData || !userData.member_id) {
        showMessage('Kein Mitglied verknüpft. Bitte Administrator kontaktieren.', 'error');
        return;
    }
    
    // Die angegebene Ankunftszeit, nicht der Zeitpunkt des Antrags. Bis 1.5.0
    // stand hier new Date() — wer erst eine halbe Stunde nach dem gescheiterten
    // Stempeln daran dachte, beantragte damit eine halbe Stunde Verspätung.
    const arrivalInput = elements.exceptionArrivalTime.value;

    if (!arrivalInput) {
        closeExceptionModal();
        showMessage('Bitte angeben, wann du da warst', 'error');
        return;
    }

    try {
        const arrivalTime = arrivalInput.replace('T', ' ') + ':00';

        const result = await apiCall('exceptions', 'POST', {
            member_id: userData.member_id,
            appointment_id: parseInt(appointmentId),
            exception_type: 'time_correction',
            reason: reason,
            requested_arrival_time: arrivalTime       
        });

        if (!result.success) {
            throw new Error(result.error);
        }
        const data = result.data;

        if (data) {
            showMessage('✓ Antrag erfolgreich gestellt (wartet auf Genehmigung)', 'warning');

            closeExceptionModal();
            // Der Antrag ist selbst ein offener Punkt (FI-17); der Knopf dafuer
            // sitzt im Erfassen-Tab, in dem der Block schon steht.
            loadOpenItems();
        }
    } catch (error) {
        closeExceptionModal();
        showMessage(error.message || 'Fehler beim Erstellen des Antrags', 'error');
    }
}

// ========================================
// UI HELPERS
// ========================================
function showScreen(screenName) {
    const screens = {
        start: document.getElementById('startScreen'),
        login: elements.loginScreen,
        main:  elements.mainScreen,
        snapshot: document.getElementById('snapshotScreen')
    };

    Object.values(screens).forEach(screen => screen?.classList.remove('active'));
    screens[screenName]?.classList.add('active');
}

/**
 * Text der Ladeanzeige; bei einem Fehler zusaetzlich "Erneut versuchen" und
 * "Mit anderem Konto anmelden". blocked: Ein neuer Versuch hilft nie, es
 * bleibt nur "Zurueck zum Login".
 */
function showStartStatus(text, failed, blocked = false) {
    const status = document.getElementById('startStatus');
    const retry  = document.getElementById('startRetryBtn');
    const change = document.getElementById('startSwitchBtn');

    // Das Angebot gilt nur fuer "Server nicht erreichbar" -- offerSnapshot()
    // blendet es dort ein, jeder andere Status nimmt es zurueck.
    const snapshotBtn = document.getElementById('startSnapshotBtn');
    if (snapshotBtn) snapshotBtn.hidden = true;

    if (status) status.textContent = text;
    if (retry) retry.hidden = !failed || blocked;
    if (change) {
        change.hidden = !failed;
        change.textContent = blocked ? 'Zurück zum Login' : 'Mit anderem Konto anmelden';
        change.classList.toggle('secondary', !blocked);
        change.classList.toggle('btn-login', blocked);
    }
}

/** Knopf "Letzten Stand ansehen", wenn ein Schnappschuss da ist (OI-43, Stufe 2). */
function offerSnapshot() {
    const btn = document.getElementById('startSnapshotBtn');
    const snap = readSnapshot();
    if (!btn || !snapshotHasContent(snap)) return;
    btn.textContent = `Letzten Stand ansehen (${snapshotStamp(snap.saved_at)})`;
    btn.hidden = false;
}

function openSnapshotView() {
    const snap = readSnapshot();
    if (!snap) {
        showStartStatus('Kein letzter Stand vorhanden.', true);
        return;
    }
    try {
        renderSnapshotView(document.getElementById('snapshotContent'),
            document.getElementById('snapshotStamp'), snap, new Date());
    } catch (error) {
        // Beschaedigter Schnappschuss: verwerfen, sonst bote der Knopf ihn immer wieder an.
        debug.error('Letzter Stand nicht darstellbar:', error);
        clearSnapshot();
        showStartStatus('Kein letzter Stand vorhanden.', true);
        return;
    }
    showScreen('snapshot');
}

/**
 * Ausweg von der Ladeanzeige: gespeicherten Zugang verwerfen und die
 * Anmeldemaske zeigen. Fuer den Fall, dass der Server fuer diesen Token
 * dauerhaft scheitert (etwa 500) -- "Erneut versuchen" hilft dann nie.
 */
function switchAccount() {
    forgetSavedLogin();
    apiToken = null;
    showScreen('login');
}

function showError(message) {
    elements.loginError.textContent = message;
    elements.loginError.classList.add('active');
}

function showMessage(text, type) {
    elements.statusMessage.textContent = text;
    elements.statusMessage.className = `status-message ${type}`;

    setTimeout(() => {
        elements.statusMessage.className = 'status-message';
    }, 5000);
}

function showOfflineIndicator() {
    elements.offlineIndicator.classList.add('active');
    setTimeout(() => {
        elements.offlineIndicator.classList.remove('active');
    }, 3000);
}

// Wie lange eine Ablehnung als "offener Punkt" gilt -- dasselbe Fenster wie
// serverseitig OPEN_ITEMS_REJECTED_DAYS und der Filter fuer abgelehnte
// Antraege weiter unten.
const OPEN_HISTORY_REJECTED_DAYS = 14;

/**
 * Ist der Verlaufseintrag ein "offener Punkt" im Sinn von FI-17 (wartender
 * Antrag, eingereichte Sitzung mit Ende, oder eine erst kuerzlich entschiedene
 * Ablehnung)? Solche Eintraege bleiben in der Historie immer sichtbar, auch
 * wenn schon 20 neuere Eintraege existieren -- sonst liefe der Sprung aus dem
 * Block "Offene Punkte" (loadOpenItems) ins Leere. records zaehlen nie als
 * offener Punkt, die Anwesenheit selbst ist keine Entscheidung, auf die man
 * wartet.
 */
function isOpenHistoryEntry(entry) {
    const d = entry.data;
    const decidedRecently = (approvedAt) => {
        if (!approvedAt) return false;
        const grenze = Date.now() - OPEN_HISTORY_REJECTED_DAYS * 24 * 60 * 60 * 1000;
        return new Date(String(approvedAt).replace(' ', 'T')).getTime() >= grenze;
    };
    if (entry.type === 'exception') {
        return d.status === 'pending' || (d.status === 'rejected' && decidedRecently(d.approved_at));
    }
    if (entry.type === 'session') {
        return (d.status === 'submitted' && !!d.end_time)
            || (d.status === 'rejected' && decidedRecently(d.approved_at));
    }
    return false;
}

// Lädt History beim Login
async function loadHistory() {
    // Mitglied und Sitzung merken: Wechselt das Konto, waehrend Abrufe laufen,
    // darf der Verlauf weder angezeigt noch unter dem neuen Mitglied
    // gespeichert werden (OI-43).
    const generation = sessionGeneration;
    const memberId = userData?.member_id;
    if (!memberId) return;

    try {
        // Die Farben haengen an den Terminarten aus Stufe 3 des Starts (OI-121).
        if (appointmentTypesLoad) {
            await appointmentTypesLoad;
            if (generation !== sessionGeneration) return;
        }

        // Anwesenheiten und Antraege nur mit eingeschalteter Anwesenheit
        // (OI-62, Etappe 2) -- sonst antwortet der Server 403.
        let records = [];
        let exceptions = [];
        if (pwaFeatureOn('attendance')) {
            // Lade letzte 10 Records
            let result = await apiCall('records','GET',null,{ member_id: memberId });
            if (generation !== sessionGeneration) return;
            if (!result.success) {
                throw new Error(result.error);
            }
            records = result.data;
        
            // Lade offene Exceptions
            result = await apiCall('exceptions', 'GET', null, { member_id: memberId,status: 'pending' });
            if (generation !== sessionGeneration) return;
             if (!result.success) {
                throw new Error(result.error);
            }

            exceptions = result.data;

            // Abgelehnte Antraege der letzten 14 Tage dazu (FI-17): Die Uebersicht
            // „Offene Punkte" springt hierher, und ohne sie liefe der Sprung ins
            // Leere. Dasselbe Fenster wie serverseitig OPEN_ITEMS_REJECTED_DAYS.
            const rejected = await apiCall('exceptions', 'GET', null, {
                member_id: memberId, status: 'rejected'
            });
            if (generation !== sessionGeneration) return;
            if (rejected.success && Array.isArray(rejected.data)) {
                const grenze = Date.now() - 14 * 24 * 60 * 60 * 1000;
                exceptions = exceptions.concat(rejected.data.filter(e =>
                    e.approved_at && new Date(String(e.approved_at).replace(' ', 'T')).getTime() >= grenze));
            }
        }

        // Arbeitszeiten nur abrufen, wenn das Mitglied ueberhaupt welche
        // erfassen darf — sonst antwortet die Ressource mit 404 und der
        // Abruf waere verschenkt.
        //
        // member_id muss mit: Ohne die Eingrenzung liefert die Ressource einem
        // Admin oder Manager die Sitzungen ALLER Mitglieder — im Dashboard so
        // gewollt, hier falsch. Der Verlauf ist die persoenliche Zeitachse
        // dieses Mitglieds, genau wie records und exceptions darueber.
        let sessions = [];
        if (worktimeActivities.length > 0) {
            const ws = await apiCall('work_sessions', 'GET', null, {
                member_id: memberId
            });
            if (generation !== sessionGeneration) return;
            if (ws.success && Array.isArray(ws.data)) {
                sessions = ws.data;
            }
        }

        // Die neuesten 10 plus offene Sitzungen dahinter (FI-17: eingereicht
        // mit Ende oder frisch abgelehnt). Ohne das faende eine seit Wochen
        // wartende Sitzung gar nicht erst den Weg in "combined" und koennte
        // durch die Pin-Regel unten auch nicht mehr gerettet werden.
        const topSessions = sessions.slice(0, 10);
        const pinnedSessions = sessions.slice(10)
            .filter(s => isOpenHistoryEntry({ type: 'session', data: s }));
        const sessionsToShow = [...topSessions, ...pinnedSessions];

        // Kombiniere und sortiere nach Datum (neueste zuerst)
        const combined = [
            ...records.slice(0, 10).map(r => ({
                type: 'record',
                data: r,
                // Ohne Ankunftszeit das Termindatum: new Date(null) ergaebe
                // ein ungueltiges Datum, und der Eintrag rutschte beim
                // Sortieren an eine zufaellige Stelle.
                timestamp: new Date(r.arrival_time ?? (r.date ? r.date + 'T00:00:00' : 0))
            })),
            ...exceptions.map(e => ({
                type: 'exception',
                data: e,
                // Abgelehnte Antraege nach dem Entscheidungsdatum einsortieren,
                // nicht nach der Erstellung: sonst faende eine frische Ablehnung
                // eines laengst gestellten Antrags keinen Platz unter den
                // letzten 20 Eintraegen. created_at bleibt wie bisher geparst.
                timestamp: e.status === 'rejected' && e.approved_at
                    ? new Date(String(e.approved_at).replace(' ', 'T'))
                    : new Date(e.created_at)
            })),
            ...sessionsToShow.map(s => ({
                type: 'session',
                data: s,
                // Der Beginn, nicht das Ende: eine laufende Sitzung hat noch
                // kein Ende und faende sonst keinen Platz in der Zeitachse.
                timestamp: new Date(String(s.start_time).replace(' ', 'T'))
            }))
        ];

        combined.sort((a, b) => b.timestamp - a.timestamp);

        // Debug
        debug.log("Loading History", combined);

        // Zeige die letzten 20 Eintraege, dazu jeden offenen Eintrag (FI-17)
        // dahinter -- sonst liefe der Sprung aus dem Block "Offene Punkte"
        // ins Leere, nur weil der Antrag schon etwas laenger wartet. Die
        // Gesamtreihenfolge bleibt nach Zeitstempel.
        const top20 = combined.slice(0, 20);
        const pinnedBeyond = combined.slice(20).filter(isOpenHistoryEntry);
        const toRender = pinnedBeyond.length === 0
            ? top20
            : [...top20, ...pinnedBeyond].sort((a, b) => b.timestamp - a.timestamp);

        renderHistory(toRender);
        // Gelesen wird die angezeigte Liste: dieselben Beschriftungen wie im Tab.
        saveSnapshotPart('history', historyFromList(elements.historyList),
            memberId, snapshotHeader());
        
    } catch (error) {
        debug.error('Fehler beim Laden der History:', error);
        elements.historyList.innerHTML = '<div class="history-empty">Fehler beim Laden der Historie</div>';
    }
}

// Rendert History-Liste
/**
 * Gemeinsamer Aufbau aller Verlaufseintraege (seit 1.12.0), angelehnt an die
 * Karten im Tab „Termine“: Kopf mit Titel links und Zeitpunkt rechts, darunter
 * Terminart oder Dauer links und ein Status-Chip rechts. Der farbige Rand
 * traegt die Terminfarbe bzw. die Farbe der Taetigkeit -- dieselbe Bedeutung
 * wie im Nachbartab. Der Status steht allein im Chip.
 *
 * Maskiert wird hier, nicht beim Aufrufer: title, when, meta und chip.text
 * sind Klartext. Nur extraHtml und actionHtml sind fertiges Markup.
 *
 * @param {object} p
 * @param {string} p.icon       Art des Eintrags (📍 📋 ⏱️ 🆕)
 * @param {string} p.title
 * @param {string} p.when       Zeitpunkt, bereits formatiert
 * @param {?string} p.color     Randfarbe aus der Datenbank, wird geprueft
 * @param {?string} p.metaDotColor Farbpunkt vor meta, wird geprueft
 * @param {string} p.meta       Terminart oder Dauer, darf leer sein
 * @param {?{cls: string, text: string}} p.chip Status; cls ist ein response-chip--*-Suffix
 * @param {string} [p.extraHtml]
 * @param {string} [p.actionHtml]
 */
function historyCardHtml(p) {
    // Punkt nur mit Namen daneben -- ohne Terminart stuende er allein da
    const dot = p.metaDotColor && p.meta ? activityDot(p.metaDotColor) : '';
    const chip = p.chip
        ? `<span class="response-chip response-chip--${p.chip.cls}">${escapeHtml(p.chip.text)}</span>` : '';

    // Status unten links, Aktion unten rechts in derselben Zeile -- rechts
    // uebereinander gestapelt wirkten beide wie ein Knopf (Nutzer-Vorgabe).
    // Die Zeile mit Terminart oder Dauer entfaellt, wenn sie leer waere.
    const meta = p.meta
        ? `<div class="history-meta">${dot}${escapeHtml(p.meta || '')}</div>` : '';
    const foot = chip || p.actionHtml
        ? `<div class="history-foot">${chip}${p.actionHtml ? `<span class="history-actions">${p.actionHtml}</span>` : ''}</div>`
        : '';

    return `
        <div class="history-head">
            <span class="history-title">${p.icon} ${escapeHtml(p.title)}</span>
            <span class="history-when">${escapeHtml(p.when)}</span>
        </div>
        ${meta}
        ${p.extraHtml || ''}
        ${foot}`;
}

/** Legt einen Verlaufseintrag an; die Randfarbe nur als Hexwert. */
function historyItem(color) {
    const item = document.createElement('div');
    item.className = 'history-item';
    item.style.borderLeftColor = safeHexColor(color);
    return item;
}

/**
 * Terminart unter dem Titel -- nur, wenn sie etwas hinzufuegt. „Gesamtprobe“
 * unter „Gesamtprobe“ ist dieselbe Zeile zweimal.
 */
function historyTypeMeta(title, typeName) {
    if (!typeName) return '';
    return String(typeName).trim().toLowerCase() === String(title || '').trim().toLowerCase()
        ? '' : typeName;
}

/** Zeitpunkt aus 'YYYY-MM-DD HH:MM:SS' im Format der Terminkarten. */
function historyWhen(mysqlDateTime, fallbackDate = null) {
    if (mysqlDateTime) {
        const [datum, zeit] = String(mysqlDateTime).split(' ');
        return formatResponseCardHead(datum, zeit || '', null);
    }
    if (fallbackDate) {
        // Ohne Uhrzeit (seit 1.5.0 moeglich): nur Wochentag und Datum
        return formatResponseCardHead(fallbackDate, '', null).replace(/ · $/, '');
    }
    return '';
}

function renderHistory(items) {
    elements.historyList.innerHTML = '';
    
    if (items.length === 0) {
        elements.historyList.innerHTML = '<div class="history-empty">Noch keine Aktivitäten</div>';
        return;
    }
    
    items.forEach(item => {
        if (item.type === 'record') {
            addRecordToHistory(item.data);
        } else if (item.type === 'session') {
            addWorkSessionToHistory(item.data);
        } else {
            addExceptionToHistory(item.data);
        }
    });
}

/**
 * Fuegt eine Arbeitszeitsitzung in die Zeitachse ein.
 *
 * Zweiter Nutzen neben der Uebersicht: Eine vergessene laufende Sitzung wird
 * hier sichtbar, auch wenn niemand die Arbeitszeit-Ansicht oeffnet.
 */
/**
 * Minuten als „3:45 h" — die Form, in der Vereine ueber Stunden sprechen.
 *
 * Dieselbe Regel wie formatMinutes() in public/js/modules/worktime.js. Die
 * PWA ist ein eigenstaendiges Skript ohne Zugriff auf dessen Module, deshalb
 * steht sie hier ein zweites Mal. Weichen die beiden je voneinander ab, zeigen
 * Dashboard und PWA fuer denselben Bestand verschiedene Stunden.
 */
function formatMinutes(minutes) {
    const m = parseInt(minutes, 10) || 0;
    const h = Math.floor(m / 60);
    return `${h}:${String(m % 60).padStart(2, '0')} h`;
}

/**
 * Fussnote unter der Jahressumme.
 *
 * Sie erklaert die Luecke zwischen dem, was das Mitglied erfasst hat, und dem,
 * was zaehlt: In die Summe gehen nur bestaetigte Sitzungen ein. Ohne diesen
 * Hinweis liest sich eine „0:00 h" nach einem frischen Nachtrag als Fehler.
 *
 * Leerer String heisst: keine Fussnote. Eine Zeile „nichts offen" waere
 * Rauschen fuer den Normalfall.
 */
function worktimeStatsNote(pendingMinutes, pendingCount, rejectedCount) {
    const teile = [];

    if (pendingCount > 0) {
        // Dativ nach „aus": im Plural „Eintraegen", im Singular „Eintrag".
        const eintraege = pendingCount === 1 ? '1 Eintrag' : `${pendingCount} Einträgen`;
        const verb      = pendingCount === 1 ? 'wartet' : 'warten';
        teile.push(`${formatMinutes(pendingMinutes)} aus ${eintraege} ${verb} auf Freigabe`);
    }

    if (rejectedCount > 0) {
        teile.push(rejectedCount === 1
            ? '1 Eintrag abgelehnt'
            : `${rejectedCount} Einträge abgelehnt`);
    }

    return teile.join(' · ');
}

/**
 * Farbe einer Taetigkeitsart aus der bereits geladenen Liste.
 *
 * Der worktime-Block der Statistik liefert im by_activity keine Farbe mit;
 * sie steht in worktimeActivities. Faellt die Taetigkeit dort heraus — etwa
 * weil das Mitglied die Gruppe inzwischen verlassen hat —, greift der
 * Standardton von activityDot().
 */
function activityColor(activityId) {
    const treffer = worktimeActivities.find(
        a => String(a.activity_id) === String(activityId));

    return treffer ? treffer.color : null;
}

/**
 * Farbpunkt einer Taetigkeitsart — dieselbe Auszeichnung wie im Dashboard,
 * damit dieselbe Tätigkeit in beiden Oberflaechen gleich aussieht.
 */
function activityDot(color) {
    return `<span class="activity-dot" style="background: ${safeHexColor(color || '#1F5FBF')}"></span>`;
}

function addWorkSessionToHistory(session) {
    const laeuft = !session.end_time;
    const item = historyItem(session.color);

    const dauer = laeuft
        ? ''
        : formatMinutes(session.duration_minutes)
          + ((parseInt(session.break_minutes, 10) || 0) > 0
             ? ` · ${session.break_minutes} Min. Pause` : '');

    // Solange die Sitzung laeuft, sagt der Freigabestatus nichts: sie ist noch
    // nicht abgeschlossen. „läuft" allein ist die ehrlichere Auskunft.
    const chip = laeuft
        ? { cls: 'open', text: '⏱️ läuft' }
        : ({
            confirmed: { cls: 'yes',   text: '✓ bestätigt' },
            submitted: { cls: 'maybe', text: '⏳ wartet auf Freigabe' },
            rejected:  { cls: 'no',    text: '✗ abgelehnt' }
          }[session.status] || { cls: 'muted', text: translateWorkSessionStatus(session.status) });

    const note = session.note
        ? `<div class="history-note">${escapeHtml(session.note)}</div>` : '';

    // Nur beendete Sitzungen: Eine laufende wird gestoppt, nicht korrigiert.
    // Die Eigentuemerfrage stellt sich nicht — der Verlauf holt work_sessions
    // mit dem eigenen member_id und zeigt ausschliesslich eigene Sitzungen.
    const korrigieren = laeuft
        ? ''
        : `<button class="history-correct-btn"
                   data-action="correct-work-session" data-session-id="${Number(session.session_id)}">✎ Korrigieren</button>`;

    worktimeHistorySessions[session.session_id] = session;

    item.innerHTML = historyCardHtml({
        icon: '⏱️',
        title: session.activity_name || 'Tätigkeit',
        when: historyWhen(session.start_time),
        meta: dauer,
        chip,
        extraHtml: note,
        actionHtml: korrigieren
    });

    elements.historyList.appendChild(item);
}

// ========================================
// ARBEITSZEIT KORRIGIEREN UND NACHTRAGEN
// ========================================

/** Datenbankzeit „2026-09-01 08:00:00" → Feldwert „2026-09-01T08:00". */
function toDateTimeLocal(value) {
    return String(value || '').replace(' ', 'T').substring(0, 16);
}

/** Feldwert „2026-09-01T08:00" → „2026-09-01 08:00" fuer den Server. */
function fromDateTimeLocal(value) {
    return String(value || '').replace('T', ' ');
}

/**
 * Fuellt die Taetigkeitsauswahl des Modals.
 *
 * Eine Sitzung kann zu einer Taetigkeit gehoeren, die das Mitglied heute nicht
 * mehr waehlen darf — etwa nach einem Gruppenwechsel. Fehlt sie in der Liste,
 * wird sie ergaenzt: Sonst spraenge die Auswahl still auf eine fremde
 * Taetigkeit, und das Speichern schriebe eine falsche.
 */
function fillWorkSessionActivities(session) {
    const select = document.getElementById('workSessionActivity');
    if (!select) return;

    const liste = worktimeActivities.slice();

    if (session && session.activity_id
        && !liste.some(a => String(a.activity_id) === String(session.activity_id))) {
        liste.unshift({
            activity_id:   session.activity_id,
            activity_name: session.activity_name || 'Tätigkeit'
        });
    }

    select.innerHTML = liste
        .map(a => `<option value="${a.activity_id}">${escapeHtml(a.activity_name)}</option>`)
        .join('');

    if (session && session.activity_id) {
        select.value = String(session.activity_id);
    }
}

// Der Termin, der der gerade bearbeiteten Sitzung beim Oeffnen des Modals
// zugeordnet war (null bei einem Nachtrag ohne Termin oder einem neuen
// Eintrag). Getrennt von der Sitzung selbst gehalten, weil der
// Taetigkeitswechsel fillWorkSessionAppointments() erneut aufruft, dabei aber
// kein session-Objekt mehr zur Hand hat — siehe dort.
let workSessionAssignedAppointment = null;

/**
 * Fuellt die Terminauswahl des Modals passend zur gewaehlten Taetigkeit.
 *
 * Der urspruenglich zugeordnete Termin (workSessionAssignedAppointment) bleibt
 * waehlbar, solange er die aktuelle bzw. vorherige Auswahl ist — auch wenn er
 * ausserhalb des Fensters liegt ODER nicht zu den Terminarten der gewaehlten
 * Taetigkeit passt. Zuvor galt das nur beim OEFFNEN des Modals: Der
 * Taetigkeitswechsel rief diese Funktion ohne session-Objekt auf, die
 * Ergaenzung blieb dabei aus, und eine Sitzung mit einem Termin ausserhalb des
 * Fensters verlor ihn beim Hin- und Herschalten der Taetigkeit lautlos —
 * Speichern loeste dann eine Zuordnung, die niemand loesen wollte.
 *
 * Die Terminart-Eingrenzung bleibt dabei bewusst ein Vorschlag, keine Regel:
 * workSessionUpdate() (private/handlers/work_sessions.php) prueft beim
 * Speichern nur, ob appointment_id ueberhaupt existiert, nicht ob sie zur
 * Taetigkeit passt. Eine leere Auswahl waere der schlechtere Fehler als eine
 * Terminart-fremde Option in der Liste.
 *
 * Wechselt das Mitglied die Auswahl auf einen ANDEREN Termin oder auf „kein
 * Termin", ist das ein bewusster Schritt — genau dann weicht previous vom
 * urspruenglich zugeordneten Termin ab, und diese Funktion draengt sich nicht
 * mehr auf.
 */
function fillWorkSessionAppointments(previous = '') {
    const select = document.getElementById('workSessionAppointment');
    if (!select) return;

    const options = worktimeAppointmentsFor(document.getElementById('workSessionActivity')?.value);

    if (workSessionAssignedAppointment
        && String(workSessionAssignedAppointment.appointment_id) === String(previous)
        && !options.some(a => String(a.appointment_id) === String(previous))) {
        options.unshift({
            appointment_id: workSessionAssignedAppointment.appointment_id,
            title:          workSessionAssignedAppointment.title,
            date:           workSessionAssignedAppointment.date,
            start_time:     ''
        });
    }

    select.innerHTML = worktimeAppointmentOptionsHtml(options);

    if (previous && options.some(a => String(a.appointment_id) === String(previous))) {
        select.value = String(previous);
    }
}

/**
 * Oeffnet das Modal.
 *
 * Ohne sessionId ist es ein Nachtrag (POST), mit sessionId eine Korrektur
 * (PUT). Die Werte kommen aus dem bereits geladenen Verlauf — ein zweiter
 * Abruf waere verschenkt.
 */
function openWorkSessionModal(sessionId = null) {
    const modal = document.getElementById('workSessionModal');
    if (!modal) return;

    const session = sessionId ? worktimeHistorySessions[sessionId] : null;

    if (sessionId && !session) {
        showMessage('Der Eintrag ist nicht mehr geladen. Bitte den Verlauf neu öffnen.', 'error');
        return;
    }

    document.getElementById('workSessionId').value = sessionId || '';
    document.getElementById('workSessionModalTitle').textContent =
        session ? 'Zeit korrigieren' : 'Zeit nachtragen';

    fillWorkSessionActivities(session);

    document.getElementById('workSessionStart').value =
        session ? toDateTimeLocal(session.start_time) : '';
    document.getElementById('workSessionEnd').value =
        session ? toDateTimeLocal(session.end_time) : '';
    document.getElementById('workSessionBreak').value =
        session ? (parseInt(session.break_minutes, 10) || 0) : 0;
    document.getElementById('workSessionNote').value = session ? (session.note || '') : '';

    workSessionAssignedAppointment = (session && session.appointment_id)
        ? {
              appointment_id: session.appointment_id,
              title:          session.appointment_title || 'Termin',
              date:           session.appointment_date || ''
          }
        : null;

    fillWorkSessionAppointments(session ? session.appointment_id : '');

    // Der Hinweis nennt die Folge vor dem Speichern, nicht danach. Der Zusatz
    // zum Ortsnachweis nur, wenn es einen zu verlieren gibt.
    const hatNachweis = !!(session
        && (session.start_location_name || session.end_location_name));

    document.getElementById('workSessionHint').textContent = hatNachweis
        ? 'Die Änderung geht erneut in die Freigabe. Wird Beginn oder Ende geändert, '
          + 'entfällt der Ortsnachweis dieser Zeit.'
        : 'Erfasste Zeiten gelten erst nach Freigabe durch einen Manager.';

    showWorkSessionErrors([]);
    modal.classList.add('active');
}

function closeWorkSessionModal() {
    const modal = document.getElementById('workSessionModal');
    if (modal) modal.classList.remove('active');
}

/** Zeigt die Meldungen des Servers; eine leere Liste blendet den Kasten aus. */
function showWorkSessionErrors(messages) {
    showFormErrors('workSessionErrors', messages);
}

/**
 * Fehlerkasten innerhalb eines Dialogs. Ein Toast ueber showMessage() waere
 * dort unsichtbar: Die Statuszeile liegt unter dem Overlay des offenen
 * Dialogs. Eine leere Liste blendet den Kasten aus.
 */
function showFormErrors(boxId, messages) {
    const box = document.getElementById(boxId);
    if (!box) return;

    if (!messages || messages.length === 0) {
        box.hidden = true;
        box.innerHTML = '';
        return;
    }

    box.hidden = false;
    box.innerHTML = '<ul>'
        + messages.map(m => `<li>${escapeHtml(m)}</li>`).join('')
        + '</ul>';
}

/**
 * Speichert Nachtrag oder Korrektur.
 *
 * Der Server ist die pruefende Instanz: Ende vor Beginn, Zeiten in der
 * Zukunft, zu lange Pause und die Notizpflicht entscheidet er, nicht dieses
 * Formular. Seine Meldungen stehen in errors[] und werden gezeigt — „Validation
 * failed" allein waere fuer ein Mitglied wertlos.
 */
async function saveWorkSession() {
    const knopf = document.getElementById('saveWorkSessionBtn');
    const id     = document.getElementById('workSessionId').value;
    const termin = document.getElementById('workSessionAppointment').value;

    const body = {
        activity_id:    parseInt(document.getElementById('workSessionActivity').value, 10),
        start_time:     fromDateTimeLocal(document.getElementById('workSessionStart').value),
        end_time:       fromDateTimeLocal(document.getElementById('workSessionEnd').value),
        break_minutes:  parseInt(document.getElementById('workSessionBreak').value, 10) || 0,
        note:           document.getElementById('workSessionNote').value.trim()
    };

    // Leer heisst hier bewusst „Zuordnung loesen": Das Formular zeigt den
    // aktuellen Stand, also ist die fehlende Auswahl eine Aussage. Ohne
    // Terminplanung (OI-62, Etappe 2) bleibt das Feld weg, die bestehende
    // Zuordnung bleibt stehen.
    if (pwaFeatureOn('appointments')) {
        body.appointment_id = termin ? parseInt(termin, 10) : null;
    }

    // Zwei schnelle Tipser wuerden beim Nachtrag zwei Sitzungen anlegen — der
    // Nachtrag hat keine id, also faende der zweite Aufruf nichts vor, was er
    // aendern koennte. Dasselbe Muster wie bei der Anwesenheitsliste.
    if (knopf) knopf.disabled = true;

    try {
        const result = id
            ? await apiCall('work_sessions', 'PUT', body, { id: id })
            : await apiCall('work_sessions', 'POST', body);

        if (!result.success) {
            const meldungen = Array.isArray(result.data?.errors)
                ? result.data.errors
                : [result.error];

            showWorkSessionErrors(meldungen);
            return;
        }

        closeWorkSessionModal();
        showMessage(id ? 'Korrektur gespeichert — wartet auf Freigabe'
                       : 'Zeit nachgetragen — wartet auf Freigabe', 'success');

        await loadHistory();
        await loadWorktimeState();
    } finally {
        if (knopf) knopf.disabled = false;
    }
}

window.openWorkSessionModal = openWorkSessionModal;

// Fügt Record zur History hinzu
function addRecordToHistory(record) {
    const item = historyItem(getTypeColor(record.appointment_type_name));

    // Seit 1.5.0 kann eine Ankunftszeit fehlen — ein Eintrag, den jemand ohne
    // Uhrzeit nachgetragen hat. Dann steht nur das Datum des Termins da.
    const chip = {
        present: { cls: 'yes', text: '✓ anwesend' },
        excused: { cls: 'no',  text: '✗ entschuldigt' }
    }[record.status] || { cls: 'muted', text: translateStatus(record.status) };

    item.innerHTML = historyCardHtml({
        icon: '📍',
        title: record.title,
        when: historyWhen(record.arrival_time, record.date),
        meta: historyTypeMeta(record.title, record.appointment_type_name),
        metaDotColor: record.appointment_type_name ? getTypeColor(record.appointment_type_name) : null,
        chip
    });

    elements.historyList.appendChild(item);
}

/**
 * Wie ein Antrag im Verlauf beschriftet wird.
 *
 * „Zeitkorrektur" meinte hier die Ankunftszeit. In derselben Liste stehen
 * inzwischen Arbeitszeit-Eintraege, die ebenfalls auf Freigabe warten — das
 * Wort war dort mit einer Korrektur der Arbeitszeit zu verwechseln.
 * „Entschuldigung" bleibt: Das Wort ist eindeutig.
 *
 * Der Satz wird gebaut statt zusammengesetzt: FREIGABE_STATUS liefert
 * „Wartet auf Freigabe" mit grossem W, ein Anhaengen ergaebe „Antrag Wartet
 * auf Freigabe".
 */
function exceptionHistoryLabel(exception) {
    const wort = exception.exception_type === 'absence' ? 'Entschuldigung' : 'Antrag';

    const lage = {
        'pending':  'wartet auf Freigabe',
        'approved': 'bestätigt',
        'rejected': 'abgelehnt'
    }[exception.status] || translateExceptionStatus(exception.status);

    return `${wort} ${lage}`;
}

// Fügt Exception zur History hinzu
function addExceptionToHistory(exception) {
    const item = historyItem(getTypeColor(exception.appointment_type_name));
    const absence = exception.exception_type === 'absence';

    // Dieselben Worte und Farben wie der Chip an der Infokarte im Tab
    // „Termine“ -- derselbe Antrag sieht in beiden Tabs gleich aus.
    const chip = (absence ? {
        pending:  { cls: 'maybe', text: '⏳ Entschuldigung beantragt' },
        approved: { cls: 'no',    text: '✗ entschuldigt' },
        rejected: { cls: 'muted', text: 'Entschuldigung abgelehnt' }
    } : {
        pending:  { cls: 'maybe', text: '⏳ Zeitantrag offen' },
        approved: { cls: 'yes',   text: '✓ Zeit bestätigt' },
        rejected: { cls: 'muted', text: 'Zeitantrag abgelehnt' }
    })[exception.status] || { cls: 'muted', text: exceptionHistoryLabel(exception) };

    // Zeitpunkt des Termins, nicht des Antrags: „Entschuldigung beantragt“
    // gehoert zu „Gesamtprobe Fr 25.09.“, nicht zum Moment des Tippens.
    const when = exception.appointment_date
        ? formatResponseCardHead(exception.appointment_date,
              exception.appointment_start_time || exception.appointment_start || '', null)
        : historyWhen(exception.created_at);

    // Loeschen nur, solange der Antrag offen ist
    const deleteBtn = exception.status === 'pending'
        ? `<button class="delete-btn" data-action="delete-exception" data-exception-id="${Number(exception.exception_id)}">🗑️ Löschen</button>`
        : '';

    item.innerHTML = historyCardHtml({
        icon: '📋',
        title: exception.appointment_title,
        when,
        meta: historyTypeMeta(exception.appointment_title, exception.appointment_type_name),
        metaDotColor: exception.appointment_type_name ? getTypeColor(exception.appointment_type_name) : null,
        chip,
        actionHtml: deleteBtn
    });

    elements.historyList.appendChild(item);
}

// ========================================
// APPOINTMENT MODAL
// ========================================

/** Vorschlaege fuer das Ortsfeld (FI-23). Fuer user antwortet der Server 403 --
 * die Liste bleibt dann leer, der Dialog ist ohnehin Verwaltern vorbehalten. */
async function fillPwaLocationSuggestions() {
    const list = document.getElementById('appointmentLocationList');
    if (!list) return;
    const result = await apiCall('appointments', 'GET', null, { locations: 1 });
    const orte = result.success && Array.isArray(result.data) ? result.data : [];
    list.innerHTML = orte.map(o => `<option value="${escapeHtml(o)}"></option>`).join('');
}

// Aus welchem Tab der Termin-Dialog geoeffnet wurde: 'attendance' oder
// 'responses' (OI-123). submitAppointmentForm() laedt danach diesen Tab neu.
let appointmentModalOrigin = 'attendance';

// Der Knopf, der den Dialog geoeffnet hat; closeAppointmentModal() gibt ihm den
// Fokus zurueck. Gemerkt wird der Knopf selbst, nicht document.activeElement:
// Safari fokussiert Knoepfe beim Antippen nicht.
let appointmentModalOpener = null;

async function showCreateAppointmentModal(origin = 'attendance') {
    const generation = ++appointmentModalGeneration;
    currentEditAppointmentId = null;
    appointmentModalOrigin = origin;
    appointmentModalOpener = document.getElementById(
        origin === 'responses' ? 'btnAddAppointment' : 'btnCreateAppointment');
    appointmentModalData = null;
    document.getElementById('appointmentDeleteRow').hidden = true;
    document.getElementById('appointmentModalTitle').textContent = 'Termin anlegen';

    // Lade Terminarten
    await loadAppointmentTypes();
    if (generation !== appointmentModalGeneration) return;
    await fillPwaLocationSuggestions();
    if (generation !== appointmentModalGeneration) return;

    // Formular zurücksetzen
    document.getElementById('appointmentForm').reset();
    showFormErrors('appointmentErrors', []);

    // Mit "jetzt" vorbelegt: Der Knopf der Anwesenheitsliste dient dem Fall,
    // dass gerade etwas stattfindet, das noch kein Termin ist. Bis 1.11.0
    // waren Datum und Uhrzeit leer -- ein vertippter Tag liess den Termin
    // danach ausserhalb des Fensters verschwinden. Aus dem Tab „Termine“
    // bleiben beide leer: Wer dort anlegt, plant fuer spaeter (OI-123).
    if (origin === 'attendance') {
        const jetzt = new Date();
        document.getElementById('appointmentDate').value = formatDate(jetzt);
        document.getElementById('appointmentTime').value =
            `${String(jetzt.getHours()).padStart(2, '0')}:${String(jetzt.getMinutes()).padStart(2, '0')}`;
    }

    // Zeige Modal
    document.getElementById('appointmentModal').classList.add('active');
}

// Der Termin, den der Dialog gerade bearbeitet, wie der Server ihn lieferte --
// Loeschen braucht Titel, Datum, Beginn und series_id fuer die Rueckfrage.
let appointmentModalData = null;

// Zaehlt jedes Oeffnen des Termin-Dialogs. Zwei schnelle Taps auf verschiedene
// Karten starten zwei Abrufe; der spaetere darf nicht vom frueheren ueber-
// schrieben werden, sonst landen die Felder von A im Dialog von B.
let appointmentModalGeneration = 0;

/**
 * Oeffnet den Dialog zum Bearbeiten. Aus der Anwesenheitsliste kommt die id
 * aus deren Auswahl, aus dem Tab „Termine“ von der Karte (OI-125). Der Fokus
 * geht danach an den Plus-Knopf: Die Karte wird nach dem Speichern neu
 * gezeichnet, ihr Knopf existiert dann nicht mehr.
 */
async function showEditAppointmentModal(origin = 'attendance', id = null) {
    const appointmentId = id ?? document.getElementById('attendanceAppointmentFilter').value;
    if (!appointmentId) return;

    const generation = ++appointmentModalGeneration;
    currentEditAppointmentId = appointmentId;
    appointmentModalOrigin = origin;
    appointmentModalOpener = document.getElementById(
        origin === 'responses' ? 'btnAddAppointment' : 'btnEditAppointment');
    appointmentModalData = null;
    // Loeschen nur aus dem Tab „Termine“: dort stehen nur kommende Termine.
    document.getElementById('appointmentDeleteRow').hidden = origin !== 'responses';
    document.getElementById('appointmentModalTitle').textContent = 'Termin bearbeiten';
    showFormErrors('appointmentErrors', []);

    try {
        // Lade Terminarten
        await loadAppointmentTypes();
        if (generation !== appointmentModalGeneration) return;
        await fillPwaLocationSuggestions();
        if (generation !== appointmentModalGeneration) return;

        // Lade Termin-Daten
        const result = await apiCall('appointments', 'GET', null, { id: appointmentId });
        if (generation !== appointmentModalGeneration) return;
        if (!result.success) {
            throw new Error(result.error);
        }

        const appointment = result.data;
        appointmentModalData = appointment;
        
        if (appointment) {
            document.getElementById('appointmentTitle').value = appointment.title || '';
            document.getElementById('appointmentDate').value = appointment.date || '';
            document.getElementById('appointmentTime').value = appointment.start_time || '';
            document.getElementById('appointmentType').value = appointment.type_id || '';
            document.getElementById('appointmentEndTime').value = appointment.end_time ? appointment.end_time.substring(0, 5) : '';
            document.getElementById('appointmentLocation').value = appointment.location || '';
        }
        
        // Zeige Modal
        document.getElementById('appointmentModal').classList.add('active');
        
    } catch (error) {
        debug.log('Fehler beim Laden des Termins:', error);
        showMessage('Fehler beim Laden des Termins', 'error');
    }
}

async function loadAppointmentTypes() {
    try {
        const result = await apiCall('appointment_types', 'GET');

        if (!result.success) {
                    throw new Error(result.error);
                }

        appointmentTypes = result.data;
        
        const select = document.getElementById('appointmentType');
        select.innerHTML = '<option value="">Bitte wählen...</option>';
        
        if (appointmentTypes && Array.isArray(appointmentTypes)) {
            appointmentTypes.forEach(type => {
                const option = document.createElement('option');
                option.value = type.type_id;
                option.textContent = type.type_name;
                select.appendChild(option);
            });
        }
    } catch (error) {
        debug.log('Fehler beim Laden der Terminarten:', error);
    }
}


// ========================================
// CONFIRMATION MODAL
// ========================================

// Antrag loeschen: Rueckfrage ohne Zusatztext, danach Verlauf neu laden.
async function deleteException(exceptionId) {
    openConfirmDeleteModal({ onConfirm: () => deleteExceptionConfirmed(exceptionId) });
}

async function deleteExceptionConfirmed(exceptionId) {
    try {
        const result = await apiCall('exceptions', 'DELETE', null, { id: exceptionId });
        if (!result.success) {
            throw new Error(result.error);
        }
        showMessage('✓ Antrag erfolgreich gelöscht', 'success');
        await loadHistory();
    } catch (error) {
        debug.error('Fehler beim Löschen:', error);
        showMessage(error.message || 'Fehler beim Löschen', 'error');
    }
}

/**
 * Oeffnet die Rueckfrage „Loeschen bestaetigen“. text erscheint unter der
 * Ueberschrift (leer: nur die Ueberschrift), onConfirm laeuft nach „Loeschen“,
 * opener bekommt beim Abbrechen den Fokus zurueck.
 */
function openConfirmDeleteModal({ text = '', onConfirm, opener = null }) {
    confirmDeleteAction = onConfirm;
    confirmDeleteOpener = opener;
    const absatz = document.getElementById('confirmDeleteText');
    absatz.textContent = text;
    absatz.hidden = text === '';
    elements.confirmDeleteModal.classList.add('active');
    elements.closeConfirmDeleteBtn.focus();
}

function closeConfirmDeleteModal() {
    const opener = confirmDeleteOpener;
    confirmDeleteAction = null;
    confirmDeleteOpener = null;
    elements.confirmDeleteModal.classList.remove('active');
    if (opener && opener.isConnected && opener.offsetParent !== null) opener.focus();
}

async function submitConfirmDelete() {
    const action = confirmDeleteAction;
    // Erst schliessen, dann ausfuehren: Die Aktion darf selbst Dialoge
    // schliessen oder Meldungen zeigen, ohne dass dieser darueber liegt.
    confirmDeleteOpener = null;
    closeConfirmDeleteModal();
    if (action) await action();
}

// ========================================
// ZEITERFASSUNG
// ========================================

/**
 * Minimales HTML-Escaping fuer Werte aus der Datenbank — auch fuer
 * Attributwerte. Anfuehrungszeichen gehoeren dazu, weil ein Wert in
 * title="${escapeHtml(feld)}" sonst ausbrechen kann; der Weg ueber einen
 * Textknoten kodiert sie nicht. Das & muss zuerst ersetzt werden, sonst
 * werden die eigenen Entities doppelt maskiert.
 * Gegenprobe: tests/suites/escape_html_frontend.php.
 */
function escapeHtml(value) {
    return (value == null ? '' : String(value))
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

let worktimeSession = null;

// Die Sitzungen, die der Verlauf gerade zeigt — nach session_id. Das
// Korrekturmodal fuellt seine Felder daraus, statt sie erneut zu holen.
let worktimeHistorySessions = {};
let worktimeActivities = [];

// Termine im Fenster um heute (siehe WORKTIME_APPOINTMENT_*_DAYS unten).
// Gehalten, damit ein Wechsel der Taetigkeitsart die Auswahl neu aufbauen
// kann, ohne erneut zu laden.
let worktimeAppointments = [];

// Fenster der Terminauswahl der Zeiterfassung: so weit zurueck bzw. voraus
// laedt loadWorktimeAppointments(). Verhindert, dass Terminserien die Liste
// auf das ganze Jahr aufblaehen.
const WORKTIME_APPOINTMENT_PAST_DAYS = 60;
const WORKTIME_APPOINTMENT_FUTURE_DAYS = 30;

/**
 * Laedt die Taetigkeitsarten, wenn die Zeiterfassung eingeschaltet ist
 * (features aus me, OI-62). Ist sie aus, bleibt worktimeActivities leer und
 * availableIntents() bietet die Arbeitszeit nicht an.
 */
async function initWorktime(generation = sessionGeneration) {
    // userData setzt startSession() vor dem Aufruf.
    if (!userData?.features?.worktime) {
        worktimeActivities = [];
        return;
    }

    // Taetigkeiten und laufende Sitzung gleichzeitig (OI-121).
    const [result, running] = await Promise.all([
        fetchWorktimeActivities(),
        apiCall('work_sessions', 'GET', null, { running: 1 })
    ]);

    if (generation !== sessionGeneration) return;

    if (!result.success) {
        debug.log('Zeiterfassung nicht verfuegbar:', result.error);
        return;
    }

    applyWorktimeActivities(result.data || []);

    const select = document.getElementById('worktimeActivity');
    if (select) {
        bindOnce(select, 'change', () => {
            renderWorktimeActivityHint();
            // Die Terminarten der neuen Taetigkeit grenzen die Terminliste
            // anders ein; die getroffene Auswahl bleibt erhalten, solange sie
            // noch passt.
            renderWorktimeAppointmentOptions(
                document.getElementById('worktimeAppointment')?.value || '');
        });
    }

    // bindOnce, weil initWorktime() bei jeder Anmeldung erneut laeuft.
    bindOnce(document.getElementById('worktimeManualBtn'), 'click',
             () => openWorkSessionModal());
    bindOnce(document.getElementById('closeWorkSessionBtn'), 'click', closeWorkSessionModal);
    bindOnce(document.getElementById('saveWorkSessionBtn'), 'click', saveWorkSession);
    bindOnce(document.getElementById('workSessionActivity'), 'change',
             () => fillWorkSessionAppointments(
                 document.getElementById('workSessionAppointment')?.value || ''));

    bindOnce(document.getElementById('worktimeAppointment'), 'change',
        renderWorktimeAppointmentHint);

    // Ohne Wrapper bekaeme worktimeStart das Event-Objekt als totpCode
    bindOnce(document.getElementById('worktimeStartBtn'), 'click', () => worktimeStart());
    bindOnce(document.getElementById('worktimePauseBtn'), 'click', worktimeTogglePause);
    bindOnce(document.getElementById('worktimeStopBtn'), 'click', () => worktimeStop());
    // Handeingabe des Stationscodes (OI-83). deliverTotpCode() leitet den
    // Code nach der sichtbaren Ansicht weiter — hier also an Start oder Stopp.
    bindOnce(document.getElementById('worktimeStartCodeBtn'), 'click', () => {
        if (!document.getElementById('worktimeActivity')?.value) {
            showWorktimeStatus('Bitte eine Tätigkeit wählen', true);
            return;
        }
        openManualCodeInput();
    });
    bindOnce(document.getElementById('worktimeStopCodeBtn'), 'click', openManualCodeInput);
    bindOnce(document.getElementById('worktimeStopForceBtn'), 'click', () => {
        // Das eigene Modal der App statt confirm(): blockierende Browserdialoge
        // werden in einer installierten PWA teils unterdrueckt — genau daran
        // ist der urspruengliche prompt() fuer die Notiz gescheitert.
        showNavigationConfirm(
            'Ohne Ortsnachweis beenden?',
            'Der Eintrag zählt dann nicht sofort, sondern muss von einem Manager '
            + 'freigegeben werden.',
            () => worktimeStop(null, true)
        );
    });

    // Laeuft gerade eine Sitzung? Diese eine Frage wird beim Start gestellt,
    // damit die Leiste sofort steht. Die uebrigen Abrufe von
    // loadWorktimeState() — Termine und erfasste Zeiten — kann sich der Start
    // sparen, sie werden erst beim Oeffnen der Ansicht gebraucht.
    applyRunningSession(running);
}

/**
 * Uebernimmt die laufende Sitzung und aktualisiert die Leiste.
 *
 * Ohne diesen Abruf beim Start erfuhr niemand von einer laufenden Sitzung,
 * der nicht zufaellig die Arbeitszeit-Ansicht oeffnete — eine vergessene
 * Sitzung lief so bis zur Obergrenze weiter.
 */
function applyRunningSession(result) {
    worktimeSession = result.success ? result.data : null;

    renderRunningBar();

    if (worktimeSession && worktimeSession.is_running) {
        updateWorktimeElapsed();
    }
}

/**
 * Die Taetigkeitsarten des eigenen Mitglieds.
 *
 * member_id immer mit: Ohne sie bekommen Admin und Manager ALLE Arten
 * (Verwaltungssicht), starten duerfen sie aber nur die ihrer eigenen Gruppen —
 * die PWA bot sonst Arten an, deren Start der Server ablehnt. Ohne verknuepftes
 * Mitglied 0: keine Art, wie bei der Rolle user.
 */
function fetchWorktimeActivities() {
    return apiCall('activity_types', 'GET', null, { member_id: userData?.member_id || 0 });
}

/**
 * Uebernimmt die Taetigkeitsarten und baut die Auswahl neu auf. Eine bereits
 * getroffene Wahl bleibt stehen, solange es die Art noch gibt.
 *
 * Es gibt keinen eigenen Zeit-Tab mehr, den man einblenden koennte: ob die
 * Arbeitszeit ueberhaupt zur Wahl steht, entscheidet availableIntents()
 * anhand genau dieser Liste.
 */
function applyWorktimeActivities(activities) {
    worktimeActivities = activities;

    const select = document.getElementById('worktimeActivity');
    if (!select) return;

    const previous = select.value;

    // Das Schloss steht schon in der aufgeklappten Liste: die Nachweispflicht
    // ist bei der Wahl zu sehen, nicht erst beim gescheiterten Start.
    select.innerHTML = worktimeActivities
        .map(a => {
            const lock = (a.verification && a.verification !== 'none') ? '🔒 ' : '';
            return `<option value="${a.activity_id}">${lock}${escapeHtml(a.activity_name)}</option>`;
        })
        .join('');

    if (previous && worktimeActivities.some(a => String(a.activity_id) === previous)) {
        select.value = previous;
    }

    renderWorktimeActivityHint();
}

/** Holt den Zustand IMMER vom Server — nie aus dem Browser-Speicher. */
async function loadWorktimeState() {
    const generation = sessionGeneration;

    // Die Taetigkeitsarten kommen bei jedem Oeffnen mit: Sie tragen die
    // Terminart-Zuordnung, nach der die Terminliste filtert. Bis dahin kamen
    // sie nur bei der Anmeldung — eine im Dashboard geaenderte Zuordnung
    // erreichte eine laufende App erst nach einem Neustart.
    const [result, activities] = await Promise.all([
        apiCall('work_sessions', 'GET', null, { running: 1 }),
        fetchWorktimeActivities()
    ]);

    // Abgemeldet, waehrend die Abrufe liefen: nichts vom Vorgaenger zeigen.
    if (generation !== sessionGeneration) return;

    // Ein gescheiterter Abruf laesst die bekannte Liste stehen.
    if (activities.success) {
        applyWorktimeActivities(activities.data || []);
    }

    worktimeSession = result.success ? result.data : null;

    renderWorktime();

    // Nur im Leerlauf sichtbar — waehrend einer laufenden Sitzung ist die
    // Auswahl ausgeblendet und ein Abruf waere verschenkt.
    if (!(worktimeSession && worktimeSession.is_running)) {
        await loadWorktimeAppointments();
    }
}

function renderWorktime() {
    const idle = document.getElementById('worktimeIdle');
    const running = document.getElementById('worktimeRunning');
    if (!idle || !running) return;

    if (worktimeSession && worktimeSession.is_running) {
        idle.style.display = 'none';
        running.style.display = '';

        document.getElementById('worktimeActivityName').innerHTML =
            activityDot(worktimeSession.color)
            + escapeHtml(worktimeSession.activity_name || 'Tätigkeit');

        const pauseBtn = document.getElementById('worktimePauseBtn');
        pauseBtn.querySelector('span:last-child').textContent =
            worktimeSession.is_paused ? 'Weiter' : 'Pause';
        pauseBtn.querySelector('.icon').textContent =
            worktimeSession.is_paused ? '▶️' : '⏸️';

        const timer = document.querySelector('.worktime-timer');
        if (timer) timer.classList.toggle('paused', !!worktimeSession.is_paused);

        // Der Ausweg erscheint nur, wenn zum Beenden ein Nachweis verlangt wird
        const forceBtn = document.getElementById('worktimeStopForceBtn');
        if (forceBtn) {
            forceBtn.style.display =
                worktimeSession.verification === 'start_end' ? '' : 'none';
        }
        const stopCodeBtn = document.getElementById('worktimeStopCodeBtn');
        if (stopCodeBtn) {
            stopCodeBtn.style.display =
                worktimeSession.verification === 'start_end' ? '' : 'none';
        }

        const breakMinutes = parseInt(worktimeSession.break_minutes, 10) || 0;
        const breakInfo = document.getElementById('worktimeBreakInfo');

        if (worktimeSession.is_paused) {
            breakInfo.textContent = breakMinutes > 0
                ? `⏸ Pausiert · bisher ${breakMinutes} Min. Pause`
                : '⏸ Pausiert';
        } else {
            breakInfo.textContent = breakMinutes > 0
                ? `Pause bisher: ${breakMinutes} Min.` : '';
        }

        updateWorktimeElapsed();
    } else {
        idle.style.display = '';
        running.style.display = 'none';
    }

    renderRunningBar();
}

/**
 * Die Leiste ueber allen Tabs. Folgt demselben worktimeSession wie die
 * Ansicht, damit beide nicht auseinanderlaufen koennen.
 */
function renderRunningBar() {
    const bar = document.getElementById('runningSessionBar');
    if (!bar) return;

    const laeuft = !!(worktimeSession && worktimeSession.is_running);
    bar.hidden = !laeuft;

    if (!laeuft) return;

    const name = document.getElementById('runningSessionActivity');
    if (name) {
        name.innerHTML = (worktimeSession.is_paused ? '⏸ ' : '⏱️ ')
            + activityDot(worktimeSession.color)
            + escapeHtml(worktimeSession.activity_name || 'Tätigkeit');
    }
}

function updateWorktimeElapsed() {
    if (!worktimeSession || !worktimeSession.is_running) return;

    // Angezeigt wird die NETTO-Zeit: brutto minus bereits gezaehlter Pausen
    // minus der gerade laufenden Pause. Waehrend einer Pause heben sich die
    // beiden letzten Terme gegen die verstreichende Zeit auf, die Anzeige
    // steht also still — sonst zaehlte sie etwas hoch, das nicht erfasst wird.
    const start = new Date(String(worktimeSession.start_time).replace(' ', 'T'));
    let seconds = Math.floor((Date.now() - start.getTime()) / 1000);

    seconds -= (parseInt(worktimeSession.break_minutes, 10) || 0) * 60;

    if (worktimeSession.is_paused && worktimeSession.break_started_at) {
        const pauseStart = new Date(String(worktimeSession.break_started_at).replace(' ', 'T'));
        seconds -= Math.floor((Date.now() - pauseStart.getTime()) / 1000);
    }

    seconds = Math.max(0, seconds);

    const h = String(Math.floor(seconds / 3600)).padStart(2, '0');
    const m = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
    const sec = String(seconds % 60).padStart(2, '0');

    const zeit = `${h}:${m}:${sec}`;

    const el = document.getElementById('worktimeElapsed');
    if (el) el.textContent = zeit;

    // Dieselbe Zeit in der Leiste: ein Ticker, zwei Anzeigen — zwei Ticker
    // wuerden mit der Zeit auseinanderlaufen.
    const bar = document.getElementById('runningSessionElapsed');
    if (bar) bar.textContent = zeit;
}

function showWorktimeStatus(message, isError = false) {
    const el = document.getElementById('worktimeStatus');
    if (!el) return;
    el.textContent = message;
    el.style.color = isError ? '#c62828' : '';
    setTimeout(() => { el.textContent = ''; }, 4000);
}

/** Nachweispflicht der aktuell gewaehlten Taetigkeitsart. */
function selectedActivityVerification() {
    const id = document.getElementById('worktimeActivity')?.value;
    const activity = worktimeActivities.find(a => String(a.activity_id) === String(id));

    return activity ? (activity.verification || 'none') : 'none';
}

/**
 * Was die Nachweispflicht konkret verlangt. 'start' und 'start_end'
 * unterscheiden sich fuer das Mitglied spuerbar: einmal scannen oder zweimal.
 */
const PROOF_HINTS = {
    start: 'Für diese Tätigkeit ist beim Start ein QR-Code der Station nötig.',
    start_end: 'Für diese Tätigkeit ist beim Start und beim Beenden ein QR-Code '
        + 'der Station nötig.'
};

function renderWorktimeActivityHint() {
    const hint = document.getElementById('worktimeActivityHint');
    if (!hint) return;

    const text = PROOF_HINTS[selectedActivityVerification()];

    hint.textContent = text ? `🔒 ${text}` : '';
    hint.hidden = !text;

    // Der Knopf folgt derselben Nachweispflicht wie der Hinweis darueber
    const codeBtn = document.getElementById('worktimeStartCodeBtn');
    if (codeBtn) codeBtn.style.display = text ? '' : 'none';
}

function renderWorktimeAppointmentHint() {
    const hint = document.getElementById('worktimeAppointmentHint');
    const select = document.getElementById('worktimeAppointment');
    if (!hint || !select) return;

    // Bis 1.2.2 erzeugte der Start zugleich einen Anwesenheitseintrag. Das ist
    // entfallen: Arbeit fuer einen Termin ist keine Anwesenheit bei ihm. Der
    // Hinweis sagt das ausdruecklich, weil die alte Kopplung fuer Mitglieder
    // sichtbar war und ihr Wegfall sonst wie ein Fehler wirkt.
    hint.textContent = select.value
        ? 'Die Stunden werden diesem Termin zugerechnet. Ein Check-in entsteht dadurch '
          + 'nicht — dafür ist die Anwesenheitserfassung da.'
        : '';
    hint.hidden = !select.value;
}

async function worktimeStart(totpCode = null) {
    const activityId = document.getElementById('worktimeActivity')?.value;
    if (!activityId) {
        showWorktimeStatus('Bitte eine Tätigkeit wählen', true);
        return;
    }

    // Verlangt die Taetigkeitsart einen Ortsnachweis, wird zuerst ein Code
    // geholt. Der Server prueft das ohnehin erneut — das hier erspart dem
    // Mitglied nur den Fehlschlag.
    //
    // Der Sucher geht HIER auf, in der Arbeitszeit-Ansicht. Frueher wurde das
    // Mitglied in den Check-in-Tab geschickt und dort der Zweck des naechsten
    // Scans heimlich umgebogen — daher die Verwechslungen.
    if (!totpCode && selectedActivityVerification() !== 'none') {
        toggleScanner();
        return;
    }

    const body = { action: 'start', activity_id: parseInt(activityId, 10) };

    const appointmentId = document.getElementById('worktimeAppointment')?.value;
    if (appointmentId) body.appointment_id = parseInt(appointmentId, 10);
    if (totpCode) body.totp_code = totpCode;

    const result = await apiCall('work_sessions', 'POST', body);

    if (!result.success) {
        showWorktimeStatus('Start fehlgeschlagen: ' + result.error, true);
        await loadWorktimeState();
        return;
    }

    worktimeSession = result.data.session;

    // Kein Tabwechsel mehr noetig: der Scan fand in dieser Ansicht statt.
    renderWorktime();

    showWorktimeStatus(worktimeSession.start_location_name
        ? `Gestartet · Ort belegt: ${worktimeSession.start_location_name}`
        : 'Zeiterfassung gestartet');
}

async function worktimeTogglePause() {
    const action = worktimeSession && worktimeSession.is_paused ? 'resume' : 'pause';
    const result = await apiCall('work_sessions', 'POST', { action });

    if (!result.success) {
        showWorktimeStatus('Aktion fehlgeschlagen: ' + result.error, true);
        await loadWorktimeState();
        return;
    }

    worktimeSession = result.data.session;
    renderWorktime();
}

async function worktimeStop(totpCode = null, force = false) {
    // Bewusst ein Eingabefeld statt prompt(): ein blockierender Dialog wird in
    // einer installierten PWA teils unterdrueckt und ist auf Mobilgeraeten
    // unbrauchbar.
    const noteField = document.getElementById('worktimeNote');
    const note = noteField ? noteField.value.trim() : '';

    // Verlangt die laufende Sitzung einen Nachweis zum Beenden, wird zuerst
    // ein Code geholt — es sei denn, das Mitglied hat bewusst ohne gewaehlt.
    if (!totpCode && !force && worktimeSession && worktimeSession.verification === 'start_end') {
        toggleScanner();
        return;
    }

    const body = { action: 'stop', note };
    if (totpCode) body.totp_code = totpCode;
    if (force) body.force = true;

    const result = await apiCall('work_sessions', 'POST', body);

    if (!result.success) {
        showWorktimeStatus('Stoppen fehlgeschlagen: ' + result.error, true);
        await loadWorktimeState();
        return;
    }

    if (noteField) noteField.value = '';

    const session = result.data.session;
    const minutes = session.duration_minutes;
    const zeit = `${minutes} ${minutes === 1 ? 'Minute' : 'Minuten'}`;

    showWorktimeStatus(session.status === 'submitted'
        ? `Beendet ohne Nachweis: ${zeit} — wartet auf Freigabe`
        : `Beendet: ${zeit} erfasst`);

    worktimeSession = null;
    renderWorktime();
    // Eine ohne Nachweis beendete Sitzung wartet auf Freigabe (FI-17).
    loadOpenItems();
}
/**
 * Termine im Fenster um heute in die optionale Auswahl fuellen.
 *
 * Holt bewusst selbst vom Server, statt die globale Liste `appointments`
 * mitzubenutzen: die wird je nach zuletzt besuchtem Tab mit einem anderen
 * Zeitraum und einem anderen Mitgliedsfilter ueberschrieben.
 */
async function loadWorktimeAppointments() {
    const select = document.getElementById('worktimeAppointment');
    if (!select) return;

    const previous = select.value;

    // Ohne Terminplanung (OI-62, Etappe 2) keine Terminauswahl.
    if (!pwaFeatureOn('appointments')) {
        worktimeAppointments = [];
        renderWorktimeAppointmentOptions('');
        return;
    }

    // Fenster um heute, nicht das ganze Jahr.
    //
    // Bis 1.2.2 fragte diese Stelle from_date = to_date = heute ab, das war zu
    // eng: Vorbereitung findet vor der Veranstaltung statt, Nachbereitung
    // danach, und genau diese Stunden zeigt der Bericht "nach Termin". Das
    // ganze Jahr (bis 1.11.0) war dann wieder zu weit — mit Terminserien lief
    // die Auswahl auf Dutzende Eintraege hinaus. from_date/to_date statt year
    // traegt auch den Jahreswechsel: im Januar reicht das Fenster ins Vorjahr
    // zurueck, im Dezember reicht es ins naechste voraus.
    let appointments = [];

    if (userData && userData.member_id) {
        const heute = new Date();
        const von = new Date(heute);
        von.setDate(von.getDate() - WORKTIME_APPOINTMENT_PAST_DAYS);
        const bis = new Date(heute);
        bis.setDate(bis.getDate() + WORKTIME_APPOINTMENT_FUTURE_DAYS);

        const result = await apiCall('appointments', 'GET', null, {
            member_id: userData.member_id,
            from_date: localDateString(von),
            to_date: localDateString(bis)
        });

        if (result.success && Array.isArray(result.data)) {
            appointments = result.data;
        } else {
            debug.error('Termine fuer die Zeiterfassung nicht ladbar:', result.error);
        }
    }

    worktimeAppointments = appointments;
    renderWorktimeAppointmentOptions(previous);
}

/** Datum als lokales YYYY-MM-DD, ohne Zeitzonenversatz (vgl. formatDateShortDe). */
function localDateString(date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-`
         + `${String(date.getDate()).padStart(2, '0')}`;
}

/**
 * Termine, die zu einer Taetigkeit passen — nach ihren Terminarten gefiltert.
 * Die Reihenfolge legt worktimeAppointmentOptionsHtml() ueber die Gruppierung
 * fest, nicht diese Funktion.
 *
 * Steht getrennt vom Auswahlfeld, weil zwei Stellen dieselbe Liste brauchen:
 * die Idle-Ansicht des Erfassen-Tabs und das Korrekturmodal.
 *
 * Die Eingrenzung ist leer, wenn die Taetigkeitsart keine Terminarten nennt —
 * das bedeutet "keine Einschraenkung", nicht "keine Termine".
 */
function worktimeAppointmentsFor(activityId) {
    const activity = worktimeActivities.find(a => String(a.activity_id) === String(activityId));
    const allowed  = (activity?.appointment_type_ids || []).map(Number);

    let options = worktimeAppointments.slice();

    if (allowed.length) {
        options = options.filter(a => allowed.includes(Number(a.type_id)));
    }

    return options;
}

/**
 * Baut die Optionen eines Terminfeldes aus einer fertigen Liste, gruppiert um
 * heute statt chronologisch durchgemischt (bis 1.11.0 nach Naehe zu heute
 * sortiert — dabei wechselten sich vergangene und kommende Termine ab).
 *
 * Gruppen: "Heute" (nach Uhrzeit), "Zurückliegend" (neueste zuerst), "Kommend"
 * (naechster zuerst); leere Gruppen entfallen. Der Vergleich laeuft ueber den
 * lokalen Datumsstring (YYYY-MM-DD), nicht ueber new Date(...).getTime() — das
 * waere anfaellig fuer den UTC-Versatz rund um Mitternacht.
 *
 * Ein Termin ohne Datum — die von fillWorkSessionAppointments() ergaenzte,
 * bereits zugeordnete Sitzung, wenn ihr appointment_date fehlt — laesst sich
 * so nicht einsortieren und bekommt eine eigene Gruppe "Zugeordnet". Traegt er
 * ein Datum, zaehlt das (auch ausserhalb des geladenen Fensters) fuer die
 * normale Gruppierung — er bleibt damit unabhaengig vom Fenster waehlbar.
 */
function worktimeAppointmentOptionsHtml(options) {
    const heute = localDateString(new Date());

    const zugeordnet = [];
    const vergangen   = [];
    const heutige     = [];
    const kommend     = [];

    options.forEach(a => {
        const datum = String(a.date || '').slice(0, 10);

        if (!datum) {
            zugeordnet.push(a);
        } else if (datum === heute) {
            heutige.push(a);
        } else if (datum < heute) {
            vergangen.push(a);
        } else {
            kommend.push(a);
        }
    });

    const zeit = (a) => String(a.start_time || '');
    heutige.sort((a, b) => zeit(a).localeCompare(zeit(b)));
    vergangen.sort((a, b) => String(b.date).localeCompare(String(a.date)) || zeit(b).localeCompare(zeit(a)));
    kommend.sort((a, b) => String(a.date).localeCompare(String(b.date)) || zeit(a).localeCompare(zeit(b)));

    const optionHtml = (a) => {
        const datum = a.date ? formatDateShortDe(a.date) : '';
        const uhr   = zeit(a).substring(0, 5);
        return `<option value="${a.appointment_id}">`
             + `${datum}${datum ? ' ' : ''}${escapeHtml(a.title)}${uhr ? ` (${uhr})` : ''}</option>`;
    };

    const optgroup = (label, liste) => liste.length
        ? `<optgroup label="${label}">${liste.map(optionHtml).join('')}</optgroup>`
        : '';

    return '<option value="">— kein Termin —</option>'
        + optgroup('Zugeordnet', zugeordnet)
        + optgroup('Heute', heutige)
        + optgroup('Zurückliegend', vergangen)
        + optgroup('Kommend', kommend);
}

function renderWorktimeAppointmentOptions(previous = '') {
    const select = document.getElementById('worktimeAppointment');
    if (!select) return;

    const options = worktimeAppointmentsFor(document.getElementById('worktimeActivity')?.value);

    select.innerHTML = worktimeAppointmentOptionsHtml(options);

    // Auswahl ueberlebt ein Neuladen, solange der Termin noch in der Liste steht
    if (previous && options.some(a => String(a.appointment_id) === previous)) {
        select.value = previous;
    }

    // Ein programmatisch gesetztes value loest kein change aus
    renderWorktimeAppointmentHint();
}

/** Datum als TT.MM., ohne Zeitzonenversatz — die PWA hat wenig Breite. */
function formatDateShortDe(isoDateString) {
    const parts = String(isoDateString).slice(0, 10).split('-');
    return parts.length === 3 ? `${parts[2]}.${parts[1]}.` : '';
}

// ========================================
// ERFASSEN-TAB: ABSICHT VOR WERKZEUG
// ========================================

// Die drei Ansichten des Erfassen-Tabs und ihre Container.
const CAPTURE_VIEWS = {
    chooser:    'captureChooser',
    attendance: 'captureAttendance',
    worktime:   'captureWorktime',
    none:       'captureNone'      // nichts freigeschaltet (OI-62, Etappe 2)
};

/** Ist diese Ansicht gerade sichtbar? Einzige Quelle fuer den Zweck eines Scans. */
function isCaptureViewVisible(view) {
    const el = document.getElementById(CAPTURE_VIEWS[view]);
    return !!el && !el.hidden;
}

/**
 * Welche Absichten stehen diesem Mitglied offen?
 *
 * Anwesenheit immer. Arbeitszeit nur, wenn das Feature freigeschaltet ist UND
 * mindestens eine Taetigkeitsart in den eigenen Gruppen liegt — genau das
 * steht nach initWorktime() in worktimeActivities.
 */
function availableIntents() {
    // Anwesenheit nur, wenn sie eingeschaltet ist (OI-62, Etappe 2).
    const intents = pwaFeatureOn('attendance') ? ['attendance'] : [];

    if (worktimeActivities.length > 0) {
        intents.push('worktime');
    }

    return intents;
}

/**
 * Zeigt eine Ansicht des Erfassen-Tabs.
 *
 * Beim Verlassen der Anwesenheit werden Scanner und NFC gestoppt: ein
 * weiterlaufender Sucher in einer unsichtbaren Ansicht wuerde Kamera und Akku
 * beanspruchen und koennte einen Code entgegennehmen, den niemand erwartet.
 */
function showCaptureView(view) {
    Object.entries(CAPTURE_VIEWS).forEach(([name, id]) => {
        const el = document.getElementById(id);
        if (el) el.hidden = (name !== view);
    });

    if (view !== 'attendance') {
        stopScannerIfRunning();
        stopNFCReader();
    }

    if (view === 'worktime') {
        loadWorktimeState();
    }

    if (view === 'attendance') {
        // Die Liste wird nicht neu geladen — nur der Banner an die aktuelle
        // Auswahl und das fortgeschrittene "jetzt" angeglichen.
        renderCheckinSuggestion();
    }
}

// ========================================
// OFFENE PUNKTE (FI-17)
// ========================================
// Block oben im Tab „Erfassen". Reine Leseansicht; Antippen springt in den
// Tab, in dem man den Punkt erledigt.

let openItemsBound = false;

// Steigt bei jedem loadOpenItems()-Aufruf und bei Abmeldung. Eine Antwort,
// die noch fuer eine vorige Generation unterwegs war (spaetes Zurueckkehren,
// Abmeldung waehrend des Requests), wird verworfen -- sonst zeigt der Block
// kurz die Punkte des vorigen Mitglieds.
let openItemsSeq = 0;

// Letzte bekannte Zahl offener Rueckmeldungen. Ein Neuaufbau soll den Block
// nicht wieder aufklappen, nur weil er neu geladen hat -- nur wenn er gerade
// erst erscheint oder ein neuer offener Punkt dazugekommen ist. null vor dem
// ersten Laden und nach Abmeldung (resetSessionState).
let openItemsLastOpen = null;

function openItemsWhen(dateStr, timeStr = '') {
    const d = new Date(String(dateStr).slice(0, 10) + 'T00:00:00');
    if (isNaN(d.getTime())) return '';
    const tage = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];
    // Jahr nur ausserhalb des laufenden Jahres -- ein wartender Antrag kann
    // beliebig alt sein, und „Mi 05.05." sieht sonst aus wie dieses Jahr.
    const jahr = d.getFullYear() === new Date().getFullYear() ? '' : String(d.getFullYear());
    const tag = `${tage[d.getDay()]} ${String(d.getDate()).padStart(2, '0')}.${String(d.getMonth() + 1).padStart(2, '0')}.${jahr}`;
    const zeit = escapeHtml(String(timeStr).slice(0, 5));
    return zeit ? `${tag} ${zeit}` : tag;
}

function openItemHtml(item) {
    const chip = item.state === 'rejected'
        ? '<span class="response-chip response-chip--muted">abgelehnt</span>'
        : item.state === 'pending'
            ? '<span class="response-chip response-chip--maybe">wartet</span>'
            : '';
    if (item.kind === 'response') {
        const [dDate, dTime] = String(item.deadline).split(' ');
        return `<button type="button" class="open-item-pwa" data-kind="response" data-appointment-id="${Number(item.appointment_id)}">
            <span class="open-item-pwa__title">${escapeHtml(item.title)} · ${openItemsWhen(item.date, item.start_time)}</span>
            <span class="open-item-pwa__meta">Rückmeldung bis ${openItemsWhen(dDate, dTime)}</span>
        </button>`;
    }
    if (item.kind === 'exception') {
        const label = item.exception_type === 'absence' ? 'Entschuldigung' : 'Zeitantrag';
        return `<button type="button" class="open-item-pwa" data-kind="exception">
            <span class="open-item-pwa__title">${label} · ${escapeHtml(item.title)} ${openItemsWhen(item.date)}</span>${chip}
        </button>`;
    }
    if (item.kind === 'poll') {
        const gruppe = item.group_name ? ` · ${escapeHtml(item.group_name)}` : '';
        return `<button type="button" class="open-item-pwa" data-kind="poll">
            <span class="open-item-pwa__title">Abstimmung · ${escapeHtml(item.title)}${gruppe}</span>
            <span class="open-item-pwa__meta">bis ${escapeHtml(snapshotPollUntil(item.expires_at))}</span>
        </button>`;
    }
    const [sDate] = String(item.start_time).split(' ');
    const m = Number(item.duration_minutes) || 0;
    return `<button type="button" class="open-item-pwa" data-kind="work_session">
        <span class="open-item-pwa__title">Arbeitszeit · ${escapeHtml(item.activity_name)} ${openItemsWhen(sDate)} · ${Math.floor(m / 60)}:${String(m % 60).padStart(2, '0')} h</span>${chip}
    </button>`;
}

function openItemsSummaryText(counts) {
    const teile = [];
    const offen = counts.open + counts.pending;
    if (offen > 0) teile.push(`${offen} offene${offen === 1 ? 'r Punkt' : ' Punkte'}`);
    if (counts.rejected > 0) teile.push(`${counts.rejected} abgelehnt`);
    return teile.join(' · ');
}

async function onOpenItemsClick(event) {
    const btn = event.target.closest('.open-item-pwa');
    if (!btn) return;
    if (btn.dataset.kind === 'response') {
        // Der Rueckmeldungs-Tab ist sichtbar, sobald es einen Punkt der Art
        // "response" gibt -- der setzt einen rueckmeldefaehigen Termin voraus,
        // und genau dieser haelt den Tab-Button ungeblendet (loadResponses()).
        await openResponseCard(Number(btn.dataset.appointmentId));
    } else if (btn.dataset.kind === 'poll') {
        // Abstimmungen stehen oben im Reiter "Termine" (FI-26).
        document.querySelector('.tab-button[data-tab="responses"]')?.click();
        await loadPolls();
        document.getElementById('pollsSection')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else {
        document.querySelector('.tab-button[data-tab="history"]')?.click();
    }
}

/**
 * Oeffnet den Termine-Tab mit aufgeklappter Karte des Termins und holt sie in
 * den Blick. Gemeinsam fuer "Offene Punkte" und den Rueckmelde-Link (FI-8).
 * Gibt es die Karte nicht (Termin vorbei, unbekannt, fremde Gruppe), bleibt
 * der Tab einfach offen. Ist er ganz ohne Inhalt, blendet loadResponses() ihn
 * aus und kehrt zum Erfassen-Tab zurueck. Liefert, ob die Karte gefunden
 * wurde -- den Hinweis dazu gibt nur der Rueckmelde-Link, die Offenen Punkte
 * bleiben wie bisher still.
 */
async function openResponseCard(id) {
    responsesExpanded.add(id);
    document.querySelector('.tab-button[data-tab="responses"]')?.click();
    // loadResponses() ist idempotent; der eigene await liefert -- anders
    // als der Klick oben -- einen Zeitpunkt, zu dem die Karte im DOM
    // steht, ohne eine feste Wartezeit zu raten.
    await loadResponses();
    const card = document.querySelector(`#responsesList .response-card[data-appointment-id="${id}"]`);
    card?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return card !== null;
}

/** Termin-ID aus '#rueckmeldung=<id>', sonst null. */
function parseResponseDeepLink(hash) {
    const m = /^#rueckmeldung=(\d+)$/.exec(hash || '');
    return m ? Number(m[1]) : null;
}

/**
 * Loest einen gemerkten Rueckmelde-Link ein (FI-8): einmalig, danach ist das
 * Fragment aus der Adresse entfernt -- ein Neuladen oeffnet die Karte nicht
 * erneut. Ohne Terminplanung (OI-62) gibt es keinen Tab, dann nur aufraeumen.
 */
async function openPendingResponseLink() {
    const id = pendingResponseLink;
    if (id === null) return;
    pendingResponseLink = null;

    try {
        // Der Kalender kann Termine fuehren, die (noch) nicht in der Liste
        // stehen, etwa jenseits der 50 kommenden (FI-8, 2026-10-08).
        if (pwaFeatureOn('appointments') && !(await openResponseCard(id))) {
            showMessage('Dieser Termin steht nicht in deiner Terminliste.', 'info');
        }
    } finally {
        history.replaceState(null, '', window.location.pathname + window.location.search);
    }
}

async function loadOpenItems() {
    const block = document.getElementById('openItemsBlock');
    const list = document.getElementById('openItemsPwaList');
    if (!block || !list) return;

    if (!openItemsBound) {
        list.addEventListener('click', onOpenItemsClick);
        openItemsBound = true;
    }

    if (!userData || !userData.member_id) {
        openItemsSeq++;
        block.hidden = true;
        return;
    }

    const seq = ++openItemsSeq;
    try {
        const result = await apiCall('my_open_items');
        if (seq !== openItemsSeq) return; // Abgemeldet/neu geladen, waehrend die Antwort unterwegs war.
        if (!result.success || !result.data || result.data.member === false
            || !Array.isArray(result.data.items) || result.data.items.length === 0) {
            block.hidden = true;
            return;
        }

        const { items, counts } = result.data;
        const c = counts || { open: 0, pending: 0, rejected: 0 };
        list.innerHTML = items.map(openItemHtml).join('');
        document.getElementById('openItemsSummary').textContent = openItemsSummaryText(c);
        // Aufgeklappt nur beim ersten Erscheinen oder wenn mehr offene
        // Rueckmeldungen dazugekommen sind -- ein blosser Neuaufbau soll ein
        // vom Nutzer zugeklapptes Detail nicht wieder aufklappen.
        if (block.hidden || openItemsLastOpen === null || c.open > openItemsLastOpen) {
            block.open = c.open > 0;
        }
        openItemsLastOpen = c.open;
        block.hidden = false;
    } catch (error) {
        if (seq !== openItemsSeq) return;
        debug.error('Offene Punkte nicht geladen:', error);
        block.hidden = true;
    }
}

/**
 * Einstieg in den Erfassen-Tab: fragt nur, wenn es etwas zu fragen gibt.
 *
 * Wer nur eine Absicht hat — der Regelfall nach der Gruppenbindung — landet
 * direkt beim Werkzeug und zahlt keinen zusaetzlichen Klick.
 */
function enterCaptureTab() {
    const intents = availableIntents();

    // Ohne jede Absicht der Hinweis statt eines leeren Tabs (OI-62, Etappe 2).
    showCaptureView(intents.length > 1 ? 'chooser' : (intents[0] ?? 'none'));
    loadOpenItems();
}

function initCaptureTab() {
    document.querySelectorAll('.capture-tile').forEach(tile => {
        bindOnce(tile, 'click', () => showCaptureView(tile.dataset.intent));
    });

    // Die Leiste ist der Weg zurueck zur laufenden Sitzung, aus jedem Tab.
    bindOnce(document.getElementById('runningSessionBar'), 'click', () => {
        document.querySelector('.tab-button[data-tab="capture"]')?.click();
        showCaptureView('worktime');
    });

    bindOnce(document.getElementById('checkinAppointment'), 'change', renderCheckinSuggestion);

    enterCaptureTab();
}

// ========================================
// TERMINRUECKMELDUNG (FI-1)
// ========================================
//
// Ein Tipp speichert sofort. Ohne Netz sind die Knoepfe gesperrt -- eine
// Warteschlange gibt es bewusst nicht (OI-43, Spec 7.1).

const RESPONSE_LABELS = { yes: 'Zusage', maybe: 'Unsicher', no: 'Absage' };

// Reihenfolge und Aufmachung der Gruppen unter "Wer hat geantwortet?" --
// status: null steht fuer "Ohne Antwort" (Mitglied ohne Datensatz).
const RESPONSE_NAME_GROUPS = [
    { status: 'yes',   key: 'yes',   icon: '✓', label: 'Zusage' },
    { status: 'maybe', key: 'maybe', icon: '?', label: 'Unsicher' },
    { status: 'no',    key: 'no',    icon: '✗', label: 'Absage' },
    { status: null,    key: 'open',  icon: '—', label: 'Ohne Antwort' },
];
const RESPONSE_NAMES_OPEN_LIMIT = 12; // "Ohne Antwort" waechst schnell -- Rest hinter "+ n weitere".

let upcomingResponses = [];
let responsesNetworkBound = false;

// Verhindert doppelte PUTs bei Doppeltipp und markiert, welche Karte gerade
// speichert. Schluessel ist appointment_id als Number.
const responsesInFlight = new Set();

// Absage, die wegen fehlender Begruendung noch nicht gespeichert ist (own
// bleibt bis dahin null). Lebt in einer Map statt im dataset der Karte, weil
// ein Neuaufbau (renderResponses) das DOM-Element ersetzt und ein dataset
// damit verliert -- die Map ueberlebt das.
const responsesPending = new Map();

function pendingStatusFor(id) {
    return responsesPending.get(id) || null;
}

// Merkt sich, welche "Bemerkung"-Details und welche "Wer hat geantwortet?"-
// Details offen stehen -- ueberlebt renderResponses(), weil ein Neuaufbau
// das <details>-Element ersetzt und sein natives "open" damit verliert.
// Einmal geoeffnet (vom Nutzer oder automatisch) bleibt ein Eintrag hier
// stehen, bis der Nutzer ihn selbst wieder zuklappt (Toggle-Listener in
// renderResponses()). Geleert in resetResponsesTab().
const responsesOpenComments = new Set();
const responsesOpenNames = new Set();
// Aufgeklappte Abschnitte in "Wer hat geantwortet?": `${appointmentId}:${stage}:${section.key}`.
const responsesOpenSections = new Set();

// Aufgeklappte Karten der Terminliste (seit 1.10.0). Anfangs ist alles
// zugeklappt; ein Neuaufbau durch renderResponses() -- etwa nach einem
// Speichern oder Netzwechsel -- darf nichts zuklappen. Geleert in
// resetResponsesTab().
const responsesExpanded = new Set();

// Letzter Speicherversuch dieser Karte ist gescheitert -- oeffnet die
// Bemerkung automatisch, damit die Fehlermeldung nicht hinter einer
// zugeklappten Karte verschwindet. Wird bei Erfolg wieder geloescht, bei
// resetResponsesTab() geleert.
const responsesSaveFailed = new Set();

// Steigt bei jedem resetResponsesTab() (Start und Abmeldung). Eine Antwort von
// loadResponses(), die noch fuer die vorige Generation unterwegs war, wird
// verworfen -- sonst zeigt ein neu angemeldetes Konto kurz die Termine des
// vorigen.
let responsesGeneration = 0;

// Offene Abstimmungen des angemeldeten Mitglieds (FI-26, my_polls), je Eintrag
// Abstimmung x Gruppe. Entwuerfe (angekreuzt, noch nicht gespeichert) und
// Bestaetigungen ueberleben einen Neuaufbau; geleert in resetResponsesTab().
let openPolls = [];
const pollsDrafts = new Map();    // pollKey -> { revision, ids: number[] }
const pollsConfirmed = new Set(); // pollKey, nach erfolgreichem Speichern
const pollsSaving = new Set();    // pollKey, Speichern laeuft
const pollsExpanded = new Set();  // pollKey, aufgeklappte Karten (wie responsesExpanded)

function resetResponsesTab() {
    responsesGeneration++;
    upcomingResponses = [];
    openPolls = [];
    pollsDrafts.clear();
    pollsConfirmed.clear();
    pollsSaving.clear();
    pollsExpanded.clear();
    renderPolls();
    responsesInFlight.clear();
    responsesPending.clear();
    responsesOpenComments.clear();
    responsesOpenNames.clear();
    responsesOpenSections.clear();
    responsesExpanded.clear();
    responsesSaveFailed.clear();
    const tab = document.querySelector('.tab-button[data-tab="responses"]');
    if (tab) tab.hidden = true;
    // Nach Abmelden und Anmelden als Mitglied darf der Knopf nicht stehen bleiben.
    const btnAdd = document.getElementById('btnAddAppointment');
    if (btnAdd) btnAdd.hidden = true;
    updateResponsesBadge();
    const list = document.getElementById('responsesList');
    if (list) list.innerHTML = '';
}

async function initResponsesTab() {
    resetResponsesTab();

    const list = document.getElementById('responsesList');
    if (list) bindOnce(list, 'click', onResponsesClick);
    const pollsList = document.getElementById('pollsList');
    if (pollsList) {
        bindOnce(pollsList, 'click', onPollsClick);
        bindOnce(pollsList, 'change', onPollsChange);
    }

    if (!responsesNetworkBound) {
        // Kein Neuaufbau der Karten -- nur Knoepfe/Textfelder sperren und den
        // Hinweis je Karte ein-/ausblenden. Ein renderResponses() hier wuerde
        // ungespeicherten Text in offenen Bemerkungsfeldern verwerfen.
        window.addEventListener('online', refreshAllResponseCards);
        window.addEventListener('offline', refreshAllResponseCards);
        window.addEventListener('online', refreshPollCards);
        window.addEventListener('offline', refreshPollCards);
        responsesNetworkBound = true;
    }

    // Ohne Terminplanung bleibt der Tab verborgen (OI-62, Etappe 2).
    if (!pwaFeatureOn('appointments')) return;

    // Plus-Knopf fuer Verwalter (OI-123): immer, sobald die Terminplanung an
    // ist -- auch mit Anwesenheitsliste, damit er an einem festen Ort steht.
    const btnAdd = document.getElementById('btnAddAppointment');
    if (btnAdd) {
        btnAdd.hidden = !isPwaManager();
        bindOnce(btnAdd, 'click', () => showCreateAppointmentModal('responses'));
    }

    if (!userData || !userData.member_id) return;

    // Verwalter brauchen den Tab auch, wenn das Laden scheitert -- sonst
    // fehlte der Knopf bis zur naechsten Anmeldung.
    const respTab = document.querySelector('.tab-button[data-tab="responses"]');
    if (respTab && isPwaManager()) respTab.hidden = false;
    await loadResponses();
}

async function loadResponses() {
    const generation = responsesGeneration;
    const previousResponses = upcomingResponses;
    // Abstimmungen laden mit den Terminen; loadPolls() wirft nie.
    const [result] = await Promise.all([
        apiCall('appointment_responses', 'GET', null, { upcoming: 1, with_info: 1 }),
        loadPolls()
    ]);
    if (generation !== responsesGeneration) return false; // Abgemeldet/neu gestartet, waehrend die Antwort unterwegs war.

    if (!result.success) {
        debug.log('Rückmeldungen nicht geladen:', result.error);
        return false;
    }

    const nextResponses = result.data.appointments || [];

    // Entwuerfe gegen den ALTEN Stand sammeln, bevor er ueberschrieben wird.
    // Ein Entwurf ueberlebt nur, wenn sich der gespeicherte Kommentar seit dem
    // letzten Laden nicht geaendert hat -- hat er sich geaendert (etwa eine
    // Bearbeitung ueber das Dashboard), gewinnt der frische Serverstand.
    const drafts = new Map();
    document.querySelectorAll('#responsesList .response-card').forEach(card => {
        const id = Number(card.dataset.appointmentId);
        const textarea = card.querySelector('.response-comment textarea');
        if (!textarea) return;

        const before = previousResponses.find(i => Number(i.appointment.appointment_id) === id);
        const after  = nextResponses.find(i => Number(i.appointment.appointment_id) === id);
        const oldComment = before?.own?.comment ?? '';
        const newComment = after?.own?.comment ?? '';

        if (textarea.value !== oldComment && oldComment === newComment) {
            drafts.set(id, textarea.value);
        }
    });

    upcomingResponses = nextResponses;
    const hasResponses = upcomingResponses.length > 0;
    const tab = document.querySelector('.tab-button[data-tab="responses"]');
    if (tab) {
        const wasActiveTab = tab.classList.contains('active');
        // Verwalter sehen den Tab auch ohne Termine: Dort sitzt der Knopf zum
        // Anlegen (OI-123), und gerade ohne Termine braucht man ihn.
        tab.hidden = !hasResponses && openPolls.length === 0 && !isPwaManager();
        // Der Tab, den man gerade ansieht, verschwindet nicht unter einem weg --
        // ohne Inhalt geht es zurueck zum Erfassen-Tab.
        if (tab.hidden && wasActiveTab) {
            document.querySelector('.tab-button[data-tab="capture"]')?.click();
        }
    }

    updateResponsesBadge();
    renderResponses(null, drafts);
    saveAppointmentsSnapshot();
    return true;
}

// ========================================
// OFFENE ABSTIMMUNGEN (FI-26)
// ========================================
//
// Abschnitt oben im Reiter "Termine". Das Mitglied kommt aus dem Konto, es
// gibt keine Namenseingabe und keinen Abstimmungslink. Texte werden per
// textContent gesetzt, Aktionen laufen ueber Delegation am Container (CSP).
// Ohne Netz ist der Abschnitt reine Anzeige (OI-43: keine Warteschlange).

/** Schluessel eines Eintrags: Abstimmung x Gruppe (0 = gemeinsame Abstimmung). */
function pollKey(entry) {
    return `${Number(entry.poll_id)}:${Number(entry.group_id) || 0}`;
}

function pollEl(tag, className, text) {
    const el = document.createElement(tag);
    if (className) el.className = className;
    if (text !== undefined) el.textContent = text;
    return el;
}

function pollCountText(n) {
    return n === 1 ? '1 Stimme' : `${n} Stimmen`;
}

/**
 * Laedt die offenen Abstimmungen und zeichnet den Abschnitt neu. Ohne
 * eingeschaltete Funktion oder ohne Mitglied wird nichts abgerufen. Gibt
 * zurueck, ob der Stand frisch vom Server kam.
 */
async function loadPolls() {
    const generation = responsesGeneration;
    if (!pwaFeatureOn('polls') || !userData || !userData.member_id) {
        if (openPolls.length > 0) {
            openPolls = [];
            renderPolls();
            updateResponsesBadge();
        }
        return false;
    }

    try {
        const result = await apiCall('my_polls', 'GET');
        if (generation !== responsesGeneration) return false; // Abgemeldet, waehrend die Antwort unterwegs war.
        if (!result.success || !Array.isArray(result.data?.data)) {
            debug.log('Abstimmungen nicht geladen:', result.error);
            return false;
        }

        openPolls = result.data.data;
        // Nur Entwuerfe und Bestaetigungen zu noch bestehenden Eintraegen behalten;
        // ein Entwurf gilt nur fuer dieselbe Revision.
        for (const [key, draft] of [...pollsDrafts]) {
            const entry = openPolls.find(p => pollKey(p) === key);
            if (!entry || entry.revision !== draft.revision) pollsDrafts.delete(key);
        }
        for (const key of [...pollsConfirmed]) {
            if (!openPolls.some(p => pollKey(p) === key)) pollsConfirmed.delete(key);
        }

        // Der Reiter bleibt sichtbar, solange es etwas abzustimmen gibt.
        if (openPolls.length > 0) {
            const tab = document.querySelector('.tab-button[data-tab="responses"]');
            if (tab) tab.hidden = false;
        }
        renderPolls();
        updateResponsesBadge();
        savePollsSnapshot();
        return true;
    } catch (error) {
        debug.error('Abstimmungen nicht geladen:', error);
        return false;
    }
}

/** Abstimmungs-Teil des letzten Stands (OI-43); nur Anzeige, ohne Zahlen. */
function savePollsSnapshot() {
    saveSnapshotPart('polls', openPolls.map(snapshotPoll), userData?.member_id, snapshotHeader());
}

function renderPolls() {
    const section = document.getElementById('pollsSection');
    const list = document.getElementById('pollsList');
    if (!section || !list) return;

    list.replaceChildren(...openPolls.map(pollCardEl));
    section.hidden = openPolls.length === 0;
    // Aufklappzustand merken wie bei den Terminkarten. "toggle" steigt nicht
    // auf, Klicks auf Ankreuzfelder und Knopf im Rumpf loesen es nicht aus.
    list.querySelectorAll('.poll-card').forEach(el => {
        el.addEventListener('toggle', () => {
            if (el.open) pollsExpanded.add(el.dataset.pollKey);
            else pollsExpanded.delete(el.dataset.pollKey);
        });
    });
}

/** Karte einer Abstimmung: Titel, Beschreibung, Vorschlaege als Ankreuzfelder, Knopf. */
function pollCardEl(entry) {
    const key = pollKey(entry);
    const voted = entry.my_choices !== null && entry.my_choices !== undefined;
    const draft = pollsDrafts.get(key);
    const checked = new Set((draft ? draft.ids : (entry.my_choices || [])).map(Number));

    // Aufbau wie die Terminkarte: details mit summary (Kopf) und Rumpf.
    const card = pollEl('details', 'response-card poll-card' + (voted ? '' : ' is-open'));
    card.dataset.pollKey = key;
    card.open = pollsExpanded.has(key);

    const summary = pollEl('summary', 'response-card__summary');
    const head = pollEl('div', 'response-card__head');
    head.appendChild(pollEl('strong', '', entry.title));
    head.appendChild(pollEl('span', '', `bis ${snapshotPollUntil(entry.expires_at)}`));
    summary.appendChild(head);
    const meta = pollEl('div', 'response-card__meta');
    if (entry.group_name) meta.appendChild(pollEl('span', '', entry.group_name));
    meta.appendChild(voted
        ? pollEl('span', 'response-chip response-chip--yes', 'abgestimmt')
        : pollEl('span', 'response-chip response-chip--open', 'offen'));
    summary.appendChild(meta);
    card.appendChild(summary);

    const body = pollEl('div', 'response-card__body');
    card.appendChild(body);
    if (entry.description) body.appendChild(pollEl('div', 'response-card__desc', entry.description));

    const options = pollEl('div', 'poll-card__options');
    for (const o of entry.options || []) {
        const label = pollEl('label', 'poll-option');
        const box = document.createElement('input');
        box.type = 'checkbox';
        box.value = String(o.option_id);
        box.checked = checked.has(Number(o.option_id));
        label.appendChild(box);
        label.appendChild(pollEl('span', 'poll-option__label', snapshotWhen(String(o.date).slice(0, 10), o.start_time, o.end_time)));
        if (entry.counts && entry.counts[o.option_id] !== undefined) {
            label.appendChild(pollEl('span', 'poll-option__count', pollCountText(Number(entry.counts[o.option_id]))));
        }
        options.appendChild(label);
    }
    body.appendChild(options);

    if (pollsConfirmed.has(key)) {
        const ok = pollEl('p', 'poll-card__confirm', '✓ Deine Stimme ist gespeichert.');
        ok.setAttribute('role', 'status');
        body.appendChild(ok);
    }

    const button = pollEl('button', 'poll-card__save', voted ? 'Stimme ändern' : 'Stimme speichern');
    button.type = 'button';
    button.dataset.pollKey = key;
    button.disabled = !navigator.onLine || pollsSaving.has(key);
    body.appendChild(button);

    if (!navigator.onLine) body.appendChild(pollEl('p', 'response-card__offline', 'Ohne Netz ist keine Abstimmung möglich.'));
    return card;
}

/** Wird bei online/offline aufgerufen: nur Knoepfe und Hinweise, kein Neuaufbau (Haken bleiben). */
function refreshPollCards() {
    document.querySelectorAll('#pollsList .poll-card').forEach(card => {
        const button = card.querySelector('.poll-card__save');
        if (button) button.disabled = !navigator.onLine || pollsSaving.has(card.dataset.pollKey);
        const notice = card.querySelector('.response-card__offline');
        if (!navigator.onLine && !notice) {
            card.querySelector('.response-card__body')?.appendChild(pollEl('p', 'response-card__offline', 'Ohne Netz ist keine Abstimmung möglich.'));
        } else if (navigator.onLine && notice) {
            notice.remove();
        }
    });
}

function pollCheckedIds(card) {
    return Array.from(card.querySelectorAll('input[type="checkbox"]:checked')).map(b => Number(b.value));
}

/** Haken merken, damit ein Neuaufbau durch loadResponses() sie nicht verwirft. */
function onPollsChange(event) {
    const card = event.target.closest('.poll-card');
    if (!card) return;
    const entry = openPolls.find(p => pollKey(p) === card.dataset.pollKey);
    if (!entry) return;
    pollsDrafts.set(card.dataset.pollKey, { revision: entry.revision, ids: pollCheckedIds(card) });
    pollsConfirmed.delete(card.dataset.pollKey);
    card.querySelector('.poll-card__confirm')?.remove();
}

function onPollsClick(event) {
    const btn = event.target.closest('.poll-card__save');
    if (!btn || btn.disabled) return;
    savePoll(btn.dataset.pollKey);
}

/** Speichert die Stimme; bei 409 (geaendert) und 410 (beendet) wird neu geladen. */
async function savePoll(key) {
    const entry = openPolls.find(p => pollKey(p) === key);
    const card = document.querySelector(`#pollsList .poll-card[data-poll-key="${CSS.escape(key)}"]`);
    if (!entry || !card || pollsSaving.has(key)) return;
    if (!navigator.onLine) {
        showMessage('Ohne Netz ist keine Abstimmung möglich.', 'error');
        return;
    }

    const generation = responsesGeneration;
    const choices = pollCheckedIds(card);
    pollsSaving.add(key);
    refreshPollCards();

    try {
        const result = await apiCall('my_polls', 'POST', {
            poll_id: Number(entry.poll_id),
            group_id: entry.group_id === null || entry.group_id === undefined ? null : Number(entry.group_id),
            revision: entry.revision,
            choices
        });
        if (generation !== responsesGeneration) return;

        if (result.success) {
            entry.my_choices = choices;
            if (result.data && result.data.counts) entry.counts = result.data.counts;
            pollsDrafts.delete(key);
            pollsConfirmed.add(key);
            showMessage('Deine Stimme ist gespeichert.', 'success');
        } else if (result.status === 409) {
            pollsDrafts.delete(key);
            showMessage('Die Abstimmung wurde zwischenzeitlich geändert. Bitte prüfe deine Auswahl und speichere erneut.', 'info');
        } else if (result.status === 410 || result.status === 404) {
            showMessage('Diese Abstimmung ist beendet.', 'info');
        } else if (result.status === 403) {
            // apiCall ersetzt die Servermeldung bei 403 durch einen Allgemeinsatz; hier
            // zählt der Grund (Demo-Hinweis, nicht stimmberechtigt).
            showMessage((result.data && result.data.message) || result.error || 'Die Stimme konnte nicht gespeichert werden.', 'error');
        } else {
            showMessage(result.error || 'Die Stimme konnte nicht gespeichert werden.', 'error');
        }
    } finally {
        pollsSaving.delete(key);
    }

    // Erst aus dem eigenen Stand zeichnen, dann mit dem Server abgleichen: Nach
    // 409/410 ist der Stand veraltet, nach Erfolg kommen so auch die Zahlen und
    // der Abzeichenstand frisch an.
    renderPolls();
    updateResponsesBadge();
    await loadPolls();
    loadOpenItems();
}

// Wie weit ein Termin in die Zukunft reichen darf, damit seine Rueckmeldung
// noch im Zaehler mitzaehlt. Wie serverseitig in open_items.php --
// Uebereinstimmung mit dem Block "Offene Punkte", keine Mahnung fuer Termine,
// die Monate entfernt liegen.
const OPEN_ITEMS_RESPONSE_DAYS = 14;

/** Horizont ('YYYY-MM-DD') aus lokalen Datumsteilen -- toISOString() wuerde bei der Uhrzeit auf UTC verschieben. */
function openItemsResponseHorizon() {
    const grenze = new Date();
    grenze.setDate(grenze.getDate() + OPEN_ITEMS_RESPONSE_DAYS);
    const jahr = grenze.getFullYear();
    const monat = String(grenze.getMonth() + 1).padStart(2, '0');
    const tag = String(grenze.getDate()).padStart(2, '0');
    return `${jahr}-${monat}-${tag}`;
}

function updateResponsesBadge() {
    const badge = document.getElementById('responsesTabBadge');
    if (!badge) return;
    // Nur Rueckmeldetermine ohne eigene Antwort, deren Frist noch laeuft und
    // deren Termin hoechstens OPEN_ITEMS_RESPONSE_DAYS entfernt liegt (FI-17:
    // derselbe Horizont wie im Block "Offene Punkte", sonst mahnt der Zaehler
    // fuer Termine, die Monate entfernt liegen). Nach Beginn nimmt der Server
    // keine Antwort mehr an; nach Fristablauf nimmt er sie noch an (als
    // "kurzfristig"), aber der Zaehler fordert dann zu nichts mehr auf, was
    // jemand braucht (Nutzer-Vorgabe, seit 1.12.0).
    const jetzt = new Date();
    const horizont = openItemsResponseHorizon();
    const open = upcomingResponses.filter(item =>
        item.appointment.responses_enabled && !item.own && !item.started
        && String(item.appointment.date).slice(0, 10) <= horizont
        && !(item.settings?.deadline
             && new Date(String(item.settings.deadline).replace(' ', 'T')) < jetzt)).length;
    // Offene Abstimmungen ohne eigene Stimme zaehlen je Eintrag mit (FI-26).
    const pollsOpen = openPolls.filter(p => p.my_choices === null).length;
    const total = open + pollsOpen;
    badge.textContent = String(total);
    badge.hidden = total === 0;
}

// Kurzform ohne Jahr und ohne "Uhr" -- die Karte ist jetzt kompakt, ein
// Vereinsjahr ist bei einer Rueckmeldung ohnehin immer das laufende.
function formatResponseDeadline(mysql) {
    const d = new Date(mysql.replace(' ', 'T'));
    const weekday = d.toLocaleDateString('de-DE', { weekday: 'short' });
    return `${weekday} ${formatDateShortDe(mysql)} ${d.toTimeString().substring(0, 5)}`;
}

// Kopfzeile der Karte: Wochentag, Datum, Uhrzeit -- ebenfalls ohne "Uhr", aus
// demselben Grund wie formatResponseDeadline().
function formatResponseCardHead(date, startTime, endTime) {
    const iso = String(date).slice(0, 10);
    const d = new Date(`${iso}T00:00:00`);
    const weekday = d.toLocaleDateString('de-DE', { weekday: 'short' });
    // Jahr nur ausserhalb des laufenden Jahres ("08.05.27").
    const jahr = d.getFullYear() !== new Date().getFullYear() ? iso.slice(2, 4) : '';
    const start = String(startTime).substring(0, 5);
    const zeit = endTime ? `${start}–${String(endTime).substring(0, 5)}` : start;
    return `${weekday} ${formatDateShortDe(date)}${jahr} · ${zeit}`;
}

/** Monatsueberschrift; ausserhalb des laufenden Jahres mit Jahreszahl. */
function formatResponseMonth(date) {
    const d = new Date(`${String(date).slice(0, 10)}T00:00:00`);
    const monat = d.toLocaleDateString('de-DE', { month: 'long' });
    return d.getFullYear() === new Date().getFullYear() ? monat : `${monat} ${d.getFullYear()}`;
}

function responseLocationHtml(location) {
    return location ? `<span class="response-card__location">📍 ${escapeHtml(location)}</span>` : '';
}

/**
 * Stand einer Rueckmeldung als Chip. Es gilt der erste zutreffende:
 * eigene Antwort -> begonnen -> Frist abgelaufen -> offen.
 */
function responseChipHtml(item, deadlinePassed) {
    const status = item.own ? item.own.status : null;
    if (status) {
        const text = { yes: '✓ zugesagt', maybe: '? unsicher', no: '✗ abgesagt' }[status];
        return `<span class="response-chip response-chip--${status}">${text}</span>`;
    }
    if (item.started)   return '<span class="response-chip response-chip--muted">hat begonnen</span>';
    if (deadlinePassed) return '<span class="response-chip response-chip--muted">Frist abgelaufen</span>';
    return '<span class="response-chip response-chip--open">Rückmeldung offen</span>';
}

/** Ampel-Chipreihe zu einer Zaehlung {yes, maybe, no, open} -- geteilt von der
 * Fristzeile (.response-status, die einzige immer sichtbare Gesamtzaehlung)
 * und den Gruppenkoepfen in "Wer hat geantwortet?", damit beide Stellen
 * optisch gleich bleiben. Die Summary von "Wer hat geantwortet?" traegt
 * bewusst keine eigene Zaehlung mehr -- das waere dieselbe Gesamtzahl ein
 * zweites Mal auf derselben Karte (Nutzer-Feedback). */
function responseCountChipsHtml(counts, skip = []) {
    return RESPONSE_NAME_GROUPS.filter(g => !skip.includes(g.key)).map(g =>
        `<span class="response-count-chip response-count-chip--${g.key}${counts[g.key] === 0 ? ' is-zero' : ''}">${g.icon} ${counts[g.key]}</span>`
    ).join('');
}

/**
 * Gestapelter Anteilsbalken zum Rueckmeldestand eines Termins -- steht in der
 * Summary und ist damit schon an der zugeklappten Karte sichtbar: Die Liste
 * zeigt den Stand, ohne dass jede Karte aufgeklappt werden muss.
 *
 * Dieselbe Zaehlung wie die Chips der Fristzeile (item.summary), also keine
 * neue Information und kein zusaetzlicher Abruf. "Ohne Antwort" zaehlt mit:
 * Sonst stuende ein Termin mit zwei Zusagen von vierzig als voll gruener
 * Balken da. Gleiche Klassen wie im Dashboard (responses.js), die Regeln dazu
 * stehen in dieser Oberflaeche eigens.
 */
function responseBarHtml(summary) {
    const count = key => Number(summary?.[key]) || 0;
    const total = RESPONSE_NAME_GROUPS.reduce((sum, g) => sum + count(g.key), 0);
    if (total === 0) return '';

    // Vorlesetext fuer Screenreader -- mit Einzahl, sonst hiesse es "1 Absagen".
    const n = (key, eins, viele) => `${count(key)} ${count(key) === 1 ? eins : viele}`;
    const label = `${n('yes', 'Zusage', 'Zusagen')} · ${count('maybe')} unsicher · `
        + `${n('no', 'Absage', 'Absagen')} · ${count('open')} ohne Antwort`;
    const segments = RESPONSE_NAME_GROUPS
        .filter(g => count(g.key) > 0)
        .map(g => `<span class="response-bar__seg response-bar__seg--${g.key}" style="width: ${(count(g.key) / total * 100).toFixed(2)}%"></span>`)
        .join('');

    return `<div class="response-bar" role="img" aria-label="${label}">${segments}</div>`;
}

/** Alle bedienbaren Elemente einer Rueckmeldungskarte. */
function responseCardControls(card) {
    return card.querySelectorAll('.response-btn, .response-comment__save, .response-comment textarea');
}

/** Setzt Sperre und Offline-Hinweis einer einzelnen Karte nach aktuellem Stand. */
function refreshResponseCardState(card) {
    if (!card || !card.isConnected) return;
    const id = Number(card.dataset.appointmentId);
    const offline = !navigator.onLine;
    const busy = responsesInFlight.has(id);

    responseCardControls(card).forEach(el => { el.disabled = offline || busy; });

    let notice = card.querySelector('.response-card__offline');
    if (offline && !notice) {
        notice = document.createElement('div');
        notice.className = 'response-card__offline';
        notice.textContent = 'Ohne Netz ist keine Rückmeldung möglich.';
        card.appendChild(notice);
    } else if (!offline && notice) {
        notice.remove();
    }
}

/** Wird bei online/offline aufgerufen -- baut die Liste NICHT neu auf. */
function refreshAllResponseCards() {
    document.querySelectorAll('#responsesList .response-card:not(.response-card--info)').forEach(refreshResponseCardState);
}

function renderResponses(justSavedId, drafts) {
    const list = document.getElementById('responsesList');
    if (!list) return;

    if (upcomingResponses.length === 0) {
        list.innerHTML = '<p class="responses-empty">Keine Termine in den nächsten acht Wochen.</p>';
        return;
    }

    // Ohne uebergebene Entwuerfe (Aufruf nach dem Speichern einer einzelnen
    // Karte) hier gegen den aktuellen Stand sammeln -- fuer alle Karten AUSSER
    // der gerade gespeicherten, deren Text frisch vom Server kommt. Ein Aufruf
    // MIT drafts (aus loadResponses) hat die Entwuerfe bereits gegen den alten
    // Stand geprueft.
    if (!drafts) {
        drafts = new Map();
        list.querySelectorAll('.response-card').forEach(card => {
            const id = Number(card.dataset.appointmentId);
            if (id === justSavedId) return;
            const textarea = card.querySelector('.response-comment textarea');
            if (!textarea) return;
            const item = upcomingResponses.find(i => Number(i.appointment.appointment_id) === id);
            const saved = item?.own?.comment ?? '';
            if (textarea.value !== saved) drafts.set(id, textarea.value);
        });
    }

    // Chronologisch (seit 1.10.0). "Unbeantwortete zuerst" entfiel: Lange
    // vorausgeplante Veranstaltungen, fuer die noch keine Zusage moeglich
    // ist, standen sonst dauerhaft oben und verdraengten die Proben der Woche.
    const sorted = [...upcomingResponses].sort((a, b) =>
        `${a.appointment.date} ${a.appointment.start_time}`.localeCompare(`${b.appointment.date} ${b.appointment.start_time}`));

    let html = '';
    let monat = null;
    for (const item of sorted) {
        const key = String(item.appointment.date).slice(0, 7);
        if (key !== monat) {
            html += `<div class="responses-month">${escapeHtml(formatResponseMonth(item.appointment.date))}</div>`;
            monat = key;
        }
        html += item.appointment.responses_enabled ? responseCardHtml(item) : infoCardHtml(item);
    }
    list.innerHTML = html;

    drafts.forEach((value, id) => {
        const card = list.querySelector(`.response-card[data-appointment-id="${id}"]`);
        const textarea = card?.querySelector('.response-comment textarea');
        if (!textarea) return;
        textarea.value = value;
        // Ein Entwurf haelt die Bemerkung offen -- sonst verschwaende der
        // eingetippte Text hinter einer zugeklappten Karte.
        responsesOpenComments.add(id);
        const details = card.querySelector('.response-comment-details');
        if (details) details.open = true;
        // Die Karte selbst ist seit 1.10.0 ebenfalls zuklappbar.
        responsesExpanded.add(id);
        card.open = true;
    });

    // Offen-Status von "Bemerkung" und "Wer hat geantwortet?" nachfuehren --
    // jede Karte ist nach dem Neuaufbau ein frisches <details>-Element, das
    // sein natives "open" nicht aus dem alten Knoten erbt. Das Attribut in
    // responseCardHtml()/responseNamesHtml() setzt nur den Anfangszustand;
    // dieser Listener haelt responsesOpenComments/-Names ab jetzt mit dem
    // synchron, was der Nutzer tatsaechlich auf- und zuklappt.
    list.querySelectorAll('.response-comment-details').forEach(el => {
        el.addEventListener('toggle', () => {
            const cid = Number(el.dataset.appointmentId);
            if (el.open) responsesOpenComments.add(cid);
            else responsesOpenComments.delete(cid);
        });
    });
    list.querySelectorAll('.response-names').forEach(el => {
        el.addEventListener('toggle', () => {
            const cid = Number(el.dataset.appointmentId);
            if (el.open) responsesOpenNames.add(cid);
            else responsesOpenNames.delete(cid);
        });
    });
    // Dasselbe fuer die Karten selbst (seit 1.10.0). "toggle" steigt nicht
    // auf -- das Oeffnen der Bemerkung loest diesen Listener nicht aus.
    list.querySelectorAll('.response-card[data-expandable]').forEach(el => {
        el.addEventListener('toggle', () => {
            const cid = Number(el.dataset.appointmentId);
            if (el.open) responsesExpanded.add(cid);
            else responsesExpanded.delete(cid);
        });
    });

    // Ein Neuaufbau kennt keine laufenden Anfragen -- Karten, die noch
    // speichern, muessen danach erneut gesperrt werden (G1).
    refreshAllResponseCards();
}

/** Ein Namens-Chip, nach Status eingefaerbt und mit Icon-Praefix statt nur
 * Farbe (Kontrast/Nicht-nur-Farbe) -- Werte maskiert, kein CSP, also nie
 * ungemaskiert einbauen. */
function responseNameChip(m, status) {
    const meta = RESPONSE_NAME_GROUPS.find(g => g.status === (status ?? null));
    return `<span class="response-name-chip response-name-chip--${meta.key}">${meta.icon} ${escapeHtml(m.name)} ${escapeHtml(m.surname)}</span>`;
}

/** Umschalter Alphabetisch/Gruppe/<Wort> über "Wer hat geantwortet?" --
 * dieselbe Gestaltung wie bei der Anwesenheitsliste (list-grouping). */
function responsesGroupingSwitcher(stages, stage) {
    if (stages.length <= 1) return '';
    const stageLabels = { alpha: 'Alphabetisch', group: 'Gruppe', subgroup: escapeHtml(subgroupLabel()) };
    const buttons = stages.map(s => `
        <button type="button" class="list-grouping__btn${stage === s ? ' is-active' : ''}"
                aria-pressed="${stage === s ? 'true' : 'false'}"
                data-action="responses-grouping" data-stage="${s}">${stageLabels[s]}</button>`).join('');
    return `<div class="list-grouping">${buttons}</div>`;
}

/**
 * "Wer hat geantwortet?" (Nutzer-Entscheidung): primär nach dem gewählten
 * Umschalter gegliedert statt fest nach Terminart-Gruppe -- analog zu
 * namesListHtml() im Dashboard (public/js/modules/responses.js). Vorgabe
 * 'group', außer es gibt Untergruppen (groupingStored() fällt dann auf
 * 'subgroup' zurück). Die Summary trägt bewusst keine eigene Ampel-Zeile
 * (doppelt mit .response-status in der Fristzeile darüber). Je Abschnitt
 * eine einklappbare Kopfzeile mit Balken (groupingSectionHeaderHtml(), Zahlen
 * aus allen Mitgliedern des Abschnitts, auch zugeklappt); im aufgeklappten
 * Abschnitt Chips Zusage -> Unsicher -> Absage -> ohne Antwort, darin nach
 * Nachname/Vorname (schon durch groupingSections() sortiert). Alphabetisch
 * gibt es nur einen Abschnitt ohne Kopfzeile. Die Namen liefert der Server
 * nur bei names_visible bzw. für Manager -- hier wird alles gezeigt, was
 * in item.members ankommt. Wer in mehreren Abschnitten steht
 * (Gruppe/Untergruppe), erscheint mehrfach -- groupingDuplicateCount() macht
 * das sichtbar (Spec 6.4).
 */
function responseNamesHtml(members, appointmentId) {
    const stages = groupingAvailableStages(members);
    const stage  = groupingStored(GROUPING_KEY_RESPONSES, stages, 'group');
    // "Ohne Gruppe" nur bei der Stufe 'group' -- bei 'subgroup' zeigt der
    // Sammelabschnitt das eingestellte Wort (z. B. "Ohne Register").
    const emptyLabel = stage === 'subgroup' ? `Ohne ${subgroupLabel()}` : 'Ohne Gruppe';
    const sections = groupingSections(members, stage, emptyLabel);
    const duplicates = groupingDuplicateCount(members, stage);

    let hint = '';
    if (duplicates > 0) {
        const text = duplicates === 1 ? '1 Mitglied steht' : `${duplicates} Mitglieder stehen`;
        hint = `<p class="list-grouping-hint">${text} in mehreren Abschnitten.</p>`;
    }

    const sectionKey = section => `${appointmentId}:${stage}:${section.key}`;
    const grouped = stage === 'group' || stage === 'subgroup';

    const groups = sections.map(section => {
        const label = section.label === null ? 'Alle Mitglieder' : section.label;
        // Alphabetisch gibt es nur einen Abschnitt ohne Kopfzeile -- immer offen.
        const expanded = !grouped || responsesOpenSections.has(sectionKey(section));

        const chips = !expanded ? '' : RESPONSE_NAME_GROUPS.map(g => {
            const inStatus = section.members.filter(m => (m.status || null) === g.status);
            if (inStatus.length === 0) return '';

            // "+ n weitere" nur innerhalb dieses Abschnitts, nicht über die
            // Termin-Karte hinweg gezählt -- ein kleiner Abschnitt darf seine
            // "ohne Antwort" vollständig zeigen, auch wenn andere Abschnitte
            // zusammen mehr als 12 haben.
            const overflow = g.status === null && inStatus.length > RESPONSE_NAMES_OPEN_LIMIT;
            const shown = overflow ? inStatus.slice(0, RESPONSE_NAMES_OPEN_LIMIT) : inStatus;
            const moreChip = overflow
                ? `<span class="response-name-chip response-name-chip--more">+ ${inStatus.length - RESPONSE_NAMES_OPEN_LIMIT} weitere</span>`
                : '';

            return shown.map(m => responseNameChip(m, g.status)).join('') + moreChip;
        }).join('');

        // Die Zahlen der Kopfzeile kommen aus allen Mitgliedern des Abschnitts,
        // auch zugeklappt (der Balken ist die Zusammenfassung).
        const heading = grouped
            ? groupingSectionHeaderHtml({ key: sectionKey(section), label, counts: groupingStatusCounts(section.members), expanded })
            : '';

        return `<div class="response-name-group">
            ${heading}
            ${chips ? `<div class="response-name-chips">${chips}</div>` : ''}
        </div>`;
    }).join('');

    return `<details class="response-names"${responsesOpenNames.has(appointmentId) ? ' open' : ''} data-appointment-id="${appointmentId}">
        <summary><span class="response-summary-label">Wer hat geantwortet?</span></summary>
        ${responsesGroupingSwitcher(stages, stage)}${hint}
        <div class="response-names__body">${groups}</div>
    </details>`;
}

/** Fokus nach dem Neuzeichnen zurück auf den gedrückten Knopf (Tastaturbedienung). */
function renderResponsesKeepingFocus(selector) {
    renderResponses(null);
    document.getElementById('responsesList')?.querySelector(selector)?.focus();
}

/** Klick auf eine Kopfzeile: Abschnitt auf- bzw. zuklappen. */
function toggleResponseSection(key) {
    responsesOpenSections.has(key) ? responsesOpenSections.delete(key) : responsesOpenSections.add(key);
    renderResponsesKeepingFocus(`.section-head[data-key="${CSS.escape(key)}"]`);
}

/** Umschalter-Klick (Spec 6.2): merkt die Wahl und baut die Termine-Liste neu
 * auf -- kein erneuter API-Aufruf. */
window.setResponsesGrouping = function(stage) {
    responsesOpenSections.clear();
    groupingStore(GROUPING_KEY_RESPONSES, stage);
    renderResponses(null);
};

/**
 * „Bearbeiten“ am Ende einer aufgeklappten Karte (OI-125): nur fuer Verwalter
 * und nur vor Beginn -- danach haengen Erfassungen am Termin, geaendert wird
 * dann im Dashboard.
 */
function managerActionsHtml(item) {
    if (!isPwaManager() || item.started) return '';
    const id = Number(item.appointment.appointment_id);
    const off = navigator.onLine ? '' : ' disabled';
    // FI-28: Teilen nur, wenn der Server einen Text liefert (nicht an Infokarten).
    const share = item.share
        ? `<button type="button" class="response-card__share" data-appointment-id="${id}"${off}>Teilen</button>`
        : '';
    return `
        <div class="response-card__manage">
            ${share}
            <button type="button" class="response-card__edit" data-appointment-id="${id}"${off}>✎ Bearbeiten</button>
        </div>`;
}

/**
 * Teilen in Messenger (FI-28): Text ins Teilen-Menue des Geraets, sonst in die
 * Zwischenablage. Muss direkt aus dem Klick laufen -- ein await davor kostet
 * die Nutzergeste, und Safari verweigert dann das Menue. Der Link steht im Text.
 */
function shareResponseText(text) {
    if (typeof navigator.share === 'function') {
        navigator.share({ text }).catch((err) => {
            // Abbruch durch den Nutzer bleibt still. Jedes andere Scheitern
            // (etwa NotAllowedError) legt den Text wenigstens in die
            // Zwischenablage -- ohne Nutzergeste nur ein Versuch, der selbst
            // scheitern kann; die Meldung sagt dann ehrlich, was war.
            if (err?.name !== 'AbortError') {
                copyResponseText(text, true);
            }
        });
        return;
    }
    copyResponseText(text, false);
}

/**
 * Kopiert den Teilen-Text (FI-28). Rueckfall wie im Dashboard: Die
 * Clipboard-API kann fehlen oder verweigert werden, dann execCommand.
 *
 * @param {string} text
 * @param {boolean} afterShareFailed Teilen-Menue war da, ist aber gescheitert
 */
function copyResponseText(text, afterShareFailed) {
    const copied = afterShareFailed ? 'Teilen nicht möglich – Text wurde kopiert' : 'Text kopiert';
    const failed = afterShareFailed ? 'Teilen nicht möglich' : 'Teilen wird von diesem Gerät nicht unterstützt';
    const fallback = () => {
        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.className = 'share-copy-buffer';
        document.body.appendChild(area);
        area.select();
        const ok = document.execCommand('copy');
        area.remove();
        showMessage(ok ? copied : failed, ok ? 'success' : 'error');
    };
    if (navigator.clipboard?.writeText) {
        navigator.clipboard.writeText(text).then(() => showMessage(copied, 'success'), fallback);
        return;
    }
    fallback();
}

/**
 * Karte eines Termins ohne Rueckmeldung. Aufklappbar nur, wenn es eine
 * Beschreibung gibt -- eine Probe ohne Beschreibung bleibt eine ruhige Zeile.
 */
function infoCardHtml(item) {
    const apt = item.appointment;
    const id = Number(apt.appointment_id);
    const color = safeHexColor(apt.color);
    const kopf = `
        <div class="response-card__head">
            <strong>${escapeHtml(apt.title)}</strong>
            <span>${escapeHtml(formatResponseCardHead(apt.date, apt.start_time, apt.end_time))}</span>
        </div>
        <div class="response-card__meta">${responseLocationHtml(apt.location)}${excuseChipHtml(item)}</div>`;

    // Seit 1.12.0 immer aufklappbar: Der Koerper traegt die Entschuldigung,
    // auch bei einem Termin ohne Beschreibung.
    return `
        <details class="response-card response-card--info" data-appointment-id="${id}" data-expandable style="border-left-color: ${color}"${responsesExpanded.has(id) ? ' open' : ''}>
            <summary class="response-card__summary">${kopf}</summary>
            <div class="response-card__body">
                <div class="response-card__type">${escapeHtml(apt.type_name || '')}</div>
                ${apt.description ? `<div class="response-card__desc">${escapeHtml(apt.description)}</div>` : ''}
                ${excuseSectionHtml(item)}
                ${managerActionsHtml(item)}
            </div>
        </details>`;
}

/**
 * Stand der eigenen Entschuldigung als Chip im Kartenkopf -- sichtbar schon an
 * der zugeklappten Karte. Ohne Antrag kein Chip: Bei einem Termin ohne
 * Rueckmeldung ist Hingehen der Normalfall, nichts ist "offen".
 */
function excuseChipHtml(item) {
    // Ohne Anwesenheit antwortet exceptions mit 403 (OI-62, Etappe 2): nur der Beginn bleibt
    if (!pwaFeatureOn('attendance')) return item.started ? '<span class="response-chip response-chip--muted">hat begonnen</span>' : '';
    const status = item.own_absence?.status;
    if (status === 'pending')  return '<span class="response-chip response-chip--maybe">⏳ Entschuldigung beantragt</span>';
    if (status === 'approved') return '<span class="response-chip response-chip--no">✗ entschuldigt</span>';
    if (status === 'rejected') return '<span class="response-chip response-chip--muted">Entschuldigung abgelehnt</span>';
    if (item.started)          return '<span class="response-chip response-chip--muted">hat begonnen</span>';
    return '';
}

/**
 * Entschuldigen an der Infokarte (seit 1.12.0): bis Terminbeginn beantragen,
 * mit Begruendung als Pflicht, solange offen zurueckziehen. Nach einer
 * Ablehnung ist ein neuer Antrag moeglich -- dieselbe Regel wie im Server.
 *
 * Die Begruendung steht in .response-comment wie die Bemerkung der
 * Rueckmeldekarte: So uebersteht ein angefangener Text das Neuladen der
 * Liste ueber dieselbe Entwurfslogik.
 */
function excuseSectionHtml(item) {
    if (!pwaFeatureOn('attendance')) return '';
    const id = Number(item.appointment.appointment_id);
    const absence = item.own_absence;
    const off = navigator.onLine ? '' : ' disabled';

    if (absence?.status === 'approved') {
        return '<div class="response-excuse"><p class="response-excuse__state">Deine Entschuldigung ist genehmigt.</p></div>';
    }

    if (absence?.status === 'pending') {
        return `
            <div class="response-excuse">
                <p class="response-excuse__state">Deine Entschuldigung wartet auf Freigabe.</p>
                <button type="button" class="response-excuse__withdraw" data-appointment-id="${id}" data-exception-id="${absence.exception_id}"${off}>Zurückziehen</button>
            </div>`;
    }

    // Kein offener Antrag: nach Beginn nichts mehr anbieten
    if (item.started) {
        return absence?.status === 'rejected'
            ? '<div class="response-excuse"><p class="response-excuse__state">Deine Entschuldigung wurde abgelehnt.</p></div>'
            : '';
    }

    const hinweis = absence?.status === 'rejected'
        ? '<p class="response-excuse__state">Deine Entschuldigung wurde abgelehnt. Du kannst eine neue einreichen.</p>'
        : '';

    return `
        <div class="response-excuse">
            ${hinweis}
            <div class="response-comment">
                <textarea rows="2" maxlength="255" placeholder="Begründung (Pflicht)"${off}></textarea>
                <small>Bis Terminbeginn möglich. Die Entschuldigung muss freigegeben werden.</small>
                <button type="button" class="response-excuse__submit" data-appointment-id="${id}"${off}>Entschuldigen</button>
            </div>
        </div>`;
}

function responseCardHtml(item) {
    const apt = item.appointment;
    const id = Number(apt.appointment_id);
    const status = item.own ? item.own.status : null;
    const pendingStatus = pendingStatusFor(id);
    const offline = !navigator.onLine;
    const off = offline ? ' disabled' : '';
    // apt.color kommt vom Server frei waehlbar (Terminart-Einstellung) --
    // nur ein gueltiger Hexwert darf ungemaskiert in ein style-Attribut.
    const color = safeHexColor(apt.color);

    const deadlinePassed = new Date(item.settings.deadline.replace(' ', 'T')) < new Date();
    const deadlineText = deadlinePassed
        ? 'Frist abgelaufen'
        : `Rückmeldung bis ${formatResponseDeadline(item.settings.deadline)}`;

    // Vorgemerkte, aber noch nicht gespeicherte Absage sichtbar machen (G6) --
    // sonst wirkt der Absage-Knopf unbeteiligt, waehrend im Hintergrund schon
    // eine Begruendung erwartet wird.
    const isPendingNo = pendingStatus === 'no';

    const buttons = ['yes', 'maybe', 'no'].map(s =>
        `<button type="button" class="response-btn response-btn--${s}${status === s ? ' is-active' : ''}${s === 'no' && isPendingNo ? ' is-pending' : ''}" data-appointment-id="${id}" data-status="${s}"${off}>${RESPONSE_LABELS[s]}</button>`
    ).join('');

    const names = item.members ? responseNamesHtml(item.members, id) : '';

    const s = item.summary;
    const lateMarker = (item.own?.status === 'no' && item.own?.is_late)
        ? ' <span class="response-late">kurzfristig</span>' : '';

    // "Bemerkung" bleibt zugeklappt (Nutzer-Entscheidung: Details erst auf
    // Wunsch), ausser: eine vorgemerkte, noch nicht gespeicherte Absage
    // braucht eine Begruendung, oder der letzte Speicherversuch scheiterte.
    // Ein Entwurf oeffnet sie ueber renderResponses() (dort steht der
    // gespeicherte Serverstand noch nicht zur Verfuegung). Einmal offen
    // (automatisch oder vom Nutzer) bleibt sie es, bis der Nutzer selbst
    // zuklappt -- responsesOpenComments ist die alleinige Quelle dafuer.
    if (isPendingNo || responsesSaveFailed.has(id)) {
        responsesOpenComments.add(id);
    }
    const commentOpen = responsesOpenComments.has(id);
    const hasSavedComment = !!(item.own?.comment);
    const placeholder = item.settings.require_excuse && (status === 'no' || isPendingNo)
        ? 'Begründung (Pflicht)'
        : 'Bemerkung (optional)';
    const saveLabel = isPendingNo ? 'Absage mit Begründung speichern' : 'Bemerkung speichern';

    // Nach Beginn nimmt der Server keine eigene Antwort mehr an -- Knoepfe
    // und Bemerkung entfallen, die Karte bleibt bis Tagesende zum Nachsehen.
    const started = !!item.started;
    const ring = status === null && !deadlinePassed && !started;

    return `
        <details class="response-card${ring ? ' is-open' : ''}" data-appointment-id="${id}" data-expandable style="border-left-color: ${color}"${responsesExpanded.has(id) ? ' open' : ''}>
            <summary class="response-card__summary">
                <div class="response-card__head">
                    <strong>${escapeHtml(apt.title)}</strong>
                    <span>${escapeHtml(formatResponseCardHead(apt.date, apt.start_time, apt.end_time))}</span>
                </div>
                <div class="response-card__meta">${responseLocationHtml(apt.location)}${responseChipHtml(item, deadlinePassed)}</div>
                ${responseBarHtml(item.summary)}
            </summary>
            <div class="response-card__body">
                <div class="response-card__type">${escapeHtml(apt.type_name || '')}</div>
                ${apt.description ? `<div class="response-card__desc">${escapeHtml(apt.description)}</div>` : ''}
                ${started ? '' : `<div class="response-segment">${buttons}</div>`}
                <div class="response-status">
                    <span class="response-status__deadline${deadlinePassed ? ' is-passed' : ''}">${escapeHtml(deadlineText)}</span>
                    <span class="response-count-row">${responseCountChipsHtml(s)}</span>${lateMarker}
                </div>
                ${started ? '' : `
                <details class="response-comment-details"${commentOpen ? ' open' : ''} data-appointment-id="${id}">
                    <summary>Bemerkung${hasSavedComment ? ' 💬' : ''}</summary>
                    <div class="response-comment">
                        <textarea rows="2" maxlength="255" placeholder="${placeholder}"${off}>${escapeHtml(item.own?.comment ?? '')}</textarea>
                        ${item.settings.require_excuse ? '<small>Eine Absage wird als Entschuldigung eingereicht.</small>' : ''}
                        <button type="button" class="response-comment__save" data-appointment-id="${id}"${off}>${saveLabel}</button>
                    </div>
                </details>`}
                ${names}
                ${offline && !started ? '<div class="response-card__offline">Ohne Netz ist keine Rückmeldung möglich.</div>' : ''}
                ${managerActionsHtml(item)}
            </div>
        </details>`;
}

async function onResponsesClick(event) {
    const btn = event.target.closest('button');
    if (!btn || btn.disabled) return;

    if (!btn.dataset.appointmentId) return; // z. B. Abschnittsknöpfe: eigener Klickweg über dataActions
    const appointmentId = Number(btn.dataset.appointmentId);
    if (responsesInFlight.has(appointmentId)) return; // Speichert schon -- Doppeltipp ignorieren.

    const item = upcomingResponses.find(i => Number(i.appointment.appointment_id) === appointmentId);
    if (!item) return;

    // Bearbeiten (OI-125) -- vor allem anderen: Die Kommentarlogik unten
    // setzt eine Rueckmeldekarte mit Bemerkungsfeld voraus.
    if (btn.classList.contains('response-card__edit')) {
        showEditAppointmentModal('responses', appointmentId);
        return;
    }

    // Teilen (FI-28) -- ebenfalls vor jedem await, wegen der Nutzergeste.
    if (btn.classList.contains('response-card__share')) {
        if (item.share?.text) shareResponseText(item.share.text);
        return;
    }

    // Entschuldigung an der Infokarte (seit 1.12.0) -- eigene Wege, die
    // Infokarte hat weder Antwortknoepfe noch "Bemerkung".
    if (btn.classList.contains('response-excuse__submit')) {
        await submitExcuse(item, btn.closest('.response-card'));
        return;
    }
    if (btn.classList.contains('response-excuse__withdraw')) {
        withdrawExcuse(item, Number(btn.dataset.exceptionId));
        return;
    }

    const card = btn.closest('.response-card');
    const detailsEl = card.querySelector('.response-comment-details');
    const textarea = detailsEl.querySelector('textarea');
    const comment = textarea.value.trim();

    if (btn.classList.contains('response-btn')) {
        const status = btn.dataset.status;

        if (status === 'no' && item.settings.require_excuse && comment === '') {
            // Antwort ist noch nicht gespeichert (own bleibt null) -- die
            // gewuenschte Absage merkt sich responsesPending, damit
            // "Bemerkung speichern" gleich weiss, welchen Status es sendet.
            responsesPending.set(appointmentId, status);
            responsesOpenComments.add(appointmentId);
            detailsEl.open = true;
            textarea.placeholder = 'Begründung (Pflicht)';
            textarea.focus();
            showMessage('Bitte zuerst eine Begründung für die Absage eintragen', 'error');
            return;
        }

        // Eine vorgemerkte Absage gilt nur, solange "Absage" tatsaechlich der
        // naechste gesendete Status ist. Tippt der Nutzer stattdessen
        // Zusage/Unsicher, verfaellt die Vormerkung sofort -- schon VOR dem
        // PUT, nicht erst nach dessen Erfolg (G7).
        if (status !== 'no') {
            responsesPending.delete(appointmentId);
        }

        // Wechsel von einer Absage zu Zusage/Unsicher: die Begruendung der
        // Absage haengt sonst unveraendert an der neuen Antwort. Nur loeschen,
        // wenn sie seither nicht bearbeitet wurde -- eine bewusst angepasste
        // Bemerkung bleibt stehen.
        const previousStatus = item.own ? item.own.status : null;
        const previousComment = item.own?.comment ?? '';
        const effectiveComment = (status !== 'no' && previousStatus === 'no' && comment === previousComment)
            ? ''
            : comment;

        await submitResponse(item, status, effectiveComment, card);
    } else if (btn.classList.contains('response-comment__save')) {
        // Eine vorgemerkte Absage geht vor: wer bei bestehender Zusage auf
        // "Absage" tippt, dann eine Begruendung eintippt und speichert, will
        // die Absage speichern -- nicht die alte Zusage bestaetigen.
        const targetStatus = pendingStatusFor(appointmentId) || item.own?.status;
        if (!targetStatus) {
            showMessage('Bitte zuerst Zusage, Unsicher oder Absage wählen', 'error');
            return;
        }
        await submitResponse(item, targetStatus, comment, card);
    }
}

/**
 * Reicht die Entschuldigung einer Infokarte ein (seit 1.12.0). Danach wird die
 * Liste frisch geladen: Die Karte zeigt den Stand, den der Server kennt, statt
 * einen, den die PWA sich zusammenreimt.
 */
async function submitExcuse(item, card) {
    if (!pwaFeatureOn('attendance')) return;
    const key = Number(item.appointment.appointment_id);
    const textarea = card?.querySelector('.response-comment textarea');
    const reason = textarea ? textarea.value.trim() : '';

    if (reason === '') {
        showMessage('Bitte eine Begründung angeben', 'error');
        textarea?.focus();
        return;
    }
    if (!userData?.member_id) {
        showMessage('Mit diesem Konto ist kein Mitglied verknüpft', 'error');
        return;
    }

    responsesInFlight.add(key);
    card?.querySelectorAll('button, textarea').forEach(el => { el.disabled = true; });

    try {
        const result = await apiCall('exceptions', 'POST', {
            member_id: userData.member_id,
            appointment_id: key,
            exception_type: 'absence',
            reason
        });

        if (!result.success) {
            showMessage(result.error || 'Entschuldigung konnte nicht eingereicht werden', 'error');
            card?.querySelectorAll('button, textarea').forEach(el => { el.disabled = !navigator.onLine; });
            return;
        }

        if (textarea) textarea.value = '';   // kein Entwurf mehr -- er ist eingereicht
        showMessage('✓ Entschuldigung eingereicht (wartet auf Freigabe)', 'success');
    } finally {
        responsesInFlight.delete(key);
    }

    await loadResponses();
}

/** Zieht eine offene Entschuldigung zurueck -- nach Rueckfrage, sie ist dann weg. */
function withdrawExcuse(item, exceptionId) {
    if (!exceptionId || !pwaFeatureOn('attendance')) return;

    showNavigationConfirm(
        'Entschuldigung zurückziehen?',
        `Der Antrag zu „${item.appointment.title}“ wird gelöscht.`,
        async () => {
            const result = await apiCall('exceptions', 'DELETE', null, { id: exceptionId });
            if (!result.success) {
                showMessage(result.error || 'Entschuldigung konnte nicht zurückgezogen werden', 'error');
                return;
            }
            showMessage('Entschuldigung zurückgezogen', 'success');
            await loadResponses();
        }
    );
}

async function submitResponse(item, status, comment, card) {
    const id = item.appointment.appointment_id;
    const key = Number(id);
    const generation = responsesGeneration;

    if (responsesInFlight.has(key)) return;
    responsesInFlight.add(key);
    refreshResponseCardState(card);

    try {
        const result = await apiCall('appointment_responses', 'PUT',
            { status, comment: comment || null }, { appointment_id: id });

        // Abgemeldet oder neu gestartet, waehrend die Anfrage unterwegs war --
        // weder upcomingResponses noch das DOM (gehoert zur alten Ansicht)
        // noch anfassen.
        if (generation !== responsesGeneration) return;

        if (!result.success) {
            // Fehlschlag oeffnet die Bemerkung, sonst verschwindet die
            // Fehlermeldung hinter einer zugeklappten Karte (Nutzer-Vorgabe).
            responsesSaveFailed.add(key);
            responsesOpenComments.add(key);
            if (card && card.isConnected) {
                const detailsEl = card.querySelector('.response-comment-details');
                if (detailsEl) detailsEl.open = true;
            }
            showMessage(result.error || 'Rückmeldung konnte nicht gespeichert werden', 'error');
            return;
        }

        const index = upcomingResponses.findIndex(i => Number(i.appointment.appointment_id) === key);
        if (index >= 0) upcomingResponses[index] = result.data;

        responsesPending.delete(key);
        responsesSaveFailed.delete(key);

        // VOR dem Neuaufbau freigeben (K1): renderResponses() ersetzt die
        // Karte durch einen neuen Knoten und ruft an seinem Ende
        // refreshAllResponseCards() auf. Bliebe der Schluessel bis danach in
        // responsesInFlight, wuerde genau dieser Aufruf die frisch gebaute
        // Karte fuer immer gesperrt lassen.
        responsesInFlight.delete(key);

        updateResponsesBadge();
        renderResponses(key);
        saveAppointmentsSnapshot();
        showMessage('Rückmeldung gespeichert', 'success');
    } finally {
        // Bei Fehler bleibt die alte Karte stehen und wird hier freigegeben;
        // bei Erfolg ist das delete() bereits oben passiert (hier idempotent).
        // refreshAllResponseCards() statt refreshResponseCardState(card): nach
        // einem Neuaufbau ist "card" ein losgeloester alter Knoten
        // (isConnected === false), an dem nichts mehr sichtbar waere. Bei
        // gewechselter Generation gehoert die Karte nicht mehr zur aktuellen
        // Ansicht -- responsesInFlight wurde bereits durch resetResponsesTab()
        // geleert, hier nichts mehr anfassen.
        if (generation === responsesGeneration) {
            responsesInFlight.delete(key);
            refreshAllResponseCards();
        }
    }
}

// ========================================
// TAB MANAGEMENT
// ========================================
function initTabs() {
    const tabButtons = document.querySelectorAll('.tab-button');
    const tabContents = document.querySelectorAll('.tab-content');

    // Der Erfassen-Tab ist beim Start offen. initWorktime() lief in Stufe 2
    // von startSession() bereits durch, worktimeActivities ist also gefuellt
    // und availableIntents() liefert die richtige Antwort.
    applyPwaFeatureTabs();
    initCaptureTab();

    // Rueckmeldungen laden im Hintergrund; der Tab erscheint erst mit Inhalt.
    initResponsesTab();

    tabButtons.forEach(button => {
        bindOnce(button, 'click', () => {
            const targetTab = button.dataset.tab;
            
            // Deaktiviere alle
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));
            
            // Aktiviere gewählten Tab
            button.classList.add('active');
            document.querySelector(`.tab-content[data-tab="${targetTab}"]`).classList.add('active');
            
            // Scanner stoppen, sobald der Erfassen-Tab verlassen wird.
            // Aufraeumen einer Code-Umleitung entfaellt: es gibt keine mehr.
            if (targetTab !== 'capture') {
                stopScannerIfRunning();
                stopNFCReader();
            }

            // Lade Daten wenn nötig
            if (targetTab === 'capture') {
                debug.log("Entering Capture");
                enterCaptureTab();
            }
            else if (targetTab === 'stats') {
                debug.log("Loading Stats");
                loadStatistics();
            }
            else if (targetTab === 'responses') {
                debug.log("Loading Responses");
                loadResponses();
            }
            else if(targetTab === 'history')
            {
                debug.log("Loading History");
                loadHistory();
            }
            else if(targetTab === 'attendance-list')
            {
                debug.log("Loading Attendance List");
                // FI-24: Beim Oeffnen gilt "Anwesenheit", die Zahl am Umschalter
                // kommt frisch (Spec: geladen beim Oeffnen des Tabs). Die Liste
                // laedt der Handler unten ohnehin neu -- setAttendanceView() soll es
                // nicht ein zweites Mal tun.
                attendanceListStale = false;
                setAttendanceView('attendance');
                loadPendingRequests({ countOnly: true });
                loadAttendanceAppointments().then(() => {
                    // Stelle gespeicherte Auswahl wieder her
                    if (currentEditAppointmentId) {
                        const select = document.getElementById('attendanceAppointmentFilter');
                        if (select) {
                            select.value = currentEditAppointmentId;
                            // Trigger das change Event um die Liste zu laden
                            loadAttendanceList();
                        }
                    }
                });
            }                                    
        });
    });
}


// ========================================
// STATISTICS LOADING
// ========================================

async function loadStatistics() {
    const statsLoading = document.getElementById('statsLoading');
    const statsContent = document.getElementById('statsContent');
    
    statsLoading.style.display = 'block';
    statsContent.style.display = 'none';
    
  try {
        // Hole Member-spezifische Statistik
        if (!userData || !userData.member_id) {
            throw new Error('Keine Member-ID verfügbar');
        }
        
        // Die Arbeitszeit kommt aus zwei Quellen: die bestaetigte Jahressumme
        // aus derselben Funktion, die auch den Verwendungsnachweis rechnet
        // (statistics?include=worktime), die Fussnote aus den Rohzeilen. Beide
        // nur, wenn das Mitglied ueberhaupt Zeiten erfassen darf — dieselbe
        // Bedingung, an der schon der Verlauf haengt.
        const zeigtArbeitszeit = worktimeActivities.length > 0;
        // Ohne Anwesenheit (OI-62, Etappe 2) bleibt nur der Arbeitszeitblock;
        // ohne beides ist der Tab ausgeblendet (applyPwaFeatureTabs()).
        const zeigtAnwesenheit = pwaFeatureOn('attendance');
        if (!zeigtAnwesenheit && !zeigtArbeitszeit) {
            statsLoading.style.display = 'none';
            return;
        }

        const params = {
            member_id: userData.member_id,
            year: currentStatsYear
        };
        if (zeigtArbeitszeit) {
            params.include = 'worktime';
        }

        const zeitAbruf = zeigtArbeitszeit
            ? apiCall('work_sessions', 'GET', null, {
                  member_id: userData.member_id,
                  year: currentStatsYear
              })
            : Promise.resolve(null);

        // Parallel, damit der Tab nicht zweimal nacheinander wartet.
        const [result, sessions] = await Promise.all([
            apiCall('statistics', 'GET', null, params),
            zeitAbruf
        ]);

         if (!result.success) {
            throw new Error(result.error);
        }

        const stats = result.data;
        
        // Debug
        debug.log('Statistics:', stats); 

        // Zeige Jahr an
        document.getElementById('currentYear').textContent = currentStatsYear;
        
        // Zeige Statistiken an -- Quote, Termine und Gruppen nur mit Anwesenheit
        setStatsAttendanceVisible(zeigtAnwesenheit);
        if (zeigtAnwesenheit) {
            displayStatistics(stats);
        }

        // Der Arbeitszeitblock haengt an einem zweiten Abruf. Scheitert der,
        // bleibt die Hauptzahl stehen und nur die Fussnote fehlt — ein
        // Nebenabruf darf die Seite nicht kippen.
        displayWorktimeStats(
            zeigtArbeitszeit ? (stats.worktime || null) : null,
            (sessions && sessions.success && Array.isArray(sessions.data))
                ? sessions.data
                : []
        );

        // Zeige Inhalt
        statsLoading.style.display = 'none';
        statsContent.style.display = 'block';
        
    } catch (error) {
        debug.error('Fehler beim Laden der Statistik:', error);
        showMessage('Statistik konnte nicht geladen werden', 'error');
        statsLoading.innerHTML = '<p style="color: #e74c3c;">❌ Fehler beim Laden</p>';
    }
}

// ========================================
// STATISTICS DISPLAY
// ========================================
/** Quote, Terminzahl und Gruppenübersicht gehören zur Anwesenheit (OI-62, Etappe 2). */
function setStatsAttendanceVisible(visible) {
    ['statsAttendanceCards', 'statsGroupsSection'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = visible ? '' : 'none';
    });
}

function displayStatistics(stats) {
    if (!stats || !stats.summary) {
        document.getElementById('statAttendanceRate').textContent = '0%';
        document.getElementById('statTotalAppointments').textContent = '0';
        // Ohne Zahl kein Balken: ein leerer Trog unter "0%" behauptet eine
        // Einordnung, die es nicht gibt.
        setAttendanceBar(null, null);
        document.getElementById('groupsList').innerHTML = '<p style="text-align: center; color: #999; padding: 20px;">Keine Daten verfügbar</p>';
        return;
    }
    
    const summary = stats.summary;
    
    // 1. Anwesenheitsquote
    const attendanceRate = summary.overall_average || 0;
    document.getElementById('statAttendanceRate').textContent = `${attendanceRate.toFixed(1)}%`;
    setAttendanceBar(attendanceRate, pwaRateBands(stats));
    
    // 2. Gesamtanzahl Termine
    const totalAppointments = summary.total_appointments || 0;
    document.getElementById('statTotalAppointments').textContent = totalAppointments;
    
    // 4. Gruppen-Übersicht
    displayGroupStats(stats);
}

/**
 * Zeigt die Arbeitszeit des Jahres.
 *
 * Die grosse Zahl ist die bestaetigte Summe — dieselbe, die in den
 * Verwendungsnachweis eingeht. Die Fussnote darunter erklaert, was noch nicht
 * mitzaehlt. Beides zusammen beantwortet „wie viel habe ich geleistet" ohne
 * die Frage offen zu lassen, wo die fehlenden Stunden geblieben sind.
 *
 * @param worktime  Block aus statistics?include=worktime, oder null, wenn das
 *                  Mitglied gar keine Zeiten erfassen darf
 * @param sessions  Rohzeilen aus work_sessions fuer dasselbe Jahr
 */
function displayWorktimeStats(worktime, sessions) {
    const box  = document.getElementById('worktimeStats');
    const body = document.getElementById('worktimeStatsBody');
    if (!box || !body) return;

    // Kein Block fuer Mitglieder ohne Zeiterfassung: Ein dauerhaftes „0:00 h"
    // waere fuer sie nur Rauschen.
    if (!worktime) {
        box.style.display = 'none';
        body.innerHTML = '';
        return;
    }

    const summary   = worktime.summary || {};
    const minuten   = parseInt(summary.total_minutes, 10) || 0;
    const sitzungen = parseInt(summary.sessions, 10) || 0;

    // Dieselbe Statusaufteilung wie updateWorktimeStats() im Dashboard:
    // bestaetigt zaehlt, eingereicht wartet, abgelehnt zaehlt nie.
    const wartend = sessions.filter(s => s.status === 'submitted' && s.end_time);
    const wartendeMinuten = wartend.reduce(
        (summe, s) => summe + (parseInt(s.duration_minutes, 10) || 0), 0);
    const abgelehnt = sessions.filter(s => s.status === 'rejected').length;

    box.style.display = 'block';

    // Ein Jahr ganz ohne Sitzungen bekommt eine ruhige Zeile statt einer Null
    // ueber einer leeren Liste.
    if (minuten === 0 && wartend.length === 0 && abgelehnt === 0) {
        body.innerHTML =
            `<div class="worktime-empty">Keine Stunden in ${currentStatsYear}</div>`;
        return;
    }

    const note = worktimeStatsNote(wartendeMinuten, wartend.length, abgelehnt);

    // Bei gesetztem member_id enthaelt members hoechstens einen Eintrag; leer
    // ist es genau dann, wenn im Jahr nichts bestaetigt wurde.
    const aktivitaeten = ((worktime.members || [])[0] || {}).by_activity || [];

    const zeilen = [...aktivitaeten]
        .sort((a, b) => (parseInt(b.minutes, 10) || 0) - (parseInt(a.minutes, 10) || 0))
        .map(a => `
            <div class="worktime-activity">
                <span>${activityDot(activityColor(a.activity_id))}${escapeHtml(a.activity_name || 'Tätigkeit')}</span>
                <span class="worktime-activity-time">${formatMinutes(a.minutes)}</span>
            </div>`)
        .join('');

    body.innerHTML = `
        <div class="worktime-total">${formatMinutes(minuten)}</div>
        <div class="worktime-total-label">bestätigt · ${sitzungen} ${sitzungen === 1 ? 'Sitzung' : 'Sitzungen'}</div>
        ${note ? `<div class="worktime-note">${note}</div>` : ''}
        ${zeilen ? `<div class="worktime-activities">${zeilen}</div>` : ''}
    `;
}


// ========================================
// GROUP STATS DISPLAY
// ========================================

/** Vorgabe, wenn die Antwort keine Baender traegt. */
const PWA_RATE_BANDS_DEFAULT = { mid: 40, fair: 60, good: 80 };

/** Die Schwellen aus der Statistik-Antwort, defensiv geprueft und sortiert. */
function pwaRateBands(stats) {
    const bands = stats && stats.rate_bands ? stats.rate_bands : null;

    if (!bands) {
        return PWA_RATE_BANDS_DEFAULT;
    }

    const namen = ['mid', 'fair', 'good'];
    const werte = namen
        .map(k => parseInt(bands[k], 10))
        .map((w, i) => (Number.isInteger(w) && w >= 1 && w <= 99)
            ? w
            : PWA_RATE_BANDS_DEFAULT[namen[i]]);

    werte.sort((a, b) => a - b);

    return { mid: werte[0], fair: werte[1], good: werte[2] };
}

/**
 * Faerbt den Balken unter der Anwesenheitsquote.
 *
 * Die Zahl darueber bleibt bewusst schwarz -- in dieser Groesse liest sie
 * sich gefaerbt schlechter. Die Einordnung in die vier Baender uebernimmt
 * allein der Balken, mit denselben Schwellen wie die Gruppenliste darunter
 * und die Tabelle im Dashboard.
 *
 * @param rate   Quote in Prozent, oder null, wenn es keine gibt
 * @param bands  Schwellen aus pwaRateBands(), oder null
 */
function setAttendanceBar(rate, bands) {
    const trog = document.getElementById('statAttendanceBar');
    const fill = document.getElementById('statAttendanceBarFill');
    if (!trog || !fill) return;

    if (rate === null || bands === null) {
        trog.hidden = true;
        fill.className = 'stat-bar-fill';
        fill.style.width = '0';
        return;
    }

    // Gegen Ausreisser aus der Antwort: eine Breite jenseits von 0..100
    // waere im Trog nicht sichtbar, im Zweifel aber irrefuehrend.
    const breite = Math.max(0, Math.min(100, rate));

    trog.hidden = false;
    fill.className = `stat-bar-fill ${pwaRateBand(rate, bands)}`;
    fill.style.width = `${breite}%`;
}

/** Dieselben vier Klassen wie im Dashboard (statistics.js: rateBand). */
function pwaRateBand(rate, bands) {
    if (rate < bands.mid)  return 'rate-low';
    if (rate < bands.fair) return 'rate-mid';
    if (rate < bands.good) return 'rate-fair';
    return 'rate-good';
}

function displayGroupStats(stats) {
    const groupsList = document.getElementById('groupsList');
    
    // Prüfe ob groups vorhanden sind
    if (!stats.statistics  || stats.statistics.length === 0) {
        groupsList.innerHTML = `
            <div class="groups-empty">
                <div class="empty-icon">📊</div>
                <p>Keine Gruppendaten für ${currentStatsYear} verfügbar</p>
            </div>
        `;
        return;
    }
    
    // Sortiere Gruppen nach Namen
    const sortedGroups = [...stats.statistics].sort((a, b) => 
        a.group_name.localeCompare(b.group_name)
    );
    
    // Rendere Gruppen-Liste - verwende Daten direkt aus API
    groupsList.innerHTML = sortedGroups.map(group => {
        // Die API liefert bereits die Daten für das angemeldete Mitglied
        const member = group.members[0]; // Nur ein Mitglied (das angemeldete)        
        const groupName = group.group_name || 'Ohne Gruppe';
        const appointments = member.total_appointments || 0;
        const attended = member.attended || 0;
        const attendanceRate = member.attendance_rate || 0;
        
        // Faerbung nach denselben vier Baendern wie das Dashboard. Die PWA
        // hatte bis 1.9.0 eine eigene Skala (50/75, drei Stufen, feste
        // Hex-Werte): Dasselbe Mitglied mit 55 Prozent erschien hier orange
        // und im Dashboard gelb. Die Schwellen kommen jetzt aus der Antwort
        // (rate_bands) und damit aus den Einstellungen.
        const bandKlasse = pwaRateBand(attendanceRate, pwaRateBands(stats));
        
        return `
            <div class="group-item">
                <div class="group-header">
                    <div class="group-name">${escapeHtml(groupName)}</div>
                    <div class="group-rate ${bandKlasse}">${attendanceRate.toFixed(1)}%</div>
                </div>
                <div class="group-details">
                    <span class="group-stat">📅 ${appointments} Termin${appointments !== 1 ? 'e' : ''}</span>
                    <span class="group-stat">✓ ${attended} anwesend</span>
                </div>
            </div>
        `;
    }).join('');
}

// ========================================
// YEAR NAVIGATION
// ========================================
function initYearNavigation() {
    bindOnce(document.getElementById('prevYear'), 'click', async () => {
        currentStatsYear--;
        await loadStatistics();
    });

    bindOnce(document.getElementById('nextYear'), 'click', async () => {
        currentStatsYear++;
        await loadStatistics();
    });
}

// ========================================
// UTILITY
// ========================================

function translateStatus(status) {
    const translations = {
        'present': 'Anwesend',
        'excused': 'Entschuldigt'
    };
    return translations[status] || status;
}

/**
 * Antrag und Arbeitszeit durchlaufen dieselbe Freigabe, hiessen im Verlauf
 * aber verschieden („Ausstehend" gegen „Wartet auf Freigabe"). In einer
 * gemeinsamen Zeitachse liest sich das wie zwei verschiedene Sachverhalte,
 * darum ein Wortlaut fuer beide.
 *
 * „Anwesend" und „Entschuldigt" bleiben, wie sie sind: sie beschreiben nicht
 * den Bearbeitungsstand, sondern die Tatsache selbst.
 */
const FREIGABE_STATUS = {
    'pending':   'Wartet auf Freigabe',
    'submitted': 'Wartet auf Freigabe',
    'approved':  'Bestätigt',
    'confirmed': 'Bestätigt',
    'rejected':  'Abgelehnt'
};

function translateExceptionStatus(status) {
    return FREIGABE_STATUS[status] || status;
}

function translateWorkSessionStatus(status) {
    return FREIGABE_STATUS[status] || status;
}

function formatDate(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    
    return `${year}-${month}-${day}`;
}

function formatDateTime(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    const seconds = String(date.getSeconds()).padStart(2, '0');
    
    return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
}

/**
 * Eine Farbe aus der Datenbank, nur wenn sie ein Hexwert ist (1.11.3).
 *
 * Farben landen in style-Attributen. escapeHtml() haelt dort zwar das
 * Attribut zusammen, laesst aber beliebiges CSS durch.
 *
 * Dieselbe Regel wie safeTypeColor() im Dashboard (OI-108): nur gueltige
 * CSS-Hexlaengen 3, 4, 6, 8 -- 5 und 7 verwirft der Browser wortlos, der
 * Randakzent fehlte dann ganz. Sonst die gemeinsame Ersatzfarbe
 * --type-color-none (Wert wie in css/variables.css). Der Rueckgabewert ist
 * nicht immer ein Hexwert und taugt nicht fuer Farbrechnungen.
 */
function safeHexColor(color) {
    return /^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i.test(color || '') ? color : 'var(--type-color-none)';
}

function getTypeColor(typeName) {
    if (!typeName || appointmentTypes.length === 0) {
        return safeHexColor(null);
    }

    // Finde Type in appointmentTypes Array
    const type = appointmentTypes.find(t =>
        t.type_name === typeName ||
        t.type_name.toLowerCase() === typeName.toLowerCase()
    );

    return safeHexColor(type ? type.color : null);
}

/** Hinweisband der Demo-Installation. Fester Text, keine Daten aus der Antwort. */
function showDemoBanner() {
    if (document.querySelector('.demo-banner')) {
        return;
    }

    const banner = document.createElement('div');
    banner.className = 'demo-banner';
    banner.setAttribute('role', 'status');
    banner.textContent = 'Demo — erfundene Daten, stündlicher Reset, Funktion eingeschränkt.';

    document.body.prepend(banner);
}