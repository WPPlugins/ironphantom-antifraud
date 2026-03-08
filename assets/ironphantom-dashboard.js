/**
 * IronPhantom Dashboard JS
 * - Gestione tabella
 * - Select all
 * - Delete SERVER-SIDE
 * - Fetch dati reali (AJAX ready)
 */

console.warn('🔥 IRONPHANTOM DASHBOARD JS CARICATO');
console.log('🚨 VERSION TEST 999');

document.addEventListener('DOMContentLoaded', function () {

    /* ==============================
       SELECT ALL CHECKBOX
    ============================== */
    const selectAll = document.getElementById('ip-select-all');
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.ip-row').forEach(cb => {
                cb.checked = this.checked;
            });
        });
    }

    /* ==============================
       DELETE SELECTED (SERVER-SIDE)
    ============================== */
    const deleteBtn = document.getElementById('ip-delete');
    if (deleteBtn) {
        deleteBtn.addEventListener('click', async function () {

            const selected = document.querySelectorAll('.ip-row:checked');
            if (!selected.length) {
                alert('Seleziona almeno una transazione da eliminare.');
                return;
            }

            if (!confirm('Confermi eliminazione delle transazioni selezionate?')) {
                return;
            }

            for (const cb of selected) {
                const row = cb.closest('tr');
                if (!row) continue;

                const txId = row.dataset.txId;
                if (!txId) {
                    console.warn('[IronPhantom] tx_id mancante');
                    continue;
                }

                try {
                    const res = await fetch(IronPhantomDashboard.ajaxurl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: new URLSearchParams({
                            action: 'ironphantom_dismiss_transaction',
                            tx_id: txId,
                            nonce: IronPhantomDashboard.nonce
                        })
                    });

                    const json = await res.json();

                    if (!json || !json.success) {
                        throw new Error('Dismiss failed');
                    }

                    row.remove();

                } catch (err) {
                    console.error('[IronPhantom] dismiss error', err);
                    alert('Errore durante l’eliminazione di una transazione.');
                    return;
                }
            }
        });
    }

    /* ==============================
       EXPORT CSV
    ============================== */
    const exportBtn = document.getElementById('ip-export');
    if (exportBtn) {
        exportBtn.addEventListener('click', function () {
            exportTableToCSV('ironphantom-transactions.csv');
        });
    }

    /* ==============================
       LOAD REAL TRANSACTIONS
    ============================== */
    loadIronPhantomTransactions();

});


/* =========================================
   FETCH TRANSACTIONS FROM WP AJAX
   (NO FLASH • STABLE EMPTY STATE)
========================================= */
function loadIronPhantomTransactions() {

    if (typeof IronPhantomDashboard === 'undefined') {
        console.warn('IronPhantomDashboard non definito');
        return;
    }

    fetch(IronPhantomDashboard.ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
            action: 'ironphantom_get_transactions',
            nonce: IronPhantomDashboard.nonce
        })
    })
    .then(response => response.json())
    .then(result => {

        // 🧠 UX FIX:
        // piccolo delay intenzionale per evitare
        // il flash della tabella al refresh / cambio sezione
        setTimeout(() => {

            if (
                !result ||
                !result.success ||
                !Array.isArray(result.data) ||
                result.data.length === 0
            ) {
                // ✅ stato vuoto reale
                updateTransactionsEmptyState();
                return;
            }

            // ✅ transazioni presenti
            renderIronPhantomTransactions(result.data);
            updateTransactionsEmptyState();

        }, 400); // 🎯 sweet spot UX (300–500ms)
    })
    .catch(err => {
        console.error('Errore caricamento transazioni:', err);
        updateTransactionsEmptyState();
    });
}

/* =========================================
   TRANSACTIONS EMPTY STATE SYNC
   (Table <-> Placeholder)
========================================= */
function updateTransactionsEmptyState() {

    const tbody = document.getElementById('ip-tbody');
    const table = document.querySelector('.ip-transactions-table');
    const placeholder = document.getElementById('ip-empty-placeholder');

    if (!tbody || !table || !placeholder) return;

    // 🔒 RESET VISIVO SEMPRE
    table.style.display = 'none';
    placeholder.style.display = 'none';

    // 🔁 Stato reale deciso SOLO dai dati
    if (tbody.children.length === 0) {
        placeholder.style.display = 'block';
    } else {
        table.style.display = 'table';
    }
}


/* =========================================
   FORMAT REASONS
========================================= */
function formatReasons(reasons) {

    if (!reasons) return '';

    if (typeof reasons === 'string') {
        reasons = reasons.split(',').map(r => r.trim());
    }

    if (Array.isArray(reasons)) {
        return reasons
            .map(r => `<div class="ip-reason-line">${escapeHtml(r)}</div>`)
            .join('');
    }

    return escapeHtml(reasons);
}

function getDisplayTransactionId(tx) {

    if (tx.order_id !== undefined && tx.order_id !== null) {
        return `Order #${tx.order_id}`;
    }

    if (tx.order_id) {
        return tx.order_id;
    }

    return tx.tx_id;
}

/* =========================================
   RENDER TABLE (FIX: MAX 5 + LATEST)
========================================= */
function renderIronPhantomTransactions(transactions) {

    const tbody = document.getElementById('ip-tbody');
    if (!tbody) return;

    tbody.innerHTML = '';

    const sorted = [...transactions].sort((a, b) => {
        return new Date(b.timestamp) - new Date(a.timestamp);
    });

    const latestFive = sorted.slice(0, 5);

    latestFive.forEach(tx => {

        const tr = document.createElement('tr');

        // ✅ tx_id necessario per dismiss server-side
        tr.dataset.txId = tx.tx_id || tx.order_id || '';

        // 🔐 PASSWORD STATUS
        const passwordStatus =
            tx.password_compromessa === 1 || tx.password_compromessa === '1'
                ? '<span class="pwd-compromised">COMPROMISED</span>'
                : '<span class="pwd-safe">SAFE</span>';

        tr.innerHTML = `
            <td>
                <input type="checkbox" class="ip-checkbox ip-row">
            </td>

            <td class="transaction-id">
                ${
                    tx.order_id
                        ? `<a href="${IronPhantomDashboard.admin_url}post.php?post=${tx.order_id}&action=edit"
                             target="_blank" rel="noopener">
                             ${escapeHtml(getDisplayTransactionId(tx))}
                           </a>`
                        : escapeHtml(getDisplayTransactionId(tx))
                }
            </td>

            <td class="transaction-date">
                ${tx.timestamp ? formatDate(tx.timestamp) : '—'}
            </td>

            <!-- 🌐 IP -->
            <td class="transaction-ip">
                ${escapeHtml(tx.ip)}
            </td>

            <!-- 🔐 PASSWORD STATUS -->
            <td class="transaction-password-status">
                ${passwordStatus}
            </td>

            <td class="transaction-amount">
                ${escapeHtml(tx.amount)}
            </td>

            <td class="transaction-reasons">
                ${formatReasons(tx.motivi || tx.reasons)}
            </td>

            <td>
                <span class="transaction-status-${tx.ip_risk_level || tx.level}">
                    ${escapeHtml(tx.status)}
                </span>
            </td>
        `;

        tbody.appendChild(tr);
    });

    updateTransactionsEmptyState();
}

/* =========================================
   CSV EXPORT
========================================= */
function exportTableToCSV(filename) {

    const table = document.querySelector('.ip-transactions-table');
    if (!table) return;

    const rows = table.querySelectorAll('tr');
    const csv = [];

    rows.forEach(row => {
        const cols = row.querySelectorAll('th, td');
        const data = [];

        cols.forEach(col => {
            let text = col.innerText.replace(/\s+/g, ' ').trim();
            text = text.replace(/"/g, '""');
            if (text.includes(',')) text = `"${text}"`;
            data.push(text);
        });

        csv.push(data.join(','));
    });

    const blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');

    link.href = URL.createObjectURL(blob);
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

/* =========================================
   UTILS
========================================= */
function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}


/* =========================================
   CEREBRUS-X — IDLE HEARTBEAT MESSAGES
   (Keeps dashboard visually alive)
========================================= */

const cerebrusIdleMessages = [
    'Scanning recent activity…',
    'Analyzing transaction patterns…',
    'Monitoring user behavior…',
    'No anomalies detected'
];

let cerebrusIdleIndex = 0;

function nextCerebrusIdleMessage() {
    const msg = cerebrusIdleMessages[cerebrusIdleIndex];
    cerebrusIdleIndex = (cerebrusIdleIndex + 1) % cerebrusIdleMessages.length;
    return msg;
}

/* =========================================
   CEREBRUS-X — HEARTBEAT LOOP (UI ONLY)
   Keeps card alive even with stable data
========================================= */

setInterval(() => {
    const statusEl = document.getElementById('cx-status');
    if (!statusEl) return;

    // non sovrascrive stati di rischio reali
    if (statusEl.textContent === 'Risk signals detected') return;

    statusEl.textContent = nextCerebrusIdleMessage();

    const card = statusEl.closest('.ip-stat-card');
    if (card) {
        card.classList.add('ip-checked');
        setTimeout(() => card.classList.remove('ip-checked'), 200);
    }
}, 12000); // 12s = SOC-like, naturale



/* =========================================
   SYSTEM CHECK – DASHBOARD CARD
========================================= */

document.addEventListener('DOMContentLoaded', function () {

    const runBtn = document.getElementById('ip-run-system-check');
    const systemCard = document.getElementById('ip-system-card');
    const systemStatus = document.getElementById('ip-system-status');
    const systemList = document.getElementById('ip-system-list');

    if (!runBtn || !systemCard || !systemList || !systemStatus) return;

    runBtn.addEventListener('click', function () {

        systemCard.classList.remove('ok', 'warning', 'critical');
        systemCard.classList.add('checking');
        systemStatus.textContent = 'Checking…';
        runBtn.disabled = true;

        systemList.querySelectorAll('li').forEach(li => {
            li.classList.remove('ok', 'warn', 'fail');
            li.classList.add('running');
            const state = li.querySelector('.state');
            if (state) state.textContent = 'Checking…';
        });

        jQuery.post(IronPhantomAjax.ajax_url, {
            action: 'ironphantom_system_check',
            nonce: IronPhantomAjax.nonce
        })
        .done(function (response) {

            if (!response || !response.success || !response.data) {
                throw new Error('Invalid system check response');
            }

            const results = response.data;
            let globalLevel = 'ok';

            Object.keys(results).forEach(key => {
                const row = systemList.querySelector(`li[data-check="${key}"]`);
                if (!row) return;

                const data = results[key];
                const state = row.querySelector('.state');

                row.classList.remove('running');
                row.classList.add(data.status);

                if (state) state.textContent = data.label;

                if (data.status === 'fail') globalLevel = 'critical';
                else if (data.status === 'warn' && globalLevel !== 'critical') {
                    globalLevel = 'warning';
                }
            });

            systemCard.classList.remove('checking');
            systemCard.classList.add(globalLevel);

            systemStatus.textContent =
                globalLevel === 'ok'
                    ? 'All checks passed'
                    : globalLevel === 'warning'
                        ? 'Warnings detected'
                        : 'Critical issues found';

        })
        .fail(function () {
            systemCard.classList.remove('checking');
            systemCard.classList.add('critical');
            systemStatus.textContent = 'System check failed';
        })
        .always(function () {
            runBtn.disabled = false;
        });
    });
});

/* =========================================
   POLLING TRANSACTIONS
========================================= */

setInterval(() => {
    if (document.visibilityState === 'visible') {
        loadIronPhantomTransactions();
    }
}, 60000);


/* =========================================
   ALERTS LIVE – DASHBOARD CARD
========================================= */

const ALERTS_REFRESH_MS = 90000;

function formatTimeAgo(seconds) {
    if (seconds === null || seconds === undefined) return '—';

    const min = Math.floor(seconds / 60);
    if (min < 1) return 'just now';
    if (min < 60) return `${min} min ago`;

    const hours = Math.floor(min / 60);
    if (hours < 24) return `${hours} h ago`;

    const days = Math.floor(hours / 24);
    return `${days} days ago`;
}

function updateAlertsCard(data) {

    const alertsCard = document.getElementById('alerts-live-card');
    if (!alertsCard) return;

    const rows = alertsCard.querySelectorAll('.ip-stat-list li');
    if (rows.length < 3) return;

    // conteggi (reali dal backend)
    rows[0].querySelector('strong').textContent = data.high ?? 0;
    rows[1].querySelector('strong').textContent = data.medium ?? 0;

    // =========================================
    // FIX FREE: Last Alert = STATO, non TEMPO
    // =========================================
    rows[2].querySelector('strong').textContent =
        (data.high && data.high > 0)
            ? 'Recently detected'
            : 'Monitoring active';

    alertsCard.classList.remove('ok', 'warning', 'critical');

    if (data.state === 'action_required') {
        alertsCard.classList.add('critical');
    } else if (data.state === 'monitor') {
        alertsCard.classList.add('warning');
    } else {
        alertsCard.classList.add('ok');
    }
}

function loadAlertsLive() {

    if (!window.IronPhantomDashboard) return;

    fetch(IronPhantomDashboard.ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
            action: 'ironphantom_get_alerts_live',
            nonce: IronPhantomDashboard.nonce
        })
    })
    .then(res => res.json())
    .then(res => {
        if (!res.success || !res.data) return;
        updateAlertsCard(res.data);
    })
    .catch(() => {
        const alertsCard = document.getElementById('alerts-live-card');
        if (alertsCard) {
            alertsCard.classList.remove('ok', 'warning');
            alertsCard.classList.add('critical');
        }
    });
}

document.addEventListener('DOMContentLoaded', loadAlertsLive);



/* =========================================================
   FORMAT DATE — DASHBOARD TRANSACTIONS
   ---------------------------------------------------------
   Converte una data ISO (UTC / backend) in formato leggibile
   per la dashboard IronPhantom (solo DATA, no ora).

   Output esempio:
   18/01/2026

   ========================================================= */

function formatDate(isoString) {
    try {
        const d = new Date(isoString);
        return d.toLocaleDateString('it-IT', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
    } catch (e) {
        return '—';
    }
}


function updateCerebrusXBadge(status) {
    const badge = document.querySelector('#cerebrusx-card .ip-stat-badge');
    if (!badge) return;

    badge.className = 'ip-stat-badge'; // reset totale

    if (status === 'restricted') {
        badge.textContent = 'PREVIEW';
        badge.classList.add('preview');
    }

    if (status === 'active') {
        badge.textContent = 'PRO';
        badge.classList.add('pro');
    }
}

/* =========================================================
   CEREBRUS-X — LOAD REAL STATUS (BACKEND)
   Endpoint: /api/dashboard/cerebrusx/status
   Adapter layer for backward compatibility
========================================================= */
function loadCerebrusXStatus() {

    if (!window.IronPhantomDashboard) return;

    fetch(IronPhantomDashboard.ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
        },
        body: new URLSearchParams({
            action: 'ironphantom_get_cerebrusx_system',
            nonce: IronPhantomDashboard.nonce
        })
    })
    .then(r => r.json())
    .then(r => {

        if (!r || !r.success || !r.data) return;

        /* 🔁 ADAPTER LAYER — FIX CRITICO
           NON distrugge i dati alert (user_id, pattern, trend, ecc.)
           Aggiunge solo capability di sistema */
        const data = {
            ...(r.data || {}),

            status: r.data.status === 'ACTIVE' || r.data.status === 'active'
                ? 'active'
                : 'restricted',

            behavioral_engine: r.data.behavioral_engine,
            anomaly_detection: r.data.anomaly_detection,
            learning_mode: r.data.learning_mode
        };

        // 🔖 badge sempre aggiornato
        updateCerebrusXBadge(data.status);

        // 🔒 FREE / TRIAL → preview silenziosa (NO ROSSO)
        if (data.status === 'restricted') {
            updateCerebrusXPreview();
            return;
        }

        updateCerebrusXCard(data);
    })
    .catch(() => {
        const s = document.getElementById('cx-status');
        if (s) s.textContent = 'Monitoring…';
    });
}


/* =========================================================
   CEREBRUS-X — ALERT CARD (REAL EVENTS)
   Source: /api/cerebrusx/status
========================================================= */
function loadCerebrusXAlert() {

    if (!window.IronPhantomDashboard) return;

    fetch(IronPhantomDashboard.ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
        },
        body: new URLSearchParams({
            action: 'ironphantom_get_cerebrusx_status',
            nonce: IronPhantomDashboard.nonce
        })
    })
    .then(r => r.json())
    .then(r => {

        if (!r || !r.success || !r.data) return;

        const d = r.data;

        // ❗ nessun evento → card silenziosa
        if (!d.status || d.status !== 'active') return;

        // ===============================
        // POPOLA CARD ALERT
        // ===============================
        document.getElementById('cx-user').textContent =
            d.user_id || '—';

        document.getElementById('cx-pattern').textContent =
            d.pattern || '—';

        document.getElementById('cx-trend').textContent =
            d.trend || '—';

        document.getElementById('cx-decision').textContent =
            d.suggestion || 'Monitoring';

        document.getElementById('cx-level').textContent =
            d.risk_level || '—';

        document.getElementById('cx-score').textContent =
            (typeof d.risk_score === 'number')
                ? d.risk_score + '%'
                : '—';

        document.getElementById('cx-confidence').textContent =
            d.mode === 'pro' ? 'High' : '—';

        // ===============================
        // BADGE + FEEDBACK VISIVO
        // ===============================
        const card = document.getElementById('cerebrusx-card');
        const badge = card?.querySelector('.ip-stat-badge');

        if (badge) {
            badge.textContent = 'LIVE';
            badge.classList.remove('warning', 'critical');
            badge.classList.add('active');
        }

        if (card) {
            card.classList.add('ip-checked');
            setTimeout(() => card.classList.remove('ip-checked'), 300);
        }
    })
    .catch(() => {
        // silenzioso per UX professionale
    });
}


/* =========================================================
   CEREBRUS-X — SYSTEM STATUS CARD (TOP)
   WordPress AJAX → Flask (SECURE)
========================================================= */
function loadCerebrusXSystemStatus() {

    if (!window.IronPhantomDashboard) return;

    fetch(IronPhantomDashboard.ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
        },
        body: new URLSearchParams({
            action: 'ironphantom_get_cerebrusx_system',
            nonce: IronPhantomDashboard.nonce
        })
    })
    .then(r => r.json())
    .then(r => {

        if (!r || !r.success || !r.data) return;

        const data = r.data;

        // ===============================
        // CARD CEREBRUS-X (TOP)
        // ===============================
        const card = document.querySelector('.ip-stats .ip-stat-card');
        if (!card) return;

        const badge = card.querySelector('.ip-stat-badge');
        const rows  = card.querySelectorAll('.ip-stat-list li strong');

        if (badge) {
            badge.textContent = data.status || '—';
            badge.classList.remove('warning', 'critical');
            badge.classList.add('active');
        }

        if (rows.length >= 3) {
            rows[0].textContent = data.behavioral_engine || '—';
            rows[1].textContent = data.anomaly_detection || '—';
            rows[2].textContent = data.learning_mode || '—';
        }

        // micro feedback visivo (effetto "live")
        card.classList.add('ip-checked');
        setTimeout(() => card.classList.remove('ip-checked'), 200);
    })
    .catch(() => {
        // silenzioso: la card resta con —
    });
}


/* =========================================================
   CEREBRUS-X — UPDATE DASHBOARD CARD
   Real data + visual heartbeat (SOC style)
========================================================= */
function updateCerebrusXCard(d) {

    document.getElementById('cx-user').textContent =
        d.user_id || '—';

    document.getElementById('cx-pattern').textContent =
        d.pattern || '—';

    document.getElementById('cx-score').textContent =
        (typeof d.risk_score === 'number')
            ? d.risk_score + '%'
            : '—';

    document.getElementById('cx-level').textContent =
        d.risk_level || '—';

    document.getElementById('cx-confidence').textContent =
        (typeof d.confidence === 'number')
            ? d.confidence + '%'
            : '—';

    document.getElementById('cx-trend').textContent =
        d.trend || '—';

    document.getElementById('cx-decision').textContent =
        d.suggestion || 'Monitoring';

    // 🔥 HEARTBEAT SEMPRE ATTIVO (FIX FREE vs PRO)
    const statusEl = document.getElementById('cx-status');
    if (!statusEl) return;

    if (
        d.mode === 'pro' &&
        typeof d.risk_score === 'number' &&
        d.risk_score > 0
    ) {
        statusEl.textContent = 'Behavioral deviation detected';
    } else {
        statusEl.textContent = 'Monitoring user activity';
    }

    // micro “pulse” visivo (molto soft)
    const card = statusEl.closest('.ip-stat-card');
    if (card) {
        card.classList.add('ip-checked');
        setTimeout(() => card.classList.remove('ip-checked'), 250);
    }
}

/* =========================================================
   CEREBRUS-X — PREVIEW MODE (FREE / TRIAL)
   ---------------------------------------------------------
   What it does:
   - Observes user behavior across multiple transactions
   - Learns normal patterns (time, amount, IP, device)
   - Detects abnormal deviations that may indicate
     Account Takeover (ATO)

   Preview behavior:
   - No risk score shown
   - No alerts triggered
   - No red / warning states
   - Neutral, informational output

   Full behavioral insights are available with PRO plan.
========================================================= */
function updateCerebrusXPreview() {

    // Neutral preview values
    document.getElementById('cx-user').textContent = '—';
    document.getElementById('cx-pattern').textContent =
        'Behavioral analysis across multiple user transactions';
    document.getElementById('cx-score').textContent = '—';
    document.getElementById('cx-level').textContent = 'Monitoring';
    document.getElementById('cx-confidence').textContent = '—';
    document.getElementById('cx-trend').textContent = '→ Stable';
    document.getElementById('cx-decision').textContent =
        'Behavioral engine ready (upgrade to PRO for insights)';

    // Informational status banner
    const statusEl = document.getElementById('cx-status');
    if (statusEl) {
        statusEl.textContent =
            'Cerebrus-X monitors user behavior to detect account takeovers';
    }

    // Ensure neutral visual state (NO ROSSO)
    const card = statusEl?.closest('.ip-stat-card');
    if (card) {
        card.classList.remove('critical', 'warning');
    }

    // ✅ FIX BADGE 
    const badge = document.querySelector('#cerebrusx-card .ip-stat-badge');
    if (badge) {
        badge.textContent = 'PREVIEW';
        badge.classList.remove('warning', 'active');
        // non aggiungiamo classi nuove: usa il CSS base
    }
}



/* =========================================
   SUSPICIOUS ACTIVITY MONITOR – LIVE MODE
   (FREE – Real Backend Data)
========================================= */
function loadSuspiciousActivity() {

    if (!window.IronPhantomDashboard) return;

    const elAttempts = document.getElementById('sa-attempts');
    const elCardTest = document.getElementById('sa-card-testing');
    const elGhost    = document.getElementById('sa-ghost-orders');
    const elFocus    = document.getElementById('sa-focus');

    if (!elAttempts || !elCardTest || !elGhost || !elFocus) return;

    // reset visivo → dashboard viva
    elAttempts.textContent = '—';
    elCardTest.textContent = '—';
    elGhost.textContent    = '—';
    elFocus.textContent    = '—';

    elCardTest.classList.remove('ip-risk-high', 'ip-risk-med', 'ip-risk-low');

    fetch(IronPhantomDashboard.ajaxurl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            action: 'ironphantom_get_suspicious_activity',
            nonce: IronPhantomDashboard.nonce
        })
    })
    .then(r => r.json())
    .then(r => {

        // accetta sia { success:true, data:{} } che JSON flat
        const d = (r && r.data && typeof r.data === 'object')
            ? r.data
            : r;

        if (!d || typeof d !== 'object') return;

        // ✅ MAPPING CORRETTO backend → frontend
        elAttempts.textContent = d.multiple_payment_attempts || 'Monitoring';
        elCardTest.textContent = d.possible_card_testing || 'Not detected';
        elGhost.textContent    = d.ghost_orders_pattern || 'None';
        elFocus.textContent    = d.current_focus || 'Bot activity monitoring';

        // color coding SOLO visivo (FREE)
        if (d.possible_card_testing === 'Detected') {
            elCardTest.classList.add('ip-risk-high');
        } else if (d.possible_card_testing === 'Possible') {
            elCardTest.classList.add('ip-risk-med');
        } else {
            elCardTest.classList.add('ip-risk-low');
        }
    })
    .catch(() => {
        elAttempts.textContent = '—';
        elCardTest.textContent = '—';
        elGhost.textContent    = '—';
        elFocus.textContent    = '—';
    });
}


/* =========================================
   SYSTEM STATUS – LIVE UPDATE
   (MATCHES ironphantom-dashboard.php)
========================================= */

function loadSystemStatusLive() {

    if (typeof IronPhantomDashboard === 'undefined') return;

    let systemCard = null;

    // individua la card "System Status"
    document.querySelectorAll('.ip-stat-card').forEach(card => {
        const title = card.querySelector('.ip-stat-title');
        if (title && title.textContent.trim() === 'System Status') {
            systemCard = card;
        }
    });

    if (!systemCard) return;

    const rows  = systemCard.querySelectorAll('.ip-stat-list li');
    const badge = systemCard.querySelector('.ip-stat-badge');

    if (rows.length < 3 || !badge) return;

    /* ===============================
       CHECKING – RESET VISIVO (—)
    =============================== */

    badge.textContent = 'CHECKING…';
    badge.classList.remove('ok', 'warning', 'critical');
    badge.classList.add('checking');

    // reset visivo valori → —
    rows.forEach(li => {
        const strong = li.querySelector('strong');
        if (strong) strong.textContent = '—';

        li.classList.remove('ok', 'warn', 'fail');
        li.classList.add('running');
    });

    fetch(IronPhantomDashboard.ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
            action: 'ironphantom_get_system_status',
            nonce: IronPhantomDashboard.nonce
        })
    })
    .then(res => res.json())
    .then(res => {

        if (!res.success || !res.data) {
            throw new Error('Invalid response');
        }

        const data = res.data;

        /* ===============================
           API CONNECTION
        =============================== */

        rows[0].querySelector('strong').textContent = data.api;
        rows[0].classList.remove('running');
        rows[0].classList.add(data.api === 'OK' ? 'ok' : 'fail');

        /* ===============================
           DATABASE SYNC
        =============================== */

        rows[1].querySelector('strong').textContent = data.database;
        rows[1].classList.remove('running');
        rows[1].classList.add(data.database === 'OK' ? 'ok' : 'fail');

        /* ===============================
           LATENCY
        =============================== */

        rows[2].querySelector('strong').textContent = data.latency_level;
        rows[2].classList.remove('running');

        if (data.latency_level === 'Low') {
            rows[2].classList.add('ok');
        }
        else if (data.latency_level === 'Medium') {
            rows[2].classList.add('warn');
        }
        else {
            rows[2].classList.add('fail');
        }

        /* ===============================
           BADGE STATUS (CARD)
        =============================== */

        badge.classList.remove('checking', 'ok', 'warning', 'critical');

        if (data.api !== 'OK' || data.database !== 'OK') {
            badge.textContent = 'ISSUES';
            badge.classList.add('critical');
        }
        else if (data.latency_level === 'Medium') {
            badge.textContent = 'DEGRADED';
            badge.classList.add('warning');
        }
        else {
            badge.textContent = 'ONLINE';
            badge.classList.add('ok');
        }

        /* ===============================
           MICRO HEARTBEAT
        =============================== */

        systemCard.dataset.lastCheck = Date.now();
        systemCard.classList.add('ip-checked');
        setTimeout(() => systemCard.classList.remove('ip-checked'), 300);

    })
    .catch(() => {

        badge.textContent = 'UNREACHABLE';
        badge.classList.remove('checking', 'ok');
        badge.classList.add('warning');

        rows.forEach(li => {
            const strong = li.querySelector('strong');
            if (strong) strong.textContent = '—';

            li.classList.remove('running', 'ok', 'warn');
            li.classList.add('fail');
        });
    });
}

/* =========================================
   IRONPHANTOM – LIVE DASHBOARD CONTROLLER
========================================= */

function ironphantomLiveRefresh() {

    if (document.visibilityState !== 'visible') return;

    if (typeof loadSystemStatusLive === 'function') {
        loadSystemStatusLive();
    }

    if (typeof loadAlertsLive === 'function') {
        loadAlertsLive();
    }

    if (typeof loadIronPhantomTransactions === 'function') {
        loadIronPhantomTransactions();
    }

    if (typeof loadCerebrusXStatus === 'function') {
        loadCerebrusXStatus(); 
    }

    if (typeof loadCerebrusXAlert === 'function') {
        loadCerebrusXAlert();  // ✅ BOTTOM CARD
    }

    if (typeof loadSuspiciousActivity === 'function') {
        loadSuspiciousActivity();
    }

    if (typeof loadCerebrusXSystemStatus === 'function') {
        loadCerebrusXSystemStatus();
    }
}


/* =========================================
   LIVE REFRESH TIMING
========================================= */

document.addEventListener('DOMContentLoaded', function () {
    ironphantomLiveRefresh();
    setInterval(ironphantomLiveRefresh, 30000); // 30s = vivo, credibile
});



/* =========================================================
   CEREBRUS-X — INIT SYSTEM STATUS (ONE SHOT)
   Card statica → caricata una sola volta
========================================================= */
document.addEventListener('DOMContentLoaded', function () {

    if (typeof loadCerebrusXSystemStatus === 'function') {
        loadCerebrusXSystemStatus();
    }

});
