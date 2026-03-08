/**
 * IronPhantom – Cerebrus-X Admin Toast
 * Backend decides WHEN, frontend renders ONCE and updates
 */

(function () {
    'use strict';

    if (typeof ironphantom_ajax === 'undefined') {
        console.warn('[Cerebrus-X] ironphantom_ajax undefined');
        return;
    }

    // 🌍 i18n fallback di sicurezza
    const i18n = (typeof CerebrusXI18n !== 'undefined') ? CerebrusXI18n : {
        monitoring_alert: 'Monitoring Alert',
        new_user: 'New user',
        orders: 'orders',
        no_behavior: 'No behavioral analysis available',
        manual_verify: 'Manual verification recommended',
        upgrade_pro: 'Upgrade to PRO for advanced analysis',

        // segnali
        flag_ip: 'High-risk IP',
        flag_email: 'Exposed email',
        flag_password: 'Compromised password',
        flag_card: 'Blacklisted card'
    };

    // 🔁 mapping pattern → lingua (NON cambia struttura dati)
    const patternMap = {
        ip_high: i18n.flag_ip,
        email_exposed: i18n.flag_email,
        password_compromised: i18n.flag_password,
        card_blacklisted: i18n.flag_card
    };

    let lastEventKey = sessionStorage.getItem('cx_last_event') || null;
    let hideTimer = null;
    let showTimer = null;

    /* =========================
       Container
       ========================= */
    function ensureContainer() {
        let c = document.getElementById('ironphantom-toast-container');
        if (!c) {
            c = document.createElement('div');
            c.id = 'ironphantom-toast-container';
            document.body.appendChild(c);
        }
        return c;
    }

    function removeToast(toast) {
        if (!toast) return;

        toast.classList.remove('show');
        setTimeout(() => {
            toast.remove();
        }, 300);
    }

    function bindClose(toast) {
        const btn = toast.querySelector('.cx-close-btn');
        if (!btn) return;

        btn.addEventListener('click', () => {
            clearTimeout(hideTimer);
            clearTimeout(showTimer);
            removeToast(toast);
        });
    }

    /* =========================
       Render / Update
       ========================= */
    function renderToast(d) {
        const container = ensureContainer();

        // fingerprint evento (persistente)
        const eventKey = `${d.user_id}|${d.timestamp}|${d.risk_score}`;

        if (eventKey === lastEventKey) return;

        lastEventKey = eventKey;
        sessionStorage.setItem('cx_last_event', eventKey);

        // delay casuale 2–4s
        const randomDelay = Math.floor(Math.random() * 2000) + 2000;

        showTimer = setTimeout(() => {

            let toast = container.querySelector('.ironphantom-cx-toast');

            if (!toast) {
                toast = document.createElement('div');
                toast.className = 'ironphantom-cx-toast ' + (d.mode === 'pro' ? 'pro' : 'free');
                container.appendChild(toast);

                requestAnimationFrame(() => {
                    toast.classList.add('show');
                });
            }

            /* =========================
               🔥 PRO TOAST
               ========================= */
            if (d.mode === 'pro') {

                const confidence = d.confidence
                    ? Math.round(d.confidence * 100)
                    : Math.round(d.risk_score ?? 0);

                const delay = d.mitigation?.delay_ms ?? '—';
                const mitigated = d.merchant_intelligence?.similar_activity?.count_today ?? '—';

                const cardBin = d.card_bin || null;
                let binLine = '';
                if (cardBin) {
                    binLine = `<div>💳 Card BIN: <b>${cardBin}</b></div>`;
                }

                toast.innerHTML = `
                    <div class="cx-header">
                        <div class="cx-header-text">
                            <div class="cx-title">CEREBRUS-X</div>
                            <div class="cx-subtitle">PRO – Bot Mitigation</div>
                        </div>
                        <button class="cx-close-btn" aria-label="Close">×</button>
                    </div>

                    <div class="cx-body">
                        <div>🛡️ <b>Bot rilevato</b> (${confidence}%)</div>
                        ${binLine}
                        <div>✅ Delay di ${delay}ms applicato</div>
                        <div>📊 ${mitigated} bot mitigati oggi</div>

                        <hr>

                        <div><b>🔍 Attività sospette:</b></div>
                        <div>• Multiple Payment Attempts: ${d.monitoring?.multiple_payment_attempts ?? '—'}</div>
                        <div>• Possible Card Testing: ${d.monitoring?.possible_card_testing ?? '—'}</div>
                        <div>• Ghost Orders Pattern: ${d.monitoring?.ghost_orders ?? '—'}</div>

                        <hr>

                        <div>🔧 ${d.bot_type ?? 'Automation detected'}</div>
                        <div>💡 ${d.merchant_intelligence?.prevention_tip ?? ''}</div>
                    </div>
                `;
            }

            /* =========================
               🆓 FREE TOAST
               ========================= */
            else {

                const orders = d.orders_count ?? 0;

                // 🔁 pattern tradotto (compatibile anche con stringhe legacy)
                let patternHtml = '';
                if (d.pattern) {
                    patternHtml = d.pattern
                        .split(',')
                        .map(p => {
                            const key = p.trim();
                            return `<div>• ${patternMap[key] || key}</div>`;
                        })
                        .join('');
                }

                toast.innerHTML = `
                    <div class="cx-header">
                        <div class="cx-header-text">
                            <div class="cx-title">CEREBRUS-X</div>
                            <div class="cx-subtitle">${i18n.monitoring_alert}</div>
                        </div>
                        <button class="cx-close-btn" aria-label="Close">×</button>
                    </div>

                    <div class="cx-body">
                        <div>👤 <b>${i18n.new_user}</b> (${orders} ${i18n.orders})</div>
                        <div>⚠️ ${i18n.no_behavior}</div>

                        ${patternHtml}

                        <div class="cx-footer">
                            ✅ ${i18n.manual_verify}<br>
                            🔓 ${i18n.upgrade_pro}
                        </div>
                    </div>
                `;
            }

            bindClose(toast);

            hideTimer = setTimeout(() => {
                removeToast(toast);
            }, 9000);

        }, randomDelay);
    }

    /* =========================
       Backend ping
       ========================= */
    function pingBackend() {

        if (!window.location.search.includes('page=ironphantom-dashboard')) {
            return;
        }

        fetch(ironphantom_ajax.ajax_url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
                action: 'ironphantom_cerebrusx_status',
                nonce: ironphantom_ajax.nonce
            })
        })
        .then(r => r.json())
        .then(resp => {
            if (!resp || !resp.data) return;
            if (!resp.data.fire) return;

            renderToast(resp.data);
        })
        .catch(err => {
            console.warn('[Cerebrus-X] ping error', err);
        });
    }

    /* =========================
       Init
       ========================= */
    document.addEventListener('DOMContentLoaded', () => {
        setTimeout(pingBackend, 3000);
        setInterval(pingBackend, 30000);
    });

})();
