/**
 * IronPhantom Dashboard JS
 * - Gestione tabella
 * - Select all
 * - Delete SERVER-SIDE
 * - Fetch dati reali (AJAX ready)
 */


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
       DISMISS SELECTED (SERVER-SIDE)
    ============================== */
    const deleteBtn = document.getElementById('ip-delete');
    if (deleteBtn) {
        deleteBtn.addEventListener('click', async function () {

            const selected = document.querySelectorAll('.ip-row:checked');

            if (!selected.length) {
                await ironphantomPopup(
                    'Selection Required',
                    'No transactions selected. Select at least one transaction before continuing.'
                );
                return;
            }

            const confirmed = await ironphantomConfirmPopup(
                'Dismiss Selected Transactions',
                'You are about to remove the selected transactions from the dashboard. This action cannot be undone.'
            );

            if (!confirmed) {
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
                    updateTransactionsEmptyState();

                } catch (err) {
                    console.error('[IronPhantom] dismiss error', err);

                    await ironphantomPopup(
                        'Dismiss Failed',
                        'IronPhantom could not complete the dismiss request. Please try again.'
                    );
                    return;
                }
            }
        });
    }

    /* ==============================
       DELETE SINGLE TRANSACTION
       (SERVER-SIDE)
    ============================== */
    document.addEventListener('click', async function (event) {
        const deleteRowBtn = event.target.closest('.ip-row-delete');

        if (!deleteRowBtn) {
            return;
        }

        const transactionContainer =
            deleteRowBtn.closest('[data-tx-id]');

        if (!transactionContainer) {
            return;
        }

        const txId = transactionContainer.dataset.txId;

        if (!txId) {
            console.warn('[IronPhantom] tx_id mancante');
            return;
        }

        const orderId = transactionContainer.dataset.orderId || '';

        const confirmed = await ironphantomConfirmPopup(
            orderId
                ? `Dismiss Transaction · Order #${orderId}`
                : 'Dismiss Transaction',
            'You are about to remove this transaction from the dashboard. This action cannot be undone.'
        );

        if (!confirmed) {
            return;
        }

        deleteRowBtn.disabled = true;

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

            ironPhantomAvailableTransactions =
                ironPhantomAvailableTransactions.filter(tx => {
                    return String(tx.tx_id || tx.order_id || '') !== String(txId);
                });

            applyIronPhantomTransactionFilters(false);

        } catch (err) {
            console.error('[IronPhantom] single dismiss error', err);

            deleteRowBtn.disabled = false;

            await ironphantomPopup(
                'Dismiss Failed',
                'IronPhantom could not complete the dismiss request. Please try again.'
            );
        }
    });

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
   (FIRST LOAD CLEAN + NO FLASH ON POLLING)
========================================= */
let ironPhantomTransactionsInitialized = false;

/*
 * Transactions currently available in page memory only.
 * Data is discarded when the page is refreshed or closed.
 */
let ironPhantomAvailableTransactions = [];
let ironPhantomFilteredTransactions = [];
let ironPhantomCurrentPage = 1;
const IRONPHANTOM_DESKTOP_TRANSACTIONS_PER_PAGE = 5;
const IRONPHANTOM_MOBILE_TRANSACTIONS_PER_PAGE = 2;

function getIronPhantomTransactionsPerPage() {
    return window.matchMedia('(max-width: 768px)').matches
        ? IRONPHANTOM_MOBILE_TRANSACTIONS_PER_PAGE
        : IRONPHANTOM_DESKTOP_TRANSACTIONS_PER_PAGE;
}


/* =========================================
   LIVE MONITORING — SEARCH & FILTER ENGINE
========================================= */

function getIronPhantomTransactionSearchText(tx) {

    const orderId = String(tx.order_id ?? '').trim();

    return [
        tx.customer_email,
        orderId,
        orderId ? `order ${orderId}` : '',
        orderId ? `#${orderId}` : '',
        tx.tx_id
    ]
        .filter(value => value !== null && value !== undefined)
        .join(' ')
        .toLowerCase();
}


function filterIronPhantomTransactions(transactions) {

    const searchInput = document.getElementById('ip-transaction-search');
    const riskFilter = document.getElementById('ip-risk-filter');
    const periodFilter = document.getElementById('ip-period-filter');

    const search = String(searchInput?.value || '')
        .trim()
        .toLowerCase();

    const risk = String(riskFilter?.value || 'all')
        .toLowerCase();

    const period = String(periodFilter?.value || 'all')
        .toLowerCase();

    const now = Date.now();

    const periodMilliseconds = {
        '24h': 24 * 60 * 60 * 1000,
        '7d': 7 * 24 * 60 * 60 * 1000,
        '30d': 30 * 24 * 60 * 60 * 1000
    };

    return transactions.filter(tx => {

        /* SEARCH — email / Order ID / Transaction ID */
        if (search) {

            const searchableText =
                getIronPhantomTransactionSearchText(tx);

            if (!searchableText.includes(search)) {
                return false;
            }
        }

        /* RISK */
        if (risk !== 'all') {

            const transactionRisk = String(
                tx.level || tx.ip_risk_level || ''
            ).toLowerCase();

            if (transactionRisk !== risk) {
                return false;
            }
        }

        /* PERIOD */
        if (period !== 'all') {

            const maxAge = periodMilliseconds[period];

            if (maxAge) {

                const transactionTime =
                    new Date(tx.timestamp).getTime();

                if (
                    !Number.isFinite(transactionTime) ||
                    transactionTime < (now - maxAge)
                ) {
                    return false;
                }
            }
        }

        return true;
    });
}


function applyIronPhantomTransactionFilters(resetPage = false) {

    const transactionsPerPage =
        getIronPhantomTransactionsPerPage();

    if (resetPage) {
        ironPhantomCurrentPage = 1;
    }

    const filtered = filterIronPhantomTransactions(
        ironPhantomAvailableTransactions
    );

    ironPhantomFilteredTransactions = [...filtered].sort((a, b) => {
        return new Date(b.timestamp) - new Date(a.timestamp);
    });

    renderTransactionRiskMiniChart(ironPhantomFilteredTransactions);

    const totalPages = Math.max(
        1,
        Math.ceil(
            ironPhantomFilteredTransactions.length /
            transactionsPerPage
        )
    );

    if (ironPhantomCurrentPage > totalPages) {
        ironPhantomCurrentPage = totalPages;
    }

    const startIndex =
        (ironPhantomCurrentPage - 1) *
        transactionsPerPage;

    const pageTransactions =
        ironPhantomFilteredTransactions.slice(
            startIndex,
            startIndex + transactionsPerPage
        );

    renderIronPhantomTransactions(pageTransactions);
    renderIronPhantomTransactionsPagination();
}


function renderIronPhantomTransactionsPagination() {

    const transactionsPerPage =
        getIronPhantomTransactionsPerPage();

    const container =
        document.getElementById('ip-transactions-pagination');

    if (!container) {
        return;
    }

    const totalTransactions =
        ironPhantomFilteredTransactions.length;

    if (totalTransactions <= transactionsPerPage) {
        container.innerHTML = '';
        container.style.display = 'none';
        return;
    }

    const totalPages = Math.ceil(
        totalTransactions /
        transactionsPerPage
    );

    const start =
        ((ironPhantomCurrentPage - 1) *
        transactionsPerPage) + 1;

    const end = Math.min(
        ironPhantomCurrentPage *
        transactionsPerPage,
        totalTransactions
    );

    let pageButtons = '';

    const pagesToShow = [];

    if (totalPages <= 7) {
        for (let page = 1; page <= totalPages; page++) {
            pagesToShow.push(page);
        }
    } else {
        pagesToShow.push(1);

        if (ironPhantomCurrentPage > 3) {
            pagesToShow.push('ellipsis');
        }

        const rangeStart = Math.max(
            2,
            ironPhantomCurrentPage - 1
        );

        const rangeEnd = Math.min(
            totalPages - 1,
            ironPhantomCurrentPage + 1
        );

        for (let page = rangeStart; page <= rangeEnd; page++) {
            pagesToShow.push(page);
        }

        if (ironPhantomCurrentPage < totalPages - 2) {
            pagesToShow.push('ellipsis');
        }

        pagesToShow.push(totalPages);
    }

    pagesToShow.forEach(page => {

        if (page === 'ellipsis') {
            pageButtons += `
                <span class="ip-pagination-ellipsis" aria-hidden="true">
                    …
                </span>
            `;
            return;
        }

        pageButtons += `
            <button
                type="button"
                class="ip-pagination-page ${page === ironPhantomCurrentPage ? 'is-active' : ''}"
                data-ip-page="${page}"
                ${page === ironPhantomCurrentPage ? 'aria-current="page"' : ''}
            >
                ${page}
            </button>
        `;
    });

    container.innerHTML = `
        <div class="ip-pagination-summary">
            ${start}–${end} of ${totalTransactions}
        </div>

        <div class="ip-pagination-controls">
            <button
                type="button"
                class="ip-pagination-nav"
                data-ip-page="${ironPhantomCurrentPage - 1}"
                ${ironPhantomCurrentPage <= 1 ? 'disabled' : ''}
                aria-label="Previous page"
            >
                ‹
            </button>

            ${pageButtons}

            <button
                type="button"
                class="ip-pagination-nav"
                data-ip-page="${ironPhantomCurrentPage + 1}"
                ${ironPhantomCurrentPage >= totalPages ? 'disabled' : ''}
                aria-label="Next page"
            >
                ›
            </button>
        </div>
    `;

    container.style.display = '';
}



function renderTransactionRiskMiniChart(transactions) {

    const container =
        document.getElementById('ip-transaction-risk-chart');

    if (!container) return;

    const source =
        Array.isArray(transactions)
            ? transactions
            : [];

    let clean = 0;
    let review = 0;
    let alert = 0;

    source.forEach(tx => {
        const score = Number(tx.fraud_probability);

        if (!Number.isFinite(score)) {
            return;
        }

        if (score >= 75) {
            alert++;
        } else if (score >= 30) {
            review++;
        } else {
            clean++;
        }
    });

    const values = [
        { label: 'CLEAN', value: clean, level: 'low' },
        { label: 'REVIEW', value: review, level: 'medium' },
        { label: 'ALERT', value: alert, level: 'high' }
    ];

    const maxValue = Math.max(1, clean, review, alert);

    const bars = values.map(item => {
        const height = item.value > 0
            ? Math.max(18, Math.round((item.value / maxValue) * 100))
            : 5;

        return `
            <div class="ip-risk-meter">
                <span class="ip-risk-count">${item.value}</span>
                <span class="ip-risk-track">
                    <span
                        class="ip-mini-chart-bar ip-risk-chart-bar is-${item.level}"
                        style="height:${height}%"
                    ></span>
                </span>
                <span class="ip-risk-label">${item.label}</span>
            </div>
        `;
    }).join('');

    container.innerHTML = `
        <div class="ip-mini-chart-heading">
            TRANSACTION RISK
        </div>

        <div class="ip-risk-summary">
            <span class="ip-risk-summary-high">ALERT ${alert}</span>
            <span class="ip-risk-summary-separator">•</span>
            <span class="ip-risk-summary-medium">REVIEW ${review}</span>
        </div>

        <div class="ip-mini-chart-bars ip-risk-bars">
            ${bars}
        </div>
    `;
}

function loadIronPhantomTransactions() {
    if (typeof IronPhantomDashboard === 'undefined') {
        console.warn('IronPhantomDashboard non definito');
        return;
    }

    const tbody = document.getElementById('ip-tbody');
    const table = document.querySelector('.ip-transactions-table');
    const placeholder = document.getElementById('ip-empty-placeholder');

    if (!tbody || !table || !placeholder) return;

    /* Solo al primo ingresso: nascondi tutto finché non arriva la risposta */
    if (!ironPhantomTransactionsInitialized) {
        table.style.display = 'none';
        placeholder.style.display = 'none';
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
        const hasTransactions =
            result &&
            result.success &&
            Array.isArray(result.data) &&
            result.data.length > 0;

        if (hasTransactions) {

            // Temporary page-memory dataset only.
            ironPhantomAvailableTransactions = result.data;

            renderTransactionRiskMiniChart(
                ironPhantomAvailableTransactions
            );

            applyIronPhantomTransactionFilters();

        } else {

            ironPhantomAvailableTransactions = [];
            renderTransactionRiskMiniChart([]);
            ironPhantomFilteredTransactions = [];
            ironPhantomCurrentPage = 1;

            tbody.innerHTML = '';
            tbody.dataset.loaded = '1';

            renderIronPhantomTransactions([]);
            renderIronPhantomTransactionsPagination();
        }

        ironPhantomTransactionsInitialized = true;
    })
    .catch(err => {
        console.error('Errore caricamento transazioni:', err);

        /* Primo caricamento con errore: mostra comunque empty state */
        if (!ironPhantomTransactionsInitialized) {
            tbody.innerHTML = '';
            table.style.display = 'none';
            placeholder.style.display = 'block';
            ironPhantomTransactionsInitialized = true;
            return;
        }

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

    updateIronPhantomTransactionEmptyMessage();

    const isLoaded = tbody.dataset.loaded === '1';

    // Durante il loading iniziale non mostrare nulla
    if (!isLoaded) {
        table.style.display = 'none';
        placeholder.style.display = 'none';
        return;
    }

    // Stato reale deciso solo dopo il fetch completato
    if (tbody.children.length === 0) {
        table.style.display = 'none';
        placeholder.style.display = 'block';
    } else {
        placeholder.style.display = 'none';
        table.style.display = 'table';
    }
}

/* =========================================
   FORMAT REASONS
========================================= */
function formatReasons(reasons, maskedIp = '') {

    if (!reasons) return '';

    if (typeof reasons === 'string') {
        reasons = reasons.split(',').map(r => r.trim());
    }

    if (Array.isArray(reasons)) {

        const countryReason = reasons.find(r =>
            /^Country:\s*/i.test(String(r || '').trim())
        );

        const countryCode = countryReason
            ? String(countryReason).replace(/^Country:\s*/i, '').trim().toUpperCase()
            : '';

        const countryFlag =
            /^[A-Z]{2}$/.test(countryCode)
                ? String.fromCodePoint(
                    ...countryCode
                        .split('')
                        .map(char => 127397 + char.charCodeAt(0))
                )
                : '';

        return reasons
            .filter(r => {
                const text = String(r || '')
                    .replace('⚠️', '')
                    .replace('⚠', '')
                    .trim();

                if (/^IP\s*\+\s*Email\s+Compromised$/i.test(text)) {
                    return false;
                }

                if (/^Country:\s*/i.test(text)) {
                    return false;
                }

                return true;
            })
            .map(r => {

                let iconFile = '';
                let iconClass = '';
                let text = String(r || '').trim();

                if (text.includes('🌐')) {
                    iconFile = 'reason-network.svg';
                    iconClass = 'ip-reason-network';
                    text = text.replace('🌐', '').trim();

                    if (/^ProxyCheck:/i.test(text)) {
                        text = text.replace(/^ProxyCheck:\s*/i, 'IP Network → ');

                        if (maskedIp && maskedIp !== '—' && maskedIp !== 'null') {
                            text += ` · ${maskedIp}`;
                        }

                        if (countryCode && countryCode !== 'ZZ') {
                            text += ` · ${countryCode}${countryFlag ? ` ${countryFlag}` : ''}`;
                        }
                    }
                }

                else if (text.includes('📧')) {
                    iconFile = 'reason-email.svg';
                    iconClass = 'ip-reason-email';
                    text = text.replace('📧', '').trim();
                }

                else if (text.includes('⚠️') || text.includes('⚠')) {
                    iconFile = 'reason-critical.svg';
                    iconClass = 'ip-reason-critical';
                    text = text
                        .replace('⚠️', '')
                        .replace('⚠', '')
                        .trim();
                }

                const iconHtml = iconFile
                    ? `<span class="ip-reason-icon ${iconClass}">
                           <img src="${IronPhantomDashboard.assets_url}img/${iconFile}"
                                alt=""
                                aria-hidden="true">
                       </span>`
                    : '';

                return `
                    <div class="ip-reason-line">
                        ${iconHtml}
                        <span class="ip-reason-text">${escapeHtml(text)}</span>
                    </div>
                `;
            })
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
   OOP SUPPORT – Transactions Table Renderer
========================================= */
class IronPhantomTransactionsRenderer {
    constructor() {
        this.tbody = document.getElementById('ip-tbody');
    }

    /**
     * Render the latest transactions into the dashboard table.
     *
     * @param {Array} transactions
     * @returns {void}
     */
    render(transactions) {
        if (!this.tbody) {
            console.error('[IronPhantom] renderIronPhantomTransactions: #ip-tbody not found');
            return;
        }

        this.tbody.innerHTML = '';

        // Basic safety: invalid payload
        if (!Array.isArray(transactions)) {
            console.error('[IronPhantom] renderIronPhantomTransactions: invalid transactions payload', transactions);
            updateTransactionsEmptyState();
            return;
        }

        let sorted = [];

        try {
            sorted = [...transactions].sort((a, b) => {
                return new Date(b.timestamp) - new Date(a.timestamp);
            });
        } catch (err) {
            console.error('[IronPhantom] renderIronPhantomTransactions: sort error', err);
            sorted = [...transactions];
        }

        sorted.forEach((tx, index) => {
            const previousTx = sorted[index + 1] || null;

            try {
                const row = this.buildTransactionRow(tx, previousTx);
                if (row) {
                    this.tbody.appendChild(row);
                }
            } catch (err) {
                console.error('[IronPhantom] renderIronPhantomTransactions: row render error', err, tx);
            }
        });
        this.tbody.dataset.loaded = '1';
        this.restartPendingPolling();
        updateTransactionsEmptyState();
    }

    /**
     * Build a single transaction row element.
     *
     * @param {Object} tx
     * @returns {HTMLTableRowElement|null}
     */
    buildTransactionRow(tx, previousTx = null) {
        if (!tx || typeof tx !== 'object') {
            console.warn('[IronPhantom] buildTransactionRow: invalid transaction object', tx);
            return null;
        }

        const tr = document.createElement('tr');

        
        tr.dataset.txId = tx.tx_id || tx.order_id || '';
        tr.dataset.orderId = tx.order_id || '';

        
        const passwordStatus = this.getPasswordStatus(tx);

        // ==============================
        // RISK PROFILE COMPARISON
        // ==============================
        const normalizeRiskReasons = (reasons) => {
            return String(reasons || '')
                .split(',')
                .map(r => r.trim())
                .filter(r => !/^ASN:/i.test(r))
                .join(',')
                .toLowerCase();
        };

        const currentReasons = normalizeRiskReasons(tx.motivi || tx.reasons);
        const previousReasons = normalizeRiskReasons(previousTx?.motivi || previousTx?.reasons);

        const currentIdentity = String(
            tx.customer_email || tx.user_id || ''
        ).trim().toLowerCase();

        const previousIdentity = String(
            previousTx?.customer_email || previousTx?.user_id || ''
        ).trim().toLowerCase();

        const sameRiskProfile = Boolean(
            previousTx &&
            currentIdentity &&
            currentIdentity === previousIdentity &&
            currentReasons === previousReasons
        );

        // ==============================
        // ACTION COLUMN (Identity)
        // ==============================
        const actionHtml = this.buildIdentityAction(tx);

        // Security hardening for values used in HTML attributes/classes.
        const rawOrderId = String(tx.order_id || '');
        const safeOrderId = /^\d+$/.test(rawOrderId)
            ? rawOrderId
            : '';

        const rawRiskClass = String(
            tx.level || tx.ip_risk_level || ''
        ).toLowerCase();

        const safeRiskClass = ['low', 'medium', 'high'].includes(rawRiskClass)
            ? rawRiskClass
            : 'unknown';

        const riskScoreValue = Number(tx.fraud_probability);

        const riskScoreHtml =
            tx.fraud_probability !== null &&
            tx.fraud_probability !== undefined &&
            tx.fraud_probability !== '' &&
            Number.isFinite(riskScoreValue)
                ? `<span class="ip-risk-compact">
                       <span class="ip-risk-dot"
                             aria-label="${riskScoreValue >= 75 ? 'High risk' : riskScoreValue >= 30 ? 'Review' : 'Clean'}">
                           ${riskScoreValue >= 75 ? '🔴' : riskScoreValue >= 30 ? '🟡' : '🟢'}
                       </span>
                       <button type="button"
                               class="ip-risk-info-btn"
                               data-risk-order="${escapeHtml(String(tx.order_id || tx.tx_id || ''))}"
                               data-risk-date="${escapeHtml(tx.timestamp ? formatDate(tx.timestamp) : '—')}"
                               data-risk-amount="${tx.amount !== null && tx.amount !== undefined && tx.amount !== '' ? escapeHtml(`€${String(tx.amount)}`) : '—'}"
                               data-risk-score="${Math.round(riskScoreValue)}"
                               data-risk-level="${riskScoreValue >= 75 ? 'HIGH' : riskScoreValue >= 30 ? 'REVIEW' : 'CLEAN'}"
                               data-risk-reasons="${escapeHtml(JSON.stringify(tx.motivi || tx.reasons || []))}"
                               aria-label="View transaction risk details"
                               title="View risk details">⌄</button>
                   </span>`
                : '';

        tr.innerHTML = `
            <td>
                <input type="checkbox" class="ip-checkbox ip-row">
            </td>

            <td class="transaction-id">
                ${
                    safeOrderId
                        ? `<a href="${IronPhantomDashboard.admin_url}post.php?post=${safeOrderId}&action=edit"
                             target="_blank" rel="noopener">
                             ${escapeHtml(getDisplayTransactionId(tx))}
                           </a>`
                        : escapeHtml(getDisplayTransactionId(tx))
                }
            </td>

            <td class="transaction-date">
                ${tx.timestamp ? formatDate(tx.timestamp) : '—'}
            </td>

            <td class="transaction-ip">
                ${escapeHtml(String(tx.customer_email || tx.user_id || '—'))}
            </td>

            <td class="transaction-password-status">
                ${passwordStatus}
            </td>

            <td class="transaction-amount">
                <div class="ip-transaction-amount-wrap">
                    <span>
                        ${
                            tx.amount !== null &&
                            tx.amount !== undefined &&
                            tx.amount !== ''
                                ? `€${escapeHtml(String(tx.amount))}`
                                : '—'
                        }
                    </span>
                    ${riskScoreHtml}
                </div>
            </td>

            <td class="transaction-reasons">
                ${
                    sameRiskProfile
                        ? '<div class="ip-risk-unchanged">Risk profile unchanged</div>'
                        : formatReasons(tx.motivi || tx.reasons, tx.ip)
                }
            </td>

            <td>
                <div class="ip-transaction-risk-status">
                    <span class="transaction-status-${safeRiskClass}">
                        ${escapeHtml(tx.status || '—')}
                    </span>
                </div>
            </td>

            <td class="transaction-action">
                <div class="ip-row-actions">
                    ${actionHtml}
                    <button type="button"
                            class="ip-row-delete"
                            title="Dismiss transaction">
                        Dismiss
                    </button>
                </div>
            </td>
        `;

        return tr;
    }

    /**
     * Return the password visual status HTML.
     *
     * @param {Object} tx
     * @returns {string}
     */
    getPasswordStatus(tx) {
        return tx.password_compromessa === 1 || tx.password_compromessa === '1'
            ? '<span class="pwd-compromised">🔓 COMPROMISED</span>'
            : '<span class="pwd-safe">🔐 SAFE</span>';
    }

    /**
     * Build the identity action button HTML based on transaction state.
     *
     * @param {Object} tx
     * @returns {string}
     */
    buildIdentityAction(tx) {
        let actionHtml = '—';

        const action = (tx.action || '').toLowerCase();
        const level = (tx.level || '').toLowerCase();
        const identityStatus = (tx.identity_status || '').toUpperCase();

        const orderId = escapeHtml(tx.order_id || tx.tx_id || '');
        const customerEmail = escapeHtml(tx.customer_email || '');

        const rawAmount = Number(tx.amount);
        const transactionAmount = Number.isFinite(rawAmount)
            ? String(rawAmount)
            : '';

        const dashboardMode =
            (window.IronPhantomDashboard && window.IronPhantomDashboard.mode)
                ? String(window.IronPhantomDashboard.mode).toLowerCase()
                : 'free';

        const verifyButtonLabel =
            dashboardMode === 'free'
                ? '🔒 Verify User'
                : '🛂 Verify User';

        
        if (
            identityStatus === 'REQUESTED' ||
            identityStatus === 'PENDING' ||
            identityStatus === 'IN_REVIEW'
        ) {
            actionHtml = `
                <button class="ip-verify-btn ip-is-pending"
                        data-order-id="${orderId}"
                        disabled>
                    ⏳ Verification Pending
                </button>`;
        }
        
        else if (identityStatus === 'VERIFIED') {
            actionHtml = `
                <button class="ip-verify-btn ip-verified-user" disabled>
                    ✅ User Verified
                </button>`;
        }
        
        else if (identityStatus === 'FAILED') {
            actionHtml = `
                <button class="ip-verify-btn ip-verified-failed" disabled>
                    ❌ Verification Failed
                </button>`;
        }
        
        else if (
            identityStatus === 'DECLINED' ||
            identityStatus === 'REJECTED'
        ) {
            actionHtml = `
                <button class="ip-verify-btn ip-verified-failed" disabled>
                    ❌ Verification Declined
                </button>`;
        }
        else if (identityStatus === 'REQUIRED') {
            actionHtml = `
               <div class="ip-verify-split">
                  <button class="ip-verify-btn"
                       type="button"
                       data-order-id="${orderId}"
                       data-email="${customerEmail}"
                       data-amount="${transactionAmount}">
                    ${verifyButtonLabel}
               </button>
                  <button class="ip-verify-split-toggle"
                          type="button"
                          aria-label="Verify User options"
                          aria-expanded="false">
                    </button>

                    <div class="ip-verify-dropdown-menu" hidden>
                        <button type="button"
                                class="ip-verify-dropdown-item ip-verify-now">
                            Verify User now
                        </button>

                        <button type="button"
                                class="ip-verify-dropdown-item ip-policy-menu-config">
                            Identity Verification Policy
                        </button>
                    </div>
               </div>
             `;
        }

        
        else {
            actionHtml = `
                <div class="ip-verify-split">
                  <button class="ip-verify-btn"
                        type="button"
                        data-order-id="${orderId}"
                        data-email="${customerEmail}"
                        data-amount="${transactionAmount}">
                    ${verifyButtonLabel}
                </button>
                  <button class="ip-verify-split-toggle"
                          type="button"
                          aria-label="Verify User options"
                          aria-expanded="false">
                    </button>

                    <div class="ip-verify-dropdown-menu" hidden>
                        <button type="button"
                                class="ip-verify-dropdown-item ip-verify-now">
                            Verify User now
                        </button>

                        <button type="button"
                                class="ip-verify-dropdown-item ip-policy-menu-config">
                            Identity Verification Policy
                        </button>
                    </div>
               </div>
            `;
        }

        return actionHtml;
    }

    /**
     * Restart polling for buttons currently rendered as pending.
     *
     * @returns {void}
     */
    restartPendingPolling() {
        try {
            if (typeof startPolling === 'function') {
                document.querySelectorAll('.ip-is-pending').forEach(btn => {
                    const id = btn.dataset.orderId;
                    if (id) {
                        startPolling(id, btn);
                    }
                });
            } else {
                console.warn('[IronPhantom] startPolling is not available in this scope');
            }
        } catch (err) {
            console.error('[IronPhantom] renderIronPhantomTransactions: polling restart error', err);
        }
    }
}

/* =========================================
   MOBILE TRANSACTIONS — ENTERPRISE CARDS
========================================= */

function renderIronPhantomMobileTransactions(transactions, renderer = null) {

    const container =
        document.getElementById('ip-transactions-mobile-list');

    if (!container) {
        return;
    }

    container.innerHTML = '';

    if (!Array.isArray(transactions) || transactions.length === 0) {

        container.innerHTML = `
            <div class="ip-mobile-empty-state">
                <div class="ip-mobile-empty-icon empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 72 72"
                         fill="none"
                         class="ip-empty-shield-svg">

                        <path
                            class="ip-shield-main"
                            d="M36 7L57 15V31C57 45.5 48.2 58.2 36 65C23.8 58.2 15 45.5 15 31V15L36 7Z"
                        />

                        <path
                            class="ip-shield-soft"
                            d="M36 14L50 19.5V31.5C50 42.5 44.1 52.2 36 58C27.9 52.2 22 42.5 22 31.5V19.5L36 14Z"
                        />

                        <path
                            class="ip-shield-accent"
                            d="M27.5 35.5L33.2 41.2L45 28.8"
                        />

                        <path class="ip-shield-signal" d="M28 11V6" />
                        <path class="ip-shield-signal" d="M44 11V6" />
                    </svg>
                </div>

                <div class="ip-mobile-empty-title">
                    No critical transactions detected
                </div>

                <div class="ip-mobile-empty-subtitle">
                    Monitoring active • Real-time analysis enabled
                </div>
            </div>
        `;

        return;
    }

    const transactionRenderer =
        renderer || new IronPhantomTransactionsRenderer();

    transactions.forEach(tx => {

        if (!tx || typeof tx !== 'object') {
            return;
        }

        const card = document.createElement('article');

        card.className = 'ip-mobile-transaction-card';
        card.dataset.txId = String(
            tx.tx_id || tx.order_id || ''
        );
        card.dataset.orderId = String(tx.order_id || '');

        const rawOrderId = String(tx.order_id || '');
        const safeOrderId = /^\d+$/.test(rawOrderId)
            ? rawOrderId
            : '';

        const rawRisk = String(
            tx.level || tx.ip_risk_level || ''
        ).toLowerCase();

        const safeRisk = ['low', 'medium', 'high'].includes(rawRisk)
            ? rawRisk
            : 'unknown';

        const riskScoreValue = Number(tx.fraud_probability);

        const riskScoreHtml =
            tx.fraud_probability !== null &&
            tx.fraud_probability !== undefined &&
            tx.fraud_probability !== '' &&
            Number.isFinite(riskScoreValue)
                ? `<span class="ip-mobile-risk-compact">
                       <span class="ip-mobile-risk-dot"
                             aria-label="${riskScoreValue >= 75 ? 'High risk' : riskScoreValue >= 30 ? 'Review' : 'Clean'}">
                           ${riskScoreValue >= 75 ? '🔴' : riskScoreValue >= 30 ? '🟡' : '🟢'}
                       </span>
                       <button type="button"
                               class="ip-risk-info-btn ip-mobile-risk-chevron"
                               data-risk-order="${escapeHtml(String(tx.order_id || tx.tx_id || ''))}"
                               data-risk-date="${escapeHtml(tx.timestamp ? formatDate(tx.timestamp) : '—')}"
                               data-risk-amount="${tx.amount !== null && tx.amount !== undefined && tx.amount !== '' ? escapeHtml(`€${String(tx.amount)}`) : '—'}"
                               data-risk-score="${Math.round(riskScoreValue)}"
                               data-risk-level="${riskScoreValue >= 75 ? 'HIGH' : riskScoreValue >= 30 ? 'REVIEW' : 'CLEAN'}"
                               data-risk-reasons="${escapeHtml(JSON.stringify(tx.motivi || tx.reasons || []))}"
                               aria-label="View transaction risk details"
                               title="View risk details">›</button>
                   </span>`
                : '';

        const transactionId =
            escapeHtml(getDisplayTransactionId(tx));

        const transactionLink = safeOrderId
            ? `<a
                   class="ip-mobile-transaction-id"
                   href="${IronPhantomDashboard.admin_url}post.php?post=${safeOrderId}&action=edit"
                   target="_blank"
                   rel="noopener"
               >${transactionId}</a>`
            : `<span class="ip-mobile-transaction-id">${transactionId}</span>`;

        const customer =
            escapeHtml(
                String(tx.customer_email || tx.user_id || '—')
            );

        const amount =
            tx.amount !== null &&
            tx.amount !== undefined &&
            tx.amount !== ''
                ? `€${escapeHtml(String(tx.amount))}`
                : '—';

        const status =
            escapeHtml(String(tx.status || '—'));

        const date =
            tx.timestamp
                ? formatDate(tx.timestamp)
                : '—';

        const passwordStatus =
            transactionRenderer.getPasswordStatus(tx);

        const actionHtml =
            transactionRenderer.buildIdentityAction(tx);

        const reasonsHtml =
            formatReasons(tx.motivi || tx.reasons, tx.ip) || '—';

        card.innerHTML = `
            <div class="ip-mobile-tx-top">
                <div class="ip-mobile-tx-identity">
                    ${transactionLink}
                    <span class="ip-mobile-tx-date">
                        ${date}
                    </span>
                </div>

                <div class="ip-mobile-tx-amount-block">
                    <span class="ip-mobile-tx-amount">
                        ${amount}
                    </span>
                    ${riskScoreHtml}
                </div>
            </div>

            <div class="ip-mobile-tx-field">
                <span class="ip-mobile-tx-label">Customer</span>
                <span class="ip-mobile-tx-value">
                    ${customer}
                </span>
            </div>

            <div class="ip-mobile-tx-reasons">
                <div class="ip-mobile-tx-label">Risk indicators</div>
                <div class="ip-mobile-reasons-content">
                    ${reasonsHtml}
                </div>
            </div>

            <div class="ip-mobile-tx-actions">
                ${actionHtml}

                <button
                    type="button"
                    class="ip-row-delete"
                    title="Dismiss transaction"
                >
                    Dismiss
                </button>
            </div>
        `;

        container.appendChild(card);
    });
}


function colorizeTransactionTable() {
    const tbody = document.getElementById('ip-tbody');
    if (!tbody) return;

    const rows = tbody.querySelectorAll('tr');

    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        if (cells.length < 9) return;

        const ipCell = cells[3];
        const amountCell = cells[5];
        const reasonsCell = cells[6];
        const statusSpan = cells[7].querySelector('span');

        const ipText = (ipCell.textContent || '').trim().toLowerCase();

        const amountRaw = (amountCell.textContent || '').trim();
        const normalizedAmount = amountRaw
            .replace(/[^\d,.-]/g, '')
            .replace(/\.(?=\d{3}(?:\D|$))/g, '')
            .replace(',', '.');

        const reasonsText = (reasonsCell.textContent || '').trim().toLowerCase();
        const statusText = (statusSpan?.textContent || '').trim().toLowerCase();

        const amountValue = parseFloat(normalizedAmount) || 0;

        ipCell.classList.remove('ip-cell-high', 'ip-cell-medium', 'ip-cell-safe');
        amountCell.classList.remove('ip-cell-amount-high', 'ip-cell-amount-critical');
        reasonsCell.classList.remove('ip-cell-high', 'ip-cell-medium');
        if (statusSpan) {
            statusSpan.classList.remove('ip-cell-blocked', 'ip-cell-review', 'ip-cell-allowed');
        }

        if (ipText.includes('high')) {
            ipCell.classList.add('ip-cell-high');
        } else if (ipText.includes('medium')) {
            ipCell.classList.add('ip-cell-medium');
        } else {
            ipCell.classList.add('ip-cell-safe');
        }

        if (reasonsText.includes('high')) {
            reasonsCell.classList.add('ip-cell-high');
        } else if (reasonsText.includes('medium')) {
            reasonsCell.classList.add('ip-cell-medium');
        }

        if (amountValue >= 500) {
            amountCell.classList.add('ip-cell-amount-critical');
        } else if (amountValue >= 200) {
            amountCell.classList.add('ip-cell-amount-high');
        }

        if (statusSpan) {
            if (statusText.includes('block')) {
                statusSpan.classList.add('ip-cell-blocked');
            } else if (statusText.includes('review') || statusText.includes('escrow')) {
                statusSpan.classList.add('ip-cell-review');
            } else if (statusText.includes('allow') || statusText.includes('approved')) {
                statusSpan.classList.add('ip-cell-allowed');
            }
        }
    });
}

/* =========================================
========================================= */
function renderIronPhantomTransactions(transactions) {
    try {
        const renderer = new IronPhantomTransactionsRenderer();
        renderer.render(transactions);
        renderIronPhantomMobileTransactions(transactions, renderer);
        colorizeTransactionTable();
    } catch (err) {
        console.error('[IronPhantom] renderIronPhantomTransactions: fatal render error', err);
        updateTransactionsEmptyState();
    }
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
}, 12000); 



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
   BOT MITIGATION OVERVIEW – DASHBOARD CARD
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

let ironPhantomLatestBotAnalysisData = null;

function getBotSignalDescription(signal) {
    const value = String(signal || '').trim().toLowerCase();

    if (value.includes('hit and run') || value.includes('hit&run')) {
        return 'The session showed a short, abrupt interaction pattern commonly associated with automated checkout activity or scripts that enter and leave quickly.';
    }

    if (value.includes('webdriver')) {
        return 'The browser exposed WebDriver-related automation indicators, suggesting that the session may have been controlled by an automated tool rather than a human user.';
    }

    if (value.includes('nomotion') || value.includes('no motion')) {
        return 'No meaningful pointer or interaction activity was observed during the session, which can be consistent with automated browsing behavior.';
    }

    if (value.includes('highvelocity') || value.includes('high velocity')) {
        return 'An unusually high number of actions occurred within a short time window, which may indicate scripted or automated activity.';
    }

    if (value.includes('suspua') || value.includes('suspicious user agent')) {
        return 'The User-Agent showed characteristics associated with suspicious or automated traffic.';
    }

    return 'This behavioral signal was detected by IronPhantom telemetry and contributed to the automation assessment.';
}

function getBotAnalysisSummary(reasons, risk, mode, mitigationAction) {
    const normalized = reasons.map(item => String(item || '').toLowerCase());

    const hasWebDriver = normalized.some(item =>
        item.includes('webdriver')
    );

    const hasHitAndRun = normalized.some(item =>
        item.includes('hit and run') ||
        item.includes('hit&run')
    );

    const hasNoMotion = normalized.some(item =>
        item.includes('nomotion') ||
        item.includes('no motion')
    );

    const hasHighVelocity = normalized.some(item =>
        item.includes('highvelocity') ||
        item.includes('high velocity')
    );

    const hasSuspUA = normalized.some(item =>
        item.includes('suspua') ||
        item.includes('suspicious user agent')
    );

    let assessment = '';
    let action = '';

    if (hasWebDriver && hasHitAndRun) {
        assessment =
            'Multiple automation indicators were detected during the same session. ' +
            'The combination of WebDriver evidence and hit-and-run behavior increases ' +
            'the likelihood that the activity was generated by an automated process.';

        action =
            'Review whether similar sessions are repeating from the same source or ' +
            'against the same checkout flow. Continue monitoring for additional ' +
            'automation signals or repeated transaction attempts.';
    } else if (hasWebDriver && hasNoMotion) {
        assessment =
            'WebDriver automation indicators were detected together with limited human interaction. ' +
            'This combination is consistent with browser-controlled automated activity.';

        action =
            'Monitor for repeated sessions showing the same automation pattern and review any ' +
            'associated checkout or login activity.';
    } else if (hasHighVelocity) {
        assessment =
            'The session showed an unusually high rate of activity within a short time window. ' +
            'This behavior may indicate scripted requests, automated testing, or repeated automated attempts.';

        action =
            'Review repeated activity from the same source and watch for clusters of requests, ' +
            'checkout attempts, or repeated transaction patterns.';
    } else if (hasSuspUA) {
        assessment =
            'The session presented a suspicious User-Agent pattern associated with potentially automated traffic.';

        action =
            'Continue monitoring this source and correlate the User-Agent signal with additional behavioral evidence.';
    } else if (risk === 'high') {
        assessment =
            'Strong automation indicators were detected during this session.';

        action =
            'Review repeated activity from the same source and continue monitoring for additional automation evidence.';
    } else if (risk === 'medium') {
        assessment =
            'Multiple behavioral signals suggest potentially automated activity, although the available evidence is not conclusive.';

        action =
            'Continue monitoring this session pattern and review repeated activity if similar signals appear again.';
    } else {
        assessment =
            'Limited automation evidence was detected during this session.';

        action =
            'Continue monitoring for additional behavioral signals or repeated activity.';
    }

    if (
        mode === 'pro' &&
        String(mitigationAction || '').toLowerCase() === 'kraken_tarpit_active'
    ) {
        action += ' Active mitigation was applied by IronPhantom.';
    }

    return { assessment, action };
}

function populateBotAnalysisModal(data) {
    const event = data?.latest_bot_event;
    const mode = String(
        data?.mode ||
        window.IronPhantomDashboard?.mode ||
        'free'
    ).toLowerCase();

    if (!event) {
        const riskEl = document.getElementById('ip-bot-analysis-risk');
        const typeEl = document.getElementById('ip-bot-analysis-type');
        const sessionEl = document.getElementById('ip-bot-analysis-session');
        const signalsEl = document.getElementById('ip-bot-analysis-signals');
        const observationEl = document.getElementById('ip-bot-analysis-observation');
        const responseEl = document.getElementById('ip-bot-analysis-response');
        const characteristicsEl = document.getElementById('ip-bot-analysis-characteristics');
        const assessmentEl = document.getElementById('ip-bot-analysis-assessment');
        const actionEl = document.getElementById('ip-bot-analysis-action');

        if (riskEl) {
            riskEl.classList.remove(
                'ip-bot-risk-low',
                'ip-bot-risk-medium',
                'ip-bot-risk-high'
            );

            riskEl.innerHTML =
                '<span class="ip-bot-risk-dot"></span>MONITORING';
        }

        if (typeEl) {
            typeEl.textContent = 'Awaiting bot activity';
        }

        if (sessionEl) {
            sessionEl.textContent = 'Monitoring active';
        }

        if (signalsEl) {
            signalsEl.textContent = 'Awaiting signals';
        }

        if (observationEl) {
            observationEl.textContent = 'Live monitoring';
        }

        if (responseEl) {
            responseEl.textContent = 'Monitoring';
        }

        if (characteristicsEl) {
            characteristicsEl.innerHTML = '';

            const row = document.createElement('div');
            row.className = 'ip-bot-evidence-row';

            const icon = document.createElement('div');
            icon.className = 'ip-bot-evidence-icon';
            icon.textContent = '◉';

            const copy = document.createElement('div');
            copy.className = 'ip-bot-evidence-copy';

            const title = document.createElement('strong');
            title.textContent = 'Awaiting behavioral evidence';

            const desc = document.createElement('span');
            desc.textContent =
                'No bot evidence detected yet. IronPhantom is monitoring behavioral telemetry in real time.';

            copy.appendChild(title);
            copy.appendChild(desc);

            row.appendChild(icon);
            row.appendChild(copy);

            characteristicsEl.appendChild(row);
        }

        if (assessmentEl) {
            assessmentEl.textContent =
                'No bot event is currently available for analysis.';
        }

        if (actionEl) {
            actionEl.textContent =
                'No action required. Continue monitoring.';
        }

        return;
    }

    const riskRaw = String(event.risk_level || 'low').toLowerCase();

    let risk = 'low';

    if (riskRaw === 'medium') {
        risk = 'medium';
    }

    if (riskRaw === 'high' || riskRaw === 'critical') {
        risk = 'high';
    }

    const riskEl = document.getElementById('ip-bot-analysis-risk');
    const typeEl = document.getElementById('ip-bot-analysis-type');
    const ipEl = document.getElementById('ip-bot-analysis-ip');
    const userAgentEl = document.getElementById('ip-bot-analysis-user-agent');
    const sessionEl = document.getElementById('ip-bot-analysis-session');
    const signalsEl = document.getElementById('ip-bot-analysis-signals');
    const observationEl = document.getElementById('ip-bot-analysis-observation');
    const responseEl = document.getElementById('ip-bot-analysis-response');
    const characteristicsEl = document.getElementById('ip-bot-analysis-characteristics');
    const assessmentEl = document.getElementById('ip-bot-analysis-assessment');
    const actionEl = document.getElementById('ip-bot-analysis-action');

    if (riskEl) {
        riskEl.classList.remove(
            'ip-bot-risk-low',
            'ip-bot-risk-medium',
            'ip-bot-risk-high'
        );

        riskEl.classList.add('ip-bot-risk-' + risk);
        riskEl.innerHTML =
            '<span class="ip-bot-risk-dot"></span>' +
            risk.toUpperCase() +
            ' RISK';
    }

    const displayType =
        event.display_pattern ||
        event.bot_type ||
        event.bot_signature ||
        'Automated activity';

    if (typeEl) {
        typeEl.textContent = displayType;
    }

    if (ipEl) {
        ipEl.textContent = event.source_ip_masked || '—';
    }

    if (userAgentEl) {
        userAgentEl.textContent = event.user_agent_masked || '—';
    }

    if (sessionEl) {
        sessionEl.textContent =
            event.id
                ? 'BOT-' + String(event.id)
                : 'Monitoring session';
    }

    const reasons = String(event.detection_reason || '')
        .split(/[+,|;]/)
        .map(item => item.trim())
        .filter(Boolean);

    const botSignalsDetected = Number(
        data?.bot_signals_today ??
        data?.high ??
        0
    );

    if (signalsEl) {
        signalsEl.textContent =
            botSignalsDetected > 0
                ? botSignalsDetected + ' detected'
                : '0 detected';
    }

    if (observationEl) {
        if (event.created_at) {
            try {
                const raw = String(event.created_at).replace(' ', 'T') + 'Z';
                const observedAt = new Date(raw);

                if (!Number.isNaN(observedAt.getTime())) {
                    const now = new Date();

                    const sameDay =
                        observedAt.getFullYear() === now.getFullYear() &&
                        observedAt.getMonth() === now.getMonth() &&
                        observedAt.getDate() === now.getDate();

                    const yesterday = new Date(now);
                    yesterday.setDate(now.getDate() - 1);

                    const wasYesterday =
                        observedAt.getFullYear() === yesterday.getFullYear() &&
                        observedAt.getMonth() === yesterday.getMonth() &&
                        observedAt.getDate() === yesterday.getDate();

                    const time = observedAt.toLocaleTimeString('en-GB', {
                        hour: '2-digit',
                        minute: '2-digit'
                    });

                    if (sameDay) {
                        observationEl.textContent = 'Today · ' + time;
                    } else if (wasYesterday) {
                        observationEl.textContent = 'Yesterday · ' + time;
                    } else {
                        observationEl.textContent =
                            observedAt.toLocaleDateString('en-GB', {
                                day: '2-digit',
                                month: '2-digit',
                                year: 'numeric'
                            }) +
                            ' · ' +
                            time;
                    }
                } else {
                    observationEl.textContent = event.created_at;
                }
            } catch (e) {
                observationEl.textContent = event.created_at;
            }
        } else {
            observationEl.textContent = 'Live monitoring';
        }
    }

    if (responseEl) {
        if (
            mode === 'pro' &&
            event.crawler_verified === true &&
            event.tarpit_status === 'skipped_verified_crawler'
        ) {
            responseEl.textContent = 'Tarpit Not Executed';
        } else if (
            mode === 'pro' &&
            event.mitigation_action === 'kraken_tarpit_active'
        ) {
            responseEl.textContent = 'Mitigated';
        } else {
            responseEl.textContent = 'Monitoring';
        }
    }

    if (characteristicsEl) {
        characteristicsEl.innerHTML = '';

        const evidence = reasons.length
            ? reasons
            : [
                event.bot_signature ||
                event.bot_type ||
                'Automated behavior detected'
            ];

        evidence.forEach(function (reason) {
            const row = document.createElement('div');
            row.className = 'ip-bot-evidence-row';

            const icon = document.createElement('div');
            icon.className = 'ip-bot-evidence-icon';
            icon.textContent = '▣';

            const copy = document.createElement('div');
            copy.className = 'ip-bot-evidence-copy';

            const title = document.createElement('strong');
            title.textContent = reason;

            const desc = document.createElement('span');
            desc.textContent = getBotSignalDescription(reason);

            copy.appendChild(title);
            copy.appendChild(desc);

            row.appendChild(icon);
            row.appendChild(copy);

            characteristicsEl.appendChild(row);
        });
    }

    const analysisSummary = getBotAnalysisSummary(
        reasons,
        risk,
        mode,
        event.mitigation_action
    );

    if (assessmentEl) {
        assessmentEl.textContent = analysisSummary.assessment;
    }

    if (actionEl) {
        if (
            mode === 'pro' &&
            event.crawler_verified === true &&
            event.tarpit_status === 'skipped_verified_crawler'
        ) {
            actionEl.textContent =
                'Verified crawler detected. KRAKEN tarpit was not executed.';
        } else {
            actionEl.textContent = analysisSummary.action;
        }
    }
}

function updateAlertsCard(data) {
    ironPhantomLatestBotAnalysisData = data;

    const alertsCard = document.getElementById('alerts-live-card');
    if (!alertsCard) return;

    const titleEl = document.getElementById('alerts-live-title');
    const badgeEl = document.getElementById('alerts-live-badge');
    const noteEl = document.getElementById('alerts-live-note');

    const rows = alertsCard.querySelectorAll('.ip-stat-list li');
    if (rows.length < 3) return;

    const mode = String(data.mode || window.IronPhantomDashboard?.mode || 'free').toLowerCase();

    const row0Label = rows[0].querySelector('.ip-alert-row-label');
    const row0Value = rows[0].querySelector('strong');

    const row1Label = rows[1].querySelector('.ip-alert-row-label');
    const row1Value = rows[1].querySelector('strong');

    const row2Label = rows[2].querySelector('.ip-alert-row-label');
    const row2Value = rows[2].querySelector('strong');

    if (!row0Label || !row0Value || !row1Label || !row1Value || !row2Label || !row2Value) {
        return;
    }

    if (mode === 'free') {
        const botSignalsToday = Number(data.bot_signals_today ?? data.high ?? 0);
        const lastSignal = data.last_signal || data.last_detection_text || 'No bot signals today';
        const riskLevel = data.risk_level_text || data.risk_level || 'Monitoring';

        if (titleEl) titleEl.textContent = 'Bot Monitoring Overview';
        if (badgeEl) badgeEl.textContent = 'MONITOR';
        if (noteEl) noteEl.style.display = 'block';

        row0Label.textContent = 'Total Bot Signals Detected:';
        row0Value.textContent = botSignalsToday;

        row1Label.textContent = 'Type:';
        row1Value.textContent = lastSignal;

        row2Label.textContent = 'Risk Level:';
        row2Value.textContent = riskLevel;

        alertsCard.setAttribute('data-mode', 'free');
    } else {
        if (titleEl) titleEl.textContent = 'Bot Mitigation Overview';
        if (badgeEl) badgeEl.textContent = 'PRO';
        if (noteEl) noteEl.style.display = 'none';

        row0Label.textContent = 'High-Risk Mitigated:';
        row0Value.textContent = data.high ?? 0;

        row1Label.textContent = 'Medium-Risk Mitigated:';
        row1Value.textContent = data.medium ?? 0;

        row2Label.textContent = 'Last Detection:';
        row2Value.textContent = data.last_detection_text ?? 'Monitoring active';

        alertsCard.setAttribute('data-mode', 'pro');
    }

    alertsCard.classList.remove('ok', 'warning', 'critical');

    const high = Number(data.high ?? 0);
    const medium = Number(data.medium ?? 0);
    const botSignals = Number(data.bot_signals_today ?? 0);

    if (high > 0 || botSignals > 0) {
        alertsCard.classList.add('critical');
    } else if (medium > 0) {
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

        console.log('IronPhantom alerts payload:', res.data);
        console.log('Latest bot event:', res.data.latest_bot_event);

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

document.addEventListener('DOMContentLoaded', () => {
    loadAlertsLive();
    setInterval(loadAlertsLive, ALERTS_REFRESH_MS);
});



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

    badge.className = 'ip-stat-badge'; 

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
            action: 'ironphantom_get_cerebrusx_status',
            nonce: IronPhantomDashboard.nonce,
            consume_toast: '0'
        })
    })
    .then(r => r.json())
    .then(r => {

        if (!r || !r.success || !r.data) {
            updateCerebrusXPreview();
            return;
        }

        const payload = r.data || {};

        const data = {
            ...payload,
            fire: Boolean(payload.fire),
            status: payload.fire ? 'active' : 'restricted',
            behavioral_engine: payload.behavioral_engine,
            anomaly_detection: payload.anomaly_detection,
            learning_mode: payload.learning_mode
        };

        
        updateCerebrusXBadge(data.status);

        
        
        updateCerebrusXCard(data);

        
        if (!data.fire) {
            updateCerebrusXPreview(data);
        }

    })
    .catch(() => {
        const s = document.getElementById('cx-status');
        if (s) s.textContent = 'Monitoring…';
    });
}

/* =========================================================
   CEREBRUS-X — ADMIN THREAT TOAST
   ---------------------------------------------------------
   Renders the live admin toast for real bot/threat events
   coming from the backend dashboard status endpoint.

========================================================= */

function formatMitigationLabel(action) {
    if (!action) return 'None';

    return String(action)
        .replace(/_/g, ' ')
        .replace(/\b\w/g, c => c.toUpperCase());
}

function triggerIronPhantomToast(d) {
    if (!d || typeof d !== 'object') return;

    let container = document.getElementById('ironphantom-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'ironphantom-toast-container';
        document.body.appendChild(container);
    }


    // Update notice uses the existing TRUSTED green appearance.
    // The original bot notification logic remains untouched below.
    if (d.kind === 'plugin_update') {
        const toast = document.createElement('div');
        toast.className = 'ironphantom-cx-toast pro variant-trusted plugin-update-notice';
        toast.setAttribute('role', 'status');

        const header = document.createElement('div');
        header.className = 'cx-header';

        const iconBox = document.createElement('span');
        iconBox.className = 'cx-risk-icon cx-icon-trusted';

        const ns = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(ns, 'svg');

        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('width', '21');
        svg.setAttribute('height', '21');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '1.8');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');

        const circle = document.createElementNS(ns, 'path');
        circle.setAttribute('d', 'M20 11a8 8 0 0 0-14-5L4 8');

        const arrow = document.createElementNS(ns, 'path');
        arrow.setAttribute('d', 'M4 4v4h4');

        const bottom = document.createElementNS(ns, 'path');
        bottom.setAttribute('d', 'M4 13a8 8 0 0 0 14 5l2-2');

        const bottomArrow = document.createElementNS(ns, 'path');
        bottomArrow.setAttribute('d', 'M16 16h4v4');

        svg.append(circle, arrow, bottom, bottomArrow);
        iconBox.appendChild(svg);

        const heading = document.createElement('div');
        heading.className = 'cx-header-text';

        const title = document.createElement('div');
        title.className = 'cx-subtitle';
        title.textContent = 'IronPhantom Update Available';

        heading.appendChild(title);

        const right = document.createElement('div');
        right.className = 'cx-header-actions';

        const close = document.createElement('button');
        close.className = 'cx-close-btn';
        close.type = 'button';
        close.setAttribute('aria-label', 'Close notification');
        close.textContent = '\u00d7';

        right.appendChild(close);
        header.append(iconBox, heading, right);

        const body = document.createElement('div');
        body.className = 'cx-body';

        const message = document.createElement('div');
        message.className = 'cx-details';
        message.textContent =
            'A new version (' + String(d.version || '') + ') is available.';

        const footer = document.createElement('div');
        footer.className = 'cx-status-line';

        const link = document.createElement('a');
        link.className = 'cx-update-link';
        link.href = d.url;
        link.textContent = 'View Update';

        footer.appendChild(link);
        body.append(message, footer);
        toast.append(header, body);
        container.appendChild(toast);

        requestAnimationFrame(() => toast.classList.add('show'));

        let closed = false;
        let timer;

        function dismissUpdate() {
            if (closed) return;
            closed = true;
            clearTimeout(timer);
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }

        close.addEventListener('click', dismissUpdate);
        timer = setTimeout(dismissUpdate, 15000);
        return;
    }

    const action = String(d.mitigation?.action || 'none');
    const actionLower = action.toLowerCase();
    const risk = String(d.risk_level || '').toLowerCase();
    const mode = String(d.mode || '').toLowerCase();
    const locked = mode === 'free' && actionLower.includes('available in pro');

    const rawConfidence = Number(d.confidence);
    const confidence = Number.isFinite(rawConfidence)
        ? Math.round(Math.max(0, Math.min(1, rawConfidence)) * 100)
        : null;

    let variant = 'pro';
    let title = 'Automation Detected';
    let severity = 'MONITOR';

    if (locked) {
        variant = 'free variant-locked';
        title = 'Threat Detected';
        severity = 'FREE';
    } else if (actionLower === 'heavy_delay' || risk === 'high') {
        variant = 'pro variant-critical';
        title = 'Aggressive Bot Attack';
        severity = 'HIGH';
    } else if (actionLower === 'js_challenge' || risk === 'medium') {
        variant = 'pro variant-challenge';
        title = 'Suspicious Automation';
        severity = 'MEDIUM';
    } else if (actionLower === 'light_delay') {
        variant = 'pro variant-mild';
        title = 'Automated Behavior Detected';
        severity = 'MONITOR';
    } else if (risk === 'trusted') {
        variant = 'pro variant-trusted';
        title = 'Trusted Activity Observed';
        severity = 'TRUSTED';
    }

    const toast = document.createElement('div');
    toast.className = 'ironphantom-cx-toast ' + variant;
    toast.setAttribute('role', 'status');

    const header = document.createElement('div');
    header.className = 'cx-header';

    const heading = document.createElement('div');
    heading.className = 'cx-header-text';

    const brand = document.createElement('div');
    brand.className = 'cx-title';
    brand.textContent = 'IRONPHANTOM / CEREBRUS-X';

    const subtitle = document.createElement('div');
    subtitle.className = 'cx-subtitle';
    subtitle.textContent = title;

    heading.append(subtitle);

    const right = document.createElement('div');
    right.className = 'cx-header-actions';

    const badge = document.createElement('span');
    badge.className = 'cx-severity';
    badge.textContent = severity;

    const close = document.createElement('button');
    close.className = 'cx-close-btn';
    close.type = 'button';
    close.setAttribute('aria-label', 'Close notification');
    close.textContent = '\u00d7';

    right.append(badge, close);

    // IronPhantom — Risk icon (local SVG, no external assets)
    const svgNS = 'http://www.w3.org/2000/svg';

    const iconBox = document.createElement('span');
    iconBox.className = 'cx-risk-icon';

    const svg = document.createElementNS(svgNS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('width', '21');
    svg.setAttribute('height', '21');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '1.8');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');

    function addSvgPath(d) {
        const path = document.createElementNS(svgNS, 'path');
        path.setAttribute('d', d);
        svg.appendChild(path);
    }

    if (risk === 'high') {
        iconBox.classList.add('cx-icon-high');
        addSvgPath('M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10');
        addSvgPath('M12 8v5');
        addSvgPath('M12 17h.01');
    } else if (risk === 'medium') {
        iconBox.classList.add('cx-icon-medium');
        addSvgPath('M7 3H5a2 2 0 0 0-2 2v2');
        addSvgPath('M17 3h2a2 2 0 0 1 2 2v2');
        addSvgPath('M7 21H5a2 2 0 0 1-2-2v-2');
        addSvgPath('M17 21h2a2 2 0 0 0 2-2v-2');
        addSvgPath('M2 12s3.5-5 10-5 10 5 10 5-3.5 5-10 5S2 12 2 12');
        addSvgPath('M12 10a2 2 0 1 0 0 4 2 2 0 0 0 0-4');
    } else {
        iconBox.classList.add('cx-icon-trusted');
        addSvgPath('M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10');
        addSvgPath('m9 12 2 2 4-4');
    }

    iconBox.appendChild(svg);
    header.append(iconBox, heading, right);


    const body = document.createElement('div');
    body.className = 'cx-body';

    const summary = document.createElement('div');
    summary.className = 'cx-summary';

    const bot = document.createElement('div');
    const botLabel = document.createElement('span');
    botLabel.className = 'cx-field-label';
    botLabel.textContent = 'DETECTION';

    const botValue = document.createElement('strong');
    botValue.textContent = String(d.bot_type || 'Unknown');

    bot.append(botLabel, botValue);

    const score = document.createElement('div');
    score.className = 'cx-confidence';

    const scoreLabel = document.createElement('span');
    scoreLabel.className = 'cx-field-label';
    scoreLabel.textContent = 'CONFIDENCE';

    const scoreValue = document.createElement('strong');
    scoreValue.textContent = confidence === null ? 'N/A' : confidence + '%';

    score.append(scoreLabel, scoreValue);
    summary.append(bot);

    const details = document.createElement('div');
    details.className = 'cx-details';

    function addDetail(label, value) {
        if (value === undefined || value === null || value === '') return;

        const line = document.createElement('div');
        line.className = 'cx-detail-line';

        const name = document.createElement('span');
        name.className = 'cx-detail-label';
        name.textContent = label + ': ';

        const text = document.createElement('span');
        text.textContent = String(value);

        line.append(name, text);
        details.appendChild(line);
    }

    const passive = ['none', 'monitor', 'shadow', 'allow', 'log', 'observe', ''].includes(actionLower);

    addDetail('Mitigation', locked ? 'Available in Pro' : formatMitigationLabel(action));
    addDetail('Detection reason', d.merchant_intelligence?.detection_reason);
    addDetail('Business impact', d.merchant_intelligence?.business_impact);

    const footer = document.createElement('div');
    footer.className = 'cx-status-line';

    const status = document.createElement('span');
    status.textContent = locked
        ? 'Monitoring · Pro mitigation available'
        : passive
            ? 'Monitoring active · No mitigation applied'
            : 'Mitigation reported: ' + formatMitigationLabel(action);

    footer.appendChild(status);
    body.append(summary, details, footer);
    toast.append(header, body);
    container.appendChild(toast);

    requestAnimationFrame(() => toast.classList.add('show'));

    let closed = false;
    let timer;

    function dismiss() {
        if (closed) return;
        closed = true;
        clearTimeout(timer);
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }

    close.addEventListener('click', dismiss);
    timer = setTimeout(dismiss, 9000);
}

/* =========================================================
   CEREBRUS-X — ALERT CARD (REAL EVENTS)
   Source: /api/cerebrusx/status
========================================================= */

const IRONPHANTOM_BOT_TOASTS_ENABLED = false;


// Update notice: one check per dashboard visit, after a random delay.
// The server enforces the 24-hour limit per WordPress administrator.
(function scheduleIronPhantomUpdateNotice() {
    function start() {
        if (!window.IronPhantomDashboard) return;

        // Only the main IronPhantom dashboard.
        // Bot Analysis card is present on this screen.
        if (!document.getElementById('cerebrusx-card')) return;

        const delay = 30000 + Math.floor(Math.random() * 90001);

        setTimeout(async function () {
            try {
                const response = await fetch(IronPhantomDashboard.ajaxurl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type':
                            'application/x-www-form-urlencoded; charset=UTF-8'
                    },
                    body: new URLSearchParams({
                        action: 'ironphantom_check_update_notice',
                        nonce: IronPhantomDashboard.nonce
                    })
                });

                if (!response.ok) return;

                const result = await response.json();

                if (
                    result?.success === true &&
                    result?.data?.available === true
                ) {
                    triggerIronPhantomToast({
                        kind: 'plugin_update',
                        version: result.data.version,
                        url: result.data.url
                    });
                }
            } catch (error) {
                // Never disrupt the dashboard if update checks fail.
            }
        }, delay);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, {once: true});
    } else {
        start();
    }
})();



function loadCerebrusXAlert() {
    if (!window.IronPhantomDashboard) return;

    fetch(IronPhantomDashboard.ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
        },
        body: new URLSearchParams({
            action: 'ironphantom_get_cerebrusx_status',
            nonce: IronPhantomDashboard.nonce,
            consume_toast: IRONPHANTOM_BOT_TOASTS_ENABLED ? '1' : '0'
        })
    })
    .then(r => r.json())
    .then(r => {
        // Se non ci sono dati base, standby silenzioso
        if (!r || !r.success || !r.data) {
            return;
        }

        const payload = r.data || {};

        
        const d = {
            ...payload,
            fire: Boolean(payload.fire),
            status: payload.fire ? 'active' : 'restricted'
        };

        // ============================================================
        
        // ============================================================
        if (d.show_toast === true && IRONPHANTOM_BOT_TOASTS_ENABLED) {
            if (typeof triggerIronPhantomToast === 'function') {
                triggerIronPhantomToast(d);
            }
        }

        // ============================================================
        
        // ============================================================
        const card = document.getElementById('cerebrusx-card');
        const badge = card?.querySelector('.ip-stat-badge');

        if (badge) {
            if (d.fire) {
                badge.textContent = 'THREAT';
                badge.classList.remove('active', 'warning', 'preview');
                badge.classList.add('critical');
            } else {
                badge.textContent = 'LIVE';
                badge.classList.remove('warning', 'critical', 'preview');
                badge.classList.add('active');
            }
        }

        
        if (card) {
            card.classList.add('ip-checked');
            setTimeout(() => card.classList.remove('ip-checked'), 300);
        }
    })
    .catch(() => {
        // silenzioso: non deve forzare preview o header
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

        
        card.classList.add('ip-checked');
        setTimeout(() => card.classList.remove('ip-checked'), 200);
    })
    .catch(() => {
        // silenzioso: la card resta con —
    });
}


/* =========================================
   UPGRADE BUTTON SYNC
========================================= */
function syncUpgradeButton(mode) {
    const upgradeWrap = document.querySelector('.ip-free-upgrade-wrap');
    const upgradeBtn = document.getElementById('ip-upgrade-pro-btn');

    if (!upgradeWrap || !upgradeBtn) {
        return;
    }

    const normalizedMode = String(mode || 'free').toLowerCase();

    if (normalizedMode === 'pro') {
        upgradeWrap.style.display = 'none';
        upgradeBtn.disabled = true;
        upgradeBtn.classList.remove('is-loading');
    } else {
        upgradeWrap.style.display = '';
        upgradeBtn.disabled = false;
    }
}

/* =========================================================
   CEREBRUS-X — COMPLETE REAL-TIME ENGINE
========================================================= */

function updateCerebrusXCard(d) {
    if (!d) return;

    
    const userEl = document.getElementById('cx-user');
    const scoreEl = document.getElementById('cx-score');
    const levelEl = document.getElementById('cx-level');
    const patternEl = document.getElementById('cx-pattern');
    const confidenceEl = document.getElementById('cx-confidence');
    const trendEl = document.getElementById('cx-trend');
    const decisionEl = document.getElementById('cx-decision');
    const statusEl = document.getElementById('cx-status');
    const card = document.getElementById('cerebrusx-card') || (statusEl ? statusEl.closest('.ip-stat-card') : null);

    if (!card) return;

    
    const mode = String(d.mode || 'free').toLowerCase();

    // Sync live CTA visibility with current plan mode
    syncUpgradeButton(mode);

        

    
    
    userEl.textContent =
        d.user_id ||
        d.ip ||
        d.bot_type ||
        'IDLE';

    
    patternEl.textContent =
        d.pattern ||
        d.bot_type ||
        d.merchant_intelligence?.detection_reason ||
        'Scanning traffic...';

    levelEl.textContent =
        d.risk_level ||
        'Monitoring';

    
    trendEl.textContent =
        d.trend ||
        (d.fire ? '↑ Threat detected' : '→ Stable');

    
    confidenceEl.textContent =
        (typeof d.confidence === 'number')
            ? (d.confidence <= 1
                ? Math.round(d.confidence * 100) + '%'
                : Math.round(d.confidence) + '%')
            : '—';

    

    if (userEl.textContent === 'IDLE') {
        userEl.classList.add('cx-is-analyzing');
    } else {
        userEl.classList.remove('cx-is-analyzing');
    }

    if (patternEl.textContent.includes('Scanning')) {
        patternEl.classList.add('cx-is-analyzing');
    } else {
        patternEl.classList.remove('cx-is-analyzing');
    }

    
    if (typeof d.risk_score === 'number') {

        scoreEl.textContent = d.risk_score + '%';
        scoreEl.classList.remove('cx-is-analyzing');

        decisionEl.textContent =
            d.suggestion ||
            d.merchant_intelligence?.prevention_tip ||
            'Monitoring';

    } else {

        scoreEl.textContent = 'ANALYZING';
        scoreEl.classList.add('cx-is-analyzing');
        decisionEl.textContent = 'AI Engine Observing...';

    }

    
    if (statusEl) {
        statusEl.textContent =
            (typeof d.risk_score === 'number' && d.risk_score > 60)
                ? 'Behavioral deviation detected'
                : 'Monitoring user activity';
    }

    
    card.classList.remove('cx-status-critical', 'cx-status-safe');

    if (typeof d.risk_score === 'number' && d.risk_score >= 60) {
        card.classList.add('cx-status-critical');
    } else {
        card.classList.add('cx-status-safe');
    }

    
    card.style.transform = 'scale(1.01)';
    setTimeout(() => {
        card.style.transform = 'scale(1)';
    }, 200);

    card.classList.add('ip-checked');
    setTimeout(() => card.classList.remove('ip-checked'), 250);
}

/* =========================================================
   CEREBRUS-X — STANDBY / PREVIEW MODE (LOCKED TO LIVE)
   ========================================================= */
function updateCerebrusXPreview(d = {}) {
    updateCerebrusXCard({
        mode: d.mode || 'free',
        user_id: 'IDLE',
        pattern: 'Behavioral baseline active',
        risk_level: 'Monitoring',
        trend: '→ Stable',
        risk_score: 0
    });

    const badge = document.querySelector('#cerebrusx-card .ip-stat-badge');
    if (badge) {
        badge.textContent = 'LIVE';
        badge.style.display = 'inline-flex';
        badge.classList.remove('warning');
        badge.classList.add('active');
    }

    const statusEl = document.getElementById('cx-status');
    if (statusEl) {
        statusEl.textContent = 'Cerebrus-X continuously monitors behavioral signals to detect account takeover patterns and suspicious automated activity';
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
   SENSOR TOGGLE – DASHBOARD
========================================= */

document.addEventListener("DOMContentLoaded", function () {
    const sensorToggle = document.getElementById("ip-sensor-toggle");
    const sensorBadge = document.getElementById("ip-sensor-badge");
    const sensorStatusText = document.getElementById("ip-sensor-status-text");

    if (sensorBadge && sensorToggle && sensorToggle.checked) {
        sensorBadge.classList.add("ip-sensor-active");
    }

    if (!sensorToggle || typeof IronPhantomDashboard === "undefined") {
        console.warn("[IronPhantom Dashboard] Sensor toggle not initialized.");
        return;
    }

    sensorToggle.addEventListener("change", async function () {
        const enabled = sensorToggle.checked ? "1" : "0";

        const formData = new FormData();
        formData.append("action", "ironphantom_toggle_sensor");
        formData.append("enabled", enabled);
        formData.append("nonce", IronPhantomDashboard.nonce);

        try {
            const response = await fetch(IronPhantomDashboard.ajaxurl, {
                method: "POST",
                body: formData,
                credentials: "same-origin"
            });

            const result = await response.json();


            if (!response.ok || !result || !result.success) {
                throw new Error(
                    result && result.data && result.data.reason
                        ? result.data.reason
                        : "toggle_failed"
                );
            }

            if (enabled === "1") {
                if (sensorBadge) {
                    sensorBadge.textContent = "ON";
                    sensorBadge.classList.add("ip-sensor-active");
                }
                if (sensorStatusText) sensorStatusText.textContent = "Real-time behavioral risk analysis";
            } else {
                if (sensorBadge) {
                    sensorBadge.textContent = "OFF";
                    sensorBadge.classList.remove("ip-sensor-active");
                }
                if (sensorStatusText) sensorStatusText.textContent = "Behavioral analysis disabled";
            }

        } catch (error) {
            console.error("[IronPhantom Dashboard] Sensor toggle save failed:", error);
            sensorToggle.checked = !sensorToggle.checked;
        }
    });
});


/* =========================================
   SENSOR STATUS – LIVE SYNC
========================================= */
async function loadSensorStatus() {

    const sensorToggle = document.getElementById("ip-sensor-toggle");
    const sensorBadge = document.getElementById("ip-sensor-badge");
    const sensorStatusText = document.getElementById("ip-sensor-status-text");

    if (!sensorToggle || typeof IronPhantomDashboard === "undefined") {
        return;
    }

    const formData = new FormData();
    formData.append("action", "ironphantom_get_sensor_status");
    formData.append("nonce", IronPhantomDashboard.nonce);

    try {
        const response = await fetch(IronPhantomDashboard.ajaxurl, {
            method: "POST",
            body: formData,
            credentials: "same-origin"
        });

        const result = await response.json();

        if (!response.ok || !result || !result.success || !result.data) {
            return;
        }

        const enabled = result.data.sensor_enabled === "1";

        const periodFilter = document.getElementById('ip-period-filter');
        const serverPeriod = String(
            result.data.transaction_period || ''
        ).toLowerCase();

        const allowedPeriods = ['24h', '7d', '30d', 'all'];

        if (
            periodFilter &&
            allowedPeriods.includes(serverPeriod) &&
            periodFilter.value !== serverPeriod
        ) {
            periodFilter.value = serverPeriod;
            applyIronPhantomTransactionFilters(true);
        }

        sensorToggle.checked = enabled;

        if (sensorBadge) {
            sensorBadge.textContent = enabled ? "ON" : "OFF";
            sensorBadge.classList.toggle("ip-sensor-active", enabled);
        }

        if (sensorStatusText) {
            sensorStatusText.textContent = enabled
                ? "Real-time behavioral risk analysis"
                : "Behavioral analysis disabled";
        }

    } catch (error) {
        console.error("[IronPhantom Dashboard] Sensor status sync failed:", error);
    }
}


/* =========================================
   IRONPHANTOM PRO TRIAL STATUS REFRESH
   Sync trial expiration when dashboard loads
   ========================================= */

document.addEventListener('DOMContentLoaded', function () {
    const dashboard = document.querySelector('.ironphantom-dashboard');

    if (!dashboard || dashboard.dataset.ipTrialActive !== '1') {
        return;
    }

    const ajaxUrl = window.ironphantomUpgrade?.ajax_url;
    const nonce = window.ironphantomUpgrade?.nonce;

    if (!ajaxUrl || !nonce) {
        return;
    }

    const body = new URLSearchParams();
    body.append('action', 'ironphantom_refresh_trial_status');
    body.append('nonce', nonce);

    fetch(ajaxUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
        },
        body: body.toString()
    })
    .then(function (response) {
        if (!response.ok) {
            throw new Error('Trial status refresh failed');
        }

        return response.json();
    })
    .then(function (result) {
        if (!result || !result.success || !result.data) {
            return;
        }

        const data = result.data;

        if (data.mode === 'free' || data.trial_active === false) {
            window.location.reload();
        }
    })
    .catch(function (error) {
        console.error('[IronPhantom] Trial status refresh failed:', error);
    });
});

/* =========================================
   IRONPHANTOM FREE → PRO TRIAL CTA
   Modal-based confirmation flow
   ========================================= */

document.addEventListener('DOMContentLoaded', function () {
    const upgradeBtn = document.getElementById('ip-upgrade-pro-btn');

    const dashboardRoot = document.querySelector('.ironphantom-dashboard');
    const trialUsed = dashboardRoot
        ? dashboardRoot.getAttribute('data-ip-trial-used') === '1'
        : false;

    const trialModal = document.getElementById('ip-pro-trial-modal');
    const trialModalClose = document.getElementById('ip-trial-modal-close');
    const trialModalX = document.getElementById('ip-trial-modal-x');
    const confirmTrialBtn = document.getElementById('ip-confirm-trial');
    const privacyCheck = document.getElementById('ip-trial-privacy-check');

    const proKeyModal = document.getElementById('ip-pro-key-modal');
    const proKeyModalClose = document.getElementById('ip-pro-key-modal-close');
    const proKeyModalX = document.getElementById('ip-pro-key-modal-x');
    const proKeyInput = document.getElementById('ip-pro-license-key');
    const proKeyMessage = document.getElementById('ip-pro-key-message');
    const activateProKeyBtn = document.getElementById('ip-activate-pro-key');

    if (!upgradeBtn) {
        return;
    }

    if (!trialModal || !confirmTrialBtn || !privacyCheck) {
        console.warn('[IronPhantom] Pro trial modal elements missing.');
        return;
    }

    function openTrialModal() {
        trialModal.classList.add('is-active');
        trialModal.setAttribute('aria-hidden', 'false');
        privacyCheck.checked = false;
        confirmTrialBtn.disabled = true;
        confirmTrialBtn.classList.remove('is-loading');
    }

    function closeTrialModal() {
        trialModal.classList.remove('is-active');
        trialModal.setAttribute('aria-hidden', 'true');
        confirmTrialBtn.classList.remove('is-loading');
        confirmTrialBtn.disabled = !privacyCheck.checked;
    }

    function updateConfirmState() {
        confirmTrialBtn.disabled = !privacyCheck.checked;
    }

    function openProKeyModal() {
        if (!proKeyModal) {
            console.warn('[IronPhantom] Pro key modal missing.');
            return;
        }

        proKeyModal.classList.add('is-active');
        proKeyModal.setAttribute('aria-hidden', 'false');

        if (proKeyInput) {
            proKeyInput.value = '';
            setTimeout(function () {
                proKeyInput.focus();
            }, 50);
        }

        if (proKeyMessage) {
            proKeyMessage.textContent = '';
            proKeyMessage.className = 'ip-pro-key-message';
        }
    }

    function closeProKeyModal() {
        if (!proKeyModal) {
            return;
        }

        proKeyModal.classList.remove('is-active');
        proKeyModal.setAttribute('aria-hidden', 'true');

        if (proKeyMessage) {
            proKeyMessage.textContent = '';
            proKeyMessage.className = 'ip-pro-key-message';
        }
    }

    upgradeBtn.addEventListener('click', function () {
        if (trialUsed) {
            openProKeyModal();
            return;
        }

        openTrialModal();
    });

    if (proKeyModalClose) {
        proKeyModalClose.addEventListener('click', closeProKeyModal);
    }

    if (proKeyModalX) {
        proKeyModalX.addEventListener('click', closeProKeyModal);
    }

    if (activateProKeyBtn) {
        activateProKeyBtn.addEventListener('click', function () {
            const apiKey = proKeyInput ? proKeyInput.value.trim() : '';

            if (!apiKey) {
                if (proKeyMessage) {
                    proKeyMessage.textContent = 'Enter your Pro license key.';
                    proKeyMessage.className = 'ip-pro-key-message is-error';
                }
                return;
            }

            if (apiKey.length < 8) {
                if (proKeyMessage) {
                    proKeyMessage.textContent = 'The license key format looks invalid.';
                    proKeyMessage.className = 'ip-pro-key-message is-error';
                }
                return;
            }

            if (
                typeof ironphantomnonce === 'undefined' ||
                !ironphantomnonce.ajaxurl ||
                !ironphantomnonce.pro_license_nonce
            ) {
                if (proKeyMessage) {
                    proKeyMessage.textContent = 'IronPhantom activation service is not available.';
                    proKeyMessage.className = 'ip-pro-key-message is-error';
                }
                return;
            }

            activateProKeyBtn.disabled = true;
            activateProKeyBtn.classList.add('is-loading');

            if (proKeyMessage) {
                proKeyMessage.textContent = 'Verifying Pro license...';
                proKeyMessage.className = 'ip-pro-key-message is-info';
            }

            const body = new URLSearchParams();
            body.append('action', 'ironphantom_activate_pro_license');
            body.append('nonce', ironphantomnonce.pro_license_nonce);
            body.append('license_key', apiKey);

            fetch(ironphantomnonce.ajaxurl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                credentials: 'same-origin',
                body: body.toString()
            })
            .then(function (response) {
                return response.json();
            })
            .then(function (result) {
                if (!result || !result.success) {
                    const message =
                        result &&
                        result.data &&
                        result.data.message
                            ? result.data.message
                            : 'The Pro license key could not be verified.';

                    throw new Error(message);
                }

                const data = result.data || {};
                const mode = String(data.mode || '').toLowerCase();

                if (mode !== 'pro') {
                    throw new Error(
                        'This key is valid, but it does not enable IronPhantom Pro.'
                    );
                }

                if (proKeyMessage) {
                    proKeyMessage.textContent = 'IronPhantom Pro activated successfully.';
                    proKeyMessage.className = 'ip-pro-key-message is-success';
                }

                window.location.reload();
            })
            .catch(function (error) {
                activateProKeyBtn.disabled = false;
                activateProKeyBtn.classList.remove('is-loading');

                if (proKeyMessage) {
                    proKeyMessage.textContent =
                        error && error.message
                            ? error.message
                            : 'Unable to activate IronPhantom Pro.';
                    proKeyMessage.className = 'ip-pro-key-message is-error';
                }
            });
        });
    }

    if (trialModalClose) {
        trialModalClose.addEventListener('click', closeTrialModal);
    }

    if (trialModalX) {
        trialModalX.addEventListener('click', closeTrialModal);
    }

    trialModal.addEventListener('click', function (event) {
        if (event.target === trialModal) {
            closeTrialModal();
        }
    });

    privacyCheck.addEventListener('change', updateConfirmState);

    confirmTrialBtn.addEventListener('click', function () {
        const ajaxUrl = window.ironphantomUpgrade?.ajax_url;
        const nonce = window.ironphantomUpgrade?.nonce;

        if (!privacyCheck.checked) {
            alert('Please accept the Privacy Policy to continue.');
            return;
        }

        if (!ajaxUrl || !nonce) {
            alert('Trial configuration missing.');
            return;
        }

        confirmTrialBtn.disabled = true;
        confirmTrialBtn.classList.add('is-loading');

        const body = new URLSearchParams();
        body.append('action', 'ironphantom_activate_pro_trial');
        body.append('nonce', nonce);

        fetch(ajaxUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            body: body.toString()
        })
        .then(function (response) {
            return response.text().then(function (text) {
                let parsed = null;

                try {
                    parsed = JSON.parse(text);
                } catch (e) {
                    parsed = { raw_text: text };
                }

                return {
                    okHttp: response.ok,
                    status: response.status,
                    parsed: parsed
                };
            });
        })
        .then(function (payload) {

            const result = payload.parsed;
            const data = result?.data || {};

            /*
             * Trial already completed.
             * Keep the merchant on Free and show the result inside
             * the IronPhantom modal instead of a browser alert.
             */
            if (
                data.mode === 'free' &&
                data.trial_used === true &&
                data.trial_active === false
            ) {
                const title = document.getElementById('ip-trial-modal-title');
                const intro = document.getElementById('ip-trial-modal-intro');
                const benefits = document.getElementById('ip-trial-modal-benefits');
                const note = document.getElementById('ip-trial-modal-note');
                const privacy = document.getElementById('ip-trial-modal-privacy');

                trialModal.classList.add('ip-trial-completed');

                if (title) {
                    title.textContent = 'Your Pro Trial Has Ended';
                }

                if (intro) {
                    intro.innerHTML =
                        'Your 5-day <b>IronPhantom Pro</b> trial is complete.';
                }

                if (benefits) {
                    benefits.innerHTML =
                        '<li><strong>IronPhantom Free remains active</strong></li>' +
                        '<li><strong>Transaction history preserved</strong></li>' +
                        '<li><strong>Security data preserved</strong></li>';
                }

                if (note) {
                    note.innerHTML =
                        '<p><strong>Your protection continues with IronPhantom Free.</strong></p>' +
                        '<p>You can upgrade to Pro anytime to restore advanced protection features.</p>';
                }

                if (privacy) {
                    privacy.style.display = 'none';
                }

                confirmTrialBtn.style.display = 'none';
                trialModalClose.textContent = 'Continue with Free';

                confirmTrialBtn.disabled = true;
                confirmTrialBtn.classList.remove('is-loading');

                return;
            }

            if (!payload.okHttp || !result || !result.success || data.mode !== 'pro') {
                throw new Error(
                    data.message ||
                    data.error ||
                    result?.message ||
                    result?.raw_text ||
                    'Unable to activate Pro trial'
                );
            }

            closeTrialModal();
            window.location.reload();
        })
        .catch(function (error) {
            console.error('[IronPhantom] Pro trial error:', error);
            alert(error.message || 'Unable to activate Pro trial.');

            confirmTrialBtn.disabled = !privacyCheck.checked;
            confirmTrialBtn.classList.remove('is-loading');
        });
    });
});

/* =========================================================
   BOT ACTIVITY MINI-CHART DATA
   ========================================================= */

let ironPhantomLastBotTotal = null;

function loadBotActivity() {

    if (typeof IronPhantomDashboard === 'undefined') {
        return;
    }

    fetch(IronPhantomDashboard.ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
            action: 'ironphantom_get_bot_activity',
            nonce: IronPhantomDashboard.nonce
        })
    })
    .then(response => response.json())
    .then(result => {

        if (
            !result ||
            !result.success ||
            !result.data
        ) {
            return;
        }

        const data = result.data;

        const labels = Array.isArray(data.labels)
            ? data.labels
            : [];

        const series = Array.isArray(data.series)
            ? data.series.map(value => Number(value) || 0)
            : [];

        const totalEvents = Number(data.total_events) || 0;

        const hasNewBotEvent =
            ironPhantomLastBotTotal !== null &&
            totalEvents > ironPhantomLastBotTotal;

        ironPhantomLastBotTotal = totalEvents;

        renderBotActivityMiniChart({
            labels,
            series,
            totalEvents,
            hasNewBotEvent
        });
    })
    .catch(error => {
        console.warn(
            'IronPhantom BOT activity unavailable:',
            error
        );
    });
}


function renderBotActivityMiniChart(data) {

    const container =
        document.getElementById('ip-bot-activity-chart');

    if (!container) return;

    const total =
        Number(data.totalEvents) || 0;

    let series =
        Array.isArray(data.series)
            ? data.series.slice(-12).map(value => Number(value) || 0)
            : [];

    /*
     * Manteniamo una finestra stabile di 12 campioni.
     * I campioni mancanti vengono rappresentati come zero.
     */
    while (series.length < 12) {
        series.unshift(0);
    }

    const width = 160;
    const height = 28;
    const paddingX = 2;
    const paddingY = 3;

    const maxValue =
        Math.max(1, ...series);

    const usableWidth =
        width - (paddingX * 2);

    const usableHeight =
        height - (paddingY * 2);

    const points = series.map((value, index) => {

        const x =
            paddingX +
            (index / (series.length - 1)) * usableWidth;

        const y =
            height -
            paddingY -
            ((value / maxValue) * usableHeight);

        return {
            x: Number(x.toFixed(2)),
            y: Number(y.toFixed(2)),
            value
        };
    });

    const linePoints =
        points
            .map(point => `${point.x},${point.y}`)
            .join(' ');

    const baseline =
        height - paddingY;

    const areaPoints =
        `${paddingX},${baseline} ` +
        linePoints +
        ` ${width - paddingX},${baseline}`;

    const lastPoint =
        points[points.length - 1];

    const liveClass =
        data.hasNewBotEvent
            ? ' is-live-event'
            : '';

    container.innerHTML = `
        <div class="ip-mini-chart-heading">
            BOT ACTIVITY TODAY
        </div>

        <div class="ip-mini-chart-value">
            ${total} events
            <span class="ip-bot-live-indicator${liveClass}">
                <span class="ip-bot-live-dot"></span>
                LIVE
            </span>
        </div>

        <div class="ip-bot-soc-chart">

            <svg
                class="ip-bot-sparkline"
                viewBox="0 0 ${width} ${height}"
                preserveAspectRatio="none"
                aria-hidden="true"
            >
                <defs>
                    <linearGradient
                        id="ipBotAreaGradient"
                        x1="0"
                        y1="0"
                        x2="0"
                        y2="1"
                    >
                        <stop
                            offset="0%"
                            stop-color="#2dff82"
                            stop-opacity=".28"
                        />
                        <stop
                            offset="100%"
                            stop-color="#2dff82"
                            stop-opacity="0"
                        />
                    </linearGradient>

                    <filter
                        id="ipBotLineGlow"
                        x="-30%"
                        y="-100%"
                        width="160%"
                        height="300%"
                    >
                        <feGaussianBlur
                            stdDeviation="1.2"
                            result="blur"
                        />
                        <feMerge>
                            <feMergeNode in="blur"/>
                            <feMergeNode in="SourceGraphic"/>
                        </feMerge>
                    </filter>
                </defs>

                <polygon
                    class="ip-bot-sparkline-area"
                    points="${areaPoints}"
                />

                <polyline
                    class="ip-bot-sparkline-line"
                    points="${linePoints}"
                />

                <circle
                    class="ip-bot-sparkline-point${liveClass}"
                    cx="${lastPoint.x}"
                    cy="${lastPoint.y}"
                    r="1.8"
                />
            </svg>

            <span class="ip-bot-soc-scan"></span>
        </div>
    `;

    if (data.hasNewBotEvent) {

        container.classList.remove('is-updated');

        void container.offsetWidth;

        container.classList.add('is-updated');
    }
}


/* =========================================
   IRONPHANTOM – LIVE DASHBOARD CONTROLLER
========================================= */

function ironphantomLiveRefresh() {

    if (document.visibilityState !== 'visible') return;

    if (typeof loadSystemStatusLive === 'function') {
        loadSystemStatusLive();
    }

    if (typeof loadSensorStatus === 'function') {
        loadSensorStatus();
    }

    if (typeof loadAlertsLive === 'function') {
        loadAlertsLive();
    }

    if (typeof loadIronPhantomTransactions === 'function') {
        loadIronPhantomTransactions();
    }

    if (typeof loadBotActivity === 'function') {
        loadBotActivity();
    }

    if (typeof loadCerebrusXStatus === 'function') {
        loadCerebrusXStatus(); 
    }

    if (typeof loadCerebrusXAlert === 'function') {
        loadCerebrusXAlert();  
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
    setInterval(ironphantomLiveRefresh, 30000); 

    if (typeof loadCerebrusXSystemStatus === 'function') {
        loadCerebrusXSystemStatus();
    }

    if (typeof loadCerebrusXStatus === 'function') {
        loadCerebrusXStatus();
        setInterval(loadCerebrusXStatus, 60000);
    }
});


/* =========================================================
 * IronPhantom Custom Dashboard Popup
 * Replaces native browser alert/confirm dialogs with
 * a branded security-style modal for warnings, confirmations,
 * and operational error messages inside the dashboard.
 * ========================================================= */

function ironphantomPopup(title, message) {
    return new Promise((resolve) => {
        const old = document.getElementById('ip-popup-overlay');
        if (old) old.remove();

        const overlay = document.createElement('div');
        overlay.id = 'ip-popup-overlay';
        overlay.style.position = 'fixed';
        overlay.style.inset = '0';
        overlay.style.background = 'rgba(8, 10, 14, 0.10)';
        overlay.style.backdropFilter = 'none';
        overlay.style.webkitBackdropFilter = 'none';
        overlay.style.display = 'flex';
        overlay.style.alignItems = 'center';
        overlay.style.justifyContent = 'center';
        overlay.style.zIndex = '999999';

        const modal = document.createElement('div');
        modal.style.width = 'min(430px, calc(100vw - 32px))';
        modal.style.background = 'linear-gradient(180deg, #0b0b0d 0%, #121216 100%)';
        modal.style.border = '1px solid rgba(179, 0, 0, 0.35)';
        modal.style.borderRadius = '18px';
        modal.style.padding = '24px';
        modal.style.boxShadow = '0 20px 60px rgba(0,0,0,0.55)';
        modal.style.color = '#f5f5f5';
        modal.style.fontFamily = 'inherit';
        modal.style.position = 'relative';

        modal.innerHTML = `
            <div style="display:flex; align-items:center; gap:10px; margin-bottom:14px;">
                <div style="
                    width:10px;
                    height:10px;
                    border-radius:50%;
                    background:#b30000;
                    box-shadow:0 0 12px rgba(179,0,0,0.85);
                "></div>
                <div style="
                    font-size:12px;
                    letter-spacing:0.14em;
                    text-transform:uppercase;
                    color:rgba(255,255,255,0.55);
                    font-weight:700;
                ">
                    IronPhantom Alert
                </div>
            </div>

            <div style="
                font-size:19px;
                font-weight:700;
                margin-bottom:10px;
                color:#ffffff;
            ">
                ${escapeHtml(title)}
            </div>

            <div style="
                font-size:14px;
                line-height:1.65;
                color:rgba(255,255,255,0.78);
                margin-bottom:20px;
            ">
                ${escapeHtml(message)}
            </div>

            <div style="display:flex; justify-content:flex-end;">
                <button id="ip-popup-ok" type="button" style="
                    background:linear-gradient(180deg, #b30000 0%, #7f0000 100%);
                    color:#fff;
                    border:none;
                    border-radius:12px;
                    padding:10px 18px;
                    cursor:pointer;
                    font-weight:700;
                    letter-spacing:0.02em;
                    box-shadow:0 8px 20px rgba(179,0,0,0.28);
                ">
                    Acknowledge
                </button>
            </div>
        `;

        overlay.appendChild(modal);
        document.body.appendChild(overlay);

        const closePopup = () => {
            overlay.remove();
            resolve();
        };

        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) closePopup();
        });

        modal.querySelector('#ip-popup-ok').addEventListener('click', closePopup);
    });
}

function ironphantomConfirmPopup(title, message) {
    return new Promise((resolve) => {
        const old = document.getElementById('ip-confirm-overlay');
        if (old) old.remove();

        const overlay = document.createElement('div');
        overlay.id = 'ip-confirm-overlay';
        overlay.style.position = 'fixed';
        overlay.style.inset = '0';
        overlay.style.background = 'rgba(8, 10, 14, 0.10)';
        overlay.style.backdropFilter = 'none';
        overlay.style.webkitBackdropFilter = 'none';
        overlay.style.display = 'flex';
        overlay.style.alignItems = 'center';
        overlay.style.justifyContent = 'center';
        overlay.style.zIndex = '999999';

        const modal = document.createElement('div');
        modal.className = 'ip-confirm-modal';
        modal.style.width = 'min(500px, calc(100vw - 32px))';
        modal.style.background = 'linear-gradient(180deg, rgba(17, 18, 22, 0.98) 0%, rgba(12, 12, 15, 0.98) 100%)';
        modal.style.border = '1px solid rgba(132, 22, 45, 0.78)';
        modal.style.borderRadius = '22px';
        modal.style.padding = '0';
        modal.style.overflow = 'hidden';
        modal.style.boxShadow = '0 24px 64px rgba(0,0,0,0.48), 0 0 24px rgba(132,22,45,0.10)';
        modal.style.color = '#f5f5f5';
        modal.style.fontFamily = 'inherit';

        const okLabel = String(title || '').toLowerCase().includes('selected')
            ? 'Dismiss Selected'
            : 'Dismiss Transaction';

        modal.innerHTML = `
            <div style="
                padding:20px 24px 16px;
                background:linear-gradient(90deg, rgba(86, 12, 28, 0.26), rgba(20, 20, 24, 0.10));
                border-bottom:1px solid rgba(255,255,255,0.06);
            ">
                <div style="display:flex; align-items:center; gap:12px; margin-bottom:8px;">
                    <div style="
                        width:44px;
                        height:44px;
                        border-radius:50%;
                        display:flex;
                        align-items:center;
                        justify-content:center;
                        background:rgba(120, 15, 36, 0.17);
                        border:1px solid rgba(194, 31, 62, 0.55);
                        box-shadow:inset 0 0 18px rgba(170,20,50,0.12), 0 0 18px rgba(170,20,50,0.08);
                        color:#ffffff;
                        font-size:18px;
                    ">
                        <svg viewBox="0 0 24 24"
                             width="20"
                             height="20"
                             aria-hidden="true"
                             style="display:block;">
                            <path
                                d="M4 7h16"
                                fill="none"
                                stroke="#ffffff"
                                stroke-width="1.8"
                                stroke-linecap="round"
                            />
                            <path
                                d="M9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7"
                                fill="none"
                                stroke="#ffffff"
                                stroke-width="1.8"
                                stroke-linecap="round"
                            />
                            <path
                                d="M6.5 7l.8 12a1.5 1.5 0 0 0 1.5 1.4h6.4a1.5 1.5 0 0 0 1.5-1.4l.8-12"
                                fill="none"
                                stroke="#ffffff"
                                stroke-width="1.8"
                                stroke-linejoin="round"
                            />
                            <path
                                d="M10 10.5v6M14 10.5v6"
                                fill="none"
                                stroke="#d36a80"
                                stroke-width="1.6"
                                stroke-linecap="round"
                            />
                        </svg>
                    </div>

                    <div>
                        <div style="
                            font-size:11px;
                            letter-spacing:0.14em;
                            text-transform:uppercase;
                            color:#d36a80;
                            font-weight:800;
                            margin-bottom:4px;
                        ">
                            IronPhantom Confirmation
                        </div>

                        <div style="
                            font-size:22px;
                            font-weight:700;
                            color:#ffffff;
                            line-height:1.2;
                        ">
                            ${escapeHtml(title)}
                        </div>
                    </div>
                </div>

                <div style="
                    font-size:14px;
                    line-height:1.68;
                    color:rgba(255,255,255,0.92);
                    margin-top:10px;
                ">
                    ${escapeHtml(message)}
                </div>
            </div>

            <div style="padding:18px 24px 22px;">
                <div style="
                    display:flex;
                    gap:12px;
                    align-items:flex-start;
                    padding:14px 15px;
                    margin-bottom:18px;
                    border-radius:14px;
                    background:linear-gradient(180deg, rgba(132,22,45,0.10), rgba(132,22,45,0.04));
                    border:1px solid rgba(132,22,45,0.22);
                ">
                    <div style="
                        width:24px;
                        height:24px;
                        min-width:24px;
                        border-radius:50%;
                        display:flex;
                        align-items:center;
                        justify-content:center;
                        background:rgba(132,22,45,0.18);
                        color:#ffccd5;
                        font-size:13px;
                        font-weight:700;
                    ">!</div>

                    <div>
                        <div style="
                            font-size:12px;
                            font-weight:700;
                            letter-spacing:0.05em;
                            text-transform:uppercase;
                            color:#ffffff;
                            margin-bottom:5px;
                        ">
                            Action warning
                        </div>

                        <div style="
                            font-size:13px;
                            line-height:1.6;
                            color:rgba(255,255,255,0.90);
                        ">
                            This action removes the transaction from the dashboard view and cannot be undone.
                        </div>
                    </div>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px; flex-wrap:wrap;">
                    <button id="ip-confirm-cancel" type="button" style="
                        background:rgba(255,255,255,0.03);
                        color:#ffffff;
                        border:1px solid rgba(255,255,255,0.10);
                        border-radius:14px;
                        padding:11px 18px;
                        cursor:pointer;
                        font-weight:700;
                        min-width:132px;
                    ">
                        Keep Transaction
                    </button>

                    <button id="ip-confirm-ok" type="button" style="
                        background:linear-gradient(180deg, #8f1835 0%, #651124 100%);
                        color:#fff;
                        border:1px solid rgba(194, 60, 94, 0.55);
                        border-radius:14px;
                        padding:11px 18px;
                        cursor:pointer;
                        font-weight:700;
                        min-width:170px;
                        box-shadow:0 10px 24px rgba(132,22,45,0.28);
                    ">
                        ${okLabel}
                    </button>
                </div>
            </div>
        `;

        overlay.appendChild(modal);
        document.body.appendChild(overlay);

        const closeConfirm = (value) => {
            overlay.remove();
            resolve(value);
        };

        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) closeConfirm(false);
        });

        modal.querySelector('#ip-confirm-cancel').addEventListener('click', () => closeConfirm(false));
        modal.querySelector('#ip-confirm-ok').addEventListener('click', () => closeConfirm(true));
    });
}

/* Transaction empty state — current filters */
function updateIronPhantomTransactionEmptyMessage() {
    const placeholder = document.getElementById('ip-empty-placeholder');
    if (!placeholder) return;

    const title = placeholder.querySelector('.empty-title');
    const subtitle = placeholder.querySelector('.empty-subtitle');
    const period = document.getElementById('ip-period-filter');

    const hasAvailable =
        Array.isArray(ironPhantomAvailableTransactions) &&
        ironPhantomAvailableTransactions.length > 0;

    if (title && !title.querySelector('#ip-typewriter-text')) {
        title.innerHTML = `
            <span id="ip-typewriter-text">No critical transactions detected</span>
            <span class="ip-typewriter-cursor">|</span>
        `;
    }

    if (subtitle) {
        subtitle.textContent = 'Monitoring active • Real-time analysis enabled';
    }

    let button = placeholder.querySelector('#ip-empty-show-7d');
    if (!button) {
        button = document.createElement('button');
        button.id = 'ip-empty-show-7d';
        button.type = 'button';
        button.className = 'ip-empty-period-button';
        button.textContent = 'Show last 7 days';
        button.addEventListener('click', function () {
            const select = document.getElementById('ip-period-filter');
            if (!select) return;
            select.value = '7d';
            select.dispatchEvent(new Event('change', { bubbles: true }));
        });
        placeholder.appendChild(button);
    }

    button.hidden = !hasAvailable || period?.value !== '24h';
}

document.addEventListener('DOMContentLoaded', function () {
    updateIronPhantomTransactionEmptyMessage();
});

document.addEventListener('DOMContentLoaded', function () {

    const target = document.getElementById('ip-typewriter-text');

    if (!target) {
        return;
    }

    const phrases = [
        'No critical transactions detected',
        'IronPhantom Behavioral Technology'
    ];

    let phraseIndex = 0;
    let charIndex = phrases[0].length;
    let isDeleting = false;

    const typingSpeed = 65;
    const deletingSpeed = 35;
    const holdTime = 300000;

    function typeLoop() {
        const currentPhrase = phrases[phraseIndex];

        if (!isDeleting) {
            target.textContent =
                currentPhrase.substring(0, charIndex + 1);

            charIndex++;

            if (charIndex >= currentPhrase.length) {
                isDeleting = true;
                setTimeout(typeLoop, holdTime);
                return;
            }

            setTimeout(typeLoop, typingSpeed);
            return;
        }

        target.textContent =
            currentPhrase.substring(0, charIndex - 1);

        charIndex--;

        if (charIndex <= 0) {
            isDeleting = false;
            phraseIndex = (phraseIndex + 1) % phrases.length;
            setTimeout(typeLoop, 400);
            return;
        }

        setTimeout(typeLoop, deletingSpeed);
    }

    setTimeout(typeLoop, holdTime);
});


/* =========================================
   LIVE MONITORING — SEARCH / FILTER EVENTS
========================================= */

document.addEventListener('DOMContentLoaded', function () {

    const searchInput =
        document.getElementById('ip-transaction-search');

    const riskFilter =
        document.getElementById('ip-risk-filter');

    const periodFilter =
        document.getElementById('ip-period-filter');

    let searchTimer = null;

    if (searchInput) {
        searchInput.addEventListener('input', function () {

            clearTimeout(searchTimer);

            searchTimer = setTimeout(function () {
                applyIronPhantomTransactionFilters(true);
            }, 200);
        });
    }

    if (riskFilter) {
        riskFilter.addEventListener('change', function () {
            applyIronPhantomTransactionFilters(true);
        });
    }

    if (periodFilter) {
        periodFilter.addEventListener('change', async function () {
            applyIronPhantomTransactionFilters(true);

            if (typeof IronPhantomDashboard === 'undefined') {
                return;
            }

            const period = String(periodFilter.value || '').toLowerCase();

            const allowedPeriods = ['24h', '7d', '30d', 'all'];

            if (!allowedPeriods.includes(period)) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'ironphantom_save_transaction_period');
            formData.append('period', period);
            formData.append('nonce', IronPhantomDashboard.nonce);

            try {
                const response = await fetch(IronPhantomDashboard.ajaxurl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                });

                const result = await response.json();

                if (!response.ok || !result || !result.success) {
                    console.warn(
                        '[IronPhantom Dashboard] Unable to save transaction period preference.'
                    );
                }
            } catch (error) {
                console.warn(
                    '[IronPhantom Dashboard] Transaction period preference save failed.',
                    error
                );
            }
        });
    }
});


/* =========================================
   LIVE MONITORING — PAGINATION EVENTS
========================================= */

document.addEventListener('click', function (event) {

    const pageButton = event.target.closest('[data-ip-page]');

    if (!pageButton || pageButton.disabled) {
        return;
    }

    const requestedPage =
        parseInt(pageButton.dataset.ipPage, 10);

    if (!Number.isInteger(requestedPage) || requestedPage < 1) {
        return;
    }

    const transactionsPerPage =
        getIronPhantomTransactionsPerPage();

    const totalPages = Math.max(
        1,
        Math.ceil(
            ironPhantomFilteredTransactions.length /
            transactionsPerPage
        )
    );

    if (requestedPage > totalPages) {
        return;
    }

    ironPhantomCurrentPage = requestedPage;
    applyIronPhantomTransactionFilters(false);
});

/* =========================================
   MONTHLY SECURITY REPORT DOWNLOAD
========================================= */
document.addEventListener('DOMContentLoaded', function () {

    const reportBtn = document.getElementById('ip-download-security-report');

    if (!reportBtn) {
        return;
    }

    const originalHtml = reportBtn.innerHTML;
    let reportDownloading = false;

    reportBtn.addEventListener('click', async function (event) {

        event.preventDefault();

        if (reportDownloading) {
            return;
        }

        reportDownloading = true;
        reportBtn.classList.add('ip-report-generating');
        reportBtn.setAttribute('aria-disabled', 'true');

        reportBtn.innerHTML =
            '<span class="dashicons dashicons-update ip-report-spinner" aria-hidden="true"></span>' +
            'GENERATING REPORT...';

        try {

            const response = await fetch(reportBtn.dataset.reportUrl, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store'
            });

            if (!response.ok) {
                throw new Error('Report generation failed');
            }

            const contentType = response.headers.get('Content-Type') || '';

            if (!contentType.toLowerCase().includes('application/pdf')) {
                throw new Error('Invalid report response');
            }

            const blob = await response.blob();
            const downloadUrl = URL.createObjectURL(blob);

            const link = document.createElement('a');
            link.href = downloadUrl;

            const disposition =
                response.headers.get('Content-Disposition') || '';

            const filenameMatch =
                disposition.match(/filename="?([^"]+)"?/i);

            link.download = filenameMatch
                ? filenameMatch[1]
                : 'IronPhantom_Security_Intelligence_Report.pdf';

            document.body.appendChild(link);
            link.click();
            link.remove();

            URL.revokeObjectURL(downloadUrl);

        } catch (error) {

            console.error(
                '[IronPhantom] Monthly report download failed:',
                error
            );

            if (typeof window.ironphantomAlert === 'function') {
                window.ironphantomAlert(
                    'Unable to generate the monthly security report.'
                );
            }

        } finally {

            reportDownloading = false;
            reportBtn.classList.remove('ip-report-generating');
            reportBtn.removeAttribute('aria-disabled');
            reportBtn.innerHTML = originalHtml;
        }
    });
});

/* =========================================
   MONTHLY SECURITY REPORT DOWNLOAD
========================================= */
document.addEventListener('DOMContentLoaded', function () {

    const reportBtn = document.getElementById('ip-download-security-report');

    if (!reportBtn) {
        return;
    }

    const originalHtml = reportBtn.innerHTML;
    let reportDownloading = false;

    reportBtn.addEventListener('click', async function (event) {

        event.preventDefault();

        if (reportDownloading) {
            return;
        }

        reportDownloading = true;
        reportBtn.classList.add('ip-report-generating');
        reportBtn.setAttribute('aria-disabled', 'true');

        reportBtn.innerHTML =
            '<span class="dashicons dashicons-update ip-report-spinner" aria-hidden="true"></span>' +
            'GENERATING REPORT...';

        try {

            const response = await fetch(reportBtn.href, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store'
            });

            if (!response.ok) {
                throw new Error('Report generation failed');
            }

            const contentType = response.headers.get('Content-Type') || '';

            if (!contentType.toLowerCase().includes('application/pdf')) {
                throw new Error('Invalid report response');
            }

            const blob = await response.blob();
            const downloadUrl = URL.createObjectURL(blob);

            const link = document.createElement('a');
            link.href = downloadUrl;

            const disposition =
                response.headers.get('Content-Disposition') || '';

            const filenameMatch =
                disposition.match(/filename="?([^"]+)"?/i);

            link.download = filenameMatch
                ? filenameMatch[1]
                : 'IronPhantom_Security_Intelligence_Report.pdf';

            document.body.appendChild(link);
            link.click();
            link.remove();

            URL.revokeObjectURL(downloadUrl);

        } catch (error) {

            console.error(
                '[IronPhantom] Monthly report download failed:',
                error
            );

            if (typeof window.ironphantomAlert === 'function') {
                window.ironphantomAlert(
                    'Unable to generate the monthly security report.'
                );
            }

        } finally {

            reportDownloading = false;
            reportBtn.classList.remove('ip-report-generating');
            reportBtn.removeAttribute('aria-disabled');
            reportBtn.innerHTML = originalHtml;
        }
    });
});

/* STORE LOCAL TIME */
document.addEventListener('DOMContentLoaded', function () {

    const clock = document.getElementById('ip-local-time-clock');
    const zone  = document.getElementById('ip-local-time-zone');

    if (!clock) return;

    const timezone =
        window.IronPhantomDashboard &&
        IronPhantomDashboard.store_timezone
            ? IronPhantomDashboard.store_timezone
            : 'UTC';

    function updateIronPhantomLocalTime() {

        try {
            const now = new Date();

            clock.textContent = new Intl.DateTimeFormat('en-GB', {
                timeZone: timezone,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            }).format(now);

            if (zone) {
                const parts = new Intl.DateTimeFormat('en-US', {
                    timeZone: timezone,
                    timeZoneName: 'short'
                }).formatToParts(now);

                const zonePart = parts.find(
                    part => part.type === 'timeZoneName'
                );

                zone.textContent = zonePart
                    ? '· ' + zonePart.value
                    : '';
            }

        } catch (e) {
            clock.textContent = '--:--:--';
        }
    }

    updateIronPhantomLocalTime();
    setInterval(updateIronPhantomLocalTime, 1000);
});

/* END STORE LOCAL TIME */

/* =========================================================
   Transaction Risk Insight modal - UI open/close
   ========================================================= */

document.addEventListener('click', function (event) {
    const openButton = event.target.closest('.ip-risk-info-btn');
    const modal = document.getElementById('ip-risk-insight-modal');

    if (!modal) {
        return;
    }

    if (openButton) {
        event.preventDefault();
        event.stopPropagation();

        const orderEl = document.getElementById('ip-risk-insight-order');
        const metaEl = document.getElementById('ip-risk-insight-meta');
        const scoreEl = document.getElementById('ip-risk-insight-score');
        const levelEl = document.getElementById('ip-risk-insight-level');

        const orderId = openButton.dataset.riskOrder || '—';
        const date = openButton.dataset.riskDate || '—';
        const amount = openButton.dataset.riskAmount || '—';
        const score = openButton.dataset.riskScore || '0';
        const level = (openButton.dataset.riskLevel || 'REVIEW').toUpperCase();

        if (orderEl) {
            orderEl.textContent = `Order #${orderId}`;
        }

        if (metaEl) {
            metaEl.textContent = `${date}  ·  ${amount}`;
        }

        if (levelEl) {
            levelEl.textContent = `● ${level}`;

            levelEl.classList.remove(
                'ip-risk-insight-review',
                'ip-risk-insight-high',
                'ip-risk-insight-clean'
            );

            levelEl.classList.add(
                level === 'HIGH'
                    ? 'ip-risk-insight-high'
                    : level === 'CLEAN'
                        ? 'ip-risk-insight-clean'
                        : 'ip-risk-insight-review'
            );
        }

        const signalsEl = document.getElementById('ip-risk-insight-signals');
        const meaningEl = document.getElementById('ip-risk-insight-meaning');
        const actionTextEl = document.getElementById('ip-risk-insight-action-text');

        let reasons = [];

        try {
            const rawReasons = openButton.dataset.riskReasons || '[]';
            const parsedReasons = JSON.parse(rawReasons);

            if (Array.isArray(parsedReasons)) {
                reasons = parsedReasons;
            } else if (typeof parsedReasons === 'string') {
                reasons = parsedReasons
                    .split(/,\s*(?=[🌐📧🔐⚠])/u)
                    .map(item => item.trim())
                    .filter(Boolean);
            }
        } catch (err) {
            const rawReasons = openButton.dataset.riskReasons || '';

            reasons = rawReasons
                .split(/,\s*(?=[🌐📧🔐⚠])/u)
                .map(item => item.trim())
                .filter(Boolean);
        }

        reasons = reasons.filter(reason => {
            const value = String(reason || '').trim();

            if (!value) {
                return false;
            }

            if (/^Country:\s*/i.test(value)) {
                return false;
            }

            if (/^IP\s*\+\s*Email\s+Compromised$/i.test(
                value.replace(/⚠️|⚠/g, '').trim()
            )) {
                return false;
            }

            return true;
        });

        const buildRiskSignal = (reason) => {
            const value = String(reason || '').trim();

            let icon = '◈';
            let title = 'Observed risk signal';
            let description = value.replace(/^[🌐📧🔐⚠️⚠]\s*/u, '').trim();
            let tag = 'OBSERVED';

            if (
                value.includes('🌐') ||
                /High-Risk IP|Tor|VPN|Proxy/i.test(value)
            ) {
                icon = '🌐';
                title = 'Anonymous or high-risk network detected';
                description =
                    'The checkout connection was identified as Tor, VPN, proxy, or another high-risk network.';
                tag = 'NETWORK';
            }

            else if (
                value.includes('📧') ||
                /^Email found in:/i.test(
                    value.replace('📧', '').trim()
                )
            ) {
                icon = '✉';
                title = 'Email exposure detected';

                const details = value
                    .replace('📧', '')
                    .replace(/^Email found in:\s*/i, '')
                    .trim();

                description = details
                    ? `The customer email appears in known exposure data: ${details}`
                    : 'The customer email appears in known exposure data.';

                tag = 'EMAIL';
            }

            else if (
                value.includes('🔐') ||
                /Password found in/i.test(value)
            ) {
                icon = '🔐';
                title = 'Credential exposure detected';

                description = value
                    .replace('🔐', '')
                    .replace(/^Password found in\s*/i, 'The submitted password appears in ')
                    .trim();

                if (description && !/[.!?]$/.test(description)) {
                    description += '.';
                }

                tag = 'CREDENTIAL';
            }

            else if (
                value.includes('⚠️') ||
                value.includes('⚠')
            ) {
                icon = '⚠';
                title = 'Additional risk indicator';
                description = value
                    .replace(/⚠️|⚠/g, '')
                    .trim();
                tag = 'OBSERVED';
            }

            return `
                <div class="ip-risk-insight-signal">
                    <div class="ip-risk-insight-signal-icon">
                        ${icon}
                    </div>

                    <div class="ip-risk-insight-signal-copy">
                        <strong>${escapeHtml(title)}</strong>
                        <span>${escapeHtml(description || 'Risk signal observed during checkout.')}</span>
                    </div>

                    <span class="ip-risk-insight-level ip-risk-level-low">
                        ${escapeHtml(tag)}
                    </span>
                </div>
            `;
        };

        if (signalsEl) {
            if (reasons.length > 0) {
                signalsEl.innerHTML = reasons.map(buildRiskSignal).join('');
            } else {
                signalsEl.innerHTML = `
                    <div class="ip-risk-insight-signal">
                        <div class="ip-risk-insight-signal-icon">✓</div>

                        <div class="ip-risk-insight-signal-copy">
                            <strong>No additional checkout signals</strong>
                            <span>No specific risk indicators are available for this transaction.</span>
                        </div>

                        <span class="ip-risk-insight-level ip-risk-level-low">
                            INFO
                        </span>
                    </div>
                `;
            }
        }

        if (meaningEl) {
            if (level === 'HIGH') {
                meaningEl.textContent =
                    'This transaction shows a stronger concentration of risk indicators than a standard checkout session. The order is not confirmed as fraudulent, but the detected signals justify a higher level of review before fulfillment.';
            } else if (level === 'CLEAN') {
                meaningEl.textContent =
                    'No material risk indicators were identified for this checkout session. This assessment reflects the signals available to IronPhantom at the time of analysis.';
            } else {
                meaningEl.textContent =
                    'Some risk indicators were detected around this transaction. The current evidence suggests caution, but it is not strong enough to classify the order as high risk or confirm fraudulent activity.';
            }
        }

        if (actionTextEl) {
            if (level === 'HIGH') {
                actionTextEl.textContent =
                    'Review the order carefully before fulfillment. Use Verify User if additional identity assurance is appropriate.';
            } else if (level === 'CLEAN') {
                actionTextEl.textContent =
                    'No additional action is suggested based on the currently observed signals.';
            } else {
                actionTextEl.textContent =
                    'Review the order context before fulfillment, especially if similar orders, network patterns, or identity signals appear again. Use Verify User if additional identity assurance is appropriate.';
            }
        }

        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('ip-risk-insight-open');
        return;
    }

    const closeButton = event.target.closest(
        '.ip-risk-insight-close, .ip-risk-insight-dismiss'
    );

    if (closeButton || event.target.classList.contains('ip-risk-insight-backdrop')) {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('ip-risk-insight-open');

        resetIronPhantomModalPosition(
            '#ip-risk-insight-modal',
            '.ip-risk-insight-dialog'
        );
    }
});

document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') {
        return;
    }

    const modal = document.getElementById('ip-risk-insight-modal');

    if (!modal || !modal.classList.contains('is-open')) {
        return;
    }

    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('ip-risk-insight-open');
});


/* =========================================
   DESKTOP CUSTOM TRANSACTION FILTERS
========================================= */

document.addEventListener('DOMContentLoaded', function () {

    const desktopFilters = document.querySelectorAll('.ip-desktop-filter');

    function closeDesktopFilters(exceptFilter = null) {
        desktopFilters.forEach(function (filter) {

            if (filter === exceptFilter) {
                return;
            }

            const toggle = filter.querySelector('.ip-desktop-filter-toggle');
            const menu = filter.querySelector('.ip-desktop-filter-menu');

            if (!toggle || !menu) {
                return;
            }

            menu.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        });
    }

    desktopFilters.forEach(function (filter) {

        const selectId = filter.dataset.selectId;
        const select = document.getElementById(selectId);
        const toggle = filter.querySelector('.ip-desktop-filter-toggle');
        const label = filter.querySelector('.ip-desktop-filter-label');
        const menu = filter.querySelector('.ip-desktop-filter-menu');
        const options = filter.querySelectorAll('.ip-desktop-filter-option');

        if (!select || !toggle || !label || !menu) {
            return;
        }

        function syncCustomFilter() {
            const selectedOption = select.options[select.selectedIndex];

            if (!selectedOption) {
                return;
            }

            label.textContent = selectedOption.textContent;

            options.forEach(function (option) {
                option.classList.toggle(
                    'is-selected',
                    option.dataset.value === select.value
                );
            });
        }

        syncCustomFilter();

        toggle.addEventListener('click', function (event) {
            event.stopPropagation();

            const willOpen = menu.hidden;

            closeDesktopFilters(filter);

            menu.hidden = !willOpen;
            toggle.setAttribute(
                'aria-expanded',
                willOpen ? 'true' : 'false'
            );
        });

        options.forEach(function (option) {
            option.addEventListener('click', function () {

                const value = String(option.dataset.value || '');

                if (!value) {
                    return;
                }

                select.value = value;
                syncCustomFilter();

                menu.hidden = true;
                toggle.setAttribute('aria-expanded', 'false');

                select.dispatchEvent(
                    new Event('change', { bubbles: true })
                );
            });
        });

        select.addEventListener('change', syncCustomFilter);
    });

    document.addEventListener('click', function () {
        closeDesktopFilters();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeDesktopFilters();
        }
    });
});


/* =========================================================
   Bot Analysis modal - UI open/close
   ========================================================= */

document.addEventListener('click', function (event) {

    const openButton = event.target.closest('#alerts-live-note');
    const modal = document.getElementById('ip-bot-analysis-modal');

    if (!modal) {
        return;
    }

    if (openButton) {
        event.preventDefault();
        event.stopPropagation();

        if (ironPhantomLatestBotAnalysisData) {
            populateBotAnalysisModal(
                ironPhantomLatestBotAnalysisData
            );
        }

        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');

        return;
    }

    const closeButton = event.target.closest('.ip-bot-analysis-close, .ip-bot-analysis-dismiss');

    if (
        closeButton ||
        event.target.classList.contains('ip-bot-analysis-backdrop')
    ) {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');

        resetIronPhantomModalPosition(
            '#ip-bot-analysis-modal',
            '.ip-bot-analysis-dialog'
        );
    }
});


document.addEventListener('keydown', function (event) {

    if (event.key !== 'Escape') {
        return;
    }

    const modal = document.getElementById('ip-bot-analysis-modal');

    if (!modal || !modal.classList.contains('is-open')) {
        return;
    }

    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
});



/* =========================================================
   DRAGGABLE MODALS — desktop only, header handle
   ========================================================= */

function resetIronPhantomModalPosition(modalSelector, dialogSelector) {
    const modal = document.querySelector(modalSelector);
    if (!modal) return;

    const dialog = modal.querySelector(dialogSelector);
    if (!dialog) return;

    dialog.style.position = '';
    dialog.style.left = '';
    dialog.style.top = '';
    dialog.style.margin = '';
    dialog.style.transform = '';
}

function initIronPhantomDraggableModal(modalSelector, dialogSelector, handleSelector) {
    const modal = document.querySelector(modalSelector);
    if (!modal) return;

    const dialog = modal.querySelector(dialogSelector);
    const handle = modal.querySelector(handleSelector);

    if (!dialog || !handle) return;

    let dragging = false;

    let startX = 0;
    let startY = 0;

    let offsetX = 0;
    let offsetY = 0;

    function onMouseMove(event) {
        if (!dragging) return;

        const dx = event.clientX - startX;
        const dy = event.clientY - startY;

        const rect = dialog.getBoundingClientRect();

        /*
         * Keep a small part of the modal inside the viewport.
         */
        const nextX = offsetX + dx;
        const nextY = offsetY + dy;

        dialog.style.transform =
            'translate3d(' + nextX + 'px, ' + nextY + 'px, 0)';
    }

    function stopDragging() {
        if (!dragging) return;

        dragging = false;
        handle.classList.remove('is-dragging');

        document.removeEventListener('mousemove', onMouseMove);
        document.removeEventListener('mouseup', stopDragging);
    }

    handle.addEventListener('mousedown', function (event) {

        if (window.innerWidth <= 768) {
            return;
        }

        if (event.button !== 0) {
            return;
        }

        /*
         * Do not start dragging from buttons or controls.
         */
        if (
            event.target.closest(
                'button, a, input, select, textarea, [role="button"]'
            )
        ) {
            return;
        }

        dragging = true;

        startX = event.clientX;
        startY = event.clientY;

        /*
         * Read the previous translation so repeated drags
         * continue from the current modal position.
         */
        const transform = new DOMMatrix(
            window.getComputedStyle(dialog).transform
        );

        offsetX = transform.m41 || 0;
        offsetY = transform.m42 || 0;

        handle.classList.add('is-dragging');

        document.addEventListener('mousemove', onMouseMove);
        document.addEventListener('mouseup', stopDragging);

        event.preventDefault();
    });

    window.addEventListener('blur', stopDragging);
}

document.addEventListener('DOMContentLoaded', function () {

    initIronPhantomDraggableModal(
        '#ip-risk-insight-modal',
        '.ip-risk-insight-dialog',
        '.ip-risk-insight-header'
    );

    initIronPhantomDraggableModal(
        '#ip-bot-analysis-modal',
        '.ip-bot-analysis-dialog',
        '.ip-bot-analysis-hero'
    );

});
