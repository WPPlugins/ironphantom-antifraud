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

        const confirmed = await ironphantomConfirmPopup(
            'Dismiss Transaction',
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

    return [
        tx.customer_email,
        tx.order_id,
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
                ? `<span class="ip-transaction-risk-score">Risk Score <strong class="ip-risk-score-value">${Math.round(riskScoreValue)}%</strong> <strong class="ip-risk-score-label">${riskScoreValue >= 75 ? '🔴 ALERT' : riskScoreValue >= 30 ? '🟡 REVIEW' : '🟢 CLEAN'}</strong></span>`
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
               <button class="ip-verify-btn"
                       type="button"
                       data-order-id="${orderId}"
                       data-email="${customerEmail}">
                    🛂 Verify User
               </button>
             `;
        }

        
        else if (level === 'medium' || level === 'high') {
            actionHtml = `
                <button class="ip-verify-btn"
                        type="button"
                        data-order-id="${orderId}"
                        data-email="${customerEmail}">
                    🛂 Verify User
                </button>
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
                ? `<span class="ip-mobile-risk-score">Risk Score ${Math.round(riskScoreValue)}% <strong>${riskScoreValue >= 75 ? '🔴 ALERT' : riskScoreValue >= 30 ? '🟡 REVIEW' : '🟢 CLEAN'}</strong></span>`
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

                <div class="ip-mobile-tx-amount">
                    ${amount}
                </div>
            </div>

            <div class="ip-mobile-tx-status-row">
                ${riskScoreHtml}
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

function updateAlertsCard(data) {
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

        row0Label.textContent = 'Bot Signals Today:';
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

    const confidence = Math.round((d.confidence || 0) * 100);
    const action = d.mitigation?.action || 'none';
    const actionLabel = formatMitigationLabel(action);
    const botType = d.bot_type || 'Unknown';
    const mode = String(d.mode || '').toLowerCase();
    const riskLevel = String(d.risk_level || '').toLowerCase();

    const mitigationLocked = mode === 'free' && action.toLowerCase().includes('available in pro');

    let variantClass = 'pro';
    let attackTitle = 'Automation detected';
    let attackIcon = '🛡️';

    if (mitigationLocked) {
        variantClass = 'free variant-locked';
        attackTitle = 'Threat detected';
        attackIcon = '🟣';
    } else if (action === 'heavy_delay' || riskLevel === 'high') {
        variantClass = 'pro variant-critical';
        attackTitle = 'Aggressive Bot Attack';
        attackIcon = '🔴';
    } else if (action === 'js_challenge') {
        variantClass = 'pro variant-challenge';
        attackTitle = 'Suspicious Automation';
        attackIcon = '🟠';
    } else if (action === 'light_delay') {
        variantClass = 'pro variant-mild';
        attackTitle = 'Automated Behavior Detected';
        attackIcon = '🟡';
    }

    let toast = document.createElement('div');
    toast.className = 'ironphantom-cx-toast ' + variantClass;

    toast.innerHTML = `
        <div class="cx-header">
            <div class="cx-header-text">
                <div class="cx-title">CEREBRUS-X</div>
                <div class="cx-subtitle">${attackTitle}</div>
            </div>
            <button class="cx-close-btn" aria-label="Close">×</button>
        </div>

        <div class="cx-body">
            <div>${attackIcon} <b>${botType}</b> (${confidence}%)</div>
            <div>⚙ Mitigation: ${actionLabel}</div>
            ${d.merchant_intelligence?.detection_reason ? `<div>🔍 ${d.merchant_intelligence.detection_reason}</div>` : ''}
            ${d.merchant_intelligence?.business_impact ? `<div>💼 Impact: ${d.merchant_intelligence.business_impact}</div>` : ''}
            ${mitigationLocked
                ? `<div>🔒 Upgrade to Pro to enable automated mitigation</div>`
                : `<div>🧠 Active defense deployed</div>`
            }
        </div>
    `;

    container.appendChild(toast);

    requestAnimationFrame(() => {
        toast.classList.add('show');
    });

    const closeBtn = toast.querySelector('.cx-close-btn');
    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        });
    }

    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 9000);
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
            nonce: IronPhantomDashboard.nonce,
            consume_toast: '1'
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
        if (d.show_toast === true) {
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
            BOT ACTIVITY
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
        overlay.style.background = 'rgba(0, 0, 0, 0.72)';
        overlay.style.backdropFilter = 'blur(4px)';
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
        overlay.style.background = 'rgba(0, 0, 0, 0.72)';
        overlay.style.backdropFilter = 'blur(4px)';
        overlay.style.display = 'flex';
        overlay.style.alignItems = 'center';
        overlay.style.justifyContent = 'center';
        overlay.style.zIndex = '999999';

        const modal = document.createElement('div');
        modal.style.width = 'min(460px, calc(100vw - 32px))';
        modal.style.background = 'linear-gradient(180deg, #0b0b0d 0%, #121216 100%)';
        modal.style.border = '1px solid rgba(179, 0, 0, 0.35)';
        modal.style.borderRadius = '18px';
        modal.style.padding = '24px';
        modal.style.boxShadow = '0 20px 60px rgba(0,0,0,0.55)';
        modal.style.color = '#f5f5f5';
        modal.style.fontFamily = 'inherit';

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
                    IronPhantom Confirmation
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

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button id="ip-confirm-cancel" type="button" style="
                    background:#1a1a1f;
                    color:#f0f0f0;
                    border:1px solid rgba(255,255,255,0.08);
                    border-radius:12px;
                    padding:10px 18px;
                    cursor:pointer;
                    font-weight:700;
                ">
                    Cancel
                </button>

                <button id="ip-confirm-ok" type="button" style="
                    background:linear-gradient(180deg, #b30000 0%, #7f0000 100%);
                    color:#fff;
                    border:none;
                    border-radius:12px;
                    padding:10px 18px;
                    cursor:pointer;
                    font-weight:700;
                    box-shadow:0 8px 20px rgba(179,0,0,0.28);
                ">
                    Dismiss
                </button>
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

/* =========================================================
   IRONPHANTOM EMPTY PLACEHOLDER TYPEWRITER
   ---------------------------------------------------------
   ========================================================= */

document.addEventListener("DOMContentLoaded", function () {
    const titleEl = document.querySelector("#ip-empty-placeholder .empty-title");

    if (!titleEl) {
        return;
    }

    const phrases = [
        "No critical transactions detected",
        "IronPhantom Behavioral Technology"
    ];

    let phraseIndex = 0;
    let charIndex = phrases[0].length;
    let isDeleting = false;

    const typingSpeed = 65;
    const deletingSpeed = 35;

    const holdTime = 300000;

    titleEl.innerHTML = `
        <span id="ip-typewriter-text">${phrases[0]}</span>
        <span class="ip-typewriter-cursor">|</span>
    `;

    const target = document.getElementById("ip-typewriter-text");

    if (!target) {
        return;
    }

    function typeLoop() {
        const currentPhrase = phrases[phraseIndex];

        if (!isDeleting) {
            target.textContent = currentPhrase.substring(0, charIndex + 1);
            charIndex++;

            if (charIndex >= currentPhrase.length) {
                isDeleting = true;
                setTimeout(typeLoop, holdTime);
                return;
            }

            setTimeout(typeLoop, typingSpeed);
            return;
        }

        target.textContent = currentPhrase.substring(0, charIndex - 1);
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
        periodFilter.addEventListener('change', function () {
            applyIronPhantomTransactionFilters(true);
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
