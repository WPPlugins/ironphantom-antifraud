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

    const i18n = (typeof CerebrusXI18n !== 'undefined') ? CerebrusXI18n : {
        monitoring_alert: 'Monitoring Alert',
        new_user: 'New user',
        orders: 'orders',
        no_behavior: 'No behavioral analysis available',
        manual_verify: 'Manual verification recommended',
        upgrade_pro: 'Upgrade to PRO for advanced analysis',

        flag_ip: 'High-risk IP',
        flag_email: 'Exposed email',
        flag_password: 'Compromised password',
        flag_card: 'Blacklisted card'
    };

    const patternMap = {
        ip_high: i18n.flag_ip,
        email_exposed: i18n.flag_email,
        password_compromised: i18n.flag_password,
        card_blacklisted: i18n.flag_card,
        IP_HIGH_RISK: i18n.flag_ip,
        CREDENTIALS_COMPROMISED: i18n.flag_password,
        CARD_BLACKLISTED: i18n.flag_card,
        EMAIL_EXPOSED: i18n.flag_email
    };

    let lastEventKey = sessionStorage.getItem('cx_last_event') || null;
    let hideTimer = null;
    let showTimer = null;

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
    function formatMitigationLabel(action) {
        if (!action) return 'None';
        return String(action)
            .replace(/_/g, ' ')
            .replace(/\b\w/g, c => c.toUpperCase());
    }

    function renderToast(d) {
        const container = ensureContainer();

        const eventKey = `${d.user_id || ''}|${d.timestamp}|${d.confidence || d.risk_score || ''}`;
        if (eventKey === lastEventKey) return;

        lastEventKey = eventKey;
        sessionStorage.setItem('cx_last_event', eventKey);

        const randomDelay = Math.floor(Math.random() * 2000) + 2000;

        showTimer = setTimeout(() => {

            let toast = container.querySelector('.ironphantom-cx-toast');

            if (!toast) {
                toast = document.createElement('div');
                container.appendChild(toast);
                requestAnimationFrame(() => {
                    toast.classList.add('show');
                });
            }

            /* =========================
               🔥 PRO TOAST
               ========================= */
            if (d.mode === 'pro' && d.confidence !== undefined) {

                let variantClass = 'pro';
                let attackTitle = 'Automation detected';
                let attackIcon = '🛡️';

                const action = d.mitigation?.action || 'none';
                const actionLabel = formatMitigationLabel(action);
                const botType = d.bot_type || 'Unknown';
                const confidence = Math.round((d.confidence || 0) * 100);

                if (action === 'heavy_delay') {
                    variantClass = 'pro variant-critical';
                    attackTitle = 'Aggressive Bot Attack';
                    attackIcon = '🔴';
                }
                else if (action === 'js_challenge') {
                    variantClass = 'pro variant-challenge';
                    attackTitle = 'Suspicious Automation';
                    attackIcon = '🟠';
                }
                else if (action === 'light_delay') {
                    variantClass = 'pro variant-mild';
                    attackTitle = 'Automated Behavior Detected';
                    attackIcon = '🟡';
                }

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
                        ${d.mitigation?.delay_ms ? `<div>⏳ Delay applied: ${d.mitigation.delay_ms}ms</div>` : ''}
                        ${d.merchant_intelligence?.detection_reason ? `<div>🔍 ${d.merchant_intelligence.detection_reason}</div>` : ''}
                        ${d.merchant_intelligence?.business_impact ? `<div>💼 Impact: ${d.merchant_intelligence.business_impact}</div>` : ''}
                        <div>🧠 Active defense deployed</div>
                    </div>
                `;
            }

            /* =========================
               🆓 FREE TOAST
               ========================= */
            else {

                toast.className = 'ironphantom-cx-toast free';

                let patternHtml = '';
                if (d.pattern_codes || d.pattern) {
                    const source = d.pattern_codes || d.pattern.split(',');
                    patternHtml = source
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
                action: 'ironphantom_get_cerebrusx_status',
                nonce: ironphantom_ajax.nonce
            })
        })
        .then(r => r.json())
        .then(resp => {

            if (!resp || !resp.data) return;

            // 🔥 FIX STRUTTURA WP ANNIDATA
            const payload = resp.data.data ? resp.data.data : resp.data;

            if (!payload.fire) return;

            renderToast(payload);
        })

        .catch(err => {
            console.warn('[Cerebrus-X] ping error', err);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(pingBackend, 3000);
            setInterval(pingBackend, 30000);
        });

    } else {
        setTimeout(pingBackend, 3000);
        setInterval(pingBackend, 30000);
    }

})();
